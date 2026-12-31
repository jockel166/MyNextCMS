<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

use MyNextCMS\Admin\CommunityAdminController;
use MyNextCMS\Admin\CommunityExtraAdminController;
use MyNextCMS\Admin\ConfigController;
use MyNextCMS\Admin\ContentAdminController;
use MyNextCMS\Admin\DashboardController;
use MyNextCMS\Admin\DesignMediaController;
use MyNextCMS\Admin\FaqAdminController;
use MyNextCMS\Admin\ForumAdminController;
use MyNextCMS\Admin\InfomailerController;
use MyNextCMS\Admin\MaintenanceController;
use MyNextCMS\Admin\NavigationAdminController;
use MyNextCMS\Admin\PluginsController;
use MyNextCMS\Admin\PortalContentAdminController;
use MyNextCMS\Admin\StatsBannerAdminController;
use MyNextCMS\Admin\UsersController;
use MyNextCMS\Services\BackupService;
use MyNextCMS\Services\UrlRewriter;

/**
 * Vertrauter 2-Spalten-ACP-Kernel (Navigation, Rechte-Gate, CSRF-Schutz & Plugin-Menü-Integration).
 */
final class AdminApp
{
    private View $view;
    private BackupService $backup;

    public function __construct(
        private readonly App $app,
        ?string $adminViewsDir = null,
        ?string $storageDir = null
    ) {
        $viewsPath = $adminViewsDir ?? (MNC_APP . '/Admin/views');
        $this->view = new View([$viewsPath]);
        $this->backup = new BackupService($this->app->db(), $storageDir);

        $this->app->translator()->load('acp');
        $this->registerCoreAdminRoutes();
    }

    public function app(): App { return $this->app; }
    public function view(): View { return $this->view; }
    public function backup(): BackupService { return $this->backup; }

