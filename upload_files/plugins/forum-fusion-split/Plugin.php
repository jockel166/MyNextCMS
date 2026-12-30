<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ForumFusionSplit;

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
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;
use Throwable;

/**
 * 1-Klick-AddOn #23: Forum Fusion-Split (Themen zusammenführen & teilen – 100 % Clean-Room, 0 Core-Patches).
 *
 * Funktionsumfang:
 *  - Nahtlose Integration in das Forenthema-Moderations-Dropdown („Thema zusammenführen“ & „Thema teilen“)
 *  - Frontend-Assistent „Thema zusammenführen“ (?route=forum-fusion&topic=ID) mit Board-/Suchfilter,
 *    Ziel-ID-Direkteingabe, Aufrufe-Addition, Umfrage-Übernahme, optionalem Hinweis-Beitrag & Verweis-Thread
 *  - Frontend-Assistent „Thema teilen“ (?route=forum-split&topic=ID) mit Einzelbeitrags-Checkboxen
 *    ODER „Ab hier teilen“-Schnellaktion, Ziel-Board, Präfix, Pin/Lock & Querverweis-Notizen
 *  - ACP-Verwaltung direkt unter Core-Gruppe „Foren“ -> „Themen teilen & fusionieren“ (Direkt-Werkzeuge,
 *    Moderations-Protokoll & Einstellungen)
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        require_once __DIR__ . '/FusionSplitService.php';

        $manager->registerPermission('plugin.forum_fusion_split', 'Forenthemen zusammenführen & teilen');
        $manager->registerAdminMenu('forum', 'forum-fusion-split', 'Themen teilen & fusionieren', 'layers', 'forum.moderate', 75);

        $manager->adminRouter()->add(
            'forum-fusion-split',
            fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin),
            ['GET', 'POST'],
            'forum.moderate'
        );

        $manager->frontendRouter()->add(
            'forum-fusion',
            fn(Request $r, App $app): Response => $this->handleFusion($r, $app),
            ['GET', 'POST']
        );

        $manager->frontendRouter()->add(
            'forum-split',
            fn(Request $r, App $app): Response => $this->handleSplit($r, $app),
            ['GET', 'POST']
        );

        // Nahtlose Injektion in das Forenthema-Moderations-Dropdown (.mnc-f3-mod-select) ohne 1 Zeile Core-Patch
        $manager->events()->listen('layout.after_footer', static function (string $html, array $ctx): string {
            if (($ctx['route'] ?? '') !== 'forum-topic') {
                return $html;
            }
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App || !$app->config()->getBool('forum_fs_enabled', true)) {
                return $html;
            }
            if (!$app->auth()->can('forum.moderate') && !$app->auth()->can('plugin.forum_fusion_split')) {
                return $html;
            }
            return $html . self::renderModSelectInjection();
        }, 18);
    }

    public function install(Database $db, Config $config): void
    {
        require_once __DIR__ . '/FusionSplitService.php';
        FusionSplitService::ensureSchema($db);
        $config->save($db, 'forum_fs_enabled', true, 'forum');
        $config->save($db, 'forum_fs_default_merge_views', true, 'forum');
        $config->save($db, 'forum_fs_default_notice', true, 'forum');
        $config->save($db, 'forum_fs_allow_redirect', true, 'forum');
    }

    public function uninstall(Database $db, Config $config): void
    {
        $config->save($db, 'forum_fs_enabled', false, 'forum');
    }

    private static function canUse(App $app): bool
    {
        return $app->auth()->check()
            && ($app->auth()->can('forum.moderate') || $app->auth()->can('plugin.forum_fusion_split'));
    }

    private static function renderModSelectInjection(): string
    {
        return '<script>(function(){'
            . 'var form=document.querySelector(".mnc-f3-mod-form");'
            . 'if(!form)return;'
            . 'var sel=form.querySelector("select.mnc-f3-mod-select");'
            . 'var tidInp=form.querySelector("input[name=topic_id]");'
            . 'var tid=tidInp?parseInt(tidInp.value,10):0;'
            . 'if(!sel||!tid||sel.querySelector("option[value=fs_fusion]"))return;'
            . 'var delOpt=sel.querySelector("option[value=delete_topic]");'
            . 'var oFuse=document.createElement("option");oFuse.value="fs_fusion";oFuse.textContent="Thema zusammenführen";'
            . 'var oSplit=document.createElement("option");oSplit.value="fs_split";oSplit.textContent="Thema teilen";'
            . 'if(delOpt&&delOpt.parentNode===sel){sel.insertBefore(oFuse,delOpt);sel.insertBefore(oSplit,delOpt);}'
            . 'else{sel.appendChild(oFuse);sel.appendChild(oSplit);}'
            . 'form.addEventListener("submit",function(ev){'
            . 'var v=sel.value;'
            . 'if(v==="fs_fusion"){ev.preventDefault();window.location.href="index.php?route=forum-fusion&topic="+tid;}'
            . 'else if(v==="fs_split"){ev.preventDefault();window.location.href="index.php?route=forum-split&topic="+tid;}'
            . '});'
            . '})();</script>';
    }

    // =========================================================================
    // Frontend: Thema zusammenführen (?route=forum-fusion&topic=ID)
    // =========================================================================

    private function handleFusion(Request $request, App $app): Response
    {
        if (!self::canUse($app)) {
            return $app->renderError(403, 'Zugriff verweigert', 'Für das Zusammenführen von Forenthemen fehlen Ihnen die Moderationsrechte.');
        }
        if (!$app->config()->getBool('forum_fs_enabled', true)) {
            return $app->renderError(403, 'Deaktiviert', 'Forum Fusion-Split ist derzeit im ACP deaktiviert.');
        }

        $db = $app->db();
        $cfg = $app->config();
        $user = $app->auth()->user();
        $topicId = $request->isPost() ? $request->postInt('source_topic_id', 0) : $request->getInt('topic', 0);
        $source = $app->forum()->findTopic($topicId);

        if ($source === null) {
            return $app->renderError(404, 'Thema nicht gefunden', 'Das gewählte Quell-Thema existiert nicht.');
        }

        $error = '';
        $filterBoard = $request->getInt('board_filter', 0);
        $filterQuery = trim($request->getString('q', ''));
        $selectedTargetId = $request->isPost() ? $request->postInt('target_topic_id', 0) : 0;
        $manualTargetId = $request->isPost() ? $request->postInt('target_topic_id_manual', 0) : 0;

        if ($request->isPost()) {
            $effectiveTargetId = $manualTargetId > 0 ? $manualTargetId : $selectedTargetId;
            try {
                $res = FusionSplitService::fuseTopics(
                    $app,
                    $topicId,
                    $effectiveTargetId,
                    (int)($user['id'] ?? 0),
                    (string)($user['username'] ?? 'Moderator'),
                    [
                        'new_title' => $request->postString('new_title', ''),
                        'merge_views' => $request->postBool('merge_views'),
                        'add_notice' => $request->postBool('add_notice'),
                        'notice_text' => $request->postString('notice_text', ''),
                        'leave_redirect' => $cfg->getBool('forum_fs_allow_redirect', true) && $request->postBool('leave_redirect'),
                    ]
                );
                Session::flash(
                    'success',
                    'Themen erfolgreich zusammengeführt (' . $res['moved_posts'] . ' Beiträge in „' . $res['target_title'] . '“ übernommen).'
                );
                return Response::redirect('index.php?route=forum-topic&id=' . $res['target_topic_id']);
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $posts = FusionSplitService::listAllTopicPosts($db, $topicId);
        $boards = FusionSplitService::listBoardsSelectable($db);
        $candidates = FusionSplitService::listCandidateTargetTopics($db, $topicId, $filterBoard, $filterQuery, 120);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $defaultMergeViews = $cfg->getBool('forum_fs_default_merge_views', true);
        $defaultNotice = $cfg->getBool('forum_fs_default_notice', true);
        $allowRedirect = $cfg->getBool('forum_fs_allow_redirect', true);

        $boardOpts = '<option value="0">Alle Foren durchsuchen</option>';
        foreach ($boards as $b) {
            $bid = (int)$b['id'];
            $lbl = ($b['parent_title'] !== '' ? $b['parent_title'] . ' → ' : '') . (string)$b['title'];
            $boardOpts .= '<option value="' . $bid . '"' . ($filterBoard === $bid ? ' selected' : '') . '>' . $e($lbl) . '</option>';
        }

        $groupedCandidates = [];
        foreach ($candidates as $c) {
            $groupedCandidates[(string)$c['board_title']][] = $c;
        }
        $targetOpts = '<option value="0">— Ziel-Thema auswählen —</option>';
        foreach ($groupedCandidates as $bTitle => $list) {
            $targetOpts .= '<optgroup label="' . $e($bTitle) . '">';
            foreach ($list as $c) {
                $cid = (int)$c['id'];
                $sel = $selectedTargetId === $cid ? ' selected' : '';
                $meta = '#' . $cid . ' · ' . (string)$c['title'] . ' (' . ((int)$c['replies_count'] + 1) . ' Beiträge)';
                $targetOpts .= '<option value="' . $cid . '"' . $sel . '>' . $e($meta) . '</option>';
            }
            $targetOpts .= '</optgroup>';
        }

        $previewRows = '';
        $shown = array_slice($posts, 0, 5);
        foreach ($shown as $idx => $p) {
            $snip = Bbcode::toPlainText((string)$p['body'], 160);
            $previewRows .= '<div style="padding:7px 10px;border-bottom:1px solid #e2e8f0;font-size:12.5px;">'
                . '<div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:2px;">'
                . '<strong>#' . ($idx + 1) . ' · ' . $e((string)$p['author_name']) . '</strong>'
                . '<span class="mnc-muted">' . date('d.m.Y H:i', (int)$p['created_at']) . '</span>'
                . '</div>'
                . '<div style="color:#475569;">' . $e($snip) . '</div>'
                . '</div>';
        }
        if (count($posts) > 5) {
            $previewRows .= '<div style="padding:6px 10px;font-size:12px;color:#64748b;">… sowie ' . (count($posts) - 5) . ' weitere Beiträge.</div>';
        }

        $html = self::sharedFrontendCss()
            . '<div class="mnc-fs-wrap">'
            . '<div class="mnc-fs-crumb">'
            . '<a href="index.php?route=forum">Forum</a> &raquo; '
            . '<a href="index.php?route=forum-board&amp;id=' . (int)$source['board_id'] . '">' . $e((string)$source['board_title']) . '</a> &raquo; '
            . '<a href="index.php?route=forum-topic&amp;id=' . $topicId . '">' . $e((string)$source['title']) . '</a> &raquo; '
            . '<strong>Thema zusammenführen</strong>'
            . '</div>'
            . '<section class="mnc-fs-card">'
            . '<div class="mnc-fs-head">'
            . '<h1 class="mnc-fs-title">' . Icons::svg('layers', 17) . ' Thema zusammenführen (Fusion)</h1>'
            . '<div class="mnc-fs-head-links">'
            . '<a href="index.php?route=forum-split&amp;topic=' . $topicId . '">Stattdessen teilen</a>'
            . '<a href="index.php?route=forum-topic&amp;id=' . $topicId . '">Zurück zum Thema</a>'
            . '</div>'
            . '</div>'
            . '<div class="mnc-fs-body">'
            . ($error !== '' ? '<div class="mnc-alert mnc-alert-danger" style="margin-bottom:12px;">' . $e($error) . '</div>' : '')
            . '<div class="mnc-fs-info-box">'
            . '<div><strong>Quell-Thema #' . $topicId . ':</strong> ' . $e((string)$source['title']) . '</div>'
            . '<div class="mnc-muted" style="font-size:12px;margin-top:3px;">Forum: ' . $e((string)$source['board_title'])
            . ' · Autor: ' . $e((string)$source['author_name'])
            . ' · Beiträge: <strong>' . count($posts) . '</strong>'
            . ' · Aufrufe: ' . (int)$source['views_count'] . '</div>'
            . '</div>'
            . '<form method="get" action="index.php" class="mnc-fs-filter-bar">'
            . '<input type="hidden" name="route" value="forum-fusion">'
            . '<input type="hidden" name="topic" value="' . $topicId . '">'
            . '<select name="board_filter" class="mnc-fs-input" style="max-width:260px;">' . $boardOpts . '</select>'
            . '<input type="text" name="q" value="' . $e($filterQuery) . '" placeholder="Ziel-Thema suchen (Titel oder ID)…" class="mnc-fs-input">'
            . '<button type="submit" class="mnc-btn mnc-btn-secondary">Filtern</button>'
            . '</form>'
            . '<form method="post" action="index.php?route=forum-fusion&amp;topic=' . $topicId . '" onsubmit="return confirm(\'Alle ' . count($posts) . ' Beiträge dieses Themas jetzt mit dem gewählten Ziel-Thema zusammenführen?\');">'
            . $csrf
            . '<input type="hidden" name="source_topic_id" value="' . $topicId . '">'
            . '<div class="mnc-fs-grid">'
            . '<div class="mnc-fs-field">'
            . '<label for="mncFsTarget"><strong>Ziel-Thema aus Liste wählen</strong></label>'
            . '<select id="mncFsTarget" name="target_topic_id" class="mnc-fs-input">' . $targetOpts . '</select>'
            . '<small class="mnc-muted">Alle Beiträge werden chronologisch in das gewählte Ziel-Thema einsortiert. Anhänge &amp; Danksagungen bleiben vollständig erhalten.</small>'
            . '</div>'
            . '<div class="mnc-fs-field">'
            . '<label for="mncFsTargetId"><strong>oder Ziel-Themen-ID direkt eingeben</strong></label>'
            . '<input type="number" id="mncFsTargetId" name="target_topic_id_manual" min="1" value="' . ($manualTargetId > 0 ? $manualTargetId : '') . '" placeholder="z. B. 143" class="mnc-fs-input">'
            . '<small class="mnc-muted">Hat Vorrang vor der Listen-Auswahl – praktisch bei sehr vielen Themen.</small>'
            . '</div>'
            . '</div>'
            . '<div class="mnc-fs-field" style="margin-top:12px;">'
            . '<label for="mncFsNewTitle"><strong>Neuer Titel für das Ziel-Thema (optional)</strong></label>'
            . '<input type="text" id="mncFsNewTitle" name="new_title" maxlength="200" value="' . $e($request->postString('new_title', '')) . '" placeholder="Leer lassen, um den bisherigen Titel des Ziel-Themas beizubehalten" class="mnc-fs-input">'
            . '</div>'
            . '<div class="mnc-fs-checks">'
            . '<label><input type="checkbox" name="merge_views" value="1"' . ($defaultMergeViews ? ' checked' : '') . '> Aufrufe (Views) des Quell-Themas zum Ziel-Thema addieren</label>'
            . '<label><input type="checkbox" name="add_notice" value="1"' . ($defaultNotice ? ' checked' : '') . '> Automatischen Moderations-Hinweisbeitrag im Ziel-Thema erstellen</label>'
            . ($allowRedirect ? '<label><input type="checkbox" name="leave_redirect" value="1"> Geschlossenen Verweis-Thread im alten Forum stehen lassen (statt Quell-Thema komplett zu löschen)</label>' : '')
            . '</div>'
            . '<div class="mnc-fs-field" style="margin-top:10px;">'
            . '<label for="mncFsNotice">Eigener Hinweis-Text (optional, nur wenn Hinweisbeitrag aktiv)</label>'
            . '<input type="text" id="mncFsNotice" name="notice_text" maxlength="500" placeholder="Leer = automatischer Standard-Hinweis" class="mnc-fs-input">'
            . '</div>'
            . '<div class="mnc-fs-actions">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">' . Icons::svg('check', 15) . ' Themen jetzt zusammenführen</button>'
            . '<a href="index.php?route=forum-topic&amp;id=' . $topicId . '" class="mnc-btn mnc-btn-secondary">Abbrechen</a>'
            . '</div>'
            . '</form>'
            . '<div style="margin-top:16px;border:1px solid #cbd5e1;border-radius:6px;overflow:hidden;">'
            . '<div style="background:#f1f5f9;padding:7px 10px;font-weight:700;font-size:12.5px;border-bottom:1px solid #cbd5e1;">Beitrags-Vorschau des Quell-Themas (' . count($posts) . ' Beiträge)</div>'
            . $previewRows
            . '</div>'
            . '</div>'
            . '</section>'
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Thema zusammenführen – Forum',
            'content' => $html,
        ]));
    }

    // =========================================================================
    // Frontend: Thema teilen (?route=forum-split&topic=ID)
    // =========================================================================

    private function handleSplit(Request $request, App $app): Response
    {
        if (!self::canUse($app)) {
            return $app->renderError(403, 'Zugriff verweigert', 'Für das Teilen von Forenthemen fehlen Ihnen die Moderationsrechte.');
        }
        if (!$app->config()->getBool('forum_fs_enabled', true)) {
            return $app->renderError(403, 'Deaktiviert', 'Forum Fusion-Split ist derzeit im ACP deaktiviert.');
        }

        $db = $app->db();
        $cfg = $app->config();
        $user = $app->auth()->user();
        $topicId = $request->isPost() ? $request->postInt('source_topic_id', 0) : $request->getInt('topic', 0);
        $source = $app->forum()->findTopic($topicId);

        if ($source === null) {
            return $app->renderError(404, 'Thema nicht gefunden', 'Das gewählte Thema existiert nicht.');
        }

        $posts = FusionSplitService::listAllTopicPosts($db, $topicId);
        $error = '';

        if ($request->isPost()) {
            $rawSelected = $request->post('post_ids', []);
            $postIds = is_array($rawSelected) ? array_values(array_filter(array_map('intval', $rawSelected))) : [];
            $splitFrom = $request->postInt('split_from_post_id', 0);
            try {
                $res = FusionSplitService::splitTopic(
                    $app,
                    $topicId,
                    $postIds,
                    $request->postString('new_title', ''),
                    $request->postInt('target_board_id', (int)$source['board_id']),
                    (int)($user['id'] ?? 0),
                    (string)($user['username'] ?? 'Moderator'),
                    [
                        'split_from_post_id' => $splitFrom,
                        'prefix_id' => $request->postInt('prefix_id', 0),
                        'is_pinned' => $request->postBool('is_pinned'),
                        'is_locked' => $request->postBool('is_locked'),
                        'add_notice' => $request->postBool('add_notice'),
                    ]
                );
                Session::flash(
                    'success',
                    'Thema erfolgreich geteilt: ' . $res['moved_posts'] . ' Beiträge in das neue Thema „' . $res['new_title'] . '“ verschoben.'
                );
                return Response::redirect('index.php?route=forum-topic&id=' . $res['new_topic_id']);
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $boards = FusionSplitService::listBoardsSelectable($db);
        $prefixes = $app->forum()->listPrefixes();
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $defaultTitle = $request->isPost()
            ? $request->postString('new_title', '')
            : mb_substr((string)$source['title'] . ' (Teil 2)', 0, 200);
        $targetBoardId = $request->isPost() ? $request->postInt('target_board_id', (int)$source['board_id']) : (int)$source['board_id'];
        $defaultNotice = $cfg->getBool('forum_fs_default_notice', true);

        $boardOpts = '';
        foreach ($boards as $b) {
            $bid = (int)$b['id'];
            $lbl = ($b['parent_title'] !== '' ? $b['parent_title'] . ' → ' : '') . (string)$b['title'];
            $boardOpts .= '<option value="' . $bid . '"' . ($targetBoardId === $bid ? ' selected' : '') . '>' . $e($lbl) . '</option>';
        }

        $prefixOpts = '<option value="0">— Kein Präfix —</option>';
        foreach ($prefixes as $pr) {
            $prefixOpts .= '<option value="' . (int)$pr['id'] . '">' . $e((string)$pr['label']) . '</option>';
        }

        $postRows = '';
        foreach ($posts as $idx => $p) {
            $pid = (int)$p['id'];
            $num = $idx + 1;
            $snip = Bbcode::toPlainText((string)$p['body'], 240);
            $authorHtml = $sc->renderUsername((string)$p['author_name'], (string)$p['author_role'], 'body', '', !empty($p['author_main']));
            $splitFromBtn = $num > 1
                ? '<button type="submit" name="split_from_post_id" value="' . $pid . '" class="mnc-fs-mini-btn" title="Diesen und alle folgenden Beiträge ins neue Thema abtrennen">Ab hier teilen ↓</button>'
                : '<span class="mnc-muted" style="font-size:11px;">Startbeitrag</span>';

            $postRows .= '<tr>'
                . '<td style="width:36px;text-align:center;"><input type="checkbox" name="post_ids[]" value="' . $pid . '" class="mnc-fs-post-cb"' . ($num === 1 ? '' : '') . '></td>'
                . '<td style="width:68px;white-space:nowrap;"><strong>#' . $num . '</strong><div class="mnc-muted" style="font-size:11px;">ID ' . $pid . '</div></td>'
                . '<td style="width:160px;">' . $authorHtml . '<div class="mnc-muted" style="font-size:11px;">' . date('d.m.Y H:i', (int)$p['created_at']) . '</div></td>'
                . '<td style="font-size:12.5px;line-height:1.45;">' . $e($snip) . '</td>'
                . '<td style="width:128px;text-align:right;white-space:nowrap;">' . $splitFromBtn . '</td>'
                . '</tr>';
        }

        $bodyInner = count($posts) < 2
            ? '<div class="mnc-alert mnc-alert-warning">Dieses Thema enthält derzeit nur <strong>' . count($posts) . ' Beitrag</strong> und kann erst ab mindestens 2 Beiträgen geteilt werden.</div>'
              . '<div style="margin-top:12px;"><a href="index.php?route=forum-topic&amp;id=' . $topicId . '" class="mnc-btn mnc-btn-secondary">Zurück zum Thema</a></div>'
            : '<form method="post" action="index.php?route=forum-split&amp;topic=' . $topicId . '">'
              . $csrf
              . '<input type="hidden" name="source_topic_id" value="' . $topicId . '">'
              . '<div class="mnc-fs-grid">'
              . '<div class="mnc-fs-field">'
              . '<label for="mncFsSplitTitle"><strong>Titel des neuen Themas *</strong></label>'
              . '<input type="text" id="mncFsSplitTitle" name="new_title" required maxlength="200" value="' . $e($defaultTitle) . '" class="mnc-fs-input">'
              . '</div>'
              . '<div class="mnc-fs-field">'
              . '<label for="mncFsSplitBoard"><strong>Ziel-Forum *</strong></label>'
              . '<select id="mncFsSplitBoard" name="target_board_id" class="mnc-fs-input">' . $boardOpts . '</select>'
              . '</div>'
              . '</div>'
              . '<div class="mnc-fs-grid" style="margin-top:10px;">'
              . '<div class="mnc-fs-field">'
              . '<label for="mncFsSplitPrefix">Präfix (optional)</label>'
              . '<select id="mncFsSplitPrefix" name="prefix_id" class="mnc-fs-input">' . $prefixOpts . '</select>'
              . '</div>'
              . '<div class="mnc-fs-checks" style="margin-top:18px;">'
              . '<label><input type="checkbox" name="add_notice" value="1"' . ($defaultNotice ? ' checked' : '') . '> Querverweis-Notiz im alten &amp; neuen Thema anlegen</label>'
              . '<label><input type="checkbox" name="is_pinned" value="1"> Neues Thema anpinnen</label>'
              . '<label><input type="checkbox" name="is_locked" value="1"> Neues Thema schließen</label>'
              . '</div>'
              . '</div>'
              . '<div class="mnc-fs-toolbar">'
              . '<span><strong>Beiträge auswählen</strong> (mindestens 1 Beitrag muss im Ursprungsthema bleiben):</span>'
              . '<span style="display:inline-flex;gap:8px;">'
              . '<button type="button" class="mnc-fs-mini-btn" onclick="document.querySelectorAll(\'.mnc-fs-post-cb\').forEach(function(c,i){c.checked=i>0;});">Alle außer #1</button>'
              . '<button type="button" class="mnc-fs-mini-btn" onclick="document.querySelectorAll(\'.mnc-fs-post-cb\').forEach(function(c){c.checked=!c.checked;});">Auswahl umkehren</button>'
              . '<button type="button" class="mnc-fs-mini-btn" onclick="document.querySelectorAll(\'.mnc-fs-post-cb\').forEach(function(c){c.checked=false;});">Keine</button>'
              . '</span>'
              . '</div>'
              . '<div style="overflow-x:auto;border:1px solid #cbd5e1;border-radius:6px;">'
              . '<table class="mnc-fs-table"><thead><tr><th></th><th>Nr.</th><th>Autor / Datum</th><th>Beitrags-Auszug</th><th style="text-align:right;">Schnell-Split</th></tr></thead>'
              . '<tbody>' . $postRows . '</tbody></table>'
              . '</div>'
              . '<div class="mnc-fs-actions">'
              . '<button type="submit" class="mnc-btn mnc-btn-primary">' . Icons::svg('check', 15) . ' Ausgewählte Beiträge in neues Thema teilen</button>'
              . '<a href="index.php?route=forum-topic&amp;id=' . $topicId . '" class="mnc-btn mnc-btn-secondary">Abbrechen</a>'
              . '</div>'
              . '</form>';

        $html = self::sharedFrontendCss()
            . '<div class="mnc-fs-wrap">'
            . '<div class="mnc-fs-crumb">'
            . '<a href="index.php?route=forum">Forum</a> &raquo; '
            . '<a href="index.php?route=forum-board&amp;id=' . (int)$source['board_id'] . '">' . $e((string)$source['board_title']) . '</a> &raquo; '
            . '<a href="index.php?route=forum-topic&amp;id=' . $topicId . '">' . $e((string)$source['title']) . '</a> &raquo; '
            . '<strong>Thema teilen</strong>'
            . '</div>'
            . '<section class="mnc-fs-card">'
            . '<div class="mnc-fs-head">'
            . '<h1 class="mnc-fs-title">' . Icons::svg('layers', 17) . ' Thema teilen (Split)</h1>'
            . '<div class="mnc-fs-head-links">'
            . '<a href="index.php?route=forum-fusion&amp;topic=' . $topicId . '">Stattdessen zusammenführen</a>'
            . '<a href="index.php?route=forum-topic&amp;id=' . $topicId . '">Zurück zum Thema</a>'
            . '</div>'
            . '</div>'
            . '<div class="mnc-fs-body">'
            . ($error !== '' ? '<div class="mnc-alert mnc-alert-danger" style="margin-bottom:12px;">' . $e($error) . '</div>' : '')
            . '<div class="mnc-fs-info-box">'
            . '<div><strong>Ursprungsthema #' . $topicId . ':</strong> ' . $e((string)$source['title']) . '</div>'
            . '<div class="mnc-muted" style="font-size:12px;margin-top:3px;">Forum: ' . $e((string)$source['board_title'])
            . ' · Gesamt-Beiträge: <strong>' . count($posts) . '</strong></div>'
            . '</div>'
            . $bodyInner
            . '</div>'
            . '</section>'
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Thema teilen – Forum',
            'content' => $html,
        ]));
    }

    private static function sharedFrontendCss(): string
    {
        return '<style>'
            . '.mnc-fs-wrap{max-width:980px;margin:0 auto;}'
            . '.mnc-fs-crumb{font-size:12.5px;margin-bottom:10px;color:#475569;}'
            . '.mnc-fs-card{background:#fff;border:1px solid #cbd5e1;border-radius:6px;overflow:hidden;box-shadow:0 1px 4px rgba(15,23,42,.06);}'
            . '.mnc-fs-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:10px 14px;background:var(--mnc-accent,#147a42);color:#fff;}'
            . '.mnc-fs-title{margin:0;font-size:15px;font-weight:700;display:inline-flex;align-items:center;gap:7px;color:#fff;}'
            . '.mnc-fs-head-links{display:inline-flex;gap:12px;font-size:12.5px;}'
            . '.mnc-fs-head-links a{color:var(--mnc-acp-top-sub,#ecfdf5);text-decoration:underline;}'
            . '.mnc-fs-body{padding:14px;}'
            . '.mnc-fs-info-box{background:#f8fafc;border:1px solid #cbd5e1;border-left:4px solid var(--mnc-accent,#147a42);border-radius:5px;padding:10px 12px;margin-bottom:12px;}'
            . '.mnc-fs-filter-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;padding:10px;background:#f1f5f9;border:1px solid #dbe4ee;border-radius:5px;}'
            . '.mnc-fs-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;}'
            . '.mnc-fs-field{display:flex;flex-direction:column;gap:4px;}'
            . '.mnc-fs-field label{font-size:13px;color:#1e293b;}'
            . '.mnc-fs-input{width:100%;padding:7px 9px;border:1px solid #cbd5e1;border-radius:4px;font-size:13px;background:#fff;color:#0f172a;box-sizing:border-box;}'
            . '.mnc-fs-checks{display:flex;flex-direction:column;gap:6px;margin-top:12px;font-size:13px;color:#1e293b;}'
            . '.mnc-fs-checks label{display:flex;align-items:center;gap:7px;cursor:pointer;}'
            . '.mnc-fs-toolbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin:14px 0 8px;font-size:13px;}'
            . '.mnc-fs-table{width:100%;border-collapse:collapse;font-size:13px;}'
            . '.mnc-fs-table th{background:#f1f5f9;text-align:left;padding:7px 8px;border-bottom:1px solid #cbd5e1;font-size:12px;color:#334155;}'
            . '.mnc-fs-table td{padding:8px;border-bottom:1px solid #e2e8f0;vertical-align:top;}'
            . '.mnc-fs-table tr:nth-child(even) td{background:#f8fafc;}'
            . '.mnc-fs-mini-btn{padding:4px 8px;font-size:11.5px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;border-radius:4px;cursor:pointer;}'
            . '.mnc-fs-mini-btn:hover{background:#e2e8f0;}'
            . '.mnc-fs-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;}'
            . '</style>';
    }

    // =========================================================================
    // ACP: Foren -> Themen teilen & fusionieren (?route=forum-fusion-split)
    // =========================================================================

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $cfg = $app->config();
        FusionSplitService::ensureSchema($db);

        $tab = $request->getString('tab', 'tools');
        if (!in_array($tab, ['tools', 'logs', 'settings'], true)) {
            $tab = 'tools';
        }

        if ($request->isPost()) {
            $act = $request->postString('fs_action', '');
            if ($act === 'save_settings') {
                $cfg->save($db, 'forum_fs_enabled', $request->postBool('forum_fs_enabled'), 'forum');
                $cfg->save($db, 'forum_fs_default_merge_views', $request->postBool('forum_fs_default_merge_views'), 'forum');
                $cfg->save($db, 'forum_fs_default_notice', $request->postBool('forum_fs_default_notice'), 'forum');
                $cfg->save($db, 'forum_fs_allow_redirect', $request->postBool('forum_fs_allow_redirect'), 'forum');
                Session::flash('success', 'Einstellungen für Forum Fusion-Split wurden gespeichert.');
                return Response::redirect('index.php?route=forum-fusion-split&tab=settings');
            }
            if ($act === 'delete_log') {
                $logId = $request->postInt('log_id', 0);
                if ($logId > 0) {
                    $db->delete(FusionSplitService::LOG_TABLE, ['id' => $logId]);
                    Session::flash('success', 'Protokolleintrag gelöscht.');
                }
                return Response::redirect('index.php?route=forum-fusion-split&tab=logs');
            }
            if ($act === 'clear_logs') {
                $db->execute('DELETE FROM ' . $db->table(FusionSplitService::LOG_TABLE));
                Session::flash('success', 'Moderations-Protokoll vollständig geleert.');
                return Response::redirect('index.php?route=forum-fusion-split&tab=logs');
            }
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $stats = FusionSplitService::stats($db);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $tabNav = '<div class="mnc-tabs" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;">'
            . '<a href="index.php?route=forum-fusion-split&amp;tab=tools" class="mnc-btn ' . ($tab === 'tools' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">1. Direkt-Werkzeuge</a>'
            . '<a href="index.php?route=forum-fusion-split&amp;tab=logs" class="mnc-btn ' . ($tab === 'logs' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">2. Protokoll (' . $stats['total_actions'] . ')</a>'
            . '<a href="index.php?route=forum-fusion-split&amp;tab=settings" class="mnc-btn ' . ($tab === 'settings' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">3. Einstellungen</a>'
            . '</div>';

        $kpis = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:14px;">'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">Fusionen gesamt</div><div style="font-size:22px;font-weight:700;color:var(--mnc-acp-accent,#147a42);">' . $stats['fusions'] . '</div></div>'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">Teilungen gesamt</div><div style="font-size:22px;font-weight:700;color:#0369a1;">' . $stats['splits'] . '</div></div>'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">Verschobene Beiträge</div><div style="font-size:22px;font-weight:700;color:#334155;">' . $stats['total_moved'] . '</div></div>'
            . '<div class="mnc-card" style="padding:12px;"><div class="mnc-muted" style="font-size:12px;">Status</div><div style="font-size:16px;font-weight:700;margin-top:4px;">' . ($cfg->getBool('forum_fs_enabled', true) ? '<span style="color:#16a34a;">Aktiv</span>' : '<span style="color:#dc2626;">Deaktiviert</span>') . '</div></div>'
            . '</div>';

        $content = '';
        if ($tab === 'tools') {
            $ft = $db->table('forum_topics');
            $fb = $db->table('forum_boards');
            $recentTopics = $db->fetchAll(
                "SELECT t.id, t.title, t.author_name, t.replies_count, t.last_post_at, b.title AS board_title
                 FROM {$ft} t
                 INNER JOIN {$fb} b ON b.id = t.board_id
                 ORDER BY t.last_post_at DESC, t.id DESC
                 LIMIT 25"
            );

            $rows = '';
            foreach ($recentTopics as $t) {
                $tid = (int)$t['id'];
                $pCount = (int)$t['replies_count'] + 1;
                $rows .= '<tr>'
                    . '<td>#' . $tid . '</td>'
                    . '<td><a href="../index.php?route=forum-topic&amp;id=' . $tid . '" target="_blank" rel="noopener"><strong>' . $e((string)$t['title']) . '</strong></a></td>'
                    . '<td>' . $e((string)$t['board_title']) . '</td>'
                    . '<td>' . $pCount . '</td>'
                    . '<td>' . date('d.m.Y H:i', (int)$t['last_post_at']) . '</td>'
                    . '<td style="white-space:nowrap;">'
                    . '<a href="../index.php?route=forum-fusion&amp;topic=' . $tid . '" target="_blank" rel="noopener" class="mnc-btn mnc-btn-secondary" style="padding:4px 8px;font-size:12px;">Fusionieren ↗</a> '
                    . ($pCount >= 2
                        ? '<a href="../index.php?route=forum-split&amp;topic=' . $tid . '" target="_blank" rel="noopener" class="mnc-btn mnc-btn-secondary" style="padding:4px 8px;font-size:12px;">Teilen ↗</a>'
                        : '<span class="mnc-muted" style="font-size:11.5px;">(ab 2 Beitr.)</span>')
                    . '</td>'
                    . '</tr>';
            }

            $content = '<div class="mnc-card" style="padding:14px;margin-bottom:14px;">'
                . '<h2 style="margin:0 0 8px;font-size:15px;">Integration im Frontend-Forum</h2>'
                . '<p class="mnc-muted" style="margin:0;font-size:13px;">Moderatoren und Administratoren sehen in jedem Forenthema unten rechts im Menü <strong>„Thema moderieren:“</strong> automatisch die beiden zusätzlichen Einträge <strong>„Thema zusammenführen“</strong> und <strong>„Thema teilen“</strong>. Alternativ können Sie jedes der untenstehenden Themen direkt öffnen.</p>'
                . '</div>'
                . '<div class="mnc-card" style="padding:14px;">'
                . '<h2 style="margin:0 0 10px;font-size:15px;">Aktuelle Forenthemen (Schnellstart)</h2>'
                . '<div style="overflow-x:auto;"><table class="mnc-table"><thead><tr><th>ID</th><th>Thema</th><th>Forum</th><th>Beiträge</th><th>Letzter Beitrag</th><th>Aktionen</th></tr></thead><tbody>'
                . ($rows !== '' ? $rows : '<tr><td colspan="6" class="mnc-muted">Noch keine Forenthemen vorhanden.</td></tr>')
                . '</tbody></table></div></div>';
        } elseif ($tab === 'logs') {
            $filter = $request->getString('type', '');
            $logs = FusionSplitService::listLogs($db, $filter, 80);
            $rows = '';
            foreach ($logs as $l) {
                $isFusion = (string)$l['action_type'] === 'fusion';
                $badge = $isFusion
                    ? '<span style="display:inline-block;padding:2px 7px;border-radius:4px;background:#dcfce7;color:#166534;font-weight:700;font-size:11.5px;">FUSION</span>'
                    : '<span style="display:inline-block;padding:2px 7px;border-radius:4px;background:#e0f2fe;color:#075985;font-weight:700;font-size:11.5px;">SPLIT</span>';
                $modHtml = $sc->renderUsername((string)$l['moderator_name'], (string)$l['mod_role'], 'body', '', !empty($l['mod_main']));
                $rows .= '<tr>'
                    . '<td style="white-space:nowrap;">' . date('d.m.Y H:i', (int)$l['created_at']) . '</td>'
                    . '<td>' . $badge . '</td>'
                    . '<td>' . $modHtml . '</td>'
                    . '<td>#' . (int)$l['source_topic_id'] . ' ' . $e((string)$l['source_topic_title']) . '</td>'
                    . '<td><a href="../index.php?route=forum-topic&amp;id=' . (int)$l['target_topic_id'] . '" target="_blank" rel="noopener">#' . (int)$l['target_topic_id'] . ' ' . $e((string)$l['target_topic_title']) . '</a></td>'
                    . '<td><strong>' . (int)$l['moved_posts'] . '</strong></td>'
                    . '<td><form method="post" action="index.php?route=forum-fusion-split&amp;tab=logs" style="display:inline;">'
                    . $csrf . '<input type="hidden" name="fs_action" value="delete_log"><input type="hidden" name="log_id" value="' . (int)$l['id'] . '">'
                    . '<button type="submit" class="mnc-btn mnc-btn-secondary" style="padding:3px 7px;font-size:11.5px;">Entfernen</button></form></td>'
                    . '</tr>';
            }

            $content = '<div class="mnc-card" style="padding:14px;">'
                . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">'
                . '<div style="display:flex;gap:6px;">'
                . '<a href="index.php?route=forum-fusion-split&amp;tab=logs" class="mnc-btn ' . ($filter === '' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '" style="padding:4px 9px;font-size:12px;">Alle</a>'
                . '<a href="index.php?route=forum-fusion-split&amp;tab=logs&amp;type=fusion" class="mnc-btn ' . ($filter === 'fusion' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '" style="padding:4px 9px;font-size:12px;">Nur Fusionen</a>'
                . '<a href="index.php?route=forum-fusion-split&amp;tab=logs&amp;type=split" class="mnc-btn ' . ($filter === 'split' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '" style="padding:4px 9px;font-size:12px;">Nur Teilungen</a>'
                . '</div>'
                . ($logs !== []
                    ? '<form method="post" action="index.php?route=forum-fusion-split&amp;tab=logs" onsubmit="return confirm(\'Alle Protokolleinträge wirklich löschen?\');">'
                      . $csrf . '<input type="hidden" name="fs_action" value="clear_logs">'
                      . '<button type="submit" class="mnc-btn mnc-btn-secondary" style="padding:4px 9px;font-size:12px;">Protokoll leeren</button></form>'
                    : '')
                . '</div>'
                . '<div style="overflow-x:auto;"><table class="mnc-table"><thead><tr><th>Datum</th><th>Aktion</th><th>Moderator</th><th>Quell-Thema</th><th>Ziel-Thema</th><th>Beiträge</th><th></th></tr></thead><tbody>'
                . ($rows !== '' ? $rows : '<tr><td colspan="7" class="mnc-muted">Noch keine Fusionen oder Teilungen protokolliert.</td></tr>')
                . '</tbody></table></div></div>';
        } else {
            $content = '<div class="mnc-card" style="padding:14px;max-width:720px;">'
                . '<h2 style="margin:0 0 12px;font-size:15px;">Standard-Optionen für Fusion &amp; Split</h2>'
                . '<form method="post" action="index.php?route=forum-fusion-split&amp;tab=settings">'
                . $csrf
                . '<input type="hidden" name="fs_action" value="save_settings">'
                . '<div style="display:flex;flex-direction:column;gap:10px;font-size:13.5px;">'
                . '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="forum_fs_enabled" value="1"' . ($cfg->getBool('forum_fs_enabled', true) ? ' checked' : '') . '> <strong>Forum Fusion-Split aktivieren</strong> (zeigt Einträge im Foren-Moderations-Menü)</label>'
                . '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="forum_fs_default_merge_views" value="1"' . ($cfg->getBool('forum_fs_default_merge_views', true) ? ' checked' : '') . '> Standardmäßig Aufrufe (Views) beim Zusammenführen addieren</label>'
                . '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="forum_fs_default_notice" value="1"' . ($cfg->getBool('forum_fs_default_notice', true) ? ' checked' : '') . '> Standardmäßig automatischen Moderations-Hinweisbeitrag aktivieren</label>'
                . '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="forum_fs_allow_redirect" value="1"' . ($cfg->getBool('forum_fs_allow_redirect', true) ? ' checked' : '') . '> Option „Geschlossenen Verweis-Thread hinterlassen“ beim Zusammenführen anbieten</label>'
                . '</div>'
                . '<div style="margin-top:14px;"><button type="submit" class="mnc-btn mnc-btn-primary">Einstellungen speichern</button></div>'
                . '</form></div>';
        }

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Themen teilen & fusionieren',
            'content' => $kpis . $tabNav . $content,
        ]));
    }
}
