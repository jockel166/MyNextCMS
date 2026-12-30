<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanWarsTreasury;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Flags;

/**
 * 1:1 ACP-Verwaltung für AddOn #15 „Warplaner & Clankasse 2.0“
 * im aufgeräumten Smaragd-Panel-Stil (dunkelgrüne Kopfbalken mit farbigem Zähler,
 * echte Game-Icons, einzelne Runden-Ergebnisse, Pill-Buttons „anschauen“ & „+ Neuen War erstellen“).
 */
final class WarAdminRenderer
{
    private static function acpCss(): string
    {
        return '<style>
.mnc-wa-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;align-items:center;}
.mnc-wa-panel{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-acp-border,#cbd5e1);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:9px;overflow:hidden;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.06);}
.mnc-wa-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e6b3a) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#154f2a) 100%);color:#fff;padding:10px 14px;font-weight:800;font-size:13.5px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}
.mnc-wa-cnt-open{color:#fca5a5;font-weight:700;}
.mnc-wa-cnt-active{color:#86efac;font-weight:700;}
.mnc-wa-cnt-done{color:#fde047;font-weight:700;}
.mnc-wa-tbl{width:100%;border-collapse:collapse;font-size:13px;}
.mnc-wa-tbl thead th{background:var(--mnc-acp-th-top,#eaf4ed);color:var(--mnc-acp-th-text,#14532d);font-weight:700;padding:8px 12px;text-align:left;border-bottom:1px solid var(--mnc-acp-border,#cfe3d5);white-space:nowrap;}
.mnc-wa-tbl tbody td{padding:9px 12px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:var(--mnc-text,#1e293b);}
.mnc-wa-tbl tbody tr:nth-child(even) td{background:var(--mnc-acp-zebra,rgba(241,245,249,.55));}
.mnc-wa-tbl tbody tr:hover td{background:var(--mnc-acp-hover,#f0fdf4);}
.mnc-wa-tbl tbody tr:last-child td{border-bottom:none;}
.mnc-wa-foot{padding:10px 14px;background:var(--mnc-acp-th-top,#f4faf6);border-top:1px solid var(--mnc-acp-border,#dcece1);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}
.mnc-wa-pill{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:4px 14px;border-radius:999px;background:var(--mnc-acp-accent-soft,#f0fdf4);border:1px solid var(--mnc-acp-border,#bbf7d0);color:var(--mnc-acp-th-text,#166534)!important;text-decoration:none!important;font-size:12px;font-weight:700;cursor:pointer;transition:all .15s;}
.mnc-wa-pill:hover{background:var(--mnc-acp-hover,#dcfce7);border-color:var(--mnc-acp-accent,#4ade80);}
.mnc-wa-pill-add{display:inline-flex;align-items:center;gap:5px;padding:7px 16px;border-radius:999px;background:linear-gradient(180deg,var(--mnc-acp-btn-top,#247b44) 0%,var(--mnc-acp-btn-bot,#17592f) 100%);color:#fff!important;text-decoration:none!important;font-size:12.5px;font-weight:800;border:1px solid var(--mnc-acp-btn-line,#14532d);cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,.14);}
.mnc-wa-pill-add:hover{filter:brightness(1.08);}
.mnc-wa-pill-del{display:inline-flex;align-items:center;padding:4px 12px;border-radius:999px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c!important;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none!important;}
.mnc-wa-pill-del:hover{background:#fee2e2;}
.mnc-wa-res-win{color:#15803d;font-weight:800;display:block;line-height:1.4;}
.mnc-wa-res-loss{color:#dc2626;font-weight:800;display:block;line-height:1.4;}
.mnc-wa-res-draw{color:#b45309;font-weight:800;display:block;line-height:1.4;}
.mnc-wa-gamecell{display:inline-flex;align-items:center;gap:6px;font-weight:600;white-space:nowrap;}
.mnc-wa-pager{font-size:12.5px;color:#334155;display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.mnc-wa-pager a{color:var(--mnc-acp-link,#15803d);text-decoration:none;font-weight:700;padding:1px 4px;border-radius:4px;}
.mnc-wa-pager a:hover{background:var(--mnc-acp-accent-soft,#dcfce7);}
.mnc-wa-pager strong{color:#0f172a;font-weight:800;}
.mnc-wa-mapgrid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;padding:14px;}
@media(max-width:1280px){.mnc-wa-mapgrid{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:700px){.mnc-wa-mapgrid{grid-template-columns:1fr;}}
.mnc-wa-mapcard{background:#fff;border:1px solid var(--mnc-acp-border,#d1e3d6);border-top:2px solid var(--mnc-acp-accent,#2e7d47);border-radius:8px;overflow:hidden;display:flex;flex-direction:column;}
.mnc-wa-maphead{background:var(--mnc-acp-th-top,#ebf5ee);padding:7px 10px;display:flex;justify-content:space-between;align-items:center;gap:6px;border-bottom:1px solid var(--mnc-acp-border,#d5e6da);}
.mnc-wa-maptitle{color:var(--mnc-acp-th-text,#15803d);font-weight:800;font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.mnc-wa-mapgame{background:#fff;border:1px solid var(--mnc-acp-border,#cbd5e1);color:var(--mnc-acp-th-text,#14532d);border-radius:999px;padding:2px 8px;font-size:11px;font-weight:800;white-space:nowrap;}
.mnc-wa-mapbody{display:grid;grid-template-columns:96px minmax(0,1fr);gap:10px;padding:10px;align-items:start;font-size:12px;}
.mnc-wa-mapthumb{width:96px;height:72px;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1;display:block;background:#0f172a;}
.mnc-wa-mapmeta{display:grid;grid-template-columns:auto minmax(0,1fr);gap:3px 8px;line-height:1.35;}
.mnc-wa-mapmeta span:nth-child(odd){color:#334155;font-weight:700;}
.mnc-wa-mapmeta span:nth-child(even){color:#475569;word-break:break-all;}
.mnc-wa-mapfoot{padding:7px 10px;border-top:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:12px;margin-top:auto;background:var(--mnc-acp-surface-soft,#fafdfb);}
.mnc-wa-cfg-tbl{width:100%;border-collapse:collapse;font-size:13px;}
.mnc-wa-cfg-tbl tr td{padding:9px 14px;border-bottom:1px solid var(--mnc-acp-border,#e5ede8);vertical-align:top;}
.mnc-wa-cfg-tbl tr td:first-child{width:40%;background:var(--mnc-acp-surface-soft,#fcfefd);}
.mnc-wa-cfg-tbl tr td:last-child{width:60%;background:#fff;}
.mnc-wa-cfg-sec td{background:var(--mnc-acp-th-top,#e6f2ea)!important;color:var(--mnc-acp-th-text,#14532d)!important;font-weight:800;font-size:13px;padding:8px 14px!important;border-top:1px solid var(--mnc-acp-border,#c5decb);border-bottom:1px solid var(--mnc-acp-border,#c5decb);}
.mnc-wa-cfg-desc{display:block;font-size:11.5px;color:#64748b;margin-top:2px;font-weight:400;}
.mnc-wa-cfg-ok{display:block;font-size:11.5px;color:#15803d;margin-top:2px;font-weight:600;}
.mnc-wa-radio{display:inline-flex;align-items:center;gap:14px;flex-wrap:wrap;}
.mnc-wa-radio label{display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-weight:500;}
.mnc-wa-req{color:#dc2626;font-weight:800;}
.mnc-wa-subhead{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e6b3a) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#154f2a) 100%)!important;color:#fff!important;padding:9px 14px!important;font-weight:800;font-size:13.5px;border-top:1px solid var(--mnc-acp-head-border,#14532d);border-bottom:1px solid var(--mnc-acp-head-border,#14532d);}
.mnc-wa-form-tbl{width:100%;border-collapse:collapse;font-size:13px;}
.mnc-wa-form-tbl tr td{padding:9px 14px;border-bottom:1px solid var(--mnc-acp-border,#e5ede8);vertical-align:middle;}
.mnc-wa-form-tbl tr td:first-child{width:24%;background:var(--mnc-acp-surface-soft,#f7fbf8);font-weight:700;color:#1e293b;vertical-align:top;padding-top:11px;}
.mnc-wa-form-tbl tr td:last-child{width:76%;background:#fff;color:#1e293b;}
.mnc-wa-form-tbl input[type=text],.mnc-wa-form-tbl input[type=email],.mnc-wa-form-tbl input[type=number],.mnc-wa-form-tbl input[type=datetime-local],.mnc-wa-form-tbl select,.mnc-wa-form-tbl textarea{width:100%;max-width:100%;box-sizing:border-box;padding:7px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff;color:#0f172a;font-family:inherit;}
.mnc-wa-form-tbl textarea{min-height:76px;resize:vertical;}
.mnc-wa-form-tbl select.mnc-wa-sel-auto,.mnc-wa-form-tbl input.mnc-wa-in-auto{width:auto;min-width:180px;}
.mnc-wa-form-tbl input.mnc-wa-in-sm{width:92px;}
.mnc-wa-submitbar{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e6b3a) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#154f2a) 100%);padding:9px 14px;display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;}
.mnc-wa-submitbar .mnc-wa-btn-green{display:inline-flex;align-items:center;justify-content:center;padding:6px 18px;border-radius:999px;background:linear-gradient(180deg,var(--mnc-acp-btn-top,#2fa357) 0%,var(--mnc-acp-btn-bot,#1f7d41) 100%);color:#fff!important;text-decoration:none!important;font-size:12.5px;font-weight:800;border:1px solid var(--mnc-acp-btn-line,#86efac55);cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.18);}
.mnc-wa-submitbar .mnc-wa-btn-green:hover{filter:brightness(1.08);}
.mnc-wa-resbox{margin:12px 14px;border:1px solid var(--mnc-acp-border,#9cc7a9);border-radius:6px;overflow:hidden;}
.mnc-wa-resbox table{width:100%;border-collapse:collapse;font-size:12.5px;}
.mnc-wa-resbox th{background:var(--mnc-acp-th-top,#dfeee4);color:var(--mnc-acp-th-text,#14532d);font-weight:700;padding:7px 10px;text-align:center;border-bottom:1px solid var(--mnc-acp-border,#b9d7c2);}
.mnc-wa-resbox td{padding:7px 10px;text-align:center;border-bottom:1px solid #edf2f7;}
.mnc-wa-resbox tr:last-child td{border-bottom:none;}
</style>';
    }

    private static function renderClassicPager(int $total, int $perPage, int $page, string $baseUrl, string $param = 'page'): string
    {
        $pages = max(1, (int)ceil($total / max(1, $perPage)));
        if ($total === 0) {
            return '';
        }
        $sep = str_contains($baseUrl, '?') ? '&amp;' : '?';
        $parts = ['<strong>Seiten (' . $pages . '):</strong>'];
        if ($page > 1) {
            $parts[] = '<a href="' . $baseUrl . $sep . $param . '=' . ($page - 1) . '">&lt; zurück</a>';
        }
        $start = max(1, $page - 4);
        $end = min($pages, max(10, $page + 5));
        for ($i = $start; $i <= $end; $i++) {
            if ($i === $page) {
                $parts[] = '<strong>(' . $i . ')</strong>';
            } else {
                $parts[] = '<a href="' . $baseUrl . $sep . $param . '=' . $i . '">' . $i . '</a>';
            }
        }
        if ($page < $pages) {
            $parts[] = '<a href="' . $baseUrl . $sep . $param . '=' . ($page + 1) . '">weiter &gt;</a>';
        }
        return '<div class="mnc-wa-pager">' . implode(' ', $parts) . '</div>';
    }

    // =========================================================================
    // 1. ACP WARPLANER (8 ORIGINAL-MODUL-TABS + RUNDMAIL)
    // =========================================================================

    public static function handleWars(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        $tab = $request->getString('tab', 'wars');
        if (!in_array($tab, ['wars', 'applications', 'dropdowns', 'maps', 'joinus_fields', 'fightus_fields', 'mail', 'config'], true)) {
            $tab = 'wars';
        }

        if ($request->isPost()) {
            return self::handleWarsPost($request, $admin, $cfg);
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $openCnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_wars') . " WHERE state = 'pending'") ?? 0);
        $appNewCnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_applications') . " WHERE status = 'new'") ?? 0);

        $tabs = [
            'wars'           => ['url' => 'index.php?route=clan-wars&amp;tab=wars',           'label' => 'Clanwars & Anfragen' . ($openCnt > 0 ? " ({$openCnt})" : '')],
            'applications'   => ['url' => 'index.php?route=clan-wars&amp;tab=applications',   'label' => 'Bewerbungen (Join-Us)' . ($appNewCnt > 0 ? " ({$appNewCnt})" : '')],
            'treasury'       => ['url' => 'index.php?route=clan-treasury',                    'label' => 'Clankasse'],
            'dropdowns'      => ['url' => 'index.php?route=clan-wars&amp;tab=dropdowns',      'label' => 'Spiele, Squads & Server'],
            'maps'           => ['url' => 'index.php?route=clan-wars&amp;tab=maps',           'label' => 'Maps verwalten'],
            'joinus_fields'  => ['url' => 'index.php?route=clan-wars&amp;tab=joinus_fields',  'label' => 'Join-Us Felder'],
            'fightus_fields' => ['url' => 'index.php?route=clan-wars&amp;tab=fightus_fields', 'label' => 'Eigene Felder'],
            'config'         => ['url' => 'index.php?route=clan-wars&amp;tab=config',         'label' => 'Konfiguration'],
            'mail'           => ['url' => 'index.php?route=clan-wars&amp;tab=mail',           'label' => 'Rundmail'],
        ];
        $tabBar = '<div class="mnc-wa-tabs">';
        foreach ($tabs as $tk => $tInfo) {
            $cls = $tk === $tab ? 'mnc-btn mnc-btn-primary mnc-btn-sm' : 'mnc-btn mnc-btn-sm';
            $tabBar .= '<a class="' . $cls . '" href="' . $tInfo['url'] . '">' . $e($tInfo['label']) . '</a>';
        }
        $tabBar .= '</div>';

        $body = match ($tab) {
            'applications'   => self::renderTabApplications($request, $admin),
            'dropdowns'      => self::renderTabDropdowns($request, $admin),
            'maps'           => self::renderTabMaps($request, $admin),
            'fightus_fields' => self::renderTabFightUsFields($request, $admin),
            'joinus_fields'  => self::renderTabJoinUsFields($request, $admin),
            'mail'           => self::renderTabMail($admin),
            'config'         => self::renderTabConfig($admin, $cfg),
            default          => self::renderTabWars($request, $admin, $cfg),
        };

        $content = self::acpCss()
            . '<div class="mnc-acp-page-head"><h1>Warplaner</h1></div>'
            . $tabBar
            . $body;
        return Response::html($admin->view()->render('layout', ['pageTitle' => 'Warplaner', 'content' => $content]));
    }

    /** @param array<string, mixed> $cfg */
    private static function handleWarsPost(Request $request, AdminApp $admin, array $cfg): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $action = $request->postString('war_action');

        // 1. War anlegen oder bearbeiten (100 % abwärtskompatibel zu Test #46 & Test #168!)
        if ($action === 'create' || $action === 'save_war') {
            $id = $request->postInt('id', 0);
            $opp = trim($request->postString('opponent'));
            if ($opp === '') {
                Session::flash('error', 'Bitte einen Gegnernamen angeben.');
                return Response::redirect('index.php?route=clan-wars' . ($id > 0 ? '&tab=wars&edit=' . $id . '&mode=edit' : '&tab=wars&action=new'));
            }
            $matchAt = strtotime($request->postString('match_at')) ?: (time() + 86400);
            $scoreUs = max(0, $request->postInt('score_us', 0));
            $scoreThem = max(0, $request->postInt('score_them', 0));
            $status = $request->postString('status', 'upcoming');
            if (!in_array($status, ['upcoming', 'win', 'loss', 'draw', 'no_play'], true)) {
                $status = 'upcoming';
            }
            $state = $request->postString('state', '');
            if (!in_array($state, ['pending', 'active', 'finished', 'cancelled'], true)) {
                $state = $status === 'upcoming' ? 'active' : 'finished';
            }
            $isNoPlay = ($status === 'no_play' || $request->postInt('is_no_play', 0) === 1) ? 1 : 0;

            $rawFighters = $request->post('our_fighter_ids', []);
            $fighterIds = is_array($rawFighters)
                ? array_values(array_unique(array_filter(array_map('intval', $rawFighters), static fn(int $x): bool => $x > 0)))
                : [];

            // Dynamische FightUs-Felder einsammeln (z. B. Spieler pro Team)
            $extraFields = [];
            if ($id > 0) {
                $prevExtra = $db->fetchValue('SELECT extra_fields_json FROM ' . $db->table('plug_wars') . ' WHERE id = ? LIMIT 1', [$id]);
                $decoded = is_string($prevExtra) ? json_decode($prevExtra, true) : null;
                if (is_array($decoded)) {
                    $extraFields = $decoded;
                }
            }
            foreach ($db->fetchAll('SELECT id, name FROM ' . $db->table('plug_war_fields') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC') as $cf) {
                $cfKey = 'cf_' . (int)$cf['id'];
                if ($request->post($cfKey, null) !== null) {
                    $cfVal = trim($request->postString($cfKey));
                    if ($cfVal !== '') {
                        $extraFields[(string)$cf['name']] = mb_substr($cfVal, 0, 200);
                    } else {
                        unset($extraFields[(string)$cf['name']]);
                    }
                }
            }

            // Optionales Gegner-Banner (Upload oder Pfad/URL)
            $oppLogo = trim($request->postString('opponent_logo_url', $request->postString('existing_opponent_logo')));
            $logoFile = $request->file('opponent_logo_file');
            if ($logoFile !== null && !empty($logoFile['tmp_name'])) {
                $up = WarTreasuryService::handleImageUpload($logoFile, 'images', 'opp_banner');
                if ($up['ok']) {
                    $oppLogo = $up['file'];
                }
            }

            $oppTag = trim($request->postString('opponent_tag'));
            if ($oppTag === '') {
                $oppTag = $opp;
            }
            $oppHp = trim($request->postString('opponent_homepage'));
            $oppHp = preg_replace('#^https?://#i', '', $oppHp) ?? $oppHp;

            $data = [
                'squad_name'              => mb_substr(trim($request->postString('squad_name', 'Main Squad')), 0, 80),
                'opponent'                => mb_substr($opp, 0, 120),
                'opponent_tag'            => mb_substr($oppTag, 0, 64),
                'opponent_leader'         => mb_substr(trim($request->postString('opponent_leader')), 0, 80),
                'opponent_email'          => mb_substr(trim($request->postString('opponent_email')), 0, 160),
                'opponent_email_public'   => $request->postInt('opponent_email_public', 0) ? 1 : 0,
                'opponent_discord'        => mb_substr(trim($request->postString('opponent_discord')), 0, 80),
                'opponent_discord_public' => $request->postInt('opponent_discord_public', 0) ? 1 : 0,
                'opponent_homepage'       => mb_substr($oppHp, 0, 200),
                'opponent_country'        => mb_substr(trim($request->postString('opponent_country')), 0, 16),
                'our_country'             => mb_substr(trim($request->postString('our_country', (string)($cfg['our_country'] ?? 'DE'))), 0, 16),
                'game'                    => mb_substr(trim($request->postString('game', 'COD MW')), 0, 80),
                'match_kind'              => mb_substr(trim($request->postString('match_kind', 'Funwar')), 0, 64),
                'match_type'              => mb_substr(trim($request->postString('match_type', 'SD')), 0, 48),
                'location_text'           => mb_substr(trim($request->postString('location_text')), 0, 160),
                'maps'                    => mb_substr(trim($request->postString('maps')), 0, 255),
                'rounds_planned'          => max(1, min(20, $request->postInt('rounds_planned', 2))),
                'match_at'                => $matchAt,
                'score_us'                => $scoreUs,
                'score_them'              => $scoreThem,
                'status'                  => $isNoPlay ? 'no_play' : $status,
                'state'                   => $state,
                'is_no_play'              => $isNoPlay,
                'our_fighters_json'       => json_encode($fighterIds) ?: '[]',
                'external_fighters'       => mb_substr(trim($request->postString('external_fighters')), 0, 255),
                'opponent_fighters'       => mb_substr(trim($request->postString('opponent_fighters')), 0, 255),
                'opponent_logo'           => mb_substr($oppLogo, 0, 200),
                'extra_fields_json'       => json_encode($extraFields, JSON_UNESCAPED_UNICODE) ?: '{}',
                'our_notes'               => $request->postString('our_notes'),
                'report'                  => $request->postString('report'),
                'updated_at'              => time(),
            ];

            if ($id > 0) {
                $db->update('plug_wars', $data, ['id' => $id]);
                Session::flash('success', 'Clanwar #' . $id . ' wurde aktualisiert.');
                return Response::redirect('index.php?route=clan-wars&tab=wars&edit=' . $id);
            }
            $data['created_by_id'] = $app->auth()->id();
            $data['created_by_nick'] = (string)($app->auth()->user()['username'] ?? 'Admin');
            $data['created_at'] = time();
            $newId = $db->insert('plug_wars', $data);
            Session::flash('success', 'Clanwar gegen „' . $opp . '“ (#' . $newId . ') wurde eingetragen.');
            return Response::redirect('index.php?route=clan-wars');
        }

        if ($action === 'reactivate') {
            $wid = $request->postInt('id', 0);
            if ($wid > 0 && $request->postInt('confirm_reactivate', 0) === 1) {
                $db->update('plug_wars', [
                    'state'      => 'active',
                    'status'     => 'upcoming',
                    'is_no_play' => 0,
                    'updated_at' => time(),
                ], ['id' => $wid]);
                Session::flash('success', 'Clanwar #' . $wid . ' wurde wieder aktiviert.');
                return Response::redirect('index.php?route=clan-wars&tab=wars&edit=' . $wid . '&mode=edit');
            }
            Session::flash('error', 'Bitte zuerst den Haken bei „War wieder aktivieren?“ setzen.');
            return Response::redirect('index.php?route=clan-wars&tab=wars&edit=' . $wid);
        }

        if ($action === 'set_state') {
            $wid = $request->postInt('id', 0);
            $newState = $request->postString('state', 'active');
            if ($wid > 0 && in_array($newState, ['pending', 'active', 'finished', 'cancelled'], true)) {
                $upd = ['state' => $newState, 'updated_at' => time()];
                if ($newState === 'cancelled') {
                    $upd['is_no_play'] = 1;
                    $upd['status'] = 'no_play';
                }
                $db->update('plug_wars', $upd, ['id' => $wid]);
                Session::flash('success', 'War-Status wurde aktualisiert.');
            }
            return Response::redirect('index.php?route=clan-wars&tab=wars');
        }

        if ($action === 'add_round') {
            $wid = $request->postInt('war_id', 0);
            $mapName = trim($request->postString('map_name'));
            if ($wid > 0 && $mapName !== '') {
                $mapImg = trim($request->postString('map_image'));
                $mapRow = $db->fetchOne('SELECT id, image_file FROM ' . $db->table('plug_war_maps') . ' WHERE name = ? LIMIT 1', [$mapName]);
                if (is_array($mapRow) && $mapImg === '') {
                    $mapImg = (string)$mapRow['image_file'];
                }
                $screenFile = '';
                $upFile = $request->file('screen_file');
                if ($upFile !== null && !empty($upFile['tmp_name'])) {
                    $up = WarTreasuryService::handleImageUpload($upFile, 'screens', 'scr_' . $wid);
                    if ($up['ok']) {
                        $screenFile = $up['file'];
                    }
                }
                $rawPids = $request->post('round_player_ids', []);
                $pids = is_array($rawPids) ? array_values(array_filter(array_map('intval', $rawPids))) : [];
                $db->insert('plug_war_results', [
                    'war_id'          => $wid,
                    'map_id'          => is_array($mapRow) ? (int)$mapRow['id'] : 0,
                    'map_name'        => mb_substr($mapName, 0, 120),
                    'map_image'       => $mapImg,
                    'score_us'        => max(0, $request->postInt('score_us', 0)),
                    'score_them'      => max(0, $request->postInt('score_them', 0)),
                    'screen_image'    => $screenFile,
                    'player_ids_json' => json_encode($pids) ?: '[]',
                    'sorting'         => $request->postInt('sorting', 0),
                ]);
                WarTreasuryService::recalculateWarTotals($db, $wid);
                Session::flash('success', 'Runde „' . $mapName . '“ wurde gespeichert und Gesamtergebnis neu berechnet.');
            }
            return Response::redirect('index.php?route=clan-wars&tab=wars&edit=' . $wid);
        }

        if ($action === 'delete_round') {
            $rid = $request->postInt('round_id', 0);
            $wid = $request->postInt('war_id', 0);
            if ($rid > 0) {
                $db->delete('plug_war_results', ['id' => $rid]);
                if ($wid > 0) {
                    WarTreasuryService::recalculateWarTotals($db, $wid);
                }
                Session::flash('success', 'Runde wurde entfernt.');
            }
            return Response::redirect('index.php?route=clan-wars&tab=wars&edit=' . $wid);
        }

        if ($action === 'delete') {
            $wid = $request->postInt('id', 0);
            if ($wid > 0) {
                $db->delete('plug_war_lineup', ['war_id' => $wid]);
                $db->delete('plug_war_results', ['war_id' => $wid]);
                $db->delete('plug_wars', ['id' => $wid]);
                Session::flash('success', 'Clanwar wurde gelöscht.');
            }
            return Response::redirect('index.php?route=clan-wars');
        }

        // 2. Bewerbungen (JoinUs)
        if ($action === 'app_reactivate') {
            $aid = $request->postInt('app_id', 0);
            if ($aid > 0) {
                if ($request->postInt('delete_app', 0) === 1) {
                    $db->delete('plug_war_applications', ['id' => $aid]);
                    Session::flash('success', 'Bewerbung wurde gelöscht.');
                    return Response::redirect('index.php?route=clan-wars&tab=applications');
                }
                $db->update('plug_war_applications', ['status' => 'new'], ['id' => $aid]);
                Session::flash('success', 'Bewerbung wurde wieder zur Bearbeitung aktiviert.');
                return Response::redirect('index.php?route=clan-wars&tab=applications&view_app=' . $aid);
            }
            return Response::redirect('index.php?route=clan-wars&tab=applications');
        }

        if ($action === 'app_reply') {
            $aid = $request->postInt('app_id', 0);
            if ($aid > 0 && $request->postInt('delete_app', 0) === 1) {
                $db->delete('plug_war_applications', ['id' => $aid]);
                Session::flash('success', 'Bewerbung wurde gelöscht.');
                return Response::redirect('index.php?route=clan-wars&tab=applications');
            }
            $newStatus = in_array($request->postString('status', 'accepted'), ['accepted', 'declined', 'processed'], true)
                ? $request->postString('status', 'accepted') : 'processed';
            $replyText = trim($request->postString('reply_text'));
            $appRow = $aid > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_war_applications') . ' WHERE id = ? LIMIT 1', [$aid]) : null;
            if (is_array($appRow)) {
                $informed = ($request->postInt('send_mail', 0) === 1 || $replyText !== '') ? time() : (int)($appRow['replied_at'] ?? 0);
                $db->update('plug_war_applications', [
                    'status'     => $newStatus,
                    'reply_text' => $replyText,
                    'replied_at' => $informed,
                ], ['id' => $aid]);
                if ($request->postInt('send_mail', 0) === 1 && filter_var((string)$appRow['email'], FILTER_VALIDATE_EMAIL)) {
                    try {
                        $app->mailer()->send(
                            (string)$appRow['email'],
                            'Antwort auf deine Clan-Bewerbung (' . (string)$appRow['nickname'] . ')',
                            $replyText !== '' ? $replyText : 'Deine Clan-Bewerbung wurde bearbeitet.'
                        );
                    } catch (\Throwable) {
                        // Ignorieren
                    }
                }
                Session::flash('success', 'Bewerbung von „' . (string)$appRow['nickname'] . '“ wurde aktualisiert.');
            }
            return Response::redirect('index.php?route=clan-wars&tab=applications');
        }

        if ($action === 'app_delete') {
            $db->delete('plug_war_applications', ['id' => $request->postInt('app_id', 0)]);
            Session::flash('success', 'Bewerbung wurde gelöscht.');
            return Response::redirect('index.php?route=clan-wars&tab=applications');
        }

        // 3. Stammdaten
        if (str_starts_with($action, 'dd_')) {
            return self::handleDropdownPost($request, $db, $action);
        }

        // 4. Maps
        if ($action === 'save_map') {
            $mid = $request->postInt('map_id', 0);
            $gid = $request->postInt('game_id', 0);
            $name = trim($request->postString('name'));
            if ($name !== '') {
                $gameName = (string)($db->fetchValue('SELECT name FROM ' . $db->table('plug_war_games') . ' WHERE id = ? LIMIT 1', [$gid]) ?? '');
                $img = $request->postInt('delete_image', 0) === 1 ? '' : trim($request->postString('existing_image'));
                $upFile = $request->file('map_file');
                if ($upFile !== null && !empty($upFile['tmp_name'])) {
                    $up = WarTreasuryService::handleImageUpload($upFile, 'maps', 'map');
                    if ($up['ok']) {
                        $img = $up['file'];
                    }
                }
                $row = [
                    'game_id'     => $gid,
                    'game_name'   => $gameName,
                    'name'        => mb_substr($name, 0, 120),
                    'description' => mb_substr(trim($request->postString('description')), 0, 255),
                    'image_file'  => $img,
                    'sorting'     => $request->postInt('sorting', 0),
                    'is_active'   => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($mid > 0) {
                    $db->update('plug_war_maps', $row, ['id' => $mid]);
                } else {
                    $db->insert('plug_war_maps', $row);
                }
                Session::flash('success', 'Map „' . $name . '“ wurde gespeichert.');
            }
            return Response::redirect('index.php?route=clan-wars&tab=maps');
        }
        if ($action === 'delete_map') {
            $db->delete('plug_war_maps', ['id' => $request->postInt('map_id', 0)]);
            Session::flash('success', 'Map wurde gelöscht.');
            return Response::redirect('index.php?route=clan-wars&tab=maps');
        }

        // 5. FightUs-Felder (Neu & Bearbeiten)
        if ($action === 'save_fightus_field') {
            $fid = $request->postInt('field_id', 0);
            $name = trim($request->postString('name'));
            if ($name !== '') {
                $opts = [];
                $optArr = $request->post('opt_vals', null);
                if (is_array($optArr)) {
                    foreach ($optArr as $ov) {
                        $s = trim((string)$ov);
                        if ($s !== '') {
                            $opts[] = $s;
                        }
                    }
                }
                if ($opts === []) {
                    $rawOpts = preg_split('/[\r\n]+/', $request->postString('options_text')) ?: [];
                    $opts = array_values(array_filter(array_map('trim', $rawOpts), static fn(string $s): bool => $s !== ''));
                }
                $isDd = $request->post('is_dropdown', null) !== null
                    ? ($request->postInt('is_dropdown', 0) === 1)
                    : ($request->postString('field_type', 'input') === 'select');
                $row = [
                    'name'         => mb_substr($name, 0, 120),
                    'is_required'  => $request->postInt('is_required', 0) ? 1 : 0,
                    'min_role'     => $request->postString('min_role', 'guest'),
                    'field_type'   => $isDd ? 'select' : 'input',
                    'options_json' => json_encode($opts, JSON_UNESCAPED_UNICODE) ?: '[]',
                    'sorting'      => $request->postInt('sorting', 0),
                    'is_active'    => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($fid > 0) {
                    $db->update('plug_war_fields', $row, ['id' => $fid]);
                } else {
                    $db->insert('plug_war_fields', $row);
                }
                Session::flash('success', 'Fightus-Feld „' . $name . '“ wurde gespeichert.');
            }
            return Response::redirect('index.php?route=clan-wars&tab=fightus_fields');
        }
        if ($action === 'delete_fightus_field') {
            $db->delete('plug_war_fields', ['id' => $request->postInt('field_id', 0)]);
            Session::flash('success', 'FightUs-Feld wurde gelöscht.');
            return Response::redirect('index.php?route=clan-wars&tab=fightus_fields');
        }

        // 6. JoinUs-Felder (Neu & Bearbeiten)
        if ($action === 'save_joinus_field') {
            $fid = $request->postInt('field_id', 0);
            $q = trim($request->postString('question'));
            if ($q !== '') {
                $row = [
                    'question'    => mb_substr($q, 0, 160),
                    'description' => mb_substr(trim($request->postString('description')), 0, 255),
                    'is_required' => $request->postInt('is_required', 0) ? 1 : 0,
                    'is_textarea' => $request->postInt('is_textarea', 0) ? 1 : 0,
                    'sorting'     => $request->postInt('sorting', 0),
                    'is_active'   => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($fid > 0) {
                    $db->update('plug_war_join_fields', $row, ['id' => $fid]);
                } else {
                    $db->insert('plug_war_join_fields', $row);
                }
                Session::flash('success', 'JoinUs-Feld wurde gespeichert.');
            }
            return Response::redirect('index.php?route=clan-wars&tab=joinus_fields');
        }
        if ($action === 'delete_joinus_field') {
            $db->delete('plug_war_join_fields', ['id' => $request->postInt('field_id', 0)]);
            Session::flash('success', 'JoinUs-Frage wurde gelöscht.');
            return Response::redirect('index.php?route=clan-wars&tab=joinus_fields');
        }

        // 7. Rundmail an War-Squads
        if ($action === 'send_war_mail') {
            $target = $request->postString('mail_target', 'all');
            $subj = trim($request->postString('subject'));
            $body = trim($request->postString('body'));
            if ($subj !== '' && $body !== '') {
                $uids = [];
                $sqRows = $target === 'all'
                    ? $db->fetchAll('SELECT member_ids_json FROM ' . $db->table('plug_war_squads') . ' WHERE is_active = 1')
                    : $db->fetchAll('SELECT member_ids_json FROM ' . $db->table('plug_war_squads') . ' WHERE id = ?', [(int)$target]);
                foreach ($sqRows as $sr) {
                    $ids = json_decode((string)$sr['member_ids_json'], true);
                    if (is_array($ids)) {
                        foreach ($ids as $u) {
                            $uids[(int)$u] = true;
                        }
                    }
                }
                $sent = 0;
                if ($uids !== []) {
                    $idList = array_keys($uids);
                    $ph = implode(',', array_fill(0, count($idList), '?'));
                    foreach ($db->fetchAll('SELECT username, email FROM ' . $db->table('users') . " WHERE status = 1 AND id IN ({$ph})", $idList) as $u) {
                        if (filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL)) {
                            try {
                                $app->mailer()->send((string)$u['email'], $subj, str_replace('{username}', (string)$u['username'], $body));
                                $sent++;
                            } catch (\Throwable) {
                                // Ignorieren
                            }
                        }
                    }
                }
                Session::flash('success', "Rundmail wurde an {$sent} War-Squad-Mitglied(er) versendet.");
            }
            return Response::redirect('index.php?route=clan-wars&tab=mail');
        }

        // 8. Konfiguration speichern
        if ($action === 'save_config') {
            $newCfg = [
                'war_enabled'          => $request->postInt('war_enabled', 0) ? 1 : 0,
                'clan_tag'             => mb_substr(trim($request->postString('clan_tag', 'mNG |')), 0, 40),
                'our_country'          => mb_substr(trim($request->postString('our_country', 'DE')), 0, 16),
                'wars_enabled'         => $request->postInt('wars_enabled', 0) ? 1 : 0,
                'wars_min_role'        => $request->postString('wars_min_role', 'guest'),
                'wars_per_page'        => max(5, min(50, $request->postInt('wars_per_page', 10))),
                'lineup_min_role'      => $request->postString('lineup_min_role', 'member'),
                'fightus_enabled'      => $request->postInt('fightus_enabled', 0) ? 1 : 0,
                'fightus_min_role'     => $request->postString('fightus_min_role', 'guest'),
                'fightus_captcha'      => $request->postInt('fightus_captcha', 0) ? 1 : 0,
                'stats_enabled'        => $request->postInt('stats_enabled', 0) ? 1 : 0,
                'stats_min_role'       => $request->postString('stats_min_role', 'guest'),
                'maps_enabled'         => $request->postInt('maps_enabled', 0) ? 1 : 0,
                'maps_min_role'        => $request->postString('maps_min_role', 'guest'),
                'maps_per_page'        => max(6, min(40, $request->postInt('maps_per_page', 10))),
                'squads_enabled'       => $request->postInt('squads_enabled', 0) ? 1 : 0,
                'squads_collapsible'   => $request->postInt('squads_collapsible', 0) ? 1 : 0,
                'squads_per_page'      => max(5, min(50, $request->postInt('squads_per_page', 10))),
                'squads_min_role'      => $request->postString('squads_min_role', 'guest'),
                'joinus_enabled'       => $request->postInt('joinus_enabled', 0) ? 1 : 0,
                'joinus_min_role'      => $request->postString('joinus_min_role', 'guest'),
                'joinus_min_age_on'    => $request->postInt('joinus_min_age_on', 0) ? 1 : 0,
                'joinus_min_age'       => max(12, min(40, $request->postInt('joinus_min_age', 16))),
                'joinus_per_page_admin'=> max(5, min(50, $request->postInt('joinus_per_page_admin', 10))),
                'treasury_enabled'     => $request->postInt('treasury_enabled', 0) ? 1 : 0,
                'treasury_min_role'    => $request->postString('treasury_min_role', 'member'),
                'treasury_per_page_in' => max(5, min(50, $request->postInt('treasury_per_page_in', 10))),
                'treasury_per_page_out'=> max(5, min(50, $request->postInt('treasury_per_page_out', 10))),
                'voluntary_enabled'    => $request->postInt('voluntary_enabled', 0) ? 1 : 0,
                'voluntary_min_role'   => $request->postString('voluntary_min_role', 'user'),
                'bank_holder'          => mb_substr(trim($request->postString('bank_holder')), 0, 120),
                'bank_name'            => mb_substr(trim($request->postString('bank_name')), 0, 120),
                'bank_account'         => mb_substr(trim($request->postString('bank_account')), 0, 80),
                'bank_bic'             => mb_substr(trim($request->postString('bank_bic')), 0, 40),
                'navbox_combined'      => $request->postInt('navbox_combined', 1) ? 1 : 0,
                'navbox_max'           => max(1, min(15, $request->postInt('navbox_max', 4))),
                'navbox_scroll'        => $request->postInt('navbox_scroll', 0) ? 1 : 0,
                'navbox_scroll_dir'    => $request->postString('navbox_scroll_dir', 'up') === 'down' ? 'down' : 'up',
                'navbox_scroll_height' => max(120, min(420, $request->postInt('navbox_scroll_height', 210))),
                'navbox_scroll_speed'  => max(1, min(99, $request->postInt('navbox_scroll_speed', 18))),
                'admin_per_page'       => max(5, min(50, $request->postInt('admin_per_page', 10))),
                'max_img_width'        => max(32, min(600, $request->postInt('max_img_width', 100))),
                'max_img_height'       => max(32, min(600, $request->postInt('max_img_height', 100))),
                'notify_war_emails'    => trim($request->postString('notify_war_emails')),
                'notify_war_pm_ids'    => trim($request->postString('notify_war_pm_ids')),
                'notify_join_emails'   => trim($request->postString('notify_join_emails')),
                'notify_join_pm_ids'   => trim($request->postString('notify_join_pm_ids')),
                'notify_cash_emails'   => trim($request->postString('notify_cash_emails')),
                'notify_cash_pm_ids'   => trim($request->postString('notify_cash_pm_ids')),
                'color_win'            => $request->postString('color_win', '#16a34a'),
                'color_loss'           => $request->postString('color_loss', '#dc2626'),
                'color_draw'           => $request->postString('color_draw', '#d97706'),
                'color_other'          => $request->postString('color_other', '#2268a0'),
                'color_accent'         => $request->postString('color_accent', '#147a42'),
                'color_bg_div'         => $request->postString('color_bg_div', '#000000'),
                'color_bg_text'        => $request->postString('color_bg_text', '#000000'),
                'color_bar_bg'         => $request->postString('color_bar_bg', '#a4b6c4'),
            ];
            WarTreasuryService::saveConfig($db, $app->config(), $newCfg);
            Session::flash('success', 'Warplaner- & Clankasse-Einstellungen wurden gespeichert.');
            return Response::redirect('index.php?route=clan-wars&tab=config');
        }

        return Response::redirect('index.php?route=clan-wars');
    }

    private static function handleDropdownPost(Request $request, Database $db, string $action): Response
    {
        $upImg = $request->file('image_file');
        $delImg = $request->postInt('delete_image', 0) === 1;
        if ($action === 'dd_save_game') {
            $id = $request->postInt('id', 0);
            $name = trim($request->postString('name'));
            if ($name !== '') {
                $img = $delImg ? '' : trim($request->postString('existing_image'));
                if ($upImg !== null && !empty($upImg['tmp_name'])) {
                    $up = WarTreasuryService::handleImageUpload($upImg, 'images', 'game');
                    if ($up['ok']) {
                        $img = $up['file'];
                    }
                }
                $row = [
                    'name'        => mb_substr($name, 0, 80),
                    'description' => mb_substr(trim($request->postString('description')), 0, 160),
                    'image_file'  => $img,
                    'sorting'     => $request->postInt('sorting', 0),
                    'is_active'   => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($id > 0) {
                    $db->update('plug_war_games', $row, ['id' => $id]);
                } else {
                    $db->insert('plug_war_games', $row);
                }
                Session::flash('success', 'Game „' . $name . '“ wurde gespeichert.');
            }
        } elseif ($action === 'dd_del_game') {
            $db->delete('plug_war_games', ['id' => $request->postInt('id', 0)]);
        } elseif ($action === 'dd_save_squad') {
            $sid = $request->postInt('id', 0);
            $name = trim($request->postString('name'));
            if ($name !== '') {
                $rawM = $request->post('member_ids', []);
                $mids = [];
                if (is_array($rawM)) {
                    $rawInts = array_map('intval', $rawM);
                    if (!in_array(-1, $rawInts, true)) {
                        $mids = array_values(array_unique(array_filter($rawInts, static fn(int $x): bool => $x > 0)));
                    }
                }
                $img = $delImg ? '' : trim($request->postString('existing_image'));
                if ($upImg !== null && !empty($upImg['tmp_name'])) {
                    $up = WarTreasuryService::handleImageUpload($upImg, 'images', 'squad');
                    if ($up['ok']) {
                        $img = $up['file'];
                    }
                }
                $row = [
                    'name'            => mb_substr($name, 0, 80),
                    'description'     => mb_substr(trim($request->postString('description')), 0, 160),
                    'member_ids_json' => json_encode($mids) ?: '[]',
                    'image_file'      => $img,
                    'sorting'         => $request->postInt('sorting', 0),
                    'is_active'       => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($sid > 0) {
                    $db->update('plug_war_squads', $row, ['id' => $sid]);
                } else {
                    $db->insert('plug_war_squads', $row);
                }
                Session::flash('success', 'War-Squad „' . $name . '“ wurde gespeichert.');
            }
        } elseif ($action === 'dd_del_squad') {
            $db->delete('plug_war_squads', ['id' => $request->postInt('id', 0)]);
        } elseif ($action === 'dd_save_match') {
            $id = $request->postInt('id', 0);
            $name = trim($request->postString('name'));
            if ($name !== '') {
                $img = $delImg ? '' : trim($request->postString('existing_image'));
                if ($upImg !== null && !empty($upImg['tmp_name'])) {
                    $up = WarTreasuryService::handleImageUpload($upImg, 'images', 'match');
                    if ($up['ok']) {
                        $img = $up['file'];
                    }
                }
                $row = [
                    'name'        => mb_substr($name, 0, 80),
                    'description' => mb_substr(trim($request->postString('description')), 0, 160),
                    'image_file'  => $img,
                    'sorting'     => $request->postInt('sorting', 0),
                    'is_active'   => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($id > 0) {
                    $db->update('plug_war_matches', $row, ['id' => $id]);
                } else {
                    $db->insert('plug_war_matches', $row);
                }
                Session::flash('success', 'Matchtyp „' . $name . '“ wurde gespeichert.');
            }
        } elseif ($action === 'dd_del_match') {
            $db->delete('plug_war_matches', ['id' => $request->postInt('id', 0)]);
        } elseif ($action === 'dd_save_type') {
            $id = $request->postInt('id', 0);
            $name = trim($request->postString('name'));
            if ($name !== '') {
                $row = [
                    'name'        => mb_substr($name, 0, 80),
                    'description' => mb_substr(trim($request->postString('description')), 0, 160),
                    'sorting'     => $request->postInt('sorting', 0),
                    'is_active'   => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($id > 0) {
                    $db->update('plug_war_types', $row, ['id' => $id]);
                } else {
                    $db->insert('plug_war_types', $row);
                }
                Session::flash('success', 'Spieltyp „' . $name . '“ wurde gespeichert.');
            }
        } elseif ($action === 'dd_del_type') {
            $db->delete('plug_war_types', ['id' => $request->postInt('id', 0)]);
        } elseif ($action === 'dd_save_loc') {
            $id = $request->postInt('id', 0);
            $ip = trim($request->postString('server_ip'));
            $gName = trim($request->postString('game_name'));
            if ($ip !== '' || $gName !== '') {
                $row = [
                    'game_name'   => mb_substr($gName, 0, 80),
                    'server_ip'   => mb_substr($ip, 0, 120),
                    'server_port' => mb_substr(trim($request->postString('server_port')), 0, 40),
                    'info_text'   => mb_substr(trim($request->postString('info_text')), 0, 200),
                    'sorting'     => $request->postInt('sorting', 0),
                    'is_active'   => $request->postInt('is_active', 1) ? 1 : 0,
                ];
                if ($id > 0) {
                    $db->update('plug_war_locations', $row, ['id' => $id]);
                } else {
                    $db->insert('plug_war_locations', $row);
                }
                Session::flash('success', 'Location wurde gespeichert.');
            }
        } elseif ($action === 'dd_del_loc') {
            $db->delete('plug_war_locations', ['id' => $request->postInt('id', 0)]);
        }
        return Response::redirect('index.php?route=clan-wars&tab=dropdowns');
    }

    /**
     * 1:1 Clanwars & Anfragen Übersicht exakt nach Vorlage:
     * 1) Offene Anfragen (+ Neuen War erstellen)
     * 2) Aktive Games
     * 3) Games erledigt (Game-Icon, Gegner, Squad, einzelne farbige Runden-Ergebnisse, Datum, Zeit, „anschauen“-Pill)
     *
     * @param array<string, mixed> $cfg
     */
    private static function renderTabWars(Request $request, AdminApp $admin, array $cfg): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $wTbl = $db->table('plug_wars');

        $topSection = '';

        // 1:1 Ansicht: Neuen War erstellen (?action=new) – exakt nach Screenshot (4 dunkelgrüne Balken + Fußleiste)
        if ($request->getString('action') === 'new') {
            $games = $db->fetchAll('SELECT name FROM ' . $db->table('plug_war_games') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
            $squads = $db->fetchAll('SELECT name FROM ' . $db->table('plug_war_squads') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
            $matches = $db->fetchAll('SELECT name FROM ' . $db->table('plug_war_matches') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
            $types = $db->fetchAll('SELECT name FROM ' . $db->table('plug_war_types') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
            $locations = $db->fetchAll('SELECT game_name, server_ip, server_port, info_text FROM ' . $db->table('plug_war_locations') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');
            $customFields = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_fields') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');

            // Vorhandene Clans (für „Vorhandenen Clan wählen“-Auto-Fill)
            $clanRows = $db->fetchAll("SELECT opponent, opponent_tag, opponent_leader, opponent_email, opponent_homepage, opponent_discord, opponent_country, opponent_logo FROM {$wTbl} WHERE opponent != '' ORDER BY id DESC LIMIT 1000");
            $clanMap = [];
            foreach ($clanRows as $cr) {
                $cName = trim((string)$cr['opponent']);
                $cKey = mb_strtolower($cName);
                if ($cName === '' || isset($clanMap[$cKey])) {
                    continue;
                }
                $clanMap[$cKey] = [
                    'opponent' => $cName,
                    'tag'      => (string)($cr['opponent_tag'] ?? ''),
                    'leader'   => (string)($cr['opponent_leader'] ?? ''),
                    'email'    => (string)($cr['opponent_email'] ?? ''),
                    'homepage' => (string)($cr['opponent_homepage'] ?? ''),
                    'discord'  => (string)($cr['opponent_discord'] ?? ''),
                    'country'  => (string)($cr['opponent_country'] ?? ''),
                    'logo'     => (string)($cr['opponent_logo'] ?? ''),
                ];
            }
            ksort($clanMap);
            $clanOpts = '<option value="">Kein Clan wählen</option>';
            foreach ($clanMap as $ck => $cm) {
                $clanOpts .= '<option value="' . $e($ck) . '">' . $e($cm['opponent']) . '</option>';
            }

            $gameOpts = '<option value="">kein Spiel auswählen</option>';
            foreach ($games as $g) {
                $gameOpts .= '<option value="' . $e($g['name']) . '">' . $e($g['name']) . '</option>';
            }
            $matchOpts = '<option value="">kein Match auswählen</option>';
            foreach ($matches as $m) {
                $matchOpts .= '<option value="' . $e($m['name']) . '">' . $e($m['name']) . '</option>';
            }
            $typeOpts = '<option value="">kein Typ auswählen</option>';
            foreach ($types as $t) {
                $typeOpts .= '<option value="' . $e($t['name']) . '">' . $e($t['name']) . '</option>';
            }
            $locOpts = '<option value="">keine Location auswählen</option>';
            foreach ($locations as $loc) {
                $srv = trim((string)$loc['server_ip'] . ((string)$loc['server_port'] !== '' ? ':' . (string)$loc['server_port'] : ''));
                $lbl = trim(((string)$loc['game_name'] !== '' ? (string)$loc['game_name'] . ' : ' : '') . $srv . ((string)$loc['info_text'] !== '' ? ' (' . (string)$loc['info_text'] . ')' : ''));
                if ($lbl !== '') {
                    $locOpts .= '<option value="' . $e($lbl) . '">' . $e($lbl) . '</option>';
                }
            }
            foreach (['Nach Absprache', 'Unser Server', 'Server Gegner'] as $stdLoc) {
                $locOpts .= '<option value="' . $e($stdLoc) . '">' . $e($stdLoc) . '</option>';
            }
            $squadOpts = '<option value="">kein Squad auswählen</option>';
            foreach ($squads as $s) {
                $squadOpts .= '<option value="' . $e($s['name']) . '">' . $e($s['name']) . '</option>';
            }

            $countryOpts = '<option value="">Keine Angabe</option>';
            foreach (Flags::supportedCodes() as $cc) {
                $countryOpts .= '<option value="' . $e($cc) . '">' . $e(Flags::label($cc)) . '</option>';
            }

            // Dynamische FightUs-Felder im Kontakt-Abschnitt (z. B. Spieler pro Team*)
            $cfHtml = '';
            foreach ($customFields as $cf) {
                $cfId = (int)$cf['id'];
                $cfReq = !empty($cf['is_required']);
                $star = $cfReq ? '<span class="mnc-wa-req">*</span>' : '';
                $reqAttr = $cfReq ? ' required' : '';
                if ((string)$cf['field_type'] === 'select') {
                    $opts = json_decode((string)($cf['options_json'] ?? '[]'), true);
                    $sel = '<select name="cf_' . $cfId . '" class="mnc-wa-sel-auto"' . $reqAttr . '><option value="">Keine Auswahl</option>';
                    if (is_array($opts)) {
                        foreach ($opts as $optVal) {
                            $sel .= '<option value="' . $e((string)$optVal) . '">' . $e((string)$optVal) . '</option>';
                        }
                    }
                    $sel .= '</select>';
                    $cfHtml .= '<tr><td>' . $e($cf['name']) . $star . '</td><td>' . $sel . '</td></tr>';
                } else {
                    $cfHtml .= '<tr><td>' . $e($cf['name']) . $star . '</td><td><input type="text" name="cf_' . $cfId . '"' . $reqAttr . '></td></tr>';
                }
            }

            $clanJson = json_encode($clanMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';

            $topSection = '<form method="post" action="index.php?route=clan-wars" enctype="multipart/form-data">'
                . '<input type="hidden" name="war_action" value="create">'
                . '<div class="mnc-wa-panel">'
                . '<div class="mnc-wa-head"><span>Neuen War erstellen</span></div>'
                . '<table class="mnc-wa-form-tbl"><tbody>'
                . '<tr><td>Vorhandenen Clan wählen</td><td><div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">'
                . '<select id="mncWarClanPick" class="mnc-wa-sel-auto">' . $clanOpts . '</select>'
                . '<span style="font-size:12.5px;color:#334155;">(Bitte zuerst auswählen)</span></div></td></tr>'
                . '<tr><td>Spiel<span class="mnc-wa-req">*</span></td><td><select name="game" required>' . $gameOpts . '</select></td></tr>'
                . '<tr><td>Matchtyp<span class="mnc-wa-req">*</span></td><td><select name="match_kind" required>' . $matchOpts . '</select></td></tr>'
                . '<tr><td>Typ<span class="mnc-wa-req">*</span></td><td><select name="match_type" required>' . $typeOpts . '</select></td></tr>'
                . '<tr><td>Location<span class="mnc-wa-req">*</span></td><td><select name="location_text" required>' . $locOpts . '</select></td></tr>'
                . '<tr><td>Squad herausfordern</td><td><select name="squad_name">' . $squadOpts . '</select></td></tr>'
                . '<tr><td>Herkunft Gegner</td><td><select name="opponent_country" id="mncWarOppCountry" class="mnc-wa-sel-auto">' . $countryOpts . '</select></td></tr>'
                . '<tr><td>Wie viele Maps?</td><td><input type="number" name="rounds_planned" min="1" max="20" class="mnc-wa-in-sm"></td></tr>'
                . '<tr><td colspan="2" class="mnc-wa-subhead">Kontakt</td></tr>'
                . '<tr><td>Dein Name (Gegner)<span class="mnc-wa-req">*</span></td><td><input type="text" name="opponent_leader" id="mncWarOppLeader" required></td></tr>'
                . '<tr><td>Deine eMail (Gegner)<span class="mnc-wa-req">*</span></td><td><input type="email" name="opponent_email" id="mncWarOppEmail" required></td></tr>'
                . '<tr><td>Ein Link für eMail versenden anzeigen?<span class="mnc-wa-cfg-desc">Deine eMail wird nicht angezeigt(Spamschutz).</span></td>'
                . '<td><input type="checkbox" name="opponent_email_public" value="1"></td></tr>'
                . '<tr><td>Homepage (Gegner und ohne http:// eintragen )</td><td><input type="text" name="opponent_homepage" id="mncWarOppHp"></td></tr>'
                . '<tr><td>Discord (Gegner)</td><td><input type="text" name="opponent_discord" id="mncWarOppDiscord" class="mnc-wa-in-auto" style="min-width:250px;"></td></tr>'
                . '<tr><td>Discord in der Warübersicht anzeigen?</td><td><input type="checkbox" name="opponent_discord_public" value="1"></td></tr>'
                . $cfHtml
                . '<tr><td colspan="2" class="mnc-wa-subhead">Event</td></tr>'
                . '<tr><td>Datum / Zeit<span class="mnc-wa-req">*</span></td><td><input type="datetime-local" name="match_at" required class="mnc-wa-in-auto"></td></tr>'
                . '<tr><td>Teamname (Gegner)<span class="mnc-wa-req">*</span></td><td><input type="text" name="opponent" id="mncWarOppName" required></td></tr>'
                . '<tr><td>Eurer Clantag (Gegner) (Bsp. mNG |)<span class="mnc-wa-req">*</span></td><td><input type="text" name="opponent_tag" id="mncWarOppTag" required></td></tr>'
                . '<tr><td>Team (Gegner)<span class="mnc-wa-cfg-desc">Bitte die Nickname`s untereinander eingeben.</span></td><td><textarea name="opponent_fighters" rows="3"></textarea></td></tr>'
                . '<tr><td colspan="2" class="mnc-wa-subhead">Info Fight</td></tr>'
                . '<tr><td>Gewünschte Map`s</td><td><textarea name="maps" rows="3"></textarea></td></tr>'
                . '<tr><td>Herkunft Squad</td><td><select name="our_country" class="mnc-wa-sel-auto">' . $countryOpts . '</select></td></tr>'
                . '<tr><td>Zusatzinfo</td><td><textarea name="report" rows="3"></textarea></td></tr>'
                . '<tr><td>Pfad zum Banner</td><td><input type="text" name="opponent_logo_url" id="mncWarOppLogo"></td></tr>'
                . '<tr><td>Oder ein Bild hochladen. Optimal 460 x 60 Pixel.</td><td><input type="file" name="opponent_logo_file" accept="image/*"></td></tr>'
                . '</tbody></table>'
                . '<div class="mnc-wa-submitbar">'
                . '<button type="submit" class="mnc-wa-btn-green">War erstellen</button>'
                . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=wars">abbrechen</a>'
                . '</div></div></form>'
                . '<script>(function(){var m=' . $clanJson . ';var s=document.getElementById("mncWarClanPick");if(!s)return;'
                . 's.addEventListener("change",function(){var d=m[this.value];if(!d)return;'
                . 'var set=function(id,v){var el=document.getElementById(id);if(el&&v!==undefined)el.value=v;};'
                . 'set("mncWarOppName",d.opponent);set("mncWarOppTag",d.tag);set("mncWarOppLeader",d.leader);'
                . 'set("mncWarOppEmail",d.email);set("mncWarOppHp",d.homepage);set("mncWarOppDiscord",d.discord);'
                . 'set("mncWarOppCountry",d.country);set("mncWarOppLogo",d.logo);});})();</script>';
        }

        // Ansicht: War anschauen & bearbeiten (?edit=<id>)
        $editId = $request->getInt('edit', 0);
        $editWar = $editId > 0 ? $db->fetchOne("SELECT * FROM {$wTbl} WHERE id = ? LIMIT 1", [$editId]) : null;
        if (is_array($editWar)) {
            $rounds = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_results') . ' WHERE war_id = ? ORDER BY sorting ASC, id ASC', [$editId]);
            $modeEdit = $request->getString('mode') === 'edit' || !in_array((string)($editWar['state'] ?? ''), ['finished', 'cancelled'], true);

            if (!$modeEdit) {
                // 1:1 Detailansicht „WAR“ für abgeschlossene Wars (exakt nach Vorlage + Bearbeiten-Button)
                $lineups = $db->fetchAll(
                    'SELECT l.status, l.note, u.username FROM ' . $db->table('plug_war_lineup') . ' l '
                    . 'LEFT JOIN ' . $db->table('users') . ' u ON u.id = l.user_id WHERE l.war_id = ? ORDER BY l.id ASC',
                    [$editId]
                );
                $ourFIds = array_values(array_filter(array_map('intval', (array)(json_decode((string)($editWar['our_fighters_json'] ?? '[]'), true) ?: []))));
                $ourFighterNames = [];
                if ($ourFIds !== []) {
                    $phF = implode(',', array_fill(0, count($ourFIds), '?'));
                    foreach ($db->fetchAll('SELECT username FROM ' . $db->table('users') . " WHERE id IN ({$phF})", $ourFIds) as $fu) {
                        $ourFighterNames[] = (string)$fu['username'];
                    }
                }
                $extraMap = json_decode((string)($editWar['extra_fields_json'] ?? '{}'), true);
                if (!is_array($extraMap)) {
                    $extraMap = [];
                }
                $oppFlag = WarTreasuryService::renderFlag((string)($editWar['opponent_country'] ?? ''), 18);
                $ourFlag = WarTreasuryService::renderFlag((string)($editWar['our_country'] ?? ''), 18);
                $oppLogoRaw = trim((string)($editWar['opponent_logo'] ?? ''));
                $oppLogoUrl = '';
                if ($oppLogoRaw !== '') {
                    $oppLogoUrl = preg_match('#^https?://#i', $oppLogoRaw)
                        ? $oppLogoRaw
                        : WarTreasuryService::resolveAssetUrl($oppLogoRaw, 'images');
                }
                $ts = (int)$editWar['match_at'];
                $wd = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
                $dateLabel = $ts > 0 ? ($wd[(int)date('w', $ts)] . ' ' . date('d.m.Y', $ts)) : '—';

                $resTableRows = '';
                $sumUs = 0;
                $sumThem = 0;
                $idx = 0;
                foreach ($rounds as $rr) {
                    $idx++;
                    $ru = (int)$rr['score_us'];
                    $rt = (int)$rr['score_them'];
                    $sumUs += $ru;
                    $sumThem += $rt;
                    $cls = $ru > $rt ? 'mnc-wa-res-win' : ($ru < $rt ? 'mnc-wa-res-loss' : 'mnc-wa-res-draw');
                    $lbl = $ru > $rt ? 'Won' : ($ru < $rt ? 'Lost' : 'Draw');
                    $scrUrl = (string)$rr['screen_image'] !== '' ? WarTreasuryService::resolveAssetUrl((string)$rr['screen_image'], 'screens') : '';
                    $scrHtml = $scrUrl !== '' ? '<a href="' . $e($scrUrl) . '" target="_blank">[screenshot]</a>' : '<span class="mnc-muted">—</span>';
                    $resTableRows .= '<tr><td>Ergebnis ' . $idx . '</td>'
                        . '<td><span class="' . $cls . '">' . $ru . ' : ' . $rt . '</span></td>'
                        . '<td><span class="' . $cls . '">' . $lbl . '</span></td>'
                        . '<td>' . $scrHtml . '</td>'
                        . '<td>' . $e((string)$rr['map_name']) . '</td></tr>';
                }
                if ($idx === 0) {
                    $sumUs = (int)$editWar['score_us'];
                    $sumThem = (int)$editWar['score_them'];
                }
                $noPlay = !empty($editWar['is_no_play']) || (string)$editWar['status'] === 'no_play';
                $totCls = $noPlay ? 'mnc-wa-res-loss' : ($sumUs > $sumThem ? 'mnc-wa-res-win' : ($sumUs < $sumThem ? 'mnc-wa-res-loss' : 'mnc-wa-res-draw'));
                $totLbl = $noPlay ? 'ausgefallen' : ($sumUs > $sumThem ? 'Won' : ($sumUs < $sumThem ? 'Lost' : 'Draw'));
                $clanTag = (string)($cfg['clan_tag'] ?? 'mNG |');
                $winnerText = $noPlay
                    ? 'Ausgefallen (No Play)'
                    : ($sumUs > $sumThem ? 'Sieger ' . $clanTag : ($sumUs < $sumThem ? 'Sieger ' . (string)$editWar['opponent'] : 'Unentschieden'));

                $extraRowsHtml = '';
                foreach ($extraMap as $ek => $ev) {
                    $extraRowsHtml .= '<tr><td>' . $e($ek) . ':</td><td>' . $e((string)$ev) . '</td></tr>';
                }

                $lineupText = '<div style="text-align:center;font-style:italic;color:#64748b;padding:8px 14px;">Es gibt keine Zu- oder Absage.</div>';
                if ($lineups !== []) {
                    $luParts = [];
                    foreach ($lineups as $lu) {
                        $lSt = match ((string)$lu['status']) {
                            'yes'   => '<span style="color:#15803d;font-weight:700;">Zusage</span>',
                            'no'    => '<span style="color:#dc2626;font-weight:700;">Absage</span>',
                            default => '<span style="color:#b45309;font-weight:700;">Unsicher</span>',
                        };
                        $luParts[] = $e((string)($lu['username'] ?? 'Mitglied')) . ' (' . $lSt . ')';
                    }
                    $lineupText = '<div style="text-align:center;padding:8px 14px;font-size:12.5px;">' . implode(' &middot; ', $luParts) . '</div>';
                }

                $topSection = '<div class="mnc-wa-panel">'
                    . '<div class="mnc-wa-head" style="justify-content:center;"><span>WAR</span></div>'
                    . '<table class="mnc-wa-form-tbl"><tbody>'
                    . '<tr><td>Spiel</td><td>' . $e((string)$editWar['game']) . '</td></tr>'
                    . '<tr><td>Matchtyp</td><td>' . $e((string)($editWar['match_kind'] ?? '—')) . '</td></tr>'
                    . '<tr><td>Typ</td><td>' . $e((string)$editWar['match_type']) . '</td></tr>'
                    . '<tr><td>Squad herausfordern</td><td>' . $e((string)$editWar['squad_name']) . '</td></tr>'
                    . '<tr><td>Herkunft Gegner</td><td>' . ($oppFlag !== '' ? $oppFlag : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Map(s)</td><td>' . (int)($editWar['rounds_planned'] ?? max(1, count($rounds))) . '</td></tr>'
                    . '<tr><td>Name</td><td>' . $e((string)($editWar['opponent_leader'] ?: 'Keine Angabe')) . '</td></tr>'
                    . '<tr><td>eMail</td><td>' . ((string)($editWar['opponent_email'] ?? '') !== '' ? '<a href="mailto:' . $e($editWar['opponent_email']) . '">' . $e($editWar['opponent_email']) . ' eine EMail senden?</a>' : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Verlinkung der eMail sichtbar</td><td>' . (!empty($editWar['opponent_email_public']) ? 'Ja' : 'Nein') . '</td></tr>'
                    . '<tr><td>Homepage</td><td>' . $e((string)($editWar['opponent_homepage'] ?: 'Keine Angabe')) . '</td></tr>'
                    . '<tr><td>Discord</td><td>' . $e((string)($editWar['opponent_discord'] ?: 'Keine Angabe')) . '</td></tr>'
                    . '<tr><td>Discord sichtbar</td><td>' . (!empty($editWar['opponent_discord_public']) ? 'Ja' : 'Nein') . '</td></tr>'
                    . $extraRowsHtml
                    . '<tr><td>Wann wurde die Anfrage erstellt?</td><td>' . ((int)$editWar['created_at'] > 0 ? date('d.m.Y - H:i', (int)$editWar['created_at']) : '—') . '</td></tr>'
                    . '<tr><td>Datum War</td><td>' . $e($dateLabel) . '</td></tr>'
                    . '<tr><td>Zeit War</td><td>' . ($ts > 0 ? date('H:i', $ts) : '—') . '</td></tr>'
                    . '<tr><td>Teamname</td><td>' . $e((string)$editWar['opponent']) . '</td></tr>'
                    . '<tr><td>Clantag</td><td>' . $e((string)($editWar['opponent_tag'] ?: $editWar['opponent'])) . '</td></tr>'
                    . '<tr><td>Location</td><td>' . $e((string)($editWar['location_text'] ?: 'Keine Angabe')) . '</td></tr>'
                    . '<tr><td>Team Gegner</td><td>' . ($editWar['opponent_fighters'] !== '' ? nl2br($e((string)$editWar['opponent_fighters'])) : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Gewünschte Map`s</td><td>' . ($editWar['maps'] !== '' ? $e((string)$editWar['maps']) : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Zusatzinfo</td><td>' . ($editWar['report'] !== '' ? nl2br($e((string)$editWar['report'])) : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Herkunft Squad</td><td>' . ($ourFlag !== '' ? $ourFlag : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Pfad zum Banner</td><td>' . ($oppLogoRaw !== '' && preg_match('#^https?://#i', $oppLogoRaw) ? $e($oppLogoRaw) : 'Keine Angabe') . '</td></tr>'
                    . ($oppLogoUrl !== '' ? '<tr><td>Banner vom Gegner</td><td><img src="' . $e($oppLogoUrl) . '" alt="Banner" style="max-width:460px;max-height:70px;border-radius:4px;"></td></tr>' : '')
                    . '<tr><td>Fighter</td><td>' . ($ourFighterNames !== [] ? $e(implode(', ', $ourFighterNames)) : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Fighter extern</td><td>' . $e((string)($editWar['external_fighters'] ?: 'Keine Angabe')) . '</td></tr>'
                    . '<tr><td>Kommentar</td><td>' . ($editWar['our_notes'] !== '' ? nl2br($e((string)$editWar['our_notes'])) : 'Keinen Kommentar') . '</td></tr>'
                    . '<tr><td>Zuletzt bearbeitet am</td><td>' . ((int)($editWar['updated_at'] ?? 0) > 0 ? date('d.m.Y - H:i', (int)$editWar['updated_at']) : '—') . '</td></tr>'
                    . '</tbody></table>'
                    . '<div class="mnc-wa-resbox"><table><thead><tr><th>Info</th><th>Ergebnis</th><th>Result</th><th>Screenshot</th><th>Maps</th></tr></thead><tbody>'
                    . $resTableRows
                    . '<tr><td><strong>Gesamt:</strong></td><td><span class="' . $totCls . '">' . $sumUs . ' : ' . $sumThem . '</span></td><td><span class="' . $totCls . '">' . $totLbl . '</span></td><td></td><td></td></tr>'
                    . '<tr><td><strong>Resultat</strong></td><td colspan="4"><strong>' . $e($winnerText) . '</strong></td></tr>'
                    . '</tbody></table></div>'
                    . $lineupText
                    . '<form method="post" action="index.php?route=clan-wars">'
                    . '<input type="hidden" name="war_action" value="reactivate"><input type="hidden" name="id" value="' . $editId . '">'
                    . '<table class="mnc-wa-form-tbl"><tbody>'
                    . '<tr><td colspan="2" style="background:var(--mnc-acp-th-top,#e6f2ea);color:var(--mnc-acp-th-text,#14532d);text-align:center;font-weight:800;padding:7px;">Zusatzinfos</td></tr>'
                    . '<tr><td>War wieder aktivieren?</td><td><label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" name="confirm_reactivate" value="1"> Bitte bei &quot;Ja&quot; einen Haken setzen?</label></td></tr>'
                    . '</tbody></table>'
                    . '<div class="mnc-wa-submitbar">'
                    . '<button type="submit" class="mnc-wa-btn-green">War aktivieren</button>'
                    . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=wars&amp;edit=' . $editId . '&amp;mode=edit">Bearbeiten &amp; Runden</a>'
                    . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=wars">abbrechen</a>'
                    . '</div></form></div>';
            } else {
                // Voller Bearbeitungs- & Runden-/Screenshot-Modus (?edit=<id>&mode=edit oder für offene/aktive Wars)
                $users = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC LIMIT 250');
                $selFighters = array_flip(array_map('intval', (array)(json_decode((string)($editWar['our_fighters_json'] ?? '[]'), true) ?: [])));
                $fighterOpts = '';
                foreach ($users as $u) {
                    $uid = (int)$u['id'];
                    $fighterOpts .= '<label class="mnc-checkbox" style="display:inline-flex;margin-right:10px;"><input type="checkbox" name="our_fighter_ids[]" value="' . $uid . '"' . (isset($selFighters[$uid]) ? ' checked' : '') . '><span>' . $e($u['username']) . '</span></label>';
                }

                $rndRows = '';
                foreach ($rounds as $r) {
                    $ru = (int)$r['score_us'];
                    $rt = (int)$r['score_them'];
                    $rCls = $ru > $rt ? 'mnc-wa-res-win' : ($ru < $rt ? 'mnc-wa-res-loss' : 'mnc-wa-res-draw');
                    $rLbl = $ru > $rt ? 'Won' : ($ru < $rt ? 'Lost' : 'Draw');
                    $rndRows .= '<tr><td><strong>' . $e($r['map_name']) . '</strong></td>'
                        . '<td><span class="' . $rCls . '">' . $ru . ' : ' . $rt . ' ' . $rLbl . '</span></td>'
                        . '<td>' . ($r['screen_image'] !== '' ? $e($r['screen_image']) : '<span class="mnc-muted">—</span>') . '</td>'
                        . '<td style="text-align:right;"><form method="post" action="index.php?route=clan-wars" class="mnc-nav-inline-form">'
                        . '<input type="hidden" name="war_action" value="delete_round"><input type="hidden" name="war_id" value="' . $editId . '"><input type="hidden" name="round_id" value="' . (int)$r['id'] . '">'
                        . '<button type="submit" class="mnc-wa-pill-del">Entfernen</button></form></td></tr>';
                }

                return '<div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">'
                    . '<a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=wars">&larr; Zurück zur Übersicht</a>'
                    . '<div style="display:flex;gap:8px;">'
                    . '<a class="mnc-wa-pill" href="../index.php?route=wars&amp;id=' . $editId . '" target="_blank">Im Frontend ansehen</a>'
                    . '<form method="post" action="index.php?route=clan-wars" class="mnc-nav-inline-form" onsubmit="return confirm(\'Clanwar wirklich löschen?\');">'
                    . '<input type="hidden" name="war_action" value="delete"><input type="hidden" name="id" value="' . $editId . '">'
                    . '<button type="submit" class="mnc-wa-pill-del">War löschen</button></form></div></div>'
                    . '<div class="mnc-grid-2">'
                    . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Clanwar #' . $editId . ' – ' . $e($editWar['opponent']) . '</span></div><div style="padding:14px;">'
                    . '<form method="post" action="index.php?route=clan-wars" enctype="multipart/form-data" class="mnc-form">'
                    . '<input type="hidden" name="war_action" value="save_war"><input type="hidden" name="id" value="' . $editId . '">'
                    . '<input type="hidden" name="existing_opponent_logo" value="' . $e($editWar['opponent_logo'] ?? '') . '">'
                    . '<div class="mnc-grid-2"><label class="mnc-field"><span>Squad</span><input type="text" name="squad_name" value="' . $e($editWar['squad_name']) . '" required></label>'
                    . '<label class="mnc-field"><span>Gegner</span><input type="text" name="opponent" value="' . $e($editWar['opponent']) . '" required></label></div>'
                    . '<div class="mnc-grid-3"><label class="mnc-field"><span>Clantag (Gegner)</span><input type="text" name="opponent_tag" value="' . $e($editWar['opponent_tag'] ?? '') . '"></label>'
                    . '<label class="mnc-field"><span>Spiel</span><input type="text" name="game" value="' . $e($editWar['game']) . '"></label>'
                    . '<label class="mnc-field"><span>Spieltyp</span><input type="text" name="match_type" value="' . $e($editWar['match_type']) . '"></label></div>'
                    . '<div class="mnc-grid-3"><label class="mnc-field"><span>Matchtyp</span><input type="text" name="match_kind" value="' . $e($editWar['match_kind'] ?? 'Funwar') . '"></label>'
                    . '<label class="mnc-field"><span>Ergebnis-Status</span><select name="status">'
                    . '<option value="upcoming"' . ($editWar['status'] === 'upcoming' ? ' selected' : '') . '>Anstehend</option>'
                    . '<option value="win"' . ($editWar['status'] === 'win' ? ' selected' : '') . '>Sieg</option>'
                    . '<option value="draw"' . ($editWar['status'] === 'draw' ? ' selected' : '') . '>Unentschieden</option>'
                    . '<option value="loss"' . ($editWar['status'] === 'loss' ? ' selected' : '') . '>Niederlage</option>'
                    . '<option value="no_play"' . ($editWar['status'] === 'no_play' ? ' selected' : '') . '>Ausgefallen (No Play)</option></select></label>'
                    . '<label class="mnc-field"><span>Phase</span><select name="state">'
                    . '<option value="pending"' . (($editWar['state'] ?? '') === 'pending' ? ' selected' : '') . '>Offene Anfrage</option>'
                    . '<option value="active"' . (($editWar['state'] ?? '') === 'active' ? ' selected' : '') . '>Aktives Game</option>'
                    . '<option value="finished"' . (($editWar['state'] ?? '') === 'finished' ? ' selected' : '') . '>Erledigt</option>'
                    . '<option value="cancelled"' . (($editWar['state'] ?? '') === 'cancelled' ? ' selected' : '') . '>Abgesagt</option></select></label></div>'
                    . '<div class="mnc-grid-3"><label class="mnc-field"><span>Termin</span><input type="datetime-local" name="match_at" value="' . date('Y-m-d\TH:i', max(0, (int)$editWar['match_at'])) . '"></label>'
                    . '<label class="mnc-field"><span>Score Wir</span><input type="number" name="score_us" value="' . (int)$editWar['score_us'] . '" min="0"></label>'
                    . '<label class="mnc-field"><span>Score Gegner</span><input type="number" name="score_them" value="' . (int)$editWar['score_them'] . '" min="0"></label></div>'
                    . '<div class="mnc-grid-2"><label class="mnc-field"><span>Location</span><input type="text" name="location_text" value="' . $e($editWar['location_text'] ?? '') . '"></label>'
                    . '<label class="mnc-field"><span>Maps</span><input type="text" name="maps" value="' . $e($editWar['maps']) . '"></label></div>'
                    . '<div class="mnc-grid-3"><label class="mnc-field"><span>Name (Gegner)</span><input type="text" name="opponent_leader" value="' . $e($editWar['opponent_leader'] ?? '') . '"></label>'
                    . '<label class="mnc-field"><span>eMail (Gegner)</span><input type="email" name="opponent_email" value="' . $e($editWar['opponent_email'] ?? '') . '"></label>'
                    . '<label class="mnc-field"><span>Discord (Gegner)</span><input type="text" name="opponent_discord" value="' . $e($editWar['opponent_discord'] ?? '') . '"></label></div>'
                    . '<div class="mnc-field"><span>Interne Fighter</span><div style="max-height:110px;overflow:auto;padding:8px;border:1px solid var(--mnc-border);border-radius:6px;">' . $fighterOpts . '</div></div>'
                    . '<label class="mnc-field"><span>Zusatzinfo / Bericht</span><textarea name="report" rows="3">' . $e($editWar['report']) . '</textarea></label>'
                    . '<button type="submit" class="mnc-wa-pill-add">Änderungen speichern</button></form></div></div>'
                    . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Map-Runden &amp; Screenshots (' . count($rounds) . ')</span></div>'
                    . '<table class="mnc-wa-tbl"><thead><tr><th>Map</th><th>Ergebnis</th><th>Screenshot</th><th style="text-align:right;">Aktion</th></tr></thead><tbody>'
                    . ($rndRows !== '' ? $rndRows : '<tr><td colspan="4" class="mnc-muted">Noch keine Einzelrunden erfasst.</td></tr>') . '</tbody></table>'
                    . '<div style="padding:14px;border-top:1px solid var(--mnc-acp-border,#dcece1);"><h3 style="margin:0 0 10px;font-size:13.5px;">+ Neue Runde eintragen</h3>'
                    . '<form method="post" action="index.php?route=clan-wars" enctype="multipart/form-data" class="mnc-form">'
                    . '<input type="hidden" name="war_action" value="add_round"><input type="hidden" name="war_id" value="' . $editId . '">'
                    . '<div class="mnc-grid-3"><label class="mnc-field"><span>Map-Name*</span><input type="text" name="map_name" required placeholder="crash"></label>'
                    . '<label class="mnc-field"><span>Punkte Wir</span><input type="number" name="score_us" value="13" min="0"></label>'
                    . '<label class="mnc-field"><span>Punkte Gegner</span><input type="number" name="score_them" value="7" min="0"></label></div>'
                    . '<label class="mnc-field"><span>Screenshot (JPG/PNG/WebP)</span><input type="file" name="screen_file" accept="image/*"></label>'
                    . '<button type="submit" class="mnc-wa-pill-add">Runde speichern</button></form></div></div>'
                    . '</div>';
            }
        }

        // Hauptansicht 1:1 wie Screenshot: 3 gestapelte dunkelgrüne Panel-Boxen!
        $gameIcons = [];
        foreach ($db->fetchAll('SELECT name, image_file FROM ' . $db->table('plug_war_games')) as $gr) {
            $gameIcons[(string)$gr['name']] = (string)$gr['image_file'];
        }

        $pending = $db->fetchAll("SELECT * FROM {$wTbl} WHERE state = 'pending' ORDER BY match_at ASC LIMIT 30");
        $active = $db->fetchAll("SELECT * FROM {$wTbl} WHERE state = 'active' ORDER BY match_at ASC LIMIT 30");

        $perPage = max(5, min(50, (int)($cfg['admin_per_page'] ?? 10)));
        if ($perPage === 15) {
            $perPage = 10;
        }
        $finTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$wTbl} WHERE state IN ('finished','cancelled')") ?? 0);
        $page = max(1, $request->getInt('page', 1));
        $offset = ($page - 1) * $perPage;
        $finished = $db->fetchAll("SELECT * FROM {$wTbl} WHERE state IN ('finished','cancelled') ORDER BY match_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");

        // Bulk-Load aller Einzelrunden für die angezeigten erledigten Wars (0 N+1 Queries!)
        $roundsByWar = [];
        if ($finished !== []) {
            $ids = array_map(static fn(array $r): int => (int)$r['id'], $finished);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            foreach ($db->fetchAll(
                'SELECT war_id, score_us, score_them FROM ' . $db->table('plug_war_results') . " WHERE war_id IN ({$ph}) ORDER BY sorting ASC, id ASC",
                $ids
            ) as $rr) {
                $roundsByWar[(int)$rr['war_id']][] = $rr;
            }
        }

        $fmtTimer = static function (int $ts): string {
            if ($ts <= 0) {
                return '—';
            }
            $diff = $ts - time();
            if ($diff <= 0) {
                return '<span style="color:#dc2626;font-weight:700;">abgelaufen</span>';
            }
            $days = (int)floor($diff / 86400);
            $hrs = (int)floor(($diff % 86400) / 3600);
            return '<span style="color:#15803d;font-weight:700;">in ' . $days . 'T ' . $hrs . 'h</span>';
        };

        $renderOpenOrActive = static function (array $rows, bool $isPending) use ($e, $gameIcons, $fmtTimer): string {
            if ($rows === []) {
                return '';
            }
            $out = '';
            foreach ($rows as $w) {
                $wid = (int)$w['id'];
                $gName = (string)$w['game'];
                $ts = (int)$w['match_at'];
                $accept = $isPending
                    ? '<form method="post" action="index.php?route=clan-wars" class="mnc-nav-inline-form">'
                      . '<input type="hidden" name="war_action" value="set_state"><input type="hidden" name="id" value="' . $wid . '"><input type="hidden" name="state" value="active">'
                      . '<button type="submit" class="mnc-wa-pill">annehmen</button></form> '
                    : '';
                $out .= '<tr>'
                    . '<td><span class="mnc-wa-gamecell">' . WarTreasuryService::renderGameIcon($gName, $gameIcons[$gName] ?? '', 16) . '<span>' . $e($gName) . '</span></span></td>'
                    . '<td>' . $e($w['opponent']) . '</td>'
                    . '<td>' . $e($w['squad_name']) . '</td>'
                    . '<td style="text-align:center;">' . $fmtTimer($ts) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . ($ts > 0 ? date('d.m.Y', $ts) : '—') . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . ($ts > 0 ? date('H:i', $ts) : '—') . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . $accept . '<a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=wars&amp;edit=' . $wid . '">anschauen</a></td>'
                    . '</tr>';
            }
            return $out;
        };

        $finRowsHtml = '';
        foreach ($finished as $w) {
            $wid = (int)$w['id'];
            $gName = (string)$w['game'];
            $ts = (int)$w['match_at'];
            $noPlay = !empty($w['is_no_play']) || (string)$w['status'] === 'no_play';

            if ($noPlay) {
                $resHtml = '<span class="mnc-wa-res-loss">ausgefallen</span>';
            } elseif (!empty($roundsByWar[$wid])) {
                $lines = [];
                foreach ($roundsByWar[$wid] as $rr) {
                    $u = (int)$rr['score_us'];
                    $t = (int)$rr['score_them'];
                    if ($u > $t) {
                        $lines[] = '<span class="mnc-wa-res-win">' . $u . ' : ' . $t . ' Won</span>';
                    } elseif ($u < $t) {
                        $lines[] = '<span class="mnc-wa-res-loss">' . $u . ' : ' . $t . ' Lost</span>';
                    } else {
                        $lines[] = '<span class="mnc-wa-res-draw">' . $u . ' : ' . $t . ' Draw</span>';
                    }
                }
                $resHtml = implode('', $lines);
            } else {
                $u = (int)$w['score_us'];
                $t = (int)$w['score_them'];
                $st = (string)$w['status'];
                $resHtml = match ($st) {
                    'win'  => '<span class="mnc-wa-res-win">' . $u . ' : ' . $t . ' Won</span>',
                    'loss' => '<span class="mnc-wa-res-loss">' . $u . ' : ' . $t . ' Lost</span>',
                    default => '<span class="mnc-wa-res-draw">' . $u . ' : ' . $t . ' Draw</span>',
                };
            }

            $finRowsHtml .= '<tr>'
                . '<td><span class="mnc-wa-gamecell">' . WarTreasuryService::renderGameIcon($gName, $gameIcons[$gName] ?? '', 16) . '<span>' . $e($gName) . '</span></span></td>'
                . '<td>' . $e($w['opponent']) . '</td>'
                . '<td>' . $e($w['squad_name']) . '</td>'
                . '<td style="text-align:center;">' . $resHtml . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . ($ts > 0 ? date('d.m.Y', $ts) : '—') . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . ($ts > 0 ? date('H:i', $ts) : '—') . '</td>'
                . '<td style="text-align:center;white-space:nowrap;"><a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=wars&amp;edit=' . $wid . '">anschauen</a></td>'
                . '</tr>';
        }

        $openBody = $renderOpenOrActive($pending, true);
        $activeBody = $renderOpenOrActive($active, false);

        return $topSection . '<div class="mnc-wa-panel">'
            . '<div class="mnc-wa-head"><span>Offene Anfragen <span class="mnc-wa-cnt-open">(' . count($pending) . ' Game(s) offen)</span></span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th>Game</th><th>Gegner</th><th>Squad</th><th style="text-align:center;">Timer</th><th style="text-align:center;">Datum</th><th style="text-align:center;">Zeit</th><th style="text-align:center;">Bearbeitung</th></tr></thead>'
            . '<tbody>' . $openBody . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=wars&amp;action=new">+ Neuen War erstellen</a></div>'
            . '</div>'
            . '<div class="mnc-wa-panel">'
            . '<div class="mnc-wa-head"><span>Aktive Games <span class="mnc-wa-cnt-active">(' . count($active) . ' Game(s) aktiv)</span></span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th>Game</th><th>Gegner</th><th>Squad</th><th style="text-align:center;">Timer</th><th style="text-align:center;">Datum</th><th style="text-align:center;">Zeit</th><th style="text-align:center;">Bearbeitung</th></tr></thead>'
            . '<tbody>' . ($activeBody !== '' ? $activeBody : '<tr><td colspan="7" style="padding:10px 14px;background:var(--mnc-acp-surface-soft,#f4faf6);"></td></tr>') . '</tbody></table>'
            . '</div>'
            . '<div class="mnc-wa-panel">'
            . '<div class="mnc-wa-head"><span>Games erledigt <span class="mnc-wa-cnt-done">(' . $finTotal . ' Game(s) geschlossen)</span></span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th>Game</th><th>Gegner</th><th>Squad</th><th style="text-align:center;">Ergebnis</th><th style="text-align:center;">Datum</th><th style="text-align:center;">Zeit</th><th style="text-align:center;">Bearbeitung</th></tr></thead>'
            . '<tbody>' . ($finRowsHtml !== '' ? $finRowsHtml : '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:14px;">Noch keine erledigten Clanwars vorhanden.</td></tr>') . '</tbody></table>'
            . '<div class="mnc-wa-foot">' . self::renderClassicPager($finTotal, $perPage, $page, 'index.php?route=clan-wars&amp;tab=wars') . '</div>'
            . '</div>';
    }

    private static function renderTabApplications(Request $request, AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        $detailSection = '';

        // 1:1 Detailansicht „Daten vom Bewerber“ (?view_app=<id>) exakt nach Screenshot über den beiden Listen
        $viewId = $request->getInt('view_app', 0);
        if ($viewId > 0) {
            $a = $db->fetchOne('SELECT * FROM ' . $db->table('plug_war_applications') . ' WHERE id = ? LIMIT 1', [$viewId]);
            if (is_array($a)) {
                $answers = json_decode((string)($a['answers_json'] ?? '{}'), true);
                $ansRows = '';
                $sendCopy = false;
                if (is_array($answers) && $answers !== []) {
                    foreach ($answers as $q => $v) {
                        if ($q === '_copy') {
                            $sendCopy = !empty($v);
                            continue;
                        }
                        $ansRows .= '<tr><td>' . $e($q) . '</td><td>' . ($v !== '' ? nl2br($e($v)) : 'Keine Angabe') . '</td></tr>';
                    }
                }
                $genderLbl = $a['gender'] === 'w' ? 'weiblich' : ($a['gender'] === 'd' ? 'divers' : 'männlich');
                $uid = (int)($a['user_id'] ?? 0);
                $hpNick = '';
                $hpNickColored = '';
                if ($uid > 0) {
                    $uRow = $db->fetchOne('SELECT username, role_slug, is_main_admin FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$uid]);
                    if (is_array($uRow)) {
                        $hpNick = (string)$uRow['username'];
                        $hpNickColored = $admin->app()->statusColors()->renderUsername($hpNick, (string)$uRow['role_slug'], 'body', '', !empty($uRow['is_main_admin']));
                    }
                }
                $bdayFmt = ($a['birthday'] !== '' && strtotime((string)$a['birthday']) !== false)
                    ? date('d.m.Y', (int)strtotime((string)$a['birthday']))
                    : 'Keine Angabe';
                $isInformed = (int)($a['replied_at'] ?? 0) > 0 || trim((string)($a['reply_text'] ?? '')) !== '';
                $isAccepted = in_array((string)$a['status'], ['accepted', 'processed'], true);
                $isNew = (string)$a['status'] === 'new';

                $jaHtml = '<span style="color:#15803d;font-weight:700;">Ja</span>';
                $neinHtml = '<span style="color:#dc2626;font-weight:700;">Nein</span>';

                $formStart = $isNew
                    ? '<form method="post" action="index.php?route=clan-wars"><input type="hidden" name="war_action" value="app_reply"><input type="hidden" name="app_id" value="' . $viewId . '">'
                    : '<form method="post" action="index.php?route=clan-wars"><input type="hidden" name="war_action" value="app_reactivate"><input type="hidden" name="app_id" value="' . $viewId . '">';

                $actionRows = $isNew
                    ? '<tr><td>Wurde der Bewerber aufgenommen?</td><td><select name="status" class="mnc-wa-sel-auto">'
                      . '<option value="accepted">Ja (Aufnehmen)</option>'
                      . '<option value="processed">Bearbeitet</option>'
                      . '<option value="declined">Nein (Ablehnen)</option></select></td></tr>'
                      . '<tr><td>Bemerkung / Antwort</td><td><textarea name="reply_text" rows="3" placeholder="Optionaler Kommentar / Antworttext">' . $e($a['reply_text']) . '</textarea></td></tr>'
                      . '<tr><td>Bewerber per E-Mail informieren?</td><td><label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" name="send_mail" value="1"> Antwort an ' . $e($a['email']) . ' senden</label></td></tr>'
                      . '<tr><td>Bewerbung löschen?</td><td><input type="checkbox" name="delete_app" value="1"></td></tr>'
                    : '<tr><td>Wurde der Bewerber informiert</td><td>' . ($isInformed ? $jaHtml : $neinHtml) . '</td></tr>'
                      . '<tr><td>Bemerkung</td><td>' . (trim((string)$a['reply_text']) !== '' ? nl2br($e($a['reply_text'])) : 'Keine Angabe') . '</td></tr>'
                      . '<tr><td>Wurde der Bewerber aufgenommen</td><td>' . ($isAccepted ? $jaHtml : $neinHtml) . '</td></tr>'
                      . '<tr><td>Bewerbung löschen?</td><td><input type="checkbox" name="delete_app" value="1"></td></tr>';

                $submitBtn = $isNew
                    ? '<button type="submit" class="mnc-wa-btn-green">Bewerbung speichern</button>'
                    : '<button type="submit" class="mnc-wa-btn-green">Wieder zur Bearbeitung aktivieren</button>';

                $detailSection = $formStart
                    . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Daten vom Bewerber</span></div>'
                    . '<table class="mnc-wa-form-tbl"><tbody>'
                    . '<tr><td>Vorname</td><td>' . $e($a['first_name'] ?: 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Nachname</td><td>' . $e($a['last_name'] ?: 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Geschlecht</td><td>' . $e($genderLbl) . '</td></tr>'
                    . '<tr><td>Geburtsdatum</td><td>' . $e($bdayFmt) . '</td></tr>'
                    . '<tr><td>Nickname</td><td>' . $e($a['nickname']) . '</td></tr>'
                    . '<tr><td>eMail</td><td><a href="mailto:' . $e($a['email']) . '" style="color:inherit;text-decoration:none;">' . $e($a['email']) . '</a></td></tr>'
                    . '<tr><td>Discord</td><td>' . $e($a['discord'] ?: 'Keine Angabe') . '</td></tr>'
                    . $ansRows
                    . '<tr><td>Hat sich der Bewerber eine Kopie zusenden lassen?</td><td>' . ($sendCopy ? $jaHtml : $neinHtml) . '</td></tr>'
                    . '<tr><td>Userid</td><td>' . ($uid > 0 ? (string)$uid : 'Keine Angabe') . '</td></tr>'
                    . '<tr><td>Nick auf der HP' . ($hpNickColored !== '' ? ' ' . $hpNickColored : '') . '</td><td>' . ($hpNick !== '' ? $e($hpNick) : 'Nicht registriert') . '</td></tr>'
                    . '<tr><td>Wann wurde die Anmeldung versendet</td><td>' . ($a['created_at'] > 0 ? date('d.m.Y - H:i', (int)$a['created_at']) : '—') . '</td></tr>'
                    . $actionRows
                    . '</tbody></table>'
                    . '<div class="mnc-wa-submitbar">' . $submitBtn . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=applications">abbrechen</a></div>'
                    . '</div></form>';
            }
        }

        // 1:1 Übersicht exakt nach Screenshot: Neue Bewerbung(en) & Alte Bewerbung(en)
        $newApps = $db->fetchAll("SELECT * FROM " . $db->table('plug_war_applications') . " WHERE status = 'new' ORDER BY created_at DESC LIMIT 50");
        $perPage = 10;
        $page = max(1, $request->getInt('page', 1));
        $off = ($page - 1) * $perPage;
        $oldTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM " . $db->table('plug_war_applications') . " WHERE status != 'new'") ?? 0);
        $oldApps = $db->fetchAll("SELECT * FROM " . $db->table('plug_war_applications') . " WHERE status != 'new' ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET {$off}");

        $newRows = '';
        foreach ($newApps as $a) {
            $aid = (int)$a['id'];
            $age = ($a['birthday'] !== '' && strtotime((string)$a['birthday']) !== false)
                ? (int)floor((time() - (int)strtotime((string)$a['birthday'])) / 31557600) : 0;
            $isReg = (int)$a['user_id'] > 0;
            $genderLbl = $a['gender'] === 'w' ? 'weiblich' : ($a['gender'] === 'd' ? 'divers' : 'männlich');
            $newRows .= '<tr>'
                . '<td>' . $e($a['first_name'] ?: $a['nickname']) . '</td>'
                . '<td>' . $e($a['email']) . '</td>'
                . '<td>' . $e($a['nickname']) . '</td>'
                . '<td style="text-align:center;">' . ($age > 0 ? $age : '—') . '</td>'
                . '<td style="text-align:center;">' . ($isReg ? '<strong style="color:#15803d;">Ja</strong>' : '<strong style="color:#dc2626;">Nein</strong>') . '</td>'
                . '<td style="text-align:center;">' . $e($genderLbl) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;"><a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=applications&amp;view_app=' . $aid . '">anschauen</a></td>'
                . '</tr>';
        }

        $oldRows = '';
        foreach ($oldApps as $a) {
            $aid = (int)$a['id'];
            $age = ($a['birthday'] !== '' && strtotime((string)$a['birthday']) !== false)
                ? (int)floor((time() - (int)strtotime((string)$a['birthday'])) / 31557600) : 0;
            $isReg = (int)$a['user_id'] > 0;
            $isAct = in_array((string)$a['status'], ['accepted', 'processed'], true);
            $genderLbl = $a['gender'] === 'w' ? 'weiblich' : ($a['gender'] === 'd' ? 'divers' : 'männlich');
            $oldRows .= '<tr>'
                . '<td>' . $e($a['first_name'] ?: $a['nickname']) . '</td>'
                . '<td>' . $e($a['email']) . '</td>'
                . '<td>' . $e($a['nickname']) . '</td>'
                . '<td style="text-align:center;">' . ($age > 0 ? $age : '—') . '</td>'
                . '<td style="text-align:center;">' . ($isReg ? '<strong style="color:#15803d;">Ja</strong>' : '<strong style="color:#dc2626;">Nein</strong>') . '</td>'
                . '<td style="text-align:center;">' . ($isAct ? '<span style="color:#15803d;font-weight:700;">Ja</span>' : '<span style="color:#dc2626;font-weight:700;">Nein</span>') . '</td>'
                . '<td style="text-align:center;">' . $e($genderLbl) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;"><a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=applications&amp;view_app=' . $aid . '">anschauen</a></td>'
                . '</tr>';
        }

        return $detailSection . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Neue Bewerbung(en)</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th>Name</th><th>eMail</th><th>Nick</th><th style="text-align:center;">Alter</th><th style="text-align:center;">Reg.</th><th style="text-align:center;">Geschlecht</th><th style="text-align:center;">anschauen</th></tr></thead>'
            . '<tbody>' . ($newRows !== '' ? $newRows : '<tr><td colspan="7" style="padding:10px 14px;background:var(--mnc-acp-surface-soft,#f4faf6);"></td></tr>') . '</tbody></table></div>'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Alte Bewerbung(en)</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th>Name</th><th>eMail</th><th>Nick</th><th style="text-align:center;">Alter</th><th style="text-align:center;">Reg.</th><th style="text-align:center;">aktiviert</th><th style="text-align:center;">Geschlecht</th><th style="text-align:center;">anschauen</th></tr></thead>'
            . '<tbody>' . ($oldRows !== '' ? $oldRows : '<tr><td colspan="8" style="padding:12px 14px;background:var(--mnc-acp-surface-soft,#f4faf6);"></td></tr>') . '</tbody></table>'
            . '<div class="mnc-wa-foot">' . self::renderClassicPager($oldTotal, $perPage, $page, 'index.php?route=clan-wars&amp;tab=applications') . '</div></div>';
    }

    private static function renderTabDropdowns(Request $request, AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $users = $db->fetchAll('SELECT id, username, role_slug FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC LIMIT 250');
        $roleLabels = [
            'mainadmin' => 'Administratoren',
            'admin'     => 'Administratoren',
            'mod'       => 'Moderatoren',
            'member'    => 'Member',
            'user'      => 'User',
        ];
        $uMap = [];
        foreach ($users as $u) {
            $uMap[(int)$u['id']] = (string)$u['username'];
        }

        // 1:1 2-Spalten-Formular über den 5 Stammdaten-Panels (exakt nach Vorlage: Game, Squad, Match, Typ, Location)
        $topForm = '';
        $ddType = $request->getString('dd_type', '');
        $ddEdit = $request->getInt('dd_edit', 0);
        $ddNew = $request->getInt('dd_new', 0) === 1;
        if (in_array($ddType, ['game', 'squad', 'match', 'type', 'loc'], true) && ($ddNew || $ddEdit > 0)) {
            $tblMap = [
                'game'  => ['plug_war_games',     'dd_save_game',  'Game'],
                'squad' => ['plug_war_squads',    'dd_save_squad', 'Squad'],
                'match' => ['plug_war_matches',   'dd_save_match', 'Match'],
                'type'  => ['plug_war_types',     'dd_save_type',  'Typ'],
                'loc'   => ['plug_war_locations', 'dd_save_loc',   'Location'],
            ];
            [$tbl, $actName, $label] = $tblMap[$ddType];
            $row = $ddEdit > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table($tbl) . ' WHERE id = ? LIMIT 1', [$ddEdit]) : null;
            $isEdit = is_array($row);
            $title = $isEdit ? ($label . ' bearbeiten') : ($label . ' erstellen');
            $isAct = $isEdit ? !empty($row['is_active']) : true;
            $sortVal = $isEdit ? (int)$row['sorting'] : 1;

            $rowsHtml = '';
            if ($ddType === 'loc') {
                $rowsHtml .= '<tr><td>Game Name<span class="mnc-wa-req">*</span>:<span class="mnc-wa-cfg-desc">Bsp. CSS</span></td>'
                    . '<td><input type="text" name="game_name" required value="' . $e($row['game_name'] ?? '') . '" style="max-width:340px;"></td></tr>'
                    . '<tr><td>SERVER-IP angeben:</td><td><input type="text" name="server_ip" value="' . $e($row['server_ip'] ?? '') . '" style="max-width:340px;"></td></tr>'
                    . '<tr><td>SERVER-Port angeben:</td><td><input type="text" name="server_port" value="' . $e($row['server_port'] ?? '') . '" style="max-width:340px;"></td></tr>'
                    . '<tr><td>Info:</td><td><textarea name="info_text" rows="3" style="max-width:480px;">' . $e($row['info_text'] ?? '') . '</textarea></td></tr>'
                    . '<tr><td>Sortierungsnummer<span class="mnc-wa-req">*</span>:</td><td><input type="number" name="sorting" required value="' . $sortVal . '" class="mnc-wa-in-sm"></td></tr>'
                    . '<tr><td>Aktivieren:</td><td><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"' . ($isAct ? ' checked' : '') . '></td></tr>';
            } else {
                $nameHint = $ddType === 'game' ? '<span class="mnc-wa-cfg-desc">Bsp. CSS</span>' : '';
                $rowsHtml .= '<tr><td>' . $e($label) . ' Name<span class="mnc-wa-req">*</span>:' . $nameHint . '</td>'
                    . '<td><input type="text" name="name" required value="' . $e($row['name'] ?? '') . '" style="max-width:340px;"></td></tr>'
                    . '<tr><td>' . $e($label) . ' Beschreibung:</td>'
                    . '<td><textarea name="description" rows="3" style="max-width:480px;">' . $e($row['description'] ?? '') . '</textarea></td></tr>';

                if ($ddType === 'squad') {
                    $selM = array_flip(array_map('intval', (array)(json_decode((string)($row['member_ids_json'] ?? '[]'), true) ?: [])));
                    $assignedNames = [];
                    $optsHtml = $isEdit ? '<option value="-1">Fighter zurücksetzen</option>' : '';
                    foreach ($users as $u) {
                        $uid = (int)$u['id'];
                        $rLbl = $roleLabels[(string)($u['role_slug'] ?? '')] ?? ucfirst((string)($u['role_slug'] ?? 'User'));
                        $isSel = isset($selM[$uid]);
                        if ($isSel) {
                            $assignedNames[] = (string)$u['username'];
                        }
                        $optsHtml .= '<option value="' . $uid . '"' . ($isSel ? ' selected' : '') . '>' . $e((string)$u['username'] . ' (' . $rLbl . ')') . '</option>';
                    }
                    $leftTitle = $isEdit ? 'Fighter' : 'Fighter auswählen';
                    $assignedBlock = $isEdit && $assignedNames !== []
                        ? '<div style="margin-top:10px;"><strong>Zugewiesene Fighter:</strong><br><span style="font-weight:400;color:#334155;">' . $e(implode(', ', $assignedNames)) . ',</span></div>'
                        : '';
                    $rowsHtml .= '<tr><td>' . $leftTitle
                        . '<span class="mnc-wa-cfg-desc">Mehrfachselektierung durch gleichzeitiges drücken der STRG/CTRL-Taste.</span>'
                        . $assignedBlock . '</td>'
                        . '<td><select name="member_ids[]" multiple size="10" style="min-height:190px;">' . $optsHtml . '</select></td></tr>';
                }

                $rowsHtml .= '<tr><td>Sortierungsnummer<span class="mnc-wa-req">*</span>:</td><td><input type="number" name="sorting" required value="' . $sortVal . '" class="mnc-wa-in-sm"></td></tr>'
                    . '<tr><td>Aktivieren:</td><td><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"' . ($isAct ? ' checked' : '') . '></td></tr>';

                if (in_array($ddType, ['game', 'squad', 'match'], true)) {
                    $curImg = (string)($row['image_file'] ?? '');
                    $optDim = $ddType === 'squad' ? 'Bild optimal 100 x 100 Pixel' . ($isEdit ? '' : '<span class="mnc-wa-req">*</span>') . ':' : 'Bild optimal 16x16 Pixel:';
                    $imgCtrl = '<input type="hidden" name="existing_image" value="' . $e($curImg) . '">';
                    if ($curImg !== '') {
                        $imgUrl = WarTreasuryService::resolveAssetUrl($curImg, 'images');
                        $thumb = $ddType === 'squad'
                            ? ($imgUrl !== '' ? '<img src="' . $e($imgUrl) . '" alt="" style="width:96px;height:96px;object-fit:contain;border-radius:8px;vertical-align:middle;">' : WarTreasuryService::renderSquadLogo((string)($row['name'] ?? ''), '', 84))
                            : WarTreasuryService::renderGameIcon((string)($row['name'] ?? ''), $curImg, 20);
                        $imgCtrl .= '<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">' . $thumb
                            . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-weight:400;"><input type="checkbox" name="delete_image" value="1"> Grafik löschen?</label></div>';
                    }
                    $imgCtrl .= '<input type="file" name="image_file" accept="image/*">';
                    $rowsHtml .= '<tr><td>' . $optDim . '</td><td>' . $imgCtrl . '</td></tr>';
                }
            }

            $topForm = '<form method="post" action="index.php?route=clan-wars" enctype="multipart/form-data">'
                . '<input type="hidden" name="war_action" value="' . $actName . '">'
                . ($isEdit ? '<input type="hidden" name="id" value="' . $ddEdit . '">' : '')
                . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>' . $e($title) . '</span></div>'
                . '<table class="mnc-wa-form-tbl"><tbody>' . $rowsHtml . '</tbody></table>'
                . '<div class="mnc-wa-submitbar">'
                . '<button type="submit" class="mnc-wa-btn-green">' . $e($title) . '</button>'
                . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=dropdowns">abbrechen</a>'
                . '</div></div></form>';
        }

        // 1:1 Übersicht exakt nach Screenshot!
        $games = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_games') . ' ORDER BY sorting ASC, id ASC');
        $squads = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_squads') . ' ORDER BY sorting ASC, id ASC');
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_matches') . ' ORDER BY sorting ASC, id ASC');
        $types = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_types') . ' ORDER BY sorting ASC, id ASC');
        $locs = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_locations') . ' ORDER BY sorting ASC, id ASC');

        $actBadge = static fn(mixed $v): string => !empty($v)
            ? '<span style="color:#15803d;font-weight:700;">Ja</span>'
            : '<span style="color:#dc2626;font-weight:700;">Nein</span>';
        $actBtns = static fn(string $typeKey, string $delAction, int $id): string =>
            '<a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=dropdowns&amp;dd_type=' . $typeKey . '&amp;dd_edit=' . $id . '">bearbeiten</a> '
            . '<form method="post" action="index.php?route=clan-wars" class="mnc-nav-inline-form" onsubmit="return confirm(\'Eintrag wirklich löschen?\');">'
            . '<input type="hidden" name="war_action" value="' . $delAction . '"><input type="hidden" name="id" value="' . $id . '">'
            . '<button type="submit" class="mnc-wa-pill-del">löschen</button></form>';

        $gRows = '';
        foreach ($games as $g) {
            $id = (int)$g['id'];
            $gRows .= '<tr><td style="text-align:center;width:54px;">' . $id . '</td>'
                . '<td><span class="mnc-wa-gamecell">' . WarTreasuryService::renderGameIcon((string)$g['name'], (string)$g['image_file'], 16) . '<span>' . $e($g['name']) . '</span></span></td>'
                . '<td>' . $e($g['description']) . '</td>'
                . '<td style="text-align:center;">' . $actBadge($g['is_active']) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . $actBtns('game', 'dd_del_game', $id) . '</td></tr>';
        }

        $sqRows = '';
        foreach ($squads as $s) {
            $id = (int)$s['id'];
            $mids = json_decode((string)$s['member_ids_json'], true) ?: [];
            $mNames = array_values(array_filter(array_map(static fn($mid): string => $uMap[(int)$mid] ?? '', $mids)));
            $logoUrl = WarTreasuryService::resolveAssetUrl((string)$s['image_file'], 'images');
            $logoHtml = $logoUrl !== ''
                ? '<img src="' . $e($logoUrl) . '" alt="' . $e($s['name']) . '" style="width:72px;height:72px;object-fit:contain;border-radius:8px;vertical-align:middle;" loading="lazy">'
                : WarTreasuryService::renderSquadLogo((string)$s['name'], '', 60);
            $sqRows .= '<tr><td style="text-align:center;width:54px;">' . $id . '</td>'
                . '<td><div style="display:flex;align-items:center;gap:12px;">' . $logoHtml . '<div><strong>' . $e($s['name']) . '</strong></div></div>'
                . ($mNames !== [] ? '<div style="margin-top:4px;font-size:12px;color:#334155;">' . $e(implode(', ', $mNames)) . ',</div>' : '')
                . '</td>'
                . '<td>' . $e($s['description']) . '</td>'
                . '<td style="text-align:center;">' . $actBadge($s['is_active']) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . $actBtns('squad', 'dd_del_squad', $id) . '</td></tr>';
        }

        $mRows = '';
        foreach ($matches as $m) {
            $id = (int)$m['id'];
            $mRows .= '<tr><td style="text-align:center;width:54px;">' . $id . '</td>'
                . '<td><span class="mnc-wa-gamecell">' . WarTreasuryService::renderGameIcon((string)$m['name'], (string)$m['image_file'], 16) . '<span>' . $e($m['name']) . '</span></span></td>'
                . '<td>' . $e($m['description']) . '</td>'
                . '<td style="text-align:center;">' . $actBadge($m['is_active']) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . $actBtns('match', 'dd_del_match', $id) . '</td></tr>';
        }

        $tRows = '';
        foreach ($types as $t) {
            $id = (int)$t['id'];
            $tRows .= '<tr><td style="text-align:center;width:54px;">' . $id . '</td>'
                . '<td>' . $e($t['name']) . '</td>'
                . '<td>' . $e($t['description']) . '</td>'
                . '<td style="text-align:center;">' . $actBadge($t['is_active']) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . $actBtns('type', 'dd_del_type', $id) . '</td></tr>';
        }

        $lRows = '';
        foreach ($locs as $l) {
            $id = (int)$l['id'];
            $lRows .= '<tr><td style="text-align:center;width:54px;">' . $id . '</td>'
                . '<td>' . $e($l['game_name']) . '</td>'
                . '<td>' . $e($l['server_ip']) . '</td>'
                . '<td>' . $e($l['server_port']) . '</td>'
                . '<td>' . $e($l['info_text']) . '</td>'
                . '<td style="text-align:center;">' . $actBadge($l['is_active']) . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">' . $actBtns('loc', 'dd_del_loc', $id) . '</td></tr>';
        }

        return $topForm
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>GAMES</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th style="text-align:center;">ID</th><th>Game Name</th><th>Game Beschreibung</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Auswahl</th></tr></thead>'
            . '<tbody>' . ($gRows ?: '<tr><td colspan="5" class="mnc-muted">Noch keine Games angelegt.</td></tr>') . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=dropdowns&amp;dd_type=game&amp;dd_new=1">+ Neues Game erstellen</a></div></div>'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Squads</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th style="text-align:center;">ID</th><th>Squad Name</th><th>Squad Beschreibung</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Auswahl</th></tr></thead>'
            . '<tbody>' . ($sqRows ?: '<tr><td colspan="5" class="mnc-muted">Noch keine Squads angelegt.</td></tr>') . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=dropdowns&amp;dd_type=squad&amp;dd_new=1">+ Neuen Squad erstellen</a></div></div>'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Matchtypen</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th style="text-align:center;">ID</th><th>Match Name</th><th>Match Beschreibung</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Auswahl</th></tr></thead>'
            . '<tbody>' . ($mRows ?: '<tr><td colspan="5" class="mnc-muted">Noch keine Matchtypen angelegt.</td></tr>') . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=dropdowns&amp;dd_type=match&amp;dd_new=1">+ Neues Match erstellen</a></div></div>'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Typ</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th style="text-align:center;">ID</th><th>Typ Name</th><th>Typ Beschreibung</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Auswahl</th></tr></thead>'
            . '<tbody>' . ($tRows ?: '<tr><td colspan="5" class="mnc-muted">Noch keine Spieltypen angelegt.</td></tr>') . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=dropdowns&amp;dd_type=type&amp;dd_new=1">+ Neuen Typ erstellen</a></div></div>'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Location</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th style="text-align:center;">ID</th><th>Game</th><th>Server IP</th><th>Port</th><th>Info</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Auswahl</th></tr></thead>'
            . '<tbody>' . ($lRows ?: '<tr><td colspan="7" class="mnc-muted">Noch keine Locations angelegt.</td></tr>') . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=dropdowns&amp;dd_type=loc&amp;dd_new=1">+ Neue Location erstellen</a></div></div>';
    }

    private static function renderTabMaps(Request $request, AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $games = $db->fetchAll('SELECT id, name FROM ' . $db->table('plug_war_games') . ' ORDER BY sorting ASC, id ASC');

        // 1:1 2-Spalten-Formular „Map erstellen“ / „MAP bearbeiten“ über dem 4-Spalten-Raster
        $topForm = '';
        $editMapId = $request->getInt('edit_map', 0);
        $isNew = $request->getString('action') === 'new';
        if ($isNew || $editMapId > 0) {
            $m = $editMapId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_war_maps') . ' WHERE id = ? LIMIT 1', [$editMapId]) : null;
            $isEdit = is_array($m);
            $selGid = $isEdit ? (int)$m['game_id'] : $request->getInt('game_id', 0);
            $gOpts = '<option value="0">keine Game auswählen</option>';
            foreach ($games as $g) {
                $gOpts .= '<option value="' . (int)$g['id'] . '"' . ((int)$g['id'] === $selGid ? ' selected' : '') . '>' . $e($g['name']) . '</option>';
            }
            $curImg = $isEdit ? (string)$m['image_file'] : '';
            $thumbUrl = $curImg !== '' ? WarTreasuryService::resolveAssetUrl($curImg, 'maps') : '';
            $isAct = $isEdit ? !empty($m['is_active']) : true;
            $title = $isEdit ? 'MAP bearbeiten' : 'Map erstellen';
            $btnLbl = $isEdit ? 'Map bearbeiten' : 'Map erstellen';

            $imgCtrl = '<input type="hidden" name="existing_image" value="' . $e($curImg) . '">';
            if ($thumbUrl !== '') {
                $imgCtrl .= '<div style="display:flex;align-items:flex-end;gap:10px;margin-bottom:8px;">'
                    . '<img src="' . $e($thumbUrl) . '" alt="" class="mnc-wa-mapthumb" style="width:160px;height:120px;">'
                    . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-weight:400;"><input type="checkbox" name="delete_image" value="1"> Grafik löschen?</label></div>';
            }
            $imgCtrl .= '<input type="file" name="map_file" accept="image/*">';

            $topForm = '<form method="post" action="index.php?route=clan-wars" enctype="multipart/form-data">'
                . '<input type="hidden" name="war_action" value="save_map">'
                . ($isEdit ? '<input type="hidden" name="map_id" value="' . $editMapId . '">' : '')
                . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>' . $title . '</span></div>'
                . '<table class="mnc-wa-form-tbl"><tbody>'
                . '<tr><td>Map Name<span class="mnc-wa-req">*</span>:</td><td><input type="text" name="name" required value="' . $e($m['name'] ?? '') . '" style="max-width:340px;"></td></tr>'
                . '<tr><td>Map Beschreibung:</td><td><textarea name="description" rows="3" style="max-width:480px;">' . $e($m['description'] ?? '') . '</textarea></td></tr>'
                . '<tr><td>Game auswählen<span class="mnc-wa-req">*</span></td><td><select name="game_id" class="mnc-wa-sel-auto">' . $gOpts . '</select></td></tr>'
                . '<tr><td>Sortierungsnummer:</td><td><input type="number" name="sorting" value="' . ($isEdit ? (int)$m['sorting'] : 1) . '" class="mnc-wa-in-sm"></td></tr>'
                . '<tr><td>Aktivieren:</td><td><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"' . ($isAct ? ' checked' : '') . '></td></tr>'
                . '<tr><td>Bild optimal 160x120 Pixel' . ($isEdit ? '' : '<span class="mnc-wa-req">*</span>') . ':</td><td>' . $imgCtrl . '</td></tr>'
                . '</tbody></table>'
                . '<div class="mnc-wa-submitbar">'
                . '<button type="submit" class="mnc-wa-btn-green">' . $btnLbl . '</button>'
                . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=maps">abbrechen</a>'
                . '</div></div></form>';
        }

        // 1:1 4-Spalten-Karten-Raster exakt nach Screenshot!
        $gid = $request->getInt('game_id', 0);
        $page = max(1, $request->getInt('page', 1));
        $perPage = 10;
        $off = ($page - 1) * $perPage;

        $where = $gid > 0 ? 'WHERE game_id = ?' : '';
        $params = $gid > 0 ? [$gid] : [];
        $tot = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_maps') . " {$where}", $params) ?? 0);
        $maps = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_maps') . " {$where} ORDER BY sorting ASC, name ASC LIMIT {$perPage} OFFSET {$off}", $params);

        $filterOpts = '<option value="0"' . ($gid === 0 ? ' selected' : '') . '>Anzeige Map\'s</option>';
        foreach ($games as $g) {
            $cnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_maps') . ' WHERE game_id = ?', [(int)$g['id']]) ?? 0);
            $filterOpts .= '<option value="' . (int)$g['id'] . '"' . ((int)$g['id'] === $gid ? ' selected' : '') . '>' . $e($g['name']) . ' (' . $cnt . ')</option>';
        }

        $cards = '';
        foreach ($maps as $m) {
            $mid = (int)$m['id'];
            $imgUrl = WarTreasuryService::resolveAssetUrl((string)$m['image_file'], 'maps');
            $thumbHtml = $imgUrl !== ''
                ? '<img src="' . $e($imgUrl) . '" alt="' . $e($m['name']) . '" class="mnc-wa-mapthumb" loading="lazy">'
                : '<div class="mnc-wa-mapthumb" style="display:flex;align-items:center;justify-content:center;color:var(--mnc-acp-top-sub,#86efac);font-weight:800;font-size:11px;text-align:center;padding:4px;">' . $e($m['name']) . '</div>';
            $actHtml = !empty($m['is_active'])
                ? '<span style="color:#15803d;font-weight:700;">Ja</span>'
                : '<span style="color:#dc2626;font-weight:700;">Nein</span>';

            $cards .= '<div class="mnc-wa-mapcard">'
                . '<div class="mnc-wa-maphead"><span class="mnc-wa-maptitle">#' . (int)$m['sorting'] . ' &middot; ' . $e($m['name']) . '</span>'
                . '<span class="mnc-wa-mapgame">' . $e($m['game_name'] ?: 'Spiel') . '</span></div>'
                . '<div class="mnc-wa-mapbody">' . $thumbHtml
                . '<div class="mnc-wa-mapmeta">'
                . '<span>Sortierung</span><span>' . (int)$m['sorting'] . '</span>'
                . '<span>Beschreibung</span><span>' . $e($m['description']) . '</span>'
                . '<span>Pfad</span><span>' . $e($m['image_file'] ?: '—') . '</span>'
                . '</div></div>'
                . '<div class="mnc-wa-mapfoot"><span><strong>Aktiv:</strong> ' . $actHtml . '</span>'
                . '<span style="display:inline-flex;gap:5px;">'
                . '<a class="mnc-wa-pill" style="padding:3px 10px;" href="index.php?route=clan-wars&amp;tab=maps&amp;edit_map=' . $mid . '">bearbeiten</a>'
                . '<form method="post" action="index.php?route=clan-wars" class="mnc-nav-inline-form" onsubmit="return confirm(\'Map wirklich löschen?\');">'
                . '<input type="hidden" name="war_action" value="delete_map"><input type="hidden" name="map_id" value="' . $mid . '">'
                . '<button type="submit" class="mnc-wa-pill-del" style="padding:3px 10px;">löschen</button></form></span></div>'
                . '</div>';
        }

        return $topForm . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>MAPS</span>'
            . '<form method="get" action="index.php" style="display:flex;gap:6px;align-items:center;margin:0;">'
            . '<input type="hidden" name="route" value="clan-wars"><input type="hidden" name="tab" value="maps">'
            . '<select name="game_id" style="padding:3px 8px;border-radius:6px;border:1px solid rgba(255,255,255,.35);background:#fff;color:#0f172a;font-size:12.5px;font-weight:600;">' . $filterOpts . '</select>'
            . '<button type="submit" class="mnc-wa-pill" style="padding:3px 12px;">Go</button></form></div>'
            . ($cards !== ''
                ? '<div class="mnc-wa-mapgrid">' . $cards . '</div>'
                : '<div style="padding:18px;text-align:center;" class="mnc-muted">Noch keine Maps in dieser Auswahl eingetragen.</div>')
            . '<div class="mnc-wa-foot">' . self::renderClassicPager($tot, $perPage, $page, 'index.php?route=clan-wars&amp;tab=maps' . ($gid > 0 ? '&amp;game_id=' . $gid : ''))
            . '<a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=maps&amp;action=new' . ($gid > 0 ? '&amp;game_id=' . $gid : '') . '">+ Neue Map anlegen</a></div></div>';
    }

    private static function renderTabFightUsFields(Request $request, AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        $topForm = '';
        $editId = $request->getInt('edit_field', 0);
        $isNew = $request->getString('action') === 'new';
        if ($isNew || $editId > 0) {
            $f = $editId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_war_fields') . ' WHERE id = ? LIMIT 1', [$editId]) : null;
            $isEdit = is_array($f);
            $optsArr = $isEdit ? (json_decode((string)$f['options_json'], true) ?: []) : [];
            $isAct = $isEdit ? !empty($f['is_active']) : true;
            $isDd = $isEdit ? ((string)$f['field_type'] === 'select') : false;
            $title = $isEdit ? 'Fightus Feld bearbeiten' : 'Neues Fightus Feld erstellen';
            $roles = ['guest' => 'Gäste', 'user' => 'User', 'member' => 'Member', 'mod' => 'Moderatoren', 'admin' => 'Administratoren'];
            $curRole = $isEdit ? (string)$f['min_role'] : 'guest';
            $rOpts = '';
            foreach ($roles as $rk => $rl) {
                $rOpts .= '<option value="' . $rk . '"' . ($curRole === $rk ? ' selected' : '') . '>' . $rl . '</option>';
            }

            // Einzelne Dropdown-Zeilen Feld 1..N (inkl. 2 freier Zusatzzeilen zum Erweitern)
            $optRowsHtml = '';
            $cntOpts = max(count($optsArr) + 2, 5);
            for ($i = 0; $i < $cntOpts; $i++) {
                $val = (string)($optsArr[$i] ?? '');
                $optRowsHtml .= '<tr><td>Feld ' . ($i + 1) . ':</td><td><input type="text" name="opt_vals[]" value="' . $e($val) . '" style="max-width:340px;"></td></tr>';
            }

            $topForm = '<form method="post" action="index.php?route=clan-wars">'
                . '<input type="hidden" name="war_action" value="save_fightus_field">'
                . ($isEdit ? '<input type="hidden" name="field_id" value="' . $editId . '">' : '')
                . '<div class="mnc-wa-panel"><div class="mnc-wa-head" style="justify-content:center;"><span>' . $e($title) . '</span></div>'
                . '<table class="mnc-wa-form-tbl"><tbody>'
                . '<tr><td>Feldname<span class="mnc-wa-req">*</span>:<span class="mnc-wa-cfg-desc">Bitte einen Namen angeben.</span></td>'
                . '<td><textarea name="name" rows="2" required>' . $e($f['name'] ?? '') . '</textarea></td></tr>'
                . '<tr><td>Sortierungsnummer:<span class="mnc-wa-cfg-desc">An welcher Stelle soll das Feld ausgegeben werden.</span></td>'
                . '<td><input type="number" name="sorting" value="' . ($isEdit ? (int)$f['sorting'] : 1) . '" class="mnc-wa-in-sm"></td></tr>'
                . '<tr><td>Pflichtfeld:<span class="mnc-wa-cfg-desc">Dieses Feld muss der Herausforderer ausfüllen.</span></td>'
                . '<td><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1"' . (!empty($f['is_required']) ? ' checked' : '') . '></td></tr>'
                . '<tr><td>Einsicht:<span class="mnc-wa-cfg-desc">Ab welchem Status darf man dieses Feld sehen. Bei der Herausforderung wird dieses angezeigt.</span></td>'
                . '<td><select name="min_role" class="mnc-wa-sel-auto">' . $rOpts . '</select></td></tr>'
                . '<tr><td>Aktivieren:</td>'
                . '<td><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"' . ($isAct ? ' checked' : '') . '></td></tr>'
                . '<tr><td>Dropdown:<span class="mnc-wa-cfg-desc">Soll dieses Feld ein Dropdownfeld sein? Werte unten in Feld 1..N eintragen.</span></td>'
                . '<td><input type="hidden" name="is_dropdown" value="0"><input type="checkbox" name="is_dropdown" value="1"' . ($isDd ? ' checked' : '') . '></td></tr>'
                . $optRowsHtml
                . '</tbody></table>'
                . '<div class="mnc-wa-submitbar">'
                . '<button type="submit" class="mnc-wa-btn-green">' . $e($title) . '</button>'
                . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=fightus_fields">abbrechen</a>'
                . '</div></div></form>';
        }

        $roleLabels = ['guest' => 'Gäste', 'user' => 'Benutzer', 'member' => 'Member', 'mod' => 'Moderator', 'admin' => 'Admin'];
        $fields = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_fields') . ' ORDER BY sorting ASC, id ASC');
        $rows = '';
        foreach ($fields as $f) {
            $fid = (int)$f['id'];
            $opts = json_decode((string)$f['options_json'], true) ?: [];
            $reqHtml = (!empty($f['is_required']) ? '<span style="color:#15803d;font-weight:700;">Ja</span>' : '<span style="color:#dc2626;font-weight:700;">Nein</span>')
                . ' / ' . $e($roleLabels[(string)$f['min_role']] ?? 'Gäste');
            $infoLbl = $f['field_type'] === 'select' ? 'Inputfeld / DD (' . count($opts) . ')' : 'Inputfeld';
            $rows .= '<tr>'
                . '<td style="text-align:center;">' . (int)$f['sorting'] . '</td>'
                . '<td style="text-align:center;">x</td>'
                . '<td style="text-align:center;">' . $e($f['name']) . '</td>'
                . '<td style="text-align:center;">' . $reqHtml . '</td>'
                . '<td style="text-align:center;">' . $e($infoLbl) . '</td>'
                . '<td style="text-align:center;">' . (!empty($f['is_active']) ? '<span style="color:#15803d;font-weight:700;">Ja</span>' : '<span style="color:#dc2626;font-weight:700;">Nein</span>') . '</td>'
                . '<td style="text-align:center;"><div style="display:inline-flex;flex-direction:column;gap:4px;align-items:center;">'
                . '<a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=fightus_fields&amp;edit_field=' . $fid . '">Fightus Feld bearbeiten</a>'
                . '<form method="post" action="index.php?route=clan-wars" class="mnc-nav-inline-form" onsubmit="return confirm(\'Fightus Feld wirklich löschen?\');">'
                . '<input type="hidden" name="war_action" value="delete_fightus_field"><input type="hidden" name="field_id" value="' . $fid . '">'
                . '<button type="submit" class="mnc-wa-pill-del">Fightus Feld löschen</button></form></div></td></tr>';
        }
        return $topForm . '<div class="mnc-wa-panel"><div class="mnc-wa-head" style="justify-content:center;"><span>Fightus Feld für die War-Anfragen erstellen</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th style="text-align:center;">Sort</th><th style="text-align:center;">Bild</th><th style="text-align:center;">Name</th><th style="text-align:center;">Pflicht</th><th style="text-align:center;">Info</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Option</th></tr></thead><tbody>'
            . $rows . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=fightus_fields&amp;action=new">+ Neues Fightus Feld erstellen</a></div></div>';
    }

    private static function renderTabJoinUsFields(Request $request, AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        $topForm = '';
        $editId = $request->getInt('edit_field', 0);
        $isNew = $request->getString('action') === 'new';
        if ($isNew || $editId > 0) {
            $f = $editId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_war_join_fields') . ' WHERE id = ? LIMIT 1', [$editId]) : null;
            $isEdit = is_array($f);
            $isAct = $isEdit ? !empty($f['is_active']) : true;
            $title = $isEdit ? 'Joinus Feld bearbeiten' : 'Joinus Feld erstellen';
            $btnLbl = $isEdit ? 'Feld bearbeiten' : 'Feld erstellen';

            $topForm = '<form method="post" action="index.php?route=clan-wars">'
                . '<input type="hidden" name="war_action" value="save_joinus_field">'
                . ($isEdit ? '<input type="hidden" name="field_id" value="' . $editId . '">' : '')
                . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>' . $title . '</span></div>'
                . '<table class="mnc-wa-form-tbl"><tbody>'
                . '<tr><td>Feldname<span class="mnc-wa-req">*</span>:</td><td><input type="text" name="question" required value="' . $e($f['question'] ?? '') . '"></td></tr>'
                . '<tr><td>Beschreibung:</td><td><textarea name="description" rows="3">' . $e($f['description'] ?? '') . '</textarea></td></tr>'
                . '<tr><td>Pflichtfeld:</td><td><select name="is_required" size="2" style="width:auto;min-width:74px;padding:3px 6px;">'
                . '<option value="0"' . (empty($f['is_required']) ? ' selected' : '') . '>Nein</option>'
                . '<option value="1"' . (!empty($f['is_required']) ? ' selected' : '') . '>Ja</option></select></td></tr>'
                . '<tr><td>Sortierungsnummer:</td><td><input type="number" name="sorting" value="' . ($isEdit ? (int)$f['sorting'] : 1) . '" class="mnc-wa-in-sm"></td></tr>'
                . '<tr><td>Textarea:<span class="mnc-wa-cfg-desc">JA für Textarea und NEIN für Eingabefeld</span></td><td><select name="is_textarea" size="2" style="width:auto;min-width:74px;padding:3px 6px;">'
                . '<option value="0"' . (empty($f['is_textarea']) ? ' selected' : '') . '>Nein</option>'
                . '<option value="1"' . (!empty($f['is_textarea']) ? ' selected' : '') . '>Ja</option></select></td></tr>'
                . '<tr><td>Aktivieren:</td><td><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"' . ($isAct ? ' checked' : '') . '></td></tr>'
                . '</tbody></table>'
                . '<div class="mnc-wa-submitbar">'
                . '<button type="submit" class="mnc-wa-btn-green">' . $btnLbl . '</button>'
                . '<a class="mnc-wa-btn-green" href="index.php?route=clan-wars&amp;tab=joinus_fields">abbrechen</a>'
                . '</div></div></form>';
        }

        $fields = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_join_fields') . ' ORDER BY sorting ASC, id ASC');
        $rows = '';
        foreach ($fields as $f) {
            $fid = (int)$f['id'];
            $rows .= '<tr>'
                . '<td style="text-align:center;">' . (int)$f['sorting'] . '</td>'
                . '<td><strong>' . $e($f['question']) . '</strong></td>'
                . '<td>' . $e($f['description']) . '</td>'
                . '<td style="text-align:center;">' . (!empty($f['is_required']) ? '<span style="color:#15803d;font-weight:700;">Ja</span>' : 'Nein') . '</td>'
                . '<td style="text-align:center;">' . (!empty($f['is_textarea']) ? 'Ja' : 'Nein') . '</td>'
                . '<td style="text-align:center;">' . (!empty($f['is_active']) ? '<span style="color:#15803d;font-weight:700;">Ja</span>' : '<span style="color:#dc2626;font-weight:700;">Nein</span>') . '</td>'
                . '<td style="text-align:center;white-space:nowrap;">'
                . '<a class="mnc-wa-pill" href="index.php?route=clan-wars&amp;tab=joinus_fields&amp;edit_field=' . $fid . '">bearbeiten</a> '
                . '<form method="post" action="index.php?route=clan-wars" class="mnc-nav-inline-form" onsubmit="return confirm(\'Feld wirklich löschen?\');">'
                . '<input type="hidden" name="war_action" value="delete_joinus_field"><input type="hidden" name="field_id" value="' . $fid . '">'
                . '<button type="submit" class="mnc-wa-pill-del">löschen</button></form></td></tr>';
        }
        return $topForm . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Joinus Felder</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th style="text-align:center;width:54px;">Sort</th><th>Frage</th><th>Beschreibung</th><th style="text-align:center;">Pflicht</th><th style="text-align:center;">AREA</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Optionen</th></tr></thead><tbody>'
            . $rows . '</tbody></table>'
            . '<div class="mnc-wa-foot"><span></span><a class="mnc-wa-pill-add" href="index.php?route=clan-wars&amp;tab=joinus_fields&amp;action=new">+ Neues Feld erstellen</a></div></div>';
    }

    private static function renderTabMail(AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $squads = $db->fetchAll('SELECT id, name FROM ' . $db->table('plug_war_squads') . ' WHERE is_active = 1 ORDER BY sorting ASC');
        $opts = '<option value="all">Alle aktiven War-Squads (dedupliziert)</option>';
        foreach ($squads as $s) {
            $opts .= '<option value="' . (int)$s['id'] . '">' . $e($s['name']) . '</option>';
        }
        return '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Rundmail an War-Squads</span></div><div style="padding:16px;">'
            . '<form method="post" action="index.php?route=clan-wars" class="mnc-form">'
            . '<input type="hidden" name="war_action" value="send_war_mail">'
            . '<label class="mnc-field"><span>Empfänger-Squad</span><select name="mail_target">' . $opts . '</select></label>'
            . '<label class="mnc-field"><span>Betreff*</span><input type="text" name="subject" required placeholder="Clanwar-Termin am Wochenende"></label>'
            . '<label class="mnc-field"><span>Nachricht* (Platzhalter: {username})</span><textarea name="body" rows="6" required></textarea></label>'
            . '<button type="submit" class="mnc-wa-pill-add">Rundmail absenden</button></form></div></div>';
    }

    /**
     * 1:1 Warplaner-Konfiguration im klassischen 2-Spalten-Einstellungs-Panel mit
     * hellgrünen Abschnitts-Trennzeilen & Radio-Schaltern (aktiviert / deaktiviert).
     *
     * @param array<string, mixed> $cfg
     */
    private static function renderTabConfig(AdminApp $admin, array $cfg): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $curUid = $admin->app()->auth()->id();

        $resolveNames = static function (string $idList) use ($db, $e): string {
            $ids = [];
            foreach (preg_split('/[\r\n,;]+/', $idList) ?: [] as $tok) {
                $i = (int)trim((string)$tok);
                if ($i > 0) {
                    $ids[$i] = true;
                }
            }
            if ($ids === []) {
                return 'Keine';
            }
            $list = array_keys($ids);
            $ph = implode(',', array_fill(0, count($list), '?'));
            $names = [];
            foreach ($db->fetchAll('SELECT username FROM ' . $db->table('users') . " WHERE id IN ({$ph}) ORDER BY username ASC", $list) as $r) {
                $names[] = (string)$r['username'];
            }
            return $names !== [] ? $e(implode(', ', $names)) : 'Keine';
        };

        $radio = static function (string $name, bool $isOn, string $lblOn = 'aktiviert', string $lblOff = 'deaktiviert'): string {
            return '<div class="mnc-wa-radio">'
                . '<label><input type="radio" name="' . $name . '" value="1"' . ($isOn ? ' checked' : '') . '> ' . $lblOn . '</label>'
                . '<label><input type="radio" name="' . $name . '" value="0"' . (!$isOn ? ' checked' : '') . '> ' . $lblOff . '</label>'
                . '</div>';
        };

        $roleSelect = static function (string $name, string $val): string {
            $roles = ['guest' => 'Gäste', 'user' => 'User', 'member' => 'Member', 'mod' => 'Moderatoren', 'admin' => 'Administratoren'];
            $out = '<select name="' . $name . '" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">';
            foreach ($roles as $rk => $rl) {
                $out .= '<option value="' . $rk . '"' . ($val === $rk ? ' selected' : '') . '>' . $rl . '</option>';
            }
            return $out . '</select>';
        };

        $row = static fn(string $title, string $desc, string $ctrl, string $okHint = ''): string =>
            '<tr><td><strong>' . $title . '</strong>'
            . ($desc !== '' ? '<span class="mnc-wa-cfg-desc">' . $desc . '</span>' : '')
            . ($okHint !== '' ? '<span class="mnc-wa-cfg-ok">' . $okHint . '</span>' : '')
            . '</td><td>' . $ctrl . '</td></tr>';

        $sec = static fn(string $title): string => '<tr class="mnc-wa-cfg-sec"><td colspan="2">' . $title . '</td></tr>';

        $inp = static fn(string $name, string $val, string $w = '100%;max-width:460px', string $type = 'text'): string =>
            '<input type="' . $type . '" name="' . $name . '" value="' . $e($val) . '" style="width:' . $w . ';padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">';

        $imgWritable = is_writable(WarTreasuryService::uploadBaseDir() . '/images') || is_writable(dirname(WarTreasuryService::uploadBaseDir()));
        $mapWritable = is_writable(WarTreasuryService::uploadBaseDir() . '/maps') || is_writable(dirname(WarTreasuryService::uploadBaseDir()));
        $dirOk = 'Das gewählte Verzeichnis hat die gewünschten Rechte';
        $dirWarn = 'Hinweis: Verzeichnis wird beim ersten Upload automatisch angelegt';

        return '<form method="post" action="index.php?route=clan-wars">'
            . '<input type="hidden" name="war_action" value="save_config">'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Warplaner</span></div>'
            . '<table class="mnc-wa-cfg-tbl"><tbody>'
            . $row('Warplaner', 'Soll der Warplaner aktiviert werden?', $radio('war_enabled', !empty($cfg['war_enabled'])))
            . $row('Anfrage für ein War', 'Ab welchem Status darf man FightUs-Anfragen erstellen?', $roleSelect('fightus_min_role', (string)$cfg['fightus_min_role']))
            . $row('FightUs aktivieren', 'Soll das Herausforderungs-Formular aktiviert sein?', $radio('fightus_enabled', !empty($cfg['fightus_enabled'])))
            . $row('Captcha', 'Soll das lokale CMS-Captcha bei Gäste-Anfragen verwendet werden?', $radio('fightus_captcha', !empty($cfg['fightus_captcha'])), 'Captcha ist aktiviert')
            . $row('Anzeige Navbox', 'Ergebnis zusammen oder getrennt anzeigen?', $radio('navbox_combined', !empty($cfg['navbox_combined']), 'zusammen', 'getrennt'))
            . $row('Scrollen der Warbox aktivieren?', 'Scrollen der Warbox aktivieren?', $radio('navbox_scroll', !empty($cfg['navbox_scroll']), 'verwenden', 'nicht verwenden'))
            . $row('Scrollrichtung', '', '<div class="mnc-wa-radio"><label><input type="radio" name="navbox_scroll_dir" value="up"' . (($cfg['navbox_scroll_dir'] ?? 'up') === 'up' ? ' checked' : '') . '> von unten nach oben</label><label><input type="radio" name="navbox_scroll_dir" value="down"' . (($cfg['navbox_scroll_dir'] ?? 'up') === 'down' ? ' checked' : '') . '> von oben nach unten</label></div>')
            . $row('Höhe der Scrollleiste (120–420 px)', '', $inp('navbox_scroll_height', (string)(int)$cfg['navbox_scroll_height'], '90px', 'number'))
            . $row('Scroll-Dauer (Sekunden)', '', $inp('navbox_scroll_speed', (string)(int)$cfg['navbox_scroll_speed'], '90px', 'number'))
            . $row('Clantag', 'Bitte hier euren Clantag eintragen.', $inp('clan_tag', (string)$cfg['clan_tag']))
            . $row('Eigenes Land (ISO-Code)', 'Standard-Flagge für euren Clan (z. B. DE, AT, CH).', $inp('our_country', (string)$cfg['our_country'], '90px'))
            . $row('Max. Anzeige in der Navbox', 'Wie viele Wars sollen max. in der Navbox angezeigt werden?', $inp('navbox_max', (string)(int)$cfg['navbox_max'], '90px', 'number'))
            . $row('Max. Anzeige der alten War(s)', 'Wie viele Wars sollen max. pro Seite im Adminbereich angezeigt werden?', $inp('admin_per_page', (string)(int)$cfg['admin_per_page'], '90px', 'number'))
            . $row('Ordner für Screen und Dropdown', 'Pfad für War-Screenshots, Game-Icons und Squad-Logos.', '<input type="text" readonly value="uploads/wars/images/" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;background:#f8fafc;">', $imgWritable ? $dirOk : $dirWarn)
            . $row('Ordner für die Maps', 'Pfad für die Kartenpool-Vorschaubilder.', '<input type="text" readonly value="uploads/wars/maps/" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;background:#f8fafc;">', $mapWritable ? $dirOk : $dirWarn)
            . $row('Abmessungen der Grafik', 'Maximale Größe von Grafiken der Squads und Gegner in Pixeln (Breite × Höhe).', $inp('max_img_width', (string)(int)($cfg['max_img_width'] ?? 100), '80px', 'number') . ' &nbsp;&times;&nbsp; ' . $inp('max_img_height', (string)(int)($cfg['max_img_height'] ?? 100), '80px', 'number'))
            . $row('Info per Email', 'E-Mail-Adressen für Benachrichtigungen bei einer Herausforderung (je Zeile oder Komma).', '<textarea name="notify_war_emails" rows="2" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">' . $e($cfg['notify_war_emails']) . '</textarea>')
            . $row('Info per IM', 'Benutzer-IDs für PN-Benachrichtigungen bei einer Herausforderung.<br><strong>Gewählte Benutzer:</strong> ' . $resolveNames((string)$cfg['notify_war_pm_ids']) . '<br>Deine-ID: <strong>' . $curUid . '</strong>', '<textarea name="notify_war_pm_ids" rows="2" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">' . $e($cfg['notify_war_pm_ids']) . '</textarea>')

            . $sec('Join us')
            . $row('Join us', 'Soll Joinus aktiviert werden?', $radio('joinus_enabled', !empty($cfg['joinus_enabled'])))
            . $row('Mindesalter aktivieren?', 'Mindestalter bei Bewerbungen prüfen?', $radio('joinus_min_age_on', !empty($cfg['joinus_min_age_on'])))
            . $row('Mindestalter (Jahre)', 'Ab welchem Alter darf man sich bewerben?', $inp('joinus_min_age', (string)(int)$cfg['joinus_min_age'], '90px', 'number'))
            . $row('Max. Anzeige der Bewerbungen', 'Wie viele Bewerbungen sollen max. im Adminbereich angezeigt werden?', $inp('joinus_per_page_admin', (string)(int)($cfg['joinus_per_page_admin'] ?? 10), '90px', 'number'))
            . $row('Info per Email', 'E-Mail-Adressen für Benachrichtigungen bei einer neuen Bewerbung.', '<textarea name="notify_join_emails" rows="2" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">' . $e($cfg['notify_join_emails']) . '</textarea>')
            . $row('Info per IM', 'Benutzer-IDs für PN-Benachrichtigungen bei einer Bewerbung.<br><strong>Gewählte Benutzer:</strong> ' . $resolveNames((string)$cfg['notify_join_pm_ids']) . '<br>Deine-ID: <strong>' . $curUid . '</strong>', '<textarea name="notify_join_pm_ids" rows="2" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">' . $e($cfg['notify_join_pm_ids']) . '</textarea>')
            . $row('Status Joinen', 'Benötigter Userstatus um eine Bewerbung stellen zu dürfen.', $roleSelect('joinus_min_role', (string)$cfg['joinus_min_role']))

            . $sec('Clankasse')
            . $row('Clankasse', 'Soll die Clankasse aktiviert werden?', $radio('treasury_enabled', !empty($cfg['treasury_enabled'])))
            . $row('Max. Anzeige der Einnahmen pro Seite', '', $inp('treasury_per_page_in', (string)(int)$cfg['treasury_per_page_in'], '90px', 'number'))
            . $row('Max. Anzeige der Ausgaben pro Seite', '', $inp('treasury_per_page_out', (string)(int)$cfg['treasury_per_page_out'], '90px', 'number'))
            . $row('Clankasse einsehen', 'Benötigter Userstatus um die Clankasse sehen zu dürfen.', $roleSelect('treasury_min_role', (string)$cfg['treasury_min_role']))

            . $sec('Bankverbindung')
            . $row('Freiwillige Einzahlung', 'Soll eine freiwillige Einzahlung auf der HP möglich sein?', $radio('voluntary_enabled', !empty($cfg['voluntary_enabled'])))
            . $row('Einzahlung freiwillig', 'Benötigter Userstatus um eine freiwillige Zahlung zu melden.', $roleSelect('voluntary_min_role', (string)$cfg['voluntary_min_role']))
            . $row('Kontoinhaber', 'Bitte hier den Kontoinhaber eintragen.', $inp('bank_holder', (string)$cfg['bank_holder']))
            . $row('Bank', 'Bitte hier deine Bank eintragen.', $inp('bank_name', (string)$cfg['bank_name']))
            . $row('Kontonummer / IBAN', 'Bitte hier deine Kontonummer oder IBAN eintragen.', $inp('bank_account', (string)$cfg['bank_account']))
            . $row('BLZ / BIC', 'Bitte hier deine Bankleitzahl oder BIC eintragen.', $inp('bank_bic', (string)$cfg['bank_bic']))
            . $row('Info per Email', 'E-Mail-Adressen für Benachrichtigungen bei einer gemeldeten Einzahlung.', '<textarea name="notify_cash_emails" rows="2" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">' . $e($cfg['notify_cash_emails']) . '</textarea>')
            . $row('Info per IM', 'Benutzer-IDs für PN-Benachrichtigungen bei einer Einzahlung.<br><strong>Gewählte Benutzer:</strong> ' . $resolveNames((string)$cfg['notify_cash_pm_ids']) . '<br>Deine-ID: <strong>' . $curUid . '</strong>', '<textarea name="notify_cash_pm_ids" rows="2" style="width:100%;max-width:460px;padding:6px 10px;border-radius:6px;border:1px solid #cbd5e1;">' . $e($cfg['notify_cash_pm_ids']) . '</textarea>')

            . $sec('Squad')
            . $row('Squadanzeige', 'Soll die Squadanzeige aktiviert werden?', $radio('squads_enabled', !empty($cfg['squads_enabled'])))
            . $row('Klappbar', 'Sollen die Squads klappbar sein?', $radio('squads_collapsible', !empty($cfg['squads_collapsible'])))
            . $row('Max. Anzeige der Squads pro Seite', '', $inp('squads_per_page', (string)(int)($cfg['squads_per_page'] ?? 10), '90px', 'number'))
            . $row('Squads einsehen', 'Benötigter Userstatus um die Squads sehen zu dürfen.', $roleSelect('squads_min_role', (string)$cfg['squads_min_role']))

            . $sec('Wars')
            . $row('Waranzeige', 'Soll die Waranzeige aktiviert werden?', $radio('wars_enabled', !empty($cfg['wars_enabled'])))
            . $row('Max. Anzeige der Wars pro Seite', '', $inp('wars_per_page', (string)(int)$cfg['wars_per_page'], '90px', 'number'))
            . $row('Wars einsehen', 'Benötigter Userstatus um die Wars sehen zu dürfen.', $roleSelect('wars_min_role', (string)$cfg['wars_min_role']))
            . $row('Lineup-Meldung', 'Ab welchem Status dürfen Mitglieder Zu-/Absagen abgeben?', $roleSelect('lineup_min_role', (string)$cfg['lineup_min_role']))

            . $sec('Statistik')
            . $row('Statistik', 'Soll die Statistik aktiviert werden?', $radio('stats_enabled', !empty($cfg['stats_enabled'])))
            . $row('Statistik einsehen', 'Benötigter Userstatus um die Statistik sehen zu dürfen.', $roleSelect('stats_min_role', (string)$cfg['stats_min_role']))

            . $sec('Map(s)')
            . $row('Map(s)', 'Soll die Anzeige der Map(s) aktiviert werden?', $radio('maps_enabled', !empty($cfg['maps_enabled'])))
            . $row('Max. Anzeige der Map(s) pro Seite', '', $inp('maps_per_page', (string)(int)$cfg['maps_per_page'], '90px', 'number'))
            . $row('Map(s) einsehen', 'Benötigter Userstatus um die Map(s) sehen zu dürfen.', $roleSelect('maps_min_role', (string)$cfg['maps_min_role']))

            . $sec('Hintergrundfarbe')
            . $row('Hintergrundfarbe', 'Farbe für den Hintergrund der Container (Anzeigebalken).', '<input type="color" name="color_bg_div" value="' . $e($cfg['color_bg_div'] ?? '#000000') . '" style="width:48px;height:28px;padding:1px;border:1px solid #cbd5e1;border-radius:5px;vertical-align:middle;cursor:pointer;"> <code>' . $e(strtoupper((string)($cfg['color_bg_div'] ?? '#000000'))) . '</code>')
            . $row('Schriftfarbe Prozentzeichen', '', '<input type="color" name="color_bg_text" value="' . $e($cfg['color_bg_text'] ?? '#000000') . '" style="width:48px;height:28px;padding:1px;border:1px solid #cbd5e1;border-radius:5px;vertical-align:middle;cursor:pointer;"> <code>' . $e(strtoupper((string)($cfg['color_bg_text'] ?? '#000000'))) . '</code>')
            . $row('Balkenfarbe für Siege', '', '<input type="color" name="color_win" value="' . $e($cfg['color_win']) . '" style="width:48px;height:28px;padding:1px;border:1px solid #cbd5e1;border-radius:5px;vertical-align:middle;cursor:pointer;"> <code>' . $e(strtoupper((string)$cfg['color_win'])) . '</code>')
            . $row('Balkenfarbe für Niederlagen', '', '<input type="color" name="color_loss" value="' . $e($cfg['color_loss']) . '" style="width:48px;height:28px;padding:1px;border:1px solid #cbd5e1;border-radius:5px;vertical-align:middle;cursor:pointer;"> <code>' . $e(strtoupper((string)$cfg['color_loss'])) . '</code>')
            . $row('Balkenfarbe für Unentschieden', '', '<input type="color" name="color_draw" value="' . $e($cfg['color_draw']) . '" style="width:48px;height:28px;padding:1px;border:1px solid #cbd5e1;border-radius:5px;vertical-align:middle;cursor:pointer;"> <code>' . $e(strtoupper((string)$cfg['color_draw'])) . '</code>')
            . $row('Balkenfarbe für Games, Typen etc.', '', '<input type="color" name="color_other" value="' . $e($cfg['color_other']) . '" style="width:48px;height:28px;padding:1px;border:1px solid #cbd5e1;border-radius:5px;vertical-align:middle;cursor:pointer;"> <code>' . $e(strtoupper((string)$cfg['color_other'])) . '</code>')
            . $row('Hintergrundfarbe vom Balken', '', '<input type="color" name="color_bar_bg" value="' . $e($cfg['color_bar_bg'] ?? '#a4b6c4') . '" style="width:48px;height:28px;padding:1px;border:1px solid #cbd5e1;border-radius:5px;vertical-align:middle;cursor:pointer;"> <code>' . $e(strtoupper((string)($cfg['color_bar_bg'] ?? '#A4B6C4'))) . '</code><input type="hidden" name="color_accent" value="' . $e($cfg['color_accent']) . '">')
            . '</tbody></table>'
            . '<div class="mnc-wa-foot" style="justify-content:center;"><button type="submit" class="mnc-wa-pill-add">speichern</button></div>'
            . '</div></form>';
    }

    // =========================================================================
    // 2. ACP CLANKASSE (1:1 Bilanz, Einnahmen, Ausgaben + Bearbeiten & Neu)
    // =========================================================================

    public static function handleTreasury(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();

        if ($request->isPost()) {
            $action = $request->postString('tr_action');
            if ($action === 'book' || $action === 'save_edit') {
                $editId = $request->postInt('id', 0);
                // Unterstützt sowohl getrennte EURO/CENT-Felder (1:1 Formular) als auch amount_eur (Tests)
                if ($request->post('amount_euro', null) !== null || $request->post('amount_cent', null) !== null) {
                    $eurPart = max(0, $request->postInt('amount_euro', 0));
                    $centPart = max(0, min(99, $request->postInt('amount_cent', 0)));
                    $cents = $eurPart * 100 + $centPart;
                } else {
                    $cents = WarTreasuryService::parseEurToCents($request->postString('amount_eur', '0'));
                }
                if ($cents > 0) {
                    $uid = $request->postInt('user_id', 0);
                    $customNick = trim($request->postString('user_nick'));
                    if ($uid <= 0 && $customNick === '') {
                        $uid = $app->auth()->id();
                    }
                    $uNick = $customNick !== ''
                        ? mb_substr($customNick, 0, 80)
                        : (string)($db->fetchValue('SELECT username FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) ?? ($app->auth()->user()['username'] ?? 'Admin'));
                    $type = $request->postString('entry_type', 'income') === 'expense' ? 'expense' : 'income';
                    if ($request->post('dt_year', null) !== null) {
                        $bookedAt = mktime(
                            max(0, min(23, $request->postInt('dt_hour', (int)date('H')))),
                            max(0, min(59, $request->postInt('dt_min', (int)date('i')))),
                            max(0, min(59, $request->postInt('dt_sec', (int)date('s')))),
                            max(1, min(12, $request->postInt('dt_month', (int)date('n')))),
                            max(1, min(31, $request->postInt('dt_day', (int)date('j')))),
                            max(2000, min(2100, $request->postInt('dt_year', (int)date('Y'))))
                        ) ?: time();
                    } else {
                        $bookedAt = strtotime($request->postString('booked_at')) ?: time();
                    }
                    $payload = [
                        'entry_type'   => $type,
                        'amount_cents' => $cents,
                        'category'     => mb_substr(trim($request->postString('category', $type === 'income' ? 'Einzahlung' : 'Ausgabe')), 0, 64),
                        'description'  => mb_substr(trim($request->postString('description')), 0, 255),
                        'user_id'      => $uid,
                        'user_nick'    => $uNick,
                        'is_active'    => $request->postInt('is_active', 1) ? 1 : 0,
                        'booked_at'    => $bookedAt,
                        'updated_at'   => time(),
                    ];
                    if ($action === 'save_edit' && $editId > 0) {
                        $db->update('plug_treasury', $payload, ['id' => $editId]);
                        Session::flash('success', 'Buchung #' . $editId . ' wurde aktualisiert.');
                    } else {
                        $payload['is_voluntary'] = 0;
                        $payload['created_at'] = time();
                        $db->insert('plug_treasury', $payload);
                        Session::flash('success', 'Buchung wurde in der Clankasse erfasst.');
                    }
                }
            } elseif ($action === 'toggle_active') {
                $id = $request->postInt('id', 0);
                $row = $db->fetchOne('SELECT is_active FROM ' . $db->table('plug_treasury') . ' WHERE id = ? LIMIT 1', [$id]);
                if (is_array($row)) {
                    $db->update('plug_treasury', ['is_active' => empty($row['is_active']) ? 1 : 0, 'updated_at' => time()], ['id' => $id]);
                    Session::flash('success', 'Buchungsstatus wurde umgeschaltet.');
                }
            } elseif ($action === 'delete') {
                $db->delete('plug_treasury', ['id' => $request->postInt('id', 0)]);
                Session::flash('success', 'Buchung wurde storniert.');
            }
            return Response::redirect('index.php?route=clan-treasury');
        }

        // Gemeinsame 8-Punkte-Warplaner-Tab-Leiste (Clankasse aktiv!)
        $tabBar = '<div class="mnc-wa-tabs">'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=wars">Clanwars &amp; Anfragen</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=applications">Bewerbungen (Join-Us)</a>'
            . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=clan-treasury">Clankasse</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=dropdowns">Spiele, Squads &amp; Server</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=maps">Maps verwalten</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=joinus_fields">Join-Us Felder</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=fightus_fields">Eigene Felder</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=config">Konfiguration</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=clan-wars&amp;tab=mail">Rundmail</a>'
            . '</div>';

        $users = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY username ASC LIMIT 250');

        // 1:1 2-Spalten-Formular über Bilanz/Einnahmen/Ausgaben („Neuer Eintrag für Einnahmen/Ausgaben“ & „Eintrag bearbeiten“)
        $topForm = '';
        $editId = $request->getInt('edit', 0);
        $isNew = $request->getString('action') === 'new';
        if ($isNew || $editId > 0) {
            $row = $editId > 0
                ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_treasury') . ' WHERE id = ? LIMIT 1', [$editId])
                : null;
            $isEdit = is_array($row);
            $type = $isEdit
                ? (string)$row['entry_type']
                : ($request->getString('type') === 'expense' ? 'expense' : 'income');
            $selUid = $isEdit ? (int)$row['user_id'] : 0;
            $uOpts = '<option value="0">keinen User auswählen</option>';
            foreach ($users as $u) {
                $uOpts .= '<option value="' . (int)$u['id'] . '"' . ((int)$u['id'] === $selUid ? ' selected' : '') . '>' . $e($u['username']) . '</option>';
            }
            $centsVal = $isEdit ? (int)$row['amount_cents'] : 0;
            $eurVal = $isEdit ? (string)((int)floor($centsVal / 100)) : '';
            $centVal = $isEdit ? str_pad((string)($centsVal % 100), 2, '0', STR_PAD_LEFT) : '00';
            $tsVal = $isEdit && (int)$row['booked_at'] > 0 ? (int)$row['booked_at'] : time();
            $descVal = $isEdit ? (string)$row['description'] : '';
            $isAct = $isEdit ? !empty($row['is_active']) : true;
            $title = $isEdit
                ? 'Eintrag bearbeiten'
                : ($type === 'income' ? 'Neuer Eintrag für Einnahmen' : 'Neuer Eintrag für Ausgaben');
            $btnLbl = $isEdit ? 'Eintrag bearbeiten' : 'erstellen';

            $userRowHtml = $isEdit
                ? '<tr><td>Name:</td><td><input type="hidden" name="user_id" value="' . $selUid . '"><input type="text" name="user_nick" value="' . $e((string)($row['user_nick'] ?: '')) . '" style="max-width:340px;"></td></tr>'
                : '<tr><td>User auswählen<span class="mnc-wa-req">*</span>:</td><td><select name="user_id" class="mnc-wa-sel-auto">' . $uOpts . '</select></td></tr>';

            $dateRowHtml = $isEdit
                ? '<tr><td>Datum / Zeit<span class="mnc-wa-req">*</span>:</td><td><div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">'
                  . '<input type="number" name="dt_year" value="' . date('Y', $tsVal) . '" style="width:74px;"> Jahr '
                  . '<input type="number" name="dt_month" value="' . date('m', $tsVal) . '" min="1" max="12" style="width:58px;"> Monat '
                  . '<input type="number" name="dt_day" value="' . date('d', $tsVal) . '" min="1" max="31" style="width:58px;"> Tag '
                  . '<input type="number" name="dt_hour" value="' . date('H', $tsVal) . '" min="0" max="23" style="width:58px;"> Stunde '
                  . '<input type="number" name="dt_min" value="' . date('i', $tsVal) . '" min="0" max="59" style="width:58px;"> Minute '
                  . '<input type="number" name="dt_sec" value="' . date('s', $tsVal) . '" min="0" max="59" style="width:58px;"> Sekunde'
                  . '</div></td></tr>'
                : '';

            $topForm = '<form method="post" action="index.php?route=clan-treasury">'
                . '<input type="hidden" name="tr_action" value="' . ($isEdit ? 'save_edit' : 'book') . '">'
                . '<input type="hidden" name="entry_type" value="' . $e($type) . '">'
                . ($isEdit ? '<input type="hidden" name="id" value="' . $editId . '">' : '')
                . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>' . $title . '</span></div>'
                . '<table class="mnc-wa-form-tbl"><tbody>'
                . $userRowHtml
                . '<tr><td>Beschreibung:</td><td><textarea name="description" rows="3" style="max-width:480px;">' . $e($descVal) . '</textarea></td></tr>'
                . '<tr><td>Aktivieren?</td><td><input type="hidden" name="is_active" value="0">'
                . '<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:400;"><input type="checkbox" name="is_active" value="1"' . ($isAct ? ' checked' : '') . '> Soll der Betrag gezählt werden?</label></td></tr>'
                . '<tr><td>Betrag<span class="mnc-wa-req">*</span>:</td><td><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
                . '<input type="number" name="amount_euro" value="' . $e($eurVal) . '" min="0" required style="width:80px;"> EURO '
                . '<input type="number" name="amount_cent" value="' . $e($centVal) . '" min="0" max="99" style="width:68px;"> CENT'
                . '</div></td></tr>'
                . $dateRowHtml
                . '</tbody></table>'
                . '<div class="mnc-wa-submitbar">'
                . '<button type="submit" class="mnc-wa-btn-green">' . $btnLbl . '</button>'
                . '<a class="mnc-wa-btn-green" href="index.php?route=clan-treasury">abbrechen</a>'
                . '</div></div></form>';
        }

        // Hauptansicht 1:1 exakt nach Screenshot!
        $year = max(0, $request->getInt('year', 0));
        $sum = WarTreasuryService::computeTreasurySummary($db, $year);

        $tTbl = $db->table('plug_treasury');
        $uTbl = $db->table('users');
        $yWhere = '';
        $yParams = [];
        if ($year > 0) {
            $yWhere = ' AND t.booked_at BETWEEN ? AND ?';
            $yParams = [mktime(0, 0, 0, 1, 1, $year) ?: 0, mktime(23, 59, 59, 12, 31, $year) ?: PHP_INT_MAX];
        }

        $perPage = 10;
        $pIn = max(1, $request->getInt('page_in', 1));
        $pOut = max(1, $request->getInt('page_out', 1));
        $inTot = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tTbl} t WHERE t.entry_type = 'income'{$yWhere}", $yParams) ?? 0);
        $outTot = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tTbl} t WHERE t.entry_type = 'expense'{$yWhere}", $yParams) ?? 0);

        $inRows = $db->fetchAll(
            "SELECT t.*, u.username, u.role_slug, u.is_main_admin
             FROM {$tTbl} t LEFT JOIN {$uTbl} u ON u.id = t.user_id
             WHERE t.entry_type = 'income'{$yWhere}
             ORDER BY t.is_active ASC, t.booked_at DESC, t.id DESC LIMIT {$perPage} OFFSET " . (($pIn - 1) * $perPage),
            $yParams
        );
        $outRows = $db->fetchAll(
            "SELECT t.*, u.username, u.role_slug, u.is_main_admin
             FROM {$tTbl} t LEFT JOIN {$uTbl} u ON u.id = t.user_id
             WHERE t.entry_type = 'expense'{$yWhere}
             ORDER BY t.is_active ASC, t.booked_at DESC, t.id DESC LIMIT {$perPage} OFFSET " . (($pOut - 1) * $perPage),
            $yParams
        );

        $renderCashRows = static function (array $list, bool $isInc) use ($e, $sc): string {
            if ($list === []) {
                return '<tr><td colspan="6" class="mnc-muted" style="padding:12px;">Keine Buchungen vorhanden.</td></tr>';
            }
            $out = '';
            foreach ($list as $en) {
                $id = (int)$en['id'];
                $act = !empty($en['is_active']);
                $nickHtml = !empty($en['username'])
                    ? $sc->renderUsername((string)$en['username'], (string)$en['role_slug'], 'body', '../index.php?route=profile&id=' . (int)$en['user_id'], !empty($en['is_main_admin']))
                    : $e((string)($en['user_nick'] ?: 'Clan'));
                $amtStyle = $isInc ? 'color:#1e293b;font-weight:600;' : 'color:#dc2626;font-weight:700;';
                $out .= '<tr' . (!$act ? ' style="background:rgba(254,243,199,.45);"' : '') . '>'
                    . '<td>' . $nickHtml . '</td>'
                    . '<td>' . $e($en['description'] ?: $en['category']) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . date('d.m.Y - H:i', (int)$en['booked_at']) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;' . $amtStyle . '">' . WarTreasuryService::formatEur((int)$en['amount_cents']) . '</td>'
                    . '<td style="text-align:center;">' . ($act ? 'Ja' : '<span style="color:#b45309;font-weight:700;">Nein</span>') . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">'
                    . '<a class="mnc-wa-pill" href="index.php?route=clan-treasury&amp;edit=' . $id . '">bearbeiten</a> '
                    . (!$act
                        ? '<form method="post" action="index.php?route=clan-treasury" class="mnc-nav-inline-form"><input type="hidden" name="tr_action" value="toggle_active"><input type="hidden" name="id" value="' . $id . '"><button type="submit" class="mnc-wa-pill">aktivieren</button></form> '
                        : '')
                    . '<form method="post" action="index.php?route=clan-treasury" class="mnc-nav-inline-form" onsubmit="return confirm(\'Buchung wirklich löschen?\');"><input type="hidden" name="tr_action" value="delete"><input type="hidden" name="id" value="' . $id . '"><button type="submit" class="mnc-wa-pill-del">löschen</button></form>'
                    . '</td></tr>';
            }
            return $out;
        };

        $curYear = (int)date('Y');
        $yearOpts = '<option value="0"' . ($year === 0 ? ' selected' : '') . '>Gesamt</option>';
        for ($y = $curYear; $y >= 2008; $y--) {
            $yearOpts .= '<option value="' . $y . '"' . ($year === $y ? ' selected' : '') . '>' . $y . '</option>';
        }
        $fmtEuroWord = static fn(int $cents): string => number_format($cents / 100, 2, ',', '.') . ' Euro';
        $baseY = 'index.php?route=clan-treasury' . ($year > 0 ? '&amp;year=' . $year : '');

        $content = self::acpCss()
            . '<div class="mnc-acp-page-head"><h1>Clankasse</h1></div>'
            . $tabBar
            . $topForm
            . '<div class="mnc-wa-panel">'
            . '<div class="mnc-wa-head">'
            . '<span>Bilanz' . ($year > 0 ? ' ' . $year : '') . '</span>'
            . '<form method="get" action="index.php" style="display:flex;gap:6px;align-items:center;margin:0;">'
            . '<input type="hidden" name="route" value="clan-treasury">'
            . '<select name="year" style="padding:3px 8px;border-radius:6px;border:1px solid rgba(255,255,255,.35);background:#fff;color:#0f172a;font-size:12.5px;font-weight:600;">' . $yearOpts . '</select>'
            . '<button type="submit" class="mnc-wa-pill" style="padding:3px 12px;">Go</button>'
            . '</form></div>'
            . '<table class="mnc-wa-tbl"><tbody>'
            . '<tr><td style="width:20%;font-weight:700;">Einträge gesamt:</td><td style="width:22%;">' . $sum['total_count'] . '</td>'
            . '<td style="width:22%;font-weight:700;">Einnahmen gesamt:</td><td>' . $fmtEuroWord($sum['income_cents']) . '</td></tr>'
            . '<tr><td style="font-weight:700;">Einnahmen von User:</td><td>' . $sum['income_count'] . '</td>'
            . '<td style="font-weight:700;">Ausgaben gesamt:</td><td>' . $fmtEuroWord($sum['expense_cents']) . '</td></tr>'
            . '<tr><td style="font-weight:700;">Ausgaben von User:</td><td>' . $sum['expense_count'] . '</td>'
            . '<td style="font-weight:700;">Restbetrag:</td><td><strong>' . number_format($sum['balance_cents'] / 100, 2, ',', '.') . '</strong> Euro</td></tr>'
            . '</tbody></table></div>'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Einnahmen</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th>Nick</th><th>Beschreibung</th><th style="text-align:center;">Datum</th><th style="text-align:center;">Betrag</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Auswahl</th></tr></thead>'
            . '<tbody>' . $renderCashRows($inRows, true) . '</tbody></table>'
            . '<div class="mnc-wa-foot">' . self::renderClassicPager($inTot, $perPage, $pIn, $baseY, 'page_in')
            . '<a class="mnc-wa-pill-add" href="index.php?route=clan-treasury&amp;action=new&amp;type=income">+ Neue Einnahme eintragen</a></div></div>'
            . '<div class="mnc-wa-panel"><div class="mnc-wa-head"><span>Ausgaben</span></div>'
            . '<table class="mnc-wa-tbl"><thead><tr><th>Nick</th><th>Beschreibung</th><th style="text-align:center;">Datum</th><th style="text-align:center;">Betrag</th><th style="text-align:center;">Aktiv</th><th style="text-align:center;">Auswahl</th></tr></thead>'
            . '<tbody>' . $renderCashRows($outRows, false) . '</tbody></table>'
            . '<div class="mnc-wa-foot">' . self::renderClassicPager($outTot, $perPage, $pOut, $baseY, 'page_out')
            . '<a class="mnc-wa-pill-add" href="index.php?route=clan-treasury&amp;action=new&amp;type=expense">+ Neue Ausgabe eintragen</a></div></div>';

        return Response::html($admin->view()->render('layout', ['pageTitle' => 'Clankasse', 'content' => $content]));
    }
}
