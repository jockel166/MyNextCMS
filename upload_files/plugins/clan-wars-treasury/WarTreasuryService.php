<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanWarsTreasury;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Flags;
use PDO;

/**
 * Zentrale Daten-, Schema-, Upload-, Statistik- & Style-Schicht für AddOn #15
 * „Warplaner & Clankasse 2.0“ (100 % Clean-Room, PHP 8.5, 0 Core-Patches).
 */
final class WarTreasuryService
{
    public const string CONFIG_GROUP = 'plugin_clan_wars';
    public const string CONFIG_KEY = 'plug_war_config';

    /** @var array<int, bool> */
    private static array $schemaReady = [];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_clan_wars')) {
            return;
        }
        $oid = spl_object_id($db);
        if (!empty(self::$schemaReady[$oid])) {
            return;
        }

        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        $pdo = $db->pdo();

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_wars` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                squad_name TEXT NOT NULL DEFAULT 'Main Squad',
                opponent TEXT NOT NULL,
                game TEXT NOT NULL DEFAULT '',
                match_type TEXT NOT NULL DEFAULT '5on5',
                maps TEXT NOT NULL DEFAULT '',
                match_at INTEGER NOT NULL,
                score_us INTEGER NOT NULL DEFAULT 0,
                score_them INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'upcoming',
                report TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_lineup` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                war_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT 'yes',
                note TEXT NOT NULL DEFAULT '',
                updated_at INTEGER NOT NULL DEFAULT 0,
                UNIQUE(war_id, user_id)
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_treasury` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                entry_type TEXT NOT NULL DEFAULT 'income',
                amount_cents INTEGER NOT NULL DEFAULT 0,
                category TEXT NOT NULL DEFAULT 'Beitrag',
                description TEXT NOT NULL DEFAULT '',
                user_id INTEGER NOT NULL DEFAULT 0,
                booked_at INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_results` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                war_id INTEGER NOT NULL,
                map_id INTEGER NOT NULL DEFAULT 0,
                map_name TEXT NOT NULL DEFAULT '',
                map_image TEXT NOT NULL DEFAULT '',
                score_us INTEGER NOT NULL DEFAULT 0,
                score_them INTEGER NOT NULL DEFAULT 0,
                screen_image TEXT NOT NULL DEFAULT '',
                player_ids_json TEXT NOT NULL DEFAULT '[]',
                sorting INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_games` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                image_file TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_squads` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                member_ids_json TEXT NOT NULL DEFAULT '[]',
                image_file TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_matches` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                image_file TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_types` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_locations` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                game_name TEXT NOT NULL DEFAULT '',
                server_ip TEXT NOT NULL DEFAULT '',
                server_port TEXT NOT NULL DEFAULT '',
                info_text TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_maps` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                game_id INTEGER NOT NULL DEFAULT 0,
                game_name TEXT NOT NULL DEFAULT '',
                name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                image_file TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_fields` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                is_required INTEGER NOT NULL DEFAULT 0,
                min_role TEXT NOT NULL DEFAULT 'guest',
                field_type TEXT NOT NULL DEFAULT 'input',
                options_json TEXT NOT NULL DEFAULT '[]',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_join_fields` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                question TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                is_required INTEGER NOT NULL DEFAULT 0,
                is_textarea INTEGER NOT NULL DEFAULT 0,
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_applications` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name TEXT NOT NULL DEFAULT '',
                last_name TEXT NOT NULL DEFAULT '',
                gender TEXT NOT NULL DEFAULT 'm',
                birthday TEXT NOT NULL DEFAULT '',
                nickname TEXT NOT NULL DEFAULT '',
                email TEXT NOT NULL DEFAULT '',
                discord TEXT NOT NULL DEFAULT '',
                user_id INTEGER NOT NULL DEFAULT 0,
                answers_json TEXT NOT NULL DEFAULT '{}',
                status TEXT NOT NULL DEFAULT 'new',
                reply_text TEXT NOT NULL DEFAULT '',
                ip_hash TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0,
                replied_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_wars` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `squad_name` VARCHAR(80) NOT NULL DEFAULT 'Main Squad',
                `opponent` VARCHAR(120) NOT NULL,
                `game` VARCHAR(80) NOT NULL DEFAULT '',
                `match_type` VARCHAR(48) NOT NULL DEFAULT '5on5',
                `maps` VARCHAR(255) NOT NULL DEFAULT '',
                `match_at` INT UNSIGNED NOT NULL,
                `score_us` INT UNSIGNED NOT NULL DEFAULT 0,
                `score_them` INT UNSIGNED NOT NULL DEFAULT 0,
                `status` VARCHAR(16) NOT NULL DEFAULT 'upcoming',
                `report` TEXT NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_match_at` (`match_at`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_lineup` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `war_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'yes',
                `note` VARCHAR(160) NOT NULL DEFAULT '',
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_war_user` (`war_id`, `user_id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_treasury` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `entry_type` VARCHAR(16) NOT NULL DEFAULT 'income',
                `amount_cents` INT UNSIGNED NOT NULL DEFAULT 0,
                `category` VARCHAR(64) NOT NULL DEFAULT 'Beitrag',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `booked_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_booked_at` (`booked_at`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_results` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `war_id` INT UNSIGNED NOT NULL,
                `map_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `map_name` VARCHAR(120) NOT NULL DEFAULT '',
                `map_image` VARCHAR(200) NOT NULL DEFAULT '',
                `score_us` INT UNSIGNED NOT NULL DEFAULT 0,
                `score_them` INT UNSIGNED NOT NULL DEFAULT 0,
                `screen_image` VARCHAR(200) NOT NULL DEFAULT '',
                `player_ids_json` TEXT NOT NULL,
                `sorting` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_war_id` (`war_id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_games` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `description` VARCHAR(160) NOT NULL DEFAULT '',
                `image_file` VARCHAR(200) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_squads` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `description` VARCHAR(160) NOT NULL DEFAULT '',
                `member_ids_json` TEXT NOT NULL,
                `image_file` VARCHAR(200) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_matches` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `description` VARCHAR(160) NOT NULL DEFAULT '',
                `image_file` VARCHAR(200) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_types` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `description` VARCHAR(160) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_locations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `game_name` VARCHAR(80) NOT NULL DEFAULT '',
                `server_ip` VARCHAR(120) NOT NULL DEFAULT '',
                `server_port` VARCHAR(40) NOT NULL DEFAULT '',
                `info_text` VARCHAR(200) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_maps` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `game_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `game_name` VARCHAR(80) NOT NULL DEFAULT '',
                `name` VARCHAR(120) NOT NULL,
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `image_file` VARCHAR(200) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                KEY `idx_game_id` (`game_id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_fields` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL,
                `is_required` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `min_role` VARCHAR(24) NOT NULL DEFAULT 'guest',
                `field_type` VARCHAR(24) NOT NULL DEFAULT 'input',
                `options_json` TEXT NOT NULL,
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_join_fields` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `question` VARCHAR(160) NOT NULL,
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `is_required` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_textarea` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_war_applications` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `first_name` VARCHAR(80) NOT NULL DEFAULT '',
                `last_name` VARCHAR(80) NOT NULL DEFAULT '',
                `gender` VARCHAR(8) NOT NULL DEFAULT 'm',
                `birthday` VARCHAR(16) NOT NULL DEFAULT '',
                `nickname` VARCHAR(80) NOT NULL DEFAULT '',
                `email` VARCHAR(160) NOT NULL DEFAULT '',
                `discord` VARCHAR(80) NOT NULL DEFAULT '',
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `answers_json` TEXT NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'new',
                `reply_text` TEXT NOT NULL,
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `replied_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_status` (`status`)
            ) {$eng};");
        }

        // Auto-Migration für bestehende plug_wars & plug_treasury Tabellen (abwärtskompatibel zu v1.0.0)
        self::ensureColumns($db, 'plug_wars', [
            'game_id'                 => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'squad_id'                => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'match_kind_id'           => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'match_kind'              => ['sqlite' => "TEXT NOT NULL DEFAULT 'Funwar'", 'mysql' => "VARCHAR(64) NOT NULL DEFAULT 'Funwar'"],
            'play_type_id'            => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'location_id'             => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'location_text'           => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(160) NOT NULL DEFAULT ''"],
            'opponent_tag'            => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(64) NOT NULL DEFAULT ''"],
            'opponent_leader'         => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''"],
            'opponent_email'          => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(160) NOT NULL DEFAULT ''"],
            'opponent_email_public'   => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0'],
            'opponent_discord'        => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''"],
            'opponent_discord_public' => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0'],
            'opponent_homepage'       => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(200) NOT NULL DEFAULT ''"],
            'opponent_country'        => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(16) NOT NULL DEFAULT ''"],
            'our_country'             => ['sqlite' => "TEXT NOT NULL DEFAULT 'DE'",  'mysql' => "VARCHAR(16) NOT NULL DEFAULT 'DE'"],
            'opponent_fighters'       => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''"],
            'our_fighters_json'       => ['sqlite' => "TEXT NOT NULL DEFAULT '[]'",  'mysql' => 'TEXT NULL'],
            'external_fighters'       => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''"],
            'rounds_planned'          => ['sqlite' => 'INTEGER NOT NULL DEFAULT 2',  'mysql' => 'TINYINT UNSIGNED NOT NULL DEFAULT 2'],
            'state'                   => ['sqlite' => "TEXT NOT NULL DEFAULT 'active'", 'mysql' => "VARCHAR(16) NOT NULL DEFAULT 'active'"],
            'is_no_play'              => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0'],
            'result_wins'             => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0'],
            'result_losses'           => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0'],
            'result_draws'            => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0'],
            'opponent_logo'           => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(200) NOT NULL DEFAULT ''"],
            'extra_fields_json'       => ['sqlite' => "TEXT NOT NULL DEFAULT '{}'",  'mysql' => 'TEXT NULL'],
            'our_notes'               => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => 'TEXT NULL'],
            'reply_text'              => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => 'TEXT NULL'],
            'created_by_id'           => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'created_by_nick'         => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''"],
            'updated_at'              => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
        ]);

        self::ensureColumns($db, 'plug_treasury', [
            'user_nick'    => ['sqlite' => "TEXT NOT NULL DEFAULT ''",   'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''"],
            'is_active'    => ['sqlite' => 'INTEGER NOT NULL DEFAULT 1', 'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1'],
            'is_voluntary' => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0', 'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0'],
            'updated_at'   => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0', 'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
        ]);

        self::$schemaReady[$oid] = true;
        $db->markSchemaChecked('plug_clan_wars');
    }

    /** @param array<string, array{sqlite: string, mysql: string}> $columns */
    private static function ensureColumns(Database $db, string $tableShort, array $columns): void
    {
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        $tbl = $db->table($tableShort);
        $existing = [];
        if ($driver === 'sqlite') {
            foreach ($db->fetchAll("PRAGMA table_info({$tbl})") as $col) {
                $existing[(string)$col['name']] = true;
            }
        } else {
            foreach ($db->fetchAll("SHOW COLUMNS FROM {$tbl}") as $col) {
                $existing[(string)$col['Field']] = true;
            }
        }

        foreach ($columns as $name => $defs) {
            if (!isset($existing[$name])) {
                $sqlDef = $driver === 'sqlite' ? $defs['sqlite'] : $defs['mysql'];
                $db->pdo()->exec("ALTER TABLE {$tbl} ADD COLUMN `{$name}` {$sqlDef}");
            }
        }
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'war_enabled'          => 1,
            'clan_tag'             => 'mNG |',
            'our_country'          => 'DE',
            'wars_enabled'         => 1,
            'wars_min_role'        => 'guest',
            'wars_per_page'        => 10,
            'lineup_min_role'      => 'member',
            'fightus_enabled'      => 1,
            'fightus_min_role'     => 'guest',
            'fightus_captcha'      => 1,
            'stats_enabled'        => 1,
            'stats_min_role'       => 'guest',
            'maps_enabled'         => 1,
            'maps_min_role'        => 'guest',
            'maps_per_page'        => 10,
            'squads_enabled'       => 1,
            'squads_min_role'      => 'guest',
            'squads_collapsible'   => 0,
            'squads_per_page'      => 10,
            'joinus_enabled'       => 1,
            'joinus_min_role'      => 'guest',
            'joinus_min_age_on'    => 1,
            'joinus_min_age'       => 16,
            'joinus_per_page_admin'=> 10,
            'treasury_enabled'     => 1,
            'treasury_min_role'    => 'member',
            'treasury_per_page_in' => 10,
            'treasury_per_page_out'=> 10,
            'voluntary_enabled'    => 1,
            'voluntary_min_role'   => 'user',
            'bank_holder'          => '',
            'bank_name'            => '',
            'bank_account'         => '',
            'bank_bic'             => '',
            'navbox_combined'      => 1,
            'navbox_max'           => 4,
            'navbox_scroll'        => 0,
            'navbox_scroll_dir'    => 'up',
            'navbox_scroll_height' => 210,
            'navbox_scroll_speed'  => 18,
            'admin_per_page'       => 15,
            'max_img_width'        => 120,
            'max_img_height'       => 120,
            'notify_war_emails'    => '',
            'notify_war_pm_ids'    => '1',
            'notify_join_emails'   => '',
            'notify_join_pm_ids'   => '1',
            'notify_cash_emails'   => '',
            'notify_cash_pm_ids'   => '1',
            'color_win'            => '#16a34a',
            'color_loss'           => '#dc2626',
            'color_draw'           => '#d97706',
            'color_other'          => '#2268a0',
            'color_accent'         => '#147a42',
            'color_bg_div'         => '#000000',
            'color_bg_text'        => '#000000',
            'color_bar_bg'         => '#a4b6c4',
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
        return array_merge($def, $stored);
    }

    /** @param array<string, mixed> $cfg */
    public static function saveConfig(Database $db, Config $config, array $cfg): void
    {
        $config->save($db, self::CONFIG_KEY, array_merge(self::defaultConfig(), $cfg), self::CONFIG_GROUP);
    }

    public static function hasMinRole(App $app, string $minRole): bool
    {
        $r = strtolower(trim($minRole));
        if ($r === '' || $r === 'guest') {
            return true;
        }
        return $app->auth()->hasMinRole($r);
    }

    public static function basePrefix(): string
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script === '' || !str_contains($script, '.php')) {
            return '/';
        }
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($dir === '/admin') {
            $dir = '';
        } elseif (str_ends_with($dir, '/admin')) {
            $dir = substr($dir, 0, -6);
        }
        if ($dir === '' || $dir === '.' || $dir === '/') {
            return '/';
        }
        return rtrim($dir, '/') . '/';
    }

    public static function formatEur(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.') . ' €';
    }

    public static function parseEurToCents(string $raw): int
    {
        $s = trim(str_replace(['€', 'EUR', ' '], '', $raw));
        if ($s === '') {
            return 0;
        }
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        }
        return max(0, (int)round(((float)$s) * 100));
    }

    public static function uploadBaseDir(): string
    {
        return str_replace('\\', '/', dirname(__DIR__, 2)) . '/uploads/wars';
    }

    public static function resolveAssetUrl(string $fileName, string $subDir = 'images'): string
    {
        $clean = basename(str_replace('\\', '/', trim($fileName)));
        if ($clean === '' || $clean === '.' || $clean === '..' || !preg_match('/^[a-zA-Z0-9._\-() ]+$/', $clean)) {
            return '';
        }
        $sub = in_array($subDir, ['images', 'maps', 'screens'], true) ? $subDir : 'images';
        $full = self::uploadBaseDir() . '/' . $sub . '/' . $clean;
        if (!is_file($full)) {
            return '';
        }
        return self::basePrefix() . 'uploads/wars/' . $sub . '/' . rawurlencode($clean);
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok: bool, file: string, error: string}
     */
    public static function handleImageUpload(array $file, string $subDir = 'images', string $prefix = 'war'): array
    {
        if (empty($file['tmp_name']) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'file' => '', 'error' => 'Keine gültige Datei ausgewählt.'];
        }
        $tmp = (string)$file['tmp_name'];
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 6 * 1024 * 1024) {
            return ['ok' => false, 'file' => '', 'error' => 'Dateigröße muss zwischen 1 Byte und 6 MB liegen.'];
        }
        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return ['ok' => false, 'file' => '', 'error' => 'Nur JPG, PNG, WebP oder GIF erlaubt.'];
        }
        $info = @getimagesize($tmp);
        if (!is_array($info) || ($info[0] ?? 0) <= 0) {
            return ['ok' => false, 'file' => '', 'error' => 'Datei ist kein gültiges Bild.'];
        }

        $sub = in_array($subDir, ['images', 'maps', 'screens'], true) ? $subDir : 'images';
        $dir = self::uploadBaseDir() . '/' . $sub;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ht = self::uploadBaseDir() . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl|sh)$\">\n    Require all denied\n</FilesMatch>\n");
        }

        $safeBase = preg_replace('/[^a-z0-9_\-]/i', '_', pathinfo((string)($file['name'] ?? 'img'), PATHINFO_FILENAME)) ?: 'img';
        $safeBase = substr($safeBase, 0, 42);
        $targetName = $prefix . '_' . date('Ymd_His') . '_' . Security::randomHex(3) . '_' . $safeBase . '.' . $ext;
        $targetPath = $dir . '/' . $targetName;

        $moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $targetPath) : @copy($tmp, $targetPath);
        if (!$moved) {
            return ['ok' => false, 'file' => '', 'error' => 'Bild konnte nicht gespeichert werden.'];
        }
        return ['ok' => true, 'file' => $targetName, 'error' => ''];
    }

    /** Clean-Room Flaggen-Ausgabe über zentralen Services\Flags */
    public static function renderFlag(string $code, int $width = 18): string
    {
        $c = trim($code);
        if ($c === '') {
            return '';
        }
        $norm = Flags::resolveCode($c);
        if ($norm === '') {
            return '';
        }
        return Flags::svg($norm, $width, Flags::label($norm));
    }

    /** Clean-Room Game-Icon (echtes Upload-Bild falls vorhanden, sonst SVG-Badge) */
    public static function renderGameIcon(string $gameName, string $imageFile = '', int $size = 20): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $url = $imageFile !== '' ? self::resolveAssetUrl($imageFile, 'images') : '';
        if ($url !== '') {
            return '<img src="' . $e($url) . '" alt="' . $e($gameName) . '" title="' . $e($gameName) . '" '
                . 'style="width:' . $size . 'px;height:' . $size . 'px;object-fit:contain;border-radius:4px;vertical-align:middle;" loading="lazy">';
        }
        $abbr = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $gameName) ?: 'GW', 0, 3));
        return '<span title="' . $e($gameName) . '" style="display:inline-flex;align-items:center;justify-content:center;'
            . 'min-width:' . $size . 'px;height:' . $size . 'px;padding:0 4px;border-radius:4px;'
            . 'background:var(--mnc-header-bg,linear-gradient(135deg,#147a42,#0f5c32));color:#fff;font-size:' . max(9, (int)round($size * 0.48)) . 'px;'
            . 'font-weight:800;letter-spacing:0.02em;vertical-align:middle;">' . $e($abbr) . '</span>';
    }

    /** Clean-Room Squad-Logo (echtes Upload-Bild falls vorhanden, sonst SVG-Wappen) */
    public static function renderSquadLogo(string $squadName, string $imageFile = '', int $size = 56): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $url = $imageFile !== '' ? self::resolveAssetUrl($imageFile, 'images') : '';
        if ($url !== '') {
            return '<img src="' . $e($url) . '" alt="' . $e($squadName) . '" '
                . 'style="width:' . $size . 'px;height:' . $size . 'px;object-fit:contain;border-radius:10px;background:rgba(15,23,42,.35);padding:4px;border:1px solid var(--mnc-border);" loading="lazy">';
        }
        $init = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $squadName) ?: 'SQ', 0, 2));
        return '<div style="width:' . $size . 'px;height:' . $size . 'px;border-radius:10px;'
            . 'background:var(--mnc-header-bg,linear-gradient(135deg,#147a42,#0b3d22));border:1px solid var(--mnc-tint-border,rgba(34,197,94,.4));'
            . 'display:flex;align-items:center;justify-content:center;color:#fff;font-weight:900;font-size:' . max(14, (int)round($size * 0.34)) . 'px;'
            . 'box-shadow:inset 0 1px 0 rgba(255,255,255,.2);">' . $e($init) . '</div>';
    }

    /** Clean-Room Map-Vorschau (Upload-Bild in maps/ oder taktische Clean-Room-SVG-Karte) */
    public static function renderMapThumb(string $mapName, string $imageFile = '', string $gameName = '', bool $lightbox = true): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $url = $imageFile !== '' ? self::resolveAssetUrl($imageFile, 'maps') : '';
        if ($url === '' && $imageFile !== '') {
            $url = self::resolveAssetUrl($imageFile, 'images');
        }
        if ($url !== '') {
            $img = '<img src="' . $e($url) . '" alt="' . $e($mapName) . '" class="mnc-wt-mapimg" loading="lazy">';
            if ($lightbox) {
                return '<a href="' . $e($url) . '" data-mnc-lightbox="1" title="' . $e($mapName) . '">' . $img . '</a>';
            }
            return $img;
        }

        // Taktische Clean-Room-SVG-Karte (0 Fremdgrafiken)
        $label = $e($mapName !== '' ? $mapName : 'Map');
        $sub = $e($gameName !== '' ? $gameName : 'Tactical Arena');
        return '<div class="mnc-wt-mapsvg">'
            . '<svg viewBox="0 0 300 150" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
            . '<defs><linearGradient id="mncWtG" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="#0d291b"/><stop offset="100%" stop-color="#174c31"/></linearGradient></defs>'
            . '<rect width="300" height="150" fill="url(#mncWtG)"/>'
            . '<g stroke="rgba(110,231,183,0.16)" stroke-width="1">'
            . '<line x1="0" y1="30" x2="300" y2="30"/><line x1="0" y1="60" x2="300" y2="60"/>'
            . '<line x1="0" y1="90" x2="300" y2="90"/><line x1="0" y1="120" x2="300" y2="120"/>'
            . '<line x1="60" y1="0" x2="60" y2="150"/><line x1="120" y1="0" x2="120" y2="150"/>'
            . '<line x1="180" y1="0" x2="180" y2="150"/><line x1="240" y1="0" x2="240" y2="150"/>'
            . '</g>'
            . '<circle cx="150" cy="75" r="38" fill="none" stroke="rgba(52,211,153,0.32)" stroke-width="1.5" stroke-dasharray="4 3"/>'
            . '<circle cx="150" cy="75" r="5" fill="#34d399"/>'
            . '<text x="150" y="64" text-anchor="middle" fill="#ecfdf5" font-size="16" font-weight="800" font-family="system-ui,sans-serif">' . $label . '</text>'
            . '<text x="150" y="108" text-anchor="middle" fill="#86efac" font-size="11" font-weight="600" font-family="system-ui,sans-serif">' . $sub . '</text>'
            . '</svg></div>';
    }

    /** Berechnet Gesamtscore & Status eines Wars aus seinen Runden in plug_war_results neu */
    public static function recalculateWarTotals(Database $db, int $warId): void
    {
        $rounds = $db->fetchAll(
            'SELECT score_us, score_them, map_name FROM ' . $db->table('plug_war_results') . ' WHERE war_id = ? ORDER BY sorting ASC, id ASC',
            [$warId]
        );
        if ($rounds === []) {
            return;
        }
        $totUs = 0;
        $totThem = 0;
        $w = 0;
        $l = 0;
        $d = 0;
        $mapNames = [];
        foreach ($rounds as $r) {
            $u = (int)$r['score_us'];
            $t = (int)$r['score_them'];
            $totUs += $u;
            $totThem += $t;
            if ($u > $t) {
                $w++;
            } elseif ($u < $t) {
                $l++;
            } else {
                $d++;
            }
            $mn = trim((string)$r['map_name']);
            if ($mn !== '' && !in_array($mn, $mapNames, true)) {
                $mapNames[] = $mn;
            }
        }
        $war = $db->fetchOne('SELECT state, is_no_play, maps FROM ' . $db->table('plug_wars') . ' WHERE id = ? LIMIT 1', [$warId]);
        $status = $totUs > $totThem ? 'win' : ($totUs < $totThem ? 'loss' : 'draw');
        if (is_array($war) && !empty($war['is_no_play'])) {
            $status = 'no_play';
        }
        $update = [
            'score_us'      => $totUs,
            'score_them'    => $totThem,
            'result_wins'   => $w,
            'result_losses' => $l,
            'result_draws'  => $d,
            'status'        => $status,
            'updated_at'    => time(),
        ];
        if (is_array($war) && trim((string)($war['maps'] ?? '')) === '' && $mapNames !== []) {
            $update['maps'] = implode(', ', $mapNames);
        }
        $db->update('plug_wars', $update, ['id' => $warId]);
    }

    /**
     * Vollständige 1:1 Clanwar-Statistik (Wars, Runden, Punkte, Durchschnitte & Aufschlüsselungen).
     *
     * @return array<string, mixed>
     */
    public static function computeClanStats(Database $db): array
    {
        self::ensureSchema($db);
        $wTbl = $db->table('plug_wars');
        $rTbl = $db->table('plug_war_results');
        $lTbl = $db->table('plug_war_lineup');

        $wars = $db->fetchAll("SELECT id, squad_name, game, match_type, match_kind, location_text, score_us, score_them, status, state, is_no_play FROM {$wTbl}");
        $rounds = $db->fetchAll("SELECT war_id, score_us, score_them, map_name, map_image, screen_image FROM {$rTbl}");
        $lineups = $db->fetchAll("SELECT status FROM {$lTbl}");

        $totalWars = count($wars);
        $finishedWars = 0;
        $warWins = 0;
        $warDraws = 0;
        $warLosses = 0;
        $warNoPlay = 0;

        $byType = [];
        $bySquad = [];
        $byMatchKind = [];
        $byGame = [];
        $byLocation = [];

        foreach ($wars as $w) {
            $st = (string)$w['status'];
            $noPlay = !empty($w['is_no_play']) || $st === 'no_play';
            if ($noPlay) {
                $warNoPlay++;
            } elseif ($st === 'win') {
                $warWins++;
                $finishedWars++;
            } elseif ($st === 'draw') {
                $warDraws++;
                $finishedWars++;
            } elseif ($st === 'loss') {
                $warLosses++;
                $finishedWars++;
            } elseif ((string)($w['state'] ?? '') === 'finished') {
                $finishedWars++;
            }

            $tp = trim((string)($w['match_type'] ?? ''));
            if ($tp !== '') {
                $byType[$tp] = ($byType[$tp] ?? 0) + 1;
            }
            $sq = trim((string)($w['squad_name'] ?? ''));
            if ($sq !== '') {
                $bySquad[$sq] = ($bySquad[$sq] ?? 0) + 1;
            }
            $mk = trim((string)($w['match_kind'] ?? ''));
            if ($mk !== '') {
                $byMatchKind[$mk] = ($byMatchKind[$mk] ?? 0) + 1;
            }
            $gm = trim((string)($w['game'] ?? ''));
            if ($gm !== '') {
                $byGame[$gm] = ($byGame[$gm] ?? 0) + 1;
            }
            $lc = trim((string)($w['location_text'] ?? ''));
            $lcKey = $lc !== '' ? $lc : 'Keine Angabe';
            $byLocation[$lcKey] = ($byLocation[$lcKey] ?? 0) + 1;
        }

        $totalRounds = count($rounds);
        $rndWins = 0;
        $rndDraws = 0;
        $rndLosses = 0;
        $ptsUs = 0;
        $ptsThem = 0;
        $ptsWinSum = 0;
        $ptsDrawSum = 0;
        $ptsLossSum = 0;
        $mapsWithPic = 0;
        $screensCnt = 0;

        foreach ($rounds as $r) {
            $u = (int)$r['score_us'];
            $t = (int)$r['score_them'];
            $ptsUs += $u;
            $ptsThem += $t;
            if ($u > $t) {
                $rndWins++;
                $ptsWinSum += $u;
            } elseif ($u < $t) {
                $rndLosses++;
                $ptsLossSum += $t;
            } else {
                $rndDraws++;
                $ptsDrawSum += $u;
            }
            if (trim((string)$r['map_image']) !== '') {
                $mapsWithPic++;
            }
            if (trim((string)$r['screen_image']) !== '') {
                $screensCnt++;
            }
        }

        // Fallback wenn Wars direkt ohne Runden angelegt wurden
        if ($totalRounds === 0 && $finishedWars > 0) {
            foreach ($wars as $w) {
                $u = (int)$w['score_us'];
                $t = (int)$w['score_them'];
                if ($u === 0 && $t === 0) {
                    continue;
                }
                $ptsUs += $u;
                $ptsThem += $t;
                if ($u > $t) {
                    $rndWins++;
                    $ptsWinSum += $u;
                } elseif ($u < $t) {
                    $rndLosses++;
                    $ptsLossSum += $t;
                } else {
                    $rndDraws++;
                    $ptsDrawSum += $u;
                }
                $totalRounds++;
            }
        }

        $luYes = 0;
        $luMaybe = 0;
        $luNo = 0;
        foreach ($lineups as $lu) {
            match ((string)$lu['status']) {
                'yes'   => $luYes++,
                'maybe' => $luMaybe++,
                default => $luNo++,
            };
        }
        $luTotal = max(1, $luYes + $luMaybe + $luNo);

        arsort($byType);
        arsort($byMatchKind);
        arsort($byGame);
        arsort($byLocation);

        // Squads 1:1 auf aktive War-Squads aus plug_war_squads begrenzen (falls vorhanden & gematcht)
        $definedSquads = $db->fetchAll('SELECT name FROM ' . $db->table('plug_war_squads') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');
        if ($definedSquads !== []) {
            $filteredSquads = [];
            foreach ($definedSquads as $ds) {
                $sn = trim((string)$ds['name']);
                if ($sn !== '') {
                    $filteredSquads[$sn] = (int)($bySquad[$sn] ?? 0);
                }
            }
            if (array_sum($filteredSquads) > 0) {
                $bySquad = $filteredSquads;
            } else {
                arsort($bySquad);
            }
        } else {
            arsort($bySquad);
        }

        $playedWars = max(1, $warWins + $warDraws + $warLosses);
        $warWinRate = ($warWins + $warDraws + $warLosses) > 0 ? round(($warWins / $playedWars) * 100) : 0;
        $roundWinRate = $totalRounds > 0 ? round(($rndWins / $totalRounds) * 100) : 0;

        return [
            'total_wars'      => $totalWars,
            'finished_wars'   => $finishedWars,
            'war_wins'        => $warWins,
            'war_draws'       => $warDraws,
            'war_losses'      => $warLosses,
            'war_no_play'     => $warNoPlay,
            'war_win_rate'    => (int)$warWinRate,
            'total_rounds'    => $totalRounds,
            'round_wins'      => $rndWins,
            'round_draws'     => $rndDraws,
            'round_losses'    => $rndLosses,
            'round_win_rate'  => (int)$roundWinRate,
            'pts_us'          => $ptsUs,
            'pts_them'        => $ptsThem,
            'pts_total'       => $ptsUs + $ptsThem,
            'pts_win_sum'     => $ptsWinSum,
            'pts_draw_sum'    => $ptsDrawSum,
            'pts_loss_sum'    => $ptsLossSum,
            'maps_with_pic'   => $mapsWithPic,
            'screens_count'   => $screensCnt,
            'games_count'     => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_games')) ?? 0),
            'squads_count'    => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_squads')) ?? 0),
            'matches_count'   => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_matches')) ?? 0),
            'types_count'     => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_types')) ?? 0),
            'locations_count' => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_locations')) ?? 0),
            'maps_pool_count' => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_war_maps')) ?? 0),
            'lineup_yes_avg'  => ($luYes + $luMaybe + $luNo) > 0 ? round($luYes / $luTotal, 2) : 0.0,
            'lineup_maybe_avg'=> ($luYes + $luMaybe + $luNo) > 0 ? round($luMaybe / $luTotal, 2) : 0.0,
            'lineup_no_avg'   => ($luYes + $luMaybe + $luNo) > 0 ? round($luNo / $luTotal, 2) : 0.0,
            'by_type'         => $byType,
            'by_squad'        => $bySquad,
            'by_match_kind'   => $byMatchKind,
            'by_game'         => $byGame,
            'by_location'     => $byLocation,
        ];
    }

    /**
     * Persönliche War-Statistik eines Spielers (für Profil-Tab „War Infos“).
     *
     * @return array<string, mixed>
     */
    public static function computeUserWarStats(Database $db, int $userId): array
    {
        self::ensureSchema($db);
        if ($userId <= 0) {
            return ['rounds' => 0, 'wins' => 0, 'draws' => 0, 'losses' => 0, 'pts_us' => 0, 'pts_them' => 0, 'wars_count' => 0, 'recent' => []];
        }

        $rTbl = $db->table('plug_war_results');
        $wTbl = $db->table('plug_wars');
        $rounds = $db->fetchAll("SELECT war_id, score_us, score_them, player_ids_json FROM {$rTbl} WHERE player_ids_json != '[]' AND player_ids_json != ''");

        $wins = 0;
        $draws = 0;
        $losses = 0;
        $ptsUs = 0;
        $ptsThem = 0;
        $warIds = [];

        foreach ($rounds as $r) {
            $ids = json_decode((string)$r['player_ids_json'], true);
            if (!is_array($ids) || !in_array($userId, array_map('intval', $ids), true)) {
                continue;
            }
            $u = (int)$r['score_us'];
            $t = (int)$r['score_them'];
            $ptsUs += $u;
            $ptsThem += $t;
            if ($u > $t) {
                $wins++;
            } elseif ($u < $t) {
                $losses++;
            } else {
                $draws++;
            }
            $warIds[(int)$r['war_id']] = true;
        }

        // Auch Wars prüfen, bei denen Spieler über our_fighters_json oder Lineup 'yes' eingetragen sind
        $luRows = $db->fetchAll(
            'SELECT war_id FROM ' . $db->table('plug_war_lineup') . " WHERE user_id = ? AND status = 'yes'",
            [$userId]
        );
        foreach ($luRows as $lr) {
            $warIds[(int)$lr['war_id']] = true;
        }

        $recent = [];
        if ($warIds !== []) {
            $idList = array_slice(array_keys($warIds), 0, 50);
            $ph = implode(',', array_fill(0, count($idList), '?'));
            $recent = $db->fetchAll(
                "SELECT id, opponent, game, squad_name, match_at, score_us, score_them, status, is_no_play
                 FROM {$wTbl} WHERE id IN ({$ph}) ORDER BY match_at DESC LIMIT 8",
                $idList
            );
        }

        return [
            'rounds'     => $wins + $draws + $losses,
            'wins'       => $wins,
            'draws'      => $draws,
            'losses'     => $losses,
            'pts_us'     => $ptsUs,
            'pts_them'   => $ptsThem,
            'wars_count' => count($warIds),
            'recent'     => $recent,
        ];
    }

    /**
     * Cent-genaue Clankasse-Bilanz (gesamt oder für ein konkretes Jahr).
     *
     * @return array{total_count: int, income_count: int, expense_count: int, income_cents: int, expense_cents: int, balance_cents: int, pending_count: int, years: list<int>}
     */
    public static function computeTreasurySummary(Database $db, int $year = 0): array
    {
        self::ensureSchema($db);
        $tbl = $db->table('plug_treasury');
        $all = $db->fetchAll("SELECT entry_type, amount_cents, booked_at, is_active FROM {$tbl}");

        $yearsMap = [];
        $incCents = 0;
        $expCents = 0;
        $incCnt = 0;
        $expCnt = 0;
        $pendingCnt = 0;

        foreach ($all as $row) {
            $ts = (int)$row['booked_at'];
            $y = $ts > 0 ? (int)date('Y', $ts) : (int)date('Y');
            $yearsMap[$y] = true;

            if ((int)($row['is_active'] ?? 1) !== 1) {
                $pendingCnt++;
                continue;
            }
            if ($year > 0 && $y !== $year) {
                continue;
            }
            $amt = (int)$row['amount_cents'];
            if ((string)$row['entry_type'] === 'income') {
                $incCents += $amt;
                $incCnt++;
            } else {
                $expCents += $amt;
                $expCnt++;
            }
        }

        $years = array_keys($yearsMap);
        rsort($years);

        return [
            'total_count'   => $incCnt + $expCnt,
            'income_count'  => $incCnt,
            'expense_count' => $expCnt,
            'income_cents'  => $incCents,
            'expense_cents' => $expCents,
            'balance_cents' => $incCents - $expCents,
            'pending_count' => $pendingCnt,
            'years'         => $years,
        ];
    }

    /** @param array<string, mixed> $cfg */
    public static function notifyAdmins(App $app, array $cfg, string $emailsKey, string $pmIdsKey, string $subject, string $body): void
    {
        $rawMails = (string)($cfg[$emailsKey] ?? '');
        foreach (preg_split('/[\r\n,;]+/', $rawMails) ?: [] as $addr) {
            $addr = trim((string)$addr);
            if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                try {
                    $app->mailer()->send($addr, $subject, $body);
                } catch (\Throwable) {
                    // Ignorieren
                }
            }
        }

        $rawIds = (string)($cfg[$pmIdsKey] ?? '');
        $senderId = $app->auth()->id();
        if ($senderId <= 0) {
            $senderId = (int)($app->db()->fetchValue('SELECT id FROM ' . $app->db()->table('users') . ' WHERE is_main_admin = 1 ORDER BY id ASC LIMIT 1') ?? 0);
        }
        if ($senderId > 0) {
            foreach (preg_split('/[\r\n,;]+/', $rawIds) ?: [] as $tok) {
                $rid = (int)trim((string)$tok);
                if ($rid > 0) {
                    try {
                        $app->pm()->send($senderId, $rid, $subject, $body);
                    } catch (\Throwable) {
                        // Ignorieren
                    }
                }
            }
        }
    }

    /** @return array<string, string> */
    public static function countryList(): array
    {
        return Flags::supportedCodes();
    }

    /** Einheitliches, style-adaptives Smaragd-E-Sport-CSS (kompatibel zu Dunkel & Hell) */
    public static function sharedCss(): string
    {
        static $emitted = false;
        if ($emitted) {
            return '';
        }
        $emitted = true;

        return '<style>
.mnc-wt-shell{display:flex;flex-direction:column;gap:11px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;font-size:12px;color:var(--mnc-text,#1e293b);}
.mnc-wt-card{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#dbe5df));border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(15,23,42,.05);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;font-size:12px;color:var(--mnc-text,#1e293b);}
.mnc-wt-band{padding:12px 15px;background:var(--mnc-surface,#fff);border-bottom:1px solid var(--mnc-border,#e6ede8);}
.mnc-wt-band.is-tight{padding:10px 15px;}
.mnc-wt-body{padding:13px 15px;background:var(--mnc-surface-alt,#f8faf9);display:flex;flex-direction:column;gap:11px;}
.mnc-wt-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#1b4f2a 0%,#174624 60%,#133c1e 100%));color:#ffffff;border-radius:10px 10px 0 0;padding:12px 18px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;border-bottom:2px solid var(--mnc-accent,#2f9649);}
.mnc-wt-shell > .mnc-wt-hero{border-radius:10px;border:1px solid var(--mnc-primary-dark,#0e3a20);}
.mnc-wt-kicker{font-size:9.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--mnc-acp-top-sub,rgba(255,255,255,.78));margin-bottom:2px;}
.mnc-wt-hero h1{margin:0;font-size:16.5px;color:#fff;line-height:1.2;font-weight:700;letter-spacing:.005em;}
.mnc-wt-hero-act{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.mnc-wt-hbtn{display:inline-flex;align-items:center;gap:4px;padding:5px 13px;border-radius:999px;background:rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;font-size:11px;font-weight:600;border:1px solid rgba(255,255,255,.3);transition:background .15s;}
.mnc-wt-hbtn:hover{background:rgba(255,255,255,.25);}
.mnc-wt-hbtn.is-primary{background:var(--mnc-btn-grad,var(--mnc-primary,#268943));border-color:rgba(255,255,255,.45);color:#fff!important;}
.mnc-wt-hbtn.is-primary:hover{filter:brightness(1.08);}
.mnc-wt-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;}
@media(max-width:760px){.mnc-wt-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}}
.mnc-wt-kpi{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#dce6e0));border-left:3.5px solid var(--mnc-tint-accent,var(--mnc-primary,#227932));border-radius:9px;padding:10px 8px;text-align:center;box-shadow:0 1px 2px rgba(15,23,42,.03);}
.mnc-wt-kpi.is-ok{border-left-color:#22a050;}
.mnc-wt-kpi.is-warn{border-left-color:#d97706;}
.mnc-wt-kpi.is-err{border-left-color:#dc2626;}
.mnc-wt-kpi.is-info{border-left-color:var(--mnc-tint-accent,var(--mnc-primary,#227932));}
.mnc-wt-kpiv{font-size:17px;font-weight:700;line-height:1.15;color:var(--mnc-text,#0f172a);}
.mnc-wt-kpi.is-ok .mnc-wt-kpiv{color:#15803d;}
.mnc-wt-kpi.is-info .mnc-wt-kpiv{color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));}
.mnc-wt-kpi.is-warn .mnc-wt-kpiv{color:#b45309;}
.mnc-wt-kpi.is-err .mnc-wt-kpiv{color:#dc2626;}
.mnc-wt-kpil{font-size:9px;color:var(--mnc-muted,#64748b);margin-top:3px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;}
.mnc-wt-filterbar{display:grid;grid-template-columns:repeat(5,minmax(0,1fr)) auto;gap:8px;align-items:center;padding:0;margin:0;}
@media(max-width:780px){.mnc-wt-filterbar{grid-template-columns:repeat(2,minmax(0,1fr));}}
.mnc-wt-filterbar select,.mnc-wt-filterbar input{width:100%;height:32px;padding:3px 9px;border-radius:7px;border:1px solid #cbd5e1;background:var(--mnc-surface,#fff);color:var(--mnc-text,#334155);font-size:11.5px;}
.mnc-wt-okbtn{height:32px;padding:0 15px;border-radius:7px;background:var(--mnc-btn-grad,linear-gradient(180deg,#228a46 0%,#166633 100%));color:#fff!important;border:1px solid var(--mnc-primary-hover,#14532d);font-size:11.5px;font-weight:700;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center;justify-content:center;}
.mnc-wt-okbtn:hover{filter:brightness(1.07);}
.mnc-wt-matchlist{display:flex;flex-direction:column;gap:8px;}
.mnc-wt-matchcard{background:var(--mnc-surface,#fff);border:1px solid #e2e8f0;border-left:4px solid var(--mnc-tint-accent,var(--mnc-primary,#22a050));border-radius:9px;padding:11px 14px;display:grid;grid-template-columns:38px minmax(0,1fr) auto;gap:12px;align-items:center;box-shadow:0 1px 3px rgba(15,23,42,.04);transition:border-color .15s,box-shadow .15s;}
.mnc-wt-matchcard.is-win{border-left-color:#22a050;}
.mnc-wt-matchcard.is-loss,.mnc-wt-matchcard.is-noplay{border-left-color:#dc2626;}
.mnc-wt-matchcard.is-draw{border-left-color:#d97706;}
.mnc-wt-matchcard.is-upcoming{border-left-color:#0284c7;}
.mnc-wt-matchcard:hover{border-color:#cbd5e1;box-shadow:0 2px 8px rgba(15,23,42,.07);}
.mnc-wt-gamebox{width:38px;height:38px;border-radius:8px;background:#f1f5f9;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.mnc-wt-vsline{display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:12.5px;font-weight:700;color:var(--mnc-text,#0f172a);line-height:1.22;}
.mnc-wt-vstag{display:inline-block;padding:1px 6px;border-radius:999px;background:#f1f5f9;border:1px solid #e2e8f0;color:#64748b;font-size:9px;font-weight:600;letter-spacing:.03em;}
.mnc-wt-meta{display:flex;gap:5px;flex-wrap:wrap;align-items:center;margin-top:5px;}
.mnc-wt-tag-sq{display:inline-flex;align-items:center;padding:2px 9px;border-radius:999px;background:var(--mnc-tint-soft,var(--mnc-primary-soft,#e6f4ea));border:1px solid var(--mnc-tint-border,#cde7d5);color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));font-size:10.5px;font-weight:600;}
.mnc-wt-tag-muted{display:inline-flex;align-items:center;padding:2px 9px;border-radius:999px;background:#f8fafc;border:1px solid #e2e8f0;color:#475569;font-size:10.5px;font-weight:400;}
.mnc-wt-scorecol{display:flex;align-items:center;gap:7px;flex-wrap:nowrap;}
.mnc-wt-badge{display:inline-flex;align-items:center;justify-content:center;gap:4px;padding:4px 12px;border-radius:999px;font-size:11px;font-weight:600;white-space:nowrap;}
.mnc-wt-badge.is-win{background:#ecfdf5;color:#15803d;border:1px solid #86efac;}
.mnc-wt-badge.is-loss,.mnc-wt-badge.is-noplay{background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;}
.mnc-wt-badge.is-draw{background:#fffbeb;color:#b45309;border:1px solid #fcd34d;}
.mnc-wt-badge.is-upcoming{background:#f0f9ff;color:#0284c7;border:1px solid #7dd3fc;}
.mnc-wt-detbtn{display:inline-flex;align-items:center;padding:4px 12px;border-radius:999px;background:#f8fafc;border:1px solid #cbd5e1;color:var(--mnc-tint-ink,var(--mnc-primary,#14532d))!important;text-decoration:none!important;font-size:11px;font-weight:600;white-space:nowrap;}
.mnc-wt-detbtn:hover{background:var(--mnc-tint-soft,var(--mnc-primary-soft,#dcfce7));border-color:var(--mnc-tint-accent,var(--mnc-primary,#4ade80));}
.mnc-wt-pager{font-size:11px;color:var(--mnc-muted,#475569);display:flex;gap:4px;flex-wrap:wrap;align-items:center;padding:4px 2px;}
.mnc-wt-pager a{color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));text-decoration:none;font-weight:600;padding:1px 4px;border-radius:4px;}
.mnc-wt-pager a:hover{background:var(--mnc-tint-soft,var(--mnc-primary-soft,rgba(22,163,74,.12)));}
.mnc-wt-pager strong{color:#dc2626;font-weight:700;}
.mnc-wt-panel{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#cfe3d5));border-radius:9px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,.04);}
.mnc-wt-phead{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;padding:8px 13px;background:var(--mnc-tint-head,linear-gradient(90deg,rgba(20,122,66,.12),rgba(20,122,66,.03)));border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e6da));font-weight:700;font-size:12px;color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));}
.mnc-wt-pbody{padding:12px 13px;}
.mnc-wt-detail-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#1b4f2a 0%,#174624 60%,#133c1e 100%));color:#fff;border-radius:10px;padding:16px;border:1px solid var(--mnc-primary-dark,#0e3a20);border-bottom:2px solid var(--mnc-accent,#2f9649);display:flex;flex-direction:column;gap:12px;}
.mnc-wt-detail-top{display:grid;grid-template-columns:1fr auto 1fr;gap:12px;align-items:center;text-align:center;}
.mnc-wt-detail-scorebox{background:rgba(0,0,0,.22);border:1px solid rgba(255,255,255,.16);border-radius:9px;padding:9px 18px;min-width:148px;}
.mnc-wt-detail-score{font-size:1.5rem;font-weight:800;letter-spacing:.03em;line-height:1.15;}
.mnc-wt-detail-meta{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;}
.mnc-wt-detail-mpill{display:inline-flex;align-items:center;gap:4px;padding:2.5px 10px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.24);color:#ffffff;font-size:10.5px;font-weight:600;}
.mnc-wt-rounds-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;}
@media(max-width:680px){.mnc-wt-rounds-grid{grid-template-columns:1fr;}}
.mnc-wt-rcard-slim{border:1px solid var(--mnc-tint-border,#d5e6da);border-left:3.5px solid #22a050;border-radius:8px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;gap:10px;background:var(--mnc-surface,#fff);}
.mnc-wt-rcard-slim.is-loss{border-left-color:#dc2626;}
.mnc-wt-rcard-slim.is-draw{border-left-color:#d97706;}
.mnc-wt-grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px;}
@media(max-width:740px){.mnc-wt-grid2{grid-template-columns:1fr;}}
.mnc-wt-grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;}
@media(max-width:700px){.mnc-wt-grid3{grid-template-columns:1fr;}}
.mnc-wt-kv{width:100%;border-collapse:collapse;font-size:11.5px;}
.mnc-wt-kv th{text-align:left;padding:6.5px 12px;width:42%;color:var(--mnc-muted,#475569);font-weight:500;border-bottom:1px solid var(--mnc-border,#e6ede8);vertical-align:top;}
.mnc-wt-kv td{padding:6.5px 12px;border-bottom:1px solid var(--mnc-border,#e6ede8);vertical-align:top;word-break:break-word;color:var(--mnc-text,#1e293b);}
.mnc-wt-kv tr:last-child th,.mnc-wt-kv tr:last-child td{border-bottom:none;}
.mnc-wt-kv-4{width:100%;border-collapse:collapse;font-size:11.5px;table-layout:fixed;}
.mnc-wt-kv-4 th{text-align:left;padding:7px 12px;width:25%;color:var(--mnc-text,#334155);font-weight:500;border-bottom:1px solid var(--mnc-border,#e6ede8);vertical-align:middle;white-space:nowrap;}
.mnc-wt-kv-4 td{text-align:left;padding:7px 12px;width:25%;color:var(--mnc-text,#1e293b);font-weight:500;border-bottom:1px solid var(--mnc-border,#e6ede8);vertical-align:middle;white-space:nowrap;}
.mnc-wt-kv-4 tr:last-child th,.mnc-wt-kv-4 tr:last-child td{border-bottom:none;}
.mnc-wt-ctbl{width:100%;border-collapse:collapse;font-size:11.5px;}
.mnc-wt-ctbl thead th{text-align:left;padding:7px 12px;font-weight:700;color:var(--mnc-text,#1e293b);background:var(--mnc-surface-alt,#f8faf9);border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#dce6e0));}
.mnc-wt-ctbl tbody td{padding:6.5px 12px;border-bottom:1px solid var(--mnc-border,#edf2ee);vertical-align:middle;color:var(--mnc-text,#1e293b);}
.mnc-wt-ctbl tbody tr:last-child td{border-bottom:none;}
.mnc-wt-ctbl tbody tr:hover{background:var(--mnc-tint-soft,var(--mnc-surface-alt,#f7fbf8));}
.mnc-wt-mail-sum{cursor:pointer;font-weight:600;color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));list-style:none;}
.mnc-wt-mail-sum::-webkit-details-marker{display:none;}
.mnc-wt-barwrap{height:9px;border-radius:999px;background:#edf2f7;overflow:hidden;display:flex;}
.mnc-wt-barseg-win{background:linear-gradient(90deg,#15803d,#22c55e);}
.mnc-wt-barseg-draw{background:linear-gradient(90deg,#d97706,#f59e0b);}
.mnc-wt-barseg-loss{background:linear-gradient(90deg,#dc2626,#ef4444);}
.mnc-wt-barseg-info{background:var(--mnc-btn-grad,linear-gradient(90deg,#15803d,#22a050));}
.mnc-wt-statrow{display:flex;flex-direction:column;gap:4px;margin-bottom:10px;}
.mnc-wt-statrow:last-child{margin-bottom:0;}
.mnc-wt-stathead{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:11.5px;font-weight:700;}
.mnc-wt-pctpill{display:inline-block;padding:1px 7px;border-radius:999px;border:1px solid #cbd5e1;font-size:10px;font-weight:600;background:var(--mnc-surface,#fff);}
.mnc-wt-pctpill.is-ok{border-color:#86efac;color:#15803d;}
.mnc-wt-pctpill.is-warn{border-color:#fcd34d;color:#b45309;}
.mnc-wt-pctpill.is-err{border-color:#fca5a5;color:#dc2626;}
.mnc-wt-mapcard{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#cfe3d5));border-top:2px solid var(--mnc-tint-accent,var(--mnc-primary,#2e7d47));border-radius:9px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 1px 2px rgba(15,23,42,.04);}
.mnc-wt-maphead{background:var(--mnc-tint-head,linear-gradient(90deg,rgba(20,122,66,.12),rgba(20,122,66,.04)));padding:7px 12px;display:flex;justify-content:space-between;align-items:center;gap:8px;border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e6da));}
.mnc-wt-maptitle{color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));font-weight:700;font-size:12px;}
.mnc-wt-mapgame{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,#cbd5e1);color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));border-radius:999px;padding:1.5px 8px;font-size:10px;font-weight:700;}
.mnc-wt-mapimgbox{padding:12px;display:flex;justify-content:center;align-items:center;border-bottom:1px solid var(--mnc-border,#e6ede8);}
.mnc-wt-mapimg{width:160px;height:120px;object-fit:cover;border-radius:6px;display:block;border:1px solid #cbd5e1;background:#0b1712;}
.mnc-wt-mapsvg svg{width:160px;height:120px;display:block;border-radius:6px;}
.mnc-wt-squadcard{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#cfe3d5));border-top:2px solid var(--mnc-tint-accent,var(--mnc-primary,#2e7d47));border-radius:9px;padding:12px 13px;display:flex;flex-direction:column;gap:9px;box-shadow:0 1px 2px rgba(15,23,42,.04);}
.mnc-wt-sqlogobox{background:var(--mnc-surface-alt,#f8faf9);border:1px solid var(--mnc-border,#e2eae5);border-radius:8px;padding:13px;display:flex;justify-content:center;align-items:center;min-height:104px;}
.mnc-wt-fighterchips{display:flex;flex-wrap:wrap;gap:5px;}
.mnc-wt-fchip{display:inline-flex;align-items:center;padding:2.5px 9px;border-radius:999px;background:var(--mnc-surface,#fff);border:1px solid #cbd5e1;font-size:11px;font-weight:600;}
.mnc-wt-ftbl{width:100%;border-collapse:collapse;font-size:11.5px;}
.mnc-wt-ftbl td{padding:7.5px 12px;border-bottom:1px solid var(--mnc-border,#e6ede8);vertical-align:middle;}
.mnc-wt-ftbl td:first-child{width:38%;font-weight:600;color:var(--mnc-text,#1e293b);background:var(--mnc-surface-alt,#f7fbf8);vertical-align:top;padding-top:9px;}
.mnc-wt-ftbl td:last-child{width:62%;background:var(--mnc-surface,#fff);}
.mnc-wt-ftbl tr.mnc-wt-fsec td{background:var(--mnc-tint-head,linear-gradient(90deg,rgba(20,122,66,.12),rgba(20,122,66,.03)))!important;color:var(--mnc-tint-ink,var(--mnc-primary,#14532d))!important;font-weight:700;font-size:12px;padding:8px 12px!important;border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#cfe3d5));}
.mnc-wt-ftbl input[type=text],.mnc-wt-ftbl input[type=email],.mnc-wt-ftbl input[type=number],.mnc-wt-ftbl input[type=date],.mnc-wt-ftbl input[type=datetime-local],.mnc-wt-ftbl select,.mnc-wt-ftbl textarea{width:100%;max-width:100%;box-sizing:border-box;padding:5.5px 9px;border:1px solid #cbd5e1;border-radius:6px;font-size:11.5px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#0f172a);font-family:inherit;}
.mnc-wt-ftbl textarea{min-height:66px;resize:vertical;}
.mnc-wt-req{color:#dc2626;font-weight:700;}
.mnc-wt-fdesc{display:block;font-size:10px;font-weight:400;color:var(--mnc-muted,#64748b);margin-top:2px;}
.mnc-wt-fbar{padding:11px 13px;display:flex;justify-content:center;gap:9px;flex-wrap:wrap;background:var(--mnc-surface,#fff);border-top:1px solid var(--mnc-border,#e6ede8);}
.mnc-wt-btn-green{display:inline-flex;align-items:center;justify-content:center;padding:6px 18px;border-radius:999px;background:var(--mnc-btn-grad,linear-gradient(180deg,#228a46 0%,#166633 100%));color:#fff!important;text-decoration:none!important;font-size:11.5px;font-weight:700;border:1px solid var(--mnc-primary-hover,#14532d);cursor:pointer;}
.mnc-wt-btn-green:hover{filter:brightness(1.07);}
.mnc-wt-btn-light{display:inline-flex;align-items:center;justify-content:center;padding:6px 16px;border-radius:999px;background:var(--mnc-surface,#fff);color:var(--mnc-text,#334155)!important;text-decoration:none!important;font-size:11.5px;font-weight:600;border:1px solid #cbd5e1;cursor:pointer;}
.mnc-wt-btn-light:hover{background:#f1f5f9;}
.mnc-wt-nb-list{display:flex;flex-direction:column;gap:6px;}
.mnc-wt-nb-item{display:flex;flex-direction:column;align-items:center;text-align:center;gap:2px;padding:6px 5px;border-radius:8px;border:1px solid var(--mnc-tint-border,#cfe3d5);border-top:2px solid var(--mnc-tint-accent,var(--mnc-primary,#2e7d47));background:var(--mnc-surface,#fff);text-decoration:none!important;color:inherit;font-size:10.5px;line-height:1.25;box-shadow:0 1px 2px rgba(15,23,42,.04);}
.mnc-wt-nb-item.is-win{border-top-color:#16a34a;}
.mnc-wt-nb-item.is-loss,.mnc-wt-nb-item.is-noplay{border-top-color:#dc2626;}
.mnc-wt-nb-item.is-draw{border-top-color:#d97706;}
.mnc-wt-nb-item:hover{border-color:var(--mnc-tint-accent,var(--mnc-primary,#22c55e));}
.mnc-wt-nb-item.is-loss:hover,.mnc-wt-nb-item.is-noplay:hover{border-top-color:#dc2626;}
.mnc-wt-nb-meta{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:3px;font-size:10.5px;line-height:1.25;}
.mnc-wt-nb-scroll{overflow:hidden;position:relative;}
.mnc-wt-nb-scroll:hover .mnc-wt-nb-track{animation-play-state:paused;}
@keyframes mncWtScrollUp{0%{transform:translateY(0);}100%{transform:translateY(-50%);}}
@keyframes mncWtScrollDown{0%{transform:translateY(-50%);}100%{transform:translateY(0);}}
@media(max-width:720px){
  .mnc-wt-matchcard{grid-template-columns:38px minmax(0,1fr);}
  .mnc-wt-scorecol{grid-column:1 / -1;justify-content:flex-end;}
  .mnc-wt-detail-top{grid-template-columns:1fr;gap:10px;}
  .mnc-wt-kv-4 th,.mnc-wt-kv-4 td{white-space:normal;}
}
</style>';
    }
}
