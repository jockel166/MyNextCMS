<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Calendar;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Zentrale Geschäftslogik für das AddOn „Event- & Terminkalender 2.0“ (100 % Clean-Room, 0 Core-Patches).
 */
final class CalendarService
{
    public const string TABLE_EVENTS = 'plug_calendar_events';
    public const string TABLE_RSVPS = 'plug_calendar_rsvps';
    public const string CONFIG_GROUP = 'plugin_calendar';
    public const string CONFIG_KEY = 'plug_calendar_config';

    /** @var array<int, bool> */
    private static array $schemaEnsured = [];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_calendar')) {
            return;
        }
        $oid = spl_object_id($db);
        if (!empty(self::$schemaEnsured[$oid])) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_calendar_events` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ev_day INTEGER NOT NULL DEFAULT 1,
                ev_month INTEGER NOT NULL DEFAULT 1,
                ev_year INTEGER NOT NULL DEFAULT 2026,
                title TEXT NOT NULL DEFAULT '',
                location TEXT NOT NULL DEFAULT '',
                time_text TEXT NOT NULL DEFAULT '',
                repeat_type TEXT NOT NULL DEFAULT 'e',
                repeat_key INTEGER NOT NULL DEFAULT 0,
                ext_link TEXT NOT NULL DEFAULT '',
                author_id INTEGER NOT NULL DEFAULT 0,
                rsvp_enabled INTEGER NOT NULL DEFAULT 0,
                is_important INTEGER NOT NULL DEFAULT 0,
                is_pending INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0,
                edit_count INTEGER NOT NULL DEFAULT 0,
                edit_user_id INTEGER NOT NULL DEFAULT 0,
                edited_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_calendar_rsvps` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_id INTEGER NOT NULL DEFAULT 0,
                occ_day INTEGER NOT NULL DEFAULT 1,
                occ_month INTEGER NOT NULL DEFAULT 1,
                occ_year INTEGER NOT NULL DEFAULT 2026,
                user_id INTEGER NOT NULL DEFAULT 0,
                user_nick TEXT NOT NULL DEFAULT '',
                status INTEGER NOT NULL DEFAULT 1,
                note TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0,
                is_deleted INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}events` (
                id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, description TEXT NULL,
                location TEXT NOT NULL DEFAULT '', starts_at INTEGER NOT NULL, ends_at INTEGER NOT NULL DEFAULT 0,
                category TEXT NOT NULL DEFAULT 'Community', min_role TEXT NOT NULL DEFAULT 'guest',
                author_id INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}event_rsvps` (
                id INTEGER PRIMARY KEY AUTOINCREMENT, event_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT 'yes', note TEXT NOT NULL DEFAULT '', updated_at INTEGER NOT NULL DEFAULT 0,
                UNIQUE (event_id, user_id)
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_calendar_events` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `ev_day` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `ev_month` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `ev_year` SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
                `title` VARCHAR(250) NOT NULL DEFAULT '',
                `location` VARCHAR(100) NOT NULL DEFAULT '',
                `time_text` VARCHAR(40) NOT NULL DEFAULT '',
                `repeat_type` CHAR(1) NOT NULL DEFAULT 'e',
                `repeat_key` SMALLINT NOT NULL DEFAULT 0,
                `ext_link` VARCHAR(255) NOT NULL DEFAULT '',
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `rsvp_enabled` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_important` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_pending` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `edited_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_pending_date` (`is_pending`, `ev_year`, `ev_month`, `ev_day`),
                KEY `idx_repeat` (`repeat_type`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_calendar_rsvps` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `occ_day` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `occ_month` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `occ_year` SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_nick` VARCHAR(80) NOT NULL DEFAULT '',
                `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `note` VARCHAR(400) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_deleted` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_event_occ` (`event_id`, `occ_year`, `occ_month`, `occ_day`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}events` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `title` VARCHAR(180) NOT NULL, `description` TEXT NULL,
                `location` VARCHAR(160) NOT NULL DEFAULT '', `starts_at` INT UNSIGNED NOT NULL, `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `category` VARCHAR(48) NOT NULL DEFAULT 'Community', `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0, `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`), KEY `idx_starts_at` (`starts_at`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}event_rsvps` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `event_id` INT UNSIGNED NOT NULL, `user_id` INT UNSIGNED NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'yes', `note` VARCHAR(160) NOT NULL DEFAULT '', `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`), UNIQUE KEY `uniq_event_user` (`event_id`, `user_id`)
            ) {$eng};");
        }

        self::$schemaEnsured[$oid] = true;
        $db->markSchemaChecked('plug_calendar');
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'min_role_view'    => 'guest',
            'min_role_create'  => 'member',
            'min_role_edit'    => 'mod',
            'min_role_delete'  => 'admin',
            'min_role_rsvp'    => 'user',
            'show_author'      => 1,
            'require_approval' => 0,
            'notify_pm_ids'    => '',
            'show_wars'        => 1,
            'show_tournaments' => 1,
            'max_per_page'     => 25,
            'guest_captcha'    => 1,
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

    public static function hasRole(App $app, string $minRole): bool
    {
        $r = strtolower(trim($minRole));
        if ($r === '' || $r === 'guest') {
            return true;
        }
        return $app->auth()->hasMinRole($r);
    }

    public static function monthName(int $m): string
    {
        static $names = [
            1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
            5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
        ];
        return $names[$m] ?? '';
    }

    public static function weekdayName(int $w): string
    {
        static $days = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
        return $days[$w % 7] ?? '';
    }

    public static function repeatLabel(string $rep): string
    {
        return match (strtolower(trim($rep))) {
            'w' => 'Wöchentlich',
            'm' => 'Monatlich',
            'j' => 'Jährlich',
            default => 'Einmalig',
        };
    }

    public static function dotHtml(string $color, string $title): string
    {
        return '<span class="mnc-cal-dot" title="' . Security::escape($title) . '" style="background:' . $color . ';"></span>';
    }

    /** @return list<int> */
    public static function parseIdList(string $raw): array
    {
        $ids = [];
        foreach (preg_split('/[\r\n,;]+/', $raw) ?: [] as $tok) {
            $id = (int)trim((string)$tok);
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /** @param array<string, mixed> $cfg */
    public static function notifyAdmins(App $app, array $cfg, string $title, string $body): void
    {
        $ids = self::parseIdList((string)($cfg['notify_pm_ids'] ?? ''));
        if ($ids === []) {
            return;
        }
        $senderId = $app->auth()->id();
        if ($senderId <= 0) {
            $senderId = (int)($app->db()->fetchValue('SELECT id FROM ' . $app->db()->table('users') . ' WHERE is_main_admin = 1 ORDER BY id ASC LIMIT 1') ?? 0);
        }
        if ($senderId <= 0) {
            return;
        }
        foreach ($ids as $rid) {
            if ($rid <= 0 || $rid === $senderId) {
                continue;
            }
            try {
                $app->pm()->send($senderId, $rid, $title, $body);
            } catch (\Throwable) {
                // Ignorieren
            }
        }
    }

    /**
     * Lädt alle aktiven Termine für einen Monat (inkl. wiederkehrender).
     *
     * @return list<array<string, mixed>>
     */
    public static function eventsForMonth(Database $db, int $month, int $year): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::TABLE_EVENTS);
        return $db->fetchAll(
            "SELECT * FROM {$tbl}
             WHERE is_pending = 0
               AND (
                 (repeat_type = 'e' AND ev_month = ? AND ev_year = ?)
                 OR (repeat_type = 'j' AND ev_month = ?)
                 OR (repeat_type IN ('w', 'm') AND (ev_year = ? OR ev_year = 0))
               )
             ORDER BY ev_day ASC, id ASC",
            [$month, $year, $month, $year]
        );
    }

    /**
     * Lädt alle aktiven Termine für einen konkreten Tag (inkl. w/m/j-Wiederholungen).
     *
     * @return list<array<string, mixed>>
     */
    public static function eventsForDay(Database $db, int $day, int $month, int $year): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::TABLE_EVENTS);
        $ts = mktime(0, 0, 0, $month, $day, $year) ?: time();
        $dow1 = (int)date('N', $ts) - 1; // 0=Mo..6=So
        return $db->fetchAll(
            "SELECT * FROM {$tbl}
             WHERE is_pending = 0
               AND (
                 (repeat_type = 'e' AND ev_day = ? AND ev_month = ? AND ev_year = ?)
                 OR (repeat_type = 'j' AND ev_day = ? AND ev_month = ?)
                 OR (repeat_type = 'w' AND repeat_key = ? AND (ev_year = ? OR ev_year = 0))
                 OR (repeat_type = 'm' AND repeat_key = ? AND (ev_year = ? OR ev_year = 0))
               )
             ORDER BY is_important DESC, id DESC",
            [$day, $month, $year, $day, $month, $dow1, $year, $day, $year]
        );
    }

    /**
     * Lädt alle aktiven Mitglieder-Geburtstage für einen Monat (gruppiert nach Tag 1..31).
     *
     * @return array<int, list<array{id: int, username: string, role_slug: string, is_main_admin: int, bd_year: int}>>
     */
    public static function birthdaysForMonth(Database $db, int $month): array
    {
        $uTbl = $db->table('users');
        $rows = $db->fetchAll(
            "SELECT id, username, role_slug, is_main_admin, birthday
             FROM {$uTbl}
             WHERE status = 1 AND role_slug != 'banned' AND birthday IS NOT NULL AND birthday != ''
             ORDER BY username ASC"
        );
        $byDay = [];
        foreach ($rows as $r) {
            $bd = trim((string)($r['birthday'] ?? ''));
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $bd, $m)) {
                continue;
            }
            $bm = (int)$m[2];
            $bdDay = (int)$m[3];
            $by = (int)$m[1];
            if ($bm === $month && $bdDay >= 1 && $bdDay <= 31) {
                $byDay[$bdDay][] = [
                    'id'            => (int)$r['id'],
                    'username'      => (string)$r['username'],
                    'role_slug'     => (string)$r['role_slug'],
                    'is_main_admin' => !empty($r['is_main_admin']) ? 1 : 0,
                    'bd_year'       => $by,
                ];
            }
        }
        ksort($byDay);
        return $byDay;
    }

    /**
     * Optionale Clanwar-Integration (liest mnc_plug_wars, falls Plugin installiert & aktiv).
     *
     * @return list<array<string, mixed>>
     */
    public static function warsInRange(Database $db, array $cfg, int $startTs, int $endTs): array
    {
        if ((int)($cfg['show_wars'] ?? 1) !== 1) {
            return [];
        }
        try {
            $tbl = $db->table('plug_wars');
            return $db->fetchAll(
                "SELECT id, squad_name, opponent, game, match_type, match_at, score_us, score_them, status
                 FROM {$tbl}
                 WHERE match_at BETWEEN ? AND ?
                 ORDER BY match_at ASC",
                [$startTs, $endTs]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Optionale Turnier-Integration (liest mnc_plug_tournaments, falls Plugin installiert & aktiv).
     *
     * @return list<array<string, mixed>>
     */
    public static function tournamentsInRange(Database $db, array $cfg, int $startTs, int $endTs): array
    {
        if ((int)($cfg['show_tournaments'] ?? 1) !== 1) {
            return [];
        }
        try {
            $tbl = $db->table('plug_tournaments');
            return $db->fetchAll(
                "SELECT id, title, game, status, created_at
                 FROM {$tbl}
                 WHERE created_at BETWEEN ? AND ?
                 ORDER BY created_at ASC",
                [$startTs, $endTs]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Berechnet sauberen `repeat_key` für wöchentliche/monatliche Termine.
     */
    public static function calcRepeatKey(string $rep, int $day, int $month, int $year): int
    {
        $ts = mktime(0, 0, 0, $month, $day, $year) ?: time();
        return match ($rep) {
            'w' => (int)date('N', $ts) - 1, // 0=Mo..6=So
            'm' => $day,
            default => 0,
        };
    }
}
