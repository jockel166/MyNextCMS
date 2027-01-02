<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\DonationBar;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use PDO;

/**
 * Zentrale Daten-, Schema-, Konfigurations-, PayPal- & Statistik-Schicht für
 * AddOn #17 „Spenden & Clankasse 2.0“ (100 % Clean-Room, PHP 8.5, 0 Core-Patches).
 */
final class DonationService
{
    public const string CONFIG_GROUP = 'plugin_donations';
    public const string CONFIG_KEY   = 'plug_donation_config';

    private const array MONTHS_DE = [
        1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
        5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
    ];

    /** @var array<int, bool> */
    private static array $schemaReady = [];

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_donation_bar')) {
            return;
        }
        $oid = spl_object_id($db);
        if (!empty(self::$schemaReady[$oid])) {
            return;
        }

        $p = $db->prefix();
        $pdo = $db->pdo();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_donations` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL DEFAULT 0,
                donor_name TEXT NOT NULL DEFAULT 'Anonym',
                amount_cents INTEGER NOT NULL DEFAULT 0,
                note TEXT NOT NULL DEFAULT '',
                is_anonymous INTEGER NOT NULL DEFAULT 0,
                donated_at INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_donation_costs` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL DEFAULT '',
                amount_cents INTEGER NOT NULL DEFAULT 0,
                sorting INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_treasury` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                entry_type TEXT NOT NULL DEFAULT 'income',
                amount_cents INTEGER NOT NULL DEFAULT 0,
                category TEXT NOT NULL DEFAULT 'Beitrag',
                description TEXT NOT NULL DEFAULT '',
                user_id INTEGER NOT NULL DEFAULT 0,
                user_nick TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1,
                is_voluntary INTEGER NOT NULL DEFAULT 0,
                booked_at INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT 0,
                updated_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_donations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `donor_name` VARCHAR(80) NOT NULL DEFAULT 'Anonym',
                `amount_cents` INT UNSIGNED NOT NULL DEFAULT 0,
                `note` VARCHAR(255) NOT NULL DEFAULT '',
                `is_anonymous` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `donated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_donated_at` (`donated_at`),
                KEY `idx_user_id` (`user_id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_donation_costs` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(120) NOT NULL DEFAULT '',
                `amount_cents` INT UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_sort` (`is_active`, `sorting`, `id`)
            ) {$eng};");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}plug_treasury` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `entry_type` VARCHAR(16) NOT NULL DEFAULT 'income',
                `amount_cents` INT UNSIGNED NOT NULL DEFAULT 0,
                `category` VARCHAR(64) NOT NULL DEFAULT 'Beitrag',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `user_nick` VARCHAR(80) NOT NULL DEFAULT '',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `is_voluntary` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `booked_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_booked_at` (`booked_at`),
                KEY `idx_type_active` (`entry_type`, `is_active`)
            ) {$eng};");
        }

        // Upgrade-Spalten bei älteren v1.0-Installationen nachziehen
        self::ensureColumn($db, 'plug_donations', 'user_id', $driver === 'sqlite' ? 'INTEGER NOT NULL DEFAULT 0' : 'INT UNSIGNED NOT NULL DEFAULT 0');
        self::ensureColumn($db, 'plug_treasury', 'user_nick', $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT ''" : "VARCHAR(80) NOT NULL DEFAULT ''");
        self::ensureColumn($db, 'plug_treasury', 'is_active', $driver === 'sqlite' ? 'INTEGER NOT NULL DEFAULT 1' : 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1');
        self::ensureColumn($db, 'plug_treasury', 'is_voluntary', $driver === 'sqlite' ? 'INTEGER NOT NULL DEFAULT 0' : 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0');
        self::ensureColumn($db, 'plug_treasury', 'updated_at', $driver === 'sqlite' ? 'INTEGER NOT NULL DEFAULT 0' : 'INT UNSIGNED NOT NULL DEFAULT 0');

        self::$schemaReady[$oid] = true;
        $db->markSchemaChecked('plug_donation_bar');
    }

    private static function ensureColumn(Database $db, string $tableShort, string $col, string $def): void
    {
        $pdo = $db->pdo();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $full = $db->prefix() . $tableShort;
        try {
            if ($driver === 'sqlite') {
                $cols = $db->fetchAll("PRAGMA table_info(`{$full}`)");
                foreach ($cols as $c) {
                    if (strcasecmp((string)($c['name'] ?? ''), $col) === 0) {
                        return;
                    }
                }
            } else {
                $row = $db->fetchOne("SHOW COLUMNS FROM `{$full}` LIKE ?", [$col]);
                if ($row !== null) {
                    return;
                }
            }
            $pdo->exec("ALTER TABLE `{$full}` ADD COLUMN `{$col}` {$def}");
        } catch (\Throwable) {
            // Ignorieren, falls bereits vorhanden
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            'title'               => 'Spendenliste & Spendenbarometer',
            'paypal_target'       => '',
            'goal_cents_fallback' => 10000,
            'spendlist_min_role'  => 'user',
            'allow_group_id'      => 0,
            'intro_text'          => '',
            'per_page'            => 20,
            'show_bank'           => false,
            'bank_holder'         => '',
            'bank_name'           => '',
            'bank_iban'           => '',
            'bank_bic'            => '',
            'bank_account'        => '',
            'bank_blz'            => '',
            'warcash_active'      => true,
            'warcash_min_role'    => 'user',
            'warcash_per_page'    => 25,
            'warcash_show_bank'   => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getConfig(Config $config): array
    {
        $def = self::defaultConfig();
        $stored = $config->get(self::CONFIG_KEY, null);
        $merged = is_array($stored) ? array_merge($def, $stored) : $def;

        // Legacy v1.0-Schlüssel synchron halten
        $legacyTitle = $config->getString('plug_donation_title', '');
        if ($legacyTitle !== '' && (!is_array($stored) || empty($stored['title']))) {
            $merged['title'] = $legacyTitle;
        }
        $legacyGoal = $config->getInt('plug_donation_goal_cents', 0);
        if ($legacyGoal > 0 && (!is_array($stored) || !isset($stored['goal_cents_fallback']))) {
            $merged['goal_cents_fallback'] = $legacyGoal;
        }
        $legacyUrl = $config->getString('plug_donation_url', '');
        if ($legacyUrl !== '' && (!is_array($stored) || !isset($stored['paypal_target']))) {
            $merged['paypal_target'] = $legacyUrl;
        }

        return $merged;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $merged = array_merge(self::defaultConfig(), $data);
        $config->save($db, self::CONFIG_KEY, $merged, self::CONFIG_GROUP);
        $config->save($db, 'plug_donation_title', (string)$merged['title'], self::CONFIG_GROUP);
        $config->save($db, 'plug_donation_goal_cents', max(100, (int)$merged['goal_cents_fallback']), self::CONFIG_GROUP);
        $config->save($db, 'plug_donation_url', (string)$merged['paypal_target'], self::CONFIG_GROUP);
    }

    public static function parseEuroToCents(string $input): int
    {
        $s = trim(str_replace(['€', 'EUR', 'Euro', ' '], '', $input));
        if ($s === '') {
            return 0;
        }
        if (str_contains($s, ',') && str_contains($s, '.')) {
            // 1.234,56 -> 1234.56
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        }
        if (!is_numeric($s)) {
            return 0;
        }
        return max(0, (int)round(((float)$s) * 100));
    }

    public static function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.') . ' €';
    }

    public static function formatSignedCents(int $cents): string
    {
        $sign = $cents >= 0 ? '+' : '-';
        return $sign . number_format(abs($cents) / 100, 2, ',', '.') . ' €';
    }

    public static function monthNameDe(int $month): string
    {
        return self::MONTHS_DE[$month] ?? 'Monat';
    }

    /**
     * Wandelt eine PayPal Hosted-Button-ID, PayPal.me-URL, E-Mail-Adresse oder
     * HTTPS-Spenden-URL in eine sichere Ziel-URL um (leer bei ungültiger Eingabe).
     */
    public static function buildPayPalUrl(string $target): string
    {
        $t = trim($target);
        if ($t === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $t) === 1) {
            return $t;
        }
        if (preg_match('#^paypal\.me/[A-Za-z0-9._-]+(?:/[0-9.,]+)?$#i', $t) === 1) {
            return 'https://' . $t;
        }
        if (filter_var($t, FILTER_VALIDATE_EMAIL) !== false) {
            return 'https://www.paypal.com/donate/?business=' . rawurlencode($t) . '&currency_code=EUR';
        }
        if (preg_match('/^[A-Za-z0-9_-]{6,40}$/', $t) === 1) {
            return 'https://www.paypal.com/donate/?hosted_button_id=' . rawurlencode($t);
        }
        return '';
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return [
            'guest'  => 'Gäste (alle Besucher)',
            'user'   => 'Benutzer',
            'junior' => 'Junior Mitglied',
            'member' => 'Mitglied',
            'vip'    => 'V.I.P.',
            'mod'    => 'Moderator',
            'smod'   => 'Super-Moderator',
            'admin'  => 'Administrator',
        ];
    }

    public static function hasMinRole(App $app, string $minRole): bool
    {
        $min = strtolower(trim($minRole));
        if ($min === '' || $min === 'guest') {
            return true;
        }
        $user = $app->auth()->user();
        if ($user === null) {
            return false;
        }
        if (!empty($user['is_main_admin']) || $app->auth()->can('plugin.donation_bar')) {
            return true;
        }
        $userRole = $app->roles()->findBySlug((string)($user['role_slug'] ?? 'user'));
        $reqRole = $app->roles()->findBySlug($min);
        $uLvl = $userRole !== null ? (int)$userRole['level'] : 10;
        $rLvl = $reqRole !== null ? (int)$reqRole['level'] : 10;
        return $uLvl >= $rLvl;
    }

    public static function canManageFrontend(App $app, array $cfg): bool
    {
        $user = $app->auth()->user();
        if ($user === null) {
            return false;
        }
        if (!empty($user['is_main_admin']) || $app->auth()->can('plugin.donation_bar')) {
            return true;
        }
        $allowGroup = (int)($cfg['allow_group_id'] ?? 0);
        if ($allowGroup > 0 && (int)($user['group_id'] ?? 0) === $allowGroup) {
            return true;
        }
        return false;
    }

    /**
     * @return array{
     *   month_cents: int,
     *   month_count: int,
     *   costs: list<array<string, mixed>>,
     *   costs_cents: int,
     *   costs_count: int,
     *   goal_cents: int,
     *   diff_cents: int,
     *   pct: int,
     *   total_cents: int,
     *   total_count: int,
     *   years: list<int>,
     *   yearly_history: array<int, array{total_cents: int, count: int, months: array<int, int>}>,
     *   treasury: array{income_cents: int, expense_cents: int, balance_cents: int, income_count: int, expense_count: int, total_count: int}
     * }
     */
    public static function computeOverview(Database $db, array $cfg): array
    {
        self::ensureSchema($db);
        $dTbl = $db->table('plug_donations');
        $cTbl = $db->table('plug_donation_costs');

        $curYear = (int)date('Y');
        $curMonth = (int)date('n');
        $monthStart = mktime(0, 0, 0, $curMonth, 1, $curYear) ?: 0;
        $monthEnd = mktime(23, 59, 59, $curMonth, (int)date('t', $monthStart), $curYear) ?: PHP_INT_MAX;

        $monthRow = $db->fetchOne(
            "SELECT COALESCE(SUM(amount_cents), 0) AS s, COUNT(*) AS c FROM {$dTbl} WHERE donated_at BETWEEN ? AND ?",
            [$monthStart, $monthEnd]
        ) ?? ['s' => 0, 'c' => 0];
        $monthCents = (int)($monthRow['s'] ?? 0);
        $monthCount = (int)($monthRow['c'] ?? 0);

        $costs = $db->fetchAll("SELECT * FROM {$cTbl} WHERE is_active = 1 ORDER BY sorting ASC, id ASC");
        $costsCents = 0;
        foreach ($costs as $c) {
            $costsCents += (int)($c['amount_cents'] ?? 0);
        }
        $costsCount = count($costs);

        $fallbackGoal = max(100, (int)($cfg['goal_cents_fallback'] ?? 10000));
        $goalCents = $costsCents > 0 ? $costsCents : $fallbackGoal;
        $diffCents = $monthCents - $goalCents;
        $pct = $goalCents > 0 ? min(100, (int)round(($monthCents / $goalCents) * 100)) : 0;

        $allRows = $db->fetchAll("SELECT amount_cents, donated_at FROM {$dTbl} ORDER BY donated_at DESC, id DESC");
        $totalCents = 0;
        $totalCount = count($allRows);
        $yearlyHistory = [];
        foreach ($allRows as $r) {
            $amt = (int)($r['amount_cents'] ?? 0);
            $ts = (int)($r['donated_at'] ?? 0);
            $totalCents += $amt;
            if ($ts > 0) {
                $y = (int)date('Y', $ts);
                $m = (int)date('n', $ts);
                if (!isset($yearlyHistory[$y])) {
                    $yearlyHistory[$y] = ['total_cents' => 0, 'count' => 0, 'months' => []];
                }
                $yearlyHistory[$y]['total_cents'] += $amt;
                $yearlyHistory[$y]['count']++;
                $yearlyHistory[$y]['months'][$m] = ($yearlyHistory[$y]['months'][$m] ?? 0) + $amt;
            }
        }
        krsort($yearlyHistory);
        foreach ($yearlyHistory as &$yh) {
            ksort($yh['months']);
        }
        unset($yh);

        $years = array_map('intval', array_keys($yearlyHistory));
        $treasury = self::computeTreasurySummary($db, 0);

        return [
            'month_cents'    => $monthCents,
            'month_count'    => $monthCount,
            'costs'          => $costs,
            'costs_cents'    => $costsCents,
            'costs_count'    => $costsCount,
            'goal_cents'     => $goalCents,
            'diff_cents'     => $diffCents,
            'pct'            => $pct,
            'total_cents'    => $totalCents,
            'total_count'    => $totalCount,
            'years'          => $years,
            'yearly_history' => $yearlyHistory,
            'treasury'       => $treasury,
        ];
    }

    /**
     * @return array{income_cents: int, expense_cents: int, balance_cents: int, income_count: int, expense_count: int, total_count: int}
     */
    public static function computeTreasurySummary(Database $db, int $year = 0): array
    {
        self::ensureSchema($db);
        $tTbl = $db->table('plug_treasury');
        $where = 'WHERE is_active = 1';
        $params = [];
        if ($year > 0) {
            $where .= ' AND booked_at BETWEEN ? AND ?';
            $params = [
                mktime(0, 0, 0, 1, 1, $year) ?: 0,
                mktime(23, 59, 59, 12, 31, $year) ?: PHP_INT_MAX,
            ];
        }

        $inc = $db->fetchOne("SELECT COALESCE(SUM(amount_cents), 0) AS s, COUNT(*) AS c FROM {$tTbl} {$where} AND entry_type = 'income'", $params) ?? ['s' => 0, 'c' => 0];
        $exp = $db->fetchOne("SELECT COALESCE(SUM(amount_cents), 0) AS s, COUNT(*) AS c FROM {$tTbl} {$where} AND entry_type = 'expense'", $params) ?? ['s' => 0, 'c' => 0];

        $inCents = (int)($inc['s'] ?? 0);
        $exCents = (int)($exp['s'] ?? 0);
        $inCnt = (int)($inc['c'] ?? 0);
        $exCnt = (int)($exp['c'] ?? 0);

        return [
            'income_cents'  => $inCents,
            'expense_cents' => $exCents,
            'balance_cents' => $inCents - $exCents,
            'income_count'  => $inCnt,
            'expense_count' => $exCnt,
            'total_count'   => $inCnt + $exCnt,
        ];
    }

    /**
     * Prüft, ob Bankdaten tatsächlich gepflegt sind.
     *
     * @param array<string, mixed> $cfg
     */
    public static function hasBankDetails(array $cfg): bool
    {
        return trim((string)($cfg['bank_holder'] ?? '')) !== ''
            || trim((string)($cfg['bank_name'] ?? '')) !== ''
            || trim((string)($cfg['bank_iban'] ?? '')) !== ''
            || trim((string)($cfg['bank_account'] ?? '')) !== '';
    }

    /**
     * Gemeinsames, style-adaptives Smaragd-CSS (Hell- & Dunkelmodus + Mobil) – 0 Core-Patches.
     */
    public static function sharedCss(): string
    {
        static $emitted = false;
        if ($emitted) {
            return '';
        }
        $emitted = true;

        return '<style>'
            . '.mnc-don-wrap{display:flex;flex-direction:column;gap:12px;}'
            . '.mnc-don-hero{background:var(--mnc-header-bg,linear-gradient(135deg,#0f4f30 0%,#15693d 55%,#1b7a46 100%));color:#fff;padding:14px 18px;border-radius:9px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;box-shadow:0 2px 8px rgba(15,23,42,.16);}'
            . '.mnc-don-kicker{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--mnc-acp-top-sub,rgba(255,255,255,.78));margin-bottom:2px;}'
            . '.mnc-don-hero h1{margin:0;font-size:18px;line-height:1.25;color:#fff;font-weight:800;}'
            . '.mnc-don-hero-act{display:flex;gap:5px;flex-wrap:wrap;align-items:center;}'
            . '.mnc-don-cov-pill{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;background:rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.35);color:#ffffff;}'
            . '.mnc-don-hbtn{display:inline-flex;align-items:center;gap:4px;padding:5px 11px;border-radius:999px;font-size:11.5px;font-weight:700;text-decoration:none !important;color:#fff !important;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.26);transition:background .15s,border-color .15s;}'
            . '.mnc-don-hbtn:hover{background:rgba(255,255,255,.25);border-color:rgba(255,255,255,.45);}'
            . '.mnc-don-hbtn.is-active{background:rgba(255,255,255,.26);border-color:rgba(255,255,255,.55);color:#fff !important;}'
            . '.mnc-don-hbtn.is-acp{background:var(--mnc-btn-grad,var(--mnc-primary,#16a34a));border-color:rgba(255,255,255,.45);color:#fff !important;}'
            . '.mnc-don-hbtn.is-acp:hover{filter:brightness(1.08);}'
            . '.mnc-don-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;}'
            . '.mnc-don-kpi{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#d7e3db));border-top:3px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));border-radius:8px;padding:12px 10px;text-align:center;box-shadow:0 1px 3px rgba(15,23,42,.04);}'
            . '.mnc-don-kpi.is-neg{border-top-color:#dc2626;}'
            . '.mnc-don-kpi.is-gold{border-top-color:#d97706;}'
            . '.mnc-don-kpi-v{font-size:17px;font-weight:800;color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));line-height:1.2;}'
            . '.mnc-don-kpi.is-neutral .mnc-don-kpi-v{color:var(--mnc-text,#1e293b);}'
            . '.mnc-don-kpi.is-pos .mnc-don-kpi-v{color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));}'
            . '.mnc-don-kpi.is-neg .mnc-don-kpi-v{color:#dc2626;}'
            . '.mnc-don-kpi.is-gold .mnc-don-kpi-v{color:#b45309;}'
            . '.mnc-don-kpi-l{font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:var(--mnc-muted,#64748b);margin-top:4px;font-weight:700;}'
            . '.mnc-don-panel{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#d7e3db));border-top:2px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));border-radius:8px;overflow:hidden;box-shadow:0 1px 4px rgba(15,23,42,.04);}'
            . '.mnc-don-phead{background:var(--mnc-tint-head,var(--mnc-bar-bg,#eaf6ee));color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));padding:9px 14px;font-size:12.5px;font-weight:800;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e7dc));}'
            . '.mnc-don-pbadge{display:inline-flex;align-items:center;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700;background:var(--mnc-tint-accent,var(--mnc-primary,#15803d));color:#fff;}'
            . '.mnc-don-pbadge.is-light{background:#fff;color:var(--mnc-tint-ink,var(--mnc-primary,#14532d));border:1px solid var(--mnc-tint-border,var(--mnc-border,#cde0d3));}'
            . '.mnc-don-pbody{padding:14px;}'
            . '.mnc-don-bar-track{height:10px;background:var(--mnc-tint-soft,var(--mnc-bar-bg,#e4ece6));border-radius:999px;overflow:hidden;margin:0 0 14px;}'
            . '.mnc-don-bar-fill{height:100%;background:var(--mnc-btn-grad,linear-gradient(90deg,var(--mnc-primary,#15803d) 0%,var(--mnc-accent,#22c55e) 100%));border-radius:999px;transition:width .35s ease;}'
            . '.mnc-don-pay-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);gap:16px;align-items:center;}'
            . '.mnc-don-pay-row.is-single{grid-template-columns:1fr;justify-items:center;}'
            . '.mnc-don-pay-left{display:flex;flex-direction:column;align-items:center;text-align:center;gap:6px;}'
            . '.mnc-don-pp-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 20px;border-radius:999px;background:linear-gradient(180deg,#ffd140 0%,#f5b800 100%);border:1px solid #e0a800;color:#1e293b !important;font-weight:800;font-size:12.5px;text-decoration:none !important;box-shadow:0 1px 3px rgba(15,23,42,.12);transition:filter .12s,transform .12s;}'
            . '.mnc-don-pp-btn:hover{filter:brightness(1.04);transform:translateY(-1px);}'
            . '.mnc-don-bank-box{background:var(--mnc-surface-alt,#f4f7f5);border:1px solid var(--mnc-tint-border,var(--mnc-border,#dce6df));border-radius:7px;padding:10px 14px;font-size:12px;line-height:1.65;color:var(--mnc-text,#1e293b);}'
            . '.mnc-don-bank-title{font-weight:800;font-size:12px;color:var(--mnc-text,#0f172a);margin-bottom:4px;}'
            . '.mnc-don-bank-line{display:block;font-size:12px;}'
            . '.mnc-don-bank-line strong{font-weight:700;}'
            . '.mnc-don-pills-inline{display:flex;flex-wrap:wrap;gap:4px;align-items:center;}'
            . '.mnc-don-pill{display:inline-flex;align-items:center;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;text-decoration:none !important;background:#fff;color:#334155 !important;border:1px solid var(--mnc-tint-border,#cbd5e1);}'
            . '.mnc-don-pill:hover{border-color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));color:var(--mnc-tint-ink,var(--mnc-primary,#15803d)) !important;}'
            . '.mnc-don-pill.is-active{background:var(--mnc-tint-accent,var(--mnc-primary,#15803d));color:#fff !important;border-color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));}'
            . '.mnc-don-tbl{width:100%;border-collapse:collapse;font-size:12px;}'
            . '.mnc-don-tbl thead th{background:var(--mnc-surface-alt,#f3f7f4);color:var(--mnc-text,#334155);padding:7px 12px;text-align:left;font-weight:700;border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#dce6df));white-space:nowrap;font-size:11.5px;}'
            . '.mnc-don-tbl thead th a{color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:3px;}'
            . '.mnc-don-tbl tbody td{padding:7px 12px;border-bottom:1px solid var(--mnc-border,#edf2ee);vertical-align:middle;}'
            . '.mnc-don-tbl tbody tr:last-child td{border-bottom:none;}'
            . '.mnc-don-tbl tbody tr:hover{background:var(--mnc-tint-soft,var(--mnc-surface-alt,#f8fbf9));}'
            . '.mnc-don-tbl tfoot td{padding:8px 12px;background:var(--mnc-surface-alt,#f8fbf9);font-weight:800;border-top:1px solid var(--mnc-tint-border,var(--mnc-border,#d5e4da));color:var(--mnc-text,#0f172a);}'
            . '.mnc-don-amt-hi{color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));font-weight:800;}'
            . '.mnc-don-amt-mid{color:#d97706;font-weight:800;}'
            . '.mnc-don-amt-lo{color:var(--mnc-text,#1e293b);font-weight:700;}'
            . '.mnc-don-ic-btn{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border:none;background:transparent;padding:0;cursor:pointer;vertical-align:middle;text-decoration:none !important;transition:transform .12s;}'
            . '.mnc-don-ic-btn:hover{transform:scale(1.14);}'
            . '.mnc-don-pager-wrap{padding:9px 14px;text-align:center;font-size:11.5px;border-top:1px solid var(--mnc-border,#edf2ee);background:var(--mnc-surface,#fff);}'
            . '.mnc-don-pager{display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap;justify-content:center;}'
            . '.mnc-don-pager a{color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));text-decoration:none;font-weight:600;}'
            . '.mnc-don-pager a:hover{text-decoration:underline;}'
            . '.mnc-don-pager .is-cur{color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));font-weight:800;}'
            . '.mnc-don-details{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-tint-border,var(--mnc-border,#d7e3db));border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,.03);}'
            . '.mnc-don-details > summary{cursor:pointer;list-style:none;padding:9px 14px;font-size:12px;font-weight:700;color:var(--mnc-text,#1e293b);background:var(--mnc-surface,#fff);display:flex;align-items:center;gap:6px;}'
            . '.mnc-don-details > summary::-webkit-details-marker{display:none;}'
            . '.mnc-don-details > summary::before{content:"▸";font-size:11px;color:var(--mnc-tint-accent,var(--mnc-primary,#15803d));transition:transform .15s;display:inline-block;}'
            . '.mnc-don-details[open] > summary::before{transform:rotate(90deg);}'
            . '.mnc-don-details[open] > summary{border-bottom:1px solid var(--mnc-tint-border,var(--mnc-border,#dce6df));background:var(--mnc-surface-alt,#f7fbf8);}'
            . '.mnc-don-hist-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px;padding:12px;}'
            . '.mnc-don-hist-card{background:var(--mnc-surface-2,var(--mnc-surface-alt,#f8fbf9));border:1px solid var(--mnc-tint-border,var(--mnc-border,#dce7df));border-top:2px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));border-radius:7px;padding:9px 11px;}'
            . '.mnc-don-hist-head{display:flex;justify-content:space-between;align-items:baseline;font-weight:800;font-size:13px;margin-bottom:5px;padding-bottom:4px;border-bottom:1px solid var(--mnc-border,#dce7df);}'
            . '.mnc-don-hist-row{display:flex;justify-content:space-between;font-size:11.5px;padding:2px 0;}'
            . '.mnc-don-intro{padding:10px 14px;background:var(--mnc-tint-soft,var(--mnc-surface-alt,#f4fbf6));border:1px solid var(--mnc-tint-border,var(--mnc-border,#d1e7d8));border-left:4px solid var(--mnc-tint-accent,var(--mnc-primary,#16a34a));border-radius:7px;font-size:12.5px;line-height:1.55;}'
            . '.mnc-don-notice{padding:14px;text-align:center;color:var(--mnc-muted,#64748b);font-size:12px;}'
            . '.mnc-don-widget{font-size:12px;display:flex;flex-direction:column;gap:7px;}'
            . '.mnc-don-widget-top{display:flex;justify-content:space-between;align-items:baseline;gap:6px;font-weight:700;}'
            . '.mnc-don-widget-pct{display:inline-block;padding:1px 7px;border-radius:999px;background:var(--mnc-tint-accent,var(--mnc-primary,#15803d));color:#fff;font-size:10.5px;font-weight:800;}'
            . 'html[data-mode="dark"] .mnc-don-kpi,html[data-mode="dark"] .mnc-don-panel,html[data-mode="dark"] .mnc-don-details,html[data-mode="dark"] .mnc-don-details > summary,html[data-mode="dark"] .mnc-don-pager-wrap{background:#111b15;border-color:#24382c;color:#e5f2ea;}'
            . 'html[data-mode="dark"] .mnc-don-phead{background:#172b1f;color:#bbf7d0;border-bottom-color:#24382c;}'
            . 'html[data-mode="dark"] .mnc-don-pbadge.is-light{background:#0f1a14;color:#bbf7d0;border-color:#2d4637;}'
            . 'html[data-mode="dark"] .mnc-don-bank-box,html[data-mode="dark"] .mnc-don-tbl thead th,html[data-mode="dark"] .mnc-don-tbl tfoot td,html[data-mode="dark"] .mnc-don-hist-card,html[data-mode="dark"] .mnc-don-intro,html[data-mode="dark"] .mnc-don-details[open] > summary{background:#16241c;border-color:#24382c;color:#e5f2ea;}'
            . 'html[data-mode="dark"] .mnc-don-bank-title,html[data-mode="dark"] .mnc-don-kpi-v,html[data-mode="dark"] .mnc-don-amt-lo{color:#eef7f1;}'
            . 'html[data-mode="dark"] .mnc-don-kpi.is-pos .mnc-don-kpi-v,html[data-mode="dark"] .mnc-don-amt-hi{color:#4ade80;}'
            . 'html[data-mode="dark"] .mnc-don-kpi.is-neg .mnc-don-kpi-v{color:#f87171;}'
            . 'html[data-mode="dark"] .mnc-don-kpi.is-gold .mnc-don-kpi-v,html[data-mode="dark"] .mnc-don-amt-mid{color:#fbbf24;}'
            . 'html[data-mode="dark"] .mnc-don-tbl tbody td{border-bottom-color:#1f3026;}'
            . 'html[data-mode="dark"] .mnc-don-tbl tbody tr:hover{background:#17271e;}'
            . 'html[data-mode="dark"] .mnc-don-bar-track{background:#0b130e;}'
            . 'html[data-mode="dark"] .mnc-don-pill{background:#1b2c22;border-color:#2d4637;color:#e5f2ea !important;}'
            . 'html[data-mode="dark"] .mnc-don-pill.is-active{background:#16a34a;border-color:#16a34a;color:#fff !important;}'
            . '@media(max-width:760px){.mnc-don-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.mnc-don-pay-row{grid-template-columns:1fr;}.mnc-don-hero{padding:12px 14px;}}'
            . '</style>';
    }

    /**
     * Gibt das einheitliche Smaragd-ACP-CSS aus.
     */
    public static function acpCss(): string
    {
        return '<style>'
            . '.mnc-da-headcard{background:#fff;border:1px solid var(--mnc-acp-border,#cfdcd3);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:8px;overflow:hidden;margin-bottom:14px;box-shadow:0 1px 4px rgba(15,23,42,.05);}'
            . '.mnc-da-top{background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%);color:#fff;padding:10px 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;}'
            . '.mnc-da-top h1{margin:0;font-size:14.5px;font-weight:800;color:#fff;}'
            . '.mnc-da-top-meta{font-size:12px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;color:var(--mnc-acp-top-sub,#e6f6ec);}'
            . '.mnc-da-top-meta a{color:#ffffff;font-weight:700;text-decoration:none;}'
            . '.mnc-da-top-meta a:hover{text-decoration:underline;}'
            . '.mnc-da-tabstrip{padding:8px 16px;background:#fff;font-size:12.5px;color:#334155;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-da-tabstrip a{color:#1e293b;text-decoration:none;font-weight:600;}'
            . '.mnc-da-tabstrip a:hover{color:var(--mnc-acp-link,#15803d);text-decoration:underline;}'
            . '.mnc-da-tabstrip a.is-active{color:var(--mnc-acp-th-text,#0f172a);font-weight:800;text-decoration:underline;text-underline-offset:3px;}'
            . '.mnc-da-tabsep{color:#94a3b8;}'
            . '.mnc-da-panel{background:#fff;border:1px solid var(--mnc-acp-border,#cfdcd3);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:8px;overflow:hidden;margin-bottom:14px;box-shadow:0 1px 4px rgba(15,23,42,.04);}'
            . '.mnc-da-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%);color:#fff;padding:9px 15px;font-size:13px;font-weight:800;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;}'
            . '.mnc-da-ftbl{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-da-ftbl tr{border-bottom:1px solid var(--mnc-acp-border,#e7efe9);}'
            . '.mnc-da-ftbl tr:last-child{border-bottom:none;}'
            . '.mnc-da-ftbl th{width:24%;min-width:190px;padding:9px 14px;text-align:left;background:#fff;color:#1e293b;font-weight:700;vertical-align:middle;}'
            . '.mnc-da-ftbl td{padding:7px 14px;vertical-align:middle;background:#fff;}'
            . '.mnc-da-ftbl input[type=text],.mnc-da-ftbl input[type=number],.mnc-da-ftbl input[type=date],.mnc-da-ftbl input[type=url],.mnc-da-ftbl select,.mnc-da-ftbl textarea{padding:5px 9px;border:1px solid #cbd5e1;border-radius:5px;font-size:12.5px;background:#fff;color:#0f172a;}'
            . '.mnc-da-ftbl textarea{width:100%;max-width:100%;box-sizing:border-box;}'
            . '.mnc-da-subhead{background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%) !important;color:#fff !important;font-weight:800 !important;font-size:12.5px;padding:9px 15px !important;}'
            . '.mnc-da-tbl{width:100%;border-collapse:collapse;font-size:12.5px;}'
            . '.mnc-da-tbl thead th{background:var(--mnc-acp-th-top,#eaf5ee);color:var(--mnc-acp-th-text,#14532d);padding:8px 12px;text-align:left;font-weight:800;border-bottom:1px solid var(--mnc-acp-border,#d5e4da);white-space:nowrap;}'
            . '.mnc-da-tbl tbody td{padding:7px 12px;border-bottom:1px solid var(--mnc-acp-border,#edf2ee);vertical-align:middle;}'
            . '.mnc-da-tbl tbody tr:nth-child(even){background:var(--mnc-acp-zebra,#fafcfa);}'
            . '.mnc-da-tbl tbody tr:hover{background:var(--mnc-acp-hover,#f2f9f4);}'
            . '.mnc-da-badge-in{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#dcfce7;color:#166534;}'
            . '.mnc-da-badge-out{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#fee2e2;color:#b91c1c;}'
            . '.mnc-da-badge-pend{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#fef3c7;color:#92400e;}'
            . '.mnc-da-help{display:block;font-size:11px;font-weight:400;color:#64748b;margin-top:2px;}'
            . '.mnc-da-bar{padding:8px 14px;background:linear-gradient(180deg,var(--mnc-acp-head-top,#124729) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#1a5f38) 100%);display:flex;gap:8px;align-items:center;flex-wrap:wrap;}'
            . '.mnc-da-submit{display:inline-flex;align-items:center;padding:6px 14px;border-radius:5px;border:1px solid var(--mnc-acp-btn-line,#4ade80);background:linear-gradient(180deg,var(--mnc-acp-btn-top,#279440) 0%,var(--mnc-acp-btn-bot,#17722c) 100%);color:#fff;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none !important;}'
            . '.mnc-da-submit:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#2ca347) 0%,var(--mnc-acp-btn-hover-bot,#1b8133) 100%);}'
            . '.mnc-da-cancel{display:inline-flex;align-items:center;padding:5px 12px;border-radius:5px;border:1px solid rgba(255,255,255,.45);background:rgba(255,255,255,.15);color:#fff !important;font-size:11.5px;font-weight:700;text-decoration:none !important;}'
            . '.mnc-da-ic{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border:none;background:transparent;padding:0;cursor:pointer;vertical-align:middle;text-decoration:none !important;transition:transform .12s;}'
            . '.mnc-da-ic:hover{transform:scale(1.15);}'
            . '</style>';
    }

    public static function paypalSvg(int $size = 15): string
    {
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
            . '<path d="M7.5 20H4.8a.8.8 0 0 1-.78-.95l2.3-13.2A1.5 1.5 0 0 1 7.8 4.6h5.7c3.1 0 5 1.5 4.4 4.5-.5 2.7-2.4 4.4-5.4 4.4H9.9L8.9 19a1.2 1.2 0 0 1-1.4 1z" fill="#003087"/>'
            . '<path d="M10.8 21.4H8.4a.7.7 0 0 1-.68-.83l1.7-9.6h3.2c2.5 0 4.2-1.1 4.7-3.4.9.8 1.3 2.1.9 3.7-.5 2.5-2.3 3.9-5 3.9h-1.8l-.8 5.2a1.1 1.1 0 0 1-1.1 1z" fill="#0070ba" opacity=".9"/>'
            . '</svg>';
    }

    public static function editIconSvg(): string
    {
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
            . '<path d="M4 20h4l10.8-10.8a2.1 2.1 0 0 0 0-3l-1-1a2.1 2.1 0 0 0-3 0L4 16v4z" fill="#f59e0b" stroke="#b45309" stroke-width="1.6" stroke-linejoin="round"/>'
            . '<path d="M13.5 6.5l4 4" stroke="#fff" stroke-width="1.5"/>'
            . '</svg>';
    }

    public static function deleteIconSvg(): string
    {
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
            . '<circle cx="12" cy="12" r="10" fill="#dc2626"/>'
            . '<path d="M8.5 8.5l7 7M15.5 8.5l-7 7" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>'
            . '</svg>';
    }

    public static function statusIconSvg(bool $active): string
    {
        if ($active) {
            return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
                . '<circle cx="12" cy="12" r="10" fill="#16a34a"/>'
                . '<path d="M7.5 12.2l3 3.1 6-6.3" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>';
        }
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
            . '<circle cx="12" cy="12" r="10" fill="#d97706"/>'
            . '<path d="M12 7v6M12 16.5h.01" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>'
            . '</svg>';
    }
}
