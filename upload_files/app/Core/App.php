<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

use MyNextCMS\Controllers\AuthController;
use MyNextCMS\Controllers\CommunityController;
use MyNextCMS\Controllers\CommunityExtraController;
use MyNextCMS\Controllers\ContentController;
use MyNextCMS\Controllers\ForumController;
use MyNextCMS\Controllers\PortalContentController;
use MyNextCMS\Controllers\ProfileController;
use MyNextCMS\Controllers\SiteController;
use MyNextCMS\Models\Comment;
use MyNextCMS\Models\Content;
use MyNextCMS\Models\EventCalendar;
use MyNextCMS\Models\Faq;
use MyNextCMS\Models\Forum;
use MyNextCMS\Models\ForumExtras;
use MyNextCMS\Models\Gallery;
use MyNextCMS\Models\Group;
use MyNextCMS\Models\Guestbook;
use MyNextCMS\Models\Navigation;
use MyNextCMS\Models\Poll;
use MyNextCMS\Models\PrivateMessage;
use MyNextCMS\Models\ProfileExtras;
use MyNextCMS\Models\Rating;
use MyNextCMS\Models\Role;
use MyNextCMS\Models\Shoutbox;
use MyNextCMS\Models\StatsAndBanners;
use MyNextCMS\Models\Style;
use MyNextCMS\Models\TemplateAndTeaser;
use MyNextCMS\Models\User;
use MyNextCMS\Models\Weblink;
use MyNextCMS\Models\Wrapper;
use MyNextCMS\Services\AttachmentUploader;
use MyNextCMS\Services\Captcha;
use MyNextCMS\Services\ImageUploader;
use MyNextCMS\Services\Mailer;
use MyNextCMS\Services\StatusColors;
use MyNextCMS\Services\UrlRewriter;
use MyNextCMS\Services\WidgetRenderer;

/**
 * Zentraler MyNextCMS-Kernel (Container, Frontend-Routing, CSRF-Guard, Theme-View-Chain & Plugin-Boot).
 */
final class App
{
    private Config $config;
    private Database $db;
    private Role $roles;
    private Group $groups;
    private User $users;
    private Content $contents;
    private Comment $comments;
    private Faq $faqs;
    private Forum $forum;
    private ForumExtras $forumExtras;
    private PrivateMessage $pm;
    private Guestbook $guestbook;
    private Poll $polls;
    private Gallery $gallery;
    private EventCalendar $calendar;
    private Shoutbox $shoutbox;
    private Navigation $navigation;
    private Weblink $links;
    private Rating $ratings;
    private ProfileExtras $profileExtras;
    private Style $styles;
    private TemplateAndTeaser $templateTeaser;
    private StatsAndBanners $statsAndBanners;
    private Wrapper $wrappers;
    private Permissions $permissions;
    private StatusColors $statusColors;
    private Mailer $mailer;
    private EventBus $events;
    private Auth $auth;
    private Router $frontendRouter;
    private Router $adminRouter;
    private PluginManager $plugins;
    private Translator $translator;
    private View $view;
    private ImageUploader $uploader;
    private AttachmentUploader $attachments;
    private Captcha $captcha;
    private WidgetRenderer $widgetRenderer;
    private float $bootStartTime;
    private string $themesBaseDir = '';
    private string $resolvedTheme = 'default';
    private string $resolvedPreset = 'petrol';
    private string $resolvedMngMode = 'dark';
    private int $activeStyleId = 0;
    private string $activeStyleCss = '';

    public function __construct(Config $config, Database $db, ?string $themesDir = null, ?string $pluginsDir = null)
    {
        $this->bootStartTime = microtime(true);
        $this->config = $config;
        $this->db = $db;

        $tz = $this->config->getString('site_timezone', (string)$this->config->file('timezone', 'Europe/Berlin'));
        if ($tz !== '' && in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            @date_default_timezone_set($tz);
        } elseif ((string)$this->config->file('timezone', 'Europe/Berlin') !== '') {
            @date_default_timezone_set((string)$this->config->file('timezone', 'Europe/Berlin'));
        }
        \MyNextCMS\Services\Bbcode::setWordWrap(max(0, min(500, $this->config->getInt('text_wordwrap', 60))));
        \MyNextCMS\Services\Bbcode::setYoutubeTwoClick($this->config->getBool('bbcode_youtube_two_click', false));

        $this->roles = new Role($this->db);
        $this->groups = new Group($this->db);
        $this->users = new User($this->db);
        $this->contents = new Content($this->db);
        $this->comments = new Comment($this->db);
        $this->faqs = new Faq($this->db);
        $this->forum = new Forum($this->db);
        $this->forumExtras = new ForumExtras($this->db);
        $this->pm = new PrivateMessage($this->db);
        $this->guestbook = new Guestbook($this->db);
        $this->polls = new Poll($this->db);
        $this->gallery = new Gallery($this->db);
        $this->calendar = new EventCalendar($this->db);
        $this->shoutbox = new Shoutbox($this->db);
        $this->navigation = new Navigation($this->db);
        $this->links = new Weblink($this->db);
        $this->ratings = new Rating($this->db);
        $this->profileExtras = new ProfileExtras($this->db);
        $this->styles = new Style($this->db);
        $this->templateTeaser = new TemplateAndTeaser($this->db);
        $this->statsAndBanners = new StatsAndBanners($this->db);
        $this->wrappers = new Wrapper($this->db);
        $this->permissions = new Permissions($this->roles, $this->groups);
        $this->statusColors = new StatusColors($this->roles, $this->config);
        $this->mailer = new Mailer($this->config);
        $this->events = new EventBus();
        $this->auth = new Auth($this->db, $this->config, $this->users, $this->permissions, $this->mailer, $this->events);
        $this->uploader = new ImageUploader();
        $this->attachments = new AttachmentUploader($this->db);
        $this->captcha = new Captcha($this->config);
        $this->widgetRenderer = new WidgetRenderer($this);

        $this->frontendRouter = new Router();
        $this->adminRouter = new Router();
        $this->plugins = new PluginManager(
            $pluginsDir ?? MNC_PLUGINS,
            $this->frontendRouter,
            $this->adminRouter,
            $this->events
        );

        $locale = (string)$this->config->file('locale', 'de');
        $this->translator = new Translator(MNC_APP . '/Lang', $locale);
        $this->translator->load('core');
        $this->translator->load('auth');

        $themesBase = rtrim(str_replace('\\', '/', $themesDir ?? MNC_THEMES), '/');
        $this->themesBaseDir = $themesBase;
        $this->resolveActiveThemeAndView();

        $this->registerCoreFrontendRoutes();
        \MyNextCMS\Services\Bbcode::clearCustomTags();
        $this->bootPlugins();
        $this->events->filter('app.booted', '', ['app' => $this]);
        if ($this->isDemoMode()) {
            $this->events->listen('layout.before_header', fn(mixed $html): string => $this->renderDemoBarHtml(false) . (is_string($html) ? $html : ''), 5);
        }
        $this->bootSmilies();
        $this->events->listen('auth.registered', function (array $payload): void {
            $uname = (string)($payload['username'] ?? 'Unbekannt');
            $mail = (string)($payload['email'] ?? '');
            $uid = (int)($payload['id'] ?? 0);
            $this->notifyEvent(
                'reg',
                'Neue Registrierung: ' . $uname,
                "Ein neuer Benutzer hat sich registriert.\nBenutzername: {$uname} (ID #{$uid})\nE-Mail: {$mail}",
                $uid
            );
        });
    }

