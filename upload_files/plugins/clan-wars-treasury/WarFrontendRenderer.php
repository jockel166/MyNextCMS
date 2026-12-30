<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanWarsTreasury;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;

/**
 * 1:1 Frontend-Renderer für AddOn #15 „Warplaner & Clankasse 2.0“
 * (Wars-Übersicht, Match-Center, Statistik, FightUs, JoinUs, Kartenpool, Squads,
 * Clankasse inkl. Freiwillige Einzahlung, Navbox „Wars“ & Profil-Tab „War Infos“).
 */
final class WarFrontendRenderer
{
    private const array WEEKDAYS_SHORT = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
    private const array WEEKDAYS_LONG = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];

    private static function renderClassicPager(int $total, int $perPage, int $page, string $baseUrl, string $param = 'page'): string
    {
        $pages = max(1, (int)ceil($total / max(1, $perPage)));
        if ($total === 0) {
            return '';
        }
        $sep = str_contains($baseUrl, '?') ? '&amp;' : '?';
        $parts = ['<span style="font-weight:700;color:var(--mnc-text,#1e293b);">Seiten (' . $pages . '):</span>'];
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
        return '<div class="mnc-wt-pager">' . implode(' ', $parts) . '</div>';
    }

    // =========================================================================
    // 1. WAR-ÜBERSICHT & MATCH-CENTER (?route=wars)
    // =========================================================================

    public static function renderWars(Request $request, App $app): Response
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());

        if (empty($cfg['war_enabled']) || empty($cfg['wars_enabled'])) {
            return $app->renderError(403, 'Warplaner deaktiviert', 'Der Warplaner ist derzeit nicht aktiviert.');
        }
        if (!WarTreasuryService::hasMinRole($app, (string)($cfg['wars_min_role'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Sie benötigen höhere Rechte für die War-Übersicht.');
        }

        $view = $request->getString('view', '');
        if ($view === 'stats') {
            return self::renderStats($request, $app);
        }
        if ($view === 'fightus') {
            return self::renderFightUs($request, $app);
        }
        if ($view === 'joinus') {
            return self::renderJoinUs($request, $app);
        }
        if ($view === 'maps') {
            return self::renderMaps($request, $app);
        }
        if ($view === 'squads') {
            return self::renderSquads($request, $app);
        }

        $detailId = $request->getInt('id', 0);
        if ($detailId > 0) {
            return self::renderWarDetail($request, $app, $detailId, $cfg);
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $user = $app->auth()->user();
        $clanTag = trim((string)($cfg['clan_tag'] ?? 'Clan')) ?: 'Clan';

        // Filter-Parameter
        $fSquad = trim($request->getString('squad', ''));
        $fOpp   = trim($request->getString('opponent', ''));
        $fGame  = trim($request->getString('game', ''));
        $fType  = trim($request->getString('type', ''));
        $fMap   = trim($request->getString('map', ''));

        $wTbl = $db->table('plug_wars');
        $where = ["state != 'pending'"];
        $params = [];
        if ($fSquad !== '') {
            $where[] = 'squad_name = ?';
            $params[] = $fSquad;
        }
        if ($fOpp !== '') {
            $where[] = 'opponent = ?';
            $params[] = $fOpp;
        }
        if ($fGame !== '') {
            $where[] = 'game = ?';
            $params[] = $fGame;
        }
        if ($fType !== '') {
            $where[] = 'match_type = ?';
            $params[] = $fType;
        }
        if ($fMap !== '') {
            $where[] = '(maps LIKE ? OR id IN (SELECT war_id FROM ' . $db->table('plug_war_results') . ' WHERE map_name = ?))';
            $params[] = '%' . $fMap . '%';
            $params[] = $fMap;
        }
        $whereSql = implode(' AND ', $where);

        // Globale KPIs (über alle freigegebenen Wars)
        $kpiRows = $db->fetchAll("SELECT status, is_no_play FROM {$wTbl} WHERE state != 'pending'");
        $totWars = count($kpiRows);
        $wins = 0;
        $draws = 0;
        $losses = 0;
        foreach ($kpiRows as $kr) {
            if (!empty($kr['is_no_play']) || $kr['status'] === 'no_play') {
                continue;
            }
            if ($kr['status'] === 'win') {
                $wins++;
            } elseif ($kr['status'] === 'draw') {
                $draws++;
            } elseif ($kr['status'] === 'loss') {
                $losses++;
            }
        }
        $played = $wins + $draws + $losses;
        $winPct = $played > 0 ? (int)round(($wins / $played) * 100) : 0;

        // Filter-Optionen (alle 5 als Dropdown exakt nach Screenshot!)
        $squadOpts = $db->fetchAll("SELECT DISTINCT squad_name FROM {$wTbl} WHERE squad_name != '' AND state != 'pending' ORDER BY squad_name ASC");
        $oppOpts   = $db->fetchAll("SELECT DISTINCT opponent FROM {$wTbl} WHERE opponent != '' AND state != 'pending' ORDER BY opponent ASC LIMIT 300");
        $gameOpts  = $db->fetchAll("SELECT DISTINCT game FROM {$wTbl} WHERE game != '' AND state != 'pending' ORDER BY game ASC");
        $typeOpts  = $db->fetchAll("SELECT DISTINCT match_type FROM {$wTbl} WHERE match_type != '' AND state != 'pending' ORDER BY match_type ASC");
        $mapOpts   = $db->fetchAll('SELECT DISTINCT name FROM ' . $db->table('plug_war_maps') . ' WHERE is_active = 1 ORDER BY name ASC LIMIT 120');

        // Game-Icon-Lookup
        $gameIcons = [];
        foreach ($db->fetchAll('SELECT name, image_file FROM ' . $db->table('plug_war_games')) as $gr) {
            $gameIcons[(string)$gr['name']] = (string)$gr['image_file'];
        }

        // Paginierung
        $perPage = max(5, min(50, (int)($cfg['wars_per_page'] ?? 10)));
        $page = max(1, $request->getInt('page', 1));
        $filteredTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$wTbl} WHERE {$whereSql}", $params) ?? 0);
        $offset = ($page - 1) * $perPage;

        $wars = $db->fetchAll(
            "SELECT * FROM {$wTbl} WHERE {$whereSql} ORDER BY CASE WHEN status = 'upcoming' THEN 0 ELSE 1 END ASC, match_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        // Bulk-Load Lineup für angezeigte anstehende Wars
        $upcomingIds = [];
        foreach ($wars as $w) {
            if ((string)$w['status'] === 'upcoming') {
                $upcomingIds[] = (int)$w['id'];
            }
        }
        $lineupByWar = [];
        if ($upcomingIds !== []) {
            $ph = implode(',', array_fill(0, count($upcomingIds), '?'));
            $wl = $db->table('plug_war_lineup');
            $uTbl = $db->table('users');
            foreach ($db->fetchAll(
                "SELECT l.war_id, l.status, l.note, u.id AS uid, u.username, u.role_slug, u.is_main_admin
                 FROM {$wl} l INNER JOIN {$uTbl} u ON u.id = l.user_id
                 WHERE l.war_id IN ({$ph}) ORDER BY l.status DESC, u.username ASC",
                $upcomingIds
            ) as $lr) {
                $lineupByWar[(int)$lr['war_id']][] = $lr;
            }
        }

        $cardsHtml = '';
        foreach ($wars as $w) {
            $wid = (int)$w['id'];
            $st = (string)$w['status'];
            $noPlay = !empty($w['is_no_play']) || $st === 'no_play';
            $cls = $noPlay ? 'is-noplay' : match ($st) {
                'win'  => 'is-win',
                'loss' => 'is-loss',
                'draw' => 'is-draw',
                default => 'is-upcoming',
            };
            $badge = $noPlay
                ? '<span class="mnc-wt-badge is-noplay">no play</span>'
                : match ($st) {
                    'win'  => '<span class="mnc-wt-badge is-win">' . (int)$w['score_us'] . ' : ' . (int)$w['score_them'] . ' &middot; Won</span>',
                    'loss' => '<span class="mnc-wt-badge is-loss">' . (int)$w['score_us'] . ' : ' . (int)$w['score_them'] . ' &middot; Lost</span>',
                    'draw' => '<span class="mnc-wt-badge is-draw">' . (int)$w['score_us'] . ' : ' . (int)$w['score_them'] . ' &middot; Draw</span>',
                    default => '<span class="mnc-wt-badge is-upcoming">Anstehend</span>',
                };

            $ts = (int)$w['match_at'];
            $wd = self::WEEKDAYS_SHORT[(int)date('w', $ts)] ?? '';
            $dateStr = $ts > 0 ? $wd . ' ' . date('d.m.Y · H:i', $ts) . ' Uhr' : 'Termin offen';
            $gIcon = WarTreasuryService::renderGameIcon((string)$w['game'], $gameIcons[(string)$w['game']] ?? '', 20);
            $typeCombo = trim((string)$w['match_type'] . ((string)($w['match_kind'] ?? '') !== '' ? ' · ' . (string)$w['match_kind'] : ''));

            $extra = '';
            if ($st === 'upcoming') {
                $lu = $lineupByWar[$wid] ?? [];
                if ($lu !== []) {
                    $chips = [];
                    foreach ($lu as $l) {
                        $tag = $l['status'] === 'yes' ? '✓' : ($l['status'] === 'maybe' ? '?' : '✗');
                        $chips[] = $tag . ' ' . $sc->renderUsername((string)$l['username'], (string)$l['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$l['uid'], !empty($l['is_main_admin']));
                    }
                    $extra .= '<div style="font-size:11.5px;margin-top:6px;"><strong>Lineup:</strong> ' . implode(', ', $chips) . '</div>';
                }
                if ($user !== null && WarTreasuryService::hasMinRole($app, (string)($cfg['lineup_min_role'] ?? 'member'))) {
                    $extra .= '<form method="post" action="index.php?route=war-lineup" style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;margin-top:6px;">'
                        . '<input type="hidden" name="war_id" value="' . $wid . '">'
                        . '<select name="status" style="padding:3px 6px;border-radius:6px;border:1px solid #cbd5e1;font-size:11.5px;">'
                        . '<option value="yes">Bin dabei</option><option value="maybe">Unentschlossen</option><option value="no">Kann nicht</option></select>'
                        . '<input type="text" name="note" placeholder="Notiz" maxlength="120" style="padding:3px 6px;border-radius:6px;border:1px solid #cbd5e1;font-size:11.5px;max-width:130px;">'
                        . '<button type="submit" class="mnc-wt-okbtn" style="padding:3px 10px;">Melden</button></form>';
                }
            }

            $cardsHtml .= '<article class="mnc-wt-matchcard ' . $cls . '">'
                . '<div class="mnc-wt-gamebox">' . $gIcon . '</div>'
                . '<div>'
                . '<div class="mnc-wt-vsline"><span>' . $e($clanTag) . '</span><span class="mnc-wt-vstag">VS</span>'
                . '<a href="index.php?route=wars&amp;id=' . $wid . '" style="color:inherit;text-decoration:none;">' . $e($w['opponent']) . '</a></div>'
                . '<div class="mnc-wt-meta">'
                . (trim((string)$w['squad_name']) !== '' ? '<span class="mnc-wt-tag-sq">' . $e($w['squad_name']) . '</span>' : '')
                . '<span class="mnc-wt-tag-muted">' . $e($dateStr) . '</span>'
                . ($typeCombo !== '' ? '<span class="mnc-wt-tag-muted">' . $e($typeCombo) . '</span>' : '')
                . '</div>'
                . $extra
                . '</div>'
                . '<div class="mnc-wt-scorecol">' . $badge
                . '<a class="mnc-wt-detbtn" href="index.php?route=wars&amp;id=' . $wid . '">Details &rarr;</a>'
                . '</div></article>';
        }

        // Einzeilige 1:1 Filterleiste
        $buildOpt = static function (array $rows, string $col, string $cur, string $emptyLabel) use ($e): string {
            $out = '<option value="">' . $e($emptyLabel) . '</option>';
            foreach ($rows as $r) {
                $val = (string)$r[$col];
                $out .= '<option value="' . $e($val) . '"' . ($val === $cur ? ' selected' : '') . '>' . $e($val) . '</option>';
            }
            return $out;
        };

        $filterUrlBase = 'index.php?route=wars'
            . ($fSquad !== '' ? '&amp;squad=' . rawurlencode($fSquad) : '')
            . ($fOpp !== '' ? '&amp;opponent=' . rawurlencode($fOpp) : '')
            . ($fGame !== '' ? '&amp;game=' . rawurlencode($fGame) : '')
            . ($fType !== '' ? '&amp;type=' . rawurlencode($fType) : '')
            . ($fMap !== '' ? '&amp;map=' . rawurlencode($fMap) : '');

        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-card">'
            . '<div class="mnc-wt-hero">'
            . '<div><div class="mnc-wt-kicker">' . $e(mb_strtoupper($clanTag)) . ' &middot; CLANWARS</div>'
            . '<h1>WAR(s) vom ' . $e($clanTag) . ' - Clan</h1></div>'
            . '<div class="mnc-wt-hero-act">'
            . (!empty($cfg['stats_enabled']) ? '<a class="mnc-wt-hbtn" href="index.php?route=war-stats">Statistik</a>' : '')
            . (!empty($cfg['fightus_enabled']) ? '<a class="mnc-wt-hbtn is-primary" href="index.php?route=war-fightus">FightUs anfragen</a>' : '')
            . '</div></div>'
            . '<div class="mnc-wt-band"><div class="mnc-wt-kpis">'
            . '<div class="mnc-wt-kpi"><div class="mnc-wt-kpiv">' . $totWars . '</div><div class="mnc-wt-kpil">Wars gesamt</div></div>'
            . '<div class="mnc-wt-kpi is-ok"><div class="mnc-wt-kpiv">' . $wins . '</div><div class="mnc-wt-kpil">Siege</div></div>'
            . '<div class="mnc-wt-kpi is-warn"><div class="mnc-wt-kpiv">' . $draws . '</div><div class="mnc-wt-kpil">Unentschieden</div></div>'
            . '<div class="mnc-wt-kpi is-err"><div class="mnc-wt-kpiv">' . $losses . '</div><div class="mnc-wt-kpil">Niederlagen</div></div>'
            . '<div class="mnc-wt-kpi is-ok"><div class="mnc-wt-kpiv">' . $winPct . '%</div><div class="mnc-wt-kpil">Siegquote</div></div>'
            . '</div></div>'
            . '<div class="mnc-wt-band is-tight"><form method="get" action="index.php" class="mnc-wt-filterbar">'
            . '<input type="hidden" name="route" value="wars">'
            . '<select name="squad">' . $buildOpt($squadOpts, 'squad_name', $fSquad, 'Squad Suche') . '</select>'
            . '<select name="opponent">' . $buildOpt($oppOpts, 'opponent', $fOpp, 'Gegner Suche') . '</select>'
            . '<select name="game">' . $buildOpt($gameOpts, 'game', $fGame, 'Game Suche') . '</select>'
            . '<select name="type">' . $buildOpt($typeOpts, 'match_type', $fType, 'Typ Suche') . '</select>'
            . '<select name="map">' . $buildOpt($mapOpts, 'name', $fMap, 'Map Suche') . '</select>'
            . '<button type="submit" class="mnc-wt-okbtn">OK</button>'
            . '</form></div>'
            . '<div class="mnc-wt-body">'
            . ($cardsHtml !== ''
                ? '<div class="mnc-wt-matchlist">' . $cardsHtml . '</div>' . self::renderClassicPager($filteredTotal, $perPage, $page, $filterUrlBase)
                : '<section class="mnc-card"><p class="mnc-muted" style="margin:0;">Keine passenden Clanwars gefunden.</p></section>')
            . '</div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Clanwars – Warplaner', 'content' => $html]));
    }

    /** @param array<string, mixed> $cfg */
    private static function renderWarDetail(Request $request, App $app, int $warId, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $user = $app->auth()->user();

        $war = $db->fetchOne('SELECT * FROM ' . $db->table('plug_wars') . ' WHERE id = ? LIMIT 1', [$warId]);
        if (!is_array($war)) {
            return $app->renderError(404, 'Clanwar nicht gefunden', 'Der angeforderte Clanwar existiert nicht.');
        }

        // Gegner-E-Mail-Formular (POST)
        if ($request->isPost() && $request->postString('war_mail_opp') === '1') {
            $oppEmail = trim((string)($war['opponent_email'] ?? ''));
            if (!empty($war['opponent_email_public']) && filter_var($oppEmail, FILTER_VALIDATE_EMAIL)) {
                $fromName = trim($request->postString('sender_name'));
                $fromMail = trim($request->postString('sender_email'));
                $msgText  = trim($request->postString('message'));
                if ($fromName !== '' && filter_var($fromMail, FILTER_VALIDATE_EMAIL) && $msgText !== '') {
                    try {
                        $app->mailer()->send(
                            $oppEmail,
                            'Clanwar-Nachricht (' . (string)$war['opponent'] . ')',
                            "Absender: {$fromName} ({$fromMail})\n\n{$msgText}",
                            $fromMail
                        );
                        Session::flash('success', 'Ihre Nachricht wurde sicher an den Gegner übermittelt.');
                    } catch (\Throwable) {
                        Session::flash('error', 'E-Mail konnte aktuell nicht zugestellt werden.');
                    }
                } else {
                    Session::flash('error', 'Bitte Name, gültige E-Mail-Adresse und Nachricht angeben.');
                }
            }
            return Response::redirect('index.php?route=wars&id=' . $warId);
        }

        $clanTag = trim((string)($cfg['clan_tag'] ?? 'Clan')) ?: 'Clan';
        $rounds = $db->fetchAll(
            'SELECT * FROM ' . $db->table('plug_war_results') . ' WHERE war_id = ? ORDER BY sorting ASC, id ASC',
            [$warId]
        );
        $wl = $db->table('plug_war_lineup');
        $uTbl = $db->table('users');
        $lineups = $db->fetchAll(
            "SELECT l.status, l.note, l.updated_at, u.id AS uid, u.username, u.role_slug, u.is_main_admin
             FROM {$wl} l INNER JOIN {$uTbl} u ON u.id = l.user_id
             WHERE l.war_id = ? ORDER BY u.username ASC",
            [$warId]
        );

        // Squad-Logo + Game-Icon laden
        $sqImg = (string)($db->fetchValue('SELECT image_file FROM ' . $db->table('plug_war_squads') . ' WHERE name = ? LIMIT 1', [(string)$war['squad_name']]) ?? '');
        $gImg = (string)($db->fetchValue('SELECT image_file FROM ' . $db->table('plug_war_games') . ' WHERE name = ? LIMIT 1', [(string)$war['game']]) ?? '');
        $oppLogoRaw = trim((string)($war['opponent_logo'] ?? ''));
        $oppLogoUrl = $oppLogoRaw !== ''
            ? (preg_match('#^https?://#i', $oppLogoRaw) ? $oppLogoRaw : WarTreasuryService::resolveAssetUrl($oppLogoRaw, 'images'))
            : '';

        // Interne Fighter laden
        $fighterIds = json_decode((string)($war['our_fighters_json'] ?? '[]'), true);
        $fighterChips = [];
        if (is_array($fighterIds) && $fighterIds !== []) {
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $fighterIds), static fn(int $x): bool => $x > 0)));
            if ($cleanIds !== []) {
                $ph = implode(',', array_fill(0, count($cleanIds), '?'));
                foreach ($db->fetchAll("SELECT id, username, role_slug, is_main_admin FROM {$uTbl} WHERE id IN ({$ph}) ORDER BY username ASC", $cleanIds) as $fu) {
                    $fighterChips[] = $sc->renderUsername((string)$fu['username'], (string)$fu['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$fu['id'], !empty($fu['is_main_admin']));
                }
            }
        }

        $st = (string)$war['status'];
        $noPlay = !empty($war['is_no_play']) || $st === 'no_play';
        $scoreMain = $noPlay ? 'NO PLAY' : ((int)$war['score_us'] . ' : ' . (int)$war['score_them']);
        $pillText = $noPlay ? 'NO PLAY' : match ($st) {
            'win'  => 'WON · SIEGER ' . mb_strtoupper($clanTag),
            'loss' => 'LOST · SIEGER ' . mb_strtoupper((string)$war['opponent']),
            'draw' => 'DRAW · UNENTSCHIEDEN',
            default => 'ANSTEHEND',
        };
        $winnerHead = $noPlay ? 'Ausgefallen' : match ($st) {
            'win'  => 'Sieger ' . $clanTag,
            'loss' => 'Sieger ' . (string)$war['opponent'],
            'draw' => 'Unentschieden',
            default => 'Offen',
        };
        $footOutcome = $noPlay ? 'no play' : ((int)$war['score_us'] . ' : ' . (int)$war['score_them'] . ' ' . match ($st) {
            'win' => 'Won', 'loss' => 'Lost', 'draw' => 'Draw', default => '',
        });

        $ts = (int)$war['match_at'];
        $wdLong = self::WEEKDAYS_LONG[(int)date('w', $ts)] ?? '';
        $dateFull = $ts > 0 ? $wdLong . ', ' . date('d.m.Y · H:i', $ts) . ' Uhr' : 'Offen';

        // 1:1 Runden-Boxen (2-spaltig wie im Screenshot: Map + [screenshot] links, Ergebnis-Pill rechts)
        $roundsHtml = '';
        foreach ($rounds as $r) {
            $ru = (int)$r['score_us'];
            $rt = (int)$r['score_them'];
            $rCls = $ru > $rt ? 'is-win' : ($ru < $rt ? 'is-loss' : 'is-draw');
            $rTxt = $ru > $rt ? 'Won' : ($ru < $rt ? 'Lost' : 'Draw');
            $screenUrl = WarTreasuryService::resolveAssetUrl((string)$r['screen_image'], 'screens');
            if ($screenUrl === '' && (string)$r['screen_image'] !== '') {
                $screenUrl = WarTreasuryService::resolveAssetUrl((string)$r['screen_image'], 'images');
            }
            $scrLink = $screenUrl !== ''
                ? '<div style="margin-top:2px;"><a href="' . $e($screenUrl) . '" data-mnc-lightbox="1" style="font-size:12px;color:#15803d;font-weight:700;text-decoration:none;">[screenshot]</a></div>'
                : '';

            $roundsHtml .= '<div class="mnc-wt-rcard-slim ' . $rCls . '">'
                . '<div><strong style="color:#15803d;font-size:13px;">' . $e($r['map_name'] ?: 'Map') . '</strong>' . $scrLink . '</div>'
                . '<span class="mnc-wt-badge ' . $rCls . '">' . $ru . ' : ' . $rt . ' &middot; ' . $rTxt . '</span>'
                . '</div>';
        }

        // Benutzerdefinierte FightUs-Felder
        $extraFieldRows = '';
        $extraData = json_decode((string)($war['extra_fields_json'] ?? '{}'), true);
        if (is_array($extraData) && $extraData !== []) {
            foreach ($extraData as $fk => $fv) {
                if (trim((string)$fv) === '') {
                    continue;
                }
                $extraFieldRows .= '<tr><th>' . $e($fk) . '</th><td>' . $e($fv) . '</td></tr>';
            }
        }

        // Lineup-Spalten
        $luGroups = ['yes' => [], 'maybe' => [], 'no' => []];
        $myStatus = '';
        $myNote = '';
        foreach ($lineups as $l) {
            $k = in_array((string)$l['status'], ['yes', 'maybe', 'no'], true) ? (string)$l['status'] : 'no';
            $chip = $sc->renderUsername((string)$l['username'], (string)$l['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$l['uid'], !empty($l['is_main_admin']));
            if (trim((string)$l['note']) !== '') {
                $chip .= ' <small class="mnc-muted">(' . $e($l['note']) . ')</small>';
            }
            $luGroups[$k][] = '<div style="padding:2px 0;">' . $chip . '</div>';
            if ($user !== null && (int)$l['uid'] === (int)$user['id']) {
                $myStatus = $k;
                $myNote = (string)$l['note'];
            }
        }

        $lineupForm = '';
        if ($st === 'upcoming' && $user !== null && WarTreasuryService::hasMinRole($app, (string)($cfg['lineup_min_role'] ?? 'member'))) {
            $lineupForm = '<form method="post" action="index.php?route=war-lineup" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;padding:9px 12px;border-radius:8px;background:rgba(20,122,66,.07);border:1px solid rgba(20,122,66,.22);">'
                . '<input type="hidden" name="war_id" value="' . $warId . '">'
                . '<input type="hidden" name="return_detail" value="1">'
                . '<span style="font-size:12px;font-weight:700;">Deine Meldung:</span>'
                . '<select name="status" style="padding:5px 8px;border-radius:6px;border:1px solid #cbd5e1;font-size:12px;">'
                . '<option value="yes"' . ($myStatus === 'yes' ? ' selected' : '') . '>✓ Zusage</option>'
                . '<option value="maybe"' . ($myStatus === 'maybe' ? ' selected' : '') . '>? Unentschlossen</option>'
                . '<option value="no"' . ($myStatus === 'no' ? ' selected' : '') . '>✕ Absage</option>'
                . '</select>'
                . '<input type="text" name="note" value="' . $e($myNote) . '" placeholder="Notiz (optional)" maxlength="120" style="padding:5px 8px;border-radius:6px;border:1px solid #cbd5e1;font-size:12px;min-width:150px;">'
                . '<button type="submit" class="mnc-wt-okbtn">Speichern</button>'
                . '</form>';
        }

        $oppMailBox = '';
        if (!empty($war['opponent_email_public']) && filter_var((string)($war['opponent_email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            $oppMailBox = '<details><summary class="mnc-wt-mail-sum">Eine eMail an ' . $e($war['opponent']) . ' senden</summary>'
                . '<form method="post" action="index.php?route=wars&amp;id=' . $warId . '" class="mnc-form" style="margin-top:8px;">'
                . '<input type="hidden" name="war_mail_opp" value="1">'
                . '<div class="mnc-grid-2"><input type="text" name="sender_name" required placeholder="Dein Name" value="' . $e($user['username'] ?? '') . '">'
                . '<input type="email" name="sender_email" required placeholder="Deine E-Mail" value="' . $e($user['email'] ?? '') . '"></div>'
                . '<textarea name="message" rows="3" required placeholder="Nachricht an das Gegner-Team..."></textarea>'
                . '<button type="submit" class="mnc-wt-okbtn">Nachricht senden</button></form></details>';
        }

        $ourFlag = WarTreasuryService::renderFlag((string)($war['our_country'] ?: ($cfg['our_country'] ?? 'DE')), 18);
        $oppFlag = WarTreasuryService::renderFlag((string)($war['opponent_country'] ?? ''), 18);
        $hpUrl = trim((string)($war['opponent_homepage'] ?? ''));
        if ($hpUrl !== '' && !preg_match('#^https?://#i', $hpUrl)) {
            $hpUrl = 'https://' . $hpUrl;
        }
        $typeCombo = trim((string)$war['match_type'] . ((string)($war['match_kind'] ?? '') !== '' ? ' · ' . (string)$war['match_kind'] : ''));

        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-shell">'
            . '<div class="mnc-wt-detail-hero">'
            . '<div class="mnc-wt-detail-top">'
            . '<div>' . ($sqImg !== '' ? '<div style="margin-bottom:6px;">' . WarTreasuryService::renderSquadLogo((string)$war['squad_name'], $sqImg, 54) . '</div>' : '')
            . '<div style="font-size:1.05rem;font-weight:800;">' . $e($clanTag) . '</div>'
            . '<div style="font-size:11.5px;color:#bbf7d0;margin-top:2px;">Squad: ' . $e($war['squad_name']) . '</div></div>'
            . '<div class="mnc-wt-detail-scorebox"><div class="mnc-wt-detail-score">' . $e($scoreMain) . '</div>'
            . '<div style="margin-top:6px;"><span style="display:inline-block;padding:2px 10px;border-radius:999px;background:#228b49;color:#fff;font-size:10.5px;font-weight:800;letter-spacing:.03em;">' . $e($pillText) . '</span></div></div>'
            . '<div>' . ($oppLogoUrl !== '' ? '<div style="margin-bottom:6px;"><img src="' . $e($oppLogoUrl) . '" alt="' . $e($war['opponent']) . '" style="max-width:160px;max-height:48px;border-radius:6px;vertical-align:middle;"></div>' : '')
            . '<div style="font-size:1.05rem;font-weight:800;">' . $e($war['opponent']) . '</div>'
            . '<div style="font-size:11.5px;color:#bbf7d0;margin-top:2px;">' . $e((string)($war['opponent_tag'] ?: $war['opponent'])) . '</div></div>'
            . '</div>'
            . '<div class="mnc-wt-detail-meta">'
            . '<span class="mnc-wt-detail-mpill">' . WarTreasuryService::renderGameIcon((string)$war['game'], $gImg, 15) . ' ' . $e($war['game']) . '</span>'
            . ($typeCombo !== '' ? '<span class="mnc-wt-detail-mpill">' . $e($typeCombo) . '</span>' : '')
            . '<span class="mnc-wt-detail-mpill">' . $e($dateFull) . '</span>'
            . '<span class="mnc-wt-detail-mpill">Maps: ' . max(count($rounds), (int)($war['rounds_planned'] ?? 0)) . '</span>'
            . ((string)($war['location_text'] ?? '') !== '' ? '<span class="mnc-wt-detail-mpill">Location: ' . $e($war['location_text']) . '</span>' : '')
            . '</div></div>'
            . ($roundsHtml !== ''
                ? '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Ergebnis</span><span style="color:#15803d;">' . $e($winnerHead) . '</span></div>'
                  . '<div class="mnc-wt-pbody"><div class="mnc-wt-rounds-grid">' . $roundsHtml . '</div></div></section>'
                : '')
            . '<div class="mnc-wt-grid2">'
            . '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Angaben vom ' . $e($clanTag) . ' Clan</span></div>'
            . '<table class="mnc-wt-kv"><tbody>'
            . '<tr><th>Squad</th><td><strong style="color:#15803d;">' . $e($war['squad_name']) . '</strong></td></tr>'
            . '<tr><th>Intern Fighter</th><td>' . ($fighterChips !== [] ? implode(', ', $fighterChips) : '<span class="mnc-muted">Keine Fighter ausgewählt</span>') . '</td></tr>'
            . '<tr><th>Externe Fighter</th><td>' . (trim((string)($war['external_fighters'] ?? '')) !== '' ? $e($war['external_fighters']) : '<span class="mnc-muted">Keine externen Fighter angegeben</span>') . '</td></tr>'
            . '<tr><th>Geplante Map(s)</th><td>' . (trim((string)$war['maps']) !== '' ? $e($war['maps']) : '<span class="mnc-muted">Keine Map(s) ausgewählt</span>') . '</td></tr>'
            . '<tr><th>Herkunft</th><td>' . ($ourFlag !== '' ? $ourFlag : '<span class="mnc-muted">Keine Angabe</span>') . '</td></tr>'
            . '<tr><th>Zusatzinfo ' . $e($clanTag) . '</th><td>' . (trim((string)($war['our_notes'] ?? '')) !== '' ? nl2br($e($war['our_notes'])) : '<span class="mnc-muted">Keine Infos angegeben</span>') . '</td></tr>'
            . '</tbody></table></section>'
            . '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Info ' . $e($war['opponent']) . '</span></div>'
            . '<table class="mnc-wt-kv"><tbody>'
            . '<tr><th>Team Gegner</th><td><strong>' . $e($war['opponent']) . '</strong></td></tr>'
            . '<tr><th>Team Leader Gegner</th><td>' . (trim((string)($war['opponent_leader'] ?? '')) !== '' ? $e($war['opponent_leader']) : '<span class="mnc-muted">Keine Angabe</span>') . '</td></tr>'
            . '<tr><th>Fighter Gegner</th><td>' . (trim((string)($war['opponent_fighters'] ?? '')) !== '' ? nl2br($e($war['opponent_fighters'])) : '<span class="mnc-muted">Keine Angabe</span>') . '</td></tr>'
            . '<tr><th>Homepage</th><td>' . ($hpUrl !== '' ? '<a href="' . $e($hpUrl) . '" target="_blank" rel="noopener noreferrer">' . $e($hpUrl) . '</a>' : '<span class="mnc-muted">Keine Angabe</span>') . '</td></tr>'
            . '<tr><th>Herkunft</th><td>' . ($oppFlag !== '' ? $oppFlag : '<span class="mnc-muted">Keine Angabe</span>') . '</td></tr>'
            . (!empty($war['opponent_discord_public']) && trim((string)($war['opponent_discord'] ?? '')) !== '' ? '<tr><th>Discord</th><td>' . $e($war['opponent_discord']) . '</td></tr>' : '')
            . ($oppMailBox !== '' ? '<tr><th>Eine eMail versenden</th><td>' . $oppMailBox . '</td></tr>' : '')
            . $extraFieldRows
            . '<tr><th>Zusatzinfo ' . $e($war['opponent']) . '</th><td>' . (trim((string)$war['report']) !== '' ? nl2br($e($war['report'])) : '<span class="mnc-muted">Keine Angabe</span>') . '</td></tr>'
            . '</tbody></table></section>'
            . '</div>'
            . (($st === 'upcoming' || $lineups !== [] || ($user !== null && WarTreasuryService::hasMinRole($app, (string)($cfg['lineup_min_role'] ?? 'member'))))
                ? '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Anmeldung zum War!</span>'
                  . ($user !== null ? '<span style="font-weight:600;font-size:12px;">Dein Nickname <strong>' . $e($user['username']) . '</strong></span>' : '') . '</div>'
                  . '<div class="mnc-wt-pbody">' . $lineupForm
                  . '<div class="mnc-wt-grid3">'
                  . '<div style="padding:10px;border-radius:8px;border:1px solid #cbd5e1;background:var(--mnc-surface,#fff);">'
                  . '<strong style="color:#15803d;font-size:11.5px;text-transform:uppercase;">✓ Zusagen (' . count($luGroups['yes']) . ')</strong><div style="margin-top:5px;font-size:12px;">'
                  . ($luGroups['yes'] !== [] ? implode('', $luGroups['yes']) : '<span class="mnc-muted" style="font-style:italic;">Noch keine Zusagen</span>') . '</div></div>'
                  . '<div style="padding:10px;border-radius:8px;border:1px solid #cbd5e1;background:var(--mnc-surface,#fff);">'
                  . '<strong style="color:#b45309;font-size:11.5px;text-transform:uppercase;">? Unentschlossen (' . count($luGroups['maybe']) . ')</strong><div style="margin-top:5px;font-size:12px;">'
                  . ($luGroups['maybe'] !== [] ? implode('', $luGroups['maybe']) : '<span class="mnc-muted" style="font-style:italic;">Keine Einträge</span>') . '</div></div>'
                  . '<div style="padding:10px;border-radius:8px;border:1px solid #cbd5e1;background:var(--mnc-surface,#fff);">'
                  . '<strong style="color:#dc2626;font-size:11.5px;text-transform:uppercase;">✕ Absagen (' . count($luGroups['no']) . ')</strong><div style="margin-top:5px;font-size:12px;">'
                  . ($luGroups['no'] !== [] ? implode('', $luGroups['no']) : '<span class="mnc-muted" style="font-style:italic;">Keine Absagen</span>') . '</div></div>'
                  . '</div></div></section>'
                : '')
            . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">'
            . '<a class="mnc-wt-btn-light" href="index.php?route=wars">&larr; Zurück zur War-Übersicht</a>'
            . '<span style="font-size:12.5px;color:var(--mnc-muted,#475569);">Gesamt: <strong style="color:' . ($st === 'win' ? '#15803d' : ($st === 'loss' ? '#dc2626' : '#b45309')) . ';">' . $e($footOutcome) . '</strong></span>'
            . '</div></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => $clanTag . ' vs. ' . (string)$war['opponent'] . ' – Clanwar',
            'content' => $html,
        ]));
    }

    // =========================================================================
    // 2. WAR-STATISTIK (?route=war-stats) – 1:1 nach Screenshot
    // =========================================================================

    public static function renderStats(Request $request, App $app): Response
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        if (empty($cfg['stats_enabled'])) {
            return $app->renderError(403, 'Statistik deaktiviert', 'Die War-Statistik ist deaktiviert.');
        }
        if (!WarTreasuryService::hasMinRole($app, (string)($cfg['stats_min_role'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung für die War-Statistik.');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $clanTag = trim((string)($cfg['clan_tag'] ?? 'Clan')) ?: 'Clan';
        $st = WarTreasuryService::computeClanStats($db);

        $totR = max(1, (int)$st['total_rounds']);
        $wPct = round(((int)$st['round_wins'] / $totR) * 100, 2);
        $dPct = round(((int)$st['round_draws'] / $totR) * 100, 2);
        $lPct = round(((int)$st['round_losses'] / $totR) * 100, 2);

        $ptsDenom = max(1, (int)$st['pts_win_sum'] + (int)$st['pts_draw_sum'] + (int)$st['pts_loss_sum']);
        $pwPct = round(((int)$st['pts_win_sum'] / $ptsDenom) * 100, 2);
        $pdPct = round(((int)$st['pts_draw_sum'] / $ptsDenom) * 100, 2);
        $plPct = round(((int)$st['pts_loss_sum'] / $ptsDenom) * 100, 2);

        $finDenom = max(1, (int)$st['finished_wars']);
        $totWars = max(1, (int)$st['total_wars']);

        $barRow = static fn(string $label, string $sub, float $pct, string $barCls, string $pillCls, string $lblColor = ''): string =>
            '<div class="mnc-wt-statrow">'
            . '<div class="mnc-wt-stathead"><span' . ($lblColor !== '' ? ' style="color:' . $lblColor . ';"' : '') . '>' . $label . ' <small class="mnc-muted" style="font-weight:500;">' . $sub . '</small></span>'
            . '<span class="mnc-wt-pctpill ' . $pillCls . '">' . number_format($pct, 2, ',', '.') . '%</span></div>'
            . '<div class="mnc-wt-barwrap"><div class="' . $barCls . '" style="width:' . min(100, $pct) . '%;"></div></div>'
            . '</div>';

        $renderBreakdown = static function (string $title, array $map, int $denom) use ($e, $barRow): string {
            $body = '';
            foreach ($map as $lbl => $cnt) {
                $pct = round(((int)$cnt / max(1, $denom)) * 100, 2);
                $body .= $barRow($e($lbl), '(' . (int)$cnt . '/' . $denom . ')', $pct, 'mnc-wt-barseg-info', 'is-ok');
            }
            if ($body === '') {
                $body = '<p class="mnc-muted" style="margin:0;">Noch keine Daten vorhanden.</p>';
            }
            return '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>' . $e($title) . '</span></div>'
                . '<div class="mnc-wt-pbody">' . $body . '</div></section>';
        };

        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-card">'
            . '<div class="mnc-wt-hero">'
            . '<div><div class="mnc-wt-kicker">' . $e(mb_strtoupper($clanTag)) . ' &middot; CLANWAR-AUSWERTUNG</div>'
            . '<h1>STATISTIK VON ' . $e($clanTag) . ' Clan</h1></div>'
            . '<div class="mnc-wt-hero-act">'
            . '<a class="mnc-wt-hbtn" href="index.php?route=wars">&larr; Clanwars</a>'
            . (!empty($cfg['fightus_enabled']) ? '<a class="mnc-wt-hbtn is-primary" href="index.php?route=war-fightus">FightUs anfragen</a>' : '')
            . '</div></div>'
            . '<div class="mnc-wt-band"><div class="mnc-wt-kpis">'
            . '<div class="mnc-wt-kpi"><div class="mnc-wt-kpiv">' . (int)$st['total_wars'] . '</div><div class="mnc-wt-kpil">Wars gesamt</div></div>'
            . '<div class="mnc-wt-kpi is-ok"><div class="mnc-wt-kpiv">' . (int)$st['round_wins'] . '</div><div class="mnc-wt-kpil">Runden gewonnen</div></div>'
            . '<div class="mnc-wt-kpi is-warn"><div class="mnc-wt-kpiv">' . (int)$st['round_draws'] . '</div><div class="mnc-wt-kpil">Unentschieden</div></div>'
            . '<div class="mnc-wt-kpi is-err"><div class="mnc-wt-kpiv">' . (int)$st['round_losses'] . '</div><div class="mnc-wt-kpil">Runden verloren</div></div>'
            . '<div class="mnc-wt-kpi is-ok"><div class="mnc-wt-kpiv">' . (int)$st['round_win_rate'] . '%</div><div class="mnc-wt-kpil">Siegquote</div></div>'
            . '</div></div>'
            . '<div class="mnc-wt-body">'
            . '<div class="mnc-wt-grid2">'
            . '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Wars</span></div><div class="mnc-wt-pbody">'
            . $barRow('Won Games', '(' . (int)$st['round_wins'] . '/' . (int)$st['total_rounds'] . ')', $wPct, 'mnc-wt-barseg-win', 'is-ok', '#15803d')
            . $barRow('Draw Games', '(' . (int)$st['round_draws'] . '/' . (int)$st['total_rounds'] . ')', $dPct, 'mnc-wt-barseg-draw', 'is-warn', '#b45309')
            . $barRow('Lost Games', '(' . (int)$st['round_losses'] . '/' . (int)$st['total_rounds'] . ')', $lPct, 'mnc-wt-barseg-loss', 'is-err', '#dc2626')
            . '</div></section>'
            . '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Punkte</span></div><div class="mnc-wt-pbody">'
            . $barRow('Punkte Won', '(' . (int)$st['pts_win_sum'] . '/' . $ptsDenom . ')', $pwPct, 'mnc-wt-barseg-win', 'is-ok', '#15803d')
            . $barRow('Punkte Draws', '(' . (int)$st['pts_draw_sum'] . '/' . $ptsDenom . ')', $pdPct, 'mnc-wt-barseg-draw', 'is-warn', '#b45309')
            . $barRow('Punkte Lost', '(' . (int)$st['pts_loss_sum'] . '/' . $ptsDenom . ')', $plPct, 'mnc-wt-barseg-loss', 'is-err', '#dc2626')
            . '</div></section>'
            . '</div>'
            . '<div class="mnc-wt-grid2">'
            . '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Kennzahlen &amp; Bestände</span></div><table class="mnc-wt-kv"><tbody>'
            . '<tr><th>Wars</th><td style="text-align:right;font-weight:800;">' . (int)$st['total_wars'] . '</td></tr>'
            . '<tr><th>Runden gesamt</th><td style="text-align:right;font-weight:800;">' . (int)$st['total_rounds'] . '</td></tr>'
            . '<tr><th>Wars erledigt</th><td style="text-align:right;font-weight:800;">' . (int)$st['finished_wars'] . '</td></tr>'
            . '<tr><th>Eigene Punkte</th><td style="text-align:right;font-weight:800;">' . (int)$st['pts_us'] . '</td></tr>'
            . '<tr><th>Punkte Gegner</th><td style="text-align:right;font-weight:800;">' . (int)$st['pts_them'] . '</td></tr>'
            . '<tr><th>Won</th><td style="text-align:right;font-weight:800;">' . (int)$st['round_wins'] . '</td></tr>'
            . '<tr><th>Draw</th><td style="text-align:right;font-weight:800;">' . (int)$st['round_draws'] . '</td></tr>'
            . '<tr><th>Lost</th><td style="text-align:right;font-weight:800;">' . (int)$st['round_losses'] . '</td></tr>'
            . '<tr><th>Anzahl Games</th><td style="text-align:right;font-weight:800;">' . (int)$st['games_count'] . '</td></tr>'
            . '<tr><th>Anzahl Squads</th><td style="text-align:right;font-weight:800;">' . (int)$st['squads_count'] . '</td></tr>'
            . '<tr><th>Anzahl Matchtyp</th><td style="text-align:right;font-weight:800;">' . (int)$st['matches_count'] . '</td></tr>'
            . '<tr><th>Anzahl Typ (Bsp. 1vs1)</th><td style="text-align:right;font-weight:800;">' . (int)$st['types_count'] . '</td></tr>'
            . '<tr><th>Anzahl Location</th><td style="text-align:right;font-weight:800;">' . (int)$st['locations_count'] . '</td></tr>'
            . '<tr><th>Maps im Pool</th><td style="text-align:right;font-weight:800;">' . (int)$st['maps_pool_count'] . '</td></tr>'
            . '<tr><th>Screenshots</th><td style="text-align:right;font-weight:800;">' . (int)$st['screens_count'] . '</td></tr>'
            . '</tbody></table></section>'
            . '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Durchschnitt</span></div><table class="mnc-wt-kv"><tbody>'
            . '<tr><th>Punkte Won gesamt</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['pts_us']) / $finDenom, 2, ',', '.') . ' pro War</td></tr>'
            . '<tr><th>Punkte Lost gesamt</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['pts_them']) / $finDenom, 2, ',', '.') . ' pro War</td></tr>'
            . '<tr><th>Runden</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['total_rounds']) / $finDenom, 2, ',', '.') . ' pro Game</td></tr>'
            . '<tr><th>Gesamtpunkte</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['pts_total']) / $finDenom, 2, ',', '.') . ' pro Game</td></tr>'
            . '<tr><th>Punkte gesamt</th><td style="text-align:right;font-weight:800;">' . number_format((int)$st['pts_total'], 2, ',', '.') . '</td></tr>'
            . '<tr><th>Punkte Won Game</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['pts_win_sum']) / $finDenom, 2, ',', '.') . ' pro War</td></tr>'
            . '<tr><th>Punkte Lost Game</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['pts_loss_sum']) / $finDenom, 2, ',', '.') . ' pro War</td></tr>'
            . '<tr><th>Punkte Draw Game</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['pts_draw_sum']) / $finDenom, 2, ',', '.') . ' pro War</td></tr>'
            . '<tr><th>Screenshots</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format(((int)$st['screens_count']) / $finDenom, 2, ',', '.') . ' pro Runde</td></tr>'
            . '<tr><th>War Zusagen</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format((float)$st['lineup_yes_avg'], 2, ',', '.') . '</td></tr>'
            . '<tr><th>War unsicher</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format((float)$st['lineup_maybe_avg'], 2, ',', '.') . '</td></tr>'
            . '<tr><th>War Absagen</th><td style="text-align:right;font-weight:800;">&Oslash; ' . number_format((float)$st['lineup_no_avg'], 2, ',', '.') . '</td></tr>'
            . '</tbody></table></section>'
            . '</div>'
            . '<div class="mnc-wt-grid2">'
            . $renderBreakdown('Typen', (array)$st['by_type'], $totWars)
            . $renderBreakdown('Squads', (array)$st['by_squad'], $totWars)
            . $renderBreakdown('Match', (array)$st['by_match_kind'], $totWars)
            . $renderBreakdown('Games', (array)$st['by_game'], $totWars)
            . '</div>'
            . $renderBreakdown('Location', (array)$st['by_location'], $totWars)
            . '<div><a class="mnc-wt-btn-light" href="index.php?route=wars">&larr; Zurück zur War-Übersicht</a></div>'
            . '</div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'War-Statistik', 'content' => $html]));
    }

    // =========================================================================
    // 3. FIGHT US – HERAUSFORDERUNG (?route=war-fightus) – 1:1 nach Screenshot
    // =========================================================================

    public static function renderFightUs(Request $request, App $app): Response
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        if (empty($cfg['fightus_enabled'])) {
            return $app->renderError(403, 'FightUs deaktiviert', 'Das FightUs-Formular ist derzeit deaktiviert.');
        }
        if (!WarTreasuryService::hasMinRole($app, (string)($cfg['fightus_min_role'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung für FightUs-Anfragen.');
        }

        $games = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_games') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
        $squads = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_squads') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_matches') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
        $types = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_types') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');
        $locations = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_locations') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');
        $customFields = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_fields') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');

        if ($request->isPost()) {
            $oppName = trim($request->postString('opponent'));
            $leader  = trim($request->postString('opponent_leader'));
            $email   = trim($request->postString('opponent_email'));
            $gameVal = trim($request->postString('game'));
            $matchKind = trim($request->postString('match_kind'));
            $playType = trim($request->postString('match_type'));
            $matchAtRaw = trim($request->postString('match_at'));
            $dateStr = trim($request->postString('match_date'));
            $timeStr = trim($request->postString('match_time', '20:00'));

            $errors = [];
            if ($oppName === '') {
                $errors[] = 'Bitte Team-/Clannamen angeben.';
            }
            if ($leader === '') {
                $errors[] = 'Bitte deinen Namen angeben.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Bitte eine gültige E-Mail-Adresse angeben.';
            }
            if ($gameVal === '') {
                $errors[] = 'Bitte ein Spiel auswählen.';
            }
            if (!empty($cfg['fightus_captcha']) && $app->auth()->user() === null) {
                if (!$app->captcha()->verify($request)) {
                    $errors[] = 'Der Sicherheits-Code (Captcha) war nicht korrekt.';
                }
            }

            $extraVals = [];
            foreach ($customFields as $cf) {
                $val = trim($request->postString('cf_' . (int)$cf['id']));
                if (!empty($cf['is_required']) && $val === '') {
                    $errors[] = 'Bitte Pflichtfeld „' . (string)$cf['name'] . '“ ausfüllen.';
                }
                if ($val !== '') {
                    $extraVals[(string)$cf['name']] = mb_substr($val, 0, 200);
                }
            }

            if ($errors !== []) {
                Session::flash('error', implode(' ', $errors));
                return Response::redirect('index.php?route=war-fightus');
            }

            $matchAt = $matchAtRaw !== ''
                ? (strtotime($matchAtRaw) ?: (time() + 86400 * 2))
                : (strtotime($dateStr . ' ' . $timeStr) ?: (time() + 86400 * 2));
            $squadName = trim($request->postString('squad_name')) ?: ($squads[0]['name'] ?? 'Main Squad');
            $user = $app->auth()->user();

            $oppLogo = trim($request->postString('opponent_logo_url'));
            $logoFile = $request->file('opponent_logo_file');
            if ($logoFile !== null && !empty($logoFile['tmp_name'])) {
                $up = WarTreasuryService::handleImageUpload($logoFile, 'images', 'opp_banner');
                if ($up['ok']) {
                    $oppLogo = $up['file'];
                }
            }
            $oppHp = trim($request->postString('opponent_homepage'));
            $oppHp = preg_replace('#^https?://#i', '', $oppHp) ?? $oppHp;

            $db->insert('plug_wars', [
                'squad_name'              => mb_substr($squadName, 0, 80),
                'opponent'                => mb_substr($oppName, 0, 120),
                'opponent_tag'            => mb_substr(trim($request->postString('opponent_tag', $oppName)), 0, 64),
                'opponent_leader'         => mb_substr($leader, 0, 80),
                'opponent_email'          => mb_substr($email, 0, 160),
                'opponent_email_public'   => $request->postInt('opponent_email_public', 0) ? 1 : 0,
                'opponent_discord'        => mb_substr(trim($request->postString('opponent_discord')), 0, 80),
                'opponent_discord_public' => $request->postInt('opponent_discord_public', 0) ? 1 : 0,
                'opponent_homepage'       => mb_substr($oppHp, 0, 200),
                'opponent_country'        => mb_substr(trim($request->postString('opponent_country')), 0, 16),
                'our_country'             => (string)($cfg['our_country'] ?? 'DE'),
                'opponent_fighters'       => mb_substr(trim($request->postString('opponent_fighters')), 0, 255),
                'opponent_logo'           => mb_substr($oppLogo, 0, 200),
                'game'                    => mb_substr($gameVal, 0, 80),
                'match_kind'              => mb_substr($matchKind ?: 'Funwar', 0, 64),
                'match_type'              => mb_substr($playType ?: 'SD', 0, 48),
                'location_text'           => mb_substr(trim($request->postString('location_text')), 0, 160),
                'maps'                    => mb_substr(trim($request->postString('maps')), 0, 255),
                'rounds_planned'          => max(1, min(20, $request->postInt('rounds_planned', 2))),
                'match_at'                => $matchAt,
                'status'                  => 'upcoming',
                'state'                   => 'pending',
                'report'                  => mb_substr(trim($request->postString('report')), 0, 2000),
                'extra_fields_json'       => json_encode($extraVals, JSON_UNESCAPED_UNICODE) ?: '{}',
                'created_by_id'           => (int)($user['id'] ?? 0),
                'created_by_nick'         => (string)($user['username'] ?? $leader),
                'created_at'              => time(),
                'updated_at'              => time(),
            ]);

            $summary = "Team: {$oppName}\nKontakt: {$leader} ({$email})\nSpiel: {$gameVal} ({$playType} / {$matchKind})\nTermin: " . date('d.m.Y H:i', $matchAt);
            WarTreasuryService::notifyAdmins($app, $cfg, 'notify_war_emails', 'notify_war_pm_ids', 'Neue FightUs-Herausforderung: ' . $oppName, $summary);
            if ($request->postInt('send_copy', 0) === 1) {
                try {
                    $app->mailer()->send($email, 'Kopie deiner FightUs-Herausforderung', $summary);
                } catch (\Throwable) {
                    // Ignorieren
                }
            }

            Session::flash('success', 'Deine FightUs-Herausforderung wurde eingereicht! Ein War-Organisator meldet sich in Kürze.');
            return Response::redirect('index.php?route=wars');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $user = $app->auth()->user();
        $clanTag = trim((string)($cfg['clan_tag'] ?? 'mNG |')) ?: 'mNG |';

        $optHtml = static function (array $rows, string $col, string $empty) use ($e): string {
            $out = '<option value="">' . $e($empty) . '</option>';
            foreach ($rows as $r) {
                $out .= '<option value="' . $e($r[$col]) . '">' . $e($r[$col]) . '</option>';
            }
            return $out;
        };

        $locOpts = '<option value="">keine Location auswählen</option>';
        foreach ($locations as $lc) {
            $lbl = trim($lc['game_name'] . ' : ' . $lc['server_ip'] . ($lc['server_port'] !== '' ? ':' . $lc['server_port'] : ''));
            $locOpts .= '<option value="' . $e($lbl) . '">' . $e($lbl) . '</option>';
        }
        foreach (['Nach Absprache', 'Unser Server', 'Server Gegner'] as $stdL) {
            $locOpts .= '<option value="' . $e($stdL) . '">' . $e($stdL) . '</option>';
        }

        $countryOpts = '<option value="">Keine Angabe</option>';
        foreach (WarTreasuryService::countryList() as $cc => $cl) {
            $countryOpts .= '<option value="' . $e($cc) . '">' . $e($cl) . '</option>';
        }

        $customHtml = '';
        foreach ($customFields as $cf) {
            $fid = 'cf_' . (int)$cf['id'];
            $req = !empty($cf['is_required']) ? ' required' : '';
            $star = !empty($cf['is_required']) ? '<span class="mnc-wt-req">*</span>' : '';
            $opts = json_decode((string)($cf['options_json'] ?? '[]'), true);
            if ((string)$cf['field_type'] === 'select' && is_array($opts) && $opts !== []) {
                $sel = '<option value="">Keine Auswahl</option>';
                foreach ($opts as $ov) {
                    $sel .= '<option value="' . $e($ov) . '">' . $e($ov) . '</option>';
                }
                $customHtml .= '<tr><td>' . $e($cf['name']) . $star . '</td><td><select name="' . $fid . '" style="width:auto;min-width:160px;"' . $req . '>' . $sel . '</select></td></tr>';
            } else {
                $customHtml .= '<tr><td>' . $e($cf['name']) . $star . '</td><td><input type="text" name="' . $fid . '" maxlength="200"' . $req . '></td></tr>';
            }
        }

        $captchaRow = (!empty($cfg['fightus_captcha']) && $user === null)
            ? '<tr><td>Sicherheitsprüfung<span class="mnc-wt-req">*</span></td><td>' . $app->captcha()->renderWidget() . '</td></tr>'
            : '';

        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-card">'
            . '<div class="mnc-wt-hero">'
            . '<div><div class="mnc-wt-kicker">CLANWARS &middot; HERAUSFORDERUNG</div>'
            . '<h1>Fordere uns zum Fight heraus!!</h1></div>'
            . '<div class="mnc-wt-hero-act">'
            . '<a class="mnc-wt-hbtn" href="index.php?route=wars">Clanwars</a>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=war-squads">Squads</a>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=war-joinus">Join us</a>'
            . '</div></div>'
            . '<div class="mnc-wt-body">'
            . '<div style="text-align:center;font-size:12px;font-weight:700;color:var(--mnc-text,#1e293b);line-height:1.6;">'
            . 'Aus Sicherheitsgründen werden deine Daten als Mail mit versendet!!!!<br>'
            . 'Bitte die mit <span class="mnc-wt-req">*</span> markierten Felder ausfüllen!!</div>'
            . '<form method="post" action="index.php?route=war-fightus" enctype="multipart/form-data">'
            . '<div class="mnc-wt-panel"><table class="mnc-wt-ftbl"><tbody>'
            . '<tr class="mnc-wt-fsec"><td colspan="2">Game Infos</td></tr>'
            . '<tr><td>Spiele<span class="mnc-wt-req">*</span> <a href="index.php?route=war-maps" style="color:#15803d;font-weight:600;text-decoration:none;">anschauen</a></td><td><select name="game" required>' . $optHtml($games, 'name', 'kein Spiel auswählen') . '</select></td></tr>'
            . '<tr><td>Matchtyp<span class="mnc-wt-req">*</span> <a href="index.php?route=war-stats" style="color:#15803d;font-weight:600;text-decoration:none;">anschauen</a></td><td><select name="match_kind" required>' . $optHtml($matches, 'name', 'kein Match auswählen') . '</select></td></tr>'
            . '<tr><td>Typ<span class="mnc-wt-req">*</span> <a href="index.php?route=war-stats" style="color:#15803d;font-weight:600;text-decoration:none;">anschauen</a></td><td><select name="match_type" required>' . $optHtml($types, 'name', 'kein Typ auswählen') . '</select></td></tr>'
            . '<tr><td>Location<span class="mnc-wt-req">*</span> <a href="index.php?route=servers" style="color:#15803d;font-weight:600;text-decoration:none;">anschauen</a></td><td><select name="location_text" required>' . $locOpts . '</select></td></tr>'
            . '<tr><td>Squad herausfordern: <a href="index.php?route=war-squads" style="color:#15803d;font-weight:600;text-decoration:none;">anschauen</a></td>'
            . '<td><select name="squad_name">' . $optHtml($squads, 'name', 'kein Squad auswählen') . '</select></td></tr>'
            . '<tr><td>Herkunft</td><td><select name="opponent_country" style="width:auto;min-width:190px;">' . $countryOpts . '</select></td></tr>'
            . '<tr><td>Wie viele Maps?</td><td><input type="number" name="rounds_planned" value="0" min="0" max="20" style="width:84px;"></td></tr>'
            . '<tr class="mnc-wt-fsec"><td colspan="2">Kontakt</td></tr>'
            . '<tr><td>Dein Name<span class="mnc-wt-req">*</span></td><td><input type="text" name="opponent_leader" required maxlength="80" value="' . $e($user['username'] ?? '') . '"></td></tr>'
            . '<tr><td>Deine eMail<span class="mnc-wt-req">*</span></td><td><input type="email" name="opponent_email" required maxlength="160" value="' . $e($user['email'] ?? '') . '"></td></tr>'
            . '<tr><td>Ein Link für eMail versenden anzeigen?<span class="mnc-wt-fdesc">Deine eMail wird nicht angezeigt(Spamschutz).</span></td><td><input type="checkbox" name="opponent_email_public" value="1"></td></tr>'
            . '<tr><td>Homepage (ohne http:// eintragen)</td><td><input type="text" name="opponent_homepage" maxlength="200"></td></tr>'
            . '<tr><td>Discord</td><td><input type="text" name="opponent_discord" maxlength="80" placeholder="Discord-Name oder https://discord.gg/..." style="max-width:260px;"></td></tr>'
            . '<tr><td>Discord in der Warübersicht anzeigen?</td><td><input type="checkbox" name="opponent_discord_public" value="1"></td></tr>'
            . $customHtml
            . '<tr class="mnc-wt-fsec"><td colspan="2">Event</td></tr>'
            . '<tr><td>Datum<span class="mnc-wt-req">*</span> / Zeit<span class="mnc-wt-req">*</span></td><td><input type="datetime-local" name="match_at" required style="width:auto;min-width:210px;"></td></tr>'
            . '<tr><td>Teamname<span class="mnc-wt-req">*</span></td><td><input type="text" name="opponent" required maxlength="120"></td></tr>'
            . '<tr><td>Eurer Clantag (Bsp. ' . $e($clanTag) . ')<span class="mnc-wt-req">*</span></td><td><input type="text" name="opponent_tag" required maxlength="64"></td></tr>'
            . '<tr><td>Team<span class="mnc-wt-fdesc">Bitte die Nickname`s untereinander eingeben.</span></td><td><textarea name="opponent_fighters" rows="3"></textarea></td></tr>'
            . '<tr class="mnc-wt-fsec"><td colspan="2">Info Fight</td></tr>'
            . '<tr><td>Map(s) <a href="index.php?route=war-maps" style="color:#15803d;font-weight:700;text-decoration:none;">Maps ansehen</a><span class="mnc-wt-fdesc">Bitte die Map`s untereinander eingeben.</span></td><td><textarea name="maps" rows="3"></textarea></td></tr>'
            . '<tr><td>Zusatzinfo</td><td><textarea name="report" rows="3" maxlength="2000"></textarea></td></tr>'
            . '<tr><td>Pfad zum Banner</td><td><input type="text" name="opponent_logo_url" maxlength="200"></td></tr>'
            . '<tr><td>Entlasten Sie unseren Server und laden den Banner bei uns hoch.</td><td><input type="file" name="opponent_logo_file" accept="image/*"></td></tr>'
            . '<tr><td>eMail</td><td><label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" name="send_copy" value="1"> Möchtest du eine Kopie per eMail erhalten?</label></td></tr>'
            . $captchaRow
            . '</tbody></table>'
            . '<div class="mnc-wt-fbar">'
            . '<button type="submit" class="mnc-wt-btn-green">Herausforderung</button>'
            . '<a class="mnc-wt-btn-light" href="index.php?route=wars">abbrechen</a>'
            . '</div></div></form></div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'FightUs – Herausforderung', 'content' => $html]));
    }

    // =========================================================================
    // 4. JOIN US – CLAN-BEWERBUNG (?route=war-joinus) – 1:1 nach Screenshot
    // =========================================================================

    public static function renderJoinUs(Request $request, App $app): Response
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        if (empty($cfg['joinus_enabled'])) {
            return $app->renderError(403, 'JoinUs deaktiviert', 'Clan-Bewerbungen sind derzeit geschlossen.');
        }
        if (!WarTreasuryService::hasMinRole($app, (string)($cfg['joinus_min_role'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung für Clan-Bewerbungen.');
        }

        $joinFields = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_join_fields') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');

        if ($request->isPost()) {
            $first = trim($request->postString('first_name'));
            $last  = trim($request->postString('last_name'));
            $gender = in_array($request->postString('gender', 'm'), ['m', 'w', 'd'], true) ? $request->postString('gender', 'm') : 'm';
            $bday  = trim($request->postString('birthday'));
            $nick  = trim($request->postString('nickname'));
            $email = trim($request->postString('email'));
            $discord = trim($request->postString('discord'));
            $sendCopy = $request->postInt('send_copy', 0) === 1;

            $errors = [];
            if ($first === '' || $last === '' || $nick === '') {
                $errors[] = 'Bitte Vorname, Nachname und Nickname ausfüllen.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Bitte eine gültige E-Mail-Adresse angeben.';
            }
            if ($bday === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bday)) {
                $errors[] = 'Bitte ein gültiges Geburtsdatum wählen.';
            } elseif (!empty($cfg['joinus_min_age_on'])) {
                $minAge = max(12, (int)($cfg['joinus_min_age'] ?? 16));
                $bdTs = strtotime($bday);
                $cutoff = strtotime("-{$minAge} years");
                if ($bdTs === false || $cutoff === false || $bdTs > $cutoff) {
                    $errors[] = "Du musst mindestens {$minAge} Jahre alt sein, um dich zu bewerben.";
                }
            }
            if ($app->auth()->user() === null && !$app->captcha()->verify($request)) {
                $errors[] = 'Der Sicherheits-Code (Captcha) war nicht korrekt.';
            }

            $answers = ['_copy' => $sendCopy ? 1 : 0];
            foreach ($joinFields as $jf) {
                $ans = trim($request->postString('jf_' . (int)$jf['id']));
                if (!empty($jf['is_required']) && $ans === '') {
                    $errors[] = 'Bitte Pflichtfrage „' . (string)$jf['question'] . '“ beantworten.';
                }
                if ($ans !== '') {
                    $answers[(string)$jf['question']] = mb_substr($ans, 0, 1000);
                }
            }

            if ($errors !== []) {
                Session::flash('error', implode(' ', $errors));
                return Response::redirect('index.php?route=war-joinus');
            }

            $user = $app->auth()->user();
            $db->insert('plug_war_applications', [
                'first_name'   => mb_substr($first, 0, 80),
                'last_name'    => mb_substr($last, 0, 80),
                'gender'       => $gender,
                'birthday'     => $bday,
                'nickname'     => mb_substr($nick, 0, 80),
                'email'        => mb_substr($email, 0, 160),
                'discord'      => mb_substr($discord, 0, 80),
                'user_id'      => (int)($user['id'] ?? 0),
                'answers_json' => json_encode($answers, JSON_UNESCAPED_UNICODE) ?: '{}',
                'status'       => 'new',
                'reply_text'   => '',
                'ip_hash'      => hash('sha256', $request->clientIp()),
                'created_at'   => time(),
                'replied_at'   => 0,
            ]);

            $summary = "Neue JoinUs-Bewerbung:\nName: {$first} {$last}\nNickname: {$nick}\nGeburtsdatum: {$bday}\nE-Mail: {$email}\nDiscord: {$discord}";
            foreach ($answers as $q => $a) {
                if ($q === '_copy') {
                    continue;
                }
                $summary .= "\n{$q}: {$a}";
            }
            WarTreasuryService::notifyAdmins($app, $cfg, 'notify_join_emails', 'notify_join_pm_ids', 'Neue Clan-Bewerbung: ' . $nick, $summary);
            if ($sendCopy) {
                try {
                    $app->mailer()->send($email, 'Kopie deiner Clan-Bewerbung', $summary);
                } catch (\Throwable) {
                    // Ignorieren
                }
            }

            Session::flash('success', 'Vielen Dank für deine Bewerbung! Unser Clan-Team prüft deine Anfrage zeitnah.');
            return Response::redirect('index.php?route=war-joinus');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $user = $app->auth()->user();
        $minAgeHint = !empty($cfg['joinus_min_age_on'])
            ? '<span class="mnc-wt-fdesc">Du musst mindestens ' . (int)($cfg['joinus_min_age'] ?? 16) . ' Jahr alt sein.</span>'
            : '';

        $jfRows = '';
        foreach ($joinFields as $jf) {
            $fid = 'jf_' . (int)$jf['id'];
            $req = !empty($jf['is_required']) ? ' required' : '';
            $star = !empty($jf['is_required']) ? '<span class="mnc-wt-req">*</span>' : '';
            $desc = trim((string)$jf['description']) !== '' ? '<span class="mnc-wt-fdesc">' . $e($jf['description']) . '</span>' : '';
            $ctrl = !empty($jf['is_textarea'])
                ? '<textarea name="' . $fid . '" rows="3"' . $req . '></textarea>'
                : '<input type="text" name="' . $fid . '" maxlength="255"' . $req . '>';
            $jfRows .= '<tr><td>' . $e($jf['question']) . $star . $desc . '</td><td>' . $ctrl . '</td></tr>';
        }
        $captchaRow = $user === null
            ? '<tr><td>Sicherheitsprüfung<span class="mnc-wt-req">*</span></td><td>' . $app->captcha()->renderWidget() . '</td></tr>'
            : '';

        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-card">'
            . '<div class="mnc-wt-hero">'
            . '<div><div class="mnc-wt-kicker">CLAN &middot; BEWERBUNG</div>'
            . '<h1>Join us Anfrage!!</h1></div>'
            . '<div class="mnc-wt-hero-act">'
            . '<a class="mnc-wt-hbtn" href="index.php?route=squads">Memberliste</a>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=war-squads">Squads</a>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=war-fightus">Fight us</a>'
            . '</div></div>'
            . '<div class="mnc-wt-body">'
            . '<div style="text-align:center;font-size:12px;font-weight:700;color:var(--mnc-text,#1e293b);line-height:1.6;">'
            . 'Aus Sicherheitsgründen werden deine Daten als Mail mit versendet!!!!<br>'
            . 'Bitte die mit <span class="mnc-wt-req">*</span> markierten Felder ausfüllen!!</div>'
            . '<form method="post" action="index.php?route=war-joinus">'
            . '<div class="mnc-wt-panel"><table class="mnc-wt-ftbl"><tbody>'
            . '<tr class="mnc-wt-fsec"><td colspan="2">Deine Daten</td></tr>'
            . '<tr><td>Dein Vorname<span class="mnc-wt-req">*</span></td><td><input type="text" name="first_name" required maxlength="80"></td></tr>'
            . '<tr><td>Dein Nachname<span class="mnc-wt-req">*</span></td><td><input type="text" name="last_name" required maxlength="80"></td></tr>'
            . '<tr><td>Geschlecht<span class="mnc-wt-req">*</span></td><td><div style="display:flex;gap:16px;align-items:center;">'
            . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="radio" name="gender" value="m" checked> männlich</label>'
            . '<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="radio" name="gender" value="w"> weiblich</label>'
            . '</div></td></tr>'
            . '<tr><td>Dein Geburtsdatum<span class="mnc-wt-req">*</span>' . $minAgeHint . '</td><td><input type="date" name="birthday" required style="width:auto;min-width:170px;"></td></tr>'
            . '<tr><td>Dein Nickname<span class="mnc-wt-req">*</span></td><td><input type="text" name="nickname" required maxlength="80" value="' . $e($user['username'] ?? '') . '"></td></tr>'
            . '<tr><td>Deine eMail<span class="mnc-wt-req">*</span></td><td><input type="email" name="email" required maxlength="160" value="' . $e($user['email'] ?? '') . '"></td></tr>'
            . '<tr><td>Dein Discord</td><td><input type="text" name="discord" maxlength="80" placeholder="Discord-Name oder https://discord.gg/..." value="' . $e($user['discord'] ?? '') . '"></td></tr>'
            . $jfRows
            . '<tr><td>eMail Kopie</td><td><label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" name="send_copy" value="1"> Möchtest du eine Kopie per eMail erhalten?</label></td></tr>'
            . $captchaRow
            . '</tbody></table>'
            . '<div class="mnc-wt-fbar">'
            . '<button type="submit" class="mnc-wt-btn-green">bewerben</button>'
            . '<a class="mnc-wt-btn-light" href="index.php?route=wars">abbrechen</a>'
            . '</div></div></form></div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Join us – Clan-Bewerbung', 'content' => $html]));
    }

    // =========================================================================
    // 5. MAPS – KARTENPOOL (?route=war-maps) – 1:1 nach Screenshot
    // =========================================================================

    public static function renderMaps(Request $request, App $app): Response
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        if (empty($cfg['maps_enabled'])) {
            return $app->renderError(403, 'Maps deaktiviert', 'Der Kartenpool ist derzeit deaktiviert.');
        }
        if (!WarTreasuryService::hasMinRole($app, (string)($cfg['maps_min_role'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung für den Kartenpool.');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $mTbl = $db->table('plug_war_maps');
        $gTbl = $db->table('plug_war_games');

        $gameFilter = $request->getInt('game_id', 0);
        $games = $db->fetchAll("SELECT id, name FROM {$gTbl} WHERE is_active = 1 ORDER BY sorting ASC, id ASC");
        $countsByGame = [];
        foreach ($db->fetchAll("SELECT game_id, COUNT(*) AS c FROM {$mTbl} WHERE is_active = 1 GROUP BY game_id") as $cr) {
            $countsByGame[(int)$cr['game_id']] = (int)$cr['c'];
        }
        $totalAll = (int)($db->fetchValue("SELECT COUNT(*) FROM {$mTbl} WHERE is_active = 1") ?? 0);

        $where = 'is_active = 1';
        $params = [];
        if ($gameFilter > 0) {
            $where .= ' AND game_id = ?';
            $params[] = $gameFilter;
        }
        $totalFiltered = (int)($db->fetchValue("SELECT COUNT(*) FROM {$mTbl} WHERE {$where}", $params) ?? 0);
        $perPage = max(6, min(40, (int)($cfg['maps_per_page'] ?? 10)));
        $page = max(1, $request->getInt('page', 1));
        $offset = ($page - 1) * $perPage;

        $maps = $db->fetchAll(
            "SELECT * FROM {$mTbl} WHERE {$where} ORDER BY sorting ASC, name ASC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $dropOpts = '<option value="0"' . ($gameFilter === 0 ? ' selected' : '') . '>Anzeige Maps</option>';
        foreach ($games as $g) {
            $gid = (int)$g['id'];
            $cnt = $countsByGame[$gid] ?? 0;
            $dropOpts .= '<option value="' . $gid . '"' . ($gameFilter === $gid ? ' selected' : '') . '>' . $e($g['name']) . ' (' . $cnt . ')</option>';
        }

        $cards = '';
        foreach ($maps as $m) {
            $cards .= '<article class="mnc-wt-mapcard">'
                . '<div class="mnc-wt-maphead"><span class="mnc-wt-maptitle">#' . (int)$m['sorting'] . ' ' . $e($m['name']) . '</span>'
                . '<span class="mnc-wt-mapgame">' . $e($m['game_name'] ?: 'Spiel') . '</span></div>'
                . '<div class="mnc-wt-mapimgbox">' . WarTreasuryService::renderMapThumb((string)$m['name'], (string)$m['image_file'], (string)$m['game_name'], true) . '</div>'
                . '<table class="mnc-wt-kv"><tbody>'
                . '<tr><th>Beschreibung</th><td style="text-align:right;font-weight:700;">' . (trim((string)$m['description']) !== '' ? $e($m['description']) : 'Keine Angabe') . '</td></tr>'
                . '<tr><th>Sortierung</th><td style="text-align:right;font-weight:700;">' . (int)$m['sorting'] . '</td></tr>'
                . '<tr><th>Pfad</th><td style="text-align:right;font-size:11.5px;color:var(--mnc-muted,#64748b);">' . $e($m['image_file'] ?: '—') . '</td></tr>'
                . '</tbody></table></article>';
        }

        $pagBase = 'index.php?route=war-maps' . ($gameFilter > 0 ? '&amp;game_id=' . $gameFilter : '');
        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-card">'
            . '<div class="mnc-wt-hero">'
            . '<div><div class="mnc-wt-kicker">CLANWARS &middot; KARTENPOOL</div>'
            . '<h1>MAPS</h1></div>'
            . '<div class="mnc-wt-hero-act">'
            . '<span class="mnc-wt-hbtn">' . $totalAll . ' Maps</span>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=wars">Clanwars</a>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=war-squads">Squads</a>'
            . '<a class="mnc-wt-hbtn is-primary" href="index.php?route=war-fightus">Fight us</a>'
            . '</div></div>'
            . '<div class="mnc-wt-band is-tight"><form method="get" action="index.php" style="display:flex;gap:8px;align-items:center;">'
            . '<input type="hidden" name="route" value="war-maps">'
            . '<select name="game_id" style="flex:1;height:34px;padding:4px 10px;border-radius:7px;border:1px solid #cbd5e1;background:var(--mnc-surface,#fff);color:var(--mnc-text,#0f172a);font-size:12.5px;">' . $dropOpts . '</select>'
            . '<button type="submit" class="mnc-wt-okbtn">Go</button></form></div>'
            . '<div class="mnc-wt-body">'
            . ($cards !== ''
                ? '<div class="mnc-wt-grid2">' . $cards . '</div>' . self::renderClassicPager($totalFiltered, $perPage, $page, $pagBase)
                : '<section class="mnc-card"><p class="mnc-muted" style="margin:0;">Keine Maps in dieser Auswahl vorhanden.</p></section>')
            . '</div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Maps – Kartenpool', 'content' => $html]));
    }

    // =========================================================================
    // 6. WAR-SQUADS (?route=war-squads) – 1:1 nach Screenshot
    // =========================================================================

    public static function renderSquads(Request $request, App $app): Response
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        if (empty($cfg['squads_enabled'])) {
            return $app->renderError(403, 'War-Squads deaktiviert', 'Die War-Squads sind derzeit deaktiviert.');
        }
        if (!WarTreasuryService::hasMinRole($app, (string)($cfg['squads_min_role'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung für die Squad-Übersicht.');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $clanTag = trim((string)($cfg['clan_tag'] ?? 'Clan')) ?: 'Clan';
        $squads = $db->fetchAll('SELECT * FROM ' . $db->table('plug_war_squads') . ' WHERE is_active = 1 ORDER BY sorting ASC, name ASC');

        // Bulk-Load aller referenzierten Fighter
        $allUids = [];
        foreach ($squads as $sq) {
            $ids = json_decode((string)($sq['member_ids_json'] ?? '[]'), true);
            if (is_array($ids)) {
                foreach ($ids as $uid) {
                    $u = (int)$uid;
                    if ($u > 0) {
                        $allUids[$u] = true;
                    }
                }
            }
        }
        $userMap = [];
        if ($allUids !== []) {
            $idList = array_keys($allUids);
            $ph = implode(',', array_fill(0, count($idList), '?'));
            foreach ($db->fetchAll('SELECT id, username, role_slug, is_main_admin FROM ' . $db->table('users') . " WHERE id IN ({$ph})", $idList) as $u) {
                $userMap[(int)$u['id']] = $u;
            }
        }

        $cards = '';
        foreach ($squads as $sq) {
            $ids = json_decode((string)($sq['member_ids_json'] ?? '[]'), true);
            $chips = [];
            if (is_array($ids)) {
                foreach ($ids as $uid) {
                    $u = $userMap[(int)$uid] ?? null;
                    if (is_array($u)) {
                        $chips[] = '<span class="mnc-wt-fchip">'
                            . $sc->renderUsername((string)$u['username'], (string)$u['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$u['id'], !empty($u['is_main_admin']))
                            . '</span>';
                    }
                }
            }
            $logoUrl = WarTreasuryService::resolveAssetUrl((string)$sq['image_file'], 'images');
            $logoHtml = $logoUrl !== ''
                ? '<img src="' . $e($logoUrl) . '" alt="' . $e($sq['name']) . '" style="max-width:96px;max-height:96px;object-fit:contain;" loading="lazy">'
                : WarTreasuryService::renderSquadLogo((string)$sq['name'], '', 80);

            $cards .= '<article class="mnc-wt-squadcard">'
                . '<div><div style="font-size:14.5px;font-weight:800;color:var(--mnc-text,#0f172a);">' . $e($sq['name']) . '</div>'
                . '<div class="mnc-muted" style="font-size:11.5px;margin-top:2px;">'
                . $e($sq['description'] ?: 'Clanwar-Team') . ' &middot; ' . count($chips) . ' Fighter</div></div>'
                . '<div class="mnc-wt-sqlogobox">' . $logoHtml . '</div>'
                . '<div><div style="font-size:10px;font-weight:800;letter-spacing:.05em;color:var(--mnc-muted,#64748b);margin-bottom:6px;text-transform:uppercase;">Fighter</div>'
                . '<div class="mnc-wt-fighterchips">'
                . ($chips !== [] ? implode('', $chips) : '<span class="mnc-muted" style="font-size:12px;">Noch keine Fighter zugewiesen.</span>')
                . '</div></div></article>';
        }

        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-card">'
            . '<div class="mnc-wt-hero">'
            . '<div><div class="mnc-wt-kicker">' . $e(mb_strtoupper($clanTag)) . ' &middot; TEAMS</div>'
            . '<h1>Squad(s) vom ' . $e($clanTag) . ' - Clan</h1></div>'
            . '<div class="mnc-wt-hero-act">'
            . '<span class="mnc-wt-hbtn">' . count($squads) . ' aktive Squads</span>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=wars">Clanwars</a>'
            . '<a class="mnc-wt-hbtn is-primary" href="index.php?route=war-joinus">JoinUs</a>'
            . '</div></div>'
            . '<div class="mnc-wt-body">'
            . ($cards !== ''
                ? '<div class="mnc-wt-grid2">' . $cards . '</div>' . self::renderClassicPager(count($squads), 10, 1, 'index.php?route=war-squads')
                : '<section class="mnc-card"><p class="mnc-muted" style="margin:0;">Noch keine War-Squads angelegt.</p></section>')
            . '</div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'War-Squads', 'content' => $html]));
    }

    // =========================================================================
    // 7. CLANKASSE (?route=treasury) – 1:1 nach Screenshot
    // =========================================================================

    public static function renderTreasury(Request $request, App $app): Response
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        if (empty($cfg['treasury_enabled'])) {
            return $app->renderError(403, 'Clankasse deaktiviert', 'Die Clankasse ist derzeit deaktiviert.');
        }
        $minRole = (string)($cfg['treasury_min_role'] ?? 'member');
        if (!WarTreasuryService::hasMinRole($app, $minRole)) {
            return $app->renderError(403, 'Nur für Clan-Mitglieder', 'Die Clankasse ist ausschließlich für Clan-Mitglieder einsehbar.');
        }

        // Freiwillige Einzahlung melden (POST)
        if ($request->isPost() && $request->postString('cash_action') === 'voluntary') {
            if (!empty($cfg['voluntary_enabled']) && WarTreasuryService::hasMinRole($app, (string)($cfg['voluntary_min_role'] ?? 'user'))) {
                $cents = WarTreasuryService::parseEurToCents($request->postString('amount_eur', '0'));
                $desc = mb_substr(trim($request->postString('description', 'Freiwillige Einzahlung')), 0, 255);
                $user = $app->auth()->user();
                if ($cents > 0 && $user !== null) {
                    $db->insert('plug_treasury', [
                        'entry_type'   => 'income',
                        'amount_cents' => $cents,
                        'category'     => 'Einzahlung',
                        'description'  => $desc !== '' ? $desc : 'Freiwillige Einzahlung',
                        'user_id'      => (int)$user['id'],
                        'user_nick'    => (string)$user['username'],
                        'is_active'    => 0,
                        'is_voluntary' => 1,
                        'booked_at'    => strtotime($request->postString('booked_at')) ?: time(),
                        'created_at'   => time(),
                        'updated_at'   => time(),
                    ]);
                    WarTreasuryService::notifyAdmins(
                        $app,
                        $cfg,
                        'notify_cash_emails',
                        'notify_cash_pm_ids',
                        'Freiwillige Clankassen-Einzahlung gemeldet (' . WarTreasuryService::formatEur($cents) . ')',
                        "Mitglied: {$user['username']}\nBetrag: " . WarTreasuryService::formatEur($cents) . "\nZweck: {$desc}\nBitte im ACP unter Clankasse prüfen & freischalten."
                    );
                    Session::flash('success', 'Deine Einzahlung (' . WarTreasuryService::formatEur($cents) . ') wurde vorgemerkt und wird nach Zahlungseingang freigeschaltet.');
                } else {
                    Session::flash('error', 'Bitte einen gültigen Betrag größer 0,00 € angeben.');
                }
            }
            return Response::redirect('index.php?route=treasury');
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $year = max(0, $request->getInt('year', 0));
        $sum = WarTreasuryService::computeTreasurySummary($db, $year);

        $tTbl = $db->table('plug_treasury');
        $uTbl = $db->table('users');

        $yearWhere = '';
        $yearParams = [];
        if ($year > 0) {
            $yStart = mktime(0, 0, 0, 1, 1, $year) ?: 0;
            $yEnd = mktime(23, 59, 59, 12, 31, $year) ?: PHP_INT_MAX;
            $yearWhere = ' AND t.booked_at BETWEEN ? AND ?';
            $yearParams = [$yStart, $yEnd];
        }

        $perIn = max(5, min(50, (int)($cfg['treasury_per_page_in'] ?? 10)));
        $perOut = max(5, min(50, (int)($cfg['treasury_per_page_out'] ?? 10)));
        $pageIn = max(1, $request->getInt('page_in', 1));
        $pageOut = max(1, $request->getInt('page_out', 1));

        $inTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tTbl} t WHERE t.is_active = 1 AND t.entry_type = 'income'{$yearWhere}", $yearParams) ?? 0);
        $outTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tTbl} t WHERE t.is_active = 1 AND t.entry_type = 'expense'{$yearWhere}", $yearParams) ?? 0);

        $inOff = ($pageIn - 1) * $perIn;
        $outOff = ($pageOut - 1) * $perOut;

        $inRows = $db->fetchAll(
            "SELECT t.*, u.username, u.role_slug, u.is_main_admin FROM {$tTbl} t LEFT JOIN {$uTbl} u ON u.id = t.user_id
             WHERE t.is_active = 1 AND t.entry_type = 'income'{$yearWhere}
             ORDER BY t.booked_at DESC, t.id DESC LIMIT {$perIn} OFFSET {$inOff}",
            $yearParams
        );
        $outRows = $db->fetchAll(
            "SELECT t.*, u.username, u.role_slug, u.is_main_admin FROM {$tTbl} t LEFT JOIN {$uTbl} u ON u.id = t.user_id
             WHERE t.is_active = 1 AND t.entry_type = 'expense'{$yearWhere}
             ORDER BY t.booked_at DESC, t.id DESC LIMIT {$perOut} OFFSET {$outOff}",
            $yearParams
        );

        $renderRows = static function (array $rows, bool $isIncome) use ($e, $sc): string {
            if ($rows === []) {
                return '<tr><td colspan="5" class="mnc-muted" style="padding:12px;">Keine Buchungen in diesem Zeitraum.</td></tr>';
            }
            $out = '';
            foreach ($rows as $r) {
                $nickHtml = !empty($r['username'])
                    ? $sc->renderUsername((string)$r['username'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$r['user_id'], !empty($r['is_main_admin']))
                    : $e((string)($r['user_nick'] ?: 'Clan'));
                $desc = trim((string)$r['description']);
                $label = $e($desc !== '' ? $desc : (string)$r['category']);
                $amtStyle = $isIncome ? 'color:var(--mnc-text,#1e293b);font-weight:600;' : 'color:#dc2626;font-weight:700;';
                $out .= '<tr>'
                    . '<td>' . $nickHtml . '</td>'
                    . '<td>' . $label . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . date('d.m.Y - H:i', (int)$r['booked_at']) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;' . $amtStyle . '">' . WarTreasuryService::formatEur((int)$r['amount_cents']) . '</td>'
                    . '<td style="text-align:center;">Ja</td></tr>';
            }
            return $out;
        };

        $curYear = (int)date('Y');
        $yearOpts = '<option value="0"' . ($year === 0 ? ' selected' : '') . '>Gesamt</option>';
        for ($y = $curYear; $y >= 2008; $y--) {
            $yearOpts .= '<option value="' . $y . '"' . ($year === $y ? ' selected' : '') . '>' . $y . '</option>';
        }
        $fmtEuroWord = static fn(int $cents): string => number_format($cents / 100, 2, ',', '.') . ' Euro';
        $baseY = 'index.php?route=treasury' . ($year > 0 ? '&amp;year=' . $year : '');

        $volHtml = '';
        if (!empty($cfg['voluntary_enabled']) && WarTreasuryService::hasMinRole($app, (string)($cfg['voluntary_min_role'] ?? 'user'))) {
            $bankRows = '';
            if (trim((string)($cfg['bank_holder'] ?? '')) !== '') {
                $bankRows .= '<tr><th>Kontoinhaber</th><td><strong>' . $e($cfg['bank_holder']) . '</strong></td></tr>';
            }
            if (trim((string)($cfg['bank_name'] ?? '')) !== '') {
                $bankRows .= '<tr><th>Bank</th><td>' . $e($cfg['bank_name']) . '</td></tr>';
            }
            if (trim((string)($cfg['bank_account'] ?? '')) !== '') {
                $bankRows .= '<tr><th>IBAN / Konto</th><td><code>' . $e($cfg['bank_account']) . '</code></td></tr>';
            }
            if (trim((string)($cfg['bank_bic'] ?? '')) !== '') {
                $bankRows .= '<tr><th>BIC / BLZ</th><td><code>' . $e($cfg['bank_bic']) . '</code></td></tr>';
            }
            $volHtml = '<section class="mnc-wt-panel" id="einzahlung">'
                . '<div class="mnc-wt-phead" style="justify-content:center;"><span>Freiwillige Einzahlung</span></div>'
                . '<div class="mnc-wt-pbody" style="text-align:center;">'
                . '<details><summary class="mnc-wt-okbtn" style="list-style:none;cursor:pointer;padding:7px 20px;">einzahlen</summary>'
                . '<div class="mnc-wt-grid2" style="text-align:left;margin-top:14px;">'
                . ($bankRows !== '' ? '<div><h3 style="margin:0 0 8px;font-size:13px;">Bankverbindung</h3><table class="mnc-wt-kv"><tbody>' . $bankRows . '</tbody></table></div>' : '<div><p class="mnc-muted">Bankverbindung kann im ACP hinterlegt werden.</p></div>')
                . '<form method="post" action="index.php?route=treasury" class="mnc-form">'
                . '<input type="hidden" name="cash_action" value="voluntary">'
                . '<div class="mnc-grid-2"><label class="mnc-field"><span>Betrag in EUR*</span><input type="text" name="amount_eur" required placeholder="10,00"></label>'
                . '<label class="mnc-field"><span>Datum</span><input type="date" name="booked_at" value="' . date('Y-m-d') . '"></label></div>'
                . '<label class="mnc-field"><span>Verwendungszweck</span><input type="text" name="description" value="Clanbeitrag" maxlength="255"></label>'
                . '<button type="submit" class="mnc-wt-btn-green">Einzahlung melden</button></form>'
                . '</div></details></div></section>';
        }

        $viewFilter = $request->getString('view', 'all');
        if (!in_array($viewFilter, ['all', 'income', 'expense'], true)) {
            $viewFilter = 'all';
        }
        $viewOpts = '<option value="all"' . ($viewFilter === 'all' ? ' selected' : '') . '>Bilanz</option>'
            . '<option value="income"' . ($viewFilter === 'income' ? ' selected' : '') . '>Einnahmen</option>'
            . '<option value="expense"' . ($viewFilter === 'expense' ? ' selected' : '') . '>Ausgaben</option>';

        $acpBtn = $app->auth()->can('plugin.clan_treasury')
            ? '<a class="mnc-wt-hbtn is-primary" href="admin/index.php?route=clan-treasury" target="_blank">ACP-Verwaltung</a>'
            : '';

        $inPanel = ($viewFilter === 'all' || $viewFilter === 'income')
            ? '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Einnahmen</span></div>'
              . '<table class="mnc-wt-ctbl"><thead><tr><th>Nick</th><th>Beschreibung</th><th style="text-align:center;">Datum</th><th style="text-align:center;">Betrag</th><th style="text-align:center;">Aktiv</th></tr></thead><tbody>'
              . $renderRows($inRows, true) . '</tbody></table>'
              . '<div style="padding:7px 12px;border-top:1px solid #e6ede8;background:#fff;">' . self::renderClassicPager($inTotal, $perIn, $pageIn, $baseY, 'page_in') . '</div>'
              . '</section>'
            : '';
        $outPanel = ($viewFilter === 'all' || $viewFilter === 'expense')
            ? '<section class="mnc-wt-panel"><div class="mnc-wt-phead"><span>Ausgaben</span></div>'
              . '<table class="mnc-wt-ctbl"><thead><tr><th>Nick</th><th>Beschreibung</th><th style="text-align:center;">Datum</th><th style="text-align:center;">Betrag</th><th style="text-align:center;">Aktiv</th></tr></thead><tbody>'
              . $renderRows($outRows, false) . '</tbody></table>'
              . '<div style="padding:7px 12px;border-top:1px solid #e6ede8;background:#fff;">' . self::renderClassicPager($outTotal, $perOut, $pageOut, $baseY, 'page_out') . '</div>'
              . '</section>'
            : '';

        $html = WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-card">'
            . '<div class="mnc-wt-hero">'
            . '<div><div class="mnc-wt-kicker">CLAN &middot; FINANZEN &amp; CLANKASSE</div>'
            . '<h1>Clankasse</h1></div>'
            . '<div class="mnc-wt-hero-act">'
            . '<span class="mnc-wt-hbtn">Saldo: ' . WarTreasuryService::formatEur($sum['balance_cents']) . '</span>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=donations">Spendenliste</a>'
            . '<a class="mnc-wt-hbtn" href="index.php?route=treasury">Clankasse</a>'
            . '<a class="mnc-wt-hbtn" href="#bilanz">Kassen-Bilanz</a>'
            . $acpBtn
            . '</div></div>'
            . '<div class="mnc-wt-body">'
            . '<section class="mnc-wt-panel" id="bilanz">'
            . '<div class="mnc-wt-phead"><span>Bilanz' . ($year > 0 ? ' ' . $year : '') . '</span>'
            . '<form method="get" action="index.php" style="display:flex;gap:6px;align-items:center;margin:0;">'
            . '<input type="hidden" name="route" value="treasury">'
            . '<select name="view" style="height:26px;padding:2px 8px;border-radius:6px;border:1px solid #cbd5e1;background:var(--mnc-surface,#fff);color:var(--mnc-text,#0f172a);font-size:11.5px;">' . $viewOpts . '</select>'
            . '<select name="year" style="height:26px;padding:2px 8px;border-radius:6px;border:1px solid #cbd5e1;background:var(--mnc-surface,#fff);color:var(--mnc-text,#0f172a);font-size:11.5px;">' . $yearOpts . '</select>'
            . '<button type="submit" class="mnc-wt-okbtn" style="height:26px;padding:0 12px;font-size:11px;">Go</button></form></div>'
            . '<table class="mnc-wt-kv-4"><tbody>'
            . '<tr><th>Einträge gesamt:</th><td>' . $sum['total_count'] . '</td>'
            . '<th>Einnahmen gesamt:</th><td>' . $fmtEuroWord($sum['income_cents']) . '</td></tr>'
            . '<tr><th>Einnahmen von User:</th><td>' . $sum['income_count'] . '</td>'
            . '<th>Ausgaben gesamt:</th><td>' . $fmtEuroWord($sum['expense_cents']) . '</td></tr>'
            . '<tr><th>Ausgaben von User:</th><td>' . $sum['expense_count'] . '</td>'
            . '<th>Restbetrag:</th><td><strong>' . $fmtEuroWord($sum['balance_cents']) . '</strong></td></tr>'
            . '</tbody></table></section>'
            . $inPanel
            . $outPanel
            . $volHtml
            . '</div></div>';

        return Response::html($app->view()->render('layout', ['pageTitle' => 'Clankasse', 'content' => $html]));
    }

    // =========================================================================
    // 8. RECHTE SEITENBOX „WARS“ (1:1 Widget exakt nach Screenshot!)
    // =========================================================================

    public static function renderWidget(App $app): string
    {
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $cfg = WarTreasuryService::getConfig($app->config());
        $e = static fn(mixed $v): string => Security::escape($v);

        $clanTag = trim((string)($cfg['clan_tag'] ?? 'Clan')) ?: 'Clan';
        $maxItems = max(1, min(15, (int)($cfg['navbox_max'] ?? 4)));
        $wTbl = $db->table('plug_wars');

        $wars = $db->fetchAll(
            "SELECT id, squad_name, opponent, game, match_at, score_us, score_them, status, is_no_play
             FROM {$wTbl} WHERE state != 'pending' ORDER BY match_at DESC, id DESC LIMIT {$maxItems}"
        );

        $gameIcons = [];
        foreach ($db->fetchAll('SELECT name, image_file FROM ' . $db->table('plug_war_games')) as $gr) {
            $gameIcons[(string)$gr['name']] = (string)$gr['image_file'];
        }

        $itemsHtml = '';
        foreach ($wars as $row) {
            $st = (string)$row['status'];
            $noPlay = !empty($row['is_no_play']) || $st === 'no_play';
            $cls = $noPlay ? 'is-noplay' : match ($st) {
                'win'  => 'is-win',
                'loss' => 'is-loss',
                'draw' => 'is-draw',
                default => '',
            };
            $pill = $noPlay
                ? '<span class="mnc-wt-badge is-noplay" style="padding:2px 9px;font-size:10.5px;">NO WAR</span>'
                : match ($st) {
                    'win'  => '<span class="mnc-wt-badge is-win" style="padding:2px 9px;font-size:10.5px;">' . (int)$row['score_us'] . ' : ' . (int)$row['score_them'] . ' &middot; Win</span>',
                    'loss' => '<span class="mnc-wt-badge is-loss" style="padding:2px 9px;font-size:10.5px;">' . (int)$row['score_us'] . ' : ' . (int)$row['score_them'] . ' &middot; Lost</span>',
                    'draw' => '<span class="mnc-wt-badge is-draw" style="padding:2px 9px;font-size:10.5px;">' . (int)$row['score_us'] . ' : ' . (int)$row['score_them'] . ' &middot; Draw</span>',
                    default => '<span class="mnc-wt-badge is-upcoming" style="padding:2px 9px;font-size:10.5px;">Anstehend</span>',
                };
            $ts = (int)$row['match_at'];
            $wd = self::WEEKDAYS_SHORT[(int)date('w', $ts)] ?? '';
            $gIcon = WarTreasuryService::renderGameIcon((string)$row['game'], $gameIcons[(string)$row['game']] ?? '', 14);

            $itemsHtml .= '<a class="mnc-wt-nb-item ' . $cls . '" href="index.php?route=wars&amp;id=' . (int)$row['id'] . '">'
                . '<div class="mnc-muted" style="font-size:9.5px;">' . $e($wd . ' ' . date('d.m.Y · H:i', $ts)) . '</div>'
                . '<div style="font-weight:800;font-size:11.5px;">' . $e($clanTag) . ' vs ' . $e($row['opponent']) . '</div>'
                . '<div class="mnc-wt-nb-meta">' . $gIcon . '<span style="font-weight:600;">' . $e($row['game']) . '</span>'
                . ((string)$row['squad_name'] !== '' ? '<span class="mnc-muted">&middot;</span><span class="mnc-muted">' . $e($row['squad_name']) . '</span>' : '')
                . '</div>'
                . '<div style="margin-top:2px;">' . $pill . '</div></a>';
        }

        if ($itemsHtml === '') {
            return WarTreasuryService::sharedCss() . '<p class="mnc-muted" style="margin:0;font-size:12px;text-align:center;">Noch keine Clanwars eingetragen.</p>';
        }
        if (!empty($cfg['navbox_scroll']) && count($wars) >= 2) {
            $h = max(140, min(420, (int)($cfg['navbox_scroll_height'] ?? 210)));
            $dur = max(6, min(60, (int)($cfg['navbox_scroll_speed'] ?? 18)));
            $anim = ((string)($cfg['navbox_scroll_dir'] ?? 'up') === 'down') ? 'mncWtScrollDown' : 'mncWtScrollUp';
            return WarTreasuryService::sharedCss()
                . '<div class="mnc-wt-nb-scroll" style="max-height:' . $h . 'px;">'
                . '<div class="mnc-wt-nb-track" style="animation:' . $anim . ' ' . $dur . 's linear infinite;">'
                . '<div class="mnc-wt-nb-list">' . $itemsHtml . '</div>'
                . '<div class="mnc-wt-nb-list" style="margin-top:7px;" aria-hidden="true">' . $itemsHtml . '</div>'
                . '</div></div>';
        }
        return WarTreasuryService::sharedCss() . '<div class="mnc-wt-nb-list">' . $itemsHtml . '</div>';
    }

    // =========================================================================
    // 9. PROFIL-TAB „WAR INFOS“ (Persönliche War-Statistik)
    // =========================================================================

    public static function renderProfileTabHtml(Database $db, int $userId, string $username): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $st = WarTreasuryService::computeUserWarStats($db, $userId);
        $totR = (int)$st['rounds'];
        $wins = (int)$st['wins'];
        $draws = (int)$st['draws'];
        $losses = (int)$st['losses'];
        $ptsUs = (int)$st['pts_us'];
        $ptsThem = (int)$st['pts_them'];
        $ptsSum = max(1, $ptsUs + $ptsThem);

        if ($totR === 0 && (int)$st['wars_count'] === 0) {
            return '<p class="mnc-muted" style="margin:0;">' . $e($username) . ' hat noch an keinem dokumentierten Clanwar teilgenommen.</p>';
        }

        $wPct = $totR > 0 ? round(($wins / $totR) * 100, 2) : 0.0;
        $dPct = $totR > 0 ? round(($draws / $totR) * 100, 2) : 0.0;
        $lPct = $totR > 0 ? round(($losses / $totR) * 100, 2) : 0.0;
        $puPct = ($ptsUs + $ptsThem) > 0 ? round(($ptsUs / $ptsSum) * 100, 2) : 0.0;
        $ptPct = ($ptsUs + $ptsThem) > 0 ? round(($ptsThem / $ptsSum) * 100, 2) : 0.0;

        $recentHtml = '';
        foreach ($st['recent'] as $rw) {
            $cls = match ((string)$rw['status']) {
                'win'  => 'is-win',
                'loss' => 'is-loss',
                'draw' => 'is-draw',
                default => 'is-upcoming',
            };
            $recentHtml .= '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid var(--mnc-border);font-size:12.5px;">'
                . '<a href="index.php?route=wars&amp;id=' . (int)$rw['id'] . '"><strong>vs. ' . $e($rw['opponent']) . '</strong> <span class="mnc-muted">(' . $e($rw['game']) . ' &middot; ' . date('d.m.Y', (int)$rw['match_at']) . ')</span></a>'
                . '<span class="mnc-wt-badge ' . $cls . '">' . (int)$rw['score_us'] . ' : ' . (int)$rw['score_them'] . '</span></div>';
        }

        return WarTreasuryService::sharedCss()
            . '<div class="mnc-wt-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:12px;">'
            . '<div class="mnc-wt-kpi"><div class="mnc-wt-kpiv">' . (int)$st['wars_count'] . '</div><div class="mnc-wt-kpil">Clanwars</div></div>'
            . '<div class="mnc-wt-kpi is-ok"><div class="mnc-wt-kpiv">' . $wins . '</div><div class="mnc-wt-kpil">Runden Won</div></div>'
            . '<div class="mnc-wt-kpi is-warn"><div class="mnc-wt-kpiv">' . $draws . '</div><div class="mnc-wt-kpil">Draw</div></div>'
            . '<div class="mnc-wt-kpi is-err"><div class="mnc-wt-kpiv">' . $losses . '</div><div class="mnc-wt-kpil">Lost</div></div>'
            . '</div>'
            . '<div class="mnc-wt-statrow"><div class="mnc-wt-stathead"><span>Won (' . $wins . '/' . $totR . ') &middot; Draw (' . $draws . ') &middot; Lost (' . $losses . ')</span><span>' . number_format($wPct, 2, ',', '.') . '% Sieg</span></div>'
            . '<div class="mnc-wt-barwrap" style="height:12px;"><div class="mnc-wt-barseg-win" style="width:' . $wPct . '%;"></div><div class="mnc-wt-barseg-draw" style="width:' . $dPct . '%;"></div><div class="mnc-wt-barseg-loss" style="width:' . $lPct . '%;"></div></div></div>'
            . '<div class="mnc-wt-statrow" style="margin-top:10px;"><div class="mnc-wt-stathead"><span>Punkte Won (' . $ptsUs . ') vs. Punkte Lost (' . $ptsThem . ')</span><span>' . number_format($puPct, 2, ',', '.') . '%</span></div>'
            . '<div class="mnc-wt-barwrap" style="height:12px;"><div class="mnc-wt-barseg-win" style="width:' . $puPct . '%;"></div><div class="mnc-wt-barseg-loss" style="width:' . $ptPct . '%;"></div></div></div>'
            . ($recentHtml !== '' ? '<div style="margin-top:12px;"><strong style="font-size:12.5px;">Letzte Clanwars:</strong>' . $recentHtml . '</div>' : '');
    }
}
