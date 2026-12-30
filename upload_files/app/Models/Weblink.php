<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Weblinks / Verweise (vereint in mnc_contents mit content_type='link') & Defekt-Meldungen (mnc_broken_reports).
 */
final class Weblink
{
    /** @var list<string> */
    public const array STATUSES = ['draft', 'pending', 'published', 'archived'];

    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $c = $this->db->table('contents');
        $cat = $this->db->table('content_categories');
        $u = $this->db->table('users');

        return $this->db->fetchOne(
            "SELECT c.id, c.category_id, c.title, c.external_url AS url, c.body AS description,
                    c.teaser_image AS preview_image, c.author_id, c.author_name, c.status, c.min_role,
                    c.views_count AS clicks_count, c.is_broken,
                    COALESCE(NULLIF(c.published_at, 0), c.created_at) AS created_at, c.updated_at,
                    cat.title AS category_title,
                    COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$c} c
             LEFT JOIN {$cat} cat ON cat.id = c.category_id
             LEFT JOIN {$cat} pcat ON pcat.id = cat.parent_id
             LEFT JOIN {$u} u ON u.id = c.author_id
             WHERE c.id = ? AND c.content_type = 'link' LIMIT 1",
            [$id]
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listLinks(
        ?string $status = 'published',
        int $categoryId = 0,
        string $search = '',
        int $page = 1,
        int $perPage = 15
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ["c.content_type = 'link'"];
        $params = [];

        if ($status !== null && $status !== '' && $status !== 'all') {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($categoryId > 0) {
            $where[] = 'c.category_id = ?';
            $params[] = $categoryId;
        }
        if (trim($search) !== '') {
            $where[] = '(LOWER(c.title) LIKE LOWER(?) OR LOWER(c.body) LIKE LOWER(?) OR LOWER(c.external_url) LIKE LOWER(?))';
            $like = '%' . trim($search) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $c = $this->db->table('contents');
        $cat = $this->db->table('content_categories');
        $u = $this->db->table('users');

        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$c} c WHERE {$whereSql}", $params) ?? 0);
        $items = $this->db->fetchAll(
            "SELECT c.id, c.category_id, c.title, c.external_url AS url, c.body AS description,
                    c.teaser_image AS preview_image, c.author_id, c.author_name, c.status, c.min_role,
                    c.views_count AS clicks_count, c.is_broken,
                    COALESCE(NULLIF(c.published_at, 0), c.created_at) AS created_at, c.updated_at,
                    cat.title AS category_title,
                    COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$c} c
             LEFT JOIN {$cat} cat ON cat.id = c.category_id
             LEFT JOIN {$cat} pcat ON pcat.id = cat.parent_id
             LEFT JOIN {$u} u ON u.id = c.author_id
             WHERE {$whereSql}
             ORDER BY c.published_at DESC, c.created_at DESC, c.id DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        return ['items' => $items, 'total' => $total];
    }

    /** @return list<array<string, mixed>> */
    public function latestPublished(int $limit = 5): array
    {
        $c = $this->db->table('contents');
        return $this->db->fetchAll(
            "SELECT id, category_id, title, external_url AS url, body AS description,
                    teaser_image AS preview_image, author_id, author_name, status, min_role,
                    views_count AS clicks_count, is_broken,
                    COALESCE(NULLIF(published_at, 0), created_at) AS created_at, updated_at
             FROM {$c}
             WHERE content_type = 'link' AND status = 'published'
             ORDER BY published_at DESC, created_at DESC, id DESC LIMIT ?",
            [max(1, min(50, $limit))]
        );
    }

    /** @return list<array<string, mixed>> */
    public function topLinks(int $limit = 5): array
    {
        $c = $this->db->table('contents');
        return $this->db->fetchAll(
            "SELECT id, category_id, title, external_url AS url, body AS description,
                    teaser_image AS preview_image, author_id, author_name, status, min_role,
                    views_count AS clicks_count, is_broken,
                    COALESCE(NULLIF(published_at, 0), created_at) AS created_at, updated_at
             FROM {$c}
             WHERE content_type = 'link' AND status = 'published'
             ORDER BY views_count DESC, id DESC LIMIT ?",
            [max(1, min(50, $limit))]
        );
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): int
    {
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 255) {
            throw new InvalidArgumentException('Bitte einen gültigen Link-Titel (1–255 Zeichen) angeben.');
        }

        $url = Security::sanitizeUrl((string)($input['url'] ?? ''), false);
        if ($url === '') {
            throw new InvalidArgumentException('Bitte eine gültige Webadresse (https://...) angeben.');
        }

        $rawStatus = (string)($input['status'] ?? 'published');
        $status = in_array($rawStatus, self::STATUSES, true) ? $rawStatus : 'published';
        $now = time();
        $createdAt = isset($input['created_at']) && (int)$input['created_at'] > 0
            ? (int)$input['created_at']
            : $now;
        $slug = $this->uniqueLinkSlug($title, 0);

        return $this->db->insert('contents', [
            'category_id' => max(0, (int)($input['category_id'] ?? 0)),
            'theme_id' => max(0, (int)($input['theme_id'] ?? 0)),
            'content_type' => 'link',
            'slug' => $slug,
            'title' => $title,
            'teaser' => '',
            'body' => trim((string)($input['description'] ?? '')),
            'teaser_image' => Security::sanitizeUrl((string)($input['preview_image'] ?? ''), true),
            'download_file' => '',
            'download_size' => 0,
            'external_url' => mb_substr($url, 0, 500),
            'source_name' => '',
            'source_url' => '',
            'source_text' => '',
            'author_id' => max(0, (int)($input['author_id'] ?? 0)),
            'author_name' => mb_substr(trim((string)($input['author_name'] ?? '')), 0, 64),
            'min_role' => (string)($input['min_role'] ?? 'guest'),
            'status' => $status,
            'allow_comments' => 1,
            'allow_rating' => 1,
            'allow_print' => 1,
            'attachment_display_mode' => 'gallery',
            'require_dl_terms' => 0,
            'is_pinned' => 0,
            'is_broken' => !empty($input['is_broken']) ? 1 : 0,
            'views_count' => 0,
            'downloads_count' => 0,
            'published_at' => $createdAt,
            'expires_at' => 0,
            'updated_at' => $now,
            'created_at' => $createdAt,
        ]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function update(int $id, array $input): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $title = trim((string)($input['title'] ?? $existing['title']));
        if ($title === '' || mb_strlen($title) > 255) {
            throw new InvalidArgumentException('Bitte einen gültigen Link-Titel (1–255 Zeichen) angeben.');
        }

        $url = Security::sanitizeUrl((string)($input['url'] ?? $existing['url']), false);
        if ($url === '') {
            throw new InvalidArgumentException('Bitte eine gültige Webadresse (https://...) angeben.');
        }

        $rawStatus = (string)($input['status'] ?? $existing['status']);
        $status = in_array($rawStatus, self::STATUSES, true) ? $rawStatus : (string)$existing['status'];

        $updateData = [
            'category_id' => max(0, (int)($input['category_id'] ?? $existing['category_id'])),
            'title' => $title,
            'slug' => $this->uniqueLinkSlug($title, $id),
            'external_url' => mb_substr($url, 0, 500),
            'body' => trim((string)($input['description'] ?? $existing['description'])),
            'teaser_image' => Security::sanitizeUrl((string)($input['preview_image'] ?? $existing['preview_image']), true),
            'status' => $status,
            'min_role' => (string)($input['min_role'] ?? $existing['min_role']),
            'is_broken' => isset($input['is_broken']) ? (!empty($input['is_broken']) ? 1 : 0) : (int)$existing['is_broken'],
            'updated_at' => time(),
        ];
        if (array_key_exists('author_name', $input) && trim((string)$input['author_name']) !== '') {
            $updateData['author_name'] = mb_substr(trim((string)$input['author_name']), 0, 64);
        }
        if (isset($input['created_at']) && (int)$input['created_at'] > 0) {
            $updateData['published_at'] = (int)$input['created_at'];
        }
        if (!empty($input['reset_counter'])) {
            $updateData['views_count'] = 0;
        }

        $this->db->update('contents', $updateData, ['id' => $id]);

        return true;
    }

    public function approve(int $id): bool
    {
        return $this->db->update('contents', ['status' => 'published', 'updated_at' => time()], ['id' => $id]) > 0;
    }

    public function markBroken(int $id, bool $broken): bool
    {
        return $this->db->update('contents', ['is_broken' => $broken ? 1 : 0, 'updated_at' => time()], ['id' => $id]) > 0;
    }

    public function incrementClicks(int $id): void
    {
        $this->db->execute('UPDATE ' . $this->db->table('contents') . " SET views_count = views_count + 1 WHERE id = ? AND content_type = 'link'", [$id]);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->db->delete('comments', ['scope' => 'link', 'target_id' => $id]);
        $this->db->delete('comments', ['scope' => 'content', 'target_id' => $id]);
        $this->db->delete('content_ratings', ['scope' => 'link', 'target_id' => $id]);
        $this->db->delete('content_ratings', ['scope' => 'content', 'target_id' => $id]);
        $this->db->delete('broken_reports', ['scope' => 'link', 'target_id' => $id]);
        return $this->db->delete('contents', ['id' => $id]) > 0;
    }

    public function countPending(): int
    {
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('contents') . " WHERE content_type = 'link' AND status = 'pending'"
        ) ?? 0);
    }

    private function uniqueLinkSlug(string $title, int $ignoreId): string
    {
        $base = Content::slugify($title) ?: 'link';
        $slug = $base;
        $i = 2;
        $c = $this->db->table('contents');
        while (true) {
            $found = $this->db->fetchValue(
                "SELECT id FROM {$c} WHERE content_type = 'link' AND slug = ? AND id <> ? LIMIT 1",
                [$slug, $ignoreId]
            );
            if ($found === null) {
                return $slug;
            }
            $slug = mb_substr($base, 0, 120) . '-' . $i++;
        }
    }

    // --- Defekt-Meldungen (Downloads & Weblinks) ---

    public function createBrokenReport(
        string $scope,
        int $targetId,
        string $targetTitle,
        int $reporterId,
        string $reporterName,
        string $reason
    ): int {
        $cleanScope = in_array($scope, ['download', 'link'], true) ? $scope : 'link';
        if ($targetId <= 0) {
            throw new InvalidArgumentException('Ungültiges Ziel für Defekt-Meldung.');
        }

        if ($cleanScope === 'link') {
            $this->markBroken($targetId, true);
        }

        return $this->db->insert('broken_reports', [
            'scope' => $cleanScope,
            'target_id' => $targetId,
            'target_title' => mb_substr(trim($targetTitle), 0, 200),
            'reporter_id' => max(0, $reporterId),
            'reporter_name' => mb_substr(trim($reporterName !== '' ? $reporterName : 'Besucher'), 0, 64),
            'reason' => mb_substr(trim($reason), 0, 400),
            'status' => 'open',
            'resolved_by' => 0,
            'resolved_at' => 0,
            'created_at' => time(),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function listBrokenReports(?string $status = null, int $limit = 100): array
    {
        $t = $this->db->table('broken_reports');
        $where = '1 = 1';
        $params = [];
        if ($status !== null && in_array($status, ['open', 'resolved'], true)) {
            $where = 'status = ?';
            $params[] = $status;
        }
        $params[] = max(1, min(300, $limit));

        return $this->db->fetchAll(
            "SELECT * FROM {$t} WHERE {$where} ORDER BY CASE WHEN status = 'open' THEN 0 ELSE 1 END ASC, created_at DESC LIMIT ?",
            $params
        );
    }

    public function resolveBrokenReport(int $reportId, int $resolverId): bool
    {
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('broken_reports') . ' WHERE id = ? LIMIT 1', [$reportId]);
        if ($row === null) {
            return false;
        }

        $this->db->update('broken_reports', [
            'status' => 'resolved',
            'resolved_by' => max(0, $resolverId),
            'resolved_at' => time(),
        ], ['id' => $reportId]);

        if ((string)$row['scope'] === 'link') {
            $openLeft = (int)($this->db->fetchValue(
                'SELECT COUNT(*) FROM ' . $this->db->table('broken_reports') . " WHERE scope = 'link' AND target_id = ? AND status = 'open'",
                [(int)$row['target_id']]
            ) ?? 0);
            if ($openLeft === 0) {
                $this->markBroken((int)$row['target_id'], false);
            }
        }

        return true;
    }

    public function deleteBrokenReport(int $reportId): bool
    {
        return $this->db->delete('broken_reports', ['id' => $reportId]) > 0;
    }

    public function countOpenBrokenReports(): int
    {
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('broken_reports') . " WHERE status = 'open'"
        ) ?? 0);
    }
}
