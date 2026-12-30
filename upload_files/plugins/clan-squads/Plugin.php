<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanSquads;

require_once __DIR__ . '/SquadService.php';
require_once __DIR__ . '/SquadAdminRenderer.php';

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

/**
 * 1-Klick-AddOn #14: Memberliste & Squads 2.0 (100 % Clean-Room, 0 Core-Patches).
 * Vollständige 1:1 Memberliste (9 Spalten, Banner, klappbare Squads, Spiele-Filter & Legende),
 * Dienstgrad-Legende (35+ Ränge), vollständige Statistik (Member & User + alle Einzelspiele),
 * Profil- & Account-Integration, Seitenbox-Widget, Clan-Regeln-FAQ & 6-Tab-ACP.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.clan_squads', 'Clan-Squads, Spiele, Dienstgrade & Rundmails verwalten');
        $manager->registerAdminMenuGroup('clan_squads', 'Memberliste', 'users', 40);
        $manager->registerAdminMenu('clan_squads', 'clan-squads', 'Squads verwalten', 'users', 'plugin.clan_squads', 10);
        $manager->registerAdminMenu('clan_squads', 'clan-squads&tab=games', 'Spiele (Games)', 'star', 'plugin.clan_squads', 20);
        $manager->registerAdminMenu('clan_squads', 'clan-squads&tab=members', 'Clanmember', 'user', 'plugin.clan_squads', 30);
        $manager->registerAdminMenu('clan_squads', 'clan-squads&tab=ranks', 'Dienstgrade', 'award', 'plugin.clan_squads', 40);
        $manager->registerAdminMenu('clan_squads', 'clan-squads&tab=mail', 'Squad-Rundmail', 'mail', 'plugin.clan_squads', 50);
        $manager->registerAdminMenu('clan_squads', 'clan-squads&tab=config', 'Konfiguration', 'settings', 'plugin.clan_squads', 60);

        $manager->frontendRouter()->add('squads', fn(Request $r, App $app): Response => $this->renderFrontend($r, $app), ['GET']);
        $manager->frontendRouter()->add('clan-squads', fn(Request $r, App $app): Response => $this->renderFrontend($r, $app), ['GET']);
        $manager->adminRouter()->add('clan-squads', static fn(Request $r, AdminApp $admin): Response => SquadAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.clan_squads');

        $manager->registerWidget('clan_squads_box', 'Clan-Squads', static function (array $wCfg, string $zone, ?App $app = null): string {
            if ($app === null) {
                return '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=squads">Alle Squads ansehen</a>';
            }
            $db = $app->db();
            SquadService::ensureSchema($db);
            $e = static fn(mixed $v): string => Security::escape($v);
            $squads = $db->fetchAll(
                'SELECT s.id, s.name, s.game, (SELECT COUNT(*) FROM ' . $db->table('plug_squad_members') . ' m WHERE m.squad_id = s.id) AS member_cnt
                 FROM ' . $db->table('plug_squads') . ' s WHERE s.is_active = 1 ORDER BY s.sorting ASC, s.name ASC LIMIT 8'
            );
            if ($squads === []) {
                return '<p class="mnc-muted" style="margin:0;">Noch keine aktiven Squads.</p>';
            }
            $html = '<ul class="mnc-widget-list">';
            foreach ($squads as $sq) {
                $html .= '<li style="display:flex;justify-content:space-between;align-items:center;gap:0.35rem;">'
                    . '<span><a href="index.php?route=squads#squad-' . (int)$sq['id'] . '"><strong>' . $e($sq['name']) . '</strong></a>'
                    . ((string)$sq['game'] !== '' ? '<br><small class="mnc-muted">' . $e($sq['game']) . '</small>' : '') . '</span>'
                    . '<span class="mnc-pill" style="padding:0.05rem 0.45rem;font-size:0.74rem;">' . (int)$sq['member_cnt'] . '</span></li>';
            }
            return $html . '</ul><div style="margin-top:0.5rem;font-size:0.8rem;"><a href="index.php?route=squads">Komplette Memberliste &raquo;</a></div>';
        }, 'left');

        $manager->registerProfileTab('squads', 'Squads', static function (array $profile): string {
            $uid = (int)($profile['id'] ?? 0);
            $uname = Security::escape((string)($profile['username'] ?? ''));
            return '<div id="mnc-prof-squads-slot" data-mnc-sq-uid="' . $uid . '">'
                . '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">'
                . '<h2 style="margin:0;">Clan-Squads &amp; Spiele von ' . $uname . '</h2>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=squads">Zur Memberliste</a></div>'
                . '<div id="mnc-prof-squads-body"><p class="mnc-muted">Alle aktiven Squad-Zugeh&ouml;rigkeiten sind in der '
                . '<a href="index.php?route=squads">Squad-&Uuml;bersicht</a> einsehbar.</p></div>'
                . '</div>';
        }, 'users');

        $manager->events()->listen('profile.gamer_card_title', static fn(string $t): string => 'Gamer- & Clan-Infos', 15);

        $manager->events()->listen('profile.gamer_infos_extra', static function (string $html, array $profile, App $app): string {
            $uid = (int)($profile['id'] ?? 0);
            if ($uid <= 0) {
                return $html;
            }
            $e = static fn(mixed $v): string => Security::escape($v);
            try {
                $db = $app->db();
                SquadService::ensureSchema($db);
                $cfg = SquadService::getConfig($app->config());
                $rows = $db->fetchAll(
                    'SELECT s.id AS squad_id, s.name, s.game, m.position, m.status_text, m.rank_id
                     FROM ' . $db->table('plug_squad_members') . ' m
                     INNER JOIN ' . $db->table('plug_squads') . ' s ON s.id = m.squad_id
                     WHERE m.user_id = ? AND s.is_active = 1
                     ORDER BY s.sorting ASC, s.name ASC',
                    [$uid]
                );
                $userGames = SquadService::userGamesFor($db, $uid);
                if ($rows === [] && $userGames === []) {
                    return $html;
                }

                $out = '';
                $rankId = 0;
                if ($rows !== []) {
                    $squadLines = [];
                    foreach ($rows as $r) {
                        if ($rankId === 0 && (int)($r['rank_id'] ?? 0) > 0) {
                            $rankId = (int)$r['rank_id'];
                        }
                        $pos = trim((string)($r['position'] ?? ''));
                        $squadLines[] = '<div><a href="index.php?route=squads#squad-' . (int)$r['squad_id'] . '"><strong>' . $e($r['name']) . '</strong></a>'
                            . ($pos !== '' ? ' <span class="mnc-muted" style="font-size:0.74rem;">(' . $e($pos) . ')</span>' : '')
                            . '</div>';
                    }
                    $out .= '<tr><th>Clan-Squads</th><td><div style="display:flex;flex-direction:column;gap:3px;">' . implode('', $squadLines) . '</div></td></tr>';
                }

                if ($rankId > 0 && !empty($cfg['show_ranks'])) {
                    $rank = $db->fetchOne('SELECT * FROM ' . $db->table('plug_squad_ranks') . ' WHERE id = ? LIMIT 1', [$rankId]);
                    if (is_array($rank)) {
                        $out .= '<tr><th>Dienstgrad</th><td><div style="display:flex;align-items:center;gap:8px;">'
                            . SquadService::renderRankInsignia($rank)
                            . '<a href="index.php?route=squads&amp;view=ranks#rank-' . (int)$rank['id'] . '"><strong>' . $e($rank['title']) . '</strong></a>'
                            . '</div></td></tr>';
                    }
                }

                if ($userGames !== []) {
                    $gIcons = '';
                    foreach ($userGames as $g) {
                        $gIcons .= '<a href="index.php?route=squads&amp;game=' . (int)$g['id'] . '" style="text-decoration:none;">'
                            . SquadService::renderGameIcon($g, 28) . '</a>';
                    }
                    $out .= '<tr><th>Gespielte Spiele</th><td><div style="display:flex;flex-wrap:wrap;gap:5px;align-items:center;">' . $gIcons . '</div></td></tr>';
                } elseif ($rows !== []) {
                    $seen = [];
                    $pills = [];
                    foreach ($rows as $r) {
                        $gn = trim((string)($r['game'] ?? ''));
                        if ($gn !== '' && !isset($seen[mb_strtolower($gn)])) {
                            $seen[mb_strtolower($gn)] = true;
                            $pills[] = '<span class="mnc-gamer-id-pill"><strong>' . $e($gn) . '</strong></span>';
                        }
                    }
                    if ($pills !== []) {
                        $out .= '<tr><th>Spiele</th><td><div style="display:flex;flex-wrap:wrap;gap:6px;">' . implode('', $pills) . '</div></td></tr>';
                    }
                }

                return $html . $out;
            } catch (\Throwable) {
                return $html;
            }
        }, 15);

        $manager->events()->listen('account.profile_gaming_extra', static function (string $html, array $user, App $app): string {
            $uid = (int)($user['id'] ?? 0);
            $db = $app->db();
            $e = static fn(mixed $v): string => Security::escape($v);
            try {
                SquadService::ensureSchema($db);
                $cfg = SquadService::getConfig($app->config());
                if (empty($cfg['allow_profile_edit'])) {
                    return $html;
                }
                $games = $db->fetchAll('SELECT * FROM ' . $db->table('plug_squad_games') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');
                if ($games === []) {
                    return $html;
                }
                $myRows = $uid > 0
                    ? $db->fetchAll('SELECT game_id FROM ' . $db->table('plug_squad_user_games') . ' WHERE user_id = ?', [$uid])
                    : [];
                $myMap = [];
                foreach ($myRows as $mr) {
                    $myMap[(int)$mr['game_id']] = true;
                }
                $out = '<div class="mnc-uc-subhead">Gespielte Spiele (Memberliste)</div>'
                    . '<div class="mnc-uc-row">'
                    . '<div class="mnc-uc-label">Meine Clan-Spiele<small>W&auml;hlen Sie aus, welche Spiele Sie aktiv spielen (Anzeige in der Memberliste, Statistik &amp; im Profil).</small></div>'
                    . '<div class="mnc-uc-val"><input type="hidden" name="plug_squad_games_submitted" value="1">'
                    . '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:6px;">';
                foreach ($games as $g) {
                    $gid = (int)$g['id'];
                    $chk = !empty($myMap[$gid]) ? ' checked' : '';
                    $lbl = (string)$g['name'];
                    $desc = (string)($g['description'] ?? '');
                    $out .= '<label class="mnc-checkbox" style="padding:5px 8px;border:1px solid var(--mnc-border);border-radius:6px;background:var(--mnc-surface);display:flex;align-items:center;gap:7px;">'
                        . '<input type="checkbox" name="plug_squad_game_ids[]" value="' . $gid . '"' . $chk . '>'
                        . SquadService::renderGameIcon($g, 24)
                        . '<span title="' . $e($desc !== '' ? $desc : $lbl) . '">' . $e($lbl) . '</span></label>';
                }
                return $html . $out . '</div></div></div>';
            } catch (\Throwable) {
                return $html;
            }
        }, 15);

        $manager->events()->listen('account.profile_saved', static function (int $userId, Request $request, App $app): void {
            if ($userId <= 0 || $request->postInt('plug_squad_games_submitted', 0) !== 1) {
                return;
            }
            try {
                $db = $app->db();
                SquadService::ensureSchema($db);
                $cfg = SquadService::getConfig($app->config());
                if (empty($cfg['allow_profile_edit'])) {
                    return;
                }
                $rawIds = $request->post('plug_squad_game_ids', []);
                $selected = is_array($rawIds) ? array_map('intval', $rawIds) : [];
                SquadService::syncUserGames($db, $userId, $selected);
            } catch (\Throwable) {
                // Optionale Spiel-Synchronisierung
            }
        }, 15);

        // 0-Core-Patch Hydration für den Profil-Tab „Squads“
        $manager->events()->listen('layout.after_footer', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App || (string)($ctx['route'] ?? '') !== 'profile') {
                return $html;
            }
            $req = $ctx['request'] ?? null;
            $profId = $req instanceof Request ? $req->getInt('id', 0) : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
            if ($profId <= 0) {
                return $html;
            }
            try {
                $db = $app->db();
                SquadService::ensureSchema($db);
                $cfg = SquadService::getConfig($app->config());
                $e = static fn(mixed $v): string => Security::escape($v);

                $rows = $db->fetchAll(
                    'SELECT s.id AS squad_id, s.name, s.game, s.banner_file, m.position, m.status_text, m.rank_id
                     FROM ' . $db->table('plug_squad_members') . ' m
                     INNER JOIN ' . $db->table('plug_squads') . ' s ON s.id = m.squad_id
                     WHERE m.user_id = ? AND s.is_active = 1
                     ORDER BY s.sorting ASC, s.name ASC',
                    [$profId]
                );
                $userGames = SquadService::userGamesFor($db, $profId);

                $inner = SquadService::sharedCss();
                if ($rows === []) {
                    $inner .= '<p class="mnc-muted">Dieser Benutzer ist derzeit keinem aktiven Clan-Squad zugeordnet.</p>';
                } else {
                    $inner .= '<div style="display:flex;flex-direction:column;gap:8px;margin-bottom:12px;">';
                    foreach ($rows as $r) {
                        $rid = (int)($r['rank_id'] ?? 0);
                        $rkHtml = '';
                        if ($rid > 0 && !empty($cfg['show_ranks'])) {
                            $rk = $db->fetchOne('SELECT * FROM ' . $db->table('plug_squad_ranks') . ' WHERE id = ? LIMIT 1', [$rid]);
                            if (is_array($rk)) {
                                $rkHtml = '<span style="display:inline-flex;align-items:center;gap:6px;">'
                                    . SquadService::renderRankInsignia($rk) . '<span>' . $e($rk['title']) . '</span></span>';
                            }
                        }
                        $inner .= '<div class="mnc-sq-rankcard" style="justify-content:space-between;flex-wrap:wrap;">'
                            . '<div><a href="index.php?route=squads#squad-' . (int)$r['squad_id'] . '"><strong>' . $e($r['name']) . '</strong></a>'
                            . '<div class="mnc-muted" style="font-size:12px;">' . $e($r['position']) . ' &middot; ' . $e($r['status_text']) . '</div></div>'
                            . ($rkHtml !== '' ? '<div>' . $rkHtml . '</div>' : '')
                            . '</div>';
                    }
                    $inner .= '</div>';
                }
                if ($userGames !== []) {
                    $inner .= '<div style="margin-top:8px;"><strong style="font-size:12.5px;display:block;margin-bottom:6px;">Gespielte Spiele (' . count($userGames) . ')</strong>'
                        . '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
                    foreach ($userGames as $g) {
                        $inner .= '<a class="mnc-sq-chip" href="index.php?route=squads&amp;game=' . (int)$g['id'] . '">'
                            . SquadService::renderGameIcon($g, 22) . '<span>' . $e($g['name']) . '</span></a>';
                    }
                    $inner .= '</div></div>';
                }

                $json = json_encode($inner, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                return $html . '<script>(function(){var b=document.getElementById("mnc-prof-squads-body");if(b){b.innerHTML=' . $json . ';}})();</script>';
            } catch (\Throwable) {
                return $html;
            }
        }, 17);
    }

    public function install(Database $db, Config $config): void
    {
        SquadService::ensureSchema($db);

        $faq = new Faq($db);
        if (!$faq->hasPluginEntries('clan-squads')) {
            $catId = $faq->syncPluginCategory('clan-squads', 'Allgemein', false, '', 1, 'guest');
            if ($catId > 0) {
                $faq->seedPluginItem(
                    'clan-squads',
                    $catId,
                    'Clan Regeln?',
                    'Fairplay, Respekt im Team und Spaß am gemeinsamen Spiel stehen bei uns an erster Stelle. Die ausführlichen Clan-Regeln können im ACP unter FAQ angepasst werden.',
                    'Grundregeln für Clan-Mitglieder',
                    20
                );
            }
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_squad_user_games'));
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_squad_members'));
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_squad_games'));
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_squad_ranks'));
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_squads'));
        (new Faq($db))->removePluginEntries('clan-squads');
    }

    private function renderFrontend(Request $request, App $app): Response
    {
        $db = $app->db();
        SquadService::ensureSchema($db);
        $cfg = SquadService::getConfig($app->config());
        $isAdmin = $app->auth()->can('plugin.clan_squads');

        if (empty($cfg['enabled']) && !$isAdmin) {
            return Response::html($app->view()->render('layout', [
                'pageTitle' => 'Memberliste',
                'content' => '<section class="mnc-card"><h1>Memberliste</h1><p class="mnc-muted">Die Memberliste ist derzeit deaktiviert.</p></section>',
            ]));
        }
        if (!SquadService::canView($app, (string)$cfg['min_role'])) {
            return $app->renderError(403, 'Memberliste geschützt', 'Bitte melden Sie sich mit dem erforderlichen Benutzerstatus an, um die Memberliste einzusehen.');
        }

        $view = strtolower(trim($request->getString('view', 'list')));
        if ($view === 'ranks' && !empty($cfg['show_ranks'])) {
            return $this->renderRanksView($app, $cfg);
        }
        if ($view === 'stats' && !empty($cfg['show_stats'])) {
            return $this->renderStatsView($app, $cfg);
        }
        return $this->renderListView($request, $app, $cfg);
    }

    /** @param array<string, mixed> $cfg */
    private function renderListView(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $roster = SquadService::loadRoster($db, true);

        $filterGameId = $request->getInt('game', 0);
        if ($filterGameId > 0 && !isset($roster['games'][$filterGameId])) {
            $filterGameId = 0;
        }
        $openSquadId = $request->getInt('open', 0);

        $clanTag = trim((string)$cfg['clan_tag']);
        $heroTitle = $clanTag !== ''
            ? ('Die Memberliste vom ' . $e($clanTag) . ' Clan')
            : 'Memberliste &amp; Clan-Squads';

        $heroButtons = '<span class="mnc-sq-hbtn" style="cursor:default;">' . count($roster['uniqueUserIds']) . ' Member</span>';
        if (!empty($cfg['show_stats'])) {
            $heroButtons .= '<a class="mnc-sq-hbtn" href="index.php?route=squads&amp;view=stats">Statistik</a>';
        }
        if (!empty($cfg['show_ranks'])) {
            $heroButtons .= '<a class="mnc-sq-hbtn" href="index.php?route=squads&amp;view=ranks">Dienstgrade</a>';
        }

        $html = SquadService::sharedCss()
            . '<div class="mnc-sq-shell" id="mnc-sq-top">'
            . '<div class="mnc-sq-hero">'
            . '<div><div class="mnc-sq-kicker">CLAN &middot; ROSTER &amp; MITGLIEDER</div>'
            . '<h1>' . $heroTitle . '</h1></div>'
            . '<div class="mnc-sq-hero-act">' . $heroButtons . '</div>'
            . '</div>';

        // Nur bei aktivem ?game=ID-Filter (z. B. Klick auf ein Spiel in Tabelle/Legende) einen dezenten Hinweis zum Zurücksetzen anzeigen
        if ($filterGameId > 0 && isset($roster['games'][$filterGameId])) {
            $fg = $roster['games'][$filterGameId];
            $html .= '<div class="mnc-sq-chipbar" style="justify-content:space-between;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-radius:8px;padding:7px 12px;">'
                . '<span style="display:inline-flex;align-items:center;gap:7px;font-size:12px;">'
                . SquadService::renderGameIcon($fg, 22)
                . '<span>Gefiltert nach Spiel: <strong>' . $e((string)($fg['description'] ?: $fg['name'])) . '</strong></span></span>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=squads">Filter zur&uuml;cksetzen</a>'
                . '</div>';
        }

        $showRanks = !empty($cfg['show_ranks']);
        $iconH = max(20, min(52, (int)$cfg['icon_height']));

        if ($roster['squads'] === []) {
            $html .= '<section class="mnc-card"><p class="mnc-muted" style="margin:0;">Noch keine aktiven Squads eingerichtet.</p></section>';
        } else {
            foreach ($roster['squads'] as $sq) {
                $sid = (int)$sq['id'];
                $allMembers = $roster['membersBySquad'][$sid] ?? [];
                $members = [];
                foreach ($allMembers as $m) {
                    $uid = (int)$m['user_id'];
                    if ($filterGameId > 0) {
                        $uGids = $roster['userGames'][$uid] ?? [];
                        if (!in_array($filterGameId, $uGids, true)) {
                            continue;
                        }
                    }
                    $members[] = $m;
                }
                if ($filterGameId > 0 && $members === []) {
                    continue;
                }

                $collapsible = !empty($cfg['collapsible_enabled']) && !empty($sq['is_collapsible']);
                $bannerHtml = SquadService::renderSquadBanner($sq, count($members), $collapsible);

                $descHtml = trim((string)($sq['description'] ?? '')) !== ''
                    ? '<div style="padding:7px 12px;font-size:12px;color:var(--mnc-muted);border-bottom:1px solid var(--mnc-border);background:var(--mnc-surface-alt,#f8fafc);">' . $e($sq['description']) . '</div>'
                    : '';

                $colspan = $showRanks ? 9 : 8;
                $tbody = '';
                if ($members === []) {
                    $tbody = '<tr><td colspan="' . $colspan . '" class="mnc-sq-empty">Noch keine Mitglieder in diesem Squad zugewiesen.</td></tr>';
                } else {
                    foreach ($members as $m) {
                        $uid = (int)$m['user_id'];
                        $uname = (string)$m['username'];
                        $profUrl = 'index.php?route=profile&id=' . $uid;
                        $nameHtml = $sc->renderUsername($uname, (string)$m['role_slug'], 'body', $profUrl, !empty($m['is_main_admin']));

                        $pos = trim((string)($m['position'] ?? ''));
                        $stxt = trim((string)($m['status_text'] ?? ''));
                        $statusBadge = $pos !== '' ? $pos : ($stxt !== '' ? $stxt : 'Member');

                        // Games cell
                        $gCells = '';
                        foreach ($roster['userGames'][$uid] ?? [] as $gid) {
                            if (isset($roster['games'][$gid])) {
                                $gCells .= '<a href="index.php?route=squads&amp;game=' . $gid . '" style="text-decoration:none;display:inline-block;">'
                                    . SquadService::renderGameIcon($roster['games'][$gid], $iconH) . '</a>';
                            }
                        }
                        if ($gCells === '' && trim((string)($sq['game'] ?? '')) !== '') {
                            $gCells = '<span class="mnc-sq-game-pill">' . $e($sq['game']) . '</span>';
                        } elseif ($gCells === '') {
                            $gCells = '<span class="mnc-muted" style="font-size:11px;">&mdash;</span>';
                        }

                        // eM cell
                        $emailOk = !empty($m['email_visible']) && trim((string)($m['email'] ?? '')) !== '';
                        $emCell = $emailOk
                            ? '<a class="mnc-sq-ico is-ok" href="mailto:' . $e($m['email']) . '" title="E-Mail an ' . $e($uname) . '">' . SquadService::svgIcon('mail', 13) . '</a>'
                            : '<span class="mnc-sq-ico is-no" title="E-Mail nicht &ouml;ffentlich">' . SquadService::svgIcon('x', 13) . '</span>';

                        // PN cell
                        $pmOk = ((string)($m['pm_allow'] ?? 'all')) !== 'none';
                        $pnCell = $pmOk
                            ? '<a class="mnc-sq-ico is-ok" href="index.php?route=pm-compose&amp;to=' . rawurlencode($uname) . '" title="Private Nachricht an ' . $e($uname) . '">' . SquadService::svgIcon('pm', 13) . '</a>'
                            : '<span class="mnc-sq-ico is-no" title="Keine privaten Nachrichten">' . SquadService::svgIcon('x', 13) . '</span>';

                        // DG cell
                        $rid = (int)($m['rank_id'] ?? 0);
                        $dgCell = '';
                        if ($showRanks) {
                            if ($rid > 0 && isset($roster['ranks'][$rid])) {
                                $dgCell = '<td style="text-align:center;"><a href="index.php?route=squads&amp;view=ranks#rank-' . $rid . '" style="text-decoration:none;">'
                                    . SquadService::renderRankInsignia($roster['ranks'][$rid]) . '</a></td>';
                            } else {
                                $dgCell = '<td style="text-align:center;"><span class="mnc-muted">&mdash;</span></td>';
                            }
                        }

                        $tbody .= '<tr>'
                            . '<td style="width:48px;"><a href="' . $e($profUrl) . '">' . SquadService::renderAvatar($m) . '</a></td>'
                            . '<td><strong>' . $nameHtml . '</strong></td>'
                            . '<td style="text-align:center;"><span class="mnc-sq-role">' . $e($statusBadge) . '</span></td>'
                            . '<td><div class="mnc-sq-games">' . $gCells . '</div></td>'
                            . '<td style="text-align:center;">' . SquadService::renderCountryBadge((string)($m['country_code'] ?? ''), (string)($m['region'] ?? '')) . '</td>'
                            . '<td style="text-align:center;">' . SquadService::renderMessengerCell($m) . '</td>'
                            . '<td style="text-align:center;">' . $emCell . '</td>'
                            . '<td style="text-align:center;">' . $pnCell . '</td>'
                            . $dgCell
                            . '</tr>';
                    }
                }

                if ($members === []) {
                    $tableHtml = $descHtml
                        . '<div class="mnc-sq-empty">Derzeit keine Mitglieder in dieser Gruppe.</div>';
                } else {
                    $tableHtml = $descHtml
                        . '<table class="mnc-sq-tbl"><thead><tr>'
                        . '<th>Avatar</th>'
                        . '<th style="text-align:left;">Nickname</th>'
                        . '<th>Status</th>'
                        . '<th>Games</th>'
                        . '<th>Land</th>'
                        . '<th>Messenger</th>'
                        . '<th title="E-Mail">eM</th>'
                        . '<th title="Private Nachricht">PN</th>'
                        . ($showRanks ? '<th title="Dienstgrad">DG</th>' : '')
                        . '</tr></thead><tbody>' . $tbody . '</tbody></table>'
                        . (!empty($sq['back_link']) ? '<div style="padding:6px 12px;text-align:right;font-size:11.5px;border-top:1px solid var(--mnc-border);"><a href="#mnc-sq-top">&uarr; Nach oben</a></div>' : '');
                }

                if ($collapsible) {
                    $isOpen = ($filterGameId > 0 || $openSquadId === $sid) ? ' open' : '';
                    $html .= '<details class="mnc-sq-box" id="squad-' . $sid . '"' . $isOpen . '>'
                        . '<summary>' . $bannerHtml . '</summary>'
                        . $tableHtml
                        . '</details>';
                } else {
                    $html .= '<section class="mnc-sq-box" id="squad-' . $sid . '">'
                        . $bannerHtml
                        . $tableHtml
                        . '</section>';
                }
            }
        }

        // Spiele-Legende (1:1 mit Member-Zähler-Pill + Fußzeile Statistik / Legende der Dienstgrade)
        if (!empty($cfg['show_legend']) && $roster['games'] !== []) {
            $memberSet = array_flip($roster['uniqueUserIds']);
            $memGameCnt = [];
            foreach ($roster['userGames'] as $uid => $gids) {
                if (!isset($memberSet[$uid])) {
                    continue;
                }
                foreach ($gids as $gid) {
                    $memGameCnt[$gid] = ($memGameCnt[$gid] ?? 0) + 1;
                }
            }
            $legItems = '';
            foreach ($roster['games'] as $gid => $g) {
                $cnt = (int)($memGameCnt[$gid] ?? 0);
                $legItems .= '<a class="mnc-sq-legitem" href="index.php?route=squads&amp;game=' . $gid . '" title="' . $e((string)($g['description'] ?: $g['name'])) . '">'
                    . SquadService::renderGameIcon($g, 28)
                    . '<span style="display:flex;flex-direction:column;gap:2px;"><strong>' . $e($g['name']) . '</strong>'
                    . '<span class="mnc-pill ' . ($cnt > 0 ? 'mnc-pill-ok' : '') . '" style="font-size:10px;padding:1px 6px;width:fit-content;">' . $cnt . ' Member</span>'
                    . '</span></a>';
            }
            $footLinks = '';
            if (!empty($cfg['show_stats']) || !empty($cfg['show_ranks'])) {
                $footLinks = '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 14px;border-top:1px solid var(--mnc-border);background:var(--mnc-surface-alt,#f8fafc);font-size:12px;">'
                    . (!empty($cfg['show_stats']) ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=squads&amp;view=stats">Statistik</a>' : '<span></span>')
                    . (!empty($cfg['show_ranks']) ? '<a class="mnc-btn mnc-btn-sm" href="index.php?route=squads&amp;view=ranks">Legende der Dienstgrade &rarr;</a>' : '')
                    . '</div>';
            }
            $html .= '<section class="mnc-sq-panel">'
                . '<div class="mnc-sq-phead"><span>Legende</span>'
                . '<span class="mnc-pill" style="font-size:10.5px;">' . count($roster['games']) . ' Spiele</span></div>'
                . '<div class="mnc-sq-legend">' . $legItems . '</div>'
                . $footLinks
                . '</section>';
        }

        $html .= '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => $clanTag !== '' ? ('Memberliste – ' . $clanTag) : 'Memberliste & Squads',
            'content' => $html,
        ]));
    }

    /** @param array<string, mixed> $cfg */
    private function renderRanksView(App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $ranks = $db->fetchAll('SELECT * FROM ' . $db->table('plug_squad_ranks') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');

        $cards = '';
        $nr = 0;
        foreach ($ranks as $rk) {
            $nr++;
            $rid = (int)$rk['id'];
            $alt = trim((string)($rk['alt_text'] ?? ''));
            $cards .= '<div class="mnc-sq-rankcard" id="rank-' . $rid . '">'
                . SquadService::renderRankInsignia($rk)
                . '<div><div style="font-size:10px;font-weight:800;color:#15803d;letter-spacing:.05em;">RANG #' . $nr . '</div>'
                . '<div style="font-weight:800;font-size:13.5px;">' . $e($rk['title']) . '</div>'
                . ($alt !== '' && $alt !== (string)$rk['title'] ? '<div class="mnc-muted" style="font-size:11px;">' . $e($alt) . '</div>' : '')
                . '</div></div>';
        }

        $html = SquadService::sharedCss()
            . '<div class="mnc-sq-shell">'
            . '<div class="mnc-sq-hero">'
            . '<div><div class="mnc-sq-kicker">CLAN &middot; DIENSTGRADE</div>'
            . '<h1>Legende der Dienstgrade</h1></div>'
            . '<div class="mnc-sq-hero-act">'
            . '<span class="mnc-sq-hbtn" style="cursor:default;">' . count($ranks) . ' Dienstgrade</span>'
            . '<a class="mnc-sq-hbtn" href="index.php?route=squads">&larr; Zur&uuml;ck zur Memberliste</a>'
            . (!empty($cfg['show_stats']) ? '<a class="mnc-sq-hbtn" href="index.php?route=squads&amp;view=stats">Statistik</a>' : '')
            . '</div></div>'
            . ($cards !== ''
                ? '<div class="mnc-sq-rankgrid">' . $cards . '</div>'
                : '<section class="mnc-card"><p class="mnc-muted" style="margin:0;">Noch keine Dienstgrade eingerichtet.</p></section>')
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Legende der Dienstgrade – Memberliste',
            'content' => $html,
        ]));
    }

    /** @param array<string, mixed> $cfg */
    private function renderStatsView(App $app, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $roster = SquadService::loadRoster($db, true);

        $memberIds = $roster['uniqueUserIds'];
        $memberSet = array_flip($memberIds);
        $totalMembers = count($memberIds);

        $allUsers = $db->fetchAll('SELECT id, avatar_path FROM ' . $db->table('users') . ' WHERE status = 1');
        $totalAll = count($allUsers);
        $memberWithAv = 0;
        $memberNoAv = 0;
        $userWithAv = 0;
        $userNoAv = 0;
        $regOnly = 0;

        foreach ($allUsers as $u) {
            $uid = (int)$u['id'];
            $hasAv = trim((string)($u['avatar_path'] ?? '')) !== '';
            if (isset($memberSet[$uid])) {
                if ($hasAv) {
                    $memberWithAv++;
                } else {
                    $memberNoAv++;
                }
            } else {
                $regOnly++;
                if ($hasAv) {
                    $userWithAv++;
                } else {
                    $userNoAv++;
                }
            }
        }
        $totalWithAv = $memberWithAv + $userWithAv;

        // Einzelspiel-Statistik: getrennt nach Clan-Membern & allen registrierten Usern
        $gameMemberCnt = [];
        $gameUserCnt = [];
        foreach ($roster['games'] as $gid => $_) {
            $gameMemberCnt[$gid] = 0;
            $gameUserCnt[$gid] = 0;
        }
        foreach ($roster['userGames'] as $uid => $gids) {
            $isMem = isset($memberSet[$uid]);
            foreach ($gids as $gid) {
                if (!isset($gameUserCnt[$gid])) {
                    continue;
                }
                $gameUserCnt[$gid]++;
                if ($isMem) {
                    $gameMemberCnt[$gid]++;
                }
            }
        }

        $maxMemGame = max(1, ...array_values($gameMemberCnt ?: [1]));
        $maxUsrGame = max(1, ...array_values($gameUserCnt ?: [1]));

        $renderGameGrid = static function (array $games, array $counts, int $maxVal, int $denom, string $unit) use ($e): string {
            if ($games === []) {
                return '<div class="mnc-sq-empty">Noch keine Spiele konfiguriert.</div>';
            }
            $out = '<div class="mnc-sq-statgrid">';
            foreach ($games as $gid => $g) {
                $cnt = (int)($counts[$gid] ?? 0);
                $barPct = (int)round(($cnt / max(1, $maxVal)) * 100);
                $sharePct = $denom > 0 ? round(($cnt / $denom) * 100, 1) : 0.0;
                $label = trim((string)($g['description'] ?: $g['name']));
                $out .= '<div class="mnc-sq-statrow">'
                    . '<div class="mnc-sq-stattop">'
                    . '<a href="index.php?route=squads&amp;game=' . $gid . '" style="display:inline-flex;align-items:center;gap:7px;text-decoration:none;color:inherit;font-weight:700;">'
                    . SquadService::renderGameIcon($g, 24)
                    . '<span>' . $e($label) . '</span></a>'
                    . '<span style="white-space:nowrap;font-weight:700;color:#15803d;">' . $cnt . ' ' . $e($unit) . ' <small class="mnc-muted">(' . number_format($sharePct, 1, ',', '.') . '%)</small></span>'
                    . '</div>'
                    . '<div class="mnc-sq-bar"><div style="width:' . $barPct . '%;"></div></div>'
                    . '</div>';
            }
            return $out . '</div>';
        };

        $detailRows = [
            ['Gesamt Member', $totalMembers],
            ['Registrierte User', $regOnly],
            ['Gesamt registriert', $totalAll],
            ['Member mit Avatar', $memberWithAv],
            ['Member ohne Avatar', $memberNoAv],
            ['User mit Avatar', $userWithAv],
            ['User ohne Avatar', $userNoAv],
        ];
        $detHtml = '';
        foreach ($detailRows as [$lbl, $val]) {
            $detHtml .= '<tr><td style="font-weight:600;">' . $e($lbl) . '</td><td style="text-align:right;font-weight:800;width:110px;">' . (int)$val . '</td></tr>';
        }

        $html = SquadService::sharedCss()
            . '<div class="mnc-sq-shell">'
            . '<div class="mnc-sq-hero">'
            . '<div><div class="mnc-sq-kicker">CLAN &middot; STATISTIK</div>'
            . '<h1>Allgemein</h1></div>'
            . '<div class="mnc-sq-hero-act">'
            . '<a class="mnc-sq-hbtn" href="index.php?route=squads">&larr; Zur&uuml;ck zur Memberliste</a>'
            . (!empty($cfg['show_ranks']) ? '<a class="mnc-sq-hbtn" href="index.php?route=squads&amp;view=ranks">Dienstgrade</a>' : '')
            . '</div></div>'
            . '<div class="mnc-sq-kpis">'
            . '<div class="mnc-sq-kpi is-ok"><div class="mnc-sq-kpiv">' . $totalMembers . '</div><div class="mnc-sq-kpil">Clan-Member</div></div>'
            . '<div class="mnc-sq-kpi"><div class="mnc-sq-kpiv">' . $regOnly . '</div><div class="mnc-sq-kpil">Reg. Benutzer</div></div>'
            . '<div class="mnc-sq-kpi is-ok"><div class="mnc-sq-kpiv">' . $totalAll . '</div><div class="mnc-sq-kpil">Gesamt</div></div>'
            . '<div class="mnc-sq-kpi is-warn"><div class="mnc-sq-kpiv">' . $totalWithAv . '</div><div class="mnc-sq-kpil">Mit Avatar</div></div>'
            . '</div>'
            . '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-phead"><span>Benutzer- &amp; Avatar-Details</span><small class="mnc-muted">Alle aktiven Benutzerkonten</small></div>'
            . '<table class="mnc-sq-tbl is-kv"><tbody>' . $detHtml . '</tbody></table>'
            . '</section>'
            . '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-phead"><span>Games Member</span><small class="mnc-muted">' . count($roster['games']) . ' Spiele &middot; Basis: ' . $totalMembers . ' Clan-Member</small></div>'
            . $renderGameGrid($roster['games'], $gameMemberCnt, $maxMemGame, $totalMembers, 'Member')
            . '</section>'
            . '<section class="mnc-sq-panel">'
            . '<div class="mnc-sq-phead"><span>Games User</span><small class="mnc-muted">' . count($roster['games']) . ' Spiele &middot; Basis: ' . $totalAll . ' Benutzer gesamt</small></div>'
            . $renderGameGrid($roster['games'], $gameUserCnt, $maxUsrGame, $totalAll, 'User')
            . '</section>'
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Statistik – Memberliste',
            'content' => $html,
        ]));
    }
}
