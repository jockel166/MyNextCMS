<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\TeaserSlider;

use InvalidArgumentException;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Bbcode;
use PDO;

/**
 * Zentrale Daten-, Konfigurations-, News-Auto-Slide- & Clean-Room-Rendering-Schicht
 * für AddOn #19 „Teaser-Slider 2.0“ (PHP 8.5, 0 CDNs, 0 Core-Patches).
 */
final class TeaserService
{
    public const string CONFIG_GROUP = 'plugin_teaser_slider';
    public const string CONFIG_KEY   = 'plug_teaser_slider_config';

    private static bool $schemaChecked = false;

    /**
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            'enabled'         => true,
            'position'        => 'before_portal', // before_portal | widget_only
            'scope'           => 'home',          // home | all
            'autoplay_sec'    => 6,
            'transition'      => 'fade',          // fade | slide
            'height_px'       => 260,
            'overlay_opacity' => 62,
            'show_arrows'     => true,
            'show_dots'       => true,
            'show_progress'   => true,
            'pause_on_hover'  => true,
            'auto_news_count' => 3,
            'max_slides'      => 8,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getConfig(Config $config): array
    {
        $def = self::defaultConfig();
        $stored = $config->get(self::CONFIG_KEY, null);
        return is_array($stored) ? array_merge($def, $stored) : $def;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $merged = array_merge(self::defaultConfig(), $data);
        $config->save($db, self::CONFIG_KEY, $merged, self::CONFIG_GROUP);
        // Core-Doppelanzeige auf home.php vermeiden, wenn Plugin v2.0 selbst über before_portal/widget_only steuert
        $config->save($db, 'teaser_slider_enabled', false, 'frontpage');
        $config->save($db, 'teaser_autoplay_sec', (int)($merged['autoplay_sec'] ?? 6), 'frontpage');
    }

    public static function resetSchemaFlag(): void
    {
        self::$schemaChecked = false;
    }

    /**
     * Stellt Tabelle `mnc_teasers` inkl. Erweiterungsspalten (badge_text, open_new_tab, starts_at, ends_at) sicher.
     */
    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_teaser_slider')) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        $tbl = $p . 'teasers';

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$tbl}` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                subtitle TEXT NOT NULL DEFAULT '',
                badge_text TEXT NOT NULL DEFAULT '',
                image_url TEXT NOT NULL DEFAULT '',
                target_url TEXT NOT NULL DEFAULT '',
                button_label TEXT NOT NULL DEFAULT 'Mehr erfahren',
                open_new_tab INTEGER NOT NULL DEFAULT 0,
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                starts_at INTEGER NOT NULL DEFAULT 0,
                ends_at INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $cols = [];
            foreach ($db->fetchAll("PRAGMA table_info(`{$tbl}`)") as $c) {
                $cols[(string)$c['name']] = true;
            }
            $upgrades = [
                'badge_text'   => "ALTER TABLE `{$tbl}` ADD COLUMN badge_text TEXT NOT NULL DEFAULT ''",
                'open_new_tab' => "ALTER TABLE `{$tbl}` ADD COLUMN open_new_tab INTEGER NOT NULL DEFAULT 0",
                'starts_at'    => "ALTER TABLE `{$tbl}` ADD COLUMN starts_at INTEGER NOT NULL DEFAULT 0",
                'ends_at'      => "ALTER TABLE `{$tbl}` ADD COLUMN ends_at INTEGER NOT NULL DEFAULT 0",
            ];
            foreach ($upgrades as $col => $sql) {
                if (!isset($cols[$col])) {
                    $db->pdo()->exec($sql);
                }
            }
            return;
        }

        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$tbl}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(180) NOT NULL,
            `subtitle` VARCHAR(320) NOT NULL DEFAULT '',
            `badge_text` VARCHAR(48) NOT NULL DEFAULT '',
            `image_url` VARCHAR(255) NOT NULL DEFAULT '',
            `target_url` VARCHAR(500) NOT NULL DEFAULT '',
            `button_label` VARCHAR(64) NOT NULL DEFAULT 'Mehr erfahren',
            `open_new_tab` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
            `sorting` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
            `starts_at` INT UNSIGNED NOT NULL DEFAULT 0,
            `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            KEY `idx_active_sort` (`is_active`, `sorting`)
        ) {$eng};");

        $cols = [];
        foreach ($db->fetchAll("SHOW COLUMNS FROM `{$tbl}`") as $c) {
            $cols[(string)($c['Field'] ?? '')] = true;
        }
        $upgrades = [
            'badge_text'   => "ALTER TABLE `{$tbl}` ADD COLUMN `badge_text` VARCHAR(48) NOT NULL DEFAULT '' AFTER `subtitle`",
            'open_new_tab' => "ALTER TABLE `{$tbl}` ADD COLUMN `open_new_tab` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `button_label`",
            'starts_at'    => "ALTER TABLE `{$tbl}` ADD COLUMN `starts_at` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `is_active`",
            'ends_at'      => "ALTER TABLE `{$tbl}` ADD COLUMN `ends_at` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `starts_at`",
        ];
        foreach ($upgrades as $col => $sql) {
            if (!isset($cols[$col])) {
                try {
                    $db->pdo()->exec($sql);
                } catch (\Throwable) {
                    // Spalte existiert bereits
                }
            }
        }
        $db->markSchemaChecked('plug_teaser_slider');
    }

    /** @return list<array<string, mixed>> */
    public static function listAllSlides(Database $db): array
    {
        self::ensureSchema($db);
        return $db->fetchAll('SELECT * FROM ' . $db->table('teasers') . ' ORDER BY sorting ASC, id DESC');
    }

    /** @return array<string, mixed>|null */
    public static function findSlide(Database $db, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        self::ensureSchema($db);
        return $db->fetchOne('SELECT * FROM ' . $db->table('teasers') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function saveSlide(Database $db, int $id, array $input): int
    {
        self::ensureSchema($db);
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 180) {
            throw new InvalidArgumentException('Bitte eine Überschrift (1–180 Zeichen) angeben.');
        }

        $startsAt = self::parseDateTimeInput((string)($input['starts_at_str'] ?? ''), (int)($input['starts_at'] ?? 0));
        $endsAt   = self::parseDateTimeInput((string)($input['ends_at_str'] ?? ''), (int)($input['ends_at'] ?? 0));
        if ($startsAt > 0 && $endsAt > 0 && $endsAt < $startsAt) {
            throw new InvalidArgumentException('Das Enddatum darf nicht vor dem Startdatum liegen.');
        }

        $target = Security::sanitizeUrl((string)($input['target_url'] ?? ''), true);
        $img    = Security::sanitizeUrl((string)($input['image_url'] ?? ''), true);

        $row = [
            'title'        => $title,
            'subtitle'     => mb_substr(trim((string)($input['subtitle'] ?? '')), 0, 320),
            'badge_text'   => mb_substr(trim((string)($input['badge_text'] ?? '')), 0, 48),
            'image_url'    => mb_substr($img, 0, 255),
            'target_url'   => mb_substr($target, 0, 500),
            'button_label' => mb_substr(trim((string)($input['button_label'] ?? 'Mehr erfahren')) ?: 'Mehr erfahren', 0, 64),
            'open_new_tab' => !empty($input['open_new_tab']) ? 1 : 0,
            'sorting'      => (int)($input['sorting'] ?? 10),
            'is_active'    => !empty($input['is_active']) ? 1 : 0,
            'starts_at'    => $startsAt,
            'ends_at'      => $endsAt,
        ];

        if ($id > 0 && self::findSlide($db, $id) !== null) {
            $db->update('teasers', $row, ['id' => $id]);
            return $id;
        }
        $row['created_at'] = time();
        return $db->insert('teasers', $row);
    }

    public static function deleteSlide(Database $db, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        self::ensureSchema($db);
        return $db->delete('teasers', ['id' => $id]) > 0;
    }

    public static function toggleSlide(Database $db, int $id): bool
    {
        $row = self::findSlide($db, $id);
        if ($row === null) {
            return false;
        }
        $next = !empty($row['is_active']) ? 0 : 1;
        $db->update('teasers', ['is_active' => $next], ['id' => $id]);
        return true;
    }

    public static function moveSlide(Database $db, int $id, string $direction): bool
    {
        $slides = self::listAllSlides($db);
        $idx = -1;
        foreach ($slides as $i => $s) {
            if ((int)$s['id'] === $id) {
                $idx = $i;
                break;
            }
        }
        if ($idx < 0) {
            return false;
        }
        $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
        if (!isset($slides[$swapIdx])) {
            return false;
        }
        // Saubere 10er-Sortierung neu vergeben und die beiden Elemente tauschen
        $tmp = $slides[$idx];
        $slides[$idx] = $slides[$swapIdx];
        $slides[$swapIdx] = $tmp;
        foreach ($slides as $pos => $s) {
            $db->update('teasers', ['sorting' => ($pos + 1) * 10], ['id' => (int)$s['id']]);
        }
        return true;
    }

    private static function parseDateTimeInput(string $str, int $fallbackTs = 0): int
    {
        $clean = trim($str);
        if ($clean === '') {
            return max(0, $fallbackTs);
        }
        $ts = strtotime($clean);
        return ($ts !== false && $ts > 0) ? $ts : 0;
    }

    /**
     * Liefert die aktuelle Liste aller sichtbaren Slides (manuelle Slides + optional automatische News-Slides).
     *
     * @param array<string, mixed> $cfg
     * @return list<array<string, mixed>>
     */
    public static function collectSlides(App $app, array $cfg): array
    {
        $db = $app->db();
        self::ensureSchema($db);
        $maxSlides = max(1, min(15, (int)($cfg['max_slides'] ?? 8)));
        $now = time();

        $manual = $db->fetchAll(
            'SELECT * FROM ' . $db->table('teasers')
            . ' WHERE is_active = 1 AND (starts_at = 0 OR starts_at <= ?) AND (ends_at = 0 OR ends_at >= ?)'
            . ' ORDER BY sorting ASC, id DESC LIMIT ' . $maxSlides,
            [$now, $now]
        );

        $slides = [];
        foreach ($manual as $m) {
            $slides[] = [
                'id'           => (int)$m['id'],
                'source'       => 'manual',
                'title'        => (string)$m['title'],
                'subtitle'     => (string)($m['subtitle'] ?? ''),
                'badge_text'   => (string)($m['badge_text'] ?? ''),
                'image_url'    => self::sanitizeSlideImage((string)($m['image_url'] ?? '')),
                'target_url'   => Security::sanitizeUrl((string)($m['target_url'] ?? ''), true) ?: 'index.php?route=news',
                'button_label' => trim((string)($m['button_label'] ?? 'Mehr erfahren')) ?: 'Mehr erfahren',
                'open_new_tab' => !empty($m['open_new_tab']),
            ];
        }

        $autoNews = max(0, min(8, (int)($cfg['auto_news_count'] ?? 0)));
        if ($autoNews > 0 && count($slides) < $maxSlides) {
            $need = min($autoNews, $maxSlides - count($slides));
            try {
                $tCont = $db->table('contents');
                $tCat  = $db->table('content_categories');
                $rows = $db->fetchAll(
                    "SELECT c.id, c.title, c.teaser, c.body, c.teaser_image, c.published_at,
                            COALESCE(cat.title, '') AS cat_title, COALESCE(cat.teaser_image, '') AS cat_image
                     FROM {$tCont} c
                     LEFT JOIN {$tCat} cat ON cat.id = c.category_id
                     WHERE c.content_type = 'news' AND c.status = 'published'
                       AND (c.min_role = 'guest' OR c.min_role = '')
                       AND (c.expires_at = 0 OR c.expires_at >= ?)
                     ORDER BY c.is_pinned DESC, c.published_at DESC, c.id DESC
                     LIMIT {$need}",
                    [$now]
                );
                foreach ($rows as $r) {
                    $img = self::extractNewsSlideImage($r);
                    $excerpt = trim((string)($r['teaser'] ?? ''));
                    if ($excerpt === '') {
                        $excerpt = Bbcode::toPlainText((string)($r['body'] ?? ''), 155);
                    }
                    $badge = trim((string)($r['cat_title'] ?? '')) !== '' ? strtoupper((string)$r['cat_title']) : 'NEWS';
                    $slides[] = [
                        'id'           => -(int)$r['id'],
                        'source'       => 'news',
                        'title'        => (string)$r['title'],
                        'subtitle'     => mb_substr($excerpt, 0, 175),
                        'badge_text'   => mb_substr($badge, 0, 32),
                        'image_url'    => $img,
                        'target_url'   => 'index.php?route=news&id=' . (int)$r['id'],
                        'button_label' => 'News lesen',
                        'open_new_tab' => false,
                    ];
                }
            } catch (\Throwable) {
                // Keine News vorhanden
            }
        }

        return $slides;
    }

    /**
     * Ermittelt das beste Banner-/Vorschaubild für einen automatischen News-Slide.
     *
     * @param array<string, mixed> $row
     */
    private static function extractNewsSlideImage(array $row): string
    {
        $body = (string)($row['body'] ?? '');
        if (preg_match('/\[(?:imglight|lightbox|img|imgc|imgl|imgr)(?:=([^\]]+))?\]([^\[]+)\[\/(?:imglight|lightbox|img|imgc|imgl|imgr)\]/i', $body, $m) === 1) {
            $cand = trim($m[1] !== '' ? $m[1] : $m[2]);
            $safe = self::sanitizeSlideImage($cand);
            if ($safe !== '') {
                return $safe;
            }
        }
        $teaser = self::sanitizeSlideImage((string)($row['teaser_image'] ?? ''));
        if ($teaser !== '') {
            return $teaser;
        }
        return self::sanitizeSlideImage((string)($row['cat_image'] ?? ''));
    }

    private static function sanitizeSlideImage(string $raw): string
    {
        $clean = trim(str_replace('\\', '/', $raw));
        if ($clean === '' || str_contains($clean, '..')) {
            return '';
        }
        return Security::sanitizeUrl($clean, true);
    }

    /**
     * Rendert das vollwertige Clean-Room-Karussell (Hero-Banner über dem Portal oder ACP-Live-Vorschau).
     *
     * @param list<array<string, mixed>> $slides
     * @param array<string, mixed> $cfg
     */
    public static function renderSliderHtml(array $slides, array $cfg, string $urlPrefix = '', string $instanceId = 'mncTsHero'): string
    {
        if ($slides === []) {
            return '';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $height   = max(160, min(480, (int)($cfg['height_px'] ?? 260)));
        $opacity  = max(20, min(90, (int)($cfg['overlay_opacity'] ?? 62))) / 100.0;
        $opLow    = number_format(max(0.15, $opacity - 0.28), 2, '.', '');
        $opHigh   = number_format($opacity, 2, '.', '');
        $autoSec  = max(0, min(30, (int)($cfg['autoplay_sec'] ?? 6)));
        $trans    = ((string)($cfg['transition'] ?? 'fade') === 'slide') ? 'slide' : 'fade';
        $arrows   = !empty($cfg['show_arrows']) && count($slides) > 1;
        $dots     = !empty($cfg['show_dots']) && count($slides) > 1;
        $progress = !empty($cfg['show_progress']) && $autoSec > 0 && count($slides) > 1;
        $pauseHov = !empty($cfg['pause_on_hover']);

        $uid = preg_replace('/[^a-zA-Z0-9_\-]/', '', $instanceId) ?: 'mncTsHero';
        $slidesHtml = '';
        $dotsHtml = '';

        foreach ($slides as $i => $s) {
            $img = (string)($s['image_url'] ?? '');
            if ($img !== '' && $urlPrefix !== '' && !preg_match('#^(?:https?:)?/#i', $img)) {
                $img = $urlPrefix . ltrim($img, './');
            }
            $bgStyle = $img !== ''
                ? "background-image:linear-gradient(110deg,rgba(8,36,20,{$opHigh}) 0%,rgba(12,54,30,{$opLow}) 62%,rgba(8,26,16,0.45) 100%),url('" . $e($img) . "');background-size:cover;background-position:center;"
                : "background:linear-gradient(125deg,#0f3d21 0%,#196436 55%,#0b2b18 100%);";

            $targetUrl = (string)($s['target_url'] ?? 'index.php?route=news');
            if ($urlPrefix !== '' && !preg_match('#^(?:https?:)?/#i', $targetUrl)) {
                $targetUrl = $urlPrefix . ltrim($targetUrl, './');
            }
            $newTabAttr = !empty($s['open_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
            $badgeHtml = trim((string)($s['badge_text'] ?? '')) !== ''
                ? '<span class="mnc-ts2-badge">' . $e((string)$s['badge_text']) . '</span>' : '';
            $subHtml = trim((string)($s['subtitle'] ?? '')) !== ''
                ? '<p class="mnc-ts2-sub">' . $e((string)$s['subtitle']) . '</p>' : '';
            $btnHtml = $targetUrl !== ''
                ? '<a class="mnc-ts2-cta" href="' . $e($targetUrl) . '"' . $newTabAttr . '>' . $e((string)($s['button_label'] ?: 'Mehr erfahren')) . ' &raquo;</a>'
                : '';

            $slidesHtml .= '<div class="mnc-ts2-slide' . ($i === 0 ? ' is-active' : '') . '" data-ts-slide="' . $i . '" style="' . $bgStyle . '">'
                . '<div class="mnc-ts2-inner">'
                . $badgeHtml
                . '<h2 class="mnc-ts2-title"><a href="' . $e($targetUrl) . '"' . $newTabAttr . '>' . $e((string)$s['title']) . '</a></h2>'
                . $subHtml
                . $btnHtml
                . '</div></div>';

            $dotsHtml .= '<button type="button" class="mnc-ts2-dot' . ($i === 0 ? ' is-active' : '') . '" data-ts-dot="' . $i . '" aria-label="Slide ' . ($i + 1) . ' anzeigen" title="' . $e((string)$s['title']) . '"></button>';
        }

        $css = '<style>'
            . '.mnc-ts2-wrap{position:relative;overflow:hidden;border-radius:8px;border:1px solid #2b6e3f;box-shadow:0 4px 16px rgba(0,0,0,.22);margin:0 12px 10px;background:#0c2b18;user-select:none;}'
            . '.mnc-classic-shell .mnc-ts2-wrap,.mnc-acp-main .mnc-ts2-wrap{margin:0 0 12px;}'
            . '.mnc-ts2-stage{position:relative;height:' . $height . 'px;overflow:hidden;}'
            . '.mnc-ts2-wrap[data-ts-trans="fade"] .mnc-ts2-slide{position:absolute;inset:0;opacity:0;pointer-events:none;transition:opacity .55s ease,transform .6s ease;transform:scale(1.02);display:flex;align-items:flex-end;}'
            . '.mnc-ts2-wrap[data-ts-trans="fade"] .mnc-ts2-slide.is-active{opacity:1;pointer-events:auto;transform:scale(1);z-index:2;}'
            . '.mnc-ts2-wrap[data-ts-trans="slide"] .mnc-ts2-track{display:flex;height:100%;transition:transform .52s cubic-bezier(.22,.61,.36,1);}'
            . '.mnc-ts2-wrap[data-ts-trans="slide"] .mnc-ts2-slide{flex:0 0 100%;width:100%;height:100%;display:flex;align-items:flex-end;}'
            . '.mnc-ts2-inner{position:relative;z-index:2;width:100%;max-width:740px;padding:18px 54px 26px 26px;color:#ffffff;text-shadow:0 1px 4px rgba(0,0,0,.55);}'
            . '.mnc-ts2-badge{display:inline-block;padding:2px 9px;margin-bottom:7px;border-radius:999px;background:rgba(34,197,94,.28);border:1px solid rgba(134,239,172,.65);color:#dcfce7;font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;}'
            . '.mnc-ts2-title{margin:0 0 6px;font-size:1.3rem;line-height:1.22;font-weight:800;color:#ffffff;}'
            . '.mnc-ts2-title a{color:#ffffff !important;text-decoration:none !important;}'
            . '.mnc-ts2-title a:hover{color:#bbf7d0 !important;text-decoration:underline !important;}'
            . '.mnc-ts2-sub{margin:0 0 12px;font-size:0.86rem;line-height:1.45;color:rgba(240,253,244,.94);max-width:620px;}'
            . '.mnc-ts2-cta{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:5px;background:linear-gradient(180deg,#22c55e 0%,#15803d 100%);border:1px solid #86efac;color:#ffffff !important;font-size:12px;font-weight:700;text-decoration:none !important;box-shadow:0 2px 8px rgba(0,0,0,.28);}'
            . '.mnc-ts2-cta:hover{background:linear-gradient(180deg,#16a34a 0%,#14532d 100%);color:#ffffff !important;}'
            . '.mnc-ts2-nav{position:absolute;top:50%;transform:translateY(-50%);z-index:5;width:34px;height:34px;border-radius:50%;border:1px solid rgba(255,255,255,.35);background:rgba(10,30,18,.62);color:#ffffff;font-size:20px;line-height:1;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s,transform .15s;}'
            . '.mnc-ts2-nav:hover{background:rgba(22,163,74,.92);transform:translateY(-50%) scale(1.06);}'
            . '.mnc-ts2-prev{left:10px;}.mnc-ts2-next{right:10px;}'
            . '.mnc-ts2-dots{position:absolute;left:0;right:0;bottom:9px;z-index:5;display:flex;justify-content:center;gap:6px;pointer-events:none;}'
            . '.mnc-ts2-dot{pointer-events:auto;width:9px;height:9px;padding:0;border-radius:999px;border:1px solid rgba(255,255,255,.75);background:rgba(255,255,255,.35);cursor:pointer;transition:width .2s,background .2s;}'
            . '.mnc-ts2-dot.is-active{width:24px;background:#4ade80;border-color:#bbf7d0;}'
            . '.mnc-ts2-prog{position:absolute;left:0;right:0;bottom:0;height:3px;background:rgba(255,255,255,.16);z-index:6;}'
            . '.mnc-ts2-prog-bar{height:100%;width:0%;background:linear-gradient(90deg,#4ade80,#22c55e);}'
            . '.mnc-ts2-count{position:absolute;top:10px;right:12px;z-index:5;padding:2px 8px;border-radius:999px;background:rgba(10,30,18,.65);border:1px solid rgba(255,255,255,.22);color:#dcfce7;font-size:10.5px;font-weight:700;}'
            . '@media(max-width:720px){.mnc-ts2-wrap{margin:0 6px 8px;}.mnc-ts2-stage{height:' . max(175, (int)round($height * 0.78)) . 'px;}.mnc-ts2-inner{padding:12px 42px 24px 14px;}.mnc-ts2-title{font-size:1.05rem;}.mnc-ts2-sub{font-size:0.78rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}}'
            . '</style>';

        $stageInner = $trans === 'slide'
            ? '<div class="mnc-ts2-track" data-ts-track>' . $slidesHtml . '</div>'
            : $slidesHtml;

        return $css
            . '<section id="' . $e($uid) . '" class="mnc-ts2-wrap" data-ts-trans="' . $trans . '" data-ts-auto="' . $autoSec . '" data-ts-pause="' . ($pauseHov ? '1' : '0') . '" aria-roledescription="carousel" aria-label="Teaser-Slider">'
            . '<div class="mnc-ts2-stage">' . $stageInner . '</div>'
            . (count($slides) > 1 ? '<span class="mnc-ts2-count" data-ts-count>1 / ' . count($slides) . '</span>' : '')
            . ($arrows ? '<button type="button" class="mnc-ts2-nav mnc-ts2-prev" data-ts-prev aria-label="Vorheriger Slide">&#8249;</button><button type="button" class="mnc-ts2-nav mnc-ts2-next" data-ts-next aria-label="Nächster Slide">&#8250;</button>' : '')
            . ($dots ? '<div class="mnc-ts2-dots">' . $dotsHtml . '</div>' : '')
            . ($progress ? '<div class="mnc-ts2-prog"><div class="mnc-ts2-prog-bar" data-ts-prog></div></div>' : '')
            . '</section>'
            . '<script>(function(){'
            . 'var root=document.getElementById(' . json_encode($uid) . ');if(!root)return;'
            . 'var slides=root.querySelectorAll("[data-ts-slide]");if(slides.length<2)return;'
            . 'var dots=root.querySelectorAll("[data-ts-dot]");'
            . 'var track=root.querySelector("[data-ts-track]");'
            . 'var prog=root.querySelector("[data-ts-prog]");'
            . 'var cnt=root.querySelector("[data-ts-count]");'
            . 'var trans=root.getAttribute("data-ts-trans")||"fade";'
            . 'var autoMs=(parseInt(root.getAttribute("data-ts-auto")||"0",10)||0)*1000;'
            . 'var pauseOnHover=root.getAttribute("data-ts-pause")==="1";'
            . 'var idx=0,timer=null,paused=false;'
            . 'function restartProg(){if(!prog||autoMs<=0)return;prog.style.transition="none";prog.style.width="0%";void prog.offsetWidth;if(!paused){prog.style.transition="width "+autoMs+"ms linear";prog.style.width="100%";}}'
            . 'function show(n){idx=(n+slides.length)%slides.length;'
            . 'if(trans==="slide"&&track){track.style.transform="translateX(-"+(idx*100)+"%)";}'
            . 'for(var i=0;i<slides.length;i++){slides[i].classList.toggle("is-active",i===idx);}'
            . 'for(var j=0;j<dots.length;j++){dots[j].classList.toggle("is-active",j===idx);}'
            . 'if(cnt)cnt.textContent=(idx+1)+" / "+slides.length;'
            . 'restartProg();}'
            . 'function startTimer(){stopTimer();if(autoMs<=0||paused)return;timer=setInterval(function(){show(idx+1);},autoMs);restartProg();}'
            . 'function stopTimer(){if(timer){clearInterval(timer);timer=null;}}'
            . 'var prev=root.querySelector("[data-ts-prev]");var next=root.querySelector("[data-ts-next]");'
            . 'if(prev)prev.addEventListener("click",function(){show(idx-1);startTimer();});'
            . 'if(next)next.addEventListener("click",function(){show(idx+1);startTimer();});'
            . 'for(var d=0;d<dots.length;d++){(function(k){dots[k].addEventListener("click",function(){show(k);startTimer();});})(d);}'
            . 'if(pauseOnHover){root.addEventListener("mouseenter",function(){paused=true;stopTimer();if(prog){prog.style.transition="none";}});'
            . 'root.addEventListener("mouseleave",function(){paused=false;startTimer();});}'
            . 'var tx=0;root.addEventListener("touchstart",function(ev){if(ev.touches&&ev.touches[0])tx=ev.touches[0].clientX;},{passive:true});'
            . 'root.addEventListener("touchend",function(ev){if(!ev.changedTouches||!ev.changedTouches[0])return;var dx=ev.changedTouches[0].clientX-tx;if(Math.abs(dx)>40){show(dx<0?idx+1:idx-1);startTimer();}},{passive:true});'
            . 'show(0);startTimer();'
            . '})();</script>';
    }

    /**
     * Rendert das kompakte, animierte Seitenbox-Widget `teaser_slider_box`.
     *
     * @param list<array<string, mixed>> $slides
     * @param array<string, mixed> $cfg
     */
    public static function renderWidgetSliderHtml(array $slides, array $cfg): string
    {
        if ($slides === []) {
            return '<p class="mnc-muted" style="margin:0;font-size:11px;">Noch keine aktiven Teaser-Slides vorhanden.</p>';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $autoSec = max(0, min(30, (int)($cfg['autoplay_sec'] ?? 6)));
        $wid = 'mncTsWid_' . substr(md5((string)count($slides) . ($slides[0]['title'] ?? '')), 0, 6);

        $itemsHtml = '';
        foreach ($slides as $i => $s) {
            $img = (string)($s['image_url'] ?? '');
            $url = (string)($s['target_url'] ?? 'index.php?route=news');
            $nt = !empty($s['open_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
            $itemsHtml .= '<div class="mnc-tsw-slide" data-tsw-s="' . $i . '" style="' . ($i > 0 ? 'display:none;' : '') . '">'
                . ($img !== '' ? '<a href="' . $e($url) . '"' . $nt . '><img src="' . $e($img) . '" alt="' . $e((string)$s['title']) . '" style="width:100%;height:96px;object-fit:cover;border-radius:4px;margin-bottom:5px;display:block;border:1px solid var(--mnc-border,#cbd5e1);"></a>' : '')
                . '<div style="font-weight:700;font-size:11.5px;line-height:1.3;margin-bottom:3px;"><a href="' . $e($url) . '"' . $nt . '>' . $e((string)$s['title']) . '</a></div>'
                . (trim((string)($s['subtitle'] ?? '')) !== '' ? '<div class="mnc-muted" style="font-size:10.5px;line-height:1.35;margin-bottom:5px;">' . $e(mb_substr((string)$s['subtitle'], 0, 88)) . '</div>' : '')
                . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" style="font-size:10.5px;padding:2px 8px;" href="' . $e($url) . '"' . $nt . '>' . $e((string)($s['button_label'] ?: 'Mehr erfahren')) . ' &raquo;</a>'
                . '</div>';
        }

        $ctrl = count($slides) > 1
            ? '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px;padding-top:5px;border-top:1px dashed var(--mnc-border,#cbd5e1);font-size:10.5px;">'
                . '<button type="button" class="mnc-btn mnc-btn-sm" data-tsw-prev style="padding:1px 7px;">&lsaquo;</button>'
                . '<span class="mnc-muted" data-tsw-cnt>1 / ' . count($slides) . '</span>'
                . '<button type="button" class="mnc-btn mnc-btn-sm" data-tsw-next style="padding:1px 7px;">&rsaquo;</button>'
                . '</div>'
            : '';

        return '<div id="' . $e($wid) . '" class="mnc-teaser-mini" data-tsw-auto="' . $autoSec . '">' . $itemsHtml . $ctrl . '</div>'
            . (count($slides) > 1
                ? '<script>(function(){var w=document.getElementById(' . json_encode($wid) . ');if(!w)return;'
                    . 'var s=w.querySelectorAll("[data-tsw-s]");if(s.length<2)return;var c=w.querySelector("[data-tsw-cnt]");var i=0;'
                    . 'function go(n){i=(n+s.length)%s.length;for(var k=0;k<s.length;k++)s[k].style.display=k===i?"":"none";if(c)c.textContent=(i+1)+" / "+s.length;}'
                    . 'var p=w.querySelector("[data-tsw-prev]"),nx=w.querySelector("[data-tsw-next]");'
                    . 'if(p)p.addEventListener("click",function(){go(i-1);});if(nx)nx.addEventListener("click",function(){go(i+1);});'
                    . 'var ms=(parseInt(w.getAttribute("data-tsw-auto")||"0",10)||0)*1000;if(ms>0)setInterval(function(){go(i+1);},ms);'
                    . '})();</script>'
                : '');
    }
}
