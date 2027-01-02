<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GameserverControl;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Zentrale Daten-, Konfigurations-, Rechte-, Modul- & Grafik-Schicht
 * für das Clean-Room-Plugin „gameserver-control“ (Gameserver-Viewer + CoD Server-Control 2.3).
 */
final class GameserverService
{
    public const string GSV_CONFIG_KEY = 'plugin_gsv_config';
    public const string CTRL_CONFIG_KEY = 'plugin_gsv_ctrl_config';

    /** @var array<string, array{name: string, protocol_label: string, driver: string, join_port: int, query_port: int, games: list<string>}> */
    public const array GAME_MODULES = [
        'Battlefield 2' => [
            'name' => 'Battlefield 2',
            'protocol_label' => 'Gamespy v3',
            'driver' => 'quake3',
            'join_port' => 16567,
            'query_port' => 29900,
            'games' => ['Battlefield 2', 'AIX2', 'BF2:Special Forces', 'BF2:Euro Forces', 'BF2:Armored Fury'],
        ],
        'VALVE Sourceengine Game' => [
            'name' => 'VALVE Sourceengine Game',
            'protocol_label' => 'A2S',
            'driver' => 'source',
            'join_port' => 27015,
            'query_port' => 27015,
            'games' => [
                'Left 4 Dead 2', 'Left 4 Dead', 'Team Fortress 2', 'Counter-Strike: Source',
                'Half-Life 2: Deathmatch', 'Day of Defeat: Source', 'Half-Life', 'Counter-Strike',
                'Counter-Strike: Condition Zero', 'Counter-Strike: Deleted Scenes', 'Day of Defeat',
                'Team Fortress Classic', 'Deathmatch Classic', 'Opposing Force', 'Ricochet',
                'Alien Swarm', 'Homefront',
            ],
        ],
        'Call of Duty' => [
            'name' => 'Call of Duty',
            'protocol_label' => 'Quake 3',
            'driver' => 'quake3',
            'join_port' => 28960,
            'query_port' => 28960,
            'games' => [
                'Call of Duty', 'Call of Duty United Offensive', 'Call of Duty 2',
                'Call of Duty 4', 'Call of Duty 5: World at War', 'Soldier of Fortune 2',
            ],
        ],
        'Call of Duty 4' => [
            'name' => 'Call of Duty 4',
            'protocol_label' => 'A2S Custom',
            'driver' => 'cod4',
            'join_port' => 28960,
            'query_port' => 28960,
            'games' => ['Call of Duty 4'],
        ],
        'Call of Duty Modern Warfare 3' => [
            'name' => 'Call of Duty Modern Warfare 3',
            'protocol_label' => 'A2S Custom',
            'driver' => 'source',
            'join_port' => 27015,
            'query_port' => 27017,
            'games' => ['Call of Duty Modern Warfare 3'],
        ],
        'Bad Company 2' => [
            'name' => 'Bad Company 2',
            'protocol_label' => 'Custom',
            'driver' => 'source',
            'join_port' => 19567,
            'query_port' => 48888,
            'games' => ['Battlefield Bad Company 2', 'Battlefield Bad Company 2: Vietnam'],
        ],
        'Battlefield 3' => [
            'name' => 'Battlefield 3',
            'protocol_label' => 'Custom',
            'driver' => 'source',
            'join_port' => 25200,
            'query_port' => 47200,
            'games' => ['Battlefield 3'],
        ],
        'Battlefield 4' => [
            'name' => 'Battlefield 4',
            'protocol_label' => 'Custom',
            'driver' => 'source',
            'join_port' => 10100,
            'query_port' => 10101,
            'games' => ['Battlefield 4'],
        ],
        'Battlefield Hardline' => [
            'name' => 'Battlefield Hardline',
            'protocol_label' => 'Custom',
            'driver' => 'source',
            'join_port' => 25200,
            'query_port' => 47200,
            'games' => ['Battlefield Hardline'],
        ],
    ];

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
        'member' => 'Mitglied',
        'moderator' => 'Moderator',
        'admin' => 'Administrator',
        'mainadmin' => 'Hauptadministrator',
    ];

    /** @var list<string> */
    private const array BLOCKED_RCON_PREFIXES = [
        'quit', 'killserver', 'rcon_password', 'sv_rcon', 'writeconfig',
        'fs_', 'net_', 'setfromdvar', 'vstr',
    ];

    /** @var array<int, bool> */
    private static array $schemaReady = [];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_gameservers')) {
            return;
        }
        $pdoKey = spl_object_id($db->pdo());
        if (isset(self::$schemaReady[$pdoKey])) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gameservers` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                game TEXT NOT NULL DEFAULT 'Call of Duty 4',
                protocol TEXT NOT NULL DEFAULT 'quake3',
                host TEXT NOT NULL,
                port INTEGER NOT NULL DEFAULT 28960,
                query_port INTEGER NOT NULL DEFAULT 28960,
                join_url TEXT NOT NULL DEFAULT '',
                streaming_html TEXT NOT NULL DEFAULT '',
                in_navbox INTEGER NOT NULL DEFAULT 1,
                is_public INTEGER NOT NULL DEFAULT 1,
                sorting INTEGER NOT NULL DEFAULT 10,
                agent_url TEXT NOT NULL DEFAULT '',
                agent_server_key TEXT NOT NULL DEFAULT '',
                agent_token TEXT NOT NULL DEFAULT '',
                last_status_json TEXT NOT NULL DEFAULT '',
                last_queried_at INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gameserver_logs` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                server_id INTEGER NOT NULL DEFAULT 0,
                server_label TEXT NOT NULL DEFAULT '',
                user_id INTEGER NOT NULL DEFAULT 0,
                username TEXT NOT NULL DEFAULT '',
                user_role TEXT NOT NULL DEFAULT 'admin',
                action TEXT NOT NULL,
                command_text TEXT NOT NULL DEFAULT '',
                ok INTEGER NOT NULL DEFAULT 0,
                response_summary TEXT NOT NULL DEFAULT '',
                ip_address TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gsv_control` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL,
                name TEXT NOT NULL,
                game TEXT NOT NULL DEFAULT 'cod4',
                host TEXT NOT NULL,
                port INTEGER NOT NULL DEFAULT 28960,
                rcon_pass TEXT NOT NULL DEFAULT '',
                agent_url TEXT NOT NULL DEFAULT '',
                agent_token TEXT NOT NULL DEFAULT '',
                agent_verify_ssl INTEGER NOT NULL DEFAULT 1,
                maps_text TEXT NOT NULL DEFAULT '',
                configs_text TEXT NOT NULL DEFAULT '',
                active_cfg TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1,
                sorting INTEGER NOT NULL DEFAULT 10,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            self::ensureSqliteColumns($db, 'plug_gameservers', [
                'streaming_html' => "TEXT NOT NULL DEFAULT ''",
                'in_navbox' => 'INTEGER NOT NULL DEFAULT 1',
            ]);
            self::ensureSqliteColumns($db, 'plug_gameserver_logs', [
                'server_label' => "TEXT NOT NULL DEFAULT ''",
                'user_role' => "TEXT NOT NULL DEFAULT 'admin'",
            ]);
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gameservers` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL,
                `game` VARCHAR(80) NOT NULL DEFAULT 'Call of Duty 4',
                `protocol` VARCHAR(16) NOT NULL DEFAULT 'quake3',
                `host` VARCHAR(160) NOT NULL,
                `port` SMALLINT UNSIGNED NOT NULL DEFAULT 28960,
                `query_port` SMALLINT UNSIGNED NOT NULL DEFAULT 28960,
                `join_url` VARCHAR(255) NOT NULL DEFAULT '',
                `streaming_html` TEXT NOT NULL,
                `in_navbox` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_public` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT NOT NULL DEFAULT 10,
                `agent_url` VARCHAR(255) NOT NULL DEFAULT '',
                `agent_server_key` VARCHAR(64) NOT NULL DEFAULT '',
                `agent_token` VARCHAR(255) NOT NULL DEFAULT '',
                `last_status_json` MEDIUMTEXT NOT NULL,
                `last_queried_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_public_sort` (`is_public`, `sorting`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gameserver_logs` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `server_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `server_label` VARCHAR(120) NOT NULL DEFAULT '',
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `username` VARCHAR(64) NOT NULL DEFAULT '',
                `user_role` VARCHAR(32) NOT NULL DEFAULT 'admin',
                `action` VARCHAR(32) NOT NULL,
                `command_text` VARCHAR(255) NOT NULL DEFAULT '',
                `ok` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `response_summary` VARCHAR(512) NOT NULL DEFAULT '',
                `ip_address` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_server_time` (`server_id`, `created_at`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_gsv_control` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(64) NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `game` VARCHAR(16) NOT NULL DEFAULT 'cod4',
                `host` VARCHAR(160) NOT NULL,
                `port` SMALLINT UNSIGNED NOT NULL DEFAULT 28960,
                `rcon_pass` VARCHAR(255) NOT NULL DEFAULT '',
                `agent_url` VARCHAR(255) NOT NULL DEFAULT '',
                `agent_token` VARCHAR(255) NOT NULL DEFAULT '',
                `agent_verify_ssl` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `maps_text` TEXT NOT NULL,
                `configs_text` TEXT NOT NULL,
                `active_cfg` VARCHAR(120) NOT NULL DEFAULT '',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT NOT NULL DEFAULT 10,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slug` (`slug`)
            ) {$eng};");
            self::ensureMysqlColumns($db, 'plug_gameservers', [
                'streaming_html' => 'TEXT NOT NULL',
                'in_navbox' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
            ]);
            self::ensureMysqlColumns($db, 'plug_gameserver_logs', [
                'server_label' => "VARCHAR(120) NOT NULL DEFAULT ''",
                'user_role' => "VARCHAR(32) NOT NULL DEFAULT 'admin'",
            ]);
        }
        self::$schemaReady[$pdoKey] = true;
        $db->markSchemaChecked('plug_gameservers');
    }

    /**
     * @param array<string, string> $columns
     */
    private static function ensureSqliteColumns(Database $db, string $table, array $columns): void
    {
        $existing = [];
        $rows = $db->fetchAll('PRAGMA table_info(' . $db->table($table) . ')');
        foreach ($rows as $r) {
            $existing[(string)($r['name'] ?? '')] = true;
        }
        foreach ($columns as $col => $def) {
            if (!isset($existing[$col])) {
                $db->pdo()->exec('ALTER TABLE ' . $db->table($table) . ' ADD COLUMN `' . $col . '` ' . $def);
            }
        }
    }

    /**
     * @param array<string, string> $columns
     */
    private static function ensureMysqlColumns(Database $db, string $table, array $columns): void
    {
        $existing = [];
        $rows = $db->fetchAll('SHOW COLUMNS FROM ' . $db->table($table));
        foreach ($rows as $r) {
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
     *   devmode: bool,
     *   navigation: int,
     *   timeout: int,
     *   title_prefix: string,
     *   title: string,
     *   title_suffix: string,
     *   cut_title: int,
     *   navbox_width: int
     * }
     */
    public static function getGsvConfig(Config $config): array
    {
        $raw = $config->get(self::GSV_CONFIG_KEY, []);
        if (is_string($raw)) {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }
        $nbw = (int)($raw['navbox_width'] ?? 150);
        return [
            'devmode' => !empty($raw['devmode']),
            'navigation' => max(0, min(3, (int)($raw['navigation'] ?? 0))),
            'timeout' => max(1, min(30, (int)($raw['timeout'] ?? 5))),
            'title_prefix' => trim((string)($raw['title_prefix'] ?? '')),
            'title' => trim((string)($raw['title'] ?? 'Server')) ?: 'Server',
            'title_suffix' => trim((string)($raw['title_suffix'] ?? '')),
            'cut_title' => max(5, min(120, ((int)($raw['cut_title'] ?? 34)) ?: 34)),
            'navbox_width' => max(80, min(400, $nbw >= 80 ? $nbw : 150)),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function saveGsvConfig(Database $db, Config $config, array $data): void
    {
        $clean = [
            'devmode' => !empty($data['devmode']),
            'navigation' => max(0, min(3, (int)($data['navigation'] ?? 0))),
            'timeout' => max(1, min(30, (int)($data['timeout'] ?? 5))),
            'title_prefix' => mb_substr(trim((string)($data['title_prefix'] ?? '')), 0, 60),
            'title' => mb_substr(trim((string)($data['title'] ?? 'Server')) ?: 'Server', 0, 60),
            'title_suffix' => mb_substr(trim((string)($data['title_suffix'] ?? '')), 0, 60),
            'cut_title' => max(5, min(120, (int)($data['cut_title'] ?? 34))),
            'navbox_width' => max(50, min(400, (int)($data['navbox_width'] ?? 150))),
        ];
        $config->save($db, self::GSV_CONFIG_KEY, $clean, 'plugin_gameserver');
    }

    /**
     * @return array{
     *   enabled: bool,
     *   frontend_enabled: bool,
     *   perm_mod: string,
     *   perm_admin: string,
     *   perm_power: string
     * }
     */
    public static function getControlConfig(Config $config): array
    {
        $raw = $config->get(self::CTRL_CONFIG_KEY, []);
        if (is_string($raw)) {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }
        $normRole = static function (string $r, string $def): string {
            $r = strtolower(trim($r));
            if ($r === 'mod') {
                $r = 'moderator';
            }
            return array_key_exists($r, self::ROLE_LABELS) ? $r : $def;
        };
        return [
            'enabled' => !array_key_exists('enabled', $raw) || !empty($raw['enabled']),
            'frontend_enabled' => !array_key_exists('frontend_enabled', $raw) || !empty($raw['frontend_enabled']),
            'perm_mod' => $normRole((string)($raw['perm_mod'] ?? 'moderator'), 'moderator'),
            'perm_admin' => $normRole((string)($raw['perm_admin'] ?? 'admin'), 'admin'),
            'perm_power' => $normRole((string)($raw['perm_power'] ?? 'mainadmin'), 'mainadmin'),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function saveControlConfig(Database $db, Config $config, array $data): void
    {
        $normRole = static function (string $r, string $def): string {
            $r = strtolower(trim($r));
            if ($r === 'mod') {
                $r = 'moderator';
            }
            return array_key_exists($r, self::ROLE_LABELS) ? $r : $def;
        };
        $clean = [
            'enabled' => !empty($data['enabled']),
            'frontend_enabled' => !empty($data['frontend_enabled']),
            'perm_mod' => $normRole((string)($data['perm_mod'] ?? 'moderator'), 'moderator'),
            'perm_admin' => $normRole((string)($data['perm_admin'] ?? 'admin'), 'admin'),
            'perm_power' => $normRole((string)($data['perm_power'] ?? 'mainadmin'), 'mainadmin'),
        ];
        $config->save($db, self::CTRL_CONFIG_KEY, $clean, 'plugin_gameserver');
    }

    /**
     * Ermittelt die 3 Rechte-Stufen (mod / admin / power) des aktuellen Benutzers.
     *
     * @return array{mod: bool, admin: bool, power: bool}
     */
    public static function resolveControlPerms(App $app): array
    {
        $user = $app->auth()->user();
        if (!is_array($user)) {
            return ['mod' => false, 'admin' => false, 'power' => false];
        }
        if (!empty($user['is_main_admin']) || (string)($user['role_slug'] ?? '') === 'mainadmin') {
            return ['mod' => true, 'admin' => true, 'power' => true];
        }
        $cfg = self::getControlConfig($app->config());
        $rank = self::ROLE_RANK[strtolower((string)($user['role_slug'] ?? 'user'))] ?? 1;
        $hasCtrlPerm = $app->auth()->can('plugin.gameservers.control');
        $hasMgmtPerm = $app->auth()->can('plugin.gameservers.manage');

        $canMod = $hasCtrlPerm || $rank >= (self::ROLE_RANK[$cfg['perm_mod']] ?? 3);
        $canAdmin = $hasCtrlPerm || $rank >= (self::ROLE_RANK[$cfg['perm_admin']] ?? 4);
        $canPower = $hasMgmtPerm || $rank >= (self::ROLE_RANK[$cfg['perm_power']] ?? 5);

        return ['mod' => $canMod, 'admin' => $canAdmin, 'power' => $canPower];
    }

    public static function driverForGame(string $game, string $fallback = 'quake3'): string
    {
        if (isset(self::GAME_MODULES[$game])) {
            return self::GAME_MODULES[$game]['driver'];
        }
        $low = strtolower($game);
        if (str_contains($low, 'source') || str_contains($low, 'counter-strike') || str_contains($low, 'cs2') || str_contains($low, 'mw3')) {
            return 'source';
        }
        if (str_contains($low, 'cod4') || str_contains($low, 'duty 4')) {
            return 'cod4';
        }
        return $fallback === 'source' ? 'source' : 'quake3';
    }

    public static function defaultJoinUrl(string $game, string $host, int $port): string
    {
        $low = strtolower($game);
        if (str_contains($low, 'duty 2') || str_contains($low, 'cod2')) {
            return 'steam://run/2630//+connect%20' . $host . ':' . $port;
        }
        if (str_contains($low, 'duty 4') || str_contains($low, 'cod4')
            || str_contains($low, 'source') || str_contains($low, 'counter-strike') || str_contains($low, 'cs2')
        ) {
            return 'steam://connect/' . $host . ':' . $port;
        }
        return '';
    }

    public static function isSafeJoinUrl(string $url): bool
    {
        return preg_match('/^(steam|cod2|cod4|http|https):\/\/[^\s"\'<>]+$/i', $url) === 1;
    }

    public static function formatGameType(string $raw): string
    {
        $key = strtolower(trim($raw));
        if ($key === '') {
            return '–';
        }
        return match ($key) {
            'war', 'tdm' => 'Team Deathmatch (TDM)',
            'dm', 'ffa'  => 'Deathmatch (DM)',
            'sd'         => 'Search & Destroy (S&D)',
            'dom'        => 'Domination',
            'koth', 'hq' => 'Headquarters (HQ)',
            'sab'        => 'Sabotage',
            'ctf'        => 'Capture the Flag (CTF)',
            'bel'        => 'Behind Enemy Lines (BEL)',
            're'         => 'Retrieval',
            'gun'        => 'Gun Game',
            default      => strtoupper($key),
        };
    }

    public static function truncate(string $text, int $maxLen): string
    {
        $text = trim($text);
        if ($maxLen < 5 || mb_strlen($text) <= $maxLen) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $maxLen - 1)) . '…';
    }

    /** @return list<string> */
    public static function defaultMaps(string $game): array
    {
        if (strtolower($game) === 'cod2') {
            return [
                'mp_breakout', 'mp_brecourt', 'mp_burgundy', 'mp_carentan', 'mp_dawnville',
                'mp_decoy', 'mp_downtown', 'mp_farmhouse', 'mp_harbor', 'mp_leningrad',
                'mp_matmata', 'mp_railyard', 'mp_rhine', 'mp_toujane', 'mp_trainstation',
            ];
        }
        return [
            'mp_backlot', 'mp_bloc', 'mp_bog', 'mp_broadcast', 'mp_carentan', 'mp_cargoship',
            'mp_citystreets', 'mp_convoy', 'mp_countdown', 'mp_crash', 'mp_crash_snow',
            'mp_creek', 'mp_crossfire', 'mp_farm', 'mp_killhouse', 'mp_overgrown',
            'mp_pipeline', 'mp_shipment', 'mp_showdown', 'mp_strike', 'mp_vacant',
        ];
    }

    /** @return list<string> */
    public static function parseLines(string $raw): array
    {
        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
        $out = [];
        foreach ($lines as $ln) {
            $ln = trim($ln);
            if ($ln !== '' && !in_array($ln, $out, true)) {
                $out[] = $ln;
            }
        }
        return $out;
    }

    public static function sanitizeMap(string $v): string
    {
        $v = trim($v);
        return preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', $v) === 1 ? $v : '';
    }

    public static function sanitizeCfg(string $v): string
    {
        $v = trim($v);
        return preg_match('/^[a-zA-Z0-9_\-\.]{1,80}\.cfg$/i', $v) === 1 ? $v : '';
    }

    public static function sanitizeMod(string $v): string
    {
        $v = trim($v);
        if (strtolower($v) === 'vanilla') {
            return 'vanilla';
        }
        return preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', $v) === 1 ? $v : '';
    }

    public static function isBlockedRconCommand(string $cmd): bool
    {
        $low = strtolower(trim($cmd));
        if ($low === '' || str_contains($low, ';') || str_contains($low, "\n") || str_contains($low, "\r")) {
            return true;
        }
        foreach (self::BLOCKED_RCON_PREFIXES as $prefix) {
            if ($low === $prefix || str_starts_with($low, $prefix . ' ') || str_starts_with($low, $prefix)) {
                if (str_ends_with($prefix, '_') || $low === $prefix || str_starts_with($low, $prefix . ' ')) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Ermittelt den Spiel-Unterordner unter `uploads/gameservers/maps/` für hochgeladene Map-Bilder.
     *
     * @return list<string>
     */
    public static function mapFolderCandidates(string $game): array
    {
        $low = strtolower(trim($game));
        $folders = [];
        if (str_contains($low, 'duty 4') || str_contains($low, 'cod4') || str_contains($low, 'modern warfare 1')) {
            $folders[] = 'cod4';
        } elseif (str_contains($low, 'duty 2') || str_contains($low, 'cod2')) {
            $folders[] = 'cod2';
        } elseif (str_contains($low, 'mw3') || str_contains($low, 'modern warfare 3')) {
            $folders[] = 'codmw3';
        } elseif (str_contains($low, 'world at war') || str_contains($low, 'waw') || str_contains($low, 'duty 5')) {
            $folders[] = 'codwaw';
        } elseif (str_contains($low, 'united offensive') || str_contains($low, 'coduo')) {
            $folders[] = 'coduo';
        } elseif (str_contains($low, 'duty') || str_contains($low, 'cod')) {
            $folders[] = 'cod2';
            $folders[] = 'cod4';
            $folders[] = 'cod';
        } elseif (str_contains($low, 'counter-strike') || str_contains($low, 'cstrike') || str_contains($low, 'source') || str_contains($low, 'cs2')) {
            $folders[] = 'cstrike';
            $folders[] = 'left4dead2';
            $folders[] = 'left4dead';
            $folders[] = 'hl2mp';
            $folders[] = 'tf';
        } elseif (str_contains($low, 'bad company') || str_contains($low, 'bc2')) {
            $folders[] = 'bc2';
        } elseif (str_contains($low, 'battlefield 2') || str_contains($low, 'bf2')) {
            $folders[] = 'bf2';
            $folders[] = 'aix2';
        }
        $folders[] = 'usermaps';
        $folders[] = '';
        return array_values(array_unique($folders));
    }

    /**
     * Erzeugt entweder ein hochgeladenes eigenes Map-Vorschaubild aus `uploads/gameservers/maps/`
     * (inkl. Spiel-Unterordner & `_big`-Variante für Detail-/Kartenansichten) oder eine 100 % eigenständige
     * Clean-Room Tactical-SVG-Mapkarte als Fallback.
     */
    public static function renderMapPreview(
        string $game,
        string $mapCode,
        int $width = 280,
        int $height = 175,
        string $urlPrefix = ''
    ): string {
        $e = static fn(mixed $v): string => Security::escape($v);
        $safeMap = strtolower((string)preg_replace('/[^a-zA-Z0-9_\-]/', '', $mapCode));
        $label = $mapCode !== '' ? ServerQuery::normalizeMapLabel($mapCode) : 'Offline';

        if (defined('MNC_UPLOADS')) {
            $baseDir = rtrim((string)MNC_UPLOADS, '/\\') . DIRECTORY_SEPARATOR . 'gameservers' . DIRECTORY_SEPARATOR . 'maps';
            $folders = self::mapFolderCandidates($game);
            $preferBig = $width >= 200;

            $nameCandidates = [];
            if ($safeMap !== '') {
                $nameCandidates = $preferBig
                    ? [$safeMap . '_big', $safeMap]
                    : [$safeMap, $safeMap . '_big'];
            } else {
                // Offline-Fallback-Cover pro Spiel (falls vorhanden)
                $nameCandidates = ['offline', 'cover', 'default', 'CallofDuty4', 'CallofDuty2'];
            }

            foreach ($folders as $sub) {
                $dirPath = $sub !== '' ? ($baseDir . DIRECTORY_SEPARATOR . $sub) : $baseDir;
                if (!is_dir($dirPath)) {
                    continue;
                }
                foreach ($nameCandidates as $stem) {
                    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                        $candidate = $dirPath . DIRECTORY_SEPARATOR . $stem . '.' . $ext;
                        if (is_file($candidate)) {
                            $relPath = ($sub !== '' ? ($sub . '/') : '') . rawurlencode($stem . '.' . $ext);
                            $src = $urlPrefix . 'uploads/gameservers/maps/' . $relPath;

                            // Großansicht (_big) für die Lightbox ermitteln
                            $fullSrc = $src;
                            if ($safeMap !== '' && !str_ends_with($stem, '_big')) {
                                foreach (['jpg', 'jpeg', 'png', 'webp'] as $bExt) {
                                    $bigCand = $dirPath . DIRECTORY_SEPARATOR . $safeMap . '_big.' . $bExt;
                                    if (is_file($bigCand)) {
                                        $fullSrc = $urlPrefix . 'uploads/gameservers/maps/' . ($sub !== '' ? ($sub . '/') : '') . rawurlencode($safeMap . '_big.' . $bExt);
                                        break;
                                    }
                                }
                            }

                            $imgTag = '<img class="mnc-gsv-realmap" src="' . $e($src) . '" alt="' . $e($label) . '" title="' . $e($label) . '" loading="lazy" style="width:' . $width . 'px;max-width:100%;height:auto;display:block;border-radius:7px;box-shadow:0 3px 10px rgba(0,0,0,0.28);">';
                            return '<a href="' . $e($fullSrc) . '" data-mnc-lightbox="1" title="' . $e($label . ' (' . ($mapCode !== '' ? $mapCode : 'Offline') . ')') . '" style="display:inline-block;max-width:100%;line-height:0;cursor:zoom-in;">' . $imgTag . '</a>';
                        }
                    }
                }
            }
        }

        // Clean-Room Tactical Radar SVG Map Card
        $seed = abs(crc32($safeMap !== '' ? $safeMap : $game));
        $isCod2 = str_contains(strtolower($game), 'cod2') || strtolower($game) === 'call of duty';
        $c1 = $isCod2 ? '#1e293b' : '#0f2a1d';
        $c2 = $isCod2 ? '#334155' : '#1b4332';
        $p1x = 110 + ($seed % 95);
        $p1y = 60 + (($seed >> 4) % 65);
        $p2x = 100 + (($seed >> 8) % 115);
        $p2y = 55 + (($seed >> 12) % 75);
        $gid = 'm' . ($seed % 99999);
        $shortGame = $isCod2 ? 'CoD 2' : (str_contains(strtolower($game), '4') ? 'CoD 4' : mb_substr($game, 0, 14));
        $sub = $mapCode !== '' ? $mapCode : 'offline';

        return '<svg class="mnc-gsv-mapsvg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 200" width="' . $width . '" height="' . $height . '" style="width:' . $width . 'px;max-width:100%;height:auto;flex-shrink:0;display:block;border-radius:7px;" role="img" aria-label="' . $e($label) . '">'
            . '<defs>'
            . '<linearGradient id="bg_' . $gid . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="' . $c1 . '"/><stop offset="100%" stop-color="' . $c2 . '"/></linearGradient>'
            . '<pattern id="gr_' . $gid . '" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M 20 0 L 0 0 0 20" fill="none" stroke="rgba(167,243,208,0.12)" stroke-width="1"/></pattern>'
            . '</defs>'
            . '<rect width="320" height="200" fill="url(#bg_' . $gid . ')"/>'
            . '<rect width="320" height="200" fill="url(#gr_' . $gid . ')"/>'
            . '<circle cx="160" cy="98" r="64" fill="none" stroke="rgba(134,239,172,0.28)" stroke-width="1.4"/>'
            . '<circle cx="160" cy="98" r="38" fill="none" stroke="rgba(134,239,172,0.22)" stroke-width="1" stroke-dasharray="4 4"/>'
            . '<line x1="86" y1="98" x2="234" y2="98" stroke="rgba(134,239,172,0.22)" stroke-width="1"/>'
            . '<line x1="160" y1="24" x2="160" y2="172" stroke="rgba(134,239,172,0.22)" stroke-width="1"/>'
            . '<polygon points="160,98 214,64 198,46" fill="rgba(34,197,94,0.22)"/>'
            . '<circle cx="160" cy="98" r="4.5" fill="#4ade80"/>'
            . '<circle cx="' . $p1x . '" cy="' . $p1y . '" r="3.5" fill="#facc15"/>'
            . '<circle cx="' . $p2x . '" cy="' . $p2y . '" r="3.5" fill="#f87171"/>'
            . '<rect x="0" y="0" width="320" height="30" fill="rgba(2,6,23,0.62)"/>'
            . '<text x="12" y="20" fill="#fde68a" font-family="Segoe UI,Arial,sans-serif" font-size="13" font-weight="700">' . $e($label) . '</text>'
            . '<text x="308" y="19" text-anchor="end" fill="#86efac" font-family="Consolas,monospace" font-size="11" font-weight="700">' . $e($shortGame) . '</text>'
            . '<rect x="0" y="164" width="320" height="36" fill="rgba(2,6,23,0.72)"/>'
            . '<text x="12" y="186" fill="#e2e8f0" font-family="Consolas,monospace" font-size="11.5" font-weight="700">' . $e($sub) . '</text>'
            . '</svg>';
    }

    /**
     * Erlaubt Administratoren das Hochladen eigener Map-Vorschaubilder (.jpg/.png/.webp).
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, message: string}
     */
    public static function saveUploadedMapImage(string $mapCode, array $file): array
    {
        $errCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'message' => ''];
        }
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Map-Bild-Upload fehlgeschlagen (Fehlercode ' . $errCode . ').'];
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $origName = (string)($file['name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        if ($tmp === '' || !is_file($tmp) || $size <= 0 || $size > 5 * 1024 * 1024) {
            return ['ok' => false, 'message' => 'Map-Bild ist ungültig oder größer als 5 MB.'];
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['ok' => false, 'message' => 'Nur .jpg, .png oder .webp als Map-Vorschaubild erlaubt.'];
        }

        $info = @getimagesize($tmp);
        if (!is_array($info)) {
            return ['ok' => false, 'message' => 'Hochgeladene Datei ist kein gültiges Bild.'];
        }

        $stem = $mapCode !== '' ? $mapCode : pathinfo($origName, PATHINFO_FILENAME);
        $safeStem = strtolower((string)preg_replace('/[^a-zA-Z0-9_\-]/', '', $stem));
        if ($safeStem === '') {
            return ['ok' => false, 'message' => 'Bitte einen gültigen Map-Namen angeben (z. B. mp_crash).'];
        }

        if (!defined('MNC_UPLOADS')) {
            return ['ok' => false, 'message' => 'Upload-Verzeichnis ist nicht initialisiert.'];
        }
        $dir = rtrim((string)MNC_UPLOADS, '/\\') . DIRECTORY_SEPARATOR . 'gameservers' . DIRECTORY_SEPARATOR . 'maps';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $targetExt = $ext === 'jpeg' ? 'jpg' : $ext;
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $oldExt) {
            $oldPath = $dir . DIRECTORY_SEPARATOR . $safeStem . '.' . $oldExt;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        $dest = $dir . DIRECTORY_SEPARATOR . $safeStem . '.' . $targetExt;
        $moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $dest) : @copy($tmp, $dest);
        if (!$moved) {
            return ['ok' => false, 'message' => 'Map-Bild konnte nicht gespeichert werden.'];
        }

        return ['ok' => true, 'message' => 'Map-Vorschaubild für "' . $safeStem . '" wurde gespeichert.'];
    }

    /** Clean-Room Game-Badge SVG */
    public static function gameBadgeSvg(string $game): string
    {
        $low = strtolower($game);
        if (str_contains($low, 'duty 4') || str_contains($low, 'cod4')) {
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="34" height="34" aria-hidden="true">'
                . '<rect width="36" height="36" rx="7" fill="#0f291a"/>'
                . '<path d="M18 5 L29 10 V19 C29 25.5 24.3 30 18 32 C11.7 30 7 25.5 7 19 V10 Z" fill="none" stroke="#4ade80" stroke-width="2"/>'
                . '<text x="18" y="22" text-anchor="middle" fill="#ffffff" font-family="Segoe UI,Arial,sans-serif" font-size="10.5" font-weight="800">CoD4</text></svg>';
        }
        if (str_contains($low, 'duty') || str_contains($low, 'cod')) {
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="34" height="34" aria-hidden="true">'
                . '<rect width="36" height="36" rx="7" fill="#1e293b"/>'
                . '<polygon points="18,6 21,13 29,13 22.5,17.5 25,25 18,20.5 11,25 13.5,17.5 7,13 15,13" fill="none" stroke="#facc15" stroke-width="1.8"/>'
                . '<text x="18" y="33" text-anchor="middle" fill="#e2e8f0" font-family="Segoe UI,Arial,sans-serif" font-size="8.5" font-weight="800">CoD2</text></svg>';
        }
        if (str_contains($low, 'source') || str_contains($low, 'counter-strike') || str_contains($low, 'cs2')) {
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="34" height="34" aria-hidden="true">'
                . '<rect width="36" height="36" rx="7" fill="#1e3a5f"/>'
                . '<circle cx="18" cy="18" r="10" fill="none" stroke="#38bdf8" stroke-width="2"/>'
                . '<text x="18" y="22" text-anchor="middle" fill="#ffffff" font-family="Segoe UI,Arial,sans-serif" font-size="10" font-weight="800">SRC</text></svg>';
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="34" height="34" aria-hidden="true">'
            . '<rect width="36" height="36" rx="7" fill="#14532d"/>'
            . '<rect x="8" y="10" width="20" height="6" rx="2" fill="none" stroke="#86efac" stroke-width="2"/>'
            . '<rect x="8" y="20" width="20" height="6" rx="2" fill="none" stroke="#86efac" stroke-width="2"/>'
            . '<circle cx="12" cy="13" r="1.2" fill="#4ade80"/><circle cx="12" cy="23" r="1.2" fill="#4ade80"/></svg>';
    }

    /** Clean-Room Lucide-style UI-Icons (0 Emojis) */
    public static function svgIcon(string $name, int $size = 14): string
    {
        static $seq = 0;
        $seq++;
        $uid = 'gsv' . $seq;

        return match ($name) {
            'monitor' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" style="display:inline-block;vertical-align:middle;flex-shrink:0;">'
                . '<defs>'
                . '<linearGradient id="' . $uid . 'f" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#f1f5f9"/><stop offset="100%" stop-color="#94a3b8"/></linearGradient>'
                . '<linearGradient id="' . $uid . 's" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#334155"/><stop offset="100%" stop-color="#0f172a"/></linearGradient>'
                . '<linearGradient id="' . $uid . 'a" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#60a5fa"/><stop offset="100%" stop-color="#1d4ed8"/></linearGradient>'
                . '</defs>'
                . '<rect x="1.5" y="2.5" width="18" height="15.5" rx="2" fill="url(#' . $uid . 'f)" stroke="#64748b" stroke-width="1.2"/>'
                . '<rect x="3.4" y="4.6" width="14.2" height="11.3" rx="1" fill="url(#' . $uid . 's)" stroke="#1e293b" stroke-width="0.7"/>'
                . '<path d="M5.6 8.2L8.4 10.2L5.6 12.2" fill="none" stroke="#e2e8f0" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'
                . '<line x1="9.4" y1="12.3" x2="12.4" y2="12.3" stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round"/>'
                . '<path d="M11.5 16.5H16.6V13.4L22.5 18.2L16.6 23V19.9H11.5Z" fill="url(#' . $uid . 'a)" stroke="#1e3a8a" stroke-width="1.1" stroke-linejoin="round"/>'
                . '</svg>',
            'info' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" style="display:inline-block;vertical-align:middle;flex-shrink:0;">'
                . '<defs>'
                . '<linearGradient id="' . $uid . 'b" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#ffffff"/><stop offset="60%" stop-color="#e2e8f0"/><stop offset="100%" stop-color="#94a3b8"/></linearGradient>'
                . '<linearGradient id="' . $uid . 'd" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="#cbd5e1"/><stop offset="100%" stop-color="#64748b"/></linearGradient>'
                . '<radialGradient id="' . $uid . 'g" cx="35%" cy="30%" r="70%"><stop offset="0%" stop-color="#86efac"/><stop offset="60%" stop-color="#22c55e"/><stop offset="100%" stop-color="#15803d"/></radialGradient>'
                . '</defs>'
                . '<polygon points="4,4.2 10.2,1.8 19.6,3.6 19.6,21.2 10.2,22.4 4,19.4" fill="url(#' . $uid . 'b)" stroke="#64748b" stroke-width="1.2" stroke-linejoin="round"/>'
                . '<polygon points="4,4.2 10.2,1.8 10.2,22.4 4,19.4" fill="url(#' . $uid . 'd)" stroke="#64748b" stroke-width="1.05" stroke-linejoin="round"/>'
                . '<line x1="12.2" y1="6.4" x2="17.6" y2="7.2" stroke="#64748b" stroke-width="1.4" stroke-linecap="round"/>'
                . '<line x1="12.2" y1="9.6" x2="17.6" y2="10.2" stroke="#64748b" stroke-width="1.4" stroke-linecap="round"/>'
                . '<line x1="12.2" y1="12.8" x2="17.6" y2="13.2" stroke="#94a3b8" stroke-width="1.1" stroke-linecap="round"/>'
                . '<circle cx="15.4" cy="17.4" r="2.2" fill="url(#' . $uid . 'g)" stroke="#15803d" stroke-width="0.9"/>'
                . '</svg>',
            'target' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/></svg>',
            'signal' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 20h.01"/><path d="M7 20v-4"/><path d="M12 20v-8"/><path d="M17 20V8"/><path d="M22 4v16"/></svg>',
            'play' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6,4 20,12 6,20"/></svg>',
            'refresh' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>',
            'stop' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="5" y="5" width="14" height="14" rx="2"/></svg>',
            'upload' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>',
            'plus' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
            'settings' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
            'help' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
            'server' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="3" width="20" height="7" rx="2"/><rect x="2" y="14" width="20" height="7" rx="2"/><line x1="6" y1="6.5" x2="6.01" y2="6.5"/><line x1="6" y1="17.5" x2="6.01" y2="17.5"/></svg>',
            'alert' => '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
            default => '',
        };
    }

    /**
     * Gibt das einheitliche Clean-Room-Stylesheet für Frontend, Navbox, CoD Control & ACP aus (einmal pro Request).
     */
    public static function sharedCss(): string
    {
        return '<style>'
            . '.mnc-gsv-shell{display:flex;flex-direction:column;gap:14px;}'
            . '.mnc-gsv-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#0b3a22,#14532d 55%,#166534));color:#fff;padding:13px 16px;border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:nowrap;}'
            . '.mnc-gsv-hero>div:first-child{min-width:0;flex:1 1 auto;}'
            . '.mnc-gsv-kicker{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:var(--mnc-acp-top-sub,rgba(255,255,255,.78));font-weight:700;}'
            . '.mnc-gsv-hero h1,.mnc-gsv-hero h2{margin:2px 0 0;font-size:1.05rem;color:#fff;line-height:1.25;}'
            . '.mnc-gsv-hero-act{display:flex;align-items:center;gap:6px;flex-wrap:nowrap;flex-shrink:0;}'
            . '.mnc-gsv-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;border:1px solid transparent;white-space:nowrap;line-height:1.35;}'
            . '.mnc-gsv-pill.is-white{background:#fff;color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));border-color:var(--mnc-tint-border,#bbf7d0);}'
            . '.mnc-gsv-pill.is-accent{background:var(--mnc-primary-soft,#ecfdf5);color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));border-color:var(--mnc-tint-border,#86efac);}'
            . '.mnc-gsv-pill.is-ok{background:#ecfdf5;color:#15803d;border-color:#86efac;}'
            . '.mnc-gsv-pill.is-err{background:#fef2f2;color:#b91c1c;border-color:#fecaca;}'
            . '.mnc-gsv-pill.is-std{background:var(--mnc-surface-alt,#f1f5f9);color:var(--mnc-text,#334155);border-color:var(--mnc-border,#cbd5e1);}'
            . '.mnc-gsv-pill.is-blue{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe;}'
            . '.mnc-gsv-pill.is-warn{background:#fffbeb;color:#b45309;border-color:#fde68a;}'
            . '.mnc-gsv-dot{width:8px;height:8px;border-radius:50%;display:inline-block;background:currentColor;}'
            . '.mnc-gsv-hbtn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.35);color:#fff !important;text-decoration:none !important;}'
            . '.mnc-gsv-hbtn:hover{background:rgba(255,255,255,.26);}'
            . '.mnc-gsv-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;}'
            . '.mnc-gsv-kpi{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e2d9));border-left:3px solid #64748b;border-radius:9px;padding:12px 10px;text-align:center;}'
            . '.mnc-gsv-kpi.is-ok{border-left-color:var(--mnc-tint-accent,var(--mnc-primary,#16a34a));}.mnc-gsv-kpi.is-ok .mnc-gsv-kpi-v{color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));}'
            . '.mnc-gsv-kpi.is-err{border-left-color:#dc2626;}.mnc-gsv-kpi.is-err .mnc-gsv-kpi-v{color:#b91c1c;}'
            . '.mnc-gsv-kpi.is-warn{border-left-color:#d97706;}.mnc-gsv-kpi.is-warn .mnc-gsv-kpi-v{color:#b45309;}'
            . '.mnc-gsv-kpi-v{font-size:1.35rem;font-weight:800;line-height:1.2;color:var(--mnc-text,#0f172a);}'
            . '.mnc-gsv-kpi-l{font-size:10.5px;text-transform:uppercase;letter-spacing:.05em;color:var(--mnc-muted,#64748b);font-weight:700;margin-top:3px;}'
            . '.mnc-gsv-card{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e2d9));border-left:4px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));border-radius:10px;padding:12px 14px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;}'
            . '.mnc-gsv-card.is-off{border-left-color:#dc2626;}'
            . '.mnc-gsv-card-l{display:flex;align-items:center;gap:12px;min-width:0;flex:1 1 300px;}'
            . '.mnc-gsv-gbadge{width:46px;height:46px;border-radius:8px;background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#cbd5e1);display:flex;align-items:center;justify-content:center;flex-shrink:0;}'
            . '.mnc-gsv-card-r{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}'
            . '.mnc-gsv-mono{font-family:Consolas,monospace;font-size:11.5px;background:var(--mnc-surface-alt,#f1f5f9);border:1px solid var(--mnc-border,#cbd5e1);padding:2px 8px;border-radius:6px;display:inline-block;}'
            . '.mnc-gsv-pbar{width:140px;}'
            . '.mnc-gsv-pbar-top{display:flex;justify-content:space-between;font-size:11.5px;font-weight:700;margin-bottom:4px;}'
            . '.mnc-gsv-pbar-tr{height:7px;background:var(--mnc-border,#e2e8f0);border-radius:999px;overflow:hidden;}'
            . '.mnc-gsv-pbar-fi{height:100%;background:var(--mnc-btn-grad,linear-gradient(90deg,var(--mnc-primary,#16a34a),var(--mnc-accent,#22c55e)));}'
            . '.mnc-gsv-det-ban{background:var(--mnc-tint-head,var(--mnc-surface-2,#e7f3ea));border:1px solid var(--mnc-tint-border,var(--mnc-border,#b7d7c2));border-radius:8px;padding:10px 14px;text-align:center;font-size:1.05rem;font-weight:800;}'
            . '.mnc-gsv-det-grid{display:grid;grid-template-columns:minmax(260px,330px) minmax(0,1fr);gap:16px;align-items:stretch;}'
            . '.mnc-gsv-det-map{background:var(--mnc-surface-alt,#e2ebe5);border:1px solid var(--mnc-border,#cbd5e1);border-radius:8px;padding:16px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;}'
            . '.mnc-gsv-mapimg-wrap{position:relative;overflow:hidden;border-radius:7px;border:1px solid #94a3b8;background:#0f172a;}'
            . '.mnc-gsv-mapimg-wrap img{width:100%;height:100%;object-fit:cover;display:block;}'
            . '.mnc-gsv-mapimg-cap{position:absolute;left:0;right:0;bottom:0;padding:4px 8px;background:rgba(2,6,23,.72);color:#fff;font-size:11px;font-weight:700;}'
            . '.mnc-gsv-infotbl{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-gsv-infotbl tr{border-bottom:1px solid var(--mnc-border,#e2e8f0);}'
            . '.mnc-gsv-infotbl td{padding:6px 10px;}'
            . '.mnc-gsv-infotbl td:first-child{width:195px;font-weight:600;color:var(--mnc-muted,#475569);}'
            . '.mnc-gsv-plhead{background:var(--mnc-tint-head,var(--mnc-surface-2,#e7f3ea));border:1px solid var(--mnc-tint-border,var(--mnc-border,#b7d7c2));border-radius:8px 8px 0 0;padding:8px 12px;text-align:center;font-weight:700;}'
            . '.mnc-gsv-nb-srv{text-align:center;padding-bottom:9px;margin-bottom:9px;border-bottom:1px dashed var(--mnc-border,#cbd5e1);}'
            . '.mnc-gsv-nb-srv:last-of-type{border-bottom:0;margin-bottom:4px;padding-bottom:4px;}'
            . '.mnc-gsv-nb-t{font-weight:700;font-size:11.5px;margin-bottom:6px;line-height:1.3;}'
            . '.mnc-gsv-nb-act{display:flex;align-items:center;justify-content:center;gap:6px;margin:5px 0;font-size:11px;font-weight:600;}'
            . '.mnc-gsv-nb-meta{width:100%;font-size:11px;text-align:left;border-collapse:collapse;}'
            . '.mnc-gsv-nb-meta td{padding:1px 2px;}'
            . '.mnc-gsv-nb-meta td:first-child{font-weight:700;width:54px;color:var(--mnc-muted,#475569);}'
            . '.mnc-gsv-nb-foot{text-align:center;display:flex;flex-direction:column;gap:5px;align-items:center;margin-top:4px;}'
            . '.mnc-gctrl-srvbar{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}'
            . '.mnc-gctrl-pick{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-radius:10px;padding:10px 13px;display:flex;justify-content:space-between;align-items:center;gap:8px;text-decoration:none !important;color:inherit !important;}'
            . '.mnc-gctrl-pick.is-active{border:2px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));background:var(--mnc-primary-soft,#f0fdf4);}'
            . '.mnc-gctrl-strip{display:flex;justify-content:space-between;align-items:center;gap:8px 10px;flex-wrap:wrap;padding:6px 0 8px;border-bottom:1px solid var(--mnc-border,#e2e8f0);}'
            . '.mnc-gctrl-tabs{display:flex;gap:6px;flex-wrap:wrap;}'
            . '.mnc-gctrl-tab{padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid var(--mnc-border,#cbd5e1);background:var(--mnc-surface,#fff);color:var(--mnc-text,#334155) !important;text-decoration:none !important;}'
            . '.mnc-gctrl-tab.is-active{background:var(--mnc-tint-accent,var(--mnc-primary,#15803d));border-color:var(--mnc-primary-hover,#14532d);color:#fff !important;}'
            . '.mnc-gctrl-power{display:flex;gap:6px;flex-wrap:wrap;}'
            . '.mnc-gctrl-pbtn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;cursor:pointer;border:1px solid transparent;}'
            . '.mnc-gctrl-pbtn.is-start{background:#ecfdf5;border-color:#86efac;color:#15803d;}'
            . '.mnc-gctrl-pbtn.is-restart{background:#fffbeb;border-color:#fde68a;color:#b45309;}'
            . '.mnc-gctrl-pbtn.is-stop{background:#fef2f2;border-color:#fecaca;color:#b91c1c;}'
            . '.mnc-gctrl-livegrid{display:grid;grid-template-columns:162px minmax(0,1fr);gap:12px;align-items:stretch;}'
            . '.mnc-gctrl-mapshot{position:relative;border-radius:10px;overflow:hidden;border:2px solid var(--mnc-tint-accent,var(--mnc-primary,#166534));background:#0f172a;display:flex;align-items:center;justify-content:center;min-height:118px;}'
            . '.mnc-gctrl-mapshot a{display:block !important;width:100%;height:100%;}'
            . '.mnc-gctrl-mapshot img,.mnc-gctrl-mapshot svg{width:100% !important;height:100% !important;object-fit:cover;border-radius:0 !important;box-shadow:none !important;}'
            . '.mnc-gctrl-mapcap{position:absolute;left:6px;bottom:6px;padding:2px 7px;border-radius:5px;background:rgba(2,6,23,.82);color:#fff;font-size:11px;font-weight:700;font-family:Consolas,monospace;}'
            . '.mnc-gctrl-kpi2x2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}'
            . '.mnc-gctrl-panel{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-radius:10px;overflow:hidden;}'
            . '.mnc-gctrl-phead{background:var(--mnc-tint-head,var(--mnc-surface-alt,#f3f8f4));border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e2d9));padding:9px 13px;font-weight:700;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-gctrl-pbody{padding:11px 13px;display:flex;flex-direction:column;gap:9px;}'
            . '.mnc-gctrl-cols{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;}'
            . '.mnc-gctrl-row{display:flex;gap:7px;align-items:center;flex-wrap:wrap;}'
            . '.mnc-gctrl-btn-prim{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:999px;font-size:12px;font-weight:700;background:var(--mnc-btn-grad,var(--mnc-primary,#15803d));border:1px solid var(--mnc-primary-hover,#14532d);color:#fff !important;cursor:pointer;white-space:nowrap;}'
            . '.mnc-gctrl-btn-prim:hover{filter:brightness(1.07);}'
            . '.mnc-gctrl-btn-sec{display:inline-flex;align-items:center;gap:5px;padding:6px 11px;border-radius:8px;font-size:12px;font-weight:700;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);color:var(--mnc-text,#1e293b) !important;cursor:pointer;white-space:nowrap;text-decoration:none !important;}'
            . '.mnc-gctrl-btn-sec:hover{border-color:var(--mnc-tint-accent,var(--mnc-primary,#16a34a));color:var(--mnc-tint-ink,var(--mnc-primary,#15803d)) !important;}'
            . '.mnc-gctrl-term{background:#0f172a;color:#a7f3d0;font-family:Consolas,monospace;font-size:12px;padding:12px 14px;border-radius:8px;white-space:pre-wrap;overflow:auto;max-height:320px;}'
            . '.mnc-gctrl-pkglist{display:flex;flex-wrap:wrap;gap:6px;}'
            . '.mnc-gctrl-pkgchip{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;font-size:11.5px;font-weight:600;background:var(--mnc-surface-alt,#f1f5f9);border:1px solid var(--mnc-border,#cbd5e1);}'
            . '.mnc-gctrl-pkgchip.is-active{background:var(--mnc-primary-soft,#dcfce7);border-color:var(--mnc-tint-accent,var(--mnc-primary,#86efac));color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));}'
            . '.mnc-gctrl-days{display:flex;gap:6px;flex-wrap:wrap;}'
            . '.mnc-gctrl-day{display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:6px;border:1px solid var(--mnc-border,#cbd5e1);font-size:12px;font-weight:600;cursor:pointer;}'
            . '.mnc-gsv-qcards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;}'
            . '.mnc-gsv-qcard{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:10px;background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#cbd5e1));border-left:4px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));text-decoration:none !important;color:inherit !important;}'
            . '.mnc-gsv-qcard:hover{border-color:var(--mnc-tint-accent,var(--mnc-primary,#16a34a));}'
            . '.mnc-gsv-qico{width:38px;height:38px;border-radius:9px;background:var(--mnc-primary-soft,#ecfdf5);color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));display:flex;align-items:center;justify-content:center;flex-shrink:0;}'
            . '.mnc-gsv-modgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;padding:12px;}'
            . '.mnc-gsv-modcard{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#cbd5e1));border-top:3px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));border-radius:9px;padding:10px 12px;display:flex;flex-direction:column;gap:6px;}'
            . '.mnc-gsv-modchips{display:flex;flex-wrap:wrap;gap:4px;}'
            . '.mnc-gsv-modchip{font-size:11px;padding:2px 7px;border-radius:5px;background:var(--mnc-surface-alt,#f8fafc);border:1px solid var(--mnc-border,#e2e8f0);}'
            . '.mnc-gsv-acphead{background:var(--mnc-header-bg,linear-gradient(135deg,#0f3d23,#14532d));color:#fff;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}'
            . '.mnc-gsv-cgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;}'
            . '.mnc-gsv-ccard{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#cbd5e1);border-radius:10px;overflow:hidden;display:flex;flex-direction:column;}'
            . '.mnc-gsv-ccard-h{padding:9px 12px;background:var(--mnc-surface-alt,#f3f8f4);border-bottom:1px solid var(--mnc-border,#d5e2d9);display:flex;justify-content:space-between;align-items:center;gap:8px;}'
            . '.mnc-gsv-ccard-stage{background:#111815;padding:14px;display:flex;justify-content:center;align-items:center;min-height:190px;}'
            . '.mnc-gsv-ccard-meta{padding:10px 12px;display:flex;flex-direction:column;gap:6px;font-size:12px;}'
            . '.mnc-gsv-ccard-row{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:3px 0;border-bottom:1px solid var(--mnc-border,#eef2f0);}'
            . '.mnc-gsv-ccard-foot{padding:10px 12px;display:flex;gap:8px;flex-wrap:wrap;border-top:1px solid var(--mnc-border,#eef2f0);background:var(--mnc-surface-alt,#fafcfa);}'
            . '@media(max-width:860px){.mnc-gsv-hero,.mnc-gsv-hero-act{flex-wrap:wrap;}.mnc-gsv-kpis,.mnc-gsv-det-grid,.mnc-gctrl-srvbar,.mnc-gctrl-livegrid,.mnc-gctrl-cols,.mnc-gsv-qcards,.mnc-gsv-cgrid{grid-template-columns:1fr;}.mnc-gctrl-kpi2x2{grid-template-columns:1fr 1fr;}}'
            . '</style>';
    }
}
