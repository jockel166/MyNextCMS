<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $items */
/** @var int $total */
/** @var string $typeFilter */
/** @var string $statusFilter */
/** @var int $catFilter */
/** @var int $themeFilter */
/** @var int $idFilter */
/** @var string $search */
/** @var string $order */
/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $themes */
/** @var string $paginationHtml */
/** @var array<string, string> $typeLabels */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$statusLabels = [
    'published' => ['label' => 'Aktiv', 'cls' => 'mnc-pill-ok'],
    'draft' => ['label' => 'Entwurf', 'cls' => 'mnc-pill-warn'],
    'pending' => ['label' => 'Einsendung', 'cls' => 'mnc-pill-warn'],
    'archived' => ['label' => 'Archiviert', 'cls' => ''],
];

$sortLink = static function (string $asc, string $desc) use ($typeFilter, $statusFilter, $catFilter, $themeFilter, $idFilter, $search, $order): string {
    $next = ($order === $asc) ? $desc : $asc;
    $params = array_filter([
        'route' => 'contents',
        'type' => $typeFilter !== 'all' ? $typeFilter : null,
        'status' => $statusFilter !== 'all' ? $statusFilter : null,
        'cat' => $catFilter > 0 ? $catFilter : null,
        'theme' => $themeFilter > 0 ? $themeFilter : null,
        'id_q' => $idFilter > 0 ? $idFilter : null,
        'q' => $search !== '' ? $search : null,
        'order' => $next,
    ], static fn($v): bool => $v !== null);
    return 'index.php?' . http_build_query($params);
};

