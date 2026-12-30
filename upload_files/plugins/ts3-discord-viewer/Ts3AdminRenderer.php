<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Ts3DiscordViewer;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;

/**
 * Vollständige, ungekürzte 4-Tab-ACP-Verwaltung für AddOn #12 „TeamSpeak 3 Viewer 2.0 & Discord“:
 *  - Tab 1 (`list`):    Server verwalten (alle 10 Spalten + freistehende 3D-Glanz-Icons)
 *  - Tab 2 (`edit`):    Teamspeak-/Discord-Server anlegen & bearbeiten (alle 56 Einzelpunkte 1:1)
 *  - Tab 3 (`web`):     Komplettes TS3 Webinterface (Login, Live-Baum, Schnellaktionen, ServerQuery-Konsole, 110+ Befehls-Vorlagen, 4 Join-Felder)
 *  - Tab 4 (`config`):  Globale Konfiguration (Aktivierung, Navbox-Modus, Klappbar, Bot-Schutz, AJAX-Intervall)
 *  - Tab `preview`:     Direkte ACP-Live-Vorschau eines Servers
 */
final class Ts3AdminRenderer
{
    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        Ts3Service::ensureSchema($db);
        $gCfg = Ts3Service::getGlobalConfig($app->config());
        $actor = $app->auth()->user();
        $actorName = (string)($actor['username'] ?? 'Admin');

