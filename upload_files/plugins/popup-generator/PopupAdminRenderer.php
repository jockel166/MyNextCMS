<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\PopupGenerator;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * 1:1 ACP-Einstellungs- & Audio-Verwaltung für AddOn #20 „Popup Generator 2.0“
 * (Smaragd-ACP-Design, 12 Sound-Vorlagen, HTML5-Audio-Test, Upload & Live-Popup-Vorschau).
 */
final class PopupAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $config = $app->config();
        $cfg = PopupService::getConfig($config);

        if ($request->isPost()) {
            $act = $request->postString('pop_action', 'save');
            if ($act === 'upload_sound') {
                $file = $request->file('sound_file');
                if ($file === null) {
                    Session::flash('danger', 'Bitte eine Audio-Datei (MP3, OGG, WAV oder M4A) auswählen.');
                } else {
                    $res = PopupService::handleAudioUpload($file);
                    if ($res['ok']) {
                        $cfg['popup_sound_im'] = $res['path'];
                        PopupService::saveConfig($db, $config, $cfg);
                        Session::flash('success', 'Audio-Datei hochgeladen und als PN-Popup-Sound ausgewählt: ' . $res['path']);
                    } else {
                        Session::flash('danger', $res['error']);
                    }
                }
                return Response::redirect('index.php?route=popup-generator');
            }

            $soundRaw = trim($request->postString('popup_sound_im'));
            $soundClean = $soundRaw === '' ? '' : PopupService::sanitizeAudioPath($soundRaw);
            if ($soundRaw !== '' && $soundClean === '') {
                Session::flash('danger', 'Ungültiger Audio-Pfad (nur lokale MP3/OGG/WAV/M4A unter uploads/ oder assets/ erlaubt).');
                return Response::redirect('index.php?route=popup-generator');
            }

            $muteStyles = array_keys(PopupService::muteStyleOptions());
            $muteStyle = in_array($request->postString('popup_sound_mute_style', 'speaker'), $muteStyles, true)
                ? $request->postString('popup_sound_mute_style', 'speaker') : 'speaker';

            $newCfg = [
                'popup_enable'              => $request->postInt('popup_enable', 0) === 1,
                'popup_im'                  => $request->postInt('popup_im', 0) === 1,
                'popup_sound_im'            => $soundClean,
                'popup_sound_user_override' => $request->postInt('popup_sound_user_override', 0) === 1,
                'popup_soundrepeat'         => $request->postInt('popup_soundrepeat', 0) === 1,
                'popup_sound_startposition' => max(0, min(600, $request->postInt('popup_sound_startposition', 0))),
                'popup_sound_volume'        => max(1, min(100, $request->postInt('popup_sound_volume', 100))),
                'popup_sound_mute_style'    => $muteStyle,
                'popup_forumposts'          => $request->postInt('popup_forumposts', 0) === 1,
                'popup_register'            => $request->postInt('popup_register', 0) === 1,
                'popup_width'               => max(180, min(420, $request->postInt('popup_width', 210))),
                'popup_vpos'                => max(0, min(800, $request->postInt('popup_vpos', 90))),
                'popup_hpos'                => max(0, min(1200, $request->postInt('popup_hpos', 12))),
                'popup_fade_ms'             => max(200, min(5000, $request->postInt('popup_fade_ms', 1800))),
                'popup_register_title'      => mb_substr(trim($request->postString('popup_register_title', 'Noch nicht registriert...')) ?: 'Noch nicht registriert...', 0, 100),
                'popup_register_text'       => mb_substr(trim($request->postString('popup_register_text', 'Sie sind noch nicht registriert! Einige Bereiche werden für Sie nicht zugänglich sein.')) ?: 'Sie sind noch nicht registriert! Einige Bereiche werden für Sie nicht zugänglich sein.', 0, 300),
            ];
            PopupService::saveConfig($db, $config, $newCfg);
            Session::flash('success', 'Popup-Generator-Einstellungen wurden gespeichert.');
            return Response::redirect('index.php?route=popup-generator');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $soundPath = (string)($cfg['popup_sound_im'] ?? '');
        $soundFound = $soundPath !== '' && PopupService::audioFileExists($soundPath);
        $presets = PopupService::soundPresets();
        $uploaded = PopupService::listUploadedSounds();

        $presetOpts = '<option value="">-- Eigener Pfad / Vorlage wählen --</option>';
        foreach ($presets as $pPath => $pLabel) {
            $existsTag = PopupService::audioFileExists($pPath) ? '' : ' [nicht hochgeladen]';
            $presetOpts .= '<option value="' . $e($pPath) . '"' . ($soundPath === $pPath ? ' selected' : '') . '>'
                . $e($pLabel . $existsTag) . '</option>';
        }
        foreach ($uploaded as $uPath) {
            if (!isset($presets[$uPath])) {
                $presetOpts .= '<option value="' . $e($uPath) . '"' . ($soundPath === $uPath ? ' selected' : '') . '>'
                    . $e('Eigenes Audio: ' . basename($uPath)) . '</option>';
            }
        }

        $muteOpts = '';
        $curMute = (string)($cfg['popup_sound_mute_style'] ?? 'speaker');
        foreach (PopupService::muteStyleOptions() as $mk => $ml) {
            $muteOpts .= '<option value="' . $e($mk) . '"' . ($mk === $curMute ? ' selected' : '') . '>' . $e($ml) . '</option>';
        }

        $yn = static function (string $name, bool $val): string {
            return '<label style="display:inline-flex;align-items:center;gap:5px;margin-right:14px;cursor:pointer;">'
                . '<input type="radio" name="' . $name . '" value="1"' . ($val ? ' checked' : '') . '> Ja</label>'
                . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;">'
                . '<input type="radio" name="' . $name . '" value="0"' . (!$val ? ' checked' : '') . '> Nein</label>';
        };

        $statusBadge = $soundPath === ''
            ? '<span class="mnc-pa-badge is-muted">Deaktiviert (kein Sound)</span>'
            : ($soundFound
                ? '<span class="mnc-pa-badge is-ok">Datei wurde gefunden</span>'
                : '<span class="mnc-pa-badge is-warn">Datei nicht gefunden (unter uploads/popup/ hochladen)</span>');

        // Optionale Live-Vorschau im ACP (inkl. langsamem Ausblenden!)
        $previewHtml = '';
        $prevType = $request->getString('preview', '');
        if (in_array($prevType, ['pm', 'forum', 'register'], true)) {
            $sample = match ($prevType) {
                'pm' => [
                    'type' => 'pm',
                    'dismissKey' => '',
                    'title' => 'Neue Private Nachricht',
                    'body' => 'Sie haben eine ungelesene Private Nachricht in Ihrem Postfach.',
                    'ctaLabel' => 'Zum Postfach',
                    'ctaUrl' => '../index.php?route=pm',
                    'sound' => $soundFound ? '../' . $soundPath : '',
                ],
                'forum' => [
                    'type' => 'forum',
                    'dismissKey' => '',
                    'title' => 'Neue Forenbeiträge',
                    'body' => 'Es gibt 3 neue Forenbeiträge seit Ihrem letzten Besuch.',
                    'ctaLabel' => 'Zum Forum',
                    'ctaUrl' => '../index.php?route=forum',
                    'sound' => '',
                ],
                default => [
                    'type' => 'register',
                    'dismissKey' => '',
                    'title' => (string)($cfg['popup_register_title'] ?? 'Noch nicht registriert...'),
                    'body' => (string)($cfg['popup_register_text'] ?? 'Sie sind noch nicht registriert!'),
                    'ctaLabel' => 'Zur Registrierung',
                    'ctaUrl' => '../index.php?route=register',
                    'sound' => '',
                ],
            };
            $previewHtml = PopupService::renderPopupMarkup($sample, $cfg, true);
        }

        $css = '<style>'
            . '.mnc-pa-panel{background:#fff;border:1px solid var(--mnc-acp-border,#cfdcd3);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:8px;overflow:hidden;margin-bottom:14px;box-shadow:0 1px 4px rgba(15,23,42,.05);}'
            . '.mnc-pa-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%);color:#fff;padding:10px 15px;font-size:13.5px;font-weight:800;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}'
            . '.mnc-pa-sub{background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%) !important;color:#fff !important;font-weight:800 !important;font-size:12.5px;padding:8px 15px !important;}'
            . '.mnc-pa-tbl{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-pa-tbl tr{border-bottom:1px solid var(--mnc-acp-border,#e7efe9);}'
            . '.mnc-pa-tbl tr:last-child{border-bottom:none;}'
            . '.mnc-pa-tbl th{width:34%;min-width:220px;padding:10px 14px;text-align:left;vertical-align:top;color:#1e293b;font-weight:700;background:#fff;}'
            . '.mnc-pa-tbl td{padding:9px 14px;vertical-align:middle;background:#fff;}'
            . '.mnc-pa-help{display:block;font-size:11px;font-weight:400;color:#64748b;margin-top:3px;line-height:1.4;}'
            . '.mnc-pa-tbl input[type=text],.mnc-pa-tbl input[type=number],.mnc-pa-tbl select,.mnc-pa-tbl textarea{padding:5px 9px;border:1px solid #cbd5e1;border-radius:5px;font-size:12.5px;background:#fff;color:#0f172a;}'
            . '.mnc-pa-badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;}'
            . '.mnc-pa-badge.is-ok{background:#dcfce7;color:#166534;}'
            . '.mnc-pa-badge.is-warn{background:#fef3c7;color:#92400e;}'
            . '.mnc-pa-badge.is-muted{background:#f1f5f9;color:#475569;}'
            . '.mnc-pa-bar{padding:9px 14px;background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%);display:flex;gap:8px;align-items:center;flex-wrap:wrap;}'
            . '.mnc-pa-submit{display:inline-flex;align-items:center;padding:6px 14px;border-radius:5px;border:1px solid var(--mnc-acp-btn-line,#4ade80);background:linear-gradient(180deg,var(--mnc-acp-btn-top,#279440) 0%,var(--mnc-acp-btn-bot,#17722c) 100%);color:#fff;font-size:12px;font-weight:700;cursor:pointer;}'
            . '.mnc-pa-submit:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#2ca347) 0%,var(--mnc-acp-btn-hover-bot,#1b8133) 100%);}'
            . '.mnc-pa-prevlink{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.14);color:#fff !important;font-size:11px;font-weight:700;text-decoration:none !important;}'
            . '.mnc-pa-prevlink:hover{background:rgba(255,255,255,.26);}'
            . '</style>';

        $content = $css
            . '<form method="post" action="index.php?route=popup-generator">'
            . '<input type="hidden" name="pop_action" value="save">'
            . '<div class="mnc-pa-panel">'
            . '<div class="mnc-pa-head"><span>Popup Einstellungen</span>'
            . '<div style="display:flex;gap:6px;flex-wrap:wrap;">'
            . '<a class="mnc-pa-prevlink" href="index.php?route=popup-generator&amp;preview=pm">Vorschau: PN</a>'
            . '<a class="mnc-pa-prevlink" href="index.php?route=popup-generator&amp;preview=forum">Vorschau: Forum</a>'
            . '<a class="mnc-pa-prevlink" href="index.php?route=popup-generator&amp;preview=register">Vorschau: Gast</a>'
            . '</div></div>'
            . '<table class="mnc-pa-tbl"><tbody>'
            . '<tr><th>Installierte Edition &amp; Status</th><td><strong>Popup Generator 2.0.0</strong> <span class="mnc-pa-badge is-ok">PHP 8.5 / HTML5 Audio / Smooth Fade-Out</span></td></tr>'
            . '<tr><th>Popups aktivieren<span class="mnc-pa-help">Aktivieren oder deaktivieren Sie hier die gesamte Popupanzeige im Frontend.</span></th>'
            . '<td>' . $yn('popup_enable', !empty($cfg['popup_enable'])) . '</td></tr>'

            . '<tr><td colspan="2" class="mnc-pa-sub">PN- &amp; Sound-Popup-Einstellungen</td></tr>'
            . '<tr><th>PN-Popups aktivieren<span class="mnc-pa-help">Zeigt eingeloggten Benutzern ein Hinweis-Popup bei neuen, ungelesenen Privaten Nachrichten.</span></th>'
            . '<td>' . $yn('popup_im', !empty($cfg['popup_im'])) . '</td></tr>'
            . '<tr><th>PN-Popup-Sound (HTML5 Audio)<span class="mnc-pa-help">Relativer Pfad zu einer lokalen Audio-Datei (MP3, OGG, WAV oder M4A). Beispiel: <code>uploads/popup/Ring.mp3</code> (leer lassen zum Deaktivieren).</span></th>'
            . '<td><div style="display:flex;flex-direction:column;gap:7px;">'
            . '<select id="mncPopPresetSel" style="max-width:420px;">' . $presetOpts . '</select>'
            . '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">'
            . '<input type="text" id="mncPopSoundIn" name="popup_sound_im" value="' . $e($soundPath) . '" style="width:300px;max-width:100%;" placeholder="uploads/popup/Ring.mp3">'
            . $statusBadge . '</div>'
            . '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">'
            . '<button type="button" id="mncPopTestBtn" class="mnc-btn mnc-btn-sm">Audio testen</button>'
            . '<button type="button" id="mncPopStopBtn" class="mnc-btn mnc-btn-sm">Stopp</button>'
            . '<audio id="mncPopTestAud" controls style="height:28px;max-width:260px;"' . ($soundFound ? ' src="../' . $e($soundPath) . '"' : '') . '></audio>'
            . '</div></div></td></tr>'
            . '<tr><th>Persönlichen Profil-PN-Sound bevorzugen<span class="mnc-pa-help">Wenn aktiv, nutzt das PN-Popup den im Benutzerprofil gewählten PN-Sound (1–12), sofern die MP3 unter <code>uploads/popup/</code> existiert.</span></th>'
            . '<td>' . $yn('popup_sound_user_override', !empty($cfg['popup_sound_user_override'])) . '</td></tr>'
            . '<tr><th>Popup-Sound in Endlosschleife<span class="mnc-pa-help">Soll der Benachrichtigungston wiederholt werden, bis das Popup geschlossen oder stummgeschaltet wird?</span></th>'
            . '<td>' . $yn('popup_soundrepeat', !empty($cfg['popup_soundrepeat'])) . '</td></tr>'
            . '<tr><th>Startposition in Sekunden<span class="mnc-pa-help">Optionaler Startpunkt in Sekunden (z. B. 10 startet ab Sekunde 10; 0 = von Anfang an).</span></th>'
            . '<td><input type="number" id="mncPopStartIn" name="popup_sound_startposition" value="' . (int)($cfg['popup_sound_startposition'] ?? 0) . '" min="0" max="600" style="width:90px;"> Sek.</td></tr>'
            . '<tr><th>Sound-Lautstärke (1–100)<span class="mnc-pa-help">Anfangslautstärke des HTML5-Audio-Players in Prozent (1 bis 100).</span></th>'
            . '<td><input type="number" id="mncPopVolIn" name="popup_sound_volume" value="' . (int)($cfg['popup_sound_volume'] ?? 100) . '" min="1" max="100" style="width:90px;"> %</td></tr>'
            . '<tr><th>Sound-Stummschalten-Stil</th><td><select name="popup_sound_mute_style" style="min-width:240px;">' . $muteOpts . '</select></td></tr>'

            . '<tr><td colspan="2" class="mnc-pa-sub">Weitere Popup-Einstellungen</td></tr>'
            . '<tr><th>Neue-Forenbeiträge-Popup aktivieren<span class="mnc-pa-help">Zeigt eingeloggten Benutzern ein Hinweis-Popup, sobald seit dem letzten Besuch neue Forenbeiträge vorhanden sind.</span></th>'
            . '<td>' . $yn('popup_forumposts', !empty($cfg['popup_forumposts'])) . '</td></tr>'
            . '<tr><th>Registrierungs-Popup für Gäste aktivieren<span class="mnc-pa-help">Zeigt nicht angemeldeten Besuchern ein freundliches Hinweis-Popup mit Link zur Registrierung.</span></th>'
            . '<td>' . $yn('popup_register', !empty($cfg['popup_register'])) . '</td></tr>'
            . '<tr><th>Gast-Popup Titel &amp; Hinweistext</th><td><div style="display:flex;flex-direction:column;gap:6px;max-width:440px;">'
            . '<input type="text" name="popup_register_title" value="' . $e((string)($cfg['popup_register_title'] ?? 'Noch nicht registriert...')) . '" maxlength="100">'
            . '<textarea name="popup_register_text" rows="2" maxlength="300">' . $e((string)($cfg['popup_register_text'] ?? '')) . '</textarea>'
            . '</div></td></tr>'
            . '<tr><th>Popup-Breite (Desktop, in Pixel)<span class="mnc-pa-help">Empfohlen: 180 bis 320 px; mobil automatisch als kompakter Toast.</span></th>'
            . '<td><input type="number" name="popup_width" value="' . (int)($cfg['popup_width'] ?? 210) . '" min="180" max="420" style="width:90px;"> px</td></tr>'
            . '<tr><th>Vertikale Position (Desktop, in Pixel)<span class="mnc-pa-help">Abstand von oben (<code>top</code> in Pixel) auf Desktop-Bildschirmen.</span></th>'
            . '<td><input type="number" name="popup_vpos" value="' . (int)($cfg['popup_vpos'] ?? 90) . '" min="0" max="800" style="width:90px;"> px</td></tr>'
            . '<tr><th>Horizontale Position (Desktop, in Pixel)<span class="mnc-pa-help">Abstand von links (<code>left</code> in Pixel) auf Desktop-Bildschirmen.</span></th>'
            . '<td><input type="number" name="popup_hpos" value="' . (int)($cfg['popup_hpos'] ?? 12) . '" min="0" max="1200" style="width:90px;"> px</td></tr>'
            . '<tr><th>Ausblenddauer beim Bestätigen (Fade-Out)<span class="mnc-pa-help">Wie langsam das Popup beim Bestätigen/Schließen weich ausgeblendet wird (Standard: 1800 ms).</span></th>'
            . '<td><input type="number" name="popup_fade_ms" value="' . (int)($cfg['popup_fade_ms'] ?? 1800) . '" min="200" max="5000" step="100" style="width:90px;"> ms</td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-pa-bar"><button type="submit" class="mnc-pa-submit">Speichern</button>'
            . '<button type="reset" class="mnc-pa-prevlink" style="cursor:pointer;">Zurücksetzen</button></div>'
            . '</div></form>'
            . '<form method="post" action="index.php?route=popup-generator" enctype="multipart/form-data">'
            . '<input type="hidden" name="pop_action" value="upload_sound">'
            . '<div class="mnc-pa-panel">'
            . '<div class="mnc-pa-head"><span>Eigene PN-Sound-Datei hochladen (' . count($uploaded) . ' Dateien in uploads/popup/)</span></div>'
            . '<table class="mnc-pa-tbl"><tbody>'
            . '<tr><th>Audio-Datei (MP3, OGG, WAV, M4A · max. 5 MB)</th>'
            . '<td><input type="file" name="sound_file" accept=".mp3,.ogg,.wav,.m4a,audio/*" required></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-pa-bar"><button type="submit" class="mnc-pa-submit">Sound hochladen &amp; auswählen</button></div>'
            . '</div></form>'
            . '<script>(function(){'
            . 'var sel=document.getElementById("mncPopPresetSel"),inp=document.getElementById("mncPopSoundIn"),'
            . 'aud=document.getElementById("mncPopTestAud"),tbtn=document.getElementById("mncPopTestBtn"),sbtn=document.getElementById("mncPopStopBtn"),'
            . 'vol=document.getElementById("mncPopVolIn"),st=document.getElementById("mncPopStartIn");'
            . 'if(sel&&inp){sel.addEventListener("change",function(){if(sel.value){inp.value=sel.value;if(aud)aud.src="../"+sel.value;}});}'
            . 'if(tbtn&&aud&&inp){tbtn.addEventListener("click",function(){var p=(inp.value||"").trim();if(!p)return;aud.src="../"+p.replace(/^\\/+/, "");'
            . 'var v=Math.max(1,Math.min(100,parseInt(vol?vol.value:"100",10)||100));aud.volume=v/100;'
            . 'var s=Math.max(0,parseInt(st?st.value:"0",10)||0);'
            . 'var go=function(){try{if(s>0)aud.currentTime=s;aud.play();}catch(e){}};'
            . 'if(s>0){aud.addEventListener("loadedmetadata",go,{once:true});aud.load();}else{go();}});}'
            . 'if(sbtn&&aud){sbtn.addEventListener("click",function(){try{aud.pause();aud.currentTime=0;}catch(e){}});}'
            . '})();</script>'
            . $previewHtml;

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Popup Generator',
            'content'   => $content,
        ]));
    }
}
