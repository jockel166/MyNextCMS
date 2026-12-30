<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, mixed>|null $user */
/** @var int $unreadCount */
/** @var string $error */
/** @var array{to: string, subject: string, body: string} $old */
/** @var callable $e */

$pmHeroTitle = 'Neue Nachricht schreiben';
require __DIR__ . '/_pm_header.php';
?>
<section class="mnc-uc-panel">
    <div class="mnc-uc-bar">
        <span>Persönlicher Bereich &raquo; PN-Center &raquo; Kurznachricht verfassen</span>
    </div>

    <?php if ($error !== ''): ?>
        <div class="mnc-alert mnc-alert-danger" style="margin:0.75rem 0.9rem 0;"><?= $e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?route=pm-compose" enctype="multipart/form-data">
        <div class="mnc-uc-rows">
            <div class="mnc-uc-row">
                <div class="mnc-uc-label">Kurznachricht an</div>
                <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:10px;flex-wrap:wrap;">
                    <input type="text" name="to" id="mncPmTo" value="<?= $e($old['to']) ?>" required maxlength="64" style="max-width:340px;">
                    <a href="index.php?route=members&amp;picker=1&amp;target=mncPmTo"
                       target="mncUserPicker"
                       onclick="window.open(this.href,'mncUserPicker','width=500,height=340,resizable=yes,scrollbars=yes');return false;"
                       style="display:inline-flex;align-items:center;gap:5px;font-size:0.78rem;font-weight:700;white-space:nowrap;">
                        <?= Icons::svg('users', 14) ?> Benutzer suchen
                    </a>
                </div>
            </div>
            <div class="mnc-uc-row">
                <div class="mnc-uc-label">Titel</div>
                <div class="mnc-uc-val">
                    <input type="text" name="subject" value="<?= $e($old['subject']) ?>" required maxlength="180" style="max-width:440px;">
                </div>
            </div>
        </div>

        <div style="padding:0.75rem 0.9rem;">
            <textarea name="body" id="mncPmBody" rows="9" data-mnc-bbcode="1" required maxlength="12000"><?= $e($old['body']) ?></textarea>

            <div data-mnc-ed-tab-for="mncPmBody" data-mnc-ed-tab-label="Optionen">
                <label class="mnc-checkbox" style="margin:0;">
                    <input type="checkbox" name="save_copy" value="1" checked>
                    <span>Kopie dieser Nachricht im Postausgang speichern</span>
                </label>
            </div>

            <div data-mnc-ed-tab-for="mncPmBody" data-mnc-ed-tab-label="Dateianhang">
                <label class="mnc-field" style="margin:0;">
                    <span>Optionaler Dateianhang (max. 5 MB: JPG, PNG, WebP, PDF, ZIP, TXT)</span>
                    <input type="file" name="attachment">
                </label>
            </div>
        </div>

        <div class="mnc-uc-foot is-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Senden</button>
            <button type="button" class="mnc-btn mnc-btn-primary" data-mnc-preview-for="mncPmBody">Vorschau</button>
            <a class="mnc-btn mnc-btn-primary" href="index.php?route=pm">Abbrechen</a>
        </div>
    </form>
</section>
