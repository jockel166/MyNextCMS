<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config $config */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var list<array<string, mixed>> $latestNews */
/** @var list<array<string, mixed>> $latestArticles */
/** @var list<array<string, mixed>> $latestDownloads */
/** @var list<array<string, mixed>> $latestTopics */
/** @var array{members: int, contents: int, forum_posts: int, events: int} $portalStats */
/** @var callable $e */

$topics = $latestTopics ?? [];
$mode = (string)($frontpageMode ?? 'classic_grid');
$staticPage = is_array($frontpageStaticPage ?? null) ? $frontpageStaticPage : null;
$homeIntroTop = isset($renderSlot) ? (string)$renderSlot('home_intro_top') : '';
$homeBottom = isset($renderSlot) ? (string)$renderSlot('home_bottom') : '';
$activeTeasers = (isset($app) && $config->getBool('teaser_slider_enabled', true))
    ? $app->templateTeaser()->listActiveTeasers(8)
    : [];
?>
<?php if ($homeIntroTop !== ''): ?>
    <section class="mnc-card" style="margin-bottom:0.85rem;"><?= $homeIntroTop ?></section>
<?php endif; ?>

<?php if ($config->getBool('frontpage_welcome_enabled', false) && trim($config->getString('frontpage_welcome_text')) !== ''): ?>
    <section class="mnc-classic-article mnc-home-welcome" style="margin-bottom:0.9rem;">
        <div class="mnc-classic-bar">
            <h2><?= Icons::svg('star', 15) ?> <?= Bbcode::toHtml($config->getString('frontpage_welcome_title', 'Willkommen!')) ?></h2>
        </div>
        <div class="mnc-classic-article-body">
            <?= Bbcode::toHtml($config->getString('frontpage_welcome_text')) ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($activeTeasers !== []): ?>
    <section class="mnc-card" style="padding:0;overflow:hidden;margin-bottom:0.9rem;" data-mnc-teaser-slider="<?= (int)$config->getInt('teaser_autoplay_sec', 6) ?>">
        <?php foreach ($activeTeasers as $idx => $ts): ?>
            <?php
            $bg = (string)$ts['image_url'] !== ''
                ? "background:linear-gradient(120deg,rgba(12,35,44,0.82),rgba(12,35,44,0.45)),url('" . $e($ts['image_url']) . "') center/cover no-repeat;color:#fff;"
                : "background:linear-gradient(120deg,var(--mnc-primary) 0%,#143642 100%);color:#fff;";
            ?>
            <div class="mnc-teaser-slide" style="<?= $bg ?>padding:1.25rem 1.4rem;<?= $idx > 0 ? 'display:none;' : '' ?>">
                <h2 style="margin:0 0 0.35rem;color:#fff;font-size:1.25rem;"><?= $e($ts['title']) ?></h2>
                <?php if ((string)$ts['subtitle'] !== ''): ?>
                    <p style="margin:0 0 0.7rem;opacity:0.92;"><?= $e($ts['subtitle']) ?></p>
                <?php endif; ?>
                <?php if ((string)$ts['target_url'] !== ''): ?>
                    <a class="mnc-btn mnc-btn-sm" href="<?= $e($ts['target_url']) ?>" style="background:#fff;color:#143642;border-color:#fff;"><?= $e($ts['button_label'] ?: 'Mehr erfahren') ?> &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (count($activeTeasers) > 1): ?>
            <div style="display:flex;justify-content:center;gap:0.35rem;padding:0.35rem;background:var(--mnc-bar-bg);">
                <?php foreach ($activeTeasers as $idx => $ts): ?>
                    <button type="button" class="mnc-btn mnc-btn-sm" data-mnc-slide-btn="<?= $idx ?>" style="padding:0.1rem 0.45rem;font-size:0.75rem;"><?= $idx + 1 ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if ($mode === 'static_page' && $staticPage !== null): ?>
    <article class="mnc-classic-article">
        <div class="mnc-classic-bar">
            <h1><?= $e($staticPage['title']) ?></h1>
            <span class="mnc-classic-bar-meta"><?= $e(date('d.m.Y', max(1, (int)$staticPage['published_at']))) ?></span>
        </div>
        <div class="mnc-classic-article-body">
            <?= $frontpageStaticHtml ?? '' ?>
        </div>
    </article>
<?php else: ?>
<?php
$blocksOrder = is_array($frontpageBlocks ?? null) && $frontpageBlocks !== []
    ? $frontpageBlocks
    : ($mode === 'news_only' ? ['news'] : ['news', 'articles', 'forum', 'downloads']);
