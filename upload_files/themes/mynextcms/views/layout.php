<?php
declare(strict_types=1);

use MyNextCMS\Core\Security;
use MyNextCMS\Core\Version;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\App|null $app */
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
/** @var list<array{id: int, title: string, key: string, html: string}> $bottomWidgets */
/** @var string $content */
/** @var callable $e */
/** @var callable $t */

$siteName = $config->getString('site_name', 'MyNextCMS');
$siteSlogan = $config->getString('site_slogan', 'Eigenständiges PHP-8.5-Community- & Portal-CMS');
$mode = isset($app)
    ? $app->resolvedMngMode()
    : ($config->getString('mng_theme_mode', 'dark') === 'light' ? 'light' : 'dark');
$nextMode = $mode === 'dark' ? 'light' : 'dark';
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
$ogImage = $config->getString('meta_og_image', '');
$metaCustomHead = trim($config->getString('meta_custom_head', ''));
$extraBodyClass = trim((string)preg_replace('/[^a-zA-Z0-9_\- ]/', '', $config->getString('site_bodyclass', '')));

$hnav = strtolower(trim((string)($_GET['hnav'] ?? '')));
$hideTop = in_array($hnav, ['t', 'top', 'all'], true);
$hideLeft = in_array($hnav, ['l', 'left', 'lr', 'all'], true);
$hideRight = in_array($hnav, ['r', 'right', 'lr', 'all'], true);

$hasLeft = !$hideLeft && !empty($leftWidgets);
$hasRight = !$hideRight && !empty($rightWidgets);
$gridCls = 'mnc-mod-grid';
if (!$hasLeft && !$hasRight) {
    $gridCls .= ' no-sides';
} elseif (!$hasLeft) {
    $gridCls .= ' no-left';
} elseif (!$hasRight) {
    $gridCls .= ' no-right';
}

$homeHref = trim($config->getString('frontpage_link_url', '')) !== '' ? trim($config->getString('frontpage_link_url')) : 'index.php?route=home';
$returnTo = 'index.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . (string)$_SERVER['QUERY_STRING'] : '');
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

