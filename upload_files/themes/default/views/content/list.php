<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var string $sectionHeading */
/** @var string $routeSlug */
/** @var string $contentType */
/** @var list<array<string, mixed>> $items */
/** @var int|null $totalItems */
/** @var list<array<string, mixed>> $categories */
/** @var bool|null $showCategoryCards */
/** @var array<int, int>|null $categoryCounts */
/** @var int $activeCategory */
/** @var string $search */
/** @var string $paginationHtml */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
$totalCnt = isset($totalItems) ? (int)$totalItems : count($items);
$catCounts = is_array($categoryCounts ?? null) ? $categoryCounts : [];
$subEnabled = !isset($config) || $config->getBool('content_submissions_enabled', true);
$canAcp = isset($app) && $app->auth()->can('acp.access');
?>
<div class="mnc-p2-hero mnc-news-hero">
    <div class="mnc-p2-hero-top">
        <div>
            <div class="mnc-p2-kicker">Community &middot; <?= $contentType === 'download' ? 'Dateien &amp; Pakete' : ($contentType === 'article' ? 'Guides &amp; Berichte' : 'Aktuelle Meldungen') ?></div>
            <h1><?= $e($sectionHeading) ?></h1>
        </div>
        <div class="mnc-p2-pills">
            <span class="mnc-p2-pill"><?= $totalCnt ?> <?= $totalCnt === 1 ? 'Eintrag' : 'Einträge' ?></span>
            <?php if ($subEnabled): ?>
                <a class="mnc-p2-pill is-cta" href="index.php?route=submit&amp;type=<?= $e($contentType) ?>">+ Einsenden</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="mnc-p2-pills">
        <a class="mnc-p2-pill<?= $routeSlug === 'news' ? ' is-active' : '' ?>" href="index.php?route=news">News</a>
        <a class="mnc-p2-pill<?= $routeSlug === 'articles' ? ' is-active' : '' ?>" href="index.php?route=articles">Artikel</a>
        <a class="mnc-p2-pill<?= $routeSlug === 'downloads' ? ' is-active' : '' ?>" href="index.php?route=downloads">Downloads</a>
        <a class="mnc-p2-pill" href="index.php?route=links">Weblinks</a>
        <a class="mnc-p2-pill" href="index.php?route=archive&amp;type=<?= $e((string)($contentType ?? 'all')) ?>">Archiv</a>
    </div>
</div>