$pagesMap = is_array($frontpagePagesBySlug ?? null) ? $frontpagePagesBySlug : [];
$totalNewsCount = isset($totalNews) ? (int)$totalNews : count($latestNews);
$canAcp = isset($app) && $app->auth()->can('acp.access');
foreach ($blocksOrder as $blk):
    if ($blk === 'news' || $blk === 'news_latest'):
        $isSingleLatest = ($blk === 'news_latest');
        $newsBatch = $isSingleLatest ? array_slice($latestNews, 0, 1) : $latestNews;
?>
<?php if (!$isSingleLatest): ?>
<div class="mnc-news-hero">
    <div>
        <div class="mnc-news-hero-kicker">Community &middot; Aktuelle Meldungen</div>
        <h1>Newsübersicht</h1>
    </div>
    <div class="mnc-news-hero-pills">
        <span class="mnc-news-hpill"><?= $totalNewsCount ?> News</span>
        <a class="mnc-news-hpill" href="index.php?route=archive&amp;type=news">News-Archiv</a>
        <?php if ($config->getBool('content_submissions_enabled', true)): ?>
            <a class="mnc-news-hpill is-cta" href="index.php?route=submit">+ News einsenden</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($newsBatch === []): ?>
    <p class="mnc-muted" style="margin:0 0 1.25rem;">Noch keine News veröffentlicht. Verfassen Sie den ersten Beitrag im ACP unter „Inhalte“.</p>
<?php else: ?>
    <div class="mnc-classic-news-grid mnc-news-stack">
        <?php foreach ($newsBatch as $n): ?>
            <?php
            $nid = (int)$n['id'];
            $nComments = (int)($n['comment_count'] ?? 0);
            $nAuthorName = (string)($n['author_name'] ?? 'Redaktion');
            $nAuthorId = (int)($n['author_id'] ?? 0);
            $nAuthorRole = (string)($n['author_role_slug'] ?? 'user');
            $nMainAdm = !empty($n['author_is_main_admin']);
            $nBodyHtml = isset($n['body_html']) && is_string($n['body_html'])
                ? $n['body_html']
                : Bbcode::toHtml((string)($n['teaser'] ?: ($n['body'] ?? $n['excerpt'] ?? '')));
            ?>
            <article class="mnc-news-card">
                <div class="mnc-news-top">
                    <span>
                        News &raquo;
                        <?php if (!empty($n['is_pinned'])): ?><span class="mnc-pill mnc-pill-ok" style="font-size:0.68rem;padding:0.04rem 0.35rem;margin-right:0.2rem;">Top</span><?php endif; ?>
                        <a href="index.php?route=news&amp;id=<?= $nid ?>"><?= $e($n['title']) ?></a>
                    </span>
                    <span class="mnc-news-top-meta">
                        <span>(<?= (int)($n['views_count'] ?? 0) ?> mal gelesen)</span>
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
                $nRawTeaserImg = trim((string)($n['teaser_image'] ?? ''));
                $nHeaderImg = $nRawTeaserImg !== '' ? $nRawTeaserImg : trim((string)($n['category_image'] ?? ''));
                ?>
                <div class="mnc-news-sub">
                    <div>
                        <h2><a href="index.php?route=news&amp;id=<?= $nid ?>"><?= $e($n['title']) ?></a></h2>
                        <div class="mnc-news-byline">
                            Verfasst von <?= $statusColors->renderUsername($nAuthorName, $nAuthorRole, 'body', $nAuthorId > 0 ? 'index.php?route=profile&id=' . $nAuthorId : null, $nMainAdm) ?>
                            am <?= $e(date('d.m.Y – H:i', max(1, (int)$n['published_at']))) ?>
                        </div>
                    </div>
                    <?php if ($nHeaderImg !== ''): ?>
                        <a class="mnc-news-header-img" href="index.php?route=news" title="Newsarchiv">
                            <img src="<?= $e($nHeaderImg) ?>" alt="<?= $e((string)($n['category_title'] ?: $n['title'])) ?>">
                        </a>
                    <?php endif; ?>
                </div>
                <div class="mnc-news-body">
                    <div class="mnc-content-body"><?= $nBodyHtml ?></div>
                    <?php
                    $nSrcText = trim((string)($n['source_text'] ?? ''));
                    $nSrcName = trim((string)($n['source_name'] ?? ''));
                    $nSrcUrl = trim((string)($n['source_url'] ?? ''));
                    $nSrcParts = [];
                    if ($nSrcText !== '') {
                        foreach (preg_split('/\r?\n/', $nSrcText) ?: [] as $sl) {
                            $sl = trim($sl);
                            if ($sl === '') { continue; }
                            if (stripos($sl, '[url') !== false) {
                                $nSrcParts[] = Bbcode::toHtml($sl);
                            } elseif (preg_match('/^(.+?)\s*\|\s*(https?:\/\/\S+)$/i', $sl, $pm) === 1) {
                                $su = \MyNextCMS\Core\Security::sanitizeUrl(trim($pm[2]), false);
                                $nSrcParts[] = $su !== '' ? '<a href="' . $e($su) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e(trim($pm[1])) . '</a>' : $e($sl);
                            } elseif (preg_match('/^https?:\/\/\S+$/i', $sl) === 1) {
                                $su = \MyNextCMS\Core\Security::sanitizeUrl($sl, false);
                                $dp = (string)preg_replace('/^www\./i', '', (string)(parse_url($su, PHP_URL_HOST) ?? $su));
                                $nSrcParts[] = $su !== '' ? '<a href="' . $e($su) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($dp) . '</a>' : $e($sl);
                            } else {
                                $nSrcParts[] = '<span>' . $e($sl) . '</span>';
                            }
                        }
                    } elseif ($nSrcName !== '' || $nSrcUrl !== '') {
                        $dp = $nSrcName !== '' ? $nSrcName : (string)preg_replace('/^www\./i', '', (string)(parse_url($nSrcUrl, PHP_URL_HOST) ?? $nSrcUrl));
                        $nSrcParts[] = $nSrcUrl !== '' ? '<a href="' . $e($nSrcUrl) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($dp) . '</a>' : '<span>' . $e($dp) . '</span>';
                    }
                    if ($nSrcParts !== []):
                    ?>
                        <div class="mnc-news-source" style="margin-top:0.65rem;font-size:0.82rem;display:flex;flex-wrap:wrap;align-items:center;gap:0.35rem;">
                            <strong><?= count($nSrcParts) > 1 ? 'Quellen:' : 'Quelle:' ?></strong>
                            <?= implode(' <span class="mnc-muted">&middot;</span> ', $nSrcParts) ?>
                            <?= Icons::svg('external-link', 13) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($n['has_more'])): ?>
                        <p style="margin:0.5rem 0 0;"><a href="index.php?route=news&amp;id=<?= $nid ?>"><strong>Lesen Sie mehr &raquo;</strong></a></p>
                    <?php endif; ?>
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
    <?php if (!$isSingleLatest): ?>
    <div class="mnc-news-pager">
        <?php if (!empty($newsPaginationHtml)): ?>
            <?= (string)$newsPaginationHtml ?>
        <?php else: ?>
            <span><a href="index.php?route=news">Alle <?= $totalNewsCount ?> News ansehen &raquo;</a></span>
        <?php endif; ?>
        <a href="index.php?route=archive&amp;type=news">Newsarchiv</a>
    </div>
    <?php endif; ?>
