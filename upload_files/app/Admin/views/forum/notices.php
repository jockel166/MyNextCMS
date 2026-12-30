<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $notices */
/** @var array<string, mixed>|null $editNotice */
/** @var bool $showForm */
/** @var list<array<string, mixed>> $boards */
/** @var string $authorFallback */
/** @var callable $e */

$editNotice = $editNotice ?? null;
$showForm = $showForm ?? ($editNotice !== null);
$authorFallback = $authorFallback ?? 'Admin';
$isEdit = is_array($editNotice);
$startsVal = $isEdit && (int)($editNotice['starts_at'] ?? 0) > 0 ? date('Y-m-d\TH:i', (int)$editNotice['starts_at']) : '';
$endsVal = $isEdit && (int)($editNotice['ends_at'] ?? 0) > 0 ? date('Y-m-d\TH:i', (int)$editNotice['ends_at']) : '';
$curBid = $isEdit ? (int)$editNotice['board_id'] : 0;
$curSt = $isEdit ? (string)$editNotice['style_type'] : 'info';

$styleBadge = static function (string $st): array {
    return match ($st) {
        'success' => ['Tipp', 'mnc-pill-ok'],
        'warning' => ['Hinweis', 'mnc-pill-warn'],
        'danger' => ['Wichtig', 'mnc-pill-err'],
        default => ['Info', ''],
    };
};
?>
<?php if (!$showForm): ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span>Übersicht Foreninformationen</span>
        <a href="index.php?route=forum-notices&amp;tab=new" style="color:#fff;font-size:12px;font-weight:700;text-decoration:none;">Neue Information erstellen</a>
    </h2>
    <?php if ($notices === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.85rem;">Noch keine Foreninformationen angelegt. Klicke oben rechts auf <strong>Neue Information erstellen</strong>.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:72px;text-align:center;">Symbol</th>
                        <th>Titel</th>
                        <th style="width:120px;text-align:center;">Autor</th>
                        <th style="width:140px;text-align:center;">Datum</th>
                        <th style="width:115px;text-align:center;">Ablauf</th>
                        <th style="width:165px;text-align:center;">Option</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($notices as $n): ?>
                    <?php
                    $nid = (int)$n['id'];
                    [$stLabel, $stCls] = $styleBadge((string)($n['style_type'] ?? 'info'));
                    $createdTs = (int)($n['created_at'] ?? 0);
                    $endsTs = (int)($n['ends_at'] ?? 0);
                    ?>
                    <tr>
                        <td style="text-align:center;"><span class="mnc-pill <?= $stCls ?>"><?= $e($stLabel) ?></span></td>
                        <td>
                            <a href="index.php?route=forum-notices&amp;edit=<?= $nid ?>" style="color:inherit;text-decoration:none;"><strong><?= $e((string)$n['title']) ?></strong></a>
                            <?php if ((int)$n['board_id'] > 0): ?>
                                <span class="mnc-muted" style="font-size:11px;">(<?= $e((string)($n['board_title'] ?: 'Board #' . (int)$n['board_id'])) ?>)</span>
                            <?php endif; ?>
                            <?php if (empty($n['is_active'])): ?>
                                <span class="mnc-pill mnc-pill-warn" style="margin-left:0.25rem;">Inaktiv</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;"><?= $e($authorFallback) ?></td>
                        <td style="text-align:center;white-space:nowrap;"><?= $createdTs > 0 ? $e(date('d.m.Y - H:i', $createdTs)) : '-' ?></td>
                        <td style="text-align:center;white-space:nowrap;"><?= $endsTs > 0 ? $e(date('d.m.Y', $endsTs)) : '-' ?></td>
                        <td style="text-align:center;white-space:nowrap;">
                            <div style="display:inline-flex;gap:0.25rem;align-items:center;flex-wrap:wrap;justify-content:center;">
                                <a class="mnc-acp-icobtn" href="index.php?route=forum-notices&amp;edit=<?= $nid ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= \MyNextCMS\Services\Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=forum-notices" class="mnc-nav-inline-form">
                                    <input type="hidden" name="notice_action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $nid ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="<?= !empty($n['is_active']) ? 'Deaktivieren' : 'Aktivieren' ?>" aria-label="<?= !empty($n['is_active']) ? 'Deaktivieren' : 'Aktivieren' ?>"><?= \MyNextCMS\Services\Icons::svg(!empty($n['is_active']) ? 'eye' : 'check', 16) ?></button>
                                </form>
                                <form method="post" action="index.php?route=forum-notices" class="mnc-nav-inline-form" onsubmit="return confirm('Foreninformation wirklich löschen?');">
                                    <input type="hidden" name="notice_action" value="delete">
                                    <input type="hidden" name="id" value="<?= $nid ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Foreninformation löschen" aria-label="Löschen"><?= \MyNextCMS\Services\Icons::svg('trash', 16) ?></button>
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
<?php else: ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= $isEdit ? 'Foreninformation bearbeiten: ' . $e((string)$editNotice['title']) : 'Neue Foreninformation erstellen' ?></span>
        <a href="index.php?route=forum-notices" style="color:#fff;font-size:12px;font-weight:700;text-decoration:none;">&laquo; Übersicht Foreninformationen</a>
    </h2>
    <form method="post" action="index.php?route=forum-notices" style="margin:0;">
        <input type="hidden" name="notice_action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$editNotice['id'] ?>"><?php endif; ?>

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Titel</strong><span>Überschrift der Foreninformation.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="title" required maxlength="160" value="<?= $isEdit ? $e((string)$editNotice['title']) : '' ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeigeort / Board</strong><span>In allen Foren oder nur in einem bestimmten Board anzeigen.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="board_id">
                        <option value="0" <?= $curBid === 0 ? 'selected' : '' ?>>Alle Foren (Global)</option>
                        <?php foreach ($boards as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= $curBid === (int)$b['id'] ? 'selected' : '' ?>><?= $e($b['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Symbol / Art</strong><span>Farbliche Hervorhebung der Hinweisbox im Forum.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="style_type" style="max-width:220px;">
                        <option value="info" <?= $curSt === 'info' ? 'selected' : '' ?>>Info (Blau/Petrol)</option>
                        <option value="success" <?= $curSt === 'success' ? 'selected' : '' ?>>Erfolg / Tipp (Grün)</option>
                        <option value="warning" <?= $curSt === 'warning' ? 'selected' : '' ?>>Hinweis (Gelb/Orange)</option>
                        <option value="danger" <?= $curSt === 'danger' ? 'selected' : '' ?>>Wichtig / Warnung (Rot)</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Gültig ab</strong><span>Optionaler Startzeitpunkt (leer = sofort).</span></div>
                <div class="mnc-edit-ctrl"><input type="datetime-local" name="starts_at_input" value="<?= $e($startsVal) ?>" style="max-width:220px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Ablauf (Gültig bis)</strong><span>Optionaler Endzeitpunkt (leer = unbegrenzt).</span></div>
                <div class="mnc-edit-ctrl"><input type="datetime-local" name="ends_at_input" value="<?= $e($endsVal) ?>" style="max-width:220px;"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Ziel-URL (optional, z. B. FAQ-Link)</strong><span>Wenn gesetzt (z. B. <code>index.php?route=faq&amp;cat=1&amp;id=1</code>), wird der Hinweis als kompakter Einzeiler verlinkt.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="target_url" maxlength="255" placeholder="index.php?route=faq&amp;cat=1&amp;id=1" value="<?= $isEdit ? $e((string)($editNotice['target_url'] ?? '')) : '' ?>"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Forenübersicht</strong><span>Soll ein globaler Hinweis auch auf der Haupt-Forenübersicht erscheinen?</span></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="hidden" name="show_on_index" value="0">
                        <input type="checkbox" name="show_on_index" value="1" <?= (!$isEdit || !empty($editNotice['show_on_index'])) ? 'checked' : '' ?>>
                        <span>Auf der Forenübersicht anzeigen (sonst nur in den einzelnen Foren)</span>
                    </label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Inhaltstext</strong><span>BBCode &amp; Smilies unterstützt (optional, wenn Ziel-URL gesetzt).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="body" rows="6" data-mnc-bbcode="1"><?= $isEdit ? $e((string)$editNotice['body']) : '' ?></textarea></div>
            </div>
            <?php if ($isEdit): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Status</strong><span>Sichtbarkeit im Forum.</span></div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" <?= !empty($editNotice['is_active']) ? 'checked' : '' ?>>
                            <span>Foreninformation aktiv</span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=forum-notices">Abbrechen</a>
        </div>
    </form>
</section>
<?php endif; ?>
