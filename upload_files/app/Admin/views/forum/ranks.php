<?php
declare(strict_types=1);

/** @var list<array{id: int, title: string, min_posts: int, badge_color: string, image_path: string, sorting: int}> $ranks */
/** @var callable $e */

$rankImgUrl = static function (string $path): string {
    $clean = trim($path);
    if ($clean === '') {
        return '';
    }
    if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://') || str_starts_with($clean, '/')) {
        return $clean;
    }
    return '../' . ltrim($clean, '/');
};
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Forenränge</h2>

    <div class="mnc-edit-subhead">Rang hinzufügen</div>
    <form id="mnc-rank-create-form" method="post" action="index.php?route=forum-ranks" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="rank_action" value="create">
        <div class="mnc-table-wrap">
            <table class="mnc-table mnc-rank-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:90px;">Postanzahl</th>
                        <th style="width:230px;">Rangtitel</th>
                        <th style="width:240px;">Ranggrafik (Pfad / Upload)</th>
                        <th>Vorschau</th>
                        <th style="width:165px;text-align:center;">Optionen</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><input type="number" name="min_posts" min="0" value="0" style="text-align:right;" required></td>
                        <td><input type="text" name="title" maxlength="64" placeholder="z. B. Veteran" required></td>
                        <td>
                            <div class="mnc-rank-gfx-wrap">
                                <input type="text" name="image_path" maxlength="255" placeholder="uploads/ranks/rang.png">
                                <input type="file" name="rank_image_file" id="mncRankNewFile" accept="image/png,image/jpeg,image/webp,image/gif">
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <div id="mncRankNewPreview" style="display:inline-flex;flex-direction:column;align-items:center;gap:2px;">
                                <span class="mnc-muted" style="font-size:11px;">Live-Vorschau beim Auswählen</span>
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Speichern</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </form>

    <div class="mnc-rank-divider"></div>
    <div class="mnc-edit-subhead">Bestehende Ränge (<?= count($ranks) ?>)</div>

    <?php if ($ranks === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine Forenränge angelegt.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table mnc-rank-table" style="margin:0;border:0;">
                <tbody>
                <?php foreach ($ranks as $r): ?>
                    <?php
                    $rid = (int)$r['id'];
                    $img = trim((string)($r['image_path'] ?? ''));
                    $fUpd = 'mnc-rank-upd-' . $rid;
                    $fDel = 'mnc-rank-del-' . $rid;
                    ?>
                    <tr>
                        <td style="width:90px;">
                            <input type="number" form="<?= $fUpd ?>" name="min_posts" value="<?= (int)$r['min_posts'] ?>" min="0" style="text-align:right;" required>
                        </td>
                        <td style="width:230px;">
                            <input type="text" form="<?= $fUpd ?>" name="title" value="<?= $e($r['title']) ?>" maxlength="64" required>
                        </td>
                        <td style="width:240px;">
                            <div class="mnc-rank-gfx-wrap">
                                <input type="text" form="<?= $fUpd ?>" name="image_path" value="<?= $e($img) ?>" maxlength="255" placeholder="uploads/ranks/rang.png">
                                <input type="file" form="<?= $fUpd ?>" name="rank_image_file" accept="image/png,image/jpeg,image/webp,image/gif" data-rank-preview="mncRankPrev<?= $rid ?>">
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <div style="font-size:12px;"><?= (int)$r['min_posts'] ?> Beiträge &ndash; <strong style="color:#<?= $e($r['badge_color']) ?>;"><?= $e($r['title']) ?></strong></div>
                            <div id="mncRankPrev<?= $rid ?>" style="margin-top:2px;">
                                <?php if ($img !== ''): ?>
                                    <img src="<?= $e($rankImgUrl($img)) ?>" alt="<?= $e($r['title']) ?>" style="max-height:22px;max-width:120px;">
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="width:120px;text-align:center;white-space:nowrap;">
                            <div style="display:inline-flex;gap:0.3rem;align-items:center;justify-content:center;">
                                <button type="submit" form="<?= $fUpd ?>" class="mnc-acp-icobtn" title="Forenrang speichern" aria-label="Speichern"><?= \MyNextCMS\Services\Icons::svg('check', 16) ?></button>
                                <button type="submit" form="<?= $fDel ?>" class="mnc-acp-icobtn" title="Forenrang löschen" aria-label="Löschen" onclick="return confirm('Forenrang wirklich löschen?');"><?= \MyNextCMS\Services\Icons::svg('trash', 16) ?></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php foreach ($ranks as $r): ?>
            <?php $rid = (int)$r['id']; ?>
            <form id="mnc-rank-upd-<?= $rid ?>" method="post" action="index.php?route=forum-ranks" enctype="multipart/form-data" style="display:none;">
                <input type="hidden" name="rank_action" value="update">
                <input type="hidden" name="id" value="<?= $rid ?>">
                <input type="hidden" name="badge_color" value="<?= $e($r['badge_color']) ?>">
                <input type="hidden" name="sorting" value="<?= (int)$r['sorting'] ?>">
            </form>
            <form id="mnc-rank-del-<?= $rid ?>" method="post" action="index.php?route=forum-ranks" style="display:none;">
                <input type="hidden" name="rank_action" value="delete">
                <input type="hidden" name="id" value="<?= $rid ?>">
            </form>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="mnc-edit-footbar mnc-edit-footbar-center" style="min-height:18px;"></div>
</section>

<script>
(function () {
    function bindPreview(inputEl, targetEl) {
        if (!inputEl || !targetEl) return;
        inputEl.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                var r = new FileReader();
                r.onload = function (ev) {
                    targetEl.innerHTML = '<img src="' + String(ev.target && ev.target.result ? ev.target.result : '') + '" style="max-height:22px;max-width:120px;">';
                };
                r.readAsDataURL(this.files[0]);
            }
        });
    }
    bindPreview(document.getElementById('mncRankNewFile'), document.getElementById('mncRankNewPreview'));
    document.querySelectorAll('[data-rank-preview]').forEach(function (inp) {
        bindPreview(inp, document.getElementById(inp.getAttribute('data-rank-preview') || ''));
    });
})();
</script>
