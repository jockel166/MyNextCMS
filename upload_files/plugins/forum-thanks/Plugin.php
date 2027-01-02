<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ForumThanks;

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
use MyNextCMS\Services\Pagination;
use PDO;

/**
 * 1-Klick-AddOn #4: Forum-Bedankomat (100 % Clean-Room, 0 Core-Patches).
 *
 * Funktionsumfang (1:1 Original + moderne Extras):
 *  - Original-Danksagungskasten unter Forenbeiträgen (Danke erhalten gesamt, Für diesen Post, zuletzt von, Bedanken-Button & 4 Schnell-Icons)
 *  - Thread-Zusammenfassung (#thanks) ganz unten im Thema
 *  - 4-Sekunden-Statusfenster oben links nach Bedanken / Zurücknehmen / Admin-Aktionen
 *  - Öffentliche Bedankomat-Topliste (?route=forum-thanks-toplist) mit Rollen-Filterleiste, 10 Usern/Seite,
 *    letzten 5 bedankten Forenthemen je User, Einzel-User-Detailansicht (&id=) & Admin-DB-Wartung
 *  - Automatischer Profil-Tab „Danksagungen“, Seitenbox-Widget `forum_thanks_top_box` & ACP-Moderation
 */
final class Plugin implements PluginInterface
{
    private const string TOAST_SESSION_KEY = '_mnc_thanks_toast';

    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.forum_thanks', 'Forum-Bedankomat verwalten');
        $manager->registerAdminMenu('plugins', 'forum-thanks', 'Forum-Bedankomat', 'heart', 'forum.manage', 36);

