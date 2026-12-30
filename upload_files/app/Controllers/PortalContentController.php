<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use InvalidArgumentException;
use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Pagination;

/**
 * Frontend-Controller für Weblinks/Verweise, Inhalte einreichen, 1–5-Sterne-Bewertungen & Defekt-Meldungen.
 */
final class PortalContentController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    public function links(Request $request): Response
    {
        $cfg = $this->app->config();
        $focusId = $request->getInt('id', 0);
        $catId = $request->getInt('cat', 0);
        $search = trim($request->getString('q'));
        $letter = strtoupper(trim($request->getString('letter', '')));
        if ($letter !== '' && $letter !== '0-9' && !preg_match('/^[A-Z]$/', $letter)) {
            $letter = '';
        }
        $sort = $request->getString('sort', 'date_desc');
        if (!in_array($sort, ['date_desc', 'date_asc', 'title_asc', 'title_desc'], true)) {
            $sort = 'date_desc';
        }
        $page = max(1, $request->getInt('page', 1));
        $perPage = max(1, min(100, $cfg->getInt('content_links_per_page', 12)));
        $teaserLen = max(40, min(2000, $cfg->getInt('content_links_teaser_len', 250)));

        $db = $this->app->db();
        $cntTbl = $db->table('contents');
        $cTbl = $db->table('content_categories');
        $uTbl = $db->table('users');

        $orderSql = match ($sort) {
            'date_asc' => 'COALESCE(NULLIF(l.published_at, 0), l.created_at) ASC, l.id ASC',
            'title_asc' => 'LOWER(l.title) ASC, l.id DESC',
            'title_desc' => 'LOWER(l.title) DESC, l.id DESC',
            default => 'COALESCE(NULLIF(l.published_at, 0), l.created_at) DESC, l.id DESC',
        };

        $allRows = $db->fetchAll(
            "SELECT l.id, l.category_id, l.title, l.external_url AS url, l.body AS description,
                    l.teaser_image AS preview_image, l.author_id, l.author_name, l.status, l.min_role,
                    l.views_count AS clicks_count, l.is_broken,
                    COALESCE(NULLIF(l.published_at, 0), l.created_at) AS created_at, l.updated_at,
                    c.title AS category_title,
                    COALESCE(NULLIF(c.teaser_image, ''), pcat.teaser_image, '') AS category_image,
                    c.parent_id AS category_parent_id,
                    COALESCE(u.username, l.author_name, '') AS author_username,
                    u.role_slug AS author_role_slug, u.is_main_admin AS author_is_main_admin
             FROM {$cntTbl} l
             LEFT JOIN {$cTbl} c ON c.id = l.category_id
             LEFT JOIN {$cTbl} pcat ON pcat.id = c.parent_id
             LEFT JOIN {$uTbl} u ON u.id = l.author_id
             WHERE l.content_type = 'link' AND l.status = 'published'
             ORDER BY {$orderSql}
             LIMIT 1000"
        );

        $categories = $this->app->contents()->listCategories('link');
        $allCatsById = [];
        $catCards = [];
        $childCatsByParent = [];
        foreach ($categories as $rc) {
            if (!$this->app->auth()->hasMinRole((string)($rc['min_role'] ?? 'guest'))) {
                continue;
            }
            $cid = (int)$rc['id'];
            $pid = (int)($rc['parent_id'] ?? 0);
            $allCatsById[$cid] = $rc;
            if ($pid === 0) {
                $catCards[$cid] = [
                    'id' => $cid,
                    'title' => (string)$rc['title'],
                    'image' => (string)($rc['teaser_image'] ?? ''),
                    'count' => 0,
                    'latest' => null,
                ];
            } else {
                $childCatsByParent[$pid][] = [
                    'id' => $cid,
                    'title' => (string)$rc['title'],
                    'count' => 0,
                ];
            }
        }
        foreach ($categories as $rc) {
            $cid = (int)$rc['id'];
            $pid = (int)($rc['parent_id'] ?? 0);
            if ($pid > 0 && !isset($catCards[$pid]) && isset($allCatsById[$cid])) {
                $catCards[$cid] = [
                    'id' => $cid,
                    'title' => (string)$rc['title'],
                    'image' => (string)($rc['teaser_image'] ?? ''),
                    'count' => 0,
                    'latest' => null,
                ];
            }
        }

        $totalAll = 0;
        $filtered = [];
        $focusLink = null;
        foreach ($allRows as $row) {
            if (!$this->app->auth()->hasMinRole((string)$row['min_role'])) {
                continue;
            }
            $totalAll++;
            $cid = (int)($row['category_id'] ?? 0);
            $pid = (int)($row['category_parent_id'] ?? 0);
            $rootCatId = ($pid > 0 && isset($catCards[$pid])) ? $pid : $cid;

            if ($rootCatId > 0 && isset($catCards[$rootCatId])) {
                $catCards[$rootCatId]['count']++;
                if ($catCards[$rootCatId]['latest'] === null || (int)$row['created_at'] > (int)$catCards[$rootCatId]['latest']['created_at']) {
                    $catCards[$rootCatId]['latest'] = $row;
                }
            }
            if ($pid > 0 && isset($childCatsByParent[$pid])) {
                foreach ($childCatsByParent[$pid] as &$subItem) {
                    if ($subItem['id'] === $cid) {
                        $subItem['count']++;
                        break;
                    }
                }
                unset($subItem);
            }

            if ($focusId > 0) {
                if ((int)$row['id'] === $focusId) {
                    $focusLink = $row;
                    $filtered[] = $row;
                }
                continue;
            }

            if ($catId > 0 && $cid !== $catId && $rootCatId !== $catId) {
                continue;
            }
            if ($letter !== '') {
                $first = mb_strtoupper(mb_substr(ltrim((string)$row['title']), 0, 1));
                if ($letter === '0-9') {
                    if (!preg_match('/^[0-9]/', $first)) {
                        continue;
                    }
                } elseif ($first !== $letter) {
                    continue;
                }
            }
            if ($search !== '' && mb_stripos((string)$row['title'] . ' ' . (string)($row['description'] ?? '') . ' ' . (string)($row['url'] ?? ''), $search) === false) {
                continue;
            }
            $filtered[] = $row;
        }

        if ($focusId > 0 && $focusLink === null) {
            return $this->app->renderError(404, 'Verweis nicht gefunden', 'Der angeforderte Weblink existiert nicht.');
        }

        if ($focusLink !== null && $request->getInt('print', 0) === 1 && $cfg->getBool('content_print_enabled', true)) {
            $printItem = [
                'id' => (int)$focusLink['id'],
                'title' => (string)$focusLink['title'],
                'category_title' => (string)($focusLink['category_title'] ?? ''),
                'author_name' => (string)($focusLink['author_username'] ?? 'Redaktion'),
                'published_at' => (int)$focusLink['created_at'],
                'created_at' => (int)$focusLink['created_at'],
                'teaser_image' => (string)($focusLink['preview_image'] ?? ''),
                'source_name' => (string)$focusLink['title'],
                'source_url' => (string)$focusLink['url'],
            ];
            return Response::html($this->app->view()->render('content/print', [
                'item' => $printItem,
                'sectionHeading' => 'Verweise',
                'bodyHtml' => \MyNextCMS\Services\Bbcode::toHtml((string)($focusLink['description'] ?? '')),
                'sourceUrl' => $this->app->baseUrl($request) . '/index.php?route=links&id=' . (int)$focusLink['id'],
                'isDocExport' => false,
                'autoPrint' => $request->getInt('pdf', 0) === 1,
            ]));
        }

        $totalFiltered = count($filtered);
        $visible = $focusLink !== null ? $filtered : array_slice($filtered, ($page - 1) * $perPage, $perPage);
        $ids = [];
        foreach ($visible as &$row) {
            if ($focusLink === null && isset($row['description']) && mb_strlen((string)$row['description']) > $teaserLen && !str_contains((string)$row['description'], '[img]')) {
                $row['description'] = rtrim(mb_substr((string)$row['description'], 0, $teaserLen - 1)) . '…';
            }
            $ids[] = (int)$row['id'];
        }
        unset($row);

        $ratingsMap = $this->app->ratings()->summariesForIds('link', $ids);
        $commentCounts = [];
        if ($ids !== []) {
            $cmTbl = $db->table('comments');
            $inSql = implode(',', array_map('intval', $ids));
            $cntRows = $db->fetchAll(
                "SELECT target_id, COUNT(*) AS cnt FROM {$cmTbl} WHERE scope = 'link' AND status = 'approved' AND target_id IN ({$inSql}) GROUP BY target_id"
            );
            foreach ($cntRows as $cr) {
                $commentCounts[(int)$cr['target_id']] = (int)$cr['cnt'];
            }
        }
        foreach ($visible as &$row) {
            $lid = (int)$row['id'];
            $row['rating'] = $ratingsMap[$lid] ?? ['avg' => 0.0, 'count' => 0];
            $row['comment_count'] = $commentCounts[$lid] ?? 0;
        }
        unset($row);

        $pagination = new Pagination($totalFiltered, $perPage, $page);
        $baseUrl = 'index.php?route=links'
            . ($focusId > 0 ? '&id=' . $focusId : '')
            . ($catId > 0 ? '&cat=' . $catId : '')
            . ($letter !== '' ? '&letter=' . urlencode($letter) : '')
            . ($sort !== 'date_desc' ? '&sort=' . urlencode($sort) : '')
            . ($search !== '' ? '&q=' . urlencode($search) : '');

        $linkSubmitRole = $cfg->getString('content_submit_role_links', 'user');
        $canSubmitLink = $cfg->getBool('content_submissions_enabled', true)
            && $linkSubmitRole !== 'none'
            && $this->app->auth()->check()
            && $this->app->auth()->can('content.submit')
            && $this->app->auth()->hasMinRole($linkSubmitRole);
        $linkTitle = $focusLink !== null
            ? (string)$focusLink['title']
            : (trim($cfg->getString('content_archive_title_links', '')) ?: 'Verweise & Weblinks');

        $blMinRole = $cfg->getString('brokenlink_min_role', $cfg->getBool('brokenlink_guests_allowed', true) ? 'guest' : 'user');
        $canReportBroken = $blMinRole !== 'none' && $this->app->auth()->hasMinRole($blMinRole);
        $blCapMode = $cfg->getString('brokenlink_captcha_mode', 'none');

        $isLoggedIn = $this->app->auth()->check();
        $guestsAllowed = $cfg->getBool('comment_guests_allowed', false);
        $canComment = $isLoggedIn ? $this->app->auth()->can('comments.create') : $guestsAllowed;
        $appSecret = (string)$cfg->file('security.app_secret', 'mnc_cm');
        $focusComments = $focusLink !== null
            ? $this->app->comments()->listForTarget('link', (int)$focusLink['id'], true, $cfg->getString('comment_order', 'desc'))
            : [];

        foreach ($catCards as $ccId => &$ccRow) {
            $ccRow['themes'] = $childCatsByParent[$ccId] ?? [];
        }
        unset($ccRow);

        $activeRootForSubs = 0;
        if ($catId > 0) {
            if (isset($childCatsByParent[$catId])) {
                $activeRootForSubs = $catId;
            } elseif (isset($allCatsById[$catId]) && (int)($allCatsById[$catId]['parent_id'] ?? 0) > 0) {
                $activeRootForSubs = (int)$allCatsById[$catId]['parent_id'];
            }
        }
        $activeSubCats = $activeRootForSubs > 0 ? ($childCatsByParent[$activeRootForSubs] ?? []) : [];

        return $this->app->renderPage('content/links', [
            'pageTitle' => $linkTitle,
            'focusLink' => $focusLink,
            'focusComments' => $focusComments,
            'links' => $visible,
            'totalAll' => $totalAll,
            'totalFiltered' => $totalFiltered,
            'categories' => $categories,
            'catCards' => array_values($catCards),
            'activeSubCats' => $activeSubCats,
            'activeRootForSubs' => $activeRootForSubs,
            'activeCategory' => $catId,
            'letter' => $letter,
            'sort' => $sort,
            'search' => $search,
            'canSubmit' => $canSubmitLink,
            'canReportBroken' => $canReportBroken,
            'brokenCaptchaMode' => $blCapMode,
            'brokenCaptchaHtml' => ($canReportBroken && $blCapMode === 'standard') ? $this->app->captcha()->renderWidget() : '',
            'canComment' => $canComment,
            'isGuestCommenter' => !$isLoggedIn,
            'commentAllowBbcode' => $cfg->getBool('comment_allow_bbcode', true),
            'commentAllowSmilies' => $cfg->getBool('comment_allow_smilies', true),
            'commentAllowImages' => $cfg->getBool('comment_allow_images', true),
            'commentMaxLen' => max(100, min(10000, $cfg->getInt('comment_max_len', 10000))),
            'commentGuardHtml' => ($focusLink !== null && !$isLoggedIn && $canComment) ? \MyNextCMS\Services\Captcha::renderFormGuard($appSecret) : '',
            'commentCaptchaHtml' => ($focusLink !== null && !$isLoggedIn && $canComment) ? $this->app->captcha()->renderWidget() : '',
            'canModerate' => $this->app->auth()->can('comments.moderate'),
            'paginationHtml' => $pagination->render($baseUrl),
        ]);
    }

    public function linkGo(Request $request): Response
    {
        $id = $request->getInt('id', 0);
        $link = $this->app->links()->findById($id);
        if ($link === null || (string)$link['status'] !== 'published') {
            return $this->app->renderError(404, 'Verweis nicht gefunden', 'Der angeforderte Weblink existiert nicht.');
        }
        if (!$this->app->auth()->hasMinRole((string)$link['min_role'])) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Für diesen Verweis fehlen Ihnen die erforderlichen Rechte.');
        }

        $safeUrl = Security::sanitizeUrl((string)$link['url'], false);
        if ($safeUrl === '') {
            return $this->app->renderError(400, 'Ungültiges Linkziel', 'Das gespeicherte Linkziel ist ungültig.');
        }

        if (!isset($_SESSION['_mnc_clicked_links']) || !is_array($_SESSION['_mnc_clicked_links'])) {
            $_SESSION['_mnc_clicked_links'] = [];
        }
        if (empty($_SESSION['_mnc_clicked_links'][$id])) {
            $_SESSION['_mnc_clicked_links'][$id] = time();
            $this->app->links()->incrementClicks($id);
        }

        return Response::redirect($safeUrl, 302);
    }

    public function submit(Request $request): Response
    {
        $user = $this->app->auth()->user();
        if ($user === null) {
            Session::flash('warning', 'Bitte melden Sie sich an, um einen Inhalt oder Weblink einzureichen.');
            return Response::redirect('index.php?route=login');
        }
        if (!$this->app->auth()->can('content.submit')) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Ihr Benutzerkonto darf derzeit keine Inhalte einreichen.');
        }

        $cfg = $this->app->config();
        if (!$cfg->getBool('content_submissions_enabled', true)) {
            return $this->app->renderError(403, 'Einreichungen deaktiviert', 'Das Einsenden neuer Inhalte ist derzeit in der Konfiguration deaktiviert.');
        }

        $selectedType = $request->isPost()
            ? $request->postString('submit_type', 'news')
            : $request->getString('type', 'news');
        if (!in_array($selectedType, ['news', 'article', 'download', 'link'], true)) {
            $selectedType = 'news';
        }

        $roleCfgKey = match ($selectedType) {
            'article' => 'content_submit_role_articles',
            'download' => 'content_submit_role_downloads',
            'link' => 'content_submit_role_links',
            default => 'content_submit_role_news',
        };
        $reqSubmitRole = $cfg->getString($roleCfgKey, 'user');
        if ($reqSubmitRole === 'none' || !$this->app->auth()->hasMinRole($reqSubmitRole)) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Das Einsenden für diesen Inhaltstyp ist für Ihren Benutzerstatus nicht freigegeben.');
        }

        $error = '';
        $form = [
            'submit_type' => $selectedType,
            'category_id' => $request->postInt('category_id', 0),
            'title' => $request->postString('title'),
            'url' => $request->postString('url'),
            'teaser' => $request->postString('teaser'),
            'body' => $request->postString('body'),
        ];

        if ($request->isPost()) {
            if (!Security::checkRateLimit('content_submit', $request->clientIp(), 6, 600)) {
                $error = $this->app->translator()->get('error.rate_limit');
            } else {
                try {
                    $title = $this->app->captcha()->censorText($form['title']);
                    $body = $this->app->captcha()->censorText($form['body']);
                    $teaser = $this->app->captcha()->censorText($form['teaser']);

                    if ($selectedType === 'link') {
                        $newId = $this->app->links()->create([
                            'category_id' => $form['category_id'],
                            'title' => $title,
                            'url' => $form['url'],
                            'description' => $body,
                            'author_id' => (int)$user['id'],
                            'author_name' => (string)$user['username'],
                            'status' => 'pending',
                            'min_role' => 'guest',
                        ]);
                        $this->notifyTeam(
                            (int)$user['id'],
                            (string)$user['username'],
                            'Neue Weblink-Einreichung: ' . $title,
                            'Benutzer [b]' . (string)$user['username'] . '[/b] hat den Weblink [b]' . $title . '[/b] (' . $form['url'] . ") eingereicht.\n\nFreigabe im ACP unter: Inhalte -> Einreichungen (ID #" . $newId . ').'
                        );
                    } else {
                        if (mb_strlen(trim($body)) < 10) {
                            throw new InvalidArgumentException('Bitte geben Sie einen aussagekräftigen Text (mindestens 10 Zeichen) ein.');
                        }
                        $externalUrl = $selectedType === 'download' ? $form['url'] : '';
                        if ($selectedType === 'download' && Security::sanitizeUrl($externalUrl, false) === '') {
                            throw new InvalidArgumentException('Bitte geben Sie für Download-Einreichungen eine gültige Download-URL (https://...) an.');
                        }

                        $newId = $this->app->contents()->create([
                            'content_type' => $selectedType,
                            'category_id' => $form['category_id'],
                            'title' => $title,
                            'teaser' => $teaser,
                            'body' => $body,
                            'external_url' => $externalUrl,
                            'author_id' => (int)$user['id'],
                            'author_name' => (string)$user['username'],
                            'status' => 'pending',
                            'allow_comments' => 1,
                            'min_role' => 'guest',
                        ]);
                        $typeLabel = match ($selectedType) {
                            'article' => 'Artikel',
                            'download' => 'Download',
                            default => 'News',
                        };
                        $this->notifyTeam(
                            (int)$user['id'],
                            (string)$user['username'],
                            'Neue ' . $typeLabel . '-Einreichung: ' . $title,
                            'Benutzer [b]' . (string)$user['username'] . '[/b] hat einen Beitrag vom Typ [b]' . $typeLabel . '[/b] mit dem Titel [b]' . $title . "[/b] eingereicht.\n\nFreigabe im ACP unter: Inhalte -> Einreichungen (ID #" . $newId . ').'
                        );
                    }

                    $this->app->auth()->audit((int)$user['id'], 'content.submitted', [
                        'type' => $selectedType,
                        'title' => $title,
                    ], $request->clientIp());

                    Session::flash('success', 'Vielen Dank! Ihre Einreichung wurde gespeichert und wartet auf Freigabe durch das Team.');
                    return Response::redirect($selectedType === 'link' ? 'index.php?route=links' : 'index.php?route=submit&type=' . $selectedType);
                } catch (InvalidArgumentException $ex) {
                    $error = $ex->getMessage();
                }
            }
        }

        return $this->app->renderPage('content/submit', [
            'pageTitle' => 'Inhalt einreichen',
            'form' => $form,
            'error' => $error,
            'categoriesByType' => [
                'news' => $this->app->contents()->listCategories('news'),
                'article' => $this->app->contents()->listCategories('article'),
                'download' => $this->app->contents()->listCategories('download'),
                'link' => $this->app->contents()->listCategories('link'),
            ],
        ]);
    }

    public function rateItem(Request $request): Response
    {
        $scope = $request->postString('scope', 'content');
        $targetId = $request->postInt('target_id', 0);
        $rating = $request->postInt('rating', 0);
        $returnUrl = $this->safeLocalReturnUrl($request->postString('return_url', 'index.php?route=home'));

        if (!Security::checkRateLimit('rate_item', $request->clientIp(), 20, 300)) {
            Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
            return Response::redirect($returnUrl);
        }

        if ($scope === 'content') {
            $item = $this->app->contents()->findById($targetId);
            if ($item === null || (string)$item['status'] !== 'published') {
                Session::flash('danger', 'Der zu bewertende Inhalt wurde nicht gefunden.');
                return Response::redirect($returnUrl);
            }
        } elseif ($scope === 'link') {
            $link = $this->app->links()->findById($targetId);
            if ($link === null || (string)$link['status'] !== 'published') {
                Session::flash('danger', 'Der zu bewertende Weblink wurde nicht gefunden.');
                return Response::redirect($returnUrl);
            }
        } else {
            Session::flash('danger', 'Ungültiger Bewertungsbereich.');
            return Response::redirect($returnUrl);
        }

        try {
            $res = $this->app->ratings()->rate(
                $scope,
                $targetId,
                $rating,
                $this->app->auth()->id(),
                $request->clientIp(),
                (string)$this->app->config()->file('app_secret', '')
            );
            Session::flash(
                'success',
                $res['updated']
                    ? 'Ihre Bewertung wurde auf ' . $rating . ' von 5 Sternen aktualisiert.'
                    : 'Vielen Dank für Ihre Bewertung (' . $rating . ' von 5 Sternen)!'
            );
        } catch (InvalidArgumentException $ex) {
            Session::flash('danger', $ex->getMessage());
        }

        return Response::redirect($returnUrl);
    }

    public function reportBroken(Request $request): Response
    {
        $cfg = $this->app->config();
        $scope = $request->postString('scope', 'download');
        $targetId = $request->postInt('target_id', 0);
        $reason = trim($request->postString('reason'));
        $returnUrl = $this->safeLocalReturnUrl($request->postString('return_url', 'index.php?route=home'));

        $blMinRole = $cfg->getString('brokenlink_min_role', $cfg->getBool('brokenlink_guests_allowed', true) ? 'guest' : 'user');
        if ($blMinRole === 'none' || !$this->app->auth()->hasMinRole($blMinRole)) {
            Session::flash('warning', 'Sie besitzen nicht den erforderlichen Benutzerstatus, um defekte Inhalte zu melden.');
            return Response::redirect($returnUrl);
        }

        $blCapMode = $cfg->getString('brokenlink_captcha_mode', 'none');
        if ($blCapMode === 'standard') {
            if (!$this->app->captcha()->verify($request)) {
                Session::flash('danger', 'Die Sicherheitsprüfung (Captcha) wurde nicht korrekt beantwortet.');
                return Response::redirect($returnUrl);
            }
        } elseif ($blCapMode === 'word') {
            $expectedWord = mb_strtolower(trim($cfg->getString('brokenlink_word_captcha')));
            $givenWord = mb_strtolower(trim($request->postString('broken_word_captcha')));
            if ($expectedWord !== '' && $givenWord !== $expectedWord) {
                Session::flash('danger', 'Das eingegebene Sicherheitswort ist nicht korrekt.');
                return Response::redirect($returnUrl);
            }
        }

        if (!Security::checkRateLimit('report_broken', $request->clientIp(), 5, 600)) {
            Session::flash('danger', $this->app->translator()->get('error.rate_limit'));
            return Response::redirect($returnUrl);
        }

        $targetTitle = '';
        if ($scope === 'download') {
            $item = $this->app->contents()->findById($targetId);
            if ($item === null || (string)$item['content_type'] !== 'download' || (string)$item['status'] !== 'published') {
                Session::flash('danger', 'Download nicht gefunden.');
                return Response::redirect($returnUrl);
            }
            $targetTitle = (string)$item['title'];
        } elseif ($scope === 'link') {
            $link = $this->app->links()->findById($targetId);
            if ($link === null || (string)$link['status'] !== 'published') {
                Session::flash('danger', 'Weblink nicht gefunden.');
                return Response::redirect($returnUrl);
            }
            $targetTitle = (string)$link['title'];
        } else {
            Session::flash('danger', 'Ungültiger Meldungstyp.');
            return Response::redirect($returnUrl);
        }

        $user = $this->app->auth()->user();
        $reporterId = $user !== null ? (int)$user['id'] : 0;
        $reporterName = $user !== null ? (string)$user['username'] : 'Besucher';

        if ($reason === '') {
            $reason = 'Ziel nicht erreichbar / defekt gemeldet.';
        }

        $reportId = $this->app->links()->createBrokenReport(
            $scope,
            $targetId,
            $targetTitle,
            $reporterId,
            $reporterName,
            $this->app->captcha()->censorText($reason)
        );

        $this->app->auth()->audit($reporterId, 'portal.broken_reported', [
            'report_id' => $reportId,
            'scope' => $scope,
            'target_id' => $targetId,
            'title' => $targetTitle,
        ], $request->clientIp());

        $scopeLabel = $scope === 'download' ? 'Download' : 'Weblink';
        $pmSubject = 'Defekter ' . $scopeLabel . ' gemeldet: ' . $targetTitle;
        $pmBody = $reporterName . ' hat den ' . $scopeLabel . ' [b]' . $targetTitle . '[/b] (ID #' . $targetId . ") als defekt gemeldet.\n\nGrund: " . $reason . "\nBearbeitung im ACP unter: Sonstiges -> Defekt-Meldungen.";
        $configuredRecipients = $cfg->get('brokenlink_notify_users', null);
        if (is_array($configuredRecipients)) {
            $senderId = $reporterId > 0 ? $reporterId : 1;
            foreach (array_values(array_unique(array_filter(array_map('intval', $configuredRecipients), static fn(int $v): bool => $v > 0))) as $rcptId) {
                if ($rcptId === $reporterId) {
                    continue;
                }
                try {
                    $this->app->pm()->send($senderId, $rcptId, $pmSubject, $pmBody);
                } catch (\Throwable) {
                }
            }
        } else {
            $this->notifyTeam($reporterId, $reporterName, $pmSubject, $pmBody);
        }
        $this->app->notifyEvent(
            'submit',
            $pmSubject,
            $reporterName . ' hat den ' . $scopeLabel . ' "' . $targetTitle . "\" (ID #{$targetId}) als defekt gemeldet.\nGrund: " . $reason,
            $reporterId
        );

        Session::flash('success', 'Vielen Dank für den Hinweis! Das Team wurde informiert und prüft den ' . $scopeLabel . '.');
        return Response::redirect($returnUrl);
    }

    /**
     * DSGVO-konforme Content-Wrapper-Ansicht (route=embed&id=... oder &slug=...).
     */
    public function embed(Request $request): Response
    {
        $id = $request->getInt('id', 0);
        $slug = $request->getString('slug');
        $wrapper = $id > 0
            ? $this->app->wrappers()->findById($id)
            : ($slug !== '' ? $this->app->wrappers()->findBySlug($slug) : null);

        if ($wrapper === null || empty($wrapper['is_active'])) {
            return $this->app->renderError(404, 'Einbettung nicht gefunden', 'Der angeforderte Content-Wrapper existiert nicht.');
        }
        if (!$this->app->auth()->hasMinRole((string)$wrapper['min_role'])) {
            return $this->app->renderError(403, 'Zugriff verweigert', 'Für diesen Inhalt fehlen Ihnen die erforderlichen Rechte.');
        }

        $loadNow = empty($wrapper['require_consent']) || $request->getInt('load', 0) === 1;
        return $this->app->renderPage('content/embed', [
            'pageTitle' => (string)$wrapper['title'],
            'wrapper' => $wrapper,
            'loadNow' => $loadNow,
        ]);
    }

    private function safeLocalReturnUrl(string $raw): string
    {
        $trimmed = trim($raw);
        if (str_starts_with($trimmed, 'index.php')) {
            return Security::sanitizeUrl($trimmed, true);
        }
        return 'index.php?route=home';
    }

    private function notifyTeam(int $senderId, string $senderName, string $subject, string $body): void
    {
        try {
            $uTable = $this->app->db()->table('users');
            $team = $this->app->db()->fetchAll(
                "SELECT id FROM {$uTable} WHERE status = 1 AND (is_main_admin = 1 OR role_slug IN ('mainadmin','admin','supermod','mod')) LIMIT 10"
            );
            $effectiveSender = $senderId;
            if ($effectiveSender <= 0 && $team !== []) {
                $effectiveSender = (int)$team[0]['id'];
            }
            if ($effectiveSender <= 0) {
                return;
            }
            foreach ($team as $member) {
                $rid = (int)$member['id'];
                if ($rid > 0) {
                    $this->app->pm()->send($effectiveSender, $rid, mb_substr($subject, 0, 140), $body);
                }
            }
        } catch (\Throwable) {
            // Team-PN ist optional; Kernaktion bleibt erfolgreich
        }
    }
}