    /**
     * Liefert die effektiv aktive Design-Auswahl (Session-Switcher oder persönliches Profil-Design `theme_override`).
     */
    private function effectiveThemeChoice(): string
    {
        if (!$this->config->getBool('member_allow_design_switch', true)) {
            return '';
        }
        $sessionChoice = isset($_SESSION['_mnc_theme_choice']) && is_string($_SESSION['_mnc_theme_choice'])
            ? trim($_SESSION['_mnc_theme_choice'])
            : '';
        if ($sessionChoice !== '' && self::isValidThemeChoice($sessionChoice)) {
            return $sessionChoice;
        }
        try {
            $uid = isset($_SESSION[Auth::SESSION_USER_KEY]) ? (int)$_SESSION[Auth::SESSION_USER_KEY] : 0;
            if ($uid > 0) {
                $user = $this->users->findById($uid);
                if ($user !== null && (int)($user['status'] ?? 0) === User::STATUS_ACTIVE) {
                    $userChoice = trim((string)($user['theme_override'] ?? ''));
                    if ($userChoice !== '' && self::isValidThemeChoice($userChoice)) {
                        return $userChoice;
                    }
                }
            }
        } catch (\Throwable) {
            // Optional während sehr frühem Boot vor Tabellen-Init
        }
        return '';
    }

    public static function isValidThemeChoice(string $choice): bool
    {
        return str_starts_with($choice, 'default:')
            || str_starts_with($choice, 'style:')
            || preg_match('/^[a-z0-9_\-]+:(dark|light)$/', $choice) === 1;
    }

    /**
     * Löst aktives Theme, Farbdesign, ACP-Style & View-Suchpfade auf (inkl. Session-Design-Switcher & Profil-Design).
     * Muss nach Session::start() in handleFrontend() erneut laufen, da index.php App vor Session::start() bootet.
     */
    private function resolveActiveThemeAndView(): void
    {
        $activeTheme = (string)preg_replace('/[^a-z0-9_\-]/i', '', $this->config->getString('site_theme', 'default'));
        $activePreset = Style::normalizePreset($this->config->getString('site_color_preset', 'petrol'));
        $activeMngMode = $this->config->getString('mng_theme_mode', 'light') === 'dark' ? 'dark' : 'light';
        $this->activeStyleId = 0;
        $this->activeStyleCss = '';

        // Optionaler Standard-Style aus dem ACP Style-Studio (mnc_styles)
        $activeStyle = null;
        $sessionChoice = $this->effectiveThemeChoice();
        try {
            if (str_starts_with($sessionChoice, 'style:')) {
                $sid = (int)substr($sessionChoice, 6);
                $cand = $this->styles->findById($sid);
                if ($cand !== null && !empty($cand['allow_user_switch'])) {
                    $activeStyle = $cand;
                }
            } elseif ($sessionChoice === '') {
                $activeStyle = $this->styles->findDefault();
            }
        } catch (\Throwable) {
            $activeStyle = null;
        }

        if ($activeStyle !== null) {
            $activeTheme = (string)$activeStyle['base_theme'];
            $activePreset = Style::normalizePreset((string)$activeStyle['color_preset']);
            $activeMngMode = (string)$activeStyle['mng_mode'] === 'light' ? 'light' : 'dark';
            $this->activeStyleId = (int)$activeStyle['id'];
            $this->activeStyleCss = Style::renderStyleCss($activeStyle);
        }

        // Optionaler Besucher-Design-Umschalter aus der Session („… Ihr Design!“)
        if ($sessionChoice !== '' && str_contains($sessionChoice, ':') && !str_starts_with($sessionChoice, 'style:')) {
            [$sTheme, $sVariant] = explode(':', $sessionChoice, 2);
            if ($sTheme === 'default' && (isset(Style::PRESETS[$sVariant]) || isset(Style::PRESET_ALIASES[$sVariant]))) {
                $activeTheme = 'default';
                $activePreset = Style::normalizePreset($sVariant);
            } elseif ($sTheme !== 'default' && in_array($sVariant, ['dark', 'light'], true) && $this->hasTheme($sTheme)) {
                $activeTheme = $sTheme;
                $activeMngMode = $sVariant;
            }
        }

        if ($activeTheme !== 'default' && !$this->hasTheme($activeTheme)) {
            $activeTheme = 'default';
        }

        $this->resolvedTheme = $activeTheme !== '' ? $activeTheme : 'default';
        $this->resolvedPreset = $activePreset !== '' ? $activePreset : 'petrol';
        $this->resolvedMngMode = $activeMngMode;

        $searchPaths = [];
        if ($this->resolvedTheme !== 'default' && is_dir($this->themesBaseDir . '/' . $this->resolvedTheme . '/views')) {
            $searchPaths[] = $this->themesBaseDir . '/' . $this->resolvedTheme . '/views';
        }
        $searchPaths[] = $this->themesBaseDir . '/default/views';
        $this->view = new View($searchPaths);
        $this->view->setDebugComments($this->config->getBool('debug_template_comments', false));
    }

    public static function bootFromConfig(?string $configFile = null): self
    {
        $cfg = new Config($configFile);
        $db = Database::connect(
            (string)$cfg->file('db.host', 'localhost'),
            (string)$cfg->file('db.database', ''),
            (string)$cfg->file('db.username', ''),
            (string)$cfg->file('db.password', ''),
            (string)$cfg->file('db.prefix', Version::DEFAULT_PREFIX),
            (int)$cfg->file('db.port', 3306)
        );
        $cfg->loadFromDatabase($db);
        return new self($cfg, $db);
    }

