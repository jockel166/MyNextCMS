<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\GamesDicePoker;

use InvalidArgumentException;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use PDO;

/**
 * Clean-Room Würfelpoker-Spiel-Engine, Highscore-, Tagespunkte-, Statistik- & Kommentar-Service.
 *
 * Alle Würfelwürfe und Wertungen laufen strikt serverseitig (manipulationssicher, PHP 8.5,
 * 100 % Prepared Statements, SQLite- & MySQL/MariaDB-kompatibel).
 */
final class DicePokerService
{
    public const string GAMES_TABLE = 'plug_dicepoker_games';
    public const string COMMENTS_TABLE = 'plug_dicepoker_comments';
    public const string CFG_KEY = 'dicepoker_settings';

    /** @var array<int, bool> */
    private static array $schemaReady = [];

    /** @var array<string, array{label: string, block: string, hint: string}> */
    public const array FIELDS = [
        'f_ones'           => ['label' => 'Einser (1er)',       'block' => 'top',    'hint' => 'Alle 1er zählen'],
        'f_twos'           => ['label' => 'Zweier (2er)',       'block' => 'top',    'hint' => 'Alle 2er zählen'],
        'f_threes'         => ['label' => 'Dreier (3er)',       'block' => 'top',    'hint' => 'Alle 3er zählen'],
        'f_fours'          => ['label' => 'Vierer (4er)',       'block' => 'top',    'hint' => 'Alle 4er zählen'],
        'f_fives'          => ['label' => 'Fünfer (5er)',       'block' => 'top',    'hint' => 'Alle 5er zählen'],
        'f_sixes'          => ['label' => 'Sechser (6er)',      'block' => 'top',    'hint' => 'Alle 6er zählen'],
        'f_three_kind'     => ['label' => 'Dreierpasch',        'block' => 'bottom', 'hint' => 'Min. 3 gleiche → Summe aller Würfel'],
        'f_four_kind'      => ['label' => 'Viererpasch',        'block' => 'bottom', 'hint' => 'Min. 4 gleiche → Summe aller Würfel'],
        'f_full_house'     => ['label' => 'Full House',         'block' => 'bottom', 'hint' => '3 gleiche + 2 gleiche → 25 Pkt.'],
        'f_small_straight' => ['label' => 'Kleine Straße',      'block' => 'bottom', 'hint' => '4 aufeinanderfolgende → 30 Pkt.'],
        'f_large_straight' => ['label' => 'Große Straße',       'block' => 'bottom', 'hint' => '5 aufeinanderfolgende → 40 Pkt.'],
        'f_five_kind'        => ['label' => '5er-Pasch',            'block' => 'bottom', 'hint' => '5 gleiche Würfel → 50 Pkt.'],
        'f_chance'         => ['label' => 'Chance / Krempel',   'block' => 'bottom', 'hint' => 'Summe aller 5 Würfel'],
    ];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_dicepoker')) {
            return;
        }
        $pdoKey = spl_object_id($db->pdo());
        if (isset(self::$schemaReady[$pdoKey])) {
            return;
        }
        $gTbl = $db->table(self::GAMES_TABLE);
        $cTbl = $db->table(self::COMMENTS_TABLE);
        $isSqlite = strtolower((string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'sqlite';

        if ($isSqlite) {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$gTbl} (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL DEFAULT 0,
                user_name TEXT NOT NULL DEFAULT '',
                started_at INTEGER NOT NULL DEFAULT 0,
                finished_at INTEGER NOT NULL DEFAULT 0,
                f_ones INTEGER NULL,
                f_twos INTEGER NULL,
                f_threes INTEGER NULL,
                f_fours INTEGER NULL,
                f_fives INTEGER NULL,
                f_sixes INTEGER NULL,
                sum_top INTEGER NOT NULL DEFAULT 0,
                top_bonus INTEGER NOT NULL DEFAULT 0,
                top_total INTEGER NOT NULL DEFAULT 0,
                f_three_kind INTEGER NULL,
                f_four_kind INTEGER NULL,
                f_full_house INTEGER NULL,
                f_small_straight INTEGER NULL,
                f_large_straight INTEGER NULL,
                f_five_kind INTEGER NULL,
                f_chance INTEGER NULL,
                bonus_five_kind INTEGER NOT NULL DEFAULT 0,
                sum_bottom INTEGER NOT NULL DEFAULT 0,
                total_score INTEGER NOT NULL DEFAULT 0,
                dice_json TEXT NOT NULL DEFAULT '[]',
                held_json TEXT NOT NULL DEFAULT '[0,0,0,0,0]',
                rolls_used INTEGER NOT NULL DEFAULT 0,
                rolls_total INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                is_deleted INTEGER NOT NULL DEFAULT 0,
                day_points INTEGER NOT NULL DEFAULT 0
            )");
            $cols = $db->fetchAll("PRAGMA table_info({$gTbl})");
            $hasRollsTotal = false;
            foreach ($cols as $col) {
                if ((string)($col['name'] ?? '') === 'rolls_total') {
                    $hasRollsTotal = true;
                    break;
                }
            }
            if (!$hasRollsTotal) {
                $db->pdo()->exec("ALTER TABLE {$gTbl} ADD COLUMN rolls_total INTEGER NOT NULL DEFAULT 0");
            }
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$cTbl} (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL DEFAULT 0,
                user_name TEXT NOT NULL DEFAULT '',
                title TEXT NOT NULL DEFAULT '',
                body TEXT NOT NULL DEFAULT '',
                created_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$gTbl} (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_name` VARCHAR(64) NOT NULL DEFAULT '',
                `started_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `finished_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `f_ones` SMALLINT NULL DEFAULT NULL,
                `f_twos` SMALLINT NULL DEFAULT NULL,
                `f_threes` SMALLINT NULL DEFAULT NULL,
                `f_fours` SMALLINT NULL DEFAULT NULL,
                `f_fives` SMALLINT NULL DEFAULT NULL,
                `f_sixes` SMALLINT NULL DEFAULT NULL,
                `sum_top` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `top_bonus` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `top_total` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `f_three_kind` SMALLINT NULL DEFAULT NULL,
                `f_four_kind` SMALLINT NULL DEFAULT NULL,
                `f_full_house` SMALLINT NULL DEFAULT NULL,
                `f_small_straight` SMALLINT NULL DEFAULT NULL,
                `f_large_straight` SMALLINT NULL DEFAULT NULL,
                `f_five_kind` SMALLINT NULL DEFAULT NULL,
                `f_chance` SMALLINT NULL DEFAULT NULL,
                `bonus_five_kind` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `sum_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `total_score` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `dice_json` VARCHAR(64) NOT NULL DEFAULT '[]',
                `held_json` VARCHAR(64) NOT NULL DEFAULT '[0,0,0,0,0]',
                `rolls_used` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `rolls_total` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_deleted` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `day_points` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_score_board` (`is_active`, `is_deleted`, `total_score`),
                KEY `idx_user_active` (`user_id`, `is_active`, `is_deleted`),
                KEY `idx_finished` (`is_deleted`, `finished_at`, `total_score`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $colCheck = $db->fetchOne("SHOW COLUMNS FROM {$gTbl} LIKE 'rolls_total'");
            if ($colCheck === null) {
                $db->pdo()->exec("ALTER TABLE {$gTbl} ADD COLUMN `rolls_total` SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER `rolls_used`");
            }
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$cTbl} (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_name` VARCHAR(64) NOT NULL DEFAULT '',
                `title` VARCHAR(120) NOT NULL DEFAULT '',
                `body` TEXT NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        self::$schemaReady[$pdoKey] = true;
        $db->markSchemaChecked('plug_dicepoker');
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'active' => true,
            'closed' => false,
            'template' => 'modern',
            'confirm_mode' => 'buttons',
            'play_min_role' => 'user',
            'config_min_role' => 'admin',
            'games_per_day' => 0,
            'bonus_five_kind_max' => 900,
            'allow_comments' => true,
            'day_points_table' => [1 => 10, 2 => 9, 3 => 8, 4 => 7, 5 => 6, 6 => 5, 7 => 4, 8 => 3, 9 => 2, 10 => 1],
        ];
    }

    /** @return array<string, mixed> */
    public static function loadConfig(Config $config): array
    {
        $def = self::defaultConfig();
        $raw = $config->get(self::CFG_KEY, []);
        if (is_string($raw) && $raw !== '') {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }
        $merged = array_merge($def, $raw);
        $dpt = [];
        $rawDpt = is_array($merged['day_points_table'] ?? null) ? $merged['day_points_table'] : $def['day_points_table'];
        for ($i = 1; $i <= 10; $i++) {
            $dpt[$i] = max(0, min(100, (int)($rawDpt[$i] ?? $rawDpt[(string)$i] ?? $def['day_points_table'][$i])));
        }
        $merged['day_points_table'] = $dpt;
        $merged['active'] = !empty($merged['active']);
        $merged['closed'] = !empty($merged['closed']);
        $tpl = (string)($merged['template'] ?? 'modern');
        $merged['template'] = in_array($tpl, ['modern', 'classic', 'dark'], true) ? $tpl : 'modern';
        $cm = (string)($merged['confirm_mode'] ?? 'buttons');
        $merged['confirm_mode'] = in_array($cm, ['buttons', 'dialog'], true) ? $cm : 'buttons';
        $merged['games_per_day'] = max(0, min(500, (int)$merged['games_per_day']));
        $merged['bonus_five_kind_max'] = max(0, min(2000, (int)$merged['bonus_five_kind_max']));
        $merged['allow_comments'] = !empty($merged['allow_comments']);
        $merged['play_min_role'] = trim((string)($merged['play_min_role'] ?? 'user')) ?: 'user';
        $merged['config_min_role'] = trim((string)($merged['config_min_role'] ?? 'admin')) ?: 'admin';
        return $merged;
    }

    /** @param array<string, mixed> $data */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $cur = self::loadConfig($config);
        $next = array_merge($cur, $data);
        $config->save($db, self::CFG_KEY, $next, 'dicepoker');
    }

    /**
     * Berechnet alle möglichen Punkte für einen 5-Würfel-Wurf inkl. Zusatz-5er-Pasch & Joker-Regel.
     *
     * @param list<int> $dice
     * @param array<string, mixed> $game
     * @param array<string, mixed> $cfg
     * @return array{scores: array<string, int>, is_five_kind: bool, bonus_five_kind_award: int}
     */
    public static function evaluateRoll(array $dice, array $game, array $cfg): array
    {
        $clean = [];
        foreach ($dice as $d) {
            $v = (int)$d;
            if ($v >= 1 && $v <= 6) {
                $clean[] = $v;
            }
        }
        if (count($clean) !== 5) {
            return ['scores' => [], 'is_five_kind' => false, 'bonus_five_kind_award' => 0];
        }

        $counts = array_count_values($clean);
        $sum = array_sum($clean);
        $maxCount = max($counts);
        $uniqueSorted = array_keys($counts);
        sort($uniqueSorted);

        $isWürfelpoker = ($maxCount === 5);
        $hasWürfelpoker50 = isset($game['f_five_kind']) && (int)$game['f_five_kind'] === 50;
        $curBonus = (int)($game['bonus_five_kind'] ?? 0);
        $maxBonus = max(0, (int)($cfg['bonus_five_kind_max'] ?? 900));
        $bonusAward = ($isWürfelpoker && $hasWürfelpoker50 && ($curBonus + 100) <= $maxBonus) ? 100 : 0;

        // Joker-Regel: bei Zusatz-5er-Pasch dürfen Full House, Kleine/Große Straße voll gewertet werden
        $isJoker = $isWürfelpoker && $hasWürfelpoker50;

        $isFullHouse = $isJoker || (count($counts) === 2 && in_array(3, $counts, true) && in_array(2, $counts, true));
        $uStr = implode('', $uniqueSorted);
        $isSmallStraight = $isJoker
            || str_contains($uStr, '1234')
            || str_contains($uStr, '2345')
            || str_contains($uStr, '3456');
        $isLargeStraight = $isJoker || $uStr === '12345' || $uStr === '23456';

        $scores = [
            'f_ones'           => ($counts[1] ?? 0) * 1,
            'f_twos'           => ($counts[2] ?? 0) * 2,
            'f_threes'         => ($counts[3] ?? 0) * 3,
            'f_fours'          => ($counts[4] ?? 0) * 4,
            'f_fives'          => ($counts[5] ?? 0) * 5,
            'f_sixes'          => ($counts[6] ?? 0) * 6,
            'f_three_kind'     => $maxCount >= 3 ? $sum : 0,
            'f_four_kind'      => $maxCount >= 4 ? $sum : 0,
            'f_full_house'     => $isFullHouse ? 25 : 0,
            'f_small_straight' => $isSmallStraight ? 30 : 0,
            'f_large_straight' => $isLargeStraight ? 40 : 0,
            'f_five_kind'        => $isWürfelpoker ? 50 : 0,
            'f_chance'         => $sum,
        ];

        return [
            'scores' => $scores,
            'is_five_kind' => $isWürfelpoker,
            'bonus_five_kind_award' => $bonusAward,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findActiveGame(Database $db, int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }
        $tbl = $db->table(self::GAMES_TABLE);
        return $db->fetchOne(
            "SELECT * FROM {$tbl} WHERE user_id = ? AND is_active = 1 AND is_deleted = 0 ORDER BY id DESC LIMIT 1",
            [$userId]
        );
    }

    /** @return array<string, mixed>|null */
    public static function findGame(Database $db, int $gameId): ?array
    {
        if ($gameId <= 0) {
            return null;
        }
        $tbl = $db->table(self::GAMES_TABLE);
        $u = $db->table('users');
        return $db->fetchOne(
            "SELECT g.*, COALESCE(u.username, g.user_name) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin
             FROM {$tbl} g
             LEFT JOIN {$u} u ON u.id = g.user_id
             WHERE g.id = ? AND g.is_deleted = 0 LIMIT 1",
            [$gameId]
        );
    }

    public static function countUserGamesToday(Database $db, int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $todayStart = strtotime('today 00:00:00') ?: (time() - 86400);
        $tbl = $db->table(self::GAMES_TABLE);
        return (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$tbl} WHERE user_id = ? AND is_deleted = 0 AND started_at >= ?",
            [$userId, $todayStart]
        ) ?? 0);
    }

    public static function countUserGamesThisMonth(Database $db, int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $monthStart = strtotime(date('Y-m-01 00:00:00')) ?: (time() - 2592000);
        $tbl = $db->table(self::GAMES_TABLE);
        return (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$tbl} WHERE user_id = ? AND is_active = 0 AND is_deleted = 0 AND total_score > 0 AND finished_at >= ?",
            [$userId, $monthStart]
        ) ?? 0);
    }

    public static function countAllGamesToday(Database $db): int
    {
        $todayStart = strtotime('today 00:00:00') ?: (time() - 86400);
        $tbl = $db->table(self::GAMES_TABLE);
        return (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$tbl} WHERE is_active = 0 AND is_deleted = 0 AND total_score > 0 AND finished_at >= ?",
            [$todayStart]
        ) ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public static function listActivePlayersNow(Database $db): array
    {
        $tbl = $db->table(self::GAMES_TABLE);
        $u = $db->table('users');
        $since = time() - 900;
        return $db->fetchAll(
            "SELECT DISTINCT g.user_id, COALESCE(u.username, g.user_name) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin
             FROM {$tbl} g
             LEFT JOIN {$u} u ON u.id = g.user_id
             WHERE g.is_active = 1 AND g.is_deleted = 0 AND g.started_at >= ?
             ORDER BY display_name ASC",
            [$since]
        );
    }

    /** @return list<array<string, mixed>> */
    public static function getUserMonthGames(Database $db, int $userId, int $limit = 100): array
    {
        if ($userId <= 0) {
            return [];
        }
        $monthStart = strtotime(date('Y-m-01 00:00:00')) ?: (time() - 2592000);
        $tbl = $db->table(self::GAMES_TABLE);
        $u = $db->table('users');
        $lim = max(1, min(200, $limit));
        return $db->fetchAll(
            "SELECT g.id, g.user_id, COALESCE(u.username, g.user_name) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin,
                    g.total_score, g.f_five_kind, g.bonus_five_kind, g.top_bonus, g.day_points, g.finished_at
             FROM {$tbl} g
             LEFT JOIN {$u} u ON u.id = g.user_id
             WHERE g.user_id = ? AND g.is_active = 0 AND g.is_deleted = 0 AND g.total_score > 0 AND g.finished_at >= ?
             ORDER BY g.finished_at DESC, g.id DESC
             LIMIT {$lim}",
            [$userId, $monthStart]
        );
    }

    public static function countComments(Database $db): int
    {
        self::ensureSchema($db);
        return (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table(self::COMMENTS_TABLE)) ?? 0);
    }

    /**
     * Beendet ggf. ein laufendes Spiel (bleibt in der Tages-Zählung erhalten) und startet sofort ein neues Spiel.
     *
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    public static function startFreshGame(Database $db, int $userId, string $username, array $cfg): array
    {
        self::ensureSchema($db);
        self::abortActiveGame($db, $userId);
        return self::startOrResumeGame($db, $userId, $username, $cfg);
    }

    /**
     * Gibt das laufende Spiel des Benutzers zurück oder erstellt ein neues.
     *
     * @param array<string, mixed> $cfg
     * @return array<string, mixed>
     */
    public static function startOrResumeGame(Database $db, int $userId, string $username, array $cfg): array
    {
        self::ensureSchema($db);
        $existing = self::findActiveGame($db, $userId);
        if ($existing !== null) {
            return $existing;
        }

        $limit = (int)($cfg['games_per_day'] ?? 0);
        if ($limit > 0 && self::countUserGamesToday($db, $userId) >= $limit) {
            throw new InvalidArgumentException("Du hast das heutige Tageslimit von {$limit} Spielen bereits erreicht. Morgen geht es weiter!");
        }

        $id = $db->insert(self::GAMES_TABLE, [
            'user_id' => $userId,
            'user_name' => mb_substr($username, 0, 64),
            'started_at' => time(),
            'finished_at' => 0,
            'dice_json' => '[]',
            'held_json' => '[0,0,0,0,0]',
            'rolls_used' => 0,
            'rolls_total' => 0,
            'is_active' => 1,
            'is_deleted' => 0,
            'day_points' => 0,
        ]);

        return self::findActiveGame($db, $userId) ?? ['id' => $id];
    }

    /**
     * Würfelt alle nicht gehaltenen Würfel serverseitig per random_int(1, 6).
     *
     * @param list<int> $heldMask
     * @return array<string, mixed>
     */
    public static function rollDice(Database $db, int $userId, array $heldMask): array
    {
        $game = self::findActiveGame($db, $userId);
        if ($game === null) {
            throw new InvalidArgumentException('Kein aktives Spiel gefunden. Bitte starte eine neue Runde.');
        }
        $rolls = (int)($game['rolls_used'] ?? 0);
        if ($rolls >= 3) {
            throw new InvalidArgumentException('Du hast bereits 3× gewürfelt – bitte trage jetzt ein Feld ein.');
        }

        $prevDice = json_decode((string)($game['dice_json'] ?? '[]'), true);
        if (!is_array($prevDice) || count($prevDice) !== 5) {
            $prevDice = [0, 0, 0, 0, 0];
            $rolls = 0;
        }

        $newDice = [];
        $cleanHeld = [];
        for ($i = 0; $i < 5; $i++) {
            $keep = ($rolls > 0) && !empty($heldMask[$i]) && (int)$prevDice[$i] >= 1 && (int)$prevDice[$i] <= 6;
            $cleanHeld[$i] = $keep ? 1 : 0;
            $newDice[$i] = $keep ? (int)$prevDice[$i] : random_int(1, 6);
        }

        $db->update(self::GAMES_TABLE, [
            'dice_json' => json_encode($newDice),
            'held_json' => json_encode($cleanHeld),
            'rolls_used' => $rolls + 1,
            'rolls_total' => (int)($game['rolls_total'] ?? 0) + 1,
        ], ['id' => (int)$game['id']]);

        return self::findActiveGame($db, $userId) ?? $game;
    }

    /**
     * Trägt den aktuellen Wurf verbindlich in ein freies Wertungsfeld ein.
     *
     * @param array<string, mixed> $cfg
     * @return array{game: array<string, mixed>, finished: bool, awarded: int, bonus_five_kind_award: int}
     */
    public static function scoreField(Database $db, int $userId, string $field, array $cfg): array
    {
        if (!isset(self::FIELDS[$field])) {
            throw new InvalidArgumentException('Ungültiges Wertungsfeld.');
        }
        $game = self::findActiveGame($db, $userId);
        if ($game === null) {
            throw new InvalidArgumentException('Kein aktives Spiel gefunden.');
        }
        if ((int)($game['rolls_used'] ?? 0) < 1) {
            throw new InvalidArgumentException('Bitte zuerst mindestens einmal würfeln.');
        }
        if ($game[$field] !== null) {
            throw new InvalidArgumentException('Dieses Feld wurde in dieser Runde bereits eingetragen.');
        }

        $dice = json_decode((string)($game['dice_json'] ?? '[]'), true);
        if (!is_array($dice) || count($dice) !== 5) {
            throw new InvalidArgumentException('Ungültiger Würfelstatus – bitte erneut würfeln.');
        }

        $eval = self::evaluateRoll($dice, $game, $cfg);
        $awarded = (int)($eval['scores'][$field] ?? 0);
        $bonusAward = (int)$eval['bonus_five_kind_award'];

        $game[$field] = $awarded;
        $bonusTotal = (int)($game['bonus_five_kind'] ?? 0) + $bonusAward;

        $sumTop = 0;
        $sumBottom = 0;
        $filledCount = 0;
        foreach (self::FIELDS as $fk => $meta) {
            if ($game[$fk] !== null) {
                $filledCount++;
                if ($meta['block'] === 'top') {
                    $sumTop += (int)$game[$fk];
                } else {
                    $sumBottom += (int)$game[$fk];
                }
            }
        }

        $topBonus = $sumTop >= 63 ? 35 : 0;
        $topTotal = $sumTop + $topBonus;
        $sumBottomWithBonus = $sumBottom + $bonusTotal;
        $totalScore = $topTotal + $sumBottomWithBonus;
        $isFinished = ($filledCount >= 13);

        $update = [
            $field => $awarded,
            'sum_top' => $sumTop,
            'top_bonus' => $topBonus,
            'top_total' => $topTotal,
            'bonus_five_kind' => $bonusTotal,
            'sum_bottom' => $sumBottomWithBonus,
            'total_score' => $totalScore,
            'dice_json' => '[]',
            'held_json' => '[0,0,0,0,0]',
            'rolls_used' => 0,
        ];
        if ($isFinished) {
            $update['is_active'] = 0;
            $update['finished_at'] = time();
        }

        $gid = (int)$game['id'];
        $db->update(self::GAMES_TABLE, $update, ['id' => $gid]);

        if ($isFinished) {
            self::recalculateDayPoints($db, time(), $cfg);
            self::invalidateWidgetSummaryCache();
        }

        $fresh = self::findGame($db, $gid) ?? array_merge($game, $update);
        return [
            'game' => $fresh,
            'finished' => $isFinished,
            'awarded' => $awarded,
            'bonus_five_kind_award' => $bonusAward,
        ];
    }

    public static function abortActiveGame(Database $db, int $userId): bool
    {
        $game = self::findActiveGame($db, $userId);
        if ($game === null) {
            return false;
        }
        // Bleibt mit is_deleted = 0 & finished_at = 0 erhalten, damit es in der Tages-Spielezahl (Spiele: X/∞) zählt,
        // aber nicht in Highscores/Bestenlisten auftaucht.
        return $db->update(self::GAMES_TABLE, [
            'is_active' => 0,
            'finished_at' => 0,
        ], ['id' => (int)$game['id']]) > 0;
    }

    /**
     * Berechnet die Tagespunkte (Platz 1–10 laut Konfiguration) für alle abgeschlossenen Spiele eines Tages.
     *
     * @param array<string, mixed> $cfg
     */
    public static function recalculateDayPoints(Database $db, int $timestamp, array $cfg): void
    {
        $dayStart = strtotime(date('Y-m-d 00:00:00', $timestamp)) ?: ($timestamp - 86400);
        $dayEnd = $dayStart + 86399;
        $tbl = $db->table(self::GAMES_TABLE);

        // Bestes Tages-Ergebnis je Benutzer ermitteln
        $rows = $db->fetchAll(
            "SELECT id, user_id, total_score, finished_at
             FROM {$tbl}
             WHERE is_active = 0 AND is_deleted = 0 AND total_score > 0 AND finished_at BETWEEN ? AND ?
             ORDER BY total_score DESC, finished_at ASC, id ASC",
            [$dayStart, $dayEnd]
        );

        $seenUsers = [];
        $rank = 1;
        $ptTable = is_array($cfg['day_points_table'] ?? null) ? $cfg['day_points_table'] : self::defaultConfig()['day_points_table'];
        $awards = [];
        foreach ($rows as $r) {
            $uid = (int)$r['user_id'];
            if (isset($seenUsers[$uid])) {
                continue;
            }
            $seenUsers[$uid] = true;
            $pts = (int)($ptTable[$rank] ?? 0);
            if ($pts > 0) {
                $awards[(int)$r['id']] = $pts;
            }
            $rank++;
            if ($rank > 10) {
                break;
            }
        }

        $pdo = $db->pdo();
        $startedTx = false;
        if (!$pdo->inTransaction()) {
            $startedTx = $pdo->beginTransaction();
        }
        try {
            $db->execute(
                "UPDATE {$tbl} SET day_points = 0 WHERE is_active = 0 AND is_deleted = 0 AND day_points > 0 AND finished_at BETWEEN ? AND ?",
                [$dayStart, $dayEnd]
            );
            foreach ($awards as $gid => $pts) {
                $db->update(self::GAMES_TABLE, ['day_points' => $pts], ['id' => $gid]);
            }
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
        } catch (\Throwable $ex) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    /**
     * Liefert die Highscore-Liste für den gewählten Zeitraum (`today`, `month`, `year`, `all`).
     *
     * @return list<array<string, mixed>>
     */
    public static function getHighscores(Database $db, string $period = 'all', int $limit = 30): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::GAMES_TABLE);
        $u = $db->table('users');
        $lim = max(1, min(100, $limit));

        $where = ['g.is_active = 0', 'g.is_deleted = 0', 'g.total_score > 0'];
        $params = [];
        if ($period === 'today') {
            $where[] = 'g.finished_at >= ?';
            $params[] = strtotime('today 00:00:00') ?: (time() - 86400);
        } elseif ($period === 'month') {
            $where[] = 'g.finished_at >= ?';
            $params[] = strtotime(date('Y-m-01 00:00:00')) ?: (time() - 2592000);
        } elseif ($period === 'year') {
            $where[] = 'g.finished_at >= ?';
            $params[] = strtotime(date('Y-01-01 00:00:00')) ?: (time() - 31536000);
        }

        $sqlWhere = implode(' AND ', $where);
        return $db->fetchAll(
            "SELECT g.id, g.user_id, COALESCE(u.username, g.user_name) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin,
                    g.total_score, g.f_five_kind, g.bonus_five_kind, g.top_bonus, g.day_points, g.finished_at
             FROM {$tbl} g
             LEFT JOIN {$u} u ON u.id = g.user_id
             WHERE {$sqlWhere}
             ORDER BY g.total_score DESC, g.finished_at ASC
             LIMIT {$lim}",
            $params
        );
    }

    /**
     * Aggregierte Tagespunkte-Gesamtwertung (Monat oder Gesamt).
     *
     * @return list<array<string, mixed>>
     */
    public static function getDayPointsRanking(Database $db, bool $onlyThisMonth = false, int $limit = 30): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::GAMES_TABLE);
        $u = $db->table('users');
        $lim = max(1, min(100, $limit));

        $where = 'g.is_active = 0 AND g.is_deleted = 0 AND g.day_points > 0';
        $params = [];
        if ($onlyThisMonth) {
            $where .= ' AND g.finished_at >= ?';
            $params[] = strtotime(date('Y-m-01 00:00:00')) ?: (time() - 2592000);
        }

        return $db->fetchAll(
            "SELECT g.user_id, COALESCE(u.username, MAX(g.user_name)) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin,
                    SUM(g.day_points) AS points_sum, COUNT(*) AS scored_days, MAX(g.total_score) AS best_score
             FROM {$tbl} g
             LEFT JOIN {$u} u ON u.id = g.user_id
             WHERE {$where}
             GROUP BY g.user_id, u.username, u.role_slug, u.is_main_admin
             ORDER BY points_sum DESC, best_score DESC
             LIMIT {$lim}",
            $params
        );
    }

    public static function invalidateWidgetSummaryCache(): void
    {
        if (defined('MNC_STORAGE')) {
            $f = MNC_STORAGE . '/cache/dicepoker_widget.json';
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }

    /**
     * Schlanke Zusammenfassung speziell für die linke Seitenbox (`dicepoker_box`):
     * Vermeidet teure GROUP-BY-/AVG-/Filesort-Vollscans über zigtausende historische Spiele bei jedem Seitenaufruf.
     *
     * @return array{total_games: int, all_time_top: ?array<string, mixed>, month_top: ?array<string, mixed>}
     */
    public static function getWidgetSummary(Database $db): array
    {
        self::ensureSchema($db);
        $isSqlite = strtolower((string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'sqlite';
        $cacheFile = (!$isSqlite && defined('MNC_STORAGE')) ? (MNC_STORAGE . '/cache/dicepoker_widget.json') : '';
        $cacheKey = $db->prefix() . ':' . date('Y-m');
        if ($cacheFile !== '' && is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            if (is_string($raw) && $raw !== '') {
                $dec = json_decode($raw, true);
                if (
                    is_array($dec)
                    && ($dec['key'] ?? '') === $cacheKey
                    && (time() - (int)($dec['ts'] ?? 0)) < 120
                    && is_array($dec['data'] ?? null)
                ) {
                    return $dec['data'];
                }
            }
        }

        $tbl = $db->table(self::GAMES_TABLE);
        $totalGames = (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$tbl} WHERE is_active = 0 AND is_deleted = 0 AND total_score > 0"
        ) ?? 0);

        $data = [
            'total_games' => $totalGames,
            'all_time_top' => self::getHighscores($db, 'all', 1)[0] ?? null,
            'month_top' => self::getHighscores($db, 'month', 1)[0] ?? null,
        ];

        if ($cacheFile !== '') {
            $dir = dirname($cacheFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, true);
            }
            @file_put_contents(
                $cacheFile,
                (string)json_encode(['key' => $cacheKey, 'ts' => time(), 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                LOCK_EX
            );
        }

        return $data;
    }

    /**
     * Kompakte Community-Statistiken für Spielseite, Statistik-Tab & Seitenbox-Widget.
     *
     * @return array<string, mixed>
     */
    public static function getGlobalStats(Database $db): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::GAMES_TABLE);
        $u = $db->table('users');

        $summary = $db->fetchOne(
            "SELECT COUNT(*) AS total_games,
                    COUNT(DISTINCT user_id) AS total_players,
                    COALESCE(MAX(total_score), 0) AS max_score,
                    COALESCE(ROUND(AVG(total_score), 1), 0) AS avg_score,
                    SUM(CASE WHEN f_five_kind = 50 THEN 1 ELSE 0 END) AS total_five_kinds
             FROM {$tbl}
             WHERE is_active = 0 AND is_deleted = 0 AND total_score > 0"
        ) ?? [];

        $allTimeTop = self::getHighscores($db, 'all', 1)[0] ?? null;
        $monthTop = self::getHighscores($db, 'month', 1)[0] ?? null;

        $mostGames = $db->fetchAll(
            "SELECT g.user_id, COALESCE(u.username, MAX(g.user_name)) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin,
                    COUNT(*) AS games_cnt, MAX(g.total_score) AS best_score, ROUND(AVG(g.total_score), 1) AS avg_score,
                    SUM(CASE WHEN g.f_five_kind = 50 THEN 1 ELSE 0 END) AS dicepoker_cnt,
                    SUM(g.bonus_five_kind) AS bonus_sum
             FROM {$tbl} g
             LEFT JOIN {$u} u ON u.id = g.user_id
             WHERE g.is_active = 0 AND g.is_deleted = 0 AND g.total_score > 0
             GROUP BY g.user_id, u.username, u.role_slug, u.is_main_admin
             ORDER BY games_cnt DESC, best_score DESC
             LIMIT 15"
        );

        $bestAvg = $db->fetchAll(
            "SELECT g.user_id, COALESCE(u.username, MAX(g.user_name)) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin,
                    COUNT(*) AS games_cnt, MAX(g.total_score) AS best_score, ROUND(AVG(g.total_score), 1) AS avg_score
             FROM {$tbl} g
             LEFT JOIN {$u} u ON u.id = g.user_id
             WHERE g.is_active = 0 AND g.is_deleted = 0 AND g.total_score > 0
             GROUP BY g.user_id, u.username, u.role_slug, u.is_main_admin
             HAVING COUNT(*) >= 3
             ORDER BY avg_score DESC, games_cnt DESC
             LIMIT 15"
        );

        return [
            'total_games' => (int)($summary['total_games'] ?? 0),
            'total_players' => (int)($summary['total_players'] ?? 0),
            'max_score' => (int)($summary['max_score'] ?? 0),
            'avg_score' => (float)($summary['avg_score'] ?? 0.0),
            'total_five_kinds' => (int)($summary['total_five_kinds'] ?? 0),
            'all_time_top' => $allTimeTop,
            'month_top' => $monthTop,
            'most_games' => $mostGames,
            'best_avg' => $bestAvg,
        ];
    }

    /** @return array<string, mixed> */
    public static function getUserStats(Database $db, int $userId): array
    {
        self::ensureSchema($db);
        if ($userId <= 0) {
            return ['games' => 0, 'best' => 0, 'avg' => 0.0, 'five_kinds' => 0, 'day_points' => 0, 'recent' => []];
        }
        $tbl = $db->table(self::GAMES_TABLE);
        $s = $db->fetchOne(
            "SELECT COUNT(*) AS games,
                    COALESCE(MAX(total_score), 0) AS best,
                    COALESCE(ROUND(AVG(total_score), 1), 0) AS avg_s,
                    SUM(CASE WHEN f_five_kind = 50 THEN 1 ELSE 0 END) AS five_kinds,
                    COALESCE(SUM(day_points), 0) AS day_points
             FROM {$tbl}
             WHERE user_id = ? AND is_active = 0 AND is_deleted = 0 AND total_score > 0",
            [$userId]
        ) ?? [];

        $recent = $db->fetchAll(
            "SELECT id, total_score, f_five_kind, bonus_five_kind, top_bonus, day_points, finished_at
             FROM {$tbl}
             WHERE user_id = ? AND is_active = 0 AND is_deleted = 0 AND total_score > 0
             ORDER BY finished_at DESC, id DESC
             LIMIT 8",
            [$userId]
        );

        return [
            'games' => (int)($s['games'] ?? 0),
            'best' => (int)($s['best'] ?? 0),
            'avg' => (float)($s['avg_s'] ?? 0.0),
            'five_kinds' => (int)($s['five_kinds'] ?? 0),
            'day_points' => (int)($s['day_points'] ?? 0),
            'recent' => $recent,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function listComments(Database $db, int $limit = 50): array
    {
        self::ensureSchema($db);
        $c = $db->table(self::COMMENTS_TABLE);
        $u = $db->table('users');
        $lim = max(1, min(200, $limit));
        return $db->fetchAll(
            "SELECT c.*, COALESCE(u.username, c.user_name) AS display_name,
                    COALESCE(u.role_slug, 'user') AS role_slug, COALESCE(u.is_main_admin, 0) AS is_main_admin
             FROM {$c} c
             LEFT JOIN {$u} u ON u.id = c.user_id
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT {$lim}"
        );
    }

    public static function addComment(Database $db, int $userId, string $username, string $title, string $body): int
    {
        self::ensureSchema($db);
        $cleanBody = trim($body);
        if ($cleanBody === '' || mb_strlen($cleanBody) > 2000) {
            throw new InvalidArgumentException('Der Kommentar muss 1–2.000 Zeichen lang sein.');
        }
        return $db->insert(self::COMMENTS_TABLE, [
            'user_id' => $userId,
            'user_name' => mb_substr($username, 0, 64),
            'title' => mb_substr(trim($title), 0, 120),
            'body' => $cleanBody,
            'created_at' => time(),
        ]);
    }
}
