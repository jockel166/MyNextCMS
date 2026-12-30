<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, mixed> $wrapper */
/** @var bool $loadNow */
/** @var callable $e */
$host = (string)(parse_url((string)$wrapper['target_url'], PHP_URL_HOST) ?? $wrapper['target_url']);
?>
<section class="mnc-card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.65rem;">
        <h1 style="margin:0;"><?= Icons::svg('globe', 22) ?> <?= $e($wrapper['title']) ?></h1>
        <a class="mnc-btn mnc-btn-sm" href="<?= $e($wrapper['target_url']) ?>" target="_blank" rel="noopener noreferrer">Direkt öffnen &raquo;</a>
    </div>

    <?php if ((string)($wrapper['description'] ?? '') !== ''): ?>
        <p class="mnc-muted"><?= $e($wrapper['description']) ?></p>
    <?php endif; ?>

    <?php if (!$loadNow): ?>
        <div class="mnc-card" style="background:var(--mnc-surface-alt);text-align:center;padding:1.8rem;">
            <p style="margin:0 0 0.5rem;"><strong>DSGVO 2-Klick-Schutz für externe Inhalte</strong></p>
            <p class="mnc-muted" style="margin:0 0 1rem;">
                Beim Laden dieser Einbettung wird eine Verbindung zu <code><?= $e($host) ?></code> hergestellt.
            </p>
            <a class="mnc-btn mnc-btn-primary" href="index.php?route=embed&amp;id=<?= (int)$wrapper['id'] ?>&amp;load=1">
                Externen Inhalt jetzt laden
            </a>
        </div>
    <?php else: ?>
        <iframe
            src="<?= $e($wrapper['target_url']) ?>"
            title="<?= $e($wrapper['title']) ?>"
            style="width:100%;height:<?= (int)$wrapper['height_px'] ?>px;border:1px solid var(--mnc-border);border-radius:8px;background:#fff;"
            sandbox="allow-scripts allow-same-origin allow-forms allow-popups"
            referrerpolicy="no-referrer"
            loading="lazy"
        ></iframe>
    <?php endif; ?>
</section>
