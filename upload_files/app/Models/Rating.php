<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * DSGVO-konformes 1–5-Sterne-Bewertungssystem für Inhalte (News, Artikel, Downloads) & Weblinks.
 */
final class Rating
{
    /** @var list<string> */
    public const array SCOPES = ['content', 'link'];

    public function __construct(
        private readonly Database $db
    ) {
    }

    public static function ipHash(string $ip, string $secret = ''): string
    {
        $key = $secret !== '' ? $secret : 'mnc-rating-salt-v1';
        return hash_hmac('sha256', trim($ip), $key);
    }

    /**
     * Speichert oder aktualisiert eine 1–5-Sterne-Bewertung (1 Stimme pro Benutzer bzw. Gast-IP-Hash).
     *
     * @return array{updated: bool, avg: float, count: int, user_rating: int}
     */
    public function rate(
        string $scope,
        int $targetId,
        int $rating,
        int $userId,
        string $ip,
        string $secret = ''
    ): array {
        if (!in_array($scope, self::SCOPES, true)) {
            throw new InvalidArgumentException('Ungültiger Bewertungsbereich.');
        }
        if ($targetId <= 0 || $rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Bitte eine gültige Bewertung zwischen 1 und 5 Sternen wählen.');
        }

        $ipHash = self::ipHash($ip, $secret);
        $table = $this->db->table('content_ratings');

        $existing = null;
        if ($userId > 0) {
            $existing = $this->db->fetchOne(
                "SELECT id FROM {$table} WHERE scope = ? AND target_id = ? AND user_id = ? LIMIT 1",
                [$scope, $targetId, $userId]
            );
        } else {
            $existing = $this->db->fetchOne(
                "SELECT id FROM {$table} WHERE scope = ? AND target_id = ? AND user_id = 0 AND ip_hash = ? LIMIT 1",
                [$scope, $targetId, $ipHash]
            );
        }

        $updated = false;
        if ($existing !== null) {
            $this->db->update('content_ratings', [
                'rating' => $rating,
                'created_at' => time(),
            ], ['id' => (int)$existing['id']]);
            $updated = true;
        } else {
            $this->db->insert('content_ratings', [
                'scope' => $scope,
                'target_id' => $targetId,
                'user_id' => max(0, $userId),
                'ip_hash' => $ipHash,
                'rating' => $rating,
                'created_at' => time(),
            ]);
        }

        $sum = $this->summary($scope, $targetId, $userId, $ip, $secret);
        return [
            'updated' => $updated,
            'avg' => $sum['avg'],
            'count' => $sum['count'],
            'user_rating' => $sum['user_rating'],
        ];
    }

    /**
     * Liefert Durchschnittswert, Stimmenzahl und eigene Bewertung für ein Objekt.
     *
     * @return array{avg: float, count: int, user_rating: int}
     */
    public function summary(
        string $scope,
        int $targetId,
        int $userId = 0,
        string $ip = '',
        string $secret = ''
    ): array {
        if (!in_array($scope, self::SCOPES, true) || $targetId <= 0) {
            return ['avg' => 0.0, 'count' => 0, 'user_rating' => 0];
        }

        $table = $this->db->table('content_ratings');
        $agg = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt, AVG(rating) AS avg_val FROM {$table} WHERE scope = ? AND target_id = ?",
            [$scope, $targetId]
        );
        $count = (int)($agg['cnt'] ?? 0);
        $avg = $count > 0 ? round((float)($agg['avg_val'] ?? 0.0), 2) : 0.0;

        $userRating = 0;
        if ($userId > 0) {
            $val = $this->db->fetchValue(
                "SELECT rating FROM {$table} WHERE scope = ? AND target_id = ? AND user_id = ? LIMIT 1",
                [$scope, $targetId, $userId]
            );
            $userRating = (int)($val ?? 0);
        } elseif ($ip !== '') {
            $ipHash = self::ipHash($ip, $secret);
            $val = $this->db->fetchValue(
                "SELECT rating FROM {$table} WHERE scope = ? AND target_id = ? AND user_id = 0 AND ip_hash = ? LIMIT 1",
                [$scope, $targetId, $ipHash]
            );
            $userRating = (int)($val ?? 0);
        }

        return [
            'avg' => $avg,
            'count' => $count,
            'user_rating' => $userRating,
        ];
    }

    /**
     * Lädt aggregierte Bewertungen für mehrere IDs in einer einzigen Query (vermeidet N+1).
     *
     * @param list<int> $targetIds
     * @return array<int, array{avg: float, count: int}>
     */
    public function summariesForIds(string $scope, array $targetIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $targetIds), static fn(int $v): bool => $v > 0)));
        if (!in_array($scope, self::SCOPES, true) || $ids === []) {
            return [];
        }

        $table = $this->db->table('content_ratings');
        $ph = Database::placeholders(count($ids));
        $rows = $this->db->fetchAll(
            "SELECT target_id, COUNT(*) AS cnt, AVG(rating) AS avg_val
             FROM {$table}
             WHERE scope = ? AND target_id IN ({$ph})
             GROUP BY target_id",
            array_merge([$scope], $ids)
        );

        $out = [];
        foreach ($rows as $r) {
            $cnt = (int)($r['cnt'] ?? 0);
            $out[(int)$r['target_id']] = [
                'avg' => $cnt > 0 ? round((float)($r['avg_val'] ?? 0.0), 2) : 0.0,
                'count' => $cnt,
            ];
        }
        return $out;
    }
}
