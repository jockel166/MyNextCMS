<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $fields */
/** @var array<string, mixed>|null $editField */
/** @var callable $e */
$typeLabels = [
    'text' => 'Einzeiliger Text',
    'url' => 'Webadresse (URL)',
    'textarea' => 'Mehrzeiliger Text',
    'select' => 'Auswahlmenü (Dropdown)',
    'checkbox' => 'Checkbox (Ja / Nein)',
];
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg($editField !== null ? 'edit' : 'plus', 14) ?> <?= $editField !== null ? 'Profilfeld bearbeiten (#' . (int)$editField['id'] . ')' : 'Neues Profilfeld anlegen' ?></span>
        <?php if ($editField !== null): ?>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=profile-fields" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('plus', 12) ?> Neues Profilfeld</a>
        <?php endif; ?>
    </h2>
    <form method="post" action="index.php?route=profile-fields" style="margin:0;">
        <input type="hidden" name="pf_action" value="save_field">
        <input type="hidden" name="field_id" value="<?= (int)($editField['id'] ?? 0) ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Feldname *</strong><span>Bezeichnung des Felds im Benutzerprofil.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="label" value="<?= $e((string)($editField['label'] ?? '')) ?>" required maxlength="100" placeholder="z. B. Lieblingsspiel"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Feldtyp</strong><span>Eingabetyp im Benutzerprofil.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <?php $curType = (string)($editField['field_type'] ?? 'text'); ?>
                    <select name="field_type">
                        <?php foreach ($typeLabels as $k => $lbl): ?>
                            <option value="<?= $e($k) ?>" <?= $curType === $k ? 'selected' : '' ?>><?= $e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung</strong><span>Anzeigereihenfolge der Profilfelder.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="sorting" value="<?= (int)($editField['sorting'] ?? 10) ?>" style="max-width:95px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Auswahl-Optionen</strong><span>Nur bei Feldtyp „Auswahlmenü“ (eine Option pro Zeile).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="options_text" rows="3" placeholder="PC&#10;PlayStation&#10;Xbox"><?= $e(implode("\n", is_array($editField['options'] ?? null) ? $editField['options'] : [])) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sichtbarkeit</strong><span>Öffentliche Anzeige im Benutzerprofil.</span></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox"><input type="checkbox" name="is_public" value="1" <?= ($editField === null || !empty($editField['is_public'])) ? 'checked' : '' ?>> <span>Im öffentlichen Profil anzeigen</span></label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Pflichtfeld</strong><span>Muss bei der Profilbearbeitung ausgefüllt werden.</span></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox"><input type="checkbox" name="is_required" value="1" <?= !empty($editField['is_required']) ? 'checked' : '' ?>> <span>Pflichtfeld</span></label>
                </div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Speichern</button>
            <?php if ($editField !== null): ?>
                <a class="mnc-btn" href="index.php?route=profile-fields">Abbrechen</a>
            <?php else: ?>
                <button type="reset" class="mnc-btn">Abbrechen</button>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('edit', 14) ?> Angelegte Profilfelder (<?= count($fields) ?>)</h2>
    <?php if ($fields === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine eigenen Profilfelder vorhanden.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:60px;">Sort.</th>
                        <th>Bezeichnung</th>
                        <th>Schlüssel</th>
                        <th>Typ</th>
                        <th>Optionen</th>
                        <th style="width:165px;">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($fields as $f): ?>
                    <tr>
                        <td><?= (int)$f['sorting'] ?></td>
                        <td><strong><?= $e($f['label']) ?></strong></td>
                        <td><code><?= $e($f['field_key']) ?></code></td>
                        <td><span class="mnc-pill"><?= $e($typeLabels[(string)$f['field_type']] ?? (string)$f['field_type']) ?></span></td>
                        <td><?= !empty($f['is_public']) ? 'Öffentlich' : 'Intern' ?><?= !empty($f['is_required']) ? ' &middot; Pflicht' : '' ?></td>
                        <td>
                            <div style="display:flex;gap:0.25rem;align-items:center;">
                                <a class="mnc-acp-icobtn" href="index.php?route=profile-fields&amp;edit=<?= (int)$f['id'] ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=profile-fields" class="mnc-nav-inline-form">
                                    <input type="hidden" name="pf_action" value="delete_field"><input type="hidden" name="field_id" value="<?= (int)$f['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Profilfeld löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
