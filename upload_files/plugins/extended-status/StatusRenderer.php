<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ExtendedStatus;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Flags;
use MyNextCMS\Services\Icons;

/**
 * Clean-Room Renderer für AddOn #25 „Erweiterte Status-Navbox 2.0“ (Navbox-Akkordeon, Detailseite & 2-Tab-ACP).
 */
final class StatusRenderer
{
    private static bool $navboxAssetsEmitted = false;

    /**
     * Rendert die klappbare Erweiterte Status-Navbox (1:1 alle 5 Akkordeon-Sektionen).
     *
     * @param array<string, mixed> $cfg
     */
    public static function renderNavbox(App $app, array $cfg, string $zone = 'left'): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $data = StatusService::collectData($app, $cfg);
        $uidPref = 'mncEs' . random_int(100, 999) . '_';
        $me = $app->auth()->user();

        $canDetails = $app->auth()->hasMinRole((string)$cfg['details_min_role']);
        $headerHtml = '';

        // Persönliche Begrüßung + Online-Dauer (nur für eingeloggte Nutzer)
        if ($me !== null) {
            $meUid = (int)($me['id'] ?? 0);
            if ((int)($_SESSION['mnc_es_uid'] ?? 0) !== $meUid || (int)($_SESSION['mnc_es_since'] ?? 0) <= 0) {
                $_SESSION['mnc_es_uid'] = $meUid;
                $_SESSION['mnc_es_since'] = time();
            }
            $sinceTs = (int)$_SESSION['mnc_es_since'];
            $minsOnline = max(1, (int)floor((time() - $sinceTs) / 60));
            $headerHtml .= '<div class="mnc-es-greet">'
                . '<div class="mnc-es-hello">Hallo ' . $e((string)$me['username']) . ',</div>'
                . '<div class="mnc-es-since">' . $minsOnline . ' Min. online seit ' . date('H:i', $sinceTs) . '</div>'
                . '</div>';
        }
        // 3 kleine wehende Clean-Room-SVG-Flaggen mittig (GB / FR / DE)
        $headerHtml .= '<div class="mnc-es-flags">'
            . '<span class="mnc-es-flag-wave">' . Flags::svg('GB', 20) . '</span>'
            . '<span class="mnc-es-flag-wave">' . Flags::svg('FR', 20) . '</span>'
            . '<span class="mnc-es-flag-wave">' . Flags::svg('DE', 20) . '</span>'
            . '</div>';

        $pmIconSvg = '<svg class="mnc-es-pmico" width="14" height="12" viewBox="0 0 18 14" aria-hidden="true">'
            . '<rect x="0.8" y="1.2" width="13.2" height="9.8" rx="1.4" fill="#eef6ff" stroke="#4b79a8" stroke-width="1.2"/>'
            . '<path d="M1.2 2l6.2 4.6L13.6 2" fill="none" stroke="#4b79a8" stroke-width="1.15" stroke-linejoin="round"/>'
            . '<path d="M9.6 9.4h4.2V7.2l3.4 3-3.4 3v-2.2H9.6z" fill="#22c55e" stroke="#15803d" stroke-width="0.7" stroke-linejoin="round"/>'
            . '</svg>';

        $sections = '';

        $renderAccordion = static function (string $id, string $title, string $innerHtml, bool $isOpen) use ($e): string {
            $btnCls = $isOpen ? 'mnc-es-toggle is-open' : 'mnc-es-toggle';
            $bodyStyle = $isOpen ? '' : ' style="display:none;"';
            return '<div class="mnc-es-sec">'
                . '<button type="button" class="' . $btnCls . '" data-es-target="' . $e($id) . '" aria-expanded="' . ($isOpen ? 'true' : 'false') . '">'
                . '<span class="mnc-es-pm" aria-hidden="true">' . ($isOpen ? '−' : '+') . '</span>'
                . '<span class="mnc-es-stitle">' . $e($title) . '</span>'
                . '</button>'
                . '<div class="mnc-es-body" id="' . $e($id) . '"' . $bodyStyle . '>' . $innerHtml . '</div>'
                . '</div>';
        };