        $manager->adminRouter()->add(
            'forum-thanks',
            fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin),
            ['GET', 'POST'],
            'forum.manage'
        );

        // Öffentliche Bedankomat-Topliste (GET + POST für Admin-Wartung) inkl. Kurz-Alias forum-thanks-top
        $manager->frontendRouter()->add(
            'forum-thanks-toplist',
            fn(Request $r, App $app): Response => $this->handleToplist($r, $app),
            ['GET', 'POST']
        );
        $manager->frontendRouter()->add(
            'forum-thanks-top',
            fn(Request $r, App $app): Response => $this->handleToplist($r, $app),
            ['GET', 'POST']
        );

        // Dedizierter POST-Endpunkt für Bedanken / Zurücknehmen / Admin Thread-Leeren (mit 4s-Toast)
        $manager->frontendRouter()->add(
            'forum-thanks-action',
            fn(Request $r, App $app): Response => $this->handleFrontendAction($r, $app),
            ['POST']
        );

        // Profil-Tab „Danksagungen“ automatisch im öffentlichen Benutzerprofil
        $manager->registerProfileTab(
            'forum_thanks',
            'Danksagungen',
            static fn(array $profileUser, ?array $viewer, App $app): string => self::renderProfileTab($profileUser, $app),
            'heart'
        );

        // Seitenbox-Widget „Top-Bedankte Mitglieder“
        $manager->registerWidget(
            'forum_thanks_top_box',
            'Top-Bedankte Mitglieder',
            static function (array $wCfg, string $zone, ?App $app = null): string {
                if (!$app instanceof App || !$app->config()->getBool('forum_thanks_enabled', true)) {
                    return '';
                }
                return self::renderTopWidget($app);
            },
            'right'
        );

        // Layout-Hook: 4-Sekunden-Statusfenster oben links + Original-Bedankomat-Kästen & #thanks im Forenthema
        $manager->events()->listen('layout.after_footer', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App) {
                return $html;
            }
            $out = $html . self::renderPendingToast();
            if (($ctx['route'] ?? '') === 'forum-topic' && $app->config()->getBool('forum_thanks_enabled', true)) {
                $req = $ctx['request'] ?? null;
                $topicId = $req instanceof Request ? $req->getInt('id', 0) : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
                $out .= self::renderTopicEnhancements($app, $topicId);
            }
            return $out;
        }, 15);
    }

    public function install(Database $db, Config $config): void
    {
        self::ensureTable($db);
        $config->save($db, 'forum_thanks_enabled', true, 'forum');
    }

    public function uninstall(Database $db, Config $config): void
    {
        $config->save($db, 'forum_thanks_enabled', false, 'forum');
    }

    private static function ensureTable(Database $db): void
    {
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}forum_thanks` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                post_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                created_at INTEGER NOT NULL DEFAULT 0,
                UNIQUE(post_id, user_id)
            )");
        } else {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}forum_thanks` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `post_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_post_user` (`post_id`, `user_id`),
                KEY `idx_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    private static function setToast(bool $ok, string $title, string $message): void
    {
        $_SESSION[self::TOAST_SESSION_KEY] = [
            'ok' => $ok,
            'title' => $title,
            'message' => $message,
        ];
    }

    /**
     * Rendert das feste 4-Sekunden-Benachrichtigungsfenster oben links (1:1 Original-Komfort).
     */
    private static function renderPendingToast(): string
    {
        $toast = $_SESSION[self::TOAST_SESSION_KEY] ?? null;
        if (!is_array($toast) || empty($toast['message'])) {
            return '';
        }
        unset($_SESSION[self::TOAST_SESSION_KEY]);

        $e = static fn(mixed $v): string => Security::escape($v);
        $ok = !empty($toast['ok']);
        $ico = Icons::svg($ok ? 'check' : 'trash', 22);
        $borderCol = $ok ? '#16a34a' : '#dc2626';
        $titleCol = $ok ? '#14532d' : '#991b1b';
        $bgSoft = $ok ? '#f0fdf4' : '#fef2f2';

        return '<div id="mncThanksToast" role="status" aria-live="polite" style="position:fixed;top:92px;left:18px;width:310px;max-width:calc(100vw - 36px);z-index:9999;background:#ffffff;border:1px solid ' . $borderCol . ';border-left:4px solid ' . $borderCol . ';border-radius:8px;box-shadow:0 12px 30px rgba(0,0,0,0.22);overflow:hidden;transition:opacity .45s ease,transform .45s ease;">'
            . '<div style="display:flex;align-items:center;justify-content:space-between;padding:7px 11px;background:' . $bgSoft . ';border-bottom:1px solid rgba(0,0,0,0.06);">'
            . '<strong style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:' . $titleCol . ';">' . $ico . ' ' . $e((string)($toast['title'] ?? 'Bedankomat')) . '</strong>'
            . '<button type="button" aria-label="Schließen" onclick="var t=document.getElementById(\'mncThanksToast\');if(t)t.remove();" style="border:0;background:transparent;font-size:16px;line-height:1;cursor:pointer;color:#64748b;padding:0 2px;">&times;</button>'
            . '</div>'
            . '<div style="padding:10px 12px;font-size:12.5px;line-height:1.45;color:#1e293b;">' . $e((string)$toast['message']) . '</div>'
            . '</div>'
            . '<script>(function(){var t=document.getElementById("mncThanksToast");if(!t)return;setTimeout(function(){t.style.opacity="0";t.style.transform="translateY(-8px)";setTimeout(function(){if(t&&t.parentNode)t.parentNode.removeChild(t);},460);},4000);})();</script>';
    }

    /**
     * Löscht verwaiste Einträge (gelöschte Forenposts oder Themen) aus mnc_forum_thanks.
     */
    private static function deleteDeadThanks(Database $db): int
    {
        $ft = $db->table('forum_thanks');
        $fp = $db->table('forum_posts');
        $topics = $db->table('forum_topics');
        return $db->execute(
            "DELETE FROM {$ft} WHERE post_id NOT IN (SELECT p.id FROM {$fp} p INNER JOIN {$topics} tp ON tp.id = p.topic_id)"
        );
    }

    /**
     * Löscht alle Danksagungen eines kompletten Forenthemas (Admin-Aktion Cleanthread).
     */
    private static function cleanThreadThanks(Database $db, int $topicId): int
    {
        if ($topicId <= 0) {
            return 0;
        }
        $ft = $db->table('forum_thanks');
        $fp = $db->table('forum_posts');
        return $db->execute(
            "DELETE FROM {$ft} WHERE post_id IN (SELECT id FROM {$fp} WHERE topic_id = ?)",
            [$topicId]
        );
    }

    /**
     * Frontend-POST-Aktionen (Bedanken / Dank zurücknehmen / Admin: Thread-Danksagungen leeren).
     */
    private function handleFrontendAction(Request $request, App $app): Response
    {
        $db = $app->db();
        $cfg = $app->config();
        $user = $app->auth()->user();
        $topicId = $request->postInt('topic_id', 0);
        $postId = $request->postInt('post_id', 0);
        $action = $request->postString('thanks_action', 'toggle_post');
        $backUrl = $topicId > 0
            ? 'index.php?route=forum-topic&id=' . $topicId . ($postId > 0 ? '#post-' . $postId : '')
            : 'index.php?route=forum';

        if (!Security::verifyCsrf($request->postString(Security::CSRF_FIELD))) {
            self::setToast(false, 'Sitzung abgelaufen', 'Sicherheits-Token ungültig – bitte erneut versuchen.');
            return Response::redirect($backUrl);
        }

        if ($user === null || !$cfg->getBool('forum_thanks_enabled', true)) {
            self::setToast(false, 'Nicht erlaubt', 'Bitte melde dich an, um dich zu bedanken.');
            return Response::redirect($backUrl);
        }

        if ($action === 'clean_thread') {
            if (!$app->auth()->can('forum.manage')) {
                self::setToast(false, 'Zugriff verweigert', 'Sie haben keine Rechte, Danksagungen dieses Threads zu löschen.');
                return Response::redirect($backUrl);
            }
            self::cleanThreadThanks($db, $topicId);
            self::setToast(true, 'Thread bereinigt', 'Alle Danksagungen in diesem Thread wurden gelöscht!');
            return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
        }

        if ($action === 'toggle_post' && $postId > 0) {
            $post = $app->forum()->findPost($postId);
            if ($post === null) {
                self::setToast(false, 'Nicht gefunden', 'Der ausgewählte Beitrag existiert nicht mehr.');
                return Response::redirect($backUrl);
            }
            $uid = (int)$user['id'];
            $authorId = (int)($post['author_id'] ?? 0);
            if ($authorId === $uid) {
                self::setToast(false, 'Nicht möglich', 'Du kannst dich nicht für deinen eigenen Beitrag bedanken.');
                return Response::redirect($backUrl);
            }
            $thanked = $app->forumExtras()->toggleThanks($postId, $uid);
            if ($thanked) {
                self::setToast(true, 'Wurde gezählt!', 'Ihre Danksagung wurde erfolgreich gezählt! Vielen Dank!');
            } else {
                self::setToast(true, 'Zurückgezogen', 'Ihre Danksagung wurde zurückgezogen.');
            }
            return Response::redirect($backUrl);
        }

        return Response::redirect($backUrl);
    }

    /**
     * Erzeugt die 1:1 Original-Bedankomat-Kästen je Forenbeitrag + die Thread-Zusammenfassungs-Box #thanks
     * und hängt sie sauber ins Forenthema ein (0 Core-Patches!).
     */
    private static function renderTopicEnhancements(App $app, int $topicId): string
    {
        if ($topicId <= 0) {
            return '';
        }

        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $viewer = $app->auth()->user();
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $canManage = $app->auth()->can('forum.manage');

        $fp = $db->table('forum_posts');
        $ft = $db->table('forum_thanks');
        $u = $db->table('users');

        $posts = $db->fetchAll(
            "SELECT p.id, p.author_id, COALESCE(u.username, p.author_name) AS author_name,
                    COALESCE(u.role_slug, 'user') AS author_role, COALESCE(u.is_main_admin, 0) AS author_main
             FROM {$fp} p
             LEFT JOIN {$u} u ON u.id = p.author_id
             WHERE p.topic_id = ?
             ORDER BY p.id ASC",
            [$topicId]
        );
        if ($posts === []) {
            return '';
        }

        $postIds = array_map(static fn(array $r): int => (int)$r['id'], $posts);
        $authorIds = array_values(array_unique(array_filter(array_map(static fn(array $r): int => (int)$r['author_id'], $posts))));

        // Alle Danke dieses Threads laden
        $phPosts = Database::placeholders(count($postIds));
        $thanksRows = $db->fetchAll(
            "SELECT t.post_id, t.user_id, t.created_at, u.username, u.role_slug, u.is_main_admin
             FROM {$ft} t
             INNER JOIN {$u} u ON u.id = t.user_id
             WHERE t.post_id IN ({$phPosts})
             ORDER BY t.created_at ASC, t.id ASC",
            $postIds
        );

        $byPost = [];
        $threadUsers = [];
        foreach ($thanksRows as $tr) {
            $pid = (int)$tr['post_id'];
            $byPost[$pid][] = $tr;
            $tuid = (int)$tr['user_id'];
            if (!isset($threadUsers[$tuid])) {
                $threadUsers[$tuid] = $tr;
            }
        }

        // Gesamt-Danke je beteiligtem Autor laden (1 Bulk-Query)
        $authorTotals = [];
        if ($authorIds !== []) {
            $phAuth = Database::placeholders(count($authorIds));
            $totRows = $db->fetchAll(
                "SELECT p.author_id, COUNT(t.id) AS cnt
                 FROM {$ft} t
                 INNER JOIN {$fp} p ON p.id = t.post_id
                 WHERE p.author_id IN ({$phAuth})
                 GROUP BY p.author_id",
                $authorIds
            );
            foreach ($totRows as $ar) {
                $authorTotals[(int)$ar['author_id']] = (int)$ar['cnt'];
            }
        }

        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $icoHeart = Icons::svg('heart', 13);
        $icoStar = Icons::svg('star', 12);
        $icoUsers = Icons::svg('users', 12);
        $icoTrash = Icons::svg('trash', 12);

        $boxesHtml = '';
        foreach ($posts as $p) {
            $pid = (int)$p['id'];
            $aid = (int)$p['author_id'];
            $aName = (string)$p['author_name'];
            $aTotal = (int)($authorTotals[$aid] ?? 0);
            $pList = $byPost[$pid] ?? [];
            $pCnt = count($pList);
            $iThanked = false;
            foreach ($pList as $th) {
                if ((int)$th['user_id'] === $viewerId && $viewerId > 0) {
                    $iThanked = true;
                    break;
                }
            }
            $canThank = ($viewerId > 0 && $viewerId !== $aid);

            if ($pCnt === 0 && !$canThank && !$canManage) {
                continue;
            }

            $lastHtml = '<span style="color:#dc2626;font-weight:700;">noch niemand…</span>';
            if ($pCnt > 0) {
                $last = $pList[$pCnt - 1];
                $lastHtml = $sc->renderUsername(
                    (string)$last['username'],
                    (string)($last['role_slug'] ?: 'user'),
                    'body',
                    'index.php?route=profile&id=' . (int)$last['user_id'],
                    !empty($last['is_main_admin'])
                );
            }

            $authorColored = $aid > 0
                ? $sc->renderUsername($aName, (string)$p['author_role'], 'body', 'index.php?route=profile&id=' . $aid, !empty($p['author_main']))
                : '<strong>' . $e($aName) . '</strong>';

            $adminCleanBtn = $canManage
                ? '<form method="post" action="index.php?route=forum-thanks-action" style="display:inline;margin:0;" onsubmit="return confirm(\'Alle Danksagungen in diesem Thread wirklich löschen?\');">'
                    . $csrf . '<input type="hidden" name="thanks_action" value="clean_thread"><input type="hidden" name="topic_id" value="' . $topicId . '">'
                    . '<button type="submit" class="mnc-bt-ico" title="Alle Danksagungen in diesem Thread löschen" aria-label="Alle Danksagungen in diesem Thread löschen">' . Icons::svg('trash', 14) . '</button></form>'
                : '';

            $userLinkBtn = $aid > 0
                ? '<a class="mnc-bt-ico" href="index.php?route=forum-thanks-toplist&amp;id=' . $aid . '" title="Alle Danksagungen dieses Users anzeigen (' . $aTotal . ')" aria-label="Alle Danksagungen dieses Users">' . Icons::svg('search', 14) . '</a>'
                : '';

            $toplistBtn = '<a class="mnc-bt-ico" href="index.php?route=forum-thanks-toplist" title="Bedankomat-Topliste" aria-label="Bedankomat-Topliste">' . Icons::svg('star', 14) . '</a>';
            $anchorBtn = $threadUsers !== []
                ? '<a class="mnc-bt-ico" href="#thanks" title="Alle Danksagungen dieses Threads" aria-label="Alle Danksagungen dieses Threads">' . Icons::svg('users', 14) . '</a>'
                : '';

            $btnHtml = '';
            if ($canThank) {
                $btnCls = $iThanked ? 'mnc-bt-btn is-undo' : 'mnc-bt-btn';
                $btnLbl = $iThanked ? 'Dank zurücknehmen' : ($icoHeart . ' Bei „' . $e($aName) . '“ bedanken');
                $btnHtml = '<form method="post" action="index.php?route=forum-thanks-action" style="display:inline;margin:0;">'
                    . $csrf . '<input type="hidden" name="thanks_action" value="toggle_post">'
                    . '<input type="hidden" name="topic_id" value="' . $topicId . '"><input type="hidden" name="post_id" value="' . $pid . '">'
                    . '<button type="submit" class="' . $btnCls . '">' . $btnLbl . '</button></form>';
            }

            $cntColor = $pCnt > 0 ? '#16a34a' : '#dc2626';
            $boxesHtml .= '<div class="mnc-bt-box" data-bt-post="' . $pid . '">'
                . '<div class="mnc-bt-hd">'
                . '<span class="mnc-bt-hd-title">Danksagungen</span>'
                . '<span class="mnc-bt-hd-links">' . $adminCleanBtn . $userLinkBtn . $toplistBtn . $anchorBtn . '</span>'
                . '</div>'
                . '<div class="mnc-bt-bd">'
                . '<div class="mnc-bt-info">'
                . '<div><strong>Wenn Sie den Beitrag von ' . $authorColored . ' hilfreich fanden, so bedanken Sie sich.</strong></div>'
                . '<div class="mnc-bt-meta">Danke erhalten: <strong>' . $aTotal . '</strong> &nbsp;|&nbsp; Für diesen Post: <strong style="color:' . $cntColor . ';">' . $pCnt . '</strong> &nbsp;|&nbsp; zuletzt von: ' . $lastHtml . '</div>'
                . '</div>'
                . ($btnHtml !== '' ? '<div class="mnc-bt-act">' . $btnHtml . '</div>' : '')
                . '</div></div>';
        }

        // Thread-Zusammenfassungs-Box #thanks
        $summaryHtml = '';
        if ($threadUsers !== []) {
            $tLinks = [];
            foreach ($threadUsers as $tu) {
                $tLinks[] = $sc->renderUsername(
                    (string)$tu['username'],
                    (string)($tu['role_slug'] ?: 'user'),
                    'body',
                    'index.php?route=profile&id=' . (int)$tu['user_id'],
                    !empty($tu['is_main_admin'])
                );
            }
            $summaryHtml = '<div id="thanks" class="mnc-bt-thread-sum">'
                . '<div class="mnc-bt-thread-hd">'
                . '<span>' . $icoHeart . ' Für diesen Thread haben sich folgende User bedankt (' . count($tLinks) . '):</span>'
                . '<a class="mnc-bt-hd-btn is-light" href="index.php?route=forum-thanks-toplist">' . $icoStar . ' Bedankomat-Topliste</a>'
                . '</div>'
                . '<div class="mnc-bt-thread-bd">' . implode(', ', $tLinks) . '</div>'
                . '</div>';
        }

        if ($boxesHtml === '' && $summaryHtml === '') {
            return '';
        }

        $css = '<style id="mnc-bt-styles">'
            . '.mnc-f3-thanks{display:none!important;}'
            . '.mnc-bt-box{margin:10px 0 4px;border:1px solid var(--mnc-border,#d7e2da);border-radius:4px;overflow:hidden;background:var(--mnc-surface,#f9fbf9);font-size:11.5px;}'
            . '.mnc-bt-hd{background:var(--mnc-bar-bg,linear-gradient(180deg,#eff5f0 0%,#e2ece4 100%));color:var(--mnc-text,#485b4e);border-bottom:1px solid var(--mnc-border,#d2dfd5);padding:4px 9px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:6px;font-weight:700;font-size:12px;}'
            . '.mnc-bt-hd-title{display:inline-flex;align-items:center;gap:5px;}'
            . '.mnc-bt-hd-links{display:inline-flex;flex-wrap:wrap;align-items:center;gap:4px;}'
            . '.mnc-bt-ico{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;padding:0;border:0;border-radius:4px;background:transparent;color:inherit;text-decoration:none;cursor:pointer;opacity:0.86;transition:background .15s ease,opacity .15s ease;}'
            . '.mnc-bt-ico:hover{background:rgba(0,0,0,0.08);opacity:1;text-decoration:none;}'
            . '.mnc-bt-hd-btn{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:4px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#ffffff);color:var(--mnc-primary,#14532d)!important;font:inherit;font-size:11px;font-weight:700;text-decoration:none;cursor:pointer;}'
            . '.mnc-bt-hd-btn:hover{background:var(--mnc-primary-soft,#eef6f0);text-decoration:none;}'
            . '.mnc-bt-bd{padding:7px 10px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;background:var(--mnc-surface,#ffffff);line-height:1.45;}'
            . '.mnc-bt-meta{margin-top:2px;color:var(--mnc-muted,#4b5563);}'
            . '.mnc-bt-btn{display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:4px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface-alt,#f5f8f6);color:var(--mnc-text,#1f2937);font:inherit;font-size:11px;font-weight:700;cursor:pointer;transition:border-color .15s ease,background .15s ease;}'
            . '.mnc-bt-btn:hover{border-color:var(--mnc-primary,#16a34a);background:var(--mnc-primary-soft,#eef8f0);color:var(--mnc-primary,#14532d);}'
            . '.mnc-bt-btn.is-undo{color:#64748b;font-weight:600;}'
            . '.mnc-bt-thread-sum{margin:10px 0;border:1px solid var(--mnc-border,#d7e2da);border-radius:4px;overflow:hidden;font-size:12px;background:var(--mnc-surface,#ffffff);}'
            . '.mnc-bt-thread-hd{padding:5px 10px;background:var(--mnc-bar-bg,#edf4ef);border-bottom:1px solid var(--mnc-border,#d2dfd5);color:var(--mnc-text,#485b4e);font-weight:700;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;}'
            . '.mnc-bt-thread-bd{padding:8px 10px;line-height:1.5;}'
            . '</style>';

        $js = '<script>(function(){function mount(){var host=document.getElementById("mncBtStaging");if(!host)return;'
            . 'var boxes=host.querySelectorAll(".mnc-bt-box[data-bt-post]");'
            . 'for(var i=0;i<boxes.length;i++){var b=boxes[i];var pid=b.getAttribute("data-bt-post");'
            . 'var art=document.getElementById("post-"+pid);if(!art)continue;'
            . 'var body=art.querySelector(".mnc-f3-post-content, .mnc-f3-post-main, .mnc-post-body")||art;'
            . 'body.appendChild(b);}'
            . 'var sum=document.getElementById("thanks");'
            . 'if(sum&&sum.parentNode===host){var posts=document.querySelectorAll("article[id^=\'post-\']");'
            . 'if(posts.length>0){var last=posts[posts.length-1];last.parentNode.insertBefore(sum,last.nextSibling);}}'
            . 'if(host.children.length===0)host.remove();}'
            . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",mount);}else{mount();}})();</script>';

        return $css . '<div id="mncBtStaging" style="display:none;">' . $boxesHtml . $summaryHtml . '</div>' . $js;
    }

    /**
     * Öffentliche Bedankomat-Topliste (?route=forum-thanks-toplist) – 1:1 mit Rollen-Filter,
     * 10 Usern/Seite, letzten 5 bedankten Forenthemen je User, Einzel-User-Ansicht & Admin-Wartung.
     */
    private function handleToplist(Request $request, App $app): Response
    {
        $db = $app->db();
        $cfg = $app->config();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $canManage = $app->auth()->can('forum.manage');

        if ($request->isPost()) {
            if (!$canManage || !Security::verifyCsrf($request->postString(Security::CSRF_FIELD))) {
                self::setToast(false, 'Zugriff verweigert', 'Sie haben keine Rechte für diese Wartungsaktion.');
                return Response::redirect('index.php?route=forum-thanks-toplist');
            }
            $act = $request->postString('tl_action');
            if ($act === 'clean_dead') {
                $removed = self::deleteDeadThanks($db);
                self::setToast(true, 'DB wurde aufgeräumt.', 'Alle toten Einträge wurden entfernt! (' . $removed . ' bereinigt)');
            } elseif ($act === 'reset_all') {
                $db->execute('DELETE FROM ' . $db->table('forum_thanks'));
                self::setToast(true, 'Tabelle zurückgesetzt', 'Die Datenbanktabelle wurde erfolgreich zurückgesetzt!');
            }
            return Response::redirect('index.php?route=forum-thanks-toplist');
        }

        if (!$cfg->getBool('forum_thanks_enabled', true)) {
            $body = '<div class="mnc-card"><p class="mnc-muted">Der Forum-Bedankomat ist derzeit pausiert.</p></div>';
            return Response::html($app->view()->render('layout', ['pageTitle' => 'Bedankomat-Topliste', 'content' => $body]));
        }

        $ft = $db->table('forum_thanks');
        $fp = $db->table('forum_posts');
        $topics = $db->table('forum_topics');
        $u = $db->table('users');

        $filterUserId = $request->getInt('id', 0);
        $filterRole = trim($request->getString('show', ''));
        $rolesAll = $app->roles()->all();
        if ($filterRole !== '' && $filterRole !== 'mainadmin' && !isset($rolesAll[$filterRole])) {
            $filterRole = '';
        }

        $whereParts = ['1 = 1'];
        $params = [];
        if ($filterUserId > 0) {
            $whereParts[] = 'fp.author_id = ?';
            $params[] = $filterUserId;
        } elseif ($filterRole === 'mainadmin') {
            $whereParts[] = 'u.id IS NOT NULL AND u.is_main_admin = 1';
        } elseif ($filterRole !== '') {
            $whereParts[] = 'u.id IS NOT NULL AND u.role_slug = ?';
            $params[] = $filterRole;
        }
        $whereSql = implode(' AND ', $whereParts);

        $authorNameExpr = "COALESCE(u.username, NULLIF(fp.author_name, ''), 'Ehemaliges Mitglied')";
        $authorRoleExpr = "COALESCE(u.role_slug, 'user')";
        $authorMainExpr = 'COALESCE(u.is_main_admin, 0)';
        $hasAccountExpr = 'CASE WHEN u.id IS NOT NULL THEN 1 ELSE 0 END';

        $totalUsers = (int)($db->fetchValue(
            "SELECT COUNT(*) FROM (
                SELECT fp.author_id, {$authorNameExpr} AS uname
                FROM {$ft} t
                INNER JOIN {$fp} fp ON fp.id = t.post_id
                INNER JOIN {$topics} tp ON tp.id = fp.topic_id
                LEFT JOIN {$u} u ON u.id = fp.author_id
                WHERE {$whereSql}
                GROUP BY fp.author_id, {$authorNameExpr}
             ) sub",
            $params
        ) ?? 0);

        $totalThanksGlobal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$ft}") ?? 0);
        $totalThanksValid = (int)($db->fetchValue(
            "SELECT COUNT(*)
             FROM {$ft} t
             INNER JOIN {$fp} fp ON fp.id = t.post_id
             INNER JOIN {$topics} tp ON tp.id = fp.topic_id"
        ) ?? 0);
        $deadThanksCount = max(0, $totalThanksGlobal - $totalThanksValid);

        $page = max(1, $request->getInt('page', 1));
        $perPage = 10;
        $pagination = new Pagination($totalUsers, $perPage, $page);

        $rankedUsers = $db->fetchAll(
            "SELECT fp.author_id AS user_id,
                    {$authorNameExpr} AS username,
                    {$authorRoleExpr} AS role_slug,
                    {$authorMainExpr} AS is_main_admin,
                    {$hasAccountExpr} AS has_account,
                    COUNT(t.id) AS total_thanks
             FROM {$ft} t
             INNER JOIN {$fp} fp ON fp.id = t.post_id
             INNER JOIN {$topics} tp ON tp.id = fp.topic_id
             LEFT JOIN {$u} u ON u.id = fp.author_id
             WHERE {$whereSql}
             GROUP BY fp.author_id, {$authorNameExpr}, {$authorRoleExpr}, {$authorMainExpr}, {$hasAccountExpr}
             ORDER BY total_thanks DESC, fp.author_id ASC, username ASC
             LIMIT {$perPage} OFFSET {$pagination->offset}",
            $params
        );

        $icoHeart = Icons::svg('heart', 15);
        $icoHeartSm = Icons::svg('heart', 12);
        $icoSearch = Icons::svg('search', 12);
        $icoTrash = Icons::svg('trash', 12);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        // Rollen-Filterleiste (dynamisch aus Core-Rollen!)
        $filterHtml = '<div style="display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px;background:var(--mnc-surface-alt,#f1f5f9);border-bottom:1px solid var(--mnc-border,#cbd5e1);">'
            . '<a href="index.php?route=forum-thanks-toplist" class="mnc-btn mnc-btn-sm' . ($filterRole === '' && $filterUserId === 0 ? ' mnc-btn-primary' : '') . '">Alle anzeigen</a>';
        foreach ($rolesAll as $slug => $rInfo) {
            if ($slug === 'guest' || $slug === 'banned') {
                continue;
            }
            $isAct = ($filterRole === $slug && $filterUserId === 0);
            $filterHtml .= '<a href="index.php?route=forum-thanks-toplist&amp;show=' . urlencode($slug) . '" class="mnc-btn mnc-btn-sm' . ($isAct ? ' mnc-btn-primary' : '') . '">'
                . $icoSearch . ' Nur ' . $e((string)$rInfo['label']) . '</a>';
        }
        $filterHtml .= '</div>';

        // Admin-Wartungsleiste (1:1 aus Gamer + Live-Anzeige verwaister Einträge)
        $adminBarHtml = '';
        if ($canManage) {
            $deadBadgeHtml = $deadThanksCount > 0
                ? ' <span style="display:inline-flex;align-items:center;padding:1px 7px;border-radius:999px;background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;font-weight:700;font-size:11px;">'
                    . $deadThanksCount . ' ' . ($deadThanksCount === 1 ? 'verwaister Eintrag' : 'verwaiste Einträge') . ' erkannt</span>'
                : '';
            $adminBarHtml = '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:8px 14px;background:#fffbeb;border-bottom:1px solid #fde68a;font-size:12px;color:#78350f;">'
                . '<span><strong>Admin-Wartung:</strong> Verwaiste Einträge gelöschter Threads aufräumen oder Danke-Tabelle leeren' . $deadBadgeHtml . '</span>'
                . '<div style="display:flex;flex-wrap:wrap;gap:6px;">'
                . '<form method="post" action="index.php?route=forum-thanks-toplist" style="display:inline;margin:0;">' . $csrf
                . '<input type="hidden" name="tl_action" value="clean_dead">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm">' . $icoSearch . ' Tote Einträge aufräumen</button></form>'
                . '<form method="post" action="index.php?route=forum-thanks-toplist" style="display:inline;margin:0;" onsubmit="return confirm(\'Wirklich ALLE Danksagungen komplett aus der Tabelle löschen?\');">' . $csrf
                . '<input type="hidden" name="tl_action" value="reset_all">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm" style="border-color:#fca5a5;color:#991b1b;">' . $icoTrash . ' Tabelle zurücksetzen</button></form>'
                . '</div></div>';
        }

        // Benutzer-Karten (Platzierung + letzte 5 / alle bedankten Forenthemen)
        $cardsHtml = '';
        $rank = $pagination->offset + 1;
        $threadLimitSql = $filterUserId > 0 ? 'LIMIT 50' : 'LIMIT 5';

        foreach ($rankedUsers as $ru) {
            $uid = (int)$ru['user_id'];
            $hasAccount = !empty($ru['has_account']) && $uid > 0;
            $uColored = $hasAccount
                ? $sc->renderUsername((string)$ru['username'], (string)$ru['role_slug'], 'body', 'index.php?route=profile&id=' . $uid, !empty($ru['is_main_admin']))
                : '<strong>' . $e((string)$ru['username']) . '</strong> <span class="mnc-muted" style="font-size:11px;">(ehemaliges Mitglied)</span>';

            if ($uid > 0) {
                $postWhere = 'fp.author_id = ?';
                $postParams = [$uid];
            } else {
                $postWhere = "fp.author_id = 0 AND COALESCE(NULLIF(fp.author_name, ''), 'Ehemaliges Mitglied') = ?";
                $postParams = [(string)$ru['username']];
            }

            $userPosts = $db->fetchAll(
                "SELECT fp.id AS post_id, fp.topic_id, tp.title AS topic_title,
                        COUNT(t.id) AS post_thanks,
                        MAX(t.created_at) AS last_at,
                        (SELECT COUNT(*) FROM {$fp} p2 WHERE p2.topic_id = fp.topic_id) AS topic_posts,
                        (SELECT u2.id FROM {$ft} t2 INNER JOIN {$u} u2 ON u2.id = t2.user_id WHERE t2.post_id = fp.id ORDER BY t2.created_at DESC, t2.id DESC LIMIT 1) AS last_uid,
                        (SELECT u2.username FROM {$ft} t2 INNER JOIN {$u} u2 ON u2.id = t2.user_id WHERE t2.post_id = fp.id ORDER BY t2.created_at DESC, t2.id DESC LIMIT 1) AS last_uname,
                        (SELECT u2.role_slug FROM {$ft} t2 INNER JOIN {$u} u2 ON u2.id = t2.user_id WHERE t2.post_id = fp.id ORDER BY t2.created_at DESC, t2.id DESC LIMIT 1) AS last_urole,
                        (SELECT u2.is_main_admin FROM {$ft} t2 INNER JOIN {$u} u2 ON u2.id = t2.user_id WHERE t2.post_id = fp.id ORDER BY t2.created_at DESC, t2.id DESC LIMIT 1) AS last_umain
                 FROM {$ft} t
                 INNER JOIN {$fp} fp ON fp.id = t.post_id
                 INNER JOIN {$topics} tp ON tp.id = fp.topic_id
                 WHERE {$postWhere}
                 GROUP BY fp.id, fp.topic_id, tp.title
                 ORDER BY last_at DESC, fp.id DESC
                 {$threadLimitSql}",
                $postParams
            );

            $tRows = '';
            foreach ($userPosts as $up) {
                $tTitle = trim((string)($up['topic_title'] ?? ''));
                $titleHtml = $tTitle !== ''
                    ? '<a href="index.php?route=forum-topic&amp;id=' . (int)$up['topic_id'] . '#post-' . (int)$up['post_id'] . '" style="font-weight:600;">' . $e($tTitle) . '</a>'
                    : '<span style="color:#dc2626;">Thread existiert nicht mehr…</span>';
                $replies = max(0, (int)($up['topic_posts'] ?? 1) - 1);
                $lastUserHtml = !empty($up['last_uname'])
                    ? $sc->renderUsername((string)$up['last_uname'], (string)($up['last_urole'] ?: 'user'), 'body', 'index.php?route=profile&id=' . (int)$up['last_uid'], !empty($up['last_umain']))
                    : '<span class="mnc-muted">Unbekannt</span>';

                $tRows .= '<tr>'
                    . '<td>' . $titleHtml . '</td>'
                    . '<td style="text-align:center;">' . $replies . '</td>'
                    . '<td style="text-align:center;">' . $lastUserHtml . '</td>'
                    . '<td style="text-align:center;"><strong>' . (int)$up['post_thanks'] . '</strong></td>'
                    . '</tr>';
            }

            $rankBg = $rank === 1 ? 'background:#fef08a;color:#854d0e;border-color:#eab308;'
                : ($rank === 2 ? 'background:#e2e8f0;color:#334155;border-color:#94a3b8;'
                : ($rank === 3 ? 'background:#fed7aa;color:#9a3412;border-color:#f97316;' : 'background:#f1f5f9;color:#475569;border-color:#cbd5e1;'));

            $totalBadge = 'Danke Klicks insgesamt: <span style="display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:999px;background:#fee2e2;color:#b91c1c;font-weight:800;font-size:11px;">' . $icoHeartSm . ' ' . (int)$ru['total_thanks'] . '</span>';
            $totalHtml = $hasAccount
                ? '<a href="index.php?route=forum-thanks-toplist&amp;id=' . $uid . '" style="text-decoration:none;font-weight:700;color:var(--mnc-text,#14532d);">' . $totalBadge . '</a>'
                : '<span style="font-weight:700;color:var(--mnc-text,#14532d);">' . $totalBadge . '</span>';

            $cardsHtml .= '<div style="margin:12px 14px;border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;overflow:hidden;background:var(--mnc-surface,#ffffff);">'
                . '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:8px 12px;background:var(--mnc-bar-bg,#eef6f0);border-bottom:1px solid var(--mnc-border,#d1e7d5);font-size:12.5px;">'
                . '<div style="display:flex;align-items:center;gap:10px;">'
                . '<span style="display:inline-flex;padding:2px 8px;border-radius:999px;font-weight:800;font-size:11px;border:1px solid;' . $rankBg . '">Platzierung: #' . $rank . '</span>'
                . '<span>User: ' . $uColored . '</span>'
                . '</div>'
                . $totalHtml
                . '</div>'
                . '<div style="overflow-x:auto;"><table class="mnc-table" style="margin:0;font-size:12.5px;">'
                . '<thead><tr><th>Forumthreadtitel</th><th style="width:14%;text-align:center;">Antworten</th><th style="width:26%;text-align:center;">Letzte Danksagung</th><th style="width:18%;text-align:center;">Für diesen Beitrag</th></tr></thead>'
                . '<tbody>' . $tRows . '</tbody></table></div></div>';
            $rank++;
        }

        if ($cardsHtml === '') {
            $emptyMsg = $filterRole !== ''
                ? 'Noch kein Mitglied mit diesem Status hat eine Danksagung erhalten.'
                : ($filterUserId > 0
                    ? 'Dieser Benutzer hat noch keine Danksagungen erhalten.'
                    : ($canManage && $deadThanksCount > 0
                        ? 'Noch keine aktiven Danksagungen vorhanden (' . $deadThanksCount . ' ' . ($deadThanksCount === 1 ? 'verwaister Eintrag' : 'verwaiste Einträge') . ' aus gelöschten Forenbeiträgen können oben über „Tote Einträge aufräumen“ bereinigt werden).'
                        : 'Noch keine Danksagungen im Forum vorhanden.'));
            $cardsHtml = '<div style="padding:24px;text-align:center;" class="mnc-muted">' . $e($emptyMsg) . '</div>';
        }

        $baseUrl = 'index.php?route=forum-thanks-toplist' . ($filterRole !== '' ? '&show=' . urlencode($filterRole) : '');
        $pagerHtml = $pagination->totalPages > 1 ? '<div style="padding:10px 14px;">' . $pagination->render($baseUrl) . '</div>' : '';

        $content = '<section class="mnc-card" style="padding:0;overflow:hidden;">'
            . '<div style="background:var(--mnc-header-bg,linear-gradient(135deg,#1b6b28 0%,#10451a 100%));color:#ffffff;padding:14px 18px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">'
            . '<div><h1 style="margin:0;font-size:18px;display:flex;align-items:center;gap:7px;color:#ffffff;">' . $icoHeart . ' Bedankomat-Topliste</h1>'
            . '<div style="opacity:0.88;font-size:12px;margin-top:2px;">' . ($filterUserId > 0 ? 'Alle bedankten Beiträge dieses Mitglieds' : 'Die letzten 5 Danke-Klicks je platziertem Mitglied') . '</div></div>'
            . '<div style="display:flex;gap:7px;flex-wrap:wrap;">'
            . '<span style="padding:4px 10px;border-radius:999px;background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.28);font-size:11.5px;font-weight:700;">' . $totalThanksValid . ' Danksagungen</span>'
            . '<a href="index.php?route=forum" style="padding:4px 10px;border-radius:999px;background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.28);color:#ffffff;text-decoration:none;font-size:11.5px;font-weight:700;">&larr; Zum Forum</a>'
            . '</div></div>'
            . $filterHtml
            . $adminBarHtml
            . $cardsHtml
            . $pagerHtml
            . '</section>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Bedankomat-Topliste',
            'content' => $content,
        ]));
    }

    /**
     * Profil-Tab „Danksagungen“ im öffentlichen Benutzerprofil.
     *
     * @param array<string, mixed> $profileUser
     */
    private static function renderProfileTab(array $profileUser, App $app): string
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $uid = (int)($profileUser['id'] ?? 0);
        if ($uid <= 0) {
            return '';
        }

        $ft = $db->table('forum_thanks');
        $fp = $db->table('forum_posts');
        $topics = $db->table('forum_topics');
        $u = $db->table('users');

        $receivedCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$ft} t INNER JOIN {$fp} fp ON fp.id = t.post_id WHERE fp.author_id = ?", [$uid]) ?? 0);
        $givenCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$ft} WHERE user_id = ?", [$uid]) ?? 0);

        $recent = $db->fetchAll(
            "SELECT t.created_at, fp.id AS post_id, fp.topic_id, tp.title AS topic_title,
                    u.id AS from_uid, u.username AS from_name, u.role_slug AS from_role, u.is_main_admin AS from_main
             FROM {$ft} t
             INNER JOIN {$fp} fp ON fp.id = t.post_id
             LEFT JOIN {$topics} tp ON tp.id = fp.topic_id
             INNER JOIN {$u} u ON u.id = t.user_id
             WHERE fp.author_id = ?
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT 15",
            [$uid]
        );

        $rows = '';
        foreach ($recent as $r) {
            $tTitle = trim((string)($r['topic_title'] ?? 'Gelöschtes Thema'));
            $fromHtml = $sc->renderUsername((string)$r['from_name'], (string)$r['from_role'], 'body', 'index.php?route=profile&id=' . (int)$r['from_uid'], !empty($r['from_main']));
            $dt = !empty($r['created_at']) ? date('d.m.Y H:i', (int)$r['created_at']) : '—';
            $rows .= '<tr>'
                . '<td><a href="index.php?route=forum-topic&amp;id=' . (int)$r['topic_id'] . '#post-' . (int)$r['post_id'] . '">' . $e($tTitle) . '</a></td>'
                . '<td>' . $fromHtml . '</td>'
                . '<td>' . $e($dt) . '</td>'
                . '</tr>';
        }
        if ($rows === '') {
            $rows = '<tr><td colspan="3" class="mnc-muted">Noch keine Danksagungen erhalten.</td></tr>';
        }

        return '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">'
            . '<div><strong>' . Icons::svg('heart', 14) . ' Erhaltene Danke: ' . $receivedCnt . '</strong> &nbsp;&middot;&nbsp; Abgegebene Danke: <strong>' . $givenCnt . '</strong></div>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=forum-thanks-toplist&amp;id=' . $uid . '">Alle in Topliste ansehen &rarr;</a>'
            . '</div>'
            . '<table class="mnc-table"><thead><tr><th>Forenthema</th><th>Bedankt von</th><th>Zeitpunkt</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    /**
     * Seitenbox-Widget `forum_thanks_top_box` (Top 5 bedankte Mitglieder).
     */
    private static function renderTopWidget(App $app): string
    {
        $db = $app->db();
        $sc = $app->statusColors();
        $e = static fn(mixed $v): string => Security::escape($v);
        $ft = $db->table('forum_thanks');
        $fp = $db->table('forum_posts');
        $topics = $db->table('forum_topics');
        $u = $db->table('users');

        $nameExpr = "COALESCE(u.username, NULLIF(fp.author_name, ''), 'Ehemaliges Mitglied')";
        $roleExpr = "COALESCE(u.role_slug, 'user')";
        $mainExpr = 'COALESCE(u.is_main_admin, 0)';
        $hasAccExpr = 'CASE WHEN u.id IS NOT NULL THEN 1 ELSE 0 END';

        $top = $db->fetchAll(
            "SELECT fp.author_id AS user_id, {$nameExpr} AS username, {$roleExpr} AS role_slug, {$mainExpr} AS is_main_admin, {$hasAccExpr} AS has_account, COUNT(t.id) AS cnt
             FROM {$ft} t
             INNER JOIN {$fp} fp ON fp.id = t.post_id
             INNER JOIN {$topics} tp ON tp.id = fp.topic_id
             LEFT JOIN {$u} u ON u.id = fp.author_id
             GROUP BY fp.author_id, {$nameExpr}, {$roleExpr}, {$mainExpr}, {$hasAccExpr}
             ORDER BY cnt DESC, fp.author_id ASC, username ASC
             LIMIT 5"
        );

        if ($top === []) {
            return '<div class="mnc-muted" style="font-size:12px;">Noch keine Danksagungen vorhanden.</div>';
        }

        $icoHeart = Icons::svg('heart', 11);
        $out = '<div style="display:flex;flex-direction:column;gap:5px;font-size:12px;">';
        $pos = 1;
        foreach ($top as $row) {
            $uid = (int)$row['user_id'];
            $nameHtml = (!empty($row['has_account']) && $uid > 0)
                ? $sc->renderUsername((string)$row['username'], (string)$row['role_slug'], 'body', 'index.php?route=profile&id=' . $uid, !empty($row['is_main_admin']))
                : '<strong>' . $e((string)$row['username']) . '</strong>';
            $out .= '<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;padding:3px 0;border-bottom:1px solid var(--mnc-border,#e2e8f0);">'
                . '<span><strong>' . $pos . '.</strong> ' . $nameHtml . '</span>'
                . '<span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;border-radius:999px;background:#fee2e2;color:#b91c1c;font-weight:800;font-size:10.5px;">' . $icoHeart . ' ' . (int)$row['cnt'] . '</span>'
                . '</div>';
            $pos++;
        }
        $out .= '<div style="text-align:center;padding-top:4px;"><a href="index.php?route=forum-thanks-toplist" style="font-size:11.5px;font-weight:700;">' . Icons::svg('star', 12) . ' Zur gesamten Topliste &rarr;</a></div></div>';
        return $out;
    }

    /**
     * ACP-Verwaltung (`AddOns → Forum-Bedankomat`): Einstellungen, KPIs, DB-Wartung, Top 10 & Einzel-Moderation.
     */
    private function handleAdmin(Request $r, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $cfg = $app->config();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();

        self::ensureTable($db);

        if ($r->isPost()) {
            $act = $r->postString('ft_action', 'save');
            if ($act === 'delete_one') {
                $delId = $r->postInt('thank_id', 0);
                if ($delId > 0) {
                    $db->delete('forum_thanks', ['id' => $delId]);
                    Session::flash('warning', 'Einzelne Danksagung wurde gelöscht.');
                }
            } elseif ($act === 'clean_dead') {
                $removed = self::deleteDeadThanks($db);
                Session::flash('success', 'Verwaiste Danksagungen wurden bereinigt (' . $removed . ' entfernt).');
            } elseif ($act === 'reset_all') {
                $db->execute('DELETE FROM ' . $db->table('forum_thanks'));
                Session::flash('warning', 'Alle Danksagungen wurden komplett aus der Tabelle entfernt.');
            } else {
                $cfg->save($db, 'forum_thanks_enabled', $r->postString('forum_thanks_enabled', '1') === '1', 'forum');
                Session::flash('success', 'Bedankomat-Einstellungen wurden gespeichert.');
            }
            return Response::redirect('index.php?route=forum-thanks');
        }

        $ft = $db->table('forum_thanks');
        $fp = $db->table('forum_posts');
        $topics = $db->table('forum_topics');
        $u = $db->table('users');

        $totalThanks = (int)($db->fetchValue("SELECT COUNT(*) FROM {$ft}") ?? 0);
        $totalPosts = (int)($db->fetchValue("SELECT COUNT(DISTINCT post_id) FROM {$ft}") ?? 0);
        $totalMembers = (int)($db->fetchValue("SELECT COUNT(DISTINCT fp.author_id) FROM {$ft} t INNER JOIN {$fp} fp ON fp.id = t.post_id") ?? 0);

        $topReceivers = $db->fetchAll(
            "SELECT fp.author_id, COALESCE(u.username, fp.author_name) AS username, COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin, COUNT(*) AS cnt
             FROM {$ft} t
             INNER JOIN {$fp} fp ON fp.id = t.post_id
             LEFT JOIN {$u} u ON u.id = fp.author_id
             GROUP BY fp.author_id, username, role_slug, is_main_admin
             ORDER BY cnt DESC
             LIMIT 10"
        );

        $recentLogs = $db->fetchAll(
            "SELECT t.id AS thank_id, t.post_id, t.created_at, fp.topic_id, tp.title AS topic_title,
                    COALESCE(ua.username, fp.author_name) AS author_name, COALESCE(ua.role_slug, 'user') AS author_role, COALESCE(ua.is_main_admin, 0) AS author_main,
                    COALESCE(ug.username, 'Benutzer') AS giver_name, COALESCE(ug.role_slug, 'user') AS giver_role, COALESCE(ug.is_main_admin, 0) AS giver_main
             FROM {$ft} t
             LEFT JOIN {$fp} fp ON fp.id = t.post_id
             LEFT JOIN {$topics} tp ON tp.id = fp.topic_id
             LEFT JOIN {$u} ua ON ua.id = fp.author_id
             LEFT JOIN {$u} ug ON ug.id = t.user_id
             ORDER BY t.id DESC
             LIMIT 25"
        );

        $isOn = $cfg->getBool('forum_thanks_enabled', true);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $topRows = '';
        $rank = 1;
        foreach ($topReceivers as $tr) {
            $nameHtml = $sc->renderUsername((string)$tr['username'], (string)$tr['role_slug'], 'body', '', !empty($tr['is_main_admin']));
            $topRows .= '<tr><td><strong>#' . $rank . '</strong></td><td>' . $nameHtml . '</td><td><strong>' . (int)$tr['cnt'] . '</strong></td></tr>';
            $rank++;
        }
        if ($topRows === '') {
            $topRows = '<tr><td colspan="3" class="mnc-muted">Noch keine Danksagungen vorhanden.</td></tr>';
        }

        $logRows = '';
        foreach ($recentLogs as $lg) {
            $tTitle = trim((string)($lg['topic_title'] ?? 'Gelöschtes Thema'));
            $aHtml = $sc->renderUsername((string)$lg['author_name'], (string)$lg['author_role'], 'body', '', !empty($lg['author_main']));
            $gHtml = $sc->renderUsername((string)$lg['giver_name'], (string)$lg['giver_role'], 'body', '', !empty($lg['giver_main']));
            $dt = !empty($lg['created_at']) ? date('d.m.Y H:i', (int)$lg['created_at']) : '—';
            $delBtn = '<form method="post" action="index.php?route=forum-thanks" style="display:inline;margin:0;" onsubmit="return confirm(\'Diese Danksagung löschen?\');">' . $csrf
                . '<input type="hidden" name="ft_action" value="delete_one"><input type="hidden" name="thank_id" value="' . (int)$lg['thank_id'] . '">'
                . '<button type="submit" class="mnc-acp-icobtn is-del" title="Löschen">' . Icons::svg('trash', 14) . '</button></form>';
            $logRows .= '<tr><td><strong>' . $e($tTitle) . '</strong> <span class="mnc-muted">(#' . (int)$lg['post_id'] . ')</span></td><td>' . $aHtml . '</td><td>' . $gHtml . '</td><td>' . $e($dt) . '</td><td style="text-align:right;">' . $delBtn . '</td></tr>';
        }
        if ($logRows === '') {
            $logRows = '<tr><td colspan="5" class="mnc-muted">Noch keine Einträge vorhanden.</td></tr>';
        }

        $html = '<div class="mnc-acp-page-head">'
            . '<h1>' . Icons::svg('heart', 18) . ' AddOn: Forum-Bedankomat</h1>'
            . '<p class="mnc-muted">1-Klick-Danksagungen unter Forenbeiträgen, Thread-Zusammenfassung (#thanks), 4-Sekunden-Statusfenster, Rollen-Filter-Topliste, Profil-Tab &amp; Seitenbox-Widget.</p>'
            . '</div>'
            . '<section class="mnc-card" style="padding:0;overflow:hidden;">'
            . '<h2 style="margin:0;">' . Icons::svg('heart', 16) . ' Einstellungen, Statistik &amp; Datenbankwartung</h2>'
            . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;padding:12px 14px;background:#f8fafc;border-bottom:1px solid #e2e8f0;">'
            . '<div style="background:#fff;border:1px solid var(--mnc-acp-border,#d1e7d5);border-left:3px solid var(--mnc-acp-accent,#16a34a);border-radius:6px;padding:8px 12px;"><strong style="display:block;font-size:19px;">' . $totalThanks . '</strong><span class="mnc-muted" style="font-size:11.5px;">Danksagungen gesamt</span></div>'
            . '<div style="background:#fff;border:1px solid var(--mnc-acp-border,#d1e7d5);border-left:3px solid var(--mnc-acp-accent,#16a34a);border-radius:6px;padding:8px 12px;"><strong style="display:block;font-size:19px;">' . $totalPosts . '</strong><span class="mnc-muted" style="font-size:11.5px;">Bedankte Forenbeiträge</span></div>'
            . '<div style="background:#fff;border:1px solid var(--mnc-acp-border,#d1e7d5);border-left:3px solid var(--mnc-acp-accent,#16a34a);border-radius:6px;padding:8px 12px;"><strong style="display:block;font-size:19px;">' . $totalMembers . '</strong><span class="mnc-muted" style="font-size:11.5px;">Bedankte Mitglieder</span></div>'
            . '</div>'
            . '<form method="post" action="index.php?route=forum-thanks" style="margin:0;">' . $csrf . '<input type="hidden" name="ft_action" value="save">'
            . '<div class="mnc-edit-table">'
            . '<div class="mnc-edit-row"><div class="mnc-edit-label"><strong>Bedankomat aktiv</strong><div class="mnc-muted">Aktiviert Beitrags-Kasten, #thanks-Box, Topliste &amp; Profil-Tab.</div></div>'
            . '<div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;">'
            . '<label class="mnc-checkbox"><input type="radio" name="forum_thanks_enabled" value="1"' . ($isOn ? ' checked' : '') . '><span>Aktiviert</span></label>'
            . '<label class="mnc-checkbox"><input type="radio" name="forum_thanks_enabled" value="0"' . (!$isOn ? ' checked' : '') . '><span>Pausiert</span></label>'
            . '<a class="mnc-btn mnc-btn-sm" href="../index.php?route=forum-thanks-toplist" target="_blank" rel="noopener">' . Icons::svg('star', 13) . ' Öffentliche Topliste öffnen &rarr;</a>'
            . '</div></div>'
            . '</div><div class="mnc-edit-footbar" style="display:flex;gap:8px;justify-content:center;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>'
            . '</div></form>'
            . '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:10px 14px;background:#fffbeb;border-top:1px solid #fde68a;font-size:12px;">'
            . '<span><strong>Datenbankwartung:</strong> Tote Einträge gelöschter Threads entfernen oder komplette Tabelle leeren</span>'
            . '<div style="display:flex;gap:8px;flex-wrap:wrap;">'
            . '<form method="post" action="index.php?route=forum-thanks" style="display:inline;margin:0;">' . $csrf . '<input type="hidden" name="ft_action" value="clean_dead">'
            . '<button type="submit" class="mnc-btn mnc-btn-sm">' . Icons::svg('search', 13) . ' Tote Einträge aufräumen</button></form>'
            . '<form method="post" action="index.php?route=forum-thanks" style="display:inline;margin:0;" onsubmit="return confirm(\'Alle Danksagungen unwiderruflich löschen?\');">' . $csrf . '<input type="hidden" name="ft_action" value="reset_all">'
            . '<button type="submit" class="mnc-btn mnc-btn-sm" style="border-color:#fca5a5;color:#991b1b;">' . Icons::svg('trash', 13) . ' Tabelle zurücksetzen</button></form>'
            . '</div></div>'
            . '</section>'
            . '<section class="mnc-card" style="padding:0;overflow:hidden;margin-top:14px;">'
            . '<h2 style="margin:0;">' . Icons::svg('star', 15) . ' Top 10 – Meistbedankte Mitglieder</h2>'
            . '<table class="mnc-table" style="margin:0;"><thead><tr><th style="width:60px;">Platz</th><th>Mitglied</th><th>Erhaltene Danke</th></tr></thead><tbody>' . $topRows . '</tbody></table>'
            . '</section>'
            . '<section class="mnc-card" style="padding:0;overflow:hidden;margin-top:14px;">'
            . '<h2 style="margin:0;">' . Icons::svg('users', 15) . ' Letzte Danksagungen (Einzel-Moderation)</h2>'
            . '<div style="overflow-x:auto;"><table class="mnc-table" style="margin:0;"><thead><tr><th>Thema / Beitrag</th><th>Autor</th><th>Bedankt von</th><th>Zeitpunkt</th><th style="text-align:right;">Aktion</th></tr></thead><tbody>' . $logRows . '</tbody></table></div>'
            . '</section>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Forum-Bedankomat',
            'content' => $html,
        ]));
    }
}
