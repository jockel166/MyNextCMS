<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Pagination;

/**
 * Frontend-Forum-Controller (Forenübersicht, Boards, Themen, Beiträge, Umfragen, Mod-Tools, Suche, Wer war online?).
 */
final class ForumController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    private function forumClosedResponse(): ?Response
    {
        if (!$this->app->config()->getBool('forum_enabled', true) && !$this->app->auth()->can('forum.moderate')) {
            return $this->app->renderError(503, 'Forum geschlossen', 'Das Forum ist derzeit vorübergehend geschlossen.');
        }
        return null;
    }

    /**
     * Gemeinsame Live-Metadaten für Foren-Kopf & -Fußstatistik (0 N+1-Queries).
     *
     * @return array<string, mixed>
     */
    private function forumSharedMeta(): array
    {
        $cfg = $this->app->config();
        $db = $this->app->db();
        $cutoff = time() - 900;

        $onlineUsers = $db->fetchAll(
            'SELECT id, username, role_slug, is_main_admin FROM '
            . $db->table('users')
            . ' WHERE status = 1 AND is_ghost = 0 AND last_activity_at >= ? ORDER BY last_activity_at DESC LIMIT 50',
            [$cutoff]
        );
        $guestOnline = (int)($db->fetchValue(
            'SELECT COUNT(*) FROM ' . $db->table('sessions') . ' WHERE user_id = 0 AND is_bot = 0 AND updated_at >= ?',
            [$cutoff]
        ) ?? 0);

        $todayBirthdays = [];
        try {
            $todayBirthdays = $this->app->profileExtras()->upcomingBirthdays(0, 20);
        } catch (\Throwable) {
            $todayBirthdays = [];
        }

        $rolesLegend = [];
        try {
            $allRoles = $this->app->roles()->all();
            usort($allRoles, static fn(array $a, array $b): int => ((int)($b['hierarchy'] ?? 0)) <=> ((int)($a['hierarchy'] ?? 0)));
            foreach ($allRoles as $rl) {
                $slug = (string)($rl['slug'] ?? '');
                if ($slug !== 'guest' && $slug !== 'banned') {
                    $rolesLegend[] = $rl;
                }
            }
        } catch (\Throwable) {
            $rolesLegend = [];
        }

        if (!isset($_SESSION['_mnc_online_since']) || !is_int($_SESSION['_mnc_online_since'])) {
            $_SESSION['_mnc_online_since'] = time();
        }

        $hasAnyUnread = false;
        $viewerId = $this->app->auth()->id();
        if ($viewerId > 0) {
            $ft = $db->table('forum_topics');
            $fr = $db->table('forum_reads');
            $hasAnyUnread = $db->fetchValue(
                "SELECT 1 FROM {$ft} t LEFT JOIN {$fr} r ON r.topic_id = t.id AND r.user_id = ?
                 WHERE (r.last_read_at IS NULL OR COALESCE(NULLIF(t.last_post_at, 0), t.created_at) > r.last_read_at)
                 LIMIT 1",
                [$viewerId]
            ) !== null;
        }

        return [
            'stats' => $this->app->forum()->stats(),
            'onlineNowUsers' => $onlineUsers,
            'onlineNowGuests' => $guestOnline,
            'onlineRecordCount' => $cfg->getInt('stats_record_online_count', 0),
            'onlineRecordAt' => $cfg->getInt('stats_record_online_at', 0),
            'onlineSince' => (int)$_SESSION['_mnc_online_since'],
            'hasAnyUnread' => $hasAnyUnread,
            'todayBirthdays' => $todayBirthdays,
            'rolesLegend' => $rolesLegend,
            'forumThanksActive' => $this->app->plugins()->isActive('forum-thanks'),
            'onlineToday' => $cfg->getBool('forum_show_today_online', true) ? $this->app->forum()->whoWasOnlineToday() : [],
        ];
    }

    public function index(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $cfg = $this->app->config();
        $viewer = $this->app->auth()->user();
        $tree = $this->app->forum()->getBoardTree($this->app->permissions(), $viewer);
        $indexTitle = trim($cfg->getString('forum_index_title', '')) ?: 'Forenübersicht';

        // Moderatoren aller Boards in 1 einzigen Query auflösen (0 N+1) + Board-Zähler & Ungelesen-Status (inkl. Unterforen)
        $allModIds = [];
        $boardIds = [];
        foreach ($tree as $grp) {
            foreach ($grp['boards'] as $b) {
                foreach (($b['all_descendant_ids'] ?? [(int)$b['id']]) as $did) {
                    $boardIds[(int)$did] = (int)$did;
                }
                $bSettings = \MyNextCMS\Models\Forum::decodeBoardSettings($b);
                foreach ($bSettings['moderator_ids'] as $mid) {
                    $allModIds[$mid] = $mid;
                }
            }
        }
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $viewer);
        $boardIds = array_values($boardIds);

        $modUsersById = [];
        if ($allModIds !== []) {
            $ph = \MyNextCMS\Core\Database::placeholders(count($allModIds));
            $modRows = $this->app->db()->fetchAll(
                'SELECT id, username, role_slug, is_main_admin FROM '
                . $this->app->db()->table('users')
                . " WHERE status = 1 AND id IN ({$ph}) ORDER BY username ASC",
                array_values($allModIds)
            );
            foreach ($modRows as $mr) {
                $modUsersById[(int)$mr['id']] = $mr;
            }
        }

        $unreadBoardIds = [];
        $uid = $viewer !== null ? (int)$viewer['id'] : 0;
        if ($uid > 0 && $boardIds !== []) {
            $ph = \MyNextCMS\Core\Database::placeholders(count($boardIds));
            $ft = $this->app->db()->table('forum_topics');
            $fr = $this->app->db()->table('forum_reads');
            $unreadRows = $this->app->db()->fetchAll(
                "SELECT DISTINCT t.board_id
                 FROM {$ft} t
                 LEFT JOIN {$fr} r ON r.topic_id = t.id AND r.user_id = ?
                 WHERE t.board_id IN ({$ph})
                   AND (r.last_read_at IS NULL OR COALESCE(NULLIF(t.last_post_at, 0), t.created_at) > r.last_read_at)",
                array_merge([$uid], $boardIds)
            );
            foreach ($unreadRows as $ur) {
                $unreadBoardIds[(int)$ur['board_id']] = true;
            }
        }

        foreach ($tree as &$grp) {
            $catTopics = 0;
            $catPosts = 0;
            foreach ($grp['boards'] as &$b) {
                $catTopics += (int)($b['topics_count'] ?? 0);
                $catPosts += (int)($b['posts_count'] ?? 0);
                $bSettings = \MyNextCMS\Models\Forum::decodeBoardSettings($b);
                $mods = [];
                foreach ($bSettings['moderator_ids'] as $mid) {
                    if (isset($modUsersById[$mid])) {
                        $mods[] = $modUsersById[$mid];
                    }
                }
                $b['moderators'] = $mods;
                $hasUnread = false;
                foreach (($b['all_descendant_ids'] ?? [(int)$b['id']]) as $did) {
                    if (isset($unreadBoardIds[(int)$did])) {
                        $hasUnread = true;
                        break;
                    }
                }
                $b['has_unread'] = $hasUnread;
            }
            unset($b);
            $grp['topics_sum'] = $catTopics;
            $grp['posts_sum'] = $catPosts;
        }
        unset($grp);

        return $this->app->renderPage('forum/index', array_merge($this->forumSharedMeta(), [
            'pageTitle' => $indexTitle,
            'boardTree' => $tree,
            'boardsCount' => $boardsCount,
            'hasAnyUnread' => $unreadBoardIds !== [],
            'notices' => $this->app->forumExtras()->listActiveNotices(0),
        ]));
    }

    public function board(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $boardId = $request->getInt('id', 0);
        $board = $this->app->forum()->findBoard($boardId);

        if ($board === null || !empty($board['is_category'])) {
            return $this->app->renderError(404, 'Forum nicht gefunden', 'Das angeforderte Forum existiert nicht.');
        }
        if (!$this->app->auth()->hasMinRole((string)$board['min_role_read'])) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Für dieses Forum fehlen Ihnen die Leserechte.');
        }

        $cfg = $this->app->config();
        $bSettings = \MyNextCMS\Models\Forum::decodeBoardSettings($board);
        $page = max(1, $request->getInt('page', 1));
        $perPage = max(5, min(100, $cfg->getInt('forum_topics_per_page', (int)$bSettings['topics_per_page'])));
        $postsPerPage = max(5, min(100, $cfg->getInt('forum_posts_per_page', (int)$bSettings['posts_per_page'])));
        $topics = $this->app->forum()->listTopics($boardId, $page, $perPage);
        $pagination = new Pagination($topics['total'], $perPage, $page);

        $uid = $this->app->auth()->id();
        $topicIds = array_map(static fn(array $t): int => (int)$t['id'], $topics['items']);
        $readMap = $uid > 0 ? $this->app->forumExtras()->getReadTimestamps($uid, $topicIds) : [];

        // Bulk-Auflösung für Umfragen, Anhänge & eigene Beteiligung pro Thema (0 N+1-Queries!)
        $pollMap = [];
        $attCountMap = [];
        $userPostedMap = [];
        if ($topicIds !== []) {
            $db = $this->app->db();
            $ph = \MyNextCMS\Core\Database::placeholders(count($topicIds));
            $pollRows = $db->fetchAll(
                'SELECT topic_id, ends_at FROM ' . $db->table('forum_polls') . " WHERE topic_id IN ({$ph})",
                $topicIds
            );
            $nowTs = time();
            foreach ($pollRows as $pr) {
                $endsAt = (int)($pr['ends_at'] ?? 0);
                $pollMap[(int)$pr['topic_id']] = ['is_closed' => $endsAt > 0 && $endsAt <= $nowTs];
            }
            $fp = $db->table('forum_posts');
            $att = $db->table('attachments');
            $attRows = $db->fetchAll(
                "SELECT fp.topic_id, COUNT(a.id) AS cnt
                 FROM {$att} a
                 INNER JOIN {$fp} fp ON fp.id = a.target_id
                 WHERE a.scope = 'forum_post' AND fp.topic_id IN ({$ph})
                 GROUP BY fp.topic_id",
                $topicIds
            );
            foreach ($attRows as $ar) {
                $attCountMap[(int)$ar['topic_id']] = (int)$ar['cnt'];
            }
            if ($uid > 0) {
                foreach ($db->fetchAll(
                    "SELECT DISTINCT topic_id FROM {$fp} WHERE author_id = ? AND topic_id IN ({$ph})",
                    array_merge([$uid], $topicIds)
                ) as $up) {
                    $userPostedMap[(int)$up['topic_id']] = true;
                }
            }
        }

        $viewer = $this->app->auth()->user();
        $parentCat = (int)($board['parent_id'] ?? 0) > 0 ? $this->app->forum()->findBoard((int)$board['parent_id']) : null;
        $ancestors = $this->app->forum()->getBoardAncestors($boardId);
        $jumpTree = $this->app->forum()->getBoardTree($this->app->permissions(), $viewer);
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $viewer);

        // Direkte Unterforen dieses Boards inkl. Moderatoren & Ungelesen-Status laden
        $subBoards = $this->app->forum()->listSubBoards($boardId, $this->app->permissions(), $viewer);
        if ($subBoards !== []) {
            $subModIds = [];
            $subCheckIds = [];
            foreach ($subBoards as $sb) {
                foreach (($sb['all_descendant_ids'] ?? [(int)$sb['id']]) as $did) {
                    $subCheckIds[(int)$did] = (int)$did;
                }
                $sbSettings = \MyNextCMS\Models\Forum::decodeBoardSettings($sb);
                foreach ($sbSettings['moderator_ids'] as $mid) {
                    $subModIds[$mid] = $mid;
                }
            }
            $subModsById = [];
            if ($subModIds !== []) {
                $phM = \MyNextCMS\Core\Database::placeholders(count($subModIds));
                foreach ($this->app->db()->fetchAll(
                    'SELECT id, username, role_slug, is_main_admin FROM ' . $this->app->db()->table('users') . " WHERE status = 1 AND id IN ({$phM}) ORDER BY username ASC",
                    array_values($subModIds)
                ) as $mr) {
                    $subModsById[(int)$mr['id']] = $mr;
                }
            }
            $subUnread = [];
            if ($uid > 0 && $subCheckIds !== []) {
                $phS = \MyNextCMS\Core\Database::placeholders(count($subCheckIds));
                $ftTbl = $this->app->db()->table('forum_topics');
                $frTbl = $this->app->db()->table('forum_reads');
                foreach ($this->app->db()->fetchAll(
                    "SELECT DISTINCT t.board_id FROM {$ftTbl} t LEFT JOIN {$frTbl} r ON r.topic_id = t.id AND r.user_id = ? WHERE t.board_id IN ({$phS}) AND (r.last_read_at IS NULL OR COALESCE(NULLIF(t.last_post_at, 0), t.created_at) > r.last_read_at)",
                    array_merge([$uid], array_values($subCheckIds))
                ) as $ur) {
                    $subUnread[(int)$ur['board_id']] = true;
                }
            }
            foreach ($subBoards as &$sb) {
                $sbSettings = \MyNextCMS\Models\Forum::decodeBoardSettings($sb);
                $mods = [];
                foreach ($sbSettings['moderator_ids'] as $mid) {
                    if (isset($subModsById[$mid])) {
                        $mods[] = $subModsById[$mid];
                    }
                }
                $sb['moderators'] = $mods;
                $uFlag = false;
                foreach (($sb['all_descendant_ids'] ?? [(int)$sb['id']]) as $did) {
                    if (isset($subUnread[(int)$did])) {
                        $uFlag = true;
                        break;
                    }
                }
                $sb['has_unread'] = $uFlag;
            }
            unset($sb);
        }

        $canPost = $this->app->auth()->check()
            && $this->app->auth()->can('forum.post')
            && $this->app->auth()->hasMinRole((string)$board['min_role_post'])
            && (empty($board['is_locked']) || $this->app->auth()->can('forum.moderate'));

        return $this->app->renderPage('forum/board', array_merge($this->forumSharedMeta(), [
            'pageTitle' => (string)$board['title'] . ' – Forum',
            'board' => $board,
            'parentCategoryTitle' => $parentCat !== null ? (string)$parentCat['title'] : '',
            'ancestors' => $ancestors,
            'subBoards' => $subBoards,
            'jumpTree' => $jumpTree,
            'boardsCount' => $boardsCount,
            'notices' => $this->app->forumExtras()->listActiveNotices($boardId),
            'topics' => $topics['items'],
            'totalTopics' => (int)$topics['total'],
            'readMap' => $readMap,
            'pollMap' => $pollMap,
            'attCountMap' => $attCountMap,
            'userPostedMap' => $userPostedMap,
            'postsPerPage' => $postsPerPage,
            'hotReplies' => (int)$bSettings['hot_replies'],
            'hotViews' => (int)$bSettings['hot_views'],
            'canPost' => $canPost,
            'paginationHtml' => $pagination->renderClassic('index.php?route=forum-board&id=' . $boardId, 10),
        ]));
    }

    public function newTopic(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $boardId = $request->isPost() ? $request->postInt('board_id', 0) : $request->getInt('board', 0);
        $board = $this->app->forum()->findBoard($boardId);

        if ($board === null || !empty($board['is_category'])) {
            return $this->app->renderError(404, 'Forum nicht gefunden', 'Das Ziel-Forum existiert nicht.');
        }

        $user = $this->app->auth()->user();
        $canPost = $user !== null
            && $this->app->auth()->can('forum.post')
            && $this->app->auth()->hasMinRole((string)$board['min_role_post'])
            && (empty($board['is_locked']) || $this->app->auth()->can('forum.moderate'));

        if (!$canPost) {
            return $this->app->renderError(403, 'Kein Schreibrecht', 'Sie dürfen in diesem Forum kein neues Thema erstellen.');
        }

        $error = '';
        $old = [
            'title' => '',
            'body' => '',
            'prefix_id' => 0,
            'poll_question' => '',
            'poll_options' => '',
            'poll_option_items' => ['', '', '', ''],
            'poll_min_role' => 'user',
            'poll_multiple' => false,
            'poll_hide_results' => false,
            'poll_show_nonvoters' => false,
        ];

        if ($request->isPost()) {
            $rawPostItems = $request->post('poll_option_items', []);
            $pollOptionItems = [];
            if (is_array($rawPostItems)) {
                foreach ($rawPostItems as $item) {
                    $pollOptionItems[] = trim((string)$item);
                }
            }
            $nonEmptyItems = array_values(array_filter($pollOptionItems, static fn(string $v): bool => $v !== ''));

            $old = [
                'title' => $request->postString('title'),
                'body' => (string)$request->post('body', ''),
                'prefix_id' => $request->postInt('prefix_id', 0),
                'poll_question' => $request->postString('poll_question'),
                'poll_options' => (string)$request->post('poll_options', ''),
                'poll_option_items' => $pollOptionItems !== [] ? $pollOptionItems : ['', '', '', ''],
                'poll_min_role' => $request->postString('poll_min_role', 'user') ?: 'user',
                'poll_multiple' => $request->postBool('poll_multiple'),
                'poll_hide_results' => $request->postBool('poll_hide_results'),
                'poll_show_nonvoters' => $request->postBool('poll_show_nonvoters'),
            ];

            if (!Security::checkRateLimit('forum_post', $request->clientIp(), 10, 300)) {
                $error = $this->app->translator()->get('error.rate_limit');
            } else {
                try {
                    $cleanBody = $this->app->captcha()->censorText($old['body']);
                    $cleanTitle = $this->app->captcha()->censorText($old['title']);
                    $rawOpts = $nonEmptyItems !== [] ? $nonEmptyItems : (preg_split('/\r?\n/', trim($old['poll_options'])) ?: []);

                    $topicId = $this->app->forum()->createTopic(
                        $boardId,
                        (int)$user['id'],
                        (string)$user['username'],
                        $cleanTitle,
                        $cleanBody,
                        $old['prefix_id'],
                        $request->clientIp(),
                        $old['poll_question'],
                        $rawOpts,
                        $old['poll_multiple'],
                        $old['poll_hide_results'],
                        $old['poll_min_role'],
                        $old['poll_show_nonvoters'],
                        $request->postString('post_icon')
                    );

                    $attFile = $request->file('attachment');
                    if ($attFile !== null && (int)($attFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $firstPostId = (int)($this->app->db()->fetchValue(
                            'SELECT id FROM ' . $this->app->db()->table('forum_posts') . ' WHERE topic_id = ? ORDER BY id ASC LIMIT 1',
                            [$topicId]
                        ) ?? 0);
                        if ($firstPostId > 0) {
                            $attRes = $this->app->attachments()->uploadAttachment($attFile, 'forum_post', $firstPostId, (int)$user['id'], 5242880);
                            if (empty($attRes['ok'])) {
                                Session::flash('warning', 'Thema erstellt, aber Dateianhang fehlgeschlagen: ' . (string)($attRes['error'] ?? ''));
                            }
                        }
                    }

                    if ($request->postBool('subscribe_topic')) {
                        $this->app->forumExtras()->toggleFavorite((int)$user['id'], $topicId, true);
                    }

                    $this->app->notifyEvent(
                        'forum',
                        'Neues Forenthema: ' . $cleanTitle,
                        "Neues Thema im Forum von {$user['username']}:\nTitel: {$cleanTitle}\n\n" . mb_substr($cleanBody, 0, 400),
                        (int)$user['id']
                    );

                    Session::flash('success', 'Ihr Thema wurde erfolgreich erstellt.');
                    return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
                } catch (\Throwable $ex) {
                    $error = $ex->getMessage();
                }
            }
        }

        $parentCat = (int)($board['parent_id'] ?? 0) > 0 ? $this->app->forum()->findBoard((int)$board['parent_id']) : null;
        $ancestors = $this->app->forum()->getBoardAncestors($boardId);
        $jumpTree = $this->app->forum()->getBoardTree($this->app->permissions(), $user);
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $user);

        return $this->app->renderPage('forum/new_topic', array_merge($this->forumSharedMeta(), [
            'pageTitle' => 'Thema erstellen in ' . (string)$board['title'] . ' – Forum',
            'board' => $board,
            'parentCategoryTitle' => $parentCat !== null ? (string)$parentCat['title'] : '',
            'ancestors' => $ancestors,
            'jumpTree' => $jumpTree,
            'boardsCount' => $boardsCount,
            'prefixes' => $this->app->forum()->listPrefixes($boardId),
            'error' => $error,
            'old' => $old,
        ]));
    }

    public function topic(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $cfg = $this->app->config();
        $topicId = $request->isPost() ? $request->postInt('topic_id', 0) : $request->getInt('id', 0);
        $topic = $this->app->forum()->findTopic($topicId);

        if ($topic === null) {
            return $this->app->renderError(404, 'Thema nicht gefunden', 'Das angeforderte Thema existiert nicht.');
        }
        if (!$this->app->auth()->hasMinRole((string)$topic['min_role_read'])) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Für dieses Thema fehlen Ihnen die Leserechte.');
        }

        $user = $this->app->auth()->user();
        $canModerate = $this->app->auth()->can('forum.moderate');
        $canReply = $user !== null
            && $this->app->auth()->can('forum.post')
            && $this->app->auth()->hasMinRole((string)$topic['min_role_post'])
            && ((empty($topic['is_locked']) && empty($topic['board_locked'])) || $canModerate);

        // Antwort oder Beitrags-Bearbeitung per POST
        if ($request->isPost() && $user !== null) {
            $action = $request->postString('post_action', 'reply');

            if ($action === 'reply') {
                if (!$canReply) {
                    return $this->app->renderError(403, 'Geschlossen', 'Auf dieses Thema kann derzeit nicht geantwortet werden.');
                }
                if (!$canModerate && $cfg->getBool('forum_prevent_doublepost', false)) {
                    $lastAuthorId = (int)($this->app->db()->fetchValue(
                        'SELECT author_id FROM ' . $this->app->db()->table('forum_posts') . ' WHERE topic_id = ? ORDER BY id DESC LIMIT 1',
                        [$topicId]
                    ) ?? 0);
                    if ($lastAuthorId > 0 && $lastAuthorId === (int)$user['id']) {
                        Session::flash('warning', 'Doppelposts sind im Forum deaktiviert. Bitte bearbeiten Sie Ihren letzten Beitrag.');
                        return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
                    }
                }
                if (!Security::checkRateLimit('forum_post', $request->clientIp(), 15, 300)) {
                    Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
                    return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
                }

                try {
                    $cleanBody = $this->app->captcha()->censorText((string)$request->post('body', ''));
                    $postId = $this->app->forum()->replyTopic(
                        $topicId,
                        (int)$user['id'],
                        (string)$user['username'],
                        $cleanBody,
                        $request->clientIp(),
                        $request->postString('post_icon')
                    );

                    $attFile = $request->file('attachment');
                    if ($attFile !== null && (int)($attFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $attRes = $this->app->attachments()->uploadAttachment($attFile, 'forum_post', $postId, (int)$user['id'], 5242880);
                        if (empty($attRes['ok'])) {
                            Session::flash('warning', 'Antwort veröffentlicht, aber Anhang fehlgeschlagen: ' . (string)($attRes['error'] ?? ''));
                        }
                    }

                    $this->app->forumExtras()->markTopicRead((int)$user['id'], $topicId);
                    if ($request->postBool('subscribe_topic') && !$this->app->forumExtras()->isFavorite((int)$user['id'], $topicId)) {
                        $this->app->forumExtras()->toggleFavorite((int)$user['id'], $topicId, true);
                    }
                    $this->app->forumExtras()->notifySubscribers(
                        $topicId,
                        (int)$user['id'],
                        (string)$user['username'],
                        (string)$topic['title'],
                        $this->app->pm()
                    );
                    $this->app->notifyEvent(
                        'forum',
                        'Neue Forenantwort in: ' . (string)$topic['title'],
                        "Neue Antwort im Thema „{$topic['title']}“ von {$user['username']}:\n\n" . mb_substr($cleanBody, 0, 400),
                        (int)$user['id']
                    );

                    Session::flash('success', 'Ihre Antwort wurde veröffentlicht.');
                    return Response::redirect('index.php?route=forum-topic&id=' . $topicId . '#post-' . $postId);
                } catch (\Throwable $ex) {
                    Session::flash('danger', $ex->getMessage());
                    return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
                }
            }

            if ($action === 'edit_post') {
                $postId = $request->postInt('post_id', 0);
                $post = $this->app->forum()->findPost($postId);
                if ($post !== null && ((int)$post['author_id'] === (int)$user['id'] || $canModerate)) {
                    if (!$canModerate && $cfg->getBool('forum_edit_timeout_enabled', false)) {
                        $edLimitMin = max(0, $cfg->getInt('forum_edit_timeout_min', 60));
                        if ($edLimitMin === 0 || (time() - (int)$post['created_at']) > ($edLimitMin * 60)) {
                            Session::flash('warning', 'Der erlaubte Bearbeitungszeitraum für diesen Beitrag ist abgelaufen.');
                            return Response::redirect('index.php?route=forum-topic&id=' . $topicId . '#post-' . $postId);
                        }
                    }
                    if ($request->postBool('delete_post')) {
                        $boardIdRedirect = (int)$post['board_id'];
                        $this->app->forum()->deletePost($postId);
                        Session::flash('success', 'Beitrag wurde gelöscht.');
                        return Response::redirect($this->app->forum()->findTopic($topicId) !== null
                            ? 'index.php?route=forum-topic&id=' . $topicId
                            : 'index.php?route=forum-board&id=' . $boardIdRedirect);
                    }
                    try {
                        $cleanBody = $this->app->captcha()->censorText((string)$request->post('body', ''));
                        $cleanReason = $this->app->captcha()->censorText($request->postString('edit_reason'));
                        $rawEditTitle = trim($request->postString('edit_title'));
                        $cleanEditTitle = $rawEditTitle !== '' ? $this->app->captcha()->censorText($rawEditTitle) : '';
                        $hideEditMsg = $canModerate && $request->postBool('hide_edit_message');
                        $postIcon = $request->post('post_icon', null);
                        $this->app->forum()->updatePost(
                            $postId,
                            $cleanBody,
                            (int)$user['id'],
                            $cleanReason,
                            $cleanEditTitle,
                            $hideEditMsg,
                            $postIcon !== null ? (string)$postIcon : null
                        );

                        $attFile = $request->file('attachment');
                        if ($attFile !== null && (int)($attFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                            $attRes = $this->app->attachments()->uploadAttachment($attFile, 'forum_post', $postId, (int)$user['id'], 5242880);
                            if (empty($attRes['ok'])) {
                                Session::flash('warning', 'Beitrag gespeichert, aber Dateianhang fehlgeschlagen: ' . (string)($attRes['error'] ?? ''));
                            }
                        }

                        Session::flash('success', 'Beitrag wurde aktualisiert.');
                    } catch (\Throwable $ex) {
                        Session::flash('danger', $ex->getMessage());
                    }
                }
                return Response::redirect('index.php?route=forum-topic&id=' . $topicId . '#post-' . $postId);
            }

            if ($action === 'report_post') {
                $postId = $request->postInt('post_id', 0);
                $reason = mb_substr(trim($request->postString('reason')), 0, 240);
                $post = $this->app->forum()->findPost($postId);
                if ($post !== null && $reason !== '') {
                    if (!Security::checkRateLimit('forum_report', $request->clientIp(), 5, 900)) {
                        Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
                    } else {
                        $this->app->auth()->audit((int)$user['id'], 'forum.post_reported', [
                            'topic_id' => $topicId,
                            'post_id' => $postId,
                            'reason' => $reason,
                        ], $request->clientIp());

                        // Team (Admins/Mods) automatisch per PN informieren
                        $mods = $this->app->db()->fetchAll(
                            'SELECT id FROM ' . $this->app->db()->table('users') . " WHERE status = 1 AND (is_main_admin = 1 OR role_slug IN ('mainadmin','admin','supermod','mod')) LIMIT 10"
                        );
                        $msgBody = "Gemeldeter Forenbeitrag in Thema „{$topic['title']}“ (Beitrag #{$postId})\n"
                            . "Gemeldet von: {$user['username']}\n"
                            . "Grund: {$reason}\n\n"
                            . "[url=index.php?route=forum-topic&id={$topicId}#post-{$postId}]Direkt zum Beitrag springen[/url]";
                        foreach ($mods as $m) {
                            $mid = (int)$m['id'];
                            if ($mid > 0 && $mid !== (int)$user['id']) {
                                try {
                                    $this->app->pm()->send((int)$user['id'], $mid, '[Meldung] Forenbeitrag #' . $postId, $msgBody);
                                } catch (\Throwable) {
                                    // Ignorieren, Audit-Log wurde bereits geschrieben
                                }
                            }
                        }
                        Session::flash('success', 'Vielen Dank! Der Beitrag wurde dem Moderationsteam gemeldet.');
                    }
                }
                return Response::redirect('index.php?route=forum-topic&id=' . $topicId . '#post-' . $postId);
            }

            if ($action === 'toggle_favorite') {
                $isNowFav = $this->app->forumExtras()->toggleFavorite((int)$user['id'], $topicId, true);
                Session::flash('success', $isNowFav ? 'Thema zu deinen Favoriten & Abonnements hinzugefügt.' : 'Thema aus deinen Favoriten entfernt.');
                return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
            }

            if ($action === 'add_poll') {
                $canAddPoll = ((int)$topic['author_id'] === (int)$user['id'] || $canModerate)
                    && (empty($topic['is_locked']) || $canModerate);
                if (!$canAddPoll) {
                    Session::flash('danger', 'Sie dürfen diesem Thema keine Umfrage hinzufügen.');
                    return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
                }
                $rawItems = $request->post('poll_option_items', []);
                $opts = [];
                if (is_array($rawItems)) {
                    foreach ($rawItems as $it) {
                        $val = trim((string)$it);
                        if ($val !== '') {
                            $opts[] = $val;
                        }
                    }
                }
                if (count($opts) < 2) {
                    Session::flash('danger', 'Bitte geben Sie mindestens 2 Antwortmöglichkeiten für die Umfrage an.');
                    return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
                }
                $qText = $this->app->captcha()->censorText($request->postString('poll_question'));
                $newPollId = $this->app->forum()->createPollForTopic(
                    $topicId,
                    $qText !== '' ? $qText : (string)$topic['title'],
                    $opts,
                    $request->postBool('poll_multiple'),
                    $request->postBool('poll_hide_results'),
                    $request->postString('poll_min_role', 'user') ?: 'user',
                    $request->postBool('poll_show_nonvoters')
                );
                Session::flash(
                    $newPollId > 0 ? 'success' : 'warning',
                    $newPollId > 0 ? 'Die Umfrage wurde diesem Thema hinzugefügt.' : 'Dieses Thema hat bereits eine Umfrage.'
                );
                return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
            }

            if ($action === 'toggle_solved') {
                if ((int)$topic['author_id'] === (int)$user['id'] || $canModerate) {
                    $nowSolved = $this->app->forumExtras()->toggleSolved($topicId);
                    Session::flash('success', $nowSolved ? 'Thema wurde als „Erledigt“ markiert.' : '„Erledigt“-Markierung wurde entfernt.');
                }
                return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
            }

            if ($action === 'toggle_thanks') {
                $postId = $request->postInt('post_id', 0);
                if ($postId > 0 && $this->app->plugins()->isActive('forum-thanks') && $cfg->getBool('forum_thanks_enabled', true)) {
                    $thanked = $this->app->forumExtras()->toggleThanks($postId, (int)$user['id']);
                    Session::flash('success', $thanked ? 'Dein „Danke“ wurde gespeichert.' : 'Dein „Danke“ wurde zurückgezogen.');
                }
                return Response::redirect('index.php?route=forum-topic&id=' . $topicId . '#post-' . $postId);
            }
        }

        $this->app->forum()->incrementTopicViews($topicId);
        $topic['views_count'] = (int)$topic['views_count'] + 1;
        if ($user !== null) {
            $this->app->forumExtras()->markTopicRead((int)$user['id'], $topicId);
        }

        $page = max(1, $request->getInt('page', 1));
        $perPage = max(5, min(100, $cfg->getInt('forum_posts_per_page', 15)));
        $postOrder = $cfg->getString('forum_post_order', 'asc') === 'desc' ? 'desc' : 'asc';
        $posts = $this->app->forum()->listPosts($topicId, $page, $perPage, $postOrder);
        $pagination = new Pagination($posts['total'], $perPage, $page);

        $editPostId = $request->getInt('edit_post', 0);
        $quotePostId = $request->getInt('quote', 0);
        $quotePrefill = '';
        if ($quotePostId > 0) {
            $qp = $this->app->forum()->findPost($quotePostId);
            if ($qp !== null && (int)$qp['topic_id'] === $topicId) {
                $quotePrefill = '[quote=' . (string)$qp['author_name'] . ']' . trim((string)$qp['body']) . "[/quote]\n\n";
            }
        }

        $moveTargets = [];
        if ($canModerate) {
            foreach ($this->app->forum()->listAllBoards() as $b) {
                if (empty($b['is_category'])) {
                    $moveTargets[] = $b;
                }
            }
        }

        $postAttachments = [];
        $postIds = array_map(static fn(array $p): int => (int)$p['id'], $posts['items']);
        if ($postIds !== []) {
            $ph = \MyNextCMS\Core\Database::placeholders(count($postIds));
            $attRows = $this->app->db()->fetchAll(
                'SELECT * FROM ' . $this->app->db()->table('attachments') . " WHERE scope = 'forum_post' AND target_id IN ({$ph}) ORDER BY id ASC",
                $postIds
            );
            foreach ($attRows as $ar) {
                $postAttachments[(int)$ar['target_id']][] = $ar;
            }
        }

        $thanksEnabled = $this->app->plugins()->isActive('forum-thanks') && $cfg->getBool('forum_thanks_enabled', true);

        $boardId = (int)$topic['board_id'];
        $boardRow = $this->app->forum()->findBoard($boardId);
        $parentCat = ($boardRow !== null && (int)($boardRow['parent_id'] ?? 0) > 0)
            ? $this->app->forum()->findBoard((int)$boardRow['parent_id'])
            : null;
        $jumpTree = $this->app->forum()->getBoardTree($this->app->permissions(), $user);
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $user);

        $db = $this->app->db();
        $ft = $db->table('forum_topics');
        $uTbl = $db->table('users');
        $prevTopic = $db->fetchOne(
            "SELECT id, title FROM {$ft} WHERE board_id = ? AND id < ? ORDER BY id DESC LIMIT 1",
            [$boardId, $topicId]
        );
        $nextTopic = $db->fetchOne(
            "SELECT id, title FROM {$ft} WHERE board_id = ? AND id > ? ORDER BY id ASC LIMIT 1",
            [$boardId, $topicId]
        );
        $similarTopics = $db->fetchAll(
            "SELECT t.id, t.title, t.replies_count, t.last_post_at, t.created_at,
                    t.last_post_author_id, t.last_post_author_name, t.author_id, t.author_name,
                    u.role_slug AS last_role_slug, u.is_main_admin AS last_is_main_admin
             FROM {$ft} t
             LEFT JOIN {$uTbl} u ON u.id = CASE WHEN t.last_post_author_id > 0 THEN t.last_post_author_id ELSE t.author_id END
             WHERE t.board_id = ? AND t.id != ?
             ORDER BY COALESCE(NULLIF(t.last_post_at, 0), t.created_at) DESC
             LIMIT 5",
            [$boardId, $topicId]
        );

        $canPostNewTopic = $user !== null
            && $this->app->auth()->can('forum.post')
            && $this->app->auth()->hasMinRole((string)$topic['min_role_post'])
            && (empty($topic['board_locked']) || $canModerate);

        $editPost = null;
        $editPostIsFirst = false;
        $editPostAttachments = [];
        if ($editPostId > 0 && $user !== null) {
            $cand = $this->app->forum()->findPost($editPostId);
            if ($cand !== null && (int)$cand['topic_id'] === $topicId && ((int)$cand['author_id'] === (int)$user['id'] || $canModerate)) {
                $editAllowed = true;
                if (!$canModerate && $cfg->getBool('forum_edit_timeout_enabled', false)) {
                    $edLimitMin = max(0, $cfg->getInt('forum_edit_timeout_min', 60));
                    if ($edLimitMin === 0 || (time() - (int)$cand['created_at']) > ($edLimitMin * 60)) {
                        $editAllowed = false;
                        Session::flash('warning', 'Der erlaubte Bearbeitungszeitraum für diesen Beitrag ist abgelaufen.');
                    }
                }
                if ($editAllowed) {
                    $editPost = $cand;
                    $firstPostId = (int)($this->app->db()->fetchValue(
                        'SELECT id FROM ' . $this->app->db()->table('forum_posts') . ' WHERE topic_id = ? ORDER BY created_at ASC, id ASC LIMIT 1',
                        [$topicId]
                    ) ?? 0);
                    $editPostIsFirst = ($firstPostId === $editPostId);
                    $editPostAttachments = $this->app->db()->fetchAll(
                        'SELECT * FROM ' . $this->app->db()->table('attachments') . " WHERE scope = 'forum_post' AND target_id = ? ORDER BY id ASC",
                        [$editPostId]
                    );
                }
            }
        }
        $editModeFull = $editPost !== null;

        $viewParam = strtolower(trim($request->getString('view', '')));
        if ($viewParam === 'tree' || $viewParam === 'board') {
            Session::set('_mnc_forum_topic_view', $viewParam);
        }
        $isTreeView = $viewParam !== ''
            ? $viewParam === 'tree'
            : ((string)Session::get('_mnc_forum_topic_view', 'board') === 'tree');
        $replyModeFull = !$editModeFull && $request->getString('reply_mode', '') === 'full' && $canReply;

        $displayPosts = $posts['items'];
        $treePosts = [];
        $activePostId = 0;
        $activePostNumber = 1;
        if ($isTreeView && !$replyModeFull && !$editModeFull) {
            $allForTree = $this->app->forum()->listPosts($topicId, 1, 200, 'asc');
            $treePosts = $allForTree['items'];
            if ($treePosts !== []) {
                $reqPostId = $request->getInt('post', 0);
                $pickedIdx = 0;
                if ($reqPostId > 0) {
                    foreach ($treePosts as $ti => $tp) {
                        if ((int)$tp['id'] === $reqPostId) {
                            $pickedIdx = $ti;
                            break;
                        }
                    }
                }
                $picked = $treePosts[$pickedIdx];
                $activePostId = (int)$picked['id'];
                $activePostNumber = $pickedIdx + 1;
                $displayPosts = [$picked];
                $postIds = [$activePostId];
                $postAttachments = [];
                foreach ($this->app->db()->fetchAll(
                    'SELECT * FROM ' . $this->app->db()->table('attachments') . " WHERE scope = 'forum_post' AND target_id = ? ORDER BY id ASC",
                    [$activePostId]
                ) as $att) {
                    $postAttachments[(int)$att['target_id']][] = $att;
                }
            }
        }

        return $this->app->renderPage('forum/topic', array_merge($this->forumSharedMeta(), [
            'pageTitle' => $editModeFull ? 'Beitrag editieren – Forum' : ((string)$topic['title'] . ' – Forum'),
            'topic' => $topic,
            'parentCategoryTitle' => $parentCat !== null ? (string)$parentCat['title'] : '',
            'jumpTree' => $jumpTree,
            'boardsCount' => $boardsCount,
            'prevTopic' => $prevTopic,
            'nextTopic' => $nextTopic,
            'similarTopics' => $similarTopics,
            'totalPosts' => (int)$posts['total'],
            'pageOffset' => $isTreeView && !$replyModeFull && !$editModeFull ? ($activePostNumber - 1) : (($page - 1) * $perPage),
            'canPostNewTopic' => $canPostNewTopic,
            'notices' => $this->app->forumExtras()->listActiveNotices($boardId),
            'posts' => $displayPosts,
            'isTreeView' => $isTreeView && !$replyModeFull && !$editModeFull,
            'treePosts' => $treePosts,
            'activePostId' => $activePostId,
            'editModeFull' => $editModeFull,
            'editPost' => $editPost,
            'editPostIsFirst' => $editPostIsFirst,
            'editPostAttachments' => $editPostAttachments,
            'postAttachments' => $postAttachments,
            'thanksByPost' => $thanksEnabled ? $this->app->forumExtras()->getThanksForPosts($postIds) : [],
            'forumThanksEnabled' => $thanksEnabled,
            'isFavorite' => $user !== null && $this->app->forumExtras()->isFavorite((int)$user['id'], $topicId),
            'canMarkSolved' => $user !== null && ((int)$topic['author_id'] === (int)$user['id'] || $canModerate),
            'poll' => $this->app->forum()->getPollForTopic($topicId, $user !== null ? (int)$user['id'] : 0),
            'canReply' => $canReply,
            'canModerate' => $canModerate,
            'editPostId' => $editPostId,
            'quotePrefill' => $quotePrefill,
            'moveTargets' => $moveTargets,
            'forumAllowBbcode' => $cfg->getBool('forum_allow_bbcode', true),
            'forumAllowSmilies' => $cfg->getBool('forum_allow_smilies', true),
            'forumAllowImages' => $cfg->getBool('forum_allow_images', true),
            'forumShowPostRank' => $cfg->getBool('forum_show_post_rank', true),
            'forumQuickReply' => $cfg->getBool('forum_quick_reply', true),
            'forumQuickReplyState' => $cfg->getString('forum_quick_reply_state', 'open') === 'closed' ? 'closed' : 'open',
            'forumTrashEnabled' => $cfg->getBool('forum_trash_enabled', true),
            'forumTrashBoardId' => $cfg->getInt('forum_trash_board_id', 0),
            'replyModeFull' => $replyModeFull,
            'paginationHtml' => $isTreeView && !$replyModeFull ? '' : $pagination->renderClassic('index.php?route=forum-topic&id=' . $topicId, 10),
        ]));
    }

    public function vote(Request $request): Response
    {
        $topicId = $request->postInt('topic_id', 0);
        $pollId = $request->postInt('poll_id', 0);
        $rawOpts = $request->post('option_ids', []);
        $optIds = is_array($rawOpts) ? array_map('intval', $rawOpts) : [(int)$rawOpts];

        $pollRow = $this->app->db()->fetchOne(
            'SELECT min_role FROM ' . $this->app->db()->table('forum_polls') . ' WHERE id = ? LIMIT 1',
            [$pollId]
        );
        $minRole = is_array($pollRow) ? ((string)($pollRow['min_role'] ?? 'user') ?: 'user') : 'user';
        if ($minRole !== 'guest' && !$this->app->auth()->hasMinRole($minRole)) {
            Session::flash('danger', 'Ihr Benutzerstatus reicht für diese Abstimmung nicht aus.');
            return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
        }

        $res = $this->app->forum()->votePoll($pollId, $this->app->auth()->id(), $optIds);
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Ihre Stimme wurde gezählt!' : (string)($res['error'] ?? 'Abstimmung fehlgeschlagen.'));
        return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
    }

    public function moderate(Request $request): Response
    {
        if (!$this->app->auth()->can('forum.moderate')) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Fehlende Moderationsrechte.');
        }

        $action = $request->postString('mod_action');
        $topicId = $request->postInt('topic_id', 0);
        $topic = $this->app->forum()->findTopic($topicId);

        if ($topic === null) {
            return Response::redirect('index.php?route=forum');
        }
        $boardId = (int)$topic['board_id'];

        if ($action === 'pin') {
            $this->app->forum()->toggleTopicPin($topicId);
            Session::flash('success', 'Anpinn-Status wurde geändert.');
            return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
        }
        if ($action === 'lock') {
            $this->app->forum()->toggleTopicLock($topicId);
            Session::flash('success', 'Sperr-Status des Themas wurde geändert.');
            return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
        }
        if ($action === 'move' || str_starts_with($action, 'move:')) {
            $targetBoard = str_starts_with($action, 'move:')
                ? (int)substr($action, 5)
                : $request->postInt('target_board_id', 0);
            if ($targetBoard > 0 && $this->app->forum()->moveTopic($topicId, $targetBoard)) {
                Session::flash('success', 'Thema wurde verschoben.');
            }
            return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
        }
        if ($action === 'toggle_solved') {
            $nowSolved = $this->app->forumExtras()->toggleSolved($topicId);
            Session::flash('success', $nowSolved ? 'Thema als „Erledigt“ markiert.' : 'Erledigt-Markierung entfernt.');
            return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
        }
        if ($action === 'delete_post') {
            $postId = $request->postInt('post_id', 0);
            $this->app->forum()->deletePost($postId);
            Session::flash('success', 'Beitrag wurde gelöscht.');
            return Response::redirect($this->app->forum()->findTopic($topicId) !== null
                ? 'index.php?route=forum-topic&id=' . $topicId
                : 'index.php?route=forum-board&id=' . $boardId);
        }
        if ($action === 'trash') {
            $cfg = $this->app->config();
            $trashBoardId = $cfg->getInt('forum_trash_board_id', 0);
            if ($cfg->getBool('forum_trash_enabled', true) && $trashBoardId > 0 && $this->app->forum()->moveTopic($topicId, $trashBoardId)) {
                $tStatus = $cfg->getString('forum_trash_status', 'closed');
                if ($tStatus === 'closed' || $tStatus === 'closed_unpin') {
                    $this->app->db()->update('forum_topics', ['is_locked' => 1], ['id' => $topicId]);
                }
                if ($tStatus === 'closed_unpin') {
                    $this->app->db()->update('forum_topics', ['is_pinned' => 0], ['id' => $topicId]);
                }
                Session::flash('success', 'Thema wurde in den Papierkorb verschoben.');
                return Response::redirect('index.php?route=forum-board&id=' . $boardId);
            }
            Session::flash('warning', 'Papierkorb-Forum ist nicht aktiviert oder nicht konfiguriert.');
            return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
        }
        if ($action === 'delete_topic') {
            $this->app->forum()->deleteTopic($topicId);
            $this->app->auth()->audit($this->app->auth()->id(), 'forum.topic_deleted', ['topic_id' => $topicId], $request->clientIp());
            Session::flash('success', 'Thema wurde gelöscht.');
            return Response::redirect('index.php?route=forum-board&id=' . $boardId);
        }

        return Response::redirect('index.php?route=forum-topic&id=' . $topicId);
    }

    /**
     * Löst Sichtbarkeit und Eltern-Kategorie (Name & ID) aller Foren-Boards in 1 Query auf.
     *
     * @return array<int, array{cat_id: int, cat_title: string, visible: bool}>
     */
    private function boardCategoryMap(): array
    {
        $rows = $this->app->db()->fetchAll(
            'SELECT id, parent_id, title, is_category, min_role_read FROM ' . $this->app->db()->table('forum_boards')
        );
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int)$r['id']] = $r;
        }
        $perms = $this->app->permissions();
        $viewer = $this->app->auth()->user();

        $out = [];
        foreach ($rows as $r) {
            $bid = (int)$r['id'];
            if (!empty($r['is_category'])) {
                continue;
            }
            $cur = $r;
            $allowed = true;
            $catId = 0;
            $catTitle = '';
            $guard = 0;
            while ($cur !== null && $guard++ < 12) {
                if (!$perms->hasMinRole($viewer, (string)$cur['min_role_read'])) {
                    $allowed = false;
                    break;
                }
                $pid = (int)($cur['parent_id'] ?? 0);
                if ($pid > 0 && isset($byId[$pid])) {
                    $parent = $byId[$pid];
                    if ($catTitle === '' || !empty($parent['is_category'])) {
                        $catId = (int)$parent['id'];
                        $catTitle = (string)$parent['title'];
                    }
                    $cur = $parent;
                } else {
                    $cur = null;
                }
            }
            $out[$bid] = [
                'cat_id' => $catId,
                'cat_title' => $catTitle,
                'visible' => $allowed,
            ];
        }
        return $out;
    }

    public function search(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $mode = $request->getString('mode', '');
        $isLatestMode = ($mode === 'latest' || $mode === '24h');
        if (!$isLatestMode && !$this->app->config()->getBool('forum_search_enabled', true) && !$this->app->auth()->can('forum.moderate')) {
            return $this->app->renderError(403, 'Forensuche deaktiviert', 'Die Forensuchfunktion ist derzeit deaktiviert.');
        }
        $query = $request->getString('q');
        $author = $request->getString('author');
        $authorExact = $request->getInt('author_exact', 0) === 1;
        $authorId = max(0, $request->getInt('author_id', 0));
        $scope = $request->getString('scope', 'both') === 'title' ? 'title' : 'both';
        $order = strtolower($request->getString('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $display = $request->getString('display', 'topics') === 'posts' ? 'posts' : 'topics';
        $boardId = $request->getInt('board', 0);

        $reqLimit = $request->getInt('limit', 15);
        $latestLimit = in_array($reqLimit, [10, 15, 25], true) ? $reqLimit : 15;

        $rawBoards = $request->get('boards', []);
        $selectedBoards = [];
        if (is_array($rawBoards)) {
            foreach ($rawBoards as $rb) {
                $ib = (int)$rb;
                if ($ib > 0) {
                    $selectedBoards[$ib] = $ib;
                }
            }
        }
        if ($boardId > 0) {
            $selectedBoards[$boardId] = $boardId;
        }
        $selectedBoardIds = array_values($selectedBoards);

        $catMap = $this->boardCategoryMap();
        $visibleBoardIds = [];
        foreach ($catMap as $bid => $meta) {
            if ($meta['visible']) {
                $visibleBoardIds[] = $bid;
            }
        }

        $results = [];
        $latestTopics = [];
        $didSearch = false;

        if ($isLatestMode) {
            if ($visibleBoardIds !== []) {
                $db = $this->app->db();
                $ft = $db->table('forum_topics');
                $fb = $db->table('forum_boards');
                $u = $db->table('users');
                $u2 = $db->table('users');
                $ph = \MyNextCMS\Core\Database::placeholders(count($visibleBoardIds));
                $where = "WHERE t.board_id IN ({$ph})";
                $params = $visibleBoardIds;
                if ($mode === '24h') {
                    $where .= ' AND COALESCE(NULLIF(t.last_post_at, 0), t.created_at) >= ?';
                    $params[] = time() - 86400;
                }
                $fetchLim = $mode === '24h' ? 50 : $latestLimit;
                $rows = $db->fetchAll(
                    "SELECT t.*, b.title AS board_title, b.min_role_read,
                            u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin,
                            u2.role_slug AS last_role_slug, u2.is_main_admin AS last_is_main_admin
                     FROM {$ft} t
                     INNER JOIN {$fb} b ON b.id = t.board_id
                     LEFT JOIN {$u} u ON u.id = t.author_id
                     LEFT JOIN {$u2} u2 ON u2.id = t.last_post_author_id
                     {$where}
                     ORDER BY COALESCE(NULLIF(t.last_post_at, 0), t.created_at) DESC, t.id DESC
                     LIMIT {$fetchLim}",
                    $params
                );
                foreach ($rows as $row) {
                    $bid = (int)$row['board_id'];
                    $row['cat_id'] = $catMap[$bid]['cat_id'] ?? 0;
                    $row['cat_title'] = $catMap[$bid]['cat_title'] ?? '';
                    $latestTopics[] = $row;
                }
            }
        } elseif (mb_strlen(trim($query)) >= 2 || mb_strlen(trim($author)) >= 2 || $authorId > 0) {
            $didSearch = true;
            $results = $this->app->forum()->searchAdvanced([
                'q' => $query,
                'author' => $author,
                'author_exact' => $authorExact,
                'author_id' => $authorId,
                'board_ids' => $selectedBoardIds,
                'scope' => $scope,
                'order' => $order,
                'display' => $display,
            ], $this->app->permissions(), $this->app->auth()->user(), 60);
            foreach ($results as &$r) {
                $r['snippet'] = Bbcode::toPlainText((string)$r['body'], 200);
                $bid = (int)($r['board_id'] ?? 0);
                $r['cat_id'] = $catMap[$bid]['cat_id'] ?? 0;
                $r['cat_title'] = $catMap[$bid]['cat_title'] ?? '';
            }
            unset($r);
        }

        $cfg = $this->app->config();
        $viewer = $this->app->auth()->user();
        $boardTree = $this->app->forum()->getBoardTree($this->app->permissions(), $viewer);
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $viewer);
        $boards = [];
        foreach ($boardTree as $grp) {
            foreach ($grp['boards'] as $b) {
                $boards[] = $b;
            }
        }

        return $this->app->renderPage('forum/search', array_merge([
            'pageTitle' => $mode === '24h' ? 'Aktive Themen (24 Std.) – Forum' : ($isLatestMode ? 'Neueste Themen – Forum' : 'Forensuche – Forum'),
            'mode' => $mode,
            'latestLimit' => $latestLimit,
            'query' => $query,
            'author' => $author,
            'authorExact' => $authorExact,
            'authorId' => $authorId,
            'scope' => $scope,
            'order' => $order,
            'display' => $display,
            'boardId' => $boardId,
            'selectedBoardIds' => $selectedBoardIds,
            'boards' => $boards,
            'boardTree' => $boardTree,
            'boardsCount' => $boardsCount,
            'postsPerPage' => max(5, min(100, $cfg->getInt('forum_posts_per_page', 15))),
            'hotAw' => max(1, $cfg->getInt('forum_hot_replies', 20)),
            'hotAr' => max(1, $cfg->getInt('forum_hot_views', 100)),
            'hasAnyUnread' => false,
            'didSearch' => $didSearch,
            'results' => $results,
            'latestTopics' => $latestTopics,
        ], $this->forumSharedMeta()));
    }

    public function stats(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $tab = strtolower(trim($request->getString('tab', 'unanswered')));
        $tabLabels = [
            'unanswered' => 'Ohne Antworten',
            'active' => 'Aktivste Themen',
            'views' => 'Meistgelesene Themen',
            'locked' => 'Geschlossene Themen',
            'newest' => 'Neueste Themen',
        ];
        if (!isset($tabLabels[$tab])) {
            $tab = 'unanswered';
        }

        $catMap = $this->boardCategoryMap();
        $visibleBoardIds = [];
        foreach ($catMap as $bid => $meta) {
            if ($meta['visible']) {
                $visibleBoardIds[] = $bid;
            }
        }

        $perPage = 15;
        $page = max(1, $request->getInt('page', 1));
        $totalTopics = 0;
        $topics = [];
        $paginationHtml = '';

        if ($visibleBoardIds !== []) {
            $db = $this->app->db();
            $ft = $db->table('forum_topics');
            $fb = $db->table('forum_boards');
            $u = $db->table('users');
            $u2 = $db->table('users');
            $ph = \MyNextCMS\Core\Database::placeholders(count($visibleBoardIds));
            $where = "WHERE t.board_id IN ({$ph})";
            $orderSql = 'COALESCE(NULLIF(t.last_post_at, 0), t.created_at) DESC, t.id DESC';

            if ($tab === 'unanswered') {
                $where .= ' AND t.replies_count = 0';
            } elseif ($tab === 'active') {
                $orderSql = 't.replies_count DESC, COALESCE(NULLIF(t.last_post_at, 0), t.created_at) DESC';
            } elseif ($tab === 'views') {
                $orderSql = 't.views_count DESC, COALESCE(NULLIF(t.last_post_at, 0), t.created_at) DESC';
            } elseif ($tab === 'locked') {
                $where .= ' AND t.is_locked = 1';
            }

            $totalTopics = (int)($db->fetchValue("SELECT COUNT(*) FROM {$ft} t {$where}", $visibleBoardIds) ?? 0);
            $pagination = new Pagination($totalTopics, $perPage, $page);
            $paginationHtml = $pagination->renderClassic('index.php?route=forum-stats&tab=' . rawurlencode($tab), 10);

            $rows = $db->fetchAll(
                "SELECT t.*, b.title AS board_title,
                        u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin,
                        u2.role_slug AS last_role_slug, u2.is_main_admin AS last_is_main_admin
                 FROM {$ft} t
                 INNER JOIN {$fb} b ON b.id = t.board_id
                 LEFT JOIN {$u} u ON u.id = t.author_id
                 LEFT JOIN {$u2} u2 ON u2.id = t.last_post_author_id
                 {$where}
                 ORDER BY {$orderSql}
                 LIMIT {$perPage} OFFSET {$pagination->offset}",
                $visibleBoardIds
            );
            foreach ($rows as $row) {
                $bid = (int)$row['board_id'];
                $row['cat_id'] = $catMap[$bid]['cat_id'] ?? 0;
                $row['cat_title'] = $catMap[$bid]['cat_title'] ?? '';
                $topics[] = $row;
            }
        }

        $cfg = $this->app->config();
        $viewer = $this->app->auth()->user();
        $boardTree = $this->app->forum()->getBoardTree($this->app->permissions(), $viewer);
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $viewer);

        return $this->app->renderPage('forum/stats', array_merge([
            'pageTitle' => 'Forum-Statistik – ' . $tabLabels[$tab],
            'tab' => $tab,
            'tabLabels' => $tabLabels,
            'tabTitle' => $tabLabels[$tab],
            'topics' => $topics,
            'totalTopics' => $totalTopics,
            'paginationHtml' => $paginationHtml,
            'boardTree' => $boardTree,
            'boardsCount' => $boardsCount,
            'postsPerPage' => max(5, min(100, $cfg->getInt('forum_posts_per_page', 15))),
            'hasAnyUnread' => false,
        ], $this->forumSharedMeta()));
    }

    public function favorites(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $user = $this->app->auth()->user();
        if ($user === null) {
            Session::flash('warning', 'Bitte melden Sie sich an, um Ihre Foren-Favoriten anzuzeigen.');
            return Response::redirect('index.php?route=login');
        }

        $uid = (int)$user['id'];
        if ($request->isPost()) {
            $topicId = $request->postInt('topic_id', 0);
            $favAction = $request->postString('fav_action', 'remove');
            if ($topicId > 0 && $this->app->forumExtras()->isFavorite($uid, $topicId)) {
                if ($favAction === 'toggle_notify') {
                    $nowOn = $this->app->forumExtras()->toggleFavoriteNotify($uid, $topicId);
                    Session::flash('success', $nowOn
                        ? 'Benachrichtigung bei neuen Antworten wurde aktiviert.'
                        : 'Benachrichtigung bei neuen Antworten wurde deaktiviert.');
                } else {
                    $this->app->forumExtras()->toggleFavorite($uid, $topicId);
                    Session::flash('success', 'Thema wurde aus Ihren Favoriten entfernt.');
                }
            }
            return Response::redirect('index.php?route=forum-favorites');
        }

        $catMap = $this->boardCategoryMap();
        $raw = $this->app->forumExtras()->listFavorites($uid);
        $visible = [];
        foreach ($raw as $row) {
            $bid = (int)$row['board_id'];
            if (!empty($catMap[$bid]['visible'])) {
                $row['cat_id'] = $catMap[$bid]['cat_id'] ?? 0;
                $row['cat_title'] = $catMap[$bid]['cat_title'] ?? '';
                $visible[] = $row;
            }
        }

        $cfg = $this->app->config();
        $boardTree = $this->app->forum()->getBoardTree($this->app->permissions(), $user);
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $user);

        return $this->app->renderPage('forum/favorites', array_merge([
            'pageTitle' => 'favorisierte Themen – Forum',
            'favorites' => $visible,
            'boardTree' => $boardTree,
            'boardsCount' => $boardsCount,
            'postsPerPage' => max(5, min(100, $cfg->getInt('forum_posts_per_page', 15))),
            'hotAw' => max(1, $cfg->getInt('forum_hot_replies', 20)),
            'hotAr' => max(1, $cfg->getInt('forum_hot_views', 100)),
            'hasAnyUnread' => false,
        ], $this->forumSharedMeta()));
    }

    public function markAllRead(Request $request): Response
    {
        $uid = $this->app->auth()->id();
        if ($uid > 0) {
            $count = $this->app->forumExtras()->markAllRead($uid);
            Session::flash('success', sprintf('Alle Foren wurden als gelesen markiert (%d Themen).', $count));
        }
        return Response::redirect('index.php?route=forum');
    }

    public function topUsers(Request $request): Response
    {
        if (($closed = $this->forumClosedResponse()) !== null) {
            return $closed;
        }
        $perPage = 20;
        $page = max(1, $request->getInt('page', 1));
        $totalUsers = $this->app->forumExtras()->countTopPosters();
        $pagination = new Pagination($totalUsers, $perPage, $page);
        $topPosters = $this->app->forumExtras()->topPosters($this->app->forum(), $perPage, $pagination->offset);

        $viewer = $this->app->auth()->user();
        $boardTree = $this->app->forum()->getBoardTree($this->app->permissions(), $viewer);
        $boardsCount = $this->app->forum()->countVisibleBoards($this->app->permissions(), $viewer);

        return $this->app->renderPage('forum/top_users', array_merge([
            'pageTitle' => 'Foren-Topbenutzer – Forum',
            'topPosters' => $topPosters,
            'totalUsers' => $totalUsers,
            'paginationHtml' => $pagination->renderClassic('index.php?route=forum-top-users', 10),
            'boardTree' => $boardTree,
            'boardsCount' => $boardsCount,
            'hasAnyUnread' => false,
        ], $this->forumSharedMeta()));
    }
}
