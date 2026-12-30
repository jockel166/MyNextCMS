<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $teasers */
/** @var array<string, mixed>|null $editTeaser */
/** @var callable $e */
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg($editTeaser !== null ? 'edit' : 'plus', 14) ?> <?= $editTeaser !== null ? 'Teaser-Slide bearbeiten' : 'Neuen Teaser-Slide anlegen' ?></span>
        <?php if ($editTeaser !== null): ?>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=teasers" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('plus', 12) ?> Neuer Slide</a>
        <?php endif; ?>
    </h2>
    <form method="post" action="index.php?route=teasers" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="teaser_action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editTeaser['id'] ?? 0) ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Überschrift *</strong><span>Titel des Teaser-Slides im Startseiten-Slider.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="title" required maxlength="180" value="<?= $e((string)($editTeaser['title'] ?? '')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Kurztext / Untertitel</strong><span>Optionale Beschreibung unter der Überschrift.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="subtitle" maxlength="320" value="<?= $e((string)($editTeaser['subtitle'] ?? '')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Ziel-Link</strong><span>URL, zu der der Teaser-Button verlinkt.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="target_url" maxlength="500" value="<?= $e((string)($editTeaser['target_url'] ?? 'index.php?route=news')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Button-Text</strong><span>Beschriftung der Schaltfläche im Slide.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="button_label" maxlength="64" value="<?= $e((string)($editTeaser['button_label'] ?? 'Mehr erfahren')) ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Hintergrundbild (Pfad / URL)</strong><span>Relativer Pfad zu einem bereits hochgeladenen Bild.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="image_url" maxlength="255" value="<?= $e((string)($editTeaser['image_url'] ?? '')) ?>" placeholder="uploads/media/banner.webp"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Bild-Upload (optional)</strong><span>Direkt-Upload für ein neues Slider-Bild (JPG, PNG, WebP).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung</strong><span>Anzeigereihenfolge der Slides im Slider.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="sorting" value="<?= (int)($editTeaser['sorting'] ?? 10) ?>" style="max-width:95px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status</strong><span>Sichtbarkeit im Frontend-Slider.</span></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox"><input type="checkbox" name="is_active" value="1" <?= ($editTeaser === null || !empty($editTeaser['is_active'])) ? 'checked' : '' ?>> <span>Slide aktiv</span></label>
                </div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Speichern</button>
            <?php if ($editTeaser !== null): ?>
                <a class="mnc-btn" href="index.php?route=teasers">Abbrechen</a>
            <?php else: ?>
                <button type="reset" class="mnc-btn">Abbrechen</button>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('star', 14) ?> Aktuelle Teaser-Slides (<?= count($teasers) ?>)</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-frontpage" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('settings', 12) ?> Startseiten-Optionen</a>
    </h2>
    <?php if ($teasers === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine Slides angelegt.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:60px;">Sort.</th>
                        <th>Titel &amp; Untertitel</th>
                        <th>Ziel-Link</th>
                        <th style="width:85px;">Status</th>
                        <th style="width:165px;">Aktion</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($teasers as $ts): ?>
                    <tr>
                        <td><?= (int)$ts['sorting'] ?></td>
                        <td>
                            <strong><?= $e((string)$ts['title']) ?></strong>
                            <?php if ((string)($ts['subtitle'] ?? '') !== ''): ?>
                                <div class="mnc-muted" style="font-size:11px;"><?= $e((string)$ts['subtitle']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><code><?= $e((string)($ts['target_url'] ?? '')) ?></code></td>
                        <td><span class="mnc-pill <?= !empty($ts['is_active']) ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>"><?= !empty($ts['is_active']) ? 'Aktiv' : 'Aus' ?></span></td>
                        <td>
                            <div style="display:flex;gap:0.25rem;align-items:center;">
                                <a class="mnc-acp-icobtn" href="index.php?route=teasers&amp;edit=<?= (int)$ts['id'] ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=teasers" class="mnc-nav-inline-form">
                                    <input type="hidden" name="teaser_action" value="delete"><input type="hidden" name="id" value="<?= (int)$ts['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Teaser löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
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
