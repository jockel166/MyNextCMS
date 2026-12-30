<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $links */
/** @var int $totalAll */
/** @var int $totalFiltered */
/** @var list<array<string, mixed>> $categories */
/** @var list<array{id: int, title: string, image: string, count: int, latest: array<string, mixed>|null}> $catCards */
/** @var int $activeCategory */
/** @var string $letter */
/** @var string $sort */
/** @var string $search */
/** @var bool $canSubmit */
/** @var string $paginationHtml */
/** @var \MyNextCMS\Core\Auth $auth */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$focus = is_array($focusLink ?? null) ? $focusLink : null;
$focusCommentsList = is_array($focusComments ?? null) ? $focusComments : [];
$totalLinksAll = (int)($totalAll ?? count($links));
$totalLinksFiltered = (int)($totalFiltered ?? count($links));
$curLetter = (string)($letter ?? '');
$curSort = (string)($sort ?? 'date_desc');
$cards = is_array($catCards ?? null) ? $catCards : [];
$canAcp = isset($auth) && $auth->can('acp.access');
$heading = isset($pageTitle) && (string)$pageTitle !== '' ? (string)$pageTitle : 'Verweise & Weblinks';

$buildUrl = static function (array $override = []) use ($activeCategory, $curLetter, $curSort, $search): string {
    $params = [
        'cat' => $activeCategory,
        'letter' => $curLetter,
        'sort' => $curSort,
        'q' => $search,
    ];
    foreach ($override as $k => $v) {
        $params[$k] = $v;
    }
    $q = ['route=links'];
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
$returnUrl = $focus !== null
    ? ('index.php?route=links&id=' . (int)$focus['id'])
    : str_replace('&amp;', '&', $buildUrl());
?>
<div class="mnc-f3-wrap">
    <!-- 1. Smaragd-Linkarchiv-Hero (einzeilig, Titel links, Pills rechts) -->
    <section class="mnc-p2-hero">
        <div class="mnc-p2-hero-top">
            <div>
                <div class="mnc-p2-kicker">CONTENT &middot; LINKVERZEICHNIS</div>
                <h1><?= $e($heading) ?></h1>
            </div>
            <div class="mnc-p2-pills">
                <span class="mnc-p2-pill is-stat"><?= $focus !== null ? '1 Eintrag' : ($totalLinksAll . ' Einträge') ?></span>
                <a class="mnc-p2-pill" href="index.php?route=news">News</a>
                <a class="mnc-p2-pill" href="index.php?route=articles">Artikel</a>
                <a class="mnc-p2-pill" href="index.php?route=downloads">Downloads</a>
                <a class="mnc-p2-pill is-active" href="index.php?route=links">Links</a>
                <?php if ($canSubmit): ?>
                    <a class="mnc-p2-pill is-cta" href="index.php?route=submit&amp;type=link">+ Einsenden</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 2. Filter-, A-Z-, Sortier- & Suchkasten (1:1 wie Newsarchiv) -->
    <section class="mnc-arch-filter">
        <div class="mnc-arch-filter-top">
            <?php if ($canSubmit): ?>
                <a href="index.php?route=submit&amp;type=link">Verweise einsenden</a>
            <?php else: ?>
                <span>Verweise filtern</span>
            <?php endif; ?>
            <?php if ($paginationHtml !== ''): ?>
                <div><?= $paginationHtml ?></div>
            <?php endif; ?>
        </div>
        <div class="mnc-arch-filter-grid">
            <div>
                <strong>Titelauswahl:</strong>
                <div class="mnc-arch-letters">
                    <a class="<?= $curLetter === '' ? 'is-active' : '' ?>" href="<?= $buildUrl(['letter' => '']) ?>">(alle)</a>
                    <?php foreach (range('A', 'Z') as $ch): ?>
                        <a class="<?= $curLetter === $ch ? 'is-active' : '' ?>" href="<?= $buildUrl(['letter' => $ch]) ?>"><?= $ch ?></a>
                    <?php endforeach; ?>
                    <a class="<?= $curLetter === '0-9' ? 'is-active' : '' ?>" href="<?= $buildUrl(['letter' => '0-9']) ?>">0-9</a>
                </div>
            </div>
            <div>
                <strong>Sortierung:</strong>
                <div style="margin-top:4px;line-height:1.6;">
                    <div>
                        <span class="mnc-muted">Titel:</span>
                        <a href="<?= $buildUrl(['sort' => 'title_asc']) ?>" style="<?= $curSort === 'title_asc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">ABC</a> /
                        <a href="<?= $buildUrl(['sort' => 'title_desc']) ?>" style="<?= $curSort === 'title_desc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">ZYX</a>
                    </div>
                    <div>
                        <span class="mnc-muted">Datum:</span>
                        <a href="<?= $buildUrl(['sort' => 'date_desc']) ?>" style="<?= $curSort === 'date_desc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">Neueste</a> /
                        <a href="<?= $buildUrl(['sort' => 'date_asc']) ?>" style="<?= $curSort === 'date_asc' ? 'font-weight:800;text-decoration:underline;' : '' ?>">Älteste</a>
                    </div>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:6px;">
                <form method="get" action="index.php" style="display:flex;gap:5px;margin:0;">
                    <input type="hidden" name="route" value="links">
                    <?php if ($activeCategory > 0): ?><input type="hidden" name="cat" value="<?= $activeCategory ?>"><?php endif; ?>
                    <input type="search" name="q" value="<?= $e($search) ?>" placeholder="Verweise suchen…" style="flex:1;min-width:0;padding:4px 7px;font-size:0.78rem;border-radius:4px;border:1px solid var(--mnc-border);">
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
                </form>
                <div style="text-align:right;font-size:0.72rem;"><a href="index.php?route=search">Erweiterte Suche</a></div>
                <?php if ($cards !== []): ?>
                    <?php $selLinkRootId = (int)($activeRootForSubs ?? 0) > 0 ? (int)$activeRootForSubs : $activeCategory; ?>
                    <form method="get" action="index.php" style="display:flex;gap:5px;margin:0;">
                        <input type="hidden" name="route" value="links">
                        <select name="cat" onchange="this.form.submit()" style="flex:1;min-width:0;padding:4px 6px;font-size:0.78rem;border-radius:4px;border:1px solid var(--mnc-border);">
                            <option value="0">alle Kategorien</option>
                            <?php foreach ($cards as $cc): ?>
                                <option value="<?= (int)$cc['id'] ?>" <?= $selLinkRootId === (int)$cc['id'] ? 'selected' : '' ?>>
                                    <?= $e($cc['title']) ?> (<?= (int)$cc['count'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
                    </form>
                <?php endif; ?>
                <?php if (!empty($activeSubCats)): ?>
                    <form method="get" action="index.php" style="display:flex;gap:5px;margin:0;">
                        <input type="hidden" name="route" value="links">
                        <select name="cat" onchange="this.form.submit()" style="flex:1;min-width:0;padding:4px 6px;font-size:0.78rem;border-radius:4px;border:1px solid var(--mnc-border);">
                            <option value="<?= (int)($activeRootForSubs ?? 0) ?>">Alle Themen</option>
                            <?php foreach ($activeSubCats as $sc): ?>
                                <option value="<?= (int)$sc['id'] ?>" <?= $activeCategory === (int)$sc['id'] ? 'selected' : '' ?>>
                                    <?= $e((string)$sc['title']) ?> (<?= (int)$sc['count'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 3. 2-Spalten-Kategorie-Karten -->
    <?php if ($cards !== []): ?>
        <section class="mnc-arch-cat-grid">
            <?php foreach ($cards as $cc): ?>
                <?php
                $ccId = (int)$cc['id'];
                $ccThemes = is_array($cc['themes'] ?? null) ? $cc['themes'] : [];
                $lat = $cc['latest'];
                ?>
                <article class="mnc-arch-cat-card">
                    <div class="mnc-arch-cat-head">
                        <span>
                            <a href="<?= $buildUrl(['cat' => $ccId]) ?>"><?= $e($cc['title']) ?></a>
                            <span class="mnc-muted" style="font-weight:600;">(<?= (int)$cc['count'] ?>)</span>
                        </span>
                        <?php if ($ccThemes !== []): ?>
                            <a href="<?= $buildUrl(['cat' => $ccId]) ?>" data-mnc-toggle-themes="mnc-lnk-themes-<?= $ccId ?>" title="Themen auf-/zuklappen" style="font-size:0.73rem;font-weight:700;display:inline-flex;align-items:center;gap:4px;">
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
                                <div><a href="index.php?route=links&amp;id=<?= (int)$lat['id'] ?>" style="font-weight:700;"><?= $e(mb_substr((string)$lat['title'], 0, 44)) ?></a></div>
                                <div class="mnc-muted">Erstellt: <?= $e(date('d.m.Y – H:i', max(1, (int)$lat['created_at']))) ?></div>
                                <div class="mnc-muted">Klicks &raquo; <?= (int)$lat['clicks_count'] ?></div>
                            <?php else: ?>
                                <span class="mnc-muted">Noch keine Verweise in dieser Kategorie.</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($cc['image'] !== ''): ?>
                            <img src="<?= $e($cc['image']) ?>" alt="<?= $e($cc['title']) ?>" class="mnc-arch-cat-icon">
                        <?php else: ?>
                            <span class="mnc-arch-cat-icon" style="display:inline-flex;align-items:center;justify-content:center;"><?= Icons::svg('globe', 26) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($ccThemes !== []): ?>
                        <div id="mnc-lnk-themes-<?= $ccId ?>" style="display:none;padding:7px 10px;border-top:1px solid var(--mnc-border);background:var(--mnc-surface-alt);font-size:0.75rem;line-height:1.55;">
                            <ul style="margin:0 0 0 14px;padding:0;">
                                <li>
                                    <strong><a href="<?= $buildUrl(['cat' => $ccId]) ?>"><?= $e($cc['title']) ?></a></strong>
                                    <span class="mnc-muted">(<?= (int)$cc['count'] ?>)</span>
                                    <ul style="margin:2px 0 0 14px;padding:0;">
                                        <?php foreach ($ccThemes as $thItem): ?>
                                            <li>
                                                <a href="<?= $buildUrl(['cat' => (int)$thItem['id']]) ?>"><?= $e((string)$thItem['title']) ?></a>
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
        Insgesamt sind <?= $totalLinksAll ?> Verweise in <?= count($cards) ?> Kategorien in unserer Datenbank!
    </div>

    <!-- 5. Verweise » Übersicht + 1:1 Link-Karten mit rechter Link-Infos-Sidebar -->
    <?php
    $linkScopeLabel = 'Übersicht';
    if ($activeCategory > 0) {
        foreach (($activeSubCats ?? []) as $sc) {
            if ((int)$sc['id'] === $activeCategory) {
                $linkScopeLabel = (string)$sc['title'];
                break;
            }
        }
        if ($linkScopeLabel === 'Übersicht') {
            foreach ($cards as $cc) {
                if ((int)$cc['id'] === $activeCategory) {
                    $linkScopeLabel = (string)$cc['title'];
                    break;
                }
            }
        }
    }
    ?>
    <div class="mnc-f3-cat-head" style="border:1px solid var(--mnc-border);border-radius:6px;">
        <h2 class="mnc-f3-cat-title"><a href="index.php?route=links" style="color:inherit;">Verweise</a> &raquo; <?= $e($linkScopeLabel) ?></h2>
        <div class="mnc-f3-cat-stats"><?= $totalLinksFiltered ?> Verweise</div>
    </div>

    <?php if ($links === []): ?>
        <div class="mnc-p2-panel"><div class="mnc-p2-panel-bd"><p class="mnc-muted" style="margin:0;">Noch keine Weblinks in dieser Ansicht vorhanden.</p></div></div>
    <?php else: ?>
        <?php foreach ($links as $lnk): ?>
            <?php
            $lid = (int)$lnk['id'];
            $r = $lnk['rating'] ?? ['avg' => 0.0, 'count' => 0];
            $authorName = (string)($lnk['author_username'] ?? '');
            $authorId = (int)($lnk['author_id'] ?? 0);
            $previewImg = trim((string)($lnk['preview_image'] ?? ''));
            $cmtCount = (int)($lnk['comment_count'] ?? 0);
            $isFocusedCard = $focus !== null && (int)$focus['id'] === $lid;
            ?>
            <article class="mnc-lnk-card">
                <div class="mnc-lnk-head">
                    <div class="mnc-lnk-head-l">
                        <a href="<?= $isFocusedCard ? ('index.php?route=link-go&amp;id=' . $lid) : ('index.php?route=links&amp;id=' . $lid) ?>"<?= $isFocusedCard ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $e((string)$lnk['title']) ?></a>
                        <?php if (!empty($lnk['is_broken'])): ?>
                            <span class="mnc-badge mnc-badge-danger" style="margin-left:6px;font-size:0.68rem;">Gemeldet</span>
                        <?php endif; ?>
                    </div>
                    <div class="mnc-lnk-head-r">Link-Infos</div>
                </div>

                <div class="mnc-lnk-body">
                    <div class="mnc-lnk-main">
                        <?php if ($previewImg !== ''): ?>
                            <a href="index.php?route=link-go&amp;id=<?= $lid ?>" target="_blank" rel="noopener noreferrer" style="float:left;margin:0 14px 8px 0;max-width:68%;">
                                <img src="<?= $e($previewImg) ?>" alt="<?= $e((string)$lnk['title']) ?>" style="max-width:100%;max-height:220px;width:auto;height:auto;border-radius:4px;border:1px solid var(--mnc-border);display:block;">
                            </a>
                        <?php endif; ?>
                        <div style="font-weight:700;margin-bottom:4px;"><?= $e((string)$lnk['title']) ?></div>
                        <?php if ((string)($lnk['description'] ?? '') !== ''): ?>
                            <div><?= Bbcode::toHtml((string)$lnk['description']) ?></div>
                        <?php endif; ?>
                        <div style="clear:both;margin-top:8px;">
                            <a href="index.php?route=link-go&amp;id=<?= $lid ?>" target="_blank" rel="noopener noreferrer" style="font-weight:700;">
                                Link öffnen &raquo;
                            </a>
                        </div>
                    </div>

                    <aside class="mnc-lnk-info">
                        <a class="mnc-lnk-go-badge" href="index.php?route=link-go&amp;id=<?= $lid ?>" target="_blank" rel="noopener noreferrer" title="Link öffnen">
                            <?= Icons::svg('globe', 22) ?>
                        </a>

                        <div class="mnc-lnk-info-rows">
                            <div class="mnc-lnk-info-row">
                                <span><?= $e(date('d.m.Y', max(1, (int)$lnk['created_at']))) ?></span>
                                <?= Icons::svg('calendar', 12) ?>
                            </div>
                            <?php if ($authorName !== ''): ?>
                                <div class="mnc-lnk-info-row">
                                    <?= $statusColors->renderUsername(
                                        $authorName,
                                        (string)($lnk['author_role_slug'] ?: 'user'),
                                        'body',
                                        $authorId > 0 ? 'index.php?route=profile&id=' . $authorId : null,
                                        !empty($lnk['author_is_main_admin'])
                                    ) ?>
                                    <?= Icons::svg('user', 12) ?>
                                </div>
                            <?php endif; ?>
                            <div class="mnc-lnk-info-row">
                                <span><strong><?= (int)$lnk['clicks_count'] ?></strong> &times; besucht</span>
                                <?= Icons::svg('link', 12) ?>
                            </div>
                            <?php if (!isset($canReportBroken) || $canReportBroken): ?>
                                <div class="mnc-lnk-info-row" style="justify-content:flex-end;">
                                    <details style="width:100%;text-align:right;">
                                        <summary style="cursor:pointer;list-style:none;color:var(--mnc-primary);font-weight:600;">Link defekt <?= Icons::svg('alert-triangle', 12) ?></summary>
                                        <form method="post" action="index.php?route=report-broken" class="mnc-form" style="margin-top:5px;text-align:left;gap:4px;">
                                            <input type="hidden" name="scope" value="link">
                                            <input type="hidden" name="target_id" value="<?= $lid ?>">
                                            <input type="hidden" name="return_url" value="<?= $e($returnUrl) ?>">
                                            <input type="text" name="reason" maxlength="300" placeholder="Grund…" required style="font-size:0.72rem;padding:3px 5px;">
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
                            <div class="mnc-lnk-info-row">
                                <a href="index.php?route=suggest">Link empfehlen</a>
                                <?= Icons::svg('mail', 12) ?>
                            </div>
                            <?php if ($canAcp): ?>
                                <div class="mnc-lnk-info-row">
                                    <a href="admin/index.php?route=content-edit&amp;id=<?= $lid ?>" target="_blank" rel="noopener">Link bearbeiten</a>
                                    <?= Icons::svg('settings', 13) ?>
                                </div>
                                <div class="mnc-lnk-info-row">
                                    <form method="post" action="admin/index.php?route=contents" class="mnc-nav-inline-form" style="display:inline-flex;align-items:center;gap:4px;margin:0;" onsubmit="return confirm('Diesen Verweis wirklich dauerhaft löschen?');">
                                        <input type="hidden" name="content_action" value="delete">
                                        <input type="hidden" name="id" value="<?= $lid ?>">
                                        <button type="submit" style="background:none;border:0;padding:0;cursor:pointer;color:var(--mnc-primary);font:inherit;display:inline-flex;align-items:center;gap:4px;">Link löschen <?= Icons::svg('delete-circle', 13) ?></button>
                                    </form>
                                </div>
                            <?php endif; ?>
                            <div class="mnc-lnk-info-row">
                                <?php if ($isFocusedCard): ?>
                                    <a href="#comments" data-mnc-open-comments="1"><?= $cmtCount ?> Kommentare</a>
                                <?php else: ?>
                                    <a href="index.php?route=links&amp;id=<?= $lid ?>#comments"><?= $cmtCount ?> Kommentare</a>
                                <?php endif; ?>
                                <?= Icons::svg('message-square', 12) ?>
                            </div>
                        </div>

                        <form method="post" action="index.php?route=rate-item" class="mnc-lnk-rate-form">
                            <input type="hidden" name="scope" value="link">
                            <input type="hidden" name="target_id" value="<?= $lid ?>">
                            <input type="hidden" name="return_url" value="<?= $e($returnUrl) ?>">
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
                            Wertung &Oslash; <strong><?= (int)$r['count'] > 0 ? $e(number_format((float)$r['avg'], 2, ',', '.')) : '0,00' ?></strong><br>
                            <?= (int)$r['count'] ?> Stimme(n)
                        </div>
                    </aside>
                </div>

                <div class="mnc-lnk-foot">
                    <a href="index.php?route=links&amp;id=<?= $lid ?>&amp;print=1" target="_blank" rel="noopener"><?= Icons::svg('printer', 13) ?> Druckbare Version</a>
                    <a href="#top">Seitenanfang &blacktriangle;</a>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="mnc-arch-filter-top" style="border:1px solid var(--mnc-border);border-radius:6px;">
        <div><?= $paginationHtml ?></div>
        <span class="mnc-muted"><?= $totalLinksFiltered ?> Verweise</span>
    </div>

    <?php if ($focus !== null):
        $cmAllowBb = isset($commentAllowBbcode) ? (bool)$commentAllowBbcode : true;
        $cmAllowSm = isset($commentAllowSmilies) ? (bool)$commentAllowSmilies : true;
        $cmAllowImg = isset($commentAllowImages) ? (bool)$commentAllowImages : true;
        $cmMaxLen = isset($commentMaxLen) ? max(100, min(10000, (int)$commentMaxLen)) : 10000;
        $cmIsGuest = !empty($isGuestCommenter);
    ?>
        <section class="mnc-p2-panel" id="comments" hidden>
            <div class="mnc-p2-panel-hd">
                <span><?= Icons::svg('message-square', 15) ?> Kommentare (<?= count($focusCommentsList) ?>)</span>
                <button type="button" data-mnc-close-comments="1" class="mnc-btn mnc-btn-sm" style="padding:1px 7px;font-size:0.72rem;" title="Kommentare ausblenden">&times;</button>
            </div>
            <div class="mnc-p2-panel-bd">
                <?php if ($focusCommentsList === []): ?>
                    <p class="mnc-muted" style="margin-top:0;">Noch keine Kommentare vorhanden. Schreiben Sie den ersten!</p>
                <?php else: ?>
                    <div class="mnc-p2-cmt-list">
                        <?php foreach ($focusCommentsList as $cIdx => $cm): ?>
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
                                        <?php if (!empty($canModerate)): ?>
                                            <form method="post" action="index.php?route=comment-delete" class="mnc-nav-inline-form">
                                                <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                                                <input type="hidden" name="content_id" value="<?= (int)$focus['id'] ?>">
                                                <input type="hidden" name="return_route" value="links">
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
                <?php if (!empty($canComment)): ?>
                    <div class="mnc-cmt-write-card">
                        <div class="mnc-cmt-write-head">
                            <span>Kommentar schreiben</span>
                            <a href="#top">Seitenanfang &#9650;</a>
                        </div>
                        <form method="post" action="index.php?route=comment-post" style="margin:0;">
                            <input type="hidden" name="content_id" value="<?= (int)$focus['id'] ?>">
                            <input type="hidden" name="return_route" value="links">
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
                                    <textarea id="mnc-link-comment-body" name="body" rows="6"<?= $cmAllowBb ? ' data-mnc-bbcode="1"' : '' ?> aria-label="Kommentar schreiben" required maxlength="<?= $cmMaxLen ?>"></textarea>
                                </div>
                                <?php if ($cmIsGuest && !empty($commentCaptchaHtml)): ?>
                                    <?= (string)$commentCaptchaHtml ?>
                                <?php endif; ?>
                            </div>
                            <div class="mnc-cmt-write-foot">
                                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                                <?php if ($cmAllowBb): ?>
                                    <button type="button" class="mnc-btn mnc-btn-primary" data-mnc-preview-for="mnc-link-comment-body">Vorschau</button>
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
