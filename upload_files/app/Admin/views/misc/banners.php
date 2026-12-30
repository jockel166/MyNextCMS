<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $banners */
/** @var array<string, mixed>|null $editBanner */
/** @var list<string> $zones */
/** @var callable $e */
$editBanner = $editBanner ?? null;

// Summe der aktiven Gewichte pro Zone (für prozentuale Häufigkeit der Einblendung)
$zoneActiveWeight = [];
foreach ($banners as $bn) {
    if (!empty($bn['is_active'])) {
        $zKey = (string)($bn['zone'] ?? 'sidebar');
        $zoneActiveWeight[$zKey] = ($zoneActiveWeight[$zKey] ?? 0) + max(1, (int)($bn['weight'] ?? 1));
    }
}
$hasExtended = $editBanner !== null && (
    trim((string)($editBanner['image_url'] ?? '')) !== ''
    || trim((string)($editBanner['target_url'] ?? '')) !== ''
    || (int)($editBanner['starts_at'] ?? 0) > 0
    || (int)($editBanner['ends_at'] ?? 0) > 0
);
?>
<!-- 1:1 Gelbe Sicherheitswarnbox -->
<div class="mnc-ad-warn">
    <div class="mnc-ad-warn-title">Warnung!</div>
    <div>
        <strong>Code Dritter kann schädliche Elemente enthalten und die Server- &amp; Systemsicherheit gefährden!</strong> Prüfen Sie diesen sehr genau und achten Sie besonders auf versteckte Elemente z. B. Quellcodekommentare, Scripte und externe Verweise. Verwenden Sie diesen nur, wenn Sie der Quelle vertrauen.
    </div>
</div>

