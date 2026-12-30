<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\TopLoginBar;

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
use MyNextCMS\Services\Icons;

/**
 * 1-Klick-AddOn #1: Top-Login- & Quick-Action-Leiste (Hook: layout.before_header + Seitenbox-Widget top_login_box).
 *
 * 100 % Clean-Room, nutzt zentrale Core-Services (Icons, StatusColors, Auth, Pm, Security).
 * Schützt Themes mit eigener eingebauter Topbar (z. B. mynextgaming Dunkel/Hell), sofern nicht im ACP erzwungen.
 */
final class Plugin implements PluginInterface
{
    private const string CONFIG_GROUP = 'plugin_top_login_bar';

    /** @var list<string> */
    private const array ALLOWED_STYLES = ['auto', 'dark', 'light', 'primary'];

    /** @var array<int, bool> */
    private static array $stylesInjectedFor = [];

    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.top_login_bar', 'Top-Login-Leiste konfigurieren');
        $manager->registerAdminMenu('plugins', 'top-login-bar', 'Top-Login-Leiste', 'lock', 'plugin.top_login_bar', 20);
        $manager->adminRouter()->add(
            'top-login-bar',
            fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin),
            ['GET', 'POST'],
            'plugin.top_login_bar'
        );

        $manager->events()->listen('layout.before_header', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App) {
                return $html;
            }
            if (!$app->config()->getBool('plug_tlb_enable', true)) {
                return $html;
            }
            // Im privaten Theme mynextgaming (Dunkel & Hell) bleiben die eigenen PNG-Topbar-Icons unberührt,
            // sofern im ACP nicht ausdrücklich „Auch in Themes mit eigener Login-Leiste erzwingen“ aktiv ist.
            $activeTheme = (string)($ctx['theme'] ?? $app->resolvedTheme());
            if ($activeTheme === 'mynextgaming' && !$app->config()->getBool('plug_tlb_force_all_themes', false)) {
                return $html;
            }
            return $html . self::renderBar($app);
        }, 10);

        $manager->registerWidget(
            'top_login_box',
            'Schnell-Login',
            static function (array $widgetCfg, string $zone, ?App $app = null): string {
                if (!$app instanceof App) {
                    return '';
                }
                return self::renderWidget($app);
            },
            'right'
        );
    }

    public function install(Database $db, Config $config): void
    {
        $defaults = self::defaultSettings();
        foreach ($defaults as $key => $val) {
            if ($config->get($key, null) === null) {
                $config->save($db, $key, $val, self::CONFIG_GROUP);
            }
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->delete('config', ['group_name' => self::CONFIG_GROUP]);
    }

    /** @return array<string, mixed> */
    private static function defaultSettings(): array
    {
        return [
            'plug_tlb_enable' => true,
            'plug_tlb_style' => 'auto',
            'plug_tlb_compact' => false,
            'plug_tlb_avatar' => true,
            'plug_tlb_greeting' => true,
            'plug_tlb_welcome' => 'Willkommen,',
            'plug_tlb_member' => true,
            'plug_tlb_show_register' => true,
            'plug_tlb_hide_header_actions' => true,
            'plug_tlb_force_all_themes' => false,
        ];
    }

    private static function renderStylesOnce(App $app): string
    {
        $id = spl_object_id($app);
        if (!empty(self::$stylesInjectedFor[$id])) {
            return '';
        }
        self::$stylesInjectedFor[$id] = true;

        return '<style id="mnc-tlb-styles">'
            . '.mnc-tlb{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 14px;padding:6px 14px;font-size:12px;line-height:1.25;position:relative;z-index:40;}'
            . '.mnc-tlb.is-auto{background:var(--mnc-nav-bg,#1b2e30);color:#f1f5f9;border-bottom:1px solid rgba(255,255,255,0.16);}'
            . '.mnc-tlb.is-dark{background:linear-gradient(180deg,#1d2430 0%,#141922 100%);color:#f1f5f9;border-bottom:1px solid rgba(255,255,255,0.14);}'
            . '.mnc-tlb.is-light{background:linear-gradient(180deg,#f8fafc 0%,#e9eef3 100%);color:#1e293b;border-bottom:1px solid var(--mnc-border,#cbd5e1);}'
            . '.mnc-tlb.is-primary{background:var(--mnc-header-bg,var(--mnc-primary,#0f6b70));color:#ffffff;border-bottom:1px solid rgba(0,0,0,0.2);}'
            . '.mnc-tlb-left,.mnc-tlb-right{display:flex;flex-wrap:wrap;align-items:center;gap:6px;}'
            . '.mnc-tlb-form-inline{display:inline-flex;margin:0;}'
            . '.mnc-tlb a.mnc-tlb-ico,.mnc-tlb button.mnc-tlb-ico{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:4px 9px;border-radius:6px;text-decoration:none;font:inherit;font-weight:700;font-size:11.5px;background:rgba(255,255,255,0.13);border:1px solid rgba(255,255,255,0.24);color:#f8fafc;cursor:pointer;transition:background .15s ease,border-color .15s ease,transform .12s ease;}'
            . '.mnc-tlb a.mnc-tlb-ico:hover,.mnc-tlb button.mnc-tlb-ico:hover{background:rgba(255,255,255,0.24);border-color:rgba(255,255,255,0.42);color:#ffffff;text-decoration:none;}'
            . '.mnc-tlb.is-light a.mnc-tlb-ico,.mnc-tlb.is-light button.mnc-tlb-ico{background:#ffffff;border-color:#cbd5e1;color:#1e293b;}'
            . '.mnc-tlb.is-light a.mnc-tlb-ico:hover,.mnc-tlb.is-light button.mnc-tlb-ico:hover{background:#f1f5f9;border-color:var(--mnc-primary,#0f6b70);color:var(--mnc-primary,#0f6b70);}'
            . '.mnc-tlb.is-compact a.mnc-tlb-ico,.mnc-tlb.is-compact button.mnc-tlb-ico{padding:4px 7px;}'
            . '.mnc-tlb.is-compact .mnc-tlb-lbl{display:none;}'
            . '.mnc-tlb-badge{display:inline-flex;align-items:center;justify-content:center;min-width:17px;height:17px;padding:0 5px;border-radius:999px;background:#ef4444;color:#ffffff;font-size:10px;font-weight:800;line-height:1;}'
            . '.mnc-tlb-greet{opacity:0.88;font-size:11.5px;}'
            . '.mnc-tlb-userpill{display:inline-flex;align-items:center;gap:7px;padding:2px 10px 2px 4px;border-radius:999px;background:rgba(255,255,255,0.94);border:1px solid rgba(255,255,255,0.55);color:#1e293b;text-decoration:none;font-size:12px;}'
            . '.mnc-tlb.is-light .mnc-tlb-userpill{background:#ffffff;border-color:#cbd5e1;}'
            . '.mnc-tlb-userpill.no-avatar{padding:3px 10px;}'
            . '.mnc-tlb-av{width:22px;height:22px;border-radius:50%;overflow:hidden;background:var(--mnc-primary,#0f6b70);color:#ffffff;font-weight:800;font-size:11px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;}'
            . '.mnc-tlb-av img{width:100%;height:100%;object-fit:cover;display:block;}'
            . '.mnc-tlb-login{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0;}'
            . '.mnc-tlb-inp{padding:4px 8px;border-radius:5px;border:1px solid rgba(255,255,255,0.28);background:rgba(255,255,255,0.95);color:#1e293b;font:inherit;font-size:11.5px;width:155px;}'
            . '.mnc-tlb.is-light .mnc-tlb-inp{border-color:#cbd5e1;background:#ffffff;}'
            . '.mnc-tlb-inp-pw{width:125px;}'
            . '.mnc-tlb-submit{padding:4px 12px;border-radius:5px;border:0;font:inherit;font-size:11.5px;font-weight:700;color:#ffffff;background:var(--mnc-primary,#0f6b70);cursor:pointer;}'
            . '.mnc-tlb-submit:hover{background:var(--mnc-primary-hover,#0a4e52);}'
            . '.mnc-tlb-mobhead{display:none;width:100%;align-items:center;justify-content:space-between;gap:8px;}'
            . '@media (max-width:680px){'
            . '.mnc-tlb.is-guest .mnc-tlb-mobhead{display:flex;}'
            . '.mnc-tlb.is-guest .mnc-tlb-login,.mnc-tlb.is-guest .mnc-tlb-right{display:none;width:100%;}'
            . '.mnc-tlb.is-guest.is-open .mnc-tlb-login,.mnc-tlb.is-guest.is-open .mnc-tlb-right{display:flex;}'
            . '.mnc-tlb.is-guest.is-open .mnc-tlb-inp,.mnc-tlb.is-guest.is-open .mnc-tlb-inp-pw{flex:1 1 130px;width:auto;}'
            . '}'
            . '.mnc-tlb-widget{display:flex;flex-direction:column;gap:8px;font-size:12.5px;}'
            . '.mnc-tlb-widget-user{display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:6px;background:var(--mnc-surface-alt,#f5f8f9);border:1px solid var(--mnc-border,#d4dfe3);}'
            . '.mnc-tlb-widget-links{display:grid;grid-template-columns:1fr 1fr;gap:5px;}'
            . '.mnc-tlb-widget-links a,.mnc-tlb-widget-links button{display:inline-flex;align-items:center;justify-content:center;gap:4px;padding:5px 7px;border-radius:5px;border:1px solid var(--mnc-border,#d4dfe3);background:var(--mnc-surface,#ffffff);color:var(--mnc-text,#1f292e);text-decoration:none;font:inherit;font-size:11.5px;font-weight:600;cursor:pointer;}'
            . '.mnc-tlb-widget-links a:hover,.mnc-tlb-widget-links button:hover{border-color:var(--mnc-primary,#0f6b70);color:var(--mnc-primary,#0f6b70);}'
            . '.mnc-tlb-widget-form{display:flex;flex-direction:column;gap:6px;margin:0;}'
            . '.mnc-tlb-widget-form input{width:100%;box-sizing:border-box;padding:5px 8px;border-radius:5px;border:1px solid var(--mnc-border,#cbd5e1);font:inherit;font-size:12px;}'
            . '.mnc-tlb-widget-foot{display:flex;justify-content:space-between;gap:6px;font-size:11.5px;}'
            . '</style>';
    }

    /**
     * Erzeugt den runden 22px-Avatar (echtes Benutzerbild, wenn vorhanden, sonst farbiger Initialen-Kreis).
     *
     * @param array<string, mixed> $user
     */
    private static function renderAvatarCircle(array $user): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $avatar = trim((string)($user['avatar_path'] ?? ''));
        $username = (string)($user['username'] ?? 'U');
        $initial = mb_strtoupper(mb_substr($username !== '' ? $username : 'U', 0, 1));

        if ($avatar !== '' && !str_contains($avatar, '..') && !preg_match('/^(javascript|data):/i', $avatar)) {
            $cleanPath = ltrim(str_replace('\\', '/', $avatar), '/');
            return '<span class="mnc-tlb-av"><img src="' . $e($cleanPath) . '" alt="' . $e($username) . '" loading="lazy"></span>';
        }
        return '<span class="mnc-tlb-av" aria-hidden="true">' . $e($initial) . '</span>';
    }

    private static function renderBar(App $app): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $cfg = $app->config();
        $user = $app->auth()->user();

        $style = $cfg->getString('plug_tlb_style', 'auto');
        if (!in_array($style, self::ALLOWED_STYLES, true)) {
            $style = 'auto';
        }
        $compact = $cfg->getBool('plug_tlb_compact', false);
        $showAvatar = $cfg->getBool('plug_tlb_avatar', true);
        $showGreeting = $cfg->getBool('plug_tlb_greeting', true);
        $welcome = trim($cfg->getString('plug_tlb_welcome', 'Willkommen,'));
        $showMembers = $cfg->getBool('plug_tlb_member', true);
        $showReg = $cfg->getBool('plug_tlb_show_register', true);
        $hideHeaderActions = $cfg->getBool('plug_tlb_hide_header_actions', true);

        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $classes = 'mnc-addon-tlb mnc-tlb is-' . $style . ($compact ? ' is-compact' : '') . ($user !== null ? ' is-member' : ' is-guest');

        $css = self::renderStylesOnce($app)
            . ($hideHeaderActions ? '<style id="mnc-tlb-hide-hdr">.mnc-classic-header-actions{display:none!important;}</style>' : '');

        if ($user !== null) {
            $uid = (int)$user['id'];
            $unread = 0;
            try {
                $unread = $app->pm()->countUnread($uid);
            } catch (\Throwable) {
                $unread = 0;
            }

            $badgeStyle = $unread > 0 ? '' : ' style="display:none;"';
            $badgeHtml = ' <span class="mnc-tlb-badge" data-mnc-pm-badge="' . $unread . '"' . $badgeStyle . '>' . $unread . '</span>';

            $membersBtn = $showMembers
                ? '<a class="mnc-tlb-ico" href="index.php?route=members" title="Mitgliederliste" aria-label="Mitglieder">'
                    . Icons::svg('users', 15) . '<span class="mnc-tlb-lbl">Mitglieder</span></a>'
                : '';

            $acpBtn = $app->auth()->can('acp.access')
                ? '<a class="mnc-tlb-ico" href="admin/index.php" target="_blank" rel="noopener" title="Administration (ACP)" aria-label="Administration">'
                    . Icons::svg('shield', 15) . '<span class="mnc-tlb-lbl">ACP</span></a>'
                : '';

            $avatarHtml = $showAvatar ? self::renderAvatarCircle($user) : '';
            $greetHtml = ($showGreeting && $welcome !== '')
                ? '<span class="mnc-tlb-greet">' . $e($welcome) . '</span>'
                : '';

            $userNameHtml = $app->statusColors()->renderUsername(
                (string)$user['username'],
                (string)$user['role_slug'],
                'body',
                'index.php?route=account',
                !empty($user['is_main_admin'])
            );

            return $css
                . '<div class="' . $classes . '" id="mncTopLoginBar" role="region" aria-label="Schnellzugriffs- und Login-Leiste">'
                . '<div class="mnc-tlb-left">'
                . '<form method="post" action="index.php?route=logout" class="mnc-tlb-form-inline">' . $csrf
                . '<button type="submit" class="mnc-tlb-ico" title="Abmelden" aria-label="Abmelden">'
                . Icons::svg('log-out', 15) . '<span class="mnc-tlb-lbl">Abmelden</span></button></form>'
                . $membersBtn
                . '<a class="mnc-tlb-ico" href="index.php?route=account" title="Persönlicher Bereich &amp; Profil" aria-label="Profil">'
                . Icons::svg('user', 15) . '<span class="mnc-tlb-lbl">Profil</span></a>'
                . '<a class="mnc-tlb-ico" href="index.php?route=pm" title="Private Nachrichten" aria-label="Private Nachrichten">'
                . Icons::svg('mail', 15) . '<span class="mnc-tlb-lbl">PN</span>' . $badgeHtml . '</a>'
                . $acpBtn
                . '</div>'
                . '<div class="mnc-tlb-right">'
                . $greetHtml
                . '<span class="mnc-tlb-userpill' . ($showAvatar ? '' : ' no-avatar') . '">'
                . $avatarHtml . $userNameHtml
                . '</span>'
                . '</div>'
                . '</div>';
        }

        $regBtn = $showReg
            ? '<a class="mnc-tlb-ico" href="index.php?route=register" title="Neu registrieren" aria-label="Registrieren">'
                . Icons::svg('plus', 14) . '<span class="mnc-tlb-lbl">Registrieren</span></a>'
            : '';

        $mobRegBtn = $showReg
            ? '<a class="mnc-tlb-ico" href="index.php?route=register">' . Icons::svg('plus', 14) . '<span>Registrieren</span></a>'
            : '';

        return $css
            . '<div class="' . $classes . '" id="mncTopLoginBar" role="region" aria-label="Anmeldeleiste">'
            . '<div class="mnc-tlb-mobhead">'
            . '<button type="button" class="mnc-tlb-ico" aria-expanded="false" onclick="var b=document.getElementById(\'mncTopLoginBar\');if(b){var o=b.classList.toggle(\'is-open\');this.setAttribute(\'aria-expanded\',o?\'true\':\'false\');}">'
            . Icons::svg('lock', 14) . '<span>Anmelden</span></button>'
            . $mobRegBtn
            . '</div>'
            . '<form method="post" action="index.php?route=login" class="mnc-tlb-login">'
            . $csrf
            . '<input type="hidden" name="remember_me" value="1">'
            . '<input class="mnc-tlb-inp" type="text" name="identifier" placeholder="Benutzername / E-Mail" aria-label="Benutzername oder E-Mail" autocomplete="username" required maxlength="100">'
            . '<input class="mnc-tlb-inp mnc-tlb-inp-pw" type="password" name="password" placeholder="Passwort" aria-label="Passwort" autocomplete="current-password" required maxlength="128">'
            . '<button type="submit" class="mnc-tlb-submit">Anmelden</button>'
            . '</form>'
            . '<div class="mnc-tlb-right">'
            . '<a class="mnc-tlb-ico" href="index.php?route=forgot-password" title="Passwort vergessen?" aria-label="Passwort vergessen?">'
            . Icons::svg('key', 14) . '<span class="mnc-tlb-lbl">Passwort?</span></a>'
            . $regBtn
            . '</div>'
            . '</div>';
    }

    private static function renderWidget(App $app): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $cfg = $app->config();
        $user = $app->auth()->user();
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $showAvatar = $cfg->getBool('plug_tlb_avatar', true);
        $showGreeting = $cfg->getBool('plug_tlb_greeting', true);
        $welcome = trim($cfg->getString('plug_tlb_welcome', 'Willkommen,'));
        $showMembers = $cfg->getBool('plug_tlb_member', true);
        $showReg = $cfg->getBool('plug_tlb_show_register', true);

        $css = self::renderStylesOnce($app);

        if ($user !== null) {
            $uid = (int)$user['id'];
            $unread = 0;
            try {
                $unread = $app->pm()->countUnread($uid);
            } catch (\Throwable) {
                $unread = 0;
            }
            $badge = $unread > 0 ? ' <span class="mnc-tlb-badge">' . $unread . '</span>' : '';
            $avatarHtml = $showAvatar ? self::renderAvatarCircle($user) : '';
            $nameHtml = $app->statusColors()->renderUsername(
                (string)$user['username'],
                (string)$user['role_slug'],
                'body',
                'index.php?route=account',
                !empty($user['is_main_admin'])
            );

            $membersLink = $showMembers
                ? '<a href="index.php?route=members">' . Icons::svg('users', 14) . ' Mitglieder</a>'
                : '';
            $acpLink = $app->auth()->can('acp.access')
                ? '<a href="admin/index.php" target="_blank" rel="noopener">' . Icons::svg('shield', 14) . ' ACP</a>'
                : '';

            return $css
                . '<div class="mnc-tlb-widget">'
                . '<div class="mnc-tlb-widget-user">'
                . $avatarHtml
                . '<div>' . ($showGreeting && $welcome !== '' ? '<div class="mnc-muted" style="font-size:11px;">' . $e($welcome) . '</div>' : '')
                . '<div>' . $nameHtml . '</div></div>'
                . '</div>'
                . '<div class="mnc-tlb-widget-links">'
                . '<a href="index.php?route=account">' . Icons::svg('user', 14) . ' Profil</a>'
                . '<a href="index.php?route=pm">' . Icons::svg('mail', 14) . ' PN' . $badge . '</a>'
                . $membersLink
                . $acpLink
                . '</div>'
                . '<form method="post" action="index.php?route=logout" style="margin:0;">' . $csrf
                . '<button type="submit" class="mnc-btn mnc-btn-sm" style="width:100%;display:inline-flex;align-items:center;justify-content:center;gap:5px;">'
                . Icons::svg('log-out', 14) . ' Abmelden</button></form>'
                . '</div>';
        }

        $regHtml = $showReg
            ? '<a href="index.php?route=register">' . Icons::svg('plus', 13) . ' Registrieren</a>'
            : '';

        return $css
            . '<div class="mnc-tlb-widget">'
            . '<form method="post" action="index.php?route=login" class="mnc-tlb-widget-form">'
            . $csrf
            . '<input type="hidden" name="remember_me" value="1">'
            . '<input type="text" name="identifier" placeholder="Benutzername / E-Mail" autocomplete="username" required maxlength="100">'
            . '<input type="password" name="password" placeholder="Passwort" autocomplete="current-password" required maxlength="128">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" style="width:100%;">Anmelden</button>'
            . '</form>'
            . '<div class="mnc-tlb-widget-foot">'
            . '<a href="index.php?route=forgot-password">' . Icons::svg('key', 13) . ' Passwort?</a>'
            . $regHtml
            . '</div>'
            . '</div>';
    }

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $cfg = $app->config();
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        if ($request->isPost()) {
            $action = $request->postString('tlb_action', 'save');
            if ($action === 'reset') {
                foreach (self::defaultSettings() as $k => $v) {
                    $cfg->save($db, $k, $v, self::CONFIG_GROUP);
                }
                Session::flash('success', 'Die Einstellungen der Top-Login-Leiste wurden auf die Standardwerte zurückgesetzt.');
                return Response::redirect('index.php?route=top-login-bar');
            }

            $style = $request->postString('plug_tlb_style', 'auto');
            if (!in_array($style, self::ALLOWED_STYLES, true)) {
                $style = 'auto';
            }

            $cfg->save($db, 'plug_tlb_enable', $request->postBool('plug_tlb_enable'), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_style', $style, self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_compact', $request->postBool('plug_tlb_compact'), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_avatar', $request->postBool('plug_tlb_avatar'), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_greeting', $request->postBool('plug_tlb_greeting'), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_welcome', mb_substr(trim($request->postString('plug_tlb_welcome', 'Willkommen,')), 0, 60), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_member', $request->postBool('plug_tlb_member'), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_show_register', $request->postBool('plug_tlb_show_register'), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_hide_header_actions', $request->postBool('plug_tlb_hide_header_actions'), self::CONFIG_GROUP);
            $cfg->save($db, 'plug_tlb_force_all_themes', $request->postBool('plug_tlb_force_all_themes'), self::CONFIG_GROUP);

            Session::flash('success', 'Einstellungen der Top-Login-Leiste wurden gespeichert.');
            return Response::redirect('index.php?route=top-login-bar');
        }

        $enable = $cfg->getBool('plug_tlb_enable', true);
        $style = $cfg->getString('plug_tlb_style', 'auto');
        if (!in_array($style, self::ALLOWED_STYLES, true)) {
            $style = 'auto';
        }
        $compact = $cfg->getBool('plug_tlb_compact', false);
        $avatar = $cfg->getBool('plug_tlb_avatar', true);
        $greeting = $cfg->getBool('plug_tlb_greeting', true);
        $welcome = $cfg->getString('plug_tlb_welcome', 'Willkommen,');
        $member = $cfg->getBool('plug_tlb_member', true);
        $showReg = $cfg->getBool('plug_tlb_show_register', true);
        $hideHeader = $cfg->getBool('plug_tlb_hide_header_actions', true);
        $forceAll = $cfg->getBool('plug_tlb_force_all_themes', false);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $html = '<div class="mnc-acp-page-head">'
            . '<h1>' . Icons::svg('lock', 18) . ' AddOn: Top-Login-Leiste</h1>'
            . '<p class="mnc-muted">Konfiguration der Top-Login- &amp; Schnellzugriffsleiste über dem Portal-Header sowie des Seitenbox-Widgets <code>top_login_box</code>.</p>'
            . '</div>'
            . '<section class="mnc-card" style="padding:0;max-width:960px;">'
            . '<h2 style="margin:0;">' . Icons::svg('lock', 16) . ' Top-Login-Leiste – Einstellungen</h2>'
            . '<form method="post" action="index.php?route=top-login-bar" style="margin:0;">'
            . $csrf
            . '<div class="mnc-edit-table">'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Top-Login-Leiste aktiv</strong><div class="mnc-muted">Blendet die Leiste über dem Portal-Header ein (Hook <code>layout.before_header</code>)</div></div>'
            . '<div class="mnc-edit-ctrl"><label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_enable" value="1"' . ($enable ? ' checked' : '') . '><span>Aktiviert (zusätzlich auch als Seitenbox-Widget „Schnell-Login“ verfügbar)</span></label></div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Farbstil / Theme-Modus</strong><div class="mnc-muted">„Automatisch“ übernimmt die Farben aller 11 Standardstyles</div></div>'
            . '<div class="mnc-edit-ctrl"><select name="plug_tlb_style" style="max-width:300px;">'
            . '<option value="auto"' . ($style === 'auto' ? ' selected' : '') . '>Automatisch (passend zum aktiven Design)</option>'
            . '<option value="dark"' . ($style === 'dark' ? ' selected' : '') . '>Modern Dunkel</option>'
            . '<option value="light"' . ($style === 'light' ? ' selected' : '') . '>Modern Hell</option>'
            . '<option value="primary"' . ($style === 'primary' ? ' selected' : '') . '>Theme-Akzentfarbe</option>'
            . '</select></div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Button-Darstellung</strong><div class="mnc-muted">Wähle zwischen Icon + Text oder platzsparenden Kompakt-Icons mit Tooltip</div></div>'
            . '<div class="mnc-edit-ctrl"><label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_compact" value="1"' . ($compact ? ' checked' : '') . '><span>Kompakt-Modus (nur 3D-Glanz-Icons + Tooltip statt Textbeschriftung)</span></label></div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Darstellungs-Optionen</strong><div class="mnc-muted">Alle Elemente der Leiste einzeln an- und abschaltbar</div></div>'
            . '<div class="mnc-edit-ctrl" style="display:flex;flex-direction:column;gap:7px;">'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_avatar" value="1"' . ($avatar ? ' checked' : '') . '><span>Avatar / Initialen-Kreis anzeigen</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_greeting" value="1"' . ($greeting ? ' checked' : '') . '><span>Begrüßung vor dem Benutzernamen anzeigen</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_member" value="1"' . ($member ? ' checked' : '') . '><span>Mitgliederliste-Button anzeigen</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_show_register" value="1"' . ($showReg ? ' checked' : '') . '><span>Registrieren-Link für Gäste anzeigen</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_hide_header_actions" value="1"' . ($hideHeader ? ' checked' : '') . '><span>Doppelte Anmelde-/Profil-Links im Standard-Header ausblenden</span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="plug_tlb_force_all_themes" value="1"' . ($forceAll ? ' checked' : '') . '><span>Auch in Themes mit eigener Login-Leiste (z. B. MyNextGaming V3) erzwingen</span></label>'
            . '</div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Begrüßungstext</strong><div class="mnc-muted">Wird eingeloggten Mitgliedern vor dem Benutzernamen angezeigt</div></div>'
            . '<div class="mnc-edit-ctrl"><input type="text" name="plug_tlb_welcome" value="' . $e($welcome) . '" maxlength="60" style="max-width:260px;"></div>'
            . '</div>'
            . '</div>'
            . '<div class="mnc-edit-footbar" style="display:flex;gap:8px;justify-content:center;">'
            . '<button type="submit" name="tlb_action" value="save" class="mnc-btn mnc-btn-primary">Speichern</button>'
            . '<button type="submit" name="tlb_action" value="reset" class="mnc-btn">Zurücksetzen</button>'
            . '</div>'
            . '</form>'
            . '</section>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Top-Login-Leiste',
            'content' => $html,
        ]));
    }
}
