<?php
declare(strict_types=1);

namespace MyNextCMS\Controllers;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Captcha;
use MyNextCMS\Services\FaqHelpRenderer;
use MyNextCMS\Services\Pagination;
use MyNextCMS\Services\UrlRewriter;

/**
 * Frontend-Controller für Startseite, FAQ, Kontakt, Rechtliches, HTML-/XML-Sitemap & RSS-Feed.
 */
final class SiteController
{
    public function __construct(
        private readonly App $app
    ) {
    }

    public function home(Request $request): Response
    {
        $cfg = $this->app->config();
        $frontpageMode = $cfg->getString('frontpage_mode', 'classic_grid');
        if (!in_array($frontpageMode, ['classic_grid', 'news_only', 'static_page'], true)) {
            $frontpageMode = 'classic_grid';
        }

        if ($frontpageMode === 'static_page') {
            $pageId = $cfg->getInt('frontpage_page_id', 0);
            if ($pageId > 0) {
                $staticPage = $this->app->contents()->findById($pageId);
                if (
                    $staticPage !== null
                    && (string)$staticPage['status'] === 'published'
                    && $this->app->auth()->hasMinRole((string)$staticPage['min_role'])
                ) {
                    return $this->app->renderPage('home', [
                        'pageTitle' => (string)$staticPage['title'],
                        'frontpageMode' => 'static_page',
                        'frontpageStaticPage' => $staticPage,
                        'frontpageStaticHtml' => Bbcode::toHtml((string)$staticPage['body']),
                        'latestNews' => [],
                        'latestArticles' => [],
                        'latestDownloads' => [],
                        'latestTopics' => [],
                        'portalStats' => ['members' => $this->app->users()->countActive(), 'contents' => 0, 'forum_posts' => 0, 'events' => 0],
                        'memberCount' => $this->app->users()->countActive(),
                        'roles' => $this->app->roles()->all(),
                    ]);
                }
            }
        }

        $rawElems = trim($cfg->getString('frontpage_elements', ''));
        $hasLatestNewsToken = preg_match('/(?:^|\R)\s*(?:news:latest|news&contentid=new)\s*(?:$|\R)/i', $rawElems) === 1;
        $newsLimit = max(0, min(20, $cfg->getInt('frontpage_news_limit', 6)));
        $effectiveNewsLimit = $hasLatestNewsToken ? max(1, $newsLimit) : $newsLimit;
        $articlesLimit = $frontpageMode === 'news_only' ? 0 : max(0, min(20, $cfg->getInt('frontpage_articles_limit', 5)));
        $downloadsLimit = $frontpageMode === 'news_only' ? 0 : max(0, min(20, $cfg->getInt('frontpage_downloads_limit', 5)));
        $forumLimit = $frontpageMode === 'news_only' ? 0 : max(0, min(20, $cfg->getInt('frontpage_forum_limit', 5)));

        $teaserLen = max(60, min(1000, $cfg->getInt('content_teaser_len', 240)));
        $newsPage = max(1, $request->getInt('page', 1));
        if ($effectiveNewsLimit > 0) {
            $newsRes = $this->app->contents()->listByType('news', 'published', 0, '', $newsPage, $effectiveNewsLimit, 0, 0, 'default', true);
            $totalNews = (int)$newsRes['total'];
            $news = $newsRes['items'];
            $newsPaginationHtml = (new Pagination($totalNews, $effectiveNewsLimit, $newsPage))->renderClassic('index.php?route=home', 10);
        } else {
            $totalNews = (int)($this->app->db()->fetchValue(
                'SELECT COUNT(*) FROM ' . $this->app->db()->table('contents') . " WHERE content_type = 'news' AND status = 'published'"
            ) ?? 0);
            $news = [];
            $newsPaginationHtml = '';
        }
        foreach ($news as &$n) {
            $teaserRaw = trim((string)($n['teaser'] ?? ''));
            $bodyRaw = (string)($n['body'] ?? '');
            $n['excerpt'] = $teaserRaw !== ''
                ? Bbcode::toPlainText($teaserRaw, $teaserLen)
                : Bbcode::toPlainText($bodyRaw, $teaserLen);
            $n['body_html'] = Bbcode::toHtml($teaserRaw !== '' ? $teaserRaw : $bodyRaw);
            $n['has_more'] = $teaserRaw !== '' && $teaserRaw !== trim($bodyRaw);
            $n['comment_count'] = $this->app->comments()->countForTarget('content', (int)$n['id']);
        }
        unset($n);

        $articles = $articlesLimit > 0 ? $this->app->contents()->latestPublished(['article'], $articlesLimit) : [];
        $downloads = $downloadsLimit > 0 ? $this->app->contents()->latestPublished(['download'], $downloadsLimit) : [];

        $db = $this->app->db();
        $latestTopics = [];
        if ($forumLimit > 0) {
            $t = $db->table('forum_topics');
            $b = $db->table('forum_boards');
            $u = $db->table('users');
            $rawTopics = $db->fetchAll(
                "SELECT t.id, t.title, t.replies_count, t.views_count, t.last_post_at, t.created_at,
                        t.last_post_author_id, t.last_post_author_name, t.author_id, t.author_name,
                        b.title AS board_title, b.min_role_read, u.role_slug, u.is_main_admin
                 FROM {$t} t
                 INNER JOIN {$b} b ON b.id = t.board_id
                 LEFT JOIN {$u} u ON u.id = CASE WHEN t.last_post_author_id > 0 THEN t.last_post_author_id ELSE t.author_id END
                 ORDER BY t.last_post_at DESC, t.id DESC LIMIT " . ($forumLimit + 10)
            );
            foreach ($rawTopics as $rt) {
                if (!$this->app->auth()->hasMinRole((string)$rt['min_role_read'])) {
                    continue;
                }
                $latestTopics[] = $rt;
                if (count($latestTopics) >= $forumLimit) {
                    break;
                }
            }
        }

        $stats = [
            'members' => $this->app->users()->countActive(),
            'contents' => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('contents') . " WHERE status = 'published'") ?? 0),
            'forum_posts' => (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_posts')) ?? 0),
            'events' => count($this->app->calendar()->listUpcoming(20)),
        ];

        $homeTitle = trim($cfg->getString('frontpage_title', ''));
        $frontpageBlocks = [];
        $frontpagePagesBySlug = [];
        if ($rawElems !== '') {
            foreach (preg_split('/\r?\n/', $rawElems) ?: [] as $ln) {
                $tok = strtolower(trim($ln));
                if ($tok === '') {
                    continue;
                }
                if ($tok === 'news:latest' || $tok === 'news&contentid=new') {
                    $frontpageBlocks[] = 'news_latest';
                } elseif (in_array($tok, ['news', 'articles', 'forum', 'downloads'], true)) {
                    $frontpageBlocks[] = $tok;
                } elseif (str_starts_with($tok, 'page:')) {
                    $pSlug = trim(substr($tok, 5));
                    if ($pSlug !== '' && preg_match('/^[a-z0-9\-_]+$/', $pSlug) === 1) {
                        $pg = $this->app->contents()->findBySlug('page', $pSlug);
                        if ($pg !== null && (string)$pg['status'] === 'published' && $this->app->auth()->hasMinRole((string)$pg['min_role'])) {
                            $frontpageBlocks[] = 'page:' . $pSlug;
                            $frontpagePagesBySlug[$pSlug] = [
                                'title' => (string)$pg['title'],
                                'html' => Bbcode::toHtml((string)$pg['body']),
                            ];
                        }
                    }
                } elseif (preg_match('/^(?:content|page):(\d+)$/', $tok, $cm) === 1) {
                    $cid = (int)$cm[1];
                    $pg = $this->app->contents()->findById($cid);
                    if ($pg !== null && (string)$pg['status'] === 'published' && $this->app->auth()->hasMinRole((string)$pg['min_role'])) {
                        $k = 'id_' . $cid;
                        $frontpageBlocks[] = 'page:' . $k;
                        $frontpagePagesBySlug[$k] = [
                            'title' => (string)$pg['title'],
                            'html' => Bbcode::toHtml((string)$pg['body']),
                        ];
                    }
                }
            }
        }
        if ($frontpageBlocks === []) {
            $frontpageBlocks = $frontpageMode === 'news_only'
                ? ['news']
                : ['news', 'articles', 'forum', 'downloads'];
        }

