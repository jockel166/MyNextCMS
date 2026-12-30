<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\VideoLibrary;

require_once __DIR__ . '/VideoService.php';
require_once __DIR__ . '/VideoAdminRenderer.php';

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
use MyNextCMS\Models\Faq;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\FaqHelpRenderer;
use MyNextCMS\Services\Icons;

/**
 * 1-Klick-AddOn #9: Video-Mediathek 2.0 (100 % Clean-Room, 0 Kürzungen, 0 Core-Patches).
 * HTML5 MP4/WebM + DSGVO-2-Klick (YouTube/Vimeo/Dailymotion/Twitch), 7 Kategorien, Playlisten,
 * 3-fach-Wertung (Allgemein/Video/Audio), Kommentare, Defekt-Melden, Video-Upload, RSS, Navbox & 7-Tab-ACP.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.video_library', 'Video-Mediathek verwalten');
        $manager->registerAdminMenuGroup('video_library', 'Video-Mediathek', 'file-text', 10);
        $manager->registerAdminMenu('video_library', 'video-library', 'Videos verwalten', 'layers', 'plugin.video_library', 10);
        $manager->registerAdminMenu('video_library', 'video-library&tab=submitted', 'Einsendungen', 'upload', 'plugin.video_library', 20);
        $manager->registerAdminMenu('video_library', 'video-library&tab=broken', 'Defekte Videos', 'alert-triangle', 'plugin.video_library', 30);
        $manager->registerAdminMenu('video_library', 'video-library&tab=cats', 'Kategorien', 'folder', 'plugin.video_library', 40);
        $manager->registerAdminMenu('video_library', 'video-library&tab=playlists', 'Playlisten', 'star', 'plugin.video_library', 50);
        $manager->registerAdminMenu('video_library', 'video-library&tab=comments', 'Kommentare', 'message-square', 'plugin.video_library', 60);
        $manager->registerAdminMenu('video_library', 'video-library&tab=cores', 'Core Verwaltung', 'puzzle', 'plugin.video_library', 70);
        $manager->registerAdminMenu('video_library', 'video-library&tab=settings', 'Konfiguration', 'settings', 'plugin.video_library', 80);
        $manager->registerAdminMenu('video_library', 'video-library&tab=help', 'Anleitung & Hilfe', 'help-circle', 'plugin.video_library', 90);

        $manager->frontendRouter()->add('videos', fn(Request $r, App $app): Response => $this->handleFrontend($r, $app), ['GET', 'POST']);
        $manager->adminRouter()->add('video-library', static fn(Request $r, AdminApp $admin): Response => VideoAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.video_library');

        $manager->registerWidget('video_library_box', 'Videos', function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a class="mnc-btn mnc-btn-sm" href="index.php?route=videos">Zur Video-Mediathek</a>';
            }
            return $this->renderSidebarWidget($app);
        }, 'right');

        $manager->events()->listen('layout.before_header', static function (string $html): string {
            return $html . self::frontendCss();
        }, 29);

        // Generische Core-Editor-Toolbar-Buttons & BBCode-Parser-Tags registrieren (0 Core-Patches!)
        $manager->registerEditorButtons(static fn(App $app): array => VideoService::editorButtons($app), 20);
        $manager->events()->listen('app.booted', static function (string $html, array $ctx): string {
            if (isset($ctx['app']) && $ctx['app'] instanceof App) {
                VideoService::registerBbcodeTags($ctx['app']);
            }
            return $html;
        }, 20);
    }

    public function install(Database $db, Config $config): void
    {
        VideoService::ensureSchema($db);
        $config->save($db, 'plug_video_library_enabled', true, VideoService::CONFIG_GROUP);
        if ($config->get(VideoService::CONFIG_KEY, null) === null) {
            VideoService::saveConfig($db, $config, VideoService::defaultConfig());
        }

        $faq = new Faq($db);
        if (!$faq->hasPluginEntries('video-library')) {
            $catId = $faq->syncPluginCategory('video-library', 'BB-Codes', false, '', 2, 'guest');
            if ($catId > 0) {
                $faq->seedPluginItem('video-library', $catId, 'Videos', FaqHelpRenderer::TOKEN_VIDEOS, '', 30);
            }
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        VideoService::dropSchema($db);
        $config->save($db, 'plug_video_library_enabled', false, VideoService::CONFIG_GROUP);
        (new Faq($db))->removePluginEntries('video-library');
    }

    /**
     * Abwärtskompatibler Wrapper (verwendet u. a. in Test #49).
     *
     * @return array{provider: string, ref: string}|null
     */
    public static function parseVideoSource(string $input): ?array
    {
        return VideoService::parseVideoSource($input);
    }

    // =========================================================================
    // 1. RECHTE SEITENBOX „VIDEOS“ (1:1 MYNEXTGAMING)
    // =========================================================================

    private function renderSidebarWidget(App $app): string
    {
        $db = $app->db();
        VideoService::ensureSchema($db);
        $cfg = VideoService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $visCats = VideoService::visibleCategories($app);
        $visNames = array_keys($visCats);
        $tVids = $db->table(VideoService::TABLE_VIDEOS);
        $tComm = $db->table(VideoService::TABLE_COMMENTS);

        if ($visNames === []) {
            // Fallback falls noch Videos ohne eigene Kategorie-Zeile existieren
            $cnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids} WHERE is_active = 1") ?? 0);
            if ($cnt === 0) {
                return '<p class="mnc-muted" style="margin:0 0 6px;">Noch keine Videos vorhanden.</p>'
                    . '<a href="index.php?route=videos">Zur Übersicht</a>';
            }
        }

        $whereCat = '';
        $catParams = [];
        if ($visNames !== []) {
            $whereCat = ' AND category IN (' . implode(',', array_fill(0, count($visNames), '?')) . ')';
            $catParams = $visNames;
        }

        $driver = (string)$db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $randSql = ($driver === 'sqlite') ? 'RANDOM()' : 'RAND()';
        $orderSql = ((int)($cfg['navbox_order'] ?? 1) === 0) ? 'created_at DESC, id DESC' : $randSql;
        $orderComSql = ((int)($cfg['navbox_order_coms'] ?? 0) === 0) ? 'c.id DESC' : $randSql;
        $cut = max(8, (int)($cfg['navbox_cut'] ?? 18));
        $cutCom = max(8, (int)($cfg['navbox_cut_coms'] ?? 18));
        $cutStr = static fn(string $s, int $lim): string => mb_strlen($s) > $lim ? (mb_substr($s, 0, $lim) . '…') : $s;
        $hlH = max(60, min(260, (int)($cfg['navbox_height'] ?? 140)));
        $hlW = max(80, min(320, (int)($cfg['navbox_width'] ?? 140)));

        $out = '<div class="mnc-vid-box">';
        $hlId = 0;

        // Highlight-Video (1:1 Pill-Titel + direkter Mini-Player mit grünem Rahmen & Glow)
        if (!empty($cfg['navbox_highlight'])) {
            $hlWhere = $whereCat;
            $hlParams = $catParams;
            $hlCat = trim((string)($cfg['navbox_highlight_cat'] ?? 'Alle'));
            if ($hlCat !== '' && $hlCat !== 'Alle' && ($visNames === [] || in_array($hlCat, $visNames, true))) {
                $hlWhere = ' AND category = ?';
                $hlParams = [$hlCat];
            }
            $hl = $db->fetchOne("SELECT * FROM {$tVids} WHERE is_active = 1{$hlWhere} ORDER BY {$orderSql} LIMIT 1", $hlParams);
            if ($hl !== null) {
                $hlId = (int)$hl['id'];
                $hlTit = (string)$hl['title'];
                $hlTh = VideoService::resolveThumbUrl($hl, $cfg);
                $hlProv = strtolower((string)($hl['provider'] ?? ''));
                $hlRef  = trim((string)($hl['video_ref'] ?? ''));

                $out .= '<a class="mnc-vid-box-row mnc-vid-box-hlt" href="index.php?route=videos&amp;id=' . $hlId . '" title="' . $e($hlTit) . '">'
                    . '<span class="mnc-vid-dot" aria-hidden="true"></span>'
                    . '<span class="mnc-vid-box-txt">' . $e($cutStr($hlTit, $cut)) . ' (' . (int)$hl['views'] . ')</span></a>';

                // Echter direkter Mini-Player (YouTube-NoCookie / HTML5-Video / Fallback-Poster)
                $playerInner = '';
                if ($hlProv === 'youtube' && preg_match('/^[a-zA-Z0-9_-]{11}$/', $hlRef) === 1) {
                    $playerInner = '<iframe src="https://www.youtube-nocookie.com/embed/' . $e($hlRef) . '?rel=0" title="' . $e($hlTit) . '" loading="lazy" allowfullscreen style="width:100%;height:100%;border:0;display:block;"></iframe>';
                } elseif (in_array($hlProv, ['mp4', 'm4v', 'webm', 'local'], true) && $hlRef !== '') {
                    $srcUrl = VideoService::resolveLocalMediaUrl($hl, $cfg);
                    $localFs = $srcUrl !== '' && !str_starts_with($srcUrl, 'http://') && !str_starts_with($srcUrl, 'https://')
                        ? (MNC_ROOT . '/' . ltrim($srcUrl, '/'))
                        : '';
                    if ($srcUrl !== '' && ($localFs === '' || is_file($localFs))) {
                        $ext = strtolower((string)pathinfo($hlRef, PATHINFO_EXTENSION));
                        $mime = $ext === 'webm' ? 'video/webm' : 'video/mp4';
                        $posterAttr = $hlTh !== '' ? ' poster="' . $e($hlTh) . '"' : '';
                        $playerInner = '<video controls preload="metadata"' . $posterAttr . ' style="width:100%;height:100%;object-fit:cover;display:block;background:#000;">'
                            . '<source src="' . $e($srcUrl) . '" type="' . $mime . '"></video>';
                    }
                }

                if ($playerInner !== '') {
                    $out .= '<div class="mnc-vid-box-hlframe" style="height:' . $hlH . 'px;max-width:' . $hlW . 'px;">' . $playerInner . '</div>';
                } else {
                    $out .= '<a class="mnc-vid-box-hlprev" style="height:' . $hlH . 'px;max-width:' . $hlW . 'px;" href="index.php?route=videos&amp;id=' . $hlId . '" title="' . $e($hlTit) . '">'
                        . ($hlTh !== '' ? '<img src="' . $e($hlTh) . '" alt="' . $e($hlTit) . '">' : '<span class="mnc-vid-box-noth">' . $e(strtoupper($hlProv)) . '</span>')
                        . '<span class="mnc-vid-box-play">&#9654;</span></a>';
                }
            }
        }

        // Video-Liste (1:1 abgerundete weiße Zeilen mit grünem Punkt)
        $limV = max(1, min(20, (int)($cfg['navbox_entries'] ?? 5)));
        $excl = $hlId > 0 ? ' AND id != ' . $hlId : '';
        $vRows = $db->fetchAll("SELECT id, title, views, created_at FROM {$tVids} WHERE is_active = 1{$whereCat}{$excl} ORDER BY {$orderSql} LIMIT {$limV}", $catParams);
        if ($vRows !== []) {
            $out .= '<div class="mnc-vid-box-sub">Videos</div><div class="mnc-vid-box-list">';
            foreach ($vRows as $vr) {
                $t = (string)$vr['title'];
                $isNew = ((time() - (int)$vr['created_at']) <= 604800) ? '<span class="mnc-vid-new">NEU</span> ' : '';
                $out .= '<a class="mnc-vid-box-row" href="index.php?route=videos&amp;id=' . (int)$vr['id'] . '" title="' . $e($t) . '">'
                    . '<span class="mnc-vid-dot" aria-hidden="true"></span>'
                    . '<span class="mnc-vid-box-txt">' . $isNew . $e($cutStr($t, $cut)) . ' (' . (int)$vr['views'] . ')</span></a>';
            }
            $out .= '</div>';
        }

        // Neueste / zufällige Kommentare (1:1 abgerundete Zeilen mit Punkt + kleinem Chat-Icon)
        if (!empty($cfg['navbox_coms'])) {
            $limC = max(1, min(20, (int)($cfg['navbox_com_entries'] ?? 5)));
            $cRows = $db->fetchAll(
                "SELECT c.video_id, c.body FROM {$tComm} c INNER JOIN {$tVids} v ON v.id = c.video_id
                 WHERE v.is_active = 1" . ($visNames !== [] ? (' AND v.category IN (' . implode(',', array_fill(0, count($visNames), '?')) . ')') : '') . "
                 ORDER BY {$orderComSql} LIMIT {$limC}",
                $catParams
            );
            if ($cRows !== []) {
                $icoC = '<svg class="mnc-vid-cico" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 16 16" aria-hidden="true">'
                    . '<circle cx="5.2" cy="5.8" r="2.1" fill="#60a5fa" stroke="#1d4ed8" stroke-width="0.8"/>'
                    . '<path d="M1.8 13c.3-2.2 1.6-3.4 3.4-3.4s3.1 1.2 3.4 3.4z" fill="#3b82f6" stroke="#1d4ed8" stroke-width="0.8"/>'
                    . '<path d="M8.5 2.5h5a1 1 0 0 1 1 1v3.4a1 1 0 0 1-1 1h-2.4L9.3 9.5V7.9h-.8a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1z" fill="#e0f2fe" stroke="#0284c7" stroke-width="0.9"/></svg>';
                $out .= '<div class="mnc-vid-box-sub">Kommentare</div><div class="mnc-vid-box-list">';
                foreach ($cRows as $cr) {
                    $plain = trim(strip_tags(Bbcode::toHtml((string)$cr['body'], true, false, false)));
                    $plain = trim((string)preg_replace('/:[a-z0-9_+-]{2,20}:/i', '', $plain));
                    if ($plain === '') {
                        $plain = 'Kommentar';
                    }
                    $out .= '<a class="mnc-vid-box-row" href="index.php?route=videos&amp;id=' . (int)$cr['video_id'] . '#comments" title="' . $e($plain) . '">'
                        . '<span class="mnc-vid-dot" aria-hidden="true"></span>'
                        . $icoC . '<span class="mnc-vid-box-txt">' . $e($cutStr($plain, $cutCom)) . '</span></a>';
                }
                $out .= '</div>';
            }
        }

        $out .= '<div class="mnc-vid-box-foot">'
            . (VideoService::hasRole($app, (string)$cfg['rights_submit']) ? '<a href="index.php?route=videos&amp;mode=submit">Video einsenden</a>' : '')
            . '<a href="index.php?route=videos">Zur Übersicht</a>'
            . '</div></div>';

        return $out;
    }

    // =========================================================================
    // 2. FRONTEND-CONTROLLER (OVERVIEW / CATS / DETAIL / PLAYLISTS / SUBMIT / RSS)
    // =========================================================================

    private function handleFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        VideoService::ensureSchema($db);
        $cfg = VideoService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $curUid = $app->auth()->id();
        $isAdmin = $app->auth()->can('plugin.video_library') || $app->auth()->hasMinRole('mod');

        $tVids = $db->table(VideoService::TABLE_VIDEOS);
        $tComm = $db->table(VideoService::TABLE_COMMENTS);
        $tPl   = $db->table(VideoService::TABLE_PLAYLISTS);
        $tPlI  = $db->table(VideoService::TABLE_PL_ITEMS);

        $visCats = VideoService::visibleCategories($app);
        $visCatNames = array_keys($visCats);
        $catFilterSql = $visCatNames !== [] ? (' AND category IN (' . implode(',', array_fill(0, count($visCatNames), '?')) . ')') : '';

        $mode = strtolower(trim($request->getString('mode')));
        $vidId = max(0, $request->getInt('id', 0));
        if ($mode === '') {
            $mode = $vidId > 0 ? 'detail' : 'overview';
        }

        // RSS-2.0-Feed
        if ($mode === 'rss') {
            return $this->renderRss($app, $cfg, $visCatNames);
        }

        // Direkter MP4-/Audio-/HD-Download mit Zähler (beachtet rights_dl & rights_dlown)
        if ($vidId > 0 && $request->getInt('download', 0) === 1) {
            $v = $db->fetchOne("SELECT * FROM {$tVids} WHERE id = ? AND is_active = 1", [$vidId]);
            $isOwnMedia = $v !== null && in_array((string)$v['provider'], ['local', 'audio'], true);
            $reqRole = $isOwnMedia ? (string)($cfg['rights_dlown'] ?? $cfg['rights_dl'] ?? 'member') : (string)($cfg['rights_dl'] ?? 'member');
            if (!VideoService::hasRole($app, $reqRole)) {
                Session::flash('error', 'Sie besitzen keine Download-Berechtigung für Videos.');
                return Response::redirect('index.php?route=videos&id=' . $vidId);
            }
            if ($isOwnMedia) {
                $wantHd = $request->getInt('hd', 0) === 1 && !empty($cfg['hd_download']);
                $url = $wantHd ? VideoService::resolveHdMediaUrl($v, $cfg) : '';
                if ($url === '') {
                    $url = VideoService::resolveLocalMediaUrl($v, $cfg);
                }
                if ($url !== '') {
                    $relPath = rawurldecode(ltrim(str_replace('\\', '/', $url), '/'));
                    $baseDir = realpath(VideoService::rootDir() . 'uploads/videos');
                    $absPath = realpath(VideoService::rootDir() . $relPath);
                    if ($baseDir !== false && $absPath !== false && is_file($absPath) && str_starts_with($absPath, $baseDir)) {
                        $db->execute("UPDATE {$tVids} SET downloads = downloads + 1 WHERE id = ?", [$vidId]);
                        $dlName = preg_replace('/[^a-zA-Z0-9._\-]/', '_', basename($absPath)) ?: 'video.mp4';
                        $fSize = (int)@filesize($absPath);
                        if (PHP_SAPI === 'cli') {
                            return new Response('', 200, [
                                'Content-Type'        => 'application/octet-stream',
                                'Content-Disposition' => 'attachment; filename="' . $dlName . '"',
                                'Content-Length'      => (string)$fSize,
                            ]);
                        }
                        if (session_status() === PHP_SESSION_ACTIVE) {
                            session_write_close();
                        }
                        while (ob_get_level() > 0) {
                            @ob_end_clean();
                        }
                        header('Content-Type: application/octet-stream');
                        header('Content-Disposition: attachment; filename="' . $dlName . '"');
                        header('Content-Transfer-Encoding: binary');
                        header('X-Content-Type-Options: nosniff');
                        header('Cache-Control: private, max-age=0, must-revalidate');
                        if ($fSize > 0) {
                            header('Content-Length: ' . $fSize);
                        }
                        $fp = @fopen($absPath, 'rb');
                        if (is_resource($fp)) {
                            while (!feof($fp)) {
                                echo fread($fp, 1048576);
                                flush();
                            }
                            fclose($fp);
                        }
                        exit;
                    }
                    $db->execute("UPDATE {$tVids} SET downloads = downloads + 1 WHERE id = ?", [$vidId]);
                    return Response::redirect($url);
                }
            }
            return Response::redirect('index.php?route=videos&id=' . $vidId);
        }

        // =====================================================================
        // POST-AKTIONEN IM FRONTEND
        // =====================================================================
        if ($request->isPost()) {
            if (!Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
                Session::flash('error', 'Ungültiges Sicherheitstoken (CSRF).');
                return Response::redirect('index.php?route=videos');
            }
            $act = $request->postString('vid_action');

            // A) 3-fach 1–5-Sterne-Bewertung (Allgemein / Video / Audio)
            if ($act === 'vote') {
                $pid = max(0, $request->postInt('video_id', 0));
                $asp = strtolower(trim($request->postString('aspect', 'all')));
                $sc = max(1, min(5, $request->postInt('score', 5)));
                if (!VideoService::hasRole($app, (string)$cfg['rights_vote'])) {
                    Session::flash('error', 'Keine Bewertungsberechtigung.');
                } elseif ($pid > 0) {
                    $res = VideoService::voteVideo($db, $pid, $asp, $sc, $curUid, $request->clientIp());
                    Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
                }
                return Response::redirect('index.php?route=videos&id=' . $pid);
            }

            // B) Kommentar schreiben
            if ($act === 'comment') {
                $pid = max(0, $request->postInt('video_id', 0));
                $txt = trim($request->postString('body'));
                if (!VideoService::hasRole($app, (string)$cfg['rights_comment'])) {
                    Session::flash('error', 'Sie besitzen keine Berechtigung zum Kommentieren.');
                } elseif ($txt === '') {
                    Session::flash('error', 'Bitte einen Kommentartext eingeben.');
                } elseif ($pid > 0) {
                    $author = $curUid > 0
                        ? (string)($app->auth()->user()['username'] ?? 'Mitglied')
                        : (trim($request->postString('author_name')) ?: 'Gast');
                    $db->execute(
                        "INSERT INTO {$tComm} (video_id, user_id, author_name, body, edit_info, created_at) VALUES (?, ?, ?, ?, '', ?)",
                        [$pid, $curUid, substr($author, 0, 80), $txt, time()]
                    );
                    VideoService::syncCommentCount($db, $pid);
                    Session::flash('success', 'Ihr Kommentar wurde gespeichert.');
                }
                return Response::redirect('index.php?route=videos&id=' . $pid . '#comments');
            }

            // C) Kommentar löschen
            if ($act === 'delete_comment') {
                $cmId = max(0, $request->postInt('comment_id', 0));
                $cm = $db->fetchOne("SELECT id, video_id, user_id FROM {$tComm} WHERE id = ?", [$cmId]);
                if ($cm !== null && ($isAdmin || ($curUid > 0 && (int)$cm['user_id'] === $curUid))) {
                    $db->execute("DELETE FROM {$tComm} WHERE id = ?", [$cmId]);
                    VideoService::syncCommentCount($db, (int)$cm['video_id']);
                    Session::flash('success', 'Kommentar wurde gelöscht.');
                    return Response::redirect('index.php?route=videos&id=' . (int)$cm['video_id'] . '#comments');
                }
                return Response::redirect('index.php?route=videos');
            }

            // D) Video als defekt melden
            if ($act === 'report_broken') {
                $pid = max(0, $request->postInt('video_id', 0));
                $reason = trim($request->postString('broken_reason'));
                $custom = trim($request->postString('broken_custom'));
                $finalReason = ($reason === 'Sonstiges' && $custom !== '') ? $custom : ($reason !== '' ? $reason : $custom);
                if ($curUid <= 0 && !$app->captcha()->verify($request)) {
                    Session::flash('error', 'Sicherheitsabfrage (Captcha) war nicht korrekt.');
                } elseif ($pid <= 0 || $finalReason === '') {
                    Session::flash('error', 'Bitte geben Sie einen Grund für die Defekt-Meldung an.');
                } else {
                    $v = $db->fetchOne("SELECT title FROM {$tVids} WHERE id = ?", [$pid]);
                    $db->execute("UPDATE {$tVids} SET is_broken = 1, broken_text = ? WHERE id = ?", [substr($finalReason, 0, 500), $pid]);
                    $who = $curUid > 0 ? (string)($app->auth()->user()['username'] ?? 'Mitglied') : 'Gast';
                    $vTit = (string)($v['title'] ?? ('#' . $pid));
                    VideoService::notifyAdmins(
                        $app,
                        $cfg,
                        'Defektes Video gemeldet: ' . $vTit,
                        "Gemeldet von: {$who}\nVideo: #{$pid} ({$vTit})\nGrund: {$finalReason}\n\nACP: admin/index.php?route=video-library&tab=broken",
                        $curUid
                    );
                    Session::flash('success', 'Vielen Dank! Das Video wurde als defekt gemeldet und an das Team weitergeleitet.');
                }
                return Response::redirect('index.php?route=videos&id=' . $pid);
            }

            // E) Video einsenden (URL oder lokaler MP4-/WebM-/M4V-Upload; landet IMMER unter Einsendungen, nie automatisch freigeschaltet!)
            if ($act === 'submit_video' && VideoService::hasRole($app, (string)$cfg['rights_submit'])) {
                $isXhr = $request->isAjax();
                $failSub = static function (string $msg) use ($isXhr): Response {
                    if ($isXhr) {
                        return Response::json(['ok' => false, 'error' => $msg]);
                    }
                    Session::flash('error', $msg);
                    return Response::redirect('index.php?route=videos&mode=submit');
                };

                $title = mb_substr(trim($request->postString('title')), 0, 240);
                $cat = trim($request->postString('category'));
                $srcRaw = trim($request->postString('source_url'));
                $hintProv = trim($request->postString('provider_hint'));
                $desc = trim($request->postString('description'));
                $keywords = mb_substr(trim($request->postString('keywords')), 0, 240);
                $fsk = max(0, min(18, $request->postInt('fsk', 0)));
                $email = trim($request->postString('contact_email'));

                if ($curUid <= 0 && !$app->captcha()->verify($request)) {
                    return $failSub('Sicherheitsabfrage (Captcha) war nicht korrekt.');
                }

                // Optional lokaler Video-Upload (inkl. sauberem Fehler-Handling bei Überschreitung von upload_max_filesize!)
                if (!empty($cfg['allow_upload']) && VideoService::hasRole($app, (string)$cfg['rights_upload'])
                    && isset($_FILES['video_file']) && is_array($_FILES['video_file'])
                    && (int)($_FILES['video_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
                ) {
                    $up = VideoService::handleLocalVideoUpload($_FILES['video_file'], $cfg);
                    if ($up['ok']) {
                        $srcRaw = $up['filename'];
                        $hintProv = 'local';
                    } else {
                        return $failSub($up['error']);
                    }
                }

                $parsed = VideoService::parseVideoSource($srcRaw, $hintProv);
                if ($title === '' || $parsed === null) {
                    return $failSub('Bitte Titel und gültige Video-URL (YouTube, Vimeo, Dailymotion, Twitch) oder MP4-/WebM-/M4V-Datei angeben.');
                }
                if ($cat === '' || ($visCatNames !== [] && !isset($visCats[$cat]))) {
                    $cat = $visCatNames[0] ?? 'Allgemein';
                }
                VideoService::ensureCategory($db, $cat);

                // Wie im Original: jede Einsendung landet immer gesperrt (is_active=0) im ACP-Tab „Einsendungen“ (is_submitted=1)
                $db->execute(
                    "INSERT INTO {$tVids} (title, category, provider, video_ref, thumb_file, description, keywords, author_id, views, downloads, comments_count, sorting, is_active, is_submitted, is_broken, broken_text, fsk, allow_embed, submit_email, submit_ip, created_at, publish_at)
                     VALUES (?, ?, ?, ?, '', ?, ?, ?, 0, 0, 0, 0, 0, 1, 0, '', ?, 1, ?, ?, ?, ?)",
                    [$title, $cat, $parsed['provider'], $parsed['ref'], $desc, $keywords, $curUid, $fsk, substr($email, 0, 180), substr($request->clientIp(), 0, 45), time(), time()]
                );

                $who = $curUid > 0 ? (string)($app->auth()->user()['username'] ?? 'Mitglied') : 'Gast';
                VideoService::notifyAdmins(
                    $app,
                    $cfg,
                    'Neues Video eingereicht: ' . $title,
                    "{$who} hat ein Video eingereicht:\nTitel: {$title}\nKategorie: {$cat}\nQuelle: {$parsed['provider']} ({$parsed['ref']})\nKontakt-E-Mail: " . ($email !== '' ? $email : 'Keine Angabe') . "\n\nACP: admin/index.php?route=video-library&tab=submitted",
                    $curUid
                );
                if ($email !== '') {
                    VideoService::sendSubmitReceiptMail($app, $email, $title, $cat);
                }
                $okMsg = 'Vielen Dank! Ihr Video wurde eingereicht, befindet sich nun unter Einsendungen und wird nach Prüfung freigeschaltet.'
                    . ($email !== '' ? ' Eine Bestätigung wurde an ' . $email . ' versendet.' : '');
                Session::flash('success', $okMsg);
                if ($isXhr) {
                    return Response::json(['ok' => true, 'redirect' => 'index.php?route=videos', 'message' => $okMsg]);
                }
                return Response::redirect('index.php?route=videos');
            }
        }

        // =====================================================================
        // HERO, TABS & ZÄHLER
        // =====================================================================
        $totalActive = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids} WHERE is_active = 1{$catFilterSql}", $visCatNames) ?? 0);
        $totalPl = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPl}") ?? 0);
        $libTitle = trim((string)($cfg['title'] ?: 'Videoecke'));

        $navTabs = [
            ['m' => 'overview',  'url' => 'index.php?route=videos',                    'lbl' => 'Alle Videos'],
            ['m' => 'cats',      'url' => 'index.php?route=videos&amp;mode=cats',      'lbl' => 'Kategorien (' . count($visCats) . ')'],
            ['m' => 'playlists', 'url' => 'index.php?route=videos&amp;mode=playlists', 'lbl' => 'Playlisten (' . $totalPl . ')'],
        ];
        if (VideoService::hasRole($app, (string)$cfg['rights_submit'])) {
            $navTabs[] = ['m' => 'submit', 'url' => 'index.php?route=videos&amp;mode=submit', 'lbl' => '+ Video einsenden'];
        }
        if (!empty($cfg['rss_enabled'])) {
            $navTabs[] = ['m' => 'rss', 'url' => 'index.php?route=videos&amp;mode=rss', 'lbl' => 'RSS-Feed'];
        }
        $tabHtml = '<div class="mnc-vid-tabs">';
        foreach ($navTabs as $nt) {
            $act = ($mode === $nt['m']) ? ' is-active' : '';
            $tabHtml .= '<a class="mnc-vid-tab' . $act . '" href="' . $nt['url'] . '">' . $e($nt['lbl']) . '</a>';
        }
        $tabHtml .= '</div>';

        $pageTitle = $libTitle;
        $crumb = '<a href="index.php?route=videos">' . $e($libTitle) . '</a>';
        $body = '';

        // =====================================================================
        // ANSICHT 1: DETAILANSICHT (&id=<id>)
        // =====================================================================
        if ($mode === 'detail') {
            $v = $db->fetchOne("SELECT * FROM {$tVids} WHERE id = ?", [$vidId]);
            if ($v === null || ((int)$v['is_active'] !== 1 && !$isAdmin) || ($visCatNames !== [] && !isset($visCats[(string)$v['category']]) && !$isAdmin)) {
                return $this->renderShell($app, $cfg, 'Video nicht gefunden', '<div class="mnc-alert mnc-alert-error">Das angeforderte Video wurde nicht gefunden oder ist geschützt.</div>', $tabHtml, $crumb, $totalActive, count($visCats), $totalPl, 404);
            }

            if (!$request->isPost()) {
                $db->execute("UPDATE {$tVids} SET views = views + 1 WHERE id = ?", [$vidId]);
                $v['views'] = (int)$v['views'] + 1;
            }

            $vTitle = (string)$v['title'];
            $vCat = (string)$v['category'];
            $pageTitle = $vTitle . ' – ' . $libTitle;
            $crumb .= ' &raquo; <a href="index.php?route=videos&amp;cat=' . rawurlencode($vCat) . '">' . $e($vCat) . '</a> &raquo; <strong>' . $e($vTitle) . '</strong>';

            $playerHtml = $this->renderPlayerHtml($v, $cfg, true);

            // Vorheriges / Nächstes Video in derselben Kategorie
            $prevV = $db->fetchOne("SELECT id, title FROM {$tVids} WHERE is_active = 1 AND category = ? AND id < ? ORDER BY id DESC LIMIT 1", [$vCat, $vidId]);
            $nextV = $db->fetchOne("SELECT id, title FROM {$tVids} WHERE is_active = 1 AND category = ? AND id > ? ORDER BY id ASC LIMIT 1", [$vCat, $vidId]);

            $catObj = $visCats[$vCat] ?? null;
            $catIcon = ($catObj !== null && !empty($catObj['teaser_image']))
                ? '<a href="index.php?route=videos&amp;cat=' . rawurlencode($vCat) . '"><img src="' . $e((string)$cfg['cats_path'] . rawurlencode((string)$catObj['teaser_image'])) . '" alt="" style="width:36px;height:36px;object-fit:contain;border-radius:4px;"></a>'
                : '';

            $uMap = VideoService::loadUserMap($app, [(int)$v['author_id']]);
            $uOnline = isset($uMap[(int)$v['author_id']])
                ? Icons::svg($uMap[(int)$v['author_id']]['online'] ? 'user-online' : 'user-offline', 13)
                : '';
            $authorH = $uOnline . ' ' . VideoService::userLinkHtml($uMap, (int)$v['author_id'], 'Gast');
            $csrf = VideoService::csrfInput();

            $body .= '<div class="mnc-vid-det-nav">'
                . ($prevV !== null ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=videos&amp;id=' . (int)$prevV['id'] . '">&laquo; Vorheriges</a>' : '<span></span>')
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=videos&amp;cat=' . rawurlencode($vCat) . '">Alle in ' . $e($vCat) . '</a>'
                . ($nextV !== null ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=videos&amp;id=' . (int)$nextV['id'] . '">Nächstes &raquo;</a>' : '<span></span>')
                . '</div>';

            $detW = max(240, min(1280, (int)($cfg['detail_width'] ?? 640)));
            $detH = max(180, min(760, (int)($cfg['detail_height'] ?? 385)));
            $skinCls = 'skin-' . preg_replace('/[^a-z0-9_\-]/i', '', (string)($cfg['player_skin'] ?? 'mynextgaming'));
            $body .= '<div id="mnc_vid_stage" class="mnc-vid-stage ' . $e($skinCls) . '" style="max-width:' . $detW . 'px;margin:0 auto;">' . $playerHtml . '</div>';

            // Aktionsleiste (Status, Kino-Zoom, Download, HD-Download, Defekt melden)
            $isOwnMedia = in_array((string)$v['provider'], ['local', 'audio'], true);
            $dlRole = $isOwnMedia ? (string)($cfg['rights_dlown'] ?? $cfg['rights_dl'] ?? 'member') : (string)($cfg['rights_dl'] ?? 'member');
            $canDl = $isOwnMedia && VideoService::hasRole($app, $dlRole);
            $hdUrl = ($canDl && !empty($cfg['hd_download'])) ? VideoService::resolveHdMediaUrl($v, $cfg) : '';
            $statusBadge = !empty($v['is_broken'])
                ? '<span class="mnc-vid-status is-bad">' . Icons::svg('x', 14) . ' Als defekt gemeldet</span>'
                : '<span class="mnc-vid-status is-ok">' . Icons::svg('check-circle', 14) . ' Verfügbar</span>';

            $zoomBtn = '';
            if (!empty($cfg['zoom_enable'])) {
                $zW = max(320, min(1920, (int)($cfg['zoom_width'] ?? 960)));
                $zH = max(200, min(1080, (int)($cfg['zoom_height'] ?? 540)));
                $zFade = max(0, min(3000, (int)($cfg['zoom_fadetime'] ?? 300)));
                $zoomBtn = '<button type="button" class="mnc-btn mnc-btn-sm" onclick="mncVidKinoToggle(' . $zW . ',' . $zH . ',' . $zFade . ',' . $detW . ',' . $detH . ');">' . Icons::svg('eye', 14) . ' Kino-Zoom</button>'
                    . '<div id="mnc_vid_kino_bg" class="mnc-vid-kino-bg" onclick="mncVidKinoClose(' . $detW . ',' . $detH . ');"></div>'
                    . '<button type="button" id="mnc_vid_kino_x" class="mnc-vid-kino-x" onclick="mncVidKinoClose(' . $detW . ',' . $detH . ');">&times; Kino-Zoom beenden</button>'
                    . '<script>'
                    . 'function mncVidKinoClose(dw,dh){var s=document.getElementById("mnc_vid_stage");var bg=document.getElementById("mnc_vid_kino_bg");var x=document.getElementById("mnc_vid_kino_x");if(!s)return;s.classList.remove("is-kino");s.style.maxWidth=dw+"px";s.style.width="";var v=s.querySelector("video");if(v)v.style.maxHeight=dh+"px";var ifr=s.querySelector("iframe");if(ifr&&ifr.parentNode){ifr.parentNode.style.height="0";ifr.parentNode.style.paddingBottom="56.25%";}if(bg)bg.classList.remove("is-open");if(x)x.classList.remove("is-open");}'
                    . 'function mncVidKinoToggle(zw,zh,fade,dw,dh){var s=document.getElementById("mnc_vid_stage");var bg=document.getElementById("mnc_vid_kino_bg");var x=document.getElementById("mnc_vid_kino_x");if(!s)return;if(s.classList.contains("is-kino")){mncVidKinoClose(dw,dh);return;}if(bg){bg.style.transition="opacity "+fade+"ms ease";bg.classList.add("is-open");}s.style.transition="all "+fade+"ms ease";s.classList.add("is-kino");s.style.maxWidth="min("+zw+"px, 94vw)";s.style.width="min("+zw+"px, 94vw)";var v=s.querySelector("video");if(v)v.style.maxHeight="min("+zh+"px, 84vh)";var ifr=s.querySelector("iframe");if(ifr&&ifr.parentNode){ifr.parentNode.style.paddingBottom="0";ifr.parentNode.style.height="min("+zh+"px, 84vh)";}if(x)x.classList.add("is-open");}'
                    . 'document.addEventListener("keydown",function(ev){if(ev.key==="Escape")mncVidKinoClose(' . $detW . ',' . $detH . ');});'
                    . '</script>';
            }

            $body .= '<div class="mnc-vid-actions">'
                . $statusBadge
                . $zoomBtn
                . ($canDl ? '<a class="mnc-btn mnc-btn-sm mnc-btn-primary" href="index.php?route=videos&amp;id=' . $vidId . '&amp;download=1" download>' . Icons::svg('download', 14) . ' Video herunterladen (' . (int)$v['downloads'] . ')</a>' : '')
                . ($hdUrl !== '' ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=videos&amp;id=' . $vidId . '&amp;download=1&amp;hd=1" download>' . Icons::svg('download', 14) . ' HD-Download</a>' : '')
                . (empty($v['is_broken']) ? '<button type="button" class="mnc-btn mnc-btn-sm" onclick="var b=document.getElementById(\'mnc_vid_rep\');if(b)b.style.display=b.style.display===\'none\'?\'block\':\'none\';">' . Icons::svg('alert-triangle', 14) . ' Video als defekt melden</button>' : '')
                . '</div>';

            // Klappbox: Defekt melden
            if (empty($v['is_broken'])) {
                $body .= '<div id="mnc_vid_rep" class="mnc-vid-fold" style="display:none;">'
                    . '<form method="post" action="index.php?route=videos&amp;id=' . $vidId . '">' . $csrf
                    . '<input type="hidden" name="vid_action" value="report_broken"><input type="hidden" name="video_id" value="' . $vidId . '">'
                    . '<div style="font-weight:700;margin-bottom:6px;">Defektes Video an das Team melden:</div>'
                    . '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:6px;">'
                    . '<select name="broken_reason"><option value="Video nicht mehr abrufbar">Video nicht mehr abrufbar</option><option value="Ton oder Bild fehlerhaft">Ton oder Bild fehlerhaft</option><option value="Falscher Inhalt / falscher Link">Falscher Inhalt / falscher Link</option><option value="Sonstiges">Sonstiges</option></select>'
                    . '<input type="text" name="broken_custom" placeholder="Zusätzlicher Hinweis (optional)" style="flex:1;min-width:200px;">'
                    . '</div>'
                    . ($curUid <= 0 ? ('<div style="margin-bottom:6px;">' . $app->captcha()->renderWidget() . '</div>') : '')
                    . '<button type="submit" class="mnc-btn mnc-btn-sm mnc-btn-primary">Defekt melden</button></form></div>';
            }

            // 3-fach 1–5-Sterne-Bewertung (Allgemein / Video-Qualität / Audio-Qualität)
            $canVote = VideoService::hasRole($app, (string)$cfg['rights_vote']);
            $voteSpecs = [
                'all'   => ['Allgemein',      (int)$v['vote_all_sum'], (int)$v['vote_all_cnt']],
                'video' => ['Video-Qualität', (int)$v['vote_vid_sum'], (int)$v['vote_vid_cnt']],
                'audio' => ['Audio-Qualität', (int)$v['vote_aud_sum'], (int)$v['vote_aud_cnt']],
            ];
            $voteHtml = '<div class="mnc-vid-votes">';
            foreach ($voteSpecs as $asp => [$lbl, $sum, $cnt]) {
                $vForm = '';
                if ($canVote) {
                    $opts = '';
                    for ($s = 5; $s >= 1; $s--) {
                        $opts .= '<option value="' . $s . '">' . $s . ' ★</option>';
                    }
                    $vForm = '<form method="post" action="index.php?route=videos&amp;id=' . $vidId . '" style="margin-top:5px;display:flex;justify-content:center;gap:4px;">'
                        . $csrf . '<input type="hidden" name="vid_action" value="vote"><input type="hidden" name="video_id" value="' . $vidId . '"><input type="hidden" name="aspect" value="' . $asp . '">'
                        . '<select name="score" style="font-size:0.76rem;">' . $opts . '</select>'
                        . '<button type="submit" class="mnc-btn mnc-btn-sm">Werten</button></form>';
                }
                $voteHtml .= '<div class="mnc-vid-vote-box"><div style="font-weight:700;margin-bottom:2px;">' . $lbl . '</div>'
                    . '<div>' . VideoService::renderStars5($sum, $cnt) . '</div>' . $vForm . '</div>';
            }
            $voteHtml .= '</div>';

            // Info-Panel + BBCode
            $bbTag = (string)$v['provider'] === 'local'
                ? ('[StreamMP4]' . (string)$v['video_ref'] . '[/StreamMP4]')
                : ('[' . ucfirst((string)$v['provider']) . ']' . (string)$v['video_ref'] . '[/' . ucfirst((string)$v['provider']) . ']');
            $descHtml = trim((string)$v['description']) !== ''
                ? Bbcode::toHtml((string)$v['description'], true, true, true)
                : '<span class="mnc-muted">Keine Beschreibung vorhanden.</span>';

            $body .= '<div class="mnc-vid-panel" style="margin-top:12px;">'
                . '<div class="mnc-vid-panel-head"><span style="display:inline-flex;align-items:center;gap:8px;">' . $catIcon . '<span>' . $e($vTitle) . '</span></span>'
                . '<span class="mnc-vid-pill">' . $e($vCat) . '</span></div>'
                . '<div style="padding:10px 12px;">' . $voteHtml . '</div>'
                . '<table class="mnc-vid-info-tbl"><tbody>'
                . '<tr><th>Beschreibung</th><td>' . $descHtml . '</td></tr>'
                . '<tr><th>Eingetragen von</th><td>' . $authorH . ' &middot; ' . date('d.m.Y, H:i', (int)$v['created_at']) . ' Uhr &middot; ' . Icons::svg('eye', 14) . ' ' . (int)$v['views'] . ' Aufrufe'
                . ((int)$v['fsk'] > 0 ? (' &middot; <strong>FSK ' . (int)$v['fsk'] . '</strong>') : '') . '</td></tr>'
                . '<tr><th>Quelle</th><td><strong>' . $e(strtoupper((string)$v['provider'])) . '</strong>'
                . (!empty($v['keywords']) ? (' &middot; Stichwörter: ' . $e((string)$v['keywords'])) : '') . '</td></tr>'
                . (!empty($cfg['allow_embed']) && !empty($v['allow_embed'])
                    ? '<tr><th>Forum-BBCode</th><td><div style="display:flex;gap:6px;"><input type="text" readonly value="' . $e($bbTag) . '" onclick="this.select();" style="flex:1;font-family:Consolas,monospace;font-size:0.8rem;">'
                        . '<button type="button" class="mnc-btn mnc-btn-sm" onclick="var el=this.previousElementSibling;el.select();if(navigator.clipboard){navigator.clipboard.writeText(el.value).catch(function(){});}">Kopieren</button></div></td></tr>'
                    : '')
                . '</tbody></table></div>';

            // Ähnliche Videos (beachtet similar_cols, similar_count, similar_cuttitle, similar_height)
            if (!empty($cfg['show_similar'])) {
                $simLim = max(1, min(20, (int)($cfg['similar_count'] ?? 4)));
                $simCols = max(1, min(6, (int)($cfg['similar_cols'] ?? 4)));
                $simCut = max(10, (int)($cfg['similar_cuttitle'] ?? 28));
                $simH = max(50, min(240, (int)($cfg['similar_height'] ?? 96)));
                $sims = $db->fetchAll("SELECT * FROM {$tVids} WHERE is_active = 1 AND category = ? AND id != ? ORDER BY views DESC LIMIT {$simLim}", [$vCat, $vidId]);
                if ($sims !== []) {
                    $simCards = '';
                    foreach ($sims as $sv) {
                        $st = VideoService::resolveThumbUrl($sv, $cfg);
                        $sTit = (string)$sv['title'];
                        $sShort = mb_strlen($sTit) > $simCut ? (mb_substr($sTit, 0, $simCut) . '…') : $sTit;
                        $simCards .= '<a class="mnc-vid-sim-card" href="index.php?route=videos&amp;id=' . (int)$sv['id'] . '" title="' . $e($sTit) . '">'
                            . '<div class="mnc-vid-sim-th" style="height:' . $simH . 'px;">' . ($st !== '' ? '<img src="' . $e($st) . '" alt="">' : '<span>' . $e(strtoupper((string)$sv['provider'])) . '</span>') . '</div>'
                            . '<div class="mnc-vid-sim-tit">' . $e($sShort) . '</div></a>';
                    }
                    $body .= '<div class="mnc-vid-panel" style="margin-top:12px;"><div class="mnc-vid-panel-head"><span>Ähnliche Videos aus „' . $e($vCat) . '“</span></div>'
                        . '<div class="mnc-vid-sim-grid" style="grid-template-columns:repeat(' . $simCols . ',minmax(0,1fr));">' . $simCards . '</div></div>';
                }
            }

            // Kommentare
            $comments = $db->fetchAll("SELECT * FROM {$tComm} WHERE video_id = ? ORDER BY created_at ASC, id ASC", [$vidId]);
            $cUMap = VideoService::loadUserMap($app, array_values(array_filter(array_map(static fn(array $r): int => (int)$r['user_id'], $comments))));
            $commHtml = '<div id="comments" class="mnc-vid-panel" style="margin-top:12px;"><div class="mnc-vid-panel-head"><span>Kommentare</span><span class="mnc-vid-pill">' . count($comments) . '</span></div>';
            if ($comments === []) {
                $commHtml .= '<div style="padding:12px;" class="mnc-muted">Noch keine Kommentare vorhanden.</div>';
            } else {
                foreach ($comments as $cm) {
                    $cmId = (int)$cm['id'];
                    $cuid = (int)$cm['user_id'];
                    $delB = ($isAdmin || ($curUid > 0 && $cuid === $curUid))
                        ? '<form method="post" action="index.php?route=videos&amp;id=' . $vidId . '" style="display:inline;margin:0;">' . $csrf
                            . '<input type="hidden" name="vid_action" value="delete_comment"><input type="hidden" name="comment_id" value="' . $cmId . '">'
                            . '<button type="submit" class="mnc-vid-ico-btn" onclick="return confirm(\'Kommentar löschen?\');" title="Löschen">' . Icons::svg('delete-circle', 15) . '</button></form>'
                        : '';
                    $commHtml .= '<div class="mnc-vid-comm"><div class="mnc-vid-comm-h"><span>' . VideoService::userLinkHtml($cUMap, $cuid, (string)$cm['author_name']) . ' &middot; <span class="mnc-muted">' . date('d.m.Y, H:i', (int)$cm['created_at']) . ' Uhr</span></span>' . $delB . '</div>'
                        . '<div>' . Bbcode::toHtml((string)$cm['body'], true, true, true) . '</div></div>';
                }
            }
            $commHtml .= '</div>';

            if (VideoService::hasRole($app, (string)$cfg['rights_comment'])) {
                $gField = $curUid <= 0 ? '<div style="margin-bottom:8px;"><label style="display:block;font-weight:600;margin-bottom:3px;">Ihr Name</label><input type="text" name="author_name" placeholder="Gast" maxlength="60" style="max-width:260px;width:100%;"></div>' : '';
                $commHtml .= '<form method="post" action="index.php?route=videos&amp;id=' . $vidId . '" class="mnc-vid-panel" style="margin-top:12px;">'
                    . $csrf . '<input type="hidden" name="vid_action" value="comment"><input type="hidden" name="video_id" value="' . $vidId . '">'
                    . '<div class="mnc-vid-panel-head"><span>Kommentar schreiben</span></div>'
                    . '<div style="padding:12px;">' . $gField
                    . '<textarea name="body" rows="3" required placeholder="Ihr Kommentar zum Video..." style="width:100%;"></textarea>'
                    . '<div style="margin-top:8px;text-align:right;"><button type="submit" class="mnc-btn mnc-btn-primary">Kommentar speichern</button></div></div></form>';
            }
            $body .= $commHtml;
        }

        // =====================================================================
        // ANSICHT 2: KATEGORIEN-ÜBERSICHT (mode=cats)
        // =====================================================================
        elseif ($mode === 'cats') {
            $pageTitle = 'Kategorien – ' . $libTitle;
            $crumb .= ' &raquo; <strong>Kategorien</strong>';
            $cntMap = [];
            foreach ($db->fetchAll("SELECT category, COUNT(*) AS cnt FROM {$tVids} WHERE is_active = 1 GROUP BY category") as $cr) {
                $cntMap[(string)$cr['category']] = (int)$cr['cnt'];
            }
            $catCut = max(10, (int)($cfg['cat_cuttitle'] ?? 35));
            $catPicW = max(24, min(200, (int)($cfg['cat_picwidth'] ?? 64)));
            $catPicH = max(24, min(200, (int)($cfg['cat_picheight'] ?? 64)));
            $cards = '';
            foreach ($visCats as $cName => $c) {
                $cnt = (int)($cntMap[$cName] ?? 0);
                $cShort = mb_strlen($cName) > $catCut ? (mb_substr($cName, 0, $catCut) . '…') : $cName;
                $tImg = !empty($c['teaser_image'])
                    ? '<img src="' . $e((string)$cfg['cats_path'] . rawurlencode((string)$c['teaser_image'])) . '" alt="' . $e($cName) . '" style="max-width:' . $catPicW . 'px;max-height:' . $catPicH . 'px;">'
                    : Icons::svg('file-text', 32);
                $cards .= '<a class="mnc-vid-cat-card" href="index.php?route=videos&amp;cat=' . rawurlencode($cName) . '" title="' . $e($cName) . '">'
                    . '<div class="mnc-vid-cat-ico" style="width:' . ($catPicW + 8) . 'px;height:' . ($catPicH + 8) . 'px;">' . $tImg . '</div>'
                    . '<div><div style="font-weight:700;font-size:0.98rem;">' . $e($cShort) . '</div>'
                    . '<div class="mnc-muted" style="font-size:0.8rem;">' . $cnt . ' ' . ($cnt === 1 ? 'Video' : 'Videos') . '</div></div></a>';
            }
            $body = $cards !== '' ? ('<div class="mnc-vid-cat-grid">' . $cards . '</div>') : '<div class="mnc-vid-empty">Keine sichtbaren Kategorien vorhanden.</div>';
        }

        // =====================================================================
        // ANSICHT 3: PLAYLISTEN (mode=playlists)
        // =====================================================================
        elseif ($mode === 'playlists') {
            $pageTitle = 'Playlisten – ' . $libTitle;
            $crumb .= ' &raquo; <strong>Playlisten</strong>';
            $pls = $db->fetchAll("SELECT p.*, (SELECT COUNT(*) FROM {$tPlI} i WHERE i.playlist_id = p.id) AS cnt FROM {$tPl} p ORDER BY p.name ASC");
            $selPl = max(0, $request->getInt('pl', (int)($pls[0]['id'] ?? 0)));
            $trackIdx = max(0, $request->getInt('track', 0));

            if ($pls === []) {
                $body = '<div class="mnc-vid-empty">Noch keine Video-Playlisten angelegt.</div>';
            } else {
                $opts = '';
                foreach ($pls as $p) {
                    $opts .= '<option value="' . (int)$p['id'] . '"' . ((int)$p['id'] === $selPl ? ' selected' : '') . '>'
                        . $e((string)$p['name']) . ' (' . (int)$p['cnt'] . ' Videos)</option>';
                }
                $body .= '<form method="get" action="index.php" style="display:flex;gap:8px;align-items:center;margin-bottom:12px;">'
                    . '<input type="hidden" name="route" value="videos"><input type="hidden" name="mode" value="playlists">'
                    . '<label style="font-weight:700;">Playlist wählen:</label><select name="pl" onchange="this.form.submit();">' . $opts . '</select></form>';

                $items = $db->fetchAll(
                    "SELECT v.* FROM {$tPlI} i INNER JOIN {$tVids} v ON v.id = i.video_id
                     WHERE i.playlist_id = ? AND v.is_active = 1{$catFilterSql}
                     ORDER BY i.sorting ASC, i.id ASC",
                    array_merge([$selPl], $visCatNames)
                );
                if ($items === []) {
                    $body .= '<div class="mnc-vid-empty">Diese Playlist enthält derzeit keine sichtbaren Videos.</div>';
                } else {
                    if ($trackIdx >= count($items)) {
                        $trackIdx = 0;
                    }
                    $curV = $items[$trackIdx];
                    $nextTrack = ($trackIdx + 1 < count($items)) ? ($trackIdx + 1) : 0;
                    $plPlayer = $this->renderPlayerHtml($curV, $cfg, true, '', 'index.php?route=videos&mode=playlists&pl=' . $selPl . '&track=' . $nextTrack);

                    $listHtml = '';
                    foreach ($items as $idx => $iv) {
                        $act = ($idx === $trackIdx) ? ' is-active' : '';
                        $ivTh = VideoService::resolveThumbUrl($iv, $cfg);
                        $thImg = $ivTh !== ''
                            ? '<img src="' . $e($ivTh) . '" alt="" style="width:46px;height:30px;object-fit:cover;border-radius:3px;border:1px solid rgba(0,0,0,0.2);flex-shrink:0;">'
                            : '<span style="width:46px;height:30px;display:inline-flex;align-items:center;justify-content:center;background:#111614;color:#cbd5e1;font-size:0.62rem;font-weight:700;border-radius:3px;flex-shrink:0;">' . $e(strtoupper((string)$iv['provider'])) . '</span>';
                        $listHtml .= '<a class="mnc-vid-pl-item' . $act . '" href="index.php?route=videos&amp;mode=playlists&amp;pl=' . $selPl . '&amp;track=' . $idx . '">'
                            . '<span style="display:inline-flex;align-items:center;gap:8px;min-width:0;">' . $thImg . '<span><strong>' . ($idx + 1) . '.</strong> ' . $e((string)$iv['title']) . '</span></span>'
                            . '<span class="mnc-muted" style="font-size:0.75rem;flex-shrink:0;">' . $e(strtoupper((string)$iv['provider'])) . '</span></a>';
                    }
                    $body .= '<div class="mnc-vid-pl-layout">'
                        . '<div class="mnc-vid-stage">' . $plPlayer
                        . '<div style="padding:8px 10px;color:#fff;display:flex;justify-content:space-between;align-items:center;font-size:0.84rem;"><strong>' . $e((string)$curV['title']) . '</strong>'
                        . '<a style="color:#86efac;" href="index.php?route=videos&amp;id=' . (int)$curV['id'] . '">Zur Detailseite &raquo;</a></div></div>'
                        . '<div class="mnc-vid-panel"><div class="mnc-vid-panel-head"><span>Trackliste (' . count($items) . ')</span></div>'
                        . '<div class="mnc-vid-pl-list">' . $listHtml . '</div></div></div>';
                }
            }
        }

        // =====================================================================
        // ANSICHT 4: VIDEO EINSENDEN (mode=submit)
        // =====================================================================
        elseif ($mode === 'submit') {
            $pageTitle = 'Video einsenden – ' . $libTitle;
            $crumb .= ' &raquo; <strong>Video einsenden</strong>';
            if (!VideoService::hasRole($app, (string)$cfg['rights_submit'])) {
                $body = '<div class="mnc-alert mnc-alert-error">Sie besitzen keine Berechtigung zum Einsenden von Videos.</div>';
            } else {
                $catOpts = '';
                foreach ($visCats as $cName => $c) {
                    if (!empty($c['allow_submit'])) {
                        $catOpts .= '<option value="' . $e($cName) . '">' . $e($cName) . '</option>';
                    }
                }
                if ($catOpts === '') {
                    $catOpts = '<option value="Allgemein">Allgemein</option>';
                }
                $canUp = !empty($cfg['allow_upload']) && VideoService::hasRole($app, (string)$cfg['rights_upload']);
                $defMail = (string)($app->auth()->user()['email'] ?? '');
                $maxUpBytes = VideoService::maxUploadBytes();
                $maxUpLabel = VideoService::formatBytes($maxUpBytes);

                $body = '<form id="mncVidSubmitForm" method="post" action="index.php?route=videos&amp;mode=submit" enctype="multipart/form-data" class="mnc-vid-panel">'
                    . VideoService::csrfInput() . '<input type="hidden" name="vid_action" value="submit_video">'
                    . '<div class="mnc-vid-panel-head"><span>' . Icons::svg('upload', 15) . ' Neues Video einsenden</span><span class="mnc-vid-pill is-soft">YouTube · Vimeo · Dailymotion · Twitch' . ($canUp ? ' · MP4/WebM' : '') . '</span></div>'
                    . '<div style="padding:14px 16px;display:flex;flex-direction:column;gap:11px;">'
                    . '<div style="padding:9px 12px;border-radius:6px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);font-size:0.82rem;line-height:1.45;">Ihre Einsendung wird vor der Veröffentlichung von unserem Team geprüft. Über unsere Entscheidung werden Sie von uns per E-Mail informiert.</div>'
                    . '<div id="mncVidSubErr" class="mnc-alert mnc-alert-error" style="display:none;margin:0;"></div>'
                    . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">'
                    . '<div><label class="mnc-vid-lbl">Titel *</label><input type="text" name="title" class="mnc-vid-inp" required maxlength="240"></div>'
                    . '<div><label class="mnc-vid-lbl">Kategorie *</label><select name="category" class="mnc-vid-inp">' . $catOpts . '</select></div>'
                    . '</div>'
                    . '<div><label class="mnc-vid-lbl">Video-URL oder ID (YouTube, Vimeo, Dailymotion, Twitch)</label><input type="text" name="source_url" class="mnc-vid-inp" placeholder="https://www.youtube.com/watch?v=..."></div>'
                    . ($canUp
                        ? '<div><label class="mnc-vid-lbl">Oder lokale MP4-/WebM-Datei hochladen (Drag &amp; Drop oder Klick)</label>'
                            . '<div id="mncVidDropZone" class="mnc-vid-drop" style="cursor:pointer;transition:border-color 140ms,background 140ms;">'
                            . '<input id="mncVidFileInp" type="file" name="video_file" accept="video/mp4,video/webm,.mp4,.webm,.m4v" style="max-width:100%;">'
                            . '<div id="mncVidFileInfo" class="mnc-muted" style="font-size:0.79rem;margin-top:6px;">Datei einfach hierher ziehen oder auswählen (MP4 / WebM / M4V) &middot; <strong>Max. Dateigröße: ' . $e($maxUpLabel) . '</strong></div>'
                            . '</div></div>'
                        : '')
                    . '<div style="display:grid;grid-template-columns:1fr 1fr 110px;gap:10px;">'
                    . '<div><label class="mnc-vid-lbl">Stichwörter / Tags</label><input type="text" name="keywords" class="mnc-vid-inp" maxlength="240"></div>'
                    . '<div><label class="mnc-vid-lbl">Kontakt-E-Mail (optional)</label><input type="email" name="contact_email" value="' . $e($defMail) . '" class="mnc-vid-inp"></div>'
                    . '<div><label class="mnc-vid-lbl">FSK</label><select name="fsk" class="mnc-vid-inp"><option value="0">Ab 0</option><option value="12">Ab 12</option><option value="16">Ab 16</option><option value="18">Ab 18</option></select></div>'
                    . '</div>'
                    . '<div><label class="mnc-vid-lbl">Beschreibung (BBCode unterstützt)</label><textarea name="description" rows="4" class="mnc-vid-inp"></textarea></div>'
                    . ($curUid <= 0 ? ('<div>' . $app->captcha()->renderWidget() . '</div>') : '')
                    . '<div id="mncVidProgWrap" style="display:none;padding:10px 12px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface-alt);">'
                    . '<div style="display:flex;justify-content:space-between;align-items:center;font-size:0.82rem;font-weight:700;margin-bottom:6px;"><span id="mncVidProgLbl">Video wird hochgeladen&hellip;</span><span id="mncVidProgPct">0 %</span></div>'
                    . '<div style="height:14px;background:rgba(0,0,0,0.16);border-radius:999px;overflow:hidden;border:1px solid var(--mnc-border);"><div id="mncVidProgBar" style="height:100%;width:0%;background:linear-gradient(90deg,var(--mnc-primary,#1f6e38),var(--mnc-accent,#4ad660));transition:width 120ms linear;"></div></div>'
                    . '<div id="mncVidProgBytes" class="mnc-muted" style="font-size:0.75rem;margin-top:5px;">Bitte dieses Fenster während des Uploads nicht schließen.</div>'
                    . '</div>'
                    . '<div style="text-align:right;"><button id="mncVidSubBtn" type="submit" class="mnc-btn mnc-btn-primary">' . Icons::svg('upload', 14) . ' Video einsenden</button></div>'
                    . '</div></form>'
                    . '<script>(function(){'
                    . 'var frm=document.getElementById("mncVidSubmitForm"),dz=document.getElementById("mncVidDropZone"),fi=document.getElementById("mncVidFileInp"),info=document.getElementById("mncVidFileInfo"),errBox=document.getElementById("mncVidSubErr"),pw=document.getElementById("mncVidProgWrap"),pb=document.getElementById("mncVidProgBar"),pp=document.getElementById("mncVidProgPct"),pl=document.getElementById("mncVidProgLbl"),pby=document.getElementById("mncVidProgBytes"),btn=document.getElementById("mncVidSubBtn"),maxB=' . $maxUpBytes . ',maxLbl="' . $e($maxUpLabel) . '";'
                    . 'function fmt(b){if(b>=1048576)return (b/1048576).toFixed(1).replace(".",",")+" MB";if(b>=1024)return Math.round(b/1024)+" KB";return b+" B";}'
                    . 'function showErr(m){if(errBox){errBox.textContent=m;errBox.style.display="block";}}'
                    . 'function clearErr(){if(errBox){errBox.style.display="none";errBox.textContent="";}}'
                    . 'function updateInfo(f){if(!info)return;if(!f){info.innerHTML="Datei einfach hierher ziehen oder auswählen (MP4 / WebM / M4V) &middot; <strong>Max. Dateigröße: "+maxLbl+"</strong>";return;}var ok=f.size<=maxB;info.innerHTML="Ausgewählt: <strong>"+f.name.replace(/</g,"&lt;")+"</strong> ("+fmt(f.size)+")"+(ok?" &ndash; <span style=\"color:#16a34a;font-weight:700;\">Bereit zum Hochladen</span>":" &ndash; <span style=\"color:#dc2626;font-weight:700;\">Zu groß (max. "+maxLbl+")!</span>");}'
                    . 'window.addEventListener("dragover",function(ev){ev.preventDefault();},false);'
                    . 'window.addEventListener("drop",function(ev){ev.preventDefault();},false);'
                    . 'if(dz&&fi){'
                    . 'dz.addEventListener("dragenter",function(ev){ev.preventDefault();ev.stopPropagation();dz.style.borderColor="var(--mnc-primary,#1f6e38)";dz.style.background="rgba(31,110,56,0.09)";});'
                    . 'dz.addEventListener("dragover",function(ev){ev.preventDefault();ev.stopPropagation();if(ev.dataTransfer)ev.dataTransfer.dropEffect="copy";dz.style.borderColor="var(--mnc-primary,#1f6e38)";dz.style.background="rgba(31,110,56,0.09)";});'
                    . 'dz.addEventListener("dragleave",function(ev){ev.preventDefault();ev.stopPropagation();dz.style.borderColor="";dz.style.background="";});'
                    . 'dz.addEventListener("drop",function(ev){ev.preventDefault();ev.stopPropagation();dz.style.borderColor="";dz.style.background="";var files=ev.dataTransfer?ev.dataTransfer.files:null;if(files&&files.length>0){try{var dt=new DataTransfer();dt.items.add(files[0]);fi.files=dt.files;}catch(e){}clearErr();updateInfo(files[0]);}});'
                    . 'dz.addEventListener("click",function(ev){if(ev.target!==fi){fi.click();}});'
                    . 'fi.addEventListener("change",function(){clearErr();updateInfo(fi.files&&fi.files[0]?fi.files[0]:null);});'
                    . '}'
                    . 'if(frm){frm.addEventListener("submit",function(ev){'
                    . 'clearErr();var f=(fi&&fi.files&&fi.files[0])?fi.files[0]:null;'
                    . 'if(f&&f.size>maxB){ev.preventDefault();showErr("Die gewählte Video-Datei ist zu groß (maximal "+maxLbl+").");return false;}'
                    . 'if(!f){return true;}'
                    . 'ev.preventDefault();'
                    . 'if(pw)pw.style.display="block";if(btn){btn.disabled=true;btn.style.opacity="0.65";}'
                    . 'var xhr=new XMLHttpRequest();xhr.open("POST",frm.getAttribute("action")||window.location.href,true);'
                    . 'xhr.setRequestHeader("X-Requested-With","XMLHttpRequest");'
                    . 'xhr.upload.onprogress=function(e){if(e.lengthComputable){var pct=Math.min(100,Math.round((e.loaded/e.total)*100));if(pb)pb.style.width=pct+"%";if(pp)pp.textContent=pct+" %";if(pby)pby.textContent=fmt(e.loaded)+" / "+fmt(e.total)+" übertragen";if(pct>=100&&pl)pl.textContent="Upload abgeschlossen – speichere Video…";}};'
                    . 'xhr.onload=function(){var res=null;try{res=JSON.parse(xhr.responseText);}catch(e){}'
                    . 'if(res&&res.ok){if(pb)pb.style.width="100%";if(pp)pp.textContent="100 %";if(pl)pl.textContent="Fertig! Weiterleitung…";window.location.href=res.redirect||"index.php?route=videos";return;}'
                    . 'if(btn){btn.disabled=false;btn.style.opacity="1";}if(pw)pw.style.display="none";'
                    . 'showErr((res&&res.error)?res.error:("Upload fehlgeschlagen (HTTP "+xhr.status+")."));};'
                    . 'xhr.onerror=function(){if(btn){btn.disabled=false;btn.style.opacity="1";}if(pw)pw.style.display="none";showErr("Netzwerkfehler beim Hochladen des Videos.");};'
                    . 'xhr.send(new FormData(frm));return false;'
                    . '});}'
                    . '})();</script>';
            }
        }

        // =====================================================================
        // ANSICHT 5: VIDEO-ÜBERSICHT (overview + Suche + Filter + Sortierung)
        // =====================================================================
        else {
            $fCat = trim($request->getString('cat'));
            $fQ = trim($request->getString('q'));
            $fUid = max(0, $request->getInt('uid', 0));
            $fSort = strtolower(trim($request->getString('sort', 'default')));

            $where = ['is_active = 1'];
            $params = [];
            if ($visCatNames !== []) {
                $where[] = 'category IN (' . implode(',', array_fill(0, count($visCatNames), '?')) . ')';
                $params = array_merge($params, $visCatNames);
            }
            if ($fCat !== '') {
                $where[] = 'category = ?';
                $params[] = $fCat;
                $crumb .= ' &raquo; <strong>' . $e($fCat) . '</strong>';
                $pageTitle = $fCat . ' – ' . $libTitle;
            }
            if ($fQ !== '') {
                $where[] = '(title LIKE ? OR description LIKE ? OR keywords LIKE ?)';
                $lk = '%' . $fQ . '%';
                $params[] = $lk;
                $params[] = $lk;
                $params[] = $lk;
            }
            if ($fUid > 0) {
                $where[] = 'author_id = ?';
                $params[] = $fUid;
            }
            $wSql = implode(' AND ', $where);

            $orderSql = match ($fSort) {
                'views'     => 'views DESC, id DESC',
                'downloads' => 'downloads DESC, id DESC',
                'comments'  => 'comments_count DESC, id DESC',
                'name'      => 'title ASC, id DESC',
                'manual'    => 'sorting ASC, id DESC',
                default     => match ((int)($cfg['sort_overview'] ?? 0)) {
                    2 => 'sorting ASC, id DESC',
                    3 => 'views DESC, id DESC',
                    default => 'created_at DESC, id DESC',
                },
            };

            $perPage = max(2, min(48, (int)($cfg['max_per_page'] ?? 12)));
            $page = max(1, $request->getInt('page', 1));
            $total = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids} WHERE {$wSql}", $params) ?? 0);
            $tPages = max(1, (int)ceil($total / $perPage));
            if ($page > $tPages) {
                $page = $tPages;
            }
            $offset = ($page - 1) * $perPage;
            $videos = $db->fetchAll("SELECT * FROM {$tVids} WHERE {$wSql} ORDER BY {$orderSql} LIMIT {$perPage} OFFSET {$offset}", $params);

            $catOpts = '<option value="">Alle Kategorien</option>';
            foreach ($visCats as $cn => $c) {
                $catOpts .= '<option value="' . $e($cn) . '"' . ($cn === $fCat ? ' selected' : '') . '>' . $e($cn) . '</option>';
            }
            $uploaders = $db->fetchAll("SELECT DISTINCT author_id FROM {$tVids} WHERE is_active = 1 AND author_id > 0");
            $upMap = VideoService::loadUserMap($app, array_map(static fn(array $r): int => (int)$r['author_id'], $uploaders));
            $upOpts = '<option value="0">Alle Uploader</option>';
            foreach ($upMap as $uid => $u) {
                $upOpts .= '<option value="' . $uid . '"' . ($uid === $fUid ? ' selected' : '') . '>' . $e($u['username']) . '</option>';
            }

            $body .= '<form method="get" action="index.php" class="mnc-vid-filter">'
                . '<input type="hidden" name="route" value="videos">'
                . '<input type="text" name="q" value="' . $e($fQ) . '" placeholder="Video suchen..." style="flex:1;min-width:140px;">'
                . '<select name="cat">' . $catOpts . '</select>'
                . '<select name="uid">' . $upOpts . '</select>'
                . '<select name="sort">'
                . '<option value="default"' . ($fSort === 'default' ? ' selected' : '') . '>Neueste zuerst</option>'
                . '<option value="views"' . ($fSort === 'views' ? ' selected' : '') . '>Meistgesehen</option>'
                . '<option value="downloads"' . ($fSort === 'downloads' ? ' selected' : '') . '>Meistgeladen</option>'
                . '<option value="comments"' . ($fSort === 'comments' ? ' selected' : '') . '>Meistkommentiert</option>'
                . '<option value="name"' . ($fSort === 'name' ? ' selected' : '') . '>Name A–Z</option>'
                . '<option value="manual"' . ($fSort === 'manual' ? ' selected' : '') . '>Sortierung</option>'
                . '</select>'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">' . Icons::svg('search', 14) . ' Filtern</button>'
                . '</form>';

            if ($videos === []) {
                $body .= '<div class="mnc-vid-empty">In dieser Ansicht wurden keine Videos gefunden.</div>';
            } else {
                $cols = max(1, min(4, (int)($cfg['cols'] ?? 2)));
                $ovH = max(100, min(360, (int)($cfg['overview_height'] ?? 180)));
                $icoEye = Icons::svg('eye', 13);
                $icoMsg = Icons::svg('message-square', 13);
                $icoOk  = Icons::svg('check-circle', 13);
                $icoBad = Icons::svg('x', 13);
                $cutDesc = max(20, (int)($cfg['cut_desc'] ?? 110));
                $cutTit = max(10, (int)($cfg['cut_title'] ?? 42));

                $cards = '<div class="mnc-vid-grid" style="--mnc-vid-cols:' . $cols . ';">';
                foreach ($videos as $v) {
                    $id = (int)$v['id'];
                    $tit = (string)$v['title'];
                    $titShort = mb_strlen($tit) > $cutTit ? (mb_substr($tit, 0, $cutTit) . '…') : $tit;
                    $th = VideoService::resolveThumbUrl($v, $cfg);
                    $provLbl = match ((string)$v['provider']) {
                        'local' => 'HTML5 MP4',
                        'audio' => 'HTML5 AUDIO',
                        default => strtoupper((string)$v['provider']),
                    };
                    $plainDesc = trim(strip_tags(Bbcode::toHtml((string)$v['description'], true, false, false)));
                    if (mb_strlen($plainDesc) > $cutDesc) {
                        $plainDesc = mb_substr($plainDesc, 0, $cutDesc) . '…';
                    }

                    $thumbMedia = $th !== ''
                        ? '<img src="' . $e($th) . '" alt="' . $e($tit) . '">'
                        : ((string)$v['provider'] === 'local'
                            ? '<video muted playsinline preload="metadata" src="' . $e(VideoService::resolveLocalMediaUrl($v, $cfg) . '#t=0.5') . '" style="width:100%;height:100%;object-fit:cover;display:block;pointer-events:none;"></video>'
                            : '<div class="mnc-vid-noth">' . $e($provLbl) . '</div>');
                    $cards .= '<article class="mnc-vid-card">'
                        . '<a class="mnc-vid-thumb" style="height:' . $ovH . 'px;" href="index.php?route=videos&amp;id=' . $id . '" title="' . $e($tit) . '">'
                        . $thumbMedia
                        . '<span class="mnc-vid-badge-l">' . $e($provLbl) . '</span>'
                        . '<span class="mnc-vid-badge-r">' . $e((string)$v['category']) . '</span>'
                        . '<span class="mnc-vid-play-ico">&#9654;</span>'
                        . '</a>'
                        . '<div class="mnc-vid-card-body">'
                        . '<div class="mnc-vid-card-title"><a href="index.php?route=videos&amp;id=' . $id . '" title="' . $e($tit) . '">' . $e($titShort) . '</a></div>'
                        . (!empty($cfg['show_desc']) && $plainDesc !== '' ? '<div class="mnc-vid-card-desc">' . $e($plainDesc) . '</div>' : '')
                        . '<div class="mnc-vid-card-meta">'
                        . '<span>' . $icoEye . ' ' . (int)$v['views'] . ' &middot; ' . $icoMsg . ' ' . (int)$v['comments_count'] . '</span>'
                        . '<span>' . (!empty($v['is_broken']) ? $icoBad : $icoOk) . '</span>'
                        . '</div>'
                        . '<div>' . VideoService::renderStars5((int)$v['vote_all_sum'], (int)$v['vote_all_cnt']) . '</div>'
                        . '</div></article>';
                }
                $cards .= '</div>';
                $body .= $cards;

                if ($tPages > 1) {
                    $pl = [];
                    $bu = 'index.php?route=videos&amp;cat=' . rawurlencode($fCat) . '&amp;q=' . rawurlencode($fQ) . '&amp;uid=' . $fUid . '&amp;sort=' . rawurlencode($fSort);
                    for ($pg = 1; $pg <= $tPages; $pg++) {
                        $pl[] = ($pg === $page) ? ('<strong>[' . $pg . ']</strong>') : ('<a href="' . $bu . '&amp;page=' . $pg . '">' . $pg . '</a>');
                    }
                    $body .= '<div class="mnc-vid-pager">Seite: ' . implode(' ', $pl) . '</div>';
                }
            }
        }

        return $this->renderShell($app, $cfg, $pageTitle, $body, $tabHtml, $crumb, $totalActive, count($visCats), $totalPl);
    }

    /**
     * Rendert den HTML5-Player (lokale MP4/WebM) oder DSGVO-2-Klick-/Embed-Player.
     *
     * @param array<string, mixed> $v
     * @param array<string, mixed> $cfg
     */
    private function renderPlayerHtml(array $v, array $cfg, bool $consent, string $consentUrl = '', string $autoNextUrl = ''): string
    {
        $e = static fn(mixed $val): string => Security::escape($val);
        $provider = strtolower((string)($v['provider'] ?? 'youtube'));
        $ref = (string)($v['video_ref'] ?? '');
        $id = (int)($v['id'] ?? 0);

        if ($provider === 'audio') {
            $src = VideoService::resolveLocalMediaUrl($v, $cfg);
            $vol = max(0.01, min(1.0, ((int)($cfg['player_volume'] ?? 80)) / 100));
            $loopAttr = !empty($cfg['player_loop']) ? ' loop' : '';
            $endedAttr = $autoNextUrl !== '' ? (' onended="window.location.href=\'' . $e($autoNextUrl) . '\';"') : '';
            return '<div style="padding:26px 20px;background:#0f1512;text-align:center;">'
                . '<audio controls preload="metadata"' . $loopAttr . $endedAttr . ' onloadedmetadata="this.volume=' . $vol . ';" style="width:100%;max-width:520px;">'
                . '<source src="' . $e($src) . '" type="' . (str_ends_with(strtolower($src), '.m4a') ? 'audio/mp4' : 'audio/mpeg') . '">'
                . 'Ihr Browser unterstützt das HTML5-Audio-Element nicht.</audio></div>';
        }

        if ($provider === 'local') {
            $src = VideoService::resolveLocalMediaUrl($v, $cfg);
            if (!empty($cfg['hd_plugin']) && (string)($cfg['hd_state'] ?? 'true') === 'true') {
                $hdSrc = VideoService::resolveHdMediaUrl($v, $cfg);
                if ($hdSrc !== '') {
                    $src = $hdSrc;
                }
            }
            $poster = VideoService::resolveThumbUrl($v, $cfg);
            if ($poster === '' && !empty($cfg['standby_logo'])) {
                $poster = (string)$cfg['standby_logo'];
            }
            $detH = max(180, min(760, (int)($cfg['detail_height'] ?? 520)));
            $vol = max(0.01, min(1.0, ((int)($cfg['player_volume'] ?? 80)) / 100));
            $loopAttr = !empty($cfg['player_loop']) ? ' loop' : '';
            $ctrlAttr = ((string)($cfg['player_controlbar'] ?? 'bottom') === 'none') ? '' : ' controls';
            $fit = match ((string)($cfg['player_scale'] ?? 'uniform')) {
                'fill'     => 'cover',
                'exactfit' => 'fill',
                'none'     => 'none',
                default    => 'contain',
            };
            $endedAttr = $autoNextUrl !== '' ? (' onended="window.location.href=\'' . $e($autoNextUrl) . '\';"') : '';
            return '<video' . $ctrlAttr . $loopAttr . ' preload="metadata"' . ($poster !== '' ? (' poster="' . $e($poster) . '"') : '') . $endedAttr
                . ' onloadedmetadata="this.volume=' . $vol . ';"'
                . ' style="width:100%;max-height:' . $detH . 'px;object-fit:' . $fit . ';display:block;background:#000;">'
                . '<source src="' . $e($src) . '" type="' . (str_ends_with(strtolower($src), '.webm') ? 'video/webm' : 'video/mp4') . '">'
                . 'Ihr Browser unterstützt das HTML5-Video-Element nicht.</video>';
        }

        $src = match ($provider) {
            'youtube'     => 'https://www.youtube-nocookie.com/embed/' . rawurlencode($ref) . '?rel=0',
            'vimeo'       => 'https://player.vimeo.com/video/' . rawurlencode($ref),
            'dailymotion' => 'https://www.dailymotion.com/embed/video/' . rawurlencode($ref),
            'twitch'      => 'https://www.twitch.tv/videos/' . rawurlencode($ref),
            default       => '',
        };
        if ($provider === 'twitch') {
            return '<div class="mnc-vid-2click"><a class="mnc-btn mnc-btn-primary" href="' . $e($src) . '" target="_blank" rel="noopener noreferrer">Auf Twitch ansehen</a></div>';
        }
        if ($src === '') {
            return '';
        }
        return '<div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;background:#000;">'
            . '<iframe src="' . $e($src) . '" title="' . $e((string)$v['title']) . '" loading="lazy" allowfullscreen '
            . 'referrerpolicy="strict-origin-when-cross-origin" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;"></iframe></div>';
    }

    /**
     * @param array<string, mixed> $cfg
     * @param list<string>         $visCatNames
     */
    private function renderRss(App $app, array $cfg, array $visCatNames): Response
    {
        $db = $app->db();
        $tVids = $db->table(VideoService::TABLE_VIDEOS);
        $lim = max(5, min(50, (int)($cfg['rss_limit'] ?? 15)));
        $where = $visCatNames !== [] ? (' AND category IN (' . implode(',', array_fill(0, count($visCatNames), '?')) . ')') : '';
        $rows = $db->fetchAll("SELECT id, title, description, category, created_at FROM {$tVids} WHERE is_active = 1{$where} ORDER BY created_at DESC LIMIT {$lim}", $visCatNames);
        $siteUrl = rtrim($app->config()->getString('site_url', ''), '/');
        $siteName = trim($app->config()->getString('site_name', 'MyNextCMS')) ?: 'MyNextCMS';
        $xe = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?xml-stylesheet type="text/xsl" href="/assets/xsl/rss.xsl"?>' . "\n"
            . '<rss version="2.0"><channel>'
            . '<title>' . $xe($siteName . ' – ' . (string)($cfg['rss_title'] ?: 'Video-Feed')) . '</title>'
            . '<link>' . $xe(($siteUrl !== '' ? $siteUrl . '/' : '') . 'index.php?route=videos') . '</link>'
            . '<description>' . $xe('Aktuelle Videos aus der Mediathek') . '</description>'
            . '<lastBuildDate>' . gmdate('D, d M Y H:i:s') . ' +0000</lastBuildDate>'
            . '<generator>MyNextCMS 1.0</generator>';
        foreach ($rows as $r) {
            $lnk = ($siteUrl !== '' ? $siteUrl . '/' : '') . 'index.php?route=videos&id=' . (int)$r['id'];
            $xml .= '<item><title>' . $xe((string)$r['title']) . '</title>'
                . '<link>' . $xe($lnk) . '</link>'
                . '<guid>' . $xe($lnk) . '</guid>'
                . '<category>' . $xe((string)$r['category']) . '</category>'
                . '<pubDate>' . gmdate('r', max(1, (int)$r['created_at'])) . '</pubDate>'
                . '<description>' . $xe(strip_tags((string)$r['description'])) . '</description></item>';
        }
        $xml .= '</channel></rss>';
        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** @param array<string, mixed> $cfg */
    private function renderShell(
        App $app,
        array $cfg,
        string $pageTitle,
        string $bodyHtml,
        string $tabHtml,
        string $crumb,
        int $totalVids,
        int $totalCats,
        int $totalPl,
        int $status = 200
    ): Response {
        $e = static fn(mixed $v): string => Security::escape($v);
        $siteName = trim($app->config()->getString('site_name', 'MyNextCMS')) ?: 'MyNextCMS';
        $libHeading = trim((string)($cfg['gallery_heading'] ?: $cfg['title'] ?: 'Videoecke'));
        $fullTitle = trim((string)($cfg['title_prefix'] ?? '') . ' ' . $pageTitle . ' ' . (string)($cfg['title_suffix'] ?? ''));

        $flashes = '';
        foreach (Session::pullFlashes() as $fl) {
            $cls = ($fl['type'] ?? '') === 'error' ? 'mnc-alert mnc-alert-error' : 'mnc-alert mnc-alert-success';
            $flashes .= '<div class="' . $cls . '">' . $e((string)($fl['message'] ?? '')) . '</div>';
        }

        $hideNavCss = match ((int)($cfg['hide_navigation'] ?? 0)) {
            1 => '<style>.mnc-sidebar-left,.mnc-mng-col-left{display:none !important;}</style>',
            2 => '<style>.mnc-sidebar-right,.mnc-mng-col-right{display:none !important;}</style>',
            3 => '<style>.mnc-sidebar-left,.mnc-sidebar-right,.mnc-mng-col-left,.mnc-mng-col-right{display:none !important;}</style>',
            default => '',
        };
        $pluginFoot = !empty($cfg['show_plugin_info'])
            ? '<div class="mnc-muted" style="text-align:center;font-size:0.74rem;margin-top:12px;">MyNextCMS Video-Mediathek 2.0 &bull; HTML5 Player</div>'
            : '';
        $devBanner = (!empty($cfg['devmode']) && $app->auth()->hasMinRole('admin'))
            ? '<div class="mnc-alert" style="font-size:0.78rem;margin-bottom:10px;"><strong>MVS Entwickler-Modus aktiv:</strong> Skin=<code>' . $e((string)$cfg['player_skin']) . '</code> · Volume=' . (int)$cfg['player_volume'] . '% · Scale=<code>' . $e((string)$cfg['player_scale']) . '</code></div>'
            : '';

        $inner = $hideNavCss . '<div class="mnc-vid-shell">'
            . '<div class="mnc-vid-hero">'
            . '<div><div class="mnc-vid-kicker">' . $e($siteName) . ' &bull; Video-Mediathek</div>'
            . '<h1 class="mnc-vid-htitle">' . $e($libHeading) . '</h1></div>'
            . '<span class="mnc-vid-hpill">' . $totalVids . ' Videos &middot; ' . $totalCats . ' Kategorien &middot; ' . $totalPl . ' Playlisten</span>'
            . '</div>'
            . '<div class="mnc-vid-navstrip">' . $tabHtml . '</div>'
            . '<div class="mnc-vid-inner">'
            . '<div class="mnc-vid-crumb">' . $crumb . '</div>'
            . $devBanner
            . $flashes
            . $bodyHtml
            . $pluginFoot
            . '</div></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => $fullTitle !== '' ? $fullTitle : $pageTitle,
            'content'   => $inner,
        ]), $status);
    }

    // =========================================================================
    // 3. THEME-BEWUSSTES CSS (100 % --mnc-* VARIABLEN)
    // =========================================================================

    private static function frontendCss(): string
    {
        return '<style>'
            . '.mnc-vid-shell{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;}'
            . '.mnc-vid-hero{background:var(--mnc-header-bg,linear-gradient(135deg,var(--mnc-primary) 0%,var(--mnc-primary-dark,var(--mnc-primary)) 100%));color:#fff;padding:12px 15px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;border-bottom:2px solid var(--mnc-accent,var(--mnc-primary));}'
            . '.mnc-vid-kicker{font-size:0.7rem;text-transform:uppercase;letter-spacing:0.4px;opacity:0.86;}'
            . '.mnc-vid-htitle{margin:2px 0 0;font-size:1.18rem;font-weight:800;color:#fff;}'
            . '.mnc-vid-hpill{background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.34);color:#fff;padding:3px 10px;border-radius:999px;font-size:0.78rem;font-weight:600;}'
            . '.mnc-vid-navstrip{background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);padding:7px 12px;}'
            . '.mnc-vid-tabs{display:flex;flex-wrap:wrap;gap:6px;}'
            . '.mnc-vid-tab{padding:4px 12px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text);font-size:0.8rem;font-weight:600;text-decoration:none;}'
            . '.mnc-vid-tab:hover{border-color:var(--mnc-primary);color:var(--mnc-primary);}'
            . '.mnc-vid-tab.is-active,a.mnc-vid-tab.is-active{background:var(--mnc-primary);border-color:var(--mnc-primary);color:#fff !important;}'
            . '.mnc-vid-inner{padding:12px 14px;}'
            . '.mnc-vid-crumb{font-size:0.8rem;color:var(--mnc-muted);margin-bottom:12px;padding:7px 12px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;}'
            . '.mnc-vid-filter{display:flex;flex-wrap:wrap;gap:7px;align-items:center;padding:9px 10px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;margin-bottom:12px;}'
            . '.mnc-vid-grid{display:grid;grid-template-columns:repeat(var(--mnc-vid-cols,2),minmax(0,1fr));gap:12px;}'
            . '@media(max-width:740px){.mnc-vid-grid{grid-template-columns:1fr;}}'
            . '.mnc-vid-card{background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;display:flex;flex-direction:column;}'
            . '.mnc-vid-thumb{position:relative;height:165px;background:#111614;display:flex;align-items:center;justify-content:center;overflow:hidden;text-decoration:none;}'
            . '.mnc-vid-thumb img{width:100%;height:100%;object-fit:cover;display:block;opacity:0.92;}'
            . '.mnc-vid-noth{color:#94a3b8;font-weight:700;letter-spacing:1.2px;font-size:0.78rem;position:absolute;bottom:10px;left:10px;opacity:0.85;}'
            . '.mnc-vid-badge-l{position:absolute;top:6px;left:6px;background:var(--mnc-primary);color:#fff;font-size:0.68rem;font-weight:700;padding:2px 7px;border-radius:3px;}'
            . '.mnc-vid-badge-r{position:absolute;bottom:6px;right:6px;background:rgba(0,0,0,0.75);color:#fff;font-size:0.7rem;padding:2px 7px;border-radius:3px;}'
            . '.mnc-vid-play-ico{position:absolute;width:42px;height:42px;border-radius:50%;background:rgba(0,0,0,0.62);border:2px solid #fff;color:#fff;display:flex;align-items:center;justify-content:center;font-size:17px;}'
            . '.mnc-vid-card-body{padding:9px 11px;display:flex;flex-direction:column;gap:4px;flex:1;}'
            . '.mnc-vid-card-title{font-weight:700;font-size:0.92rem;}'
            . '.mnc-vid-card-desc{font-size:0.78rem;color:var(--mnc-muted);}'
            . '.mnc-vid-card-meta{display:flex;justify-content:space-between;align-items:center;font-size:0.76rem;color:var(--mnc-muted);margin-top:auto;padding-top:4px;}'
            . '.mnc-vid-stars{color:#d97706;font-size:0.86rem;}'
            . '.mnc-vid-stars.is-empty{color:var(--mnc-muted);opacity:0.55;}'
            . '.mnc-vid-pager{margin-top:12px;text-align:right;font-size:0.84rem;}'
            . '.mnc-vid-det-nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;}'
            . '.mnc-vid-stage{background:#0c110e;border:2px solid var(--mnc-border);border-radius:7px;overflow:hidden;}'
            . '.mnc-vid-stage.skin-beelden{border:3px solid #991b1b;box-shadow:0 6px 20px rgba(185,28,28,0.45);}'
            . '.mnc-vid-stage.skin-bekle{border:3px solid #0284c7;box-shadow:0 6px 20px rgba(14,165,233,0.45);}'
            . '.mnc-vid-stage.skin-cinema{border:3px solid #7f1d1d;box-shadow:0 6px 20px rgba(153,27,27,0.48);}'
            . '.mnc-vid-stage.skin-five{border:3px solid #475569;box-shadow:0 6px 20px rgba(71,85,105,0.42);}'
            . '.mnc-vid-stage.skin-glow{border:3px solid #b45309;box-shadow:0 6px 20px rgba(245,158,11,0.48);}'
            . '.mnc-vid-stage.skin-griffel{border:3px solid #c2410c;box-shadow:0 6px 20px rgba(234,88,12,0.45);}'
            . '.mnc-vid-stage.skin-mynextgaming{border:3px solid #15803d;box-shadow:0 6px 20px rgba(34,197,94,0.48);}'
            . '.mnc-vid-stage.skin-roundster{border:3px solid #9d174d;box-shadow:0 6px 20px rgba(219,39,119,0.45);}'
            . '.mnc-vid-stage.skin-seven{border:3px solid #881337;box-shadow:0 6px 20px rgba(190,18,60,0.45);}'
            . '.mnc-vid-stage.skin-six{border:3px solid #1d4ed8;box-shadow:0 6px 20px rgba(59,130,246,0.45);}'
            . '.mnc-vid-stage.skin-stormtrooper{border:3px solid #cbd5e1;box-shadow:0 6px 20px rgba(148,163,184,0.45);}'
            . '.mnc-vid-stage.skin-vapor{border:3px solid #7e22ce;box-shadow:0 6px 20px rgba(168,85,247,0.48);}'
            . '.mnc-vid-stage.is-kino{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);z-index:10010;box-shadow:0 20px 60px rgba(0,0,0,0.85);border:2px solid var(--mnc-accent,#4ad660);border-radius:8px;margin:0 !important;}'
            . '.mnc-vid-kino-bg{position:fixed;inset:0;z-index:10005;background:rgba(0,0,0,0.86);opacity:0;pointer-events:none;display:block;}'
            . '.mnc-vid-kino-bg.is-open{opacity:1;pointer-events:auto;}'
            . '.mnc-vid-kino-x{position:fixed;top:16px;right:20px;z-index:10015;display:none;padding:7px 14px;border-radius:999px;border:1px solid rgba(255,255,255,0.45);background:rgba(15,23,42,0.88);color:#fff !important;font-weight:700;font-size:0.84rem;cursor:pointer;}'
            . '.mnc-vid-kino-x.is-open{display:inline-flex;align-items:center;gap:6px;}'
            . '.mnc-vid-kino-x:hover{background:var(--mnc-primary);border-color:#fff;}'
            . '.mnc-vid-2click{padding:38px 20px;text-align:center;color:#f1f5f9;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:240px;}'
            . '.mnc-vid-actions{display:flex;flex-wrap:wrap;gap:7px;align-items:center;margin-top:10px;}'
            . '.mnc-vid-status{display:inline-flex;align-items:center;gap:5px;font-size:0.8rem;font-weight:700;padding:4px 10px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface-alt);}'
            . '.mnc-vid-fold{margin-top:10px;padding:11px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;}'
            . '.mnc-vid-votes{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;}'
            . '@media(max-width:680px){.mnc-vid-votes{grid-template-columns:1fr;}}'
            . '.mnc-vid-vote-box{background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:5px;padding:8px;text-align:center;font-size:0.8rem;}'
            . '.mnc-vid-panel{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;}'
            . '.mnc-vid-panel-head{background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);padding:8px 12px;font-weight:700;font-size:0.88rem;display:flex;justify-content:space-between;align-items:center;gap:8px;}'
            . '.mnc-vid-pill,a.mnc-vid-pill{display:inline-block;padding:2px 9px;border-radius:999px;background:var(--mnc-primary);color:#fff !important;font-size:0.74rem;font-weight:700;text-decoration:none;}'
            . '.mnc-vid-pill.is-soft{background:var(--mnc-surface);color:var(--mnc-text) !important;border:1px solid var(--mnc-border);font-weight:600;}'
            . '.mnc-vid-info-tbl{width:100%;border-collapse:collapse;font-size:0.84rem;}'
            . '.mnc-vid-info-tbl th{width:24%;text-align:left;padding:7px 11px;background:var(--mnc-surface-alt);border-top:1px solid var(--mnc-border);font-weight:700;}'
            . '.mnc-vid-info-tbl td{padding:7px 11px;border-top:1px solid var(--mnc-border);}'
            . '.mnc-vid-sim-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;padding:10px;}'
            . '@media(max-width:740px){.mnc-vid-sim-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}'
            . '.mnc-vid-sim-card{display:block;text-decoration:none;border:1px solid var(--mnc-border);border-radius:5px;overflow:hidden;background:var(--mnc-surface-alt);}'
            . '.mnc-vid-sim-th{height:76px;background:#111614;display:flex;align-items:center;justify-content:center;color:#cbd5e1;font-size:0.75rem;font-weight:700;}'
            . '.mnc-vid-sim-th img{width:100%;height:100%;object-fit:cover;display:block;}'
            . '.mnc-vid-sim-tit{padding:5px 7px;font-size:0.76rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
            . '.mnc-vid-comm{padding:9px 12px;border-top:1px solid var(--mnc-border);}'
            . '.mnc-vid-comm-h{display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;margin-bottom:4px;}'
            . '.mnc-vid-ico-btn{background:transparent;border:0;padding:2px;cursor:pointer;display:inline-flex;align-items:center;}'
            . '.mnc-vid-cat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;}'
            . '.mnc-vid-cat-card{display:flex;align-items:center;gap:12px;padding:10px 12px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;text-decoration:none;}'
            . '.mnc-vid-cat-ico{width:54px;height:54px;border-radius:6px;background:var(--mnc-surface);border:1px solid var(--mnc-border);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;}'
            . '.mnc-vid-cat-ico img{max-width:48px;max-height:48px;object-fit:contain;}'
            . '.mnc-vid-pl-layout{display:grid;grid-template-columns:1.5fr 1fr;gap:12px;align-items:start;}'
            . '@media(max-width:820px){.mnc-vid-pl-layout{grid-template-columns:1fr;}}'
            . '.mnc-vid-pl-list{display:flex;flex-direction:column;}'
            . '.mnc-vid-pl-item{display:flex;justify-content:space-between;align-items:center;padding:8px 11px;border-top:1px solid var(--mnc-border);text-decoration:none;font-size:0.82rem;}'
            . '.mnc-vid-pl-item.is-active{background:var(--mnc-primary);color:#fff !important;}'
            . '.mnc-vid-pl-item.is-active .mnc-muted{color:rgba(255,255,255,0.8) !important;}'
            . '.mnc-vid-lbl{display:block;font-size:0.78rem;font-weight:600;margin-bottom:4px;}'
            . '.mnc-vid-inp{width:100%;padding:7px 9px;border:1px solid var(--mnc-border);border-radius:5px;background:var(--mnc-surface);color:var(--mnc-text);box-sizing:border-box;}'
            . '.mnc-vid-drop{border:2px dashed var(--mnc-primary);border-radius:7px;padding:16px;text-align:center;background:var(--mnc-surface-alt);}'
            . '.mnc-vid-empty{padding:20px;text-align:center;color:var(--mnc-muted);background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;}'
            // Rechte Seitenbox "Videos" (1:1 my.Next Gaming Look)
            . '.mnc-vid-box{font-size:0.8rem;width:100%;}'
            . '.mnc-vid-box-hlt{margin-bottom:8px !important;font-weight:600;}'
            . '.mnc-vid-box-hlframe,.mnc-vid-box-hlprev{position:relative;display:flex;align-items:center;justify-content:center;width:100%;border-radius:10px;overflow:hidden;border:2px solid var(--mnc-primary,#15803d);background:#090c0a;margin:0 auto 10px;box-shadow:0 4px 14px rgba(21,128,61,0.34);text-decoration:none;}'
            . '.mnc-vid-box-hlprev img{width:100%;height:100%;object-fit:cover;opacity:0.92;}'
            . '.mnc-vid-box-noth{color:#94a3b8;font-weight:700;font-size:0.7rem;position:absolute;bottom:6px;left:8px;opacity:0.85;}'
            . '.mnc-vid-box-play{position:absolute;width:42px;height:30px;border-radius:8px;background:#ef4444;color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;box-shadow:0 2px 8px rgba(0,0,0,0.45);}'
            . '.mnc-vid-box-sub{font-weight:800;margin:9px 0 5px;font-size:0.82rem;color:var(--mnc-text);}'
            . '.mnc-vid-box-list{display:flex;flex-direction:column;gap:5px;}'
            . '.mnc-vid-box-row{display:flex;align-items:center;gap:6px;padding:4px 8px;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#d2e2d8);border-radius:7px;text-decoration:none;color:var(--mnc-text,#1f2937) !important;font-size:11px;transition:border-color .15s,background .15s;}'
            . '.mnc-vid-box-row:hover{border-color:var(--mnc-primary,#15803d);background:var(--mnc-surface-alt,#f3faf5);color:var(--mnc-primary,#15803d) !important;}'
            . '.mnc-vid-dot{width:5px;height:5px;border-radius:50%;background:var(--mnc-primary,#5f9b72);flex-shrink:0;opacity:0.85;}'
            . '.mnc-vid-cico{flex-shrink:0;display:inline-block;}'
            . '.mnc-vid-box-txt{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-vid-new{display:inline-block;padding:0 4px;border-radius:3px;background:#dc2626;color:#fff;font-size:0.65rem;font-weight:700;}'
            . '.mnc-vid-box-foot{margin-top:9px;display:flex;flex-direction:column;gap:5px;font-weight:600;}'
            . '.mnc-vid-box-foot a{color:var(--mnc-primary,#15803d);text-decoration:none;}'
            . '.mnc-vid-box-foot a:hover{text-decoration:underline;}'
            . '</style>';
    }
}