<?php endif; ?>

<?php elseif ($blk === 'articles'): ?>
<?php if ($latestArticles !== []): ?>
    <?php foreach ($latestArticles as $a): ?>
        <?php
        $aRawImg = trim((string)($a['teaser_image'] ?? ''));
        $aHeaderImg = $aRawImg !== '' ? $aRawImg : trim((string)($a['category_image'] ?? ''));
        ?>
        <article class="mnc-classic-article">
            <div class="mnc-classic-bar">
                <h2><a href="index.php?route=articles&id=<?= (int)$a['id'] ?>"><?= $e($a['title']) ?></a></h2>
                <span class="mnc-classic-bar-meta">(<?= (int)($a['views_count'] ?? 0) ?> mal gelesen)</span>
            </div>
            <div class="mnc-classic-article-body">
                <?php if ($aHeaderImg !== ''): ?>
                    <a class="mnc-news-header-img" href="index.php?route=articles" style="float:right;margin:0 0 8px 12px;" title="Artikelarchiv">
                        <img src="<?= $e($aHeaderImg) ?>" alt="<?= $e((string)($a['category_title'] ?: $a['title'])) ?>">
                    </a>
                <?php endif; ?>
                <?= Bbcode::toHtml((string)($a['teaser'] !== '' && $a['teaser'] !== null ? $a['teaser'] : $a['body'])) ?>
                <div style="clear:both;"></div>
            </div>
        </article>
    <?php endforeach; ?>
