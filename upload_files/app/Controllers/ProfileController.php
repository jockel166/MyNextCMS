<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use InvalidArgumentException;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Models\User;

/**
 * Frontend-Profil-, Mitgliederliste- & Persönlicher-Bereich-Controller.
 */
final class ProfileController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    /**
     * Öffentliche Mitgliederliste mit Suche, Rollenfilter & dynamischen Statusfarben.
     */
    public function members(Request $request): Response
    {
        $minRole = $this->app->config()->getString('member_view_min_role', $this->app->config()->getBool('member_list_public', true) ? 'guest' : 'user');
        if (!$this->app->auth()->hasMinRole($minRole)) {
            return $this->app->renderError(403, 'Mitgliederliste geschützt', 'Bitte melden Sie sich mit dem erforderlichen Benutzerstatus an, um die Mitgliederliste einzusehen.');
        }

        $search = $request->getString('q');
        $roleFilter = $request->getString('role');
        $letter = strtoupper(trim($request->getString('letter')));
        if (!preg_match('/^[A-Z]$/', $letter)) {
            $letter = '';
        }
        $gender = strtolower(trim($request->getString('gender')));
        if (!in_array($gender, ['m', 'w', 'd'], true)) {
            $gender = '';
        }
        $region = trim($request->getString('region'));
        $sort = $request->getString('sort', 'username');
        if (!in_array($sort, ['username', 'online', 'joined'], true)) {
            $sort = 'username';
        }
        $dir = strtolower($request->getString('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = max(1, $request->getInt('page', 1));
        $perPage = max(10, min(100, $this->app->config()->getInt('member_per_page', 35)));

        $result = $this->app->users()->listMembers($search, $roleFilter, $page, $perPage, $letter, $gender, $region, $sort, $dir);
        $totalPages = max(1, (int)ceil($result['total'] / $perPage));

        if ($request->getInt('picker', 0) === 1) {
            $target = preg_replace('/[^a-zA-Z0-9_\-]/', '', $request->getString('target', 'mncPmTo'));
            $e = static fn(mixed $v): string => Security::escape($v);
            $viewer = $this->app->auth()->user();
            $friendsList = $viewer !== null ? $this->app->users()->listFriends((int)$viewer['id']) : [];

            $friendOpts = '<option value="">Freund wählen:</option>';
            foreach ($friendsList as $fr) {
                $fn = (string)($fr['username'] ?? '');
                if ($fn !== '') {
                    $friendOpts .= '<option value="' . $e($fn) . '">' . $e($fn) . '</option>';
                }
            }

            $searchClean = trim($search);
            $resultsHtml = '';
            if ($searchClean !== '') {
                if (mb_strlen($searchClean) < 2) {
                    $resultsHtml = '<div class="res-msg">Bitte mindestens 2 Buchstaben eingeben.</div>';
                } elseif ($result['items'] === []) {
                    $resultsHtml = '<div class="res-msg">Keine passenden Benutzer gefunden.</div>';
                } else {
                    $resultsHtml = '<div class="res-list">';
                    foreach ($result['items'] as $mb) {
                        $un = (string)$mb['username'];
                        $jsUn = json_encode($un, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        $resultsHtml .= '<button type="button" class="res-item" onclick=\'pickUser(' . $jsUn . ')\'>'
                            . '<strong>' . $e($un) . '</strong>'
                            . '<span>' . $e((string)($mb['role_label'] ?? $mb['role_slug'] ?? 'Benutzer')) . '</span>'
                            . '</button>';
                    }
                    $resultsHtml .= '</div>';
                }
            }

            $popupHtml = '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
                . '<title>Benutzer suchen</title>'
                . '<style>*{box-sizing:border-box}body{font-family:system-ui,-apple-system,Segoe UI,sans-serif;margin:0;padding:18px;background:#dce7df;color:#1e293b;font-size:13px;}'
                . '.card{background:#fff;border-radius:10px;border-top:3px solid #167a32;box-shadow:0 6px 20px rgba(0,0,0,0.08);padding:12px;max-width:460px;margin:0 auto;}'
                . '.box{border:1px solid #d2dfd6;border-radius:6px;overflow:hidden;}'
                . '.hd{display:flex;justify-content:space-between;align-items:center;padding:9px 12px;background:linear-gradient(180deg,#e9f3ec,#d8e9dd);border-bottom:1px solid #c9dbce;color:#14532d;font-weight:800;font-size:14px;}'
                . '.hd a{font-size:12px;font-weight:700;color:#14532d;text-decoration:none;}.hd a:hover{text-decoration:underline;}'
                . '.row{display:grid;grid-template-columns:165px minmax(0,1fr);border-bottom:1px solid #e7efe9;}'
                . '.lbl{padding:11px 12px;background:#ffffff;font-weight:700;font-size:12.5px;border-right:1px solid #e7efe9;}'
                . '.val{padding:10px 12px;background:#f4f7f5;display:flex;flex-direction:column;gap:8px;}'
                . 'input,select{width:100%;padding:7px 9px;border:1px solid #c5d2c9;border-radius:5px;font:inherit;font-size:13px;background:#fff;color:#1e293b;}'
                . 'button.go{align-self:flex-start;background:#1d8a3a;color:#fff;border:1px solid #146c2b;border-radius:5px;padding:6px 15px;font-weight:700;font-size:13px;cursor:pointer;}'
                . 'button.go:hover{background:#16712e;}'
                . '.ft{height:24px;background:linear-gradient(180deg,#e6f1e9,#d7e8dc);border-top:1px solid #c9dbce;}'
                . '.res-msg{padding:8px 12px;font-size:12px;color:#64748b;background:#fff;border-bottom:1px solid #e7efe9;}'
                . '.res-list{max-height:170px;overflow-y:auto;background:#fff;border-bottom:1px solid #e7efe9;}'
                . '.res-item{display:flex;justify-content:space-between;align-items:center;width:100%;padding:7px 12px;border:0;border-bottom:1px solid #eef3ef;background:#fff;cursor:pointer;text-align:left;font:inherit;font-size:12.5px;}'
                . '.res-item:hover{background:#e7f4eb;}.res-item strong{color:#15803d;}.res-item span{color:#64748b;font-size:11.5px;}</style></head><body>'
                . '<div class="card"><div class="box">'
                . '<div class="hd"><span>Benutzer suchen</span><a href="#" onclick="window.close();return false;">[ Fenster schließen ]</a></div>'
                . '<form method="get" action="index.php" style="margin:0;">'
                . '<input type="hidden" name="route" value="members"><input type="hidden" name="picker" value="1"><input type="hidden" name="target" value="' . $e($target) . '">'
                . '<div class="row"><div class="lbl">Benutzername</div><div class="val">'
                . '<input type="search" name="q" value="' . $e($searchClean) . '" placeholder="Mind. 2 Buchstaben eingeben" autofocus>'
                . '<button type="submit" class="go">Suche</button>'
                . '</div></div>'
                . $resultsHtml
                . '<div class="row" style="border-bottom:0;"><div class="lbl">Freunde</div><div class="val">'
                . '<select onchange="if(this.value){pickUser(this.value);}">' . $friendOpts . '</select>'
                . '</div></div></form>'
                . '<div class="ft"></div>'
                . '</div></div>'
                . '<script>function pickUser(name){try{if(window.opener&&!window.opener.closed){var el=window.opener.document.getElementById(' . json_encode($target) . ');if(el){el.value=name;el.focus();}}}catch(e){}window.close();}</script>'
                . '</body></html>';
            return Response::html($popupHtml);
        }

        return $this->app->renderPage('profile/members', [
            'pageTitle' => $this->app->translator()->get('profile.members_title'),
            'members' => $result['items'],
            'total' => $result['total'],
            'totalAllMembers' => $this->app->users()->countActive(),
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'letter' => $letter,
            'gender' => $gender,
            'region' => $region,
            'sort' => $sort,
            'dir' => $dir,
            'availableRegions' => $this->app->users()->listMemberRegions(),
            'roles' => $this->app->roles()->all(),
        ]);
    }

    /**
     * Öffentliche Team-Übersichtsseite (Foren-Team: Administratoren, Globale Moderatoren & Foren-Moderatoren).
     */
    public function team(Request $request): Response
    {
        $members = $this->app->profileExtras()->listTeamMembers();
        $viewer = $this->app->auth()->user();
        $boardTree = $this->app->forum()->getBoardTree($this->app->permissions(), $viewer);

        $boardsCount = 0;
        $boardsByModId = [];
        foreach ($boardTree as $grp) {
            foreach ($grp['boards'] as $b) {
                $boardsCount++;
                $bSettings = \MyNextCMS\Models\Forum::decodeBoardSettings($b);
                foreach ($bSettings['moderator_ids'] as $mid) {
                    $boardsByModId[(int)$mid][] = ['id' => (int)$b['id'], 'title' => (string)$b['title']];
                }
            }
        }

        $admins = [];
        $globalMods = [];
        $forumMods = [];
        $seenForumModIds = [];
        foreach ($members as $m) {
            $uid = (int)$m['id'];
            $slug = (string)$m['role_slug'];
            if (!empty($m['is_main_admin']) || in_array($slug, ['mainadmin', 'admin'], true)) {
                $admins[] = $m;
            } elseif ($slug === 'supermod') {
                $globalMods[] = $m;
            } else {
                $m['boards'] = $boardsByModId[$uid] ?? [];
                $forumMods[] = $m;
                $seenForumModIds[$uid] = true;
            }
        }

        // Zusätzlich explizit zugewiesene Board-Moderatoren (falls abweichende Rolle) einbinden
        $extraModIds = array_values(array_diff(array_keys($boardsByModId), array_keys($seenForumModIds)));
        if ($extraModIds !== []) {
            $ph = \MyNextCMS\Core\Database::placeholders(count($extraModIds));
            $extraRows = $this->app->db()->fetchAll(
                'SELECT id, username, role_slug, is_main_admin, pm_allow, last_activity_at, is_ghost FROM '
                . $this->app->db()->table('users')
                . " WHERE status = 1 AND id IN ({$ph}) ORDER BY username ASC",
                $extraModIds
            );
            foreach ($extraRows as $er) {
                $uid = (int)$er['id'];
                if (!empty($er['is_main_admin']) || in_array((string)$er['role_slug'], ['mainadmin', 'admin', 'supermod'], true)) {
                    continue;
                }
                $er['boards'] = $boardsByModId[$uid] ?? [];
                $forumMods[] = $er;
            }
        }

        $db = $this->app->db();
        $cutoff = time() - 900;
        $onlineNowUsers = $db->fetchAll(
            'SELECT id, username, role_slug, is_main_admin FROM ' . $db->table('users')
            . ' WHERE status = 1 AND is_ghost = 0 AND last_activity_at >= ? ORDER BY last_activity_at DESC LIMIT 50',
            [$cutoff]
        );
        $onlineNowGuests = (int)($db->fetchValue(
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
            usort($allRoles, static fn(array $a, array $b): int => ((int)($b['level'] ?? 0)) <=> ((int)($a['level'] ?? 0)));
            foreach ($allRoles as $rl) {
                $slug = (string)($rl['slug'] ?? '');
                if ($slug !== 'guest' && $slug !== 'banned') {
                    $rolesLegend[] = $rl;
                }
            }
        } catch (\Throwable) {
            $rolesLegend = [];
        }

        return $this->app->renderPage('profile/team', [
            'pageTitle' => 'Foren-Team',
            'admins' => $admins,
            'globalMods' => $globalMods,
            'forumMods' => $forumMods,
            'totalTeam' => count($admins) + count($globalMods) + count($forumMods),
            'boardTree' => $boardTree,
            'boardsCount' => $boardsCount,
            'hasAnyUnread' => false,
            'stats' => $this->app->forum()->stats(),
            'onlineNowUsers' => $onlineNowUsers,
            'onlineNowGuests' => $onlineNowGuests,
            'todayBirthdays' => $todayBirthdays,
            'rolesLegend' => $rolesLegend,
            'onlineToday' => $this->app->config()->getBool('forum_show_today_online', true) ? $this->app->forum()->whoWasOnlineToday() : [],
        ]);
    }

    /**
     * Öffentliches Benutzerprofil (inkl. Foto-Sichtbarkeit, Freundschaftsaktionen & Plugin-Profiltabs).
     */
    public function show(Request $request): Response
    {
        $minRole = $this->app->config()->getString('member_view_min_role', 'guest');
        if ($minRole !== 'guest' && !$this->app->auth()->hasMinRole($minRole)) {
            return $this->app->renderError(403, 'Benutzerprofile geschützt', 'Für die Ansicht von Benutzerprofilen ist ein höherer Benutzerstatus erforderlich.');
        }
        $id = $request->getInt('id', 0);
        $username = $request->getString('user', '');

        $profile = $id > 0
            ? $this->app->users()->findById($id)
            : ($username !== '' ? $this->app->users()->findByUsername($username) : null);

        if ($profile === null || (int)$profile['status'] !== User::STATUS_ACTIVE) {
            return $this->app->renderError(404, 'Benutzer nicht gefunden', 'Das angeforderte Benutzerprofil existiert nicht.');
        }

        $viewer = $this->app->auth()->user();
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $profileId = (int)$profile['id'];

        // Freundschafts- & Profil-Gästebuch-Aktionen per POST
        if ($request->isPost() && $viewerId > 0) {
            $friendAction = $request->postString('friend_action');
            if ($friendAction !== '' && $viewerId !== $profileId) {
                if ($friendAction === 'add') {
                    $this->app->users()->sendFriendRequest($viewerId, $profileId);
                    $this->safeSendPm(
                        $viewerId,
                        $profileId,
                        'Neue Freundschaftsanfrage von ' . (string)$viewer['username'],
                        '[b]' . (string)$viewer['username'] . "[/b] möchte dich als Freund hinzufügen.\n\nDu kannst die Anfrage direkt im Persönlichen Bereich unter „Freunde“ annehmen oder ablehnen."
                    );
                    Session::flash('success', $this->app->translator()->get('profile.friend_requested'));
                } elseif ($friendAction === 'accept') {
                    $this->app->users()->acceptFriendRequest($viewerId, $profileId);
                    $this->safeSendPm(
                        $viewerId,
                        $profileId,
                        'Freundschaftsanfrage angenommen',
                        '[b]' . (string)$viewer['username'] . '[/b] hat deine Freundschaftsanfrage angenommen!'
                    );
                    Session::flash('success', $this->app->translator()->get('profile.friend_accepted'));
                } elseif ($friendAction === 'remove') {
                    $this->app->users()->removeFriend($viewerId, $profileId);
                    Session::flash('success', $this->app->translator()->get('profile.friend_removed'));
                }
                return Response::redirect('index.php?route=profile&id=' . $profileId);
            }

            $pgbAction = $request->postString('pgb_action');
            if ($pgbAction === 'add') {
                if (empty($profile['profile_gb_enabled'])) {
                    Session::flash('danger', 'Das Profil-Gästebuch dieses Benutzers ist deaktiviert.');
                    return Response::redirect('index.php?route=profile&id=' . $profileId . '#profile-gb');
                }
                if (!Security::checkRateLimit('profile_gb', $request->clientIp(), 8, 300)) {
                    Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
                    return Response::redirect('index.php?route=profile&id=' . $profileId . '#profile-gb');
                }
                try {
                    $cleanBody = $this->app->captcha()->censorText($request->postString('body'));
                    $this->app->profileExtras()->addGuestbookEntry($profileId, $viewerId, (string)$viewer['username'], $cleanBody);
                    if ($viewerId !== $profileId) {
                        $this->safeSendPm(
                            $viewerId,
                            $profileId,
                            'Neuer Eintrag in deinem Profil-Gästebuch',
                            '[b]' . (string)$viewer['username'] . "[/b] hat einen neuen Eintrag in deinem Profil-Gästebuch hinterlassen:\n\n" . mb_substr($cleanBody, 0, 300)
                        );
                    }
                    Session::flash('success', 'Dein Eintrag wurde im Profil-Gästebuch veröffentlicht.');
                } catch (InvalidArgumentException $ex) {
                    Session::flash('danger', $ex->getMessage());
                }
                return Response::redirect('index.php?route=profile&id=' . $profileId . '#profile-gb');
            }

            if ($pgbAction === 'delete') {
                $entryId = $request->postInt('entry_id', 0);
                if ($this->app->profileExtras()->deleteGuestbookEntry($entryId, $viewerId, $this->app->auth()->can('guestbook.moderate'))) {
                    Session::flash('success', 'Profil-Gästebuch-Eintrag wurde entfernt.');
                }
                return Response::redirect('index.php?route=profile&id=' . $profileId . '#profile-gb');
            }
        }

        if ($viewerId !== $profileId) {
            $reloadMin = max(0, min(1440, $this->app->config()->getInt('profile_visit_reload_minutes', 60)));
            $seenMap = Session::get('_mnc_prof_views', []);
            if (!is_array($seenMap)) {
                $seenMap = [];
            }
            $lastTs = (int)($seenMap[$profileId] ?? 0);
            $nowTs = time();
            if ($reloadMin === 0 || ($nowTs - $lastTs) >= ($reloadMin * 60)) {
                $this->app->users()->incrementProfileViews($profileId);
                $profile['profile_views'] = (int)$profile['profile_views'] + 1;
                $seenMap[$profileId] = $nowTs;
                Session::set('_mnc_prof_views', $seenMap);
            }
        }

        $group = ((int)$profile['group_id'] > 0)
            ? $this->app->groups()->findById((int)$profile['group_id'])
            : null;

        $activeTab = $request->getString('tab', 'overview');
        $pluginTabs = $this->app->plugins()->profileTabs();
        $pluginTabHtml = '';
        if ($activeTab !== 'overview' && isset($pluginTabs[$activeTab])) {
            $pluginTabHtml = (string)($pluginTabs[$activeTab]['callback'])($profile, $viewer, $this->app);
        } else {
            $activeTab = 'overview';
        }

        $db = $this->app->db();
        $forumPostCount = $this->app->forum()->countUserPosts($profileId);
        $forumRank = $this->app->forum()->rankForPostCount($forumPostCount);
        $commentCount = (int)($db->fetchValue(
            'SELECT COUNT(*) FROM ' . $db->table('comments') . " WHERE author_id = ? AND status = 'approved'",
            [$profileId]
        ) ?? 0);

        $fp = $db->table('forum_posts');
        $ft = $db->table('forum_topics');
        $fb = $db->table('forum_boards');
        $rawPosts = $db->fetchAll(
            "SELECT fp.id AS post_id, fp.topic_id, fp.board_id, fp.created_at, ft.title AS topic_title, fb.title AS board_title, fb.min_role_read
             FROM {$fp} fp
             INNER JOIN {$ft} ft ON ft.id = fp.topic_id
             INNER JOIN {$fb} fb ON fb.id = fp.board_id
             WHERE fp.author_id = ?
             ORDER BY fp.created_at DESC LIMIT 12",
            [$profileId]
        );
        $recentForumPosts = [];
        foreach ($rawPosts as $rp) {
            if (!$this->app->auth()->hasMinRole((string)$rp['min_role_read'])) {
                continue;
            }
            $recentForumPosts[] = $rp;
            if (count($recentForumPosts) >= 5) {
                break;
            }
        }

        $forumTopicCount = (int)($db->fetchValue("SELECT COUNT(*) FROM {$ft} WHERE author_id = ?", [$profileId]) ?? 0);
        $latestUserTopic = null;
        $rawTopics = $db->fetchAll(
            "SELECT ft.id AS topic_id, ft.board_id, ft.title AS topic_title, ft.created_at, fb.title AS board_title, fb.min_role_read
             FROM {$ft} ft
             INNER JOIN {$fb} fb ON fb.id = ft.board_id
             WHERE ft.author_id = ?
             ORDER BY ft.created_at DESC LIMIT 8",
            [$profileId]
        );
        foreach ($rawTopics as $rt) {
            if ($this->app->auth()->hasMinRole((string)$rt['min_role_read'])) {
                $latestUserTopic = $rt;
                break;
            }
        }

        $recentComments = $db->fetchAll(
            'SELECT c.id, c.target_id, c.body, c.created_at, co.title AS content_title, co.content_type
             FROM ' . $db->table('comments') . ' c
             INNER JOIN ' . $db->table('contents') . " co ON co.id = c.target_id
             WHERE c.scope = 'content' AND c.status = 'approved' AND c.author_id = ? AND co.status = 'published'
             ORDER BY c.created_at DESC LIMIT 5",
            [$profileId]
        );

        $forumRankStars = 1;
        try {
            $rankSteps = (int)($db->fetchValue(
                'SELECT COUNT(*) FROM ' . $db->table('forum_ranks') . ' WHERE min_posts <= ?',
                [$forumPostCount]
            ) ?? 1);
            $forumRankStars = max(1, min(10, $rankSteps));
        } catch (\Throwable) {
            $forumRankStars = 1;
        }

        $allRoles = $this->app->roles()->all();
        $pRoleSlug = (string)($profile['role_slug'] ?? 'user');
        $pRoleInfo = $allRoles[$pRoleSlug] ?? ['label' => ucfirst($pRoleSlug), 'hierarchy' => 20];
        $profileRoleLabel = !empty($profile['is_main_admin']) ? 'Hauptadministrator' : (string)$pRoleInfo['label'];
        $pHier = !empty($profile['is_main_admin']) ? 100 : (int)($pRoleInfo['hierarchy'] ?? 20);
        $profileRoleStars = match (true) {
            $pHier >= 100 => 8,
            $pHier >= 90 => 7,
            $pHier >= 70 => 6,
            $pHier >= 50 => 5,
            $pHier >= 40 => 4,
            $pHier >= 30 => 3,
            $pHier >= 25 => 2,
            default => 1,
        };
        $gamerCardTitle = (string)$this->app->events()->filter('profile.gamer_card_title', 'Gamer Infos', $profile, $this->app);
        $gamerInfosExtraHtml = (string)$this->app->events()->filter('profile.gamer_infos_extra', '', $profile, $this->app);
        $forumTabLabel = (string)$this->app->events()->filter('profile.forum_tab_label', 'Foren-Aktivität', $profile, $this->app);
        $forumTabExtraHtml = (string)$this->app->events()->filter('profile.forum_tab_extra', '', $profile, $this->app);

        return $this->app->renderPage('profile/show', [
            'pageTitle' => (string)$profile['username'] . ' – ' . $this->app->translator()->get('profile.title'),
            'profile' => $profile,
            'profileGroup' => $group,
            'profileRoleLabel' => $profileRoleLabel,
            'profileRoleStars' => $profileRoleStars,
            'gamerCardTitle' => $gamerCardTitle,
            'gamerInfosExtraHtml' => $gamerInfosExtraHtml,
            'forumTabLabel' => $forumTabLabel,
            'forumTabExtraHtml' => $forumTabExtraHtml,
            'forumPostCount' => $forumPostCount,
            'forumTopicCount' => $forumTopicCount,
            'latestUserTopic' => $latestUserTopic,
            'forumRank' => $forumRank,
            'forumRankStars' => $forumRankStars,
            'commentCount' => $commentCount,
            'recentForumPosts' => $recentForumPosts,
            'recentComments' => $recentComments,
            'canViewPhoto' => $this->app->users()->canViewPhoto($profile, $viewer),
            'friendshipStatus' => $viewerId > 0 ? $this->app->users()->friendshipStatus($viewerId, $profileId) : 'none',
            'friends' => $this->app->users()->listFriends($profileId),
            'customFields' => $this->app->profileExtras()->getValuesForUser($profileId, true),
            'profileGuestbook' => !empty($profile['profile_gb_enabled']) ? $this->app->profileExtras()->listGuestbook($profileId) : [],
            'canModeratePgb' => $this->app->auth()->can('guestbook.moderate'),
            'pluginTabs' => $pluginTabs,
            'activeTab' => $activeTab,
            'pluginTabHtml' => $pluginTabHtml,
        ]);
    }

    /**
     * Vollständiger Persönlicher Bereich (7 Tabs: Profil, Einstellungen, Avatar/Galerie/Foto,
     * Profil-Gästebuch, Freunde & Blockliste, Abos & Einreichungen, Sicherheit & Konto).
     */
    public function account(Request $request): Response
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            Session::flash('warning', 'Bitte melden Sie sich an, um Ihren persönlichen Bereich aufzurufen.');
            return Response::redirect('index.php?route=login');
        }

        if (!$this->app->auth()->can('profile.edit_own')) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Sie dürfen Ihr Profil derzeit nicht bearbeiten.');
        }

        $userId = (int)$user['id'];
        $tab = $request->getString('tab', 'overview');
        $allowedTabs = ['overview', 'profile', 'settings', 'signature', 'avatar', 'photo', 'media', 'uploads', 'guestbook', 'friends', 'subscriptions', 'security'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'overview';
        }

        if ($request->isPost()) {
            $action = $request->postString('account_action');

            if (!empty($user['profile_edit_locked']) && in_array($action, ['save_profile', 'save_signature', 'select_gallery_avatar', 'upload_avatar', 'remove_avatar', 'upload_photo', 'remove_photo'], true)) {
                Session::flash('danger', 'Die Bearbeitung deines Profils wurde durch die Administration gesperrt.');
                return Response::redirect('index.php?route=account&tab=' . urlencode($tab));
            }

            if ($action === 'save_profile') {
                try {
                    $rawCustom = $request->post('custom_fields', []);
                    $this->app->profileExtras()->saveValuesForUser($userId, is_array($rawCustom) ? $rawCustom : []);

                    $birthdayVal = $request->postString('birthday');
                    if ($request->post('bday_day') !== null || $request->post('bday_month') !== null || $request->post('bday_year') !== null) {
                        $bdD = $request->postInt('bday_day', 0);
                        $bdM = $request->postInt('bday_month', 0);
                        $bdY = $request->postInt('bday_year', 0);
                        if ($bdD >= 1 && $bdD <= 31 && $bdM >= 1 && $bdM <= 12 && $bdY >= 1900 && $bdY <= (int)date('Y') && checkdate($bdM, $bdD, $bdY)) {
                            $birthdayVal = sprintf('%04d-%02d-%02d', $bdY, $bdM, $bdD);
                        } else {
                            $birthdayVal = '';
                        }
                    }

                    $this->app->users()->updateProfile($userId, [
                        'bio' => $request->post('bio') !== null ? $request->postString('bio') : (string)($user['bio'] ?? ''),
                        'signature' => $request->post('signature') !== null ? $request->postString('signature') : (string)($user['signature'] ?? ''),
                        'homepage' => $request->postString('homepage'),
                        'country_code' => $request->post('country_code') !== null ? $request->postString('country_code') : (string)($user['country_code'] ?? ''),
                        'birthday' => $birthdayVal,
                        'gender' => $request->postString('gender'),
                        'discord' => $request->postString('discord'),
                        'messenger' => $request->postString('messenger'),
                        'whatsapp' => $request->postString('whatsapp'),
                        'photo_visibility' => $request->postString('photo_visibility', (string)($user['photo_visibility'] ?? 'users')),
                        'theme_override' => $request->postString('theme_override', (string)($user['theme_override'] ?? '')),
                        'is_ghost' => $request->post('is_ghost') !== null ? $request->postBool('is_ghost') : !empty($user['is_ghost']),
                        'newsletter_optin' => $request->post('newsletter_optin') !== null ? $request->postBool('newsletter_optin') : !empty($user['newsletter_optin']),
                        'pn_sound' => $request->post('pn_sound') !== null ? $request->postInt('pn_sound', 1) : (int)($user['pn_sound'] ?? 1),
                        'profile_gb_enabled' => $request->post('profile_gb_enabled') !== null ? $request->postBool('profile_gb_enabled') : !empty($user['profile_gb_enabled']),
                    ]);

                    // Optional weitere Profil-, Kontakt- & Gaming-Felder aktualisieren
                    $extraCols = [];
                    if ($request->post('email_visible') !== null) {
                        $extraCols['email_visible'] = $request->postInt('email_visible', 0) === 1 ? 1 : 0;
                    }
                    $strCols = [
                        'region' => 64,
                        'city' => 80,
                        'postal_code' => 16,
                        'phone' => 32,
                        'quote' => 255,
                        'hobbies' => 2000,
                        'steam_id' => 80,
                        'battlenet_id' => 80,
                        'xbox_id' => 80,
                        'psn_id' => 80,
                        'ea_id' => 80,
                    ];
                    foreach ($strCols as $col => $maxLen) {
                        if ($request->post($col) !== null) {
                            $extraCols[$col] = mb_substr(trim($request->postString($col)), 0, $maxLen);
                        }
                    }
                    $newNick = $request->post('nickname') !== null ? trim($request->postString('nickname')) : null;
                    if ($newNick !== null && $newNick !== (string)($user['nickname'] ?? '')) {
                        if (mb_strlen($newNick) < 2 || mb_strlen($newNick) > 64) {
                            throw new InvalidArgumentException('Der Nickname muss zwischen 2 und 64 Zeichen lang sein.');
                        }
                        $dupNick = (int)($this->app->db()->fetchValue(
                            'SELECT COUNT(*) FROM ' . $this->app->db()->table('users') . ' WHERE id <> ? AND (LOWER(nickname) = LOWER(?) OR LOWER(username) = LOWER(?))',
                            [$userId, $newNick, $newNick]
                        ) ?? 0);
                        if ($dupNick > 0) {
                            throw new InvalidArgumentException('Dieser Nickname ist in der Community bereits vergeben.');
                        }
                        $extraCols['nickname'] = $newNick;
                    }
                    if ($extraCols !== []) {
                        $this->app->db()->update('users', $extraCols, ['id' => $userId]);
                    }

                    // Optionale Passwort- oder E-Mail-Änderung direkt aus Benutzerkontodaten
                    $curPw = (string)$request->post('current_password', '');
                    $newPw = (string)$request->post('new_password', '');
                    $newPw2 = (string)$request->post('new_password_confirm', '');
                    $newEmail = trim($request->postString('new_email'));
                    $messages = [$this->app->translator()->get('profile.saved')];

                    if ($newPw !== '' || $newPw2 !== '') {
                        $pwRes = $this->app->auth()->changePassword($userId, $curPw, $newPw, $newPw2, $request->clientIp());
                        if (!$pwRes['ok']) {
                            throw new InvalidArgumentException((string)($pwRes['error'] ?? 'Passwortänderung fehlgeschlagen.'));
                        }
                        $messages[] = $this->app->translator()->get('profile.password_changed');
                    }
                    if ($newEmail !== '' && strcasecmp($newEmail, (string)$user['email']) !== 0) {
                        $emRes = $this->app->auth()->requestEmailChange($userId, $newEmail, $curPw, $request->clientIp(), $this->app->baseUrl($request));
                        if (!$emRes['ok']) {
                            throw new InvalidArgumentException((string)($emRes['error'] ?? 'E-Mail-Änderung fehlgeschlagen.'));
                        }
                        $messages[] = $this->app->translator()->get('profile.email_change_sent');
                    }

                    $this->app->events()->dispatch('account.profile_saved', $userId, $request, $this->app);
                    Session::flash('success', implode(' ', $messages));
                } catch (InvalidArgumentException $ex) {
                    Session::flash('danger', $ex->getMessage());
                }
                return Response::redirect('index.php?route=account&tab=' . urlencode($tab === 'profile' ? 'profile' : 'overview'));
            }

            if ($action === 'save_signature') {
                $maxSig = max(50, min(2000, $this->app->config()->getInt('forum_max_sig_len', 600)));
                $sig = mb_substr(trim((string)$request->post('signature', '')), 0, $maxSig);
                $this->app->db()->update('users', ['signature' => $sig], ['id' => $userId]);
                Session::flash('success', 'Deine Signatur wurde gespeichert.');
                return Response::redirect('index.php?route=account&tab=signature');
            }

            if ($action === 'upload_sig_image') {
                $cfgSig = $this->app->config();
                $sigAllowed = $cfgSig->getBool('member_allow_sig_images', true);
                $sigMinRole = $cfgSig->getString('sig_image_min_role', 'user');
                if (!$sigAllowed || !$this->app->auth()->hasMinRole($sigMinRole)) {
                    Session::flash('danger', 'Das Hochladen von Signatur-Bildern ist derzeit nicht freigegeben.');
                    return Response::redirect('index.php?route=account&tab=signature');
                }
                $sigFile = $request->file('sig_image');
                if ($sigFile !== null && (int)($sigFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $maxKb = max(32, min(8192, $cfgSig->getInt('sig_image_max_kb', 2048)));
                    $maxW = max(60, min(1600, $cfgSig->getInt('sig_image_max_width', 500)));
                    $maxH = max(40, min(1000, $cfgSig->getInt('sig_image_max_height', 200)));
                    $res = $this->app->uploader()->uploadImage($sigFile, 'signatures', $maxKb * 1024, $maxW, $maxH, 'sig_' . $userId);
                    if (!empty($res['ok']) && !empty($res['relative_path'])) {
                        if ((string)($user['sig_image_path'] ?? '') !== '' && str_starts_with((string)$user['sig_image_path'], 'uploads/')) {
                            $this->app->uploader()->deleteRelative((string)$user['sig_image_path']);
                        }
                        $this->app->users()->updateMedia($userId, null, null, (string)$res['relative_path']);
                        Session::flash('success', 'Dein Signatur-Bild wurde erfolgreich hochgeladen.');
                    } else {
                        Session::flash('danger', (string)($res['error'] ?? 'Upload des Signatur-Bildes fehlgeschlagen.'));
                    }
                } else {
                    Session::flash('warning', 'Bitte wählen Sie zuerst eine Bilddatei aus.');
                }
                return Response::redirect('index.php?route=account&tab=signature');
            }

            if ($action === 'delete_sig_image') {
                if ((string)($user['sig_image_path'] ?? '') !== '') {
                    if (str_starts_with((string)$user['sig_image_path'], 'uploads/')) {
                        $this->app->uploader()->deleteRelative((string)$user['sig_image_path']);
                    }
                    $this->app->users()->updateMedia($userId, null, null, '');
                }
                Session::flash('success', 'Dein Signatur-Bild wurde gelöscht.');
                return Response::redirect('index.php?route=account&tab=signature');
            }

            if ($action === 'quick_photo_visibility') {
                $vis = $request->postString('photo_visibility', 'users');
                if (!in_array($vis, User::PHOTO_VISIBILITIES, true)) {
                    $vis = 'users';
                }
                $this->app->db()->update('users', ['photo_visibility' => $vis], ['id' => $userId]);
                Session::flash('success', 'Sichtbarkeit des Profilfotos wurde aktualisiert.');
                return Response::redirect('index.php?route=account&tab=overview');
            }

            if ($action === 'save_settings') {
                $quickRemove = $request->postString('quick_remove');
                if ($quickRemove === 'avatar') {
                    if ((string)$user['avatar_path'] !== '') {
                        if (str_starts_with((string)$user['avatar_path'], 'uploads/')) {
                            $this->app->uploader()->deleteRelative((string)$user['avatar_path']);
                        }
                        $this->app->users()->updateMedia($userId, '', null);
                    }
                    Session::flash('success', 'Ihr Avatar wurde entfernt.');
                    return Response::redirect('index.php?route=account&tab=settings');
                }
                if ($quickRemove === 'photo') {
                    if ((string)$user['photo_path'] !== '') {
                        if (str_starts_with((string)$user['photo_path'], 'uploads/')) {
                            $this->app->uploader()->deleteRelative((string)$user['photo_path']);
                        }
                        $this->app->users()->updateMedia($userId, null, '');
                    }
                    Session::flash('success', 'Ihr Benutzerfoto wurde entfernt.');
                    return Response::redirect('index.php?route=account&tab=settings');
                }

                $allowGhost = $this->app->config()->getBool('member_allow_ghost', true);
                $themeChoice = $request->postString('theme_override');
                $this->app->users()->updatePreferences($userId, [
                    'photo_visibility' => $request->postString('photo_visibility', 'users'),
                    'theme_override' => $themeChoice,
                    'is_ghost' => $allowGhost ? ($request->postInt('is_ghost', 0) === 1 || $request->postBool('is_ghost')) : false,
                    'newsletter_optin' => $request->post('newsletter_optin') !== null ? ($request->postInt('newsletter_optin', 0) === 1 || $request->postBool('newsletter_optin')) : !empty($user['newsletter_optin']),
                    'pn_sound' => $request->postInt('pn_sound', 1),
                    'profile_gb_enabled' => $request->post('profile_gb_enabled') !== null ? ($request->postInt('profile_gb_enabled', 0) === 1 || $request->postBool('profile_gb_enabled')) : !empty($user['profile_gb_enabled']),
                    'timezone' => $request->post('timezone') !== null ? $request->postString('timezone', 'Europe/Berlin') : (string)($user['timezone'] ?? 'Europe/Berlin'),
                    'email_visible' => $request->post('email_visible') !== null ? ($request->postInt('email_visible', 0) === 1 || $request->postBool('email_visible')) : !empty($user['email_visible']),
                    'pm_allow' => $request->postString('pm_allow', 'all'),
                    'pm_notify_email' => $request->post('pm_notify_email') !== null ? ($request->postInt('pm_notify_email', 0) === 1 || $request->postBool('pm_notify_email')) : !empty($user['pm_notify_email']),
                    'forum_notify_email' => $request->post('forum_notify_email') !== null ? ($request->postInt('forum_notify_email', 0) === 1 || $request->postBool('forum_notify_email')) : !empty($user['forum_notify_email']),
                    'show_signatures' => $request->post('show_signatures') !== null ? ($request->postInt('show_signatures', 0) === 1 || $request->postBool('show_signatures')) : (!array_key_exists('show_signatures', $user) || !empty($user['show_signatures'])),
                    'show_avatars' => $request->post('show_avatars') !== null ? ($request->postInt('show_avatars', 0) === 1 || $request->postBool('show_avatars')) : (!array_key_exists('show_avatars', $user) || !empty($user['show_avatars'])),
                    'posts_per_page_pref' => $request->post('posts_per_page_pref') !== null ? $request->postInt('posts_per_page_pref', 0) : (int)($user['posts_per_page_pref'] ?? 0),
                ]);
                if ($themeChoice !== '' && App::isValidThemeChoice($themeChoice)) {
                    $_SESSION['_mnc_theme_choice'] = $themeChoice;
                } elseif ($themeChoice === '') {
                    unset($_SESSION['_mnc_theme_choice']);
                }
                if ($request->postBool('request_delete_account') && empty($user['is_main_admin'])) {
                    Session::flash('warning', 'Bitte bestätigen Sie die Löschung Ihres Benutzerkontos unten mit Ihrem aktuellen Passwort.');
                    return Response::redirect('index.php?route=account&tab=security');
                }
                Session::flash('success', 'Deine persönlichen Einstellungen & Privatsphäre-Optionen wurden gespeichert.');
                return Response::redirect('index.php?route=account&tab=settings');
            }

            if ($action === 'select_gallery_avatar') {
                $retTab = $tab === 'media' ? 'media' : 'avatar';
                if (!$this->app->config()->getBool('avatar_gallery_enabled', true)) {
                    Session::flash('danger', 'Die Avatar-Galerie ist derzeit deaktiviert.');
                    return Response::redirect('index.php?route=account&tab=' . $retTab);
                }
                $chosen = basename($request->postString('gallery_file'));
                $allowed = array_column(User::galleryAvatars(), 'file');
                if (in_array($chosen, $allowed, true)) {
                    if ((string)$user['avatar_path'] !== '' && str_starts_with((string)$user['avatar_path'], 'uploads/')) {
                        $this->app->uploader()->deleteRelative((string)$user['avatar_path']);
                    }
                    $this->app->users()->updateMedia($userId, 'assets/avatars/' . $chosen, null);
                    Session::flash('success', 'Galerie-Avatar wurde erfolgreich übernommen.');
                } else {
                    Session::flash('danger', 'Ungültiger Galerie-Avatar.');
                }
                return Response::redirect('index.php?route=account&tab=' . $retTab);
            }

            if ($action === 'upload_avatar') {
                $retTab = $tab === 'media' ? 'media' : 'avatar';
                if (!$this->app->config()->getBool('avatar_upload_enabled', true)) {
                    Session::flash('danger', 'Eigene Avatar-Uploads sind derzeit deaktiviert.');
                    return Response::redirect('index.php?route=account&tab=' . $retTab);
                }
                $avMinRole = $this->app->config()->getString('avatar_upload_min_role', 'user');
                if (!$this->app->auth()->hasMinRole($avMinRole)) {
                    Session::flash('danger', 'Für den Upload eines eigenen Avatars ist ein höherer Benutzerstatus erforderlich.');
                    return Response::redirect('index.php?route=account&tab=' . $retTab);
                }
                $file = $request->file('avatar');
                if ($file !== null) {
                    $maxKb = max(16, min(4096, $this->app->config()->getInt('avatar_max_kb', 512)));
                    $maxW = max(32, min(1024, $this->app->config()->getInt('avatar_max_width', $this->app->config()->getInt('avatar_max_px', 256))));
                    $maxH = max(32, min(1024, $this->app->config()->getInt('avatar_max_height', $this->app->config()->getInt('avatar_max_px', 256))));
                    $res = $this->app->uploader()->uploadImage($file, 'avatars', $maxKb * 1024, $maxW, $maxH, 'av_' . $userId);
                    if ($res['ok']) {
                        if ((string)$user['avatar_path'] !== '' && str_starts_with((string)$user['avatar_path'], 'uploads/')) {
                            $this->app->uploader()->deleteRelative((string)$user['avatar_path']);
                        }
                        $this->app->users()->updateMedia($userId, (string)$res['relative_path'], null);
                        Session::flash('success', 'Ihr Avatar wurde erfolgreich aktualisiert.');
                    } else {
                        Session::flash('danger', (string)($res['error'] ?? 'Avatar-Upload fehlgeschlagen.'));
                    }
                }
                return Response::redirect('index.php?route=account&tab=' . $retTab);
            }

            if ($action === 'delete_avatar') {
                $retTab = $tab === 'media' ? 'media' : 'avatar';
                if ((string)$user['avatar_path'] !== '') {
                    if (str_starts_with((string)$user['avatar_path'], 'uploads/')) {
                        $this->app->uploader()->deleteRelative((string)$user['avatar_path']);
                    }
                    $this->app->users()->updateMedia($userId, '', null);
                }
                Session::flash('success', 'Ihr Avatar wurde entfernt.');
                return Response::redirect('index.php?route=account&tab=' . $retTab);
            }

            if ($action === 'upload_photo') {
                $retTab = $tab === 'media' ? 'media' : 'photo';
                if ($this->app->config()->getString('photo_mode', 'upload') !== 'upload') {
                    Session::flash('danger', 'Das Hochladen von Profilfotos ist derzeit durch die Administration deaktiviert.');
                    return Response::redirect('index.php?route=account&tab=' . $retTab);
                }
                $file = $request->file('photo');
                if ($file !== null) {
                    $rawKb = $this->app->config()->getInt('photo_max_kb', 2048);
                    $maxKb = $rawKb <= 0 ? 2048 : max(64, min(8192, $rawKb));
                    $maxW = max(64, min(2400, $this->app->config()->getInt('photo_max_width', $this->app->config()->getInt('photo_max_px', 1200))));
                    $maxH = max(64, min(2400, $this->app->config()->getInt('photo_max_height', $this->app->config()->getInt('photo_max_px', 1200))));
                    $res = $this->app->uploader()->uploadImage($file, 'photos', $maxKb * 1024, $maxW, $maxH, 'ph_' . $userId);
                    if ($res['ok']) {
                        if ((string)$user['photo_path'] !== '') {
                            $this->app->uploader()->deleteRelative((string)$user['photo_path']);
                        }
                        $this->app->users()->updateMedia($userId, null, (string)$res['relative_path']);
                        Session::flash('success', 'Ihr Benutzerfoto wurde erfolgreich gespeichert.');
                    } else {
                        Session::flash('danger', (string)($res['error'] ?? 'Foto-Upload fehlgeschlagen.'));
                    }
                }
                return Response::redirect('index.php?route=account&tab=' . $retTab);
            }

            if ($action === 'upload_hosted_image') {
                $file = $request->file('hosted_image');
                $maxKb = max(128, min(10240, $this->app->config()->getInt('hosted_image_max_kb', 3500)));
                if ($file !== null && (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $res = $this->app->uploader()->uploadImage($file, 'hosted', $maxKb * 1024, 2560, 2560, 'img_' . $userId);
                    if (!empty($res['ok']) && !empty($res['relative_path'])) {
                        $relPath = (string)$res['relative_path'];
                        $fullPath = rtrim(str_replace('\\', '/', MNC_UPLOADS), '/') . '/' . substr($relPath, strlen('uploads/'));
                        $savedSize = is_file($fullPath) ? (int)filesize($fullPath) : (int)($file['size'] ?? 0);
                        $detectedMime = is_file($fullPath) ? \MyNextCMS\Services\ImageUploader::detectMime($fullPath) : 'image/jpeg';
                        $origName = Security::sanitizeFilename((string)($file['name'] ?? ($res['filename'] ?? 'bild.jpg')));
                        $this->app->db()->insert('attachments', [
                            'scope' => 'hosted',
                            'target_id' => 0,
                            'owner_id' => $userId,
                            'original_name' => $origName,
                            'stored_name' => $relPath,
                            'mime_type' => $detectedMime !== '' ? $detectedMime : 'image/jpeg',
                            'file_size' => $savedSize,
                            'is_image' => 1,
                            'downloads_count' => 0,
                            'created_at' => time(),
                        ]);
                        Session::flash('success', 'Dein Bild wurde erfolgreich hochgeladen.');
                    } else {
                        Session::flash('danger', (string)($res['error'] ?? 'Bildupload fehlgeschlagen.'));
                    }
                } else {
                    Session::flash('warning', 'Bitte wählen Sie zuerst eine Bilddatei aus.');
                }
                return Response::redirect('index.php?route=account&tab=uploads&sub=images');
            }

            if ($action === 'delete_upload') {
                $uploadId = $request->postInt('upload_id', 0);
                $retSub = $request->postString('sub', 'images') === 'attachments' ? 'attachments' : 'images';
                if ($uploadId > 0) {
                    $row = $this->app->db()->fetchOne(
                        'SELECT id, scope, stored_name FROM ' . $this->app->db()->table('attachments') . ' WHERE id = ? AND owner_id = ?',
                        [$uploadId, $userId]
                    );
                    if ($row !== null) {
                        $this->app->uploader()->deleteRelative((string)$row['stored_name']);
                        $this->app->db()->delete('attachments', ['id' => $uploadId, 'owner_id' => $userId]);
                        Session::flash('success', (string)$row['scope'] === 'hosted' ? 'Das Bild wurde gelöscht.' : 'Der Dateianhang wurde gelöscht.');
                    }
                }
                return Response::redirect('index.php?route=account&tab=uploads&sub=' . $retSub);
            }

            if ($action === 'delete_photo') {
                $retTab = $tab === 'media' ? 'media' : 'photo';
                if ((string)$user['photo_path'] !== '') {
                    $this->app->uploader()->deleteRelative((string)$user['photo_path']);
                    $this->app->users()->updateMedia($userId, null, '');
                }
                Session::flash('success', 'Ihr Benutzerfoto wurde entfernt.');
                return Response::redirect('index.php?route=account&tab=' . $retTab);
            }

            if ($action === 'pgb_toggle') {
                $enabled = $request->postBool('profile_gb_enabled');
                $this->app->db()->update('users', ['profile_gb_enabled' => $enabled ? 1 : 0], ['id' => $userId]);
                Session::flash('success', $enabled ? 'Dein Profil-Gästebuch ist jetzt aktiv.' : 'Dein Profil-Gästebuch wurde deaktiviert.');
                return Response::redirect('index.php?route=account&tab=guestbook');
            }

            if ($action === 'pgb_delete') {
                $entryId = $request->postInt('entry_id', 0);
                if ($this->app->profileExtras()->deleteGuestbookEntry($entryId, $userId, false)) {
                    Session::flash('success', 'Gästebuch-Eintrag wurde entfernt.');
                }
                return Response::redirect('index.php?route=account&tab=guestbook');
            }

            if ($action === 'ignore_add') {
                $targetName = $request->postString('ignore_username');
                $targetUser = $targetName !== '' ? $this->app->users()->findByUsername($targetName) : null;
                if ($targetUser === null) {
                    Session::flash('danger', 'Benutzer "' . $targetName . '" wurde nicht gefunden.');
                } elseif ((int)$targetUser['id'] === $userId) {
                    Session::flash('danger', 'Du kannst dich nicht selbst blockieren.');
                } elseif (!empty($targetUser['is_main_admin']) || in_array((string)$targetUser['role_slug'], ['admin', 'mainadmin'], true)) {
                    Session::flash('danger', 'Administratoren können nicht auf die Blockliste gesetzt werden.');
                } else {
                    $this->app->users()->addIgnore($userId, (int)$targetUser['id']);
                    Session::flash('success', (string)$targetUser['username'] . ' wurde auf deine Blockliste gesetzt.');
                }
                return Response::redirect('index.php?route=account&tab=friends');
            }

            if ($action === 'ignore_remove') {
                $otherId = $request->postInt('other_id', 0);
                if ($otherId > 0) {
                    $this->app->users()->removeIgnore($userId, $otherId);
                    Session::flash('success', 'Benutzer wurde von deiner Blockliste entfernt.');
                }
                return Response::redirect('index.php?route=account&tab=friends');
            }

            if ($action === 'unsub_topic') {
                $topicId = $request->postInt('topic_id', 0);
                if ($topicId > 0) {
                    $this->app->forumExtras()->toggleFavorite($userId, $topicId);
                    Session::flash('success', 'Themen-Abonnement wurde entfernt.');
                }
                return Response::redirect('index.php?route=account&tab=subscriptions');
            }

            if ($action === 'change_password') {
                $res = $this->app->auth()->changePassword(
                    $userId,
                    (string)$request->post('current_password', ''),
                    (string)$request->post('new_password', ''),
                    (string)$request->post('new_password_confirm', ''),
                    $request->clientIp()
                );
                Session::flash($res['ok'] ? 'success' : 'danger', $res['ok']
                    ? $this->app->translator()->get('profile.password_changed')
                    : (string)($res['error'] ?? 'Passwortänderung fehlgeschlagen.'));
                return Response::redirect('index.php?route=account&tab=security');
            }

            if ($action === 'change_email') {
                $res = $this->app->auth()->requestEmailChange(
                    $userId,
                    $request->postString('new_email'),
                    (string)$request->post('email_password', ''),
                    $request->clientIp(),
                    $this->app->baseUrl($request)
                );
                Session::flash($res['ok'] ? 'success' : 'danger', $res['ok']
                    ? $this->app->translator()->get('profile.email_pending')
                    : (string)($res['error'] ?? 'E-Mail-Änderung fehlgeschlagen.'));
                return Response::redirect('index.php?route=account&tab=security');
            }

            if ($action === 'delete_account') {
                $delMode = $this->app->config()->getString('member_delete_mode', $this->app->config()->getBool('member_allow_delete', true) ? 'auto' : 'disabled');
                if ($delMode === 'disabled' || !$this->app->config()->getBool('member_allow_delete', true)) {
                    Session::flash('danger', 'Die Selbstlöschung von Benutzerkonten ist durch die Administration deaktiviert.');
                    return Response::redirect('index.php?route=account&tab=security');
                }
                $pw = (string)$request->post('delete_password', '');
                if (!empty($user['is_main_admin'])) {
                    Session::flash('danger', 'Das Hauptadministrator-Konto kann nicht selbst gelöscht werden.');
                    return Response::redirect('index.php?route=account&tab=security');
                }
                if (!Security::verifyPassword($pw, (string)$user['password_hash'])) {
                    Session::flash('danger', 'Das eingegebene Passwort ist nicht korrekt.');
                    return Response::redirect('index.php?route=account&tab=security');
                }
                if ($delMode === 'mark') {
                    $this->app->auth()->audit($userId, 'user.delete_requested', ['username' => $user['username']], $request->clientIp());
                    $this->app->notifyEvent(
                        'user_delete',
                        'Konto-Löschwunsch von ' . (string)$user['username'],
                        "Benutzer {$user['username']} (ID #{$userId}) hat sein Konto zur Löschung markiert.\nBitte im ACP unter Benutzer -> Übersicht prüfen.",
                        $userId
                    );
                    Session::flash('success', 'Dein Löschwunsch wurde vermerkt und an die Administration übermittelt.');
                    return Response::redirect('index.php?route=account&tab=security');
                }
                $this->app->auth()->audit($userId, 'user.self_deleted', ['username' => $user['username']], $request->clientIp());
                $this->app->notifyEvent(
                    'user_delete',
                    'Benutzerkonto gelöscht: ' . (string)$user['username'],
                    "Benutzer {$user['username']} (ID #{$userId}) hat sein Benutzerkonto selbst gelöscht.",
                    $userId
                );
                $this->app->users()->deleteOwnAccount($userId);
                $this->app->auth()->logout($request->clientIp());
                Session::flash('success', 'Dein Benutzerkonto wurde dauerhaft gelöscht.');
                return Response::redirect('index.php?route=home');
            }

            if ($action === 'friend_accept') {
                $otherId = $request->postInt('other_id', 0);
                if ($otherId > 0) {
                    $this->app->users()->acceptFriendRequest($userId, $otherId);
                    $this->safeSendPm(
                        $userId,
                        $otherId,
                        'Freundschaftsanfrage angenommen',
                        '[b]' . (string)$user['username'] . '[/b] hat deine Freundschaftsanfrage angenommen!'
                    );
                    Session::flash('success', $this->app->translator()->get('profile.friend_accepted'));
                }
                return Response::redirect('index.php?route=account&tab=friends');
            }

            if ($action === 'friend_remove') {
                $otherId = $request->postInt('other_id', 0);
                if ($otherId > 0) {
                    $this->app->users()->removeFriend($userId, $otherId);
                    Session::flash('success', $this->app->translator()->get('profile.friend_removed'));
                }
                return Response::redirect('index.php?route=account&tab=friends');
            }
        }

        // Aktuellen User-Stand frisch aus DB laden
        $freshUser = $this->app->users()->findById($userId) ?? $user;
        $userGroup = ((int)$freshUser['group_id'] > 0)
            ? $this->app->groups()->findById((int)$freshUser['group_id'])
            : null;

        $db = $this->app->db();
        $mySubmissions = $db->fetchAll(
            'SELECT id, content_type, title, status, created_at FROM ' . $db->table('contents') . " WHERE author_id = ? AND content_type <> 'link' ORDER BY created_at DESC LIMIT 20",
            [$userId]
        );
        $myLinks = $db->fetchAll(
            'SELECT id, title, external_url AS url, status, created_at FROM ' . $db->table('contents') . " WHERE author_id = ? AND content_type = 'link' ORDER BY created_at DESC LIMIT 20",
            [$userId]
        );
        $hostedCount = (int)($db->fetchValue(
            'SELECT COUNT(*) FROM ' . $db->table('attachments') . " WHERE owner_id = ? AND scope = 'hosted'",
            [$userId]
        ) ?? 0);
        $attachmentsCount = (int)($db->fetchValue(
            'SELECT COUNT(*) FROM ' . $db->table('attachments') . " WHERE owner_id = ? AND scope <> 'hosted'",
            [$userId]
        ) ?? 0);
        $myUploadsCount = $hostedCount + $attachmentsCount;
        $uploadsSub = $request->getString('sub', 'images') === 'attachments' ? 'attachments' : 'images';
        $upPerPage = 15;
        $upPage = max(1, $request->getInt('up_page', 1));
        $upActiveTotal = $uploadsSub === 'attachments' ? $attachmentsCount : $hostedCount;
        $upTotalPages = max(1, (int)ceil($upActiveTotal / $upPerPage));
        if ($upPage > $upTotalPages) {
            $upPage = $upTotalPages;
        }
        $upOffset = ($upPage - 1) * $upPerPage;
        $hostedMaxKb = max(128, min(10240, $this->app->config()->getInt('hosted_image_max_kb', 3500)));
        $uploadsBaseUrl = rtrim($this->app->baseUrl($request), '/');
        $myUploads = [];
        if ($tab === 'uploads') {
            $scopeCond = $uploadsSub === 'attachments' ? "scope <> 'hosted'" : "scope = 'hosted'";
            $rawUploads = $db->fetchAll(
                "SELECT id, scope, target_id, original_name, stored_name, mime_type, file_size, is_image, created_at
                 FROM " . $db->table('attachments') . "
                 WHERE owner_id = ? AND {$scopeCond}
                 ORDER BY created_at DESC, id DESC
                 LIMIT {$upPerPage} OFFSET {$upOffset}",
                [$userId]
            );
            $upBaseDir = rtrim(str_replace('\\', '/', MNC_UPLOADS), '/');
            foreach ($rawUploads as $ru) {
                $ru['img_w'] = 0;
                $ru['img_h'] = 0;
                if (!empty($ru['is_image'])) {
                    $rel = ltrim(str_replace('\\', '/', (string)$ru['stored_name']), '/');
                    if (str_starts_with($rel, 'uploads/') && !str_contains($rel, '..')) {
                        $fp = $upBaseDir . '/' . substr($rel, strlen('uploads/'));
                        if (is_file($fp)) {
                            $dim = @getimagesize($fp);
                            if (is_array($dim)) {
                                $ru['img_w'] = (int)($dim[0] ?? 0);
                                $ru['img_h'] = (int)($dim[1] ?? 0);
                            }
                        }
                    }
                }
                $myUploads[] = $ru;
            }
        }
        $dashboardPluginRows = $this->app->events()->filter('account.dashboard_rows', [], $freshUser, $this->app);
        if (!is_array($dashboardPluginRows)) {
            $dashboardPluginRows = [];
        }
        $unreadPmCount = 0;
        $totalInboxPm = 0;
        try {
            $unreadPmCount = $this->app->pm()->countUnread($userId);
            $totalInboxPm = (int)($db->fetchValue(
                'SELECT COUNT(*) FROM ' . $db->table('private_messages') . ' WHERE recipient_id = ? AND recipient_deleted = 0',
                [$userId]
            ) ?? 0);
        } catch (\Throwable) {
            $unreadPmCount = 0;
            $totalInboxPm = 0;
        }
        $forumPostCount = $this->app->forum()->countUserPosts($userId);
        $totalCommunityUsers = $this->app->users()->countActive();

        // Rollen-Aufschlüsselung für das Community-Dashboard
        $roleCountsRaw = $db->fetchAll(
            'SELECT role_slug, COUNT(*) AS cnt FROM ' . $db->table('users') . ' WHERE status = ? GROUP BY role_slug',
            [User::STATUS_ACTIVE]
        );
        $roleCountsMap = [];
        foreach ($roleCountsRaw as $rcr) {
            $roleCountsMap[(string)$rcr['role_slug']] = (int)$rcr['cnt'];
        }
        $allRoles = $this->app->roles()->all();
        $roleBreakdown = [];
        foreach ($allRoles as $rSlug => $rInfo) {
            if (in_array($rSlug, ['guest', 'banned'], true)) {
                continue;
            }
            $roleBreakdown[] = [
                'slug' => $rSlug,
                'label' => (string)$rInfo['label'],
                'color_hex' => (string)$rInfo['color_hex'],
                'count' => $roleCountsMap[$rSlug] ?? 0,
            ];
        }
        $uRoleSlug = (string)($freshUser['role_slug'] ?? 'user');
        $uRoleInfo = $allRoles[$uRoleSlug] ?? ['label' => ucfirst($uRoleSlug), 'hierarchy' => 20, 'color_hex' => '15803d'];
        $userRoleLabel = !empty($freshUser['is_main_admin']) ? 'Hauptadministrator' : (string)$uRoleInfo['label'];
        $uHier = !empty($freshUser['is_main_admin']) ? 100 : (int)($uRoleInfo['hierarchy'] ?? 20);
        $userRoleStars = match (true) {
            $uHier >= 100 => 7,
            $uHier >= 90 => 6,
            $uHier >= 70 => 5,
            $uHier >= 50 => 4,
            $uHier >= 40 => 3,
            $uHier >= 30 => 2,
            default => 1,
        };
        $profileGamingHtml = (string)$this->app->events()->filter('account.profile_gaming_extra', '', $freshUser, $this->app);
        $signatureExtraHtml = (string)$this->app->events()->filter('account.signature_extra', '', $freshUser, $this->app);
        $signatureInsertHtml = (string)$this->app->events()->filter('account.signature_insert_links', '', $freshUser, $this->app);

        $designChoices = ['' => 'Seiten-Standard'];
        if ($this->app->hasTheme('mynextcms')) {
            $designChoices['mynextcms:dark'] = 'MyNextCMS Modern (Dunkel)';
            $designChoices['mynextcms:light'] = 'MyNextCMS Modern (Hell)';
        }
        if ($this->app->hasTheme('mynextgaming')) {
            $designChoices['mynextgaming:light'] = 'mynextgamingV3 Hell';
            $designChoices['mynextgaming:dark'] = 'mynextgamingV3';
        }
        foreach (\MyNextCMS\Models\Style::PRESETS as $pKey => $pLabel) {
            $designChoices['default:' . $pKey] = $pLabel;
        }
        try {
            foreach ($this->app->styles()->listSwitchable() as $st) {
                $designChoices['style:' . (int)$st['id']] = (string)$st['name'];
            }
        } catch (\Throwable) {
            // Optional
        }

        return $this->app->renderPage('profile/account', [
            'pageTitle' => $this->app->translator()->get('profile.account_title'),
            'tab' => $tab,
            'user' => $freshUser,
            'userGroup' => $userGroup,
            'userRoleLabel' => $userRoleLabel,
            'userRoleStars' => $userRoleStars,
            'profileGamingHtml' => $profileGamingHtml,
            'signatureExtraHtml' => $signatureExtraHtml,
            'signatureInsertHtml' => $signatureInsertHtml,
            'designChoices' => $designChoices,
            'customFields' => $this->app->profileExtras()->getValuesForUser($userId, false),
            'galleryAvatars' => User::galleryAvatars(),
            'profileGbEntries' => $this->app->profileExtras()->listGuestbook($userId, 50),
            'friends' => $this->app->users()->listFriends($userId),
            'incomingRequests' => $this->app->users()->listIncomingFriendRequests($userId),
            'ignoredUsers' => $this->app->users()->listIgnored($userId),
            'forumFavorites' => $this->app->forumExtras()->listFavorites($userId),
            'mySubmissions' => $mySubmissions,
            'myLinks' => $myLinks,
            'myUploads' => $myUploads,
            'myUploadsCount' => $myUploadsCount,
            'hostedCount' => $hostedCount,
            'attachmentsCount' => $attachmentsCount,
            'uploadsSub' => $uploadsSub,
            'upPage' => $upPage,
            'upPerPage' => $upPerPage,
            'upTotalPages' => $upTotalPages,
            'hostedMaxKb' => $hostedMaxKb,
            'uploadsBaseUrl' => $uploadsBaseUrl,
            'dashboardPluginRows' => $dashboardPluginRows,
            'unreadPmCount' => $unreadPmCount,
            'totalInboxPm' => $totalInboxPm,
            'forumPostCount' => $forumPostCount,
            'totalCommunityUsers' => $totalCommunityUsers,
            'roleBreakdown' => $roleBreakdown,
            'effectivePermissions' => $this->app->permissions()->effectivePermissions($freshUser),
        ]);
    }

    public function confirmEmail(Request $request): Response
    {
        $token = $request->getString('token');
        $res = $this->app->auth()->confirmEmailChange($token, $request->clientIp());

        if ($res['ok']) {
            Session::flash('success', $this->app->translator()->get('profile.email_confirmed'));
        } else {
            Session::flash('danger', (string)($res['error'] ?? 'Bestätigung fehlgeschlagen.'));
        }

        return Response::redirect($this->app->auth()->check() ? 'index.php?route=account&tab=security' : 'index.php?route=login');
    }

    private function safeSendPm(int $senderId, int $recipientId, string $subject, string $body): void
    {
        if ($senderId <= 0 || $recipientId <= 0 || $senderId === $recipientId) {
            return;
        }
        try {
            $this->app->pm()->send($senderId, $recipientId, mb_substr($subject, 0, 140), $body);
        } catch (\Throwable) {
            // Optionale PN
        }
    }
}
