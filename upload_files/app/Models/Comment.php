<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * Universelles Kommentar-Model (mnc_comments) für Inhalte & spätere Community-/Plugin-Module.
 */
final class Comment
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listForTarget(string $scope, int $targetId, bool $onlyApproved = true, string $order = 'asc'): array
    {
        $cm = $this->db->table('comments');
        $u = $this->db->table('users');
        $where = 'cm.scope = ? AND cm.target_id = ?';
        $params = [$scope, $targetId];

        if ($onlyApproved) {
            $where .= " AND cm.status = 'approved'";
        }
        $dir = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

        return $this->db->fetchAll(
            "SELECT cm.*, u.username AS user_username, u.role_slug AS user_role_slug,
                    u.is_main_admin AS user_is_main_admin, u.avatar_path AS user_avatar
             FROM {$cm} cm
             LEFT JOIN {$u} u ON u.id = cm.author_id
             WHERE {$where}
             ORDER BY cm.created_at {$dir}, cm.id {$dir}",
            $params
        );
    }

    /** @return list<array<string, mixed>> */
    public function listRecent(int $limit = 60): array
    {
        $cm = $this->db->table('comments');
        $u = $this->db->table('users');
        return $this->db->fetchAll(
            "SELECT cm.*, u.username AS user_username, u.nickname AS user_nickname, u.role_slug AS user_role_slug, u.is_main_admin AS user_is_main_admin
             FROM {$cm} cm
             LEFT JOIN {$u} u ON u.id = cm.author_id
             ORDER BY cm.created_at DESC, cm.id DESC
             LIMIT ?",
            [max(1, min(200, $limit))]
        );
    }

    /**
     * Paginierte ACP-Kommentarliste inkl. Bereichs- & Statusfilter.
     *
     * @return array{items: list<array<string, mixed>>, total: int, total_pages: int, page: int}
     */
    public function listPaginated(string $filter = 'all', int $page = 1, int $perPage = 15): array
    {
        $cm = $this->db->table('comments');
        $u = $this->db->table('users');
        $where = [];
        $params = [];

        if (in_array($filter, ['content', 'poll', 'gallery'], true)) {
            $where[] = 'cm.scope = ?';
            $params[] = $filter;
        } elseif ($filter === 'pending' || $filter === 'hidden') {
            $where[] = 'cm.status = ?';
            $params[] = $filter;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$cm} cm{$whereSql}", $params) ?? 0);
        $perPage = max(5, min(100, $perPage));
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($totalPages, $page));
        $offset = ($page - 1) * $perPage;

        $items = $this->db->fetchAll(
            "SELECT cm.*, u.username AS user_username, u.nickname AS user_nickname, u.role_slug AS user_role_slug, u.is_main_admin AS user_is_main_admin
             FROM {$cm} cm
             LEFT JOIN {$u} u ON u.id = cm.author_id
             {$whereSql}
             ORDER BY cm.created_at DESC, cm.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'items' => $items,
            'total' => $total,
            'total_pages' => $totalPages,
            'page' => $page,
        ];
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $cm = $this->db->table('comments');
        $u = $this->db->table('users');
        return $this->db->fetchOne(
            "SELECT cm.*, u.username AS user_username, u.nickname AS user_nickname, u.role_slug AS user_role_slug, u.is_main_admin AS user_is_main_admin
             FROM {$cm} cm
             LEFT JOIN {$u} u ON u.id = cm.author_id
             WHERE cm.id = ? LIMIT 1",
            [$id]
        );
    }

    public function updateComment(int $id, string $authorName, string $body): bool
    {
        if ($id <= 0) {
            return false;
        }
        $cleanBody = trim($body);
        if ($cleanBody === '' || mb_strlen($cleanBody) > 10000) {
            throw new InvalidArgumentException('Kommentar muss 1–10000 Zeichen lang sein.');
        }
        $cleanAuthor = mb_substr(trim($authorName), 0, 64);
        if ($cleanAuthor === '') {
            $cleanAuthor = 'Gast';
        }
        return $this->db->update('comments', [
            'author_name' => $cleanAuthor,
            'body' => $cleanBody,
            'updated_at' => time(),
        ], ['id' => $id]) > 0;
    }

    /** @param list<int> $ids */
    public function deleteMany(array $ids): int
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $v): bool => $v > 0)));
        if ($clean === []) {
            return 0;
        }
        $ph = Database::placeholders(count($clean));
        return $this->db->execute('DELETE FROM ' . $this->db->table('comments') . " WHERE id IN ({$ph})", $clean);
    }

    public function countForTarget(string $scope, int $targetId): int
    {
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('comments') . " WHERE scope = ? AND target_id = ? AND status = 'approved'",
            [$scope, $targetId]
        ) ?? 0);
    }

    public function create(
        string $scope,
        int $targetId,
        int $authorId,
        string $authorName,
        string $body,
        string $clientIp = '',
        string $status = 'approved'
    ): int {
        $cleanBody = trim($body);
        if ($cleanBody === '' || mb_strlen($cleanBody) > 10000) {
            throw new InvalidArgumentException('Kommentar muss 1–10000 Zeichen lang sein.');
        }

        $cleanName = trim($authorName);
        if ($cleanName === '') {
            $cleanName = 'Gast';
        }

        $now = time();
        return $this->db->insert('comments', [
            'scope' => mb_substr($scope, 0, 32),
            'target_id' => $targetId,
            'author_id' => max(0, $authorId),
            'author_name' => mb_substr($cleanName, 0, 64),
            'ip_hash' => $clientIp !== '' ? hash('sha256', 'comment|' . $clientIp) : '',
            'body' => $cleanBody,
            'status' => in_array($status, ['approved', 'pending', 'hidden'], true) ? $status : 'approved',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['approved', 'pending', 'hidden'], true)) {
            return false;
        }
        return $this->db->update('comments', ['status' => $status, 'updated_at' => time()], ['id' => $id]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->delete('comments', ['id' => $id]) > 0;
    }

    /**
     * Liefert die Anzahl freigegebener Kommentare für mehrere Ziel-IDs in einem einzigen Query (0 N+1).
     *
     * @param list<int> $targetIds
     * @return array<int, int>
     */
    public function countByTargets(string $scope, array $targetIds): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $targetIds), static fn(int $id): bool => $id > 0)));
        if ($clean === []) {
            return [];
        }
        $cm = $this->db->table('comments');
        $ph = Database::placeholders(count($clean));
        $params = array_merge([$scope], $clean);
        $rows = $this->db->fetchAll(
            "SELECT target_id, COUNT(*) AS cnt FROM {$cm} WHERE scope = ? AND status = 'approved' AND target_id IN ({$ph}) GROUP BY target_id",
            $params
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['target_id']] = (int)$r['cnt'];
        }
        return $map;
    }
}
