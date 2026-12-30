<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\UsermapOsm;

require_once __DIR__ . '/UsermapService.php';
require_once __DIR__ . '/UsermapAdminRenderer.php';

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

/**
 * 1-Klick-AddOn #10: Usermap 2.0 (OpenStreetMap) – 100 % Clean-Room, 0 externe JS/CSS-CDNs, 0 Core-Patches.
 * Interaktive OSM-Kachel-Karte (D-A-CH), PLZ-Cluster in dynamischen ACP-Statusfarben, zentrale CMS-SVG-Flaggen,
 * 109 Städte, 37 Länder-Zuordnungen, 11.482 PLZ-Koordinaten, Suche, Vollbild, Mein Standort & 4-Tab-ACP.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.usermap_osm', 'Usermap-Standorte & PLZ-Daten verwalten');
        $manager->registerAdminMenuGroup('usermap_osm', 'Usermap 2.0', 'compass', 90);
        $manager->registerAdminMenu('usermap_osm', 'usermap-osm', 'Konfiguration', 'settings', 'plugin.usermap_osm', 10);
        $manager->registerAdminMenu('usermap_osm', 'usermap-osm&tab=cities', 'Städte', 'globe', 'plugin.usermap_osm', 20);
        $manager->registerAdminMenu('usermap_osm', 'usermap-osm&tab=countries', 'Länder-Zuordnung', 'layers', 'plugin.usermap_osm', 30);
        $manager->registerAdminMenu('usermap_osm', 'usermap-osm&tab=coordinates', 'PLZ & Koordinaten', 'compass', 'plugin.usermap_osm', 40);

        $manager->frontendRouter()->add('usermap', fn(Request $r, App $app): Response => $this->renderFrontend($r, $app), ['GET']);
        $manager->frontendRouter()->add('usermap-save', fn(Request $r, App $app): Response => $this->handleSavePin($r, $app), ['POST']);

        $manager->adminRouter()->add('usermap-osm', static fn(Request $r, AdminApp $admin): Response => UsermapAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.usermap_osm');

        $manager->registerWidget('usermap_osm_box', 'Memberkarte', static function (array $wCfg, string $zone, ?App $app = null): string {
            $cntHtml = '';
            if ($app instanceof App) {
                $cfg = UsermapService::getConfig($app->config());
                $data = UsermapService::loadMapPayload($app, $cfg);
                $cntHtml = '<div style="font-size:0.8rem;margin-bottom:6px;"><strong>' . (int)$data['totalUsers'] . '</strong> Mitglieder auf der Karte</div>';
            }
            return $cntHtml . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=usermap">Zur Memberkarte</a>';
        }, 'left');

        $manager->events()->listen('layout.before_header', static function (string $html): string {
            return $html . self::frontendCss();
        }, 30);
    }

    public function install(Database $db, Config $config): void
    {
        UsermapService::ensureSchema($db);
        if ($config->get(UsermapService::CONFIG_KEY, null) === null) {
            UsermapService::saveConfig($db, $config, UsermapService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        UsermapService::dropSchema($db);
    }

    /**
     * Abwärtskompatible Hilfsfunktion (Europa-Projektion auf 640x360).
     *
     * @return array{x: float, y: float}
     */
    public static function projectToSvg(float $lat, float $lon): array
    {
        $clampedLon = max(-12.0, min(32.0, $lon));
        $clampedLat = max(35.0, min(62.0, $lat));
        $x = round((($clampedLon + 12.0) / 44.0) * 600.0 + 20.0, 1);
        $y = round(((62.0 - $clampedLat) / 27.0) * 320.0 + 20.0, 1);
        return ['x' => $x, 'y' => $y];
    }

    private function renderFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        UsermapService::ensureSchema($db);
        $cfg = UsermapService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $curUid = $app->auth()->id();
        if (empty($cfg['show_guests']) && $curUid <= 0) {
            $html = '<div class="mnc-um-shell">'
                . '<div class="mnc-um-hero"><div><div class="mnc-um-kicker">Community &middot; OpenStreetMap</div><h1 class="mnc-um-htitle">Memberkarte (Usermap)</h1></div></div>'
                . '<div style="padding:22px;text-align:center;">Die Memberkarte ist nur für angemeldete Mitglieder sichtbar. Bitte <a href="index.php?route=login"><strong>melde dich an</strong></a>.</div></div>';
            return Response::html($app->view()->render('layout', ['pageTitle' => 'Memberkarte (Usermap)', 'content' => $html]));
        }

        $data = UsermapService::loadMapPayload($app, $cfg);
        $focusUid = max(0, $request->getInt('user', 0));
        $hasMyPin = false;
        if ($curUid > 0) {
            foreach ($data['users'] as $u) {
                if ((int)$u['id'] === $curUid) {
                    $hasMyPin = true;
                    break;
                }
            }
        }

        $mapHeight = (int)$cfg['map_height'];
        $defaultZoom = (int)$cfg['default_zoom'];
        $showCities = !empty($cfg['show_cities']);

        $payload = [
            'clusters'    => $data['clusters'],
            'cities'      => $data['cities'],
            'defaultLat'  => 51.1657,
            'defaultLng'  => 10.4515,
            'defaultZoom' => $defaultZoom,
            'showCities'  => $showCities,
            'focusUserId' => $focusUid,
            'myUserId'    => $curUid,
        ];
        $json = str_replace('</script', '<\/script', (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // Legende in dynamischen ACP-Statusfarben
        $legendHtml = '';
        foreach ($data['roleMeta'] as $rSlug => $rm) {
            $cnt = (int)($data['roleCounts'][$rSlug] ?? 0);
            if ($cnt === 0) {
                continue;
            }
            $legendHtml .= '<label class="mnc-um-leg-item">'
                . '<span class="mnc-um-leg-l">'
                . '<input type="checkbox" data-um-role="' . $e($rSlug) . '" checked>'
                . '<span class="mnc-um-dot" style="background:' . $e($rm['color']) . ';"></span>'
                . '<span>' . $e($rm['label']) . '</span>'
                . '</span>'
                . '<span class="mnc-muted" style="font-size:0.78rem;font-weight:700;">' . $cnt . '</span>'
                . '</label>';
        }
        if ($legendHtml === '') {
            $legendHtml = '<div class="mnc-muted" style="font-size:0.8rem;padding:4px 0;">Noch keine Mitglieder mit PLZ gefunden. Trage deine PLZ im <a href="index.php?route=account&amp;tab=profile">Profil</a> ein!</div>';
        }

        // Initiale statische Mitgliederliste (auch für SEO / Tests ohne JS sichtbar!)
        $staticUsers = '';
        foreach ($data['users'] as $u) {
            $loc = $u['city'] !== '' ? ($u['city'] . ' (' . $u['country'] . ')') : ($u['country'] . ' ' . $u['plz']);
            $staticUsers .= '<button type="button" class="mnc-um-urow" data-um-uid="' . (int)$u['id'] . '">'
                . '<span class="mnc-um-urow-l">' . $u['flagSvg'] . '<strong style="color:' . $e((string)$u['color']) . ';">' . $e((string)$u['nick']) . '</strong></span>'
                . '<span class="mnc-muted" style="font-size:0.74rem;">' . $e($loc) . '</span>'
                . '</button>';
        }

        $meBtn = $hasMyPin
            ? '<button type="button" class="mnc-um-btn is-prim" data-um-action="me" title="Auf deinen eigenen Standort zentrieren">&#9678; Mein Standort</button>'
            : '';

        $profileHint = ($curUid > 0 && !$hasMyPin)
            ? '<span>Tipp: Trage deine Postleitzahl im <a href="index.php?route=account&amp;tab=profile">Persönlichen Bereich</a> ein, um automatisch auf der Karte zu erscheinen.</span>'
            : '<span>Standorte basieren auf der Postleitzahl aus dem Benutzerprofil (D-A-CH).</span>';

        $flashes = '';
        foreach (Session::pullFlashes() as $fl) {
            $cls = ($fl['type'] ?? '') === 'error' || ($fl['type'] ?? '') === 'danger' ? 'mnc-alert mnc-alert-error' : 'mnc-alert mnc-alert-success';
            $flashes .= '<div class="' . $cls . '">' . $e((string)($fl['message'] ?? '')) . '</div>';
        }

        $html = $flashes . '<div class="mnc-um-shell" id="mnc-usermap-root">'
            . '<div class="mnc-um-hero">'
            . '<div><div class="mnc-um-kicker">Community &middot; OpenStreetMap</div><h1 class="mnc-um-htitle">Memberkarte (Usermap)</h1></div>'
            . '<span class="mnc-um-hbadge">Sichtbar: <strong class="mnc-um-vis-cnt">' . (int)$data['totalUsers'] . '</strong> / ' . (int)$data['totalUsers'] . ' Mitglieder</span>'
            . '</div>'
            . '<div class="mnc-um-toolbar">'
            . '<input type="search" class="mnc-um-search" placeholder="Mitglied, Ort oder PLZ suchen..." aria-label="Mitglied oder PLZ suchen">'
            . '<div class="mnc-um-actions">'
            . '<label class="mnc-um-btn"><input type="checkbox" data-um-cities="1"' . ($showCities ? ' checked' : '') . ' style="margin:0;"> Städte (' . count($data['cities']) . ')</label>'
            . $meBtn
            . '<button type="button" class="mnc-um-btn" data-um-action="reset" title="Gesamtansicht wiederherstellen">&#8635; D-A-CH</button>'
            . '<button type="button" class="mnc-um-btn" data-um-action="fullscreen" title="Vollbild umschalten">&#x26F6; Vollbild</button>'
            . '</div></div>'
            . '<div class="mnc-um-main">'
            . '<div class="mnc-um-viewport" style="height:' . $mapHeight . 'px;">'
            . '<div class="mnc-um-tiles"></div>'
            . '<div class="mnc-um-cities"></div>'
            . '<div class="mnc-um-markers"></div>'
            . '<div class="mnc-um-zoom-ctrl" aria-label="Karten-Zoom">'
            . '<button type="button" data-um-zoom="in" title="Vergrößern">+</button>'
            . '<button type="button" data-um-zoom="out" title="Verkleinern">&minus;</button>'
            . '</div>'
            . '<div class="mnc-um-popup" role="dialog" aria-label="Mitglieder an diesem Standort">'
            . '<div class="mnc-um-popup-head"><span class="mnc-um-popup-title"></span><button type="button" class="mnc-um-popup-close" title="Schließen">&times;</button></div>'
            . '<div class="mnc-um-popup-list"></div>'
            . '</div>'
            . '<div class="mnc-um-attrib">Kartendaten: &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap-Mitwirkende</a></div>'
            . '</div>'
            . '<aside class="mnc-um-sidebar">'
            . '<div class="mnc-um-side-box"><div class="mnc-um-side-head">Filter &amp; Legende</div><div class="mnc-um-legend">' . $legendHtml . '</div></div>'
            . '<div class="mnc-um-side-box" style="flex:1;display:flex;flex-direction:column;min-height:0;"><div class="mnc-um-side-head">Mitglieder auf der Karte (<span class="mnc-um-vis-cnt2">' . (int)$data['totalUsers'] . '</span>)</div>'
            . '<div class="mnc-um-userlist">' . $staticUsers . '</div></div>'
            . '</aside>'
            . '</div>'
            . '<div class="mnc-um-foot">' . $profileHint . '<span>Mausrad zum Zoomen &middot; Ziehen zum Verschieben</span></div>'
            . '<script type="application/json" id="mnc-usermap-data">' . $json . '</script>'
            . self::frontendJs()
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Memberkarte (Usermap)',
            'content'   => $html,
        ]));
    }

    /**
     * Abwärtskompatibler Endpunkt zum optionalen manuellen Speichern/Entfernen eines eigenen Pins.
     */
    private function handleSavePin(Request $request, App $app): Response
    {
        $user = $app->auth()->user();
        if ($user === null) {
            return Response::redirect('index.php?route=login');
        }
        $db = $app->db();
        UsermapService::ensureSchema($db);
        $uid = (int)$user['id'];
        if ($request->postString('map_action', 'save') === 'remove') {
            $db->delete(UsermapService::TABLE_PINS, ['user_id' => $uid]);
            Session::flash('success', 'Dein Standort wurde von der Memberkarte entfernt.');
            return Response::redirect('index.php?route=usermap');
        }

        $city = mb_substr(trim($request->postString('city')), 0, 100);
        $country = mb_substr(trim($request->postString('country', 'DE')), 0, 64);
        $latRaw = str_replace(',', '.', trim($request->postString('lat')));
        $lonRaw = str_replace(',', '.', trim($request->postString('lon')));

        if ($city === '' || !is_numeric($latRaw) || !is_numeric($lonRaw)) {
            Session::flash('danger', 'Bitte Ort sowie gültige Koordinaten angeben.');
            return Response::redirect('index.php?route=usermap');
        }
        $lat = (float)$latRaw;
        $lon = (float)$lonRaw;
        if ($lat < -90.0 || $lat > 90.0 || $lon < -180.0 || $lon > 180.0) {
            Session::flash('danger', 'Koordinaten liegen außerhalb des gültigen Bereichs (-90..90 / -180..180).');
            return Response::redirect('index.php?route=usermap');
        }

        $exists = $db->fetchValue('SELECT id FROM ' . $db->table(UsermapService::TABLE_PINS) . ' WHERE user_id = ? LIMIT 1', [$uid]);
        $payload = [
            'city'       => $city,
            'country'    => $country,
            'lat'        => round($lat, 6),
            'lon'        => round($lon, 6),
            'updated_at' => time(),
        ];
        if ($exists !== null) {
            $db->update(UsermapService::TABLE_PINS, $payload, ['id' => (int)$exists]);
        } else {
            $payload['user_id'] = $uid;
            $db->insert(UsermapService::TABLE_PINS, $payload);
        }
        Session::flash('success', 'Dein Standort wurde auf der Memberkarte gespeichert.');
        return Response::redirect('index.php?route=usermap');
    }

    private static function frontendCss(): string
    {
        return '<style>'
            . '.mnc-um-shell{background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;}'
            . '.mnc-um-shell.is-fullscreen{position:fixed;inset:0;z-index:9999;border-radius:0;display:flex;flex-direction:column;}'
            . '.mnc-um-shell.is-fullscreen .mnc-um-main{flex:1;min-height:0;}'
            . '.mnc-um-shell.is-fullscreen .mnc-um-viewport{height:100% !important;}'
            . '.mnc-um-hero{background:var(--mnc-header-bg,linear-gradient(135deg,var(--mnc-primary) 0%,var(--mnc-primary-dark,var(--mnc-primary)) 100%));color:#fff;padding:12px 15px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;border-bottom:2px solid var(--mnc-accent,var(--mnc-primary));}'
            . '.mnc-um-kicker{font-size:0.7rem;text-transform:uppercase;letter-spacing:0.4px;opacity:0.88;}'
            . '.mnc-um-htitle{margin:2px 0 0;font-size:1.18rem;font-weight:800;color:#fff;}'
            . '.mnc-um-hbadge{background:rgba(255,255,255,0.16);border:1px solid rgba(255,255,255,0.34);color:#fff;padding:3px 11px;border-radius:999px;font-size:0.78rem;font-weight:600;}'
            . '.mnc-um-toolbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding:9px 12px;background:var(--mnc-surface-alt);border-bottom:1px solid var(--mnc-border);}'
            . '.mnc-um-search{flex:1;min-width:190px;max-width:300px;padding:6px 10px;border:1px solid var(--mnc-border);border-radius:5px;background:var(--mnc-surface);color:var(--mnc-text);font-size:0.84rem;}'
            . '.mnc-um-actions{display:flex;flex-wrap:wrap;gap:6px;align-items:center;}'
            . '.mnc-um-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:5px;border:1px solid var(--mnc-border);background:var(--mnc-surface);color:var(--mnc-text);font-size:0.8rem;font-weight:600;cursor:pointer;}'
            . '.mnc-um-btn:hover{border-color:var(--mnc-primary);color:var(--mnc-primary);}'
            . '.mnc-um-btn.is-prim{background:var(--mnc-primary);border-color:var(--mnc-primary);color:#fff !important;}'
            . '.mnc-um-main{display:grid;grid-template-columns:1fr 258px;gap:12px;padding:12px;}'
            . '@media(max-width:860px){.mnc-um-main{grid-template-columns:1fr;}}'
            . '.mnc-um-viewport{position:relative;overflow:hidden;border:1px solid var(--mnc-border);border-radius:6px;background:#d9e8dc;cursor:grab;user-select:none;touch-action:none;}'
            . '.mnc-um-viewport.is-dragging{cursor:grabbing;}'
            . '.mnc-um-tiles,.mnc-um-cities,.mnc-um-markers{position:absolute;inset:0;pointer-events:none;}'
            . '.mnc-um-tiles img{position:absolute;width:256px;height:256px;image-rendering:auto;pointer-events:none;user-select:none;}'
            . '.mnc-um-city{position:absolute;transform:translate(-50%,-50%);font-size:10.5px;font-weight:700;color:#1e293b;background:rgba(255,255,255,0.82);padding:1px 5px;border-radius:3px;border:1px solid rgba(15,23,42,0.16);white-space:nowrap;}'
            . '.mnc-um-pin{position:absolute;transform:translate(-50%,-50%);min-width:24px;height:24px;padding:0 6px;border-radius:999px;color:#fff;font-size:11px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.38);cursor:pointer;pointer-events:auto;transition:transform 120ms ease;}'
            . '.mnc-um-pin:hover{transform:translate(-50%,-50%) scale(1.16);z-index:20;}'
            . '.mnc-um-zoom-ctrl{position:absolute;top:10px;left:10px;z-index:25;display:flex;flex-direction:column;border:1px solid rgba(0,0,0,0.22);border-radius:5px;overflow:hidden;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,0.18);}'
            . '.mnc-um-zoom-ctrl button{width:30px;height:30px;border:0;background:#fff;color:#1e293b;font-size:16px;font-weight:800;cursor:pointer;border-bottom:1px solid #e2e8f0;}'
            . '.mnc-um-zoom-ctrl button:last-child{border-bottom:0;}'
            . '.mnc-um-zoom-ctrl button:hover{background:#f1f5f9;}'
            . '.mnc-um-popup{position:absolute;z-index:35;top:14px;right:14px;width:276px;max-height:78%;display:none;flex-direction:column;background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:7px;box-shadow:0 8px 24px rgba(0,0,0,0.26);overflow:hidden;}'
            . '.mnc-um-popup.is-open{display:flex;}'
            . '.mnc-um-popup-head{background:var(--mnc-header-bg,var(--mnc-primary));color:#fff;padding:7px 10px;font-weight:700;font-size:0.82rem;display:flex;justify-content:space-between;align-items:center;}'
            . '.mnc-um-popup-close{background:transparent;border:0;color:#fff;font-size:18px;line-height:1;cursor:pointer;padding:0 4px;}'
            . '.mnc-um-popup-list{overflow-y:auto;max-height:300px;}'
            . '.mnc-um-prow{display:flex;align-items:center;gap:8px;padding:8px 10px;border-top:1px solid var(--mnc-border);font-size:0.8rem;}'
            . '.mnc-um-pav{width:32px;height:32px;border-radius:4px;object-fit:cover;border:1px solid var(--mnc-border);flex-shrink:0;background:var(--mnc-surface-alt);display:flex;align-items:center;justify-content:center;font-weight:800;color:var(--mnc-primary);}'
            . '.mnc-um-attrib{position:absolute;right:6px;bottom:5px;z-index:15;background:rgba(255,255,255,0.88);color:#1e293b;padding:2px 7px;border-radius:3px;font-size:10.5px;}'
            . '.mnc-um-attrib a{color:#1e293b !important;text-decoration:underline;}'
            . '.mnc-um-sidebar{display:flex;flex-direction:column;gap:10px;min-height:0;}'
            . '.mnc-um-side-box{background:var(--mnc-surface-alt);border:1px solid var(--mnc-border);border-radius:6px;overflow:hidden;}'
            . '.mnc-um-side-head{background:var(--mnc-header-bg,var(--mnc-primary));color:#fff;font-weight:700;font-size:0.82rem;padding:6px 10px;border-bottom:2px solid var(--mnc-accent,var(--mnc-primary));}'
            . '.mnc-um-legend{padding:7px 9px;display:flex;flex-direction:column;gap:4px;}'
            . '.mnc-um-leg-item{display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;cursor:pointer;}'
            . '.mnc-um-leg-l{display:inline-flex;align-items:center;gap:6px;}'
            . '.mnc-um-dot{width:10px;height:10px;border-radius:50%;display:inline-block;flex-shrink:0;}'
            . '.mnc-um-userlist{padding:6px;display:flex;flex-direction:column;gap:4px;max-height:310px;overflow-y:auto;}'
            . '.mnc-um-urow{width:100%;display:flex;justify-content:space-between;align-items:center;gap:6px;padding:5px 7px;background:var(--mnc-surface);border:1px solid var(--mnc-border);border-radius:4px;cursor:pointer;text-align:left;font-size:0.79rem;}'
            . '.mnc-um-urow:hover{border-color:var(--mnc-primary);}'
            . '.mnc-um-urow-l{display:inline-flex;align-items:center;gap:5px;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-um-foot{display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;padding:8px 12px;background:var(--mnc-surface-alt);border-top:1px solid var(--mnc-border);font-size:0.78rem;color:var(--mnc-muted);}'
            . '</style>';
    }

    private static function frontendJs(): string
    {
        return <<<'HTML'
<script>
(function(){
  var root = document.getElementById('mnc-usermap-root');
  var dataEl = document.getElementById('mnc-usermap-data');
  if (!root || !dataEl) return;
  var data = {};
  try { data = JSON.parse(dataEl.textContent || '{}'); } catch (e) { return; }

  var vp = root.querySelector('.mnc-um-viewport');
  var tilesEl = root.querySelector('.mnc-um-tiles');
  var citiesEl = root.querySelector('.mnc-um-cities');
  var markersEl = root.querySelector('.mnc-um-markers');
  var popupEl = root.querySelector('.mnc-um-popup');
  var popupTitle = root.querySelector('.mnc-um-popup-title');
  var popupList = root.querySelector('.mnc-um-popup-list');
  var userListEl = root.querySelector('.mnc-um-userlist');
  var searchEl = root.querySelector('.mnc-um-search');
  var citiesCb = root.querySelector('[data-um-cities]');
  var visCnt1 = root.querySelector('.mnc-um-vis-cnt');
  var visCnt2 = root.querySelector('.mnc-um-vis-cnt2');

  var state = {
    lat: data.defaultLat || 51.1657,
    lng: data.defaultLng || 10.4515,
    zoom: data.defaultZoom || 6,
    showCities: !!data.showCities,
    query: '',
    roles: {}
  };
  root.querySelectorAll('[data-um-role]').forEach(function(cb){ state.roles[cb.getAttribute('data-um-role')] = cb.checked; });

  function esc(s){ return String(s||'').replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];}); }
  function latLngToWorld(lat, lng, z){
    var n = Math.pow(2, z) * 256;
    var x = (lng + 180) / 360 * n;
    var rad = Math.max(-85, Math.min(85, lat)) * Math.PI / 180;
    var y = (1 - Math.log(Math.tan(rad) + 1 / Math.cos(rad)) / Math.PI) / 2 * n;
    return { x: x, y: y };
  }
  function worldToLatLng(x, y, z){
    var n = Math.pow(2, z) * 256;
    var lng = x / n * 360 - 180;
    var latRad = Math.atan(Math.sinh(Math.PI * (1 - 2 * y / n)));
    return { lat: latRad * 180 / Math.PI, lng: lng };
  }

  function filteredClusters(){
    var q = state.query.trim().toLowerCase();
    var res = [];
    (data.clusters || []).forEach(function(cl){
      var uList = (cl.users || []).filter(function(u){
        if (state.roles[u.role] === false) return false;
        if (!q) return true;
        return (u.nick||'').toLowerCase().indexOf(q) !== -1
          || (u.plz||'').toLowerCase().indexOf(q) !== -1
          || (u.city||'').toLowerCase().indexOf(q) !== -1;
      });
      if (uList.length > 0) {
        res.push({ key: cl.key, plz: cl.plz, city: cl.city, country: cl.country, lat: cl.lat, lng: cl.lng, users: uList });
      }
    });
    return res;
  }

  function openPopup(cl){
    var loc = cl.city ? (cl.city + ' (' + cl.country + ')') : (cl.country + ' ' + cl.plz);
    popupTitle.textContent = loc + ' \u00b7 ' + cl.users.length + (cl.users.length === 1 ? ' Mitglied' : ' Mitglieder');
    var h = '';
    cl.users.forEach(function(u){
      var av = u.avatar
        ? '<img class="mnc-um-pav" src="' + esc(u.avatar) + '" alt="">'
        : '<div class="mnc-um-pav">' + esc((u.nick||'U').charAt(0).toUpperCase()) + '</div>';
      h += '<div class="mnc-um-prow">' + av + '<div style="flex:1;min-width:0;">'
        + '<div>' + (u.flagSvg || '') + ' <a href="index.php?route=profile&amp;id=' + u.id + '" style="color:' + esc(u.color) + ';font-weight:700;">' + esc(u.nick) + '</a>'
        + ' <span class="mnc-muted" style="font-size:0.74rem;">(' + esc(u.rlabel) + ')</span></div>'
        + '<div style="font-size:0.74rem;margin-top:2px;"><a href="index.php?route=profile&amp;id=' + u.id + '">Profil</a> &middot; <a href="index.php?route=pm&amp;to=' + encodeURIComponent(u.nick) + '">PN senden</a></div>'
        + '</div></div>';
    });
    popupList.innerHTML = h;
    popupEl.classList.add('is-open');
  }

  function render(){
    var w = vp.clientWidth || 640;
    var h = vp.clientHeight || 540;
    var center = latLngToWorld(state.lat, state.lng, state.zoom);
    var topLeftX = center.x - w / 2;
    var topLeftY = center.y - h / 2;

    // 1. OpenStreetMap-Kacheln
    var maxT = Math.pow(2, state.zoom);
    var tx0 = Math.floor(topLeftX / 256) - 1;
    var tx1 = Math.floor((topLeftX + w) / 256) + 1;
    var ty0 = Math.max(0, Math.floor(topLeftY / 256) - 1);
    var ty1 = Math.min(maxT - 1, Math.floor((topLeftY + h) / 256) + 1);
    var tHtml = '';
    for (var tx = tx0; tx <= tx1; tx++) {
      var wrapX = ((tx % maxT) + maxT) % maxT;
      for (var ty = ty0; ty <= ty1; ty++) {
        var px = Math.round(tx * 256 - topLeftX);
        var py = Math.round(ty * 256 - topLeftY);
        tHtml += '<img src="https://tile.openstreetmap.org/' + state.zoom + '/' + wrapX + '/' + ty + '.png" alt="" style="left:' + px + 'px;top:' + py + 'px;">';
      }
    }
    tilesEl.innerHTML = tHtml;

    // 2. Referenz-Städte
    if (state.showCities) {
      var cHtml = '';
      (data.cities || []).forEach(function(ct){
        var pt = latLngToWorld(ct.lat, ct.lng, state.zoom);
        var sx = pt.x - topLeftX, sy = pt.y - topLeftY;
        if (sx < -40 || sx > w + 40 || sy < -20 || sy > h + 20) return;
        cHtml += '<span class="mnc-um-city" style="left:' + Math.round(sx) + 'px;top:' + Math.round(sy) + 'px;">' + esc(ct.name) + '</span>';
      });
      citiesEl.innerHTML = cHtml;
    } else {
      citiesEl.innerHTML = '';
    }

    // 3. Gefilterte Cluster-Pins & Sidebar-Liste
    var cls = filteredClusters();
    var mFrag = document.createDocumentFragment();
    var uHtml = '';
    var totalVis = 0;

    cls.forEach(function(cl){
      totalVis += cl.users.length;
      var pt = latLngToWorld(cl.lat, cl.lng, state.zoom);
      var sx = pt.x - topLeftX, sy = pt.y - topLeftY;
      if (sx >= -24 && sx <= w + 24 && sy >= -24 && sy <= h + 24) {
        var pin = document.createElement('button');
        pin.type = 'button';
        pin.className = 'mnc-um-pin';
        pin.style.left = Math.round(sx) + 'px';
        pin.style.top = Math.round(sy) + 'px';
        pin.style.background = cl.users[0].color || '#1f6e38';
        pin.textContent = String(cl.users.length);
        pin.title = (cl.city || (cl.country + ' ' + cl.plz)) + ' (' + cl.users.length + ')';
        pin.addEventListener('click', function(ev){ ev.stopPropagation(); openPopup(cl); });
        mFrag.appendChild(pin);
      }
      cl.users.forEach(function(u){
        var loc = u.city ? (u.city + ' (' + u.country + ')') : (u.country + ' ' + u.plz);
        uHtml += '<button type="button" class="mnc-um-urow" data-um-uid="' + u.id + '">'
          + '<span class="mnc-um-urow-l">' + (u.flagSvg || '') + '<strong style="color:' + esc(u.color) + ';">' + esc(u.nick) + '</strong></span>'
          + '<span class="mnc-muted" style="font-size:0.74rem;">' + esc(loc) + '</span></button>';
      });
    });

    markersEl.innerHTML = '';
    markersEl.appendChild(mFrag);
    userListEl.innerHTML = uHtml || '<div class="mnc-muted" style="padding:8px;text-align:center;font-size:0.8rem;">Keine Treffer für den aktuellen Filter.</div>';
    if (visCnt1) visCnt1.textContent = String(totalVis);
    if (visCnt2) visCnt2.textContent = String(totalVis);
  }

  function focusUser(uid){
    var cls = filteredClusters();
    for (var i = 0; i < cls.length; i++) {
      for (var j = 0; j < cls[i].users.length; j++) {
        if (cls[i].users[j].id === uid) {
          state.lat = cls[i].lat;
          state.lng = cls[i].lng;
          state.zoom = Math.max(state.zoom, 9);
          render();
          openPopup(cls[i]);
          return;
        }
      }
    }
  }

  // Panning (Maus & Touch)
  var drag = null;
  vp.addEventListener('pointerdown', function(ev){
    if (ev.target.closest('.mnc-um-pin,.mnc-um-popup,.mnc-um-zoom-ctrl,.mnc-um-attrib')) return;
    vp.setPointerCapture(ev.pointerId);
    vp.classList.add('is-dragging');
    var c = latLngToWorld(state.lat, state.lng, state.zoom);
    drag = { id: ev.pointerId, sx: ev.clientX, sy: ev.clientY, cx: c.x, cy: c.y };
  });
  vp.addEventListener('pointermove', function(ev){
    if (!drag || ev.pointerId !== drag.id) return;
    var ll = worldToLatLng(drag.cx - (ev.clientX - drag.sx), drag.cy - (ev.clientY - drag.sy), state.zoom);
    state.lat = ll.lat; state.lng = ll.lng;
    render();
  });
  function endDrag(ev){
    if (!drag || ev.pointerId !== drag.id) return;
    drag = null; vp.classList.remove('is-dragging');
  }
  vp.addEventListener('pointerup', endDrag);
  vp.addEventListener('pointercancel', endDrag);

  // Mausrad-Zoom
  vp.addEventListener('wheel', function(ev){
    ev.preventDefault();
    var nz = state.zoom + (ev.deltaY < 0 ? 1 : -1);
    nz = Math.max(4, Math.min(14, nz));
    if (nz !== state.zoom) { state.zoom = nz; render(); }
  }, { passive: false });

  // Buttons & Filter
  root.querySelectorAll('[data-um-zoom]').forEach(function(b){
    b.addEventListener('click', function(){
      var dir = b.getAttribute('data-um-zoom') === 'in' ? 1 : -1;
      state.zoom = Math.max(4, Math.min(14, state.zoom + dir));
      render();
    });
  });
  root.querySelector('.mnc-um-popup-close').addEventListener('click', function(){ popupEl.classList.remove('is-open'); });
  if (citiesCb) citiesCb.addEventListener('change', function(){ state.showCities = citiesCb.checked; render(); });
  if (searchEl) searchEl.addEventListener('input', function(){ state.query = searchEl.value; render(); });
  root.querySelectorAll('[data-um-role]').forEach(function(cb){
    cb.addEventListener('change', function(){ state.roles[cb.getAttribute('data-um-role')] = cb.checked; render(); });
  });
  userListEl.addEventListener('click', function(ev){
    var row = ev.target.closest('[data-um-uid]');
    if (row) focusUser(parseInt(row.getAttribute('data-um-uid'), 10));
  });
  var meBtn = root.querySelector('[data-um-action="me"]');
  if (meBtn) meBtn.addEventListener('click', function(){ focusUser(data.myUserId); });
  var resetBtn = root.querySelector('[data-um-action="reset"]');
  if (resetBtn) resetBtn.addEventListener('click', function(){
    state.lat = data.defaultLat || 51.1657; state.lng = data.defaultLng || 10.4515; state.zoom = data.defaultZoom || 6;
    popupEl.classList.remove('is-open'); render();
  });
  var fsBtn = root.querySelector('[data-um-action="fullscreen"]');
  if (fsBtn) fsBtn.addEventListener('click', function(){ root.classList.toggle('is-fullscreen'); render(); });
  window.addEventListener('resize', render);

  render();
  if (data.focusUserId > 0) focusUser(data.focusUserId);
})();
</script>
HTML;
    }
}
