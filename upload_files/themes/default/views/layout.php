<?php
declare(strict_types=1);

use MyNextCMS\Core\Version;
use MyNextCMS\Models\Style;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\App $app */
/** @var \MyNextCMS\Core\Config $config */
/** @var \MyNextCMS\Core\Auth $auth */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var list<array{type: string, message: string}> $flashes */
/** @var string $activeRoute */
/** @var string $roleCssVariables */
/** @var list<array<string, mixed>> $topMenu */
/** @var list<array{id: int, title: string, key: string, html: string}> $leftWidgets */
/** @var list<array{id: int, title: string, key: string, html: string}> $rightWidgets */
/** @var string $content */
/** @var callable|null $renderSlot */
/** @var callable|null $renderHook */
/** @var callable $e */
/** @var callable $t */

$siteName = $config->getString('site_name', 'MyNextCMS');
$siteSlogan = $config->getString('site_slogan', 'Modernes Community- & Portal-CMS');
$preset = isset($app) ? $app->resolvedPreset() : Style::normalizePreset($config->getString('site_color_preset', 'petrol'));
$bannerPath = $config->getString('site_banner_path', '');
$logoPath = $config->getString('site_logo_path', '');
$bgPath = $config->getString('site_bg_path', '');
$defaultTitle = $config->getString('site_default_title', '') !== '' ? $config->getString('site_default_title') : $siteName;
$rawPageTitle = isset($pageTitle) ? trim((string)$pageTitle) : '';
$titleBase = ($rawPageTitle !== '' && mb_strtolower($rawPageTitle) !== mb_strtolower($siteName))
    ? ($rawPageTitle . ' – ' . $siteName)
    : $defaultTitle;
$title = $config->getString('site_title_prefix', '') . $titleBase . $config->getString('site_title_suffix', '');
$metaDesc = $config->getString('meta_description', $siteSlogan);
$metaKeywords = $config->getString('meta_keywords', '');
$metaAuthor = $config->getString('meta_author', '');
$metaAuthorEmail = $config->getString('meta_author_email', '');
$metaPublisher = $config->getString('meta_publisher', '');
$metaCopyright = $config->getString('meta_copyright', '');
$metaRobots = $config->getString('meta_robots', '');
$metaRobotsRevisit = $config->getString('meta_robots_revisit', '');
$metaFavicon = $config->getString('meta_favicon', '');
$ogImage = $config->getString('meta_og_image', '');
$metaCustomHead = trim($config->getString('meta_custom_head', ''));
$extraBodyClass = trim((string)preg_replace('/[^a-zA-Z0-9_\- ]/', '', $config->getString('site_bodyclass', '')));

$daysDe = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
$monthsDe = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
$germanDate = $daysDe[(int)date('w')] . ', ' . date('j.') . ' ' . $monthsDe[(int)date('n')] . ' ' . date('Y');

$bodyBgStyle = $bgPath !== ''
    ? ' style="background-image:url(\'' . $e($bgPath) . '\');background-attachment:fixed;background-size:cover;background-position:center top;"'
    : '';

$headerStyle = $bannerPath !== ''
    ? ' style="background-image:linear-gradient(120deg,rgba(10,48,51,0.82),rgba(10,48,51,0.58)),url(\'' . $e($bannerPath) . '\');background-size:cover;background-position:center;"'
    : '';

$hook = static fn(string $name): string => isset($renderHook) && is_callable($renderHook) ? (string)$renderHook($name) : '';

