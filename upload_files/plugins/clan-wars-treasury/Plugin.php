<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanWarsTreasury;

require_once __DIR__ . '/WarTreasuryService.php';
require_once __DIR__ . '/WarFrontendRenderer.php';
require_once __DIR__ . '/WarAdminRenderer.php';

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
 * 1-Klick-AddOn #15: Warplaner & Clankasse 2.0 (100 % Clean-Room, 0 Core-Patches).
 * Vollständiger 1:1 Funktionsumfang: Clanwars & Match-Center (Runden, Maps, Screenshots,
 * Lineup, Gegner-Mail), Statistik, FightUs, JoinUs, Kartenpool, War-Squads, Cent-genaue
 * Clankasse (Jahresbilanz & Freiwillige Einzahlung), Navbox „Wars“, Profil-Tab „War Infos“,
 * Kalender-Anbindung & 8-Tab-ACP.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.clan_wars', 'Clanwars, Anfragen, Bewerbungen & Maps verwalten');
        $manager->registerPermission('plugin.clan_treasury', 'Clankasse verwalten und Buchungen erfassen');

        $manager->registerAdminMenuGroup('clan_wars', 'Warplaner', 'shield', 50);
        $manager->registerAdminMenu('clan_wars', 'clan-wars', 'Clanwars & Anfragen', 'shield', 'plugin.clan_wars', 10);
        $manager->registerAdminMenu('clan_wars', 'clan-wars&tab=applications', 'Bewerbungen (Join-Us)', 'users', 'plugin.clan_wars', 20);
        $manager->registerAdminMenu('clan_wars', 'clan-treasury', 'Clankasse', 'bar-chart', 'plugin.clan_treasury', 30);
        $manager->registerAdminMenu('clan_wars', 'clan-wars&tab=dropdowns', 'Spiele, Squads & Server', 'image', 'plugin.clan_wars', 40);
        $manager->registerAdminMenu('clan_wars', 'clan-wars&tab=maps', 'Maps verwalten', 'folder', 'plugin.clan_wars', 50);
        $manager->registerAdminMenu('clan_wars', 'clan-wars&tab=joinus_fields', 'Join-Us Felder', 'file-text', 'plugin.clan_wars', 60);
        $manager->registerAdminMenu('clan_wars', 'clan-wars&tab=fightus_fields', 'Eigene Felder', 'edit', 'plugin.clan_wars', 70);
        $manager->registerAdminMenu('clan_wars', 'clan-wars&tab=mail', 'Rundmail', 'mail', 'plugin.clan_wars', 80);
        $manager->registerAdminMenu('clan_wars', 'clan-wars&tab=config', 'Konfiguration', 'settings', 'plugin.clan_wars', 90);

        // Frontend-Routen
        $manager->frontendRouter()->add('wars', static fn(Request $r, App $app): Response => WarFrontendRenderer::renderWars($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('war-lineup', fn(Request $r, App $app): Response => $this->handleLineup($r, $app), ['POST']);
        $manager->frontendRouter()->add('war-stats', static fn(Request $r, App $app): Response => WarFrontendRenderer::renderStats($r, $app), ['GET']);
        $manager->frontendRouter()->add('war-fightus', static fn(Request $r, App $app): Response => WarFrontendRenderer::renderFightUs($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('war-joinus', static fn(Request $r, App $app): Response => WarFrontendRenderer::renderJoinUs($r, $app), ['GET', 'POST']);
        $manager->frontendRouter()->add('war-maps', static fn(Request $r, App $app): Response => WarFrontendRenderer::renderMaps($r, $app), ['GET']);
        $manager->frontendRouter()->add('war-squads', static fn(Request $r, App $app): Response => WarFrontendRenderer::renderSquads($r, $app), ['GET']);
        $manager->frontendRouter()->add('treasury', static fn(Request $r, App $app): Response => WarFrontendRenderer::renderTreasury($r, $app), ['GET', 'POST']);

        // ACP-Routen
        $manager->adminRouter()->add('clan-wars', static fn(Request $r, AdminApp $admin): Response => WarAdminRenderer::handleWars($r, $admin), ['GET', 'POST'], 'plugin.clan_wars');
        $manager->adminRouter()->add('clan-treasury', static fn(Request $r, AdminApp $admin): Response => WarAdminRenderer::handleTreasury($r, $admin), ['GET', 'POST'], 'plugin.clan_treasury');

        // Rechte Seitenbox „Wars“
        $manager->registerWidget('clan_wars_box', 'Wars', static function (array $wCfg, string $zone, ?App $app = null): string {
            if ($app === null) {
                return '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=wars">Zum Warplaner</a>';
            }
            return WarFrontendRenderer::renderWidget($app);
        }, 'right');

        // Profil-Tab „War Infos“ + 0-Core-Patch Hydration
        $manager->registerProfileTab('wars', 'War Infos', static function (array $profile): string {
            $uid = (int)($profile['id'] ?? 0);
            $uname = Security::escape((string)($profile['username'] ?? ''));
            return '<div id="mnc-prof-wars-slot" data-mnc-war-uid="' . $uid . '">'
                . '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">'
                . '<h2 style="margin:0;">War-Statistik von ' . $uname . '</h2>'
                . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=wars">Alle Clanwars</a></div>'
                . '<div id="mnc-prof-wars-body"><p class="mnc-muted">Alle Clanwar-Ergebnisse sind im '
                . '<a href="index.php?route=wars">Warplaner</a> einsehbar.</p></div>'
                . '</div>';
        }, 'shield');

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
                WarTreasuryService::ensureSchema($db);
                $uname = (string)($db->fetchValue('SELECT username FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$profId]) ?? '');
                if ($uname === '') {
                    return $html;
                }
                $inner = WarFrontendRenderer::renderProfileTabHtml($db, $profId, $uname);
                $json = json_encode($inner, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                return $html . '<script>(function(){var b=document.getElementById("mnc-prof-wars-body");if(b){b.innerHTML=' . $json . ';}})();</script>';
            } catch (\Throwable) {
                return $html;
            }
        }, 19);
    }

    public function install(Database $db, Config $config): void
    {
        WarTreasuryService::ensureSchema($db);
        if ($config->get(WarTreasuryService::CONFIG_KEY, null) === null) {
            WarTreasuryService::saveConfig($db, $config, WarTreasuryService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        foreach ([
            'plug_war_lineup',
            'plug_war_results',
            'plug_wars',
            'plug_war_games',
            'plug_war_squads',
            'plug_war_matches',
            'plug_war_types',
            'plug_war_locations',
            'plug_war_maps',
            'plug_war_fields',
            'plug_war_join_fields',
            'plug_war_applications',
            'plug_treasury',
        ] as $tbl) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table($tbl));
        }
    }

    private function handleLineup(Request $request, App $app): Response
    {
        $user = $app->auth()->user();
        if ($user === null) {
            return Response::redirect('index.php?route=login');
        }
        $db = $app->db();
        WarTreasuryService::ensureSchema($db);
        $warId = $request->postInt('war_id', 0);
        $status = $request->postString('status', 'yes');
        if ($warId > 0 && in_array($status, ['yes', 'maybe', 'no'], true)) {
            $exists = $db->fetchValue(
                'SELECT id FROM ' . $db->table('plug_war_lineup') . ' WHERE war_id = ? AND user_id = ? LIMIT 1',
                [$warId, (int)$user['id']]
            );
            $data = [
                'status'     => $status,
                'note'       => mb_substr(trim($request->postString('note')), 0, 160),
                'updated_at' => time(),
            ];
            if ($exists !== null) {
                $db->update('plug_war_lineup', $data, ['id' => (int)$exists]);
            } else {
                $data['war_id'] = $warId;
                $data['user_id'] = (int)$user['id'];
                $db->insert('plug_war_lineup', $data);
            }
            Session::flash('success', 'Ihre Lineup-Meldung wurde gespeichert.');
        }
        if ($request->postInt('return_detail', 0) === 1 && $warId > 0) {
            return Response::redirect('index.php?route=wars&id=' . $warId);
        }
        return Response::redirect('index.php?route=wars');
    }
}
