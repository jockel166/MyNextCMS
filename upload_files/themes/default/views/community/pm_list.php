<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, mixed>|null $user */
/** @var string $folder */
/** @var list<array<string, mixed>> $inboxMessages */
/** @var list<array<string, mixed>> $outboxMessages */
/** @var int $inboxCount */
/** @var int $outboxCount */
/** @var int $totalAll */
/** @var int $pruneDays */
/** @var int $unreadCount */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$inboxList = is_array($inboxMessages ?? null) ? $inboxMessages : ($folder === 'inbox' ? ($messages ?? []) : []);
$outboxList = is_array($outboxMessages ?? null) ? $outboxMessages : ($folder === 'outbox' ? ($messages ?? []) : []);
$inCnt = (int)($inboxCount ?? count($inboxList));
$outCnt = (int)($outboxCount ?? count($outboxList));
$allCnt = (int)($totalAll ?? ($inCnt + $outCnt));
$pDays = (int)($pruneDays ?? 90);

$pmHeroTitle = 'PN Center';
$pmTotalBadge = $allCnt;
require __DIR__ . '/_pm_header.php';
?>
<section class="mnc-uc-panel">
    <div class="mnc-uc-bar">
        <span>Persönlicher Bereich &raquo; PN-Center</span>
    </div>

    <!-- Ordner-Icons + Neue Kurznachricht verfassen (1:1 nach Screenshot 21-09-30) -->
    <div class="mnc-pm-top">
        <div class="mnc-pm-folders">
            <a class="mnc-pm-folder<?= $folder === 'all' ? ' is-active' : '' ?>" href="index.php?route=pm&amp;folder=all">
                <?= Icons::svg('pm-all', 28) ?>
                <span>alle (<?= $allCnt ?>)</span>
            </a>
            <a class="mnc-pm-folder<?= $folder === 'inbox' ? ' is-active' : '' ?>" href="index.php?route=pm&amp;folder=inbox">
                <?= Icons::svg('pm-in', 28) ?>
                <span>empfangene (<?= $inCnt ?>)</span>
            </a>
            <a class="mnc-pm-folder<?= $folder === 'outbox' ? ' is-active' : '' ?>" href="index.php?route=pm&amp;folder=outbox">
                <?= Icons::svg('pm-out', 28) ?>
                <span>gesendete (<?= $outCnt ?>)</span>
            </a>
        </div>
        <div style="margin:8px 0 6px;">
            <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=pm-compose">Neue Kurznachricht verfassen</a>
        </div>
        <div class="mnc-muted" style="font-size:0.74rem;line-height:1.45;">
            Übersicht Ihrer privaten Nachrichten.
            <?php if ($pDays > 0): ?><br>Private Nachrichten werden nach <?= $pDays ?> Tagen automatisch gelöscht.<?php endif; ?>
        </div>
    </div>

    <!-- 1. Empfangene Nachrichten -->
    <?php if ($folder === 'all' || $folder === 'inbox'): ?>
        <div class="mnc-uc-subhead">Empfangene Nachrichten</div>
        <?php if ($inboxList === []): ?>
            <div style="padding:0.75rem;text-align:center;font-size:0.78rem;" class="mnc-muted">keine gespeichert</div>
        <?php else: ?>
            <form method="post" action="index.php?route=pm-delete" style="margin:0;">
                <input type="hidden" name="return_folder" value="<?= $e($folder) ?>">
                <div class="mnc-table-wrap">
                    <table class="mnc-pm-table">
                        <thead>
                            <tr>
                                <th>Betreff</th>
                                <th style="width:155px;">Absender</th>
                                <th style="width:125px;">&blacktriangledown; Zeit</th>
                                <th style="width:68px;text-align:right;">Optionen</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($inboxList as $m): ?>
                            <?php
                            $isUnread = empty($m['is_read']);
                            $partnerId = (int)($m['sender_id'] ?? 0);
                            $partnerName = (string)($m['partner_username'] ?? '');
                            ?>
                            <tr class="<?= $isUnread ? 'is-unread' : '' ?>">
                                <td>
                                    <span style="margin-right:5px;"><?= Icons::svg($isUnread ? 'pm-in' : 'mail-gold', 14) ?></span>
                                    <a href="index.php?route=pm-view&amp;id=<?= (int)$m['id'] ?>"><?= $e((string)$m['subject']) ?></a>
                                </td>
                                <td>
                                    <?php if ($partnerName !== ''): ?>
                                        <?= $statusColors->renderUsername(
                                            $partnerName,
                                            (string)($m['partner_role_slug'] ?: 'user'),
                                            'body',
                                            $partnerId > 0 ? 'index.php?route=profile&id=' . $partnerId : null,
                                            !empty($m['partner_is_main_admin'])
                                        ) ?>
                                    <?php else: ?>
                                        <span class="mnc-muted"><?= $partnerId === 0 ? 'Systemnachricht' : 'Gelöschter Benutzer' ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="mnc-muted" style="font-size:0.74rem;white-space:nowrap;"><?= $e(date('d.m.Y · H:i', (int)$m['created_at'])) ?></td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <a href="index.php?route=pm-compose&amp;reply=<?= (int)$m['id'] ?>" title="Antworten" style="margin-right:4px;"><?= Icons::svg('mail-gold', 13) ?></a>
                                    <input type="checkbox" name="ids[]" value="<?= (int)$m['id'] ?>" data-mnc-pm-chk="in" aria-label="Markieren">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mnc-pm-bulk">
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" onclick="return confirm('Markierte Nachrichten wirklich löschen?');">Löschen</button>
                    <label class="mnc-checkbox" style="margin:0;" title="Alle markieren"><input type="checkbox" data-mnc-pm-all="in"></label>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <!-- 2. Gesendete Nachrichten -->
    <?php if ($folder === 'all' || $folder === 'outbox'): ?>
        <div class="mnc-uc-subhead">Gesendete Nachrichten</div>
        <?php if ($outboxList === []): ?>
            <div style="padding:0.75rem;text-align:center;font-size:0.78rem;background:var(--mnc-surface-alt);" class="mnc-muted"><strong>keine gespeichert</strong></div>
        <?php else: ?>
            <form method="post" action="index.php?route=pm-delete" style="margin:0;">
                <input type="hidden" name="return_folder" value="<?= $e($folder) ?>">
                <div class="mnc-table-wrap">
                    <table class="mnc-pm-table">
                        <thead>
                            <tr>
                                <th>Betreff</th>
                                <th style="width:155px;">Empfänger</th>
                                <th style="width:125px;">&blacktriangledown; Zeit</th>
                                <th style="width:68px;text-align:right;">Optionen</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($outboxList as $m): ?>
                            <?php
                            $isRead = !empty($m['is_read']);
                            $partnerId = (int)($m['recipient_id'] ?? 0);
                            $partnerName = (string)($m['partner_username'] ?? '');
                            ?>
                            <tr>
                                <td>
                                    <span style="margin-right:5px;"><?= Icons::svg($isRead ? 'pm-in' : 'pm-out', 14) ?></span>
                                    <a href="index.php?route=pm-view&amp;id=<?= (int)$m['id'] ?>"><?= $e((string)$m['subject']) ?></a>
                                </td>
                                <td>
                                    <?php if ($partnerName !== ''): ?>
                                        <?= $statusColors->renderUsername(
                                            $partnerName,
                                            (string)($m['partner_role_slug'] ?: 'user'),
                                            'body',
                                            $partnerId > 0 ? 'index.php?route=profile&id=' . $partnerId : null,
                                            !empty($m['partner_is_main_admin'])
                                        ) ?>
                                    <?php else: ?>
                                        <span class="mnc-muted">Gelöschter Benutzer</span>
                                    <?php endif; ?>
                                </td>
                                <td class="mnc-muted" style="font-size:0.74rem;white-space:nowrap;"><?= $e(date('d.m.Y · H:i', (int)$m['created_at'])) ?></td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <span title="<?= $isRead ? 'Wurde gelesen' : 'Noch ungelesen' ?>" style="margin-right:4px;"><?= Icons::svg($isRead ? 'check' : 'mail-gold', 13) ?></span>
                                    <input type="checkbox" name="ids[]" value="<?= (int)$m['id'] ?>" data-mnc-pm-chk="out" aria-label="Markieren">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mnc-pm-bulk">
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" onclick="return confirm('Markierte Nachrichten wirklich löschen?');">Löschen</button>
                    <label class="mnc-checkbox" style="margin:0;" title="Alle markieren"><input type="checkbox" data-mnc-pm-all="out"></label>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <!-- 3. Symbol Erklärung -->
    <div class="mnc-uc-subhead">Symbol Erklärung</div>
    <div class="mnc-pm-legend">
        <div>
            <span><?= Icons::svg('mail-gold', 13) ?> PN Nachricht</span>
            <span><?= Icons::svg('mail', 13) ?> PN Nachricht schreiben</span>
        </div>
        <div>
            <span><?= Icons::svg('pm-in', 13) ?> Neue PN Nachricht</span>
            <span><?= Icons::svg('pm-out', 13) ?> PN wurde noch nicht gelesen</span>
            <span><?= Icons::svg('check', 13) ?> PN Nachricht wurde gelesen</span>
        </div>
    </div>
</section>
<script>
(function () {
    document.querySelectorAll('[data-mnc-pm-all]').forEach(function (master) {
        master.addEventListener('change', function () {
            var grp = master.getAttribute('data-mnc-pm-all');
            document.querySelectorAll('[data-mnc-pm-chk="' + grp + '"]').forEach(function (c) {
                c.checked = master.checked;
            });
        });
    });
})();
</script>
