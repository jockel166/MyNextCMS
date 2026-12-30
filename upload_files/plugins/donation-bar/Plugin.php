<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\DonationBar;

require_once __DIR__ . '/DonationService.php';
require_once __DIR__ . '/DonationFrontendRenderer.php';
require_once __DIR__ . '/DonationAdminRenderer.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;

/**
 * 1-Klick-AddOn #17: Spenden & Clankasse 2.0 (100 % Clean-Room, PHP 8.5, 0 Core-Patches).
 * Vollständiger 1:1 Funktionsumfang: Spendenliste & Spendenbarometer (Monatsdeckung,
 * 4 KPI-Kacheln, PayPal-Button, Bankverbindung mit Datenschutz-Schutz, Fixkosten,
 * Jahres-Pills, Sortierung, Pagination, Jahres-/Monatsverlauf, Frontend-Schnellerfassung),
 * gemeinsame Clankasse-Integration, Seitenbox-Widget & 4-Tab-ACP.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.donation_bar', 'Spendenliste, Fixkosten & Clankasse verwalten');

        // 1:1 klappbare ACP-Gruppe „Spenden & Clankasse“ (direkt unter Memberliste, über Warplaner)
        $manager->registerAdminMenuGroup('donation_bar', 'Spenden & Clankasse', 'bar-chart', 45);
        $manager->registerAdminMenu('donation_bar', 'donation-bar', 'Spendenliste', 'bar-chart', 'plugin.donation_bar', 10);
        $manager->registerAdminMenu('donation_bar', 'donation-bar&tab=costs', 'Fixkosten', 'file-text', 'plugin.donation_bar', 20);
        $manager->registerAdminMenu('donation_bar', 'donation-bar&tab=warcash', 'Clankasse', 'shield', 'plugin.donation_bar', 30);
        $manager->registerAdminMenu('donation_bar', 'donation-bar&tab=settings', 'Einstellungen', 'settings', 'plugin.donation_bar', 40);

        // Frontend-Route (GET + POST für Frontend-Schnellerfassung / -Löschung)
        $manager->frontendRouter()->add(
            'donations',
            static fn(Request $r, App $app): Response => DonationFrontendRenderer::renderDonations($r, $app),
            ['GET', 'POST']
        );

        // Standalone-Clankasse-Route nach Plugin-Boot registrieren, falls clan-wars-treasury nicht aktiv ist
        $manager->events()->listen('app.booted', static function (mixed $payload, array $ctx) use ($manager): mixed {
            if (!$manager->frontendRouter()->has('treasury')) {
                $manager->frontendRouter()->add(
                    'treasury',
                    static fn(Request $r, App $app): Response => DonationFrontendRenderer::renderTreasuryFallback($r, $app),
                    ['GET']
                );
            }
            return $payload;
        }, 20);

        // ACP-Route
        $manager->adminRouter()->add(
            'donation-bar',
            static fn(Request $r, AdminApp $admin): Response => DonationAdminRenderer::handle($r, $admin),
            ['GET', 'POST'],
            'plugin.donation_bar'
        );

        // Seitenbox-Widget „Spendenbarometer“
        $manager->registerWidget('donation_bar_box', 'Spendenbarometer', static function (array $cfg, string $zone, ?App $app = null): string {
            if ($app === null) {
                return '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=donations">Zum Spendenbarometer</a>';
            }
            return DonationFrontendRenderer::renderWidget($app);
        }, 'right');

        // Sitemap-Integration (0 Core-Patches)
        $manager->events()->listen('sitemap.community_links', static function (array $links): array {
            $links[] = ['label' => 'Spendenliste & Spendenbarometer', 'url' => 'index.php?route=donations'];
            return $links;
        }, 20);

        // Optionale Zahlungsbox (PayPal + Bankdaten) unter der Clankasse (?route=treasury) injizieren (0 Core-Patches)
        $manager->events()->listen('layout.after_footer', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App || (string)($ctx['route'] ?? '') !== 'treasury') {
                return $html;
            }
            $cfg = DonationService::getConfig($app->config());
            if (empty($cfg['warcash_show_bank'])) {
                return $html;
            }
            $boxHtml = DonationFrontendRenderer::renderPaymentBoxHtml($app, $cfg);
            if ($boxHtml === '') {
                return $html;
            }
            $json = json_encode($boxHtml, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            if ($json === false) {
                return $html;
            }
            return $html . '<script>(function(){var b=document.querySelector(".mnc-wt-body");if(b&&!document.getElementById("mnc-don-tr-pay")){var d=document.createElement("div");d.id="mnc-don-tr-pay";d.innerHTML=' . $json . ';b.appendChild(d);}})();</script>';
        }, 25);
    }

    public function install(Database $db, Config $config): void
    {
        DonationService::ensureSchema($db);
        if ($config->get(DonationService::CONFIG_KEY, null) === null) {
            DonationService::saveConfig($db, $config, DonationService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_donations'));
        $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_donation_costs'));
        // mnc_plug_treasury nur entfernen, wenn clan-wars-treasury NICHT installiert ist
        $warActive = $db->fetchValue(
            'SELECT slug FROM ' . $db->table('plugins') . ' WHERE slug = ? LIMIT 1',
            ['clan-wars-treasury']
        );
        if ($warActive === null) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table('plug_treasury'));
        }
    }

    public static function parseEuroToCents(string $input): int
    {
        return DonationService::parseEuroToCents($input);
    }

    public static function formatCents(int $cents): string
    {
        return DonationService::formatCents($cents);
    }
}
