<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ForumFusionSplit;

use InvalidArgumentException;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Database;
use MyNextCMS\Models\Forum;
use PDO;
use Throwable;

/**
 * Clean-Room Service für Forum Fusion-Split (Themen zusammenführen & Themen teilen).
 *
 * Arbeitet 100 % transaktional auf den regulären MyNextCMS-Forentabellen (0 Core-Patches),
 * erhält sämtliche Dateianhänge (`attachments`) und Bedankomat-Einträge (`forum_thanks`)
 * über ihre stabile `post_id` und protokolliert jede Aktion in `mnc_plug_forum_fs_log`.
 */
final class FusionSplitService
{
    public const string LOG_TABLE = 'plug_forum_fs_log';

    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_forum_fusion_split')) {
            return;
        }
        $tbl = $db->table(self::LOG_TABLE);
        $isSqlite = strtolower((string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'sqlite';

        if ($isSqlite) {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$tbl} (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action_type TEXT NOT NULL DEFAULT 'fusion',
                moderator_id INTEGER NOT NULL DEFAULT 0,
                moderator_name TEXT NOT NULL DEFAULT '',
                source_topic_id INTEGER NOT NULL DEFAULT 0,
                source_topic_title TEXT NOT NULL DEFAULT '',
                source_board_id INTEGER NOT NULL DEFAULT 0,
                target_topic_id INTEGER NOT NULL DEFAULT 0,
                target_topic_title TEXT NOT NULL DEFAULT '',
                target_board_id INTEGER NOT NULL DEFAULT 0,
                moved_posts INTEGER NOT NULL DEFAULT 0,
                details_json TEXT NULL,
                created_at INTEGER NOT NULL DEFAULT 0
            )");
        } else {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$tbl} (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `action_type` VARCHAR(16) NOT NULL DEFAULT 'fusion',
                `moderator_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `moderator_name` VARCHAR(64) NOT NULL DEFAULT '',
                `source_topic_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `source_topic_title` VARCHAR(200) NOT NULL DEFAULT '',
                `source_board_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `target_topic_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `target_topic_title` VARCHAR(200) NOT NULL DEFAULT '',
                `target_board_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `moved_posts` INT UNSIGNED NOT NULL DEFAULT 0,
                `details_json` TEXT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_action_time` (`action_type`, `created_at`),
                KEY `idx_mod` (`moderator_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        $db->markSchemaChecked('plug_forum_fusion_split');
    }

    /**
     * Berechnet Beitragsanzahl, Start- & Letzten-Beitrag eines Themas exakt neu.
     */
    public static function recountTopic(Database $db, int $topicId): void
    {
        if ($topicId <= 0) {
            return;
        }
        $fp = $db->table('forum_posts');
        $totalPosts = (int)($db->fetchValue("SELECT COUNT(*) FROM {$fp} WHERE topic_id = ?", [$topicId]) ?? 0);
        if ($totalPosts <= 0) {
            return;
        }

        $first = $db->fetchOne(
            "SELECT id, author_id, author_name, created_at FROM {$fp} WHERE topic_id = ? ORDER BY created_at ASC, id ASC LIMIT 1",
            [$topicId]
        );
        $last = $db->fetchOne(
            "SELECT id, author_id, author_name, created_at FROM {$fp} WHERE topic_id = ? ORDER BY created_at DESC, id DESC LIMIT 1",
            [$topicId]
        );

        $update = [
            'replies_count' => max(0, $totalPosts - 1),
            'last_post_id' => $last !== null ? (int)$last['id'] : 0,
            'last_post_author_id' => $last !== null ? (int)$last['author_id'] : 0,
            'last_post_author_name' => $last !== null ? (string)$last['author_name'] : '',
            'last_post_at' => $last !== null ? (int)$last['created_at'] : time(),
        ];
        if ($first !== null) {
            $update['author_id'] = (int)$first['author_id'];
            $update['author_name'] = (string)$first['author_name'];
            $update['created_at'] = (int)$first['created_at'];
        }
        $db->update('forum_topics', $update, ['id' => $topicId]);
    }

    /**
     * Führt ein Quell-Thema komplett mit einem Ziel-Thema zusammen (Fusion).
     *
     * @param array<string, mixed> $options
     * @return array{ok: bool, moved_posts: int, target_topic_id: int, target_title: string, source_deleted: bool}
     */
    public static function fuseTopics(
        App $app,
        int $sourceTopicId,
        int $targetTopicId,
        int $moderatorId,
        string $moderatorName,
        array $options = []
    ): array {
        $db = $app->db();
        $forum = $app->forum();
        self::ensureSchema($db);

        if ($sourceTopicId <= 0 || $targetTopicId <= 0) {
            throw new InvalidArgumentException('Bitte wählen Sie ein gültiges Quell- und Ziel-Thema aus.');
        }
        if ($sourceTopicId === $targetTopicId) {
            throw new InvalidArgumentException('Quell-Thema und Ziel-Thema dürfen nicht identisch sein.');
        }

        $source = $forum->findTopic($sourceTopicId);
        $target = $forum->findTopic($targetTopicId);
        if ($source === null) {
            throw new InvalidArgumentException('Das Quell-Thema wurde nicht gefunden.');
        }
        if ($target === null) {
            throw new InvalidArgumentException('Das Ziel-Thema wurde nicht gefunden.');
        }

        $sourceBoardId = (int)$source['board_id'];
        $targetBoardId = (int)$target['board_id'];
        $sourceTitle = (string)$source['title'];
        $newTitle = trim((string)($options['new_title'] ?? ''));
        $finalTitle = ($newTitle !== '' && mb_strlen($newTitle) <= 200) ? $newTitle : (string)$target['title'];
        $mergeViews = !array_key_exists('merge_views', $options) || !empty($options['merge_views']);
        $addNotice = !empty($options['add_notice']);
        $noticeText = trim((string)($options['notice_text'] ?? ''));
        $leaveRedirect = !empty($options['leave_redirect']);

        $fp = $db->table('forum_posts');
        $movedCount = (int)($db->fetchValue("SELECT COUNT(*) FROM {$fp} WHERE topic_id = ?", [$sourceTopicId]) ?? 0);
        if ($movedCount <= 0) {
            throw new InvalidArgumentException('Das Quell-Thema enthält keine Beiträge zum Zusammenführen.');
        }

        $pdo = $db->pdo();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            // 1. Alle Beiträge aus Quelle in Ziel-Thema verschieben
            $db->execute(
                "UPDATE {$fp} SET topic_id = ?, board_id = ? WHERE topic_id = ?",
                [$targetTopicId, $targetBoardId, $sourceTopicId]
            );

            // 2. Ziel-Thema Titel & optional Aufrufe aktualisieren
            $targetUpd = ['title' => $finalTitle];
            if ($mergeViews) {
                $targetUpd['views_count'] = max(0, (int)($target['views_count'] ?? 0) + (int)($source['views_count'] ?? 0));
            }
            $db->update('forum_topics', $targetUpd, ['id' => $targetTopicId]);

            // 3. Umfrage übernehmen, falls Ziel noch keine besitzt
            $pollsTbl = $db->table('forum_polls');
            $srcPollId = (int)($db->fetchValue("SELECT id FROM {$pollsTbl} WHERE topic_id = ? LIMIT 1", [$sourceTopicId]) ?? 0);
            $tgtPollId = (int)($db->fetchValue("SELECT id FROM {$pollsTbl} WHERE topic_id = ? LIMIT 1", [$targetTopicId]) ?? 0);
            if ($srcPollId > 0 && $tgtPollId === 0) {
                $db->update('forum_polls', ['topic_id' => $targetTopicId], ['id' => $srcPollId]);
            } elseif ($srcPollId > 0) {
                $db->delete('forum_poll_votes', ['poll_id' => $srcPollId]);
                $db->delete('forum_poll_options', ['poll_id' => $srcPollId]);
                $db->delete('forum_polls', ['id' => $srcPollId]);
            }

            // 4. Favoriten/Abos & Gelesen-Markierungen sauber zusammenführen (ohne Duplikate)
            self::mergeTopicUserTable($db, 'forum_favorites', $sourceTopicId, $targetTopicId);
            self::mergeTopicUserTable($db, 'forum_reads', $sourceTopicId, $targetTopicId);

            // 5. Optionalen Moderations-Hinweisbeitrag im Ziel-Thema anhängen
            if ($addNotice) {
                $body = $noticeText !== ''
                    ? $noticeText
                    : "Moderations-Hinweis: Das Thema [b]{$sourceTitle}[/b] ({$movedCount} Beiträge) wurde von [b]{$moderatorName}[/b] mit diesem Thema zusammengeführt.";
                $db->insert('forum_posts', [
                    'topic_id' => $targetTopicId,
                    'board_id' => $targetBoardId,
                    'author_id' => $moderatorId,
                    'author_name' => mb_substr($moderatorName, 0, 64),
                    'ip_hash' => '',
                    'icon' => 'post-lifebuoy',
                    'body' => mb_substr($body, 0, 20000),
                    'edited_by' => 0,
                    'edited_at' => 0,
                    'edit_reason' => '',
                    'edit_count' => 0,
                    'created_at' => time(),
                ]);
            }

            // 6. Quell-Thema entweder löschen oder als geschlossenen Verweis-Thread stehen lassen
            $sourceDeleted = false;
            if ($leaveRedirect) {
                $redirBody = "Dieses Thema wurde von [b]{$moderatorName}[/b] mit einem anderen Thema zusammengeführt.\n\n"
                    . "Weiter zur Diskussion: [url=index.php?route=forum-topic&id={$targetTopicId}]{$finalTitle}[/url]";
                $db->insert('forum_posts', [
                    'topic_id' => $sourceTopicId,
                    'board_id' => $sourceBoardId,
                    'author_id' => $moderatorId,
                    'author_name' => mb_substr($moderatorName, 0, 64),
                    'ip_hash' => '',
                    'icon' => 'post-lifebuoy',
                    'body' => $redirBody,
                    'edited_by' => 0,
                    'edited_at' => 0,
                    'edit_reason' => '',
                    'edit_count' => 0,
                    'created_at' => time(),
                ]);
                $db->update('forum_topics', [
                    'title' => mb_substr('[Zusammengeführt] ' . $sourceTitle, 0, 200),
                    'is_locked' => 1,
                    'is_pinned' => 0,
                ], ['id' => $sourceTopicId]);
                self::recountTopic($db, $sourceTopicId);
            } else {
                $db->delete('forum_topics', ['id' => $sourceTopicId]);
                $sourceDeleted = true;
            }

            // 7. Ziel-Thema & beteiligte Boards neu berechnen
            self::recountTopic($db, $targetTopicId);
            $forum->recountBoard($targetBoardId);
            if ($sourceBoardId !== $targetBoardId) {
                $forum->recountBoard($sourceBoardId);
            }

            // 8. Protokollieren
            $db->insert(self::LOG_TABLE, [
                'action_type' => 'fusion',
                'moderator_id' => $moderatorId,
                'moderator_name' => mb_substr($moderatorName, 0, 64),
                'source_topic_id' => $sourceTopicId,
                'source_topic_title' => mb_substr($sourceTitle, 0, 200),
                'source_board_id' => $sourceBoardId,
                'target_topic_id' => $targetTopicId,
                'target_topic_title' => mb_substr($finalTitle, 0, 200),
                'target_board_id' => $targetBoardId,
                'moved_posts' => $movedCount,
                'details_json' => json_encode([
                    'merge_views' => $mergeViews,
                    'add_notice' => $addNotice,
                    'leave_redirect' => $leaveRedirect,
                ], JSON_UNESCAPED_UNICODE) ?: null,
                'created_at' => time(),
            ]);

            if ($startedTx) {
                $pdo->commit();
            }
        } catch (Throwable $ex) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }

        $app->auth()->audit($moderatorId, 'forum.topic_fused', [
            'source_topic_id' => $sourceTopicId,
            'target_topic_id' => $targetTopicId,
            'moved_posts' => $movedCount,
            'source_deleted' => $sourceDeleted,
        ]);

        return [
            'ok' => true,
            'moved_posts' => $movedCount,
            'target_topic_id' => $targetTopicId,
            'target_title' => $finalTitle,
            'source_deleted' => $sourceDeleted,
        ];
    }

    /**
     * Teilt ausgewählte Beiträge (oder alle ab einem Start-Beitrag) aus einem Thema in ein neues Thema ab (Split).
     *
     * @param list<int> $postIds
     * @param array<string, mixed> $options
     * @return array{ok: bool, moved_posts: int, new_topic_id: int, new_title: string, target_board_id: int}
     */
    public static function splitTopic(
        App $app,
        int $sourceTopicId,
        array $postIds,
        string $newTitle,
        int $targetBoardId,
        int $moderatorId,
        string $moderatorName,
        array $options = []
    ): array {
        $db = $app->db();
        $forum = $app->forum();
        self::ensureSchema($db);

        $source = $forum->findTopic($sourceTopicId);
        if ($source === null) {
            throw new InvalidArgumentException('Das Quell-Thema wurde nicht gefunden.');
        }

        $targetBoard = $forum->findBoard($targetBoardId);
        if ($targetBoard === null || !empty($targetBoard['is_category'])) {
            throw new InvalidArgumentException('Bitte wählen Sie ein gültiges Ziel-Forum aus.');
        }

        $cleanTitle = trim($newTitle);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 200) {
            throw new InvalidArgumentException('Der neue Thementitel muss 1–200 Zeichen lang sein.');
        }

        $fp = $db->table('forum_posts');
        $allPosts = $db->fetchAll(
            "SELECT id, author_id, author_name, icon, created_at FROM {$fp} WHERE topic_id = ? ORDER BY created_at ASC, id ASC",
            [$sourceTopicId]
        );
        if (count($allPosts) < 2) {
            throw new InvalidArgumentException('Ein Thema benötigt mindestens 2 Beiträge, um geteilt zu werden.');
        }

        $splitFromId = max(0, (int)($options['split_from_post_id'] ?? 0));
        $validPostMap = [];
        foreach ($allPosts as $p) {
            $validPostMap[(int)$p['id']] = $p;
        }

        $selectedIds = [];
        if ($splitFromId > 0 && isset($validPostMap[$splitFromId])) {
            $collect = false;
            foreach ($allPosts as $p) {
                $pid = (int)$p['id'];
                if ($pid === $splitFromId) {
                    $collect = true;
                }
                if ($collect) {
                    $selectedIds[] = $pid;
                }
            }
        } else {
            $wanted = array_flip(array_map('intval', $postIds));
            foreach ($allPosts as $p) {
                $pid = (int)$p['id'];
                if (isset($wanted[$pid])) {
                    $selectedIds[] = $pid;
                }
            }
        }

        if ($selectedIds === []) {
            throw new InvalidArgumentException('Bitte wählen Sie mindestens einen Beitrag zum Abtrennen aus.');
        }
        if (count($selectedIds) >= count($allPosts)) {
            throw new InvalidArgumentException('Mindestens ein Beitrag muss im Ursprungsthema verbleiben (nutzen Sie zum vollständigen Umzug „Verschieben“).');
        }

        $sourceBoardId = (int)$source['board_id'];
        $sourceTitle = (string)$source['title'];
        $prefixId = max(0, (int)($options['prefix_id'] ?? 0));
        $isPinned = !empty($options['is_pinned']);
        $isLocked = !empty($options['is_locked']);
        $addNotice = !empty($options['add_notice']);

        $firstMoved = $validPostMap[$selectedIds[0]];
        $lastMoved = $validPostMap[$selectedIds[count($selectedIds) - 1]];
        $movedCount = count($selectedIds);

        $pdo = $db->pdo();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            // 1. Neues Ziel-Thema anlegen
            $newTopicId = $db->insert('forum_topics', [
                'board_id' => $targetBoardId,
                'prefix_id' => $prefixId,
                'title' => $cleanTitle,
                'icon' => Forum::sanitizePostIcon((string)($firstMoved['icon'] ?? '')),
                'author_id' => (int)$firstMoved['author_id'],
                'author_name' => mb_substr((string)$firstMoved['author_name'], 0, 64),
                'is_pinned' => $isPinned ? 1 : 0,
                'is_locked' => $isLocked ? 1 : 0,
                'is_solved' => 0,
                'views_count' => 0,
                'replies_count' => max(0, $movedCount - 1),
                'last_post_id' => (int)$lastMoved['id'],
                'last_post_author_id' => (int)$lastMoved['author_id'],
                'last_post_author_name' => mb_substr((string)$lastMoved['author_name'], 0, 64),
                'last_post_at' => (int)$lastMoved['created_at'],
                'created_at' => (int)$firstMoved['created_at'],
            ]);

            // 2. Ausgewählte Beiträge verschieben
            $ph = Database::placeholders(count($selectedIds));
            $db->execute(
                "UPDATE {$fp} SET topic_id = ?, board_id = ? WHERE topic_id = ? AND id IN ({$ph})",
                array_merge([$newTopicId, $targetBoardId, $sourceTopicId], $selectedIds)
            );

            // 3. Optional gegenseitige Querverweis-Notiz anlegen
            if ($addNotice) {
                $now = time();
                $db->insert('forum_posts', [
                    'topic_id' => $sourceTopicId,
                    'board_id' => $sourceBoardId,
                    'author_id' => $moderatorId,
                    'author_name' => mb_substr($moderatorName, 0, 64),
                    'ip_hash' => '',
                    'icon' => 'post-lifebuoy',
                    'body' => "Moderations-Hinweis: {$movedCount} Beiträge wurden von [b]{$moderatorName}[/b] in ein neues Thema abgetrennt:\n[url=index.php?route=forum-topic&id={$newTopicId}]{$cleanTitle}[/url]",
                    'edited_by' => 0,
                    'edited_at' => 0,
                    'edit_reason' => '',
                    'edit_count' => 0,
                    'created_at' => $now,
                ]);
                $db->insert('forum_posts', [
                    'topic_id' => $newTopicId,
                    'board_id' => $targetBoardId,
                    'author_id' => $moderatorId,
                    'author_name' => mb_substr($moderatorName, 0, 64),
                    'ip_hash' => '',
                    'icon' => 'post-lifebuoy',
                    'body' => "Moderations-Hinweis: Dieses Thema wurde von [b]{$moderatorName}[/b] aus dem Ursprungsthema abgetrennt:\n[url=index.php?route=forum-topic&id={$sourceTopicId}]{$sourceTitle}[/url]",
                    'edited_by' => 0,
                    'edited_at' => 0,
                    'edit_reason' => '',
                    'edit_count' => 0,
                    'created_at' => $now,
                ]);
            }

            // 4. Beide Themen & beteiligte Boards exakt neu berechnen
            self::recountTopic($db, $sourceTopicId);
            self::recountTopic($db, $newTopicId);
            $forum->recountBoard($sourceBoardId);
            if ($targetBoardId !== $sourceBoardId) {
                $forum->recountBoard($targetBoardId);
            }

            // 5. Protokollieren
            $db->insert(self::LOG_TABLE, [
                'action_type' => 'split',
                'moderator_id' => $moderatorId,
                'moderator_name' => mb_substr($moderatorName, 0, 64),
                'source_topic_id' => $sourceTopicId,
                'source_topic_title' => mb_substr($sourceTitle, 0, 200),
                'source_board_id' => $sourceBoardId,
                'target_topic_id' => $newTopicId,
                'target_topic_title' => mb_substr($cleanTitle, 0, 200),
                'target_board_id' => $targetBoardId,
                'moved_posts' => $movedCount,
                'details_json' => json_encode([
                    'split_from_post_id' => $splitFromId,
                    'post_ids' => $selectedIds,
                    'add_notice' => $addNotice,
                    'is_pinned' => $isPinned,
                    'is_locked' => $isLocked,
                ], JSON_UNESCAPED_UNICODE) ?: null,
                'created_at' => time(),
            ]);

            if ($startedTx) {
                $pdo->commit();
            }
        } catch (Throwable $ex) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }

        $app->auth()->audit($moderatorId, 'forum.topic_split', [
            'source_topic_id' => $sourceTopicId,
            'new_topic_id' => $newTopicId,
            'moved_posts' => $movedCount,
            'target_board_id' => $targetBoardId,
        ]);

        return [
            'ok' => true,
            'moved_posts' => $movedCount,
            'new_topic_id' => $newTopicId,
            'new_title' => $cleanTitle,
            'target_board_id' => $targetBoardId,
        ];
    }

    /**
     * Überträgt benutzerbezogene Topic-Tabellen (Favoriten / Gelesen-Status) ohne Unique-Konflikte.
     */
    private static function mergeTopicUserTable(Database $db, string $logicalTable, int $sourceTopicId, int $targetTopicId): void
    {
        try {
            $tbl = $db->table($logicalTable);
            $existing = $db->fetchAll("SELECT user_id FROM {$tbl} WHERE topic_id = ?", [$targetTopicId]);
            $hasUser = [];
            foreach ($existing as $r) {
                $hasUser[(int)$r['user_id']] = true;
            }
            $srcRows = $db->fetchAll("SELECT user_id FROM {$tbl} WHERE topic_id = ?", [$sourceTopicId]);
            foreach ($srcRows as $sr) {
                $uid = (int)$sr['user_id'];
                if (isset($hasUser[$uid])) {
                    $db->execute("DELETE FROM {$tbl} WHERE topic_id = ? AND user_id = ?", [$sourceTopicId, $uid]);
                } else {
                    $db->execute("UPDATE {$tbl} SET topic_id = ? WHERE topic_id = ? AND user_id = ?", [$targetTopicId, $sourceTopicId, $uid]);
                    $hasUser[$uid] = true;
                }
            }
        } catch (Throwable) {
            // Optionale Hilfstabelle ignorieren, falls nicht vorhanden
        }
    }

    /** @return list<array<string, mixed>> */
    public static function listCandidateTargetTopics(Database $db, int $excludeTopicId, int $boardId = 0, string $search = '', int $limit = 120): array
    {
        $ft = $db->table('forum_topics');
        $fb = $db->table('forum_boards');
        $where = ['t.id != ?'];
        $params = [$excludeTopicId];

        if ($boardId > 0) {
            $where[] = 't.board_id = ?';
            $params[] = $boardId;
        }
        $q = trim($search);
        if ($q !== '') {
            if (ctype_digit($q)) {
                $where[] = '(t.title LIKE ? OR t.id = ?)';
                $params[] = '%' . $q . '%';
                $params[] = (int)$q;
            } else {
                $where[] = 't.title LIKE ?';
                $params[] = '%' . $q . '%';
            }
        }
        $lim = max(10, min(250, $limit));
        $sqlWhere = implode(' AND ', $where);

        return $db->fetchAll(
            "SELECT t.id, t.board_id, t.title, t.author_name, t.replies_count, t.last_post_at, t.is_locked,
                    b.title AS board_title
             FROM {$ft} t
             INNER JOIN {$fb} b ON b.id = t.board_id
             WHERE {$sqlWhere}
             ORDER BY b.sorting ASC, b.id ASC, t.last_post_at DESC, t.id DESC
             LIMIT {$lim}",
            $params
        );
    }

    /** @return list<array<string, mixed>> */
    public static function listAllTopicPosts(Database $db, int $topicId): array
    {
        $fp = $db->table('forum_posts');
        $u = $db->table('users');
        return $db->fetchAll(
            "SELECT fp.id, fp.author_id, COALESCE(u.username, fp.author_name) AS author_name,
                    COALESCE(u.role_slug, 'user') AS author_role, COALESCE(u.is_main_admin, 0) AS author_main,
                    fp.body, fp.icon, fp.created_at
             FROM {$fp} fp
             LEFT JOIN {$u} u ON u.id = fp.author_id
             WHERE fp.topic_id = ?
             ORDER BY fp.created_at ASC, fp.id ASC",
            [$topicId]
        );
    }

    /** @return list<array<string, mixed>> */
    public static function listBoardsSelectable(Database $db): array
    {
        $fb = $db->table('forum_boards');
        $rows = $db->fetchAll("SELECT id, parent_id, is_category, title, sorting FROM {$fb} ORDER BY sorting ASC, id ASC");
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int)$r['id']] = $r;
        }
        $out = [];
        foreach ($rows as $r) {
            if (!empty($r['is_category'])) {
                continue;
            }
            $catTitle = '';
            $pid = (int)($r['parent_id'] ?? 0);
            if ($pid > 0 && isset($byId[$pid])) {
                $catTitle = (string)$byId[$pid]['title'];
            }
            $r['parent_title'] = $catTitle;
            $out[] = $r;
        }
        return $out;
    }

    /** @return array{fusions: int, splits: int, total_moved: int, total_actions: int} */
    public static function stats(Database $db): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::LOG_TABLE);
        $row = $db->fetchOne(
            "SELECT
                SUM(CASE WHEN action_type = 'fusion' THEN 1 ELSE 0 END) AS fusions,
                SUM(CASE WHEN action_type = 'split' THEN 1 ELSE 0 END) AS splits,
                COALESCE(SUM(moved_posts), 0) AS total_moved,
                COUNT(*) AS total_actions
             FROM {$tbl}"
        );
        return [
            'fusions' => (int)($row['fusions'] ?? 0),
            'splits' => (int)($row['splits'] ?? 0),
            'total_moved' => (int)($row['total_moved'] ?? 0),
            'total_actions' => (int)($row['total_actions'] ?? 0),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function listLogs(Database $db, string $filterType = '', int $limit = 60): array
    {
        self::ensureSchema($db);
        $tbl = $db->table(self::LOG_TABLE);
        $u = $db->table('users');
        $where = '';
        $params = [];
        if ($filterType === 'fusion' || $filterType === 'split') {
            $where = 'WHERE l.action_type = ?';
            $params[] = $filterType;
        }
        $lim = max(1, min(200, $limit));
        return $db->fetchAll(
            "SELECT l.*, COALESCE(u.role_slug, 'mod') AS mod_role, COALESCE(u.is_main_admin, 0) AS mod_main
             FROM {$tbl} l
             LEFT JOIN {$u} u ON u.id = l.moderator_id
             {$where}
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT {$lim}",
            $params
        );
    }
}
