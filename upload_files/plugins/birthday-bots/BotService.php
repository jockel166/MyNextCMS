<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\BirthdayBots;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Models\Forum;
use MyNextCMS\Models\PrivateMessage;
use MyNextCMS\Models\ProfileExtras;
use Throwable;

/**
 * Kern-Service für Geburtstagskalender, Birthday Bot, Welcome Bot & Online Bot (0 Core-Patches).
 */
final class BotService
{
    public const string TABLE_LOGS = 'plug_bot_logs';
    public const string CONFIG_GROUP = 'plugin_birthday_bots';
    public const string CONFIG_KEY = 'plug_birthday_bots_config';
    public const string CONFIG_LAST_BDAY_DATE = 'plug_birthday_bots_last_bday_date';
    public const string CONFIG_LAST_ONLINE_TS = 'plug_birthday_bots_last_online_ts';

    /** @var list<string> */
    private const array BIRTHDAY_QUOTES = [
        'Möge dein neues Lebensjahr voller Gesundheit, Erfolg und unvergesslicher Momente sein!',
        'Bleib so wie du bist – alles Gute und jede Menge Glück im neuen Lebensjahr!',
        'Auf ein fantastisches neues Jahr voller Siege, Gesundheit und guter Laune!',
        'Ein weiteres Jahr voller Abenteuer liegt vor dir – genieße deinen Ehrentag in vollen Zügen!',
        'Gesundheit, Glück und immer den richtigen Teamgeist wünschen wir dir zum Geburtstag!',
    ];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_birthday_bots')) {
            return;
        }
        static $done = [];
        $key = spl_object_id($db);
        if (isset($done[$key])) {
            return;
        }
        $done[$key] = true;

        $tbl = $db->table(self::TABLE_LOGS);
        $isSqlite = strtolower((string)$db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME)) === 'sqlite';
        if ($isSqlite) {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$tbl} (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                bot_type VARCHAR(24) NOT NULL,
                user_id INTEGER NOT NULL DEFAULT 0,
                username VARCHAR(80) NOT NULL DEFAULT '',
                ref_year INTEGER NOT NULL DEFAULT 0,
                channel VARCHAR(24) NOT NULL DEFAULT '',
                ref_id INTEGER NOT NULL DEFAULT 0,
                summary VARCHAR(255) NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $db->pdo()->exec("CREATE INDEX IF NOT EXISTS idx_mnc_botlogs_lookup ON {$tbl} (bot_type, user_id, ref_year, channel)");
        } else {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$tbl} (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                bot_type VARCHAR(24) NOT NULL,
                user_id INT UNSIGNED NOT NULL DEFAULT 0,
                username VARCHAR(80) NOT NULL DEFAULT '',
                ref_year SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                channel VARCHAR(24) NOT NULL DEFAULT '',
                ref_id INT UNSIGNED NOT NULL DEFAULT 0,
                summary VARCHAR(255) NOT NULL DEFAULT '',
                created_at INT UNSIGNED NOT NULL DEFAULT 0,
                KEY idx_botlogs_lookup (bot_type, user_id, ref_year, channel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        $db->markSchemaChecked('plug_birthday_bots');
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            // Birthday Bot (1:1 alle Kanäle & Optionen)
            'birthday_post' => 1,
            'birthday_pgb' => 1,
            'birthday_pn' => 0,
            'birthday_email' => 0,
            'birthday_board_id' => 0,
            'birthday_create_topic' => 0,
            'birthday_user_id' => 0,
            'birthday_thread_title' => 'Alles Gute {USERNICK} zum Geburtstag',
            'birthday_thread_text' => "{GRAPHIC}\n\nAlles Gute {USERNICK} zu deinem {AGE}. Geburtstag vom gesamten {SITENAME} Team!\n\n{QUOTE}",
            'birthday_thread_id' => 0,
            'birthday_graphic' => 'plugins/birthday-bots/assets/birthday_bot.svg',
            'birthday_icon' => 'post-cake',
            'birthday_nav_days' => 7,

            // Welcome Bot (1:1 Forum + optional PN)
            'welcome_enabled' => 1,
            'welcome_pm_enabled' => 0,
            'welcome_board_id' => 0,
            'welcome_create_topic' => 0,
            'welcome_user_id' => 0,
            'welcome_thread_title' => 'Herzlich willkommen {USERNICK}',
            'welcome_thread_text' => "Herzlich willkommen {USERNICK}\n\nVielen Dank für deine Anmeldung, wir wünschen dir auf {HOMEPAGE} viel Spaß sowie einen netten Aufenthalt.\n\nMit freundlichen Grüßen\nDas {SITENAME} Team",
            'welcome_thread_id' => 0,
            'welcome_icon' => 'post-smile',

            // Online Bot (1:1 Präsenz & Wortfilter-Verwarnung)
            'online_bot_enabled' => 0,
            'online_bot_user_id' => 0,
            'online_bot_ip' => '',
            'online_bot_browser' => 'Homepage Browser',
            'online_bot_blacklist' => '',
            'online_bot_warn_title' => 'Online Bot Verwarnung',
            'online_bot_warn_text' => '[b]Bitte unterlasse solche Ausdrücke in unserer Community.[/b]',
        ];
    }

    /** @return array<string, mixed> */
    public static function getConfig(Config $config): array
    {
        $raw = $config->get(self::CONFIG_KEY, null);
        $arr = is_array($raw) ? $raw : (is_string($raw) ? json_decode($raw, true) : []);
        if (!is_array($arr)) {
            $arr = [];
        }
        return array_merge(self::defaultConfig(), $arr);
    }

    /** @param array<string, mixed> $data */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $merged = array_merge(self::defaultConfig(), $data);
        $config->save($db, self::CONFIG_KEY, $merged, self::CONFIG_GROUP);
    }

    // =========================================================================
    // GEBURTSTAGSKALENDER & STERNZEICHEN-ABFRAGEN
    // =========================================================================

    /**
     * Liefert alle aktiven Mitglieder mit gültigem Geburtsdatum inkl. Sternzeichen & nächstem Geburtstag.
     *
     * @return list<array<string, mixed>>
     */
    public static function listBirthdays(
        Database $db,
        string $mode = 'all',
        int $filterMonth = 0,
        string $searchUser = '',
        string $zodiacSlug = '',
        ?int $nowTs = null
    ): array {
        $now = $nowTs ?? time();
        $todayY = (int)date('Y', $now);
        $todayM = (int)date('n', $now);
        $todayD = (int)date('j', $now);
        $todayMid = (int)strtotime(sprintf('%04d-%02d-%02d 00:00:00', $todayY, $todayM, $todayD));

        $uTbl = $db->table('users');
        $rows = $db->fetchAll(
            "SELECT id, username, role_slug, is_main_admin, birthday, avatar_path
             FROM {$uTbl}
             WHERE status = 1 AND birthday IS NOT NULL AND birthday != '' AND birthday != '0000-00-00'
             ORDER BY LOWER(username) ASC"
        );

        $searchNeedle = mb_strtolower(trim($searchUser));
        $out = [];
        foreach ($rows as $r) {
            $rawBd = trim((string)$r['birthday']);
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $rawBd, $m) !== 1) {
                continue;
            }
            $by = (int)$m[1];
            $bm = (int)$m[2];
            $bd = (int)$m[3];
            if ($by < 1900 || !checkdate($bm, $bd, $by)) {
                continue;
            }

            $zod = Zodiac::forDate($bm, $bd);
            $isToday = ($bm === $todayM && $bd === $todayD);

            // Nächster Geburtstag & Alter
            $targetYear = $todayY;
            $candDay = ($bm === 2 && $bd === 29 && !checkdate(2, 29, $targetYear)) ? 28 : $bd;
            $candTs = (int)strtotime(sprintf('%04d-%02d-%02d 00:00:00', $targetYear, $bm, $candDay));
            if ($candTs < $todayMid) {
                $targetYear++;
                $candDay = ($bm === 2 && $bd === 29 && !checkdate(2, 29, $targetYear)) ? 28 : $bd;
                $candTs = (int)strtotime(sprintf('%04d-%02d-%02d 00:00:00', $targetYear, $bm, $candDay));
            }
            $daysUntil = (int)round(($candTs - $todayMid) / 86400);
            $nextAge = max(0, $targetYear - $by);
            $currentAge = max(0, $todayY - $by - (($bm > $todayM || ($bm === $todayM && $bd > $todayD)) ? 1 : 0));

            if ($mode === 'today' && !$isToday) {
                continue;
            }
            if ($mode === 'month') {
                $wantM = $filterMonth >= 1 && $filterMonth <= 12 ? $filterMonth : $todayM;
                if ($bm !== $wantM) {
                    continue;
                }
            } elseif ($filterMonth >= 1 && $filterMonth <= 12 && $bm !== $filterMonth) {
                continue;
            }
            if ($zodiacSlug !== '' && $zod['slug'] !== $zodiacSlug) {
                continue;
            }
            if ($searchNeedle !== '' && !str_contains(mb_strtolower((string)$r['username']), $searchNeedle)) {
                continue;
            }

            $out[] = [
                'id' => (int)$r['id'],
                'username' => (string)$r['username'],
                'role_slug' => (string)$r['role_slug'],
                'is_main_admin' => (int)$r['is_main_admin'],
                'avatar_path' => (string)($r['avatar_path'] ?? ''),
                'birthday' => $rawBd,
                'birth_day' => $bd,
                'birth_month' => $bm,
                'birth_year' => $by,
                'born_label' => $bd . '.' . $bm . '.' . $by,
                'next_date_label' => $bd . '.' . $bm . '.' . $targetYear,
                'next_age' => $nextAge,
                'current_age' => $currentAge,
                'days_until' => $daysUntil,
                'is_today' => $isToday,
                'zodiac' => $zod,
            ];
        }

        if ($mode === 'month') {
            usort($out, static fn(array $a, array $b): int => ($a['birth_day'] <=> $b['birth_day']) ?: strcasecmp((string)$a['username'], (string)$b['username']));
        }
        return $out;
    }

    /** @return list<array<string, mixed>> */
    public static function upcomingWithinDays(Database $db, int $daysAhead = 7, int $limit = 15, ?int $nowTs = null): array
    {
        $all = self::listBirthdays($db, 'all', 0, '', '', $nowTs);
        $filtered = array_values(array_filter(
            $all,
            static fn(array $b): bool => (int)$b['days_until'] >= 0 && (int)$b['days_until'] <= max(0, $daysAhead)
        ));
        usort($filtered, static fn(array $a, array $b): int => ($a['days_until'] <=> $b['days_until']) ?: strcasecmp((string)$a['username'], (string)$b['username']));
        return array_slice($filtered, 0, max(1, $limit));
    }

    // =========================================================================
    // AUTOMATISCHER PSEUDO-CRON (BIRTHDAY BOT + ONLINE BOT)
    // =========================================================================

    public static function tickOnRequest(App $app): void
    {
        try {
            $db = $app->db();
            $cfg = self::getConfig($app->config());
            $now = time();

            // 1. Online Bot Heartbeat (höchstens alle 4 Minuten aktualisieren)
            if (!empty($cfg['online_bot_enabled']) && (int)$cfg['online_bot_user_id'] > 0) {
                $lastOnline = $app->config()->getInt(self::CONFIG_LAST_ONLINE_TS, 0);
                if (($now - $lastOnline) >= 240) {
                    $app->config()->save($db, self::CONFIG_LAST_ONLINE_TS, $now, self::CONFIG_GROUP);
                    self::pulseOnlineBot($db, (int)$cfg['online_bot_user_id'], $now);
                }
            }

            // 2. Birthday Bot 1× täglich automatisch ausführen
            $anyBdayChannel = !empty($cfg['birthday_post']) || !empty($cfg['birthday_pgb'])
                || !empty($cfg['birthday_pn']) || !empty($cfg['birthday_email']);
            if ($anyBdayChannel) {
                $todayStr = date('Y-m-d', $now);
                $lastRun = $app->config()->getString(self::CONFIG_LAST_BDAY_DATE, '');
                if ($lastRun !== $todayStr) {
                    $app->config()->save($db, self::CONFIG_LAST_BDAY_DATE, $todayStr, self::CONFIG_GROUP);
                    self::runBirthdayBot($app, $now);
                }
            }
        } catch (Throwable) {
            // Niemals den Seitenaufruf blockieren
        }
    }

    public static function pulseOnlineBot(Database $db, int $botUserId, ?int $nowTs = null): bool
    {
        if ($botUserId <= 0) {
            return false;
        }
        $now = $nowTs ?? time();
        return $db->update('users', ['last_activity_at' => $now], ['id' => $botUserId, 'status' => 1]) > 0;
    }

    // =========================================================================
    // BIRTHDAY BOT AUSFÜHREN (FORUM + PGB + PN + E-MAIL, 100 % IDEMPOTENT)
    // =========================================================================

    /**
     * @return array{checked: int, sent: int, skipped: int, details: list<string>}
     */
    public static function runBirthdayBot(App $app, ?int $nowTs = null): array
    {
        $db = $app->db();
        self::ensureSchema($db);
        $cfg = self::getConfig($app->config());
        $now = $nowTs ?? time();
        $year = (int)date('Y', $now);

        $todayList = self::listBirthdays($db, 'today', 0, '', '', $now);
        $res = ['checked' => count($todayList), 'sent' => 0, 'skipped' => 0, 'details' => []];
        if ($todayList === []) {
            return $res;
        }

        $botUser = self::resolveBotUser($db, (int)$cfg['birthday_user_id']);
        if ($botUser === null) {
            $res['details'][] = 'Kein aktiver Bot-Benutzer konfiguriert.';
            return $res;
        }

        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $siteUrl = $app->config()->getString('site_url', '');
        $forum = new Forum($db);
        $pm = new PrivateMessage($db);
        $extras = new ProfileExtras($db);

        foreach ($todayList as $b) {
            $uid = (int)$b['id'];
            $uname = (string)$b['username'];
            if ($uid === (int)$botUser['id']) {
                continue;
            }

            $vars = self::buildPlaceholders($uname, (int)$b['next_age'], (string)$b['zodiac']['name'], $siteName, $siteUrl, (string)$cfg['birthday_graphic']);
            $title = strtr((string)$cfg['birthday_thread_title'], $vars);
            $body = strtr((string)$cfg['birthday_thread_text'], $vars);
            $plainBody = trim((string)preg_replace('/\[[^\]]+\]/', '', $body));

            // 1. Forum-Beitrag / Thema
            if (!empty($cfg['birthday_post'])) {
                if (self::hasLog($db, 'birthday', $uid, $year, 'forum')) {
                    $res['skipped']++;
                } else {
                    $refId = self::postToForum(
                        $forum,
                        (int)$botUser['id'],
                        (string)$botUser['username'],
                        (int)$cfg['birthday_thread_id'],
                        (int)$cfg['birthday_board_id'],
                        !empty($cfg['birthday_create_topic']),
                        $title,
                        $body,
                        (string)$cfg['birthday_icon']
                    );
                    if ($refId > 0) {
                        self::addLog($db, 'birthday', $uid, $uname, $year, 'forum', $refId, 'Foren-Geburtstagsgruß: ' . $title);
                        $res['sent']++;
                        $res['details'][] = "Forum: {$uname} (#{$refId})";
                    }
                }
            }

            // 2. Persönliches Profil-Gästebuch (PGB)
            if (!empty($cfg['birthday_pgb'])) {
                if (self::hasLog($db, 'birthday', $uid, $year, 'pgb')) {
                    $res['skipped']++;
                } else {
                    try {
                        $pgbBody = mb_substr($title . "\n\n" . $body, 0, 1950);
                        $pgbId = $extras->addGuestbookEntry($uid, (int)$botUser['id'], (string)$botUser['username'], $pgbBody);
                        self::addLog($db, 'birthday', $uid, $uname, $year, 'pgb', $pgbId, 'Profil-Gästebuch-Gruß');
                        $res['sent']++;
                        $res['details'][] = "PGB: {$uname} (#{$pgbId})";
                    } catch (Throwable) {
                        // Überspringen bei PGB-Validierungsfehler
                    }
                }
            }

            // 3. Private Nachricht (PN)
            if (!empty($cfg['birthday_pn'])) {
                if (self::hasLog($db, 'birthday', $uid, $year, 'pm')) {
                    $res['skipped']++;
                } else {
                    try {
                        $pmId = $pm->send((int)$botUser['id'], $uid, mb_substr($title, 0, 175), mb_substr($body, 0, 11500));
                        self::addLog($db, 'birthday', $uid, $uname, $year, 'pm', $pmId, 'Geburtstags-PN');
                        $res['sent']++;
                        $res['details'][] = "PN: {$uname} (#{$pmId})";
                    } catch (Throwable) {
                        // Überspringen
                    }
                }
            }

            // 4. E-Mail
            if (!empty($cfg['birthday_email'])) {
                if (self::hasLog($db, 'birthday', $uid, $year, 'email')) {
                    $res['skipped']++;
                } else {
                    $email = (string)($db->fetchValue('SELECT email FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) ?? '');
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                        try {
                            $app->mailer()->send($email, $title, $plainBody !== '' ? $plainBody : $title, false);
                            self::addLog($db, 'birthday', $uid, $uname, $year, 'email', $uid, 'Geburtstags-E-Mail an ' . $email);
                            $res['sent']++;
                            $res['details'][] = "E-Mail: {$uname}";
                        } catch (Throwable) {
                            // Mail-Fehler tolerieren
                        }
                    }
                }
            }
        }

        return $res;
    }

    // =========================================================================
    // WELCOME BOT AUSFÜHREN (BEI REGISTRIERUNG / AKTIVIERUNG, 100 % IDEMPOTENT)
    // =========================================================================

    /**
     * @return array{ok: bool, forum_ref: int, pm_ref: int}
     */
    public static function triggerWelcomeBot(App $app, int $newUserId, string $newUsername): array
    {
        $db = $app->db();
        self::ensureSchema($db);
        $cfg = self::getConfig($app->config());
        $result = ['ok' => false, 'forum_ref' => 0, 'pm_ref' => 0];

        if ($newUserId <= 0 || trim($newUsername) === '') {
            return $result;
        }
        if (empty($cfg['welcome_enabled']) && empty($cfg['welcome_pm_enabled'])) {
            return $result;
        }

        $botUser = self::resolveBotUser($db, (int)$cfg['welcome_user_id']);
        if ($botUser === null || (int)$botUser['id'] === $newUserId) {
            return $result;
        }

        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $siteUrl = $app->config()->getString('site_url', '');
        $vars = self::buildPlaceholders($newUsername, 0, '', $siteName, $siteUrl, '');
        $title = strtr((string)$cfg['welcome_thread_title'], $vars);
        $body = strtr((string)$cfg['welcome_thread_text'], $vars);

        if (!empty($cfg['welcome_enabled']) && !self::hasLog($db, 'welcome', $newUserId, 0, 'forum')) {
            $forum = new Forum($db);
            $refId = self::postToForum(
                $forum,
                (int)$botUser['id'],
                (string)$botUser['username'],
                (int)$cfg['welcome_thread_id'],
                (int)$cfg['welcome_board_id'],
                !empty($cfg['welcome_create_topic']),
                $title,
                $body,
                (string)$cfg['welcome_icon']
            );
            if ($refId > 0) {
                self::addLog($db, 'welcome', $newUserId, $newUsername, 0, 'forum', $refId, 'Willkommens-Beitrag: ' . $title);
                $result['forum_ref'] = $refId;
                $result['ok'] = true;
            }
        }

        if (!empty($cfg['welcome_pm_enabled']) && !self::hasLog($db, 'welcome', $newUserId, 0, 'pm')) {
            try {
                $pm = new PrivateMessage($db);
                $pmId = $pm->send((int)$botUser['id'], $newUserId, mb_substr($title, 0, 175), mb_substr($body, 0, 11500));
                self::addLog($db, 'welcome', $newUserId, $newUsername, 0, 'pm', $pmId, 'Willkommens-PN');
                $result['pm_ref'] = $pmId;
                $result['ok'] = true;
            } catch (Throwable) {
                // Überspringen
            }
        }

        return $result;
    }

    // =========================================================================
    // ONLINE BOT BLACKLIST-PRÜFUNG & VERWARNUNGS-PN
    // =========================================================================

    /**
     * Prüft einen Text gegen die Online-Bot-Blacklist und sendet bei Treffer eine Verwarnungs-PN.
     *
     * @return array{matched: bool, word: string, pm_id: int}
     */
    public static function checkAndWarnBlacklist(App $app, int $targetUserId, string $targetUsername, string $text): array
    {
        $db = $app->db();
        self::ensureSchema($db);
        $cfg = self::getConfig($app->config());
        if (empty($cfg['online_bot_enabled']) || $targetUserId <= 0) {
            return ['matched' => false, 'word' => '', 'pm_id' => 0];
        }

        $rawList = trim((string)$cfg['online_bot_blacklist']);
        if ($rawList === '') {
            return ['matched' => false, 'word' => '', 'pm_id' => 0];
        }

        $words = preg_split('/\r?\n/', $rawList) ?: [];
        $hay = mb_strtolower($text);
        $matchedWord = '';
        foreach ($words as $w) {
            $cw = trim($w);
            if ($cw !== '' && str_contains($hay, mb_strtolower($cw))) {
                $matchedWord = $cw;
                break;
            }
        }
        if ($matchedWord === '') {
            return ['matched' => false, 'word' => '', 'pm_id' => 0];
        }

        $botUser = self::resolveBotUser($db, (int)$cfg['online_bot_user_id']);
        $pmId = 0;
        if ($botUser !== null && (int)$botUser['id'] !== $targetUserId) {
            try {
                $pm = new PrivateMessage($db);
                $subj = trim((string)$cfg['online_bot_warn_title']) ?: 'Online Bot Verwarnung';
                $msg = trim((string)$cfg['online_bot_warn_text']) ?: 'Bitte achte auf deine Ausdrucksweise.';
                $pmId = $pm->send((int)$botUser['id'], $targetUserId, mb_substr($subj, 0, 175), mb_substr($msg, 0, 11500));
                self::addLog($db, 'online_warn', $targetUserId, $targetUsername, (int)date('Y'), 'pm', $pmId, 'Blacklist-Treffer: ' . $matchedWord);
            } catch (Throwable) {
                $pmId = 0;
            }
        }

        return ['matched' => true, 'word' => $matchedWord, 'pm_id' => $pmId];
    }

    // =========================================================================
    // HILFSMETHODEN & LOGGING
    // =========================================================================

    /** @return array<string, string> */
    public static function buildPlaceholders(
        string $username,
        int $age,
        string $zodiacName,
        string $siteName,
        string $siteUrl,
        string $graphicUrl
    ): array {
        $g = trim($graphicUrl);
        $graphicTag = '';
        if ($g !== '') {
            $safe = Security::sanitizeUrl($g, true);
            if ($safe !== '') {
                $graphicTag = '[img]' . $safe . '[/img]';
            }
        }
        $quote = self::BIRTHDAY_QUOTES[abs(crc32($username . date('Y-m-d'))) % count(self::BIRTHDAY_QUOTES)];
        return [
            '{USERNICK}' => $username,
            '{ALTER}' => (string)$age,
            '{AGE}' => (string)$age,
            '{SITENAME}' => $siteName,
            '{HOMEPAGE}' => $siteName !== '' ? $siteName : $siteUrl,
            '{SITEURL}' => $siteUrl,
            '{STERNZEICHEN}' => $zodiacName,
            '{GRAFIK}' => $graphicTag,
            '{GRAPHIC}' => $graphicTag,
            '{QUOTE}' => $quote,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function resolveBotUser(Database $db, int $preferredId): ?array
    {
        $uTbl = $db->table('users');
        if ($preferredId > 0) {
            $u = $db->fetchOne("SELECT id, username, role_slug FROM {$uTbl} WHERE id = ? AND status = 1 LIMIT 1", [$preferredId]);
            if ($u !== null) {
                return $u;
            }
        }
        return $db->fetchOne("SELECT id, username, role_slug FROM {$uTbl} WHERE status = 1 AND is_main_admin = 1 ORDER BY id ASC LIMIT 1")
            ?? $db->fetchOne("SELECT id, username, role_slug FROM {$uTbl} WHERE status = 1 ORDER BY id ASC LIMIT 1");
    }

    private static function postToForum(
        Forum $forum,
        int $botUserId,
        string $botUsername,
        int $threadId,
        int $boardId,
        bool $createTopic,
        string $title,
        string $body,
        string $icon
    ): int {
        $cleanTitle = trim($title) !== '' ? trim($title) : 'Bot-Nachricht';
        $cleanBody = trim($body) !== '' ? trim($body) : $cleanTitle;

        // 1. Bestehendes Thema beantworten (sofern konfiguriert & nicht explizit Neues Thema erzwungen)
        if ($threadId > 0 && !$createTopic) {
            $topic = $forum->findTopic($threadId);
            if ($topic !== null) {
                try {
                    return $forum->replyTopic($threadId, $botUserId, $botUsername, $cleanBody, '', $icon);
                } catch (Throwable) {
                    return 0;
                }
            }
        }

        // 2. Neues Thema im gewählten Board anlegen
        if ($boardId > 0 && $forum->findBoard($boardId) !== null) {
            try {
                return $forum->createTopic($boardId, $botUserId, $botUsername, $cleanTitle, $cleanBody, 0, '', '', [], false, false, 'user', false, $icon);
            } catch (Throwable) {
                return 0;
            }
        }

        // 3. Fallback: Bestehendes Thema nutzen, falls Board nicht gewählt
        if ($threadId > 0 && $forum->findTopic($threadId) !== null) {
            try {
                return $forum->replyTopic($threadId, $botUserId, $botUsername, $cleanBody, '', $icon);
            } catch (Throwable) {
                return 0;
            }
        }

        return 0;
    }

    public static function hasLog(Database $db, string $botType, int $userId, int $refYear, string $channel): bool
    {
        self::ensureSchema($db);
        $cnt = (int)($db->fetchValue(
            'SELECT COUNT(*) FROM ' . $db->table(self::TABLE_LOGS) . ' WHERE bot_type = ? AND user_id = ? AND ref_year = ? AND channel = ?',
            [$botType, $userId, $refYear, $channel]
        ) ?? 0);
        return $cnt > 0;
    }

    public static function addLog(
        Database $db,
        string $botType,
        int $userId,
        string $username,
        int $refYear,
        string $channel,
        int $refId,
        string $summary
    ): int {
        self::ensureSchema($db);
        return $db->insert(self::TABLE_LOGS, [
            'bot_type' => mb_substr($botType, 0, 24),
            'user_id' => max(0, $userId),
            'username' => mb_substr($username, 0, 80),
            'ref_year' => max(0, $refYear),
            'channel' => mb_substr($channel, 0, 24),
            'ref_id' => max(0, $refId),
            'summary' => mb_substr($summary, 0, 255),
            'created_at' => time(),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public static function recentLogs(Database $db, int $limit = 50): array
    {
        self::ensureSchema($db);
        return $db->fetchAll(
            'SELECT * FROM ' . $db->table(self::TABLE_LOGS) . ' ORDER BY created_at DESC, id DESC LIMIT ?',
            [max(1, min(200, $limit))]
        );
    }
}
