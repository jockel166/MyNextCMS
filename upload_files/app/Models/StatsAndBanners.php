<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * DSGVO-konforme Besucherstatistik (mnc_stats_daily, mnc_referrers – 0 IP-Speicherung) & Banner-Manager (mnc_banners).
 */
final class StatsAndBanners
{
    /** @var list<string> */
    public const array BANNER_ZONES = ['header', 'sidebar', 'footer'];

    public function __construct(
        private readonly Database $db
    ) {
    }

    // --- DSGVO-konforme Besucherstatistik ---

    /**
     * Erfasst einen Seitenaufruf + Session-deduplizierten Tagesbesucher (ohne IP-Speicherung).
     */
    public function recordVisit(
        string $routeSlug,
        string $refererHeader = '',
        string $currentHost = '',
        bool $trackStats = true,
        bool $trackReferrers = true,
        string $refererFilter = ''
    ): void {
        if (in_array($routeSlug, ['pm-poll', 'sitemap-xml', 'rss'], true)) {
            return;
        }

        if ($trackStats) {
            $today = date('Y-m-d');
            $isNewVisitor = (($_SESSION['_mnc_stat_date'] ?? '') !== $today);
            $_SESSION['_mnc_stat_date'] = $today;

            $t = $this->db->table('stats_daily');
            $existing = $this->db->fetchOne("SELECT stat_date FROM {$t} WHERE stat_date = ? LIMIT 1", [$today]);
            if ($existing !== null) {
                if ($isNewVisitor) {
                    $this->db->execute("UPDATE {$t} SET visitors = visitors + 1, pageviews = pageviews + 1 WHERE stat_date = ?", [$today]);
                } else {
                    $this->db->execute("UPDATE {$t} SET pageviews = pageviews + 1 WHERE stat_date = ?", [$today]);
                }
            } else {
                $this->db->insert('stats_daily', [
                    'stat_date' => $today,
                    'visitors' => 1,
                    'pageviews' => 1,
                ]);
            }
        }

        // Externen Referer-Host anonymisiert protokollieren (nur Hostname, keine Query-PII!)
        if (!$trackReferrers) {
            return;
        }
        $ref = trim($refererHeader);
        if ($ref !== '') {
            $host = strtolower((string)(parse_url($ref, PHP_URL_HOST) ?? ''));
            $own = strtolower(trim($currentHost));
            $ownHost = str_contains($own, ':') ? explode(':', $own, 2)[0] : $own;
            if ($host !== '' && $host !== $ownHost && $host !== 'localhost' && $host !== '127.0.0.1' && strlen($host) <= 190) {
                if ($refererFilter !== '' && \MyNextCMS\Core\App::isPatternMatched($host, $refererFilter)) {
                    return;
                }
                $this->db->insert('referrers', [
                    'host' => $host,
                    'target_path' => mb_substr($routeSlug, 0, 120),
                    'hit_at' => time(),
                ]);
            }
        }
    }

    /**
     * Liefert die aggregierten Besucherzahlen für Status-Box & ACP.
     *
     * @return array{today_visitors: int, today_pageviews: int, yesterday_visitors: int, yesterday_pageviews: int, month_visitors: int, total_visitors: int, total_pageviews: int}
     */
    public function summary(): array
    {
        $t = $this->db->table('stats_daily');
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $monthStart = date('Y-m-01');

        $rToday = $this->db->fetchOne("SELECT visitors, pageviews FROM {$t} WHERE stat_date = ? LIMIT 1", [$today]);
        $rYest = $this->db->fetchOne("SELECT visitors, pageviews FROM {$t} WHERE stat_date = ? LIMIT 1", [$yesterday]);
        $monthVis = (int)($this->db->fetchValue("SELECT COALESCE(SUM(visitors), 0) FROM {$t} WHERE stat_date >= ?", [$monthStart]) ?? 0);
        $totals = $this->db->fetchOne("SELECT COALESCE(SUM(visitors), 0) AS v, COALESCE(SUM(pageviews), 0) AS p FROM {$t}");

        return [
            'today_visitors' => (int)($rToday['visitors'] ?? 0),
            'today_pageviews' => (int)($rToday['pageviews'] ?? 0),
            'yesterday_visitors' => (int)($rYest['visitors'] ?? 0),
            'yesterday_pageviews' => (int)($rYest['pageviews'] ?? 0),
            'month_visitors' => $monthVis,
            'total_visitors' => (int)($totals['v'] ?? 0),
            'total_pageviews' => (int)($totals['p'] ?? 0),
        ];
    }