        $allowedTabs = ['list', 'edit', 'web', 'config', 'preview'];
        $tab = strtolower(trim($request->getString('tab', 'list')));
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'list';
        }
        $serverId = max(0, $request->getInt('id', $request->postInt('id', 0)));
        $table = $db->table(Ts3Service::TABLE_SERVERS);

        // =====================================================================
        // POST-AKTIONEN (CSRF-geschützt + PRG-Redirect)
        // =====================================================================
        if ($request->isPost()) {
            if (!Security::verifyCsrf((string)$request->post(Security::CSRF_FIELD, ''))) {
                Session::flash('error', 'Ungültiges Sicherheitstoken (CSRF).');
                return Response::redirect('index.php?route=voice-servers&tab=' . rawurlencode($tab) . ($serverId > 0 ? '&id=' . $serverId : ''));
            }
            $act = $request->postString('vs_action');

            // 1) Schnelle Neuanlage (100 % abwärtskompatibel zu Test #49) & vollständiges Speichern
            if ($act === 'create' || $act === 'save_server') {
                $id = max(0, $request->postInt('id', 0));
                $existing = $id > 0 ? $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$id]) : null;
                $oldExtra = $existing !== null ? Ts3Service::decodeExtra($existing) : Ts3Service::defaultServerExtra();

                $type = $request->postString('service_type', (string)($existing['service_type'] ?? 'ts3')) === 'discord' ? 'discord' : 'ts3';
                $name = mb_substr(trim($request->postString('name')), 0, 120);
                $host = mb_substr(trim($request->postString('host')), 0, 160);
                if ($name === '') {
                    $name = $host !== '' ? $host : 'TeamSpeak 3 Server';
                }
                $port = max(1, min(65535, $request->postInt('port', 9987)));
                $queryPort = max(1, min(65535, $request->postInt('query_port', 10011)));
                $serverUid = max(1, $request->postInt('server_uid', 1));
                $inviteUrl = mb_substr(trim($request->postString('invite_url')), 0, 255);
                $guildId = preg_replace('/[^0-9]/', '', trim($request->postString('guild_id'))) ?? '';
                $description = mb_substr(trim($request->postString('description')), 0, 255);
                $isActive = $request->postInt('is_active', 1) === 1 ? 1 : 0;
                $sorting = $request->postInt('sorting', 10);

                if ($act === 'save_server') {
                    // Statistik-Felder (Mehrfachauswahl)
                    $rawStats = $request->post('stats_fields', []);
                    $statsFields = [];
                    if (is_array($rawStats)) {
                        foreach ($rawStats as $sf) {
                            $k = (string)$sf;
                            if ($k === '0') {
                                $statsFields = [];
                                break;
                            }
                            if (isset(Ts3Service::SERVERINFO_FIELDS[$k])) {
                                $statsFields[] = $k;
                            }
                        }
                    }

                    // Ausgeblendete Channel / Subchannel
                    $parseIdList = static function (mixed $raw): array {
                        if (!is_array($raw)) {
                            return [];
                        }
                        $res = [];
                        foreach ($raw as $v) {
                            $n = (int)$v;
                            if ($n === 0) {
                                return [];
                            }
                            if ($n > 0) {
                                $res[] = $n;
                            }
                        }
                        return array_values(array_unique($res));
                    };

                    $hiddenNicksRaw = preg_split('/\r?\n/', $request->postString('hidden_nicks')) ?: [];
                    $hiddenNicks = array_values(array_filter(array_map('trim', $hiddenNicksRaw), static fn(string $s): bool => $s !== ''));

                    // Passwörter: leer lassen behält gespeichertes Passwort (außer explizit zurückgesetzt)
                    $srvPwInput = $request->postString('server_password');
                    $srvPw = $request->postInt('clear_server_password', 0) === 1
                        ? ''
                        : ($srvPwInput !== '' ? mb_substr($srvPwInput, 0, 80) : (string)$oldExtra['server_password']);

                    $webPwInput = $request->postString('web_password');
                    $webPw = $request->postInt('clear_web_password', 0) === 1
                        ? ''
                        : ($webPwInput !== '' ? mb_substr($webPwInput, 0, 80) : (string)$oldExtra['web_password']);

                    $minRoleContent = array_key_exists($request->postString('min_role_content', 'guest'), Ts3Service::ROLE_OPTIONS)
                        ? $request->postString('min_role_content', 'guest') : 'guest';
                    $minRoleNav = array_key_exists($request->postString('min_role_nav', 'guest'), Ts3Service::ROLE_OPTIONS)
                        ? $request->postString('min_role_nav', 'guest') : 'guest';

                    $extra = array_merge($oldExtra, [
                        'show_nav'           => $request->postInt('show_nav', 1) === 1 ? 1 : 0,
                        'show_content'       => $request->postInt('show_content', 1) === 1 ? 1 : 0,
                        'cut_nick'           => max(0, min(80, $request->postInt('cut_nick', 14))),
                        'cut_subnick'        => max(0, min(80, $request->postInt('cut_subnick', 12))),
                        'cut_channel'        => max(0, min(80, $request->postInt('cut_channel', 22))),
                        'cut_subchannel'     => max(0, min(80, $request->postInt('cut_subchannel', 18))),
                        'content_width'      => Ts3Service::sanitizeDimension($request->postString('content_width', '100%'), '100%'),
                        'use_db_cache'       => $request->postInt('use_db_cache', 1) === 1 ? 1 : 0,
                        'cache_minutes'      => max(1, min(1440, $request->postInt('cache_minutes', 1))),
                        'show_stats'         => $request->postInt('show_stats', 1) === 1 ? 1 : 0,
                        'stats_fields'       => $statsFields,
                        'nav_width'          => Ts3Service::sanitizeDimension($request->postString('nav_width', '100%'), '100%'),
                        'nav_input_width'    => Ts3Service::sanitizeDimension($request->postString('nav_input_width', '120px'), '120px'),
                        'icon_size'          => max(11, min(28, $request->postInt('icon_size', 14))),
                        'font_size'          => max(9, min(22, $request->postInt('font_size', 12))),
                        'nav_link_content'   => $request->postInt('nav_link_content', 1) === 1 ? 1 : 0,
                        'hover_client'       => $request->postInt('hover_client', 1) === 1 ? 1 : 0,
                        'hover_channel'      => $request->postInt('hover_channel', 1) === 1 ? 1 : 0,
                        'bg_content'         => Ts3Service::sanitizeColor($request->postString('bg_content')),
                        'bg_nav'             => Ts3Service::sanitizeColor($request->postString('bg_nav')),
                        'color_channel'      => Ts3Service::sanitizeColor($request->postString('color_channel')),
                        'color_subchannel'   => Ts3Service::sanitizeColor($request->postString('color_subchannel')),
                        'color_client'       => Ts3Service::sanitizeColor($request->postString('color_client')),
                        'font_channel'       => mb_substr(trim($request->postString('font_channel')), 0, 40),
                        'font_client'        => mb_substr(trim($request->postString('font_client')), 0, 40),
                        'allow_join'         => $request->postInt('allow_join', 1) === 1 ? 1 : 0,
                        'join_with_password' => $request->postInt('join_with_password', 0) === 1 ? 1 : 0,
                        'server_password'    => $srvPw,
                        'hidden_channels'    => $parseIdList($request->post('hidden_channels', [])),
                        'hidden_subchannels' => $parseIdList($request->post('hidden_subchannels', [])),
                        'hidden_nicks'       => $hiddenNicks,
                        'icon_set_content'   => in_array($request->postString('icon_set_content', 'svg-classic'), ['svg-classic', 'svg-compact'], true) ? $request->postString('icon_set_content', 'svg-classic') : 'svg-classic',
                        'icon_set_nav'       => in_array($request->postString('icon_set_nav', 'svg-classic'), ['svg-classic', 'svg-compact'], true) ? $request->postString('icon_set_nav', 'svg-classic') : 'svg-classic',
                        'min_role_content'   => $minRoleContent,
                        'min_role_nav'       => $minRoleNav,
                        'internal_note'      => mb_substr(trim($request->postString('internal_note')), 0, 1000),
                        'hover_info_text'    => mb_substr(trim($request->postString('hover_info_text')), 0, 500),
                        'web_user'           => mb_substr(trim($request->postString('web_user')), 0, 64),
                        'web_password'       => $webPw,
                        'updated_by_name'    => $actorName,
                        'updated_at'         => time(),
                        'edit_count'         => (int)$oldExtra['edit_count'] + ($existing !== null ? 1 : 0),
                    ]);
                } else {
                    $extra = array_merge($oldExtra, [
                        'created_by_name' => $actorName,
                        'created_at'      => time(),
                    ]);
                }

                if ($existing === null) {
                    $extra['created_by_name'] = $actorName;
                    $extra['created_at'] = time();
                    $newId = $db->insert(Ts3Service::TABLE_SERVERS, [
                        'name'         => $name,
                        'service_type' => $type,
                        'host'         => $host,
                        'port'         => $port,
                        'query_port'   => $queryPort,
                        'server_uid'   => $serverUid,
                        'invite_url'   => $inviteUrl,
                        'guild_id'     => $guildId,
                        'description'  => $description,
                        'cached_json'  => '',
                        'cached_at'    => 0,
                        'extra_json'   => (string)json_encode($extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'is_active'    => $isActive,
                        'sorting'      => $sorting,
                    ]);
                    Session::flash('success', 'Voice-Server „' . $name . '“ wurde angelegt.');
                    if ($act === 'save_server') {
                        return Response::redirect('index.php?route=voice-servers&tab=edit&id=' . $newId);
                    }
                    return Response::redirect('index.php?route=voice-servers');
                }

                $db->execute(
                    "UPDATE {$table} SET name = ?, service_type = ?, host = ?, port = ?, query_port = ?, server_uid = ?, invite_url = ?, guild_id = ?, description = ?, extra_json = ?, is_active = ?, sorting = ? WHERE id = ?",
                    [
                        $name, $type, $host, $port, $queryPort, $serverUid, $inviteUrl, $guildId, $description,
                        (string)json_encode($extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        $isActive, $sorting, $id,
                    ]
                );
                Session::flash('success', 'Server „' . $name . '“ wurde gespeichert.');
                return Response::redirect('index.php?route=voice-servers&tab=edit&id=' . $id);
            }

            // 2) Verbindung testen / Live-Cache aktualisieren
            if ($act === 'test_connection') {
                $id = max(0, $request->postInt('id', 0));
                $srv = $id > 0 ? $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$id]) : null;
                if ($srv !== null) {
                    $snap = Ts3Service::getServerSnapshot($db, $srv, true);
                    if (!empty($snap['online'])) {
                        $infoMsg = (string)$srv['service_type'] === 'discord'
                            ? 'Discord verbunden: ' . (string)($snap['name'] ?? '') . ' (' . (int)($snap['presence_count'] ?? 0) . ' online)'
                            : 'TS3 verbunden: ' . (string)($snap['name'] ?? '') . ' (' . (int)($snap['clients_online'] ?? 0) . '/' . (int)($snap['max_clients'] ?? 0) . ' Clients, ' . (int)($snap['channels_count'] ?? 0) . ' Kanäle)';
                        Session::flash('success', $infoMsg);
                    } else {
                        Session::flash('error', 'Verbindung fehlgeschlagen: ' . (string)($snap['error'] ?? 'Unbekannter Fehler'));
                    }
                }
                return Response::redirect('index.php?route=voice-servers&tab=' . rawurlencode($request->postString('return_tab', 'edit')) . ($id > 0 ? '&id=' . $id : ''));
            }

            // 3) Aktiv-Status umschalten
            if ($act === 'toggle_active') {
                $id = max(0, $request->postInt('id', 0));
                $srv = $id > 0 ? $db->fetchOne("SELECT id, is_active, name FROM {$table} WHERE id = ?", [$id]) : null;
                if ($srv !== null) {
                    $next = (int)$srv['is_active'] === 1 ? 0 : 1;
                    $db->execute("UPDATE {$table} SET is_active = ? WHERE id = ?", [$next, $id]);
                    Session::flash('success', 'Server „' . (string)$srv['name'] . '“ wurde ' . ($next === 1 ? 'aktiviert.' : 'deaktiviert.'));
                }
                return Response::redirect('index.php?route=voice-servers&tab=list');
            }

            // 4) Server löschen
            if ($act === 'delete') {
                $id = max(0, $request->postInt('id', 0));
                if ($id > 0) {
                    $db->delete(Ts3Service::TABLE_SERVERS, ['id' => $id]);
                    unset($_SESSION['mnc_ts3_web'][$id]);
                    Session::flash('success', 'Voice-Server wurde entfernt.');
                }
                return Response::redirect('index.php?route=voice-servers&tab=list');
            }

            // 5) Globale Konfiguration speichern
            if ($act === 'save_config') {
                Ts3Service::saveGlobalConfig($app->config(), $db, [
                    'enabled'        => $request->postInt('enabled', 1),
                    'nav_mode'       => $request->postString('nav_mode', 'list'),
                    'nav_foldable'   => $request->postInt('nav_foldable', 0),
                    'bot_protection' => $request->postInt('bot_protection', 0),
                    'ajax_interval'  => $request->postInt('ajax_interval', 20),
                    'serverdata_url' => $request->postString('serverdata_url', 'index.php?route=faq'),
                ]);
                Session::flash('success', 'Globale TS3-Viewer-Konfiguration wurde gespeichert.');
                return Response::redirect('index.php?route=voice-servers&tab=config');
            }

            // 6) Webinterface: Login / Verbinden
            if ($act === 'web_login') {
                $id = max(0, $request->postInt('id', 0));
                $srv = $id > 0 ? $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$id]) : null;
                $extra = $srv !== null ? Ts3Service::decodeExtra($srv) : Ts3Service::defaultServerExtra();

                $host = trim($request->postString('web_host', (string)($srv['host'] ?? '')));
                $qPort = max(1, min(65535, $request->postInt('web_qport', (int)($srv['query_port'] ?? 10011))));
                $sid = max(1, $request->postInt('web_sid', (int)($srv['server_uid'] ?? 1)));
                $user = trim($request->postString('web_user', (string)$extra['web_user']));
                $pass = $request->postString('web_pass');
                if ($pass === '') {
                    $pass = (string)$extra['web_password'];
                }

                $res = Ts3Service::executeWebCommand($host, $qPort, $sid, $user, $pass, 'whoami');
                if ($res['ok']) {
                    $_SESSION['mnc_ts3_web'][$id] = [
                        'host'       => $host,
                        'query_port' => $qPort,
                        'sid'        => $sid,
                        'user'       => $user,
                        'pass'       => $pass,
                        'logged_in'  => true,
                        'last_cmd'   => 'whoami',
                        'last_out'   => $res['output'],
                    ];
                    if ($srv !== null) {
                        Ts3Service::getServerSnapshot($db, $srv, true);
                    }
                    Session::flash('success', 'Webinterface-Login erfolgreich verbunden.');
                } else {
                    Session::flash('error', 'Webinterface-Login fehlgeschlagen: ' . $res['error']);
                }
                return Response::redirect('index.php?route=voice-servers&tab=web&id=' . $id);
            }

            // 7) Webinterface: Abmelden
            if ($act === 'web_logout') {
                $id = max(0, $request->postInt('id', 0));
                unset($_SESSION['mnc_ts3_web'][$id]);
                Session::flash('success', 'Webinterface-Sitzung wurde abgemeldet.');
                return Response::redirect('index.php?route=voice-servers&tab=web&id=' . $id);
            }

            // 8) Webinterface: ServerQuery-Befehl oder Schnellaktion (Poke / PN / Move / Kick / GM) ausführen
            if ($act === 'web_exec' || $act === 'web_quick') {
                $id = max(0, $request->postInt('id', 0));
                $sess = $_SESSION['mnc_ts3_web'][$id] ?? null;
                $srv = $id > 0 ? $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$id]) : null;
                if (!is_array($sess) || empty($sess['logged_in'])) {
                    // Auto-Login mit DB-Daten versuchen, falls vorhanden
                    if ($srv !== null) {
                        $ex = Ts3Service::decodeExtra($srv);
                        if ((string)$ex['web_user'] !== '' && (string)$ex['web_password'] !== '') {
                            $sess = [
                                'host'       => (string)$srv['host'],
                                'query_port' => (int)$srv['query_port'],
                                'sid'        => (int)$srv['server_uid'],
                                'user'       => (string)$ex['web_user'],
                                'pass'       => (string)$ex['web_password'],
                                'logged_in'  => true,
                            ];
                            $_SESSION['mnc_ts3_web'][$id] = $sess;
                        }
                    }
                }

                if (!is_array($sess) || empty($sess['logged_in'])) {
                    Session::flash('error', 'Bitte zuerst im TS3-Webinterface anmelden.');
                    return Response::redirect('index.php?route=voice-servers&tab=web&id=' . $id);
                }

                $cmd = '';
                if ($act === 'web_exec') {
                    $cmd = trim($request->postString('console_cmd'));
                } else {
                    $qType = $request->postString('quick_type');
                    $clid = max(0, $request->postInt('clid', 0));
                    $msg = trim($request->postString('quick_msg'));
                    $targetCid = max(0, $request->postInt('target_cid', 0));
                    if ($qType === 'gm' && $msg !== '') {
                        $cmd = 'gm msg=' . Ts3Service::escapeTs3($msg);
                    } elseif ($qType === 'server_msg' && $msg !== '') {
                        $cmd = 'sendtextmessage targetmode=3 target=' . (int)$sess['sid'] . ' msg=' . Ts3Service::escapeTs3($msg);
                    } elseif ($qType === 'poke' && $clid > 0 && $msg !== '') {
                        $cmd = 'clientpoke clid=' . $clid . ' msg=' . Ts3Service::escapeTs3($msg);
                    } elseif ($qType === 'pm' && $clid > 0 && $msg !== '') {
                        $cmd = 'sendtextmessage targetmode=1 target=' . $clid . ' msg=' . Ts3Service::escapeTs3($msg);
                    } elseif ($qType === 'move' && $clid > 0 && $targetCid > 0) {
                        $cmd = 'clientmove clid=' . $clid . ' cid=' . $targetCid;
                    } elseif ($qType === 'kick' && $clid > 0) {
                        $reason = $msg !== '' ? $msg : 'Gekickt durch Administrator';
                        $cmd = 'clientkick clid=' . $clid . ' reasonid=5 reasonmsg=' . Ts3Service::escapeTs3($reason);
                    }
                }

                if ($cmd === '') {
                    Session::flash('error', 'Kein gültiger ServerQuery-Befehl angegeben.');
                    return Response::redirect('index.php?route=voice-servers&tab=web&id=' . $id);
                }

                $res = Ts3Service::executeWebCommand(
                    (string)$sess['host'],
                    (int)$sess['query_port'],
                    (int)$sess['sid'],
                    (string)$sess['user'],
                    (string)$sess['pass'],
                    $cmd
                );
                $_SESSION['mnc_ts3_web'][$id]['last_cmd'] = $cmd;
                $_SESSION['mnc_ts3_web'][$id]['last_out'] = $res['output'] !== '' ? $res['output'] : $res['error'];

                if ($srv !== null) {
                    Ts3Service::getServerSnapshot($db, $srv, true);
                }
                if ($res['ok']) {
                    Session::flash('success', 'ServerQuery-Befehl erfolgreich ausgeführt.');
                } else {
                    Session::flash('error', 'ServerQuery meldete einen Fehler: ' . $res['error']);
                }
                return Response::redirect('index.php?route=voice-servers&tab=web&id=' . $id);
            }
        }

        // =====================================================================
        // ANSICHTEN RENDERN
        // =====================================================================
        $servers = $db->fetchAll("SELECT * FROM {$table} ORDER BY sorting ASC, id ASC");
        if ($serverId === 0 && $servers !== [] && in_array($tab, ['web', 'preview'], true)) {
            foreach ($servers as $s) {
                if ((string)$s['service_type'] === 'ts3') {
                    $serverId = (int)$s['id'];
                    break;
                }
            }
            if ($serverId === 0) {
                $serverId = (int)$servers[0]['id'];
            }
        }

        $body = self::renderStyles() . self::renderHeaderTabs($tab, $serverId, count($servers));
        if ($tab === 'list') {
            $body .= self::renderListTab($servers);
        } elseif ($tab === 'edit') {
            $srv = $serverId > 0 ? $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$serverId]) : null;
            $body .= self::renderEditTab($srv, $actorName);
        } elseif ($tab === 'web') {
            $srv = $serverId > 0 ? $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$serverId]) : null;
            $forceRefresh = $request->getInt('refresh', 0) === 1;
            $snap = $srv !== null ? Ts3Service::getServerSnapshot($db, $srv, $forceRefresh) : [];
            $body .= self::renderWebTab($srv, $servers, $snap);
        } elseif ($tab === 'preview') {
            $srv = $serverId > 0 ? $db->fetchOne("SELECT * FROM {$table} WHERE id = ?", [$serverId]) : null;
            $snap = $srv !== null ? Ts3Service::getServerSnapshot($db, $srv, $request->getInt('refresh', 0) === 1) : [];
            $body .= self::renderPreviewTab($srv, $snap);
        } else {
            $body .= self::renderConfigTab($gCfg);
        }

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'TeamSpeak 3 Viewer 2.0 & Discord',
            'content'   => $body,
        ]));
    }

    private static function renderHeaderTabs(string $active, int $serverId, int $count): string
    {
        $idQ = $serverId > 0 ? '&amp;id=' . $serverId : '';
        $tabs = [
            'list'   => ['Server verwalten (' . $count . ')', 'index.php?route=voice-servers&amp;tab=list'],
            'edit'   => [$serverId > 0 && $active === 'edit' ? 'Server bearbeiten' : '+ Neuen Server anlegen', 'index.php?route=voice-servers&amp;tab=edit'],
            'web'    => ['TS3 Webinterface', 'index.php?route=voice-servers&amp;tab=web' . $idQ],
            'config' => ['Globale Konfiguration', 'index.php?route=voice-servers&amp;tab=config'],
        ];
        $nav = '<div class="mnc-ts3-tabs">';
        foreach ($tabs as $key => [$label, $href]) {
            $cls = $active === $key ? 'mnc-ts3-tab is-active' : 'mnc-ts3-tab';
            $nav .= '<a class="' . $cls . '" href="' . $href . '">' . Security::escape($label) . '</a>';
        }
        $nav .= '<a class="mnc-ts3-tab mnc-ts3-tab-ext" href="../index.php?route=voice" target="_blank" rel="noopener">Frontend öffnen &nearr;</a>';
        $nav .= '</div>';

        return '<div class="mnc-acp-page-head"><h1>' . Ts3Service::ts3Icon('server', 20) . ' TeamSpeak 3 Viewer 2.0 &amp; Discord</h1></div>' . $nav;
    }

    /**
     * Tab 1: Server verwalten (alle 10 Original-Spalten + freistehende 3D-Glanz-Icons).
     *
     * @param list<array<string, mixed>> $servers
     */
    private static function renderListTab(array $servers): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $csrf = self::csrfInput();

        $rows = '';
        foreach ($servers as $s) {
            $id = (int)$s['id'];
            $ex = Ts3Service::decodeExtra($s);
            $cached = (string)$s['cached_json'] !== '' ? json_decode((string)$s['cached_json'], true) : [];
            $cached = is_array($cached) ? $cached : [];
            $isTs3 = (string)$s['service_type'] !== 'discord';

            $viewParts = [];
            if (!empty($ex['show_nav'])) {
                $viewParts[] = 'Navbox';
            }
            if (!empty($ex['show_content'])) {
                $viewParts[] = 'Content';
            }
            $viewLabel = $viewParts !== [] ? implode(' / ', $viewParts) : 'Keine Anzeige';

            $rCont = Ts3Service::ROLE_OPTIONS[(string)$ex['min_role_content']] ?? (string)$ex['min_role_content'];
            $rNav  = Ts3Service::ROLE_OPTIONS[(string)$ex['min_role_nav']] ?? (string)$ex['min_role_nav'];
            $rContShort = explode(' ', $rCont)[0];
            $rNavShort  = explode(' ', $rNav)[0];

            $onlinePill = '<span class="mnc-pill">Noch nicht abgefragt</span>';
            if (!empty($cached['online'])) {
                $txt = $isTs3
                    ? 'Online (' . (int)($cached['clients_online'] ?? 0) . '/' . (int)($cached['max_clients'] ?? 0) . ')'
                    : 'Online (' . (int)($cached['presence_count'] ?? 0) . ')';
                $onlinePill = '<span class="mnc-pill mnc-pill-ok">' . $txt . '</span>';
            } elseif ((int)$s['cached_at'] > 0) {
                $onlinePill = '<span class="mnc-pill mnc-pill-danger">Offline</span>';
            }

            $activePill = (int)$s['is_active'] === 1
                ? '<span class="mnc-pill mnc-pill-ok">Ja</span>'
                : '<span class="mnc-pill">Nein</span>';

            $targetCol = $isTs3
                ? '<code>' . $e($s['host']) . '</code> <span class="mnc-muted">(TS3 &middot; SID ' . (int)($s['server_uid'] ?? 1) . ')</span>'
                : '<code>' . $e((string)$s['guild_id'] !== '' ? $s['guild_id'] : $s['invite_url']) . '</code> <span class="mnc-muted">(Discord)</span>';

            $rows .= '<tr>'
                . '<td style="text-align:center;font-weight:700;">' . (int)$s['sorting'] . '</td>'
                . '<td>' . $targetCol . '</td>'
                . '<td style="text-align:center;">' . ($isTs3 ? (int)$s['port'] : '–') . '</td>'
                . '<td style="text-align:center;">' . ($isTs3 ? (int)$s['query_port'] : '–') . '</td>'
                . '<td style="text-align:center;">' . $activePill . '</td>'
                . '<td>' . $e($viewLabel) . '</td>'
                . '<td>' . $e($rContShort . ' / ' . $rNavShort) . '</td>'
                . '<td><strong>' . $e($s['name']) . '</strong></td>'
                . '<td style="text-align:center;">' . $onlinePill . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">'
                . '<div class="mnc-ts3-act-icons">'
                . '<a href="index.php?route=voice-servers&amp;tab=preview&amp;id=' . $id . '" title="Live-Vorschau">' . Icons::svg('eye', 18) . '</a>'
                . '<a href="index.php?route=voice-servers&amp;tab=edit&amp;id=' . $id . '" title="Server bearbeiten">' . Icons::svg('edit', 18) . '</a>'
                . ($isTs3 ? '<a href="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '" title="Webinterface TS3">' . Ts3Service::ts3Icon('web_terminal', 18, 'Webinterface TS3') . '</a>' : '')
                . '<form method="post" action="index.php?route=voice-servers" class="mnc-ts3-ifrm">' . $csrf
                . '<input type="hidden" name="vs_action" value="toggle_active"><input type="hidden" name="id" value="' . $id . '">'
                . '<button type="submit" class="mnc-ts3-ibtn" title="' . ((int)$s['is_active'] === 1 ? 'Deaktivieren' : 'Aktivieren') . '">'
                . Icons::svg((int)$s['is_active'] === 1 ? 'check-circle' : 'x', 18) . '</button></form>'
                . '<form method="post" action="index.php?route=voice-servers" class="mnc-ts3-ifrm" onsubmit="return confirm(\'Voice-Server wirklich endgültig löschen?\');">' . $csrf
                . '<input type="hidden" name="vs_action" value="delete"><input type="hidden" name="id" value="' . $id . '">'
                . '<button type="submit" class="mnc-ts3-ibtn" title="Server löschen">' . Icons::svg('delete-circle', 18) . '</button></form>'
                . '</div></td></tr>';
        }

        if ($rows === '') {
            $rows = '<tr><td colspan="10" class="mnc-muted" style="text-align:center;padding:1.2rem;">Es wurde noch kein Teamspeak- oder Discord-Server angelegt.</td></tr>';
        }

        return '<section class="mnc-card">'
            . '<div class="mnc-ts3-card-top"><h2>Server verwalten</h2>'
            . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=voice-servers&amp;tab=edit">+ Neuen TS3 / Discord Server anlegen</a></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-table"><thead><tr>'
            . '<th style="text-align:center;">S</th><th>IP / Host</th><th style="text-align:center;">Port</th><th style="text-align:center;">T-Port</th>'
            . '<th style="text-align:center;">Aktiv</th><th>Anzeige</th><th>Status</th><th>Name</th><th style="text-align:center;">On / Off</th><th style="text-align:center;">Option</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
            . '</section>';
    }

    /**
     * Tab 2: Teamspeak-/Discord-Server anlegen & bearbeiten (ALLE 56 Einzelpunkte 1:1, ungekürzt!).
     *
     * @param array<string, mixed>|null $srv
     */
    private static function renderEditTab(?array $srv, string $actorName): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $csrf = self::csrfInput();
        $isEdit = $srv !== null;
        $id = $isEdit ? (int)$srv['id'] : 0;
        $ex = $isEdit ? Ts3Service::decodeExtra($srv) : Ts3Service::defaultServerExtra();
        $cached = ($isEdit && (string)$srv['cached_json'] !== '') ? json_decode((string)$srv['cached_json'], true) : [];
        $cached = is_array($cached) ? $cached : [];
        $info = is_array($cached['info'] ?? null) ? $cached['info'] : [];
        $channels = is_array($cached['channels'] ?? null) ? $cached['channels'] : [];

        $radio = static function (string $name, int $cur): string {
            return '<label style="margin-right:1rem;"><input type="radio" name="' . $name . '" value="1"' . ($cur === 1 ? ' checked' : '') . '> Ja</label>'
                . '<label><input type="radio" name="' . $name . '" value="0"' . ($cur === 0 ? ' checked' : '') . '> Nein</label>';
        };

        // Statistik-Mehrfachauswahl (alle 85+ virtualserver_* Felder)
        $selStats = (array)($ex['stats_fields'] ?? []);
        $statsOpts = '<option value="0">-- Keine Auswahl / Zurücksetzen --</option>';
        foreach (Ts3Service::SERVERINFO_FIELDS as $k => $meta) {
            $s = in_array($k, $selStats, true) ? ' selected' : '';
            $statsOpts .= '<option value="' . $e($k) . '"' . $s . '>' . $e($meta['label'] . ' (' . $k . ')') . '</option>';
        }

        // Live-Channel & Subchannel für Ausblendungs-Mehrfachauswahl
        $hiddenCh  = array_map('intval', (array)($ex['hidden_channels'] ?? []));
        $hiddenSub = array_map('intval', (array)($ex['hidden_subchannels'] ?? []));
        $chOpts  = '<option value="0">-- Auswahl zurücksetzen --</option>';
        $subOpts = '<option value="0">-- Auswahl zurücksetzen --</option>';
        foreach ($channels as $ch) {
            $cid = (int)($ch['cid'] ?? 0);
            $pid = (int)($ch['pid'] ?? 0);
            $cname = (string)($ch['channel_name'] ?? ('Channel #' . $cid));
            if ($pid === 0) {
                $chOpts .= '<option value="' . $cid . '"' . (in_array($cid, $hiddenCh, true) ? ' selected' : '') . '>' . $cid . ' – ' . $e($cname) . '</option>';
            } else {
                $subOpts .= '<option value="' . $cid . '"' . (in_array($cid, $hiddenSub, true) ? ' selected' : '') . '>' . $cid . ' (Parent ' . $pid . ') – ' . $e($cname) . '</option>';
            }
        }

        $roleOpts = static function (string $cur) use ($e): string {
            $out = '';
            foreach (Ts3Service::ROLE_OPTIONS as $rk => $rl) {
                $out .= '<option value="' . $e($rk) . '"' . ($cur === $rk ? ' selected' : '') . '>' . $e($rl) . '</option>';
            }
            return $out;
        };

        // Live-Metadaten-Block (Zeilen 1–9 wie Original)
        $metaRows = '';
        if ($isEdit) {
            $tsVersion = (string)($info['virtualserver_version'] ?? ($cached['version'] ?? '–'));
            $tsClients = !empty($cached['online']) ? ((int)($cached['clients_online'] ?? 0) . ' / ' . (int)($cached['max_clients'] ?? 0)) : '–';
            $tsLiveName = (string)($info['virtualserver_name'] ?? ($cached['name'] ?? '–'));
            $tsCreated = !empty($info['virtualserver_created']) ? date('d.m.Y H:i', (int)$info['virtualserver_created']) : '–';
            $tsUptime = !empty($info['virtualserver_uptime']) ? Ts3Service::formatDuration((int)$info['virtualserver_uptime']) : '–';
            $tsPort = (string)($info['virtualserver_port'] ?? (int)$srv['port']);
            $creator = (string)$ex['created_by_name'] !== '' ? (string)$ex['created_by_name'] : $actorName;
            $createdAt = (int)$ex['created_at'] > 0 ? date('d.m.Y H:i', (int)$ex['created_at']) : '–';
            $statusBadge = !empty($cached['online']) ? '<span class="mnc-pill mnc-pill-ok">Online</span>' : '<span class="mnc-pill">Offline / Noch nicht getestet</span>';

            $metaRows = '<tr class="mnc-ts3-sec"><th colspan="2">Live-Serverdaten &amp; Metadaten</th></tr>'
                . '<tr><td class="mnc-ts3-lbl">TS3 Version</td><td><strong>' . $e($tsVersion) . '</strong></td></tr>'
                . '<tr><td class="mnc-ts3-lbl">TS3 Nutzer</td><td><strong>' . $e($tsClients) . '</strong></td></tr>'
                . '<tr><td class="mnc-ts3-lbl">TS3 Name (Live)</td><td><strong>' . $e($tsLiveName) . '</strong></td></tr>'
                . '<tr><td class="mnc-ts3-lbl">TS3 installiert</td><td>' . $e($tsCreated) . '</td></tr>'
                . '<tr><td class="mnc-ts3-lbl">TS3 zuletzt gestartet (Uptime)</td><td>' . $e($tsUptime) . '</td></tr>'
                . '<tr><td class="mnc-ts3-lbl">TS3 Port</td><td>' . $e($tsPort) . '</td></tr>'
                . '<tr><td class="mnc-ts3-lbl">Ersteller</td><td>' . $e($creator) . '</td></tr>'
                . '<tr><td class="mnc-ts3-lbl">Erstellt am</td><td>' . $e($createdAt) . '</td></tr>'
                . '<tr><td class="mnc-ts3-lbl">Status</td><td>' . $statusBadge . '</td></tr>';
        }

        $editLog = '';
        if ($isEdit && (int)$ex['edit_count'] > 0) {
            $editLog = '<tr><td class="mnc-ts3-lbl">Bearbeitungs-Protokoll</td><td class="mnc-muted">Dieser Server wurde '
                . (int)$ex['edit_count'] . '&times; editiert, zuletzt von <strong>' . $e($ex['updated_by_name']) . '</strong> am '
                . ((int)$ex['updated_at'] > 0 ? date('d.m.Y H:i', (int)$ex['updated_at']) : '–') . '.</td></tr>';
        }

        $testBtn = $isEdit
            ? '<form method="post" action="index.php?route=voice-servers" style="display:inline-block;margin-left:0.5rem;">' . $csrf
                . '<input type="hidden" name="vs_action" value="test_connection"><input type="hidden" name="id" value="' . $id . '">'
                . '<input type="hidden" name="return_tab" value="edit">'
                . '<button type="submit" class="mnc-btn">Verbindung jetzt live testen</button></form>'
            : '';

        $srvType = (string)($srv['service_type'] ?? 'ts3');

        return '<section class="mnc-card">'
            . '<div class="mnc-ts3-card-top"><h2>' . ($isEdit ? 'Teamspeak- / Voice-Server bearbeiten: ' . $e($srv['name']) : 'Neuen Teamspeak- / Discord-Server anlegen') . '</h2>'
            . '<div>' . ($isEdit && $srvType === 'ts3' ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '">Webinterface TS3 öffnen</a> ' : '')
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=voice-servers&amp;tab=list">&laquo; Zurück zur Liste</a></div></div>'
            . '<form method="post" action="index.php?route=voice-servers&amp;tab=edit' . ($id > 0 ? '&amp;id=' . $id : '') . '">'
            . $csrf
            . '<input type="hidden" name="vs_action" value="save_server">'
            . '<input type="hidden" name="id" value="' . $id . '">'
            . '<table class="mnc-table mnc-ts3-edittbl"><tbody>'
            . $metaRows
            . '<tr class="mnc-ts3-sec"><th colspan="2">Basis- &amp; Verbindungsdaten</th></tr>'
            . '<tr><td class="mnc-ts3-lbl">Server-Typ / Version</td><td><select name="service_type"><option value="ts3"' . ($srvType === 'ts3' ? ' selected' : '') . '>TeamSpeak 3</option><option value="discord"' . ($srvType === 'discord' ? ' selected' : '') . '>Discord (Widget-JSON)</option></select></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Aktivieren<div class="mnc-muted">Soll der Server auf der Homepage angezeigt werden?</div></td><td>' . $radio('is_active', (int)($srv['is_active'] ?? 1)) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Navbox<div class="mnc-muted">Soll dieser Server in der Navbox angezeigt werden?</div></td><td>' . $radio('show_nav', (int)$ex['show_nav']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Content-Bereich<div class="mnc-muted">Soll dieser Server in der Vollansicht angezeigt werden?</div></td><td>' . $radio('show_content', (int)$ex['show_content']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Sortierungsnummer</td><td><input type="number" name="sorting" value="' . (int)($srv['sorting'] ?? 1) . '" style="width:90px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">IP / Host vom Server *</td><td><input type="text" name="host" value="' . $e($srv['host'] ?? '') . '" maxlength="160" placeholder="88.99.10.130" style="max-width:320px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Client-Port *<div class="mnc-muted">Standard TS3: 9987</div></td><td><input type="number" name="port" value="' . (int)($srv['port'] ?? 9987) . '" style="width:120px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Telnet- / Query-Port *<div class="mnc-muted">Standard TS3: 10011</div></td><td><input type="number" name="query_port" value="' . (int)($srv['query_port'] ?? 10011) . '" style="width:120px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">ID vom Server (SID) *<div class="mnc-muted">Standard ist 1</div></td><td><input type="number" name="server_uid" value="' . (int)($srv['server_uid'] ?? 1) . '" min="1" style="width:120px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Discord Guild-ID &amp; Invite-URL<div class="mnc-muted">Nur für Typ „Discord“ erforderlich</div></td><td><input type="text" name="guild_id" value="' . $e($srv['guild_id'] ?? '') . '" placeholder="Guild-ID (Ziffern)" style="max-width:190px;"> &nbsp; <input type="url" name="invite_url" value="' . $e($srv['invite_url'] ?? '') . '" placeholder="https://discord.gg/..." style="max-width:260px;"></td></tr>'

            . '<tr class="mnc-ts3-sec"><th colspan="2">Kürzungen in der Navbox &amp; DB-Cache</th></tr>'
            . '<tr><td class="mnc-ts3-lbl">Ab wann soll ein Nick in der Navbox im Channel gekürzt werden?</td><td><input type="number" name="cut_nick" value="' . (int)$ex['cut_nick'] . '" min="0" max="80" style="width:85px;"> Zeichen</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Ab wann soll ein Nick in der Navbox im Subchannel gekürzt werden?</td><td><input type="number" name="cut_subnick" value="' . (int)$ex['cut_subnick'] . '" min="0" max="80" style="width:85px;"> Zeichen</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Ab wann soll ein Channel in der Navbox gekürzt werden?</td><td><input type="number" name="cut_channel" value="' . (int)$ex['cut_channel'] . '" min="0" max="80" style="width:85px;"> Zeichen</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Ab wann soll ein Subchannel in der Navbox gekürzt werden?</td><td><input type="number" name="cut_subchannel" value="' . (int)$ex['cut_subchannel'] . '" min="0" max="80" style="width:85px;"> Zeichen</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Breite vom Table im Content-Bereich<div class="mnc-muted">In Pixel (250px) oder Prozent (100%)</div></td><td><input type="text" name="content_width" value="' . $e($ex['content_width']) . '" style="width:120px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Daten für die Navbox in DB speichern (Cache)<div class="mnc-muted">Serverdaten werden zwischengespeichert und nach dem Intervall erneuert.</div></td><td>' . $radio('use_db_cache', (int)$ex['use_db_cache']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Wann soll eine neue Abfrage zum TS-Server gesendet werden?</td><td><input type="number" name="cache_minutes" value="' . (int)$ex['cache_minutes'] . '" min="1" max="1440" style="width:90px;"> Minuten</td></tr>'

            . '<tr class="mnc-ts3-sec"><th colspan="2">Statistik-Box (Serverinfo)</th></tr>'
            . '<tr><td class="mnc-ts3-lbl">Statistik-Box anzeigen<div class="mnc-muted">Zeigt die Serverinfo-Box neben/unter dem TS3-Baum.</div></td><td>' . $radio('show_stats', (int)$ex['show_stats']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Was soll in der Statistik angezeigt werden?<div class="mnc-muted">STRG/CTRL gedrückt halten für Mehrfachauswahl (alle 85+ virtualserver_* Felder).</div></td><td><select name="stats_fields[]" multiple size="9" style="width:100%;max-width:520px;">' . $statsOpts . '</select></td></tr>'

            . '<tr class="mnc-ts3-sec"><th colspan="2">Maße, Hover &amp; Design-Farben</th></tr>'
            . '<tr><td class="mnc-ts3-lbl">Breite der Navbox<div class="mnc-muted">In Pixel (140px) oder Prozent (100%)</div></td><td><input type="text" name="nav_width" value="' . $e($ex['nav_width']) . '" style="width:120px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Breite der Inputfelder in der Navbox</td><td><input type="text" name="nav_input_width" value="' . $e($ex['nav_input_width']) . '" style="width:120px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Bildgröße für die Navbox (Pixel)</td><td><input type="number" name="icon_size" value="' . (int)$ex['icon_size'] . '" min="11" max="28" style="width:85px;"> px</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Schriftgröße für die Navbox (Pixel)<div class="mnc-muted">Sollte 1–2 px kleiner sein als die Bildgröße.</div></td><td><input type="number" name="font_size" value="' . (int)$ex['font_size'] . '" min="9" max="22" style="width:85px;"> px</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Link in der Navbox zum Content-Bereich</td><td>' . $radio('nav_link_content', (int)$ex['nav_link_content']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Mouseover-Infos vom Client anzeigen</td><td>' . $radio('hover_client', (int)$ex['hover_client']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Mouseover-Infos vom Channel anzeigen</td><td>' . $radio('hover_channel', (int)$ex['hover_channel']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Hintergrundfarbe vom TS Content-Bereich</td><td><input type="text" name="bg_content" value="' . $e($ex['bg_content']) . '" placeholder="#fcfefd (leer = Theme)" style="width:180px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Hintergrundfarbe von der TS Navbox</td><td><input type="text" name="bg_nav" value="' . $e($ex['bg_nav']) . '" placeholder="#ffffff (leer = Theme)" style="width:180px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Schriftfarbe der Channel</td><td><input type="text" name="color_channel" value="' . $e($ex['color_channel']) . '" placeholder="#18231c" style="width:180px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Schriftfarbe der Subchannel</td><td><input type="text" name="color_subchannel" value="' . $e($ex['color_subchannel']) . '" placeholder="#365040" style="width:180px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Schriftfarbe der Clients</td><td><input type="text" name="color_client" value="' . $e($ex['color_client']) . '" placeholder="#1d4ed8" style="width:180px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Schriftart der Channel</td><td><input type="text" name="font_channel" value="' . $e($ex['font_channel']) . '" placeholder="Segoe UI" style="width:220px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Schriftart der Clients</td><td><input type="text" name="font_client" value="' . $e($ex['font_client']) . '" placeholder="Segoe UI" style="width:220px;"></td></tr>'

            . '<tr class="mnc-ts3-sec"><th colspan="2">Name, Join-Optionen, Ausblendungen &amp; Rechte</th></tr>'
            . '<tr><td class="mnc-ts3-lbl">Name vom TS / Server *</td><td><input type="text" name="name" value="' . $e($srv['name'] ?? '') . '" maxlength="120" required placeholder="my.Next Gaming" style="max-width:340px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Kurzbeschreibung (optional)</td><td><input type="text" name="description" value="' . $e($srv['description'] ?? '') . '" maxlength="255" style="max-width:440px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">TS connect<div class="mnc-muted">Sollen die Channel zum Joinen verlinkt sein?</div></td><td>' . $radio('allow_join', (int)$ex['allow_join']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Soll das Server-Passwort im Join-Link verwendet werden?</td><td>' . $radio('join_with_password', (int)$ex['join_with_password']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Passwort vom Server</td><td><input type="password" name="server_password" value="" autocomplete="new-password" placeholder="' . ((string)$ex['server_password'] !== '' ? 'Gespeichert (leer lassen zum Behalten)' : 'Optional') . '" style="max-width:260px;">'
            . ((string)$ex['server_password'] !== '' ? ' <span class="mnc-pill mnc-pill-ok">PW gesetzt</span> <label style="margin-left:0.5rem;"><input type="checkbox" name="clear_server_password" value="1"> Löschen</label>' : '') . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Welche Channel sollen nicht angezeigt werden?<div class="mnc-muted">STRG/CTRL-Mehrfachauswahl (live aus letzter Server-Abfrage)</div></td><td><select name="hidden_channels[]" multiple size="6" style="width:100%;max-width:460px;">' . $chOpts . '</select></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Welche Subchannel sollen nicht angezeigt werden?<div class="mnc-muted">STRG/CTRL-Mehrfachauswahl</div></td><td><select name="hidden_subchannels[]" multiple size="6" style="width:100%;max-width:460px;">' . $subOpts . '</select></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Welche Nicknamen sollen nicht angezeigt werden?<div class="mnc-muted">Einen Nicknamen pro Zeile (exakte Schreibweise).</div></td><td><textarea name="hidden_nicks" rows="4" style="width:100%;max-width:460px;">' . $e(implode("\n", (array)$ex['hidden_nicks'])) . '</textarea></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Icon-Set Content / Icon-Set Navbox</td><td>'
            . '<select name="icon_set_content"><option value="svg-classic"' . ((string)$ex['icon_set_content'] === 'svg-classic' ? ' selected' : '') . '>Clean-Room TS3-SVG (Klassisch)</option><option value="svg-compact"' . ((string)$ex['icon_set_content'] === 'svg-compact' ? ' selected' : '') . '>Clean-Room TS3-SVG (Kompakt)</option></select> &nbsp; '
            . '<select name="icon_set_nav"><option value="svg-classic"' . ((string)$ex['icon_set_nav'] === 'svg-classic' ? ' selected' : '') . '>Clean-Room TS3-SVG (Klassisch)</option><option value="svg-compact"' . ((string)$ex['icon_set_nav'] === 'svg-compact' ? ' selected' : '') . '>Clean-Room TS3-SVG (Kompakt)</option></select></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Status Content-Bereich<div class="mnc-muted">Mindeststatus für die Vollansicht</div></td><td><select name="min_role_content">' . $roleOpts((string)$ex['min_role_content']) . '</select></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Status Navbox<div class="mnc-muted">Mindeststatus für die Navbox</div></td><td><select name="min_role_nav">' . $roleOpts((string)$ex['min_role_nav']) . '</select></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Interne Notiz</td><td><textarea name="internal_note" rows="3" style="width:100%;max-width:460px;">' . $e($ex['internal_note']) . '</textarea></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Mouseover-Infotext beim Servernamen</td><td><textarea name="hover_info_text" rows="3" style="width:100%;max-width:460px;">' . $e($ex['hover_info_text']) . '</textarea></td></tr>'
            . $editLog

            . '<tr class="mnc-ts3-sec"><th colspan="2">Webinterface Login (ServerQuery-Zugang)</th></tr>'
            . '<tr><td class="mnc-ts3-lbl">Benutzername</td><td><input type="text" name="web_user" value="' . $e($ex['web_user']) . '" maxlength="64" placeholder="serveradmin" style="max-width:260px;"></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">Passwort</td><td><input type="password" name="web_password" value="" autocomplete="new-password" placeholder="' . ((string)$ex['web_password'] !== '' ? 'Gespeichert (leer lassen zum Behalten)' : 'ServerQuery-Passwort') . '" style="max-width:260px;">'
            . ((string)$ex['web_password'] !== '' ? ' <span class="mnc-pill mnc-pill-ok">PW ist gesetzt</span> <label style="margin-left:0.5rem;"><input type="checkbox" name="clear_web_password" value="1"> Löschen</label>' : '') . '</td></tr>'
            . '</tbody></table>'
            . '<div style="margin-top:1rem;display:flex;gap:0.6rem;flex-wrap:wrap;align-items:center;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Server speichern</button>'
            . '<a class="mnc-btn" href="index.php?route=voice-servers&amp;tab=list">Abbrechen</a>'
            . '</div></form>'
            . ($testBtn !== '' ? '<div style="margin-top:0.65rem;">' . $testBtn . '</div>' : '')
            . '</section>';
    }

    /**
     * Tab 3: Komplettes TS3 Webinterface (Login-Maske + 2-Spalten-Live-Dashboard mit Live-Baum,
     * Schnellaktionen, ServerQuery-Konsole, 110+ durchsuchbaren Befehls-Vorlagen & 4 Join-Feldern).
     *
     * @param array<string, mixed>|null $srv
     * @param list<array<string, mixed>> $servers
     * @param array<string, mixed> $snap
     */
    private static function renderWebTab(?array $srv, array $servers, array $snap): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $csrf = self::csrfInput();

        if ($srv === null) {
            return '<section class="mnc-card"><h2>TS3 Webinterface</h2><p class="mnc-muted">Bitte zuerst einen TeamSpeak-3-Server anlegen.</p>'
                . '<a class="mnc-btn mnc-btn-primary" href="index.php?route=voice-servers&amp;tab=edit">+ Neuen Server anlegen</a></section>';
        }

        $id = (int)$srv['id'];
        $ex = Ts3Service::decodeExtra($srv);
        $sess = is_array($_SESSION['mnc_ts3_web'][$id] ?? null) ? $_SESSION['mnc_ts3_web'][$id] : [];
        $loggedIn = !empty($sess['logged_in']);
        $info = is_array($snap['info'] ?? null) ? $snap['info'] : [];
        $channels = is_array($snap['channels'] ?? null) ? $snap['channels'] : [];
        $clients = is_array($snap['clients'] ?? null) ? $snap['clients'] : [];
        $sgMap = is_array($snap['server_groups'] ?? null) ? $snap['server_groups'] : [];
        $cgMap = is_array($snap['channel_groups'] ?? null) ? $snap['channel_groups'] : [];

        // Server-Auswahl, falls mehrere TS3-Server existieren
        $srvPicker = '';
        $ts3List = array_values(array_filter($servers, static fn(array $r): bool => (string)$r['service_type'] === 'ts3'));
        if (count($ts3List) > 1) {
            $srvPicker = '<select onchange="location.href=\'index.php?route=voice-servers&tab=web&id=\'+this.value;" style="max-width:240px;">';
            foreach ($ts3List as $ts) {
                $srvPicker .= '<option value="' . (int)$ts['id'] . '"' . ((int)$ts['id'] === $id ? ' selected' : '') . '>' . $e($ts['name']) . '</option>';
            }
            $srvPicker .= '</select>';
        }

        // 1) Webinterface Login-Maske (immer oben kompakt oder prominent wenn nicht angemeldet)
        $hasDbPw = (string)$ex['web_password'] !== '';
        $loginCard = '<section class="mnc-card">'
            . '<div class="mnc-ts3-card-top"><h2>Webinterface Login (ServerQuery)</h2>'
            . '<div style="display:flex;gap:0.5rem;align-items:center;">' . $srvPicker
            . ($hasDbPw ? '<span class="mnc-pill mnc-pill-ok">PW ist in DB gesetzt</span>' : '<span class="mnc-pill">Kein DB-PW gespeichert</span>')
            . ($loggedIn ? '<span class="mnc-pill mnc-pill-ok">Verbunden</span>' : '')
            . '</div></div>'
            . '<form method="post" action="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '">' . $csrf
            . '<input type="hidden" name="vs_action" value="web_login"><input type="hidden" name="id" value="' . $id . '">'
            . '<div class="mnc-ts3-login-grid">'
            . '<label class="mnc-field"><span>IP / Host</span><input type="text" name="web_host" value="' . $e((string)($sess['host'] ?? $srv['host'])) . '" required></label>'
            . '<label class="mnc-field"><span>Query-Port</span><input type="number" name="web_qport" value="' . (int)($sess['query_port'] ?? $srv['query_port']) . '" required></label>'
            . '<label class="mnc-field"><span>Server-ID</span><input type="number" name="web_sid" value="' . (int)($sess['sid'] ?? ($srv['server_uid'] ?? 1)) . '" min="1" required></label>'
            . '<label class="mnc-field"><span>Benutzername</span><input type="text" name="web_user" value="' . $e((string)($sess['user'] ?? $ex['web_user'])) . '" autocomplete="username" required></label>'
            . '<label class="mnc-field"><span>Passwort</span><input type="password" name="web_pass" value="" autocomplete="current-password" placeholder="' . ($hasDbPw ? 'Leer lassen für gespeichertes PW' : 'Passwort eingeben') . '"></label>'
            . '<div style="display:flex;gap:0.45rem;align-items:flex-end;padding-bottom:0.15rem;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Verbinden</button>'
            . '</div></div></form></section>';

        // 2) Live-Dashboard Header
        $online = !empty($snap['online']);
        $uptimeStr = !empty($info['virtualserver_uptime']) ? Ts3Service::formatDuration((int)$info['virtualserver_uptime']) : '–';
        $updatedStr = !empty($snap['cached_at']) ? date('H:i:s', (int)$snap['cached_at']) : date('H:i:s');
        $slotText = $online ? ((int)($snap['clients_online'] ?? 0) . ' / ' . (int)($snap['max_clients'] ?? 0) . ' Slots') : 'Offline';

        $logoutBtn = $loggedIn
            ? '<form method="post" action="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '" style="display:inline-block;">' . $csrf
                . '<input type="hidden" name="vs_action" value="web_logout"><input type="hidden" name="id" value="' . $id . '">'
                . '<button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Abmelden</button></form>'
            : '';

        $hero = '<section class="mnc-card mnc-ts3-web-hero">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">'
            . '<div><div style="display:flex;align-items:center;gap:0.5rem;font-size:1.15rem;font-weight:800;">'
            . '<span class="mnc-ts3-dot ' . ($online ? 'is-on' : 'is-off') . '"></span>'
            . '<span>Webinterface Teamspeak 3 &ndash; ' . $e($srv['name']) . '</span></div>'
            . '<div class="mnc-muted" style="margin-top:0.25rem;display:flex;flex-wrap:wrap;gap:0.65rem;align-items:center;">'
            . '<span class="mnc-pill ' . ($online ? 'mnc-pill-ok' : 'mnc-pill-danger') . '">' . $e($slotText) . '</span>'
            . '<span><strong>' . count($channels) . ' Kanäle</strong></span>'
            . '<span><code>' . $e($srv['host'] . ':' . (int)$srv['port']) . '</code> (Query ' . (int)$srv['query_port'] . ' / SID ' . (int)($srv['server_uid'] ?? 1) . ')</span>'
            . '<span>Uptime: ' . $e($uptimeStr) . '</span>'
            . '<span>Stand: ' . $e($updatedStr) . '</span>'
            . '</div></div>'
            . '<div style="display:flex;gap:0.45rem;flex-wrap:wrap;">'
            . '<a class="mnc-btn mnc-btn-sm" href="#mnc-ts3-help-box" onclick="var el=document.getElementById(\'mnc-ts3-help-box\');el.open=!el.open;return false;">ServerQuery-Hilfe</a>'
            . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '&amp;refresh=1">&#8635; Aktualisieren</a>'
            . $logoutBtn
            . '</div></div></section>';

        // 3) Live-Baum (linke Spalte) inkl. Client-Schnellaktionen (Anstupsen / PN / Move / Kick)
        $treeNodes = Ts3Service::buildChannelTree($channels, $clients, $ex);
        $chSelectOpts = '';
        foreach ($channels as $ch) {
            $chSelectOpts .= '<option value="' . (int)($ch['cid'] ?? 0) . '">' . $e((string)($ch['channel_name'] ?? '')) . '</option>';
        }
        $treeHtml = self::renderWebTreeNodes($treeNodes, $srv, $sgMap, $cgMap, $id, $csrf, $chSelectOpts);
        if ($treeHtml === '') {
            $treeHtml = '<p class="mnc-muted">' . $e((string)($snap['error'] ?? 'Keine Live-Kanäle geladen. Klicke oben auf „Aktualisieren“ oder „Verbinden“.')) . '</p>';
        }

        // 4) Befehls-Vorlagen (alle 110+ TS3-ServerQuery-Befehle)
        $cmdHtml = '';
        foreach (Ts3Service::WEB_COMMANDS as $label => $meta) {
            $cmdHtml .= '<button type="button" class="mnc-ts3-cmd-chip" data-cmd="' . $e($meta['cmd']) . '" data-search="' . $e(strtolower($label . ' ' . $meta['cat'] . ' ' . $meta['cmd'])) . '">'
                . '<span>' . $e($label) . '</span><small>' . $e($meta['cat']) . '</small></button>';
        }

        $lastCmd = (string)($sess['last_cmd'] ?? 'serverinfo');
        $lastOut = (string)($sess['last_out'] ?? '');
        $welcomeMsg = (string)($info['virtualserver_welcomemessage'] ?? '–');
        $bannerImg = (string)($info['virtualserver_hostbanner_gfx_url'] ?? '');
        $bannerUrl = (string)($info['virtualserver_hostbanner_url'] ?? '');
        $bannerBlock = '';
        if ($bannerImg !== '' && preg_match('#^https?://#i', $bannerImg) === 1) {
            $imgTag = '<img src="' . $e($bannerImg) . '" alt="TS3 Host-Banner" style="max-width:100%;max-height:80px;border-radius:6px;display:block;margin-bottom:0.5rem;">';
            $bannerBlock = ($bannerUrl !== '' && preg_match('#^https?://#i', $bannerUrl) === 1)
                ? '<a href="' . $e($bannerUrl) . '" target="_blank" rel="noopener noreferrer">' . $imgTag . '</a>'
                : $imgTag;
        }

        $dashboard = '<div class="mnc-ts3-web-grid">'
            // LINKE SPALTE: LIVE-BAUM + GLOBALE NACHRICHT
            . '<section class="mnc-card">'
            . '<div class="mnc-ts3-card-top"><h2>Live-Baum (Klick auf Channel = Beitreten)</h2>'
            . '<div style="display:flex;gap:0.35rem;flex-wrap:wrap;">'
            . '<input type="search" id="mnc-ts3w-search" placeholder="Suchen..." style="width:135px;padding:0.25rem 0.45rem;font-size:0.82rem;">'
            . '<button type="button" class="mnc-btn mnc-btn-sm" id="mnc-ts3w-occ">Belegt</button>'
            . '<button type="button" class="mnc-btn mnc-btn-sm" id="mnc-ts3w-fold">Zuklappen</button>'
            . '</div></div>'
            . '<div id="mnc-ts3w-tree" class="mnc-ts3-tree-box">'
            . '<div class="mnc-ts3-trow is-srv">' . Ts3Service::ts3Icon('server', 16) . ' <strong>' . $e($srv['name']) . '</strong>'
            . '<span class="mnc-ts3-tmeta">SID ' . (int)($srv['server_uid'] ?? 1) . ' &middot; ' . $e($slotText) . '</span></div>'
            . $treeHtml
            . '</div>'
            // Globale Server-Nachricht
            . '<form method="post" action="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '" style="margin-top:0.85rem;padding-top:0.75rem;border-top:1px solid var(--mnc-border, #d2e2d8);">'
            . $csrf
            . '<input type="hidden" name="vs_action" value="web_quick"><input type="hidden" name="id" value="' . $id . '">'
            . '<input type="hidden" name="quick_type" value="server_msg">'
            . '<label class="mnc-field"><span>Schnell-Nachricht an gesamten Server (sendtextmessage):</span>'
            . '<div style="display:flex;gap:0.45rem;"><input type="text" name="quick_msg" placeholder="Nachricht an alle TS3-Nutzer senden..." required style="flex:1;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">An Server senden</button></div></label></form>'
            . '</section>'

            // RECHTE SPALTE: 3 KARTEN (Konsole, 110+ Befehls-Vorlagen, Verbinden & Serverinfo)
            . '<div style="display:flex;flex-direction:column;gap:1rem;">'

            // Karte 1: ServerQuery-Konsole
            . '<section class="mnc-card" style="margin:0;">'
            . '<div class="mnc-ts3-card-top"><h2>1. ServerQuery-Konsole</h2><span class="mnc-muted">TS3 ' . $e((string)($snap['version'] ?? '')) . '</span></div>'
            . '<form method="post" action="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '">' . $csrf
            . '<input type="hidden" name="vs_action" value="web_exec"><input type="hidden" name="id" value="' . $id . '">'
            . '<textarea id="mnc-ts3w-console" name="console_cmd" rows="4" class="mnc-ts3-console" placeholder="ServerQuery-Befehl eingeben (z. B. serverinfo, clientlist, gm msg=Hallo\sWelt)...">' . $e($lastCmd) . '</textarea>'
            . '<div style="display:flex;gap:0.5rem;margin-top:0.55rem;align-items:center;">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Ausführen</button>'
            . '<button type="button" class="mnc-btn mnc-btn-sm" onclick="document.getElementById(\'mnc-ts3w-console\').value=\'\';">Leeren</button>'
            . '<span class="mnc-muted" style="font-size:0.78rem;">Mehrere Befehle zeilenweise möglich.</span>'
            . '</div></form>'
            . ($lastOut !== '' ? '<pre class="mnc-ts3-out">' . $e($lastOut) . '</pre>' : '')
            . '</section>'

            // Karte 2: 110+ Befehls-Vorlagen mit Suchfilter
            . '<section class="mnc-card" style="margin:0;">'
            . '<div class="mnc-ts3-card-top"><h2>2. Befehls-Vorlagen (' . count(Ts3Service::WEB_COMMANDS) . ' Befehle)</h2>'
            . '<input type="search" id="mnc-ts3w-cmdfilter" placeholder="Befehl filtern..." style="width:170px;padding:0.25rem 0.5rem;font-size:0.82rem;"></div>'
            . '<div id="mnc-ts3w-cmds" class="mnc-ts3-cmd-grid">' . $cmdHtml . '</div>'
            . '</section>'

            // Karte 3: Verbinden & Serverinfo (4 Join-Felder)
            . '<section class="mnc-card" style="margin:0;">'
            . '<div class="mnc-ts3-card-top"><h2>3. Verbinden &amp; Serverinfo</h2></div>'
            . $bannerBlock
            . '<div class="mnc-ts3-welcome-box"><strong>Willkommensnachricht:</strong> ' . $e($welcomeMsg) . '</div>'
            . '<div class="mnc-grid-2">'
            . '<label class="mnc-field"><span>Nick:</span><input type="text" id="mnc-ts3w-nick" placeholder="Dein Nickname"></label>'
            . '<label class="mnc-field"><span>Server-Passwort:</span><input type="password" id="mnc-ts3w-spw" placeholder="Optional" autocomplete="off"></label>'
            . '<label class="mnc-field"><span>Channel-Passwort:</span><input type="password" id="mnc-ts3w-cpw" placeholder="Optional" autocomplete="off"></label>'
            . '<label class="mnc-field"><span>Token (Privilege-Key):</span><input type="text" id="mnc-ts3w-tok" placeholder="Optionaler Privilege-Key" autocomplete="off"></label>'
            . '</div>'
            . '<p class="mnc-muted" style="margin:0.5rem 0 0;font-size:0.78rem;">Klicke links auf einen beliebigen Channel, um direkt mit diesen Zugangsdaten per <code>ts3server://</code> beizutreten.</p>'
            . '</section>'

            // Aufklappbare ServerQuery-Hilfe
            . '<details id="mnc-ts3-help-box" class="mnc-card" style="margin:0;"><summary style="cursor:pointer;font-weight:700;">ServerQuery-Kurzhilfe (Escaping &amp; Beispiele)</summary>'
            . '<div style="margin-top:0.55rem;font-size:0.84rem;line-height:1.55;">'
            . 'Leerzeichen in Parametern werden bei TeamSpeak 3 als <code>\\s</code> escaped, Schrägstriche als <code>\\/</code> und Pipes als <code>\\p</code>.<br>'
            . 'Beispiele: <code>gm msg=Server\\swird\\sgewartet</code> &middot; <code>clientpoke clid=5 msg=Bitte\\sChannel\\swechseln</code> &middot; <code>tokenadd tokentype=0 tokenid1=6 tokenid2=0 tokendescription=Admin</code>.'
            . '</div></details>'
            . '</div></div>';

        $js = '<script>(function(){'
            . 'var host=' . json_encode((string)$srv['host']) . ',port=' . (int)$srv['port'] . ';'
            . 'document.querySelectorAll(".mnc-ts3-cmd-chip").forEach(function(b){b.addEventListener("click",function(){var ta=document.getElementById("mnc-ts3w-console");if(ta){ta.value=b.getAttribute("data-cmd")||"";ta.focus();}});});'
            . 'var cf=document.getElementById("mnc-ts3w-cmdfilter");if(cf){cf.addEventListener("input",function(){var q=cf.value.toLowerCase().trim();document.querySelectorAll(".mnc-ts3-cmd-chip").forEach(function(b){b.style.display=(!q||(b.getAttribute("data-search")||"").indexOf(q)!==-1)?"":"none";});});}'
            . 'document.querySelectorAll("[data-ts3w-join-cid]").forEach(function(a){a.addEventListener("click",function(ev){ev.preventDefault();var cid=a.getAttribute("data-ts3w-join-cid");var q=["port="+port,"cid="+cid];var n=document.getElementById("mnc-ts3w-nick"),sp=document.getElementById("mnc-ts3w-spw"),cp=document.getElementById("mnc-ts3w-cpw"),tk=document.getElementById("mnc-ts3w-tok");if(n&&n.value.trim())q.push("nickname="+encodeURIComponent(n.value.trim()));if(sp&&sp.value)q.push("password="+encodeURIComponent(sp.value));if(cp&&cp.value)q.push("channelpassword="+encodeURIComponent(cp.value));if(tk&&tk.value.trim())q.push("token="+encodeURIComponent(tk.value.trim()));location.href="ts3server://"+encodeURIComponent(host)+"?"+q.join("&");});});'
            . 'var sr=document.getElementById("mnc-ts3w-search"),ob=document.getElementById("mnc-ts3w-occ"),fb=document.getElementById("mnc-ts3w-fold"),onlyOcc=false,folded=false;'
            . 'function applyF(){var q=sr?sr.value.toLowerCase().trim():"";document.querySelectorAll("#mnc-ts3w-tree [data-ts3-node]").forEach(function(el){var txt=(el.getAttribute("data-ts3-text")||"").toLowerCase();var cnt=parseInt(el.getAttribute("data-ts3-cnt")||"0",10);var dep=parseInt(el.getAttribute("data-ts3-depth")||"0",10);var ok=(!q||txt.indexOf(q)!==-1)&&(!onlyOcc||cnt>0)&&(!folded||dep===0);el.style.display=ok?"":"none";});}'
            . 'if(sr)sr.addEventListener("input",applyF);'
            . 'if(ob)ob.addEventListener("click",function(){onlyOcc=!onlyOcc;ob.classList.toggle("mnc-btn-primary",onlyOcc);applyF();});'
            . 'if(fb)fb.addEventListener("click",function(){folded=!folded;fb.textContent=folded?"Aufklappen":"Zuklappen";applyF();});'
            . '})();</script>';

        return $loginCard . $hero . $dashboard . $js;
    }

    /** @param list<array<string, mixed>> $nodes */
    private static function renderWebTreeNodes(array $nodes, array $srv, array $sgMap, array $cgMap, int $id, string $csrf, string $chSelectOpts): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $html = '';
        foreach ($nodes as $node) {
            $ch = $node['channel'];
            $cid = (int)($ch['cid'] ?? 0);
            $depth = (int)$node['depth'];
            $total = (int)$node['total_clients'];
            $name = (string)($ch['channel_name'] ?? '');
            $pad = 8 + $depth * 18;
            $chIcon = Ts3Service::channelStatusIcon($ch, 14);

            $html .= '<div class="mnc-ts3-trow" data-ts3-node="ch" data-ts3-depth="' . $depth . '" data-ts3-cnt="' . $total . '" data-ts3-text="' . $e($name) . '" style="padding-left:' . $pad . 'px;">'
                . ($depth > 0 ? '<span class="mnc-muted">&#9492;</span>' : '')
                . $chIcon
                . '<a href="#" data-ts3w-join-cid="' . $cid . '" style="font-weight:' . ($depth === 0 ? '700' : '500') . ';text-decoration:none;color:inherit;">' . $e($name) . '</a>'
                . '<span class="mnc-ts3-tmeta">CID ' . $cid . ($total > 0 ? ' &middot; ' . $total . ' online' : '') . '</span></div>';

            foreach ($node['clients'] as $cl) {
                $clid = (int)($cl['clid'] ?? 0);
                $nick = (string)($cl['client_nickname'] ?? '');
                $badges = Ts3Service::clientBadgesHtml($cl, $sgMap, $cgMap);
                $cPad = $pad + 20;
                $html .= '<div class="mnc-ts3-trow is-usr" data-ts3-node="usr" data-ts3-depth="' . ($depth + 1) . '" data-ts3-cnt="1" data-ts3-text="' . $e($nick . ' ' . $name) . '" style="padding-left:' . $cPad . 'px;">'
                    . Ts3Service::clientStatusIcon($cl, 13)
                    . '<span>' . $e($nick) . '</span>' . $badges
                    . '<span class="mnc-ts3-tmeta">'
                    . '<form method="post" action="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '" class="mnc-ts3-ifrm" onsubmit="var m=prompt(\'Anstups-Nachricht an ' . $e($nick) . ':\',\'Hallo!\');if(!m)return false;this.quick_msg.value=m;return true;">'
                    . $csrf . '<input type="hidden" name="vs_action" value="web_quick"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="quick_type" value="poke"><input type="hidden" name="clid" value="' . $clid . '"><input type="hidden" name="quick_msg" value="">'
                    . '<button type="submit" class="mnc-ts3-qbtn">Anstupsen</button></form>'
                    . '<form method="post" action="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '" class="mnc-ts3-ifrm" onsubmit="var m=prompt(\'Private Nachricht an ' . $e($nick) . ':\',\'\');if(!m)return false;this.quick_msg.value=m;return true;">'
                    . $csrf . '<input type="hidden" name="vs_action" value="web_quick"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="quick_type" value="pm"><input type="hidden" name="clid" value="' . $clid . '"><input type="hidden" name="quick_msg" value="">'
                    . '<button type="submit" class="mnc-ts3-qbtn">PN</button></form>'
                    . '<form method="post" action="index.php?route=voice-servers&amp;tab=web&amp;id=' . $id . '" class="mnc-ts3-ifrm" onsubmit="var r=prompt(\'Kick-Grund für ' . $e($nick) . ':\',\'Gekickt durch Admin\');if(r===null)return false;this.quick_msg.value=r;return true;">'
                    . $csrf . '<input type="hidden" name="vs_action" value="web_quick"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="quick_type" value="kick"><input type="hidden" name="clid" value="' . $clid . '"><input type="hidden" name="quick_msg" value="">'
                    . '<button type="submit" class="mnc-ts3-qbtn is-red">Kick</button></form>'
                    . '</span></div>';
            }

            if ($node['children'] !== []) {
                $html .= self::renderWebTreeNodes($node['children'], $srv, $sgMap, $cgMap, $id, $csrf, $chSelectOpts);
            }
        }
        return $html;
    }

    /**
     * Tab `preview`: Direkte ACP-Live-Vorschau.
     *
     * @param array<string, mixed>|null $srv
     * @param array<string, mixed> $snap
     */
    private static function renderPreviewTab(?array $srv, array $snap): string
    {
        if ($srv === null) {
            return '<section class="mnc-card"><p class="mnc-muted">Server nicht gefunden.</p></section>';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $id = (int)$srv['id'];
        $online = !empty($snap['online']);
        $channels = is_array($snap['channels'] ?? null) ? $snap['channels'] : [];
        $clients = is_array($snap['clients'] ?? null) ? $snap['clients'] : [];
        $ex = Ts3Service::decodeExtra($srv);
        $nodes = Ts3Service::buildChannelTree($channels, $clients, $ex);

        $renderSimple = static function (array $list) use (&$renderSimple, $e, $snap): string {
            $out = '';
            foreach ($list as $n) {
                $ch = $n['channel'];
                $pad = 8 + (int)$n['depth'] * 18;
                $out .= '<div class="mnc-ts3-trow" style="padding-left:' . $pad . 'px;">'
                    . Ts3Service::channelStatusIcon($ch, 14) . ' <span>' . $e((string)($ch['channel_name'] ?? '')) . '</span></div>';
                foreach ($n['clients'] as $cl) {
                    $out .= '<div class="mnc-ts3-trow is-usr" style="padding-left:' . ($pad + 18) . 'px;">'
                        . Ts3Service::clientStatusIcon($cl, 13) . ' <span>' . $e((string)($cl['client_nickname'] ?? '')) . '</span>'
                        . Ts3Service::clientBadgesHtml($cl, (array)($snap['server_groups'] ?? []), (array)($snap['channel_groups'] ?? []))
                        . '</div>';
                }
                if ($n['children'] !== []) {
                    $out .= $renderSimple($n['children']);
                }
            }
            return $out;
        };

        return '<section class="mnc-card">'
            . '<div class="mnc-ts3-card-top"><h2>Live-Vorschau: ' . $e($srv['name']) . '</h2>'
            . '<div><a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=voice-servers&amp;tab=preview&amp;id=' . $id . '&amp;refresh=1">&#8635; Neu abfragen</a> '
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=voice-servers&amp;tab=list">&laquo; Zurück</a></div></div>'
            . '<p style="margin-top:0;">Status: ' . ($online ? '<span class="mnc-pill mnc-pill-ok">Online</span>' : '<span class="mnc-pill mnc-pill-danger">Offline</span>')
            . (!empty($snap['error']) ? ' &middot; <span class="mnc-muted">' . $e($snap['error']) . '</span>' : '') . '</p>'
            . '<div class="mnc-ts3-tree-box">' . ($nodes !== [] ? $renderSimple($nodes) : '<p class="mnc-muted">Keine Kanäle empfangen.</p>') . '</div>'
            . '</section>';
    }

    /**
     * Tab 4: Globale Konfiguration (1:1 alle Original-Optionen).
     *
     * @param array<string, mixed> $cfg
     */
    private static function renderConfigTab(array $cfg): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $csrf = self::csrfInput();
        $radio = static function (string $name, int $cur, string $l1 = 'Ja', string $l0 = 'Nein'): string {
            return '<label style="margin-right:1.2rem;"><input type="radio" name="' . $name . '" value="1"' . ($cur === 1 ? ' checked' : '') . '> ' . $l1 . '</label>'
                . '<label><input type="radio" name="' . $name . '" value="0"' . ($cur === 0 ? ' checked' : '') . '> ' . $l0 . '</label>';
        };

        return '<section class="mnc-card">'
            . '<div class="mnc-ts3-card-top"><h2>Globale Einstellungen – TeamSpeak 3 Viewer</h2></div>'
            . '<form method="post" action="index.php?route=voice-servers&amp;tab=config">' . $csrf
            . '<input type="hidden" name="vs_action" value="save_config">'
            . '<table class="mnc-table mnc-ts3-edittbl"><tbody>'
            . '<tr><td class="mnc-ts3-lbl">1. TS3 Viewer aktivieren<div class="mnc-muted">Aktiviert oder deaktiviert das komplette Modul im Frontend und in der Navbox.</div></td><td>' . $radio('enabled', (int)$cfg['enabled']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">2. Ausgabe Navbox<div class="mnc-muted">Darstellung, wenn mehrere Voice-Server für die Navbox aktiv sind.</div></td><td>'
            . '<label style="margin-right:1.2rem;"><input type="radio" name="nav_mode" value="dropdown"' . ((string)$cfg['nav_mode'] === 'dropdown' ? ' checked' : '') . '> Ausgabe über Dropdown</label>'
            . '<label><input type="radio" name="nav_mode" value="list"' . ((string)$cfg['nav_mode'] !== 'dropdown' ? ' checked' : '') . '> Auswahl untereinander</label></td></tr>'
            . '<tr><td class="mnc-ts3-lbl">3. Soll die Navbox klappbar sein?<div class="mnc-muted">Besucher können den Viewer in der Seitenbox auf- und zuklappen.</div></td><td>' . $radio('nav_foldable', (int)$cfg['nav_foldable']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">4. Bot-Schutz in der Navbox<div class="mnc-muted">Bei Suchmaschinen-Bots wird kein TS3 Viewer in der Navbox gerendert.</div></td><td>' . $radio('bot_protection', (int)$cfg['bot_protection']) . '</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">5. AJAX Auto-Update-Intervall (Sekunden)<div class="mnc-muted">Automatische Live-Aktualisierung ohne Seitenreload (Standard: 20 Sek.).</div></td><td><input type="number" name="ajax_interval" value="' . (int)$cfg['ajax_interval'] . '" min="5" max="300" style="width:95px;"> Sekunden</td></tr>'
            . '<tr><td class="mnc-ts3-lbl">6. Link für Button „Serverdaten“<div class="mnc-muted">Zielseite für die Zugangsdaten / Teamspeak-FAQs (Standard: index.php?route=faq).</div></td><td><input type="text" name="serverdata_url" value="' . $e((string)$cfg['serverdata_url']) . '" style="max-width:340px;"></td></tr>'
            . '</tbody></table>'
            . '<div style="margin-top:1rem;"><button type="submit" class="mnc-btn mnc-btn-primary">Konfiguration speichern</button></div>'
            . '</form></section>';
    }

    private static function csrfInput(): string
    {
        return '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . Security::escape(Security::csrfToken()) . '">';
    }

    private static function renderStyles(): string
    {
        return '<style>'
            . '.mnc-ts3-tabs{display:flex;gap:0.45rem;flex-wrap:wrap;margin-bottom:1rem;border-bottom:2px solid var(--mnc-border,#d2e2d8);padding-bottom:0.55rem;}'
            . '.mnc-ts3-tab{padding:0.42rem 0.85rem;border-radius:6px;text-decoration:none;font-weight:700;font-size:0.88rem;color:var(--mnc-text,#18231c);background:var(--mnc-surface-2,#f3f8f5);border:1px solid var(--mnc-border,#cbd9d0);}'
            . '.mnc-ts3-tab.is-active{background:var(--mnc-primary,#1f6e38);color:#fff;border-color:var(--mnc-primary,#144d26);}'
            . '.mnc-ts3-tab-ext{margin-left:auto;}'
            . '.mnc-ts3-card-top{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.6rem;margin-bottom:0.8rem;}'
            . '.mnc-ts3-card-top h2{margin:0;font-size:1.05rem;}'
            . '.mnc-ts3-act-icons{display:inline-flex;align-items:center;gap:0.45rem;}'
            . '.mnc-ts3-ifrm{display:inline;margin:0;padding:0;}'
            . '.mnc-ts3-ibtn{background:none;border:0;padding:0;cursor:pointer;display:inline-flex;align-items:center;}'
            . '.mnc-ts3-edittbl .mnc-ts3-sec th{background:var(--mnc-acp-th-top,rgba(31,110,56,0.1));color:var(--mnc-acp-th-text,var(--mnc-primary,#144d26));font-size:0.84rem;text-transform:uppercase;letter-spacing:0.04em;}'
            . '.mnc-ts3-lbl{width:38%;font-weight:600;vertical-align:top;}'
            . '.mnc-ts3-login-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:0.65rem;align-items:end;}'
            . '.mnc-ts3-dot{width:11px;height:11px;border-radius:50%;display:inline-block;}'
            . '.mnc-ts3-dot.is-on{background:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,0.28);}'
            . '.mnc-ts3-dot.is-off{background:#dc2626;box-shadow:0 0 0 3px rgba(220,38,38,0.22);}'
            . '.mnc-ts3-web-grid{display:grid;grid-template-columns:minmax(320px,0.95fr) minmax(360px,1.05fr);gap:1rem;align-items:start;}'
            . '@media(max-width:960px){.mnc-ts3-web-grid{grid-template-columns:1fr;}}'
            . '.mnc-ts3-tree-box{border:1px solid var(--mnc-border,#d2e2d8);border-radius:7px;padding:0.5rem;max-height:540px;overflow:auto;background:var(--mnc-surface,#fff);}'
            . '.mnc-ts3-trow{display:flex;align-items:center;gap:0.38rem;padding:0.24rem 0.45rem;border-radius:4px;font-size:0.86rem;}'
            . '.mnc-ts3-trow:hover{background:var(--mnc-acp-hover,rgba(31,110,56,0.07));}'
            . '.mnc-ts3-trow.is-srv{background:var(--mnc-acp-accent-soft,rgba(31,110,56,0.12));margin-bottom:0.3rem;padding:0.4rem 0.55rem;}'
            . '.mnc-ts3-trow.is-usr{font-weight:600;color:#1d4ed8;}'
            . '.mnc-ts3-tmeta{margin-left:auto;display:inline-flex;align-items:center;gap:0.28rem;font-size:0.75rem;color:var(--mnc-muted,#5c7063);}'
            . '.mnc-ts3-qbtn{padding:0.12rem 0.4rem;border-radius:4px;font-size:0.72rem;font-weight:700;border:1px solid var(--mnc-acp-border,#bfd7c7);background:var(--mnc-acp-accent-soft,#f3faf5);color:var(--mnc-acp-th-text,#144d26);cursor:pointer;}'
            . '.mnc-ts3-qbtn.is-red{border-color:#fecaca;background:#fef2f2;color:#b91c1c;}'
            . '.mnc-ts3-gb{display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:3px;font-size:9.5px;font-weight:800;color:#fff;}'
            . '.mnc-ts3-gb-sq{background:#7c3aed;}.mnc-ts3-gb-sa{background:#dc2626;}.mnc-ts3-gb-ca{background:#d97706;}.mnc-ts3-gb-op{background:#0284c7;}.mnc-ts3-gb-vo{background:#16a34a;}'
            . '.mnc-ts3-flag{display:inline-flex;align-items:center;}'
            . '.mnc-ts3-ico{vertical-align:-2px;flex-shrink:0;}'
            . '.mnc-ts3-console{width:100%;font-family:Consolas,monospace;font-size:0.84rem;background:#0f172a;color:#86efac;border:1px solid #334155;border-radius:6px;padding:0.55rem 0.7rem;}'
            . '.mnc-ts3-out{margin:0.65rem 0 0;background:#111827;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:0.6rem 0.75rem;font-family:Consolas,monospace;font-size:0.78rem;max-height:240px;overflow:auto;white-space:pre-wrap;word-break:break-word;}'
            . '.mnc-ts3-cmd-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:0.35rem;max-height:210px;overflow:auto;padding:0.2rem;}'
            . '.mnc-ts3-cmd-chip{display:flex;justify-content:space-between;align-items:center;gap:0.3rem;padding:0.3rem 0.5rem;border:1px solid var(--mnc-border,#cbd9d0);border-radius:5px;background:var(--mnc-surface,#fff);color:var(--mnc-primary,#144d26);font-family:Consolas,monospace;font-size:0.76rem;cursor:pointer;text-align:left;}'
            . '.mnc-ts3-cmd-chip:hover{background:var(--mnc-acp-hover,rgba(31,110,56,0.1));border-color:var(--mnc-acp-accent,var(--mnc-primary,#1f6e38));}'
            . '.mnc-ts3-cmd-chip small{font-family:inherit;color:#64748b;font-size:0.68rem;}'
            . '.mnc-ts3-welcome-box{background:var(--mnc-acp-surface-soft,rgba(31,110,56,0.08));border:1px solid var(--mnc-acp-border,rgba(31,110,56,0.22));border-radius:6px;padding:0.5rem 0.7rem;font-size:0.84rem;margin-bottom:0.75rem;}'
            . '</style>';
    }
}
