<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $reports */
/** @var callable $e */
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('alert-triangle', 14) ?> Defekte Links &amp; Downloads — Gemeldete Einträge (<?= count($reports) ?>)</h2>
    <?php if ($reports === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Derzeit liegen keine Defekt-Meldungen vor.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead><tr><th>Bereich</th><th>Ziel</th><th>Gemeldet von</th><th>Grund</th><th style="width:85px;">Status</th><th style="width:225px;">Aktionen</th></tr></thead>
                <tbody>
                <?php foreach ($reports as $rep): ?>
                    <?php
                    $editUrl = (string)$rep['scope'] === 'download'
                        ? 'index.php?route=content-edit&id=' . (int)$rep['target_id']
                        : 'index.php?route=links-admin&edit=' . (int)$rep['target_id'];
                    ?>
                    <tr>
                        <td><span class="mnc-pill"><?= $e((string)$rep['scope'] === 'download' ? 'Download' : 'Weblink') ?></span></td>
                        <td>
                            <a href="<?= $e($editUrl) ?>"><strong><?= $e((string)$rep['target_title']) ?></strong></a>
                            <div class="mnc-muted" style="font-size:11px;">#<?= (int)$rep['target_id'] ?> &middot; <?= $e(date('d.m.Y H:i', max(1, (int)$rep['created_at']))) ?></div>
                        </td>
                        <td><?= $e((string)$rep['reporter_name']) ?></td>
                        <td><?= $e((string)$rep['reason']) ?></td>
                        <td>
                            <?php if ((string)$rep['status'] === 'open'): ?>
                                <span class="mnc-pill mnc-pill-err">Offen</span>
                            <?php else: ?>
                                <span class="mnc-pill mnc-pill-ok">Erledigt</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:0.25rem;align-items:center;flex-wrap:wrap;">
                                <a class="mnc-acp-icobtn" href="<?= $e($editUrl) ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= Icons::svg('edit', 16) ?></a>
                                <?php if ((string)$rep['status'] === 'open'): ?>
                                    <form method="post" action="index.php?route=broken-reports" class="mnc-nav-inline-form">
                                        <input type="hidden" name="report_action" value="resolve">
                                        <input type="hidden" name="id" value="<?= (int)$rep['id'] ?>">
                                        <button type="submit" class="mnc-acp-icobtn" title="Als erledigt markieren" aria-label="Erledigt"><?= Icons::svg('check', 16) ?></button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="index.php?route=broken-reports" class="mnc-nav-inline-form">
                                    <input type="hidden" name="report_action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$rep['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Meldung löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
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
