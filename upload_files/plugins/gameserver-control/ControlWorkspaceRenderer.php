<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GameserverControl;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * Gemeinsamer Renderer & Controller für CoD Server-Control 2.3
 * (identisch im Frontend `?route=server-control` und ACP `admin/index.php?route=cod-control`).
 */
final class ControlWorkspaceRenderer
{
    public static function handle(Request $request, App $app, bool $isAdmin): Response
    {
        $db = $app->db();
        GameserverService::ensureSchema($db);
        $ctrlCfg = GameserverService::getControlConfig($app->config());
        $perms = GameserverService::resolveControlPerms($app);

        $canMod = $perms['mod'];
        $canAdmin = $perms['admin'];
        $canPower = $perms['power'];

        if (!$isAdmin && (!$ctrlCfg['enabled'] || !$ctrlCfg['frontend_enabled'])) {
            return Response::html($app->view()->render('layout', [
                'pageTitle' => 'CoD Server-Control',
                'content' => '<section class="mnc-card"><h1>CoD Server-Control</h1><p class="mnc-muted">Die Frontend-Serversteuerung ist derzeit im ACP deaktiviert.</p></section>',
            ]), 403);
        }

        if (!$canMod && !$canAdmin && !$canPower) {
            return Response::html($app->view()->render('layout', [
                'pageTitle' => 'Zugriff verweigert',
                'content' => '<section class="mnc-card"><h1>Zugriff verweigert</h1><p class="mnc-muted">Du hast keine Berechtigung zur Server-Steuerung.</p></section>',
            ]), 403);
        }

        $baseUrl = $isAdmin ? 'index.php?route=cod-control' : 'index.php?route=server-control';

        // AJAX 1-MB Chunked Upload (Ubuntu-Agent 2.3)
        if ($request->isPost() && $request->postString('gsvctrl_ajax') !== '') {
            return self::handleAjaxUpload($request, $app, $canPower);
        }

        // Legacy Test-#48 Kompatibilität: `ctrl_action` für `mnc_plug_gameservers`
        if ($request->isPost() && $request->postString('ctrl_action') !== '') {
            return self::handleLegacyAgentPost($request, $app, $baseUrl);
        }

        $postState = [
            'msg_ok' => '',
            'msg_err' => '',
            'rcon_out' => '',
            'cfg_file' => '',
            'cfg_text' => null,
            'active_tab' => $request->getString('tab', 'live'),
            'srv_id' => $request->getInt('srv', 0),
        ];

        if ($request->isPost() && $request->postString('gsvctrl_action') !== '') {
            $postState = self::handleControlPost($request, $app, $isAdmin, $canMod, $canAdmin, $canPower, $postState);
        }

        $html = self::renderWorkspace($request, $app, $isAdmin, $baseUrl, $ctrlCfg, $canMod, $canAdmin, $canPower, $postState);

        if ($isAdmin) {
            return Response::html($html);
        }

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Gameserver-Steuerung',
            'content' => '<section class="mnc-card">' . $html . '</section>',
        ]));
    }

    private static function handleLegacyAgentPost(Request $request, App $app, string $baseUrl): Response
    {
        $db = $app->db();
        $user = $app->auth()->user();
        $serverId = $request->postInt('server_id', 0);
        $action = $request->postString('ctrl_action');
        $rconCmd = $request->postString('rcon_command');

        $srv = $db->fetchOne('SELECT * FROM ' . $db->table('plug_gameservers') . ' WHERE id = ? LIMIT 1', [$serverId]);
        if ($srv === null) {
            Session::flash('danger', 'Server nicht gefunden.');
            return Response::redirect($baseUrl);
        }

        $res = AgentClient::sendCommand(
            (string)$srv['agent_url'],
            (string)$srv['agent_token'],
            (string)$srv['agent_server_key'],
            $action,
            $rconCmd
        );

        $db->insert('plug_gameserver_logs', [
            'server_id' => $serverId,
            'server_label' => (string)$srv['name'],
            'user_id' => (int)($user['id'] ?? 0),
            'username' => (string)($user['username'] ?? 'System'),
            'user_role' => (string)($user['role_slug'] ?? 'admin'),
            'action' => mb_substr($action, 0, 32),
            'command_text' => mb_substr($rconCmd, 0, 255),
            'ok' => $res['ok'] ? 1 : 0,
            'response_summary' => $res['message'],
            'ip_address' => $request->clientIp(),
            'created_at' => time(),
        ]);

        Session::flash(
            $res['ok'] ? 'success' : 'danger',
            '[' . $srv['name'] . ' / ' . strtoupper($action) . '] ' . $res['message']
        );
        return Response::redirect($baseUrl);
    }

    private static function handleAjaxUpload(Request $request, App $app, bool $canPower): Response
    {
        if (!$canPower) {
            return Response::json(['ok' => false, 'error' => 'Keine Berechtigung für Paket-Uploads.'], 403);
        }
        $db = $app->db();
        $srvId = $request->postInt('srv_id', 0);
        $srv = $db->fetchOne('SELECT * FROM ' . $db->table('plug_gsv_control') . ' WHERE id = ? LIMIT 1', [$srvId]);
        if ($srv === null) {
            return Response::json(['ok' => false, 'error' => 'Server nicht gefunden.'], 404);
        }

        $ajax = $request->postString('gsvctrl_ajax');
        $verifySsl = !empty($srv['agent_verify_ssl']);

        if ($ajax === 'upload_chunk') {
            $uid = strtolower(trim($request->postString('upload_id')));
            $idx = $request->postInt('chunk_index', -1);
            $chunkFile = $request->file('chunk');
            if ($chunkFile === null || empty($chunkFile['tmp_name']) || !is_file((string)$chunkFile['tmp_name'])) {
                return Response::json(['ok' => false, 'error' => 'Chunk-Daten fehlen.'], 400);
            }
            $raw = file_get_contents((string)$chunkFile['tmp_name']);
            if (!is_string($raw) || $raw === '') {
                return Response::json(['ok' => false, 'error' => 'Leerer Upload-Chunk.'], 400);
            }
            $res = AgentClient::callAgent23(
                (string)$srv['agent_url'],
                (string)$srv['agent_token'],
                (string)$srv['slug'],
                'upload_chunk',
                [
                    'upload_id' => $uid,
                    'chunk_index' => $idx,
                    'data_b64' => base64_encode($raw),
                ],
                $verifySsl,
                30
            );
            return Response::json($res['ok'] ? array_merge(['ok' => true], $res['data']) : ['ok' => false, 'error' => $res['message']], $res['ok'] ? 200 : 400);
        }

        if ($ajax === 'upload_finish') {
            $uid = strtolower(trim($request->postString('upload_id')));
            $kind = strtolower(trim($request->postString('kind')));
            $target = trim($request->postString('target_name'));
            $filename = trim($request->postString('filename'));
            $res = AgentClient::callAgent23(
                (string)$srv['agent_url'],
                (string)$srv['agent_token'],
                (string)$srv['slug'],
                'upload_finish',
                [
                    'upload_id' => $uid,
                    'kind' => $kind,
                    'target_name' => $target,
                    'filename' => $filename,
                ],
                $verifySsl,
                65
            );
            self::logAction($db, $app, $request, $srv, 'upload_' . $kind, $target !== '' ? $target : $filename, $res['ok'], $res['message']);
            return Response::json($res['ok'] ? array_merge(['ok' => true], $res['data']) : ['ok' => false, 'error' => $res['message']], $res['ok'] ? 200 : 400);
        }

        return Response::json(['ok' => false, 'error' => 'Unbekannte Upload-Aktion.'], 400);
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private static function handleControlPost(
        Request $request,
        App $app,
        bool $isAdmin,
        bool $canMod,
        bool $canAdmin,
        bool $canPower,
        array $state
    ): array {
        $db = $app->db();
        $action = $request->postString('gsvctrl_action');
        $srvId = $request->postInt('srv_id', $request->getInt('srv', 0));
        $tab = $request->postString('tab', (string)$state['active_tab']);
        $state['active_tab'] = $tab;
        $state['srv_id'] = $srvId;

        // Globale Einstellungen / Server-CRUD (nur ACP + Power)
        if ($action === 'save_settings') {
            if (!$isAdmin || !$canPower) {
                $state['msg_err'] = 'Keine Berechtigung zum Speichern der Einstellungen.';
                return $state;
            }
            GameserverService::saveControlConfig($db, $app->config(), [
                'enabled' => $request->postInt('gsvctrl_off', 0) === 1,
                'frontend_enabled' => $request->postInt('gsvctrl_frontend_off', 0) === 1,
                'perm_mod' => $request->postString('gsvctrl_perm_mod', 'moderator'),
                'perm_admin' => $request->postString('gsvctrl_perm_admin', 'admin'),
                'perm_power' => $request->postString('gsvctrl_perm_power', 'mainadmin'),
            ]);
            $state['msg_ok'] = 'Globale CoD Server-Control Einstellungen & Rechte-Matrix wurden gespeichert.';
            return $state;
        }

        if ($action === 'save_server') {
            if (!$isAdmin || !$canPower) {
                $state['msg_err'] = 'Keine Berechtigung zum Bearbeiten der Server.';
                return $state;
            }
            $ctrlId = $request->postInt('ctrl_id', 0);
            $slug = trim((string)preg_replace('/[^a-zA-Z0-9_\-]/', '', $request->postString('ctrl_slug')));
            $name = mb_substr(trim($request->postString('ctrl_name')), 0, 120);
            $game = $request->postString('ctrl_game', 'cod4') === 'cod2' ? 'cod2' : 'cod4';
            $host = trim($request->postString('ctrl_ip'));
            $port = max(1, min(65535, $request->postInt('ctrl_port', 28960)));
            $agentUrl = trim($request->postString('ctrl_agent_url'));

            if ($slug === '' || $name === '' || !ServerQuery::isValidHost($host)) {
                $state['msg_err'] = 'Bitte gültigen LinuxGSM-Slug, Anzeigenamen und Server-IP angeben.';
                return $state;
            }
            if ($agentUrl !== '' && !AgentClient::isValidAgentUrl($agentUrl)) {
                $state['msg_err'] = 'Ubuntu-Agent-URL muss mit http:// oder https:// beginnen.';
                return $state;
            }

            $payload = [
                'slug' => $slug,
                'name' => $name,
                'game' => $game,
                'host' => $host,
                'port' => $port,
                'agent_url' => mb_substr($agentUrl, 0, 255),
                'agent_verify_ssl' => $request->postInt('ctrl_agent_verify_ssl', 0) === 1 ? 1 : 0,
                'maps_text' => trim($request->postString('ctrl_maps')),
                'configs_text' => trim($request->postString('ctrl_configs')),
                'is_active' => $request->postInt('ctrl_active', 0) === 1 ? 1 : 0,
            ];

            $newRcon = trim($request->postString('ctrl_rcon_pass'));
            $newTok = trim($request->postString('ctrl_agent_token'));

            if ($ctrlId > 0) {
                if ($request->postInt('ctrl_rcon_clear', 0) === 1) {
                    $payload['rcon_pass'] = '';
                } elseif ($newRcon !== '') {
                    $payload['rcon_pass'] = mb_substr($newRcon, 0, 255);
                }
                if ($request->postInt('ctrl_token_clear', 0) === 1) {
                    $payload['agent_token'] = '';
                } elseif ($newTok !== '') {
                    $payload['agent_token'] = mb_substr($newTok, 0, 255);
                }
                $db->update('plug_gsv_control', $payload, ['id' => $ctrlId]);
                $state['srv_id'] = $ctrlId;
                $state['msg_ok'] = 'Server "' . $name . '" wurde aktualisiert.';
            } else {
                $payload['rcon_pass'] = mb_substr($newRcon, 0, 255);
                $payload['agent_token'] = mb_substr($newTok, 0, 255);
                $payload['active_cfg'] = '';
                $payload['sorting'] = 10;
                $payload['created_at'] = time();
                $newId = $db->insert('plug_gsv_control', $payload);
                $state['srv_id'] = $newId;
                $state['msg_ok'] = 'Neuer Server "' . $name . '" wurde angelegt.';
            }
            return $state;
        }

        if ($action === 'delete_server') {
            if (!$isAdmin || !$canPower) {
                $state['msg_err'] = 'Keine Berechtigung zum Löschen.';
                return $state;
            }
            $ctrlId = $request->postInt('ctrl_id', 0);
            if ($ctrlId > 0) {
                $db->delete('plug_gsv_control', ['id' => $ctrlId]);
                $state['msg_ok'] = 'Server wurde aus der Steuerung entfernt.';
            }
            return $state;
        }

        // Server laden für Live-/RCON-/Agent-Aktionen
        $srv = $db->fetchOne('SELECT * FROM ' . $db->table('plug_gsv_control') . ' WHERE id = ? LIMIT 1', [$srvId]);
        if ($srv === null) {
            $state['msg_err'] = 'Ausgewählter Gameserver wurde nicht gefunden.';
            return $state;
        }

        $host = (string)$srv['host'];
        $port = (int)$srv['port'];
        $rconPass = (string)$srv['rcon_pass'];
        $verifySsl = !empty($srv['agent_verify_ssl']);

        $execRcon = function (string $cmd, string $logType, string $detail) use ($db, $app, $request, $srv, $host, $port, $rconPass, &$state): void {
            $res = ServerQuery::rconSend($host, $port, $rconPass, $cmd, 2.2);
            self::logAction($db, $app, $request, $srv, $logType, $detail, $res['ok'], $res['ok'] ? 'OK' : $res['error']);
            if ($res['ok']) {
                $state['msg_ok'] = 'RCON ausgeführt: ' . $detail;
                $state['rcon_out'] = $res['output'];
            } else {
                $state['msg_err'] = $res['error'];
            }
        };

        switch ($action) {
            case 'map_change':
                if (!$canMod) { $state['msg_err'] = 'Keine Mod-Berechtigung.'; break; }
                $mp = GameserverService::sanitizeMap($request->postString('map_name'));
                if ($mp === '') { $state['msg_err'] = 'Ungültiger Map-Name.'; break; }
                $execRcon('map ' . $mp, 'map_change', 'map ' . $mp);
                break;

            case 'fast_restart':
                if (!$canMod) { $state['msg_err'] = 'Keine Mod-Berechtigung.'; break; }
                $execRcon('fast_restart', 'fast_restart', 'fast_restart');
                break;

            case 'map_restart':
                if (!$canMod) { $state['msg_err'] = 'Keine Mod-Berechtigung.'; break; }
                $execRcon('map_restart', 'map_restart', 'map_restart');
                break;

            case 'map_rotate':
                if (!$canMod) { $state['msg_err'] = 'Keine Mod-Berechtigung.'; break; }
                $execRcon('map_rotate', 'map_rotate', 'map_rotate');
                break;

            case 'say':
                if (!$canMod) { $state['msg_err'] = 'Keine Mod-Berechtigung.'; break; }
                $txt = trim((string)preg_replace('/["\r\n;]/', '', $request->postString('say_text')));
                if ($txt === '') { $state['msg_err'] = 'Bitte eine Nachricht eingeben.'; break; }
                $execRcon('say "' . mb_substr($txt, 0, 180) . '"', 'say', 'say: ' . mb_substr($txt, 0, 80));
                break;

            case 'kick':
                if (!$canMod) { $state['msg_err'] = 'Keine Mod-Berechtigung.'; break; }
                $slot = $request->postInt('player_slot', -1);
                $pName = trim($request->postString('player_name'));
                if ($slot < 0) { $state['msg_err'] = 'Ungültiger Spieler-Slot.'; break; }
                $execRcon('clientkick ' . $slot, 'kick', 'Kick #' . $slot . ' (' . $pName . ')');
                break;

            case 'tempban':
                if (!$canAdmin) { $state['msg_err'] = 'Keine Admin-Berechtigung.'; break; }
                $slot = $request->postInt('player_slot', -1);
                $pName = trim($request->postString('player_name'));
                if ($slot < 0) { $state['msg_err'] = 'Ungültiger Spieler-Slot.'; break; }
                $execRcon('tempbanclient ' . $slot, 'tempban', 'Temp-Ban #' . $slot . ' (' . $pName . ')');
                break;

            case 'permban':
                if (!$canAdmin) { $state['msg_err'] = 'Keine Admin-Berechtigung.'; break; }
                $slot = $request->postInt('player_slot', -1);
                $pName = trim($request->postString('player_name'));
                if ($slot < 0) { $state['msg_err'] = 'Ungültiger Spieler-Slot.'; break; }
                $execRcon('banclient ' . $slot, 'permban', 'Perm-Ban #' . $slot . ' (' . $pName . ')');
                break;

            case 'unban':
                if (!$canAdmin) { $state['msg_err'] = 'Keine Admin-Berechtigung.'; break; }
                $target = trim((string)preg_replace('/[^a-zA-Z0-9_\-\.\s]/', '', $request->postString('unban_target')));
                if ($target === '') { $state['msg_err'] = 'Bitte Spielername oder GUID eingeben.'; break; }
                $execRcon('unbanuser "' . $target . '"', 'unban', 'Unban: ' . $target);
                break;

            case 'exec_cfg':
                if (!$canAdmin) { $state['msg_err'] = 'Keine Admin-Berechtigung.'; break; }
                $cfgFile = GameserverService::sanitizeCfg($request->postString('cfg_name'));
                if ($cfgFile === '') { $state['msg_err'] = 'Ungültiger Config-Dateiname.'; break; }
                $res = ServerQuery::rconSend($host, $port, $rconPass, 'exec ' . $cfgFile, 2.2);
                if ($res['ok']) {
                    ServerQuery::rconSend($host, $port, $rconPass, 'map_restart', 2.0);
                    $db->update('plug_gsv_control', ['active_cfg' => $cfgFile], ['id' => (int)$srv['id']]);
                    $state['msg_ok'] = 'Config "' . $cfgFile . '" wurde geladen und Map neu gestartet.';
                } else {
                    $state['msg_err'] = $res['error'];
                }
                self::logAction($db, $app, $request, $srv, 'exec_cfg', 'exec ' . $cfgFile, $res['ok'], $res['ok'] ? 'OK' : $res['error']);
                break;

            case 'set_gametype':
                if (!$canAdmin) { $state['msg_err'] = 'Keine Admin-Berechtigung.'; break; }
                $gt = strtolower(trim((string)preg_replace('/[^a-z]/', '', $request->postString('gametype'))));
                if ($gt === '') { $state['msg_err'] = 'Ungültiger Spielmodus.'; break; }
                $res = ServerQuery::rconSend($host, $port, $rconPass, 'set g_gametype ' . $gt, 2.0);
                if ($res['ok']) {
                    ServerQuery::rconSend($host, $port, $rconPass, 'map_restart', 2.0);
                    $state['msg_ok'] = 'Spielmodus auf "' . $gt . '" umgestellt (+ Map-Restart).';
                } else {
                    $state['msg_err'] = $res['error'];
                }
                self::logAction($db, $app, $request, $srv, 'set_gametype', 'g_gametype ' . $gt, $res['ok'], $res['ok'] ? 'OK' : $res['error']);
                break;

            case 'set_password':
                if (!$canAdmin) { $state['msg_err'] = 'Keine Admin-Berechtigung.'; break; }
                $clear = $request->postInt('clear_password', 0) === 1;
                $pw = $clear ? '' : trim((string)preg_replace('/["\r\n;]/', '', $request->postString('server_password')));
                $execRcon('set g_password "' . $pw . '"', 'set_password', $clear ? 'Passwort entfernt (Server offen)' : 'Clanwar-Passwort gesetzt');
                break;

            case 'rcon_cmd':
                if (!$canAdmin) { $state['msg_err'] = 'Keine Admin-Berechtigung.'; break; }
                $cmd = trim($request->postString('rcon_command'));
                if (GameserverService::isBlockedRconCommand($cmd)) {
                    $state['msg_err'] = 'Dieser RCON-Befehl ist aus Sicherheitsgründen blockiert.';
                    break;
                }
                $execRcon($cmd, 'rcon', $cmd);
                break;

            case 'agent_start':
            case 'agent_stop':
            case 'agent_restart':
            case 'agent_ping':
                $agentAct = match ($action) {
                    'agent_start' => 'start',
                    'agent_stop' => 'stop',
                    'agent_restart' => 'restart',
                    default => 'status',
                };
                if ($agentAct === 'restart' && !$canAdmin) { $state['msg_err'] = 'Neustart erst ab Admin.'; break; }
                if (($agentAct === 'start' || $agentAct === 'stop') && !$canPower) { $state['msg_err'] = 'Start/Stop erst ab Hauptadmin.'; break; }

                $res = AgentClient::callAgent23((string)$srv['agent_url'], (string)$srv['agent_token'], (string)$srv['slug'], $agentAct, [], $verifySsl, 45);
                if ($agentAct !== 'status') {
                    self::logAction($db, $app, $request, $srv, 'agent_' . $agentAct, 'LinuxGSM ' . $agentAct, $res['ok'], $res['message']);
                }
                if ($res['ok']) {
                    $ver = (string)($res['data']['agent_version'] ?? '2.3');
                    $state['msg_ok'] = $agentAct === 'status'
                        ? ('Ubuntu-Agent erreichbar (Version ' . $ver . ', Mod: ' . (string)($res['data']['active_mod'] ?? 'vanilla') . ').')
                        : $res['message'];
                } else {
                    $state['msg_err'] = $res['message'];
                }
                break;

            case 'agent_set_mod':
                if (!$canPower) { $state['msg_err'] = 'Mod-Wechsel erst ab Hauptadmin.'; break; }
                $mod = GameserverService::sanitizeMod($request->postString('mod_name'));
                if ($mod === '') { $state['msg_err'] = 'Ungültiger Mod-Name.'; break; }
                $res = AgentClient::callAgent23((string)$srv['agent_url'], (string)$srv['agent_token'], (string)$srv['slug'], 'set_mod', ['mod' => $mod], $verifySsl, 55);
                self::logAction($db, $app, $request, $srv, 'set_mod', 'Mod: ' . $mod, $res['ok'], $res['message']);
                if ($res['ok']) { $state['msg_ok'] = $res['message']; } else { $state['msg_err'] = $res['message']; }
                break;

            case 'agent_set_start_cfg':
                if (!$canPower) { $state['msg_err'] = 'Start-Config erst ab Hauptadmin.'; break; }
                $cfgFile = GameserverService::sanitizeCfg($request->postString('cfg_name'));
                if ($cfgFile === '') { $state['msg_err'] = 'Ungültige Config-Datei.'; break; }
                $res = AgentClient::callAgent23((string)$srv['agent_url'], (string)$srv['agent_token'], (string)$srv['slug'], 'set_start_cfg', ['file' => $cfgFile], $verifySsl, 20);
                if ($res['ok']) {
                    $db->update('plug_gsv_control', ['active_cfg' => $cfgFile], ['id' => (int)$srv['id']]);
                    if ($rconPass !== '') {
                        ServerQuery::rconSend($host, $port, $rconPass, 'exec ' . $cfgFile, 2.0);
                    }
                    $state['msg_ok'] = 'Start-Config dauerhaft auf "' . $cfgFile . '" gesetzt.';
                } else {
                    $state['msg_err'] = $res['message'];
                }
                self::logAction($db, $app, $request, $srv, 'set_start_cfg', $cfgFile, $res['ok'], $res['message']);
                break;

            case 'agent_read_cfg':
                if (!$canPower) { $state['msg_err'] = 'Config-Editor erst ab Hauptadmin.'; break; }
                $cfgFile = GameserverService::sanitizeCfg($request->postString('cfg_file'));
                if ($cfgFile === '') { $state['msg_err'] = 'Ungültige Config-Datei.'; break; }
                $res = AgentClient::callAgent23((string)$srv['agent_url'], (string)$srv['agent_token'], (string)$srv['slug'], 'read_cfg', ['file' => $cfgFile], $verifySsl, 15);
                if ($res['ok']) {
                    $state['cfg_file'] = $cfgFile;
                    $state['cfg_text'] = (string)($res['data']['content'] ?? '');
                    $state['msg_ok'] = 'Config "' . $cfgFile . '" wurde vom Ubuntu-Server geladen.';
                } else {
                    $state['msg_err'] = $res['message'];
                }
                break;

            case 'agent_save_cfg':
                if (!$canPower) { $state['msg_err'] = 'Config-Editor erst ab Hauptadmin.'; break; }
                $cfgFile = GameserverService::sanitizeCfg($request->postString('cfg_file'));
                $content = $request->postString('cfg_content');
                if ($cfgFile === '') { $state['msg_err'] = 'Ungültige Config-Datei.'; break; }
                $res = AgentClient::callAgent23((string)$srv['agent_url'], (string)$srv['agent_token'], (string)$srv['slug'], 'save_cfg', ['file' => $cfgFile, 'content' => $content], $verifySsl, 20);
                self::logAction($db, $app, $request, $srv, 'save_cfg', $cfgFile, $res['ok'], $res['message']);
                if ($res['ok']) {
                    $state['cfg_file'] = $cfgFile;
                    $state['cfg_text'] = $content;
                    $state['msg_ok'] = 'Config "' . $cfgFile . '" gespeichert (+ automatisches .bak-Backup).';
                } else {
                    $state['msg_err'] = $res['message'];
                }
                break;

            case 'agent_delete_pkg':
                if (!$canPower) { $state['msg_err'] = 'Löschen erst ab Hauptadmin.'; break; }
                $kind = strtolower(trim($request->postString('pkg_kind')));
                $target = trim($request->postString('pkg_target'));
                $res = AgentClient::callAgent23((string)$srv['agent_url'], (string)$srv['agent_token'], (string)$srv['slug'], 'delete_pkg', ['kind' => $kind, 'target_name' => $target], $verifySsl, 25);
                self::logAction($db, $app, $request, $srv, 'delete_pkg', $kind . ':' . $target, $res['ok'], $res['message']);
                if ($res['ok']) { $state['msg_ok'] = $res['message']; } else { $state['msg_err'] = $res['message']; }
                break;

            case 'agent_set_schedule':
                if (!$canPower) { $state['msg_err'] = 'Zeitplan erst ab Hauptadmin.'; break; }
                $enabled = $request->postInt('sched_enabled', 0) === 1;
                $timeStr = trim($request->postString('sched_time', '04:30'));
                if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $timeStr) !== 1) {
                    $timeStr = '04:30';
                }
                $rawDays = $request->post('sched_days', []);
                $validDays = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
                $days = [];
                if (is_array($rawDays)) {
                    foreach ($rawDays as $d) {
                        $d = strtolower(trim((string)$d));
                        if (in_array($d, $validDays, true) && !in_array($d, $days, true)) {
                            $days[] = $d;
                        }
                    }
                }
                if ($days === []) {
                    $days = $validDays;
                }
                $onlyEmpty = $request->postInt('sched_only_empty', 0) === 1;
                $res = AgentClient::callAgent23((string)$srv['agent_url'], (string)$srv['agent_token'], (string)$srv['slug'], 'set_schedule', [
                    'enabled' => $enabled,
                    'time' => $timeStr,
                    'days' => $days,
                    'only_if_empty' => $onlyEmpty,
                ], $verifySsl, 15);
                self::logAction($db, $app, $request, $srv, 'set_schedule', ($enabled ? 'Aktiv ' . $timeStr : 'Deaktiviert'), $res['ok'], $res['message']);
                if ($res['ok']) {
                    $state['msg_ok'] = 'Automatischer Neustart-Zeitplan auf Ubuntu-Server gespeichert.';
                } else {
                    $state['msg_err'] = $res['message'];
                }
                break;
        }

        return $state;
    }

    /**
     * @param array<string, mixed> $ctrlCfg
     * @param array<string, mixed> $postState
     */
    private static function renderWorkspace(
        Request $request,
        App $app,
        bool $isAdmin,
        string $baseUrl,
        array $ctrlCfg,
        bool $canMod,
        bool $canAdmin,
        bool $canPower,
        array $postState
    ): string {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $csrfField = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $urlPrefix = $isAdmin ? '../' : '';

        $sqlWhere = $isAdmin ? '' : 'WHERE is_active = 1';
        $servers = $db->fetchAll('SELECT * FROM ' . $db->table('plug_gsv_control') . ' ' . $sqlWhere . ' ORDER BY sorting ASC, id ASC');

        $selId = (int)($postState['srv_id'] ?? 0);
        $activeSrv = null;
        foreach ($servers as $s) {
            if ((int)$s['id'] === $selId) {
                $activeSrv = $s;
                break;
            }
        }
        if ($activeSrv === null && $servers !== []) {
            $activeSrv = $servers[0];
        }

        $activeTab = (string)($postState['active_tab'] ?? 'live');
        $validTabs = ['live', 'players', 'mods', 'rcon', 'rights'];
        if ($isAdmin && $canPower) {
            $validTabs[] = 'settings';
        }
        if (!in_array($activeTab, $validTabs, true)) {
            $activeTab = 'live';
        }

        // Live UDP Status für Server-Auswahlkarten
        $liveMap = [];
        foreach ($servers as $s) {
            $liveMap[(int)$s['id']] = ServerQuery::query((string)$s['host'], (int)$s['port'], 'quake3', 1.2);
        }

        $curId = is_array($activeSrv) ? (int)$activeSrv['id'] : 0;
        $curLive = $liveMap[$curId] ?? ServerQuery::offlineResult();
        $rconReady = is_array($activeSrv) && trim((string)$activeSrv['rcon_pass']) !== '';

        // RCON Status für Spieler-Tab oder RCON-Konsole
        $rconPlayers = [];
        $rconStatusRaw = '';
        if (is_array($activeSrv) && $curLive['online'] && $rconReady && ($activeTab === 'players' || $activeTab === 'rcon')) {
            $stRes = ServerQuery::rconSend((string)$activeSrv['host'], (int)$activeSrv['port'], (string)$activeSrv['rcon_pass'], 'status', 1.8);
            if ($stRes['ok']) {
                $rconStatusRaw = $stRes['output'];
                $parsed = ServerQuery::parseRconStatus($rconStatusRaw);
                $rconPlayers = $parsed['players'];
            }
        }

        // Ubuntu-Agent Status (für Live & Mods)
        $agentConfigured = is_array($activeSrv) && trim((string)$activeSrv['agent_url']) !== '' && trim((string)$activeSrv['agent_token']) !== '';
        $agentStatus = ['ok' => false, 'data' => []];
        if (is_array($activeSrv) && $agentConfigured && ($activeTab === 'live' || $activeTab === 'mods')) {
            $agentStatus = AgentClient::callAgent23(
                (string)$activeSrv['agent_url'],
                (string)$activeSrv['agent_token'],
                (string)$activeSrv['slug'],
                'status',
                [],
                !empty($activeSrv['agent_verify_ssl']),
                5
            );
        }

        // Maps, Configs & Mods zusammenführen
        $mapsList = is_array($activeSrv) ? GameserverService::parseLines((string)$activeSrv['maps_text']) : [];
        if ($mapsList === [] && is_array($activeSrv)) {
            $mapsList = GameserverService::defaultMaps((string)$activeSrv['game']);
        }
        if (!empty($agentStatus['data']['maps']) && is_array($agentStatus['data']['maps'])) {
            foreach ($agentStatus['data']['maps'] as $am) {
                $am = GameserverService::sanitizeMap((string)$am);
                if ($am !== '' && !in_array($am, $mapsList, true)) {
                    $mapsList[] = $am;
                }
            }
        }
        sort($mapsList);

        $cfgsList = is_array($activeSrv) ? GameserverService::parseLines((string)$activeSrv['configs_text']) : [];
        if (!empty($agentStatus['data']['configs']) && is_array($agentStatus['data']['configs'])) {
            foreach ($agentStatus['data']['configs'] as $ac) {
                $ac = GameserverService::sanitizeCfg((string)$ac);
                if ($ac !== '' && !in_array($ac, $cfgsList, true)) {
                    $cfgsList[] = $ac;
                }
            }
        }
        sort($cfgsList);

        $modsList = ['vanilla'];
        if (!empty($agentStatus['data']['mods']) && is_array($agentStatus['data']['mods'])) {
            foreach ($agentStatus['data']['mods'] as $md) {
                $md = GameserverService::sanitizeMod((string)$md);
                if ($md !== '' && !in_array($md, $modsList, true)) {
                    $modsList[] = $md;
                }
            }
        }
        $curMod = trim((string)($curLive['fs_game'] ?: ($agentStatus['data']['active_mod'] ?? '')));
        if ($curMod === '') {
            $curMod = 'vanilla';
        } elseif (!in_array($curMod, $modsList, true)) {
            $modsList[] = $curMod;
        }

        $siteName = strtoupper($app->config()->getString('site_name', 'MYNEXTCMS'));
        $heroTitle = is_array($activeSrv)
            ? ($e($activeSrv['name']) . ' (Port ' . (int)$activeSrv['port'] . ')')
            : 'CoD Server-Control 2.3';

        $onlinePill = $curLive['online']
            ? '<span class="mnc-gsv-pill is-white"><span class="mnc-gsv-dot"></span> Online' . ($rconReady ? ' &middot; RCON bereit' : '') . '</span>'
            : '<span class="mnc-gsv-pill is-err"><span class="mnc-gsv-dot"></span> Offline</span>';
        $agentPill = $agentConfigured
            ? ($agentStatus['ok']
                ? '<span class="mnc-gsv-pill is-white"><span class="mnc-gsv-dot"></span> Ubuntu-Agent OK</span>'
                : '<span class="mnc-gsv-pill is-std">Agent konfiguriert</span>')
            : '<span class="mnc-gsv-pill is-std">Agent optional</span>';

        $h = GameserverService::sharedCss() . '<div class="mnc-gsv-shell">';
        $h .= '<div class="mnc-gsv-hero">'
            . '<div><div class="mnc-gsv-kicker">' . $e($siteName) . ' &bull; CoD SERVER-CONTROL 2.3</div><h2>' . $heroTitle . '</h2></div>'
            . '<div class="mnc-gsv-hero-act">' . $onlinePill . $agentPill
            . (!$isAdmin ? '<a class="mnc-gsv-hbtn" href="index.php?route=servers">&larr; Gameserver</a>' : '<a class="mnc-gsv-hbtn" href="index.php?route=gameservers">GSV Server-Liste</a>')
            . '</div></div>';

        // Server-Auswahlkarten
        if ($servers !== []) {
            $h .= '<div class="mnc-gctrl-srvbar">';
            foreach ($servers as $s) {
                $sid = (int)$s['id'];
                $sl = $liveMap[$sid] ?? ServerQuery::offlineResult();
                $isAct = ($sid === $curId);
                $gLbl = (string)$s['game'] === 'cod2' ? 'CoD 2' : 'CoD 4 MW';
                $subExtra = $sl['online'] && $sl['map'] !== ''
                    ? (' &middot; <strong>' . $e($sl['map']) . '</strong>' . ($sl['gametype'] !== '' ? ' (' . $e($sl['gametype']) . ')' : ''))
                    : '';
                $pCls = $sl['online'] ? 'is-ok' : 'is-err';
                $pTxt = $sl['online'] ? ($sl['players'] . ' / ' . $sl['max_players']) : 'Offline';
                $h .= '<a class="mnc-gctrl-pick' . ($isAct ? ' is-active' : '') . '" href="' . $baseUrl . '&amp;srv=' . $sid . '&amp;tab=' . $e($activeTab) . '">'
                    . '<div><div style="font-weight:700;">' . $e($s['name']) . '</div>'
                    . '<div style="font-size:11.5px;margin-top:3px;"><span class="mnc-gsv-mono">' . $e($s['host'] . ':' . (int)$s['port']) . '</span> &middot; ' . $gLbl . $subExtra . '</div></div>'
                    . '<span class="mnc-gsv-pill ' . $pCls . '"><span class="mnc-gsv-dot"></span> ' . $pTxt . '</span></a>';
            }
            $h .= '</div>';
        }

        // Tabs + Power-Buttons
        $tabLabels = [
            'live' => 'Live & Steuerung',
            'players' => 'Spieler & Banns',
            'mods' => 'Mods & Configs',
            'rcon' => 'RCON-Konsole',
            'rights' => 'Rechte & Logbuch',
        ];
        if ($isAdmin && $canPower) {
            $tabLabels['settings'] = 'Server & Agent einrichten';
        }

        $h .= '<div class="mnc-gctrl-strip"><div class="mnc-gctrl-tabs">';
        foreach ($tabLabels as $tk => $tl) {
            $h .= '<a class="mnc-gctrl-tab' . ($activeTab === $tk ? ' is-active' : '') . '" href="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=' . $tk . '">' . $e($tl) . '</a>';
        }
        $h .= '</div>';

        if (is_array($activeSrv) && ($canAdmin || $canPower)) {
            $h .= '<div class="mnc-gctrl-power">';
            if ($canPower) {
                $h .= '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=' . $e($activeTab) . '" style="display:inline;">' . $csrfField
                    . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="' . $e($activeTab) . '"><input type="hidden" name="gsvctrl_action" value="agent_start">'
                    . '<button type="submit" class="mnc-gctrl-pbtn is-start">' . GameserverService::svgIcon('play', 12) . ' Hochfahren</button></form>';
            }
            if ($canAdmin) {
                $h .= '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=' . $e($activeTab) . '" style="display:inline;" onsubmit="return confirm(\'Diesen Gameserver jetzt sauber neu starten?\');">' . $csrfField
                    . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="' . $e($activeTab) . '"><input type="hidden" name="gsvctrl_action" value="agent_restart">'
                    . '<button type="submit" class="mnc-gctrl-pbtn is-restart">' . GameserverService::svgIcon('refresh', 12) . ' Neustarten</button></form>';
            }
            if ($canPower) {
                $h .= '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=' . $e($activeTab) . '" style="display:inline;" onsubmit="return confirm(\'Diesen Gameserver wirklich herunterfahren?\');">' . $csrfField
                    . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="' . $e($activeTab) . '"><input type="hidden" name="gsvctrl_action" value="agent_stop">'
                    . '<button type="submit" class="mnc-gctrl-pbtn is-stop">' . GameserverService::svgIcon('stop', 12) . ' Runterfahren</button></form>';
            }
            $h .= '</div>';
        }
        $h .= '</div>';

        // Meldungen
        if ((string)($postState['msg_ok'] ?? '') !== '') {
            $h .= '<div class="mnc-flash mnc-flash-success">' . $e($postState['msg_ok']) . '</div>';
        }
        if ((string)($postState['msg_err'] ?? '') !== '') {
            $h .= '<div class="mnc-flash mnc-flash-danger">' . $e($postState['msg_err']) . '</div>';
        }

        // Tab-Inhalte
        if ($activeTab === 'live' && is_array($activeSrv)) {
            $h .= self::renderTabLive($activeSrv, $curLive, $curMod, $mapsList, $cfgsList, $agentConfigured, $agentStatus, $baseUrl, $csrfField, $ctrlCfg, $canAdmin, $canPower, $urlPrefix);
        } elseif ($activeTab === 'players' && is_array($activeSrv)) {
            $h .= self::renderTabPlayers($activeSrv, $curLive, $rconPlayers, $rconReady, $baseUrl, $csrfField, $canAdmin);
        } elseif ($activeTab === 'mods' && is_array($activeSrv)) {
            $h .= self::renderTabMods($activeSrv, $curMod, $modsList, $cfgsList, $agentStatus, $baseUrl, $csrfField, $ctrlCfg, $canPower, $postState);
        } elseif ($activeTab === 'rcon' && is_array($activeSrv)) {
            $h .= self::renderTabRcon($activeSrv, $rconStatusRaw, $postState, $baseUrl, $csrfField, $ctrlCfg, $canAdmin);
        } elseif ($activeTab === 'rights') {
            $h .= self::renderTabRights($db, $app, $ctrlCfg);
        } elseif ($activeTab === 'settings' && $isAdmin && $canPower) {
            $h .= self::renderTabSettings($request, $servers, $curId, $baseUrl, $csrfField, $ctrlCfg);
        } elseif ($servers === []) {
            $h .= '<div class="mnc-card"><p class="mnc-muted" style="margin:0;">Noch kein CoD-Steuerungsserver unter <code>plug_gsv_control</code> eingerichtet.'
                . ($isAdmin && $canPower ? ' <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="' . $baseUrl . '&amp;tab=settings&amp;edit_srv=-1" style="margin-left:8px;">+ Server einrichten</a>' : '')
                . '</p></div>';
        }

        // Audit-Log-Vorschau für Test #48 & Transparenz im ACP (falls noch keine Control-Server oder auf Hauptansicht)
        if ($isAdmin && $activeTab !== 'rights') {
            $recentLogs = $db->fetchAll(
                'SELECT l.*, s.name AS gsv_name FROM ' . $db->table('plug_gameserver_logs') . ' l '
                . 'LEFT JOIN ' . $db->table('plug_gameservers') . ' s ON s.id = l.server_id '
                . 'ORDER BY l.created_at DESC, l.id DESC LIMIT 5'
            );
            if ($recentLogs !== []) {
                $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Letzte Protokoll-Aktivitäten</span><a class="mnc-btn mnc-btn-sm" href="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=rights">Vollständiges Logbuch &rarr;</a></div>'
                    . '<table class="mnc-table"><thead><tr><th>Zeit</th><th>Benutzer</th><th>Server</th><th>Aktion</th><th>Status</th></tr></thead><tbody>';
                foreach ($recentLogs as $lg) {
                    $srvLabel = (string)($lg['server_label'] ?: ($lg['gsv_name'] ?: ('#' . (int)$lg['server_id'])));
                    $detail = trim((string)$lg['action'] . ((string)$lg['command_text'] !== '' ? (': ' . (string)$lg['command_text']) : ''));
                    $h .= '<tr><td>' . date('d.m. H:i', (int)$lg['created_at']) . '</td>'
                        . '<td><strong>' . $e($lg['username']) . '</strong></td>'
                        . '<td>' . $e($srvLabel) . '</td>'
                        . '<td><code>' . $e($detail) . '</code></td>'
                        . '<td><span class="mnc-gsv-pill ' . (!empty($lg['ok']) ? 'is-ok' : 'is-err') . '">' . (!empty($lg['ok']) ? 'OK' : 'Fehler') . '</span></td></tr>';
                }
                $h .= '</tbody></table></div>';
            }
        }

        $h .= '</div>';
        return $h;
    }

    /**
     * @param array<string, mixed> $srv
     * @param array<string, mixed> $curLive
     * @param list<string> $mapsList
     * @param list<string> $cfgsList
     * @param array<string, mixed> $agentStatus
     * @param array<string, mixed> $ctrlCfg
     */
    private static function renderTabLive(
        array $srv,
        array $curLive,
        string $curMod,
        array $mapsList,
        array $cfgsList,
        bool $agentConfigured,
        array $agentStatus,
        string $baseUrl,
        string $csrfField,
        array $ctrlCfg,
        bool $canAdmin,
        bool $canPower,
        string $urlPrefix
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);
        $curId = (int)$srv['id'];
        $gtCode = strtolower(trim((string)($curLive['gametype'] ?? '')));
        $gtDisplay = $curLive['online']
            ? (ServerQuery::gametypeLabel($gtCode) . ($gtCode !== '' ? (' (' . $gtCode . ')') : ''))
            : 'Offline';
        $mapCode = (string)($curLive['map'] ?? '');
        $mapHtml = GameserverService::renderMapPreview((string)$srv['game'], $mapCode, 220, 145, $urlPrefix);

        // 1:1 Layout wie 09-30-05: kompakte Map-Kachel links + 2x2 KPI-Karten rechts!
        $h = '<div class="mnc-gctrl-livegrid">'
            . '<div class="mnc-gctrl-mapshot">' . $mapHtml . '<span class="mnc-gctrl-mapcap">' . $e($mapCode !== '' ? $mapCode : 'Offline') . '</span></div>'
            . '<div class="mnc-gctrl-kpi2x2">'
            . '<div class="mnc-gsv-kpi is-ok"><div class="mnc-gsv-kpi-v" style="font-size:1.0rem;">' . $e($gtDisplay) . '</div><div class="mnc-gsv-kpi-l">Aktueller Spielmodus</div></div>'
            . '<div class="mnc-gsv-kpi"><div class="mnc-gsv-kpi-v">' . ($curLive['online'] ? ((int)$curLive['players'] . ' / ' . (int)$curLive['max_players']) : '0 / &ndash;') . '</div><div class="mnc-gsv-kpi-l">Spieler aktiv</div></div>'
            . '<div class="mnc-gsv-kpi is-warn"><div class="mnc-gsv-kpi-v" style="font-size:1.0rem;">' . $e($curMod) . '</div><div class="mnc-gsv-kpi-l">Aktiver Mod</div></div>'
            . '<div class="mnc-gsv-kpi"><div class="mnc-gsv-kpi-v" style="font-size:1.0rem;">' . (!empty($curLive['password']) ? 'Geschützt' : 'Offen') . '</div><div class="mnc-gsv-kpi-l">Server-Passwort</div></div>'
            . '</div></div>';

        // 2-Spalten-Zeile: Map-Wechsel | Config, Modus & Passwort
        $mapOpts = '';
        foreach ($mapsList as $mp) {
            $sel = strtolower($mp) === strtolower((string)($curLive['map'] ?? '')) ? ' selected' : '';
            $mapOpts .= '<option value="' . $e($mp) . '"' . $sel . '>' . $e($mp) . '</option>';
        }
        $modRoleLbl = GameserverService::ROLE_LABELS[$ctrlCfg['perm_mod']] ?? 'Moderator';
        $admRoleLbl = GameserverService::ROLE_LABELS[$ctrlCfg['perm_admin']] ?? 'Administrator';
        $pwrRoleLbl = GameserverService::ROLE_LABELS[$ctrlCfg['perm_power']] ?? 'Hauptadministrator';

        $h .= '<div class="mnc-gctrl-cols">'
            . '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Map-Wechsel &amp; Runden-Steuerung (RCON)</span><span class="mnc-gsv-pill is-std">Ab ' . $e($modRoleLbl) . '</span></div>'
            . '<div class="mnc-gctrl-pbody">'
            . '<form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live">' . $csrfField
            . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="map_change">'
            . '<select name="map_name" style="flex:1;min-width:120px;">' . $mapOpts . '</select>'
            . '<button type="submit" class="mnc-gctrl-btn-prim">Map wechseln</button></form>'
            . '<div class="mnc-gctrl-row">'
            . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live" style="display:inline;">' . $csrfField . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="fast_restart"><button type="submit" class="mnc-gctrl-btn-sec">Fast-Restart</button></form>'
            . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live" style="display:inline;">' . $csrfField . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="map_restart"><button type="submit" class="mnc-gctrl-btn-sec">Map-Restart</button></form>'
            . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live" style="display:inline;">' . $csrfField . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="map_rotate"><button type="submit" class="mnc-gctrl-btn-sec">Nächste Map</button></form>'
            . '</div></div></div>';

        // Config-Profil, Modus & Clanwar-Passwort
        $savedCfg = GameserverService::sanitizeCfg((string)($srv['active_cfg'] ?? ''));
        $agentStartCfg = GameserverService::sanitizeCfg((string)($agentStatus['data']['start_cfg'] ?? ''));
        if ($agentStartCfg !== '' && !in_array($agentStartCfg, $cfgsList, true)) {
            $cfgsList[] = $agentStartCfg;
            sort($cfgsList);
        }
        $defaultStartCfg = $agentStartCfg !== '' ? $agentStartCfg : ($savedCfg !== '' ? $savedCfg : ($cfgsList[0] ?? ''));
        $activeCfg = $savedCfg !== '' ? $savedCfg : $defaultStartCfg;

        $cfgOpts = '';
        foreach ($cfgsList as $cf) {
            $isSel = $activeCfg !== '' && strtolower($cf) === strtolower($activeCfg);
            $isStart = $defaultStartCfg !== '' && strtolower($cf) === strtolower($defaultStartCfg);
            $sfx = ($isSel && $isStart) ? ' (aktiv / Start)' : ($isSel ? ' (aktiv)' : ($isStart ? ' (Start)' : ''));
            $cfgOpts .= '<option value="' . $e($cf) . '"' . ($isSel ? ' selected' : '') . '>' . $e($cf . $sfx) . '</option>';
        }
        $cfgPill = $activeCfg !== ''
            ? '<span class="mnc-gsv-pill is-ok"><span class="mnc-gsv-dot"></span> Start-Config: ' . $e($activeCfg) . '</span>'
            : '<span class="mnc-gsv-pill is-std">Ab ' . $e($admRoleLbl) . '</span>';

        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Config-Profil, Modus &amp; Clanwar-Passwort</span>' . $cfgPill . '</div><div class="mnc-gctrl-pbody">';
        if ($canAdmin) {
            $startBtn = ($canPower && $agentConfigured)
                ? '<button type="submit" name="gsvctrl_action" value="agent_set_start_cfg" class="mnc-gctrl-btn-sec" onclick="return confirm(\'Die gewählte Config dauerhaft als Start-Config setzen?\');">Als Start-Config</button>'
                : '';
            $h .= '<form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live">'
                . '<select name="cfg_name" style="flex:1;min-width:120px;">' . $cfgOpts . '</select>'
                . '<button type="submit" name="gsvctrl_action" value="exec_cfg" class="mnc-gctrl-btn-prim">Config laden (+ Reload)</button>' . $startBtn . '</form>';
            if ($defaultStartCfg !== '') {
                $h .= '<div class="mnc-muted" style="font-size:11px;margin-top:-4px;">Start-Config (nach Neustart): <strong>' . $e($defaultStartCfg) . '</strong></div>';
            }

            $gtChoices = (string)$srv['game'] === 'cod2'
                ? ['tdm' => 'Team Deathmatch (tdm)', 'dm' => 'Deathmatch (dm)', 'sd' => 'Search & Destroy (sd)', 'ctf' => 'Capture the Flag (ctf)', 'hq' => 'Headquarters (hq)']
                : ['war' => 'Team Deathmatch (war)', 'dm' => 'Deathmatch (dm)', 'sd' => 'Search & Destroy (sd)', 'dom' => 'Domination (dom)', 'sab' => 'Sabotage (sab)', 'koth' => 'Headquarters (koth)', 'gg' => 'GunGame (gg)'];
            $gtOpts = '';
            foreach ($gtChoices as $gk => $gl) {
                $gtOpts .= '<option value="' . $gk . '"' . (strtolower((string)$curLive['gametype']) === $gk ? ' selected' : '') . '>' . $e($gl) . '</option>';
            }
            $h .= '<form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="set_gametype">'
                . '<select name="gametype" style="flex:1;min-width:120px;">' . $gtOpts . '</select>'
                . '<button type="submit" class="mnc-gctrl-btn-sec">Modus setzen (+ Restart)</button></form>';

            $h .= '<form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="set_password">'
                . '<input type="text" name="server_password" placeholder="Neues Clanwar-Passwort..." style="flex:1;min-width:120px;">'
                . '<button type="submit" class="mnc-gctrl-btn-prim">Setzen</button>'
                . '<button type="submit" name="clear_password" value="1" class="mnc-gctrl-btn-sec">Öffnen</button></form>';
        } else {
            $h .= '<div class="mnc-muted" style="font-size:12px;">Config-Wechsel &amp; Passwort-Steuerung erst ab <strong>' . $e($admRoleLbl) . '</strong>.</div>';
        }
        $h .= '</div></div></div>';

        // Vollbreit: Admin-Nachricht (say)
        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Admin-Nachricht an alle Spieler (RCON say)</span><span class="mnc-gsv-pill is-std">In-Game Chat</span></div>'
            . '<div class="mnc-gctrl-pbody"><form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live">' . $csrfField
            . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="say">'
            . '<input type="text" name="say_text" placeholder="Nachricht im In-Game-Chat senden (z. B. ^2Willkommen bei my.Next Gaming!)" style="flex:1;">'
            . '<button type="submit" class="mnc-gctrl-btn-prim">An Server senden</button></form></div></div>';

        // Vollbreit: Automatischer Neustart (Zeitplan auf Ubuntu-Server)
        $sched = (!empty($agentStatus['data']['schedule']) && is_array($agentStatus['data']['schedule']))
            ? $agentStatus['data']['schedule']
            : ['enabled' => false, 'time' => '04:30', 'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'], 'only_if_empty' => true, 'last_run' => '', 'last_status' => ''];
        $schedOn = !empty($sched['enabled']);
        $schedTime = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($sched['time'] ?? '')) === 1 ? (string)$sched['time'] : '04:30';
        $schedDays = is_array($sched['days'] ?? null) && $sched['days'] !== [] ? $sched['days'] : ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
        $schedEmpty = !isset($sched['only_if_empty']) || !empty($sched['only_if_empty']);
        $srvTimeStr = trim((string)($agentStatus['data']['server_time'] ?? ''));

        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Automatischer Neustart (Zeitplan auf Ubuntu-Server)</span>'
            . '<div style="display:flex;gap:6px;flex-wrap:wrap;">'
            . ($srvTimeStr !== '' ? '<span class="mnc-gsv-pill is-std">Serverzeit: ' . $e($srvTimeStr) . '</span>' : '')
            . ($schedOn ? '<span class="mnc-gsv-pill is-ok"><span class="mnc-gsv-dot"></span> Aktiv (' . $e($schedTime) . ' Uhr)</span>' : '<span class="mnc-gsv-pill is-std">Deaktiviert</span>')
            . '</div></div><div class="mnc-gctrl-pbody">';

        if ($canPower && $agentConfigured) {
            $dayMap = ['mon' => 'Mo', 'tue' => 'Di', 'wed' => 'Mi', 'thu' => 'Do', 'fri' => 'Fr', 'sat' => 'Sa', 'sun' => 'So'];
            $daysHtml = '<div class="mnc-gctrl-days">';
            foreach ($dayMap as $dk => $dl) {
                $chk = in_array($dk, $schedDays, true) ? ' checked' : '';
                $daysHtml .= '<label class="mnc-gctrl-day"><input type="checkbox" name="sched_days[]" value="' . $dk . '"' . $chk . '><span>' . $dl . '</span></label>';
            }
            $daysHtml .= '</div>';

            $h .= '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=live" style="display:flex;flex-direction:column;gap:10px;">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="live"><input type="hidden" name="gsvctrl_action" value="agent_set_schedule">'
                . '<div class="mnc-gctrl-row" style="justify-content:space-between;">'
                . '<label class="mnc-check"><input type="checkbox" name="sched_enabled" value="1"' . ($schedOn ? ' checked' : '') . '> <strong>Automatischen Neustart aktivieren</strong></label>'
                . '<label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;">Uhrzeit: <input type="time" name="sched_time" value="' . $e($schedTime) . '" required style="width:110px;"></label>'
                . '</div>'
                . '<div class="mnc-gctrl-row" style="justify-content:space-between;">'
                . '<div><div class="mnc-muted" style="font-size:11px;margin-bottom:4px;">Wochentage</div>' . $daysHtml . '</div>'
                . '<label class="mnc-check"><input type="checkbox" name="sched_only_empty" value="1"' . ($schedEmpty ? ' checked' : '') . '> <strong>Spieler-Schutz:</strong> Nur neu starten, wenn 0 Spieler aktiv sind</label>'
                . '</div>'
                . '<div class="mnc-gctrl-row" style="justify-content:space-between;">'
                . '<span class="mnc-muted" style="font-size:11.5px;">'
                . (!empty($sched['last_run']) ? ('Letzter Lauf: <strong>' . $e((string)$sched['last_run']) . '</strong> &ndash; ' . $e((string)($sched['last_status'] ?? 'OK'))) : 'Läuft 24/7 direkt über den Ubuntu-Agent (Tipp: CoD4 &amp; CoD2 um 5 Min. versetzt einstellen).')
                . '</span><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Zeitplan speichern</button></div></form>';
        } else {
            $h .= '<div class="mnc-muted" style="font-size:12px;">'
                . ($schedOn ? ('Aktiver Zeitplan: <strong>' . $e($schedTime) . ' Uhr</strong>. ') : 'Kein automatischer Neustart aktiv. ')
                . 'Änderungen ab <strong>' . $e($pwrRoleLbl) . '</strong>.</div>';
        }
        $h .= '</div></div>';
        return $h;
    }

    /**
     * @param array<string, mixed> $srv
     * @param array<string, mixed> $curLive
     * @param list<array<string, mixed>> $rconPlayers
     */
    private static function renderTabPlayers(
        array $srv,
        array $curLive,
        array $rconPlayers,
        bool $rconReady,
        string $baseUrl,
        string $csrfField,
        bool $canAdmin
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);
        $curId = (int)$srv['id'];

        $h = '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Aktive Spieler (Live via RCON status)</span>'
            . '<a class="mnc-btn mnc-btn-sm" href="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=players">Aktualisieren</a></div>'
            . '<table class="mnc-table"><thead><tr><th>Slot</th><th>Spielername</th><th>Score</th><th>Ping</th>'
            . ($canAdmin ? '<th>GUID / IP</th>' : '') . '<th>Aktionen</th></tr></thead><tbody>';

        if ($rconPlayers !== []) {
            foreach ($rconPlayers as $pl) {
                $slot = (int)$pl['slot'];
                $pName = $e($pl['name']);
                $h .= '<tr><td><strong>#' . $slot . '</strong></td><td><strong>' . $pName . '</strong></td><td>' . (int)$pl['score'] . '</td><td>' . $e($pl['ping']) . ' ms</td>';
                if ($canAdmin) {
                    $h .= '<td><span class="mnc-gsv-mono">' . $e(($pl['guid'] ?: $pl['address'])) . '</span></td>';
                }
                $h .= '<td style="white-space:nowrap;">'
                    . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=players" style="display:inline;" onsubmit="return confirm(\'Spieler wirklich kicken?\');">' . $csrfField
                    . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="players"><input type="hidden" name="gsvctrl_action" value="kick">'
                    . '<input type="hidden" name="player_slot" value="' . $slot . '"><input type="hidden" name="player_name" value="' . $pName . '">'
                    . '<button type="submit" class="mnc-btn mnc-btn-sm">Kick</button></form> ';
                if ($canAdmin) {
                    $h .= '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=players" style="display:inline;" onsubmit="return confirm(\'Spieler temporär bannen?\');">' . $csrfField
                        . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="players"><input type="hidden" name="gsvctrl_action" value="tempban">'
                        . '<input type="hidden" name="player_slot" value="' . $slot . '"><input type="hidden" name="player_name" value="' . $pName . '">'
                        . '<button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Temp-Ban</button></form> '
                        . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=players" style="display:inline;" onsubmit="return confirm(\'Spieler PERMANENT bannen?\');">' . $csrfField
                        . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="players"><input type="hidden" name="gsvctrl_action" value="permban">'
                        . '<input type="hidden" name="player_slot" value="' . $slot . '"><input type="hidden" name="player_name" value="' . $pName . '">'
                        . '<button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Perm-Ban</button></form>';
                }
                $h .= '</td></tr>';
            }
        } elseif (!empty($curLive['player_list']) && is_array($curLive['player_list'])) {
            foreach ($curLive['player_list'] as $pl) {
                $h .= '<tr><td>&ndash;</td><td><strong>' . $e($pl['name']) . '</strong></td><td>' . (int)$pl['score'] . '</td><td>' . (int)$pl['ping'] . ' ms</td>'
                    . ($canAdmin ? '<td>&ndash;</td>' : '') . '<td class="mnc-muted" style="font-size:11.5px;">RCON-Passwort im ACP hinterlegen für Kick/Ban</td></tr>';
            }
        } else {
            $cols = $canAdmin ? 6 : 5;
            $h .= '<tr><td colspan="' . $cols . '" class="mnc-muted" style="text-align:center;padding:16px;">Aktuell keine Spieler auf dem Server' . (!$rconReady ? ' (RCON-Passwort noch nicht hinterlegt).' : '.') . '</td></tr>';
        }
        $h .= '</tbody></table></div>';

        if ($canAdmin) {
            $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Spieler entbannen (RCON unbanuser)</span><span class="mnc-gsv-pill is-std">Ab Admin</span></div>'
                . '<div class="mnc-gctrl-pbody"><form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=players">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="players"><input type="hidden" name="gsvctrl_action" value="unban">'
                . '<input type="text" name="unban_target" placeholder="Spielername oder GUID zum Entbannen..." style="flex:1;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Entbannen</button></form></div></div>';
        }

        return $h;
    }

    /**
     * @param array<string, mixed> $srv
     * @param list<string> $modsList
     * @param list<string> $cfgsList
     * @param array<string, mixed> $agentStatus
     * @param array<string, mixed> $ctrlCfg
     * @param array<string, mixed> $postState
     */
    private static function renderTabMods(
        array $srv,
        string $curMod,
        array $modsList,
        array $cfgsList,
        array $agentStatus,
        string $baseUrl,
        string $csrfField,
        array $ctrlCfg,
        bool $canPower,
        array $postState
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);
        $curId = (int)$srv['id'];
        $pwrLbl = GameserverService::ROLE_LABELS[$ctrlCfg['perm_power']] ?? 'Hauptadministrator';

        $h = '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Mod-Wechsel (Ubuntu LinuxGSM-Agent &rarr; +set fs_game + Neustart)</span><span class="mnc-gsv-pill is-std">Ab ' . $e($pwrLbl) . '</span></div><div class="mnc-gctrl-pbody">';
        if ($canPower) {
            $mOpts = '';
            foreach ($modsList as $md) {
                $lbl = $md === 'vanilla' ? 'Vanilla (kein Mod)' : $md;
                $mOpts .= '<option value="' . $e($md) . '"' . (strtolower($md) === strtolower($curMod) ? ' selected' : '') . '>' . $e($lbl) . '</option>';
            }
            $h .= '<form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=mods" onsubmit="return confirm(\'Mod umstellen und den Gameserver neu starten?\');">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="mods"><input type="hidden" name="gsvctrl_action" value="agent_set_mod">'
                . '<select name="mod_name" style="flex:1;">' . $mOpts . '</select>'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Mod aktivieren &amp; neu starten</button></form>'
                . '<div class="mnc-muted" style="font-size:11.5px;">Aktiver Mod: <strong>' . $e($curMod) . '</strong> &middot; Der Ubuntu-Agent sichert die LGSM-Config automatisch (<code>.bak</code>) und startet den Server neu.</div>';
        } else {
            $h .= '<div class="mnc-muted">Nur für <strong>' . $e($pwrLbl) . '</strong> freigeschaltet.</div>';
        }
        $h .= '</div></div>';

        // Upload-Panel (1-MB-Chunked-Upload bis 120 MB)
        $diskFreeMb = (int)($agentStatus['data']['disk_free_mb'] ?? 0);
        $diskBadge = $diskFreeMb > 0
            ? '<span class="mnc-gsv-pill is-ok">SSD frei: ' . number_format($diskFreeMb / 1024, 2, ',', '.') . ' GB</span>'
            : '<span class="mnc-gsv-pill is-std">Ab ' . $e($pwrLbl) . '</span>';

        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Mod, Custom-Map oder Config auf Ubuntu-Server hochladen (.zip / .ff / .iwd / .cfg)</span>' . $diskBadge . '</div><div class="mnc-gctrl-pbody">';
        if ($canPower) {
            $csrfTok = Security::csrfToken();
            $h .= '<div id="mncGctrlUpBox" data-endpoint="' . $e($baseUrl . '&srv=' . $curId . '&tab=mods') . '" data-srvid="' . $curId . '" data-csrf="' . $e($csrfTok) . '" class="mnc-gctrl-cols">'
                . '<label class="mnc-field"><span>Paket-Typ</span><select id="mncGctrlUpKind"><option value="mod">Mod &rarr; mods/&lt;name&gt;/</option><option value="map">Custom-Map &rarr; usermaps/&lt;name&gt;/</option><option value="cfg">Config-Datei &rarr; main/&lt;name&gt;.cfg</option></select></label>'
                . '<label class="mnc-field"><span>Ziel-Ordner / Name</span><input type="text" id="mncGctrlUpTarget" maxlength="48" placeholder="z. B. promodlive204 oder mp_pow_rld"></label>'
                . '<label class="mnc-field"><span>Datei auswählen (ZIP bis 120 MB)</span><input type="file" id="mncGctrlUpFile" accept=".zip,.ff,.iwd,.cfg,.arena,.txt"></label>'
                . '<div style="display:flex;align-items:flex-end;"><button type="button" id="mncGctrlUpBtn" class="mnc-btn mnc-btn-primary" style="width:100%;">' . GameserverService::svgIcon('upload', 14) . ' Hochladen &amp; installieren</button></div>'
                . '</div>'
                . '<div id="mncGctrlUpProg" style="display:none;"><div class="mnc-gsv-pbar-tr" style="height:10px;"><div id="mncGctrlUpBar" class="mnc-gsv-pbar-fi" style="width:0%;"></div></div><div id="mncGctrlUpTxt" class="mnc-muted" style="font-size:11.5px;margin-top:4px;">Vorbereitung...</div></div>'
                . '<div id="mncGctrlUpRes"></div>';

            $srvMods = array_values(array_filter($modsList, static fn(string $m): bool => $m !== 'vanilla'));
            $srvMaps = (!empty($agentStatus['data']['maps']) && is_array($agentStatus['data']['maps'])) ? $agentStatus['data']['maps'] : [];
            if ($srvMods !== []) {
                $h .= '<div style="font-size:11.5px;font-weight:700;">Installierte Mods:</div><div class="mnc-gctrl-pkglist">';
                foreach ($srvMods as $sm) {
                    $isCur = strtolower($sm) === strtolower($curMod);
                    $h .= '<span class="mnc-gctrl-pkgchip' . ($isCur ? ' is-active' : '') . '">' . $e($sm . ($isCur ? ' (aktiv)' : ''));
                    if (!$isCur) {
                        $h .= '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=mods" style="display:inline;" onsubmit="return confirm(\'Mod wirklich vom Ubuntu-Server löschen?\');">' . $csrfField
                            . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="mods"><input type="hidden" name="gsvctrl_action" value="agent_delete_pkg">'
                            . '<input type="hidden" name="pkg_kind" value="mod"><input type="hidden" name="pkg_target" value="' . $e($sm) . '">'
                            . '<button type="submit" style="border:0;background:transparent;color:#dc2626;cursor:pointer;font-weight:700;" title="Entfernen">&times;</button></form>';
                    }
                    $h .= '</span>';
                }
                $h .= '</div>';
            }
            if ($srvMaps !== []) {
                $h .= '<div style="font-size:11.5px;font-weight:700;">Installierte Custom-Maps (usermaps/):</div><div class="mnc-gctrl-pkglist">';
                foreach ($srvMaps as $um) {
                    $umStr = (string)$um;
                    $h .= '<span class="mnc-gctrl-pkgchip">' . $e($umStr)
                        . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=mods" style="display:inline;" onsubmit="return confirm(\'Custom-Map wirklich löschen?\');">' . $csrfField
                        . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="mods"><input type="hidden" name="gsvctrl_action" value="agent_delete_pkg">'
                        . '<input type="hidden" name="pkg_kind" value="map"><input type="hidden" name="pkg_target" value="' . $e($umStr) . '">'
                        . '<button type="submit" style="border:0;background:transparent;color:#dc2626;cursor:pointer;font-weight:700;" title="Entfernen">&times;</button></form></span>';
                }
                $h .= '</div>';
            }

            $csrfFieldName = Security::CSRF_FIELD;
            $h .= '<script>(function(){var box=document.getElementById("mncGctrlUpBox");if(!box)return;'
                . 'var fEl=document.getElementById("mncGctrlUpFile"),kEl=document.getElementById("mncGctrlUpKind"),tEl=document.getElementById("mncGctrlUpTarget"),btn=document.getElementById("mncGctrlUpBtn");'
                . 'var pWrap=document.getElementById("mncGctrlUpProg"),pBar=document.getElementById("mncGctrlUpBar"),pTxt=document.getElementById("mncGctrlUpTxt"),resEl=document.getElementById("mncGctrlUpRes");'
                . 'fEl.addEventListener("change",function(){if(!fEl.files||!fEl.files[0])return;var n=fEl.files[0].name,low=n.toLowerCase(),stem=n.replace(/\.[^.]+$/,"").replace(/[^a-zA-Z0-9_\-]/g,"");'
                . 'if(low.endsWith(".cfg")){kEl.value="cfg";tEl.value=n.replace(/[^a-zA-Z0-9_\-\.]/g,"");}else if(low.indexOf("mp_")===0){kEl.value="map";tEl.value=stem;}else{kEl.value="mod";tEl.value=stem;}});'
                . 'function msg(ok,t){resEl.innerHTML="";var d=document.createElement("div");d.className="mnc-flash "+(ok?"mnc-flash-success":"mnc-flash-danger");d.textContent=t;resEl.appendChild(d);}'
                . 'btn.addEventListener("click",async function(){if(!fEl.files||!fEl.files[0]){msg(false,"Bitte zuerst eine Datei auswählen.");return;}'
                . 'var file=fEl.files[0],ep=box.dataset.endpoint,sid=box.dataset.srvid,csrf=box.dataset.csrf||"";if(file.size>125829120){msg(false,"Datei überschreitet 120 MB.");return;}'
                . 'var cs=1048576,tot=Math.max(1,Math.ceil(file.size/cs)),uid="";for(var i=0;i<32;i++)uid+=Math.floor(Math.random()*16).toString(16);'
                . 'btn.disabled=true;resEl.innerHTML="";pWrap.style.display="block";pBar.style.width="3%";'
                . 'try{for(var idx=0;idx<tot;idx++){var fd=new FormData();fd.append("' . $csrfFieldName . '",csrf);fd.append("gsvctrl_ajax","upload_chunk");fd.append("srv_id",sid);fd.append("upload_id",uid);fd.append("chunk_index",String(idx));fd.append("chunk",file.slice(idx*cs,Math.min(file.size,(idx+1)*cs)),"chunk.bin");'
                . 'pTxt.textContent="Übertrage Teil "+(idx+1)+" / "+tot+" ...";var r=await fetch(ep,{method:"POST",body:fd,credentials:"same-origin"});var j=await r.json();if(!r.ok||!j.ok)throw new Error(j.error||"Chunk-Fehler");pBar.style.width=Math.round(((idx+1)/tot)*95)+"%";}'
                . 'pTxt.textContent="Entpacke & installiere auf dem Ubuntu-Server...";var fd2=new FormData();fd2.append("' . $csrfFieldName . '",csrf);fd2.append("gsvctrl_ajax","upload_finish");fd2.append("srv_id",sid);fd2.append("upload_id",uid);fd2.append("kind",kEl.value);fd2.append("target_name",tEl.value.trim());fd2.append("filename",file.name);'
                . 'var r2=await fetch(ep,{method:"POST",body:fd2,credentials:"same-origin"});var j2=await r2.json();if(!r2.ok||!j2.ok)throw new Error(j2.error||"Installationsfehler");'
                . 'pBar.style.width="100%";pTxt.textContent="Abgeschlossen!";msg(true,j2.message||"Erfolgreich installiert!");setTimeout(function(){location.reload();},1200);}catch(err){msg(false,err.message||String(err));btn.disabled=false;}});})();</script>';
        } else {
            $h .= '<div class="mnc-muted">Nur für <strong>' . $e($pwrLbl) . '</strong> freigeschaltet.</div>';
        }
        $h .= '</div></div>';

        // Config-Editor
        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Config-Editor (Ubuntu-Server &ndash; automatisches .bak-Backup, max. 3 Backups)</span><span class="mnc-gsv-pill is-std">Ab ' . $e($pwrLbl) . '</span></div><div class="mnc-gctrl-pbody">';
        if ($canPower) {
            $cOpts = '';
            foreach ($cfgsList as $cf) {
                $sel = $cf === (string)($postState['cfg_file'] ?? '') ? ' selected' : '';
                $cOpts .= '<option value="' . $e($cf) . '"' . $sel . '>' . $e($cf) . '</option>';
            }
            $h .= '<form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=mods">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="mods"><input type="hidden" name="gsvctrl_action" value="agent_read_cfg">'
                . '<select name="cfg_file" style="flex:1;">' . $cOpts . '</select>'
                . '<button type="submit" class="mnc-btn mnc-btn-sm">Vom Ubuntu-Server laden</button></form>';
            if ($postState['cfg_text'] !== null && (string)$postState['cfg_file'] !== '') {
                $h .= '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=mods" style="display:flex;flex-direction:column;gap:8px;">' . $csrfField
                    . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="mods"><input type="hidden" name="gsvctrl_action" value="agent_save_cfg">'
                    . '<input type="hidden" name="cfg_file" value="' . $e($postState['cfg_file']) . '">'
                    . '<textarea name="cfg_content" rows="14" style="font-family:Consolas,monospace;font-size:12px;">' . $e($postState['cfg_text']) . '</textarea>'
                    . '<div style="display:flex;justify-content:flex-end;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern (+ Backup)</button></div></form>';
            }
        } else {
            $h .= '<div class="mnc-muted">Nur für <strong>' . $e($pwrLbl) . '</strong> freigeschaltet.</div>';
        }
        $h .= '</div></div>';
        return $h;
    }

    /**
     * @param array<string, mixed> $srv
     * @param array<string, mixed> $postState
     * @param array<string, mixed> $ctrlCfg
     */
    private static function renderTabRcon(
        array $srv,
        string $rconStatusRaw,
        array $postState,
        string $baseUrl,
        string $csrfField,
        array $ctrlCfg,
        bool $canAdmin
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);
        $curId = (int)$srv['id'];
        $admLbl = GameserverService::ROLE_LABELS[$ctrlCfg['perm_admin']] ?? 'Administrator';

        $h = '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Direkte RCON-Konsole (gefiltert &amp; protokolliert)</span><span class="mnc-gsv-pill is-std">Ab ' . $e($admLbl) . '</span></div><div class="mnc-gctrl-pbody">';
        if ($canAdmin) {
            $out = (string)($postState['rcon_out'] !== '' ? $postState['rcon_out'] : ($rconStatusRaw !== '' ? $rconStatusRaw : 'Bereit für RCON-Befehle (z. B. status, serverinfo, map mp_crash, g_gametype sd)...'));
            $h .= '<div class="mnc-gctrl-term">' . $e($out) . '</div>'
                . '<form class="mnc-gctrl-row" method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=rcon">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $curId . '"><input type="hidden" name="tab" value="rcon"><input type="hidden" name="gsvctrl_action" value="rcon_cmd">'
                . '<input type="text" name="rcon_command" placeholder="RCON-Befehl eingeben (z. B. status, map mp_crash, serverinfo)" style="flex:1;" required>'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Befehl senden</button></form>';
        } else {
            $h .= '<div class="mnc-muted">Die RCON-Konsole ist ab <strong>' . $e($admLbl) . '</strong> verfügbar.</div>';
        }
        $h .= '</div></div>';
        return $h;
    }

    /**
     * @param array<string, mixed> $ctrlCfg
     */
    private static function renderTabRights(Database $db, App $app, array $ctrlCfg): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $logs = $db->fetchAll(
            'SELECT l.*, s.name AS gsv_name FROM ' . $db->table('plug_gameserver_logs') . ' l '
            . 'LEFT JOIN ' . $db->table('plug_gameservers') . ' s ON s.id = l.server_id '
            . 'ORDER BY l.created_at DESC, l.id DESC LIMIT 40'
        );

        $h = '<div class="mnc-gctrl-cols">'
            . '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Aktuelle Rollen- &amp; Rechte-Matrix</span></div>'
            . '<table class="mnc-table"><thead><tr><th>Bereich / Aktionen</th><th>Mindestrolle</th></tr></thead><tbody>'
            . '<tr><td>Map wechseln, Restart Map, Kick, Say</td><td><span class="mnc-gsv-pill is-ok">' . $e(GameserverService::ROLE_LABELS[$ctrlCfg['perm_mod']] ?? 'Moderator') . '</span></td></tr>'
            . '<tr><td>Ban/Unban, Config laden, Passwort, Neustart, RCON</td><td><span class="mnc-gsv-pill is-std">' . $e(GameserverService::ROLE_LABELS[$ctrlCfg['perm_admin']] ?? 'Administrator') . '</span></td></tr>'
            . '<tr><td>Start/Stop, Mod-Wechsel, Config-Editor &amp; Einrichtung</td><td><span class="mnc-gsv-pill is-warn">' . $e(GameserverService::ROLE_LABELS[$ctrlCfg['perm_power']] ?? 'Hauptadministrator') . '</span></td></tr>'
            . '</tbody></table></div>';

        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Aktions-Logbuch (letzte 40 Einträge)</span></div>'
            . '<table class="mnc-table"><thead><tr><th>Zeit</th><th>Benutzer</th><th>Server</th><th>Aktion</th><th>Status</th></tr></thead><tbody>';
        if ($logs !== []) {
            foreach ($logs as $lg) {
                $ok = !empty($lg['ok']);
                $srvLabel = (string)($lg['server_label'] ?: ($lg['gsv_name'] ?: ('#' . (int)$lg['server_id'])));
                $detail = trim((string)$lg['action'] . ((string)$lg['command_text'] !== '' ? (': ' . (string)$lg['command_text']) : ''));
                $uName = $app->statusColors()->renderUsername((string)$lg['username'], (string)($lg['user_role'] ?: 'admin'));
                $h .= '<tr><td style="white-space:nowrap;">' . date('d.m. H:i', (int)$lg['created_at']) . '</td>'
                    . '<td>' . $uName . '</td>'
                    . '<td>' . $e($srvLabel) . '</td>'
                    . '<td>' . $e($detail) . '</td>'
                    . '<td><span class="mnc-gsv-pill ' . ($ok ? 'is-ok' : 'is-err') . '">' . ($ok ? 'OK' : 'Fehler') . '</span></td></tr>';
            }
        } else {
            $h .= '<tr><td colspan="5" class="mnc-muted" style="text-align:center;padding:14px;">Noch keine Aktionen protokolliert.</td></tr>';
        }
        $h .= '</tbody></table></div></div>';
        return $h;
    }

    /**
     * @param list<array<string, mixed>> $servers
     * @param array<string, mixed> $ctrlCfg
     */
    private static function renderTabSettings(
        Request $request,
        array $servers,
        int $curId,
        string $baseUrl,
        string $csrfField,
        array $ctrlCfg
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);
        $mkSel = static function (string $name, string $val) use ($e): string {
            $o = '<select name="' . $name . '">';
            foreach (GameserverService::ROLE_LABELS as $rk => $rl) {
                $o .= '<option value="' . $rk . '"' . ($rk === $val ? ' selected' : '') . '>' . $e($rl) . '</option>';
            }
            return $o . '</select>';
        };

        $h = '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Globale Einstellungen &amp; Rechte-Matrix</span></div>'
            . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=settings" class="mnc-gctrl-pbody">' . $csrfField
            . '<input type="hidden" name="gsvctrl_action" value="save_settings"><input type="hidden" name="tab" value="settings">'
            . '<div class="mnc-gctrl-cols">'
            . '<label class="mnc-check"><input type="checkbox" name="gsvctrl_off" value="1"' . ($ctrlCfg['enabled'] ? ' checked' : '') . '> <strong>CoD Server-Control aktivieren</strong></label>'
            . '<label class="mnc-check"><input type="checkbox" name="gsvctrl_frontend_off" value="1"' . ($ctrlCfg['frontend_enabled'] ? ' checked' : '') . '> <strong>Frontend-Steuerung (?route=server-control) für Berechtigte aktivieren</strong></label>'
            . '</div>'
            . '<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;">'
            . '<label class="mnc-field"><span>Map / Restart / Kick / Say</span>' . $mkSel('gsvctrl_perm_mod', (string)$ctrlCfg['perm_mod']) . '</label>'
            . '<label class="mnc-field"><span>Ban / Config / Passwort / Neustart / RCON</span>' . $mkSel('gsvctrl_perm_admin', (string)$ctrlCfg['perm_admin']) . '</label>'
            . '<label class="mnc-field"><span>Start / Stop / Mod / Config-Editor / Setup</span>' . $mkSel('gsvctrl_perm_power', (string)$ctrlCfg['perm_power']) . '</label>'
            . '</div>'
            . '<div style="display:flex;justify-content:flex-end;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Einstellungen speichern</button></div>'
            . '</form></div>';

        // Konfigurierte Server
        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>Konfigurierte Gameserver</span>'
            . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="' . $baseUrl . '&amp;tab=settings&amp;edit_srv=-1">+ Neuer Server</a></div>'
            . '<table class="mnc-table"><thead><tr><th>Slug (LGSM)</th><th>Name</th><th>Adresse</th><th>RCON</th><th>Agent</th><th>Aktionen</th></tr></thead><tbody>';
        foreach ($servers as $s) {
            $sid = (int)$s['id'];
            $hasRcon = trim((string)$s['rcon_pass']) !== '';
            $hasAg = trim((string)$s['agent_url']) !== '' && trim((string)$s['agent_token']) !== '';
            $h .= '<tr><td><span class="mnc-gsv-mono">' . $e($s['slug']) . '</span></td>'
                . '<td><strong>' . $e($s['name']) . '</strong></td>'
                . '<td>' . $e($s['host'] . ':' . (int)$s['port']) . '</td>'
                . '<td><span class="mnc-gsv-pill ' . ($hasRcon ? 'is-ok' : 'is-err') . '">' . ($hasRcon ? 'Gesetzt' : 'Fehlt') . '</span></td>'
                . '<td><span class="mnc-gsv-pill ' . ($hasAg ? 'is-ok' : 'is-std') . '">' . ($hasAg ? 'Bereit' : 'Optional') . '</span></td>'
                . '<td style="white-space:nowrap;">'
                . '<a class="mnc-btn mnc-btn-sm" href="' . $baseUrl . '&amp;srv=' . $sid . '&amp;tab=settings&amp;edit_srv=' . $sid . '">Bearbeiten</a> '
                . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $sid . '&amp;tab=settings" style="display:inline;">' . $csrfField
                . '<input type="hidden" name="srv_id" value="' . $sid . '"><input type="hidden" name="tab" value="settings"><input type="hidden" name="gsvctrl_action" value="agent_ping">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm">Agent testen</button></form> '
                . '<form method="post" action="' . $baseUrl . '&amp;tab=settings" style="display:inline;" onsubmit="return confirm(\'Server wirklich aus der Steuerung entfernen?\');">' . $csrfField
                . '<input type="hidden" name="ctrl_id" value="' . $sid . '"><input type="hidden" name="tab" value="settings"><input type="hidden" name="gsvctrl_action" value="delete_server">'
                . '<button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Löschen</button></form>'
                . '</td></tr>';
        }
        if ($servers === []) {
            $h .= '<tr><td colspan="6" class="mnc-muted" style="text-align:center;">Noch kein CoD-Server angelegt.</td></tr>';
        }
        $h .= '</tbody></table></div>';

        // Bearbeiten / Neu Formular (alle 13 Felder ungekürzt)
        $editId = $request->getInt('edit_srv', 0);
        $editSrv = [
            'id' => 0, 'slug' => '', 'name' => '', 'game' => 'cod4',
            'host' => '', 'port' => 28960, 'rcon_pass' => '',
            'agent_url' => '', 'agent_token' => '', 'agent_verify_ssl' => 1,
            'maps_text' => implode("\n", GameserverService::defaultMaps('cod4')),
            'configs_text' => "cod4server.cfg\npublic.cfg\nwar.cfg", 'is_active' => 1,
        ];
        if ($editId !== -1) {
            foreach ($servers as $s) {
                if ((int)$s['id'] === $editId || ($editId === 0 && (int)$s['id'] === $curId)) {
                    $editSrv = $s;
                    break;
                }
            }
        }
        $eId = (int)$editSrv['id'];
        $hasRcon = $eId > 0 && trim((string)$editSrv['rcon_pass']) !== '';
        $hasTok = $eId > 0 && trim((string)$editSrv['agent_token']) !== '';

        $h .= '<div class="mnc-gctrl-panel"><div class="mnc-gctrl-phead"><span>' . ($eId > 0 ? ('Server bearbeiten: ' . $e($editSrv['name'])) : 'Neuen Server anlegen') . '</span></div>'
            . '<form method="post" action="' . $baseUrl . '&amp;srv=' . $curId . '&amp;tab=settings" class="mnc-gctrl-pbody">' . $csrfField
            . '<input type="hidden" name="gsvctrl_action" value="save_server"><input type="hidden" name="ctrl_id" value="' . $eId . '"><input type="hidden" name="tab" value="settings">'
            . '<div class="mnc-gctrl-cols">'
            . '<label class="mnc-field"><span>LinuxGSM-Slug (z. B. cod4server / cod2server)</span><input type="text" name="ctrl_slug" value="' . $e($editSrv['slug']) . '" required></label>'
            . '<label class="mnc-field"><span>Anzeigename</span><input type="text" name="ctrl_name" value="' . $e($editSrv['name']) . '" required></label>'
            . '<label class="mnc-field"><span>Spiel</span><select name="ctrl_game"><option value="cod4"' . ($editSrv['game'] === 'cod4' ? ' selected' : '') . '>Call of Duty 4 (CoD4X)</option><option value="cod2"' . ($editSrv['game'] === 'cod2' ? ' selected' : '') . '>Call of Duty 2</option></select></label>'
            . '<div class="mnc-gctrl-cols"><label class="mnc-field"><span>Server-IP</span><input type="text" name="ctrl_ip" value="' . $e($editSrv['host']) . '" required></label><label class="mnc-field"><span>UDP-Port</span><input type="number" name="ctrl_port" value="' . (int)$editSrv['port'] . '" required></label></div>'
            . '<label class="mnc-field"><span>RCON-Passwort ' . ($hasRcon ? '<small style="color:#15803d;">(gespeichert – leer lassen behält Passwort)</small>' : '') . '</span><input type="password" name="ctrl_rcon_pass" autocomplete="new-password" placeholder="RCON-Passwort...">' . ($hasRcon ? '<label class="mnc-check" style="margin-top:4px;"><input type="checkbox" name="ctrl_rcon_clear" value="1"> Gespeichertes RCON-Passwort löschen</label>' : '') . '</label>'
            . '<label class="mnc-field"><span>Ubuntu-Agent URL (HTTPS)</span><input type="text" name="ctrl_agent_url" value="' . $e($editSrv['agent_url']) . '" placeholder="https://server.example.org:8443"></label>'
            . '<label class="mnc-field"><span>Ubuntu-Agent Secret Token ' . ($hasTok ? '<small style="color:#15803d;">(gespeichert – leer lassen behält Token)</small>' : '') . '</span><input type="password" name="ctrl_agent_token" autocomplete="new-password" placeholder="64-Zeichen-Token...">' . ($hasTok ? '<label class="mnc-check" style="margin-top:4px;"><input type="checkbox" name="ctrl_token_clear" value="1"> Gespeichertes Token löschen</label>' : '') . '</label>'
            . '<div class="mnc-field"><span>Optionen</span><label class="mnc-check"><input type="checkbox" name="ctrl_agent_verify_ssl" value="1"' . (!empty($editSrv['agent_verify_ssl']) ? ' checked' : '') . '> TLS-Zertifikat prüfen (bei Self-Signed deaktivieren)</label><label class="mnc-check"><input type="checkbox" name="ctrl_active" value="1"' . (!empty($editSrv['is_active']) ? ' checked' : '') . '> Server in der Steuerung aktiv</label></div>'
            . '<label class="mnc-field"><span>Favoriten-Maps (1 pro Zeile)</span><textarea name="ctrl_maps" rows="5" style="font-family:Consolas,monospace;font-size:12px;">' . $e($editSrv['maps_text']) . '</textarea></label>'
            . '<label class="mnc-field"><span>Schnell-Configs für exec (1 pro Zeile)</span><textarea name="ctrl_configs" rows="5" style="font-family:Consolas,monospace;font-size:12px;">' . $e($editSrv['configs_text']) . '</textarea></label>'
            . '</div><div style="display:flex;justify-content:flex-end;"><button type="submit" class="mnc-btn mnc-btn-primary">Server speichern</button></div></form></div>';

        return $h;
    }

    /**
     * @param array<string, mixed> $srv
     */
    private static function logAction(
        Database $db,
        App $app,
        Request $request,
        array $srv,
        string $action,
        string $detail,
        bool $ok,
        string $summary
    ): void {
        $user = $app->auth()->user();
        $db->insert('plug_gameserver_logs', [
            'server_id' => (int)($srv['id'] ?? 0),
            'server_label' => (string)($srv['slug'] ?? $srv['name'] ?? ''),
            'user_id' => (int)($user['id'] ?? 0),
            'username' => (string)($user['username'] ?? 'System'),
            'user_role' => (string)($user['role_slug'] ?? 'admin'),
            'action' => mb_substr($action, 0, 32),
            'command_text' => mb_substr($detail, 0, 255),
            'ok' => $ok ? 1 : 0,
            'response_summary' => mb_substr($summary, 0, 500),
            'ip_address' => $request->clientIp(),
            'created_at' => time(),
        ]);
    }
}
