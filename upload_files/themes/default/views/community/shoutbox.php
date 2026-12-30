<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $messages */
/** @var int $total */
/** @var string $paginationHtml */
/** @var bool $canPost */
/** @var bool $canModerate */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
?>
<section class="mnc-card">
    <h1><?= Icons::svg('message-square', 22) ?> Shoutbox (<?= $e($total) ?>)</h1>

    <?php if ($canPost): ?>
        <form method="post" action="index.php?route=shoutbox-post" style="display:flex;gap:0.5rem;margin-bottom:1.25rem;">
            <input type="hidden" name="return_to" value="shoutbox">
            <input type="text" name="body" required minlength="2" maxlength="300" placeholder="Kurze Nachricht an die Community (max. 300 Zeichen)..." style="flex:1;padding:0.55rem 0.75rem;border:1px solid var(--mnc-border);border-radius:7px;">
            <button type="submit" class="mnc-btn mnc-btn-primary">Senden</button>
        </form>
    <?php else: ?>
        <p class="mnc-muted"><a href="index.php?route=login">Melden Sie sich an</a>, um in der Shoutbox zu schreiben.</p>
    <?php endif; ?>

    <?php if ($messages === []): ?>
        <p class="mnc-muted">Noch keine Shoutbox-Nachrichten vorhanden.</p>
    <?php else: ?>
        <?php foreach ($messages as $m): ?>
            <div class="mnc-comment-item">
                <div class="mnc-comment-head">
                    <span>
                        <?= $statusColors->renderUsername(
                            (string)($m['user_username'] ?: $m['author_name']),
                            (string)($m['user_role_slug'] ?: 'user'),
                            'body',
                            (int)$m['author_id'] > 0 ? 'index.php?route=profile&id=' . (int)$m['author_id'] : null,
                            !empty($m['user_is_main_admin'])
                        ) ?>
                        <span class="mnc-muted">&middot; <?= $e(date('d.m.Y H:i', (int)$m['created_at'])) ?></span>
                    </span>
                    <?php if ($canModerate): ?>
                        <form method="post" action="index.php?route=shoutbox-delete" class="mnc-nav-inline-form">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Löschen</button>
                        </form>
                    <?php endif; ?>
                </div>
                <div><?= $e($m['body']) ?></div>
            </div>
        <?php endforeach; ?>
        <?= $paginationHtml ?>
    <?php endif; ?>
</section>
