<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var list<array<string, mixed>> $smilies */
/** @var array<string, mixed>|null $editSmiley */
/** @var list<int> $popupIds */
/** @var callable $e */

$mode = $mode ?? 'list';
$editSmiley = $editSmiley ?? null;
$isEdit = is_array($editSmiley);
$popupSet = array_flip(array_map('intval', $popupIds ?? []));
$curDisplay = ($isEdit && isset($popupSet[(int)$editSmiley['id']])) ? 'popup' : ($isEdit ? 'inline' : 'popup');
?>

<?php if ($mode === 'form'): ?>
<!-- Ansicht 2: 1:1 Smilie Erstellen / Bearbeiten (eigenes Fenster) -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">
        <?= Icons::svg($isEdit ? 'edit' : 'plus', 14) ?>
        <?= $isEdit ? 'Smilie Bearbeiten: ' . $e((string)$editSmiley['code']) : 'Smilie Erstellen' ?>
    </h2>
    <form method="post" action="index.php?route=smilies" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="smiley_action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$editSmiley['id'] ?>"><?php endif; ?>

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Smilie</strong></div>
                <div class="mnc-edit-ctrl mnc-sm-preview" style="text-align:left;">
                    <?php if ($isEdit && (string)($editSmiley['image_path'] ?? '') !== ''): ?>
                        <img src="../<?= $e((string)$editSmiley['image_path']) ?>" alt="<?= $e((string)$editSmiley['label']) ?>">
                    <?php elseif ($isEdit && (string)($editSmiley['symbol'] ?? '') !== ''): ?>
                        <span><?= $e((string)$editSmiley['symbol']) ?></span>
                    <?php else: ?>
                        <span class="mnc-muted" style="font-size:12px;">Vorschau erscheint nach dem Speichern</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Code</strong></div>
                <div class="mnc-edit-ctrl">
                    <input type="text" name="code" required maxlength="32" value="<?= $isEdit ? $e((string)$editSmiley['code']) : '' ?>" placeholder="z. B. :smile:" style="width:260px;max-width:100%;">
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Pfadangabe</strong>
                    <span>Dateipfad ausgehend vom Installationsverzeichnis.<br>Wahlweise können Sie direkt eine neue Grafik hochladen oder ein Emoji-Zeichen verwenden.</span>
                </div>
                <div class="mnc-edit-ctrl" style="display:flex;flex-direction:column;gap:0.4rem;">
                    <input type="text" name="image_path" maxlength="255" value="<?= $isEdit ? $e((string)$editSmiley['image_path']) : '' ?>" placeholder="uploads/smilies/..." style="width:280px;max-width:100%;">
                    <input type="file" name="smiley_image_file" accept="image/jpeg,image/png,image/webp,image/gif" style="max-width:300px;">
                    <input type="text" name="symbol" maxlength="16" value="<?= $isEdit ? $e((string)$editSmiley['symbol']) : '' ?>" placeholder="Optional: Emoji-Zeichen (z. B. 😊)" style="width:220px;max-width:100%;">
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Bedeutung</strong></div>
                <div class="mnc-edit-ctrl">
                    <input type="text" name="label" maxlength="64" value="<?= $isEdit ? $e((string)$editSmiley['label']) : '' ?>" placeholder="z. B. Lächeln" style="width:260px;max-width:100%;">
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige</strong></div>
                <div class="mnc-edit-ctrl">
                    <select name="display_mode" size="2" class="mnc-sm-display-select">
                        <option value="inline"<?= $curDisplay === 'inline' ? ' selected' : '' ?>>Direkte Anzeige neben dem Eingabefeld</option>
                        <option value="popup"<?= $curDisplay === 'popup' ? ' selected' : '' ?>>Anzeige im Pop-Up-Fenster</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn mnc-btn-primary mnc-uc-cancel-btn" href="index.php?route=smilies">Abbrechen</a>
        </div>
    </form>
