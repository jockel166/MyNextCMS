<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\User;

/**
 * 1:1 ACP Infomailer 2.0: E-Mail-Rundschreiben (Klartext/HTML, Reply-To, SMTP-Status),
 * Massen-PN, Multi-Rollen/Gruppen/Inaktive/Einzelbenutzer-Zielgruppen, alle 8 Platzhalter,
 * Entwurfs-Speicherung & Benutzer-Opt-In-Verwaltung.
 */
final class InfomailerController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function index(Request $request): Response
    {
        $app = $this->admin->app();
        $db = $app->db();
        $tab = $request->getString('tab', 'email');
        if (!in_array($tab, ['email', 'pm', 'optin'], true)) {
            $tab = 'email';
        }
        $report = null;

        $draftPrefix = $tab === 'pm' ? 'infomailer_draft_pm_' : 'infomailer_draft_email_';
        $draftFormat = $app->config()->getString('infomailer_draft_email_format', 'text');
        $draftReply = $app->config()->getString('infomailer_draft_email_reply', 'site');
        $draftSubject = $app->config()->getString($draftPrefix . 'subject', '');
        $draftMessage = $app->config()->getString($draftPrefix . 'message', '');

        if ($request->isPost()) {
            $action = $request->postString('im_action', 'send');
            $postTab = $request->postString('tab', $tab);
            if (in_array($postTab, ['email', 'pm', 'optin'], true)) {
                $tab = $postTab;
            }
            $draftPrefix = $tab === 'pm' ? 'infomailer_draft_pm_' : 'infomailer_draft_email_';

            if ($action === 'toggle_optin') {
                $uid = $request->postInt('user_id', 0);
                if ($uid > 0) {
                    $cur = (int)($db->fetchValue('SELECT newsletter_optin FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) ?? 0);
                    $db->update('users', ['newsletter_optin' => $cur === 1 ? 0 : 1], ['id' => $uid]);
                    Session::flash('success', 'Newsletter-Opt-In für Benutzer #' . $uid . ' wurde umgeschaltet.');
                }
                return Response::redirect('index.php?route=infomailer&tab=optin');
            }

            $mailFormat = $request->postString('mail_format', 'text') === 'html' ? 'html' : 'text';
            $replyMode = $request->postString('reply_mode', 'site') === 'admin' ? 'admin' : 'site';
            $subject = trim($request->postString('subject'));
            $message = trim((string)$request->post('message', ''));
            $channel = $request->postString('channel', $tab === 'pm' ? 'pm' : 'email');

            if ($action === 'save_draft') {
                $app->config()->save($db, $draftPrefix . 'subject', $subject, 'mailer');
                $app->config()->save($db, $draftPrefix . 'message', $message, 'mailer');
                if ($tab !== 'pm') {
                    $app->config()->save($db, 'infomailer_draft_email_format', $mailFormat, 'mailer');
                    $app->config()->save($db, 'infomailer_draft_email_reply', $replyMode, 'mailer');
                }
                $app->auth()->audit($app->auth()->id(), 'acp.infomailer_draft_saved', ['tab' => $tab], $request->clientIp());
                Session::flash('success', 'Entwurf wurde gespeichert.');
                return Response::redirect('index.php?route=infomailer&tab=' . rawurlencode($tab));
            }

            if ($subject === '' || $message === '') {
                Session::flash('danger', 'Bitte Betreff und Nachrichtentext ausfüllen.');
                return Response::redirect('index.php?route=infomailer&tab=' . urlencode($tab));
            }

            $audience = $request->postString('audience', 'newsletter');
            $rawRoles = $request->post('role_slugs', []);
            $roleSlugs = [];
            if (is_array($rawRoles)) {
                foreach ($rawRoles as $rs) {
                    $clean = trim((string)$rs);
                    if ($clean !== '') {
                        $roleSlugs[] = $clean;
                    }
                }
            }
            $singleRole = trim($request->postString('role_slug'));
            if ($roleSlugs === [] && $singleRole !== '') {
                $roleSlugs[] = $singleRole;
            }

            $rawGroups = $request->post('group_ids', []);
            $groupIds = [];
            if (is_array($rawGroups)) {
                foreach ($rawGroups as $gid) {
                    $gInt = (int)$gid;
                    if ($gInt > 0) {
                        $groupIds[] = $gInt;
                    }
                }
            }
            $singleGroup = $request->postInt('group_id', 0);
            if ($groupIds === [] && $singleGroup > 0) {
                $groupIds[] = $singleGroup;
            }

            $activeDays = max(1, min(3650, $request->postInt('active_days', 30)));
            $inactiveDays = max(1, min(3650, $request->postInt('inactive_days', 90)));
            $manualIds = $request->postString('manual_ids');
            $includeOptOut = $request->postBool('include_optout');

            $me = $app->auth()->user();
            if ($action === 'test_self' && $me !== null) {
                $recipients = [[
                    'id' => (int)$me['id'],
                    'username' => (string)$me['username'],
                    'nickname' => (string)($me['nickname'] ?? ''),
                    'email' => (string)$me['email'],
                    'role_slug' => (string)($me['role_slug'] ?? 'admin'),
                    'last_login_at' => (int)($me['last_login_at'] ?? 0),
                ]];
            } else {
                $recipients = $this->resolveRecipients(
                    $audience,
                    $roleSlugs,
                    $groupIds,
                    $activeDays,
                    $inactiveDays,
                    $manualIds,
                    $includeOptOut,
                    $channel === 'pm'
                );
            }

            $sent = 0;
            $failed = 0;
            $siteName = $app->config()->getString('site_name', 'MyNextCMS');
            $siteUrl = $app->config()->getString('site_url', 'http://localhost');
            $siteEmail = $app->config()->getString('site_email', 'info@localhost');
            $senderId = $app->auth()->id();
            $replyTo = ($replyMode === 'admin' && $me !== null && filter_var((string)($me['email'] ?? ''), FILTER_VALIDATE_EMAIL) !== false)
                ? (string)$me['email']
                : null;
            $rolesBySlug = [];
            foreach ($app->roles()->all() as $rRow) {
                $rolesBySlug[(string)$rRow['slug']] = (string)$rRow['label'];
            }
            $todayStr = date('d.m.Y');

            foreach ($recipients as $rcpt) {
                $displayName = trim((string)($rcpt['nickname'] ?? '')) !== ''
                    ? (string)$rcpt['nickname']
                    : (string)$rcpt['username'];
                $lastLoginTs = (int)($rcpt['last_login_at'] ?? 0);
                $lastLoginStr = $lastLoginTs > 0 ? date('d.m.Y H:i', $lastLoginTs) : 'nie';
                $statusLabel = $rolesBySlug[(string)($rcpt['role_slug'] ?? 'user')] ?? (string)($rcpt['role_slug'] ?? 'Benutzer');

                $repl = [
                    '{username}' => $displayName,
                    '{USERNAME}' => $displayName,
                    '{USERID}' => (string)$rcpt['id'],
                    '{USERSTATUS}' => $statusLabel,
                    '{LASTLOGIN}' => $lastLoginStr,
                    '{DATE}' => $todayStr,
                    '{site_name}' => $siteName,
                    '{SITENAME}' => $siteName,
                    '{site_url}' => $siteUrl,
                    '{SITEURL}' => $siteUrl,
                    '{SITEMAIL}' => $siteEmail,
                ];
                $renderedSubject = strtr($subject, $repl);
                $renderedBody = strtr($message, $repl);

                if ($channel === 'pm') {
                    try {
                        $app->pm()->send($senderId, (int)$rcpt['id'], $renderedSubject, $renderedBody);
                        $sent++;
                    } catch (\Throwable) {
                        $failed++;
                    }
                } else {
                    if ($app->mailer()->send((string)$rcpt['email'], $renderedSubject, $renderedBody, $mailFormat === 'html', $replyTo)) {
                        $sent++;
                    } else {
                        $failed++;
                    }
                }
            }

            $app->auth()->audit($senderId, 'acp.infomailer_sent', [
                'channel' => $channel,
                'audience' => $action === 'test_self' ? 'test_self' : $audience,
                'format' => $mailFormat,
                'total' => count($recipients),
                'sent' => $sent,
                'failed' => $failed,
            ], $request->clientIp());

            $report = [
                'channel' => $channel,
                'total' => count($recipients),
                'sent' => $sent,
                'failed' => $failed,
            ];
            $draftSubject = $subject;
            $draftMessage = $message;
            $draftFormat = $mailFormat;
            $draftReply = $replyMode;
        }

        $uTbl = $db->table('users');
        $optInCount = (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$uTbl} WHERE status = ? AND newsletter_optin = 1",
            [User::STATUS_ACTIVE]
        ) ?? 0);
        $activeCount = $app->users()->countActive();
        $optOutCount = max(0, $activeCount - $optInCount);

        // Live-Zähler pro Rolle
        $roleCounts = [];
        $rcRows = $db->fetchAll(
            "SELECT role_slug, COUNT(*) AS cnt FROM {$uTbl} WHERE status = ? GROUP BY role_slug",
            [User::STATUS_ACTIVE]
        );
        foreach ($rcRows as $rcr) {
            $roleCounts[(string)$rcr['role_slug']] = (int)$rcr['cnt'];
        }

        $optInUsers = $tab === 'optin'
            ? $db->fetchAll(
                "SELECT id, username, nickname, email, role_slug, is_main_admin, newsletter_optin FROM {$uTbl} WHERE status = ? ORDER BY newsletter_optin DESC, username ASC LIMIT 200",
                [User::STATUS_ACTIVE]
            )
            : [];

        $meUser = $app->auth()->user();

        return $this->admin->render('misc/infomailer', [
            'pageTitle' => 'ACP Infomailer 2.0',
            'tab' => $tab,
            'roles' => $app->roles()->all(),
            'roleCounts' => $roleCounts,
            'groups' => $app->groups()->all(),
            'optInCount' => $optInCount,
            'optOutCount' => $optOutCount,
            'activeCount' => $activeCount,
            'optInUsers' => $optInUsers,
            'report' => $report,
            'mailTransport' => strtolower($app->config()->getString('mail_transport', 'php')),
            'smtpHost' => $app->config()->getString('smtp_host', ''),
            'siteEmail' => $app->config()->getString('site_email', 'info@localhost'),
            'adminEmail' => (string)($meUser['email'] ?? ''),
            'draftFormat' => $draftFormat,
            'draftReply' => $draftReply,
            'draftSubject' => $draftSubject,
            'draftMessage' => $draftMessage,
        ]);
    }

    /**
     * @param list<string> $roleSlugs
     * @param list<int> $groupIds
     * @return list<array{id: int, username: string, nickname: string, email: string, role_slug: string, last_login_at: int}>
     */
    private function resolveRecipients(
        string $audience,
        array $roleSlugs,
        array $groupIds,
        int $activeDays,
        int $inactiveDays,
        string $manualIds,
        bool $includeOptOut,
        bool $isPm
    ): array {
        $db = $this->admin->app()->db();
        $table = $db->table('users');
        $where = ['status = ?'];
        $params = [User::STATUS_ACTIVE];

        if ($audience === 'newsletter') {
            $where[] = 'newsletter_optin = 1';
        } elseif ($audience === 'role') {
            if ($roleSlugs === []) {
                return [];
            }
            $ph = Database::placeholders(count($roleSlugs));
            $where[] = "role_slug IN ({$ph})";
            $params = array_merge($params, $roleSlugs);
            if (!$isPm && !$includeOptOut) {
                $where[] = 'newsletter_optin = 1';
            }
        } elseif ($audience === 'group') {
            if ($groupIds === []) {
                return [];
            }
            $ph = Database::placeholders(count($groupIds));
            $where[] = "group_id IN ({$ph})";
            $params = array_merge($params, $groupIds);
            if (!$isPm && !$includeOptOut) {
                $where[] = 'newsletter_optin = 1';
            }
        } elseif ($audience === 'active_days') {
            $where[] = 'last_activity_at >= ?';
            $params[] = time() - ($activeDays * 86400);
        } elseif ($audience === 'inactive_days') {
            $cutoff = time() - ($inactiveDays * 86400);
            $where[] = '((last_activity_at > 0 AND last_activity_at <= ?) OR (last_activity_at = 0 AND created_at <= ?))';
            $params[] = $cutoff;
            $params[] = $cutoff;
            if (!$isPm && !$includeOptOut) {
                $where[] = 'newsletter_optin = 1';
            }
        } elseif ($audience === 'ids') {
            $tokens = array_values(array_unique(array_filter(
                array_map('trim', preg_split('/[,;\r\n]+/', trim($manualIds)) ?: []),
                static fn(string $v): bool => $v !== ''
            )));
            if ($tokens === []) {
                return [];
            }
            $idList = [];
            $nameList = [];
            foreach ($tokens as $tok) {
                if (ctype_digit($tok) && (int)$tok > 0) {
                    $idList[] = (int)$tok;
                } else {
                    $nameList[] = strtolower($tok);
                }
            }
            $orParts = [];
            if ($idList !== []) {
                $orParts[] = 'id IN (' . Database::placeholders(count($idList)) . ')';
                $params = array_merge($params, $idList);
            }
            if ($nameList !== []) {
                $phN = Database::placeholders(count($nameList));
                $orParts[] = "LOWER(username) IN ({$phN})";
                $params = array_merge($params, $nameList);
                $orParts[] = "LOWER(nickname) IN ({$phN})";
                $params = array_merge($params, $nameList);
            }
            if ($orParts === []) {
                return [];
            }
            $where[] = '(' . implode(' OR ', $orParts) . ')';
            if (!$isPm && !$includeOptOut) {
                $where[] = 'newsletter_optin = 1';
            }
        }

        /** @var list<array{id: int, username: string, nickname: string, email: string, role_slug: string, last_login_at: int}> $rows */
        $rows = $db->fetchAll(
            "SELECT id, username, nickname, email, role_slug, last_login_at FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY id ASC',
            $params
        );
        return $rows;
    }
}
