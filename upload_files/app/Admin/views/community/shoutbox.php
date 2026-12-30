<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $messages */
/** @var int $total */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
?>
<div class="mnc-acp-page-head">
    <h1><?= Icons::svg('message-square', 22) ?> Shoutbox moderieren (<?= $e($total) ?>)</h1>
    <?php if ($total > 0): ?>
        <form method="post" action="index.php?route=shoutbox-admin" class="mnc-nav-inline-form">
            <input type="hidden" name="sb_action" value="purge">
            <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Komplett leeren</button>
        </form>
    <?php endif; ?>
</div>

<section class="mnc-card">
    <?php if ($messages === []): ?>
        <p class="mnc-muted">Die Shoutbox ist leer.</p>
    <?php else: ?>
        <table class="mnc-table">
            <thead><tr><th>Zeit</th><th>Autor</th><th>Nachricht</th><th>Aktion</th></tr></thead>
            <tbody>
            <?php foreach ($messages as $m): ?>
                <tr>
                    <td><?= $e(date('d.m. H:i', (int)$m['created_at'])) ?></td>
                    <td>
                        <?= $statusColors->renderUsername(
                            (string)($m['user_username'] ?: $m['author_name']),
                            (string)($m['user_role_slug'] ?: 'user'),
                            'body',
                            null,
                            !empty($m['user_is_main_admin'])
                        ) ?>
                    </td>
                    <td><?= $e($m['body']) ?></td>
                    <td>
                        <form method="post" action="index.php?route=shoutbox-admin" class="mnc-nav-inline-form">
                            <input type="hidden" name="sb_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="mnc-acp-icobtn" title="Eintrag löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