        // 1) Jetzt Online (N) – offen & rahmenlos im 1:1-Stil mit rechtsbündigem User-Icon & PN-Icons links vor jedem User
        if (!empty($cfg['show_now_online'])) {
            $body = '';
            $showEmpty = !empty($cfg['show_empty_roles']);
            foreach ($data['role_groups'] as $grp) {
                $users = $grp['users'];
                if ($users === [] && !$showEmpty) {
                    continue;
                }
                $body .= '<div class="mnc-es-rhead">' . $e((string)$grp['label']) . '</div>';
                if ($users !== []) {
                    $uRows = '';
                    foreach ($users as $u) {
                        $uid = (int)$u['id'];
                        $uName = (string)$u['username'];
                        $pmLink = $me !== null
                            ? '<a class="mnc-es-pmlnk" href="index.php?route=pm-compose&amp;to=' . $uid . '" title="Private Nachricht an ' . $e($uName) . '">' . $pmIconSvg . '</a>'
                            : '<span class="mnc-es-pmlnk" aria-hidden="true">' . $pmIconSvg . '</span>';
                        $uLink = $sc->renderUsername(
                            $uName,
                            (string)$u['role_slug'],
                            $zone,
                            'index.php?route=profile&id=' . $uid,
                            !empty($u['is_main_admin'])
                        );
                        $uRows .= '<div class="mnc-es-urow">' . $pmLink . '<span class="mnc-es-uname">' . $uLink . '</span></div>';
                    }
                    $body .= '<div class="mnc-es-ulist">' . $uRows . '</div>';
                }
            }
            $body .= '<div class="mnc-es-rhead">Gäste Online</div>'
                . '<div class="mnc-es-gcnt">' . StatusService::fmt((int)$data['guests_online']) . '</div>';

            $nowId = $uidPref . 'now';
            $nowOpen = !empty($cfg['open_now_online']);
            $sections .= '<div class="mnc-es-now">'
                . '<button type="button" class="mnc-es-now-head' . ($nowOpen ? ' is-open' : '') . '" data-es-target="' . $e($nowId) . '" aria-expanded="' . ($nowOpen ? 'true' : 'false') . '">'
                . '<span class="mnc-es-now-sp" aria-hidden="true"></span>'
                . '<span class="mnc-es-now-txt">Jetzt Online (' . (int)$data['online_users_count'] . ')</span>'
                . '<span class="mnc-es-now-ico" aria-hidden="true">' . Icons::svg('user', 15) . '</span>'
                . '</button>'
                . '<div class="mnc-es-now-body" id="' . $e($nowId) . '"' . ($nowOpen ? '' : ' style="display:none;"') . '>' . $body . '</div>'
                . '</div>';
        }

        // 2) Zuletzt Online (N)
        if (!empty($cfg['show_last_online'])) {
            $body = '';
            if ($data['last_online_days'] === []) {
                $body = '<div class="mnc-es-empty">Keine aktuellen Aktivitäten.</div>';
            } else {
                foreach ($data['last_online_days'] as $day) {
                    $body .= '<div class="mnc-es-rhead">' . $e((string)$day['heading']) . '</div>';
                    foreach ($day['users'] as $u) {
                        $tStr = date('H:i', (int)$u['last_activity_at']);
                        $uHtml = $sc->renderUsername(
                            (string)$u['username'],
                            (string)$u['role_slug'],
                            $zone,
                            'index.php?route=profile&id=' . (int)$u['id'],
                            !empty($u['is_main_admin'])
                        );
                        $body .= '<div class="mnc-es-lrow"><span class="mnc-es-ltime">' . $tStr . '</span><span class="mnc-es-lname">' . $uHtml . '</span></div>';
                    }
                }
            }
            $sections .= $renderAccordion(
                $uidPref . 'last',
                'Zuletzt Online (' . (int)$data['last_online_count'] . ')',
                $body,
                !empty($cfg['open_last_online'])
            );
        }

        // 3) Besucher & Mitglieder
        if (!empty($cfg['show_visitors'])) {
            $v = $data['visitors'];
            $uInfo = $data['users'];
            $recTip = $v['record_date'] !== '' ? (' title="Rekord am ' . $e((string)$v['record_date']) . '"') : '';
            $kv = static fn(string $lbl, string $val, string $attr = ''): string =>
                '<div class="mnc-es-kv"' . $attr . '><span>' . $lbl . '</span><strong>' . $val . '</strong></div>';

            $body = $kv('Heute:', StatusService::fmt((int)$v['today']))
                . $kv('Gestern:', StatusService::fmt((int)$v['yesterday']))
                . $kv('Rekord:', StatusService::fmt((int)$v['record']), $recTip)
                . $kv('Gesamt:', StatusService::fmt((int)$v['total']));

            if ($canDetails) {
                $body .= '<div class="mnc-es-kv"><span>Details:</span><a href="index.php?route=status-details" class="mnc-es-dlink">anzeigen</a></div>';
            }

            $body .= '<div class="mnc-es-sep"></div>'
                . $kv('Alle User:', StatusService::fmt((int)$uInfo['total']));

            if (is_array($uInfo['newest_user'])) {
                $nu = $uInfo['newest_user'];
                $nuHtml = $sc->renderUsername((string)$nu['username'], (string)$nu['role_slug'], $zone, 'index.php?route=profile&id=' . (int)$nu['id'], !empty($nu['is_main_admin']));
                $body .= '<div class="mnc-es-kv is-stack"><span>Neuster User:</span><span>' . $nuHtml . '</span></div>';
            }
            if (is_array($uInfo['newest_member'])) {
                $nm = $uInfo['newest_member'];
                $nmHtml = $sc->renderUsername((string)$nm['username'], (string)$nm['role_slug'], $zone, 'index.php?route=profile&id=' . (int)$nm['id'], !empty($nm['is_main_admin']));
                $body .= '<div class="mnc-es-kv is-stack"><span>Neuster Member:</span><span>' . $nmHtml . '</span></div>';
            }

            $sections .= $renderAccordion(
                $uidPref . 'vis',
                'Besucher',
                $body,
                !empty($cfg['open_visitors'])
            );
        }

