<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, int> $preview */
/** @var int $auditDays */
/** @var int $pendingDays */
/** @var int $refererDays */
/** @var callable $e */

$tempTotal = (int)($preview['ratelimit_files'] ?? 0) + (int)($preview['cache_files'] ?? 0);
?>
<section class="mnc-card" style="padding:0;overflow:hidden;" aria-label="Selektive Datenbank- und Datei-Bereinigung">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('trash', 14) ?> System- &amp; DB-Cleanup 2.0</h2>
    <form method="post" action="index.php?route=cleanup" style="margin:0;">
        <input type="hidden" name="cleanup_action" value="run_selective">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Abgelaufene Sessions</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="task_sessions" value="1" checked>
                        <span>Abgelaufene Frontend- &amp; Admin-Sessions löschen (aktuell: <strong><?= (int)($preview['expired_sessions'] ?? 0) ?></strong>)</span>
                    </label>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Gelöschte Private Nachrichten</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="task_deleted_pms" value="1" checked>
                        <span>Beidseitig gelöschte PNs endgültig entfernen (aktuell: <strong><?= (int)($preview['deleted_pms'] ?? 0) ?></strong>)</span>
                    </label>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Alte gelesene Private Nachrichten</strong><span>Ungelesene Nachrichten bleiben verschont.</span></div>
                <div class="mnc-edit-ctrl">
                    <?php $pmDays = (int)($pmDays ?? 90); ?>
                    <label style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;font-size:12px;">
                        <input type="checkbox" name="task_old_read_pms" value="1">
                        <span>Gelesene PNs bereinigen:</span>
                        <select name="pm_days" style="width:auto;min-width:130px;padding:0.18rem 0.4rem;font-size:12px;">
                            <?php foreach ([30, 60, 90, 180, 365] as $pOpt): ?>
                                <option value="<?= $pOpt ?>"<?= $pmDays === $pOpt ? ' selected' : '' ?>>älter als <?= $pOpt ?> Tage</option>
                            <?php endforeach; ?>
                        </select>
                        <span class="mnc-muted">(aktuell &gt; <?= $pmDays ?> Tage: <strong><?= (int)($preview['old_read_pms'] ?? 0) ?></strong>)</span>
                    </label>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Zugriffs- &amp; Referer-Logs (<code>mnc_referrers</code>)</strong>
                    <span>Besucher-/Referer-Protokoll; Zählerstände in den Tagesstatistiken bleiben erhalten.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <label style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;font-size:12px;">
                        <input type="checkbox" name="task_referrers" value="1">
                        <span>Einträge bereinigen:</span>
                        <select name="referer_days" style="width:auto;min-width:130px;padding:0.18rem 0.4rem;font-size:12px;">
                            <?php foreach ([30, 60, 90, 180, 365] as $dOpt): ?>
                                <option value="<?= $dOpt ?>"<?= $refererDays === $dOpt ? ' selected' : '' ?>>älter als <?= $dOpt ?> Tage</option>
                            <?php endforeach; ?>
                        </select>
                        <span class="mnc-muted">(gesamt: <strong><?= (int)($preview['total_referrers'] ?? 0) ?></strong> &middot; &gt; <?= $refererDays ?> Tage: <strong><?= (int)($preview['old_referrers'] ?? 0) ?></strong>)</span>
                    </label>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Audit-Log (<code>mnc_audit_log</code>)</strong></div>
                <div class="mnc-edit-ctrl">
                    <label style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;font-size:12px;">
                        <input type="checkbox" name="task_audit" value="1">
                        <span>Einträge bereinigen:</span>
                        <select name="audit_days" style="width:auto;min-width:130px;padding:0.18rem 0.4rem;font-size:12px;">
                            <?php foreach ([30, 60, 90, 180, 365] as $aOpt): ?>
                                <option value="<?= $aOpt ?>"<?= $auditDays === $aOpt ? ' selected' : '' ?>>älter als <?= $aOpt ?> Tage</option>
                            <?php endforeach; ?>
                        </select>
                        <span class="mnc-muted">(aktuell älter als Frist: <strong><?= (int)($preview['old_audit_logs'] ?? 0) ?></strong>)</span>
                    </label>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Alte Foren-Lesemarkierungen</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="task_forum_reads" value="1" checked>
                        <span>Lesemarkierungen älter als 90 Tage entfernen (aktuell: <strong><?= (int)($preview['old_forum_reads'] ?? 0) ?></strong>)</span>
                    </label>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Temporäre Dateien (<code>storage/cache/</code> &amp; <code>ratelimit/</code>)</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="task_temp" value="1">
                        <span>Temp-, Cache- &amp; Rate-Limit-Dateien löschen (Sessions bleiben geschützt; aktuell: <strong><?= $tempTotal ?></strong>)</span>
                    </label>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>MySQL-Tabellen optimieren</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="task_optimize" value="1">
                        <span><code>OPTIMIZE TABLE</code> für alle MyNextCMS-Tabellen ausführen (gibt gelöschten Speicherplatz frei)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <button type="submit" class="mnc-btn mnc-btn-primary">Ausgewählte Bereinigungen starten</button>
        </div>
    </form>
</section>
