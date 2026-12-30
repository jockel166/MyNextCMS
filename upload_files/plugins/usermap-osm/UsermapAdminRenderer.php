<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\UsermapOsm;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;

/**
 * Vollständige 4-Tab-ACP-Verwaltung für AddOn #10 „Usermap 2.0 (OpenStreetMap)“
 * (Konfiguration, Städte, Länder-Zuordnung, PLZ & Koordinaten – markante farbige Sektionsköpfe & freistehende CMS-3D-Glanz-Icons).
 */
final class UsermapAdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        UsermapService::ensureSchema($db);
        $cfg = UsermapService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $allowedTabs = ['config', 'cities', 'countries', 'coordinates'];
        $tab = strtolower(trim((string)$request->get('tab', 'config')));
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'config';
        }

        $tPins      = $db->table(UsermapService::TABLE_PINS);
        $tCities    = $db->table(UsermapService::TABLE_CITIES);
        $tCountries = $db->table(UsermapService::TABLE_COUNTRIES);
        $tData      = $db->table(UsermapService::TABLE_DATA);

        // =====================================================================
        // POST-AKTIONEN (CSRF-geschützt + PRG-Redirect)
        // =====================================================================
        if ($request->isPost()) {
            if (!Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
                Session::flash('error', 'Ungültiges Sicherheitstoken (CSRF).');
                return Response::redirect('index.php?route=usermap-osm&tab=' . rawurlencode($tab));
            }

            $act = $request->postString('um_action');

            // Abwärtskompatibel zu Test #51 (manuellen Pin löschen)
            if ($act === 'delete') {
                $db->delete(UsermapService::TABLE_PINS, ['id' => $request->postInt('id', 0)]);
                Session::flash('success', 'Standort-Eintrag wurde entfernt.');
                return Response::redirect('index.php?route=usermap-osm&tab=' . rawurlencode($tab));
            }

            // Tab 1: Konfiguration speichern
            if ($act === 'save_config') {
                $roleTitlesIn = $request->post('role_titles', []);
                $cleanTitles = [];
                if (is_array($roleTitlesIn)) {
                    foreach ($roleTitlesIn as $slug => $lbl) {
                        $s = strtolower(preg_replace('/[^a-z0-9_\-]/i', '', (string)$slug) ?? '');
                        $l = mb_substr(trim((string)$lbl), 0, 80);
                        if ($s !== '' && $l !== '') {
                            $cleanTitles[$s] = $l;
                        }
                    }
                }
                UsermapService::saveConfig($db, $app->config(), [
                    'field_id'     => max(0, $request->postInt('field_id', 0)),
                    'map_height'   => max(360, min(900, $request->postInt('map_height', 540))),
                    'default_zoom' => max(5, min(12, $request->postInt('default_zoom', 6))),
                    'show_cities'  => $request->postInt('show_cities', 0) === 1 ? 1 : 0,
                    'show_guests'  => $request->postInt('show_guests', 0) === 1 ? 1 : 0,
                    'role_titles'  => $cleanTitles,
                ]);
                Session::flash('success', 'Usermap-Konfiguration wurde gespeichert.');
                return Response::redirect('index.php?route=usermap-osm&tab=config');
            }

            // Tab 2: Stadt hinzufügen / löschen
            if ($act === 'add_city') {
                $name = mb_substr(trim($request->postString('city_name')), 0, 240);
                $cc = strtoupper(trim($request->postString('city_country', 'DE')));
                if (!in_array($cc, ['DE', 'AT', 'CH'], true)) {
                    $cc = 'DE';
                }
                $plz = max(0, $request->postInt('city_plz', 0));
                if ($name !== '' && $plz > 0) {
                    $db->execute("INSERT INTO {$tCities} (name, country, plz) VALUES (?, ?, ?)", [$name, $cc, $plz]);
                    Session::flash('success', 'Stadt „' . $name . '“ (' . $cc . ' ' . $plz . ') wurde hinzugefügt.');
                } else {
                    Session::flash('error', 'Bitte gültigen Stadtnamen und PLZ angeben.');
                }
                return Response::redirect('index.php?route=usermap-osm&tab=cities');
            }
            if ($act === 'del_city') {
                $cid = max(0, $request->postInt('city_id', 0));
                if ($cid > 0) {
                    $db->execute("DELETE FROM {$tCities} WHERE id = ?", [$cid]);
                    Session::flash('success', 'Stadt wurde entfernt.');
                }
                return Response::redirect('index.php?route=usermap-osm&tab=cities');
            }

            // Tab 3: Länder-Zuordnung hinzufügen / löschen
            if ($act === 'add_country') {
                $from = mb_substr(trim($request->postString('map_from')), 0, 32);
                $to = strtoupper(trim($request->postString('map_to', 'DE')));
                if (!in_array($to, ['DE', 'AT', 'CH'], true)) {
                    $to = 'DE';
                }
                if ($from !== '') {
                    $db->execute("INSERT INTO {$tCountries} (map_from, map_to) VALUES (?, ?)", [$from, $to]);
                    Session::flash('success', 'Länder-Zuordnung „' . $from . ' → ' . $to . '“ gespeichert.');
                }
                return Response::redirect('index.php?route=usermap-osm&tab=countries');
            }
            if ($act === 'del_country') {
                $id = max(0, $request->postInt('country_id', 0));
                if ($id > 0) {
                    $db->execute("DELETE FROM {$tCountries} WHERE id = ?", [$id]);
                    Session::flash('success', 'Länder-Zuordnung gelöscht.');
                }
                return Response::redirect('index.php?route=usermap-osm&tab=countries');
            }

            // Tab 4: PLZ & Koordinaten anlegen / aktualisieren / löschen
            if ($act === 'add_coord') {
                $plz = max(0, $request->postInt('coord_plz', 0));
                $cc = strtoupper(trim($request->postString('coord_cc', 'DE')));
                if (!in_array($cc, ['DE', 'AT', 'CH'], true)) {
                    $cc = 'DE';
                }
                $cNameMap = ['DE' => 'Germany', 'AT' => 'Austria', 'CH' => 'Switzerland'];
                $latIn = str_replace(',', '.', trim($request->postString('coord_lat')));
                $lngIn = str_replace(',', '.', trim($request->postString('coord_lng')));
                if ($latIn !== '' && $lngIn !== '' && is_numeric($latIn) && is_numeric($lngIn)) {
                    $xy = UsermapService::latLngToXy((float)$latIn, (float)$lngIn);
                    $x = $xy['x'];
                    $y = $xy['y'];
                } else {
                    $x = max(0, min(65535, $request->postInt('coord_x', 0)));
                    $y = max(0, min(65535, $request->postInt('coord_y', 0)));
                }
                if ($plz > 0) {
                    $db->execute("DELETE FROM {$tData} WHERE plz = ? AND countrycode = ?", [$plz, $cc]);
                    $db->execute(
                        "INSERT INTO {$tData} (plz, countrycode, country, x, y) VALUES (?, ?, ?, ?, ?)",
                        [$plz, $cc, $cNameMap[$cc], $x, $y]
                    );
                    Session::flash('success', 'PLZ ' . $cc . ' ' . $plz . ' wurde gespeichert.');
                } else {
                    Session::flash('error', 'Bitte gültige Postleitzahl angeben.');
                }
                return Response::redirect('index.php?route=usermap-osm&tab=coordinates');
            }
            if ($act === 'del_coord') {
                $cid = max(0, $request->postInt('coord_id', 0));
                if ($cid > 0) {
                    $db->execute("DELETE FROM {$tData} WHERE id = ?", [$cid]);
                    Session::flash('success', 'PLZ-Eintrag wurde gelöscht.');
                }
                return Response::redirect('index.php?route=usermap-osm&tab=coordinates');
            }
        }

        // =====================================================================
        // ZÄHLER & TABS (4 TABS)
        // =====================================================================
        $cntCities    = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tCities}") ?? 0);
        $cntCountries = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tCountries}") ?? 0);
        $cntCoords    = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tData}") ?? 0);

        $csrf = UsermapService::csrfInput();
        $icoDel = Icons::svg('delete-circle', 16, 'mnc-ico', 'Löschen');
        $icoEye = Icons::svg('eye', 16, 'mnc-ico', 'Öffnen');

        $tabsDef = [
            'config'      => 'Konfiguration',
            'cities'      => 'Städte (' . $cntCities . ')',
            'countries'   => 'Länder-Zuordnung (' . $cntCountries . ')',
            'coordinates' => 'PLZ & Koordinaten (' . number_format($cntCoords, 0, ',', '.') . ')',
        ];
        $tabBar = '<div class="mnc-um-acp-tabs">';
        foreach ($tabsDef as $k => $lbl) {
            $tabBar .= '<a class="mnc-um-acp-tab' . ($tab === $k ? ' is-active' : '') . '" href="index.php?route=usermap-osm&amp;tab=' . $k . '">' . $e($lbl) . '</a>';
        }
        $tabBar .= '</div>';

        $body = '';

        // ---------------------------------------------------------------------
        // TAB 1: KONFIGURATION
        // ---------------------------------------------------------------------
        if ($tab === 'config') {
            $curField = UsermapService::resolvePlzFieldId($db, $cfg);
            $pfRows = $db->fetchAll('SELECT id, field_key, label FROM ' . $db->table('profile_fields') . ' ORDER BY sorting ASC, id ASC');
            $pfOpts = '<option value="0"' . ((int)$cfg['field_id'] === 0 ? ' selected' : '') . '>Automatisch erkennen (PLZ / Postleitzahl)</option>';
            foreach ($pfRows as $pf) {
                $fid = (int)$pf['id'];
                $sel = ($fid === (int)$cfg['field_id'] || ((int)$cfg['field_id'] === 0 && $fid === $curField)) ? ' selected' : '';
                $pfOpts .= '<option value="' . $fid . '"' . $sel . '>Feld #' . $fid . ' – ' . $e((string)$pf['label']) . ' (' . $e((string)$pf['field_key']) . ')</option>';
            }

            $roleMeta = UsermapService::roleMetaMap($app, $cfg);
            $roleRows = '';
            foreach ($roleMeta as $rSlug => $rm) {
                $roleRows .= '<tr>'
                    . '<td style="width:42%;"><span style="display:inline-block;width:11px;height:11px;border-radius:50%;background:' . $e($rm['color']) . ';margin-right:7px;vertical-align:middle;"></span>'
                    . '<strong style="color:' . $e($rm['color']) . ';">' . $e($rm['label']) . '</strong> <span class="mnc-muted" style="font-size:0.78rem;">(' . $e($rSlug) . ')</span></td>'
                    . '<td><input type="text" name="role_titles[' . $e($rSlug) . ']" value="' . $e($rm['label']) . '" style="width:260px;"></td>'
                    . '</tr>';
            }

            $body .= '<form method="post" action="index.php?route=usermap-osm&amp;tab=config">' . $csrf . '<input type="hidden" name="um_action" value="save_config">'
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Grundeinstellungen &amp; Karte</div>'
                . '<table class="mnc-table"><tbody>'
                . '<tr><td style="width:42%;"><strong>PLZ-Profilfeld</strong><div class="mnc-muted" style="font-size:0.78rem;">Welches Benutzerprofilfeld enthält die Postleitzahl?</div></td>'
                . '<td><select name="field_id" style="min-width:260px;">' . $pfOpts . '</select></td></tr>'
                . '<tr><td><strong>Kartenhöhe (Pixel)</strong><div class="mnc-muted" style="font-size:0.78rem;">Empfohlen: 480 – 650 px</div></td>'
                . '<td><input type="number" name="map_height" min="360" max="900" value="' . (int)$cfg['map_height'] . '" style="width:92px;"> px</td></tr>'
                . '<tr><td><strong>Standard-Zoomstufe</strong><div class="mnc-muted" style="font-size:0.78rem;">5 = Europa, 6 = D-A-CH-Übersicht, 7 = Näher</div></td>'
                . '<td><input type="number" name="default_zoom" min="5" max="12" value="' . (int)$cfg['default_zoom'] . '" style="width:92px;"></td></tr>'
                . '<tr><td><strong>Anzeige-Optionen</strong></td>'
                . '<td>'
                . '<label style="display:block;margin-bottom:5px;cursor:pointer;"><input type="checkbox" name="show_cities" value="1"' . (!empty($cfg['show_cities']) ? ' checked' : '') . '> Referenz-Städte standardmäßig einblenden</label>'
                . '<label style="display:block;cursor:pointer;"><input type="checkbox" name="show_guests" value="1"' . (!empty($cfg['show_guests']) ? ' checked' : '') . '> Karte auch für Gäste sichtbar</label>'
                . '</td></tr>'
                . '</tbody></table></div>'
                . '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head"><span>Legenden-Bezeichnungen</span><span style="font-size:0.76rem;opacity:0.88;">Farben kommen automatisch aus deinen ACP-Statusfarben!</span></div>'
                . '<table class="mnc-table"><tbody>' . $roleRows . '</tbody></table></div>'
                . '<button type="submit" class="mnc-btn mnc-btn-primary">Einstellungen speichern</button></form>';

            // Optionale manuelle Pins anzeigen, falls vorhanden
            $pins = $db->fetchAll(
                "SELECT p.*, u.username FROM {$tPins} p LEFT JOIN " . $db->table('users') . " u ON u.id = p.user_id ORDER BY p.updated_at DESC LIMIT 50"
            );
            if ($pins !== []) {
                $pRows = '';
                foreach ($pins as $pin) {
                    $pRows .= '<tr><td><strong>' . $e((string)($pin['username'] ?? ('#' . (int)$pin['user_id']))) . '</strong></td>'
                        . '<td>' . $e((string)$pin['city']) . ' (' . $e((string)$pin['country']) . ')</td>'
                        . '<td><code>' . $e((string)$pin['lat'] . ', ' . (string)$pin['lon']) . '</code></td>'
                        . '<td style="text-align:center;"><form method="post" action="index.php?route=usermap-osm&amp;tab=config" style="display:inline;">' . $csrf
                        . '<input type="hidden" name="um_action" value="delete"><input type="hidden" name="id" value="' . (int)$pin['id'] . '">'
                        . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Pin entfernen?\');" title="Entfernen">' . $icoDel . '</button></form></td></tr>';
                }
                $body .= '<div class="mnc-card" style="margin-top:14px;"><div class="mnc-card-head">Manuell eingetragene Standorte (' . count($pins) . ')</div>'
                    . '<table class="mnc-table"><thead><tr><th>Mitglied</th><th>Ort</th><th>Koordinaten</th><th style="text-align:center;">Entf.</th></tr></thead><tbody>' . $pRows . '</tbody></table></div>';
            }
        }

        // ---------------------------------------------------------------------
        // TAB 2: STÄDTE (109)
        // ---------------------------------------------------------------------
        elseif ($tab === 'cities') {
            $qStr = trim($request->getString('q'));
            $rows = $qStr !== ''
                ? $db->fetchAll("SELECT * FROM {$tCities} WHERE name LIKE ? OR CAST(plz AS CHAR) LIKE ? ORDER BY name ASC LIMIT 200", ['%' . $qStr . '%', '%' . $qStr . '%'])
                : $db->fetchAll("SELECT * FROM {$tCities} ORDER BY name ASC LIMIT 200");

            $body .= '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Neue Stadt anlegen</div>'
                . '<form method="post" action="index.php?route=usermap-osm&amp;tab=cities" style="padding:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">'
                . $csrf . '<input type="hidden" name="um_action" value="add_city">'
                . 'Stadtname: <input type="text" name="city_name" required style="width:220px;">'
                . 'Land: <select name="city_country"><option value="DE">DE</option><option value="AT">AT</option><option value="CH">CH</option></select>'
                . 'PLZ: <input type="number" name="city_plz" required style="width:92px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Hinzufügen</button></form></div>';

            $body .= '<form method="get" action="index.php" style="margin-bottom:10px;display:flex;gap:6px;align-items:center;">'
                . '<input type="hidden" name="route" value="usermap-osm"><input type="hidden" name="tab" value="cities">'
                . '<input type="text" name="q" value="' . $e($qStr) . '" placeholder="Stadt oder PLZ suchen..." style="width:220px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm">Filtern</button></form>';

            $trs = '';
            foreach ($rows as $r) {
                $trs .= '<tr><td><strong>' . $e((string)$r['name']) . '</strong></td>'
                    . '<td style="text-align:center;">' . $e((string)$r['country']) . '</td>'
                    . '<td style="text-align:center;">' . (int)$r['plz'] . '</td>'
                    . '<td style="text-align:center;"><form method="post" action="index.php?route=usermap-osm&amp;tab=cities" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="um_action" value="del_city"><input type="hidden" name="city_id" value="' . (int)$r['id'] . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Stadt wirklich löschen?\');" title="Löschen">' . $icoDel . '</button></form></td></tr>';
            }
            $body .= '<div class="mnc-card"><div class="mnc-card-head"><span>Referenz-Städte (' . count($rows) . ' angezeigt / ' . $cntCities . ' gesamt)</span></div>'
                . '<table class="mnc-table"><thead><tr><th>Stadt</th><th style="text-align:center;width:12%;">Land</th><th style="text-align:center;width:16%;">PLZ</th><th style="text-align:center;width:10%;">Entf.</th></tr></thead><tbody>'
                . ($trs !== '' ? $trs : '<tr><td colspan="4" class="mnc-muted" style="text-align:center;padding:14px;">Keine Städte gefunden.</td></tr>')
                . '</tbody></table></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 3: LÄNDER-ZUORDNUNG (37)
        // ---------------------------------------------------------------------
        elseif ($tab === 'countries') {
            $rows = $db->fetchAll("SELECT * FROM {$tCountries} ORDER BY map_to ASC, map_from ASC");

            $body .= '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head">Neue Länder-Zuordnung</div>'
                . '<form method="post" action="index.php?route=usermap-osm&amp;tab=countries" style="padding:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">'
                . $csrf . '<input type="hidden" name="um_action" value="add_country">'
                . 'Profil-Ländercode (z. B. <code>DE</code>, <code>DEU</code>, <code>SH</code>): <input type="text" name="map_from" required style="width:140px;">'
                . 'Ziel-Land: <select name="map_to"><option value="DE">DE (Deutschland)</option><option value="AT">AT (Österreich)</option><option value="CH">CH (Schweiz)</option></select>'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Hinzufügen</button></form></div>';

            $trs = '';
            foreach ($rows as $r) {
                $trs .= '<tr><td><code>' . $e((string)$r['map_from']) . '</code></td>'
                    . '<td style="text-align:center;"><strong>' . $e((string)$r['map_to']) . '</strong></td>'
                    . '<td style="text-align:center;"><form method="post" action="index.php?route=usermap-osm&amp;tab=countries" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="um_action" value="del_country"><input type="hidden" name="country_id" value="' . (int)$r['id'] . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'Zuordnung wirklich löschen?\');" title="Löschen">' . $icoDel . '</button></form></td></tr>';
            }
            $body .= '<div class="mnc-card"><div class="mnc-card-head">Länder-Zuordnungen (' . count($rows) . ')</div>'
                . '<table class="mnc-table"><thead><tr><th>Profil-Wert (map_from)</th><th style="text-align:center;width:20%;">Ziel-Land (map_to)</th><th style="text-align:center;width:10%;">Entf.</th></tr></thead><tbody>'
                . $trs . '</tbody></table></div>';
        }

        // ---------------------------------------------------------------------
        // TAB 4: PLZ & KOORDINATEN (11.482)
        // ---------------------------------------------------------------------
        elseif ($tab === 'coordinates') {
            $qStr = trim($request->getString('q'));
            $driver = (string)$db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $plzCast = $driver === 'sqlite' ? 'CAST(plz AS TEXT)' : 'CAST(plz AS CHAR)';
            $rows = $qStr !== ''
                ? $db->fetchAll("SELECT * FROM {$tData} WHERE {$plzCast} LIKE ? OR countrycode LIKE ? ORDER BY countrycode ASC, plz ASC LIMIT 100", [$qStr . '%', '%' . $qStr . '%'])
                : $db->fetchAll("SELECT * FROM {$tData} ORDER BY countrycode ASC, plz ASC LIMIT 100");

            $body .= '<div class="mnc-card" style="margin-bottom:12px;"><div class="mnc-card-head"><span>PLZ-Koordinate anlegen / aktualisieren</span><span style="font-size:0.76rem;opacity:0.88;">GPS Lat/Lng ODER klassische X/Y-Werte</span></div>'
                . '<form method="post" action="index.php?route=usermap-osm&amp;tab=coordinates" style="padding:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">'
                . $csrf . '<input type="hidden" name="um_action" value="add_coord">'
                . 'PLZ: <input type="number" name="coord_plz" required style="width:86px;">'
                . 'Land: <select name="coord_cc"><option value="DE">DE</option><option value="AT">AT</option><option value="CH">CH</option></select>'
                . 'GPS Lat/Lng: <input type="text" name="coord_lat" placeholder="53.8655" style="width:92px;"> / <input type="text" name="coord_lng" placeholder="10.6866" style="width:92px;">'
                . 'oder X/Y: <input type="number" name="coord_x" style="width:68px;"> / <input type="number" name="coord_y" style="width:68px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button></form></div>';

            $body .= '<form method="get" action="index.php" style="margin-bottom:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">'
                . '<input type="hidden" name="route" value="usermap-osm"><input type="hidden" name="tab" value="coordinates">'
                . 'PLZ-Suche: <input type="text" name="q" value="' . $e($qStr) . '" placeholder="z. B. 23566 oder 10115" style="width:200px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm">Suchen</button>'
                . '<span class="mnc-muted" style="font-size:0.8rem;">Zeigt bis zu 100 Treffer (Gesamt: ' . number_format($cntCoords, 0, ',', '.') . ' PLZs)</span></form>';

            $trs = '';
            foreach ($rows as $r) {
                $gps = UsermapService::xyToLatLng((int)$r['x'], (int)$r['y']);
                $trs .= '<tr><td><strong>' . (int)$r['plz'] . '</strong></td>'
                    . '<td style="text-align:center;">' . $e((string)$r['countrycode']) . '</td>'
                    . '<td style="text-align:center;">' . (int)$r['x'] . ' / ' . (int)$r['y'] . '</td>'
                    . '<td style="text-align:center;"><code>' . number_format($gps['lat'], 4, '.', '') . ', ' . number_format($gps['lng'], 4, '.', '') . '</code></td>'
                    . '<td style="text-align:center;"><form method="post" action="index.php?route=usermap-osm&amp;tab=coordinates" style="display:inline;">' . $csrf
                    . '<input type="hidden" name="um_action" value="del_coord"><input type="hidden" name="coord_id" value="' . (int)$r['id'] . '">'
                    . '<button type="submit" class="mnc-ico-free-btn" onclick="return confirm(\'PLZ-Eintrag löschen?\');" title="Löschen">' . $icoDel . '</button></form></td></tr>';
            }
            $body .= '<div class="mnc-card"><div class="mnc-card-head">PLZ-Koordinaten (' . number_format($cntCoords, 0, ',', '.') . ' gesamt)</div>'
                . '<table class="mnc-table"><thead><tr><th>PLZ</th><th style="text-align:center;">Land</th><th style="text-align:center;">X / Y (DB)</th><th style="text-align:center;">Berechnetes GPS (OSM)</th><th style="text-align:center;width:10%;">Entf.</th></tr></thead><tbody>'
                . ($trs !== '' ? $trs : '<tr><td colspan="5" class="mnc-muted" style="text-align:center;padding:14px;">Keine PLZ-Einträge gefunden.</td></tr>')
                . '</tbody></table></div>';
        }

        $acpCss = '<style>'
            . '.mnc-um-acp-wrap .mnc-card{padding:0 !important;overflow:hidden;}'
            . '.mnc-um-acp-wrap .mnc-card-head{background:var(--mnc-header-bg,linear-gradient(180deg,var(--mnc-primary,#1f6e38) 0%,var(--mnc-primary-dark,#144d26) 100%));color:#fff !important;font-weight:700;font-size:0.9rem;padding:8px 13px;border-bottom:2px solid var(--mnc-accent,#4ad660);display:flex;align-items:center;justify-content:space-between;gap:8px;}'
            . '.mnc-um-acp-wrap .mnc-card-head a,.mnc-um-acp-wrap .mnc-card-head span{color:#fff !important;}'
            . '.mnc-um-acp-wrap .mnc-card .mnc-table{margin:0;border:0;}'
            . '.mnc-um-acp-wrap .mnc-card .mnc-table td:first-child{font-weight:600;color:var(--mnc-text);}'
            . '.mnc-um-acp-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--mnc-border);}'
            . '.mnc-um-acp-tab{display:inline-flex;align-items:center;padding:5px 11px;border-radius:999px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text);font-size:0.83rem;font-weight:600;text-decoration:none;}'
            . '.mnc-um-acp-tab:hover{border-color:var(--mnc-primary);color:var(--mnc-primary);}'
            . '.mnc-um-acp-tab.is-active{background:var(--mnc-primary);border-color:var(--mnc-primary);color:#fff !important;}'
            . '.mnc-ico-free-btn{background:transparent !important;border:0 !important;padding:2px !important;margin:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;box-shadow:none !important;}'
            . '.mnc-ico-free-btn:hover{transform:scale(1.12);}'
            . '</style>';

        $content = $acpCss . '<div class="mnc-um-acp-wrap">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">'
            . '<p class="mnc-muted" style="margin:0;">Verwaltung der Usermap 2.0 (OpenStreetMap, Referenz-Städte, Länder-Zuordnungen &amp; D-A-CH PLZ-Koordinaten).</p>'
            . '<a class="mnc-btn mnc-btn-sm" href="../index.php?route=usermap" target="_blank">' . $icoEye . ' Memberkarte öffnen</a>'
            . '</div>' . $tabBar . $body . '</div>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Usermap 2.0 (OpenStreetMap)',
            'content'   => $content,
        ]));
    }
}
