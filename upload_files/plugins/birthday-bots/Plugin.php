<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\BirthdayBots;

require_once __DIR__ . '/Zodiac.php';
require_once __DIR__ . '/BotService.php';
require_once __DIR__ . '/BotAdminRenderer.php';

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
 * 1-Klick-AddOn #21: Geburtstagskalender & Bots 2.0 (100 % Clean-Room, 0 Core-Patches).
 * - Frontend-Geburtstagskalender (?route=birthdays) mit Sternzeichen-SVG-Icons, Monats- & User-Suche
 * - Seitenbox-Widget „Geburtstage“ (birthday_calendar_box) mit Sternzeichen-Icons & Link auf ?route=birthdays
 * - Profil-Tab „Sternzeichen“ im Mitgliederprofil
 * - Birthday Bot (Forum, PGB, PN, E-Mail), Welcome Bot (Forum, PN) & Online Bot (Präsenz & Blacklist-Verwarnung)
 */
final class Plugin implements PluginInterface
{
    private ?App $currentApp = null;

    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.birthday_bots', 'Geburtstagskalender & Bots verwalten');
        // 1:1 wie auf mynextgaming.de direkt in der ACP-Gruppe „Benutzer“ einhängen (0 Core-Patches)
        $manager->registerAdminMenu('users', 'birthday-bots&tab=birthday', 'Birthday Bot', 'gift', 'plugin.birthday_bots', 90);
        $manager->registerAdminMenu('users', 'birthday-bots&tab=online', 'Online Bot', 'activity', 'plugin.birthday_bots', 91);
        $manager->registerAdminMenu('users', 'birthday-bots&tab=welcome', 'Welcome Bot', 'user-plus', 'plugin.birthday_bots', 92);

