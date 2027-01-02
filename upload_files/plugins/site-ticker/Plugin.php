<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\SiteTicker;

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
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/**
 * 1-Klick-AddOn #3: SiteCrawler / Laufband-Ticker (4 Slots: Site Crawler + Navbox 1..3).
 *
 * 100 % Clean-Room, 0 Core-Patches, eigene Tabelle mnc_site_crawler, 5 Laufrichtungen,
 * 4 Portal-Positionen, Mouseover-Pause, sicheres HTML + BBCode, Auto-News & Live-Vorschau im ACP.
 */
final class Plugin implements PluginInterface
{
    private const string TABLE = 'site_crawler';
    private const string CONFIG_GROUP = 'plugin_site_ticker';

    /** @var array<int, string> */
    private const array SLOT_LABELS = [
        0 => 'Site Crawler (Portal)',
        1 => 'Navbox 1',
        2 => 'Navbox 2',
        3 => 'Navbox 3',
    ];

    /** @var array<int, string> */
    private const array POSITION_HOOKS = [
        0 => 'before_header',
        1 => 'before_portal',
        2 => 'after_header',
        3 => 'after_footer',
    ];

    /** @var array<int, string> */
    private const array POSITION_LABELS = [
        0 => 'Über dem Header (Top)',
        1 => 'Über dem Inhaltsbereich (Standard)',
        2 => 'Direkt nach dem Header',
        3 => 'Unter dem Footer',
    ];

    /** @var array<int, string> */
    private const array DIRECTION_LABELS = [
        0 => 'Nach links',
        1 => 'Nach rechts',
        2 => 'Nach oben',
        3 => 'Nach unten',
        4 => 'Statisch (kein Scrollen)',
    ];

    /** @var array<int, bool> */
    private static array $schemaEnsuredFor = [];

    /** @var array<int, bool> */
    private static array $stylesInjectedFor = [];

    public function boot(PluginManager $manager): void
    {
        $manager->registerPermission('plugin.site_ticker', 'SiteCrawler / Laufband-Ticker verwalten');
        $manager->registerAdminMenuGroup('site_ticker', 'Crawler', 'rss', 130);
        $manager->registerAdminMenu('site_ticker', 'site-ticker', 'Site Crawler (Portal)', 'rss', 'plugin.site_ticker', 10);
        $manager->registerAdminMenu('site_ticker', 'site-ticker&tab=slot1', 'Navbox 1', 'layers', 'plugin.site_ticker', 20);
        $manager->registerAdminMenu('site_ticker', 'site-ticker&tab=slot2', 'Navbox 2', 'layers', 'plugin.site_ticker', 30);
        $manager->registerAdminMenu('site_ticker', 'site-ticker&tab=slot3', 'Navbox 3', 'layers', 'plugin.site_ticker', 40);
        $manager->adminRouter()->add(
            'site-ticker',
            fn(Request $r, AdminApp $admin): Response => $this->handleAdmin($r, $admin),
            ['GET', 'POST'],
            'plugin.site_ticker'
        );

        foreach (self::POSITION_HOOKS as $posIdx => $hookName) {
            $manager->events()->listen('layout.' . $hookName, static function (string $html, array $ctx) use ($posIdx): string {
                $app = $ctx['app'] ?? null;
                if (!$app instanceof App) {
                    return $html;
                }
                $slot = self::loadSlot($app->db(), 0, $app->config());
                if (empty($slot['is_active']) || (int)$slot['position'] !== $posIdx) {
                    return $html;
                }
                return $html . self::renderSlot($app, $slot, false);
            }, 12);
        }

        // Abwärtskompatibles Widget (Slot 0) + 3 eigenständige Navbox-Crawler-Widgets (Slot 1..3)
        $manager->registerWidget('site_ticker_box', 'Aktuelles Laufband', static function (array $wCfg, string $zone, ?App $app = null): string {
            if (!$app instanceof App) {
                return '';
            }
            $slot = self::loadSlot($app->db(), 0, $app->config());
            return self::renderWidgetSlot($app, $slot);
        }, 'right');

        foreach ([1, 2, 3] as $nbId) {
            $manager->registerWidget('site_ticker_box_' . $nbId, 'SiteCrawler Navbox ' . $nbId, static function (array $wCfg, string $zone, ?App $app = null) use ($nbId): string {
                if (!$app instanceof App) {
                    return '';
                }
                $slot = self::loadSlot($app->db(), $nbId, $app->config());
                if (empty($slot['is_active'])) {
                    return '';
                }
                return self::renderWidgetSlot($app, $slot);
            }, 'right');
        }
    }

    public function install(Database $db, Config $config): void
    {
        self::ensureSchema($db, $config);
    }