        // 4) Seitenzugriffe
        if (!empty($cfg['show_pageviews'])) {
            $pv = $data['pageviews'];
            $kv = static fn(string $lbl, string $val): string =>
                '<div class="mnc-es-kv"><span>' . $lbl . '</span><strong>' . $val . '</strong></div>';
            $body = $kv('Heute:', StatusService::fmt((int)$pv['today']))
                . $kv('Gestern:', StatusService::fmt((int)$pv['yesterday']))
                . $kv('Gesamt:', StatusService::fmt((int)$pv['total']))
                . '<div class="mnc-es-sep"></div>'
                . $kv('Online seit:', $e((string)$pv['online_since']));

            $sections .= $renderAccordion(
                $uidPref . 'pv',
                'Seitenzugriffe',
                $body,
                !empty($cfg['open_pageviews'])
            );
        }

        // 5) Content-Stats
        if (!empty($cfg['show_content_stats']) && $data['content_stats'] !== []) {
            $body = '';
            foreach ($data['content_stats'] as $blk) {
                $body .= '<div class="mnc-es-rhead"><a href="' . $e((string)$blk['url']) . '">' . $e((string)$blk['title']) . '</a></div>';
                foreach ($blk['rows'] as $row) {
                    $body .= '<div class="mnc-es-kv"><span>' . $e((string)$row['label']) . '</span><strong>' . $e((string)$row['value']) . '</strong></div>';
                }
            }
            $sections .= $renderAccordion(
                $uidPref . 'cs',
                'Content-Stats',
                $body,
                !empty($cfg['open_content_stats'])
            );
        }

        $assets = '';
        if (!self::$navboxAssetsEmitted) {
            self::$navboxAssetsEmitted = true;
            $assets = self::navboxAssets();
        }

