<?php
declare(strict_types=1);

use MyNextCMS\Core\Version;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var list<array{key: string, label: string, icon: string, items: list<array{route: string, label: string, icon: string, permission: ?string}>}> $navGroups */
/** @var string $activeRoute */
/** @var list<array{type: string, message: string}> $flashes */
/** @var string $roleCssVariables */
/** @var string $content */
/** @var callable $e */

$siteName = $config->getString('site_name', 'MyNextCMS');
$pageTitleStr = isset($pageTitle) && (string)$pageTitle !== '' ? (string)$pageTitle : 'Administration';
$title = $pageTitleStr . ' – ACP – ' . $siteName;
$daysDe = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
$monthsDe = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
$acpGermanDateTime = $daysDe[(int)date('w')] . ', ' . date('j.') . ' ' . $monthsDe[(int)date('n')] . ' ' . date('Y') . ' – ' . date('H:i');
$acpUnreadPm = (int)($unreadPmCount ?? 0);
?>
<!doctype html>
<html lang="de" data-acp-preset="<?= $e((string)($acpPreset ?? 'green')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?></title>
    <?= \MyNextCMS\Services\Favicon::renderHeadTags($config, '../') ?>
    <link rel="stylesheet" href="../assets/css/base.css?v=<?= (int)@filemtime(MNC_ROOT . '/assets/css/base.css') ?>">
    <link rel="stylesheet" href="../assets/css/acp.css?v=<?= (int)@filemtime(MNC_ROOT . '/assets/css/acp.css') ?>">
    <style><?= $roleCssVariables ?></style>
</head>
<body class="mnc-acp-body">
<?= $demoBarHtml ?? '' ?>
<header class="mnc-acp-topbar">
    <div class="mnc-acp-topbar-left">
        <button type="button" id="mncAcpMenuToggle" class="mnc-acp-menu-toggle" aria-expanded="false" aria-controls="mncAcpSidebar">
            <?= Icons::svg('layers', 13) ?> Menü
        </button>
        <a class="mnc-acp-brand" href="index.php?route=dashboard">
            <span class="mnc-acp-brand-dot"><?= Icons::svg('shield', 14) ?></span>
            <span>
                <?= $e($siteName) ?>
                <span class="mnc-acp-brand-sub">Administration</span>
            </span>
        </a>
        <span class="mnc-acp-topbar-crumb"><?= $e($pageTitleStr) ?></span>
    </div>
    <div class="mnc-acp-topbar-right">
        <div class="mnc-acp-topbar-row">
            <?php if ($currentUser !== null): ?>
                <span class="mnc-acp-top-label">Angemeldet als:</span>
                <span class="mnc-acp-user-pill">
                    <?= Icons::svg('user', 12) ?>
                    <?= $statusColors->renderUsername(
                        (string)$currentUser['username'],
                        (string)$currentUser['role_slug'],
                        'body',
                        '../index.php?route=account',
                        !empty($currentUser['is_main_admin'])
                    ) ?>
                </span>
            <?php endif; ?>
            <form method="post" action="../index.php?route=logout" class="mnc-nav-inline-form">
                <button type="submit" class="mnc-acp-top-link"><?= Icons::svg('log-out', 12) ?> Abmelden</button>
            </form>
            <a class="mnc-acp-top-link" href="../index.php?route=pm" target="_blank" rel="noopener">
                <?= Icons::svg('mail', 12) ?> Private Nachrichten<?php if ($acpUnreadPm > 0): ?> <span class="mnc-pill mnc-pill-ok" style="font-size:10px;padding:0 4px;"><?= $acpUnreadPm ?></span><?php endif; ?>
            </a>
            <a class="mnc-acp-top-link" href="../index.php" target="_blank" rel="noopener"><?= Icons::svg('globe', 12) ?> Webseite</a>
        </div>
        <div class="mnc-acp-topbar-meta">
            <span><?= $e($acpGermanDateTime) ?></span>
            <span>&middot;</span>
            <span><?= $e(Version::NAME . ' ' . Version::VERSION) ?> (PHP <?= $e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> Edition)</span>
        </div>
    </div>
</header>

