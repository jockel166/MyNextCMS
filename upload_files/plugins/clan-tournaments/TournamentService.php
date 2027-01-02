<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanTournaments;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Zentrale Daten- & Geschäftslogik für AddOn #16 „Turniermanager 2.0“
 * (100 % Clean-Room, 0 Core-Patches, SQLite & MariaDB, 100 % abwärtskompatibel).
 */
final class TournamentService
{
    public const string CONFIG_GROUP = 'plugin_clan_tournaments';
    public const string CONFIG_KEY   = 'plug_tournaments_config';

    public const array GROUP_LETTERS = [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'E', 6 => 'F', 7 => 'G', 8 => 'H'];

    private const array ROLE_ORDER = [
        'guest'     => 0,
        'user'      => 1,
        'junior'    => 2,
        'member'    => 3,
        'vip'       => 4,
        'mod'       => 5,
        'supermod'  => 6,
        'admin'     => 7,
        'mainadmin' => 8,
    ];

    /** @var array<int, bool> */
    private static array $schemaReady = [];

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'enabled'              => 1,
            'clan_tag'             => 'mNG |',
            'max_tournaments'      => 10,
            'max_teams'            => 10,
            'allow_uploads'        => 1,
            'max_pic_kb'           => 250,
            'max_pic_width'        => 480,
            'max_pic_height'       => 80,
            'pic_min_role'         => 'guest',
            'upload_dir_public'    => 'uploads/tournaments/pics/',
            'upload_dir_internal'  => 'uploads/tournaments/intern/',
            'notify_emails'        => '',
            'notify_pm_ids'        => '1',
            'use_captcha'          => 1,
            // Navbox neue Turniere
            'scroll_new_enabled'   => 1,
            'scroll_new_oldest'    => 0,
            'scroll_new_up'        => 0,
            'scroll_new_height'    => 200,
            'scroll_new_speed'     => 1,
            // Navbox alte Turniere
            'scroll_old_enabled'   => 1,
            'scroll_old_oldest'    => 0,
            'scroll_old_up'        => 0,
            'scroll_old_height'    => 200,
            'scroll_old_speed'     => 1,
            // Statistik
            'stats_link_enabled'   => 1,
            'stats_min_role'       => 'guest',
            // Interne Aufrufzähler
            'views_stats'          => 0,
            'views_manual'         => 0,
            'views_pic'            => 0,
            'views_ref'            => 0,
            'edit_count'           => 0,
            'edited_by'            => '',
            'edited_at'            => 0,
        ];
    }

    /** @return array<string, mixed> */
    public static function getConfig(Config $config): array
    {
        $raw = $config->get(self::CONFIG_KEY, null);
        $arr = [];
        if (is_string($raw) && $raw !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                $arr = $dec;
            }
        } elseif (is_array($raw)) {
            $arr = $raw;
        }
        return array_merge(self::defaultConfig(), $arr);
    }

    /** @param array<string, mixed> $cfg */
    public static function saveConfig(Database $db, Config $config, array $cfg): void
    {
        $config->save($db, self::CONFIG_KEY, array_merge(self::defaultConfig(), $cfg), self::CONFIG_GROUP);
    }

    public static function incrementConfigCounter(Database $db, Config $config, string $key): void
    {
        try {
            $cfg = self::getConfig($config);
            $cfg[$key] = (int)($cfg[$key] ?? 0) + 1;
            self::saveConfig($db, $config, $cfg);
        } catch (\Throwable) {
        }
    }

    public static function hasMinRole(App $app, string $minRole): bool
    {
        $req = self::ROLE_ORDER[strtolower($minRole)] ?? 0;
        if ($req <= 0) {
            return true;
        }
        $user = $app->auth()->user();
        if ($user === null) {
            return false;
        }
        if (!empty($user['is_main_admin'])) {
            return true;
        }
        $have = self::ROLE_ORDER[strtolower((string)($user['role_slug'] ?? 'user'))] ?? 1;
        return $have >= $req;
    }

    /** @return array<string, string> */
    public static function roleOptions(): array
    {
        return [
            'guest'    => 'Gäste',
            'user'     => 'User',
            'junior'   => 'Junior Mitglied',
            'member'   => 'Member',
            'vip'      => 'VIP',
            'mod'      => 'Moderatoren',
            'supermod' => 'Super-Moderator',
            'admin'    => 'Administratoren',
        ];
    }

    public static function roleLabel(string $slug): string
    {
        $map = self::roleOptions();
        return $map[strtolower($slug)] ?? ucfirst($slug);
    }

    // =========================================================================
    // SCHEMA & IDEMPOTENTE AUTO-MIGRATION (SQLite & MariaDB)
    // =========================================================================

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_clan_tournaments')) {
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
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournaments` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                game TEXT NOT NULL DEFAULT '',
                format TEXT NOT NULL DEFAULT 'ko',
                team_size TEXT NOT NULL DEFAULT '1on1',
                max_participants INTEGER NOT NULL DEFAULT 8,
                status TEXT NOT NULL DEFAULT 'open',
                rules TEXT NOT NULL DEFAULT '',
                starts_at INTEGER NOT NULL DEFAULT 0,
                winner_name TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0,
                has_group_stage INTEGER NOT NULL DEFAULT 0,
                is_team_mode INTEGER NOT NULL DEFAULT 0,
                has_round16 INTEGER NOT NULL DEFAULT 0,
                has_third_place INTEGER NOT NULL DEFAULT 1,
                rounds_count INTEGER NOT NULL DEFAULT 1,
                max_team_players INTEGER NOT NULL DEFAULT 2,
                allow_team_apps INTEGER NOT NULL DEFAULT 0,
                min_age INTEGER NOT NULL DEFAULT 0,
                point_win INTEGER NOT NULL DEFAULT 3,
                point_draw INTEGER NOT NULL DEFAULT 1,
                point_loss INTEGER NOT NULL DEFAULT 0,
                reg_start INTEGER NOT NULL DEFAULT 0,
                reg_end INTEGER NOT NULL DEFAULT 0,
                draw_at INTEGER NOT NULL DEFAULT 0,
                draw_done INTEGER NOT NULL DEFAULT 0,
                info_text TEXT NOT NULL DEFAULT '',
                prizes_text TEXT NOT NULL DEFAULT '',
                mapcycle_text TEXT NOT NULL DEFAULT '',
                banner_file TEXT NOT NULL DEFAULT '',
                min_role_apply TEXT NOT NULL DEFAULT 'guest',
                min_role_view TEXT NOT NULL DEFAULT 'guest',
                require_approval INTEGER NOT NULL DEFAULT 0,
                allow_self_result INTEGER NOT NULL DEFAULT 1,
                allow_self_screen INTEGER NOT NULL DEFAULT 1,
                is_active INTEGER NOT NULL DEFAULT 1,
                is_finished INTEGER NOT NULL DEFAULT 0,
                game_id INTEGER NOT NULL DEFAULT 0,
                default_loc_id INTEGER NOT NULL DEFAULT 0,
                default_map_id INTEGER NOT NULL DEFAULT 0,
                winner_entry_id INTEGER NOT NULL DEFAULT 0,
                group_slots_json TEXT NOT NULL DEFAULT '',
                group_active_json TEXT NOT NULL DEFAULT '',
                group_advancers_json TEXT NOT NULL DEFAULT '',
                views_overview INTEGER NOT NULL DEFAULT 0,
                views_plan INTEGER NOT NULL DEFAULT 0,
                views_print INTEGER NOT NULL DEFAULT 0,
                views_draw INTEGER NOT NULL DEFAULT 0,
                edited_by TEXT NOT NULL DEFAULT '',
                edited_at INTEGER NOT NULL DEFAULT 0,
                edit_count INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_entries` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tournament_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL DEFAULT 0,
                participant_name TEXT NOT NULL,
                seed INTEGER NOT NULL DEFAULT 0,
                checked_in INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL DEFAULT 0,
                nick TEXT NOT NULL DEFAULT '',
                group_num INTEGER NOT NULL DEFAULT 0,
                manual_rank INTEGER NOT NULL DEFAULT 0,
                stage_r16 INTEGER NOT NULL DEFAULT 0,
                stage_qf INTEGER NOT NULL DEFAULT 0,
                stage_sf INTEGER NOT NULL DEFAULT 0,
                stage_third INTEGER NOT NULL DEFAULT 0,
                stage_third_win INTEGER NOT NULL DEFAULT 0,
                stage_final INTEGER NOT NULL DEFAULT 0,
                stage_winner INTEGER NOT NULL DEFAULT 0,
                email TEXT NOT NULL DEFAULT '',
                email_show INTEGER NOT NULL DEFAULT 0,
                birthday TEXT NOT NULL DEFAULT '',
                gender TEXT NOT NULL DEFAULT '',
                country TEXT NOT NULL DEFAULT 'DEU',
                homepage TEXT NOT NULL DEFAULT '',
                discord TEXT NOT NULL DEFAULT '',
                discord_show INTEGER NOT NULL DEFAULT 0,
                steam TEXT NOT NULL DEFAULT '',
                steam_show INTEGER NOT NULL DEFAULT 0,
                other_contact TEXT NOT NULL DEFAULT '',
                other_show INTEGER NOT NULL DEFAULT 0,
                password_hash TEXT NOT NULL DEFAULT '',
                info_text TEXT NOT NULL DEFAULT '',
                banner_file TEXT NOT NULL DEFAULT '',
                team_players_json TEXT NOT NULL DEFAULT '',
                allow_player_apps INTEGER NOT NULL DEFAULT 0,
                custom_fields_json TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1,
                is_locked INTEGER NOT NULL DEFAULT 0,
                views_count INTEGER NOT NULL DEFAULT 0,
                mail_count INTEGER NOT NULL DEFAULT 0,
                pw_reset_count INTEGER NOT NULL DEFAULT 0,
                edited_by TEXT NOT NULL DEFAULT '',
                edited_at INTEGER NOT NULL DEFAULT 0,
                edit_count INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_players` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tournament_id INTEGER NOT NULL DEFAULT 0,
                entry_id INTEGER NOT NULL DEFAULT 0,
                user_id INTEGER NOT NULL DEFAULT 0,
                nick TEXT NOT NULL DEFAULT '',
                name TEXT NOT NULL DEFAULT '',
                email TEXT NOT NULL DEFAULT '',
                email_show INTEGER NOT NULL DEFAULT 0,
                birthday TEXT NOT NULL DEFAULT '',
                gender TEXT NOT NULL DEFAULT '',
                country TEXT NOT NULL DEFAULT 'DEU',
                homepage TEXT NOT NULL DEFAULT '',
                discord TEXT NOT NULL DEFAULT '',
                discord_show INTEGER NOT NULL DEFAULT 0,
                steam TEXT NOT NULL DEFAULT '',
                steam_show INTEGER NOT NULL DEFAULT 0,
                other_contact TEXT NOT NULL DEFAULT '',
                other_show INTEGER NOT NULL DEFAULT 0,
                password_hash TEXT NOT NULL DEFAULT '',
                info_text TEXT NOT NULL DEFAULT '',
                banner_file TEXT NOT NULL DEFAULT '',
                custom_fields_json TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1,
                is_locked INTEGER NOT NULL DEFAULT 0,
                views_count INTEGER NOT NULL DEFAULT 0,
                mail_count INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_matches` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tournament_id INTEGER NOT NULL,
                round_num INTEGER NOT NULL DEFAULT 1,
                match_slot INTEGER NOT NULL DEFAULT 1,
                entry_a_id INTEGER NOT NULL DEFAULT 0,
                entry_b_id INTEGER NOT NULL DEFAULT 0,
                score_a INTEGER NOT NULL DEFAULT 0,
                score_b INTEGER NOT NULL DEFAULT 0,
                winner_entry_id INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'pending',
                played_at INTEGER NOT NULL DEFAULT 0,
                stage TEXT NOT NULL DEFAULT 'ko',
                group_num INTEGER NOT NULL DEFAULT 0,
                is_rated INTEGER NOT NULL DEFAULT 0,
                points_a INTEGER NOT NULL DEFAULT 0,
                points_b INTEGER NOT NULL DEFAULT 0,
                location_id INTEGER NOT NULL DEFAULT 0,
                map_id INTEGER NOT NULL DEFAULT 0,
                scheduled_at INTEGER NOT NULL DEFAULT 0,
                screen_file TEXT NOT NULL DEFAULT '',
                screen_width INTEGER NOT NULL DEFAULT 0,
                screen_height INTEGER NOT NULL DEFAULT 0,
                reported_by_user INTEGER NOT NULL DEFAULT 0,
                edited_by TEXT NOT NULL DEFAULT '',
                edited_at INTEGER NOT NULL DEFAULT 0,
                edit_count INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_draws` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tournament_id INTEGER NOT NULL DEFAULT 0,
                entry_a_id INTEGER NOT NULL DEFAULT 0,
                entry_b_id INTEGER NOT NULL DEFAULT 0,
                slot_num INTEGER NOT NULL DEFAULT 0,
                group_num INTEGER NOT NULL DEFAULT 0,
                drawn_at INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_games` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sorting INTEGER NOT NULL DEFAULT 0,
                name TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                image_file TEXT NOT NULL DEFAULT '',
                is_default INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                views_count INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_maps` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sorting INTEGER NOT NULL DEFAULT 0,
                name TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                image_file TEXT NOT NULL DEFAULT '',
                is_default INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                views_count INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_locations` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sorting INTEGER NOT NULL DEFAULT 0,
                name TEXT NOT NULL DEFAULT '',
                server_ip TEXT NOT NULL DEFAULT '',
                server_pw TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                is_default INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                views_count INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_fields` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL DEFAULT '',
                sorting INTEGER NOT NULL DEFAULT 0,
                is_required INTEGER NOT NULL DEFAULT 0,
                edit_role TEXT NOT NULL DEFAULT 'user',
                view_role TEXT NOT NULL DEFAULT 'guest',
                field_type TEXT NOT NULL DEFAULT 'input',
                max_length INTEGER NOT NULL DEFAULT 60,
                numbers_only INTEGER NOT NULL DEFAULT 0,
                hide_value INTEGER NOT NULL DEFAULT 0,
                link_prefix TEXT NOT NULL DEFAULT '',
                link_suffix TEXT NOT NULL DEFAULT '',
                allow_bbcode INTEGER NOT NULL DEFAULT 0,
                icon_file TEXT NOT NULL DEFAULT '',
                icon_title TEXT NOT NULL DEFAULT '',
                options_json TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_locks` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                entry_id INTEGER NOT NULL DEFAULT 0,
                ip_address TEXT NOT NULL DEFAULT '',
                user_id INTEGER NOT NULL DEFAULT 0,
                attempts INTEGER NOT NULL DEFAULT 1,
                user_agent TEXT NOT NULL DEFAULT '',
                request_url TEXT NOT NULL DEFAULT '',
                locked_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournaments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(140) NOT NULL,
                `game` VARCHAR(80) NOT NULL DEFAULT '',
                `format` VARCHAR(16) NOT NULL DEFAULT 'ko',
                `team_size` VARCHAR(24) NOT NULL DEFAULT '1on1',
                `max_participants` SMALLINT UNSIGNED NOT NULL DEFAULT 8,
                `status` VARCHAR(16) NOT NULL DEFAULT 'open',
                `rules` TEXT NOT NULL,
                `starts_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `winner_name` VARCHAR(120) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `has_group_stage` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_team_mode` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `has_round16` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `has_third_place` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `rounds_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `max_team_players` SMALLINT UNSIGNED NOT NULL DEFAULT 2,
                `allow_team_apps` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `min_age` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `point_win` SMALLINT NOT NULL DEFAULT 3,
                `point_draw` SMALLINT NOT NULL DEFAULT 1,
                `point_loss` SMALLINT NOT NULL DEFAULT 0,
                `reg_start` INT UNSIGNED NOT NULL DEFAULT 0,
                `reg_end` INT UNSIGNED NOT NULL DEFAULT 0,
                `draw_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `draw_done` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `info_text` TEXT NOT NULL,
                `prizes_text` TEXT NOT NULL,
                `mapcycle_text` TEXT NOT NULL,
                `banner_file` VARCHAR(200) NOT NULL DEFAULT '',
                `min_role_apply` VARCHAR(24) NOT NULL DEFAULT 'guest',
                `min_role_view` VARCHAR(24) NOT NULL DEFAULT 'guest',
                `require_approval` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `allow_self_result` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `allow_self_screen` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_finished` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `game_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `default_loc_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `default_map_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `winner_entry_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `group_slots_json` TEXT NOT NULL,
                `group_active_json` TEXT NOT NULL,
                `group_advancers_json` TEXT NOT NULL,
                `views_overview` INT UNSIGNED NOT NULL DEFAULT 0,
                `views_plan` INT UNSIGNED NOT NULL DEFAULT 0,
                `views_print` INT UNSIGNED NOT NULL DEFAULT 0,
                `views_draw` INT UNSIGNED NOT NULL DEFAULT 0,
                `edited_by` VARCHAR(80) NOT NULL DEFAULT '',
                `edited_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_count` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_status` (`status`),
                KEY `idx_active_fin` (`is_active`, `is_finished`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_entries` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tournament_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `participant_name` VARCHAR(120) NOT NULL,
                `seed` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `checked_in` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `nick` VARCHAR(80) NOT NULL DEFAULT '',
                `group_num` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `manual_rank` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `stage_r16` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `stage_qf` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `stage_sf` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `stage_third` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `stage_third_win` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `stage_final` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `stage_winner` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `email` VARCHAR(120) NOT NULL DEFAULT '',
                `email_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `birthday` VARCHAR(16) NOT NULL DEFAULT '',
                `gender` VARCHAR(4) NOT NULL DEFAULT '',
                `country` VARCHAR(10) NOT NULL DEFAULT 'DEU',
                `homepage` VARCHAR(160) NOT NULL DEFAULT '',
                `discord` VARCHAR(120) NOT NULL DEFAULT '',
                `discord_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `steam` VARCHAR(80) NOT NULL DEFAULT '',
                `steam_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `other_contact` VARCHAR(200) NOT NULL DEFAULT '',
                `other_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `password_hash` VARCHAR(255) NOT NULL DEFAULT '',
                `info_text` TEXT NOT NULL,
                `banner_file` VARCHAR(200) NOT NULL DEFAULT '',
                `team_players_json` TEXT NOT NULL,
                `allow_player_apps` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `custom_fields_json` TEXT NOT NULL,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `mail_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `pw_reset_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `edited_by` VARCHAR(80) NOT NULL DEFAULT '',
                `edited_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_count` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_tourney` (`tournament_id`),
                KEY `idx_user` (`user_id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_players` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tournament_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `entry_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `nick` VARCHAR(80) NOT NULL DEFAULT '',
                `name` VARCHAR(120) NOT NULL DEFAULT '',
                `email` VARCHAR(120) NOT NULL DEFAULT '',
                `email_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `birthday` VARCHAR(16) NOT NULL DEFAULT '',
                `gender` VARCHAR(4) NOT NULL DEFAULT '',
                `country` VARCHAR(10) NOT NULL DEFAULT 'DEU',
                `homepage` VARCHAR(160) NOT NULL DEFAULT '',
                `discord` VARCHAR(120) NOT NULL DEFAULT '',
                `discord_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `steam` VARCHAR(80) NOT NULL DEFAULT '',
                `steam_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `other_contact` VARCHAR(200) NOT NULL DEFAULT '',
                `other_show` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `password_hash` VARCHAR(255) NOT NULL DEFAULT '',
                `info_text` TEXT NOT NULL,
                `banner_file` VARCHAR(200) NOT NULL DEFAULT '',
                `custom_fields_json` TEXT NOT NULL,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `mail_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_entry` (`entry_id`),
                KEY `idx_tourney` (`tournament_id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_matches` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tournament_id` INT UNSIGNED NOT NULL,
                `round_num` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                `match_slot` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                `entry_a_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `entry_b_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `score_a` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `score_b` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `winner_entry_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `status` VARCHAR(16) NOT NULL DEFAULT 'pending',
                `played_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `stage` VARCHAR(16) NOT NULL DEFAULT 'ko',
                `group_num` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `is_rated` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `points_a` SMALLINT NOT NULL DEFAULT 0,
                `points_b` SMALLINT NOT NULL DEFAULT 0,
                `location_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `map_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `scheduled_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `screen_file` VARCHAR(200) NOT NULL DEFAULT '',
                `screen_width` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `screen_height` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `reported_by_user` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `edited_by` VARCHAR(80) NOT NULL DEFAULT '',
                `edited_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_count` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_tourney_round` (`tournament_id`, `round_num`, `match_slot`),
                KEY `idx_stage` (`tournament_id`, `stage`, `group_num`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_draws` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tournament_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `entry_a_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `entry_b_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `slot_num` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `group_num` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `drawn_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_t` (`tournament_id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_games` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `sorting` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `name` VARCHAR(80) NOT NULL DEFAULT '',
                `description` VARCHAR(200) NOT NULL DEFAULT '',
                `image_file` VARCHAR(200) NOT NULL DEFAULT '',
                `is_default` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_maps` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `sorting` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `name` VARCHAR(100) NOT NULL DEFAULT '',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `image_file` VARCHAR(200) NOT NULL DEFAULT '',
                `is_default` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_locations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `sorting` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `name` VARCHAR(100) NOT NULL DEFAULT '',
                `server_ip` VARCHAR(100) NOT NULL DEFAULT '',
                `server_pw` VARCHAR(80) NOT NULL DEFAULT '',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `is_default` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_fields` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(160) NOT NULL DEFAULT '',
                `sorting` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `is_required` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `edit_role` VARCHAR(24) NOT NULL DEFAULT 'user',
                `view_role` VARCHAR(24) NOT NULL DEFAULT 'guest',
                `field_type` VARCHAR(16) NOT NULL DEFAULT 'input',
                `max_length` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `numbers_only` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `hide_value` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `link_prefix` TEXT NOT NULL,
                `link_suffix` VARCHAR(120) NOT NULL DEFAULT '',
                `allow_bbcode` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `icon_file` VARCHAR(200) NOT NULL DEFAULT '',
                `icon_title` VARCHAR(160) NOT NULL DEFAULT '',
                `options_json` TEXT NOT NULL,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_tournament_locks` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `entry_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
                `request_url` VARCHAR(255) NOT NULL DEFAULT '',
                `locked_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_ip` (`ip_address`, `locked_at`)
            ) {$eng};");
        }

        // Bestehende v1.0-Installationen idempotent um neue Spalten erweitern
        self::ensureColumns($db, 'plug_tournaments', [
            'has_group_stage'      => 'INTEGER NOT NULL DEFAULT 0',
            'is_team_mode'         => 'INTEGER NOT NULL DEFAULT 0',
            'has_round16'          => 'INTEGER NOT NULL DEFAULT 0',
            'has_third_place'      => 'INTEGER NOT NULL DEFAULT 1',
            'rounds_count'         => 'INTEGER NOT NULL DEFAULT 1',
            'max_team_players'     => 'INTEGER NOT NULL DEFAULT 2',
            'allow_team_apps'      => 'INTEGER NOT NULL DEFAULT 0',
            'min_age'              => 'INTEGER NOT NULL DEFAULT 0',
            'point_win'            => 'INTEGER NOT NULL DEFAULT 3',
            'point_draw'           => 'INTEGER NOT NULL DEFAULT 1',
            'point_loss'           => 'INTEGER NOT NULL DEFAULT 0',
            'reg_start'            => 'INTEGER NOT NULL DEFAULT 0',
            'reg_end'              => 'INTEGER NOT NULL DEFAULT 0',
            'draw_at'              => 'INTEGER NOT NULL DEFAULT 0',
            'draw_done'            => 'INTEGER NOT NULL DEFAULT 0',
            'info_text'            => "TEXT NOT NULL DEFAULT ''",
            'prizes_text'          => "TEXT NOT NULL DEFAULT ''",
            'mapcycle_text'        => "TEXT NOT NULL DEFAULT ''",
            'banner_file'          => "VARCHAR(200) NOT NULL DEFAULT ''",
            'min_role_apply'       => "VARCHAR(24) NOT NULL DEFAULT 'guest'",
            'min_role_view'        => "VARCHAR(24) NOT NULL DEFAULT 'guest'",
            'require_approval'     => 'INTEGER NOT NULL DEFAULT 0',
            'allow_self_result'    => 'INTEGER NOT NULL DEFAULT 1',
            'allow_self_screen'    => 'INTEGER NOT NULL DEFAULT 1',
            'is_active'            => 'INTEGER NOT NULL DEFAULT 1',
            'is_finished'          => 'INTEGER NOT NULL DEFAULT 0',
            'game_id'              => 'INTEGER NOT NULL DEFAULT 0',
            'default_loc_id'       => 'INTEGER NOT NULL DEFAULT 0',
            'default_map_id'       => 'INTEGER NOT NULL DEFAULT 0',
            'winner_entry_id'      => 'INTEGER NOT NULL DEFAULT 0',
            'group_slots_json'     => "TEXT NOT NULL DEFAULT ''",
            'group_active_json'    => "TEXT NOT NULL DEFAULT ''",
            'group_advancers_json' => "TEXT NOT NULL DEFAULT ''",
            'views_overview'       => 'INTEGER NOT NULL DEFAULT 0',
            'views_plan'           => 'INTEGER NOT NULL DEFAULT 0',
            'views_print'          => 'INTEGER NOT NULL DEFAULT 0',
            'views_draw'           => 'INTEGER NOT NULL DEFAULT 0',
            'edited_by'            => "VARCHAR(80) NOT NULL DEFAULT ''",
            'edited_at'            => 'INTEGER NOT NULL DEFAULT 0',
            'edit_count'           => 'INTEGER NOT NULL DEFAULT 0',
        ]);

        self::ensureColumns($db, 'plug_tournament_entries', [
            'nick'               => "VARCHAR(80) NOT NULL DEFAULT ''",
            'group_num'          => 'INTEGER NOT NULL DEFAULT 0',
            'manual_rank'        => 'INTEGER NOT NULL DEFAULT 0',
            'stage_r16'          => 'INTEGER NOT NULL DEFAULT 0',
            'stage_qf'           => 'INTEGER NOT NULL DEFAULT 0',
            'stage_sf'           => 'INTEGER NOT NULL DEFAULT 0',
            'stage_third'        => 'INTEGER NOT NULL DEFAULT 0',
            'stage_third_win'    => 'INTEGER NOT NULL DEFAULT 0',
            'stage_final'        => 'INTEGER NOT NULL DEFAULT 0',
            'stage_winner'       => 'INTEGER NOT NULL DEFAULT 0',
            'email'              => "VARCHAR(120) NOT NULL DEFAULT ''",
            'email_show'         => 'INTEGER NOT NULL DEFAULT 0',
            'birthday'           => "VARCHAR(16) NOT NULL DEFAULT ''",
            'gender'             => "VARCHAR(4) NOT NULL DEFAULT ''",
            'country'            => "VARCHAR(10) NOT NULL DEFAULT 'DEU'",
            'homepage'           => "VARCHAR(160) NOT NULL DEFAULT ''",
            'discord'            => "VARCHAR(120) NOT NULL DEFAULT ''",
            'discord_show'       => 'INTEGER NOT NULL DEFAULT 0',
            'steam'              => "VARCHAR(80) NOT NULL DEFAULT ''",
            'steam_show'         => 'INTEGER NOT NULL DEFAULT 0',
            'other_contact'      => "VARCHAR(200) NOT NULL DEFAULT ''",
            'other_show'         => 'INTEGER NOT NULL DEFAULT 0',
            'password_hash'      => "VARCHAR(255) NOT NULL DEFAULT ''",
            'info_text'          => "TEXT NOT NULL DEFAULT ''",
            'banner_file'        => "VARCHAR(200) NOT NULL DEFAULT ''",
            'team_players_json'  => "TEXT NOT NULL DEFAULT ''",
            'allow_player_apps'  => 'INTEGER NOT NULL DEFAULT 0',
            'custom_fields_json' => "TEXT NOT NULL DEFAULT ''",
            'is_active'          => 'INTEGER NOT NULL DEFAULT 1',
            'is_locked'          => 'INTEGER NOT NULL DEFAULT 0',
            'views_count'        => 'INTEGER NOT NULL DEFAULT 0',
            'mail_count'         => 'INTEGER NOT NULL DEFAULT 0',
            'pw_reset_count'     => 'INTEGER NOT NULL DEFAULT 0',
            'edited_by'          => "VARCHAR(80) NOT NULL DEFAULT ''",
            'edited_at'          => 'INTEGER NOT NULL DEFAULT 0',
            'edit_count'         => 'INTEGER NOT NULL DEFAULT 0',
        ]);

        self::ensureColumns($db, 'plug_tournament_matches', [
            'stage'            => "VARCHAR(16) NOT NULL DEFAULT 'ko'",
            'group_num'        => 'INTEGER NOT NULL DEFAULT 0',
            'is_rated'         => 'INTEGER NOT NULL DEFAULT 0',
            'points_a'         => 'INTEGER NOT NULL DEFAULT 0',
            'points_b'         => 'INTEGER NOT NULL DEFAULT 0',
            'location_id'      => 'INTEGER NOT NULL DEFAULT 0',
            'map_id'           => 'INTEGER NOT NULL DEFAULT 0',
            'scheduled_at'     => 'INTEGER NOT NULL DEFAULT 0',
            'screen_file'      => "VARCHAR(200) NOT NULL DEFAULT ''",
            'screen_width'     => 'INTEGER NOT NULL DEFAULT 0',
            'screen_height'    => 'INTEGER NOT NULL DEFAULT 0',
            'reported_by_user' => 'INTEGER NOT NULL DEFAULT 0',
            'edited_by'        => "VARCHAR(80) NOT NULL DEFAULT ''",
            'edited_at'        => 'INTEGER NOT NULL DEFAULT 0',
            'edit_count'       => 'INTEGER NOT NULL DEFAULT 0',
        ]);

        self::$schemaReady[$oid] = true;
        $db->markSchemaChecked('plug_clan_tournaments');
    }

    /** @param array<string, string> $columns */
    private static function ensureColumns(Database $db, string $baseTable, array $columns): void
    {
        $tbl = $db->table($baseTable);
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        $existing = [];
        try {
            if ($driver === 'sqlite') {
                foreach ($db->fetchAll("PRAGMA table_info(`{$tbl}`)") as $c) {
                    $existing[(string)$c['name']] = true;
                }
            } else {
                foreach ($db->fetchAll("SHOW COLUMNS FROM `{$tbl}`") as $c) {
                    $existing[(string)$c['Field']] = true;
                }
            }
        } catch (\Throwable) {
            return;
        }
        foreach ($columns as $col => $def) {
            if (!isset($existing[$col])) {
                $sqlDef = ($driver !== 'sqlite' && str_starts_with(strtoupper($def), 'TEXT NOT NULL DEFAULT'))
                    ? 'TEXT NOT NULL'
                    : $def;
                try {
                    $db->pdo()->exec("ALTER TABLE `{$tbl}` ADD COLUMN `{$col}` {$sqlDef}");
                } catch (\Throwable) {
                }
            }
        }
    }

    // =========================================================================
    // DATEI-UPLOADS & SVG-FALLBACKS (100 % CLEAN-ROOM)
    // =========================================================================

    public static function uploadBaseDir(): string
    {
        $root = dirname(__DIR__, 2);
        return $root . '/uploads/tournaments';
    }

    public static function ensureUploadDir(string $sub): string
    {
        $base = self::uploadBaseDir();
        if (!is_dir($base)) {
            @mkdir($base, 0755, true);
        }
        $ht = $base . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Options -Indexes\n<FilesMatch \"\\.(?:php|phtml|phar|cgi|pl|sh)$\">\n  Require all denied\n</FilesMatch>\n");
        }
        $dir = $base . '/' . trim($sub, '/');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok: bool, filename?: string, width?: int, height?: int, error?: string}
     */
    public static function handleImageUpload(array $file, string $sub, string $prefix = 'img', int $maxKb = 2048): array
    {
        if (empty($file['tmp_name']) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Keine gültige Datei hochgeladen.'];
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > max(64, $maxKb) * 1024) {
            return ['ok' => false, 'error' => 'Datei ist leer oder überschreitet das Limit (' . $maxKb . ' KB).'];
        }
        $tmp = (string)$file['tmp_name'];
        $info = @getimagesize($tmp);
        if ($info === false) {
            return ['ok' => false, 'error' => 'Nur gültige Bilddateien (JPG, PNG, GIF, WebP) sind erlaubt.'];
        }
        $mime = (string)($info['mime'] ?? '');
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
            default      => '',
        };
        if ($ext === '') {
            return ['ok' => false, 'error' => 'Nicht unterstütztes Bildformat.'];
        }
        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'img';
        $filename = $safePrefix . '_' . date('Ymd_His') . '_' . Security::randomHex(3) . '.' . $ext;
        $dir = self::ensureUploadDir($sub);
        $dest = $dir . '/' . $filename;
        $moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $dest) : @copy($tmp, $dest);
        if (!$moved) {
            return ['ok' => false, 'error' => 'Bild konnte nicht gespeichert werden.'];
        }
        return [
            'ok'       => true,
            'filename' => $filename,
            'width'    => (int)($info[0] ?? 0),
            'height'   => (int)($info[1] ?? 0),
        ];
    }

    public static function imageUrl(string $sub, string $file, string $fallbackLabel = ''): string
    {
        $clean = basename(trim($file));
        if ($clean !== '' && !str_contains($clean, '..')) {
            $disk = self::uploadBaseDir() . '/' . trim($sub, '/') . '/' . $clean;
            if (is_file($disk)) {
                return 'uploads/tournaments/' . trim($sub, '/') . '/' . rawurlencode($clean);
            }
        }
        return self::fallbackSvgDataUri($sub, $fallbackLabel);
    }

    public static function hasImageFile(string $sub, string $file): bool
    {
        $clean = basename(trim($file));
        if ($clean === '' || str_contains($clean, '..')) {
            return false;
        }
        return is_file(self::uploadBaseDir() . '/' . trim($sub, '/') . '/' . $clean);
    }

    public static function fallbackSvgDataUri(string $kind, string $label = ''): string
    {
        $txt = htmlspecialchars(mb_substr(trim($label) !== '' ? trim($label) : 'MNC', 0, 14), ENT_QUOTES, 'UTF-8');
        if ($kind === 'games') {
            $short = htmlspecialchars(mb_strtoupper(mb_substr(trim($label) !== '' ? trim($label) : 'G', 0, 3)), ENT_QUOTES, 'UTF-8');
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">'
                . '<rect width="24" height="24" rx="5" fill="#175c2f"/>'
                . '<text x="12" y="15.5" font-family="Segoe UI,Arial,sans-serif" font-size="8.5" font-weight="800" fill="#dcfce7" text-anchor="middle">' . $short . '</text></svg>';
        } elseif ($kind === 'banners') {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="80" viewBox="0 0 480 80">'
                . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#14532d"/><stop offset="100%" stop-color="#228647"/></linearGradient></defs>'
                . '<rect width="480" height="80" rx="8" fill="url(#g)"/>'
                . '<circle cx="440" cy="40" r="52" fill="#ffffff" fill-opacity="0.08"/>'
                . '<text x="240" y="48" font-family="Segoe UI,Arial,sans-serif" font-size="22" font-weight="800" fill="#ffffff" text-anchor="middle">' . $txt . '</text></svg>';
        } else {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="120" viewBox="0 0 160 120">'
                . '<rect width="160" height="120" rx="6" fill="#0f2f1c"/>'
                . '<path d="M0 90 L48 52 L88 80 L122 46 L160 88 L160 120 L0 120 Z" fill="#1d6a39"/>'
                . '<text x="80" y="34" font-family="Segoe UI,Arial,sans-serif" font-size="13" font-weight="700" fill="#dcfce7" text-anchor="middle">' . $txt . '</text></svg>';
        }
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    // =========================================================================
    // FORTSCHRITT, GRUPPENTABELLEN, LIGA-TABELLE & K.O.-LOGIK
    // =========================================================================

    public static function maxParticipantsFor(array $t): int
    {
        if (!empty($t['has_group_stage'])) {
            return !empty($t['has_round16']) ? 32 : 16;
        }
        if ((string)($t['format'] ?? 'ko') === 'league') {
            return max(2, (int)($t['max_participants'] ?? 8));
        }
        if ((int)($t['max_participants'] ?? 0) > 0 && empty($t['has_round16'])) {
            return (int)$t['max_participants'];
        }
        return !empty($t['has_round16']) ? 16 : 8;
    }

    /**
     * Berechnet den 1:1 Fortschritt in Prozent (0..100).
     */
    public static function computeProgressPercent(Database $db, array $t, ?int $activeEntryCount = null): int
    {
        if (!empty($t['is_finished']) || (string)($t['status'] ?? '') === 'finished') {
            return 100;
        }
        $tid = (int)$t['id'];
        $maxP = max(2, self::maxParticipantsFor($t));
        $cnt = $activeEntryCount ?? (int)($db->fetchValue(
            'SELECT COUNT(*) FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0',
            [$tid]
        ) ?? 0);

        $matches = $db->fetchAll('SELECT stage, status, is_rated, score_a, score_b, entry_a_id, entry_b_id FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ?', [$tid]);
        if ($matches === []) {
            if (!empty($t['draw_done'])) {
                return 25;
            }
            return (int)min(20, round(($cnt / $maxP) * 20));
        }

        if (!empty($t['has_group_stage'])) {
            $grpTotal = 0;
            $grpDone = 0;
            $koTotal = 0;
            $koDone = 0;
            foreach ($matches as $m) {
                $done = ($m['status'] === 'done') || !empty($m['is_rated']) || ((int)$m['score_a'] + (int)$m['score_b'] > 0);
                if ((string)$m['stage'] === 'group') {
                    $grpTotal++;
                    if ($done) {
                        $grpDone++;
                    }
                } else {
                    $koTotal++;
                    if ($done) {
                        $koDone++;
                    }
                }
            }
            $pct = 25;
            if ($grpTotal > 0) {
                $pct += (int)round(($grpDone / $grpTotal) * 50);
            }
            if ($koTotal > 0) {
                $pct += (int)round(($koDone / $koTotal) * 25);
            }
            return min(99, max(25, $pct));
        }

        $total = count($matches);
        $done = 0;
        foreach ($matches as $m) {
            if ($m['status'] === 'done' || $m['status'] === 'bye' || !empty($m['is_rated']) || ((int)$m['score_a'] + (int)$m['score_b'] > 0)) {
                $done++;
            }
        }
        if ($done === 0) {
            return !empty($t['draw_done']) ? 25 : (int)min(20, round(($cnt / $maxP) * 20));
        }
        return min(99, 25 + (int)round(($done / max(1, $total)) * 74));
    }

    /**
     * Erreichtes Stadium eines Teilnehmers als Text & CSS-Klasse.
     *
     * @return array{label: string, badge: string}
     */
    public static function entryAchievement(array $entry, ?array $tournament = null): array
    {
        if ($tournament !== null && empty($tournament['is_finished']) && (string)($tournament['status'] ?? '') !== 'finished') {
            return ['label' => 'Keine Wertung', 'badge' => 'is-muted'];
        }
        if (!empty($entry['stage_winner']) || ($tournament !== null && (int)($tournament['winner_entry_id'] ?? 0) === (int)$entry['id'] && (int)$entry['id'] > 0)) {
            return ['label' => 'Sieger', 'badge' => 'is-gold'];
        }
        if (!empty($entry['stage_final'])) {
            return ['label' => 'Finale', 'badge' => 'is-silver'];
        }
        if (!empty($entry['stage_third_win'])) {
            return ['label' => '3. Platz', 'badge' => 'is-bronze'];
        }
        if (!empty($entry['stage_third'])) {
            return ['label' => '4. Platz', 'badge' => 'is-neutral'];
        }
        if (!empty($entry['stage_sf'])) {
            return ['label' => 'Halbfinale', 'badge' => 'is-green'];
        }
        if (!empty($entry['stage_qf'])) {
            return ['label' => 'Viertelfinale', 'badge' => 'is-green'];
        }
        if (!empty($entry['stage_r16'])) {
            return ['label' => 'Achtelfinale', 'badge' => 'is-green'];
        }
        if ((int)($entry['group_num'] ?? 0) > 0) {
            return ['label' => 'Vorrunde', 'badge' => 'is-neutral'];
        }
        return ['label' => 'Keine Wertung', 'badge' => 'is-muted'];
    }

    /**
     * Berechnet die Vorrunden-Tabellen für alle aktiven Gruppen (1..8 = A..H).
     *
     * @param list<array<string, mixed>> $entries
     * @param list<array<string, mixed>> $matches
     * @return array<int, list<array{entry_id: int, name: string, user_id: int, country: string, points: int, wins: int, losses: int, draws: int, scored: int, conceded: int, diff: int, manual_rank: int, advanced: bool}>>
     */
    public static function computeGroupStandings(array $tournament, array $entries, array $matches): array
    {
        $byId = [];
        foreach ($entries as $en) {
            $byId[(int)$en['id']] = $en;
        }

        $slots = self::decodeIntMap((string)($tournament['group_slots_json'] ?? ''));
        $activeGroups = self::decodeIntMap((string)($tournament['group_active_json'] ?? ''));
        $advancers = self::decodeIntMap((string)($tournament['group_advancers_json'] ?? ''));
        $maxGroups = !empty($tournament['has_round16']) ? 8 : 4;

        $pWin  = (int)($tournament['point_win'] ?? 3);
        $pDraw = (int)($tournament['point_draw'] ?? 1);
        $pLoss = (int)($tournament['point_loss'] ?? 0);

        $tables = [];
        for ($g = 1; $g <= $maxGroups; $g++) {
            $memberIds = [];
            for ($s = 1; $s <= 4; $s++) {
                $slotIdx = ($g - 1) * 4 + $s;
                $eid = (int)($slots[$slotIdx] ?? 0);
                if ($eid > 0 && isset($byId[$eid])) {
                    $memberIds[$eid] = $slotIdx;
                }
            }
            if ($memberIds === []) {
                foreach ($entries as $en) {
                    if ((int)($en['group_num'] ?? 0) === $g) {
                        $memberIds[(int)$en['id']] = 0;
                    }
                }
            }
            if ($memberIds === [] && empty($activeGroups[$g])) {
                continue;
            }
            $rows = [];
            foreach ($memberIds as $eid => $slotIdx) {
                $en = $byId[$eid];
                $rows[$eid] = [
                    'entry_id'    => $eid,
                    'name'        => (string)$en['participant_name'],
                    'user_id'     => (int)($en['user_id'] ?? 0),
                    'country'     => (string)($en['country'] ?? 'DEU'),
                    'points'      => 0,
                    'wins'        => 0,
                    'losses'      => 0,
                    'draws'       => 0,
                    'scored'      => 0,
                    'conceded'    => 0,
                    'diff'        => 0,
                    'manual_rank' => (int)($en['manual_rank'] ?? 0),
                    'advanced'    => $slotIdx > 0 && !empty($advancers[$slotIdx]),
                ];
            }

            foreach ($matches as $m) {
                if ((string)($m['stage'] ?? '') !== 'group' || (int)($m['group_num'] ?? 0) !== $g) {
                    continue;
                }
                if (empty($m['is_rated']) && (string)($m['status'] ?? '') !== 'done') {
                    continue;
                }
                $a = (int)$m['entry_a_id'];
                $b = (int)$m['entry_b_id'];
                if (!isset($rows[$a], $rows[$b])) {
                    continue;
                }
                $sa = (int)$m['score_a'];
                $sb = (int)$m['score_b'];
                $rows[$a]['scored']   += $sa;
                $rows[$a]['conceded'] += $sb;
                $rows[$b]['scored']   += $sb;
                $rows[$b]['conceded'] += $sa;
                if ($sa > $sb) {
                    $rows[$a]['wins']++;
                    $rows[$a]['points'] += $pWin;
                    $rows[$b]['losses']++;
                    $rows[$b]['points'] += $pLoss;
                } elseif ($sb > $sa) {
                    $rows[$b]['wins']++;
                    $rows[$b]['points'] += $pWin;
                    $rows[$a]['losses']++;
                    $rows[$a]['points'] += $pLoss;
                } else {
                    $rows[$a]['draws']++;
                    $rows[$b]['draws']++;
                    $rows[$a]['points'] += $pDraw;
                    $rows[$b]['points'] += $pDraw;
                }
            }

            foreach ($rows as &$r) {
                $r['diff'] = $r['scored'] - $r['conceded'];
            }
            unset($r);

            $list = array_values($rows);
            usort($list, static function (array $x, array $y): int {
                if ($x['manual_rank'] > 0 && $y['manual_rank'] > 0 && $x['manual_rank'] !== $y['manual_rank']) {
                    return $x['manual_rank'] <=> $y['manual_rank'];
                }
                if ($y['points'] !== $x['points']) {
                    return $y['points'] <=> $x['points'];
                }
                if ($y['diff'] !== $x['diff']) {
                    return $y['diff'] <=> $x['diff'];
                }
                if ($y['wins'] !== $x['wins']) {
                    return $y['wins'] <=> $x['wins'];
                }
                if ($y['advanced'] !== $x['advanced']) {
                    return (int)$y['advanced'] <=> (int)$x['advanced'];
                }
                if (($x['slot'] ?? 0) > 0 && ($y['slot'] ?? 0) > 0 && $x['slot'] !== $y['slot']) {
                    return $x['slot'] <=> $y['slot'];
                }
                return strcasecmp($x['name'], $y['name']);
            });
            $tables[$g] = $list;
        }

        return $tables;
    }

    /**
     * Abwärtskompatible Liga-Tabelle (Test #47).
     *
     * @param list<array<string, mixed>> $entries
     * @param list<array<string, mixed>> $matches
     * @return list<array{id: int, name: string, played: int, wins: int, draws: int, losses: int, scored: int, conceded: int, points: int}>
     */
    public static function computeLeagueStandings(array $entries, array $matches): array
    {
        $table = [];
        foreach ($entries as $en) {
            $id = (int)$en['id'];
            $table[$id] = [
                'id'       => $id,
                'name'     => (string)$en['participant_name'],
                'played'   => 0,
                'wins'     => 0,
                'draws'    => 0,
                'losses'   => 0,
                'scored'   => 0,
                'conceded' => 0,
                'points'   => 0,
            ];
        }
        foreach ($matches as $m) {
            if ((string)$m['status'] !== 'done') {
                continue;
            }
            $a = (int)$m['entry_a_id'];
            $b = (int)$m['entry_b_id'];
            $sa = (int)$m['score_a'];
            $sb = (int)$m['score_b'];
            if (!isset($table[$a], $table[$b])) {
                continue;
            }
            $table[$a]['played']++;
            $table[$b]['played']++;
            $table[$a]['scored'] += $sa;
            $table[$a]['conceded'] += $sb;
            $table[$b]['scored'] += $sb;
            $table[$b]['conceded'] += $sa;
            if ($sa > $sb) {
                $table[$a]['wins']++;
                $table[$a]['points'] += 3;
                $table[$b]['losses']++;
            } elseif ($sb > $sa) {
                $table[$b]['wins']++;
                $table[$b]['points'] += 3;
                $table[$a]['losses']++;
            } else {
                $table[$a]['draws']++;
                $table[$b]['draws']++;
                $table[$a]['points'] += 1;
                $table[$b]['points'] += 1;
            }
        }
        $rows = array_values($table);
        usort($rows, static function (array $x, array $y): int {
            if ($y['points'] !== $x['points']) {
                return $y['points'] <=> $x['points'];
            }
            $dx = $x['scored'] - $x['conceded'];
            $dy = $y['scored'] - $y['conceded'];
            if ($dy !== $dx) {
                return $dy <=> $dx;
            }
            return strcasecmp($x['name'], $y['name']);
        });
        return $rows;
    }

    /**
     * Führt eine 1:1 Zufalls-Auslosung für Vorrunde (Gruppen A-H) oder K.o.-Runde durch.
     */
    public static function performDraw(Database $db, int $tournamentId): bool
    {
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tournamentId]);
        if ($t === null) {
            return false;
        }
        $entries = $db->fetchAll(
            'SELECT id FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0 ORDER BY seed ASC, id ASC',
            [$tournamentId]
        );
        if (count($entries) < 2) {
            return false;
        }

        $ids = array_map(static fn(array $r): int => (int)$r['id'], $entries);
        shuffle($ids);
        $now = time();
        $defLoc = (int)($t['default_loc_id'] ?? 0);
        $defMap = (int)($t['default_map_id'] ?? 0);

        $db->delete('plug_tournament_draws', ['tournament_id' => $tournamentId]);
        $db->delete('plug_tournament_matches', ['tournament_id' => $tournamentId]);

        if (!empty($t['has_group_stage'])) {
            $maxGroups = !empty($t['has_round16']) ? 8 : 4;
            $numGroups = min($maxGroups, max(1, (int)ceil(count($ids) / 4)));
            $slots = [];
            $activeGroups = [];
            $groupMembers = [];
            for ($g = 1; $g <= $numGroups; $g++) {
                $activeGroups[$g] = 1;
                $groupMembers[$g] = [];
            }
            foreach ($ids as $idx => $eid) {
                $g = ($idx % $numGroups) + 1;
                $posInG = count($groupMembers[$g]) + 1;
                if ($posInG > 4) {
                    continue;
                }
                $slotIdx = ($g - 1) * 4 + $posInG;
                $slots[$slotIdx] = $eid;
                $groupMembers[$g][] = $eid;
                $db->update('plug_tournament_entries', ['group_num' => $g], ['id' => $eid]);
                $db->insert('plug_tournament_draws', [
                    'tournament_id' => $tournamentId,
                    'entry_a_id'    => $eid,
                    'entry_b_id'    => 0,
                    'slot_num'      => $posInG,
                    'group_num'     => $g,
                    'drawn_at'      => $now,
                ]);
            }

            // 6 Vorrundenspiele je Gruppe anlegen (Jeder gegen Jeden)
            $matchOffset = 0;
            $baseTime = (int)($t['draw_at'] ?: $now) + 3600;
            foreach ($groupMembers as $g => $members) {
                $mSlot = 1;
                $mc = count($members);
                for ($i = 0; $i < $mc; $i++) {
                    for ($j = $i + 1; $j < $mc; $j++) {
                        $db->insert('plug_tournament_matches', [
                            'tournament_id' => $tournamentId,
                            'round_num'     => 1,
                            'match_slot'    => $mSlot++,
                            'entry_a_id'    => $members[$i],
                            'entry_b_id'    => $members[$j],
                            'score_a'       => 0,
                            'score_b'       => 0,
                            'winner_entry_id' => 0,
                            'status'        => 'pending',
                            'played_at'     => 0,
                            'stage'         => 'group',
                            'group_num'     => $g,
                            'is_rated'      => 0,
                            'points_a'      => 0,
                            'points_b'      => 0,
                            'location_id'   => $defLoc,
                            'map_id'        => $defMap,
                            'scheduled_at'  => $baseTime + ($matchOffset++ * 600),
                            'screen_file'   => '',
                        ]);
                    }
                }
            }

            // Leere K.o.-Slots vorbereiten
            self::ensureKoMatchSkeleton($db, $tournamentId, !empty($t['has_round16']), !empty($t['has_third_place']), $defLoc, $defMap);

            $db->update('plug_tournaments', [
                'draw_done'         => 1,
                'draw_at'           => (int)($t['draw_at'] ?: $now),
                'status'            => 'running',
                'group_slots_json'  => (string)json_encode($slots),
                'group_active_json' => (string)json_encode($activeGroups),
            ], ['id' => $tournamentId]);
            return true;
        }

        // Direkt K.o.-System
        $hasR16 = !empty($t['has_round16']) || count($ids) > 8;
        $hasThird = !empty($t['has_third_place']);
        self::ensureKoMatchSkeleton($db, $tournamentId, $hasR16, $hasThird, $defLoc, $defMap);

        $firstStage = $hasR16 ? 'r16' : 'qf';
        $firstCount = $hasR16 ? 8 : 4;
        for ($slot = 1; $slot <= $firstCount; $slot++) {
            $a = $ids[($slot - 1) * 2] ?? 0;
            $b = $ids[($slot - 1) * 2 + 1] ?? 0;
            $db->update('plug_tournament_matches', [
                'entry_a_id' => $a,
                'entry_b_id' => $b,
            ], ['tournament_id' => $tournamentId, 'stage' => $firstStage, 'match_slot' => $slot]);

            if ($a > 0 || $b > 0) {
                $db->insert('plug_tournament_draws', [
                    'tournament_id' => $tournamentId,
                    'entry_a_id'    => $a,
                    'entry_b_id'    => $b,
                    'slot_num'      => $slot,
                    'group_num'     => $hasR16 ? 8 : 4,
                    'drawn_at'      => $now,
                ]);
            }
        }

        $db->update('plug_tournaments', [
            'draw_done' => 1,
            'draw_at'   => (int)($t['draw_at'] ?: $now),
            'status'    => 'running',
        ], ['id' => $tournamentId]);
        self::syncKoProgression($db, $tournamentId);
        return true;
    }

    public static function ensureKoMatchSkeleton(
        Database $db,
        int $tournamentId,
        bool $hasR16,
        bool $hasThird,
        int $defLoc = 0,
        int $defMap = 0
    ): void {
        $stages = [];
        if ($hasR16) {
            $stages[] = ['stage' => 'r16', 'round' => 1, 'count' => 8];
            $stages[] = ['stage' => 'qf',  'round' => 2, 'count' => 4];
            $stages[] = ['stage' => 'sf',  'round' => 3, 'count' => 2];
            if ($hasThird) {
                $stages[] = ['stage' => 'third', 'round' => 4, 'count' => 1];
            }
            $stages[] = ['stage' => 'final', 'round' => 5, 'count' => 1];
        } else {
            $stages[] = ['stage' => 'qf', 'round' => 1, 'count' => 4];
            $stages[] = ['stage' => 'sf', 'round' => 2, 'count' => 2];
            if ($hasThird) {
                $stages[] = ['stage' => 'third', 'round' => 3, 'count' => 1];
            }
            $stages[] = ['stage' => 'final', 'round' => 4, 'count' => 1];
        }

        $mTbl = $db->table('plug_tournament_matches');
        foreach ($stages as $st) {
            for ($slot = 1; $slot <= $st['count']; $slot++) {
                $exists = $db->fetchValue(
                    "SELECT id FROM {$mTbl} WHERE tournament_id = ? AND stage = ? AND match_slot = ? LIMIT 1",
                    [$tournamentId, $st['stage'], $slot]
                );
                if ($exists === null) {
                    $db->insert('plug_tournament_matches', [
                        'tournament_id'   => $tournamentId,
                        'round_num'       => $st['round'],
                        'match_slot'      => $slot,
                        'entry_a_id'      => 0,
                        'entry_b_id'      => 0,
                        'score_a'         => 0,
                        'score_b'         => 0,
                        'winner_entry_id' => 0,
                        'status'          => 'pending',
                        'played_at'       => 0,
                        'stage'           => $st['stage'],
                        'group_num'       => 0,
                        'is_rated'        => 0,
                        'points_a'        => 0,
                        'points_b'        => 0,
                        'location_id'     => $defLoc,
                        'map_id'          => $defMap,
                        'scheduled_at'    => 0,
                        'screen_file'     => '',
                    ]);
                }
            }
        }
    }

    /**
     * Überträgt Sieger & Verlierer durch alle K.o.-Runden und aktualisiert Teilnehmer-Rang-Flags.
     */
    public static function syncKoProgression(Database $db, int $tournamentId): void
    {
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tournamentId]);
        if ($t === null) {
            return;
        }
        $mTbl = $db->table('plug_tournament_matches');
        $eTbl = $db->table('plug_tournament_entries');

        // Hilfsfunktion: lädt Matches nach Stage
        $loadStage = static function (string $stage) use ($db, $mTbl, $tournamentId): array {
            $rows = $db->fetchAll(
                "SELECT * FROM {$mTbl} WHERE tournament_id = ? AND stage = ? ORDER BY match_slot ASC",
                [$tournamentId, $stage]
            );
            $bySlot = [];
            foreach ($rows as $r) {
                $bySlot[(int)$r['match_slot']] = $r;
            }
            return $bySlot;
        };

        $advancePairs = static function (array $fromMatches, string $toStage) use ($db, $mTbl, $tournamentId): void {
            foreach ($fromMatches as $slot => $m) {
                $win = self::matchWinnerId($m);
                if ($win <= 0) {
                    continue;
                }
                $nextSlot = (int)ceil($slot / 2);
                $col = ($slot % 2 === 1) ? 'entry_a_id' : 'entry_b_id';
                $target = $db->fetchOne(
                    "SELECT id, {$col} AS cur_val FROM {$mTbl} WHERE tournament_id = ? AND stage = ? AND match_slot = ? LIMIT 1",
                    [$tournamentId, $toStage, $nextSlot]
                );
                if ($target !== null && (int)$target['cur_val'] !== $win) {
                    $db->update('plug_tournament_matches', [$col => $win], ['id' => (int)$target['id']]);
                }
            }
        };

        $r16 = $loadStage('r16');
        if ($r16 !== []) {
            $advancePairs($r16, 'qf');
        }
        $qf = $loadStage('qf');
        if ($qf !== []) {
            $advancePairs($qf, 'sf');
        }
        $sf = $loadStage('sf');
        if ($sf !== []) {
            $advancePairs($sf, 'final');
            // Verlierer des Halbfinals in Spiel um Platz 3
            $third = $loadStage('third');
            if (isset($third[1])) {
                $upd = [];
                if (isset($sf[1])) {
                    $loser1 = self::matchLoserId($sf[1]);
                    if ($loser1 > 0) {
                        $upd['entry_a_id'] = $loser1;
                    }
                }
                if (isset($sf[2])) {
                    $loser2 = self::matchLoserId($sf[2]);
                    if ($loser2 > 0) {
                        $upd['entry_b_id'] = $loser2;
                    }
                }
                if ($upd !== []) {
                    $db->update('plug_tournament_matches', $upd, ['id' => (int)$third[1]['id']]);
                }
            }
        }

        // Rang-Flags an Teilnehmern synchronisieren
        $allKo = $db->fetchAll(
            "SELECT * FROM {$mTbl} WHERE tournament_id = ? AND stage IN ('r16','qf','sf','third','final')",
            [$tournamentId]
        );
        if ($allKo === []) {
            return;
        }
        $flags = [];
        $setFlag = static function (int $eid, string $col) use (&$flags): void {
            if ($eid > 0) {
                $flags[$eid][$col] = 1;
            }
        };
        $winnerId = 0;
        foreach ($allKo as $m) {
            $st = (string)$m['stage'];
            $a = (int)$m['entry_a_id'];
            $b = (int)$m['entry_b_id'];
            if ($st === 'r16') {
                $setFlag($a, 'stage_r16');
                $setFlag($b, 'stage_r16');
            } elseif ($st === 'qf') {
                $setFlag($a, 'stage_qf');
                $setFlag($b, 'stage_qf');
            } elseif ($st === 'sf') {
                $setFlag($a, 'stage_sf');
                $setFlag($b, 'stage_sf');
            } elseif ($st === 'third') {
                $setFlag($a, 'stage_third');
                $setFlag($b, 'stage_third');
                $tw = self::matchWinnerId($m);
                if ($tw > 0) {
                    $setFlag($tw, 'stage_third_win');
                }
            } elseif ($st === 'final') {
                $setFlag($a, 'stage_final');
                $setFlag($b, 'stage_final');
                $fw = self::matchWinnerId($m);
                if ($fw > 0) {
                    $setFlag($fw, 'stage_winner');
                    $winnerId = $fw;
                }
            }
        }

        foreach ($flags as $eid => $cols) {
            $db->update('plug_tournament_entries', $cols, ['id' => $eid, 'tournament_id' => $tournamentId]);
        }

        if ($winnerId > 0) {
            $winName = (string)($db->fetchValue("SELECT participant_name FROM {$eTbl} WHERE id = ? LIMIT 1", [$winnerId]) ?? '');
            $db->update('plug_tournaments', [
                'winner_entry_id' => $winnerId,
                'winner_name'     => $winName,
            ], ['id' => $tournamentId]);
        }
    }

    public static function matchWinnerId(array $m): int
    {
        if ((int)($m['winner_entry_id'] ?? 0) > 0) {
            return (int)$m['winner_entry_id'];
        }
        $a = (int)($m['entry_a_id'] ?? 0);
        $b = (int)($m['entry_b_id'] ?? 0);
        $sa = (int)($m['score_a'] ?? 0);
        $sb = (int)($m['score_b'] ?? 0);
        if ($a > 0 && $b > 0) {
            if ($sa > $sb) {
                return $a;
            }
            if ($sb > $sa) {
                return $b;
            }
        }
        return 0;
    }

    public static function matchLoserId(array $m): int
    {
        $w = self::matchWinnerId($m);
        if ($w <= 0) {
            return 0;
        }
        $a = (int)($m['entry_a_id'] ?? 0);
        $b = (int)($m['entry_b_id'] ?? 0);
        return $w === $a ? $b : ($w === $b ? $a : 0);
    }

    /**
     * Erzeugt Bracket/Spielplan für die klassische Legacy-Admin-Action (100 % Test #47 kompatibel!).
     */
    public static function generateLegacySchedule(Database $db, int $tournamentId): bool
    {
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tournamentId]);
        if ($t === null) {
            return false;
        }
        $entries = $db->fetchAll('SELECT id FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY seed ASC, id ASC', [$tournamentId]);
        $count = count($entries);
        if ($count < 2) {
            return false;
        }

        $db->delete('plug_tournament_matches', ['tournament_id' => $tournamentId]);
        $ids = array_map(static fn(array $r): int => (int)$r['id'], $entries);

        if ((string)$t['format'] === 'league') {
            $list = $ids;
            if (count($list) % 2 !== 0) {
                $list[] = 0;
            }
            $n = count($list);
            $rounds = $n - 1;
            for ($r = 1; $r <= $rounds; $r++) {
                $slot = 1;
                for ($i = 0; $i < $n / 2; $i++) {
                    $a = $list[$i];
                    $b = $list[$n - 1 - $i];
                    if ($a === 0 || $b === 0) {
                        continue;
                    }
                    $db->insert('plug_tournament_matches', [
                        'tournament_id'   => $tournamentId,
                        'round_num'       => $r,
                        'match_slot'      => $slot++,
                        'entry_a_id'      => $a,
                        'entry_b_id'      => $b,
                        'score_a'         => 0,
                        'score_b'         => 0,
                        'winner_entry_id' => 0,
                        'status'          => 'pending',
                        'played_at'       => 0,
                        'stage'           => 'league',
                        'group_num'       => 0,
                        'is_rated'        => 0,
                        'screen_file'     => '',
                    ]);
                }
                $last = array_pop($list);
                array_splice($list, 1, 0, [$last]);
            }
        } else {
            $size = 2;
            while ($size < $count && $size < 32) {
                $size *= 2;
            }
            $padded = $ids;
            while (count($padded) < $size) {
                $padded[] = 0;
            }
            $totalRounds = (int)round(log($size, 2));

            $r1Matches = (int)($size / 2);
            $byeAdvances = [];
            for ($slot = 1; $slot <= $r1Matches; $slot++) {
                $a = $padded[($slot - 1) * 2];
                $b = $padded[($slot - 1) * 2 + 1];
                $isBye = ($a > 0 && $b === 0) || ($b > 0 && $a === 0);
                $winner = $isBye ? ($a > 0 ? $a : $b) : 0;
                $stageName = self::legacyKoStageName(1, $totalRounds);
                $db->insert('plug_tournament_matches', [
                    'tournament_id'   => $tournamentId,
                    'round_num'       => 1,
                    'match_slot'      => $slot,
                    'entry_a_id'      => $a,
                    'entry_b_id'      => $b,
                    'score_a'         => 0,
                    'score_b'         => 0,
                    'winner_entry_id' => $winner,
                    'status'          => $isBye ? 'bye' : 'pending',
                    'played_at'       => $isBye ? time() : 0,
                    'stage'           => $stageName,
                    'group_num'       => 0,
                    'is_rated'        => 0,
                    'screen_file'     => '',
                ]);
                if ($isBye && $winner > 0) {
                    $byeAdvances[$slot] = $winner;
                }
            }

            for ($r = 2; $r <= $totalRounds; $r++) {
                $slotsInRound = (int)($size / (2 ** $r));
                $stageName = self::legacyKoStageName($r, $totalRounds);
                for ($slot = 1; $slot <= $slotsInRound; $slot++) {
                    $db->insert('plug_tournament_matches', [
                        'tournament_id'   => $tournamentId,
                        'round_num'       => $r,
                        'match_slot'      => $slot,
                        'entry_a_id'      => 0,
                        'entry_b_id'      => 0,
                        'score_a'         => 0,
                        'score_b'         => 0,
                        'winner_entry_id' => 0,
                        'status'          => 'pending',
                        'played_at'       => 0,
                        'stage'           => $stageName,
                        'group_num'       => 0,
                        'is_rated'        => 0,
                        'screen_file'     => '',
                    ]);
                }
            }

            if ($totalRounds >= 2) {
                foreach ($byeAdvances as $slot => $winnerId) {
                    self::advanceLegacyKoWinner($db, $tournamentId, 1, $slot, $winnerId);
                }
            }
        }

        $db->update('plug_tournaments', ['status' => 'running', 'winner_name' => '', 'draw_done' => 1], ['id' => $tournamentId]);
        return true;
    }

    private static function legacyKoStageName(int $round, int $totalRounds): string
    {
        return match ($totalRounds - $round) {
            0 => 'final',
            1 => 'sf',
            2 => 'qf',
            3 => 'r16',
            default => 'ko',
        };
    }

    private static function advanceLegacyKoWinner(Database $db, int $tournamentId, int $roundNum, int $matchSlot, int $winnerEntryId): void
    {
        $nextRound = $roundNum + 1;
        $nextSlot = (int)ceil($matchSlot / 2);
        $col = ($matchSlot % 2 === 1) ? 'entry_a_id' : 'entry_b_id';
        $nextMatch = $db->fetchOne(
            'SELECT id FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ? AND round_num = ? AND match_slot = ? LIMIT 1',
            [$tournamentId, $nextRound, $nextSlot]
        );
        if ($nextMatch !== null) {
            $db->update('plug_tournament_matches', [$col => $winnerEntryId], ['id' => (int)$nextMatch['id']]);
        }
    }

    /** @return array{ok: bool, message: string} */
    public static function reportLegacyMatchResult(Database $db, int $tournamentId, int $matchId, int $scoreA, int $scoreB): array
    {
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tournamentId]);
        $m = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE id = ? AND tournament_id = ? LIMIT 1', [$matchId, $tournamentId]);
        if ($t === null || $m === null) {
            return ['ok' => false, 'message' => 'Match nicht gefunden.'];
        }
        $aId = (int)$m['entry_a_id'];
        $bId = (int)$m['entry_b_id'];
        if ($aId <= 0 || $bId <= 0) {
            return ['ok' => false, 'message' => 'Beide Teilnehmer müssen feststehen, bevor ein Ergebnis eingetragen wird.'];
        }
        $isKoMatch = (string)$t['format'] === 'ko' && (string)($m['stage'] ?? 'ko') !== 'group';
        if ($isKoMatch && $scoreA === $scoreB) {
            return ['ok' => false, 'message' => 'Im K.o.-Modus ist kein Unentschieden möglich – bitte eindeutigen Sieger eintragen.'];
        }
        $winnerId = $scoreA > $scoreB ? $aId : ($scoreB > $scoreA ? $bId : 0);
        $db->update('plug_tournament_matches', [
            'score_a'         => $scoreA,
            'score_b'         => $scoreB,
            'winner_entry_id' => $winnerId,
            'status'          => 'done',
            'is_rated'        => 1,
            'played_at'       => time(),
        ], ['id' => $matchId]);

        if ($isKoMatch && $winnerId > 0) {
            $maxRound = (int)$db->fetchValue(
                'SELECT MAX(round_num) FROM ' . $db->table('plug_tournament_matches') . " WHERE tournament_id = ? AND stage != 'group'",
                [$tournamentId]
            );
            $curRound = (int)$m['round_num'];
            if ($curRound < $maxRound) {
                self::advanceLegacyKoWinner($db, $tournamentId, $curRound, (int)$m['match_slot'], $winnerId);
            } else {
                $winName = (string)$db->fetchValue('SELECT participant_name FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$winnerId]);
                $db->update('plug_tournaments', [
                    'status'          => 'finished',
                    'is_finished'     => 1,
                    'winner_name'     => $winName,
                    'winner_entry_id' => $winnerId,
                ], ['id' => $tournamentId]);
            }
            self::syncKoProgression($db, $tournamentId);
        } elseif ((string)$t['format'] === 'league') {
            $openCount = (int)$db->fetchValue(
                'SELECT COUNT(*) FROM ' . $db->table('plug_tournament_matches') . " WHERE tournament_id = ? AND status != 'done'",
                [$tournamentId]
            );
            if ($openCount === 0) {
                $entries = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ?', [$tournamentId]);
                $allMatches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ?', [$tournamentId]);
                $standings = self::computeLeagueStandings($entries, $allMatches);
                $topName = $standings !== [] ? (string)$standings[0]['name'] : '';
                $topId = $standings !== [] ? (int)$standings[0]['id'] : 0;
                $db->update('plug_tournaments', [
                    'status'          => 'finished',
                    'is_finished'     => 1,
                    'winner_name'     => $topName,
                    'winner_entry_id' => $topId,
                ], ['id' => $tournamentId]);
            }
        }
        return ['ok' => true, 'message' => 'Match-Ergebnis wurde gespeichert.'];
    }

    // =========================================================================
    // STATISTIK, PROFIL-TAB & FEHLVERSUCHE
    // =========================================================================

    /** @return array<string, mixed> */
    public static function computeStats(Database $db, Config $config): array
    {
        $cfg = self::getConfig($config);
        $tTbl = $db->table('plug_tournaments');
        $eTbl = $db->table('plug_tournament_entries');
        $pTbl = $db->table('plug_tournament_players');
        $mTbl = $db->table('plug_tournament_matches');
        $gTbl = $db->table('plug_tournament_games');
        $mpTbl = $db->table('plug_tournament_maps');
        $lTbl = $db->table('plug_tournament_locations');
        $uTbl = $db->table('users');

        $tournaments = $db->fetchAll("SELECT * FROM {$tTbl} ORDER BY id DESC");
        $totalT = count($tournaments);
        $openT = 0;
        $doneT = 0;
        $withGroup = 0;
        $teamT = 0;
        $soloT = 0;
        $withR16 = 0;
        $noR16 = 0;
        $vOver = 0;
        $vPlan = 0;
        $vPrint = 0;
        $vDraw = 0;

        foreach ($tournaments as $t) {
            if (!empty($t['is_finished']) || (string)$t['status'] === 'finished') {
                $doneT++;
            } else {
                $openT++;
            }
            if (!empty($t['has_group_stage'])) {
                $withGroup++;
            }
            if (!empty($t['is_team_mode'])) {
                $teamT++;
            } else {
                $soloT++;
            }
            if (!empty($t['has_round16'])) {
                $withR16++;
            } else {
                $noR16++;
            }
            $vOver  += (int)($t['views_overview'] ?? 0);
            $vPlan  += (int)($t['views_plan'] ?? 0);
            $vPrint += (int)($t['views_print'] ?? 0);
            $vDraw  += (int)($t['views_draw'] ?? 0);
        }

        $entries = $db->fetchAll("SELECT id, user_id, tournament_id, participant_name, team_players_json, views_count, mail_count, pw_reset_count FROM {$eTbl}");
        $eTotal = count($entries);
        $eReg = 0;
        $eStillReg = 0;
        $eGuest = 0;
        $inlinePlayers = 0;
        $eViews = 0;
        $eMails = 0;
        $ePwResets = 0;
        $userExists = [];
        foreach ($db->fetchAll("SELECT id FROM {$uTbl}") as $ur) {
            $userExists[(int)$ur['id']] = true;
        }
        $entryById = [];
        foreach ($entries as $en) {
            $entryById[(int)$en['id']] = $en;
            $uid = (int)($en['user_id'] ?? 0);
            if ($uid > 0) {
                $eReg++;
                if (isset($userExists[$uid])) {
                    $eStillReg++;
                }
            } else {
                $eGuest++;
            }
            $plist = self::decodeStringList((string)($en['team_players_json'] ?? ''));
            $inlinePlayers += count($plist);
            $eViews    += (int)($en['views_count'] ?? 0);
            $eMails    += (int)($en['mail_count'] ?? 0);
            $ePwResets += (int)($en['pw_reset_count'] ?? 0);
        }

        $players = $db->fetchAll("SELECT id, entry_id, user_id, nick, name, views_count, mail_count FROM {$pTbl}");
        $pTotal = count($players);
        $pReg = 0;
        $pStillReg = 0;
        $pGuest = 0;
        $pViews = 0;
        $pMails = 0;
        $playersByEntry = [];
        foreach ($players as $pl) {
            $playersByEntry[(int)$pl['entry_id']][] = $pl;
            $uid = (int)($pl['user_id'] ?? 0);
            if ($uid > 0) {
                $pReg++;
                if (isset($userExists[$uid])) {
                    $pStillReg++;
                }
            } else {
                $pGuest++;
            }
            $pViews += (int)($pl['views_count'] ?? 0);
            $pMails += (int)($pl['mail_count'] ?? 0);
        }

        $screens = (int)($db->fetchValue("SELECT COUNT(*) FROM {$mTbl} WHERE screen_file != ''") ?? 0);
        $locCnt  = (int)($db->fetchValue("SELECT COUNT(*) FROM {$lTbl}") ?? 0);
        $mapCnt  = (int)($db->fetchValue("SELECT COUNT(*) FROM {$mpTbl}") ?? 0);
        $gameCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$gTbl}") ?? 0);
        $locViews  = (int)($db->fetchValue("SELECT COALESCE(SUM(views_count),0) FROM {$lTbl}") ?? 0);
        $mapViews  = (int)($db->fetchValue("SELECT COALESCE(SUM(views_count),0) FROM {$mpTbl}") ?? 0);
        $gameViews = (int)($db->fetchValue("SELECT COALESCE(SUM(views_count),0) FROM {$gTbl}") ?? 0);

        // Gewinner-Liste (alle abgeschlossenen Turniere mit Sieger)
        $winners = [];
        foreach ($tournaments as $t) {
            $isFin = !empty($t['is_finished']) || (string)$t['status'] === 'finished';
            $wId = (int)($t['winner_entry_id'] ?? 0);
            $wName = trim((string)($t['winner_name'] ?? ''));
            if (!$isFin || ($wId <= 0 && $wName === '')) {
                continue;
            }
            if ($wName === '' && $wId > 0 && isset($entryById[$wId])) {
                $wName = (string)$entryById[$wId]['participant_name'];
            }
            $extra = empty($t['is_team_mode']) ? 'Einzelspieler' : 'Keine Angabe';
            $extraPlayerId = 0;
            if (!empty($t['is_team_mode']) && $wId > 0 && !empty($playersByEntry[$wId])) {
                $firstPl = $playersByEntry[$wId][0];
                $extra = (string)($firstPl['nick'] !== '' ? $firstPl['nick'] : $firstPl['name']);
                $extraPlayerId = (int)$firstPl['id'];
            }
            $winners[] = [
                'tournament_id'   => (int)$t['id'],
                'tournament_title'=> (string)$t['title'],
                'winner_entry_id' => $wId,
                'winner_name'     => $wName,
                'extra'           => $extra,
                'extra_player_id' => $extraPlayerId,
            ];
        }

        return [
            'total_tournaments'    => $totalT,
            'open_tournaments'     => $openT,
            'finished_tournaments' => $doneT,
            'visible_tournaments'  => $totalT,
            'with_group_stage'     => $withGroup,
            'team_tournaments'     => $teamT,
            'solo_tournaments'     => $soloT,
            'with_r16'             => $withR16,
            'without_r16'          => $noR16,
            'entries_total'        => $eTotal,
            'players_total'        => $pTotal,
            'inline_players_total' => $inlinePlayers,
            'entries_registered'   => $eReg,
            'entries_still_reg'    => $eStillReg,
            'entries_guests'       => $eGuest,
            'players_registered'   => $pReg,
            'players_still_reg'    => $pStillReg,
            'players_guests'       => $pGuest,
            'screenshots_total'    => $screens,
            'locations_count'      => $locCnt,
            'maps_count'           => $mapCnt,
            'games_count'          => $gameCnt,
            'locations_views'      => $locViews,
            'maps_views'           => $mapViews,
            'games_views'          => $gameViews,
            'views_manual'         => (int)($cfg['views_manual'] ?? 0),
            'views_pic'            => (int)($cfg['views_pic'] ?? 0),
            'views_stats'          => (int)($cfg['views_stats'] ?? 0),
            'views_ref'            => (int)($cfg['views_ref'] ?? 0),
            'views_overview'       => $vOver,
            'views_plan'           => $vPlan,
            'views_print'          => $vPrint,
            'views_draw'           => $vDraw,
            'entries_views'        => $eViews,
            'entries_mails'        => $eMails,
            'entries_pw_resets'    => $ePwResets,
            'players_views'        => $pViews,
            'players_mails'        => $pMails,
            'winners'              => $winners,
        ];
    }

    /**
     * Lädt alle Turnier-Teilnahmen eines Users für den Profil-Tab „Turniere“.
     *
     * @return list<array<string, mixed>>
     */
    public static function userTournaments(Database $db, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $eTbl = $db->table('plug_tournament_entries');
        $tTbl = $db->table('plug_tournaments');
        $gTbl = $db->table('plug_tournament_games');
        $rows = $db->fetchAll(
            "SELECT e.*, t.title AS t_title, t.game AS t_game, t.game_id AS t_game_id,
                    t.status AS t_status, t.is_finished AS t_finished, t.has_group_stage AS t_group,
                    t.has_round16 AS t_r16, t.max_participants AS t_maxp, t.winner_entry_id AS t_win_eid,
                    t.draw_done AS t_draw_done, g.name AS g_name, g.image_file AS g_img
             FROM {$eTbl} e
             INNER JOIN {$tTbl} t ON t.id = e.tournament_id
             LEFT JOIN {$gTbl} g ON g.id = t.game_id
             WHERE e.user_id = ?
             ORDER BY e.created_at ASC, t.id ASC",
            [$userId]
        );
        $out = [];
        foreach ($rows as $r) {
            $tStub = [
                'id'               => (int)$r['tournament_id'],
                'status'           => (string)$r['t_status'],
                'is_finished'      => (int)$r['t_finished'],
                'has_group_stage'  => (int)$r['t_group'],
                'has_round16'      => (int)$r['t_r16'],
                'max_participants' => (int)$r['t_maxp'],
                'winner_entry_id'  => (int)$r['t_win_eid'],
                'draw_done'        => (int)$r['t_draw_done'],
            ];
            $pct = self::computeProgressPercent($db, $tStub);
            $ach = self::entryAchievement($r, $tStub);
            $out[] = [
                'tournament_id' => (int)$r['tournament_id'],
                'entry_id'      => (int)$r['id'],
                'title'         => (string)$r['t_title'],
                'game_name'     => (string)($r['g_name'] ?: $r['t_game']),
                'game_img'      => (string)($r['g_img'] ?? ''),
                'applied_at'    => (int)$r['created_at'],
                'progress_pct'  => $pct,
                'achievement'   => $ach['label'],
                'badge'         => $ach['badge'],
            ];
        }
        return $out;
    }

    // =========================================================================
    // IP-SPERRE / FEHLVERSUCHE (24 h nach 3 Fehlversuchen)
    // =========================================================================

    public static function cleanupExpiredLocks(Database $db): void
    {
        $cutoff = time() - 86400;
        $db->pdo()->prepare('DELETE FROM ' . $db->table('plug_tournament_locks') . ' WHERE locked_at < ?')->execute([$cutoff]);
    }

    public static function isIpLocked(Database $db, string $ip): bool
    {
        self::cleanupExpiredLocks($db);
        $cnt = (int)($db->fetchValue(
            'SELECT COALESCE(SUM(attempts),0) FROM ' . $db->table('plug_tournament_locks') . ' WHERE ip_address = ?',
            [$ip]
        ) ?? 0);
        return $cnt >= 3;
    }

    public static function recordFailedLogin(Database $db, int $entryId, string $ip, int $userId, string $ua, string $url): void
    {
        self::cleanupExpiredLocks($db);
        $tbl = $db->table('plug_tournament_locks');
        $row = $db->fetchOne("SELECT id, attempts FROM {$tbl} WHERE ip_address = ? AND entry_id = ? LIMIT 1", [$ip, $entryId]);
        if ($row !== null) {
            $db->update('plug_tournament_locks', [
                'attempts'    => (int)$row['attempts'] + 1,
                'locked_at'   => time(),
                'user_agent'  => mb_substr($ua, 0, 250),
                'request_url' => mb_substr($url, 0, 250),
            ], ['id' => (int)$row['id']]);
        } else {
            $db->insert('plug_tournament_locks', [
                'entry_id'    => $entryId,
                'ip_address'  => $ip,
                'user_id'     => $userId,
                'attempts'    => 1,
                'user_agent'  => mb_substr($ua, 0, 250),
                'request_url' => mb_substr($url, 0, 250),
                'locked_at'   => time(),
            ]);
        }
    }

    // =========================================================================
    // HILFSFUNKTIONEN
    // =========================================================================

    /** @return array<int, int> */
    public static function decodeIntMap(string $json): array
    {
        if ($json === '') {
            return [];
        }
        $dec = json_decode($json, true);
        if (!is_array($dec)) {
            return [];
        }
        $out = [];
        foreach ($dec as $k => $v) {
            $out[(int)$k] = (int)$v;
        }
        return $out;
    }

    /** @return list<string> */
    public static function decodeStringList(string $json): array
    {
        if ($json === '') {
            return [];
        }
        $dec = json_decode($json, true);
        if (!is_array($dec)) {
            return [];
        }
        $out = [];
        foreach ($dec as $v) {
            $s = trim((string)$v);
            if ($s !== '') {
                $out[] = $s;
            }
        }
        return $out;
    }

    /** @return array<int, string> */
    public static function decodeCustomValues(string $json): array
    {
        if ($json === '') {
            return [];
        }
        $dec = json_decode($json, true);
        if (!is_array($dec)) {
            return [];
        }
        $out = [];
        foreach ($dec as $k => $v) {
            $out[(int)$k] = (string)$v;
        }
        return $out;
    }

    public static function computeAge(string $birthday): int
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($birthday), $m)) {
            return 0;
        }
        $y = (int)$m[1];
        $mo = (int)$m[2];
        $d = (int)$m[3];
        if ($y < 1900 || $mo < 1 || $mo > 12 || $d < 1 || $d > 31) {
            return 0;
        }
        $age = (int)date('Y') - $y;
        if (((int)date('n') < $mo) || ((int)date('n') === $mo && (int)date('j') < $d)) {
            $age--;
        }
        return max(0, $age);
    }

    public static function formatBirthdayDe(string $birthday): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($birthday), $m)) {
            return 'Keine Angabe';
        }
        $months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
        $mo = $months[(int)$m[2]] ?? $m[2];
        $age = self::computeAge($birthday);
        return (int)$m[3] . '.' . $mo . '.' . $m[1] . ($age > 0 ? ' (' . $age . ')' : '');
    }

    public static function formatShortDateTime(int $ts): string
    {
        if ($ts <= 0) {
            return 'Keine Angabe';
        }
        $days = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
        return ($days[(int)date('w', $ts)] ?? '') . ' ' . date('d.m.Y H:i', $ts);
    }

    /** @return array<int, array<string, mixed>> */
    public static function loadGamesMap(Database $db): array
    {
        $out = [];
        foreach ($db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_games') . ' ORDER BY sorting ASC, id ASC') as $r) {
            $out[(int)$r['id']] = $r;
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public static function loadMapsMap(Database $db): array
    {
        $out = [];
        foreach ($db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_maps') . ' ORDER BY sorting ASC, id ASC') as $r) {
            $out[(int)$r['id']] = $r;
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public static function loadLocationsMap(Database $db): array
    {
        $out = [];
        foreach ($db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_locations') . ' ORDER BY sorting ASC, id ASC') as $r) {
            $out[(int)$r['id']] = $r;
        }
        return $out;
    }

    /** @return list<array<string, mixed>> */
    public static function loadActiveFields(Database $db): array
    {
        return $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_fields') . ' WHERE is_active = 1 ORDER BY sorting ASC, id ASC');
    }
}
