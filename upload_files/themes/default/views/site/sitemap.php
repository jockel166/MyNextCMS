<?php
declare(strict_types=1);

/** @var list<array{label: string, url: string}> $generalLinks */
/** @var list<array{label: string, url: string}> $communityLinks */
/** @var list<array<string, mixed>> $articleTree */
/** @var list<array<string, mixed>> $newsTree */
/** @var list<array<string, mixed>> $linkTree */
/** @var list<array<string, mixed>> $downloadTree */
/** @var array{article: int, news: int, link: int, download: int} $totals */
/** @var list<array{category: array<string, mixed>, boards: list<array<string, mixed>>}> $forumTree */
/** @var int $totalAreas */
/** @var list<array<string, mixed>> $news */
/** @var list<array<string, mixed>> $articles */
/** @var list<array<string, mixed>> $pages */
/** @var list<array<string, mixed>> $downloads */
/** @var callable $e */

$generalLinks = is_array($generalLinks ?? null) ? $generalLinks : [];
$communityLinks = is_array($communityLinks ?? null) ? $communityLinks : [];
$articleTree = is_array($articleTree ?? null) ? $articleTree : [];
$newsTree = is_array($newsTree ?? null) ? $newsTree : [];
$linkTree = is_array($linkTree ?? null) ? $linkTree : [];
$downloadTree = is_array($downloadTree ?? null) ? $downloadTree : [];
$totals = is_array($totals ?? null) ? $totals : ['article' => 0, 'news' => 0, 'link' => 0, 'download' => 0];
$forumTree = is_array($forumTree ?? null) ? $forumTree : [];
$totalAreas = (int)($totalAreas ?? 0);

