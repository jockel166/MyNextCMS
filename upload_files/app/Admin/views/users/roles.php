<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, array{id: int, slug: string, label: string, level: int, color_hex: string, is_system: int}> $roles */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('palette', 14) ?> Systemweite Statusfarben (sofort aktiv)</h2>
    <form method="post" action="index.php?route=roles" style="margin:0;">
        <input type="hidden" name="role_action" value="update_all">
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th>Slug</th>
                        <th style="width:65px;">Level</th>
                        <th>Bezeichnung</th>
                        <th>Statusfarbe (Hex)</th>
                        <th>Live-Vorschau</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($roles as $slug => $r): ?>
                    <tr>
                        <td><code><?= $e($slug) ?></code></td>
                        <td><?= (int)$r['level'] ?></td>
                        <td>
                            <input type="text" name="labels[<?= $e($slug) ?>]" value="<?= $e($r['label']) ?>" maxlength="64" required style="max-width:220px;">
                        </td>
                        <td>
                            <span class="mnc-color-input">
                                <input type="color" value="#<?= $e($r['color_hex']) ?>" aria-label="Farbe für <?= $e($r['label']) ?>">
                                <input type="text" name="colors[<?= $e($slug) ?>]" value="<?= $e($r['color_hex']) ?>" maxlength="6" pattern="[0-9a-fA-F]{6}" style="width:82px;">
                            </span>
                        </td>
                        <td><?= $statusColors->renderRoleBadge($slug) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Statusfarben speichern</button>
            <button type="reset" class="mnc-btn">Abbrechen</button>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('plus', 14) ?> Benutzerdefinierte Rolle hinzufügen</h2>
    <form method="post" action="index.php?route=roles" style="margin:0;">
        <input type="hidden" name="role_action" value="create_custom">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Slug *</strong><span>Technischer Schlüssel (z. B. <code>streamer</code>).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="slug" required pattern="[a-z][a-z0-9_\-]{1,31}"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Bezeichnung *</strong><span>Sichtbarer Name der Rolle im Portal.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="label" required maxlength="64"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Level</strong><span>Berechtigungsstufe (2–95).</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="level" value="35" min="2" max="95" style="max-width:95px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Hex-Farbe</strong><span>6-stellige Hex-Farbe ohne #.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="color_hex" value="147a42" maxlength="6" style="max-width:110px;"></div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('plus', 14) ?> Rolle anlegen</button>
            <button type="reset" class="mnc-btn">Abbrechen</button>
        </div>
    </form>
</section>

<?php
$customRoles = array_filter($roles, static fn(array $r): bool => $r['is_system'] === 0);
if ($customRoles !== []):
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Eigene Rollen (<?= count($customRoles) ?>)</h2>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;padding:0.75rem 0.9rem;">
        <?php foreach ($customRoles as $slug => $r): ?>
            <form method="post" action="index.php?route=roles" class="mnc-nav-inline-form">
                <input type="hidden" name="role_action" value="delete_custom">
                <input type="hidden" name="slug" value="<?= $e($slug) ?>">
                <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">
                    <?= Icons::svg('trash', 13) ?> <?= $e($r['label']) ?> löschen
                </button>
            </form>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
