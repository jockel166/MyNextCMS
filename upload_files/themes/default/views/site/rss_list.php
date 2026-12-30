<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var string $rssPageTitle */
/** @var string $rssPageText */
/** @var list<array{key: string, title: string, description: string, limit: int, url: string, abs_url?: string, web_url?: string}> $activeFeeds */
/** @var list<array{key: string, label: string, url: string}> $socialItems */
/** @var callable $e */

$rssPageTitle = trim((string)($rssPageTitle ?? 'RSS-FEEDS')) ?: 'RSS-FEEDS';
$rssPageText = (string)($rssPageText ?? '');
$activeFeeds = is_array($activeFeeds ?? null) ? $activeFeeds : [];
$socialItems = is_array($socialItems ?? null) ? $socialItems : [];
$feedCount = count($activeFeeds);
?>
<div class="mnc-svc-wrap">
    <header class="mnc-svc-hero">
        <div class="mnc-svc-hero-main">
            <div class="mnc-svc-kicker">FEEDS &middot; AKTUELLES ABONNIEREN</div>
            <h1 class="mnc-svc-title"><?= $e($rssPageTitle) ?></h1>
        </div>
        <div class="mnc-svc-pills">
            <span class="mnc-svc-pill"><?= $feedCount ?> <?= $feedCount === 1 ? 'Feed' : 'Feeds' ?></span>
            <a href="index.php?route=sitemap" class="mnc-svc-pill">Sitemap</a>
        </div>
    </header>

    <div class="mnc-rss-intro">
        <?php if ($rssPageText !== ''): ?>
            <?= Bbcode::toHtml($rssPageText) ?>
        <?php else: ?>
            <p style="margin:0;">Übersicht der verfügbaren RSS-Feeds.</p>
        <?php endif; ?>
    </div>

    <?php if ($activeFeeds === []): ?>
        <section class="mnc-reg-shell">
            <div class="mnc-reg-body">
                <p class="mnc-muted" style="margin:0;">Derzeit sind keine RSS-Feeds aktiviert.</p>
            </div>
        </section>
    <?php else: ?>
        <div class="mnc-rss-grid">
            <?php foreach ($activeFeeds as $fd): ?>
                <?php $webHref = (string)($fd['web_url'] ?? 'index.php?route=home'); ?>
                <article class="mnc-rss-card">
                    <div class="mnc-rss-card-top">
                        <span class="mnc-rss-ico" aria-hidden="true"><?= Icons::svg('rss', 15) ?></span>
                        <h2 class="mnc-rss-card-title"><?= $e($fd['title']) ?></h2>
                    </div>
                    <div class="mnc-rss-card-actions">
                        <a class="mnc-rss-btn-web" href="<?= $e($webHref) ?>">Webseite ansehen</a>
                        <a class="mnc-rss-btn-sub" href="<?= $e($fd['url']) ?>" target="_blank" rel="noopener">RSS abonnieren</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($socialItems !== []): ?>
        <section class="mnc-sm-card mnc-rss-social-card">
            <header class="mnc-sm-head">Soziale Netzwerke</header>
            <div class="mnc-rss-social-body">
                <?php foreach ($socialItems as $si): ?>
                    <a class="mnc-rss-social-pill" href="<?= $e($si['url']) ?>" target="_blank" rel="noopener noreferrer">
                        <span class="mnc-rss-social-badge" aria-hidden="true">
                            <?php if (in_array($si['key'], ['x', 'twitter'], true)): ?>
                                &#x1D54F;
                            <?php else: ?>
                                <?= Icons::svg('globe', 12) ?>
                            <?php endif; ?>
                        </span>
                        <span><?= $e($si['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