$renderCatTree = static function (array $nodes, int $depth = 0) use (&$renderCatTree, $e): string {
    if ($nodes === []) {
        return '';
    }
    $cls = $depth === 0 ? 'mnc-sm-tree' : 'mnc-sm-sublist';
    $html = '<ul class="' . $cls . '">';
    foreach ($nodes as $nd) {
        $hasKids = !empty($nd['children']);
        $leafItems = (!$hasKids && $depth === 0 && !empty($nd['items']) && is_array($nd['items'])) ? $nd['items'] : [];
        $cnt = (int)($nd['total_count'] ?? 0);
        $linkCls = $depth === 0 ? 'mnc-sm-parent' : 'mnc-sm-link';
        $html .= '<li>'
            . '<a href="' . $e((string)$nd['url']) . '" class="' . $linkCls . '">' . $e((string)$nd['title']) . '</a>'
            . ' <span class="mnc-sm-cnt">(' . $cnt . ')</span>';
        if ($hasKids) {
            $html .= $renderCatTree($nd['children'], $depth + 1);
        } elseif ($leafItems !== []) {
            $html .= '<ul class="mnc-sm-sublist">';
            foreach ($leafItems as $it) {
                $html .= '<li><a href="' . $e((string)$it['url']) . '" class="mnc-sm-link">' . $e((string)$it['title']) . '</a></li>';
            }
            $html .= '</ul>';
        }
        $html .= '</li>';
    }
    return $html . '</ul>';
};
?>
<div class="mnc-svc-wrap">
    <header class="mnc-svc-hero">
        <div class="mnc-svc-hero-main">
            <div class="mnc-svc-kicker">NAVIGATION &middot; SEITENÜBERSICHT</div>
            <h1 class="mnc-svc-title">Sitemap &ndash; Seitenübersicht</h1>
        </div>
        <div class="mnc-svc-pills">
            <span class="mnc-svc-pill"><?= $totalAreas ?> <?= $totalAreas === 1 ? 'Bereich' : 'Bereiche' ?></span>
            <a class="mnc-svc-pill" href="index.php?route=rss&amp;view=list">RSS-Feeds</a>
            <a class="mnc-svc-pill" href="index.php?route=sitemap-xml">XML-Sitemap</a>
        </div>
    </header>

    <div class="mnc-sm-grid">
        <!-- 1. Allgemeine Bereiche -->
        <section class="mnc-sm-card has-accent">
            <header class="mnc-sm-head">Allgemeine Bereiche</header>
            <div class="mnc-sm-body">
                <ul class="mnc-sm-list is-divided">
                    <?php foreach ($generalLinks as $gl): ?>
                        <li><a href="<?= $e($gl['url']) ?>" class="mnc-sm-link"><?= $e($gl['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <!-- 2. Community & Clan -->
        <section class="mnc-sm-card has-accent">
            <header class="mnc-sm-head">Community &amp; Clan</header>
            <div class="mnc-sm-body">
                <ul class="mnc-sm-list is-divided">
                    <?php foreach ($communityLinks as $cl): ?>
                        <li><a href="<?= $e($cl['url']) ?>" class="mnc-sm-link"><?= $e($cl['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <!-- 3. Artikel -->
        <section class="mnc-sm-card has-accent">
            <header class="mnc-sm-head">
                <a href="index.php?route=articles">Artikel</a>
                <span class="mnc-sm-head-cnt">(<?= (int)$totals['article'] ?>)</span>
            </header>
            <div class="mnc-sm-body">
                <?php if ($articleTree !== []): ?>
                    <?= $renderCatTree($articleTree) ?>
                <?php elseif ($articles !== []): ?>
                    <ul class="mnc-sm-list is-divided">
                        <?php foreach ($articles as $a): ?>
                            <li><a href="index.php?route=articles&amp;id=<?= (int)$a['id'] ?>" class="mnc-sm-link"><?= $e((string)$a['title']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mnc-sm-empty">Keine Artikel vorhanden.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- 4. News -->
        <section class="mnc-sm-card has-accent">
            <header class="mnc-sm-head">
                <a href="index.php?route=news">News</a>
                <span class="mnc-sm-head-cnt">(<?= (int)$totals['news'] ?>)</span>
            </header>
            <div class="mnc-sm-body">
                <?php if ($newsTree !== []): ?>
                    <?= $renderCatTree($newsTree) ?>
                <?php elseif ($news !== []): ?>
                    <ul class="mnc-sm-list is-divided">
                        <?php foreach ($news as $n): ?>
                            <li><a href="index.php?route=news&amp;id=<?= (int)$n['id'] ?>" class="mnc-sm-link"><?= $e((string)$n['title']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mnc-sm-empty">Keine News vorhanden.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- 5. Verweise -->
        <section class="mnc-sm-card has-accent">
            <header class="mnc-sm-head">
                <a href="index.php?route=links">Verweise</a>
                <span class="mnc-sm-head-cnt">(<?= (int)$totals['link'] ?>)</span>
            </header>
            <div class="mnc-sm-body">
                <?php if ($linkTree !== []): ?>
                    <?= $renderCatTree($linkTree) ?>
                <?php else: ?>
                    <p class="mnc-sm-empty">Keine Verweise vorhanden.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- 6. Downloads -->
        <section class="mnc-sm-card has-accent">
            <header class="mnc-sm-head">
                <a href="index.php?route=downloads">Downloads</a>
                <span class="mnc-sm-head-cnt">(<?= (int)$totals['download'] ?>)</span>
            </header>
            <div class="mnc-sm-body">
                <?php if ($downloadTree !== []): ?>
                    <?= $renderCatTree($downloadTree) ?>
                <?php elseif ($downloads !== []): ?>
                    <ul class="mnc-sm-list is-divided">
                        <?php foreach ($downloads as $d): ?>
                            <li><a href="index.php?route=downloads&amp;id=<?= (int)$d['id'] ?>" class="mnc-sm-link"><?= $e((string)$d['title']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mnc-sm-empty">Keine Downloads vorhanden.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- 7. Forum -->
        <section class="mnc-sm-card has-accent">
            <header class="mnc-sm-head">
                <a href="index.php?route=forum">Forum</a>
            </header>
            <div class="mnc-sm-body">
                <?php if ($forumTree !== []): ?>
                    <ul class="mnc-sm-list is-divided">
                        <?php foreach ($forumTree as $fg): ?>
                            <?php if (!empty($fg['category']['id'])): ?>
                                <li>
                                    <a href="index.php?route=forum" class="mnc-sm-link"><?= $e((string)$fg['category']['title']) ?></a>
                                    <?php if (!empty($fg['boards'])): ?>
                                        <span class="mnc-sm-cnt">(<?= count($fg['boards']) ?>)</span>
                                    <?php endif; ?>
                                </li>
                            <?php endif; ?>
                            <?php foreach ($fg['boards'] as $bd): ?>
                                <li>
                                    <a href="index.php?route=forum-board&amp;id=<?= (int)$bd['id'] ?>" class="mnc-sm-link"><?= $e((string)$bd['title']) ?></a>
                                    <span class="mnc-sm-cnt">(<?= (int)($bd['topics_count'] ?? 0) ?>)</span>
                                </li>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mnc-sm-empty">Keine Forenbereiche vorhanden.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- 8. Statische Seiten (falls vorhanden) -->
        <?php if ($pages !== []): ?>
            <section class="mnc-sm-card has-accent">
                <header class="mnc-sm-head">
                    Statische Seiten
                    <span class="mnc-sm-head-cnt">(<?= count($pages) ?>)</span>
                </header>
                <div class="mnc-sm-body">
                    <ul class="mnc-sm-list is-divided">
                        <?php foreach ($pages as $p): ?>
                            <li><a href="index.php?route=page&amp;slug=<?= $e(urlencode((string)$p['slug'])) ?>" class="mnc-sm-link"><?= $e((string)$p['title']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