    /**
     * Erweiterte 6-Spalten-Statistik (Heute, Gestern, Max, Min, Durchschnitt, Gesamt).
     *
     * @return array<string, int|float>
     */
    public function extendedSummary(): array
    {
        $base = $this->summary();
        $t = $this->db->table('stats_daily');
        $agg = $this->db->fetchOne(
            "SELECT
                COUNT(*) AS days_count,
                COALESCE(MAX(visitors), 0) AS max_v,
                COALESCE(MAX(pageviews), 0) AS max_p,
                COALESCE(MIN(visitors), 0) AS min_v,
                COALESCE(MIN(pageviews), 0) AS min_p,
                COALESCE(AVG(visitors), 0) AS avg_v,
                COALESCE(AVG(pageviews), 0) AS avg_p
             FROM {$t}"
        );

        return array_merge($base, [
            'days_count' => (int)($agg['days_count'] ?? 0),
            'max_visitors' => (int)($agg['max_v'] ?? 0),
            'max_pageviews' => (int)($agg['max_p'] ?? 0),
            'min_visitors' => (int)($agg['min_v'] ?? 0),
            'min_pageviews' => (int)($agg['min_p'] ?? 0),
            'avg_visitors' => round((float)($agg['avg_v'] ?? 0), 1),
            'avg_pageviews' => round((float)($agg['avg_p'] ?? 0), 1),
        ]);
    }

