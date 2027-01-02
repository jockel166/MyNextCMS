<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\UsermapOsm;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Flags;
use PDO;

/**
 * Zentrale Geschäftslogik für AddOn #10 „Usermap 2.0 (OpenStreetMap)“ (100 % Clean-Room, 0 Core-Patches).
 * Verwaltet Städte (109), Länder-Zuordnungen (37), D-A-CH PLZ-Koordinaten (11.482), manuelle Pins & Profilfeld-PLZ-Auslesung.
 */
final class UsermapService
{
    public const string TABLE_PINS      = 'plug_usermap_pins';
    public const string TABLE_CITIES    = 'plug_usermap_cities';
    public const string TABLE_COUNTRIES = 'plug_usermap_countries';
    public const string TABLE_DATA      = 'plug_usermap_data';

    public const string CONFIG_GROUP = 'plugin_usermap_osm';
    public const string CONFIG_KEY   = 'plug_usermap_config';

    /** @var \WeakMap<Database, bool>|null */
    private static ?\WeakMap $schemaEnsured = null;

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_usermap')) {
            return;
        }
        if (self::$schemaEnsured === null) {
            self::$schemaEnsured = new \WeakMap();
        }
        if (isset(self::$schemaEnsured[$db])) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_pins` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL UNIQUE,
                city TEXT NOT NULL DEFAULT '',
                country TEXT NOT NULL DEFAULT 'DE',
                lat REAL NOT NULL DEFAULT 0,
                lon REAL NOT NULL DEFAULT 0,
                updated_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_cities` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL DEFAULT '',
                country TEXT NOT NULL DEFAULT 'DE',
                plz INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_countries` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                map_from TEXT NOT NULL DEFAULT '',
                map_to TEXT NOT NULL DEFAULT 'DE'
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_data` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                plz INTEGER NOT NULL DEFAULT 0,
                countrycode TEXT NOT NULL DEFAULT 'DE',
                country TEXT NOT NULL DEFAULT 'Germany',
                x INTEGER NOT NULL DEFAULT 0,
                y INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_pins` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `city` VARCHAR(100) NOT NULL DEFAULT '',
                `country` VARCHAR(64) NOT NULL DEFAULT 'DE',
                `lat` DECIMAL(9,6) NOT NULL DEFAULT 0.000000,
                `lon` DECIMAL(9,6) NOT NULL DEFAULT 0.000000,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_user` (`user_id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_cities` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(250) NOT NULL DEFAULT '',
                `country` VARCHAR(4) NOT NULL DEFAULT 'DE',
                `plz` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_country_plz` (`country`, `plz`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_countries` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `map_from` VARCHAR(32) NOT NULL DEFAULT '',
                `map_to` VARCHAR(4) NOT NULL DEFAULT 'DE',
                PRIMARY KEY (`id`),
                KEY `idx_map_from` (`map_from`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_usermap_data` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `plz` INT UNSIGNED NOT NULL DEFAULT 0,
                `countrycode` VARCHAR(4) NOT NULL DEFAULT 'DE',
                `country` VARCHAR(32) NOT NULL DEFAULT 'Germany',
                `x` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `y` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_plz_cc` (`plz`, `countrycode`)
            ) {$eng};");
        }

        self::$schemaEnsured[$db] = true;
        self::seedBaseCountriesIfEmpty($db);
        $db->markSchemaChecked('plug_usermap');
    }

    public static function dropSchema(Database $db): void
    {
        foreach ([self::TABLE_DATA, self::TABLE_COUNTRIES, self::TABLE_CITIES, self::TABLE_PINS] as $t) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table($t));
        }
        if (self::$schemaEnsured !== null) {
            unset(self::$schemaEnsured[$db]);
        }
    }

    private static function seedBaseCountriesIfEmpty(Database $db): void
    {
        $t = $db->table(self::TABLE_COUNTRIES);
        $cnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$t}") ?? 0);
        if ($cnt > 0) {
            return;
        }
        $base = [
            ['DE', 'DE'], ['DEU', 'DE'], ['ger', 'DE'], ['Germany', 'DE'], ['Deutschland', 'DE'],
            ['AT', 'AT'], ['AUT', 'AT'], ['aut', 'AT'], ['Austria', 'AT'], ['Österreich', 'AT'],
            ['CH', 'CH'], ['CHE', 'CH'], ['ch', 'CH'], ['Switzerland', 'CH'], ['Schweiz', 'CH'],
        ];
        foreach ($base as [$from, $to]) {
            $db->execute("INSERT INTO {$t} (map_from, map_to) VALUES (?, ?)", [$from, $to]);
        }
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'field_id'     => 0, // 0 = automatische Erkennung anhand field_key/label ("plz" / "Postleitzahl")
            'map_height'   => 540,
            'default_zoom' => 6,
            'show_cities'  => 1,
            'show_guests'  => 1,
            'role_titles'  => [], // Optional individuelle Legenden-Bezeichnungen je role_slug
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
        $merged['map_height'] = max(360, min(900, (int)($merged['map_height'] ?? 540)));
        $merged['default_zoom'] = max(5, min(12, (int)($merged['default_zoom'] ?? 6)));
        $merged['show_cities'] = !empty($merged['show_cities']) ? 1 : 0;
        $merged['show_guests'] = !empty($merged['show_guests']) ? 1 : 0;
        if (!is_array($merged['role_titles'] ?? null)) {
            $merged['role_titles'] = [];
        }
        return $merged;
    }

    /** @param array<string, mixed> $cfg */
    public static function saveConfig(Database $db, Config $config, array $cfg): void
    {
        $config->save($db, self::CONFIG_KEY, array_merge(self::defaultConfig(), $cfg), self::CONFIG_GROUP);
    }

    public static function csrfInput(): string
    {
        return '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . Security::escape(Security::csrfToken()) . '">';
    }

    /**
     * Affine Transformation klassischer D-A-CH-Kartenkoordinaten (x, y) in WGS84-GPS (lat, lng).
     *
     * @return array{lat: float, lng: float}
     */
    public static function xyToLatLng(int|float $x, int|float $y): array
    {
        $xf = (float)$x;
        $yf = (float)$y;
        $lat = 55.00466953 - 0.00000135 * $xf - 0.00510156 * $yf;
        $lng =  5.81200799 + 0.00813843 * $xf - 0.00001440 * $yf;
        return ['lat' => round($lat, 5), 'lng' => round($lng, 5)];
    }

    /**
     * Umkehrfunktion GPS (lat, lng) -> (x, y) für neue PLZ-Koordinaten im ACP.
     *
     * @return array{x: int, y: int}
     */
    public static function latLngToXy(float $lat, float $lng): array
    {
        $dLat = $lat - 55.00466953;
        $dLng = $lng - 5.81200799;
        $det  = (-0.00000135 * -0.00001440) - (-0.00510156 * 0.00813843);
        $x    = ($dLat * -0.00001440 - -0.00510156 * $dLng) / $det;
        $y    = (-0.00000135 * $dLng - $dLat * 0.00813843) / $det;
        return [
            'x' => max(0, min(65535, (int)round($x))),
            'y' => max(0, min(65535, (int)round($y))),
        ];
    }

    /**
     * Normalisiert eine PLZ (z. B. "04109", "D-23566", "1010") auf int + Anzeige-Label.
     *
     * @return array{int: int, label: string}
     */
    public static function parsePlz(string $raw): array
    {
        $clean = trim($raw);
        if ($clean === '') {
            return ['int' => 0, 'label' => ''];
        }
        if (preg_match('/\b(\d{4,5})\b/', $clean, $m) === 1) {
            return ['int' => (int)$m[1], 'label' => $m[1]];
        }
        return ['int' => 0, 'label' => ''];
    }

    /**
     * Ermittelt die aktive Profilfeld-ID für die Postleitzahl (Konfiguration oder Auto-Erkennung).
     *
     * @param array<string, mixed> $cfg
     */
    public static function resolvePlzFieldId(Database $db, array $cfg): int
    {
        $configured = (int)($cfg['field_id'] ?? 0);
        $tPf = $db->table('profile_fields');
        if ($configured > 0) {
            $ex = $db->fetchValue("SELECT id FROM {$tPf} WHERE id = ? LIMIT 1", [$configured]);
            if ($ex !== null) {
                return (int)$ex;
            }
        }
        $rows = $db->fetchAll("SELECT id, field_key, label FROM {$tPf} ORDER BY sorting ASC, id ASC");
        foreach ($rows as $r) {
            $k = mb_strtolower((string)$r['field_key'] . ' ' . (string)$r['label'], 'UTF-8');
            if (str_contains($k, 'plz') || str_contains($k, 'postleitzahl') || str_contains($k, 'zip')) {
                return (int)$r['id'];
            }
        }
        return 0;
    }

    /**
     * Liefert geordnete Rollen-Metadaten inkl. dynamischer ACP-Statusfarben & optionaler Legenden-Titel.
     *
     * @param array<string, mixed> $cfg
     * @return array<string, array{slug: string, label: string, color: string, order: int}>
     */
    public static function roleMetaMap(App $app, array $cfg): array
    {
        $customTitles = is_array($cfg['role_titles'] ?? null) ? $cfg['role_titles'] : [];
        $out = [];
        try {
            $roles = $app->roles()->all();
            usort($roles, static fn(array $a, array $b): int => (int)($b['level'] ?? $b['rank_order'] ?? 0) <=> (int)($a['level'] ?? $a['rank_order'] ?? 0));
            $idx = 0;
            foreach ($roles as $r) {
                $slug = strtolower(trim((string)($r['slug'] ?? '')));
                if ($slug === '' || $slug === 'guest' || $slug === 'banned') {
                    continue;
                }
                $isMain = ($slug === 'mainadmin');
                $col = $app->statusColors()->colorFor($slug, $isMain);
                if ($col === '') {
                    $col = '#475569';
                }
                $lbl = trim((string)($customTitles[$slug] ?? ''));
                if ($lbl === '') {
                    $lbl = (string)($r['label'] ?? ucfirst($slug));
                }
                $out[$slug] = ['slug' => $slug, 'label' => $lbl, 'color' => $col, 'order' => $idx++];
            }
        } catch (\Throwable) {
            $fallback = [
                'admin'  => ['Administratoren', '#dc2626'],
                'mod'    => ['Moderatoren', '#2563eb'],
                'member' => ['Mitglieder', '#16a34a'],
                'user'   => ['Benutzer', '#475569'],
            ];
            $idx = 0;
            foreach ($fallback as $slug => [$lbl, $col]) {
                $out[$slug] = ['slug' => $slug, 'label' => $lbl, 'color' => $col, 'order' => $idx++];
            }
        }
        return $out;
    }

    /**
     * Lädt alle kartierbaren Mitglieder (Profilfeld-PLZ + optionale manuelle Pins) & Referenz-Städte in Bulk-Queries.
     *
     * @param array<string, mixed> $cfg
     * @return array{clusters: list<array<string, mixed>>, users: list<array<string, mixed>>, cities: list<array<string, mixed>>, roleCounts: array<string, int>, roleMeta: array<string, array{slug: string, label: string, color: string, order: int}>, totalUsers: int}
     */
    public static function loadMapPayload(App $app, array $cfg): array
    {
        $db = $app->db();
        self::ensureSchema($db);

        $tUsers     = $db->table('users');
        $tUfv       = $db->table('user_field_values');
        $tPins      = $db->table(self::TABLE_PINS);
        $tCities    = $db->table(self::TABLE_CITIES);
        $tCountries = $db->table(self::TABLE_COUNTRIES);
        $tData      = $db->table(self::TABLE_DATA);

        // 1. Länder-Mappings laden
        $countryMap = ['de' => 'DE', 'deu' => 'DE', 'ger' => 'DE', 'at' => 'AT', 'aut' => 'AT', 'ch' => 'CH', 'che' => 'CH'];
        foreach ($db->fetchAll("SELECT map_from, map_to FROM {$tCountries}") as $mr) {
            $k = mb_strtolower(trim((string)$mr['map_from']), 'UTF-8');
            if ($k !== '') {
                $countryMap[$k] = strtoupper(trim((string)$mr['map_to']));
            }
        }

        $roleMeta = self::roleMetaMap($app, $cfg);
        $rawUsers = [];
        $plzInts = [];
        $seenUserIds = [];

        // 2. Profilfeld-PLZ-Mitglieder laden
        $plzFieldId = self::resolvePlzFieldId($db, $cfg);
        if ($plzFieldId > 0) {
            $uRows = $db->fetchAll(
                "SELECT u.id, u.username, u.role_slug, u.is_main_admin, u.country_code, u.region, u.avatar_path, v.field_value AS raw_plz
                 FROM {$tUsers} u
                 INNER JOIN {$tUfv} v ON v.user_id = u.id AND v.field_id = ?
                 WHERE u.status = 1 AND TRIM(v.field_value) <> ''
                 ORDER BY u.username ASC",
                [$plzFieldId]
            );
            foreach ($uRows as $ur) {
                $parsed = self::parsePlz((string)($ur['raw_plz'] ?? ''));
                if ($parsed['int'] <= 0) {
                    continue;
                }
                $ccRaw = mb_strtolower(trim((string)($ur['country_code'] ?? '')), 'UTF-8');
                $regRaw = mb_strtolower(trim((string)($ur['region'] ?? '')), 'UTF-8');
                $cc = $countryMap[$ccRaw] ?? ($countryMap[$regRaw] ?? 'DE');
                if (str_starts_with(strtoupper((string)($ur['country_code'] ?? '')), 'AT') || str_starts_with(strtoupper((string)($ur['region'] ?? '')), 'AT-')) {
                    $cc = 'AT';
                } elseif (str_starts_with(strtoupper((string)($ur['country_code'] ?? '')), 'CH')) {
                    $cc = 'CH';
                }
                $rawUsers[] = [
                    'id'           => (int)$ur['id'],
                    'nick'         => (string)$ur['username'],
                    'role_slug'    => strtolower(trim((string)($ur['role_slug'] ?: 'user'))),
                    'is_main_admin'=> !empty($ur['is_main_admin']),
                    'country'      => $cc,
                    'country_code' => (string)($ur['country_code'] ?? ''),
                    'region'       => (string)($ur['region'] ?? ''),
                    'avatar_path'  => trim((string)($ur['avatar_path'] ?? '')),
                    'plz_int'      => $parsed['int'],
                    'plz_lbl'      => $parsed['label'],
                    'city'         => '',
                    'lat'          => null,
                    'lng'          => null,
                ];
                $plzInts[$parsed['int']] = true;
                $seenUserIds[(int)$ur['id']] = true;
            }
        }

        // 3. PLZ-Koordinaten in einem Rutsch auflösen
        $coordLookup = [];
        $coordFallback = [];
        if ($plzInts !== []) {
            $inList = implode(',', array_map('intval', array_keys($plzInts)));
            foreach ($db->fetchAll("SELECT plz, countrycode, x, y FROM {$tData} WHERE plz IN ({$inList})") as $dr) {
                $pInt = (int)$dr['plz'];
                $cc = strtoupper((string)$dr['countrycode']);
                $gps = self::xyToLatLng((int)$dr['x'], (int)$dr['y']);
                $coordLookup[$cc . '_' . $pInt] = $gps;
                if (!isset($coordFallback[$pInt])) {
                    $coordFallback[$pInt] = $gps;
                }
            }
        }

        // 4. Manuelle Pins aus mnc_plug_usermap_pins ergänzen (falls Nutzer dort eingetragen & noch nicht via PLZ erfasst)
        $pinRows = $db->fetchAll(
            "SELECT p.*, u.username, u.role_slug, u.is_main_admin, u.country_code, u.region, u.avatar_path
             FROM {$tPins} p
             INNER JOIN {$tUsers} u ON u.id = p.user_id
             WHERE u.status = 1
             ORDER BY p.city ASC, u.username ASC"
        );
        foreach ($pinRows as $pr) {
            $uid = (int)$pr['user_id'];
            if (isset($seenUserIds[$uid])) {
                continue;
            }
            $rawUsers[] = [
                'id'           => $uid,
                'nick'         => (string)$pr['username'],
                'role_slug'    => strtolower(trim((string)($pr['role_slug'] ?: 'user'))),
                'is_main_admin'=> !empty($pr['is_main_admin']),
                'country'      => strtoupper(trim((string)($pr['country'] ?: 'DE'))),
                'country_code' => (string)($pr['country_code'] ?: $pr['country'] ?: 'DE'),
                'region'       => (string)($pr['region'] ?? ''),
                'avatar_path'  => trim((string)($pr['avatar_path'] ?? '')),
                'plz_int'      => 0,
                'plz_lbl'      => (string)($pr['city'] ?? ''),
                'city'         => (string)($pr['city'] ?? ''),
                'lat'          => (float)$pr['lat'],
                'lng'          => (float)$pr['lon'],
            ];
            $seenUserIds[$uid] = true;
        }

        // 5. Cluster + Rollen-Zähler + zentrale CMS-SVG-Flaggen zusammenbauen
        $clusters = [];
        $usersList = [];
        $roleCounts = [];

        foreach ($rawUsers as $u) {
            if ($u['lat'] !== null && $u['lng'] !== null) {
                $gps = ['lat' => (float)$u['lat'], 'lng' => (float)$u['lng']];
                $key = 'PIN_' . round($gps['lat'], 3) . '_' . round($gps['lng'], 3);
            } else {
                $key = $u['country'] . '_' . $u['plz_int'];
                $gps = $coordLookup[$key] ?? ($coordFallback[$u['plz_int']] ?? null);
                if ($gps === null) {
                    continue;
                }
            }

            $rSlug = $u['role_slug'];
            if ($u['is_main_admin'] && isset($roleMeta['mainadmin'])) {
                $rSlug = 'mainadmin';
            }
            if ($rSlug === 'mainadmin' && isset($roleMeta['admin']) && ($roleMeta['mainadmin']['label'] ?? '') === ($roleMeta['admin']['label'] ?? '')) {
                $rSlug = 'admin';
            }
            if (!isset($roleMeta[$rSlug])) {
                $rSlug = isset($roleMeta['user']) ? 'user' : (array_key_first($roleMeta) ?? 'user');
            }
            $meta = $roleMeta[$rSlug] ?? ['slug' => $rSlug, 'label' => ucfirst($rSlug), 'color' => '#475569', 'order' => 99];
            $roleCounts[$rSlug] = ($roleCounts[$rSlug] ?? 0) + 1;

            $flagSvg = Flags::forUser([
                'country_code' => $u['country_code'] !== '' ? $u['country_code'] : $u['country'],
                'region'       => $u['region'],
            ], 18);

            $avUrl = '';
            if ($u['avatar_path'] !== '' && !str_contains($u['avatar_path'], '..')) {
                $avUrl = $u['avatar_path'];
            }

            $uItem = [
                'id'      => $u['id'],
                'nick'    => $u['nick'],
                'role'    => $rSlug,
                'color'   => $meta['color'],
                'rlabel'  => $meta['label'],
                'plz'     => $u['plz_lbl'],
                'city'    => $u['city'],
                'country' => $u['country'],
                'avatar'  => $avUrl,
                'flagSvg' => $flagSvg,
                'lat'     => $gps['lat'],
                'lng'     => $gps['lng'],
            ];
            $usersList[] = $uItem;

            if (!isset($clusters[$key])) {
                $clusters[$key] = [
                    'key'     => $key,
                    'plz'     => $u['plz_lbl'],
                    'city'    => $u['city'],
                    'country' => $u['country'],
                    'lat'     => $gps['lat'],
                    'lng'     => $gps['lng'],
                    'users'   => [],
                ];
            }
            $clusters[$key]['users'][] = $uItem;
        }

        // 6. Referenz-Städte laden
        $cities = [];
        $cRows = $db->fetchAll(
            "SELECT c.name, c.country, MIN(c.plz) AS plz, MIN(d.x) AS x, MIN(d.y) AS y
             FROM {$tCities} c
             INNER JOIN {$tData} d ON d.plz = c.plz AND d.countrycode = c.country
             GROUP BY c.name, c.country
             ORDER BY c.name ASC"
        );
        foreach ($cRows as $cr) {
            $gps = self::xyToLatLng((int)$cr['x'], (int)$cr['y']);
            $cities[] = [
                'name'    => (string)$cr['name'],
                'country' => (string)$cr['country'],
                'plz'     => (string)$cr['plz'],
                'lat'     => $gps['lat'],
                'lng'     => $gps['lng'],
            ];
        }

        return [
            'clusters'   => array_values($clusters),
            'users'      => $usersList,
            'cities'     => $cities,
            'roleCounts' => $roleCounts,
            'roleMeta'   => $roleMeta,
            'totalUsers' => count($usersList),
        ];
    }
}
