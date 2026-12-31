<?php
declare(strict_types=1);

use MyNextCMS\Core\Version;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var callable $e */

$curPage = max(1, (int)($_GET['page'] ?? 1));
$mode = (string)($frontpageMode ?? 'classic_grid');
?>
<?php if ($curPage === 1 && $mode !== 'static_page'): ?>
<section class="mnc-mod-hero">
    <div class="mnc-mod-hero-kicker">Open Source &middot; GNU GPL v3.0 &middot; PHP 8.5</div>
    <h1><?= $e($config->getString('site_name', 'MyNextCMS')) ?> <?= $e(Version::VERSION) ?> – Modernes Community- &amp; Portal-CMS</h1>
    <p class="mnc-mod-hero-lead">
        100 % eigenständige Clean-Room-Entwicklung ohne Composer, ohne Node.js und ohne externe CDNs.
        Entpacken, per FTP hochladen, in 5 Minuten installieren – mit 11 Farbdesigns, modernem Hell-/Dunkel-Theme und 25 entkoppelten 1-Klick-AddOns.
    </p>
    <div class="mnc-mod-hero-btns">
        <a class="mnc-mod-hbtn is-primary" href="index.php?route=downloads">
            <?= Icons::svg('download', 16) ?> Kostenlos herunterladen
        </a>
        <a class="mnc-mod-hbtn is-ghost" href="https://doku.mynextcms.com/" target="_blank" rel="noopener noreferrer">
            <?= Icons::svg('book', 16) ?> Dokumentation
        </a>
        <a class="mnc-mod-hbtn is-ghost" href="index.php?route=gallery">
            <?= Icons::svg('image', 16) ?> Screenshots
        </a>
        <?php if (isset($app) && $app->isDemoMode()): ?>
            <a class="mnc-mod-hbtn is-ghost" href="https://mynextcms.com/" target="_blank" rel="noopener noreferrer">
                <?= Icons::svg('globe', 16) ?> Projektseite
            </a>
        <?php else: ?>
            <a class="mnc-mod-hbtn is-ghost" href="https://demo.mynextcms.com/" target="_blank" rel="noopener noreferrer">
                <?= Icons::svg('globe', 16) ?> Live-Demo
            </a>
        <?php endif; ?>
        <a class="mnc-mod-hbtn is-ghost" href="https://github.com/jockel166/MyNextCMS" target="_blank" rel="noopener noreferrer">
            <?= Icons::svg('code', 16) ?> GitHub
        </a>
    </div>
    <div class="mnc-mod-feat-grid">
        <div class="mnc-mod-feat">
            <strong>PHP 8.5 Strict</strong>
            <span>100 % PDO Prepared Statements, Argon2id &amp; CSRF-Schutz</span>
        </div>
        <div class="mnc-mod-feat">
            <strong>Zero-Dependency</strong>
            <span>FTP-Ready, 0 externe CDNs &amp; vollständig DSGVO-konform</span>
        </div>
        <div class="mnc-mod-feat">
            <strong>11 Designs + Modern</strong>
            <span>Live-Design-Switcher, Hell/Dunkel &amp; ACP Style-Studio</span>
        </div>
        <div class="mnc-mod-feat">
            <strong>25 1-Klick-AddOns</strong>
            <span>Galerie, Forum-Extras, Kalender, Videothek &amp; Clan-Module</span>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require MNC_THEMES . '/default/views/home.php'; ?>