    /**
     * Sendet konfigurierte Admin-/Team-Benachrichtigungen (per E-Mail & per PN) für Portal-Ereignisse
     * ('reg', 'comment', 'guestbook', 'forum', 'submit').
     */
    public function notifyEvent(string $event, string $subject, string $body, int $excludeUserId = 0): void
    {
        if (!in_array($event, ['reg', 'comment', 'guestbook', 'forum', 'submit', 'user_delete'], true)) {
            return;
        }
        $siteName = $this->config->getString('site_name', 'MyNextCMS');
        $fullSubject = "[{$siteName}] " . mb_substr($subject, 0, 120);

        $rawEmails = trim($this->config->getString('notify_' . $event . '_emails', ''));
        if ($rawEmails !== '') {
            $sentMails = [];
            foreach (preg_split('/[\r\n,;]+/', $rawEmails) ?: [] as $line) {
                $addr = strtolower(trim($line));
                if ($addr === '' || isset($sentMails[$addr]) || filter_var($addr, FILTER_VALIDATE_EMAIL) === false) {
                    continue;
                }
                $sentMails[$addr] = true;
                try {
                    $this->mailer->send($addr, $fullSubject, $body, false);
                } catch (\Throwable) {
                    // Benachrichtigung darf Kernaktion nicht abbrechen
                }
            }
        }

        $rawPms = trim($this->config->getString('notify_' . $event . '_pms', ''));
        if ($rawPms !== '') {
            $sentIds = [];
            foreach (preg_split('/[\r\n,;]+/', $rawPms) ?: [] as $line) {
                $rid = (int)trim($line);
                if ($rid <= 0 || isset($sentIds[$rid]) || ($excludeUserId > 0 && $rid === $excludeUserId)) {
                    continue;
                }
                $sentIds[$rid] = true;
                try {
                    $target = $this->users->findById($rid);
                    if ($target !== null && (int)$target['status'] === User::STATUS_ACTIVE) {
                        $sender = $excludeUserId > 0 ? $excludeUserId : $rid;
                        $this->pm->send($sender, $rid, mb_substr($subject, 0, 140), $body);
                    }
                } catch (\Throwable) {
                    // Ignorieren
                }
            }
        }
    }

    public function config(): Config { return $this->config; }
    public function isDemoMode(): bool { return $this->config->isDemoMode(); }
    /** @return array<string, array{key: string, label: string, identifier: string, password: string, role_label: string}> */
    public function demoAccounts(): array { return $this->config->demoAccounts(); }
    public function db(): Database { return $this->db; }
    public function roles(): Role { return $this->roles; }
    public function groups(): Group { return $this->groups; }
    public function users(): User { return $this->users; }
    public function contents(): Content { return $this->contents; }
    public function comments(): Comment { return $this->comments; }
    public function faqs(): Faq { return $this->faqs; }
    public function forum(): Forum { return $this->forum; }
    public function forumExtras(): ForumExtras { return $this->forumExtras; }
    public function pm(): PrivateMessage { return $this->pm; }
    public function guestbook(): Guestbook { return $this->guestbook; }
    public function polls(): Poll { return $this->polls; }
    public function gallery(): Gallery { return $this->gallery; }
    public function calendar(): EventCalendar { return $this->calendar; }
    public function shoutbox(): Shoutbox { return $this->shoutbox; }
    public function navigation(): Navigation { return $this->navigation; }
    public function links(): Weblink { return $this->links; }
    public function ratings(): Rating { return $this->ratings; }
    public function profileExtras(): ProfileExtras { return $this->profileExtras; }
    public function styles(): Style { return $this->styles; }
    public function templateTeaser(): TemplateAndTeaser { return $this->templateTeaser; }
    public function statsAndBanners(): StatsAndBanners { return $this->statsAndBanners; }
    public function wrappers(): Wrapper { return $this->wrappers; }
    public function activeStyleId(): int { return $this->activeStyleId; }
    public function activeStyleCss(): string { return $this->activeStyleCss; }
    public function permissions(): Permissions { return $this->permissions; }
    public function statusColors(): StatusColors { return $this->statusColors; }
    public function mailer(): Mailer { return $this->mailer; }
    public function events(): EventBus { return $this->events; }
    public function auth(): Auth { return $this->auth; }
    public function frontendRouter(): Router { return $this->frontendRouter; }
    public function adminRouter(): Router { return $this->adminRouter; }
    public function plugins(): PluginManager { return $this->plugins; }
    public function translator(): Translator { return $this->translator; }
    public function view(): View { return $this->view; }
    public function uploader(): ImageUploader { return $this->uploader; }
    public function attachments(): AttachmentUploader { return $this->attachments; }
    public function captcha(): Captcha { return $this->captcha; }
    public function widgetRenderer(): WidgetRenderer { return $this->widgetRenderer; }
    public function hasTheme(string $slug): bool
    {
        $clean = (string)preg_replace('/[^a-z0-9_\-]/i', '', $slug);
        return $clean !== '' && is_dir($this->themesBaseDir . '/' . $clean . '/views');
    }

    /**
     * Liefert alle lokal installierten Theme-Slugs (z. B. default, optional mynextgaming).
     *
     * @return list<string>
     */
    public function availableThemes(): array
    {
        $out = ['default'];
        if (!is_dir($this->themesBaseDir)) {
            return $out;
        }
        foreach (scandir($this->themesBaseDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === 'default') {
                continue;
            }
            if (is_dir($this->themesBaseDir . '/' . $entry . '/views')) {
                $out[] = $entry;
            }
        }
        return $out;
    }

    public function refreshActiveTheme(): void { $this->resolveActiveThemeAndView(); }
    public function resolvedTheme(): string { return $this->resolvedTheme; }
    public function resolvedPreset(): string
    {
        $choice = $this->effectiveThemeChoice();
        if (str_starts_with($choice, 'default:') || $this->activeStyleId > 0) {
            return Style::normalizePreset($this->resolvedPreset);
        }
        return Style::normalizePreset($this->config->getString('site_color_preset', 'petrol'));
    }
    public function resolvedMngMode(): string
    {
        $choice = $this->effectiveThemeChoice();
        if (
            (str_contains($choice, ':') && !str_starts_with($choice, 'default:') && !str_starts_with($choice, 'style:'))
            || $this->activeStyleId > 0
        ) {
            return $this->resolvedMngMode;
        }
        return $this->config->getString('mng_theme_mode', 'dark') === 'light' ? 'light' : 'dark';
    }
    public function elapsedSeconds(): float { return max(0.0001, microtime(true) - $this->bootStartTime); }

    public function handleFrontend(Request $request): Response
    {
        $resolved = UrlRewriter::resolveFrontendRequest($request);
        $response = $this->dispatchFrontend($resolved);
        if ($this->config->getBool('pretty_urls_enabled', false)) {
            $basePath = UrlRewriter::detectBasePath($resolved, false);
            return UrlRewriter::rewriteResponse($response, $basePath, false);
        }
        return $response;
    }

