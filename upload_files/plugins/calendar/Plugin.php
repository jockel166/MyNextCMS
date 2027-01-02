<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Calendar;

require_once __DIR__ . '/CalendarService.php';

use MyNextCMS\Controllers\CommunityExtraController;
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
use MyNextCMS\Services\Pagination;

/**
 * 1-Klick-AddOn #7: Event- & Terminkalender 2.0 – 100 % Original-Umfang, 0 Core-Patches.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('calendar.manage', 'Eventkalender & Termine verwalten');
        $manager->registerAdminMenuGroup('calendar', 'Eventkalender', 'calendar', 120);
        $manager->registerAdminMenu('calendar', 'calendar-admin', 'Termine verwalten', 'calendar', 'calendar.manage', 10);
        $manager->registerAdminMenu('calendar', 'calendar-admin&tab=pending', 'Freischaltung', 'check-circle', 'calendar.manage', 20);
        $manager->registerAdminMenu('calendar', 'calendar-admin&tab=config', 'Konfiguration', 'settings', 'calendar.manage', 30);

        $manager->frontendRouter()->add('calendar', fn(Request $r, App $app): Response => $this->handleFrontend($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('calendar-rsvp', fn(Request $r, App $app): Response => $this->handleLegacyRsvp($r, $app), ['POST']);
        $manager->adminRouter()->add('calendar-admin', fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin), ['GET', 'POST'], 'calendar.manage');

        $manager->registerWidget('calendar_upcoming_box', 'Kalender', function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '<a class="mnc-btn mnc-btn-sm" href="index.php?route=calendar">Zum Eventkalender</a>';
            }
            return $this->renderSidebarWidget($app, $zone);
        }, 'right');

        $manager->events()->listen('layout.before_header', static function (string $html): string {
            return $html . self::frontendCss();
        }, 26);
    }

    public function install(Database $db, Config $config): void
    {
        CalendarService::ensureSchema($db);
        $config->save($db, 'plug_calendar_enabled', true, CalendarService::CONFIG_GROUP);
        if ($config->get(CalendarService::CONFIG_KEY, null) === null) {
            CalendarService::saveConfig($db, $config, CalendarService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $config->save($db, 'plug_calendar_enabled', false, CalendarService::CONFIG_GROUP);
    }

    // =========================================================================
    // 1. SEITENBOX-WIDGET „KALENDER“ (INTERAKTIVER MINI-MONATSKALENDER)
    // =========================================================================

    private function renderSidebarWidget(App $app, string $zone): string
    {
        $db = $app->db();
        CalendarService::ensureSchema($db);
        $cfg = CalendarService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $now = time();
        $curMonth = (int)date('n', $now);
        $curYear = (int)date('Y', $now);
        $curYm = sprintf('%04d-%02d', $curYear, $curMonth);

        // Monats-/Jahreswechsel automatisch erkennen (auch bei 30-Tage-Sessions & Legacy-Sessions ohne Basis-Monat)
        if ((string)Session::get('_mnc_cal_base_ym', '') !== $curYm) {
            Session::remove('_mnc_cal_month');
            Session::remove('_mnc_cal_year');
            Session::set('_mnc_cal_base_ym', $curYm);
        }

        $month = $curMonth;
        $year = $curYear;
        $explicitNav = false;

        if (isset($_GET['cal_month']) && (int)$_GET['cal_month'] >= 1 && (int)$_GET['cal_month'] <= 12) {
            $month = (int)$_GET['cal_month'];
            $explicitNav = true;
        } elseif ((int)Session::get('_mnc_cal_month', 0) >= 1 && (int)Session::get('_mnc_cal_month', 0) <= 12) {
            $month = (int)Session::get('_mnc_cal_month');
        }
        if (isset($_GET['cal_year']) && (int)$_GET['cal_year'] >= 1970 && (int)$_GET['cal_year'] <= 2040) {
            $year = (int)$_GET['cal_year'];
            $explicitNav = true;
        } elseif ((int)Session::get('_mnc_cal_year', 0) >= 1970 && (int)Session::get('_mnc_cal_year', 0) <= 2040) {
            $year = (int)Session::get('_mnc_cal_year');
        }

        if ($explicitNav) {
            if ($month === $curMonth && $year === $curYear) {
                Session::remove('_mnc_cal_month');
                Session::remove('_mnc_cal_year');
            } else {
                Session::set('_mnc_cal_month', $month);
                Session::set('_mnc_cal_year', $year);
            }
            Session::set('_mnc_cal_base_ym', $curYm);
        }

        $daysInMonth = (int)date('t', mktime(0, 0, 0, $month, 1, $year) ?: $now);
        $firstDow = (int)date('N', mktime(0, 0, 0, $month, 1, $year) ?: $now); // 1=Mo..7=So

        $evRows = CalendarService::eventsForMonth($db, $month, $year);
        $bdDays = CalendarService::birthdaysForMonth($db, $month);
        $mStart = mktime(0, 0, 0, $month, 1, $year) ?: $now;
        $mEnd = mktime(23, 59, 59, $month, $daysInMonth, $year) ?: $now;

        $warDays = [];
        foreach (CalendarService::warsInRange($db, $cfg, $mStart, $mEnd) as $wr) {
            $warDays[(int)date('j', (int)$wr['match_at'])][] = (string)$wr['opponent'];
        }
        $turDays = [];
        foreach (CalendarService::tournamentsInRange($db, $cfg, $mStart, $mEnd) as $tr) {
            $turDays[(int)date('j', (int)$tr['created_at'])][] = (string)$tr['title'];
        }

        $todayD = (int)date('j', $now);
        $todayM = (int)date('n', $now);
        $todayY = (int)date('Y', $now);

        $prevM = $month - 1;
        $prevY = $year;
        if ($prevM < 1) {
            $prevM = 12;
            $prevY--;
        }
        $nextM = $month + 1;
        $nextY = $year;
        if ($nextM > 12) {
            $nextM = 1;
            $nextY++;
        }

        $prevUrl = 'index.php?route=calendar&amp;cal_month=' . $prevM . '&amp;cal_year=' . $prevY;
        $nextUrl = 'index.php?route=calendar&amp;cal_month=' . $nextM . '&amp;cal_year=' . $nextY;

        $html = '<div class="mnc-cal-mini-wrap">'
            . '<table class="mnc-cal-mini">'
            . '<tr>'
            . '<th class="mnc-cal-mh"><a href="' . $prevUrl . '" title="Vorheriger Monat">&laquo;</a></th>'
            . '<th class="mnc-cal-mh" colspan="5"><a href="index.php?route=calendar&amp;view=month&amp;year=' . $year . '">' . $e(CalendarService::monthName($month) . ' ' . $year) . '</a></th>'
            . '<th class="mnc-cal-mh"><a href="' . $nextUrl . '" title="Nächster Monat">&raquo;</a></th>'
            . '</tr>'
            . '<tr><th class="mnc-cal-wd">Mo</th><th class="mnc-cal-wd">Di</th><th class="mnc-cal-wd">Mi</th><th class="mnc-cal-wd">Do</th><th class="mnc-cal-wd">Fr</th><th class="mnc-cal-wd">Sa</th><th class="mnc-cal-wd">So</th></tr>'
            . '<tr>';

        for ($sp = 1; $sp < $firstDow; $sp++) {
            $html .= '<td class="mnc-cal-empty">&nbsp;</td>';
        }

        $col = $firstDow;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dow1 = (int)date('N', mktime(0, 0, 0, $month, $d, $year) ?: $now) - 1;
            $dots = '';
            $tips = [];
            $hasEv = false;

            foreach ($evRows as $er) {
                $rep = strtolower(trim((string)$er['repeat_type']));
                $match = ($rep === 'e' && (int)$er['ev_day'] === $d && (int)$er['ev_month'] === $month && (int)$er['ev_year'] === $year)
                    || ($rep === 'j' && (int)$er['ev_day'] === $d && (int)$er['ev_month'] === $month)
                    || ($rep === 'w' && (int)$er['repeat_key'] === $dow1)
                    || ($rep === 'm' && (int)$er['repeat_key'] === $d);
                if ($match) {
                    $hasEv = true;
                    $tips[] = trim((string)$er['title']);
                    $c = '#ef4444';
                    if ((int)$er['is_important'] === 1) {
                        $c = '#ec4899';
                    } elseif ($rep === 'w') {
                        $c = '#3b82f6';
                    } elseif ($rep === 'm') {
                        $c = '#eab308';
                    } elseif ($rep === 'j') {
                        $c = '#a855f7';
                    }
                    $dots .= CalendarService::dotHtml($c, (string)$er['title']);
                }
            }
            if (!empty($bdDays[$d])) {
                $hasEv = true;
                $names = array_map(static fn(array $u): string => $u['username'], $bdDays[$d]);
                $tip = 'Geburtstag: ' . implode(', ', $names);
                $tips[] = $tip;
                $dots .= CalendarService::dotHtml('#22c55e', $tip);
            }
            if (!empty($warDays[$d])) {
                $hasEv = true;
                $tip = 'Clanwar vs. ' . implode(', ', $warDays[$d]);
                $tips[] = $tip;
                $dots .= CalendarService::dotHtml('#f97316', $tip);
            }
            if (!empty($turDays[$d])) {
                $hasEv = true;
                $tip = 'Turnier: ' . implode(', ', $turDays[$d]);
                $tips[] = $tip;
                $dots .= CalendarService::dotHtml('#06b6d4', $tip);
            }

            $isToday = ($d === $todayD && $month === $todayM && $year === $todayY);
            $cls = 'mnc-cal-d' . ($col >= 6 ? ' is-we' : '') . ($isToday ? ' is-today' : '') . ($hasEv ? ' has-ev' : '');
            $tipAttr = $tips !== [] ? ' title="' . $e(implode(' | ', array_slice($tips, 0, 4))) . '"' : '';
            $dayUrl = 'index.php?route=calendar&amp;view=day&amp;day=' . $d . '&amp;month=' . $month . '&amp;year=' . $year;

            $html .= '<td class="' . $cls . '"><a href="' . $dayUrl . '"' . $tipAttr . '>' . $d . '</a>'
                . '<div class="mnc-cal-dots">' . $dots . '</div></td>';

            if ($col === 7 && $d < $daysInMonth) {
                $html .= '</tr><tr>';
                $col = 1;
            } else {
                $col++;
            }
        }
        while ($col > 1 && $col <= 7) {
            $html .= '<td class="mnc-cal-empty">&nbsp;</td>';
            $col++;
        }

        $html .= '</tr></table>'
            . '<div class="mnc-cal-legend">'
            . CalendarService::dotHtml('#ef4444', 'Termin') . ' Termin '
            . CalendarService::dotHtml('#22c55e', 'Geburtstag') . ' Geb. '
            . ((int)$cfg['show_wars'] === 1 ? CalendarService::dotHtml('#f97316', 'Clanwar') . ' War ' : '')
            . ((int)$cfg['show_tournaments'] === 1 ? CalendarService::dotHtml('#06b6d4', 'Turnier') . ' Turnier' : '')
            . '</div>'
            . '<div class="mnc-cal-mini-links">'
            . '<a href="index.php?route=calendar&amp;view=month&amp;year=' . $year . '">Monate</a> &middot; '
            . '<a href="index.php?route=calendar&amp;view=all&amp;rep=alle">Alle</a>'
            . (CalendarService::hasRole($app, (string)$cfg['min_role_create']) ? ' &middot; <a href="index.php?route=calendar&amp;view=new">Neu</a>' : '')
            . '</div></div>';

        return $html;
    }

    // =========================================================================
    // 2. FRONTEND-DISPATCHER (?route=calendar) – ALLE 6 ANSICHTEN
    // =========================================================================

    private function handleFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        CalendarService::ensureSchema($db);
        $cfg = CalendarService::getConfig($app->config());

        // Abwärtskompatibilität für alte Core-Links (?route=calendar&event=<id>)
        if ($request->getInt('event', 0) > 0 && $request->getString('view') === '') {
            $coreEv = $app->calendar()->findById($request->getInt('event', 0));
            if ($coreEv !== null) {
                return (new CommunityExtraController($app))->calendar($request);
            }
        }

        if (!CalendarService::hasRole($app, (string)$cfg['min_role_view'])) {
            return $app->renderError(403, 'Zugriff verweigert', 'Sie haben keine Berechtigung, den Eventkalender einzusehen.');
        }

        // Einzellöschen im Frontend (CSRF-POST)
        if ($request->isPost() && $request->postString('cal_action') === 'delete_event') {
            $delId = $request->postInt('event_id', 0);
            $ev = $delId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' WHERE id = ? LIMIT 1', [$delId]) : null;
            $myUid = $app->auth()->id();
            $canDel = $ev !== null && (CalendarService::hasRole($app, (string)$cfg['min_role_delete']) || ($myUid > 0 && (int)$ev['author_id'] === $myUid));
            if ($canDel) {
                $db->delete(CalendarService::TABLE_EVENTS, ['id' => $delId]);
                $db->delete(CalendarService::TABLE_RSVPS, ['event_id' => $delId]);
                Session::flash('success', 'Termin #' . $delId . ' wurde gelöscht.');
            } else {
                Session::flash('danger', 'Keine Berechtigung zum Löschen dieses Termins.');
            }
            return Response::redirect('index.php?route=calendar&view=all');
        }

        $view = strtolower(trim($request->getString('view', $request->postString('view', 'month'))));
        if (!in_array($view, ['month', 'all', 'day', 'birthdays', 'new', 'edit', 'cleanup'], true)) {
            $view = 'month';
        }

        return match ($view) {
            'all'       => $this->renderAll($request, $app, $cfg),
            'day'       => $this->renderDay($request, $app, $cfg),
            'birthdays' => $this->renderBirthdays($request, $app, $cfg),
            'new'       => $this->renderNewOrEdit($request, $app, $cfg, 0),
            'edit'      => $this->renderNewOrEdit($request, $app, $cfg, max(0, $request->getInt('id', $request->postInt('id', 0)))),
            'cleanup'   => $this->renderCleanup($request, $app, $cfg),
            default     => $this->renderMonth($request, $app, $cfg),
        };
    }

    private function handleLegacyRsvp(Request $request, App $app): Response
    {
        return (new CommunityExtraController($app))->calendarRsvp($request);
    }

    /** @param array<string, mixed> $cfg */
    private function shellStart(App $app, array $cfg, string $activeTab, string $title, string $rightBadge = '', string $stripRight = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $curY = (int)date('Y');
        $curM = (int)date('n');
        $curD = (int)date('j');

        $cta = CalendarService::hasRole($app, (string)$cfg['min_role_create'])
            ? '<a class="mnc-cal-cta" href="index.php?route=calendar&amp;view=new">+ Neuer Termin</a>'
            : '';

        $tabs = [
            'month'     => ['url' => 'index.php?route=calendar&amp;view=month&amp;year=' . $curY, 'label' => 'Monatsübersicht'],
            'all'       => ['url' => 'index.php?route=calendar&amp;view=all&amp;rep=alle', 'label' => 'Alle Termine'],
            'day'       => ['url' => 'index.php?route=calendar&amp;view=day&amp;day=' . $curD . '&amp;month=' . $curM . '&amp;year=' . $curY, 'label' => 'Heute'],
            'birthdays' => ['url' => 'index.php?route=calendar&amp;view=birthdays&amp;month=' . $curM, 'label' => 'Geburtstage'],
        ];
        if (CalendarService::hasRole($app, (string)$cfg['min_role_delete'])) {
            $tabs['cleanup'] = ['url' => 'index.php?route=calendar&amp;view=cleanup', 'label' => 'Bereinigen'];
        }
        $tabsHtml = '';
        foreach ($tabs as $k => $td) {
            $tabsHtml .= '<a class="mnc-cal-tab' . ($activeTab === $k ? ' is-active' : '') . '" href="' . $td['url'] . '">' . $td['label'] . '</a>';
        }
        if ($app->auth()->can('calendar.manage') || $app->auth()->can('acp.access')) {
            $tabsHtml .= '<a class="mnc-cal-tab" href="admin/index.php?route=calendar-admin">ACP</a>';
        }

        return '<section class="mnc-card mnc-cal-shell" style="padding:0;overflow:hidden;">'
            . '<div class="mnc-cal-hero">'
            . '<div><div class="mnc-cal-kicker">' . $e($siteName) . ' &bull; Event- &amp; Terminkalender</div>'
            . '<h1 class="mnc-cal-title">' . Icons::svg('calendar', 18) . ' ' . $title . '</h1></div>'
            . '<div class="mnc-cal-hero-r">' . $rightBadge . $cta . '</div>'
            . '</div>'
            . '<div class="mnc-cal-strip"><div class="mnc-cal-tabs">' . $tabsHtml . '</div>'
            . ($stripRight !== '' ? '<div>' . $stripRight . '</div>' : '')
            . '</div><div class="mnc-cal-body">';
    }

    // -------------------------------------------------------------------------
    // 2.1 MONATSÜBERSICHT (view=month)
    // -------------------------------------------------------------------------

    /** @param array<string, mixed> $cfg */
    private function renderMonth(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $curYear = (int)date('Y');
        $minYear = (int)($db->fetchValue('SELECT MIN(ev_year) FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' WHERE ev_year >= 1970') ?? $curYear);
        if ($minYear < 1970) {
            $minYear = $curYear;
        }
        $maxYear = max($curYear + 2, $minYear);

        $year = $request->getInt('year', $request->postInt('year_id', $curYear));
        if ($year < 1970 || $year > 2040) {
            $year = $curYear;
        }

        $yearOpts = '';
        for ($y = $maxYear; $y >= min($minYear, $curYear - 1); $y--) {
            $yearOpts .= '<option value="' . $y . '"' . ($y === $year ? ' selected' : '') . '>Jahr ' . $y . '</option>';
        }

        $cntEv = 0;
        $cntWar = 0;
        $cntTur = 0;
        $monthsHtml = '';
        $nowM = ($year === $curYear) ? (int)date('n') : 0;

        for ($m = 1; $m <= 12; $m++) {
            $lastD = (int)date('t', mktime(0, 0, 0, $m, 1, $year) ?: time());
            $mStart = mktime(0, 0, 0, $m, 1, $year) ?: time();
            $mEnd = mktime(23, 59, 59, $m, $lastD, $year) ?: time();

            $evList = $db->fetchAll(
                'SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS)
                . " WHERE is_pending = 0 AND ((ev_month = ? AND ev_year = ?) OR (ev_month = ? AND repeat_type = 'j')) ORDER BY ev_day ASC, id ASC",
                [$m, $year, $m]
            );
            $warList = CalendarService::warsInRange($db, $cfg, $mStart, $mEnd);
            $turList = CalendarService::tournamentsInRange($db, $cfg, $mStart, $mEnd);

            $cntEv += count($evList);
            $cntWar += count($warList);
            $cntTur += count($turList);
            $totM = count($evList) + count($warList) + count($turList);
            $isNow = ($m === $nowM);
            $nowTag = $isNow ? ' <span class="mnc-cal-pill is-ok">Aktueller Monat</span>' : '';

            if ($totM === 0) {
                $monthsHtml .= '<div class="mnc-cal-mempty' . ($isNow ? ' is-now' : '') . '">'
                    . '<strong>' . $e(CalendarService::monthName($m) . ' ' . $year) . '</strong>' . $nowTag
                    . '<span class="mnc-cal-pill is-std" style="margin-left:auto;">Keine Einträge</span></div>';
                continue;
            }

            $rows = '';
            foreach ($evList as $ev) {
                $d = max(1, (int)$ev['ev_day']);
                $wd = CalendarService::weekdayName((int)date('w', mktime(0, 0, 0, $m, $d, $year) ?: time()));
                $imp = (int)$ev['is_important'] === 1 ? ' <span class="mnc-cal-pill is-imp">Wichtig</span>' : '';
                $ort = trim((string)$ev['location']);
                $dayUrl = 'index.php?route=calendar&amp;view=day&amp;day=' . $d . '&amp;month=' . $m . '&amp;year=' . $year;
                $rows .= '<tr>'
                    . '<td style="white-space:nowrap;"><a class="mnc-cal-datechip" href="' . $dayUrl . '">' . sprintf('%02d.%02d.%d', $d, $m, $year) . '</a></td>'
                    . '<td style="white-space:nowrap;">' . $e($wd) . '</td>'
                    . '<td><span class="mnc-cal-pill is-std">' . $e(CalendarService::repeatLabel((string)$ev['repeat_type'])) . '</span></td>'
                    . '<td><a href="' . $dayUrl . '" style="font-weight:700;">' . $e((string)$ev['title']) . '</a>' . $imp . ($ort !== '' ? ' <span class="mnc-muted">(' . $e($ort) . ')</span>' : '') . '</td>'
                    . '<td class="mnc-muted" style="text-align:right;white-space:nowrap;">' . ((int)$ev['created_at'] > 0 ? date('d.m.Y H:i', (int)$ev['created_at']) : '–') . '</td>'
                    . '</tr>';
            }
            foreach ($warList as $wr) {
                $ts = (int)$wr['match_at'];
                $wd = CalendarService::weekdayName((int)date('w', $ts));
                $rows .= '<tr>'
                    . '<td style="white-space:nowrap;"><span class="mnc-cal-datechip is-war">' . date('d.m.Y', $ts) . '</span></td>'
                    . '<td style="white-space:nowrap;">' . $e($wd) . '</td>'
                    . '<td><span class="mnc-cal-pill is-war">Clanwar</span></td>'
                    . '<td><a href="index.php?route=clan-wars" style="font-weight:700;">Clanwar vs. ' . $e((string)$wr['opponent']) . '</a>' . (!empty($wr['game']) ? ' <span class="mnc-muted">(' . $e((string)$wr['game']) . ')</span>' : '') . '</td>'
                    . '<td class="mnc-muted" style="text-align:right;white-space:nowrap;">' . date('H:i', $ts) . ' Uhr</td>'
                    . '</tr>';
            }
            foreach ($turList as $tr) {
                $ts = (int)$tr['created_at'];
                $wd = CalendarService::weekdayName((int)date('w', $ts));
                $rows .= '<tr>'
                    . '<td style="white-space:nowrap;"><span class="mnc-cal-datechip is-tur">' . date('d.m.Y', $ts) . '</span></td>'
                    . '<td style="white-space:nowrap;">' . $e($wd) . '</td>'
                    . '<td><span class="mnc-cal-pill is-tur">Turnier</span></td>'
                    . '<td><a href="index.php?route=clan-tournaments" style="font-weight:700;">' . $e((string)$tr['title']) . '</a></td>'
                    . '<td class="mnc-muted" style="text-align:right;white-space:nowrap;">' . date('d.m.Y', $ts) . '</td>'
                    . '</tr>';
            }

            $monthsHtml .= '<div class="mnc-cal-panel' . ($isNow ? ' is-now' : '') . '">'
                . '<div class="mnc-cal-phead"><span>' . $e(CalendarService::monthName($m) . ' ' . $year) . $nowTag . '</span>'
                . '<span class="mnc-cal-pill is-ok">' . $totM . ' ' . ($totM === 1 ? 'Termin' : 'Termine') . '</span></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
                . '<th style="width:14%;">Datum</th><th style="width:14%;">Wochentag</th><th style="width:14%;">Typ</th><th>Beschreibung</th><th style="width:18%;text-align:right;">Eingetragen</th>'
                . '</tr></thead><tbody>' . $rows . '</tbody></table></div></div>';
        }

        $totalY = $cntEv + $cntWar + $cntTur;
        $yearForm = '<form method="get" action="index.php" style="display:flex;gap:6px;align-items:center;">'
            . '<input type="hidden" name="route" value="calendar"><input type="hidden" name="view" value="month">'
            . '<select name="year" onchange="this.form.submit();" style="padding:4px 8px;border:1px solid var(--mnc-border);border-radius:4px;">' . $yearOpts . '</select>'
            . '<button type="submit" class="mnc-btn mnc-btn-sm">Anzeigen</button></form>';

        $kpis = '<div class="mnc-cal-kpis">'
            . '<div class="mnc-cal-kpi"><div class="v">' . $totalY . '</div><div class="l">Einträge ' . $year . '</div></div>'
            . '<div class="mnc-cal-kpi"><div class="v">' . $cntEv . '</div><div class="l">Kalender-Termine</div></div>'
            . '<div class="mnc-cal-kpi"><div class="v">' . $cntWar . '</div><div class="l">Clanwars</div></div>'
            . '<div class="mnc-cal-kpi"><div class="v">' . $cntTur . '</div><div class="l">Turniere</div></div>'
            . '</div>';

        $badge = '<span class="mnc-cal-hero-badge">' . $totalY . ' ' . ($totalY === 1 ? 'Eintrag' : 'Einträge') . '</span>';
        $html = $this->shellStart($app, $cfg, 'month', 'Monatsübersicht ' . $year, $badge, $yearForm)
            . $kpis . $monthsHtml . '</div></section>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Eventkalender ' . $year, 'content' => $html]));
    }

    // -------------------------------------------------------------------------
    // 2.2 ALLE TERMINE (view=all)
    // -------------------------------------------------------------------------

    /** @param array<string, mixed> $cfg */
    private function renderAll(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $rep = strtolower(trim($request->getString('rep', 'alle')));
        if (!in_array($rep, ['alle', 'e', 'w', 'm', 'j'], true)) {
            $rep = 'alle';
        }

        $where = 'is_pending = 0';
        $params = [];
        if ($rep !== 'alle') {
            $where .= ' AND repeat_type = ?';
            $params[] = $rep;
        }
        $perPage = max(5, min(200, (int)($cfg['max_per_page'] ?? 25)));
        $page = max(1, $request->getInt('page', 1));
        $total = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table(CalendarService::TABLE_EVENTS) . " WHERE {$where}", $params) ?? 0);
        $pagination = new Pagination($total, $perPage, $page);

        $rows = $db->fetchAll(
            'SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS)
            . " WHERE {$where} ORDER BY ev_year DESC, ev_month ASC, ev_day ASC LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $pagination->offset])
        );

        $filters = ['alle' => 'Alle', 'e' => 'Einmalig', 'w' => 'Wöchentlich', 'm' => 'Monatlich', 'j' => 'Jährlich'];
        $pills = '<div class="mnc-cal-pills">';
        foreach ($filters as $fk => $fl) {
            $pills .= '<a class="mnc-cal-fpill' . ($fk === $rep ? ' is-active' : '') . '" href="index.php?route=calendar&amp;view=all&amp;rep=' . $fk . '">' . $fl . '</a>';
        }
        $pills .= '</div>';

        $myUid = $app->auth()->id();
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $trs = '';
        foreach ($rows as $ev) {
            $tid = (int)$ev['id'];
            $d = max(1, (int)$ev['ev_day']);
            $m = max(1, (int)$ev['ev_month']);
            $y = (int)$ev['ev_year'] >= 1970 ? (int)$ev['ev_year'] : (int)date('Y');
            $dayUrl = 'index.php?route=calendar&amp;view=day&amp;day=' . $d . '&amp;month=' . $m . '&amp;year=' . $y;
            $canEdit = CalendarService::hasRole($app, (string)$cfg['min_role_edit']) || ($myUid > 0 && (int)$ev['author_id'] === $myUid);
            $canDel = CalendarService::hasRole($app, (string)$cfg['min_role_delete']) || ($myUid > 0 && (int)$ev['author_id'] === $myUid);
            $act = '';
            if ($canEdit) {
                $act .= '<a href="index.php?route=calendar&amp;view=edit&amp;id=' . $tid . '" class="mnc-cal-ico-btn" title="Bearbeiten">' . Icons::svg('edit', 14) . '</a> ';
            }
            if ($canDel) {
                $act .= '<form method="post" action="index.php?route=calendar" style="display:inline;" onsubmit="return confirm(\'Termin #' . $tid . ' wirklich löschen?\');">'
                    . $csrf . '<input type="hidden" name="cal_action" value="delete_event"><input type="hidden" name="event_id" value="' . $tid . '">'
                    . '<button type="submit" class="mnc-cal-ico-btn" title="Löschen">' . Icons::svg('delete-circle', 14) . '</button></form>';
            }
            $imp = (int)$ev['is_important'] === 1 ? ' <span class="mnc-cal-pill is-imp">Wichtig</span>' : '';
            $trs .= '<tr>'
                . '<td style="white-space:nowrap;"><a class="mnc-cal-datechip" href="' . $dayUrl . '">' . sprintf('%02d.%02d.%d', $d, $m, $y) . '</a></td>'
                . '<td><span class="mnc-cal-pill is-std">' . $e(CalendarService::repeatLabel((string)$ev['repeat_type'])) . '</span></td>'
                . '<td><a href="' . $dayUrl . '" style="font-weight:700;">' . $e((string)$ev['title']) . '</a>' . $imp . '</td>'
                . '<td class="mnc-muted">' . ((string)$ev['location'] !== '' ? $e((string)$ev['location']) : '–') . '</td>'
                . '<td class="mnc-muted" style="text-align:center;white-space:nowrap;">' . ((string)$ev['time_text'] !== '' ? $e((string)$ev['time_text']) : '–') . '</td>'
                . '<td style="text-align:right;white-space:nowrap;">' . $act . '</td>'
                . '</tr>';
        }
        if ($trs === '') {
            $trs = '<tr><td colspan="6" style="text-align:center;padding:18px;" class="mnc-muted">Keine Termine für diesen Filter gefunden.</td></tr>';
        }

        $badge = '<span class="mnc-cal-hero-badge">' . $total . ' ' . ($total === 1 ? 'Termin' : 'Termine') . '</span>';
        $html = $this->shellStart($app, $cfg, 'all', 'Alle Termine', $badge)
            . $pills
            . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr>'
            . '<th style="width:14%;">Datum</th><th style="width:14%;">Typ</th><th>Beschreibung</th><th style="width:16%;">Ort</th><th style="width:12%;text-align:center;">Zeit</th><th style="width:11%;text-align:right;">Aktion</th>'
            . '</tr></thead><tbody>' . $trs . '</tbody></table></div>'
            . '<div style="margin-top:10px;">' . $pagination->render('index.php?route=calendar&view=all&rep=' . $rep) . '</div>'
            . '</div></section>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Alle Termine – Eventkalender', 'content' => $html]));
    }

    // -------------------------------------------------------------------------
    // 2.3 TAGESANSICHT & ZUSAGE-/ABSAGE-SYSTEM (view=day)
    // -------------------------------------------------------------------------

    /** @param array<string, mixed> $cfg */
    private function renderDay(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $now = time();
        $day = max(1, min(31, $request->getInt('day', $request->postInt('day', (int)date('j', $now)))));
        $month = max(1, min(12, $request->getInt('month', $request->postInt('month', (int)date('n', $now)))));
        $year = max(1970, min(2040, $request->getInt('year', $request->postInt('year', (int)date('Y', $now)))));

        $tsDay = mktime(0, 0, 0, $month, $day, $year) ?: $now;
        $prevTs = $tsDay - 86400;
        $nextTs = $tsDay + 86400;
        $wdName = CalendarService::weekdayName((int)date('w', $tsDay));
        $user = $app->auth()->user();
        $myUid = $user !== null ? (int)$user['id'] : 0;
        $myNick = $user !== null ? (string)$user['username'] : '';
        $canRsvp = $myUid > 0 && CalendarService::hasRole($app, (string)$cfg['min_role_rsvp']);

        $selfUrl = 'index.php?route=calendar&amp;view=day&amp;day=' . $day . '&amp;month=' . $month . '&amp;year=' . $year;
        $selfRedirect = 'index.php?route=calendar&view=day&day=' . $day . '&month=' . $month . '&year=' . $year;

        // RSVP-POST verarbeiten
        if ($request->isPost() && $request->postString('cal_action') === 'rsvp' && $canRsvp) {
            $tid = $request->postInt('rsvp_termin_id', 0);
            $rAct = strtolower(trim($request->postString('rsvp_action')));
            $note = mb_substr(trim($request->postString('zusage_text')), 0, 400);
            $rTbl = $db->table(CalendarService::TABLE_RSVPS);

            if ($tid > 0 && in_array($rAct, ['ok', 'nok', 'ka', 'del'], true)) {
                if ($rAct === 'del') {
                    $db->execute(
                        "UPDATE {$rTbl} SET is_deleted = 1 WHERE event_id = ? AND user_id = ? AND is_deleted = 0 AND occ_day = ? AND occ_month = ? AND occ_year = ?",
                        [$tid, $myUid, $day, $month, $year]
                    );
                    Session::flash('success', 'Deine Rückmeldung wurde zurückgenommen.');
                } else {
                    $stCode = $rAct === 'ok' ? 1 : ($rAct === 'nok' ? 2 : 3);
                    $exists = $db->fetchOne(
                        "SELECT id FROM {$rTbl} WHERE event_id = ? AND user_id = ? AND is_deleted = 0 AND occ_day = ? AND occ_month = ? AND occ_year = ? LIMIT 1",
                        [$tid, $myUid, $day, $month, $year]
                    );
                    if ($exists === null) {
                        $db->insert(CalendarService::TABLE_RSVPS, [
                            'event_id'   => $tid,
                            'occ_day'    => $day,
                            'occ_month'  => $month,
                            'occ_year'   => $year,
                            'user_id'    => $myUid,
                            'user_nick'  => $myNick,
                            'status'     => $stCode,
                            'note'       => $note,
                            'created_at' => time(),
                            'is_deleted' => 0,
                        ]);
                        Session::flash('success', 'Deine Rückmeldung wurde eingetragen.');
                    }
                }
            }
            return Response::redirect($selfRedirect);
        }

        $events = CalendarService::eventsForDay($db, $day, $month, $year);
        $bdAll = CalendarService::birthdaysForMonth($db, $month);
        $bdUsers = $bdAll[$day] ?? [];
        $dayWars = CalendarService::warsInRange($db, $cfg, $tsDay, $tsDay + 86399);
        $dayTurniere = CalendarService::tournamentsInRange($db, $cfg, $tsDay, $tsDay + 86399);
        $totalDay = count($events) + count($bdUsers) + count($dayWars) + count($dayTurniere);

        $dayNav = '<div style="display:flex;gap:6px;">'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=calendar&amp;view=day&amp;day=' . (int)date('j', $prevTs) . '&amp;month=' . (int)date('n', $prevTs) . '&amp;year=' . (int)date('Y', $prevTs) . '">&larr; Vortag</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=calendar&amp;view=day&amp;day=' . (int)date('j', $nextTs) . '&amp;month=' . (int)date('n', $nextTs) . '&amp;year=' . (int)date('Y', $nextTs) . '">Nächster Tag &rarr;</a>'
            . '</div>';

        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $badge = '<span class="mnc-cal-hero-badge">' . $totalDay . ' ' . ($totalDay === 1 ? 'Eintrag' : 'Einträge') . '</span>';
        $html = $this->shellStart($app, $cfg, 'day', sprintf('%s, %02d.%02d.%d', $wdName, $day, $month, $year), $badge, $dayNav);

        if ($totalDay === 0) {
            $addBtn = CalendarService::hasRole($app, (string)$cfg['min_role_create'])
                ? '<div style="margin-top:10px;"><a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=calendar&amp;view=new&amp;day=' . $day . '&amp;month=' . $month . '&amp;year=' . $year . '">+ Neuen Termin für diesen Tag eintragen</a></div>'
                : '';
            $html .= '<div class="mnc-cal-empty-box">Für den ' . sprintf('%02d.%02d.%d', $day, $month, $year) . ' liegen keine Termine vor.' . $addBtn . '</div>';
        }

        foreach ($events as $ev) {
            $tid = (int)$ev['id'];
            $authorId = (int)$ev['author_id'];
            $authorHtml = 'Mitglied';
            if ((int)$cfg['show_author'] === 1 && $authorId > 0) {
                $au = $app->users()->findById($authorId);
                if ($au !== null) {
                    $authorHtml = $app->statusColors()->renderUsername((string)$au['username'], (string)$au['role_slug'], 'body', 'index.php?route=profile&id=' . $authorId, !empty($au['is_main_admin']));
                }
            }

            $canEdit = CalendarService::hasRole($app, (string)$cfg['min_role_edit']) || ($myUid > 0 && $authorId === $myUid);
            $canDel = CalendarService::hasRole($app, (string)$cfg['min_role_delete']) || ($myUid > 0 && $authorId === $myUid);
            $acts = '';
            if ($canEdit) {
                $acts .= '<a href="index.php?route=calendar&amp;view=edit&amp;id=' . $tid . '" class="mnc-cal-ico-btn" title="Bearbeiten">' . Icons::svg('edit', 15) . '</a> ';
            }
            if ($canDel) {
                $acts .= '<form method="post" action="index.php?route=calendar" style="display:inline;" onsubmit="return confirm(\'Termin #' . $tid . ' wirklich löschen?\');">'
                    . $csrf . '<input type="hidden" name="cal_action" value="delete_event"><input type="hidden" name="event_id" value="' . $tid . '">'
                    . '<button type="submit" class="mnc-cal-ico-btn" title="Löschen">' . Icons::svg('delete-circle', 15) . '</button></form> ';
            }
            $extLink = trim((string)$ev['ext_link']);
            if ($extLink !== '' && preg_match('#^https?://#i', $extLink)) {
                $acts .= '<a href="' . $e($extLink) . '" target="_blank" rel="noopener noreferrer" class="mnc-cal-ico-btn" title="Externer Link">' . Icons::svg('globe', 15) . '</a>';
            }

            $impBadge = (int)$ev['is_important'] === 1 ? ' <span class="mnc-cal-pill is-imp">Wichtig</span>' : '';
            $html .= '<div class="mnc-cal-panel">'
                . '<div class="mnc-cal-phead"><span><strong>' . $e((string)$ev['title']) . '</strong>' . $impBadge . '</span><span style="display:inline-flex;align-items:center;gap:4px;">' . $acts . '</span></div>'
                . '<div style="padding:12px;">'
                . '<div class="mnc-cal-metagrid">'
                . '<div class="mnc-cal-meta"><span>Wiederholung</span><strong>' . $e(CalendarService::repeatLabel((string)$ev['repeat_type'])) . '</strong></div>'
                . '<div class="mnc-cal-meta"><span>Uhrzeit</span><strong>' . ((string)$ev['time_text'] !== '' ? $e((string)$ev['time_text']) : '–') . '</strong></div>'
                . '<div class="mnc-cal-meta"><span>Ort</span><strong>' . ((string)$ev['location'] !== '' ? $e((string)$ev['location']) : '–') . '</strong></div>'
                . '<div class="mnc-cal-meta"><span>Eingetragen von</span><strong>' . $authorHtml . '</strong></div>'
                . '</div>';

            // Zusage-System
            if ((int)$ev['rsvp_enabled'] === 1) {
                $rTbl = $db->table(CalendarService::TABLE_RSVPS);
                $uTbl = $db->table('users');
                $rsvps = $db->fetchAll(
                    "SELECT r.*, u.username AS cur_nick, u.role_slug, u.is_main_admin
                     FROM {$rTbl} r
                     LEFT JOIN {$uTbl} u ON u.id = r.user_id AND r.user_id > 0
                     WHERE r.event_id = ? AND r.occ_day = ? AND r.occ_month = ? AND r.occ_year = ?
                     ORDER BY r.created_at ASC",
                    [$tid, $day, $month, $year]
                );

                $myActive = false;
                $cntOk = $cntKa = $cntNok = 0;
                $rRows = '';
                foreach ($rsvps as $rz) {
                    $ruid = (int)$rz['user_id'];
                    $rnick = trim((string)(!empty($rz['cur_nick']) ? $rz['cur_nick'] : $rz['user_nick']));
                    $isDel = (int)$rz['is_deleted'] === 1;
                    if ($ruid === $myUid && !$isDel) {
                        $myActive = true;
                    }
                    $st = (int)$rz['status'];
                    if (!$isDel) {
                        if ($st === 1) {
                            $cntOk++;
                        } elseif ($st === 3) {
                            $cntKa++;
                        } elseif ($st === 2) {
                            $cntNok++;
                        }
                    }
                    $stHtml = match ($st) {
                        1 => '<span class="mnc-cal-pill is-ok">Zugesagt</span>',
                        3 => '<span class="mnc-cal-pill is-ka">Vielleicht</span>',
                        2 => '<span class="mnc-cal-pill is-no">Abgesagt</span>',
                        default => '<span class="mnc-cal-pill is-std">–</span>',
                    };
                    if ($isDel) {
                        $stHtml .= ' <span class="mnc-muted" style="font-size:11px;">(zurückgenommen)</span>';
                    }
                    $whoHtml = $ruid > 0
                        ? $app->statusColors()->renderUsername($rnick, (string)($rz['role_slug'] ?? 'user'), 'body', 'index.php?route=profile&id=' . $ruid, !empty($rz['is_main_admin']))
                        : $e($rnick);
                    $rRows .= '<tr><td>' . $whoHtml . '</td><td style="text-align:center;">' . $stHtml . '</td>'
                        . '<td class="mnc-muted">' . ((string)$rz['note'] !== '' ? $e((string)$rz['note']) : '–') . '</td>'
                        . '<td class="mnc-muted" style="text-align:right;white-space:nowrap;">' . ((int)$rz['created_at'] > 0 ? date('d.m.Y H:i', (int)$rz['created_at']) : '–') . '</td></tr>';
                }

                $html .= '<div class="mnc-cal-rsvp">'
                    . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;margin-bottom:8px;">'
                    . '<strong>Teilnehmer-Rückmeldungen</strong>'
                    . '<span style="display:inline-flex;gap:5px;"><span class="mnc-cal-pill is-ok">' . $cntOk . ' Zugesagt</span>'
                    . '<span class="mnc-cal-pill is-ka">' . $cntKa . ' Vielleicht</span>'
                    . '<span class="mnc-cal-pill is-no">' . $cntNok . ' Abgesagt</span></span></div>';
                if ($rRows !== '') {
                    $html .= '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th>Mitglied</th><th style="text-align:center;">Status</th><th>Bemerkung</th><th style="text-align:right;">Zeitpunkt</th></tr></thead><tbody>' . $rRows . '</tbody></table></div>';
                } else {
                    $html .= '<div class="mnc-muted" style="font-size:12px;">Noch keine Rückmeldungen vorhanden.</div>';
                }

                if ($canRsvp) {
                    $html .= '<form method="post" action="' . $selfUrl . '" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:10px;">'
                        . $csrf . '<input type="hidden" name="cal_action" value="rsvp"><input type="hidden" name="rsvp_termin_id" value="' . $tid . '">';
                    if ($myActive) {
                        $html .= '<button type="submit" name="rsvp_action" value="del" class="mnc-btn mnc-btn-sm">Meine Rückmeldung zurücknehmen</button>';
                    } else {
                        $html .= '<input type="text" name="zusage_text" maxlength="400" placeholder="Optionale Bemerkung…" style="flex:1;min-width:180px;padding:5px 8px;border:1px solid var(--mnc-border);border-radius:4px;">'
                            . '<button type="submit" name="rsvp_action" value="ok" class="mnc-btn mnc-btn-sm" style="background:#16a34a;color:#fff;border-color:#15803d;">Zusagen</button>'
                            . '<button type="submit" name="rsvp_action" value="ka" class="mnc-btn mnc-btn-sm" style="background:#d97706;color:#fff;border-color:#b45309;">Vielleicht</button>'
                            . '<button type="submit" name="rsvp_action" value="nok" class="mnc-btn mnc-btn-sm" style="background:#dc2626;color:#fff;border-color:#b91c1c;">Absagen</button>';
                    }
                    $html .= '</form>';
                }
                $html .= '</div>';
            }

            $html .= '</div></div>';
        }

        if ($bdUsers !== []) {
            $chips = [];
            foreach ($bdUsers as $bu) {
                $age = ($bu['bd_year'] > 1900 && $bu['bd_year'] <= $year) ? (' <span class="mnc-muted">(' . ($year - $bu['bd_year']) . ' Jahre)</span>') : '';
                $who = $app->statusColors()->renderUsername($bu['username'], $bu['role_slug'], 'body', 'index.php?route=profile&id=' . $bu['id'], !empty($bu['is_main_admin']));
                $chips[] = '<span class="mnc-cal-bdchip">' . $who . $age . '</span>';
            }
            $html .= '<div class="mnc-cal-panel"><div class="mnc-cal-phead"><span>Geburtstage am ' . sprintf('%02d.%02d.', $day, $month) . '</span><span class="mnc-cal-pill is-ok">' . count($bdUsers) . '</span></div>'
                . '<div style="padding:10px 12px;display:flex;flex-wrap:wrap;gap:8px;">' . implode('', $chips) . '</div></div>';
        }

        if ($dayWars !== []) {
            $wrRows = '';
            foreach ($dayWars as $dw) {
                $wrRows .= '<tr><td><a href="index.php?route=clan-wars" style="font-weight:700;">Clanwar vs. ' . $e((string)$dw['opponent']) . '</a></td><td>' . $e((string)$dw['game']) . '</td><td class="mnc-muted" style="text-align:right;">' . date('H:i', (int)$dw['match_at']) . ' Uhr</td></tr>';
            }
            $html .= '<div class="mnc-cal-panel"><div class="mnc-cal-phead"><span>Clanwars an diesem Tag</span><span class="mnc-cal-pill is-war">' . count($dayWars) . '</span></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><tbody>' . $wrRows . '</tbody></table></div></div>';
        }

        if ($dayTurniere !== []) {
            $trRows = '';
            foreach ($dayTurniere as $dt) {
                $trRows .= '<tr><td><a href="index.php?route=clan-tournaments" style="font-weight:700;">' . $e((string)$dt['title']) . '</a></td><td class="mnc-muted" style="text-align:right;">' . date('d.m.Y H:i', (int)$dt['created_at']) . '</td></tr>';
            }
            $html .= '<div class="mnc-cal-panel"><div class="mnc-cal-phead"><span>Turniere an diesem Tag</span><span class="mnc-cal-pill is-tur">' . count($dayTurniere) . '</span></div>'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><tbody>' . $trRows . '</tbody></table></div></div>';
        }

        $html .= '</div></section>';
        return Response::html($app->view()->render('layout', ['pageTitle' => sprintf('Termine %02d.%02d.%d – Eventkalender', $day, $month, $year), 'content' => $html]));
    }

    // -------------------------------------------------------------------------
    // 2.4 GEBURTSTAGE (view=birthdays)
    // -------------------------------------------------------------------------

    /** @param array<string, mixed> $cfg */
    private function renderBirthdays(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $month = max(1, min(12, $request->getInt('month', (int)date('n'))));
        $curY = (int)date('Y');
        $todayD = (int)date('j');
        $todayM = (int)date('n');

        $byDay = CalendarService::birthdaysForMonth($db, $month);
        $pills = '<div class="mnc-cal-pills">';
        for ($i = 1; $i <= 12; $i++) {
            $pills .= '<a class="mnc-cal-fpill' . ($i === $month ? ' is-active' : '') . '" href="index.php?route=calendar&amp;view=birthdays&amp;month=' . $i . '">' . $e(CalendarService::monthName($i)) . '</a>';
        }
        $pills .= '</div>';

        $trs = '';
        $count = 0;
        foreach ($byDay as $d => $users) {
            foreach ($users as $u) {
                $count++;
                $isToday = ($d === $todayD && $month === $todayM);
                $age = ($u['bd_year'] > 1900 && $u['bd_year'] <= $curY) ? '<span class="mnc-cal-pill is-std">' . ($curY - $u['bd_year']) . ' Jahre</span>' : '<span class="mnc-muted">–</span>';
                $who = $app->statusColors()->renderUsername($u['username'], $u['role_slug'], 'body', 'index.php?route=profile&id=' . $u['id'], !empty($u['is_main_admin']));
                $trs .= '<tr>'
                    . '<td style="width:18%;white-space:nowrap;"><a class="mnc-cal-datechip' . ($isToday ? ' is-today' : '') . '" href="index.php?route=calendar&amp;view=day&amp;day=' . $d . '&amp;month=' . $month . '&amp;year=' . $curY . '">' . sprintf('%02d.%02d.', $d, $month) . '</a></td>'
                    . '<td>' . $who . ($isToday ? ' <span class="mnc-cal-pill is-ok">Heute!</span>' : '') . '</td>'
                    . '<td style="width:20%;text-align:right;">' . $age . '</td></tr>';
            }
        }
        if ($trs === '') {
            $trs = '<tr><td colspan="3" style="text-align:center;padding:18px;" class="mnc-muted">In diesem Monat hat kein Mitglied Geburtstag.</td></tr>';
        }

        $badge = '<span class="mnc-cal-hero-badge">' . $count . ' ' . ($count === 1 ? 'Geburtstag' : 'Geburtstage') . '</span>';
        $html = $this->shellStart($app, $cfg, 'birthdays', 'Geburtstage im ' . CalendarService::monthName($month), $badge)
            . $pills
            . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th>Tag</th><th>Mitglied</th><th style="text-align:right;">Alter</th></tr></thead><tbody>' . $trs . '</tbody></table></div>'
            . '</div></section>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Geburtstage – Eventkalender', 'content' => $html]));
    }

    // -------------------------------------------------------------------------
    // 2.5 NEUER TERMIN / TERMIN BEARBEITEN (view=new / view=edit)
    // -------------------------------------------------------------------------

    /** @param array<string, mixed> $cfg */
    private function renderNewOrEdit(Request $request, App $app, array $cfg, int $editId): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $myUid = $app->auth()->id();
        $isEdit = $editId > 0;
        $ev = null;

        if ($isEdit) {
            $ev = $db->fetchOne('SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' WHERE id = ? LIMIT 1', [$editId]);
            if ($ev === null) {
                return $app->renderError(404, 'Termin nicht gefunden', 'Der angeforderte Termin existiert nicht.');
            }
            if (!CalendarService::hasRole($app, (string)$cfg['min_role_edit']) && !($myUid > 0 && (int)$ev['author_id'] === $myUid)) {
                return $app->renderError(403, 'Zugriff verweigert', 'Sie dürfen diesen Termin nicht bearbeiten.');
            }
        } elseif (!CalendarService::hasRole($app, (string)$cfg['min_role_create'])) {
            return $app->renderError(403, 'Zugriff verweigert', 'Sie haben keine Berechtigung, neue Termine einzutragen.');
        }

        $day = max(1, min(31, $request->postInt('day', $request->getInt('day', $ev !== null ? (int)$ev['ev_day'] : (int)date('j')))));
        $month = max(1, min(12, $request->postInt('month', $request->getInt('month', $ev !== null ? (int)$ev['ev_month'] : (int)date('n')))));
        $year = max(1970, min(2040, $request->postInt('year', $request->getInt('year', $ev !== null ? (int)$ev['ev_year'] : (int)date('Y')))));

        if ($request->isPost() && $request->postString('cal_action') === 'save_event') {
            $title = mb_substr(trim($request->postString('termin_text')), 0, 250);
            $loc = mb_substr(trim($request->postString('termin_ort')), 0, 100);
            $timeTxt = mb_substr(trim($request->postString('termin_zeit')), 0, 40);
            $rawLink = trim($request->postString('termin_link'));
            $link = '';
            if ($rawLink !== '') {
                $norm = preg_match('#^https?://#i', $rawLink) ? $rawLink : ('https://' . $rawLink);
                if (preg_match('#^https?://[^\s<>"]+$#i', $norm)) {
                    $link = substr($norm, 0, 255);
                }
            }
            $rep = strtolower(trim($request->postString('termin_repeat', 'e')));
            if (!in_array($rep, ['e', 'w', 'm', 'j'], true)) {
                $rep = 'e';
            }
            $rsvp = $request->postInt('termin_zusage', 0) === 1 ? 1 : 0;
            $imp = $request->postInt('termin_wichtig', 0) === 1 ? 1 : 0;

            if ($title === '') {
                Session::flash('danger', 'Bitte eine Termin-Beschreibung eingeben.');
            } elseif (!$isEdit && $myUid <= 0 && (int)$cfg['guest_captcha'] === 1 && $app->captcha()->isEnabled() && empty($app->captcha()->verify($request)['ok'])) {
                Session::flash('danger', 'Der Sicherheitscode (Captcha) ist ungültig.');
            } else {
                $repKey = CalendarService::calcRepeatKey($rep, $day, $month, $year);
                if ($isEdit) {
                    $db->update(CalendarService::TABLE_EVENTS, [
                        'ev_day'       => $day,
                        'ev_month'     => $month,
                        'ev_year'      => $year,
                        'title'        => $title,
                        'location'     => $loc,
                        'time_text'    => $timeTxt,
                        'repeat_type'  => $rep,
                        'repeat_key'   => $repKey,
                        'ext_link'     => $link,
                        'rsvp_enabled' => $rsvp,
                        'is_important' => $imp,
                        'edit_count'   => (int)$ev['edit_count'] + 1,
                        'edit_user_id' => $myUid,
                        'edited_at'    => time(),
                    ], ['id' => $editId]);
                    Session::flash('success', 'Termin #' . $editId . ' wurde aktualisiert.');
                    return Response::redirect('index.php?route=calendar&view=day&day=' . $day . '&month=' . $month . '&year=' . $year);
                }

                $needsApp = ((int)$cfg['require_approval'] === 1 && !$app->auth()->can('calendar.manage')) ? 1 : 0;
                $db->insert(CalendarService::TABLE_EVENTS, [
                    'ev_day'       => $day,
                    'ev_month'     => $month,
                    'ev_year'      => $year,
                    'title'        => $title,
                    'location'     => $loc,
                    'time_text'    => $timeTxt,
                    'repeat_type'  => $rep,
                    'repeat_key'   => $repKey,
                    'ext_link'     => $link,
                    'author_id'    => $myUid,
                    'rsvp_enabled' => $rsvp,
                    'is_important' => $imp,
                    'is_pending'   => $needsApp,
                    'created_at'   => time(),
                    'edit_count'   => 0,
                    'edit_user_id' => 0,
                    'edited_at'    => 0,
                ]);
                if ($needsApp === 1) {
                    CalendarService::notifyAdmins(
                        $app,
                        $cfg,
                        'Neuer Termin wartet auf Freischaltung',
                        sprintf("Neuer Termin eingetragen:\nDatum: %02d.%02d.%d\nBeschreibung: %s\n\nBitte im ACP unter Eventkalender -> Freischaltung prüfen.", $day, $month, $year, $title)
                    );
                    Session::flash('success', 'Dein Termin wurde eingetragen und wird nach Freischaltung durch einen Administrator angezeigt.');
                    return Response::redirect('index.php?route=calendar&view=month');
                }
                Session::flash('success', 'Dein Termin wurde erfolgreich eingetragen.');
                return Response::redirect('index.php?route=calendar&view=day&day=' . $day . '&month=' . $month . '&year=' . $year);
            }
        }

        $fTitle = $ev !== null ? (string)$ev['title'] : $request->postString('termin_text');
        $fOrt = $ev !== null ? (string)$ev['location'] : $request->postString('termin_ort');
        $fZeit = $ev !== null ? (string)$ev['time_text'] : $request->postString('termin_zeit');
        $fLink = $ev !== null ? (string)$ev['ext_link'] : $request->postString('termin_link');
        $fRep = $ev !== null ? (string)$ev['repeat_type'] : $request->postString('termin_repeat', 'e');
        $fRsvp = $ev !== null ? ((int)$ev['rsvp_enabled'] === 1) : true;
        $fImp = $ev !== null ? ((int)$ev['is_important'] === 1) : false;

        $dayOpts = '';
        for ($i = 1; $i <= 31; $i++) {
            $dayOpts .= '<option value="' . $i . '"' . ($i === $day ? ' selected' : '') . '>' . sprintf('%02d', $i) . '</option>';
        }
        $monthOpts = '';
        for ($i = 1; $i <= 12; $i++) {
            $monthOpts .= '<option value="' . $i . '"' . ($i === $month ? ' selected' : '') . '>' . $e(CalendarService::monthName($i)) . '</option>';
        }
        $yearOpts = '';
        $cy = (int)date('Y');
        for ($i = min($year, $cy - 1); $i <= max($year, $cy + 5); $i++) {
            $yearOpts .= '<option value="' . $i . '"' . ($i === $year ? ' selected' : '') . '>' . $i . '</option>';
        }

        $captchaHtml = (!$isEdit && $myUid <= 0 && (int)$cfg['guest_captcha'] === 1 && $app->captcha()->isEnabled())
            ? '<div style="margin:10px 0;">' . $app->captcha()->renderWidget() . '</div>'
            : '';

        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $actionUrl = $isEdit ? ('index.php?route=calendar&amp;view=edit&amp;id=' . $editId) : 'index.php?route=calendar&amp;view=new';
        $html = $this->shellStart($app, $cfg, $isEdit ? 'edit' : 'new', $isEdit ? ('Termin #' . $editId . ' bearbeiten') : 'Neuen Termin eintragen')
            . '<form method="post" action="' . $actionUrl . '" class="mnc-cal-form">'
            . $csrf . '<input type="hidden" name="cal_action" value="save_event">'
            . ($isEdit ? '<input type="hidden" name="id" value="' . $editId . '">' : '')
            . '<div class="mnc-cal-fgrid">'
            . '<div><label class="mnc-label">Datum</label><div style="display:flex;gap:6px;"><select name="day">' . $dayOpts . '</select><select name="month">' . $monthOpts . '</select><select name="year">' . $yearOpts . '</select></div></div>'
            . '<div><label class="mnc-label">Wiederholung</label><select name="termin_repeat" style="width:100%;">'
            . '<option value="e"' . ($fRep === 'e' ? ' selected' : '') . '>Einmalig</option>'
            . '<option value="w"' . ($fRep === 'w' ? ' selected' : '') . '>Wöchentlich</option>'
            . '<option value="m"' . ($fRep === 'm' ? ' selected' : '') . '>Monatlich</option>'
            . '<option value="j"' . ($fRep === 'j' ? ' selected' : '') . '>Jährlich</option>'
            . '</select></div></div>'
            . '<div><label class="mnc-label">Beschreibung *</label><input type="text" name="termin_text" maxlength="250" required value="' . $e($fTitle) . '" placeholder="z. B. Clan-Training, Fun-Abend oder Treffen…" style="width:100%;"></div>'
            . '<div class="mnc-cal-fgrid">'
            . '<div><label class="mnc-label">Ort</label><input type="text" name="termin_ort" maxlength="100" value="' . $e($fOrt) . '" placeholder="z. B. TeamSpeak 3 / CoD-Server" style="width:100%;"></div>'
            . '<div><label class="mnc-label">Uhrzeit</label><input type="text" name="termin_zeit" maxlength="40" value="' . $e($fZeit) . '" placeholder="z. B. 20:00 Uhr" style="width:100%;"></div>'
            . '</div>'
            . '<div><label class="mnc-label">Link (optional)</label><input type="text" name="termin_link" maxlength="255" value="' . $e($fLink) . '" placeholder="https://…" style="width:100%;"></div>'
            . '<div style="display:flex;gap:18px;flex-wrap:wrap;margin:10px 0;">'
            . '<label><input type="checkbox" name="termin_zusage" value="1"' . ($fRsvp ? ' checked' : '') . '> <strong>Zusage-/Absage-System aktivieren</strong></label>'
            . '<label><input type="checkbox" name="termin_wichtig" value="1"' . ($fImp ? ' checked' : '') . '> <strong>Als wichtigen Termin hervorheben</strong></label>'
            . '</div>'
            . $captchaHtml
            . '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">'
            . '<a href="index.php?route=calendar&amp;view=month" class="mnc-btn mnc-btn-sm">Abbrechen</a>'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">' . ($isEdit ? 'Änderungen speichern' : 'Termin eintragen') . '</button>'
            . '</div></form></div></section>';

        return Response::html($app->view()->render('layout', ['pageTitle' => $isEdit ? 'Termin bearbeiten' : 'Neuer Termin', 'content' => $html]));
    }

    // -------------------------------------------------------------------------
    // 2.6 BEREINIGEN / GESAMMELT LÖSCHEN (view=cleanup)
    // -------------------------------------------------------------------------

    /** @param array<string, mixed> $cfg */
    private function renderCleanup(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        if (!CalendarService::hasRole($app, (string)$cfg['min_role_delete'])) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung zum Bereinigen von Terminen.');
        }

        if ($request->isPost() && $request->postString('cal_action') === 'bulk_delete') {
            $ids = $request->post('del_ids', []);
            $cnt = 0;
            if (is_array($ids)) {
                foreach ($ids as $v) {
                    $id = (int)$v;
                    if ($id > 0) {
                        $db->delete(CalendarService::TABLE_EVENTS, ['id' => $id]);
                        $db->delete(CalendarService::TABLE_RSVPS, ['event_id' => $id]);
                        $cnt++;
                    }
                }
            }
            Session::flash('success', $cnt . ' Termin(e) wurden dauerhaft gelöscht.');
            return Response::redirect('index.php?route=calendar&view=cleanup');
        }

        $rows = $db->fetchAll('SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' ORDER BY id DESC LIMIT 200');
        $trs = '';
        foreach ($rows as $r) {
            $trs .= '<tr>'
                . '<td style="text-align:center;"><input type="checkbox" name="del_ids[]" value="' . (int)$r['id'] . '"></td>'
                . '<td style="white-space:nowrap;"><span class="mnc-cal-datechip">' . sprintf('%02d.%02d.%d', (int)$r['ev_day'], (int)$r['ev_month'], (int)$r['ev_year']) . '</span></td>'
                . '<td><strong>' . $e((string)$r['title']) . '</strong></td>'
                . '<td><span class="mnc-cal-pill is-std">' . $e(CalendarService::repeatLabel((string)$r['repeat_type'])) . '</span></td>'
                . '</tr>';
        }
        if ($trs === '') {
            $trs = '<tr><td colspan="4" style="text-align:center;padding:16px;" class="mnc-muted">Keine Termine vorhanden.</td></tr>';
        }

        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $html = $this->shellStart($app, $cfg, 'cleanup', 'Termine gesammelt löschen', '<span class="mnc-cal-hero-badge">' . count($rows) . ' Einträge</span>')
            . '<form method="post" action="index.php?route=calendar&amp;view=cleanup">'
            . $csrf . '<input type="hidden" name="cal_action" value="bulk_delete">'
            . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="width:40px;text-align:center;">#</th><th style="width:16%;">Datum</th><th>Beschreibung</th><th style="width:18%;">Typ</th></tr></thead><tbody>' . $trs . '</tbody></table></div>'
            . '<div style="display:flex;justify-content:space-between;margin-top:10px;">'
            . '<a href="index.php?route=calendar&amp;view=all" class="mnc-btn mnc-btn-sm">Zurück</a>'
            . '<button type="submit" class="mnc-btn mnc-btn-sm" style="background:#dc2626;color:#fff;" onclick="return confirm(\'Markierte Termine wirklich unwiderruflich löschen?\');">Markierte löschen</button>'
            . '</div></form></div></section>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Termine bereinigen', 'content' => $html]));
    }

    // =========================================================================
    // 3. 3-TAB ACP (Termine | Freischaltung | Konfiguration)
    // =========================================================================

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        CalendarService::ensureSchema($db);
        $cfg = CalendarService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $tab = strtolower(trim($request->getString('tab', $request->postString('tab', 'events'))));
        if (!in_array($tab, ['events', 'pending', 'config'], true)) {
            $tab = 'events';
        }

        $pendingCnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' WHERE is_pending = 1') ?? 0);

        if ($request->isPost()) {
            $act = $request->postString('acp_action');

            if ($act === 'save_event') {
                $tid = $request->postInt('termin_id', 0);
                $day = max(1, min(31, $request->postInt('day', (int)date('j'))));
                $month = max(1, min(12, $request->postInt('month', (int)date('n'))));
                $year = max(1970, min(2040, $request->postInt('year', (int)date('Y'))));
                $title = mb_substr(trim($request->postString('termin_text')), 0, 250);
                $loc = mb_substr(trim($request->postString('termin_ort')), 0, 100);
                $timeTxt = mb_substr(trim($request->postString('termin_zeit')), 0, 40);
                $rawLink = trim($request->postString('termin_link'));
                $link = ($rawLink !== '' && preg_match('#^https?://#i', $rawLink)) ? substr($rawLink, 0, 255) : ($rawLink !== '' ? substr('https://' . $rawLink, 0, 255) : '');
                $rep = strtolower(trim($request->postString('termin_repeat', 'e')));
                if (!in_array($rep, ['e', 'w', 'm', 'j'], true)) {
                    $rep = 'e';
                }
                $rsvp = $request->postInt('termin_zusage', 0) === 1 ? 1 : 0;
                $imp = $request->postInt('termin_wichtig', 0) === 1 ? 1 : 0;
                $pend = $request->postInt('termin_pending', 0) === 1 ? 1 : 0;

                if ($title !== '') {
                    $payload = [
                        'ev_day'       => $day,
                        'ev_month'     => $month,
                        'ev_year'      => $year,
                        'title'        => $title,
                        'location'     => $loc,
                        'time_text'    => $timeTxt,
                        'repeat_type'  => $rep,
                        'repeat_key'   => CalendarService::calcRepeatKey($rep, $day, $month, $year),
                        'ext_link'     => $link,
                        'rsvp_enabled' => $rsvp,
                        'is_important' => $imp,
                        'is_pending'   => $pend,
                    ];
                    if ($tid > 0) {
                        $payload['edit_count'] = (int)($db->fetchValue('SELECT edit_count FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' WHERE id = ?', [$tid]) ?? 0) + 1;
                        $payload['edit_user_id'] = $app->auth()->id();
                        $payload['edited_at'] = time();
                        $db->update(CalendarService::TABLE_EVENTS, $payload, ['id' => $tid]);
                        Session::flash('success', 'Termin #' . $tid . ' wurde gespeichert.');
                    } else {
                        $payload['author_id'] = $app->auth()->id();
                        $payload['created_at'] = time();
                        $payload['edit_count'] = 0;
                        $payload['edit_user_id'] = 0;
                        $payload['edited_at'] = 0;
                        $db->insert(CalendarService::TABLE_EVENTS, $payload);
                        Session::flash('success', 'Neuer Termin wurde angelegt.');
                    }
                }
                return Response::redirect('index.php?route=calendar-admin&tab=events');
            }

            if ($act === 'delete_event') {
                $did = $request->postInt('event_id', 0);
                if ($did > 0) {
                    $db->delete(CalendarService::TABLE_EVENTS, ['id' => $did]);
                    $db->delete(CalendarService::TABLE_RSVPS, ['event_id' => $did]);
                    Session::flash('success', 'Termin #' . $did . ' wurde gelöscht.');
                }
                return Response::redirect('index.php?route=calendar-admin&tab=' . $tab);
            }

            if ($act === 'approve_event') {
                $aid = $request->postInt('event_id', 0);
                if ($aid > 0) {
                    $db->update(CalendarService::TABLE_EVENTS, ['is_pending' => 0], ['id' => $aid]);
                    Session::flash('success', 'Termin #' . $aid . ' wurde freigeschaltet.');
                }
                return Response::redirect('index.php?route=calendar-admin&tab=pending');
            }

            if ($act === 'save_config') {
                $validRoles = array_map(static fn(array $r): string => (string)$r['slug'], $app->roles()->all());
                if (!in_array('guest', $validRoles, true)) {
                    $validRoles[] = 'guest';
                }
                $pick = static function (string $k, string $fb) use ($request, $validRoles): string {
                    $v = strtolower(trim($request->postString($k, $fb)));
                    return in_array($v, $validRoles, true) ? $v : $fb;
                };
                $newCfg = [
                    'min_role_view'    => $pick('min_role_view', 'guest'),
                    'min_role_create'  => $pick('min_role_create', 'member'),
                    'min_role_edit'    => $pick('min_role_edit', 'mod'),
                    'min_role_delete'  => $pick('min_role_delete', 'admin'),
                    'min_role_rsvp'    => $pick('min_role_rsvp', 'user'),
                    'show_author'      => $request->postInt('show_author', 0) === 1 ? 1 : 0,
                    'require_approval' => $pendingCnt > 0 ? (int)$cfg['require_approval'] : ($request->postInt('require_approval', 0) === 1 ? 1 : 0),
                    'notify_pm_ids'    => trim($request->postString('notify_pm_ids')),
                    'show_wars'        => $request->postInt('show_wars', 0) === 1 ? 1 : 0,
                    'show_tournaments' => $request->postInt('show_tournaments', 0) === 1 ? 1 : 0,
                    'max_per_page'     => max(5, min(200, $request->postInt('max_per_page', 25))),
                    'guest_captcha'    => $request->postInt('guest_captcha', 0) === 1 ? 1 : 0,
                ];
                CalendarService::saveConfig($db, $app->config(), $newCfg);
                Session::flash('success', 'Eventkalender-Einstellungen wurden gespeichert.');
                return Response::redirect('index.php?route=calendar-admin&tab=config');
            }
        }

        $totalCnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table(CalendarService::TABLE_EVENTS)) ?? 0);
        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';

        $body = '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">'
            . '<a href="index.php?route=calendar-admin&amp;tab=events" class="mnc-btn mnc-btn-sm' . ($tab === 'events' ? ' mnc-btn-primary' : '') . '">Termine verwalten (' . $totalCnt . ')</a>'
            . '<a href="index.php?route=calendar-admin&amp;tab=pending" class="mnc-btn mnc-btn-sm' . ($tab === 'pending' ? ' mnc-btn-primary' : '') . '">Freischaltung (' . $pendingCnt . ' wartend)</a>'
            . '<a href="index.php?route=calendar-admin&amp;tab=config" class="mnc-btn mnc-btn-sm' . ($tab === 'config' ? ' mnc-btn-primary' : '') . '">Konfiguration</a>'
            . '<a href="../index.php?route=calendar" target="_blank" rel="noopener" class="mnc-btn mnc-btn-sm" style="margin-left:auto;">' . Icons::svg('globe', 13) . ' Frontend öffnen</a>'
            . '</div>';

        // TAB 1: Termine verwalten
        if ($tab === 'events') {
            $editId = max(0, $request->getInt('edit', 0));
            $er = $editId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' WHERE id = ? LIMIT 1', [$editId]) : null;
            if ($er === null) {
                $er = ['id' => 0, 'ev_day' => (int)date('j'), 'ev_month' => (int)date('n'), 'ev_year' => (int)date('Y'), 'title' => '', 'location' => '', 'time_text' => '', 'repeat_type' => 'e', 'ext_link' => '', 'rsvp_enabled' => 1, 'is_important' => 0, 'is_pending' => 0];
            }
            $fRep = (string)$er['repeat_type'];

            $body .= '<div class="mnc-card" style="margin-bottom:14px;"><h2>' . ((int)$er['id'] > 0 ? 'Termin #' . (int)$er['id'] . ' bearbeiten' : 'Neuen Termin anlegen') . '</h2>'
                . '<form method="post" action="index.php?route=calendar-admin&amp;tab=events" style="padding:12px;">'
                . $csrf . '<input type="hidden" name="acp_action" value="save_event"><input type="hidden" name="termin_id" value="' . (int)$er['id'] . '">'
                . '<table class="mnc-table"><tbody>'
                . '<tr><td style="width:26%;"><strong>Datum &amp; Uhrzeit</strong></td><td>'
                . '<input type="number" name="day" value="' . (int)$er['ev_day'] . '" min="1" max="31" style="width:58px;"> . '
                . '<input type="number" name="month" value="' . (int)$er['ev_month'] . '" min="1" max="12" style="width:58px;"> . '
                . '<input type="number" name="year" value="' . (int)$er['ev_year'] . '" min="1970" max="2040" style="width:76px;"> &nbsp; '
                . 'Uhrzeit: <input type="text" name="termin_zeit" value="' . $e((string)$er['time_text']) . '" placeholder="20:00 Uhr" style="width:120px;"></td></tr>'
                . '<tr><td><strong>Beschreibung *</strong></td><td><input type="text" name="termin_text" value="' . $e((string)$er['title']) . '" maxlength="250" required style="width:96%;"></td></tr>'
                . '<tr><td><strong>Ort &amp; Wiederholung</strong></td><td><input type="text" name="termin_ort" value="' . $e((string)$er['location']) . '" maxlength="100" style="width:220px;"> &nbsp; '
                . 'Typ: <select name="termin_repeat"><option value="e"' . ($fRep === 'e' ? ' selected' : '') . '>Einmalig</option><option value="w"' . ($fRep === 'w' ? ' selected' : '') . '>Wöchentlich</option><option value="m"' . ($fRep === 'm' ? ' selected' : '') . '>Monatlich</option><option value="j"' . ($fRep === 'j' ? ' selected' : '') . '>Jährlich</option></select></td></tr>'
                . '<tr><td><strong>Link &amp; Optionen</strong></td><td><input type="text" name="termin_link" value="' . $e((string)$er['ext_link']) . '" placeholder="https://…" style="width:240px;"> &nbsp; '
                . '<label><input type="checkbox" name="termin_zusage" value="1"' . ((int)$er['rsvp_enabled'] === 1 ? ' checked' : '') . '> Zusage</label> &nbsp; '
                . '<label><input type="checkbox" name="termin_wichtig" value="1"' . ((int)$er['is_important'] === 1 ? ' checked' : '') . '> Wichtig</label> &nbsp; '
                . '<label><input type="checkbox" name="termin_pending" value="1"' . ((int)$er['is_pending'] === 1 ? ' checked' : '') . '> Wartend (inaktiv)</label></td></tr>'
                . '</tbody></table>'
                . '<div style="margin-top:10px;text-align:center;"><button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">' . ((int)$er['id'] > 0 ? 'Speichern' : 'Termin anlegen') . '</button>'
                . ((int)$er['id'] > 0 ? ' <a href="index.php?route=calendar-admin&amp;tab=events" class="mnc-btn mnc-btn-sm">Abbrechen</a>' : '') . '</div>'
                . '</form></div>';

            $all = $db->fetchAll('SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' ORDER BY id DESC LIMIT 200');
            $rows = '';
            foreach ($all as $ev) {
                $tid = (int)$ev['id'];
                $isAct = (int)$ev['is_pending'] === 0;
                $rows .= '<tr>'
                    . '<td style="text-align:center;">#' . $tid . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . sprintf('%02d.%02d.%d', (int)$ev['ev_day'], (int)$ev['ev_month'], (int)$ev['ev_year']) . '</td>'
                    . '<td><strong>' . $e((string)$ev['title']) . '</strong>' . ((string)$ev['location'] !== '' ? ' <span class="mnc-muted">(' . $e((string)$ev['location']) . ')</span>' : '') . '</td>'
                    . '<td style="text-align:center;">' . $e(CalendarService::repeatLabel((string)$ev['repeat_type'])) . '</td>'
                    . '<td style="text-align:center;" title="' . ($isAct ? 'Aktiv' : 'Wartend') . '">' . Icons::svg($isAct ? 'check-circle' : 'x', 15) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">'
                    . '<a href="index.php?route=calendar-admin&amp;tab=events&amp;edit=' . $tid . '" style="display:inline-flex;padding:2px;vertical-align:middle;" title="Bearbeiten">' . Icons::svg('edit', 15) . '</a> '
                    . '<button type="submit" name="acp_action" value="delete_event" onclick="if(!confirm(\'Termin #' . $tid . ' wirklich löschen?\'))return false;this.form.elements[\'event_id\'].value=' . $tid . ';" style="border:0;background:transparent;cursor:pointer;padding:2px;vertical-align:middle;" title="Löschen">' . Icons::svg('delete-circle', 15) . '</button>'
                    . '</td></tr>';
            }
            if ($rows === '') {
                $rows = '<tr><td colspan="6" style="text-align:center;padding:14px;" class="mnc-muted">Noch keine Termine vorhanden.</td></tr>';
            }
            $body .= '<div class="mnc-card"><form method="post" action="index.php?route=calendar-admin&amp;tab=events">'
                . $csrf . '<input type="hidden" name="event_id" value="0">'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="text-align:center;">ID</th><th style="text-align:center;">Datum</th><th>Beschreibung</th><th style="text-align:center;">Typ</th><th style="text-align:center;">Status</th><th style="text-align:center;">Aktion</th></tr></thead><tbody>'
                . $rows . '</tbody></table></div></form></div>';
        }

        // TAB 2: Freischaltung
        elseif ($tab === 'pending') {
            $pending = $db->fetchAll('SELECT * FROM ' . $db->table(CalendarService::TABLE_EVENTS) . ' WHERE is_pending = 1 ORDER BY created_at DESC');
            $rows = '';
            foreach ($pending as $ev) {
                $tid = (int)$ev['id'];
                $rows .= '<tr>'
                    . '<td style="text-align:center;white-space:nowrap;">' . sprintf('%02d.%02d.%d', (int)$ev['ev_day'], (int)$ev['ev_month'], (int)$ev['ev_year']) . '</td>'
                    . '<td><strong>' . $e((string)$ev['title']) . '</strong></td>'
                    . '<td class="mnc-muted">' . $e((string)$ev['location']) . '</td>'
                    . '<td class="mnc-muted" style="text-align:center;">' . ((int)$ev['created_at'] > 0 ? date('d.m.Y H:i', (int)$ev['created_at']) : '–') . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">'
                    . '<button type="submit" name="acp_action" value="approve_event" onclick="this.form.elements[\'event_id\'].value=' . $tid . ';" style="border:0;background:transparent;cursor:pointer;padding:2px;" title="Freischalten">' . Icons::svg('check-circle', 16) . '</button> '
                    . '<button type="submit" name="acp_action" value="delete_event" onclick="if(!confirm(\'Termin ablehnen und löschen?\'))return false;this.form.elements[\'event_id\'].value=' . $tid . ';" style="border:0;background:transparent;cursor:pointer;padding:2px;" title="Ablehnen &amp; Löschen">' . Icons::svg('delete-circle', 16) . '</button>'
                    . '</td></tr>';
            }
            if ($rows === '') {
                $rows = '<tr><td colspan="5" style="text-align:center;padding:14px;" class="mnc-muted">Derzeit warten keine Termine auf Freischaltung.</td></tr>';
            }
            $body .= '<div class="mnc-card"><form method="post" action="index.php?route=calendar-admin&amp;tab=pending">'
                . $csrf . '<input type="hidden" name="event_id" value="0">'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><thead><tr><th style="text-align:center;">Datum</th><th>Beschreibung</th><th>Ort</th><th style="text-align:center;">Eingetragen</th><th style="text-align:center;">Aktion</th></tr></thead><tbody>'
                . $rows . '</tbody></table></div></form></div>';
        }

        // TAB 3: Konfiguration
        else {
            $roles = $app->roles()->all();
            $roleOpts = static function (string $selected) use ($roles, $e): string {
                $sel = strtolower(trim($selected));
                $out = '<option value="guest"' . ($sel === 'guest' ? ' selected' : '') . '>Gäste (alle Besucher)</option>';
                foreach ($roles as $r) {
                    $slug = (string)$r['slug'];
                    if ($slug === 'guest' || $slug === 'banned') {
                        continue;
                    }
                    $out .= '<option value="' . $e($slug) . '"' . ($sel === $slug ? ' selected' : '') . '>' . $e((string)$r['label']) . '</option>';
                }
                return $out;
            };
            $head = static fn(string $t): string => '<tr><th colspan="2" style="background:var(--mnc-primary,#1f3d2d);color:#fff;text-align:left;padding:7px 12px;">' . $t . '</th></tr>';

            $body .= '<div class="mnc-card"><form method="post" action="index.php?route=calendar-admin&amp;tab=config">'
                . $csrf . '<input type="hidden" name="acp_action" value="save_config">'
                . '<div class="mnc-table-wrap"><table class="mnc-table"><tbody>'
                . $head('Benutzerrechte')
                . '<tr><td style="width:42%;"><strong>Kalender ansehen ab</strong></td><td><select name="min_role_view">' . $roleOpts((string)$cfg['min_role_view']) . '</select></td></tr>'
                . '<tr><td><strong>Termine eintragen ab</strong></td><td><select name="min_role_create">' . $roleOpts((string)$cfg['min_role_create']) . '</select></td></tr>'
                . '<tr><td><strong>Termine bearbeiten ab (außer Ersteller)</strong></td><td><select name="min_role_edit">' . $roleOpts((string)$cfg['min_role_edit']) . '</select></td></tr>'
                . '<tr><td><strong>Termine löschen ab (außer Ersteller)</strong></td><td><select name="min_role_delete">' . $roleOpts((string)$cfg['min_role_delete']) . '</select></td></tr>'
                . '<tr><td><strong>Zusage-/Absage-System nutzen ab</strong></td><td><select name="min_role_rsvp">' . $roleOpts((string)$cfg['min_role_rsvp']) . '</select></td></tr>'
                . $head('Anzeige &amp; Integrationen')
                . '<tr><td><strong>Ersteller-Namen anzeigen</strong></td><td><label><input type="checkbox" name="show_author" value="1"' . ((int)$cfg['show_author'] === 1 ? ' checked' : '') . '> Ja, Benutzernamen in Statusfarbe anzeigen</label></td></tr>'
                . '<tr><td><strong>Freischaltung neuer Termine</strong></td><td><label><input type="checkbox" name="require_approval" value="1"' . ((int)$cfg['require_approval'] === 1 ? ' checked' : '') . ($pendingCnt > 0 ? ' disabled' : '') . '> Neue Termine erst nach Admin-Freigabe anzeigen</label>' . ($pendingCnt > 0 ? '<div style="color:#dc2626;font-size:11.5px;">Bitte zuerst die ' . $pendingCnt . ' wartenden Termine freischalten oder löschen.</div>' : '') . '</td></tr>'
                . '<tr><td><strong>Clanwars im Kalender anzeigen</strong></td><td><label><input type="checkbox" name="show_wars" value="1"' . ((int)$cfg['show_wars'] === 1 ? ' checked' : '') . '> Aktive Clanwar-Termine automatisch einblenden</label></td></tr>'
                . '<tr><td><strong>Turniere im Kalender anzeigen</strong></td><td><label><input type="checkbox" name="show_tournaments" value="1"' . ((int)$cfg['show_tournaments'] === 1 ? ' checked' : '') . '> Aktive Turniere automatisch einblenden</label></td></tr>'
                . '<tr><td><strong>Spamschutz (Captcha) für Gäste</strong></td><td><label><input type="checkbox" name="guest_captcha" value="1"' . ((int)$cfg['guest_captcha'] === 1 ? ' checked' : '') . '> Sicherheitsabfrage beim Eintragen prüfen</label></td></tr>'
                . '<tr><td><strong>Max. Einträge pro Seite</strong></td><td><input type="number" name="max_per_page" value="' . (int)$cfg['max_per_page'] . '" min="5" max="200" style="width:80px;"></td></tr>'
                . '<tr><td style="vertical-align:top;"><strong>PN-Benachrichtigung an User-IDs</strong><br><span class="mnc-muted" style="font-size:11.5px;">Eine Benutzer-ID pro Zeile (z. B. 1)</span></td><td><textarea name="notify_pm_ids" rows="3" style="width:220px;">' . $e((string)$cfg['notify_pm_ids']) . '</textarea></td></tr>'
                . '</tbody></table></div>'
                . '<div style="padding:12px;text-align:center;border-top:1px solid var(--mnc-border);"><button type="submit" class="mnc-btn mnc-btn-primary">Einstellungen speichern</button></div>'
                . '</form></div>';
        }

        return Response::html($admin->view()->render('layout', ['pageTitle' => 'Eventkalender', 'content' => $body]));
    }

    // =========================================================================
    // 4. FRONTEND-CSS (INJIZIERT ÜBER layout.before_header)
    // =========================================================================

    private static function frontendCss(): string
    {
        return '<style id="mnc-cal-styles">'
            // Rechte Seitenbox Mini-Kalender
            . '.mnc-cal-mini-wrap{font-size:11px;line-height:1.3;}'
            . '.mnc-cal-mini{width:100%;border-collapse:separate;border-spacing:2px;text-align:center;}'
            . '.mnc-cal-mh{background:var(--mnc-primary,#235337);color:#fff;font-weight:700;padding:4px 2px;border-radius:3px;}'
            . '.mnc-cal-mh a{color:#fff !important;text-decoration:none;display:block;}'
            . '.mnc-cal-wd{background:var(--mnc-surface-alt,#dcebe1);color:var(--mnc-text,#1a472a);font-weight:700;padding:3px 0;border-radius:2px;font-size:10.5px;}'
            . '.mnc-cal-d{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#d8e5dd);border-radius:2px;padding:2px 1px;vertical-align:top;}'
            . '.mnc-cal-d.is-we{background:var(--mnc-surface-alt,#eef5f0);}'
            . '.mnc-cal-d.is-today{background:var(--mnc-tint-soft,rgba(34,197,94,.18));border:1.5px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));font-weight:800;}'
            . '.mnc-cal-d a{text-decoration:none;color:inherit;display:block;font-size:11px;}'
            . '.mnc-cal-d.has-ev a{font-weight:800;}'
            . '.mnc-cal-empty{border:0;background:transparent;}'
            . '.mnc-cal-dots{height:7px;line-height:7px;overflow:hidden;}'
            . '.mnc-cal-dot{display:inline-block;width:6px;height:6px;border-radius:50%;margin:0 1px;vertical-align:middle;}'
            . '.mnc-cal-legend{margin-top:6px;text-align:center;font-size:10.5px;opacity:.88;line-height:1.5;}'
            . '.mnc-cal-mini-links{margin-top:3px;text-align:center;font-size:11px;}'
            . '.mnc-cal-mini-links a{color:var(--mnc-primary,#1f7a38);text-decoration:none;font-weight:600;}'
            . '.mnc-cal-mini-links a:hover{text-decoration:underline;}'
            // Frontend-Hauptbereich
            . '.mnc-cal-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#1b6b28 0%,#10451a 100%));border-bottom:2px solid var(--mnc-accent,#4ad660);color:#fff;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;}'
            . '.mnc-cal-kicker{font-size:10.5px;opacity:.85;text-transform:uppercase;letter-spacing:.4px;}'
            . '.mnc-cal-title{margin:2px 0 0;font-size:1.15rem;color:#fff !important;display:flex;align-items:center;gap:7px;}'
            . '.mnc-cal-hero-r{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-cal-hero-badge{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.32);padding:3px 10px;border-radius:999px;font-size:11.5px;font-weight:700;color:#fff;}'
            . '.mnc-cal-cta{background:#4ad660;color:#0e2415 !important;border:1px solid #7be88d;padding:5px 11px;border-radius:4px;font-size:12px;font-weight:800;text-decoration:none !important;}'
            . '.mnc-cal-strip{background:var(--mnc-surface-alt,#eaf2ed);border-bottom:1px solid var(--mnc-border,#cbdcd1);padding:8px 14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;}'
            . '.mnc-cal-tabs{display:flex;gap:6px;flex-wrap:wrap;}'
            . '.mnc-cal-tab{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#bfd3c6);color:var(--mnc-text,#243b2d) !important;padding:4px 10px;border-radius:4px;font-size:12px;font-weight:600;text-decoration:none !important;}'
            . '.mnc-cal-tab.is-active{background:var(--mnc-primary,#1e6b32);color:#fff !important;border-color:var(--mnc-primary,#165125);}'
            . '.mnc-cal-body{padding:14px;}'
            . '.mnc-cal-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:9px;margin-bottom:12px;}'
            . '.mnc-cal-kpi{background:var(--mnc-surface-alt,#f4f8f5);border:1px solid var(--mnc-border,#d2e0d7);border-top:3px solid var(--mnc-primary,#2b7a40);border-radius:5px;padding:8px;text-align:center;}'
            . '.mnc-cal-kpi .v{font-size:1.25rem;font-weight:800;}'
            . '.mnc-cal-kpi .l{font-size:11px;opacity:.75;}'
            . '.mnc-cal-mempty{display:flex;align-items:center;gap:8px;padding:7px 11px;margin-bottom:6px;background:var(--mnc-surface-alt,#f5f8f6);border:1px solid var(--mnc-border,#d8e4dc);border-radius:4px;font-size:12.5px;}'
            . '.mnc-cal-mempty.is-now,.mnc-cal-panel.is-now{border-color:var(--mnc-primary,#2b7a40);}'
            . '.mnc-cal-panel{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#d2e0d7);border-radius:5px;margin-bottom:12px;overflow:hidden;}'
            . '.mnc-cal-phead{background:var(--mnc-surface-alt,#ecf4ef);border-bottom:1px solid var(--mnc-border,#d2e0d7);padding:7px 12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;font-size:13px;}'
            . '.mnc-cal-datechip{display:inline-block;padding:2px 8px;border-radius:999px;background:rgba(34,197,94,.14);color:var(--mnc-primary,#166534);border:1px solid rgba(34,197,94,.38);font-size:11.5px;font-weight:700;text-decoration:none;}'
            . '.mnc-cal-datechip.is-war{background:rgba(249,115,22,.14);color:#c2410c;border-color:rgba(249,115,22,.4);}'
            . '.mnc-cal-datechip.is-tur{background:rgba(6,182,212,.14);color:#0e7490;border-color:rgba(6,182,212,.4);}'
            . '.mnc-cal-datechip.is-today{background:#16a34a;color:#fff !important;border-color:#15803d;}'
            . '.mnc-cal-pill{display:inline-block;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:700;}'
            . '.mnc-cal-pill.is-ok{background:#dcfce7;color:#166534;border:1px solid #86efac;}'
            . '.mnc-cal-pill.is-ka{background:#fef3c7;color:#92400e;border:1px solid #fcd34d;}'
            . '.mnc-cal-pill.is-no{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}'
            . '.mnc-cal-pill.is-imp{background:#fce7f3;color:#9d174d;border:1px solid #f9a8d4;}'
            . '.mnc-cal-pill.is-war{background:#ffedd5;color:#9a3412;border:1px solid #fdba74;}'
            . '.mnc-cal-pill.is-tur{background:#cffafe;color:#155e75;border:1px solid #67e8f9;}'
            . '.mnc-cal-pill.is-std{background:var(--mnc-surface-alt,#f1f5f9);color:var(--mnc-text,#334155);border:1px solid var(--mnc-border,#cbd5e1);}'
            . '.mnc-cal-pills{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;}'
            . '.mnc-cal-fpill{padding:4px 11px;border-radius:999px;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#fff);color:var(--mnc-text,#334155) !important;font-size:12px;font-weight:600;text-decoration:none !important;}'
            . '.mnc-cal-fpill.is-active{background:var(--mnc-primary,#1e6b32);color:#fff !important;border-color:var(--mnc-primary,#165125);}'
            . '.mnc-cal-metagrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;margin-bottom:10px;}'
            . '.mnc-cal-meta{background:var(--mnc-surface-alt,#f3f8f5);border:1px solid var(--mnc-border,#d5e3da);border-radius:4px;padding:6px 9px;font-size:12px;}'
            . '.mnc-cal-meta span{display:block;font-size:10.5px;opacity:.7;}'
            . '.mnc-cal-rsvp{border-top:1px solid var(--mnc-border,#d5e3da);padding-top:10px;margin-top:8px;}'
            . '.mnc-cal-bdchip{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:999px;background:var(--mnc-surface-alt,#eef7f1);border:1px solid var(--mnc-border,#c7dfd0);font-size:12.5px;}'
            . '.mnc-cal-empty-box{text-align:center;padding:24px 14px;background:var(--mnc-surface-alt,#f5f8f6);border:1px dashed var(--mnc-border,#cbd5e1);border-radius:6px;margin-bottom:12px;}'
            . '.mnc-cal-form{display:grid;gap:10px;}'
            . '.mnc-cal-fgrid{display:grid;grid-template-columns:1fr 1fr;gap:10px;}'
            . '.mnc-cal-panel .mnc-table-wrap{overflow-x:auto;max-width:100%;}'
            . '@media(max-width:640px){.mnc-cal-fgrid{grid-template-columns:1fr;}.mnc-cal-panel .mnc-table{font-size:11.5px;}.mnc-cal-panel .mnc-table th,.mnc-cal-panel .mnc-table td{padding:6px 5px;}.mnc-cal-panel .mnc-table th:nth-child(2),.mnc-cal-panel .mnc-table td:nth-child(2),.mnc-cal-panel .mnc-table th:nth-child(5),.mnc-cal-panel .mnc-table td:nth-child(5){display:none;}}'
            . '.mnc-cal-ico-btn{display:inline-flex;align-items:center;justify-content:center;border:0;background:transparent;padding:2px;cursor:pointer;line-height:0;vertical-align:middle;}'
            . '</style>';
    }
}