        return $assets . '<div class="mnc-es-box">' . $headerHtml . $sections . '</div>';
    }

    /**
     * Rendert die eigenständige Statistik-Detailseite `?route=status-details`.
     *
     * @param array<string, mixed> $cfg
     */
    public static function renderDetailsPage(App $app, array $cfg): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $data = StatusService::collectData($app, $cfg);
        $v = $data['visitors'];
        $pv = $data['pageviews'];
        $uInfo = $data['users'];

        $history = [];
        try {
            $history = array_reverse($app->statsAndBanners()->dailyHistory(14));
        } catch (\Throwable) {
            $history = [];
        }

        // Laufzeit seit online_since berechnen
        $sinceStr = (string)$pv['online_since'];
        $daysOnline = '';
        $sinceTs = strtotime($sinceStr);
        if ($sinceTs && $sinceTs < time()) {
            $dCnt = (int)floor((time() - $sinceTs) / 86400);
            $daysOnline = ' (' . StatusService::fmt($dCnt) . ' Tage)';
        }

        $kpis = '<div class="mnc-esd-kpis">'
            . '<div class="mnc-esd-kpi"><span>Besucher heute</span><strong>' . StatusService::fmt((int)$v['today']) . '</strong><small>Gestern: ' . StatusService::fmt((int)$v['yesterday']) . '</small></div>'
            . '<div class="mnc-esd-kpi"><span>Besucher-Rekord</span><strong style="color:#15803d;">' . StatusService::fmt((int)$v['record']) . '</strong><small>' . ($v['record_date'] !== '' ? 'am ' . $e((string)$v['record_date']) : 'All-Time') . '</small></div>'
            . '<div class="mnc-esd-kpi"><span>Besucher gesamt</span><strong>' . StatusService::fmt((int)$v['total']) . '</strong><small>Monat: ' . StatusService::fmt((int)$v['month']) . '</small></div>'
            . '<div class="mnc-esd-kpi"><span>Seitenzugriffe gesamt</span><strong>' . StatusService::fmt((int)$pv['total']) . '</strong><small>Heute: ' . StatusService::fmt((int)$pv['today']) . '</small></div>'
            . '<div class="mnc-esd-kpi"><span>Mitglieder</span><strong>' . StatusService::fmt((int)$uInfo['total']) . '</strong><small>Jetzt online: ' . (int)$data['online_users_count'] . ' + ' . (int)$data['guests_online'] . ' Gäste</small></div>'
            . '<div class="mnc-esd-kpi"><span>Online seit</span><strong>' . $e($sinceStr) . '</strong><small>' . ($daysOnline !== '' ? trim($daysOnline, ' ()') : 'Aktiv') . '</small></div>'
            . '</div>';

        // 14-Tage-Balkenchart (reines CSS, 0 CDNs)
        $chartHtml = '<p class="mnc-muted" style="margin:0;">Noch keine Tagesverlaufsdaten vorhanden.</p>';
        if ($history !== []) {
            $maxVis = 1;
            foreach ($history as $hr) {
                $maxVis = max($maxVis, (int)$hr['visitors']);
            }
            $bars = '';
            foreach ($history as $hr) {
                $vis = (int)$hr['visitors'];
                $pvs = (int)$hr['pageviews'];
                $pct = max(4, (int)round(($vis / $maxVis) * 100));
                $dLbl = date('d.m.', strtotime((string)$hr['stat_date']) ?: time());
                $bars .= '<div class="mnc-esd-barcol" title="' . $e((string)$hr['stat_date']) . ': ' . StatusService::fmt($vis) . ' Besucher · ' . StatusService::fmt($pvs) . ' Aufrufe">'
                    . '<span class="mnc-esd-barval">' . StatusService::fmt($vis) . '</span>'
                    . '<div class="mnc-esd-barwrap"><div class="mnc-esd-bar" style="height:' . $pct . '%;"></div></div>'
                    . '<span class="mnc-esd-barlbl">' . $e($dLbl) . '</span>'
                    . '</div>';
            }
            $chartHtml = '<div class="mnc-esd-chart">' . $bars . '</div>';
        }

        // Content-Stats-Karten
        $csCards = '';
        foreach ($data['content_stats'] as $blk) {
            $rHtml = '';
            foreach ($blk['rows'] as $row) {
                $rHtml .= '<div class="mnc-esd-crow"><span>' . $e((string)$row['label']) . '</span><strong>' . $e((string)$row['value']) . '</strong></div>';
            }
            $csCards .= '<div class="mnc-esd-ccard">'
                . '<div class="mnc-esd-chead"><a href="' . $e((string)$blk['url']) . '">' . $e((string)$blk['title']) . '</a></div>'
                . '<div class="mnc-esd-cbody">' . $rHtml . '</div>'
                . '</div>';
        }

        // Online & Zuletzt Online
        $onlineHtml = '';
        foreach ($data['role_groups'] as $grp) {
            if ($grp['users'] === []) {
                continue;
            }
            $links = [];
            foreach ($grp['users'] as $u) {
                $links[] = $sc->renderUsername((string)$u['username'], (string)$u['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$u['id'], !empty($u['is_main_admin']));
            }
            $onlineHtml .= '<div style="margin-bottom:5px;"><strong>' . $e((string)$grp['label']) . ':</strong> ' . implode(', ', $links) . '</div>';
        }
        if ($onlineHtml === '') {
            $onlineHtml = '<div class="mnc-muted">Derzeit keine registrierten Mitglieder sichtbar online.</div>';
        }
        $onlineHtml .= '<div style="margin-top:6px;"><strong>Gäste Online:</strong> ' . StatusService::fmt((int)$data['guests_online']) . '</div>';

        $lastHtml = '';
        foreach ($data['last_online_days'] as $day) {
            $items = [];
            foreach ($day['users'] as $u) {
                $items[] = '<span style="white-space:nowrap;">' . date('H:i', (int)$u['last_activity_at']) . ' '
                    . $sc->renderUsername((string)$u['username'], (string)$u['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$u['id'], !empty($u['is_main_admin']))
                    . '</span>';
            }
            $lastHtml .= '<div style="margin-bottom:6px;"><strong>' . $e((string)$day['heading']) . ':</strong> ' . implode(' · ', $items) . '</div>';
        }
        if ($lastHtml === '') {
            $lastHtml = '<div class="mnc-muted">Keine aktuellen Aktivitäten.</div>';
        }

        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        return '<style>'
            . '.mnc-esd-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px;margin-bottom:14px;}'
            . '.mnc-esd-kpi{background:var(--mnc-surface-alt,#f5faf6);border:1px solid var(--mnc-border,#cbd5e1);border-radius:8px;padding:10px 12px;text-align:center;}'
            . '.mnc-esd-kpi span{display:block;font-size:11px;color:var(--mnc-muted,#64748b);margin-bottom:3px;}'
            . '.mnc-esd-kpi strong{display:block;font-size:19px;font-weight:800;line-height:1.15;}'
            . '.mnc-esd-kpi small{display:block;font-size:10.5px;color:var(--mnc-muted,#64748b);margin-top:3px;}'
            . '.mnc-esd-chart{display:flex;align-items:flex-end;gap:6px;height:150px;padding:12px 8px 4px;background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#e2e8f0);border-radius:8px;overflow-x:auto;}'
            . '.mnc-esd-barcol{flex:1 1 36px;min-width:32px;display:flex;flex-direction:column;align-items:center;height:100%;}'
            . '.mnc-esd-barval{font-size:10px;font-weight:700;color:var(--mnc-muted,#475569);margin-bottom:3px;}'
            . '.mnc-esd-barwrap{flex:1;width:100%;display:flex;align-items:flex-end;justify-content:center;}'
            . '.mnc-esd-bar{width:70%;min-width:14px;background:var(--mnc-btn-grad,linear-gradient(180deg,#2ca043 0%,#166534 100%));border-radius:4px 4px 0 0;}'
            . '.mnc-esd-barlbl{font-size:10px;color:var(--mnc-muted,#64748b);margin-top:4px;}'
            . '.mnc-esd-cgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;}'
            . '.mnc-esd-ccard{border:1px solid var(--mnc-tint-border,var(--mnc-border,#cbd5e1));border-radius:7px;overflow:hidden;background:var(--mnc-surface,#fff);}'
            . '.mnc-esd-chead{background:var(--mnc-btn-grad,var(--mnc-primary,#166534));color:#fff;font-weight:700;font-size:12px;padding:6px 10px;}'
            . '.mnc-esd-chead a{color:#fff;text-decoration:none;}'
            . '.mnc-esd-cbody{padding:7px 10px;font-size:12px;}'
            . '.mnc-esd-crow{display:flex;justify-content:space-between;gap:8px;padding:2px 0;}'
            . '</style>'
            . '<div class="mnc-card" style="padding:16px;">'
            . '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;border-bottom:2px solid var(--mnc-tint-accent,var(--mnc-primary,#22c55e));padding-bottom:8px;margin-bottom:14px;">'
            . '<h1 style="margin:0;font-size:18px;display:flex;align-items:center;gap:7px;">' . Icons::svg('bar-chart', 18) . ' Portal-Status &amp; Besucher-Statistiken – ' . $e($siteName) . '</h1>'
            . '<a href="index.php?route=home" class="mnc-btn mnc-btn-secondary mnc-btn-sm">&laquo; Zur Startseite</a>'
            . '</div>'
            . $kpis
            . '<h2 style="font-size:14px;margin:14px 0 8px;">Besucher-Verlauf (letzte 14 Tage)</h2>'
            . $chartHtml
            . '<h2 style="font-size:14px;margin:16px 0 8px;">Content-Statistiken</h2>'
            . '<div class="mnc-esd-cgrid">' . $csCards . '</div>'
            . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;margin-top:16px;">'
            . '<div style="border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;padding:10px 12px;background:var(--mnc-surface-alt,#f8fafc);"><h3 style="margin:0 0 8px;font-size:13.5px;">Jetzt Online (' . (int)$data['online_users_count'] . ')</h3>' . $onlineHtml . '</div>'
            . '<div style="border:1px solid var(--mnc-border,#cbd5e1);border-radius:7px;padding:10px 12px;background:var(--mnc-surface-alt,#f8fafc);"><h3 style="margin:0 0 8px;font-size:13.5px;">Zuletzt Online (' . (int)$data['last_online_count'] . ')</h3>' . $lastHtml . '</div>'
            . '</div>'
            . '</div>';
    }

    /**
     * ACP-Verwaltung (2 Tabs: Einstellungen & Sektionen + Live-Vorschau).
     */
    public static function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $cfg = StatusService::loadConfig($app->config());
        $tab = $request->getString('tab', 'settings');
        if (!in_array($tab, ['settings', 'preview'], true)) {
            $tab = 'settings';
        }

        if ($request->isPost()) {
            $act = $request->postString('es_action', 'save');
            if ($act === 'activate_navbox') {
                $msg = StatusService::activateAsStatusNavbox($app);
                Session::flash('success', $msg);
                return Response::redirect('index.php?route=extended-status-admin');
            }
            if ($act === 'save') {
                StatusService::saveConfig($db, $app->config(), [
                    'active' => $request->postString('active') === '1',
                    'online_window_min' => max(1, min(120, $request->postInt('online_window_min', 15))),
                    'show_empty_roles' => $request->postString('show_empty_roles') === '1',
                    'last_online_days' => max(1, min(7, $request->postInt('last_online_days', 2))),
                    'last_online_per_day' => max(1, min(30, $request->postInt('last_online_per_day', 8))),
                    'online_since' => trim($request->postString('online_since', date('d.m.Y'))) ?: date('d.m.Y'),
                    'offset_visitors' => max(0, $request->postInt('offset_visitors', 0)),
                    'offset_pageviews' => max(0, $request->postInt('offset_pageviews', 0)),
                    'base_record_visitors' => max(0, $request->postInt('base_record_visitors', 0)),
                    'base_record_date' => trim($request->postString('base_record_date', '')),
                    'details_min_role' => $request->postString('details_min_role', 'guest') ?: 'guest',
                    'show_now_online' => $request->postString('show_now_online') === '1',
                    'show_last_online' => $request->postString('show_last_online') === '1',
                    'show_visitors' => $request->postString('show_visitors') === '1',
                    'show_pageviews' => $request->postString('show_pageviews') === '1',
                    'show_content_stats' => $request->postString('show_content_stats') === '1',
                    'open_now_online' => $request->postString('open_now_online') === '1',
                    'open_last_online' => $request->postString('open_last_online') === '1',
                    'open_visitors' => $request->postString('open_visitors') === '1',
                    'open_pageviews' => $request->postString('open_pageviews') === '1',
                    'open_content_stats' => $request->postString('open_content_stats') === '1',
                    'cs_forum' => $request->postString('cs_forum') === '1',
                    'cs_videos' => $request->postString('cs_videos') === '1',
                    'cs_articles' => $request->postString('cs_articles') === '1',
                    'cs_news' => $request->postString('cs_news') === '1',
                    'cs_links' => $request->postString('cs_links') === '1',
                    'cs_downloads' => $request->postString('cs_downloads') === '1',
                    'cs_guestbook' => $request->postString('cs_guestbook') === '1',
                    'cs_gallery' => $request->postString('cs_gallery') === '1',
                    'cs_games' => $request->postString('cs_games') === '1',
                ]);
                Session::flash('success', 'Einstellungen der Erweiterten Status-Navbox wurden gespeichert.');
                return Response::redirect('index.php?route=extended-status-admin');
            }
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $csrf = Security::csrfToken();
        $csrfField = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e($csrf) . '">';
        $roles = $app->roles()->all();

        $tabsHtml = '<div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;align-items:center;">'
            . '<a href="index.php?route=extended-status-admin&amp;tab=settings" class="mnc-btn ' . ($tab === 'settings' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">1. Einstellungen &amp; Sektionen</a>'
            . '<a href="index.php?route=extended-status-admin&amp;tab=preview" class="mnc-btn ' . ($tab === 'preview' ? 'mnc-btn-primary' : 'mnc-btn-secondary') . '">2. Live-Vorschau</a>'
            . '<form method="post" action="index.php?route=extended-status-admin" style="margin:0 0 0 auto;">' . $csrfField
            . '<input type="hidden" name="es_action" value="activate_navbox">'
            . '<button type="submit" class="mnc-btn mnc-btn-secondary">Als aktive Status-Navbox übernehmen</button>'
            . '</form>'
            . '<a href="../index.php?route=status-details" target="_blank" rel="noopener" class="mnc-btn mnc-btn-secondary">Detailseite öffnen &raquo;</a>'
            . '</div>';

        $chk = static fn(string $name, string $label, bool $val): string =>
            '<label style="display:inline-flex;align-items:center;gap:6px;margin-right:14px;font-size:12.5px;cursor:pointer;">'
            . '<input type="checkbox" name="' . $name . '" value="1"' . ($val ? ' checked' : '') . '> ' . $label . '</label>';

        if ($tab === 'preview') {
            self::$navboxAssetsEmitted = false;
            $previewBox = '<div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start;">'
                . '<div style="width:205px;background:#fff;border:1px solid var(--mnc-acp-border,#bfd4c5);border-radius:6px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">'
                . '<div style="background:linear-gradient(180deg,var(--mnc-acp-head-top,#288a3b) 0%,var(--mnc-acp-head-bot,#1d6b2d) 100%);color:#fff;font-weight:700;font-size:12.5px;padding:6px 10px;">Status</div>'
                . '<div style="padding:6px;">' . self::renderNavbox($app, $cfg, 'left') . '</div>'
                . '</div>'
                . '<div style="flex:1;min-width:260px;font-size:12.5px;color:#334155;">'
                . '<h3 style="margin:0 0 6px;">Hinweis zur Einbindung</h3>'
                . '<p style="margin:0 0 8px;">Die Erweiterte Status-Navbox steht im ACP unter <strong>Navigation &rarr; Navboxen</strong> als Widget <code>extended_status_box</code> zur Verfügung oder kann per 1 Klick über den Button oben rechts direkt als aktive <em>Status</em>-Box übernommen werden.</p>'
                . '<p style="margin:0;">Alle Sektionen lassen sich per Klick auf <code>+</code> / <code>−</code> ein- und ausklappen; der gewählte Ausgangszustand wird im Tab <em>Einstellungen &amp; Sektionen</em> gesteuert.</p>'
                . '</div></div>';
            return Response::html($admin->view()->render('layout', [
                'pageTitle' => 'Erweiterte Status-Navbox',
                'content' => $tabsHtml . $previewBox,
            ]));
        }

        $roleOpts = '';
        foreach ($roles as $r) {
            $sl = (string)$r['slug'];
            $roleOpts .= '<option value="' . $e($sl) . '"' . ($cfg['details_min_role'] === $sl ? ' selected' : '') . '>' . $e((string)$r['label']) . '</option>';
        }

        $secRows = [
            ['now_online', 'Jetzt Online (nach Rollen &amp; Gäste)'],
            ['last_online', 'Zuletzt Online (Heute / Gestern)'],
            ['visitors', 'Besucher, Rekord &amp; Mitglieder'],
            ['pageviews', 'Seitenzugriffe &amp; Online seit'],
            ['content_stats', 'Content-Stats (Forum, Videos, News, …)'],
        ];
        $secTable = '<table class="mnc-table" style="font-size:12.5px;"><thead><tr><th>Sektion</th><th style="width:110px;">Anzeigen</th><th style="width:150px;">Standard geöffnet</th></tr></thead><tbody>';
        foreach ($secRows as [$sk, $sLbl]) {
            $secTable .= '<tr><td><strong>' . $sLbl . '</strong></td>'
                . '<td><input type="checkbox" name="show_' . $sk . '" value="1"' . (!empty($cfg['show_' . $sk]) ? ' checked' : '') . '></td>'
                . '<td><input type="checkbox" name="open_' . $sk . '" value="1"' . (!empty($cfg['open_' . $sk]) ? ' checked' : '') . '></td></tr>';
        }
        $secTable .= '</tbody></table>';

        $formHtml = '<form method="post" action="index.php?route=extended-status-admin" class="mnc-form">'
            . $csrfField
            . '<input type="hidden" name="es_action" value="save">'
            . '<div class="mnc-card" style="padding:14px;margin-bottom:12px;">'
            . '<h3 style="margin:0 0 10px;font-size:14px;">Allgemeine Einstellungen</h3>'
            . '<div style="margin-bottom:10px;">'
            . $chk('active', 'Erweiterte Status-Navbox aktiv', !empty($cfg['active']))
            . $chk('show_empty_roles', 'Alle Rollen-Überschriften in „Jetzt Online“ anzeigen (auch wenn 0 online)', !empty($cfg['show_empty_roles']))
            . '</div>'
            . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;">'
            . '<label>Online-Zeitfenster (Min.)<input type="number" name="online_window_min" min="1" max="120" value="' . (int)$cfg['online_window_min'] . '"></label>'
            . '<label>Zuletzt Online – Tage<input type="number" name="last_online_days" min="1" max="7" value="' . (int)$cfg['last_online_days'] . '"></label>'
            . '<label>Zuletzt Online – Max. pro Tag<input type="number" name="last_online_per_day" min="1" max="30" value="' . (int)$cfg['last_online_per_day'] . '"></label>'
            . '<label>Online seit (Datum)<input type="text" name="online_since" value="' . $e((string)$cfg['online_since']) . '" placeholder="25.04.2008"></label>'
            . '<label>Detailseite sichtbar ab Rolle<select name="details_min_role">' . $roleOpts . '</select></label>'
            . '</div></div>'
            . '<div class="mnc-card" style="padding:14px;margin-bottom:12px;">'
            . '<h3 style="margin:0 0 10px;font-size:14px;">Klappbare Sektionen</h3>'
            . $secTable
            . '<div style="margin-top:12px;"><strong>Content-Stats-Blöcke:</strong><div style="margin-top:6px;line-height:2;">'
            . $chk('cs_forum', 'Forum', !empty($cfg['cs_forum']))
            . $chk('cs_videos', 'Videos', !empty($cfg['cs_videos']))
            . $chk('cs_articles', 'Artikel', !empty($cfg['cs_articles']))
            . $chk('cs_news', 'News', !empty($cfg['cs_news']))
            . $chk('cs_links', 'Links', !empty($cfg['cs_links']))
            . $chk('cs_downloads', 'Downloads', !empty($cfg['cs_downloads']))
            . $chk('cs_guestbook', 'Gästebuch', !empty($cfg['cs_guestbook']))
            . $chk('cs_gallery', 'Bildergalerie', !empty($cfg['cs_gallery']))
            . $chk('cs_games', 'Spiele (Würfelpoker)', !empty($cfg['cs_games']))
            . '</div></div></div>'
            . '<div class="mnc-card" style="padding:14px;margin-bottom:12px;">'
            . '<h3 style="margin:0 0 8px;font-size:14px;">Historische Basis-Zähler (Migration / Übergang)</h3>'
            . '<p class="mnc-muted" style="margin:0 0 10px;font-size:12px;">Wird zu den laufenden DSGVO-Tageszählern addiert (bei Neuinstallation einfach auf <code>0</code> belassen).</p>'
            . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;">'
            . '<label>Basis-Besucher gesamt (Offset)<input type="number" name="offset_visitors" min="0" value="' . (int)$cfg['offset_visitors'] . '"></label>'
            . '<label>Basis-Seitenzugriffe gesamt (Offset)<input type="number" name="offset_pageviews" min="0" value="' . (int)$cfg['offset_pageviews'] . '"></label>'
            . '<label>Historischer Tages-Besucher-Rekord<input type="number" name="base_record_visitors" min="0" value="' . (int)$cfg['base_record_visitors'] . '"></label>'
            . '<label>Datum des Rekords<input type="text" name="base_record_date" value="' . $e((string)$cfg['base_record_date']) . '" placeholder="TT.MM.JJJJ"></label>'
            . '</div></div>'
            . '<button type="submit" class="mnc-btn mnc-btn-primary">Einstellungen speichern</button>'
            . '</form>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Erweiterte Status-Navbox',
            'content' => $tabsHtml . $formHtml,
        ]));
    }

    private static function navboxAssets(): string
    {
        return '<style>'
            . '.mnc-es-box{font-size:11.5px;line-height:1.32;color:var(--mnc-text,#1e293b);}'
            . '.mnc-es-greet{text-align:center;margin:0 0 4px;}'
            . '.mnc-es-hello{font-weight:700;font-size:11.5px;color:var(--mnc-text,#0f172a);}'
            . '.mnc-es-since{font-size:11px;color:#dc2626;margin-top:1px;}'
            . '.mnc-es-flags{display:flex;align-items:center;justify-content:center;gap:8px;margin:3px 0 6px;perspective:140px;}'
            . '.mnc-es-flag-wave{position:relative;display:inline-flex;border-radius:2px;overflow:hidden;box-shadow:0 1px 2px rgba(0,0,0,.22);transform-origin:left center;animation:mncEsWave 2.1s ease-in-out infinite;}'
            . '.mnc-es-flag-wave:nth-child(2){animation-delay:-0.7s;}'
            . '.mnc-es-flag-wave:nth-child(3){animation-delay:-1.4s;}'
            . '.mnc-es-flag-wave .mnc-flag{display:block;}'
            . '.mnc-es-flag-wave::after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(105deg,rgba(255,255,255,0) 0%,rgba(255,255,255,.34) 24%,rgba(0,0,0,.22) 48%,rgba(255,255,255,.28) 72%,rgba(0,0,0,0) 100%);background-size:220% 100%;animation:mncEsFold 1.65s linear infinite;}'
            . '.mnc-es-flag-wave:nth-child(2)::after{animation-delay:-0.55s;}'
            . '.mnc-es-flag-wave:nth-child(3)::after{animation-delay:-1.1s;}'
            . '@keyframes mncEsWave{0%,100%{transform:skewY(-2.5deg) rotateY(3deg);}25%{transform:skewY(3deg) rotateY(-6deg);}50%{transform:skewY(-2deg) rotateY(5deg);}75%{transform:skewY(2.5deg) rotateY(-5deg);}}'
            . '@keyframes mncEsFold{0%{background-position:120% 0;}100%{background-position:-100% 0;}}'
            . '@media(prefers-reduced-motion:reduce){.mnc-es-flag-wave,.mnc-es-flag-wave::after{animation:none;}}'
            . '.mnc-es-now{margin-bottom:5px;}'
            . '.mnc-es-now-head{width:100%;display:flex;align-items:center;justify-content:space-between;gap:4px;padding:1px 1px 3px;border:0;background:transparent;color:var(--mnc-text,#0f172a);font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;}'
            . '.mnc-es-now-sp{width:15px;flex:0 0 15px;}'
            . '.mnc-es-now-txt{flex:1;text-align:center;font-weight:700;}'
            . '.mnc-es-now-ico{display:inline-flex;align-items:center;justify-content:center;width:15px;flex:0 0 15px;}'
            . '.mnc-es-now-body{padding:0 1px 1px;}'
            . '.mnc-es-rhead{font-size:11.5px;font-weight:400;padding:1px 2px;margin:1px 0 0;text-align:center;color:var(--mnc-text,#1e293b);}'
            . '.mnc-es-rhead:first-child{margin-top:1px;}'
            . '.mnc-es-rhead a{color:var(--mnc-primary,#15803d);font-weight:700;text-decoration:none;}'
            . '.mnc-es-rhead a:hover{text-decoration:underline;}'
            . '.mnc-es-ulist{margin:2px 0 4px;}'
            . '.mnc-es-urow{display:flex;align-items:center;gap:5px;padding:1.5px 1px;font-size:11.5px;text-align:left;}'
            . '.mnc-es-pmlnk{display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;text-decoration:none!important;line-height:1;}'
            . '.mnc-es-pmico{display:block;}'
            . '.mnc-es-uname{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-es-gcnt{text-align:center;font-size:11.5px;padding:1px 0 3px;color:var(--mnc-text,#1e293b);font-variant-numeric:tabular-nums;}'
            . '.mnc-es-sec{margin-top:5px;}'
            . '.mnc-es-toggle{width:100%;display:flex;align-items:center;gap:8px;padding:2px 1px;border:0;background:transparent;color:var(--mnc-text,#0f172a);font-size:11.5px;font-weight:700;text-align:left;cursor:pointer;font-family:inherit;}'
            . '.mnc-es-toggle:hover .mnc-es-stitle{color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));}'
            . '.mnc-es-pm{display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;border-radius:3px;border:1px solid var(--mnc-tint-border,var(--mnc-border,#cbd5e1));background:var(--mnc-surface,#ffffff);color:var(--mnc-text,#334155);font-size:13px;font-weight:700;line-height:1;flex-shrink:0;box-sizing:border-box;transition:background .15s ease,border-color .15s ease,color .15s ease;}'
            . '.mnc-es-toggle:hover .mnc-es-pm{background:var(--mnc-tint-accent,var(--mnc-primary,#1e7a32));border-color:var(--mnc-tint-accent,var(--mnc-primary,#1e7a32));color:#ffffff;}'
            . '.mnc-es-toggle.is-open:not(:hover) .mnc-es-pm{border-color:var(--mnc-tint-accent,var(--mnc-primary,#1e7a32));color:var(--mnc-tint-accent,var(--mnc-primary,#1e7a32));}'
            . '.mnc-es-stitle{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
            . '.mnc-es-body{margin:4px 0 4px 2px;padding:5px 6px;border-left:2px solid var(--mnc-tint-accent,var(--mnc-primary,#1e7a32));background:var(--mnc-surface-alt,rgba(241,245,249,.55));border-radius:0 4px 4px 0;}'
            . '.mnc-es-body .mnc-es-rhead{font-size:11px;font-weight:700;margin:4px 0 2px;text-align:left;}'
            . '.mnc-es-lrow{display:flex;align-items:baseline;gap:6px;padding:1px 0;font-size:11px;}'
            . '.mnc-es-ltime{font-variant-numeric:tabular-nums;opacity:.76;flex-shrink:0;font-size:10.5px;}'
            . '.mnc-es-lname{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-es-kv{display:flex;justify-content:space-between;align-items:baseline;gap:6px;padding:1.5px 0;font-size:11px;}'
            . '.mnc-es-kv strong{font-variant-numeric:tabular-nums;font-weight:700;}'
            . '.mnc-es-kv.is-stack{flex-direction:column;align-items:flex-start;gap:0;padding-top:3px;}'
            . '.mnc-es-sep{height:1px;background:var(--mnc-border,rgba(120,150,130,.25));margin:4px 0;}'
            . '.mnc-es-dlink{font-weight:700;text-decoration:underline;}'
            . '.mnc-es-empty{font-size:11px;opacity:.72;text-align:center;padding:3px 0;}'
            . '</style>'
            . '<script>(function(){if(window.__mncEsBound)return;window.__mncEsBound=true;'
            . 'document.addEventListener("click",function(ev){var b=ev.target&&ev.target.closest?ev.target.closest(".mnc-es-toggle,.mnc-es-now-head"):null;if(!b)return;'
            . 'var id=b.getAttribute("data-es-target");var el=id?document.getElementById(id):null;if(!el)return;'
            . 'var open=(el.style.display==="none");el.style.display=open?"":"none";'
            . 'b.classList.toggle("is-open",open);b.setAttribute("aria-expanded",open?"true":"false");'
            . 'var pm=b.querySelector(".mnc-es-pm");if(pm)pm.textContent=open?"\u2212":"+";});})();</script>';
    }
}
