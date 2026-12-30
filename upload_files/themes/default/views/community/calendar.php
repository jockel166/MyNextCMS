<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var string $month */
/** @var int $firstTs */
/** @var int $daysInMonth */
/** @var list<array<string, mixed>> $monthEvents */
/** @var list<array<string, mixed>> $upcoming */
/** @var array<string, mixed>|null $event */
/** @var string $eventHtml */
/** @var list<array<string, mixed>> $rsvps */
/** @var array<string, mixed>|null $myRsvp */
/** @var array<string, mixed>|null $currentUser */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */
?>
<?php if ($mode === 'detail' && $event !== null): ?>
    <section class="mnc-card">
        <p class="mnc-muted" style="margin:0 0 0.4rem;"><a href="index.php?route=calendar&month=<?= $e($month) ?>">&laquo; Zurück zum Kalender</a></p>
        <h1><?= Icons::svg('bell', 22) ?> <?= $e($event['title']) ?></h1>
        <p>
            <span class="mnc-pill mnc-pill-ok"><?= $e($event['category']) ?></span>
            <strong><?= $e(date('d.m.Y H:i', (int)$event['starts_at'])) ?></strong>
            <?php if ((int)$event['ends_at'] > 0): ?>– <?= $e(date('d.m.Y H:i', (int)$event['ends_at'])) ?><?php endif; ?>
            <?php if (!empty($event['location'])): ?>&middot; Ort: <strong><?= $e($event['location']) ?></strong><?php endif; ?>
        </p>
        <?php if (isset($eventHtml) && $eventHtml !== ''): ?>
            <div class="mnc-comment-item"><?= $eventHtml ?></div>
        <?php endif; ?>

        <?php if ($currentUser !== null): ?>
            <h2>Deine Rückmeldung</h2>
            <form method="post" action="index.php?route=calendar-rsvp" class="mnc-grid-3" style="align-items:end;">
                <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                <label class="mnc-field">
                    <span>Teilnahme</span>
                    <select name="status">
                        <option value="yes" <?= ($myRsvp['status'] ?? '') === 'yes' ? 'selected' : '' ?>>Zusage (Bin dabei!)</option>
                        <option value="maybe" <?= ($myRsvp['status'] ?? '') === 'maybe' ? 'selected' : '' ?>>Vielleicht</option>
                        <option value="no" <?= ($myRsvp['status'] ?? '') === 'no' ? 'selected' : '' ?>>Absage</option>
                    </select>
                </label>
                <label class="mnc-field">
                    <span>Kurze Notiz (optional)</span>
                    <input type="text" name="note" value="<?= $e($myRsvp['note'] ?? '') ?>" maxlength="160">
                </label>
                <div><button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button></div>
            </form>
        <?php endif; ?>

        <hr class="mnc-divider">
        <h2>Teilnehmer &amp; Rückmeldungen (<?= count($rsvps) ?>)</h2>
        <?php if ($rsvps === []): ?>
            <p class="mnc-muted">Noch keine Rückmeldungen eingegangen.</p>
        <?php else: ?>
            <table class="mnc-table">
                <thead><tr><th>Mitglied</th><th>Status</th><th>Notiz</th></tr></thead>
                <tbody>
                <?php foreach ($rsvps as $r): ?>
                    <tr>
                        <td><?= $statusColors->renderUsername((string)$r['username'], (string)$r['role_slug'], 'body', 'index.php?route=profile&id=' . (int)$r['user_id'], !empty($r['is_main_admin'])) ?></td>
                        <td>
                            <span class="mnc-pill <?= $r['status'] === 'yes' ? 'mnc-pill-ok' : ($r['status'] === 'maybe' ? 'mnc-pill-warn' : 'mnc-pill-err') ?>">
                                <?= $r['status'] === 'yes' ? 'Zusage' : ($r['status'] === 'maybe' ? 'Vielleicht' : 'Absage') ?>
                            </span>
                        </td>
                        <td><?= $e($r['note']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

<?php else: ?>
    <?php
    $prevMonth = date('Y-m', strtotime('-1 month', $firstTs) ?: $firstTs);
    $nextMonth = date('Y-m', strtotime('+1 month', $firstTs) ?: $firstTs);
    $startWeekday = (int)date('N', $firstTs); // 1=Mo..7=So
    $eventsByDay = [];
    foreach ($monthEvents as $ev) {
        $d = (int)date('j', (int)$ev['starts_at']);
        $eventsByDay[$d][] = $ev;
    }
    ?>
    <section class="mnc-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-bottom:1rem;">
            <h1 style="margin:0;"><?= Icons::svg('bell', 22) ?> Eventkalender – <?= $e(date('m / Y', $firstTs)) ?></h1>
            <div style="display:flex;gap:0.4rem;">
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=calendar&month=<?= $e($prevMonth) ?>">&laquo; Vorheriger Monat</a>
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=calendar&month=<?= $e($nextMonth) ?>">Nächster Monat &raquo;</a>
            </div>
        </div>

        <div class="mnc-cal-grid">
            <?php foreach (['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'] as $wd): ?>
                <div class="mnc-cal-head"><?= $wd ?></div>
            <?php endforeach; ?>
            <?php for ($blank = 1; $blank < $startWeekday; $blank++): ?>
                <div class="mnc-cal-cell is-empty"></div>
            <?php endfor; ?>
            <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                <div class="mnc-cal-cell">
                    <strong><?= $day ?></strong>
                    <?php foreach ($eventsByDay[$day] ?? [] as $ev): ?>
                        <a class="mnc-cal-event-link" href="index.php?route=calendar&event=<?= (int)$ev['id'] ?>" title="<?= $e($ev['title']) ?>">
                            <?= $e(date('H:i', (int)$ev['starts_at'])) ?> <?= $e($ev['title']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endfor; ?>
        </div>
    </section>

    <section class="mnc-card">
        <h2>Kommende Termine</h2>
        <?php if ($upcoming === []): ?>
            <p class="mnc-muted">Derzeit sind keine bevorstehenden Termine eingetragen.</p>
        <?php else: ?>
            <ul class="mnc-widget-list">
                <?php foreach ($upcoming as $ev): ?>
                    <li>
                        <strong><?= $e(date('d.m.Y H:i', (int)$ev['starts_at'])) ?></strong> –
                        <a href="index.php?route=calendar&event=<?= (int)$ev['id'] ?>"><?= $e($ev['title']) ?></a>
                        <span class="mnc-pill"><?= $e($ev['category']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
