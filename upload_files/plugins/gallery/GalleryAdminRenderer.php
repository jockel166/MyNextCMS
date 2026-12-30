<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Gallery;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/**
 * Vollständige 8-Tab-ACP-Verwaltung für das AddOn #8 „Bildergalerie 2.0“
 * (100 % Original-Umfang, freistehende zentrale 3D-Glanz-CMS-Icons, volle Style-Integration).
 */
final class GalleryAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        GalleryService::ensureSchema($db);
        $cfg = GalleryService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $allowedTabs = ['pics', 'inactive', 'ftp', 'cats', 'catimages', 'comments', 'ecards', 'settings'];
        $tab = strtolower(trim((string)$request->get('tab', 'pics')));
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'pics';
        }

        $tCats = $db->table(GalleryService::TABLE_CATS);
        $tPics = $db->table(GalleryService::TABLE_PICS);
        $tComm = $db->table(GalleryService::TABLE_COMMENTS);
        $tEcards = $db->table(GalleryService::TABLE_ECARDS);

        // =====================================================================
        // POST-AKTIONEN (alle mit CSRF-Schutz & PRG-Redirect)
        // =====================================================================
        if ($request->method() === 'POST') {
            if (!Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
                Session::flash('error', 'Ungültiges Sicherheitstoken (CSRF). Bitte erneut versuchen.');
                return Response::redirect('index.php?route=gallery-admin&tab=' . rawurlencode($tab));
            }

            $act = (string)$request->post('gal_acp_action', '');

            // 1) HTML5 Multi-Upload im ACP
            if ($act === 'upload_pics') {
                $upCat = max(0, (int)$request->post('up_cat', 0));
                $upTitle = trim((string)$request->post('up_title', ''));
                $upTags = trim((string)$request->post('up_tag', ''));
                $upDesc = trim((string)$request->post('up_desc', ''));
                $files = $_FILES['up_files'] ?? null;
                if ($upCat <= 0 || !is_array($files) || empty($files['name'])) {
                    Session::flash('error', 'Bitte Zielkategorie und mindestens eine Bilddatei auswählen.');
                } else {
                    $names = (array)$files['name'];
                    $tmps = (array)$files['tmp_name'];
                    $sizes = (array)$files['size'];
                    $errs = (array)$files['error'];
                    $maxF = max(1, min(30, (int)($cfg['pic_max_upload'] ?? 20)));
                    $ok = 0;
                    $fail = [];
                    $total = min(count($names), $maxF);
                    for ($i = 0; $i < $total; $i++) {
                        if ((int)($errs[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        $useTitle = ($upTitle !== '' && $total > 1) ? ($upTitle . ' (' . ($i + 1) . ')') : $upTitle;
                        $res = GalleryService::handleSingleUpload($db, $cfg, [
                            'name'     => (string)($names[$i] ?? ''),
                            'tmp_name' => (string)($tmps[$i] ?? ''),
                            'size'     => (int)($sizes[$i] ?? 0),
                            'error'    => (int)($errs[$i] ?? UPLOAD_ERR_NO_FILE),
                        ], $upCat, $app->auth()->id(), [
                            'title'       => $useTitle,
                            'description' => $upDesc,
                            'tags'        => $upTags,
                            'active'      => 1,
                        ]);
                        if ($res['ok']) {
                            $ok++;
                        } else {
                            $fail[] = (string)($names[$i] ?? '') . ': ' . $res['error'];
                        }
                    }
                    if ($ok > 0) {
                        Session::flash('success', $ok . ' Bild(er) erfolgreich hochgeladen.');
                    }
                    if ($fail !== []) {
                        Session::flash('error', 'Fehler: ' . implode(' | ', $fail));
                    }
                }
                return Response::redirect('index.php?route=gallery-admin&tab=pics&fcat=' . $upCat);
            }

            // 2) Einzelbild bearbeiten (+ optional als statisches Kategorie-Cover setzen)
            if ($act === 'save_pic') {
                $pid = max(0, (int)$request->post('pic_id', 0));
                $pCat = max(0, (int)$request->post('pic_cat', 0));
                $pTitle = trim((string)$request->post('pic_title', ''));
                $pTags = trim((string)$request->post('pic_tags', ''));
                $pDesc = trim((string)$request->post('pic_desc', ''));
                $pAct = (int)$request->post('pic_active', 1) === 1 ? 1 : 0;
                $setCover = (int)$request->post('set_as_cover', 0) === 1;
                if ($pid > 0 && $pCat > 0) {
                    $db->execute(
                        "UPDATE {$tPics} SET category_id = ?, title = ?, tags = ?, description = ?, is_active = ? WHERE id = ?",
                        [$pCat, substr($pTitle, 0, 240), substr($pTags, 0, 250), $pDesc, $pAct, $pid]
                    );
                    if ($setCover) {
                        $db->execute("UPDATE {$tCats} SET cover_type = 3, cover_image_id = ? WHERE id = ?", [$pid, $pCat]);
                    }
                    Session::flash('success', 'Bild #' . $pid . ' wurde gespeichert' . ($setCover ? ' und als Kategorie-Cover gesetzt.' : '.'));
                }
                return Response::redirect('index.php?route=gallery-admin&tab=' . rawurlencode($tab));
            }

            // 3) Status-Toggle Einzelbild
            if ($act === 'toggle_pic') {
                $pid = max(0, (int)$request->post('pic_id', 0));
                $val = (int)$request->post('new_active', 0) === 1 ? 1 : 0;
                if ($pid > 0) {
                    $db->execute("UPDATE {$tPics} SET is_active = ? WHERE id = ?", [$val, $pid]);
                    Session::flash('success', 'Bild #' . $pid . ' wurde ' . ($val === 1 ? 'freigeschaltet.' : 'deaktiviert.'));
                }
                return Response::redirect('index.php?route=gallery-admin&tab=' . rawurlencode($tab));
            }

            // 4) Einzelbild löschen
            if ($act === 'delete_pic') {
                $pid = max(0, (int)$request->post('pic_id', 0));
                if ($pid > 0 && GalleryService::deleteImage($db, $cfg, $pid)) {
                    Session::flash('success', 'Bild #' . $pid . ' wurde unwiderruflich gelöscht.');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=' . rawurlencode($tab));
            }

            // 5) Massenaktionen für markierte Bilder
            if ($act === 'bulk_pics') {
                $rawIds = $request->post('marked_pics', []);
                $ids = [];
                if (is_array($rawIds)) {
                    foreach ($rawIds as $v) {
                        $iv = (int)$v;
                        if ($iv > 0) {
                            $ids[] = $iv;
                        }
                    }
                }
                $bAct = (string)$request->post('bulk_op', '');
                $moveCat = max(0, (int)$request->post('bulk_move_cat', 0));
                if ($ids === []) {
                    Session::flash('error', 'Bitte mindestens ein Bild markieren.');
                } else {
                    $ph = implode(',', array_fill(0, count($ids), '?'));
                    if ($bAct === 'activate') {
                        $db->execute("UPDATE {$tPics} SET is_active = 1 WHERE id IN ({$ph})", $ids);
                        Session::flash('success', count($ids) . ' Bild(er) freigeschaltet.');
                    } elseif ($bAct === 'deactivate') {
                        $db->execute("UPDATE {$tPics} SET is_active = 0 WHERE id IN ({$ph})", $ids);
                        Session::flash('success', count($ids) . ' Bild(er) deaktiviert.');
                    } elseif ($bAct === 'move') {
                        if ($moveCat <= 0) {
                            Session::flash('error', 'Bitte eine Zielkategorie zum Verschieben auswählen.');
                        } else {
                            $db->execute("UPDATE {$tPics} SET category_id = ? WHERE id IN ({$ph})", array_merge([$moveCat], $ids));
                            Session::flash('success', count($ids) . ' Bild(er) verschoben.');
                        }
                    } elseif ($bAct === 'delete') {
                        $del = 0;
                        foreach ($ids as $id) {
                            if (GalleryService::deleteImage($db, $cfg, $id)) {
                                $del++;
                            }
                        }
                        Session::flash('success', $del . ' Bild(er) unwiderruflich gelöscht.');
                    }
                }
                return Response::redirect('index.php?route=gallery-admin&tab=' . rawurlencode($tab));
            }

            // 6) FTP-Massenimport
            if ($act === 'ftp_run') {
                $rawFiles = $request->post('ftp_files', []);
                $ftpOp = (string)$request->post('ftp_op', 'import');
                $ftpCat = max(0, (int)$request->post('ftp_cat', 0));
                $ftpUid = max(0, (int)$request->post('ftp_user', $app->auth()->id()));
                $files = is_array($rawFiles) ? array_values(array_filter(array_map('strval', $rawFiles))) : [];
                if ($files === []) {
                    Session::flash('error', 'Bitte mindestens eine Datei aus dem FTP-Ordner auswählen.');
                } elseif ($ftpOp === 'delete') {
                    $cnt = 0;
                    foreach ($files as $fn) {
                        if (GalleryService::deleteFtpFile($cfg, $fn)) {
                            $cnt++;
                        }
                    }
                    Session::flash('success', $cnt . ' FTP-Datei(en) gelöscht.');
                } else {
                    if ($ftpCat <= 0) {
                        Session::flash('error', 'Bitte eine Zielkategorie für den FTP-Import wählen.');
                    } else {
                        $ok = 0;
                        $errs = [];
                        foreach ($files as $fn) {
                            $res = GalleryService::importFtpFile($db, $cfg, $fn, $ftpCat, $ftpUid);
                            if ($res['ok']) {
                                $ok++;
                            } else {
                                $errs[] = $fn . ': ' . $res['error'];
                            }
                        }
                        if ($ok > 0) {
                            Session::flash('success', $ok . ' Bild(er) erfolgreich per FTP importiert & freigeschaltet.');
                        }
                        if ($errs !== []) {
                            Session::flash('error', 'Fehler: ' . implode(' | ', $errs));
                        }
                    }
                }
                return Response::redirect('index.php?route=gallery-admin&tab=ftp');
            }

            // 7) Kategorie anlegen / speichern (alle 41 Optionen!)
            if ($act === 'save_cat') {
                $cid = max(0, (int)$request->post('cat_id', 0));
                $title = trim((string)$request->post('cat_name', ''));
                if ($title === '') {
                    Session::flash('error', 'Bitte einen Kategorienamen angeben.');
                    return Response::redirect('index.php?route=gallery-admin&tab=cats');
                }
                $parentId = max(0, (int)$request->post('cat_sub', 0));
                if ($parentId === $cid) {
                    $parentId = 0;
                }
                $sorting = (int)$request->post('cat_order', 0);
                $subShow = max(0, min(3, (int)$request->post('cat_sub_show', 3)));
                $cntType = (int)$request->post('cat_count_type', 2) === 1 ? 1 : 2;
                $ownerMod = (int)$request->post('cat_owner_moderate', 1) === 1 ? 1 : 0;
                $covType = max(1, min(3, (int)$request->post('cat_image_type', 2)));
                $covSym = basename(str_replace('\\', '/', trim((string)$request->post('cat_image_symbol', ''))));
                $covImg = max(0, (int)$request->post('cat_image', 0));
                $desc = trim((string)$request->post('cat_desc', ''));

                $roles = [];
                foreach (['upload', 'view', 'pics', 'comment_view', 'comment_post', 'download', 'ecard', 'vote', 'report'] as $rk) {
                    $val = strtolower(trim((string)$request->post('cat_rights_' . $rk, 'guest')));
                    $roles[$rk] = $val !== '' ? $val : 'guest';
                }

                $flags = [];
                foreach (array_keys(GalleryService::defaultCategoryFlags()) as $fk) {
                    $flags[$fk] = (int)$request->post('flag_' . $fk, 0) === 1 ? 1 : 0;
                }
                $flagsJson = (string)json_encode($flags, JSON_UNESCAPED_UNICODE);

                if ($cid > 0) {
                    $db->execute(
                        "UPDATE {$tCats} SET
                            parent_id = ?, title = ?, description = ?, sorting = ?, sub_show = ?, count_type = ?, owner_moderate = ?,
                            cover_type = ?, cover_symbol = ?, cover_image_id = ?,
                            role_upload = ?, role_view = ?, role_pics = ?, role_comment_view = ?, role_comment_post = ?,
                            role_download = ?, role_ecard = ?, role_vote = ?, role_report = ?, display_flags_json = ?
                         WHERE id = ?",
                        [
                            $parentId, substr($title, 0, 180), $desc, $sorting, $subShow, $cntType, $ownerMod,
                            $covType, substr($covSym, 0, 180), $covImg,
                            $roles['upload'], $roles['view'], $roles['pics'], $roles['comment_view'], $roles['comment_post'],
                            $roles['download'], $roles['ecard'], $roles['vote'], $roles['report'], $flagsJson,
                            $cid,
                        ]
                    );
                    Session::flash('success', 'Kategorie „' . $title . '“ wurde aktualisiert.');
                } else {
                    $db->execute(
                        "INSERT INTO {$tCats}
                            (parent_id, title, description, sorting, sub_show, count_type, owner_moderate,
                             cover_type, cover_symbol, cover_image_id,
                             role_upload, role_view, role_pics, role_comment_view, role_comment_post,
                             role_download, role_ecard, role_vote, role_report, display_flags_json)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [
                            $parentId, substr($title, 0, 180), $desc, $sorting, $subShow, $cntType, $ownerMod,
                            $covType, substr($covSym, 0, 180), $covImg,
                            $roles['upload'], $roles['view'], $roles['pics'], $roles['comment_view'], $roles['comment_post'],
                            $roles['download'], $roles['ecard'], $roles['vote'], $roles['report'], $flagsJson,
                        ]
                    );
                    Session::flash('success', 'Kategorie „' . $title . '“ wurde angelegt.');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=cats');
            }

            // 8) Kategorie-Sortierung speichern
            if ($act === 'save_cat_sort') {
                $sorts = $request->post('cat_sort', []);
                if (is_array($sorts)) {
                    foreach ($sorts as $cid => $pos) {
                        $cInt = (int)$cid;
                        if ($cInt > 0) {
                            $db->execute("UPDATE {$tCats} SET sorting = ? WHERE id = ?", [(int)$pos, $cInt]);
                        }
                    }
                    Session::flash('success', 'Kategorie-Sortierung wurde gespeichert.');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=cats');
            }

            // 9) Kategorie löschen
            if ($act === 'delete_cat') {
                $cid = max(0, (int)$request->post('cat_id', 0));
                if ($cid > 0) {
                    $delPics = GalleryService::deleteCategory($db, $cfg, $cid);
                    Session::flash('success', 'Kategorie #' . $cid . ' gelöscht (' . $delPics . ' Bild(er) entfernt).');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=cats');
            }

            // 10) Kategoriesymbol hochladen / löschen
            if ($act === 'upload_catimg') {
                $f = $_FILES['catimg_file'] ?? null;
                if (!is_array($f) || (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    Session::flash('error', 'Bitte eine gültige Symbol-Datei auswählen.');
                } else {
                    $tmp = (string)($f['tmp_name'] ?? '');
                    $info = @getimagesize($tmp);
                    $allow = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
                    $t = is_array($info) ? (int)($info[2] ?? 0) : 0;
                    if (!isset($allow[$t])) {
                        Session::flash('error', 'Nur JPG, PNG, GIF oder WebP als Kategoriesymbol erlaubt.');
                    } else {
                        $customName = trim((string)$request->post('catimg_name', ''));
                        $fn = GalleryService::sanitizeFilename($customName !== '' ? ($customName . '.' . $allow[$t]) : (string)$f['name'], $allow[$t]);
                        $dstDir = GalleryService::rootDir() . (string)$cfg['catimages_path'];
                        if (!is_dir($dstDir)) {
                            @mkdir($dstDir, 0755, true);
                        }
                        if (@move_uploaded_file($tmp, $dstDir . $fn) || @copy($tmp, $dstDir . $fn)) {
                            Session::flash('success', 'Kategoriesymbol „' . $fn . '“ wurde hochgeladen.');
                        } else {
                            Session::flash('error', 'Symbol konnte nicht gespeichert werden.');
                        }
                    }
                }
                return Response::redirect('index.php?route=gallery-admin&tab=catimages');
            }
            if ($act === 'delete_catimg') {
                $fn = basename(str_replace('\\', '/', trim((string)$request->post('catimg_file', ''))));
                if ($fn !== '' && strtolower($fn) !== 'blank.gif') {
                    $dir = GalleryService::rootDir() . (string)$cfg['catimages_path'];
                    $rb = @realpath($dir);
                    $rf = @realpath($dir . $fn);
                    if ($rb !== false && $rf !== false && str_starts_with($rf, $rb . DIRECTORY_SEPARATOR) && @unlink($rf)) {
                        Session::flash('success', 'Kategoriesymbol „' . $fn . '“ wurde gelöscht.');
                    }
                }
                return Response::redirect('index.php?route=gallery-admin&tab=catimages');
            }

            // 11) Kommentare bearbeiten / löschen
            if ($act === 'save_comm') {
                $cmId = max(0, (int)$request->post('comm_id', 0));
                $txt = trim((string)$request->post('comm_text', ''));
                if ($cmId > 0 && $txt !== '') {
                    $db->execute("UPDATE {$tComm} SET body = ? WHERE id = ?", [$txt, $cmId]);
                    Session::flash('success', 'Kommentar #' . $cmId . ' wurde gespeichert.');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=comments');
            }
            if ($act === 'delete_comm') {
                $cmId = max(0, (int)$request->post('comm_id', 0));
                if ($cmId > 0) {
                    $db->execute("DELETE FROM {$tComm} WHERE id = ?", [$cmId]);
                    Session::flash('success', 'Kommentar #' . $cmId . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=comments');
            }

            // 12) E-Cards bearbeiten / löschen
            if ($act === 'save_ecard') {
                $ecId = max(0, (int)$request->post('ecard_id', 0));
                $hl = trim((string)$request->post('ecard_headline', ''));
                $txt = trim((string)$request->post('ecard_text', ''));
                if ($ecId > 0) {
                    $db->execute("UPDATE {$tEcards} SET headline = ?, message = ? WHERE id = ?", [substr($hl, 0, 240), $txt, $ecId]);
                    Session::flash('success', 'E-Card #' . $ecId . ' wurde gespeichert.');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=ecards');
            }
            if ($act === 'delete_ecard') {
                $ecId = max(0, (int)$request->post('ecard_id', 0));
                if ($ecId > 0) {
                    $db->execute("DELETE FROM {$tEcards} WHERE id = ?", [$ecId]);
                    Session::flash('success', 'E-Card #' . $ecId . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=gallery-admin&tab=ecards');
            }

            // 13) Einstellungen speichern (alle 7 Sektionen!)
            if ($act === 'save_settings') {
                $newCfg = $cfg;
                $strKeys = [
                    'config_name', 'notify_im', 'title_prefix', 'title_suffix', 'title_galerie',
                    'watermark_path', 'view_rights', 'pics_rights', 'upload_rights', 'comm_rights',
                    'ecard_rights', 'createcat_rights', 'pics_path', 'thumb_path', 'catimages_path', 'ftp_path',
                ];
                foreach ($strKeys as $sk) {
                    $newCfg[$sk] = trim((string)$request->post($sk, (string)($cfg[$sk] ?? '')));
                }
                $intKeys = [
                    'im_notify', 'ecard_type', 'config_comm_show', 'favorites', 'createcat', 'report',
                    'standalone', 'lightbox', 'show_captcha', 'watermark', 'watermark_position',
                    'watermark_transparent', 'menu_show_top', 'menu_show_top_count', 'menu_show_top_cols',
                    'menu_show_flop', 'menu_show_flop_count', 'menu_show_flop_cols', 'menu_show_new',
                    'menu_show_new_count', 'menu_show_new_cols', 'menu_show_comment', 'menu_show_comment_count',
                    'show_top_count', 'show_top_cols', 'show_flop_count', 'show_flop_cols', 'show_new_count',
                    'show_new_cols', 'show_comment_count', 'config_cat_show', 'cat_cols', 'cat_image_show',
                    'sub_cat_image_show', 'cat_show_type', 'cats_sort', 'subcats_sort', 'pic_width',
                    'pic_height', 'pic_size', 'prev_width', 'prev_height', 'config_pics_show', 'pics_cols',
                    'pics_activate', 'pics_sort', 'pic_max_upload', 'pic_quality', 'exif_active',
                    'pics_bbcode', 'thumb_width', 'thumb_height', 'thumb_quality', 'no_thumb_pic', 'size_thumb_pic',
                ];
                foreach ($intKeys as $ik) {
                    $newCfg[$ik] = (int)$request->post($ik, (int)($cfg[$ik] ?? 0));
                }
                GalleryService::saveConfig($db, $app->config(), $newCfg);
                Session::flash('success', 'Alle Galerie-Einstellungen wurden gespeichert.');
                return Response::redirect('index.php?route=gallery-admin&tab=settings');
            }

            // 14) Alle Thumbnails aus den Originalbildern in aktueller Auflösung neu generieren
            if ($act === 'regen_thumbs') {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(180);
                }
                $res = GalleryService::regenerateAllThumbnails($db, $cfg);
                Session::flash(
                    $res['failed'] === 0 ? 'success' : 'error',
                    'Thumbnails neu generiert: ' . $res['ok'] . ' aktualisiert'
                    . ($res['skipped'] > 0 ? ', ' . $res['skipped'] . ' übersprungen' : '')
                    . ($res['failed'] > 0 ? ', ' . $res['failed'] . ' fehlgeschlagen' : '') . '.'
                );
                return Response::redirect('index.php?route=gallery-admin&tab=settings');
            }
        }

        // =====================================================================
        // DATEN FÜR DIE 8 TABS LADEN
        // =====================================================================
        $allCats = GalleryService::allCategories($db, $cfg);
        $catMap = [];
        foreach ($allCats as $c) {
            $catMap[(int)$c['id']] = $c;
        }
        $catOptions = static function (int $selId = 0, bool $withAll = false) use ($allCats, $e): string {
            $out = $withAll ? '<option value="0">-- Alle Kategorien --</option>' : '';
            foreach ($allCats as $c) {
                $cid = (int)$c['id'];
                $pref = (int)$c['parent_id'] > 0 ? '&mdash; ' : '';
                $sel = ($cid === $selId) ? ' selected' : '';
                $out .= '<option value="' . $cid . '"' . $sel . '>' . $pref . $e((string)$c['title']) . '</option>';
            }
            return $out;
        };
        $ynSel = static function (string $name, mixed $val) use ($e): string {
            $v = !empty($val) ? 1 : 0;
            return '<select name="' . $e($name) . '">'
                . '<option value="1"' . ($v === 1 ? ' selected' : '') . '>Ja</option>'
                . '<option value="0"' . ($v === 0 ? ' selected' : '') . '>Nein</option></select>';
        };

        $activePicsCount = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPics} WHERE is_active = 1") ?? 0);
        $pendingPicsCount = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPics} WHERE is_active = 0") ?? 0);
        $totalPicsCount = $activePicsCount + $pendingPicsCount;
        $ftpFiles = GalleryService::listFtpFiles($cfg);
        $symFiles = GalleryService::listCategorySymbols($cfg);
        $commCount = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tComm}") ?? 0);
        $ecardCount = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tEcards}") ?? 0);
        $csrf = GalleryService::csrfInput();

        $icoOk = Icons::svg('check-circle', 16, 'mnc-ico', 'Aktiv');
        $icoNo = Icons::svg('x', 16, 'mnc-ico', 'Inaktiv');
        $icoEdit = Icons::svg('edit', 16, 'mnc-ico', 'Bearbeiten');
        $icoDel = Icons::svg('delete-circle', 16, 'mnc-ico', 'Löschen');
        $icoEye = Icons::svg('eye', 16, 'mnc-ico', 'Ansehen');

        $tabsDef = [
            'pics'      => 'Aktive Bilder (' . $activePicsCount . ')',
            'inactive'  => 'Inaktive / Wartend (' . $pendingPicsCount . ')',
            'ftp'       => 'FTP-Import (' . count($ftpFiles) . ')',
            'cats'      => 'Kategorien (' . count($allCats) . ')',
            'catimages' => 'Kategoriesymbole (' . count($symFiles) . ')',
            'comments'  => 'Kommentare (' . $commCount . ')',
            'ecards'    => 'E-Cards (' . $ecardCount . ')',
            'settings'  => 'Einstellungen',
        ];

        $tabBar = '<div class="mnc-gal-acp-tabs">';
        foreach ($tabsDef as $k => $lbl) {
            $cls = ($tab === $k) ? ' is-active' : '';
            $tabBar .= '<a class="mnc-gal-acp-tab' . $cls . '" href="index.php?route=gallery-admin&amp;tab=' . $k . '">' . $e($lbl) . '</a>';
        }
        $tabBar .= '</div>';

        $body = '';

        // ---------------------------------------------------------------------
        // TAB 1 & 2: AKTIVE & INAKTIVE BILDER
        // ---------------------------------------------------------------------
        if ($tab === 'pics' || $tab === 'inactive') {
            $isInactive = ($tab === 'inactive');
            $editPicId = max(0, (int)$request->get('editpic', 0));
            if ($editPicId > 0) {
                $ep = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ?", [$editPicId]);
                if ($ep !== null) {
                    $epUrl = GalleryService::picUrl($cfg, $editPicId, (string)$ep['filename'], true, '../');
                    $epFullUrl = GalleryService::picUrl($cfg, $editPicId, (string)$ep['filename'], false, '../');
                    $epActive = (int)$ep['is_active'] === 1 ? 1 : 0;
                    $epCatRow = $catMap[(int)$ep['category_id']] ?? null;
                    $isStaticCover = $epCatRow !== null
                        && (int)($epCatRow['cover_type'] ?? 0) === 3
                        && (int)($epCatRow['cover_image_id'] ?? 0) === $editPicId;
                    $body .= '<div class="mnc-card mnc-gal-edit-card">'
                        . '<div class="mnc-gal-edit-head">Bild #' . $editPicId . ' bearbeiten</div>'
                        . '<form method="post" action="index.php?route=gallery-admin&amp;tab=' . $tab . '">'
                        . $csrf
                        . '<input type="hidden" name="gal_acp_action" value="save_pic">'
                        . '<input type="hidden" name="pic_id" value="' . $editPicId . '">'
                        . '<table class="mnc-gal-edit-table"><tbody>'
                        . '<tr>'
                        . '<td class="mnc-gal-edit-lbl">Vorschau</td>'
                        . '<td class="mnc-gal-edit-val"><div class="mnc-gal-edit-prev">'
                        . '<a href="' . $e($epFullUrl) . '" data-mnc-lightbox="1" title="Originalgröße ansehen">'
                        . '<img src="' . $e($epUrl) . '" alt="' . $e((string)$ep['title']) . '" class="mnc-gal-edit-thumb">'
                        . '</a>'
                        . '<span class="mnc-gal-edit-fname">(' . $e((string)$ep['filename']) . ')</span>'
                        . '</div></td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td class="mnc-gal-edit-lbl"><label for="mnc_gal_ep_title">Titel</label></td>'
                        . '<td class="mnc-gal-edit-val"><input id="mnc_gal_ep_title" type="text" name="pic_title" value="' . $e((string)$ep['title']) . '" maxlength="240" class="mnc-gal-edit-input"></td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td class="mnc-gal-edit-lbl"><label for="mnc_gal_ep_cat">Kategorie</label></td>'
                        . '<td class="mnc-gal-edit-val"><div class="mnc-gal-edit-catrow">'
                        . '<select id="mnc_gal_ep_cat" name="pic_cat" class="mnc-gal-edit-select">' . $catOptions((int)$ep['category_id']) . '</select>'
                        . '<label class="mnc-gal-edit-check"><input type="checkbox" name="set_as_cover" value="1"' . ($isStaticCover ? ' checked' : '') . '> Als statisches Kategorie-Titelbild setzen</label>'
                        . '</div></td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td class="mnc-gal-edit-lbl"><label for="mnc_gal_ep_tags">Stichwörter / Tags</label></td>'
                        . '<td class="mnc-gal-edit-val"><input id="mnc_gal_ep_tags" type="text" name="pic_tags" value="' . $e((string)$ep['tags']) . '" maxlength="250" class="mnc-gal-edit-input"></td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td class="mnc-gal-edit-lbl"><label for="mnc_gal_ep_desc">Beschreibung</label></td>'
                        . '<td class="mnc-gal-edit-val"><textarea id="mnc_gal_ep_desc" name="pic_desc" rows="4" class="mnc-gal-edit-textarea">' . $e((string)$ep['description']) . '</textarea></td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td class="mnc-gal-edit-lbl">Status</td>'
                        . '<td class="mnc-gal-edit-val"><div class="mnc-gal-edit-radios">'
                        . '<label class="mnc-gal-edit-radio"><input type="radio" name="pic_active" value="1"' . ($epActive === 1 ? ' checked' : '') . '> Freigeschaltet (Aktiv)</label>'
                        . '<label class="mnc-gal-edit-radio"><input type="radio" name="pic_active" value="0"' . ($epActive === 0 ? ' checked' : '') . '> Inaktiv / Wartend</label>'
                        . '</div></td>'
                        . '</tr>'
                        . '</tbody></table>'
                        . '<div class="mnc-gal-edit-foot">'
                        . '<button type="submit" class="mnc-gal-edit-save">Speichern</button>'
                        . '<a class="mnc-gal-edit-cancel" href="index.php?route=gallery-admin&amp;tab=' . $tab . '">Abbrechen</a>'
                        . '</div>'
                        . '</form></div>';
                }
            }

            if (!$isInactive && $allCats !== []) {
                $body .= '<div class="mnc-card" style="margin-bottom:14px;">'
                    . '<div class="mnc-card-head">' . Icons::svg('upload', 16) . ' HTML5 Multi-Upload (JPG, PNG, GIF, WebP)</div>'
                    . '<form method="post" action="index.php?route=gallery-admin&amp;tab=pics" enctype="multipart/form-data" style="padding:12px;">'
                    . $csrf
                    . '<input type="hidden" name="gal_acp_action" value="upload_pics">'
                    . '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">'
                    . '<select name="up_cat" required>' . $catOptions((int)$request->get('fcat', 0)) . '</select>'
                    . '<input type="file" name="up_files[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required>'
                    . '<button type="submit" class="mnc-btn mnc-btn-primary">Bilder hochladen</button>'
                    . '</div>'
                    . '<div style="display:flex;flex-wrap:wrap;gap:8px;">'
                    . '<input type="text" name="up_title" placeholder="Titel (leer = Dateiname)" style="flex:1;min-width:160px;">'
                    . '<input type="text" name="up_tag" placeholder="Tags (optional)" style="flex:1;min-width:160px;">'
                    . '<input type="text" name="up_desc" placeholder="Beschreibung (optional)" style="flex:1;min-width:180px;">'
                    . '</div></form></div>';
            }

            $fCat = max(0, (int)$request->get('fcat', 0));
            $fSt = $isInactive ? 'pending' : (string)$request->get('fst', 'active');
            $fQ = trim((string)$request->get('fq', ''));
            $where = ['1=1'];
            $params = [];
            if ($fCat > 0) {
                $where[] = 'category_id = ?';
                $params[] = $fCat;
            }
            if ($fSt === 'pending') {
                $where[] = 'is_active = 0';
            } elseif ($fSt === 'active') {
                $where[] = 'is_active = 1';
            }
            if ($fQ !== '') {
                $where[] = '(title LIKE ? OR filename LIKE ? OR tags LIKE ?)';
                $lk = '%' . $fQ . '%';
                $params[] = $lk;
                $params[] = $lk;
                $params[] = $lk;
            }
            $wSql = implode(' AND ', $where);
            $fTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPics} WHERE {$wSql}", $params) ?? 0);
            $perPage = 25;
            $page = max(1, (int)$request->get('page', 1));
            $tPages = max(1, (int)ceil($fTotal / $perPage));
            if ($page > $tPages) {
                $page = $tPages;
            }
            $offset = ($page - 1) * $perPage;
            $pics = $db->fetchAll("SELECT * FROM {$tPics} WHERE {$wSql} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}", $params);

            $uIds = [];
            $pIds = [];
            foreach ($pics as $p) {
                $pIds[] = (int)$p['id'];
                if ((int)$p['user_id'] > 0) {
                    $uIds[] = (int)$p['user_id'];
                }
            }
            $uMap = GalleryService::loadUserMap($app, $uIds);
            $cCntMap = [];
            if ($pIds !== []) {
                $ph = implode(',', array_fill(0, count($pIds), '?'));
                foreach ($db->fetchAll("SELECT image_id, COUNT(*) AS cnt FROM {$tComm} WHERE image_id IN ({$ph}) GROUP BY image_id", $pIds) as $cr) {
                    $cCntMap[(int)$cr['image_id']] = (int)$cr['cnt'];
                }
            }

            $baseU = 'index.php?route=gallery-admin&amp;tab=' . $tab . '&amp;fcat=' . $fCat . '&amp;fst=' . rawurlencode($fSt) . '&amp;fq=' . rawurlencode($fQ);
            $filterBar = '<form method="get" action="index.php" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px;">'
                . '<input type="hidden" name="route" value="gallery-admin">'
                . '<input type="hidden" name="tab" value="' . $tab . '">'
                . ($isInactive ? '<strong>Wartende Bilder (' . $pendingPicsCount . ')</strong>' : '<select name="fst"><option value="active"' . ($fSt === 'active' ? ' selected' : '') . '>Aktive (' . $activePicsCount . ')</option><option value="all"' . ($fSt === 'all' ? ' selected' : '') . '>Alle (' . $totalPicsCount . ')</option><option value="pending"' . ($fSt === 'pending' ? ' selected' : '') . '>Inaktive (' . $pendingPicsCount . ')</option></select>')
                . '<select name="fcat">' . $catOptions($fCat, true) . '</select>'
                . '<input type="text" name="fq" value="' . $e($fQ) . '" placeholder="Suche (Titel/Datei/Tag)..." style="min-width:170px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm">Filtern</button>'
                . '</form>';

            $rows = '';
            if ($pics === []) {
                $rows = '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:16px;">Keine Bilder in dieser Ansicht.</td></tr>';
            } else {
                foreach ($pics as $p) {
                    $pid = (int)$p['id'];
                    $act = (int)$p['is_active'] === 1;
                    $thU = GalleryService::picUrl($cfg, $pid, (string)$p['filename'], true, '../');
                    $fullU = GalleryService::picUrl($cfg, $pid, (string)$p['filename'], false, '../');
                    $catLbl = isset($catMap[(int)$p['category_id']]) ? (string)$catMap[(int)$p['category_id']]['title'] : ('#' . (int)$p['category_id']);
                    $tit = trim((string)($p['title'] ?: $p['filename']));
                    $authH = GalleryService::userLinkHtml($uMap, (int)$p['user_id'], 'Gast', 'index.php?route=users&amp;edit=' . (int)$p['user_id']);
                    $rTxt = (int)$p['rating_count'] > 0
                        ? (number_format((float)$p['rating_avg'], 1, ',', '.') . '/10 (' . (int)$p['rating_count'] . ')')
                        : '–';
                    $rows .= '<tr>'
                        . '<td style="text-align:center;"><input type="checkbox" name="marked_pics[]" value="' . $pid . '"></td>'
                        . '<td style="text-align:center;"><a href="' . $e($fullU) . '" target="_blank" title="Originalgröße ansehen"><img src="' . $e($thU) . '" alt="" style="max-width:64px;max-height:48px;border-radius:3px;border:1px solid var(--mnc-border);display:block;margin:0 auto;"></a></td>'
                        . '<td><strong>' . $e($tit) . '</strong><div class="mnc-muted" style="font-size:0.78rem;">#' . $pid . ' &middot; ' . $e((string)$p['filename']) . ' &middot; von ' . $authH . '</div></td>'
                        . '<td>' . $e($catLbl) . '</td>'
                        . '<td style="font-size:0.8rem;white-space:nowrap;">Wertung: ' . $rTxt . '<br>Hits: ' . (int)$p['views_count'] . ' &middot; Komm.: ' . (int)($cCntMap[$pid] ?? 0) . '<br><span class="mnc-muted">' . date('d.m.Y H:i', (int)$p['created_at']) . '</span></td>'
                        . '<td style="text-align:center;">'
                        . '<button type="submit" form="mnc_gal_act_' . $pid . '_t" class="mnc-ico-free-btn" title="' . ($act ? 'Deaktivieren' : 'Freischalten') . '">' . ($act ? $icoOk : $icoNo) . '</button>'
                        . '</td>'
                        . '<td style="text-align:center;white-space:nowrap;">'
                        . '<span class="mnc-ico-free-grp">'
                        . '<a href="../index.php?route=gallery&amp;pic=' . $pid . '" target="_blank" class="mnc-ico-free-btn" title="Im Frontend ansehen">' . $icoEye . '</a>'
                        . '<a href="' . $baseU . '&amp;page=' . $page . '&amp;editpic=' . $pid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                        . '<button type="submit" form="mnc_gal_act_' . $pid . '_d" class="mnc-ico-free-btn" onclick="return confirm(\'Bild #' . $pid . ' unwiderruflich löschen?\');" title="Löschen">' . $icoDel . '</button>'
                        . '</span></td></tr>';
                }
            }

            // Versteckte Einzel-Aktion-Formulare (valides HTML ohne verschachtelte Forms)
            $hiddenForms = '';
            foreach ($pics as $p) {
                $pid = (int)$p['id'];
                $nextVal = ((int)$p['is_active'] === 1) ? 0 : 1;
                $hiddenForms .= '<form id="mnc_gal_act_' . $pid . '_t" method="post" action="' . $baseU . '&amp;page=' . $page . '" style="display:none;">'
                    . $csrf . '<input type="hidden" name="gal_acp_action" value="toggle_pic"><input type="hidden" name="pic_id" value="' . $pid . '"><input type="hidden" name="new_active" value="' . $nextVal . '"></form>'
                    . '<form id="mnc_gal_act_' . $pid . '_d" method="post" action="' . $baseU . '&amp;page=' . $page . '" style="display:none;">'
                    . $csrf . '<input type="hidden" name="gal_acp_action" value="delete_pic"><input type="hidden" name="pic_id" value="' . $pid . '"></form>';
            }

            $pager = '';
            if ($tPages > 1) {
                $links = [];
                for ($pg = 1; $pg <= $tPages; $pg++) {
                    $links[] = ($pg === $page) ? ('<strong>[' . $pg . ']</strong>') : ('<a href="' . $baseU . '&amp;page=' . $pg . '">' . $pg . '</a>');
                }
                $pager = '<div style="margin-top:8px;text-align:right;font-size:0.84rem;">Seite: ' . implode(' ', $links) . '</div>';
            }

            $bulkOpts = $isInactive
                ? '<option value="activate">Freischalten</option><option value="move">In Kategorie verschieben &raquo;</option><option value="delete">Unwiderruflich löschen</option>'
                : '<option value="deactivate">Deaktivieren</option><option value="activate">Freischalten</option><option value="move">In Kategorie verschieben &raquo;</option><option value="delete">Unwiderruflich löschen</option>';

            $body .= $filterBar
                . '<form method="post" action="' . $baseU . '&amp;page=' . $page . '">'
                . $csrf
                . '<input type="hidden" name="gal_acp_action" value="bulk_pics">'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
                . '<th style="width:32px;text-align:center;"><input type="checkbox" onclick="var c=this.checked;this.form.querySelectorAll(\'input[name=&quot;marked_pics[]&quot;]\').forEach(function(b){b.checked=c;});"></th>'
                . '<th style="width:78px;text-align:center;">Bild</th><th>Titel / Datei / Uploader</th><th>Kategorie</th><th>Statistik</th>'
                . '<th style="width:68px;text-align:center;">Status</th><th style="width:110px;text-align:center;">Aktionen</th>'
                . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
                . '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:8px;">'
                . '<span>Markierte Bilder:</span>'
                . '<select name="bulk_op">' . $bulkOpts . '</select>'
                . '<select name="bulk_move_cat"><option value="0">-- Zielkategorie --</option>' . $catOptions(0) . '</select>'
                . '<button type="submit" class="mnc-btn mnc-btn-sm" onclick="if(this.form.bulk_op.value===\'delete\')return confirm(\'Alle markierten Bilder unwiderruflich löschen?\');">Ausführen</button>'
                . '</div></form>' . $hiddenForms . $pager;
        }

        // ---------------------------------------------------------------------
        // TAB 3: FTP-MASSENIMPORT
        // ---------------------------------------------------------------------
        elseif ($tab === 'ftp') {
            $uTbl = $db->table('users');
            $users = $db->fetchAll("SELECT id, username FROM {$uTbl} ORDER BY username ASC LIMIT 300");
            $uOpts = '';
            $curUid = $app->auth()->id();
            foreach ($users as $u) {
                $uid = (int)$u['id'];
                $uOpts .= '<option value="' . $uid . '"' . ($uid === $curUid ? ' selected' : '') . '>' . $e((string)$u['username']) . '</option>';
            }
            $fRows = '';
            if ($ftpFiles === []) {
                $fRows = '<tr><td colspan="4" class="mnc-muted" style="text-align:center;padding:18px;">Der FTP-Import-Ordner <code>' . $e((string)$cfg['ftp_path']) . '</code> enthält derzeit keine Bilddateien.</td></tr>';
            } else {
                foreach ($ftpFiles as $fn) {
                    $abs = GalleryService::rootDir() . (string)$cfg['ftp_path'] . $fn;
                    $gs = @getimagesize($abs);
                    $dim = (is_array($gs) && !empty($gs[0])) ? ((int)$gs[0] . ' &times; ' . (int)$gs[1] . ' px') : '–';
                    $sz = GalleryService::formatBytes((int)(@filesize($abs) ?: 0));
                    $src = '../' . (string)$cfg['ftp_path'] . rawurlencode($fn);
                    $fRows .= '<tr>'
                        . '<td style="text-align:center;"><input type="checkbox" name="ftp_files[]" value="' . $e($fn) . '" checked></td>'
                        . '<td style="text-align:center;"><img src="' . $e($src) . '" alt="" style="max-width:70px;max-height:52px;border-radius:3px;"></td>'
                        . '<td><strong>' . $e($fn) . '</strong></td>'
                        . '<td class="mnc-muted">' . $dim . ' &middot; ' . $sz . '</td></tr>';
                }
            }
            $body = '<form method="post" action="index.php?route=gallery-admin&amp;tab=ftp">'
                . $csrf
                . '<input type="hidden" name="gal_acp_action" value="ftp_run">'
                . '<div class="mnc-card"><div class="mnc-card-head">FTP-Massenimport <span class="mnc-muted" style="font-weight:400;margin-left:8px;">Ordner: <code>' . $e((string)$cfg['ftp_path']) . '</code></span></div>'
                . '<div style="padding:10px 12px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;border-bottom:1px solid var(--mnc-border);">'
                . '<span>Zielkategorie:</span><select name="ftp_cat">' . $catOptions(0) . '</select>'
                . '<span>Uploader:</span><select name="ftp_user">' . $uOpts . '</select>'
                . '<select name="ftp_op"><option value="import">Ausgewählte importieren &amp; freischalten</option><option value="delete">Ausgewählte aus FTP-Ordner löschen</option></select>'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Ausführen</button>'
                . '</div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
                . '<th style="width:32px;text-align:center;"><input type="checkbox" checked onclick="var c=this.checked;this.form.querySelectorAll(\'input[name=&quot;ftp_files[]&quot;]\').forEach(function(b){b.checked=c;});"></th>'
                . '<th style="width:88px;text-align:center;">Vorschau</th><th>Dateiname</th><th>Abmessungen / Größe</th>'
                . '</tr></thead><tbody>' . $fRows . '</tbody></table></div></div></form>';
        }

        // ---------------------------------------------------------------------
        // TAB 4: KATEGORIEN (LISTE + VOLLFORMULAR MIT ALLEN 41 OPTIONEN!)
        // ---------------------------------------------------------------------
        elseif ($tab === 'cats') {
            $editCatId = max(0, (int)$request->get('editcat', 0));
            $isNewCat = (int)$request->get('newcat', 0) === 1;
            if ($editCatId > 0 || $isNewCat) {
                $ec = ($editCatId > 0 && isset($catMap[$editCatId])) ? $catMap[$editCatId] : [
                    'id' => 0, 'parent_id' => 0, 'title' => '', 'description' => '', 'sorting' => 0,
                    'sub_show' => 3, 'count_type' => 2, 'owner_moderate' => 1,
                    'cover_type' => 2, 'cover_symbol' => '', 'cover_image_id' => 0,
                    'role_upload' => 'member', 'role_view' => 'guest', 'role_pics' => 'guest',
                    'role_comment_view' => 'guest', 'role_comment_post' => 'user',
                    'role_download' => 'user', 'role_ecard' => 'user', 'role_vote' => 'user', 'role_report' => 'user',
                    'display_flags_json' => (string)json_encode(GalleryService::defaultCategoryFlags()),
                ];
                $cid = (int)$ec['id'];
                $flags = GalleryService::catFlags($ec);

                $parentOpts = '<option value="0">Als Hauptkategorie anlegen</option>';
                foreach ($allCats as $pc) {
                    $pcid = (int)$pc['id'];
                    if ($pcid === $cid || (int)$pc['parent_id'] > 0) {
                        continue;
                    }
                    $parentOpts .= '<option value="' . $pcid . '"' . ((int)$ec['parent_id'] === $pcid ? ' selected' : '') . '>' . $e((string)$pc['title']) . '</option>';
                }
                $symOpts = '<option value="">-- Kein Symbol --</option>';
                foreach ($symFiles as $sf) {
                    $symOpts .= '<option value="' . $e($sf) . '"' . ((string)$ec['cover_symbol'] === $sf ? ' selected' : '') . '>' . $e($sf) . '</option>';
                }
                $statHtml = '<span class="mnc-muted">erst nach dem Speichern der Kategorie verfügbar</span>';
                if ($cid > 0) {
                    $cPics = $db->fetchAll("SELECT id, title, filename FROM {$tPics} WHERE category_id = ? ORDER BY id DESC LIMIT 200", [$cid]);
                    $sOpts = '<option value="0">-- Kein statisches Bild --</option>';
                    foreach ($cPics as $cp) {
                        $cpid = (int)$cp['id'];
                        $lbl = trim((string)($cp['title'] ?: $cp['filename']));
                        $sOpts .= '<option value="' . $cpid . '"' . ((int)$ec['cover_image_id'] === $cpid ? ' selected' : '') . '>#' . $cpid . ' – ' . $e($lbl) . '</option>';
                    }
                    $statHtml = '<select name="cat_image">' . $sOpts . '</select>';
                }

                $rightRows = [
                    'upload'       => ['Upload', 'Benötigte Rolle zum Hochladen von Bildern'],
                    'view'         => ['Kategorie sehen', 'Benötigte Rolle um die Kategorie zu sehen'],
                    'pics'         => ['Bilder sehen', 'Benötigte Rolle um Bilder zu öffnen'],
                    'comment_view' => ['Kommentare lesen', 'Benötigte Rolle um Kommentare zu lesen'],
                    'comment_post' => ['Kommentare schreiben', 'Benötigte Rolle um Kommentare zu schreiben'],
                    'download'     => ['Bilder herunterladen', 'Benötigte Rolle für Original-Download'],
                    'ecard'        => ['E-Cards senden', 'Benötigte Rolle für E-Card-Versand'],
                    'vote'         => ['Bewerten / Voting', 'Benötigte Rolle für 1–10-Wertung'],
                    'report'       => ['Bild melden', 'Benötigte Rolle um Bilder zu melden'],
                ];
                $rHtml = '';
                foreach ($rightRows as $rk => [$rTitle, $rDesc]) {
                    $rHtml .= '<tr><td><strong>' . $e($rTitle) . '</strong><div class="mnc-muted" style="font-size:0.78rem;">' . $e($rDesc) . '</div></td>'
                        . '<td><select name="cat_rights_' . $rk . '">' . GalleryService::renderRoleOptions($app, (string)($ec['role_' . $rk] ?? 'guest')) . '</select></td></tr>';
                }

                $overviewFlags = [
                    'show_user'     => 'Benutzer anzeigen',
                    'show_date'     => 'Datum anzeigen',
                    'show_hits'     => 'Aufrufe (Hits) anzeigen',
                    'show_comments' => 'Kommentaranzahl anzeigen',
                ];
                $ovHtml = '';
                foreach ($overviewFlags as $fk => $fl) {
                    $ovHtml .= '<tr><td>' . $e($fl) . '</td><td>' . $ynSel('flag_' . $fk, $flags[$fk] ?? 1) . '</td></tr>';
                }

                $detailFlags = [
                    'show_pic_thumb'    => 'Vorschau-Thumbnails unter dem Einzelbild anzeigen',
                    'show_pic_user'     => 'Uploader anzeigen',
                    'show_pic_date'     => 'Upload-Datum anzeigen',
                    'show_pic_hits'     => 'Aufrufe anzeigen',
                    'show_pic_comments' => 'Kommentare anzeigen',
                    'show_pic_size'     => 'Bildabmessungen (Pixel) anzeigen',
                    'show_pic_filesize' => 'Dateigröße anzeigen',
                    'show_pic_desc'     => 'Beschreibung anzeigen',
                    'show_pic_vote'     => 'Bewertung / Voting anzeigen',
                    'show_pic_id'       => 'Bild-ID anzeigen',
                    'show_pic_name'     => 'Bildtitel anzeigen',
                    'show_pic_tag'      => 'Stichwörter (Tags) anzeigen',
                    'show_ecard'        => 'E-Card senden erlauben',
                    'show_download'     => 'Original-Download anbieten',
                    'show_pic_exif'     => 'EXIF-Kamera-Daten anzeigen',
                    'show_pic_bb'       => 'Forum-BBCode-Box anzeigen',
                    'show_pic_share'    => 'Teilen-Link anzeigen',
                ];
                $dtHtml = '';
                foreach ($detailFlags as $fk => $fl) {
                    $dtHtml .= '<tr><td>' . $e($fl) . '</td><td>' . $ynSel('flag_' . $fk, $flags[$fk] ?? 1) . '</td></tr>';
                }

                $body = '<form method="post" action="index.php?route=gallery-admin&amp;tab=cats">'
                    . $csrf . '<input type="hidden" name="gal_acp_action" value="save_cat"><input type="hidden" name="cat_id" value="' . $cid . '">'
                    . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head" style="display:flex;justify-content:space-between;align-items:center;">'
                    . '<span>' . ($cid > 0 ? 'Kategorie #' . $cid . ' bearbeiten' : 'Neue Kategorie anlegen') . '</span>'
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery-admin&amp;tab=cats">&laquo; Zurück</a></div>'
                    . '<table class="mnc-table"><tbody>'
                    . '<tr><td style="width:42%;"><strong>Kategorie-Name</strong></td><td><input type="text" name="cat_name" value="' . $e((string)$ec['title']) . '" required style="width:100%;max-width:420px;"></td></tr>'
                    . '<tr><td><strong>Übergeordnete Kategorie &amp; Position</strong></td><td><select name="cat_sub">' . $parentOpts . '</select> &nbsp; Pos.: <input type="number" name="cat_order" value="' . (int)$ec['sorting'] . '" style="width:72px;"></td></tr>'
                    . '<tr><td><strong>Unterkategorien anzeigen</strong></td><td><select name="cat_sub_show">'
                    . '<option value="3"' . ((int)$ec['sub_show'] === 3 ? ' selected' : '') . '>Ja (mit Kategoriebild)</option>'
                    . '<option value="2"' . ((int)$ec['sub_show'] === 2 ? ' selected' : '') . '>Ja (untereinander)</option>'
                    . '<option value="1"' . ((int)$ec['sub_show'] === 1 ? ' selected' : '') . '>Ja (nebeneinander)</option>'
                    . '<option value="0"' . ((int)$ec['sub_show'] === 0 ? ' selected' : '') . '>Nein</option></select></td></tr>'
                    . '<tr><td><strong>Beschreibung</strong></td><td><textarea name="cat_desc" rows="3" style="width:100%;max-width:520px;">' . $e((string)$ec['description']) . '</textarea></td></tr>'
                    . '<tr><td><strong>Bildzählung</strong></td><td><select name="cat_count_type">'
                    . '<option value="1"' . ((int)$ec['count_type'] === 1 ? ' selected' : '') . '>Nur Hauptkategorie</option>'
                    . '<option value="2"' . ((int)$ec['count_type'] === 2 ? ' selected' : '') . '>Inkl. Unterkategorien</option></select></td></tr>'
                    . '<tr><td><strong>Eigene Bilder moderieren</strong></td><td>' . $ynSel('cat_owner_moderate', $ec['owner_moderate']) . '</td></tr>'
                    . '</tbody></table></div>'
                    . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Kategorie-Bild (Cover)</div>'
                    . '<table class="mnc-table"><tbody>'
                    . '<tr><td style="width:42%;"><strong>Cover-Typ</strong></td><td><select name="cat_image_type">'
                    . '<option value="1"' . ((int)$ec['cover_type'] === 1 ? ' selected' : '') . '>Kategoriesymbol</option>'
                    . '<option value="2"' . ((int)$ec['cover_type'] === 2 ? ' selected' : '') . '>Neuestes / Zufallsbild aus Kategorie</option>'
                    . '<option value="3"' . ((int)$ec['cover_type'] === 3 ? ' selected' : '') . '>Statisches Bild aus Kategorie</option></select></td></tr>'
                    . '<tr><td><strong>Kategoriesymbol</strong></td><td><select name="cat_image_symbol">' . $symOpts . '</select> &nbsp;<a href="index.php?route=gallery-admin&amp;tab=catimages">Symbole verwalten</a></td></tr>'
                    . '<tr><td><strong>Statisches Bild</strong></td><td>' . $statHtml . '</td></tr>'
                    . '</tbody></table></div>'
                    . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Rechte (alle 9 Rollen-Stufen)</div><table class="mnc-table"><tbody>' . $rHtml . '</tbody></table></div>'
                    . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Bilder-Übersicht (4 Schalter)</div><table class="mnc-table"><tbody>' . $ovHtml . '</tbody></table></div>'
                    . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Einzelbild-Ansicht (17 Schalter)</div><table class="mnc-table"><tbody>' . $dtHtml . '</tbody></table></div>'
                    . '<div style="display:flex;gap:10px;"><button type="submit" class="mnc-btn mnc-btn-primary">Kategorie speichern</button><a class="mnc-btn" href="index.php?route=gallery-admin&amp;tab=cats">Abbrechen</a></div>'
                    . '</form>';
            } else {
                $cntByCat = [];
                foreach ($db->fetchAll("SELECT category_id, COUNT(*) AS cnt FROM {$tPics} GROUP BY category_id") as $cr) {
                    $cntByCat[(int)$cr['category_id']] = (int)$cr['cnt'];
                }
                $typeLbl = [1 => 'Symbol', 2 => 'Zufall/Neuestes', 3 => 'Statisch'];
                $cRows = '';
                $hiddenCatDel = '';
                foreach ($allCats as $c) {
                    $cid = (int)$c['id'];
                    $pLbl = ((int)$c['parent_id'] > 0 && isset($catMap[(int)$c['parent_id']]))
                        ? ('<span class="mnc-muted">' . $e((string)$catMap[(int)$c['parent_id']]['title']) . ' &raquo; </span>')
                        : '';
                    $pCnt = (int)($cntByCat[$cid] ?? 0);
                    $cRows .= '<tr>'
                        . '<td>' . $pLbl . '<strong>' . $e((string)$c['title']) . '</strong>'
                        . '<div class="mnc-muted" style="font-size:0.78rem;">Cover: ' . ($typeLbl[(int)$c['cover_type']] ?? 'Standard') . ' &middot; Eigene mod.: ' . (!empty($c['owner_moderate']) ? 'Ja' : 'Nein') . '</div></td>'
                        . '<td style="text-align:center;"><input type="number" name="cat_sort[' . $cid . ']" value="' . (int)$c['sorting'] . '" style="width:62px;text-align:center;"></td>'
                        . '<td style="text-align:center;"><a href="index.php?route=gallery-admin&amp;tab=pics&amp;fcat=' . $cid . '"><strong>' . $pCnt . '</strong></a></td>'
                        . '<td style="font-size:0.82rem;">Lesen: <strong>' . $e(GalleryService::roleLabel($app, (string)$c['role_view'])) . '</strong> &middot; Upload: <strong>' . $e(GalleryService::roleLabel($app, (string)$c['role_upload'])) . '</strong> &middot; E-Card: <strong>' . $e(GalleryService::roleLabel($app, (string)$c['role_ecard'])) . '</strong></td>'
                        . '<td style="text-align:center;white-space:nowrap;"><span class="mnc-ico-free-grp">'
                        . '<a href="index.php?route=gallery-admin&amp;tab=cats&amp;editcat=' . $cid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                        . '<button type="submit" form="mnc_gal_delcat_' . $cid . '" class="mnc-ico-free-btn" onclick="return confirm(\'Kategorie #' . $cid . ' inkl. ' . $pCnt . ' Bild(ern) löschen?\');" title="Löschen">' . $icoDel . '</button>'
                        . '</span></td></tr>';
                    $hiddenCatDel .= '<form id="mnc_gal_delcat_' . $cid . '" method="post" action="index.php?route=gallery-admin&amp;tab=cats" style="display:none;">'
                        . $csrf . '<input type="hidden" name="gal_acp_action" value="delete_cat"><input type="hidden" name="cat_id" value="' . $cid . '"></form>';
                }
                if ($cRows === '') {
                    $cRows = '<tr><td colspan="5" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine Galerie-Kategorien angelegt.</td></tr>';
                }
                $body = '<div style="margin-bottom:10px;display:flex;gap:8px;flex-wrap:wrap;">'
                    . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=gallery-admin&amp;tab=cats&amp;newcat=1">+ Neue Kategorie anlegen</a>'
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery-admin&amp;tab=catimages">Kategoriesymbole verwalten</a></div>'
                    . '<form method="post" action="index.php?route=gallery-admin&amp;tab=cats">' . $csrf . '<input type="hidden" name="gal_acp_action" value="save_cat_sort">'
                    . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
                    . '<th>Kategorie</th><th style="width:82px;text-align:center;">Position</th><th style="width:74px;text-align:center;">Bilder</th><th>Rollenrechte</th><th style="width:92px;text-align:center;">Aktionen</th>'
                    . '</tr></thead><tbody>' . $cRows . '</tbody></table></div>'
                    . '<div style="margin-top:8px;text-align:right;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Sortierung speichern</button></div>'
                    . '</form>' . $hiddenCatDel;
            }
        }

        // ---------------------------------------------------------------------
        // TAB 5: KATEGORIESYMBOLE
        // ---------------------------------------------------------------------
        elseif ($tab === 'catimages') {
            $sRows = '';
            foreach ($symFiles as $sf) {
                $abs = GalleryService::rootDir() . (string)$cfg['catimages_path'] . $sf;
                $gs = @getimagesize($abs);
                $dim = (is_array($gs) && !empty($gs[0])) ? ((int)$gs[0] . ' &times; ' . (int)$gs[1] . ' px') : '–';
                $sz = GalleryService::formatBytes((int)(@filesize($abs) ?: 0));
                $src = '../' . (string)$cfg['catimages_path'] . rawurlencode($sf);
                $sRows .= '<tr>'
                    . '<td style="text-align:center;width:90px;"><img src="' . $e($src) . '" alt="" style="max-width:68px;max-height:48px;"></td>'
                    . '<td><strong>' . $e($sf) . '</strong></td>'
                    . '<td class="mnc-muted">' . $dim . ' &middot; ' . $sz . '</td>'
                    . '<td style="text-align:center;width:80px;">'
                    . '<form method="post" action="index.php?route=gallery-admin&amp;tab=catimages" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="gal_acp_action" value="delete_catimg"><input type="hidden" name="catimg_file" value="' . $e($sf) . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Symbol wirklich löschen?\');" title="Löschen">' . $icoDel . '</button></form>'
                    . '</td></tr>';
            }
            if ($sRows === '') {
                $sRows = '<tr><td colspan="4" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine Kategoriesymbole vorhanden.</td></tr>';
            }
            $body = '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Neues Kategoriesymbol hochladen (<code>' . $e((string)$cfg['catimages_path']) . '</code>)</div>'
                . '<form method="post" action="index.php?route=gallery-admin&amp;tab=catimages" enctype="multipart/form-data" style="padding:12px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">'
                . $csrf . '<input type="hidden" name="gal_acp_action" value="upload_catimg">'
                . '<input type="file" name="catimg_file" accept="image/jpeg,image/png,image/gif,image/webp" required>'
                . '<input type="text" name="catimg_name" placeholder="Optionaler Name (ohne Endung)">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Symbol hochladen</button></form></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="text-align:center;">Vorschau</th><th>Dateiname</th><th>Abmessungen / Größe</th><th style="text-align:center;">Aktion</th></tr></thead><tbody>' . $sRows . '</tbody></table></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 6: KOMMENTARE
        // ---------------------------------------------------------------------
        elseif ($tab === 'comments') {
            $editCommId = max(0, (int)$request->get('editcomm', 0));
            if ($editCommId > 0) {
                $ec = $db->fetchOne("SELECT * FROM {$tComm} WHERE id = ?", [$editCommId]);
                if ($ec !== null) {
                    $body .= '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Kommentar #' . $editCommId . ' bearbeiten</div>'
                        . '<form method="post" action="index.php?route=gallery-admin&amp;tab=comments" style="padding:12px;">'
                        . $csrf . '<input type="hidden" name="gal_acp_action" value="save_comm"><input type="hidden" name="comm_id" value="' . $editCommId . '">'
                        . '<textarea name="comm_text" rows="4" style="width:100%;">' . $e((string)$ec['body']) . '</textarea>'
                        . '<div style="margin-top:8px;display:flex;gap:8px;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button><a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery-admin&amp;tab=comments">Abbrechen</a></div>'
                        . '</form></div>';
                }
            }
            $comms = $db->fetchAll(
                "SELECT c.*, p.title AS pic_title, p.filename AS pic_filename, p.rating_avg, p.rating_count, p.views_count
                 FROM {$tComm} c LEFT JOIN {$tPics} p ON p.id = c.image_id
                 ORDER BY c.created_at DESC, c.id DESC LIMIT 100"
            );
            $uIds = array_values(array_filter(array_map(static fn(array $r): int => (int)$r['user_id'], $comms)));
            $uMap = GalleryService::loadUserMap($app, $uIds);
            $rows = '';
            foreach ($comms as $cm) {
                $cmId = (int)$cm['id'];
                $pid = (int)$cm['image_id'];
                $th = !empty($cm['pic_filename']) ? GalleryService::picUrl($cfg, $pid, (string)$cm['pic_filename'], true, '../') : '';
                $pCell = $th !== ''
                    ? '<a href="../index.php?route=gallery&amp;pic=' . $pid . '" target="_blank"><img src="' . $e($th) . '" alt="" style="max-width:96px;max-height:70px;border-radius:3px;"></a>'
                    : '#' . $pid;
                $auth = GalleryService::userLinkHtml($uMap, (int)$cm['user_id'], (string)($cm['author_name'] ?: 'Gast'), 'index.php?route=users&amp;edit=' . (int)$cm['user_id']);
                $rows .= '<tr>'
                    . '<td style="width:110px;text-align:center;">' . $pCell . '</td>'
                    . '<td style="width:165px;font-size:0.8rem;"><strong>Wertung:</strong> ' . ((int)($cm['rating_count'] ?? 0) > 0 ? number_format((float)$cm['rating_avg'], 1, ',', '.') . '/10' : '–') . '<br><strong>Hits:</strong> ' . (int)($cm['views_count'] ?? 0) . '</td>'
                    . '<td><div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--mnc-border);padding-bottom:4px;margin-bottom:6px;font-size:0.82rem;">'
                    . '<span>Von ' . $auth . ' am ' . date('d.m.Y H:i', (int)$cm['created_at']) . '</span>'
                    . '<span class="mnc-ico-free-grp">'
                    . '<a href="index.php?route=gallery-admin&amp;tab=comments&amp;editcomm=' . $cmId . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                    . '<form method="post" action="index.php?route=gallery-admin&amp;tab=comments" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="gal_acp_action" value="delete_comm"><input type="hidden" name="comm_id" value="' . $cmId . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Kommentar löschen?\');" title="Löschen">' . $icoDel . '</button></form>'
                    . '</span></div><div>' . Bbcode::toHtml((string)$cm['body'], true, true, true) . '</div></td></tr>';
            }
            if ($rows === '') {
                $rows = '<tr><td colspan="3" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine Bild-Kommentare vorhanden.</td></tr>';
            }
            $body .= '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="text-align:center;">Bild</th><th>Statistik</th><th>Kommentar</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 7: E-CARDS
        // ---------------------------------------------------------------------
        elseif ($tab === 'ecards') {
            $editEcId = max(0, (int)$request->get('editecard', 0));
            if ($editEcId > 0) {
                $ee = $db->fetchOne("SELECT * FROM {$tEcards} WHERE id = ?", [$editEcId]);
                if ($ee !== null) {
                    $body .= '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">E-Card #' . $editEcId . ' bearbeiten</div>'
                        . '<form method="post" action="index.php?route=gallery-admin&amp;tab=ecards" style="padding:12px;">'
                        . $csrf . '<input type="hidden" name="gal_acp_action" value="save_ecard"><input type="hidden" name="ecard_id" value="' . $editEcId . '">'
                        . '<div class="mnc-form-row"><label>Betreff</label><input type="text" name="ecard_headline" value="' . $e((string)$ee['headline']) . '" style="width:100%;"></div>'
                        . '<div class="mnc-form-row"><label>Nachricht</label><textarea name="ecard_text" rows="4" style="width:100%;">' . $e((string)$ee['message']) . '</textarea></div>'
                        . '<div style="margin-top:8px;display:flex;gap:8px;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button><a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery-admin&amp;tab=ecards">Abbrechen</a></div>'
                        . '</form></div>';
                }
            }
            $ecards = $db->fetchAll(
                "SELECT e.*, p.filename AS pic_filename, p.title AS pic_title
                 FROM {$tEcards} e LEFT JOIN {$tPics} p ON p.id = e.image_id
                 ORDER BY e.created_at DESC, e.id DESC LIMIT 100"
            );
            $rows = '';
            foreach ($ecards as $ec) {
                $eid = (int)$ec['id'];
                $pid = (int)$ec['image_id'];
                $th = !empty($ec['pic_filename']) ? GalleryService::picUrl($cfg, $pid, (string)$ec['pic_filename'], true, '../') : '';
                $pCell = $th !== ''
                    ? '<a href="../index.php?route=gallery&amp;pic=' . $pid . '" target="_blank"><img src="' . $e($th) . '" alt="" style="max-width:96px;max-height:76px;border-radius:3px;"></a>'
                    : '#' . $pid;
                $rows .= '<tr>'
                    . '<td style="width:110px;text-align:center;">' . $pCell . '</td>'
                    . '<td style="width:240px;font-size:0.8rem;">An: <strong>' . $e((string)$ec['receiver_name']) . '</strong><br><span class="mnc-muted">' . $e((string)$ec['receiver_email']) . '</span><br><br>Von: <strong>' . $e((string)$ec['sender_name']) . '</strong><br><span class="mnc-muted">' . $e((string)$ec['sender_email']) . '</span></td>'
                    . '<td><div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--mnc-border);padding-bottom:4px;margin-bottom:6px;font-size:0.82rem;">'
                    . '<span>Am ' . date('d.m.Y H:i', (int)$ec['created_at']) . '</span>'
                    . '<span class="mnc-ico-free-grp">'
                    . '<a href="../index.php?route=gallery&amp;mode=ecard-show&amp;card=' . rawurlencode((string)$ec['token']) . '" target="_blank" class="mnc-ico-free-btn" title="E-Card ansehen">' . $icoEye . '</a>'
                    . '<a href="index.php?route=gallery-admin&amp;tab=ecards&amp;editecard=' . $eid . '" class="mnc-ico-free-btn" title="Bearbeiten">' . $icoEdit . '</a>'
                    . '<form method="post" action="index.php?route=gallery-admin&amp;tab=ecards" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="gal_acp_action" value="delete_ecard"><input type="hidden" name="ecard_id" value="' . $eid . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'E-Card löschen?\');" title="Löschen">' . $icoDel . '</button></form>'
                    . '</span></div>'
                    . (!empty($ec['headline']) ? '<div style="font-weight:700;margin-bottom:4px;">' . $e((string)$ec['headline']) . '</div>' : '')
                    . '<div>' . Bbcode::toHtml((string)$ec['message'], true, true, false) . '</div></td></tr>';
            }
            if ($rows === '') {
                $rows = '<tr><td colspan="3" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine E-Cards versendet.</td></tr>';
            }
            $body .= '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="text-align:center;">Bild</th><th>Empfänger &amp; Absender</th><th>E-Card</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 8: EINSTELLUNGEN (ALLE 7 SEKTIONEN!)
        // ---------------------------------------------------------------------
        elseif ($tab === 'settings') {
            $sel = static function (string $name, array $opts, mixed $cur) use ($e): string {
                $out = '<select name="' . $e($name) . '">';
                foreach ($opts as $k => $l) {
                    $out .= '<option value="' . $e((string)$k) . '"' . ((string)$cur === (string)$k ? ' selected' : '') . '>' . $e($l) . '</option>';
                }
                return $out . '</select>';
            };
            $wmPos = [
                1 => 'oben links', 2 => 'oben mitte', 3 => 'oben rechts',
                4 => 'mitte links', 5 => 'mitte mitte', 6 => 'mitte rechts',
                7 => 'unten links', 8 => 'unten mitte', 9 => 'unten rechts',
            ];
            $catSort = [0 => 'Manuelle Position', 1 => 'Titel abwärts', 2 => 'Titel aufwärts', 3 => 'ID abwärts', 4 => 'ID aufwärts'];
            $picSort = [0 => 'Titel abwärts', 1 => 'Titel aufwärts', 2 => 'Datum abwärts (Neueste)', 3 => 'Datum aufwärts', 4 => 'ID abwärts', 5 => 'ID aufwärts'];

            $body = '<form method="post" action="index.php?route=gallery-admin&amp;tab=settings">' . $csrf
                . '<input type="hidden" name="gal_acp_action" value="save_settings">'

                // Sektion 1: Allgemein
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">1. Allgemeine Galerie-Einstellungen</div><table class="mnc-table"><tbody>'
                . '<tr><td style="width:45%;">Galerie-Name</td><td><input type="text" name="config_name" value="' . $e((string)$cfg['config_name']) . '" style="width:100%;max-width:360px;"></td></tr>'
                . '<tr><td>PN-Benachrichtigung bei Uploads / Kommentaren / Meldungen</td><td>' . $ynSel('im_notify', $cfg['im_notify']) . '</td></tr>'
                . '<tr><td>PN-Empfänger (User-IDs, je Zeile/Komma)</td><td><textarea name="notify_im" rows="2" style="width:240px;">' . $e((string)$cfg['notify_im']) . '</textarea></td></tr>'
                . '<tr><td>E-Card E-Mail-Typ</td><td>' . $sel('ecard_type', [1 => 'Nur Abruf-Link', 2 => 'Komplett inkl. Text'], $cfg['ecard_type']) . '</td></tr>'
                . '<tr><td>Kommentare pro Seite</td><td><input type="number" name="config_comm_show" value="' . (int)$cfg['config_comm_show'] . '" min="1" max="100" style="width:78px;"></td></tr>'
                . '<tr><td>Favoriten erlauben</td><td>' . $ynSel('favorites', $cfg['favorites']) . '</td></tr>'
                . '<tr><td>Bilder melden erlauben</td><td>' . $ynSel('report', $cfg['report']) . '</td></tr>'
                . '<tr><td>Lightbox-Zoom aktivieren</td><td>' . $ynSel('lightbox', $cfg['lightbox']) . '</td></tr>'
                . '<tr><td>Gäste-Captcha (Anti-SPAM)</td><td>' . $ynSel('show_captcha', $cfg['show_captcha']) . '</td></tr>'
                . '<tr><td>Seitentitel (Präfix / Übersicht / Suffix)</td><td style="display:flex;gap:6px;flex-wrap:wrap;"><input type="text" name="title_prefix" value="' . $e((string)$cfg['title_prefix']) . '" placeholder="Präfix" style="width:130px;"><input type="text" name="title_galerie" value="' . $e((string)$cfg['title_galerie']) . '" placeholder="Übersicht" style="width:160px;"><input type="text" name="title_suffix" value="' . $e((string)$cfg['title_suffix']) . '" placeholder="Suffix" style="width:130px;"></td></tr>'
                . '</tbody></table></div>'

                // Sektion 2: Wasserzeichen
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">2. Wasserzeichen</div><table class="mnc-table"><tbody>'
                . '<tr><td style="width:45%;">Wasserzeichen beim Upload einbetten</td><td>' . $ynSel('watermark', $cfg['watermark']) . '</td></tr>'
                . '<tr><td>Wasserzeichen-Datei (relativ zu <code>uploads/gallery/</code>)</td><td><input type="text" name="watermark_path" value="' . $e((string)$cfg['watermark_path']) . '" placeholder="z. B. watermark.png" style="width:280px;"></td></tr>'
                . '<tr><td>Position &amp; Transparenz</td><td>' . $sel('watermark_position', $wmPos, $cfg['watermark_position']) . ' &nbsp; Deckkraft: <input type="number" name="watermark_transparent" value="' . (int)$cfg['watermark_transparent'] . '" min="5" max="100" style="width:72px;"> %</td></tr>'
                . '</tbody></table></div>'

                // Sektion 3: Globale Rechte
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">3. Globale Rollen-Rechte</div><table class="mnc-table"><tbody>'
                . '<tr><td style="width:45%;">Galerie sehen</td><td><select name="view_rights">' . GalleryService::renderRoleOptions($app, (string)$cfg['view_rights']) . '</select></td></tr>'
                . '<tr><td>Bilder sehen</td><td><select name="pics_rights">' . GalleryService::renderRoleOptions($app, (string)$cfg['pics_rights']) . '</select></td></tr>'
                . '<tr><td>Upload</td><td><select name="upload_rights">' . GalleryService::renderRoleOptions($app, (string)$cfg['upload_rights']) . '</select></td></tr>'
                . '<tr><td>Kommentare schreiben</td><td><select name="comm_rights">' . GalleryService::renderRoleOptions($app, (string)$cfg['comm_rights']) . '</select></td></tr>'
                . '<tr><td>E-Cards senden</td><td><select name="ecard_rights">' . GalleryService::renderRoleOptions($app, (string)$cfg['ecard_rights']) . '</select></td></tr>'
                . '<tr><td>Kategorien anlegen</td><td><select name="createcat_rights">' . GalleryService::renderRoleOptions($app, (string)$cfg['createcat_rights']) . '</select></td></tr>'
                . '</tbody></table></div>'

                // Sektion 4: Startseiten-Blöcke
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">4. Startseiten-Blöcke</div><table class="mnc-table"><tbody>'
                . '<tr><td style="width:45%;">Neueste Bilder (anzeigen / Anzahl / Spalten)</td><td>' . $ynSel('menu_show_new', $cfg['menu_show_new']) . ' &nbsp; Anzahl: <input type="number" name="menu_show_new_count" value="' . (int)$cfg['menu_show_new_count'] . '" min="1" max="48" style="width:64px;"> &nbsp; Spalten: <input type="number" name="menu_show_new_cols" value="' . (int)$cfg['menu_show_new_cols'] . '" min="1" max="6" style="width:58px;"></td></tr>'
                . '<tr><td>Top-Bilder (anzeigen / Anzahl / Spalten)</td><td>' . $ynSel('menu_show_top', $cfg['menu_show_top']) . ' &nbsp; Anzahl: <input type="number" name="menu_show_top_count" value="' . (int)$cfg['menu_show_top_count'] . '" min="1" max="48" style="width:64px;"> &nbsp; Spalten: <input type="number" name="menu_show_top_cols" value="' . (int)$cfg['menu_show_top_cols'] . '" min="1" max="6" style="width:58px;"></td></tr>'
                . '<tr><td>Flop-Bilder (anzeigen / Anzahl / Spalten)</td><td>' . $ynSel('menu_show_flop', $cfg['menu_show_flop']) . ' &nbsp; Anzahl: <input type="number" name="menu_show_flop_count" value="' . (int)$cfg['menu_show_flop_count'] . '" min="1" max="48" style="width:64px;"> &nbsp; Spalten: <input type="number" name="menu_show_flop_cols" value="' . (int)$cfg['menu_show_flop_cols'] . '" min="1" max="6" style="width:58px;"></td></tr>'
                . '<tr><td>Neueste Kommentare (anzeigen / Anzahl)</td><td>' . $ynSel('menu_show_comment', $cfg['menu_show_comment']) . ' &nbsp; Anzahl: <input type="number" name="menu_show_comment_count" value="' . (int)$cfg['menu_show_comment_count'] . '" min="1" max="50" style="width:64px;"></td></tr>'
                . '</tbody></table></div>'

                // Sektion 5: Listen
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">5. Sonderseiten &amp; Listen</div><table class="mnc-table"><tbody>'
                . '<tr><td style="width:45%;">Neueste / Top / Flop (Anzahl Bilder)</td><td>Neueste: <input type="number" name="show_new_count" value="' . (int)$cfg['show_new_count'] . '" min="4" max="100" style="width:68px;"> &nbsp; Top: <input type="number" name="show_top_count" value="' . (int)$cfg['show_top_count'] . '" min="4" max="100" style="width:68px;"> &nbsp; Flop: <input type="number" name="show_flop_count" value="' . (int)$cfg['show_flop_count'] . '" min="4" max="100" style="width:68px;"></td></tr>'
                . '<tr><td>Kommentar-Seite (Anzahl)</td><td><input type="number" name="show_comment_count" value="' . (int)$cfg['show_comment_count'] . '" min="5" max="100" style="width:68px;"></td></tr>'
                . '</tbody></table></div>'

                // Sektion 6: Kategorien
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">6. Kategorie-Einstellungen</div><table class="mnc-table"><tbody>'
                . '<tr><td style="width:45%;">Kategorien pro Seite / Spalten</td><td>Pro Seite: <input type="number" name="config_cat_show" value="' . (int)$cfg['config_cat_show'] . '" min="4" max="100" style="width:68px;"> &nbsp; Spalten: <input type="number" name="cat_cols" value="' . (int)$cfg['cat_cols'] . '" min="1" max="4" style="width:58px;"></td></tr>'
                . '<tr><td>Kategoriebild anzeigen (Haupt- / Unterkategorien)</td><td>Hauptkat.: ' . $ynSel('cat_image_show', $cfg['cat_image_show']) . ' &nbsp; Unterkat.: ' . $ynSel('sub_cat_image_show', $cfg['sub_cat_image_show']) . '</td></tr>'
                . '<tr><td>Sortierung (Haupt- / Unterkategorien)</td><td>Hauptkat.: ' . $sel('cats_sort', $catSort, $cfg['cats_sort']) . ' &nbsp; Unterkat.: ' . $sel('subcats_sort', $catSort, $cfg['subcats_sort']) . '</td></tr>'
                . '</tbody></table></div>'

                // Sektion 7: Bilder & Thumbnails
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">7. Bilder-, Upload- &amp; Thumbnail-Einstellungen</div><table class="mnc-table"><tbody>'
                . '<tr><td style="width:45%;">Max. Bildauflösung (B &times; H px) &amp; Dateigröße (KB)</td><td><input type="number" name="pic_width" value="' . (int)$cfg['pic_width'] . '" min="320" max="4096" style="width:76px;"> &times; <input type="number" name="pic_height" value="' . (int)$cfg['pic_height'] . '" min="240" max="4096" style="width:76px;"> px &nbsp;|&nbsp; <input type="number" name="pic_size" value="' . (int)$cfg['pic_size'] . '" min="100" max="25600" style="width:78px;"> KB</td></tr>'
                . '<tr><td>Bilder pro Seite / Spalten / Freischaltungspflicht</td><td>Pro Seite: <input type="number" name="config_pics_show" value="' . (int)$cfg['config_pics_show'] . '" min="4" max="100" style="width:68px;"> &nbsp; Spalten: <input type="number" name="pics_cols" value="' . (int)$cfg['pics_cols'] . '" min="1" max="6" style="width:58px;"> &nbsp; Freischaltung: ' . $ynSel('pics_activate', $cfg['pics_activate']) . '</td></tr>'
                . '<tr><td>Standard-Sortierung / Max. gleichzeitige Uploads / Qualität</td><td>' . $sel('pics_sort', $picSort, $cfg['pics_sort']) . ' &nbsp; Max.: <input type="number" name="pic_max_upload" value="' . (int)$cfg['pic_max_upload'] . '" min="1" max="30" style="width:58px;"> &nbsp; Qual.: <input type="number" name="pic_quality" value="' . (int)$cfg['pic_quality'] . '" min="50" max="100" style="width:60px;"> %</td></tr>'
                . '<tr><td>EXIF-Daten &amp; Forum-BBCode</td><td>EXIF: ' . $ynSel('exif_active', $cfg['exif_active']) . ' &nbsp; BBCode: ' . $ynSel('pics_bbcode', $cfg['pics_bbcode']) . '</td></tr>'
                . '<tr><td>Thumbnail-Größe (B &times; H px) &amp; Qualität</td><td><input type="number" name="thumb_width" value="' . (int)$cfg['thumb_width'] . '" min="80" max="960" style="width:72px;"> &times; <input type="number" name="thumb_height" value="' . (int)$cfg['thumb_height'] . '" min="60" max="960" style="width:72px;"> px &nbsp;|&nbsp; <input type="number" name="thumb_quality" value="' . (int)$cfg['thumb_quality'] . '" min="50" max="100" style="width:60px;"> %</td></tr>'
                . '<tr><td>Vorschau-Streifen unter Einzelbild (je Seite &amp; Breite)</td><td>Je Seite: ' . $sel('no_thumb_pic', [1 => '1', 2 => '2', 3 => '3'], $cfg['no_thumb_pic']) . ' &nbsp; Breite: <input type="number" name="size_thumb_pic" value="' . (int)$cfg['size_thumb_pic'] . '" min="60" max="240" style="width:68px;"> px</td></tr>'
                . '<tr><td>Verzeichnisse (Bilder / Thumbs / Symbole / FTP)</td><td style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;">'
                . '<input type="text" name="pics_path" value="' . $e((string)$cfg['pics_path']) . '" title="Bilder-Pfad">'
                . '<input type="text" name="thumb_path" value="' . $e((string)$cfg['thumb_path']) . '" title="Thumb-Pfad">'
                . '<input type="text" name="catimages_path" value="' . $e((string)$cfg['catimages_path']) . '" title="Symbole-Pfad">'
                . '<input type="text" name="ftp_path" value="' . $e((string)$cfg['ftp_path']) . '" title="FTP-Pfad"></td></tr>'
                . '</tbody></table></div>'
                . '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary">Alle Einstellungen speichern</button>'
                . '<button type="submit" form="mnc_gal_regen_thumbs" class="mnc-btn" onclick="return confirm(\'Alle Thumbnails jetzt in aktueller Auflösung neu aus den Originalbildern generieren?\');">Alle Thumbnails neu generieren</button>'
                . '</div></form>'
                . '<form id="mnc_gal_regen_thumbs" method="post" action="index.php?route=gallery-admin&amp;tab=settings" style="display:none;">'
                . $csrf . '<input type="hidden" name="gal_acp_action" value="regen_thumbs"></form>';
        }

        $acpCss = '<style>'
            . '.mnc-gal-acp-wrap .mnc-card{padding:0 !important;overflow:hidden;}'
            . '.mnc-gal-acp-wrap .mnc-card-head{background:var(--mnc-header-bg,linear-gradient(180deg,var(--mnc-primary,#1f6e38) 0%,var(--mnc-primary-dark,#144d26) 100%));color:#fff !important;font-weight:700;font-size:0.9rem;letter-spacing:0.15px;padding:8px 13px;border-bottom:2px solid var(--mnc-accent,#4ad660);display:flex;align-items:center;justify-content:space-between;gap:8px;}'
            . '.mnc-gal-acp-wrap .mnc-card-head a,.mnc-gal-acp-wrap .mnc-card-head span,.mnc-gal-acp-wrap .mnc-card-head code{color:#fff !important;}'
            . '.mnc-gal-acp-wrap .mnc-card-head .mnc-btn{background:rgba(255,255,255,0.16);border-color:rgba(255,255,255,0.4);color:#fff !important;}'
            . '.mnc-gal-acp-wrap .mnc-card .mnc-table{margin:0;border:0;}'
            . '.mnc-gal-acp-wrap .mnc-card .mnc-table td:first-child{font-weight:600;color:var(--mnc-text);}'
            . '.mnc-gal-acp-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--mnc-border);}'
            . '.mnc-gal-acp-tab{display:inline-flex;align-items:center;padding:5px 11px;border-radius:4px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text);font-size:0.83rem;font-weight:600;text-decoration:none;}'
            . '.mnc-gal-acp-tab:hover{border-color:var(--mnc-primary);color:var(--mnc-primary);}'
            . '.mnc-gal-acp-tab.is-active{background:var(--mnc-primary);border-color:var(--mnc-primary);color:#fff;}'
            . '.mnc-ico-free-grp{display:inline-flex;align-items:center;gap:8px;}'
            . '.mnc-ico-free-btn{background:transparent !important;border:0 !important;padding:2px !important;margin:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;box-shadow:none !important;}'
            . '.mnc-ico-free-btn:hover{transform:scale(1.12);}'
            . '.mnc-gal-edit-card{margin-bottom:14px;border-radius:6px;border:1px solid var(--mnc-border,#d8e0e8);background:#fff;box-shadow:0 1px 3px rgba(15,23,42,0.06);}'
            . '.mnc-gal-edit-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e5b27) 0%,var(--mnc-acp-head-bot,#15451d) 100%);color:#fff;font-weight:700;font-size:0.88rem;padding:9px 14px;letter-spacing:0.1px;}'
            . '.mnc-gal-edit-table{width:100%;border-collapse:collapse;margin:0;}'
            . '.mnc-gal-edit-table tr:last-child td{border-bottom:0;}'
            . '.mnc-gal-edit-lbl{width:26%;min-width:185px;background:#f8fafc;color:var(--mnc-text,#1e293b);font-weight:700;font-size:0.84rem;padding:10px 14px;vertical-align:top;border-bottom:1px solid var(--mnc-border,#e2e8f0);}'
            . '.mnc-gal-edit-lbl label{margin:0;font-weight:700;display:inline-block;padding-top:4px;}'
            . '.mnc-gal-edit-val{background:#fff;padding:10px 14px;vertical-align:top;border-bottom:1px solid var(--mnc-border,#e2e8f0);}'
            . '.mnc-gal-edit-prev{display:inline-flex;align-items:flex-end;gap:6px;flex-wrap:wrap;}'
            . '.mnc-gal-edit-thumb{display:block;max-width:150px;max-height:160px;border-radius:2px;border:1px solid var(--mnc-border,#d8e0e8);}'
            . '.mnc-gal-edit-fname{font-size:0.84rem;color:var(--mnc-text,#1e293b);line-height:1.3;}'
            . '.mnc-gal-edit-input{width:340px;max-width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:0.85rem;background:#fff;color:#0f172a;box-sizing:border-box;}'
            . '.mnc-gal-edit-select{min-width:190px;max-width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:0.85rem;background:#fff;color:#0f172a;}'
            . '.mnc-gal-edit-textarea{width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:0.85rem;background:#fff;color:#0f172a;min-height:80px;resize:vertical;box-sizing:border-box;font-family:inherit;}'
            . '.mnc-gal-edit-input:focus,.mnc-gal-edit-select:focus,.mnc-gal-edit-textarea:focus{outline:none;border-color:var(--mnc-primary,#1f6e38);box-shadow:0 0 0 2px rgba(31,110,56,0.14);}'
            . '.mnc-gal-edit-catrow{display:flex;flex-wrap:wrap;align-items:center;gap:12px;}'
            . '.mnc-gal-edit-check,.mnc-gal-edit-radio{display:inline-flex;align-items:center;gap:6px;margin:0;font-size:0.85rem;font-weight:400;color:var(--mnc-text,#1e293b);cursor:pointer;}'
            . '.mnc-gal-edit-radios{display:flex;flex-wrap:wrap;align-items:center;gap:16px;padding-top:2px;}'
            . '.mnc-gal-edit-foot{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e5b27) 0%,var(--mnc-acp-head-bot,#15451d) 100%);padding:8px 14px;display:flex;justify-content:center;align-items:center;gap:16px;}'
            . '.mnc-gal-edit-save{background:var(--mnc-primary,#2f8f3b);color:#fff;border:1px solid rgba(255,255,255,0.22);border-radius:5px;padding:5px 15px;font-size:0.84rem;font-weight:700;cursor:pointer;line-height:1.3;}'
            . '.mnc-gal-edit-save:hover{filter:brightness(1.08);}'
            . '.mnc-gal-edit-cancel{color:#fff !important;font-size:0.84rem;font-weight:700;text-decoration:none;}'
            . '.mnc-gal-edit-cancel:hover{text-decoration:underline;}'
            . '@media(max-width:720px){.mnc-gal-edit-table,.mnc-gal-edit-table tbody,.mnc-gal-edit-table tr,.mnc-gal-edit-lbl,.mnc-gal-edit-val{display:block;width:100%;min-width:0;box-sizing:border-box;}.mnc-gal-edit-lbl{border-bottom:0;padding-bottom:4px;}.mnc-gal-edit-val{padding-top:4px;}}'
            . '</style>';

        $content = $acpCss
            . '<div class="mnc-gal-acp-wrap">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">'
            . '<p class="mnc-muted" style="margin:0;">Verwaltung der Bildergalerie 2.0 (HTML5-Upload, FTP-Import, Kategorien, Symbole, Kommentare, E-Cards &amp; Einstellungen).</p>'
            . '<a class="mnc-btn mnc-btn-sm" href="../index.php?route=gallery" target="_blank">' . $icoEye . ' Galerie im Frontend öffnen</a>'
            . '</div>'
            . $tabBar
            . $body
            . '</div>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Bildergalerie',
            'content'   => $content,
        ]));
    }
}
