<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Gallery;

require_once __DIR__ . '/GalleryService.php';
require_once __DIR__ . '/GalleryAdminRenderer.php';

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

/**
 * 1-Klick-AddOn #8: Bildergalerie 2.0 – 100 % Clean-Room, 0 Kürzungen, 0 Core-Patches.
 * Alle 13 Frontend-Ansichten + E-Card-System + Vollbild-Diashow + 8-Tab-ACP + Widget + Profil-Tab.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('gallery.manage', 'Bildergalerie, Kategorien & E-Cards verwalten');
        $manager->registerAdminMenuGroup('gallery', 'Bildergalerie', 'image', 20);
        $manager->registerAdminMenu('gallery', 'gallery-admin', 'Aktive Bilder', 'image', 'gallery.manage', 10);
        $manager->registerAdminMenu('gallery', 'gallery-admin&tab=inactive', 'Inaktive / Wartend', 'clock', 'gallery.manage', 20);
        $manager->registerAdminMenu('gallery', 'gallery-admin&tab=ftp', 'FTP-Import', 'upload', 'gallery.manage', 30);
        $manager->registerAdminMenu('gallery', 'gallery-admin&tab=cats', 'Kategorien', 'folder', 'gallery.manage', 40);
        $manager->registerAdminMenu('gallery', 'gallery-admin&tab=catimages', 'Kategoriesymbole', 'palette', 'gallery.manage', 50);
        $manager->registerAdminMenu('gallery', 'gallery-admin&tab=comments', 'Kommentare', 'message-square', 'gallery.manage', 60);
        $manager->registerAdminMenu('gallery', 'gallery-admin&tab=ecards', 'E-Cards', 'mail', 'gallery.manage', 70);
        $manager->registerAdminMenu('gallery', 'gallery-admin&tab=settings', 'Einstellungen', 'settings', 'gallery.manage', 80);

        $manager->frontendRouter()->add('gallery', fn(Request $r, App $app): Response => $this->handleFrontend($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('gallery-comment', fn(Request $r, App $app): Response => $this->handleLegacyComment($r, $app), ['POST']);
        $manager->adminRouter()->add('gallery-admin', static fn(Request $r, AdminApp $admin): Response => GalleryAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'gallery.manage');

        // Seitenbox-Widget: Neueste Galeriebilder + Zähler
        $manager->registerWidget('gallery_latest_box', 'Bildergalerie', function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery">Zur Bildergalerie</a>';
            }
            return $this->renderSidebarWidget($app);
        }, 'right');

        // Theme-bewusstes Galerie-CSS
        $manager->events()->listen('layout.before_header', static function (string $html): string {
            return $html . self::frontendCss();
        }, 28);

        // Profil-Tab: Foren & Galerie
        $manager->events()->listen('profile.forum_tab_label', static fn(string $label): string => 'Foren & Galerie', 10);
        $manager->events()->listen('profile.forum_tab_extra', function (string $html, array $profile, App $app): string {
            return $this->renderProfileExtra($html, $profile, $app);
        }, 10);
    }

    public function install(Database $db, Config $config): void
    {
        GalleryService::ensureSchema($db);
        $config->save($db, 'plug_gallery_enabled', true, GalleryService::CONFIG_GROUP);
        if ($config->get(GalleryService::CONFIG_KEY, null) === null) {
            GalleryService::saveConfig($db, $config, GalleryService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $config->save($db, 'plug_gallery_enabled', false, GalleryService::CONFIG_GROUP);
    }

    // =========================================================================
    // 1. SEITENBOX-WIDGET & PROFIL-TAB
    // =========================================================================

    private function renderSidebarWidget(App $app): string
    {
        $db = $app->db();
        GalleryService::ensureSchema($db);
        $cfg = GalleryService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        if (!GalleryService::hasRole($app, (string)$cfg['view_rights'])) {
            return '<p class="mnc-muted" style="margin:0;">Bitte anmelden, um die Galerie zu sehen.</p>';
        }

        $allCats = GalleryService::allCategories($db, $cfg);
        $visIds = [];
        foreach ($allCats as $c) {
            if (GalleryService::hasRole($app, (string)$c['role_view'])) {
                $visIds[] = (int)$c['id'];
            }
        }
        if ($visIds === []) {
            return '<p class="mnc-muted" style="margin:0 0 6px;">Noch keine Bilder vorhanden.</p>'
                . '<div style="text-align:right;font-size:0.78rem;"><a href="index.php?route=gallery">Zur Galerie &raquo;</a></div>';
        }

        $tPics = $db->table(GalleryService::TABLE_PICS);
        $ph = implode(',', array_fill(0, count($visIds), '?'));
        $totalPics = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph})", $visIds) ?? 0);
        $rows = $db->fetchAll(
            "SELECT id, title, filename FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph}) ORDER BY created_at DESC, id DESC LIMIT 6",
            $visIds
        );

        if ($rows === []) {
            return '<p class="mnc-muted" style="margin:0 0 6px;">Noch keine Bilder vorhanden.</p>'
                . '<div style="text-align:right;font-size:0.78rem;"><a href="index.php?route=gallery">Zur Galerie &raquo;</a></div>';
        }

        $thumbs = '';
        foreach ($rows as $img) {
            $pid = (int)$img['id'];
            $tit = trim((string)($img['title'] ?: $img['filename']));
            $src = GalleryService::picUrl($cfg, $pid, (string)$img['filename'], true);
            $thumbs .= '<a href="index.php?route=gallery&amp;pic=' . $pid . '" title="' . $e($tit) . '" class="mnc-gal-w-tile">'
                . '<img src="' . $e($src) . '" alt="' . $e($tit) . '"></a>';
        }

        return '<div class="mnc-gal-w-grid">' . $thumbs . '</div>'
            . '<div class="mnc-gal-w-foot"><span><strong>' . $totalPics . '</strong> Bilder &middot; <strong>' . count($visIds) . '</strong> Kat.</span>'
            . '<a href="index.php?route=gallery">Zur Galerie &raquo;</a></div>';
    }

    /** @param array<string, mixed> $profile */
    private function renderProfileExtra(string $html, array $profile, App $app): string
    {
        $uid = (int)($profile['id'] ?? 0);
        if ($uid <= 0) {
            return $html;
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        try {
            $db = $app->db();
            GalleryService::ensureSchema($db);
            $cfg = GalleryService::getConfig($app->config());
            $tPics = $db->table(GalleryService::TABLE_PICS);
            $tCats = $db->table(GalleryService::TABLE_CATS);

            $cnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPics} WHERE user_id = ? AND is_active = 1", [$uid]) ?? 0);
            $days = max(1.0, (time() - max(1, (int)($profile['created_at'] ?? time()))) / 86400.0);
            $perDay = number_format($cnt / $days, 1, ',', '.');

            $rows = $db->fetchAll(
                "SELECT p.id, p.category_id, p.title, p.filename, p.created_at, c.title AS cat_title, c.role_view
                 FROM {$tPics} p INNER JOIN {$tCats} c ON c.id = p.category_id
                 WHERE p.user_id = ? AND p.is_active = 1
                 ORDER BY p.created_at DESC, p.id DESC LIMIT 8",
                [$uid]
            );
            $latest = null;
            foreach ($rows as $r) {
                if (GalleryService::hasRole($app, (string)$r['role_view'])) {
                    $latest = $r;
                    break;
                }
            }
            if ($latest !== null) {
                $pid = (int)$latest['id'];
                $tit = trim((string)($latest['title'] ?: $latest['filename']));
                $thumb = GalleryService::picUrl($cfg, $pid, (string)$latest['filename'], true);
                $full = GalleryService::picUrl($cfg, $pid, (string)$latest['filename'], false);
                $latestCell = '<div style="display:flex;align-items:center;gap:10px;">'
                    . '<a href="' . $e($full) . '" data-mnc-lightbox="1" title="' . $e($tit) . '" style="display:inline-flex;width:46px;height:46px;border-radius:5px;border:1px solid var(--mnc-border);overflow:hidden;flex-shrink:0;">'
                    . '<img src="' . $e($thumb) . '" alt="' . $e($tit) . '" style="width:100%;height:100%;object-fit:cover;display:block;"></a>'
                    . '<div><a href="index.php?route=gallery&amp;pic=' . $pid . '" style="font-weight:700;">' . $e($tit) . '</a>'
                    . '<div class="mnc-muted" style="font-size:0.75rem;">in <a href="index.php?route=gallery&amp;cat=' . (int)$latest['category_id'] . '">' . $e((string)$latest['cat_title']) . '</a></div></div></div>';
            } else {
                $latestCell = '<span class="mnc-muted">Noch keine Galeriebilder hochgeladen.</span>';
            }

            return $html
                . '<div class="mnc-prof-subcard">'
                . '<div class="mnc-prof-subcard-head">Bildergalerie-Aktivität</div>'
                . '<table class="mnc-prof-info-tbl"><tbody>'
                . '<tr><th>Hochgeladene Bilder</th><td><strong>' . $cnt . '</strong> <span class="mnc-muted">(' . $e($perDay) . ' pro Tag)</span>'
                . ($cnt > 0 ? ' &middot; <a href="index.php?route=gallery&amp;mode=users&amp;uid=' . $uid . '">Alle ansehen</a>' : '')
                . '</td></tr>'
                . '<tr><th>Zuletzt hochgeladen</th><td>' . $latestCell . '</td></tr>'
                . '</tbody></table></div>';
        } catch (\Throwable) {
            return $html;
        }
    }

    // =========================================================================
    // 2. FRONTEND-CONTROLLER (ALLE 13 MODI + E-CARDS + DIASHOW)
    // =========================================================================

    private function handleLegacyComment(Request $request, App $app): Response
    {
        $picId = max(0, (int)$request->post('image_id', 0));
        if ($picId <= 0 || !Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
            Session::flash('error', 'Ungültige Anfrage.');
            return Response::redirect('index.php?route=gallery');
        }
        $body = trim((string)$request->post('body', ''));
        if ($body === '') {
            Session::flash('error', 'Bitte geben Sie einen Kommentar ein.');
            return Response::redirect('index.php?route=gallery&pic=' . $picId);
        }
        $db = $app->db();
        GalleryService::ensureSchema($db);
        $uid = $app->auth()->id();
        $author = $uid > 0 ? (string)($app->auth()->user()['username'] ?? 'Mitglied') : 'Gast';
        $db->execute(
            'INSERT INTO ' . $db->table(GalleryService::TABLE_COMMENTS) . ' (image_id, user_id, author_name, body, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$picId, $uid, substr($author, 0, 80), $body, substr($request->clientIp(), 0, 45), time()]
        );
        Session::flash('success', 'Kommentar wurde gespeichert.');
        return Response::redirect('index.php?route=gallery&pic=' . $picId);
    }

    private function handleFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        GalleryService::ensureSchema($db);
        $cfg = GalleryService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $curUid = $app->auth()->id();
        $isGalAdmin = $app->auth()->can('gallery.manage') || $app->auth()->hasMinRole('mod');

        $mode = strtolower(trim((string)$request->get('mode', '')));
        $catId = max(0, (int)$request->get('cat', (int)$request->get('album', 0)));
        $picId = max(0, (int)$request->get('pic', (int)$request->get('image', 0)));

        // E-Card-Abruf immer über Token erlauben (auch für Gäste, die den Link per Mail erhalten)
        if ($mode === 'ecard-show') {
            return $this->renderEcardShow($request, $app, $cfg);
        }

        if (!GalleryService::hasRole($app, (string)$cfg['view_rights'])) {
            return $this->renderShell($app, $cfg, 'Zugriff verweigert', '<div class="mnc-alert mnc-alert-error">Sie besitzen keine Leserechte für die Bildergalerie. Bitte melden Sie sich an.</div>', '', '', '');
        }

        if ($mode === '') {
            if ($picId > 0) {
                $mode = 'pic';
            } elseif ($catId > 0) {
                $mode = 'cat';
            } else {
                $mode = 'cats';
            }
        }

        $tCats = $db->table(GalleryService::TABLE_CATS);
        $tPics = $db->table(GalleryService::TABLE_PICS);
        $tComm = $db->table(GalleryService::TABLE_COMMENTS);
        $tFavs = $db->table(GalleryService::TABLE_FAVS);

        // Alle Kategorien laden & nach Rechten filtern
        $allCats = GalleryService::allCategories($db, $cfg);
        $visibleCats = [];
        $uploadableCats = [];
        $childrenByParent = [];
        foreach ($allCats as $c) {
            $cid = (int)$c['id'];
            if (GalleryService::hasRole($app, (string)$c['role_view'])) {
                $visibleCats[$cid] = $c;
                $childrenByParent[(int)$c['parent_id']][] = $c;
                if (GalleryService::hasRole($app, (string)$cfg['upload_rights']) && GalleryService::hasRole($app, (string)$c['role_upload'])) {
                    $uploadableCats[$cid] = $c;
                }
            }
        }
        $visibleCatIds = array_keys($visibleCats);

        // Sortier-Optionen
        $sortMap = [
            'newest'  => 'created_at DESC, id DESC',
            'oldest'  => 'created_at ASC, id ASC',
            'popular' => 'views_count DESC, id DESC',
            'rating'  => 'rating_avg DESC, rating_count DESC, id DESC',
            'name'    => 'title ASC, filename ASC',
        ];
        $defaultSort = match ((int)($cfg['pics_sort'] ?? 2)) {
            0, 1 => 'name',
            3, 5 => 'oldest',
            default => 'newest',
        };
        $sortKey = strtolower(trim((string)$request->get('sort', $defaultSort)));
        if (!isset($sortMap[$sortKey])) {
            $sortKey = $defaultSort;
        }
        $sortQ = '&amp;sort=' . rawurlencode($sortKey);

        // =====================================================================
        // POST-AKTIONEN IM FRONTEND
        // =====================================================================
        if ($request->method() === 'POST') {
            if (!Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
                Session::flash('error', 'Ungültiges Sicherheitstoken (CSRF). Bitte erneut versuchen.');
                return Response::redirect('index.php?route=gallery');
            }

            $act = (string)$request->post('gal_action', '');

            // A) 1–10-Punkte-Bewertung
            if ($act === 'vote') {
                $vPic = max(0, (int)$request->post('pic_id', 0));
                $score = max(1, min(10, (int)$request->post('score', 10)));
                $pic = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ? AND is_active = 1", [$vPic]);
                if ($pic !== null && isset($visibleCats[(int)$pic['category_id']])) {
                    $pCat = $visibleCats[(int)$pic['category_id']];
                    if (GalleryService::hasRole($app, (string)$pCat['role_vote'])) {
                        $res = GalleryService::voteImage($db, $vPic, $score, $curUid, $request->clientIp());
                        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
                    } else {
                        Session::flash('error', 'Keine Bewertungsrechte für diese Kategorie.');
                    }
                }
                return Response::redirect('index.php?route=gallery&pic=' . $vPic . '&sort=' . rawurlencode($sortKey));
            }

            // B) Favorit umschalten
            if ($act === 'fav' && $curUid > 0 && !empty($cfg['favorites'])) {
                $fPic = max(0, (int)$request->post('pic_id', 0));
                $ex = $db->fetchOne("SELECT id FROM {$tFavs} WHERE image_id = ? AND user_id = ?", [$fPic, $curUid]);
                if ($ex !== null) {
                    $db->execute("DELETE FROM {$tFavs} WHERE id = ?", [(int)$ex['id']]);
                    Session::flash('success', 'Bild wurde aus Ihren Favoriten entfernt.');
                } elseif ($fPic > 0) {
                    $db->execute("INSERT INTO {$tFavs} (image_id, user_id, created_at) VALUES (?, ?, ?)", [$fPic, $curUid, time()]);
                    Session::flash('success', 'Bild wurde zu Ihren Favoriten hinzugefügt.');
                }
                if ((int)$request->post('return_favs', 0) === 1) {
                    return Response::redirect('index.php?route=gallery&mode=favorites');
                }
                return Response::redirect('index.php?route=gallery&pic=' . $fPic . '&sort=' . rawurlencode($sortKey));
            }

            // C) Kommentar speichern
            if ($act === 'comment') {
                $cPic = max(0, (int)$request->post('pic_id', 0));
                $cBody = trim((string)$request->post('body', ''));
                $pic = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ? AND is_active = 1", [$cPic]);
                if ($pic !== null && isset($visibleCats[(int)$pic['category_id']])) {
                    $pCat = $visibleCats[(int)$pic['category_id']];
                    if (GalleryService::hasRole($app, (string)$cfg['comm_rights']) && GalleryService::hasRole($app, (string)$pCat['role_comment_post'])) {
                        if ($curUid <= 0 && !empty($cfg['show_captcha']) && !$app->captcha()->verify($request)) {
                            Session::flash('error', 'Sicherheitsabfrage (Captcha) war nicht korrekt.');
                        } elseif ($cBody === '') {
                            Session::flash('error', 'Bitte geben Sie einen Kommentartext ein.');
                        } else {
                            $author = $curUid > 0
                                ? (string)($app->auth()->user()['username'] ?? 'Mitglied')
                                : (trim((string)$request->post('author_name', '')) ?: 'Gast');
                            $db->execute(
                                "INSERT INTO {$tComm} (image_id, user_id, author_name, body, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?)",
                                [$cPic, $curUid, substr($author, 0, 80), $cBody, substr($request->clientIp(), 0, 45), time()]
                            );
                            $pNm = trim((string)($pic['title'] ?: $pic['filename']));
                            GalleryService::notifyAdmins(
                                $app,
                                $cfg,
                                'Neuer Galerie-Kommentar: ' . $pNm,
                                "{$author} hat das Bild \"{$pNm}\" (#{$cPic}) kommentiert:\n\n{$cBody}\n\nLink: index.php?route=gallery&pic={$cPic}",
                                $curUid
                            );
                            Session::flash('success', 'Ihr Kommentar wurde gespeichert.');
                        }
                    }
                }
                return Response::redirect('index.php?route=gallery&pic=' . $cPic . '&sort=' . rawurlencode($sortKey));
            }

            // D) Kommentar löschen
            if ($act === 'delete_comment') {
                $cmId = max(0, (int)$request->post('comment_id', 0));
                $cRow = $db->fetchOne("SELECT id, image_id, user_id FROM {$tComm} WHERE id = ?", [$cmId]);
                if ($cRow !== null && ($isGalAdmin || ($curUid > 0 && (int)$cRow['user_id'] === $curUid))) {
                    $db->execute("DELETE FROM {$tComm} WHERE id = ?", [$cmId]);
                    Session::flash('success', 'Kommentar wurde gelöscht.');
                    return Response::redirect('index.php?route=gallery&pic=' . (int)$cRow['image_id']);
                }
                return Response::redirect('index.php?route=gallery');
            }

            // E) Bild melden (PN an konfigurierte Admins)
            if ($act === 'report' && !empty($cfg['report'])) {
                $rPic = max(0, (int)$request->post('pic_id', 0));
                $reason = trim((string)$request->post('report_reason', ''));
                $pic = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ? AND is_active = 1", [$rPic]);
                if ($pic !== null && isset($visibleCats[(int)$pic['category_id']])) {
                    $pCat = $visibleCats[(int)$pic['category_id']];
                    if (GalleryService::hasRole($app, (string)$pCat['role_report'])) {
                        if ($reason === '') {
                            Session::flash('error', 'Bitte einen Grund für die Meldung angeben.');
                        } else {
                            $who = $curUid > 0 ? (string)($app->auth()->user()['username'] ?? 'Mitglied') : 'Gast';
                            $pNm = trim((string)($pic['title'] ?: $pic['filename']));
                            $repCfg = $cfg;
                            $repCfg['im_notify'] = 1;
                            if (trim((string)($repCfg['notify_im'] ?? '')) === '') {
                                $repCfg['notify_im'] = '1';
                            }
                            GalleryService::notifyAdmins(
                                $app,
                                $repCfg,
                                'Bild gemeldet: #' . $rPic . ' ' . $pNm,
                                "Gemeldet von: {$who}\nBild: #{$rPic} ({$pNm})\nGrund: {$reason}\n\nLink: index.php?route=gallery&pic={$rPic}",
                                $curUid
                            );
                            Session::flash('success', 'Vielen Dank! Ihre Meldung wurde an die Administration weitergeleitet.');
                        }
                    }
                }
                return Response::redirect('index.php?route=gallery&pic=' . $rPic);
            }

            // F) Eigene Bilder moderieren (Bearbeiten / Löschen)
            if (($act === 'owner_save' || $act === 'owner_delete') && $curUid > 0) {
                $mPic = max(0, (int)$request->post('pic_id', 0));
                $pic = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ?", [$mPic]);
                if ($pic !== null && isset($visibleCats[(int)$pic['category_id']])) {
                    $pCat = $visibleCats[(int)$pic['category_id']];
                    $canMod = $isGalAdmin || (!empty($pCat['owner_moderate']) && (int)$pic['user_id'] === $curUid);
                    if ($canMod) {
                        if ($act === 'owner_save') {
                            $db->execute(
                                "UPDATE {$tPics} SET title = ?, tags = ?, description = ? WHERE id = ?",
                                [
                                    substr(trim((string)$request->post('mod_name', '')), 0, 240),
                                    substr(trim((string)$request->post('mod_tag', '')), 0, 250),
                                    trim((string)$request->post('mod_desc', '')),
                                    $mPic,
                                ]
                            );
                            Session::flash('success', 'Bilddetails wurden aktualisiert.');
                            return Response::redirect('index.php?route=gallery&pic=' . $mPic);
                        }
                        if (GalleryService::deleteImage($db, $cfg, $mPic)) {
                            Session::flash('success', 'Bild #' . $mPic . ' wurde gelöscht.');
                            return Response::redirect('index.php?route=gallery&cat=' . (int)$pic['category_id']);
                        }
                    }
                }
                return Response::redirect('index.php?route=gallery');
            }

            // G) HTML5 Multi-Upload im Frontend
            if ($act === 'upload' && $uploadableCats !== []) {
                $upCat = max(0, (int)$request->post('upload_cat', 0));
                $files = $_FILES['gal_files'] ?? null;
                if (!isset($uploadableCats[$upCat])) {
                    Session::flash('error', 'Sie besitzen keine Upload-Rechte für die gewählte Kategorie.');
                } elseif (!is_array($files) || empty($files['name'])) {
                    Session::flash('error', 'Bitte mindestens eine Bilddatei auswählen.');
                } else {
                    $names = (array)$files['name'];
                    $tmps = (array)$files['tmp_name'];
                    $sizes = (array)$files['size'];
                    $errs = (array)$files['error'];
                    $maxFiles = max(1, min(30, (int)($cfg['pic_max_upload'] ?? 20)));
                    $titleBase = trim((string)$request->post('upload_title', ''));
                    $descBase = trim((string)$request->post('upload_desc', ''));
                    $tagBase = trim((string)$request->post('upload_tag', ''));
                    $autoActive = ($isGalAdmin || (int)($cfg['pics_activate'] ?? 0) !== 1) ? 1 : 0;

                    $ok = 0;
                    $fail = [];
                    $total = min(count($names), $maxFiles);
                    for ($i = 0; $i < $total; $i++) {
                        if ((int)($errs[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        $useTitle = ($titleBase !== '' && $total > 1) ? ($titleBase . ' (' . ($i + 1) . ')') : $titleBase;
                        $res = GalleryService::handleSingleUpload($db, $cfg, [
                            'name'     => (string)($names[$i] ?? ''),
                            'tmp_name' => (string)($tmps[$i] ?? ''),
                            'size'     => (int)($sizes[$i] ?? 0),
                            'error'    => (int)($errs[$i] ?? UPLOAD_ERR_NO_FILE),
                        ], $upCat, $curUid, [
                            'title'       => $useTitle,
                            'description' => $descBase,
                            'tags'        => $tagBase,
                            'active'      => $autoActive,
                        ]);
                        if ($res['ok']) {
                            $ok++;
                        } else {
                            $fail[] = (string)($names[$i] ?? '') . ': ' . $res['error'];
                        }
                    }
                    if ($ok > 0) {
                        $who = $curUid > 0 ? (string)($app->auth()->user()['username'] ?? 'Mitglied') : 'Gast';
                        $cName = (string)($uploadableCats[$upCat]['title'] ?? ('#' . $upCat));
                        GalleryService::notifyAdmins(
                            $app,
                            $cfg,
                            'Neuer Galerie-Upload (' . $ok . ' Bild/er)',
                            "{$who} hat {$ok} Bild(er) in der Kategorie \"{$cName}\" hochgeladen."
                            . ($autoActive === 0 ? "\nHinweis: Wartet auf Freischaltung im ACP." : '')
                            . "\n\nLink: index.php?route=gallery&cat={$upCat}",
                            $curUid
                        );
                        $wait = $autoActive === 0 ? ' Die Bilder werden nach Freischaltung durch einen Administrator sichtbar.' : '';
                        Session::flash('success', $ok . ' Bild(er) erfolgreich hochgeladen!' . $wait);
                    }
                    if ($fail !== []) {
                        Session::flash('error', implode(' | ', $fail));
                    }
                }
                return Response::redirect('index.php?route=gallery&mode=upload&cat=' . $upCat);
            }

            // H) E-Card absenden
            if ($act === 'send_ecard') {
                $ePic = max(0, (int)$request->post('pic_id', 0));
                $pic = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ? AND is_active = 1", [$ePic]);
                if ($pic !== null && isset($visibleCats[(int)$pic['category_id']])) {
                    $pCat = $visibleCats[(int)$pic['category_id']];
                    if (GalleryService::hasRole($app, (string)$cfg['ecard_rights']) && GalleryService::hasRole($app, (string)$pCat['role_ecard'])) {
                        $res = GalleryService::createAndSendEcard(
                            $app,
                            $cfg,
                            $ePic,
                            (string)$request->post('sender_name', ''),
                            (string)$request->post('sender_email', ''),
                            (string)$request->post('receiver_name', ''),
                            (string)$request->post('receiver_email', ''),
                            (string)$request->post('headline', ''),
                            (string)$request->post('message', '')
                        );
                        if ($res['ok']) {
                            Session::flash('success', 'E-Card wurde erfolgreich versendet!');
                            return Response::redirect('index.php?route=gallery&mode=ecard-show&card=' . rawurlencode($res['token']));
                        }
                        Session::flash('error', $res['error']);
                    }
                }
                return Response::redirect('index.php?route=gallery&mode=ecard&pic=' . $ePic);
            }
        }

        // =====================================================================
        // STATISTIK & ZÄHLER FÜR KATEGORIEN
        // =====================================================================
        $directCounts = [];
        $latestByCat = [];
        $picById = [];
        $totalVisiblePics = 0;

        if ($visibleCatIds !== []) {
            $ph = implode(',', array_fill(0, count($visibleCatIds), '?'));
            foreach ($db->fetchAll("SELECT category_id, COUNT(*) AS cnt FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph}) GROUP BY category_id", $visibleCatIds) as $cr) {
                $directCounts[(int)$cr['category_id']] = (int)$cr['cnt'];
                $totalVisiblePics += (int)$cr['cnt'];
            }
            // Neuestes Bild je Kategorie (für Cover-Typ 2)
            $allLatest = $db->fetchAll(
                "SELECT id, category_id, filename, title FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph}) ORDER BY created_at DESC, id DESC",
                $visibleCatIds
            );
            foreach ($allLatest as $lp) {
                $cid = (int)$lp['category_id'];
                if (!isset($latestByCat[$cid])) {
                    $latestByCat[$cid] = $lp;
                }
            }
            // Statische Cover-Bilder vorladen
            $staticIds = [];
            foreach ($visibleCats as $vc) {
                if ((int)$vc['cover_image_id'] > 0) {
                    $staticIds[] = (int)$vc['cover_image_id'];
                }
            }
            if ($staticIds !== []) {
                $staticIds = array_values(array_unique($staticIds));
                $phS = implode(',', array_fill(0, count($staticIds), '?'));
                foreach ($db->fetchAll("SELECT id, filename, title FROM {$tPics} WHERE id IN ({$phS})", $staticIds) as $sp) {
                    $picById[(int)$sp['id']] = $sp;
                }
            }
        }

        // Rekursive Unterkategorie-IDs & Gesamtzähler
        $descendantIds = [];
        $collectDesc = static function (int $parent) use (&$collectDesc, $childrenByParent): array {
            $out = [];
            foreach ($childrenByParent[$parent] ?? [] as $ch) {
                $id = (int)$ch['id'];
                $out[] = $id;
                foreach ($collectDesc($id) as $sub) {
                    $out[] = $sub;
                }
            }
            return $out;
        };
        $totalCounts = [];
        foreach ($visibleCatIds as $cid) {
            $desc = $collectDesc($cid);
            $descendantIds[$cid] = $desc;
            $sum = (int)($directCounts[$cid] ?? 0);
            foreach ($desc as $d) {
                $sum += (int)($directCounts[$d] ?? 0);
            }
            $totalCounts[$cid] = $sum;
        }

        // Navigations-Tabs
        $navLinks = [
            ['mode' => 'cats',     'url' => 'index.php?route=gallery',               'label' => 'Kategorien'],
            ['mode' => 'new',      'url' => 'index.php?route=gallery&amp;mode=new',      'label' => 'Neueste'],
            ['mode' => 'top',      'url' => 'index.php?route=gallery&amp;mode=top',      'label' => 'Top'],
            ['mode' => 'flop',     'url' => 'index.php?route=gallery&amp;mode=flop',     'label' => 'Flop'],
            ['mode' => 'popular',  'url' => 'index.php?route=gallery&amp;mode=popular',  'label' => 'Beliebteste'],
            ['mode' => 'comments', 'url' => 'index.php?route=gallery&amp;mode=comments', 'label' => 'Kommentare'],
            ['mode' => 'users',    'url' => 'index.php?route=gallery&amp;mode=users',    'label' => 'Benutzer'],
            ['mode' => 'stats',    'url' => 'index.php?route=gallery&amp;mode=stats',    'label' => 'Statistik'],
        ];
        if ($curUid > 0 && !empty($cfg['favorites'])) {
            $navLinks[] = ['mode' => 'favorites', 'url' => 'index.php?route=gallery&amp;mode=favorites', 'label' => 'Favoriten'];
        }
        if ($uploadableCats !== []) {
            $navLinks[] = ['mode' => 'upload', 'url' => 'index.php?route=gallery&amp;mode=upload', 'label' => '+ Hochladen'];
        }
        $navLinks[] = ['mode' => 'search', 'url' => 'index.php?route=gallery&amp;mode=search', 'label' => 'Suche', 'break_before' => true];

        $navHtml = '<div class="mnc-gal-tabs">';
        foreach ($navLinks as $nl) {
            if (!empty($nl['break_before'])) {
                $navHtml .= '<span class="mnc-gal-tab-break" aria-hidden="true"></span>';
            }
            $act = ($mode === $nl['mode'] || ($mode === 'cat' && $nl['mode'] === 'cats')) ? ' is-active' : '';
            $navHtml .= '<a class="mnc-gal-tab' . $act . '" href="' . $nl['url'] . '">' . $e($nl['label']) . '</a>';
        }
        $navHtml .= '</div>';

        $galTitle = trim((string)($cfg['config_name'] ?: 'Bilder-Galerie'));
        $breadcrumb = '<a href="index.php?route=gallery">' . $e($galTitle) . '</a>';
        $pageTitle = $galTitle;
        $bodyHtml = '';
        $slideshowHtml = '';

        // Helper: Bild-Grid rendern
        $renderPicGrid = function (array $pics, bool $showFavRemove = false, string $sQuery = '') use ($app, $db, $cfg, $visibleCats, $tComm, $e): string {
            if ($pics === []) {
                return '<div class="mnc-gal-empty">In dieser Ansicht sind derzeit keine Bilder vorhanden.</div>';
            }
            $pIds = [];
            $uIds = [];
            foreach ($pics as $p) {
                $pIds[] = (int)$p['id'];
                if ((int)$p['user_id'] > 0) {
                    $uIds[] = (int)$p['user_id'];
                }
            }
            $uMap = GalleryService::loadUserMap($app, $uIds);
            $cMap = [];
            if ($pIds !== []) {
                $ph = implode(',', array_fill(0, count($pIds), '?'));
                foreach ($db->fetchAll("SELECT image_id, COUNT(*) AS cnt FROM {$tComm} WHERE image_id IN ({$ph}) GROUP BY image_id", $pIds) as $cr) {
                    $cMap[(int)$cr['image_id']] = (int)$cr['cnt'];
                }
            }

            $icoEye = Icons::svg('eye', 13);
            $icoMsg = Icons::svg('message-square', 13);
            $icoZoom = Icons::svg('search', 14, 'mnc-ico', 'In Lightbox öffnen');
            $csrf = GalleryService::csrfInput();
            $cols = max(2, min(6, (int)($cfg['pics_cols'] ?? 4)));

            $out = '<div class="mnc-gal-grid" style="--mnc-gal-cols:' . $cols . ';">';
            foreach ($pics as $p) {
                $pid = (int)$p['id'];
                $pCid = (int)$p['category_id'];
                $cObj = $visibleCats[$pCid] ?? [];
                $pName = trim((string)($p['title'] ?: $p['filename']));
                $thumbU = GalleryService::picUrl($cfg, $pid, (string)$p['filename'], true);
                $fullU = GalleryService::picUrl($cfg, $pid, (string)$p['filename'], false);
                $detU = 'index.php?route=gallery&amp;pic=' . $pid . $sQuery;

                $metaParts = [];
                if (!empty($cObj['title'])) {
                    $metaParts[] = $e((string)$cObj['title']);
                }
                if (GalleryService::catFlag($cObj, 'show_user', true)) {
                    $metaParts[] = GalleryService::userLinkHtml($uMap, (int)$p['user_id'], 'Gast');
                }
                if (GalleryService::catFlag($cObj, 'show_date', true) && (int)$p['created_at'] > 0) {
                    $metaParts[] = date('d.m.Y', (int)$p['created_at']);
                }

                $statHtml = '';
                if (GalleryService::catFlag($cObj, 'show_hits', true)) {
                    $statHtml .= '<span>' . $icoEye . ' ' . (int)$p['views_count'] . '</span>';
                }
                if (GalleryService::catFlag($cObj, 'show_comments', true)) {
                    $statHtml .= '<span>' . $icoMsg . ' ' . (int)($cMap[$pid] ?? 0) . '</span>';
                }

                $out .= '<div class="mnc-gal-card">'
                    . '<div class="mnc-gal-thumb">'
                    . '<a href="' . $detU . '" title="' . $e($pName) . '"><img src="' . $e($thumbU) . '" alt="' . $e($pName) . '"></a>'
                    . (!empty($cfg['lightbox']) ? '<a class="mnc-gal-zoom" href="' . $e($fullU) . '" data-mnc-lightbox="1" title="' . $e($pName) . '">' . $icoZoom . '</a>' : '')
                    . '</div>'
                    . '<div class="mnc-gal-card-body">'
                    . '<div class="mnc-gal-card-title"><a href="' . $detU . '">' . $e($pName) . '</a></div>'
                    . ($metaParts !== [] ? '<div class="mnc-gal-card-sub">' . implode(' &middot; ', $metaParts) . '</div>' : '')
                    . ($statHtml !== '' ? '<div class="mnc-gal-card-stats">' . $statHtml . '</div>' : '')
                    . '<div>' . GalleryService::renderStars((float)$p['rating_avg'], (int)$p['rating_count']) . '</div>';

                if ($showFavRemove) {
                    $out .= '<form method="post" action="index.php?route=gallery&amp;mode=favorites" style="margin-top:6px;">'
                        . $csrf . '<input type="hidden" name="gal_action" value="fav"><input type="hidden" name="pic_id" value="' . $pid . '"><input type="hidden" name="return_favs" value="1">'
                        . '<button type="submit" class="mnc-btn mnc-btn-sm" style="width:100%;">Aus Favoriten entfernen</button></form>';
                }
                $out .= '</div></div>';
            }
            $out .= '</div>';
            return $out;
        };

        // =====================================================================
        // ANSICHT 1: KATEGORIEN-ÜBERSICHT & EINZELKATEGORIE
        // =====================================================================
        if ($mode === 'cats' || $mode === 'cat') {
            $curCat = ($mode === 'cat' && isset($visibleCats[$catId])) ? $visibleCats[$catId] : null;
            if ($mode === 'cat' && $curCat === null) {
                $bodyHtml = '<div class="mnc-alert mnc-alert-error">Diese Kategorie existiert nicht oder Sie haben keine Leserechte.</div>';
            } else {
                if ($curCat !== null) {
                    $pPar = (int)$curCat['parent_id'];
                    if ($pPar > 0 && isset($visibleCats[$pPar])) {
                        $breadcrumb .= ' &raquo; <a href="index.php?route=gallery&amp;cat=' . $pPar . '">' . $e((string)$visibleCats[$pPar]['title']) . '</a>';
                    }
                    $breadcrumb .= ' &raquo; <strong>' . $e((string)$curCat['title']) . '</strong>';
                    $pageTitle = (string)$curCat['title'] . ' – ' . $galTitle;
                }

                $parentKey = $curCat !== null ? (int)$curCat['id'] : 0;
                $catsShow = $childrenByParent[$parentKey] ?? [];
                if ($catsShow !== []) {
                    $catCols = max(1, min(4, (int)($cfg['cat_cols'] ?? 2)));
                    $bodyHtml .= '<div class="mnc-gal-cat-grid" style="--mnc-gal-cat-cols:' . $catCols . ';">';
                    foreach ($catsShow as $c) {
                        $cid = (int)$c['id'];
                        $cName = $e((string)$c['title']);
                        $cDesc = trim((string)($c['description'] ?? ''));
                        $cCnt = ((int)$c['count_type'] === 1) ? (int)($directCounts[$cid] ?? 0) : (int)($totalCounts[$cid] ?? 0);
                        $showCov = ($parentKey === 0) ? !empty($cfg['cat_image_show']) : !empty($cfg['sub_cat_image_show']);
                        $cov = $showCov ? GalleryService::resolveCategoryCover($c, $cfg, $picById, $latestByCat, $descendantIds) : ['url' => '', 'is_symbol' => false];

                        $subHtml = '';
                        if ((int)$c['sub_show'] > 0 && !empty($childrenByParent[$cid])) {
                            $sLinks = [];
                            foreach ($childrenByParent[$cid] as $sc) {
                                $scId = (int)$sc['id'];
                                $sLinks[] = '<a href="index.php?route=gallery&amp;cat=' . $scId . '">' . $e((string)$sc['title']) . ' (' . (int)($totalCounts[$scId] ?? 0) . ')</a>';
                            }
                            $sep = ((int)$c['sub_show'] === 2) ? '<br>' : ' &middot; ';
                            $subHtml = '<div class="mnc-gal-subcats">Unterkategorien: ' . implode($sep, $sLinks) . '</div>';
                        }

                        $covInner = $cov['url'] !== ''
                            ? '<img src="' . $e($cov['url']) . '" alt="' . $cName . '"' . ($cov['is_symbol'] ? ' class="is-sym"' : '') . '>'
                            : '<span class="mnc-gal-cov-empty">' . Icons::svg('image', 28) . '</span>';

                        $bodyHtml .= '<div class="mnc-gal-cat-card">'
                            . '<a class="mnc-gal-cat-cov" href="index.php?route=gallery&amp;cat=' . $cid . '">' . $covInner
                            . '<span class="mnc-gal-cat-badge">' . $cCnt . ' ' . ($cCnt === 1 ? 'Bild' : 'Bilder') . '</span></a>'
                            . '<div class="mnc-gal-cat-info">'
                            . '<div class="mnc-gal-cat-title"><a href="index.php?route=gallery&amp;cat=' . $cid . '">' . $cName . '</a></div>'
                            . ($cDesc !== '' ? '<div class="mnc-gal-cat-desc">' . $e($cDesc) . '</div>' : '')
                            . $subHtml
                            . '</div></div>';
                    }
                    $bodyHtml .= '</div>';
                }

                // Bilder in gewählter Kategorie
                if ($curCat !== null) {
                    $perPage = max(8, min(100, (int)($cfg['config_pics_show'] ?? 36)));
                    $page = max(1, (int)$request->get('page', 1));
                    $totalInCat = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tPics} WHERE category_id = ? AND is_active = 1", [$catId]) ?? 0);
                    $totalPages = max(1, (int)ceil($totalInCat / $perPage));
                    if ($page > $totalPages) {
                        $page = $totalPages;
                    }
                    $offset = ($page - 1) * $perPage;

                    $catPics = $db->fetchAll(
                        "SELECT * FROM {$tPics} WHERE category_id = ? AND is_active = 1 ORDER BY {$sortMap[$sortKey]} LIMIT {$perPage} OFFSET {$offset}",
                        [$catId]
                    );

                    if ($totalInCat > 0) {
                        $allSlides = $db->fetchAll(
                            "SELECT id, title, filename FROM {$tPics} WHERE category_id = ? AND is_active = 1 ORDER BY {$sortMap[$sortKey]}",
                            [$catId]
                        );
                        $slideshowHtml = $this->buildSlideshowHtml($allSlides, $cfg, $sortQ);
                    }

                    $toolbar = '<div class="mnc-gal-toolbar">'
                        . '<div><strong>' . $totalInCat . ' ' . ($totalInCat === 1 ? 'Bild' : 'Bilder') . '</strong> in dieser Kategorie</div>'
                        . '<div class="mnc-gal-toolbar-r">'
                        . ($totalInCat > 0 ? '<button type="button" class="mnc-btn mnc-btn-sm mnc-btn-primary" onclick="mncGalSlideOpen(' . $offset . ');">&#9654; Diashow</button>' : '')
                        . '<form method="get" action="index.php" style="display:inline-flex;align-items:center;gap:5px;">'
                        . '<input type="hidden" name="route" value="gallery"><input type="hidden" name="cat" value="' . $catId . '">'
                        . '<select name="sort" onchange="this.form.submit();">'
                        . '<option value="newest"' . ($sortKey === 'newest' ? ' selected' : '') . '>Neueste zuerst</option>'
                        . '<option value="oldest"' . ($sortKey === 'oldest' ? ' selected' : '') . '>Älteste zuerst</option>'
                        . '<option value="popular"' . ($sortKey === 'popular' ? ' selected' : '') . '>Meistgesehen</option>'
                        . '<option value="rating"' . ($sortKey === 'rating' ? ' selected' : '') . '>Bestbewertet</option>'
                        . '<option value="name"' . ($sortKey === 'name' ? ' selected' : '') . '>Name A–Z</option>'
                        . '</select></form>'
                        . (isset($uploadableCats[$catId]) ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery&amp;mode=upload&amp;cat=' . $catId . '">+ Hochladen</a>' : '')
                        . '</div></div>';

                    $pager = '';
                    if ($totalPages > 1) {
                        $pl = [];
                        for ($pg = 1; $pg <= $totalPages; $pg++) {
                            $pl[] = ($pg === $page) ? ('<strong>[' . $pg . ']</strong>') : ('<a href="index.php?route=gallery&amp;cat=' . $catId . $sortQ . '&amp;page=' . $pg . '">' . $pg . '</a>');
                        }
                        $pager = '<div class="mnc-gal-pager">Seite: ' . implode(' ', $pl) . '</div>';
                    }

                    if ($totalInCat > 0 || $catsShow === []) {
                        $bodyHtml .= $toolbar . $renderPicGrid($catPics, false, $sortQ) . $pager;
                    }
                } elseif ($visibleCatIds !== []) {
                    // Startseiten-Blöcke (Neueste / Top / Flop / Letzte Kommentare)
                    $ph = implode(',', array_fill(0, count($visibleCatIds), '?'));
                    if (!empty($cfg['menu_show_new'])) {
                        $lim = max(1, min(24, (int)($cfg['menu_show_new_count'] ?? 4)));
                        $latest = $db->fetchAll("SELECT * FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph}) ORDER BY created_at DESC, id DESC LIMIT {$lim}", $visibleCatIds);
                        if ($latest !== []) {
                            $bodyHtml .= '<div class="mnc-gal-sec-head"><strong>Neueste Bilder</strong><a href="index.php?route=gallery&amp;mode=new">Alle anzeigen &raquo;</a></div>'
                                . $renderPicGrid($latest);
                        }
                    }
                    if (!empty($cfg['menu_show_top'])) {
                        $lim = max(1, min(24, (int)($cfg['menu_show_top_count'] ?? 4)));
                        $top = $db->fetchAll("SELECT * FROM {$tPics} WHERE is_active = 1 AND rating_count > 0 AND category_id IN ({$ph}) ORDER BY rating_avg DESC, rating_count DESC LIMIT {$lim}", $visibleCatIds);
                        if ($top !== []) {
                            $bodyHtml .= '<div class="mnc-gal-sec-head"><strong>Top bewertete Bilder</strong><a href="index.php?route=gallery&amp;mode=top">Alle anzeigen &raquo;</a></div>'
                                . $renderPicGrid($top);
                        }
                    }
                    if (!empty($cfg['menu_show_flop'])) {
                        $lim = max(1, min(24, (int)($cfg['menu_show_flop_count'] ?? 4)));
                        $flop = $db->fetchAll("SELECT * FROM {$tPics} WHERE is_active = 1 AND rating_count > 0 AND category_id IN ({$ph}) ORDER BY rating_avg ASC, rating_count DESC LIMIT {$lim}", $visibleCatIds);
                        if ($flop !== []) {
                            $bodyHtml .= '<div class="mnc-gal-sec-head"><strong>Flop bewertete Bilder</strong><a href="index.php?route=gallery&amp;mode=flop">Alle anzeigen &raquo;</a></div>'
                                . $renderPicGrid($flop);
                        }
                    }
                    if (!empty($cfg['menu_show_comment'])) {
                        $lim = max(1, min(20, (int)($cfg['menu_show_comment_count'] ?? 5)));
                        $rcRows = $db->fetchAll(
                            "SELECT c.*, p.title AS pic_title, p.filename AS pic_filename
                             FROM {$tComm} c INNER JOIN {$tPics} p ON p.id = c.image_id
                             WHERE p.is_active = 1 AND p.category_id IN ({$ph})
                             ORDER BY c.created_at DESC LIMIT {$lim}",
                            $visibleCatIds
                        );
                        if ($rcRows !== []) {
                            $bodyHtml .= '<div class="mnc-gal-sec-head"><strong>Neueste Kommentare</strong><a href="index.php?route=gallery&amp;mode=comments">Alle anzeigen &raquo;</a></div>'
                                . $this->renderCommentListTable($app, $rcRows, $cfg);
                        }
                    }
                }
            }
        }

        // =====================================================================
        // ANSICHT 2: EINZELBILD-DETAILANSICHT (DIASHOW, RATING, EXIF, BBCODE, KOMMENTARE)
        // =====================================================================
        elseif ($mode === 'pic') {
            $pic = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ?", [$picId]);
            if ($pic === null || ((int)$pic['is_active'] !== 1 && !$isGalAdmin)) {
                $bodyHtml = '<div class="mnc-alert mnc-alert-error">Das angeforderte Bild wurde nicht gefunden.</div>';
            } else {
                $pCatId = (int)$pic['category_id'];
                if (!isset($visibleCats[$pCatId]) || !GalleryService::hasRole($app, (string)$cfg['pics_rights']) || !GalleryService::hasRole($app, (string)$visibleCats[$pCatId]['role_pics'])) {
                    $bodyHtml = '<div class="mnc-alert mnc-alert-error">Sie besitzen keine Berechtigung zum Betrachten dieses Bildes.</div>';
                } else {
                    $pCat = $visibleCats[$pCatId];
                    if ($request->method() === 'GET') {
                        $db->execute("UPDATE {$tPics} SET views_count = views_count + 1 WHERE id = ?", [$picId]);
                        $pic['views_count'] = (int)$pic['views_count'] + 1;
                    }

                    $pName = trim((string)($pic['title'] ?: $pic['filename']));
                    $pageTitle = $pName . ' – ' . $galTitle;
                    $pPar = (int)$pCat['parent_id'];
                    if ($pPar > 0 && isset($visibleCats[$pPar])) {
                        $breadcrumb .= ' &raquo; <a href="index.php?route=gallery&amp;cat=' . $pPar . '">' . $e((string)$visibleCats[$pPar]['title']) . '</a>';
                    }
                    $breadcrumb .= ' &raquo; <a href="index.php?route=gallery&amp;cat=' . $pCatId . '">' . $e((string)$pCat['title']) . '</a> &raquo; <strong>' . $e($pName) . '</strong>';

                    $catAll = $db->fetchAll("SELECT id, title, filename FROM {$tPics} WHERE category_id = ? AND is_active = 1 ORDER BY {$sortMap[$sortKey]}", [$pCatId]);
                    $curIdx = -1;
                    $totalInCat = count($catAll);
                    foreach ($catAll as $idx => $item) {
                        if ((int)$item['id'] === $picId) {
                            $curIdx = $idx;
                            break;
                        }
                    }
                    $prevPic = ($curIdx > 0) ? $catAll[$curIdx - 1] : null;
                    $nextPic = ($curIdx >= 0 && $curIdx < $totalInCat - 1) ? $catAll[$curIdx + 1] : null;
                    $slideshowHtml = $this->buildSlideshowHtml($catAll, $cfg, $sortQ);

                    $fullUrl = GalleryService::picUrl($cfg, $picId, (string)$pic['filename'], false);
                    $relPath = (string)$cfg['pics_path'] . GalleryService::picFilename($picId, (string)$pic['filename']);
                    $absFile = GalleryService::rootDir() . $relPath;
                    $dimStr = '';
                    $sizeStr = '';
                    if (is_file($absFile)) {
                        $gs = @getimagesize($absFile);
                        if (is_array($gs) && !empty($gs[0])) {
                            $dimStr = (int)$gs[0] . ' &times; ' . (int)$gs[1] . ' px';
                        }
                        $fsz = (int)(@filesize($absFile) ?: 0);
                        if ($fsz > 0) {
                            $sizeStr = GalleryService::formatBytes($fsz);
                        }
                    }

                    $uMap = GalleryService::loadUserMap($app, [(int)$pic['user_id']]);
                    $uploaderHtml = GalleryService::userLinkHtml($uMap, (int)$pic['user_id'], 'Gast');
                    $isFav = ($curUid > 0 && !empty($cfg['favorites']))
                        && ($db->fetchOne("SELECT id FROM {$tFavs} WHERE image_id = ? AND user_id = ?", [$picId, $curUid]) !== null);
                    $csrf = GalleryService::csrfInput();

                    // Prev / Next / Diashow (1:1 Pill-Navigationsleiste)
                    $navPrev = $prevPic !== null ? '<a class="mnc-gal-pill-btn is-green" href="index.php?route=gallery&amp;pic=' . (int)$prevPic['id'] . $sortQ . '">&laquo; Vorheriges Bild</a>' : '<span></span>';
                    $navNext = $nextPic !== null ? '<a class="mnc-gal-pill-btn is-green" href="index.php?route=gallery&amp;pic=' . (int)$nextPic['id'] . $sortQ . '">Nächstes Bild &raquo;</a>' : '<span></span>';
                    $posBadge = ($curIdx >= 0 && $totalInCat > 0) ? ' <span class="mnc-muted" style="font-size:0.78rem;">(' . ($curIdx + 1) . ' / ' . $totalInCat . ')</span>' : '';
                    $ssBtn = ($totalInCat > 1 && $curIdx >= 0) ? ' <button type="button" class="mnc-gal-pill-btn" onclick="mncGalSlideOpen(' . $curIdx . ');">&#9654; Diashow</button>' : '';

                    $bodyHtml .= '<div class="mnc-gal-det-nav">' . $navPrev
                        . '<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;"><a class="mnc-gal-pill-btn" href="index.php?route=gallery&amp;cat=' . $pCatId . $sortQ . '">Zurück zur Kategorie</a>' . $ssBtn . $posBadge . '</div>'
                        . $navNext . '</div>';

                    $bodyHtml .= '<div class="mnc-gal-stage"><a href="' . $e($fullUrl) . '"' . (!empty($cfg['lightbox']) ? ' data-mnc-lightbox="1"' : ' target="_blank"') . ' title="' . $e($pName) . '">'
                        . '<img src="' . $e($fullUrl) . '" alt="' . $e($pName) . '"></a></div>';

                    // Vorschau-Thumbnail-Streifen
                    if (GalleryService::catFlag($pCat, 'show_pic_thumb', true) && $curIdx >= 0 && $totalInCat > 1) {
                        $side = max(1, min(3, (int)($cfg['no_thumb_pic'] ?? 2)));
                        $thSz = max(64, min(140, (int)($cfg['size_thumb_pic'] ?? 96)));
                        $sStart = max(0, $curIdx - $side);
                        $sEnd = min($totalInCat - 1, $curIdx + $side);
                        $strip = '<div class="mnc-gal-strip">';
                        for ($ti = $sStart; $ti <= $sEnd; $ti++) {
                            $tp = $catAll[$ti];
                            $tpid = (int)$tp['id'];
                            $tUrl = GalleryService::picUrl($cfg, $tpid, (string)$tp['filename'], true);
                            $isCur = ($tpid === $picId);
                            $cls = $isCur ? ' is-cur' : '';
                            $curW = $isCur ? (int)round($thSz * 1.05) : $thSz;
                            $curH = $isCur ? (int)round($thSz * 1.05) : (int)round($thSz * 0.72);
                            $strip .= '<a class="mnc-gal-strip-item' . $cls . '" href="index.php?route=gallery&amp;pic=' . $tpid . $sortQ . '" title="' . $e(trim((string)($tp['title'] ?: $tp['filename']))) . '">'
                                . '<img src="' . $e($tUrl) . '" alt="" style="max-width:' . $curW . 'px;max-height:' . $curH . 'px;"></a>';
                        }
                        $strip .= '</div>';
                        $bodyHtml .= $strip;
                    }

                    // Aktionsleiste (1:1 abgerundete Pill-Buttons)
                    $canOwnerMod = ($curUid > 0) && ($isGalAdmin || (!empty($pCat['owner_moderate']) && (int)$pic['user_id'] === $curUid));
                    $canReport = !empty($cfg['report']) && GalleryService::hasRole($app, (string)$pCat['role_report']);
                    $canDownload = GalleryService::catFlag($pCat, 'show_download', true) && GalleryService::hasRole($app, (string)$pCat['role_download']);
                    $canEcard = GalleryService::catFlag($pCat, 'show_ecard', true) && GalleryService::hasRole($app, (string)$cfg['ecard_rights']) && GalleryService::hasRole($app, (string)$pCat['role_ecard']);
                    $canVote = GalleryService::catFlag($pCat, 'show_pic_vote', true) && GalleryService::hasRole($app, (string)$pCat['role_vote']);

                    $actions = '<div class="mnc-gal-actions">';
                    if ($curUid > 0 && !empty($cfg['favorites'])) {
                        $actions .= '<form method="post" action="index.php?route=gallery&amp;pic=' . $picId . $sortQ . '" style="display:inline;margin:0;">' . $csrf
                            . '<input type="hidden" name="gal_action" value="fav"><input type="hidden" name="pic_id" value="' . $picId . '">'
                            . '<button type="submit" class="mnc-gal-act-btn">' . ($isFav ? '&#9733; Favorit entfernen' : '&#9734; Als Favorit merken') . '</button></form>';
                    }
                    if ($canDownload) {
                        $actions .= '<a class="mnc-gal-act-btn" href="' . $e($fullUrl) . '" download="' . $e(basename((string)$pic['filename'])) . '">' . Icons::svg('download', 13) . ' Herunterladen</a>';
                    }
                    if ($canEcard) {
                        $actions .= '<a class="mnc-gal-act-btn is-accent" href="index.php?route=gallery&amp;mode=ecard&amp;pic=' . $picId . '">' . Icons::svg('mail', 13) . ' Als E-Card senden</a>';
                    }
                    if ($canReport) {
                        $actions .= '<button type="button" class="mnc-gal-act-btn" onclick="var b=document.getElementById(\'mnc_gal_rep\');if(b)b.style.display=b.style.display===\'none\'?\'block\':\'none\';">' . Icons::svg('alert-triangle', 13) . ' Bild melden</button>';
                    }
                    if ($canOwnerMod) {
                        $actions .= '<button type="button" class="mnc-gal-act-btn" onclick="var b=document.getElementById(\'mnc_gal_mod\');if(b)b.style.display=b.style.display===\'none\'?\'block\':\'none\';">Bearbeiten / Löschen</button>';
                    }
                    if ($canVote) {
                        $opts = '';
                        for ($s = 10; $s >= 1; $s--) {
                            $opts .= '<option value="' . $s . '">' . $s . ' / 10</option>';
                        }
                        $actions .= '<form method="post" action="index.php?route=gallery&amp;pic=' . $picId . $sortQ . '" class="mnc-gal-vote">' . $csrf
                            . '<input type="hidden" name="gal_action" value="vote"><input type="hidden" name="pic_id" value="' . $picId . '">'
                            . '<span>Bewerten:</span><select name="score" class="mnc-gal-vote-sel">' . $opts . '</select>'
                            . '<button type="submit" class="mnc-gal-act-btn">Abstimmen</button></form>';
                    }
                    $actions .= '</div>';

                    if ($canReport) {
                        $actions .= '<div id="mnc_gal_rep" class="mnc-gal-fold" style="display:none;">'
                            . '<form method="post" action="index.php?route=gallery&amp;pic=' . $picId . '">' . $csrf
                            . '<input type="hidden" name="gal_action" value="report"><input type="hidden" name="pic_id" value="' . $picId . '">'
                            . '<div style="font-weight:700;margin-bottom:6px;">Bild an die Administration melden:</div>'
                            . '<div style="display:flex;gap:8px;flex-wrap:wrap;"><input type="text" name="report_reason" maxlength="250" placeholder="Grund angeben..." required style="flex:1;min-width:220px;">'
                            . '<button type="submit" class="mnc-btn mnc-btn-sm mnc-btn-primary">Meldung absenden</button></div></form></div>';
                    }
                    if ($canOwnerMod) {
                        $actions .= '<div id="mnc_gal_mod" class="mnc-gal-fold" style="display:none;">'
                            . '<form method="post" action="index.php?route=gallery&amp;pic=' . $picId . '">' . $csrf
                            . '<input type="hidden" name="pic_id" value="' . $picId . '">'
                            . '<div style="font-weight:700;margin-bottom:6px;">Bild bearbeiten:</div>'
                            . '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:6px;">'
                            . '<input type="text" name="mod_name" value="' . $e((string)$pic['title']) . '" placeholder="Titel" style="flex:1;min-width:180px;">'
                            . '<input type="text" name="mod_tag" value="' . $e((string)$pic['tags']) . '" placeholder="Stichwörter" style="flex:1;min-width:160px;"></div>'
                            . '<textarea name="mod_desc" rows="2" style="width:100%;margin-bottom:6px;">' . $e((string)$pic['description']) . '</textarea>'
                            . '<div style="display:flex;gap:8px;">'
                            . '<button type="submit" name="gal_action" value="owner_save" class="mnc-btn mnc-btn-sm mnc-btn-primary">Speichern</button>'
                            . '<button type="submit" name="gal_action" value="owner_delete" class="mnc-btn mnc-btn-sm" onclick="return confirm(\'Bild wirklich unwiderruflich löschen?\');">' . Icons::svg('delete-circle', 14) . ' Bild löschen</button>'
                            . '</div></form></div>';
                    }

                    // EXIF aus JSON
                    $exifItems = [];
                    if (!empty($cfg['exif_active']) && GalleryService::catFlag($pCat, 'show_pic_exif', true)) {
                        $ex = json_decode((string)($pic['exif_json'] ?? '{}'), true);
                        if (is_array($ex)) {
                            $cam = trim((string)($ex['make'] ?? '') . ' ' . (string)($ex['model'] ?? ''));
                            if ($cam !== '') {
                                $exifItems[] = 'Kamera: ' . $e($cam);
                            }
                            if (!empty($ex['focal'])) {
                                $exifItems[] = 'Brennweite: ' . $e((string)$ex['focal']);
                            }
                            if (!empty($ex['fnumber'])) {
                                $exifItems[] = 'Blende: ' . $e((string)$ex['fnumber']);
                            }
                            if (!empty($ex['exposure'])) {
                                $exifItems[] = 'Belichtung: ' . $e((string)$ex['exposure']);
                            }
                            if (!empty($ex['iso'])) {
                                $exifItems[] = 'ISO: ' . $e((string)$ex['iso']);
                            }
                            if (!empty($ex['date'])) {
                                $exifItems[] = 'Aufnahme: ' . $e(trim((string)$ex['date'] . ' ' . (string)($ex['time'] ?? '')));
                            }
                        }
                    }

                    // Metadaten-Tabelle nach Kategorie-Schaltern
                    $headTitle = (GalleryService::catFlag($pCat, 'show_pic_name', true) ? $e($pName) : 'Bilddetails')
                        . (GalleryService::catFlag($pCat, 'show_pic_id', true) ? ' <span class="mnc-muted" style="font-weight:400;">(#' . $picId . ')</span>' : '');
                    $uParts = [];
                    if (GalleryService::catFlag($pCat, 'show_pic_user', true)) {
                        $uParts[] = $uploaderHtml;
                    }
                    if (GalleryService::catFlag($pCat, 'show_pic_date', true) && (int)$pic['created_at'] > 0) {
                        $uParts[] = date('d.m.Y, H:i', (int)$pic['created_at']) . ' Uhr';
                    }
                    $sParts = [];
                    if (GalleryService::catFlag($pCat, 'show_pic_vote', true)) {
                        $sParts[] = GalleryService::renderStars((float)$pic['rating_avg'], (int)$pic['rating_count']);
                    }
                    if (GalleryService::catFlag($pCat, 'show_pic_hits', true)) {
                        $sParts[] = Icons::svg('eye', 14) . ' ' . (int)$pic['views_count'] . ' Aufrufe';
                    }
                    $dParts = [];
                    if (GalleryService::catFlag($pCat, 'show_pic_size', true) && $dimStr !== '') {
                        $dParts[] = $dimStr;
                    }
                    if (GalleryService::catFlag($pCat, 'show_pic_filesize', true) && $sizeStr !== '') {
                        $dParts[] = $sizeStr;
                    }
                    $descHtml = (GalleryService::catFlag($pCat, 'show_pic_desc', true) && trim((string)$pic['description']) !== '')
                        ? Bbcode::toHtml((string)$pic['description'], true, true, true)
                        : '';
                    $bbCode = '[LIGHTBOX=' . $relPath . ']' . $pName . '[/LIGHTBOX]';

                    $infoRows = '';
                    if ($descHtml !== '') {
                        $infoRows .= '<tr><th>Beschreibung</th><td>' . $descHtml . '</td></tr>';
                    }
                    if ($uParts !== []) {
                        $infoRows .= '<tr><th>Hochgeladen</th><td>' . implode(' &middot; ', $uParts) . '</td></tr>';
                    }
                    if ($sParts !== []) {
                        $infoRows .= '<tr><th>Bewertung &amp; Aufrufe</th><td>' . implode(' &nbsp;&middot;&nbsp; ', $sParts) . '</td></tr>';
                    }
                    if ($dParts !== []) {
                        $infoRows .= '<tr><th>Bilddetails</th><td>' . implode(' &middot; ', $dParts) . '</td></tr>';
                    }
                    if (GalleryService::catFlag($pCat, 'show_pic_tag', true) && trim((string)$pic['tags']) !== '') {
                        $infoRows .= '<tr><th>Stichwörter</th><td>' . $e((string)$pic['tags']) . '</td></tr>';
                    }
                    if ($exifItems !== []) {
                        $infoRows .= '<tr><th>EXIF-Daten</th><td class="mnc-muted">' . implode(' &middot; ', $exifItems) . '</td></tr>';
                    }
                    if (GalleryService::catFlag($pCat, 'show_pic_bb', true) && !empty($cfg['pics_bbcode'])) {
                        $infoRows .= '<tr><th>Forum-BBCode</th><td><div style="display:flex;gap:8px;align-items:center;"><input type="text" readonly value="' . $e($bbCode) . '" onclick="this.select();" class="mnc-gal-bb-inp">'
                            . '<button type="button" class="mnc-gal-act-btn" onclick="var el=this.previousElementSibling;el.select();if(navigator.clipboard){navigator.clipboard.writeText(el.value).catch(function(){});}">Kopieren</button></div></td></tr>';
                    }

                    $bodyHtml .= '<div class="mnc-gal-panel" style="margin-top:12px;">'
                        . '<div class="mnc-gal-panel-head"><span>' . $headTitle . '</span><span class="mnc-gal-pill is-soft">' . $e((string)$pCat['title']) . '</span></div>'
                        . '<div class="mnc-gal-panel-body">' . $actions . '</div>'
                        . ($infoRows !== '' ? '<table class="mnc-gal-info-tbl"><tbody>' . $infoRows . '</tbody></table>' : '')
                        . '</div>';

                    // Kommentare
                    if (GalleryService::catFlag($pCat, 'show_pic_comments', true) && GalleryService::hasRole($app, (string)$pCat['role_comment_view'])) {
                        $comments = $db->fetchAll("SELECT * FROM {$tComm} WHERE image_id = ? ORDER BY created_at ASC, id ASC", [$picId]);
                        $cUids = array_values(array_filter(array_map(static fn(array $r): int => (int)$r['user_id'], $comments)));
                        $cUMap = GalleryService::loadUserMap($app, $cUids);

                        $commHtml = '<div class="mnc-gal-panel" style="margin-top:12px;">'
                            . '<div class="mnc-gal-panel-head"><span>Kommentare</span><span class="mnc-gal-pill is-soft">' . count($comments) . '</span></div>';
                        if ($comments === []) {
                            $commHtml .= '<div class="mnc-gal-panel-body mnc-muted">Noch keine Kommentare vorhanden.</div>';
                        } else {
                            foreach ($comments as $cm) {
                                $cmId = (int)$cm['id'];
                                $cuid = (int)$cm['user_id'];
                                $cAuth = GalleryService::userLinkHtml($cUMap, $cuid, (string)($cm['author_name'] ?: 'Gast'));
                                $delBtn = ($isGalAdmin || ($curUid > 0 && $cuid === $curUid))
                                    ? '<form method="post" action="index.php?route=gallery&amp;pic=' . $picId . '" style="display:inline;margin:0;">' . $csrf
                                        . '<input type="hidden" name="gal_action" value="delete_comment"><input type="hidden" name="comment_id" value="' . $cmId . '">'
                                        . '<button type="submit" class="mnc-gal-ico-btn" onclick="return confirm(\'Kommentar wirklich löschen?\');" title="Löschen">' . Icons::svg('delete-circle', 15) . '</button></form>'
                                    : '';
                                $commHtml .= '<div class="mnc-gal-comm-item">'
                                    . '<div class="mnc-gal-comm-head"><span>' . $cAuth . ' &middot; <span class="mnc-muted">' . date('d.m.Y, H:i', (int)$cm['created_at']) . ' Uhr</span></span>' . $delBtn . '</div>'
                                    . '<div class="mnc-gal-comm-body">' . Bbcode::toHtml((string)$cm['body'], true, true, true) . '</div></div>';
                            }
                        }
                        $commHtml .= '</div>';

                        if (GalleryService::hasRole($app, (string)$cfg['comm_rights']) && GalleryService::hasRole($app, (string)$pCat['role_comment_post'])) {
                            $guestInp = $curUid <= 0
                                ? '<div style="margin-bottom:8px;"><label style="display:block;font-weight:600;margin-bottom:3px;">Ihr Name</label><input type="text" name="author_name" maxlength="60" placeholder="Gast" class="mnc-gal-up-inp" style="max-width:280px;"></div>'
                                : '';
                            $capHtml = ($curUid <= 0 && !empty($cfg['show_captcha'])) ? ('<div style="margin-top:8px;">' . $app->captcha()->renderField() . '</div>') : '';
                            $commHtml .= '<form method="post" action="index.php?route=gallery&amp;pic=' . $picId . $sortQ . '" class="mnc-gal-panel" style="margin-top:12px;">'
                                . $csrf . '<input type="hidden" name="gal_action" value="comment"><input type="hidden" name="pic_id" value="' . $picId . '">'
                                . '<div class="mnc-gal-panel-head"><span>Kommentar schreiben</span></div>'
                                . '<div class="mnc-gal-panel-body mnc-form">' . $guestInp
                                . '<textarea id="mnc-gal-comment-body" name="body" rows="6" data-mnc-bbcode="1" required placeholder="Ihr Kommentar zum Bild (BBCode &amp; Smilies unterstützt)..." style="width:100%;"></textarea>'
                                . $capHtml
                                . '<div style="margin-top:10px;display:flex;justify-content:flex-end;gap:8px;align-items:center;">'
                                . '<button type="submit" class="mnc-gal-up-submit">Kommentar speichern</button></div>'
                                . '</div></form>';
                        }
                        $bodyHtml .= $commHtml;
                    }
                }
            }
        }

        // =====================================================================
        // ANSICHT 3: LISTEN (NEUESTE / TOP / FLOP / BELIEBTESTE / KOMMENTARE / BENUTZER / STATISTIK / FAVORITEN / SUCHE)
        // =====================================================================
        elseif (in_array($mode, ['new', 'top', 'flop', 'popular', 'comments', 'users', 'stats', 'favorites', 'search'], true)) {
            $ph = $visibleCatIds !== [] ? implode(',', array_fill(0, count($visibleCatIds), '?')) : '';

            if ($mode === 'new') {
                $breadcrumb .= ' &raquo; <strong>Neueste Bilder</strong>';
                $pageTitle = 'Neueste Bilder – ' . $galTitle;
                $lim = max(4, min(100, (int)($cfg['show_new_count'] ?? 24)));
                $list = $ph !== '' ? $db->fetchAll("SELECT * FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph}) ORDER BY created_at DESC, id DESC LIMIT {$lim}", $visibleCatIds) : [];
                $bodyHtml = $renderPicGrid($list);
            } elseif ($mode === 'top') {
                $breadcrumb .= ' &raquo; <strong>Top bewertete Bilder</strong>';
                $pageTitle = 'Top Bilder – ' . $galTitle;
                $lim = max(4, min(100, (int)($cfg['show_top_count'] ?? 24)));
                $list = $ph !== '' ? $db->fetchAll("SELECT * FROM {$tPics} WHERE is_active = 1 AND rating_count > 0 AND category_id IN ({$ph}) ORDER BY rating_avg DESC, rating_count DESC LIMIT {$lim}", $visibleCatIds) : [];
                $bodyHtml = $renderPicGrid($list);
            } elseif ($mode === 'flop') {
                $breadcrumb .= ' &raquo; <strong>Flop bewertete Bilder</strong>';
                $pageTitle = 'Flop Bilder – ' . $galTitle;
                $lim = max(4, min(100, (int)($cfg['show_flop_count'] ?? 24)));
                $list = $ph !== '' ? $db->fetchAll("SELECT * FROM {$tPics} WHERE is_active = 1 AND rating_count > 0 AND category_id IN ({$ph}) ORDER BY rating_avg ASC, rating_count DESC LIMIT {$lim}", $visibleCatIds) : [];
                $bodyHtml = $renderPicGrid($list);
            } elseif ($mode === 'popular') {
                $breadcrumb .= ' &raquo; <strong>Beliebteste Bilder</strong>';
                $pageTitle = 'Beliebteste Bilder – ' . $galTitle;
                $list = $ph !== '' ? $db->fetchAll("SELECT * FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph}) ORDER BY views_count DESC, id DESC LIMIT 24", $visibleCatIds) : [];
                $bodyHtml = $renderPicGrid($list);
            } elseif ($mode === 'comments') {
                $breadcrumb .= ' &raquo; <strong>Neueste Kommentare</strong>';
                $pageTitle = 'Kommentare – ' . $galTitle;
                $lim = max(5, min(100, (int)($cfg['show_comment_count'] ?? 20)));
                $rcRows = $ph !== '' ? $db->fetchAll(
                    "SELECT c.*, p.title AS pic_title, p.filename AS pic_filename
                     FROM {$tComm} c INNER JOIN {$tPics} p ON p.id = c.image_id
                     WHERE p.is_active = 1 AND p.category_id IN ({$ph})
                     ORDER BY c.created_at DESC LIMIT {$lim}",
                    $visibleCatIds
                ) : [];
                $bodyHtml = '<div class="mnc-gal-panel"><div class="mnc-gal-panel-head"><span>Neueste Kommentare</span><span class="mnc-gal-pill">' . count($rcRows) . '</span></div>'
                    . $this->renderCommentListTable($app, $rcRows, $cfg) . '</div>';
            } elseif ($mode === 'users') {
                $filterUid = max(0, (int)$request->get('uid', 0));
                if ($filterUid > 0 && $ph !== '') {
                    $uMapOne = GalleryService::loadUserMap($app, [$filterUid]);
                    $uName = isset($uMapOne[$filterUid]) ? $uMapOne[$filterUid]['username'] : ('User #' . $filterUid);
                    $breadcrumb .= ' &raquo; <a href="index.php?route=gallery&amp;mode=users">Benutzer</a> &raquo; <strong>' . $e($uName) . '</strong>';
                    $pageTitle = 'Bilder von ' . $uName . ' – ' . $galTitle;
                    $list = $db->fetchAll(
                        "SELECT * FROM {$tPics} WHERE is_active = 1 AND user_id = ? AND category_id IN ({$ph}) ORDER BY created_at DESC LIMIT 60",
                        array_merge([$filterUid], $visibleCatIds)
                    );
                    $bodyHtml = '<div style="margin-bottom:8px;font-size:0.86rem;"><strong>' . count($list) . ' Bild(er)</strong> von ' . $e($uName) . ' &middot; <a href="index.php?route=gallery&amp;mode=users">&laquo; Alle Benutzer</a></div>'
                        . $renderPicGrid($list);
                } else {
                    $breadcrumb .= ' &raquo; <strong>Benutzer-Galerien</strong>';
                    $pageTitle = 'Benutzer-Galerien – ' . $galTitle;
                    $uRows = $ph !== '' ? $db->fetchAll(
                        "SELECT user_id, COUNT(*) AS pic_cnt, SUM(views_count) AS hits_sum, MAX(created_at) AS last_up
                         FROM {$tPics} WHERE is_active = 1 AND user_id > 0 AND category_id IN ({$ph})
                         GROUP BY user_id ORDER BY pic_cnt DESC LIMIT 100",
                        $visibleCatIds
                    ) : [];
                    $uMap = GalleryService::loadUserMap($app, array_map(static fn(array $r): int => (int)$r['user_id'], $uRows));
                    $trs = '';
                    foreach ($uRows as $ur) {
                        $uid = (int)$ur['user_id'];
                        $trs .= '<tr>'
                            . '<td>' . GalleryService::userLinkHtml($uMap, $uid, 'User #' . $uid, 'index.php?route=gallery&amp;mode=users&amp;uid=' . $uid) . '</td>'
                            . '<td style="text-align:center;"><a class="mnc-gal-pill" href="index.php?route=gallery&amp;mode=users&amp;uid=' . $uid . '">' . (int)$ur['pic_cnt'] . ' Bilder</a></td>'
                            . '<td style="text-align:center;">' . number_format((int)$ur['hits_sum'], 0, ',', '.') . '</td>'
                            . '<td class="mnc-muted" style="text-align:right;white-space:nowrap;">' . date('d.m.Y H:i', (int)$ur['last_up']) . '</td></tr>';
                    }
                    if ($trs === '') {
                        $trs = '<tr><td colspan="4" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine Benutzer-Uploads vorhanden.</td></tr>';
                    }
                    $bodyHtml = '<div class="mnc-gal-panel"><div class="mnc-gal-panel-head"><span>Benutzer-Galerien</span><span class="mnc-gal-pill is-soft">' . count($uRows) . ' Uploader</span></div>'
                        . '<table class="mnc-table"><thead><tr><th>Benutzer</th><th style="text-align:center;">Bilder</th><th style="text-align:center;">Aufrufe gesamt</th><th style="text-align:right;">Letzter Upload</th></tr></thead><tbody>' . $trs . '</tbody></table></div>';
                }
            } elseif ($mode === 'stats') {
                $breadcrumb .= ' &raquo; <strong>Statistik</strong>';
                $pageTitle = 'Statistik – ' . $galTitle;
                $st = $ph !== '' ? ($db->fetchOne(
                    "SELECT COUNT(*) AS pic_cnt, SUM(views_count) AS hits_sum, SUM(rating_count) AS votes_sum, AVG(NULLIF(rating_avg, 0)) AS avg_rate, COUNT(DISTINCT user_id) AS uploaders
                     FROM {$tPics} WHERE is_active = 1 AND category_id IN ({$ph})",
                    $visibleCatIds
                ) ?? []) : [];
                $commCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tComm}") ?? 0);
                $bodyHtml = '<div class="mnc-gal-kpis">'
                    . '<div class="mnc-gal-kpi is-green"><div class="mnc-gal-kpi-v">' . count($visibleCats) . '</div><div class="mnc-gal-kpi-l">Sichtbare Kategorien</div></div>'
                    . '<div class="mnc-gal-kpi is-green"><div class="mnc-gal-kpi-v">' . number_format((int)($st['pic_cnt'] ?? 0), 0, ',', '.') . '</div><div class="mnc-gal-kpi-l">Aktive Bilder gesamt</div></div>'
                    . '<div class="mnc-gal-kpi is-dark"><div class="mnc-gal-kpi-v">' . number_format((int)($st['hits_sum'] ?? 0), 0, ',', '.') . '</div><div class="mnc-gal-kpi-l">Bildaufrufe gesamt</div></div>'
                    . '<div class="mnc-gal-kpi is-amber"><div class="mnc-gal-kpi-v">' . number_format((float)($st['avg_rate'] ?? 0), 2, ',', '.') . ' / 10</div><div class="mnc-gal-kpi-l">&Oslash; Bewertung (' . (int)($st['votes_sum'] ?? 0) . ' Stimmen)</div></div>'
                    . '<div class="mnc-gal-kpi is-dark"><div class="mnc-gal-kpi-v">' . $commCnt . '</div><div class="mnc-gal-kpi-l">Kommentare gesamt</div></div>'
                    . '<div class="mnc-gal-kpi is-dark"><div class="mnc-gal-kpi-v">' . (int)($st['uploaders'] ?? 0) . '</div><div class="mnc-gal-kpi-l">Aktive Uploader</div></div>'
                    . '</div>';
            } elseif ($mode === 'favorites') {
                $breadcrumb .= ' &raquo; <strong>Meine Favoriten</strong>';
                $pageTitle = 'Meine Favoriten – ' . $galTitle;
                if ($curUid <= 0) {
                    $bodyHtml = '<div class="mnc-alert">Bitte melden Sie sich an, um Ihre Favoriten zu verwalten.</div>';
                } else {
                    $list = $ph !== '' ? $db->fetchAll(
                        "SELECT p.* FROM {$tFavs} f INNER JOIN {$tPics} p ON p.id = f.image_id
                         WHERE f.user_id = ? AND p.is_active = 1 AND p.category_id IN ({$ph})
                         ORDER BY f.id DESC",
                        array_merge([$curUid], $visibleCatIds)
                    ) : [];
                    $bodyHtml = $renderPicGrid($list, true);
                }
            } elseif ($mode === 'search') {
                $breadcrumb .= ' &raquo; <strong>Suche</strong>';
                $pageTitle = 'Galerie-Suche – ' . $galTitle;
                $q = trim((string)$request->get('q', ''));
                $bodyHtml = '<form method="get" action="index.php" style="display:flex;gap:8px;margin-bottom:12px;">'
                    . '<input type="hidden" name="route" value="gallery"><input type="hidden" name="mode" value="search">'
                    . '<input type="text" name="q" value="' . $e($q) . '" placeholder="Bildtitel, Dateiname, Beschreibung oder Stichwort suchen..." style="flex:1;">'
                    . '<button type="submit" class="mnc-btn mnc-btn-primary">' . Icons::svg('search', 14) . ' Suchen</button></form>';
                if ($q !== '' && $ph !== '') {
                    $lk = '%' . $q . '%';
                    $list = $db->fetchAll(
                        "SELECT * FROM {$tPics} WHERE is_active = 1 AND (title LIKE ? OR filename LIKE ? OR description LIKE ? OR tags LIKE ?) AND category_id IN ({$ph}) ORDER BY created_at DESC LIMIT 48",
                        array_merge([$lk, $lk, $lk, $lk], $visibleCatIds)
                    );
                    $bodyHtml .= '<div style="margin-bottom:8px;font-size:0.86rem;"><strong>' . count($list) . ' Treffer</strong> für &bdquo;' . $e($q) . '&ldquo;:</div>'
                        . $renderPicGrid($list);
                }
            }
        }

        // =====================================================================
        // ANSICHT 4: HTML5 DRAG-&-DROP MULTI-UPLOAD
        // =====================================================================
        elseif ($mode === 'upload') {
            $breadcrumb .= ' &raquo; <strong>Bilder hochladen</strong>';
            $pageTitle = 'Bilder hochladen – ' . $galTitle;
            if ($uploadableCats === []) {
                $bodyHtml = '<div class="mnc-alert mnc-alert-error">Sie verfügen derzeit nicht über Upload-Rechte in einer Kategorie (ggf. einloggen).</div>';
            } else {
                $preCat = max(0, (int)$request->get('cat', 0));
                $catOpts = '';
                foreach ($uploadableCats as $uc) {
                    $ucId = (int)$uc['id'];
                    $pref = (int)$uc['parent_id'] > 0 ? '&mdash; ' : '';
                    $catOpts .= '<option value="' . $ucId . '"' . ($preCat === $ucId ? ' selected' : '') . '>' . $pref . $e((string)$uc['title']) . '</option>';
                }
                $maxF = max(1, min(30, (int)($cfg['pic_max_upload'] ?? 20)));
                $maxMb = (int)round(max(100, (int)($cfg['pic_size'] ?? 5120)) / 1024);
                $bodyHtml = '<form method="post" action="index.php?route=gallery&amp;mode=upload" enctype="multipart/form-data" class="mnc-gal-panel mnc-gal-up-card">'
                    . GalleryService::csrfInput() . '<input type="hidden" name="gal_action" value="upload">'
                    . '<div class="mnc-gal-panel-head"><span>HTML5 Multi-Upload (JPG, PNG, GIF, WebP)</span><span class="mnc-gal-pill is-soft">Max. ' . $maxF . ' Dateien &middot; ' . $maxMb . ' MB</span></div>'
                    . '<div class="mnc-gal-up-body">'
                    . '<div class="mnc-gal-up-field"><label class="mnc-gal-up-lbl" for="mnc_gal_up_cat">Zielkategorie</label><select id="mnc_gal_up_cat" name="upload_cat" class="mnc-gal-up-inp" required>' . $catOpts . '</select></div>'
                    . '<div class="mnc-gal-up-field"><label class="mnc-gal-up-lbl" for="mnc_gal_files">Bilder auswählen (werden automatisch skaliert)</label>'
                    . '<div class="mnc-gal-dropzone" id="mnc_gal_dropzone"><div class="mnc-gal-filebox"><input type="file" id="mnc_gal_files" name="gal_files[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required></div>'
                    . '<div class="mnc-gal-drop-hint">Dateien hier auswählen oder per Drag &amp; Drop hineinziehen.</div>'
                    . '<div id="mnc_gal_prev" class="mnc-gal-prev-strip"></div></div></div>'
                    . '<div class="mnc-gal-up-cols">'
                    . '<div class="mnc-gal-up-field"><label class="mnc-gal-up-lbl" for="mnc_gal_up_title">Titel (optional – leer lassen für Dateinamen)</label><input id="mnc_gal_up_title" type="text" name="upload_title" class="mnc-gal-up-inp" maxlength="200"></div>'
                    . '<div class="mnc-gal-up-field"><label class="mnc-gal-up-lbl" for="mnc_gal_up_tag">Stichwörter / Tags (optional)</label><input id="mnc_gal_up_tag" type="text" name="upload_tag" class="mnc-gal-up-inp" maxlength="200" placeholder="z. B. Clan, Event, Screenshot"></div>'
                    . '</div>'
                    . '<div class="mnc-gal-up-field"><label class="mnc-gal-up-lbl" for="mnc_gal_up_desc">Beschreibung (optional)</label><textarea id="mnc_gal_up_desc" name="upload_desc" rows="4" class="mnc-gal-up-inp mnc-gal-up-txt"></textarea></div>'
                    . '<div class="mnc-gal-up-foot"><button type="submit" class="mnc-gal-up-submit">&#8679; Bilder jetzt hochladen</button></div>'
                    . '</div></form>'
                    . '<script>(function(){var dz=document.getElementById("mnc_gal_dropzone"),i=document.getElementById("mnc_gal_files"),p=document.getElementById("mnc_gal_prev");if(!i||!p)return;function renderPrev(){p.innerHTML="";var fs=i.files||[];for(var k=0;k<Math.min(fs.length,20);k++){var f=fs[k];if(!f.type||f.type.indexOf("image/")!==0)continue;var im=document.createElement("img");im.src=URL.createObjectURL(f);im.alt=f.name;p.appendChild(im);}}i.addEventListener("change",renderPrev);if(dz){["dragenter","dragover"].forEach(function(ev){dz.addEventListener(ev,function(e){e.preventDefault();dz.classList.add("is-drag");});});["dragleave","drop"].forEach(function(ev){dz.addEventListener(ev,function(e){e.preventDefault();dz.classList.remove("is-drag");});});dz.addEventListener("drop",function(e){if(e.dataTransfer&&e.dataTransfer.files&&e.dataTransfer.files.length){try{i.files=e.dataTransfer.files;}catch(_e){}renderPrev();}});}})();</script>';
            }
        }

        // =====================================================================
        // ANSICHT 5: E-CARD ERSTELLEN & VERSENDEN
        // =====================================================================
        elseif ($mode === 'ecard') {
            $pic = $db->fetchOne("SELECT * FROM {$tPics} WHERE id = ? AND is_active = 1", [$picId]);
            if ($pic === null || !isset($visibleCats[(int)$pic['category_id']])) {
                $bodyHtml = '<div class="mnc-alert mnc-alert-error">Das gewählte Bild für die E-Card wurde nicht gefunden.</div>';
            } else {
                $pCat = $visibleCats[(int)$pic['category_id']];
                if (!GalleryService::hasRole($app, (string)$cfg['ecard_rights']) || !GalleryService::hasRole($app, (string)$pCat['role_ecard'])) {
                    $bodyHtml = '<div class="mnc-alert mnc-alert-error">Sie besitzen keine Berechtigung zum Versenden von E-Cards.</div>';
                } else {
                    $pName = trim((string)($pic['title'] ?: $pic['filename']));
                    $breadcrumb .= ' &raquo; <a href="index.php?route=gallery&amp;pic=' . $picId . '">' . $e($pName) . '</a> &raquo; <strong>E-Card senden</strong>';
                    $pageTitle = 'E-Card senden – ' . $galTitle;
                    $fullU = GalleryService::picUrl($cfg, $picId, (string)$pic['filename'], false);
                    $curUser = $app->auth()->user();
                    $defName = (string)($curUser['username'] ?? '');
                    $defMail = (string)($curUser['email'] ?? '');

                    $bodyHtml = '<form method="post" action="index.php?route=gallery&amp;mode=ecard&amp;pic=' . $picId . '" class="mnc-gal-panel">'
                        . GalleryService::csrfInput() . '<input type="hidden" name="gal_action" value="send_ecard"><input type="hidden" name="pic_id" value="' . $picId . '">'
                        . '<div class="mnc-gal-panel-head"><span>' . Icons::svg('mail', 15) . ' E-Card gestalten &amp; versenden</span><a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery&amp;pic=' . $picId . '">&laquo; Zurück zum Bild</a></div>'
                        . '<div class="mnc-gal-panel-body">'
                        . '<div style="text-align:center;margin-bottom:12px;"><img src="' . $e($fullU) . '" alt="' . $e($pName) . '" style="max-height:240px;max-width:100%;border-radius:6px;border:1px solid var(--mnc-border);"></div>'
                        . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">'
                        . '<div class="mnc-form-row"><label>Ihr Name *</label><input type="text" name="sender_name" value="' . $e($defName) . '" required></div>'
                        . '<div class="mnc-form-row"><label>Ihre E-Mail *</label><input type="email" name="sender_email" value="' . $e($defMail) . '" required></div>'
                        . '<div class="mnc-form-row"><label>Empfänger-Name *</label><input type="text" name="receiver_name" required></div>'
                        . '<div class="mnc-form-row"><label>Empfänger-E-Mail *</label><input type="email" name="receiver_email" required></div>'
                        . '</div>'
                        . '<div class="mnc-form-row"><label>Betreff / Überschrift</label><input type="text" name="headline" maxlength="200" placeholder="Viele Grüße!"></div>'
                        . '<div class="mnc-form-row"><label>Persönliche Nachricht *</label><textarea name="message" rows="4" required></textarea></div>'
                        . '<div style="text-align:right;"><button type="submit" class="mnc-btn mnc-btn-primary">' . Icons::svg('mail', 14) . ' E-Card jetzt senden</button></div>'
                        . '</div></form>';
                }
            }
        }

        $heroMeta = '<span class="mnc-gal-hero-pill">' . count($visibleCats) . ' Kategorien &middot; ' . $totalVisiblePics . ' Bilder</span>'
            . ($uploadableCats !== [] && $mode !== 'upload'
                ? ' <a class="mnc-gal-hero-cta" href="index.php?route=gallery&amp;mode=upload' . ($catId > 0 && isset($uploadableCats[$catId]) ? '&amp;cat=' . $catId : '') . '">' . Icons::svg('upload', 15) . ' + Hochladen</a>'
                : '');

        return $this->renderShell($app, $cfg, $pageTitle, $bodyHtml, $navHtml, $breadcrumb, $heroMeta, $slideshowHtml);
    }

    /** @param array<string, mixed> $cfg */
    private function renderEcardShow(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $token = trim((string)$request->get('card', ''));
        $tEc = $db->table(GalleryService::TABLE_ECARDS);
        $tPics = $db->table(GalleryService::TABLE_PICS);

        $ec = $token !== '' ? $db->fetchOne(
            "SELECT e.*, p.filename AS pic_filename, p.title AS pic_title
             FROM {$tEc} e LEFT JOIN {$tPics} p ON p.id = e.image_id
             WHERE e.token = ? LIMIT 1",
            [$token]
        ) : null;

        if ($ec === null) {
            return $this->renderShell($app, $cfg, 'E-Card nicht gefunden', '<div class="mnc-alert mnc-alert-error">Diese E-Card existiert nicht oder wurde bereits entfernt.</div>', '', '<a href="index.php?route=gallery">Bilder-Galerie</a> &raquo; E-Card', '');
        }

        $pid = (int)$ec['image_id'];
        $imgUrl = !empty($ec['pic_filename']) ? GalleryService::picUrl($cfg, $pid, (string)$ec['pic_filename'], false) : '';
        $body = '<div class="mnc-gal-ecard-view">'
            . ($imgUrl !== '' ? '<div class="mnc-gal-ecard-img"><img src="' . $e($imgUrl) . '" alt=""></div>' : '')
            . '<div class="mnc-gal-ecard-txt">'
            . '<h3>' . $e((string)($ec['headline'] ?: 'Eine E-Card für dich!')) . '</h3>'
            . '<div class="mnc-gal-ecard-meta">Für <strong>' . $e((string)$ec['receiver_name']) . '</strong> &middot; Von <strong>' . $e((string)$ec['sender_name']) . '</strong> &middot; ' . date('d.m.Y H:i', (int)$ec['created_at']) . ' Uhr</div>'
            . '<div class="mnc-gal-ecard-msg">' . Bbcode::toHtml((string)$ec['message'], true, true, false) . '</div>'
            . '<div style="margin-top:14px;"><a class="mnc-btn mnc-btn-sm" href="index.php?route=gallery">Zur Bildergalerie</a></div>'
            . '</div></div>';

        return $this->renderShell($app, $cfg, 'E-Card – ' . (string)$ec['headline'], $body, '', '<a href="index.php?route=gallery">Bilder-Galerie</a> &raquo; <strong>E-Card</strong>', '');
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed>       $cfg
     */
    private function renderCommentListTable(App $app, array $rows, array $cfg): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        if ($rows === []) {
            return '<div class="mnc-gal-panel-body mnc-muted">Noch keine Kommentare vorhanden.</div>';
        }
        $uIds = array_values(array_filter(array_map(static fn(array $r): int => (int)$r['user_id'], $rows)));
        $uMap = GalleryService::loadUserMap($app, $uIds);
        $trs = '';
        foreach ($rows as $r) {
            $pid = (int)$r['image_id'];
            $th = !empty($r['pic_filename']) ? GalleryService::picUrl($cfg, $pid, (string)$r['pic_filename'], true) : '';
            $pNm = trim((string)($r['pic_title'] ?: $r['pic_filename'] ?: ('#' . $pid)));
            $auth = GalleryService::userLinkHtml($uMap, (int)$r['user_id'], (string)($r['author_name'] ?: 'Gast'));
            $trs .= '<tr>'
                . '<td style="width:76px;text-align:center;"><a href="index.php?route=gallery&amp;pic=' . $pid . '"><img src="' . $e($th) . '" alt="" style="max-width:64px;max-height:48px;border-radius:4px;border:1px solid var(--mnc-border);"></a></td>'
                . '<td><div style="font-size:0.82rem;"><a href="index.php?route=gallery&amp;pic=' . $pid . '"><strong>' . $e($pNm) . '</strong></a> &middot; ' . $auth . ' &middot; <span class="mnc-muted">' . date('d.m.Y H:i', (int)$r['created_at']) . '</span></div>'
                . '<div style="margin-top:4px;">' . Bbcode::toHtml((string)$r['body'], true, true, true) . '</div></td></tr>';
        }
        return '<table class="mnc-table"><tbody>' . $trs . '</tbody></table>';
    }

    /**
     * Vollbild-Diashow-Overlay (Zero-Dependency JS: Play/Pause, 2/4/6/10s, Schleife, Tastatur & Touch-Swipe).
     *
     * @param list<array<string, mixed>> $slides
     * @param array<string, mixed>       $cfg
     */
    private function buildSlideshowHtml(array $slides, array $cfg, string $sortQ): string
    {
        if ($slides === []) {
            return '';
        }
        $items = [];
        foreach ($slides as $s) {
            $id = (int)$s['id'];
            $items[] = [
                'id'    => $id,
                'title' => trim((string)($s['title'] ?: $s['filename'])),
                'url'   => GalleryService::picUrl($cfg, $id, (string)$s['filename'], false),
                'det'   => 'index.php?route=gallery&pic=' . $id . str_replace('&amp;', '&', $sortQ),
            ];
        }
        $json = (string)json_encode($items, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return '<div id="mnc_gal_ss" class="mnc-gal-ss" style="display:none;" role="dialog" aria-modal="true">'
            . '<div class="mnc-gal-ss-bar">'
            . '<div class="mnc-gal-ss-title"><span id="mnc_gal_ss_pos"></span> &middot; <strong id="mnc_gal_ss_name"></strong></div>'
            . '<div class="mnc-gal-ss-ctrl">'
            . '<button type="button" id="mnc_gal_ss_play" onclick="mncGalSlideToggle();">&#9654; Start</button>'
            . '<select id="mnc_gal_ss_speed" onchange="mncGalSlideSpeed(this.value);">'
            . '<option value="2000">2s</option><option value="4000" selected>4s</option><option value="6000">6s</option><option value="10000">10s</option></select>'
            . '<label style="font-size:12px;display:inline-flex;align-items:center;gap:4px;"><input type="checkbox" id="mnc_gal_ss_loop" checked> Schleife</label>'
            . '<a id="mnc_gal_ss_det" href="#" class="mnc-gal-ss-link">Detailseite</a>'
            . '<button type="button" onclick="mncGalSlideClose();">&times; Schließen</button>'
            . '</div></div>'
            . '<div class="mnc-gal-ss-stage" id="mnc_gal_ss_stage">'
            . '<button type="button" class="mnc-gal-ss-nav is-prev" onclick="mncGalSlideStep(-1);">&#10094;</button>'
            . '<img id="mnc_gal_ss_img" src="" alt="">'
            . '<button type="button" class="mnc-gal-ss-nav is-next" onclick="mncGalSlideStep(1);">&#10095;</button>'
            . '</div></div>'
            . '<script>(function(){'
            . 'var data=' . $json . ',idx=0,timer=null,ms=4000,sx=0;'
            . 'var box=document.getElementById("mnc_gal_ss"),img=document.getElementById("mnc_gal_ss_img"),pos=document.getElementById("mnc_gal_ss_pos"),nm=document.getElementById("mnc_gal_ss_name"),det=document.getElementById("mnc_gal_ss_det"),pb=document.getElementById("mnc_gal_ss_play"),lp=document.getElementById("mnc_gal_ss_loop");'
            . 'function show(i){if(!data.length)return;if(i<0)i=lp.checked?data.length-1:0;if(i>=data.length){if(lp.checked)i=0;else{stop();return;}}idx=i;var it=data[idx];img.src=it.url;img.alt=it.title;nm.textContent=it.title;pos.textContent=(idx+1)+" / "+data.length;det.href=it.det;}'
            . 'function stop(){if(timer){clearInterval(timer);timer=null;}if(pb)pb.innerHTML="&#9654; Start";}'
            . 'function start(){stop();timer=setInterval(function(){show(idx+1);},ms);if(pb)pb.innerHTML="&#10074;&#10074; Pause";}'
            . 'window.mncGalSlideOpen=function(i){box.style.display="flex";show(i||0);start();};'
            . 'window.mncGalSlideClose=function(){stop();box.style.display="none";};'
            . 'window.mncGalSlideStep=function(d){show(idx+d);if(timer)start();};'
            . 'window.mncGalSlideToggle=function(){if(timer)stop();else start();};'
            . 'window.mncGalSlideSpeed=function(v){ms=Math.max(1000,parseInt(v,10)||4000);if(timer)start();};'
            . 'document.addEventListener("keydown",function(ev){if(!box||box.style.display==="none")return;if(ev.key==="Escape")window.mncGalSlideClose();else if(ev.key==="ArrowLeft")window.mncGalSlideStep(-1);else if(ev.key==="ArrowRight")window.mncGalSlideStep(1);else if(ev.key===" "){ev.preventDefault();window.mncGalSlideToggle();}});'
            . 'var st=document.getElementById("mnc_gal_ss_stage");if(st){st.addEventListener("touchstart",function(e){sx=e.changedTouches[0].screenX;},{passive:true});st.addEventListener("touchend",function(e){var dx=e.changedTouches[0].screenX-sx;if(Math.abs(dx)>40)window.mncGalSlideStep(dx<0?1:-1);},{passive:true});}'
            . '})();</script>';
    }

    /** @param array<string, mixed> $cfg */
    private function renderShell(
        App $app,
        array $cfg,
        string $pageTitle,
        string $bodyHtml,
        string $navHtml,
        string $breadcrumb,
        string $heroMeta,
        string $extraHtml = ''
    ): Response {
        $e = static fn(mixed $v): string => Security::escape($v);
        $siteName = trim($app->config()->getString('site_name', 'MyNextCMS')) ?: 'MyNextCMS';
        $galTitle = trim((string)($cfg['config_name'] ?: 'Bilder-Galerie'));

        $flashes = '';
        foreach (Session::pullFlashes() as $fl) {
            $cls = ($fl['type'] ?? '') === 'error' ? 'mnc-alert mnc-alert-error' : 'mnc-alert mnc-alert-success';
            $flashes .= '<div class="' . $cls . '">' . $e((string)($fl['message'] ?? '')) . '</div>';
        }

        $inner = '<div class="mnc-gal-shell">'
            . '<div class="mnc-gal-hero">'
            . '<div><div class="mnc-gal-kicker">' . $e($siteName) . ' &bull; Bildergalerie</div>'
            . '<h1 class="mnc-gal-hero-title">' . $e($galTitle) . '</h1></div>'
            . '<div class="mnc-gal-hero-r">' . $heroMeta . '</div>'
            . '</div>'
            . ($navHtml !== '' ? '<div class="mnc-gal-navstrip">' . $navHtml . '</div>' : '')
            . '<div class="mnc-gal-inner">'
            . ($breadcrumb !== '' ? '<div class="mnc-gal-crumb">' . $breadcrumb . '</div>' : '')
            . $flashes
            . $bodyHtml
            . '</div></div>'
            . $extraHtml;

        $fullTitle = trim((string)($cfg['title_prefix'] ?? '') . ' ' . $pageTitle . ' ' . (string)($cfg['title_suffix'] ?? ''));

        $html = $app->view()->render('layout', [
            'pageTitle' => $fullTitle !== '' ? $fullTitle : $pageTitle,
            'content'   => $inner,
        ]);
        return Response::html($html);
    }

    // =========================================================================
    // 3. THEME-BEWUSSTES CSS (100 % --mnc-* VARIABLEN FÜR ALLE STYLES!)
    // =========================================================================

    private static function frontendCss(): string
    {
        return '<style>'
            . '.mnc-gal-shell{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:10px;overflow:hidden;}'
            . '.mnc-gal-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#1f5e31 0%,#144522 100%));color:#fff;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-bottom:2px solid var(--mnc-accent,#249e46);}'
            . '.mnc-gal-kicker{font-size:0.7rem;text-transform:uppercase;letter-spacing:0.45px;opacity:0.86;}'
            . '.mnc-gal-hero-title{margin:2px 0 0;font-size:1.22rem;font-weight:800;color:#fff;}'
            . '.mnc-gal-hero-r{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-gal-hero-pill{background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.34);color:#fff;padding:4px 12px;border-radius:999px;font-size:0.78rem;font-weight:600;}'
            . '.mnc-gal-shell a.mnc-gal-hero-cta,.mnc-gal-hero-cta{background:#fff;border:1px solid rgba(255,255,255,0.85);color:var(--mnc-primary,#176e30) !important;padding:5px 12px;border-radius:5px;font-size:0.8rem;font-weight:700;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;box-shadow:0 1px 3px rgba(0,0,0,0.14);}'
            . '.mnc-gal-shell a.mnc-gal-hero-cta:hover{background:#f3faf5;text-decoration:none !important;}'
            . '.mnc-gal-navstrip{background:var(--mnc-surface);border-bottom:1px solid var(--mnc-border);padding:9px 14px;}'
            . '.mnc-gal-tabs{display:flex;flex-wrap:wrap;gap:5px;align-items:center;}'
            . '.mnc-gal-tab-break{flex-basis:100%;height:0;overflow:hidden;}'
            . '.mnc-gal-shell a.mnc-gal-tab,.mnc-gal-tab{display:inline-flex;align-items:center;padding:5px 10px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface,#fff);color:var(--mnc-primary,#176e30) !important;font-size:0.78rem;font-weight:700;text-decoration:none !important;line-height:1.3;white-space:nowrap;transition:background .15s,border-color .15s,color .15s;}'
            . '.mnc-gal-shell a.mnc-gal-tab:hover,.mnc-gal-tab:hover{background:var(--mnc-primary-soft,#e6f4ea);border-color:var(--mnc-primary);color:var(--mnc-primary) !important;text-decoration:none !important;}'
            . '.mnc-gal-shell a.mnc-gal-tab.is-active,.mnc-gal-tab.is-active{background:var(--mnc-primary);border-color:var(--mnc-primary);color:#fff !important;text-decoration:none !important;}'
            . '.mnc-gal-inner{padding:14px 16px 18px;background:var(--mnc-surface-alt,#f6f9f7);}'
            . '.mnc-gal-crumb{font-size:0.8rem;font-weight:600;color:var(--mnc-muted);margin-bottom:14px;padding:8px 14px;background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:8px;}'
            . '.mnc-gal-crumb a{font-weight:700;}'
            . '.mnc-gal-crumb strong{font-weight:600;color:var(--mnc-text);}'
            . '.mnc-gal-cat-grid{display:grid;grid-template-columns:repeat(var(--mnc-gal-cat-cols,3),minmax(0,1fr));gap:12px;margin-bottom:16px;}'
            . '@media(max-width:860px){.mnc-gal-cat-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}'
            . '@media(max-width:560px){.mnc-gal-cat-grid{grid-template-columns:1fr;}}'
            . '.mnc-gal-cat-card{display:flex;flex-direction:column;background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,0.05);transition:transform .15s,box-shadow .15s;}'
            . '.mnc-gal-cat-card:hover{transform:translateY(-2px);box-shadow:0 5px 14px rgba(15,23,42,0.10);}'
            . '.mnc-gal-cat-cov{position:relative;width:100%;height:148px;background:#101613;display:block;overflow:hidden;text-decoration:none;border-bottom:3px solid var(--mnc-primary);}'
            . '.mnc-gal-cat-cov img{width:100%;height:100%;object-fit:cover;display:block;}'
            . '.mnc-gal-cat-cov img.is-sym{width:100%;height:100%;object-fit:contain;padding:12px;box-sizing:border-box;background:var(--mnc-surface-alt,#eef4f0);display:block;}'
            . '.mnc-gal-cov-empty{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,0.45);}'
            . '.mnc-gal-cat-badge{position:absolute;bottom:8px;right:8px;background:rgba(10,16,12,0.82);color:#fff;font-size:0.72rem;font-weight:700;padding:3px 9px;border-radius:999px;line-height:1.2;}'
            . '.mnc-gal-cat-info{padding:11px 12px 13px;flex:1;background:var(--mnc-surface);}'
            . '.mnc-gal-cat-title{font-weight:700;font-size:0.93rem;line-height:1.28;}'
            . '.mnc-gal-cat-title a{color:var(--mnc-primary);text-decoration:none;}'
            . '.mnc-gal-cat-title a:hover{text-decoration:underline;}'
            . '.mnc-gal-cat-desc{font-size:0.77rem;color:var(--mnc-muted);margin-top:3px;}'
            . '.mnc-gal-subcats{font-size:0.74rem;color:var(--mnc-muted);margin-top:8px;padding-top:7px;border-top:1px solid var(--mnc-border);line-height:1.55;}'
            . '.mnc-gal-subcats a{color:var(--mnc-primary);text-decoration:none;}'
            . '.mnc-gal-subcats a:hover{text-decoration:underline;}'
            . '.mnc-gal-sec-head{display:flex;justify-content:space-between;align-items:center;background:var(--mnc-primary-soft,rgba(31,110,56,0.11));border:1px solid rgba(31,110,56,0.22);padding:8px 13px;border-radius:8px;margin:16px 0 12px;font-size:0.88rem;}'
            . '.mnc-gal-grid{display:grid;grid-template-columns:repeat(var(--mnc-gal-cols,4),minmax(0,1fr));gap:11px;}'
            . '@media(max-width:900px){.mnc-gal-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}'
            . '.mnc-gal-card{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:10px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 1px 3px rgba(15,23,42,0.05);}'
            . '.mnc-gal-thumb{position:relative;height:146px;background:#101613;overflow:hidden;}'
            . '.mnc-gal-thumb a>img{width:100%;height:100%;object-fit:cover;display:block;}'
            . '.mnc-gal-zoom{position:absolute;top:5px;right:5px;background:rgba(255,255,255,0.9);border-radius:4px;padding:3px;line-height:1;box-shadow:0 1px 4px rgba(0,0,0,0.3);}'
            . '.mnc-gal-card-body{padding:7px 8px;font-size:0.8rem;flex:1;display:flex;flex-direction:column;gap:3px;}'
            . '.mnc-gal-card-title{font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
            . '.mnc-gal-card-sub{font-size:0.73rem;color:var(--mnc-muted);}'
            . '.mnc-gal-card-stats{font-size:0.74rem;color:var(--mnc-muted);display:flex;gap:10px;align-items:center;}'
            . '.mnc-gal-stars{color:#d97706;font-size:0.82rem;letter-spacing:0.5px;}'
            . '.mnc-gal-stars.is-empty{color:var(--mnc-muted);opacity:0.55;}'
            . '.mnc-gal-star-num{font-size:0.74rem;color:var(--mnc-muted);letter-spacing:0;}'
            . '.mnc-gal-toolbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;padding:7px 10px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:5px;font-size:0.84rem;}'
            . '.mnc-gal-toolbar-r{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}'
            . '.mnc-gal-pager{margin-top:10px;text-align:right;font-size:0.84rem;}'
            . '.mnc-gal-det-nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;}'
            . '.mnc-gal-shell a.mnc-gal-pill-btn,.mnc-gal-pill-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 13px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text,#1f2822) !important;font-size:0.78rem;font-weight:700;text-decoration:none !important;cursor:pointer;line-height:1.25;}'
            . '.mnc-gal-shell a.mnc-gal-pill-btn:hover,.mnc-gal-pill-btn:hover{border-color:var(--mnc-primary);color:var(--mnc-primary) !important;text-decoration:none !important;}'
            . '.mnc-gal-shell a.mnc-gal-pill-btn.is-green,.mnc-gal-pill-btn.is-green{color:var(--mnc-primary) !important;}'
            . '.mnc-gal-stage{background:#101512;border:1px solid var(--mnc-border);border-radius:10px;padding:14px;text-align:center;}'
            . '.mnc-gal-stage img{max-width:100%;max-height:600px;border-radius:5px;display:inline-block;}'
            . '.mnc-gal-strip{display:flex;justify-content:center;align-items:center;flex-wrap:wrap;gap:8px;margin:12px 0 14px;}'
            . '.mnc-gal-strip-item{display:inline-block;padding:2px;border-radius:5px;border:1px solid var(--mnc-border);background:#fff;opacity:0.84;transition:opacity .15s,transform .15s;}'
            . '.mnc-gal-strip-item:hover{opacity:1;}'
            . '.mnc-gal-strip-item.is-cur{border:2px solid var(--mnc-primary);border-radius:6px;opacity:1;box-shadow:0 2px 8px rgba(31,110,56,0.25);}'
            . '.mnc-gal-strip-item img{display:block;border-radius:3px;}'
            . '.mnc-gal-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center;}'
            . '.mnc-gal-shell a.mnc-gal-act-btn,.mnc-gal-act-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text,#1f2822) !important;font-size:0.78rem;font-weight:700;text-decoration:none !important;cursor:pointer;line-height:1.25;}'
            . '.mnc-gal-shell a.mnc-gal-act-btn:hover,.mnc-gal-act-btn:hover{border-color:var(--mnc-primary);color:var(--mnc-primary) !important;text-decoration:none !important;}'
            . '.mnc-gal-shell a.mnc-gal-act-btn.is-accent,.mnc-gal-act-btn.is-accent{color:var(--mnc-primary) !important;}'
            . '.mnc-gal-vote{margin-left:auto;display:inline-flex;align-items:center;gap:6px;font-size:0.78rem;color:var(--mnc-muted);}'
            . '.mnc-gal-vote-sel{padding:4px 9px;border-radius:6px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text);font-size:0.78rem;}'
            . '.mnc-gal-bb-inp{flex:1;padding:5px 10px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface);color:var(--mnc-text);font-family:Consolas,monospace;font-size:0.78rem;}'
            . '.mnc-gal-fold{margin-top:10px;padding:10px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:8px;}'
            . '.mnc-gal-panel{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,0.04);}'
            . '.mnc-gal-panel-head{background:var(--mnc-primary-soft,rgba(31,110,56,0.11));border-bottom:1px solid rgba(31,110,56,0.20);padding:8px 14px;font-weight:700;font-size:0.86rem;display:flex;justify-content:space-between;align-items:center;}'
            . '.mnc-gal-panel-body{padding:11px 14px;}'
            . '.mnc-gal-pill,a.mnc-gal-pill,a.mnc-gal-pill:visited,a.mnc-gal-pill:hover{display:inline-block;padding:2px 10px;border-radius:999px;background:var(--mnc-primary);color:#fff !important;font-size:0.73rem;font-weight:700;text-decoration:none !important;}'
            . '.mnc-gal-pill.is-soft,a.mnc-gal-pill.is-soft{background:#fff;color:var(--mnc-text) !important;border:1px solid var(--mnc-border);font-weight:600;}'
            . '.mnc-gal-info-tbl{width:100%;border-collapse:collapse;font-size:0.82rem;}'
            . '.mnc-gal-info-tbl th{width:22%;text-align:left;padding:8px 14px;background:var(--mnc-surface);border-top:1px solid var(--mnc-border);font-weight:700;color:var(--mnc-text);}'
            . '.mnc-gal-info-tbl td{padding:8px 14px;border-top:1px solid var(--mnc-border);background:var(--mnc-surface);}'
            . '.mnc-gal-comm-item{padding:9px 12px;border-top:1px solid var(--mnc-border);}'
            . '.mnc-gal-comm-head{display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;margin-bottom:4px;}'
            . '.mnc-gal-ico-btn{background:transparent;border:0;padding:2px;cursor:pointer;display:inline-flex;align-items:center;}'
            . '.mnc-gal-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;}'
            . '@media(max-width:760px){.mnc-gal-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}}'
            . '@media(max-width:480px){.mnc-gal-kpis{grid-template-columns:1fr;}}'
            . '.mnc-gal-kpi{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-left:3px solid var(--mnc-primary);border-radius:8px;padding:13px 10px;text-align:center;box-shadow:0 1px 2px rgba(15,23,42,0.04);}'
            . '.mnc-gal-kpi.is-green{border-left-color:var(--mnc-primary);}'
            . '.mnc-gal-kpi.is-green .mnc-gal-kpi-v{color:var(--mnc-primary);}'
            . '.mnc-gal-kpi.is-dark{border-left-color:#1e293b;}'
            . '.mnc-gal-kpi.is-dark .mnc-gal-kpi-v{color:var(--mnc-text,#1e293b);}'
            . '.mnc-gal-kpi.is-amber{border-left-color:#d97706;}'
            . '.mnc-gal-kpi.is-amber .mnc-gal-kpi-v{color:#b45309;}'
            . '.mnc-gal-kpi-v{font-size:1.3rem;font-weight:800;color:var(--mnc-primary);line-height:1.2;}'
            . '.mnc-gal-kpi-l{font-size:0.68rem;font-weight:600;text-transform:uppercase;letter-spacing:0.4px;color:var(--mnc-muted);margin-top:4px;}'
            . '.mnc-gal-up-card{border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,0.04);}'
            . '.mnc-gal-up-body{padding:14px 16px 16px;display:flex;flex-direction:column;gap:12px;background:var(--mnc-surface);}'
            . '.mnc-gal-up-field{display:flex;flex-direction:column;gap:5px;}'
            . '.mnc-gal-up-lbl{font-size:0.78rem;font-weight:700;color:var(--mnc-text);margin:0;}'
            . '.mnc-gal-shell .mnc-gal-up-inp,.mnc-gal-up-inp{width:100%;padding:8px 11px;border:1px solid var(--mnc-border,#cbd5e1);border-radius:8px;background:var(--mnc-surface);color:var(--mnc-text);font-size:0.83rem;box-sizing:border-box;}'
            . '.mnc-gal-shell .mnc-gal-up-inp:focus,.mnc-gal-up-inp:focus{outline:none;border-color:var(--mnc-primary);box-shadow:0 0 0 2px rgba(43,138,62,0.16);}'
            . '.mnc-gal-shell .mnc-gal-up-txt,.mnc-gal-up-txt{min-height:96px;resize:vertical;font-family:inherit;}'
            . '.mnc-gal-up-cols{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;}'
            . '@media(max-width:680px){.mnc-gal-up-cols{grid-template-columns:1fr;}}'
            . '.mnc-gal-dropzone{border:2px dashed var(--mnc-primary);border-radius:10px;padding:22px 16px;text-align:center;background:var(--mnc-surface-alt,#f8fbf9);transition:background .15s,border-color .15s;}'
            . '.mnc-gal-dropzone.is-drag{background:var(--mnc-primary-soft,rgba(43,138,62,0.10));}'
            . '.mnc-gal-filebox{display:inline-block;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;padding:5px 10px;max-width:100%;}'
            . '.mnc-gal-filebox input[type="file"]{font-size:0.8rem;max-width:100%;}'
            . '.mnc-gal-drop-hint{font-size:0.78rem;color:var(--mnc-muted);margin-top:8px;}'
            . '.mnc-gal-prev-strip{display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-top:10px;}'
            . '.mnc-gal-prev-strip img{width:64px;height:48px;object-fit:cover;border-radius:4px;border:1px solid var(--mnc-border);}'
            . '.mnc-gal-up-foot{display:flex;justify-content:flex-end;margin-top:2px;}'
            . '.mnc-gal-up-submit{display:inline-flex;align-items:center;gap:6px;padding:7px 18px;border:0;border-radius:999px;background:var(--mnc-primary);color:#fff;font-size:0.83rem;font-weight:700;cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,0.18);}'
            . '.mnc-gal-up-submit:hover{filter:brightness(1.07);}'
            . '.mnc-gal-empty{padding:18px;text-align:center;color:var(--mnc-muted);background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:5px;}'
            . '.mnc-gal-ecard-view{display:grid;grid-template-columns:1fr 1fr;gap:14px;background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;padding:14px;}'
            . '@media(max-width:720px){.mnc-gal-ecard-view{grid-template-columns:1fr;}}'
            . '.mnc-gal-ecard-img img{width:100%;border-radius:5px;border:1px solid var(--mnc-border);display:block;}'
            . '.mnc-gal-ecard-meta{font-size:0.8rem;color:var(--mnc-muted);margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid var(--mnc-border);}'
            . '.mnc-gal-w-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px;margin-bottom:6px;}'
            . '.mnc-gal-w-tile{display:block;overflow:hidden;border-radius:4px;border:1px solid var(--mnc-border);}'
            . '.mnc-gal-w-tile img{width:100%;height:54px;object-fit:cover;display:block;}'
            . '.mnc-gal-w-foot{display:flex;justify-content:space-between;align-items:center;font-size:0.75rem;color:var(--mnc-muted);padding-top:4px;border-top:1px solid var(--mnc-border);}'
            . '.mnc-gal-ss{position:fixed;inset:0;z-index:99999;background:rgba(8,12,10,0.95);color:#fff;flex-direction:column;}'
            . '.mnc-gal-ss-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding:10px 16px;background:rgba(0,0,0,0.55);border-bottom:1px solid rgba(255,255,255,0.14);}'
            . '.mnc-gal-ss-ctrl{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-gal-ss-ctrl button,.mnc-gal-ss-ctrl select,.mnc-gal-ss-link{background:rgba(255,255,255,0.14);color:#fff;border:1px solid rgba(255,255,255,0.28);border-radius:4px;padding:4px 9px;font-size:12px;cursor:pointer;text-decoration:none;}'
            . '.mnc-gal-ss-stage{flex:1;position:relative;display:flex;align-items:center;justify-content:center;padding:16px;overflow:hidden;}'
            . '.mnc-gal-ss-stage img{max-width:92%;max-height:84vh;border-radius:5px;box-shadow:0 8px 30px rgba(0,0,0,0.6);}'
            . '.mnc-gal-ss-nav{position:absolute;top:50%;transform:translateY(-50%);background:rgba(0,0,0,0.55);color:#fff;border:1px solid rgba(255,255,255,0.25);width:44px;height:56px;border-radius:6px;font-size:24px;cursor:pointer;}'
            . '.mnc-gal-ss-nav.is-prev{left:14px;}.mnc-gal-ss-nav.is-next{right:14px;}'
            . '</style>';
    }
}
