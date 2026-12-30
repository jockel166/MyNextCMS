<?php
declare(strict_types=1);

namespace MyNextCMS\Admin;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Session;

/**
 * ACP-Controller für die Forenverwaltung (Kategorien/Boards, Präfixe & Forenränge).
 */
final class ForumAdminController
{
    public function __construct(
        private readonly AdminApp $admin
    ) {
    }

    public function info(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost() && $request->postString('info_action') === 'recount_all') {
            $res = $app->forum()->recountAll();
            $app->auth()->audit($app->auth()->id(), 'acp.forum_recount', $res, $request->clientIp());
            Session::flash('success', sprintf('Foren-Zähler wurden neu berechnet (%d Themen, %d Boards).', $res['topics'], $res['boards']));
            return Response::redirect('index.php?route=forum-info');
        }

        return $this->admin->render('forum/info', [
            'pageTitle' => 'Foren: Foreninformationen & Wartung',
            'info' => $app->forum()->adminInfo(),
        ]);
    }

    public function polls(Request $request): Response
    {
        $app = $this->admin->app();
        $roles = $app->roles()->all();

        if ($request->isPost()) {
            $action = $request->postString('poll_action');
            $pollId = $request->postInt('poll_id', 0);

            if ($action === 'close' && $app->forum()->closePoll($pollId)) {
                $app->auth()->audit($app->auth()->id(), 'acp.forum_poll_closed', ['poll_id' => $pollId], $request->clientIp());
                Session::flash('success', 'Forenumfrage wurde geschlossen.');
            } elseif ($action === 'reopen' && $app->forum()->reopenPoll($pollId)) {
                $app->auth()->audit($app->auth()->id(), 'acp.forum_poll_reopened', ['poll_id' => $pollId], $request->clientIp());
                Session::flash('success', 'Forenumfrage wurde wieder geöffnet.');
            } elseif ($action === 'hide_results' && $app->forum()->setPollHideResults($pollId, true)) {
                $app->auth()->audit($app->auth()->id(), 'acp.forum_poll_hide_results', ['poll_id' => $pollId], $request->clientIp());
                Session::flash('success', 'Ergebnis der Forenumfrage wird nun versteckt.');
            } elseif ($action === 'show_results' && $app->forum()->setPollHideResults($pollId, false)) {
                $app->auth()->audit($app->auth()->id(), 'acp.forum_poll_show_results', ['poll_id' => $pollId], $request->clientIp());
                Session::flash('success', 'Ergebnis der Forenumfrage ist wieder sichtbar.');
            } elseif (str_starts_with($action, 'set_role:')) {
                $targetRole = substr($action, 9);
                if (isset($roles[$targetRole]) && $app->forum()->setPollMinRole($pollId, $targetRole)) {
                    $app->auth()->audit($app->auth()->id(), 'acp.forum_poll_role', ['poll_id' => $pollId, 'min_role' => $targetRole], $request->clientIp());
                    Session::flash('success', 'Mindeststatus der Forenumfrage wurde auf „' . (string)$roles[$targetRole]['label'] . '“ gesetzt.');
                }
            } elseif ($action === 'reset' && $app->forum()->resetPollVotes($pollId)) {
                $app->auth()->audit($app->auth()->id(), 'acp.forum_poll_reset', ['poll_id' => $pollId], $request->clientIp());
                Session::flash('warning', 'Alle Stimmen der Forenumfrage wurden zurückgesetzt.');
            } elseif ($action === 'delete' && $app->forum()->deletePoll($pollId)) {
                $app->auth()->audit($app->auth()->id(), 'acp.forum_poll_deleted', ['poll_id' => $pollId], $request->clientIp());
                Session::flash('success', 'Forenumfrage wurde dauerhaft gelöscht.');
            }

            return Response::redirect('index.php?route=forum-polls');
        }

        return $this->admin->render('forum/polls', [
            'pageTitle' => 'Foren: Umfragen verwalten',
            'polls' => $app->forum()->listAllPolls(),
            'roles' => $roles,
        ]);
    }

    public function boards(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('board_action');
            try {
                if ($action === 'create') {
                    $teaserPath = $this->resolveForumTeaserUpload($request, $request->postString('existing_teaser_image'));
                    $parentId = $request->postInt('parent_id', 0);
                    $allowTopics = $request->post('allow_topics') !== null ? ($request->postString('allow_topics', '1') === '1') : !$request->postBool('is_category');
                    $isCategory = $request->post('is_category') !== null ? $request->postBool('is_category') : ($parentId === 0 && !$allowTopics);
                    $settings = $this->extractBoardSettings($request, $allowTopics);
                    $app->forum()->createBoard(
                        $request->postString('title'),
                        $request->postString('description'),
                        $parentId,
                        $isCategory,
                        $request->postString('min_role_read', 'guest'),
                        $request->postString('min_role_post', 'user'),
                        $request->postInt('sorting', 10),
                        $request->postBool('is_locked'),
                        $teaserPath,
                        $settings
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.forum_board_created', ['title' => $request->postString('title')], $request->clientIp());
                    Session::flash('success', 'Foren-Kategorie / Board wurde angelegt.');
                } elseif ($action === 'update') {
                    $bid = $request->postInt('id', 0);
                    if ($bid > 0 && $request->postBool('delete_confirm')) {
                        $app->forum()->deleteBoard($bid);
                        $app->auth()->audit($app->auth()->id(), 'acp.forum_board_deleted', ['id' => $bid], $request->clientIp());
                        Session::flash('success', 'Board (inkl. Themen) wurde gelöscht.');
                        return Response::redirect('index.php?route=forum-boards');
                    }
                    $existing = $app->forum()->findBoard($bid);
                    if ($existing === null) {
                        throw new \RuntimeException('Board nicht gefunden.');
                    }
                    if ($request->postBool('duplicate_confirm')) {
                        $copyId = $app->forum()->duplicateBoard($bid);
                        $app->auth()->audit($app->auth()->id(), 'acp.forum_board_duplicated', ['source_id' => $bid, 'copy_id' => $copyId], $request->clientIp());
                        Session::flash('success', 'Foren-Kategorie / Board wurde dupliziert.');
                        return Response::redirect('index.php?route=forum-boards&edit=' . $copyId);
                    }
                    $baseTeaser = $request->postBool('remove_teaser_image')
                        ? ''
                        : ($request->post('existing_teaser_image') !== null
                            ? $request->postString('existing_teaser_image')
                            : (string)($existing['teaser_image'] ?? ''));
                    $teaserPath = $this->resolveForumTeaserUpload($request, $baseTeaser);
                    $parentId = $request->postInt('parent_id', 0);
                    $allowTopics = $request->post('allow_topics') !== null ? ($request->postString('allow_topics', '1') === '1') : !$request->postBool('is_category');
                    $isCategory = $request->post('is_category') !== null ? $request->postBool('is_category') : ($parentId === 0 && !$allowTopics);
                    $settings = $request->post('settings_present') !== null
                        ? $this->extractBoardSettings($request, $allowTopics)
                        : null;

                    if (!$app->forum()->updateBoard(
                        $bid,
                        $request->postString('title'),
                        $request->postString('description'),
                        $parentId,
                        $isCategory,
                        $request->postString('min_role_read', 'guest'),
                        $request->postString('min_role_post', 'user'),
                        $request->postInt('sorting', 10),
                        $request->postBool('is_locked'),
                        $teaserPath,
                        $settings
                    )) {
                        throw new \RuntimeException('Board nicht gefunden.');
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.forum_board_updated', ['id' => $bid], $request->clientIp());
                    Session::flash('success', 'Foren-Kategorie / Board wurde aktualisiert.');
                    return Response::redirect('index.php?route=forum-boards&edit=' . $bid);
                } elseif ($action === 'toggle_lock') {
                    $app->forum()->toggleBoardLock($request->postInt('id', 0));
                    Session::flash('success', 'Sperr-Status wurde umgeschaltet.');
                } elseif ($action === 'toggle_polls') {
                    $bid = $request->postInt('id', 0);
                    $nextState = $app->forum()->toggleBoardPolls($bid);
                    if ($nextState !== null) {
                        $app->auth()->audit($app->auth()->id(), 'acp.forum_board_polls_toggled', ['id' => $bid, 'allow_polls' => $nextState], $request->clientIp());
                        Session::flash('success', $nextState ? 'Forenumfragen wurden für dieses Forum aktiviert.' : 'Forenumfragen wurden für dieses Forum deaktiviert.');
                    }
                } elseif ($action === 'delete') {
                    $app->forum()->deleteBoard($request->postInt('id', 0));
                    $app->auth()->audit($app->auth()->id(), 'acp.forum_board_deleted', ['id' => $request->postInt('id', 0)], $request->clientIp());
                    Session::flash('success', 'Board (inkl. Themen) wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=forum-boards');
        }

        $all = $app->forum()->listAllBoards();
        $categories = array_values(array_filter($all, static fn(array $b): bool => !empty($b['is_category'])));
        $editId = $request->getInt('edit', 0);
        $tab = $request->getString('tab', '');
        $editBoard = $editId > 0 ? $app->forum()->findBoard($editId) : null;
        $showForm = ($editBoard !== null) || ($tab === 'new');

        $availableIcons = array_merge(
            \MyNextCMS\Models\Forum::listForumTeaserImages(),
            \MyNextCMS\Models\Content::listCategoryImages(),
            \MyNextCMS\Models\Content::listBuiltinCategoryIcons()
        );

        $allBoardSettings = [];
        foreach ($all as $bRow) {
            $allBoardSettings[(int)$bRow['id']] = \MyNextCMS\Models\Forum::decodeBoardSettings($bRow);
        }
        $boardSettings = $editBoard !== null
            ? \MyNextCMS\Models\Forum::decodeBoardSettings($editBoard)
            : \MyNextCMS\Models\Forum::decodeBoardSettings([]);
        $allUsers = $app->db()->fetchAll(
            'SELECT id, username, role_slug FROM ' . $app->db()->table('users') . ' ORDER BY username ASC LIMIT 500'
        );

        return $this->admin->render('forum/boards', [
            'pageTitle' => $showForm
                ? ($editBoard !== null ? 'Forum: Kategorie bearbeiten' : 'Forum: Kategorie hinzufügen')
                : 'Forum: Kategorie Übersicht',
            'boards' => $all,
            'categories' => $categories,
            'editBoard' => $editBoard,
            'showForm' => $showForm,
            'boardSettings' => $boardSettings,
            'allBoardSettings' => $allBoardSettings,
            'prefixes' => $app->forum()->listPrefixes(null),
            'allUsers' => $allUsers,
            'availableIcons' => $availableIcons,
            'roles' => $app->roles()->all(),
        ]);
    }

    /** @return array<string, mixed> */
    private function extractBoardSettings(Request $request, bool $allowTopics): array
    {
        $subDisplay = $request->postString('subboard_display', 'full');
        if (!in_array($subDisplay, ['hide', 'full', 'short'], true)) {
            $subDisplay = 'full';
        }
        $toInts = static function (mixed $raw): array {
            if (!is_array($raw)) {
                return [];
            }
            $out = [];
            foreach ($raw as $v) {
                $iv = (int)$v;
                if ($iv > 0) {
                    $out[] = $iv;
                }
            }
            return array_values(array_unique($out));
        };

        return [
            'show_description' => $request->postString('show_description', '1') === '1',
            'subboard_display' => $subDisplay,
            'min_role_topic' => $request->postString('min_role_topic', $request->postString('min_role_post', 'user')),
            'moderator_ids' => $toInts($request->post('moderator_ids', [])),
            'allowed_user_ids' => $toInts($request->post('allowed_user_ids', [])),
            'prefix_ids' => $toInts($request->post('prefix_ids', [])),
            'allow_topics' => $allowTopics,
            'allow_attachments' => $request->postString('allow_attachments', '1') === '1',
            'min_role_attachments' => $request->postString('min_role_attachments', 'user'),
            'allow_polls' => $request->postString('allow_polls', '1') === '1',
            'min_role_polls' => $request->postString('min_role_polls', 'user'),
            'hot_replies' => max(1, min(10000, $request->postInt('hot_replies', 20))),
            'hot_views' => max(1, min(100000, $request->postInt('hot_views', 150))),
            'topics_per_page' => max(5, min(200, $request->postInt('topics_per_page', 20))),
            'posts_per_page' => max(5, min(200, $request->postInt('posts_per_page', 15))),
        ];
    }

    private function resolveForumTeaserUpload(Request $request, string $fallbackPath): string
    {
        $file = $request->file('teaser_image_file');
        if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->admin->app()->uploader()->uploadImage($file, 'forum_teasers', 2 * 1024 * 1024, 512, 512, 'ft');
            if (!$up['ok']) {
                throw new \RuntimeException((string)($up['error'] ?? 'Forum-Teaserbild-Upload fehlgeschlagen.'));
            }
            return (string)($up['relative_path'] ?? '');
        }
        return trim($fallbackPath);
    }

    public function prefixes(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('prefix_action');
            try {
                if ($action === 'create') {
                    $app->forum()->createPrefix(
                        $request->postString('label'),
                        $request->postString('color_hex', '147a42'),
                        $request->postInt('board_id', 0),
                        $request->postInt('sorting', 10)
                    );
                    Session::flash('success', 'Themen-Präfix wurde angelegt.');
                } elseif ($action === 'update') {
                    $pid = $request->postInt('id', 0);
                    if (!$app->forum()->updatePrefix(
                        $pid,
                        $request->postString('label'),
                        $request->postString('color_hex', '147a42'),
                        $request->postInt('board_id', 0),
                        $request->postInt('sorting', 10)
                    )) {
                        throw new \RuntimeException('Präfix nicht gefunden.');
                    }
                    Session::flash('success', 'Themen-Präfix wurde aktualisiert.');
                    return Response::redirect('index.php?route=forum-prefixes&edit=' . $pid);
                } elseif ($action === 'delete') {
                    $app->forum()->deletePrefix($request->postInt('id', 0));
                    Session::flash('success', 'Präfix wurde entfernt.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=forum-prefixes');
        }

        $boards = array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
        $editId = $request->getInt('edit', 0);

        return $this->admin->render('forum/prefixes', [
            'pageTitle' => 'Forum: Themen-Präfixe',
            'prefixes' => $app->forum()->listPrefixes(),
            'editPrefix' => $editId > 0 ? $app->forum()->findPrefix($editId) : null,
            'boards' => $boards,
        ]);
    }

    public function ranks(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('rank_action');
            try {
                if ($action === 'create') {
                    $imgPath = $this->resolveRankImageUpload($request, $request->postString('image_path'));
                    $app->forum()->createRank(
                        $request->postString('title'),
                        $request->postInt('min_posts', 0),
                        $request->postString('badge_color', '147a42'),
                        $request->postInt('sorting', 10),
                        $imgPath
                    );
                    Session::flash('success', 'Forenrang wurde angelegt.');
                } elseif ($action === 'update') {
                    $rid = $request->postInt('id', 0);
                    $existingRank = $app->forum()->findRank($rid);
                    if ($existingRank === null) {
                        throw new \RuntimeException('Forenrang nicht gefunden.');
                    }
                    $baseImg = $request->post('image_path') !== null
                        ? $request->postString('image_path')
                        : (string)($existingRank['image_path'] ?? '');
                    $imgPath = $this->resolveRankImageUpload($request, $baseImg);
                    if (!$app->forum()->updateRank(
                        $rid,
                        $request->postString('title'),
                        $request->postInt('min_posts', 0),
                        $request->postString('badge_color', (string)($existingRank['badge_color'] ?? '147a42')),
                        $request->postInt('sorting', (int)($existingRank['sorting'] ?? 10)),
                        $imgPath
                    )) {
                        throw new \RuntimeException('Forenrang nicht gefunden.');
                    }
                    Session::flash('success', 'Forenrang wurde aktualisiert.');
                    return Response::redirect('index.php?route=forum-ranks');
                } elseif ($action === 'delete') {
                    $app->forum()->deleteRank($request->postInt('id', 0));
                    Session::flash('success', 'Forenrang wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=forum-ranks');
        }

        $editId = $request->getInt('edit', 0);

        return $this->admin->render('forum/ranks', [
            'pageTitle' => 'Forum: Forenränge',
            'ranks' => $app->forum()->listRanks(),
            'editRank' => $editId > 0 ? $app->forum()->findRank($editId) : null,
        ]);
    }

    private function resolveRankImageUpload(Request $request, string $fallbackPath): string
    {
        $file = $request->file('rank_image_file');
        if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->admin->app()->uploader()->uploadImage($file, 'ranks', 1024 * 1024, 320, 120, 'rank');
            if (!$up['ok']) {
                throw new \RuntimeException((string)($up['error'] ?? 'Ranggrafik-Upload fehlgeschlagen.'));
            }
            return (string)($up['relative_path'] ?? '');
        }
        return trim($fallbackPath);
    }

    public function notices(Request $request): Response
    {
        $app = $this->admin->app();

        if ($request->isPost()) {
            $action = $request->postString('notice_action');
            try {
                $startsAt = trim($request->postString('starts_at_input')) !== ''
                    ? max(0, (int)(strtotime($request->postString('starts_at_input')) ?: 0))
                    : 0;
                $endsAt = trim($request->postString('ends_at_input')) !== ''
                    ? max(0, (int)(strtotime($request->postString('ends_at_input')) ?: 0))
                    : 0;

                if ($action === 'create') {
                    $showOnIndex = $request->post('show_on_index') === null ? true : $request->postBool('show_on_index');
                    $app->forumExtras()->createNotice(
                        $request->postString('title'),
                        $request->postString('body'),
                        $request->postInt('board_id', 0),
                        $request->postString('style_type', 'info'),
                        $startsAt,
                        $endsAt,
                        $request->postString('target_url'),
                        $showOnIndex
                    );
                    $app->auth()->audit($app->auth()->id(), 'acp.forum_notice_created', ['title' => $request->postString('title')], $request->clientIp());
                    Session::flash('success', 'Foren-Ankündigung wurde angelegt.');
                } elseif ($action === 'update') {
                    $nid = $request->postInt('id', 0);
                    $isActive = $request->post('is_active') === null ? true : $request->postBool('is_active');
                    $showOnIndex = $request->post('show_on_index') === null ? null : $request->postBool('show_on_index');
                    $targetUrl = $request->post('target_url') === null ? null : $request->postString('target_url');
                    if (!$app->forumExtras()->updateNotice(
                        $nid,
                        $request->postString('title'),
                        $request->postString('body'),
                        $request->postInt('board_id', 0),
                        $request->postString('style_type', 'info'),
                        $startsAt,
                        $endsAt,
                        $isActive,
                        $targetUrl,
                        $showOnIndex
                    )) {
                        throw new \RuntimeException('Foren-Ankündigung nicht gefunden.');
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.forum_notice_updated', ['id' => $nid], $request->clientIp());
                    Session::flash('success', 'Foren-Ankündigung wurde aktualisiert.');
                    return Response::redirect('index.php?route=forum-notices&edit=' . $nid);
                } elseif ($action === 'toggle') {
                    $app->forumExtras()->toggleNotice($request->postInt('id', 0));
                    Session::flash('success', 'Status der Ankündigung wurde geändert.');
                } elseif ($action === 'delete') {
                    $app->forumExtras()->deleteNotice($request->postInt('id', 0));
                    Session::flash('success', 'Foren-Ankündigung wurde gelöscht.');
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=forum-notices');
        }

        $boards = array_values(array_filter($app->forum()->listAllBoards(), static fn(array $b): bool => empty($b['is_category'])));
        $editId = $request->getInt('edit', 0);
        $tab = $request->getString('tab', '');
        $editNotice = $editId > 0 ? $app->forumExtras()->findNotice($editId) : null;
        $showForm = ($editNotice !== null) || ($tab === 'new');

        return $this->admin->render('forum/notices', [
            'pageTitle' => $showForm
                ? ($editNotice !== null ? 'Foreninformationen: Bearbeiten' : 'Foreninformationen: Neue Information erstellen')
                : 'Übersicht Foreninformationen',
            'notices' => $app->forumExtras()->listAllNotices(),
            'editNotice' => $editNotice,
            'showForm' => $showForm,
            'boards' => $boards,
            'authorFallback' => (string)($app->auth()->user()['username'] ?? 'Admin'),
        ]);
    }

    public function smilies(Request $request): Response
    {
        $app = $this->admin->app();
        $rawPopupMap = $app->config()->get('smilies_popup_ids', []);
        $popupIds = is_array($rawPopupMap) ? array_values(array_unique(array_map('intval', $rawPopupMap))) : [];

        if ($request->isPost()) {
            $action = $request->postString('smiley_action');
            try {
                $imgPath = $request->postString('image_path');
                $upFile = $request->file('smiley_image_file');
                if ($upFile !== null && (int)($upFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $up = $app->uploader()->uploadImage($upFile, 'smilies', 512 * 1024, 128, 128, 'sm');
                    if (!$up['ok']) {
                        throw new \RuntimeException((string)($up['error'] ?? 'Smilie-Upload fehlgeschlagen.'));
                    }
                    $imgPath = (string)($up['relative_path'] ?? '');
                }

                $displayMode = $request->postString('display_mode', 'inline') === 'popup' ? 'popup' : 'inline';

                if ($action === 'create') {
                    $newId = $app->forumExtras()->createSmiley(
                        $request->postString('code'),
                        $request->postString('symbol'),
                        $request->postString('label'),
                        $imgPath,
                        $request->postInt('sorting', 100)
                    );
                    if ($displayMode === 'popup' && $newId > 0) {
                        $popupIds[] = $newId;
                        $app->config()->save($app->db(), 'smilies_popup_ids', array_values(array_unique($popupIds)), 'forum');
                    }
                    $app->auth()->audit($app->auth()->id(), 'acp.smiley_created', ['code' => $request->postString('code')], $request->clientIp());
                    Session::flash('success', 'Smilie wurde angelegt.');
                } elseif ($action === 'update') {
                    $sid = $request->postInt('id', 0);
                    if (!$app->forumExtras()->updateSmiley(
                        $sid,
                        $request->postString('code'),
                        $request->postString('symbol'),
                        $request->postString('label'),
                        $imgPath,
                        $request->postInt('sorting', 100)
                    )) {
                        throw new \RuntimeException('Smilie nicht gefunden.');
                    }
                    $popupIds = array_values(array_filter($popupIds, static fn(int $v): bool => $v !== $sid));
                    if ($displayMode === 'popup') {
                        $popupIds[] = $sid;
                    }
                    $app->config()->save($app->db(), 'smilies_popup_ids', $popupIds, 'forum');
                    Session::flash('success', 'Smilie wurde aktualisiert.');
                    return Response::redirect('index.php?route=smilies&edit=' . $sid);
                } elseif ($action === 'seed_defaults') {
                    $cnt = $app->forumExtras()->seedDefaultSmilies();
                    Session::flash('success', $cnt > 0 ? $cnt . ' Standard-Smilies wurden importiert.' : 'Smilies sind bereits vorhanden.');
                } elseif ($action === 'delete') {
                    $delId = $request->postInt('id', 0);
                    if ($delId > 0) {
                        $app->forumExtras()->deleteSmiley($delId);
                        $popupIds = array_values(array_filter($popupIds, static fn(int $v): bool => $v !== $delId));
                        $app->config()->save($app->db(), 'smilies_popup_ids', $popupIds, 'forum');
                        Session::flash('success', 'Smilie wurde gelöscht.');
                    }
                }
            } catch (\Throwable $ex) {
                Session::flash('danger', $ex->getMessage());
            }
            return Response::redirect('index.php?route=smilies');
        }

        $editId = $request->getInt('edit', 0);
        $isNew = $request->getString('tab') === 'new';
        $editSmiley = $editId > 0 ? $app->forumExtras()->findSmiley($editId) : null;
        $mode = ($isNew || $editSmiley !== null) ? 'form' : 'list';

        return $this->admin->render('forum/smilies', [
            'pageTitle' => $mode === 'form' ? ($editSmiley !== null ? 'Smilie Bearbeiten' : 'Smilie Erstellen') : 'Smilies verwalten',
            'mode' => $mode,
            'smilies' => $app->forumExtras()->listSmilies(false),
            'editSmiley' => $editSmiley,
            'popupIds' => $popupIds,
        ]);
    }
}