    public function uninstall(Database $db, Config $config): void
    {
        $db->delete('config', ['group_name' => self::CONFIG_GROUP]);
        try {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table(self::TABLE));
        } catch (\Throwable) {
            // Ignorieren
        }
    }

    /** @return array<string, mixed> */
    private static function defaultSlot(int $slotId, ?Config $cfg = null): array
    {
        if ($slotId === 0) {
            $legacyLabel = $cfg !== null ? trim($cfg->getString('plug_ticker_label', 'TICKER')) : 'TICKER';
            $legacyText = $cfg !== null ? trim($cfg->getString('plug_ticker_text', '')) : '';
            $legacyNews = $cfg !== null ? max(0, min(10, $cfg->getInt('plug_ticker_news_count', 5))) : 5;
            $legacySpeed = $cfg !== null ? max(5, min(120, $cfg->getInt('plug_ticker_speed_sec', 28))) : 28;
            if ($legacyText === '') {
                $legacyText = 'Herzlich willkommen in unserer Community – alle Neuigkeiten & Forenthemen im Überblick!';
            }
            return [
                'slot_id' => 0,
                'is_active' => 1,
                'position' => 1,
                'direction' => 0,
                'width_val' => 100,
                'width_unit' => '%',
                'height_px' => 28,
                'speed_sec' => $legacySpeed,
                'pause_on_hover' => 1,
                'offset_x' => 0,
                'offset_y' => 0,
                'show_badge' => 0,
                'badge_label' => $legacyLabel !== '' ? $legacyLabel : 'TICKER',
                'news_count' => $legacyNews,
                'content' => $legacyText,
            ];
        }

        return [
            'slot_id' => $slotId,
            'is_active' => 0,
            'position' => 1,
            'direction' => 2, // Nach oben (klassisch fuer Navbox-Banner)
            'width_val' => 100,
            'width_unit' => '%',
            'height_px' => 150,
            'speed_sec' => 22,
            'pause_on_hover' => 1,
            'offset_x' => 0,
            'offset_y' => 0,
            'show_badge' => 0,
            'badge_label' => 'BOX ' . $slotId,
            'news_count' => 0,
            'content' => '',
        ];
    }

    private static function ensureSchema(Database $db, ?Config $cfg = null): void
    {
        if ($db->isSchemaCached('plug_site_ticker')) {
            return;
        }
        $id = spl_object_id($db);
        if (!empty(self::$schemaEnsuredFor[$id])) {
            return;
        }
        $table = $db->table(self::TABLE);
        $isSqlite = $db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite';
        if ($isSqlite) {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$table} (
                slot_id INTEGER PRIMARY KEY,
                is_active INTEGER NOT NULL DEFAULT 0,
                position INTEGER NOT NULL DEFAULT 1,
                direction INTEGER NOT NULL DEFAULT 0,
                width_val INTEGER NOT NULL DEFAULT 100,
                width_unit TEXT NOT NULL DEFAULT '%',
                height_px INTEGER NOT NULL DEFAULT 34,
                speed_sec INTEGER NOT NULL DEFAULT 28,
                pause_on_hover INTEGER NOT NULL DEFAULT 1,
                offset_x INTEGER NOT NULL DEFAULT 0,
                offset_y INTEGER NOT NULL DEFAULT 0,
                show_badge INTEGER NOT NULL DEFAULT 1,
                badge_label TEXT NOT NULL DEFAULT 'TICKER',
                news_count INTEGER NOT NULL DEFAULT 0,
                content TEXT NOT NULL DEFAULT '',
                updated_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$table} (
                slot_id TINYINT UNSIGNED NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 0,
                position TINYINT UNSIGNED NOT NULL DEFAULT 1,
                direction TINYINT UNSIGNED NOT NULL DEFAULT 0,
                width_val INT NOT NULL DEFAULT 100,
                width_unit VARCHAR(4) NOT NULL DEFAULT '%',
                height_px INT NOT NULL DEFAULT 34,
                speed_sec INT NOT NULL DEFAULT 28,
                pause_on_hover TINYINT(1) NOT NULL DEFAULT 1,
                offset_x INT NOT NULL DEFAULT 0,
                offset_y INT NOT NULL DEFAULT 0,
                show_badge TINYINT(1) NOT NULL DEFAULT 1,
                badge_label VARCHAR(32) NOT NULL DEFAULT 'TICKER',
                news_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
                content MEDIUMTEXT NOT NULL,
                updated_at INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (slot_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        $now = time();
        foreach ([0, 1, 2, 3] as $sid) {
            $exists = $db->fetchValue("SELECT 1 FROM {$table} WHERE slot_id = ? LIMIT 1", [$sid]);
            if ($exists === null) {
                $def = self::defaultSlot($sid, $cfg);
                $def['updated_at'] = $now;
                $db->insert(self::TABLE, $def);
            }
        }
        self::$schemaEnsuredFor[$id] = true;
        $db->markSchemaChecked('plug_site_ticker');
    }

    /** @return array<string, mixed> */
    private static function loadSlot(Database $db, int $slotId, ?Config $cfg = null): array
    {
        self::ensureSchema($db, $cfg);
        $sid = max(0, min(3, $slotId));
        $row = $db->fetchOne('SELECT * FROM ' . $db->table(self::TABLE) . ' WHERE slot_id = ? LIMIT 1', [$sid]);
        if ($row === null) {
            return self::defaultSlot($sid, $cfg);
        }
        return $row;
    }

    /**
     * Bereinigt sicheren Crawler-Inhalt: erlaubt harmloses Formatierungs-HTML (a, img, span, strong, b, em, i, br, small, center, div)
     * mit striktem XSS-Filter sowie optional BBCode ([b], [color=...], [url=...], [img]).
     */
    public static function sanitizeContent(string $raw): string
    {
        $text = trim($raw);
        if ($text === '') {
            return '';
        }

        // Kommentare, <script>, <style>, <iframe>, <object>, <embed> komplett entfernen
        $text = (string)preg_replace('/<!--.*?-->/s', '', $text);
        $text = (string)preg_replace('/<(script|style|iframe|object|embed|form|input|svg|math)\b[^>]*>.*?<\/\1>/is', '', $text);
        $text = (string)preg_replace('/<(script|style|iframe|object|embed|form|input|svg|math)\b[^>]*\/?>/is', '', $text);

        // Falls kein HTML enthalten ist, aber BBCode genutzt wird -> ueber Core-Bbcode rendern
        if (!str_contains($text, '<') && preg_match('/\[(b|i|u|color|url|img)\b/i', $text)) {
            return Bbcode::toHtml($text, true, false, true);
        }

        // Nur freigegebene sichere Tags zulassen
        $allowed = '<a><img><span><strong><b><em><i><u><br><small><center><div><p>';
        $clean = strip_tags($text, $allowed);

        // Attribute je Tag strikt filtern (0 on*=, 0 javascript:/data:, nur sichere CSS-Farben/Text-Styles)
        $clean = (string)preg_replace_callback(
            '/<(\/?)([a-z]+)\b([^>]*)>/i',
            static function (array $m): string {
                $closing = $m[1] === '/';
                $tag = strtolower($m[2]);
                if ($closing) {
                    return $tag === 'br' || $tag === 'img' ? '' : '</' . $tag . '>';
                }
                if ($tag === 'br') {
                    return '<br>';
                }

                $rawAttrs = (string)$m[3];
                $outAttrs = [];
                if (preg_match_all('/([a-zA-Z0-9_\-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/', $rawAttrs, $am, PREG_SET_ORDER)) {
                    foreach ($am as $a) {
                        $name = strtolower($a[1]);
                        $val = html_entity_decode((string)($a[2] !== '' ? $a[2] : ($a[3] !== '' ? $a[3] : ($a[4] ?? ''))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if (str_starts_with($name, 'on')) {
                            continue;
                        }
                        if ($tag === 'a' && $name === 'href') {
                            $u = Security::sanitizeUrl($val, true);
                            if ($u !== '') {
                                $outAttrs['href'] = $u;
                            }
                        } elseif ($tag === 'a' && $name === 'target' && $val === '_blank') {
                            $outAttrs['target'] = '_blank';
                            $outAttrs['rel'] = 'noopener noreferrer';
                        } elseif ($tag === 'img' && $name === 'src') {
                            $u = Security::sanitizeUrl($val, true);
                            if ($u !== '' && !preg_match('/^(javascript|vbscript|data):/i', $u)) {
                                $outAttrs['src'] = $u;
                            }
                        } elseif ($tag === 'img' && in_array($name, ['alt', 'title'], true)) {
                            $outAttrs[$name] = mb_substr($val, 0, 180);
                        } elseif ($tag === 'img' && in_array($name, ['width', 'height'], true) && preg_match('/^\d{1,4}$/', trim($val))) {
                            $outAttrs[$name] = trim($val);
                        } elseif ($name === 'title') {
                            $outAttrs['title'] = mb_substr($val, 0, 180);
                        } elseif ($name === 'style') {
                            $safeStyle = self::sanitizeInlineStyle($val);
                            if ($safeStyle !== '') {
                                $outAttrs['style'] = $safeStyle;
                            }
                        }
                    }
                }

                $attrStr = '';
                foreach ($outAttrs as $k => $v) {
                    $attrStr .= ' ' . $k . '="' . Security::escape($v) . '"';
                }
                return '<' . $tag . $attrStr . '>';
            },
            $clean
        );

        return trim($clean);
    }

    private static function sanitizeInlineStyle(string $raw): string
    {
        $parts = explode(';', $raw);
        $allowed = [];
        foreach ($parts as $p) {
            if (!str_contains($p, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $p, 2));
            $prop = strtolower($prop);
            if ($val === '' || preg_match('/(expression|url\s*\(|javascript:|@import)/i', $val)) {
                continue;
            }
            if (in_array($prop, ['color', 'background-color'], true) && preg_match('/^(#[0-9a-f]{3,6}|rgb\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*\)|[a-z]{3,20})$/i', $val)) {
                $allowed[] = $prop . ':' . $val;
            } elseif ($prop === 'font-weight' && preg_match('/^(bold|normal|[1-9]00)$/i', $val)) {
                $allowed[] = $prop . ':' . $val;
            } elseif ($prop === 'font-size' && preg_match('/^\d{1,2}(\.\d+)?(px|em|rem|%)$/i', $val)) {
                $allowed[] = $prop . ':' . $val;
            } elseif ($prop === 'text-align' && in_array(strtolower($val), ['left', 'center', 'right'], true)) {
                $allowed[] = $prop . ':' . strtolower($val);
            }
        }
        return implode(';', $allowed);
    }

    private static function renderStylesOnce(int $scopeKey): string
    {
        if (!empty(self::$stylesInjectedFor[$scopeKey])) {
            return '';
        }
        self::$stylesInjectedFor[$scopeKey] = true;

        return '<style id="mnc-crawler-styles">'
            . '@keyframes mncCrLeft{0%{transform:translateX(0);}100%{transform:translateX(-50%);}}'
            . '@keyframes mncCrRight{0%{transform:translateX(-50%);}100%{transform:translateX(0);}}'
            . '@keyframes mncCrUp{0%{transform:translateY(0);}100%{transform:translateY(-50%);}}'
            . '@keyframes mncCrDown{0%{transform:translateY(-50%);}100%{transform:translateY(0);}}'
            . '.mnc-addon-ticker{display:flex;align-items:center;gap:10px;padding:0 10px;background:var(--mnc-hero-grad,var(--mnc-nav-bg,#1b2e30));color:#ffffff;border:1px solid var(--mnc-tint-border,rgba(255,255,255,0.16));border-left:4px solid var(--mnc-tint-accent,var(--mnc-primary,#4ad660));border-radius:6px;box-shadow:0 2px 6px rgba(18,38,26,0.18);font-size:12.5px;font-weight:700;letter-spacing:0.01em;text-shadow:0 1px 2px rgba(0,0,0,0.45);overflow:hidden;box-sizing:border-box;max-width:100%;margin:0 auto 10px;}'
            . 'body.mnc-mng-body .mnc-addon-ticker{background:linear-gradient(180deg,#2d4939 0%,#22382b 100%);border-color:#3c5f4b;border-left:4px solid #4ad660;color:#f2faf4;}'
            . '.mnc-addon-ticker br{display:none;}'
            . 'body.mnc-mng-body .mnc-addon-ticker span[style*="FF0000"],body.mnc-mng-body .mnc-addon-ticker span[style*="ff0000"]{color:#ff8a8a!important;}'
            . 'body.mnc-mng-body .mnc-addon-ticker span[style*="00cb00"],body.mnc-mng-body .mnc-addon-ticker span[style*="00CB00"]{color:#88f78e!important;}'
            . 'body.mnc-classic-body .mnc-addon-ticker span[style*="color"]{color:#ffffff!important;}'
            . 'body.mnc-classic-body .mnc-addon-ticker a{color:#fff7d6!important;}'
            . '.mnc-cr-badge{flex-shrink:0;display:inline-flex;align-items:center;gap:4px;background:var(--mnc-tint-accent,var(--mnc-primary,#16a34a));color:#ffffff;padding:2px 8px;border-radius:4px;font-weight:800;font-size:10.5px;letter-spacing:0.04em;line-height:1.3;}'
            . '.mnc-cr-viewport{flex:1 1 auto;min-width:0;overflow:hidden;position:relative;display:flex;align-items:center;}'
            . '.mnc-cr-viewport.is-vert{display:block;}'
            . '.mnc-cr-track-h{display:inline-flex;width:max-content;align-items:center;white-space:nowrap;will-change:transform;}'
            . '.mnc-cr-track-h>span{display:inline-flex;align-items:center;gap:8px;flex-shrink:0;}'
            . '.mnc-cr-track-h a{display:inline-flex;align-items:center;flex-shrink:0;}'
            . '.mnc-cr-track-h img{max-width:none!important;max-height:44px;width:auto;height:auto;display:block;flex-shrink:0;border:0;}'
            . '.mnc-cr-track-v{display:flex;flex-direction:column;align-items:center;gap:8px;will-change:transform;}'
            . '.mnc-cr-pause:hover .mnc-cr-anim{animation-play-state:paused;}'
            . '.mnc-cr-sep{opacity:0.55;margin:0 12px;display:inline-block;flex-shrink:0;}'
            . '.mnc-cr-news-link{color:#fff3c4;font-weight:700;text-decoration:none;}'
            . 'body.mnc-mng-body .mnc-cr-news-link{color:#86efac;}'
            . '.mnc-cr-news-link:hover{text-decoration:underline;color:#ffffff;}'
            . '.mnc-cr-widget{overflow:hidden;position:relative;max-width:100%;margin:0 auto;box-sizing:border-box;display:flex;align-items:center;}'
            . '.mnc-cr-widget.is-vert{display:block;text-align:center;}'
            . '.mnc-cr-widget.is-vert img{max-width:100%;height:auto;vertical-align:middle;}'
            . '</style>';
    }

    /**
     * @param array<string, mixed> $slot
     */
    private static function buildInnerHtml(App $app, array $slot): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $segments = [];

        $cleanContent = self::sanitizeContent((string)($slot['content'] ?? ''));
        if ($cleanContent !== '') {
            $segments[] = $cleanContent;
        }

        $newsCount = max(0, min(10, (int)($slot['news_count'] ?? 0)));
        if ($newsCount > 0) {
            try {
                $news = $app->contents()->latestPublished(['news'], $newsCount);
                foreach ($news as $n) {
                    $segments[] = '<a class="mnc-cr-news-link" href="index.php?route=news&amp;id=' . (int)$n['id'] . '"><strong>News:</strong> ' . $e((string)$n['title']) . '</a>';
                }
            } catch (\Throwable) {
                // Ignorieren
            }
        }

        if ($segments === []) {
            return '';
        }

        $dir = max(0, min(4, (int)($slot['direction'] ?? 0)));
        $isVert = ($dir === 2 || $dir === 3);
        if ($isVert) {
            return implode('<div style="height:6px;"></div>', $segments);
        }
        return implode('<span class="mnc-cr-sep">&#9670;</span>', $segments);
    }

    /**
     * @param array<string, mixed> $slot
     */
    private static function renderSlot(App $app, array $slot, bool $isPreview): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $inner = self::buildInnerHtml($app, $slot);
        if ($inner === '') {
            return '';
        }

        $dir = max(0, min(4, (int)($slot['direction'] ?? 0)));
        $speed = max(5, min(180, (int)($slot['speed_sec'] ?? 28)));
        $pause = !empty($slot['pause_on_hover']);
        $wVal = max(10, min(9999, (int)($slot['width_val'] ?? 100)));
        $wUnit = ((string)($slot['width_unit'] ?? '%')) === 'px' ? 'px' : '%';
        $hPx = max(20, min(1200, (int)($slot['height_px'] ?? 34)));
        $offX = max(-500, min(500, (int)($slot['offset_x'] ?? 0)));
        $offY = max(-500, min(500, (int)($slot['offset_y'] ?? 0)));
        $showBadge = !empty($slot['show_badge']);
        $badgeLabel = trim((string)($slot['badge_label'] ?? 'TICKER'));

        $isVert = ($dir === 2 || $dir === 3);
        $animName = match ($dir) {
            0 => 'mncCrLeft',
            1 => 'mncCrRight',
            2 => 'mncCrUp',
            3 => 'mncCrDown',
            default => '',
        };

        $badgeHtml = ($showBadge && $badgeLabel !== '' && !$isVert)
            ? '<span class="mnc-cr-badge">' . Icons::svg('rss', 12) . ' ' . $e($badgeLabel) . '</span>'
            : '';

        $outerStyle = 'width:' . $wVal . $wUnit . ';height:' . $hPx . 'px;'
            . ($offX !== 0 ? 'margin-left:' . $offX . 'px;' : '')
            . ($offY !== 0 ? 'margin-top:' . $offY . 'px;' : '');

        $innerH = max(18, $hPx - 2);
        $vpStyle = $isVert ? 'height:' . $innerH . 'px;' : 'height:' . $innerH . 'px;line-height:' . $innerH . 'px;';

        if ($dir === 4 || $animName === '') {
            $trackHtml = '<div class="mnc-cr-static" style="width:100%;">' . $inner . '</div>';
        } elseif ($isVert) {
            $trackHtml = '<div class="mnc-cr-track-v mnc-cr-anim" style="animation:' . $animName . ' ' . $speed . 's linear infinite;">'
                . '<div>' . $inner . '</div><div>' . $inner . '</div></div>';
        } else {
            $trackHtml = '<div class="mnc-cr-track-h mnc-cr-anim" style="animation:' . $animName . ' ' . $speed . 's linear infinite;">'
                . '<span>' . $inner . '</span><span class="mnc-cr-sep">&#9670;</span><span>' . $inner . '</span><span class="mnc-cr-sep">&#9670;</span></div>';
        }

        $scopeKey = $isPreview ? -spl_object_id($app) : spl_object_id($app);
        $pauseCls = $pause ? ' mnc-cr-pause' : '';
        $vpCls = 'mnc-cr-viewport' . ($isVert ? ' is-vert' : '');

        $slotId = (int)($slot['slot_id'] ?? 0);
        $pos = (int)($slot['position'] ?? 1);
        $mountInMain = (!$isPreview && $slotId === 0 && $pos === 1);
        $mountJs = $mountInMain
            ? '<script>(function(){function mv(){var el=document.getElementById("mncSiteCrawlerMain");if(!el)return;var m=document.querySelector("main.mnc-mng-col-main, main.mnc-classic-main, main");if(m&&el.parentNode!==m){m.insertBefore(el,m.firstChild);}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",mv);}else{mv();}})();</script>'
            : '';

        return self::renderStylesOnce($scopeKey)
            . ((!$isPreview && $slotId === 0) ? '<style id="mnc-cr-hide-mng">.mnc-mng-ticker{display:none!important;}</style>' : '')
            . '<div class="mnc-addon-ticker' . $pauseCls . '"' . ($mountInMain ? ' id="mncSiteCrawlerMain"' : '') . ' data-slot="' . $slotId . '" aria-label="Portal-Laufband" style="' . $outerStyle . '">'
            . $badgeHtml
            . '<div class="' . $vpCls . '" style="' . $vpStyle . '">' . $trackHtml . '</div>'
            . '</div>'
            . $mountJs;
    }

    /**
     * @param array<string, mixed> $slot
     */
    private static function renderWidgetSlot(App $app, array $slot): string
    {
        $inner = self::buildInnerHtml($app, $slot);
        if ($inner === '') {
            return '';
        }
        $dir = max(0, min(4, (int)($slot['direction'] ?? 2)));
        $speed = max(5, min(180, (int)($slot['speed_sec'] ?? 22)));
        $pause = !empty($slot['pause_on_hover']);
        $wVal = max(40, min(9999, (int)($slot['width_val'] ?? 100)));
        $wUnit = ((string)($slot['width_unit'] ?? '%')) === 'px' ? 'px' : '%';
        $hPx = max(24, min(1200, (int)($slot['height_px'] ?? 140)));

        $isVert = ($dir === 2 || $dir === 3);
        $animName = match ($dir) {
            0 => 'mncCrLeft',
            1 => 'mncCrRight',
            2 => 'mncCrUp',
            3 => 'mncCrDown',
            default => '',
        };

        if ($dir === 4 || $animName === '') {
            $body = '<div>' . $inner . '</div>';
        } elseif ($isVert) {
            $body = '<div class="mnc-cr-track-v mnc-cr-anim" style="animation:' . $animName . ' ' . $speed . 's linear infinite;"><div>' . $inner . '</div><div>' . $inner . '</div></div>';
        } else {
            $body = '<div class="mnc-cr-track-h mnc-cr-anim" style="gap:8px;animation:' . $animName . ' ' . $speed . 's linear infinite;"><span>' . $inner . '</span><span>' . $inner . '</span></div>';
        }

        return self::renderStylesOnce(spl_object_id($app))
            . '<div class="mnc-cr-widget' . ($isVert ? ' is-vert' : '') . ($pause ? ' mnc-cr-pause' : '') . '" style="width:' . $wVal . $wUnit . ';height:' . $hPx . 'px;">'
            . $body
            . '</div>';
    }

    private function handleAdmin(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $cfg = $app->config();
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        self::ensureSchema($db, $cfg);

        $tabParam = strtolower(trim($request->getString('tab', '')));
        $defaultSlot = match ($tabParam) {
            'slot1' => 1,
            'slot2' => 2,
            'slot3' => 3,
            default => 0,
        };
        $slotId = max(0, min(3, $request->isPost() ? $request->postInt('slot_id', $request->getInt('slot', $defaultSlot)) : $request->getInt('slot', $defaultSlot)));
        $previewHtml = '';
        $formSlot = self::loadSlot($db, $slotId, $cfg);

        if ($request->isPost()) {
            $action = $request->postString('ticker_action', 'save');

            if ($action === 'reset') {
                $def = self::defaultSlot($slotId, null);
                $def['updated_at'] = time();
                $db->update(self::TABLE, $def, ['slot_id' => $slotId]);
                Session::flash('success', self::SLOT_LABELS[$slotId] . ' wurde auf die Standardwerte zurückgesetzt.');
                return Response::redirect('index.php?route=site-ticker&slot=' . $slotId);
            }

            $posted = [
                'slot_id' => $slotId,
                'is_active' => $request->postBool('is_active') ? 1 : 0,
                'position' => max(0, min(3, $request->postInt('position', 1))),
                'direction' => max(0, min(4, $request->postInt('direction', $slotId === 0 ? 0 : 2))),
                'width_val' => max(10, min(9999, $request->postInt('width_val', 100))),
                'width_unit' => $request->postString('width_unit', '%') === 'px' ? 'px' : '%',
                'height_px' => max(20, min(1200, $request->postInt('height_px', $slotId === 0 ? 34 : 150))),
                'speed_sec' => max(5, min(180, $request->postInt('speed_sec', 28))),
                'pause_on_hover' => $request->postBool('pause_on_hover') ? 1 : 0,
                'offset_x' => max(-500, min(500, $request->postInt('offset_x', 0))),
                'offset_y' => max(-500, min(500, $request->postInt('offset_y', 0))),
                'show_badge' => $request->postBool('show_badge') ? 1 : 0,
                'badge_label' => mb_substr(trim($request->postString('badge_label', 'TICKER')), 0, 32),
                'news_count' => max(0, min(10, $request->postInt('news_count', 0))),
                'content' => (string)$request->post('content', ''),
            ];

            if ($action === 'preview') {
                $formSlot = $posted;
                $rendered = self::renderSlot($app, $formSlot, true);
                if ($rendered === '') {
                    $rendered = '<div class="mnc-muted" style="padding:8px;">Kein Lauftext und keine News-Schlagzeilen aktiv – bitte Inhalt eingeben oder Auto-News &gt; 0 setzen.</div>';
                }
                $previewHtml = '<div style="margin:12px 14px 4px;padding:10px 12px;border-radius:7px;border:1px dashed var(--mnc-acp-accent,#16a34a);background:var(--mnc-acp-surface-soft,#f0fdf4);">'
                    . '<div style="font-size:11.5px;font-weight:800;color:var(--mnc-acp-th-text,#166534);margin-bottom:6px;display:flex;align-items:center;gap:5px;">'
                    . Icons::svg('eye', 14) . ' Live-Vorschau (' . $e(self::SLOT_LABELS[$slotId]) . ' · ' . $e(self::DIRECTION_LABELS[(int)$formSlot['direction']]) . ' · ' . (int)$formSlot['width_val'] . $e((string)$formSlot['width_unit']) . ' × ' . (int)$formSlot['height_px'] . ' px)</div>'
                    . $rendered . '</div>';
            } else {
                $saveData = $posted;
                unset($saveData['slot_id']);
                $saveData['updated_at'] = time();
                $db->update(self::TABLE, $saveData, ['slot_id' => $slotId]);
                Session::flash('success', self::SLOT_LABELS[$slotId] . ' wurde gespeichert.');
                return Response::redirect('index.php?route=site-ticker&slot=' . $slotId);
            }
        }

        // Alle 4 Slot-Status fuer Tabs laden
        $allSlots = [];
        foreach ([0, 1, 2, 3] as $sid) {
            $allSlots[$sid] = self::loadSlot($db, $sid, $cfg);
        }

        $csrf = '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">';
        $tabsHtml = '<div style="display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px;background:#f1f5f9;border-bottom:1px solid #cbd5e1;">';
        foreach (self::SLOT_LABELS as $sid => $lbl) {
            $isCur = ($sid === $slotId);
            $isOn = !empty($allSlots[$sid]['is_active']);
            $dot = '<span style="width:8px;height:8px;border-radius:50%;display:inline-block;background:' . ($isOn ? '#22c55e' : '#94a3b8') . ';"></span>';
            $btnStyle = $isCur
                ? 'background:var(--mnc-acp-accent,#1b7830);border:1px solid var(--mnc-acp-accent,#145c24);color:#ffffff;'
                : 'background:#ffffff;border:1px solid #cbd5e1;color:#334155;';
            $tabsHtml .= '<a href="index.php?route=site-ticker' . ($sid > 0 ? '&amp;tab=slot' . $sid : '') . '" style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:700;' . $btnStyle . '">'
                . $dot . ' ' . $e($lbl) . '</a>';
        }
        $tabsHtml .= '</div>';

        $posOptions = '';
        foreach (self::POSITION_LABELS as $pIdx => $pLbl) {
            $posOptions .= '<option value="' . $pIdx . '"' . ((int)$formSlot['position'] === $pIdx ? ' selected' : '') . '>' . $e($pLbl) . '</option>';
        }

        $dirRadios = '';
        foreach (self::DIRECTION_LABELS as $dIdx => $dLbl) {
            $dirRadios .= '<label class="mnc-checkbox"><input type="radio" name="direction" value="' . $dIdx . '"' . ((int)$formSlot['direction'] === $dIdx ? ' checked' : '') . '><span>' . $e($dLbl) . '</span></label>';
        }

        $widgetHint = $slotId > 0
            ? '<div class="mnc-muted" style="margin-top:4px;">Als Seitenbox unter <strong>Navigation &rarr; Seitenboxen</strong> als Widget <code>site_ticker_box_' . $slotId . '</code> platzierbar.</div>'
            : '<div class="mnc-muted" style="margin-top:4px;">Position im Portal frei wählbar (auch zusätzlich als Widget <code>site_ticker_box</code> nutzbar).</div>';

        $html = '<div class="mnc-acp-page-head">'
            . '<h1>' . Icons::svg('rss', 18) . ' AddOn: SiteCrawler / Laufband-Ticker</h1>'
            . '<p class="mnc-muted">4 eigenständige Laufband-Slots (Site Crawler + Navbox 1–3) mit 5 Laufrichtungen, Mouseover-Pause, sicherem HTML/BBCode, automatischen News-Schlagzeilen &amp; Live-Vorschau.</p>'
            . '</div>'
            . '<section class="mnc-card" style="padding:0;max-width:980px;">'
            . '<h2 style="margin:0;">' . Icons::svg('rss', 16) . ' ' . $e(self::SLOT_LABELS[$slotId]) . ' – Konfiguration</h2>'
            . $tabsHtml
            . $previewHtml
            . '<form method="post" action="index.php?route=site-ticker&amp;slot=' . $slotId . '" style="margin:0;">'
            . $csrf
            . '<input type="hidden" name="slot_id" value="' . $slotId . '">'
            . '<div class="mnc-edit-table">'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Status &amp; Position</strong>' . $widgetHint . '</div>'
            . '<div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:10px 20px;align-items:center;">'
            . '<label class="mnc-checkbox"><input type="checkbox" name="is_active" value="1"' . (!empty($formSlot['is_active']) ? ' checked' : '') . '><span><strong>Crawler aktiv</strong></span></label>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="pause_on_hover" value="1"' . (!empty($formSlot['pause_on_hover']) ? ' checked' : '') . '><span>Pause bei Mauszeiger (Hover)</span></label>'
            . ($slotId === 0 ? '<select name="position" style="width:auto;">' . $posOptions . '</select>' : '<input type="hidden" name="position" value="1">')
            . '</div></div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Laufrichtung (5 Modi)</strong></div>'
            . '<div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;">' . $dirRadios . '</div>'
            . '</div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Größe, Tempo &amp; Offset</strong><div class="mnc-muted">Breite (% / px), Höhe, Durchlaufzeit in Sek., Abstand</div></div>'
            . '<div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center;">'
            . '<span>Breite: <input type="number" name="width_val" value="' . (int)$formSlot['width_val'] . '" min="10" max="9999" style="width:72px;"></span>'
            . '<label class="mnc-checkbox"><input type="radio" name="width_unit" value="%"' . ((string)$formSlot['width_unit'] !== 'px' ? ' checked' : '') . '><span>%</span></label>'
            . '<label class="mnc-checkbox"><input type="radio" name="width_unit" value="px"' . ((string)$formSlot['width_unit'] === 'px' ? ' checked' : '') . '><span>px</span></label>'
            . '<span>Höhe: <input type="number" name="height_px" value="' . (int)$formSlot['height_px'] . '" min="20" max="1200" style="width:66px;"> px</span>'
            . '<span>Tempo: <input type="number" name="speed_sec" value="' . (int)$formSlot['speed_sec'] . '" min="5" max="180" style="width:64px;"> s</span>'
            . '<span>L/R: <input type="number" name="offset_x" value="' . (int)$formSlot['offset_x'] . '" min="-500" max="500" style="width:58px;"> px</span>'
            . '<span>O/U: <input type="number" name="offset_y" value="' . (int)$formSlot['offset_y'] . '" min="-500" max="500" style="width:58px;"> px</span>'
            . '</div></div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Badge &amp; News-Schlagzeilen</strong><div class="mnc-muted">Optionales Label links + automatische News</div></div>'
            . '<div class="mnc-edit-ctrl" style="display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center;">'
            . '<span>Badge: <input type="text" name="badge_label" value="' . $e((string)$formSlot['badge_label']) . '" maxlength="32" style="width:120px;"></span>'
            . '<span>Auto-News (0–10): <input type="number" name="news_count" value="' . (int)$formSlot['news_count'] . '" min="0" max="10" style="width:62px;"></span>'
            . '<label class="mnc-checkbox"><input type="checkbox" name="show_badge" value="1"' . (!empty($formSlot['show_badge']) ? ' checked' : '') . '><span>Badge anzeigen</span></label>'
            . '</div></div>'
            . '<div class="mnc-edit-row">'
            . '<div class="mnc-edit-label"><strong>Lauftext / Inhalt</strong><div class="mnc-muted">Unterstützt sicheres HTML (Links, Bilder, Farben) &amp; BBCode</div></div>'
            . '<div class="mnc-edit-ctrl"><textarea name="content" rows="5" style="width:100%;font-family:Consolas,monospace;font-size:12.5px;">' . $e((string)$formSlot['content']) . '</textarea></div>'
            . '</div>'
            . '</div>'
            . '<div class="mnc-edit-footbar" style="display:flex;gap:8px;justify-content:center;">'
            . '<button type="submit" name="ticker_action" value="save" class="mnc-btn mnc-btn-primary">Speichern</button>'
            . '<button type="submit" name="ticker_action" value="preview" class="mnc-btn">' . Icons::svg('eye', 14) . ' Live-Vorschau</button>'
            . '<button type="submit" name="ticker_action" value="reset" class="mnc-btn">Zurücksetzen</button>'
            . '</div>'
            . '</form></section>';

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'SiteCrawler / Laufband-Ticker',
            'content' => $html,
        ]));
    }
}
