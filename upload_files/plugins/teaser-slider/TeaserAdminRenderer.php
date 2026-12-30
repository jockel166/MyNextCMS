<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\TeaserSlider;

use InvalidArgumentException;
use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;

/**
 * 2-Tab Smaragd-ACP-Verwaltung für AddOn #19 „Teaser-Slider 2.0“
 * (Slides inkl. Bild-Upload, Zeitsteuerung, Sortierpfeilen, Toggle & Live-Vorschau + Slider-Einstellungen).
 */
final class TeaserAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $config = $app->config();
        TeaserService::ensureSchema($db);
        $cfg = TeaserService::getConfig($config);

        $tab = strtolower(trim($request->getString('tab', 'slides')));
        if (!in_array($tab, ['slides', 'settings'], true)) {
            $tab = 'slides';
        }
        $editId = $request->getInt('edit', 0);

        if ($request->isPost()) {
            $act = $request->postString('teaser_action', 'save');
            try {
                if ($act === 'save') {
                    $id = $request->postInt('id', 0);
                    $imgUrl = trim($request->postString('image_url'));
                    $upFile = $request->file('image_file');
                    if ($upFile !== null && (int)($upFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $up = $app->uploader()->uploadImage($upFile, 'media', 4 * 1024 * 1024, 1920, 1080, 'teaser');
                        if (!empty($up['ok'])) {
                            $imgUrl = (string)$up['relative_path'];
                        } else {
                            throw new InvalidArgumentException((string)($up['error'] ?? 'Bild-Upload fehlgeschlagen.'));
                        }
                    }
                    TeaserService::saveSlide($db, $id, [
                        'title'         => $request->postString('title'),
                        'subtitle'      => $request->postString('subtitle'),
                        'badge_text'    => $request->postString('badge_text'),
                        'image_url'     => $imgUrl,
                        'target_url'    => $request->postString('target_url'),
                        'button_label'  => $request->postString('button_label', 'Mehr erfahren'),
                        'open_new_tab'  => $request->postInt('open_new_tab', 0) === 1,
                        'sorting'       => $request->postInt('sorting', 10),
                        'is_active'     => $request->postBool('is_active'),
                        'starts_at_str' => $request->postString('starts_at_str'),
                        'ends_at_str'   => $request->postString('ends_at_str'),
                    ]);
                    Session::flash('success', $id > 0 ? 'Teaser-Slide wurde aktualisiert.' : 'Neuer Teaser-Slide wurde angelegt.');
                    return Response::redirect('index.php?route=teaser-slider&tab=slides');
                }

                if ($act === 'delete') {
                    TeaserService::deleteSlide($db, $request->postInt('id', 0));
                    Session::flash('success', 'Teaser-Slide wurde entfernt.');
                    return Response::redirect('index.php?route=teaser-slider&tab=slides');
                }

                if ($act === 'toggle') {
                    TeaserService::toggleSlide($db, $request->postInt('id', 0));
                    Session::flash('success', 'Slide-Status wurde umgeschaltet.');
                    return Response::redirect('index.php?route=teaser-slider&tab=slides');
                }

                if ($act === 'move') {
                    $dir = $request->postString('direction') === 'up' ? 'up' : 'down';
                    TeaserService::moveSlide($db, $request->postInt('id', 0), $dir);
                    return Response::redirect('index.php?route=teaser-slider&tab=slides');
                }

                if ($act === 'save_settings') {
                    $pos = in_array($request->postString('position'), ['before_portal', 'widget_only'], true)
                        ? $request->postString('position') : 'before_portal';
                    $scope = $request->postString('scope') === 'all' ? 'all' : 'home';
                    $trans = $request->postString('transition') === 'slide' ? 'slide' : 'fade';

                    TeaserService::saveConfig($db, $config, [
                        'enabled'         => $request->postInt('enabled', 0) === 1,
                        'position'        => $pos,
                        'scope'           => $scope,
                        'autoplay_sec'    => max(0, min(30, $request->postInt('autoplay_sec', 6))),
                        'transition'      => $trans,
                        'height_px'       => max(160, min(480, $request->postInt('height_px', 260))),
                        'overlay_opacity' => max(20, min(90, $request->postInt('overlay_opacity', 62))),
                        'show_arrows'     => $request->postInt('show_arrows', 0) === 1,
                        'show_dots'       => $request->postInt('show_dots', 0) === 1,
                        'show_progress'   => $request->postInt('show_progress', 0) === 1,
                        'pause_on_hover'  => $request->postInt('pause_on_hover', 0) === 1,
                        'auto_news_count' => max(0, min(8, $request->postInt('auto_news_count', 3))),
                        'max_slides'      => max(1, min(15, $request->postInt('max_slides', 8))),
                    ]);
                    Session::flash('success', 'Teaser-Slider-Einstellungen wurden gespeichert.');
                    return Response::redirect('index.php?route=teaser-slider&tab=settings');
                }
            } catch (InvalidArgumentException $ex) {
                Session::flash('danger', $ex->getMessage());
                return Response::redirect('index.php?route=teaser-slider&tab=' . $tab);
            }
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $slides = TeaserService::listAllSlides($db);
        $editSlide = $editId > 0 ? TeaserService::findSlide($db, $editId) : null;
        $liveSlides = TeaserService::collectSlides($app, $cfg);

        $css = '<style>'
            . '.mnc-tsa-panel{background:#fff;border:1px solid var(--mnc-acp-border,#cfdcd3);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:8px;overflow:hidden;margin-bottom:14px;box-shadow:0 1px 4px rgba(15,23,42,.05);}'
            . '.mnc-tsa-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%);color:#fff;padding:10px 15px;font-size:13.5px;font-weight:800;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}'
            . '.mnc-tsa-tabs{display:flex;gap:14px;padding:7px 15px;background:var(--mnc-acp-surface-soft,#f4faf6);border-bottom:1px solid var(--mnc-acp-border,#d7e7dc);font-size:12.5px;}'
            . '.mnc-tsa-tabs a{color:#1e293b;text-decoration:none;font-weight:600;padding-bottom:2px;border-bottom:2px solid transparent;}'
            . '.mnc-tsa-tabs a.is-active{color:var(--mnc-acp-th-text,#14532d);font-weight:800;border-bottom-color:var(--mnc-acp-accent,#16a34a);}'
            . '.mnc-tsa-tbl{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-tsa-tbl tr{border-bottom:1px solid var(--mnc-acp-border,#e7efe9);}'
            . '.mnc-tsa-tbl tr:last-child{border-bottom:none;}'
            . '.mnc-tsa-tbl th{width:30%;min-width:200px;padding:9px 14px;text-align:left;vertical-align:top;color:#1e293b;font-weight:700;background:#fff;}'
            . '.mnc-tsa-tbl td{padding:8px 14px;vertical-align:middle;background:#fff;}'
            . '.mnc-tsa-help{display:block;font-size:11px;font-weight:400;color:#64748b;margin-top:2px;line-height:1.38;}'
            . '.mnc-tsa-tbl input[type=text],.mnc-tsa-tbl input[type=number],.mnc-tsa-tbl input[type=datetime-local],.mnc-tsa-tbl select{padding:5px 9px;border:1px solid #cbd5e1;border-radius:5px;font-size:12.5px;background:#fff;color:#0f172a;}'
            . '.mnc-tsa-bar{padding:9px 14px;background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%);display:flex;gap:8px;align-items:center;flex-wrap:wrap;}'
            . '.mnc-tsa-submit{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:5px;border:1px solid var(--mnc-acp-btn-line,#4ade80);background:linear-gradient(180deg,var(--mnc-acp-btn-top,#279440) 0%,var(--mnc-acp-btn-bot,#17722c) 100%);color:#fff;font-size:12px;font-weight:700;cursor:pointer;}'
            . '.mnc-tsa-submit:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#2ca347) 0%,var(--mnc-acp-btn-hover-bot,#1b8133) 100%);}'
            . '.mnc-tsa-list{width:100%;border-collapse:collapse;font-size:12px;}'
            . '.mnc-tsa-list th{background:var(--mnc-acp-th-top,#eaf5ee);color:var(--mnc-acp-th-text,#14532d);padding:7px 10px;text-align:left;border-bottom:1px solid var(--mnc-acp-border,#cde3d3);font-weight:700;}'
            . '.mnc-tsa-list td{padding:7px 10px;border-bottom:1px solid var(--mnc-acp-border,#ebf2ed);vertical-align:middle;}'
            . '.mnc-tsa-thumb{width:76px;height:44px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;display:block;background:var(--mnc-acp-head-bot,#0f3d21);}'
            . '.mnc-tsa-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;}'
            . '.mnc-tsa-pill.is-ok{background:#dcfce7;color:#166534;}'
            . '.mnc-tsa-pill.is-warn{background:#fef3c7;color:#92400e;}'
            . '.mnc-tsa-pill.is-off{background:#f1f5f9;color:#475569;}'
            . '.mnc-tsa-ico{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border:1px solid var(--mnc-acp-border,#d5e2da);border-radius:4px;background:#fff;color:#1e293b;cursor:pointer;text-decoration:none;padding:0;font-size:11px;}'
            . '.mnc-tsa-ico:hover{background:var(--mnc-acp-hover,#eaf5ee);border-color:var(--mnc-acp-accent,#16a34a);color:var(--mnc-acp-th-text,#14532d);}'
            . '</style>';

        $header = '<div class="mnc-tsa-panel">'
            . '<div class="mnc-tsa-head"><span>Teaser-Slider 2.0</span>'
            . '<span style="font-size:11.5px;font-weight:600;opacity:.92;">Manuelle Slides: ' . count($slides)
            . ' &middot; Live sichtbar: ' . count($liveSlides)
            . ' &middot; Status: ' . (!empty($cfg['enabled']) ? 'Aktiv' : 'Aus') . '</span></div>'
            . '<div class="mnc-tsa-tabs">'
            . '<a href="index.php?route=teaser-slider&amp;tab=slides" class="' . ($tab === 'slides' ? 'is-active' : '') . '">1. Slides verwalten (' . count($slides) . ')</a>'
            . '<a href="index.php?route=teaser-slider&amp;tab=settings" class="' . ($tab === 'settings' ? 'is-active' : '') . '">2. Slider-Einstellungen</a>'
            . '</div></div>';

        $body = '';

        if ($tab === 'settings') {
            $yn = static function (string $name, bool $val): string {
                return '<label style="display:inline-flex;align-items:center;gap:5px;margin-right:14px;cursor:pointer;">'
                    . '<input type="radio" name="' . $name . '" value="1"' . ($val ? ' checked' : '') . '> Ja</label>'
                    . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;">'
                    . '<input type="radio" name="' . $name . '" value="0"' . (!$val ? ' checked' : '') . '> Nein</label>';
            };
            $pos = (string)($cfg['position'] ?? 'before_portal');
            $scope = (string)($cfg['scope'] ?? 'home');
            $trans = (string)($cfg['transition'] ?? 'fade');

            $body .= '<form method="post" action="index.php?route=teaser-slider&amp;tab=settings">'
                . '<input type="hidden" name="teaser_action" value="save_settings">'
                . '<div class="mnc-tsa-panel">'
                . '<div class="mnc-tsa-head"><span>Slider-Einstellungen</span></div>'
                . '<table class="mnc-tsa-tbl"><tbody>'
                . '<tr><th>Teaser-Slider aktivieren<span class="mnc-tsa-help">Aktiviert oder pausiert die Frontend-Ausgabe des Sliders.</span></th><td>' . $yn('enabled', !empty($cfg['enabled'])) . '</td></tr>'
                . '<tr><th>Anzeigeposition<span class="mnc-tsa-help">Vollbreites Karussell über dem 3-Spalten-Portal oder ausschließlich als Seitenbox-Widget.</span></th><td><select name="position" style="min-width:280px;">'
                . '<option value="before_portal"' . ($pos === 'before_portal' ? ' selected' : '') . '>Vollbreites Karussell über dem Portal (empfohlen)</option>'
                . '<option value="widget_only"' . ($pos === 'widget_only' ? ' selected' : '') . '>Nur als Seitenbox-Widget (teaser_slider_box)</option>'
                . '</select></td></tr>'
                . '<tr><th>Sichtbarkeit (Seiten)</th><td><select name="scope" style="min-width:280px;">'
                . '<option value="home"' . ($scope === 'home' ? ' selected' : '') . '>Nur auf der Startseite</option>'
                . '<option value="all"' . ($scope === 'all' ? ' selected' : '') . '>Auf allen Frontend-Seiten</option>'
                . '</select></td></tr>'
                . '<tr><th>Automatische News-Slides<span class="mnc-tsa-help">Bindet zusätzlich automatisch die neuesten veröffentlichten News inkl. Bild als Slides ein (0 = nur manuelle Slides).</span></th>'
                . '<td><input type="number" name="auto_news_count" value="' . (int)($cfg['auto_news_count'] ?? 3) . '" min="0" max="8" style="width:90px;"> News</td></tr>'
                . '<tr><th>Maximale Gesamt-Slides</th>'
                . '<td><input type="number" name="max_slides" value="' . (int)($cfg['max_slides'] ?? 8) . '" min="1" max="15" style="width:90px;"> Slides</td></tr>'
                . '<tr><th>Autoplay-Intervall<span class="mnc-tsa-help">Automatischer Wechsel in Sekunden (0 = kein Autoplay).</span></th>'
                . '<td><input type="number" name="autoplay_sec" value="' . (int)($cfg['autoplay_sec'] ?? 6) . '" min="0" max="30" style="width:90px;"> Sek.</td></tr>'
                . '<tr><th>Übergangseffekt</th><td><select name="transition" style="min-width:240px;">'
                . '<option value="fade"' . ($trans === 'fade' ? ' selected' : '') . '>Weiches Überblenden (Fade)</option>'
                . '<option value="slide"' . ($trans === 'slide' ? ' selected' : '') . '>Sanftes Gleiten (Slide)</option>'
                . '</select></td></tr>'
                . '<tr><th>Banner-Höhe (Desktop)</th><td><input type="number" name="height_px" value="' . (int)($cfg['height_px'] ?? 260) . '" min="160" max="480" step="10" style="width:90px;"> px</td></tr>'
                . '<tr><th>Bild-Abdunklung (Kontrast-Overlay)<span class="mnc-tsa-help">Sorgt für optimale Lesbarkeit weißer Schrift auf hellen Bannerbildern (20–90 %).</span></th>'
                . '<td><input type="number" name="overlay_opacity" value="' . (int)($cfg['overlay_opacity'] ?? 62) . '" min="20" max="90" step="2" style="width:90px;"> %</td></tr>'
                . '<tr><th>Vor-/Zurück-Pfeile anzeigen</th><td>' . $yn('show_arrows', !empty($cfg['show_arrows'])) . '</td></tr>'
                . '<tr><th>Indikator-Punkte anzeigen</th><td>' . $yn('show_dots', !empty($cfg['show_dots'])) . '</td></tr>'
                . '<tr><th>Fortschrittsbalken anzeigen</th><td>' . $yn('show_progress', !empty($cfg['show_progress'])) . '</td></tr>'
                . '<tr><th>Bei Maus-Hover pausieren</th><td>' . $yn('pause_on_hover', !empty($cfg['pause_on_hover'])) . '</td></tr>'
                . '</tbody></table>'
                . '<div class="mnc-tsa-bar"><button type="submit" class="mnc-tsa-submit">' . Icons::svg('check', 13) . ' Einstellungen speichern</button></div>'
                . '</div></form>';
        } else {
            $startVal = (!empty($editSlide['starts_at'])) ? date('Y-m-d\TH:i', (int)$editSlide['starts_at']) : '';
            $endVal   = (!empty($editSlide['ends_at'])) ? date('Y-m-d\TH:i', (int)$editSlide['ends_at']) : '';

            $body .= '<form method="post" action="index.php?route=teaser-slider&amp;tab=slides" enctype="multipart/form-data">'
                . '<input type="hidden" name="teaser_action" value="save">'
                . '<input type="hidden" name="id" value="' . (int)($editSlide['id'] ?? 0) . '">'
                . '<div class="mnc-tsa-panel">'
                . '<div class="mnc-tsa-head"><span>' . ($editSlide !== null ? 'Teaser-Slide bearbeiten (#' . (int)$editSlide['id'] . ')' : 'Neuen Teaser-Slide anlegen') . '</span>'
                . ($editSlide !== null ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=teaser-slider&amp;tab=slides" style="background:rgba(255,255,255,.18);color:#fff;border-color:rgba(255,255,255,.4);">+ Neuer Slide</a>' : '')
                . '</div>'
                . '<table class="mnc-tsa-tbl"><tbody>'
                . '<tr><th>Überschrift *<span class="mnc-tsa-help">Haupttitel des Slides im Karussell.</span></th>'
                . '<td><input type="text" name="title" required maxlength="180" style="width:100%;max-width:440px;" value="' . $e((string)($editSlide['title'] ?? '')) . '"></td></tr>'
                . '<tr><th>Badge / Label (optional)<span class="mnc-tsa-help">Kleines farbiges Etikett über dem Titel (z. B. NEU, TURNIER, EVENT).</span></th>'
                . '<td><input type="text" name="badge_text" maxlength="48" style="width:220px;" placeholder="z. B. EVENT" value="' . $e((string)($editSlide['badge_text'] ?? '')) . '"></td></tr>'
                . '<tr><th>Kurztext / Untertitel</th>'
                . '<td><input type="text" name="subtitle" maxlength="320" style="width:100%;max-width:520px;" value="' . $e((string)($editSlide['subtitle'] ?? '')) . '"></td></tr>'
                . '<tr><th>Ziel-Link &amp; Button-Text</th>'
                . '<td><div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">'
                . '<input type="text" name="target_url" maxlength="500" style="width:280px;" value="' . $e((string)($editSlide['target_url'] ?? 'index.php?route=news')) . '" placeholder="index.php?route=news">'
                . '<input type="text" name="button_label" maxlength="64" style="width:155px;" value="' . $e((string)($editSlide['button_label'] ?? 'Mehr erfahren')) . '">'
                . '<label style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><input type="checkbox" name="open_new_tab" value="1"' . (!empty($editSlide['open_new_tab']) ? ' checked' : '') . '> Neuer Tab</label>'
                . '</div></td></tr>'
                . '<tr><th>Hintergrundbild (Pfad / Upload)<span class="mnc-tsa-help">Bestehender Pfad (z. B. <code>uploads/media/...</code>) oder neuer Direkt-Upload (JPG, PNG, WebP, GIF).</span></th>'
                . '<td><div style="display:flex;flex-direction:column;gap:6px;">'
                . '<input type="text" name="image_url" maxlength="255" style="width:100%;max-width:440px;" placeholder="uploads/media/banner.webp" value="' . $e((string)($editSlide['image_url'] ?? '')) . '">'
                . '<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif">'
                . '</div></td></tr>'
                . '<tr><th>Zeitsteuerung (optional)<span class="mnc-tsa-help">Leer = sofort und dauerhaft sichtbar.</span></th>'
                . '<td><div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">'
                . '<label style="font-size:12px;">Ab: <input type="datetime-local" name="starts_at_str" value="' . $e($startVal) . '"></label>'
                . '<label style="font-size:12px;">Bis: <input type="datetime-local" name="ends_at_str" value="' . $e($endVal) . '"></label>'
                . '</div></td></tr>'
                . '<tr><th>Sortierung &amp; Status</th>'
                . '<td><div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;">'
                . '<input type="number" name="sorting" value="' . (int)($editSlide['sorting'] ?? 10) . '" style="width:85px;">'
                . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="is_active" value="1"' . ($editSlide === null || !empty($editSlide['is_active']) ? ' checked' : '') . '> Slide aktiv</label>'
                . '</div></td></tr>'
                . '</tbody></table>'
                . '<div class="mnc-tsa-bar"><button type="submit" class="mnc-tsa-submit">' . Icons::svg('check', 13) . ' Slide speichern</button>'
                . ($editSlide !== null ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=teaser-slider&amp;tab=slides">Abbrechen</a>' : '')
                . '</div></div></form>';

            // Tabelle aller manuellen Slides
            $rowsHtml = '';
            $now = time();
            foreach ($slides as $i => $s) {
                $sid = (int)$s['id'];
                $img = (string)($s['image_url'] ?? '');
                $thumbSrc = $img !== '' ? (preg_match('#^(?:https?:)?/#i', $img) ? $img : '../' . ltrim($img, './')) : '';
                $thumbHtml = $thumbSrc !== ''
                    ? '<a href="' . $e($thumbSrc) . '" data-mnc-lightbox="1" title="' . $e((string)$s['title']) . '"><img class="mnc-tsa-thumb" src="' . $e($thumbSrc) . '" alt=""></a>'
                    : '<div class="mnc-tsa-thumb" style="display:flex;align-items:center;justify-content:center;color:var(--mnc-acp-top-sub,#bbf7d0);font-size:10px;font-weight:700;">Verlauf</div>';

                $stPill = '<span class="mnc-tsa-pill is-off">Aus</span>';
                if (!empty($s['is_active'])) {
                    $stAt = (int)($s['starts_at'] ?? 0);
                    $enAt = (int)($s['ends_at'] ?? 0);
                    if ($stAt > 0 && $stAt > $now) {
                        $stPill = '<span class="mnc-tsa-pill is-warn">Geplant</span>';
                    } elseif ($enAt > 0 && $enAt < $now) {
                        $stPill = '<span class="mnc-tsa-pill is-warn">Abgelaufen</span>';
                    } else {
                        $stPill = '<span class="mnc-tsa-pill is-ok">Aktiv</span>';
                    }
                }

                $rowsHtml .= '<tr>'
                    . '<td style="width:86px;">' . $thumbHtml . '</td>'
                    . '<td style="width:52px;font-weight:700;">' . (int)$s['sorting'] . '</td>'
                    . '<td>'
                    . (!empty($s['badge_text']) ? '<span class="mnc-tsa-pill is-ok" style="margin-right:5px;">' . $e((string)$s['badge_text']) . '</span>' : '')
                    . '<strong>' . $e((string)$s['title']) . '</strong>'
                    . (!empty($s['subtitle']) ? '<div class="mnc-muted" style="font-size:11px;margin-top:2px;">' . $e((string)$s['subtitle']) . '</div>' : '')
                    . '</td>'
                    . '<td><code style="font-size:11px;">' . $e((string)($s['target_url'] ?? '')) . '</code></td>'
                    . '<td style="width:82px;">' . $stPill . '</td>'
                    . '<td style="width:155px;"><div style="display:flex;gap:4px;align-items:center;">'
                    . '<form method="post" action="index.php?route=teaser-slider&amp;tab=slides" style="margin:0;"><input type="hidden" name="teaser_action" value="move"><input type="hidden" name="id" value="' . $sid . '"><input type="hidden" name="direction" value="up"><button type="submit" class="mnc-tsa-ico" title="Nach oben"' . ($i === 0 ? ' disabled' : '') . '>&#9650;</button></form>'
                    . '<form method="post" action="index.php?route=teaser-slider&amp;tab=slides" style="margin:0;"><input type="hidden" name="teaser_action" value="move"><input type="hidden" name="id" value="' . $sid . '"><input type="hidden" name="direction" value="down"><button type="submit" class="mnc-tsa-ico" title="Nach unten"' . ($i === count($slides) - 1 ? ' disabled' : '') . '>&#9660;</button></form>'
                    . '<form method="post" action="index.php?route=teaser-slider&amp;tab=slides" style="margin:0;"><input type="hidden" name="teaser_action" value="toggle"><input type="hidden" name="id" value="' . $sid . '"><button type="submit" class="mnc-tsa-ico" title="Aktiv/Aus umschalten">' . Icons::svg(!empty($s['is_active']) ? 'check' : 'x', 13) . '</button></form>'
                    . '<a class="mnc-tsa-ico" href="index.php?route=teaser-slider&amp;tab=slides&amp;edit=' . $sid . '" title="Bearbeiten">' . Icons::svg('edit', 13) . '</a>'
                    . '<form method="post" action="index.php?route=teaser-slider&amp;tab=slides" style="margin:0;" onsubmit="return confirm(\'Diesen Teaser-Slide wirklich löschen?\');"><input type="hidden" name="teaser_action" value="delete"><input type="hidden" name="id" value="' . $sid . '"><button type="submit" class="mnc-tsa-ico" title="Löschen">' . Icons::svg('trash', 13) . '</button></form>'
                    . '</div></td></tr>';
            }

            $body .= '<div class="mnc-tsa-panel">'
                . '<div class="mnc-tsa-head"><span>Manuelle Teaser-Slides (' . count($slides) . ')</span></div>'
                . ($slides === []
                    ? '<p class="mnc-muted" style="margin:0;padding:12px 15px;">Noch keine manuellen Slides angelegt.' . ((int)($cfg['auto_news_count'] ?? 0) > 0 ? ' Aktuell werden automatisch die neuesten ' . (int)$cfg['auto_news_count'] . ' News als Slides angezeigt.' : '') . '</p>'
                    : '<table class="mnc-tsa-list"><thead><tr><th>Vorschau</th><th>Sort.</th><th>Titel &amp; Untertitel</th><th>Ziel-Link</th><th>Status</th><th>Aktion</th></tr></thead><tbody>' . $rowsHtml . '</tbody></table>')
                . '</div>';
        }

        // Live-Vorschau des aktuellen Karussells direkt im ACP
        if ($liveSlides !== []) {
            $body .= '<div class="mnc-tsa-panel">'
                . '<div class="mnc-tsa-head"><span>Live-Vorschau (' . count($liveSlides) . ' aktive Slides inkl. automatischer News)</span></div>'
                . '<div style="padding:12px;">' . TeaserService::renderSliderHtml($liveSlides, $cfg, '../', 'mncTsAcpPrev') . '</div>'
                . '</div>';
        }

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Teaser-Slider 2.0',
            'content'   => $css . $header . $body,
        ]));
    }
}
