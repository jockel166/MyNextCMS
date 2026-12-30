<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanTournaments;

require_once __DIR__ . '/TournamentService.php';
require_once __DIR__ . '/TournamentFrontendRenderer.php';
require_once __DIR__ . '/TournamentAdminRenderer.php';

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

/**
 * 1-Klick-AddOn #16: Turniermanager 2.0 (100 % Clean-Room, 0 Core-Patches).
 * Vorrunde (Gruppen A–H), K.o.-Bracket (Achtelfinale bis Finale & Platz 3), Team-/Einzelspieler-
 * Bewerbungen, Auslosung & Countdown, Druckansicht, Statistik, Custom-Profilfelder, Fehlversuche-
 * Schutz, Navboxen („Turnier neu“, „Turnier alt“, „Turniere“), Profil-Tab „Turniere“,
 * Kalender-Anbindung & 8-Tab-Smaragd-ACP.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.clan_tournaments', 'Turniere, Vorrunden, K.o.-Brackets, Bewerber & Stammdaten verwalten');
        $manager->registerAdminMenuGroup('clan_tournaments', 'Turniermanager', 'award', 60);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments', 'Turniere verwalten', 'layers', 'plugin.clan_tournaments', 10);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments&tab=teams', 'Teams & Spieler', 'users', 'plugin.clan_tournaments', 20);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments&tab=dropdowns', 'Spiele, Maps & Server', 'globe', 'plugin.clan_tournaments', 30);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments&tab=config', 'Konfiguration', 'settings', 'plugin.clan_tournaments', 40);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments&tab=fields', 'Profilfelder', 'file-text', 'plugin.clan_tournaments', 50);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments&tab=locks', 'Fehlversuche', 'lock', 'plugin.clan_tournaments', 60);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments&tab=stats', 'Statistik', 'bar-chart', 'plugin.clan_tournaments', 70);
        $manager->registerAdminMenu('clan_tournaments', 'clan-tournaments&tab=manual', 'Anleitung', 'book', 'plugin.clan_tournaments', 80);

        // Frontend-Routen
        $manager->frontendRouter()->add('tournaments', static fn(Request $r, App $app): Response => TournamentFrontendRenderer::render($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('tournament-join', fn(Request $r, App $app): Response => $this->handleLegacyJoin($r, $app), ['POST']);

        // ACP-Route
        $manager->adminRouter()->add('clan-tournaments', static fn(Request $r, AdminApp $admin): Response => TournamentAdminRenderer::handle($r, $admin), ['GET', 'POST'], 'plugin.clan_tournaments');

        // 3 Seitenbox-Widgets („Turnier neu“ als Haupt-Widget, plus „Turnier alt“ & „Turniere“)
        $manager->registerWidget('clan_tournaments_box', 'Turnier neu', static function (array $wCfg, string $zone, ?App $app = null): string {
            if ($app === null) {
                return '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=tournaments">Zu den Turnieren</a>';
            }
            return TournamentFrontendRenderer::renderWidget($app, 'new');
        }, 'right');

        $manager->registerWidget('clan_tournaments_old_box', 'Turnier alt', static function (array $wCfg, string $zone, ?App $app = null): string {
            if ($app === null) {
                return '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments&amp;view=old">Abgeschlossene Turniere</a>';
            }
            return TournamentFrontendRenderer::renderWidget($app, 'old');
        }, 'right');

        $manager->registerWidget('clan_tournaments_all_box', 'Turniere', static function (array $wCfg, string $zone, ?App $app = null): string {
            if ($app === null) {
                return '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments">Alle Turniere</a>';
            }
            return TournamentFrontendRenderer::renderWidget($app, 'all');
        }, 'right');

        // Profil-Tab „Turniere“ + 0-Core-Patch Hydration
        $manager->registerProfileTab('tournaments', 'Turniere', static function (array $profile): string {
            $uid = (int)($profile['id'] ?? 0);
            $uname = Security::escape((string)($profile['username'] ?? ''));
            return '<div id="mnc-prof-tourneys-slot" data-mnc-tourney-uid="' . $uid . '">'
                . '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">'
                . '<h2 style="margin:0;">Turniere von ' . $uname . '</h2>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments">Alle Turniere</a></div>'
                . '<div id="mnc-prof-tourneys-body"><p class="mnc-muted">Turnier-Teilnahmen werden geladen …</p></div>'
                . '</div>';
        }, 'layers');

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
                TournamentService::ensureSchema($db);
                $uname = (string)($db->fetchValue('SELECT username FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$profId]) ?? '');
                if ($uname === '') {
                    return $html;
                }
                $inner = TournamentFrontendRenderer::renderProfileTabHtml($db, $profId, $uname);
                $json = json_encode($inner, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                return $html . '<script>(function(){var b=document.getElementById("mnc-prof-tourneys-body");if(b){b.innerHTML=' . $json . ';}})();</script>';
            } catch (\Throwable) {
                return $html;
            }
        }, 20);
    }

    public function install(Database $db, Config $config): void
    {
        TournamentService::ensureSchema($db);
        if ($config->get(TournamentService::CONFIG_KEY, null) === null) {
            TournamentService::saveConfig($db, $config, TournamentService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        foreach ([
            'plug_tournament_locks',
            'plug_tournament_fields',
            'plug_tournament_locations',
            'plug_tournament_maps',
            'plug_tournament_games',
            'plug_tournament_draws',
            'plug_tournament_players',
            'plug_tournament_matches',
            'plug_tournament_entries',
            'plug_tournaments',
        ] as $tbl) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table($tbl));
        }
        $db->delete('config', ['config_key' => TournamentService::CONFIG_KEY]);
    }

    /**
     * Abwärtskompatibler Schnell-Anmelde-Endpunkt (?route=tournament-join, Test #47).
     */
    private function handleLegacyJoin(Request $request, App $app): Response
    {
        $user = $app->auth()->user();
        if ($user === null) {
            return Response::redirect('index.php?route=login');
        }
        $db = $app->db();
        TournamentService::ensureSchema($db);
        $tid = $request->postInt('tournament_id', 0);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
        if ($t === null) {
            return Response::redirect('index.php?route=tournaments');
        }
        if ((string)$t['status'] !== 'open') {
            Session::flash('danger', 'Die Anmeldung für dieses Turnier ist bereits geschlossen.');
            return Response::redirect('index.php?route=tournaments&id=' . $tid);
        }
        $cnt = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ?', [$tid]);
        if ($cnt >= TournamentService::maxParticipantsFor($t)) {
            Session::flash('danger', 'Dieses Turnier ist leider bereits voll belegt.');
            return Response::redirect('index.php?route=tournaments&id=' . $tid);
        }
        $name = mb_substr(trim($request->postString('participant_name', (string)$user['username'])), 0, 120);
        if ($name === '') {
            $name = (string)$user['username'];
        }
        $dup = $db->fetchValue(
            'SELECT id FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? AND (user_id = ? OR LOWER(participant_name) = LOWER(?)) LIMIT 1',
            [$tid, (int)$user['id'], $name]
        );
        if ($dup !== null) {
            Session::flash('danger', 'Du bzw. dieser Teilnehmername ist bereits angemeldet.');
            return Response::redirect('index.php?route=tournaments&id=' . $tid);
        }
        $db->insert('plug_tournament_entries', [
            'tournament_id'      => $tid,
            'user_id'            => (int)$user['id'],
            'participant_name'   => $name,
            'nick'               => (string)$user['username'],
            'seed'               => $cnt + 1,
            'checked_in'         => 1,
            'created_at'         => time(),
            'is_active'          => 1,
            'is_locked'          => 0,
            'info_text'          => '',
            'team_players_json'  => '',
            'custom_fields_json' => '',
        ]);
        Session::flash('success', 'Erfolgreich als "' . $name . '" zum Turnier angemeldet!');
        return Response::redirect('index.php?route=tournaments&id=' . $tid);
    }
}
