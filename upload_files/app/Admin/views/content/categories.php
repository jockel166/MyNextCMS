<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $categories */
/** @var array<string, mixed>|null $editCategory */
/** @var string $catMode */
/** @var list<array{filename: string, relative_path: string, size: int, mtime: int}> $categoryImages */
/** @var list<array{filename: string, relative_path: string, size: int, mtime: int}> $builtinIcons */
/** @var array<string, int> $imageUsage */
/** @var array<string, string> $typeLabels */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */

$catMode = $catMode ?? (is_array($editCategory) ? 'edit' : 'new');
$isEdit = $catMode === 'edit' && is_array($editCategory);
$editId = $isEdit ? (int)$editCategory['id'] : 0;
$currentImg = $isEdit ? trim((string)($editCategory['teaser_image'] ?? '')) : '';
$builtinIcons = $builtinIcons ?? [];
$allIcons = array_merge($categoryImages, $builtinIcons);
$curType = $isEdit ? (string)$editCategory['content_type'] : 'news';

$acpAssetUrl = static function (string $path): string {
    $clean = trim($path);
    if ($clean === '') {
        return '';
    }
    if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://') || str_starts_with($clean, '/')) {
        return $clean;
    }
    return '../' . ltrim($clean, '/');
};
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Kategorien verwalten</h2>
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Aktion wählen</strong></div>
            <div class="mnc-edit-ctrl">
                <select size="7" class="mnc-listbox-action" onchange="if(this.value){window.location.href=this.value;}">
                    <option value="index.php?route=content-categories" <?= $catMode === 'new' ? 'selected' : '' ?>>neue Kategorie erstellen</option>
                    <option value="index.php?route=content-categories&amp;mode=icon" <?= $catMode === 'icon' ? 'selected' : '' ?>>neues Icon hochladen</option>
                    <?php if ($categories !== []): ?>
                        <optgroup label="oder bestehende Kategorie editieren">
                            <?php foreach ($categories as $c): ?>
                                <?php $cid = (int)$c['id']; $cnt = (int)($c['items_count'] ?? 0); ?>
                                <option value="index.php?route=content-categories&amp;edit=<?= $cid ?>" <?= $isEdit && $cid === $editId ? 'selected' : '' ?>>
                                    <?= $e($c['title']) ?> (<?= $cnt ?> <?= $cnt === 1 ? 'Inhalt' : 'Inhalte' ?>)
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                </select>
            </div>
        </div>
    </div>
</section>

<?php if ($catMode === 'icon'): ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Neues Icon hochladen</h2>
    <form method="post" action="index.php?route=content-categories" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="cat_action" value="upload_icon">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Icon-Datei</strong>
                    <span>JPG, PNG oder WebP (max. 2 MB) in <code>uploads/catimages/</code>.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <input type="file" name="icon_file" accept="image/jpeg,image/png,image/webp" required>
                </div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Hochladen</button>
            <a class="mnc-btn" href="index.php?route=content-categories">Abbrechen</a>
        </div>
    </form>
</section>