<?php elseif ($mode !== 'news_only' && !$config->getBool('frontpage_welcome_enabled', false)): ?>
    <article class="mnc-classic-article">
        <div class="mnc-classic-bar">
            <h2>Willkommen bei <?= $e($config->getString('site_name', 'MyNextCMS')) ?></h2>
            <span class="mnc-classic-bar-meta">Grundpaket 1.0</span>
        </div>
        <div class="mnc-classic-article-body">
            <p>Willkommen in Ihrem frisch eingerichteten <strong>MyNextCMS 1.0</strong> Portal! Im Administrationsbereich (<a href="admin/index.php" target="_blank" rel="noopener">ACP</a>) können Sie ab sofort eigene News, Artikel, Downloads, Forenbereiche, Seitenboxen und optionale Plugins per 1 Klick verwalten.</p>
            <ul>
                <li><strong>Impressum &amp; Datenschutz pflegen:</strong> Unter <em>Konfiguration &rarr; Rechtliches</em>.</li>
                <li><strong>Design &amp; Banner anpassen:</strong> Unter <em>Konfiguration &rarr; Allgemein</em> oder direkt rechts in der Box <em>„… Ihr Design!“</em>.</li>
                <li><strong>Eigene Inhalte verfassen:</strong> Unter <em>Inhalte &rarr; Neuer Beitrag</em> (News, Artikel, Statische Seiten &amp; Downloads).</li>
            </ul>
        </div>
    </article>
<?php endif; ?>

<?php elseif ($blk === 'forum'): ?>
<?php if ($topics !== []): ?>
    <section class="mnc-classic-article">
        <div class="mnc-classic-bar">
            <h2><?= Icons::svg('message-square', 15) ?> Aktuelle Forenthemen</h2>
            <a class="mnc-classic-bar-meta" href="index.php?route=forum">Zum Forum &raquo;</a>
        </div>
        <div class="mnc-table-wrap">
            <table class="mnc-table mnc-home-forum-table">
                <thead><tr><th>Thema</th><th>Board</th><th>Antworten</th><th>Letzter Beitrag</th></tr></thead>
                <tbody>
                <?php foreach ($topics as $t): ?>
                    <?php
                    $aid = (int)($t['last_post_author_id'] ?: $t['author_id']);
                    $aname = (string)($t['last_post_author_name'] ?: $t['author_name'] ?: 'Mitglied');
                    $rcnt = (int)$t['replies_count'];
                    ?>
                    <tr>
                        <td class="mnc-hf-topic"><a href="index.php?route=forum-topic&id=<?= (int)$t['id'] ?>"><strong><?= $e($t['title']) ?></strong></a></td>
                        <td class="mnc-hf-board"><span class="mnc-hf-mob-pill"><?= $e($t['board_title']) ?></span></td>
                        <td class="mnc-hf-replies"><?= $rcnt ?><span class="mnc-hf-mob-lbl"> <?= $rcnt === 1 ? 'Antwort' : 'Antworten' ?></span></td>
                        <td class="mnc-hf-last" style="font-size:0.8rem;">
                            <span class="mnc-hf-mob-lbl">Letzter Beitrag: </span><?= $statusColors->renderUsername($aname, (string)($t['role_slug'] ?: 'user'), 'body', $aid > 0 ? 'index.php?route=profile&id=' . $aid : null, !empty($t['is_main_admin'])) ?>
                            &middot; <span class="mnc-muted"><?= date('d.m. H:i', max(1, (int)($t['last_post_at'] ?: $t['created_at']))) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php elseif ($blk === 'downloads'): ?>
<?php if ($latestDownloads !== []): ?>
    <section class="mnc-classic-article">
        <div class="mnc-classic-bar">
            <h2><?= Icons::svg('download', 15) ?> Neueste Downloads</h2>
            <a class="mnc-classic-bar-meta" href="index.php?route=downloads">Alle Downloads &raquo;</a>
        </div>
        <ul class="mnc-widget-list mnc-home-dl-list">
            <?php foreach ($latestDownloads as $d): ?>
                <li>
                    <a href="index.php?route=downloads&id=<?= (int)$d['id'] ?>"><?= $e($d['title']) ?></a>
                    <span class="mnc-muted mnc-home-dl-cnt">(<?= (int)$d['downloads_count'] ?>&times;)</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php elseif (str_starts_with($blk, 'page:')):
    $ps = substr($blk, 5);
    if (isset($pagesMap[$ps])): ?>
    <article class="mnc-classic-article">
        <div class="mnc-classic-bar">
            <h2><?= Icons::svg('file-text', 15) ?> <?= $e((string)$pagesMap[$ps]['title']) ?></h2>
        </div>
        <div class="mnc-classic-article-body"><?= (string)$pagesMap[$ps]['html'] ?></div>
    </article>
<?php endif; endif; endforeach; ?>
<?php endif; ?>
<?php if ($homeBottom !== ''): ?>
    <section class="mnc-card" style="margin-top:0.85rem;"><?= $homeBottom ?></section>
<?php endif; ?>
