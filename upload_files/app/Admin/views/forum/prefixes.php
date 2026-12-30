<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $prefixes */
/** @var array<string, mixed>|null $editPrefix */
/** @var list<array<string, mixed>> $boards */
/** @var callable $e */

$editPrefix = $editPrefix ?? null;
$isEdit = is_array($editPrefix);
$curColor = $isEdit ? (string)$editPrefix['color_hex'] : '147a42';
$curBid = $isEdit ? (int)$editPrefix['board_id'] : 0;
$boardNames = [];
foreach ($boards as $b) {
    $boardNames[(int)$b['id']] = (string)$b['title'];
}
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEdit ? 'Präfix bearbeiten: ' . $e((string)$editPrefix['label']) : 'Präfix hinzufügen' ?></h2>
    <form method="post" action="index.php?route=forum-prefixes" style="margin:0;">
        <input type="hidden" name="prefix_action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$editPrefix['id'] ?>"><?php endif; ?>

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Präfix Name</strong><span>Geben Sie hier den Namen des Präfixes an (z. B. Guide, Wichtig).</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="label" required maxlength="48" value="<?= $isEdit ? $e((string)$editPrefix['label']) : '' ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Präfix Farbe</strong><span>Farbe für die Hervorhebung im Forum (6-stelliger Hex-Wert).</span></div>
                <div class="mnc-edit-ctrl">
                    <span class="mnc-color-input">
                        <input type="color" value="#<?= $e($curColor) ?>">
                        <input type="text" name="color_hex" value="<?= $e($curColor) ?>" maxlength="6" pattern="[0-9a-fA-F]{6}" style="width:90px;">
                    </span>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geltungsbereich / Board</strong><span>Global für alle Boards oder nur für ein bestimmtes Forum.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="board_id">
                        <option value="0" <?= $curBid === 0 ? 'selected' : '' ?>>Global (alle Boards)</option>
                        <?php foreach ($boards as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= $curBid === (int)$b['id'] ? 'selected' : '' ?>><?= $e($b['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung</strong><span>Reihenfolge in der Präfix-Auswahl.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="sorting" value="<?= $isEdit ? (int)$editPrefix['sorting'] : 10 ?>" style="max-width:95px;"></div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=forum-prefixes">Abbrechen</a>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Forum Präfix Übersicht (<?= count($prefixes) ?>)</h2>
    <?php if ($prefixes === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.85rem;">Noch keine Themen-Präfixe angelegt.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead><tr><th>ID</th><th>Präfix Name</th><th>Farbe</th><th>Frontend Ansicht</th><th>Board</th><th>Sort.</th><th>Optionen</th></tr></thead>
                <tbody>
                <?php foreach ($prefixes as $p): ?>
                    <?php $pid = (int)$p['id']; $bid = (int)$p['board_id']; ?>
                    <tr>
                        <td>#<?= $pid ?></td>
                        <td><strong><?= $e($p['label']) ?></strong></td>
                        <td><code>#<?= $e($p['color_hex']) ?></code></td>
                        <td><span class="mnc-forum-prefix" style="background:#<?= $e($p['color_hex']) ?>"><?= $e($p['label']) ?></span></td>
                        <td><?= $bid === 0 ? 'Global' : $e($boardNames[$bid] ?? ('Board #' . $bid)) ?></td>
                        <td><?= (int)$p['sorting'] ?></td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex;gap:0.25rem;align-items:center;">
                                <a class="mnc-acp-icobtn" href="index.php?route=forum-prefixes&amp;edit=<?= $pid ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= \MyNextCMS\Services\Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=forum-prefixes" class="mnc-nav-inline-form" onsubmit="return confirm('Präfix wirklich löschen?');">
                                    <input type="hidden" name="prefix_action" value="delete">
                                    <input type="hidden" name="id" value="<?= $pid ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Präfix löschen" aria-label="Löschen"><?= \MyNextCMS\Services\Icons::svg('trash', 16) ?></button>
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
