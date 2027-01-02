<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GameserverControl;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;

/**
 * 1-Klick-Plugin v2.3.0: 1:1 Gameserver-Viewer (GSV) + CoD Server-Control 2.3 (0 Core-Patches).
 */
final class Plugin implements PluginInterface
{
    private const int QUERY_CACHE_TTL = 20;

    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.gameservers.manage', 'Gameserver-Liste, GSV-Einstellungen & Agent-Anbindung verwalten');
        $manager->registerPermission('plugin.gameservers.control', 'CoD Server-Control ausführen (Start/Stop/Restart/RCON/Mods)');

        $manager->registerAdminMenuGroup('gameservers', 'Gameserver (GSV)', 'globe', 70);
        $manager->registerAdminMenu('gameservers', 'gameservers', 'Server Übersicht', 'globe', 'plugin.gameservers.manage', 10);
        $manager->registerAdminMenu('gameservers', 'gameservers&tab=new', 'Neuen Server anlegen', 'plus', 'plugin.gameservers.manage', 20);
        $manager->registerAdminMenu('gameservers', 'gameservers&tab=config', 'Konfiguration', 'settings', 'plugin.gameservers.manage', 30);
        $manager->registerAdminMenu('gameservers', 'gameservers&tab=help', 'Hilfe', 'help-circle', 'plugin.gameservers.manage', 40);
        $manager->registerAdminMenu('gameservers', 'cod-control', 'CoD Server-Control', 'database', 'plugin.gameservers.control', 50);

        $manager->frontendRouter()->add('servers', fn(Request $r, App $app): Response => $this->renderFrontend($r, $app), ['GET']);
        $manager->frontendRouter()->add('server-control', fn(Request $r, App $app): Response => ControlWorkspaceRenderer::handle($r, $app, false), ['GET', 'POST']);

        $manager->adminRouter()->add('gameservers', fn(Request $r, AdminApp $admin): Response => GameserverAdminRenderer::handle(
            $r,
            $admin,
            fn(array $srv, bool $force): array => $this->resolveStatus($admin->app()->db(), $admin->app()->config(), $srv, $force)
        ), ['GET', 'POST'], 'plugin.gameservers.manage');

        $manager->adminRouter()->add('cod-control', function (Request $r, AdminApp $admin): Response {
            $resp = ControlWorkspaceRenderer::handle($r, $admin->app(), true);
            if ($resp->status() === 302 || str_contains(strtolower($resp->headers()['Content-Type'] ?? ''), 'application/json')) {
                return $resp;
            }
            return Response::html($admin->view()->render('layout', [
                'pageTitle' => 'CoD Server-Control',
                'content' => $resp->body(),
            ]), $resp->status());
        }, ['GET', 'POST'], 'plugin.gameservers.control');

