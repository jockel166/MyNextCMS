<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Captcha;
use MyNextCMS\Services\Pagination;

/**
 * Frontend-Community-Controller: PN-Center (inkl. Anhänge & Live-JSON), Gästebuch & Portal-Umfragen.
 */
final class CommunityController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    // =====================================================================
    // PN-Center
    // =====================================================================

    public function pmList(Request $request): Response
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            Session::flash('warning', 'Bitte melden Sie sich an, um das PN-Center zu öffnen.');
            return Response::redirect('index.php?route=login');
        }
        if (!$this->app->auth()->can('pm.use')) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Ihr Konto darf derzeit keine Privaten Nachrichten nutzen.');
        }

        $rawFolder = $request->getString('folder', 'all');
        $folder = in_array($rawFolder, ['all', 'inbox', 'outbox'], true) ? $rawFolder : 'all';
        $uid = (int)$user['id'];
        $inboxMessages = $this->app->pm()->listInbox($uid, 100);
        $outboxMessages = $this->app->pm()->listOutbox($uid, 100);
        $messages = $folder === 'outbox' ? $outboxMessages : $inboxMessages;

        return $this->app->renderPage('community/pm_list', [
            'pageTitle' => 'PN-Center',
            'user' => $user,
            'folder' => $folder,
            'messages' => $messages,
            'inboxMessages' => $inboxMessages,
            'outboxMessages' => $outboxMessages,
            'inboxCount' => count($inboxMessages),
            'outboxCount' => count($outboxMessages),
            'totalAll' => count($inboxMessages) + count($outboxMessages),
            'pruneDays' => max(0, $this->app->config()->getInt('pm_auto_prune_days', 90)),
            'unreadCount' => $this->app->pm()->countUnread($uid),
        ]);
    }

    public function pmView(Request $request): Response
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            return Response::redirect('index.php?route=login');
        }

        $uid = (int)$user['id'];
        $msgId = $request->getInt('id', 0);
        $msg = $this->app->pm()->findForUser($msgId, $uid);
        if ($msg === null) {
            return $this->app->renderError(404, 'Nachricht nicht gefunden', 'Diese Private Nachricht existiert nicht oder gehört nicht zu Ihrem Postfach.');
        }

        if ((int)$msg['recipient_id'] === $uid && empty($msg['is_read'])) {
            $this->app->pm()->markAsRead($msgId, $uid);
            $msg['is_read'] = 1;
        }

        return $this->app->renderPage('community/pm_view', [
            'pageTitle' => (string)$msg['subject'] . ' – PN-Center',
            'user' => $user,
            'msg' => $msg,
            'bodyHtml' => Bbcode::toHtml((string)$msg['body']),
            'attachments' => $this->app->pm()->listAttachments($msgId),
            'isRecipient' => (int)$msg['recipient_id'] === $uid,
            'unreadCount' => $this->app->pm()->countUnread($uid),
        ]);
    }

    public function pmCompose(Request $request): Response
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            return Response::redirect('index.php?route=login');
        }
        if (!$this->app->auth()->can('pm.use')) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung zum Versenden von Privaten Nachrichten.');
        }

        $uid = (int)$user['id'];
        $error = '';
        $old = ['to' => $request->getString('to'), 'subject' => '', 'body' => ''];

        // Antwort auf vorhandene PN vorbelegen
        $replyId = $request->getInt('reply', 0);
        if ($replyId > 0 && !$request->isPost()) {
            $orig = $this->app->pm()->findForUser($replyId, $uid);
            if ($orig !== null) {
                $partnerName = (int)$orig['sender_id'] === $uid
                    ? (string)$orig['recipient_username']
                    : (string)$orig['sender_username'];
                $old['to'] = $partnerName;
                $subj = (string)$orig['subject'];
                $old['subject'] = str_starts_with(strtolower($subj), 're:') ? $subj : 'Re: ' . $subj;
                $old['body'] = '[quote=' . (string)$orig['sender_username'] . ']' . trim((string)$orig['body']) . "[/quote]\n\n";
            }
        }

        if ($request->isPost()) {
            $old = [
                'to' => $request->postString('to'),
                'subject' => $request->postString('subject'),
                'body' => (string)$request->post('body', ''),
            ];

            if (!Security::checkRateLimit('pm_send', $request->clientIp(), 20, 600)) {
                $error = $this->app->translator()->get('error.rate_limit');
            } else {
                $recipient = $this->app->users()->findByUsername($old['to']);
                if ($recipient === null || (int)$recipient['status'] !== 1) {
                    $error = 'Empfänger "' . $old['to'] . '" wurde nicht gefunden.';
                } else {
                    try {
                        $pmId = $this->app->pm()->send(
                            $uid,
                            (int)$recipient['id'],
                            $this->app->captcha()->censorText($old['subject']),
                            $this->app->captcha()->censorText($old['body'])
                        );

                        $attFile = $request->file('attachment');
                        if ($attFile !== null && (int)($attFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                            $attRes = $this->app->attachments()->uploadAttachment($attFile, 'pm', $pmId, $uid, 5242880);
                            if (!$attRes['ok']) {
                                Session::flash('warning', 'Nachricht gesendet, aber Anhang fehlgeschlagen: ' . ($attRes['error'] ?? ''));
                            }
                        }

                        Session::flash('success', 'Ihre Private Nachricht wurde an ' . (string)$recipient['username'] . ' gesendet.');
                        return Response::redirect('index.php?route=pm&folder=outbox');
                    } catch (\Throwable $ex) {
                        $error = $ex->getMessage();
                    }
                }
            }
        }

        return $this->app->renderPage('community/pm_compose', [
            'pageTitle' => 'Neue Nachricht schreiben – PN-Center',
            'user' => $user,
            'unreadCount' => $this->app->pm()->countUnread($uid),
            'error' => $error,
            'old' => $old,
        ]);
    }

    public function pmDelete(Request $request): Response
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            return Response::redirect('index.php?route=login');
        }
        $uid = (int)$user['id'];
        $deleted = 0;
        $rawIds = $request->post('ids', []);
        if (is_array($rawIds) && $rawIds !== []) {
            foreach ($rawIds as $rid) {
                $mid = (int)$rid;
                if ($mid > 0 && $this->app->pm()->deleteForUser($mid, $uid, $this->app->attachments())) {
                    $deleted++;
                }
            }
        }
        $msgId = $request->postInt('id', 0);
        if ($msgId > 0 && $this->app->pm()->deleteForUser($msgId, $uid, $this->app->attachments())) {
            $deleted++;
        }
        if ($deleted > 0) {
            Session::flash('success', $deleted === 1
                ? 'Nachricht wurde aus Ihrem Postfach entfernt.'
                : ($deleted . ' Nachrichten wurden aus Ihrem Postfach entfernt.'));
        }
        $retFolder = $request->postString('return_folder', 'all');
        if (!in_array($retFolder, ['all', 'inbox', 'outbox'], true)) {
            $retFolder = 'all';
        }
        return Response::redirect('index.php?route=pm' . ($retFolder !== 'all' ? '&folder=' . $retFolder : ''));
    }

    /**
     * Leichtgewichtiger JSON-Statusendpunkt für Live-Ungelesen-Badge & HTML5-WebAudio-Benachrichtigungston.
     */
    public function pmPollJson(Request $request): Response
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            return Response::json(['authenticated' => false, 'unread' => 0, 'sound' => 0]);
        }

        return Response::json([
            'authenticated' => true,
            'unread' => $this->app->pm()->countUnread((int)$user['id']),
            'sound' => (int)($user['pn_sound'] ?? 1),
        ]);
    }

    // =====================================================================
    // Gästebuch
    // =====================================================================

    public function guestbook(Request $request): Response
    {
        $cfg = $this->app->config();
        $canModerate = $this->app->auth()->can('guestbook.moderate');
        if (!$cfg->getBool('guestbook_enabled', true) && !$canModerate) {
            return $this->app->renderError(404, 'Gästebuch deaktiviert', 'Das Gästebuch ist derzeit deaktiviert.');
        }

        $user = $this->app->auth()->user();
        $guestsAllowed = $cfg->getBool('guestbook_guests_allowed', true);
        $canPost = ($user !== null) || $guestsAllowed;
        $allowComments = $cfg->getBool('guestbook_allow_comments', true);
        $canCommentGb = $allowComments && (($user !== null && $this->app->auth()->can('comments.create')) || ($user === null && $cfg->getBool('comment_guests_allowed', false)));
        $maxLen = max(100, min(10000, $cfg->getInt('guestbook_max_len', 10000)));
        $floodSec = $cfg->get('guestbook_flood_min') !== null
            ? max(0, min(1440, $cfg->getInt('guestbook_flood_min', 5))) * 60
            : max(0, min(86400, $cfg->getInt('guestbook_flood_sec', 300)));
        $appSecret = (string)$cfg->file('security.app_secret', 'mnc_gb');
        $error = '';
        $old = [
            'author_name' => $user !== null ? (string)$user['username'] : '',
            'author_email' => $user !== null ? (string)$user['email'] : '',
            'homepage' => $user !== null ? (string)$user['homepage'] : '',
            'body' => '',
        ];

        if ($request->isPost()) {
            $action = $request->postString('gb_action', 'create');

            if ($action === 'delete' && $canModerate) {
                $this->app->guestbook()->delete($request->postInt('id', 0));
                Session::flash('success', 'Gästebucheintrag wurde gelöscht.');
                return Response::redirect('index.php?route=guestbook');
            }
            if ($action === 'toggle_status' && $canModerate) {
                $id = $request->postInt('id', 0);
                $row = $this->app->guestbook()->findById($id);
                if ($row !== null) {
                    $nextStatus = (string)$row['status'] === 'approved' ? 'hidden' : 'approved';
                    $this->app->guestbook()->setStatus($id, $nextStatus);
                    Session::flash('success', $nextStatus === 'approved' ? 'Gästebucheintrag wurde aktiviert.' : 'Gästebucheintrag wurde deaktiviert.');
                }
                return Response::redirect('index.php?route=guestbook');
            }
            if ($action === 'admin_reply' && $canModerate) {
                $id = $request->postInt('id', 0);
                if ($id > 0) {
                    $this->app->guestbook()->setAdminReply($id, $request->postString('admin_reply'));
                    Session::flash('success', 'Team-Antwort wurde gespeichert.');
                }
                return Response::redirect('index.php?route=guestbook#gb-' . $id);
            }
            if ($action === 'bulk_activate' && $canModerate) {
                $this->app->guestbook()->setAllStatus('approved');
                Session::flash('success', 'Alle Gästebucheinträge wurden aktiviert.');
                return Response::redirect('index.php?route=guestbook');
            }
            if ($action === 'bulk_deactivate' && $canModerate) {
                $this->app->guestbook()->setAllStatus('hidden');
                Session::flash('success', 'Alle Gästebucheinträge wurden deaktiviert.');
                return Response::redirect('index.php?route=guestbook');
            }

            if ($action === 'comment_delete' && ($canModerate || $this->app->auth()->can('comments.moderate'))) {
                $cid = $request->postInt('comment_id', 0);
                if ($cid > 0) {
                    $this->app->comments()->delete($cid);
                    Session::flash('success', 'Kommentar wurde gelöscht.');
                }
                return Response::redirect('index.php?route=guestbook');
            }

            if ($action === 'comment_create') {
                $entryId = $request->postInt('entry_id', 0);
                if (!$allowComments || !$canCommentGb || $entryId <= 0 || $this->app->guestbook()->findById($entryId) === null) {
                    Session::flash('warning', 'Kommentare zu diesem Gästebucheintrag sind nicht verfügbar.');
                    return Response::redirect('index.php?route=guestbook');
                }
                if ($user === null && !$this->app->captcha()->verify($request)) {
                    Session::flash('danger', 'Die Sicherheitsfrage (Captcha) wurde nicht korrekt beantwortet.');
                    return Response::redirect('index.php?route=guestbook');
                }
                $cmMax = max(100, min(10000, $cfg->getInt('comment_max_len', 10000)));
                $cmBody = $this->app->captcha()->censorText($request->postString('comment_body'));
                if (mb_strlen($cmBody) < 2 || mb_strlen($cmBody) > $cmMax) {
                    Session::flash('danger', 'Der Kommentar muss zwischen 2 und ' . $cmMax . ' Zeichen lang sein.');
                    return Response::redirect('index.php?route=guestbook');
                }
                $cmAuthorId = $user !== null ? (int)$user['id'] : 0;
                $cmAuthor = $user !== null
                    ? (string)$user['username']
                    : trim($this->app->captcha()->censorText(mb_substr($request->postString('comment_author', 'Gast'), 0, 64)));
                if ($cmAuthor === '') {
                    $cmAuthor = 'Gast';
                }
                $cmMod = $cfg->getBool('comment_moderate', false) && !$canModerate && !$this->app->auth()->can('comments.moderate');
                $this->app->comments()->create('guestbook', $entryId, $cmAuthorId, $cmAuthor, $cmBody, $request->clientIp(), $cmMod ? 'pending' : 'approved');
                $this->app->notifyEvent(
                    'comment',
                    'Neuer Gästebuch-Kommentar von ' . $cmAuthor,
                    "Neuer Kommentar zu Gästebucheintrag #{$entryId}:\n\n" . mb_substr($cmBody, 0, 400),
                    $cmAuthorId
                );
                Session::flash('success', $cmMod ? 'Ihr Kommentar wird nach Prüfung freigeschaltet.' : 'Kommentar wurde gespeichert.');
                return Response::redirect('index.php?route=guestbook#gb-' . $entryId);
            }

            if (!$canPost) {
                Session::flash('warning', 'Bitte melden Sie sich an, um ins Gästebuch zu schreiben.');
                return Response::redirect('index.php?route=guestbook');
            }

            $old = [
                'author_name' => $user !== null ? (string)$user['username'] : $request->postString('author_name'),
                'author_email' => $user !== null ? (string)$user['email'] : $request->postString('author_email'),
                'homepage' => $request->postString('homepage'),
                'discord' => $request->postString('discord'),
                'title' => $request->postString('title'),
                'show_email' => $request->postBool('show_email'),
                'notify_comments' => $request->postBool('notify_comments'),
                'body' => (string)$request->post('body', ''),
            ];

            if (!$canModerate && $floodSec > 0 && !Security::checkRateLimit('guestbook_flood', $request->clientIp(), 1, $floodSec)) {
                $waitLabel = $floodSec >= 60 ? ((int)ceil($floodSec / 60) . ' Min.') : ($floodSec . ' Sek.');
                $error = 'Spamschutz aktiv: Bitte warten Sie ' . $waitLabel . ', bevor Sie einen weiteren Gästebucheintrag absenden.';
            } elseif (!$canModerate && $floodSec === 0 && !Security::checkRateLimit('guestbook_post', $request->clientIp(), 10, 300)) {
                $error = $this->app->translator()->get('error.rate_limit');
            } elseif (mb_strlen(trim($old['body'])) > $maxLen) {
                $error = 'Der Gästebucheintrag darf maximal ' . $maxLen . ' Zeichen lang sein.';
            } elseif ($user === null && $request->post('_mnc_form_ts') !== null && !Captcha::verifyFormGuard($request, $appSecret, 1)) {
                $error = 'Spam-Prüfung fehlgeschlagen. Bitte warten Sie kurz und versuchen Sie es erneut.';
            } elseif ($user === null && !$this->app->captcha()->verify($request)) {
                $error = 'Die Sicherheitsfrage (Captcha) wurde nicht korrekt beantwortet.';
            } else {
                try {
                    $cleanBody = $this->app->captcha()->censorText($old['body']);
                    $cleanTitle = mb_substr(trim($this->app->captcha()->censorText($old['title'])), 0, 120);
                    $storedBody = $cleanTitle !== '' ? "[gbtitle]{$cleanTitle}[/gbtitle]\n" . $cleanBody : $cleanBody;
                    $moderate = $cfg->getBool('guestbook_moderate', false) && !$canModerate;
                    $this->app->guestbook()->create(
                        $user !== null ? (int)$user['id'] : 0,
                        $old['author_name'],
                        $storedBody,
                        $old['author_email'],
                        $old['homepage'],
                        $request->clientIp(),
                        $moderate ? 'pending' : 'approved'
                    );
                    $this->app->notifyEvent(
                        'guestbook',
                        'Neuer Gästebuch-Eintrag von ' . $old['author_name'],
                        "Neuer Eintrag im Gästebuch von {$old['author_name']}:\n\n" . mb_substr($cleanBody, 0, 400),
                        $user !== null ? (int)$user['id'] : 0
                    );
                    Session::flash('success', $moderate
                        ? 'Vielen Dank! Ihr Eintrag wurde gespeichert und wird nach Prüfung freigeschaltet.'
                        : 'Vielen Dank für Ihren Eintrag im Gästebuch!');
                    return Response::redirect('index.php?route=guestbook');
                } catch (\Throwable $ex) {
                    $error = $ex->getMessage();
                }
            }
        }

        $page = max(1, $request->getInt('page', 1));
        $perPage = max(1, min(100, $cfg->getInt('guestbook_per_page', 8)));
        $list = $this->app->guestbook()->listEntries(!$canModerate, $page, $perPage);
        $inactiveCount = $canModerate ? $this->app->guestbook()->countInactive() : 0;
        $totalPages = max(1, (int)ceil($list['total'] / $perPage));
        $pagination = new Pagination($list['total'], $perPage, $page);
        $gbTitle = trim($cfg->getString('guestbook_title', 'Gästebuch')) ?: 'Gästebuch';

        $commentsByEntry = [];
        if ($allowComments) {
            $cmOrder = $cfg->getString('comment_order', 'desc');
            foreach ($list['items'] as $row) {
                $eid = (int)$row['id'];
                $commentsByEntry[$eid] = $this->app->comments()->listForTarget('guestbook', $eid, true, $cmOrder);
            }
        }

        return $this->app->renderPage('community/guestbook', [
            'pageTitle' => $gbTitle,
            'gbTitle' => $gbTitle,
            'gbWelcome' => trim($cfg->getString('guestbook_welcome', '')),
            'gbMaxLen' => $maxLen,
            'gbAllowComments' => $allowComments,
            'gbAllowBbcode' => $cfg->getBool('guestbook_allow_bbcode', true),
            'gbAllowImages' => $cfg->getBool('guestbook_allow_images', true),
            'gbAllowSmilies' => $cfg->getBool('guestbook_allow_smilies', true),
            'canCommentGb' => $canCommentGb,
            'commentsByEntry' => $commentsByEntry,
            'canPost' => $canPost,
            'entries' => $list['items'],
            'total' => $list['total'],
            'inactiveCount' => $inactiveCount,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'isNewView' => $request->getInt('new', 0) === 1 || ($request->isPost() && $error !== ''),
            'openForm' => $error !== '' || $request->getInt('new', 0) === 1,
            'paginationHtml' => $pagination->render('index.php?route=guestbook'),
            'canModerate' => $canModerate,
            'error' => $error,
            'old' => $old,
            'formGuardHtml' => $user === null ? Captcha::renderFormGuard($appSecret) : '',
            'captchaHtml' => $user === null ? $this->app->captcha()->renderWidget() : '',
        ]);
    }

    // =====================================================================
    // Portal-Umfragen
    // =====================================================================

    public function polls(Request $request): Response
    {
        $user = $this->app->auth()->user();
        $uid = $user !== null ? (int)$user['id'] : 0;
        $cfg = $this->app->config();
        $canModerate = $this->app->auth()->can('comments.moderate') || $this->app->auth()->can('polls.manage');

        $all = $this->app->polls()->listAll($uid, $request->clientIp());
        $visible = [];
        foreach ($all as $p) {
            if ($this->app->auth()->hasMinRole((string)$p['min_role'])) {
                $visible[] = $p;
            }
        }

        $selectedId = $request->getInt('id', $request->postInt('poll_id', 0));
        $selectedPoll = null;
        foreach ($visible as $p) {
            if ($selectedId > 0 && (int)$p['id'] === $selectedId) {
                $selectedPoll = $p;
                break;
            }
        }
        if ($selectedPoll === null && $visible !== []) {
            $selectedPoll = $visible[0];
        }

        if ($request->isPost() && $selectedPoll !== null) {
            $pollAction = $request->postString('poll_action');
            $pid = (int)$selectedPoll['id'];
            if ($pollAction === 'comment_delete' && $canModerate) {
                $cid = $request->postInt('comment_id', 0);
                if ($cid > 0) {
                    $this->app->comments()->delete($cid);
                    Session::flash('success', 'Kommentar wurde gelöscht.');
                }
                return Response::redirect('index.php?route=polls&id=' . $pid . '#comments');
            }
            if ($pollAction === 'comment_create') {
                $allowGuestCm = $cfg->getBool('comment_allow_guests', true);
                if (empty($selectedPoll['allow_comments']) && array_key_exists('allow_comments', $selectedPoll)) {
                    Session::flash('warning', 'Kommentare sind für diese Abstimmung deaktiviert.');
                    return Response::redirect('index.php?route=polls&id=' . $pid);
                }
                if ($user === null && !$allowGuestCm) {
                    Session::flash('warning', 'Bitte melden Sie sich an, um zu kommentieren.');
                    return Response::redirect('index.php?route=login');
                }
                if ($user === null && !$this->app->captcha()->verify($request)) {
                    Session::flash('danger', 'Die Sicherheitsfrage (Captcha) wurde nicht korrekt beantwortet.');
                    return Response::redirect('index.php?route=polls&id=' . $pid . '#comment-form');
                }
                $cmMax = max(100, min(10000, $cfg->getInt('comment_max_len', 10000)));
                $cmBody = $this->app->captcha()->censorText($request->postString('comment_body'));
                if (mb_strlen($cmBody) < 2 || mb_strlen($cmBody) > $cmMax) {
                    Session::flash('danger', 'Der Kommentar muss zwischen 2 und ' . $cmMax . ' Zeichen lang sein.');
                    return Response::redirect('index.php?route=polls&id=' . $pid . '#comment-form');
                }
                $cmAuthor = $user !== null
                    ? (string)$user['username']
                    : trim($this->app->captcha()->censorText(mb_substr($request->postString('comment_author', 'Gast'), 0, 64)));
                if ($cmAuthor === '') {
                    $cmAuthor = 'Gast';
                }
                $cmMod = $cfg->getBool('comment_moderate', false) && !$canModerate;
                $this->app->comments()->create('poll', $pid, $uid, $cmAuthor, $cmBody, $request->clientIp(), $cmMod ? 'pending' : 'approved');
                Session::flash('success', $cmMod ? 'Ihr Kommentar wird nach Prüfung freigeschaltet.' : 'Ihr Kommentar wurde gespeichert.');
                return Response::redirect('index.php?route=polls&id=' . $pid . '#comments');
            }
        }

        // Kommentar-Zähler pro Abstimmung + Kommentare der ausgewählten Abstimmung laden
        $pollIds = array_map(static fn(array $p): int => (int)$p['id'], $visible);
        $commentCounts = $this->app->comments()->countByTargets('poll', $pollIds);
        $pollComments = [];
        if ($selectedPoll !== null) {
            $pollComments = $this->app->comments()->listForTarget('poll', (int)$selectedPoll['id'], true, $cfg->getString('comment_order', 'asc'));
        }

        return $this->app->renderPage('community/polls', [
            'pageTitle' => 'Abstimmungen',
            'polls' => $visible,
            'selectedPoll' => $selectedPoll,
            'commentCounts' => $commentCounts,
            'pollComments' => $pollComments,
            'canCommentPoll' => $user !== null || $cfg->getBool('comment_allow_guests', true),
            'canModerateComments' => $canModerate,
            'captchaHtml' => $user === null ? $this->app->captcha()->renderWidget() : '',
        ]);
    }

    public function pollVote(Request $request): Response
    {
        $pollId = $request->postInt('poll_id', 0);
        $poll = $this->app->polls()->findById($pollId);
        if ($poll === null || !$this->app->auth()->hasMinRole((string)$poll['min_role'])) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Sie dürfen an dieser Umfrage nicht teilnehmen.');
        }

        $rawOpts = $request->post('option_ids', []);
        $optIds = is_array($rawOpts) ? array_map('intval', $rawOpts) : [(int)$rawOpts];

        $res = $this->app->polls()->vote($pollId, $optIds, $this->app->auth()->id(), $request->clientIp());
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Vielen Dank für Ihre Stimme!' : (string)($res['error'] ?? 'Abstimmung fehlgeschlagen.'));

        $returnTo = $request->postString('return_to', 'polls');
        $safeTarget = in_array($returnTo, ['home', 'polls'], true) ? $returnTo : 'polls';
        return Response::redirect('index.php?route=' . $safeTarget);
    }
}
