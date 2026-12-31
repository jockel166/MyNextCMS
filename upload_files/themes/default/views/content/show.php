<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Config|null $config */
/** @var array<string, mixed> $item */
/** @var string $routeSlug */
/** @var string $sectionHeading */
/** @var string $bodyHtml */
/** @var array{avg: float, count: int, user_rating: int} $ratingSummary */
/** @var list<array<string, mixed>> $attachments */
/** @var list<array<string, mixed>> $comments */
/** @var bool $canComment */
/** @var bool $canModerate */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
$ratingSummary = $ratingSummary ?? ['avg' => 0.0, 'count' => 0, 'user_rating' => 0];
$currentReturnUrl = 'index.php?route=' . $routeSlug . '&id=' . (int)$item['id'];
$cType = (string)($item['content_type'] ?? 'news');
$typeBadge = match ($cType) { 'article' => 'ARTIKEL', 'download' => 'DOWNLOAD', default => 'NEWS' };
$archiveLabel = match ($cType) { 'article' => 'Artikelarchiv', 'download' => 'Downloadarchiv', default => 'Newsarchiv' };
$canAcp = isset($auth) && $auth->can('acp.access');
$isDownload = ($cType === 'download');
$isArticle = ($cType === 'article');
$displayCatName = trim((string)($item['root_category_title'] ?? '')) ?: trim((string)($item['category_title'] ?? ''));
$dlBytes = (int)($item['download_size'] ?? 0);
$dlSizeLabel = $dlBytes >= 1048576
    ? number_format($dlBytes / 1048576, 1, ',', '.') . ' MB'
    : ($dlBytes > 0 ? number_format($dlBytes / 1024, 1, ',', '.') . ' KB' : 'Externer Link');
$dlHost = '';
if (!empty($item['external_url'])) {
    $dlHost = (string)(parse_url((string)$item['external_url'], PHP_URL_HOST) ?? '');
}
if ($dlHost === '') {
    $dlHost = (string)($_SERVER['HTTP_HOST'] ?? 'Server');
}
$dlHasFile = $isDownload && ((string)$item['download_file'] !== '' || (string)$item['external_url'] !== '');
$reqDlTerms = !empty($item['require_dl_terms']) || (isset($config) && $config->getBool('download_require_terms', false));
$dlTermsText = isset($config) ? trim($config->getString('download_terms_text', '')) : '';
?>
<div class="mnc-p2-hero">
    <div class="mnc-p2-hero-top">
        <div>
            <div class="mnc-p2-kicker"><?= $e($isDownload ? 'DOWNLOAD' : strtoupper($sectionHeading)) ?><?= $displayCatName !== '' ? ' &middot; ' . $e($displayCatName) : '' ?></div>
            <h1><?= $e((string)$item['title']) ?></h1>
        </div>
        <div class="mnc-p2-pills">
            <?php if ($isDownload): ?>
                <span class="mnc-p2-pill is-stat"><?= (int)$item['downloads_count'] ?> Downloads</span>
                <span class="mnc-p2-pill is-stat"><?= $e($dlSizeLabel) ?></span>
                <a class="mnc-p2-pill" href="index.php?route=downloads">&larr; Alle Downloads</a>
            <?php elseif ($isArticle): ?>
                <span class="mnc-p2-pill is-stat"><?= (int)$item['views_count'] ?> Aufrufe</span>
                <?php if ((int)$ratingSummary['count'] > 0): ?>
                    <span class="mnc-p2-pill is-stat">&#9733; <?= $e(number_format((float)$ratingSummary['avg'], 1, ',', '.')) ?> / 5</span>
                <?php endif; ?>
                <a class="mnc-p2-pill" href="index.php?route=articles">&larr; Alle Artikel</a>
                <?php if (!array_key_exists('allow_print', $item) || !empty($item['allow_print'])): ?>
                    <a class="mnc-p2-pill" href="<?= $e($currentReturnUrl) ?>&amp;print=1" target="_blank" rel="noopener">Druckansicht</a>
                <?php endif; ?>
            <?php else: ?>
                <span class="mnc-p2-pill is-stat"><?= (int)$item['views_count'] ?> Aufrufe</span>
                <a class="mnc-p2-pill" href="index.php?route=<?= $e($routeSlug) ?>">&larr; Alle <?= $e($sectionHeading) ?></a>
                <a class="mnc-p2-pill" href="index.php?route=archive&amp;type=<?= $e($cType) ?>"><?= $e($archiveLabel) ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($isDownload): ?>