    private function dispatchFrontend(Request $request): Response
    {
        Session::start($request->isHttps());
        $this->resolveActiveThemeAndView();

        $bypassRole = trim($this->config->getString('captcha_bypass_role', ''));
        $this->captcha->setBypassed($bypassRole !== '' && $this->auth->check() && $this->auth->hasMinRole($bypassRole));

        $routeSlug = $this->resolveRouteSlug($request);
        if (!$this->isDemoMode()) {
            $this->auth->trackSession($request, $routeSlug);
            if ($request->method() === 'GET') {
                try {
                    $this->statsAndBanners->recordVisit(
                        $routeSlug,
                        (string)$request->server('HTTP_REFERER', ''),
                        $request->host(),
                        $this->config->getBool('stats_tracking_enabled', true),
                        $this->config->getBool('referer_tracking_enabled', true),
                        $this->config->getString('referer_filter', '')
                    );
                } catch (\Throwable) {
                    // Besucherzähler darf Seitenaufruf niemals blockieren
                }
            }
        }

        $this->shareCommonViewData($request, $routeSlug);

        // Globaler Wartungsmodus, IP-Bannliste & Referer-Sperre (Login/Logout bleiben für Admins erreichbar)
        $isAdmin = $this->auth->can('acp.access');
        if (!$isAdmin && !in_array($routeSlug, ['login', 'logout'], true)) {
            $bannedRaw = trim($this->config->getString('banned_ips', ''));
            if ($bannedRaw !== '' && self::isIpBanned($request->clientIp(), $bannedRaw)) {
                return $this->renderError(
                    403,
                    'Zugriff gesperrt',
                    'Deine IP-Adresse wurde durch die Administration gesperrt.'
                );
            }
            $bannedRefRaw = trim($this->config->getString('banned_referrers', ''));
            $refHeader = trim((string)$request->server('HTTP_REFERER', ''));
            if ($bannedRefRaw !== '' && $refHeader !== '' && self::isPatternMatched($refHeader, $bannedRefRaw)) {
                return $this->renderError(
                    403,
                    'Zugriff gesperrt',
                    'Der Zugriff über diese Herkunftsadresse wurde durch die Administration gesperrt.'
                );
            }
        }
        if (
            !$isAdmin
            && $this->config->getBool('site_maintenance', false)
            && !in_array($routeSlug, ['login', 'logout'], true)
        ) {
            return $this->renderPage('errors/maintenance', [
                'pageTitle' => 'Wartungsmodus',
                'maintenanceMessage' => $this->config->getString(
                    'site_maintenance_msg',
                    'Die Website befindet sich kurzzeitig im Wartungsmodus.'
                ),
                'isModuleService' => false,
            ], 503)->withHeader('Retry-After', '1800');
        }

        // Gezielter Modul-Servicemodus für einzelne Core- & aktive AddOn-Routen (Login/Logout stets geschützt)
        $serviceEnabled = $this->config->getBool('service_mode_enabled', true);
        $serviceRoutes = $this->config->get('service_mode_routes', []);
        if (
            !$isAdmin
            && $serviceEnabled
            && !in_array($routeSlug, ['login', 'logout'], true)
            && is_array($serviceRoutes)
            && $serviceRoutes !== []
        ) {
            $expanded = $this->plugins->expandServiceRoutes(array_values(array_map('strval', $serviceRoutes)));
            // Core-Modul-Gruppen mit zugehörigen Unterrouten erweitern
            $groupMap = [
                'news' => ['news', 'articles', 'archive'],
                'forum' => ['forum', 'forum-board', 'forum-topic', 'forum-new-topic', 'forum-search', 'forum-stats', 'forum-favorites', 'forum-top-users'],
                'members' => ['members', 'profile', 'team'],
                'links' => ['links', 'link-go'],
            ];
            $blockedRoutes = [];
            foreach ($expanded as $er) {
                $blockedRoutes[] = $er;
                if (isset($groupMap[$er])) {
                    foreach ($groupMap[$er] as $sub) {
                        $blockedRoutes[] = $sub;
                    }
                }
            }
            if (in_array($routeSlug, $blockedRoutes, true)) {
                $svcMsg = trim($this->config->getString('service_mode_msg', ''));
                return $this->renderPage('errors/maintenance', [
                    'pageTitle' => 'Bereich im Servicemodus',
                    'maintenanceMessage' => $svcMsg !== ''
                        ? $svcMsg
                        : 'Dieser Bereich befindet sich derzeit im Servicemodus und steht in Kürze wieder zur Verfügung.',
                    'isModuleService' => true,
                ], 503)->withHeader('Retry-After', '600');
            }
        }

        // Zu große POST-/Upload-Anfragen (PHP leert $_POST/$_FILES bei Überschreitung von post_max_size)
        if ($request->isPost() && !$request->hasPostPayload()) {
            $contentLen = (int)($request->server('CONTENT_LENGTH', '0'));
            if ($contentLen > 0) {
                $postMax = (string)(ini_get('post_max_size') ?: '8M');
                $upMax = (string)(ini_get('upload_max_filesize') ?: '2M');
                return $this->renderError(
                    413,
                    'Upload zu groß',
                    'Die gesendete Datei überschreitet das zulässige Server-Limit (post_max_size: ' . $postMax . ', upload_max_filesize: ' . $upMax . '). Bitte wählen Sie eine kleinere Datei.'
                );
            }
        }

        // Zentraler CSRF-Schutz für alle POST-Anfragen im gesamten Frontend
        if ($request->isPost()) {
            $token = $request->postString(Security::CSRF_FIELD);
            if (!Security::verifyCsrf($token)) {
                return $this->renderError(403, 'Sicherheitsprüfung fehlgeschlagen', $this->translator->get('error.csrf_invalid'));
            }
        }

        // Zentraler Read-Only-Schutz im Live-Demo-Modus (erlaubt nur Login, Logout, 1-Klick-Demo-Login & Session-Theme-Wechsel)
        if ($this->isDemoMode() && $request->isPost()) {
            $demoAllowedPost = ['login', 'logout', 'demo-login', 'switch-theme'];
            if (!in_array($routeSlug, $demoAllowedPost, true)) {
                $msg = 'Demo-Modus (Nur-Lesen): Änderungen, Beiträge, Uploads und E-Mails sind in dieser Live-Demo deaktiviert.';
                $accept = strtolower($request->server('HTTP_ACCEPT', ''));
                if ($request->isAjax() || str_contains($accept, 'application/json')) {
                    return Response::json(['ok' => false, 'demo' => true, 'error' => $msg], 403);
                }
                Session::flash('warning', $msg);
                $redirectTarget = $this->safeDemoBackUrl($request, $routeSlug);
                return Response::redirect($redirectTarget);
            }
        }

        $match = $this->frontendRouter->match($routeSlug, $request->method());
        if ($match === null) {
            return $this->renderError(
                404,
                $this->translator->get('error.404_title'),
                $this->translator->get('error.404_text')
            );
        }

        if (!$match['method_allowed']) {
            return $this->renderError(405, 'Methode nicht erlaubt', 'Diese Aktion unterstützt die verwendete HTTP-Methode nicht.');
        }

        if ($match['permission'] !== null && !$this->auth->can($match['permission'])) {
            return $this->renderError(
                403,
                $this->translator->get('error.403_title'),
                $this->translator->get('error.403_text')
            );
        }

        $result = ($match['handler'])($request, $this);
        if ($result instanceof Response) {
            return $result;
        }

        return Response::html((string)$result);
    }

