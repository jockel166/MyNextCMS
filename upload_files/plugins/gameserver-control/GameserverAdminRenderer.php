<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GameserverControl;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * 1:1 ACP-Verwaltung für den Gameserver-Viewer (GSV):
 * Server-Liste, Server anlegen/bearbeiten (+ Map-Bild-Upload), 9 Spiele-Module,
 * alle 8 GSV-Einstellungen sowie Hilfe & Fehlerbehebung.
 */
final class GameserverAdminRenderer
{
    /**
     * @param callable(array<string, mixed>, bool): array<string, mixed> $statusResolver
     */
    public static function handle(Request $request, AdminApp $admin, callable $statusResolver): Response
    {
        $app = $admin->app();
        $db = $app->db();
        GameserverService::ensureSchema($db);

        if ($request->isPost()) {
            return self::handlePost($request, $admin);
        }

        $tab = $request->getString('tab', 'list');
        $e = static fn(mixed $v): string => Security::escape($v);
        $csrfField = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $content = GameserverService::sharedCss() . '<div class="mnc-gsv-shell">';
        $content .= self::renderQuickCards($tab);

        if ($tab === 'config') {
            $content .= self::renderConfigForm($app->config(), $csrfField);
        } elseif ($tab === 'help') {
            $content .= self::renderHelpPage();
        } elseif ($tab === 'new' || $tab === 'edit') {
            $editId = $request->getInt('id', 0);
            $editRow = $editId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_gameservers') . ' WHERE id = ? LIMIT 1', [$editId]) : null;
            $content .= self::renderEditForm($editRow, $csrfField);
        } else {
            $content .= self::renderServerList($db, $csrfField, $statusResolver);
            $content .= self::renderModuleGrid();
        }

        $content .= '</div>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Gameserver-Viewer (GSV)',
            'content' => $content,
        ]));
    }

    private static function handlePost(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $action = $request->postString('gs_action');

        if ($action === 'save') {
            $id = $request->postInt('id', 0);
            $name = mb_substr(trim($request->postString('name')), 0, 120);
            $game = mb_substr(trim($request->postString('game', 'Call of Duty 4')), 0, 80);
            $host = mb_substr(trim($request->postString('host')), 0, 160);
            $port = max(1, min(65535, $request->postInt('port', 28960)));
            $qPort = max(1, min(65535, $request->postInt('query_port', $port)));
            $protoInput = $request->postString('protocol', '');
            $proto = $protoInput !== ''
                ? ($protoInput === 'source' ? 'source' : ($protoInput === 'cod4' ? 'cod4' : 'quake3'))
                : GameserverService::driverForGame($game);
            $agentUrl = trim($request->postString('agent_url'));
            $agentKey = trim($request->postString('agent_server_key'));
            $agentToken = trim($request->postString('agent_token'));

            if ($name === '' || !ServerQuery::isValidHost($host)) {
                Session::flash('danger', 'Bitte gültigen Servernamen und Host/IP angeben.');
                return Response::redirect('index.php?route=gameservers' . ($id > 0 ? '&tab=edit&id=' . $id : '&tab=new'));
            }
            if ($agentUrl !== '' && !AgentClient::isValidAgentUrl($agentUrl)) {
                Session::flash('danger', 'Die Ubuntu-Agent-URL muss mit http:// oder https:// beginnen.');
                return Response::redirect('index.php?route=gameservers' . ($id > 0 ? '&tab=edit&id=' . $id : '&tab=new'));
            }

            $payload = [
                'name' => $name,
                'game' => $game,
                'protocol' => $proto,
                'host' => $host,
                'port' => $port,
                'query_port' => $qPort,
                'join_url' => mb_substr(trim($request->postString('join_url')), 0, 255),
                'streaming_html' => trim($request->postString('streaming_html')),
                'in_navbox' => $request->postInt('in_navbox', 1) === 1 ? 1 : 0,
                'is_public' => $request->postInt('is_public', 1) === 1 ? 1 : 0,
                'sorting' => $request->postInt('sorting', 10),
                'agent_url' => mb_substr($agentUrl, 0, 255),
                'agent_server_key' => mb_substr($agentKey, 0, 64),
            ];

            if ($id > 0) {
                if ($agentToken !== '') {
                    $payload['agent_token'] = mb_substr($agentToken, 0, 255);
                }
                $db->update('plug_gameservers', $payload, ['id' => $id]);
                Session::flash('success', 'Gameserver "' . $name . '" wurde aktualisiert.');
            } else {
                $payload['agent_token'] = mb_substr($agentToken, 0, 255);
                $payload['last_status_json'] = '';
                $payload['last_queried_at'] = 0;
                $payload['created_at'] = time();
                $db->insert('plug_gameservers', $payload);
                Session::flash('success', 'Gameserver "' . $name . '" wurde angelegt.');
            }

            // Optionales eigenes Map-Vorschaubild hochladen
            $mapFile = $request->file('map_image');
            if ($mapFile !== null && (int)($mapFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upRes = GameserverService::saveUploadedMapImage($request->postString('map_code'), $mapFile);
                if ($upRes['message'] !== '') {
                    Session::flash($upRes['ok'] ? 'success' : 'danger', $upRes['message']);
                }
            }
            return Response::redirect('index.php?route=gameservers');
        }

        if ($action === 'delete') {
            $id = $request->postInt('id', 0);
            if ($id > 0) {
                $db->delete('plug_gameserver_logs', ['server_id' => $id]);
                $db->delete('plug_gameservers', ['id' => $id]);
                Session::flash('success', 'Gameserver wurde entfernt.');
            }
            return Response::redirect('index.php?route=gameservers');
        }

        if ($action === 'toggle_active') {
            $id = $request->postInt('id', 0);
            $row = $db->fetchOne('SELECT is_public FROM ' . $db->table('plug_gameservers') . ' WHERE id = ? LIMIT 1', [$id]);
            if ($row !== null) {
                $next = !empty($row['is_public']) ? 0 : 1;
                $db->update('plug_gameservers', ['is_public' => $next], ['id' => $id]);
                Session::flash('success', $next === 1 ? 'Server wurde freigegeben.' : 'Server wurde gesperrt.');
            }
            return Response::redirect('index.php?route=gameservers');
        }

        if ($action === 'toggle_navbox') {
            $id = $request->postInt('id', 0);
            $row = $db->fetchOne('SELECT in_navbox FROM ' . $db->table('plug_gameservers') . ' WHERE id = ? LIMIT 1', [$id]);
            if ($row !== null) {
                $next = !empty($row['in_navbox']) ? 0 : 1;
                $db->update('plug_gameservers', ['in_navbox' => $next], ['id' => $id]);
                Session::flash('success', $next === 1 ? 'Server wird in der Navbox angezeigt.' : 'Server aus der Navbox ausgeblendet.');
            }
            return Response::redirect('index.php?route=gameservers');
        }

        if ($action === 'bulk') {
            $op = $request->postString('change_to');
            $ids = $request->post('content_id', []);
            $cleanIds = [];
            if (is_array($ids)) {
                foreach ($ids as $v) {
                    $iv = (int)$v;
                    if ($iv > 0) {
                        $cleanIds[] = $iv;
                    }
                }
            }
            if ($cleanIds !== [] && in_array($op, ['del', 'activate', 'deactivate'], true)) {
                foreach ($cleanIds as $cid) {
                    if ($op === 'del') {
                        $db->delete('plug_gameserver_logs', ['server_id' => $cid]);
                        $db->delete('plug_gameservers', ['id' => $cid]);
                    } elseif ($op === 'activate') {
                        $db->update('plug_gameservers', ['is_public' => 1], ['id' => $cid]);
                    } else {
                        $db->update('plug_gameservers', ['is_public' => 0], ['id' => $cid]);
                    }
                }
                Session::flash('success', 'Massenaktion für ' . count($cleanIds) . ' Server ausgeführt.');
            }
            return Response::redirect('index.php?route=gameservers');
        }

        if ($action === 'save_gsv_config') {
            GameserverService::saveGsvConfig($db, $app->config(), [
                'devmode' => $request->postInt('gsv_cfg_devmode', 0) === 1,
                'navigation' => $request->postInt('gsv_navigation', 0),
                'timeout' => $request->postInt('gsv_cfg_timeout', 5),
                'title_prefix' => $request->postString('gsv_title_prefix'),
                'title' => $request->postString('gsv_title', 'Server'),
                'title_suffix' => $request->postString('gsv_title_suffix'),
                'cut_title' => $request->postInt('gsv_cuttitle', 34),
                'navbox_width' => $request->postInt('gsv_cfg_navboxw', 150),
            ]);
            Session::flash('success', 'GSV-Einstellungen wurden gespeichert.');
            return Response::redirect('index.php?route=gameservers&tab=config');
        }

        return Response::redirect('index.php?route=gameservers');
    }

    private static function renderQuickCards(string $activeTab): string
    {
        return '<div class="mnc-gsv-qcards">'
            . '<a class="mnc-gsv-qcard" href="index.php?route=gameservers&amp;tab=new">'
            . '<div class="mnc-gsv-qico">' . GameserverService::svgIcon('plus', 18) . '</div>'
            . '<div><strong>Neuen Gameserver anlegen</strong><div class="mnc-muted" style="font-size:11.5px;">IP, Join-Port, Query-Port &amp; Spieltyp eintragen</div></div></a>'
            . '<a class="mnc-gsv-qcard" href="index.php?route=gameservers&amp;tab=config">'
            . '<div class="mnc-gsv-qico">' . GameserverService::svgIcon('settings', 18) . '</div>'
            . '<div><strong>GSV-Konfiguration</strong><div class="mnc-muted" style="font-size:11.5px;">Anzeige, Navbox-Verhalten &amp; Viewer-Optionen anpassen</div></div></a>'
            . '<a class="mnc-gsv-qcard" href="index.php?route=gameservers&amp;tab=help">'
            . '<div class="mnc-gsv-qico">' . GameserverService::svgIcon('help', 18) . '</div>'
            . '<div><strong>Hilfe &amp; Fehlerbehebung</strong><div class="mnc-muted" style="font-size:11.5px;">Gängige Port-, Protokoll- &amp; Query-Probleme lösen</div></div></a>'
            . '</div>'
            . ($activeTab !== 'list' ? '<div><a class="mnc-btn mnc-btn-sm" href="index.php?route=gameservers">&larr; Zurück zur Server-Liste</a></div>' : '');
    }

    /**
     * @param callable(array<string, mixed>, bool): array<string, mixed> $statusResolver
     */
    private static function renderServerList(\MyNextCMS\Core\Database $db, string $csrfField, callable $statusResolver): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $servers = $db->fetchAll('SELECT * FROM ' . $db->table('plug_gameservers') . ' ORDER BY sorting ASC, id ASC');
        $count = count($servers);

        $rows = '';
        foreach ($servers as $s) {
            $id = (int)$s['id'];
            $st = $statusResolver($s, false);
            $on = !empty($st['online']);
            $hasStream = trim((string)($s['streaming_html'] ?? '')) !== '';
            $isActive = !empty($s['is_public']);
            $inNav = !empty($s['in_navbox']);

            $rows .= '<tr>'
                . '<td><span class="mnc-gsv-pill is-std">#' . $id . '</span></td>'
                . '<td><strong>' . $e($s['name']) . '</strong><div style="margin-top:3px;"><span class="mnc-gsv-pill is-accent">' . $e($s['game']) . '</span></div></td>'
                . '<td><span class="mnc-gsv-mono">' . $e($s['host'] . ':' . (int)$s['port']) . '</span><div class="mnc-muted" style="font-size:11px;margin-top:2px;">Query-Port: ' . (int)$s['query_port'] . '</div></td>'
                . '<td><span class="mnc-gsv-pill ' . ($on ? 'is-ok' : 'is-err') . '"><span class="mnc-gsv-dot"></span> ' . ($on ? 'Online' : 'Offline') . '</span></td>'
                . '<td><div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">'
                . '<form method="post" action="index.php?route=gameservers" style="display:inline;">' . $csrfField . '<input type="hidden" name="gs_action" value="toggle_active"><input type="hidden" name="id" value="' . $id . '"><button type="submit" class="mnc-gsv-pill ' . ($isActive ? 'is-ok' : 'is-err') . '" style="cursor:pointer;">' . ($isActive ? 'Aktiv' : 'Gesperrt') . '</button></form>'
                . '<form method="post" action="index.php?route=gameservers" style="display:inline;">' . $csrfField . '<input type="hidden" name="gs_action" value="toggle_navbox"><input type="hidden" name="id" value="' . $id . '"><button type="submit" class="mnc-gsv-pill ' . ($inNav ? 'is-blue' : 'is-std') . '" style="cursor:pointer;">' . ($inNav ? 'In Navbox' : 'Ohne Navbox') . '</button></form>'
                . '<span class="mnc-gsv-pill is-std">' . ($hasStream ? 'Mit Stream' : 'Ohne Stream') . '</span>'
                . '</div></td>'
                . '<td style="white-space:nowrap;">'
                . '<a class="mnc-btn mnc-btn-sm" href="../index.php?route=servers&amp;id=' . $id . '" target="_blank">Ansehen</a> '
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=gameservers&amp;tab=edit&amp;id=' . $id . '">Bearbeiten</a> '
                . '<form method="post" action="index.php?route=gameservers" style="display:inline;" onsubmit="return confirm(\'Gameserver wirklich löschen?\');">' . $csrfField
                . '<input type="hidden" name="gs_action" value="delete"><input type="hidden" name="id" value="' . $id . '">'
                . '<button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Löschen</button></form> '
                . '<input type="checkbox" form="mncGsvBulkForm" name="content_id[]" value="' . $id . '">'
                . '</td></tr>';
        }

        if ($rows === '') {
            $rows = '<tr><td colspan="6" class="mnc-muted" style="text-align:center;padding:18px;">Noch keine Gameserver eingetragen.</td></tr>';
        }

        return '<div class="mnc-gctrl-panel">'
            . '<div class="mnc-gsv-acphead">'
            . '<div style="display:flex;align-items:center;gap:8px;"><strong>Game Server verwalten</strong><span class="mnc-gsv-pill is-white">' . $count . ' Einträge</span></div>'
            . '<div style="display:flex;gap:8px;align-items:center;"><a class="mnc-gsv-hbtn" href="index.php?route=cod-control">Server-Steuerung &rarr;</a><a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=gameservers&amp;tab=new">+ Neuen Server anlegen</a></div>'
            . '</div>'
            . '<table class="mnc-table"><thead><tr><th>ID</th><th>Server &amp; Spiel</th><th>Adresse (IP : Port)</th><th>Live-Status</th><th>Optionen &amp; Anzeige</th><th>Aktionen</th></tr></thead><tbody>' . $rows . '</tbody></table>'
            . '<form id="mncGsvBulkForm" method="post" action="index.php?route=gameservers" style="display:flex;justify-content:space-between;align-items:center;padding:9px 14px;background:var(--mnc-surface-alt,#f8fafc);border-top:1px solid var(--mnc-border,#e2e8f0);">' . $csrfField
            . '<input type="hidden" name="gs_action" value="bulk">'
            . '<span class="mnc-muted" style="font-size:12px;">Seiten (1): <strong>(1)</strong></span>'
            . '<div style="display:flex;gap:6px;align-items:center;"><select name="change_to"><option value="">markierte:</option><option value="del">löschen</option><option value="deactivate">deaktivieren</option><option value="activate">aktivieren</option></select><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">OK</button></div>'
            . '</form></div>';
    }

    private static function renderModuleGrid(): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $cards = '';
        foreach (GameserverService::GAME_MODULES as $mod) {
            $chips = '';
            foreach ($mod['games'] as $g) {
                $chips .= '<span class="mnc-gsv-modchip">' . $e($g) . '</span>';
            }
            $cards .= '<div class="mnc-gsv-modcard">'
                . '<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;"><strong>' . $e($mod['name']) . '</strong><span class="mnc-gsv-pill is-accent">' . $e($mod['protocol_label']) . '</span></div>'
                . '<div class="mnc-muted" style="font-size:11.5px;">Join-Port: <strong>' . $mod['join_port'] . '</strong> &middot; Query-Port: <strong>' . $mod['query_port'] . '</strong></div>'
                . '<div class="mnc-gsv-modchips">' . $chips . '</div>'
                . '</div>';
        }
        $total = count(GameserverService::GAME_MODULES);

        return '<details class="mnc-gctrl-panel" open>'
            . '<summary class="mnc-gctrl-phead" style="cursor:pointer;list-style:none;"><span>GS Viewer Informationen &amp; Unterstützte Spiele</span><span class="mnc-gsv-pill is-accent">GS Viewer: ' . $total . ' / ' . $total . ' Module aktiv</span></summary>'
            . '<div class="mnc-gsv-modgrid">' . $cards . '</div>'
            . '</details>';
    }

    /**
     * @param array<string, mixed>|null $row
     */
    private static function renderEditForm(?array $row, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $id = (int)($row['id'] ?? 0);
        $name = (string)($row['name'] ?? '');
        $game = (string)($row['game'] ?? 'Call of Duty 4');
        $host = (string)($row['host'] ?? '');
        $port = (int)($row['port'] ?? 28960);
        $qPort = (int)($row['query_port'] ?? 28960);
        $joinUrl = (string)($row['join_url'] ?? '');
        $stream = (string)($row['streaming_html'] ?? '');
        $inNav = $id > 0 ? !empty($row['in_navbox']) : true;
        $isPub = $id > 0 ? !empty($row['is_public']) : true;
        $sort = (int)($row['sorting'] ?? 10);
        $agUrl = (string)($row['agent_url'] ?? '');
        $agKey = (string)($row['agent_server_key'] ?? '');

        $gameOpts = '';
        $known = false;
        foreach (GameserverService::GAME_MODULES as $mk => $mv) {
            if ($mk === $game) {
                $known = true;
            }
            $gameOpts .= '<option value="' . $e($mk) . '"' . ($mk === $game ? ' selected' : '') . '>' . $e($mk) . ' (' . $e($mv['protocol_label']) . ')</option>';
        }
        if (!$known && $game !== '') {
            $gameOpts = '<option value="' . $e($game) . '" selected>' . $e($game) . '</option>' . $gameOpts;
        }

        return '<div class="mnc-gctrl-panel">'
            . '<div class="mnc-gsv-acphead"><strong>' . ($id > 0 ? ('Server bearbeiten: ' . $e($name)) : 'Neuen Gameserver anlegen') . '</strong></div>'
            . '<form method="post" action="index.php?route=gameservers" enctype="multipart/form-data" class="mnc-gctrl-pbody">' . $csrfField
            . '<input type="hidden" name="gs_action" value="save"><input type="hidden" name="id" value="' . $id . '">'
            . '<div class="mnc-gctrl-cols">'
            . '<label class="mnc-field"><span>Gameserver-Beschriftung <small class="mnc-muted">(Alternativer Text, wenn offline)</small></span><input type="text" name="name" value="' . $e($name) . '" required maxlength="120"></label>'
            . '<label class="mnc-field"><span>Gameserver-IP / Hostname</span><input type="text" name="host" value="' . $e($host) . '" required maxlength="160" placeholder="88.99.10.130"></label>'
            . '<label class="mnc-field"><span>Game Server Type</span><select name="game">' . $gameOpts . '</select></label>'
            . '<div class="mnc-gctrl-cols">'
            . '<label class="mnc-field"><span>Server Port (Join)</span><input type="number" name="port" value="' . $port . '" min="1" max="65535" required></label>'
            . '<label class="mnc-field"><span>Server Query Port</span><input type="number" name="query_port" value="' . $qPort . '" min="1" max="65535" required></label>'
            . '</div>'
            . '<label class="mnc-field"><span>Join-URL (optional)</span><input type="text" name="join_url" value="' . $e($joinUrl) . '" placeholder="cod4://88.99.10.130:28960 oder steam://connect/..."></label>'
            . '<label class="mnc-field"><span>Sortierung</span><input type="number" name="sorting" value="' . $sort . '"></label>'
            . '</div>'
            . '<label class="mnc-field"><span>Streamingbanner (optionaler HTML/XHTML-Code für die Detailseite)</span><textarea name="streaming_html" rows="3">' . $e($stream) . '</textarea></label>'
            . '<div class="mnc-gctrl-row" style="gap:18px;">'
            . '<div><strong>In Navbox anzeigen?</strong> <label style="margin-left:8px;"><input type="radio" name="in_navbox" value="1"' . ($inNav ? ' checked' : '') . '> Ja</label> <label style="margin-left:8px;"><input type="radio" name="in_navbox" value="0"' . (!$inNav ? ' checked' : '') . '> Nein</label></div>'
            . '<label class="mnc-check"><input type="checkbox" name="is_public" value="1"' . ($isPub ? ' checked' : '') . '> Freigegeben (im öffentlichen Server-Viewer anzeigen)</label>'
            . '</div>'
            . '<hr style="border:0;border-top:1px solid var(--mnc-border,#e2e8f0);margin:4px 0;">'
            . '<div class="mnc-gctrl-cols">'
            . '<label class="mnc-field"><span>Eigenes Map-Vorschaubild hochladen (optional, .jpg/.png/.webp)</span><input type="file" name="map_image" accept=".jpg,.jpeg,.png,.webp"></label>'
            . '<label class="mnc-field"><span>Map-Code für Bild (z. B. mp_crash – leer = Dateiname)</span><input type="text" name="map_code" placeholder="mp_crash"></label>'
            . '</div>'
            . '<details style="border:1px solid var(--mnc-border,#cbd5e1);border-radius:8px;padding:10px 12px;"><summary style="cursor:pointer;font-weight:700;">Optional: Direkte Agent-Verknüpfung (v1-API)</summary>'
            . '<div class="mnc-gctrl-cols" style="margin-top:8px;">'
            . '<label class="mnc-field"><span>Agent-Basis-URL</span><input type="text" name="agent_url" value="' . $e($agUrl) . '" placeholder="https://server.example.org:8443"></label>'
            . '<label class="mnc-field"><span>Agent Server-Key</span><input type="text" name="agent_server_key" value="' . $e($agKey) . '" placeholder="cod4server"></label>'
            . '<label class="mnc-field"><span>Agent API-Token</span><input type="password" name="agent_token" autocomplete="new-password" placeholder="Leer lassen behält Token"></label>'
            . '</div></details>'
            . '<div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">'
            . '<a class="mnc-btn" href="index.php?route=gameservers">Abbrechen</a>'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Server speichern</button>'
            . '</div></form></div>';
    }

    private static function renderConfigForm(\MyNextCMS\Core\Config $config, string $csrfField): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $cfg = GameserverService::getGsvConfig($config);
        $navOpts = [
            0 => 'Keine ausblenden',
            1 => 'Linke Navigation ausblenden',
            2 => 'Rechte Navigation ausblenden',
            3 => 'Alle Navigationen ausblenden',
        ];
        $navSel = '';
        foreach ($navOpts as $nk => $nl) {
            $navSel .= '<option value="' . $nk . '"' . ($cfg['navigation'] === $nk ? ' selected' : '') . '>' . $e($nl) . '</option>';
        }

        return '<div class="mnc-gctrl-panel">'
            . '<div class="mnc-gsv-acphead"><strong>GSV-Einstellungen</strong></div>'
            . '<form method="post" action="index.php?route=gameservers&amp;tab=config">' . $csrfField
            . '<input type="hidden" name="gs_action" value="save_gsv_config">'
            . '<table class="mnc-table"><tbody>'
            . '<tr><td style="width:42%;"><strong>Entwickler-Modus</strong><div class="mnc-muted" style="font-size:11.5px;">Der Entwicklermodus ist nur für die Fehlersuche gedacht.</div></td>'
            . '<td><label><input type="radio" name="gsv_cfg_devmode" value="1"' . ($cfg['devmode'] ? ' checked' : '') . '> Ja</label> &nbsp; <label><input type="radio" name="gsv_cfg_devmode" value="0"' . (!$cfg['devmode'] ? ' checked' : '') . '> Nein</label></td></tr>'
            . '<tr><td><strong>Navigationen</strong><div class="mnc-muted" style="font-size:11.5px;">Soll die Linke und/oder Rechte Navigation ausgeblendet werden?</div></td>'
            . '<td><select name="gsv_navigation" size="4" style="width:100%;max-width:460px;">' . $navSel . '</select></td></tr>'
            . '<tr><td><strong>Verbindungs-Timeout</strong><div class="mnc-muted" style="font-size:11.5px;">Wie viele Sekunden dürfen vergehen, bis der Server bei Nichtantworten auf offline gesetzt wird.</div></td>'
            . '<td><input type="number" name="gsv_cfg_timeout" min="1" max="30" value="' . $cfg['timeout'] . '" style="width:90px;"></td></tr>'
            . '<tr><td><strong>Präfix</strong><div class="mnc-muted" style="font-size:11.5px;">Präfix, das dem Seitentitel vorangestellt wird.</div></td>'
            . '<td><input type="text" name="gsv_title_prefix" maxlength="60" value="' . $e($cfg['title_prefix']) . '" style="width:100%;max-width:460px;"></td></tr>'
            . '<tr><td><strong>Seitentitel</strong><div class="mnc-muted" style="font-size:11.5px;">Seitentitel in der Browser-Titelleiste, wenn kein individueller Titel vorliegt.</div></td>'
            . '<td><input type="text" name="gsv_title" maxlength="60" value="' . $e($cfg['title']) . '" style="width:100%;max-width:460px;"></td></tr>'
            . '<tr><td><strong>Suffix</strong><div class="mnc-muted" style="font-size:11.5px;">Suffix, das an den Seitentitel angehängt wird.</div></td>'
            . '<td><input type="text" name="gsv_title_suffix" maxlength="60" value="' . $e($cfg['title_suffix']) . '" style="width:100%;max-width:460px;"></td></tr>'
            . '<tr><td><strong>Text Kürzung</strong><div class="mnc-muted" style="font-size:11.5px;">Nach wie vielen Zeichen soll die Beschriftung beschnitten werden?</div></td>'
            . '<td><input type="number" name="gsv_cuttitle" min="5" max="120" value="' . $cfg['cut_title'] . '" style="width:90px;"></td></tr>'
            . '<tr><td><strong>Navbox-Breite</strong><div class="mnc-muted" style="font-size:11.5px;">Breite der Map-Vorschau in der Server-Navbox in Pixeln (50–400).</div></td>'
            . '<td><input type="number" name="gsv_cfg_navboxw" min="50" max="400" value="' . $cfg['navbox_width'] . '" style="width:90px;"></td></tr>'
            . '</tbody></table>'
            . '<div class="mnc-gsv-acphead" style="justify-content:center;gap:10px;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>'
            . '<button type="reset" class="mnc-btn" style="background:#fff;color:#0f172a;">Zurücksetzen</button>'
            . '</div></form></div>';
    }

    private static function renderHelpPage(): string
    {
        $items = [
            ['Modul-Ladefehler', 'Ein Server nutzt einen Spieltyp, dessen Protokoll nicht zum offenen Query-Port passt. Prüfe Spieltyp, Join-Port und Query-Port in der Modul-Übersicht.'],
            ['Verbindungstimeout!', 'Der Wert „Verbindungs-Timeout“ in den GSV-Einstellungen ist zu niedrig oder ausgehende UDP-Ports sind in der Webserver-Firewall gesperrt. Empfohlen: mindestens 2–5 Sekunden.'],
            ['UDP-Socket / stream_socket_client', 'Für Live-Statusabfragen muss PHP ausgehende UDP-Verbindungen öffnen dürfen. Im Offline-Fall greift automatisch der sichere Offline-Fallback ohne PHP-Warnungen.'],
            ['HTTPS-Verbindung zum Ubuntu-Agent', 'Für CoD Server-Control muss Port 8443 (HTTPS) erreichbar sein. Bei selbstsigniertem Zertifikat im Tab „Server & Agent einrichten“ die Option „TLS-Zertifikat prüfen“ deaktivieren.'],
        ];
        $legend = [
            ['Ansehen / Direktlink', 'Öffnet die öffentliche Server-Detailseite (?route=servers&id=…) direkt im neuen Tab.', 'is-std'],
            ['Aktiv (Freigegeben)', 'Der Gameserver ist aktiv und wird in der öffentlichen Serverliste angezeigt.', 'is-ok'],
            ['Gesperrt', 'Der Gameserver ist deaktiviert und wird im Frontend ausgeblendet.', 'is-err'],
            ['In Navbox', 'Der Gameserver erscheint automatisch in der linken Navbox „Server“.', 'is-blue'],
            ['Live-Status: Online', 'Der Gameserver antwortet live auf die UDP-Query-Abfrage.', 'is-ok'],
            ['Live-Status: Offline', 'Der Gameserver antwortet derzeit nicht (gestoppt, falscher Port oder Timeout).', 'is-err'],
        ];

        $h = '<div class="mnc-gctrl-panel"><div class="mnc-gsv-acphead"><strong>Hilfe &amp; Fehlerbehebung</strong></div><div class="mnc-gctrl-pbody">';
        foreach ($items as [$title, $desc]) {
            $h .= '<div style="padding:8px 10px;border-left:3px solid #dc2626;background:var(--mnc-surface-alt,#f8fafc);border-radius:6px;">'
                . '<strong style="color:#b91c1c;">' . Security::escape($title) . '</strong>'
                . '<div style="margin-top:3px;font-size:12.5px;">' . Security::escape($desc) . '</div></div>';
        }
        $h .= '</div></div>';

        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gsv-acphead"><strong>Status- &amp; Symbol-Erläuterung</strong></div><table class="mnc-table"><tbody>';
        foreach ($legend as [$badge, $desc, $cls]) {
            $h .= '<tr><td style="width:220px;"><span class="mnc-gsv-pill ' . $cls . '">' . Security::escape($badge) . '</span></td><td>' . Security::escape($desc) . '</td></tr>';
        }
        $h .= '</tbody></table></div>';
        return $h;
    }
}
