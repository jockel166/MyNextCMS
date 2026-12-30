<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var \MyNextCMS\Core\Auth|null $auth */
/** @var array<string, mixed> $item */
/** @var string $bodyHtml */
/** @var list<array<string, mixed>> $attachments */
/** @var callable $e */
$pageId = (int)$item['id'];
$pageBaseUrl = 'index.php?route=page&id=' . $pageId;
$viewsCount = (int)($item['views_count'] ?? 0);
$canAcp = isset($auth) && $auth->can('acp.access');
$allowPrint = !array_key_exists('allow_print', $item) || !empty($item['allow_print']);
?>
<div class="mnc-p2-hero">
    <div class="mnc-p2-hero-top">
        <div>
            <div class="mnc-p2-kicker">Inhalt &middot; Inhalte</div>
            <h1><?= $e($item['title']) ?></h1>
        </div>
        <div class="mnc-p2-pills">
            <span class="mnc-p2-pill is-stat"><?= $viewsCount ?> Aufrufe</span>
            <?php if ($allowPrint): ?>
                <a class="mnc-p2-pill" href="<?= $e($pageBaseUrl) ?>&amp;print=1" target="_blank" rel="noopener">Druckansicht</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<article class="mnc-p2-panel">
    <div class="mnc-p2-panel-hd">
        <span><?= $e($item['title']) ?></span>
        <span class="mnc-news-top-meta mnc-news-admin-acts mnc-muted" style="font-size:0.75rem;font-weight:600;gap:6px;">
            <span>(<?= $viewsCount ?> mal gelesen)</span>
            <?php if ($canAcp): ?>
                <a href="admin/index.php?route=content-edit&amp;id=<?= $pageId ?>" target="_blank" rel="noopener" title="Im ACP bearbeiten"><?= Icons::svg('settings', 15) ?></a>
                <form method="post" action="admin/index.php?route=contents" class="mnc-nav-inline-form" onsubmit="return confirm('Diesen Inhalt wirklich dauerhaft löschen?');">
                    <input type="hidden" name="content_action" value="delete">
                    <input type="hidden" name="id" value="<?= $pageId ?>">
                    <button type="submit" title="Inhalt löschen" style="background:none;border:0;cursor:pointer;"><?= Icons::svg('delete-circle', 15) ?></button>
                </form>
            <?php endif; ?>
        </span>
    </div>

    <div class="mnc-p2-panel-bd">
        <div class="mnc-content-body"><?= $bodyHtml ?></div>

        <?php if ($attachments !== []): ?>
            <hr class="mnc-divider">
            <h3 style="margin:0 0 0.5rem;font-size:0.95rem;"><?= Icons::svg('folder', 15) ?> Anhänge</h3>
            <ul class="mnc-widget-list">
                <?php foreach ($attachments as $att): ?>
                    <li><a href="<?= $e($att['stored_name']) ?>" target="_blank" rel="noopener"><?= $e($att['original_name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="mnc-p2-panel-ft">
        <span class="mnc-news-foot-tools">
            <?php if ($allowPrint): ?>
                <a href="<?= $e($pageBaseUrl) ?>&amp;export=pdf" target="_blank" rel="noopener" title="Im Browser als PDF anzeigen"><?= Icons::svg('file-pdf', 16) ?></a>
                <a href="<?= $e($pageBaseUrl) ?>&amp;export=pdf_download" title="Als PDF herunterladen"><?= Icons::svg('file-pdf-download', 16) ?></a>
                <a href="<?= $e($pageBaseUrl) ?>&amp;print=1" target="_blank" rel="noopener"><?= Icons::svg('printer', 16) ?> Druckbare Version</a>
            <?php endif; ?>
        </span>
        <a href="#top">Seitenanfang &blacktriangle;</a>
    </div>
</article>
