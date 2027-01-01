<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ExtendedStatus;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;

/**
 * 1-Klick-AddOn #25: Erweiterte Status-Navbox 2.0 (100 % Clean-Room, 0 Core-Patches).
 *
 * Routen & Integrationen:
 *  - Seitenbox-Widget `extended_status_box` („Status – Erweitert“, 5 klappbare Akkordeon-Sektionen)
 *  - Frontend-Detailseite `?route=status-details` (14-Tage-Besucherchart, KPIs, Online-Liste & Content-Stats)
 *  - ACP-Verwaltung unter Statistiken → „Erweiterte Status-Box“ (`?route=extended-status-admin`)
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        require_once __DIR__ . '/StatusService.php';
        require_once __DIR__ . '/StatusRenderer.php';

        $manager->registerPermission('plugin.extended_status', 'Erweiterte Status-Navbox verwalten');
        $manager->registerAdminMenu('stats', 'extended-status-admin', 'Erweiterte Status-Box', 'bar-chart', 'plugin.extended_status', 30);

        $manager->adminRouter()->add(
            'extended-status-admin',
            fn(Request $r, AdminApp $admin): Response => StatusRenderer::handleAdmin($r, $admin),
            ['GET', 'POST'],
            'plugin.extended_status'
        );

        $manager->frontendRouter()->add(
            'status-details',
            fn(Request $r, App $app): Response => $this->handleDetails($app),
            ['GET']
        );

        $bootedApp = null;
        $manager->events()->listen('app.booted', static function (mixed $v, array $ctx = []) use (&$bootedApp): mixed {
            if (($ctx['app'] ?? null) instanceof App) {
                $bootedApp = $ctx['app'];
            }
            return $v;
        }, 50);

        $manager->events()->listen('auth.logged_in', static function (mixed $payload) use (&$bootedApp): void {
            if ($bootedApp instanceof App && is_array($payload)) {
                StatusService::recordUserActivity($bootedApp, $payload);
            }
        }, 50);

        $manager->events()->listen('layout.before_header', static function (mixed $html) use (&$bootedApp): mixed {
            if ($bootedApp instanceof App) {
                StatusService::recordUserActivity($bootedApp);
            }
            return $html;
        }, 50);

        $manager->registerWidget(
            'extended_status_box',
            'Status (Erweitert)',
            static function (array $wCfg, string $zone, ?App $app = null): string {
                if (!$app instanceof App) {
                    return '';
                }
                $cfg = StatusService::loadConfig($app->config());
                if (empty($cfg['active'])) {
                    return '';
                }
                return StatusRenderer::renderNavbox($app, $cfg, $zone);
            },
            'left'
        );
    }

    public function install(Database $db, Config $config): void
    {
        require_once __DIR__ . '/StatusService.php';
        StatusService::saveConfig($db, $config, StatusService::defaultConfig());
    }

    public function uninstall(Database $db, Config $config): void
    {
        require_once __DIR__ . '/StatusService.php';
        StatusService::saveConfig($db, $config, ['active' => false]);
    }

    private function handleDetails(App $app): Response
    {
        $cfg = StatusService::loadConfig($app->config());
        if (empty($cfg['active']) && !$app->auth()->can('plugin.extended_status')) {
            return $app->renderError(404, 'Deaktiviert', 'Die erweiterte Statistik-Detailseite ist derzeit nicht aktiv.');
        }
        if (!$app->auth()->hasMinRole((string)$cfg['details_min_role'])) {
            return $app->renderError(403, 'Zugriff verweigert', 'Bitte melde dich an, um die ausführlichen Portal-Statistiken anzuzeigen.');
        }

        $html = StatusRenderer::renderDetailsPage($app, $cfg);
        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Portal-Status & Besucher-Statistiken',
            'content' => $html,
        ]));
    }
}
