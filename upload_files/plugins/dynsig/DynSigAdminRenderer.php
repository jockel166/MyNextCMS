<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Dynsig;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;

/**
 * 1:1 Live-Editor & Verwaltung für AddOn #22 „Dynamische Signatur (DynSig 2.0)“ nach Screenshot 12-47-32:
 * - Sofortige Live-Vorschau bei jeder Änderung, Koordinaten-Raster (20 px), Maus-Koordinaten & Klick-Platzierung
 * - 4 Tabs: Texte & Positionen, Ränge & Farben, Banner & Schriftarten (inkl. Banner-/TTF-Upload), Einbindung & Systemcheck
 */
final class DynSigAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $config = $app->config();
        DynSigService::ensureDefaultBanners();
        $cfg = DynSigService::getConfig($config);

        // Live-Vorschau-PNG direkt aus dem ACP liefern (inkl. optionaler ungespeicherter Live-Overrides!)
        if ($request->getString('mode', '') === 'preview') {
            $uid = max(0, $request->getInt('preview_uid', 0));
            $on = $request->getInt('preview_online', 1) === 1;
            $liveCfg = self::applyPreviewOverrides($cfg, $request);
            $bin = DynSigService::renderPng($app, $uid, $on, $liveCfg);
            return new Response($bin, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        // Schriftarten-Vorschau-PNG (alle *.ttf auf dunklem Hintergrund wie Screenshot 13-02-44)
        if ($request->getString('mode', '') === 'fonts') {
            return new Response(DynSigService::renderFontSheetPng(), 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $tab = $request->getString('tab', 'layout');
        if (!in_array($tab, ['layout', 'ranks', 'banners', 'embed'], true)) {
            $tab = 'layout';
        }
        $previewUid = max(0, $request->getInt('preview_uid', $request->postInt('preview_uid', 0)));

        if ($request->isPost()) {
            $act = $request->postString('ds_action', 'save');

            if ($act === 'upload_banner') {
                $file = $request->file('ds_banner_file');
                if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($file['tmp_name'])) {
                    $tmp = (string)$file['tmp_name'];
                    $info = @getimagesize($tmp);
                    if (is_array($info) && in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF], true)) {
                        $base = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo((string)($file['name'] ?? 'banner'), PATHINFO_FILENAME)) ?: 'banner';
                        $targetName = mb_substr($base, 0, 40) . '_' . substr((string)time(), -4) . '.png';
                        $src = match ($info[2]) {
                            IMAGETYPE_PNG => @imagecreatefrompng($tmp),
                            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
                            IMAGETYPE_GIF => @imagecreatefromgif($tmp),
                            default => false,
                        };
                        if ($src !== false) {
                            imagealphablending($src, true);
                            imagesavealpha($src, true);
                            @imagepng($src, DynSigService::bannerDir() . '/' . $targetName);
                            if ($request->postInt('ds_activate_uploaded', 1) === 1) {
                                $cfg['banner'] = $targetName;
                                DynSigService::saveConfig($db, $config, $cfg);
                            }
                            Session::flash('success', 'Signatur-Banner "' . $targetName . '" wurde sicher hochgeladen.');
                        } else {
                            Session::flash('danger', 'Die Bilddatei konnte nicht verarbeitet werden.');
                        }
                    } else {
                        Session::flash('danger', 'Bitte eine gültige PNG-, JPG- oder GIF-Grafik hochladen.');
                    }
                } else {
                    Session::flash('danger', 'Keine Banner-Datei ausgewählt.');
                }
                return Response::redirect('index.php?route=dynsig-admin&tab=banners&preview_uid=' . $previewUid);
            }

            if ($act === 'upload_font') {
                $file = $request->file('ds_font_file');
                if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($file['tmp_name'])) {
                    $orig = (string)($file['name'] ?? '');
                    if (strtolower(pathinfo($orig, PATHINFO_EXTENSION)) === 'ttf') {
                        $base = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($orig, PATHINFO_FILENAME)) ?: 'font';
                        $target = mb_substr(strtolower($base), 0, 40) . '.ttf';
                        $head = (string)@file_get_contents((string)$file['tmp_name'], false, null, 0, 4);
                        if ($head === "\x00\x01\x00\x00" || $head === 'true' || $head === 'OTTO') {
                            @move_uploaded_file((string)$file['tmp_name'], DynSigService::fontDir() . '/' . $target);
                            if (!is_file(DynSigService::fontDir() . '/' . $target)) {
                                @copy((string)$file['tmp_name'], DynSigService::fontDir() . '/' . $target);
                            }
                            Session::flash('success', 'TrueType-Schriftart "' . $target . '" wurde hochgeladen.');
                        } else {
                            Session::flash('danger', 'Die Datei ist keine gültige TrueType-Schriftart (.ttf).');
                        }
                    } else {
                        Session::flash('danger', 'Nur .ttf-Schriftarten sind zulässig.');
                    }
                }
                return Response::redirect('index.php?route=dynsig-admin&tab=banners&preview_uid=' . $previewUid);
            }

            if ($act === 'delete_banner') {
                $del = DynSigService::sanitizeAssetName($request->postString('ds_delete_banner', ''));
                if ($del !== '' && is_file(DynSigService::bannerDir() . '/' . $del)) {
                    @unlink(DynSigService::bannerDir() . '/' . $del);
                    if ((string)$cfg['banner'] === $del) {
                        $rem = DynSigService::listBanners();
                        $cfg['banner'] = $rem[0] ?? '';
                        DynSigService::saveConfig($db, $config, $cfg);
                    }
                    Session::flash('success', 'Banner "' . $del . '" wurde gelöscht.');
                }
                return Response::redirect('index.php?route=dynsig-admin&tab=banners&preview_uid=' . $previewUid);
            }

            if ($act === 'select_banner') {
                $sel = DynSigService::sanitizeAssetName($request->postString('ds_banner', ''));
                if ($sel !== '' && is_file(DynSigService::bannerDir() . '/' . $sel)) {
                    $cfg['banner'] = $sel;
                    DynSigService::saveConfig($db, $config, $cfg);
                    Session::flash('success', 'Aktives Signatur-Banner geändert auf "' . $sel . '".');
                }
                return Response::redirect('index.php?route=dynsig-admin&tab=banners&preview_uid=' . $previewUid);
            }

            if ($act === 'reset_defaults') {
                $keepBanner = (string)($cfg['banner'] ?? 'emerald_esport.png');
                $def = DynSigService::defaultConfig();
                if ($keepBanner !== '' && is_file(DynSigService::bannerDir() . '/' . $keepBanner)) {
                    $def['banner'] = $keepBanner;
                }
                DynSigService::saveConfig($db, $config, $def);
                Session::flash('success', 'Standardwerte wurden wiederhergestellt.');
                return Response::redirect('index.php?route=dynsig-admin&tab=' . $tab . '&preview_uid=' . $previewUid);
            }

            if ($act === 'save_ranks') {
                $cfg['stats_col'] = $request->postInt('ds_stats_col', 0) === 1 ? 1 : 0;
                $cfg['users_col'] = $request->postInt('ds_users_col', 0) === 1 ? 1 : 0;
                $idents = $request->post('ds_rank_ident', []);
                $names = $request->post('ds_rank_name', []);
                $uCols = $request->post('ds_rank_user_color', []);
                $sCols = $request->post('ds_rank_status_color', []);
                $newRanks = [];
                if (is_array($idents)) {
                    foreach ($idents as $idx => $rawSlug) {
                        $slug = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim((string)$rawSlug))) ?: '';
                        if ($slug === '') {
                            continue;
                        }
                        $newRanks[$slug] = [
                            'name' => mb_substr(trim((string)($names[$idx] ?? '')), 0, 50),
                            'status_color' => DynSigService::normalizeHex((string)($sCols[$idx] ?? '#000000'), '#000000'),
                            'user_color' => DynSigService::normalizeHex((string)($uCols[$idx] ?? '#333333'), '#333333'),
                        ];
                    }
                }
                if ($newRanks !== []) {
                    $cfg['ranks'] = $newRanks;
                }
                DynSigService::saveConfig($db, $config, $cfg);
                Session::flash('success', 'Rangnamen & Signatur-Farben wurden gespeichert.');
                return Response::redirect('index.php?route=dynsig-admin&tab=ranks&preview_uid=' . $previewUid);
            }

            // Tab 1: Allgemeine Optionen + Texte & Positionen + Online-Status speichern
            $selBanner = DynSigService::sanitizeAssetName($request->postString('ds_banner', ''));
            if ($selBanner !== '' && is_file(DynSigService::bannerDir() . '/' . $selBanner)) {
                $cfg['banner'] = $selBanner;
            }
            $cfg['umlaute'] = $request->postInt('ds_umlaute', 0) === 1 ? 1 : 0;
            $cfg['use_rewrite_url'] = $request->postInt('ds_use_rewrite_url', 0) === 1 ? 1 : 0;
            foreach (['username', 'status', 'reg', 'fpost', 'ind1', 'ind2', 'ind3'] as $k) {
                $cfg[$k . '_active'] = $request->postInt('ds_' . $k . '_active', 0) === 1 ? 1 : 0;
                if ($k !== 'username') {
                    $cfg[$k . '_label'] = mb_substr($request->postString('ds_' . $k . '_label', ''), 0, 100);
                }
                $cfg[$k . '_font'] = DynSigService::sanitizeAssetName($request->postString('ds_' . $k . '_font', ''));
                $cfg[$k . '_size'] = max(6, min(48, $request->postInt('ds_' . $k . '_size', 10)));
                $cfg[$k . '_color'] = DynSigService::normalizeHex($request->postString('ds_' . $k . '_color', '#000000'), '#000000');
                $cfg[$k . '_x'] = max(0, min(1200, $request->postInt('ds_' . $k . '_x', 10)));
                $cfg[$k . '_y'] = max(0, min(600, $request->postInt('ds_' . $k . '_y', 10)));
            }
            $cfg['online_active'] = $request->postInt('ds_online_active', 0) === 1 ? 1 : 0;
            $mode = $request->postString('ds_online_mode', 'text');
            $cfg['online_mode'] = in_array($mode, ['text', 'icon', 'both'], true) ? $mode : 'text';
            $cfg['online_label'] = mb_substr($request->postString('ds_online_label', ''), 0, 40);
            $cfg['online_label_online'] = mb_substr(trim($request->postString('ds_online_label_online', 'Online')), 0, 30) ?: 'Online';
            $cfg['online_label_offline'] = mb_substr(trim($request->postString('ds_online_label_offline', 'Offline')), 0, 30) ?: 'Offline';
            $cfg['online_color_online'] = DynSigService::normalizeHex($request->postString('ds_online_color_online', '#16a34a'), '#16a34a');
            $cfg['online_color_offline'] = DynSigService::normalizeHex($request->postString('ds_online_color_offline', '#ff0000'), '#ff0000');
            $cfg['online_font'] = DynSigService::sanitizeAssetName($request->postString('ds_online_font', ''));
            $cfg['online_size'] = max(6, min(48, $request->postInt('ds_online_size', 10)));
            $cfg['online_icon_x'] = max(0, min(1200, $request->postInt('ds_online_icon_x', 6)));
            $cfg['online_icon_y'] = max(0, min(600, $request->postInt('ds_online_icon_y', 6)));
            $cfg['online_text_x'] = max(0, min(1200, $request->postInt('ds_online_text_x', 310)));
            $cfg['online_text_y'] = max(0, min(600, $request->postInt('ds_online_text_y', 55)));

            DynSigService::saveConfig($db, $config, $cfg);
            Session::flash('success', 'DynSig-Layout & Positionen wurden gespeichert.');
            return Response::redirect('index.php?route=dynsig-admin&tab=layout&preview_uid=' . $previewUid);
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $users = $db->fetchAll('SELECT id, username, role_slug FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY is_main_admin DESC, id ASC LIMIT 200');
        if ($previewUid === 0 && $users !== []) {
            $previewUid = (int)$users[0]['id'];
        }
        $banners = DynSigService::listBanners();
        $fonts = DynSigService::listFonts();

        $userOpts = '';
        foreach ($users as $u) {
            $uid = (int)$u['id'];
            $userOpts .= '<option value="' . $uid . '"' . ($uid === $previewUid ? ' selected' : '') . '>#' . $uid . ' – ' . $e($u['username'] . ' (' . $u['role_slug'] . ')') . '</option>';
        }

        $prevUrlOn = 'index.php?route=dynsig-admin&amp;mode=preview&amp;preview_uid=' . $previewUid . '&amp;preview_online=1&amp;t=' . time();

        $tabsHtml = '<div class="mnc-ds-tabs">';
        foreach ([
            'layout' => '1. Texte & Positionen',
            'ranks' => '2. Ränge & Farben',
            'banners' => '3. Banner & Schriftarten',
            'embed' => '4. Einbindung & Systemcheck',
        ] as $tk => $tl) {
            $tabsHtml .= '<a class="mnc-ds-tab' . ($tab === $tk ? ' is-active' : '') . '" href="index.php?route=dynsig-admin&amp;tab=' . $tk . '&amp;preview_uid=' . $previewUid . '">' . $e($tl) . '</a>';
        }
        $tabsHtml .= '</div>';

        $tabBody = match ($tab) {
            'ranks' => self::renderRanksTab($cfg, $previewUid),
            'banners' => self::renderBannersTab($cfg, $banners, $fonts, $previewUid),
            'embed' => self::renderEmbedTab($app, $cfg, $previewUid, $banners, $fonts),
            default => self::renderLayoutTab($cfg, $banners, $fonts, $previewUid),
        };

        $html = self::css()
            . '<div class="mnc-ds-wrap">'
            . '<div class="mnc-ds-head">'
            . '<div class="mnc-ds-head-l">' . Icons::svg('image', 16) . '<span>Dynamische Signatur (DynSig 2.0) &ndash; Live-Editor &amp; Verwaltung</span></div>'
            . '<a class="mnc-ds-hlink" href="../index.php?route=dynsig&amp;id=' . $previewUid . '" target="_blank" rel="noopener">PNG öffnen &nearr;</a>'
            . '</div>'
            // 1:1 Vorschau-Bereich wie Screenshot 12-47-32
            . '<div class="mnc-ds-prevcard">'
            . '<div class="mnc-ds-prevctrl">'
            . '<label class="mnc-ds-ctl"><strong>Vorschau-Benutzer:</strong> '
            . '<select id="mncDsPrevUser">' . $userOpts . '</select></label>'
            . '<label class="mnc-ds-chk"><input type="checkbox" id="mncDsSimOnline" checked> Online simulieren</label>'
            . '<label class="mnc-ds-chk"><input type="checkbox" id="mncDsGridToggle"> Koordinaten-Raster (20 px)</label>'
            . '<button type="button" class="mnc-ds-refbtn" id="mncDsRefreshBtn">Vorschau aktualisieren</button>'
            . '<span class="mnc-ds-mouse" id="mncDsMouse">Maus: &ndash;</span>'
            . '</div>'
            . '<div class="mnc-ds-stage-wrap">'
            . '<div class="mnc-ds-stage" id="mncDsStage">'
            . '<img id="mncDsPrevImg" src="' . $prevUrlOn . '" alt="DynSig Live-Vorschau">'
            . '<div class="mnc-ds-grid" id="mncDsGrid"></div>'
            . '</div></div>'
            . '<div class="mnc-ds-tip" id="mncDsTip"><strong>Tipp zur Positionierung:</strong> Klicke bei einem Textfeld auf &bdquo;Platzieren&ldquo; und anschließend direkt auf die gewünschte Stelle im Vorschau-Banner. Jede Änderung wird sofort live angezeigt!</div>'
            . '</div>'
            . $tabsHtml
            . '<div class="mnc-ds-panel">' . $tabBody . '</div>'
            . '</div>'
            . self::liveEditorScript($tab);

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Dynamische Signatur (DynSig 2.0)',
            'content' => $html,
        ]));
    }

    /**
     * Übernimmt ungespeicherte Live-Vorschau-Parameter aus dem Editor-Formular.
     *
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    private static function applyPreviewOverrides(array $cfg, Request $request): array
    {
        if ($request->getInt('live', 0) !== 1) {
            return $cfg;
        }
        $ban = DynSigService::sanitizeAssetName($request->getString('ds_banner', ''));
        if ($ban !== '' && is_file(DynSigService::bannerDir() . '/' . $ban)) {
            $cfg['banner'] = $ban;
        }
        $cfg['umlaute'] = $request->getInt('ds_umlaute', (int)$cfg['umlaute']) === 1 ? 1 : 0;
        foreach (['username', 'status', 'reg', 'fpost', 'ind1', 'ind2', 'ind3'] as $k) {
            $cfg[$k . '_active'] = $request->getInt('ds_' . $k . '_active', (int)$cfg[$k . '_active']) === 1 ? 1 : 0;
            if ($k !== 'username' && $request->get('ds_' . $k . '_label', null) !== null) {
                $cfg[$k . '_label'] = mb_substr($request->getString('ds_' . $k . '_label', ''), 0, 100);
            }
            if ($request->get('ds_' . $k . '_font', null) !== null) {
                $cfg[$k . '_font'] = DynSigService::sanitizeAssetName($request->getString('ds_' . $k . '_font', ''));
            }
            $cfg[$k . '_size'] = max(6, min(48, $request->getInt('ds_' . $k . '_size', (int)$cfg[$k . '_size'])));
            if ($request->get('ds_' . $k . '_color', null) !== null) {
                $cfg[$k . '_color'] = DynSigService::normalizeHex($request->getString('ds_' . $k . '_color', '#000000'), '#000000');
            }
            $cfg[$k . '_x'] = max(0, min(1200, $request->getInt('ds_' . $k . '_x', (int)$cfg[$k . '_x'])));
            $cfg[$k . '_y'] = max(0, min(600, $request->getInt('ds_' . $k . '_y', (int)$cfg[$k . '_y'])));
        }
        $cfg['online_active'] = $request->getInt('ds_online_active', (int)$cfg['online_active']) === 1 ? 1 : 0;
        $mode = $request->getString('ds_online_mode', (string)$cfg['online_mode']);
        $cfg['online_mode'] = in_array($mode, ['text', 'icon', 'both'], true) ? $mode : 'text';
        if ($request->get('ds_online_label', null) !== null) {
            $cfg['online_label'] = mb_substr($request->getString('ds_online_label', ''), 0, 40);
        }
        if ($request->get('ds_online_label_online', null) !== null) {
            $cfg['online_label_online'] = mb_substr($request->getString('ds_online_label_online', 'Online'), 0, 30);
        }
        if ($request->get('ds_online_label_offline', null) !== null) {
            $cfg['online_label_offline'] = mb_substr($request->getString('ds_online_label_offline', 'Offline'), 0, 30);
        }
        if ($request->get('ds_online_color_online', null) !== null) {
            $cfg['online_color_online'] = DynSigService::normalizeHex($request->getString('ds_online_color_online', '#16a34a'), '#16a34a');
        }
        if ($request->get('ds_online_color_offline', null) !== null) {
            $cfg['online_color_offline'] = DynSigService::normalizeHex($request->getString('ds_online_color_offline', '#ff0000'), '#ff0000');
        }
        if ($request->get('ds_online_font', null) !== null) {
            $cfg['online_font'] = DynSigService::sanitizeAssetName($request->getString('ds_online_font', ''));
        }
        $cfg['online_size'] = max(6, min(48, $request->getInt('ds_online_size', (int)$cfg['online_size'])));
        $cfg['online_icon_x'] = max(0, min(1200, $request->getInt('ds_online_icon_x', (int)$cfg['online_icon_x'])));
        $cfg['online_icon_y'] = max(0, min(600, $request->getInt('ds_online_icon_y', (int)$cfg['online_icon_y'])));
        $cfg['online_text_x'] = max(0, min(1200, $request->getInt('ds_online_text_x', (int)$cfg['online_text_x'])));
        $cfg['online_text_y'] = max(0, min(600, $request->getInt('ds_online_text_y', (int)$cfg['online_text_y'])));
        return $cfg;
    }

    /**
     * @param array<string, mixed> $cfg
     * @param list<string> $banners
     * @param list<string> $fonts
     */
    private static function renderLayoutTab(array $cfg, array $banners, array $fonts, int $previewUid): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $bannerOpts = '';
        foreach ($banners as $bf) {
            $bannerOpts .= '<option value="' . $e($bf) . '"' . ($bf === (string)$cfg['banner'] ? ' selected' : '') . '>' . $e($bf) . '</option>';
        }

        $fields = [
            ['username', 'Benutzername', false, 'Nutzt optional die Rang-Farbe aus Reiter „Ränge & Farben“.'],
            ['status', 'Benutzerrang / Status', true, 'Optionales Präfix vor dem Rangnamen (z. B. „Rang: “).'],
            ['reg', 'Registrierungsdatum', true, 'Zeigt das Anmeldedatum im Format TT.MM.JJJJ.'],
            ['fpost', 'Foren-Beiträge', true, 'Zeigt die aktuelle Beitragszahl des Mitglieds.'],
            ['ind1', 'Freitextzeile 1', true, 'Beliebiger eigener Text (z. B. Seitenname).'],
            ['ind2', 'Freitextzeile 2', true, 'Beliebiger eigener Text (z. B. Domain).'],
            ['ind3', 'Freitextzeile 3', true, 'Optionale dritte Textzeile (z. B. Slogan / TeamSpeak).'],
        ];

        $rows = '';
        foreach ($fields as [$k, $label, $hasLbl, $hint]) {
            $rows .= '<div class="mnc-ds-row">'
                . '<div class="mnc-ds-col-main">'
                . '<label class="mnc-ds-chk"><input type="checkbox" name="ds_' . $k . '_active" value="1"' . (!empty($cfg[$k . '_active']) ? ' checked' : '') . '> <strong>' . $e($label) . '</strong></label>'
                . '<div class="mnc-ds-hint">' . $e($hint) . '</div></div>'
                . '<div class="mnc-ds-col-txt"><span class="mnc-ds-flbl">Text / Präfix</span>'
                . ($hasLbl
                    ? '<input type="text" name="ds_' . $k . '_label" value="' . $e($cfg[$k . '_label']) . '" placeholder="Text / Präfix">'
                    : '<div class="mnc-muted" style="font-size:11.5px;padding-top:5px;">(automatisch Benutzername)</div>')
                . '</div>'
                . '<div class="mnc-ds-col-fnt"><span class="mnc-ds-flbl">Schriftart</span>' . self::fontSelect('ds_' . $k . '_font', $fonts, (string)$cfg[$k . '_font']) . '</div>'
                . '<div class="mnc-ds-col-num"><span class="mnc-ds-flbl">Größe</span><input type="number" name="ds_' . $k . '_size" min="6" max="48" value="' . (int)$cfg[$k . '_size'] . '"></div>'
                . '<div class="mnc-ds-col-clr"><span class="mnc-ds-flbl">Farbe</span><input type="color" name="ds_' . $k . '_color" value="' . $e(DynSigService::normalizeHex((string)$cfg[$k . '_color'], '#000000')) . '"></div>'
                . '<div class="mnc-ds-col-num"><span class="mnc-ds-flbl">X (px)</span><input type="number" name="ds_' . $k . '_x" min="0" max="1200" value="' . (int)$cfg[$k . '_x'] . '"></div>'
                . '<div class="mnc-ds-col-num"><span class="mnc-ds-flbl">Y (px)</span><input type="number" name="ds_' . $k . '_y" min="0" max="600" value="' . (int)$cfg[$k . '_y'] . '"></div>'
                . '<div class="mnc-ds-col-btn"><button type="button" class="mnc-ds-placebtn" data-place-x="ds_' . $k . '_x" data-place-y="ds_' . $k . '_y" data-place-lbl="' . $e($label) . '">&#9998; Platzieren</button></div>'
                . '</div>';
        }

        return '<form method="post" id="mncDsLayoutForm" action="index.php?route=dynsig-admin&amp;tab=layout&amp;preview_uid=' . $previewUid . '" style="margin:0;">'
            . '<input type="hidden" name="ds_action" value="save">'
            . '<div class="mnc-ds-sec">Allgemeine Optionen</div>'
            . '<div class="mnc-ds-gen">'
            . '<div class="mnc-ds-gen-lbl">Aktives Hintergrund-Banner</div>'
            . '<div class="mnc-ds-gen-ctl">'
            . '<select name="ds_banner" style="min-width:210px;">' . $bannerOpts . '</select>'
            . '<label class="mnc-ds-chk"><input type="checkbox" name="ds_umlaute" value="1"' . (!empty($cfg['umlaute']) ? ' checked' : '') . '> Umlaute im Benutzernamen umschreiben (ä→ae)</label>'
            . '<label class="mnc-ds-chk"><input type="checkbox" name="ds_use_rewrite_url" value="1"' . (!empty($cfg['use_rewrite_url']) ? ' checked' : '') . '> Kurz-URL in [DYNSIG] verwenden</label>'
            . '</div></div>'
            . '<div class="mnc-ds-sec">Textelemente &amp; Koordinaten</div>'
            . '<div class="mnc-ds-rows">' . $rows . '</div>'
            . '<div class="mnc-ds-sec">Online- / Offline-Statusanzeige</div>'
            . '<div class="mnc-ds-online">'
            . '<div class="mnc-ds-col-main">'
            . '<label class="mnc-ds-chk"><input type="checkbox" name="ds_online_active" value="1"' . (!empty($cfg['online_active']) ? ' checked' : '') . '> <strong>Online-Status anzeigen</strong></label>'
            . '<div class="mnc-ds-hint">Wähle Text, Punkt-Icon oder beides.</div></div>'
            . '<div class="mnc-ds-onfields">'
            . '<div class="mnc-ds-ongrid">'
            . '<div><span class="mnc-ds-flbl">Darstellung</span><select name="ds_online_mode">'
            . '<option value="text"' . ((string)$cfg['online_mode'] === 'text' ? ' selected' : '') . '>Als Text (z. B. Status: Online)</option>'
            . '<option value="icon"' . ((string)$cfg['online_mode'] === 'icon' ? ' selected' : '') . '>Als Icon (Grün/Rot)</option>'
            . '<option value="both"' . ((string)$cfg['online_mode'] === 'both' ? ' selected' : '') . '>Text + Icon</option>'
            . '</select></div>'
            . '<div><span class="mnc-ds-flbl">Präfix</span><input type="text" name="ds_online_label" value="' . $e($cfg['online_label']) . '"></div>'
            . '<div><span class="mnc-ds-flbl">Text Online</span><input type="text" name="ds_online_label_online" value="' . $e($cfg['online_label_online']) . '"></div>'
            . '<div><span class="mnc-ds-flbl">Text Offline</span><input type="text" name="ds_online_label_offline" value="' . $e($cfg['online_label_offline']) . '"></div>'
            . '</div>'
            . '<div class="mnc-ds-ongrid2">'
            . '<div><span class="mnc-ds-flbl">Schriftart</span>' . self::fontSelect('ds_online_font', $fonts, (string)$cfg['online_font']) . '</div>'
            . '<div><span class="mnc-ds-flbl">Größe</span><input type="number" name="ds_online_size" min="6" max="48" value="' . (int)$cfg['online_size'] . '"></div>'
            . '<div><span class="mnc-ds-flbl">Farbe Online</span><input type="color" name="ds_online_color_online" value="' . $e(DynSigService::normalizeHex((string)$cfg['online_color_online'], '#16a34a')) . '"></div>'
            . '<div><span class="mnc-ds-flbl">Farbe Offline</span><input type="color" name="ds_online_color_offline" value="' . $e(DynSigService::normalizeHex((string)$cfg['online_color_offline'], '#ff0000')) . '"></div>'
            . '<div><span class="mnc-ds-flbl">Text X</span><input type="number" name="ds_online_text_x" value="' . (int)$cfg['online_text_x'] . '"></div>'
            . '<div><span class="mnc-ds-flbl">Text Y</span><input type="number" name="ds_online_text_y" value="' . (int)$cfg['online_text_y'] . '"></div>'
            . '<div style="align-self:end;"><button type="button" class="mnc-ds-placebtn" data-place-x="ds_online_text_x" data-place-y="ds_online_text_y" data-place-lbl="Online-Status Text">&#9998; Platzieren</button></div>'
            . '<div><span class="mnc-ds-flbl">Icon X</span><input type="number" name="ds_online_icon_x" value="' . (int)$cfg['online_icon_x'] . '"></div>'
            . '<div><span class="mnc-ds-flbl">Icon Y</span><input type="number" name="ds_online_icon_y" value="' . (int)$cfg['online_icon_y'] . '"></div>'
            . '</div></div></div>'
            . '<div class="mnc-ds-foot">'
            . '<button type="submit" class="mnc-ds-fbtn">Einstellungen speichern</button>'
            . '<button type="submit" name="ds_action" value="reset_defaults" class="mnc-ds-fbtn is-reset" onclick="return confirm(\'Standardwerte wirklich wiederherstellen?\');">&#8634; Standardwerte wiederherstellen</button>'
            . '</div>'
            . '</form>';
    }

    /** @param array<string, mixed> $cfg */
    private static function renderRanksTab(array $cfg, int $previewUid): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $ranks = is_array($cfg['ranks'] ?? null) ? $cfg['ranks'] : [];
        $list = [];
        foreach ($ranks as $slug => $meta) {
            $list[] = [
                'slug' => (string)$slug,
                'name' => (string)($meta['name'] ?? ''),
                'status_color' => trim((string)($meta['status_color'] ?? '')) !== '' ? DynSigService::normalizeHex((string)$meta['status_color']) : '#000000',
                'user_color' => trim((string)($meta['user_color'] ?? '')) !== '' ? DynSigService::normalizeHex((string)$meta['user_color']) : '#333333',
            ];
        }
        while (count($list) < 10) {
            $list[] = ['slug' => '', 'name' => '', 'status_color' => '#000000', 'user_color' => '#000000'];
        }

        $rows = '';
        foreach ($list as $idx => $it) {
            $rows .= '<tr>'
                . '<td style="width:42px;text-align:center;color:#475569;font-weight:600;">' . ($idx + 1) . '</td>'
                . '<td><input type="text" class="mnc-ds-inp" name="ds_rank_ident[' . $idx . ']" value="' . $e($it['slug']) . '" placeholder="z. B. admin, mod, member"></td>'
                . '<td><input type="text" class="mnc-ds-inp" name="ds_rank_name[' . $idx . ']" value="' . $e($it['name']) . '" placeholder="Anzeigename auf Banner"></td>'
                . '<td style="width:120px;"><input type="color" class="mnc-ds-swatch" name="ds_rank_status_color[' . $idx . ']" value="' . $e($it['status_color']) . '"></td>'
                . '<td style="width:120px;"><input type="color" class="mnc-ds-swatch" name="ds_rank_user_color[' . $idx . ']" value="' . $e($it['user_color']) . '"></td>'
                . '</tr>';
        }

        return '<form method="post" action="index.php?route=dynsig-admin&amp;tab=ranks&amp;preview_uid=' . $previewUid . '" style="margin:0;">'
            . '<input type="hidden" name="ds_action" value="save_ranks">'
            . '<div class="mnc-ds-sec">Farb-Optionen für Benutzerränge</div>'
            . '<div class="mnc-ds-rankopts">'
            . '<label class="mnc-ds-chk"><input type="checkbox" name="ds_stats_col" value="1"' . (!empty($cfg['stats_col']) ? ' checked' : '') . '> <strong>Rang-Farben für den Status-Text verwenden</strong></label>'
            . '<label class="mnc-ds-chk"><input type="checkbox" name="ds_users_col" value="1"' . (!empty($cfg['users_col']) ? ' checked' : '') . '> <strong>Namens-Farben nach Benutzerrang verwenden</strong></label>'
            . '</div>'
            . '<table class="mnc-ds-tbl"><thead><tr>'
            . '<th style="width:42px;text-align:center;">#</th>'
            . '<th>Rollen-Status-Key</th>'
            . '<th>Anzeigename auf dem Banner</th>'
            . '<th style="width:120px;">Rang-Farbe</th>'
            . '<th style="width:120px;">Namens-Farbe</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table>'
            . '<div class="mnc-ds-foot">'
            . '<button type="submit" class="mnc-ds-fbtn">Einstellungen speichern</button>'
            . '<button type="submit" name="ds_action" value="reset_defaults" class="mnc-ds-fbtn is-reset" onclick="return confirm(\'Standardwerte wirklich wiederherstellen?\');">&#8634; Standardwerte wiederherstellen</button>'
            . '</div>'
            . '</form>';
    }

    /**
     * @param array<string, mixed> $cfg
     * @param list<string> $banners
     * @param list<string> $fonts
     */
    private static function renderBannersTab(array $cfg, array $banners, array $fonts, int $previewUid): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $activeBanner = (string)($cfg['banner'] ?? '');
        $cards = '';
        foreach ($banners as $bf) {
            $isAct = ($bf === $activeBanner);
            $sz = @getimagesize(DynSigService::bannerDir() . '/' . $bf);
            $dim = is_array($sz) ? ('(' . $sz[0] . '×' . $sz[1] . ' px)') : '';
            $cards .= '<div class="mnc-ds-bcard' . ($isAct ? ' is-active' : '') . '">'
                . '<div class="mnc-ds-bimg"><img src="../uploads/dynsig/' . $e($bf) . '?v=' . time() . '" alt="' . $e($bf) . '"></div>'
                . '<div class="mnc-ds-bmeta"><strong>' . $e($bf) . '</strong> <span>' . $e($dim) . '</span></div>'
                . '<div class="mnc-ds-bacts">'
                . '<form method="post" action="index.php?route=dynsig-admin&amp;tab=banners&amp;preview_uid=' . $previewUid . '" style="margin:0;">'
                . '<input type="hidden" name="ds_action" value="select_banner"><input type="hidden" name="ds_banner" value="' . $e($bf) . '">'
                . '<button type="submit" class="mnc-ds-pillbtn is-sel">&#10004; Auswählen</button></form>'
                . ($isAct
                    ? '<span class="mnc-ds-acttxt">Aktiv</span>'
                    : '<form method="post" action="index.php?route=dynsig-admin&amp;tab=banners&amp;preview_uid=' . $previewUid . '" style="margin:0;" onsubmit="return confirm(\'Banner wirklich löschen?\');"><input type="hidden" name="ds_action" value="delete_banner"><input type="hidden" name="ds_delete_banner" value="' . $e($bf) . '"><button type="submit" class="mnc-ds-pillbtn is-del">&#10006; Löschen</button></form>')
                . '</div></div>';
        }

        $fontPrevUrl = 'index.php?route=dynsig-admin&amp;mode=fonts&amp;t=' . time();

        return '<div style="padding:12px 14px 4px;font-weight:800;font-size:12.5px;color:#1e293b;">Verfügbare Hintergrund-Banner (uploads/dynsig/*.png)</div>'
            . '<div class="mnc-ds-bgrid">' . $cards . '</div>'
            . '<div class="mnc-ds-sec" style="border-top:1px solid var(--mnc-acp-border,#d1e3d7);">Schriftarten-Vorschau (uploads/dynsig/fonts/*.ttf &ndash; ' . count($fonts) . ' verfügbar)</div>'
            . '<div style="padding:12px 14px;text-align:center;">'
            . '<button type="button" class="mnc-ds-fbtn" onclick="var b=document.getElementById(\'mncDsFontSheet\');if(b){b.style.display=b.style.display===\'none\'?\'\':\'none\';}">Schriftarten-Vorschau ein-/ausblenden</button>'
            . '<div id="mncDsFontSheet" class="mnc-ds-fontsheet">'
            . '<img src="' . $fontPrevUrl . '" alt="Schriftarten-Vorschau">'
            . '</div></div>'
            . '<div class="mnc-ds-sec" style="border-top:1px solid var(--mnc-acp-border,#d1e3d7);">Neues Hintergrund-Banner oder Schriftart (.ttf) hochladen</div>'
            . '<div style="padding:12px 14px;display:flex;flex-direction:column;gap:10px;">'
            . '<form method="post" enctype="multipart/form-data" action="index.php?route=dynsig-admin&amp;tab=banners&amp;preview_uid=' . $previewUid . '" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:0;">'
            . '<input type="hidden" name="ds_action" value="upload_banner">'
            . '<strong style="min-width:130px;font-size:12px;">Banner (PNG/JPG/GIF):</strong>'
            . '<input type="file" name="ds_banner_file" accept="image/png,image/jpeg,image/gif" required>'
            . '<label class="mnc-ds-chk"><input type="checkbox" name="ds_activate_uploaded" value="1" checked> Direkt aktivieren</label>'
            . '<button type="submit" class="mnc-ds-fbtn">Banner hochladen</button></form>'
            . '<form method="post" enctype="multipart/form-data" action="index.php?route=dynsig-admin&amp;tab=banners&amp;preview_uid=' . $previewUid . '" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:0;">'
            . '<input type="hidden" name="ds_action" value="upload_font">'
            . '<strong style="min-width:130px;font-size:12px;">Schriftart (.ttf):</strong>'
            . '<input type="file" name="ds_font_file" accept=".ttf" required>'
            . '<button type="submit" class="mnc-ds-fbtn">Schriftart hochladen</button></form>'
            . '</div>';
    }

    /**
     * @param array<string, mixed> $cfg
     * @param list<string> $banners
     * @param list<string> $fonts
     */
    private static function renderEmbedTab(App $app, array $cfg, int $previewUid, array $banners, array $fonts): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $baseUrl = rtrim($app->config()->getString('site_url', 'http://localhost'), '/');
        $imgUrl = !empty($cfg['use_rewrite_url'])
            ? ($baseUrl . '/dynsig?id=' . $previewUid)
            : ($baseUrl . '/index.php?route=dynsig&id=' . $previewUid);
        $profUrl = $baseUrl . '/index.php?route=profile&id=' . $previewUid;
        $bbCode = '[url=' . $profUrl . '][img]' . $imgUrl . '[/img][/url]';
        $shortBb = '[DYNSIG=' . $previewUid . ']';
        $htmlCode = '<a href="' . $profUrl . '"><img src="' . $imgUrl . '" alt="Dynamische Signatur"></a>';

        $gdOk = extension_loaded('gd');
        $pngOk = function_exists('imagepng');
        $ttfOk = function_exists('imagettftext');
        $dirOk = is_dir(DynSigService::bannerDir()) && is_writable(DynSigService::bannerDir());
        $pill = static fn(bool $ok, string $y = 'OK', string $n = 'Fehlt'): string => '<span class="mnc-pill ' . ($ok ? 'mnc-pill-ok' : 'mnc-pill-danger') . '">' . ($ok ? $y : $n) . '</span>';

        return '<div class="mnc-ds-sec">Einbindungscodes für Vorschau-Benutzer #' . $previewUid . '</div>'
            . '<table class="mnc-ds-ftbl"><tbody>'
            . '<tr><th>Direkt-URL (PNG)</th><td><input type="text" readonly value="' . $e($imgUrl) . '" onclick="this.select();"></td></tr>'
            . '<tr><th>Foren-BBCode (Kurztag)</th><td><input type="text" readonly value="' . $e($shortBb) . '" onclick="this.select();"></td></tr>'
            . '<tr><th>BBCode (mit Profil-Link)</th><td><input type="text" readonly value="' . $e($bbCode) . '" onclick="this.select();"></td></tr>'
            . '<tr><th>HTML-Code</th><td><input type="text" readonly value="' . $e($htmlCode) . '" onclick="this.select();"></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-ds-sec">Systemcheck</div>'
            . '<table class="mnc-ds-ftbl"><tbody>'
            . '<tr><th>PHP GD-Bibliothek</th><td>' . $pill($gdOk, 'Aktiviert', 'Nicht geladen') . '</td></tr>'
            . '<tr><th>PNG-Ausgabe (imagepng)</th><td>' . $pill($pngOk, 'Bereit', 'Fehlt') . '</td></tr>'
            . '<tr><th>FreeType / TrueType (.ttf)</th><td>' . $pill($ttfOk, 'Verfügbar (' . count($fonts) . ' Fonts)', 'Fallback auf GD-Font') . '</td></tr>'
            . '<tr><th>Banner-Ordner (uploads/dynsig/)</th><td>' . $pill($dirOk, 'Beschreibbar (' . count($banners) . ' Banner)', 'Nicht beschreibbar') . '</td></tr>'
            . '</tbody></table>';
    }

    /** @param list<string> $fonts */
    private static function fontSelect(string $name, array $fonts, string $selected): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $opts = '<option value="">Standard (GD)</option>';
        foreach ($fonts as $f) {
            $lbl = pathinfo($f, PATHINFO_FILENAME);
            $opts .= '<option value="' . $e($f) . '"' . ($f === $selected ? ' selected' : '') . '>' . $e($lbl) . '</option>';
        }
        return '<select name="' . $e($name) . '">' . $opts . '</select>';
    }

    private static function liveEditorScript(string $tab): string
    {
        return '<script>(function(){'
            . 'var img=document.getElementById("mncDsPrevImg"),stage=document.getElementById("mncDsStage"),'
            . 'grid=document.getElementById("mncDsGrid"),gridCb=document.getElementById("mncDsGridToggle"),'
            . 'uSel=document.getElementById("mncDsPrevUser"),onCb=document.getElementById("mncDsSimOnline"),'
            . 'refBtn=document.getElementById("mncDsRefreshBtn"),mouseEl=document.getElementById("mncDsMouse"),'
            . 'tipEl=document.getElementById("mncDsTip"),form=document.getElementById("mncDsLayoutForm");'
            . 'var placeTarget=null,deb=null;'
            . 'function buildUrl(){'
            . 'var q=["route=dynsig-admin","mode=preview","preview_uid="+encodeURIComponent(uSel?uSel.value:"0"),"preview_online="+(onCb&&onCb.checked?"1":"0")];'
            . 'if(form){q.push("live=1");var fd=new FormData(form);'
            . 'form.querySelectorAll("input[type=checkbox]").forEach(function(cb){if(!cb.checked)q.push(encodeURIComponent(cb.name)+"=0");});'
            . 'fd.forEach(function(v,k){if(k!=="ds_action"&&k!=="_csrf_token")q.push(encodeURIComponent(k)+"="+encodeURIComponent(v));});}'
            . 'q.push("t="+Date.now());return "index.php?"+q.join("&");}'
            . 'function refreshNow(){if(img)img.src=buildUrl();}'
            . 'function refreshDebounced(){clearTimeout(deb);deb=setTimeout(refreshNow,180);}'
            . 'if(gridCb&&grid){gridCb.addEventListener("change",function(){grid.classList.toggle("is-on",gridCb.checked);});}'
            . 'if(onCb)onCb.addEventListener("change",refreshNow);'
            . 'if(refBtn)refBtn.addEventListener("click",refreshNow);'
            . 'if(uSel)uSel.addEventListener("change",function(){'
            . ($tab === 'layout' ? 'refreshNow();' : 'location.href="index.php?route=dynsig-admin&tab=' . Security::escape($tab) . '&preview_uid="+encodeURIComponent(uSel.value);')
            . '});'
            . 'if(form){form.addEventListener("input",refreshDebounced);form.addEventListener("change",refreshNow);}'
            . 'document.addEventListener("click",function(ev){'
            . 'var b=ev.target.closest(".mnc-ds-placebtn");if(!b)return;'
            . 'document.querySelectorAll(".mnc-ds-placebtn.is-placing").forEach(function(x){x.classList.remove("is-placing");});'
            . 'if(placeTarget&&placeTarget.btn===b){placeTarget=null;if(stage)stage.classList.remove("is-placing");'
            . 'if(tipEl)tipEl.innerHTML="<strong>Tipp zur Positionierung:</strong> Klicke bei einem Textfeld auf &bdquo;Platzieren&ldquo; und anschließend direkt auf die gewünschte Stelle im Vorschau-Banner. Jede Änderung wird sofort live angezeigt!";return;}'
            . 'b.classList.add("is-placing");if(stage)stage.classList.add("is-placing");'
            . 'placeTarget={btn:b,x:b.getAttribute("data-place-x"),y:b.getAttribute("data-place-y"),lbl:b.getAttribute("data-place-lbl")||"Feld"};'
            . 'if(tipEl)tipEl.innerHTML="<strong>Platzierungs-Modus aktiv für &bdquo;"+placeTarget.lbl+"&ldquo;:</strong> Klicke jetzt direkt auf die gewünschte Stelle im Vorschau-Banner!";'
            . 'if(stage)stage.scrollIntoView({behavior:"smooth",block:"nearest"});'
            . '});'
            . 'if(stage&&img){'
            . 'function coords(ev){var r=img.getBoundingClientRect();if(!r.width||!r.height)return null;'
            . 'var sx=(img.naturalWidth||r.width)/r.width,sy=(img.naturalHeight||r.height)/r.height;'
            . 'return {x:Math.max(0,Math.round((ev.clientX-r.left)*sx)),y:Math.max(0,Math.round((ev.clientY-r.top)*sy))};}'
            . 'stage.addEventListener("mousemove",function(ev){var c=coords(ev);if(c&&mouseEl)mouseEl.textContent="Maus: "+c.x+", "+c.y+" px";});'
            . 'stage.addEventListener("mouseleave",function(){if(mouseEl)mouseEl.textContent="Maus: \u2013";});'
            . 'stage.addEventListener("click",function(ev){if(!placeTarget||!form)return;var c=coords(ev);if(!c)return;'
            . 'var ix=form.querySelector("[name=\'"+placeTarget.x+"\']"),iy=form.querySelector("[name=\'"+placeTarget.y+"\']");'
            . 'if(ix)ix.value=c.x;if(iy)iy.value=c.y;'
            . 'placeTarget.btn.classList.remove("is-placing");stage.classList.remove("is-placing");'
            . 'if(tipEl)tipEl.innerHTML="<strong>Position übernommen ("+placeTarget.lbl+"):</strong> X="+c.x+" px, Y="+c.y+" px &ndash; Klicke unten auf &bdquo;Speichern&ldquo; zum dauerhaften Übernehmen.";'
            . 'placeTarget=null;refreshNow();});'
            . '}'
            . '})();</script>';
    }

    private static function css(): string
    {
        return '<style>'
            . '.mnc-ds-wrap{display:flex;flex-direction:column;gap:12px;}'
            . '.mnc-ds-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#194d29) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#143f21) 100%);border-top:3px solid var(--mnc-acp-head-line,#34b352);color:#fff;padding:11px 16px;border-radius:8px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}'
            . '.mnc-ds-head-l{display:flex;align-items:center;gap:8px;font-weight:800;font-size:14px;color:#fff;}'
            . '.mnc-ds-hlink{color:var(--mnc-acp-top-sub,#dcfce7);text-decoration:none;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:5px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);}'
            . '.mnc-ds-prevcard{background:#fff;border:1px solid var(--mnc-acp-border,#d5e2d9);border-radius:8px;padding:12px 14px;display:flex;flex-direction:column;gap:10px;}'
            . '.mnc-ds-prevctrl{display:flex;align-items:center;gap:12px;flex-wrap:wrap;font-size:12px;}'
            . '.mnc-ds-ctl{display:inline-flex;align-items:center;gap:6px;}'
            . '.mnc-ds-prevctrl select{padding:4px 9px;border:1px solid #d5dfe6 !important;border-radius:4px;font-size:12px;background:#fff;box-shadow:none !important;}'
            . '.mnc-ds-refbtn{padding:4px 11px;border-radius:5px;border:1px solid var(--mnc-acp-border,#a7d7b8);background:var(--mnc-acp-accent-soft,#eef9f1);color:var(--mnc-acp-th-text,#14532d);font-weight:700;font-size:11.5px;cursor:pointer;}'
            . '.mnc-ds-refbtn:hover{background:var(--mnc-acp-hover,#dcfce7);}'
            . '.mnc-ds-mouse{font-size:11.5px;color:#64748b;font-family:ui-monospace,Consolas,monospace;}'
            . '.mnc-ds-stage-wrap{display:flex;justify-content:flex-start;}'
            . '.mnc-ds-stage{position:relative;display:inline-block;line-height:0;border:1px solid #cbd5e1;border-radius:4px;overflow:hidden;box-shadow:0 2px 6px rgba(15,23,42,.1);}'
            . '.mnc-ds-stage.is-placing{cursor:crosshair;outline:2px solid var(--mnc-acp-accent,#16a34a);outline-offset:2px;}'
            . '.mnc-ds-stage img{display:block;max-width:100%;height:auto;}'
            . '.mnc-ds-grid{display:none;position:absolute;inset:0;pointer-events:none;background-image:linear-gradient(to right,rgba(100,116,139,.38) 1px,transparent 1px),linear-gradient(to bottom,rgba(100,116,139,.38) 1px,transparent 1px);background-size:20px 20px;}'
            . '.mnc-ds-grid.is-on{display:block;}'
            . '.mnc-ds-tip{background:#fefce8;border:1px solid #fde047;color:#713f12;padding:7px 11px;border-radius:6px;font-size:11.5px;}'
            . '.mnc-ds-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:-13px;position:relative;z-index:2;padding-left:2px;}'
            . '.mnc-ds-tab{padding:7px 13px;border-radius:7px 7px 0 0;background:#fff;border:1px solid var(--mnc-acp-border,#d5e2d9);color:#1e293b;text-decoration:none;font-size:12px;font-weight:700;}'
            . '.mnc-ds-tab.is-active{border-color:var(--mnc-acp-accent,#166534);border-bottom-color:#fff;color:var(--mnc-acp-th-text,#166534);box-shadow:inset 0 2px 0 var(--mnc-acp-accent,#166534);}'
            . '.mnc-ds-panel{background:#fff;border:1px solid var(--mnc-acp-accent,#166534);border-radius:0 8px 8px 8px;overflow:hidden;box-shadow:0 1px 4px rgba(15,23,42,.05);}'
            . '.mnc-ds-sec{background:var(--mnc-acp-th-top,#e7f3eb);border-bottom:1px solid var(--mnc-acp-border,#d1e3d7);padding:8px 14px;font-weight:800;font-size:12.5px;color:var(--mnc-acp-th-text,#14532d);}'
            . '.mnc-ds-gen{display:grid;grid-template-columns:210px minmax(0,1fr);gap:10px;align-items:center;padding:11px 14px;border-bottom:1px solid var(--mnc-acp-border,#e6eee8);font-size:12px;}'
            . '.mnc-ds-gen-lbl{font-weight:700;color:#1e293b;}'
            . '.mnc-ds-gen-ctl{display:flex;flex-wrap:wrap;gap:14px;align-items:center;}'
            . '.mnc-ds-rows{display:flex;flex-direction:column;}'
            . '.mnc-ds-row{display:grid;grid-template-columns:minmax(185px,1.2fr) minmax(140px,1fr) minmax(135px,.95fr) 68px 58px 68px 68px 96px;gap:8px;align-items:center;padding:10px 14px;border-bottom:1px solid var(--mnc-acp-border,#edf2ee);font-size:12px;}'
            . '@media(max-width:1100px){.mnc-ds-row{grid-template-columns:repeat(auto-fit,minmax(130px,1fr));}}'
            . '.mnc-ds-flbl{display:block;font-size:10.5px;color:#64748b;margin-bottom:2px;font-weight:600;}'
            . '.mnc-ds-row input[type=text],.mnc-ds-row input[type=number],.mnc-ds-row select,.mnc-ds-gen select,.mnc-ds-online input[type=text],.mnc-ds-online input[type=number],.mnc-ds-online select,.mnc-ds-inp{width:100%;box-sizing:border-box;padding:5px 8px;border:1px solid #d5dfe6 !important;border-radius:4px;font-size:12px;background:#fff;color:#1e293b;box-shadow:none !important;outline:none;}'
            . '.mnc-ds-row input:focus,.mnc-ds-row select:focus,.mnc-ds-gen select:focus,.mnc-ds-online input:focus,.mnc-ds-online select:focus,.mnc-ds-inp:focus{border-color:var(--mnc-acp-accent,#16a34a) !important;}'
            . '.mnc-ds-row input[type=color],.mnc-ds-online input[type=color],.mnc-ds-swatch{width:100%;height:28px;padding:0 !important;border:1px solid #cbd5e1 !important;border-radius:3px;cursor:pointer;background:#fff;box-sizing:border-box;-webkit-appearance:none;appearance:none;}'
            . '.mnc-ds-row input[type=color]::-webkit-color-swatch-wrapper,.mnc-ds-online input[type=color]::-webkit-color-swatch-wrapper,.mnc-ds-swatch::-webkit-color-swatch-wrapper{padding:0;}'
            . '.mnc-ds-row input[type=color]::-webkit-color-swatch,.mnc-ds-online input[type=color]::-webkit-color-swatch,.mnc-ds-swatch::-webkit-color-swatch{border:0;border-radius:2px;}'
            . '.mnc-ds-row input[type=color]::-moz-color-swatch,.mnc-ds-online input[type=color]::-moz-color-swatch,.mnc-ds-swatch::-moz-color-swatch{border:0;border-radius:2px;}'
            . '.mnc-ds-rankopts{display:flex;gap:22px;flex-wrap:wrap;padding:11px 14px;border-bottom:1px solid var(--mnc-acp-border,#edf2ee);font-size:12px;background:#fff;}'
            . '.mnc-ds-foot{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;background:var(--mnc-acp-surface-soft,#fafdfb);border-top:1px solid var(--mnc-acp-border,#e2ebe5);}'
            . '.mnc-ds-fbtn{padding:6px 14px;border-radius:5px;border:1px solid var(--mnc-acp-border,#c5d6cc);background:#fff;color:var(--mnc-acp-th-text,#14532d);font-weight:700;font-size:12px;cursor:pointer;}'
            . '.mnc-ds-fbtn:hover{background:var(--mnc-acp-hover,#eef9f1);border-color:var(--mnc-acp-accent,#16a34a);}'
            . '.mnc-ds-fbtn.is-reset{color:var(--mnc-acp-th-text,#166534);}'
            . '.mnc-ds-col-btn{align-self:end;}'
            . '.mnc-ds-placebtn{width:100%;padding:5px 8px;border-radius:5px;border:1px solid var(--mnc-acp-border,#a7d7b8);background:var(--mnc-acp-accent-soft,#f4fbf6);color:var(--mnc-acp-th-text,#14532d);font-weight:700;font-size:11.5px;cursor:pointer;white-space:nowrap;}'
            . '.mnc-ds-placebtn:hover{background:var(--mnc-acp-hover,#dcfce7);}'
            . '.mnc-ds-placebtn.is-placing{background:var(--mnc-acp-accent,#16a34a);border-color:var(--mnc-acp-accent-hover,#15803d);color:#fff;}'
            . '.mnc-ds-online{display:grid;grid-template-columns:minmax(185px,220px) minmax(0,1fr);gap:12px;padding:12px 14px;align-items:start;font-size:12px;}'
            . '.mnc-ds-onfields{display:flex;flex-direction:column;gap:8px;}'
            . '.mnc-ds-ongrid{display:grid;grid-template-columns:minmax(180px,1.4fr) repeat(3,minmax(95px,1fr));gap:8px;}'
            . '.mnc-ds-ongrid2{display:grid;grid-template-columns:minmax(130px,1.2fr) 64px 72px 72px 66px 66px 96px 66px 66px;gap:8px;align-items:center;}'
            . '@media(max-width:1100px){.mnc-ds-online,.mnc-ds-ongrid,.mnc-ds-ongrid2{grid-template-columns:1fr;}}'
            . '.mnc-ds-tbl,.mnc-ds-ftbl{width:100%;border-collapse:collapse;font-size:12px;}'
            . '.mnc-ds-tbl th{background:var(--mnc-acp-th-top,#fafdfb);text-align:left;padding:8px 12px;border-bottom:1px solid var(--mnc-acp-border,#dce8e0);color:var(--mnc-acp-th-text,#14532d);font-weight:700;}'
            . '.mnc-ds-tbl td{padding:8px 12px;border-bottom:1px solid var(--mnc-acp-border,#edf2ee);vertical-align:middle;}'
            . '.mnc-ds-ftbl th{width:26%;text-align:left;padding:9px 14px;border-bottom:1px solid var(--mnc-acp-border,#edf2ee);font-weight:700;background:#fff;}'
            . '.mnc-ds-ftbl td{padding:9px 14px;border-bottom:1px solid var(--mnc-acp-border,#edf2ee);background:#fff;}'
            . '.mnc-ds-ftbl input[type=text]{width:100%;box-sizing:border-box;padding:5px 8px;border:1px solid #d5dfe6 !important;border-radius:4px;font-size:12px;box-shadow:none !important;}'
            . '.mnc-ds-chk{display:inline-flex;align-items:center;gap:5px;cursor:pointer;}'
            . '.mnc-ds-hint{font-size:11px;color:#64748b;margin-top:2px;line-height:1.3;}'
            . '.mnc-ds-bgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,340px));gap:12px;padding:10px 14px 14px;}'
            . '.mnc-ds-bcard{border:1px solid var(--mnc-acp-border,#d5e2d9);border-radius:7px;padding:10px;background:#fff;display:flex;flex-direction:column;gap:7px;}'
            . '.mnc-ds-bcard.is-active{border:2px solid var(--mnc-acp-accent,#2563eb);background:var(--mnc-acp-surface-soft,#f8fbff);}'
            . '.mnc-ds-bimg img{max-width:100%;height:auto;display:block;border-radius:3px;}'
            . '.mnc-ds-bmeta{font-size:11.5px;color:#334155;}'
            . '.mnc-ds-bacts{display:flex;align-items:center;gap:8px;}'
            . '.mnc-ds-pillbtn{padding:3px 10px;border-radius:5px;border:1px solid #d1dce5;background:#fff;font-size:11.5px;font-weight:700;cursor:pointer;color:#1e293b;}'
            . '.mnc-ds-pillbtn.is-sel{color:var(--mnc-acp-th-text,#15803d);border-color:var(--mnc-acp-border,#b7dfc4);background:var(--mnc-acp-accent-soft,#f4fbf6);}'
            . '.mnc-ds-pillbtn.is-sel:hover{background:var(--mnc-acp-hover,#dcfce7);}'
            . '.mnc-ds-pillbtn.is-del{color:#b91c1c;border-color:#fecaca;background:#fef2f2;}'
            . '.mnc-ds-pillbtn.is-del:hover{background:#fee2e2;}'
            . '.mnc-ds-acttxt{font-size:11.5px;color:#64748b;font-weight:600;}'
            . '.mnc-ds-fontsheet{margin-top:12px;background:#181e27;border-radius:7px;padding:12px;overflow:auto;text-align:center;}'
            . '.mnc-ds-fontsheet img{max-width:100%;height:auto;display:inline-block;}'
            . '.mnc-ds-bar{background:linear-gradient(180deg,var(--mnc-acp-head-top,#194d29) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#143f21) 100%);padding:10px 14px;display:flex;justify-content:center;gap:10px;}'
            . '.mnc-ds-save{background:linear-gradient(180deg,var(--mnc-acp-btn-top,#279440) 0%,var(--mnc-acp-btn-bot,#17722c) 100%);border:1px solid var(--mnc-acp-btn-line,#35a852);color:#fff;font-weight:700;font-size:12.5px;padding:7px 20px;border-radius:6px;cursor:pointer;}'
            . '.mnc-ds-save:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#2ca347) 0%,var(--mnc-acp-btn-hover-bot,#1b8133) 100%);}'
            . '.mnc-ds-reset{background:#fff;border:1px solid #cbd5e1;color:#1e293b;font-weight:700;font-size:12.5px;padding:7px 18px;border-radius:6px;cursor:pointer;}'
            . '</style>';
    }
}