    public function renderPage(string $template, array $data = [], int $status = 200): Response
    {
        $html = $this->view->renderWithLayout('layout', $template, $data);
        return Response::html($html, $status);
    }

    public function renderError(int $status, string $title, string $message): Response
    {
        return $this->renderPage('errors/error', [
            'pageTitle' => $title,
            'errorCode' => $status,
            'errorTitle' => $title,
            'errorMessage' => $message,
        ], $status);
    }

    public function baseUrl(Request $request): string
    {
        $configured = rtrim($this->config->getString('site_url', ''), '/');
        if ($configured !== '') {
            return $configured;
        }
        $scheme = $request->isHttps() ? 'https://' : 'http://';
        return $scheme . $request->host();
    }

    /**
     * Ermittelt nach einer blockierten Demo-POST-Anfrage eine sichere Same-Origin-Rücksprung-URL.
     */
    private function safeDemoBackUrl(Request $request, string $routeSlug): string
    {
        $ref = trim($request->server('HTTP_REFERER', ''));
        if ($ref !== '') {
            $parsed = @parse_url($ref);
            $refHost = strtolower((string)($parsed['host'] ?? ''));
            $reqHost = preg_replace('/:\d+$/', '', $request->host());
            if ($refHost !== '' && $refHost === $reqHost) {
                $path = (string)($parsed['path'] ?? '/');
                $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . (string)$parsed['query'] : '';
                if (str_starts_with($path, '/')) {
                    return $path . $query;
                }
            }
        }
        $getMatch = $this->frontendRouter->match($routeSlug, 'GET');
        if ($getMatch !== null && $getMatch['method_allowed']) {
            return 'index.php?route=' . rawurlencode($routeSlug);
        }
        return 'index.php?route=home';
    }

    /**
     * Rendert die kompakte Live-Demo-Leiste (Frontend & ACP) mit 1-Klick-Demo-User- & Demo-Admin-Login.
     */
    public function renderDemoBarHtml(bool $isAdmin = false): string
    {
        if (!$this->isDemoMode()) {
            return '';
        }
        $accounts = $this->demoAccounts();
        $user = $this->auth->user();
        $prefix = $isAdmin ? '../' : '';
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . Security::escape(Security::csrfToken()) . '">';
        $hasUser = isset($accounts['user']);
        $hasAdmin = isset($accounts['admin']);
        $canAcp = $user !== null && $this->auth->can('acp.access');

        $css = '<style>'
            . '.mnc-demo-bar{background:linear-gradient(90deg,#0b2530 0%,#0f3b3a 55%,#132a36 100%);border-bottom:2px solid #f59e0b;color:#eef7f9;font:12.5px/1.35 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;padding:7px 14px;position:relative;z-index:95;}'
            . '.mnc-demo-bar-in{max-width:1320px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:8px 14px;flex-wrap:wrap;}'
            . '.mnc-demo-bar-left{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-demo-badge{display:inline-flex;align-items:center;gap:5px;padding:2px 8px;border-radius:999px;background:#f59e0b;color:#111827;font-weight:800;font-size:10.5px;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap;}'
            . '.mnc-demo-txt{color:#d7edf0;font-size:12px;}'
            . '.mnc-demo-txt strong{color:#ffffff;}'
            . '.mnc-demo-bar-acts{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}'
            . '.mnc-demo-bar form{margin:0;display:inline-flex;}'
            . '.mnc-demo-btn{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:6px;border:1px solid rgba(255,255,255,.26);background:rgba(255,255,255,.1);color:#ffffff !important;font:600 11.5px/1.25 inherit;cursor:pointer;text-decoration:none !important;white-space:nowrap;transition:background .14s ease;}'
            . '.mnc-demo-btn:hover{background:rgba(255,255,255,.2);}'
            . '.mnc-demo-btn.is-user{background:#0f766e;border-color:#2dd4bf;}'
            . '.mnc-demo-btn.is-user:hover{background:#118b82;}'
            . '.mnc-demo-btn.is-admin{background:#b45309;border-color:#fbbf24;}'
            . '.mnc-demo-btn.is-admin:hover{background:#d97706;}'
            . '@media(max-width:720px){.mnc-demo-bar{padding:6px 10px;}.mnc-demo-txt{font-size:11.5px;}}'
            . '</style>';

        $actions = [];
        if ($user === null) {
            if ($hasUser) {
                $actions[] = '<form method="post" action="' . $prefix . 'index.php?route=demo-login">' . $csrf
                    . '<input type="hidden" name="account" value="user">'
                    . '<button type="submit" class="mnc-demo-btn is-user">Demo-User testen</button></form>';
            }
            if ($hasAdmin) {
                $actions[] = '<form method="post" action="' . $prefix . 'index.php?route=demo-login">' . $csrf
                    . '<input type="hidden" name="account" value="admin">'
                    . '<input type="hidden" name="goto" value="acp">'
                    . '<button type="submit" class="mnc-demo-btn is-admin">Demo-Admin (ACP)</button></form>';
            }
            $actions[] = '<a class="mnc-demo-btn" href="' . $prefix . 'index.php?route=login">Zugangsdaten</a>';
            $statusText = 'Live-Demo im <strong>Nur-Lesen-Modus</strong> – alles frei ansehen, Änderungen &amp; Uploads deaktiviert, täglicher Auto-Reset.';
        } else {
            $uname = Security::escape((string)$user['username']);
            if ($isAdmin) {
                $statusText = 'Angemeldet als <strong>' . $uname . '</strong> · ACP im <strong>Nur-Lesen-Modus</strong> (alle Menüs &amp; AddOns einsehbar, Speichern/Löschen gesperrt).';
                $actions[] = '<a class="mnc-demo-btn is-user" href="../index.php">Zur Demo-Website</a>';
            } else {
                $statusText = 'Angemeldet als <strong>' . $uname . '</strong> (Nur-Lesen-Modus · Änderungen deaktiviert).';
                if ($canAcp) {
                    $actions[] = '<a class="mnc-demo-btn is-admin" href="admin/index.php">ACP öffnen (Nur-Lesen)</a>';
                    if ($hasUser) {
                        $actions[] = '<form method="post" action="index.php?route=demo-login">' . $csrf
                            . '<input type="hidden" name="account" value="user">'
                            . '<button type="submit" class="mnc-demo-btn">Zu Demo-User</button></form>';
                    }
                } elseif ($hasAdmin) {
                    $actions[] = '<form method="post" action="index.php?route=demo-login">' . $csrf
                        . '<input type="hidden" name="account" value="admin">'
                        . '<input type="hidden" name="goto" value="acp">'
                        . '<button type="submit" class="mnc-demo-btn is-admin">Zu Demo-Admin (ACP)</button></form>';
                }
            }
            $actions[] = '<form method="post" action="' . $prefix . 'index.php?route=logout">' . $csrf
                . '<button type="submit" class="mnc-demo-btn">Abmelden</button></form>';
        }

        return $css
            . '<div class="mnc-demo-bar" role="region" aria-label="Live-Demo-Hinweis">'
            . '<div class="mnc-demo-bar-in">'
            . '<div class="mnc-demo-bar-left">'
            . '<span class="mnc-demo-badge">Live-Demo &middot; Nur-Lesen</span>'
            . '<span class="mnc-demo-txt">' . $statusText . '</span>'
            . '</div>'
            . '<div class="mnc-demo-bar-acts">' . implode('', $actions) . '</div>'
            . '</div>'
            . '</div>';
    }