</section>
<?php else: ?>
<!-- Ansicht 1: 1:1 Smilies Übersicht -->
<?php $firstSmileyId = $smilies !== [] ? (int)$smilies[0]['id'] : 0; ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('palette', 14) ?> Smilies verwalten (<?= count($smilies) ?>)</span>
        <span style="display:flex;gap:0.4rem;flex-wrap:wrap;">
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=smilies&amp;tab=new" target="_blank" rel="noopener" style="background:#ffffff;color:var(--mnc-acp-th-text, #14532d);border-color:#ffffff;font-weight:700;">
                <?= Icons::svg('plus', 12) ?> Neuen Smilie erstellen
            </a>
            <form method="post" action="index.php?route=smilies" class="mnc-nav-inline-form" style="margin:0;">
                <input type="hidden" name="smiley_action" value="seed_defaults">
                <button type="submit" class="mnc-btn mnc-btn-sm" style="background:rgba(255,255,255,0.16);color:#ffffff;border-color:rgba(255,255,255,0.4);">Standard-Smilies importieren</button>
            </form>
        </span>
    </h2>

    <?php if ($smilies === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.9rem 1rem;">
            Es sind noch keine Datenbank-Smilies gespeichert (die integrierten Standard-Smilies sind aktiv). Nutzen Sie oben <strong>Standard-Smilies importieren</strong> oder <strong>Neuen Smilie erstellen</strong>.
        </p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table mnc-sm-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:42px;text-align:center;">Wahl</th>
                        <th style="width:140px;text-align:center;">Smilie</th>
                        <th style="width:140px;">Code</th>
                        <th>Bedeutung</th>
                        <th>Pfadangabe</th>
                        <th style="width:95px;text-align:right;">Anzeige</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($smilies as $idx => $sm): ?>
                    <?php
                        $sid = (int)$sm['id'];
                        $isPopup = isset($popupSet[$sid]);
                        $hasImg = (string)($sm['image_path'] ?? '') !== '';
                    ?>
                    <tr onclick="mncPickSmiley(<?= $sid ?>)" style="cursor:pointer;">
                        <td style="text-align:center;">
                            <input type="radio" name="mnc_sm_pick" value="<?= $sid ?>"<?= $idx === 0 ? ' checked' : '' ?> onchange="mncPickSmiley(<?= $sid ?>)">
                        </td>
                        <td class="mnc-sm-preview">
                            <?php if ($hasImg): ?>
                                <img src="../<?= $e((string)$sm['image_path']) ?>" alt="<?= $e((string)$sm['label']) ?>">
                            <?php else: ?>
                                <?= $e((string)$sm['symbol']) ?>
                            <?php endif; ?>
                        </td>
                        <td><code><?= $e((string)$sm['code']) ?></code></td>
                        <td><?= $e((string)$sm['label']) ?></td>
                        <td><?= $hasImg ? $e((string)$sm['image_path']) : '<span class="mnc-muted">Emoji: ' . $e((string)$sm['symbol']) . '</span>' ?></td>
                        <td style="text-align:right;"><?= $isPopup ? 'Pop-Up' : 'Direkt' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <a class="mnc-btn mnc-btn-primary" href="index.php?route=smilies&amp;tab=new" target="_blank" rel="noopener">Neuen Smilie erstellen</a>
            <a id="mncSmEditLink" class="mnc-btn mnc-btn-primary mnc-uc-cancel-btn" href="index.php?route=smilies&amp;edit=<?= $firstSmileyId ?>" target="_blank" rel="noopener">Ausgewählten bearbeiten</a>
            <form method="post" action="index.php?route=smilies" style="margin:0;display:inline;" onsubmit="return confirm('Ausgewählten Smilie wirklich dauerhaft löschen?');">
                <input type="hidden" name="smiley_action" value="delete">
                <input type="hidden" name="id" id="mncSmDelId" value="<?= $firstSmileyId ?>">
                <button type="submit" class="mnc-im-foot-btn">Ausgewählten löschen</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<script>
function mncPickSmiley(id) {
    var editLink = document.getElementById('mncSmEditLink');
    var delInput = document.getElementById('mncSmDelId');
    if (editLink) editLink.href = 'index.php?route=smilies&edit=' + id;
    if (delInput) delInput.value = String(id);
    document.querySelectorAll('input[name="mnc_sm_pick"]').forEach(function (rb) {
        rb.checked = (Number(rb.value) === Number(id));
    });
}
</script>
<?php endif; ?>
