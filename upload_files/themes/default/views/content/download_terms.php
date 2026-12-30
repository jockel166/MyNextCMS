<?php
declare(strict_types=1);

/** @var array<string, mixed> $item */
/** @var string $termsText */
/** @var callable $e */
$dlId = (int)($item['id'] ?? 0);
$backHref = 'index.php?route=downloads&id=' . $dlId;
$displayTerms = trim($termsText) !== ''
    ? trim($termsText)
    : 'Mit dem Herunterladen bestätige ich, dass die bereitgestellten Dateien ausschließlich privat und auf eigene Verantwortung genutzt werden.';
?>
<div class="mnc-p2-hero">
    <div class="mnc-p2-hero-top">
        <div>
            <div class="mnc-p2-kicker">DOWNLOADS &middot; NUTZUNGSBEDINGUNGEN</div>
            <h1><?= $e((string)$item['title']) ?></h1>
        </div>
        <div class="mnc-p2-pills">
            <a class="mnc-p2-pill" href="<?= $e($backHref) ?>">&larr; Zur Beschreibung</a>
        </div>
    </div>
</div>

<section class="mnc-p2-panel">
    <div class="mnc-p2-panel-bd" style="padding:18px 20px;">
        <div style="border:1px solid var(--mnc-border);border-radius:6px;padding:14px 16px;background:var(--mnc-surface);margin-bottom:14px;font-size:0.86rem;line-height:1.55;">
            <?= nl2br($e($displayTerms)) ?>
        </div>

        <form method="post" action="index.php?route=download-file" class="mnc-form" style="margin:0;gap:14px;">
            <input type="hidden" name="id" value="<?= $dlId ?>">
            <label style="display:flex;align-items:center;gap:8px;font-size:0.86rem;font-weight:700;cursor:pointer;">
                <input type="checkbox" name="accept_terms" value="1" required>
                <span>Ich habe die Downloadbedingungen gelesen und akzeptiere sie.</span>
            </label>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                <button type="submit" class="mnc-btn mnc-btn-primary" style="border-radius:999px;padding:7px 16px;">Akzeptieren &amp; Download starten</button>
                <a class="mnc-btn" style="border-radius:999px;padding:7px 16px;" href="<?= $e($backHref) ?>">Zurück zur Beschreibung</a>
            </div>
        </form>
    </div>
</section>
