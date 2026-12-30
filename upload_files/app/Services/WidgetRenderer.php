<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Security;

/**
 * Rendert Core-Seitenboxen (left/right/top/bottom) sowie dynamische Plugin-Widgets mit Zonen-Statusfarben.
 */
final class WidgetRenderer
{
    public function __construct(
        private readonly App $app
    ) {
    }

    /**
     * Rendert alle aktiven, sichtbaren Widgets einer Layout-Zone.
     *
     * @return list<array{id: int, title: string, key: string, html: string}>
     */
    public function renderZone(string $zone): array
    {
        $widgets = $this->app->navigation()->listWidgets(
            $zone,
            $this->app->permissions(),
            $this->app->auth()->user(),
            true
        );

        $pluginWidgets = $this->app->plugins()->widgets();
        $out = [];

        foreach ($widgets as $w) {
            $key = (string)$w['widget_key'];
            $cfg = is_array($w['config'] ?? null) ? $w['config'] : [];

            if (isset($pluginWidgets[$key])) {
                $html = (string)($pluginWidgets[$key]['callback'])($cfg, $zone, $this->app);
            } else {
                $html = $this->renderCoreWidget($key, $cfg, $zone, (string)$w['title']);
            }

            if (trim($html) !== '') {
                $collapsible = (string)($cfg['collapsible'] ?? 'always');
                if (!in_array($collapsible, ['always', 'open', 'closed'], true)) {
                    $collapsible = 'always';
                }
                $out[] = [
                    'id' => (int)$w['id'],
                    'title' => (string)$w['title'],
                    'key' => $key,
                    'html' => $html,
                    'show_title' => !isset($cfg['show_title']) || !empty($cfg['show_title']),
                    'title_url' => Security::sanitizeUrl((string)($cfg['title_url'] ?? ''), true),
                    'title_new_tab' => !empty($cfg['title_new_tab']),
                    'collapsible' => $collapsible,
                ];
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $cfg
     */
    private function renderCoreWidget(string $key, array $cfg, string $zone, string $title = ''): string
    {
        return match ($key) {
            'nav_link' => $this->renderNavLinkItem($cfg, $title),
            'nav_main' => $this->renderNavLinksBox('main'),
            'nav_contact' => $this->renderNavLinksBox('contact'),
            'nav_interactive' => $this->renderNavLinksBox('interactive'),
            'login_box' => $this->renderLoginBox($zone),
            'newsflash' => $this->renderNewsflash(),
            'design_switcher' => $this->renderDesignSwitcher(),
            'latest_news' => $this->renderLatestContents('news', max(1, min(15, (int)($cfg['limit'] ?? 5)))),
            'latest_forum_posts' => $this->renderLatestForumTopics($zone, max(1, min(15, (int)($cfg['limit'] ?? 5)))),
            'forum_categories_box' => $this->renderForumCategoriesBox(),
            'latest_downloads' => $this->renderLatestContents('download', max(1, min(15, (int)($cfg['limit'] ?? 5)))),
            'top_downloads' => $this->renderTopDownloads(max(1, min(15, (int)($cfg['limit'] ?? 5)))),
            'top_articles' => $this->renderTopArticles(max(1, min(15, (int)($cfg['limit'] ?? 5)))),
            'random_article' => $this->renderRandomArticle(),
            'latest_links' => $this->renderLinksWidget('latest', max(1, min(15, (int)($cfg['limit'] ?? 5)))),
            'top_links' => $this->renderLinksWidget('top', max(1, min(15, (int)($cfg['limit'] ?? 5)))),
            'search_box' => $this->renderSearchBox(),
            'who_is_online' => $this->renderWhoIsOnline($zone),
            'last_users_online' => $this->renderLastUsersOnline($zone, max(1, min(20, (int)($cfg['limit'] ?? 8)))),
            'upcoming_birthdays' => $this->renderUpcomingBirthdays(
                $zone,
                isset($cfg['days']) ? max(0, min(30, (int)$cfg['days'])) : 0,
                max(1, min(15, (int)($cfg['limit'] ?? 8)))
            ),
            'portal_stats' => $this->renderPortalStats($zone),
            'active_poll' => $this->renderActivePoll(),
            'shoutbox' => $this->renderShoutboxWidget($zone, max(3, min(20, (int)($cfg['limit'] ?? 8)))),
            'upcoming_events' => $this->renderUpcomingEvents(max(1, min(10, (int)($cfg['limit'] ?? 5)))),
            'mini_calendar' => $this->renderMiniCalendar(),
            'headline_ticker' => $this->renderHeadlineTicker($cfg),
            'teaser_slider' => $this->renderTeaserSliderBox(),
            'suggest_box' => $this->renderSuggestBox(),
            'social_links' => $this->renderSocialLinks(),
            'banner_box' => $this->renderBannerBox('sidebar'),
            'custom_text' => Bbcode::toHtml((string)($cfg['body'] ?? '')),
            default => '',
        };
    }

    /**
     * @param array<string, mixed> $cfg
     */
    private function renderNavLinkItem(array $cfg, string $title): string
    {
        $url = Security::sanitizeUrl((string)($cfg['title_url'] ?? ''), true);
        if ($url === '') {
            $url = 'index.php?route=home';
        }
        $target = !empty($cfg['title_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
        $label = $title !== '' ? $title : $url;
        return '<a href="' . Security::escape($url) . '"' . $target . '>' . Security::escape($label) . '</a>';
    }

    private function renderNavLinksBox(string $group): string
    {
        $booted = $this->app->plugins()->booted();
        $interactiveLinks = [
            ['Forum', 'index.php?route=forum', 'message-square'],
            ['Gästebuch', 'index.php?route=guestbook', 'edit'],
            ['Abstimmungen', 'index.php?route=polls', 'bar-chart'],
        ];
        if (isset($booted['gallery'])) {
            $interactiveLinks[] = ['Bildergalerie', 'index.php?route=gallery', 'image'];
        }
        if (isset($booted['calendar'])) {
            $interactiveLinks[] = ['Eventkalender', 'index.php?route=calendar', 'calendar'];
        }
        if (isset($booted['shoutbox'])) {
            $interactiveLinks[] = ['Shoutbox', 'index.php?route=shoutbox', 'bell'];
        }
        if (isset($booted['link-us'])) {
            $interactiveLinks[] = ['Link Us', 'index.php?route=link-us', 'globe'];
        }
        $interactiveLinks[] = ['Mitgliederliste', 'index.php?route=members', 'users'];
        $interactiveLinks[] = ['Team-Übersicht', 'index.php?route=team', 'shield'];

        $links = match ($group) {
            'contact' => [
                ['Kontaktformular', 'index.php?route=contact', 'mail'],
                ['Seite weiterempfehlen', 'index.php?route=suggest', 'heart'],
                ['Impressum', 'index.php?route=imprint', 'file-text'],
                ['Datenschutz', 'index.php?route=privacy', 'shield'],
                ['Regeln', 'index.php?route=rules', 'book'],
            ],
            'interactive' => $interactiveLinks,
            default => [
                ['Startseite', 'index.php?route=home', 'home'],
                ['News', 'index.php?route=news', 'rss'],
                ['Artikel', 'index.php?route=articles', 'book'],
                ['Downloads', 'index.php?route=downloads', 'download'],
                ['Weblinks / Verweise', 'index.php?route=links', 'globe'],
                ['Inhalts-Archiv', 'index.php?route=archive', 'folder'],
                ['Inhalt einreichen', 'index.php?route=submit', 'plus'],
                ['Portalsuche', 'index.php?route=search', 'search'],
                ['Häufig gestellte Fragen', 'index.php?route=faq', 'help-circle'],
                ['Hilfe & BBCodes', 'index.php?route=help', 'star'],
            ],
        };

        $li = [];
        foreach ($links as [$label, $href, $ico]) {
            $li[] = '<li><a href="' . Security::escape($href) . '" style="display:flex;align-items:center;gap:0.42rem;">'
                . Icons::svg($ico, 14) . '<span>' . Security::escape($label) . '</span></a></li>';
        }
        return '<ul class="mnc-side-links">' . implode('', $li) . '</ul>';
    }

    private function renderNewsflash(): string
    {
        $items = $this->app->contents()->latestPublished(['news'], 1);
        if ($items === []) {
            return '<p class="mnc-muted" style="margin:0;">Noch keine aktuellen Meldungen vorhanden.</p>';
        }
        $n = $items[0];
        $excerpt = (string)$n['teaser'] !== ''
            ? Bbcode::toPlainText((string)$n['teaser'], 155)
            : Bbcode::toPlainText((string)$n['body'], 155);
        $url = 'index.php?route=news&id=' . (int)$n['id'];

        return '<div class="mnc-newsflash">'
            . '<div class="mnc-newsflash-title"><a href="' . Security::escape($url) . '">' . Security::escape((string)$n['title']) . '</a></div>'
            . '<p style="margin:0.25rem 0 0.35rem;">' . Security::escape($excerpt) . '</p>'
            . '<a class="mnc-newsflash-more" href="' . Security::escape($url) . '">[mehr &raquo;]</a>'
            . '</div>';
    }

    private function renderDesignSwitcher(): string
    {
        if (!$this->app->config()->getBool('member_allow_design_switch', true)) {
            return '';
        }
        $designs = [];
        foreach (\MyNextCMS\Models\Style::PRESETS as $pKey => $pLabel) {
            $designs['default:' . $pKey] = $pLabel;
        }
        if ($this->app->hasTheme('mynextcms')) {
            $designs = [
                'mynextcms:dark' => 'MyNextCMS Modern (Dunkel)',
                'mynextcms:light' => 'MyNextCMS Modern (Hell)',
            ] + $designs;
        }
        if ($this->app->hasTheme('mynextgaming')) {
            $designs['mynextgaming:dark'] = 'mynextgamingV3';
            $designs['mynextgaming:light'] = 'mynextgamingV3 Hell';
        }
        try {
            foreach ($this->app->styles()->listSwitchable() as $st) {
                $designs['style:' . (int)$st['id']] = (string)$st['name'];
            }
        } catch (\Throwable) {
            // Optional
        }
        $rt = $this->app->resolvedTheme();
        $currentKey = $this->app->activeStyleId() > 0
            ? 'style:' . $this->app->activeStyleId()
            : ($rt !== 'default'
                ? $rt . ':' . $this->app->resolvedMngMode()
                : 'default:' . $this->app->resolvedPreset());

        $opts = '';
        foreach ($designs as $val => $label) {
            $sel = $val === $currentKey ? ' selected' : '';
            $opts .= '<option value="' . Security::escape($val) . '"' . $sel . '>' . Security::escape($label) . '</option>';
        }

        $returnTo = 'index.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . (string)$_SERVER['QUERY_STRING'] : '');
        return '<form method="post" action="index.php?route=switch-theme" class="mnc-design-form">'
            . '<input type="hidden" name="return_to" value="' . Security::escape($returnTo) . '">'
            . '<select name="theme_choice" aria-label="Design auswählen" onchange="this.form.submit()">' . $opts . '</select>'
            . '<button type="submit" class="mnc-btn mnc-btn-sm">Los</button>'
            . '</form>';
    }

    private function renderLoginBox(string $zone): string
    {
        $user = $this->app->auth()->user();
        if ($user !== null) {
            $uid = (int)$user['id'];
            $nameHtml = $this->app->statusColors()->renderUsername(
                (string)$user['username'],
                (string)$user['role_slug'],
                $zone,
                'index.php?route=profile&id=' . $uid,
                !empty($user['is_main_admin'])
            );
            $badge = $this->app->statusColors()->renderRoleBadge((string)$user['role_slug'], !empty($user['is_main_admin']));
            $unreadPm = 0;
            try {
                $unreadPm = $this->app->pm()->countUnread($uid);
            } catch (\Throwable) {
                $unreadPm = 0;
            }
            $pmBadge = $unreadPm > 0 ? ' <span class="mnc-pill mnc-pill-ok" style="font-size:0.7rem;padding:0 0.35rem;">' . $unreadPm . '</span>' : '';

            $links = [
                ['Persönlicher Bereich', 'index.php?route=account', 'settings'],
                ['Mein Profil ansehen', 'index.php?route=profile&id=' . $uid, 'user'],
                ['Private Nachrichten' . ($unreadPm > 0 ? ' (' . $unreadPm . ')' : ''), 'index.php?route=pm', 'mail'],
                ['Freunde & Profil-GB', 'index.php?route=account&tab=friends', 'users'],
                ['Foren-Favoriten / Abos', 'index.php?route=forum-favorites', 'star'],
                ['Inhalt / Link einreichen', 'index.php?route=submit', 'plus'],
            ];
            $ul = '<ul class="mnc-side-links" style="margin:0.5rem 0 0.65rem;">';
            foreach ($links as [$lbl, $href, $ico]) {
                $extra = $ico === 'mail' ? $pmBadge : '';
                $ul .= '<li><a href="' . Security::escape($href) . '" style="display:flex;align-items:center;gap:0.42rem;">'
                    . Icons::svg($ico, 14) . '<span>' . Security::escape($lbl) . '</span>' . $extra . '</a></li>';
            }
            if ($this->app->auth()->can('acp.access')) {
                $ul .= '<li><a href="admin/index.php" target="_blank" rel="noopener" style="display:flex;align-items:center;gap:0.42rem;font-weight:700;">'
                    . Icons::svg('shield', 14) . '<span>Administration (ACP)</span></a></li>';
            }
            $ul .= '</ul>';

            return '<div class="mnc-widget-user">'
                . '<div style="margin:0 0 0.2rem;">Willkommen, ' . $nameHtml . '</div>'
                . '<div style="margin:0 0 0.4rem;">' . $badge . '</div>'
                . $ul
                . '<form method="post" action="index.php?route=logout" class="mnc-nav-inline-form">'
                . '<button type="submit" class="mnc-btn mnc-btn-sm" style="width:100%;">' . Icons::svg('log-out', 13) . ' Abmelden</button></form>'
                . '</div>';
        }

        $regHtml = '<a href="index.php?route=register">Registrieren</a>';

        return '<form method="post" action="index.php?route=login" class="mnc-form" style="gap:0.6rem;">'
            . '<input type="hidden" name="remember_me" value="1">'
            . '<input type="text" name="identifier" placeholder="E-Mail-Adresse" required autocomplete="username">'
            . '<input type="password" name="password" placeholder="Passwort" required autocomplete="current-password">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Anmelden</button>'
            . '<div style="display:flex;justify-content:space-between;font-size:0.83rem;">'
            . $regHtml . '<a href="index.php?route=forgot-password">Passwort?</a>'
            . '</div></form>';
    }

    private function renderLatestContents(string $type, int $limit): string
    {
        $items = $this->app->contents()->latestPublished([$type], $limit);
        if ($items === []) {
            return '<p class="mnc-muted" style="margin:0;">Noch keine Einträge vorhanden.</p>';
        }

        $route = $type === 'download' ? 'downloads' : ($type === 'article' ? 'articles' : 'news');
        $li = [];
        foreach ($items as $it) {
            $url = 'index.php?route=' . $route . '&id=' . (int)$it['id'];
            $date = date('d.m.', max(1, (int)$it['published_at']));
            $li[] = '<li><a href="' . Security::escape($url) . '">' . Security::escape((string)$it['title']) . '</a>'
                . ' <span class="mnc-muted" style="font-size:0.8rem;">(' . $date . ')</span></li>';
        }
        return '<ul class="mnc-widget-list">' . implode('', $li) . '</ul>';
    }

    private function renderTopDownloads(int $limit): string
    {
        $items = $this->app->contents()->topDownloads($limit);
        if ($items === []) {
            return '<p class="mnc-muted" style="margin:0;">Noch keine Downloads vorhanden.</p>';
        }
        $li = [];
        foreach ($items as $it) {
            if (!$this->app->auth()->hasMinRole((string)$it['min_role'])) {
                continue;
            }
            $li[] = '<li><a href="index.php?route=downloads&id=' . (int)$it['id'] . '">' . Security::escape((string)$it['title']) . '</a>'
                . ' <span class="mnc-muted" style="font-size:0.78rem;">(' . (int)$it['downloads_count'] . '&times;)</span></li>';
        }
        return $li !== [] ? '<ul class="mnc-widget-list">' . implode('', $li) . '</ul>' : '<p class="mnc-muted" style="margin:0;">Noch keine Downloads vorhanden.</p>';
    }

    private function renderTopArticles(int $limit): string
    {
        $items = $this->app->contents()->topArticles($limit);
        if ($items === []) {
            return '<p class="mnc-muted" style="margin:0;">Noch keine Artikel vorhanden.</p>';
        }
        $li = [];
        foreach ($items as $it) {
            if (!$this->app->auth()->hasMinRole((string)$it['min_role'])) {
                continue;
            }
            $li[] = '<li><a href="index.php?route=articles&id=' . (int)$it['id'] . '">' . Security::escape((string)$it['title']) . '</a>'
                . ' <span class="mnc-muted" style="font-size:0.78rem;">(' . (int)$it['views_count'] . ')</span></li>';
        }
        return $li !== [] ? '<ul class="mnc-widget-list">' . implode('', $li) . '</ul>' : '<p class="mnc-muted" style="margin:0;">Noch keine Artikel vorhanden.</p>';
    }

    private function renderRandomArticle(): string
    {
        $art = $this->app->contents()->randomArticle();
        if ($art === null || !$this->app->auth()->hasMinRole((string)$art['min_role'])) {
            return '<p class="mnc-muted" style="margin:0;">Kein Artikel verfügbar.</p>';
        }
        $excerpt = (string)$art['teaser'] !== ''
            ? Bbcode::toPlainText((string)$art['teaser'], 120)
            : Bbcode::toPlainText((string)$art['body'], 120);
        $url = 'index.php?route=articles&id=' . (int)$art['id'];
        return '<div class="mnc-newsflash">'
            . '<div class="mnc-newsflash-title"><a href="' . Security::escape($url) . '">' . Security::escape((string)$art['title']) . '</a></div>'
            . '<p style="margin:0.25rem 0 0.35rem;">' . Security::escape($excerpt) . '</p>'
            . '<a class="mnc-newsflash-more" href="' . Security::escape($url) . '">[lesen &raquo;]</a>'
            . '</div>';
    }

    private function renderLinksWidget(string $mode, int $limit): string
    {
        try {
            $items = $mode === 'top'
                ? $this->app->links()->topLinks($limit)
                : $this->app->links()->latestPublished($limit);
        } catch (\Throwable) {
            return '';
        }
        if ($items === []) {
            return '<p class="mnc-muted" style="margin:0;">Noch keine Weblinks vorhanden.</p>';
        }
        $li = [];
        foreach ($items as $lnk) {
            if (!$this->app->auth()->hasMinRole((string)$lnk['min_role'])) {
                continue;
            }
            $li[] = '<li><a href="index.php?route=link-go&id=' . (int)$lnk['id'] . '" target="_blank" rel="noopener noreferrer">'
                . Security::escape((string)$lnk['title']) . '</a>'
                . ' <span class="mnc-muted" style="font-size:0.78rem;">(' . (int)$lnk['clicks_count'] . ')</span></li>';
        }
        return $li !== []
            ? '<ul class="mnc-widget-list">' . implode('', $li) . '</ul><div style="margin-top:0.45rem;font-size:0.8rem;"><a href="index.php?route=links">Alle Verweise &raquo;</a></div>'
            : '<p class="mnc-muted" style="margin:0;">Noch keine Weblinks vorhanden.</p>';
    }

    private function renderSearchBox(): string
    {
        return '<form method="get" action="index.php" class="mnc-form" style="gap:0.45rem;">'
            . '<input type="hidden" name="route" value="search">'
            . '<input type="search" name="q" placeholder="Suchbegriff..." required minlength="2" aria-label="Suchbegriff">'
            . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Suchen</button>'
            . '</form>';
    }

    private function renderLatestForumTopics(string $zone, int $limit): string
    {
        $db = $this->app->db();
        $t = $db->table('forum_topics');
        $b = $db->table('forum_boards');
        $u = $db->table('users');

        $rows = $db->fetchAll(
            "SELECT t.id, t.title, t.replies_count, t.last_post_at, t.created_at,
                    t.last_post_author_id, t.last_post_author_name, t.author_id, t.author_name,
                    b.min_role_read, b.title AS board_title,
                    u.role_slug, u.is_main_admin
             FROM {$t} t
             INNER JOIN {$b} b ON b.id = t.board_id
             LEFT JOIN {$u} u ON u.id = CASE WHEN t.last_post_author_id > 0 THEN t.last_post_author_id ELSE t.author_id END
             ORDER BY t.last_post_at DESC, t.id DESC LIMIT ?",
            [$limit * 2]
        );

        $items = [];
        foreach ($rows as $r) {
            if (!$this->app->auth()->hasMinRole((string)$r['min_role_read'])) {
                continue;
            }
            $aid = (int)($r['last_post_author_id'] ?: $r['author_id']);
            $aname = (string)($r['last_post_author_name'] ?: $r['author_name'] ?: 'Mitglied');
            $authorHtml = $this->app->statusColors()->renderUsername(
                $aname,
                (string)($r['role_slug'] ?: 'user'),
                $zone,
                $aid > 0 ? 'index.php?route=profile&id=' . $aid : null,
                !empty($r['is_main_admin'])
            );
            $ts = max(1, (int)($r['last_post_at'] ?: $r['created_at']));
            $items[] = '<li><a href="index.php?route=forum-topic&id=' . (int)$r['id'] . '" style="font-weight:600;">'
                . Security::escape((string)$r['title']) . '</a>'
                . '<div class="mnc-muted" style="font-size:0.78rem;display:flex;justify-content:space-between;gap:0.3rem;margin-top:0.15rem;">'
                . '<span>' . $authorHtml . ' &middot; ' . date('d.m. H:i', $ts) . '</span>'
                . '<span class="mnc-pill" style="padding:0.05rem 0.4rem;font-size:0.72rem;">' . (int)$r['replies_count'] . ' Antw.</span>'
                . '</div></li>';
            if (count($items) >= $limit) {
                break;
            }
        }

        return $items !== []
            ? '<ul class="mnc-widget-list">' . implode('', $items) . '</ul><div style="margin-top:0.45rem;font-size:0.8rem;"><a href="index.php?route=forum">Zum Forum &raquo;</a></div>'
            : '<p class="mnc-muted" style="margin:0;">Noch keine Forenthemen vorhanden.</p>';
    }

    private function renderForumCategoriesBox(): string
    {
        $boards = $this->app->forum()->listAllBoards();
        $li = [];
        foreach ($boards as $b) {
            if (!empty($b['is_category']) || !$this->app->auth()->hasMinRole((string)$b['min_role_read'])) {
                continue;
            }
            $li[] = '<li><a href="index.php?route=forum-board&id=' . (int)$b['id'] . '">' . Security::escape((string)$b['title']) . '</a>'
                . ' <span class="mnc-muted" style="font-size:0.76rem;">(' . (int)$b['topics_count'] . ')</span></li>';
        }
        return $li !== []
            ? '<ul class="mnc-side-links">' . implode('', $li) . '</ul>'
            : '<p class="mnc-muted" style="margin:0;">Keine Foren verfügbar.</p>';
    }

    private function renderPortalStats(string $zone): string
    {
        $db = $this->app->db();
        $members = $this->app->users()->countActive();
        $news = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('contents') . " WHERE status = 'published'") ?? 0);
        $topics = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_topics')) ?? 0);
        $posts = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_posts')) ?? 0);
        $newest = $db->fetchOne('SELECT id, username, role_slug, is_main_admin FROM ' . $db->table('users') . ' WHERE status = 1 ORDER BY created_at DESC, id DESC LIMIT 1');

        $newestHtml = '';
        if ($newest !== null) {
            $newestHtml = '<div class="mnc-muted" style="font-size:0.8rem;margin-top:0.55rem;padding-top:0.45rem;border-top:1px solid var(--mnc-border);">'
                . 'Neuestes Mitglied: ' . $this->app->statusColors()->renderUsername(
                    (string)$newest['username'],
                    (string)$newest['role_slug'],
                    $zone,
                    'index.php?route=profile&id=' . (int)$newest['id'],
                    !empty($newest['is_main_admin'])
                ) . '</div>';
        }

        return '<div class="mnc-stat-mini-grid">'
            . '<div><span>Mitglieder</span><strong>' . $members . '</strong></div>'
            . '<div><span>Beiträge</span><strong>' . $news . '</strong></div>'
            . '<div><span>Forenthemen</span><strong>' . $topics . '</strong></div>'
            . '<div><span>Forenposts</span><strong>' . $posts . '</strong></div>'
            . '</div>' . $newestHtml;
    }

    private function renderWhoIsOnline(string $zone): string
    {
        $db = $this->app->db();
        $cutoff = time() - 900;
        $s = $db->table('sessions');
        $u = $db->table('users');

        $guestCount = (int)($db->fetchValue(
            "SELECT COUNT(*) FROM {$s} WHERE updated_at >= ? AND user_id = 0 AND is_bot = 0",
            [$cutoff]
        ) ?? 0);

        $onlineUsers = $db->fetchAll(
            "SELECT DISTINCT u.id, u.username, u.role_slug, u.is_main_admin
             FROM {$s} s
             INNER JOIN {$u} u ON u.id = s.user_id
             WHERE s.updated_at >= ? AND s.user_id > 0 AND u.is_ghost = 0 AND u.status = 1
             ORDER BY u.username ASC LIMIT 25",
            [$cutoff]
        );

        $links = [];
        foreach ($onlineUsers as $ou) {
            $links[] = $this->app->statusColors()->renderUsername(
                (string)$ou['username'],
                (string)$ou['role_slug'],
                $zone,
                'index.php?route=profile&id=' . (int)$ou['id'],
                !empty($ou['is_main_admin'])
            );
        }

        $regCount = $this->app->users()->countActive();
        $userLine = $links !== []
            ? implode(', ', $links)
            : '<span class="mnc-muted">keine</span>';

        $statsHtml = '';
        try {
            $st = $this->app->statsAndBanners()->summary();
            $statsHtml = '<div style="margin-bottom:0.45rem;padding-bottom:0.4rem;border-bottom:1px solid var(--mnc-border);">'
                . '<div><strong>Besucher</strong></div>'
                . '<div>Heute: <strong>' . $st['today_visitors'] . '</strong> &middot; Gestern: <strong>' . $st['yesterday_visitors'] . '</strong></div>'
                . '<div>Gesamt: <strong>' . $st['total_visitors'] . '</strong> <span class="mnc-muted">(' . $st['total_pageviews'] . ' Aufrufe)</span></div>'
                . '</div>';
        } catch (\Throwable) {
            $statsHtml = '';
        }

        return '<div class="mnc-online-stats">'
            . $statsHtml
            . '<div><strong>Benutzer &amp; Gäste</strong></div>'
            . '<div>' . $regCount . ' Benutzer registriert, davon online: ' . $userLine . ' und ' . $guestCount . ' Gäste</div>'
            . '</div>';
    }

    private function renderBannerBox(string $zone): string
    {
        try {
            $b = $this->app->statsAndBanners()->pickForZone($zone);
        } catch (\Throwable) {
            return '';
        }
        if ($b === null) {
            return '';
        }
        $clickUrl = 'index.php?route=banner-click&id=' . (int)$b['id'];
        $img = (string)$b['image_url'];
        $title = Security::escape((string)$b['title']);
        if ($img !== '') {
            $imgHtml = '<img src="' . Security::escape($img) . '" alt="' . $title . '" style="max-width:100%;height:auto;border-radius:4px;display:block;margin:0 auto;">';
            if ((string)$b['target_url'] !== '') {
                return '<div style="text-align:center;"><a href="' . Security::escape($clickUrl) . '" target="_blank" rel="noopener noreferrer nofollow" title="' . $title . '">' . $imgHtml . '</a></div>';
            }
            return '<div style="text-align:center;">' . $imgHtml . '</div>';
        }
        $txt = Security::escape((string)$b['html_code']);
        if ((string)$b['target_url'] !== '') {
            return '<div style="text-align:center;"><a class="mnc-btn mnc-btn-sm" href="' . Security::escape($clickUrl) . '" target="_blank" rel="noopener noreferrer nofollow">' . $title . '</a>'
                . ($txt !== '' ? '<p class="mnc-muted" style="margin:0.35rem 0 0;font-size:0.8rem;">' . $txt . '</p>' : '') . '</div>';
        }
        return '<p style="margin:0;font-size:0.84rem;"><strong>' . $title . '</strong>' . ($txt !== '' ? '<br>' . $txt : '') . '</p>';
    }

    private function renderLastUsersOnline(string $zone, int $limit): string
    {
        $rows = $this->app->profileExtras()->lastUsersOnline($limit);
        if ($rows === []) {
            return '<p class="mnc-muted" style="margin:0;">Noch keine Aktivitätsdaten.</p>';
        }
        $li = [];
        foreach ($rows as $u) {
            $name = $this->app->statusColors()->renderUsername(
                (string)$u['username'],
                (string)$u['role_slug'],
                $zone,
                'index.php?route=profile&id=' . (int)$u['id'],
                !empty($u['is_main_admin'])
            );
            $li[] = '<li style="display:flex;justify-content:space-between;gap:0.35rem;"><span>' . $name . '</span>'
                . '<span class="mnc-muted" style="font-size:0.76rem;">' . date('d.m. H:i', (int)$u['last_activity_at']) . '</span></li>';
        }
        return '<ul class="mnc-widget-list">' . implode('', $li) . '</ul>';
    }

    private function renderUpcomingBirthdays(string $zone, int $daysAhead, int $limit): string
    {
        $fetchDays = $daysAhead > 0 ? $daysAhead : 14;
        $rows = $this->app->profileExtras()->upcomingBirthdays($fetchDays, $limit);
        $today = [];
        $upcoming = [];
        foreach ($rows as $b) {
            if (!empty($b['is_today'])) {
                $today[] = $b;
            } else {
                $upcoming[] = $b;
            }
        }

        $renderName = fn(array $b): string => $this->app->statusColors()->renderUsername(
            $b['username'],
            $b['role_slug'],
            $zone,
            'index.php?route=profile&id=' . $b['id'],
            !empty($b['is_main_admin'])
        );

        $html = '';
        if ($today !== []) {
            $html .= '<div style="font-weight:700;margin-bottom:3px;" title="Heute Geburtstag">Wir gratulieren:</div>';
            foreach ($today as $b) {
                $html .= '<div style="line-height:1.5;">' . $renderName($b)
                    . ' <span style="color:var(--mnc-text);opacity:0.82;">(' . (int)$b['turns_age'] . ')</span></div>';
            }
            if ($daysAhead > 0 && $upcoming !== []) {
                $html .= '<div class="mnc-muted" style="font-size:0.76rem;margin-top:6px;padding-top:4px;border-top:1px dotted var(--mnc-border);">Demnächst:</div>';
                foreach ($upcoming as $b) {
                    $html .= '<div style="display:flex;justify-content:space-between;gap:4px;line-height:1.45;"><span>' . $renderName($b) . '</span>'
                        . '<span class="mnc-muted" style="font-size:0.76rem;">' . $b['date_label'] . ' (' . (int)$b['turns_age'] . ')</span></div>';
                }
            }
        } elseif ($upcoming !== []) {
            $html .= '<div style="font-weight:700;margin-bottom:3px;">Demnächst:</div>';
            foreach ($upcoming as $b) {
                $html .= '<div style="display:flex;justify-content:space-between;gap:4px;line-height:1.45;"><span>' . $renderName($b) . '</span>'
                    . '<span class="mnc-muted" style="font-size:0.76rem;">' . $b['date_label'] . ' (' . (int)$b['turns_age'] . ')</span></div>';
            }
        } else {
            $html .= '<p class="mnc-muted" style="margin:0;">Keine anstehenden Geburtstage.</p>';
        }

        $html .= '<div style="text-align:center;margin-top:7px;font-size:0.78rem;">'
            . '<a href="index.php?route=calendar&amp;view=birthdays">Alle Geburtstage &raquo;</a></div>';
        return $html;
    }

    private function renderActivePoll(): string
    {
        $poll = $this->app->polls()->latestActive($this->app->auth()->id(), (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $latestRow = $poll;
        if ($latestRow === null) {
            $allPolls = $this->app->polls()->listAll($this->app->auth()->id(), (string)($_SERVER['REMOTE_ADDR'] ?? ''));
            $latestRow = $allPolls[0] ?? null;
        }
        $latestId = $latestRow !== null ? (int)$latestRow['id'] : 0;
        $comCount = 0;
        if ($latestId > 0) {
            try {
                $comCount = (int)($this->app->db()->fetchValue(
                    'SELECT COUNT(*) FROM ' . $this->app->db()->table('comments') . " WHERE target_type = 'poll' AND target_id = ? AND is_approved = 1",
                    [$latestId]
                ) ?? 0);
            } catch (\Throwable) {
                $comCount = 0;
            }
        }
        $resUrl = $latestId > 0 ? ('index.php?route=polls&amp;id=' . $latestId) : 'index.php?route=polls';
        $comLabel = $comCount === 0 ? 'Keine Kommentare' : ($comCount === 1 ? '1 Kommentar' : ($comCount . ' Kommentare'));
        $btnStyle = 'display:inline-block;padding:4px 15px;border-radius:6px;border:1px solid var(--mnc-tint-border,#96bfa1);background:var(--mnc-tint-head,linear-gradient(180deg,#f7fcf9 0%,#e2f1e7 100%));color:var(--mnc-tint-ink,#1e293b);font-weight:700;font-size:11.5px;text-decoration:none;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,0.06);';
        $footerHtml = '<div style="text-align:center;margin-top:6px;line-height:1.65;font-size:11.5px;">'
            . '<div><a href="index.php?route=polls">Archiv</a> &nbsp;&nbsp; <a href="' . $resUrl . '">Ergebnis</a></div>'
            . '<div><a href="' . $resUrl . '#comments">' . $comLabel . '</a></div>'
            . '</div>';

        if ($poll === null || !$this->app->auth()->hasMinRole((string)$poll['min_role'])) {
            return '<div style="text-align:center;padding:3px 0 2px;">'
                . '<a href="index.php?route=polls" style="' . $btnStyle . '">Abstimmen</a>'
                . $footerHtml
                . '</div>';
        }

        $html = '<p style="margin:0 0 0.55rem;font-weight:700;">' . Security::escape((string)$poll['question']) . '</p>';
        if (empty($poll['has_voted'])) {
            $type = !empty($poll['allow_multiple']) ? 'checkbox' : 'radio';
            $html .= '<form method="post" action="index.php?route=poll-vote" class="mnc-form" style="gap:0.35rem;">'
                . '<input type="hidden" name="poll_id" value="' . (int)$poll['id'] . '">'
                . '<input type="hidden" name="return_to" value="home">';
            foreach ($poll['options'] as $opt) {
                $html .= '<label class="mnc-checkbox" style="font-size:0.84rem;">'
                    . '<input type="' . $type . '" name="option_ids[]" value="' . (int)$opt['id'] . '">'
                    . '<span>' . Security::escape((string)$opt['label']) . '</span></label>';
            }
            $html .= '<div style="text-align:center;margin-top:0.4rem;">'
                . '<button type="submit" style="' . $btnStyle . '">Abstimmen</button></div></form>'
                . $footerHtml;
            return $html;
        }

        $total = max(1, (int)$poll['total_votes']);
        foreach ($poll['options'] as $opt) {
            $pct = (int)round(((int)$opt['votes_count'] / $total) * 100);
            $html .= '<div class="mnc-poll-row" style="font-size:0.82rem;">'
                . '<div style="display:flex;justify-content:space-between;"><span>' . Security::escape((string)$opt['label']) . '</span><strong>' . $pct . '%</strong></div>'
                . '<div class="mnc-poll-bar"><div class="mnc-poll-fill" style="width:' . $pct . '%"></div></div></div>';
        }
        return $html . '<div class="mnc-muted" style="text-align:center;font-size:0.78rem;margin-top:4px;">Stimmen: ' . (int)$poll['total_votes'] . '</div>' . $footerHtml;
    }

    private function renderShoutboxWidget(string $zone, int $limit): string
    {
        $list = $this->app->shoutbox()->listMessages(1, $limit);
        $rows = [];
        foreach ($list['items'] as $m) {
            $author = $this->app->statusColors()->renderUsername(
                (string)($m['user_username'] ?: $m['author_name']),
                (string)($m['user_role_slug'] ?: 'user'),
                $zone,
                (int)$m['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$m['author_id'] : null,
                !empty($m['user_is_main_admin'])
            );
            $rows[] = '<div class="mnc-shout-item"><small class="mnc-muted">' . date('H:i', (int)$m['created_at']) . '</small> '
                . $author . ': ' . Security::escape((string)$m['body']) . '</div>';
        }

        $feed = $rows !== []
            ? '<div class="mnc-shout-feed">' . implode('', $rows) . '</div>'
            : '<p class="mnc-muted" style="margin:0 0 0.5rem;">Noch keine Einträge.</p>';

        $form = '';
        if ($this->app->auth()->check() && $this->app->auth()->can('shoutbox.post')) {
            $form = '<form method="post" action="index.php?route=shoutbox-post" style="display:flex;gap:0.35rem;margin-top:0.55rem;">'
                . '<input type="hidden" name="return_to" value="home">'
                . '<input type="text" name="body" required minlength="2" maxlength="300" placeholder="Nachricht..." style="flex:1;min-width:0;padding:0.35rem 0.5rem;border:1px solid var(--mnc-border);border-radius:6px;">'
                . '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">OK</button></form>';
        }

        return $feed . $form . '<div style="margin-top:0.45rem;font-size:0.8rem;"><a href="index.php?route=shoutbox">Shoutbox-Archiv &raquo;</a></div>';
    }

    private function renderUpcomingEvents(int $limit): string
    {
        $events = $this->app->calendar()->listUpcoming($limit);
        $li = [];
        foreach ($events as $ev) {
            if (!$this->app->auth()->hasMinRole((string)$ev['min_role'])) {
                continue;
            }
            $li[] = '<li><strong>' . date('d.m. H:i', (int)$ev['starts_at']) . '</strong><br>'
                . '<a href="index.php?route=calendar&event=' . (int)$ev['id'] . '">' . Security::escape((string)$ev['title']) . '</a></li>';
        }
        return $li !== []
            ? '<ul class="mnc-widget-list">' . implode('', $li) . '</ul><div style="margin-top:0.45rem;font-size:0.8rem;"><a href="index.php?route=calendar">Zum Kalender &raquo;</a></div>'
            : '<p class="mnc-muted" style="margin:0;">Keine anstehenden Termine.</p>';
    }

    private function renderMiniCalendar(): string
    {
        $year = (int)date('Y');
        $month = (int)date('n');
        $todayDay = (int)date('j');
        $daysInMonth = (int)date('t');
        $firstWeekday = (int)date('N', (int)mktime(0, 0, 0, $month, 1, $year)); // 1=Mo .. 7=So

        $eventDays = [];
        try {
            $monthEvents = $this->app->calendar()->listForMonth($year, $month);
            foreach ($monthEvents as $ev) {
                if ($this->app->auth()->hasMinRole((string)$ev['min_role'])) {
                    $d = (int)date('j', (int)$ev['starts_at']);
                    $eventDays[$d] = (int)$ev['id'];
                }
            }
        } catch (\Throwable) {
            $eventDays = [];
        }

        $monthsDe = [1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];
        $html = '<div style="text-align:center;font-weight:700;font-size:0.84rem;margin-bottom:0.35rem;">'
            . ($monthsDe[$month] ?? (string)$month) . ' ' . $year . '</div>'
            . '<table style="width:100%;border-collapse:collapse;text-align:center;font-size:0.76rem;">'
            . '<thead><tr><th>Mo</th><th>Di</th><th>Mi</th><th>Do</th><th>Fr</th><th>Sa</th><th>So</th></tr></thead><tbody><tr>';

        $col = 1;
        for ($i = 1; $i < $firstWeekday; $i++) {
            $html .= '<td></td>';
            $col++;
        }
        for ($day = 1; $day <= $daysInMonth; $day++) {
            if ($col > 7) {
                $html .= '</tr><tr>';
                $col = 1;
            }
            $isToday = ($day === $todayDay);
            $style = $isToday ? 'background:var(--mnc-primary);color:#fff;font-weight:700;border-radius:4px;' : '';
            if (isset($eventDays[$day])) {
                $cell = '<a href="index.php?route=calendar&amp;event=' . $eventDays[$day] . '" style="font-weight:700;text-decoration:underline;' . ($isToday ? 'color:#fff;' : '') . '">' . $day . '</a>';
            } else {
                $cell = (string)$day;
            }
            $html .= '<td style="padding:2px 0;' . $style . '">' . $cell . '</td>';
            $col++;
        }
        while ($col <= 7) {
            $html .= '<td></td>';
            $col++;
        }
        return $html . '</tr></tbody></table><div style="margin-top:0.4rem;font-size:0.78rem;text-align:center;"><a href="index.php?route=calendar">Kalender öffnen &raquo;</a></div>';
    }

    /** @param array<string, mixed> $cfg */
    private function renderHeadlineTicker(array $cfg): string
    {
        $custom = trim((string)($cfg['body'] ?? ''));
        if ($custom !== '') {
            return '<div class="mnc-newsflash" style="font-size:0.84rem;">' . Bbcode::toHtml($custom) . '</div>';
        }
        $items = $this->app->contents()->latestPublished(['news'], max(1, min(10, (int)($cfg['limit'] ?? 5))));
        if ($items === []) {
            return '<p class="mnc-muted" style="margin:0;">Keine aktuellen Schlagzeilen.</p>';
        }
        $parts = [];
        foreach ($items as $it) {
            $parts[] = '<a href="index.php?route=news&id=' . (int)$it['id'] . '">&bull; ' . Security::escape((string)$it['title']) . '</a>';
        }
        return '<div class="mnc-newsflash" style="display:flex;flex-direction:column;gap:0.25rem;font-size:0.82rem;">' . implode('', $parts) . '</div>';
    }

    private function renderSuggestBox(): string
    {
        return '<p style="margin:0 0 0.45rem;font-size:0.83rem;">Gefällt dir unsere Community? Empfehle uns gerne weiter!</p>'
            . '<a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=suggest">Jetzt weiterempfehlen &raquo;</a>';
    }

    private function renderTeaserSliderBox(): string
    {
        $items = $this->app->templateTeaser()->listActiveTeasers(5);
        if ($items === []) {
            return '<p class="mnc-muted" style="margin:0;">Keine aktiven Teaser vorhanden.</p>';
        }
        $li = [];
        foreach ($items as $ts) {
            $url = (string)($ts['target_url'] ?: 'index.php?route=home');
            $li[] = '<li><a href="' . Security::escape($url) . '"><strong>' . Security::escape((string)$ts['title']) . '</strong></a>'
                . ((string)$ts['subtitle'] !== '' ? '<div class="mnc-muted" style="font-size:0.78rem;">' . Security::escape((string)$ts['subtitle']) . '</div>' : '')
                . '</li>';
        }
        return '<ul class="mnc-widget-list">' . implode('', $li) . '</ul>';
    }

    private function renderSocialLinks(): string
    {
        $links = $this->app->config()->get('social_links', []);
        if (!is_array($links) || $links === []) {
            return '';
        }
        $customLabels = $this->app->config()->get('social_labels', []);
        if (!is_array($customLabels)) {
            $customLabels = [];
        }

        $labels = [
            'discord' => 'Discord',
            'youtube' => 'YouTube',
            'instagram' => 'Instagram',
            'x' => 'X / Twitter',
            'facebook' => 'Facebook',
            'tiktok' => 'TikTok',
            'twitch' => 'Twitch',
            'github' => 'GitHub',
            'steam' => 'Steam',
        ];
        $btns = [];
        foreach ($links as $key => $url) {
            $safe = Security::sanitizeUrl((string)$url, false);
            if ($safe !== '') {
                $custom = trim((string)($customLabels[$key] ?? ''));
                $lbl = $custom !== '' ? $custom : ($labels[$key] ?? ucfirst((string)$key));
                $btns[] = '<a class="mnc-btn mnc-btn-sm" href="' . Security::escape($safe) . '" target="_blank" rel="noopener noreferrer">'
                    . Security::escape($lbl) . '</a>';
            }
        }
        return $btns !== [] ? '<div style="display:flex;flex-wrap:wrap;gap:0.4rem;">' . implode('', $btns) . '</div>' : '';
    }
}