<!-- 1:1 Download-Detailkarte mit rechter Download-Infos-Sidebar (Screenshot 12-34-54) -->
<?php
$dlCatId = (int)($item['category_id'] ?? 0);
$dlCatHref = $dlCatId > 0 ? ('index.php?route=downloads&cat=' . $dlCatId) : 'index.php?route=downloads';
$dlRawTeaser = trim((string)($item['teaser_image'] ?? ''));
$dlCatImg = trim((string)($item['category_image'] ?? ''));
$teaserIsCatIcon = $dlRawTeaser !== '' && (
    ($dlCatImg !== '' && basename($dlRawTeaser) === basename($dlCatImg))
    || str_contains($dlRawTeaser, '/catimages/')
    || preg_match('/_icon\.(?:jpg|jpeg|png|gif|webp)$/i', basename($dlRawTeaser)) === 1
);
if (!$teaserIsCatIcon && $dlRawTeaser !== '' && defined('MNC_ROOT')) {
    $teaserDisk = MNC_ROOT . '/' . ltrim(str_replace('\\', '/', $dlRawTeaser), '/');
    if (is_file($teaserDisk)) {
        $tDim = @getimagesize($teaserDisk);
        if (is_array($tDim) && (int)($tDim[0] ?? 0) > 0 && (int)$tDim[0] < 240) {
            $teaserIsCatIcon = true;
        }
    }
}
$dlLeftIcon = $teaserIsCatIcon ? $dlRawTeaser : $dlCatImg;
$dlRightIcon = $dlCatImg !== '' ? $dlCatImg : ($teaserIsCatIcon ? $dlRawTeaser : '');
?>
<article class="mnc-lnk-card" style="margin-bottom:10px;">
    <div class="mnc-lnk-head">
        <div class="mnc-lnk-head-l">
            <a href="index.php?route=downloads">Downloads</a>
            <?php if ($displayCatName !== ''): ?>
                &raquo; <a href="<?= $e($dlCatHref) ?>"><?= $e($displayCatName) ?></a>
            <?php endif; ?>
            &raquo; <?= $e((string)$item['title']) ?>
        </div>
        <div class="mnc-lnk-head-r">Download-Infos</div>
    </div>

    <div class="mnc-lnk-body">
        <div class="mnc-lnk-main">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:10px;">
                <div style="display:flex;align-items:flex-start;gap:10px;min-width:0;flex:1;">
                    <?php if ($dlLeftIcon !== ''): ?>
                        <div class="mnc-news-cat-icon" style="margin-top:0;flex-shrink:0;">
                            <img src="<?= $e($dlLeftIcon) ?>" alt="<?= $e($displayCatName ?: (string)$item['title']) ?>" style="max-width:48px;max-height:48px;">
                        </div>
                    <?php endif; ?>
                    <div style="min-width:0;flex:1;">
                        <h2 style="margin:0 0 2px;font-size:1.05rem;font-weight:800;"><?= $e((string)$item['title']) ?></h2>
                        <div class="mnc-muted" style="font-size:0.76rem;">
                            Verfasst von <?= $statusColors->renderUsername(
                                (string)($item['author_name'] ?: 'Redaktion'),
                                (string)($item['author_role_slug'] ?: 'user'),
                                'body',
                                (int)$item['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$item['author_id'] : null,
                                !empty($item['author_is_main_admin'])
                            ) ?> am <?= $e(date('d.m.Y – H:i', max(1, (int)$item['published_at']))) ?> Uhr
                        </div>
                    </div>
                </div>
                <?php if ($dlRightIcon !== ''): ?>
                    <a class="mnc-news-header-img" href="index.php?route=downloads" title="Downloadarchiv">
                        <img src="<?= $e($dlRightIcon) ?>" alt="<?= $e($displayCatName ?: 'Download') ?>" style="max-width:48px;max-height:48px;">
                    </a>
                <?php endif; ?>
            </div>

            <div class="mnc-content-body"><?= $bodyHtml ?></div>

            <?php
            $dlGalleryShots = [];
            $seenShotSrcs = [];
            if ($dlRawTeaser !== '' && !$teaserIsCatIcon) {
                $seenShotSrcs[$dlRawTeaser] = true;
                $dlGalleryShots[] = ['src' => $dlRawTeaser, 'title' => (string)$item['title'] . ' – Vorschau'];
            }
            foreach ($attachments as $att) {
                if (!empty($att['is_image'])) {
                    $sPath = (string)$att['stored_name'];
                    if ($sPath !== '' && !isset($seenShotSrcs[$sPath])) {
                        $seenShotSrcs[$sPath] = true;
                        $dlGalleryShots[] = ['src' => $sPath, 'title' => (string)$att['original_name']];
                    }
                }
            }
            ?>
            <?php if ($dlGalleryShots !== []): ?>
                <section class="mnc-dl-shots-wrap">
                    <h3><?= Icons::svg('image', 15) ?> Screenshots &amp; Vorschau (<?= count($dlGalleryShots) ?>)</h3>
                    <div class="mnc-dl-shots-grid">
                        <?php foreach ($dlGalleryShots as $shot): ?>
                            <a href="<?= $e($shot['src']) ?>" data-mnc-lightbox="1" title="<?= $e($shot['title']) ?>" class="mnc-dl-shot-item">
                                <img src="<?= $e($shot['src']) ?>" alt="<?= $e($shot['title']) ?>" loading="lazy">
                                <span><?= $e($shot['title']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <aside class="mnc-lnk-info">
            <?php if ($dlHasFile && !$reqDlTerms): ?>
                <form method="post" action="index.php?route=download-file" style="margin:0;">
                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                    <button type="submit" class="mnc-lnk-go-badge" style="cursor:pointer;" title="Download starten (<?= $e($dlSizeLabel) ?>)"><?= Icons::svg('download', 22) ?></button>
                </form>
            <?php elseif ($dlHasFile): ?>
                <a class="mnc-lnk-go-badge" href="index.php?route=download-file&amp;id=<?= (int)$item['id'] ?>" title="Zum Download (Nutzungsbedingungen)"><?= Icons::svg('download', 22) ?></a>
            <?php else: ?>
                <span class="mnc-lnk-go-badge" title="Keine Datei hinterlegt" style="opacity:.5;"><?= Icons::svg('download', 22) ?></span>
            <?php endif; ?>

            <div class="mnc-lnk-info-rows">
                <div class="mnc-lnk-info-row"><span><strong><?= $e($dlSizeLabel) ?></strong> Größe</span> <?= Icons::svg('database', 12) ?></div>
                <div class="mnc-lnk-info-row"><span><strong><?= (int)$item['downloads_count'] ?></strong> &times; geladen</span> <?= Icons::svg('download', 12) ?></div>
                <?php if ($canAcp): ?>
                    <div class="mnc-lnk-info-row">
                        <form method="post" action="admin/index.php?route=contents" style="display:inline-flex;align-items:center;gap:5px;margin:0;" onsubmit="return confirm('Diesen Download wirklich dauerhaft löschen?');">
                            <input type="hidden" name="content_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" style="background:none;border:0;padding:0;cursor:pointer;color:var(--mnc-primary);font:inherit;display:inline-flex;align-items:center;gap:5px;">Download löschen <?= Icons::svg('delete-circle', 13) ?></button>
                        </form>
                    </div>
                    <div class="mnc-lnk-info-row"><a href="admin/index.php?route=content-edit&amp;id=<?= (int)$item['id'] ?>" target="_blank" rel="noopener">Download bearbeiten</a> <?= Icons::svg('settings', 13) ?></div>
                <?php endif; ?>
                <div class="mnc-lnk-info-row"><a href="index.php?route=suggest">Download empfehlen</a> <?= Icons::svg('mail', 12) ?></div>
                <?php if (!isset($config) || $config->getBool('content_submissions_enabled', true)): ?>
                    <div class="mnc-lnk-info-row"><a href="index.php?route=submit&amp;type=download">Download einsenden</a> <?= Icons::svg('upload', 12) ?></div>
                <?php endif; ?>
                <?php if (!isset($canReportBroken) || $canReportBroken): ?>
                    <div class="mnc-lnk-info-row">
                        <details style="width:100%;text-align:right;">
                            <summary style="cursor:pointer;list-style:none;color:var(--mnc-primary);font-weight:600;">Download defekt <?= Icons::svg('alert-triangle', 12) ?></summary>
                            <form method="post" action="index.php?route=report-broken" class="mnc-form" style="margin-top:5px;text-align:left;gap:4px;">
                                <input type="hidden" name="scope" value="download">
                                <input type="hidden" name="target_id" value="<?= (int)$item['id'] ?>">
                                <input type="hidden" name="return_url" value="<?= $e($currentReturnUrl) ?>">
                                <input type="text" name="reason" maxlength="300" placeholder="Grund (404 / beschädigt)…" required style="font-size:0.72rem;padding:3px 5px;">
                                <?php if (($brokenCaptchaMode ?? 'none') === 'word'): ?>
                                    <input type="text" name="broken_word_captcha" maxlength="80" required placeholder="Sicherheitswort" style="font-size:0.72rem;padding:3px 5px;">
                                <?php elseif (($brokenCaptchaMode ?? 'none') === 'standard' && !empty($brokenCaptchaHtml)): ?>
                                    <?= (string)$brokenCaptchaHtml ?>
                                <?php endif; ?>
                                <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm" style="font-size:0.7rem;padding:2px 7px;">Melden</button>
                            </form>
                        </details>
                    </div>
                <?php endif; ?>
                <?php if (!empty($item['allow_comments'])): ?>
                    <div class="mnc-lnk-info-row"><a href="#comments" data-mnc-open-comments="1"><?= count($comments) ?> Kommentare</a> <?= Icons::svg('message-square', 12) ?></div>
                <?php endif; ?>
            </div>

            <?php if ($cType !== 'news' && (!array_key_exists('allow_rating', $item) || !empty($item['allow_rating']))): ?>
                <form method="post" action="index.php?route=rate-item" class="mnc-lnk-rate-form mnc-p2-rate-bar" style="padding:5px 0 0;border:0;border-top:1px solid var(--mnc-border);background:transparent;margin:4px 0 0;">
                    <input type="hidden" name="scope" value="content">
                    <input type="hidden" name="target_id" value="<?= (int)$item['id'] ?>">
                    <input type="hidden" name="return_url" value="<?= $e($currentReturnUrl) ?>">
                    <select name="rating" aria-label="Bewerten">
                        <option value="5">5 &#9733;</option>
                        <option value="4">4 &#9733;</option>
                        <option value="3">3 &#9733;</option>
                        <option value="2">2 &#9733;</option>
                        <option value="1">1 &#9733;</option>
                    </select>
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" style="padding:2px 8px;font-size:0.72rem;">Go</button>
                </form>
                <div class="mnc-muted" style="font-size:0.7rem;line-height:1.25;">
                    Wertung &Oslash; <strong><?= (int)$ratingSummary['count'] > 0 ? $e(number_format((float)$ratingSummary['avg'], 2, ',', '.')) : '0,00' ?></strong><br>
                    <?= (int)$ratingSummary['count'] ?> Stimme(n)
                </div>
            <?php endif; ?>

            <?php if ($dlHasFile): ?>
                <div style="width:100%;margin-top:6px;padding-top:6px;border-top:1px solid var(--mnc-border);">
                    <div class="mnc-muted" style="font-size:0.7rem;font-weight:700;margin-bottom:4px;">Downloadserver</div>
                    <?php if (!$reqDlTerms): ?>
                        <form method="post" action="index.php?route=download-file" style="margin:0;">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" style="width:100%;padding:4px 6px;border:1px solid var(--mnc-border);border-radius:4px;background:var(--mnc-surface);color:var(--mnc-primary);font:inherit;font-size:0.72rem;font-weight:700;word-break:break-all;cursor:pointer;">
                                <?= $e($dlHost) ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="index.php?route=download-file&amp;id=<?= (int)$item['id'] ?>" style="display:block;padding:4px 6px;border:1px solid var(--mnc-border);border-radius:4px;background:var(--mnc-surface);font-size:0.72rem;font-weight:700;word-break:break-all;">
                            <?= $e($dlHost) ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            $dlThumbs = [];
            $seenThumbSrcs = [];
            foreach ($attachments as $att) {
                if (!empty($att['is_image'])) {
                    $tSrc = (string)$att['stored_name'];
                    if ($tSrc !== '' && !isset($seenThumbSrcs[$tSrc])) {
                        $seenThumbSrcs[$tSrc] = true;
                        $dlThumbs[] = ['src' => $tSrc, 'title' => (string)$att['original_name']];
                    }
                }
            }
            if ($dlRawTeaser !== '' && !$teaserIsCatIcon && !isset($seenThumbSrcs[$dlRawTeaser])) {
                $seenThumbSrcs[$dlRawTeaser] = true;
                $dlThumbs[] = ['src' => $dlRawTeaser, 'title' => (string)$item['title'] . ' – Vorschau'];
            }
            ?>
            <?php if ($dlThumbs !== []): ?>
                <div style="width:100%;margin-top:6px;padding-top:6px;border-top:1px solid var(--mnc-border);">
                    <div class="mnc-muted" style="font-size:0.7rem;font-weight:700;margin-bottom:5px;">Bilder zu diesem Download</div>
                    <div style="display:flex;flex-direction:column;gap:6px;align-items:center;">
                        <?php foreach ($dlThumbs as $th): ?>
                            <a href="<?= $e($th['src']) ?>" data-mnc-lightbox="1" title="<?= $e($th['title']) ?>">
                                <img src="<?= $e($th['src']) ?>" alt="<?= $e($th['title']) ?>" style="max-width:136px;max-height:170px;width:auto;height:auto;border-radius:4px;border:1px solid var(--mnc-border);display:block;">
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <div class="mnc-lnk-foot">
        <?php if (!array_key_exists('allow_print', $item) || !empty($item['allow_print'])): ?>
            <a href="<?= $e($currentReturnUrl) ?>&amp;print=1" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:5px;"><?= Icons::svg('printer', 14) ?> Druckbare Version</a>
        <?php else: ?>
            <span></span>
        <?php endif; ?>
        <a href="#top" style="display:inline-flex;align-items:center;gap:4px;">Seitenanfang <?= Icons::svg('arrow-up', 12) ?></a>
    </div>
</article>

<div style="padding:8px 11px;border:1px solid var(--mnc-border);border-left:3px solid #2563eb;border-radius:6px;background:color-mix(in srgb, #2563eb 6%, var(--mnc-surface));font-size:0.76rem;margin-bottom:10px;">
    <strong>Hinweis (Downloadbedingungen):</strong>
    <?= $dlTermsText !== '' ? nl2br($e($dlTermsText)) : 'Mit dem Herunterladen bestätige ich, dass die bereitgestellten Dateien ausschließlich privat und auf eigene Verantwortung genutzt werden.' ?>
</div>
<?php elseif ($isArticle): ?>
<!-- 1:1 Artikel-Detailkarte mit rechter Artikel-Infos-Sidebar -->
<?php
$artRawTeaser = trim((string)($item['teaser_image'] ?? ''));
$artHeaderImg = $artRawTeaser !== '' ? $artRawTeaser : trim((string)($item['category_image'] ?? ''));

$artSrcParts = [];
$artSrcText = trim((string)($item['source_text'] ?? ''));
$artSrcName = trim((string)($item['source_name'] ?? ''));
$artSrcUrl = trim((string)($item['source_url'] ?? ''));
if ($artSrcText !== '') {
    foreach (preg_split('/\r?\n/', $artSrcText) ?: [] as $sl) {
        $sl = trim($sl);
        if ($sl === '') { continue; }
        if (stripos($sl, '[url') !== false) {
            $artSrcParts[] = Bbcode::toHtml($sl);
        } elseif (preg_match('/^(.+?)\s*\|\s*(https?:\/\/\S+)$/i', $sl, $pm) === 1) {
            $su = \MyNextCMS\Core\Security::sanitizeUrl(trim($pm[2]), false);
            $artSrcParts[] = $su !== '' ? '<a href="' . $e($su) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e(trim($pm[1])) . '</a>' : $e($sl);
        } elseif (preg_match('/^https?:\/\/\S+$/i', $sl) === 1) {
            $su = \MyNextCMS\Core\Security::sanitizeUrl($sl, false);
            $dp = (string)preg_replace('/^www\./i', '', (string)(parse_url($su, PHP_URL_HOST) ?? $su));
            $artSrcParts[] = $su !== '' ? '<a href="' . $e($su) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($dp) . '</a>' : $e($sl);
        } else {
            $artSrcParts[] = '<span>' . $e($sl) . '</span>';
        }
    }
} elseif ($artSrcName !== '' || $artSrcUrl !== '') {
    $dp = $artSrcName !== '' ? $artSrcName : (string)preg_replace('/^www\./i', '', (string)(parse_url($artSrcUrl, PHP_URL_HOST) ?? $artSrcUrl));
    $artSrcParts[] = $artSrcUrl !== '' ? '<a href="' . $e($artSrcUrl) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($dp) . '</a>' : '<span>' . $e($dp) . '</span>';
}
?>
<article class="mnc-lnk-card" style="margin-bottom:10px;">
    <div class="mnc-lnk-head">
        <div class="mnc-lnk-head-l">
            <a href="index.php?route=articles">Artikel</a>
            <?php if ($displayCatName !== ''): ?>
                &raquo; <?= $e($displayCatName) ?>
            <?php endif; ?>
            &raquo; <?= $e((string)$item['title']) ?>
        </div>
        <div class="mnc-lnk-head-r">Artikel-Infos</div>
    </div>

    <div class="mnc-lnk-body">
        <div class="mnc-lnk-main">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:12px;">
                <div style="min-width:0;flex:1;">
                    <h2 style="margin:0 0 2px;font-size:1.05rem;font-weight:800;"><?= $e((string)$item['title']) ?></h2>
                    <div class="mnc-muted" style="font-size:0.76rem;">
                        Verfasst von <?= $statusColors->renderUsername(
                            (string)($item['author_name'] ?: 'Redaktion'),
                            (string)($item['author_role_slug'] ?: 'user'),
                            'body',
                            (int)$item['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$item['author_id'] : null,
                            !empty($item['author_is_main_admin'])
                        ) ?> am <?= $e(date('d.m.Y – H:i', max(1, (int)$item['published_at']))) ?> Uhr
                    </div>
                </div>
                <?php if ($artHeaderImg !== ''): ?>
                    <a class="mnc-news-header-img" href="index.php?route=articles" title="Artikelarchiv">
                        <img src="<?= $e($artHeaderImg) ?>" alt="<?= $e($displayCatName ?: (string)$item['title']) ?>">
                    </a>
                <?php endif; ?>
            </div>

            <div class="mnc-content-body"><?= $bodyHtml ?></div>

            <?php if ($artSrcParts !== []): ?>
                <div style="margin-top:1rem;font-size:0.82rem;display:flex;flex-wrap:wrap;align-items:center;gap:0.35rem;">
                    <strong><?= count($artSrcParts) > 1 ? 'Quellen:' : 'Quelle:' ?></strong>
                    <?= implode(' <span class="mnc-muted">&middot;</span> ', $artSrcParts) ?>
                    <?= Icons::svg('external-link', 13) ?>
                </div>
            <?php endif; ?>

            <?php if ($attachments !== [] && (string)($item['attachment_display_mode'] ?? 'gallery') !== 'inline_only'): ?>
                <hr class="mnc-divider">
                <h3 style="margin:0 0 0.6rem;font-size:0.95rem;"><?= Icons::svg('folder', 15) ?> Dateianhänge (<?= count($attachments) ?>)</h3>
                <div class="mnc-grid-3">
                    <?php foreach ($attachments as $att): ?>
                        <div class="mnc-member-card" style="flex-direction:column;align-items:flex-start;">
                            <?php if (!empty($att['is_image'])): ?>
                                <a href="<?= $e($att['stored_name']) ?>" data-mnc-lightbox="1" title="<?= $e($att['original_name']) ?>">
                                    <img class="mnc-bb-img" src="<?= $e($att['stored_name']) ?>" alt="<?= $e($att['original_name']) ?>" style="max-height:140px;">
                                </a>
                            <?php endif; ?>
                            <a href="<?= $e($att['stored_name']) ?>" target="_blank" rel="noopener"><?= $e($att['original_name']) ?></a>
                            <small class="mnc-muted"><?= round(((int)$att['file_size']) / 1024, 1) ?> KB</small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <aside class="mnc-lnk-info">
            <div class="mnc-lnk-info-rows">
                <?php if ($canAcp): ?>
                    <div class="mnc-lnk-info-row">
                        <form method="post" action="admin/index.php?route=contents" style="display:inline-flex;align-items:center;gap:5px;margin:0;" onsubmit="return confirm('Diesen Artikel wirklich dauerhaft löschen?');">
                            <input type="hidden" name="content_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" style="background:none;border:0;padding:0;cursor:pointer;color:var(--mnc-primary);font:inherit;display:inline-flex;align-items:center;gap:5px;">Artikel löschen <?= Icons::svg('delete-circle', 13) ?></button>
                        </form>
                    </div>
                    <div class="mnc-lnk-info-row"><a href="admin/index.php?route=content-edit&amp;id=<?= (int)$item['id'] ?>" target="_blank" rel="noopener">Artikel bearbeiten</a> <?= Icons::svg('settings', 13) ?></div>
                <?php endif; ?>
                <div class="mnc-lnk-info-row"><a href="index.php?route=suggest">Artikel empfehlen</a> <?= Icons::svg('mail', 13) ?></div>
                <?php if (!isset($config) || $config->getBool('content_submissions_enabled', true)): ?>
                    <div class="mnc-lnk-info-row"><a href="index.php?route=submit&amp;type=article">Artikel einsenden</a> <?= Icons::svg('upload', 13) ?></div>
                <?php endif; ?>
                <?php if (!empty($item['allow_comments'])): ?>
                    <div class="mnc-lnk-info-row"><a href="#comments" data-mnc-open-comments="1"><?= count($comments) ?> Kommentare</a> <?= Icons::svg('message-square', 13) ?></div>
                <?php endif; ?>
                <?php if (!array_key_exists('allow_print', $item) || !empty($item['allow_print'])): ?>
                    <div class="mnc-lnk-info-row"><a href="<?= $e($currentReturnUrl) ?>&amp;export=pdf" target="_blank" rel="noopener">Browser PDF</a> <?= Icons::svg('file-pdf', 14) ?></div>
                    <div class="mnc-lnk-info-row"><a href="<?= $e($currentReturnUrl) ?>&amp;export=pdf_download">PDF Download</a> <?= Icons::svg('file-pdf-download', 14) ?></div>
                <?php endif; ?>
            </div>

            <?php if (!array_key_exists('allow_rating', $item) || !empty($item['allow_rating'])): ?>
                <form method="post" action="index.php?route=rate-item" class="mnc-lnk-rate-form mnc-p2-rate-bar" style="padding:6px 0 0;border:0;border-top:1px solid var(--mnc-border);background:transparent;margin:6px 0 0;">
                    <input type="hidden" name="scope" value="content">
                    <input type="hidden" name="target_id" value="<?= (int)$item['id'] ?>">
                    <input type="hidden" name="return_url" value="<?= $e($currentReturnUrl) ?>">
                    <select name="rating" aria-label="Bewerten">
                        <option value="5">5 &#9733;</option>
                        <option value="4">4 &#9733;</option>
                        <option value="3">3 &#9733;</option>
                        <option value="2">2 &#9733;</option>
                        <option value="1">1 &#9733;</option>
                    </select>
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" style="padding:2px 8px;font-size:0.72rem;">Go</button>
                </form>
                <div class="mnc-muted" style="font-size:0.7rem;line-height:1.25;">
                    Wertung &Oslash; <strong><?= (int)$ratingSummary['count'] > 0 ? $e(number_format((float)$ratingSummary['avg'], 2, ',', '.')) : '0,00' ?></strong><br>
                    <?= (int)$ratingSummary['count'] ?> Stimme(n)
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <div class="mnc-lnk-foot">
        <?php if (!array_key_exists('allow_print', $item) || !empty($item['allow_print'])): ?>
            <a href="<?= $e($currentReturnUrl) ?>&amp;print=1" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:5px;"><?= Icons::svg('printer', 14) ?> Druckbare Version</a>
        <?php else: ?>
            <span></span>
        <?php endif; ?>
        <a href="#top" style="display:inline-flex;align-items:center;gap:4px;">Seitenanfang <?= Icons::svg('arrow-up', 12) ?></a>
    </div>
</article>
<?php else: ?>
<article class="mnc-p2-panel">
    <div class="mnc-p2-panel-hd">
        <span>
            <?= $e($sectionHeading) ?> &raquo; <?= $e((string)$item['title']) ?>
        </span>
        <span class="mnc-news-top-meta mnc-news-admin-acts mnc-muted" style="font-size:0.75rem;font-weight:600;gap:6px;">
            <span>(<?= (int)$item['views_count'] ?> mal gelesen)</span>
            <?php if ($canAcp): ?>
                <a href="admin/index.php?route=content-edit&amp;id=<?= (int)$item['id'] ?>" target="_blank" rel="noopener" title="Im ACP bearbeiten"><?= Icons::svg('settings', 15) ?></a>
                <form method="post" action="admin/index.php?route=contents" class="mnc-nav-inline-form" onsubmit="return confirm('Diesen Inhalt wirklich dauerhaft löschen?');">
                    <input type="hidden" name="content_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                    <button type="submit" title="Inhalt löschen" style="background:none;border:0;cursor:pointer;"><?= Icons::svg('delete-circle', 15) ?></button>
                </form>
            <?php endif; ?>
        </span>
    </div>

    <div class="mnc-p2-panel-bd">
        <?php
        $rawTeaserImg = trim((string)($item['teaser_image'] ?? ''));
        $catImg = trim((string)($item['category_image'] ?? ''));
        $headerImg = $rawTeaserImg !== '' ? $rawTeaserImg : ($catImg !== '' ? $catImg : ($cType === 'news' ? 'assets/catimages/cat-news.svg' : ''));
        ?>
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:0.85rem;">
            <div style="min-width:0;flex:1;">
                <h2 style="margin:0 0 2px;font-size:1.05rem;font-weight:800;"><?= $e((string)$item['title']) ?></h2>
                <div class="mnc-muted" style="font-size:0.76rem;">
                    Verfasst von <?= $statusColors->renderUsername(
                        (string)($item['author_name'] ?: 'Redaktion'),
                        (string)($item['author_role_slug'] ?: 'user'),
                        'body',
                        (int)$item['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$item['author_id'] : null,
                        !empty($item['author_is_main_admin'])
                    ) ?> am <?= $e(date('d.m.Y – H:i', max(1, (int)$item['published_at']))) ?>
                </div>
            </div>
            <?php if ($headerImg !== ''): ?>
                <?php $hdrArchRoute = $cType === 'news' ? 'news' : $routeSlug; ?>
                <a class="mnc-news-header-img" href="index.php?route=<?= $e($hdrArchRoute) ?>" title="<?= $e($archiveLabel) ?>">
                    <img src="<?= $e($headerImg) ?>" alt="<?= $e((string)($item['category_title'] ?: $item['title'])) ?>">
                </a>
            <?php endif; ?>
        </div>

        <div class="mnc-content-body"><?= $bodyHtml ?></div>

        <?php
        $rawSourceText = trim((string)($item['source_text'] ?? ''));
        $extSourceName = trim((string)($item['source_name'] ?? ''));
        $extSourceUrl = trim((string)($item['source_url'] ?? ''));
        $sourceRenderedParts = [];
        if ($rawSourceText !== '') {
            $srcLines = preg_split('/\r?\n/', $rawSourceText) ?: [];
            foreach ($srcLines as $srcLine) {
                $line = trim($srcLine);
                if ($line === '') {
                    continue;
                }
                if (stripos($line, '[url') !== false) {
                    $sourceRenderedParts[] = Bbcode::toHtml($line);
                } elseif (preg_match('/^(.+?)\s*\|\s*(https?:\/\/\S+)$/i', $line, $pm) === 1) {
                    $safeU = \MyNextCMS\Core\Security::sanitizeUrl(trim($pm[2]), false);
                    $sourceRenderedParts[] = $safeU !== ''
                        ? '<a href="' . $e($safeU) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e(trim($pm[1])) . ' &nearr;</a>'
                        : $e($line);
                } elseif (preg_match('/^https?:\/\/\S+$/i', $line) === 1) {
                    $safeU = \MyNextCMS\Core\Security::sanitizeUrl($line, false);
                    $disp = (string)preg_replace('/^www\./i', '', (string)(parse_url($safeU, PHP_URL_HOST) ?? $safeU));
                    $sourceRenderedParts[] = $safeU !== ''
                        ? '<a href="' . $e($safeU) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($disp) . ' &nearr;</a>'
                        : $e($line);
                } else {
                    $sourceRenderedParts[] = '<span>' . $e($line) . '</span>';
                }
            }
        } elseif ($extSourceName !== '' || $extSourceUrl !== '') {
            $displaySource = $extSourceName !== ''
                ? $extSourceName
                : (string)preg_replace('/^www\./i', '', (string)(parse_url($extSourceUrl, PHP_URL_HOST) ?? $extSourceUrl));
            $sourceRenderedParts[] = $extSourceUrl !== ''
                ? '<a href="' . $e($extSourceUrl) . '" target="_blank" rel="noopener noreferrer nofollow">' . $e($displaySource) . ' &nearr;</a>'
                : '<span>' . $e($displaySource) . '</span>';
        }
        if ($sourceRenderedParts !== []):
        ?>
            <div style="margin-top:0.9rem;font-size:0.82rem;display:flex;flex-wrap:wrap;align-items:center;gap:0.35rem;">
                <strong><?= count($sourceRenderedParts) > 1 ? 'Quellen:' : 'Quelle:' ?></strong>
                <?= implode(' <span class="mnc-muted">&middot;</span> ', $sourceRenderedParts) ?>
                <?= Icons::svg('external-link', 13) ?>
            </div>
        <?php endif; ?>

        <?php if ($attachments !== [] && (string)($item['attachment_display_mode'] ?? 'gallery') !== 'inline_only'): ?>
            <hr class="mnc-divider">
            <h3 style="margin:0 0 0.6rem;font-size:0.95rem;"><?= Icons::svg('folder', 15) ?> Dateianhänge (<?= count($attachments) ?>)</h3>
            <div class="mnc-grid-3">
                <?php foreach ($attachments as $att): ?>
                    <div class="mnc-member-card" style="flex-direction:column;align-items:flex-start;">
                        <?php if (!empty($att['is_image'])): ?>
                            <a href="<?= $e($att['stored_name']) ?>" data-mnc-lightbox="1" title="<?= $e($att['original_name']) ?>">
                                <img class="mnc-bb-img" src="<?= $e($att['stored_name']) ?>" alt="<?= $e($att['original_name']) ?>" style="max-height:140px;">
                            </a>
                        <?php endif; ?>
                        <a href="<?= $e($att['stored_name']) ?>" target="_blank" rel="noopener"><?= $e($att['original_name']) ?></a>
                        <small class="mnc-muted"><?= round(((int)$att['file_size']) / 1024, 1) ?> KB</small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="mnc-p2-panel-ft">
        <span class="mnc-news-foot-tools">
            <?php if (!array_key_exists('allow_print', $item) || !empty($item['allow_print'])): ?>
                <a href="<?= $e($currentReturnUrl) ?>&amp;export=pdf" target="_blank" rel="noopener" title="Im Browser als PDF anzeigen"><?= Icons::svg('file-pdf', 16) ?></a>
                <a href="<?= $e($currentReturnUrl) ?>&amp;export=pdf_download" title="Als PDF herunterladen"><?= Icons::svg('file-pdf-download', 16) ?></a>
                <a href="<?= $e($currentReturnUrl) ?>&amp;print=1" target="_blank" rel="noopener"><?= Icons::svg('printer', 16) ?> Druckbare Version</a>
            <?php endif; ?>
        </span>
        <a href="index.php?route=suggest"><?= $e($sectionHeading) ?> empfehlen <?= Icons::svg('mail', 13) ?></a>
        <?php if (!empty($item['allow_comments'])): ?>
            <a href="#comments" data-mnc-open-comments="1"><?= count($comments) > 0 ? (count($comments) . (count($comments) === 1 ? ' Kommentar' : ' Kommentare')) : 'Keine Kommentare' ?></a>
        <?php endif; ?>
        <a href="#top">Seitenanfang &blacktriangle;</a>
    </div>
</article>

<div style="text-align:right;margin:-4px 0 8px;font-size:0.76rem;font-weight:700;">
    <a href="index.php?route=archive&amp;type=<?= $e($cType) ?>"><?= $e($archiveLabel) ?></a>
</div>

<?php if ($cType !== 'news' && (!array_key_exists('allow_rating', $item) || !empty($item['allow_rating']))): ?>
<div class="mnc-p2-rate-bar">
    <div>
        <?= Icons::svg('star', 15) ?> <strong>Bewertung:</strong>
        <?php if ((int)$ratingSummary['count'] > 0): ?>
            <strong><?= $e(number_format((float)$ratingSummary['avg'], 2, ',', '.')) ?> / 5,00</strong>
            <span class="mnc-muted">(<?= (int)$ratingSummary['count'] ?> <?= (int)$ratingSummary['count'] === 1 ? 'Stimme' : 'Stimmen' ?>)</span>
        <?php else: ?>
            <span class="mnc-muted">Noch keine Bewertungen</span>
        <?php endif; ?>
    </div>
    <form method="post" action="index.php?route=rate-item" class="mnc-nav-inline-form" style="display:flex;align-items:center;gap:0.25rem;">
        <input type="hidden" name="scope" value="content">
        <input type="hidden" name="target_id" value="<?= (int)$item['id'] ?>">
        <input type="hidden" name="return_url" value="<?= $e($currentReturnUrl) ?>">
        <span class="mnc-muted" style="font-size:0.78rem;margin-right:0.2rem;">Bewerten:</span>
        <?php for ($s = 1; $s <= 5; $s++): ?>
            <button type="submit" name="rating" value="<?= $s ?>" class="mnc-btn mnc-btn-sm <?= (int)$ratingSummary['user_rating'] === $s ? 'mnc-btn-primary' : '' ?>" title="<?= $s ?> von 5 Sternen"><?= $s ?>&#9733;</button>
        <?php endfor; ?>
    </form>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if (!empty($item['allow_comments'])):
    $cmAllowBb = isset($commentAllowBbcode) ? (bool)$commentAllowBbcode : true;
    $cmAllowSm = isset($commentAllowSmilies) ? (bool)$commentAllowSmilies : true;
    $cmAllowImg = isset($commentAllowImages) ? (bool)$commentAllowImages : true;
    $cmMaxLen = isset($commentMaxLen) ? max(100, min(10000, (int)$commentMaxLen)) : 10000;
    $cmIsGuest = !empty($isGuestCommenter);
?>
<section class="mnc-p2-panel" id="comments" hidden>
    <div class="mnc-p2-panel-hd">
        <span><?= Icons::svg('message-square', 15) ?> Kommentare (<?= count($comments) ?>)</span>
        <button type="button" data-mnc-close-comments="1" class="mnc-btn mnc-btn-sm" style="padding:1px 7px;font-size:0.72rem;" title="Kommentare ausblenden">&times;</button>
    </div>
    <div class="mnc-p2-panel-bd">
        <?php if ($comments === []): ?>
            <p class="mnc-muted" style="margin-top:0;">Noch keine Kommentare vorhanden. Schreiben Sie den ersten!</p>
        <?php else: ?>
            <div class="mnc-p2-cmt-list">
                <?php foreach ($comments as $cIdx => $cm): ?>
                    <?php
                    $cmName = (string)($cm['user_username'] ?: $cm['author_name']);
                    $cmRole = (string)($cm['user_role_slug'] ?: 'guest');
                    $cmAvatar = trim((string)($cm['user_avatar'] ?? ''));
                    $cmInitial = mb_strtoupper(mb_substr($cmName !== '' ? $cmName : 'G', 0, 1));
                    ?>
                    <div class="mnc-p2-cmt-card mnc-comment-item" style="padding:0;margin:0;">
                        <div class="mnc-p2-cmt-side">
                            <div class="mnc-p2-cmt-av">
                                <?php if ($cmAvatar !== ''): ?>
                                    <img src="<?= $e($cmAvatar) ?>" alt="<?= $e($cmName) ?>">
                                <?php else: ?>
                                    <?= $e($cmInitial) ?>
                                <?php endif; ?>
                            </div>
                            <?= $statusColors->renderUsername(
                                $cmName,
                                $cmRole,
                                'body',
                                (int)$cm['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$cm['author_id'] : null,
                                !empty($cm['user_is_main_admin'])
                            ) ?>
                        </div>
                        <div class="mnc-p2-cmt-main">
                            <div class="mnc-p2-cmt-top mnc-comment-head" style="margin:0;">
                                <span>#<?= $cIdx + 1 ?> &middot; <?= $e(date('d.m.Y – H:i', max(1, (int)$cm['created_at']))) ?></span>
                                <?php if ($canModerate): ?>
                                    <form method="post" action="index.php?route=comment-delete" class="mnc-nav-inline-form">
                                        <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                        <input type="hidden" name="content_id" value="<?= (int)$item['id'] ?>">
                                        <input type="hidden" name="return_route" value="<?= $e($routeSlug) ?>">
                                        <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Löschen</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="mnc-p2-cmt-body"><?= Bbcode::toHtml((string)$cm['body'], $cmAllowBb, $cmAllowSm, $cmAllowImg) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <hr class="mnc-divider">
        <?php if ($canComment): ?>
            <div class="mnc-cmt-write-card">
                <div class="mnc-cmt-write-head">
                    <span>Kommentar schreiben</span>
                    <a href="#top">Seitenanfang &#9650;</a>
                </div>
                <form method="post" action="index.php?route=comment-post" style="margin:0;">
                    <input type="hidden" name="content_id" value="<?= (int)$item['id'] ?>">
                    <input type="hidden" name="return_route" value="<?= $e($routeSlug) ?>">
                    <div class="mnc-cmt-write-body mnc-form">
                        <?php if ($cmIsGuest): ?>
                            <?= (string)($commentGuardHtml ?? '') ?>
                            <label class="mnc-field">
                                <span>Autor (Gast)</span>
                                <input type="text" name="author_name" maxlength="64" required placeholder="Ihr Name" style="max-width:280px;">
                            </label>
                        <?php elseif (!empty($currentUser['username'])): ?>
                            <div style="font-size:12px;color:var(--mnc-muted);">Autor: <strong style="color:var(--mnc-text);"><?= $e((string)$currentUser['username']) ?></strong></div>
                        <?php endif; ?>
                        <div class="mnc-field">
                            <textarea id="mnc-comment-body" name="body" rows="6"<?= $cmAllowBb ? ' data-mnc-bbcode="1"' : '' ?> aria-label="Kommentar schreiben" required maxlength="<?= $cmMaxLen ?>"></textarea>
                        </div>
                        <?php if ($cmIsGuest && !empty($commentCaptchaHtml)): ?>
                            <?= (string)$commentCaptchaHtml ?>
                        <?php endif; ?>
                    </div>
                    <div class="mnc-cmt-write-foot">
                        <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                        <?php if ($cmAllowBb): ?>
                            <button type="button" class="mnc-btn mnc-btn-primary" data-mnc-preview-for="mnc-comment-body">Vorschau</button>
                        <?php endif; ?>
                        <button type="reset" class="mnc-btn">Zurücksetzen</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <p class="mnc-muted" style="margin:0;"><a href="index.php?route=login">Melden Sie sich an</a>, um einen Kommentar zu schreiben.</p>
        <?php endif; ?>
    </div>
</section>
<script>
(function () {
    var box = document.getElementById('comments');
    if (!box) { return; }
    function openComments(scroll) {
        box.hidden = false;
        if (scroll) { box.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    }
    if (window.location.hash === '#comments' || /[?&]comments=1(?:&|$)/.test(window.location.search)) {
        openComments(false);
    }
    document.querySelectorAll('[data-mnc-open-comments="1"]').forEach(function (link) {
        link.addEventListener('click', function (ev) {
            ev.preventDefault();
            if (box.hidden) {
                openComments(true);
            } else {
                box.hidden = true;
            }
        });
    });
    var closeBtn = box.querySelector('[data-mnc-close-comments="1"]');
    if (closeBtn) {
        closeBtn.addEventListener('click', function () { box.hidden = true; });
    }
})();
</script>
<?php endif; ?>