$renderWidgetBox = static function (array $w) use ($e): string {
    $showTitle = !array_key_exists('show_title', $w) || !empty($w['show_title']);
    $tUrl = trim((string)($w['title_url'] ?? ''));
    $tTarget = !empty($w['title_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
    $titleInner = $tUrl !== ''
        ? '<a href="' . $e($tUrl) . '"' . $tTarget . ' style="color:inherit;text-decoration:none;">' . $e($w['title']) . '</a>'
        : $e($w['title']);
    $collapsible = (string)($w['collapsible'] ?? 'none');
    $html = '<section class="mnc-widget-box mnc-mod-widget">';
    if ($collapsible === 'open' || $collapsible === 'closed') {
        $html .= '<details' . ($collapsible === 'open' ? ' open' : '') . '>'
            . '<summary class="mnc-mod-widget-head" style="cursor:pointer;">' . $titleInner . '</summary>'
            . '<div class="mnc-mod-widget-body">' . $w['html'] . '</div>'
            . '</details>';
    } else {
        if ($showTitle) {
            $html .= '<h3 class="mnc-mod-widget-head">' . $titleInner . '</h3>';
        }
        $html .= '<div class="mnc-mod-widget-body">' . $w['html'] . '</div>';
    }
    return $html . '</section>';
};
?>
<!doctype html>
<html lang="de" data-mode="<?= $e($mode) ?>">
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
    <link rel="stylesheet" href="themes/mynextcms/theme.css?v=<?= (int)@filemtime(MNC_ROOT . '/themes/mynextcms/theme.css') ?>">
    <style><?= $roleCssVariables ?><?= $activeStyleCss ?? '' ?></style>
    <?php if ($metaCustomHead !== ''): ?><?= $metaCustomHead . "\n" ?><?php endif; ?>
</head>
<body class="mnc-mod-body<?= $extraBodyClass !== '' ? ' ' . $e($extraBodyClass) : '' ?>">
<a id="top"></a>

<?= $hook('before_header') ?>

<?php if (!$hideTop): ?>
<header class="mnc-mod-header">
    <div class="mnc-mod-header-inner">
        <a class="mnc-mod-brand" href="<?= $e($homeHref) ?>">
            <span class="mnc-mod-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32" width="22" height="22" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5 24V8l6.2 8.8L16 10l4.8 6.8L27 8v16" stroke="#ffffff" stroke-width="2.9" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="16" cy="24" r="2.2" fill="#99f6e4"/>
                </svg>
            </span>
            <span class="mnc-mod-brand-txt">
                <span class="mnc-mod-brand-title">
                    <?= $e($siteName) ?>
                    <span class="mnc-mod-ver-badge">v<?= $e(Version::VERSION) ?></span>
                </span>
                <span class="mnc-mod-brand-sub"><?= $e($siteSlogan) ?></span>
            </span>
        </a>

        <nav class="mnc-mod-nav" id="mncModNav" aria-label="Hauptnavigation">
            <?= $renderMenuLevel($topMenu, 1) ?>
        </nav>

        <div class="mnc-mod-actions">
            <button type="button" class="mnc-mod-icon-btn mnc-mod-nav-toggle" id="mncModHeaderNavBtn" aria-expanded="false" aria-controls="mncModNav">
                &#9776; <span>Menü</span>
            </button>
            <?php if ($config->getBool('member_allow_design_switch', true)): ?>
                <form method="post" action="index.php?route=switch-theme" class="mnc-mod-mode-form">
                    <input type="hidden" name="<?= $e(Security::CSRF_FIELD) ?>" value="<?= $e(Security::csrfToken()) ?>">
                    <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">
                    <input type="hidden" name="theme_choice" value="mynextcms:<?= $e($nextMode) ?>">
                    <button type="submit" class="mnc-mod-icon-btn" title="<?= $mode === 'dark' ? 'Zum hellen Modus wechseln' : 'Zum dunklen Modus wechseln' ?>">
                        <?= $mode === 'dark' ? '&#9728;' : '&#9790;' ?>
                        <span class="mnc-mod-hide-xs"><?= $mode === 'dark' ? 'Hell' : 'Dunkel' ?></span>
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
                <a class="mnc-mod-icon-btn" href="index.php?route=account" title="Persönlicher Bereich">
                    <?= Icons::svg('user', 14) ?>
                    <span class="mnc-mod-hide-xs"><?= $e($currentUser['username']) ?></span>
                </a>
                <a class="mnc-mod-icon-btn" href="index.php?route=pm" title="Private Nachrichten">
                    <?= Icons::svg('mail', 14) ?>
                    <?php if (!empty($unreadPmCount)): ?>
                        <span class="mnc-pill mnc-pill-ok" style="padding:0 5px;font-size:0.7rem;"><?= (int)$unreadPmCount ?></span>
                    <?php endif; ?>
                </a>
                <?php if ($auth->can('acp.access')): ?>
                    <a class="mnc-mod-icon-btn is-acp" href="admin/index.php" target="_blank" rel="noopener">
                        <?= Icons::svg('shield', 14) ?> ACP
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a class="mnc-mod-icon-btn" href="index.php?route=login"><?= Icons::svg('lock', 13) ?> Login</a>
                <?php if ($config->getBool('registration_enabled', true)): ?>
                    <a class="mnc-mod-icon-btn is-cta mnc-mod-hide-xs" href="index.php?route=register"><?= Icons::svg('plus', 13) ?> Registrieren</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="mnc-mod-mobbar">
    <button type="button" class="mnc-mod-mobbtn" id="mncModMobNavBtn">&#9776; Menü</button>
    <?php if ($hasLeft || $hasRight): ?>
        <button type="button" class="mnc-mod-mobbtn" id="mncModMobBoxBtn">&#9783; Seitenboxen</button>
    <?php endif; ?>
</div>
<?php endif; ?>

<?= $hook('after_header') ?>

<div class="mnc-mod-shell">
    <?= $hook('before_portal') ?>

    <?php if (!empty($flashes)): ?>
        <div style="margin-bottom:14px;">
            <?php foreach ($flashes as $fl): ?>
                <div class="mnc-alert mnc-alert-<?= $e((string)$fl['type']) ?>"><?= $e((string)$fl['message']) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="<?= $gridCls ?>" id="mncModGrid">
        <?php if ($hasLeft): ?>
            <aside class="mnc-mod-col-left mnc-col-left">
                <?php foreach ($leftWidgets as $w): ?>
                    <?= $renderWidgetBox($w) ?>
                <?php endforeach; ?>
            </aside>
        <?php endif; ?>

        <main class="mnc-mod-col-main mnc-col-main">
            <?= $content ?>
        </main>

        <?php if ($hasRight): ?>
            <aside class="mnc-mod-col-right mnc-col-right">
                <?php foreach ($rightWidgets as $w): ?>
                    <?= $renderWidgetBox($w) ?>
                <?php endforeach; ?>
            </aside>
        <?php endif; ?>
    </div>

    <?php if (!empty($bottomWidgets)): ?>
        <div style="margin-top:16px;display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($bottomWidgets as $bw): ?>
                <?= $renderWidgetBox($bw) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<footer class="mnc-mod-footer">
    <div class="mnc-mod-footer-inner">
        <div>
            <strong><?= $e($siteName) ?></strong> &middot; Powered by MyNextCMS <?= $e(Version::VERSION) ?> (GNU GPL v3.0 · PHP 8.5)
        </div>
        <div class="mnc-mod-footer-links">
            <a href="index.php?route=downloads">Downloads</a>
            <a href="https://doku.mynextcms.com/" target="_blank" rel="noopener noreferrer">Dokumentation</a>
            <a href="index.php?route=forum">Forum</a>
            <a href="index.php?route=faq">FAQ</a>
            <a href="https://github.com/jockel166/MyNextCMS" target="_blank" rel="noopener noreferrer">GitHub</a>
            <a href="index.php?route=imprint">Impressum</a>
            <a href="index.php?route=privacy">Datenschutz</a>
            <a href="index.php?route=sitemap">Sitemap</a>
            <a href="index.php?route=rss-feeds">RSS</a>
        </div>
    </div>
</footer>

<?= $hook('after_footer') ?>

<script src="assets/js/app.js?v=<?= (int)@filemtime(MNC_ROOT . '/assets/js/app.js') ?>"></script>
<script>
(function(){
    var navBtn = document.getElementById('mncModMobNavBtn');
    var hdrNavBtn = document.getElementById('mncModHeaderNavBtn');
    var navEl = document.getElementById('mncModNav');
    function setNavOpen(open) {
        if (!navEl) { return; }
        navEl.classList.toggle('is-open', open);
        if (navBtn) {
            navBtn.classList.toggle('is-active', open);
            navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (hdrNavBtn) {
            hdrNavBtn.classList.toggle('is-active', open);
            hdrNavBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }
    if (navBtn && navEl) {
        navBtn.addEventListener('click', function(){
            setNavOpen(!navEl.classList.contains('is-open'));
        });
    }
    if (hdrNavBtn && navEl) {
        hdrNavBtn.addEventListener('click', function(){
            setNavOpen(!navEl.classList.contains('is-open'));
        });
    }
    var boxBtn = document.getElementById('mncModMobBoxBtn');
    var gridEl = document.getElementById('mncModGrid');
    if (boxBtn && gridEl) {
        boxBtn.addEventListener('click', function(){
            var open = gridEl.classList.toggle('is-boxes-open');
            boxBtn.classList.toggle('is-active', open);
            boxBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    document.addEventListener('keydown', function(ev){
        if (ev.key === 'Escape') {
            setNavOpen(false);
        }
    });
})();
</script>
</body>
</html>