<?php if (!empty($showCategoryCards) && $categories !== []): ?>
    <div class="mnc-p2-cat-grid">
        <?php foreach ($categories as $cat): ?>
            <?php
            $cid = (int)$cat['id'];
            $cImg = trim((string)($cat['teaser_image'] ?? $cat['image_path'] ?? ''));
            $cCnt = (int)($catCounts[$cid] ?? 0);
            ?>
            <a class="mnc-p2-cat-card" href="index.php?route=<?= $e($routeSlug) ?>&amp;cat=<?= $cid ?>">
                <div class="mnc-p2-cat-ico">
                    <?php if ($cImg !== ''): ?>
                        <img src="<?= $e($cImg) ?>" alt="<?= $e($cat['title']) ?>">
                    <?php else: ?>
                        <?= Icons::svg($contentType === 'download' ? 'download' : 'folder', 22) ?>
                    <?php endif; ?>
                </div>
                <div style="min-width:0;">
                    <strong style="display:block;font-size:0.86rem;"><?= $e($cat['title']) ?></strong>
                    <span class="mnc-muted" style="font-size:0.74rem;">
                        <?= !empty($cat['description']) ? $e(mb_substr((string)$cat['description'], 0, 70)) . ' &middot; ' : '' ?>
                        <strong><?= $cCnt ?> <?= $cCnt === 1 ? 'Eintrag' : 'Einträge' ?></strong>
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="get" action="index.php" class="mnc-grid-3" style="margin-bottom:0.95rem;align-items:end;">
    <input type="hidden" name="route" value="<?= $e($routeSlug) ?>">
    <label class="mnc-field">
        <span>Suche</span>
        <input type="text" name="q" value="<?= $e($search) ?>" placeholder="Stichwort...">
    </label>
    <label class="mnc-field">
        <span>Kategorie</span>
        <select name="cat">
            <option value="0">Alle Kategorien</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= $activeCategory === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= $e($cat['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <div>
        <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('search', 14) ?> Filtern</button>
    </div>
</form>

<?php if ($items === []): ?>
    <div class="mnc-p2-panel"><div class="mnc-p2-panel-bd"><p class="mnc-muted" style="margin:0;">Keine passenden Einträge gefunden.</p></div></div>
<?php elseif ($contentType === 'news'): ?>
    <div class="mnc-news-stack">
        <?php foreach ($items as $it): ?>
            <?php
            $nid = (int)$it['id'];
            $nComments = (int)($it['comment_count'] ?? 0);
            $bodyRaw = trim((string)($it['teaser'] ?? '')) !== '' ? (string)$it['teaser'] : (string)($it['body'] ?? '');
            $bodyHtml = $bodyRaw !== '' ? Bbcode::toHtml($bodyRaw) : '<p>' . $e((string)($it['excerpt'] ?? '')) . '</p>';
            ?>
            <article class="mnc-news-card">
                <div class="mnc-news-top">
                    <span>
                        News &raquo;
                        <?php if (!empty($it['is_pinned'])): ?><span class="mnc-pill mnc-pill-ok" style="font-size:0.68rem;padding:0.04rem 0.35rem;margin-right:0.2rem;">Top</span><?php endif; ?>
                        <a href="index.php?route=news&amp;id=<?= $nid ?>"><?= $e($it['title']) ?></a>
                    </span>
                    <span class="mnc-news-top-meta">
                        <span>(<?= (int)($it['views_count'] ?? 0) ?> mal gelesen)</span>
                        <?php if ($canAcp): ?>
                            <a href="admin/index.php?route=content-edit&amp;id=<?= $nid ?>" target="_blank" rel="noopener" title="Im ACP bearbeiten"><?= Icons::svg('settings', 15) ?></a>
                            <form method="post" action="admin/index.php?route=contents" class="mnc-nav-inline-form" style="display:inline-flex;margin:0;" onsubmit="return confirm('Diesen Inhalt wirklich dauerhaft löschen?');">
                                <input type="hidden" name="content_action" value="delete">
                                <input type="hidden" name="id" value="<?= $nid ?>">
                                <button type="submit" title="Inhalt löschen" style="background:none;border:0;padding:0;cursor:pointer;line-height:1;display:inline-flex;align-items:center;"><?= Icons::svg('delete-circle', 15) ?></button>
                            </form>
                        <?php endif; ?>
                    </span>
                </div>
                <?php
                $itRawTeaserImg = trim((string)($it['teaser_image'] ?? ''));
                $itCatImg = trim((string)($it['category_image'] ?? ''));
                $itHeaderImg = $itRawTeaserImg !== '' ? $itRawTeaserImg : ($itCatImg !== '' ? $itCatImg : 'assets/catimages/cat-news.svg');
                ?>
                <div class="mnc-news-sub">
                    <div>
                        <h2><a href="index.php?route=news&amp;id=<?= $nid ?>"><?= $e($it['title']) ?></a></h2>
                        <div class="mnc-news-byline">
                            Verfasst von <?= $statusColors->renderUsername(
                                (string)($it['author_name'] ?: 'Redaktion'),
                                (string)($it['author_role_slug'] ?: 'user'),
                                'body',
                                (int)$it['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$it['author_id'] : null,
                                !empty($it['author_is_main_admin'])
                            ) ?> am <?= $e(date('d.m.Y – H:i', max(1, (int)$it['published_at']))) ?>
                        </div>
                    </div>
                    <?php if ($itHeaderImg !== ''): ?>
                        <a class="mnc-news-header-img" href="index.php?route=news" title="Newsarchiv">
                            <img src="<?= $e($itHeaderImg) ?>" alt="<?= $e((string)($it['category_title'] ?: $it['title'])) ?>">
                        </a>
                    <?php endif; ?>
                </div>
                <div class="mnc-news-body">
                    <div class="mnc-content-body"><?= $bodyHtml ?></div>
                    <?php
                    $itSrcText = trim((string)($it['source_text'] ?? ''));
                    $itSrcName = trim((string)($it['source_name'] ?? ''));
                    $itSrcUrl = trim((string)($it['source_url'] ?? ''));
                    $itSrcParts = [];
                    if ($itSrcText !== '') {
                        foreach (preg_split('/\r?\n/', $itSrcText) ?: [] as $sl) {
                            $sl = trim($sl);
                            if ($sl === '') { continue; }
                            if (stripos($sl, '[url') !== false) {
                                $itSrcParts[] = Bbcode::toHtml($sl);
                            } elseif (preg_match('/^(.+?)\s*\|\s*(https?:\/\/\S+)$/i', $sl, $pm) === 1) {
                                $su = \MyNextCMS\Core\Security::sanitizeUrl(trim($pm[2]), false);
                                $itSrcParts[] = $su !== '' ? '<a href="' . $e($su) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e(trim($pm[1])) . '</a>' : $e($sl);
                            } elseif (preg_match('/^https?:\/\/\S+$/i', $sl) === 1) {
                                $su = \MyNextCMS\Core\Security::sanitizeUrl($sl, false);
                                $dp = (string)preg_replace('/^www\./i', '', (string)(parse_url($su, PHP_URL_HOST) ?? $su));
                                $itSrcParts[] = $su !== '' ? '<a href="' . $e($su) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($dp) . '</a>' : $e($sl);
                            } else {
                                $itSrcParts[] = '<span>' . $e($sl) . '</span>';
                            }
                        }
                    } elseif ($itSrcName !== '' || $itSrcUrl !== '') {
                        $dp = $itSrcName !== '' ? $itSrcName : (string)preg_replace('/^www\./i', '', (string)(parse_url($itSrcUrl, PHP_URL_HOST) ?? $itSrcUrl));
                        $itSrcParts[] = $itSrcUrl !== '' ? '<a href="' . $e($itSrcUrl) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($dp) . '</a>' : '<span>' . $e($dp) . '</span>';
                    }
                    if ($itSrcParts !== []):
                    ?>
                        <div class="mnc-news-source" style="margin-top:0.65rem;font-size:0.82rem;display:flex;flex-wrap:wrap;align-items:center;gap:0.35rem;">
                            <strong><?= count($itSrcParts) > 1 ? 'Quellen:' : 'Quelle:' ?></strong>
                            <?= implode(' <span class="mnc-muted">&middot;</span> ', $itSrcParts) ?>
                            <?= Icons::svg('external-link', 13) ?>
                        </div>
                    <?php endif; ?>
                    <p style="margin:0.45rem 0 0;"><a href="index.php?route=news&amp;id=<?= $nid ?>"><strong>Vollständig lesen &raquo;</strong></a></p>
                </div>
                <div class="mnc-news-foot">
                    <?php if ($config->getBool('content_print_enabled', true)): ?>
                        <span class="mnc-news-foot-tools">
                            <a href="index.php?route=news&amp;id=<?= $nid ?>&amp;export=pdf" target="_blank" rel="noopener" title="Im Browser als PDF anzeigen"><?= Icons::svg('file-pdf', 16) ?></a>
                            <a href="index.php?route=news&amp;id=<?= $nid ?>&amp;export=pdf_download" title="Als PDF herunterladen"><?= Icons::svg('file-pdf-download', 16) ?></a>
                            <a href="index.php?route=news&amp;id=<?= $nid ?>&amp;print=1" target="_blank" rel="noopener"><?= Icons::svg('printer', 16) ?> Druckbare Version</a>
                        </span>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                    <a href="index.php?route=suggest" style="display:inline-flex;align-items:center;gap:4px;">News empfehlen <?= Icons::svg('mail', 13) ?></a>
                    <a href="index.php?route=news&amp;id=<?= $nid ?>#comments">
                        <?= $nComments === 0 ? 'Keine Kommentare' : ($nComments === 1 ? '1 Kommentar' : $nComments . ' Kommentare') ?>
                    </a>
                    <a href="#top" style="display:inline-flex;align-items:center;gap:4px;">Seitenanfang <?= Icons::svg('arrow-up', 12) ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?= $paginationHtml ?>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($items as $it): ?>
            <?php
            $customImg = trim((string)($it['teaser_image'] ?? ''));
            $catImg = trim((string)($it['category_image'] ?? ''));
            $thumbImg = $customImg !== '' ? $customImg : $catImg;
            $itId = (int)$it['id'];
            ?>
            <article class="mnc-p2-panel" style="margin:0;">
                <div class="mnc-p2-panel-hd">
                    <span>
                        <?php if (!empty($it['is_pinned'])): ?><span class="mnc-pill mnc-pill-ok" style="font-size:0.68rem;margin-right:0.25rem;">Angepinnt</span><?php endif; ?>
                        <a href="index.php?route=<?= $e($routeSlug) ?>&amp;id=<?= $itId ?>"><?= $e($it['title']) ?></a>
                    </span>
                    <span class="mnc-muted" style="font-size:0.74rem;font-weight:600;">
                        <?= $contentType === 'download' ? ((int)($it['downloads_count'] ?? 0) . ' Downloads &middot; ') : '' ?>
                        <?= (int)$it['views_count'] ?> Aufrufe
                    </span>
                </div>
                <div class="mnc-p2-panel-bd" style="display:flex;gap:0.85rem;align-items:flex-start;">
                    <?php if ($thumbImg !== ''): ?>
                        <a href="index.php?route=<?= $e($routeSlug) ?>&amp;id=<?= $itId ?>" class="mnc-p2-cat-ico" style="width:64px;height:64px;">
                            <img src="<?= $e($thumbImg) ?>" alt="<?= $e((string)($it['category_title'] ?: $it['title'])) ?>" style="object-fit:<?= $customImg !== '' ? 'cover' : 'contain' ?>;">
                        </a>
                    <?php endif; ?>
                    <div style="flex:1;min-width:0;">
                        <div class="mnc-p2-chips" style="margin-top:0;">
                            <span class="mnc-p2-chip">
                                von <?= $statusColors->renderUsername(
                                    (string)($it['author_name'] ?: 'Redaktion'),
                                    (string)($it['author_role_slug'] ?: 'user'),
                                    'body',
                                    (int)$it['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$it['author_id'] : null,
                                    !empty($it['author_is_main_admin'])
                                ) ?>
                            </span>
                            <span class="mnc-p2-chip"><?= $e(date('d.m.Y H:i', max(1, (int)$it['published_at']))) ?></span>
                            <?php if (!empty($it['category_title'])): ?>
                                <span class="mnc-p2-chip"><?= $e($it['category_title']) ?></span>
                            <?php endif; ?>
                            <span class="mnc-p2-chip"><?= (int)($it['comment_count'] ?? 0) ?> Kommentare</span>
                        </div>
                        <p style="margin:0 0 0.6rem;"><?= $e($it['excerpt'] ?? '') ?></p>
                        <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=<?= $e($routeSlug) ?>&amp;id=<?= $itId ?>">
                            <?= $contentType === 'download' ? Icons::svg('download', 13) . ' Details &amp; Download' : 'Vollständig lesen' ?> &raquo;
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?= $paginationHtml ?>
<?php endif; ?>
