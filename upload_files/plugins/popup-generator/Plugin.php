<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\PopupGenerator;

require_once __DIR__ . '/PopupService.php';
require_once __DIR__ . '/PopupAdminRenderer.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;

/**
 * 1-Klick-AddOn #20: Popup Generator 2.0 (100 % Clean-Room, PHP 8.5, 0 Core-Patches).
 * Benachrichtigungs-Popups für neue PNs (mit HTML5-Audio-Player, 12 Sound-Vorlagen,
 * Lautstärke, Startposition, Endlosschleife & Stummschalten), neue Forenbeiträge
 * sowie Gäste-Registrierung – mit sanftem, langsamem Ausblenden (Fade-Out) beim
 * Bestätigen/Schließen & automatischem Smartphone-Toast.
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.popup_generator', 'Popup Generator & PN-Sounds konfigurieren');
        $manager->registerAdminMenuGroup('popup_generator', 'Popup Generator', 'bell', 125);
        $manager->registerAdminMenu('popup_generator', 'popup-generator', 'Popup Einstellungen', 'bell', 'plugin.popup_generator', 10);

        $manager->adminRouter()->add(
            'popup-generator',
            static fn(Request $r, AdminApp $admin): Response => PopupAdminRenderer::handle($r, $admin),
            ['GET', 'POST'],
            'plugin.popup_generator'
        );

        // Vorherige Besuchszeit beim Anmelden sichern, damit das Foren-Popup direkt nach dem Login neue Beiträge erkennt
        $manager->events()->listen('auth.logged_in', static function (mixed $payload): void {
            if (!is_array($payload)) {
                return;
            }
            $prev = (int)($payload['last_activity_at'] ?? 0);
            if ($prev <= 0) {
                $prev = (int)($payload['last_login_at'] ?? 0);
            }
            if ($prev > 0) {
                $_SESSION['mnc_pop_prev_visit'] = $prev;
            }
        }, 10);

        // Frontend-Popup-Injektion zu 100 % über den Core-Hook (0 Core-Patches!)
        $manager->events()->listen('layout.after_footer', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App) {
                return $html;
            }
            $route = (string)($ctx['route'] ?? '');
            return $html . PopupService::renderFrontendPopup($app, $route);
        }, 30);
    }

    public function install(Database $db, Config $config): void
    {
        PopupService::ensureUploadDir();
        if ($config->get(PopupService::CONFIG_KEY, null) === null) {
            PopupService::saveConfig($db, $config, PopupService::defaultConfig());
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->delete('config', ['config_key' => PopupService::CONFIG_KEY]);
    }
}
