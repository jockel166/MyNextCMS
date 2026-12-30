<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\VideoLibrary;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/**
 * Vollständige 8-Tab-ACP-Verwaltung für AddOn #9 „Video-Mediathek 2.0“ (100 % Clean-Room, 0 Kürzungen):
 * Videos (Uploader-Filter, Sortierung, BBCode), Eingereichte (inkl. Entscheidungs-E-Mail), Defekte,
 * Kategorien, Core Verwaltung, Playlisten (inkl. Sortierung/Leeren/Duplikate), Kommentare & alle 14 Einstellungs-Sektionen.
 */
final class VideoAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        VideoService::ensureSchema($db);
        $cfg = VideoService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $allowedTabs = ['videos', 'submitted', 'broken', 'cats', 'cores', 'playlists', 'comments', 'settings', 'skinpreview', 'sort', 'help'];
        $tab = strtolower(trim((string)$request->get('tab', 'videos')));
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'videos';
        }

        $tVids  = $db->table(VideoService::TABLE_VIDEOS);
        $tCats  = $db->table(VideoService::TABLE_CATS);
        $tComm  = $db->table(VideoService::TABLE_COMMENTS);
        $tVotes = $db->table(VideoService::TABLE_VOTES);
        $tPl    = $db->table(VideoService::TABLE_PLAYLISTS);
        $tPlI   = $db->table(VideoService::TABLE_PL_ITEMS);
        $tCores = $db->table(VideoService::TABLE_CORES);

        // =====================================================================
        // POST-AKTIONEN (CSRF-geschützt + PRG-Redirect)
        // =====================================================================
        if ($request->isPost()) {
            if (!Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
                Session::flash('error', 'Ungültiges Sicherheitstoken (CSRF).');
                return Response::redirect('index.php?route=video-library&tab=' . rawurlencode($tab));
            }

            $act = $request->postString('vid_action');

            // 1) Neues Video / Video bearbeiten (abwärtskompatibel zu Test #49 vid_action=create!)
            if ($act === 'create' || $act === 'save_video') {
                $vidId = max(0, $request->postInt('id', 0));
                $title = mb_substr(trim($request->postString('title')), 0, 250);
                $cat = mb_substr(trim($request->postString('category', 'Allgemein')) ?: 'Allgemein', 0, 80);
                $srcRaw = trim($request->postString('source_url'));
                $srvVideo = trim($request->postString('server_video'));
                $srvMusic = trim($request->postString('server_music'));
                $hintProv = trim($request->postString('provider_hint'));
                if ($srcRaw === '' && $srvVideo !== '') {
                    $srcRaw = $srvVideo;
                    $hintProv = 'local';
                } elseif ($srcRaw === '' && $srvMusic !== '') {
                    $srcRaw = $srvMusic;
                    $hintProv = 'audio';
                }
                $desc = $request->postString('description');
                $keywords = mb_substr(trim($request->postString('keywords')), 0, 250);
                $fsk = max(0, min(18, $request->postInt('fsk', 0)));
                $isActive = $request->postInt('is_active', 1) === 1 ? 1 : 0;
                $allowEmbed = $request->postInt('allow_embed', 1) === 1 ? 1 : 0;
                $sorting = max(0, $request->postInt('sorting', 0));
                $authorId = max(0, $request->postInt('author_id', $app->auth()->id()));
                $thumbFile = basename(str_replace('\\', '/', trim($request->postString('thumb_file'))));
                $srvThumb = trim($request->postString('server_thumb'));
                if ($thumbFile === '' && $srvThumb !== '') {
                    $thumbFile = basename(str_replace('\\', '/', $srvThumb));
                }

                // Optional Erstellungs- & Gültigkeitszeitpunkt aus TT/MM/JJJJ SS:MM
                $parseTs = static function (string $prefix, int $fallback) use ($request): int {
                    $d = $request->postInt($prefix . '_d', 0);
                    $m = $request->postInt($prefix . '_m', 0);
                    $y = $request->postInt($prefix . '_y', 0);
                    $h = $request->postInt($prefix . '_h', 0);
                    $i = $request->postInt($prefix . '_i', 0);
                    if ($y >= 2000 && $m >= 1 && $m <= 12 && $d >= 1 && $d <= 31) {
                        $ts = @mktime(max(0, min(23, $h)), max(0, min(59, $i)), 0, $m, $d, $y);
                        if (is_int($ts) && $ts > 0) {
                            return $ts;
                        }
                    }
                    return $fallback;
                };
                $createdTs = $parseTs('cr', time());
                $publishTs = $parseTs('pub', $createdTs);
                $timeReset = $request->postInt('timereset', 0) === 1;
                $counterReset = $request->postInt('counterreset', 0) === 1;
                $voteReset = $request->postInt('votereset', 0) === 1;
                if ($timeReset) {
                    $createdTs = time();
                    $publishTs = $createdTs;
                }

                if (isset($_FILES['video_file']) && is_array($_FILES['video_file']) && (int)($_FILES['video_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $up = VideoService::handleLocalVideoUpload($_FILES['video_file'], $cfg);
                    if ($up['ok']) {
                        $srcRaw = $up['filename'];
                        $hintProv = 'local';
                    } else {
                        Session::flash('error', $up['error']);
                        return Response::redirect('index.php?route=video-library&tab=' . rawurlencode($tab));
                    }
                }

                if (isset($_FILES['thumb_upload']) && is_array($_FILES['thumb_upload']) && (int)($_FILES['thumb_upload']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $tf = $_FILES['thumb_upload'];
                    $info = @getimagesize((string)$tf['tmp_name']);
                    $allowI = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
                    $it = is_array($info) ? (int)($info[2] ?? 0) : 0;
                    if (isset($allowI[$it])) {
                        $dstDir = VideoService::rootDir() . (string)$cfg['thumbs_path'];
                        if (!is_dir($dstDir)) {
                            @mkdir($dstDir, 0755, true);
                        }
                        $tBase = trim((string)preg_replace('/[^a-zA-Z0-9_\-]+/', '_', pathinfo((string)$tf['name'], PATHINFO_FILENAME)), '_-') ?: ('thumb_' . time());
                        $thumbFile = substr($tBase, 0, 90) . '_' . substr(bin2hex(random_bytes(2)), 0, 4) . '.' . $allowI[$it];
                        @move_uploaded_file((string)$tf['tmp_name'], $dstDir . $thumbFile) || @copy((string)$tf['tmp_name'], $dstDir . $thumbFile);
                    }
                }

                $parsed = VideoService::parseVideoSource($srcRaw, $hintProv);
                if ($title === '' || $parsed === null) {
                    Session::flash('error', 'Bitte gültigen Titel und unterstützte Video-URL/ID oder lokale MP4-/WebM-/MP3-/M4A-Datei angeben.');
                } else {
                    VideoService::ensureCategory($db, $cat);
                    if ($vidId > 0) {
                        $oldRow = $db->fetchOne("SELECT is_submitted, submit_email FROM {$tVids} WHERE id = ?", [$vidId]);
                        $db->execute(
                            "UPDATE {$tVids} SET title = ?, category = ?, provider = ?, video_ref = ?, thumb_file = ?, description = ?, keywords = ?, author_id = ?, sorting = ?, is_active = ?, is_submitted = 0, fsk = ?, allow_embed = ?, created_at = ?, publish_at = ? WHERE id = ?",
                            [$title, $cat, $parsed['provider'], $parsed['ref'], $thumbFile, $desc, $keywords, $authorId, $sorting, $isActive, $fsk, $allowEmbed, $createdTs, $publishTs, $vidId]
                        );
                        if ($counterReset) {
                            $db->execute("UPDATE {$tVids} SET views = 0, downloads = 0 WHERE id = ?", [$vidId]);
                        }
                        if ($voteReset) {
                            $db->execute("UPDATE {$tVids} SET vote_all_sum = 0, vote_all_cnt = 0, vote_vid_sum = 0, vote_vid_cnt = 0, vote_aud_sum = 0, vote_aud_cnt = 0 WHERE id = ?", [$vidId]);
                            $db->execute("DELETE FROM {$tVotes} WHERE video_id = ?", [$vidId]);
                        }
                        $mailNote = '';
                        if ($oldRow !== null && !empty($oldRow['is_submitted']) && $isActive === 1 && !empty($oldRow['submit_email'])) {
                            $sent = VideoService::sendSubmitDecisionMail($app, (string)$oldRow['submit_email'], $title, true);
                            $mailNote = $sent
                                ? ' (Freigabe-E-Mail an ' . (string)$oldRow['submit_email'] . ' gesendet)'
                                : ' (E-Mail-Hinweis: ' . ($app->mailer()->lastError() ?: 'Versand fehlgeschlagen') . ')';
                        }
                        Session::flash('success', 'Video #' . $vidId . ' wurde aktualisiert.' . $mailNote);
                    } else {
                        $db->execute(
                            "INSERT INTO {$tVids} (title, category, provider, video_ref, thumb_file, description, keywords, author_id, views, downloads, comments_count, sorting, is_active, is_submitted, is_broken, broken_text, fsk, allow_embed, submit_email, submit_ip, created_at, publish_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, ?, 0, 0, '', ?, ?, '', '', ?, ?)",
                            [$title, $cat, $parsed['provider'], $parsed['ref'], $thumbFile, $desc, $keywords, $authorId, $sorting, $isActive, $fsk, $allowEmbed, $createdTs, $publishTs]
                        );
                        Session::flash('success', 'Video „' . $title . '“ wurde gespeichert.');
                    }
                }
                return Response::redirect('index.php?route=video-library&tab=' . rawurlencode($tab));
            }

            // 2) Status-Toggle / Einsendung freischalten (+ E-Mail) / Ablehnen (+ E-Mail) / Defekt zurücksetzen / Löschen
            if ($act === 'toggle_video') {
                $id = $request->postInt('id', 0);
                $val = $request->postInt('new_active', 1) === 1 ? 1 : 0;
                if ($id > 0) {
                    $row = $db->fetchOne("SELECT title, is_submitted, submit_email FROM {$tVids} WHERE id = ?", [$id]);
                    $db->execute("UPDATE {$tVids} SET is_active = ?, is_submitted = 0, publish_at = CASE WHEN publish_at = 0 THEN ? ELSE publish_at END WHERE id = ?", [$val, time(), $id]);
                    $mailNote = '';
                    if ($row !== null && !empty($row['is_submitted']) && $val === 1 && !empty($row['submit_email'])) {
                        $sent = VideoService::sendSubmitDecisionMail($app, (string)$row['submit_email'], (string)$row['title'], true);
                        $mailNote = $sent
                            ? ' (Freigabe-E-Mail an ' . (string)$row['submit_email'] . ' gesendet)'
                            : ' (E-Mail-Hinweis: ' . ($app->mailer()->lastError() ?: 'Versand fehlgeschlagen') . ')';
                    }
                    Session::flash('success', 'Video #' . $id . ' wurde ' . ($val === 1 ? 'freigeschaltet.' : 'deaktiviert.') . $mailNote);
                }
                return Response::redirect('index.php?route=video-library&tab=' . rawurlencode($tab));
            }
            if ($act === 'clear_broken') {
                $id = $request->postInt('id', 0);
                if ($id > 0) {
                    $db->execute("UPDATE {$tVids} SET is_broken = 0, broken_text = '' WHERE id = ?", [$id]);
                    Session::flash('success', 'Defekt-Meldung für Video #' . $id . ' wurde zurückgesetzt.');
                }
                return Response::redirect('index.php?route=video-library&tab=broken');
            }
            if ($act === 'delete' || $act === 'delete_video') {
                $id = $request->postInt('id', 0);
                if ($id > 0) {
                    $row = $db->fetchOne("SELECT title, is_submitted, submit_email FROM {$tVids} WHERE id = ?", [$id]);
                    $mailNote = '';
                    if ($row !== null && !empty($row['is_submitted']) && !empty($row['submit_email'])) {
                        $sent = VideoService::sendSubmitDecisionMail($app, (string)$row['submit_email'], (string)$row['title'], false);
                        $mailNote = $sent
                            ? ' (Ablehnungs-E-Mail an ' . (string)$row['submit_email'] . ' gesendet)'
                            : ' (E-Mail-Hinweis: ' . ($app->mailer()->lastError() ?: 'Versand fehlgeschlagen') . ')';
                    }
                    if (VideoService::deleteVideo($db, $id)) {
                        Session::flash('success', 'Video #' . $id . ' wurde entfernt.' . $mailNote);
                    }
                }
                return Response::redirect('index.php?route=video-library&tab=' . rawurlencode($tab));
            }
            if ($act === 'bulk_delete_videos' || $act === 'bulk_action') {
                $ids = $request->post('del_ids', []);
                $bulkOp = ($act === 'bulk_delete_videos') ? 'del' : strtolower(trim($request->postString('bulk_op', 'del')));
                if (!in_array($bulkOp, ['del', 'close', 'free'], true)) {
                    $bulkOp = 'del';
                }
                $cntDone = 0;
                if (is_array($ids)) {
                    $now = time();
                    foreach ($ids as $rid) {
                        $vid = (int)$rid;
                        if ($vid <= 0) {
                            continue;
                        }
                        if ($bulkOp === 'del') {
                            $row = $db->fetchOne("SELECT title, is_submitted, submit_email FROM {$tVids} WHERE id = ?", [$vid]);
                            if ($row !== null && !empty($row['is_submitted']) && !empty($row['submit_email'])) {
                                VideoService::sendSubmitDecisionMail($app, (string)$row['submit_email'], (string)$row['title'], false);
                            }
                            if (VideoService::deleteVideo($db, $vid)) {
                                $cntDone++;
                            }
                        } elseif ($bulkOp === 'close') {
                            $db->execute("UPDATE {$tVids} SET is_active = 0 WHERE id = ?", [$vid]);
                            $cntDone++;
                        } elseif ($bulkOp === 'free') {
                            $row = $db->fetchOne("SELECT title, is_submitted, submit_email FROM {$tVids} WHERE id = ?", [$vid]);
                            $db->execute("UPDATE {$tVids} SET is_active = 1, is_submitted = 0, publish_at = CASE WHEN publish_at = 0 THEN ? ELSE publish_at END WHERE id = ?", [$now, $vid]);
                            if ($row !== null && !empty($row['is_submitted']) && !empty($row['submit_email'])) {
                                VideoService::sendSubmitDecisionMail($app, (string)$row['submit_email'], (string)$row['title'], true);
                            }
                            $cntDone++;
                        }
                    }
                }
                if ($cntDone > 0) {
                    $verb = match ($bulkOp) {
                        'close' => 'gesperrt',
                        'free'  => 'freigegeben',
                        default => 'gelöscht',
                    };
                    Session::flash('success', $cntDone . ' Video(s) wurden ' . $verb . '.');
                }
                return Response::redirect('index.php?route=video-library&tab=' . rawurlencode($tab));
            }
            if ($act === 'save_vid_sort') {
                $sorts = $request->post('vid_sort', []);
                if (is_array($sorts)) {
                    foreach ($sorts as $vid => $pos) {
                        if ((int)$vid > 0) {
                            $db->execute("UPDATE {$tVids} SET sorting = ? WHERE id = ?", [max(0, (int)$pos), (int)$vid]);
                        }
                    }
                    Session::flash('success', 'Video-Sortierung wurde gespeichert.');
                }
                return Response::redirect('index.php?route=video-library&tab=sort');
            }
            if ($act === 'sort_preset') {
                $preset = strtolower(trim($request->postString('preset')));
                $orderBy = match ($preset) {
                    'date_asc'   => 'created_at ASC, id ASC',
                    'date_desc'  => 'created_at DESC, id DESC',
                    'views_asc'  => 'views ASC, id ASC',
                    'views_desc' => 'views DESC, id DESC',
                    default      => '',
                };
                if ($orderBy !== '') {
                    $allIds = $db->fetchAll("SELECT id FROM {$tVids} ORDER BY {$orderBy}");
                    $sid = 1;
                    foreach ($allIds as $row) {
                        $db->execute("UPDATE {$tVids} SET sorting = ? WHERE id = ?", [$sid++, (int)$row['id']]);
                    }
                    $lbl = match ($preset) {
                        'date_asc'   => 'Datum (ALT zu NEU)',
                        'date_desc'  => 'Datum (NEU zu ALT)',
                        'views_asc'  => 'Aufrufe (WENIG nach VIEL)',
                        default      => 'Aufrufe (VIEL nach WENIG)',
                    };
                    Session::flash('success', 'Alle ' . count($allIds) . ' Videos wurden nach ' . $lbl . ' neu durchnummeriert.');
                }
                return Response::redirect('index.php?route=video-library&tab=sort');
            }
            if ($act === 'sort_shift') {
                $selIds = $request->post('sort_ids', []);
                $dir = strtolower(trim($request->postString('shift_dir', 'up')));
                $deltaUp = max(0, $request->postInt('delta_up', 0));
                $deltaDown = max(0, $request->postInt('delta_down', 0));
                $changed = 0;
                if (is_array($selIds)) {
                    foreach ($selIds as $rawId) {
                        $vid = (int)$rawId;
                        if ($vid <= 0) {
                            continue;
                        }
                        $cur = (int)($db->fetchValue("SELECT sorting FROM {$tVids} WHERE id = ?", [$vid]) ?? 0);
                        if ($dir === 'down') {
                            $step = $deltaDown > 0 ? $deltaDown : 1;
                            $next = max(0, $cur - $step);
                        } else {
                            $step = $deltaUp > 0 ? $deltaUp : 1;
                            $next = $cur + $step;
                        }
                        $db->execute("UPDATE {$tVids} SET sorting = ? WHERE id = ?", [$next, $vid]);
                        $changed++;
                    }
                }
                if ($changed > 0) {
                    Session::flash('success', $changed . ' markierte Video(s) wurden in der Sortierung aktualisiert.');
                } else {
                    Session::flash('error', 'Bitte mindestens ein Video in der Liste markieren.');
                }
                return Response::redirect('index.php?route=video-library&tab=sort');
            }

            // 3) Kategorien
            if ($act === 'save_cat') {
                $cid = $request->postInt('cat_id', 0);
                $name = mb_substr(trim($request->postString('cat_name')), 0, 80);
                $role = strtolower(trim($request->postString('min_role', 'guest'))) ?: 'guest';
                $sort = max(0, $request->postInt('sorting', 0));
                $allowSub = $request->postInt('allow_submit', 1) === 1 ? 1 : 0;
                $teaser = basename(str_replace('\\', '/', trim($request->postString('teaser_image'))));

                if (isset($_FILES['teaser_upload']) && is_array($_FILES['teaser_upload']) && (int)($_FILES['teaser_upload']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $tf = $_FILES['teaser_upload'];
                    $info = @getimagesize((string)$tf['tmp_name']);
                    $allowI = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
                    $it = is_array($info) ? (int)($info[2] ?? 0) : 0;
                    if (isset($allowI[$it])) {
                        $dstDir = VideoService::rootDir() . (string)$cfg['cats_path'];
                        if (!is_dir($dstDir)) {
                            @mkdir($dstDir, 0755, true);
                        }
                        $tBase = trim((string)preg_replace('/[^a-zA-Z0-9_\-]+/', '_', pathinfo((string)$tf['name'], PATHINFO_FILENAME)), '_-') ?: ('cat_' . time());
                        $teaser = substr($tBase, 0, 80) . '.' . $allowI[$it];
                        @move_uploaded_file((string)$tf['tmp_name'], $dstDir . $teaser) || @copy((string)$tf['tmp_name'], $dstDir . $teaser);
                    }
                }

                if ($name === '') {
                    Session::flash('error', 'Bitte einen Kategorienamen angeben.');
                } elseif ($cid > 0) {
                    $old = $db->fetchOne("SELECT name FROM {$tCats} WHERE id = ?", [$cid]);
                    $db->execute("UPDATE {$tCats} SET name = ?, min_role = ?, sorting = ?, teaser_image = ?, allow_submit = ? WHERE id = ?", [$name, $role, $sort, $teaser, $allowSub, $cid]);
                    if ($old !== null && (string)$old['name'] !== $name) {
                        $db->execute("UPDATE {$tVids} SET category = ? WHERE category = ?", [$name, (string)$old['name']]);
                    }
                    Session::flash('success', 'Kategorie „' . $name . '“ wurde aktualisiert.');
                } else {
                    $db->execute("INSERT INTO {$tCats} (name, min_role, sorting, teaser_image, allow_submit) VALUES (?, ?, ?, ?, ?)", [$name, $role, $sort, $teaser, $allowSub]);
                    Session::flash('success', 'Kategorie „' . $name . '“ wurde angelegt.');
                }
                return Response::redirect('index.php?route=video-library&tab=cats');
            }
            if ($act === 'save_cat_sort') {
                $sorts = $request->post('cat_sort', []);
                if (is_array($sorts)) {
                    foreach ($sorts as $cid => $pos) {
                        if ((int)$cid > 0) {
                            $db->execute("UPDATE {$tCats} SET sorting = ? WHERE id = ?", [(int)$pos, (int)$cid]);
                        }
                    }
                    Session::flash('success', 'Kategorie-Sortierung gespeichert.');
                }
                return Response::redirect('index.php?route=video-library&tab=cats');
            }
            if ($act === 'delete_cat') {
                $cid = $request->postInt('cat_id', 0);
                if ($cid > 0) {
                    $db->execute("DELETE FROM {$tCats} WHERE id = ?", [$cid]);
                    Session::flash('success', 'Kategorie #' . $cid . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=video-library&tab=cats');
            }

            // 4) Core Verwaltung (Anbieter/Formate + Werkseinstellungen)
            if ($act === 'save_core') {
                $coreId = max(0, $request->postInt('core_id', 0));
                $coreKey = preg_replace('/[^A-Za-z0-9_\-]/', '', trim($request->postString('core_key'))) ?? '';
                $label = mb_substr(trim($request->postString('label')), 0, 80);
                $provType = strtolower(trim($request->postString('provider_type', 'youtube')));
                if (!in_array($provType, ['youtube', 'vimeo', 'dailymotion', 'twitch', 'local', 'audio', 'playlist'], true)) {
                    $provType = 'youtube';
                }
                $embedTpl = trim($request->postString('embed_tpl'));
                $portalUrl = trim($request->postString('portal_url'));
                $bbTag = preg_replace('/[^A-Za-z0-9_\-]/', '', trim($request->postString('bbcode_tag'))) ?: $coreKey;
                $isActive = $request->postInt('is_active', 1) === 1 ? 1 : 0;
                $sorting = max(0, $request->postInt('sorting', 0));
                $renderMode = strtolower(trim($request->postString('render_mode', 'html5')));
                if (!in_array($renderMode, ['html5', 'iframe'], true)) {
                    $renderMode = 'html5';
                }
                $extraJson = json_encode([
                    'logo_path'    => trim($request->postString('logo_path')),
                    'bb_mini_icon' => trim($request->postString('bb_mini_icon')),
                    'render_mode'  => $renderMode,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

                if ($coreKey === '' || $label === '') {
                    Session::flash('error', 'Bitte Core-Schlüssel und Bezeichnung angeben.');
                } elseif ($coreId > 0) {
                    $db->execute(
                        "UPDATE {$tCores} SET core_key = ?, label = ?, provider_type = ?, embed_tpl = ?, portal_url = ?, bbcode_tag = ?, is_active = ?, sorting = ?, extra_json = ? WHERE id = ?",
                        [$coreKey, $label, $provType, $embedTpl, $portalUrl, $bbTag, $isActive, $sorting, $extraJson, $coreId]
                    );
                    Session::flash('success', 'Video-Core „' . $coreKey . '“ wurde aktualisiert.');
                } else {
                    $db->execute(
                        "INSERT INTO {$tCores} (core_key, label, provider_type, embed_tpl, portal_url, bbcode_tag, is_protected, is_active, sorting, extra_json) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)",
                        [$coreKey, $label, $provType, $embedTpl, $portalUrl, $bbTag, $isActive, $sorting, $extraJson]
                    );
                    Session::flash('success', 'Video-Core „' . $coreKey . '“ wurde neu angelegt.');
                }
                return Response::redirect('index.php?route=video-library&tab=cores');
            }
            if ($act === 'delete_core') {
                $coreId = max(0, $request->postInt('core_id', 0));
                $row = $coreId > 0 ? $db->fetchOne("SELECT * FROM {$tCores} WHERE id = ?", [$coreId]) : null;
                if ($row === null) {
                    Session::flash('error', 'Core nicht gefunden.');
                } elseif (!empty($row['is_protected'])) {
                    Session::flash('error', 'Der Core „' . (string)$row['core_key'] . '“ ist schreibgeschützt und kann nicht gelöscht werden.');
                } else {
                    $db->execute("DELETE FROM {$tCores} WHERE id = ?", [$coreId]);
                    Session::flash('success', 'Video-Core „' . (string)$row['core_key'] . '“ wurde gelöscht.');
                }
                return Response::redirect('index.php?route=video-library&tab=cores');
            }
            if ($act === 'reset_cores') {
                VideoService::resetDefaultCores($db);
                Session::flash('success', 'Alle Standard-HTML5-Video-Cores wurden auf Werkseinstellungen zurückgesetzt.');
                return Response::redirect('index.php?route=video-library&tab=cores');
            }

            // 5) Playlisten (inkl. Sortierung & Leeren)
            if ($act === 'create_playlist') {
                $nm = mb_substr(trim($request->postString('pl_name')), 0, 120);
                if ($nm !== '') {
                    $db->execute("INSERT INTO {$tPl} (name) VALUES (?)", [$nm]);
                    Session::flash('success', 'Playlist „' . $nm . '“ wurde angelegt.');
                }
                return Response::redirect('index.php?route=video-library&tab=playlists');
            }
            if ($act === 'delete_playlist') {
                $plId = $request->postInt('pl_id', 0);
                if ($plId > 0) {
                    $db->execute("DELETE FROM {$tPlI} WHERE playlist_id = ?", [$plId]);
                    $db->execute("DELETE FROM {$tPl} WHERE id = ?", [$plId]);
                    Session::flash('success', 'Playlist #' . $plId . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=video-library&tab=playlists');
            }
            if ($act === 'clear_playlist') {
                $plId = $request->postInt('pl_id', 0);
                if ($plId > 0) {
                    $db->execute("DELETE FROM {$tPlI} WHERE playlist_id = ?", [$plId]);
                    Session::flash('success', 'Alle Videos wurden aus Playlist #' . $plId . ' entfernt.');
                }
                return Response::redirect('index.php?route=video-library&tab=playlists&pl=' . $plId);
            }
            if ($act === 'add_pl_item') {
                $plId = $request->postInt('pl_id', 0);
                $vId = $request->postInt('video_id', 0);
                if ($plId > 0 && $vId > 0) {
                    $ex = $db->fetchOne("SELECT id FROM {$tPlI} WHERE playlist_id = ? AND video_id = ?", [$plId, $vId]);
                    if ($ex !== null) {
                        Session::flash('error', 'Dieses Video ist bereits in der Playlist vorhanden (Duplikat verhindert).');
                    } else {
                        $next = (int)($db->fetchValue("SELECT COALESCE(MAX(sorting), 0) FROM {$tPlI} WHERE playlist_id = ?", [$plId]) ?? 0) + 1;
                        $db->execute("INSERT INTO {$tPlI} (playlist_id, video_id, sorting) VALUES (?, ?, ?)", [$plId, $vId, $next]);
                        Session::flash('success', 'Video zur Playlist hinzugefügt.');
                    }
                }
                return Response::redirect('index.php?route=video-library&tab=playlists&pl=' . $plId);
            }
            if ($act === 'save_pl_sort') {
                $plId = $request->postInt('pl_id', 0);
                $sorts = $request->post('item_sort', []);
                if (is_array($sorts)) {
                    foreach ($sorts as $iid => $pos) {
                        if ((int)$iid > 0) {
                            $db->execute("UPDATE {$tPlI} SET sorting = ? WHERE id = ?", [(int)$pos, (int)$iid]);
                        }
                    }
                    Session::flash('success', 'Playlist-Reihenfolge wurde gespeichert.');
                }
                return Response::redirect('index.php?route=video-library&tab=playlists&pl=' . $plId);
            }
            if ($act === 'del_pl_item') {
                $itemId = $request->postInt('item_id', 0);
                $plId = $request->postInt('pl_id', 0);
                if ($itemId > 0) {
                    $db->execute("DELETE FROM {$tPlI} WHERE id = ?", [$itemId]);
                    Session::flash('success', 'Video aus Playlist entfernt.');
                }
                return Response::redirect('index.php?route=video-library&tab=playlists&pl=' . $plId);
            }

            // 6) Kommentare
            if ($act === 'save_comm') {
                $cmId = $request->postInt('comm_id', 0);
                $txt = trim($request->postString('comm_text'));
                if ($cmId > 0 && $txt !== '') {
                    $ed = date('d.m.Y - H:i') . ' von ' . (string)($app->auth()->user()['username'] ?? 'Admin');
                    $db->execute("UPDATE {$tComm} SET body = ?, edit_info = ? WHERE id = ?", [$txt, $ed, $cmId]);
                    Session::flash('success', 'Kommentar #' . $cmId . ' wurde gespeichert.');
                }
                return Response::redirect('index.php?route=video-library&tab=comments');
            }
            if ($act === 'delete_comm') {
                $cmId = $request->postInt('comm_id', 0);
                $row = $db->fetchOne("SELECT video_id FROM {$tComm} WHERE id = ?", [$cmId]);
                if ($row !== null) {
                    $db->execute("DELETE FROM {$tComm} WHERE id = ?", [$cmId]);
                    VideoService::syncCommentCount($db, (int)$row['video_id']);
                    Session::flash('success', 'Kommentar #' . $cmId . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=video-library&tab=comments');
            }

            // 7) Alle 62 Einstellungen aus allen 14 Sektionen speichern
            if ($act === 'save_settings') {
                $newCfg = $cfg;
                $strKeys = [
                    'title_prefix', 'title', 'title_suffix', 'notify_pm_ids', 'gallery_heading',
                    'menu_color', 'standby_logo', 'media_path', 'music_path', 'thumbs_path', 'cats_path', 'skins_path',
                    'player_skin', 'support_video_formats', 'support_audio_formats', 'support_skin_formats',
                    'player_scale', 'player_controlbar', 'playlist_bar', 'extra_plugins', 'hd_state',
                    'rights_submit', 'rights_upload', 'rights_dl', 'rights_dlown', 'rights_vote', 'rights_comment',
                    'navbox_highlight_cat', 'rss_title',
                ];
                foreach ($strKeys as $sk) {
                    $newCfg[$sk] = trim($request->postString($sk, (string)($cfg[$sk] ?? '')));
                }
                $intKeys = [
                    'devmode', 'debugmode', 'href_to_detail', 'allow_embed', 'hide_navigation',
                    'cols', 'max_per_page', 'show_desc', 'cut_title', 'cut_desc',
                    'overview_width', 'overview_height', 'show_plugin_info', 'sort_overview',
                    'player_volume', 'player_loop', 'playlist_size',
                    'hd_plugin', 'hd_download', 'allow_upload',
                    'cat_cuttitle', 'cat_picheight', 'cat_picwidth',
                    'zoom_enable', 'zoom_width', 'zoom_height', 'zoom_fadetime',
                    'detail_width', 'detail_height',
                    'show_similar', 'similar_cuttitle', 'similar_width', 'similar_height', 'similar_cols', 'similar_count',
                    'navbox_tablewidth', 'navbox_highlight', 'navbox_coms', 'navbox_order_coms', 'navbox_order',
                    'navbox_com_entries', 'navbox_entries', 'navbox_cut', 'navbox_cut_coms', 'navbox_width', 'navbox_height',
                    'bbcode_width', 'bbcode_height', 'rss_enabled', 'rss_limit',
                ];
                foreach ($intKeys as $ik) {
                    $newCfg[$ik] = $request->postInt($ik, (int)($cfg[$ik] ?? 0));
                }
                if ($newCfg['player_volume'] < 1 || $newCfg['player_volume'] > 100) {
                    $newCfg['player_volume'] = 80;
                }
                VideoService::saveConfig($db, $app->config(), $newCfg);
                Session::flash('success', 'Alle 14 Einstellungs-Sektionen der Video-Mediathek wurden gespeichert.');
                return Response::redirect('index.php?route=video-library&tab=settings');
            }
        }

        // =====================================================================
        // ZÄHLER & TABS (8 TABS)
        // =====================================================================
        $allCats  = VideoService::allCategories($db);
        $allCores = VideoService::allCores($db);
        $cntTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids}") ?? 0);
        $cntAll = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids} WHERE is_submitted = 0") ?? 0);
        $cntSub = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids} WHERE is_submitted = 1") ?? 0);
        $cntBrk = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids} WHERE is_broken = 1") ?? 0);
        $cntPl  = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPl}") ?? 0);
        $cntCom = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tComm}") ?? 0);

        $fCat = trim($request->getString('fcat'));
        $fUid = max(0, $request->getInt('fuid', 0));
        $fQ = trim($request->getString('fq'));

        $allAuthors = $db->fetchAll("SELECT DISTINCT author_id FROM {$tVids} WHERE author_id > 0");
        $authorFilterMap = VideoService::loadUserMap($app, array_map(static fn(array $r): int => (int)$r['author_id'], $allAuthors));
        $fCatOpts = '<option value="">Alle Anzeigen</option>';
        foreach ($allCats as $c) {
            $fCatOpts .= '<option value="' . $e((string)$c['name']) . '"' . ((string)$c['name'] === $fCat ? ' selected' : '') . '>' . $e((string)$c['name']) . '</option>';
        }
        $fUidOpts = '<option value="0">Alle Anzeigen</option>';
        foreach ($authorFilterMap as $uid => $au) {
            $fUidOpts .= '<option value="' . $uid . '"' . ($uid === $fUid ? ' selected' : '') . '>' . $e($au['username']) . '</option>';
        }

        // 1:1 Navigationsmenü-Kopfblock (6 Kacheln + Wichtige Funktionen / BB-Code / Such Optionen)
        $navMenuHtml = '<div class="mnc-card" style="margin-bottom:14px;">'
            . '<div class="mnc-card-head"><span>Navigationsmenü</span>'
            . '<a class="mnc-btn mnc-btn-sm" href="../index.php?route=videos" target="_blank">' . Icons::svg('eye', 14) . ' Mediathek im Frontend öffnen</a></div>'
            . '<div class="mnc-vid-nav-wrap">'
            . '<div class="mnc-vid-nav-tiles">'
            . '<a class="mnc-vid-nav-tile" href="index.php?route=video-library&amp;tab=skinpreview#preview">'
            . '<span class="mnc-vid-nav-ico">' . Icons::svg('palette', 28) . '</span>'
            . '<span>Hier können Sie alle installierten CSS-Skins für den HTML5 Player ansehen und auswählen.<br><strong>Skin Live Vorschau</strong></span></a>'
            . '<a class="mnc-vid-nav-tile" href="index.php?route=video-library&amp;tab=sort">'
            . '<span class="mnc-vid-nav-ico">' . Icons::svg('layers', 28) . '</span>'
            . '<span>Sie haben hier die Möglichkeit Videos zu sortieren. Momentan sind <strong>' . $cntTotal . '</strong> Videos in der Liste.</span></a>'
            . '<a class="mnc-vid-nav-tile" href="index.php?route=video-library&amp;tab=videos&amp;new=1">'
            . '<span class="mnc-vid-nav-ico">' . Icons::svg('plus', 28) . '</span>'
            . '<span>Sie können hier einen neuen Video Eintrag erstellen.</span></a>'
            . '<a class="mnc-vid-nav-tile" href="index.php?route=video-library&amp;tab=submitted">'
            . '<span class="mnc-vid-nav-ico">' . Icons::svg('upload', 28) . '</span>'
            . '<span>Hier werden alle Video Einsendungen angezeigt. Momentan sind <strong>' . $cntSub . '</strong> Videos in der Liste.</span></a>'
            . '<a class="mnc-vid-nav-tile" href="index.php?route=video-library&amp;tab=help">'
            . '<span class="mnc-vid-nav-ico">' . Icons::svg('help-circle', 28) . '</span>'
            . '<span>Hier werden Ihnen Beispiele gemacht, wie Sie ein Video richtig in das Addon einbinden. Unbedingt lesen.</span></a>'
            . '<a class="mnc-vid-nav-tile" href="index.php?route=video-library&amp;tab=playlists">'
            . '<span class="mnc-vid-nav-ico">' . Icons::svg('star', 28) . '</span>'
            . '<span>Playlisten (<strong>' . $cntPl . '</strong>) und Video-Kommentare (<strong>' . $cntCom . '</strong>) verwalten.</span></a>'
            . '</div>'
            . '<div class="mnc-vid-nav-bottom">'
            . '<div class="mnc-vid-nav-sub">'
            . '<div class="mnc-vid-nav-wicht">'
            . '<div class="mnc-vid-nav-wh">Wichtige Funktionen</div>'
            . '<div class="mnc-vid-nav-wgrid">'
            . '<a href="index.php?route=video-library&amp;tab=cores"><strong>Video Types</strong><span>' . Icons::svg('puzzle', 26) . '</span></a>'
            . '<a href="index.php?route=video-library&amp;tab=settings"><strong>Video Config</strong><span>' . Icons::svg('settings', 26) . '</span></a>'
            . '<a href="index.php?route=video-library&amp;tab=cats"><strong>Kategorien</strong><span>' . Icons::svg('folder', 26) . '</span></a>'
            . '<a href="index.php?route=video-library&amp;tab=broken"><strong>Defekte Videos' . ($cntBrk > 0 ? (' (' . $cntBrk . ')') : '') . '</strong><span>' . Icons::svg('alert-triangle', 26) . '</span></a>'
            . '</div></div>'
            . '<div class="mnc-vid-nav-codes">'
            . '<label><span>BB-Code: &raquo;</span><input type="text" id="mnc_vid_top_bb" readonly value="" placeholder="Klicke auf eine Video-Zeile für den BB-Code..." onclick="this.select();"></label>'
            . '<label><span>Link-Code: &raquo;</span><input type="text" id="mnc_vid_top_lnk" readonly value="" placeholder="Klicke auf eine Video-Zeile für den Link-Code..." onclick="this.select();"></label>'
            . '</div></div>'
            . '<div class="mnc-vid-nav-sub">'
            . '<div class="mnc-vid-nav-shead">Such Optionen</div>'
            . '<form method="get" action="index.php" class="mnc-vid-nav-srow"><input type="hidden" name="route" value="video-library"><input type="hidden" name="tab" value="videos">'
            . '<span>Kategorie Auswahl &raquo;</span><select name="fcat">' . $fCatOpts . '</select><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Anzeigen</button></form>'
            . '<form method="get" action="index.php" class="mnc-vid-nav-srow"><input type="hidden" name="route" value="video-library"><input type="hidden" name="tab" value="videos">'
            . '<span>Video Author &raquo;</span><select name="fuid">' . $fUidOpts . '</select><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Anzeigen</button></form>'
            . '<form method="get" action="index.php" class="mnc-vid-nav-srow"><input type="hidden" name="route" value="video-library"><input type="hidden" name="tab" value="videos">'
            . '<span>Video Suche &raquo;</span><input type="text" name="fq" value="' . $e($fQ) . '" placeholder="Suchtext eingeben"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Suchen</button></form>'
            . '</div>'
            . '</div></div></div>';

        $csrf = VideoService::csrfInput();
        $icoOk = Icons::svg('check-circle', 16, 'mnc-ico', 'Aktiv');
        $icoNo = Icons::svg('x', 16, 'mnc-ico', 'Inaktiv');
        $icoEdit = Icons::svg('edit', 16, 'mnc-ico', 'Bearbeiten');
        $icoDel = Icons::svg('delete-circle', 16, 'mnc-ico', 'Löschen');
        $icoEye = Icons::svg('eye', 16, 'mnc-ico', 'Ansehen');

        $ynRad = static function (string $name, mixed $val) use ($e): string {
            $yes = !empty($val);
            return '<label style="margin-right:14px;cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="1"' . ($yes ? ' checked' : '') . '> Ja</label>'
                . '<label style="cursor:pointer;"><input type="radio" name="' . $e($name) . '" value="0"' . (!$yes ? ' checked' : '') . '> Nein</label>';
        };
        $ynSel = static fn(string $name, mixed $val): string => '<select name="' . $e($name) . '">'
            . '<option value="1"' . (!empty($val) ? ' selected' : '') . '>Ja</option>'
            . '<option value="0"' . (empty($val) ? ' selected' : '') . '>Nein</option></select>';
        $rowCfg = static fn(string $title, string $desc, string $ctrl, bool $warn = false): string =>
            '<tr><td style="width:48%;vertical-align:top;"><div style="font-weight:700;">' . $title . '</div>'
            . '<div style="font-size:0.78rem;margin-top:2px;' . ($warn ? 'color:#dc2626;' : 'color:var(--mnc-muted);') . '">' . $desc . '</div></td>'
            . '<td style="vertical-align:middle;">' . $ctrl . '</td></tr>';

        $tabsDef = [
            'videos'      => 'Videos verwalten (' . $cntAll . ')',
            'submitted'   => 'Einsendungen (' . $cntSub . ')',
            'broken'      => 'Defekte Videos (' . $cntBrk . ')',
            'cats'        => 'Kategorien (' . count($allCats) . ')',
            'cores'       => 'Core Verwaltung (' . count($allCores) . ')',
            'playlists'   => 'Playlisten (' . $cntPl . ')',
            'comments'    => 'Kommentare (' . $cntCom . ')',
            'settings'    => 'MVS-Einstellungen',
            'skinpreview' => 'Skin Vorschau',
            'sort'        => 'Videos sortieren',
            'help'        => 'Anleitungen & Hilfe',
        ];
        // Kompakte 1-Zeilen-Kontextleiste (ohne doppelte 9-Pill-Leiste unter dem Navigationsmenü!)
        $tabBar = '<div class="mnc-vid-ctxbar">'
            . '<div class="mnc-vid-ctxcur">Aktive Ansicht: <strong>' . $e($tabsDef[$tab] ?? 'Videos verwalten') . '</strong></div>'
            . '<div class="mnc-vid-ctxlinks">'
            . '<a href="index.php?route=video-library&amp;tab=videos"' . ($tab === 'videos' ? ' class="is-active"' : '') . '>Videos verwalten (' . $cntAll . ')</a>'
            . '<a href="index.php?route=video-library&amp;tab=playlists"' . ($tab === 'playlists' ? ' class="is-active"' : '') . '>Playlisten (' . $cntPl . ')</a>'
            . '<a href="index.php?route=video-library&amp;tab=comments"' . ($tab === 'comments' ? ' class="is-active"' : '') . '>Kommentare (' . $cntCom . ')</a>'
            . '<a href="index.php?route=video-library&amp;tab=help&amp;checksystem=1#mnc-sys-check"' . ($tab === 'help' ? ' class="is-active"' : '') . '>Systemcheck &amp; Hilfe</a>'
            . '</div></div>';

        $body = '';

        // ---------------------------------------------------------------------
        // TAB 1–3: VIDEOS / EINSENDUNGEN / DEFEKTE
        // ---------------------------------------------------------------------
        if (in_array($tab, ['videos', 'submitted', 'broken'], true)) {
            $editId = max(0, $request->getInt('edit', 0));
            $showNew = $request->getInt('new', 0) === 1;
            $ev = ($editId > 0) ? $db->fetchOne("SELECT * FROM {$tVids} WHERE id = ?", [$editId]) : null;

            if ($ev !== null || $showNew || ($tab === 'videos' && $cntAll === 0)) {
                $nextSort = (int)($db->fetchValue("SELECT COALESCE(MAX(sorting), 0) FROM {$tVids}") ?? 0) + 1;
                $v = $ev ?? [
                    'id' => 0, 'title' => '', 'category' => $allCats[0]['name'] ?? 'Allgemein',
                    'provider' => 'youtube', 'video_ref' => '', 'thumb_file' => '', 'description' => '',
                    'keywords' => '', 'author_id' => $app->auth()->id(), 'sorting' => $nextSort,
                    'is_active' => 1, 'fsk' => 0, 'allow_embed' => 1, 'created_at' => time(), 'publish_at' => time(),
                ];
                $crTs = !empty($v['created_at']) ? (int)$v['created_at'] : time();
                $pubTs = !empty($v['publish_at']) ? (int)$v['publish_at'] : $crTs;

                $catOpts = '';
                $seenCat = false;
                foreach ($allCats as $c) {
                    $sel = ((string)$c['name'] === (string)$v['category']) ? ' selected' : '';
                    if ($sel !== '') {
                        $seenCat = true;
                    }
                    $catOpts .= '<option value="' . $e((string)$c['name']) . '"' . $sel . '>' . $e((string)$c['name']) . '</option>';
                }
                if (!$seenCat) {
                    $catOpts = '<option value="' . $e((string)$v['category']) . '" selected>' . $e((string)$v['category']) . '</option>' . $catOpts;
                }

                $coreOpts = '';
                foreach ($allCores as $co) {
                    $pt = strtolower((string)$co['provider_type']);
                    $sel = ($pt === strtolower((string)$v['provider'])) ? ' selected' : '';
                    $coreOpts .= '<option value="' . $e($pt) . '"' . $sel . '>' . $e((string)$co['core_key']) . ' (' . $e((string)$co['label']) . ')</option>';
                }

                $srvVideos = VideoService::listServerFiles((string)$cfg['media_path'], ['mp4', 'webm']);
                $srvVidOpts = '<option value="">Auswählen</option>';
                foreach ($srvVideos as $sf) {
                    $sel = ($sf === (string)$v['video_ref'] || basename($sf) === (string)$v['video_ref']) ? ' selected' : '';
                    $inSub = str_contains($sf, '/') ? ' style="color:#15803d;font-weight:600;"' : '';
                    $srvVidOpts .= '<option value="' . $e($sf) . '"' . $sel . $inSub . '>' . $e($sf) . '</option>';
                }
                $srvMusic = VideoService::listServerFiles((string)$cfg['music_path'], ['mp3', 'm4a']);
                $srvMusOpts = '<option value="">Auswählen</option>';
                foreach ($srvMusic as $sf) {
                    $sel = ($sf === (string)$v['video_ref'] || basename($sf) === (string)$v['video_ref']) ? ' selected' : '';
                    $srvMusOpts .= '<option value="' . $e($sf) . '"' . $sel . '>' . $e($sf) . '</option>';
                }
                $srvThumbs = VideoService::listServerFiles((string)$cfg['thumbs_path'], ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                $srvThOpts = '<option value="">Auswählen</option>';
                foreach ($srvThumbs as $sf) {
                    $sel = ($sf === (string)$v['thumb_file'] || basename($sf) === (string)$v['thumb_file']) ? ' selected' : '';
                    $srvThOpts .= '<option value="' . $e($sf) . '"' . $sel . '>' . $e($sf) . '</option>';
                }

                $fskVal = (int)($v['fsk'] ?? 0);
                $fskOpts = [
                    0  => ['Keine Altersbeschränkung', '#64748b', '0'],
                    6  => ['Ab 6 Jahren',  '#eab308', '6'],
                    12 => ['Ab 12 Jahren', '#16a34a', '12'],
                    16 => ['Ab 16 Jahren', '#2563eb', '16'],
                    18 => ['Ab 18 Jahren', '#dc2626', '18'],
                ];
                $fskHtml = '<div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;">';
                foreach ($fskOpts as $fv => [$flbl, $fcol, $fnum]) {
                    $badge = $fv > 0
                        ? '<span style="display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:4px;background:' . $fcol . ';color:#fff;font-size:10px;font-weight:800;margin:0 4px;">' . $fnum . '</span>'
                        : '';
                    $fskHtml .= '<label style="display:inline-flex;align-items:center;cursor:pointer;font-size:0.84rem;"><input type="radio" name="fsk" value="' . $fv . '"' . ($fskVal === $fv ? ' checked' : '') . '> ' . $badge . $flbl . '</label>';
                }
                $fskHtml .= '</div>';

                $body .= '<form method="post" action="index.php?route=video-library&amp;tab=' . $tab . '" enctype="multipart/form-data" style="margin-bottom:16px;">'
                    . $csrf . '<input type="hidden" name="vid_action" value="' . ((int)$v['id'] > 0 ? 'save_video' : 'create') . '"><input type="hidden" name="id" value="' . (int)$v['id'] . '">'
                    . '<div class="mnc-card" style="margin-bottom:12px;">'
                    . '<div class="mnc-card-head"><span>' . ((int)$v['id'] > 0 ? 'Video #' . (int)$v['id'] . ' bearbeiten' : 'Video hinzufügen') . '</span>'
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=' . $tab . '">Abbrechen</a></div>'
                    . '<table class="mnc-table"><tbody>'
                    . $rowCfg('Sortierungsnummer', 'Geben Sie hier die Videoreihenfolge-Nummer an (aufsteigend ab 0).', '<input type="number" name="sorting" value="' . (int)$v['sorting'] . '" style="width:96px;">')
                    . $rowCfg('Autor-ID', 'Benutzer-ID des Verfassers.', '<input type="number" name="author_id" value="' . (int)($v['author_id'] ?: $app->auth()->id()) . '" style="width:96px;">')
                    . $rowCfg('Video Kategorie', 'Wählen Sie hier die Kategorie aus.', '<select name="category" style="min-width:260px;max-width:460px;width:100%;">' . $catOpts . '</select>')
                    . $rowCfg('Erstellungszeit', 'Angabe in der Form TT.MM.JJJJ SS:MM.', '<div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap;"><input type="number" name="cr_d" value="' . date('d', $crTs) . '" min="1" max="31" style="width:52px;"><input type="number" name="cr_m" value="' . date('m', $crTs) . '" min="1" max="12" style="width:52px;"><input type="number" name="cr_y" value="' . date('Y', $crTs) . '" min="2000" max="2099" style="width:72px;"> &nbsp; <input type="number" name="cr_h" value="' . date('H', $crTs) . '" min="0" max="23" style="width:52px;"> : <input type="number" name="cr_i" value="' . date('i', $crTs) . '" min="0" max="59" style="width:52px;"></div>')
                    . $rowCfg('Gültigkeitszeitpunkt', 'Zeitpunkt, ab dem der Inhalt verfügbar ist (TT.MM.JJJJ SS:MM).', '<div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap;"><input type="number" name="pub_d" value="' . date('d', $pubTs) . '" min="1" max="31" style="width:52px;"><input type="number" name="pub_m" value="' . date('m', $pubTs) . '" min="1" max="12" style="width:52px;"><input type="number" name="pub_y" value="' . date('Y', $pubTs) . '" min="2000" max="2099" style="width:72px;"> &nbsp; <input type="number" name="pub_h" value="' . date('H', $pubTs) . '" min="0" max="23" style="width:52px;"> : <input type="number" name="pub_i" value="' . date('i', $pubTs) . '" min="0" max="59" style="width:52px;"></div>')
                    . $rowCfg('Video Name *', 'Geben Sie hier den Namen für das Video ein, der auf Ihrer Seite angezeigt werden soll.', '<input type="text" name="title" value="' . $e((string)$v['title']) . '" required style="width:100%;max-width:560px;">')
                    . $rowCfg('Video Beschreibung', 'Fügen Sie hier Ihre Beschreibung zu dem Video ein (BBCode möglich).', '<textarea name="description" rows="5" data-mnc-bbcode="1" style="width:100%;max-width:620px;">' . $e((string)$v['description']) . '</textarea>')
                    . $rowCfg('Video Schlüsselwörter', 'Kommagetrennte Suchbegriffe / Tags für die Videosuche.', '<textarea name="keywords" rows="2" style="width:100%;max-width:560px;">' . $e((string)$v['keywords']) . '</textarea>')
                    . '</tbody></table></div>'

                    . '<div class="mnc-card" style="margin-bottom:12px;">'
                    . '<div class="mnc-card-head">Wichtige Angaben</div>'
                    . '<div style="padding:10px 14px;background:var(--mnc-acp-surface-soft,#f0fdf4);border-bottom:1px solid var(--mnc-border);font-size:0.8rem;color:var(--mnc-acp-th-text,#14532d);line-height:1.45;">'
                    . '<strong>Hinweis:</strong> Sie können Unterverzeichnisse in <strong style="color:#dc2626;">media, thumbs, music</strong> anlegen – Dateien in Unterordnern werden farblich hervorgehoben. Außerdem können Sie direkt eine neue MP4-/WebM-Datei oder ein Vorschaubild hochladen.'
                    . '</div>'
                    . '<table class="mnc-table"><tbody>'
                    . $rowCfg('Video Type', 'Wählen Sie den Video-Anbieter / Core aus.', '<select name="provider_hint" style="min-width:260px;max-width:460px;width:100%;">' . $coreOpts . '</select>')
                    . $rowCfg('Video Link', 'Geben Sie die Video-URL, YouTube-ID oder den Dateinamen an. <a href="index.php?route=video-library&amp;tab=help&amp;ex=1#mnc-help-ex">BSP: Siehe hier</a>', '<input type="text" name="source_url" value="' . $e((string)$v['video_ref']) . '" placeholder="https://youtu.be/... oder dateiname.mp4" style="width:100%;max-width:560px;">')
                    . $rowCfg('Video Datei vom Server', 'Wählen Sie eine vorhandene Datei aus <code>' . $e((string)$cfg['media_path']) . '</code> (' . count($srvVideos) . ' Dateien) oder laden Sie eine neue MP4/WebM hoch.', '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;"><select name="server_video" style="min-width:260px;max-width:420px;">' . $srvVidOpts . '</select><input type="file" name="video_file" accept="video/mp4,video/webm"></div>')
                    . $rowCfg('Musik Datei vom Server', 'Wählen Sie eine Audiodatei aus <code>' . $e((string)$cfg['music_path']) . '</code> (' . count($srvMusic) . ' Dateien).', '<select name="server_music" style="min-width:260px;max-width:420px;">' . $srvMusOpts . '</select>')
                    . $rowCfg('Vorschaubild vom Server', 'Wählen Sie ein Vorschaubild aus <code>' . $e((string)$cfg['thumbs_path']) . '</code> (' . count($srvThumbs) . ' Bilder) oder laden Sie eines hoch.', '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;"><select name="server_thumb" style="min-width:240px;max-width:340px;">' . $srvThOpts . '</select><input type="text" name="thumb_file" value="' . $e((string)$v['thumb_file']) . '" placeholder="oder Dateiname..." style="width:160px;"><input type="file" name="thumb_upload" accept="image/jpeg,image/png,image/gif,image/webp"></div>')
                    . $rowCfg('Video HD Optionen', 'Automatische Erkennung zusätzlicher <code>_HD.mp4</code> / <code>_HD.webm</code> Dateien im Medienordner.', '<span class="mnc-muted" style="font-size:0.82rem;">' . (VideoService::resolveHdMediaUrl($v, $cfg) !== '' ? '<strong style="color:#16a34a;">HD-Version erkannt!</strong>' : 'Kein _HD-Video im Ordner gefunden (optional <code>&lt;name&gt;_HD.mp4</code> ablegen)') . '</span>')
                    . '</tbody></table></div>'

                    . '<div class="mnc-card" style="margin-bottom:12px;">'
                    . '<div class="mnc-card-head">Video Optionen</div>'
                    . '<table class="mnc-table"><tbody>'
                    . $rowCfg('Einbettungscode anzeigen', 'Legt fest, ob URL und Forum-BBCode beim Video angezeigt werden dürfen.', '<select name="allow_embed" size="2" style="min-width:240px;"><option value="0"' . (empty($v['allow_embed']) ? ' selected' : '') . '>Verstecken</option><option value="1"' . (!empty($v['allow_embed']) ? ' selected' : '') . '>Anzeigen</option></select>')
                    . $rowCfg('Altersfreigabe', 'Legt fest, wie alt man sein muss, um das Video ansehen zu dürfen.', $fskHtml)
                    . $rowCfg('Freigabe (Aktiv)', 'Legt fest, ob das Video sofort öffentlich auf der Webseite sichtbar ist.', $ynRad('is_active', $v['is_active']))
                    . ((int)$v['id'] > 0
                        ? $rowCfg(
                            'Zusatz-Optionen (Bearbeiten)',
                            'Setzt beim Speichern wahlweise Zeitstempel, Aufrufe/Downloads oder alle Bewertungen zurück.',
                            '<div style="display:flex;flex-direction:column;gap:6px;font-size:0.84rem;">'
                            . '<label style="cursor:pointer;"><input type="checkbox" name="timereset" value="1"> <strong>Zeit aktualisieren</strong> (setzt Erstellungs- &amp; Veröffentlichungszeit auf jetzt)</label>'
                            . '<label style="cursor:pointer;"><input type="checkbox" name="counterreset" value="1"> <strong>Zähler zurücksetzen</strong> (Aufrufe: ' . (int)($v['views'] ?? 0) . ', Downloads: ' . (int)($v['downloads'] ?? 0) . ' &rarr; 0)</label>'
                            . '<label style="cursor:pointer;"><input type="checkbox" name="votereset" value="1"> <strong>Bewertung zurücksetzen</strong> (löscht alle Stimmen dieses Videos)</label>'
                            . '</div>'
                        )
                        . $rowCfg(
                            'Einsender / Uploader-IP',
                            'Protokollierte IP-Adresse &amp; E-Mail bei Benutzer-Einsendungen.',
                            '<span style="font-family:Consolas,monospace;font-size:0.82rem;">IP: <strong>' . $e((string)(($v['submit_ip'] ?? '') !== '' ? $v['submit_ip'] : '–')) . '</strong>'
                            . ((string)($v['submit_email'] ?? '') !== '' ? (' &nbsp;|&nbsp; E-Mail: <strong>' . $e((string)$v['submit_email']) . '</strong>') : '')
                            . '</span>'
                        )
                        : '')
                    . '</tbody></table>'
                    . '<div style="padding:10px 14px;display:flex;gap:8px;justify-content:center;border-top:1px solid var(--mnc-border);background:var(--mnc-surface-alt);">'
                    . '<button type="submit" class="mnc-btn mnc-btn-primary">' . ((int)$v['id'] > 0 ? 'Änderungen speichern' : 'Video eintragen') . '</button>'
                    . '<a class="mnc-btn" href="index.php?route=video-library&amp;tab=' . $tab . '">Abbrechen</a></div></div>'
                    . '</form>';
            }

            $fOrder = strtolower(trim($request->getString('order', 'id')));
            $fDir = strtolower(trim($request->getString('dir', 'desc'))) === 'asc' ? 'ASC' : 'DESC';
            $perPage = in_array($request->getInt('list', 20), [20, 50, 100], true) ? $request->getInt('list', 20) : 20;
            $page = max(1, $request->getInt('page', 1));

            $orderSql = match ($fOrder) {
                'videoname' => 'title ' . $fDir . ', id DESC',
                'views'     => 'views ' . $fDir . ', id DESC',
                'downloads' => 'downloads ' . $fDir . ', id DESC',
                'comments'  => 'comments_count ' . $fDir . ', id DESC',
                'sorting'   => 'sorting ' . $fDir . ', id DESC',
                'active'    => 'is_active ' . $fDir . ', id DESC',
                default     => 'id DESC',
            };

            $where = [];
            $params = [];
            if ($tab === 'submitted') {
                $where[] = 'is_submitted = 1';
            } elseif ($tab === 'broken') {
                $where[] = 'is_broken = 1';
            } else {
                $where[] = 'is_submitted = 0';
            }
            if ($fCat !== '') {
                $where[] = 'category = ?';
                $params[] = $fCat;
            }
            if ($fUid > 0) {
                $where[] = 'author_id = ?';
                $params[] = $fUid;
            }
            if ($fQ !== '') {
                $where[] = '(title LIKE ? OR description LIKE ? OR video_ref LIKE ?)';
                $lk = '%' . $fQ . '%';
                $params[] = $lk;
                $params[] = $lk;
                $params[] = $lk;
            }
            $wSql = implode(' AND ', $where);
            $total = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tVids} WHERE {$wSql}", $params) ?? 0);
            $tPages = max(1, (int)ceil($total / $perPage));
            if ($page > $tPages) {
                $page = $tPages;
            }
            $offset = ($page - 1) * $perPage;
            $rowsData = $db->fetchAll("SELECT * FROM {$tVids} WHERE {$wSql} ORDER BY {$orderSql} LIMIT {$perPage} OFFSET {$offset}", $params);

            $uMap = VideoService::loadUserMap($app, array_values(array_filter(array_map(static fn(array $r): int => (int)$r['author_id'], $rowsData))));

            $baseSortUrl = 'index.php?route=video-library&amp;tab=' . $tab . '&amp;fcat=' . rawurlencode($fCat) . '&amp;fuid=' . $fUid . '&amp;fq=' . rawurlencode($fQ) . '&amp;list=' . $perPage;
            $sortLink = static function (string $col, string $lbl) use ($baseSortUrl, $fOrder, $fDir): string {
                $nextDir = ($fOrder === $col && $fDir === 'DESC') ? 'asc' : 'desc';
                $arrow = $fOrder === $col ? ($fDir === 'ASC' ? ' &#9650;' : ' &#9660;') : '';
                return '<a href="' . $baseSortUrl . '&amp;order=' . $col . '&amp;dir=' . $nextDir . '">' . $lbl . $arrow . '</a>';
            };

            $pagerLinks = [];
            $buPg = $baseSortUrl . '&amp;order=' . rawurlencode($fOrder) . '&amp;dir=' . strtolower($fDir);
            for ($pg = 1; $pg <= $tPages; $pg++) {
                $pagerLinks[] = ($pg === $page) ? ('<strong>(' . $pg . ')</strong>') : ('<a href="' . $buPg . '&amp;page=' . $pg . '">' . $pg . '</a>');
            }
            $perLinks = [];
            foreach ([20, 50, 100] as $plv) {
                $perLinks[] = ($perPage === $plv)
                    ? ('<strong>' . $plv . '</strong>')
                    : ('<a href="index.php?route=video-library&amp;tab=' . $tab . '&amp;fcat=' . rawurlencode($fCat) . '&amp;fuid=' . $fUid . '&amp;fq=' . rawurlencode($fQ) . '&amp;list=' . $plv . '">' . $plv . '</a>');
            }
            $toolbar = '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;font-size:0.83rem;">'
                . '<div><strong>Seiten (' . $tPages . '):</strong> ' . implode(' ', $pagerLinks) . ($page < $tPages ? (' <a href="' . $buPg . '&amp;page=' . ($page + 1) . '">weiter &gt;</a>') : '') . '</div>'
                . '<div>Anzahl Ergebnisse pro Seite: ' . implode(' | ', $perLinks) . '</div>'
                . '</div>';

            $trs = '';
            $rowForms = '';
            foreach ($rowsData as $v) {
                $vid = (int)$v['id'];
                $act = (int)$v['is_active'] === 1;
                $thCell = self::renderAcpThumbCell($v, $cfg, $e);
                $bbTag = (string)$v['provider'] === 'local'
                    ? ('[StreamMP4]' . (string)$v['video_ref'] . '[/StreamMP4]')
                    : ('[' . ucfirst((string)$v['provider']) . ']' . (string)$v['video_ref'] . '[/' . ucfirst((string)$v['provider']) . ']');
                $lnkCode = '[URL=index.php?route=videos&id=' . $vid . ']' . str_replace(['"', "'"], '', (string)$v['title']) . '[/URL]';
                $avg = (int)$v['vote_all_cnt'] > 0 ? number_format((int)$v['vote_all_sum'] / (int)$v['vote_all_cnt'], 2, '.', '') : '0.00';
                $createdStr = !empty($v['created_at']) ? date('d.m.Y - H:i', (int)$v['created_at']) : '–';
                $pubTs = !empty($v['publish_at']) ? (int)$v['publish_at'] : (int)$v['created_at'];
                $pubStr = $pubTs > 0 ? date('d.m.Y - H:i', $pubTs) : '–';
                $vName = (string)$v['title'];
                $vShort = mb_strlen($vName) > 48 ? (mb_substr($vName, 0, 46) . '..') : $vName;
                $brkNote = !empty($v['is_broken'])
                    ? '<div style="color:#dc2626;font-size:0.75rem;margin-top:2px;"><strong>Defekt:</strong> ' . $e((string)$v['broken_text']) . '</div>'
                    : '';
                $subInfo = ($tab === 'submitted' && !empty($v['submit_email']))
                    ? '<div class="mnc-muted" style="font-size:0.74rem;">E-Mail: ' . $e((string)$v['submit_email']) . '</div>'
                    : '';

                $trs .= '<tr onmouseover="var b=document.getElementById(\'mnc_vid_top_bb\');var l=document.getElementById(\'mnc_vid_top_lnk\');if(b)b.value=this.getAttribute(\'data-bb\');if(l)l.value=this.getAttribute(\'data-lnk\');" data-bb="' . $e($bbTag) . '" data-lnk="' . $e($lnkCode) . '">'
                    . '<td style="text-align:center;font-weight:600;">' . $vid . '</td>'
                    . '<td style="text-align:center;">' . (int)$v['sorting'] . '</td>'
                    . '<td style="text-align:center;">'
                    . '<button type="submit" form="mnc_vtog_' . $vid . '" class="mnc-ico-free-btn" title="' . ($act ? 'Freigegeben – klicken zum Sperren' : 'Gesperrt – klicken zum Freischalten') . '">' . ($act ? $icoOk : $icoNo) . '</button>'
                    . '</td>'
                    . '<td style="text-align:center;width:76px;">' . $thCell . '</td>'
                    . '<td><a href="../index.php?route=videos&amp;id=' . $vid . '" target="_blank" title="' . $e($vName) . '" style="font-weight:600;color:var(--mnc-text);text-decoration:none;">' . $e($vShort) . '</a>' . $brkNote . $subInfo . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;font-size:0.78rem;">' . $createdStr . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;font-size:0.78rem;">' . $pubStr . '</td>'
                    . '<td style="text-align:center;width:72px;">' . self::renderProviderLinkCell($v, $cfg, $e) . '</td>'
                    . '<td style="text-align:center;">' . $e((string)$v['category']) . '</td>'
                    . '<td style="text-align:center;">' . $avg . '</td>'
                    . '<td style="text-align:center;">' . (int)$v['views'] . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . (int)$v['downloads'] . ' mal</td>'
                    . '<td style="text-align:center;white-space:nowrap;"><a href="index.php?route=video-library&amp;tab=comments" title="Kommentare verwalten" style="text-decoration:none;color:var(--mnc-text);">' . (int)$v['comments_count'] . ' ' . Icons::svg('message-square', 13) . '</a></td>'
                    . '<td style="text-align:center;white-space:nowrap;"><span class="mnc-ico-free-grp">'
                    . '<a href="index.php?route=video-library&amp;tab=' . $tab . '&amp;edit=' . $vid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                    . (!empty($v['is_broken'])
                        ? '<button type="submit" form="mnc_vbrk_' . $vid . '" class="mnc-ico-free-btn" title="Defekt-Status zurücksetzen">' . $icoOk . '</button>'
                        : '')
                    . '</span></td>'
                    . '<td style="text-align:center;white-space:nowrap;"><span class="mnc-ico-free-grp">'
                    . '<button type="submit" form="mnc_vdel_' . $vid . '" class="mnc-ico-free-btn" onclick="return confirm(\'Video #' . $vid . ' wirklich löschen?\');" title="Löschen">' . $icoDel . '</button>'
                    . '<input type="checkbox" name="del_ids[]" value="' . $vid . '" title="Zum Sammel-Löschen markieren">'
                    . '</span></td></tr>';

                $rowForms .= '<form id="mnc_vtog_' . $vid . '" method="post" action="index.php?route=video-library&amp;tab=' . $tab . '" style="display:none;">' . $csrf
                    . '<input type="hidden" name="vid_action" value="toggle_video"><input type="hidden" name="id" value="' . $vid . '"><input type="hidden" name="new_active" value="' . ($act ? 0 : 1) . '"></form>'
                    . '<form id="mnc_vdel_' . $vid . '" method="post" action="index.php?route=video-library&amp;tab=' . $tab . '" style="display:none;">' . $csrf
                    . '<input type="hidden" name="vid_action" value="delete_video"><input type="hidden" name="id" value="' . $vid . '"></form>';
                if (!empty($v['is_broken'])) {
                    $rowForms .= '<form id="mnc_vbrk_' . $vid . '" method="post" action="index.php?route=video-library&amp;tab=broken" style="display:none;">' . $csrf
                        . '<input type="hidden" name="vid_action" value="clear_broken"><input type="hidden" name="id" value="' . $vid . '"></form>';
                }
            }
            if ($trs === '') {
                $trs = '<tr><td colspan="15" class="mnc-muted" style="text-align:center;padding:16px;">Keine Videos in dieser Ansicht.</td></tr>';
            }

            $bulkControls = '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
                . '<label style="font-size:0.82rem;cursor:pointer;display:inline-flex;align-items:center;gap:4px;"><input type="checkbox" id="mnc_vid_selall_foot" onclick="mncVidToggleAll(this.checked);"> Alle auswählen</label>'
                . '<span style="font-size:0.82rem;font-weight:600;">markierte:</span>'
                . '<select name="bulk_op" form="mnc_vid_bulk_frm" style="padding:4px 8px;font-size:0.82rem;">'
                . '<option value="del">löschen</option>'
                . '<option value="close">sperren</option>'
                . '<option value="free">freigeben</option>'
                . '</select>'
                . '<button type="submit" form="mnc_vid_bulk_frm" class="mnc-btn mnc-btn-primary mnc-btn-sm" onclick="var s=document.querySelector(\'select[name=bulk_op]\');if(s&&s.value===\'del\')return confirm(\'Alle markierten Videos wirklich löschen?\');return true;">OK</button>'
                . '</div>';

            $pager = '<div style="margin-top:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;font-size:0.83rem;">'
                . '<div>' . ($tPages > 1 ? ('<strong>Seiten (' . $tPages . '):</strong> ' . implode(' ', $pagerLinks) . ($page < $tPages ? (' <a href="' . $buPg . '&amp;page=' . ($page + 1) . '">weiter &gt;</a>') : '')) : '<span class="mnc-muted">Seite 1 von 1</span>') . '</div>'
                . $bulkControls . '</div>';

            $body .= $toolbar
                . '<form id="mnc_vid_bulk_frm" method="post" action="index.php?route=video-library&amp;tab=' . $tab . '">' . $csrf . '<input type="hidden" name="vid_action" value="bulk_action">'
                . '<div class="mnc-card"><div class="mnc-card-head"><span>' . $e($tabsDef[$tab]) . ' &ndash; ' . $total . ' Einträge</span></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
                . '<th style="text-align:center;">ID</th>'
                . '<th style="text-align:center;">' . $sortLink('sorting', 'S-ID') . '</th>'
                . '<th style="text-align:center;">' . $sortLink('active', 'Aktiv') . '</th>'
                . '<th style="text-align:center;">Vorschau</th>'
                . '<th>' . $sortLink('videoname', 'Video Name') . '</th>'
                . '<th style="text-align:center;">Erstellt</th>'
                . '<th style="text-align:center;">Veröffentlicht</th>'
                . '<th style="text-align:center;">Video Link</th>'
                . '<th style="text-align:center;">Kategorie</th>'
                . '<th style="text-align:center;">Bewertung</th>'
                . '<th style="text-align:center;">' . $sortLink('views', 'Aufrufe') . '</th>'
                . '<th style="text-align:center;">' . $sortLink('downloads', 'DL') . '</th>'
                . '<th style="text-align:center;">' . $sortLink('comments', "C's") . '</th>'
                . '<th style="text-align:center;">Bearbeiten</th>'
                . '<th style="text-align:center;white-space:nowrap;">Löschen <input type="checkbox" id="mnc_vid_selall_head" onclick="mncVidToggleAll(this.checked);" title="Alle auswählen" style="vertical-align:middle;margin-left:3px;"></th>'
                . '</tr></thead><tbody>' . $trs . '</tbody></table></div></div></form>' . $rowForms . $pager;
        }

        // ---------------------------------------------------------------------
        // TAB 4: KATEGORIEN
        // ---------------------------------------------------------------------
        elseif ($tab === 'cats') {
            $editCat = max(0, $request->getInt('editcat', 0));
            $ec = $editCat > 0 ? $db->fetchOne("SELECT * FROM {$tCats} WHERE id = ?", [$editCat]) : null;
            $cForm = $ec ?? ['id' => 0, 'name' => '', 'min_role' => 'guest', 'sorting' => count($allCats) + 1, 'teaser_image' => '', 'allow_submit' => 1];

            $body .= '<div class="mnc-card" style="margin-bottom:14px;">'
                . '<div class="mnc-card-head"><span>' . ((int)$cForm['id'] > 0 ? 'Kategorie #' . (int)$cForm['id'] . ' bearbeiten' : 'Neue Video-Kategorie anlegen') . '</span></div>'
                . '<form method="post" action="index.php?route=video-library&amp;tab=cats" enctype="multipart/form-data">'
                . $csrf . '<input type="hidden" name="vid_action" value="save_cat"><input type="hidden" name="cat_id" value="' . (int)$cForm['id'] . '">'
                . '<table class="mnc-table"><tbody>'
                . '<tr><td style="width:35%;">Name &amp; Position</td><td><input type="text" name="cat_name" value="' . $e((string)$cForm['name']) . '" required style="width:260px;"> &nbsp; Pos.: <input type="number" name="sorting" value="' . (int)$cForm['sorting'] . '" style="width:72px;"></td></tr>'
                . '<tr><td>Leserecht &amp; Einsenden erlauben</td><td><select name="min_role">' . VideoService::renderRoleOptions($app, (string)$cForm['min_role']) . '</select> &nbsp; Einsenden: ' . $ynSel('allow_submit', $cForm['allow_submit']) . '</td></tr>'
                . '<tr><td>Kategorie-Teaser-Bild</td><td style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;"><input type="text" name="teaser_image" value="' . $e((string)$cForm['teaser_image']) . '" placeholder="datei.png" style="width:200px;"><input type="file" name="teaser_upload" accept="image/jpeg,image/png,image/gif,image/webp"></td></tr>'
                . '</tbody></table>'
                . '<div style="padding:10px 12px;display:flex;gap:8px;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button>'
                . ((int)$cForm['id'] > 0 ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=cats">Abbrechen</a>' : '')
                . '</div></form></div>';

            $cntMap = [];
            foreach ($db->fetchAll("SELECT category, COUNT(*) AS cnt FROM {$tVids} GROUP BY category") as $cr) {
                $cntMap[(string)$cr['category']] = (int)$cr['cnt'];
            }
            $cRows = '';
            $hiddenDel = '';
            foreach ($allCats as $c) {
                $cid = (int)$c['id'];
                $tImg = (string)$c['teaser_image'] !== ''
                    ? '<img src="../' . $e((string)$cfg['cats_path'] . rawurlencode((string)$c['teaser_image'])) . '" alt="" style="max-width:44px;max-height:36px;border-radius:3px;">'
                    : '–';
                $cRows .= '<tr>'
                    . '<td style="width:62px;text-align:center;">' . $tImg . '</td>'
                    . '<td><strong>' . $e((string)$c['name']) . '</strong></td>'
                    . '<td style="text-align:center;"><input type="number" name="cat_sort[' . $cid . ']" value="' . (int)$c['sorting'] . '" style="width:62px;text-align:center;"></td>'
                    . '<td style="text-align:center;"><strong>' . (int)($cntMap[(string)$c['name']] ?? 0) . '</strong></td>'
                    . '<td>' . $e(VideoService::roleLabel($app, (string)$c['min_role'])) . ' &middot; Einsenden: ' . (!empty($c['allow_submit']) ? 'Ja' : 'Nein') . '</td>'
                    . '<td style="text-align:center;"><span class="mnc-ico-free-grp">'
                    . '<a href="index.php?route=video-library&amp;tab=cats&amp;editcat=' . $cid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                    . '<button type="submit" form="mnc_vc_del_' . $cid . '" class="mnc-ico-free-btn" onclick="return confirm(\'Kategorie #' . $cid . ' löschen?\');" title="Löschen">' . $icoDel . '</button>'
                    . '</span></td></tr>';
                $hiddenDel .= '<form id="mnc_vc_del_' . $cid . '" method="post" action="index.php?route=video-library&amp;tab=cats" style="display:none;">'
                    . $csrf . '<input type="hidden" name="vid_action" value="delete_cat"><input type="hidden" name="cat_id" value="' . $cid . '"></form>';
            }
            $body .= '<form method="post" action="index.php?route=video-library&amp;tab=cats">' . $csrf . '<input type="hidden" name="vid_action" value="save_cat_sort">'
                . '<div class="mnc-card"><div class="mnc-card-head"><span>Vorhandene Kategorien (' . count($allCats) . ')</span><button type="submit" class="mnc-btn mnc-btn-sm">Sortierung speichern</button></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="text-align:center;">Icon</th><th>Kategorie</th><th style="text-align:center;">Pos.</th><th style="text-align:center;">Videos</th><th>Rechte</th><th style="text-align:center;">Aktionen</th></tr></thead><tbody>'
                . ($cRows !== '' ? $cRows : '<tr><td colspan="6" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine Kategorien vorhanden.</td></tr>')
                . '</tbody></table></div></div></form>' . $hiddenDel;
        }

        // ---------------------------------------------------------------------
        // TAB 5: CORE VERWALTUNG (ANBIETER / FORMATE / WERKSEINSTELLUNGEN)
        // ---------------------------------------------------------------------
        elseif ($tab === 'cores') {
            $editCore = max(0, $request->getInt('editcore', 0));
            $ec = $editCore > 0 ? $db->fetchOne("SELECT * FROM {$tCores} WHERE id = ?", [$editCore]) : null;
            $cForm = $ec ?? [
                'id' => 0, 'core_key' => '', 'label' => '', 'provider_type' => 'youtube',
                'embed_tpl' => '', 'portal_url' => '', 'bbcode_tag' => '', 'is_active' => 1, 'sorting' => count($allCores) + 1, 'extra_json' => '',
            ];
            $cExtra = VideoService::parseCoreExtra($cForm);

            $provTypes = [
                'youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'dailymotion' => 'Dailymotion', 'twitch' => 'Twitch',
                'local' => 'Lokal HTML5-Video (MP4/WebM)', 'audio' => 'Lokal HTML5-Audio (MP3/M4A)', 'playlist' => 'Playlist',
            ];
            $ptOpts = '';
            foreach ($provTypes as $pk => $pl) {
                $ptOpts .= '<option value="' . $pk . '"' . ((string)$cForm['provider_type'] === $pk ? ' selected' : '') . '>' . $e($pl) . '</option>';
            }
            $modeOpts = '';
            foreach (['html5' => 'HTML5 Player Modus', 'iframe' => 'Iframe Modus'] as $mk => $ml) {
                $modeOpts .= '<option value="' . $mk . '"' . ($cExtra['render_mode'] === $mk ? ' selected' : '') . '>' . $e($ml) . '</option>';
            }
            $bbMini = trim($cExtra['bb_mini_icon']);
            $bbMiniStatus = '';
            if ($bbMini !== '') {
                $absMini = VideoService::rootDir() . ltrim(str_replace('\\', '/', $bbMini), '/');
                $bbMiniStatus = (is_file($absMini) && !str_contains($bbMini, '..'))
                    ? '<div style="margin-top:4px;font-size:0.78rem;color:#16a34a;font-weight:700;">&#10004; Datei wurde gefunden</div>'
                    : '<div style="margin-top:4px;font-size:0.78rem;color:#dc2626;font-weight:700;">&#10006; Datei existiert nicht unter diesem Pfad</div>';
            }
            $logoPathVal = trim($cExtra['logo_path']);
            $logoStatus = '';
            if ($logoPathVal !== '') {
                $absLogo = VideoService::rootDir() . ltrim(str_replace('\\', '/', $logoPathVal), '/');
                $logoStatus = (is_file($absLogo) && !str_contains($logoPathVal, '..'))
                    ? '<div style="margin-top:4px;font-size:0.78rem;color:#16a34a;font-weight:700;">&#10004; Grafik gefunden</div>'
                    : '<div style="margin-top:4px;font-size:0.78rem;color:#dc2626;font-weight:700;">&#10006; Grafik nicht gefunden</div>';
            }

            $phList = ['{LINK}', '{SITE}', '{VIDEOSPACE}', '{MUSIKSPACE}', '{ID}'];
            $phBtnsEmbed = '';
            foreach ($phList as $ph) {
                $phBtnsEmbed .= '<button type="button" class="mnc-btn mnc-btn-sm" style="font-size:0.72rem;padding:2px 6px;" onclick="mncVidIns(\'mnc_core_emb\',\'' . $ph . '\');">' . $ph . '</button>';
            }

            $body .= '<div class="mnc-card" style="margin-bottom:14px;">'
                . '<div class="mnc-card-head"><span>' . ((int)$cForm['id'] > 0 ? 'Video-Core „' . $e((string)$cForm['core_key']) . '“ bearbeiten' : 'Neuen Video-Core erstellen / bearbeiten') . '</span>'
                . '<form method="post" action="index.php?route=video-library&amp;tab=cores" style="display:inline;margin:0;">' . $csrf . '<input type="hidden" name="vid_action" value="reset_cores">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm" onclick="return confirm(\'Alle Standard-HTML5-Cores auf Hersteller-Vorgaben zurücksetzen?\');">Hersteller-Vorgaben wiederherstellen</button></form></div>'
                . '<div style="padding:10px 14px;background:#fffbeb;border-bottom:1px solid var(--mnc-border);font-size:0.8rem;color:#78350f;display:flex;gap:10px;align-items:flex-start;">'
                . Icons::svg('alert-triangle', 22)
                . '<div><strong>Bitte beachten Sie:</strong> Änderungen an den Video-Cores wirken sich direkt auf die Darstellung im Video-Modul und bei Forum-BBCodes aus (z. B. <code>[Youtube]ID[/Youtube]</code> oder <code>[StreamMP4]datei.mp4[/StreamMP4]</code>). Mit <strong>Hersteller-Vorgaben wiederherstellen</strong> lassen sich alle Standard-HTML5-Cores jederzeit sauber reparieren.</div></div>'
                . '<form method="post" action="index.php?route=video-library&amp;tab=cores">' . $csrf . '<input type="hidden" name="vid_action" value="save_core"><input type="hidden" name="core_id" value="' . (int)$cForm['id'] . '">'
                . '<table class="mnc-table"><tbody>'
                . $rowCfg('Video CORE Name &amp; Bezeichnung', 'Core-Name ohne Leerzeichen (dient zugleich als BBCode-Tag, z. B. <code>Youtube</code>, <code>StreamMP4</code>).', '<input type="text" name="core_key" value="' . $e((string)$cForm['core_key']) . '" required style="width:160px;"> &nbsp; <input type="text" name="label" value="' . $e((string)$cForm['label']) . '" required style="width:280px;">')
                . $rowCfg('Anbieter-Typ &amp; Darstellungs-Modus', 'Ordnet den Anbieter zu und legt fest, ob der HTML5-Player oder ein Iframe-Embed genutzt wird.', '<select name="provider_type">' . $ptOpts . '</select> &nbsp; Modus: <select name="render_mode">' . $modeOpts . '</select>')
                . $rowCfg('BBCode-Tag / Aktiv / Sortierung', 'BBCode-Kürzel für Forum &amp; Beschreibung, Status sowie Sortierposition.', '<input type="text" name="bbcode_tag" value="' . $e((string)$cForm['bbcode_tag']) . '" style="width:130px;"> &nbsp; Aktiv: ' . $ynSel('is_active', $cForm['is_active']) . ' &nbsp; Pos.: <input type="number" name="sorting" value="' . (int)$cForm['sorting'] . '" style="width:62px;">')
                . $rowCfg('Logo Grafik Pfad', 'Optionaler relativer Pfad zu einer Anbieter-Logo-Grafik (z. B. <code>uploads/videos/cats/youtube.png</code>).', '<input type="text" name="logo_path" value="' . $e($cExtra['logo_path']) . '" placeholder="uploads/videos/cats/..." style="width:100%;max-width:540px;">' . $logoStatus)
                . $rowCfg('BB-Code Mini Grafik', 'Optionales Mini-Icon für die BB-Code-Auswahlleiste (prüft live, ob die Datei existiert).', '<input type="text" name="bb_mini_icon" value="' . $e($cExtra['bb_mini_icon']) . '" placeholder="assets/icons/..." style="width:100%;max-width:540px;">' . $bbMiniStatus)
                . $rowCfg('Embed- / Stream-Vorlage', 'Anklicken fügt den jeweiligen HTML5-Platzhalter direkt ein:<div style="margin-top:5px;display:flex;gap:4px;flex-wrap:wrap;">' . $phBtnsEmbed . '</div>', '<input id="mnc_core_emb" type="text" name="embed_tpl" value="' . $e((string)$cForm['embed_tpl']) . '" style="width:100%;max-width:540px;">')
                . $rowCfg('Portal-Link zum Videoeintrag', 'Verlinkung zum Original-Portal oder zur Detailseite. Platzhalter: <code>{LINK}</code> oder <code>{ID}</code>.', '<input type="text" name="portal_url" value="' . $e((string)$cForm['portal_url']) . '" style="width:100%;max-width:540px;">')
                . '</tbody></table>'
                . '<div style="padding:10px 12px;display:flex;gap:8px;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Core speichern</button>'
                . ((int)$cForm['id'] > 0 ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=cores">Abbrechen</a>' : '')
                . '</div></form></div>';

            $provCnt = [];
            foreach ($db->fetchAll("SELECT provider, COUNT(*) AS cnt FROM {$tVids} GROUP BY provider") as $pr) {
                $provCnt[(string)$pr['provider']] = (int)$pr['cnt'];
            }
            $coreRows = '';
            foreach ($allCores as $co) {
                $coid = (int)$co['id'];
                $pCnt = (int)($provCnt[(string)$co['provider_type']] ?? 0);
                $protBadge = !empty($co['is_protected']) ? '<span class="mnc-muted" style="font-size:0.74rem;">(Löschgeschützt)</span>' : '';
                $coreRows .= '<tr>'
                    . '<td><strong>' . $e((string)$co['core_key']) . '</strong> ' . $protBadge . '<div class="mnc-muted" style="font-size:0.78rem;">' . $e((string)$co['label']) . '</div></td>'
                    . '<td><code>[' . $e((string)$co['bbcode_tag']) . ']…[/' . $e((string)$co['bbcode_tag']) . ']</code></td>'
                    . '<td style="text-align:center;"><strong>' . $pCnt . '</strong></td>'
                    . '<td style="text-align:center;">' . (!empty($co['is_active']) ? $icoOk : $icoNo) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;"><span class="mnc-ico-free-grp">'
                    . '<a href="index.php?route=video-library&amp;tab=cores&amp;editcore=' . $coid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                    . (empty($co['is_protected'])
                        ? '<form method="post" action="index.php?route=video-library&amp;tab=cores" style="display:inline;">' . $csrf . '<input type="hidden" name="vid_action" value="delete_core"><input type="hidden" name="core_id" value="' . $coid . '"><button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Video-Core wirklich löschen?\');" title="Löschen">' . $icoDel . '</button></form>'
                        : '')
                    . '</span></td></tr>';
            }
            $body .= '<div class="mnc-card"><div class="mnc-card-head"><span>Installierte HTML5 Video- &amp; Audio-Cores (' . count($allCores) . ')</span></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th>Core / Bezeichnung</th><th>BBCode</th><th style="text-align:center;">Videos</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Aktionen</th></tr></thead><tbody>'
                . $coreRows . '</tbody></table></div></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 6: PLAYLISTEN (INKL. SORTIERUNG, LEEREN & DUPLIKAT-PRÜFUNG)
        // ---------------------------------------------------------------------
        elseif ($tab === 'playlists') {
            $pls = $db->fetchAll("SELECT p.*, (SELECT COUNT(*) FROM {$tPlI} i WHERE i.playlist_id = p.id) AS cnt FROM {$tPl} p ORDER BY p.name ASC");
            $selPl = max(0, $request->getInt('pl', (int)($pls[0]['id'] ?? 0)));

            $body .= '<div class="mnc-card" style="margin-bottom:14px;"><div class="mnc-card-head">Neue Playlist erstellen</div>'
                . '<form method="post" action="index.php?route=video-library&amp;tab=playlists" style="padding:12px;display:flex;gap:8px;flex-wrap:wrap;">'
                . $csrf . '<input type="hidden" name="vid_action" value="create_playlist">'
                . '<input type="text" name="pl_name" placeholder="Playlist-Name..." required style="min-width:240px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Playlist anlegen</button></form></div>';

            $selPlName = '';
            $plRows = '';
            foreach ($pls as $p) {
                $pid = (int)$p['id'];
                if ($pid === $selPl) {
                    $selPlName = (string)$p['name'];
                }
                $rowBg = $pid === $selPl ? ' style="background:var(--mnc-surface-alt);"' : '';
                $plRows .= '<tr' . $rowBg . '><td><a href="index.php?route=video-library&amp;tab=playlists&amp;pl=' . $pid . '"><strong>' . $e((string)$p['name']) . '</strong>' . ($pid === $selPl ? ' <span class="mnc-muted" style="font-size:0.76rem;">(ausgewählt)</span>' : '') . '</a></td>'
                    . '<td style="text-align:center;">' . (int)$p['cnt'] . ' Videos</td>'
                    . '<td style="text-align:center;white-space:nowrap;">'
                    . '<form method="post" action="index.php?route=video-library&amp;tab=playlists" style="display:inline;margin-right:6px;">' . $csrf
                    . '<input type="hidden" name="vid_action" value="clear_playlist"><input type="hidden" name="pl_id" value="' . $pid . '">'
                    . '<button type="submit" class="mnc-btn mnc-btn-sm" onclick="return confirm(\'Alle Videos aus dieser Playlist entfernen?\');">Leeren</button></form>'
                    . '<form method="post" action="index.php?route=video-library&amp;tab=playlists" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="vid_action" value="delete_playlist"><input type="hidden" name="pl_id" value="' . $pid . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Playlist wirklich löschen?\');" title="Löschen">' . $icoDel . '</button></form></td></tr>';
            }
            $body .= '<div class="mnc-card" style="margin-bottom:14px;"><div class="mnc-card-head">Playlisten (' . count($pls) . ')</div>'
                . '<table class="mnc-table"><thead><tr><th>Playlist</th><th style="text-align:center;">Einträge</th><th style="text-align:center;">Aktionen</th></tr></thead><tbody>'
                . ($plRows !== '' ? $plRows : '<tr><td colspan="3" class="mnc-muted" style="text-align:center;padding:14px;">Keine Playlisten vorhanden.</td></tr>')
                . '</tbody></table></div>';

            if ($selPl > 0) {
                $items = $db->fetchAll(
                    "SELECT i.id AS item_id, i.sorting AS item_sort, v.id AS vid, v.title, v.category, v.provider, v.video_ref, v.thumb_file
                     FROM {$tPlI} i INNER JOIN {$tVids} v ON v.id = i.video_id
                     WHERE i.playlist_id = ? ORDER BY i.sorting ASC, i.id ASC",
                    [$selPl]
                );
                $inPl = array_map(static fn(array $r): int => (int)$r['vid'], $items);
                $allVids = $db->fetchAll("SELECT id, title, category FROM {$tVids} WHERE is_active = 1 ORDER BY title ASC LIMIT 400");
                $vOpts = '';
                foreach ($allVids as $av) {
                    $already = in_array((int)$av['id'], $inPl, true) ? ' [bereits enthalten]' : '';
                    $vOpts .= '<option value="' . (int)$av['id'] . '">#' . (int)$av['id'] . ' – ' . $e((string)$av['title']) . ' (' . $e((string)$av['category']) . ')' . $already . '</option>';
                }
                $itRows = '';
                $delForms = '';
                foreach ($items as $it) {
                    $iid = (int)$it['item_id'];
                    $vid = (int)$it['vid'];
                    $thCell = self::renderAcpThumbCell($it, $cfg, $e);
                    $itRows .= '<tr>'
                        . '<td style="width:74px;text-align:center;"><input type="number" name="item_sort[' . $iid . ']" value="' . (int)$it['item_sort'] . '" style="width:60px;text-align:center;"></td>'
                        . '<td style="width:82px;text-align:center;">' . $thCell . '</td>'
                        . '<td><a href="../index.php?route=videos&amp;id=' . $vid . '" target="_blank"><strong>' . $e((string)$it['title']) . '</strong></a> <span class="mnc-muted">(' . $e((string)$it['category']) . ' · ' . $e(strtoupper((string)$it['provider'])) . ')</span></td>'
                        . '<td style="text-align:center;white-space:nowrap;"><span class="mnc-ico-free-grp">'
                        . '<a href="../index.php?route=videos&amp;id=' . $vid . '" target="_blank" class="mnc-ico-free-btn" title="Video ansehen">' . $icoEye . '</a>'
                        . '<button type="submit" form="mnc_pl_del_' . $iid . '" class="mnc-ico-free-btn" title="Entfernen">' . $icoDel . '</button>'
                        . '</span></td></tr>';
                    $delForms .= '<form id="mnc_pl_del_' . $iid . '" method="post" action="index.php?route=video-library&amp;tab=playlists&amp;pl=' . $selPl . '" style="display:none;">'
                        . $csrf . '<input type="hidden" name="vid_action" value="del_pl_item"><input type="hidden" name="pl_id" value="' . $selPl . '"><input type="hidden" name="item_id" value="' . $iid . '"></form>';
                }
                $plHeadLabel = $selPlName !== '' ? ('Videos in Playlist „' . $e($selPlName) . '“ (#' . $selPl . ')') : ('Videos in ausgewählter Playlist (#' . $selPl . ')');
                $body .= '<div class="mnc-card"><div class="mnc-card-head"><span>' . $plHeadLabel . '</span>'
                    . ($items !== [] ? '<button type="submit" form="mnc_pl_sort_frm" class="mnc-btn mnc-btn-sm">Reihenfolge speichern</button>' : '') . '</div>'
                    . '<form method="post" action="index.php?route=video-library&amp;tab=playlists&amp;pl=' . $selPl . '" style="padding:10px 12px;display:flex;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--mnc-border);">'
                    . $csrf . '<input type="hidden" name="vid_action" value="add_pl_item"><input type="hidden" name="pl_id" value="' . $selPl . '">'
                    . '<select name="video_id" style="flex:1;min-width:240px;">' . $vOpts . '</select>'
                    . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">+ Video hinzufügen</button></form>'
                    . '<form id="mnc_pl_sort_frm" method="post" action="index.php?route=video-library&amp;tab=playlists&amp;pl=' . $selPl . '">'
                    . $csrf . '<input type="hidden" name="vid_action" value="save_pl_sort"><input type="hidden" name="pl_id" value="' . $selPl . '">'
                    . '<table class="mnc-table"><thead><tr><th style="text-align:center;">Pos.</th><th style="text-align:center;">Vorschau</th><th>Video</th><th style="text-align:center;">Aktionen</th></tr></thead><tbody>'
                    . ($itRows !== '' ? $itRows : '<tr><td colspan="4" class="mnc-muted" style="text-align:center;padding:12px;">Noch keine Videos in dieser Playlist.</td></tr>')
                    . '</tbody></table></form></div>' . $delForms;
            }
        }

        // ---------------------------------------------------------------------
        // TAB 7: KOMMENTARE
        // ---------------------------------------------------------------------
        elseif ($tab === 'comments') {
            $editCm = max(0, $request->getInt('editcomm', 0));
            if ($editCm > 0) {
                $ec = $db->fetchOne("SELECT * FROM {$tComm} WHERE id = ?", [$editCm]);
                if ($ec !== null) {
                    $body .= '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Kommentar #' . $editCm . ' bearbeiten</div>'
                        . '<form method="post" action="index.php?route=video-library&amp;tab=comments" style="padding:12px;">'
                        . $csrf . '<input type="hidden" name="vid_action" value="save_comm"><input type="hidden" name="comm_id" value="' . $editCm . '">'
                        . '<textarea name="comm_text" rows="4" style="width:100%;">' . $e((string)$ec['body']) . '</textarea>'
                        . '<div style="margin-top:8px;display:flex;gap:8px;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button><a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=comments">Abbrechen</a></div></form></div>';
                }
            }
            $comms = $db->fetchAll(
                "SELECT c.*, v.title AS vid_title FROM {$tComm} c LEFT JOIN {$tVids} v ON v.id = c.video_id ORDER BY c.created_at DESC LIMIT 100"
            );
            $uMap = VideoService::loadUserMap($app, array_values(array_filter(array_map(static fn(array $r): int => (int)$r['user_id'], $comms))));
            $rows = '';
            foreach ($comms as $cm) {
                $cid = (int)$cm['id'];
                $auth = VideoService::userLinkHtml($uMap, (int)$cm['user_id'], (string)$cm['author_name'], 'index.php?route=users&amp;edit=' . (int)$cm['user_id']);
                $rows .= '<tr>'
                    . '<td><a href="../index.php?route=videos&amp;id=' . (int)$cm['video_id'] . '" target="_blank"><strong>' . $e((string)($cm['vid_title'] ?: ('#' . (int)$cm['video_id']))) . '</strong></a></td>'
                    . '<td><div style="font-size:0.8rem;margin-bottom:4px;">Von ' . $auth . ' am ' . date('d.m.Y H:i', (int)$cm['created_at']) . '</div><div>' . Bbcode::toHtml((string)$cm['body'], true, true, true) . '</div></td>'
                    . '<td style="text-align:center;white-space:nowrap;"><span class="mnc-ico-free-grp">'
                    . '<a href="index.php?route=video-library&amp;tab=comments&amp;editcomm=' . $cid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                    . '<form method="post" action="index.php?route=video-library&amp;tab=comments" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="vid_action" value="delete_comm"><input type="hidden" name="comm_id" value="' . $cid . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Kommentar löschen?\');" title="Löschen">' . $icoDel . '</button></form>'
                    . '</span></td></tr>';
            }
            $body .= '<div class="mnc-card"><div class="mnc-card-head">Video-Kommentare (' . count($comms) . ')</div>'
                . '<table class="mnc-table"><thead><tr><th>Video</th><th>Kommentar</th><th style="text-align:center;">Aktionen</th></tr></thead><tbody>'
                . ($rows !== '' ? $rows : '<tr><td colspan="3" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine Kommentare vorhanden.</td></tr>')
                . '</tbody></table></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 8: MVS-EINSTELLUNGEN (ALLE 14 SEKTIONEN / 62 OPTIONEN 1:1!)
        // ---------------------------------------------------------------------
        elseif ($tab === 'settings') {
            $sel = static function (string $name, array $opts, mixed $cur, int $size = 1) use ($e): string {
                $cls = $size > 1 ? ' class="mnc-vset-list"' : ' class="mnc-vset-sel"';
                $o = '<select name="' . $e($name) . '"' . ($size > 1 ? (' size="' . $size . '"') : '') . $cls . '>';
                foreach ($opts as $k => $l) {
                    $o .= '<option value="' . $e((string)$k) . '"' . ((string)$cur === (string)$k ? ' selected' : '') . '>' . $e($l) . '</option>';
                }
                return $o . '</select>';
            };
            $num = static fn(string $name, mixed $val, int $min = 0, int $max = 9999): string =>
                '<input type="number" class="mnc-vset-num" name="' . $e($name) . '" value="' . (int)$val . '" min="' . $min . '" max="' . $max . '">';
            $txt = static fn(string $name, mixed $val, string $ph = ''): string =>
                '<input type="text" class="mnc-vset-txt" name="' . $e($name) . '" value="' . $e((string)$val) . '" placeholder="' . $e($ph) . '">';
            $secHdr = static fn(string $title): string =>
                '<tr><td colspan="2" class="mnc-vset-sec">' . $e($title) . '</td></tr>';

            $dirStatus = static function (string $rel, bool $checkWrite = false): string {
                $abs = VideoService::rootDir() . trim($rel, '/');
                $ex = is_dir($abs)
                    ? '<span style="color:#16a34a;font-weight:700;">Verzeichnis wurde erkannt</span>'
                    : '<span style="color:#dc2626;font-weight:700;">Verzeichnis existiert nicht!</span>';
                if ($checkWrite) {
                    $ex .= '<br>' . (@is_writable($abs)
                        ? '<span style="color:#16a34a;font-weight:700;">Verzeichnis hat Schreibrechte</span>'
                        : '<span style="color:#dc2626;font-weight:700;">Verzeichnis hat keine Schreibrechte!</span>');
                }
                return $ex;
            };

            $hlCatOpts = ['Alle' => 'Alle Kategorien'];
            foreach ($allCats as $c) {
                $hlCatOpts[(string)$c['name']] = (string)$c['name'];
            }
            $skinsMeta = VideoService::availableSkins();
            $skinOpts = [];
            foreach ($skinsMeta as $skKey => $skInf) {
                $skinOpts[$skKey] = $skInf['label'];
            }
            $preSkin = strtolower(trim($request->getString('skin')));
            $curSkin = ($preSkin !== '' && isset($skinsMeta[$preSkin])) ? $preSkin : (string)$cfg['player_skin'];
            $skinNotice = ($preSkin !== '' && isset($skinsMeta[$preSkin]))
                ? '<div class="mnc-alert mnc-alert-success" style="margin-bottom:10px;">Skin <strong>' . $e($preSkin) . '</strong> wurde vorausgewählt – klicke unten auf <strong>Alle MVS-Einstellungen speichern</strong>, um ihn dauerhaft zu übernehmen.</div>'
                : '';

            $setCss = '<style>'
                . '.mnc-vset-card{background:#fff;border:1px solid var(--mnc-acp-border,#cfdcd3);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:8px;overflow:hidden;box-shadow:0 1px 4px rgba(15,23,42,.06);margin-bottom:14px;}'
                . '.mnc-vset-tbl{width:100%;border-collapse:collapse;font-size:12.5px;}'
                . '.mnc-vset-tbl tr{border-bottom:1px solid var(--mnc-acp-border,#e7efe9);}'
                . '.mnc-vset-tbl tr:last-child{border-bottom:none;}'
                . '.mnc-vset-tbl th,.mnc-vset-tbl td:first-child{width:240px;min-width:210px;padding:10px 14px;text-align:left;vertical-align:top;color:#1e293b;background:#fff;}'
                . '.mnc-vset-tbl td:last-child{padding:9px 14px;vertical-align:middle;background:#fff;}'
                . '.mnc-vset-sec{background:var(--mnc-acp-th-top,#e4f2e8) !important;color:var(--mnc-acp-th-text,#14532d) !important;font-weight:800 !important;font-size:12.5px;padding:8px 14px !important;border-top:1px solid var(--mnc-acp-border,#cfe3d5);border-bottom:1px solid var(--mnc-acp-border,#cfe3d5) !important;}'
                . '.mnc-vset-sel,.mnc-vset-txt{width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:5px;font-size:12.5px;background:#fff;color:#0f172a;box-sizing:border-box;}'
                . '.mnc-vset-list{width:100%;padding:4px 6px;border:1px solid #cbd5e1;border-radius:5px;font-size:12.5px;background:#fff;color:#0f172a;box-sizing:border-box;}'
                . '.mnc-vset-list option{padding:3px 6px;border-radius:3px;}'
                . '.mnc-vset-list option:checked{background:var(--mnc-acp-accent-soft,#d4d8dc);color:var(--mnc-acp-th-text,#0f172a);}'
                . '.mnc-vset-num{width:92px;padding:5px 9px;border:1px solid #cbd5e1;border-radius:5px;font-size:12.5px;background:#fff;color:#0f172a;}'
                . '.mnc-vset-bar{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1a5e2c) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#124620) 100%);padding:10px 16px;display:flex;justify-content:center;align-items:center;gap:10px;border-top:1px solid var(--mnc-acp-head-border,#134e1f);}'
                . '.mnc-vset-save{padding:6px 18px;border-radius:5px;border:1px solid var(--mnc-acp-btn-line,#4ade80);background:linear-gradient(180deg,var(--mnc-acp-btn-top,#279440) 0%,var(--mnc-acp-btn-bot,#17722c) 100%);color:#fff;font-size:12.5px;font-weight:700;cursor:pointer;}'
                . '.mnc-vset-save:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#2ca347) 0%,var(--mnc-acp-btn-hover-bot,#1b8133) 100%);}'
                . '.mnc-vset-reset{padding:6px 18px;border-radius:5px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;font-size:12.5px;font-weight:700;cursor:pointer;}'
                . '.mnc-vset-reset:hover{background:#f1f5f9;}'
                . '</style>';

            $body = $setCss . $skinNotice . '<form method="post" action="index.php?route=video-library&amp;tab=settings">' . $csrf . '<input type="hidden" name="vid_action" value="save_settings">'
                . '<div class="mnc-vset-card"><table class="mnc-vset-tbl"><tbody>'

                // 1. Entwickler Modus
                . $secHdr('Entwickler Modus')
                . $rowCfg('Entwickler Modus', 'Aktiviert zusätzliche Diagnose- und Debug-Infos im Frontend für Administratoren.', $ynRad('devmode', $cfg['devmode']), true)
                . $rowCfg('SQL Debug Modus', 'Aktiviert erweiterte Diagnose-Ausgaben für Administratoren beim Systemcheck.', $ynRad('debugmode', $cfg['debugmode']), true)

                // 2. Globale Einstellungen
                . $secHdr('Globale Einstellungen')
                . $rowCfg('Videos verlinken zur Detailübersicht', 'Wenn aktiviert, führen Klicks auf das Videofenster in der Übersicht direkt zur Detailansicht.', $ynRad('href_to_detail', $cfg['href_to_detail']))
                . $rowCfg('Global: Einbettungscode anzeigen?', 'Zeigt in der Detailansicht URL, Einbettungscode und Forum-BBCode an.', $ynRad('allow_embed', $cfg['allow_embed']))
                . $rowCfg('Präfix', 'Präfix, das dem Seitentitel vorangestellt wird.', $txt('title_prefix', $cfg['title_prefix']))
                . $rowCfg('Seitentitel', 'Seitentitel, der im Browser und der Mediathek angezeigt wird.', $txt('title', $cfg['title']))
                . $rowCfg('Suffix', 'Suffix, das an den Seitentitel angehängt wird.', $txt('title_suffix', $cfg['title_suffix']))
                . $rowCfg('Navigationen', 'Soll die linke und/oder rechte Portal-Navigation auf den Videoseiten ausgeblendet werden?', $sel('hide_navigation', [0 => 'Keine ausblenden', 1 => 'Linke Navigation ausblenden', 2 => 'Rechte Navigation ausblenden', 3 => 'Alle Navigationen ausblenden'], $cfg['hide_navigation'], 4))
                . $rowCfg('Admin-PN-Empfänger (User-IDs)', 'Kommagetrennte Benutzer-IDs, die bei Video-Einsendungen & Defekt-Meldungen eine PN erhalten.', $txt('notify_pm_ids', $cfg['notify_pm_ids'], '1'))

                // 3. Video Übersicht Darstellung
                . $secHdr('Video Übersicht Darstellung')
                . $rowCfg('Überschrift der Galerie', 'Hauptüberschrift im Kopfbereich der Video-Übersicht.', $txt('gallery_heading', $cfg['gallery_heading']))
                . $rowCfg('Video Spalten', 'Wie viele Spalten soll die Übersicht haben? (1–4)', $num('cols', $cfg['cols'], 1, 4))
                . $rowCfg('Anzeige pro Seite', 'Wie viele Videos sollen pro Seite in der Übersicht angezeigt werden?', $num('max_per_page', $cfg['max_per_page'], 2, 48))
                . $rowCfg('Videobeschreibung in der Infobox anzeigen?', 'Erscheint zusammen mit den Info-Icons unter dem jeweiligen Video.', $ynRad('show_desc', $cfg['show_desc']))
                . $rowCfg('Video Titel Kürzung', 'Nach wie vielen Zeichen soll der Titel in der Übersicht gekürzt werden?', $num('cut_title', $cfg['cut_title'], 10, 200))
                . $rowCfg('Beschreibungskürzung', 'Nach wie vielen Zeichen soll die Beschreibung in der Info-Box gekürzt werden?', $num('cut_desc', $cfg['cut_desc'], 20, 500))
                . $rowCfg('Video Breite', 'Breite des Videofensters / Vorschaubereichs in der Übersicht in Pixel.', $num('overview_width', $cfg['overview_width'], 120, 960))
                . $rowCfg('Video Höhe', 'Höhe des Videofensters / Vorschaubereichs in der Übersicht in Pixel.', $num('overview_height', $cfg['overview_height'], 80, 640))
                . $rowCfg('Video Menü Farbe', 'Hex-Farbcode (ohne #) für Meldungsboxen und Player-Akzente.', '<div style="display:flex;align-items:center;gap:8px;"><input type="text" class="mnc-vset-num" id="mnc_vid_mc" name="menu_color" maxlength="6" value="' . $e((string)$cfg['menu_color']) . '" oninput="var p=document.getElementById(\'mnc_vid_mcp\');if(p&&/^[0-9a-fA-F]{6}$/.test(this.value))p.style.background=\'#\'+this.value;"><span id="mnc_vid_mcp" style="display:inline-block;width:28px;height:24px;border-radius:4px;border:1px solid var(--mnc-border);background:#' . $e((string)$cfg['menu_color']) . ';"></span></div>')
                . $rowCfg('Standby Logo im Video Player', 'Optionale Bild-URL als globales Poster-/Standby-Bild, falls kein eigenes Thumbnail existiert.', $txt('standby_logo', $cfg['standby_logo'], 'https://... (leer lassen für Standard)'))
                . $rowCfg('Plugin Info anzeigen?', 'Zeigt optional eine dezente Info-Zeile unter den Videofenstern an.', $ynRad('show_plugin_info', $cfg['show_plugin_info']))
                . $rowCfg('Sortierung', 'Standard-Sortierung der Einträge in der Video-Übersicht.', $sel('sort_overview', [0 => 'Neuesten Einträge', 1 => 'Zufallsauflistung', 2 => 'Nach Sortierungsnummer', 3 => 'Nach Veröffentlichung', 4 => 'Meistgesehen'], $cfg['sort_overview'], 5))

                // 4. Speicherverwaltung
                . $secHdr('Speicherverwaltung')
                . $rowCfg('Speicherort der Videos', 'Relativer Pfad zu den HTML5-Videos (z. B. <code>uploads/videos/media/</code>).<br>' . $dirStatus((string)$cfg['media_path'], true), $txt('media_path', $cfg['media_path']))
                . $rowCfg('Speicherort der Musik / Audio', 'Relativer Pfad zu den Audiodateien (z. B. <code>uploads/videos/music/</code>).<br>' . $dirStatus((string)$cfg['music_path']), $txt('music_path', $cfg['music_path']))
                . $rowCfg('Speicherort der Video Thumbnails', 'Relativer Pfad zu den Vorschaubildern (z. B. <code>uploads/videos/thumbs/</code>).<br>' . $dirStatus((string)$cfg['thumbs_path']), $txt('thumbs_path', $cfg['thumbs_path']))
                . $rowCfg('Speicherort der Kategorie-Teaser', 'Relativer Pfad zu den Kategoriebildern (z. B. <code>uploads/videos/cats/</code>).<br>' . $dirStatus((string)$cfg['cats_path']), $txt('cats_path', $cfg['cats_path']))
                . $rowCfg('Speicherort der Player-Skins', 'Relativer Pfad zu optionalen CSS-Player-Skins (z. B. <code>uploads/videos/skins/</code>).<br>' . $dirStatus((string)$cfg['skins_path']), $txt('skins_path', $cfg['skins_path']))

                // 5. HTML5 Player Einstellungen
                . $secHdr('HTML5 Player Einstellungen')
                . $rowCfg('Unterstützte HTML5 Video Formate', 'Kommagetrennte Dateiendungen (Standard: <code>mp4,webm</code>).', $txt('support_video_formats', $cfg['support_video_formats']), true)
                . $rowCfg('Unterstützte HTML5 Audio Formate', 'Kommagetrennte Dateiendungen (Standard: <code>mp3,m4a</code>).', $txt('support_audio_formats', $cfg['support_audio_formats']))
                . $rowCfg('Unterstützte Skin-Formate', 'Kommagetrennte Skin-Endungen (Standard: <code>css</code>).', $txt('support_skin_formats', $cfg['support_skin_formats']))
                . $rowCfg('Zusatz-Plugins', 'Für die Standard-HTML5-Wiedergabe leer lassen.', '<textarea name="extra_plugins" rows="2" class="mnc-vset-txt">' . $e((string)$cfg['extra_plugins']) . '</textarea>')
                . $rowCfg('HTML5 Player Skin', 'Wählen Sie hier den CSS-Skin für den modernen HTML5-Player aus (alle 13 Skins live ansehen).<div style="margin-top:6px;"><a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=skinpreview#preview">' . $icoEye . ' Skin Vorschau</a></div>', $sel('player_skin', $skinOpts, $curSkin))
                . $rowCfg('Player Bildskalierung', 'Skalierungsmethode des Videobildes im HTML5-Player.', $sel('player_scale', ['none' => 'None (Keine Skalierung)', 'exactfit' => 'Exactfit (Unverhältnismäßig)', 'uniform' => 'Uniform (Einheitlich / Contain)', 'fill' => 'Fill (Komplett ausgefüllter Screen / Cover)'], $cfg['player_scale']))
                . $rowCfg('Controlbar Anzeige', 'Ausrichtung der Steuerleiste.', $sel('player_controlbar', ['bottom' => 'Unten', 'over' => 'Darübergelegt', 'none' => 'Keine', 'top' => 'Oben'], $cfg['player_controlbar']))
                . $rowCfg('Globale Lautstärke des Players', 'Standard-Lautstärke für HTML5-Video- und Audio-Player (1 bis 100).', $num('player_volume', $cfg['player_volume'], 1, 100))
                . $rowCfg('Player Schleifen Modus', 'Aktiviert das automatische Wiederholen des abgespielten Videos (Loop).', $ynRad('player_loop', $cfg['player_loop']))
                . $rowCfg('Playlisten Ausrichtung', 'Position der Playlisten-Leiste im Playlist-Modus.', $sel('playlist_bar', ['bottom' => 'Unten', 'right' => 'Rechts', 'none' => 'Verstecken'], $cfg['playlist_bar']))
                . $rowCfg('Playlisten Größe', 'Breite bzw. Höhe der Playlisten-Leiste in Pixel.', $num('playlist_size', $cfg['playlist_size'], 120, 600))

                // 6. HD Einstellungen
                . $secHdr('HD Einstellungen')
                . $rowCfg('HD Unterstützung aktivieren', 'Ermöglicht die Einbindung und den Download zusätzlicher <code>_HD</code>-Dateien.', $ynRad('hd_plugin', $cfg['hd_plugin']))
                . $rowCfg('HD Qualität', 'Standardverhalten für hinterlegte HD-Dateien.', $sel('hd_state', ['true' => 'HD Modus (Höchste Qualität)', 'false' => 'HD Modus (System entscheidet)'], $cfg['hd_state'], 2))
                . $rowCfg('HD Download', 'Erlaubt berechtigten Benutzern den direkten Download von HD-Videos.', $sel('hd_download', [1 => 'Ja', 0 => 'Nein'], $cfg['hd_download'], 2))

                // 7. Rechte Verwaltung
                . $secHdr('Rechte Verwaltung')
                . $rowCfg('Einsendungs Status (Formular)', 'Benutzerstatus, der nötig ist, um das Video-Einsenden-Formular zu nutzen.', '<select class="mnc-vset-sel" name="rights_submit">' . VideoService::renderRoleOptions($app, (string)$cfg['rights_submit']) . '</select>')
                . $rowCfg('Einsendungs Anzeige (<span style="color:#dc2626;">Videouploader</span>)', 'HTML5-Videouploader im Einsendeformular anzeigen oder verbergen.', $sel('allow_upload', [1 => 'Anzeigen', 0 => 'Verbergen'], $cfg['allow_upload'], 2))
                . $rowCfg('Einsendungs Status (<span style="color:#dc2626;">Videouploader</span>)', 'Benutzerstatus, der eigene MP4-/WebM-Videos über den HTML5-Uploader hochladen darf.', '<select class="mnc-vset-sel" name="rights_upload">' . VideoService::renderRoleOptions($app, (string)$cfg['rights_upload']) . '</select>')
                . $rowCfg('Download Status (Allgemein)', 'Benutzerstatus, der nötig ist, um Videos allgemein herunterzuladen.', '<select class="mnc-vset-sel" name="rights_dl">' . VideoService::renderRoleOptions($app, (string)$cfg['rights_dl']) . '</select>')
                . $rowCfg('Download Status (<span style="color:#dc2626;">Eigene Videos</span>)', 'Benutzerstatus, der lokal gehostete Stream-MP4-Videos herunterladen darf.', '<select class="mnc-vset-sel" name="rights_dlown">' . VideoService::renderRoleOptions($app, (string)$cfg['rights_dlown']) . '</select>')
                . $rowCfg('Bewertungs Status (Allgemein)', 'Benutzerstatus, der nötig ist, um Videos zu bewerten (Allgemein / Video / Audio).', '<select class="mnc-vset-sel" name="rights_vote">' . VideoService::renderRoleOptions($app, (string)$cfg['rights_vote']) . '</select>')
                . $rowCfg('Kommentar Status', 'Benutzerstatus, der nötig ist, um Video-Kommentare zu verfassen.', '<select class="mnc-vset-sel" name="rights_comment">' . VideoService::renderRoleOptions($app, (string)$cfg['rights_comment']) . '</select>')

                // 8. Kategorie Einstellungen
                . $secHdr('Kategorie Einstellungen')
                . $rowCfg('Kategorie Textkürzung', 'Nach wie vielen Zeichen soll der Kategorietitel gekürzt werden?', $num('cat_cuttitle', $cfg['cat_cuttitle'], 10, 120))
                . $rowCfg('Maximale Bildhöhe', 'Maximale Höhe eines Kategoriebildes in Pixel.', $num('cat_picheight', $cfg['cat_picheight'], 24, 300))
                . $rowCfg('Maximale Bildbreite', 'Maximale Breite eines Kategoriebildes in Pixel.', $num('cat_picwidth', $cfg['cat_picwidth'], 24, 300))

                // 9. Zoom-Einstellungen
                . $secHdr('Zoom-Einstellungen')
                . $rowCfg('Klickvergrößerung aktivieren?', 'Wenn aktiviert, kann das Video in der Detailübersicht per Klick vergrößert (Kino-Zoom) werden.', $ynRad('zoom_enable', $cfg['zoom_enable']))
                . $rowCfg('Maximale Breite des Zooms', 'Angaben in Pixel.', $num('zoom_width', $cfg['zoom_width'], 320, 1920))
                . $rowCfg('Maximale Höhe des Zooms', 'Angaben in Pixel.', $num('zoom_height', $cfg['zoom_height'], 200, 1080))
                . $rowCfg('Fade Dauer', 'Übergangsdauer in Millisekunden (1 Sekunde = 1000 ms).', $num('zoom_fadetime', $cfg['zoom_fadetime'], 0, 3000))

                // 10. Video Detailübersicht Darstellung
                . $secHdr('Video Detailübersicht Darstellung')
                . $rowCfg('Video Breite', 'Breite des Players in der Detailübersicht in Pixel.', $num('detail_width', $cfg['detail_width'], 240, 1280))
                . $rowCfg('Video Höhe', 'Höhe des Players in der Detailübersicht in Pixel.', $num('detail_height', $cfg['detail_height'], 180, 760))

                // 11. Ähnliche Videos Darstellung
                . $secHdr('Ähnliche Videos Darstellung')
                . $rowCfg('Anzeigen?', 'Zeigt ähnliche Videos aus derselben Kategorie in der Detailansicht an.', $ynRad('show_similar', $cfg['show_similar']))
                . $rowCfg('Video Link Kürzung', 'Nach wie vielen Zeichen soll der Titel ähnlicher Videos gekürzt werden?', $num('similar_cuttitle', $cfg['similar_cuttitle'], 10, 120))
                . $rowCfg('Video Breite', 'Breite bei ähnlichen Videos in Pixel.', $num('similar_width', $cfg['similar_width'], 80, 400))
                . $rowCfg('Video Höhe', 'Höhe bei ähnlichen Videos in Pixel.', $num('similar_height', $cfg['similar_height'], 50, 300))
                . $rowCfg('Videos in einer Zeile', 'Wie viele ähnliche Videos sollen in einer Zeile angezeigt werden?', $num('similar_cols', $cfg['similar_cols'], 1, 6))
                . $rowCfg('Anzeige pro Seite', 'Wie viele ähnliche Einträge sollen maximal angezeigt werden?', $num('similar_count', $cfg['similar_count'], 1, 20))

                // 12. Video Navbox Einstellungen
                . $secHdr('Video Navbox Einstellungen')
                . $rowCfg('Tabellenbreite', 'Tabellenbreite der Seitenbox in Pixel.', $num('navbox_tablewidth', $cfg['navbox_tablewidth'], 100, 400))
                . $rowCfg('Highlight Modus', 'Zeigt das neueste oder ein Zufallsvideo im Player an.', $ynRad('navbox_highlight', $cfg['navbox_highlight']))
                . $rowCfg('Highlight Video Kategorie', 'Kategorie-Filter für den Highlight-Modus.', $sel('navbox_highlight_cat', $hlCatOpts, $cfg['navbox_highlight_cat']))
                . $rowCfg('Kommentare in der Box anzeigen?', 'Kommentaranzeige in der Navbox.', $ynRad('navbox_coms', $cfg['navbox_coms']))
                . $rowCfg('Sortierung - Kommentare', 'Sortierung der Kommentare in der Navbox.', $sel('navbox_order_coms', [0 => 'Neuesten Einträge', 1 => 'Zufallsauflistung'], $cfg['navbox_order_coms'], 2))
                . $rowCfg('Sortierung - Videos', 'Sortierung der Videos in der Navbox.', $sel('navbox_order', [0 => 'Neuesten Einträge', 1 => 'Zufallsauflistung'], $cfg['navbox_order'], 2))
                . $rowCfg('Wie viele Einträge - Kommentare', 'Anzahl der Kommentare in der Navbox.', $num('navbox_com_entries', $cfg['navbox_com_entries'], 1, 20))
                . $rowCfg('Wie viele Einträge - Videos', 'Anzahl der Videos in der Navbox.', $num('navbox_entries', $cfg['navbox_entries'], 1, 20))
                . $rowCfg('Video Titel Kürzung', 'Maximale Zeichenanzahl für Videotitel in der Navbox.', $num('navbox_cut', $cfg['navbox_cut'], 8, 80))
                . $rowCfg('Kommentar Titel Kürzung', 'Maximale Zeichenanzahl für Kommentartitel in der Navbox.', $num('navbox_cut_coms', $cfg['navbox_cut_coms'], 8, 80))
                . $rowCfg('Video Breite in der Navbox', 'Breite des Highlight-Videos in der Navbox in Pixel.', $num('navbox_width', $cfg['navbox_width'], 80, 320))
                . $rowCfg('Video Höhe in der Navbox', 'Höhe des Highlight-Videos in der Navbox in Pixel.', $num('navbox_height', $cfg['navbox_height'], 60, 260))

                // 13. Video BB-Code Darstellung
                . $secHdr('Video BB-Code Darstellung')
                . $rowCfg('Video Breite', 'Breite des Videos bei BB-Code-Einbindungen in Pixel.', $num('bbcode_width', $cfg['bbcode_width'], 160, 1280))
                . $rowCfg('Video Höhe', 'Höhe des Videos bei BB-Code-Einbindungen in Pixel.', $num('bbcode_height', $cfg['bbcode_height'], 120, 760))

                // 14. Video RSS-2.0-Feed
                . $secHdr('Video RSS-2.0-Feed')
                . $rowCfg('RSS-Feed aktiv', 'Aktiviert den öffentlichen Video-RSS-2.0-Feed.', $ynRad('rss_enabled', $cfg['rss_enabled']))
                . $rowCfg('Anzahl Einträge im RSS-Feed', 'Maximale Anzahl der neuesten Videos im RSS-Feed.', $num('rss_limit', $cfg['rss_limit'], 5, 50))
                . $rowCfg('Titel des Video-Feeds', 'Feed-Titel im XML-Kanal.', $txt('rss_title', $cfg['rss_title']))
                . '</tbody></table>'
                . '<div class="mnc-vset-bar">'
                . '<button type="submit" class="mnc-vset-save">Speichern</button>'
                . '<button type="reset" class="mnc-vset-reset">Zurücksetzen</button>'
                . '</div></div></form>';
        }

        // ---------------------------------------------------------------------
        // TAB 9: VIDEO PLAYER SKIN VORSCHAU (ALLE 13 SKINS IM 3-SPALTEN-RASTER)
        // ---------------------------------------------------------------------
        elseif ($tab === 'skinpreview') {
            $skinsMeta = VideoService::availableSkins();
            $activeSkin = (string)($cfg['player_skin'] ?? 'mynextgaming');

            // Optional ein echtes lokales Vorschaubild aus der Mediathek für noch realistischere Player-Vorschau
            $sampleRow = $db->fetchOne("SELECT * FROM {$tVids} WHERE is_active = 1 AND provider = 'local' AND thumb_file <> '' ORDER BY views DESC LIMIT 1");
            $sampleBg = $sampleRow !== null ? VideoService::resolveThumbUrl($sampleRow, $cfg, '../') : '';
            if ($sampleBg === '') {
                // Eigenes Clean-Room Kino-Landschafts-SVG als Data-URI
                $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360"><defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#3a6b4c"/><stop offset="55%" stop-color="#6ca368"/><stop offset="100%" stop-color="#2c4f33"/></linearGradient></defs><rect width="640" height="360" fill="url(#sky)"/><circle cx="510" cy="82" r="46" fill="#fde68a" opacity="0.55"/><path d="M0,250 Q170,190 340,235 T640,220 L640,360 L0,360 Z" fill="#1e3a24"/><path d="M0,290 Q200,250 410,285 T640,275 L640,360 L0,360 Z" fill="#122617"/><text x="320" y="176" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="38" font-weight="900" fill="#ffffff" opacity="0.92">MyNextCMS</text><text x="320" y="210" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="16" font-weight="700" fill="#d1fae5" opacity="0.9">HTML5 VIDEO PLAYER PREVIEW</text></svg>';
                $sampleBg = 'data:image/svg+xml;base64,' . base64_encode($svg);
            }

            $cards = '';
            foreach ($skinsMeta as $skKey => $sk) {
                $isAct = ($skKey === $activeSkin);
                $badge = $isAct ? ' <span style="display:inline-block;padding:1px 7px;border-radius:999px;background:var(--mnc-primary);color:#fff;font-size:0.7rem;font-weight:700;margin-left:4px;">Aktiv</span>' : '';
                $cards .= '<div class="mnc-vid-skcard">'
                    . '<div class="mnc-vid-skname"><a href="index.php?route=video-library&amp;tab=settings&amp;skin=' . rawurlencode($skKey) . '">Skin Name: ' . $e($skKey) . '</a>' . $badge . '</div>'
                    . '<a class="mnc-vid-skframe" href="index.php?route=video-library&amp;tab=settings&amp;skin=' . rawurlencode($skKey) . '" style="border:3px solid ' . $e($sk['border']) . ';box-shadow:0 6px 20px ' . $e($sk['glow']) . ';">'
                    . '<img src="' . $e($sampleBg) . '" alt="' . $e($skKey) . '">'
                    . '<span class="mnc-vid-skplay" style="border-color:' . $e($sk['accent']) . ';">&#9654;</span>'
                    . '<span class="mnc-vid-skbar" style="background:' . $e($sk['bar']) . ';color:' . $e($sk['text']) . ';border-top:1px solid ' . $e($sk['border']) . ';">'
                    . '<span style="font-size:11px;">&#9654;</span>'
                    . '<span class="mnc-vid-skprog"><span style="width:36%;background:' . $e($sk['accent']) . ';"></span></span>'
                    . '<span style="font-size:10px;opacity:0.85;white-space:nowrap;">0:00 / 1:00</span>'
                    . '<span style="font-size:11px;">&#128266;</span>'
                    . '</span></a>'
                    . '</div>';
            }

            $body = '<div id="preview" class="mnc-card">'
                . '<div class="mnc-card-head"><span>Video Player Skin Vorschau</span>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=settings">&laquo; Zurück zu MVS-Einstellungen</a></div>'
                . '<div style="padding:12px 16px;background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);font-size:0.84rem;line-height:1.5;">'
                . 'Hier werden Ihnen alle im Ordner &raquo; <strong style="color:#dc2626;">"' . $e(rtrim((string)$cfg['skins_path'], '/')) . '"</strong> &laquo; und integriert befindlichen Skins Live als Player Vorschau angezeigt. '
                . 'Somit haben Sie alle im Blick und können sich schnell für Ihren Liebling entscheiden. '
                . 'Wenn Ihnen ein Style gefällt, den Sie auswählen wollen, so klicken Sie einfach auf den Link über dem Videofenster. '
                . 'Sie werden dann zur Konfiguration weitergeleitet und der Skin automatisch auf die Auswahl gesetzt. '
                . 'Klicken Sie nur noch auf speichern und der Style wird für alle Videos übernommen.<br>'
                . 'Da es sich nur um eine Vorschau handelt, ist das Video im Player nicht das Hauptaugenmerk, sondern natürlich der Style.'
                . '</div>'
                . '<div class="mnc-vid-skgrid">' . $cards . '</div>'
                . '</div>';
        }

        // ---------------------------------------------------------------------
        // TAB 10: VIDEOS SORTIEREN (1:1 AUTO-PRESETS + MEHRFACHAUSWAHL + HOCH/RUNTER)
        // ---------------------------------------------------------------------
        elseif ($tab === 'sort') {
            $allS = $db->fetchAll("SELECT id, title, created_at, views, sorting FROM {$tVids} ORDER BY sorting ASC, id DESC LIMIT 1000");
            $optRows = '';
            foreach ($allS as $sv) {
                $dt = !empty($sv['created_at']) ? date('d.m.Y - H:i', (int)$sv['created_at']) : '–';
                $optRows .= '<option value="' . (int)$sv['id'] . '">SID:' . (int)$sv['sorting']
                    . ' Erstellt:' . $dt . ' | ' . $e((string)$sv['title']) . '</option>';
            }

            $svgUp = '<svg viewBox="0 0 36 36" width="32" height="32" aria-hidden="true">'
                . '<circle cx="6" cy="8" r="2.2" fill="#4ade80"/><circle cx="6" cy="14" r="2.2" fill="#4ade80"/><circle cx="6" cy="20" r="2.2" fill="#22c55e"/><circle cx="6" cy="26" r="2.2" fill="#15803d"/>'
                . '<path d="M22 6l9 10h-6v14h-6V16h-6z" fill="#e2e8f0" stroke="#64748b" stroke-width="1.5" stroke-linejoin="round"/></svg>';
            $svgDn = '<svg viewBox="0 0 36 36" width="32" height="32" aria-hidden="true">'
                . '<circle cx="6" cy="8" r="2.2" fill="#15803d"/><circle cx="6" cy="14" r="2.2" fill="#22c55e"/><circle cx="6" cy="20" r="2.2" fill="#4ade80"/><circle cx="6" cy="26" r="2.2" fill="#4ade80"/>'
                . '<path d="M22 30l9-10h-6V6h-6v14h-6z" fill="#e2e8f0" stroke="#64748b" stroke-width="1.5" stroke-linejoin="round"/></svg>';

            $presetCard = static function (string $title, string $desc, string $presetKey, string $svg) use ($csrf, $e): string {
                return '<div class="mnc-vid-sort-card">'
                    . '<div class="mnc-vid-sort-chead">' . $e($title) . '</div>'
                    . '<form method="post" action="index.php?route=video-library&amp;tab=sort" class="mnc-vid-sort-cbody">'
                    . $csrf . '<input type="hidden" name="vid_action" value="sort_preset"><input type="hidden" name="preset" value="' . $e($presetKey) . '">'
                    . '<button type="submit" class="mnc-vid-sort-ico" title="' . $e($title) . ' ausführen" onclick="return confirm(\'Alle Videos nach „' . $e($title) . '“ neu durchnummerieren?\');">' . $svg . '</button>'
                    . '<div style="font-size:0.79rem;line-height:1.4;">' . $e($desc) . '</div>'
                    . '</form></div>';
            };

            $body = '<div class="mnc-card" style="margin-bottom:14px;">'
                . '<div class="mnc-card-head"><span>Hier können Sie die Videos sortieren (' . count($allS) . ' Einträge)</span>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=videos">&laquo; Zurück zur Videoliste</a></div>'
                . '<div style="padding:11px 14px;font-size:0.81rem;line-height:1.5;border-bottom:1px solid var(--mnc-border);background:var(--mnc-surface-alt);">'
                . 'Sie können durch Drücken und Halten der <strong>STRG</strong>- oder <strong>SHIFT</strong>-Taste mehrere Videos markieren und dann einen beliebigen Wert eintragen, um dessen Wert die Videos erhöht oder verringert werden sollen.<br>'
                . 'Sollten Sie keinen Wert eintragen, wird jeder Eintrag um <strong>+1 / -1</strong> erhöht oder verringert beim Drücken der „Hoch“- oder „Runter“-Schaltfläche.<br>'
                . 'Es sollten nach Möglichkeit keine Zahlen doppelt benutzt werden!'
                . '</div>'
                . '<div class="mnc-vid-sort-grid">'
                . $presetCard('SIDs nach Datum vergeben (ALT zu NEU)', 'Wenn Sie diesen Schritt ausführen, werden alte Videos mit der niedrigsten Sortierungsnummer vergeben, was dann dazu führt, dass diese wieder am Anfang der Video Liste auftauchen in der Video Übersicht.', 'date_asc', $svgUp)
                . $presetCard('SIDs nach Datum vergeben (NEU zu ALT)', 'Wenn Sie diesen Schritt ausführen, werden neue Videos mit der niedrigsten Sortierungsnummer vergeben, was dann dazu führt, dass diese wieder am Anfang der Video Liste auftauchen in der Video Übersicht.', 'date_desc', $svgDn)
                . $presetCard('SIDs nach Aufrufen vergeben (WENIG nach VIEL)', 'Wenn Sie diesen Schritt ausführen, werden die am wenigsten angesehenen Videos mit der niedrigsten Sortierungsnummer vergeben, was dann dazu führt, dass diese wieder am Anfang der Video Liste auftauchen in der Video Übersicht.', 'views_asc', $svgUp)
                . $presetCard('SIDs nach Aufrufen vergeben (VIEL nach WENIG)', 'Wenn Sie diesen Schritt ausführen, werden die am häufigsten angesehenen Videos mit der niedrigsten Sortierungsnummer vergeben, was dann dazu führt, dass diese wieder am Anfang der Video Liste auftauchen in der Video Übersicht.', 'views_desc', $svgDn)
                . '</div>'
                . '<form method="post" action="index.php?route=video-library&amp;tab=sort" style="margin:0;">'
                . $csrf . '<input type="hidden" name="vid_action" value="sort_shift">'
                . '<div style="padding:12px 14px;background:var(--mnc-surface);">'
                . '<select name="sort_ids[]" multiple size="20" style="width:100%;font-family:Consolas,Segoe UI,monospace;font-size:0.8rem;padding:6px;border:1px solid var(--mnc-border);border-radius:5px;background:var(--mnc-surface);color:var(--mnc-text);">'
                . $optRows . '</select></div>'
                . '<div class="mnc-card-head" style="border-radius:0;"><span>Spezielle Sortieroptionen</span></div>'
                . '<table class="mnc-table"><tbody>'
                . '<tr><td style="width:36%;"><strong>Alle markierten Einträge um Wert X erhöhen</strong><div class="mnc-muted" style="font-size:0.76rem;">Hier können Sie alle Videos um einen von Ihnen eingetragenen Wert erhöhen.</div></td>'
                . '<td><input type="number" name="delta_up" value="0" min="0" style="width:92px;"></td></tr>'
                . '<tr><td><strong>Alle markierten Einträge um Wert X verringern</strong><div class="mnc-muted" style="font-size:0.76rem;">Hier können Sie alle Videos um einen von Ihnen eingetragenen Wert verringern.</div></td>'
                . '<td><input type="number" name="delta_down" value="0" min="0" style="width:92px;"></td></tr>'
                . '</tbody></table>'
                . '<div style="padding:10px 14px;background:var(--mnc-header-bg,var(--mnc-primary));display:flex;gap:8px;align-items:center;">'
                . '<button type="submit" name="shift_dir" value="up" class="mnc-btn mnc-btn-primary mnc-btn-sm">Hoch</button>'
                . '<button type="submit" name="shift_dir" value="down" class="mnc-btn mnc-btn-primary mnc-btn-sm">Runter</button>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=videos" style="background:rgba(255,255,255,0.16);border-color:rgba(255,255,255,0.4);color:#fff;">Abbrechen</a>'
                . '</div></form></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 11: ANLEITUNGEN & HILFE FÜR DAS VIDEO-SYSTEM (5 PRAXIS-SEKTIONEN + LIVE-SYSTEMCHECK)
        // ---------------------------------------------------------------------
        elseif ($tab === 'help') {
            $runCheck = $request->getInt('checksystem', 0) === 1;
            $openEx = $request->getInt('ex', 0) === 1;
            $sysHtml = '';
            if ($runCheck) {
                $sc = VideoService::runSystemCheck($db, $cfg);
                $stBadge = $sc['ok']
                    ? '<span style="display:inline-block;padding:3px 10px;border-radius:999px;background:#16a34a;color:#fff;font-weight:700;font-size:0.78rem;">Systemcheck bestanden – Alles bereit!</span>'
                    : '<span style="display:inline-block;padding:3px 10px;border-radius:999px;background:#dc2626;color:#fff;font-weight:700;font-size:0.78rem;">Hinweise gefunden – bitte unten prüfen</span>';

                $tblRows = '';
                foreach ($sc['tables'] as $tr) {
                    $tblRows .= '<tr><td><code>' . $e($tr['name']) . '</code></td>'
                        . '<td style="text-align:center;">' . ($tr['ok'] ? '<span style="color:#16a34a;font-weight:700;">&#10004; OK</span>' : '<span style="color:#dc2626;font-weight:700;">&#10006; Fehlt</span>') . '</td>'
                        . '<td style="text-align:center;"><strong>' . $tr['count'] . '</strong> Einträge</td></tr>';
                }
                $dirRows = '';
                foreach ($sc['dirs'] as $dr) {
                    $dirRows .= '<tr><td><strong>' . $e($dr['label']) . '</strong><div class="mnc-muted" style="font-size:0.76rem;"><code>' . $e($dr['path']) . '</code></div></td>'
                        . '<td style="text-align:center;">' . ($dr['exists'] ? '<span style="color:#16a34a;font-weight:700;">&#10004; Vorhanden</span>' : '<span style="color:#dc2626;font-weight:700;">&#10006; Fehlt</span>') . '</td>'
                        . '<td style="text-align:center;">' . ($dr['writable'] ? '<span style="color:#16a34a;font-weight:700;">&#10004; Schreibbar</span>' : '<span style="color:#d97706;font-weight:700;">Nur Lesen</span>') . '</td>'
                        . '<td style="text-align:center;"><strong>' . $dr['files'] . '</strong> Dateien</td></tr>';
                }
                $sysHtml = '<div id="mnc-sys-check" style="margin-top:12px;border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;background:var(--mnc-surface);">'
                    . '<div style="padding:8px 12px;background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">'
                    . '<strong>Live-Systemcheck Ergebnis</strong>' . $stBadge . '</div>'
                    . '<div style="padding:10px 12px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px;border-bottom:1px solid var(--mnc-border);font-size:0.8rem;">'
                    . '<div><strong>Aktive Video-Cores:</strong> ' . $sc['cores_active'] . ' / ' . $sc['cores_total'] . '</div>'
                    . '<div><strong>Integrierte HTML5-Skins:</strong> ' . $sc['skins_count'] . '</div>'
                    . '<div><strong>PHP upload_max_filesize:</strong> ' . $e($sc['upload_max']) . '</div>'
                    . '<div><strong>PHP post_max_size:</strong> ' . $e($sc['post_max']) . '</div>'
                    . '</div>'
                    . '<table class="mnc-table"><thead><tr><th>Datenbank-Tabelle</th><th style="text-align:center;">Status</th><th style="text-align:center;">Datensätze</th></tr></thead><tbody>' . $tblRows . '</tbody></table>'
                    . '<table class="mnc-table" style="border-top:1px solid var(--mnc-border);"><thead><tr><th>Speicher-Verzeichnis</th><th style="text-align:center;">Ordner</th><th style="text-align:center;">Schreibrechte</th><th style="text-align:center;">Dateien</th></tr></thead><tbody>' . $dirRows . '</tbody></table>'
                    . '</div>';
            }

            $examples = [
                ['Youtube',     'YouTube (HTML5)',            '#dc2626', 'https://www.youtube.com/watch?v=Hja6OIroLV0', '[Youtube]Hja6OIroLV0[/Youtube]',                      'Vollständige YouTube-URL (watch, youtu.be, shorts) oder direkt die 11-stellige Video-ID eingeben.'],
                ['Vimeo',       'Vimeo (HTML5)',              '#0284c7', 'https://vimeo.com/123456789',                 '[Vimeo]123456789[/Vimeo]',                            'Vimeo-Video-URL oder numerische Vimeo-ID angeben.'],
                ['Dailymotion', 'Dailymotion (HTML5)',        '#2563eb', 'https://www.dailymotion.com/video/x8abcde',   '[Dailymotion]x8abcde[/Dailymotion]',                  'Dailymotion-Link oder Kurz-ID (dai.ly) angeben.'],
                ['Twitch',      'Twitch VOD',                 '#7c3aed', 'https://www.twitch.tv/videos/1234567890',     '[Twitch]1234567890[/Twitch]',                         'Twitch-VOD-Link mit Video-ID einfügen.'],
                ['StreamMP4',   'HTML5 Video MP4 (Lokal)',    '#15803d', 'codbo_escalation1.mp4',                       '[StreamMP4]codbo_escalation1.mp4[/StreamMP4]',        'MP4-Datei direkt hochladen oder Dateiname aus <code>' . $e((string)$cfg['media_path']) . '</code> wählen. Für HD zusätzlich <code>codbo_escalation1_HD.mp4</code> ablegen.'],
                ['StreamWebM',  'HTML5 Video WebM (Lokal)',   '#059669', 'gameplay_clip.webm',                          '[StreamWebM]gameplay_clip.webm[/StreamWebM]',         'Lokale HTML5-WebM-Datei aus <code>' . $e((string)$cfg['media_path']) . '</code> einbinden.'],
                ['StreamMP3',   'HTML5 Audio MP3 (Lokal)',    '#d97706', 'intro_theme.mp3',                             '[StreamMP3]intro_theme.mp3[/StreamMP3]',              'Dateiname aus dem Musik-Ordner <code>' . $e((string)$cfg['music_path']) . '</code> (auch Unterordner möglich).'],
                ['StreamM4A',   'HTML5 Audio M4A (Lokal)',    '#b45309', 'podcast_folge1.m4a',                          '[StreamM4A]podcast_folge1.m4a[/StreamM4A]',           'M4A-Audiodatei aus <code>' . $e((string)$cfg['music_path']) . '</code> angeben.'],
                ['PLFile',      'Playlist-Verknüpfung',       '#0f766e', '1',                                           '[PLFile]1[/PLFile]',                                  'Numerische Playlist-ID aus dem Tab <em>Playlisten</em> angeben, um eine komplette Playlist einzubinden.'],
            ];
            $exHtml = '<div class="mnc-vid-help-exgrid">';
            foreach ($examples as [$eKey, $eLbl, $eCol, $eSample, $eBb, $eDesc]) {
                $exHtml .= '<div class="mnc-vid-help-excard">'
                    . '<div class="mnc-vid-help-exhead"><span class="mnc-vid-help-badge" style="background:' . $eCol . ';">' . $e($eKey) . '</span><strong>' . $e($eLbl) . '</strong></div>'
                    . '<div class="mnc-vid-help-exbody">'
                    . '<div style="font-size:0.79rem;color:var(--mnc-muted);margin-bottom:6px;">' . $eDesc . '</div>'
                    . '<div style="font-size:0.8rem;margin-bottom:6px;"><strong>Beispiel-Link / Datei:</strong> <code style="color:#dc2626;font-weight:700;">' . $e($eSample) . '</code></div>'
                    . '<label style="display:flex;align-items:center;gap:6px;font-size:0.78rem;font-weight:600;"><span>BB-Code Beispiel:</span>'
                    . '<input type="text" readonly value="' . $e($eBb) . '" onclick="this.select();" style="flex:1;padding:4px 7px;font-family:Consolas,monospace;font-size:0.77rem;border:1px solid var(--mnc-border);border-radius:4px;background:var(--mnc-surface);color:var(--mnc-text);"></label>'
                    . '</div></div>';
            }
            $exHtml .= '</div>';

            $body = '<div class="mnc-card" style="margin-bottom:14px;">'
                . '<div class="mnc-card-head"><span>Anleitungen &amp; Hilfe für das Video-System</span>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=help&amp;checksystem=1#mnc-sys-check">' . Icons::svg('check-circle', 14) . ' Live-Systemcheck jetzt ausführen</a></div>'
                . '<div style="padding:12px 14px;background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);font-size:0.83rem;line-height:1.5;">'
                . 'Klicken Sie einfach auf eine der grünen Überschriften, um die gewünschte Anleitung oder die Video-Link- &amp; BB-Code-Beispiele aufzuklappen.'
                . '</div>'
                . '<div class="mnc-vid-help-list">'

                // 1. Skin auswählen und speichern über die Skinvorschau
                . '<details class="mnc-vid-help-sec">'
                . '<summary>Infos anzeigen &raquo; Skin auswählen und speichern über die Skinvorschau</summary>'
                . '<div class="mnc-vid-help-body">'
                . '<ol class="mnc-vid-help-steps">'
                . '<li><strong>Schritt I:</strong> Öffnen Sie oben im Navigationsmenü die <a href="index.php?route=video-library&amp;tab=skinpreview#preview"><strong>Skin Live Vorschau</strong></a> – alle 13 fertigen HTML5-Player-Skins werden direkt im 3-Spalten-Raster angezeigt.</li>'
                . '<li><strong>Schritt II:</strong> Klicken Sie auf den Link <strong>„Skin Name: …“</strong> über dem gewünschten Player-Fenster. Der Skin wird automatisch in den MVS-Einstellungen vorausgewählt.</li>'
                . '<li><strong>Schritt III:</strong> Unten auf <strong>Alle MVS-Einstellungen speichern</strong> klicken – der Skin gilt sofort für die gesamte Video-Mediathek.</li>'
                . '</ol>'
                . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=video-library&amp;tab=skinpreview#preview">' . Icons::svg('palette', 14) . ' Zur Skin Live Vorschau</a>'
                . '</div></details>'

                // 2. Defekt gemeldete Videos ansehen
                . '<details class="mnc-vid-help-sec">'
                . '<summary>Infos anzeigen &raquo; Defekt gemeldete Videos prüfen &amp; zurücksetzen</summary>'
                . '<div class="mnc-vid-help-body">'
                . '<ol class="mnc-vid-help-steps">'
                . '<li><strong>Meldung im Frontend:</strong> Benutzer können auf jeder Video-Detailseite über <em>Video als defekt melden</em> einen Grund wählen oder unter <em>Sonstiges</em> selbst beschreiben.</li>'
                . '<li><strong>Automatische Benachrichtigung:</strong> Alle unter <em>2. Globale Einstellungen &rarr; Admin-PN-Empfänger</em> hinterlegten Admins erhalten sofort eine Private Nachricht und die Zahl unter <strong>Wichtige Funktionen &rarr; Defekte Videos</strong> steigt (aktuell: <strong>' . $cntBrk . '</strong>).</li>'
                . '<li><strong>Prüfen &amp; Freigeben:</strong> In der Defekt-Liste können Sie den Grund lesen, das Video direkt bearbeiten und den Defekt-Status per Klick auf das grüne Häkchen zurücksetzen.</li>'
                . '</ol>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=video-library&amp;tab=broken">' . Icons::svg('alert-triangle', 14) . ' Defekte Videos öffnen (' . $cntBrk . ')</a>'
                . '</div></details>'

                // 3. Systemcheck durchführen lassen
                . '<details class="mnc-vid-help-sec"' . ($runCheck ? ' open' : '') . '>'
                . '<summary>Infos anzeigen &raquo; Systemcheck durchführen lassen</summary>'
                . '<div class="mnc-vid-help-body">'
                . '<p style="margin:0 0 10px 0;">Prüft live alle <strong>7 Video-Datenbanktabellen</strong>, alle <strong>5 Speicher-Verzeichnisse</strong> (Existenz, Schreibrechte &amp; Dateianzahl), aktive <strong>Video-Cores</strong> sowie die <strong>PHP-Upload-Limits</strong>.</p>'
                . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=video-library&amp;tab=help&amp;checksystem=1#mnc-sys-check">' . Icons::svg('check-circle', 14) . ' Systemcheck jetzt durchführen</a>'
                . $sysHtml
                . '</div></details>'

                // 4. Videos mit der HD Button Option einbinden
                . '<details class="mnc-vid-help-sec">'
                . '<summary>Infos anzeigen &raquo; Videos mit der HD Button Option einbinden</summary>'
                . '<div class="mnc-vid-help-body">'
                . '<ol class="mnc-vid-help-steps">'
                . '<li><strong>Schritt I:</strong> Unter <a href="index.php?route=video-library&amp;tab=settings"><strong>MVS-Einstellungen &rarr; 6. HD Einstellungen</strong></a> prüfen, dass <em>HD Unterstützung aktivieren</em> auf <strong>Ja</strong> steht.</li>'
                . '<li><strong>Schritt II:</strong> Zu einer lokalen Video-Datei wie <code style="color:#dc2626;font-weight:700;">mein_video.mp4</code> eine hochauflösende zweite Datei mit Suffix <strong><code>_HD</code></strong> in <code>' . $e((string)$cfg['media_path']) . '</code> ablegen (z. B. <code style="color:#15803d;font-weight:700;">mein_video_HD.mp4</code>). Die HD-Version wird automatisch erkannt!</li>'
                . '</ol>'
                . '</div></details>'

                // 5. Videolink & BB-Code Beispiele
                . '<details id="mnc-help-ex" class="mnc-vid-help-sec"' . ($openEx ? ' open' : '') . '>'
                . '<summary>Infos anzeigen &raquo; Videolink &amp; BB-Code Beispiele</summary>'
                . '<div class="mnc-vid-help-body">'
                . '<p style="margin:0 0 10px 0;">Alle <strong>9 unterstützten Video- &amp; Audio-Typen</strong> mit dem richtigen Eingabeformat für <em>Video Link</em> sowie kopierbarem Forum-BBCode (einfach ins Feld klicken):</p>'
                . $exHtml
                . '</div></details>'

                . '</div></div>';
        }

        $acpCss = '<style>'
            . '.mnc-vid-acp-wrap .mnc-card{padding:0 !important;overflow:hidden;}'
            . '.mnc-vid-acp-wrap .mnc-card-head{background:var(--mnc-header-bg,linear-gradient(180deg,var(--mnc-primary,#1f6e38) 0%,var(--mnc-primary-dark,#144d26) 100%));color:#fff !important;font-weight:700;font-size:0.9rem;padding:8px 13px;border-bottom:2px solid var(--mnc-accent,#4ad660);display:flex;align-items:center;justify-content:space-between;gap:8px;}'
            . '.mnc-vid-acp-wrap .mnc-card-head a,.mnc-vid-acp-wrap .mnc-card-head span{color:#fff !important;}'
            . '.mnc-vid-acp-wrap .mnc-card-head .mnc-btn{background:rgba(255,255,255,0.16);border-color:rgba(255,255,255,0.4);color:#fff !important;}'
            . '.mnc-vid-acp-wrap .mnc-card .mnc-table{margin:0;border:0;}'
            . '.mnc-vid-acp-wrap .mnc-card .mnc-table td:first-child{font-weight:600;color:var(--mnc-text);}'
            . '.mnc-vid-acp-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--mnc-border);}'
            . '.mnc-vid-acp-tab{display:inline-flex;align-items:center;padding:5px 11px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text);font-size:0.83rem;font-weight:600;text-decoration:none;}'
            . '.mnc-vid-acp-tab:hover{border-color:var(--mnc-primary);color:var(--mnc-primary);}'
            . '.mnc-vid-acp-tab.is-active{background:var(--mnc-primary);border-color:var(--mnc-primary);color:#fff !important;}'
            . '.mnc-ico-free-grp{display:inline-flex;align-items:center;gap:8px;}'
            . '.mnc-ico-free-btn{background:transparent !important;border:0 !important;padding:2px !important;margin:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;box-shadow:none !important;}'
            . '.mnc-ico-free-btn:hover{transform:scale(1.12);}'
            . '.mnc-vid-skin-prev{display:flex;justify-content:space-between;align-items:center;max-width:300px;padding:6px 10px;border-radius:5px;font-size:0.78rem;font-weight:700;color:#fff;}'
            . '.mnc-vid-skin-prev.skin-mynextgaming{background:linear-gradient(90deg,#144d26,#1f6e38);border:1px solid #4ad660;}'
            . '.mnc-vid-skin-prev.skin-griffel{background:linear-gradient(90deg,#334155,#475569);border:1px solid #94a3b8;}'
            . '.mnc-vid-skin-prev.skin-cinema{background:linear-gradient(90deg,#111827,#1f2937);border:1px solid #f59e0b;color:#fde68a;}'
            . '.mnc-vid-skin-prev.skin-standard{background:var(--mnc-primary);border:1px solid var(--mnc-border);}'
            . '.mnc-vid-acp-thbtn{position:relative;display:inline-flex;align-items:center;justify-content:center;width:68px;height:42px;padding:0;border:1px solid var(--mnc-border);border-radius:4px;overflow:hidden;background:#0f1512;cursor:pointer;vertical-align:middle;}'
            . '.mnc-vid-acp-thbtn img,.mnc-vid-acp-thbtn video{width:100%;height:100%;object-fit:cover;display:block;pointer-events:none;}'
            . '.mnc-vid-acp-thplay{position:absolute;width:20px;height:20px;border-radius:50%;background:rgba(0,0,0,0.62);border:1.5px solid #fff;color:#fff;font-size:9px;display:flex;align-items:center;justify-content:center;pointer-events:none;}'
            . '.mnc-vid-acp-modal{position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.78);display:none;align-items:center;justify-content:center;padding:18px;}'
            . '.mnc-vid-acp-modal.is-open{display:flex;}'
            . '.mnc-vid-acp-mbox{width:100%;max-width:760px;background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:8px;overflow:hidden;box-shadow:0 14px 40px rgba(0,0,0,0.45);}'
            . '.mnc-vid-acp-mhead{background:var(--mnc-header-bg,var(--mnc-primary));color:#fff;padding:9px 14px;font-weight:700;display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid var(--mnc-accent,#4ad660);}'
            . '.mnc-vid-acp-mclose{background:transparent;border:0;color:#fff;font-size:20px;line-height:1;cursor:pointer;padding:0 4px;}'
            . '.mnc-vid-acp-mbody{background:#000;min-height:260px;}'
            . '.mnc-vid-skgrid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px;padding:18px;}'
            . '@media(max-width:980px){.mnc-vid-skgrid{grid-template-columns:repeat(2,minmax(0,1fr));}}'
            . '@media(max-width:640px){.mnc-vid-skgrid{grid-template-columns:1fr;}}'
            . '.mnc-vid-skcard{display:flex;flex-direction:column;align-items:center;gap:8px;}'
            . '.mnc-vid-skname{font-size:0.84rem;font-weight:700;text-align:center;}'
            . '.mnc-vid-skname a{color:var(--mnc-text);text-decoration:none;}'
            . '.mnc-vid-skname a:hover{color:var(--mnc-primary);text-decoration:underline;}'
            . '.mnc-vid-skframe{position:relative;display:block;width:100%;aspect-ratio:16/10;border-radius:7px;overflow:hidden;background:#0f1512;text-decoration:none;transition:transform 140ms ease;}'
            . '.mnc-vid-skframe:hover{transform:translateY(-2px);}'
            . '.mnc-vid-skframe img{width:100%;height:100%;object-fit:cover;display:block;}'
            . '.mnc-vid-skplay{position:absolute;top:46%;left:50%;transform:translate(-50%,-50%);width:42px;height:42px;border-radius:50%;background:rgba(0,0,0,0.62);border:2px solid #fff;color:#fff;font-size:17px;display:flex;align-items:center;justify-content:center;}'
            . '.mnc-vid-skbar{position:absolute;left:0;right:0;bottom:0;height:28px;padding:0 10px;display:flex;align-items:center;gap:8px;}'
            . '.mnc-vid-skprog{flex:1;height:5px;border-radius:999px;background:rgba(255,255,255,0.22);overflow:hidden;display:block;}'
            . '.mnc-vid-skprog span{display:block;height:100%;border-radius:999px;}'
            . '.mnc-vid-nav-wrap{padding:12px;display:flex;flex-direction:column;gap:12px;background:var(--mnc-surface);}'
            . '.mnc-vid-nav-tiles{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;}'
            . '@media(max-width:960px){.mnc-vid-nav-tiles{grid-template-columns:repeat(2,minmax(0,1fr));}}'
            . '@media(max-width:640px){.mnc-vid-nav-tiles{grid-template-columns:1fr;}}'
            . '.mnc-vid-nav-tile{display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface-alt);color:var(--mnc-text);text-decoration:none;font-size:0.8rem;line-height:1.38;}'
            . '.mnc-vid-nav-tile:hover{border-color:var(--mnc-primary);background:var(--mnc-surface);}'
            . '.mnc-vid-nav-ico{width:46px;height:46px;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:6px;background:var(--mnc-surface);border:1px solid var(--mnc-border);}'
            . '.mnc-vid-nav-bottom{display:grid;grid-template-columns:1.05fr 1fr;gap:12px;}'
            . '@media(max-width:900px){.mnc-vid-nav-bottom{grid-template-columns:1fr;}}'
            . '.mnc-vid-nav-sub{border:1px solid var(--mnc-border);border-radius:6px;padding:10px 12px;background:var(--mnc-surface-alt);display:flex;flex-direction:column;gap:8px;}'
            . '.mnc-vid-nav-wicht{border:1px solid var(--mnc-border);border-radius:5px;overflow:hidden;background:var(--mnc-surface);}'
            . '.mnc-vid-nav-wh{text-align:center;font-weight:700;font-size:0.82rem;padding:5px 8px;background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);color:var(--mnc-primary);}'
            . '.mnc-vid-nav-wgrid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));}'
            . '.mnc-vid-nav-wgrid a{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:8px 6px;border-right:1px solid var(--mnc-border);text-decoration:none;color:var(--mnc-text);font-size:0.78rem;text-align:center;}'
            . '.mnc-vid-nav-wgrid a:last-child{border-right:0;}'
            . '.mnc-vid-nav-wgrid a:hover{background:var(--mnc-surface-alt);color:var(--mnc-primary);}'
            . '.mnc-vid-nav-codes{display:flex;flex-direction:column;gap:5px;}'
            . '.mnc-vid-nav-codes label{display:grid;grid-template-columns:92px 1fr;align-items:center;gap:6px;font-size:0.78rem;font-weight:600;}'
            . '.mnc-vid-nav-codes input{width:100%;padding:4px 7px;font-family:Consolas,monospace;font-size:0.76rem;border:1px solid var(--mnc-border);border-radius:4px;background:var(--mnc-surface);color:var(--mnc-text);}'
            . '.mnc-vid-nav-shead{text-align:center;font-weight:700;font-size:0.84rem;color:var(--mnc-text);margin-bottom:2px;}'
            . '.mnc-vid-nav-srow{display:grid;grid-template-columns:125px 1fr 84px;align-items:center;gap:6px;font-size:0.8rem;}'
            . '.mnc-vid-nav-srow select,.mnc-vid-nav-srow input{width:100%;}'
            . '.mnc-vid-ctxbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding:7px 12px;margin-bottom:12px;background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:6px;font-size:0.82rem;}'
            . '.mnc-vid-ctxlinks{display:flex;flex-wrap:wrap;gap:12px;align-items:center;}'
            . '.mnc-vid-ctxlinks a{color:var(--mnc-text);text-decoration:none;font-weight:600;padding:2px 6px;border-radius:4px;}'
            . '.mnc-vid-ctxlinks a:hover{color:var(--mnc-primary);}'
            . '.mnc-vid-ctxlinks a.is-active{background:var(--mnc-primary);color:#fff !important;}'
            . '.mnc-vid-help-list{padding:12px;display:flex;flex-direction:column;gap:10px;}'
            . '.mnc-vid-help-sec{border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;background:var(--mnc-surface);}'
            . '.mnc-vid-help-sec>summary{cursor:pointer;list-style:none;padding:9px 14px;font-weight:700;font-size:0.86rem;background:linear-gradient(180deg,var(--mnc-primary,#1f6e38) 0%,var(--mnc-primary-dark,#144d26) 100%);color:#fff;border-bottom:2px solid var(--mnc-accent,#4ad660);user-select:none;}'
            . '.mnc-vid-help-sec>summary::-webkit-details-marker{display:none;}'
            . '.mnc-vid-help-body{padding:12px 14px;font-size:0.83rem;line-height:1.55;}'
            . '.mnc-vid-help-steps{margin:0 0 10px 0;padding-left:20px;display:flex;flex-direction:column;gap:5px;}'
            . '.mnc-vid-help-exgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}'
            . '@media(max-width:860px){.mnc-vid-help-exgrid{grid-template-columns:1fr;}}'
            . '.mnc-vid-help-excard{border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;background:var(--mnc-surface-alt);}'
            . '.mnc-vid-help-exhead{display:flex;align-items:center;gap:8px;padding:7px 10px;background:var(--mnc-surface);border-bottom:1px solid var(--mnc-border);font-size:0.82rem;}'
            . '.mnc-vid-help-badge{display:inline-block;padding:2px 8px;border-radius:4px;color:#fff !important;font-size:0.72rem;font-weight:800;letter-spacing:0.02em;}'
            . '.mnc-vid-help-exbody{padding:9px 10px;}'
            . '.mnc-vid-sort-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:12px 14px;border-bottom:1px solid var(--mnc-border);background:var(--mnc-surface);}'
            . '@media(max-width:860px){.mnc-vid-sort-grid{grid-template-columns:1fr;}}'
            . '.mnc-vid-sort-card{border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;background:var(--mnc-surface-alt);}'
            . '.mnc-vid-sort-chead{padding:6px 10px;font-weight:700;font-size:0.81rem;color:var(--mnc-primary);background:var(--mnc-surface);border-bottom:1px solid var(--mnc-border);}'
            . '.mnc-vid-sort-cbody{display:flex;align-items:center;gap:10px;padding:9px 10px;margin:0;}'
            . '.mnc-vid-sort-ico{flex-shrink:0;width:46px;height:46px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface);display:flex;align-items:center;justify-content:center;cursor:pointer;padding:4px;}'
            . '.mnc-vid-sort-ico:hover{border-color:var(--mnc-primary);transform:scale(1.05);}'
            . '</style>';

        $previewModal = '<div id="mnc_vid_acp_modal" class="mnc-vid-acp-modal" onclick="if(event.target===this)mncVidAcpClose();">'
            . '<div class="mnc-vid-acp-mbox">'
            . '<div class="mnc-vid-acp-mhead"><span id="mnc_vid_acp_mtit">Video-Vorschau</span><button type="button" class="mnc-vid-acp-mclose" onclick="mncVidAcpClose();" title="Schließen">&times;</button></div>'
            . '<div id="mnc_vid_acp_mbody" class="mnc-vid-acp-mbody"></div>'
            . '</div></div>'
            . '<script>'
            . 'function mncVidToggleAll(chk){document.querySelectorAll("input[name=\'del_ids[]\']").forEach(function(el){el.checked=chk;});var h=document.getElementById("mnc_vid_selall_head");var f=document.getElementById("mnc_vid_selall_foot");if(h)h.checked=chk;if(f)f.checked=chk;}'
            . 'function mncVidIns(id,tok){var el=document.getElementById(id);if(!el)return;var s=el.selectionStart||el.value.length;var e=el.selectionEnd||el.value.length;el.value=el.value.slice(0,s)+tok+el.value.slice(e);el.focus();}'
            . 'function mncVidAcpClose(){var m=document.getElementById("mnc_vid_acp_modal");var b=document.getElementById("mnc_vid_acp_mbody");if(b)b.innerHTML="";if(m)m.classList.remove("is-open");}'
            . 'function mncVidAcpOpen(btn){var m=document.getElementById("mnc_vid_acp_modal");var t=document.getElementById("mnc_vid_acp_mtit");var b=document.getElementById("mnc_vid_acp_mbody");if(!m||!b)return;var prov=btn.getAttribute("data-prov")||"";var src=btn.getAttribute("data-src")||"";var tit=btn.getAttribute("data-tit")||"Video-Vorschau";if(t)t.textContent=tit;if(prov==="local"){b.innerHTML="<video controls autoplay style=\"width:100%;max-height:520px;display:block;background:#000;\"><source src=\""+src.replace(/"/g,"&quot;")+"\" type=\""+(src.toLowerCase().endsWith(".webm")?"video/webm":"video/mp4")+"\"></video>";}else if(prov==="audio"){b.innerHTML="<div style=\"padding:32px;text-align:center;\"><audio controls autoplay style=\"width:100%;max-width:480px;\"><source src=\""+src.replace(/"/g,"&quot;")+"\"></audio></div>";}else if(src){b.innerHTML="<div style=\"position:relative;padding-bottom:56.25%;height:0;\"><iframe src=\""+src.replace(/"/g,"&quot;")+"\" allowfullscreen style=\"position:absolute;inset:0;width:100%;height:100%;border:0;\"></iframe></div>";}m.classList.add("is-open");}'
            . 'document.addEventListener("keydown",function(ev){if(ev.key==="Escape")mncVidAcpClose();});'
            . '</script>';

        $content = $acpCss . '<div class="mnc-vid-acp-wrap">'
            . $navMenuHtml . $tabBar . $body . '</div>' . $previewModal;

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Video-Mediathek',
            'content'   => $content,
        ]));
    }

    /**
     * Rendert eine klickbare ACP-Vorschau-Kachel (Thumbnail-Bild oder HTML5-Live-Frame für lokale MP4s) mit Lightbox-Player.
     *
     * @param array<string, mixed> $video
     * @param array<string, mixed> $cfg
     * @param callable(mixed):string $e
     */
    private static function renderAcpThumbCell(array $video, array $cfg, callable $e): string
    {
        $prov = strtolower((string)($video['provider'] ?? 'youtube'));
        $ref = (string)($video['video_ref'] ?? '');
        $tit = (string)($video['title'] ?? 'Video-Vorschau');
        $thU = VideoService::resolveThumbUrl($video, $cfg, '../');

        $playSrc = match ($prov) {
            'local', 'audio' => VideoService::resolveLocalMediaUrl($video, $cfg, '../'),
            'youtube'        => 'https://www.youtube-nocookie.com/embed/' . rawurlencode($ref) . '?rel=0&autoplay=1',
            'vimeo'          => 'https://player.vimeo.com/video/' . rawurlencode($ref),
            'dailymotion'    => 'https://www.dailymotion.com/embed/video/' . rawurlencode($ref),
            default          => '',
        };

        if ($thU !== '') {
            $inner = '<img src="' . $e($thU) . '" alt="">';
        } elseif ($prov === 'local' && $playSrc !== '') {
            $inner = '<video muted playsinline preload="metadata" src="' . $e($playSrc . '#t=0.5') . '"></video>';
        } else {
            $inner = '<span style="color:#cbd5e1;font-size:0.62rem;font-weight:700;">' . $e(strtoupper($prov)) . '</span>';
        }

        return '<button type="button" class="mnc-vid-acp-thbtn" onclick="mncVidAcpOpen(this);" '
            . 'data-prov="' . $e($prov) . '" data-src="' . $e($playSrc) . '" data-tit="' . $e($tit) . '" '
            . 'title="Vorschau abspielen: ' . $e($tit) . '">'
            . $inner . '<span class="mnc-vid-acp-thplay">&#9654;</span></button>';
    }

    /**
     * Rendert die 1:1 Spalte „Video Link“ mit eigenem Clean-Room-SVG-Anbieterlogo & Direktlink zum Original-Video / zur Datei.
     *
     * @param array<string, mixed> $video
     * @param array<string, mixed> $cfg
     * @param callable(mixed):string $e
     */
    private static function renderProviderLinkCell(array $video, array $cfg, callable $e): string
    {
        $prov = strtolower((string)($video['provider'] ?? 'youtube'));
        $ref = trim((string)($video['video_ref'] ?? ''));
        $ext = strtoupper(pathinfo($ref, PATHINFO_EXTENSION) ?: 'MP4');

        $href = match ($prov) {
            'youtube'     => 'https://www.youtube.com/watch?v=' . rawurlencode($ref),
            'vimeo'       => 'https://vimeo.com/' . rawurlencode($ref),
            'dailymotion' => 'https://www.dailymotion.com/video/' . rawurlencode($ref),
            'twitch'      => 'https://www.twitch.tv/videos/' . rawurlencode($ref),
            'local', 'audio' => VideoService::resolveLocalMediaUrl($video, $cfg, '../'),
            default       => '../index.php?route=videos&id=' . (int)($video['id'] ?? 0),
        };
        if ($href === '') {
            $href = '../index.php?route=videos&id=' . (int)($video['id'] ?? 0);
        }

        if ($prov === 'youtube') {
            $svg = '<svg viewBox="0 0 64 38" width="52" height="31" aria-hidden="true">'
                . '<text x="32" y="13" text-anchor="middle" font-family="Arial Black,Segoe UI,sans-serif" font-size="13" font-weight="900" fill="#18181b">You</text>'
                . '<rect x="11" y="16" width="42" height="19" rx="5" fill="#dc2626"/>'
                . '<text x="32" y="30" text-anchor="middle" font-family="Arial Black,Segoe UI,sans-serif" font-size="13" font-weight="900" fill="#ffffff">Tube</text>'
                . '</svg>';
            $tip = 'Auf YouTube öffnen: ' . $ref;
        } elseif ($prov === 'local') {
            $lbl = in_array($ext, ['MP4', 'WEBM', 'M4V'], true) ? $ext : 'MP4';
            $barCol = $lbl === 'WEBM' ? '#059669' : '#0284c7';
            $svg = '<svg viewBox="0 0 40 42" width="32" height="34" aria-hidden="true">'
                . '<path d="M5 3h21l9 9v27a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" fill="#f8fafc" stroke="#94a3b8" stroke-width="1.6"/>'
                . '<path d="M26 3v9h9z" fill="#e2e8f0" stroke="#94a3b8" stroke-width="1.2"/>'
                . '<polygon points="16,12 26,18 16,24" fill="' . $barCol . '"/>'
                . '<rect x="3" y="27" width="34" height="13" rx="2" fill="' . $barCol . '"/>'
                . '<text x="20" y="37" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="9.5" font-weight="800" fill="#ffffff">' . $e($lbl) . '</text>'
                . '</svg>';
            $tip = 'Lokale Videodatei öffnen: ' . $ref;
        } elseif ($prov === 'audio') {
            $lbl = $ext === 'M4A' ? 'M4A' : 'MP3';
            $svg = '<svg viewBox="0 0 40 42" width="32" height="34" aria-hidden="true">'
                . '<path d="M5 3h21l9 9v27a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" fill="#fffbeb" stroke="#d97706" stroke-width="1.6"/>'
                . '<rect x="3" y="27" width="34" height="13" rx="2" fill="#d97706"/>'
                . '<text x="20" y="21" text-anchor="middle" font-size="14" fill="#b45309">&#9835;</text>'
                . '<text x="20" y="37" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="9.5" font-weight="800" fill="#ffffff">' . $e($lbl) . '</text>'
                . '</svg>';
            $tip = 'Lokale Audiodatei öffnen: ' . $ref;
        } else {
            [$bg, $short] = match ($prov) {
                'vimeo'       => ['#0284c7', 'Vimeo'],
                'dailymotion' => ['#2563eb', 'Daily'],
                'twitch'      => ['#7c3aed', 'Twitch'],
                default       => ['#15803d', strtoupper(substr($prov, 0, 6))],
            };
            $svg = '<span style="display:inline-block;padding:4px 8px;border-radius:5px;background:' . $bg . ';color:#fff;font-size:0.72rem;font-weight:800;">' . $e($short) . '</span>';
            $tip = 'Original-Link öffnen (' . $prov . '): ' . $ref;
        }

        return '<a href="' . $e($href) . '" target="_blank" rel="noopener" title="' . $e($tip) . '" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">' . $svg . '</a>';
    }
}
