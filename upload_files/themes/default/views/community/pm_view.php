<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, mixed>|null $user */
/** @var int $unreadCount */
/** @var array<string, mixed> $msg */
/** @var string $bodyHtml */
/** @var list<array<string, mixed>> $attachments */
/** @var bool $isRecipient */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$pmHeroTitle = (string)$msg['subject'];
require __DIR__ . '/_pm_header.php';
?>
<section class="mnc-uc-panel">
    <div class="mnc-uc-bar">
        <span>Persönlicher Bereich &raquo; PN-Center &raquo; Nachricht lesen</span>
        <a href="index.php?route=pm&amp;folder=<?= $isRecipient ? 'inbox' : 'outbox' ?>">&laquo; Zurück zum PN-Center</a>
    </div>

    <div class="mnc-uc-rows">
        <div class="mnc-uc-row">
            <div class="mnc-uc-label">Betreff</div>
            <div class="mnc-uc-val"><strong><?= $e((string)$msg['subject']) ?></strong></div>
        </div>
        <div class="mnc-uc-row">
            <div class="mnc-uc-label">Von / An</div>
            <div class="mnc-uc-val" style="flex-direction:row;align-items:center;justify-content:flex-start;gap:6px;flex-wrap:wrap;font-size:0.82rem;">
                <span>Von</span>
                <?= $statusColors->renderUsername(
                    (string)($msg['sender_username'] ?: 'Systemnachricht'),
                    (string)($msg['sender_role_slug'] ?: 'user'),
                    'body',
                    (int)$msg['sender_id'] > 0 ? 'index.php?route=profile&id=' . (int)$msg['sender_id'] : null,
                    !empty($msg['sender_is_main_admin'])
                ) ?>
                <span>an</span>
                <?= $statusColors->renderUsername(
                    (string)($msg['recipient_username'] ?: 'Unbekannt'),
                    (string)($msg['recipient_role_slug'] ?: 'user'),
                    'body',
                    (int)$msg['recipient_id'] > 0 ? 'index.php?route=profile&id=' . (int)$msg['recipient_id'] : null,
                    !empty($msg['recipient_is_main_admin'])
                ) ?>
                <span class="mnc-muted">&middot; <?= $e(date('d.m.Y · H:i', (int)$msg['created_at'])) ?> Uhr</span>
            </div>
        </div>
    </div>

    <div style="padding:1rem 1.1rem;line-height:1.55;">
        <?= $bodyHtml ?>
    </div>

    <?php if ($attachments !== []): ?>
        <div class="mnc-uc-subhead"><?= Icons::svg('paperclip', 14) ?> Dateianhänge (<?= count($attachments) ?>)</div>
        <div style="padding:0.75rem 0.9rem;">
            <ul class="mnc-widget-list" style="margin:0;">
                <?php foreach ($attachments as $att): ?>
                    <li>
                        <?php if (!empty($att['is_image'])): ?>
                            <a href="<?= $e($att['stored_name']) ?>" data-mnc-lightbox="1"><?= $e($att['original_name']) ?></a>
                        <?php else: ?>
                            <a href="<?= $e($att['stored_name']) ?>" target="_blank" rel="noopener"><?= $e($att['original_name']) ?></a>
                        <?php endif; ?>
                        <span class="mnc-muted">(<?= round(((int)$att['file_size']) / 1024, 1) ?> KB)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="mnc-uc-foot is-center">
        <a class="mnc-btn mnc-btn-primary" href="index.php?route=pm-compose&amp;reply=<?= (int)$msg['id'] ?>"><?= Icons::svg('mail', 14) ?> Antworten</a>
        <form method="post" action="index.php?route=pm-delete" style="margin:0;" onsubmit="return confirm('Diese Nachricht wirklich löschen?');">
            <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
            <button type="submit" class="mnc-btn mnc-btn-danger"><?= Icons::svg('trash', 14) ?> Löschen</button>
        </form>
        <a class="mnc-btn" href="index.php?route=pm">Zurück zum PN-Center</a>
    </div>
</section>
