<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\UserAwards;

require_once __DIR__ . '/AwardService.php';
require_once __DIR__ . '/AwardAdminRenderer.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;
use MyNextCMS\Services\UrlRewriter;

/**
 * 1-Klick-AddOn #11: User Awards 2.0 (100 % Clean-Room, 0 Kürzungen, 0 Core-Patches).
 * Übersicht, Legende, Forum-Award-Auswahl + direkte Anzeige im Forum unter dem Avatar,
 * Profil-Tab „Awards“, Persönlicher Bereich, Seitenbox-Widget & 4-Tab-ACP.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.user_awards', 'Auszeichnungen anlegen & an Benutzer vergeben');
        $manager->registerAdminMenuGroup('user_awards', 'User Award', 'award', 100);
        $manager->registerAdminMenu('user_awards', 'user-awards', 'Alle Awards', 'award', 'plugin.user_awards', 10);
        $manager->registerAdminMenu('user_awards', 'user-awards&tab=edit', 'Award erstellen', 'plus', 'plugin.user_awards', 20);
        $manager->registerAdminMenu('user_awards', 'user-awards&tab=assign', 'User zuweisen', 'users', 'plugin.user_awards', 30);
        $manager->registerAdminMenu('user_awards', 'user-awards&tab=config', 'Konfiguration', 'settings', 'plugin.user_awards', 40);

        $manager->frontendRouter()->add('awards', fn(Request $r, App $app): Response => $this->handleFrontend($r, $app), ['GET', 'POST']);
        $manager->adminRouter()->add('user-awards', static fn(Request $r, AdminApp $admin): Response => AwardAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.user_awards');

        // Seitenbox-Widget: Neueste Auszeichnungen
        $manager->registerWidget('user_awards_box', 'Auszeichnungen', function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=awards">Alle Awards öffnen</a>';
            }
            return $this->renderSidebarWidget($app, $zone);
        }, 'left');

        // Profil-Tab „Awards“ (Basis-Container; echte Award-Karten werden via layout.after_footer 100 % ohne Core-Patch befüllt!)
        $manager->registerProfileTab('awards', 'Awards', static function (array $profile): string {
            $uid = (int)($profile['id'] ?? 0);
            $uname = Security::escape((string)($profile['username'] ?? ''));
            return '<div id="mnc-prof-awards-slot" data-mnc-aw-uid="' . $uid . '">'
                . '<div class="mnc-aw-prof-head"><h2>Auszeichnungen von ' . $uname . '</h2>'
                . '<div class="mnc-aw-prof-links"><a href="index.php?route=awards&amp;mode=legend">Legende</a> &middot; <a href="index.php?route=awards">Alle Awards</a></div></div>'
                . '<div id="mnc-prof-awards-body"><p class="mnc-muted">Alle verliehenen Auszeichnungen von ' . $uname . ': '
                . '<a href="index.php?route=awards&amp;user=' . $uid . '">Übersicht öffnen</a></p></div>'
                . '</div>';
        }, 'shield');

        // Dashboard-Zeile im Persönlichen Bereich
        $manager->events()->listen('account.dashboard_rows', static function (array $rows, array $user, App $app): array {
            AwardService::ensureSchema($app->db());
            $cfg = AwardService::getConfig($app->config());
            if (empty($cfg['enabled'])) {
                return $rows;
            }
            $uid = (int)($user['id'] ?? 0);
            $cnt = $uid > 0 ? count(AwardService::userAwards($app->db(), $uid, true)) : 0;
            $links = [
                ['url' => 'index.php?route=awards&user=' . $uid, 'label' => 'Meine Awards [ ' . $cnt . ' ]'],
            ];
            if (!empty($cfg['forum_enabled']) && $cnt > 0) {
                $links[] = ['url' => 'index.php?route=awards&mode=choose', 'label' => 'Mein Forum-Award'];
            }
            $links[] = ['url' => 'index.php?route=awards', 'label' => 'Alle Awards'];
            $links[] = ['url' => 'index.php?route=awards&mode=legend', 'label' => 'Legende'];
            $rows[] = [
                'icon' => 'award',
                'description' => $cnt > 0
                    ? "Sie wurden mit {$cnt} Award(s) ausgezeichnet. Sehen Sie hier Ihre Auszeichnungen & wählen Sie Ihren Forum-Award."
                    : 'Sehen Sie hier alle Community-Auszeichnungen und die Award-Legende.',
                'links' => $links,
            ];
            return $rows;
        }, 20);

        // Theme-bewusstes CSS
        $manager->events()->listen('layout.before_header', static function (string $html): string {
            return $html . self::frontendCss();
        }, 27);

        // 0-Core-Patch Injektion für: (1) Profil-Tab Awards live befüllen, (2) Forum-Award unter dem Avatar im Forenthema
        $manager->events()->listen('layout.after_footer', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App) {
                return $html;
            }
            AwardService::ensureSchema($app->db());
            $cfg = AwardService::getConfig($app->config());
            if (empty($cfg['enabled'])) {
                return $html;
            }
            $route = (string)($ctx['route'] ?? '');
            $req = $ctx['request'] ?? null;
            $basePrefix = ($req instanceof Request)
                ? (rtrim(UrlRewriter::detectBasePath($req, false), '/') . '/')
                : '/';

            if ($route === 'profile') {
                $profId = $req instanceof Request ? $req->getInt('id', 0) : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
                if ($profId > 0) {
                    return $html . self::renderProfileTabHydration($app, $cfg, $profId, $basePrefix);
                }
            }
            if ($route === 'forum-topic' && !empty($cfg['forum_enabled'])) {
                $topicId = $req instanceof Request ? $req->getInt('id', 0) : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
                if ($topicId > 0) {
                    return $html . self::renderForumAwardsInjection($app, $cfg, $topicId, $basePrefix);
                }
            }
            return $html;
        }, 16);
    }

    public function install(Database $db, Config $config): void
    {
        AwardService::ensureSchema($db);
        $config->save($db, 'plug_user_awards_enabled', true, AwardService::CONFIG_GROUP);
        if ($config->get(AwardService::CONFIG_KEY, null) === null) {
            AwardService::saveConfig($db, $config, AwardService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        AwardService::dropSchema($db);
        $config->save($db, 'plug_user_awards_enabled', false, AwardService::CONFIG_GROUP);
    }

    // =========================================================================
    // 1. SEITENBOX-WIDGET
    // =========================================================================

    private function renderSidebarWidget(App $app, string $zone): string
    {
        $db = $app->db();
        AwardService::ensureSchema($db);
        $cfg = AwardService::getConfig($app->config());
        if (empty($cfg['enabled'])) {
            return '';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $grants = $db->fetchAll(
            'SELECT ua.user_id, a.id AS award_id, a.title, a.description, a.icon_name, a.badge_color, a.image_file,
                    u.username, u.role_slug, u.is_main_admin
             FROM ' . $db->table(AwardService::TABLE_GRANTS) . ' ua
             INNER JOIN ' . $db->table(AwardService::TABLE_AWARDS) . ' a ON a.id = ua.award_id AND a.is_active = 1
             INNER JOIN ' . $db->table('users') . ' u ON u.id = ua.user_id AND u.status = 1
             ORDER BY ua.awarded_at DESC, ua.id DESC LIMIT 4'
        );
        if ($grants === []) {
            return '<p class="mnc-muted" style="margin:0 0 6px;">Noch keine Awards verliehen.</p>'
                . '<div style="font-size:0.8rem;"><a href="index.php?route=awards&amp;mode=legend">Legende &raquo;</a></div>';
        }
        $html = '<ul class="mnc-widget-list">';
        foreach ($grants as $g) {
            $uHtml = $sc->renderUsername((string)$g['username'], (string)$g['role_slug'], $zone, 'index.php?route=profile&id=' . (int)$g['user_id'] . '&tab=awards', !empty($g['is_main_admin']));
            $gfx = AwardService::renderAwardGraphic($g, $cfg, '', true);
            $html .= '<li style="display:flex;align-items:center;gap:8px;padding:4px 0;">'
                . '<a href="index.php?route=awards&amp;mode=legend" style="flex-shrink:0;">' . $gfx . '</a>'
                . '<span style="min-width:0;line-height:1.25;">' . $uHtml . '<br><small class="mnc-muted">' . $e((string)$g['title']) . '</small></span></li>';
        }
        return $html . '</ul><div style="margin-top:6px;display:flex;justify-content:space-between;font-size:0.79rem;">'
            . '<a href="index.php?route=awards">Alle Awards</a><a href="index.php?route=awards&amp;mode=legend">Legende &raquo;</a></div>';
    }

    // =========================================================================
    // 2. FRONTEND-CONTROLLER (OVERVIEW / USER / LEGEND / CHOOSE FORUM-AWARD)
    // =========================================================================

    private function handleFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        AwardService::ensureSchema($db);
        $cfg = AwardService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $curUid = $app->auth()->id();
        $isAdmin = $app->auth()->can('plugin.user_awards');

        if (empty($cfg['enabled']) && !$isAdmin) {
            return Response::html($app->view()->render('layout', [
                'pageTitle' => 'User Awards',
                'content'   => '<section class="mnc-card"><h1>User Awards</h1><p class="mnc-muted">Das Award-System ist derzeit deaktiviert.</p></section>',
            ]));
        }

        $mode = strtolower(trim($request->getString('mode', 'overview')));
        if (!in_array($mode, ['overview', 'legend', 'choose'], true)) {
            $mode = 'overview';
        }
        $filterUid = max(0, $request->getInt('user', 0));

        // POST: Eigenen Forum-Award wählen
        if ($request->isPost()) {
            $act = $request->postString('aw_action');
            if ($act === 'choose_forum_award') {
                if ($curUid <= 0 || empty($cfg['forum_enabled'])) {
                    Session::flash('error', 'Forum-Award-Auswahl ist derzeit nicht verfügbar.');
                } else {
                    $aid = max(0, $request->postInt('award_id', 0));
                    if (AwardService::setUserForumAward($db, $curUid, $aid)) {
                        Session::flash('success', $aid > 0 ? 'Ihr Forum-Award wurde gespeichert und wird ab sofort im Forum angezeigt.' : 'Ihr Forum-Award wurde ausgeblendet.');
                    } else {
                        Session::flash('error', 'Ungültige Award-Auswahl.');
                    }
                }
                return Response::redirect('index.php?route=awards&mode=choose');
            }
        }

        $awardedUsers = AwardService::usersWithAwards($db, true);
        $myAwardsCount = $curUid > 0 ? count(AwardService::userAwards($db, $curUid, true)) : 0;
        $pageTitle = 'Übersicht der User Awards';
        $body = '';

        // ---------------------------------------------------------------------
        // ANSICHT A: LEGENDE DER USER AWARDS (mode=legend)
        // ---------------------------------------------------------------------
        if ($mode === 'legend') {
            $pageTitle = 'Legende der User Awards';
            $awards = AwardService::allAwards($db, true);
            $cntByAw = [];
            $tG = $db->table(AwardService::TABLE_GRANTS);
            $tU = $db->table('users');
            foreach ($db->fetchAll("SELECT ua.award_id, COUNT(DISTINCT ua.user_id) AS cnt FROM {$tG} ua INNER JOIN {$tU} u ON u.id = ua.user_id AND u.status = 1 GROUP BY ua.award_id") as $cr) {
                $cntByAw[(int)$cr['award_id']] = (int)$cr['cnt'];
            }

            $hero = '<header class="mnc-aw-hero">'
                . '<div><div class="mnc-aw-kicker">Auszeichnungen &middot; Legende</div><h1 class="mnc-aw-title">Legende der User Awards</h1></div>'
                . '<div class="mnc-aw-pills">'
                . '<span class="mnc-aw-pill">' . count($awards) . ' Awards</span>'
                . '<a class="mnc-aw-pill is-btn" href="index.php?route=awards">&larr; zurück zur Übersicht</a>'
                . '</div></header>';

            $cards = '';
            foreach ($awards as $a) {
                $aid = (int)$a['id'];
                $cnt = (int)($cntByAw[$aid] ?? 0);
                $linkHtml = (string)($a['link_url'] ?? '') !== ''
                    ? '<a href="' . $e((string)$a['link_url']) . '" target="_blank" rel="noopener">' . $e((string)$a['link_url']) . '</a>'
                    : 'Keine Angabe';
                $creator = (string)($a['created_by_name'] ?? '') !== '' ? $e((string)$a['created_by_name']) : 'Team';
                $dt = !empty($a['created_at']) ? date('d.m.Y', (int)$a['created_at']) : '–';
                $gfx = AwardService::renderAwardGraphic($a, $cfg, '', false);
                if ((string)($a['link_url'] ?? '') !== '') {
                    $gfx = '<a href="' . $e((string)$a['link_url']) . '" target="_blank" rel="noopener">' . $gfx . '</a>';
                }

                $cards .= '<article class="mnc-aw-leg-card">'
                    . '<div class="mnc-aw-leg-gfx">' . $gfx . '</div>'
                    . '<div class="mnc-aw-leg-info">'
                    . '<div class="mnc-aw-leg-top"><strong>' . $e((string)$a['title']) . '</strong>'
                    . '<span class="mnc-aw-cnt-pill">' . $cnt . '&times; vergeben</span></div>'
                    . '<div class="mnc-aw-leg-desc">' . $e((string)$a['description']) . '</div>'
                    . '<div class="mnc-aw-leg-meta">Link: ' . $linkHtml . ' &middot; Ersteller: ' . $creator . ' &middot; ' . $dt . '</div>'
                    . '</div></article>';
            }
            if ($cards === '') {
                $cards = '<div class="mnc-aw-empty">Noch keine Auszeichnungen vorhanden.</div>';
            }
            $body = $hero . '<div class="mnc-aw-leg-list">' . $cards . '</div>';
        }

        // ---------------------------------------------------------------------
        // ANSICHT B: MEIN FORUM-AWARD WÄHLEN (mode=choose)
        // ---------------------------------------------------------------------
        elseif ($mode === 'choose') {
            $pageTitle = 'Mein Forum-Award';
            $hero = '<header class="mnc-aw-hero">'
                . '<div><div class="mnc-aw-kicker">Auszeichnungen &middot; Forum</div><h1 class="mnc-aw-title">Mein Forum-Award</h1></div>'
                . '<div class="mnc-aw-pills">'
                . '<a class="mnc-aw-pill is-btn" href="index.php?route=awards">&larr; zurück zur Übersicht</a>'
                . '<a class="mnc-aw-pill is-btn" href="index.php?route=awards&amp;mode=legend">Legende einsehen</a>'
                . '</div></header>';

            if ($curUid <= 0) {
                $body = $hero . '<div class="mnc-alert mnc-alert-error">Bitte melden Sie sich an, um Ihren Forum-Award auszuwählen.</div>';
            } elseif (empty($cfg['forum_enabled'])) {
                $body = $hero . '<div class="mnc-aw-empty">Die Forum-Award-Anzeige ist derzeit deaktiviert.</div>';
            } else {
                $myAws = AwardService::userAwards($db, $curUid, true);
                if ($myAws === []) {
                    $body = $hero . '<div class="mnc-aw-empty">Sie haben aktuell noch keinen Award erhalten. Sobald Sie ausgezeichnet wurden, können Sie hier Ihren Favoriten für das Forum wählen.</div>';
                } else {
                    $curChoice = AwardService::getUserForumAwardId($db, $curUid);
                    $opts = '<label class="mnc-aw-choose-row"><input type="radio" name="award_id" value="0"' . ($curChoice === 0 ? ' checked' : '') . '> <span><strong>Keinen Forum-Award im Forum anzeigen</strong></span></label>';
                    foreach ($myAws as $ma) {
                        $aid = (int)$ma['award_id'];
                        $opts .= '<label class="mnc-aw-choose-row' . ($curChoice === $aid ? ' is-selected' : '') . '">'
                            . '<input type="radio" name="award_id" value="' . $aid . '"' . ($curChoice === $aid ? ' checked' : '') . '>'
                            . '<span class="mnc-aw-choose-gfx">' . AwardService::renderAwardGraphic($ma, $cfg, '', false) . '</span>'
                            . '<span><strong>' . $e((string)$ma['title']) . '</strong><br><small class="mnc-muted">' . $e((string)$ma['description']) . '</small></span>'
                            . '</label>';
                    }
                    $body = $hero . '<form method="post" action="index.php?route=awards&amp;mode=choose" class="mnc-aw-panel">'
                        . AwardService::csrfInput() . '<input type="hidden" name="aw_action" value="choose_forum_award">'
                        . '<div class="mnc-aw-panel-head">Wählen Sie den Award, der unter Ihrem Avatar im Forum angezeigt wird:</div>'
                        . '<div style="padding:14px;display:flex;flex-direction:column;gap:9px;">' . $opts
                        . '<div style="text-align:right;margin-top:6px;"><button type="submit" class="mnc-btn mnc-btn-primary">Forum-Award speichern</button></div>'
                        . '</div></form>';
                }
            }
        }

        // ---------------------------------------------------------------------
        // ANSICHT C: EINZEL-USER-FILTER (&user=<id>) ODER ÜBERSICHT ALLER MITGLIEDER
        // ---------------------------------------------------------------------
        else {
            $heroBtns = '<span class="mnc-aw-pill">' . count($awardedUsers) . ' Mitglieder</span>'
                . '<a class="mnc-aw-pill is-btn" href="index.php?route=awards&amp;mode=legend">Legende einsehen</a>';
            if (!empty($cfg['forum_enabled']) && $curUid > 0 && $myAwardsCount > 0) {
                $heroBtns .= '<a class="mnc-aw-pill is-btn is-accent" href="index.php?route=awards&amp;mode=choose">Mein Forum-Award</a>';
            }
            if ($filterUid > 0) {
                $heroBtns .= '<a class="mnc-aw-pill is-btn" href="index.php?route=awards">Alle Mitglieder anzeigen</a>';
            }

            $hero = '<header class="mnc-aw-hero">'
                . '<div><div class="mnc-aw-kicker">Community &middot; Auszeichnungen</div><h1 class="mnc-aw-title">Übersicht der User Awards</h1></div>'
                . '<div class="mnc-aw-pills">' . $heroBtns . '</div></header>';

            if ($filterUid > 0) {
                $u = $db->fetchOne('SELECT id, username, role_slug, is_main_admin FROM ' . $db->table('users') . ' WHERE id = ? AND status = 1', [$filterUid]);
                $uAws = AwardService::userAwards($db, $filterUid, true);
                $fAwId = AwardService::getUserForumAwardId($db, $filterUid);
                if ($u === null || $uAws === []) {
                    $body = $hero . '<div class="mnc-aw-empty">Für dieses Mitglied liegen aktuell keine aktiven Auszeichnungen vor.</div>';
                } else {
                    $uHtml = $sc->renderUsername((string)$u['username'], (string)$u['role_slug'], 'body', 'index.php?route=profile&id=' . $filterUid . '&tab=awards', !empty($u['is_main_admin']));
                    $body = $hero . self::renderUserAwardCard($uHtml, $uAws, $fAwId, $cfg, true);
                }
            } else {
                $perPage = (int)$cfg['per_page_front'];
                $page = max(1, $request->getInt('page', 1));
                $totalU = count($awardedUsers);
                $totalPages = max(1, (int)ceil($totalU / $perPage));
                if ($page > $totalPages) {
                    $page = $totalPages;
                }
                $sliceU = array_slice($awardedUsers, ($page - 1) * $perPage, $perPage);
                $uIds = array_map(static fn(array $r): int => (int)$r['id'], $sliceU);
                $forumMap = AwardService::forumAwardsForUsers($db, $uIds);

                $cardsHtml = '';
                foreach ($sliceU as $u) {
                    $uid = (int)$u['id'];
                    $uAws = AwardService::userAwards($db, $uid, true);
                    if ($uAws === []) {
                        continue;
                    }
                    $fAwId = isset($forumMap[$uid]) ? (int)$forumMap[$uid]['id'] : 0;
                    $uHtml = $sc->renderUsername((string)$u['username'], (string)$u['role_slug'], 'body', 'index.php?route=profile&id=' . $uid . '&tab=awards', !empty($u['is_main_admin']));
                    $cardsHtml .= self::renderUserAwardCard($uHtml, $uAws, $fAwId, $cfg, false);
                }
                if ($cardsHtml === '') {
                    $cardsHtml = '<div class="mnc-aw-empty">Noch keine Benutzer mit Awards ausgezeichnet.</div>';
                }
                $pager = '';
                if ($totalPages > 1) {
                    $pl = [];
                    for ($i = 1; $i <= $totalPages; $i++) {
                        $pl[] = $i === $page ? ('<strong>(' . $i . ')</strong>') : ('<a href="index.php?route=awards&amp;page=' . $i . '">' . $i . '</a>');
                    }
                    $pager = '<div class="mnc-aw-pager">Seiten (' . $totalPages . '): ' . implode(' ', $pl) . '</div>';
                }
                $body = $hero . $cardsHtml . $pager;
            }
        }

        return Response::html($app->view()->render('layout', [
            'pageTitle' => $pageTitle,
            'content'   => '<div class="mnc-aw-wrap">' . $body . '</div>',
        ]));
    }

    /**
     * Rendert die Award-Karte für ein einzelnes Mitglied.
     *
     * @param list<array<string, mixed>> $awards
     * @param array<string, mixed> $cfg
     */
    private static function renderUserAwardCard(string $userLinkHtml, array $awards, int $forumAwardId, array $cfg, bool $showReason): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $cnt = count($awards);
        $chips = '';
        foreach ($awards as $a) {
            $isForum = ($forumAwardId > 0 && (int)$a['award_id'] === $forumAwardId);
            $gfx = AwardService::renderAwardGraphic($a, $cfg, '', false);
            $link = (string)($a['link_url'] ?? '');
            if ($link !== '') {
                $gfx = '<a href="' . $e($link) . '" target="_blank" rel="noopener">' . $gfx . '</a>';
            }
            $dt = !empty($a['awarded_at']) ? date('d.m.Y', (int)$a['awarded_at']) : '';
            $reason = ($showReason && (string)($a['reason'] ?? '') !== '')
                ? '<div class="mnc-aw-chip-reason">' . $e((string)$a['reason']) . '</div>'
                : '';
            $fBadge = $isForum ? ' <span class="mnc-aw-fbadge" title="Als Forum-Award aktiv">Forum</span>' : '';
            $chips .= '<div class="mnc-aw-chip' . ($isForum ? ' is-forum' : '') . '" title="' . $e((string)$a['title'] . ($a['description'] !== '' ? ' – ' . (string)$a['description'] : '')) . '">'
                . '<div class="mnc-aw-chip-gfx">' . $gfx . '</div>'
                . '<div class="mnc-aw-chip-meta"><strong>' . $e((string)$a['title']) . $fBadge . '</strong>'
                . ($dt !== '' ? '<span class="mnc-muted">Verliehen: ' . $dt . '</span>' : '')
                . $reason . '</div></div>';
        }

        return '<section class="mnc-aw-user-card">'
            . '<div class="mnc-aw-user-head"><span>Award(s) von ' . $userLinkHtml . '</span>'
            . '<span class="mnc-aw-cnt-pill">' . $cnt . ' ' . ($cnt === 1 ? 'Award' : 'Awards') . '</span></div>'
            . '<div class="mnc-aw-strip">' . $chips . '</div>'
            . '</section>';
    }

    // =========================================================================
    // 3. 0-CORE-PATCH PROFIL-TAB-HYDRATION & FORUM-AWARD-INJEKTION
    // =========================================================================

    /** @param array<string, mixed> $cfg */
    private static function renderProfileTabHydration(App $app, array $cfg, int $profileId, string $basePrefix = '/'): string
    {
        $db = $app->db();
        $uAws = AwardService::userAwards($db, $profileId, true);
        $fAwId = AwardService::getUserForumAwardId($db, $profileId);
        $isOwn = ($app->auth()->id() === $profileId && $profileId > 0);
        $e = static fn(mixed $v): string => Security::escape($v);

        if ($uAws === []) {
            $inner = '<p class="mnc-muted" style="margin:6px 0 0;">Dieses Mitglied hat bisher noch keine Auszeichnungen erhalten.</p>';
        } else {
            $chips = '';
            foreach ($uAws as $a) {
                $isForum = ($fAwId > 0 && (int)$a['award_id'] === $fAwId);
                $gfx = AwardService::renderAwardGraphic($a, $cfg, $basePrefix, false);
                $link = (string)($a['link_url'] ?? '');
                if ($link !== '') {
                    $gfx = '<a href="' . $e($link) . '" target="_blank" rel="noopener">' . $gfx . '</a>';
                }
                $dt = !empty($a['awarded_at']) ? date('d.m.Y', (int)$a['awarded_at']) : '';
                $fBadge = $isForum ? ' <span class="mnc-aw-fbadge">Forum</span>' : '';
                $chips .= '<div class="mnc-aw-chip' . ($isForum ? ' is-forum' : '') . '">'
                    . '<div class="mnc-aw-chip-gfx">' . $gfx . '</div>'
                    . '<div class="mnc-aw-chip-meta"><strong>' . $e((string)$a['title']) . $fBadge . '</strong>'
                    . ($a['description'] !== '' ? '<span class="mnc-muted">' . $e((string)$a['description']) . '</span>' : '')
                    . ($dt !== '' ? '<span class="mnc-muted" style="font-size:0.72rem;">Verliehen am ' . $dt . '</span>' : '')
                    . '</div></div>';
            }
            $ownBtn = ($isOwn && !empty($cfg['forum_enabled']))
                ? '<div style="margin-top:10px;"><a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="' . $e($basePrefix) . 'index.php?route=awards&amp;mode=choose">Mein Forum-Award wählen</a></div>'
                : '';
            $inner = '<div class="mnc-aw-strip" style="padding:4px 0;">' . $chips . '</div>' . $ownBtn;
        }

        return '<template id="mnc-prof-awards-tpl">' . $inner . '</template>'
            . '<script>(function(){var t=document.getElementById("mnc-prof-awards-tpl"),b=document.getElementById("mnc-prof-awards-body");if(t&&b){b.innerHTML=t.innerHTML;}})();</script>';
    }

    /** @param array<string, mixed> $cfg */
    private static function renderForumAwardsInjection(App $app, array $cfg, int $topicId, string $basePrefix = '/'): string
    {
        $db = $app->db();
        $fp = $db->table('forum_posts');
        $rows = $db->fetchAll("SELECT id, author_id FROM {$fp} WHERE topic_id = ? AND author_id > 0", [$topicId]);
        if ($rows === []) {
            return '';
        }
        $aIds = array_values(array_unique(array_map(static fn(array $r): int => (int)$r['author_id'], $rows)));
        $fMap = AwardService::forumAwardsForUsers($db, $aIds);
        if ($fMap === []) {
            return '';
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $postBadges = [];
        foreach ($rows as $r) {
            $aid = (int)$r['author_id'];
            if (!isset($fMap[$aid])) {
                continue;
            }
            $aw = $fMap[$aid];
            $gfx = AwardService::renderAwardGraphic($aw, $cfg, $basePrefix, false);
            $href = (string)($aw['link_url'] ?? '') !== '' ? (string)$aw['link_url'] : ($basePrefix . 'index.php?route=awards&mode=legend');
            $postBadges[(int)$r['id']] = '<div class="mnc-f3-forum-award" title="' . $e('Forum-Award: ' . (string)$aw['title']) . '">'
                . '<a href="' . $e($href) . '"' . ((string)($aw['link_url'] ?? '') !== '' ? ' target="_blank" rel="noopener"' : '') . '>' . $gfx . '</a></div>';
        }
        if ($postBadges === []) {
            return '';
        }

        $json = json_encode($postBadges, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        return '<script>(function(){var map=' . $json . ';Object.keys(map).forEach(function(pid){var a=document.querySelector("a[href=\'#post-"+pid+"\']");var post=a?a.closest("article,.mnc-f3-post"):document.getElementById("post-"+pid);if(!post)return;var aside=post.querySelector(".mnc-f3-post-author");if(!aside||aside.querySelector(".mnc-f3-forum-award"))return;var d=document.createElement("div");d.innerHTML=map[pid];if(d.firstChild)aside.appendChild(d.firstChild);});})();</script>';
    }

    private static function frontendCss(): string
    {
        return '<style id="mnc-aw-styles">'
            . '.mnc-aw-wrap{display:flex;flex-direction:column;gap:12px;}'
            . '.mnc-aw-hero{background:var(--mnc-header-bg,linear-gradient(135deg,var(--mnc-primary,#1f6e38) 0%,var(--mnc-primary-dark,#144d26) 100%));color:#fff;border-radius:8px;padding:13px 16px;border-bottom:2px solid var(--mnc-accent,#4ad660);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;}'
            . '.mnc-aw-kicker{font-size:0.7rem;text-transform:uppercase;letter-spacing:0.08em;opacity:0.86;font-weight:700;}'
            . '.mnc-aw-title{margin:2px 0 0;font-size:1.22rem;color:#fff !important;}'
            . '.mnc-aw-pills{display:flex;flex-wrap:wrap;gap:6px;align-items:center;}'
            . '.mnc-aw-pill{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.34);color:#fff !important;font-size:0.78rem;font-weight:700;text-decoration:none;}'
            . '.mnc-aw-pill.is-btn:hover{background:rgba(255,255,255,0.28);}'
            . '.mnc-aw-pill.is-accent{background:rgba(245,158,11,0.28);border-color:rgba(251,191,36,0.7);}'
            . '.mnc-aw-user-card,.mnc-aw-panel{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:8px;overflow:hidden;}'
            . '.mnc-aw-user-head,.mnc-aw-panel-head{background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);padding:8px 13px;display:flex;justify-content:space-between;align-items:center;gap:8px;font-weight:700;font-size:0.88rem;}'
            . '.mnc-aw-cnt-pill{background:var(--mnc-primary,#1f6e38);color:#fff;padding:2px 8px;border-radius:999px;font-size:0.74rem;font-weight:700;white-space:nowrap;}'
            . '.mnc-aw-strip{display:flex;flex-wrap:wrap;gap:10px;padding:12px 13px;align-items:stretch;}'
            . '.mnc-aw-chip{display:flex;align-items:center;gap:10px;padding:8px 11px;border:1px solid var(--mnc-border);border-radius:7px;background:var(--mnc-surface-alt);min-width:190px;flex:0 1 auto;}'
            . '.mnc-aw-chip.is-forum{border-color:#d97706;box-shadow:0 0 0 1px rgba(217,119,6,0.3);}'
            . '.mnc-aw-chip-gfx{display:flex;align-items:center;justify-content:center;flex-shrink:0;}'
            . '.mnc-aw-chip-meta{display:flex;flex-direction:column;gap:2px;font-size:0.8rem;line-height:1.3;}'
            . '.mnc-aw-chip-reason{font-size:0.76rem;color:var(--mnc-text);margin-top:2px;}'
            . '.mnc-aw-fbadge{display:inline-block;background:#b45309;color:#fef3c7;font-size:0.65rem;font-weight:800;padding:1px 5px;border-radius:4px;margin-left:4px;vertical-align:middle;}'
            . '.mnc-aw-leg-list{display:flex;flex-direction:column;gap:9px;}'
            . '.mnc-aw-leg-card{display:flex;align-items:center;gap:14px;padding:11px 14px;background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:8px;}'
            . '.mnc-aw-leg-gfx{width:146px;flex-shrink:0;display:flex;align-items:center;justify-content:center;}'
            . '.mnc-aw-leg-info{flex:1;min-width:0;}'
            . '.mnc-aw-leg-top{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-aw-leg-desc{margin:4px 0;font-size:0.85rem;}'
            . '.mnc-aw-leg-meta{font-size:0.76rem;color:var(--mnc-muted);}'
            . '.mnc-aw-choose-row{display:flex;align-items:center;gap:12px;padding:9px 12px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface-alt);cursor:pointer;}'
            . '.mnc-aw-choose-row.is-selected{border-color:var(--mnc-primary);background:var(--mnc-surface);}'
            . '.mnc-aw-choose-gfx{display:flex;align-items:center;justify-content:center;min-width:100px;}'
            . '.mnc-aw-empty{padding:18px;text-align:center;color:var(--mnc-muted);background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:8px;}'
            . '.mnc-aw-pager{text-align:center;font-size:0.83rem;padding:6px 0;}'
            . '.mnc-aw-prof-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;border-bottom:1px solid var(--mnc-border);padding-bottom:6px;}'
            . '.mnc-aw-prof-head h2{margin:0;font-size:1.05rem;}'
            . '.mnc-aw-prof-links{font-size:0.82rem;font-weight:600;}'
            . '.mnc-f3-forum-award{margin-top:6px;padding-top:5px;border-top:1px dashed var(--mnc-border);display:flex;justify-content:center;}'
            . '@media(max-width:640px){.mnc-aw-leg-card{flex-direction:column;align-items:flex-start;}.mnc-aw-leg-gfx{width:auto;}.mnc-aw-chip{width:100%;min-width:0;flex:1 1 100%;box-sizing:border-box;}}'
            . '</style>';
    }
}
