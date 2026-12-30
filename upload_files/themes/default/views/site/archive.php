<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $activeType */
/** @var int $selYear */
/** @var int $selMonth */
/** @var int $selCat */
/** @var string $letter */
/** @var string $sort */
/** @var string $searchQ */
/** @var int $totalAll */
/** @var int $totalFiltered */
/** @var list<array{id: int, name: string, image: string, count: int, latest: array<string, mixed>|null}> $catCards */
/** @var list<array{year: int, month: int, count: int}> $months */
/** @var list<array<string, mixed>> $items */
/** @var string $paginationHtml */
/** @var callable $e */

$baseRouteName = isset($baseRoute) && is_string($baseRoute) && $baseRoute !== '' ? $baseRoute : 'archive';
$monthNames = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
$typeLabels = ['news' => 'News', 'article' => 'Artikel', 'download' => 'Downloads', 'all' => 'Inhalte'];
$typeLabel = $typeLabels[$activeType] ?? 'Inhalte';
$kicker = match ($activeType) {
    'news' => 'COMMUNITY · NEWS-ARCHIV',
    'article' => 'CONTENT · ARTIKEL',
    'download' => 'CONTENT · DOWNLOADS',
    default => 'CONTENT · ARCHIV',
};
$heading = isset($pageTitle) && (string)$pageTitle !== '' ? (string)$pageTitle : 'Inhalts-Archiv';

