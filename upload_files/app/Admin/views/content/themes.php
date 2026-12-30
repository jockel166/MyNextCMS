<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $themes */
/** @var list<array<string, mixed>> $categories */
/** @var array<string, mixed>|null $editTheme */
/** @var array<string, string> $typeLabels */
/** @var callable $e */

$isEdit = is_array($editTheme);
$editId = $isEdit ? (int)$editTheme['id'] : 0;
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Artikelthemen verwalten</h2>
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label">
                <strong>Aktion auswählen</strong>
                <span>* Anzahl der Inhalte</span>
            </div>
            <div class="mnc-edit-ctrl">
                <select size="7" class="mnc-listbox-action" onchange="if(this.value){window.location.href=this.value;}">
                    <option value="index.php?route=content-themes" <?= !$isEdit ? 'selected' : '' ?>>Neuen Themenbereich erstellen</option>
                    <?php if ($themes !== []): ?>
                        <optgroup label="oder bestehenden Themenbereich editieren">
                            <?php foreach ($themes as $th): ?>
                                <?php $tid = (int)$th['id']; ?>
                                <option value="index.php?route=content-themes&amp;edit=<?= $tid ?>" <?= $isEdit && $tid === $editId ? 'selected' : '' ?>>
                                    <?= $e($th['title']) ?> (<?= (int)($th['items_count'] ?? 0) ?>*)
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                </select>
            </div>
        </div>
    </div>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEdit ? 'Themenbereich bearbeiten' : 'Neuen Themenbereich erstellen' ?></h2>
    <form method="post" action="index.php?route=content-themes" style="margin:0;">
        <input type="hidden" name="theme_action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Themenname</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="title" required maxlength="160" value="<?= $isEdit ? $e((string)$editTheme['title']) : '' ?>">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Kategorie</strong>
                    <span>Optionale Zuordnung zu einer Inhalts-Kategorie.</span>
                </div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="category_id">
                        <option value="0">Alle Kategorien (übergreifend)</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= ($isEdit && (int)($editTheme['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                                [<?= $e($typeLabels[(string)$cat['content_type']] ?? (string)$cat['content_type']) ?>] <?= $e($cat['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="description" rows="2" maxlength="255"><?= $isEdit ? $e((string)($editTheme['description'] ?? '')) : '' ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung</strong></div>
                <div class="mnc-edit-ctrl">
                    <input type="number" name="sorting" value="<?= $isEdit ? (int)$editTheme['sorting'] : 10 ?>" style="max-width:95px;">
                </div>
            </div>
            <?php if ($isEdit): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Löschen</strong>
                        <span>Das Löschen kann nicht rückgängig gemacht werden! Zugeordnete Inhalte bleiben erhalten.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox" style="color:#991b1b;font-weight:600;">
                            <input type="checkbox" name="delete_confirm" value="1">
                            <span>Themenbereich beim Speichern dauerhaft löschen</span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=content-themes">Abbrechen</a>
        </div>
    </form>
</section>
