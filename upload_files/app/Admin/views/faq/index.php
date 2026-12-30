<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $activeTab */
/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $items */
/** @var array<string, mixed>|null $editCategory */
/** @var array<string, mixed>|null $editItem */
/** @var int $catFilter */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */

$activeTab = $activeTab ?? 'overview';
$isEditCat = is_array($editCategory);
$isEditItem = is_array($editItem);
$editCatId = $isEditCat ? (int)$editCategory['id'] : 0;
$editItemId = $isEditItem ? (int)$editItem['id'] : 0;
?>

<?php if ($activeTab === 'compose'): ?>
<!-- ==================== FAQ EINTRAG ERSTELLEN / ÄNDERN ==================== -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEditItem ? 'FAQ Eintrag ändern (#' . $editItemId . ')' : 'FAQ Eintrag erstellen/ändern' ?></h2>
    <form method="post" action="index.php?route=faqs" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="faq_action" value="<?= $isEditItem ? 'update_item' : 'create_item' ?>">
        <?php if ($isEditItem): ?><input type="hidden" name="id" value="<?= $editItemId ?>"><?php endif; ?>

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Rubrik auswählen</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="category_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ($isEditItem && (int)$editItem['category_id'] === (int)$c['id']) ? 'selected' : '' ?>>
                                <?= $e($c['title']) ?> (ID: <?= (int)$c['id'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Frage</strong></div>
                <div class="mnc-edit-ctrl">
                    <input type="text" name="question" required maxlength="255" value="<?= $isEditItem ? $e((string)$editItem['question']) : '' ?>" style="max-width:480px;">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Erläuterung</strong>
                    <span>Kurz Erklärung zur Fragestellung. Kann frei bleiben.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="subtitle" rows="2" maxlength="255"><?= $isEditItem ? $e((string)($editItem['subtitle'] ?? '')) : '' ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Antwort</strong>
                    <span>BB-Code &amp; Smilies möglich.</span>
                    <div style="margin-top:0.45rem;padding:0.45rem 0.55rem;background:var(--mnc-acp-surface-soft, #f0f8f2);border:1px dashed var(--mnc-acp-accent, #7db08c);border-radius:3px;display:flex;flex-direction:column;gap:0.3rem;">
                        <button type="button" class="mnc-btn mnc-btn-sm" id="mncFaqReadFileBtn"><?= Icons::svg('folder', 13) ?> Datei einlesen</button>
                        <input type="file" name="answer_file" id="mncFaqFileInput" accept=".txt,.htm,.html,.md,.csv,text/plain,text/html" style="display:none;">
                        <span id="mncFaqFileStatus" style="font-size:10.5px;color:var(--mnc-acp-muted, #2b4a36);">Lädt <code>.txt</code> / <code>.html</code> / <code>.md</code> direkt ins Antwortfeld.</span>
                    </div>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="answer" id="mncFaqAnswerArea" rows="10" data-mnc-bbcode="1" required><?= $isEditItem ? $e((string)$editItem['answer']) : '' ?></textarea>
                </div>
            </div>

            <div class="mnc-edit-subhead">Einstellungen</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Zugriffsrecht</strong><span>Ab welchem Benutzerstatus ist diese Frage sichtbar?</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="min_role" style="max-width:200px;">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= (($isEditItem ? (string)$editItem['min_role'] : 'guest') === (string)$r['slug']) ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung</strong><span>Reihenfolge innerhalb der Rubrik.</span></div>
                <div class="mnc-edit-ctrl">
                    <input type="number" name="sorting" value="<?= $isEditItem ? (int)$editItem['sorting'] : 10 ?>" style="max-width:95px;">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status</strong><span>Sichtbarkeit im Frontend.</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-radio-row">
                        <label><input type="radio" name="is_active" value="1" <?= (!$isEditItem || !empty($editItem['is_active'])) ? 'checked' : '' ?>> aktiv (sichtbar)</label>
                        <label><input type="radio" name="is_active" value="0" <?= ($isEditItem && empty($editItem['is_active'])) ? 'checked' : '' ?>> versteckt</label>
                    </div>
                </div>
            </div>
            <?php if ($isEditItem): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Löschen</strong>
                        <span>Das Löschen kann nicht rückgängig gemacht werden!</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox" style="color:#991b1b;font-weight:600;">
                            <input type="checkbox" name="delete_confirm" value="1">
                            <span>Diese FAQ-Frage beim Speichern dauerhaft löschen</span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=faqs">Abbrechen</a>
        </div>
    </form>
</section>

<script>
(function () {
    var btn = document.getElementById('mncFaqReadFileBtn');
    var inp = document.getElementById('mncFaqFileInput');
    var area = document.getElementById('mncFaqAnswerArea');
    var statusEl = document.getElementById('mncFaqFileStatus');
    if (btn && inp && area) {
        btn.addEventListener('click', function () { inp.click(); });
        inp.addEventListener('change', function () {
            if (!inp.files || !inp.files[0]) return;
            var f = inp.files[0];
            if (f.size > 512 * 1024) {
                if (statusEl) statusEl.textContent = 'Datei ist größer als 512 KB.';
                inp.value = '';
                return;
            }
            var reader = new FileReader();
            reader.onload = function (ev) {
                var txt = String(ev.target && ev.target.result ? ev.target.result : '');
                if (txt !== '') {
                    area.value = txt;
                    area.dispatchEvent(new Event('input', { bubbles: true }));
                    if (statusEl) statusEl.textContent = 'Eingelesen: ' + f.name + ' (' + txt.length + ' Zeichen)';
                }
            };
            reader.readAsText(f, 'UTF-8');
        });
    }
})();
</script>

<?php elseif ($activeTab === 'categories'): ?>
<!-- ==================== FAQ KATEGORIEN ==================== -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">FAQ Kategorien</h2>
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Aktion wählen</strong></div>
            <div class="mnc-edit-ctrl">
                <select size="6" class="mnc-listbox-action" onchange="if(this.value){window.location.href=this.value;}">
                    <option value="index.php?route=faqs&amp;tab=categories" <?= !$isEditCat ? 'selected' : '' ?>>Neue Kategorie erstellen</option>
                    <?php if ($categories !== []): ?>
                        <optgroup label="oder bestehende Kategorie editieren">
                            <?php foreach ($categories as $c): ?>
                                <?php $cid = (int)$c['id']; ?>
                                <option value="index.php?route=faqs&amp;tab=categories&amp;edit_cat=<?= $cid ?>" <?= $isEditCat && $cid === $editCatId ? 'selected' : '' ?>>
                                    <?= $e($c['title']) ?> (ID: <?= $cid ?> &ndash; <?= (int)($c['items_count'] ?? 0) ?> Fragen)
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
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEditCat ? 'Kategorie erstellen/ändern: ' . $e((string)$editCategory['title']) : 'Neue FAQ-Kategorie erstellen' ?></h2>
    <form method="post" action="index.php?route=faqs" style="margin:0;">
        <input type="hidden" name="faq_action" value="<?= $isEditCat ? 'update_cat' : 'create_cat' ?>">
        <?php if ($isEditCat): ?><input type="hidden" name="id" value="<?= $editCatId ?>"><?php endif; ?>

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="title" required maxlength="140" value="<?= $isEditCat ? $e((string)$editCategory['title']) : '' ?>">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="description" rows="2" maxlength="255"><?= $isEditCat ? $e((string)($editCategory['description'] ?? '')) : '' ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Sortierung</strong>
                    <span>Reihenfolge der Kategorie in der FAQ-Übersicht (kleinere Zahl zuerst).</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <input type="number" name="sorting" value="<?= $isEditCat ? (int)$editCategory['sorting'] : 10 ?>" style="max-width:95px;">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Zugriffsrecht (Mindeststatus)</strong>
                    <span>Legt fest, ab welchem Benutzerstatus diese FAQ-Kategorie sichtbar ist.</span>
                </div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="min_role" style="max-width:200px;">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= (($isEditCat ? (string)$editCategory['min_role'] : 'guest') === (string)$r['slug']) ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php if ($isEditCat): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Löschen &amp; Einträge</strong>
                        <span>Wählen Sie aus, was mit den Einträgen der Kategorie geschehen soll, wenn die Kategorie gelöscht wird.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <div style="display:flex;align-items:center;gap:0.55rem;flex-wrap:wrap;">
                            <input type="checkbox" name="delete_confirm" value="1" aria-label="FAQ-Kategorie löschen">
                            <select name="move_to_cat_id" style="flex:1;min-width:250px;">
                                <option value="0">Zugeordnete Fragen mitlöschen</option>
                                <?php foreach ($categories as $tc): ?>
                                    <?php if ((int)$tc['id'] === $editCatId) { continue; } ?>
                                    <option value="<?= (int)$tc['id'] ?>">Fragen verschieben nach: <?= $e($tc['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=faqs&amp;tab=categories">Abbrechen</a>
        </div>
    </form>
</section>

<?php else: ?>
<!-- ==================== FAQ ÜBERSICHT ==================== -->
<div class="mnc-acp-page-head">
    <h1><?= Icons::svg('help-circle', 17) ?> FAQ Übersicht (<?= count($items) ?> Einträge)</h1>
    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
        <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=faqs&amp;tab=compose"><?= Icons::svg('plus', 13) ?> Frage hinzufügen</a>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=faqs&amp;tab=categories"><?= Icons::svg('layers', 13) ?> FAQ Kategorie</a>
    </div>
</div>

<section class="mnc-card">
    <h2>FAQ Archiv</h2>
    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;margin-bottom:0.65rem;">
        <a class="mnc-btn mnc-btn-sm <?= $catFilter === 0 ? 'mnc-btn-primary' : '' ?>" href="index.php?route=faqs">Alle</a>
        <?php foreach ($categories as $c): ?>
            <a class="mnc-btn mnc-btn-sm <?= $catFilter === (int)$c['id'] ? 'mnc-btn-primary' : '' ?>" href="index.php?route=faqs&amp;cat=<?= (int)$c['id'] ?>"><?= $e($c['title']) ?> (<?= (int)($c['items_count'] ?? 0) ?>)</a>
        <?php endforeach; ?>
    </div>
    <?php if ($items === []): ?>
        <p class="mnc-muted" style="margin:0;">Noch keine FAQ-Einträge in dieser Auswahl vorhanden.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table">
                <thead><tr><th>Rubrik</th><th>Frage &amp; Erläuterung</th><th>Status</th><th>Aktion</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <?php $fid = (int)$it['id']; ?>
                    <tr>
                        <td><?= $e($it['category_title'] ?: 'Allgemein') ?></td>
                        <td>
                            <strong><?= $e($it['question']) ?></strong>
                            <?php if (trim((string)($it['subtitle'] ?? '')) !== ''): ?>
                                <div class="mnc-muted" style="font-size:11px;"><?= $e($it['subtitle']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="mnc-pill <?= !empty($it['is_active']) ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>"><?= !empty($it['is_active']) ? 'Aktiv' : 'Versteckt' ?></span></td>
                        <td>
                            <div style="display:flex;gap:0.25rem;align-items:center;flex-wrap:wrap;">
                                <a class="mnc-acp-icobtn" href="index.php?route=faqs&amp;tab=compose&amp;edit_item=<?= $fid ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=faqs" class="mnc-nav-inline-form">
                                    <input type="hidden" name="faq_action" value="toggle_item">
                                    <input type="hidden" name="id" value="<?= $fid ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="<?= !empty($it['is_active']) ? 'Ausblenden' : 'Aktivieren' ?>" aria-label="<?= !empty($it['is_active']) ? 'Ausblenden' : 'Aktivieren' ?>"><?= Icons::svg(!empty($it['is_active']) ? 'eye' : 'check', 16) ?></button>
                                </form>
                                <form method="post" action="index.php?route=faqs" class="mnc-nav-inline-form" onsubmit="return confirm('FAQ-Frage wirklich löschen?');">
                                    <input type="hidden" name="faq_action" value="delete_item">
                                    <input type="hidden" name="id" value="<?= $fid ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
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
<?php endif; ?>
