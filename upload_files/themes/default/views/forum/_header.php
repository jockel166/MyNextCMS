<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $heroKicker */
/** @var string $heroTitle */
/** @var string $heroActiveTab */
/** @var array{topics: int, posts: int, members: int, newest_member: array<string, mixed>|null} $stats */
/** @var int $boardsCount */
/** @var bool $hasAnyUnread */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Core\Auth $auth */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$canAcp = isset($auth) && $auth->can('acp.access');
$activeTab = $heroActiveTab ?? 'index';
$totalBoards = (int)($boardsCount ?? 0);
?>
<!-- 1. Smaragd-Forum-Hero -->
<section class="mnc-f3-hero">
    <div style="display:flex;align-items:center;gap:10px;">
        <?php if (!empty($heroImage)): ?>
            <img src="<?= $e((string)$heroImage) ?>" alt="<?= $e($heroTitle ?? 'Forum') ?>" class="mnc-f3-board-img" style="width:40px;height:40px;background:#ffffff;">
        <?php endif; ?>
        <div>
            <div class="mnc-f3-kicker"><?= $e($heroKicker ?? 'Community-Forum') ?></div>
            <h1><?= $e($heroTitle ?? 'Forenübersicht') ?></h1>
        </div>
    </div>
    <div class="mnc-f3-hero-pills">
        <span class="mnc-f3-hpill is-stat"><?= (int)$stats['topics'] ?> Themen &middot; <?= (int)$stats['posts'] ?> Beiträge</span>
        <a class="mnc-f3-hpill <?= $activeTab === 'index' ? 'is-active' : '' ?>" href="index.php?route=forum">Übersicht</a>
        <a class="mnc-f3-hpill <?= $activeTab === 'latest' ? 'is-active' : '' ?>" href="index.php?route=forum-search&amp;mode=latest">Neueste</a>
        <a class="mnc-f3-hpill <?= $activeTab === 'top' || $activeTab === 'stats' ? 'is-active' : '' ?>" href="index.php?route=forum-stats">Statistik</a>
        <a class="mnc-f3-hpill <?= $activeTab === 'search' ? 'is-active' : '' ?>" href="index.php?route=forum-search">Suche</a>
    </div>
</section>

<!-- 2. Quick-Nav-Pill-Leiste -->
<nav class="mnc-f3-toolbar" aria-label="Foren-Schnellnavigation">
    <a class="mnc-f3-qpill" href="index.php?route=home"><?= Icons::svg('home', 13) ?> Start</a>
    <?php if (!empty($currentUser)): ?>
        <form method="post" action="index.php?route=logout" class="mnc-nav-inline-form">
            <button type="submit" class="mnc-f3-qpill"><?= Icons::svg('log-out', 13) ?> Logout</button>
        </form>
        <a class="mnc-f3-qpill" href="index.php?route=account"><?= Icons::svg('user', 13) ?> Profil</a>
    <?php else: ?>
        <a class="mnc-f3-qpill" href="index.php?route=login"><?= Icons::svg('lock', 13) ?> Anmelden</a>
    <?php endif; ?>
    <a class="mnc-f3-qpill" href="index.php?route=members"><?= Icons::svg('users', 13) ?> Mitglieder</a>
    <a class="mnc-f3-qpill" href="index.php?route=team"><?= Icons::svg('shield', 13) ?> Team</a>
    <?php if (!empty($currentUser)): ?>
        <a class="mnc-f3-qpill" href="index.php?route=forum-favorites"><?= Icons::svg('star', 13) ?> Favoriten</a>
    <?php endif; ?>
    <?php if ($canAcp): ?>
        <a class="mnc-f3-qpill is-admin" href="admin/index.php" target="_blank" rel="noopener"><?= Icons::svg('settings', 13) ?> Admin</a>
    <?php endif; ?>
    <a class="mnc-f3-qpill" href="index.php?route=forum-search"><?= Icons::svg('search', 13) ?> Suche</a>
</nav>

<!-- 3. Status- & Meta-Zeile -->
<div class="mnc-f3-statusrow">
    <div>
        <div><?= (int)$stats['posts'] ?> Beiträge &amp; <?= (int)$stats['topics'] ?> Themen<?= $totalBoards > 0 ? ' in ' . $totalBoards . ' Foren' : '' ?></div>
        <div>
            <?php if (!empty($currentUser)): ?>
                <?= !empty($hasAnyUnread)
                    ? 'Es gibt neue Beiträge seit Ihrem letzten Besuch.'
                    : 'Keine neuen Beiträge, seit Ihrem letzten Besuch am ' . $e(date('d.m.Y - H:i', (int)($onlineSince ?? time()))) . '.' ?>
            <?php else: ?>
                Melde dich an, um neue Themen zu erstellen und ungelesene Beiträge zu verfolgen.
            <?php endif; ?>
        </div>
        <div class="mnc-f3-status-links">
            <a href="index.php?route=forum-search&amp;mode=latest">Neueste Themen</a>
            <span class="mnc-muted">&middot;</span>
            <a href="index.php?route=forum-stats">Forum-Statistik</a>
            <?php if (!empty($forumThanksActive)): ?>
                <span class="mnc-muted">&middot;</span>
                <a href="index.php?route=forum-thanks-toplist">Bedankomat-Topliste</a>
            <?php endif; ?>
            <?php if (!empty($currentUser) && !empty($hasAnyUnread)): ?>
                <span class="mnc-muted">&middot;</span>
                <form method="post" action="index.php?route=forum-mark-read" class="mnc-nav-inline-form">
                    <button type="submit" class="mnc-f3-linkbtn">&check; Alle als gelesen markieren</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <div style="text-align:right;">
        <?php if (!empty($currentUser)): ?>
            <div>
                Angemeldet als:
                <?= $statusColors->renderUsername(
                    (string)$currentUser['username'],
                    (string)($currentUser['role_slug'] ?: 'user'),
                    'body',
                    'index.php?route=profile&id=' . (int)$currentUser['id'],
                    !empty($currentUser['is_main_admin'])
                ) ?>
            </div>
            <div>Online seit: <?= $e(date('H:i', (int)($onlineSince ?? time()))) ?></div>
        <?php else: ?>
            <div><a href="index.php?route=login">Anmelden</a> &middot; <a href="index.php?route=register">Registrieren</a></div>
            <div><?= $e(date('d.m.Y – H:i')) ?></div>
        <?php endif; ?>
    </div>
</div>
