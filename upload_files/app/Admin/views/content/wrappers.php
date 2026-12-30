<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $wrappers */
/** @var array<string, mixed>|null $editWrapper */
/** @var list<array<string, mixed>> $roles */
/** @var callable $e */
$editWrapper = $editWrapper ?? null;
$isEdit = $editWrapper !== null;
$reqConsent = !$isEdit || !empty($editWrapper['require_consent']);
$mr = (string)($editWrapper['min_role'] ?? 'guest');
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEdit ? 'Externen Inhalt bearbeiten (#' . (int)$editWrapper['id'] . ')' : 'Externen Inhalt anlegen' ?></h2>
    <form method="post" action="index.php?route=wrappers" style="margin:0;">
        <input type="hidden" name="wrapper_action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editWrapper['id'] ?? 0) ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel</strong><span>Überschrift der eingebetteten Seite.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="title" value="<?= $e((string)($editWrapper['title'] ?? '')) ?>" required maxlength="160"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Verweis oder Ziel-URL</strong><span>Vollständige URL (<code>https://...</code>) der einzubindenden Seite.</span></div>
                <div class="mnc-edit-ctrl"><input type="url" name="target_url" value="<?= $e((string)($editWrapper['target_url'] ?? '')) ?>" required maxlength="500" placeholder="https://..." style="max-width:460px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Slug (optional)</strong><span>Individueller Kurzname für den Aufruf.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="slug" value="<?= $e((string)($editWrapper['slug'] ?? '')) ?>" maxlength="64" placeholder="automatisch-aus-titel"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Darstellung &amp; Höhe</strong><span>DSGVO 2-Klick-Schutz und Höhe des iFrames in Pixeln.</span></div>
                <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                    <div class="mnc-radio-row">
                        <label><input type="radio" name="require_consent" value="1" <?= $reqConsent ? 'checked' : '' ?>> 2-Klick iFrame (DSGVO)</label>
                        <label><input type="radio" name="require_consent" value="0" <?= !$reqConsent ? 'checked' : '' ?>> Direkt iFrame</label>
                    </div>
                    <div class="mnc-unit-field"><input type="number" name="height_px" value="<?= (int)($editWrapper['height_px'] ?? 680) ?>" min="240" max="2000" style="width:74px;"><span class="mnc-unit-badge">px</span></div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Zugriffsrecht</strong><span>Ab welchem Benutzerstatus ist der Inhalt aufrufbar?</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="min_role" style="max-width:200px;">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= $mr === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong><span>Optionaler Hinweistext über der Einbettung.</span></div>
                <div class="mnc-edit-ctrl"><textarea name="description" rows="2" maxlength="400"><?= $e((string)($editWrapper['description'] ?? '')) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox"><input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($editWrapper['is_active'])) ? 'checked' : '' ?>><span>Aktiv (im Frontend aufrufbar)</span></label>
                </div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=wrappers">Abbrechen</a>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Angelegte Externe Inhalte (<?= count($wrappers) ?>)</h2>
    <?php if ($wrappers === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.85rem;">Noch keine Content-Wrapper vorhanden.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead><tr><th>ID</th><th>Direkter Aufruf</th><th>Titel &amp; Ziel-URL</th><th>Darstellung</th><th>Status</th><th>Optionen</th></tr></thead>
                <tbody>
                <?php foreach ($wrappers as $w): ?>
                    <tr>
                        <td>#<?= (int)$w['id'] ?></td>
                        <td><code>index.php?route=embed&amp;id=<?= (int)$w['id'] ?></code></td>
                        <td><strong><?= $e($w['title']) ?></strong><div class="mnc-muted" style="font-size:11px;word-break:break-all;"><?= $e($w['target_url']) ?></div></td>
                        <td><?= !empty($w['require_consent']) ? '2-Klick iFrame' : 'Direkt iFrame' ?> (<?= (int)$w['height_px'] ?> px)</td>
                        <td><?= !empty($w['is_active']) ? '<span class="mnc-pill mnc-pill-ok">Aktiv</span>' : '<span class="mnc-pill">Aus</span>' ?></td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex;gap:0.25rem;align-items:center;">
                                <a class="mnc-acp-icobtn" href="index.php?route=wrappers&amp;edit=<?= (int)$w['id'] ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= \MyNextCMS\Services\Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=wrappers" class="mnc-nav-inline-form" onsubmit="return confirm('Wrapper wirklich löschen?');">
                                    <input type="hidden" name="wrapper_action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Wrapper löschen" aria-label="Löschen"><?= \MyNextCMS\Services\Icons::svg('trash', 16) ?></button>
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
