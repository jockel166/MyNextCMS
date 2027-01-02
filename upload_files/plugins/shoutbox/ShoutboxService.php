<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Shoutbox;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Icons;
use PDO;

/**
 * Zentrale Geschäftslogik für das AddOn „Shoutbox (Laberecke 2.1)“ (100 % Clean-Room, 0 Core-Patches).
 */
final class ShoutboxService
{
    public const string TABLE_ENTRIES = 'plug_shoutbox_entries';
    public const string TABLE_SMILIES = 'plug_shoutbox_smilies';
    public const string TABLE_FLOOD = 'plug_shoutbox_flood';
    public const string CONFIG_GROUP = 'plugin_shoutbox';
    public const string CONFIG_KEY = 'plug_shoutbox_config';

    /** @var array<int, bool> */
    private static array $schemaEnsured = [];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_shoutbox')) {
            return;
        }
        $oid = spl_object_id($db);
        if (!empty(self::$schemaEnsured[$oid])) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_shoutbox_entries` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                author_id INTEGER NOT NULL DEFAULT 0,
                author_name TEXT NOT NULL DEFAULT '',
                ip_address TEXT NOT NULL DEFAULT '',
                body TEXT NOT NULL DEFAULT '',
                homepage TEXT NOT NULL DEFAULT '',
                email TEXT NOT NULL DEFAULT '',
                is_valid INTEGER NOT NULL DEFAULT 1,
                is_locked INTEGER NOT NULL DEFAULT 0,
                edit_count INTEGER NOT NULL DEFAULT 0,
                edit_user_id INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_shoutbox_smilies` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sorting INTEGER NOT NULL DEFAULT 10,
                code TEXT NOT NULL DEFAULT '',
                file_name TEXT NOT NULL DEFAULT '',
                alt_text TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1,
                show_in_box INTEGER NOT NULL DEFAULT 1,
                width_px INTEGER NOT NULL DEFAULT 0,
                height_px INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_shoutbox_flood` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip_address TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}shoutbox_messages` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                author_id INTEGER NOT NULL DEFAULT 0,
                author_name TEXT NOT NULL,
                ip_hash TEXT NOT NULL DEFAULT '',
                body TEXT NOT NULL,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_shoutbox_entries` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `body` MEDIUMTEXT NOT NULL,
                `homepage` VARCHAR(160) NOT NULL DEFAULT '',
                `email` VARCHAR(120) NOT NULL DEFAULT '',
                `is_valid` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `edit_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_valid_lock_id` (`is_valid`, `is_locked`, `id`),
                KEY `idx_author` (`author_id`),
                KEY `idx_created` (`created_at`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_shoutbox_smilies` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `sorting` INT UNSIGNED NOT NULL DEFAULT 10,
                `code` VARCHAR(32) NOT NULL DEFAULT '',
                `file_name` VARCHAR(255) NOT NULL DEFAULT '',
                `alt_text` VARCHAR(120) NOT NULL DEFAULT '',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `show_in_box` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `width_px` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `height_px` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_active_sort` (`is_active`, `sorting`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_shoutbox_flood` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_ip_time` (`ip_address`, `created_at`)
            ) {$eng};");
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$p}shoutbox_messages` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL,
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `body` VARCHAR(320) NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_created` (`created_at`)
            ) {$eng};");
        }

        self::$schemaEnsured[$oid] = true;
        $db->markSchemaChecked('plug_shoutbox');
    }

    /**
     * Alle Original-Konfigurationsoptionen (100 % Umfang, 0 Kürzungen).
     *
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            'enabled'            => 1,
            'smilie_dir'         => 'uploads/shoutbox_smilies/',
            'allow_email'        => 1,
            'allow_homepage'     => 1,
            'show_bbcode_bar'    => 1,
            'parse_bbcode'       => 1,
            'allow_images'       => 1,
            'gd_resize'          => 0,
            'img_max_width_pct'  => 99,
            'blocked_user_ids'   => '',
            'min_role_post'      => 'user',
            'min_role_archive'   => 'guest',
            'min_role_stats'     => 'user',
            'min_role_moderate'  => 'mod',
            'show_delete_button' => 1,
            'show_info_popover'  => 1,
            'collapsible_head'   => 1,
            'single_line_input'  => 0,
            'recognize_users'    => 1,
            'link_user_profile'  => 1,
            'show_avatar_box'    => 1,
            'avatar_mini_px'     => 15,
            'show_avatar_info'   => 1,
            'avatar_big_px'      => 48,
            'show_pm_link'       => 1,
            'allow_smilies'      => 1,
            'smilie_box_width'   => '',
            'guest_spam_math'    => 1,
            'guest_spam_check'   => 1,
            'guest_spam_captcha' => 0,
            'log_invalid_spam'   => 1,
            'protect_member_nicks' => 1,
            'math_bg_hex'        => '',
            'flood_seconds'      => 30,
            'limit_box'          => 4,
            'limit_archive'      => 25,
            'limit_admin'        => 25,
            'input_width_px'     => 140,
            'max_text_len'       => 400,
            'max_word_len'       => 40,
            'max_name_len'       => 24,
            'max_url_len'        => 0,
            'spam_word_block'    => 1,
            'spam_words'         => "www\nhttp\nviagra\nsex\nonanieren",
            'censor_words_on'    => 1,
            'censor_words'       => "arsch\nfuck\nfick\nscheiss",
            'notify_emails'      => '',
            'notify_pm_ids'      => '',
            'parse_urls'         => 1,
            'auto_scroll'        => 0,
            'scroll_dir_up'      => 0,
            'scroll_height_px'   => 200,
            'scroll_speed'       => 4,
            'auto_delete_on'     => 0,
            'auto_delete_days'   => 40,
            'box_width'          => '100%',
            'entries_width_px'   => '',
            'color_box_bg'       => '',
            'color_input_bg'     => '',
            'color_head_bg'      => '',
            'color_text_bg'      => '',
            'require_approval'   => 0,
            'allow_edit'         => 1,
            'edit_time_min'      => 300,
            'refresh_seconds'    => 15,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getConfig(Config $config): array
    {
        $defaults = self::defaultConfig();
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
        $cfg = array_merge($defaults, $stored);

        // Sicheres Smilie-Verzeichnis erzwingen
        $dir = rtrim(str_replace('\\', '/', trim((string)($cfg['smilie_dir'] ?? 'uploads/shoutbox_smilies/'))), '/') . '/';
        if ($dir === '/' || str_contains($dir, '..') || !preg_match('#^(uploads|assets|images)/[a-z0-9._\-/]+/$#i', $dir)) {
            $dir = 'uploads/shoutbox_smilies/';
        }
        $cfg['smilie_dir'] = $dir;

        foreach (['color_box_bg', 'color_input_bg', 'color_head_bg', 'color_text_bg', 'math_bg_hex'] as $ck) {
            $cfg[$ck] = self::normalizeHex((string)($cfg[$ck] ?? ''));
        }

        return $cfg;
    }

    /**
     * @param array<string, mixed> $cfg
     */
    public static function saveConfig(Database $db, Config $config, array $cfg): void
    {
        $merged = array_merge(self::defaultConfig(), $cfg);
        $config->save($db, self::CONFIG_KEY, $merged, self::CONFIG_GROUP);
    }

    public static function normalizeHex(string $val): string
    {
        $clean = ltrim(trim($val), '#');
        if ($clean === '') {
            return '';
        }
        if (preg_match('/^[0-9a-f]{3}([0-9a-f]{3})?$/i', $clean)) {
            return strtoupper($clean);
        }
        return '';
    }

    /** @return list<int> */
    public static function parseIdList(string $raw): array
    {
        $ids = [];
        $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];
        foreach ($parts as $line) {
            $id = (int)trim((string)$line);
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    public static function isSafeSmilieFile(string $filename): bool
    {
        $raw = trim($filename);
        if ($raw === '' || str_contains($raw, '/') || str_contains($raw, '\\') || str_contains($raw, '..')) {
            return false;
        }
        return (bool)preg_match('/^[a-z0-9._\-\[\]() ]+\.(gif|png|jpg|jpeg|webp)$/i', $raw);
    }

    /** @param array<string, mixed> $cfg */
    public static function isUserLocked(App $app, array $cfg, ?int $uid = null): bool
    {
        $id = $uid ?? $app->auth()->id();
        if ($id <= 0) {
            return false;
        }
        return in_array($id, self::parseIdList((string)($cfg['blocked_user_ids'] ?? '')), true);
    }

    /** @param array<string, mixed> $cfg */
    public static function hasRole(App $app, string $minRole): bool
    {
        $need = strtolower(trim($minRole));
        if ($need === '' || $need === 'guest') {
            return true;
        }
        return $app->auth()->hasMinRole($need);
    }

    /** @param array<string, mixed> $cfg */
    public static function canPost(App $app, array $cfg): bool
    {
        if ((int)($cfg['enabled'] ?? 1) !== 1) {
            return false;
        }
        if (self::isUserLocked($app, $cfg)) {
            return false;
        }
        return self::hasRole($app, (string)($cfg['min_role_post'] ?? 'user'));
    }

    /** @param array<string, mixed> $cfg */
    public static function canViewArchive(App $app, array $cfg): bool
    {
        return self::hasRole($app, (string)($cfg['min_role_archive'] ?? 'guest'));
    }

    /** @param array<string, mixed> $cfg */
    public static function canViewStats(App $app, array $cfg): bool
    {
        return self::hasRole($app, (string)($cfg['min_role_stats'] ?? 'user'));
    }

    /** @param array<string, mixed> $cfg */
    public static function canModerate(App $app, array $cfg): bool
    {
        if ($app->auth()->can('shoutbox.moderate') || $app->auth()->can('acp.access')) {
            return true;
        }
        return self::hasRole($app, (string)($cfg['min_role_moderate'] ?? 'mod'));
    }

    /**
     * @param array<string, mixed> $cfg
     * @param array<string, mixed> $entry
     */
    public static function canEditEntry(App $app, array $cfg, array $entry): bool
    {
        if (self::canModerate($app, $cfg)) {
            return true;
        }
        if ((int)($cfg['allow_edit'] ?? 1) !== 1) {
            return false;
        }
        $uid = $app->auth()->id();
        $entryUid = (int)($entry['author_id'] ?? 0);
        if ($uid <= 0 || $entryUid !== $uid) {
            return false;
        }
        $maxMin = max(0, (int)($cfg['edit_time_min'] ?? 300));
        if ($maxMin === 0) {
            return true;
        }
        $age = time() - (int)($entry['created_at'] ?? 0);
        return $age >= 0 && $age <= ($maxMin * 60);
    }

    /**
     * Spam-Blockliste + Wort-Zensur (*** inkl. {einzelwort}).
     *
     * @param array<string, mixed> $cfg
     * @return array{blocked: bool, word: string, text: string}
     */
    public static function filterWords(string $text, array $cfg, App $app): array
    {
        $str = $text;
        $uid = $app->auth()->id();

        if ((int)($cfg['spam_word_block'] ?? 0) === 1 && !self::canModerate($app, $cfg)) {
            $lines = preg_split('/[\r\n]+/', (string)($cfg['spam_words'] ?? '')) ?: [];
            foreach ($lines as $w) {
                $w = trim((string)$w);
                if ($w === '' || mb_strlen($w) < 2) {
                    continue;
                }
                if ($uid > 0 && in_array(strtolower($w), ['http', 'www'], true)) {
                    continue;
                }
                if (mb_stripos($str, $w) !== false) {
                    return ['blocked' => true, 'word' => $w, 'text' => $str];
                }
            }
        }

        if ((int)($cfg['censor_words_on'] ?? 0) === 1) {
            $lines = preg_split('/[\r\n]+/', (string)($cfg['censor_words'] ?? '')) ?: [];
            foreach ($lines as $w) {
                $w = trim((string)$w);
                if ($w === '' || mb_strlen($w) < 2) {
                    continue;
                }
                if (strlen($w) >= 3 && $w[0] === '{' && str_ends_with($w, '}')) {
                    $inner = trim(substr($w, 1, -1));
                    if ($inner !== '') {
                        $str = (string)(preg_replace('/\b' . preg_quote($inner, '/') . '\b/iu', '***', $str) ?? $str);
                    }
                } else {
                    $str = (string)(preg_replace('/' . preg_quote($w, '/') . '/iu', '***', $str) ?? $str);
                }
            }
        }

        // Auch zentrale Core-Zensur mit anwenden
        $str = $app->captcha()->censorText($str);

        return ['blocked' => false, 'word' => '', 'text' => $str];
    }

    public static function formatUrlLabel(string $url, int $limit = 0): string
    {
        $max = $limit <= 0 ? 42 : max(10, min(120, $limit));
        if (mb_strlen($url) > $max) {
            return mb_substr($url, 0, $max - 3) . '…';
        }
        return $url;
    }

    /**
     * Parst BBCode, Bilder ([img]/[pic]), URLs & Smilies 100 % XSS-sicher.
     *
     * @param array<string, mixed> $cfg
     * @param list<array<string, mixed>> $smilies
     */
    public static function parseText(string $text, array $cfg, array $smilies = [], string $basePrefix = ''): string
    {
        $safe = Security::escape(trim($text));
        if ($safe === '') {
            return '';
        }

        $wordLimit = max(10, min(120, (int)($cfg['max_word_len'] ?? 40)));
        $safe = (string)(preg_replace_callback('/\S{' . $wordLimit . ',}/u', static function (array $m) use ($wordLimit): string {
            $tok = $m[0];
            if (preg_match('#^(https?://|www\.|\[url|\[img|\[pic|\[color)#i', $tok)) {
                return $tok;
            }
            return wordwrap($tok, $wordLimit, ' ', true);
        }, $safe) ?? $safe);

        $urlLimit = (int)($cfg['max_url_len'] ?? 0);

        // 1. BBCode
        if ((int)($cfg['parse_bbcode'] ?? 1) === 1) {
            $safe = (string)(preg_replace('/\[b\](.+?)\[\/b\]/is', '<strong>$1</strong>', $safe) ?? $safe);
            $safe = (string)(preg_replace('/\[i\](.+?)\[\/i\]/is', '<em>$1</em>', $safe) ?? $safe);
            $safe = (string)(preg_replace('/\[u\](.+?)\[\/u\]/is', '<span style="text-decoration:underline;">$1</span>', $safe) ?? $safe);
            $safe = (string)(preg_replace('/\[s\](.+?)\[\/s\]/is', '<del>$1</del>', $safe) ?? $safe);
            $safe = (string)(preg_replace('/\[p\](.+?)\[\/p\]/is', '<p class="mnc-lb-p">$1</p>', $safe) ?? $safe);
            $safe = (string)(preg_replace_callback(
                '/\[color=(#[0-9a-f]{3,6}|[a-z]{3,20})\](.+?)\[\/color\]/is',
                static function (array $m): string {
                    $col = strtolower(trim($m[1]));
                    if ($col !== '' && ($col[0] === '#' || preg_match('/^[a-z]{3,20}$/', $col))) {
                        return '<span style="color:' . $col . ';">' . $m[2] . '</span>';
                    }
                    return $m[2];
                },
                $safe
            ) ?? $safe);
        }

        // 2. Inline-Bilder ([img] & [pic]) – abgerundet mit Klick-Lightbox
        if ((int)($cfg['allow_images'] ?? 1) === 1) {
            $picW = (int)($cfg['img_max_width_pct'] ?? 99);
            $picW = ($picW >= 10 && $picW <= 100) ? $picW : 99;
            $safe = (string)(preg_replace_callback(
                '/\[(img|pic)\]([^\s\]"\'<>]+)\[\/\1\]/is',
                static function (array $m) use ($basePrefix, $picW): string {
                    $raw = trim(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
                    if ($raw === '' || str_contains($raw, '..')) {
                        return $m[0];
                    }
                    $isHttp = (bool)preg_match('#^https?://#i', $raw);
                    $isLocal = (bool)preg_match('#^(uploads|assets|images)/[a-z0-9._\-/]+\.(gif|png|jpg|jpeg|webp)$#i', $raw);
                    if (!$isHttp && !$isLocal) {
                        return $m[0];
                    }
                    $href = Security::escape($isHttp ? $raw : ($basePrefix . $raw));
                    return '<a href="' . $href . '" class="mnc-lb-img-link" target="_blank" rel="noopener noreferrer">'
                        . '<img src="' . $href . '" alt="Bild" class="mnc-lb-inline-img" style="max-width:' . $picW . '%;"></a>';
                },
                $safe
            ) ?? $safe);
        }

        // 3. URLs ([url=...], [url], Auto-Verlinkung)
        if ((int)($cfg['parse_urls'] ?? 1) === 1) {
            $safe = (string)(preg_replace_callback(
                '/\[url=(https?:\/\/[^\s\]"\'<>]+)\](.+?)\[\/url\]/is',
                static fn(array $m): string => '<a href="' . $m[1] . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[2] . '</a>',
                $safe
            ) ?? $safe);

            $safe = (string)(preg_replace_callback(
                '/\[url\](https?:\/\/[^\s\]"\'<>]+)\[\/url\]/is',
                static fn(array $m): string => '<a href="' . $m[1] . '" target="_blank" rel="noopener noreferrer nofollow">' . Security::escape(self::formatUrlLabel(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), $urlLimit)) . '</a>',
                $safe
            ) ?? $safe);

            $parts = preg_split('/(<[^>]+>)/', $safe, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (is_array($parts)) {
                $inAnchor = false;
                foreach ($parts as $idx => $part) {
                    if ($part === '') {
                        continue;
                    }
                    if ($part[0] === '<') {
                        if (preg_match('/^<a\b/i', $part)) {
                            $inAnchor = true;
                        } elseif (preg_match('/^<\/a>/i', $part)) {
                            $inAnchor = false;
                        }
                        continue;
                    }
                    if ($inAnchor) {
                        continue;
                    }
                    $parts[$idx] = (string)(preg_replace_callback(
                        '/(^|[\s(])((?:https?:\/\/|www\.)[^\s<>()"\']+)/i',
                        static function (array $m) use ($urlLimit): string {
                            $url = $m[2];
                            $href = preg_match('#^https?://#i', $url) ? $url : ('https://' . $url);
                            $lbl = Security::escape(self::formatUrlLabel(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), $urlLimit));
                            return $m[1] . '<a href="' . $href . '" target="_blank" rel="noopener noreferrer nofollow">' . $lbl . '</a>';
                        },
                        $part
                    ) ?? $part);
                }
                $safe = implode('', $parts);
            }
        }

        $safe = nl2br($safe, false);

        // 4. Laberecke-Smilies nur außerhalb von HTML-Tags
        if ((int)($cfg['allow_smilies'] ?? 1) === 1 && $smilies !== []) {
            $dir = (string)($cfg['smilie_dir'] ?? 'uploads/shoutbox_smilies/');
            $sorted = $smilies;
            usort($sorted, static fn(array $a, array $b): int => strlen((string)($b['code'] ?? '')) <=> strlen((string)($a['code'] ?? '')));

            $replacements = [];
            foreach ($sorted as $sm) {
                $code = trim((string)($sm['code'] ?? ''));
                $file = trim((string)($sm['file_name'] ?? ''));
                if ($code === '' || !self::isSafeSmilieFile($file)) {
                    continue;
                }
                $alt = Security::escape((string)(($sm['alt_text'] ?? '') !== '' ? $sm['alt_text'] : $code));
                $src = Security::escape($basePrefix . $dir . $file);
                $replacements[Security::escape($code)] = '<img src="' . $src . '" alt="' . $alt . '" title="' . $alt . '" class="mnc-lb-smilie">';
            }

            if ($replacements !== []) {
                $parts = preg_split('/(<[^>]+>)/', $safe, -1, PREG_SPLIT_DELIM_CAPTURE);
                if (is_array($parts)) {
                    $keys = array_keys($replacements);
                    $vals = array_values($replacements);
                    foreach ($parts as $idx => $part) {
                        if ($part === '' || $part[0] === '<') {
                            continue;
                        }
                        $parts[$idx] = str_replace($keys, $vals, $part);
                    }
                    $safe = implode('', $parts);
                }
            }
        }

        return $safe;
    }

    /** @return array{question: string, answer: int} */
    public static function guestMathChallenge(bool $forceNew = false): array
    {
        if (!$forceNew && isset($_SESSION['_mnc_lb_math_q'], $_SESSION['_mnc_lb_math_a'])) {
            return [
                'question' => (string)$_SESSION['_mnc_lb_math_q'],
                'answer'   => (int)$_SESSION['_mnc_lb_math_a'],
            ];
        }
        $a = random_int(2, 12);
        $b = random_int(1, 9);
        $q = $a . ' + ' . $b . ' = ?';
        $_SESSION['_mnc_lb_math_q'] = $q;
        $_SESSION['_mnc_lb_math_a'] = $a + $b;
        return ['question' => $q, 'answer' => $a + $b];
    }

    /** @param array<string, mixed> $cfg */
    public static function checkFlood(App $app, string $ip, array $cfg): int
    {
        if (self::canModerate($app, $cfg)) {
            return 0;
        }
        $wait = max(0, (int)($cfg['flood_seconds'] ?? 30));
        if ($wait === 0) {
            return 0;
        }
        $db = $app->db();
        self::ensureSchema($db);
        $tbl = $db->table(self::TABLE_FLOOD);
        $now = time();
        $db->execute("DELETE FROM {$tbl} WHERE created_at < ?", [$now - max(3600, $wait * 2)]);
        $row = $db->fetchOne("SELECT created_at FROM {$tbl} WHERE ip_address = ? ORDER BY created_at DESC LIMIT 1", [$ip]);
        if ($row !== null) {
            $diff = $wait - ($now - (int)$row['created_at']);
            if ($diff > 0) {
                return $diff;
            }
        }
        return 0;
    }

    /** @param array<string, mixed> $cfg */
    public static function logInvalid(Database $db, array $cfg, string $ip, int $uid, string $name, string $text, string $hp = '', string $email = ''): void
    {
        if ((int)($cfg['log_invalid_spam'] ?? 1) !== 1) {
            return;
        }
        self::ensureSchema($db);
        $db->insert(self::TABLE_ENTRIES, [
            'author_id'   => $uid,
            'author_name' => mb_substr(trim($name), 0, 64),
            'ip_address'  => substr($ip, 0, 45),
            'body'        => trim($text),
            'homepage'    => substr(trim($hp), 0, 160),
            'email'       => substr(trim($email), 0, 120),
            'is_valid'    => 0,
            'is_locked'   => 0,
            'edit_count'  => 0,
            'edit_user_id'=> 0,
            'created_at'  => time(),
        ]);
    }

    /** @param array<string, mixed> $cfg */
    public static function runAutoDelete(Database $db, array $cfg): void
    {
        if ((int)($cfg['auto_delete_on'] ?? 0) !== 1) {
            return;
        }
        $days = max(1, (int)($cfg['auto_delete_days'] ?? 40));
        $cutoff = time() - ($days * 86400);
        $db->execute('DELETE FROM ' . $db->table(self::TABLE_ENTRIES) . ' WHERE created_at > 0 AND created_at <= ?', [$cutoff]);
    }

    /** @param array<string, mixed> $cfg */
    public static function sendNotifications(App $app, array $cfg, int $entryId, string $authorName, string $text, Request $request): void
    {
        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $baseUrl = rtrim($app->baseUrl($request), '/');
        $subject = $siteName . ': Neuer Beitrag in der Laberecke';
        $body = "Neuer Beitrag (#{$entryId}) in der Laberecke auf {$siteName}\n\n"
            . "Autor: {$authorName}\n"
            . "Datum: " . date('d.m.Y H:i') . " Uhr\n"
            . "Nachricht:\n{$text}\n\n"
            . "Archiv: {$baseUrl}/index.php?route=shoutbox\n";

        $rawMails = trim((string)($cfg['notify_emails'] ?? ''));
        if ($rawMails !== '') {
            $sent = [];
            foreach (preg_split('/[\r\n,;]+/', $rawMails) ?: [] as $mail) {
                $mail = trim((string)$mail);
                if ($mail === '' || in_array(strtolower($mail), $sent, true)) {
                    continue;
                }
                if (filter_var($mail, FILTER_VALIDATE_EMAIL)) {
                    $sent[] = strtolower($mail);
                    try {
                        $app->mailer()->send($mail, $subject, $body);
                    } catch (\Throwable) {
                        // Mailfehler bricht Beitrag nicht ab
                    }
                }
            }
        }

        $pmIds = self::parseIdList((string)($cfg['notify_pm_ids'] ?? ''));
        if ($pmIds !== []) {
            $senderId = $app->auth()->id();
            if ($senderId <= 0) {
                $firstAdmin = $app->db()->fetchValue('SELECT id FROM ' . $app->db()->table('users') . ' WHERE is_main_admin = 1 ORDER BY id ASC LIMIT 1');
                $senderId = (int)($firstAdmin ?? 0);
            }
            if ($senderId > 0) {
                foreach ($pmIds as $toId) {
                    if ($toId <= 0 || $toId === $senderId) {
                        continue;
                    }
                    try {
                        $app->pm()->send($senderId, $toId, 'Neuer Laberecke-Beitrag', $body);
                    } catch (\Throwable) {
                        // Ignorieren
                    }
                }
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public static function getSmilies(Database $db, bool $onlyActive = true): array
    {
        self::ensureSchema($db);
        $where = $onlyActive ? 'WHERE is_active = 1' : '';
        return $db->fetchAll(
            'SELECT * FROM ' . $db->table(self::TABLE_SMILIES) . " {$where} ORDER BY sorting ASC, id ASC"
        );
    }

    /** @return list<array<string, mixed>> */
    public static function fetchEntries(Database $db, int $limit = 4, int $offset = 0, string $search = ''): array
    {
        self::ensureSchema($db);
        $eTbl = $db->table(self::TABLE_ENTRIES);
        $uTbl = $db->table('users');

        $where = ['e.is_valid = 1', 'e.is_locked = 0'];
        $params = [];
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(e.body LIKE ? OR e.author_name LIKE ? OR u.username LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $params[] = max(1, min(100, $limit));
        $params[] = max(0, $offset);

        return $db->fetchAll(
            "SELECT e.*, u.username AS user_nick, u.role_slug AS user_role_slug,
                    u.is_main_admin AS user_is_main_admin, u.avatar_path AS user_avatar
             FROM {$eTbl} e
             LEFT JOIN {$uTbl} u ON u.id = e.author_id AND e.author_id > 0
             WHERE " . implode(' AND ', $where) . "
             ORDER BY e.id DESC
             LIMIT ? OFFSET ?",
            $params
        );
    }

    /** @return array{total: int, last_id: int} */
    public static function countEntries(Database $db, string $search = ''): array
    {
        self::ensureSchema($db);
        $eTbl = $db->table(self::TABLE_ENTRIES);
        if ($search === '') {
            $row = $db->fetchOne("SELECT COUNT(*) AS cnt, COALESCE(MAX(id), 0) AS max_id FROM {$eTbl} WHERE is_valid = 1 AND is_locked = 0");
            return [
                'total'   => (int)($row['cnt'] ?? 0),
                'last_id' => (int)($row['max_id'] ?? 0),
            ];
        }
        $uTbl = $db->table('users');
        $like = '%' . $search . '%';
        $row = $db->fetchOne(
            "SELECT COUNT(*) AS cnt, COALESCE(MAX(e.id), 0) AS max_id
             FROM {$eTbl} e
             LEFT JOIN {$uTbl} u ON u.id = e.author_id AND e.author_id > 0
             WHERE e.is_valid = 1 AND e.is_locked = 0 AND (e.body LIKE ? OR e.author_name LIKE ? OR u.username LIKE ?)",
            [$like, $like, $like]
        );
        return [
            'total'   => (int)($row['cnt'] ?? 0),
            'last_id' => (int)($row['max_id'] ?? 0),
        ];
    }

    /**
     * Erstellt einen neuen Beitrag inkl. aller Prüfungen (Spam, Flood, Nick-Schutz, Auto-Delete, Notifications).
     *
     * @param array<string, mixed> $cfg
     * @param array<string, mixed> $input
     * @return array{ok: bool, error: string, id: int, pending: bool}
     */
    public static function createEntry(App $app, array $cfg, array $input, Request $request): array
    {
        $db = $app->db();
        self::ensureSchema($db);

        if (self::isUserLocked($app, $cfg)) {
            return ['ok' => false, 'error' => 'Ihr Benutzerkonto ist für die Laberecke gesperrt.', 'id' => 0, 'pending' => false];
        }
        if (!self::canPost($app, $cfg)) {
            return ['ok' => false, 'error' => 'Sie haben keine Berechtigung, in der Laberecke zu schreiben.', 'id' => 0, 'pending' => false];
        }

        $user = $app->auth()->user();
        $uid = $user !== null ? (int)$user['id'] : 0;
        $ip = substr($request->clientIp(), 0, 45);

        $nameLimit = max(5, min(60, (int)($cfg['max_name_len'] ?? 24)));
        $textLimit = max(50, min(2000, (int)($cfg['max_text_len'] ?? 400)));

        if ($uid > 0 && (int)($cfg['recognize_users'] ?? 1) === 1) {
            $authorName = trim((string)($user['username'] ?? 'Mitglied'));
        } else {
            $authorName = trim((string)($input['name'] ?? ''));
            if ($authorName === '') {
                return ['ok' => false, 'error' => 'Bitte geben Sie einen Namen ein.', 'id' => 0, 'pending' => false];
            }
        }
        $authorName = mb_substr($authorName, 0, $nameLimit);

        $rawText = trim((string)($input['text'] ?? ''));
        $rawHp = (int)($cfg['allow_homepage'] ?? 1) === 1 ? trim((string)($input['homepage'] ?? '')) : '';
        $rawEmail = (int)($cfg['allow_email'] ?? 1) === 1 ? trim((string)($input['email'] ?? '')) : '';

        // Honeypot
        if (trim((string)($input['hp_trap'] ?? '')) !== '') {
            self::logInvalid($db, $cfg, $ip, $uid, $authorName, $rawText, $rawHp, $rawEmail);
            return ['ok' => false, 'error' => 'Spamschutz-Prüfung fehlgeschlagen.', 'id' => 0, 'pending' => false];
        }

        // Gast-Nick-Schutz gegen registrierte Mitglieder
        if ($uid <= 0 && (int)($cfg['protect_member_nicks'] ?? 1) === 1) {
            $exists = $db->fetchValue(
                'SELECT id FROM ' . $db->table('users') . ' WHERE LOWER(username) = LOWER(?) LIMIT 1',
                [$authorName]
            );
            if ($exists !== null) {
                return ['ok' => false, 'error' => 'Dieser Nickname ist bereits für ein Mitglied registriert.', 'id' => 0, 'pending' => false];
            }
        }

        if ($rawText === '') {
            return ['ok' => false, 'error' => 'Bitte geben Sie eine Nachricht ein.', 'id' => 0, 'pending' => false];
        }
        if (mb_strlen($rawText) > $textLimit) {
            return ['ok' => false, 'error' => 'Die Nachricht darf maximal ' . $textLimit . ' Zeichen lang sein.', 'id' => 0, 'pending' => false];
        }

        $cleanEmail = '';
        if ($rawEmail !== '') {
            if (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
                return ['ok' => false, 'error' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein (oder lassen Sie das Feld leer).', 'id' => 0, 'pending' => false];
            }
            $cleanEmail = substr($rawEmail, 0, 120);
        }

        $cleanHp = '';
        if ($rawHp !== '') {
            $hpNorm = preg_match('#^https?://#i', $rawHp) ? $rawHp : ('https://' . $rawHp);
            if (preg_match('#^https?://[^\s<>"]+$#i', $hpNorm)) {
                $cleanHp = substr($hpNorm, 0, 160);
            }
        }

        // Flood-Check
        $wait = self::checkFlood($app, $ip, $cfg);
        if ($wait > 0) {
            return ['ok' => false, 'error' => 'Bitte warten Sie noch ' . $wait . ' Sekunden vor dem nächsten Beitrag.', 'id' => 0, 'pending' => false];
        }

        // Gäste-Spamschutz 1: Haken + Bot-Falle
        if ($uid <= 0 && (int)($cfg['guest_spam_check'] ?? 1) === 1) {
            if (empty($input['spam_check']) || !empty($input['spam_bot'])) {
                self::logInvalid($db, $cfg, $ip, $uid, $authorName, $rawText, $cleanHp, $cleanEmail);
                return ['ok' => false, 'error' => 'Bitte bestätigen Sie das Spamschutz-Häkchen.', 'id' => 0, 'pending' => false];
            }
        }

        // Gäste-Spamschutz 2: Rechenaufgabe
        if ($uid <= 0 && (int)($cfg['guest_spam_math'] ?? 1) === 1) {
            $expected = isset($_SESSION['_mnc_lb_math_a']) ? (int)$_SESSION['_mnc_lb_math_a'] : -999;
            $given = trim((string)($input['math_answer'] ?? ''));
            if ($given === '' || !ctype_digit($given) || (int)$given !== $expected) {
                self::guestMathChallenge(true);
                self::logInvalid($db, $cfg, $ip, $uid, $authorName, $rawText, $cleanHp, $cleanEmail);
                return ['ok' => false, 'error' => 'Die Rechenaufgabe wurde nicht korrekt beantwortet.', 'id' => 0, 'pending' => false];
            }
            self::guestMathChallenge(true);
        }

        // Gäste-Spamschutz 3: Core-Captcha
        if ($uid <= 0 && (int)($cfg['guest_spam_captcha'] ?? 0) === 1 && $app->captcha()->isEnabled()) {
            $ver = $app->captcha()->verify($request);
            if (empty($ver['ok'])) {
                self::logInvalid($db, $cfg, $ip, $uid, $authorName, $rawText, $cleanHp, $cleanEmail);
                return ['ok' => false, 'error' => (string)($ver['error'] ?? 'Der Sicherheitscode (Captcha) war nicht korrekt.'), 'id' => 0, 'pending' => false];
            }
        }

        $filtered = self::filterWords($rawText, $cfg, $app);
        if ($filtered['blocked']) {
            self::logInvalid($db, $cfg, $ip, $uid, $authorName, $rawText, $cleanHp, $cleanEmail);
            return ['ok' => false, 'error' => 'Ihr Beitrag enthält ein nicht erlaubtes Wort und wurde abgelehnt.', 'id' => 0, 'pending' => false];
        }

        $cleanText = $filtered['text'];
        $nameFiltered = self::filterWords($authorName, $cfg, $app);
        $authorName = $nameFiltered['text'];

        $needsApproval = ((int)($cfg['require_approval'] ?? 0) === 1 && !self::canModerate($app, $cfg));
        $now = time();

        $newId = $db->insert(self::TABLE_ENTRIES, [
            'author_id'   => $uid,
            'author_name' => $authorName,
            'ip_address'  => $ip,
            'body'        => $cleanText,
            'homepage'    => $cleanHp,
            'email'       => $cleanEmail,
            'is_valid'    => 1,
            'is_locked'   => $needsApproval ? 1 : 0,
            'edit_count'  => 0,
            'edit_user_id'=> 0,
            'created_at'  => $now,
        ]);

        // Ersteintrags-Zeitstempel setzen falls noch leer
        if ((int)$app->config()->get('plug_shoutbox_firsttime', 0) <= 0) {
            $app->config()->save($db, 'plug_shoutbox_firsttime', $now, self::CONFIG_GROUP);
        }

        $db->insert(self::TABLE_FLOOD, [
            'ip_address' => $ip,
            'created_at' => $now,
        ]);

        self::runAutoDelete($db, $cfg);
        self::sendNotifications($app, $cfg, $newId, $authorName, $cleanText, $request);

        return ['ok' => true, 'error' => '', 'id' => $newId, 'pending' => $needsApproval];
    }

    /**
     * Rendert einen einzelnen Eintrag:
     * - Modus 'box': 1:1 exakt wie der Original-Screenshot auf mynextgaming.de (schlicht ohne graue Balken/Rahmen!)
     * - Modus 'archiv': breite Karten-Ansicht mit 3D-Glanz-Icons
     *
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cfg
     * @param list<array<string, mixed>> $smilies
     */
    public static function renderEntryHtml(App $app, array $row, array $cfg, array $smilies, string $mode = 'box', string $zone = 'left'): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $id = (int)($row['id'] ?? 0);
        $uid = (int)($row['author_id'] ?? 0);
        $useMembers = (int)($cfg['recognize_users'] ?? 1) === 1;
        $nick = ($uid > 0 && $useMembers && !empty($row['user_nick'])) ? trim((string)$row['user_nick']) : trim((string)($row['author_name'] ?? 'Gast'));
        if ($nick === '') {
            $nick = 'Gast';
        }
        $ts = (int)($row['created_at'] ?? 0);
        $fullTime = $ts > 0 ? (date('d.m.Y H:i', $ts) . ' Uhr') : '';

        // Avatar-Pfad sicher prüfen
        $avatarUrl = '';
        $rawAv = trim((string)($row['user_avatar'] ?? ''));
        if ($uid > 0 && $rawAv !== '' && !str_contains($rawAv, '..')) {
            $relAv = ltrim(str_replace('\\', '/', $rawAv), '/');
            if (is_file(MNC_ROOT . '/' . $relAv)) {
                $avatarUrl = $relAv;
            }
        }

        $miniPx = max(10, min(48, (int)($cfg['avatar_mini_px'] ?? 15)));
        $avatarHtml = '';
        if ($avatarUrl !== '' && (int)($cfg['show_avatar_box'] ?? 1) === 1) {
            $img = '<img src="' . $e($avatarUrl) . '" alt="" class="mnc-lb-avatar" style="width:' . $miniPx . 'px;height:' . $miniPx . 'px;">';
            $avatarHtml = ($uid > 0 && $useMembers && (int)($cfg['link_user_profile'] ?? 1) === 1)
                ? '<a href="index.php?route=profile&amp;id=' . $uid . '" class="mnc-lb-av-link">' . $img . '</a>'
                : $img;
        }

        if ($uid > 0 && $useMembers) {
            $profileUrl = (int)($cfg['link_user_profile'] ?? 1) === 1 ? ('index.php?route=profile&id=' . $uid) : null;
            $nameRendered = $app->statusColors()->renderUsername(
                $nick,
                (string)($row['user_role_slug'] ?? 'user'),
                $mode === 'archiv' ? 'body' : $zone,
                $profileUrl,
                !empty($row['user_is_main_admin'])
            );
            $authorHtml = $avatarHtml . '<span class="mnc-lb-author">' . $nameRendered . '</span>';
        } else {
            $authorHtml = '<span class="mnc-lb-author mnc-lb-guest">' . $e($nick) . '</span>';
        }

        $curUid = $app->auth()->id();
        $canMod = self::canModerate($app, $cfg);
        $canDelBtn = $canMod && (int)($cfg['show_delete_button'] ?? 1) === 1;
        $canEdit = self::canEditEntry($app, $cfg, $row);

        $hpUrl = '';
        $rawHp = trim((string)($row['homepage'] ?? ''));
        if ($rawHp !== '') {
            $hpNorm = preg_match('#^https?://#i', $rawHp) ? $rawHp : ('https://' . $rawHp);
            if (preg_match('#^https?://[^\s<>"]+$#i', $hpNorm)) {
                $hpUrl = $hpNorm;
            }
        }
        $rawMail = trim((string)($row['email'] ?? ''));
        $showPm = $uid > 0 && $curUid > 0 && $uid !== $curUid && (int)($cfg['show_pm_link'] ?? 1) === 1;

        $bodyHtml = self::parseText((string)($row['body'] ?? ''), $cfg, $smilies, '');
        $editMark = (int)($row['edit_count'] ?? 0) > 0
            ? ' <span class="mnc-lb-edited" title="Bearbeitet">(ed.)</span>'
            : '';

        $headStyle = !empty($cfg['color_head_bg']) ? ' style="background-color:#' . $cfg['color_head_bg'] . ';padding:2px 4px;border-radius:3px;"' : '';
        $textStyle = !empty($cfg['color_text_bg']) ? ' style="background-color:#' . $cfg['color_text_bg'] . ';padding:3px 4px;border-radius:3px;"' : '';

        // =====================================================================
        // MODUS 1: 1:1 SIDEBAR-NAVBOX (EXAKT WIE MYNEXTGAMING.DE SCREENSHOT!)
        // =====================================================================
        if ($mode !== 'archiv') {
            $icons = '';
            $infoPopup = '';

            // 1. Zentrales CMS-Icon "info" + aufklappbares Info-Popover
            if ((int)($cfg['show_info_popover'] ?? 1) === 1) {
                $icons .= '<a href="#lb-info-' . $id . '" role="button" class="mnc-lb-info-btn" data-id="' . $id . '" title="' . $e($fullTime !== '' ? 'Infos (' . $fullTime . ')' : 'Beitragsinfos') . '" aria-label="Infos">'
                    . Icons::svg('info', 11)
                    . '</a>';

                $bigPx = max(15, min(120, (int)($cfg['avatar_big_px'] ?? 48)));
                $infoAv = ($avatarUrl !== '' && (int)($cfg['show_avatar_info'] ?? 1) === 1)
                    ? '<div class="mnc-lb-pop-av"><img src="' . $e($avatarUrl) . '" alt="" style="max-width:' . $bigPx . 'px;max-height:' . $bigPx . 'px;border-radius:4px;" loading="lazy"></div>'
                    : '';
                $infoRows = '<div class="mnc-lb-pop-row"><strong>Datum:</strong> ' . $e($fullTime !== '' ? $fullTime : '-') . '</div>'
                    . '<div class="mnc-lb-pop-row"><strong>Autor:</strong> ' . $e($nick) . ' <em>(' . ($uid > 0 ? 'Mitglied' : 'Gast') . ')</em></div>';
                if ($hpUrl !== '') {
                    $infoRows .= '<div class="mnc-lb-pop-row"><strong>Homepage:</strong> <a href="' . $e($hpUrl) . '" target="_blank" rel="noopener noreferrer nofollow">Link öffnen</a></div>';
                }
                if ($rawMail !== '' && $curUid > 0) {
                    $infoRows .= '<div class="mnc-lb-pop-row"><strong>E-Mail:</strong> <a href="mailto:' . $e($rawMail) . '">' . $e($rawMail) . '</a></div>';
                }
                if ($showPm) {
                    $infoRows .= '<div class="mnc-lb-pop-row"><strong>Nachricht:</strong> <a href="index.php?route=pm&amp;tab=compose&amp;to=' . rawurlencode($nick) . '">PN senden</a></div>';
                }
                if ($canMod && !empty($row['ip_address'])) {
                    $infoRows .= '<div class="mnc-lb-pop-row"><strong>IP:</strong> ' . $e((string)$row['ip_address']) . '</div>';
                }

                $infoPopup = '<div class="mnc-lb-popover" id="mnc-lb-pop-' . $id . '" style="display:none;">'
                    . '<div class="mnc-lb-pop-head"><span>Beitragsinfos</span><a href="#close" role="button" class="mnc-lb-pop-close" title="Schließen">&times;</a></div>'
                    . '<div class="mnc-lb-pop-body">' . $infoAv . '<div class="mnc-lb-pop-lines">' . $infoRows . '</div></div>'
                    . '</div>';
            }

            // 2. Zentrales CMS-Löschen-Icon (Schnelllöschen)
            if ($canDelBtn) {
                $icons .= '<a href="#lb-del-' . $id . '" role="button" class="mnc-lb-del-btn" data-id="' . $id . '" title="Beitrag löschen" aria-label="Löschen">'
                    . Icons::svg('delete-circle', 11)
                    . '</a>';
            }

            // 3. Zentrales CMS-Bearbeiten-Icon (Stift)
            if ($canEdit) {
                $icons .= '<a href="index.php?route=shoutbox&amp;edit=' . $id . '" class="mnc-lb-edit-btn" title="Beitrag bearbeiten" aria-label="Bearbeiten">'
                    . Icons::svg('edit', 11)
                    . '</a>';
            }

            return '<div class="mnc-lb-entry" data-lb-id="' . $id . '">'
                . '<div class="mnc-lb-entry-head"' . $headStyle . '>'
                . '<span class="mnc-lb-who">' . $authorHtml . '</span>'
                . '<span class="mnc-lb-icons">' . $icons . '</span>'
                . '</div>'
                . $infoPopup
                . '<div class="mnc-lb-entry-body" title="' . $e($fullTime) . '"' . $textStyle . '>' . $bodyHtml . $editMark . '</div>'
                . '</div>';
        }

        // =====================================================================
        // MODUS 2: ARCHIV-ANSICHT (zentrale freistehende CMS 3D-Glanz-SVG-Icons)
        // =====================================================================
        $actions = '';
        if ($hpUrl !== '') {
            $actions .= '<a href="' . $e($hpUrl) . '" target="_blank" rel="noopener noreferrer nofollow" class="mnc-lb-act" title="Homepage">' . Icons::svg('globe', 14) . '</a>';
        }
        if ($showPm) {
            $actions .= '<a href="index.php?route=pm&amp;tab=compose&amp;to=' . rawurlencode($nick) . '" class="mnc-lb-act" title="Private Nachricht senden">' . Icons::svg('mail', 14) . '</a>';
        }
        if ($canEdit) {
            $actions .= '<a href="index.php?route=shoutbox&amp;edit=' . $id . '" class="mnc-lb-act" title="Beitrag bearbeiten">' . Icons::svg('edit', 14) . '</a>';
        }
        if ($canDelBtn) {
            $actions .= '<button type="button" class="mnc-lb-act mnc-lb-del-btn" data-id="' . $id . '" title="Beitrag löschen">' . Icons::svg('delete-circle', 14) . '</button>';
        }

        return '<div class="mnc-lb-arch-item" data-lb-id="' . $id . '">'
            . '<div class="mnc-lb-arch-meta">'
            . '<span class="mnc-lb-who">' . $authorHtml . '</span>'
            . '<span class="mnc-lb-arch-right">'
            . '<span class="mnc-lb-arch-time">' . $e($fullTime) . '</span>'
            . $actions
            . '</span>'
            . '</div>'
            . '<div class="mnc-lb-arch-body">' . $bodyHtml . $editMark . '</div>'
            . '</div>';
    }

    /**
     * Rendert die Smilie-Auswahlbuttons.
     *
     * @param list<array<string, mixed>> $smilies
     * @param array<string, mixed> $cfg
     */
    public static function renderSmiliePicker(array $smilies, array $cfg, bool $boxOnly = true): string
    {
        if ((int)($cfg['allow_smilies'] ?? 1) !== 1 || $smilies === []) {
            return '';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $dir = (string)($cfg['smilie_dir'] ?? 'uploads/shoutbox_smilies/');
        $out = '';
        foreach ($smilies as $sm) {
            if ($boxOnly && (int)($sm['show_in_box'] ?? 1) !== 1) {
                continue;
            }
            $code = trim((string)($sm['code'] ?? ''));
            $file = trim((string)($sm['file_name'] ?? ''));
            if ($code === '' || !self::isSafeSmilieFile($file)) {
                continue;
            }
            $alt = (string)(($sm['alt_text'] ?? '') !== '' ? $sm['alt_text'] : $code);
            $out .= '<button type="button" class="mnc-lb-sm-btn" data-code="' . $e($code) . '" title="' . $e($alt . ' (' . $code . ')') . '">'
                . '<img src="' . $e($dir . $file) . '" alt="' . $e($alt) . '" loading="lazy"></button>';
        }
        return $out;
    }

    /**
     * Berechnet Statistik-Daten: Gesamt, Mitglieder/Gäste, Top-15-Chatter, Top-12-Smilies.
     *
     * @return array<string, mixed>
     */
    public static function collectStats(Database $db, Config $config): array
    {
        self::ensureSchema($db);
        $eTbl = $db->table(self::TABLE_ENTRIES);
        $uTbl = $db->table('users');

        $row = $db->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN author_id > 0 THEN 1 ELSE 0 END) AS members_cnt,
                    SUM(CASE WHEN author_id = 0 THEN 1 ELSE 0 END) AS guests_cnt,
                    MIN(CASE WHEN created_at > 0 THEN created_at ELSE NULL END) AS min_ts,
                    MAX(created_at) AS max_ts
             FROM {$eTbl} WHERE is_valid = 1 AND is_locked = 0"
        );
        $total = (int)($row['total'] ?? 0);
        $members = (int)($row['members_cnt'] ?? 0);
        $guests = (int)($row['guests_cnt'] ?? 0);
        $firstTs = (int)$config->get('plug_shoutbox_firsttime', 0);
        if ($firstTs <= 0) {
            $firstTs = (int)($row['min_ts'] ?? 0);
        }
        $daysActive = $firstTs > 0 ? max(1, (int)floor((time() - $firstTs) / 86400)) : 1;
        $perDay = $total > 0 ? round($total / $daysActive, 2) : 0.0;

        $rawChatters = $db->fetchAll(
            "SELECT e.author_id,
                    COALESCE(NULLIF(u.username, ''), e.author_name) AS display_name,
                    u.role_slug, u.is_main_admin
             FROM {$eTbl} e
             LEFT JOIN {$uTbl} u ON u.id = e.author_id AND e.author_id > 0
             WHERE e.is_valid = 1 AND e.is_locked = 0"
        );
        $agg = [];
        foreach ($rawChatters as $rc) {
            $aid = (int)($rc['author_id'] ?? 0);
            $dname = trim((string)($rc['display_name'] ?? 'Gast'));
            if ($dname === '') {
                $dname = 'Gast';
            }
            $k = $aid > 0 ? ('u_' . $aid) : ('g_' . mb_strtolower($dname));
            if (!isset($agg[$k])) {
                $agg[$k] = [
                    'author_id'     => $aid,
                    'display_name'  => $dname,
                    'role_slug'     => (string)($rc['role_slug'] ?? 'user'),
                    'is_main_admin' => !empty($rc['is_main_admin']) ? 1 : 0,
                    'cnt'           => 0,
                ];
            }
            $agg[$k]['cnt']++;
        }
        usort($agg, static fn(array $a, array $b): int => ((int)$b['cnt']) <=> ((int)$a['cnt']));
        $topChatters = array_slice(array_values($agg), 0, 15);

        // Beliebteste 12 Smilies zählen
        $smilies = self::getSmilies($db, true);
        $topSmilies = [];
        if ($smilies !== [] && $total > 0) {
            $texts = $db->fetchAll("SELECT body FROM {$eTbl} WHERE is_valid = 1 AND is_locked = 0");
            foreach ($smilies as $sm) {
                $code = trim((string)($sm['code'] ?? ''));
                if ($code === '') {
                    continue;
                }
                $c = 0;
                foreach ($texts as $t) {
                    $c += substr_count((string)($t['body'] ?? ''), $code);
                }
                if ($c > 0) {
                    $sm['uses'] = $c;
                    $topSmilies[] = $sm;
                }
            }
            usort($topSmilies, static fn(array $a, array $b): int => ((int)$b['uses']) <=> ((int)$a['uses']));
            $topSmilies = array_slice($topSmilies, 0, 12);
        }

        return [
            'total'        => $total,
            'members'      => $members,
            'guests'       => $guests,
            'first_ts'     => $firstTs,
            'last_ts'      => (int)($row['max_ts'] ?? 0),
            'per_day'      => $perDay,
            'count_archiv' => (int)$config->get('plug_shoutbox_count_archiv', 0),
            'count_stats'  => (int)$config->get('plug_shoutbox_count_stats', 0),
            'top_chatters' => $topChatters,
            'top_smilies'  => $topSmilies,
        ];
    }
}