$renderMenuLevel = static function (array $nodes, int $level = 1) use (&$renderMenuLevel, $e): string {
    if ($nodes === []) {
        return '';
    }
    $cls = $level === 1 ? 'mnc-dropdown-bar' : 'mnc-submenu';
    $html = '<ul class="' . $cls . '">';
    foreach ($nodes as $node) {
        $children = is_array($node['children'] ?? null) ? $node['children'] : [];
        $hasSub = $children !== [];
        $target = !empty($node['open_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
        $arrow = $hasSub ? ($level === 1 ? ' <span class="mnc-nav-chev" aria-hidden="true">&#9662;</span>' : ' <span class="mnc-nav-chev" aria-hidden="true">&#9656;</span>') : '';
        $subAttr = $hasSub ? ' aria-haspopup="true" aria-expanded="false"' : '';
        $html .= '<li class="mnc-dropdown-item' . ($hasSub ? ' has-sub' : '') . '">'
            . '<a href="' . $e((string)$node['url']) . '"' . $target . $subAttr . '>'
            . $e((string)$node['title']) . $arrow . '</a>';
        if ($hasSub) {
            $html .= $renderMenuLevel($children, $level + 1);
        }
        $html .= '</li>';
    }
    return $html . '</ul>';
};

$hookBeforeHeader = $hook('before_header');
$hookAfterHeader = $hook('after_header');
$hookBeforePortal = $hook('before_portal');
$hookAfterFooter = $hook('after_footer');
?>
<!doctype html>
<html lang="de" data-preset="<?= $e($preset) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?></title>
    <?php if ($metaDesc !== ''): ?><meta name="description" content="<?= $e($metaDesc) ?>"><?php endif; ?>
    <?php if ($metaKeywords !== ''): ?><meta name="keywords" content="<?= $e($metaKeywords) ?>"><?php endif; ?>
    <?php if ($metaAuthor !== ''): ?><meta name="author" content="<?= $e($metaAuthor) ?>"><?php endif; ?>
    <?php if ($metaAuthorEmail !== ''): ?><meta name="author email" content="<?= $e($metaAuthorEmail) ?>"><?php endif; ?>
    <?php if ($metaPublisher !== ''): ?><meta name="publisher" content="<?= $e($metaPublisher) ?>"><?php endif; ?>
    <?php if ($metaCopyright !== ''): ?><meta name="copyright" content="<?= $e($metaCopyright) ?>"><?php endif; ?>
    <?php if ($metaRobots !== ''): ?><meta name="robots" content="<?= $e($metaRobots) ?>"><?php endif; ?>
    <?php if ($metaRobotsRevisit !== ''): ?><meta name="revisit-after" content="<?= $e($metaRobotsRevisit) ?>"><?php endif; ?>
    <?= \MyNextCMS\Services\Favicon::renderHeadTags($config, '') ?>
    <meta property="og:title" content="<?= $e($title) ?>">
    <?php if ($metaDesc !== ''): ?><meta property="og:description" content="<?= $e($metaDesc) ?>"><?php endif; ?>
    <?php if ($ogImage !== ''): ?>
        <meta property="og:image" content="<?= $e($ogImage) ?>">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="<?= $e($ogImage) ?>">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= $e($siteName) ?> RSS" href="index.php?route=rss">
    <link rel="stylesheet" href="assets/css/base.css?v=<?= (int)@filemtime(MNC_ROOT . '/assets/css/base.css') ?>">
    <link rel="stylesheet" href="themes/default/theme.css?v=<?= (int)@filemtime(MNC_ROOT . '/themes/default/theme.css') ?>">
    <style><?= $roleCssVariables ?><?= $activeStyleCss ?? '' ?></style>
    <?php if ($metaCustomHead !== ''): ?><?= $metaCustomHead . "\n" ?><?php endif; ?>
</head>
<body class="mnc-classic-body<?= $extraBodyClass !== '' ? ' ' . $e($extraBodyClass) : '' ?>"<?= $bodyBgStyle ?>>
<div class="mnc-classic-shell">

    <?php if ($hookBeforeHeader !== ''): ?>
        <div class="mnc-hook-zone" data-mnc-hook="before_header"><?= $hookBeforeHeader ?></div>
    <?php endif; ?>

    <?php $homeHref = trim($config->getString('frontpage_link_url', '')) !== '' ? trim($config->getString('frontpage_link_url')) : 'index.php?route=home'; ?>
    <header class="mnc-classic-header"<?= $headerStyle ?>>
        <a class="mnc-classic-brand" href="<?= $e($homeHref) ?>">
            <?php if ($logoPath !== ''): ?>
                <img src="<?= $e($logoPath) ?>" alt="<?= $e($siteName) ?>" class="mnc-classic-brand-logo">
            <?php endif; ?>
            <span>
                <span class="mnc-classic-title"><?= $e($siteName) ?></span>
                <span class="mnc-classic-slogan"><?= $e($siteSlogan) ?></span>
            </span>
        </a>
        <div class="mnc-classic-date">
            <?php if ($currentUser !== null): ?>
                <div class="mnc-classic-header-actions">
                    <a href="index.php?route=account" style="color:#ffffff;text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:0.25rem;">
                        <?= Icons::svg('user', 14) ?> Persönlicher Bereich (<?= $e($currentUser['username']) ?>)
                    </a>
                    <a href="index.php?route=pm" style="color:#ffffff;text-decoration:none;display:inline-flex;align-items:center;gap:0.25rem;">
                        <?= Icons::svg('mail', 14) ?> PN
                        <span data-mnc-pm-badge="<?= (int)($unreadPmCount ?? 0) ?>" class="mnc-pill mnc-pill-ok" style="<?= empty($unreadPmCount) ? 'display:none;' : '' ?>"><?= (int)($unreadPmCount ?? 0) ?></span>
                    </a>
                    <?php if ($auth->can('acp.access')): ?>
                        <a href="admin/index.php" target="_blank" rel="noopener" style="color:#fde68a;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:0.25rem;">
                            <?= Icons::svg('shield', 14) ?> ACP
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="mnc-classic-header-actions">
                    <a href="index.php?route=login" style="color:#ffffff;text-decoration:none;display:inline-flex;align-items:center;gap:0.25rem;"><?= Icons::svg('lock', 13) ?> Anmelden</a>
                    <a href="index.php?route=register" style="color:#bbf7d0;text-decoration:none;display:inline-flex;align-items:center;gap:0.25rem;"><?= Icons::svg('plus', 13) ?> Registrieren</a>
                </div>
            <?php endif; ?>
            <div class="mnc-classic-date-text"><?= $e($germanDate) ?></div>
        </div>
    </header>

    <?php if (!empty($headerBannerHtml)): ?>
        <?= $headerBannerHtml ?>
    <?php endif; ?>

    <?php if ($hookAfterHeader !== ''): ?>
        <div class="mnc-hook-zone" data-mnc-hook="after_header"><?= $hookAfterHeader ?></div>
    <?php endif; ?>

    <?php if (empty($hnavHideTop)): ?>
    <nav class="mnc-classic-topnav" aria-label="Hauptnavigation">
        <?php if (!empty($topWidgets)): ?>
            <ul class="mnc-dropdown-bar">
                <?php foreach ($topWidgets as $tw): ?>
                    <?php
                        $twUrl = (string)($tw['title_url'] ?? '');
                        $twNew = !empty($tw['title_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
                    ?>
                    <li class="mnc-dropdown-item">
                        <?php if ($tw['key'] === 'nav_link'): ?>
                            <a href="<?= $e($twUrl !== '' ? $twUrl : 'index.php?route=home') ?>"<?= $twNew ?>><?= $e((string)$tw['title']) ?></a>
                        <?php elseif ($twUrl !== ''): ?>
                            <a href="<?= $e($twUrl) ?>"<?= $twNew ?>><?= $e((string)$tw['title']) ?></a>
                        <?php else: ?>
                            <span style="padding:0.45rem 0.7rem;display:inline-flex;align-items:center;"><?= $tw['html'] ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php elseif (!empty($topMenu)): ?>
            <?= $renderMenuLevel($topMenu, 1) ?>
        <?php else: ?>
            <ul class="mnc-dropdown-bar">
                <li class="mnc-dropdown-item"><a href="index.php?route=home">Home</a></li>
                <li class="mnc-dropdown-item"><a href="index.php?route=news">News</a></li>
                <li class="mnc-dropdown-item"><a href="index.php?route=forum">Forum</a></li>
                <li class="mnc-dropdown-item"><a href="index.php?route=contact">Kontakt</a></li>
            </ul>
        <?php endif; ?>
    </nav>
    <?php endif; ?>

    <?php $headerExtra = isset($renderSlot) ? (string)$renderSlot('header_banner_extra') : ''; ?>
    <?php if ($headerExtra !== ''): ?>
        <div style="padding:0.45rem 0.9rem;background:var(--mnc-primary-soft);border-bottom:1px solid var(--mnc-border);font-size:0.86rem;">
            <?= $headerExtra ?>
        </div>
    <?php endif; ?>

    <?php if ($hookBeforePortal !== ''): ?>
        <div class="mnc-hook-zone" data-mnc-hook="before_portal"><?= $hookBeforePortal ?></div>
    <?php endif; ?>

    <?php
    $widgetIcon = static function (string $key): string {
        $map = [
            'nav_main' => 'compass',
            'nav_interactive' => 'message-square',
            'nav_contact' => 'mail',
            'login_box' => 'user',
            'newsflash' => 'rss',
            'design_switcher' => 'palette',
            'active_poll' => 'bar-chart',
            'who_is_online' => 'users',
            'last_users_online' => 'users',
            'upcoming_birthdays' => 'star',
            'portal_stats' => 'bar-chart',
            'latest_news' => 'rss',
            'latest_forum_posts' => 'message-square',
            'forum_categories_box' => 'folder',
            'latest_downloads' => 'download',
            'top_downloads' => 'download',
            'top_articles' => 'book',
            'random_article' => 'star',
            'latest_links' => 'globe',
            'top_links' => 'globe',
            'search_box' => 'search',
            'shoutbox' => 'bell',
            'upcoming_events' => 'calendar',
            'mini_calendar' => 'calendar',
            'headline_ticker' => 'rss',
            'suggest_box' => 'heart',
            'social_links' => 'globe',
            'banner_box' => 'image',
        ];
        return Icons::svg($map[$key] ?? 'layers', 13);
    };
    $renderSideBlock = static function (array $w) use ($widgetIcon, $e): string {
        $showTitle = !isset($w['show_title']) || !empty($w['show_title']);
        $titleUrl = (string)($w['title_url'] ?? '');
        $newTab = !empty($w['title_new_tab']);
        $collapsible = (string)($w['collapsible'] ?? 'always');

        $titleInner = $widgetIcon((string)$w['key']) . ' ' . $e((string)$w['title']);
        if ($titleUrl !== '') {
            $targetAttr = $newTab ? ' target="_blank" rel="noopener"' : '';
            $titleInner = '<a href="' . $e($titleUrl) . '"' . $targetAttr . ' style="color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:0.38rem;">' . $titleInner . '</a>';
        }

        if ($showTitle && ($collapsible === 'open' || $collapsible === 'closed')) {
            $openAttr = $collapsible === 'open' ? ' open' : '';
            return '<section class="mnc-side-block"><details' . $openAttr . '>'
                . '<summary style="cursor:pointer;list-style:none;"><h3 style="display:flex;align-items:center;gap:0.38rem;margin:0;">' . $titleInner . '</h3></summary>'
                . '<div>' . $w['html'] . '</div>'
                . '</details></section>';
        }

        $out = '<section class="mnc-side-block">';
        if ($showTitle) {
            $out .= '<h3 style="display:flex;align-items:center;gap:0.38rem;">' . $titleInner . '</h3>';
        }
        $out .= '<div>' . $w['html'] . '</div></section>';
        return $out;
    };

    $showLeftCol = empty($hnavHideLeft);
    $showRightCol = empty($hnavHideRight);
    $gridColsStyle = '';
    if (!$showLeftCol && !$showRightCol) {
        $gridColsStyle = ' style="grid-template-columns:minmax(0,1fr);"';
    } elseif (!$showLeftCol) {
        $gridColsStyle = ' style="grid-template-columns:minmax(0,1fr) 220px;"';
    } elseif (!$showRightCol) {
        $gridColsStyle = ' style="grid-template-columns:220px minmax(0,1fr);"';
    }
    ?>
    <div class="mnc-classic-grid"<?= $gridColsStyle ?>>
        <?php if ($showLeftCol): ?>
            <aside class="mnc-classic-col-left" aria-label="Linke Seitenboxen">
                <?php foreach ($leftWidgets as $w): ?>
                    <?= $renderSideBlock($w) ?>
                <?php endforeach; ?>
            </aside>
        <?php endif; ?>

        <main class="mnc-classic-col-main">
            <?php foreach ($flashes as $flash): ?>
                <?php $cls = in_array($flash['type'], ['success', 'danger', 'warning'], true) ? $flash['type'] : 'success'; ?>
                <div class="mnc-alert mnc-alert-<?= $e($cls) ?>"><?= $e($flash['message']) ?></div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>

        <?php if ($showRightCol): ?>
            <aside class="mnc-classic-col-right" aria-label="Rechte Seitenboxen">
                <?php foreach ($rightWidgets as $w): ?>
                    <?= $renderSideBlock($w) ?>
                <?php endforeach; ?>
            </aside>
        <?php endif; ?>
    </div>

    <footer class="mnc-classic-footer">
        <?php $footerExtra = isset($renderSlot) ? (string)$renderSlot('footer_extra') : ''; ?>
        <?php if ($footerExtra !== ''): ?>
            <div style="padding:0.5rem 0.8rem;border-bottom:1px solid rgba(255,255,255,0.12);margin-bottom:0.42rem;">
                <?= $footerExtra ?>
            </div>
        <?php endif; ?>
        <?php if (empty($hnavHideBottom)): ?>
        <div class="mnc-classic-footer-meta">
            <span style="display:flex;flex-wrap:wrap;gap:0.85rem;align-items:center;">
                <?php if (!empty($bottomWidgets)): ?>
                    <?php foreach ($bottomWidgets as $bw): ?>
                        <?php
                            $bwUrl = trim((string)($bw['title_url'] ?? ''));
                            if ($bwUrl === 'index.php?route=rss' || $bwUrl === '/rss') {
                                $bwUrl = 'index.php?route=rss&view=list';
                            }
                            $bwNew = !empty($bw['title_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
                            $isRss = str_contains($bwUrl, 'route=rss');
                        ?>
                        <?php if ($bw['key'] === 'nav_link' || $bwUrl !== ''): ?>
                            <a href="<?= $e($bwUrl !== '' ? $bwUrl : 'index.php?route=home') ?>"<?= $bwNew ?>><?= $isRss ? Icons::svg('rss', 12) . ' ' : '' ?><?= $e((string)$bw['title']) ?></a>
                        <?php else: ?>
                            <span><?= $bw['html'] ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <a href="index.php?route=imprint">Impressum</a>
                    <a href="index.php?route=privacy">Datenschutz</a>
                    <a href="index.php?route=rules">Regeln</a>
                    <a href="index.php?route=sitemap">Sitemap</a>
                    <a href="index.php?route=search">Suche</a>
                    <a href="index.php?route=rss&amp;view=list"><?= Icons::svg('rss', 12) ?> RSS</a>
                <?php endif; ?>
                <?php if ($auth->can('acp.access')): ?>
                    <a href="admin/index.php" target="_blank" rel="noopener" style="color:#fde68a;font-weight:700;">Administration</a>
                <?php endif; ?>
            </span>
            <span>Seite in <?= number_format(isset($app) ? $app->elapsedSeconds() : 0.005, 5, '.', '') ?> Sekunden generiert</span>
        </div>
        <?php endif; ?>
        <div class="mnc-classic-footer-center">
            &copy; <?= date('Y') ?> <?= $e($siteName) ?> &middot; Diese Website wurde mit <strong><?= $e(Version::NAME) ?> <?= $e(Version::VERSION) ?></strong> erstellt
        </div>
    </footer>

    <?php if ($hookAfterFooter !== ''): ?>
        <div class="mnc-hook-zone" data-mnc-hook="after_footer"><?= $hookAfterFooter ?></div>
    <?php endif; ?>

</div>
<script src="assets/js/app.js?v=<?= (int)@filemtime(MNC_ROOT . '/assets/js/app.js') ?>"></script>
<script>window.MNC_SMILIES = <?= isset($app) ? $app->editorSmiliesJson() : 'null' ?>; window.MNC_EDITOR_BUTTONS = <?= isset($app) ? $app->editorButtonsJson() : '[]' ?>;</script>
<script src="assets/js/editor.js?v=<?= (int)@filemtime(MNC_ROOT . '/assets/js/editor.js') ?>"></script>
</body>
</html>