$buildUrl = static function (array $override = []) use ($baseRouteName, $activeType, $selYear, $selMonth, $selCat, $letter, $sort, $searchQ): string {
    $params = [
        'route' => $baseRouteName,
        'type' => $activeType,
        'year' => $selYear,
        'month' => $selMonth,
        'cat' => $selCat,
        'letter' => $letter,
        'sort' => $sort,
        'q' => $searchQ,
    ];
    foreach ($override as $k => $v) {
        $params[$k] = $v;
    }
    $q = ['route=' . rawurlencode($baseRouteName)];
    if ($baseRouteName === 'archive') {
        $q[] = 'type=' . rawurlencode((string)$params['type']);
    }
    if ((int)$params['year'] > 0) {
        $q[] = 'year=' . (int)$params['year'];
    }
    if ((int)$params['month'] > 0) {
        $q[] = 'month=' . (int)$params['month'];
    }
    if ((int)$params['cat'] > 0) {
        $q[] = 'cat=' . (int)$params['cat'];
    }
    if ((string)$params['letter'] !== '') {
        $q[] = 'letter=' . rawurlencode((string)$params['letter']);
    }
    if ((string)$params['sort'] !== '' && (string)$params['sort'] !== 'date_desc') {
        $q[] = 'sort=' . rawurlencode((string)$params['sort']);
    }
    if ((string)$params['q'] !== '') {
        $q[] = 'q=' . rawurlencode((string)$params['q']);
    }
    return 'index.php?' . implode('&amp;', $q);
};
?>
<div class="mnc-f3-wrap">
    <!-- 1. Smaragd-Archiv-Hero -->
    <section class="mnc-p2-hero mnc-news-hero">
        <div class="mnc-p2-hero-top">
            <div>
                <div class="mnc-p2-kicker"><?= $e($kicker) ?></div>
                <h1><?= $e($heading) ?></h1>
            </div>
            <div class="mnc-p2-pills">
                <span class="mnc-p2-pill is-stat"><?= (int)$totalAll ?> <?= (int)$totalAll === 1 ? 'Eintrag' : 'Einträge' ?></span>
                <a class="mnc-p2-pill <?= $activeType === 'news' ? 'is-active' : '' ?>" href="<?= $baseRouteName === 'archive' ? 'index.php?route=archive&amp;type=news' : 'index.php?route=news' ?>">News</a>
                <a class="mnc-p2-pill <?= $activeType === 'article' ? 'is-active' : '' ?>" href="index.php?route=articles">Artikel</a>
                <a class="mnc-p2-pill <?= $activeType === 'download' ? 'is-active' : '' ?>" href="index.php?route=downloads">Downloads</a>
                <a class="mnc-p2-pill" href="index.php?route=links">Links</a>
                <a class="mnc-p2-pill is-cta" href="index.php?route=submit&amp;type=<?= $e($activeType === 'all' ? 'news' : $activeType) ?>">+ Einsenden</a>
            </div>
        </div>
    </section>

    <?php
    $featDownloads = isset($featuredDownloads) && is_array($featuredDownloads) ? $featuredDownloads : [];
    $fmtSize = static function (int $bytes): string {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        return $bytes > 0 ? number_format($bytes / 1024, 1, ',', '.') . ' KB' : '';
    };
    ?>
    <?php if ($activeType === 'download' && $featDownloads !== []): ?>
        <!-- 1b. Hervorgehobene Hauptpakete / Empfohlene Downloads (getrennt von Plugins) -->
        <section class="mnc-dl-featured-wrap">
            <div class="mnc-dl-featured-head">
                <h2><?= Icons::svg('star', 16) ?> Offizielle Hauptpakete &amp; Grundpaket</h2>
                <span class="mnc-dl-featured-badge"><?= count($featDownloads) ?> empfohlene Pakete</span>
            </div>
            <div class="mnc-dl-featured-grid">
                <?php foreach ($featDownloads as $fd): ?>
                    <?php
                    $fThumb = trim((string)($fd['teaser_image'] ?? ''));
                    $fSize = $fmtSize((int)($fd['download_size'] ?? 0));
                    $fCount = (int)($fd['downloads_count'] ?? 0);
                    ?>
                    <article class="mnc-dl-featured-card">
                        <?php if ($fThumb !== ''): ?>
                            <a href="<?= $e($fThumb) ?>" data-mnc-lightbox="1" title="<?= $e((string)$fd['title']) ?>" class="mnc-dl-card-shot">
                                <img src="<?= $e($fThumb) ?>" alt="<?= $e((string)$fd['title']) ?>" loading="lazy">
                                <span class="mnc-dl-shot-zoom">Vorschau</span>
                            </a>
                        <?php endif; ?>
                        <div class="mnc-dl-featured-body">
                            <h3><a href="index.php?route=downloads&amp;id=<?= (int)$fd['id'] ?>"><?= $e((string)$fd['title']) ?></a></h3>
                            <p><?= $e((string)($fd['excerpt'] ?? '')) ?></p>
                        </div>
                        <div class="mnc-dl-featured-foot">
                            <span class="mnc-muted">
                                <?= $fSize !== '' ? $e($fSize) . ' &middot; ' : '' ?><?= $fCount ?>&times; geladen
                            </span>
                            <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=downloads&amp;id=<?= (int)$fd['id'] ?>">
                                <?= Icons::svg('download', 13) ?> Details &amp; Download
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 2. Filter-, A-Z-, Sortier- & Suchkasten -->
    <section class="mnc-arch-filter">
        <div class="mnc-arch-filter-top">
            <a href="index.php?route=submit"><?= $e($typeLabel) ?> einsenden</a>
            <?php if ($paginationHtml !== ''): ?>
                <div><?= $paginationHtml ?></div>
            <?php endif; ?>
        </div>
        <div class="mnc-arch-filter-grid">
            <div>
                <strong>Titelauswahl:</strong>
                <div class="mnc-arch-letters">
                    <a class="<?= $letter === '' ? 'is-active' : '' ?>" href="<?= $buildUrl(['letter' => '']) ?>">(alle)</a>
                    <?php foreach (range('A', 'Z') as $ch): ?>
                        <a class="<?= $letter === $ch ? 'is-active' : '' ?>" href="<?= $buildUrl(['letter' => $ch]) ?>"><?= $ch ?></a>
                    <?php endforeach; ?>
                    <a class="<?= $letter === '0-9' ? 'is-active' : '' ?>" href="<?= $buildUrl(['letter' => '0-9']) ?>">0-9</a>
                </div>
            </div>
            <div>
                <strong>Sortierung:</strong>
                <div style="margin-top:4px;line-height:1.6;">
                    <div>
                        <span class="mnc-muted">Titel:</span>
                        <a href="<?= $buildUrl(['sort' => 'title_asc']) ?>" style="<?= $sort === 'title_asc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">ABC</a> /
                        <a href="<?= $buildUrl(['sort' => 'title_desc']) ?>" style="<?= $sort === 'title_desc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">ZYX</a>
                    </div>
                    <div>
                        <span class="mnc-muted">Datum:</span>
                        <a href="<?= $buildUrl(['sort' => 'date_desc']) ?>" style="<?= $sort === 'date_desc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">Neueste</a> /
                        <a href="<?= $buildUrl(['sort' => 'date_asc']) ?>" style="<?= $sort === 'date_asc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">Älteste</a>
                    </div>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:6px;">
                <form method="get" action="index.php" style="display:flex;gap:5px;margin:0;">
                    <input type="hidden" name="route" value="<?= $e($baseRouteName) ?>">
                    <?php if ($baseRouteName === 'archive'): ?><input type="hidden" name="type" value="<?= $e($activeType) ?>"><?php endif; ?>
                    <?php if ($selCat > 0): ?><input type="hidden" name="cat" value="<?= $selCat ?>"><?php endif; ?>
                    <input type="search" name="q" value="<?= $e($searchQ) ?>" placeholder="<?= $e($typeLabel) ?> suchen…" style="flex:1;min-width:0;padding:4px 7px;font-size:0.78rem;border-radius:4px;border:1px solid var(--mnc-border);">
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
                </form>
                <div style="text-align:right;font-size:0.72rem;"><a href="index.php?route=search">Erweiterte Suche</a></div>
                <?php if ($catCards !== []): ?>
                    <?php $selRootCatId = (int)($activeRootForSubs ?? 0) > 0 ? (int)$activeRootForSubs : $selCat; ?>
                    <form method="get" action="index.php" style="display:flex;gap:5px;margin:0;">
                        <input type="hidden" name="route" value="<?= $e($baseRouteName) ?>">
                        <?php if ($baseRouteName === 'archive'): ?><input type="hidden" name="type" value="<?= $e($activeType) ?>"><?php endif; ?>
                        <select name="cat" onchange="this.form.submit()" style="flex:1;min-width:0;padding:4px 6px;font-size:0.78rem;border-radius:4px;border:1px solid var(--mnc-border);">
                            <option value="0">alle Kategorien</option>
                            <?php foreach ($catCards as $cc): ?>
                                <option value="<?= (int)$cc['id'] ?>" <?= $selRootCatId === (int)$cc['id'] ? 'selected' : '' ?>>
                                    <?= $e($cc['name']) ?> (<?= (int)$cc['count'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
                    </form>
                <?php endif; ?>
                <?php if (!empty($activeSubCats)): ?>
                    <form method="get" action="index.php" style="display:flex;gap:5px;margin:0;">
                        <input type="hidden" name="route" value="<?= $e($baseRouteName) ?>">
                        <?php if ($baseRouteName === 'archive'): ?><input type="hidden" name="type" value="<?= $e($activeType) ?>"><?php endif; ?>
                        <select name="cat" onchange="this.form.submit()" style="flex:1;min-width:0;padding:4px 6px;font-size:0.78rem;border-radius:4px;border:1px solid var(--mnc-border);">
                            <option value="<?= (int)($activeRootForSubs ?? 0) ?>">Alle Themen</option>
                            <?php foreach ($activeSubCats as $sc): ?>
                                <option value="<?= (int)$sc['id'] ?>" <?= $selCat === (int)$sc['id'] ? 'selected' : '' ?>>
                                    <?= $e((string)$sc['name']) ?> (<?= (int)$sc['count'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($months !== [] && $baseRouteName === 'archive' && ($activeType === 'all' || $selYear > 0)): ?>
            <div style="padding:6px 10px;border-top:1px solid var(--mnc-border);background:var(--mnc-surface-alt);display:flex;flex-wrap:wrap;gap:4px;align-items:center;font-size:0.74rem;">
                <strong style="margin-right:4px;">Zeitraum:</strong>
                <a class="mnc-pill <?= $selYear === 0 ? 'mnc-pill-ok' : '' ?>" href="<?= $buildUrl(['year' => 0, 'month' => 0]) ?>">Alle Monate</a>
                <?php foreach (array_slice($months, 0, 12) as $mo): ?>
                    <?php $isAct = ($selYear === $mo['year'] && $selMonth === $mo['month']); ?>
                    <a class="mnc-pill <?= $isAct ? 'mnc-pill-ok' : '' ?>" href="<?= $buildUrl(['year' => $mo['year'], 'month' => $mo['month']]) ?>">
                        <?= $e(($monthNames[$mo['month']] ?? (string)$mo['month']) . ' ' . $mo['year']) ?> (<?= (int)$mo['count'] ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 3. 2-Spalten-Kategorie-Karten -->
    <?php if ((!isset($showCatCards) || $showCatCards) && $catCards !== []): ?>
        <section class="mnc-p2-cat-grid mnc-arch-cat-grid">
            <?php foreach ($catCards as $cc): ?>
                <?php
                $ccId = (int)$cc['id'];
                $ccThemes = is_array($cc['themes'] ?? null) ? $cc['themes'] : [];
                $lat = $cc['latest'];
                $latRoute = $lat !== null ? match ((string)$lat['content_type']) { 'article' => 'articles', 'download' => 'downloads', default => 'news' } : 'news';
                ?>
                <article class="mnc-arch-cat-card">
                    <div class="mnc-arch-cat-head">
                        <span>
                            <a href="<?= $buildUrl(['cat' => $ccId]) ?>"><?= $e($cc['name']) ?></a>
                            <span class="mnc-muted" style="font-weight:600;">(<?= (int)$cc['count'] ?>)</span>
                        </span>
                        <?php if ($ccThemes !== []): ?>
                            <a href="<?= $buildUrl(['cat' => $ccId]) ?>" data-mnc-toggle-themes="mnc-arch-themes-<?= $ccId ?>" title="Themen auf-/zuklappen" style="font-size:0.73rem;font-weight:700;display:inline-flex;align-items:center;gap:4px;">
                                <?= Icons::svg('info', 13) ?> Themen
                            </a>
                        <?php else: ?>
                            <a href="<?= $buildUrl(['cat' => $ccId]) ?>" style="font-size:0.73rem;font-weight:700;display:inline-flex;align-items:center;gap:4px;">
                                <?= Icons::svg('info', 13) ?> Themen
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="mnc-arch-cat-body">
                        <div style="min-width:0;">
                            <?php if ($lat !== null): ?>
                                <div><strong>Neuester Eintrag:</strong></div>
                                <div><a href="index.php?route=<?= $latRoute ?>&amp;id=<?= (int)$lat['id'] ?>" style="font-weight:700;"><?= $e(mb_substr((string)$lat['title'], 0, 44)) ?></a></div>
                                <div class="mnc-muted">Erstellt: <?= $e(date('d.m.Y – H:i', (int)$lat['ts'])) ?></div>
                                <div class="mnc-muted">Gelesen &raquo; <?= (int)$lat['views_count'] ?></div>
                            <?php else: ?>
                                <span class="mnc-muted">Noch keine Einträge in dieser Kategorie.</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($cc['image'] !== ''): ?>
                            <img src="<?= $e($cc['image']) ?>" alt="<?= $e($cc['name']) ?>" class="mnc-arch-cat-icon">
                        <?php endif; ?>
                    </div>
                    <?php if ($ccThemes !== []): ?>
                        <div id="mnc-arch-themes-<?= $ccId ?>" style="display:none;padding:7px 10px;border-top:1px solid var(--mnc-border);background:var(--mnc-surface-alt);font-size:0.75rem;line-height:1.55;">
                            <ul style="margin:0 0 0 14px;padding:0;">
                                <li>
                                    <strong><a href="<?= $buildUrl(['cat' => $ccId]) ?>"><?= $e($cc['name']) ?></a></strong>
                                    <span class="mnc-muted">(<?= (int)$cc['count'] ?>)</span>
                                    <ul style="margin:2px 0 0 14px;padding:0;">
                                        <?php foreach ($ccThemes as $thItem): ?>
                                            <li>
                                                <a href="<?= $buildUrl(['cat' => (int)$thItem['id']]) ?>"><?= $e((string)$thItem['name']) ?></a>
                                                <span class="mnc-muted">(<?= (int)$thItem['count'] ?>)</span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <!-- 4. Sammel-Balken -->
    <div class="mnc-arch-summary">
        Insgesamt sind <?= (int)$totalAll ?> <?= $e($typeLabel) ?> in <?= count($catCards) ?> Kategorien in unserer Datenbank!
    </div>

    <!-- 5. 2-Spalten-Übersichts-Grid -->
    <?php
    $activeScopeLabel = 'Übersicht';
    if ($selCat > 0) {
        foreach (($activeSubCats ?? []) as $sc) {
            if ((int)$sc['id'] === $selCat) {
                $activeScopeLabel = (string)$sc['name'];
                break;
            }
        }
        if ($activeScopeLabel === 'Übersicht') {
            foreach ($catCards as $cc) {
                if ((int)$cc['id'] === $selCat) {
                    $activeScopeLabel = (string)$cc['name'];
                    break;
                }
            }
        }
    }
    ?>
    <section class="mnc-f3-cat">
        <div class="mnc-f3-cat-head">
            <h2 class="mnc-f3-cat-title"><?= $e($typeLabel) ?> &raquo; <?= $e($activeScopeLabel) ?></h2>
            <div class="mnc-f3-cat-stats"><?= (int)$totalFiltered ?> <?= $e($typeLabel) ?></div>
        </div>

        <?php if ($items === []): ?>
            <p class="mnc-muted" style="margin:0;padding:12px;">Keine passenden Einträge für diesen Filter vorhanden.</p>
        <?php else: ?>
            <div class="mnc-arch-list-grid">
                <?php foreach ($items as $it): ?>
                    <?php
                    $rSlug = match ((string)$it['content_type']) { 'article' => 'articles', 'download' => 'downloads', default => 'news' };
                    $rawTeaserImg = trim((string)($it['teaser_image'] ?? ''));
                    $thumb = $rawTeaserImg !== '' ? $rawTeaserImg : trim((string)($it['category_image'] ?? ''));
                    $isDlItem = ((string)$it['content_type'] === 'download');
                    $thumbIsSmallIcon = $thumb !== '' && (
                        $rawTeaserImg === ''
                        || str_contains($thumb, '/catimages/')
                        || preg_match('/_icon\.(?:jpg|jpeg|png|gif|webp)$/i', basename($thumb)) === 1
                    );
                    if (!$thumbIsSmallIcon && $isDlItem && $thumb !== '' && defined('MNC_ROOT')) {
                        $fullShotPath = MNC_ROOT . '/' . ltrim($thumb, '/');
                        if (is_file($fullShotPath)) {
                            $dim = @getimagesize($fullShotPath);
                            if (is_array($dim) && (int)($dim[0] ?? 0) > 0 && (int)$dim[0] < 240) {
                                $thumbIsSmallIcon = true;
                            }
                        }
                    }
                    $showBigDlShot = $isDlItem && $thumb !== '' && !$thumbIsSmallIcon;
                    $itSize = $isDlItem ? $fmtSize((int)($it['download_size'] ?? 0)) : '';
                    ?>
                    <article class="mnc-arch-entry<?= $showBigDlShot ? ' has-dl-shot' : '' ?>">
                        <div>
                            <?php if ($showBigDlShot): ?>
                                <a href="<?= $e($thumb) ?>" data-mnc-lightbox="1" title="<?= $e((string)$it['title']) ?>" class="mnc-dl-card-shot is-compact">
                                    <img src="<?= $e($thumb) ?>" alt="<?= $e((string)$it['title']) ?>" loading="lazy">
                                    <span class="mnc-dl-shot-zoom">Vorschau</span>
                                </a>
                            <?php endif; ?>
                            <a class="mnc-arch-entry-title" href="index.php?route=<?= $rSlug ?>&amp;id=<?= (int)$it['id'] ?>"><?= $e((string)$it['title']) ?></a>
                            <div style="overflow:hidden;line-height:1.48;">
                                <?php if (!$showBigDlShot && $thumb !== ''): ?>
                                    <a href="index.php?route=<?= $rSlug ?>&amp;id=<?= (int)$it['id'] ?>">
                                        <img src="<?= $e($thumb) ?>" alt="" class="mnc-arch-entry-thumb" loading="lazy">
                                    </a>
                                <?php endif; ?>
                                <span><?= $e((string)($it['excerpt'] ?? '')) ?></span>
                            </div>
                        </div>
                        <div class="mnc-arch-entry-foot">
                            <?php if ($isDlItem): ?>
                                <span><?= $itSize !== '' ? $e($itSize) . ' &middot; ' : '' ?><?= (int)($it['downloads_count'] ?? 0) ?>&times; geladen</span>
                                <a href="index.php?route=downloads&amp;id=<?= (int)$it['id'] ?>" style="font-weight:700;">Details &amp; Download &raquo;</a>
                            <?php else: ?>
                                <span>(<?= (int)$it['views_count'] ?> mal gelesen)</span>
                                <a href="index.php?route=<?= $rSlug ?>&amp;id=<?= (int)$it['id'] ?>" style="font-weight:700;">Lesen Sie mehr&hellip;</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mnc-arch-filter-top" style="border-top:1px solid var(--mnc-border);border-bottom:0;">
            <div><?= $paginationHtml ?></div>
            <span class="mnc-muted"><?= (int)$totalFiltered ?> <?= $e($typeLabel) ?></span>
        </div>
    </section>
</div>
<script>
(function(){
    document.querySelectorAll('[data-mnc-toggle-themes]').forEach(function(link){
        link.addEventListener('click', function(ev){
            var targetId = link.getAttribute('data-mnc-toggle-themes');
            var panel = targetId ? document.getElementById(targetId) : null;
            if (!panel) return;
            ev.preventDefault();
            panel.style.display = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none';
        });
    });
})();
</script>