        return $this->app->renderPage('home', [
            'pageTitle' => $homeTitle !== '' ? $homeTitle : $cfg->getString('site_name', 'MyNextCMS'),
            'frontpageMode' => $frontpageMode,
            'frontpageBlocks' => $frontpageBlocks,
            'frontpagePagesBySlug' => $frontpagePagesBySlug,
            'frontpageStaticPage' => null,
            'frontpageStaticHtml' => '',
            'latestNews' => $news,
            'totalNews' => $totalNews,
            'newsPaginationHtml' => $newsPaginationHtml,
            'latestArticles' => $articles,
            'latestDownloads' => $downloads,
            'latestTopics' => $latestTopics,
            'portalStats' => $stats,
            'memberCount' => $stats['members'],
            'roles' => $this->app->roles()->all(),
        ]);
    }

    public function faq(Request $request): Response
    {
        $search = trim($request->getString('q'));
        $activeCat = $request->getInt('cat', $request->getInt('catid', 0));
        $openFaqId = $request->getInt('id', $request->getInt('answer', 0));
        $activePlugins = array_keys($this->app->plugins()->booted());
        $items = $this->app->faqs()->listItems(true, $search, 0, $activePlugins);

        $allCatsMeta = [];
        foreach ($this->app->faqs()->listCategories($activePlugins) as $cRow) {
            if (!$this->app->auth()->hasMinRole((string)($cRow['min_role'] ?? 'guest'))) {
                continue;
            }
            $allCatsMeta[(int)$cRow['id']] = $cRow;
        }

        $catBuckets = [];
        $grouped = [];
        $totalItems = 0;
        $activeFaq = null;

        foreach ($items as $it) {
            if (!$this->app->auth()->hasMinRole((string)$it['min_role'])) {
                continue;
            }
            $cid = (int)($it['category_id'] ?? 0);
            if ($cid > 0 && $allCatsMeta !== [] && !isset($allCatsMeta[$cid])) {
                continue;
            }
            $catTitle = (string)($it['category_title'] ?: 'Allgemein');
            $it['category_title'] = $catTitle;
            $rawAns = (string)$it['answer'];
            $it['subtitle_html'] = FaqHelpRenderer::renderSubtitleLead((string)($it['subtitle'] ?? ''));
            $it['answer_html'] = FaqHelpRenderer::renderIfTemplate($rawAns) ?? Bbcode::toHtml($rawAns);
            $grouped[$catTitle][] = $it;
            if (!isset($catBuckets[$cid])) {
                $catBuckets[$cid] = [
                    'id' => $cid,
                    'title' => $catTitle,
                    'description' => (string)($allCatsMeta[$cid]['description'] ?? ''),
                    'items' => [],
                ];
            }
            $catBuckets[$cid]['items'][] = $it;
            $totalItems++;

            if ($openFaqId > 0 && (int)$it['id'] === $openFaqId) {
                $activeFaq = $it;
            }
        }

        if ($activeFaq !== null) {
            $activeCat = (int)($activeFaq['category_id'] ?? 0);
        } elseif ($activeCat > 0 && !isset($catBuckets[$activeCat])) {
            $activeCat = 0;
        }

        $activeCategoryTitle = ($activeCat > 0 && isset($catBuckets[$activeCat]))
            ? (string)$catBuckets[$activeCat]['title']
            : '';

        return $this->app->renderPage('site/faq', [
            'pageTitle' => $activeCategoryTitle !== ''
                ? 'FAQ - Häufig gestellte Fragen · ' . $activeCategoryTitle
                : 'FAQ - Häufig gestellte Fragen',
            'groupedFaqs' => $grouped,
            'faqCategories' => array_values($catBuckets),
            'activeCat' => $activeCat,
            'activeCategoryTitle' => $activeCategoryTitle,
            'openFaqId' => $activeFaq !== null ? (int)$activeFaq['id'] : 0,
            'activeFaq' => $activeFaq,
            'totalCategories' => count($catBuckets),
            'totalItems' => $totalItems,
            'search' => $search,
        ]);
    }

    public function contact(Request $request): Response
    {
        $error = '';
        $currentUser = $this->app->auth()->user();
        $old = [
            'name' => $currentUser !== null ? (string)$currentUser['username'] : '',
            'email' => '',
            'subject' => '',
            'message' => '',
            'helpdesk_id' => 0,
            'send_copy' => false,
        ];
        $appSecret = (string)$this->app->config()->file('security.app_secret', 'mnc_contact');
        $helpdeskList = $this->resolveHelpdeskRecipients();

        if ($request->isPost()) {
            $old = [
                'name' => $request->postString('name'),
                'email' => strtolower($request->postString('email')),
                'subject' => $request->postString('subject'),
                'message' => $request->postString('message'),
                'helpdesk_id' => $request->postInt('helpdesk_id', 0),
                'send_copy' => $request->postBool('send_copy'),
            ];

            $limit = max(1, $this->app->config()->getInt('contact_rate_limit', 3));
            if (!Security::checkRateLimit('contact_form', $request->clientIp(), $limit, 900)) {
                $error = $this->app->translator()->get('error.rate_limit');
            } elseif (!Captcha::verifyFormGuard($request, $appSecret, 1)) {
                $error = 'Spam-Prüfung fehlgeschlagen. Bitte warten Sie einen Moment und senden Sie das Formular erneut.';
            } elseif (!$this->app->captcha()->verify($request)) {
                $error = 'Der eingegebene Sicherheitscode ist nicht korrekt. Bitte versuchen Sie es erneut.';
            } elseif (mb_strlen($old['name']) < 2 || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
                $error = 'Bitte geben Sie Ihren Namen und eine gültige E-Mail-Adresse ein.';
            } elseif (mb_strlen($old['subject']) < 3 || mb_strlen($old['message']) < 10) {
                $error = 'Bitte geben Sie einen aussagekräftigen Betreff und eine Nachricht (mind. 10 Zeichen) ein.';
            } else {
                $targetMail = $this->app->config()->getString('site_email', 'info@example.org');
                $targetLabel = '';
                if ($old['helpdesk_id'] > 0 && isset($helpdeskList[$old['helpdesk_id']])) {
                    $targetMail = (string)$helpdeskList[$old['helpdesk_id']]['email'];
                    $targetLabel = (string)$helpdeskList[$old['helpdesk_id']]['label'];
                }
                $siteName = $this->app->config()->getString('site_name', 'MyNextCMS');
                $cleanMsg = $this->app->captcha()->censorText($old['message']);
                $body = "Kontaktanfrage über {$siteName}\n"
                    . ($targetLabel !== '' ? "Helpdesk-Empfänger: {$targetLabel}\n" : '')
                    . "Name: {$old['name']}\n"
                    . "E-Mail: {$old['email']}\n"
                    . "Betreff: {$old['subject']}\n\n"
                    . $cleanMsg . "\n";

                if ($this->app->mailer()->send($targetMail, "[Kontakt] {$old['subject']}", $body, false, $old['email'])) {
                    if ($old['send_copy']) {
                        $copyBody = "Hallo {$old['name']},\n\n"
                            . "hier ist eine Kopie Ihrer Kontaktanfrage an {$siteName}:\n\n"
                            . "Betreff: {$old['subject']}\n\n"
                            . $cleanMsg . "\n";
                        $this->app->mailer()->send($old['email'], "[Kopie] [Kontakt] {$old['subject']}", $copyBody, false);
                    }
                    Session::flash('success', 'Vielen Dank! Ihre Nachricht wurde erfolgreich übermittelt.');
                    return Response::redirect('index.php?route=contact');
                }
                $error = 'Die Nachricht konnte leider nicht versendet werden. Bitte versuchen Sie es später erneut.';
            }
        }

        $captchaEnabled = $this->app->captcha()->isEnabled();
        $captchaProvider = $this->app->captcha()->provider();
        $captchaChallenge = ($captchaEnabled && $captchaProvider === 'local')
            ? $this->app->captcha()->generateCodeChallenge(6)
            : null;
        $captchaWidgetHtml = ($captchaEnabled && $captchaProvider !== 'local')
            ? $this->app->captcha()->renderWidget()
            : '';

        return $this->app->renderPage('site/contact', [
            'pageTitle' => 'Kontaktformular',
            'error' => $error,
            'old' => $old,
            'helpdeskRecipients' => array_values($helpdeskList),
            'formGuardHtml' => Captcha::renderFormGuard($appSecret),
            'captchaEnabled' => $captchaEnabled,
            'captchaProvider' => $captchaProvider,
            'captchaChallenge' => $captchaChallenge,
            'captchaHtml' => $captchaWidgetHtml,
        ]);
    }

    /**
     * Löst konfigurierte Helpdesk-Zeilen (Format: "1 {Mitgliederverwaltung}") zu aktiven Benutzern auf.
     *
     * @return array<int, array{id: int, username: string, department: string, label: string, email: string}>
     */
    private function resolveHelpdeskRecipients(): array
    {
        $raw = trim($this->app->config()->getString('contact_helpdesk_users', ''));
        if ($raw === '') {
            return [];
        }
        $out = [];
        foreach (preg_split('/\r?\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || !preg_match('/^(\d+)\s*(?:\{([^}]*)\})?/', $line, $m)) {
                continue;
            }
            $uid = (int)$m[1];
            if ($uid <= 0 || isset($out[$uid])) {
                continue;
            }
            $u = $this->app->users()->findById($uid);
            if ($u === null || (int)$u['status'] !== 1 || filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }
            $dept = trim((string)($m[2] ?? ''));
            $uname = (string)$u['username'];
            $out[$uid] = [
                'id' => $uid,
                'username' => $uname,
                'department' => $dept,
                'label' => $dept !== '' ? ($uname . ' (' . $dept . ')') : $uname,
                'email' => (string)$u['email'],
            ];
        }
        return $out;
    }

    public function legal(Request $request, string $section): Response
    {
        $cfg = $this->app->config();
        $siteName = $cfg->getString('site_name', 'MyNextCMS');
        $siteEmail = $cfg->getString('site_email', 'info@example.org');
        $siteUrl = rtrim($this->app->baseUrl($request), '/');

        $rawImprint = trim($cfg->getString('legal_imprint', ''));
        $rawPrivacy = trim($cfg->getString('legal_privacy', ''));
        $rawRules = trim($cfg->getString('legal_rules', ''));

        $imprintHtml = $rawImprint !== '' ? Bbcode::toHtml($rawImprint) : '';
        $privacyHtml = $rawPrivacy !== '' ? Bbcode::toHtml($rawPrivacy) : '';
        $rulesHtml = $rawRules !== ''
            ? Bbcode::toHtml($rawRules)
            : '<p class="mnc-muted">Noch keine Nutzungsregeln im ACP hinterlegt.</p>';

        $title = match ($section) {
            'privacy' => 'Impressum & Datenschutz',
            'rules' => 'Nutzungs- & Community-Regeln',
            default => 'Impressum & Datenschutz',
        };

        $reqTab = strtolower(trim($request->getString('tab', '')));
        $allowedTabs = ['impressum', 'datenschutz', 'social', 'haftung', 'rechte', 'wirksamkeit'];
        $activeTab = in_array($reqTab, $allowedTabs, true)
            ? $reqTab
            : ($section === 'privacy' ? 'datenschutz' : 'impressum');

        return $this->app->renderPage('site/legal', [
            'pageTitle' => $title,
            'legalTitle' => $section === 'rules' ? 'Nutzungs- & Community-Regeln' : 'Impressum & Datenschutz',
            'legalSection' => $section,
            'activeLegalTab' => $activeTab,
            'imprintHtml' => $imprintHtml,
            'privacyHtml' => $privacyHtml,
            'rulesHtml' => $rulesHtml,
            'legalHtml' => $section === 'privacy' ? $privacyHtml : ($section === 'rules' ? $rulesHtml : $imprintHtml),
            'siteName' => $siteName,
            'siteEmail' => $siteEmail,
            'siteUrl' => $siteUrl,
        ]);
    }

    public function sitemapHtml(Request $request): Response
    {
        $db = $this->app->db();
        $auth = $this->app->auth();
        $plugins = $this->app->plugins();

        // 1. Allgemeine Bereiche (Kern-Portal)
        $generalLinks = [
            ['label' => 'Startseite', 'url' => 'index.php?route=home'],
            ['label' => 'Forum', 'url' => 'index.php?route=forum'],
            ['label' => 'Forensuche', 'url' => 'index.php?route=forum-search'],
            ['label' => 'Inhaltssuche', 'url' => 'index.php?route=search'],
            ['label' => 'Gästebuch', 'url' => 'index.php?route=guestbook'],
            ['label' => 'FAQ', 'url' => 'index.php?route=faq'],
            ['label' => 'Abstimmungen', 'url' => 'index.php?route=polls'],
            ['label' => 'Mitglieder', 'url' => 'index.php?route=members'],
            ['label' => 'RSS-Feeds', 'url' => 'index.php?route=rss&view=list'],
            ['label' => 'Kontakt', 'url' => 'index.php?route=contact'],
            ['label' => 'Impressum & Datenschutz', 'url' => 'index.php?route=imprint'],
        ];

        // 2. Community & Clan (dynamisch aus aktiven 1-Klick-AddOns + Hook, Fallback auf Core-Community-Links)
        $communityLinks = [];
        $addonMap = [
            ['gallery', 'Bildergalerie', 'index.php?route=gallery'],
            ['video-library', 'Videothek', 'index.php?route=videos'],
            ['clan-squads', 'Memberliste / Clan', 'index.php?route=squads'],
            ['clan-wars-treasury', 'Warplaner / Wars', 'index.php?route=wars'],
            ['clan-tournaments', 'Turniere', 'index.php?route=tournaments'],
            ['gameserver-control', 'Gameserver', 'index.php?route=servers'],
            ['ts3-discord-viewer', 'TeamSpeak 3 / Voice Viewer', 'index.php?route=voice'],
            ['usermap-osm', 'Memberkarte (Usermap)', 'index.php?route=usermap'],
            ['donation-bar', 'Spendenliste', 'index.php?route=donations'],
            ['clan-wars-treasury', 'Clankasse', 'index.php?route=treasury'],
            ['shoutbox', 'Shoutbox-Archiv', 'index.php?route=shoutbox'],
            ['calendar', 'Eventkalender', 'index.php?route=calendar'],
            ['link-us', 'Link Us', 'index.php?route=link-us'],
            ['user-awards', 'User Awards', 'index.php?route=awards'],
        ];
        foreach ($addonMap as [$slug, $lbl, $href]) {
            if ($plugins->isActive($slug)) {
                $communityLinks[] = ['label' => $lbl, 'url' => $href];
            }
        }
        $filteredComm = $this->app->events()->filter('sitemap.community_links', $communityLinks, ['app' => $this->app]);
        if (is_array($filteredComm)) {
            $communityLinks = $filteredComm;
        }
        if ($communityLinks === []) {
            $communityLinks = [
                ['label' => 'Inhalts-Archiv', 'url' => 'index.php?route=archive'],
                ['label' => 'Inhalt einreichen', 'url' => 'index.php?route=submit'],
                ['label' => 'Foren-Team', 'url' => 'index.php?route=team'],
                ['label' => 'Hilfe & BBCodes', 'url' => 'index.php?route=help'],
                ['label' => 'Seite weiterempfehlen', 'url' => 'index.php?route=suggest'],
            ];
        }

        // 3. Kategoriebäume & Zähler für Artikel, News, Verweise & Downloads (0 N+1)
        $catRows = $db->fetchAll(
            'SELECT id, parent_id, content_type, title, min_role, sorting
             FROM ' . $db->table('content_categories') . '
             ORDER BY parent_id ASC, sorting ASC, title ASC'
        );
        $contentCounts = [];
        $contentItemsByCat = [];
        $contentTotals = ['article' => 0, 'news' => 0, 'download' => 0];
        $cRows = $db->fetchAll(
            'SELECT id, content_type, category_id, title, min_role
             FROM ' . $db->table('contents') . "
             WHERE status = 'published'
             ORDER BY published_at DESC, id DESC"
        );
        foreach ($cRows as $cr) {
            if (!$auth->hasMinRole((string)$cr['min_role'])) {
                continue;
            }
            $ct = (string)$cr['content_type'];
            $cid = (int)$cr['category_id'];
            if (isset($contentTotals[$ct])) {
                $contentTotals[$ct]++;
                $contentCounts[$ct][$cid] = ($contentCounts[$ct][$cid] ?? 0) + 1;
                if (count($contentItemsByCat[$ct][$cid] ?? []) < 12) {
                    $rName = match ($ct) {
                        'article' => 'articles',
                        'download' => 'downloads',
                        default => 'news',
                    };
                    $contentItemsByCat[$ct][$cid][] = [
                        'title' => (string)$cr['title'],
                        'url' => 'index.php?route=' . $rName . '&id=' . (int)$cr['id'],
                    ];
                }
            }
        }

        $linkTotal = 0;
        $linkCounts = [];
        $linkItemsByCat = [];
        try {
            $lRows = $db->fetchAll(
                'SELECT id, category_id, title, min_role FROM ' . $db->table('contents') . " WHERE content_type = 'link' AND status = 'published' ORDER BY title ASC"
            );
            foreach ($lRows as $lr) {
                if (!$auth->hasMinRole((string)($lr['min_role'] ?? 'guest'))) {
                    continue;
                }
                $cid = (int)$lr['category_id'];
                $linkTotal++;
                $linkCounts[$cid] = ($linkCounts[$cid] ?? 0) + 1;
                if (count($linkItemsByCat[$cid] ?? []) < 12) {
                    $linkItemsByCat[$cid][] = [
                        'title' => (string)$lr['title'],
                        'url' => 'index.php?route=link-go&id=' . (int)$lr['id'],
                    ];
                }
            }
        } catch (\Throwable) {
        }

        $buildCatTree = static function (string $cType, string $routeName, array $directCounts, array $itemsByCat = []) use ($catRows, $auth): array {
            $byId = [];
            foreach ($catRows as $r) {
                if ((string)$r['content_type'] !== $cType) {
                    continue;
                }
                if (!$auth->hasMinRole((string)($r['min_role'] ?? 'guest'))) {
                    continue;
                }
                $id = (int)$r['id'];
                $byId[$id] = [
                    'id' => $id,
                    'parent_id' => (int)$r['parent_id'],
                    'title' => (string)$r['title'],
                    'url' => 'index.php?route=' . $routeName . '&cat=' . $id,
                    'direct_count' => (int)($directCounts[$id] ?? 0),
                    'total_count' => (int)($directCounts[$id] ?? 0),
                    'items' => $itemsByCat[$id] ?? [],
                    'children' => [],
                ];
            }

            $childrenMap = [];
            foreach ($byId as $id => $node) {
                $pid = $node['parent_id'];
                if ($pid > 0 && isset($byId[$pid]) && $pid !== $id) {
                    $childrenMap[$pid][] = $id;
                }
            }

            $buildNode = static function (int $id, int $depth = 0) use (&$buildNode, $byId, $childrenMap): array {
                $node = $byId[$id];
                $sum = $node['direct_count'];
                $kids = [];
                if ($depth < 5 && !empty($childrenMap[$id])) {
                    foreach ($childrenMap[$id] as $kidId) {
                        $childNode = $buildNode($kidId, $depth + 1);
                        $sum += $childNode['total_count'];
                        $kids[] = $childNode;
                    }
                }
                $node['children'] = $kids;
                $node['total_count'] = $sum;
                return $node;
            };

            $roots = [];
            foreach ($byId as $id => $node) {
                if ($node['parent_id'] === 0 || !isset($byId[$node['parent_id']])) {
                    $roots[] = $buildNode($id, 0);
                }
            }
            return $roots;
        };

        $articleTree = $buildCatTree('article', 'articles', $contentCounts['article'] ?? [], $contentItemsByCat['article'] ?? []);
        $newsTree = $buildCatTree('news', 'news', $contentCounts['news'] ?? [], $contentItemsByCat['news'] ?? []);
        $linkTree = $buildCatTree('link', 'links', $linkCounts, $linkItemsByCat);
        $downloadTree = $buildCatTree('download', 'downloads', $contentCounts['download'] ?? [], $contentItemsByCat['download'] ?? []);

        // 4. Forum-Baum (Kategorien & Boards)
        $forumTree = $this->app->forum()->getBoardTree($this->app->permissions(), $auth->user());

        // 5. Statische Seiten + Fallbacks (falls keine Kategorien vorhanden)
        $news = $this->app->contents()->latestPublished(['news'], 20);
        $articles = $this->app->contents()->latestPublished(['article'], 20);
        $pages = $this->app->contents()->latestPublished(['page'], 30);
        $downloads = $this->app->contents()->latestPublished(['download'], 20);

        $countTreeNodes = static function (array $nodes) use (&$countTreeNodes): int {
            $n = 0;
            foreach ($nodes as $nd) {
                $n += 1 + $countTreeNodes($nd['children'] ?? []);
            }
            return $n;
        };
        $forumCount = 0;
        foreach ($forumTree as $fg) {
            if (!empty($fg['category']['id'])) {
                $forumCount++;
            }
            $forumCount += count($fg['boards']);
        }
        $totalAreas = count($generalLinks)
            + count($communityLinks)
            + $countTreeNodes($articleTree)
            + $countTreeNodes($newsTree)
            + $countTreeNodes($linkTree)
            + $countTreeNodes($downloadTree)
            + $forumCount
            + count($pages);

        return $this->app->renderPage('site/sitemap', [
            'pageTitle' => 'Sitemap – Seitenübersicht',
            'generalLinks' => $generalLinks,
            'communityLinks' => $communityLinks,
            'articleTree' => $articleTree,
            'newsTree' => $newsTree,
            'linkTree' => $linkTree,
            'downloadTree' => $downloadTree,
            'totals' => [
                'article' => $contentTotals['article'],
                'news' => $contentTotals['news'],
                'link' => $linkTotal,
                'download' => $contentTotals['download'],
            ],
            'forumTree' => $forumTree,
            'totalAreas' => $totalAreas,
            'news' => $news,
            'articles' => $articles,
            'pages' => $pages,
            'downloads' => $downloads,
        ]);
    }

    public function sitemapXml(Request $request): Response
    {
        $base = rtrim($this->app->baseUrl($request), '/');
        $urls = [
            [$base . '/index.php?route=home', date('c')],
            [$base . '/index.php?route=news', date('c')],
            [$base . '/index.php?route=articles', date('c')],
            [$base . '/index.php?route=downloads', date('c')],
            [$base . '/index.php?route=faq', date('c')],
            [$base . '/index.php?route=members', date('c')],
            [$base . '/index.php?route=contact', date('c')],
            [$base . '/index.php?route=imprint', date('c')],
            [$base . '/index.php?route=privacy', date('c')],
        ];

        $typeRoute = ['news' => 'news', 'article' => 'articles', 'download' => 'downloads', 'page' => 'page'];
        foreach ($this->app->contents()->latestPublished(['news', 'article', 'download', 'page'], 100) as $it) {
            if ((string)$it['min_role'] !== 'guest') {
                continue;
            }
            $r = $typeRoute[(string)$it['content_type']] ?? 'news';
            $loc = $r === 'page'
                ? $base . '/index.php?route=page&slug=' . urlencode((string)$it['slug'])
                : $base . '/index.php?route=' . $r . '&id=' . (int)$it['id'];
            $lastmod = date('c', max(1, (int)($it['updated_at'] ?: $it['published_at'])));
            $urls[] = [$loc, $lastmod];
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($urls as [$loc, $lastmod]) {
            $xml[] = '  <url><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc><lastmod>' . $lastmod . '</lastmod></url>';
        }
        $xml[] = '</urlset>';

        return new Response(implode("\n", $xml) . "\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function rss(Request $request): Response
    {
        $cfg = $this->app->config();
        $base = rtrim($this->app->baseUrl($request), '/');
        $siteName = $cfg->getString('site_name', 'MyNextCMS');
        $siteSlogan = $cfg->getString('site_slogan', 'Community-News');
        $hasVideos = $this->app->plugins()->isActive('video-library');

        // 1. HTML-Auswahlseite aller aktiven RSS-Feeds (?route=rss&view=list)
        if ($request->getString('view') === 'list') {
            $pageTitle = trim($cfg->getString('rss_page_title', 'RSS-FEEDS')) ?: 'RSS-FEEDS';
            $pageText = trim($cfg->getString('rss_page_text', ''));
            $defs = [
                'content' => ['Inhalts-Feed', 'Aktuelle News, Artikel und Seiten im Überblick', 'content', 'index.php?route=archive'],
                'article' => ['Artikel-Feed', 'Neue Artikel und Beiträge', 'article', 'index.php?route=articles'],
                'news' => ['News-Feed', 'Aktuelle Neuigkeiten und Meldungen', 'news', 'index.php?route=news'],
                'links' => ['Verweis-Feed', 'Neu eingetragene Weblinks & Verweise', 'links', 'index.php?route=links'],
                'downloads' => ['Download-Feed', 'Neue Downloads und Dateien', 'downloads', 'index.php?route=downloads'],
                'forum' => ['Foren-Feed', 'Aktuelle Themen aus dem Community-Forum', 'forum', 'index.php?route=forum'],
            ];
            if ($hasVideos) {
                $defs['video'] = ['Video-Feed', 'Neueste Videos aus der Videothek', 'videos', 'index.php?route=videos'];
            }
            $activeFeeds = [];
            foreach ($defs as $fk => [$defTitle, $desc, $param, $webUrl]) {
                if (!$cfg->getBool('rss_' . $fk . '_enabled', true)) {
                    continue;
                }
                $activeFeeds[] = [
                    'key' => $fk,
                    'title' => trim($cfg->getString('rss_' . $fk . '_title', $defTitle)) ?: $defTitle,
                    'description' => $desc,
                    'limit' => max(1, min(100, $cfg->getInt('rss_' . $fk . '_limit', $fk === 'video' ? 15 : 10))),
                    'url' => 'index.php?route=rss&feed=' . $param,
                    'abs_url' => $base . '/index.php?route=rss&feed=' . $param,
                    'web_url' => $webUrl,
                ];
            }

            $socialRaw = $cfg->get('social_links', []);
            $socialLabelsRaw = $cfg->get('social_labels', []);
            $socialDefaults = [
                'x' => 'X (Twitter)',
                'twitter' => 'X (Twitter)',
                'discord' => 'Discord',
                'youtube' => 'YouTube',
                'twitch' => 'Twitch',
                'instagram' => 'Instagram',
                'facebook' => 'Facebook',
                'tiktok' => 'TikTok',
                'steam' => 'Steam',
                'github' => 'GitHub',
            ];
            $socialItems = [];
            if (is_array($socialRaw)) {
                foreach ($socialRaw as $sk => $su) {
                    $safeUrl = Security::sanitizeUrl((string)$su, false);
                    if ($safeUrl === '') {
                        continue;
                    }
                    $kLower = strtolower((string)$sk);
                    $customLbl = is_array($socialLabelsRaw) ? trim((string)($socialLabelsRaw[$sk] ?? '')) : '';
                    $lbl = $customLbl !== '' ? $customLbl : ($socialDefaults[$kLower] ?? ucfirst($kLower));
                    $socialItems[] = [
                        'key' => $kLower,
                        'label' => $lbl,
                        'url' => $safeUrl,
                    ];
                }
            }

            return $this->app->renderPage('site/rss_list', [
                'pageTitle' => $pageTitle,
                'rssPageTitle' => $pageTitle,
                'rssPageText' => $pageText,
                'activeFeeds' => $activeFeeds,
                'socialItems' => $socialItems,
            ]);
        }

        // 2. Einzelner XML-RSS-2.0-Feed (?route=rss&feed=...) oder abwärtskompatibler Standard-Feed (?route=rss)
        $feed = strtolower(trim($request->getString('feed', '')));
        if ($feed === '' && !$cfg->getBool('rss_enabled', true)) {
            return new Response('RSS-Feed ist derzeit deaktiviert.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $feedCfgKey = match ($feed) {
            'content' => 'content',
            'article' => 'article',
            'news' => 'news',
            'links' => 'links',
            'downloads' => 'downloads',
            'forum' => 'forum',
            'videos', 'video' => 'video',
            default => '',
        };
        if ($feed !== '' && $feedCfgKey === '') {
            return new Response('Unbekannter RSS-Feed.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        if ($feedCfgKey === 'video' && !$hasVideos) {
            return new Response('Video-Feed ist nicht aktiv.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        if ($feedCfgKey !== '' && !$cfg->getBool('rss_' . $feedCfgKey . '_enabled', true)) {
            return new Response('Dieser RSS-Feed ist derzeit deaktiviert.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $channelTitle = $siteName;
        $xmlItems = [];

        if ($feedCfgKey === 'links') {
            $lim = max(1, min(100, $cfg->getInt('rss_links_limit', 10)));
            $channelTitle = trim($cfg->getString('rss_links_title', 'Verweis-Feed')) ?: ($siteName . ' – Verweise');
            $res = $this->app->links()->listLinks('published', 0, '', 1, $lim);
            foreach ($res['items'] as $lnk) {
                if ((string)($lnk['min_role'] ?? 'guest') !== 'guest') {
                    continue;
                }
                $xmlItems[] = [
                    'title' => (string)$lnk['title'],
                    'link' => $base . '/index.php?route=link-go&id=' . (int)$lnk['id'],
                    'date' => max(1, (int)($lnk['created_at'] ?? time())),
                    'desc' => Bbcode::toPlainText((string)($lnk['description'] ?? ''), 320),
                ];
            }
        } elseif ($feedCfgKey === 'forum') {
            $lim = max(1, min(100, $cfg->getInt('rss_forum_limit', 10)));
            $channelTitle = trim($cfg->getString('rss_forum_title', 'Foren-Feed')) ?: ($siteName . ' – Forum');
            $ft = $this->app->db()->table('forum_topics');
            $fb = $this->app->db()->table('forum_boards');
            $rows = $this->app->db()->fetchAll(
                "SELECT t.id, t.title, t.created_at, t.last_post_at, b.title AS board_title
                 FROM {$ft} t
                 INNER JOIN {$fb} b ON b.id = t.board_id
                 WHERE b.min_role_read = 'guest'
                 ORDER BY t.last_post_at DESC, t.id DESC
                 LIMIT ?",
                [$lim]
            );
            foreach ($rows as $r) {
                $xmlItems[] = [
                    'title' => (string)$r['title'],
                    'link' => $base . '/index.php?route=forum-topic&id=' . (int)$r['id'],
                    'date' => max(1, (int)($r['last_post_at'] ?: $r['created_at'])),
                    'desc' => 'Forum: ' . (string)$r['board_title'],
                ];
            }
        } elseif ($feedCfgKey === 'video') {
            $lim = max(1, min(100, $cfg->getInt('rss_video_limit', 15)));
            $channelTitle = trim($cfg->getString('rss_video_title', 'Video-Feed')) ?: ($siteName . ' – Videos');
            try {
                $vt = $this->app->db()->table('plug_videos');
                try {
                    $rows = $this->app->db()->fetchAll(
                        "SELECT id, title, description, created_at FROM {$vt} WHERE is_active = 1 ORDER BY created_at DESC, id DESC LIMIT ?",
                        [$lim]
                    );
                } catch (\Throwable) {
                    $rows = $this->app->db()->fetchAll(
                        "SELECT id, title, description, created_at FROM {$vt} WHERE status = 'published' ORDER BY created_at DESC, id DESC LIMIT ?",
                        [$lim]
                    );
                }
                foreach ($rows as $r) {
                    $xmlItems[] = [
                        'title' => (string)$r['title'],
                        'link' => $base . '/index.php?route=videos&id=' . (int)$r['id'],
                        'date' => max(1, (int)($r['created_at'] ?? time())),
                        'desc' => Bbcode::toPlainText((string)($r['description'] ?? ''), 320),
                    ];
                }
            } catch (\Throwable) {
            }
        } else {
            $types = match ($feedCfgKey) {
                'content' => ['news', 'article', 'page'],
                'article' => ['article'],
                'news' => ['news'],
                'downloads' => ['download'],
                default => ['news', 'article'],
            };
            $lim = $feedCfgKey !== ''
                ? max(1, min(100, $cfg->getInt('rss_' . $feedCfgKey . '_limit', 10)))
                : max(1, min(100, $cfg->getInt('rss_limit', 20)));
            if ($feedCfgKey !== '') {
                $defMap = [
                    'content' => 'Inhalts-Feed',
                    'article' => 'Artikel-Feed',
                    'news' => 'News-Feed',
                    'downloads' => 'Download-Feed',
                ];
                $channelTitle = trim($cfg->getString('rss_' . $feedCfgKey . '_title', $defMap[$feedCfgKey] ?? $siteName)) ?: $siteName;
            }
            $items = $this->app->contents()->latestPublished($types, $lim);
            foreach ($items as $it) {
                if ((string)$it['min_role'] !== 'guest') {
                    continue;
                }
                $r = match ((string)$it['content_type']) {
                    'article' => 'articles',
                    'download' => 'downloads',
                    'page' => 'page',
                    default => 'news',
                };
                $xmlItems[] = [
                    'title' => (string)$it['title'],
                    'link' => $base . '/index.php?route=' . $r . '&id=' . (int)$it['id'],
                    'date' => max(1, (int)$it['published_at']),
                    'desc' => (string)$it['teaser'] !== ''
                        ? Bbcode::toPlainText((string)$it['teaser'], 320)
                        : Bbcode::toPlainText((string)$it['body'], 320),
                ];
            }
        }

        $escXml = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $basePath = UrlRewriter::detectBasePath($request);
        $xslHref = ($basePath !== '' ? $basePath : '') . '/assets/xsl/rss.xsl';
        $feedDocs = $feedCfgKey !== '' ? ($base . '/rss/' . rawurlencode($feed)) : ($base . '/rss');
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<?xml-stylesheet type="text/xsl" href="' . $escXml($xslHref) . '"?>',
            '<rss version="2.0">',
            '  <channel>',
            '    <title>' . $escXml($channelTitle) . '</title>',
            '    <link>' . $escXml($base . '/index.php') . '</link>',
            '    <description>' . $escXml($siteSlogan) . '</description>',
            '    <language>de-de</language>',
            '    <lastBuildDate>' . gmdate('D, d M Y H:i:s') . ' +0000</lastBuildDate>',
            '    <docs>' . $escXml($feedDocs) . '</docs>',
            '    <generator>MyNextCMS 1.0</generator>',
        ];

        foreach ($xmlItems as $it) {
            $lines[] = '    <item>';
            $lines[] = '      <title>' . $escXml($it['title']) . '</title>';
            $lines[] = '      <link>' . $escXml($it['link']) . '</link>';
            $lines[] = '      <guid>' . $escXml($it['link']) . '</guid>';
            $lines[] = '      <pubDate>' . gmdate('D, d M Y H:i:s', $it['date']) . ' +0000</pubDate>';
            $lines[] = '      <description>' . $escXml($it['desc']) . '</description>';
            $lines[] = '    </item>';
        }

        $lines[] = '  </channel>';
        $lines[] = '</rss>';

        return new Response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Globale Portalsuche über Inhalte (News/Artikel/Seiten/Downloads), Forum-Themen & Mitglieder.
     */
    public function search(Request $request): Response
    {
        $q = trim($request->getString('q'));
        $scope = strtolower(trim($request->getString('scope', 'all')));
        if (!in_array($scope, ['all', 'contents', 'forum', 'members'], true)) {
            $scope = 'all';
        }
        $contents = [];
        $topics = [];
        $members = [];

        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';
            $db = $this->app->db();

            if ($scope === 'all' || $scope === 'contents') {
                $rawC = $db->fetchAll(
                    'SELECT id, content_type, slug, title, teaser, body, published_at, min_role
                     FROM ' . $db->table('contents') . "
                     WHERE status = 'published' AND (title LIKE ? OR teaser LIKE ? OR body LIKE ?)
                     ORDER BY published_at DESC LIMIT 20",
                    [$like, $like, $like]
                );
                foreach ($rawC as $c) {
                    if ($this->app->auth()->hasMinRole((string)$c['min_role'])) {
                        $c['excerpt'] = Bbcode::toPlainText((string)($c['teaser'] ?: $c['body']), 180);
                        $contents[] = $c;
                    }
                }
            }

            if ($scope === 'all' || $scope === 'forum') {
                $t = $db->table('forum_topics');
                $b = $db->table('forum_boards');
                $rawT = $db->fetchAll(
                    "SELECT t.id, t.title, t.replies_count, t.last_post_at, b.title AS board_title, b.min_role_read
                     FROM {$t} t INNER JOIN {$b} b ON b.id = t.board_id
                     WHERE t.title LIKE ? ORDER BY t.last_post_at DESC LIMIT 20",
                    [$like]
                );
                foreach ($rawT as $rt) {
                    if ($this->app->auth()->hasMinRole((string)$rt['min_role_read'])) {
                        $topics[] = $rt;
                    }
                }
            }

            if (($scope === 'all' || $scope === 'members') && $this->app->auth()->can('members.view')) {
                $members = $db->fetchAll(
                    'SELECT id, username, role_slug, is_main_admin, country_code
                     FROM ' . $db->table('users') . '
                     WHERE status = 1 AND username LIKE ? ORDER BY username ASC LIMIT 15',
                    [$like]
                );
            }
        }

        return $this->app->renderPage('site/search', [
            'pageTitle' => $q !== '' ? 'Suche: ' . $q : 'Portalsuche',
            'query' => $q,
            'scope' => $scope,
            'totalHits' => count($contents) + count($topics) + count($members),
            'contents' => $contents,
            'topics' => $topics,
            'members' => $members,
        ]);
    }

    /**
     * Wechselt das aktive Design/Farbschema für die aktuelle Besucher-Session („… Ihr Design!“).
     */
    public function switchTheme(Request $request): Response
    {
        if (!$this->app->config()->getBool('member_allow_design_switch', true)) {
            return Response::redirect('index.php?route=home');
        }
        $choice = $request->postString('theme_choice');
        if (str_starts_with($choice, 'default:')) {
            $rawPreset = substr($choice, 8);
            if (isset(\MyNextCMS\Models\Style::PRESETS[$rawPreset]) || isset(\MyNextCMS\Models\Style::PRESET_ALIASES[$rawPreset])) {
                $_SESSION['_mnc_theme_choice'] = 'default:' . \MyNextCMS\Models\Style::normalizePreset($rawPreset);
            }
        } elseif (preg_match('/^([a-z0-9_\-]+):(dark|light)$/', $choice, $tm) === 1 && $tm[1] !== 'default' && $this->app->hasTheme($tm[1])) {
            $_SESSION['_mnc_theme_choice'] = $tm[1] . ':' . $tm[2];
        } elseif (preg_match('/^style:(\d+)$/', $choice, $sm)) {
            $custom = $this->app->styles()->findById((int)$sm[1]);
            if ($custom !== null && !empty($custom['allow_user_switch'])) {
                $_SESSION['_mnc_theme_choice'] = 'style:' . (int)$custom['id'];
            }
        }
        $returnTo = Security::sanitizeUrl($request->postString('return_to', 'index.php?route=home'), true);
        if ($returnTo === '' || str_starts_with($returnTo, 'http')) {
            $returnTo = 'index.php?route=home';
        }
        return Response::redirect($returnTo);
    }

    /**
     * Portal-, BBCode- & Smilie-Hilfeseite (route=help).
     */
    public function help(Request $request): Response
    {
        return $this->app->renderPage('site/help', [
            'pageTitle' => 'Hilfe, BBCodes & Smilies',
            'smilies' => Bbcode::activeSmilies(),
            'ranks' => $this->app->forum()->listRanks(),
        ]);
    }

    /**
     * Inhalts- & Newsarchiv 1:1 mit A-Z-Titelauswahl, Sortierung, Suche, 2-Spalten-Kategoriekarten & 2-Spalten-Übersicht (route=archive).
     */
    public function archive(Request $request): Response
    {
        return $this->renderArchive($request, null, 'archive');
    }

    /**
     * Gemeinsame 1:1-Archivansicht für /archive, /articles (Artikelarchiv) & /downloads (Downloadarchiv).
     */
    public function renderArchive(Request $request, ?string $forcedType = null, string $baseRoute = 'archive'): Response
    {
        $type = $forcedType ?? $request->getString('type', 'all');
        if (!in_array($type, ['all', 'news', 'article', 'download'], true)) {
            $type = 'all';
        }
        $selYear = $request->getInt('year', 0);
        $selMonth = $request->getInt('month', 0);
        $selCat = $request->getInt('cat', 0);
        $letter = strtoupper(trim($request->getString('letter', '')));
        if ($letter !== '' && $letter !== '0-9' && !preg_match('/^[A-Z]$/', $letter)) {
            $letter = '';
        }
        $sort = $request->getString('sort', 'date_desc');
        if (!in_array($sort, ['date_desc', 'date_asc', 'title_asc', 'title_desc'], true)) {
            $sort = 'date_desc';
        }
        $searchQ = trim($request->getString('q', ''));
        $cfg = $this->app->config();
        $perPageKey = match ($type) {
            'article' => 'content_articles_per_page',
            'download' => 'content_downloads_per_page',
            default => 'content_news_per_page',
        };
        $teaserKey = match ($type) {
            'article' => 'content_articles_teaser_len',
            'download' => 'content_downloads_teaser_len',
            default => 'content_teaser_len',
        };
        $page = max(1, $request->getInt('page', 1));
        $perPage = max(1, min(100, $cfg->getInt($perPageKey, 10)));
        $teaserLen = max(40, min(2000, $cfg->getInt($teaserKey, 175)));

        $db = $this->app->db();
        $c = $db->table('contents');
        $catTbl = $db->table('content_categories');

        $where = "c.status = 'published' AND c.content_type IN ('news','article','download')";
        $params = [];
        if ($type !== 'all') {
            $where = "c.status = 'published' AND c.content_type = ?";
            $params[] = $type;
        }

        $orderSql = match ($sort) {
            'date_asc' => 'COALESCE(NULLIF(c.published_at, 0), c.created_at) ASC, c.id ASC',
            'title_asc' => 'LOWER(c.title) ASC, c.id DESC',
            'title_desc' => 'LOWER(c.title) DESC, c.id DESC',
            default => 'COALESCE(NULLIF(c.published_at, 0), c.created_at) DESC, c.id DESC',
        };

        $rows = $db->fetchAll(
            "SELECT c.id, c.content_type, c.category_id, c.title, c.teaser, c.body, c.teaser_image,
                    c.published_at, c.created_at, c.views_count, c.min_role,
                    c.is_pinned, c.download_size, c.downloads_count, c.download_file, c.external_url,
                    cat.title AS category_name, cat.teaser_image AS category_image, cat.parent_id AS category_parent_id
             FROM {$c} c
             LEFT JOIN {$catTbl} cat ON cat.id = c.category_id
             WHERE {$where}
             ORDER BY {$orderSql}
             LIMIT 1000",
            $params
        );

        // Sichtbare Kategorien (2-Ebenen-Baum: Hauptkategorien parent_id=0 + Unterkategorien/Themen) laden
        $catWhere = $type !== 'all' ? 'WHERE content_type = ?' : "WHERE content_type IN ('news','article','download')";
        $catParams = $type !== 'all' ? [$type] : [];
        $rawCats = $db->fetchAll(
            "SELECT * FROM {$catTbl} {$catWhere} ORDER BY parent_id ASC, sorting ASC, title ASC",
            $catParams
        );
        $allCatsById = [];
        $catCards = [];
        $childCatsByParent = [];
        foreach ($rawCats as $rc) {
            if (!$this->app->auth()->hasMinRole((string)($rc['min_role'] ?? 'guest'))) {
                continue;
            }
            $cid = (int)$rc['id'];
            $pid = (int)($rc['parent_id'] ?? 0);
            $allCatsById[$cid] = $rc;
            if ($pid === 0) {
                $catCards[$cid] = [
                    'id' => $cid,
                    'name' => (string)$rc['title'],
                    'image' => (string)($rc['teaser_image'] ?? ''),
                    'count' => 0,
                    'latest' => null,
                    'sub_count' => 0,
                ];
            } else {
                $childCatsByParent[$pid][] = [
                    'id' => $cid,
                    'name' => (string)$rc['title'],
                    'count' => 0,
                ];
            }
        }
        // Fallback falls Kategorien ohne parent_id=0 existieren
        foreach ($rawCats as $rc) {
            $cid = (int)$rc['id'];
            $pid = (int)($rc['parent_id'] ?? 0);
            if ($pid > 0 && isset($catCards[$pid])) {
                $catCards[$pid]['sub_count']++;
            } elseif ($pid > 0 && !isset($catCards[$pid]) && isset($allCatsById[$cid])) {
                $catCards[$cid] = [
                    'id' => $cid,
                    'name' => (string)$rc['title'],
                    'image' => (string)($rc['teaser_image'] ?? ''),
                    'count' => 0,
                    'latest' => null,
                    'sub_count' => 0,
                ];
            }
        }

        $months = [];
        $visibleAll = [];
        $filtered = [];
        $featuredDownloads = [];
        $isUnfilteredDownloads = ($type === 'download' && $selCat === 0 && $letter === '' && $searchQ === '' && $selYear === 0);

        foreach ($rows as $row) {
            if (!$this->app->auth()->hasMinRole((string)$row['min_role'])) {
                continue;
            }
            $ts = max(1, (int)($row['published_at'] ?: $row['created_at']));
            $row['ts'] = $ts;
            $row['excerpt'] = Bbcode::toPlainText((string)($row['teaser'] ?: $row['body']), $teaserLen);

            $cid = (int)($row['category_id'] ?? 0);
            $pid = (int)($row['category_parent_id'] ?? 0);
            $rootCatId = ($pid > 0 && isset($catCards[$pid])) ? $pid : $cid;

            // Kategorie-Bild von der Eltern-Kategorie erben, falls Unterkategorie kein eigenes Bild hat
            if (trim((string)($row['category_image'] ?? '')) === '' && $rootCatId > 0 && isset($catCards[$rootCatId])) {
                $row['category_image'] = (string)$catCards[$rootCatId]['image'];
            }
            $visibleAll[] = $row;

            if ($rootCatId > 0 && isset($catCards[$rootCatId])) {
                $catCards[$rootCatId]['count']++;
                if ($catCards[$rootCatId]['latest'] === null || $ts > (int)$catCards[$rootCatId]['latest']['ts']) {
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

            $y = (int)date('Y', $ts);
            $m = (int)date('n', $ts);
            $mKey = sprintf('%04d-%02d', $y, $m);
            if (!isset($months[$mKey])) {
                $months[$mKey] = ['year' => $y, 'month' => $m, 'count' => 0];
            }
            $months[$mKey]['count']++;

            if ($selYear > 0 && $y !== $selYear) {
                continue;
            }
            if ($selMonth > 0 && $m !== $selMonth) {
                continue;
            }
            if ($selCat > 0 && $cid !== $selCat && $rootCatId !== $selCat) {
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
            if ($searchQ !== '' && mb_stripos((string)$row['title'] . ' ' . $row['excerpt'], $searchQ) === false) {
                continue;
            }
            if ($isUnfilteredDownloads && !empty($row['is_pinned'])) {
                $featuredDownloads[] = $row;
                continue;
            }
            $filtered[] = $row;
        }

        // Themen-/Unterkategorie-Liste je Hauptkategorie anhängen (für 1:1 Auf-/Zuklappen auf „ⓘ Themen“)
        foreach ($catCards as $ccId => &$ccRow) {
            $ccRow['themes'] = $childCatsByParent[$ccId] ?? [];
        }
        unset($ccRow);

        // Themen-/Unterkategorie-Dropdown für die aktuell gewählte Kategorie bestimmen
        $activeRootForSubs = 0;
        if ($selCat > 0) {
            if (isset($childCatsByParent[$selCat])) {
                $activeRootForSubs = $selCat;
            } elseif (isset($allCatsById[$selCat]) && (int)($allCatsById[$selCat]['parent_id'] ?? 0) > 0) {
                $activeRootForSubs = (int)$allCatsById[$selCat]['parent_id'];
            }
        }
        $activeSubCats = $activeRootForSubs > 0 ? ($childCatsByParent[$activeRootForSubs] ?? []) : [];

        $totalFiltered = count($filtered);
        $pagination = new \MyNextCMS\Services\Pagination($totalFiltered, $perPage, $page);
        $pageItems = array_slice($filtered, ($page - 1) * $perPage, $perPage);

        // Bewertungs-Durchschnitt für die aktuell angezeigten Einträge in 1 Batch-Query anhängen
        if ($pageItems !== []) {
            $itemIds = array_values(array_filter(array_map(static fn(array $r): int => (int)($r['id'] ?? 0), $pageItems)));
            if ($itemIds !== []) {
                $ph = implode(',', array_fill(0, count($itemIds), '?'));
                $rTbl = $db->table('content_ratings');
                $rRows = $db->fetchAll(
                    "SELECT target_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM {$rTbl} WHERE scope = 'content' AND target_id IN ({$ph}) GROUP BY target_id",
                    $itemIds
                );
                $rMap = [];
                foreach ($rRows as $rr) {
                    $rMap[(int)$rr['target_id']] = ['avg' => (float)$rr['avg_rating'], 'cnt' => (int)$rr['cnt']];
                }
                foreach ($pageItems as &$pi) {
                    $pidItem = (int)($pi['id'] ?? 0);
                    $pi['rating_avg'] = $rMap[$pidItem]['avg'] ?? 0.0;
                    $pi['rating_count'] = $rMap[$pidItem]['cnt'] ?? 0;
                }
                unset($pi);
            }
        }

        $baseQuery = $baseRoute === 'archive'
            ? 'index.php?route=archive&type=' . rawurlencode($type)
            : 'index.php?route=' . rawurlencode($baseRoute);
        if ($selYear > 0) {
            $baseQuery .= '&year=' . $selYear;
        }
        if ($selMonth > 0) {
            $baseQuery .= '&month=' . $selMonth;
        }
        if ($selCat > 0) {
            $baseQuery .= '&cat=' . $selCat;
        }
        if ($letter !== '') {
            $baseQuery .= '&letter=' . rawurlencode($letter);
        }
        if ($sort !== 'date_desc') {
            $baseQuery .= '&sort=' . rawurlencode($sort);
        }
        if ($searchQ !== '') {
            $baseQuery .= '&q=' . rawurlencode($searchQ);
        }

        $titleMap = [
            'news' => trim($cfg->getString('content_archive_title_news', '')) ?: 'Newsarchiv',
            'article' => trim($cfg->getString('content_archive_title_articles', '')) ?: 'Artikelarchiv',
            'download' => trim($cfg->getString('content_archive_title_downloads', '')) ?: 'Downloadarchiv',
            'all' => 'Inhalts-Archiv',
        ];

        $cardsMode = $cfg->getString('content_archive_cards_mode', $cfg->getBool('content_archive_cards', true) ? 'articles_downloads' : 'off');
        $showCatCards = $catCards !== [] && $cardsMode !== 'off' && (
            $cardsMode === 'all'
            || ($cardsMode === 'articles_downloads' && in_array($type, ['news', 'article', 'download'], true))
            || ($cardsMode === 'downloads' && $type === 'download')
            || $baseRoute === 'archive'
        );

        return $this->app->renderPage('site/archive', [
            'pageTitle' => $titleMap[$type] ?? 'Inhalts-Archiv',
            'baseRoute' => $baseRoute,
            'activeType' => $type,
            'selYear' => $selYear,
            'selMonth' => $selMonth,
            'selCat' => $selCat,
            'activeSubCats' => $activeSubCats,
            'activeRootForSubs' => $activeRootForSubs,
            'letter' => $letter,
            'sort' => $sort,
            'searchQ' => $searchQ,
            'totalAll' => count($visibleAll),
            'totalFiltered' => $totalFiltered,
            'catCards' => array_values($catCards),
            'showCatCards' => $showCatCards,
            'featuredDownloads' => $featuredDownloads,
            'months' => array_values($months),
            'items' => $pageItems,
            'paginationHtml' => $pagination->render($baseQuery),
        ]);
    }

    /**
     * Spam-gehärtetes „Seite weiterempfehlen“-Formular (route=suggest).
     */
    public function suggest(Request $request): Response
    {
        $error = '';
        $form = [
            'sender_name' => (string)($this->app->auth()->user()['username'] ?? ''),
            'sender_email' => (string)($this->app->auth()->user()['email'] ?? ''),
            'recipient_email' => '',
            'note' => '',
        ];

        $appSecret = (string)$this->app->config()->file('security.app_secret', 'mnc_suggest');

        if ($request->isPost()) {
            $form = [
                'sender_name' => $request->postString('sender_name'),
                'sender_email' => strtolower($request->postString('sender_email')),
                'recipient_email' => strtolower($request->postString('recipient_email')),
                'note' => $request->postString('note'),
            ];

            if (!Security::checkRateLimit('suggest_form', $request->clientIp(), 3, 600)) {
                $error = $this->app->translator()->get('error.rate_limit');
            } elseif (!Captcha::verifyFormGuard($request, $appSecret, 1)) {
                $error = 'Spam-Prüfung fehlgeschlagen. Bitte warten Sie einen Moment und senden Sie das Formular erneut.';
            } elseif (!$this->app->captcha()->verify($request)) {
                $error = 'Sicherheitsprüfung (Captcha) fehlgeschlagen.';
            } elseif (mb_strlen($form['sender_name']) < 2) {
                $error = 'Bitte geben Sie Ihren Namen an.';
            } elseif (filter_var($form['sender_email'], FILTER_VALIDATE_EMAIL) === false || filter_var($form['recipient_email'], FILTER_VALIDATE_EMAIL) === false) {
                $error = 'Bitte gültige E-Mail-Adressen für Absender und Empfänger angeben.';
            } else {
                $siteName = $this->app->config()->getString('site_name', 'MyNextCMS');
                $siteUrl = $this->app->baseUrl($request) . '/index.php';
                $cleanNote = $this->app->captcha()->censorText(mb_substr($form['note'], 0, 500));

                $body = "Hallo,\n\n"
                    . $form['sender_name'] . " ({$form['sender_email']}) empfiehlt dir die Website {$siteName}:\n"
                    . $siteUrl . "\n\n"
                    . ($cleanNote !== '' ? "Persönliche Nachricht:\n{$cleanNote}\n\n" : '')
                    . "--\nGesendet über {$siteName}";

                if ($this->app->mailer()->send(
                    $form['recipient_email'],
                    'Website-Empfehlung: ' . $siteName,
                    $body,
                    false,
                    $form['sender_email']
                )) {
                    Session::flash('success', 'Vielen Dank! Deine Empfehlung wurde versendet.');
                    return Response::redirect('index.php?route=suggest');
                }
                $error = 'Empfehlung konnte nicht versendet werden.';
            }
        }

        $captchaEnabled = $this->app->captcha()->isEnabled();
        $captchaProvider = $this->app->captcha()->provider();
        $captchaChallenge = ($captchaEnabled && $captchaProvider === 'local')
            ? $this->app->captcha()->generateCodeChallenge(6)
            : null;
        $captchaWidgetHtml = ($captchaEnabled && $captchaProvider !== 'local')
            ? $this->app->captcha()->renderWidget()
            : '';

        return $this->app->renderPage('site/suggest', [
            'pageTitle' => 'Seite weiterempfehlen',
            'form' => $form,
            'error' => $error,
            'formGuardHtml' => Captcha::renderFormGuard($appSecret),
            'captchaEnabled' => $captchaEnabled,
            'captchaProvider' => $captchaProvider,
            'captchaChallenge' => $captchaChallenge,
            'captchaHtml' => $captchaWidgetHtml,
        ]);
    }

    /**
     * Klick-Weiterleitung für Banner mit Session-dedupliziertem Klick-Zähler (route=banner-click).
     */
    public function bannerClick(Request $request): Response
    {
        $id = $request->getInt('id', 0);
        $banner = $this->app->statsAndBanners()->findBanner($id);
        if ($banner === null || empty($banner['is_active'])) {
            return $this->app->renderError(404, 'Banner nicht gefunden', 'Der angeforderte Banner existiert nicht.');
        }
        $safeUrl = Security::sanitizeUrl((string)$banner['target_url'], false);
        if ($safeUrl === '') {
            return Response::redirect('index.php?route=home');
        }
        if (!isset($_SESSION['_mnc_clicked_banners']) || !is_array($_SESSION['_mnc_clicked_banners'])) {
            $_SESSION['_mnc_clicked_banners'] = [];
        }
        if (empty($_SESSION['_mnc_clicked_banners'][$id])) {
            $_SESSION['_mnc_clicked_banners'][$id] = time();
            $this->app->statsAndBanners()->incrementClick($id);
        }
        return Response::redirect($safeUrl, 302);
    }
}
