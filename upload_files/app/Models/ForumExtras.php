<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Bbcode;

/**
 * Erweiterte Foren- & Smilie-Funktionen: Ankündigungen, Favoriten/Abos, Erledigt-Status, Gelesen-Tracking, Bedankomat, Top-Poster & ACP-Smilies.
 */
final class ForumExtras
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    // --- Foren-Ankündigungen / Foren-Infos ---

    /** @return list<array<string, mixed>> */
    public function listActiveNotices(int $boardId = 0): array
    {
        $n = $this->db->table('forum_notices');
        $now = time();
        if ($boardId > 0) {
            return $this->db->fetchAll(
                "SELECT * FROM {$n}
                 WHERE is_active = 1 AND (board_id = 0 OR board_id = ?)
                   AND (starts_at = 0 OR starts_at <= ?)
                   AND (ends_at = 0 OR ends_at >= ?)
                 ORDER BY board_id DESC, id ASC",
                [$boardId, $now, $now]
            );
        }
        return $this->db->fetchAll(
            "SELECT * FROM {$n}
             WHERE is_active = 1 AND board_id = 0 AND show_on_index = 1
               AND (starts_at = 0 OR starts_at <= ?)
               AND (ends_at = 0 OR ends_at >= ?)
             ORDER BY id ASC",
            [$now, $now]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listAllNotices(): array
    {
        $n = $this->db->table('forum_notices');
        $b = $this->db->table('forum_boards');
        return $this->db->fetchAll(
            "SELECT n.*, b.title AS board_title
             FROM {$n} n
             LEFT JOIN {$b} b ON b.id = n.board_id
             ORDER BY n.is_active DESC, n.id DESC"
        );
    }

    public function createNotice(
        string $title,
        string $body,
        int $boardId = 0,
        string $styleType = 'info',
        int $startsAt = 0,
        int $endsAt = 0,
        string $targetUrl = '',
        bool $showOnIndex = true
    ): int {
        $cleanTitle = trim($title);
        $cleanBody = trim($body);
        $cleanUrl = Security::sanitizeUrl(trim($targetUrl), true);
        if ($cleanTitle === '' || ($cleanBody === '' && $cleanUrl === '')) {
            throw new InvalidArgumentException('Bitte Titel und Text oder Ziel-URL der Foren-Ankündigung angeben.');
        }
        if (!in_array($styleType, ['info', 'success', 'warning', 'danger'], true)) {
            $styleType = 'info';
        }
        return $this->db->insert('forum_notices', [
            'board_id' => max(0, $boardId),
            'title' => mb_substr($cleanTitle, 0, 160),
            'body' => $cleanBody,
            'target_url' => mb_substr($cleanUrl, 0, 255),
            'show_on_index' => $showOnIndex ? 1 : 0,
            'style_type' => $styleType,
            'is_active' => 1,
            'starts_at' => max(0, $startsAt),
            'ends_at' => max(0, $endsAt),
            'created_at' => time(),
        ]);
    }

    /** @return array<string, mixed>|null */
    public function findNotice(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('forum_notices') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public function updateNotice(
        int $id,
        string $title,
        string $body,
        int $boardId = 0,
        string $styleType = 'info',
        int $startsAt = 0,
        int $endsAt = 0,
        bool $isActive = true,
        ?string $targetUrl = null,
        ?bool $showOnIndex = null
    ): bool {
        $existing = $this->findNotice($id);
        if ($existing === null) {
            return false;
        }
        $cleanTitle = trim($title);
        $cleanBody = trim($body);
        $cleanUrl = $targetUrl !== null
            ? Security::sanitizeUrl(trim($targetUrl), true)
            : (string)($existing['target_url'] ?? '');
        if ($cleanTitle === '' || ($cleanBody === '' && $cleanUrl === '')) {
            throw new InvalidArgumentException('Bitte Titel und Text oder Ziel-URL der Foren-Ankündigung angeben.');
        }
        if (!in_array($styleType, ['info', 'success', 'warning', 'danger'], true)) {
            $styleType = 'info';
        }
        $this->db->update('forum_notices', [
            'board_id' => max(0, $boardId),
            'title' => mb_substr($cleanTitle, 0, 160),
            'body' => $cleanBody,
            'target_url' => mb_substr($cleanUrl, 0, 255),
            'show_on_index' => $showOnIndex !== null ? ($showOnIndex ? 1 : 0) : (int)($existing['show_on_index'] ?? 1),
            'style_type' => $styleType,
            'is_active' => $isActive ? 1 : 0,
            'starts_at' => max(0, $startsAt),
            'ends_at' => max(0, $endsAt),
        ], ['id' => $id]);
        return true;
    }

    public function toggleNotice(int $id): bool
    {
        $row = $this->db->fetchOne('SELECT is_active FROM ' . $this->db->table('forum_notices') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            return false;
        }
        return $this->db->update('forum_notices', ['is_active' => empty($row['is_active']) ? 1 : 0], ['id' => $id]) > 0;
    }

    public function deleteNotice(int $id): bool
    {
        return $this->db->delete('forum_notices', ['id' => $id]) > 0;
    }

    // --- Themen-Favoriten & Abonnements ---

    public function isFavorite(int $userId, int $topicId): bool
    {
        if ($userId <= 0 || $topicId <= 0) {
            return false;
        }
        return $this->db->fetchValue(
            'SELECT 1 FROM ' . $this->db->table('forum_favorites') . ' WHERE user_id = ? AND topic_id = ? LIMIT 1',
            [$userId, $topicId]
        ) !== null;
    }

    /**
     * Schaltet Favorit/Abo um. Gibt true zurück, wenn das Thema jetzt abonniert ist.
     */
    public function toggleFavorite(int $userId, int $topicId, bool $notifyReply = true): bool
    {
        if ($userId <= 0 || $topicId <= 0) {
            return false;
        }
        if ($this->isFavorite($userId, $topicId)) {
            $this->db->delete('forum_favorites', ['user_id' => $userId, 'topic_id' => $topicId]);
            return false;
        }
        $this->db->insert('forum_favorites', [
            'user_id' => $userId,
            'topic_id' => $topicId,
            'notify_reply' => $notifyReply ? 1 : 0,
            'created_at' => time(),
        ]);
        return true;
    }

    /**
     * Schaltet die Antwort-Benachrichtigung eines Favoriten um. Gibt den neuen Status zurück (null falls kein Favorit).
     */
    public function toggleFavoriteNotify(int $userId, int $topicId): ?bool
    {
        if ($userId <= 0 || $topicId <= 0) {
            return null;
        }
        $row = $this->db->fetchOne(
            'SELECT id, notify_reply FROM ' . $this->db->table('forum_favorites') . ' WHERE user_id = ? AND topic_id = ? LIMIT 1',
            [$userId, $topicId]
        );
        if ($row === null) {
            return null;
        }
        $next = empty($row['notify_reply']) ? 1 : 0;
        $this->db->update('forum_favorites', ['notify_reply' => $next], ['id' => (int)$row['id']]);
        return $next === 1;
    }

    /** @return list<array<string, mixed>> */
    public function listFavorites(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $f = $this->db->table('forum_favorites');
        $t = $this->db->table('forum_topics');
        $b = $this->db->table('forum_boards');
        $r = $this->db->table('forum_reads');
        $u = $this->db->table('users');

        return $this->db->fetchAll(
            "SELECT f.id AS fav_id, f.notify_reply, f.created_at AS fav_created_at,
                    t.id AS topic_id, t.title, t.icon, t.replies_count, t.views_count, t.is_solved, t.is_locked, t.is_pinned,
                    t.author_id, t.author_name, t.last_post_id, t.last_post_at, t.last_post_author_id, t.last_post_author_name,
                    b.id AS board_id, b.parent_id AS board_parent_id, b.title AS board_title, b.min_role_read,
                    COALESCE(r.last_read_at, 0) AS last_read_at,
                    ua.role_slug AS author_role_slug, ua.is_main_admin AS author_is_main_admin,
                    ul.role_slug AS last_role_slug, ul.is_main_admin AS last_is_main_admin
             FROM {$f} f
             INNER JOIN {$t} t ON t.id = f.topic_id
             INNER JOIN {$b} b ON b.id = t.board_id
             LEFT JOIN {$r} r ON r.user_id = f.user_id AND r.topic_id = t.id
             LEFT JOIN {$u} ua ON ua.id = t.author_id
             LEFT JOIN {$u} ul ON ul.id = t.last_post_author_id
             WHERE f.user_id = ?
             ORDER BY t.last_post_at DESC, t.id DESC",
            [$userId]
        );
    }

    public function notifySubscribers(int $topicId, int $authorId, string $authorName, string $topicTitle, PrivateMessage $pm): int
    {
        if ($topicId <= 0 || $authorId <= 0) {
            return 0;
        }
        $f = $this->db->table('forum_favorites');
        $subs = $this->db->fetchAll(
            "SELECT user_id FROM {$f} WHERE topic_id = ? AND notify_reply = 1 AND user_id != ?",
            [$topicId, $authorId]
        );
        $sent = 0;
        foreach ($subs as $s) {
            $rid = (int)$s['user_id'];
            if ($rid > 0) {
                try {
                    $pm->send(
                        $authorId,
                        $rid,
                        'Neue Antwort im abonnierten Thema: ' . mb_substr($topicTitle, 0, 90),
                        '[b]' . $authorName . '[/b] hat auf dein abonniertes Thema [b]' . $topicTitle . "[/b] geantwortet.\n\n[url=index.php?route=forum-topic&id={$topicId}]Direkt zum Thema[/url]"
                    );
                    $sent++;
                } catch (\Throwable) {
                    // Einzelner PN-Fehler blockiert Antwort nicht
                }
            }
        }
        return $sent;
    }

    // --- „Erledigt“-Status ---

    public function toggleSolved(int $topicId): bool
    {
        $row = $this->db->fetchOne('SELECT is_solved FROM ' . $this->db->table('forum_topics') . ' WHERE id = ? LIMIT 1', [$topicId]);
        if ($row === null) {
            return false;
        }
        $next = empty($row['is_solved']) ? 1 : 0;
        $this->db->update('forum_topics', ['is_solved' => $next], ['id' => $topicId]);
        return $next === 1;
    }

    // --- Gelesen-/Ungelesen-Tracking ---

    public function markTopicRead(int $userId, int $topicId, ?int $ts = null): void
    {
        if ($userId <= 0 || $topicId <= 0) {
            return;
        }
        $now = $ts ?? time();
        $r = $this->db->table('forum_reads');
        $existing = $this->db->fetchOne("SELECT id FROM {$r} WHERE user_id = ? AND topic_id = ? LIMIT 1", [$userId, $topicId]);
        if ($existing !== null) {
            $this->db->update('forum_reads', ['last_read_at' => $now], ['id' => (int)$existing['id']]);
        } else {
            $this->db->insert('forum_reads', [
                'user_id' => $userId,
                'topic_id' => $topicId,
                'last_read_at' => $now,
            ]);
        }
    }

    public function markAllRead(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $now = time();
        $t = $this->db->table('forum_topics');
        $r = $this->db->table('forum_reads');
        $driver = strtolower((string)$this->db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$t}") ?? 0);
        if ($total === 0) {
            return 0;
        }
        if ($driver === 'mysql') {
            $this->db->execute(
                "INSERT INTO {$r} (user_id, topic_id, last_read_at)
                 SELECT ?, id, ? FROM {$t}
                 ON DUPLICATE KEY UPDATE last_read_at = VALUES(last_read_at)",
                [$userId, $now]
            );
            return $total;
        }
        $topics = $this->db->fetchAll("SELECT id FROM {$t}");
        foreach ($topics as $row) {
            $this->markTopicRead($userId, (int)$row['id'], $now);
        }
        return count($topics);
    }

    /**
     * @param list<int> $topicIds
     * @return array<int, int> Map topic_id => last_read_at
     */
    public function getReadTimestamps(int $userId, array $topicIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $topicIds), static fn(int $v): bool => $v > 0)));
        if ($userId <= 0 || $ids === []) {
            return [];
        }
        $ph = Database::placeholders(count($ids));
        $rows = $this->db->fetchAll(
            'SELECT topic_id, last_read_at FROM ' . $this->db->table('forum_reads') . " WHERE user_id = ? AND topic_id IN ({$ph})",
            array_merge([$userId], $ids)
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['topic_id']] = (int)$r['last_read_at'];
        }
        return $out;
    }

    // --- Bedankomat ---

    /**
     * Schaltet ein „Danke“ für einen Beitrag um. Gibt true zurück, wenn der Nutzer sich jetzt bedankt hat.
     */
    public function toggleThanks(int $postId, int $userId): bool
    {
        if ($postId <= 0 || $userId <= 0) {
            return false;
        }
        $post = $this->db->fetchOne('SELECT author_id FROM ' . $this->db->table('forum_posts') . ' WHERE id = ? LIMIT 1', [$postId]);
        if ($post === null || (int)$post['author_id'] === $userId) {
            return false;
        }

        $t = $this->db->table('forum_thanks');
        $exists = $this->db->fetchOne("SELECT id FROM {$t} WHERE post_id = ? AND user_id = ? LIMIT 1", [$postId, $userId]);
        if ($exists !== null) {
            $this->db->delete('forum_thanks', ['id' => (int)$exists['id']]);
            return false;
        }
        $this->db->insert('forum_thanks', [
            'post_id' => $postId,
            'user_id' => $userId,
            'created_at' => time(),
        ]);
        return true;
    }

    /**
     * @param list<int> $postIds
     * @return array<int, list<array<string, mixed>>> Map post_id => Liste der Dankenden
     */
    public function getThanksForPosts(array $postIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $postIds), static fn(int $v): bool => $v > 0)));
        if ($ids === []) {
            return [];
        }
        $t = $this->db->table('forum_thanks');
        $u = $this->db->table('users');
        $ph = Database::placeholders(count($ids));
        $rows = $this->db->fetchAll(
            "SELECT th.post_id, th.user_id, u.username, u.role_slug, u.is_main_admin
             FROM {$t} th
             INNER JOIN {$u} u ON u.id = th.user_id
             WHERE th.post_id IN ({$ph})
             ORDER BY th.created_at ASC, th.id ASC",
            $ids
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['post_id']][] = $r;
        }
        return $out;
    }

    // --- Top-Poster-Rangliste ---

    public function countTopPosters(): int
    {
        $p = $this->db->table('forum_posts');
        $u = $this->db->table('users');
        return (int)($this->db->fetchValue(
            "SELECT COUNT(*) FROM (
                SELECT u.id
                FROM {$u} u
                LEFT JOIN {$p} p ON p.author_id = u.id
                WHERE u.status = 1
                GROUP BY u.id, u.forum_posts_offset
                HAVING (COUNT(p.id) + COALESCE(u.forum_posts_offset, 0)) > 0
            ) sub"
        ) ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function topPosters(Forum $forum, int $limit = 30, int $offset = 0): array
    {
        $p = $this->db->table('forum_posts');
        $u = $this->db->table('users');
        $t = $this->db->table('forum_topics');
        $r = $this->db->table('roles');
        $lim = max(1, min(100, $limit));
        $off = max(0, $offset);

        $rows = $this->db->fetchAll(
            "SELECT u.id, u.username, u.role_slug, u.is_main_admin, u.avatar_path,
                    COALESCE(r.label, u.role_slug) AS role_label,
                    (COUNT(p.id) + COALESCE(u.forum_posts_offset, 0)) AS posts_count,
                    (SELECT COUNT(*) FROM {$t} ft WHERE ft.author_id = u.id) AS topics_count
             FROM {$u} u
             LEFT JOIN {$p} p ON p.author_id = u.id
             LEFT JOIN {$r} r ON r.slug = u.role_slug
             WHERE u.status = 1
             GROUP BY u.id, u.username, u.role_slug, u.is_main_admin, u.avatar_path, u.forum_posts_offset, r.label
             HAVING (COUNT(p.id) + COALESCE(u.forum_posts_offset, 0)) > 0
             ORDER BY posts_count DESC, u.username ASC
             LIMIT {$lim} OFFSET {$off}"
        );

        foreach ($rows as &$row) {
            $cnt = max(0, (int)$row['posts_count']);
            $row['posts_count'] = $cnt;
            $row['rank'] = $forum->rankForPostCount($cnt);
            if (!empty($row['is_main_admin'])) {
                $row['role_label'] = 'Hauptadministrator';
            }
        }
        unset($row);
        return $rows;
    }

    // --- ACP-Smilie-Verwaltung ---

    /** @var list<array<string, mixed>>|null */
    private ?array $activeSmiliesCache = null;

    /** @return list<array<string, mixed>> */
    public function listSmilies(bool $onlyActive = false): array
    {
        if ($onlyActive) {
            if ($this->activeSmiliesCache !== null) {
                return $this->activeSmiliesCache;
            }
            $isSqlite = strtolower((string)$this->db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME)) === 'sqlite';
            $cacheFile = (!$isSqlite && defined('MNC_STORAGE')) ? (MNC_STORAGE . '/cache/smilies_active.json') : '';
            $pfx = $this->db->prefix();
            if ($cacheFile !== '' && is_file($cacheFile)) {
                $raw = @file_get_contents($cacheFile);
                if (is_string($raw) && $raw !== '') {
                    $dec = json_decode($raw, true);
                    if (is_array($dec) && ($dec['prefix'] ?? '') === $pfx && (time() - (int)($dec['ts'] ?? 0)) < 300 && is_array($dec['rows'] ?? null)) {
                        $this->activeSmiliesCache = $dec['rows'];
                        return $this->activeSmiliesCache;
                    }
                }
            }
            $s = $this->db->table('smilies');
            $rows = $this->db->fetchAll("SELECT * FROM {$s} WHERE is_active = 1 ORDER BY sorting ASC, id ASC");
            $this->activeSmiliesCache = $rows;
            if ($cacheFile !== '') {
                $dir = dirname($cacheFile);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0750, true);
                }
                @file_put_contents($cacheFile, (string)json_encode(['prefix' => $pfx, 'ts' => time(), 'rows' => $rows], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
            }
            return $rows;
        }
        $s = $this->db->table('smilies');
        return $this->db->fetchAll("SELECT * FROM {$s} ORDER BY sorting ASC, id ASC");
    }

    public function invalidateSmiliesCache(): void
    {
        $this->activeSmiliesCache = null;
        if (defined('MNC_STORAGE')) {
            $cacheFile = MNC_STORAGE . '/cache/smilies_active.json';
            if (is_file($cacheFile)) {
                @unlink($cacheFile);
            }
        }
    }

    public function seedDefaultSmilies(): int
    {
        $count = (int)($this->db->fetchValue('SELECT COUNT(*) FROM ' . $this->db->table('smilies')) ?? 0);
        if ($count > 0) {
            return 0;
        }
        $i = 10;
        $inserted = 0;
        foreach (Bbcode::SMILIES as $code => $symbol) {
            $this->db->insert('smilies', [
                'code' => $code,
                'symbol' => $symbol,
                'label' => trim($code, ':'),
                'image_path' => '',
                'sorting' => $i,
                'is_active' => 1,
            ]);
            $i += 10;
            $inserted++;
        }
        $this->invalidateSmiliesCache();
        return $inserted;
    }

    public function createSmiley(string $code, string $symbol, string $label = '', string $imagePath = '', int $sorting = 100): int
    {
        $cleanCode = trim($code);
        $cleanSymbol = trim($symbol);
        $cleanImg = $imagePath !== '' ? Security::sanitizeUrl($imagePath, true) : '';

        if ($cleanCode === '' || mb_strlen($cleanCode) > 32 || preg_match('/\s/', $cleanCode)) {
            throw new InvalidArgumentException('Smilie-Code darf keine Leerzeichen enthalten (1–32 Zeichen, z. B. :rocket:).');
        }
        if ($cleanSymbol === '' && $cleanImg === '') {
            throw new InvalidArgumentException('Bitte entweder ein Emoji/Symbol oder einen lokalen Bildpfad angeben.');
        }

        $exists = $this->db->fetchValue('SELECT id FROM ' . $this->db->table('smilies') . ' WHERE code = ? LIMIT 1', [$cleanCode]);
        if ($exists !== null) {
            throw new InvalidArgumentException('Dieser Smilie-Code existiert bereits.');
        }

        $newId = $this->db->insert('smilies', [
            'code' => $cleanCode,
            'symbol' => mb_substr($cleanSymbol, 0, 16),
            'label' => mb_substr(trim($label !== '' ? $label : trim($cleanCode, ':')), 0, 64),
            'image_path' => mb_substr($cleanImg, 0, 255),
            'sorting' => $sorting,
            'is_active' => 1,
        ]);
        $this->invalidateSmiliesCache();
        return $newId;
    }

    /** @return array<string, mixed>|null */
    public function findSmiley(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('smilies') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public function updateSmiley(int $id, string $code, string $symbol, string $label = '', string $imagePath = '', int $sorting = 100): bool
    {
        if ($this->findSmiley($id) === null) {
            return false;
        }
        $cleanCode = trim($code);
        $cleanSymbol = trim($symbol);
        $cleanImg = $imagePath !== '' ? Security::sanitizeUrl($imagePath, true) : '';

        if ($cleanCode === '' || mb_strlen($cleanCode) > 32 || preg_match('/\s/', $cleanCode)) {
            throw new InvalidArgumentException('Smilie-Code darf keine Leerzeichen enthalten (1–32 Zeichen).');
        }
        if ($cleanSymbol === '' && $cleanImg === '') {
            throw new InvalidArgumentException('Bitte entweder ein Emoji/Symbol oder ein Bild angeben.');
        }

        $exists = $this->db->fetchValue('SELECT id FROM ' . $this->db->table('smilies') . ' WHERE code = ? AND id != ? LIMIT 1', [$cleanCode, $id]);
        if ($exists !== null) {
            throw new InvalidArgumentException('Dieser Smilie-Code existiert bereits.');
        }

        $this->db->update('smilies', [
            'code' => $cleanCode,
            'symbol' => mb_substr($cleanSymbol, 0, 16),
            'label' => mb_substr(trim($label !== '' ? $label : trim($cleanCode, ':')), 0, 64),
            'image_path' => mb_substr($cleanImg, 0, 255),
            'sorting' => $sorting,
        ], ['id' => $id]);
        $this->invalidateSmiliesCache();
        return true;
    }

    public function deleteSmiley(int $id): bool
    {
        $ok = $this->db->delete('smilies', ['id' => $id]) > 0;
        if ($ok) {
            $this->invalidateSmiliesCache();
        }
        return $ok;
    }

    /**
     * Liefert die Smilie-Map (code => HTML/Emoji) für Bbcode::setCustomSmilies().
     *
     * @return array<string, string>
     */
    public function exportForBbcode(): array
    {
        $rows = $this->listSmilies(true);
        if ($rows === []) {
            return [];
        }
        $map = [];
        foreach ($rows as $r) {
            $code = (string)$r['code'];
            $img = trim((string)$r['image_path']);
            if ($img !== '') {
                $alt = Security::escape((string)($r['label'] ?: $code));
                $map[$code] = '<img class="mnc-smilie-img" src="' . Security::escape($img) . '" alt="' . $alt . '" title="' . $alt . '">';
            } else {
                $map[$code] = (string)$r['symbol'];
            }
        }
        return $map;
    }

    /**
     * Liefert aktive Datenbank-Smilies strukturiert für den BBCode-Editor (Direkt vs. Mehr/Pop-Up).
     *
     * @param list<int> $popupIds
     * @return array{primary: list<array{code: string, title: string, img: string, glyph: string}>, extra: list<array{code: string, title: string, img: string, glyph: string}>}|null
     */
    public function exportForEditor(array $popupIds = []): ?array
    {
        $rows = $this->listSmilies(true);
        if ($rows === []) {
            return null;
        }
        $popupSet = array_flip(array_map('intval', $popupIds));
        $primary = [];
        $extra = [];
        foreach ($rows as $r) {
            $item = [
                'code' => (string)$r['code'],
                'title' => (string)($r['label'] ?: $r['code']),
                'img' => trim((string)($r['image_path'] ?? '')),
                'glyph' => (string)($r['symbol'] ?? ''),
            ];
            if (isset($popupSet[(int)$r['id']])) {
                $extra[] = $item;
            } else {
                $primary[] = $item;
            }
        }
        if ($primary === [] && $extra !== []) {
            $primary = array_splice($extra, 0, 15);
        } elseif ($extra === [] && count($primary) > 24) {
            $extra = array_splice($primary, 20);
        }
        return ['primary' => $primary, 'extra' => $extra];
    }
}
