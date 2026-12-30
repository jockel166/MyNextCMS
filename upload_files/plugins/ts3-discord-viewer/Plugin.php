<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Ts3DiscordViewer;

require_once __DIR__ . '/Ts3Service.php';
require_once __DIR__ . '/Ts3AdminRenderer.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Models\Faq;
use MyNextCMS\Services\UrlRewriter;

/**
 * 1-Klick-AddOn #12: TeamSpeak 3 Viewer 2.0 & Discord (100 % Clean-Room, 0 Core-Patches).
 * - Vollansicht (?route=voice) mit 2-Spalten-Layout, AJAX-Live-Refresh, Suche, Nur-belegte-Filter,
 *   Hover-Popups, Serverinfo-Box (85+ Felder), aufklappbarer Legende & optionalem Discord-Widget
 * - Rechte Navbox „TS Viewer“ (Bot-Schutz, Dropdown/Liste, Klappbar, Zeichenkürzungen, AJAX-Refresh)
 * - 4-Tab-ACP inkl. vollständigem TS3 Webinterface (ServerQuery-Konsole + 110+ Befehls-Vorlagen)
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.voice_viewer', 'TeamSpeak 3 & Discord-Server verwalten');
        $manager->registerAdminMenuGroup('voice_servers', 'TeamSpeak 3', 'message-square', 80);
        $manager->registerAdminMenu('voice_servers', 'voice-servers', 'Server verwalten', 'layers', 'plugin.voice_viewer', 10);
        $manager->registerAdminMenu('voice_servers', 'voice-servers&tab=edit', 'Neuen Server anlegen', 'plus', 'plugin.voice_viewer', 20);
        $manager->registerAdminMenu('voice_servers', 'voice-servers&tab=web', 'TS3 Webinterface', 'globe', 'plugin.voice_viewer', 30);
        $manager->registerAdminMenu('voice_servers', 'voice-servers&tab=config', 'Konfiguration', 'settings', 'plugin.voice_viewer', 40);

        $manager->frontendRouter()->add('voice', fn(Request $r, App $app): Response => $this->handleFrontend($r, $app), ['GET']);
        $manager->adminRouter()->add('voice-servers', static fn(Request $r, AdminApp $admin): Response => Ts3AdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.voice_viewer');

        // Rechte Seitenbox „TS Viewer“
        $manager->registerWidget('voice_viewer_box', 'TS Viewer', function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=voice">TS Viewer öffnen</a>';
            }
            return $this->renderNavbox($app, $zone);
        }, 'right');
    }

    public function install(Database $db, Config $config): void
    {
        Ts3Service::ensureSchema($db);

        $faq = new Faq($db);
        if (!$faq->hasPluginEntries('ts3-discord-viewer')) {
            $catId = $faq->syncPluginCategory('ts3-discord-viewer', 'Teamspeak', true, '', 40, 'guest');
            if ($catId > 0) {
                $faq->seedPluginItem(
                    'ts3-discord-viewer',
                    $catId,
                    'TS3 Zugangsdaten',
                    'Die aktuellen TeamSpeak-3-Serverdaten findest du jederzeit direkt im Voice-Viewer.',
                    'Zugangsdaten zum TeamSpeak-Server',
                    10
                );
                $faq->seedPluginItem(
                    'ts3-discord-viewer',
                    $catId,
                    'TS Viewer',
                    'Im TS-Viewer siehst du alle aktiven Kanäle und Benutzer in Echtzeit und kannst dem gewünschten Kanal direkt beitreten.',
                    'Verwendung des TS-Viewers',
                    20
                );
                $faq->seedPluginItem(
                    'ts3-discord-viewer',
                    $catId,
                    'Download',
                    'Den aktuellen TeamSpeak-Client findest du kostenlos auf der offiziellen TeamSpeak-Webseite für Windows, macOS und Linux.',
                    'TeamSpeak-Client herunterladen',
                    30
                );
            }
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table(Ts3Service::TABLE_SERVERS));
        (new Faq($db))->removePluginEntries('ts3-discord-viewer');
    }

    /**
     * Abwärtskompatibler TS3-`serverinfo`-Parser (Test #49).
     *
     * @return array{online: bool, name: string, clients_online: int, max_clients: int, platform: string, version: string}
     */
    public static function parseTs3ServerInfo(string $raw): array
    {
        return Ts3Service::parseTs3ServerInfo($raw);
    }

    /**
     * Abwärtskompatibler Discord-Widget-JSON-Parser (Test #49).
     *
     * @return array{online: bool, name: string, presence_count: int, invite: string, channels: list<string>, members: list<string>}
     */
    public static function parseDiscordWidgetJson(string $json): array
    {
        return Ts3Service::parseDiscordWidgetJson($json);
    }

    // =========================================================================
    // FRONTEND-ROUTE (?route=voice + ?ajax=1)
    // =========================================================================

    private function handleFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        Ts3Service::ensureSchema($db);
        $gCfg = Ts3Service::getGlobalConfig($app->config());
        $user = $app->auth()->user();
        $e = static fn(mixed $v): string => Security::escape($v);

        if (empty($gCfg['enabled'])) {
            if ($request->getInt('ajax', 0) === 1) {
                return Response::json(['ok' => false, 'error' => 'Viewer deaktiviert']);
            }
            return Response::html($app->view()->render('layout', [
                'pageTitle' => 'TeamSpeak 3 Viewer',
                'content'   => '<section class="mnc-card"><h1>TeamSpeak 3 Viewer</h1><p class="mnc-muted">Der TeamSpeak 3 Viewer ist derzeit deaktiviert.</p></section>',
            ]));
        }

        $table = $db->table(Ts3Service::TABLE_SERVERS);
        $all = $db->fetchAll("SELECT * FROM {$table} WHERE is_active = 1 ORDER BY sorting ASC, id ASC");

        $scope = $request->getString('scope', 'full');
        $visible = [];
        foreach ($all as $srv) {
            $ex = Ts3Service::decodeExtra($srv);
            if ($scope === 'nav') {
                if (empty($ex['show_nav']) || !Ts3Service::canViewByRole((string)$ex['min_role_nav'], $user)) {
                    continue;
                }
            } else {
                if (empty($ex['show_content']) || !Ts3Service::canViewByRole((string)$ex['min_role_content'], $user)) {
                    continue;
                }
            }
            $visible[] = $srv;
        }

        // JSON-AJAX-Live-Refresh-Endpunkt (Vollansicht & Navbox ohne Seitenreload)
        if ($request->getInt('ajax', 0) === 1) {
            $reqId = max(0, $request->getInt('id', 0));
            $target = null;
            foreach ($visible as $v) {
                if ($reqId === 0 || (int)$v['id'] === $reqId) {
                    $target = $v;
                    break;
                }
            }
            if ($target === null) {
                return Response::json(['ok' => false, 'error' => 'Server nicht gefunden']);
            }
            $force = $request->getInt('force', 0) === 1;
            $snap = Ts3Service::getServerSnapshot($db, $target, $force);
            $ex = Ts3Service::decodeExtra($target);

            if ($scope === 'nav') {
                return Response::json([
                    'ok'           => true,
                    'online'       => !empty($snap['online']),
                    'slot_text'    => $this->formatSlotLabel($target, $snap),
                    'updated'      => date('H:i:s', (int)($snap['cached_at'] ?? time())),
                    'tree_html'    => $this->renderNavboxTree($target, $snap, $ex),
                ]);
            }

            return Response::json([
                'ok'           => true,
                'online'       => !empty($snap['online']),
                'slot_text'    => $this->formatSlotLabel($target, $snap),
                'updated'      => date('H:i:s', (int)($snap['cached_at'] ?? time())),
                'tree_html'    => $this->renderFullTree($target, $snap, $ex),
                'info_html'    => $this->renderServerInfoCard($target, $snap, $ex),
            ]);
        }

        // Vollansicht rendern
        $reqId = max(0, $request->getInt('id', 0));
        $current = null;
        foreach ($visible as $v) {
            if ($reqId === 0 || (int)$v['id'] === $reqId) {
                $current = $v;
                break;
            }
        }
        if ($current === null && $visible !== []) {
            $current = $visible[0];
        }

        if ($current === null) {
            return Response::html($app->view()->render('layout', [
                'pageTitle' => 'TeamSpeak 3 & Discord',
                'content'   => '<section class="mnc-card"><h1>TeamSpeak 3 &amp; Discord-Viewer</h1><p class="mnc-muted">Derzeit sind keine aktiven Voice-Server für deine Benutzergruppe freigegeben.</p></section>',
            ]));
        }

        $ex = Ts3Service::decodeExtra($current);
        $snap = Ts3Service::getServerSnapshot($db, $current, $request->getInt('refresh', 0) === 1);
        $isDiscord = (string)$current['service_type'] === 'discord';
        $online = !empty($snap['online']);
        $curId = (int)$current['id'];
        $basePrefix = rtrim(UrlRewriter::detectBasePath($request, false), '/') . '/';
        $refreshUrl = $basePrefix . 'index.php?route=voice&ajax=1&id=' . $curId;
        $interval = max(5, min(300, (int)($gCfg['ajax_interval'] ?? 20)));
        $serverdataUrl = trim((string)($gCfg['serverdata_url'] ?? 'index.php?route=faq'));
        if ($serverdataUrl === '') {
            $serverdataUrl = 'index.php?route=faq';
        }

        // Custom CSS-Variablen aus Server-Einstellungen (Hintergrund/Schrift)
        $customStyle = [];
        if ((string)$ex['content_width'] !== '' && (string)$ex['content_width'] !== '100%') {
            $customStyle[] = 'max-width:' . $e($ex['content_width']);
        }
        if ((string)$ex['bg_content'] !== '') {
            $customStyle[] = '--mnc-ts3-bg:' . $e($ex['bg_content']);
        }
        if ((string)$ex['color_channel'] !== '') {
            $customStyle[] = '--mnc-ts3-cch:' . $e($ex['color_channel']);
        }
        if ((string)$ex['color_subchannel'] !== '') {
            $customStyle[] = '--mnc-ts3-csch:' . $e($ex['color_subchannel']);
        }
        if ((string)$ex['color_client'] !== '') {
            $customStyle[] = '--mnc-ts3-ccl:' . $e($ex['color_client']);
        }
        if ((string)$ex['font_channel'] !== '') {
            $customStyle[] = '--mnc-ts3-fch:' . $e($ex['font_channel']);
        }
        if ((string)$ex['font_client'] !== '') {
            $customStyle[] = '--mnc-ts3-fcl:' . $e($ex['font_client']);
        }
        $styleAttr = $customStyle !== [] ? ' style="' . implode(';', $customStyle) . '"' : '';

        $slotText = $this->formatSlotLabel($current, $snap);
        $updatedLabel = date('H:i:s', (int)($snap['cached_at'] ?? time()));
        $hostPort = (string)$current['host'] . ((int)$current['port'] > 0 ? ':' . (int)$current['port'] : '');
        $defaultNick = is_array($user) ? (string)($user['username'] ?? '') : '';

        // Hero-Buttons
        $heroBtns = '';
        if ($isDiscord) {
            $inv = (string)($current['invite_url'] !== '' ? $current['invite_url'] : ($snap['invite'] ?? ''));
            if ($inv !== '' && preg_match('#^https://(discord\.gg|discord\.com)/#i', $inv) === 1) {
                $heroBtns .= '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="' . $e($inv) . '" target="_blank" rel="noopener noreferrer">Discord beitreten</a>';
            }
        } else {
            if (!empty($ex['allow_join']) && (string)$current['host'] !== '') {
                $pw = !empty($ex['join_with_password']) ? (string)$ex['server_password'] : '';
                $joinHref = Ts3Service::buildJoinUrl((string)$current['host'], (int)$current['port'], null, $defaultNick, $pw);
                $heroBtns .= '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" id="mnc-ts3-connect-btn" href="' . $e($joinHref) . '">Verbinden</a>';
            }
            if ((string)$current['host'] !== '') {
                $copyLabel = ((int)$current['port'] === 9987 || (int)$current['port'] <= 0)
                    ? (string)$current['host']
                    : $hostPort;
                $heroBtns .= '<button type="button" class="mnc-btn mnc-btn-sm" data-mnc-copy="' . $e($hostPort) . '">' . $e($copyLabel) . ' kopieren</button>';
            }
        }
        $heroBtns .= '<button type="button" class="mnc-btn mnc-btn-sm" id="mnc-ts3-refresh-btn">&#8635; Aktualisieren</button>';
        $heroBtns .= '<a class="mnc-btn mnc-btn-sm" href="' . $e($serverdataUrl) . '">Serverdaten</a>';

        // Server-Auswahl, falls mehrere aktiv
        $srvSelect = '';
        if (count($visible) > 1) {
            $srvSelect = '<label class="mnc-ts3-tb-grp"><span>Server:</span><select onchange="location.href=\'' . $e($basePrefix) . 'index.php?route=voice&id=\'+this.value;">';
            foreach ($visible as $vs) {
                $lbl = (string)$vs['name'] . ' (' . ((string)$vs['service_type'] === 'discord' ? 'Discord' : 'TS3') . ')';
                $srvSelect .= '<option value="' . (int)$vs['id'] . '"' . ((int)$vs['id'] === $curId ? ' selected' : '') . '>' . $e($lbl) . '</option>';
            }
            $srvSelect .= '</select></label>';
        }

        // 2-Spalten-Hauptbereich (Baum links + Serverinfo rechts)
        $showStats = !$isDiscord && !empty($ex['show_stats']);
        $mainBody = '';
        if ($isDiscord) {
            $mainBody = $this->renderDiscordBody($current, $snap);
        } else {
            $treeHtml = $this->renderFullTree($current, $snap, $ex);
            $infoHtml = $showStats ? $this->renderServerInfoCard($current, $snap, $ex) : '';
            $gridClass = $showStats ? 'mnc-ts3-main-grid' : 'mnc-ts3-main-grid is-single';
            $mainBody = '<div class="' . $gridClass . '">'
                . '<div class="mnc-ts3-panel">'
                . '<div class="mnc-ts3-phead"><span>Kanäle &amp; Benutzer</span><span class="mnc-muted" style="font-size:0.78rem;">Auto-Update: ' . $interval . 's</span></div>'
                . '<div class="mnc-ts3-pbody" id="mnc-ts3-tree-slot">' . $treeHtml . '</div>'
                . '</div>'
                . ($showStats ? '<div id="mnc-ts3-info-slot">' . $infoHtml . '</div>' : '')
                . '</div>';
        }

        // Aufklappbare 4-Spalten-Legende (1:1 wie Vorlage 17-16-21)
        $legendHtml = !$isDiscord ? '<details class="mnc-ts3-legend" open><summary><span>Legende anzeigen</span><span class="mnc-ts3-leg-chev">&#9652;</span></summary>'
            . '<div class="mnc-ts3-legend-grid">'
            . '<span>' . Ts3Service::ts3Icon('grp_sq', 13) . ' Server Query Admin</span>'
            . '<span>' . Ts3Service::ts3Icon('grp_sa', 13) . ' Server Admin</span>'
            . '<span>' . Ts3Service::ts3Icon('grp_ca', 13) . ' Channel Admin</span>'
            . '<span>' . Ts3Service::ts3Icon('grp_guest', 13) . ' Gast</span>'
            . '<span>' . Ts3Service::ts3Icon('grp_op', 13) . ' Operator</span>'
            . '<span>' . Ts3Service::ts3Icon('grp_vo', 13) . ' Voice</span>'
            . '<span>' . Ts3Service::ts3Icon('moderated', 13) . ' Moderiert</span>'
            . '<span>' . Ts3Service::ts3Icon('music', 13) . ' Musik Channel</span>'
            . '<span>' . Ts3Service::ts3Icon('client_speaking', 13) . ' User redet</span>'
            . '<span>' . Ts3Service::ts3Icon('client_on', 13) . ' User redet nicht</span>'
            . '<span>' . Ts3Service::ts3Icon('client_priority', 13) . ' Gesprächsleiter</span>'
            . '<span>' . Ts3Service::ts3Icon('client_commander', 13) . ' Channel Commander</span>'
            . '<span>' . Ts3Service::ts3Icon('channel_green', 13) . ' Normaler Channel</span>'
            . '<span>' . Ts3Service::ts3Icon('channel_green_sub', 13) . ' Channel abonniert</span>'
            . '<span>' . Ts3Service::ts3Icon('channel_red', 13) . ' Channel ist voll</span>'
            . '<span>' . Ts3Service::ts3Icon('channel_yellow', 13) . ' Passwortgeschützt</span>'
            . '<span>' . Ts3Service::ts3Icon('client_away', 13) . ' Away</span>'
            . '<span>' . Ts3Service::ts3Icon('client_mic_muted', 13) . ' Mikrofon aus</span>'
            . '<span>' . Ts3Service::ts3Icon('client_head_muted', 13) . ' Sound aus</span>'
            . '<span>' . Ts3Service::ts3Icon('client_mic_muted', 13) . ' Mikrofon deaktiviert</span>'
            . '</div></details>'
            . '<div class="mnc-ts3-footline"><a href="' . $e($serverdataUrl) . '">TS-Serverdaten</a></div>' : '';

        $toolbar = !$isDiscord
            ? '<div class="mnc-ts3-toolbar">'
                . $srvSelect
                . '<label class="mnc-ts3-tb-grp"><span>Nick:</span><input type="text" id="mnc-ts3-nick" value="' . $e($defaultNick) . '" placeholder="Nickname" maxlength="30" style="width:115px;"></label>'
                . '<div class="mnc-ts3-tb-grp" style="flex:1;min-width:160px;"><input type="search" id="mnc-ts3-search" placeholder="Channel oder Benutzer suchen..." style="width:100%;"></div>'
                . '<div class="mnc-ts3-tb-grp"><button type="button" class="mnc-ts3-tbtn" id="mnc-ts3-only-occ">Nur belegte</button>'
                . '<button type="button" class="mnc-ts3-tbtn" id="mnc-ts3-fold-all">Alle zuklappen</button></div>'
                . '</div>'
            : ($srvSelect !== '' ? '<div class="mnc-ts3-toolbar">' . $srvSelect . '</div>' : '');

        $kicker = $isDiscord ? 'Voice &middot; Discord Server' : 'Voice &middot; TeamSpeak 3 Server';
        $descLine = (string)$current['description'] !== '' ? '<p style="margin:3px 0 0;font-size:11px;color:#d1fae5;">' . $e($current['description']) . '</p>' : '';

        $html = $this->renderFrontendStyles()
            . '<div class="mnc-ts3-shell" data-ts3-refresh-url="' . $e($refreshUrl) . '" data-ts3-interval="' . $interval . '"'
            . ' data-ts3-host="' . $e((string)$current['host']) . '" data-ts3-port="' . (int)$current['port'] . '"'
            . ' data-ts3-pw="' . $e(!empty($ex['join_with_password']) ? (string)$ex['server_password'] : '') . '"' . $styleAttr . '>'
            . '<div class="mnc-ts3-hero">'
            . '<div class="mnc-ts3-hero-l">'
            . '<div class="mnc-ts3-kicker">' . $kicker . '</div>'
            . '<h1 class="mnc-ts3-title"><span class="mnc-ts3-dot ' . ($online ? 'is-on' : 'is-off') . '" id="mnc-ts3-dot" style="display:none;"></span>'
            . '<span>' . $e($current['name']) . '</span></h1>'
            . '<div class="mnc-ts3-hero-sub">'
            . '<span class="mnc-ts3-slot-pill" id="mnc-ts3-slot-badge">' . $e($slotText) . '</span>'
            . '<span class="mnc-ts3-time-pill" id="mnc-ts3-updated">Stand: ' . $e($updatedLabel) . '</span>'
            . '</div>'
            . $descLine
            . '</div>'
            . '<div class="mnc-ts3-hero-actions">' . $heroBtns . '</div>'
            . '</div>'
            . $toolbar
            . '<div class="mnc-ts3-body">'
            . $mainBody
            . $legendHtml
            . '</div>'
            . '</div>'
            . $this->renderFrontendScript();

        return Response::html($app->view()->render('layout', [
            'pageTitle' => (string)$current['name'] . ' – TeamSpeak 3 Viewer',
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // RECHTE NAVBOX („TS Viewer“)
    // =========================================================================

    private function renderNavbox(App $app, string $zone): string
    {
        $db = $app->db();
        Ts3Service::ensureSchema($db);
        $gCfg = Ts3Service::getGlobalConfig($app->config());
        if (empty($gCfg['enabled'])) {
            return '<p class="mnc-muted" style="margin:0;">TS3 Viewer ist deaktiviert.</p>';
        }
        if (!empty($gCfg['bot_protection']) && Ts3Service::isSearchBot((string)($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
            return '';
        }

        $user = $app->auth()->user();
        $e = static fn(mixed $v): string => Security::escape($v);
        $table = $db->table(Ts3Service::TABLE_SERVERS);
        $rows = $db->fetchAll("SELECT * FROM {$table} WHERE is_active = 1 ORDER BY sorting ASC, id ASC");

        $servers = [];
        foreach ($rows as $r) {
            $ex = Ts3Service::decodeExtra($r);
            if (!empty($ex['show_nav']) && Ts3Service::canViewByRole((string)$ex['min_role_nav'], $user)) {
                $servers[] = $r;
            }
        }
        if ($servers === []) {
            return '<p class="mnc-muted" style="margin:0 0 0.45rem;">Noch keine Voice-Server eingetragen.</p>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=voice">Voice-Viewer</a>';
        }

        $navMode = (string)($gCfg['nav_mode'] ?? 'list');
        $foldable = !empty($gCfg['nav_foldable']);
        $out = $this->renderNavboxStyles();

        if ($navMode === 'dropdown' && count($servers) > 1) {
            $out .= '<div style="margin-bottom:0.45rem;"><select class="mnc-ts3-nb-sel" onchange="var wrap=this.closest(\'.mnc-ts3-nb-multi\');wrap.querySelectorAll(\'.mnc-ts3-nb-pane\').forEach(function(p){p.style.display=p.getAttribute(\'data-sid\')===this.value?\'\':\'none\';},this);">';
            foreach ($servers as $idx => $srv) {
                $out .= '<option value="' . (int)$srv['id'] . '"' . ($idx === 0 ? ' selected' : '') . '>' . $e($srv['name']) . '</option>';
            }
            $out .= '</select></div>';
        }

        $inner = '<div class="mnc-ts3-nb-multi">';
        foreach ($servers as $idx => $srv) {
            $id = (int)$srv['id'];
            $ex = Ts3Service::decodeExtra($srv);
            $snap = Ts3Service::getServerSnapshot($db, $srv, false);
            $online = !empty($snap['online']);
            $slotText = $this->formatSlotLabel($srv, $snap);
            $hiddenStyle = ($navMode === 'dropdown' && $idx > 0) ? ' style="display:none;"' : '';

            $nbStyle = [];
            if ((string)$ex['bg_nav'] !== '') {
                $nbStyle[] = 'background:' . $e($ex['bg_nav']);
            }
            if ((int)$ex['font_size'] > 0) {
                $nbStyle[] = 'font-size:' . (int)$ex['font_size'] . 'px';
            }
            $paneStyle = $nbStyle !== [] ? ' style="' . implode(';', $nbStyle) . '"' : '';

            $user = $app->auth()->user();
            $defaultNick = is_array($user) ? (string)($user['username'] ?? '') : '';
            $serverdataUrl = trim((string)($gCfg['serverdata_url'] ?? 'index.php?route=faq'));
            if ($serverdataUrl === '') {
                $serverdataUrl = 'index.php?route=faq';
            }
            $shortSlot = !empty($snap['online'])
                ? ((string)$srv['service_type'] === 'discord'
                    ? (string)(int)($snap['presence_count'] ?? 0)
                    : ((int)($snap['clients_online'] ?? 0) . '/' . (int)($snap['max_clients'] ?? 0)))
                : '0/0';

            $inner .= '<div class="mnc-ts3-nb-pane" data-sid="' . $id . '" data-nb-host="' . $e((string)$srv['host']) . '" data-nb-port="' . (int)$srv['port'] . '" data-nb-pw="' . $e(!empty($ex['join_with_password']) ? (string)$ex['server_password'] : '') . '"' . $hiddenStyle . '>'
                . '<div class="mnc-ts3-nb-stat">'
                . '<span class="mnc-ts3-nb-cnt"><span class="mnc-ts3-nb-dot ' . ($online ? 'is-on' : 'is-off') . '"></span><span data-nb-slot="' . $id . '">' . $e($shortSlot) . '</span></span>'
                . '<span class="mnc-ts3-nb-st ' . ($online ? 'is-on' : 'is-off') . '">' . ($online ? 'Aktiv' : 'Offline') . '</span>'
                . '<button type="button" class="mnc-ts3-nb-ref" title="Aktualisieren" data-nb-refresh="' . $id . '">&#8635;</button>'
                . '</div>'
                . ((string)$srv['service_type'] === 'ts3' && !empty($ex['allow_join'])
                    ? '<div class="mnc-ts3-nb-nick"><input type="text" data-nb-nick="' . $id . '" value="' . $e($defaultNick) . '" placeholder="Nickname" maxlength="30"></div>'
                    : '')
                . '<div class="mnc-ts3-nb-tree" data-nb-tree="' . $id . '"' . $paneStyle . '>'
                . $this->renderNavboxTree($srv, $snap, $ex)
                . '</div>';

            if (!empty($ex['nav_link_content']) && !empty($ex['show_content'])) {
                $inner .= '<div class="mnc-ts3-nb-foot">'
                    . '<a href="index.php?route=voice&amp;id=' . $id . '">Vollansicht</a>'
                    . '<a href="' . $e($serverdataUrl) . '">Serverdaten</a>'
                    . '</div>';
            }
            $inner .= '</div>';
        }
        $inner .= '</div>';

        if ($foldable) {
            $out .= '<details class="mnc-ts3-nb-fold" open><summary>TeamSpeak auf-/zuklappen</summary>' . $inner . '</details>';
        } else {
            $out .= $inner;
        }

        // Kompaktes AJAX-Refresh-, Klapp- & Nick-Join-Skript für die Navbox (Pretty-URL-sicher)
        $out .= '<script>(function(){if(window.__mncTs3NbInit)return;window.__mncTs3NbInit=true;'
            . 'document.addEventListener("click",function(ev){'
            . 'var tg=ev.target.closest("[data-nb-toggle]");if(tg){ev.preventDefault();var grp=tg.closest(".mnc-ts3-nb-grp");if(grp){var cl=grp.classList.toggle("is-closed");tg.textContent=cl?"\u25B8":"\u25BE";}return;}'
            . 'var j=ev.target.closest("[data-nb-join-cid]");if(j){var pane=j.closest(".mnc-ts3-nb-pane");if(pane){var h=pane.getAttribute("data-nb-host")||"",p=pane.getAttribute("data-nb-port")||"9987",pw=pane.getAttribute("data-nb-pw")||"",ni=pane.querySelector("[data-nb-nick]");if(h&&ni&&ni.value.trim()){ev.preventDefault();var q=["port="+encodeURIComponent(p),"cid="+encodeURIComponent(j.getAttribute("data-nb-join-cid")),"nickname="+encodeURIComponent(ni.value.trim())];if(pw)q.push("password="+encodeURIComponent(pw));location.href="ts3server://"+encodeURIComponent(h)+"?"+q.join("&");}}return;}'
            . 'var b=ev.target.closest("[data-nb-refresh]");if(!b)return;ev.preventDefault();'
            . 'var id=b.getAttribute("data-nb-refresh");b.disabled=true;b.style.opacity="0.5";'
            . 'var u=new URL("index.php?route=voice&ajax=1&scope=nav&force=1&id="+encodeURIComponent(id),location.origin+"/");'
            . 'fetch(u.toString(),{credentials:"same-origin"}).then(function(r){return r.json();}).then(function(d){'
            . 'if(d&&d.ok){var t=document.querySelector("[data-nb-tree=\""+id+"\"]");if(t)t.innerHTML=d.tree_html;'
            . 'var s=document.querySelector("[data-nb-slot=\""+id+"\"]");if(s)s.textContent=d.slot_text.replace(/\s*Online$/i,"");}'
            . '}).catch(function(){}).finally(function(){b.disabled=false;b.style.opacity="";});});})();</script>';

        return $out;
    }

    /** @param array<string, mixed> $srv @param array<string, mixed> $snap @param array<string, mixed> $ex */
    private function renderNavboxTree(array $srv, array $snap, array $ex): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $icoSz = max(11, min(16, (int)($ex['icon_size'] ?? 12)));
        if ((string)$srv['service_type'] === 'discord') {
            $cnt = (int)($snap['presence_count'] ?? 0);
            $inv = (string)($srv['invite_url'] !== '' ? $srv['invite_url'] : ($snap['invite'] ?? ''));
            $h = '<div class="mnc-ts3-nb-srv">' . Ts3Service::ts3Icon('server', $icoSz) . ' <strong>' . $e($srv['name']) . '</strong></div>';
            $h .= '<div class="mnc-muted" style="font-size:0.85em;padding:2px 0;">Discord &middot; ' . $cnt . ' online</div>';
            if ($inv !== '' && preg_match('#^https://(discord\.gg|discord\.com)/#i', $inv) === 1) {
                $h .= '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" style="margin-top:4px;display:inline-block;" href="' . $e($inv) . '" target="_blank" rel="noopener noreferrer">Beitreten</a>';
            }
            return $h;
        }

        $channels = is_array($snap['channels'] ?? null) ? $snap['channels'] : [];
        $clients = is_array($snap['clients'] ?? null) ? $snap['clients'] : [];
        $sgMap = is_array($snap['server_groups'] ?? null) ? $snap['server_groups'] : [];
        $cgMap = is_array($snap['channel_groups'] ?? null) ? $snap['channel_groups'] : [];
        $nodes = Ts3Service::buildChannelTree($channels, $clients, $ex);

        $srvTitle = (string)$ex['hover_info_text'] !== '' ? ' title="' . $e($ex['hover_info_text']) . '"' : '';
        $out = '<div class="mnc-ts3-nb-srv"' . $srvTitle . '>' . Ts3Service::ts3Icon('server', $icoSz) . ' <strong>' . $e($srv['name']) . '</strong></div>';

        if ($nodes === []) {
            $err = (string)($snap['error'] ?? 'Keine Live-Daten verfügbar.');
            return $out . '<div class="mnc-muted" style="padding:4px 2px;">' . $e($err) . '</div>';
        }

        $allowJoin = !empty($ex['allow_join']) && (string)$srv['host'] !== '';
        $pw = !empty($ex['join_with_password']) ? (string)$ex['server_password'] : '';
        $cutCh = (int)($ex['cut_channel'] ?? 22);
        $cutSubCh = (int)($ex['cut_subchannel'] ?? 18);
        $cutNick = (int)($ex['cut_nick'] ?? 14);
        $cutSubNick = (int)($ex['cut_subnick'] ?? 12);
        $hoverCh = !empty($ex['hover_channel']);
        $hoverCl = !empty($ex['hover_client']);

        $walk = static function (array $list) use (&$walk, $srv, $e, $icoSz, $allowJoin, $pw, $cutCh, $cutSubCh, $cutNick, $cutSubNick, $hoverCh, $hoverCl, $sgMap, $cgMap): string {
            $h = '';
            foreach ($list as $node) {
                $ch = $node['channel'];
                $cid = (int)($ch['cid'] ?? 0);
                $depth = (int)$node['depth'];
                $rawName = (string)($ch['channel_name'] ?? '');
                $dispName = Ts3Service::cutText($rawName, $depth === 0 ? $cutCh : $cutSubCh);
                $tip = $hoverCh ? ' title="' . $e($rawName . ((string)($ch['channel_topic'] ?? '') !== '' ? ' – ' . $ch['channel_topic'] : '')) . '"' : '';
                $hasKids = ($node['children'] !== [] || $node['clients'] !== []);

                $labelHtml = $allowJoin
                    ? '<a class="mnc-ts3-nb-lbl" href="' . $e(Ts3Service::buildJoinUrl((string)$srv['host'], (int)$srv['port'], $cid, '', $pw)) . '" data-nb-join-cid="' . $cid . '"' . $tip . '>' . $e($dispName) . '</a>'
                    : '<span class="mnc-ts3-nb-lbl"' . $tip . '>' . $e($dispName) . '</span>';

                $rightBadge = '';
                if (!empty($ch['channel_flag_default'])) {
                    $rightBadge = '<span class="mnc-ts3-nb-r">' . Ts3Service::ts3Icon('home', 11, 'Standard-Channel') . '</span>';
                } elseif (!empty($ch['channel_flag_password'])) {
                    $rightBadge = '<span class="mnc-ts3-nb-r">' . Ts3Service::ts3Icon('si_password', 11, 'Passwortgeschützt') . '</span>';
                }

                $caret = $depth === 0
                    ? ($hasKids
                        ? '<button type="button" class="mnc-ts3-nb-caret" data-nb-toggle="1" aria-label="Auf-/Zuklappen">&#9662;</button>'
                        : '<span class="mnc-ts3-nb-cspace"></span>')
                    : '';

                $rowHtml = '<div class="mnc-ts3-nb-row' . ($depth > 0 ? ' is-sub' : '') . '">'
                    . $caret . Ts3Service::channelStatusIcon($ch, $icoSz) . $labelHtml . $rightBadge . '</div>';

                if ($hasKids) {
                    $kidsHtml = '';
                    foreach ($node['clients'] as $cl) {
                        $rawNick = (string)($cl['client_nickname'] ?? '');
                        $dispNick = Ts3Service::cutText($rawNick, $depth === 0 ? $cutNick : $cutSubNick);
                        $cTip = $hoverCl ? ' title="' . $e($rawNick . ((string)($cl['client_platform'] ?? '') !== '' ? ' (' . $cl['client_platform'] . ')' : '')) . '"' : '';
                        $kidsHtml .= '<div class="mnc-ts3-nb-row is-usr"' . $cTip . '>'
                            . Ts3Service::clientStatusIcon($cl, max(11, $icoSz - 1))
                            . '<span>' . $e($dispNick) . '</span>'
                            . Ts3Service::clientBadgesHtml($cl, $sgMap, $cgMap)
                            . '</div>';
                    }
                    if ($node['children'] !== []) {
                        $kidsHtml .= $walk($node['children']);
                    }
                    $h .= '<div class="mnc-ts3-nb-grp">' . $rowHtml . '<div class="mnc-ts3-nb-kids">' . $kidsHtml . '</div></div>';
                } else {
                    $h .= $rowHtml;
                }
            }
            return $h;
        };

        return $out . $walk($nodes);
    }

    // =========================================================================
    // VOLLANSICHT-KOMPONENTEN (Baum, Serverinfo, Discord)
    // =========================================================================

    /** @param array<string, mixed> $srv @param array<string, mixed> $snap @param array<string, mixed> $ex */
    private function renderFullTree(array $srv, array $snap, array $ex): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $channels = is_array($snap['channels'] ?? null) ? $snap['channels'] : [];
        $clients = is_array($snap['clients'] ?? null) ? $snap['clients'] : [];
        $sgMap = is_array($snap['server_groups'] ?? null) ? $snap['server_groups'] : [];
        $cgMap = is_array($snap['channel_groups'] ?? null) ? $snap['channel_groups'] : [];
        $nodes = Ts3Service::buildChannelTree($channels, $clients, $ex);

        $shortBadge = !empty($snap['online'])
            ? ((int)($snap['clients_online'] ?? 0) . '/' . (int)($snap['max_clients'] ?? 0))
            : '0/0';
        $srvHead = '<div class="mnc-ts3-frow is-srv"'
            . ((string)$ex['hover_info_text'] !== '' ? ' title="' . $e($ex['hover_info_text']) . '"' : '') . '>'
            . Ts3Service::ts3Icon('server', 14)
            . '<strong>' . $e($srv['name']) . '</strong>'
            . '<span class="mnc-ts3-srv-pill">' . $e($shortBadge) . '</span>'
            . '</div>';

        if ($nodes === []) {
            $err = (string)($snap['error'] ?? '');
            $fallback = '';
            if ((string)$srv['host'] !== '') {
                $addr = $srv['host'] . ':' . (int)$srv['port'];
                $fallback = '<p style="margin:0.5rem 0 0;">Direktverbindung: <code>' . $e($addr) . '</code></p>';
            }
            return $srvHead . '<p class="mnc-muted" style="margin:0.5rem 0;">' . $e($err !== '' ? $err : 'Derzeit sind keine Live-Kanäle geladen.') . '</p>' . $fallback;
        }

        $allowJoin = !empty($ex['allow_join']) && (string)$srv['host'] !== '';
        $pw = !empty($ex['join_with_password']) ? (string)$ex['server_password'] : '';
        $hoverCh = !empty($ex['hover_channel']);
        $hoverCl = !empty($ex['hover_client']);

        $walk = static function (array $list) use (&$walk, $srv, $e, $allowJoin, $pw, $hoverCh, $hoverCl, $sgMap, $cgMap): string {
            $h = '';
            foreach ($list as $node) {
                $ch = $node['channel'];
                $cid = (int)($ch['cid'] ?? 0);
                $depth = (int)$node['depth'];
                $total = (int)$node['total_clients'];
                $name = (string)($ch['channel_name'] ?? '');
                $topic = (string)($ch['channel_topic'] ?? '');
                $maxCl = (int)($ch['channel_maxclients'] ?? -1);
                $codec = Ts3Service::codecLabel((int)($ch['channel_codec'] ?? 4));
                $qual = (int)($ch['channel_codec_quality'] ?? 6);
                $isHome = !empty($ch['channel_flag_default']);
                $isMod = ((int)($ch['channel_needed_talk_power'] ?? 0)) > 0;
                $isMusic = ((int)($ch['channel_codec'] ?? 4)) === 5;
                $pad = 14 + $depth * 14;

                $chPopup = '';
                if ($hoverCh) {
                    $statusTxt = ($maxCl >= 0 && $total >= $maxCl)
                        ? 'Channel ist voll'
                        : (!empty($ch['channel_flag_password']) ? 'Passwort erforderlich' : 'Joinen möglich');
                    $chPopup = '<div class="mnc-ts3-tip">'
                        . '<div class="mnc-ts3-tip-h">' . Ts3Service::channelStatusIcon($ch, 13) . ' ' . $e($name) . '</div>'
                        . '<div class="mnc-ts3-tip-b">'
                        . '<strong>Status:</strong> ' . $e($statusTxt) . '<br>'
                        . '<strong>Benutzer:</strong> ' . $total . ' / ' . ($maxCl < 0 ? 'Unbegrenzt' : $maxCl) . '<br>'
                        . '<strong>Codec:</strong> ' . $e($codec) . ' (Q' . $qual . ')'
                        . ($topic !== '' ? '<br><strong>Topic:</strong> ' . $e($topic) : '')
                        . '</div></div>';
                }

                $extraIcons = ($isHome ? Ts3Service::ts3Icon('home', 12, 'Standard-Channel') : '')
                    . (!empty($ch['channel_flag_password']) ? Ts3Service::ts3Icon('si_password', 11, 'Passwortgeschützt') : '')
                    . ($isMod ? Ts3Service::ts3Icon('moderated', 12, 'Moderierter Channel') : '')
                    . ($isMusic ? Ts3Service::ts3Icon('music', 12, 'Musik-Codec') : '');

                $nameEl = $allowJoin
                    ? '<a class="mnc-ts3-ch-link" href="' . $e(Ts3Service::buildJoinUrl((string)$srv['host'], (int)$srv['port'], $cid, '', $pw)) . '" data-ts3-join-cid="' . $cid . '">' . $e($name) . '</a>'
                    : '<span class="mnc-ts3-ch-link">' . $e($name) . '</span>';

                $h .= '<div class="mnc-ts3-frow' . ($depth > 0 ? ' is-sub' : '') . '" data-ts3-node="ch" data-ts3-depth="' . $depth . '" data-ts3-cnt="' . $total . '" data-ts3-text="' . $e($name) . '" style="padding-left:' . $pad . 'px;">'
                    . Ts3Service::channelStatusIcon($ch, 13)
                    . $nameEl . $extraIcons
                    . $chPopup . '</div>';

                foreach ($node['clients'] as $cl) {
                    $nick = (string)($cl['client_nickname'] ?? '');
                    $plat = (string)($cl['client_platform'] ?? '');
                    $ver = (string)($cl['client_version'] ?? '');
                    $idleSec = (int)floor(((int)($cl['client_idle_time'] ?? 0)) / 1000);
                    $awayMsg = (string)($cl['client_away_message'] ?? '');
                    $clPopup = '';
                    if ($hoverCl) {
                        $clPopup = '<div class="mnc-ts3-tip">'
                            . '<div class="mnc-ts3-tip-h">' . Ts3Service::clientStatusIcon($cl, 13) . ' ' . $e($nick) . '</div>'
                            . '<div class="mnc-ts3-tip-b">'
                            . ($plat !== '' ? '<strong>Plattform:</strong> ' . $e($plat) . '<br>' : '')
                            . ($ver !== '' ? '<strong>Client:</strong> ' . $e($ver) . '<br>' : '')
                            . '<strong>Inaktiv:</strong> ' . $e(Ts3Service::formatDuration($idleSec))
                            . ($awayMsg !== '' ? '<br><strong>Away:</strong> ' . $e($awayMsg) : '')
                            . '</div></div>';
                    }
                    $clMeta = !empty($cl['client_flag_talking']) ? 'spricht' : (!empty($cl['client_away']) ? 'abwesend' : '');
                    $h .= '<div class="mnc-ts3-frow is-usr" data-ts3-node="usr" data-ts3-depth="' . ($depth + 1) . '" data-ts3-cnt="1" data-ts3-text="' . $e($nick . ' ' . $name) . '" style="padding-left:' . ($pad + 22) . 'px;">'
                        . Ts3Service::clientStatusIcon($cl, 14)
                        . '<span class="mnc-ts3-usr-name">' . $e($nick) . '</span>'
                        . Ts3Service::clientBadgesHtml($cl, $sgMap, $cgMap)
                        . '<span class="mnc-ts3-fmeta">' . $e($clMeta) . '</span>'
                        . $clPopup . '</div>';
                }

                if ($node['children'] !== []) {
                    $h .= $walk($node['children']);
                }
            }
            return $h;
        };

        return $srvHead . $walk($nodes);
    }

    /** @param array<string, mixed> $srv @param array<string, mixed> $snap @param array<string, mixed> $ex */
    private function renderServerInfoCard(array $srv, array $snap, array $ex): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $info = is_array($snap['info'] ?? null) ? $snap['info'] : [];
        // Fallback-Felder aus DB, falls Server offline oder unvollständig
        if (!isset($info['virtualserver_name']) && (string)$srv['name'] !== '') {
            $info['virtualserver_name'] = (string)$srv['name'];
        }
        if (!isset($info['virtualserver_ip']) && (string)$srv['host'] !== '') {
            $info['virtualserver_ip'] = (string)$srv['host'];
        }
        if (!isset($info['virtualserver_port']) && (int)$srv['port'] > 0) {
            $info['virtualserver_port'] = (string)(int)$srv['port'];
        }

        $fields = (array)($ex['stats_fields'] ?? []);
        if ($fields === []) {
            $fields = Ts3Service::defaultServerExtra()['stats_fields'];
        }

        $rows = '';
        foreach ($fields as $key) {
            $meta = Ts3Service::SERVERINFO_FIELDS[(string)$key] ?? null;
            if ($meta === null) {
                continue;
            }
            $val = Ts3Service::formatServerInfoValue((string)$key, $info);
            $rows .= '<tr><td class="mnc-ts3-sik">' . Ts3Service::ts3Icon($meta['icon'], 14) . ' <span>' . $e($meta['label']) . '</span></td>'
                . '<td class="mnc-ts3-siv">' . $e($val) . '</td></tr>';
        }

        return '<div class="mnc-ts3-panel">'
            . '<div class="mnc-ts3-phead"><span>Serverinfo(s)</span></div>'
            . '<table class="mnc-ts3-sitbl"><tbody>' . $rows . '</tbody></table>'
            . '</div>';
    }

    /** @param array<string, mixed> $srv @param array<string, mixed> $snap */
    private function renderDiscordBody(array $srv, array $snap): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $channels = is_array($snap['channels'] ?? null) ? $snap['channels'] : [];
        $members = is_array($snap['members'] ?? null) ? $snap['members'] : [];
        $chHtml = $channels !== []
            ? '<ul class="mnc-widget-list">' . implode('', array_map(static fn(string $c): string => '<li>' . Ts3Service::ts3Icon('channel_green', 14) . ' ' . $e($c) . '</li>', $channels)) . '</ul>'
            : '<p class="mnc-muted">Keine Sprachkanäle im Discord-Widget freigegeben.</p>';
        $mbHtml = $members !== []
            ? '<div style="display:flex;flex-wrap:wrap;gap:0.4rem;">' . implode('', array_map(static fn(string $m): string => '<span class="mnc-pill">' . $e($m) . '</span>', $members)) . '</div>'
            : '<p class="mnc-muted">Derzeit keine öffentlichen Mitglieder im Widget sichtbar.</p>';

        return '<div class="mnc-ts3-main-grid">'
            . '<div class="mnc-ts3-panel"><div class="mnc-ts3-phead"><span>Discord-Kanäle (' . count($channels) . ')</span></div><div class="mnc-ts3-pbody">' . $chHtml . '</div></div>'
            . '<div class="mnc-ts3-panel"><div class="mnc-ts3-phead"><span>Mitglieder Online (' . count($members) . ')</span></div><div class="mnc-ts3-pbody">' . $mbHtml . '</div></div>'
            . '</div>';
    }

    /** @param array<string, mixed> $srv @param array<string, mixed> $snap */
    private function formatSlotLabel(array $srv, array $snap): string
    {
        if (empty($snap['online'])) {
            return 'Offline';
        }
        if ((string)$srv['service_type'] === 'discord') {
            return (int)($snap['presence_count'] ?? 0) . ' Online';
        }
        return (int)($snap['clients_online'] ?? 0) . ' / ' . (int)($snap['max_clients'] ?? 0) . ' Online';
    }

    // =========================================================================
    // FRONTEND-STYLES & VANILLA-JS (0 externe Abhängigkeiten)
    // =========================================================================

    private function renderFrontendStyles(): string
    {
        return '<style>'
            . '.mnc-ts3-shell{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,#dbe5df);border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(15,23,42,.05);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;font-size:12px;color:var(--mnc-text,#1e293b);}'
            . '.mnc-ts3-hero{background:var(--mnc-hero-grad,linear-gradient(135deg,#1b4f2a 0%,#174624 60%,#133c1e 100%));border-bottom:2px solid var(--mnc-tint-accent,#2f9649);border-radius:10px 10px 0 0;padding:12px 18px;color:#ffffff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;}'
            . '.mnc-ts3-kicker{font-size:9.5px;text-transform:uppercase;letter-spacing:0.09em;color:rgba(255,255,255,0.82);font-weight:700;}'
            . '.mnc-ts3-title{margin:2px 0 0;font-size:16.5px;font-weight:700;color:#ffffff;display:flex;align-items:center;gap:6px;line-height:1.2;}'
            . '.mnc-ts3-hero-sub{display:flex;align-items:center;gap:8px;margin-top:5px;flex-wrap:wrap;}'
            . '.mnc-ts3-slot-pill{display:inline-flex;align-items:center;padding:1.5px 9px;border-radius:999px;background:rgba(0,0,0,0.28);border:1px solid rgba(255,255,255,0.24);color:#ffffff;font-size:10.5px;font-weight:600;}'
            . '.mnc-ts3-dot{width:9px;height:9px;border-radius:50%;display:inline-block;}'
            . '.mnc-ts3-dot.is-on{background:#4ade80;}.mnc-ts3-dot.is-off{background:#f87171;}'
            . '.mnc-ts3-time-pill{font-size:10.5px;font-weight:500;color:rgba(255,255,255,0.86);}'
            . '.mnc-ts3-hero-actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}'
            . '.mnc-ts3-hero-actions .mnc-btn{border-radius:999px;background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.3);color:#ffffff !important;font-size:11px;font-weight:600;padding:5px 12px;text-decoration:none !important;}'
            . '.mnc-ts3-hero-actions .mnc-btn:hover{background:rgba(255,255,255,0.24);}'
            . '.mnc-ts3-hero-actions .mnc-btn-primary{background:var(--mnc-btn-grad,#268943);border-color:rgba(255,255,255,0.38);color:#ffffff !important;}'
            . '.mnc-ts3-hero-actions .mnc-btn-primary:hover{background:var(--mnc-btn-grad-hover,#229947);}'
            . '.mnc-ts3-toolbar{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:10px 15px;background:var(--mnc-surface,#fff);border-bottom:1px solid var(--mnc-tint-border,#e6ede8);}'
            . '.mnc-ts3-tb-grp{display:flex;align-items:center;gap:5px;font-size:11.5px;font-weight:600;color:var(--mnc-text,#334155);}'
            . '.mnc-ts3-toolbar input[type=text],.mnc-ts3-toolbar input[type=search],.mnc-ts3-toolbar select{height:28px;padding:3px 9px;border:1px solid var(--mnc-tint-border,#cbd5e1);border-radius:6px;font-size:11.5px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);box-sizing:border-box;}'
            . '.mnc-ts3-tbtn{height:28px;padding:0 11px;border-radius:6px;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,#cbd5e1);color:var(--mnc-text,#1e293b);font-size:11px;font-weight:600;cursor:pointer;}'
            . '.mnc-ts3-tbtn:hover{background:var(--mnc-tint-soft,#f1f5f9);}'
            . '.mnc-ts3-tbtn.mnc-btn-primary{background:var(--mnc-btn-grad,#228a46);border-color:var(--mnc-btn-border,#14532d);color:#fff;}'
            . '.mnc-ts3-body{padding:12px 15px;background:var(--mnc-surface-alt,#f8faf9);display:flex;flex-direction:column;gap:11px;}'
            . '.mnc-ts3-main-grid{display:grid;grid-template-columns:minmax(0,1.42fr) minmax(245px,0.78fr);gap:11px;align-items:start;}'
            . '.mnc-ts3-main-grid.is-single{grid-template-columns:1fr;}'
            . '@media(max-width:860px){.mnc-ts3-main-grid{grid-template-columns:1fr;}}'
            . '.mnc-ts3-panel{border:1px solid var(--mnc-tint-border,#cfe3d5);border-radius:8px;overflow:visible;background:var(--mnc-ts3-bg,var(--mnc-surface,#ffffff));box-shadow:0 1px 2px rgba(15,23,42,.03);}'
            . '.mnc-ts3-phead{background:var(--mnc-tint-head,linear-gradient(90deg,rgba(20,122,66,.11),rgba(20,122,66,.03)));border-bottom:1px solid var(--mnc-tint-border,#d5e6da);padding:7px 12px;font-weight:700;font-size:11.5px;color:var(--mnc-tint-ink,#14532d);display:flex;justify-content:space-between;align-items:center;border-radius:7px 7px 0 0;}'
            . '.mnc-ts3-pbody{padding:8px 10px;}'
            . '.mnc-ts3-frow{position:relative;display:flex;align-items:center;gap:5px;padding:1.5px 4px;border-radius:4px;font-size:11px;line-height:1.3;color:var(--mnc-ts3-cch,var(--mnc-text,#1e293b));font-family:var(--mnc-ts3-fch,inherit);}'
            . '.mnc-ts3-frow:hover{background:var(--mnc-tint-soft,rgba(31,110,56,0.07));}'
            . '.mnc-ts3-frow.is-srv{background:var(--mnc-tint-soft,#f1f6f3);border:1px solid var(--mnc-tint-border,#d8e6dd);margin-bottom:5px;padding:4px 8px;font-weight:700;font-size:11.5px;border-radius:6px;}'
            . '.mnc-ts3-srv-pill{margin-left:auto;padding:1px 7px;border-radius:999px;background:var(--mnc-tint-head,#e6f4ea);border:1px solid var(--mnc-tint-border,#bfe0ca);color:var(--mnc-tint-ink,#15803d);font-size:10px;font-weight:700;}'
            . '.mnc-ts3-frow.is-sub{color:var(--mnc-ts3-csch,var(--mnc-text,#1e293b));}'
            . '.mnc-ts3-frow.is-usr{font-weight:600;color:var(--mnc-ts3-ccl,var(--mnc-tint-ink,var(--mnc-primary,#1d4ed8)));font-family:var(--mnc-ts3-fcl,inherit);}'
            . '.mnc-ts3-ch-link{text-decoration:none;color:inherit;font-weight:700;}'
            . '.mnc-ts3-ch-link:hover{text-decoration:underline;color:var(--mnc-tint-ink,#15803d);}'
            . '.mnc-ts3-fmeta{margin-left:auto;font-size:10.5px;color:var(--mnc-muted,#5c7063);white-space:nowrap;}'
            . '.mnc-ts3-ico{vertical-align:-2px;flex-shrink:0;}'
            . '.mnc-ts3-gb{display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:3px;font-size:9px;font-weight:700;color:#fff;}'
            . '.mnc-ts3-gb-sq{background:#7c3aed;}.mnc-ts3-gb-sa{background:#dc2626;}.mnc-ts3-gb-ca{background:#d97706;}.mnc-ts3-gb-op{background:#0284c7;}.mnc-ts3-gb-vo{background:#16a34a;}'
            . '.mnc-ts3-flag{display:inline-flex;align-items:center;}'
            . '.mnc-ts3-tip{display:none;position:absolute;left:2.2rem;top:100%;z-index:30;min-width:225px;max-width:320px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#18231c);border:1px solid var(--mnc-tint-accent,var(--mnc-primary,#1f6e38));border-radius:7px;box-shadow:0 8px 22px rgba(0,0,0,0.16);pointer-events:none;font-weight:400;font-size:11px;}'
            . '.mnc-ts3-frow:hover > .mnc-ts3-tip{display:block;}'
            . '.mnc-ts3-tip-h{background:var(--mnc-tint-head,rgba(31,110,56,0.12));color:var(--mnc-tint-ink,var(--mnc-primary,#144d26));font-weight:700;padding:4px 8px;border-bottom:1px solid var(--mnc-tint-border,rgba(31,110,56,0.2));display:flex;align-items:center;gap:4px;}'
            . '.mnc-ts3-tip-b{padding:5px 8px;line-height:1.4;}'
            . '.mnc-ts3-sitbl{width:100%;border-collapse:collapse;font-size:11px;}'
            . '.mnc-ts3-sitbl td{padding:4.5px 9px;border-bottom:1px solid var(--mnc-tint-border,#edf2ee);vertical-align:middle;}'
            . '.mnc-ts3-sitbl tr:last-child td{border-bottom:0;}'
            . '.mnc-ts3-sik{color:var(--mnc-muted,#475569);font-weight:500;display:flex;align-items:center;gap:5px;}'
            . '.mnc-ts3-siv{font-weight:700;text-align:right;word-break:break-word;color:var(--mnc-text,#1e293b);}'
            . '.mnc-ts3-legend{border:1px solid var(--mnc-tint-border,#cfe3d5);border-radius:8px;background:var(--mnc-surface,#fff);overflow:hidden;}'
            . '.mnc-ts3-legend summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;padding:7px 12px;background:var(--mnc-tint-head,linear-gradient(90deg,rgba(20,122,66,.1),rgba(20,122,66,.03)));border-bottom:1px solid var(--mnc-tint-border,#d5e6da);font-weight:700;font-size:11.5px;color:var(--mnc-tint-ink,#14532d);}'
            . '.mnc-ts3-legend summary::-webkit-details-marker{display:none;}'
            . '.mnc-ts3-legend:not([open]) summary{border-bottom:0;}'
            . '.mnc-ts3-legend:not([open]) .mnc-ts3-leg-chev{transform:rotate(180deg);}'
            . '.mnc-ts3-leg-chev{font-size:10px;opacity:0.75;transition:transform .15s;}'
            . '.mnc-ts3-legend-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px 10px;padding:9px 12px;font-size:10.5px;color:var(--mnc-text,#334155);}'
            . '@media(max-width:740px){.mnc-ts3-legend-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}'
            . '.mnc-ts3-legend-grid > span{display:flex;align-items:center;gap:5px;}'
            . '.mnc-ts3-footline{padding-top:2px;font-size:11px;font-weight:700;}'
            . '.mnc-ts3-footline a{color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));text-decoration:none;}'
            . '.mnc-ts3-footline a:hover{text-decoration:underline;}'
            . '</style>';
    }

    private function renderNavboxStyles(): string
    {
        static $emitted = false;
        if ($emitted) {
            return '';
        }
        $emitted = true;
        return '<style>'
            . '.mnc-ts3-nb-sel{width:100%;padding:3px 6px;font-size:11px;border:1px solid var(--mnc-tint-border,var(--mnc-border,#cbd9d0));border-radius:5px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);}'
            . '.mnc-ts3-nb-pane{border:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e2d9));border-radius:7px;overflow:hidden;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);box-shadow:var(--mnc-shadow,0 1px 2px rgba(15,23,42,.04));}'
            . '.mnc-ts3-nb-stat{display:flex;justify-content:space-between;align-items:center;gap:4px;padding:5px 7px;background:var(--mnc-tint-head,var(--mnc-box-head-bg,var(--mnc-surface-alt,#e8f3eb)));border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e2d9));font-size:11px;font-weight:700;white-space:nowrap;color:var(--mnc-tint-ink,var(--mnc-box-head-text,var(--mnc-text,#1e293b)));}'
            . '.mnc-ts3-nb-cnt{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;}'
            . '.mnc-ts3-nb-dot{width:8px;height:8px;border-radius:50%;display:inline-block;flex-shrink:0;}'
            . '.mnc-ts3-nb-dot.is-on{background:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.25);}.mnc-ts3-nb-dot.is-off{background:#dc2626;box-shadow:0 0 0 3px rgba(220,38,38,.22);}'
            . '.mnc-ts3-nb-st{font-size:10px;font-weight:700;padding:2px 7px;border-radius:5px;border:1px solid var(--mnc-tint-border,var(--mnc-border,#c7d6cc));background:var(--mnc-surface,#fff);white-space:nowrap;margin-left:auto;}'
            . '.mnc-ts3-nb-st.is-on{color:var(--mnc-text,#1e293b);}.mnc-ts3-nb-st.is-off{color:#dc2626;}'
            . '.mnc-ts3-nb-ref{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#c7d6cc));border-radius:5px;cursor:pointer;color:var(--mnc-text,#1e293b);font-weight:700;font-size:11px;width:22px;height:21px;padding:0;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;}'
            . '.mnc-ts3-nb-ref:hover{background:var(--mnc-tint-hover,var(--mnc-tint-soft,var(--mnc-surface-alt,#f1f5f9)));color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));}'
            . '.mnc-ts3-nb-nick{padding:5px 6px;background:var(--mnc-surface-alt,var(--mnc-tint-soft,#f7faf8));border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#e6ede8));}'
            . '.mnc-ts3-nb-nick input{width:100%;font-size:11px;padding:3px 7px;height:24px;box-sizing:border-box;border:1px solid var(--mnc-tint-border,var(--mnc-border,#cbd5e1));border-radius:5px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);}'
            . '.mnc-ts3-nb-nick input::placeholder{color:var(--mnc-muted,#64748b);}'
            . '.mnc-ts3-nb-nick input:focus{outline:none;border-color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));}'
            . '.mnc-ts3-nb-tree{padding:6px 6px 5px;line-height:1.25;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);}'
            . '.mnc-ts3-nb-srv{display:flex;align-items:center;gap:5px;padding:4px 7px;margin-bottom:5px;background:var(--mnc-tint-head,var(--mnc-surface-alt,#f6faf7));border:1px solid var(--mnc-tint-border,var(--mnc-border,#d9e5de));border-radius:6px;font-size:11px;font-weight:700;color:var(--mnc-tint-ink,var(--mnc-text,#1e293b));}'
            . '.mnc-ts3-nb-row{display:flex;align-items:center;gap:4px;padding:1.5px 2px;border-radius:3px;font-size:11px;font-weight:700;color:var(--mnc-text,#1e293b);}'
            . '.mnc-ts3-nb-row:hover{background:var(--mnc-tint-soft,var(--mnc-primary-soft,rgba(20,122,66,.08)));}'
            . '.mnc-ts3-nb-caret{background:none;border:0;padding:0;margin:0;width:10px;flex-shrink:0;color:var(--mnc-muted,#64748b);font-size:9px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;line-height:1;}'
            . '.mnc-ts3-nb-cspace{display:inline-block;width:10px;flex-shrink:0;}'
            . '.mnc-ts3-nb-kids{margin:1px 0 2px 20px;padding-left:12px;border-left:1px dashed var(--mnc-tint-border,var(--mnc-border,#b9c9be));}'
            . '.mnc-ts3-nb-kids .mnc-ts3-nb-kids{margin-left:6px;padding-left:11px;}'
            . '.mnc-ts3-nb-grp.is-closed > .mnc-ts3-nb-kids{display:none;}'
            . '.mnc-ts3-nb-lbl{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-ts3-nb-r{margin-left:auto;display:inline-flex;align-items:center;flex-shrink:0;padding-left:3px;}'
            . '.mnc-ts3-nb-pane .mnc-ts3-nb-row a{text-decoration:none;color:var(--mnc-text,#1e293b);}'
            . '.mnc-ts3-nb-pane .mnc-ts3-nb-row a:hover{text-decoration:underline;color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));}'
            . '.mnc-ts3-nb-row.is-usr{font-weight:700;color:var(--mnc-tint-ink,var(--mnc-primary,#1d4ed8));}'
            . '.mnc-ts3-nb-foot{display:flex;justify-content:space-between;align-items:center;padding:5px 7px;background:var(--mnc-tint-head,var(--mnc-box-head-bg,var(--mnc-surface-alt,#f1f8f3)));border-top:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e2d9));font-size:10.5px;font-weight:700;}'
            . '.mnc-ts3-nb-pane .mnc-ts3-nb-foot a{color:var(--mnc-tint-ink,var(--mnc-primary,#15732b));text-decoration:none;}'
            . '.mnc-ts3-nb-pane .mnc-ts3-nb-foot a:hover{color:var(--mnc-primary-hover,var(--mnc-tint-accent,#14532d));text-decoration:underline;}'
            . 'html[data-mode="dark"] .mnc-ts3-nb-st.is-off,html[data-preset="black"] .mnc-ts3-nb-st.is-off,html[data-preset="dark"] .mnc-ts3-nb-st.is-off{color:#f87171;}'
            . 'html[data-mode="dark"] .mnc-ts3-nb-dot.is-on,html[data-preset="black"] .mnc-ts3-nb-dot.is-on,html[data-preset="dark"] .mnc-ts3-nb-dot.is-on{background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,.22);}'
            . '.mnc-ts3-nb-fold summary{cursor:pointer;font-weight:700;font-size:0.82rem;margin-bottom:0.4rem;}'
            . '.mnc-ts3-ico{vertical-align:-2px;flex-shrink:0;}'
            . '.mnc-ts3-gb{display:inline-flex;align-items:center;justify-content:center;width:13px;height:13px;border-radius:3px;font-size:8.5px;font-weight:800;color:#fff;}'
            . '.mnc-ts3-gb-sq{background:#7c3aed;}.mnc-ts3-gb-sa{background:#dc2626;}.mnc-ts3-gb-ca{background:#d97706;}.mnc-ts3-gb-op{background:#0284c7;}.mnc-ts3-gb-vo{background:#16a34a;}'
            . '.mnc-ts3-flag{display:inline-flex;align-items:center;}'
            . '</style>';
    }

    private function renderFrontendScript(): string
    {
        return '<script>(function(){'
            . 'var shell=document.querySelector(".mnc-ts3-shell");if(!shell)return;'
            . 'var host=shell.getAttribute("data-ts3-host")||"",port=shell.getAttribute("data-ts3-port")||"9987",pw=shell.getAttribute("data-ts3-pw")||"";'
            . 'var nickInp=document.getElementById("mnc-ts3-nick"),srInp=document.getElementById("mnc-ts3-search"),occBtn=document.getElementById("mnc-ts3-only-occ"),foldBtn=document.getElementById("mnc-ts3-fold-all"),refBtn=document.getElementById("mnc-ts3-refresh-btn");'
            . 'var onlyOcc=false,folded=false;'
            . 'function buildJoin(cid){var q=["port="+encodeURIComponent(port)];if(cid)q.push("cid="+encodeURIComponent(cid));if(nickInp&&nickInp.value.trim())q.push("nickname="+encodeURIComponent(nickInp.value.trim()));if(pw)q.push("password="+encodeURIComponent(pw));return "ts3server://"+encodeURIComponent(host)+"?"+q.join("&");}'
            . 'function bindJoin(){var cb=document.getElementById("mnc-ts3-connect-btn");if(cb&&host)cb.href=buildJoin("");shell.querySelectorAll("[data-ts3-join-cid]").forEach(function(a){a.href=buildJoin(a.getAttribute("data-ts3-join-cid"));});}'
            . 'function applyFilters(){var q=srInp?srInp.value.toLowerCase().trim():"";shell.querySelectorAll("[data-ts3-node]").forEach(function(el){var t=(el.getAttribute("data-ts3-text")||"").toLowerCase();var c=parseInt(el.getAttribute("data-ts3-cnt")||"0",10);var d=parseInt(el.getAttribute("data-ts3-depth")||"0",10);var ok=(!q||t.indexOf(q)!==-1)&&(!onlyOcc||c>0)&&(!folded||d===0);el.style.display=ok?"":"none";});}'
            . 'if(nickInp)nickInp.addEventListener("input",bindJoin);'
            . 'if(srInp)srInp.addEventListener("input",applyFilters);'
            . 'if(occBtn)occBtn.addEventListener("click",function(){onlyOcc=!onlyOcc;occBtn.classList.toggle("mnc-btn-primary",onlyOcc);applyFilters();});'
            . 'if(foldBtn)foldBtn.addEventListener("click",function(){folded=!folded;foldBtn.textContent=folded?"Alle aufklappen":"Alle zuklappen";applyFilters();});'
            . 'shell.querySelectorAll("[data-mnc-copy]").forEach(function(b){b.addEventListener("click",function(){var txt=b.getAttribute("data-mnc-copy")||"";if(navigator.clipboard){navigator.clipboard.writeText(txt).then(function(){var old=b.textContent;b.textContent="Kopiert!";setTimeout(function(){b.textContent=old;},1400);});}});});'
            . 'function doRefresh(force){var url=shell.getAttribute("data-ts3-refresh-url");if(!url)return;if(refBtn)refBtn.disabled=true;'
            . 'fetch(url+(force?"&force=1":""),{credentials:"same-origin"}).then(function(r){return r.json();}).then(function(d){'
            . 'if(!d||!d.ok)return;var ts=document.getElementById("mnc-ts3-tree-slot"),is=document.getElementById("mnc-ts3-info-slot"),sb=document.getElementById("mnc-ts3-slot-badge"),up=document.getElementById("mnc-ts3-updated"),dt=document.getElementById("mnc-ts3-dot");'
            . 'if(ts&&d.tree_html)ts.innerHTML=d.tree_html;if(is&&d.info_html)is.innerHTML=d.info_html;'
            . 'if(sb&&d.slot_text){sb.textContent=d.slot_text;}'
            . 'if(up&&d.updated)up.textContent="Stand: "+d.updated;if(dt)dt.className="mnc-ts3-dot "+(d.online?"is-on":"is-off");'
            . 'bindJoin();applyFilters();}).catch(function(){}).finally(function(){if(refBtn)refBtn.disabled=false;});}'
            . 'if(refBtn)refBtn.addEventListener("click",function(){doRefresh(true);});'
            . 'bindJoin();'
            . 'var iv=parseInt(shell.getAttribute("data-ts3-interval")||"20",10);if(iv>=5){setInterval(function(){if(!document.hidden)doRefresh(false);},iv*1000);}'
            . '})();</script>';
    }
}