    /**
     * Live-Übersicht der aktuell aktiven Benutzer & Gast-Sessions (100 % DSGVO-konform ohne Klartext-IP).
     *
     * @return array{users: list<array<string, mixed>>, guests: list<array<string, mixed>>, users_count: int, guests_count: int}
     */
    public function onlineSnapshot(int $windowSeconds = 900): array
    {
        $now = time();
        $since = $now - max(60, $windowSeconds);
        $u = $this->db->table('users');
        $s = $this->db->table('sessions');

        $users = $this->db->fetchAll(
            "SELECT id, username, role_slug, is_main_admin, last_activity_at
             FROM {$u}
             WHERE status = 1 AND last_activity_at >= ?
             ORDER BY last_activity_at DESC, id ASC
             LIMIT 100",
            [$since]
        );

        $userPaths = [];
        try {
            $uSess = $this->db->fetchAll(
                "SELECT user_id, current_path, updated_at
                 FROM {$s}
                 WHERE user_id > 0 AND expires_at > ?
                 ORDER BY updated_at DESC",
                [$now]
            );
            foreach ($uSess as $us) {
                $uid = (int)$us['user_id'];
                if (!isset($userPaths[$uid]) && trim((string)$us['current_path']) !== '') {
                    $userPaths[$uid] = (string)$us['current_path'];
                }
            }
        } catch (\Throwable) {
            $userPaths = [];
        }

        foreach ($users as &$uRow) {
            $uid = (int)$uRow['id'];
            $uRow['current_path'] = $userPaths[$uid] ?? '/index.php';
        }
        unset($uRow);

        $guests = [];
        try {
            $gRows = $this->db->fetchAll(
                "SELECT session_id, current_path, is_bot, updated_at
                 FROM {$s}
                 WHERE user_id = 0 AND expires_at > ?
                 ORDER BY updated_at DESC
                 LIMIT 100",
                [$now]
            );
            foreach ($gRows as $gr) {
                $guests[] = [
                    'session_short' => substr(hash('sha256', (string)$gr['session_id']), 0, 6),
                    'current_path' => trim((string)$gr['current_path']) !== '' ? (string)$gr['current_path'] : '/index.php',
                    'is_bot' => !empty($gr['is_bot']),
                    'updated_at' => (int)$gr['updated_at'],
                ];
            }
        } catch (\Throwable) {
            $guests = [];
        }

        return [
            'users' => $users,
            'guests' => $guests,
            'users_count' => count($users),
            'guests_count' => count($guests),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function dailyHistory(int $limit = 30): array
    {
        return $this->db->fetchAll(
            'SELECT stat_date, visitors, pageviews FROM ' . $this->db->table('stats_daily') . ' ORDER BY stat_date DESC LIMIT ?',
            [max(1, min(365, $limit))]
        );
    }

    /** @return list<array{host: string, hits: int, last_hit: int}> */
    public function topReferrers(int $limit = 25): array
    {
        $r = $this->db->table('referrers');
        $rows = $this->db->fetchAll(
            "SELECT host, COUNT(*) AS hits, MAX(hit_at) AS last_hit
             FROM {$r}
             GROUP BY host
             ORDER BY hits DESC, last_hit DESC
             LIMIT ?",
            [max(1, min(100, $limit))]
        );
        return array_map(static fn(array $row): array => [
            'host' => (string)$row['host'],
            'hits' => (int)$row['hits'],
            'last_hit' => (int)$row['last_hit'],
        ], $rows);
    }

    public function countReferrers(): int
    {
        return (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('referrers')) ?? 0);
    }

    public function purgeReferrers(int $olderThanDays = 0): int
    {
        $r = $this->db->table('referrers');
        if ($olderThanDays <= 0) {
            return $this->db->execute("DELETE FROM {$r}");
        }
        $cutoff = time() - ($olderThanDays * 86400);
        return $this->db->execute("DELETE FROM {$r} WHERE hit_at < ?", [$cutoff]);
    }

    // --- Banner- & Werbemanager ---

    /** @return list<array<string, mixed>> */
    public function listBanners(?string $zone = null, bool $onlyActive = false): array
    {
        $b = $this->db->table('banners');
        $where = ['1 = 1'];
        $params = [];
        if ($zone !== null && in_array($zone, self::BANNER_ZONES, true)) {
            $where[] = 'zone = ?';
            $params[] = $zone;
        }
        if ($onlyActive) {
            $now = time();
            $where[] = 'is_active = 1';
            $where[] = '(starts_at = 0 OR starts_at <= ?)';
            $where[] = '(ends_at = 0 OR ends_at >= ?)';
            $params[] = $now;
            $params[] = $now;
        }
        return $this->db->fetchAll(
            "SELECT * FROM {$b} WHERE " . implode(' AND ', $where) . ' ORDER BY zone ASC, is_active DESC, id DESC',
            $params
        );
    }

    /** @return array<string, mixed>|null */
    public function findBanner(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('banners') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createBanner(array $input): int
    {
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 120) {
            throw new InvalidArgumentException('Bitte einen gültigen Banner-Titel (1–120 Zeichen) angeben.');
        }
        $zone = in_array((string)($input['zone'] ?? 'sidebar'), self::BANNER_ZONES, true)
            ? (string)$input['zone'] : 'sidebar';
        $img = Security::sanitizeUrl((string)($input['image_url'] ?? ''), true);
        $target = Security::sanitizeUrl((string)($input['target_url'] ?? ''), false);
        $textFallback = trim((string)($input['html_code'] ?? ''));
        if ($img === '' && $textFallback === '') {
            throw new InvalidArgumentException('Bitte eine Bild-URL oder einen kurzen Text/HTML-Hinweis angeben.');
        }

        return $this->db->insert('banners', [
            'title' => $title,
            'html_code' => mb_substr($textFallback, 0, 2000),
            'image_url' => mb_substr($img, 0, 255),
            'target_url' => mb_substr($target, 0, 500),
            'zone' => $zone,
            'weight' => max(1, min(100, (int)($input['weight'] ?? 1))),
            'views_count' => 0,
            'clicks_count' => 0,
            'starts_at' => max(0, (int)($input['starts_at'] ?? 0)),
            'ends_at' => max(0, (int)($input['ends_at'] ?? 0)),
            'is_active' => !empty($input['is_active']) ? 1 : 0,
            'created_at' => time(),
        ]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateBanner(int $id, array $input): bool
    {
        $existing = $this->findBanner($id);
        if ($existing === null) {
            return false;
        }
        $title = trim((string)($input['title'] ?? $existing['title']));
        if ($title === '' || mb_strlen($title) > 120) {
            throw new InvalidArgumentException('Bitte einen gültigen Banner-Titel (1–120 Zeichen) angeben.');
        }
        $zone = in_array((string)($input['zone'] ?? $existing['zone']), self::BANNER_ZONES, true)
            ? (string)($input['zone'] ?? $existing['zone']) : (string)$existing['zone'];

        $updateData = [
            'title' => $title,
            'html_code' => mb_substr(trim((string)($input['html_code'] ?? $existing['html_code'])), 0, 2000),
            'image_url' => mb_substr(Security::sanitizeUrl((string)($input['image_url'] ?? $existing['image_url']), true), 0, 255),
            'target_url' => mb_substr(Security::sanitizeUrl((string)($input['target_url'] ?? $existing['target_url']), false), 0, 500),
            'zone' => $zone,
            'weight' => max(1, min(100, (int)($input['weight'] ?? $existing['weight']))),
            'starts_at' => max(0, (int)($input['starts_at'] ?? $existing['starts_at'])),
            'ends_at' => max(0, (int)($input['ends_at'] ?? $existing['ends_at'])),
            'is_active' => !empty($input['is_active']) ? 1 : 0,
        ];
        if (!empty($input['reset_stats'])) {
            $updateData['views_count'] = 0;
            $updateData['clicks_count'] = 0;
        }
        $this->db->update('banners', $updateData, ['id' => $id]);
        return true;
    }

    public function toggleBanner(int $id): bool
    {
        $row = $this->findBanner($id);
        if ($row === null) {
            return false;
        }
        return $this->db->update('banners', ['is_active' => empty($row['is_active']) ? 1 : 0], ['id' => $id]) > 0;
    }

    public function deleteBanner(int $id): bool
    {
        return $this->db->delete('banners', ['id' => $id]) > 0;
    }

    /**
     * Wählt einen aktiven Banner für eine Zone gewichtet aus und erhöht den Impressions-Zähler.
     *
     * @return array<string, mixed>|null
     */
    public function pickForZone(string $zone): ?array
    {
        $list = $this->listBanners($zone, true);
        if ($list === []) {
            return null;
        }
        $pool = [];
        foreach ($list as $b) {
            $w = max(1, min(20, (int)$b['weight']));
            for ($i = 0; $i < $w; $i++) {
                $pool[] = $b;
            }
        }
        $picked = $pool[random_int(0, count($pool) - 1)];
        $this->db->execute('UPDATE ' . $this->db->table('banners') . ' SET views_count = views_count + 1 WHERE id = ?', [(int)$picked['id']]);
        return $picked;
    }

    public function incrementClick(int $id): void
    {
        $this->db->execute('UPDATE ' . $this->db->table('banners') . ' SET clicks_count = clicks_count + 1 WHERE id = ?', [$id]);
    }
}
