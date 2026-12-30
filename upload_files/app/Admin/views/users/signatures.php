<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $items */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('image', 14) ?> Benutzer Signatur-Bilder (<?= count($items) ?>)</h2>
    <?php if ($items === []): ?>
        <p class="mnc-muted" style="margin:0;padding:1.1rem;text-align:center;">Aktuell sind keine Benutzer Signatur-Bilder hinterlegt.</p>
    <?php else: ?>
        <div class="mnc-sig-grid">
            <?php foreach ($items as $row): ?>
                <?php
                $uid = (int)$row['id'];
                $uColor = '#' . $statusColors->colorFor((string)$row['role_slug'], !empty($row['is_main_admin']));
                $kb = (float)($row['file_size_kb'] ?? 0.0);
                ?>
                <div class="mnc-sig-tile">
                    <div class="mnc-sig-tile-head">
                        <a href="index.php?route=user-edit&amp;id=<?= $uid ?>" style="color:<?= $e($uColor) ?>;"><?= $e((string)$row['username']) ?></a>
                        (#<?= $uid ?><?php if ($kb > 0): ?> &middot; <?= $e(number_format($kb, 1, ',', '.')) ?> KB<?php endif; ?>)
                    </div>
                    <img src="../<?= $e((string)$row['sig_image_path']) ?>" alt="Signatur-Bild von <?= $e((string)$row['username']) ?>" class="mnc-sig-tile-img">
                    <form method="post" action="index.php?route=user-signatures" style="margin:0;" onsubmit="return confirm('Signatur-Bild von „<?= $e((string)$row['username']) ?>“ wirklich dauerhaft löschen?');">
                        <input type="hidden" name="sig_action" value="remove_sig_image">
                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                        <button type="submit" class="mnc-sig-del-btn">Löschen</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
