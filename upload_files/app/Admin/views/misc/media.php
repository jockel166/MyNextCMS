<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array{filename: string, rel_path: string, size: int, mtime: int}> $mediaFiles */
/** @var list<array{filename: string, rel_path: string, size: int, mtime: int}> $allMediaFiles */
/** @var int $totalFiles */
/** @var int $page */
/** @var int $totalPages */
/** @var string $activeDirKey */
/** @var array<string, string> $allowedDirs */
/** @var bool $showUpload */
/** @var callable $e */

$activeDirKey = $activeDirKey ?? 'media';
$allowedDirs = $allowedDirs ?? ['media' => 'Start Ordner (uploads/media)'];
$allMediaFiles = $allMediaFiles ?? $mediaFiles;
$totalFiles = (int)($totalFiles ?? count($allMediaFiles));
$page = (int)($page ?? 1);
$totalPages = (int)($totalPages ?? 1);
$showUpload = !empty($showUpload);
$canUploadHere = in_array($activeDirKey, ['media', 'catimages'], true);
$firstRel = $mediaFiles !== [] ? (string)$mediaFiles[0]['rel_path'] : '';
$firstFile = $mediaFiles !== [] ? (string)$mediaFiles[0]['filename'] : '';
$pageBase = 'index.php?route=media&dir=' . rawurlencode($activeDirKey);
?>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('image', 14) ?> Grafikarchiv</h2>

    <div class="mnc-gfx-shell">
        <!-- Kopfzeile links -->
        <div class="mnc-gfx-headbar">
            <?php if ($canUploadHere): ?>
                <button type="button" class="mnc-gfx-upload-toggle" onclick="var p=document.getElementById('mncGfxUploadBox');if(p){p.style.display=p.style.display==='none'?'block':'none';}">
                    <?= Icons::svg('upload', 14) ?> Neue Grafik hochladen
                </button>
            <?php else: ?>
                <span class="mnc-muted" style="font-size:11.5px;">Nur Ansicht &amp; Löschen in diesem Verzeichnis</span>
            <?php endif; ?>

            <form method="post" action="<?= $e($pageBase) ?>" style="margin:0;display:flex;align-items:center;gap:0.5rem;" onsubmit="var f=document.getElementById('mncGfxDelFilename');if(!f||!f.value){alert('Bitte zuerst eine Grafik markieren.');return false;}return confirm('Markierte Grafik „'+f.value+'“ dauerhaft löschen?');">
                <input type="hidden" name="media_action" value="delete_media">
                <input type="hidden" name="dir" value="<?= $e($activeDirKey) ?>">
                <input type="hidden" name="filename" id="mncGfxDelFilename" value="<?= $e($firstFile) ?>">
                <span>Markierte Grafik:</span>
                <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"<?= $totalFiles === 0 ? ' disabled' : '' ?>>Löschen</button>
            </form>
        </div>

        <!-- Kopfzeile rechts -->
        <div class="mnc-gfx-head-right">
            Verzeichnis <span class="mnc-gfx-dir-red">&bdquo;uploads/<?= $e($activeDirKey) ?>&ldquo;</span>
        </div>

        <!-- Linke Hauptfläche -->
        <div class="mnc-gfx-left">
            <?php if ($canUploadHere): ?>
                <div id="mncGfxUploadBox" class="mnc-gfx-upload-box" style="display:<?= $showUpload ? 'block' : 'none' ?>;">
                    <form method="post" action="index.php?route=media" enctype="multipart/form-data" style="margin:0;display:flex;align-items:center;gap:0.65rem;flex-wrap:wrap;">
                        <input type="hidden" name="media_action" value="upload_media">
                        <input type="hidden" name="dir" value="<?= $e($activeDirKey) ?>">
                        <strong style="font-size:12px;">Bilddatei (JPG/PNG/WebP, max. 4 MB):</strong>
                        <input type="file" name="media_file" accept="image/jpeg,image/png,image/webp" required>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"><?= Icons::svg('upload', 13) ?> Hochladen</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="mnc-gfx-bb-wrap">
                <label for="mncGfxBb">BB-Code:</label>
                <input id="mncGfxBb" type="text" readonly value="<?= $firstRel !== '' ? '[img]' . $e($firstRel) . '[/img]' : '' ?>" onclick="this.select()" placeholder="Grafik unten auswählen…">
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="mnc-uc-pageline">
                    <strong>Seiten (<?= $totalPages ?>):</strong>
                    <?php if ($page > 1): ?>
                        <a href="<?= $e($pageBase . '&page=' . ($page - 1)) ?>">&lt; zurück</a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $page): ?>
                            <strong class="mnc-uc-page-cur">(<?= $p ?>)</strong>
                        <?php elseif ($p <= 8 || $p === $totalPages || abs($p - $page) <= 2): ?>
                            <a href="<?= $e($pageBase . '&page=' . $p) ?>"><?= $p ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= $e($pageBase . '&page=' . ($page + 1)) ?>">weiter &gt;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($mediaFiles === []): ?>
                <p class="mnc-muted" style="margin:0.5rem 0;">Keine Grafikdateien in <code>uploads/<?= $e($activeDirKey) ?>/</code> vorhanden.</p>
            <?php else: ?>
                <div class="mnc-gfx-grid">
                    <?php foreach ($mediaFiles as $idx => $mf): ?>
                        <label class="mnc-gfx-tile" onclick="mncPickGraphic('<?= $e($mf['filename']) ?>', '<?= $e($mf['rel_path']) ?>')">
                            <span class="mnc-gfx-name" title="<?= $e($mf['filename']) ?> (<?= round($mf['size'] / 1024, 1) ?> KB)"><?= $e($mf['filename']) ?></span>
                            <span class="mnc-gfx-thumb">
                                <img src="../<?= $e($mf['rel_path']) ?>" alt="<?= $e($mf['filename']) ?>" loading="lazy">
                            </span>
                            <input type="radio" name="mnc_gfx_sel" value="<?= $e($mf['filename']) ?>"<?= $idx === 0 ? ' checked' : '' ?> onchange="mncPickGraphic('<?= $e($mf['filename']) ?>', '<?= $e($mf['rel_path']) ?>')">
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Rechte Verzeichnis- & Dateiliste -->
        <aside class="mnc-gfx-right">
            <?php foreach ($allowedDirs as $dKey => $dLabel): ?>
                <a href="index.php?route=media&amp;dir=<?= $e($dKey) ?>" class="mnc-gfx-tree-item is-dir<?= $activeDirKey === $dKey ? ' is-active' : '' ?>">
                    <?= Icons::svg('folder', 14) ?>
                    <span><?= $e($dLabel) ?></span>
                </a>
            <?php endforeach; ?>

            <?php if ($allMediaFiles !== []): ?>
                <hr class="mnc-gfx-tree-sep">
                <?php foreach ($allMediaFiles as $af): ?>
                    <a href="#select-<?= $e($af['filename']) ?>" class="mnc-gfx-tree-item" onclick="mncPickGraphic('<?= $e($af['filename']) ?>', '<?= $e($af['rel_path']) ?>');return false;">
                        <?= Icons::svg('image', 13) ?>
                        <span><?= $e($af['filename']) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>
    </div>
</section>

<script>
function mncPickGraphic(filename, relPath) {
    var bb = document.getElementById('mncGfxBb');
    var del = document.getElementById('mncGfxDelFilename');
    if (bb) {
        bb.value = '[img]' + relPath + '[/img]';
        bb.focus();
        bb.select();
    }
    if (del) {
        del.value = filename;
    }
    document.querySelectorAll('input[name="mnc_gfx_sel"]').forEach(function (rb) {
        rb.checked = (rb.value === filename);
    });
}
</script>