    /**
     * Erzeugt die strukturierte 2-Spalten-ACP-Navigation (gefiltert nach Rechten, inkl. aktiver Plugins).
     *
     * @return list<array{key: string, label: string, icon: string, items: list<array{route: string, label: string, icon: string, permission: ?string}>}>
     */
    public function navigation(): array
    {
        $tr = $this->app->translator();
        $groups = [
            'home' => [
                'key' => 'home',
                'label' => 'ACP Übersicht',
                'icon' => 'home',
                'items' => [
                    ['route' => 'dashboard', 'label' => 'ACP Übersicht', 'icon' => 'home', 'permission' => 'acp.access'],
                ],
            ],
            'contents' => [
                'key' => 'contents',
                'label' => 'Inhalte',
                'icon' => 'file-text',
                'items' => [
                    ['route' => 'contents', 'label' => 'Inhalt Übersicht', 'icon' => 'file-text', 'permission' => 'content.manage'],
                    ['route' => 'content-edit', 'label' => 'Inhalt verfassen', 'icon' => 'plus', 'permission' => 'content.manage'],
                    ['route' => 'content-categories', 'label' => 'Kategorien', 'icon' => 'layers', 'permission' => 'content.manage'],
                    ['route' => 'content-themes', 'label' => 'Themen', 'icon' => 'folder', 'permission' => 'content.manage'],
                    ['route' => 'submissions', 'label' => 'Einsendungen', 'icon' => 'check-circle', 'permission' => 'content.manage'],
                    ['route' => 'wrappers', 'label' => 'Externe Inhalte', 'icon' => 'globe', 'permission' => 'content.manage'],
                ],
            ],
            'faq' => [
                'key' => 'faq',
                'label' => 'F.A.Q.',
                'icon' => 'help-circle',
                'items' => [
                    ['route' => 'faqs', 'label' => 'FAQ Übersicht', 'icon' => 'help-circle', 'permission' => 'faq.manage'],
                    ['route' => 'faqs&tab=compose', 'label' => 'Frage hinzufügen', 'icon' => 'plus', 'permission' => 'faq.manage'],
                    ['route' => 'faqs&tab=categories', 'label' => 'FAQ Kategorie', 'icon' => 'layers', 'permission' => 'faq.manage'],
                ],
            ],
            'forum' => [
                'key' => 'forum',
                'label' => 'Foren',
                'icon' => 'message-square',
                'items' => [
                    ['route' => 'forum-boards', 'label' => 'Kategorie Übersicht', 'icon' => 'message-square', 'permission' => 'forum.manage'],
                    ['route' => 'forum-boards&tab=new', 'label' => 'Kategorie hinzufügen', 'icon' => 'plus', 'permission' => 'forum.manage'],
                    ['route' => 'forum-notices', 'label' => 'Foreninformationen', 'icon' => 'bell', 'permission' => 'forum.manage'],
                    ['route' => 'forum-prefixes', 'label' => 'Themen-Präfixe', 'icon' => 'layers', 'permission' => 'forum.manage'],
                    ['route' => 'forum-ranks', 'label' => 'Forenränge', 'icon' => 'shield', 'permission' => 'forum.manage'],
                    ['route' => 'forum-polls', 'label' => 'Umfragen verwalten', 'icon' => 'bar-chart', 'permission' => 'forum.manage'],
                    ['route' => 'forum-info', 'label' => 'Foren-Statistik & Wartung', 'icon' => 'bar-chart', 'permission' => 'forum.manage'],
                ],
            ],
            'polls' => [
                'key' => 'polls',
                'label' => 'Abstimmungen',
                'icon' => 'bar-chart',
                'items' => [
                    ['route' => 'polls', 'label' => 'Abstimmung Übersicht', 'icon' => 'bar-chart', 'permission' => 'polls.manage'],
                    ['route' => 'polls&tab=new', 'label' => 'Abstimmung erstellen', 'icon' => 'plus', 'permission' => 'polls.manage'],
                ],
            ],
            'navigation' => [
                'key' => 'navigation',
                'label' => 'Navigation',
                'icon' => 'compass',
                'items' => [
                    ['route' => 'widgets', 'label' => 'Navboxen', 'icon' => 'layers', 'permission' => 'navigation.manage'],
                    ['route' => 'navigation', 'label' => 'Verweise', 'icon' => 'compass', 'permission' => 'navigation.manage'],
                ],
            ],
            'users' => [
                'key' => 'users',
                'label' => 'Benutzer',
                'icon' => 'users',
                'items' => [
                    ['route' => 'users', 'label' => 'Benutzer Übersicht', 'icon' => 'users', 'permission' => 'users.view'],
                    ['route' => 'user-edit', 'label' => 'Benutzerkonto erstellen', 'icon' => 'plus', 'permission' => 'users.manage'],
                    ['route' => 'groups', 'label' => 'Benutzergruppen', 'icon' => 'shield', 'permission' => 'groups.manage'],
                    ['route' => 'profile-fields', 'label' => 'Profilfelder', 'icon' => 'edit', 'permission' => 'users.manage'],
                    ['route' => 'user-avatars', 'label' => 'Benutzeravatare', 'icon' => 'user', 'permission' => 'users.manage'],
                    ['route' => 'user-photos', 'label' => 'Benutzerfotos', 'icon' => 'image', 'permission' => 'users.manage'],
                    ['route' => 'user-signatures', 'label' => 'Signatur-Bilder', 'icon' => 'image', 'permission' => 'users.manage'],
                    ['route' => 'users-cleanup', 'label' => 'Benutzer DB Säubern', 'icon' => 'trash', 'permission' => 'users.manage'],
                ],
            ],
            'misc' => [
                'key' => 'misc',
                'label' => 'Sonstiges',
                'icon' => 'layers',
                'items' => [
                    ['route' => 'infomailer', 'label' => 'Infomailer', 'icon' => 'mail', 'permission' => 'mail.infomailer'],
                    ['route' => 'banners', 'label' => 'Werbung & Banner', 'icon' => 'globe', 'permission' => 'config.manage'],
                    ['route' => 'comments', 'label' => 'Kommentare', 'icon' => 'message-square', 'permission' => 'comments.moderate'],
                    ['route' => 'backup', 'label' => 'Datenbank', 'icon' => 'database', 'permission' => 'backups.manage'],
                    ['route' => 'cleanup', 'label' => 'System- & DB-Cleanup', 'icon' => 'trash', 'permission' => 'backups.manage'],
                    ['route' => 'media', 'label' => 'Grafiken', 'icon' => 'upload', 'permission' => 'content.manage'],
                    ['route' => 'smilies', 'label' => 'Smilies', 'icon' => 'palette', 'permission' => 'forum.manage'],
                    ['route' => 'styles', 'label' => 'Designs', 'icon' => 'palette', 'permission' => 'themes.manage'],
                    ['route' => 'templates', 'label' => 'Vorlagen', 'icon' => 'file-text', 'permission' => 'themes.manage'],
                    ['route' => 'guestbook', 'label' => 'Gästebuch', 'icon' => 'book', 'permission' => 'guestbook.moderate'],
                    ['route' => 'broken-reports', 'label' => 'Defekt-Meldungen', 'icon' => 'alert-triangle', 'permission' => 'links.manage'],
                ],
            ],
            'stats' => [
                'key' => 'stats',
                'label' => 'Statistiken',
                'icon' => 'bar-chart',
                'items' => [
                    ['route' => 'stats', 'label' => 'Seitenzugriffe', 'icon' => 'bar-chart', 'permission' => 'acp.access'],
                    ['route' => 'stats&tab=referrers', 'label' => 'Referrer-Links', 'icon' => 'globe', 'permission' => 'acp.access'],
                    ['route' => 'sysinfo', 'label' => 'Systeminformationen', 'icon' => 'shield', 'permission' => 'acp.access'],
                ],
            ],
            'config' => [
                'key' => 'config',
                'label' => 'Konfiguration',
                'icon' => 'settings',
                'items' => [
                    ['route' => 'config-all', 'label' => 'Alle Einstellungen', 'icon' => 'layers', 'permission' => 'config.manage'],
                    ['route' => 'config', 'label' => 'Stammdaten', 'icon' => 'settings', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=meta', 'label' => 'Meta-Angaben', 'icon' => 'globe', 'permission' => 'config.manage'],
                    ['route' => 'config-mailer', 'label' => 'E-Mail-Versand', 'icon' => 'mail', 'permission' => 'config.manage'],
                    ['route' => 'config-frontpage', 'label' => 'Startseite', 'icon' => 'home', 'permission' => 'config.manage'],
                    ['route' => 'config-security', 'label' => 'Zensur- & Bannfunktionen', 'icon' => 'lock', 'permission' => 'config.manage'],
                    ['route' => 'config-modules', 'label' => 'Benachrichtigungen', 'icon' => 'bell', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=register', 'label' => 'Registrierung', 'icon' => 'plus', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=member', 'label' => 'Benutzer Einstellungen', 'icon' => 'users', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=avatars', 'label' => 'Foto- & Avatareinstellungen', 'icon' => 'image', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=stats', 'label' => 'Referrer-Einstellungen', 'icon' => 'bar-chart', 'permission' => 'config.manage'],
                    ['route' => 'config-maintenance', 'label' => 'Wartungs- & Servicemodus', 'icon' => 'alert-triangle', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=comments', 'label' => 'Kommentareinstellungen', 'icon' => 'message-square', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=guestbook', 'label' => 'Gästebuch Einstellung', 'icon' => 'book', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=content', 'label' => 'Inhalt Einstellung', 'icon' => 'file-text', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=links', 'label' => 'Defekte Inhalte', 'icon' => 'alert-triangle', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=forum', 'label' => 'Forum Einstellung', 'icon' => 'message-square', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=rss', 'label' => 'RSS Feed Einstellung', 'icon' => 'rss', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=social', 'label' => 'Soziale Netzwerke', 'icon' => 'globe', 'permission' => 'config.manage'],
                    ['route' => 'config-section&s=design', 'label' => 'Design, Theme & Ticker', 'icon' => 'palette', 'permission' => 'config.manage'],
                    ['route' => 'config-legal', 'label' => 'Rechtliches (DDG / DSGVO)', 'icon' => 'book', 'permission' => 'config.manage'],
                ],
            ],
            'plugins' => [
                'key' => 'plugins',
                'label' => 'AddOns',
                'icon' => 'puzzle',
                'items' => [
                    ['route' => 'plugins', 'label' => 'AddOn Übersicht', 'icon' => 'puzzle', 'permission' => 'plugins.manage'],
                ],
            ],
        ];

        $groupAliases = ['community' => 'misc'];

        // Eigene aufklappbare Plugin-Menügruppen automatisch einhängen (generische Core-API)
        $pluginGroups = $this->app->plugins()->adminMenuGroups();
        uasort($pluginGroups, static fn(array $a, array $b): int => $a['sorting'] <=> $b['sorting']);
        foreach ($pluginGroups as $pgKey => $pg) {
            if (!isset($groups[$pgKey])) {
                $groups[$pgKey] = [
                    'key' => $pg['key'],
                    'label' => $pg['label'],
                    'icon' => $pg['icon'],
                    'items' => [],
                ];
            }
        }

        // Menüeinträge aktiver Plugins automatisch einhängen (0 Core-Patches!)
        foreach ($this->app->plugins()->adminMenuItems() as $pItem) {
            $rawGroup = $groupAliases[$pItem['group']] ?? $pItem['group'];
            $gKey = isset($groups[$rawGroup]) ? $rawGroup : 'plugins';
            $groups[$gKey]['items'][] = [
                'route' => $pItem['slug'],
                'label' => $pItem['label'],
                'icon' => $pItem['icon'],
                'permission' => $pItem['permission'],
            ];
        }

        // Nach effektiven Rechten filtern
        $auth = $this->app->auth();
        $visible = [];
        foreach ($groups as $group) {
            $filteredItems = [];
            foreach ($group['items'] as $item) {
                if ($item['permission'] === null || $auth->can($item['permission'])) {
                    $filteredItems[] = $item;
                }
            }
            if ($filteredItems !== []) {
                $group['items'] = $filteredItems;
                $visible[] = $group;
            }
        }

        return $visible;
    }

    public function handle(Request $request): Response
    {
        $resolved = UrlRewriter::resolveAdminRequest($request);
        $response = $this->dispatchAdmin($resolved);
        if ($this->app->config()->getBool('pretty_urls_enabled', false)) {
            $basePath = UrlRewriter::detectBasePath($resolved, true);
            return UrlRewriter::rewriteResponse($response, $basePath, true);
        }
        return $response;
    }

    private function dispatchAdmin(Request $request): Response
    {
        Session::start($request->isHttps());

        $user = $this->app->auth()->user();
        if ($user === null) {
            Session::flash('warning', 'Bitte melden Sie sich an, um das ACP aufzurufen.');
            return Response::redirect('../index.php?route=login');
        }

        if (!$this->app->auth()->can('acp.access')) {
            return Response::html(
                '<h1>403 – Zugriff verweigert</h1><p>Ihr Benutzerkonto besitzt keine Berechtigung für die Administration.</p>'
                . '<p><a href="../index.php">Zurück zur Startseite</a></p>',
                403
            );
        }

        // Optionale zusätzliche ACP-Passwort-Bestätigung, wenn „Automatische Administrationsanmeldung“ auf Nein steht
        if (!$this->app->isDemoMode() && !$this->app->config()->getBool('acp_auto_login', true)) {
            $uid = (int)$user['id'];
            if ((int)Session::get('_mnc_acp_verified_uid', 0) !== $uid) {
                $reauthError = '';
                if ($request->isPost() && $request->postString('acp_reauth') === '1') {
                    if (!Security::verifyCsrf($request->postString(Security::CSRF_FIELD))) {
                        $reauthError = 'Sicherheits-Token ungültig. Bitte erneut versuchen.';
                    } elseif (password_verify($request->postString('acp_password'), (string)$user['password_hash'])) {
                        Session::set('_mnc_acp_verified_uid', $uid);
                        $this->app->auth()->audit($uid, 'acp.reauth_ok', [], $request->clientIp());
                        $targetRoute = Router::normalizeSlug($request->getString('route', 'dashboard'));
                        return Response::redirect('index.php?route=' . rawurlencode($targetRoute));
                    } else {
                        $reauthError = 'Passwort ist nicht korrekt.';
                    }
                }
                return $this->renderReauthGate($request, $user, $reauthError);
            }
        }

        $routeSlug = Router::normalizeSlug($request->getString('route', 'dashboard'));
        if ($routeSlug === 'home') {
            $routeSlug = 'dashboard';
        }

        $this->shareViewData($request, $routeSlug);

        if ($request->isPost()) {
            $token = $request->postString(Security::CSRF_FIELD);
            if (!Security::verifyCsrf($token)) {
                return $this->render('error', [
                    'pageTitle' => 'Sicherheitsprüfung fehlgeschlagen',
                    'errorCode' => 403,
                    'errorTitle' => 'CSRF-Prüfung fehlgeschlagen',
                    'errorMessage' => $this->app->translator()->get('error.csrf_invalid'),
                ], 403);
            }
        }

        // Zentraler ACP-Read-Only-Schutz im Live-Demo-Modus (blockiert ALLE POSTs, Backup-Downloads, phpinfo & schreibende GET-Aktionen)
        if ($this->app->isDemoMode()) {
            $demoAcpMsg = 'Demo-Modus (Nur-Lesen): Im Demo-Backend können alle Bereiche und Einstellungen eingesehen werden – Speichern, Uploads, Backups und Löschvorgänge sind deaktiviert.';
            $accept = strtolower($request->server('HTTP_ACCEPT', ''));
            $safeBack = $this->buildSafeDemoAdminReturnUrl($request, $routeSlug);

            if ($request->isPost()) {
                if ($request->isAjax() || str_contains($accept, 'application/json')) {
                    return Response::json(['ok' => false, 'demo' => true, 'error' => $demoAcpMsg], 403);
                }
                Session::flash('warning', $demoAcpMsg);
                return Response::redirect($safeBack);
            }

            if ($routeSlug === 'backup-download') {
                Session::flash('warning', 'Demo-Modus (Nur-Lesen): Der Download von Datenbank-Backups ist in der Live-Demo aus Sicherheitsgründen deaktiviert.');
                return Response::redirect('index.php?route=backup');
            }

            if (in_array($routeSlug, ['sysinfo', 'systeminfo'], true) && $request->getInt('phpinfo', 0) === 1) {
                Session::flash('warning', 'Demo-Modus (Nur-Lesen): Das vollständige PHP-Info-Popup ist in der Live-Demo aus Sicherheitsgründen deaktiviert.');
                return Response::redirect('index.php?route=sysinfo');
            }

            if ($this->hasMutatingDemoQuery($request)) {
                Session::flash('warning', $demoAcpMsg);
                return Response::redirect('index.php?route=' . rawurlencode($routeSlug));
            }
        }

        $match = $this->app->adminRouter()->match($routeSlug, $request->method());
        if ($match === null) {
            return $this->render('error', [
                'pageTitle' => 'Nicht gefunden',
                'errorCode' => 404,
                'errorTitle' => 'ACP-Bereich nicht gefunden',
                'errorMessage' => 'Die angeforderte Administrationsseite existiert nicht.',
            ], 404);
        }

        if (!$match['method_allowed']) {
            return $this->render('error', [
                'pageTitle' => 'Methode nicht erlaubt',
                'errorCode' => 405,
                'errorTitle' => 'HTTP-Methode nicht erlaubt',
                'errorMessage' => 'Diese ACP-Aktion unterstützt die verwendete HTTP-Methode nicht.',
            ], 405);
        }

        if ($match['permission'] !== null && !$this->app->auth()->can($match['permission'])) {
            return $this->render('error', [
                'pageTitle' => 'Zugriff verweigert',
                'errorCode' => 403,
                'errorTitle' => 'Fehlende Berechtigung',
                'errorMessage' => 'Für diesen Administrationsbereich fehlt Ihnen die Berechtigung (' . $match['permission'] . ').',
            ], 403);
        }

        $result = ($match['handler'])($request, $this);
        if ($result instanceof Response) {
            return $result;
        }

        return Response::html((string)$result);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], int $status = 200): Response
    {
        $html = $this->view->renderWithLayout('layout', $template, $data);
        return Response::html($html, $status);
    }

    private function shareViewData(Request $request, string $activeRoute): void
    {
        $this->view->share('adminApp', $this);
        $this->view->share('app', $this->app);
        $this->view->share('config', $this->app->config());
        $this->view->share('auth', $this->app->auth());
        $this->view->share('currentUser', $this->app->auth()->user());
        $unreadPm = 0;
        if ($this->app->auth()->id() > 0) {
            try {
                $unreadPm = $this->app->pm()->countUnread($this->app->auth()->id());
            } catch (\Throwable) {
                $unreadPm = 0;
            }
        }
        $this->view->share('unreadPmCount', $unreadPm);
        $this->view->share('statusColors', $this->app->statusColors());
        $this->view->share('navGroups', $this->navigation());
        $this->view->share('activeRoute', $activeRoute);
        $this->view->share('flashes', Session::pullFlashes());
        $this->view->share('request', $request);
        $this->view->share('roleCssVariables', $this->app->statusColors()->exportCssVariables());
        $this->app->refreshActiveTheme();
        $acpPreset = $this->app->resolvedTheme() === 'mynextgaming' ? 'green' : $this->app->resolvedPreset();
        $this->view->share('acpPreset', $acpPreset);
        $this->view->share('demoBarHtml', $this->app->renderDemoBarHtml(true));
        $this->view->share('t', fn(string $key, array $params = [], ?string $fallback = null): string => $this->app->translator()->get($key, $params, $fallback));
    }

    private function buildSafeDemoAdminReturnUrl(Request $request, string $routeSlug): string
    {
        $targetRoute = $routeSlug;
        $getMatch = $this->app->adminRouter()->match($targetRoute, 'GET');
        if ($getMatch === null || !$getMatch['method_allowed']) {
            $targetRoute = 'dashboard';
        }
        $params = ['route' => $targetRoute];
        foreach (['s', 'tab', 'id', 'type', 'page'] as $k) {
            $v = $request->getString($k, '');
            if ($v !== '' && preg_match('/^[a-zA-Z0-9_\-]{1,40}$/', $v) === 1) {
                $params[$k] = $v;
            }
        }
        return 'index.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    private function hasMutatingDemoQuery(Request $request): bool
    {
        if ($request->getString('delete', '') !== '' || $request->getString('remove', '') !== '') {
            return true;
        }
        $mutatingWords = ['delete', 'remove', 'drop', 'truncate', 'reset', 'install', 'uninstall', 'activate', 'deactivate', 'toggle', 'purge', 'clear', 'export'];
        foreach (['action', 'do', 'op', 'cmd'] as $param) {
            $val = strtolower($request->getString($param, ''));
            if ($val === '') {
                continue;
            }
            foreach ($mutatingWords as $w) {
                if (str_contains($val, $w)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Rendert die optionale ACP-Passwort-Bestätigung, wenn „Automatische Administrationsanmeldung“ deaktiviert ist.
     *
     * @param array<string, mixed> $user
     */
    private function renderReauthGate(Request $request, array $user, string $error): Response
    {
        $siteName = Security::escape($this->app->config()->getString('site_name', 'MyNextCMS'));
        $username = Security::escape((string)($user['username'] ?? 'Admin'));
        $targetRoute = Security::escape(Router::normalizeSlug($request->getString('route', 'dashboard')));
        $csrfField = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . Security::escape(Security::csrfToken()) . '">';
        $errHtml = $error !== ''
            ? '<div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:8px 10px;border-radius:4px;margin-bottom:12px;font-size:12.5px;">' . Security::escape($error) . '</div>'
            : '';

        $html = '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Administrationsanmeldung – ' . $siteName . '</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#eef2f5;font:13px/1.45 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#1e293b;}'
            . '.box{width:100%;max-width:400px;background:#fff;border:1px solid #c3d7c9;border-radius:8px;box-shadow:0 6px 24px rgba(16,64,25,.1);overflow:hidden;}'
            . '.hd{background:linear-gradient(180deg,#1f6b2e,#155221,#0f3f18);border-top:2px solid #2ea44f;color:#fff;padding:12px 16px;font-weight:700;font-size:14px;}'
            . '.bd{padding:16px;}label{display:block;font-weight:600;margin-bottom:4px;}'
            . 'input[type=password]{width:100%;box-sizing:border-box;padding:7px 10px;border:1px solid #b5cabd;border-radius:5px;font-size:13px;margin-bottom:12px;}'
            . '.btn{background:linear-gradient(180deg,#279440,#17722c);color:#fff;border:1px solid #134e1f;padding:7px 14px;border-radius:5px;font-weight:700;cursor:pointer;font-size:13px;}'
            . '.lnk{margin-left:10px;color:#475569;text-decoration:none;font-size:12.5px;}</style></head><body>'
            . '<div class="box"><div class="hd">Administrationsanmeldung bestätigen</div><div class="bd">'
            . '<p style="margin-top:0;color:#475569;">Sie sind als <strong>' . $username . '</strong> angemeldet. Bitte bestätigen Sie Ihr Passwort für den Zugang zum ACP.</p>'
            . $errHtml
            . '<form method="post" action="index.php?route=' . $targetRoute . '">'
            . $csrfField
            . '<input type="hidden" name="acp_reauth" value="1">'
            . '<label for="acp_password">Passwort</label>'
            . '<input type="password" id="acp_password" name="acp_password" required autofocus autocomplete="current-password">'
            . '<button type="submit" class="btn">ACP entsperren</button>'
            . '<a class="lnk" href="../index.php">Zurück zur Website</a>'
            . '</form></div></div></body></html>';

        return Response::html($html, 200);
    }

    private function registerCoreAdminRoutes(): void
    {
        $router = $this->app->adminRouter();

        $dashboard = new DashboardController($this);
        $contentAdmin = new ContentAdminController($this);
        $portalContentAdmin = new PortalContentAdminController($this);
        $faqAdmin = new FaqAdminController($this);
        $forumAdmin = new ForumAdminController($this);
        $communityAdmin = new CommunityAdminController($this);
        $extraAdmin = new CommunityExtraAdminController($this);
        $navAdmin = new NavigationAdminController($this);
        $users = new UsersController($this);
        $config = new ConfigController($this);
        $infomailer = new InfomailerController($this);
        $maintenance = new MaintenanceController($this);
        $designMedia = new DesignMediaController($this);
        $statsBanner = new StatsBannerAdminController($this);
        $plugins = new PluginsController($this);

        $router->add('dashboard', fn(Request $r): Response => $dashboard->index($r), ['GET'], 'acp.access');

        // Inhalte, Kategorien, Weblinks, Einreichungen, Defekt-Meldungen & Kommentare
        $router->add('contents', fn(Request $r): Response => $contentAdmin->index($r), ['GET', 'POST'], 'content.manage');
        $router->add('content-edit', fn(Request $r): Response => $contentAdmin->edit($r), ['GET', 'POST'], 'content.manage');
        $router->add('content-upload', fn(Request $r): Response => $contentAdmin->uploadImages($r), ['POST'], 'content.manage');
        $router->add('content-categories', fn(Request $r): Response => $contentAdmin->categories($r), ['GET', 'POST'], 'content.manage');
        $router->add('content-themes', fn(Request $r): Response => $contentAdmin->themes($r), ['GET', 'POST'], 'content.manage');
        $router->add('links-admin', fn(Request $r): Response => $portalContentAdmin->links($r), ['GET', 'POST'], 'links.manage');
        $router->add('submissions', fn(Request $r): Response => $portalContentAdmin->submissions($r), ['GET', 'POST'], 'content.manage');
        $router->add('broken-reports', fn(Request $r): Response => $portalContentAdmin->brokenReports($r), ['GET', 'POST'], 'links.manage');
        $router->add('wrappers', fn(Request $r): Response => $portalContentAdmin->wrappers($r), ['GET', 'POST'], 'content.manage');
        $router->add('comments', fn(Request $r): Response => $contentAdmin->comments($r), ['GET', 'POST'], 'comments.moderate');

        // FAQ
        $router->add('faqs', fn(Request $r): Response => $faqAdmin->index($r), ['GET', 'POST'], 'faq.manage');

        // Forum
        $router->add('forum-info', fn(Request $r): Response => $forumAdmin->info($r), ['GET', 'POST'], 'forum.manage');
        $router->add('forum-boards', fn(Request $r): Response => $forumAdmin->boards($r), ['GET', 'POST'], 'forum.manage');
        $router->add('forum-polls', fn(Request $r): Response => $forumAdmin->polls($r), ['GET', 'POST'], 'forum.manage');
        $router->add('forum-prefixes', fn(Request $r): Response => $forumAdmin->prefixes($r), ['GET', 'POST'], 'forum.manage');
        $router->add('forum-ranks', fn(Request $r): Response => $forumAdmin->ranks($r), ['GET', 'POST'], 'forum.manage');
        $router->add('forum-notices', fn(Request $r): Response => $forumAdmin->notices($r), ['GET', 'POST'], 'forum.manage');
        $router->add('smilies', fn(Request $r): Response => $forumAdmin->smilies($r), ['GET', 'POST'], 'forum.manage');

        // Gästebuch & Portal-Umfragen
        $router->add('guestbook', fn(Request $r): Response => $communityAdmin->guestbook($r), ['GET', 'POST'], 'guestbook.moderate');
        $router->add('polls', fn(Request $r): Response => $communityAdmin->polls($r), ['GET', 'POST'], 'polls.manage');

        // Bildergalerie, Eventkalender & Shoutbox (Fallback nur, falls kein aktives AddOn die Route bereitstellt)
        if (!$router->has('gallery-admin')) {
            $router->add('gallery-admin', fn(Request $r): Response => $extraAdmin->gallery($r), ['GET', 'POST'], 'gallery.manage');
        }
        if (!$router->has('calendar-admin')) {
            $router->add('calendar-admin', fn(Request $r): Response => $extraAdmin->calendar($r), ['GET', 'POST'], 'calendar.manage');
        }
        if (!$router->has('shoutbox-admin')) {
            $router->add('shoutbox-admin', fn(Request $r): Response => $extraAdmin->shoutbox($r), ['GET', 'POST'], 'shoutbox.moderate');
        }

        // Navigation & Widgets
        $router->add('navigation', fn(Request $r): Response => $navAdmin->menus($r), ['GET', 'POST'], 'navigation.manage');
        $router->add('widgets', fn(Request $r): Response => $navAdmin->widgets($r), ['GET', 'POST'], 'navigation.manage');

        // Benutzer, Rollen/Statusfarben, Gruppen, Profilfelder, Signatur-Bilder & Bereinigung
        $router->add('users', fn(Request $r): Response => $users->index($r), ['GET', 'POST'], 'users.view');
        $router->add('user-edit', fn(Request $r): Response => $users->edit($r), ['GET', 'POST'], 'users.manage');
        $router->add('roles', fn(Request $r): Response => $users->roles($r), ['GET', 'POST'], 'roles.manage');
        $router->add('groups', fn(Request $r): Response => $users->groups($r), ['GET', 'POST'], 'groups.manage');
        $router->add('profile-fields', fn(Request $r): Response => $users->profileFields($r), ['GET', 'POST'], 'users.manage');
        $router->add('user-avatars', fn(Request $r): Response => $users->avatars($r), ['GET', 'POST'], 'users.manage');
        $router->add('user-photos', fn(Request $r): Response => $users->photos($r), ['GET', 'POST'], 'users.manage');
        $router->add('user-signatures', fn(Request $r): Response => $users->signatures($r), ['GET', 'POST'], 'users.manage');
        $router->add('users-cleanup', fn(Request $r): Response => $users->cleanup($r), ['GET', 'POST'], 'users.manage');

        // Konfiguration (Alle Einstellungen + alle 20 Einzelbereiche + Testmail)
        $router->add('config-all', fn(Request $r): Response => $config->allOverview($r), ['GET'], 'config.manage');
        $router->add('config', fn(Request $r): Response => $config->general($r), ['GET', 'POST'], 'config.manage');
        $router->add('config-frontpage', fn(Request $r): Response => $config->frontpage($r), ['GET', 'POST'], 'config.manage');
        $router->add('config-section', fn(Request $r): Response => $config->section($r), ['GET', 'POST'], 'config.manage');
        $router->add('config-modules', fn(Request $r): Response => $config->modules($r), ['GET', 'POST'], 'config.manage');
        $router->add('config-mailer', fn(Request $r): Response => $config->mailer($r), ['GET', 'POST'], 'config.manage');
        $router->add('config-security', fn(Request $r): Response => $config->security($r), ['GET', 'POST'], 'config.manage');
        $router->add('config-maintenance', fn(Request $r): Response => $config->maintenance($r), ['GET', 'POST'], 'config.manage');
        $router->add('config-legal', fn(Request $r): Response => $config->legal($r), ['GET', 'POST'], 'config.manage');

        // Infomailer, Style-Studio, Template-Manager, Teaser-Slider, Medienmanager, Banner, Statistik, Backup, Cleanup & Systeminfo
        $router->add('styles', fn(Request $r): Response => $designMedia->styles($r), ['GET', 'POST'], 'themes.manage');
        $router->add('templates', fn(Request $r): Response => $designMedia->templates($r), ['GET', 'POST'], 'themes.manage');
        $router->add('teasers', fn(Request $r): Response => $designMedia->teasers($r), ['GET', 'POST'], 'content.manage');
        $router->add('media', fn(Request $r): Response => $designMedia->media($r), ['GET', 'POST'], 'content.manage');
        $router->add('banners', fn(Request $r): Response => $statsBanner->banners($r), ['GET', 'POST'], 'config.manage');
        $router->add('stats', fn(Request $r): Response => $statsBanner->stats($r), ['GET', 'POST'], 'acp.access');
        $router->add('infomailer', fn(Request $r): Response => $infomailer->index($r), ['GET', 'POST'], 'mail.infomailer');
        $router->add('backup', fn(Request $r): Response => $maintenance->backup($r), ['GET', 'POST'], 'backups.manage');
        $router->add('backup-download', fn(Request $r): Response => $maintenance->downloadBackup($r), ['GET'], 'backups.manage');
        $router->add('cleanup', fn(Request $r): Response => $maintenance->cleanup($r), ['GET', 'POST'], 'backups.manage');
        $router->add('messenger-cleanup', fn(Request $r): Response => $maintenance->messengerCleanup($r), ['GET', 'POST'], 'backups.manage');
        $router->add('sysinfo', fn(Request $r): Response => $maintenance->systemInfo($r), ['GET'], 'acp.access');
        $router->add('systeminfo', fn(Request $r): Response => $maintenance->systemInfo($r), ['GET'], 'acp.access');

        // 1-Klick-Plugin-Manager
        $router->add('plugins', fn(Request $r): Response => $plugins->index($r), ['GET', 'POST'], 'plugins.manage');
    }
}
