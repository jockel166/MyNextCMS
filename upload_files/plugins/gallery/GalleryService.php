<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Gallery;

use DirectoryIterator;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Zentrale Geschäftslogik für das AddOn #8 „Bildergalerie 2.0“ (100 % Clean-Room, 0 Core-Patches).
 * Unterstützt MySQL (InnoDB utf8mb4) und SQLite (Unit-Tests), GD-Skalierung, Wasserzeichen, EXIF,
 * FTP-Massenimport, 1–10-Bewertungen, Favoriten, Kommentare, E-Cards & granulare Kategorienrechte.
 */
final class GalleryService
{
    public const string TABLE_CATS = 'plug_gallery_categories';
    public const string TABLE_PICS = 'plug_gallery_images';
    public const string TABLE_COMMENTS = 'plug_gallery_comments';
    public const string TABLE_RATES = 'plug_gallery_ratings';
    public const string TABLE_FAVS = 'plug_gallery_favorites';
    public const string TABLE_ECARDS = 'plug_gallery_ecards';

    public const string CONFIG_GROUP = 'plugin_gallery';
    public const string CONFIG_KEY = 'plug_gallery_config';

    /** @var array<int, bool> */
    private static array $schemaEnsured = [];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_gallery')) {
            return;
        }
        $oid = spl_object_id($db);
        if (!empty(self::$schemaEnsured[$oid])) {
            return;
        }

        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_categories` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                parent_id INTEGER NOT NULL DEFAULT 0,
                title TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                sub_show INTEGER NOT NULL DEFAULT 3,
                count_type INTEGER NOT NULL DEFAULT 2,
                owner_moderate INTEGER NOT NULL DEFAULT 1,
                cover_type INTEGER NOT NULL DEFAULT 2,
                cover_symbol TEXT NOT NULL DEFAULT '',
                cover_image_id INTEGER NOT NULL DEFAULT 0,
                role_upload TEXT NOT NULL DEFAULT 'member',
                role_view TEXT NOT NULL DEFAULT 'guest',
                role_pics TEXT NOT NULL DEFAULT 'guest',
                role_comment_view TEXT NOT NULL DEFAULT 'guest',
                role_comment_post TEXT NOT NULL DEFAULT 'user',
                role_download TEXT NOT NULL DEFAULT 'user',
                role_ecard TEXT NOT NULL DEFAULT 'user',
                role_vote TEXT NOT NULL DEFAULT 'user',
                role_report TEXT NOT NULL DEFAULT 'user',
                display_flags_json TEXT NOT NULL DEFAULT '{}'
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_images` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id INTEGER NOT NULL DEFAULT 0,
                filename TEXT NOT NULL DEFAULT '',
                title TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                tags TEXT NOT NULL DEFAULT '',
                user_id INTEGER NOT NULL DEFAULT 0,
                views_count INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL DEFAULT 0,
                rating_avg REAL NOT NULL DEFAULT 0,
                rating_count INTEGER NOT NULL DEFAULT 0,
                exif_json TEXT NOT NULL DEFAULT '{}'
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_comments` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                image_id INTEGER NOT NULL DEFAULT 0,
                user_id INTEGER NOT NULL DEFAULT 0,
                author_name TEXT NOT NULL DEFAULT 'Gast',
                body TEXT NOT NULL DEFAULT '',
                ip_address TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_ratings` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                image_id INTEGER NOT NULL DEFAULT 0,
                user_id INTEGER NOT NULL DEFAULT 0,
                ip_address TEXT NOT NULL DEFAULT '',
                score INTEGER NOT NULL DEFAULT 10,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_favorites` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                image_id INTEGER NOT NULL DEFAULT 0,
                user_id INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0,
                UNIQUE (image_id, user_id)
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_ecards` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                image_id INTEGER NOT NULL DEFAULT 0,
                token TEXT NOT NULL UNIQUE,
                sender_name TEXT NOT NULL DEFAULT '',
                sender_email TEXT NOT NULL DEFAULT '',
                receiver_name TEXT NOT NULL DEFAULT '',
                receiver_email TEXT NOT NULL DEFAULT '',
                headline TEXT NOT NULL DEFAULT '',
                message TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_categories` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `parent_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `title` VARCHAR(180) NOT NULL DEFAULT '',
                `description` TEXT NOT NULL,
                `sorting` INT NOT NULL DEFAULT 0,
                `sub_show` TINYINT UNSIGNED NOT NULL DEFAULT 3,
                `count_type` TINYINT UNSIGNED NOT NULL DEFAULT 2,
                `owner_moderate` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `cover_type` TINYINT UNSIGNED NOT NULL DEFAULT 2,
                `cover_symbol` VARCHAR(180) NOT NULL DEFAULT '',
                `cover_image_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `role_upload` VARCHAR(32) NOT NULL DEFAULT 'member',
                `role_view` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `role_pics` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `role_comment_view` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `role_comment_post` VARCHAR(32) NOT NULL DEFAULT 'user',
                `role_download` VARCHAR(32) NOT NULL DEFAULT 'user',
                `role_ecard` VARCHAR(32) NOT NULL DEFAULT 'user',
                `role_vote` VARCHAR(32) NOT NULL DEFAULT 'user',
                `role_report` VARCHAR(32) NOT NULL DEFAULT 'user',
                `display_flags_json` TEXT NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_parent_sort` (`parent_id`, `sorting`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_images` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `filename` VARCHAR(255) NOT NULL DEFAULT '',
                `title` VARCHAR(240) NOT NULL DEFAULT '',
                `description` TEXT NOT NULL,
                `tags` VARCHAR(255) NOT NULL DEFAULT '',
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `rating_avg` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `rating_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `exif_json` TEXT NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_cat_active_date` (`category_id`, `is_active`, `created_at`),
                KEY `idx_user` (`user_id`),
                KEY `idx_rating` (`rating_avg`, `rating_count`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_comments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `image_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(80) NOT NULL DEFAULT 'Gast',
                `body` TEXT NOT NULL,
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_img_date` (`image_id`, `created_at`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_ratings` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `image_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `score` TINYINT UNSIGNED NOT NULL DEFAULT 10,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_img_user` (`image_id`, `user_id`),
                KEY `idx_img_ip` (`image_id`, `ip_address`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_favorites` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `image_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_img_user` (`image_id`, `user_id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gallery_ecards` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `image_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `token` VARCHAR(64) NOT NULL,
                `sender_name` VARCHAR(120) NOT NULL DEFAULT '',
                `sender_email` VARCHAR(180) NOT NULL DEFAULT '',
                `receiver_name` VARCHAR(120) NOT NULL DEFAULT '',
                `receiver_email` VARCHAR(180) NOT NULL DEFAULT '',
                `headline` VARCHAR(240) NOT NULL DEFAULT '',
                `message` TEXT NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_token` (`token`),
                KEY `idx_date` (`created_at`)
            ) {$eng};");
        }

        self::$schemaEnsured[$oid] = true;
        $db->markSchemaChecked('plug_gallery');
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            // Sektion 1: Allgemein
            'config_name'             => 'Bilder-Galerie',
            'im_notify'               => 1,
            'notify_im'               => '1',
            'ecard_type'              => 1, // 1=nur Link, 2=Komplett
            'config_comm_show'        => 25,
            'favorites'               => 1,
            'createcat'               => 0,
            'report'                  => 1,
            'standalone'              => 0,
            'lightbox'                => 1,
            'title_prefix'            => '',
            'title_suffix'            => '',
            'title_galerie'           => 'Bilder-Galerie',
            'show_captcha'            => 0,

            // Sektion 2: Wasserzeichen
            'watermark'               => 0,
            'watermark_path'          => '',
            'watermark_position'      => 9,
            'watermark_transparent'   => 70,

            // Sektion 3: Globale Rechte
            'view_rights'             => 'guest',
            'pics_rights'             => 'guest',
            'upload_rights'           => 'user',
            'comm_rights'             => 'user',
            'ecard_rights'            => 'user',
            'createcat_rights'        => 'admin',

            // Sektion 4: Startseiten-Menü (Blöcke)
            'menu_show_top'           => 1,
            'menu_show_top_count'     => 4,
            'menu_show_top_cols'      => 4,
            'menu_show_flop'          => 0,
            'menu_show_flop_count'    => 4,
            'menu_show_flop_cols'     => 4,
            'menu_show_new'           => 1,
            'menu_show_new_count'     => 4,
            'menu_show_new_cols'      => 4,
            'menu_show_comment'       => 1,
            'menu_show_comment_count' => 5,

            // Sektion 5: Listen
            'show_top_count'          => 24,
            'show_top_cols'           => 4,
            'show_flop_count'         => 24,
            'show_flop_cols'          => 4,
            'show_new_count'          => 24,
            'show_new_cols'           => 4,
            'show_comment_count'      => 20,

            // Sektion 6: Kategorien
            'config_cat_show'         => 20,
            'cat_cols'                => 2,
            'cat_image_show'          => 1,
            'sub_cat_image_show'      => 1,
            'cat_show_type'           => 2,
            'cats_sort'               => 0,
            'subcats_sort'            => 0,

            // Sektion 7: Bilder & Thumbnails
            'pic_width'               => 1920,
            'pic_height'              => 1600,
            'pic_size'                => 5120,
            'prev_width'              => 960,
            'prev_height'             => 720,
            'pics_path'               => 'uploads/gallery/pics/',
            'thumb_path'              => 'uploads/gallery/thumb/',
            'catimages_path'          => 'uploads/gallery/catimages/',
            'ftp_path'                => 'uploads/gallery/ftp/',
            'config_pics_show'        => 36,
            'pics_cols'               => 4,
            'pics_activate'           => 0,
            'pics_sort'               => 2, // 0=Titel desc, 1=Titel asc, 2=Datum desc, 3=Datum asc, 4=ID desc, 5=ID asc
            'pic_max_upload'          => 20,
            'pic_quality'             => 90,
            'exif_active'             => 1,
            'pics_bbcode'             => 1,
            'thumb_width'             => 480,
            'thumb_height'            => 360,
            'thumb_quality'           => 90,
            'no_thumb_pic'            => 2,
            'size_thumb_pic'          => 100,
        ];
    }

    /** @return array<string, int> */
    public static function defaultCategoryFlags(): array
    {
        return [
            'show_user'         => 1,
            'show_date'         => 1,
            'show_hits'         => 1,
            'show_comments'     => 1,
            'show_pic_thumb'    => 1,
            'show_pic_user'     => 1,
            'show_pic_date'     => 1,
            'show_pic_hits'     => 1,
            'show_pic_comments' => 1,
            'show_pic_size'     => 1,
            'show_pic_filesize' => 1,
            'show_pic_desc'     => 1,
            'show_pic_vote'     => 1,
            'show_pic_id'       => 1,
            'show_pic_name'     => 1,
            'show_pic_tag'      => 1,
            'show_ecard'        => 1,
            'show_download'     => 1,
            'show_pic_exif'     => 1,
            'show_pic_bb'       => 1,
            'show_pic_share'    => 0,
        ];
    }

    /** @return array<string, mixed> */
    public static function getConfig(Config $config): array
    {
        $def = self::defaultConfig();
        $raw = $config->get(self::CONFIG_KEY, null);
        $stored = [];
        if (is_array($raw)) {
            $stored = $raw;
        } elseif (is_string($raw) && $raw !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                $stored = $dec;
            }
        }
        $merged = array_merge($def, $stored);
        foreach (['pics_path', 'thumb_path', 'catimages_path', 'ftp_path'] as $pk) {
            $v = trim(str_replace('\\', '/', (string)$merged[$pk]), '/');
            if ($v === '' || str_contains($v, '..')) {
                $v = trim((string)$def[$pk], '/');
            }
            $merged[$pk] = $v . '/';
        }
        return $merged;
    }

    /** @param array<string, mixed> $cfg */
    public static function saveConfig(Database $db, Config $config, array $cfg): void
    {
        $config->save($db, self::CONFIG_KEY, array_merge(self::defaultConfig(), $cfg), self::CONFIG_GROUP);
    }

    /** @param array<string, mixed> $cat */
    public static function catFlags(array $cat): array
    {
        $def = self::defaultCategoryFlags();
        $raw = (string)($cat['display_flags_json'] ?? '{}');
        $dec = json_decode($raw, true);
        if (!is_array($dec)) {
            return $def;
        }
        foreach ($def as $k => $v) {
            if (array_key_exists($k, $dec)) {
                $def[$k] = !empty($dec[$k]) ? 1 : 0;
            }
        }
        return $def;
    }

    /** @param array<string, mixed> $cat */
    public static function catFlag(array $cat, string $key, bool $default = true): bool
    {
        $flags = self::catFlags($cat);
        return array_key_exists($key, $flags) ? ((int)$flags[$key] === 1) : $default;
    }

    public static function hasRole(App $app, string $minRole): bool
    {
        $r = strtolower(trim($minRole));
        if ($r === '' || $r === 'guest') {
            return true;
        }
        return $app->auth()->hasMinRole($r);
    }

    /**
     * Liefert alle dynamischen Rollen aus mnc_roles + Gast als Auswahl für Rechte-Dropdowns.
     *
     * @return list<array{slug: string, label: string}>
     */
    public static function roleChoices(App $app): array
    {
        $choices = [['slug' => 'guest', 'label' => 'Gäste (alle)']];
        try {
            $roles = $app->roles()->all();
            usort($roles, static fn(array $a, array $b): int => (int)($a['rank_order'] ?? 0) <=> (int)($b['rank_order'] ?? 0));
            foreach ($roles as $r) {
                $slug = strtolower(trim((string)($r['slug'] ?? '')));
                if ($slug === '' || $slug === 'guest' || $slug === 'banned') {
                    continue;
                }
                $choices[] = ['slug' => $slug, 'label' => (string)($r['label'] ?? $r['name'] ?? $slug)];
            }
        } catch (\Throwable) {
            foreach (['user' => 'Benutzer', 'member' => 'Mitglied', 'vip' => 'V.I.P.', 'mod' => 'Moderator', 'admin' => 'Administrator'] as $s => $l) {
                $choices[] = ['slug' => $s, 'label' => $l];
            }
        }
        return $choices;
    }

    public static function renderRoleOptions(App $app, string $selected): string
    {
        $sel = strtolower(trim($selected));
        if ($sel === '') {
            $sel = 'guest';
        }
        $out = '';
        foreach (self::roleChoices($app) as $rc) {
            $isSel = ($rc['slug'] === $sel) ? ' selected' : '';
            $out .= '<option value="' . Security::escape($rc['slug']) . '"' . $isSel . '>' . Security::escape($rc['label']) . '</option>';
        }
        return $out;
    }

    public static function roleLabel(App $app, string $slug): string
    {
        $s = strtolower(trim($slug));
        foreach (self::roleChoices($app) as $rc) {
            if ($rc['slug'] === $s) {
                return $rc['label'];
            }
        }
        return $s !== '' ? $s : 'Gäste';
    }

    public static function csrfInput(): string
    {
        return '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . Security::escape(Security::csrfToken()) . '">';
    }

    public static function rootDir(): string
    {
        if (defined('MNC_ROOT')) {
            return rtrim(str_replace('\\', '/', (string)MNC_ROOT), '/') . '/';
        }
        return rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/') . '/';
    }

    public static function picFilename(int $id, string $filename): string
    {
        $clean = basename(str_replace('\\', '/', trim($filename)));
        if ($clean === '') {
            return '';
        }
        return $id . '_' . $clean;
    }

    /** @param array<string, mixed> $cfg */
    public static function picUrl(array $cfg, int $id, string $filename, bool $thumb = false, string $prefix = ''): string
    {
        $fn = self::picFilename($id, $filename);
        if ($fn === '') {
            return '';
        }
        $dir = $thumb ? (string)$cfg['thumb_path'] : (string)$cfg['pics_path'];
        $absFile = self::rootDir() . $dir . $fn;
        if ($thumb && !is_file($absFile) && is_file(self::rootDir() . (string)$cfg['pics_path'] . $fn)) {
            $dir = (string)$cfg['pics_path'];
            $absFile = self::rootDir() . $dir . $fn;
        }
        $ver = '';
        if ($thumb && is_file($absFile)) {
            $mt = (int)(@filemtime($absFile) ?: 0);
            if ($mt > 0) {
                $ver = '?v=' . $mt;
            }
        }
        return $prefix . $dir . rawurlencode($fn) . $ver;
    }

    /**
     * Erzeugt alle Galerie-Thumbnails aus den Vollbildern in aktueller Auflösung/Qualität neu.
     *
     * @param array<string, mixed> $cfg
     * @return array{ok: int, skipped: int, failed: int}
     */
    public static function regenerateAllThumbnails(Database $db, array $cfg): array
    {
        self::ensureSchema($db);
        $root = self::rootDir();
        $picsDir = $root . (string)$cfg['pics_path'];
        $thumbDir = $root . (string)$cfg['thumb_path'];
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0755, true);
        }

        $maxW = max(80, min(960, (int)($cfg['thumb_width'] ?? 480)));
        $maxH = max(60, min(960, (int)($cfg['thumb_height'] ?? 360)));
        $qual = max(50, min(100, (int)($cfg['thumb_quality'] ?? 90)));

        $rows = $db->fetchAll('SELECT id, filename FROM ' . $db->table(self::TABLE_PICS) . ' ORDER BY id ASC');
        $ok = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($rows as $r) {
            $fn = self::picFilename((int)$r['id'], (string)$r['filename']);
            if ($fn === '') {
                $skipped++;
                continue;
            }
            $src = $picsDir . $fn;
            if (!is_file($src)) {
                $skipped++;
                continue;
            }
            $info = @getimagesize($src);
            $imgType = is_array($info) ? (int)($info[2] ?? 0) : 0;
            if (!in_array($imgType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
                $skipped++;
                continue;
            }
            $dst = $thumbDir . $fn;
            if (self::resizeImage($src, $dst, $imgType, $maxW, $maxH, $qual)) {
                @chmod($dst, 0644);
                $ok++;
            } else {
                $failed++;
            }
        }

        return ['ok' => $ok, 'skipped' => $skipped, 'failed' => $failed];
    }

    public static function sanitizeFilename(string $origName, string $ext): string
    {
        $base = pathinfo($origName, PATHINFO_FILENAME);
        $base = (string)preg_replace('/[^a-zA-Z0-9_\-\(\) ]+/', '_', $base);
        $base = trim((string)preg_replace('/\s+/', '_', $base), '_.- ');
        if ($base === '') {
            $base = 'bild_' . date('Ymd_His');
        }
        return substr($base, 0, 120) . '.' . strtolower($ext);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }

    public static function renderStars(float $rating10, int $votes = 0): string
    {
        $r10 = max(0.0, min(10.0, $rating10));
        $full = (int)round($r10 / 2.0);
        $str = str_repeat('&#9733;', $full) . str_repeat('&#9734;', max(0, 5 - $full));
        if ($votes <= 0) {
            return '<span class="mnc-gal-stars is-empty" title="Noch keine Bewertung">' . $str . '</span>';
        }
        $txt = number_format($r10, 1, ',', '.');
        $vLbl = $votes === 1 ? 'Stimme' : 'Stimmen';
        return '<span class="mnc-gal-stars" title="' . $txt . ' / 10 (' . $votes . ' ' . $vLbl . ')">'
            . $str . ' <span class="mnc-gal-star-num">(' . $txt . '/10)</span></span>';
    }

    /**
     * Lädt alle Kategorien sortiert gemäß Konfiguration.
     *
     * @param array<string, mixed> $cfg
     * @return list<array<string, mixed>>
     */
    public static function allCategories(Database $db, array $cfg): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::TABLE_CATS);
        $order = match ((int)($cfg['cats_sort'] ?? 0)) {
            1 => 'title DESC, id ASC',
            2 => 'title ASC, id ASC',
            3 => 'id DESC',
            4 => 'id ASC',
            default => 'sorting ASC, id ASC',
        };
        return $db->fetchAll("SELECT * FROM {$tbl} ORDER BY {$order}");
    }

    /**
     * Lädt Benutzerinfos inkl. dynamischer Statusfarbe für eine Liste von User-IDs.
     *
     * @param list<int> $userIds
     * @return array<int, array{id: int, username: string, role_slug: string, is_main_admin: int, color: string}>
     */
    public static function loadUserMap(App $app, array $userIds): array
    {
        $clean = [];
        foreach ($userIds as $u) {
            $iv = (int)$u;
            if ($iv > 0 && !in_array($iv, $clean, true)) {
                $clean[] = $iv;
            }
        }
        if ($clean === []) {
            return [];
        }
        $uTbl = $app->db()->table('users');
        $ph = implode(',', array_fill(0, count($clean), '?'));
        $rows = $app->db()->fetchAll("SELECT id, username, role_slug, is_main_admin FROM {$uTbl} WHERE id IN ({$ph})", $clean);
        $map = [];
        foreach ($rows as $r) {
            $uid = (int)$r['id'];
            $role = (string)($r['role_slug'] ?? 'user');
            $isMain = !empty($r['is_main_admin']);
            $map[$uid] = [
                'id'            => $uid,
                'username'      => (string)($r['username'] ?? ('User #' . $uid)),
                'role_slug'     => $role,
                'is_main_admin' => $isMain ? 1 : 0,
                'color'         => $app->statusColors()->colorFor($role, $isMain),
            ];
        }
        return $map;
    }

    /** @param array<int, array{id: int, username: string, role_slug: string, is_main_admin: int, color: string}> $uMap */
    public static function userLinkHtml(array $uMap, int $uid, string $fallback = 'Gast', string $hrefOverride = ''): string
    {
        if ($uid > 0 && isset($uMap[$uid])) {
            $u = $uMap[$uid];
            $href = $hrefOverride !== '' ? $hrefOverride : ('index.php?route=profile&amp;id=' . $uid);
            $style = $u['color'] !== '' ? ('color:' . Security::escape($u['color']) . ';font-weight:700;') : 'font-weight:700;';
            return '<a href="' . $href . '" style="' . $style . '">' . Security::escape($u['username']) . '</a>';
        }
        return '<span>' . Security::escape($fallback !== '' ? $fallback : 'Gast') . '</span>';
    }

    /**
     * Bestimmt das Kategorie-Cover-Bild gemäß Cover-Typ (1=Symbol, 2=Zufalls-/Neuestes Bild, 3=Statisches Bild).
     *
     * @param array<string, mixed>        $cat
     * @param array<string, mixed>        $cfg
     * @param array<int, array<string,mixed>> $picById
     * @param array<int, array<string,mixed>> $latestByCat
     * @param array<int, list<int>>       $descendantIds
     */
    public static function resolveCategoryCover(
        array $cat,
        array $cfg,
        array $picById,
        array $latestByCat,
        array $descendantIds,
        string $prefix = ''
    ): array {
        $cid = (int)($cat['id'] ?? 0);
        $type = (int)($cat['cover_type'] ?? 2);

        // Typ 1: Kategoriesymbol
        if ($type === 1) {
            $sym = basename(str_replace('\\', '/', trim((string)($cat['cover_symbol'] ?? ''))));
            if ($sym !== '' && strtolower($sym) !== 'blank.gif') {
                $rel = (string)$cfg['catimages_path'] . $sym;
                if (is_file(self::rootDir() . $rel)) {
                    return ['url' => $prefix . (string)$cfg['catimages_path'] . rawurlencode($sym), 'is_symbol' => true];
                }
            }
        }

        // Typ 3: Statisches Bild
        if ($type === 3) {
            $statId = (int)($cat['cover_image_id'] ?? 0);
            if ($statId > 0 && isset($picById[$statId])) {
                return [
                    'url'       => self::picUrl($cfg, $statId, (string)$picById[$statId]['filename'], true, $prefix),
                    'is_symbol' => false,
                ];
            }
        }

        // Typ 2 (oder Fallback): Neuestes Bild aus dieser Kategorie oder einer Unterkategorie
        if (isset($latestByCat[$cid])) {
            $lp = $latestByCat[$cid];
            return [
                'url'       => self::picUrl($cfg, (int)$lp['id'], (string)$lp['filename'], true, $prefix),
                'is_symbol' => false,
            ];
        }
        foreach ($descendantIds[$cid] ?? [] as $subId) {
            if (isset($latestByCat[$subId])) {
                $lp = $latestByCat[$subId];
                return [
                    'url'       => self::picUrl($cfg, (int)$lp['id'], (string)$lp['filename'], true, $prefix),
                    'is_symbol' => false,
                ];
            }
        }

        // Letzter Fallback: Symbol falls vorhanden
        $sym = basename(str_replace('\\', '/', trim((string)($cat['cover_symbol'] ?? ''))));
        if ($sym !== '' && strtolower($sym) !== 'blank.gif' && is_file(self::rootDir() . (string)$cfg['catimages_path'] . $sym)) {
            return ['url' => $prefix . (string)$cfg['catimages_path'] . rawurlencode($sym), 'is_symbol' => true];
        }

        return ['url' => '', 'is_symbol' => false];
    }

    /**
     * Verkleinert ein Bild per GD (JPG/PNG/GIF/WebP) unter Erhalt von Seitenverhältnis & Transparenz.
     */
    public static function resizeImage(string $srcPath, string $dstPath, int $imgType, int $maxW, int $maxH, int $quality = 88): bool
    {
        if (!function_exists('imagecreatetruecolor')) {
            return @copy($srcPath, $dstPath);
        }
        $info = @getimagesize($srcPath);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return false;
        }
        $origW = (int)$info[0];
        $origH = (int)$info[1];
        $maxW = max(32, $maxW);
        $maxH = max(32, $maxH);
        $quality = max(40, min(100, $quality));

        $ratio = min($maxW / $origW, $maxH / $origH, 1.0);
        $newW = max(1, (int)round($origW * $ratio));
        $newH = max(1, (int)round($origH * $ratio));

        if ($newW === $origW && $newH === $origH && $srcPath !== $dstPath) {
            return @copy($srcPath, $dstPath);
        }

        $srcImg = match ($imgType) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($srcPath) : false,
            IMAGETYPE_PNG  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($srcPath) : false,
            IMAGETYPE_GIF  => function_exists('imagecreatefromgif') ? @imagecreatefromgif($srcPath) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
            default        => false,
        };
        if ($srcImg === false) {
            return false;
        }

        $dstImg = imagecreatetruecolor($newW, $newH);
        if ($dstImg === false) {
            return false;
        }

        if (in_array($imgType, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            imagealphablending($dstImg, false);
            imagesavealpha($dstImg, true);
            $trans = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
            if ($trans !== false) {
                imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $trans);
            }
        }

        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        return match ($imgType) {
            IMAGETYPE_JPEG => (bool)@imagejpeg($dstImg, $dstPath, $quality),
            IMAGETYPE_PNG  => (bool)@imagepng($dstImg, $dstPath, max(0, min(9, (int)round((100 - $quality) / 11)))),
            IMAGETYPE_GIF  => (bool)@imagegif($dstImg, $dstPath),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? (bool)@imagewebp($dstImg, $dstPath, $quality) : (bool)@imagepng($dstImg, $dstPath, 6),
            default        => false,
        };
    }

    /**
     * Wendet das optionale Wasserzeichen (Position 1..9, Transparenz 5..100 %) per GD an.
     *
     * @param array<string, mixed> $cfg
     */
    public static function applyWatermark(string $dstPath, int $imgType, array $cfg): bool
    {
        if (!function_exists('imagecopymerge') || !is_file($dstPath)) {
            return false;
        }
        $wmRel = ltrim(str_replace('\\', '/', trim((string)($cfg['watermark_path'] ?? ''))), '/');
        if ($wmRel === '' || str_contains($wmRel, '..')) {
            return false;
        }
        $wmAbs = self::rootDir() . 'uploads/gallery/' . $wmRel;
        if (!is_file($wmAbs)) {
            $wmAbs = self::rootDir() . $wmRel;
            if (!is_file($wmAbs)) {
                return false;
            }
        }
        $wmInfo = @getimagesize($wmAbs);
        if (!is_array($wmInfo) || empty($wmInfo[0]) || empty($wmInfo[1])) {
            return false;
        }

        $load = static fn(string $p, int $t) => match ($t) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($p) : false,
            IMAGETYPE_PNG  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($p) : false,
            IMAGETYPE_GIF  => function_exists('imagecreatefromgif') ? @imagecreatefromgif($p) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($p) : false,
            default        => false,
        };

        $baseImg = $load($dstPath, $imgType);
        $wmImg = $load($wmAbs, (int)$wmInfo[2]);
        if ($baseImg === false || $wmImg === false) {
            return false;
        }

        $bw = imagesx($baseImg);
        $bh = imagesy($baseImg);
        $ww = imagesx($wmImg);
        $wh = imagesy($wmImg);
        if ($bw <= 0 || $bh <= 0 || $ww <= 0 || $wh <= 0 || $ww > $bw || $wh > $bh) {
            return false;
        }

        $pos = max(1, min(9, (int)($cfg['watermark_position'] ?? 9)));
        $pad = 10;
        [$x, $y] = match ($pos) {
            1 => [$pad, $pad],
            2 => [(int)floor(($bw - $ww) / 2), $pad],
            3 => [$bw - $ww - $pad, $pad],
            4 => [$pad, (int)floor(($bh - $wh) / 2)],
            5 => [(int)floor(($bw - $ww) / 2), (int)floor(($bh - $wh) / 2)],
            6 => [$bw - $ww - $pad, (int)floor(($bh - $wh) / 2)],
            7 => [$pad, $bh - $wh - $pad],
            8 => [(int)floor(($bw - $ww) / 2), $bh - $wh - $pad],
            default => [$bw - $ww - $pad, $bh - $wh - $pad],
        };

        $alpha = max(5, min(100, (int)($cfg['watermark_transparent'] ?? 70)));
        imagealphablending($baseImg, true);
        if ((int)$wmInfo[2] === IMAGETYPE_PNG && $alpha >= 95) {
            imagecopy($baseImg, $wmImg, $x, $y, 0, 0, $ww, $wh);
        } else {
            $cut = imagecreatetruecolor($ww, $wh);
            if ($cut !== false) {
                imagecopy($cut, $baseImg, 0, 0, $x, $y, $ww, $wh);
                imagecopy($cut, $wmImg, 0, 0, 0, 0, $ww, $wh);
                imagecopymerge($baseImg, $cut, $x, $y, 0, 0, $ww, $wh, $alpha);
            }
        }

        $quality = max(50, min(100, (int)($cfg['pic_quality'] ?? 90)));
        return match ($imgType) {
            IMAGETYPE_JPEG => (bool)@imagejpeg($baseImg, $dstPath, $quality),
            IMAGETYPE_PNG  => (bool)(imagesavealpha($baseImg, true) && @imagepng($baseImg, $dstPath, 6)),
            IMAGETYPE_GIF  => (bool)@imagegif($baseImg, $dstPath),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? (bool)@imagewebp($baseImg, $dstPath, $quality) : false,
            default        => false,
        };
    }

    /**
     * Verarbeitet einen einzelnen Bild-Upload inkl. Validierung, EXIF, GD-Skalierung, Wasserzeichen & Thumbnail.
     *
     * @param array<string, mixed> $cfg
     * @param array{name: string, tmp_name: string, size: int, error: int} $file
     * @param array{title?: string, description?: string, tags?: string, active?: int} $meta
     * @return array{ok: bool, pic_id: int, error: string}
     */
    public static function handleSingleUpload(Database $db, array $cfg, array $file, int $catId, int $userId, array $meta = []): array
    {
        self::ensureSchema($db);
        if ($catId <= 0) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Ungültige Zielkategorie.'];
        }
        $errCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Upload-Fehler (Code ' . $errCode . ').'];
        }
        $tmpPath = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $fileSize = (int)($file['size'] ?? 0);
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Temporäre Upload-Datei nicht gefunden.'];
        }
        $maxBytes = max(100, (int)($cfg['pic_size'] ?? 5120)) * 1024;
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Datei überschreitet die Maximalgröße (' . (int)round($maxBytes / 1024) . ' KB).'];
        }

        $imgInfo = @getimagesize($tmpPath);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Datei ist kein gültiges Bild.'];
        }

        $allowed = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_GIF  => 'gif',
            IMAGETYPE_WEBP => 'webp',
        ];
        $imgType = (int)($imgInfo[2] ?? 0);
        if (!isset($allowed[$imgType])) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Nicht unterstütztes Bildformat (erlaubt: JPG, PNG, GIF, WebP).'];
        }

        $ext = $allowed[$imgType];
        $safeFn = self::sanitizeFilename($origName, $ext);
        $title = trim((string)($meta['title'] ?? ''));
        if ($title === '') {
            $title = pathinfo($safeFn, PATHINFO_FILENAME);
        }
        $desc = trim((string)($meta['description'] ?? ''));
        $tags = trim((string)($meta['tags'] ?? ''));
        $active = isset($meta['active']) ? ((int)$meta['active'] ? 1 : 0) : ((int)($cfg['pics_activate'] ?? 0) === 1 ? 0 : 1);

        // EXIF auslesen (JPEG)
        $exif = [];
        if ($imgType === IMAGETYPE_JPEG && function_exists('exif_read_data') && !empty($cfg['exif_active'])) {
            $ex = @exif_read_data($tmpPath, 'IFD0,EXIF', true);
            if (is_array($ex)) {
                $exif['make'] = substr(trim((string)($ex['IFD0']['Make'] ?? '')), 0, 120);
                $exif['model'] = substr(trim((string)($ex['IFD0']['Model'] ?? '')), 0, 120);
                $exif['fnumber'] = substr(trim((string)($ex['EXIF']['FNumber'] ?? '')), 0, 60);
                $exif['iso'] = substr(trim((string)($ex['EXIF']['ISOSpeedRatings'] ?? '')), 0, 60);
                $exif['focal'] = substr(trim((string)($ex['EXIF']['FocalLength'] ?? '')), 0, 60);
                $exif['exposure'] = substr(trim((string)($ex['EXIF']['ExposureTime'] ?? '')), 0, 60);
                $dtRaw = trim((string)($ex['EXIF']['DateTimeOriginal'] ?? ''));
                if (preg_match('/^(\d{4}:\d{2}:\d{2})\s+(\d{2}:\d{2}:\d{2})/', $dtRaw, $dm)) {
                    $exif['date'] = str_replace(':', '-', $dm[1]);
                    $exif['time'] = $dm[2];
                }
                $exif = array_filter($exif, static fn(string $v): bool => $v !== '');
            }
        }

        $root = self::rootDir();
        $picsAbs = $root . (string)$cfg['pics_path'];
        $thumbAbs = $root . (string)$cfg['thumb_path'];
        if (!is_dir($picsAbs)) {
            @mkdir($picsAbs, 0755, true);
        }
        if (!is_dir($thumbAbs)) {
            @mkdir($thumbAbs, 0755, true);
        }

        $tbl = $db->table(self::TABLE_PICS);
        $db->execute(
            "INSERT INTO {$tbl} (category_id, filename, title, description, tags, user_id, views_count, is_active, created_at, rating_avg, rating_count, exif_json)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, 0, 0, ?)",
            [
                $catId,
                $safeFn,
                substr($title, 0, 240),
                $desc,
                substr($tags, 0, 250),
                max(0, $userId),
                $active,
                time(),
                (string)json_encode($exif, JSON_UNESCAPED_UNICODE),
            ]
        );
        $newId = (int)$db->pdo()->lastInsertId();
        if ($newId <= 0) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Bild-ID konnte nicht ermittelt werden.'];
        }

        $finalFn = self::picFilename($newId, $safeFn);
        $dstPic = $picsAbs . $finalFn;
        $dstThumb = $thumbAbs . $finalFn;

        $okPic = self::resizeImage($tmpPath, $dstPic, $imgType, (int)($cfg['pic_width'] ?? 1920), (int)($cfg['pic_height'] ?? 1600), (int)($cfg['pic_quality'] ?? 90));
        if ($okPic && !empty($cfg['watermark'])) {
            self::applyWatermark($dstPic, $imgType, $cfg);
        }
        $okThumb = $okPic
            ? self::resizeImage($dstPic, $dstThumb, $imgType, max(120, (int)($cfg['thumb_width'] ?? 260)), max(90, (int)($cfg['thumb_height'] ?? 200)), (int)($cfg['thumb_quality'] ?? 88))
            : false;

        if (!$okPic || !$okThumb) {
            @unlink($dstPic);
            @unlink($dstThumb);
            $db->execute("DELETE FROM {$tbl} WHERE id = ?", [$newId]);
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Bild oder Thumbnail konnte nicht erzeugt werden.'];
        }

        return ['ok' => true, 'pic_id' => $newId, 'error' => ''];
    }

    /**
     * Listet Bilddateien im FTP-Import-Ordner auf.
     *
     * @param array<string, mixed> $cfg
     * @return list<string>
     */
    public static function listFtpFiles(array $cfg): array
    {
        $dir = self::rootDir() . (string)$cfg['ftp_path'];
        if (!is_dir($dir)) {
            return [];
        }
        $list = [];
        foreach (new DirectoryIterator($dir) as $fi) {
            if ($fi->isDot() || !$fi->isFile()) {
                continue;
            }
            $fn = $fi->getFilename();
            if (preg_match('/\.(jpe?g|png|gif|webp)$/i', $fn)) {
                $list[] = $fn;
            }
        }
        natsort($list);
        return array_values($list);
    }

    /**
     * Importiert eine Datei aus dem FTP-Ordner (mit Path-Guard) und entfernt sie danach.
     *
     * @param array<string, mixed> $cfg
     * @return array{ok: bool, pic_id: int, error: string}
     */
    public static function importFtpFile(Database $db, array $cfg, string $fileName, int $catId, int $userId): array
    {
        $bn = basename(str_replace('\\', '/', trim($fileName)));
        if ($bn === '' || $bn === '.' || $bn === '..') {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'Ungültiger Dateiname.'];
        }
        $ftpDir = self::rootDir() . (string)$cfg['ftp_path'];
        $realBase = @realpath($ftpDir);
        $realFile = @realpath($ftpDir . $bn);
        if ($realBase === false || $realFile === false || !str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR) || !is_file($realFile)) {
            return ['ok' => false, 'pic_id' => 0, 'error' => 'FTP-Datei nicht gefunden.'];
        }
        $res = self::handleSingleUpload($db, $cfg, [
            'name'     => $bn,
            'tmp_name' => $realFile,
            'size'     => (int)(@filesize($realFile) ?: 0),
            'error'    => UPLOAD_ERR_OK,
        ], $catId, $userId, ['active' => 1]);
        if ($res['ok']) {
            @unlink($realFile);
        }
        return $res;
    }

    /** @param array<string, mixed> $cfg */
    public static function deleteFtpFile(array $cfg, string $fileName): bool
    {
        $bn = basename(str_replace('\\', '/', trim($fileName)));
        if ($bn === '' || $bn === '.' || $bn === '..') {
            return false;
        }
        $ftpDir = self::rootDir() . (string)$cfg['ftp_path'];
        $realBase = @realpath($ftpDir);
        $realFile = @realpath($ftpDir . $bn);
        if ($realBase === false || $realFile === false || !str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR) || !is_file($realFile)) {
            return false;
        }
        return @unlink($realFile);
    }

    /** @param array<string, mixed> $cfg */
    public static function deleteImage(Database $db, array $cfg, int $picId): bool
    {
        self::ensureSchema($db);
        if ($picId <= 0) {
            return false;
        }
        $tPics = $db->table(self::TABLE_PICS);
        $pic = $db->fetchOne("SELECT id, filename FROM {$tPics} WHERE id = ?", [$picId]);
        if ($pic === null) {
            return false;
        }
        $fn = self::picFilename($picId, (string)$pic['filename']);
        if ($fn !== '') {
            $root = self::rootDir();
            foreach ([(string)$cfg['pics_path'], (string)$cfg['thumb_path']] as $relDir) {
                $realBase = @realpath($root . $relDir);
                $realFile = @realpath($root . $relDir . $fn);
                if ($realBase !== false && $realFile !== false && str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR) && is_file($realFile)) {
                    @unlink($realFile);
                }
            }
        }
        $db->execute("DELETE FROM " . $db->table(self::TABLE_COMMENTS) . " WHERE image_id = ?", [$picId]);
        $db->execute("DELETE FROM " . $db->table(self::TABLE_RATES) . " WHERE image_id = ?", [$picId]);
        $db->execute("DELETE FROM " . $db->table(self::TABLE_FAVS) . " WHERE image_id = ?", [$picId]);
        $db->execute("UPDATE " . $db->table(self::TABLE_CATS) . " SET cover_image_id = 0 WHERE cover_image_id = ?", [$picId]);
        $db->execute("DELETE FROM {$tPics} WHERE id = ?", [$picId]);
        return true;
    }

    /** @param array<string, mixed> $cfg */
    public static function deleteCategory(Database $db, array $cfg, int $catId): int
    {
        self::ensureSchema($db);
        if ($catId <= 0) {
            return 0;
        }
        $tCats = $db->table(self::TABLE_CATS);
        $tPics = $db->table(self::TABLE_PICS);
        $deletedPics = 0;

        // Unterkategorien nach oben heben (oder mitlöschen? -> wie Original: Bilder dieser Kategorie löschen, Unterkategorien auf parent=0)
        $pics = $db->fetchAll("SELECT id FROM {$tPics} WHERE category_id = ?", [$catId]);
        foreach ($pics as $p) {
            if (self::deleteImage($db, $cfg, (int)$p['id'])) {
                $deletedPics++;
            }
        }
        $db->execute("UPDATE {$tCats} SET parent_id = 0 WHERE parent_id = ?", [$catId]);
        $db->execute("DELETE FROM {$tCats} WHERE id = ?", [$catId]);
        return $deletedPics;
    }

    /**
     * Listet Kategoriesymbole in uploads/gallery/catimages/ auf.
     *
     * @param array<string, mixed> $cfg
     * @return list<string>
     */
    public static function listCategorySymbols(array $cfg): array
    {
        $dir = self::rootDir() . (string)$cfg['catimages_path'];
        if (!is_dir($dir)) {
            return [];
        }
        $list = [];
        foreach (new DirectoryIterator($dir) as $fi) {
            if ($fi->isDot() || !$fi->isFile()) {
                continue;
            }
            $fn = $fi->getFilename();
            if (preg_match('/\.(png|jpe?g|gif|webp)$/i', $fn)) {
                $list[] = $fn;
            }
        }
        natsort($list);
        return array_values($list);
    }

    /**
     * 1–10-Punkte-Bewertung mit Doppel-Vote-Schutz (User-ID bzw. IP).
     *
     * @return array{ok: bool, message: string}
     */
    public static function voteImage(Database $db, int $picId, int $score, int $userId, string $ip): array
    {
        self::ensureSchema($db);
        $score = max(1, min(10, $score));
        $tRates = $db->table(self::TABLE_RATES);
        $tPics = $db->table(self::TABLE_PICS);

        if ($userId > 0) {
            $exists = $db->fetchOne("SELECT id FROM {$tRates} WHERE image_id = ? AND user_id = ? LIMIT 1", [$picId, $userId]);
        } else {
            $exists = $db->fetchOne("SELECT id FROM {$tRates} WHERE image_id = ? AND user_id = 0 AND ip_address = ? LIMIT 1", [$picId, $ip]);
        }
        if ($exists !== null) {
            return ['ok' => false, 'message' => 'Sie haben dieses Bild bereits bewertet.'];
        }

        $db->execute(
            "INSERT INTO {$tRates} (image_id, user_id, ip_address, score, created_at) VALUES (?, ?, ?, ?, ?)",
            [$picId, max(0, $userId), substr($ip, 0, 45), $score, time()]
        );
        $agg = $db->fetchOne("SELECT COUNT(*) AS cnt, AVG(score) AS avg_s FROM {$tRates} WHERE image_id = ?", [$picId]);
        $cnt = (int)($agg['cnt'] ?? 0);
        $avg = round((float)($agg['avg_s'] ?? 0.0), 2);
        $db->execute("UPDATE {$tPics} SET rating_avg = ?, rating_count = ? WHERE id = ?", [$avg, $cnt, $picId]);

        return ['ok' => true, 'message' => 'Vielen Dank für Ihre Bewertung (' . $score . ' / 10)!'];
    }

    /** @param array<string, mixed> $cfg */
    public static function notifyAdmins(App $app, array $cfg, string $title, string $body, int $senderId = 0): int
    {
        if (empty($cfg['im_notify'])) {
            return 0;
        }
        $raw = trim((string)($cfg['notify_im'] ?? ''));
        if ($raw === '') {
            return 0;
        }
        $ids = [];
        foreach (preg_split('/[\r\n,;\s]+/', $raw) ?: [] as $tok) {
            $iv = (int)trim((string)$tok);
            if ($iv > 0 && !in_array($iv, $ids, true)) {
                $ids[] = $iv;
            }
        }
        if ($ids === []) {
            return 0;
        }
        $fromId = $senderId > 0 ? $senderId : $app->auth()->id();
        if ($fromId <= 0) {
            $fromId = (int)($app->db()->fetchValue('SELECT id FROM ' . $app->db()->table('users') . ' WHERE is_main_admin = 1 ORDER BY id ASC LIMIT 1') ?? 0);
        }
        if ($fromId <= 0) {
            return 0;
        }
        $sent = 0;
        foreach ($ids as $rid) {
            if ($rid <= 0 || $rid === $fromId) {
                continue;
            }
            try {
                $app->pm()->send($fromId, $rid, substr($title, 0, 190), $body);
                $sent++;
            } catch (\Throwable) {
                // Ignorieren
            }
        }
        return $sent;
    }

    /**
     * Erstellt & speichert eine E-Card und sendet die Benachrichtigungs-E-Mail über den Core-Mailer.
     *
     * @param array<string, mixed> $cfg
     * @return array{ok: bool, token: string, error: string}
     */
    public static function createAndSendEcard(
        App $app,
        array $cfg,
        int $picId,
        string $senderName,
        string $senderEmail,
        string $receiverName,
        string $receiverEmail,
        string $headline,
        string $message
    ): array {
        $db = $app->db();
        self::ensureSchema($db);

        $senderName = trim($senderName);
        $senderEmail = trim($senderEmail);
        $receiverName = trim($receiverName);
        $receiverEmail = trim($receiverEmail);
        $headline = trim($headline);
        $message = trim($message);

        if ($senderName === '' || $receiverName === '' || $message === '') {
            return ['ok' => false, 'token' => '', 'error' => 'Bitte Absendername, Empfängername und Nachricht ausfüllen.'];
        }
        if (filter_var($senderEmail, FILTER_VALIDATE_EMAIL) === false || filter_var($receiverEmail, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'token' => '', 'error' => 'Bitte gültige E-Mail-Adressen für Absender und Empfänger angeben.'];
        }

        $token = bin2hex(random_bytes(16));
        $tEc = $db->table(self::TABLE_ECARDS);
        $db->execute(
            "INSERT INTO {$tEc} (image_id, token, sender_name, sender_email, receiver_name, receiver_email, headline, message, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $picId,
                $token,
                substr($senderName, 0, 120),
                substr($senderEmail, 0, 180),
                substr($receiverName, 0, 120),
                substr($receiverEmail, 0, 180),
                substr($headline !== '' ? $headline : 'Eine E-Card für dich!', 0, 240),
                $message,
                time(),
            ]
        );

        $siteName = trim($app->config()->getString('site_name', 'MyNextCMS')) ?: 'MyNextCMS';
        $siteUrl = rtrim($app->config()->getString('site_url', ''), '/');
        $viewUrl = ($siteUrl !== '' ? $siteUrl . '/' : '') . 'index.php?route=gallery&mode=ecard-show&card=' . rawurlencode($token);
        $subject = '[' . $siteName . '] Neue E-Card von ' . $senderName;

        $body = "Hallo {$receiverName},\n\n"
            . "{$senderName} hat dir auf {$siteName} eine persönliche E-Card geschickt!\n\n";
        if ((int)($cfg['ecard_type'] ?? 1) === 2) {
            $body .= "Betreff: " . ($headline !== '' ? $headline : 'E-Card') . "\n\n"
                . $message . "\n\n";
        }
        $body .= "Hier kannst du deine E-Card ansehen:\n{$viewUrl}\n\n"
            . "Viele Grüße,\n{$siteName}";

        $app->mailer()->send($receiverEmail, $subject, $body, false, $senderEmail, $senderName);

        return ['ok' => true, 'token' => $token, 'error' => ''];
    }
}
