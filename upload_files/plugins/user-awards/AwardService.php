<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\UserAwards;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Icons;
use PDO;

/**
 * Zentrale Geschäftslogik für AddOn #11 „User Awards 2.0“ (100 % Clean-Room, 0 Core-Patches).
 * Verwaltet Awards (inkl. Bild-Upload oder 3D-SVG-Fallback, Sortierung, Aktiv/Gesperrt, Edit-Historie),
 * Verleihungen pro Mitglied, Forum-Award-Auswahl sowie die 7 Original-Konfigurationsoptionen.
 */
final class AwardService
{
    public const string TABLE_AWARDS = 'plug_awards';
    public const string TABLE_GRANTS = 'plug_user_awards';
    public const string TABLE_FORUM  = 'plug_user_award_forum';

    public const string CONFIG_GROUP = 'plugin_user_awards';
    public const string CONFIG_KEY   = 'plug_user_awards_config';

    /** @var \WeakMap<Database, bool>|null */
    private static ?\WeakMap $schemaEnsured = null;

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_user_awards')) {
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
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_awards` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                icon_name TEXT NOT NULL DEFAULT 'shield',
                badge_color TEXT NOT NULL DEFAULT '10b981',
                is_active INTEGER NOT NULL DEFAULT 1,
                sorting INTEGER NOT NULL DEFAULT 0,
                image_file TEXT NOT NULL DEFAULT '',
                image_orig_name TEXT NOT NULL DEFAULT '',
                image_width INTEGER NOT NULL DEFAULT 0,
                image_height INTEGER NOT NULL DEFAULT 0,
                image_size INTEGER NOT NULL DEFAULT 0,
                link_url TEXT NOT NULL DEFAULT '',
                created_by INTEGER NOT NULL DEFAULT 0,
                created_by_name TEXT NOT NULL DEFAULT '',
                updated_by INTEGER NOT NULL DEFAULT 0,
                updated_by_name TEXT NOT NULL DEFAULT '',
                updated_at INTEGER NOT NULL DEFAULT 0,
                edit_count INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_user_awards` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                award_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                reason TEXT NOT NULL DEFAULT '',
                awarded_by INTEGER NOT NULL DEFAULT 0,
                awarded_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_user_award_forum` (
                user_id INTEGER PRIMARY KEY,
                award_id INTEGER NOT NULL DEFAULT 0,
                updated_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_awards` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(120) NOT NULL,
                `description` VARCHAR(500) NOT NULL DEFAULT '',
                `icon_name` VARCHAR(32) NOT NULL DEFAULT 'shield',
                `badge_color` CHAR(6) NOT NULL DEFAULT '10b981',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT UNSIGNED NOT NULL DEFAULT 0,
                `image_file` VARCHAR(255) NOT NULL DEFAULT '',
                `image_orig_name` VARCHAR(255) NOT NULL DEFAULT '',
                `image_width` INT UNSIGNED NOT NULL DEFAULT 0,
                `image_height` INT UNSIGNED NOT NULL DEFAULT 0,
                `image_size` INT UNSIGNED NOT NULL DEFAULT 0,
                `link_url` VARCHAR(255) NOT NULL DEFAULT '',
                `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_by_name` VARCHAR(80) NOT NULL DEFAULT '',
                `updated_by` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_by_name` VARCHAR(80) NOT NULL DEFAULT '',
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_active_sort` (`is_active`, `sorting`, `id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_user_awards` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `award_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `reason` VARCHAR(255) NOT NULL DEFAULT '',
                `awarded_by` INT UNSIGNED NOT NULL DEFAULT 0,
                `awarded_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_user_award` (`user_id`, `award_id`),
                KEY `idx_award_user` (`award_id`, `user_id`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_user_award_forum` (
                `user_id` INT UNSIGNED NOT NULL,
                `award_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`user_id`)
            ) {$eng};");
        }

        self::ensureAwardColumns($db, $driver);
        self::$schemaEnsured[$db] = true;
        $db->markSchemaChecked('plug_user_awards');
    }

    /**
     * Ergänzt neue Spalten in plug_awards idempotent bei bestehenden Installationen.
     */
    private static function ensureAwardColumns(Database $db, string $driver): void
    {
        $tAwards = $db->table(self::TABLE_AWARDS);
        $needed = [
            'is_active'       => ['sqlite' => 'INTEGER NOT NULL DEFAULT 1',  'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1'],
            'sorting'         => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'image_file'      => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''"],
            'image_orig_name' => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''"],
            'image_width'     => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'image_height'    => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'image_size'      => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'link_url'        => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''"],
            'created_by'      => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'created_by_name' => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''"],
            'updated_by'      => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'updated_by_name' => ['sqlite' => "TEXT NOT NULL DEFAULT ''",    'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''"],
            'updated_at'      => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
            'edit_count'      => ['sqlite' => 'INTEGER NOT NULL DEFAULT 0',  'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0'],
        ];
        try {
            $existing = [];
            if ($driver === 'sqlite') {
                foreach ($db->fetchAll("PRAGMA table_info({$tAwards})") as $c) {
                    $existing[strtolower((string)($c['name'] ?? ''))] = true;
                }
            } else {
                foreach ($db->fetchAll("SHOW COLUMNS FROM {$tAwards}") as $c) {
                    $existing[strtolower((string)($c['Field'] ?? ''))] = true;
                }
            }
            foreach ($needed as $col => $defs) {
                if (!isset($existing[$col])) {
                    $def = $driver === 'sqlite' ? $defs['sqlite'] : $defs['mysql'];
                    $db->pdo()->exec("ALTER TABLE {$tAwards} ADD COLUMN `{$col}` {$def}");
                }
            }
        } catch (\Throwable) {
            // Bereits vorhanden
        }
    }

    public static function dropSchema(Database $db): void
    {
        foreach ([self::TABLE_FORUM, self::TABLE_GRANTS, self::TABLE_AWARDS] as $t) {
            $db->pdo()->exec('DROP TABLE IF EXISTS ' . $db->table($t));
        }
        if (self::$schemaEnsured !== null) {
            unset(self::$schemaEnsured[$db]);
        }
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'enabled'        => 1,
            'forum_enabled'  => 1,
            'upload_path'    => 'uploads/awards/',
            'max_width'      => 140,
            'max_height'     => 100,
            'max_size_kb'    => 100,
            'per_page_front' => 20,
            'per_page_acp'   => 20,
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
        $m = array_merge($def, $stored);
        $p = trim(str_replace('\\', '/', (string)$m['upload_path']), '/');
        if ($p === '' || str_contains($p, '..')) {
            $p = 'uploads/awards';
        }
        $m['upload_path'] = $p . '/';
        $m['enabled'] = !empty($m['enabled']) ? 1 : 0;
        $m['forum_enabled'] = !empty($m['forum_enabled']) ? 1 : 0;
        $m['max_width'] = max(24, min(800, (int)$m['max_width']));
        $m['max_height'] = max(24, min(800, (int)$m['max_height']));
        $m['max_size_kb'] = max(10, min(5120, (int)$m['max_size_kb']));
        $m['per_page_front'] = max(1, min(100, (int)$m['per_page_front']));
        $m['per_page_acp'] = max(1, min(100, (int)$m['per_page_acp']));
        return $m;
    }

    /** @param array<string, mixed> $cfg */
    public static function saveConfig(Database $db, Config $config, array $cfg): void
    {
        $config->save($db, self::CONFIG_KEY, array_merge(self::defaultConfig(), $cfg), self::CONFIG_GROUP);
    }

    public static function rootDir(): string
    {
        if (defined('MNC_ROOT')) {
            return rtrim(str_replace('\\', '/', (string)MNC_ROOT), '/') . '/';
        }
        return rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/') . '/';
    }

    public static function csrfInput(): string
    {
        return '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . Security::escape(Security::csrfToken()) . '">';
    }

    public static function sanitizeHex(string $raw): string
    {
        $clean = ltrim(trim($raw), '#');
        return preg_match('/^[0-9a-fA-F]{6}$/', $clean) === 1 ? strtolower($clean) : '10b981';
    }

    public static function sanitizeUrl(string $raw): string
    {
        $u = trim($raw);
        if ($u === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $u) === 1) {
            return substr($u, 0, 255);
        }
        return '';
    }

    public static function formatSizeKb(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        return number_format($bytes / 1024, 2, ',', '.') . ' KB';
    }

    /**
     * Lädt eine Award-Grafik (JPG/PNG/GIF/WebP) sicher unter Prüfung von Abmessungen & KB-Limit hoch.
     *
     * @param array<string, mixed> $file
     * @param array<string, mixed> $cfg
     * @return array{ok: bool, file: string, orig_name: string, width: int, height: int, size: int, error: string}
     */
    public static function handleImageUpload(array $file, array $cfg): array
    {
        $empty = ['ok' => false, 'file' => '', 'orig_name' => '', 'width' => 0, 'height' => 0, 'size' => 0, 'error' => ''];
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            $empty['error'] = 'Bild-Upload fehlgeschlagen (Code ' . $err . ').';
            return $empty;
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $orig = basename(str_replace('\\', '/', (string)($file['name'] ?? '')));
        if ($tmp === '' || !is_file($tmp)) {
            $empty['error'] = 'Temporäre Upload-Datei nicht gefunden.';
            return $empty;
        }
        $size = (int)@filesize($tmp);
        $maxBytes = (int)$cfg['max_size_kb'] * 1024;
        if ($size <= 0 || $size > $maxBytes) {
            $empty['error'] = 'Die Bilddatei überschreitet das Limit von ' . (int)$cfg['max_size_kb'] . ' KB.';
            return $empty;
        }
        $info = @getimagesize($tmp);
        $allow = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_GIF  => 'gif',
            IMAGETYPE_WEBP => 'webp',
        ];
        $type = is_array($info) ? (int)($info[2] ?? 0) : 0;
        if (!is_array($info) || !isset($allow[$type])) {
            $empty['error'] = 'Nur gültige Bildformate (JPG, PNG, GIF, WebP) sind erlaubt.';
            return $empty;
        }
        $w = (int)($info[0] ?? 0);
        $h = (int)($info[1] ?? 0);
        if ($w <= 0 || $h <= 0 || $w > (int)$cfg['max_width'] || $h > (int)$cfg['max_height']) {
            $empty['error'] = 'Bildabmessungen (' . $w . ' × ' . $h . ' px) überschreiten das Limit von '
                . (int)$cfg['max_width'] . ' × ' . (int)$cfg['max_height'] . ' px.';
            return $empty;
        }

        $dstDir = self::rootDir() . (string)$cfg['upload_path'];
        if (!is_dir($dstDir)) {
            @mkdir($dstDir, 0755, true);
        }
        $stem = trim((string)preg_replace('/[^a-zA-Z0-9_\-]+/', '_', pathinfo($orig, PATHINFO_FILENAME)), '_-') ?: 'award';
        $fn = substr(strtolower($stem), 0, 64) . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $allow[$type];
        if (!@move_uploaded_file($tmp, $dstDir . $fn) && !@copy($tmp, $dstDir . $fn)) {
            $empty['error'] = 'Bild konnte nicht im Verzeichnis ' . (string)$cfg['upload_path'] . ' gespeichert werden.';
            return $empty;
        }

        return [
            'ok'        => true,
            'file'      => $fn,
            'orig_name' => substr($orig, 0, 200),
            'width'     => $w,
            'height'    => $h,
            'size'      => $size,
            'error'     => '',
        ];
    }

    /**
     * Löst die Bild-URL eines Awards auf (oder leer, wenn 3D-Icon-Fallback genutzt wird).
     *
     * @param array<string, mixed> $award
     * @param array<string, mixed> $cfg
     */
    public static function resolveImageUrl(array $award, array $cfg, string $prefix = ''): string
    {
        $fn = basename(str_replace('\\', '/', trim((string)($award['image_file'] ?? ''))));
        if ($fn === '') {
            return '';
        }
        $rel = (string)$cfg['upload_path'] . $fn;
        if (is_file(self::rootDir() . $rel)) {
            return $prefix . (string)$cfg['upload_path'] . rawurlencode($fn);
        }
        return '';
    }

    /**
     * Rendert die Award-Grafik (hochgeladenes Bild oder stilvolles 3D-SVG-Fallback-Badge).
     *
     * @param array<string, mixed> $award
     * @param array<string, mixed> $cfg
     */
    public static function renderAwardGraphic(array $award, array $cfg, string $prefix = '', bool $compact = false): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $title = (string)($award['title'] ?? 'Award');
        $desc = trim((string)($award['description'] ?? ''));
        $tip = $desc !== '' ? ($title . ' – ' . $desc) : $title;
        $imgUrl = self::resolveImageUrl($award, $cfg, $prefix);

        if ($imgUrl !== '') {
            $maxH = $compact ? '34px' : '100px';
            $maxW = $compact ? '110px' : '140px';
            return '<img src="' . $e($imgUrl) . '" alt="' . $e($title) . '" title="' . $e($tip) . '" loading="lazy"'
                . ' style="max-width:' . $maxW . ';max-height:' . $maxH . ';width:auto;height:auto;display:block;border-radius:3px;">';
        }

        $col = self::sanitizeHex((string)($award['badge_color'] ?? '10b981'));
        $ico = (string)($award['icon_name'] ?? 'shield');
        $sz = $compact ? 18 : 26;
        $pad = $compact ? '5px 8px' : '8px 12px';
        return '<span class="mnc-aw-fallback" title="' . $e($tip) . '" style="display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:' . $pad . ';border-radius:6px;background:#' . $col . '22;border:1px solid #' . $col . '88;color:#' . $col . ';font-weight:700;font-size:' . ($compact ? '0.72rem' : '0.8rem') . ';">'
            . Icons::svg($ico, $sz)
            . ($compact ? '' : '<span>' . $e(mb_substr($title, 0, 22)) . '</span>')
            . '</span>';
    }

    /** @return list<array<string, mixed>> */
    public static function allAwards(Database $db, bool $onlyActive = false): array
    {
        self::ensureSchema($db);
        $t = $db->table(self::TABLE_AWARDS);
        $w = $onlyActive ? ' WHERE is_active = 1' : '';
        return $db->fetchAll("SELECT * FROM {$t}{$w} ORDER BY sorting DESC, id DESC");
    }

    /**
     * Lädt alle Verleihungen eines einzelnen Mitglieds (optional nur aktive Awards).
     *
     * @return list<array<string, mixed>>
     */
    public static function userAwards(Database $db, int $userId, bool $onlyActive = true): array
    {
        self::ensureSchema($db);
        if ($userId <= 0) {
            return [];
        }
        $tG = $db->table(self::TABLE_GRANTS);
        $tA = $db->table(self::TABLE_AWARDS);
        $w = $onlyActive ? ' AND a.is_active = 1' : '';
        return $db->fetchAll(
            "SELECT ua.id AS grant_id, ua.award_id, ua.user_id, ua.reason, ua.awarded_by, ua.awarded_at,
                    a.title, a.description, a.icon_name, a.badge_color, a.is_active, a.sorting,
                    a.image_file, a.image_orig_name, a.image_width, a.image_height, a.image_size, a.link_url
             FROM {$tG} ua
             INNER JOIN {$tA} a ON a.id = ua.award_id
             WHERE ua.user_id = ?{$w}
             ORDER BY ua.awarded_at DESC, a.sorting DESC, ua.id DESC",
            [$userId]
        );
    }

    /**
     * Lädt den gewählten Forum-Award für eine Liste von User-IDs in einer Bulk-Query.
     *
     * @param list<int> $userIds
     * @return array<int, array<string, mixed>> Keyed by user_id
     */
    public static function forumAwardsForUsers(Database $db, array $userIds): array
    {
        self::ensureSchema($db);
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
        $tF = $db->table(self::TABLE_FORUM);
        $tA = $db->table(self::TABLE_AWARDS);
        $tG = $db->table(self::TABLE_GRANTS);
        $ph = implode(',', array_fill(0, count($clean), '?'));
        $rows = $db->fetchAll(
            "SELECT f.user_id, a.*
             FROM {$tF} f
             INNER JOIN {$tA} a ON a.id = f.award_id AND a.is_active = 1
             INNER JOIN {$tG} g ON g.user_id = f.user_id AND g.award_id = f.award_id
             WHERE f.user_id IN ({$ph})",
            $clean
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['user_id']] = $r;
        }
        return $out;
    }

    public static function getUserForumAwardId(Database $db, int $userId): int
    {
        self::ensureSchema($db);
        if ($userId <= 0) {
            return 0;
        }
        return (int)($db->fetchValue('SELECT award_id FROM ' . $db->table(self::TABLE_FORUM) . ' WHERE user_id = ?', [$userId]) ?? 0);
    }

    public static function setUserForumAward(Database $db, int $userId, int $awardId): bool
    {
        self::ensureSchema($db);
        if ($userId <= 0) {
            return false;
        }
        $tF = $db->table(self::TABLE_FORUM);
        if ($awardId <= 0) {
            $db->execute("DELETE FROM {$tF} WHERE user_id = ?", [$userId]);
            return true;
        }
        // Prüfen, ob User diesen aktiven Award wirklich besitzt
        $has = $db->fetchOne(
            'SELECT g.id FROM ' . $db->table(self::TABLE_GRANTS) . ' g '
            . 'INNER JOIN ' . $db->table(self::TABLE_AWARDS) . ' a ON a.id = g.award_id '
            . 'WHERE g.user_id = ? AND g.award_id = ? AND a.is_active = 1 LIMIT 1',
            [$userId, $awardId]
        );
        if ($has === null) {
            return false;
        }
        $ex = $db->fetchOne("SELECT user_id FROM {$tF} WHERE user_id = ?", [$userId]);
        if ($ex !== null) {
            $db->execute("UPDATE {$tF} SET award_id = ?, updated_at = ? WHERE user_id = ?", [$awardId, time(), $userId]);
        } else {
            $db->execute("INSERT INTO {$tF} (user_id, award_id, updated_at) VALUES (?, ?, ?)", [$userId, $awardId, time()]);
        }
        return true;
    }

    /**
     * Gibt alle Benutzer mit mindestens einem Award inkl. Gesamtzahl zurück.
     *
     * @return list<array<string, mixed>>
     */
    public static function usersWithAwards(Database $db, bool $onlyActiveAwards = true): array
    {
        self::ensureSchema($db);
        $tG = $db->table(self::TABLE_GRANTS);
        $tA = $db->table(self::TABLE_AWARDS);
        $tU = $db->table('users');
        $wA = $onlyActiveAwards ? ' AND a.is_active = 1' : '';
        return $db->fetchAll(
            "SELECT u.id, u.username, u.role_slug, u.is_main_admin,
                    COUNT(DISTINCT ua.award_id) AS award_cnt,
                    MAX(ua.awarded_at) AS last_awarded_at
             FROM {$tG} ua
             INNER JOIN {$tA} a ON a.id = ua.award_id{$wA}
             INNER JOIN {$tU} u ON u.id = ua.user_id AND u.status = 1
             GROUP BY u.id, u.username, u.role_slug, u.is_main_admin
             ORDER BY last_awarded_at DESC, u.id ASC"
        );
    }

    /**
     * Zählt, wie viele aktive Verleihungen jedes Mitglied besitzt (für `(4)`-Badges im ACP).
     *
     * @return array<int, int>
     */
    public static function countMapByUser(Database $db): array
    {
        self::ensureSchema($db);
        $tG = $db->table(self::TABLE_GRANTS);
        $rows = $db->fetchAll("SELECT user_id, COUNT(DISTINCT award_id) AS cnt FROM {$tG} GROUP BY user_id");
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['user_id']] = (int)$r['cnt'];
        }
        return $out;
    }

    /**
     * Vergibt einen Award an einen Benutzer (idempotent – verhindert doppelte Zuweisung desselben Awards).
     */
    public static function grantAward(Database $db, int $awardId, int $userId, string $reason = '', int $actorId = 0, ?int $timestamp = null): bool
    {
        self::ensureSchema($db);
        if ($awardId <= 0 || $userId <= 0) {
            return false;
        }
        $tG = $db->table(self::TABLE_GRANTS);
        $ex = $db->fetchOne("SELECT id FROM {$tG} WHERE award_id = ? AND user_id = ? LIMIT 1", [$awardId, $userId]);
        $ts = $timestamp ?? time();
        if ($ex !== null) {
            if ($reason !== '') {
                $db->execute("UPDATE {$tG} SET reason = ?, awarded_at = ? WHERE id = ?", [mb_substr($reason, 0, 255), $ts, (int)$ex['id']]);
            }
            return true;
        }
        $db->execute(
            "INSERT INTO {$tG} (award_id, user_id, reason, awarded_by, awarded_at) VALUES (?, ?, ?, ?, ?)",
            [$awardId, $userId, mb_substr($reason, 0, 255), $actorId, $ts]
        );
        return true;
    }

    public static function revokeUserAward(Database $db, int $awardId, int $userId): void
    {
        self::ensureSchema($db);
        $db->execute('DELETE FROM ' . $db->table(self::TABLE_GRANTS) . ' WHERE award_id = ? AND user_id = ?', [$awardId, $userId]);
        $db->execute('DELETE FROM ' . $db->table(self::TABLE_FORUM) . ' WHERE user_id = ? AND award_id = ?', [$userId, $awardId]);
    }
}