        $manager->registerWidget('gameserver_viewer_box', 'Server', function (array $cfg, string $zone, ?App $app = null): string {
            return $this->renderNavboxWidget($app);
        }, 'left');
    }

    public function install(Database $db, Config $config): void
    {
        GameserverService::ensureSchema($db);
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_gsv_control'));
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_gameserver_logs'));
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_gameservers'));
    }

    private function renderNavboxWidget(?App $app): string
    {
        if ($app === null) {
            return '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=servers">Serverliste</a>';
        }
        $db = $app->db();
        GameserverService::ensureSchema($db);
        $e = static fn(mixed $v): string => Security::escape($v);
        $gsvCfg = GameserverService::getGsvConfig($app->config());
        $nbWidth = $gsvCfg['navbox_width'];
        $nbHeight = max(60, (int)round($nbWidth * 0.66));

        $servers = $db->fetchAll(
            'SELECT * FROM ' . $db->table('plug_gameservers') . ' WHERE is_public = 1 AND in_navbox = 1 ORDER BY sorting ASC, id ASC LIMIT 6'
        );
        if ($servers === []) {
            return '<p class="mnc-muted" style="margin:0 0 8px;text-align:center;">Keine Server aktiv.</p>'
                . '<div style="text-align:center;"><a class="mnc-btn mnc-btn-sm" href="index.php?route=servers">Serverliste</a></div>';
        }

        $html = GameserverService::sharedCss() . '<div class="mnc-gsv-nb">';
        $budgetDeadline = microtime(true) + 1.2;
        foreach ($servers as $srv) {
            $id = (int)$srv['id'];
            $st = $this->resolveStatus($db, $app->config(), $srv, false, true, max(0.0, $budgetDeadline - microtime(true)));
            $on = !empty($st['online']);
            $title = $on && (string)$st['hostname'] !== '' ? (string)$st['hostname'] : (string)$srv['name'];
            $mapRaw = $on ? (string)($st['map'] ?? '') : '';
            $mapLabel = $mapRaw !== '' ? ServerQuery::normalizeMapLabel($mapRaw) : 'Offline';
            $mapGame = (string)(($st['gamename'] ?? '') !== '' ? $st['gamename'] : $srv['game']);
            $joinUrl = trim((string)($srv['join_url'] ?? ''));
            if ($joinUrl === '') {
                $joinUrl = GameserverService::defaultJoinUrl($mapGame, (string)$srv['host'], (int)$srv['port']);
            }
            $mapPreview = GameserverService::renderMapPreview($mapGame, $mapRaw, $nbWidth, $nbHeight);

            $html .= '<div class="mnc-gsv-nb-srv">'
                . '<div class="mnc-gsv-nb-t">' . $e($title) . '</div>'
                . '<div style="display:flex;justify-content:center;">' . $mapPreview . '</div>'
                . '<div class="mnc-gsv-nb-act">'
                . ($joinUrl !== '' && GameserverService::isSafeJoinUrl($joinUrl) ? '<a href="' . $e($joinUrl) . '" title="Server beitreten" style="display:inline-flex;align-items:center;">' . GameserverService::svgIcon('monitor', 16) . '</a>' : '')
                . '<a href="index.php?route=servers&amp;id=' . $id . '" style="display:inline-flex;align-items:center;gap:5px;">' . GameserverService::svgIcon('info', 16) . ' Details anzeigen</a>'
                . '</div>'
                . '<table class="mnc-gsv-nb-meta">'
                . '<tr><td>IP:</td><td>' . $e($srv['host']) . '</td></tr>'
                . '<tr><td>Port:</td><td>' . (int)$srv['port'] . '</td></tr>'
                . '<tr><td>Karte:</td><td>' . $e($mapLabel) . '</td></tr>'
                . '<tr><td>Spieler:</td><td>' . ($on ? ((int)$st['players'] . ' / ' . (int)$st['max_players']) : 'Offline') . '</td></tr>'
                . '</table></div>';
        }

        $ctrlCfg = GameserverService::getControlConfig($app->config());
        $perms = GameserverService::resolveControlPerms($app);
        $canCtrl = $ctrlCfg['enabled'] && $ctrlCfg['frontend_enabled'] && ($perms['mod'] || $perms['admin'] || $perms['power']);

        $html .= '<div class="mnc-gsv-nb-foot">'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=servers">Serverliste</a>'
            . ($canCtrl ? '<a href="index.php?route=server-control" style="font-size:11px;font-weight:700;">Server steuern &rarr;</a>' : '')
            . '</div></div>';
        return $html;
    }

    private function renderFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        GameserverService::ensureSchema($db);
        $detailId = $request->getInt('id', 0);

        if ($detailId > 0) {
            return $this->renderServerDetail($request, $app, $detailId);
        }
        if ($request->getString('view') === 'cards') {
            return $this->renderServerCards($request, $app);
        }
        return $this->renderServerOverview($request, $app);
    }

    /**
     * 1:1 „Unsere Server“ 2-Spalten-Kartenansicht mit großen Map-Vorschaubildern (wie auf mynextgaming.de).
     */
    private function renderServerCards(Request $request, App $app): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $gsvCfg = GameserverService::getGsvConfig($app->config());
        $forceRefresh = $request->getInt('refresh', 0) === 1;

        $servers = $db->fetchAll('SELECT * FROM ' . $db->table('plug_gameservers') . ' WHERE is_public = 1 ORDER BY sorting ASC, id ASC');
        $ctrlServers = $db->fetchAll('SELECT id, host, port FROM ' . $db->table('plug_gsv_control') . ' WHERE is_active = 1');
        $ctrlByAddr = [];
        foreach ($ctrlServers as $cs) {
            $ctrlByAddr[(string)$cs['host'] . ':' . (int)$cs['port']] = (int)$cs['id'];
        }

        $onlineCnt = 0;
        $playersSum = 0;
        $maxPlayersSum = 0;
        $rowsData = [];
        foreach ($servers as $srv) {
            $st = $this->resolveStatus($db, $app->config(), $srv, $forceRefresh);
            if (!empty($st['online'])) {
                $onlineCnt++;
                $playersSum += (int)$st['players'];
                $maxPlayersSum += (int)$st['max_players'];
            }
            $rowsData[] = ['srv' => $srv, 'st' => $st];
        }

        $ctrlCfg = GameserverService::getControlConfig($app->config());
        $perms = GameserverService::resolveControlPerms($app);
        $canCtrl = $ctrlCfg['enabled'] && $ctrlCfg['frontend_enabled'] && ($perms['mod'] || $perms['admin'] || $perms['power']);
        $siteName = strtoupper($app->config()->getString('site_name', 'MYNEXTCMS'));

        $html = GameserverService::sharedCss() . '<section class="mnc-card"><div class="mnc-gsv-shell">'
            . '<div class="mnc-gsv-hero">'
            . '<div><div class="mnc-gsv-kicker">' . $e($siteName) . ' &bull; LIVE GAMESERVER</div><h1>Unsere Server</h1></div>'
            . '<div class="mnc-gsv-hero-act">'
            . '<span class="mnc-gsv-pill is-white"><span class="mnc-gsv-dot"></span> ' . $onlineCnt . ' Online &middot; ' . $playersSum . ' / ' . $maxPlayersSum . ' Spieler</span>'
            . '<a class="mnc-gsv-hbtn" href="index.php?route=servers">Serverliste</a>'
            . ($canCtrl ? '<a class="mnc-gsv-hbtn" href="index.php?route=server-control">Server steuern &rarr;</a>' : '')
            . '</div></div>';

        if ($rowsData === []) {
            $html .= '<p class="mnc-muted" style="margin:6px 0;">Derzeit sind keine öffentlichen Gameserver eingetragen.</p>';
        } else {
            $html .= '<div class="mnc-gsv-cgrid">';
            foreach ($rowsData as $item) {
                $srv = $item['srv'];
                $st = $item['st'];
                $id = (int)$srv['id'];
                $on = !empty($st['online']);
                $rawTitle = $on && (string)$st['hostname'] !== '' ? (string)$st['hostname'] : (string)$srv['name'];
                $dispTitle = GameserverService::truncate($rawTitle, max(34, $gsvCfg['cut_title']));
                $addr = $srv['host'] . ':' . (int)$srv['port'];
                $mapRaw = $on ? (string)($st['map'] ?? '') : '';
                $mapLabel = $mapRaw !== '' ? ServerQuery::normalizeMapLabel($mapRaw) : 'Offline';
                $pl = (int)($st['players'] ?? 0);
                $maxP = (int)($st['max_players'] ?? 0);
                $pct = ($on && $maxP > 0) ? min(100, (int)round(($pl / $maxP) * 100)) : 0;
                $mapGame = (string)(($st['gamename'] ?? '') !== '' ? $st['gamename'] : $srv['game']);
                $joinUrl = trim((string)($srv['join_url'] ?? ''));
                if ($joinUrl === '') {
                    $joinUrl = GameserverService::defaultJoinUrl($mapGame, (string)$srv['host'], (int)$srv['port']);
                }
                $ctrlId = $ctrlByAddr[$addr] ?? 0;

                $html .= '<article class="mnc-gsv-ccard">'
                    . '<div class="mnc-gsv-ccard-h"><strong style="font-size:12.5px;" title="' . $e($rawTitle) . '">' . $e($dispTitle) . '</strong>'
                    . '<span class="mnc-gsv-pill ' . ($on ? 'is-ok' : 'is-err') . '"><span class="mnc-gsv-dot"></span> ' . ($on ? 'Online' : 'Offline') . '</span></div>'
                    . '<div class="mnc-gsv-ccard-stage">' . GameserverService::renderMapPreview((string)(($st['gamename'] ?? '') !== '' ? $st['gamename'] : $srv['game']), $mapRaw, 290, 180) . '</div>'
                    . '<div class="mnc-gsv-ccard-meta">'
                    . '<div class="mnc-gsv-ccard-row"><span class="mnc-muted">Spiel</span><strong>' . $e($srv['game']) . '</strong></div>'
                    . '<div class="mnc-gsv-ccard-row"><span class="mnc-muted">Adresse</span><span class="mnc-gsv-mono">' . $e($addr) . '</span></div>'
                    . '<div class="mnc-gsv-ccard-row"><span class="mnc-muted">Aktuelle Karte</span><strong>' . $e($mapLabel) . '</strong></div>'
                    . '<div class="mnc-gsv-ccard-row" style="border-bottom:0;"><span class="mnc-muted">Spieler</span><strong>' . ($on ? ($pl . ' / ' . $maxP) : 'Offline') . '</strong></div>'
                    . '<div class="mnc-gsv-pbar-tr"><div class="mnc-gsv-pbar-fi" style="width:' . $pct . '%;"></div></div>'
                    . '</div>'
                    . '<div class="mnc-gsv-ccard-foot">'
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=servers&amp;id=' . $id . '">Details anzeigen</a>'
                    . ($on && $joinUrl !== '' && GameserverService::isSafeJoinUrl($joinUrl) ? '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="' . $e($joinUrl) . '">Beitreten</a>' : '')
                    . ($canCtrl ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=server-control' . ($ctrlId > 0 ? '&amp;srv=' . $ctrlId : '') . '">Steuern</a>' : '')
                    . '</div></article>';
            }
            $html .= '</div>';
        }

        $html .= '</div></section>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Unsere Server',
            'content' => $html,
        ]));
    }

    private function renderServerOverview(Request $request, App $app): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $gsvCfg = GameserverService::getGsvConfig($app->config());
        $forceRefresh = $request->getInt('refresh', 0) === 1;

        $servers = $db->fetchAll('SELECT * FROM ' . $db->table('plug_gameservers') . ' WHERE is_public = 1 ORDER BY sorting ASC, id ASC');

        $total = count($servers);
        $onlineCnt = 0;
        $offlineCnt = 0;
        $playersSum = 0;
        $maxPlayersSum = 0;
        $rowsData = [];

        foreach ($servers as $srv) {
            $st = $this->resolveStatus($db, $app->config(), $srv, $forceRefresh);
            $on = !empty($st['online']);
            if ($on) {
                $onlineCnt++;
                $playersSum += (int)$st['players'];
                $maxPlayersSum += (int)$st['max_players'];
            } else {
                $offlineCnt++;
            }
            $rowsData[] = ['srv' => $srv, 'st' => $st];
        }

        $ctrlCfg = GameserverService::getControlConfig($app->config());
        $perms = GameserverService::resolveControlPerms($app);
        $canCtrl = $ctrlCfg['enabled'] && $ctrlCfg['frontend_enabled'] && ($perms['mod'] || $perms['admin'] || $perms['power']);
        $siteName = strtoupper($app->config()->getString('site_name', 'MYNEXTCMS'));

        $html = GameserverService::sharedCss() . '<section class="mnc-card"><div class="mnc-gsv-shell">'
            . '<div class="mnc-gsv-hero">'
            . '<div><div class="mnc-gsv-kicker">' . $e($siteName) . ' &bull; LIVE SERVER</div><h1>Clan Gameserver Übersicht</h1></div>'
            . '<div class="mnc-gsv-hero-act">'
            . '<span class="mnc-gsv-pill is-white"><span class="mnc-gsv-dot"></span> ' . $onlineCnt . ' von ' . $total . ' Servern Online</span>'
            . '<a class="mnc-gsv-hbtn" href="index.php?route=servers&amp;view=cards">Unsere Server</a>'
            . ($canCtrl ? '<a class="mnc-gsv-hbtn" href="index.php?route=server-control">Server steuern &rarr;</a>' : '')
            . '</div></div>';

        // 4 KPI-Karten (1:1 zu mynextgaming.de)
        $html .= '<div class="mnc-gsv-kpis">'
            . '<div class="mnc-gsv-kpi"><div class="mnc-gsv-kpi-v">' . $total . '</div><div class="mnc-gsv-kpi-l">Aktive Server</div></div>'
            . '<div class="mnc-gsv-kpi is-ok"><div class="mnc-gsv-kpi-v">' . $onlineCnt . '</div><div class="mnc-gsv-kpi-l">Online</div></div>'
            . '<div class="mnc-gsv-kpi is-err"><div class="mnc-gsv-kpi-v">' . $offlineCnt . '</div><div class="mnc-gsv-kpi-l">Offline</div></div>'
            . '<div class="mnc-gsv-kpi is-ok"><div class="mnc-gsv-kpi-v">' . $playersSum . ' / ' . $maxPlayersSum . '</div><div class="mnc-gsv-kpi-l">Spieler aktiv</div></div>'
            . '</div>';

        if ($rowsData === []) {
            $html .= '<p class="mnc-muted" style="margin:6px 0;">Derzeit sind keine öffentlichen Gameserver eingetragen.</p>';
        } else {
            foreach ($rowsData as $item) {
                $srv = $item['srv'];
                $st = $item['st'];
                $id = (int)$srv['id'];
                $on = !empty($st['online']);
                $rawTitle = $on && (string)$st['hostname'] !== '' ? (string)$st['hostname'] : (string)$srv['name'];
                $dispTitle = GameserverService::truncate($rawTitle, max(34, $gsvCfg['cut_title']));
                $addr = $srv['host'] . ':' . (int)$srv['port'];
                $mapRaw = (string)($st['map'] ?? '');
                $mapLabel = $mapRaw !== '' ? ServerQuery::normalizeMapLabel($mapRaw) : 'Offline';
                $pl = (int)($st['players'] ?? 0);
                $maxP = (int)($st['max_players'] ?? 0);
                $pct = ($on && $maxP > 0) ? min(100, (int)round(($pl / $maxP) * 100)) : 0;

                $mapGame = (string)(($st['gamename'] ?? '') !== '' ? $st['gamename'] : $srv['game']);
                $joinUrl = trim((string)($srv['join_url'] ?? ''));
                if ($joinUrl === '') {
                    $joinUrl = GameserverService::defaultJoinUrl($mapGame, (string)$srv['host'], (int)$srv['port']);
                }

                $html .= '<article class="mnc-gsv-card' . ($on ? '' : ' is-off') . '">'
                    . '<div class="mnc-gsv-card-l">'
                    . '<div class="mnc-gsv-gbadge">' . GameserverService::gameBadgeSvg((string)$srv['game']) . '</div>'
                    . '<div style="min-width:0;">'
                    . '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
                    . '<strong style="font-size:0.96rem;" title="' . $e($rawTitle) . '">' . $e($dispTitle) . '</strong>'
                    . '<span class="mnc-gsv-pill ' . ($on ? 'is-ok' : 'is-err') . '"><span class="mnc-gsv-dot"></span> ' . ($on ? 'Online' : 'Offline') . '</span>'
                    . '</div>'
                    . '<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:6px;">'
                    . '<span class="mnc-gsv-mono">' . $e($addr) . '</span>'
                    . '<span class="mnc-gsv-pill is-ok" title="' . $e($mapRaw) . '">Map: ' . $e($mapLabel) . '</span>'
                    . '<span class="mnc-gsv-pill is-std">' . $e($srv['game']) . '</span>'
                    . ($on && $mapRaw !== '' ? '<span style="display:none;">' . $e($mapRaw) . '</span>' : '')
                    . ($srv['name'] !== $dispTitle ? '<span style="display:none;">' . $e($srv['name']) . '</span>' : '')
                    . '</div></div></div>'
                    . '<div class="mnc-gsv-card-r">'
                    . '<div class="mnc-gsv-pbar"><div class="mnc-gsv-pbar-top"><span>Spieler</span><span>' . ($on ? ($pl . ' / ' . $maxP) : '0 / 0') . '</span></div>'
                    . '<div class="mnc-gsv-pbar-tr"><div class="mnc-gsv-pbar-fi" style="width:' . $pct . '%;"></div></div></div>'
                    . ($on && $joinUrl !== '' && GameserverService::isSafeJoinUrl($joinUrl) ? '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="' . $e($joinUrl) . '">Beitreten</a>' : '')
                    . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=servers&amp;id=' . $id . '">Details &rarr;</a>'
                    . '</div></article>';
            }
        }

        $html .= '</div></section>';

        $pageTitle = trim($gsvCfg['title_prefix'] . ' ' . $gsvCfg['title'] . ' ' . $gsvCfg['title_suffix']);
        return Response::html($app->view()->render('layout', [
            'pageTitle' => $pageTitle !== '' ? $pageTitle : 'Gameserver-Viewer',
            'content' => $html,
        ]));
    }

    private function renderServerDetail(Request $request, App $app, int $detailId): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $srv = $db->fetchOne('SELECT * FROM ' . $db->table('plug_gameservers') . ' WHERE id = ? AND is_public = 1 LIMIT 1', [$detailId]);
        if ($srv === null) {
            return Response::html($app->view()->render('layout', [
                'pageTitle' => 'Server nicht gefunden',
                'content' => '<section class="mnc-card"><h1>Gameserver nicht gefunden</h1><p class="mnc-muted">Dieser Server existiert nicht oder ist deaktiviert.</p><a class="mnc-btn mnc-btn-sm" href="index.php?route=servers">&larr; Alle Server</a></section>',
            ]), 404);
        }

        $st = $this->resolveStatus($db, $app->config(), $srv, $request->getInt('refresh', 0) === 1);
        $on = !empty($st['online']);
        $hostname = $on && (string)$st['hostname'] !== '' ? (string)$st['hostname'] : (string)$srv['name'];
        $mapRaw = $on ? (string)($st['map'] ?? '') : '';
        $mapLabel = $mapRaw !== '' ? ServerQuery::normalizeMapLabel($mapRaw) : 'Offline';
        $addr = $srv['host'] . ':' . (int)$srv['port'];
        $siteName = strtoupper($app->config()->getString('site_name', 'MYNEXTCMS'));

        $plist = is_array($st['player_list'] ?? null) ? $st['player_list'] : [];
        $sort = $request->getString('sort', 'score');
        $dir = strtolower($request->getString('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        usort($plist, static function (array $a, array $b) use ($sort, $dir): int {
            $cmp = match ($sort) {
                'name' => strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? '')),
                'ping' => ((int)($a['ping'] ?? 0)) <=> ((int)($b['ping'] ?? 0)),
                default => ((int)($a['score'] ?? 0)) <=> ((int)($b['score'] ?? 0)),
            };
            return $dir === 'asc' ? $cmp : -$cmp;
        });

        $nextDir = static fn(string $col): string => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
        $pwdHtml = !empty($st['password']) ? '<strong style="color:#b91c1c;">Ja</strong>' : '<strong style="color:#15803d;">Nein</strong>';
        $streamHtml = trim((string)($srv['streaming_html'] ?? ''));
        $mapGame = (string)(($st['gamename'] ?? '') !== '' ? $st['gamename'] : $srv['game']);
        $joinUrl = trim((string)($srv['join_url'] ?? ''));
        if ($joinUrl === '') {
            $joinUrl = GameserverService::defaultJoinUrl($mapGame, (string)$srv['host'], (int)$srv['port']);
        }
        $gtRaw = trim((string)($st['gametype'] ?? (is_array($st['cvars'] ?? null) ? ($st['cvars']['g_gametype'] ?? '') : '')));
        $gameModeLabel = GameserverService::formatGameType($gtRaw);
        $connectCmd = '/connect ' . $addr;
        $connectJs = htmlspecialchars((string)json_encode($connectCmd), ENT_QUOTES, 'UTF-8');

        $detActions = '<div style="display:flex;justify-content:center;align-items:center;gap:8px;flex-wrap:wrap;margin-top:8px;">'
            . ($on && $joinUrl !== '' && GameserverService::isSafeJoinUrl($joinUrl)
                ? '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="' . $e($joinUrl) . '" style="display:inline-flex;align-items:center;gap:5px;">' . GameserverService::svgIcon('monitor', 15) . ' Per Steam beitreten</a>'
                : '')
            . '<button type="button" class="mnc-btn mnc-btn-sm" data-mnc-copy-connect="' . $e($connectCmd) . '" onclick="(function(b,t){function ok(){var o=b.getAttribute(\'data-orig\')||b.textContent;b.setAttribute(\'data-orig\',o);b.textContent=\'✓ Kopiert!\';setTimeout(function(){b.textContent=o;},1800);}if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t).then(ok).catch(function(){var a=document.createElement(\'textarea\');a.value=t;document.body.appendChild(a);a.select();try{document.execCommand(\'copy\');}catch(e){}document.body.removeChild(a);ok();});}else{var a=document.createElement(\'textarea\');a.value=t;document.body.appendChild(a);a.select();try{document.execCommand(\'copy\');}catch(e){}document.body.removeChild(a);ok();}})(this,' . $connectJs . ');" title="Konsolenbefehl für CD-/Retail-Version in Zwischenablage kopieren">'
            . '<code>' . $e($connectCmd) . '</code> kopieren</button>'
            . '</div>';

        $html = GameserverService::sharedCss() . '<section class="mnc-card"><div class="mnc-gsv-shell">'
            . '<div class="mnc-gsv-hero">'
            . '<div><div class="mnc-gsv-kicker">' . $e($siteName) . ' &bull; SERVER-DETAILS</div><h1>' . $e($hostname) . '</h1></div>'
            . '<div class="mnc-gsv-hero-act">'
            . '<span class="mnc-gsv-pill ' . ($on ? 'is-white' : 'is-err') . '"><span class="mnc-gsv-dot"></span> ' . ($on ? 'Online' : 'Offline') . '</span>'
            . '<a class="mnc-gsv-hbtn" href="index.php?route=servers">&larr; Alle Server</a>'
            . '</div></div>'
            . '<div class="mnc-gsv-det-ban">' . $e($hostname) . '</div>'
            . '<div style="text-align:center;"><strong>IP: ' . $e($addr) . '</strong>'
            . '<div class="mnc-muted" style="margin-top:3px;">Momentan läuft die Karte: <strong>' . $e($mapLabel) . '</strong>'
            . ($gameModeLabel !== '–' ? ' &middot; Spielmodus: <strong>' . $e($gameModeLabel) . '</strong>' : '')
            . '</div>' . $detActions . '</div>'
            . '<div class="mnc-gsv-det-grid">'
            . '<div class="mnc-gsv-det-map">' . GameserverService::renderMapPreview($mapGame, $mapRaw, 300, 190)
            . ($streamHtml !== '' ? '<div style="width:100%;text-align:center;margin-top:6px;">' . $streamHtml . '</div>' : '')
            . '</div>'
            . '<table class="mnc-gsv-infotbl">'
            . '<tr><td>Hostname:</td><td>' . $e($hostname) . '</td></tr>'
            . '<tr><td>Karten Name:</td><td><code>' . $e($mapRaw !== '' ? $mapRaw : '–') . '</code></td></tr>'
            . '<tr><td>Spielname:</td><td>' . $e($mapGame) . '</td></tr>'
            . '<tr><td>Spielmodus:</td><td><strong>' . $e($gameModeLabel) . '</strong>' . ($gtRaw !== '' ? ' <code class="mnc-muted">(' . $e($gtRaw) . ')</code>' : '') . '</td></tr>'
            . '<tr><td>Spieler:</td><td>' . (int)($st['players'] ?? 0) . '</td></tr>'
            . '<tr><td>Maximale-Spieler:</td><td>' . (int)($st['max_players'] ?? 0) . '</td></tr>'
            . '<tr><td>Protokoll Version:</td><td>' . $e((string)($st['protocol_version'] ?: '–')) . '</td></tr>'
            . '<tr><td>Bots:</td><td>' . (int)($st['bots'] ?? 0) . '</td></tr>'
            . '<tr><td>Dedizierter Server:</td><td>' . $e((string)($st['dedicated'] ?: 'Dedicated')) . '</td></tr>'
            . '<tr><td>Server Betriebssystem:</td><td>' . $e((string)($st['os'] ?: 'Linux')) . '</td></tr>'
            . '<tr><td>Passwort:</td><td>' . $pwdHtml . '</td></tr>'
            . '<tr><td>VAC:</td><td>' . $e((string)($st['vac'] ?: 'Aus')) . '</td></tr>'
            . '<tr><td>Spiel-Version:</td><td>' . $e((string)($st['version'] ?: '–')) . '</td></tr>'
            . '<tr><td>Ping:</td><td>' . ($on && (int)($st['ping_ms'] ?? 0) > 0 ? ((int)$st['ping_ms'] . ' ms') : '–') . '</td></tr>'
            . '</table></div>';

        // Sortierbare Spielerliste (1:1 zu mynextgaming.de)
        $plCount = count($plist);
        $cntColor = $plCount > 0 ? '#15803d' : '#b91c1c';
        $html .= '<div><div class="mnc-gsv-plhead">Momentan sind <span style="color:' . $cntColor . ';">' . $plCount . '</span> Spieler auf dem Server</div>'
            . '<table class="mnc-table"><thead><tr>'
            . '<th><a href="index.php?route=servers&amp;id=' . $detailId . '&amp;sort=name&amp;dir=' . $nextDir('name') . '">Spielername &#9662;&#9652;</a></th>'
            . '<th style="width:120px;"><a href="index.php?route=servers&amp;id=' . $detailId . '&amp;sort=score&amp;dir=' . $nextDir('score') . '">' . GameserverService::svgIcon('target', 13) . ' Score</a></th>'
            . '<th style="width:120px;"><a href="index.php?route=servers&amp;id=' . $detailId . '&amp;sort=ping&amp;dir=' . $nextDir('ping') . '">' . GameserverService::svgIcon('signal', 13) . ' Ping</a></th>'
            . '</tr></thead><tbody>';

        if ($plist !== []) {
            foreach ($plist as $pl) {
                $html .= '<tr><td><strong>' . $e($pl['name'] ?? '') . '</strong></td><td>' . (int)($pl['score'] ?? 0) . '</td><td>' . (int)($pl['ping'] ?? 0) . ' ms</td></tr>';
            }
        } else {
            $html .= '<tr><td colspan="3" class="mnc-muted" style="text-align:center;padding:12px;">Aktuell keine Spieler auf dem Server.</td></tr>';
        }
        $html .= '</tbody></table></div></div></section>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => $hostname . ' – Server-Details',
            'content' => $html,
        ]));
    }

    /**
     * @param array<string, mixed> $srv
     * @return array<string, mixed>
     */
    private function resolveStatus(
        Database $db,
        Config $config,
        array $srv,
        bool $forceRefresh,
        bool $navboxMode = false,
        ?float $budgetLeft = null
    ): array {
        $now = time();
        $lastAt = (int)($srv['last_queried_at'] ?? 0);
        $cachedRaw = (string)($srv['last_status_json'] ?? '');
        $cached = $cachedRaw !== '' ? json_decode($cachedRaw, true) : null;

        if (is_array($cached) && ($now - $lastAt) < self::QUERY_CACHE_TTL) {
            return $cached;
        }
        $cacheTtl = ($navboxMode && is_array($cached) && empty($cached['online'])) ? 180 : 60;
        if (is_array($cached) && !$forceRefresh && ($now - $lastAt) < $cacheTtl) {
            return $cached;
        }
        if ($navboxMode && !$forceRefresh && is_array($cached) && $budgetLeft !== null && $budgetLeft < 0.15) {
            return $cached;
        }

        $gsvCfg = GameserverService::getGsvConfig($config);
        $timeout = max(0.8, min(4.0, (float)$gsvCfg['timeout']));
        if ($navboxMode && !$forceRefresh) {
            $timeout = max(0.5, min(0.9, $timeout));
        }
        $proto = GameserverService::driverForGame((string)($srv['game'] ?? ''), (string)($srv['protocol'] ?? 'quake3'));

        $fresh = ServerQuery::query(
            (string)$srv['host'],
            (int)$srv['query_port'] > 0 ? (int)$srv['query_port'] : (int)$srv['port'],
            $proto,
            $timeout
        );

        $db->update('plug_gameservers', [
            'last_status_json' => (string)json_encode($fresh, JSON_UNESCAPED_UNICODE),
            'last_queried_at' => $now,
        ], ['id' => (int)$srv['id']]);

        return $fresh;
    }
}
