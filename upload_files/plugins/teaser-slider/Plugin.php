<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\TeaserSlider;

require_once __DIR__ . '/TeaserService.php';
require_once __DIR__ . '/TeaserAdminRenderer.php';

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\PluginInterface;
use MyNextCMS\Core\PluginManager;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;

/**
 * 1-Klick-AddOn #19: Teaser-Slider 2.0 (Startseiten- & Portal-Karussell + animiertes Seitenbox-Widget, 0 Core-Patches).
 */
final class Plugin implements PluginInterface
{
    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.teaser_slider', 'Teaser-Slider verwalten');
        $manager->registerAdminMenuGroup('teaser_slider', 'Teaser-Slider', 'star', 48);
        $manager->registerAdminMenu('teaser_slider', 'teaser-slider&tab=slides', 'Slides verwalten', 'layers', 'plugin.teaser_slider', 10);
        $manager->registerAdminMenu('teaser_slider', 'teaser-slider&tab=settings', 'Slider-Einstellungen', 'settings', 'plugin.teaser_slider', 20);

        $manager->adminRouter()->add(
            'teaser-slider',
            static fn(Request $r, AdminApp $admin): Response => TeaserAdminRenderer::handle($r, $admin),
            ['GET', 'POST'],
            'plugin.teaser_slider'
        );

        // Vollbreites Karussell über dem 3-Spalten-Portal (0 Core-Patches!)
        $manager->events()->listen('layout.before_portal', static function (string $html, array $ctx): string {
            $app = $ctx['app'] ?? null;
            if (!$app instanceof App) {
                return $html;
            }
            $cfg = TeaserService::getConfig($app->config());
            if (empty($cfg['enabled']) || (string)($cfg['position'] ?? 'before_portal') !== 'before_portal') {
                return $html;
            }
            $route = strtolower(trim((string)($ctx['route'] ?? 'home')));
            if ((string)($cfg['scope'] ?? 'home') === 'home' && $route !== '' && $route !== 'home') {
                return $html;
            }
            $slides = TeaserService::collectSlides($app, $cfg);
            if ($slides === []) {
                return $html;
            }
            return $html . TeaserService::renderSliderHtml($slides, $cfg, '', 'mncTsPortal');
        }, 15);

        // Animiertes Seitenbox-Widget (nutzt TeaserService::collectSlides statt veraltetem listTeasers!)
        $manager->registerWidget('teaser_slider_box', 'Teaser- / News-Slider', static function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '';
            }
            $cfg = TeaserService::getConfig($app->config());
            if (empty($cfg['enabled'])) {
                return '';
            }
            $slides = TeaserService::collectSlides($app, $cfg);
            return TeaserService::renderWidgetSliderHtml($slides, $cfg);
        }, 'right');
    }

    public function install(Database $db, Config $config): void
    {
        TeaserService::ensureSchema($db);
        if ($config->get(TeaserService::CONFIG_KEY, null) === null) {
            TeaserService::saveConfig($db, $config, TeaserService::defaultConfig());
        } else {
            $config->save($db, 'teaser_slider_enabled', false, 'frontpage');
        }
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->delete('config', ['config_key' => TeaserService::CONFIG_KEY]);
        $config->save($db, 'teaser_slider_enabled', false, 'frontpage');
    }
}
