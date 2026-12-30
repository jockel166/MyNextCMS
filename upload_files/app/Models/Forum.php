<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Permissions;
use MyNextCMS\Core\Security;

/**
 * Clean-Room Forum-Model (Kategorien/Boards, Präfixe, Forenränge, Themen, Beiträge, Umfragen, Suche & Mod-Tools).
 */
final class Forum
{
    /** @var list<array{id: int, title: string, min_posts: int, badge_color: string, sorting: int}>|null */
    private ?array $ranksCache = null;

    public function __construct(
        private readonly Database $db
    ) {
    }

    // =====================================================================
    // Kategorien & Boards
    // =====================================================================

    /** @return list<array<string, mixed>> */
    public function listAllBoards(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('forum_boards') . ' ORDER BY is_category DESC, parent_id ASC, sorting ASC, id ASC'
        );
    }

    /**
     * Liefert Kategorien mit zugeordneten, sichtbaren Boards (inkl. rekursiver Unterforen-Aggregation) für die Forenübersicht.
     *
     * @param array<string, mixed>|null $viewer
     * @return list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}>
     */
    public function getBoardTree(?Permissions $permissions = null, ?array $viewer = null): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('forum_boards') . ' ORDER BY sorting ASC, id ASC'
        );

        $categories = [];
        $boardsByParent = [];
        $orphanBoards = [];

        foreach ($rows as $row) {
            if ($permissions !== null && !$permissions->hasMinRole($viewer, (string)$row['min_role_read'])) {
                continue;
            }
            if (!empty($row['is_category'])) {
                $categories[(int)$row['id']] = $row;
            } else {
                $pid = (int)$row['parent_id'];
                if ($pid > 0) {
                    $boardsByParent[$pid][] = $row;
                } else {
                    $orphanBoards[] = $row;
                }
            }
        }

        $hydrateBoard = function (array $board) use (&$hydrateBoard, $boardsByParent): array {
            $bid = (int)$board['id'];
            $directTopics = (int)($board['topics_count'] ?? 0);
            $directPosts = (int)($board['posts_count'] ?? 0);
            $bestPostId = (int)($board['last_post_id'] ?? 0);
            $bestPostAt = (int)($board['last_post_at'] ?? 0);
            $descIds = [$bid];

            $subList = [];
            foreach ($boardsByParent[$bid] ?? [] as $child) {
                $hChild = $hydrateBoard($child);
                $directTopics += (int)$hChild['topics_count'];
                $directPosts += (int)$hChild['posts_count'];
                if ((int)$hChild['last_post_at'] > $bestPostAt && (int)$hChild['last_post_id'] > 0) {
                    $bestPostAt = (int)$hChild['last_post_at'];
                    $bestPostId = (int)$hChild['last_post_id'];
                }
                foreach ($hChild['all_descendant_ids'] as $did) {
                    $descIds[] = $did;
                }
                $subList[] = $hChild;
            }

            $board['topics_count'] = $directTopics;
            $board['posts_count'] = $directPosts;
            $board['last_post_id'] = $bestPostId;
            $board['last_post_at'] = $bestPostAt;
            $board['subboards'] = $subList;
            $board['all_descendant_ids'] = array_values(array_unique($descIds));
            return $board;
        };

        $tree = [];
        foreach ($categories as $catId => $cat) {
            $hydrated = [];
            foreach ($boardsByParent[$catId] ?? [] as $b) {
                $hydrated[] = $hydrateBoard($b);
            }
            $tree[] = [
                'category' => $cat,
                'boards' => $this->attachLastPostMeta($hydrated),
            ];
        }

        if ($orphanBoards !== []) {
            $hydratedOrphans = [];
            foreach ($orphanBoards as $ob) {
                $hydratedOrphans[] = $hydrateBoard($ob);
            }
            $tree[] = [
                'category' => ['id' => 0, 'title' => 'Foren', 'description' => ''],
                'boards' => $this->attachLastPostMeta($hydratedOrphans),
            ];
        }

        return $tree;
    }

    /**
     * Zählt alle sichtbaren Foren-Boards (inkl. Unterforen, ohne reine Kategorien).
     *
     * @param array<string, mixed>|null $viewer
     */
    public function countVisibleBoards(?Permissions $permissions = null, ?array $viewer = null): int
    {
        $rows = $this->db->fetchAll(
            'SELECT id, parent_id, is_category, min_role_read FROM ' . $this->db->table('forum_boards')
        );
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int)$r['id']] = $r;
        }
        $count = 0;
        foreach ($rows as $r) {
            if (!empty($r['is_category'])) {
                continue;
            }
            if ($permissions !== null) {
                $cur = $r;
                $allowed = true;
                $guard = 0;
                while ($cur !== null && $guard++ < 12) {
                    if (!$permissions->hasMinRole($viewer, (string)$cur['min_role_read'])) {
                        $allowed = false;
                        break;
                    }
                    $pid = (int)($cur['parent_id'] ?? 0);
                    $cur = ($pid > 0 && isset($byId[$pid])) ? $byId[$pid] : null;
                }
                if (!$allowed) {
                    continue;
                }
            }
            $count++;
        }
        return $count;
    }

    /**
     * Liefert die direkten sichtbaren Unterforen eines Boards inkl. rekursiver Summen & Letzter-Beitrag-Metadaten.
     *
     * @param array<string, mixed>|null $viewer
     * @return list<array<string, mixed>>
     */
    public function listSubBoards(int $parentId, ?Permissions $permissions = null, ?array $viewer = null): array
    {
        if ($parentId <= 0) {
            return [];
        }
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('forum_boards') . ' WHERE is_category = 0 ORDER BY sorting ASC, id ASC'
        );
        $byParent = [];
        foreach ($rows as $r) {
            if ($permissions !== null && !$permissions->hasMinRole($viewer, (string)$r['min_role_read'])) {
                continue;
            }
            $byParent[(int)$r['parent_id']][] = $r;
        }
        if (empty($byParent[$parentId])) {
            return [];
        }

        $hydrate = function (array $board) use (&$hydrate, $byParent): array {
            $bid = (int)$board['id'];
            $topics = (int)($board['topics_count'] ?? 0);
            $posts = (int)($board['posts_count'] ?? 0);
            $bestPostId = (int)($board['last_post_id'] ?? 0);
            $bestPostAt = (int)($board['last_post_at'] ?? 0);
            $descIds = [$bid];
            $subs = [];
            foreach ($byParent[$bid] ?? [] as $child) {
                $hc = $hydrate($child);
                $topics += (int)$hc['topics_count'];
                $posts += (int)$hc['posts_count'];
                if ((int)$hc['last_post_at'] > $bestPostAt && (int)$hc['last_post_id'] > 0) {
                    $bestPostAt = (int)$hc['last_post_at'];
                    $bestPostId = (int)$hc['last_post_id'];
                }
                foreach ($hc['all_descendant_ids'] as $did) {
                    $descIds[] = $did;
                }
                $subs[] = $hc;
            }
            $board['topics_count'] = $topics;
            $board['posts_count'] = $posts;
            $board['last_post_id'] = $bestPostId;
            $board['last_post_at'] = $bestPostAt;
            $board['subboards'] = $subs;
            $board['all_descendant_ids'] = array_values(array_unique($descIds));
            return $board;
        };

        $list = [];
        foreach ($byParent[$parentId] as $child) {
            $list[] = $hydrate($child);
        }
        return $this->attachLastPostMeta($list);
    }

    /**
     * Liefert die übergeordnete Kette (Kategorie -> Eltern-Boards) eines Boards von oben nach unten.
     *
     * @return list<array<string, mixed>>
     */
    public function getBoardAncestors(int $boardId): array
    {
        $chain = [];
        $cur = $this->findBoard($boardId);
        $guard = 0;
        while ($cur !== null && (int)($cur['parent_id'] ?? 0) > 0 && $guard++ < 10) {
            $parent = $this->findBoard((int)$cur['parent_id']);
            if ($parent === null) {
                break;
            }
            $chain[] = $parent;
            $cur = $parent;
        }
        return array_reverse($chain);
    }

    /** @return array<string, mixed>|null */
    public function findBoard(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('forum_boards') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Dekodiert die erweiterten 1:1-Einstellungen eines Foren-Boards mit sicheren Standardwerten.
     *
     * @param array<string, mixed> $board
     * @return array<string, mixed>
     */
    public static function decodeBoardSettings(array $board): array
    {
        $raw = (string)($board['settings_json'] ?? '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            $decoded = [];
        }
        $defaultPost = (string)($board['min_role_post'] ?? 'user');
        $isCat = !empty($board['is_category']);

        $toIntList = static function (mixed $val): array {
            if (!is_array($val)) {
                return [];
            }
            $out = [];
            foreach ($val as $v) {
                $iv = (int)$v;
                if ($iv > 0) {
                    $out[] = $iv;
                }
            }
            return array_values(array_unique($out));
        };

        $subDisplay = (string)($decoded['subboard_display'] ?? 'full');
        if (!in_array($subDisplay, ['hide', 'full', 'short'], true)) {
            $subDisplay = 'full';
        }

        return [
            'show_description' => array_key_exists('show_description', $decoded) ? (bool)$decoded['show_description'] : true,
            'subboard_display' => $subDisplay,
            'min_role_topic' => (string)($decoded['min_role_topic'] ?? $defaultPost),
            'moderator_ids' => $toIntList($decoded['moderator_ids'] ?? []),
            'allowed_user_ids' => $toIntList($decoded['allowed_user_ids'] ?? []),
            'prefix_ids' => $toIntList($decoded['prefix_ids'] ?? []),
            'allow_topics' => array_key_exists('allow_topics', $decoded) ? (bool)$decoded['allow_topics'] : !$isCat,
            'allow_attachments' => array_key_exists('allow_attachments', $decoded) ? (bool)$decoded['allow_attachments'] : true,
            'min_role_attachments' => (string)($decoded['min_role_attachments'] ?? 'user'),
            'allow_polls' => array_key_exists('allow_polls', $decoded) ? (bool)$decoded['allow_polls'] : true,
            'min_role_polls' => (string)($decoded['min_role_polls'] ?? $defaultPost),
            'hot_replies' => max(1, min(10000, (int)($decoded['hot_replies'] ?? 20))),
            'hot_views' => max(1, min(100000, (int)($decoded['hot_views'] ?? 100))),
            'topics_per_page' => max(5, min(200, (int)($decoded['topics_per_page'] ?? 20))),
            'posts_per_page' => max(5, min(200, (int)($decoded['posts_per_page'] ?? 15))),
        ];
    }

    /** @param array<string, mixed>|null $settings */
    public function createBoard(
        string $title,
        string $description = '',
        int $parentId = 0,
        bool $isCategory = false,
        string $minRoleRead = 'guest',
        string $minRolePost = 'user',
        int $sorting = 10,
        bool $isLocked = false,
        string $teaserImage = '',
        ?array $settings = null
    ): int {
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 160) {
            throw new InvalidArgumentException('Ungültiger Forentitel (1–160 Zeichen).');
        }

        $baseSlug = Content::slugify($cleanTitle) ?: 'board';
        $slug = $baseSlug;
        $i = 2;
        while ($this->db->fetchValue('SELECT id FROM ' . $this->db->table('forum_boards') . ' WHERE slug = ? LIMIT 1', [$slug]) !== null) {
            $slug = $baseSlug . '-' . $i++;
        }

        $settingsJson = $settings !== null
            ? (json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null)
            : null;

        return $this->db->insert('forum_boards', [
            'parent_id' => $isCategory ? 0 : max(0, $parentId),
            'is_category' => $isCategory ? 1 : 0,
            'slug' => $slug,
            'title' => $cleanTitle,
            'description' => mb_substr(trim($description), 0, 255),
            'teaser_image' => mb_substr(Security::sanitizeUrl(trim($teaserImage), true), 0, 255),
            'min_role_read' => $minRoleRead,
            'min_role_post' => $minRolePost,
            'settings_json' => $settingsJson,
            'is_locked' => $isLocked ? 1 : 0,
            'sorting' => $sorting,
            'topics_count' => 0,
            'posts_count' => 0,
            'last_post_id' => 0,
            'last_post_at' => 0,
        ]);
    }

    /** @param array<string, mixed>|null $settings */
    public function updateBoard(
        int $id,
        string $title,
        string $description = '',
        int $parentId = 0,
        bool $isCategory = false,
        string $minRoleRead = 'guest',
        string $minRolePost = 'user',
        int $sorting = 10,
        bool $isLocked = false,
        ?string $teaserImage = null,
        ?array $settings = null
    ): bool {
        $existing = $this->findBoard($id);
        if ($existing === null) {
            return false;
        }
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 160) {
            throw new InvalidArgumentException('Ungültiger Board-/Kategorietitel.');
        }
        $cleanParent = $isCategory ? 0 : max(0, $parentId);
        if ($cleanParent === $id) {
            $cleanParent = 0;
        }

        $baseSlug = Content::slugify($cleanTitle) ?: 'board';
        $slug = $baseSlug;
        $i = 2;
        while ($this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('forum_boards') . ' WHERE slug = ? AND id != ? LIMIT 1',
            [$slug, $id]
        ) !== null) {
            $slug = $baseSlug . '-' . $i++;
        }

        $data = [
            'parent_id' => $cleanParent,
            'is_category' => $isCategory ? 1 : 0,
            'slug' => $slug,
            'title' => $cleanTitle,
            'description' => mb_substr(trim($description), 0, 255),
            'min_role_read' => $minRoleRead,
            'min_role_post' => $minRolePost,
            'is_locked' => $isLocked ? 1 : 0,
            'sorting' => $sorting,
        ];
        if ($teaserImage !== null) {
            $data['teaser_image'] = mb_substr(Security::sanitizeUrl(trim($teaserImage), true), 0, 255);
        }
        if ($settings !== null) {
            $data['settings_json'] = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
        }

        $this->db->update('forum_boards', $data, ['id' => $id]);

        return true;
    }

    public function duplicateBoard(int $id): int
    {
        $orig = $this->findBoard($id);
        if ($orig === null) {
            throw new InvalidArgumentException('Board zum Duplizieren nicht gefunden.');
        }

        return $this->createBoard(
            mb_substr((string)$orig['title'], 0, 150) . ' (Kopie)',
            (string)($orig['description'] ?? ''),
            (int)($orig['parent_id'] ?? 0),
            !empty($orig['is_category']),
            (string)($orig['min_role_read'] ?? 'guest'),
            (string)($orig['min_role_post'] ?? 'user'),
            (int)($orig['sorting'] ?? 10) + 1,
            !empty($orig['is_locked']),
            (string)($orig['teaser_image'] ?? ''),
            self::decodeBoardSettings($orig)
        );
    }

    /**
     * Listet hochgeladene Forum-Kategorie-/Board-Teaserbilder aus uploads/forum_teasers/.
     *
     * @return list<array{filename: string, relative_path: string, size: int, mtime: int}>
     */
    public static function listForumTeaserImages(?string $uploadsBaseDir = null): array
    {
        $baseDir = rtrim(str_replace('\\', '/', $uploadsBaseDir ?? MNC_UPLOADS), '/');
        $dir = $baseDir . '/forum_teasers';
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
                'relative_path' => 'uploads/forum_teasers/' . $file,
                'size' => (int)(@filesize($full) ?: 0),
                'mtime' => (int)(@filemtime($full) ?: 0),
            ];
        }
        usort($items, static fn(array $a, array $b): int => ($b['mtime'] <=> $a['mtime']) ?: strcmp($a['filename'], $b['filename']));
        return $items;
    }

    public function toggleBoardLock(int $id): bool
    {
        $b = $this->findBoard($id);
        if ($b === null) {
            return false;
        }
        return $this->db->update('forum_boards', ['is_locked' => empty($b['is_locked']) ? 1 : 0], ['id' => $id]) > 0;
    }

    /**
     * Schaltet Forenumfragen (`allow_polls` in `settings_json`) für ein Board um und gibt den neuen Status zurück.
     */
    public function toggleBoardPolls(int $id): ?bool
    {
        $b = $this->findBoard($id);
        if ($b === null || !empty($b['is_category'])) {
            return null;
        }
        $settings = self::decodeBoardSettings($b);
        $next = empty($settings['allow_polls']);
        $settings['allow_polls'] = $next;
        $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->db->update('forum_boards', ['settings_json' => is_string($json) ? $json : '{}'], ['id' => $id]);
        return $next;
    }

    public function deleteBoard(int $id): bool
    {
        $topics = $this->db->fetchAll('SELECT id FROM ' . $this->db->table('forum_topics') . ' WHERE board_id = ?', [$id]);
        foreach ($topics as $t) {
            $this->deleteTopic((int)$t['id']);
        }
        $this->db->update('forum_boards', ['parent_id' => 0], ['parent_id' => $id]);
        return $this->db->delete('forum_boards', ['id' => $id]) > 0;
    }

    public function recountBoard(int $boardId): void
    {
        if ($boardId <= 0) {
            return;
        }
        $topicsCount = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('forum_topics') . ' WHERE board_id = ?',
            [$boardId]
        ) ?? 0);
        $postsCount = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('forum_posts') . ' WHERE board_id = ?',
            [$boardId]
        ) ?? 0);
        $last = $this->db->fetchOne(
            'SELECT id, created_at FROM ' . $this->db->table('forum_posts') . ' WHERE board_id = ? ORDER BY created_at DESC, id DESC LIMIT 1',
            [$boardId]
        );

        $this->db->update('forum_boards', [
            'topics_count' => $topicsCount,
            'posts_count' => $postsCount,
            'last_post_id' => $last !== null ? (int)$last['id'] : 0,
            'last_post_at' => $last !== null ? (int)$last['created_at'] : 0,
        ], ['id' => $boardId]);
    }

    // =====================================================================
    // Präfixe & Forenränge
    // =====================================================================

    /** @return list<array<string, mixed>> */
    public function listPrefixes(?int $boardId = null): array
    {
        $table = $this->db->table('forum_prefixes');
        if ($boardId !== null) {
            return $this->db->fetchAll(
                "SELECT * FROM {$table} WHERE board_id = 0 OR board_id = ? ORDER BY sorting ASC, label ASC",
                [$boardId]
            );
        }
        return $this->db->fetchAll("SELECT * FROM {$table} ORDER BY board_id ASC, sorting ASC, label ASC");
    }

    public function createPrefix(string $label, string $colorHex = '147a42', int $boardId = 0, int $sorting = 10): int
    {
        $clean = trim($label);
        if ($clean === '' || mb_strlen($clean) > 48) {
            throw new InvalidArgumentException('Ungültiger Präfix-Name (1–48 Zeichen).');
        }
        return $this->db->insert('forum_prefixes', [
            'board_id' => max(0, $boardId),
            'label' => $clean,
            'color_hex' => Role::normalizeHex($colorHex, '147a42'),
            'sorting' => $sorting,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function findPrefix(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('forum_prefixes') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public function updatePrefix(int $id, string $label, string $colorHex = '147a42', int $boardId = 0, int $sorting = 10): bool
    {
        if ($this->findPrefix($id) === null) {
            return false;
        }
        $clean = trim($label);
        if ($clean === '' || mb_strlen($clean) > 48) {
            throw new InvalidArgumentException('Ungültiger Präfix-Name (1–48 Zeichen).');
        }
        $this->db->update('forum_prefixes', [
            'board_id' => max(0, $boardId),
            'label' => $clean,
            'color_hex' => Role::normalizeHex($colorHex, '147a42'),
            'sorting' => $sorting,
        ], ['id' => $id]);
        return true;
    }

    public function deletePrefix(int $id): bool
    {
        $this->db->update('forum_topics', ['prefix_id' => 0], ['prefix_id' => $id]);
        return $this->db->delete('forum_prefixes', ['id' => $id]) > 0;
    }

    /** @return list<array{id: int, title: string, min_posts: int, badge_color: string, image_path: string, sorting: int}> */
    public function listRanks(): array
    {
        if ($this->ranksCache !== null) {
            return $this->ranksCache;
        }
        $rows = $this->db->fetchAll(
            'SELECT id, title, min_posts, badge_color, image_path, sorting FROM ' . $this->db->table('forum_ranks') . ' ORDER BY min_posts ASC, sorting ASC'
        );
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'title' => (string)$r['title'],
                'min_posts' => (int)$r['min_posts'],
                'badge_color' => Role::normalizeHex((string)$r['badge_color'], '147a42'),
                'image_path' => (string)($r['image_path'] ?? ''),
                'sorting' => (int)$r['sorting'],
            ];
        }
        $this->ranksCache = $out;
        return $out;
    }

    /** @return array{id: int, title: string, min_posts: int, badge_color: string, image_path: string, sorting: int}|null */
    public function rankForPostCount(int $postCount): ?array
    {
        $matched = null;
        foreach ($this->listRanks() as $rank) {
            if ($postCount >= $rank['min_posts']) {
                $matched = $rank;
            }
        }
        return $matched;
    }

    /** @return array{id: int, title: string, min_posts: int, badge_color: string, image_path: string, sorting: int}|null */
    public function findRank(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $r = $this->db->fetchOne(
            'SELECT id, title, min_posts, badge_color, image_path, sorting FROM ' . $this->db->table('forum_ranks') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
        if ($r === null) {
            return null;
        }
        return [
            'id' => (int)$r['id'],
            'title' => (string)$r['title'],
            'min_posts' => (int)$r['min_posts'],
            'badge_color' => Role::normalizeHex((string)$r['badge_color'], '147a42'),
            'image_path' => (string)($r['image_path'] ?? ''),
            'sorting' => (int)$r['sorting'],
        ];
    }

    public function updateRank(int $id, string $title, int $minPosts, string $badgeColor = '147a42', int $sorting = 10, ?string $imagePath = null): bool
    {
        if ($this->findRank($id) === null) {
            return false;
        }
        $clean = trim($title);
        if ($clean === '' || mb_strlen($clean) > 64) {
            throw new InvalidArgumentException('Ungültiger Forenrang-Titel.');
        }
        $data = [
            'title' => $clean,
            'min_posts' => max(0, $minPosts),
            'badge_color' => Role::normalizeHex($badgeColor, '147a42'),
            'sorting' => $sorting,
        ];
        if ($imagePath !== null) {
            $data['image_path'] = mb_substr(Security::sanitizeUrl(trim($imagePath), true), 0, 255);
        }
        $this->db->update('forum_ranks', $data, ['id' => $id]);
        $this->ranksCache = null;
        return true;
    }

    public function createRank(string $title, int $minPosts, string $badgeColor = '147a42', int $sorting = 10, string $imagePath = ''): int
    {
        $clean = trim($title);
        if ($clean === '' || mb_strlen($clean) > 64) {
            throw new InvalidArgumentException('Ungültiger Forenrang-Titel.');
        }
        $id = $this->db->insert('forum_ranks', [
            'title' => $clean,
            'min_posts' => max(0, $minPosts),
            'badge_color' => Role::normalizeHex($badgeColor, '147a42'),
            'image_path' => mb_substr(Security::sanitizeUrl(trim($imagePath), true), 0, 255),
            'sorting' => $sorting,
        ]);
        $this->ranksCache = null;
        return $id;
    }

    public function deleteRank(int $id): bool
    {
        $ok = $this->db->delete('forum_ranks', ['id' => $id]) > 0;
        $this->ranksCache = null;
        return $ok;
    }

    // =====================================================================
    // Themen, Beiträge & Moderation
    // =====================================================================

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listTopics(int $boardId, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $t = $this->db->table('forum_topics');
        $p = $this->db->table('forum_prefixes');
        $u = $this->db->table('users');

        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$t} WHERE board_id = ?", [$boardId]) ?? 0);
        $items = $this->db->fetchAll(
            "SELECT t.*, p.label AS prefix_label, p.color_hex AS prefix_color,
                    ua.role_slug AS author_role_slug, ua.is_main_admin AS author_is_main_admin,
                    ul.role_slug AS last_role_slug, ul.is_main_admin AS last_is_main_admin
             FROM {$t} t
             LEFT JOIN {$p} p ON p.id = t.prefix_id
             LEFT JOIN {$u} ua ON ua.id = t.author_id
             LEFT JOIN {$u} ul ON ul.id = t.last_post_author_id
             WHERE t.board_id = ?
             ORDER BY t.is_pinned DESC, t.last_post_at DESC, t.id DESC
             LIMIT ? OFFSET ?",
            [$boardId, $perPage, $offset]
        );

        return ['items' => $items, 'total' => $total];
    }

    /** @return array<string, mixed>|null */
    public function findTopic(int $topicId): ?array
    {
        if ($topicId <= 0) {
            return null;
        }
        $t = $this->db->table('forum_topics');
        $b = $this->db->table('forum_boards');
        $p = $this->db->table('forum_prefixes');

        return $this->db->fetchOne(
            "SELECT t.*, b.title AS board_title, b.min_role_read, b.min_role_post, b.is_locked AS board_locked,
                    p.label AS prefix_label, p.color_hex AS prefix_color
             FROM {$t} t
             INNER JOIN {$b} b ON b.id = t.board_id
             LEFT JOIN {$p} p ON p.id = t.prefix_id
             WHERE t.id = ? LIMIT 1",
            [$topicId]
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listPosts(int $topicId, int $page = 1, int $perPage = 15, string $order = 'asc'): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        $dir = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

        $fp = $this->db->table('forum_posts');
        $u = $this->db->table('users');

        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$fp} WHERE topic_id = ?", [$topicId]) ?? 0);
        $rows = $this->db->fetchAll(
            "SELECT fp.*, u.username AS user_username, u.email AS user_email, u.role_slug AS user_role_slug,
                    u.is_main_admin AS user_is_main_admin, u.avatar_path AS user_avatar,
                    u.signature AS user_signature, u.sig_image_path AS user_sig_image,
                    u.country_code AS user_country, u.region AS user_region, u.homepage AS user_homepage,
                    u.discord AS user_discord, u.messenger AS user_messenger, u.whatsapp AS user_whatsapp,
                    u.email_visible AS user_email_visible, u.pm_allow AS user_pm_allow, u.profile_gb_enabled AS user_pgb_enabled,
                    u.last_activity_at AS user_last_activity, u.is_ghost AS user_is_ghost,
                    u.created_at AS user_joined_at, eu.username AS editor_username
             FROM {$fp} fp
             LEFT JOIN {$u} u ON u.id = fp.author_id
             LEFT JOIN {$u} eu ON eu.id = fp.edited_by
             WHERE fp.topic_id = ?
             ORDER BY fp.created_at {$dir}, fp.id {$dir}
             LIMIT ? OFFSET ?",
            [$topicId, $perPage, $offset]
        );

        // Beitragszahlen & Forenränge pro Autor anhängen
        $postCountCache = [];
        foreach ($rows as &$r) {
            $aid = (int)$r['author_id'];
            if ($aid > 0) {
                if (!isset($postCountCache[$aid])) {
                    $postCountCache[$aid] = $this->countUserPosts($aid);
                }
                $r['author_posts_count'] = $postCountCache[$aid];
                $r['author_rank'] = $this->rankForPostCount($postCountCache[$aid]);
            } else {
                $r['author_posts_count'] = 0;
                $r['author_rank'] = null;
            }
        }
        unset($r);

        return ['items' => $rows, 'total' => $total];
    }

    /** @return array<string, mixed>|null */
    public function findPost(int $postId): ?array
    {
        if ($postId <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('forum_posts') . ' WHERE id = ? LIMIT 1', [$postId]);
    }

    public function countRawUserPosts(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('forum_posts') . ' WHERE author_id = ?',
            [$userId]
        ) ?? 0);
    }

    public function countUserPosts(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $raw = $this->countRawUserPosts($userId);
        $offset = (int)($this->db->fetchValue(
            'SELECT forum_posts_offset FROM ' . $this->db->table('users') . ' WHERE id = ? LIMIT 1',
            [$userId]
        ) ?? 0);
        return max(0, $raw + $offset);
    }

    public const ALLOWED_POST_ICONS = [
        'post-thumb-up',
        'post-question',
        'post-smile',
        'check-circle',
        'file-text',
        'post-lifebuoy',
        'post-sad',
        'post-thumb-down',
        'alert-triangle',
        'post-grin',
        'post-surprised',
        'x',
        'post-wink',
        'post-cake',
    ];

    public static function sanitizePostIcon(string $icon): string
    {
        $clean = trim($icon);
        return in_array($clean, self::ALLOWED_POST_ICONS, true) ? $clean : '';
    }

    /**
     * Erstellt ein neues Thema inkl. Startbeitrag und optionaler Umfrage.
     *
     * @param list<string> $pollOptions
     */
    public function createTopic(
        int $boardId,
        int $authorId,
        string $authorName,
        string $title,
        string $body,
        int $prefixId = 0,
        string $clientIp = '',
        string $pollQuestion = '',
        array $pollOptions = [],
        bool $pollMultiple = false,
        bool $pollHideResults = false,
        string $pollMinRole = 'user',
        bool $pollShowNonvoters = false,
        string $icon = ''
    ): int {
        $cleanTitle = trim($title);
        $cleanBody = trim($body);
        $cleanIcon = self::sanitizePostIcon($icon);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 200) {
            throw new InvalidArgumentException('Der Thementitel muss 1–200 Zeichen lang sein.');
        }
        if ($cleanBody === '' || mb_strlen($cleanBody) > 20000) {
            throw new InvalidArgumentException('Der Beitrag muss 1–20.000 Zeichen lang sein.');
        }

        $now = time();
        $topicId = $this->db->insert('forum_topics', [
            'board_id' => $boardId,
            'prefix_id' => max(0, $prefixId),
            'title' => $cleanTitle,
            'icon' => $cleanIcon,
            'author_id' => $authorId,
            'author_name' => mb_substr($authorName, 0, 64),
            'is_pinned' => 0,
            'is_locked' => 0,
            'views_count' => 0,
            'replies_count' => 0,
            'last_post_id' => 0,
            'last_post_author_id' => $authorId,
            'last_post_author_name' => mb_substr($authorName, 0, 64),
            'last_post_at' => $now,
            'created_at' => $now,
        ]);

        $postId = $this->db->insert('forum_posts', [
            'topic_id' => $topicId,
            'board_id' => $boardId,
            'author_id' => $authorId,
            'author_name' => mb_substr($authorName, 0, 64),
            'ip_hash' => $clientIp !== '' ? hash('sha256', 'forum|' . $clientIp) : '',
            'icon' => $cleanIcon,
            'body' => $cleanBody,
            'edited_by' => 0,
            'edited_at' => 0,
            'created_at' => $now,
        ]);

        $this->db->update('forum_topics', ['last_post_id' => $postId], ['id' => $topicId]);
        $this->recountBoard($boardId);

        // Optionale Foren-Umfrage anlegen (mindestens 2 nicht-leere Optionen; Frage optional -> Fallback auf Thementitel)
        if (count($pollOptions) >= 2) {
            $this->createPollForTopic(
                $topicId,
                trim($pollQuestion) !== '' ? trim($pollQuestion) : $cleanTitle,
                $pollOptions,
                $pollMultiple,
                $pollHideResults,
                $pollMinRole,
                $pollShowNonvoters
            );
        }

        return $topicId;
    }

    /**
     * Legt eine Foren-Umfrage für ein bestehendes Thema an (falls noch keine existiert).
     *
     * @param list<string> $pollOptions
     */
    public function createPollForTopic(
        int $topicId,
        string $pollQuestion,
        array $pollOptions,
        bool $pollMultiple = false,
        bool $pollHideResults = false,
        string $pollMinRole = 'user',
        bool $pollShowNonvoters = false
    ): int {
        $existing = $this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('forum_polls') . ' WHERE topic_id = ? LIMIT 1',
            [$topicId]
        );
        if ($existing !== null && (int)$existing > 0) {
            return 0;
        }

        $cleanOpts = [];
        foreach ($pollOptions as $opt) {
            $o = trim((string)$opt);
            if ($o !== '') {
                $cleanOpts[] = mb_substr($o, 0, 160);
            }
        }
        if (count($cleanOpts) < 2) {
            return 0;
        }
        if (count($cleanOpts) > 15) {
            $cleanOpts = array_slice($cleanOpts, 0, 15);
        }

        $cleanPollQ = trim($pollQuestion);
        if ($cleanPollQ === '') {
            $topicTitle = (string)($this->db->fetchValue(
                'SELECT title FROM ' . $this->db->table('forum_topics') . ' WHERE id = ? LIMIT 1',
                [$topicId]
            ) ?? 'Umfrage');
            $cleanPollQ = $topicTitle !== '' ? $topicTitle : 'Umfrage';
        }
        $cleanMinRole = preg_replace('/[^a-z0-9_-]/', '', strtolower($pollMinRole)) ?: 'user';

        $pollId = $this->db->insert('forum_polls', [
            'topic_id' => $topicId,
            'question' => mb_substr($cleanPollQ, 0, 255),
            'allow_multiple' => $pollMultiple ? 1 : 0,
            'hide_results' => $pollHideResults ? 1 : 0,
            'show_results_nonvoters' => $pollShowNonvoters ? 1 : 0,
            'min_role' => mb_substr($cleanMinRole, 0, 32),
            'ends_at' => 0,
            'created_at' => time(),
        ]);
        foreach ($cleanOpts as $idx => $optLabel) {
            $this->db->insert('forum_poll_options', [
                'poll_id' => $pollId,
                'label' => $optLabel,
                'votes_count' => 0,
                'sorting' => ($idx + 1) * 10,
            ]);
        }

        return $pollId;
    }

    public function replyTopic(int $topicId, int $authorId, string $authorName, string $body, string $clientIp = '', string $icon = ''): int
    {
        $topic = $this->findTopic($topicId);
        if ($topic === null) {
            throw new InvalidArgumentException('Thema nicht gefunden.');
        }
        $cleanBody = trim($body);
        if ($cleanBody === '' || mb_strlen($cleanBody) > 20000) {
            throw new InvalidArgumentException('Die Antwort muss 1–20.000 Zeichen lang sein.');
        }

        $now = time();
        $boardId = (int)$topic['board_id'];
        $postId = $this->db->insert('forum_posts', [
            'topic_id' => $topicId,
            'board_id' => $boardId,
            'author_id' => $authorId,
            'author_name' => mb_substr($authorName, 0, 64),
            'ip_hash' => $clientIp !== '' ? hash('sha256', 'forum|' . $clientIp) : '',
            'icon' => self::sanitizePostIcon($icon),
            'body' => $cleanBody,
            'edited_by' => 0,
            'edited_at' => 0,
            'created_at' => $now,
        ]);

        $this->recountTopic($topicId);
        $this->recountBoard($boardId);

        return $postId;
    }

    public function updatePost(
        int $postId,
        string $newBody,
        int $editorId,
        string $editReason = '',
        string $newTopicTitle = '',
        bool $hideEditMessage = false,
        ?string $icon = null
    ): bool {
        $clean = trim($newBody);
        if ($clean === '' || mb_strlen($clean) > 20000) {
            throw new InvalidArgumentException('Der Beitrag darf nicht leer sein.');
        }
        $existing = $this->findPost($postId);
        if ($existing === null) {
            return false;
        }
        $updateData = ['body' => $clean];
        if ($icon !== null) {
            $updateData['icon'] = self::sanitizePostIcon($icon);
        }
        if ($hideEditMessage) {
            $updateData['edited_by'] = 0;
            $updateData['edited_at'] = 0;
            $updateData['edit_reason'] = '';
            $updateData['edit_count'] = 0;
        } else {
            $updateData['edited_by'] = $editorId;
            $updateData['edited_at'] = time();
            $updateData['edit_reason'] = mb_substr(trim($editReason), 0, 255);
            $updateData['edit_count'] = max(1, ((int)($existing['edit_count'] ?? 0)) + 1);
        }
        $ok = $this->db->update('forum_posts', $updateData, ['id' => $postId]) > 0;

        $cleanTitle = trim($newTopicTitle);
        if ($ok && (($cleanTitle !== '' && mb_strlen($cleanTitle) <= 200) || $icon !== null)) {
            $topicId = (int)$existing['topic_id'];
            $firstId = (int)($this->db->fetchValue(
                'SELECT id FROM ' . $this->db->table('forum_posts') . ' WHERE topic_id = ? ORDER BY created_at ASC, id ASC LIMIT 1',
                [$topicId]
            ) ?? 0);
            if ($firstId === $postId) {
                $topicUpd = [];
                if ($cleanTitle !== '' && mb_strlen($cleanTitle) <= 200) {
                    $topicUpd['title'] = $cleanTitle;
                }
                if ($icon !== null) {
                    $topicUpd['icon'] = self::sanitizePostIcon($icon);
                }
                if ($topicUpd !== []) {
                    $this->db->update('forum_topics', $topicUpd, ['id' => $topicId]);
                }
            }
        }

        return $ok;
    }

    public function deletePost(int $postId): bool
    {
        $post = $this->findPost($postId);
        if ($post === null) {
            return false;
        }
        $topicId = (int)$post['topic_id'];
        $boardId = (int)$post['board_id'];
        $this->db->delete('forum_posts', ['id' => $postId]);

        $remaining = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('forum_posts') . ' WHERE topic_id = ?',
            [$topicId]
        ) ?? 0);

        if ($remaining === 0) {
            $this->deleteTopic($topicId);
        } else {
            $this->recountTopic($topicId);
            $this->recountBoard($boardId);
        }

        return true;
    }

    public function deleteTopic(int $topicId): bool
    {
        $topic = $this->db->fetchOne('SELECT id, board_id FROM ' . $this->db->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$topicId]);
        if ($topic === null) {
            return false;
        }

        $poll = $this->db->fetchOne('SELECT id FROM ' . $this->db->table('forum_polls') . ' WHERE topic_id = ? LIMIT 1', [$topicId]);
        if ($poll !== null) {
            $pid = (int)$poll['id'];
            $this->db->delete('forum_poll_votes', ['poll_id' => $pid]);
            $this->db->delete('forum_poll_options', ['poll_id' => $pid]);
            $this->db->delete('forum_polls', ['id' => $pid]);
        }

        $this->db->delete('forum_posts', ['topic_id' => $topicId]);
        $this->db->delete('forum_topics', ['id' => $topicId]);
        $this->recountBoard((int)$topic['board_id']);
        return true;
    }

    public function toggleTopicPin(int $topicId): bool
    {
        $t = $this->db->fetchOne('SELECT is_pinned FROM ' . $this->db->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$topicId]);
        if ($t === null) {
            return false;
        }
        return $this->db->update('forum_topics', ['is_pinned' => empty($t['is_pinned']) ? 1 : 0], ['id' => $topicId]) > 0;
    }

    public function toggleTopicLock(int $topicId): bool
    {
        $t = $this->db->fetchOne('SELECT is_locked FROM ' . $this->db->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$topicId]);
        if ($t === null) {
            return false;
        }
        return $this->db->update('forum_topics', ['is_locked' => empty($t['is_locked']) ? 1 : 0], ['id' => $topicId]) > 0;
    }

    public function moveTopic(int $topicId, int $targetBoardId): bool
    {
        $t = $this->db->fetchOne('SELECT board_id FROM ' . $this->db->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$topicId]);
        $target = $this->findBoard($targetBoardId);
        if ($t === null || $target === null || !empty($target['is_category'])) {
            return false;
        }
        $oldBoardId = (int)$t['board_id'];
        if ($oldBoardId === $targetBoardId) {
            return true;
        }

        $this->db->update('forum_topics', ['board_id' => $targetBoardId], ['id' => $topicId]);
        $this->db->update('forum_posts', ['board_id' => $targetBoardId], ['topic_id' => $topicId]);
        $this->recountBoard($oldBoardId);
        $this->recountBoard($targetBoardId);
        return true;
    }

    public function incrementTopicViews(int $topicId): void
    {
        $this->db->execute('UPDATE ' . $this->db->table('forum_topics') . ' SET views_count = views_count + 1 WHERE id = ?', [$topicId]);
    }

    // =====================================================================
    // Foren-Umfragen
    // =====================================================================

    /** @return array<string, mixed>|null */
    public function getPollForTopic(int $topicId, int $viewerId = 0): ?array
    {
        $poll = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('forum_polls') . ' WHERE topic_id = ? LIMIT 1',
            [$topicId]
        );
        if ($poll === null) {
            return null;
        }

        $pollId = (int)$poll['id'];
        $options = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('forum_poll_options') . ' WHERE poll_id = ? ORDER BY sorting ASC, id ASC',
            [$pollId]
        );
        $totalVotes = 0;
        foreach ($options as $o) {
            $totalVotes += (int)$o['votes_count'];
        }

        $userVotes = [];
        if ($viewerId > 0) {
            $vRows = $this->db->fetchAll(
                'SELECT option_id FROM ' . $this->db->table('forum_poll_votes') . ' WHERE poll_id = ? AND user_id = ?',
                [$pollId, $viewerId]
            );
            foreach ($vRows as $vr) {
                $userVotes[] = (int)$vr['option_id'];
            }
        }

        $poll['options'] = $options;
        $poll['total_votes'] = $totalVotes;
        $poll['user_votes'] = $userVotes;
        $poll['has_voted'] = $userVotes !== [];
        return $poll;
    }

    /**
     * @param list<int> $optionIds
     * @return array{ok: bool, error?: string}
     */
    public function votePoll(int $pollId, int $userId, array $optionIds): array
    {
        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'Bitte melden Sie sich an, um abzustimmen.'];
        }
        $poll = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('forum_polls') . ' WHERE id = ? LIMIT 1', [$pollId]);
        if ($poll === null) {
            return ['ok' => false, 'error' => 'Umfrage nicht gefunden.'];
        }
        if ((int)$poll['ends_at'] > 0 && (int)$poll['ends_at'] < time()) {
            return ['ok' => false, 'error' => 'Diese Umfrage ist bereits beendet.'];
        }

        $already = $this->db->fetchValue(
            'SELECT 1 FROM ' . $this->db->table('forum_poll_votes') . ' WHERE poll_id = ? AND user_id = ? LIMIT 1',
            [$pollId, $userId]
        );
        if ($already !== null) {
            return ['ok' => false, 'error' => 'Sie haben bei dieser Umfrage bereits abgestimmt.'];
        }

        $validIds = array_values(array_unique(array_filter(array_map('intval', $optionIds), static fn(int $id): bool => $id > 0)));
        if ($validIds === []) {
            return ['ok' => false, 'error' => 'Bitte wählen Sie mindestens eine Option aus.'];
        }
        if (empty($poll['allow_multiple'])) {
            $validIds = [$validIds[0]];
        }

        $optTable = $this->db->table('forum_poll_options');
        $votedAny = false;
        foreach ($validIds as $optId) {
            $exists = $this->db->fetchValue("SELECT id FROM {$optTable} WHERE id = ? AND poll_id = ? LIMIT 1", [$optId, $pollId]);
            if ($exists !== null) {
                $this->db->insert('forum_poll_votes', [
                    'poll_id' => $pollId,
                    'option_id' => $optId,
                    'user_id' => $userId,
                    'created_at' => time(),
                ]);
                $this->db->execute("UPDATE {$optTable} SET votes_count = votes_count + 1 WHERE id = ?", [$optId]);
                $votedAny = true;
            }
        }

        return $votedAny ? ['ok' => true] : ['ok' => false, 'error' => 'Ungültige Auswahl.'];
    }

    /**
     * Listet alle Forenumfragen für die ACP-Verwaltung (inkl. Thema, Board, Optionen & Stimmen).
     *
     * @return list<array<string, mixed>>
     */
    public function listAllPolls(): array
    {
        $fp = $this->db->table('forum_polls');
        $ft = $this->db->table('forum_topics');
        $fb = $this->db->table('forum_boards');
        $fpo = $this->db->table('forum_poll_options');

        $polls = $this->db->fetchAll(
            "SELECT p.*, t.title AS topic_title, t.board_id, t.author_name, b.title AS board_title
             FROM {$fp} p
             LEFT JOIN {$ft} t ON t.id = p.topic_id
             LEFT JOIN {$fb} b ON b.id = t.board_id
             ORDER BY p.created_at DESC, p.id DESC"
        );

        foreach ($polls as &$poll) {
            $opts = $this->db->fetchAll(
                "SELECT * FROM {$fpo} WHERE poll_id = ? ORDER BY sorting ASC, id ASC",
                [(int)$poll['id']]
            );
            $sum = 0;
            foreach ($opts as $o) {
                $sum += (int)$o['votes_count'];
            }
            $poll['options'] = $opts;
            $poll['total_votes'] = $sum;
            $poll['is_closed'] = (int)$poll['ends_at'] > 0 && (int)$poll['ends_at'] <= time();
            $poll['hide_results'] = !empty($poll['hide_results']);
            $poll['min_role'] = trim((string)($poll['min_role'] ?? '')) !== '' ? (string)$poll['min_role'] : 'user';
        }
        unset($poll);

        return $polls;
    }

    public function setPollHideResults(int $pollId, bool $hide): bool
    {
        return $this->db->update('forum_polls', ['hide_results' => $hide ? 1 : 0], ['id' => $pollId]) > 0;
    }

    public function setPollMinRole(int $pollId, string $roleSlug): bool
    {
        $clean = trim($roleSlug);
        if ($clean === '') {
            $clean = 'user';
        }
        return $this->db->update('forum_polls', ['min_role' => mb_substr($clean, 0, 32)], ['id' => $pollId]) > 0;
    }

    public function closePoll(int $pollId): bool
    {
        return $this->db->update('forum_polls', ['ends_at' => time() - 1], ['id' => $pollId]) > 0;
    }

    public function reopenPoll(int $pollId): bool
    {
        return $this->db->update('forum_polls', ['ends_at' => 0], ['id' => $pollId]) > 0;
    }

    public function resetPollVotes(int $pollId): bool
    {
        if ($pollId <= 0) {
            return false;
        }
        $this->db->delete('forum_poll_votes', ['poll_id' => $pollId]);
        $this->db->update('forum_poll_options', ['votes_count' => 0], ['poll_id' => $pollId]);
        return true;
    }

    public function deletePoll(int $pollId): bool
    {
        if ($pollId <= 0) {
            return false;
        }
        $this->db->delete('forum_poll_votes', ['poll_id' => $pollId]);
        $this->db->delete('forum_poll_options', ['poll_id' => $pollId]);
        return $this->db->delete('forum_polls', ['id' => $pollId]) > 0;
    }

    /**
     * Liefert ausführliche Foreninformationen & Zähler für das ACP (forum-info).
     *
     * @return array<string, mixed>
     */
    public function adminInfo(): array
    {
        $fb = $this->db->table('forum_boards');
        $ft = $this->db->table('forum_topics');
        $fp = $this->db->table('forum_posts');
        $u = $this->db->table('users');

        $categories = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$fb} WHERE is_category = 1") ?? 0);
        $boards = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$fb} WHERE is_category = 0") ?? 0);
        $lockedBoards = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$fb} WHERE is_category = 0 AND is_locked = 1") ?? 0);
        $topics = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$ft}") ?? 0);
        $solvedTopics = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$ft} WHERE is_solved = 1") ?? 0);
        $posts = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$fp}") ?? 0);
        $polls = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_polls')) ?? 0);
        $pollVotes = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_poll_votes')) ?? 0);
        $prefixes = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_prefixes')) ?? 0);
        $ranks = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_ranks')) ?? 0);
        $notices = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_notices')) ?? 0);
        $thanks = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_thanks')) ?? 0);
        $attachments = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('attachments') . " WHERE scope = 'forum'") ?? 0);
        $totalViews = (int)($this->db->fetchValue("SELECT COALESCE(SUM(views_count), 0) FROM {$ft}") ?? 0);
        $firstPostAt = (int)($this->db->fetchValue("SELECT MIN(created_at) FROM {$fp}") ?? 0);
        $lastPostAt = (int)($this->db->fetchValue("SELECT MAX(created_at) FROM {$fp}") ?? 0);

        $topBoards = $this->db->fetchAll(
            "SELECT id, title, topics_count, posts_count, is_locked FROM {$fb} WHERE is_category = 0 ORDER BY posts_count DESC, topics_count DESC LIMIT 8"
        );
        $topPosters = $this->db->fetchAll(
            "SELECT fp.author_id, COALESCE(u.username, fp.author_name) AS username, u.role_slug, u.is_main_admin,
                    COUNT(fp.id) AS raw_posts, COALESCE(u.forum_posts_offset, 0) AS posts_offset
             FROM {$fp} fp
             LEFT JOIN {$u} u ON u.id = fp.author_id
             WHERE fp.author_id > 0
             GROUP BY fp.author_id, u.username, fp.author_name, u.role_slug, u.is_main_admin, u.forum_posts_offset
             ORDER BY raw_posts DESC
             LIMIT 10"
        );

        return [
            'categories' => $categories,
            'boards' => $boards,
            'locked_boards' => $lockedBoards,
            'topics' => $topics,
            'solved_topics' => $solvedTopics,
            'posts' => $posts,
            'polls' => $polls,
            'poll_votes' => $pollVotes,
            'prefixes' => $prefixes,
            'ranks' => $ranks,
            'notices' => $notices,
            'thanks' => $thanks,
            'attachments' => $attachments,
            'total_views' => $totalViews,
            'first_post_at' => $firstPostAt,
            'last_post_at' => $lastPostAt,
            'posts_per_topic' => $topics > 0 ? round($posts / $topics, 2) : 0.0,
            'top_boards' => $topBoards,
            'top_posters' => $topPosters,
        ];
    }

    /**
     * Berechnet sämtliche Themen- und Board-Zähler im Forum komplett neu.
     *
     * @return array{topics: int, boards: int}
     */
    public function recountAll(): array
    {
        $topics = $this->db->fetchAll('SELECT id FROM ' . $this->db->table('forum_topics'));
        foreach ($topics as $t) {
            $this->recountTopic((int)$t['id']);
        }
        $boards = $this->db->fetchAll('SELECT id FROM ' . $this->db->table('forum_boards') . ' WHERE is_category = 0');
        foreach ($boards as $b) {
            $this->recountBoard((int)$b['id']);
        }
        return ['topics' => count($topics), 'boards' => count($boards)];
    }

    // =====================================================================
    // Forensuche, Statistiken & „Wer war heute online?“
    // =====================================================================

    /**
     * @param array<string, mixed>|null $viewer
     * @return list<array<string, mixed>>
     */
    public function search(string $query, int $boardId = 0, ?Permissions $permissions = null, ?array $viewer = null, int $limit = 40): array
    {
        $clean = trim($query);
        if (mb_strlen($clean) < 2) {
            return [];
        }

        $fp = $this->db->table('forum_posts');
        $ft = $this->db->table('forum_topics');
        $fb = $this->db->table('forum_boards');
        $u = $this->db->table('users');

        $where = ['(LOWER(ft.title) LIKE LOWER(?) OR LOWER(fp.body) LIKE LOWER(?))'];
        $like = '%' . $clean . '%';
        $params = [$like, $like];

        if ($boardId > 0) {
            $where[] = 'fp.board_id = ?';
            $params[] = $boardId;
        }
        $params[] = max(1, min(100, $limit));

        $rows = $this->db->fetchAll(
            "SELECT fp.id AS post_id, fp.topic_id, fp.board_id, fp.body, fp.created_at,
                    fp.author_id, fp.author_name, ft.title AS topic_title,
                    fb.title AS board_title, fb.min_role_read,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$fp} fp
             INNER JOIN {$ft} ft ON ft.id = fp.topic_id
             INNER JOIN {$fb} fb ON fb.id = fp.board_id
             LEFT JOIN {$u} u ON u.id = fp.author_id
             WHERE " . implode(' AND ', $where) . '
             ORDER BY fp.created_at DESC
             LIMIT ?',
            $params
        );

        $visible = [];
        foreach ($rows as $r) {
            if ($permissions === null || $permissions->hasMinRole($viewer, (string)$r['min_role_read'])) {
                $visible[] = $r;
            }
        }
        return $visible;
    }

    /**
     * Erweiterte Forensuche (Suchbegriff mit AND/OR, Benutzername/ID, Titel/Text, Sortierung, Themen/Beiträge & Multi-Foren).
     *
     * @param array<string, mixed> $opts
     * @param array<string, mixed>|null $viewer
     * @return list<array<string, mixed>>
     */
    public function searchAdvanced(array $opts, ?Permissions $permissions = null, ?array $viewer = null, int $limit = 60): array
    {
        $q = trim((string)($opts['q'] ?? ''));
        $author = trim((string)($opts['author'] ?? ''));
        $authorExact = !empty($opts['author_exact']);
        $authorId = max(0, (int)($opts['author_id'] ?? 0));
        $scope = (string)($opts['scope'] ?? 'both') === 'title' ? 'title' : 'both';
        $order = strtolower((string)($opts['order'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $display = (string)($opts['display'] ?? 'topics') === 'posts' ? 'posts' : 'topics';
        $rawBoards = is_array($opts['board_ids'] ?? null) ? $opts['board_ids'] : [];
        $boardIds = [];
        foreach ($rawBoards as $bid) {
            $ib = (int)$bid;
            if ($ib > 0) {
                $boardIds[$ib] = $ib;
            }
        }

        if (mb_strlen($q) < 2 && mb_strlen($author) < 2 && $authorId <= 0) {
            return [];
        }

        $fp = $this->db->table('forum_posts');
        $ft = $this->db->table('forum_topics');
        $fb = $this->db->table('forum_boards');
        $u = $this->db->table('users');

        $where = [];
        $params = [];

        if (mb_strlen($q) >= 2) {
            $orGroups = preg_split('/\s+(?:OR|-)\s+/i', $q) ?: [$q];
            $orSqls = [];
            foreach ($orGroups as $grp) {
                $andTerms = preg_split('/\s+(?:AND|\+)\s+|\s+/i', trim($grp)) ?: [];
                $andSqls = [];
                foreach ($andTerms as $term) {
                    $tClean = trim($term, " \t\n\r\0\x0B+-");
                    if (mb_strlen($tClean) < 2) {
                        continue;
                    }
                    $like = '%' . $tClean . '%';
                    if ($scope === 'title') {
                        $andSqls[] = 'LOWER(ft.title) LIKE LOWER(?)';
                        $params[] = $like;
                    } else {
                        $andSqls[] = '(LOWER(ft.title) LIKE LOWER(?) OR LOWER(fp.body) LIKE LOWER(?))';
                        $params[] = $like;
                        $params[] = $like;
                    }
                }
                if ($andSqls !== []) {
                    $orSqls[] = '(' . implode(' AND ', $andSqls) . ')';
                }
            }
            if ($orSqls !== []) {
                $where[] = '(' . implode(' OR ', $orSqls) . ')';
            }
        }

        if ($authorId > 0) {
            $where[] = 'fp.author_id = ?';
            $params[] = $authorId;
        } elseif (mb_strlen($author) >= 2) {
            if ($authorExact) {
                $where[] = '(LOWER(fp.author_name) = LOWER(?) OR LOWER(COALESCE(u.username, \'\')) = LOWER(?))';
                $params[] = $author;
                $params[] = $author;
            } else {
                $aLike = '%' . $author . '%';
                $where[] = '(LOWER(fp.author_name) LIKE LOWER(?) OR LOWER(COALESCE(u.username, \'\')) LIKE LOWER(?))';
                $params[] = $aLike;
                $params[] = $aLike;
            }
        }

        if ($boardIds !== []) {
            $ph = Database::placeholders(count($boardIds));
            $where[] = "fp.board_id IN ({$ph})";
            foreach (array_values($boardIds) as $ib) {
                $params[] = $ib;
            }
        }

        if ($where === []) {
            return [];
        }

        $fetchLimit = $display === 'topics' ? min(200, $limit * 3) : min(100, $limit);
        $params[] = $fetchLimit;

        $rows = $this->db->fetchAll(
            "SELECT fp.id AS post_id, fp.topic_id, fp.board_id, fp.body, fp.created_at,
                    fp.author_id, fp.author_name, ft.title AS topic_title,
                    ft.replies_count, ft.views_count,
                    fb.title AS board_title, fb.min_role_read,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$fp} fp
             INNER JOIN {$ft} ft ON ft.id = fp.topic_id
             INNER JOIN {$fb} fb ON fb.id = fp.board_id
             LEFT JOIN {$u} u ON u.id = fp.author_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY fp.created_at {$order}, fp.id {$order}
             LIMIT ?",
            $params
        );

        $visible = [];
        $seenTopics = [];
        foreach ($rows as $r) {
            if ($permissions !== null && !$permissions->hasMinRole($viewer, (string)$r['min_role_read'])) {
                continue;
            }
            if ($display === 'topics') {
                $tid = (int)$r['topic_id'];
                if (isset($seenTopics[$tid])) {
                    continue;
                }
                $seenTopics[$tid] = true;
            }
            $visible[] = $r;
            if (count($visible) >= $limit) {
                break;
            }
        }
        return $visible;
    }

    /**
     * Liefert alle sichtbaren Mitglieder, die heute aktiv waren („Wer war heute online?“).
     *
     * @return list<array<string, mixed>>
     */
    public function whoWasOnlineToday(): array
    {
        $midnight = strtotime('today 00:00:00') ?: (time() - 86400);
        return $this->db->fetchAll(
            'SELECT id, username, role_slug, is_main_admin, last_activity_at FROM '
            . $this->db->table('users')
            . ' WHERE status = 1 AND is_ghost = 0 AND last_activity_at >= ? ORDER BY last_activity_at DESC LIMIT 60',
            [$midnight]
        );
    }

    /** @return array{topics: int, posts: int, members: int, newest_member: array<string, mixed>|null} */
    public function stats(): array
    {
        $topics = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_topics')) ?? 0);
        $posts = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_posts')) ?? 0);
        $members = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('users') . ' WHERE status = 1') ?? 0);
        $newest = $this->db->fetchOne(
            'SELECT id, username, role_slug, is_main_admin FROM ' . $this->db->table('users') . ' WHERE status = 1 ORDER BY id DESC LIMIT 1'
        );

        return [
            'topics' => $topics,
            'posts' => $posts,
            'members' => $members,
            'newest_member' => $newest,
        ];
    }

    /**
     * Legt Standard-Forenränge, Standard-Präfixe und ein Starter-Forum idempotent an.
     */
    public function seedDefaults(): void
    {
        $rankCount = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_ranks')) ?? 0);
        if ($rankCount === 0) {
            $this->createRank('Neuling', 0, '64748b', 10);
            $this->createRank('Aktiv', 10, '147a42', 20);
            $this->createRank('Stammgast', 50, '0369a1', 30);
            $this->createRank('Veteran', 150, '9333ea', 40);
            $this->createRank('Community-Legende', 500, 'd97706', 50);
        }

        $prefixCount = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_prefixes')) ?? 0);
        if ($prefixCount === 0) {
            $this->createPrefix('Ankündigung', 'dc2626', 0, 10);
            $this->createPrefix('Frage', '0284c7', 0, 20);
            $this->createPrefix('Gelöst', '16a34a', 0, 30);
            $this->createPrefix('Guide', '7c3aed', 0, 40);
        }

        $boardCount = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('forum_boards')) ?? 0);
        if ($boardCount === 0) {
            $catId = $this->createBoard('Community & Allgemeines', 'Rund um unsere Community', 0, true, 'guest', 'user', 10);
            $this->createBoard('Ankündigungen & Neuigkeiten', 'Offizielle Infos vom Team', $catId, false, 'guest', 'mod', 10);
            $this->createBoard('Vorstellungen & Talk', 'Stell dich vor und plaudere mit der Community', $catId, false, 'guest', 'user', 20);
        }
    }

    private function recountTopic(int $topicId): void
    {
        $totalPosts = (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('forum_posts') . ' WHERE topic_id = ?',
            [$topicId]
        ) ?? 0);
        $last = $this->db->fetchOne(
            'SELECT id, author_id, author_name, created_at FROM ' . $this->db->table('forum_posts')
            . ' WHERE topic_id = ? ORDER BY created_at DESC, id DESC LIMIT 1',
            [$topicId]
        );

        $this->db->update('forum_topics', [
            'replies_count' => max(0, $totalPosts - 1),
            'last_post_id' => $last !== null ? (int)$last['id'] : 0,
            'last_post_author_id' => $last !== null ? (int)$last['author_id'] : 0,
            'last_post_author_name' => $last !== null ? (string)$last['author_name'] : '',
            'last_post_at' => $last !== null ? (int)$last['created_at'] : time(),
        ], ['id' => $topicId]);
    }

    /**
     * @param list<array<string, mixed>> $boards
     * @return list<array<string, mixed>>
     */
    private function attachLastPostMeta(array $boards): array
    {
        $fp = $this->db->table('forum_posts');
        $ft = $this->db->table('forum_topics');
        $u = $this->db->table('users');

        foreach ($boards as &$b) {
            $lastId = (int)($b['last_post_id'] ?? 0);
            if ($lastId > 0) {
                $b['last_post'] = $this->db->fetchOne(
                    "SELECT fp.id, fp.topic_id, fp.author_id, fp.author_name, fp.created_at,
                            ft.title AS topic_title, u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
                     FROM {$fp} fp
                     INNER JOIN {$ft} ft ON ft.id = fp.topic_id
                     LEFT JOIN {$u} u ON u.id = fp.author_id
                     WHERE fp.id = ? LIMIT 1",
                    [$lastId]
                );
            } else {
                $b['last_post'] = null;
            }
        }
        unset($b);
        return $boards;
    }
}