<section class="mnc-card">
    <h2>Eigene hochgeladene Kategoriesymbole (<?= count($categoryImages) ?>)</h2>
    <?php if ($categoryImages === []): ?>
        <p class="mnc-muted" style="margin:0;">Noch keine eigenen Icons in <code>uploads/catimages/</code> hochgeladen.</p>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:0.55rem;">
            <?php foreach ($categoryImages as $img): ?>
                <?php $rel = $img['relative_path']; $usedCount = (int)($imageUsage[$rel] ?? 0); ?>
                <div style="border:1px solid var(--mnc-acp-border);border-radius:3px;padding:0.45rem;background:#f9fcfa;display:flex;flex-direction:column;align-items:center;gap:0.3rem;text-align:center;">
                    <div style="width:60px;height:60px;border-radius:3px;background:#fff;border:1px solid var(--mnc-acp-border);display:flex;align-items:center;justify-content:center;overflow:hidden;">
                        <img src="../<?= $e($rel) ?>" alt="<?= $e($img['filename']) ?>" style="max-width:100%;max-height:100%;object-fit:contain;padding:2px;">
                    </div>
                    <div style="font-size:10.5px;word-break:break-all;line-height:1.2;"><code><?= $e($img['filename']) ?></code></div>
                    <div class="mnc-muted" style="font-size:10.5px;"><?= round($img['size'] / 1024, 1) ?> KB &middot; <?= $usedCount ?>&times; genutzt</div>
                    <form method="post" action="index.php?route=content-categories" class="mnc-nav-inline-form" onsubmit="return confirm('Dieses Kategorie-Bild dauerhaft löschen?');">
                        <input type="hidden" name="cat_action" value="delete_icon">
                        <input type="hidden" name="icon_path" value="<?= $e($rel) ?>">
                        <button type="submit" class="mnc-acp-icobtn" title="Kategorie-Bild löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php else: ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEdit ? 'Kategorie bearbeiten: ' . $e((string)$editCategory['title']) : 'Neue Kategorie erstellen' ?></h2>
    <form method="post" action="index.php?route=content-categories" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="cat_action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>
        <input type="hidden" name="existing_image" id="mncCatImageValue" value="<?= $e($currentImg) ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kategoriename</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="title" required maxlength="160" value="<?= $isEdit ? $e((string)$editCategory['title']) : '' ?>">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="description" rows="2" maxlength="255"><?= $isEdit ? $e((string)($editCategory['description'] ?? '')) : '' ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Benutzerstatus</strong>
                    <span>Benötigter Benutzerstatus damit die Kategorie und deren Inhalte angezeigt werden.</span>
                </div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="min_role" style="max-width:200px;">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= (($isEdit ? (string)$editCategory['min_role'] : 'guest') === (string)$r['slug']) ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Kategorietyp</strong>
                    <span>Für welchen Content-Bereich soll diese Kategorie zur Verfügung stehen.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,175px));gap:0.3rem 1rem;">
                        <?php foreach ($typeLabels as $k => $lbl): ?>
                            <label class="mnc-checkbox">
                                <input type="radio" name="content_type" value="<?= $e($k) ?>" <?= $curType === $k ? 'checked' : '' ?>>
                                <span><?= $e($lbl) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Übergeordnete Kategorie</strong>
                    <span>Optional als Unterkategorie einordnen.</span>
                </div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="parent_id">
                        <option value="0">Hauptkategorie (Ebene 1)</option>
                        <?php foreach ($categories as $pc): ?>
                            <?php if ($isEdit && (int)$pc['id'] === $editId) { continue; } ?>
                            <option value="<?= (int)$pc['id'] ?>" <?= ($isEdit && (int)($editCategory['parent_id'] ?? 0) === (int)$pc['id']) ? 'selected' : '' ?>>
                                [<?= $e($typeLabels[(string)$pc['content_type']] ?? (string)$pc['content_type']) ?>] <?= $e($pc['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Sortierung</strong>
                    <span>Reihenfolge in Listen (kleinere Zahl zuerst).</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <input type="number" name="sorting" value="<?= $isEdit ? (int)$editCategory['sorting'] : 10 ?>" style="max-width:95px;">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Kategoriesymbol</strong>
                    <span>Vorschausymbole in 60&times;60 Pixeln</span>
                    <strong style="margin-top:0.35rem;">Ausgewähltes Kategoriesymbol</strong>
                    <div id="mncCatPreviewBox" style="width:62px;height:62px;margin-top:0.35rem;border:1px solid var(--mnc-acp-border, #9ab8a4);border-radius:3px;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden;padding:2px;">
                        <img id="mncCatPreviewImg" src="<?= $currentImg !== '' ? $e($acpAssetUrl($currentImg)) : '' ?>" alt="Kategoriesymbol" style="max-width:100%;max-height:100%;object-fit:contain;<?= $currentImg === '' ? 'display:none;' : '' ?>">
                        <span id="mncCatPreviewEmpty" class="mnc-muted" style="font-size:10px;text-align:center;<?= $currentImg !== '' ? 'display:none;' : '' ?>">Kein<br>Symbol</span>
                    </div>
                </div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-cat-icon-grid" id="mncCatIconGrid">
                        <button type="button" class="mnc-cat-icon-tile<?= $currentImg === '' ? ' is-selected' : '' ?>" data-icon-val="" title="Kein Symbol" style="font-size:10.5px;color:var(--mnc-acp-muted, #5a6e61);">Kein</button>
                        <?php foreach ($allIcons as $ico): ?>
                            <?php $rel = $ico['relative_path']; ?>
                            <button type="button" class="mnc-cat-icon-tile<?= $currentImg === $rel ? ' is-selected' : '' ?>" data-icon-val="<?= $e($rel) ?>" title="<?= $e($ico['filename']) ?>">
                                <img src="../<?= $e($rel) ?>" alt="<?= $e($ico['filename']) ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top:0.55rem;display:flex;align-items:center;gap:0.65rem;flex-wrap:wrap;">
                        <input type="file" name="teaser_image_file" id="mncCatIconFile" accept="image/jpeg,image/png,image/webp" style="max-width:290px;">
                        <a class="mnc-btn mnc-btn-sm" href="index.php?route=content-categories&amp;mode=icon"><?= Icons::svg('upload', 12) ?> Icon-Archiv verwalten</a>
                    </div>
                </div>
            </div>
            <?php if ($isEdit): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Löschen</strong>
                        <span>Das Löschen kann nicht rückgängig gemacht werden!</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <div style="display:flex;align-items:center;gap:0.55rem;flex-wrap:wrap;">
                            <input type="checkbox" name="delete_confirm" value="1" aria-label="Kategorie löschen">
                            <select name="delete_mode" style="flex:1;min-width:250px;">
                                <option value="keep">Inhalte behalten (Kategorie-Zuordnung entfernen)</option>
                                <option value="delete_items">Artikel und Themenbereiche löschen</option>
                                <?php foreach ($categories as $otherCat): ?>
                                    <?php if ((int)$otherCat['id'] === $editId) { continue; } ?>
                                    <option value="move:<?= (int)$otherCat['id'] ?>">Inhalte verschieben nach: <?= $e($otherCat['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=content-categories">Abbrechen</a>
        </div>
    </form>
</section>

<script>
(function () {
    var hiddenVal = document.getElementById('mncCatImageValue');
    var grid = document.getElementById('mncCatIconGrid');
    var img = document.getElementById('mncCatPreviewImg');
    var empty = document.getElementById('mncCatPreviewEmpty');
    var fileInput = document.getElementById('mncCatIconFile');

    function setPreview(src) {
        if (!img || !empty) return;
        if (!src) {
            img.style.display = 'none';
            img.src = '';
            empty.style.display = '';
        } else {
            img.src = (/^(https?:\/\/|\/|data:)/.test(src) ? src : '../' + src.replace(/^\/+/, ''));
            img.style.display = 'block';
            empty.style.display = 'none';
        }
    }

    if (grid) {
        grid.addEventListener('click', function (ev) {
            var btn = ev.target && ev.target.closest ? ev.target.closest('[data-icon-val]') : null;
            if (!btn) return;
            grid.querySelectorAll('.mnc-cat-icon-tile').forEach(function (b) { b.classList.remove('is-selected'); });
            btn.classList.add('is-selected');
            var val = btn.getAttribute('data-icon-val') || '';
            if (hiddenVal) hiddenVal.value = val;
            setPreview(val);
        });
    }
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files[0]) {
                var r = new FileReader();
                r.onload = function (e) { setPreview(String(e.target && e.target.result ? e.target.result : '')); };
                r.readAsDataURL(fileInput.files[0]);
            }
        });
    }
})();
</script>
<?php endif; ?>
