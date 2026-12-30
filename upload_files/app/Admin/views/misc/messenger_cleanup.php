<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array{total: int, unread: int, orphans: int, read_old: int, all_old: int} $stats */
/** @var int $days */
/** @var callable $e */
?>
<div class="mnc-kpi-grid" style="margin-bottom:0.75rem;">
    <div class="mnc-kpi-card"><div class="mnc-kpi-label">PNs gesamt</div><div class="mnc-kpi-value"><?= (int)$stats['total'] ?></div></div>
    <div class="mnc-kpi-card"><div class="mnc-kpi-label">Ungelesen</div><div class="mnc-kpi-value"><?= (int)$stats['unread'] ?></div></div>
    <div class="mnc-kpi-card"><div class="mnc-kpi-label">Beidseitig gelöscht</div><div class="mnc-kpi-value"><?= (int)$stats['orphans'] ?></div></div>
    <div class="mnc-kpi-card"><div class="mnc-kpi-label">Gelesen &gt; <?= $days ?> Tage</div><div class="mnc-kpi-value"><?= (int)$stats['read_old'] ?></div></div>
</div>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('mail', 14) ?> Messenger Cleanup — Altersfilter &amp; Bereinigungsaktionen</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=cleanup" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);">System- &amp; DB-Cleanup</a>
    </h2>
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Altersfilter (Stichtag)</strong><span>Stichtag für die Bereinigungsvorschau (1–3650 Tage).</span></div>
            <div class="mnc-edit-ctrl">
                <form method="get" action="index.php" style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin:0;">
                    <input type="hidden" name="route" value="messenger-cleanup">
                    <div class="mnc-unit-field"><input type="number" name="days" value="<?= $days ?>" min="1" max="3650" style="width:95px;"><span class="mnc-unit-badge">Tage</span></div>
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Vorschau aktualisieren</button>
                </form>
            </div>
        </div>

        <div class="mnc-edit-subhead">Bereinigungsaktionen</div>

        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Beidseitig gelöschte PNs endgültig entfernen</strong><span>Nachrichten, die sowohl Sender als auch Empfänger bereits gelöscht haben (<strong><?= (int)$stats['orphans'] ?></strong>).</span></div>
            <div class="mnc-edit-ctrl">
                <form method="post" action="index.php?route=messenger-cleanup" class="mnc-nav-inline-form">
                    <input type="hidden" name="mc_action" value="purge_orphans">
                    <input type="hidden" name="days" value="<?= $days ?>">
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Bereinigen</button>
                </form>
            </div>
        </div>

        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Gelesene PNs älter als <?= $days ?> Tage löschen</strong><span>Ungelesene Nachrichten bleiben verschont. Betroffen: <strong><?= (int)$stats['read_old'] ?></strong> Nachrichten.</span></div>
            <div class="mnc-edit-ctrl">
                <form method="post" action="index.php?route=messenger-cleanup" class="mnc-nav-inline-form">
                    <input type="hidden" name="mc_action" value="purge_read_old">
                    <input type="hidden" name="days" value="<?= $days ?>">
                    <button type="submit" class="mnc-btn mnc-btn-sm">Gelesene löschen</button>
                </form>
            </div>
        </div>

        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Alle PNs älter als <?= $days ?> Tage löschen</strong><span>Entfernt auch ungelesene Nachrichten vor dem Stichtag. Betroffen: <strong><?= (int)$stats['all_old'] ?></strong> Nachrichten.</span></div>
            <div class="mnc-edit-ctrl">
                <form method="post" action="index.php?route=messenger-cleanup" class="mnc-nav-inline-form">
                    <input type="hidden" name="mc_action" value="purge_all_old">
                    <input type="hidden" name="days" value="<?= $days ?>">
                    <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Alle alten löschen</button>
                </form>
            </div>
        </div>
    </div>
</section>
