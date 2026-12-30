<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $pendingContents */
/** @var list<array<string, mixed>> $pendingLinks */
/** @var callable $e */
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Eingesandte Beiträge (<?= count($pendingContents) ?>)</h2>
    <?php if ($pendingContents === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.85rem;">Derzeit liegen keine offenen Inhalts-Einreichungen vor.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead><tr><th>Typ</th><th>Titel</th><th>Einreicher</th><th>Datum</th><th>Optionen</th></tr></thead>
                <tbody>
                <?php foreach ($pendingContents as $item): ?>
                    <tr>
                        <td><span class="mnc-pill"><?= $e($item['content_type']) ?></span></td>
                        <td>
                            <strong><?= $e($item['title']) ?></strong>
                            <?php if ((string)$item['teaser'] !== ''): ?>
                                <div class="mnc-muted" style="font-size:11px;"><?= $e(mb_substr((string)$item['teaser'], 0, 120)) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= $e((string)($item['author_name'] ?: 'Mitglied')) ?></td>
                        <td style="white-space:nowrap;"><?= $e(date('d.m.Y H:i', max(1, (int)$item['created_at']))) ?></td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex;gap:0.25rem;align-items:center;flex-wrap:wrap;">
                                <a class="mnc-acp-icobtn" href="index.php?route=content-edit&amp;id=<?= (int)$item['id'] ?>" title="Prüfen / Bearbeiten" aria-label="Prüfen"><?= \MyNextCMS\Services\Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=submissions" class="mnc-nav-inline-form">
                                    <input type="hidden" name="sub_action" value="approve_content">
                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Freigeben" aria-label="Freigeben"><?= \MyNextCMS\Services\Icons::svg('check', 16) ?></button>
                                </form>
                                <form method="post" action="index.php?route=submissions" class="mnc-nav-inline-form">
                                    <input type="hidden" name="sub_action" value="reject_content">
                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Ablehnen / Löschen" aria-label="Ablehnen"><?= \MyNextCMS\Services\Icons::svg('trash', 16) ?></button>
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

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Eingesandte Weblinks (<?= count($pendingLinks) ?>)</h2>
    <?php if ($pendingLinks === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.85rem;">Derzeit liegen keine offenen Weblink-Einreichungen vor.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead><tr><th>Titel &amp; URL</th><th>Einreicher</th><th>Datum</th><th>Optionen</th></tr></thead>
                <tbody>
                <?php foreach ($pendingLinks as $lnk): ?>
                    <tr>
                        <td>
                            <strong><?= $e($lnk['title']) ?></strong>
                            <div class="mnc-muted" style="font-size:11px;word-break:break-all;"><?= $e($lnk['url']) ?></div>
                        </td>
                        <td><?= $e((string)($lnk['author_name'] ?: 'Mitglied')) ?></td>
                        <td style="white-space:nowrap;"><?= $e(date('d.m.Y H:i', max(1, (int)$lnk['created_at']))) ?></td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex;gap:0.25rem;align-items:center;flex-wrap:wrap;">
                                <a class="mnc-acp-icobtn" href="index.php?route=links-admin&amp;edit=<?= (int)$lnk['id'] ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= \MyNextCMS\Services\Icons::svg('edit', 16) ?></a>
                                <form method="post" action="index.php?route=submissions" class="mnc-nav-inline-form">
                                    <input type="hidden" name="sub_action" value="approve_link">
                                    <input type="hidden" name="id" value="<?= (int)$lnk['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Freigeben" aria-label="Freigeben"><?= \MyNextCMS\Services\Icons::svg('check', 16) ?></button>
                                </form>
                                <form method="post" action="index.php?route=submissions" class="mnc-nav-inline-form">
                                    <input type="hidden" name="sub_action" value="reject_link">
                                    <input type="hidden" name="id" value="<?= (int)$lnk['id'] ?>">
                                    <button type="submit" class="mnc-acp-icobtn" title="Ablehnen / Löschen" aria-label="Ablehnen"><?= \MyNextCMS\Services\Icons::svg('trash', 16) ?></button>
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