        $manager->frontendRouter()->add('birthdays', fn(Request $r, App $app): Response => $this->handleFrontend($r, $app), ['GET']);
        $manager->adminRouter()->add('birthday-bots', static fn(Request $r, AdminApp $admin): Response => BotAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.birthday_bots');

        // Seitenbox-Widget „Geburtstage“ (mit Sternzeichen & Link zu ?route=birthdays)
        $manager->registerWidget('birthday_calendar_box', 'Geburtstage', function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a href="index.php?route=birthdays">Alle Geburtstage &raquo;</a>';
            }
            $this->currentApp = $app;
            return $this->renderSidebarWidget($app, $zone);
        }, 'left');

        // Profil-Tab „Sternzeichen“
        $manager->registerProfileTab('zodiac', 'Sternzeichen', static function (array $profileUser, App $app): string {
            $e = static fn(mixed $v): string => Security::escape($v);
            $raw = trim((string)($profileUser['birthday'] ?? ''));
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m) !== 1 || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                return '<p class="mnc-muted">Dieses Mitglied hat kein Geburtsdatum hinterlegt.</p>';
            }
            $by = (int)$m[1];
            $bm = (int)$m[2];
            $bd = (int)$m[3];
            $z = Zodiac::forDate($bm, $bd);
            $curY = (int)date('Y');
            $age = max(0, $curY - $by - (($bm > (int)date('n') || ($bm === (int)date('n') && $bd > (int)date('j'))) ? 1 : 0));
            return '<div style="display:flex;align-items:center;gap:14px;padding:10px 4px;">'
                . Zodiac::iconSvg((string)$z['slug'], 44)
                . '<div><div style="font-size:15px;font-weight:800;">' . $e($z['name']) . ' <span class="mnc-muted" style="font-size:12px;font-weight:500;">(' . $e($z['range']) . ')</span></div>'
                . '<div style="margin-top:3px;font-size:12.5px;">Geboren am <strong>' . sprintf('%d.%d.%d', $bd, $bm, $by) . '</strong> &middot; Alter: <strong>' . $age . ' Jahre</strong> &middot; Element: <strong>' . $e($z['element']) . '</strong></div>'
                . '<div style="margin-top:5px;"><a href="index.php?route=birthdays&amp;zodiac=' . $e($z['slug']) . '">Alle Mitglieder mit Sternzeichen ' . $e($z['name']) . ' anzeigen &raquo;</a></div>'
                . '</div></div>';
        }, 'star');

        // Welcome Bot automatisch bei neuer Registrierung (wenn sofort aktiv) oder Aktivierung
        $manager->events()->listen('auth.registered', function (mixed $payload): void {
            if (!is_array($payload) || empty($payload['id'])) {
                return;
            }
            try {
                $app = $this->currentApp instanceof App
                    ? $this->currentApp
                    : (is_file(MNC_CONFIG . '/config.php') ? App::bootFromConfig(MNC_CONFIG . '/config.php') : null);
                if (!$app instanceof App) {
                    return;
                }
                $uid = (int)$payload['id'];
                $status = (int)($app->db()->fetchValue('SELECT status FROM ' . $app->db()->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) ?? 0);
                if ($status === 1) {
                    BotService::triggerWelcomeBot($app, $uid, (string)($payload['username'] ?? ''));
                }
            } catch (\Throwable) {
                // Niemals Registrierung abbrechen
            }
        });

        $manager->events()->listen('auth.activated', function (mixed $payload): void {
            if (!is_array($payload) || empty($payload['id'])) {
                return;
            }
            try {
                $app = $this->currentApp instanceof App
                    ? $this->currentApp
                    : (is_file(MNC_CONFIG . '/config.php') ? App::bootFromConfig(MNC_CONFIG . '/config.php') : null);
                if (!$app instanceof App) {
                    return;
                }
                BotService::triggerWelcomeBot($app, (int)$payload['id'], (string)($payload['username'] ?? ''));
            } catch (\Throwable) {
                // Niemals Aktivierung abbrechen
            }
        });

        // Pseudo-Cron (Online-Bot-Heartbeat & 1×/Tag Birthday Bot) leichtgewichtig beim Seitenaufruf
        $manager->events()->listen('layout.before_header', function (string $html): string {
            if ($this->currentApp instanceof App) {
                BotService::tickOnRequest($this->currentApp);
            }
            return $html;
        }, 40);
    }

    public function install(Database $db, Config $config): void
    {
        BotService::ensureSchema($db);
        if ($config->get(BotService::CONFIG_KEY, null) === null) {
            BotService::saveConfig($db, $config, BotService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table(BotService::TABLE_LOGS));
    }

    // =========================================================================
    // SEITENBOX-WIDGET „GEBURTSTAGE“ (1:1 MIT STERNZEICHEN & LINK)
    // =========================================================================

    private function renderSidebarWidget(App $app, string $zone): string
    {
        $cfg = BotService::getConfig($app->config());
        $days = max(0, min(60, (int)($cfg['birthday_nav_days'] ?? 7)));
        $rows = BotService::upcomingWithinDays($app->db(), $days, 12);

        $today = [];
        $soon = [];
        foreach ($rows as $b) {
            if (!empty($b['is_today'])) {
                $today[] = $b;
            } else {
                $soon[] = $b;
            }
        }

        $renderName = static fn(array $b): string => $app->statusColors()->renderUsername(
            (string)$b['username'],
            (string)$b['role_slug'],
            $zone,
            'index.php?route=profile&id=' . (int)$b['id'],
            !empty($b['is_main_admin'])
        );

        $html = '<div class="mnc-bday-box">';
        if ($today !== []) {
            $html .= '<div style="font-weight:700;margin-bottom:3px;color:var(--mnc-primary,#147a42);">Wir gratulieren heute:</div>';
            foreach ($today as $b) {
                $html .= '<div style="display:flex;align-items:center;gap:4px;line-height:1.5;">'
                    . Zodiac::iconSvg((string)$b['zodiac']['slug'], 15)
                    . '<span>' . $renderName($b) . ' <strong>(' . (int)$b['next_age'] . ')</strong></span></div>';
            }
            if ($soon !== []) {
                $html .= '<div class="mnc-muted" style="font-size:0.76rem;margin-top:6px;padding-top:4px;border-top:1px dotted var(--mnc-border);">Demnächst:</div>';
                foreach ($soon as $b) {
                    $html .= '<div style="display:flex;justify-content:space-between;align-items:center;gap:4px;line-height:1.45;">'
                        . '<span style="display:inline-flex;align-items:center;gap:3px;min-width:0;">'
                        . Zodiac::iconSvg((string)$b['zodiac']['slug'], 14) . $renderName($b) . '</span>'
                        . '<span class="mnc-muted" style="font-size:0.75rem;white-space:nowrap;">'
                        . sprintf('%02d.%02d.', (int)$b['birth_day'], (int)$b['birth_month']) . ' (' . (int)$b['next_age'] . ')</span></div>';
                }
            }
        } elseif ($soon !== []) {
            $html .= '<div style="font-weight:700;margin-bottom:3px;">Nächste ' . $days . ' Tage:</div>';
            foreach ($soon as $b) {
                $html .= '<div style="display:flex;justify-content:space-between;align-items:center;gap:4px;line-height:1.45;">'
                    . '<span style="display:inline-flex;align-items:center;gap:3px;min-width:0;">'
                    . Zodiac::iconSvg((string)$b['zodiac']['slug'], 14) . $renderName($b) . '</span>'
                    . '<span class="mnc-muted" style="font-size:0.75rem;white-space:nowrap;">'
                    . sprintf('%02d.%02d.', (int)$b['birth_day'], (int)$b['birth_month']) . ' (' . (int)$b['next_age'] . ')</span></div>';
            }
        } else {
            $html .= '<p class="mnc-muted" style="margin:0;font-size:0.82rem;">Keine Geburtstage in den nächsten ' . $days . ' Tagen!</p>';
        }

        $html .= '<div style="text-align:center;margin-top:7px;font-size:0.78rem;font-weight:700;">'
            . '<a href="index.php?route=birthdays">Alle Geburtstage &raquo;</a></div></div>';
        return $html;
    }

    // =========================================================================
    // FRONTEND-GEBURTSTAGSKALENDER (?route=birthdays) – 1:1 MIT STERNZEICHEN
    // =========================================================================

    private function handleFrontend(Request $request, App $app): Response
    {
        $this->currentApp = $app;
        $db = $app->db();
        BotService::ensureSchema($db);
        $e = static fn(mixed $v): string => Security::escape($v);

        $mode = strtolower(trim($request->getString('mode', 'all')));
        if (!in_array($mode, ['all', 'month', 'today'], true)) {
            $mode = 'all';
        }
        $month = max(0, min(12, $request->getInt('month', 0)));
        if ($mode === 'month' && $month === 0) {
            $month = (int)date('n');
        }
        $search = trim($request->getString('user', ''));
        $zodiacFilter = strtolower(trim($request->getString('zodiac', '')));
        if ($zodiacFilter !== '' && !isset(Zodiac::SIGNS[$zodiacFilter])) {
            $zodiacFilter = '';
        }

        $allBirthdays = BotService::listBirthdays($db, 'all');
        $items = BotService::listBirthdays($db, $mode, $month, $search, $zodiacFilter);
        $months = Zodiac::monthNames();
        $curYear = (int)date('Y');

        $heading = match (true) {
            $mode === 'today' => 'Heute Geburtstag (' . date('d.m.Y') . ')',
            $month >= 1 && $month <= 12 => 'Geburtstage im ' . $months[$month] . ' ' . $curYear,
            $zodiacFilter !== '' => 'Geburtstage – Sternzeichen ' . Zodiac::SIGNS[$zodiacFilter]['name'],
            $search !== '' => 'Geburtstagssuche: ' . $search,
            default => 'Alle Geburtstage im Jahr ' . $curYear,
        };

        // Monats-Dropdown
        $monthOpts = '<option value="0">— Alle Monate —</option>';
        foreach ($months as $mi => $ml) {
            $monthOpts .= '<option value="' . $mi . '"' . ($mi === $month ? ' selected' : '') . '>' . $e($ml) . '</option>';
        }

        // User-Dropdown (1:1 wie auf mynextgaming.de)
        $userOpts = '<option value="">— User auswählen —</option>';
        foreach ($allBirthdays as $ab) {
            $un = (string)$ab['username'];
            $userOpts .= '<option value="' . $e($un) . '"' . ($search !== '' && strcasecmp($search, $un) === 0 ? ' selected' : '') . '>' . $e($un) . '</option>';
        }

        // Sternzeichen-Schnellfilter
        $zodPills = '<div class="mnc-bday-zstrip">'
            . '<a class="mnc-bday-zpill' . ($zodiacFilter === '' ? ' is-active' : '') . '" href="index.php?route=birthdays&amp;mode=' . $e($mode) . ($month > 0 ? '&amp;month=' . $month : '') . '">Alle Sternzeichen</a>';
        foreach (Zodiac::SIGNS as $zSlug => $zMeta) {
            $zodPills .= '<a class="mnc-bday-zpill' . ($zodiacFilter === $zSlug ? ' is-active' : '') . '" href="index.php?route=birthdays&amp;zodiac=' . $e($zSlug) . '">'
                . Zodiac::iconSvg($zSlug, 16) . '<span>' . $e($zMeta['name']) . '</span></a>';
        }
        $zodPills .= '</div>';

        // 1:1 Geburtstags-Karten / Tabellenzeilen (Usernick, Geboren, Alter, Sternzeichen + Zeitraum)
        $listHtml = '';
        foreach ($items as $b) {
            $z = $b['zodiac'];
            $who = $app->statusColors()->renderUsername(
                (string)$b['username'],
                (string)$b['role_slug'],
                'body',
                'index.php?route=profile&id=' . (int)$b['id'],
                !empty($b['is_main_admin'])
            );
            $ageSentence = !empty($b['is_today'])
                ? '<strong style="color:#15803d;">' . $e($b['username']) . ' wird heute ' . (int)$b['next_age'] . ' Jahre alt!</strong>'
                : ($e($b['username']) . ' wird am <strong>' . $e($b['next_date_label']) . '</strong> &ndash; <strong>' . (int)$b['next_age'] . ' Jahre</strong> alt');

            $avPath = trim((string)($b['avatar_path'] ?? ''));
            $initial = mb_strtoupper(mb_substr((string)$b['username'], 0, 1));
            $profUrl = 'index.php?route=profile&amp;id=' . (int)$b['id'];
            if ($avPath !== '') {
                $avHtml = '<a href="' . $profUrl . '" class="mnc-bday-avlink" title="Profil von ' . $e($b['username']) . '">'
                    . '<img class="mnc-bday-av" src="' . $e($avPath) . '" alt="Avatar von ' . $e($b['username']) . '" loading="lazy">'
                    . '</a>';
            } else {
                $avHtml = '<a href="' . $profUrl . '" class="mnc-bday-avlink" title="Profil von ' . $e($b['username']) . '">'
                    . '<span class="mnc-bday-av is-empty" aria-hidden="true">'
                    . '<svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'
                    . '<circle cx="12" cy="8.5" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>'
                    . '<em>' . $e($initial) . '</em></span></a>';
            }

            $listHtml .= '<div class="mnc-bday-entry' . (!empty($b['is_today']) ? ' is-today' : '') . '">'
                . '<div class="mnc-bday-cardrow">'
                . '<div class="mnc-bday-avcol">' . $avHtml . '</div>'
                . '<div class="mnc-bday-grid">'
                . '<div class="mnc-bday-k">Usernick:</div><div class="mnc-bday-v">' . $who . (!empty($b['is_today']) ? ' <span class="mnc-bday-today-pill">Heute Geburtstag!</span>' : '') . '</div>'
                . '<div class="mnc-bday-k">Geboren:</div><div class="mnc-bday-v">' . $e($b['born_label']) . '</div>'
                . '<div class="mnc-bday-k">Alter:</div><div class="mnc-bday-v">' . $ageSentence . '</div>'
                . '<div class="mnc-bday-k">Sternzeichen:</div><div class="mnc-bday-v mnc-bday-zod">'
                . Zodiac::iconSvg((string)$z['slug'], 20)
                . ' <a href="index.php?route=birthdays&amp;zodiac=' . $e($z['slug']) . '"><strong>' . $e($z['name']) . '</strong></a>'
                . ' <span class="mnc-muted">(' . $e($z['range']) . ')</span></div>'
                . '</div></div></div>';
        }
        if ($listHtml === '') {
            $listHtml = '<div class="mnc-bday-empty">Keine passenden Geburtstage gefunden.</div>';
        }

        $html = self::frontendCss()
            . '<section class="mnc-card mnc-bday-shell" style="padding:0;overflow:hidden;">'
            . '<div class="mnc-bday-hero">'
            . '<div><div class="mnc-bday-kicker">' . $e($app->config()->getString('site_name', 'MyNextCMS')) . ' &bull; Community</div>'
            . '<h1 class="mnc-bday-title">Geburtstags Kalender</h1></div>'
            . '<span class="mnc-bday-cnt">Anzahl User: ' . count($items) . '</span>'
            . '</div>'
            . '<div class="mnc-bday-tabs">'
            . '<a class="mnc-bday-tab' . ($mode === 'all' && $month === 0 && $search === '' && $zodiacFilter === '' ? ' is-active' : '') . '" href="index.php?route=birthdays&amp;mode=all">Alle Geburtstage</a>'
            . '<a class="mnc-bday-tab' . ($mode === 'month' ? ' is-active' : '') . '" href="index.php?route=birthdays&amp;mode=month&amp;month=' . (int)date('n') . '">Geburtstag diesen Monat</a>'
            . '<a class="mnc-bday-tab' . ($mode === 'today' ? ' is-active' : '') . '" href="index.php?route=birthdays&amp;mode=today">Heute Geburtstag</a>'
            . ($app->auth()->can('plugin.birthday_bots') || $app->auth()->can('acp.access')
                ? '<a class="mnc-bday-tab" href="admin/index.php?route=birthday-bots" style="margin-left:auto;">Bot-ACP</a>'
                : '')
            . '</div>'
            . '<div class="mnc-bday-filters">'
            . '<form method="get" action="index.php" class="mnc-bday-fbox">'
            . '<input type="hidden" name="route" value="birthdays"><input type="hidden" name="mode" value="month">'
            . '<label><strong>Monat auswählen</strong><small>Wählen Sie einen Monat aus, dessen Geburtstage angezeigt werden sollen.</small>'
            . '<select name="month" onchange="this.form.submit()">' . $monthOpts . '</select></label>'
            . '</form>'
            . '<form method="get" action="index.php" class="mnc-bday-fbox">'
            . '<input type="hidden" name="route" value="birthdays"><input type="hidden" name="mode" value="all">'
            . '<label><strong>User suchen</strong><small>Wählen Sie einen User aus, dessen Geburtstag Sie wissen möchten.</small>'
            . '<select name="user" onchange="this.form.submit()">' . $userOpts . '</select></label>'
            . '</form>'
            . '</div>'
            . $zodPills
            . '<div class="mnc-bday-subhead"><span>' . $e($heading) . '</span><span>Anzahl User: ' . count($items) . '</span></div>'
            . '<div class="mnc-bday-list">' . $listHtml . '</div>'
            . '</section>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Geburtstags Kalender',
            'content' => $html,
        ]));
    }

    private static function frontendCss(): string
    {
        return '<style>'
            . '.mnc-bday-hero{background:linear-gradient(135deg,#1b4f2a 0%,#14532d 100%);border-bottom:2px solid #2f9649;padding:13px 18px;color:#fff;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}'
            . '.mnc-bday-kicker{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#bbf7d0;font-weight:700;}'
            . '.mnc-bday-title{margin:2px 0 0;font-size:18px;font-weight:800;color:#fff;}'
            . '.mnc-bday-cnt{padding:4px 11px;border-radius:999px;background:rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.25);font-size:11.5px;font-weight:700;color:#ecfdf5;}'
            . '.mnc-bday-tabs{display:flex;gap:6px;flex-wrap:wrap;padding:10px 14px;background:var(--mnc-surface-alt,#f5f9f6);border-bottom:1px solid var(--mnc-border,#dbe5df);}'
            . '.mnc-bday-tab{padding:5px 12px;border-radius:6px;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);color:var(--mnc-text,#1e293b);text-decoration:none;font-size:12px;font-weight:700;}'
            . '.mnc-bday-tab.is-active{background:#166534;border-color:#14532d;color:#fff;}'
            . '.mnc-bday-filters{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:11px 14px;border-bottom:1px solid var(--mnc-border,#dbe5df);background:var(--mnc-surface,#fff);}'
            . '@media(max-width:680px){.mnc-bday-filters{grid-template-columns:1fr;}}'
            . '.mnc-bday-fbox label{display:flex;flex-direction:column;gap:4px;font-size:12px;}'
            . '.mnc-bday-fbox small{font-size:11px;color:var(--mnc-muted,#64748b);}'
            . '.mnc-bday-fbox select{padding:6px 8px;border:1px solid var(--mnc-border,#cbd5e1);border-radius:5px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);font-size:12px;}'
            . '.mnc-bday-zstrip{display:flex;flex-wrap:wrap;gap:5px;padding:9px 14px;border-bottom:1px solid var(--mnc-border,#dbe5df);background:var(--mnc-surface-alt,#f8faf9);}'
            . '.mnc-bday-zpill{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:999px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#fff);color:var(--mnc-text,#1e293b);text-decoration:none;font-size:11px;font-weight:600;}'
            . '.mnc-bday-zpill.is-active{background:#166534;border-color:#14532d;color:#fff;}'
            . '.mnc-bday-subhead{display:flex;justify-content:space-between;align-items:center;padding:8px 14px;background:rgba(20,122,66,.09);border-bottom:1px solid var(--mnc-border,#dbe5df);font-weight:800;font-size:12.5px;color:#14532d;}'
            . '.mnc-bday-list{display:flex;flex-direction:column;}'
            . '.mnc-bday-entry{padding:10px 14px;border-bottom:1px solid var(--mnc-border,#e5ece7);background:var(--mnc-surface,#fff);}'
            . '.mnc-bday-entry:nth-child(even){background:var(--mnc-surface-alt,#f9fbfa);}'
            . '.mnc-bday-entry.is-today{background:rgba(22,163,74,.08);border-left:3px solid #16a34a;}'
            . '.mnc-bday-cardrow{display:grid;grid-template-columns:108px minmax(0,1fr);gap:14px;align-items:center;}'
            . '@media(max-width:540px){.mnc-bday-cardrow{grid-template-columns:1fr;gap:8px;}}'
            . '.mnc-bday-avcol{display:flex;align-items:center;justify-content:center;}'
            . '.mnc-bday-avlink{display:inline-flex;text-decoration:none;}'
            . '.mnc-bday-av{width:85px;height:85px;max-width:85px;max-height:85px;object-fit:contain;border-radius:8px;border:1px solid var(--mnc-border,#d5e2d9);background:var(--mnc-surface,#fff);padding:2px;box-sizing:border-box;display:block;}'
            . '.mnc-bday-av.is-empty{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;background:linear-gradient(135deg,#f0f7f2,#e4efe7);color:#4b6b57;font-style:normal;}'
            . '.mnc-bday-av.is-empty em{font-style:normal;font-size:11px;font-weight:800;line-height:1;color:#14532d;}'
            . '.mnc-bday-grid{display:grid;grid-template-columns:110px minmax(0,1fr);gap:4px 12px;font-size:12.5px;align-items:center;}'
            . '.mnc-bday-k{font-weight:700;color:var(--mnc-muted,#475569);}'
            . '.mnc-bday-v{color:var(--mnc-text,#1e293b);}'
            . '.mnc-bday-zod{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}'
            . '.mnc-bday-today-pill{display:inline-block;margin-left:6px;padding:1px 7px;border-radius:999px;background:#16a34a;color:#fff;font-size:10.5px;font-weight:700;}'
            . '.mnc-bday-empty{padding:22px;text-align:center;color:var(--mnc-muted,#64748b);}'
            . '</style>';
    }
}
