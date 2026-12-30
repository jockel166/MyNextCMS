<?php
declare(strict_types=1);

/** @var array<string, mixed> $item */
/** @var string $sectionHeading */
/** @var string $bodyHtml */
/** @var string $sourceUrl */
/** @var \MyNextCMS\Core\Config $config */
/** @var callable $e */
$siteName = $config->getString('site_name', 'MyNextCMS');
$isDocExport = !empty($isDocExport);
$autoPrint = !empty($autoPrint);

// Eingebettete YouTube-Player für die Druckvorschau in echte <img>-Vorschaubilder + SVG-Play-Badge umwandeln
// (Browser drucken CSS-Hintergrundbilder in Cross-Origin-iframes nicht mit -> weiße Kästen vermeiden!)
$renderPrintVideoCard = static function (string $videoId) use ($e): string {
    $safeId = rawurlencode($videoId);
    $thumbUrl = 'https://i.ytimg.com/vi/' . $safeId . '/hqdefault.jpg';
    $watchUrl = 'https://www.youtube.com/watch?v=' . $safeId;
    return '<figure class="mnc-print-video">'
        . '<div class="mnc-print-video-thumb">'
        . '<img src="' . $e($thumbUrl) . '" alt="YouTube-Video Vorschau">'
        . '<span class="mnc-print-video-play" aria-hidden="true">'
        . '<svg viewBox="0 0 68 48" width="64" height="45">'
        . '<rect x="1" y="1" width="66" height="46" rx="11" fill="#dc2626" fill-opacity="0.92" stroke="#ffffff" stroke-width="2"/>'
        . '<polygon points="27,14 27,34 46,24" fill="#ffffff"/>'
        . '</svg>'
        . '</span>'
        . '</div>'
        . '<figcaption class="mnc-print-video-cap"><strong>YouTube-Video:</strong> ' . $e($watchUrl) . '</figcaption>'
        . '</figure>';
};
$printBodyHtml = (string)$bodyHtml;
$printBodyHtml = (string)preg_replace_callback(
    '/<div\b[^>]*class=["\'][^"\']*\bmnc-bb-yt(?:-player)?\b[^"\']*["\'][^>]*>\s*<div\b[^>]*>.*?<\/div>\s*<div\b[^>]*>.*?<\/div>\s*<\/div>/is',
    static function (array $m) use ($renderPrintVideoCard): string {
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/|youtube-nocookie\.com/embed/)([A-Za-z0-9_\-]{11})#i', $m[0], $ym) === 1) {
            return $renderPrintVideoCard($ym[1]);
        }
        return $m[0];
    },
    $printBodyHtml
);
$printBodyHtml = (string)preg_replace_callback(
    '/<iframe\b[^>]*src=["\']([^"\']+)["\'][^>]*>.*?<\/iframe>/is',
    static function (array $m) use ($renderPrintVideoCard): string {
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/|youtube-nocookie\.com/embed/)([A-Za-z0-9_\-]{11})#i', $m[1], $ym) === 1) {
            return $renderPrintVideoCard($ym[1]);
        }
        return $m[0];
    },
    $printBodyHtml
);
?><!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Druckansicht: <?= $e($item['title']) ?> – <?= $e($siteName) ?></title>
    <style>
        body { font-family: Georgia, "Times New Roman", serif; color: #111; background: #fff; margin: 0; padding: 1.5rem; line-height: 1.65; }
        .mnc-print-shell { max-width: 780px; margin: 0 auto; }
        .mnc-print-bar { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; padding: 0.65rem 0.9rem; background: #f3f6f7; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 1.4rem; font-family: system-ui, -apple-system, sans-serif; font-size: 0.9rem; }
        .mnc-print-btn { background: #1e5f74; color: #fff; border: 0; padding: 0.45rem 0.85rem; border-radius: 5px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; }
        .mnc-print-btn-alt { background: #e2e8f0; color: #1e293b; }
        h1 { margin: 0 0 0.4rem; font-size: 1.75rem; line-height: 1.25; }
        .mnc-print-meta { font-family: system-ui, sans-serif; font-size: 0.86rem; color: #475569; border-bottom: 2px solid #cbd5e1; padding-bottom: 0.65rem; margin-bottom: 1.2rem; }
        .mnc-print-body img { max-width: 100%; height: auto; page-break-inside: avoid; break-inside: avoid; }
        .mnc-print-video { margin: 0.9rem auto; max-width: 640px; page-break-inside: avoid; break-inside: avoid; }
        .mnc-print-video-thumb { position: relative; width: 100%; aspect-ratio: 16 / 9; overflow: hidden; border-radius: 6px; border: 1px solid #cbd5e1; background: #111827; }
        .mnc-print-video-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .mnc-print-video-play { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); line-height: 0; }
        .mnc-print-video-cap { font-family: system-ui, -apple-system, sans-serif; font-size: 0.8rem; color: #475569; margin-top: 0.35rem; text-align: center; word-break: break-all; }
        .mnc-print-footer { margin-top: 2rem; padding-top: 0.75rem; border-top: 1px solid #cbd5e1; font-family: system-ui, sans-serif; font-size: 0.82rem; color: #475569; }
        @media print {
            body { padding: 0; }
            .mnc-print-bar { display: none !important; }
        }
    </style>
</head>
<body>
<div class="mnc-print-shell">
    <?php if (!$isDocExport): ?>
    <div class="mnc-print-bar">
        <span><strong><?= $e($siteName) ?></strong> &middot; Druck- &amp; PDF-Ansicht</span>
        <span style="display:flex;gap:0.5rem;">
            <button type="button" class="mnc-print-btn" onclick="window.print()">Drucken / Als PDF speichern</button>
            <a class="mnc-print-btn mnc-print-btn-alt" href="<?= $e($sourceUrl) ?>">Zurück</a>
        </span>
    </div>
    <?php endif; ?>

    <h1><?= $e($item['title']) ?></h1>
    <div class="mnc-print-meta">
        Bereich: <?= $e($sectionHeading) ?>
        <?php if (!empty($item['category_title'])): ?> / <?= $e($item['category_title']) ?><?php endif; ?>
        &middot; Autor: <?= $e((string)($item['author_name'] ?: 'Redaktion')) ?>
        &middot; Datum: <?= $e(date('d.m.Y H:i', max(1, (int)($item['published_at'] ?: $item['created_at'])))) ?>
    </div>

    <?php if (!empty($item['teaser_image'])): ?>
        <p><img src="<?= $e($item['teaser_image']) ?>" alt="<?= $e($item['title']) ?>"></p>
    <?php endif; ?>

    <div class="mnc-print-body"><?= $printBodyHtml ?></div>

    <?php if (!empty($item['source_name']) || !empty($item['source_url'])): ?>
        <?php
        $psName = trim((string)($item['source_name'] ?? ''));
        $psUrl = trim((string)($item['source_url'] ?? ''));
        $psLabel = $psName !== '' ? $psName : $psUrl;
        ?>
        <p style="margin-top:1rem;font-family:system-ui,sans-serif;font-size:0.88rem;">
            <strong>Externe Quelle:</strong> <?= $e($psLabel) ?><?= ($psUrl !== '' && $psUrl !== $psLabel) ? ' (' . $e($psUrl) . ')' : '' ?>
        </p>
    <?php endif; ?>

    <div class="mnc-print-footer">
        Quelle: <?= $e($sourceUrl) ?> &middot; Gedruckt am <?= $e(date('d.m.Y H:i')) ?>
    </div>
</div>
<?php if ($autoPrint && !$isDocExport): ?>
<script>
window.addEventListener('load', function () {
    window.setTimeout(function () {
        window.focus();
        window.print();
    }, 250);
});
</script>
<?php endif; ?>
</body>
</html>