<div class="mnc-acp-shell">
    <aside id="mncAcpSidebar" class="mnc-acp-sidebar" aria-label="ACP-Navigation">
        <div class="mnc-acp-side-tools">
            <input type="search" id="mncAcpNavFilter" class="mnc-acp-filter" placeholder="Menü filtern…" aria-label="ACP-Menü filtern">
            <button type="button" id="mncAcpToggleAll" class="mnc-acp-toggle-all" title="Alle Gruppen öffnen/schließen">&#43;/&#8722;</button>
        </div>

        <a href="index.php?route=dashboard" class="mnc-acp-dash-link <?= $activeRoute === 'dashboard' ? 'is-active' : '' ?>">
            <span class="mnc-acp-chevron"><svg viewBox="0 0 10 10" width="9" height="9" aria-hidden="true"><polygon points="2,1 9,5 2,9" fill="currentColor"/></svg></span>
            <?= Icons::svg('home', 15) ?> ACP Übersicht
        </a>

        <?php
        $subS = isset($request) ? $request->getString('s') : '';
        $subTab = isset($request) ? $request->getString('tab') : '';
        $activeFullRoute = $activeRoute
            . ($subS !== '' ? '&s=' . $subS : '')
            . ($subTab !== '' ? '&tab=' . $subTab : '');
        $effectiveActive = $activeRoute === 'systeminfo' ? 'sysinfo' : $activeRoute;
        ?>
        <?php foreach ($navGroups as $group): ?>
            <?php if ($group['key'] === 'home') { continue; } ?>
            <?php
            $hasActive = false;
            $exactInGroup = false;
            foreach ($group['items'] as $it) {
                $itRoute = (string)$it['route'];
                $itBase = strtok($itRoute, '&') ?: $itRoute;
                if ($activeFullRoute === $itRoute || ($subS === '' && $subTab === '' && $effectiveActive === $itRoute)) {
                    $hasActive = true;
                    $exactInGroup = true;
                    break;
                }
                if ($itBase === $effectiveActive && !str_contains($itRoute, '&')) {
                    $hasActive = true;
                }
            }
            ?>
            <div class="mnc-acp-group<?= $hasActive ? '' : ' is-collapsed' ?>" data-group="<?= $e($group['key']) ?>">
                <button type="button" class="mnc-acp-group-toggle">
                    <span class="mnc-acp-chevron"><svg viewBox="0 0 10 10" width="9" height="9" aria-hidden="true"><polygon points="2,1 9,5 2,9" fill="currentColor"/></svg></span>
                    <span class="mnc-acp-group-title">
                        <?= Icons::svg($group['icon'], 15) ?> <?= $e($group['label']) ?>
                    </span>
                </button>
                <ul class="mnc-acp-group-list">
                    <?php foreach ($group['items'] as $item): ?>
                        <?php
                        $itemRoute = (string)$item['route'];
                        $itemBase = strtok($itemRoute, '&') ?: $itemRoute;
                        $itemActive = ($activeFullRoute === $itemRoute)
                            || ($subS === '' && $subTab === '' && $effectiveActive === $itemRoute)
                            || (!$exactInGroup && $itemBase === $effectiveActive && !str_contains($itemRoute, '&'));
                        ?>
                        <li>
                            <a href="index.php?route=<?= $e($item['route']) ?>" class="<?= $itemActive ? 'is-active' : '' ?>">
                                <?= Icons::svg($item['icon'], 14) ?> <?= $e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>

        <div class="mnc-acp-side-foot">
            <?= $e(Version::NAME . ' ' . Version::VERSION) ?> &middot; PHP <?= $e(PHP_VERSION) ?>
        </div>
    </aside>

    <main class="mnc-acp-main">
        <?php foreach ($flashes as $flash): ?>
            <?php $cls = in_array($flash['type'], ['success', 'danger', 'warning'], true) ? $flash['type'] : 'success'; ?>
            <div class="mnc-alert mnc-alert-<?= $e($cls) ?>"><?= $e($flash['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>
</div>

<script src="../assets/js/acp.js?v=<?= (int)@filemtime(MNC_ROOT . '/assets/js/acp.js') ?>"></script>
<script>window.MNC_SMILIES = <?= isset($app) ? $app->editorSmiliesJson() : 'null' ?>; window.MNC_EDITOR_BUTTONS = <?= isset($app) ? $app->editorButtonsJson() : '[]' ?>;</script>
<script src="../assets/js/editor.js?v=<?= (int)@filemtime(MNC_ROOT . '/assets/js/editor.js') ?>"></script>
</body>
</html>
