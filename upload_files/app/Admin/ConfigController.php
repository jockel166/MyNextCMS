<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\Style;

/**
 * ACP-Konfigurations-Controller (Grundeinstellungen/Meta, E-Mail/SMTP + Testmail,
 * Sicherheit/Captcha/Statusfarben, Wartungs-/Modul-Servicemodus, Rechtliches 2026 & Social Media).
 */
final class ConfigController
{
    /** @var array<string, string> */
    public const array COLOR_PRESETS = Style::PRESETS;

    /** @var array<string, string> */
    public const array SERVICE_MODULES = [
        'register' => 'Neuregistrierung',
        'members' => 'Mitglieder & Profile',
        'news' => 'News & Artikel',
        'downloads' => 'Downloads',
        'links' => 'Weblinks',
        'forum' => 'Forum',
        'guestbook' => 'Gästebuch',
        'polls' => 'Umfragen',
        'faq' => 'FAQ',
        'contact' => 'Kontaktformular',
    ];

    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function general(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        if ($request->isPost()) {
            $siteName = mb_substr($request->postString('site_name', 'MyNextCMS'), 0, 100);
            $siteSlogan = mb_substr($request->postString('site_slogan'), 0, 160);
            $siteUrl = rtrim(Security::sanitizeUrl($request->postString('site_url'), false), '/');
            $siteEmail = strtolower($request->postString('site_email'));
            $theme = in_array($request->postString('site_theme', 'default'), $app->availableThemes(), true)
                ? $request->postString('site_theme', 'default')
                : 'default';
            $preset = Style::normalizePreset($request->postString('site_color_preset', 'petrol'));
            $mngMode = in_array($request->postString('mng_theme_mode', 'dark'), ['dark', 'light'], true)
                ? $request->postString('mng_theme_mode', 'dark')
                : 'dark';

            $cfg->save($db, 'site_name', $siteName !== '' ? $siteName : 'MyNextCMS', 'general');
            $cfg->save($db, 'site_slogan', $siteSlogan, 'general');
            $cfg->save($db, 'site_default_title', mb_substr($request->postString('site_default_title'), 0, 140), 'general');
            $cfg->save($db, 'site_title_prefix', mb_substr($request->postString('site_title_prefix'), 0, 80), 'general');
            $cfg->save($db, 'site_title_suffix', mb_substr($request->postString('site_title_suffix'), 0, 80), 'general');
            $cfg->save($db, 'site_url_alias', mb_substr($request->postString('site_url_alias'), 0, 140), 'general');
            $cfg->save($db, 'site_copyright', mb_substr($request->postString('site_copyright'), 0, 320), 'general');
            $cfg->save($db, 'backup_reminder_days', max(0, min(365, $request->postInt('backup_reminder_days', 14))), 'general');
            $tz = trim($request->postString('site_timezone', 'Europe/Berlin'));
            if (in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                $cfg->save($db, 'site_timezone', $tz, 'general');
            }
            if ($siteUrl !== '') {
                $cfg->save($db, 'site_url', $siteUrl, 'general');
            }
            if (filter_var($siteEmail, FILTER_VALIDATE_EMAIL) !== false) {
                $cfg->save($db, 'site_email', $siteEmail, 'general');
            }

            $cfg->save($db, 'text_wordwrap', max(0, min(500, $request->postInt('text_wordwrap', 60))), 'general');
            $acpAuto = $request->postString('acp_auto_login', '1') === '1';
            $cfg->save($db, 'acp_auto_login', $acpAuto, 'general');
            if (!$acpAuto) {
                Session::set('_mnc_acp_verified_uid', $app->auth()->id());
            }
            $cfg->save($db, 'profile_visit_reload_minutes', max(0, min(1440, $request->postInt('profile_visit_reload_minutes', 60))), 'general');
            $cfg->save($db, 'banner_header_enabled', $request->postString('banner_header_enabled', '0') === '1', 'design');
            $cfg->save($db, 'debug_template_comments', $request->postString('debug_template_comments', '0') === '1', 'general');
            if ($request->post('pretty_urls_enabled') !== null) {
                $cfg->save($db, 'pretty_urls_enabled', $request->postString('pretty_urls_enabled', '0') === '1', 'general');
            }

            // Sicherheitsprüfung / Captcha & Kontakt-Anti-Spam (1:1 in Stammdaten)
            if ($request->post('captcha_enabled') !== null || $request->post('captcha_provider') !== null) {
                $provider = in_array($request->postString('captcha_provider', 'local'), ['local', 'turnstile', 'recaptcha'], true)
                    ? $request->postString('captcha_provider', 'local')
                    : 'local';
                $bypassRole = $request->postString('captcha_bypass_role');
                if ($bypassRole !== '' && !in_array($bypassRole, ['user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                    $bypassRole = '';
                }
                $cfg->save($db, 'captcha_enabled', $request->postString('captcha_enabled', '1') === '1', 'security');
                $cfg->save($db, 'captcha_provider', $provider, 'security');
                $cfg->save($db, 'captcha_bypass_role', $bypassRole, 'security');
                $cfg->save($db, 'contact_rate_limit', max(1, min(50, $request->postInt('contact_rate_limit', 3))), 'security');
                if ($request->post('captcha_sitekey') !== null) {
                    $cfg->save($db, 'captcha_sitekey', $request->postString('captcha_sitekey'), 'security');
                }
                $newSecret = $request->postString('captcha_secretkey');
                if ($newSecret !== '') {
                    $cfg->save($db, 'captcha_secretkey', $newSecret, 'security');
                }
            }

            $cfg->save($db, 'site_theme', $theme, 'design');
            $cfg->save($db, 'site_color_preset', $preset, 'design');
            $cfg->save($db, 'mng_theme_mode', $mngMode, 'design');
            $cfg->save($db, 'site_ticker_text', mb_substr($request->postString('site_ticker_text'), 0, 500), 'design');

            // Optionales Header-Banner, Logo & Hintergrundbild (Upload oder Entfernen)
            if ($request->postBool('remove_site_bg')) {
                $cfg->save($db, 'site_bg_path', '', 'design');
            } else {
                $bgFile = $request->file('site_bg_file');
                if ($bgFile !== null && (int)($bgFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $up = $app->uploader()->uploadImage($bgFile, 'media', 5 * 1024 * 1024, 2560, 1440, 'portalbg');
                    if (!empty($up['ok']) && !empty($up['relative_path'])) {
                        $cfg->save($db, 'site_bg_path', (string)$up['relative_path'], 'design');
                    } else {
                        Session::flash('danger', 'Hintergrundbild-Upload: ' . (string)($up['error'] ?? 'Fehler'));
                    }
                }
            }
            if ($request->postBool('remove_site_banner')) {
                $cfg->save($db, 'site_banner_path', '', 'design');
            } else {
                $bannerFile = $request->file('site_banner_file');
                if ($bannerFile !== null && (int)($bannerFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $up = $app->uploader()->uploadImage($bannerFile, 'media', 4 * 1024 * 1024, 1920, 480, 'banner');
                    if (!empty($up['ok']) && !empty($up['relative_path'])) {
                        $cfg->save($db, 'site_banner_path', (string)$up['relative_path'], 'design');
                    } else {
                        Session::flash('danger', 'Banner-Upload: ' . (string)($up['error'] ?? 'Fehler'));
                    }
                }
            }

            if ($request->postBool('remove_site_logo')) {
                $cfg->save($db, 'site_logo_path', '', 'design');
            } else {
                $logoFile = $request->file('site_logo_file');
                if ($logoFile !== null && (int)($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $up = $app->uploader()->uploadImage($logoFile, 'media', 2 * 1024 * 1024, 400, 400, 'logo');
                    if (!empty($up['ok']) && !empty($up['relative_path'])) {
                        $cfg->save($db, 'site_logo_path', (string)$up['relative_path'], 'design');
                    } else {
                        Session::flash('danger', 'Logo-Upload: ' . (string)($up['error'] ?? 'Fehler'));
                    }
                }
            }

            if ($request->postBool('remove_favicon')) {
                $cfg->save($db, 'meta_favicon', '', 'meta');
            } else {
                $favFile = $request->file('favicon_file');
                if ($favFile !== null && (int)($favFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $upFav = \MyNextCMS\Services\Favicon::handleUpload($favFile, $app);
                    if (!empty($upFav['ok']) && !empty($upFav['relative_path'])) {
                        $cfg->save($db, 'meta_favicon', (string)$upFav['relative_path'], 'meta');
                    } else {
                        Session::flash('danger', 'Favicon-Upload: ' . (string)($upFav['error'] ?? 'Fehler'));
                    }
                }
            }

            $cfg->save($db, 'meta_description', mb_substr($request->postString('meta_description'), 0, 320), 'meta');
            $cfg->save($db, 'meta_keywords', mb_substr($request->postString('meta_keywords'), 0, 1000), 'meta');
            $cfg->save($db, 'meta_og_image', Security::sanitizeUrl($request->postString('meta_og_image'), true), 'meta');

            $cfg->save($db, 'text_imgresize', $request->postBool('text_imgresize'), 'design');
            $cfg->save($db, 'image_resize_width', max(100, min(2560, $request->postInt('image_resize_width', 800))), 'design');
            $cfg->save($db, 'image_resize_height', max(100, min(2560, $request->postInt('image_resize_height', 600))), 'design');
            $cfg->save($db, 'user_imgresize', $request->postBool('user_imgresize'), 'avatar');
            $cfg->save($db, 'sig_image_max_width', max(60, min(1600, $request->postInt('sig_image_max_width', 500))), 'avatar');
            $cfg->save($db, 'sig_image_max_height', max(40, min(600, $request->postInt('sig_image_max_height', 150))), 'avatar');

            $app->auth()->audit($app->auth()->id(), 'acp.config_general_saved', [], $request->clientIp());
            Session::flash('success', $app->translator()->get('acp.saved'));
            return $this->redirectAfterSave($request, 'index.php?route=config');
        }

        return $this->admin->render('config/general', [
            'pageTitle' => $app->translator()->get('acp.config_general_title'),
            'presets' => self::COLOR_PRESETS,
            'hasCaptchaSecret' => $cfg->getString('captcha_secretkey', '') !== '',
        ]);
    }

    /**
     * 1:1 Komplettseite „Alle Einstellungen“: oben 5-Spalten-Sprungmenü, darunter alle 22 Konfigurationsbereiche direkt bearbeitbar.
     */
    public function allOverview(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();

        $activeRoutes = $cfg->get('service_mode_routes', []);
        if (!is_array($activeRoutes)) {
            $activeRoutes = [];
        }
        $social = $cfg->get('social_links', []);
        if (!is_array($social)) {
            $social = [];
        }
        $socialLabels = $cfg->get('social_labels', []);
        if (!is_array($socialLabels)) {
            $socialLabels = [];
        }
        $pages = $app->contents()->listByType('page', 'published', 0, '', 1, 100)['items'];

        $sections = [
            ['id' => 'sec-general', 'icon' => 'settings', 'title' => 'Stammdaten', 'view' => 'general', 'sec' => null],
            ['id' => 'sec-meta', 'icon' => 'globe', 'title' => 'Meta-Angaben', 'view' => 'section', 'sec' => 'meta'],
            ['id' => 'sec-mailer', 'icon' => 'mail', 'title' => 'E-Mail-Versand', 'view' => 'mailer', 'sec' => null],
            ['id' => 'sec-frontpage', 'icon' => 'home', 'title' => 'Startseite', 'view' => 'frontpage', 'sec' => null],
            ['id' => 'sec-security', 'icon' => 'lock', 'title' => 'Zensur- & Bannfunktionen', 'view' => 'security', 'sec' => null],
            ['id' => 'sec-modules', 'icon' => 'bell', 'title' => 'Benachrichtigungen', 'view' => 'modules', 'sec' => null],
            ['id' => 'sec-register', 'icon' => 'plus', 'title' => 'Registrierung', 'view' => 'section', 'sec' => 'register'],
            ['id' => 'sec-member', 'icon' => 'users', 'title' => 'Benutzer Einstellungen', 'view' => 'section', 'sec' => 'member'],
            ['id' => 'sec-avatars', 'icon' => 'image', 'title' => 'Foto- & Avatareinstellungen', 'view' => 'section', 'sec' => 'avatars'],
            ['id' => 'sec-stats', 'icon' => 'bar-chart', 'title' => 'Referrer-Einstellungen', 'view' => 'section', 'sec' => 'stats'],
            ['id' => 'sec-maintenance', 'icon' => 'alert-triangle', 'title' => 'Wartungs- & Servicemodus', 'view' => 'maintenance', 'sec' => null],
            ['id' => 'sec-comments', 'icon' => 'message-square', 'title' => 'Kommentareinstellungen', 'view' => 'section', 'sec' => 'comments'],
            ['id' => 'sec-guestbook', 'icon' => 'book', 'title' => 'Gästebuch Einstellung', 'view' => 'section', 'sec' => 'guestbook'],
            ['id' => 'sec-content', 'icon' => 'file-text', 'title' => 'Inhalt Einstellung', 'view' => 'section', 'sec' => 'content'],
            ['id' => 'sec-links', 'icon' => 'alert-triangle', 'title' => 'Defekte Inhalte', 'view' => 'section', 'sec' => 'links'],
            ['id' => 'sec-forum', 'icon' => 'message-square', 'title' => 'Forum Einstellung', 'view' => 'section', 'sec' => 'forum'],
            ['id' => 'sec-rss', 'icon' => 'rss', 'title' => 'RSS Feed Einstellung', 'view' => 'section', 'sec' => 'rss'],
            ['id' => 'sec-social', 'icon' => 'globe', 'title' => 'Soziale Netzwerke', 'view' => 'section', 'sec' => 'social'],
            ['id' => 'sec-design', 'icon' => 'palette', 'title' => 'Design, Theme & Ticker', 'view' => 'section', 'sec' => 'design'],
            ['id' => 'sec-legal', 'icon' => 'book', 'title' => 'Rechtliches (DDG / DSGVO)', 'view' => 'legal', 'sec' => null],
        ];

        return $this->admin->render('config/all', [
            'pageTitle' => 'Konfiguration: Alle Einstellungen',
            'sections' => $sections,
            'presets' => self::COLOR_PRESETS,
            'roles' => $app->roles()->all(),
            'hasSmtpPass' => $cfg->getString('smtp_pass', '') !== '',
            'helpdeskCandidates' => $this->loadHelpdeskCandidates(),
            'hasCaptchaSecret' => $cfg->getString('captcha_secretkey', '') !== '',
            'pages' => $pages,
            'forumBoards' => array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category']))),
            'serviceModules' => self::SERVICE_MODULES,
            'activeAddonModules' => $app->plugins()->activeFrontendModules(),
            'activeServiceRoutes' => $activeRoutes,
            'socialLinks' => $social,
            'socialLabels' => $socialLabels,
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function loadHelpdeskCandidates(): array
    {
        try {
            $u = $this->admin->app()->db()->table('users');
            return $this->admin->app()->db()->fetchAll(
                "SELECT id, username, role_slug FROM {$u} WHERE status = 1 ORDER BY is_main_admin DESC, id ASC LIMIT 100"
            );
        } catch (\Throwable) {
            return [];
        }
    }

    private function redirectAfterSave(Request $request, string $fallbackUrl): Response
    {
        $ret = trim($request->postString('return_to'));
        if ($ret !== '' && preg_match('/^config-all(#sec-[a-z0-9\-]+)?$/', $ret) === 1) {
            return Response::redirect('index.php?route=' . $ret);
        }
        return Response::redirect($fallbackUrl);
    }

    public function mailer(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        if ($request->isPost()) {
            $action = $request->postString('mail_action', 'save');

            if ($action === 'test_mail') {
                $recipient = strtolower($request->postString('test_recipient'));
                $siteName = $cfg->getString('site_name', 'MyNextCMS');
                $body = "Dies ist eine automatische Testmail von {$siteName} (MyNextCMS 1.0).\n"
                    . 'Versandweg: ' . strtoupper($cfg->getString('mail_transport', 'php')) . "\n"
                    . 'Zeitstempel: ' . date('d.m.Y H:i:s') . "\n";

                $ok = $app->mailer()->send($recipient, "Testmail – {$siteName}", $body, false);
                if ($ok) {
                    $app->auth()->audit($app->auth()->id(), 'acp.mailer_test_ok', ['to' => $recipient], $request->clientIp());
                    Session::flash('success', 'Testmail wurde erfolgreich an "' . $recipient . '" übermittelt.');
                } else {
                    Session::flash('danger', 'Testmail fehlgeschlagen: ' . $app->mailer()->lastError());
                }
                return Response::redirect('index.php?route=config-mailer');
            }

            $transport = in_array($request->postString('mail_transport', 'php'), ['php', 'smtp'], true)
                ? $request->postString('mail_transport', 'php')
                : 'php';
            $enc = in_array($request->postString('smtp_encryption', 'tls'), ['tls', 'ssl', 'none'], true)
                ? $request->postString('smtp_encryption', 'tls')
                : 'tls';

            $cfg->save($db, 'mail_transport', $transport, 'mailer');
            $cfg->save($db, 'smtp_host', $request->postString('smtp_host'), 'mailer');
            $cfg->save($db, 'smtp_port', max(1, min(65535, $request->postInt('smtp_port', 587))), 'mailer');
            $cfg->save($db, 'smtp_encryption', $enc, 'mailer');
            $cfg->save($db, 'smtp_user', $request->postString('smtp_user'), 'mailer');
            $cfg->save($db, 'contact_page_title', mb_substr($request->postString('contact_page_title', 'Kontakt'), 0, 120), 'mailer');
            $cfg->save($db, 'contact_page_text', mb_substr((string)$request->post('contact_page_text', ''), 0, 4000), 'mailer');
            $cfg->save($db, 'contact_helpdesk_users', mb_substr(trim((string)$request->post('contact_helpdesk_users', '')), 0, 4000), 'mailer');
            $cfg->save($db, 'mail_footer_text', mb_substr((string)$request->post('mail_footer_text', ''), 0, 2000), 'mailer');
            $cfg->save($db, 'mail_footer_html', mb_substr((string)$request->post('mail_footer_html', ''), 0, 4000), 'mailer');

            $newPass = (string)$request->post('smtp_pass', '');
            if ($newPass !== '') {
                $cfg->save($db, 'smtp_pass', $newPass, 'mailer');
            } elseif ($request->postBool('clear_smtp_pass')) {
                $cfg->save($db, 'smtp_pass', '', 'mailer');
            }

            $app->auth()->audit($app->auth()->id(), 'acp.config_mailer_saved', ['transport' => $transport], $request->clientIp());
            Session::flash('success', 'E-Mail- & SMTP-Konfiguration wurde gespeichert.');
            return $this->redirectAfterSave($request, 'index.php?route=config-mailer');
        }

        return $this->admin->render('config/mailer', [
            'pageTitle' => $app->translator()->get('acp.config_mailer_title'),
            'hasSmtpPass' => $cfg->getString('smtp_pass', '') !== '',
            'helpdeskCandidates' => $this->loadHelpdeskCandidates(),
        ]);
    }

    public function security(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        if ($request->isPost()) {
            $cfg->save($db, 'word_filter', mb_substr($request->postString('word_filter'), 0, 5000), 'security');
            $cfg->save($db, 'banned_ips', mb_substr($request->postString('banned_ips'), 0, 10000), 'security');
            $cfg->save($db, 'banned_referrers', mb_substr($request->postString('banned_referrers'), 0, 10000), 'security');
            $cfg->save($db, 'censor_usernames', mb_substr($request->postString('censor_usernames'), 0, 5000), 'security');
            $cfg->save($db, 'censor_emails', mb_substr($request->postString('censor_emails'), 0, 5000), 'security');

            // Abwärtskompatibel: Captcha/Registrierung/Statusfarben nur aktualisieren, wenn sie explizit mitgesendet wurden
            if ($request->post('captcha_provider') !== null || $request->post('captcha_enabled') !== null) {
                $provider = in_array($request->postString('captcha_provider', 'local'), ['local', 'turnstile', 'recaptcha'], true)
                    ? $request->postString('captcha_provider', 'local')
                    : 'local';
                $bypassRole = $request->postString('captcha_bypass_role');
                if ($bypassRole !== '' && !in_array($bypassRole, ['user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                    $bypassRole = '';
                }
                $cfg->save($db, 'captcha_enabled', $request->postBool('captcha_enabled'), 'security');
                $cfg->save($db, 'captcha_provider', $provider, 'security');
                $cfg->save($db, 'captcha_bypass_role', $bypassRole, 'security');
                if ($request->post('captcha_sitekey') !== null) {
                    $cfg->save($db, 'captcha_sitekey', $request->postString('captcha_sitekey'), 'security');
                }
                $newSecret = $request->postString('captcha_secretkey');
                if ($newSecret !== '') {
                    $cfg->save($db, 'captcha_secretkey', $newSecret, 'security');
                }
                if ($request->post('contact_rate_limit') !== null) {
                    $cfg->save($db, 'contact_rate_limit', max(1, min(50, $request->postInt('contact_rate_limit', 3))), 'security');
                }
            }
            if ($request->post('registration_enabled') !== null || $request->post('status_colors_body') !== null) {
                $cfg->save($db, 'registration_enabled', $request->postBool('registration_enabled'), 'users');
                $cfg->save($db, 'registration_require_activation', $request->postBool('registration_require_activation'), 'users');
                $cfg->save($db, 'status_colors_body', $request->postBool('status_colors_body'), 'users');
                $cfg->save($db, 'status_colors_left', $request->postBool('status_colors_left'), 'users');
                $cfg->save($db, 'status_colors_right', $request->postBool('status_colors_right'), 'users');
            }

            $app->auth()->audit($app->auth()->id(), 'acp.config_security_saved', [], $request->clientIp());
            Session::flash('success', 'Zensur- & Bannfunktionen wurden gespeichert.');
            return $this->redirectAfterSave($request, 'index.php?route=config-security');
        }

        return $this->admin->render('config/security', [
            'pageTitle' => $app->translator()->get('acp.config_security_title'),
            'hasCaptchaSecret' => $cfg->getString('captcha_secretkey', '') !== '',
        ]);
    }

    public function maintenance(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        if ($request->isPost()) {
            $isMaint = $request->post('site_maintenance') !== null
                ? ($request->postString('site_maintenance') === '1')
                : false;
            $msg = mb_substr((string)$request->post('site_maintenance_msg', ''), 0, 4000);
            $svcEnabled = $request->post('service_mode_enabled') !== null
                ? ($request->postString('service_mode_enabled') === '1')
                : true;
            $svcMsg = mb_substr((string)$request->post('service_mode_msg', ''), 0, 4000);

            $rawRoutes = $request->post('service_mode_routes', []);
            $allowedCore = array_merge(array_keys(self::SERVICE_MODULES), ['gallery', 'calendar', 'shoutbox']);
            $activeAddons = $app->plugins()->activeFrontendModules();
            $allowedAddons = array_map(static fn(string $s): string => 'plugin:' . $s, array_keys($activeAddons));
            $allowed = array_merge($allowedCore, $allowedAddons);
            $selectedRoutes = [];
            if (is_array($rawRoutes)) {
                foreach ($rawRoutes as $r) {
                    $clean = trim((string)$r);
                    if (in_array($clean, $allowed, true)) {
                        $selectedRoutes[] = $clean;
                    }
                }
            }

            $cfg->save($db, 'site_maintenance', $isMaint, 'maintenance');
            $cfg->save($db, 'site_maintenance_msg', $msg, 'maintenance');
            $cfg->save($db, 'service_mode_enabled', $svcEnabled, 'maintenance');
            $cfg->save($db, 'service_mode_msg', $svcMsg, 'maintenance');
            $cfg->save($db, 'service_mode_routes', array_values(array_unique($selectedRoutes)), 'maintenance');

            $app->auth()->audit($app->auth()->id(), 'acp.config_maintenance_saved', [
                'maintenance' => $isMaint,
                'service_enabled' => $svcEnabled,
                'service_routes' => $selectedRoutes,
            ], $request->clientIp());

            Session::flash('success', 'Wartungs- & Servicemodus wurde aktualisiert.');
            return $this->redirectAfterSave($request, 'index.php?route=config-maintenance');
        }

        $activeRoutes = $cfg->get('service_mode_routes', []);
        if (!is_array($activeRoutes)) {
            $activeRoutes = [];
        }

        return $this->admin->render('config/maintenance', [
            'pageTitle' => $app->translator()->get('acp.config_maintenance_title'),
            'serviceModules' => self::SERVICE_MODULES,
            'activeAddonModules' => $app->plugins()->activeFrontendModules(),
            'activeServiceRoutes' => $activeRoutes,
        ]);
    }

    public function legal(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        if ($request->isPost()) {
            $cfg->save($db, 'legal_imprint', (string)$request->post('legal_imprint', ''), 'legal');
            $cfg->save($db, 'legal_privacy', (string)$request->post('legal_privacy', ''), 'legal');
            $cfg->save($db, 'legal_rules', (string)$request->post('legal_rules', ''), 'legal');
            $cfg->save($db, 'legal_liability', (string)$request->post('legal_liability', ''), 'legal');

            $socialKeys = ['discord', 'youtube', 'instagram', 'x', 'facebook', 'tiktok', 'twitch', 'github', 'steam'];
            $hasSocialPost = false;
            foreach ($socialKeys as $sk) {
                if ($request->post('social_' . $sk) !== null) {
                    $hasSocialPost = true;
                    break;
                }
            }
            if ($hasSocialPost) {
                $social = [];
                foreach ($socialKeys as $sk) {
                    $val = self::normalizeSocialUrl($sk, $request->postString('social_' . $sk));
                    if ($val !== '') {
                        $social[$sk] = $val;
                    }
                }
                $cfg->save($db, 'social_links', $social, 'social');
            }

            $app->auth()->audit($app->auth()->id(), 'acp.config_legal_saved', [], $request->clientIp());
            Session::flash('success', 'Impressum, Datenschutzerklärung & Nutzungsregeln wurden gespeichert.');
            return $this->redirectAfterSave($request, 'index.php?route=config-legal');
        }

        $social = $cfg->get('social_links', []);
        if (!is_array($social)) {
            $social = [];
        }

        return $this->admin->render('config/legal', [
            'pageTitle' => $app->translator()->get('acp.config_legal_title'),
            'socialLinks' => $social,
        ]);
    }

    public function frontpage(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        if ($request->isPost()) {
            $mode = $request->postString('frontpage_mode', 'classic_grid');
            if (!in_array($mode, ['classic_grid', 'news_only', 'static_page'], true)) {
                $mode = 'classic_grid';
            }
            $cfg->save($db, 'frontpage_mode', $mode, 'frontpage');
            $cfg->save($db, 'frontpage_title', mb_substr($request->postString('frontpage_title'), 0, 140), 'frontpage');
            $cfg->save($db, 'frontpage_elements', mb_substr(trim((string)$request->post('frontpage_elements', '')), 0, 1000), 'frontpage');
            $cfg->save($db, 'frontpage_link_url', mb_substr(Security::sanitizeUrl($request->postString('frontpage_link_url'), true), 0, 255), 'frontpage');
            $cfg->save($db, 'frontpage_page_id', max(0, $request->postInt('frontpage_page_id', 0)), 'frontpage');
            $cfg->save($db, 'frontpage_news_limit', max(0, min(20, $request->postInt('frontpage_news_limit', 6))), 'frontpage');
            $cfg->save($db, 'frontpage_articles_limit', max(0, min(20, $request->postInt('frontpage_articles_limit', 5))), 'frontpage');
            $cfg->save($db, 'frontpage_forum_limit', max(0, min(20, $request->postInt('frontpage_forum_limit', 5))), 'frontpage');
            $cfg->save($db, 'frontpage_downloads_limit', max(0, min(20, $request->postInt('frontpage_downloads_limit', 5))), 'frontpage');
            $cfg->save($db, 'frontpage_welcome_enabled', $request->postString('frontpage_welcome_enabled', '0') === '1', 'frontpage');
            $cfg->save($db, 'frontpage_welcome_title', mb_substr($request->postString('frontpage_welcome_title'), 0, 160), 'frontpage');
            $cfg->save($db, 'frontpage_welcome_text', mb_substr((string)$request->post('frontpage_welcome_text', ''), 0, 5000), 'frontpage');

            $app->auth()->audit($app->auth()->id(), 'acp.config_frontpage_saved', ['mode' => $mode], $request->clientIp());
            Session::flash('success', 'Startseiten-Einstellungen wurden gespeichert.');
            return $this->redirectAfterSave($request, 'index.php?route=config-frontpage');
        }

        $pages = $app->contents()->listByType('page', 'published', 0, '', 1, 100)['items'];
        return $this->admin->render('config/frontpage', [
            'pageTitle' => 'Konfiguration: Startseite & Limits',
            'pages' => $pages,
        ]);
    }

    public function modules(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        if ($request->isPost()) {
            foreach (['reg', 'comment', 'guestbook', 'forum', 'submit'] as $ev) {
                $cfg->save($db, 'notify_' . $ev . '_emails', mb_substr(trim((string)$request->post('notify_' . $ev . '_emails', '')), 0, 4000), 'notify');
                $cfg->save($db, 'notify_' . $ev . '_pms', mb_substr(trim((string)$request->post('notify_' . $ev . '_pms', '')), 0, 2000), 'notify');
            }
            $cfg->save($db, 'notify_new_submission', $request->postBool('notify_new_submission'), 'notify');
            $cfg->save($db, 'notify_broken_report', $request->postBool('notify_broken_report'), 'notify');
            $cfg->save($db, 'notify_profile_gb_pm', $request->postBool('notify_profile_gb_pm'), 'notify');
            $cfg->save($db, 'notify_friend_pm', $request->postBool('notify_friend_pm'), 'notify');
            $cfg->save($db, 'notify_forum_reply_pm', $request->postBool('notify_forum_reply_pm'), 'notify');

            if ($request->post('avatar_max_kb') !== null) {
                $cfg->save($db, 'avatar_max_kb', max(64, min(4096, $request->postInt('avatar_max_kb', 512))), 'avatar');
                $cfg->save($db, 'avatar_max_px', max(64, min(1024, $request->postInt('avatar_max_px', 256))), 'avatar');
                $cfg->save($db, 'photo_max_kb', max(128, min(8192, $request->postInt('photo_max_kb', 2048))), 'avatar');
                $cfg->save($db, 'photo_max_px', max(200, min(2400, $request->postInt('photo_max_px', 1200))), 'avatar');
            }
            if ($request->post('rss_limit') !== null) {
                $cfg->save($db, 'rss_enabled', $request->postBool('rss_enabled'), 'rss');
                $cfg->save($db, 'rss_limit', max(5, min(50, $request->postInt('rss_limit', 20))), 'rss');
            }
            if ($request->post('forum_topics_per_page') !== null) {
                $cfg->save($db, 'forum_topics_per_page', max(5, min(100, $request->postInt('forum_topics_per_page', 20))), 'forum');
                $cfg->save($db, 'forum_posts_per_page', max(5, min(100, $request->postInt('forum_posts_per_page', 15))), 'forum');
                $cfg->save($db, 'guestbook_per_page', max(5, min(100, $request->postInt('guestbook_per_page', 15))), 'guestbook');
            }

            $app->auth()->audit($app->auth()->id(), 'acp.config_modules_saved', [], $request->clientIp());
            Session::flash('success', 'Benachrichtigungen wurden gespeichert.');
            return $this->redirectAfterSave($request, 'index.php?route=config-modules');
        }

        return $this->admin->render('config/modules', [
            'pageTitle' => 'Konfiguration: Benachrichtigungen',
            'helpdeskCandidates' => $this->loadHelpdeskCandidates(),
        ]);
    }

    /**
     * Modulweise Detail-Konfiguration: unterstützt alle 14 dedizierten Einzel-Sektionen
     * (meta, design, news, downloads, links, fileservice, comments, guestbook, forum, register, member, avatars, stats, rss)
     * sowie abwärtskompatibel die Sammel-Sektionen (content, community, users).
     */
    public function section(Request $request): Response
    {
        $app = $this->admin->app();
        $cfg = $app->config();
        $db = $app->db();

        $allowedSections = [
            'meta', 'design', 'news', 'downloads', 'links', 'fileservice',
            'comments', 'guestbook', 'forum', 'register', 'member', 'avatars',
            'stats', 'rss', 'social',
            // Abwärtskompatibilität für bisherige Sammel-Sektionen
            'content', 'community', 'users',
        ];
        $sec = $request->getString('s', 'news');
        if (!in_array($sec, $allowedSections, true)) {
            $sec = 'news';
        }

        if ($request->isPost()) {
            $postSec = $request->postString('sec', $sec);
            if (!in_array($postSec, $allowedSections, true)) {
                $postSec = 'news';
            }

            if ($postSec === 'meta') {
                $cfg->save($db, 'meta_author', mb_substr($request->postString('meta_author'), 0, 120), 'meta');
                $cfg->save($db, 'meta_author_email', mb_substr($request->postString('meta_author_email'), 0, 160), 'meta');
                $cfg->save($db, 'meta_publisher', mb_substr($request->postString('meta_publisher'), 0, 120), 'meta');
                $cfg->save($db, 'meta_copyright', mb_substr($request->postString('meta_copyright'), 0, 160), 'meta');
                $cfg->save($db, 'meta_description', mb_substr($request->postString('meta_description'), 0, 320), 'meta');
                $cfg->save($db, 'meta_keywords', mb_substr($request->postString('meta_keywords'), 0, 1000), 'meta');
                if ($request->postBool('remove_favicon')) {
                    $cfg->save($db, 'meta_favicon', '', 'meta');
                } else {
                    $favFile = $request->file('favicon_file');
                    if ($favFile !== null && (int)($favFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $upFav = \MyNextCMS\Services\Favicon::handleUpload($favFile, $app);
                        if (!empty($upFav['ok']) && !empty($upFav['relative_path'])) {
                            $cfg->save($db, 'meta_favicon', (string)$upFav['relative_path'], 'meta');
                        } else {
                            Session::flash('danger', 'Favicon-Upload: ' . (string)($upFav['error'] ?? 'Fehler'));
                        }
                    } else {
                        $cfg->save($db, 'meta_favicon', Security::sanitizeUrl($request->postString('meta_favicon'), true), 'meta');
                    }
                }
                $cfg->save($db, 'meta_og_image', Security::sanitizeUrl($request->postString('meta_og_image'), true), 'meta');
                $cfg->save($db, 'meta_robots', mb_substr($request->postString('meta_robots', 'index,follow'), 0, 80), 'meta');
                $cfg->save($db, 'meta_robots_revisit', mb_substr($request->postString('meta_robots_revisit'), 0, 40), 'meta');
                $rawHead = trim((string)$request->post('meta_custom_head', ''));
                $cleanHead = (string)preg_replace('/<\?|\?>|<\/head>|<\/?body\b[^>]*>/i', '', $rawHead);
                $cfg->save($db, 'meta_custom_head', mb_substr($cleanHead, 0, 8000), 'meta');
                $bodyCls = trim((string)preg_replace('/[^a-zA-Z0-9_\- ]/', '', $request->postString('site_bodyclass')));
                $cfg->save($db, 'site_bodyclass', mb_substr($bodyCls, 0, 120), 'meta');
            } elseif ($postSec === 'design') {
                $theme = in_array($request->postString('site_theme', 'default'), $app->availableThemes(), true)
                    ? $request->postString('site_theme', 'default') : 'default';
                $preset = Style::normalizePreset($request->postString('site_color_preset', 'petrol'));
                $mngMode = in_array($request->postString('mng_theme_mode', 'light'), ['dark', 'light'], true)
                    ? $request->postString('mng_theme_mode', 'light') : 'light';
                $cfg->save($db, 'site_theme', $theme, 'design');
                $cfg->save($db, 'site_color_preset', $preset, 'design');
                $cfg->save($db, 'mng_theme_mode', $mngMode, 'design');
                $cfg->save($db, 'site_ticker_text', mb_substr($request->postString('site_ticker_text'), 0, 500), 'design');
            } elseif ($postSec === 'news') {
                $cfg->save($db, 'content_news_per_page', max(3, min(100, $request->postInt('content_news_per_page', 10))), 'content');
                $cfg->save($db, 'content_articles_per_page', max(3, min(100, $request->postInt('content_articles_per_page', 12))), 'content');
                $cfg->save($db, 'content_teaser_len', max(60, min(1000, $request->postInt('content_teaser_len', 240))), 'content');
                $cfg->save($db, 'content_ratings_enabled', $request->postBool('content_ratings_enabled'), 'content');
                $cfg->save($db, 'content_print_enabled', $request->postBool('content_print_enabled'), 'content');
                $cfg->save($db, 'content_submissions_enabled', $request->postBool('content_submissions_enabled'), 'content');
            } elseif ($postSec === 'downloads') {
                $dlRole = $request->postString('download_min_role', 'guest');
                if (!in_array($dlRole, ['guest', 'user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                    $dlRole = 'guest';
                }
                $cfg->save($db, 'content_downloads_per_page', max(3, min(100, $request->postInt('content_downloads_per_page', 15))), 'content');
                $cfg->save($db, 'download_min_role', $dlRole, 'brokenlink');
                $cfg->save($db, 'download_require_terms', $request->postBool('download_require_terms'), 'brokenlink');
                $cfg->save($db, 'download_terms_text', mb_substr((string)$request->post('download_terms_text', ''), 0, 3000), 'brokenlink');
                $cfg->save($db, 'brokenlink_guests_allowed', $request->postBool('brokenlink_guests_allowed'), 'brokenlink');
            } elseif ($postSec === 'links') {
                if ($request->post('brokenlink_min_role') !== null) {
                    $blRole = $request->postString('brokenlink_min_role', 'guest');
                    if (!in_array($blRole, ['none', 'guest', 'user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                        $blRole = 'guest';
                    }
                    $cfg->save($db, 'brokenlink_min_role', $blRole, 'brokenlink');
                    $cfg->save($db, 'brokenlink_guests_allowed', $blRole === 'guest', 'brokenlink');
                } elseif ($request->post('brokenlink_guests_allowed') !== null) {
                    $guestsOk = $request->postBool('brokenlink_guests_allowed');
                    $cfg->save($db, 'brokenlink_guests_allowed', $guestsOk, 'brokenlink');
                    $cfg->save($db, 'brokenlink_min_role', $guestsOk ? 'guest' : 'user', 'brokenlink');
                }
                if ($request->post('brokenlink_captcha_mode') !== null) {
                    $blCap = $request->postString('brokenlink_captcha_mode', 'none');
                    if (!in_array($blCap, ['none', 'standard', 'word'], true)) {
                        $blCap = 'none';
                    }
                    $cfg->save($db, 'brokenlink_captcha_mode', $blCap, 'brokenlink');
                }
                if ($request->post('brokenlink_word_captcha') !== null) {
                    $cfg->save($db, 'brokenlink_word_captcha', mb_substr(trim($request->postString('brokenlink_word_captcha')), 0, 80), 'brokenlink');
                }
                if ($request->post('brokenlink_notify_users') !== null || $request->post('brokenlink_min_role') !== null) {
                    $rawNotify = $request->post('brokenlink_notify_users', []);
                    $cleanIds = [];
                    if (is_array($rawNotify)) {
                        foreach ($rawNotify as $uidVal) {
                            $uidInt = (int)$uidVal;
                            if ($uidInt === 0) {
                                $cleanIds = [];
                                break;
                            }
                            if ($uidInt > 0) {
                                $cleanIds[] = $uidInt;
                            }
                        }
                    }
                    $cfg->save($db, 'brokenlink_notify_users', array_values(array_unique($cleanIds)), 'brokenlink');
                }
                if ($request->post('content_links_per_page') !== null) {
                    $cfg->save($db, 'content_links_per_page', max(1, min(100, $request->postInt('content_links_per_page', 12))), 'content');
                }
                if ($request->post('content_submissions_enabled') !== null) {
                    $cfg->save($db, 'content_submissions_enabled', $request->postBool('content_submissions_enabled'), 'content');
                }
            } elseif ($postSec === 'fileservice') {
                $cfg->save($db, 'fileservice_max_mb', max(1, min(128, $request->postInt('fileservice_max_mb', 10))), 'fileservice');
                $extClean = strtolower((string)preg_replace('/[^a-z0-9,]/i', '', $request->postString('fileservice_allowed_ext', 'zip,pdf,png,jpg,jpeg,webp,txt')));
                $cfg->save($db, 'fileservice_allowed_ext', $extClean !== '' ? $extClean : 'zip,pdf,png,jpg,webp', 'fileservice');
            } elseif ($postSec === 'comments') {
                $cOrder = $request->postString('comment_order', 'desc') === 'asc' ? 'asc' : 'desc';
                $cfg->save($db, 'comment_order', $cOrder, 'comment');
                if ($request->post('comment_allow_bbcode') !== null) {
                    $cfg->save($db, 'comment_allow_bbcode', $request->postString('comment_allow_bbcode', '1') === '1', 'comment');
                }
                if ($request->post('comment_allow_smilies') !== null) {
                    $cfg->save($db, 'comment_allow_smilies', $request->postString('comment_allow_smilies', '1') === '1', 'comment');
                }
                if ($request->post('comment_allow_images') !== null) {
                    $cfg->save($db, 'comment_allow_images', $request->postString('comment_allow_images', '1') === '1', 'comment');
                }
                $guestsVal = $request->post('comment_guests_allowed') !== null
                    ? ($request->postString('comment_guests_allowed', '0') === '1')
                    : $request->postBool('comment_guests_allowed');
                $modVal = $request->post('comment_moderate') !== null
                    ? ($request->postString('comment_moderate', '0') === '1')
                    : $request->postBool('comment_moderate');
                $cfg->save($db, 'comment_guests_allowed', $guestsVal, 'comment');
                $cfg->save($db, 'comment_moderate', $modVal, 'comment');
                if ($request->post('comment_flood_min') !== null) {
                    $fMin = max(0, min(1440, $request->postInt('comment_flood_min', 5)));
                    $cfg->save($db, 'comment_flood_min', $fMin, 'comment');
                    $cfg->save($db, 'comment_flood_sec', $fMin * 60, 'comment');
                } else {
                    $fSec = max(0, min(86400, $request->postInt('comment_flood_sec', 300)));
                    $cfg->save($db, 'comment_flood_sec', $fSec, 'comment');
                    $cfg->save($db, 'comment_flood_min', (int)round($fSec / 60), 'comment');
                }
                $cfg->save($db, 'comment_max_len', max(100, min(10000, $request->postInt('comment_max_len', 10000))), 'comment');
            } elseif ($postSec === 'guestbook') {
                $gbRadio = static fn(string $key, bool $default = true): bool =>
                    $request->post($key) !== null ? ($request->postString($key) === '1') : $request->postBool($key);
                $cfg->save($db, 'guestbook_enabled', $gbRadio('guestbook_enabled', true), 'guestbook');
                $cfg->save($db, 'guestbook_moderate', $gbRadio('guestbook_moderate', false), 'guestbook');
                $cfg->save($db, 'guestbook_title', mb_substr($request->postString('guestbook_title', 'Gästebuch'), 0, 120), 'guestbook');
                $cfg->save($db, 'guestbook_welcome', mb_substr((string)$request->post('guestbook_welcome', ''), 0, 3000), 'guestbook');
                $cfg->save($db, 'guestbook_per_page', max(1, min(100, $request->postInt('guestbook_per_page', 8))), 'guestbook');
                if ($request->post('guestbook_allow_comments') !== null) {
                    $cfg->save($db, 'guestbook_allow_comments', $request->postString('guestbook_allow_comments', '1') === '1', 'guestbook');
                }
                if ($request->post('guestbook_allow_bbcode') !== null) {
                    $cfg->save($db, 'guestbook_allow_bbcode', $request->postString('guestbook_allow_bbcode', '1') === '1', 'guestbook');
                }
                if ($request->post('guestbook_allow_images') !== null) {
                    $cfg->save($db, 'guestbook_allow_images', $request->postString('guestbook_allow_images', '1') === '1', 'guestbook');
                }
                if ($request->post('guestbook_allow_smilies') !== null) {
                    $cfg->save($db, 'guestbook_allow_smilies', $request->postString('guestbook_allow_smilies', '1') === '1', 'guestbook');
                }
                $cfg->save($db, 'guestbook_guests_allowed', $gbRadio('guestbook_guests_allowed', true), 'guestbook');
                if ($request->post('guestbook_flood_min') !== null) {
                    $gbMin = max(0, min(1440, $request->postInt('guestbook_flood_min', 5)));
                    $cfg->save($db, 'guestbook_flood_min', $gbMin, 'guestbook');
                    $cfg->save($db, 'guestbook_flood_sec', $gbMin * 60, 'guestbook');
                } else {
                    $gbSec = max(0, min(86400, $request->postInt('guestbook_flood_sec', 300)));
                    $cfg->save($db, 'guestbook_flood_sec', $gbSec, 'guestbook');
                    $cfg->save($db, 'guestbook_flood_min', (int)round($gbSec / 60), 'guestbook');
                }
                $cfg->save($db, 'guestbook_max_len', max(100, min(10000, $request->postInt('guestbook_max_len', 10000))), 'guestbook');
            } elseif ($postSec === 'forum') {
                $fRadio = static fn(string $key, bool $default = true): bool =>
                    $request->post($key) !== null ? ($request->postString($key) === '1') : $default;
                $fOpt = static fn(string $key, bool $default = true): bool =>
                    $request->post($key) !== null ? ($request->postString($key) === '1') : $request->postBool($key);

                if ($request->post('forum_enabled') !== null) {
                    $cfg->save($db, 'forum_enabled', $fRadio('forum_enabled', true), 'forum');
                }
                if ($request->post('forum_nav_mode') !== null) {
                    $navMode = $request->postString('forum_nav_mode', 'normal');
                    if (!in_array($navMode, ['normal', 'hide_left', 'hide_right', 'hide_both'], true)) {
                        $navMode = 'normal';
                    }
                    $cfg->save($db, 'forum_nav_mode', $navMode, 'forum');
                }
                if ($request->post('forum_start_link') !== null) {
                    $cfg->save($db, 'forum_start_link', mb_substr(trim($request->postString('forum_start_link', 'index.php?route=forum')), 0, 200), 'forum');
                }
                if ($request->post('forum_title_prefix') !== null) {
                    $cfg->save($db, 'forum_title_prefix', mb_substr($request->postString('forum_title_prefix'), 0, 80), 'forum');
                }
                if ($request->post('forum_title_suffix') !== null) {
                    $cfg->save($db, 'forum_title_suffix', mb_substr($request->postString('forum_title_suffix'), 0, 80), 'forum');
                }
                if ($request->post('forum_index_title') !== null) {
                    $cfg->save($db, 'forum_index_title', mb_substr($request->postString('forum_index_title'), 0, 120), 'forum');
                }
                if ($request->post('forum_structure') !== null) {
                    $cfg->save($db, 'forum_structure', $request->postString('forum_structure', 'board') === 'tree' ? 'tree' : 'board', 'forum');
                }
                if ($request->post('forum_search_enabled') !== null) {
                    $cfg->save($db, 'forum_search_enabled', $fRadio('forum_search_enabled', true), 'forum');
                }
                if ($request->post('forum_show_moderators') !== null) {
                    $cfg->save($db, 'forum_show_moderators', $fRadio('forum_show_moderators', true), 'forum');
                }
                if ($request->post('forum_post_order') !== null) {
                    $cfg->save($db, 'forum_post_order', $request->postString('forum_post_order', 'asc') === 'desc' ? 'desc' : 'asc', 'forum');
                }
                if ($request->post('forum_show_post_rank') !== null) {
                    $cfg->save($db, 'forum_show_post_rank', $fRadio('forum_show_post_rank', true), 'forum');
                }
                if ($request->post('forum_reply_history_limit') !== null) {
                    $cfg->save($db, 'forum_reply_history_limit', max(0, min(30, $request->postInt('forum_reply_history_limit', 5))), 'forum');
                }
                $cfg->save($db, 'forum_quick_reply', $fOpt('forum_quick_reply', true), 'forum');
                if ($request->post('forum_quick_reply_guests') !== null) {
                    $cfg->save($db, 'forum_quick_reply_guests', $fRadio('forum_quick_reply_guests', false), 'forum');
                }
                if ($request->post('forum_quick_reply_state') !== null) {
                    $cfg->save($db, 'forum_quick_reply_state', $request->postString('forum_quick_reply_state', 'open') === 'closed' ? 'closed' : 'open', 'forum');
                }
                if ($request->post('forum_quick_reply_smilies') !== null) {
                    $cfg->save($db, 'forum_quick_reply_smilies', $fRadio('forum_quick_reply_smilies', true), 'forum');
                }
                if ($request->post('forum_allow_bbcode') !== null) {
                    $cfg->save($db, 'forum_allow_bbcode', $fRadio('forum_allow_bbcode', true), 'forum');
                }
                if ($request->post('forum_allow_smilies') !== null) {
                    $cfg->save($db, 'forum_allow_smilies', $fRadio('forum_allow_smilies', true), 'forum');
                }
                if ($request->post('forum_allow_images') !== null) {
                    $cfg->save($db, 'forum_allow_images', $fRadio('forum_allow_images', true), 'forum');
                }
                $cfg->save($db, 'forum_prevent_doublepost', $fOpt('forum_prevent_doublepost', false), 'forum');
                if ($request->post('forum_hide_edit_min_role') !== null) {
                    $edRole = $request->postString('forum_hide_edit_min_role', 'user');
                    if (!in_array($edRole, ['user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                        $edRole = 'user';
                    }
                    $cfg->save($db, 'forum_hide_edit_min_role', $edRole, 'forum');
                }
                if ($request->post('forum_max_favorites') !== null) {
                    $cfg->save($db, 'forum_max_favorites', max(1, min(500, $request->postInt('forum_max_favorites', 15))), 'forum');
                }
                if ($request->post('forum_edit_timeout_enabled') !== null) {
                    $cfg->save($db, 'forum_edit_timeout_enabled', $fRadio('forum_edit_timeout_enabled', false), 'forum');
                }
                $cfg->save($db, 'forum_edit_timeout_min', max(0, min(10080, $request->postInt('forum_edit_timeout_min', 60))), 'forum');
                $cfg->save($db, 'forum_show_birthdays', $fOpt('forum_show_birthdays', true), 'forum');
                $cfg->save($db, 'forum_show_today_online', $fOpt('forum_show_today_online', true), 'forum');
                $cfg->save($db, 'forum_similar_topics', $fOpt('forum_similar_topics', true), 'forum');
                if ($request->post('forum_show_active_readers') !== null) {
                    $cfg->save($db, 'forum_show_active_readers', $fRadio('forum_show_active_readers', true), 'forum');
                }
                if ($request->post('forum_trash_enabled') !== null) {
                    $cfg->save($db, 'forum_trash_enabled', $fRadio('forum_trash_enabled', true), 'forum');
                }
                if ($request->post('forum_trash_status') !== null) {
                    $tStat = $request->postString('forum_trash_status', 'closed');
                    if (!in_array($tStat, ['closed', 'open', 'closed_unpin'], true)) {
                        $tStat = 'closed';
                    }
                    $cfg->save($db, 'forum_trash_status', $tStat, 'forum');
                }
                if ($request->post('forum_trash_board_id') !== null) {
                    $cfg->save($db, 'forum_trash_board_id', max(0, $request->postInt('forum_trash_board_id', 0)), 'forum');
                }
                $cfg->save($db, 'forum_topics_per_page', max(5, min(100, $request->postInt('forum_topics_per_page', 20))), 'forum');
                $cfg->save($db, 'forum_posts_per_page', max(5, min(100, $request->postInt('forum_posts_per_page', 15))), 'forum');
                $cfg->save($db, 'forum_max_sig_len', max(0, min(2000, $request->postInt('forum_max_sig_len', 600))), 'forum');
                if ($request->post('forum_thanks_enabled') !== null || $app->plugins()->isActive('forum-thanks')) {
                    $cfg->save($db, 'forum_thanks_enabled', $request->postBool('forum_thanks_enabled'), 'forum');
                }
                $cfg->save($db, 'forum_attachments_enabled', $request->postBool('forum_attachments_enabled'), 'forum');
            } elseif ($postSec === 'register') {
                $regMethod = $request->postString('register_method', '');
                if ($regMethod !== '') {
                    if ($regMethod === 'disabled') {
                        $cfg->save($db, 'registration_enabled', false, 'users');
                        $cfg->save($db, 'registration_require_activation', true, 'users');
                    } elseif ($regMethod === 'instant') {
                        $cfg->save($db, 'registration_enabled', true, 'users');
                        $cfg->save($db, 'registration_require_activation', false, 'users');
                    } else {
                        $cfg->save($db, 'registration_enabled', true, 'users');
                        $cfg->save($db, 'registration_require_activation', true, 'users');
                    }
                } else {
                    $cfg->save($db, 'registration_enabled', $request->postBool('registration_enabled'), 'users');
                    $cfg->save($db, 'registration_require_activation', $request->postBool('registration_require_activation'), 'users');
                }
                $actMode = $request->postString('register_activation_mode', 'auto') === 'admin' ? 'admin' : 'auto';
                $cfg->save($db, 'register_activation_mode', $actMode, 'register');
                $cfg->save($db, 'register_require_rules', $request->postString('register_require_rules', '1') === '1', 'register');
                $cfg->save($db, 'register_min_password_len', max(6, min(32, $request->postInt('register_min_password_len', 8))), 'register');
                $cfg->save($db, 'register_welcome_pm', $request->postBool('register_welcome_pm'), 'register');
            } elseif ($postSec === 'member') {
                $validRoles = ['guest', 'user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'];
                $viewRole = $request->postString('member_view_min_role', '');
                if ($viewRole !== '' && in_array($viewRole, $validRoles, true)) {
                    $cfg->save($db, 'member_view_min_role', $viewRole, 'member');
                    $cfg->save($db, 'member_list_public', $viewRole === 'guest', 'member');
                } else {
                    $cfg->save($db, 'member_list_public', $request->postBool('member_list_public'), 'member');
                }
                $cfg->save($db, 'member_per_page', max(6, min(100, $request->postInt('member_per_page', 40))), 'member');
                $nameMin = max(2, min(16, $request->postInt('member_name_min', 3)));
                $nameMax = max($nameMin + 2, min(50, $request->postInt('member_name_max', 50)));
                $cfg->save($db, 'member_name_min', $nameMin, 'member');
                $cfg->save($db, 'member_name_max', $nameMax, 'member');

                // Benutzerstatus-Farben (Zonen + Rollen-Farben + Nicht aktiviert)
                if ($request->post('status_colors_left') !== null) {
                    $cfg->save($db, 'status_colors_left', $request->postString('status_colors_left', '1') === '1', 'users');
                }
                if ($request->post('status_colors_right') !== null) {
                    $cfg->save($db, 'status_colors_right', $request->postString('status_colors_right', '1') === '1', 'users');
                }
                if ($request->post('status_colors_body') !== null) {
                    $cfg->save($db, 'status_colors_body', $request->postString('status_colors_body', '1') === '1', 'users');
                }
                $inactiveHex = $request->postString('status_color_inactive', '');
                if ($inactiveHex !== '') {
                    $cfg->save($db, 'status_color_inactive', \MyNextCMS\Models\Role::normalizeHex($inactiveHex), 'users');
                }
                $roleColors = $request->post('role_colors', []);
                if (is_array($roleColors)) {
                    $allRoles = $app->roles()->all();
                    foreach ($roleColors as $rSlug => $rHex) {
                        $rSlugStr = (string)$rSlug;
                        if (isset($allRoles[$rSlugStr]) && is_string($rHex) && trim($rHex) !== '') {
                            $app->roles()->updateRole($rSlugStr, (string)$allRoles[$rSlugStr]['label'], $rHex);
                        }
                    }
                }

                // Benutzerkonten Löschen
                if ($request->post('notify_user_delete_emails') !== null) {
                    $cfg->save($db, 'notify_user_delete_emails', mb_substr(trim((string)$request->post('notify_user_delete_emails', '')), 0, 4000), 'member');
                }
                if ($request->post('notify_user_delete_pms') !== null) {
                    $cfg->save($db, 'notify_user_delete_pms', mb_substr(trim((string)$request->post('notify_user_delete_pms', '')), 0, 2000), 'member');
                }
                $delMode = $request->postString('member_delete_mode', '');
                if (in_array($delMode, ['disabled', 'mark', 'auto'], true)) {
                    $cfg->save($db, 'member_delete_mode', $delMode, 'member');
                    $cfg->save($db, 'member_allow_delete', $delMode !== 'disabled', 'member');
                } else {
                    $cfg->save($db, 'member_allow_delete', $request->postBool('member_allow_delete'), 'member');
                }

                // Benutzerrechte, PN-Vorhaltezeit & Sonstiges
                $radioOn = static fn(string $key, bool $default = true): bool =>
                    $request->post($key) !== null ? ($request->postString($key) === '1') : $default;
                $cfg->save($db, 'member_allow_gender', $radioOn('member_allow_gender', true), 'member');
                $cfg->save($db, 'member_allow_birthday', $radioOn('member_allow_birthday', true), 'member');
                $cfg->save($db, 'pm_retention_days', max(0, min(3650, $request->postInt('pm_retention_days', 90))), 'member');
                $cfg->save($db, 'member_allow_bbcode', $radioOn('member_allow_bbcode', true), 'member');
                $cfg->save($db, 'member_allow_smilies', $radioOn('member_allow_smilies', true), 'member');
                $cfg->save($db, 'member_allow_sig_images', $radioOn('member_allow_sig_images', true), 'member');
                $cfg->save($db, 'member_profile_gb_global', $radioOn('member_profile_gb_global', true), 'member');
                $cfg->save($db, 'member_formmailer_enabled', $radioOn('member_formmailer_enabled', true), 'member');
                $cfg->save($db, 'member_allow_ghost', $radioOn('member_allow_ghost', true), 'member');
                $cfg->save($db, 'member_allow_design_switch', $radioOn('member_allow_design_switch', true), 'member');
                $cfg->save($db, 'member_friends_enabled', $request->postBool('member_friends_enabled'), 'member');
                $cfg->save($db, 'member_online_timeout_min', max(3, min(120, $request->postInt('member_online_timeout_min', 15))), 'member');

                // Signaturbilder
                if ($request->post('sig_image_dir') !== null) {
                    $sigDir = trim((string)preg_replace('/[^a-zA-Z0-9_\/\-]/', '', $request->postString('sig_image_dir', 'uploads/signatures')), '/');
                    $cfg->save($db, 'sig_image_dir', $sigDir !== '' ? $sigDir : 'uploads/signatures', 'avatar');
                }
                $sigRole = $request->postString('sig_image_min_role', '');
                if ($sigRole !== '' && in_array($sigRole, ['user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                    $cfg->save($db, 'sig_image_min_role', $sigRole, 'avatar');
                }
                if ($request->post('sig_image_max_kb') !== null) {
                    $cfg->save($db, 'sig_image_max_kb', max(32, min(8192, $request->postInt('sig_image_max_kb', 2048))), 'avatar');
                }
                if ($request->post('sig_image_max_height') !== null) {
                    $cfg->save($db, 'sig_image_max_height', max(40, min(1000, $request->postInt('sig_image_max_height', 200))), 'avatar');
                }
                if ($request->post('sig_image_max_width') !== null) {
                    $cfg->save($db, 'sig_image_max_width', max(60, min(1600, $request->postInt('sig_image_max_width', 500))), 'avatar');
                }
                if ($request->post('sig_image_max_count') !== null) {
                    $cfg->save($db, 'sig_image_max_count', max(1, min(10, $request->postInt('sig_image_max_count', 1))), 'avatar');
                }
                if ($request->post('sig_image_display_max_height') !== null) {
                    $cfg->save($db, 'sig_image_display_max_height', max(40, min(800, $request->postInt('sig_image_display_max_height', 250))), 'avatar');
                }
            } elseif ($postSec === 'avatars') {
                $avMode = $request->postString('avatar_mode', '');
                if (in_array($avMode, ['upload', 'gallery', 'disabled'], true)) {
                    $cfg->save($db, 'avatar_mode', $avMode, 'avatar');
                    $cfg->save($db, 'avatar_upload_enabled', $avMode === 'upload', 'avatar');
                    $cfg->save($db, 'avatar_gallery_enabled', $avMode !== 'disabled', 'avatar');
                } else {
                    $cfg->save($db, 'avatar_gallery_enabled', $request->postBool('avatar_gallery_enabled'), 'avatar');
                    $cfg->save($db, 'avatar_upload_enabled', $request->postBool('avatar_upload_enabled'), 'avatar');
                }
                $avRole = $request->postString('avatar_upload_min_role', '');
                if ($avRole !== '' && in_array($avRole, ['user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                    $cfg->save($db, 'avatar_upload_min_role', $avRole, 'avatar');
                }
                if ($request->post('avatar_dir') !== null) {
                    $avDir = trim((string)preg_replace('/[^a-zA-Z0-9_\/\-]/', '', $request->postString('avatar_dir', 'uploads/avatars')), '/');
                    $cfg->save($db, 'avatar_dir', $avDir !== '' ? $avDir : 'uploads/avatars', 'avatar');
                }
                $cfg->save($db, 'avatar_max_kb', max(16, min(4096, $request->postInt('avatar_max_kb', 512))), 'avatar');
                if ($request->post('avatar_max_height') !== null || $request->post('avatar_max_width') !== null) {
                    $avH = max(32, min(1024, $request->postInt('avatar_max_height', 256)));
                    $avW = max(32, min(1024, $request->postInt('avatar_max_width', 256)));
                    $cfg->save($db, 'avatar_max_height', $avH, 'avatar');
                    $cfg->save($db, 'avatar_max_width', $avW, 'avatar');
                    $cfg->save($db, 'avatar_max_px', max($avH, $avW), 'avatar');
                } else {
                    $cfg->save($db, 'avatar_max_px', max(64, min(1024, $request->postInt('avatar_max_px', 256))), 'avatar');
                }

                $phMode = $request->postString('photo_mode', '');
                if (in_array($phMode, ['upload', 'gallery', 'disabled'], true)) {
                    $cfg->save($db, 'photo_mode', $phMode, 'avatar');
                }
                if ($request->post('photo_dir') !== null) {
                    $phDir = trim((string)preg_replace('/[^a-zA-Z0-9_\/\-]/', '', $request->postString('photo_dir', 'uploads/photos')), '/');
                    $cfg->save($db, 'photo_dir', $phDir !== '' ? $phDir : 'uploads/photos', 'avatar');
                }
                $cfg->save($db, 'photo_max_kb', max(0, min(8192, $request->postInt('photo_max_kb', 2048))), 'avatar');
                if ($request->post('photo_max_height') !== null || $request->post('photo_max_width') !== null) {
                    $phH = max(64, min(2400, $request->postInt('photo_max_height', 1200)));
                    $phW = max(64, min(2400, $request->postInt('photo_max_width', 1200)));
                    $cfg->save($db, 'photo_max_height', $phH, 'avatar');
                    $cfg->save($db, 'photo_max_width', $phW, 'avatar');
                    $cfg->save($db, 'photo_max_px', max($phH, $phW), 'avatar');
                } else {
                    $cfg->save($db, 'photo_max_px', max(200, min(2400, $request->postInt('photo_max_px', 1200))), 'avatar');
                }
                if ($request->post('text_imgresize') !== null || $request->post('image_resize_width') !== null) {
                    $cfg->save($db, 'text_imgresize', $request->postBool('text_imgresize'), 'design');
                    $cfg->save($db, 'image_resize_width', max(100, min(2560, $request->postInt('image_resize_width', 800))), 'design');
                    $cfg->save($db, 'image_resize_height', max(100, min(2560, $request->postInt('image_resize_height', 600))), 'design');
                }
                if ($request->post('user_imgresize') !== null || $request->post('sig_image_max_width') !== null) {
                    $cfg->save($db, 'user_imgresize', $request->postBool('user_imgresize'), 'avatar');
                    $cfg->save($db, 'sig_image_max_width', max(60, min(1600, $request->postInt('sig_image_max_width', 500))), 'avatar');
                    $cfg->save($db, 'sig_image_max_height', max(40, min(600, $request->postInt('sig_image_max_height', 150))), 'avatar');
                }
            } elseif ($postSec === 'rss') {
                if ($request->post('rss_page_title') !== null || $request->post('rss_news_enabled') !== null) {
                    $cfg->save($db, 'rss_page_title', mb_substr(trim($request->postString('rss_page_title', 'RSS-FEEDS')), 0, 120), 'rss');
                    $cfg->save($db, 'rss_page_text', mb_substr((string)$request->post('rss_page_text', ''), 0, 3000), 'rss');

                    $feedDefs = [
                        'content' => ['Inhalts-Feed', 10],
                        'article' => ['Artikel-Feed', 10],
                        'news' => ['News-Feed', 10],
                        'links' => ['Verweis-Feed', 10],
                        'downloads' => ['Download-Feed', 10],
                        'forum' => ['Foren-Feed', 10],
                        'video' => ['Video-Feed', 15],
                    ];
                    $anyEnabled = false;
                    foreach ($feedDefs as $fk => [$fDefTitle, $fDefLim]) {
                        if ($request->post('rss_' . $fk . '_enabled') === null && $fk === 'video') {
                            continue;
                        }
                        $isOn = $request->post('rss_' . $fk . '_enabled') !== null
                            ? ($request->postString('rss_' . $fk . '_enabled', '1') === '1')
                            : true;
                        if ($isOn) {
                            $anyEnabled = true;
                        }
                        $cfg->save($db, 'rss_' . $fk . '_enabled', $isOn, 'rss');
                        $cfg->save($db, 'rss_' . $fk . '_title', mb_substr(trim($request->postString('rss_' . $fk . '_title', $fDefTitle)), 0, 120), 'rss');
                        $cfg->save($db, 'rss_' . $fk . '_limit', max(1, min(100, $request->postInt('rss_' . $fk . '_limit', $fDefLim))), 'rss');
                    }
                    $cfg->save($db, 'rss_enabled', $anyEnabled, 'rss');
                    $cfg->save($db, 'rss_limit', max(1, min(100, $request->postInt('rss_news_limit', 20))), 'rss');
                } else {
                    $cfg->save($db, 'rss_enabled', $request->postBool('rss_enabled'), 'rss');
                    $cfg->save($db, 'rss_limit', max(1, min(100, $request->postInt('rss_limit', 20))), 'rss');
                    if ($request->post('teaser_slider_enabled') !== null) {
                        $cfg->save($db, 'teaser_slider_enabled', $request->postBool('teaser_slider_enabled'), 'frontpage');
                    }
                    if ($request->post('teaser_autoplay_sec') !== null) {
                        $cfg->save($db, 'teaser_autoplay_sec', max(0, min(30, $request->postInt('teaser_autoplay_sec', 6))), 'frontpage');
                    }
                }
            } elseif ($postSec === 'social') {
                $socialKeys = ['discord', 'youtube', 'instagram', 'x', 'facebook', 'tiktok', 'twitch', 'github', 'steam'];
                $social = [];
                $labels = [];
                foreach ($socialKeys as $sk) {
                    $norm = self::normalizeSocialUrl($sk, $request->postString('social_' . $sk));
                    if ($norm !== '') {
                        $social[$sk] = $norm;
                    }
                    $lbl = mb_substr(trim($request->postString('social_label_' . $sk)), 0, 80);
                    if ($lbl !== '') {
                        $labels[$sk] = $lbl;
                    }
                }
                $cfg->save($db, 'social_links', $social, 'social');
                $cfg->save($db, 'social_labels', $labels, 'social');
            } elseif ($postSec === 'content') {
                $validSubmitRoles = ['none', 'guest', 'user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'];
                $pickRole = static function (string $val, string $fallback = 'user') use ($validSubmitRoles): string {
                    return in_array($val, $validSubmitRoles, true) ? $val : $fallback;
                };
                $dlRole = $request->postString('download_min_role', $cfg->getString('download_min_role', 'guest'));
                if (!in_array($dlRole, ['guest', 'user', 'junior', 'member', 'vip', 'mod', 'supermod', 'admin'], true)) {
                    $dlRole = 'guest';
                }

                // Artikeleinstellungen
                $cfg->save($db, 'content_archive_title_articles', mb_substr($request->postString('content_archive_title_articles', 'Artikelarchiv'), 0, 120), 'content');
                $cfg->save($db, 'content_articles_per_page', max(1, min(100, $request->postInt('content_articles_per_page', 12))), 'content');
                $cfg->save($db, 'content_articles_teaser_len', max(40, min(2000, $request->postInt('content_articles_teaser_len', 250))), 'content');
                $cfg->save($db, 'content_submit_role_articles', $pickRole($request->postString('content_submit_role_articles', 'user')), 'content');

                // Newseinstellungen
                $cfg->save($db, 'content_archive_title_news', mb_substr($request->postString('content_archive_title_news', 'Newsarchiv'), 0, 120), 'content');
                $cfg->save($db, 'content_overview_title_news', mb_substr($request->postString('content_overview_title_news', 'Newsübersicht'), 0, 120), 'content');
                $cfg->save($db, 'content_news_per_page', max(1, min(100, $request->postInt('content_news_per_page', 10))), 'content');
                $cfg->save($db, 'content_latest_news_limit', max(1, min(50, $request->postInt('content_latest_news_limit', 5))), 'content');
                $cfg->save($db, 'content_teaser_len', max(40, min(2000, $request->postInt('content_teaser_len', 240))), 'content');
                $cfg->save($db, 'content_submit_role_news', $pickRole($request->postString('content_submit_role_news', 'user')), 'content');

                // Newsblockeinstellungen
                $cfg->save($db, 'newsblock_per_page', max(1, min(50, $request->postInt('newsblock_per_page', 4))), 'content');
                $cfg->save($db, 'newsblock_teaser_len', max(40, min(1000, $request->postInt('newsblock_teaser_len', 150))), 'content');

                // Linkeinstellungen
                $cfg->save($db, 'content_archive_title_links', mb_substr($request->postString('content_archive_title_links', 'Linkarchiv'), 0, 120), 'content');
                $cfg->save($db, 'content_links_per_page', max(1, min(100, $request->postInt('content_links_per_page', 12))), 'content');
                $cfg->save($db, 'content_links_teaser_len', max(40, min(2000, $request->postInt('content_links_teaser_len', 250))), 'content');
                $cfg->save($db, 'content_submit_role_links', $pickRole($request->postString('content_submit_role_links', 'user')), 'content');

                // Downloadeinstellungen
                $cfg->save($db, 'content_archive_title_downloads', mb_substr($request->postString('content_archive_title_downloads', 'Downloadarchiv'), 0, 120), 'content');
                $cfg->save($db, 'content_downloads_per_page', max(1, min(100, $request->postInt('content_downloads_per_page', 12))), 'content');
                $cfg->save($db, 'content_downloads_teaser_len', max(40, min(2000, $request->postInt('content_downloads_teaser_len', 250))), 'content');
                $cfg->save($db, 'content_submit_role_downloads', $pickRole($request->postString('content_submit_role_downloads', 'user')), 'content');
                $cfg->save($db, 'download_min_role', $dlRole, 'brokenlink');
                $dlPath = trim((string)preg_replace('/[^a-zA-Z0-9_\/\-]/', '', $request->postString('content_download_path', 'uploads/downloads')), '/');
                $cfg->save($db, 'content_download_path', $dlPath !== '' ? $dlPath : 'uploads/downloads', 'content');
                $cfg->save($db, 'download_require_terms', $request->postBool('download_require_terms'), 'brokenlink');
                $cfg->save($db, 'download_terms_text', mb_substr((string)$request->post('download_terms_text', ''), 0, 3000), 'brokenlink');

                // Archiv-Darstellung, Funktionen & Dateiservice
                $rawCards = $request->postString('content_archive_cards_mode', '');
                if (in_array($rawCards, ['all', 'articles_downloads', 'downloads', 'off'], true)) {
                    $cfg->save($db, 'content_archive_cards_mode', $rawCards, 'content');
                    $cfg->save($db, 'content_archive_cards', $rawCards !== 'off', 'content');
                } else {
                    $cardsOn = $request->postString('content_archive_cards', '1') === '1';
                    $cfg->save($db, 'content_archive_cards', $cardsOn, 'content');
                    $cfg->save($db, 'content_archive_cards_mode', $cardsOn ? 'all' : 'off', 'content');
                }
                $cfg->save($db, 'content_ratings_enabled', $request->postBool('content_ratings_enabled'), 'content');
                $cfg->save($db, 'content_print_enabled', $request->postBool('content_print_enabled'), 'content');
                $cfg->save($db, 'content_submissions_enabled', $request->postBool('content_submissions_enabled'), 'content');
                if ($request->post('brokenlink_guests_allowed') !== null) {
                    $cfg->save($db, 'brokenlink_guests_allowed', $request->postBool('brokenlink_guests_allowed'), 'brokenlink');
                }
                if ($request->post('fileservice_max_mb') !== null) {
                    $cfg->save($db, 'fileservice_max_mb', max(1, min(128, $request->postInt('fileservice_max_mb', 10))), 'fileservice');
                }
                if ($request->post('fileservice_allowed_ext') !== null) {
                    $extClean = strtolower((string)preg_replace('/[^a-z0-9,]/i', '', $request->postString('fileservice_allowed_ext', 'zip,pdf,png,jpg,jpeg,webp,txt')));
                    $cfg->save($db, 'fileservice_allowed_ext', $extClean !== '' ? $extClean : 'zip,pdf,png,jpg,webp', 'fileservice');
                }
            } elseif ($postSec === 'community') {
                $cfg->save($db, 'forum_topics_per_page', max(5, min(100, $request->postInt('forum_topics_per_page', 20))), 'forum');
                $cfg->save($db, 'forum_posts_per_page', max(5, min(100, $request->postInt('forum_posts_per_page', 15))), 'forum');
                $cfg->save($db, 'forum_max_sig_len', max(0, min(2000, $request->postInt('forum_max_sig_len', 600))), 'forum');
                if ($request->post('forum_thanks_enabled') !== null || $app->plugins()->isActive('forum-thanks')) {
                    $cfg->save($db, 'forum_thanks_enabled', $request->postBool('forum_thanks_enabled'), 'forum');
                }
                $cfg->save($db, 'forum_attachments_enabled', $request->postBool('forum_attachments_enabled'), 'forum');
                $cfg->save($db, 'comment_guests_allowed', $request->postBool('comment_guests_allowed'), 'comment');
                $cfg->save($db, 'comment_moderate', $request->postBool('comment_moderate'), 'comment');
                $cfg->save($db, 'comment_flood_sec', max(0, min(600, $request->postInt('comment_flood_sec', 20))), 'comment');
                $cfg->save($db, 'comment_max_len', max(100, min(10000, $request->postInt('comment_max_len', 2500))), 'comment');
                $cfg->save($db, 'guestbook_per_page', max(5, min(100, $request->postInt('guestbook_per_page', 15))), 'guestbook');
                $cfg->save($db, 'guestbook_guests_allowed', $request->postBool('guestbook_guests_allowed'), 'guestbook');
                $cfg->save($db, 'guestbook_moderate', $request->postBool('guestbook_moderate'), 'guestbook');
                $cfg->save($db, 'guestbook_flood_sec', max(0, min(600, $request->postInt('guestbook_flood_sec', 30))), 'guestbook');
            } elseif ($postSec === 'users') {
                $cfg->save($db, 'registration_enabled', $request->postBool('registration_enabled'), 'users');
                $cfg->save($db, 'registration_require_activation', $request->postBool('registration_require_activation'), 'users');
                $cfg->save($db, 'register_require_rules', $request->postBool('register_require_rules'), 'register');
                $cfg->save($db, 'register_min_password_len', max(6, min(32, $request->postInt('register_min_password_len', 8))), 'register');
                $cfg->save($db, 'register_welcome_pm', $request->postBool('register_welcome_pm'), 'register');
                $cfg->save($db, 'member_list_public', $request->postBool('member_list_public'), 'member');
                $cfg->save($db, 'member_profile_gb_global', $request->postBool('member_profile_gb_global'), 'member');
                $cfg->save($db, 'member_friends_enabled', $request->postBool('member_friends_enabled'), 'member');
                $cfg->save($db, 'member_online_timeout_min', max(3, min(120, $request->postInt('member_online_timeout_min', 15))), 'member');
                $cfg->save($db, 'avatar_gallery_enabled', $request->postBool('avatar_gallery_enabled'), 'avatar');
                $cfg->save($db, 'avatar_upload_enabled', $request->postBool('avatar_upload_enabled'), 'avatar');
                $cfg->save($db, 'avatar_max_kb', max(64, min(4096, $request->postInt('avatar_max_kb', 512))), 'avatar');
                $cfg->save($db, 'avatar_max_px', max(64, min(1024, $request->postInt('avatar_max_px', 256))), 'avatar');
                $cfg->save($db, 'photo_max_kb', max(128, min(8192, $request->postInt('photo_max_kb', 2048))), 'avatar');
                $cfg->save($db, 'photo_max_px', max(200, min(2400, $request->postInt('photo_max_px', 1200))), 'avatar');
                $cfg->save($db, 'text_imgresize', $request->postBool('text_imgresize'), 'design');
                $cfg->save($db, 'image_resize_width', max(100, min(2560, $request->postInt('image_resize_width', 800))), 'design');
                $cfg->save($db, 'image_resize_height', max(100, min(2560, $request->postInt('image_resize_height', 600))), 'design');
                $cfg->save($db, 'user_imgresize', $request->postBool('user_imgresize'), 'avatar');
                $cfg->save($db, 'sig_image_max_width', max(60, min(1600, $request->postInt('sig_image_max_width', 500))), 'avatar');
                $cfg->save($db, 'sig_image_max_height', max(40, min(600, $request->postInt('sig_image_max_height', 150))), 'avatar');
            } elseif ($postSec === 'stats') {
                if ($request->post('stats_tracking_enabled') !== null) {
                    $cfg->save($db, 'stats_tracking_enabled', $request->postBool('stats_tracking_enabled'), 'referer');
                }
                $refOn = $request->post('referer_tracking_enabled') !== null
                    ? ($request->postString('referer_tracking_enabled') === '1')
                    : false;
                $cfg->save($db, 'referer_tracking_enabled', $refOn, 'referer');
                $cfg->save($db, 'referer_retention_days', max(0, min(730, $request->postInt('referer_retention_days', 90))), 'referer');
                $cfg->save($db, 'referer_filter', mb_substr(trim((string)$request->post('referer_filter', '')), 0, 5000), 'referer');
                if ($request->post('rss_limit') !== null) {
                    $cfg->save($db, 'rss_enabled', $request->postBool('rss_enabled'), 'rss');
                    $cfg->save($db, 'rss_limit', max(5, min(50, $request->postInt('rss_limit', 20))), 'rss');
                    $cfg->save($db, 'teaser_slider_enabled', $request->postBool('teaser_slider_enabled'), 'frontpage');
                    $cfg->save($db, 'teaser_autoplay_sec', max(0, min(30, $request->postInt('teaser_autoplay_sec', 6))), 'frontpage');
                }
            }

            $app->auth()->audit($app->auth()->id(), 'acp.config_section_saved', ['section' => $postSec], $request->clientIp());
            Session::flash('success', 'Konfiguration wurde gespeichert.');
            return $this->redirectAfterSave($request, 'index.php?route=config-section&s=' . urlencode($postSec));
        }

        $titles = [
            'meta' => 'Konfiguration: Meta-Tags & SEO / OpenGraph',
            'design' => 'Konfiguration: Design, Theme & Ticker',
            'news' => 'Konfiguration: News & Artikel',
            'downloads' => 'Konfiguration: Downloads',
            'links' => 'Konfiguration: Defekte Inhalte',
            'fileservice' => 'Konfiguration: Dateiservice & Uploads',
            'comments' => 'Konfiguration: Kommentare',
            'guestbook' => 'Konfiguration: Gästebuch',
            'forum' => 'Konfiguration: Forum',
            'register' => 'Konfiguration: Registrierung',
            'member' => 'Konfiguration: Mitglieder & Profile',
            'avatars' => 'Konfiguration: Avatare, Profilfotos & Bildgrößen',
            'stats' => 'Konfiguration: Besucherstatistik & Referer',
            'rss' => 'Konfiguration: RSS Feed Einstellung',
            'social' => 'Konfiguration: Soziale Netzwerke',
            'content' => 'Konfiguration: Inhalt Einstellung',
            'community' => 'Konfiguration: Forum, Kommentare & Gästebuch',
            'users' => 'Konfiguration: Mitglieder, Registrierung & Avatare',
        ];
        $socialLinks = $cfg->get('social_links', []);
        $socialLabels = $cfg->get('social_labels', []);
        return $this->admin->render('config/section', [
            'pageTitle' => $titles[$sec] ?? 'Detail-Konfiguration',
            'sec' => $sec,
            'presets' => self::COLOR_PRESETS,
            'roles' => $app->roles()->all(),
            'helpdeskCandidates' => $this->loadHelpdeskCandidates(),
            'forumBoards' => array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category']))),
            'socialLinks' => is_array($socialLinks) ? $socialLinks : [],
            'socialLabels' => is_array($socialLabels) ? $socialLabels : [],
        ]);
    }

    /**
     * Normalisiert Social-Media-Handles, Einladungscodes oder Voll-URLs sicher zu direkten HTTPS-URLs.
     */
    public static function normalizeSocialUrl(string $platform, string $raw): string
    {
        $val = trim($raw);
        if ($val === '' || preg_match('/^(?:javascript|data|vbscript):/i', $val) === 1) {
            return '';
        }
        if (preg_match('#^https?://#i', $val) === 1) {
            return Security::sanitizeUrl($val, false);
        }
        $clean = ltrim($val, '/');
        if ($clean === '') {
            return '';
        }
        $url = match ($platform) {
            'discord' => str_starts_with(strtolower($clean), 'discord.') ? ('https://' . $clean) : ('https://discord.gg/' . rawurlencode($clean)),
            'youtube' => str_starts_with($clean, '@') ? ('https://www.youtube.com/@' . rawurlencode(substr($clean, 1))) : ('https://www.youtube.com/@' . rawurlencode($clean)),
            'instagram' => 'https://www.instagram.com/' . rawurlencode(ltrim($clean, '@')),
            'x' => 'https://x.com/' . rawurlencode(ltrim($clean, '@')),
            'facebook' => 'https://www.facebook.com/' . rawurlencode($clean),
            'tiktok' => 'https://www.tiktok.com/@' . rawurlencode(ltrim($clean, '@')),
            'twitch' => 'https://www.twitch.tv/' . rawurlencode(ltrim($clean, '@')),
            'github' => 'https://github.com/' . implode('/', array_map('rawurlencode', array_filter(explode('/', ltrim($clean, '@')), static fn(string $p): bool => $p !== ''))),
            'steam' => 'https://steamcommunity.com/groups/' . rawurlencode($clean),
            default => '',
        };
        return Security::sanitizeUrl($url, false);
    }
}