<!-- 1:1 Hauptkarte: Neue Einblendung + geschaltete Banner -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg($editBanner !== null ? 'edit' : 'globe', 14) ?> <?= $editBanner !== null ? 'Einblendung bearbeiten (#' . (int)$editBanner['id'] . ')' : 'Neue Einblendung' ?></span>
        <?php if ($editBanner !== null): ?>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=banners" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('plus', 12) ?> Neue Einblendung</a>
        <?php endif; ?>
    </h2>

    <form method="post" action="index.php?route=banners" style="margin:0;">
        <input type="hidden" name="id" value="<?= (int)($editBanner['id'] ?? 0) ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel &amp; Zone</strong></div>
                <div class="mnc-edit-ctrl" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
                    <input type="text" name="title" value="<?= $e((string)($editBanner['title'] ?? '')) ?>" maxlength="120" placeholder="Bezeichnung des Banners (optional)" style="width:270px;max-width:100%;">
                    <?php $cz = (string)($editBanner['zone'] ?? 'sidebar'); ?>
                    <select name="zone" style="width:140px;">
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= $e($z) ?>"<?= $cz === $z ? ' selected' : '' ?>><?= $e(ucfirst($z)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Bannercode</strong></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="html_code" rows="4" maxlength="2000" style="width:100%;" placeholder="HTML-/Bannercode oder Text-Hinweis"><?= $e((string)($editBanner['html_code'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Relation der Einblendung</strong></div>
                <div class="mnc-edit-ctrl">
                    <input type="number" name="weight" value="<?= (int)($editBanner['weight'] ?? 1) ?>" min="1" max="100" style="width:76px;">
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Optionen</strong></div>
                <div class="mnc-edit-ctrl">
                    <label style="display:block;margin-bottom:0.25rem;">
                        <input type="checkbox" name="is_active" value="1"<?= ($editBanner === null || !empty($editBanner['is_active'])) ? ' checked' : '' ?>>
                        aktiviert
                    </label>
                    <label style="display:block;">
                        <input type="checkbox" name="reset_stats" value="1">
                        zurücksetzen <span class="mnc-muted">(Einblendungen &amp; Klicks auf 0)</span>
                    </label>
                    <details style="margin-top:0.5rem;"<?= $hasExtended ? ' open' : '' ?>>
                        <summary style="cursor:pointer;font-size:11.5px;color:var(--mnc-acp-th-text, #1d6b34);font-weight:600;">Erweiterte Bild-, Link- &amp; Zeitraum-Optionen</summary>
                        <div class="mnc-ad-ext-grid">
                            <input type="text" name="image_url" value="<?= $e((string)($editBanner['image_url'] ?? '')) ?>" maxlength="255" placeholder="Bild-URL (z. B. uploads/media/banner.png)">
                            <input type="url" name="target_url" value="<?= $e((string)($editBanner['target_url'] ?? '')) ?>" maxlength="500" placeholder="Ziel-URL (https://...)">
                            <input type="date" name="starts_date" value="<?= !empty($editBanner['starts_at']) ? $e(date('Y-m-d', (int)$editBanner['starts_at'])) : '' ?>" title="Startdatum">
                            <input type="date" name="ends_date" value="<?= !empty($editBanner['ends_at']) ? $e(date('Y-m-d', (int)$editBanner['ends_at'])) : '' ?>" title="Enddatum">
                        </div>
                    </details>
                </div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <button type="submit" name="banner_action" value="save" class="mnc-btn mnc-btn-primary">Speichern</button>
            <?php if ($editBanner !== null): ?>
                <button type="submit" name="banner_action" value="delete" class="mnc-btn mnc-btn-primary mnc-uc-cancel-btn" onclick="return confirm('Diesen Banner wirklich dauerhaft löschen?');">Löschen</button>
            <?php else: ?>
                <button type="reset" class="mnc-btn mnc-btn-primary mnc-uc-cancel-btn">Löschen</button>
            <?php endif; ?>
        </div>
    </form>

    <!-- 1:1 geschaltete Banner -->
    <div class="mnc-ad-list-head">geschaltete Banner (<?= count($banners) ?>)</div>

    <?php if ($banners === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.85rem 1rem;text-align:center;">Noch keine Banner geschaltet.</p>
    <?php else: ?>
        <?php foreach ($banners as $b): ?>
            <?php
                $bid = (int)$b['id'];
                $bZone = (string)($b['zone'] ?? 'sidebar');
                $bActive = !empty($b['is_active']);
                $bWeight = max(1, (int)($b['weight'] ?? 1));
                $zSum = (int)($zoneActiveWeight[$bZone] ?? 0);
                $pctStr = ($bActive && $zSum > 0) ? number_format(($bWeight / $zSum) * 100, 1, ',', '.') . ' %' : '-%';
                $views = (int)($b['views_count'] ?? 0);
                $clicks = (int)($b['clicks_count'] ?? 0);
                $createdAt = (int)($b['created_at'] ?? 0);
            ?>
            <div class="mnc-ad-item-title">
                <?= $e((string)$b['title']) ?> <span class="mnc-muted">(<?= $e(ucfirst($bZone)) ?>)</span>
            </div>
            <div class="mnc-ad-grid">
                <div class="mnc-ad-col">
                    <div class="mnc-ad-k">Häufigkeit der Einblendung:</div>
                    <div class="mnc-ad-v"><?= $e($pctStr) ?></div>
                    <div class="mnc-ad-k">Einblendungsrelation:</div>
                    <div class="mnc-ad-v"><?= $bActive ? (string)$bWeight : '-' ?></div>
                    <div class="mnc-ad-k">Aktiv seit:</div>
                    <div class="mnc-ad-v"><?= $createdAt > 0 ? $e(date('d.m.Y - H:i', $createdAt)) : '&ndash;' ?></div>
                </div>
                <div class="mnc-ad-col">
                    <div class="mnc-ad-k">Einblendungen:</div>
                    <div class="mnc-ad-v">
                        <?= $views ?>
                        <?php if ($clicks > 0): ?>
                            <span class="mnc-muted">(<?= $clicks ?> <?= $clicks === 1 ? 'Klick' : 'Klicks' ?>)</span>
                        <?php endif; ?>
                    </div>
                    <div class="mnc-ad-k">Status:</div>
                    <div class="mnc-ad-v">
                        <form method="post" action="index.php?route=banners" style="margin:0;display:inline;">
                            <input type="hidden" name="banner_action" value="toggle">
                            <input type="hidden" name="id" value="<?= $bid ?>">
                            <button type="submit" class="mnc-ad-status-btn <?= $bActive ? 'mnc-ad-status-on' : 'mnc-ad-status-off' ?>" title="Klicken zum Umschalten">
                                <?= $bActive ? 'aktiviert' : 'deaktiviert' ?>
                            </button>
                        </form>
                    </div>
                    <div class="mnc-ad-k">Bearbeiten:</div>
                    <div class="mnc-ad-v">
                        <a href="index.php?route=banners&amp;edit=<?= $bid ?>" title="Banner bearbeiten"><?= Icons::svg('edit', 15) ?></a>
                        <form method="post" action="index.php?route=banners" style="margin:0;display:inline;">
                            <input type="hidden" name="banner_action" value="delete">
                            <input type="hidden" name="id" value="<?= $bid ?>">
                            <button type="submit" class="mnc-ad-ico-btn" title="Banner löschen" onclick="return confirm('Banner wirklich löschen?');"><?= Icons::svg('trash', 15) ?></button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
