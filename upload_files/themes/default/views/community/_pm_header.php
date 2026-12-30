<?php
declare(strict_types=1);

/** @var array<string, mixed>|null $user */
/** @var string $pmHeroTitle */
/** @var int|null $pmTotalBadge */
/** @var int $unreadCount */
/** @var callable $e */
$u = is_array($user ?? null) ? $user : (is_array($currentUser ?? null) ? $currentUser : ['id' => 0, 'username' => '']);
$uName = (string)($u['username'] ?? '');
$uId = (int)($u['id'] ?? 0);
$unreadPm = (int)($unreadCount ?? 0);
?>
<section class="mnc-uc-welcome has-tabs">
    <div>
        <div class="mnc-prof-eyebrow">KONTO &middot; <?= $e(mb_strtoupper($uName)) ?></div>
        <div class="mnc-uc-welcome-title"><?= $e($pmHeroTitle ?? 'PN Center') ?></div>
    </div>
    <div class="mnc-prof-hero-actions">
        <?php if (isset($pmTotalBadge)): ?>
            <span class="mnc-prof-hero-btn" style="cursor:default;"><?= (int)$pmTotalBadge ?> Nachrichten</span>
        <?php endif; ?>
        <?php if ($uId > 0): ?>
            <a class="mnc-prof-hero-btn" href="index.php?route=profile&amp;id=<?= $uId ?>">Mein Profil</a>
        <?php endif; ?>
        <form method="post" action="index.php?route=logout" style="margin:0;">
            <button type="submit" class="mnc-prof-hero-btn">Abmelden</button>
        </form>
    </div>
</section>

<nav class="mnc-uc-tabs is-attached" aria-label="Persönlicher Bereich">
    <a href="index.php?route=account&amp;tab=overview">Übersicht</a>
    <a href="index.php?route=account&amp;tab=profile">Profil</a>
    <a href="index.php?route=account&amp;tab=settings">Optionen</a>
    <a href="index.php?route=account&amp;tab=signature">Signatur</a>
    <a href="index.php?route=account&amp;tab=avatar">Avatar</a>
    <a href="index.php?route=account&amp;tab=photo">Foto</a>
    <a href="index.php?route=pm" class="is-active">PN Center <?php if ($unreadPm > 0): ?><span class="mnc-uc-badge"><?= $unreadPm ?></span><?php endif; ?></a>
    <a href="index.php?route=account&amp;tab=friends">Freunde</a>
    <a href="index.php?route=account&amp;tab=uploads">Bilder</a>
</nav>
