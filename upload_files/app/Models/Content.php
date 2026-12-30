<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Inhalts- & Kategorien-Model (News, Artikel, Statische Seiten, Downloads, Links + Anhänge).
 */
final class Content
{
    /** @var list<string> */
    public const array TYPES = ['news', 'article', 'page', 'download', 'link'];

    /** @var array<string, string> */
    public const array TYPE_LABELS = [
        'news' => 'News',
        'article' => 'Artikel',
        'page' => 'Inhalt',
        'download' => 'Download',
        'link' => 'Link',
    ];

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
        $th = $this->db->table('content_themes');
        $u = $this->db->table('users');

        return $this->db->fetchOne(
            "SELECT c.*, cat.title AS category_title, cat.slug AS category_slug,
                    COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    COALESCE(NULLIF(pcat.title, ''), cat.title) AS root_category_title,
                    th.title AS theme_title, th.slug AS theme_slug,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$c} c
             LEFT JOIN {$cat} cat ON cat.id = c.category_id
             LEFT JOIN {$cat} pcat ON pcat.id = cat.parent_id
             LEFT JOIN {$th} th ON th.id = c.theme_id
             LEFT JOIN {$u} u ON u.id = c.author_id
             WHERE c.id = ? LIMIT 1",
            [$id]
        );
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $type, string $slug): ?array
    {
        $cleanSlug = self::slugify($slug);
        if ($cleanSlug === '') {
            return null;
        }
        $c = $this->db->table('contents');
        $cat = $this->db->table('content_categories');
        $th = $this->db->table('content_themes');
        $u = $this->db->table('users');

        return $this->db->fetchOne(
            "SELECT c.*, cat.title AS category_title, cat.slug AS category_slug,
                    COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    COALESCE(NULLIF(pcat.title, ''), cat.title) AS root_category_title,
                    th.title AS theme_title, th.slug AS theme_slug,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$c} c
             LEFT JOIN {$cat} cat ON cat.id = c.category_id
             LEFT JOIN {$cat} pcat ON pcat.id = cat.parent_id
             LEFT JOIN {$th} th ON th.id = c.theme_id
             LEFT JOIN {$u} u ON u.id = c.author_id
             WHERE c.content_type = ? AND c.slug = ? LIMIT 1",
            [$type, $cleanSlug]
        );
    }

    /**
     * Listet Inhalte nach Typ, Status, Kategorie, Thema, ID, Suche & Sortierung (mit Paginierung).
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listByType(
        string $type,
        ?string $status = 'published',
        int $categoryId = 0,
        string $search = '',
        int $page = 1,
        int $perPage = 10,
        int $idFilter = 0,
        int $themeId = 0,
        string $orderBy = 'default',
        bool $respectValidity = false
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1 = 1'];
        $params = [];

        if ($respectValidity) {
            $now = time();
            $where[] = '(c.expires_at = 0 OR c.expires_at >= ?)';
            $params[] = $now;
        }

        if ($idFilter > 0) {
            $where[] = 'c.id = ?';
            $params[] = $idFilter;
        }
        if ($type !== '' && $type !== 'all') {
            $where[] = 'c.content_type = ?';
            $params[] = $type;
        }
        if ($status !== null && $status !== '' && $status !== 'all') {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($categoryId > 0) {
            $where[] = 'c.category_id = ?';
            $params[] = $categoryId;
        }
        if ($themeId > 0) {
            $where[] = 'c.theme_id = ?';
            $params[] = $themeId;
        }
        if (trim($search) !== '') {
            $where[] = '(LOWER(c.title) LIKE LOWER(?) OR LOWER(c.teaser) LIKE LOWER(?) OR LOWER(c.body) LIKE LOWER(?))';
            $like = '%' . trim($search) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $orderSql = match ($orderBy) {
            'title_asc' => 'c.title ASC, c.id DESC',
            'title_desc' => 'c.title DESC, c.id DESC',
            'cat_asc' => 'cat.title ASC, c.published_at DESC',
            'cat_desc' => 'cat.title DESC, c.published_at DESC',
            'date_asc' => 'c.published_at ASC, c.id ASC',
            'date_desc' => 'c.published_at DESC, c.id DESC',
            'status_asc' => 'c.status ASC, c.published_at DESC',
            'status_desc' => 'c.status DESC, c.published_at DESC',
            'type_asc' => 'c.content_type ASC, c.published_at DESC',
            'type_desc' => 'c.content_type DESC, c.published_at DESC',
            'id_asc' => 'c.id ASC',
            'id_desc' => 'c.id DESC',
            default => 'c.is_pinned DESC, c.published_at DESC, c.id DESC',
        };

        $whereSql = implode(' AND ', $where);
        $c = $this->db->table('contents');
        $cat = $this->db->table('content_categories');
        $th = $this->db->table('content_themes');
        $u = $this->db->table('users');

        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$c} c WHERE {$whereSql}", $params) ?? 0);

        $listParams = array_merge($params, [$perPage, $offset]);
        $items = $this->db->fetchAll(
            "SELECT c.*, cat.title AS category_title, cat.slug AS category_slug,
                    COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    COALESCE(NULLIF(pcat.title, ''), cat.title) AS root_category_title,
                    th.title AS theme_title, th.slug AS theme_slug,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$c} c
             LEFT JOIN {$cat} cat ON cat.id = c.category_id
             LEFT JOIN {$cat} pcat ON pcat.id = cat.parent_id
             LEFT JOIN {$th} th ON th.id = c.theme_id
             LEFT JOIN {$u} u ON u.id = c.author_id
             WHERE {$whereSql}
             ORDER BY {$orderSql}
             LIMIT ? OFFSET ?",
            $listParams
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Liefert die neuesten veröffentlichten Einträge (z. B. für RSS, Widgets, Sitemap).
     *
     * @param list<string> $types
     * @return list<array<string, mixed>>
     */
    public function latestPublished(array $types = ['news'], int $limit = 10): array
    {
        $valid = array_values(array_intersect($types, self::TYPES));
        if ($valid === []) {
            $valid = ['news'];
        }
        $c = $this->db->table('contents');
        $cat = $this->db->table('content_categories');
        $th = $this->db->table('content_themes');
        $u = $this->db->table('users');
        $ph = Database::placeholders(count($valid));

        return $this->db->fetchAll(
            "SELECT c.*, cat.title AS category_title, cat.slug AS category_slug,
                    COALESCE(NULLIF(cat.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    COALESCE(NULLIF(pcat.title, ''), cat.title) AS root_category_title,
                    th.title AS theme_title, th.slug AS theme_slug,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$c} c
             LEFT JOIN {$cat} cat ON cat.id = c.category_id
             LEFT JOIN {$cat} pcat ON pcat.id = cat.parent_id
             LEFT JOIN {$th} th ON th.id = c.theme_id
             LEFT JOIN {$u} u ON u.id = c.author_id
             WHERE c.status = 'published' AND (c.expires_at = 0 OR c.expires_at >= ?) AND c.content_type IN ({$ph})
             ORDER BY c.is_pinned DESC, c.published_at DESC, c.id DESC
             LIMIT ?",
            array_merge([time()], $valid, [max(1, min(100, $limit))])
        );
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): int
    {
        $rawType = (string)($input['content_type'] ?? 'news');
        $type = in_array($rawType, self::TYPES, true) ? $rawType : 'news';
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 255) {
            throw new InvalidArgumentException('Bitte einen gültigen Titel (1–255 Zeichen) eingeben.');
        }

        $slug = $this->uniqueSlug($type, (string)($input['slug'] ?? '') !== '' ? (string)$input['slug'] : $title, 0);
        $rawStatus = (string)($input['status'] ?? 'published');
        $status = in_array($rawStatus, self::STATUSES, true) ? $rawStatus : 'published';

        $now = time();
        $publishedAt = (int)($input['published_at'] ?? 0);
        if ($publishedAt <= 0 && $status === 'published') {
            $publishedAt = $now;
        }

        return $this->db->insert('contents', [
            'category_id' => max(0, (int)($input['category_id'] ?? 0)),
            'theme_id' => max(0, (int)($input['theme_id'] ?? 0)),
            'content_type' => $type,
            'slug' => $slug,
            'title' => $title,
            'teaser' => trim((string)($input['teaser'] ?? '')),
            'body' => (string)($input['body'] ?? ''),
            'teaser_image' => Security::sanitizeUrl((string)($input['teaser_image'] ?? ''), true),
            'download_file' => (string)($input['download_file'] ?? ''),
            'download_size' => max(0, (int)($input['download_size'] ?? 0)),
            'external_url' => Security::sanitizeUrl((string)($input['external_url'] ?? ''), false),
            'source_name' => mb_substr(trim((string)($input['source_name'] ?? '')), 0, 160),
            'source_url' => mb_substr(Security::sanitizeUrl((string)($input['source_url'] ?? ''), false), 0, 500),
            'source_text' => mb_substr(trim((string)($input['source_text'] ?? '')), 0, 3000),
            'author_id' => max(0, (int)($input['author_id'] ?? 0)),
            'author_name' => mb_substr(trim((string)($input['author_name'] ?? '')), 0, 64),
            'min_role' => (string)($input['min_role'] ?? 'guest'),
            'status' => $status,
            'allow_comments' => !empty($input['allow_comments']) ? 1 : 0,
            'allow_rating' => !array_key_exists('allow_rating', $input) || !empty($input['allow_rating']) ? 1 : 0,
            'allow_print' => !array_key_exists('allow_print', $input) || !empty($input['allow_print']) ? 1 : 0,
            'attachment_display_mode' => in_array((string)($input['attachment_display_mode'] ?? 'gallery'), ['gallery', 'inline_only'], true)
                ? (string)($input['attachment_display_mode'] ?? 'gallery')
                : 'gallery',
            'require_dl_terms' => !empty($input['require_dl_terms']) ? 1 : 0,
            'is_pinned' => !empty($input['is_pinned']) ? 1 : 0,
            'is_broken' => !empty($input['is_broken']) ? 1 : 0,
            'views_count' => 0,
            'downloads_count' => 0,
            'published_at' => $publishedAt,
            'expires_at' => max(0, (int)($input['expires_at'] ?? 0)),
            'updated_at' => $now,
            'created_at' => $now,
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

        $type = in_array((string)($input['content_type'] ?? $existing['content_type']), self::TYPES, true)
            ? (string)($input['content_type'] ?? $existing['content_type'])
            : (string)$existing['content_type'];
        $title = trim((string)($input['title'] ?? $existing['title']));
        if ($title === '' || mb_strlen($title) > 255) {
            throw new InvalidArgumentException('Bitte einen gültigen Titel (1–255 Zeichen) eingeben.');
        }

        $rawSlug = trim((string)($input['slug'] ?? ''));
        $slug = $this->uniqueSlug($type, $rawSlug !== '' ? $rawSlug : $title, $id);
        $status = in_array((string)($input['status'] ?? $existing['status']), self::STATUSES, true)
            ? (string)($input['status'] ?? $existing['status'])
            : (string)$existing['status'];

        $publishedAt = isset($input['published_at']) && (int)$input['published_at'] > 0
            ? (int)$input['published_at']
            : (int)$existing['published_at'];
        if ($status === 'published' && $publishedAt <= 0) {
            $publishedAt = time();
        }

        $data = [
            'category_id' => max(0, (int)($input['category_id'] ?? $existing['category_id'])),
            'theme_id' => max(0, (int)($input['theme_id'] ?? ($existing['theme_id'] ?? 0))),
            'content_type' => $type,
            'slug' => $slug,
            'title' => $title,
            'teaser' => trim((string)($input['teaser'] ?? $existing['teaser'])),
            'body' => (string)($input['body'] ?? $existing['body']),
            'teaser_image' => Security::sanitizeUrl((string)($input['teaser_image'] ?? $existing['teaser_image']), true),
            'external_url' => Security::sanitizeUrl((string)($input['external_url'] ?? $existing['external_url']), false),
            'source_name' => mb_substr(trim((string)($input['source_name'] ?? ($existing['source_name'] ?? ''))), 0, 160),
            'source_url' => mb_substr(Security::sanitizeUrl((string)($input['source_url'] ?? ($existing['source_url'] ?? '')), false), 0, 500),
            'source_text' => mb_substr(trim((string)($input['source_text'] ?? ($existing['source_text'] ?? ''))), 0, 3000),
            'min_role' => (string)($input['min_role'] ?? $existing['min_role']),
            'status' => $status,
            'allow_comments' => !empty($input['allow_comments']) ? 1 : 0,
            'allow_rating' => !array_key_exists('allow_rating', $input)
                ? (int)($existing['allow_rating'] ?? 1)
                : (!empty($input['allow_rating']) ? 1 : 0),
            'allow_print' => !array_key_exists('allow_print', $input)
                ? (int)($existing['allow_print'] ?? 1)
                : (!empty($input['allow_print']) ? 1 : 0),
            'attachment_display_mode' => in_array((string)($input['attachment_display_mode'] ?? ($existing['attachment_display_mode'] ?? 'gallery')), ['gallery', 'inline_only'], true)
                ? (string)($input['attachment_display_mode'] ?? ($existing['attachment_display_mode'] ?? 'gallery'))
                : 'gallery',
            'require_dl_terms' => !empty($input['require_dl_terms']) ? 1 : 0,
            'is_pinned' => !empty($input['is_pinned']) ? 1 : 0,
            'is_broken' => array_key_exists('is_broken', $input)
                ? (!empty($input['is_broken']) ? 1 : 0)
                : (int)($existing['is_broken'] ?? 0),
            'published_at' => $publishedAt,
            'expires_at' => array_key_exists('expires_at', $input)
                ? max(0, (int)$input['expires_at'])
                : (int)($existing['expires_at'] ?? 0),
            'updated_at' => time(),
        ];

        if (isset($input['author_name']) && trim((string)$input['author_name']) !== '') {
            $data['author_name'] = mb_substr(trim((string)$input['author_name']), 0, 64);
        }
        if (!empty($input['reset_counter'])) {
            $data['views_count'] = 0;
            $data['downloads_count'] = 0;
        }
        if (array_key_exists('download_file', $input)) {
            $data['download_file'] = (string)$input['download_file'];
            $data['download_size'] = max(0, (int)($input['download_size'] ?? 0));
        }

        $this->db->update('contents', $data, ['id' => $id]);
        return true;
    }

    public function duplicate(int $id): int
    {
        $orig = $this->findById($id);
        if ($orig === null) {
            throw new InvalidArgumentException('Inhalt zum Duplizieren nicht gefunden.');
        }

        return $this->create([
            'category_id' => (int)$orig['category_id'],
            'theme_id' => (int)($orig['theme_id'] ?? 0),
            'content_type' => (string)$orig['content_type'],
            'title' => mb_substr((string)$orig['title'], 0, 245) . ' (Kopie)',
            'slug' => '',
            'teaser' => (string)($orig['teaser'] ?? ''),
            'body' => (string)$orig['body'],
            'teaser_image' => (string)($orig['teaser_image'] ?? ''),
            'download_file' => (string)($orig['download_file'] ?? ''),
            'download_size' => (int)($orig['download_size'] ?? 0),
            'external_url' => (string)($orig['external_url'] ?? ''),
            'source_name' => (string)($orig['source_name'] ?? ''),
            'source_url' => (string)($orig['source_url'] ?? ''),
            'source_text' => (string)($orig['source_text'] ?? ''),
            'author_id' => (int)$orig['author_id'],
            'author_name' => (string)$orig['author_name'],
            'min_role' => (string)$orig['min_role'],
            'status' => 'draft',
            'allow_comments' => !empty($orig['allow_comments']),
            'require_dl_terms' => !empty($orig['require_dl_terms']),
            'is_pinned' => false,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->db->delete('comments', ['scope' => 'content', 'target_id' => $id]);
        $this->db->delete('comments', ['scope' => 'link', 'target_id' => $id]);
        $this->db->delete('content_ratings', ['scope' => 'content', 'target_id' => $id]);
        $this->db->delete('content_ratings', ['scope' => 'link', 'target_id' => $id]);
        $this->db->delete('broken_reports', ['scope' => 'download', 'target_id' => $id]);
        $this->db->delete('broken_reports', ['scope' => 'link', 'target_id' => $id]);
        return $this->db->delete('contents', ['id' => $id]) > 0;
    }

    /**
     * Führt eine Massenaktion auf markierten Inhalten aus (freigeben, sperren/Entwurf, archivieren, löschen).
     *
     * @param list<int> $ids
     */
    public function bulkAction(array $ids, string $action): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $v): bool => $v > 0)));
        if ($cleanIds === []) {
            return 0;
        }

        $affected = 0;
        $now = time();
        foreach ($cleanIds as $id) {
            if ($action === 'delete') {
                if ($this->delete($id)) {
                    $affected++;
                }
            } elseif ($action === 'publish') {
                $row = $this->findById($id);
                if ($row !== null) {
                    $pub = (int)$row['published_at'] > 0 ? (int)$row['published_at'] : $now;
                    $this->db->update('contents', ['status' => 'published', 'published_at' => $pub, 'updated_at' => $now], ['id' => $id]);
                    $affected++;
                }
            } elseif ($action === 'draft' || $action === 'unpublish') {
                if ($this->db->update('contents', ['status' => 'draft', 'updated_at' => $now], ['id' => $id]) > 0) {
                    $affected++;
                }
            } elseif ($action === 'archive') {
                if ($this->db->update('contents', ['status' => 'archived', 'updated_at' => $now], ['id' => $id]) > 0) {
                    $affected++;
                }
            }
        }
        return $affected;
    }

    public function incrementViews(int $id): void
    {
        $this->db->execute('UPDATE ' . $this->db->table('contents') . ' SET views_count = views_count + 1 WHERE id = ?', [$id]);
    }

    public function incrementDownloads(int $id): void
    {
        $this->db->execute('UPDATE ' . $this->db->table('contents') . ' SET downloads_count = downloads_count + 1 WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public function topDownloads(int $limit = 5): array
    {
        $c = $this->db->table('contents');
        return $this->db->fetchAll(
            "SELECT * FROM {$c} WHERE status = 'published' AND content_type = 'download'
             ORDER BY downloads_count DESC, id DESC LIMIT ?",
            [max(1, min(50, $limit))]
        );
    }

    /** @return list<array<string, mixed>> */
    public function topArticles(int $limit = 5): array
    {
        $c = $this->db->table('contents');
        return $this->db->fetchAll(
            "SELECT * FROM {$c} WHERE status = 'published' AND content_type = 'article'
             ORDER BY views_count DESC, id DESC LIMIT ?",
            [max(1, min(50, $limit))]
        );
    }

    /** @return array<string, mixed>|null */
    public function randomArticle(): ?array
    {
        $c = $this->db->table('contents');
        $ids = $this->db->fetchAll(
            "SELECT id FROM {$c} WHERE status = 'published' AND content_type = 'article' ORDER BY id DESC LIMIT 100"
        );
        if ($ids === []) {
            return null;
        }
        $pick = $ids[random_int(0, count($ids) - 1)];
        return $this->findById((int)$pick['id']);
    }

    public function countPending(): int
    {
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('contents') . " WHERE status = 'pending'"
        ) ?? 0);
    }

    public function approve(int $id): bool
    {
        $row = $this->findById($id);
        if ($row === null) {
            return false;
        }
        $now = time();
        $pub = (int)$row['published_at'] > 0 ? (int)$row['published_at'] : $now;
        return $this->db->update('contents', [
            'status' => 'published',
            'published_at' => $pub,
            'updated_at' => $now,
        ], ['id' => $id]) > 0;
    }

    /** @return list<array<string, mixed>> */
    public function listAttachments(int $contentId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('attachments') . ' WHERE scope = ? AND target_id = ? ORDER BY id ASC',
            ['content', $contentId]
        );
    }

    // --- Kategorien ---

    /** @return array<string, mixed>|null */
    public function findCategory(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('content_categories') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listCategories(?string $type = null): array
    {
        $table = $this->db->table('content_categories');
        if ($type !== null && $type !== '' && $type !== 'all') {
            return $this->db->fetchAll(
                "SELECT * FROM {$table} WHERE content_type = ? ORDER BY sorting ASC, title ASC",
                [$type]
            );
        }
        return $this->db->fetchAll("SELECT * FROM {$table} ORDER BY content_type ASC, sorting ASC, title ASC");
    }

    /**
     * Listet alle Kategorien inklusive Inhalts- & Weblink-Zähler (1:1 ACP-Übersicht).
     *
     * @return list<array<string, mixed>>
     */
    public function listCategoriesWithCounts(?string $type = null): array
    {
        $table = $this->db->table('content_categories');
        $contents = $this->db->table('contents');

        $sql = "SELECT cat.*,
                       (SELECT COUNT(*) FROM {$contents} c WHERE c.category_id = cat.id) AS items_count
                FROM {$table} cat";

        if ($type !== null && $type !== '' && $type !== 'all') {
            return $this->db->fetchAll(
                $sql . ' WHERE cat.content_type = ? ORDER BY cat.sorting ASC, cat.title ASC',
                [$type]
            );
        }

        return $this->db->fetchAll($sql . ' ORDER BY cat.content_type ASC, cat.sorting ASC, cat.title ASC');
    }

    public function createCategory(
        string $type,
        string $title,
        string $description = '',
        int $sorting = 0,
        string $minRole = 'guest',
        int $parentId = 0,
        string $teaserImage = ''
    ): int {
        $cleanType = in_array($type, self::TYPES, true) ? $type : 'news';
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 160) {
            throw new InvalidArgumentException('Ungültiger Kategorietitel.');
        }

        $baseSlug = self::slugify($cleanTitle) ?: 'kategorie';
        $slug = $baseSlug;
        $i = 2;
        while ($this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('content_categories') . ' WHERE content_type = ? AND slug = ? LIMIT 1',
            [$cleanType, $slug]
        ) !== null) {
            $slug = $baseSlug . '-' . $i++;
        }

        return $this->db->insert('content_categories', [
            'parent_id' => max(0, $parentId),
            'content_type' => $cleanType,
            'slug' => $slug,
            'title' => $cleanTitle,
            'description' => trim($description),
            'teaser_image' => Security::sanitizeUrl(trim($teaserImage), true),
            'min_role' => $minRole,
            'sorting' => $sorting,
            'created_at' => time(),
        ]);
    }

    public function updateCategory(
        int $id,
        string $type,
        string $title,
        string $description = '',
        int $sorting = 0,
        string $minRole = 'guest',
        int $parentId = 0,
        string $teaserImage = ''
    ): bool {
        $existing = $this->findCategory($id);
        if ($existing === null) {
            return false;
        }

        $cleanType = in_array($type, self::TYPES, true) ? $type : (string)$existing['content_type'];
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 160) {
            throw new InvalidArgumentException('Ungültiger Kategorietitel.');
        }

        $cleanParent = max(0, $parentId);
        if ($cleanParent === $id) {
            $cleanParent = 0;
        }

        $baseSlug = self::slugify($cleanTitle) ?: 'kategorie';
        $slug = $baseSlug;
        $i = 2;
        while ($this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('content_categories') . ' WHERE content_type = ? AND slug = ? AND id != ? LIMIT 1',
            [$cleanType, $slug, $id]
        ) !== null) {
            $slug = $baseSlug . '-' . $i++;
        }

        $this->db->update('content_categories', [
            'parent_id' => $cleanParent,
            'content_type' => $cleanType,
            'slug' => $slug,
            'title' => $cleanTitle,
            'description' => trim($description),
            'teaser_image' => Security::sanitizeUrl(trim($teaserImage), true),
            'min_role' => $minRole,
            'sorting' => $sorting,
        ], ['id' => $id]);

        return true;
    }

    public function deleteCategory(int $id, string $mode = 'keep', int $moveToId = 0): bool
    {
        if ($id <= 0) {
            return false;
        }
        if ($mode === 'delete_items') {
            $rows = $this->db->fetchAll('SELECT id FROM ' . $this->db->table('contents') . ' WHERE category_id = ?', [$id]);
            foreach ($rows as $row) {
                $this->delete((int)$row['id']);
            }
            $this->db->delete('content_themes', ['category_id' => $id]);
            $this->db->delete('links', ['category_id' => $id]);
        } elseif ($mode === 'move' && $moveToId > 0 && $moveToId !== $id && $this->findCategory($moveToId) !== null) {
            $this->db->update('contents', ['category_id' => $moveToId], ['category_id' => $id]);
            $this->db->update('content_themes', ['category_id' => $moveToId], ['category_id' => $id]);
            $this->db->update('links', ['category_id' => $moveToId], ['category_id' => $id]);
        } else {
            $this->db->update('contents', ['category_id' => 0], ['category_id' => $id]);
            $this->db->update('content_themes', ['category_id' => 0], ['category_id' => $id]);
            $this->db->update('links', ['category_id' => 0], ['category_id' => $id]);
        }
        $this->db->update('content_categories', ['parent_id' => 0], ['parent_id' => $id]);
        return $this->db->delete('content_categories', ['id' => $id]) > 0;
    }

    /**
     * Entfernt Verweise auf ein gelöschtes Kategorie-Bild aus allen Kategorien.
     */
    public function clearCategoryImage(string $relativePath): int
    {
        $clean = trim($relativePath);
        if ($clean === '') {
            return 0;
        }
        return $this->db->update('content_categories', ['teaser_image' => ''], ['teaser_image' => $clean]);
    }

    /**
     * Zählt, wie viele Kategorien jedes Kategorie-Bild verwenden.
     *
     * @return array<string, int>
     */
    public function categoryImageUsageCounts(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT teaser_image, COUNT(*) AS cnt FROM ' . $this->db->table('content_categories') . " WHERE teaser_image != '' GROUP BY teaser_image"
        );
        $map = [];
        foreach ($rows as $row) {
            $p = (string)($row['teaser_image'] ?? '');
            if ($p !== '') {
                $map[$p] = (int)$row['cnt'];
            }
        }
        return $map;
    }

    /**
     * Listet alle hochgeladenen Kategorie-Bilder / Icons aus uploads/catimages/.
     *
     * @return list<array{filename: string, relative_path: string, size: int, mtime: int}>
     */
    public static function listCategoryImages(?string $uploadsBaseDir = null): array
    {
        $baseDir = rtrim(str_replace('\\', '/', $uploadsBaseDir ?? MNC_UPLOADS), '/');
        $dir = $baseDir . '/catimages';
        if (!is_dir($dir)) {
            return [];
        }

        $entries = @scandir($dir);
        if (!is_array($entries)) {
            return [];
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $items = [];
        foreach ($entries as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }
            $full = $dir . '/' . $file;
            if (!is_file($full)) {
                continue;
            }
            $items[] = [
                'filename' => $file,
                'relative_path' => 'uploads/catimages/' . $file,
                'size' => (int)(@filesize($full) ?: 0),
                'mtime' => (int)(@filemtime($full) ?: 0),
            ];
        }

        usort($items, static fn(array $a, array $b): int => ($b['mtime'] <=> $a['mtime']) ?: strcmp($a['filename'], $b['filename']));
        return $items;
    }

    /**
     * Listet die mitgelieferten Clean-Room-SVG-Basis-Kategoriesymbole aus assets/catimages/.
     *
     * @return list<array{filename: string, relative_path: string, size: int, mtime: int}>
     */
    public static function listBuiltinCategoryIcons(): array
    {
        $dir = rtrim(str_replace('\\', '/', MNC_ROOT), '/') . '/assets/catimages';
        if (!is_dir($dir)) {
            return [];
        }
        $entries = @scandir($dir);
        if (!is_array($entries)) {
            return [];
        }
        $allowedExt = ['svg', 'png', 'webp', 'jpg', 'jpeg', 'gif'];
        $items = [];
        foreach ($entries as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }
            $full = $dir . '/' . $file;
            if (!is_file($full)) {
                continue;
            }
            $items[] = [
                'filename' => $file,
                'relative_path' => 'assets/catimages/' . $file,
                'size' => (int)(@filesize($full) ?: 0),
                'mtime' => (int)(@filemtime($full) ?: 0),
            ];
        }
        usort($items, static fn(array $a, array $b): int => strcmp($a['filename'], $b['filename']));
        return $items;
    }

    // --- Inhalts-Themen (mnc_content_themes) ---

    /** @return array<string, mixed>|null */
    public function findTheme(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('content_themes') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listThemesWithCounts(): array
    {
        $th = $this->db->table('content_themes');
        $cat = $this->db->table('content_categories');
        $c = $this->db->table('contents');

        return $this->db->fetchAll(
            "SELECT th.*, cat.title AS category_title,
                    (SELECT COUNT(*) FROM {$c} c WHERE c.theme_id = th.id) AS items_count
             FROM {$th} th
             LEFT JOIN {$cat} cat ON cat.id = th.category_id
             ORDER BY th.sorting ASC, th.title ASC"
        );
    }

    public function createTheme(string $title, int $categoryId = 0, string $description = '', int $sorting = 0): int
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 160) {
            throw new InvalidArgumentException('Ungültiger Thementitel.');
        }

        $baseSlug = self::slugify($cleanTitle) ?: 'thema';
        $slug = $baseSlug;
        $i = 2;
        while ($this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('content_themes') . ' WHERE slug = ? LIMIT 1',
            [$slug]
        ) !== null) {
            $slug = $baseSlug . '-' . $i++;
        }

        return $this->db->insert('content_themes', [
            'category_id' => max(0, $categoryId),
            'slug' => $slug,
            'title' => $cleanTitle,
            'description' => trim($description),
            'sorting' => $sorting,
            'created_at' => time(),
        ]);
    }

    public function updateTheme(int $id, string $title, int $categoryId = 0, string $description = '', int $sorting = 0): bool
    {
        if ($this->findTheme($id) === null) {
            return false;
        }
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 160) {
            throw new InvalidArgumentException('Ungültiger Thementitel.');
        }

        $baseSlug = self::slugify($cleanTitle) ?: 'thema';
        $slug = $baseSlug;
        $i = 2;
        while ($this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('content_themes') . ' WHERE slug = ? AND id != ? LIMIT 1',
            [$slug, $id]
        ) !== null) {
            $slug = $baseSlug . '-' . $i++;
        }

        $this->db->update('content_themes', [
            'category_id' => max(0, $categoryId),
            'slug' => $slug,
            'title' => $cleanTitle,
            'description' => trim($description),
            'sorting' => $sorting,
        ], ['id' => $id]);

        return true;
    }

    public function findOrCreateTheme(string $title, int $categoryId = 0): int
    {
        $clean = trim($title);
        if ($clean === '') {
            return 0;
        }
        $existingId = $this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('content_themes') . ' WHERE LOWER(title) = LOWER(?) LIMIT 1',
            [$clean]
        );
        if ($existingId !== null) {
            return (int)$existingId;
        }
        return $this->createTheme($clean, $categoryId, '', 10);
    }

    public function deleteTheme(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->db->update('contents', ['theme_id' => 0], ['theme_id' => $id]);
        return $this->db->delete('content_themes', ['id' => $id]) > 0;
    }

    private function uniqueSlug(string $type, string $source, int $excludeId): string
    {
        $base = self::slugify($source);
        if ($base === '') {
            $base = $type . '-' . time();
        }
        $candidate = mb_substr($base, 0, 128);
        $i = 2;
        $table = $this->db->table('contents');

        while (true) {
            $found = $this->db->fetchValue(
                "SELECT id FROM {$table} WHERE content_type = ? AND slug = ? AND id != ? LIMIT 1",
                [$type, $candidate, $excludeId]
            );
            if ($found === null) {
                return $candidate;
            }
            $candidate = mb_substr($base, 0, 120) . '-' . $i++;
        }
    }

    public static function slugify(string $text): string
    {
        $map = [
            'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
            'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue',
        ];
        $s = strtr(trim($text), $map);
        $s = strtolower($s);
        $s = (string)preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim($s, '-');
    }
}