$frontRouteMap = [
    'news' => 'news',
    'article' => 'articles',
    'page' => 'page',
    'download' => 'downloads',
    'link' => 'links',
];
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span>Content Archiv (<?= (int)$total ?> Einträge)</span>
        <span style="display:flex;gap:0.35rem;align-items:center;">
            <?php if ($typeFilter === 'link'): ?>
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=content-edit&amp;type=link" style="background:rgba(255,255,255,0.18);color:#fff;border-color:rgba(255,255,255,0.5);"><?= Icons::svg('plus', 12) ?> Neuen Link anlegen</a>
            <?php endif; ?>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=content-edit" style="background:rgba(255,255,255,0.18);color:#fff;border-color:rgba(255,255,255,0.5);"><?= Icons::svg('plus', 12) ?> Neu verfassen</a>
        </span>
    </h2>

    <form method="get" action="index.php" class="mnc-filter-bar" style="margin:0;">
        <input type="hidden" name="route" value="contents">
        <input type="number" name="id_q" value="<?= $idFilter > 0 ? $idFilter : '' ?>" min="1" placeholder="ID" style="width:66px;" title="Inhalts-ID">
        <select name="cat" style="min-width:130px;">
            <option value="0">Alle Kategorien</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>><?= $e($cat['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="theme" style="min-width:120px;">
            <option value="0">Alle Themen</option>
            <?php foreach ($themes as $th): ?>
                <option value="<?= (int)$th['id'] ?>" <?= $themeFilter === (int)$th['id'] ? 'selected' : '' ?>><?= $e($th['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" style="min-width:130px;">
            <option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>Alle Inhaltstypen</option>
            <option value="page" <?= $typeFilter === 'page' ? 'selected' : '' ?>>Inhalte</option>
            <option value="article" <?= $typeFilter === 'article' ? 'selected' : '' ?>>Artikel</option>
            <option value="news" <?= $typeFilter === 'news' ? 'selected' : '' ?>>News</option>
            <option value="link" <?= $typeFilter === 'link' ? 'selected' : '' ?>>Links</option>
            <option value="download" <?= $typeFilter === 'download' ? 'selected' : '' ?>>Downloads</option>
            <option value="broken" <?= $typeFilter === 'broken' ? 'selected' : '' ?>>Defekter Inhalt</option>
        </select>
        <select name="status" style="min-width:105px;">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Alle Status</option>
            <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Freigegeben</option>
            <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Entwurf</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Einsendung</option>
            <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Archiviert</option>
        </select>
        <input type="text" name="q" value="<?= $e($search) ?>" placeholder="Suchbegriff..." style="flex:1;min-width:140px;">
        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Suche</button>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=contents">Reset</a>
    </form>

    <?php if ($items === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.85rem;">Keine Inhalte für diese Filterauswahl gefunden.</p>
    <?php else: ?>
        <form method="post" action="index.php?route=contents" id="mnc-contents-bulk-form" style="margin:0;">
            <input type="hidden" name="content_action" value="bulk">
            <div class="mnc-table-wrap">
                <table class="mnc-table" style="margin:0;border:0;">
                    <thead>
                        <tr>
                            <th style="width:26px;"><input type="checkbox" id="mnc-check-all-contents" title="Alle markieren"></th>
                            <th style="width:88px;"><a href="<?= $e($sortLink('status_asc', 'status_desc')) ?>"># Status</a></th>
                            <th><a href="<?= $e($sortLink('title_asc', 'title_desc')) ?>">Titel</a></th>
                            <th><a href="<?= $e($sortLink('cat_asc', 'cat_desc')) ?>">Kategorie &amp; Thema</a></th>
                            <th style="width:118px;"><a href="<?= $e($sortLink('date_desc', 'date_asc')) ?>">Datum</a></th>
                            <th style="width:76px;"><a href="<?= $e($sortLink('type_asc', 'type_desc')) ?>">Typ</a></th>
                            <th style="width:48px;"><a href="<?= $e($sortLink('id_desc', 'id_asc')) ?>">ID</a></th>
                            <th style="width:155px;">Optionen</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <?php
                        $cid = (int)$it['id'];
                        $isLinkRow = (string)($it['content_type'] ?? '') === 'link';
                        $editHref = 'index.php?route=content-edit&id=' . $cid;
                        $stMeta = $statusLabels[(string)$it['status']] ?? ['label' => (string)$it['status'], 'cls' => ''];
                        $frontRoute = $frontRouteMap[(string)$it['content_type']] ?? 'news';
                        $thumb = trim((string)($it['teaser_image'] ?? '')) !== ''
                            ? trim((string)$it['teaser_image'])
                            : trim((string)($it['category_image'] ?? ''));
                        $thumbSrc = $thumb !== ''
                            ? ((str_starts_with($thumb, 'http://') || str_starts_with($thumb, 'https://') || str_starts_with($thumb, '/')) ? $thumb : '../' . ltrim($thumb, '/'))
                            : '';
                        ?>
                        <tr>
                            <td><input type="checkbox" name="content_id[]" value="<?= $cid ?>" class="mnc-content-cb"></td>
                            <td><span class="mnc-pill <?= $e($stMeta['cls']) ?>"><?= $e($stMeta['label']) ?></span></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:0.45rem;">
                                    <?php if ($thumbSrc !== ''): ?>
                                        <img src="<?= $e($thumbSrc) ?>" alt="" style="width:28px;height:28px;object-fit:contain;border-radius:3px;border:1px solid var(--mnc-acp-border, #d5e1d8);background:#fff;padding:1px;flex-shrink:0;">
                                    <?php endif; ?>
                                    <div>
                                        <strong><a href="<?= $e($editHref) ?>"><?= $e($it['title']) ?></a></strong>
                                        <?php if (!empty($it['is_pinned'])): ?><span class="mnc-pill mnc-pill-ok">Top</span><?php endif; ?>
                                        <div class="mnc-muted" style="font-size:11px;">
                                            von <?= $statusColors->renderUsername((string)($it['author_name'] ?: 'System'), (string)($it['author_role_slug'] ?: 'user'), 'body', null, !empty($it['author_is_main_admin'])) ?>
                                            &middot; <?= (int)$it['views_count'] ?> <?= $isLinkRow ? 'Klicks' : 'Aufrufe' ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php
                                $rootCatT = trim((string)($it['root_category_title'] ?? ''));
                                $catT = trim((string)($it['category_title'] ?? ''));
                                $themeT = trim((string)($it['theme_title'] ?? ''));
                                if ($rootCatT !== '' && $catT !== '' && strcasecmp($rootCatT, $catT) !== 0):
                                ?>
                                    <div><?= $e($rootCatT) ?> /</div>
                                    <div class="mnc-muted" style="font-size:11px;"><?= $e($catT) ?></div>
                                    <?php if ($themeT !== ''): ?>
                                        <div class="mnc-muted" style="font-size:10.5px;">Thema: <?= $e($themeT) ?></div>
                                    <?php endif; ?>
                                <?php elseif ($catT !== '' && $themeT !== ''): ?>
                                    <div><?= $e($catT) ?> /</div>
                                    <div class="mnc-muted" style="font-size:11px;"><?= $e($themeT) ?></div>
                                <?php elseif ($catT !== ''): ?>
                                    <?= $e($catT) ?>
                                <?php else: ?>
                                    <span class="mnc-muted">–</span>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;font-size:11.5px;">
                                <?= $e(date('d.m.Y H:i', max(1, (int)($it['published_at'] ?: $it['created_at'])))) ?>
                            </td>
                            <td>
                                <span class="mnc-pill"><?= $e($isLinkRow ? 'Verweis' : ($typeLabels[(string)$it['content_type']] ?? (string)$it['content_type'])) ?></span>
                                <?php if (!empty($it['_is_broken'])): ?><span class="mnc-pill mnc-pill-warn" style="margin-left:2px;">Defekt</span><?php endif; ?>
                            </td>
                            <td><code>#<?= $cid ?></code></td>
                            <td style="white-space:nowrap;text-align:center;">
                                <div class="mnc-acp-ico-actions">
                                    <a class="mnc-acp-icobtn" href="<?= $e($editHref) ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= Icons::svg('edit', 17) ?></a>
                                    <?php if ((string)$it['status'] === 'published'): ?>
                                        <a class="mnc-acp-icobtn" href="../index.php?route=<?= $e($frontRoute) ?>&amp;id=<?= $cid ?>" target="_blank" rel="noopener" title="Im Frontend ansehen" aria-label="Im Frontend ansehen"><?= Icons::svg('external-link', 16) ?></a>
                                    <?php endif; ?>
                                    <button type="submit" form="mnc-del-<?= $cid ?>" class="mnc-acp-icobtn" onclick="return confirm('Inhalt #<?= $cid ?> wirklich dauerhaft löschen?');" title="Löschen" aria-label="Löschen"><?= Icons::svg('delete-circle', 17) ?></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mnc-edit-footbar">
                <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;color:#ffffff;font-size:11.5px;">
                    <strong>markierte:</strong>
                    <select name="bulk_op" required style="padding:0.22rem 0.4rem;border:1px solid var(--mnc-acp-border, #9cc2a7);border-radius:3px;font-size:11.5px;">
                        <option value="">-- Aktion wählen --</option>
                        <option value="publish">freigeben (veröffentlichen)</option>
                        <option value="draft">sperren (Entwurf)</option>
                        <option value="archive">archivieren</option>
                        <option value="delete">dauerhaft löschen</option>
                    </select>
                    <button type="submit" class="mnc-btn mnc-btn-sm" onclick="return confirm('Gewählte Massenaktion auf alle markierten Inhalte ausführen?');">OK</button>
                </div>
                <div style="color:var(--mnc-acp-top-sub, #e6f7ea);font-size:11.5px;"><?= $paginationHtml ?></div>
            </div>
        </form>

        <?php foreach ($items as $it): ?>
            <?php $cid = (int)$it['id']; ?>
            <form id="mnc-del-<?= $cid ?>" method="post" action="index.php?route=contents" style="display:none;">
                <input type="hidden" name="content_action" value="delete">
                <input type="hidden" name="id" value="<?= $cid ?>">
            </form>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script>
(function () {
    var all = document.getElementById('mnc-check-all-contents');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('.mnc-content-cb').forEach(function (cb) {
                cb.checked = all.checked;
            });
        });
    }
})();
</script>
