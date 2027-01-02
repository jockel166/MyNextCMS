<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanSquads;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Zentrale Daten-, Konfigurations-, Upload- & Grafik-Schicht
 * für das 1:1 Clean-Room-Plugin „clan-squads“ (Memberliste & Squads 2.0).
 */
final class SquadService
{
    public const string CONFIG_KEY = 'plugin_clan_squads_config';

    /** @var array<string, int> */
    private const array ROLE_RANK = [
        'guest' => 0,
        'user' => 1,
        'member' => 2,
        'moderator' => 3,
        'mod' => 3,
        'admin' => 4,
        'mainadmin' => 5,
    ];

    /** @var array<string, string> */
    public const array ROLE_LABELS = [
        'guest' => 'Gäste (alle Besucher)',
        'user' => 'Registrierte Benutzer',
        'member' => 'Mitglied (Clan-Member)',
        'moderator' => 'Moderator',
        'admin' => 'Administrator',
    ];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_clan_squads')) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squads` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                game TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                banner_file TEXT NOT NULL DEFAULT '',
                banner_width INTEGER NOT NULL DEFAULT 856,
                banner_height INTEGER NOT NULL DEFAULT 60,
                is_collapsible INTEGER NOT NULL DEFAULT 0,
                back_link INTEGER NOT NULL DEFAULT 0,
                use_bg INTEGER NOT NULL DEFAULT 1,
                bg_repeat TEXT NOT NULL DEFAULT 'no-repeat',
                sorting INTEGER NOT NULL DEFAULT 10,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_members` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                squad_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                position TEXT NOT NULL DEFAULT 'Member',
                status_text TEXT NOT NULL DEFAULT 'Aktiv',
                rank_id INTEGER NOT NULL DEFAULT 0,
                sorting INTEGER NOT NULL DEFAULT 10,
                UNIQUE(squad_id, user_id)
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_games` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                icon_file TEXT NOT NULL DEFAULT '',
                icon_width INTEGER NOT NULL DEFAULT 60,
                icon_height INTEGER NOT NULL DEFAULT 60,
                sorting INTEGER NOT NULL DEFAULT 10,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_ranks` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                alt_text TEXT NOT NULL DEFAULT '',
                icon_file TEXT NOT NULL DEFAULT '',
                icon_width INTEGER NOT NULL DEFAULT 40,
                icon_height INTEGER NOT NULL DEFAULT 24,
                sorting INTEGER NOT NULL DEFAULT 10,
                is_active INTEGER NOT NULL DEFAULT 1
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_user_games` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                game_id INTEGER NOT NULL,
                UNIQUE(user_id, game_id)
            )");

            self::ensureSqliteColumns($db, 'plug_squads', [
                'banner_file' => "TEXT NOT NULL DEFAULT ''",
                'banner_width' => 'INTEGER NOT NULL DEFAULT 856',
                'banner_height' => 'INTEGER NOT NULL DEFAULT 60',
                'is_collapsible' => 'INTEGER NOT NULL DEFAULT 0',
                'back_link' => 'INTEGER NOT NULL DEFAULT 0',
                'use_bg' => 'INTEGER NOT NULL DEFAULT 1',
                'bg_repeat' => "TEXT NOT NULL DEFAULT 'no-repeat'",
            ]);
            self::ensureSqliteColumns($db, 'plug_squad_members', [
                'rank_id' => 'INTEGER NOT NULL DEFAULT 0',
            ]);
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squads` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL,
                `game` VARCHAR(80) NOT NULL DEFAULT '',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `banner_file` VARCHAR(180) NOT NULL DEFAULT '',
                `banner_width` SMALLINT UNSIGNED NOT NULL DEFAULT 856,
                `banner_height` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `is_collapsible` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `back_link` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `use_bg` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `bg_repeat` VARCHAR(24) NOT NULL DEFAULT 'no-repeat',
                `sorting` INT NOT NULL DEFAULT 10,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_members` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `squad_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `position` VARCHAR(80) NOT NULL DEFAULT 'Member',
                `status_text` VARCHAR(48) NOT NULL DEFAULT 'Aktiv',
                `rank_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT NOT NULL DEFAULT 10,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_squad_user` (`squad_id`, `user_id`),
                KEY `idx_user` (`user_id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_games` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `description` VARCHAR(160) NOT NULL DEFAULT '',
                `icon_file` VARCHAR(180) NOT NULL DEFAULT '',
                `icon_width` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `icon_height` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `sorting` INT NOT NULL DEFAULT 10,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_ranks` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(80) NOT NULL,
                `alt_text` VARCHAR(120) NOT NULL DEFAULT '',
                `icon_file` VARCHAR(180) NOT NULL DEFAULT '',
                `icon_width` SMALLINT UNSIGNED NOT NULL DEFAULT 40,
                `icon_height` SMALLINT UNSIGNED NOT NULL DEFAULT 24,
                `sorting` INT NOT NULL DEFAULT 10,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_squad_user_games` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `game_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_user_game` (`user_id`, `game_id`),
                KEY `idx_game` (`game_id`)
            ) {$eng};");

            self::ensureMysqlColumns($db, 'plug_squads', [
                'banner_file' => "VARCHAR(180) NOT NULL DEFAULT ''",
                'banner_width' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 856',
                'banner_height' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 60',
                'is_collapsible' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'back_link' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'use_bg' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'bg_repeat' => "VARCHAR(24) NOT NULL DEFAULT 'no-repeat'",
            ]);
            self::ensureMysqlColumns($db, 'plug_squad_members', [
                'rank_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            ]);
        }
        $db->markSchemaChecked('plug_clan_squads');
    }

    /** @param array<string, string> $columns */
    private static function ensureSqliteColumns(Database $db, string $table, array $columns): void
    {
        $existing = [];
        foreach ($db->fetchAll('PRAGMA table_info(' . $db->table($table) . ')') as $r) {
            $existing[(string)($r['name'] ?? '')] = true;
        }
        foreach ($columns as $col => $def) {
            if (!isset($existing[$col])) {
                $db->pdo()->exec('ALTER TABLE ' . $db->table($table) . ' ADD COLUMN `' . $col . '` ' . $def);
            }
        }
    }

    /** @param array<string, string> $columns */
    private static function ensureMysqlColumns(Database $db, string $table, array $columns): void
    {
        $existing = [];
        foreach ($db->fetchAll('SHOW COLUMNS FROM ' . $db->table($table)) as $r) {
            $existing[(string)($r['Field'] ?? '')] = true;
        }
        foreach ($columns as $col => $def) {
            if (!isset($existing[$col])) {
                $db->pdo()->exec('ALTER TABLE ' . $db->table($table) . ' ADD COLUMN `' . $col . '` ' . $def);
            }
        }
    }

    /**
     * @return array{
     *   enabled: bool,
     *   allow_profile_edit: bool,
     *   ask_on_register: bool,
     *   collapsible_enabled: bool,
     *   show_legend: bool,
     *   show_ranks: bool,
     *   show_stats: bool,
     *   clan_tag: string,
     *   games_path: string,
     *   icon_width: int,
     *   icon_height: int,
     *   ranks_path: string,
     *   min_role: string
     * }
     */
    public static function getConfig(Config $config): array
    {
        $raw = $config->get(self::CONFIG_KEY, []);
        if (is_string($raw)) {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }
        $minRole = strtolower(trim((string)($raw['min_role'] ?? 'guest')));
        if (!isset(self::ROLE_LABELS[$minRole])) {
            $minRole = 'guest';
        }
        $iw = (int)($raw['icon_width'] ?? 40);
        $ih = (int)($raw['icon_height'] ?? 40);

        return [
            'enabled' => !array_key_exists('enabled', $raw) || !empty($raw['enabled']),
            'allow_profile_edit' => !array_key_exists('allow_profile_edit', $raw) || !empty($raw['allow_profile_edit']),
            'ask_on_register' => !array_key_exists('ask_on_register', $raw) || !empty($raw['ask_on_register']),
            'collapsible_enabled' => !array_key_exists('collapsible_enabled', $raw) || !empty($raw['collapsible_enabled']),
            'show_legend' => !array_key_exists('show_legend', $raw) || !empty($raw['show_legend']),
            'show_ranks' => !array_key_exists('show_ranks', $raw) || !empty($raw['show_ranks']),
            'show_stats' => !array_key_exists('show_stats', $raw) || !empty($raw['show_stats']),
            'clan_tag' => trim((string)($raw['clan_tag'] ?? '')),
            'games_path' => self::normalizeRelDir((string)($raw['games_path'] ?? 'uploads/squads/'), 'uploads/squads/'),
            'icon_width' => max(16, min(200, $iw > 0 ? $iw : 40)),
            'icon_height' => max(16, min(200, $ih > 0 ? $ih : 40)),
            'ranks_path' => self::normalizeRelDir((string)($raw['ranks_path'] ?? 'uploads/squads/ranks/'), 'uploads/squads/ranks/'),
            'min_role' => $minRole,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $minRole = strtolower(trim((string)($data['min_role'] ?? 'guest')));
        if (!isset(self::ROLE_LABELS[$minRole])) {
            $minRole = 'guest';
        }
        $clean = [
            'enabled' => !empty($data['enabled']),
            'allow_profile_edit' => !empty($data['allow_profile_edit']),
            'ask_on_register' => !empty($data['ask_on_register']),
            'collapsible_enabled' => !empty($data['collapsible_enabled']),
            'show_legend' => !empty($data['show_legend']),
            'show_ranks' => !empty($data['show_ranks']),
            'show_stats' => !empty($data['show_stats']),
            'clan_tag' => mb_substr(trim((string)($data['clan_tag'] ?? '')), 0, 60),
            'games_path' => self::normalizeRelDir((string)($data['games_path'] ?? 'uploads/squads/'), 'uploads/squads/'),
            'icon_width' => max(16, min(200, (int)($data['icon_width'] ?? 40))),
            'icon_height' => max(16, min(200, (int)($data['icon_height'] ?? 40))),
            'ranks_path' => self::normalizeRelDir((string)($data['ranks_path'] ?? 'uploads/squads/ranks/'), 'uploads/squads/ranks/'),
            'min_role' => $minRole,
        ];
        $config->save($db, self::CONFIG_KEY, $clean, 'plugin_clan_squads');
    }

    public static function canView(App $app, string $minRole): bool
    {
        $need = self::ROLE_RANK[strtolower(trim($minRole))] ?? 0;
        if ($need <= 0) {
            return true;
        }
        $user = $app->auth()->user();
        if (!is_array($user)) {
            return false;
        }
        if (!empty($user['is_main_admin'])) {
            return true;
        }
        $have = self::ROLE_RANK[strtolower((string)($user['role_slug'] ?? 'user'))] ?? 1;
        return $have >= $need;
    }

    public static function normalizeRelDir(string $dir, string $fallback): string
    {
        $d = trim(str_replace('\\', '/', $dir));
        $d = ltrim($d, '/');
        if ($d === '' || str_contains($d, '..') || preg_match('/^[a-z0-9_\-\/]+$/i', $d) !== 1) {
            return $fallback;
        }
        return rtrim($d, '/') . '/';
    }

    public static function isSafeFilename(string $name): bool
    {
        $n = trim($name);
        if ($n === '' || str_contains($n, '/') || str_contains($n, '\\') || str_contains($n, '..')) {
            return false;
        }
        return preg_match('/^[a-z0-9._\-\(\) ]+\.(gif|png|jpg|jpeg|webp)$/i', $n) === 1;
    }

    /**
     * Lädt alle Memberliste-Daten in 5 Bulk-Queries (0 N+1-Queries).
     *
     * @return array{
     *   squads: list<array<string, mixed>>,
     *   membersBySquad: array<int, list<array<string, mixed>>>,
     *   games: array<int, array<string, mixed>>,
     *   ranks: array<int, array<string, mixed>>,
     *   userGames: array<int, list<int>>,
     *   uniqueUserIds: list<int>,
     *   memberUsers: array<int, array<string, mixed>>
     * }
     */
    public static function loadRoster(Database $db, bool $onlyActive = true): array
    {
        $wSq = $onlyActive ? ' WHERE is_active = 1' : '';
        $squads = $db->fetchAll('SELECT * FROM ' . $db->table('plug_squads') . $wSq . ' ORDER BY sorting ASC, id ASC');

        $games = [];
        foreach ($db->fetchAll('SELECT * FROM ' . $db->table('plug_squad_games') . $wSq . ' ORDER BY sorting ASC, id ASC') as $g) {
            $games[(int)$g['id']] = $g;
        }

        $ranks = [];
        foreach ($db->fetchAll('SELECT * FROM ' . $db->table('plug_squad_ranks') . $wSq . ' ORDER BY sorting ASC, id ASC') as $r) {
            $ranks[(int)$r['id']] = $r;
        }

        $sm = $db->table('plug_squad_members');
        $u = $db->table('users');
        $rows = $db->fetchAll(
            "SELECT m.*, u.username, u.role_slug, u.is_main_admin, u.avatar_path, u.country_code,
                    u.region, u.email, u.email_visible, u.pm_allow, u.discord, u.messenger,
                    u.whatsapp, u.steam_id, u.status AS user_status
             FROM {$sm} m
             INNER JOIN {$u} u ON u.id = m.user_id
             WHERE u.status IN (0, 1)
             ORDER BY m.squad_id ASC, m.sorting ASC, u.username ASC"
        );

        $bySquad = [];
        $memberUsers = [];
        foreach ($rows as $row) {
            $sid = (int)$row['squad_id'];
            $uid = (int)$row['user_id'];
            $bySquad[$sid][] = $row;
            if (!isset($memberUsers[$uid])) {
                $memberUsers[$uid] = $row;
            }
        }

        $userGames = [];
        foreach ($db->fetchAll('SELECT user_id, game_id FROM ' . $db->table('plug_squad_user_games') . ' ORDER BY game_id ASC') as $ug) {
            $uid = (int)$ug['user_id'];
            $gid = (int)$ug['game_id'];
            if (isset($games[$gid])) {
                $userGames[$uid][] = $gid;
            }
        }

        return [
            'squads' => $squads,
            'membersBySquad' => $bySquad,
            'games' => $games,
            'ranks' => $ranks,
            'userGames' => $userGames,
            'uniqueUserIds' => array_keys($memberUsers),
            'memberUsers' => $memberUsers,
        ];
    }

    /**
     * Erzeugt den Squad-Banner (echtes hochgeladenes Banner aus `uploads/squads/banners/` oder Clean-Room-Gradient-Banner).
     *
     * @param array<string, mixed> $sq
     */
    public static function renderSquadBanner(array $sq, int $memberCount, bool $collapsible, string $urlPrefix = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $name = (string)($sq['name'] ?? 'Squad');
        $file = trim((string)($sq['banner_file'] ?? ''));
        $imgSrc = self::findUploadedImage($file, ['banners', ''], $urlPrefix);

        $countPill = '<span class="mnc-sq-cnt">' . $memberCount . '</span>';
        $chev = $collapsible ? '<span class="mnc-sq-chev" aria-hidden="true">&#9662;</span>' : '';

        if ($imgSrc !== '') {
            return '<div class="mnc-sq-banner is-img">'
                . '<img src="' . $e($imgSrc) . '" alt="' . $e($name) . '">'
                . '<span class="mnc-sq-overlay-l">' . $countPill . '</span>'
                . ($chev !== '' ? '<span class="mnc-sq-overlay-r">' . $chev . '</span>' : '')
                . '</div>';
        }

        return '<div class="mnc-sq-banner is-fallback">'
            . '<div class="mnc-sq-fb-l">' . $countPill . '<span class="mnc-sq-fb-title">' . $e($name) . '</span></div>'
            . '<div class="mnc-sq-fb-r">'
            . ((string)($sq['game'] ?? '') !== '' ? '<span class="mnc-sq-fb-game">' . $e($sq['game']) . '</span>' : '')
            . $chev
            . '</div></div>';
    }

    /**
     * Erzeugt das Spiel-Icon (echte Boxart aus `uploads/squads/games/` oder Clean-Room-Badge).
     *
     * @param array<string, mixed> $game
     */
    public static function renderGameIcon(array $game, int $height = 36, string $urlPrefix = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $name = (string)($game['name'] ?? '');
        $desc = (string)($game['description'] ?: $name);
        $file = trim((string)($game['icon_file'] ?? ''));
        $imgSrc = self::findUploadedImage($file, ['games', ''], $urlPrefix);

        if ($imgSrc !== '') {
            return '<img class="mnc-sq-game-img" src="' . $e($imgSrc) . '" alt="' . $e($name) . '" title="' . $e($desc) . '" style="height:' . $height . 'px;width:auto;">';
        }
        return '<span class="mnc-sq-game-pill" title="' . $e($desc) . '">' . $e($name) . '</span>';
    }

    /**
     * Erzeugt das Dienstgrad-Abzeichen (echte Grafik aus `uploads/squads/ranks/` oder Clean-Room-SVG-Insignie).
     *
     * @param array<string, mixed> $rank
     */
    public static function renderRankInsignia(array $rank, string $urlPrefix = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $title = (string)($rank['title'] ?? '');
        $file = trim((string)($rank['icon_file'] ?? ''));
        $imgSrc = self::findUploadedImage($file, ['ranks', ''], $urlPrefix);

        if ($imgSrc !== '') {
            return '<span class="mnc-sq-dg-wrap" title="' . $e($title) . '"><img src="' . $e($imgSrc) . '" alt="' . $e($title) . '" loading="lazy"></span>';
        }

        // Clean-Room SVG-Rangabzeichen (Sterne/Winkel anhand Sortierung)
        $sort = max(1, (int)($rank['sorting'] ?? 1));
        $bars = $sort >= 30 ? '★★★★' : ($sort >= 25 ? '★★★' : ($sort >= 19 ? '»' : ($sort >= 10 ? '///' : ($sort >= 7 ? '//' : ($sort >= 4 ? '/' : '—')))));
        return '<span class="mnc-sq-dg-wrap is-svg" title="' . $e($title) . '">' . $e($bars) . '</span>';
    }

    /**
     * Sucht eine hochgeladene Datei sicher unter `uploads/squads/<subDir>/<file>`.
     *
     * @param list<string> $subDirs
     */
    public static function findUploadedImage(string $filename, array $subDirs, string $urlPrefix = ''): string
    {
        if (!self::isSafeFilename($filename) || !defined('MNC_UPLOADS')) {
            return '';
        }
        $baseFs = rtrim((string)MNC_UPLOADS, '/\\') . DIRECTORY_SEPARATOR . 'squads';
        foreach ($subDirs as $sub) {
            $dirFs = $sub !== '' ? ($baseFs . DIRECTORY_SEPARATOR . $sub) : $baseFs;
            if (is_file($dirFs . DIRECTORY_SEPARATOR . $filename)) {
                $rel = ($sub !== '' ? ($sub . '/') : '') . rawurlencode($filename);
                return $urlPrefix . 'uploads/squads/' . $rel;
            }
        }
        return '';
    }

    /**
     * Listet vorhandene hochgeladene Grafiken eines Unterordners für ACP-Dropdowns.
     *
     * @return list<string>
     */
    public static function listUploadedImages(string $subDir): array
    {
        if (!defined('MNC_UPLOADS')) {
            return [];
        }
        $dirFs = rtrim((string)MNC_UPLOADS, '/\\') . DIRECTORY_SEPARATOR . 'squads'
            . ($subDir !== '' ? (DIRECTORY_SEPARATOR . $subDir) : '');
        if (!is_dir($dirFs)) {
            return [];
        }
        $out = [];
        foreach (scandir($dirFs) ?: [] as $fn) {
            if (self::isSafeFilename($fn)) {
                $out[] = $fn;
            }
        }
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);
        return $out;
    }

    /**
     * Lädt eine Squad-, Spiel- oder Dienstgrad-Grafik sicher hoch (max. 2 MB, GIF/PNG/JPG/WebP).
     *
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, filename: string, width: int, height: int, error: string}
     */
    public static function handleImageUpload(?array $file, string $subDir, string $prefix = ''): array
    {
        if ($file === null || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => '', 'width' => 0, 'height' => 0, 'error' => ''];
        }
        if ((int)($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'filename' => '', 'width' => 0, 'height' => 0, 'error' => 'Upload fehlgeschlagen.'];
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $orig = basename((string)($file['name'] ?? ''));
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $size = (int)($file['size'] ?? 0);
        if (!in_array($ext, ['gif', 'png', 'jpg', 'jpeg', 'webp'], true) || $size <= 0 || $size > 2 * 1024 * 1024 || !is_file($tmp)) {
            return ['ok' => false, 'filename' => '', 'width' => 0, 'height' => 0, 'error' => 'Nur GIF/PNG/JPG/WebP bis 2 MB erlaubt.'];
        }
        $info = @getimagesize($tmp);
        if (!is_array($info)) {
            return ['ok' => false, 'filename' => '', 'width' => 0, 'height' => 0, 'error' => 'Ungültige Bilddatei.'];
        }
        if (!defined('MNC_UPLOADS')) {
            return ['ok' => false, 'filename' => '', 'width' => 0, 'height' => 0, 'error' => 'Upload-Verzeichnis nicht verfügbar.'];
        }
        $stem = trim((string)preg_replace('/[^a-zA-Z0-9._\-]/', '_', pathinfo($orig, PATHINFO_FILENAME)), '_');
        if ($stem === '') {
            $stem = 'img_' . time();
        }
        $safe = ($prefix !== '' ? ($prefix . '_') : '') . $stem . '.' . $ext;
        $dstDir = rtrim((string)MNC_UPLOADS, '/\\') . DIRECTORY_SEPARATOR . 'squads'
            . ($subDir !== '' ? (DIRECTORY_SEPARATOR . $subDir) : '');
        if (!is_dir($dstDir)) {
            @mkdir($dstDir, 0755, true);
        }
        $dest = $dstDir . DIRECTORY_SEPARATOR . $safe;
        $moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $dest) : @copy($tmp, $dest);
        if (!$moved) {
            return ['ok' => false, 'filename' => '', 'width' => 0, 'height' => 0, 'error' => 'Datei konnte nicht gespeichert werden.'];
        }
        return [
            'ok' => true,
            'filename' => $safe,
            'width' => (int)($info[0] ?? 0),
            'height' => (int)($info[1] ?? 0),
            'error' => '',
        ];
    }

    /**
     * Synchronisiert die gespielten Spiele eines Benutzers in `mnc_plug_squad_user_games`.
     *
     * @param list<int> $gameIds
     */
    public static function syncUserGames(Database $db, int $userId, array $gameIds): void
    {
        if ($userId <= 0) {
            return;
        }
        $valid = [];
        foreach ($db->fetchAll('SELECT id FROM ' . $db->table('plug_squad_games')) as $r) {
            $valid[(int)$r['id']] = true;
        }
        $clean = [];
        foreach ($gameIds as $gid) {
            $id = (int)$gid;
            if ($id > 0 && isset($valid[$id])) {
                $clean[$id] = true;
            }
        }
        $db->delete('plug_squad_user_games', ['user_id' => $userId]);
        foreach (array_keys($clean) as $gid) {
            $db->insert('plug_squad_user_games', [
                'user_id' => $userId,
                'game_id' => $gid,
            ]);
        }
    }

    /**
     * Lädt alle aktiven Spiele eines einzelnen Benutzers.
     *
     * @return list<array<string, mixed>>
     */
    public static function userGamesFor(Database $db, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        return $db->fetchAll(
            'SELECT g.* FROM ' . $db->table('plug_squad_user_games') . ' ug
             INNER JOIN ' . $db->table('plug_squad_games') . ' g ON g.id = ug.game_id
             WHERE ug.user_id = ? AND g.is_active = 1
             ORDER BY g.sorting ASC, g.id ASC',
            [$userId]
        );
    }

    /**
     * Rendert den Benutzer-Avatar (Upload oder Clean-Room-Monogramm).
     *
     * @param array<string, mixed> $user
     */
    public static function renderAvatar(array $user, string $urlPrefix = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $uname = (string)($user['username'] ?? '');
        $av = trim((string)($user['avatar_path'] ?? ''));
        if ($av !== '') {
            $src = (str_starts_with($av, 'http://') || str_starts_with($av, 'https://') || str_starts_with($av, '/'))
                ? $av
                : ($urlPrefix . ltrim($av, '/'));
            return '<img class="mnc-sq-av" src="' . $e($src) . '" alt="' . $e($uname) . '" loading="lazy">';
        }
        $init = mb_strtoupper(mb_substr(preg_replace('/[^a-zA-Z0-9ÄÖÜäöü]/u', '', $uname) ?: $uname, 0, 2));
        return '<span class="mnc-sq-av-init" title="' . $e($uname) . '">' . $e($init !== '' ? $init : '??') . '</span>';
    }

    /**
     * Rendert ein sauberes Länder-/Bundesland-Abzeichen über den zentralen CMS-SVG-Flaggenservice.
     */
    public static function renderCountryBadge(string $countryCode, string $region = ''): string
    {
        $svg = \MyNextCMS\Services\Flags::forUser([
            'country_code' => $countryCode,
            'region' => $region,
        ], 22);
        if ($svg !== '') {
            return '<span class="mnc-sq-cc">' . $svg . '</span>';
        }
        return '<span class="mnc-muted" style="font-size:11px;">&mdash;</span>';
    }

    /**
     * Rendert Messenger-Kontakte kompakt als runde Icon-Badges (Discord / Messenger / WhatsApp / Steam) oder N/A.
     *
     * @param array<string, mixed> $user
     */
    public static function renderMessengerCell(array $user): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $parts = [];
        $dc = trim((string)($user['discord'] ?? ''));
        if ($dc !== '') {
            $parts[] = '<span class="mnc-sq-ico" style="background:#eef2ff;color:#4f46e5;" title="Discord: ' . $e($dc) . '">' . self::svgIcon('discord', 13) . '</span>';
        }
        $ms = trim((string)($user['messenger'] ?? ''));
        if ($ms !== '') {
            $parts[] = '<span class="mnc-sq-ico" style="background:#e0f2fe;color:#0284c7;" title="Messenger: ' . $e($ms) . '">' . self::svgIcon('pm', 13) . '</span>';
        }
        $wa = trim((string)($user['whatsapp'] ?? ''));
        if ($wa !== '') {
            $parts[] = '<span class="mnc-sq-ico is-ok" title="WhatsApp: ' . $e($wa) . '">' . self::svgIcon('pm', 13) . '</span>';
        }
        $st = trim((string)($user['steam_id'] ?? ''));
        if ($st !== '') {
            $parts[] = '<span class="mnc-sq-ico" style="background:#e2e8f0;color:#0f172a;font-size:9px;font-weight:800;" title="Steam: ' . $e($st) . '">ST</span>';
        }
        if ($parts === []) {
            return '<span class="mnc-muted" style="font-size:11px;">N/A</span>';
        }
        return '<span style="display:inline-flex;align-items:center;gap:4px;">' . implode('', $parts) . '</span>';
    }

    /** Clean-Room SVG-Icons für Kontakt/Status (0 Emojis) */
    public static function svgIcon(string $name, int $size = 15): string
    {
        return match ($name) {
            'mail' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="22,6 12,13 2,6"/></svg>',
            'pm' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
            'x' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
            'discord' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 12h.01M15 12h.01M7.5 7.5c2.5-1 6.5-1 9 0 1.2 2.4 1.6 5.2 1.3 8.1-1.6 1.1-3.3 1.7-5 1.9l-.8-1.4c-.7.1-1.3.1-2 0l-.8 1.4c-1.7-.2-3.4-.8-5-1.9-.3-2.9.1-5.7 1.3-8.1z"/></svg>',
            default => '',
        };
    }

    public static function sharedCss(): string
    {
        return '<style>'
            . '.mnc-sq-shell{display:flex;flex-direction:column;gap:14px;}'
            . '.mnc-sq-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#0b3a22,#14532d 55%,#166534));color:#fff;padding:13px 16px;border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:nowrap;}'
            . '.mnc-sq-hero>div:first-child{min-width:0;flex:1 1 auto;}'
            . '.mnc-sq-kicker{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:var(--mnc-acp-top-sub,rgba(255,255,255,.78));font-weight:700;}'
            . '.mnc-sq-hero h1,.mnc-sq-hero h2{margin:2px 0 0;font-size:1.08rem;color:#fff;line-height:1.25;}'
            . '.mnc-sq-hero-act{display:flex;align-items:center;gap:6px;flex-wrap:nowrap;flex-shrink:0;}'
            . '.mnc-sq-hbtn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;font-size:11.5px;font-weight:700;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.35);color:#fff !important;text-decoration:none !important;white-space:nowrap;}'
            . '.mnc-sq-hbtn:hover{background:rgba(255,255,255,.26);}'
            . '.mnc-sq-hbtn.is-active{background:#fff;color:var(--mnc-tint-ink,var(--mnc-primary,#14532d)) !important;}'
            . '.mnc-sq-box{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-radius:10px;overflow:hidden;}'
            . '.mnc-sq-box summary{list-style:none;cursor:pointer;}'
            . '.mnc-sq-box summary::-webkit-details-marker{display:none;}'
            . '.mnc-sq-banner{position:relative;overflow:hidden;min-height:46px;}'
            . '.mnc-sq-banner.is-img{background:#091d11;line-height:0;}'
            . '.mnc-sq-banner.is-img img{width:100%;height:auto;max-height:66px;object-fit:cover;display:block;}'
            . '.mnc-sq-overlay-l{position:absolute;left:10px;top:50%;transform:translateY(-50%);}'
            . '.mnc-sq-overlay-r{position:absolute;right:6px;bottom:4px;color:#fff;font-size:11px;line-height:1;background:rgba(15,23,42,.72);border:1px solid rgba(255,255,255,.38);padding:2px 6px;border-radius:999px;}'
            . '.mnc-sq-banner.is-fallback{background:var(--mnc-header-bg,linear-gradient(90deg,#16a34a 0%,#15803d 48%,#0b2615 100%));color:#fff;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;}'
            . '.mnc-sq-fb-l{display:flex;align-items:center;gap:10px;}'
            . '.mnc-sq-fb-title{font-size:15px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;text-shadow:0 1px 3px rgba(0,0,0,.45);}'
            . '.mnc-sq-fb-r{display:flex;align-items:center;gap:8px;}'
            . '.mnc-sq-fb-game{font-size:11px;padding:2px 9px;border-radius:999px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);font-weight:700;}'
            . '.mnc-sq-cnt{display:inline-flex;align-items:center;justify-content:center;min-width:24px;height:22px;padding:0 7px;border-radius:999px;background:rgba(15,23,42,.72);border:1px solid var(--mnc-accent,#4ade80);color:#fff;font-size:11px;font-weight:800;box-shadow:0 1px 4px rgba(0,0,0,.35);}'
            . '.mnc-sq-tbl{width:100%;border-collapse:collapse;font-size:12px;}'
            . '.mnc-sq-tbl th{background:var(--mnc-tint-head,var(--mnc-surface-alt,#eef5f0));color:var(--mnc-tint-ink,var(--mnc-text,#1e293b));font-weight:700;padding:6px 8px;border-bottom:1px solid var(--mnc-border,#cbd5e1);font-size:11.5px;white-space:nowrap;}'
            . '.mnc-sq-tbl td{padding:7px 8px;border-bottom:1px solid var(--mnc-border,#e2e8f0);vertical-align:middle;}'
            . '.mnc-sq-tbl tr:last-child td{border-bottom:0;}'
            . '.mnc-sq-av{width:38px;height:38px;border-radius:7px;object-fit:cover;display:block;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface-alt,#f1f5f9);}'
            . '.mnc-sq-av-init{width:38px;height:38px;border-radius:7px;background:var(--mnc-primary-dark,#0f291a);color:#ffffff;font-weight:800;font-size:12px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--mnc-tint-accent,var(--mnc-primary,#227932));}'
            . '.mnc-sq-role{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;background:var(--mnc-surface-alt,#f1f5f9);border:1px solid var(--mnc-border,#cbd5e1);white-space:nowrap;}'
            . '.mnc-sq-games{display:flex;flex-wrap:wrap;gap:4px;justify-content:center;align-items:center;min-width:108px;}'
            . '.mnc-sq-game-img{display:block;min-width:20px;flex-shrink:0;object-fit:contain;border-radius:4px;border:1px solid rgba(0,0,0,.18);box-shadow:0 1px 2px rgba(0,0,0,.15);}'
            . '.mnc-sq-game-pill{display:inline-block;padding:2px 6px;border-radius:4px;background:#0f172a;color:#e2e8f0;font-size:10px;font-weight:700;border:1px solid #334155;}'
            . '.mnc-sq-dg-wrap{display:inline-flex;align-items:center;justify-content:center;min-width:48px;height:28px;padding:2px 6px;border-radius:6px;background:#1e293b;border:1px solid #475569;color:#facc15;font-size:11px;font-weight:800;}'
            . '.mnc-sq-dg-wrap img{max-height:24px;width:auto;display:block;}'
            . '.mnc-sq-ico{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;text-decoration:none !important;}'
            . '.mnc-sq-ico.is-ok{background:#dcfce7;color:#15803d;}'
            . '.mnc-sq-ico.is-no{background:#fee2e2;color:#dc2626;}'
            . '.mnc-sq-cc{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:700;color:var(--mnc-text,#334155);white-space:nowrap;}'
            . '.mnc-sq-msg{display:inline-flex;align-items:center;gap:4px;padding:2px 7px;border-radius:999px;font-size:10.5px;font-weight:600;background:var(--mnc-surface-alt,#eef2ff);border:1px solid var(--mnc-border,#cbd5e1);color:var(--mnc-text,#334155);max-width:125px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
            . '.mnc-sq-empty{text-align:center;padding:12px;color:var(--mnc-muted,#64748b);font-style:italic;font-size:12px;}'
            . '.mnc-sq-rankgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}'
            . '.mnc-sq-rankcard{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-left:3px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));border-radius:9px;padding:9px 12px;display:flex;align-items:center;gap:12px;}'
            . '.mnc-sq-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;}'
            . '.mnc-sq-kpi{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-left:3px solid #64748b;border-radius:9px;padding:12px 10px;text-align:center;}'
            . '.mnc-sq-kpi.is-ok{border-left-color:var(--mnc-tint-accent,var(--mnc-primary,#16a34a));}.mnc-sq-kpi.is-ok .mnc-sq-kpiv{color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));}'
            . '.mnc-sq-kpi.is-warn{border-left-color:#d97706;}.mnc-sq-kpi.is-warn .mnc-sq-kpiv{color:#b45309;}'
            . '.mnc-sq-kpiv{font-size:1.35rem;font-weight:800;line-height:1.15;}'
            . '.mnc-sq-kpil{font-size:10px;text-transform:uppercase;letter-spacing:.05em;color:var(--mnc-muted,#64748b);font-weight:700;margin-top:3px;}'
            . '.mnc-sq-panel{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-radius:10px;overflow:hidden;}'
            . '.mnc-sq-phead{background:var(--mnc-tint-head,var(--mnc-surface-alt,#edf4ef));border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e2d9));padding:9px 14px;font-weight:700;display:flex;justify-content:space-between;align-items:center;gap:8px;}'
            . '.mnc-sq-statgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 18px;padding:12px 14px;}'
            . '.mnc-sq-statrow{display:flex;flex-direction:column;gap:5px;}'
            . '.mnc-sq-stattop{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;}'
            . '.mnc-sq-bar{height:7px;background:var(--mnc-border,#e2e8f0);border-radius:999px;overflow:hidden;}'
            . '.mnc-sq-bar>div{height:100%;background:var(--mnc-btn-grad,linear-gradient(90deg,var(--mnc-primary,#16a34a),var(--mnc-accent,#22c55e)));border-radius:999px;}'
            . '.mnc-sq-chipbar{display:flex;flex-wrap:wrap;gap:6px;align-items:center;}'
            . '.mnc-sq-chip{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:700;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);color:var(--mnc-text,#1e293b) !important;text-decoration:none !important;}'
            . '.mnc-sq-chip.is-active{background:var(--mnc-tint-accent,var(--mnc-primary,#15803d));border-color:var(--mnc-primary-hover,#14532d);color:#fff !important;}'
            . '.mnc-sq-legend{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;padding:12px;}'
            . '.mnc-sq-legitem{display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:7px;border:1px solid var(--mnc-border,#e2e8f0);background:var(--mnc-surface-alt,#f8fafc);text-decoration:none !important;color:inherit !important;font-size:11.5px;}'
            . '.mnc-sq-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:4px;}'
            . '.mnc-sq-tab{padding:6px 13px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#fff);color:var(--mnc-text,#334155) !important;text-decoration:none !important;}'
            . '.mnc-sq-tab.is-active{background:var(--mnc-tint-accent,var(--mnc-primary,#15803d));border-color:var(--mnc-primary-hover,#14532d);color:#fff !important;}'
            . '.mnc-sq-acphead{background:var(--mnc-header-bg,linear-gradient(135deg,#0f3d23,#14532d));color:#fff;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '@media(max-width:860px){.mnc-sq-hero,.mnc-sq-hero-act{flex-wrap:wrap;}.mnc-sq-rankgrid,.mnc-sq-kpis,.mnc-sq-statgrid{grid-template-columns:1fr;}.mnc-sq-tbl{display:block;overflow-x:auto;}.mnc-sq-tbl.is-kv{display:table;width:100%;overflow-x:visible;}}'
            . '</style>';
    }
}