    public static function isIpBanned(string $clientIp, string $banListRaw): bool
    {
        $ip = trim($clientIp);
        if ($ip === '') {
            return false;
        }
        $entries = preg_split('/[\r\n,;]+/', $banListRaw) ?: [];
        foreach ($entries as $entry) {
            $rule = trim($entry);
            if ($rule === '' || str_starts_with($rule, '#')) {
                continue;
            }
            if ($rule === $ip) {
                return true;
            }
            if (str_contains($rule, '*')) {
                $pattern = '/^' . str_replace('\*', '.*', preg_quote($rule, '/')) . '$/i';
                if (preg_match($pattern, $ip) === 1) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Prüft einen Wert (z. B. Referer-URL/Domain) gegen eine zeilen-/kommagetrennte Musterliste (inkl. Wildcard *).
     */
    public static function isPatternMatched(string $value, string $patternListRaw): bool
    {
        $val = strtolower(trim($value));
        if ($val === '') {
            return false;
        }
        $entries = preg_split('/[\r\n,;]+/', $patternListRaw) ?: [];
        foreach ($entries as $entry) {
            $rule = strtolower(trim($entry));
            if ($rule === '' || str_starts_with($rule, '#')) {
                continue;
            }
            if (str_contains($rule, '*')) {
                $regex = '/' . str_replace('\*', '.*', preg_quote($rule, '/')) . '/i';
                if (preg_match($regex, $val) === 1) {
                    return true;
                }
            } elseif (str_contains($val, $rule)) {
                return true;
            }
        }
        return false;
    }

    private function resolveRouteSlug(Request $request): string
    {
        $param = $request->getString('route', '');
        if ($param !== '') {
            return Router::normalizeSlug($param);
        }
        return 'home';
    }

    private function shareCommonViewData(Request $request, string $activeRoute): void
    {
        $this->view->share('app', $this);
        $this->view->share('config', $this->config);
        $this->view->share('auth', $this->auth);
        $this->view->share('currentUser', $this->auth->user());
        $this->view->share('statusColors', $this->statusColors);
        $this->view->share('renderSlot', fn(string $slotKey): string => $this->templateTeaser->renderSlot($slotKey, [
            'site_name' => $this->config->getString('site_name', 'MyNextCMS'),
            'site_slogan' => $this->config->getString('site_slogan', ''),
            'site_url' => $this->baseUrl($request),
        ]));
        $this->view->share('renderHook', fn(string $hookName): string => (string)$this->events->filter(
            'layout.' . $hookName,
            '',
            [
                'route' => $activeRoute,
                'theme' => $this->resolvedTheme,
                'preset' => $this->resolvedPreset(),
                'user' => $this->auth->user(),
                'request' => $request,
                'app' => $this,
            ]
        ));
        $this->view->share('t', fn(string $key, array $params = [], ?string $fallback = null): string => $this->translator->get($key, $params, $fallback));
        $this->view->shareLazy('flashes', static fn(): array => Session::pullFlashes());
        $this->view->share('activeRoute', $activeRoute);
        $this->view->share('request', $request);
        $this->view->shareLazy('roleCssVariables', fn(): string => $this->statusColors->exportCssVariables(), 'layout');
        $this->view->shareLazy('activeStyleCss', fn(): string => $this->activeStyleCss . $this->buildImageResizeCss(), 'layout');
        $this->view->shareLazy('headerBannerHtml', fn(): string => $this->renderHeaderBanner(), 'layout');
        $this->view->shareLazy('unreadPmCount', fn(): int => $this->safeUnreadPmCount());
        $hnav = strtolower(trim($request->getString('hnav')));
        $hideAll = $hnav === 'all';
        $hideTop = $hideAll || in_array($hnav, ['o', 'ou'], true);
        $hideBottom = $hideAll || in_array($hnav, ['u', 'ou'], true);
        $hideLeft = $hideAll || in_array($hnav, ['l', 'lr'], true);
        $hideRight = $hideAll || in_array($hnav, ['r', 'lr'], true);

        $this->view->share('hnavMode', $hnav);
        $this->view->share('hnavHideTop', $hideTop);
        $this->view->share('hnavHideBottom', $hideBottom);
        $this->view->share('hnavHideLeft', $hideLeft);
        $this->view->share('hnavHideRight', $hideRight);
        $this->view->shareLazy('topMenu', fn(): array => $hideTop ? [] : $this->safeLoadMenu('top'), 'layout');
        $this->view->shareLazy('topWidgets', fn(): array => $hideTop ? [] : $this->safeLoadWidgets('top'), 'layout');
        $this->view->shareLazy('leftWidgets', fn(): array => $hideLeft ? [] : $this->safeLoadWidgets('left'), 'layout');
        $this->view->shareLazy('rightWidgets', fn(): array => $hideRight ? [] : $this->safeLoadWidgets('right'), 'layout');
        $this->view->shareLazy('bottomWidgets', fn(): array => $hideBottom ? [] : $this->safeLoadWidgets('bottom'), 'layout');
    }

    /**
     * Erzeugt dynamisches CSS für die im ACP konfigurierbare automatische Bildgrößenanpassung
     * in Benutzereingaben (Beiträge, News, Kommentare, Gästebuch) sowie in Signaturen.
     */
    public function buildImageResizeCss(): string
    {
        $css = '';
        if ($this->config->getBool('text_imgresize', true)) {
            $w = max(100, min(2560, $this->config->getInt('image_resize_width', 800)));
            $h = max(100, min(2560, $this->config->getInt('image_resize_height', 600)));
            $css .= "\n.mnc-bb-img,.mnc-content-body img,.mnc-post-att-img img{max-width:min(100%,{$w}px);max-height:{$h}px;width:auto;height:auto;object-fit:contain;}";
        } else {
            $css .= "\n.mnc-bb-img{max-width:100%;max-height:none;}";
        }

        if ($this->config->getBool('user_imgresize', true)) {
            $sw = max(60, min(1600, $this->config->getInt('sig_image_max_width', 500)));
            $sh = max(40, min(800, $this->config->getInt('sig_image_display_max_height', $this->config->getInt('sig_image_max_height', 250))));
            $css .= "\n.mnc-forum-sig img,.mnc-profile-sig img,.mnc-sig-img{max-width:min(100%,{$sw}px);max-height:{$sh}px;width:auto;height:auto;object-fit:contain;}";
        } else {
            $css .= "\n.mnc-forum-sig img,.mnc-profile-sig img,.mnc-sig-img{max-width:100%;max-height:none;}";
        }

        return $css;
    }

    /**
     * Rendert optional einen aktiven Kopfbereich-Werbebanner (Zone "header"),
     * sofern im ACP unter Stammdaten „Werbebanner anzeigen“ aktiviert wurde.
     */
    private function renderHeaderBanner(): string
    {
        if (!$this->config->getBool('banner_header_enabled', false)) {
            return '';
        }
        try {
            $b = $this->statsAndBanners->pickForZone('header');
        } catch (\Throwable) {
            return '';
        }
        if ($b === null) {
            return '';
        }
        $img = trim((string)($b['image_url'] ?? ''));
        $title = Security::escape((string)($b['title'] ?? 'Banner'));
        $href = trim((string)($b['target_url'] ?? '')) !== ''
            ? 'index.php?route=banner-click&amp;id=' . (int)$b['id']
            : '';
        if ($img !== '') {
            $inner = '<img src="' . Security::escape($img) . '" alt="' . $title . '" style="max-width:100%;max-height:110px;height:auto;border-radius:3px;display:block;margin:0 auto;">';
            $body = $href !== ''
                ? '<a href="' . $href . '" target="_blank" rel="noopener noreferrer sponsored">' . $inner . '</a>'
                : $inner;
        } else {
            $text = Security::escape((string)($b['html_code'] ?? $b['title']));
            $body = $href !== ''
                ? '<a href="' . $href . '" target="_blank" rel="noopener noreferrer sponsored">' . $text . '</a>'
                : $text;
        }
        return '<div class="mnc-header-banner" style="text-align:center;padding:0.45rem 0.65rem;">' . $body . '</div>';
    }

    private function safeUnreadPmCount(): int
    {
        $uid = $this->auth->id();
        if ($uid <= 0) {
            return 0;
        }
        try {
            return $this->pm->countUnread($uid);
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return list<array<string, mixed>> */
    private function safeLoadMenu(string $zone): array
    {
        try {
            return $this->navigation->getMenuTree($zone, $this->permissions, $this->auth->user(), true);
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return list<array{id: int, title: string, key: string, html: string}> */
    private function safeLoadWidgets(string $zone): array
    {
        try {
            return $this->widgetRenderer->renderZone($zone);
        } catch (\Throwable) {
            return [];
        }
    }

    private function bootSmilies(): void
    {
        try {
            $custom = $this->forumExtras->exportForBbcode();
            \MyNextCMS\Services\Bbcode::setCustomSmilies($custom !== [] ? $custom : null);
        } catch (\Throwable) {
            \MyNextCMS\Services\Bbcode::setCustomSmilies(null);
        }
    }

    /**
     * Liefert aktive Datenbank-Smilies als sicheres JSON für den BBCode-Editor (null wenn keine DB-Smilies vorhanden).
     */
    public function editorSmiliesJson(): string
    {
        try {
            $rawPopup = $this->config->get('smilies_popup_ids', []);
            $popupIds = is_array($rawPopup) ? array_values(array_unique(array_map('intval', $rawPopup))) : [];
            $data = $this->forumExtras->exportForEditor($popupIds);
            if ($data === null) {
                return 'null';
            }
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
            return is_string($json) ? $json : 'null';
        } catch (\Throwable) {
            return 'null';
        }
    }

    /**
     * Liefert von aktiven Plugins registrierte Zusatz-BBCode-Buttons als sicheres JSON für editor.js.
     */
    public function editorButtonsJson(): string
    {
        try {
            $buttons = $this->plugins->resolveEditorButtons($this);
            if ($buttons === []) {
                return '[]';
            }
            $json = json_encode($buttons, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
            return is_string($json) ? $json : '[]';
        } catch (\Throwable) {
            return '[]';
        }
    }

    private function bootPlugins(): void
    {
        try {
            $rows = $this->db->fetchAll(
                'SELECT slug FROM ' . $this->db->table('plugins') . ' WHERE is_active = 1'
            );
            $activeSlugs = array_map(static fn(array $r): string => (string)$r['slug'], $rows);
            if ($activeSlugs !== []) {
                $this->plugins->bootActive($activeSlugs);
                $this->permissions->registerExtra($this->plugins->permissions());
            }
        } catch (\Throwable) {
            // Falls Tabelle noch nicht existiert, sauber ignorieren
        }
    }

    private function registerCoreFrontendRoutes(): void
    {
        $authController = new AuthController($this);
        $profileController = new ProfileController($this);
        $contentController = new ContentController($this);
        $portalContentController = new PortalContentController($this);
        $siteController = new SiteController($this);
        $forumController = new ForumController($this);
        $communityController = new CommunityController($this);
        $extraController = new CommunityExtraController($this);

        // Bildergalerie, Eventkalender & Shoutbox (Stufe 2.3)
        $this->frontendRouter->add('gallery', fn(Request $r): Response => $extraController->gallery($r), ['GET']);
        $this->frontendRouter->add('gallery-comment', fn(Request $r): Response => $extraController->galleryComment($r), ['POST']);
        $this->frontendRouter->add('calendar', fn(Request $r): Response => $extraController->calendar($r), ['GET']);
        $this->frontendRouter->add('calendar-rsvp', fn(Request $r): Response => $extraController->calendarRsvp($r), ['POST']);
        $this->frontendRouter->add('shoutbox', fn(Request $r): Response => $extraController->shoutbox($r), ['GET']);
        $this->frontendRouter->add('shoutbox-post', fn(Request $r): Response => $extraController->shoutboxPost($r), ['POST']);
        $this->frontendRouter->add('shoutbox-delete', fn(Request $r): Response => $extraController->shoutboxDelete($r), ['POST']);

        // PN-Center, Gästebuch & Portal-Umfragen (Stufe 2.2)
        $this->frontendRouter->add('pm', fn(Request $r): Response => $communityController->pmList($r), ['GET']);
        $this->frontendRouter->add('pm-view', fn(Request $r): Response => $communityController->pmView($r), ['GET']);
        $this->frontendRouter->add('pm-compose', fn(Request $r): Response => $communityController->pmCompose($r), ['GET', 'POST']);
        $this->frontendRouter->add('pm-delete', fn(Request $r): Response => $communityController->pmDelete($r), ['POST']);
        $this->frontendRouter->add('pm-poll', fn(Request $r): Response => $communityController->pmPollJson($r), ['GET']);
        $this->frontendRouter->add('guestbook', fn(Request $r): Response => $communityController->guestbook($r), ['GET', 'POST']);
        $this->frontendRouter->add('polls', fn(Request $r): Response => $communityController->polls($r), ['GET', 'POST']);
        $this->frontendRouter->add('poll-vote', fn(Request $r): Response => $communityController->pollVote($r), ['POST']);

        // Forum (Stufe 2 + Phase 3 Komplettparität)
        $this->frontendRouter->add('forum', fn(Request $r): Response => $forumController->index($r), ['GET']);
        $this->frontendRouter->add('forum-board', fn(Request $r): Response => $forumController->board($r), ['GET']);
        $this->frontendRouter->add('forum-new-topic', fn(Request $r): Response => $forumController->newTopic($r), ['GET', 'POST']);
        $this->frontendRouter->add('forum-topic', fn(Request $r): Response => $forumController->topic($r), ['GET', 'POST']);
        $this->frontendRouter->add('forum-vote', fn(Request $r): Response => $forumController->vote($r), ['POST']);
        $this->frontendRouter->add('forum-mod', fn(Request $r): Response => $forumController->moderate($r), ['POST']);
        $this->frontendRouter->add('forum-search', fn(Request $r): Response => $forumController->search($r), ['GET']);
        $this->frontendRouter->add('forum-stats', fn(Request $r): Response => $forumController->stats($r), ['GET']);
        $this->frontendRouter->add('forum-favorites', fn(Request $r): Response => $forumController->favorites($r), ['GET', 'POST']);
        $this->frontendRouter->add('forum-mark-read', fn(Request $r): Response => $forumController->markAllRead($r), ['POST']);
        $this->frontendRouter->add('forum-top-users', fn(Request $r): Response => $forumController->topUsers($r), ['GET']);

        // Startseite, Suche, Design-Wechsel, Hilfe, FAQ, Kontakt, Rechtliches, Sitemap & RSS
        $this->frontendRouter->add('home', fn(Request $r): Response => $siteController->home($r), ['GET']);
        $this->frontendRouter->add('search', fn(Request $r): Response => $siteController->search($r), ['GET']);
        $this->frontendRouter->add('switch-theme', fn(Request $r): Response => $siteController->switchTheme($r), ['POST']);
        $this->frontendRouter->add('help', fn(Request $r): Response => $siteController->help($r), ['GET']);
        $this->frontendRouter->add('archive', fn(Request $r): Response => $siteController->archive($r), ['GET']);
        $this->frontendRouter->add('suggest', fn(Request $r): Response => $siteController->suggest($r), ['GET', 'POST']);
        $this->frontendRouter->add('banner-click', fn(Request $r): Response => $siteController->bannerClick($r), ['GET']);
        $this->frontendRouter->add('faq', fn(Request $r): Response => $siteController->faq($r), ['GET']);
        $this->frontendRouter->add('contact', fn(Request $r): Response => $siteController->contact($r), ['GET', 'POST']);
        $this->frontendRouter->add('imprint', fn(Request $r): Response => $siteController->legal($r, 'imprint'), ['GET']);
        $this->frontendRouter->add('privacy', fn(Request $r): Response => $siteController->legal($r, 'privacy'), ['GET']);
        $this->frontendRouter->add('rules', fn(Request $r): Response => $siteController->legal($r, 'rules'), ['GET']);
        $this->frontendRouter->add('sitemap', fn(Request $r): Response => $siteController->sitemapHtml($r), ['GET']);
        $this->frontendRouter->add('sitemap-xml', fn(Request $r): Response => $siteController->sitemapXml($r), ['GET']);
        $this->frontendRouter->add('rss', fn(Request $r): Response => $siteController->rss($r), ['GET']);

        // Inhalte (News, Artikel, Statische Seiten, Downloads, Weblinks, Einreichungen, Bewertungen & Kommentare)
        $this->frontendRouter->add('news', fn(Request $r): Response => $contentController->news($r), ['GET']);
        $this->frontendRouter->add('articles', fn(Request $r): Response => $contentController->articles($r), ['GET']);
        $this->frontendRouter->add('downloads', fn(Request $r): Response => $contentController->downloads($r), ['GET']);
        $this->frontendRouter->add('page', fn(Request $r): Response => $contentController->page($r), ['GET']);
        $this->frontendRouter->add('download-file', fn(Request $r): Response => $contentController->downloadFile($r), ['GET', 'POST']);
        $this->frontendRouter->add('comment-post', fn(Request $r): Response => $contentController->postComment($r), ['POST']);
        $this->frontendRouter->add('comment-delete', fn(Request $r): Response => $contentController->deleteComment($r), ['POST']);
        $this->frontendRouter->add('links', fn(Request $r): Response => $portalContentController->links($r), ['GET']);
        $this->frontendRouter->add('link-go', fn(Request $r): Response => $portalContentController->linkGo($r), ['GET']);
        $this->frontendRouter->add('submit', fn(Request $r): Response => $portalContentController->submit($r), ['GET', 'POST']);
        $this->frontendRouter->add('rate-item', fn(Request $r): Response => $portalContentController->rateItem($r), ['POST']);
        $this->frontendRouter->add('report-broken', fn(Request $r): Response => $portalContentController->reportBroken($r), ['POST']);
        $this->frontendRouter->add('embed', fn(Request $r): Response => $portalContentController->embed($r), ['GET']);

        // Auth-Routen
        $this->frontendRouter->add('login', fn(Request $r): Response => $authController->login($r), ['GET', 'POST']);
        $this->frontendRouter->add('demo-login', fn(Request $r): Response => $authController->demoLogin($r), ['POST']);
        $this->frontendRouter->add('logout', fn(Request $r): Response => $authController->logout($r), ['POST']);
        $this->frontendRouter->add('register', fn(Request $r): Response => $authController->register($r), ['GET', 'POST']);
        $this->frontendRouter->add('captcha-image', fn(Request $r): Response => $authController->captchaImage($r), ['GET']);
        $this->frontendRouter->add('activate', fn(Request $r): Response => $authController->activate($r), ['GET']);
        $this->frontendRouter->add('forgot-password', fn(Request $r): Response => $authController->forgotPassword($r), ['GET', 'POST']);
        $this->frontendRouter->add('reset-password', fn(Request $r): Response => $authController->resetPassword($r), ['GET', 'POST']);

        // Profil, Mitglieder, Team & Persönlicher Bereich
        $this->frontendRouter->add('members', fn(Request $r): Response => $profileController->members($r), ['GET'], 'members.view');
        $this->frontendRouter->add('team', fn(Request $r): Response => $profileController->team($r), ['GET'], 'members.view');
        $this->frontendRouter->add('profile', fn(Request $r): Response => $profileController->show($r), ['GET', 'POST'], 'members.view');
        $this->frontendRouter->add('account', fn(Request $r): Response => $profileController->account($r), ['GET', 'POST']);
        $this->frontendRouter->add('confirm-email', fn(Request $r): Response => $profileController->confirmEmail($r), ['GET']);
    }
}
