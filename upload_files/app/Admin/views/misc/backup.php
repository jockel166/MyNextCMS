<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<string> $tables */
/** @var list<array{filename: string, size: int, created_at: int}> $backups */
/** @var int $lastBackupAt */
/** @var array<string, int> $preview */
/** @var list<array{table: string, op: string, status: string}>|null $maintainReport */
/** @var string $maintainOp */
/** @var bool $canGzip */
/** @var callable $e */

$tables = $tables ?? [];
$backups = $backups ?? [];
$lastBackupAt = (int)($lastBackupAt ?? 0);
$preview = $preview ?? [];
$maintainReport = $maintainReport ?? null;
$maintainOp = $maintainOp ?? '';
$tempTotal = (int)($preview['ratelimit_files'] ?? 0) + (int)($preview['cache_files'] ?? 0);
$opLabels = ['check' => 'Überprüfen', 'repair' => 'Reparieren', 'optimize' => 'Optimieren'];
?>

<!-- Block 1 & 2: Datenbank pflegen + Datenbankexport -->
<section class="mnc-card" style="padding:0;overflow:hidden;margin-bottom:0.85rem;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('database', 14) ?> Datenbank pflegen</h2>
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label">
                <strong>Aktion wählen</strong>
                <span>Es werden alle in der Datenbank befindlichen Tabellen entsprechend der ausgewählten Aktion behandelt.</span>
            </div>
            <div class="mnc-edit-ctrl">
                <div class="mnc-db-maint-links">
                    <form method="post" action="index.php?route=backup" style="margin:0;display:inline;">
                        <input type="hidden" name="maint_action" value="maintain_tables">
                        <input type="hidden" name="maintain_op" value="check">
                        <button type="submit" class="mnc-db-maint-btn">Überprüfen</button>
                    </form>
                    <form method="post" action="index.php?route=backup" style="margin:0;display:inline;">
                        <input type="hidden" name="maint_action" value="maintain_tables">
                        <input type="hidden" name="maintain_op" value="repair">
                        <button type="submit" class="mnc-db-maint-btn">Reparieren</button>
                    </form>
                    <form method="post" action="index.php?route=backup" style="margin:0;display:inline;">
                        <input type="hidden" name="maint_action" value="maintain_tables">
                        <input type="hidden" name="maintain_op" value="optimize">
                        <button type="submit" class="mnc-db-maint-btn">Optimieren</button>
                    </form>
                    <form method="post" action="index.php?route=backup" style="margin:0;display:inline;">
                        <input type="hidden" name="maint_action" value="upgrade_schema">
                        <button type="submit" class="mnc-db-maint-btn" style="color:var(--mnc-acp-th-text, #166534);">Schema prüfen &amp; aktualisieren</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if (is_array($maintainReport)): ?>
        <div class="mnc-db-maint-result">
            <div class="mnc-db-maint-result-head">
                Ergebnis: <strong><?= $e($opLabels[$maintainOp] ?? ucfirst($maintainOp)) ?></strong> (<?= count($maintainReport) ?> Tabellen geprüft)
            </div>
            <div class="mnc-table-wrap" style="max-height:220px;overflow:auto;">
                <table class="mnc-table" style="margin:0;border:0;">
                    <thead><tr><th>Tabelle</th><th>Status / Rückmeldung</th></tr></thead>
                    <tbody>
                    <?php foreach ($maintainReport as $mr): ?>
                        <tr>
                            <td><code><?= $e($mr['table']) ?></code></td>
                            <td><?= $e($mr['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Block 2: Datenbankexport -->
    <h2 style="margin:0;border-radius:0;"><?= Icons::svg('download', 14) ?> Datenbankexport</h2>
    <form method="post" action="index.php?route=backup" style="margin:0;">
        <input type="hidden" name="maint_action" value="export_sql">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Datenbanktabellen auswählen</strong>
                    <span>Mehrfachauswahl durch gleichzeitiges Drücken der STRG/CTRL-Taste möglich.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <select id="mncDbTablesSelect" name="tables[]" multiple size="10" class="mnc-db-tbl-select">
                        <?php foreach ($tables as $tName): ?>
                            <option value="<?= $e($tName) ?>" selected><?= $e($tName) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="mnc-db-tbl-tools">
                        <a href="#select-all" onclick="var s=document.getElementById('mncDbTablesSelect');if(s){for(var i=0;i<s.options.length;i++)s.options[i].selected=true;}return false;">Alle auswählen</a>
                        <a href="#select-none" onclick="var s=document.getElementById('mncDbTablesSelect');if(s){for(var i=0;i<s.options.length;i++)s.options[i].selected=false;}return false;">Auswahl entfernen</a>
                        <span><?= count($tables) ?> Tabellen gefunden</span>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Export-Optionen</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-db-opt-grid">
                        <label><input type="radio" name="export_mode" value="structure"> Nur Struktur</label>
                        <label><input type="checkbox" name="opt_drop" value="1" checked> mit &bdquo;DROP TABLE&ldquo;</label>
                        <label><input type="radio" name="export_mode" value="both" checked> Struktur und Daten</label>
                        <label><input type="checkbox" name="opt_delete" value="1"> mit &bdquo;DELETE ALL&ldquo;</label>
                        <label><input type="radio" name="export_mode" value="data"> Nur Daten</label>
                        <label><input type="checkbox" name="opt_complete" value="1" checked> vollständige &bdquo;INSERTS&ldquo;</label>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Letztes Datenbankbackup</strong></div>
                <div class="mnc-edit-ctrl">
                    <?php if ($lastBackupAt > 0): ?>
                        <span style="color:var(--mnc-acp-th-text, #166534);font-weight:700;font-size:12px;">
                            Letztes Backup am <?= $e(date('d.m.Y - H:i', $lastBackupAt)) ?> Uhr
                        </span>
                    <?php else: ?>
                        <span class="mnc-db-warn-red">
                            Es wurde noch kein Datenbankbackup vorgenommen. Wir empfehlen Ihnen dies jetzt auszuführen.
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Speichern</strong></div>
                <div class="mnc-edit-ctrl">
                    <select name="save_target" style="min-width:240px;">
                        <option value="download_sql">Herunterladen (.sql)</option>
                        <?php if ($canGzip): ?>
                            <option value="download_gz">Herunterladen (.sql.gz)</option>
                        <?php endif; ?>
                        <option value="server_sql">Auf Server speichern (storage/backups/)</option>
                        <?php if ($canGzip): ?>
                            <option value="server_gz">Auf Server speichern (.sql.gz)</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <button type="submit" class="mnc-btn mnc-btn-primary">Exportieren &gt;&gt;</button>
            <button type="reset" class="mnc-im-foot-btn">Zurücksetzen</button>
        </div>
    </form>
</section>

<!-- Block 3: System & Datenbank aufräumen (Admin Clean-up) -->
<section class="mnc-card" style="padding:0;overflow:hidden;margin-bottom:0.85rem;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('trash', 14) ?> System &amp; Datenbank aufräumen (Admin Clean-up)</h2>
    <form method="post" action="index.php?route=backup" style="margin:0;">
        <input type="hidden" name="maint_action" value="run_admin_cleanup">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Bereinigungs-Aufgaben wählen</strong>
                    <span>Entfernt abgelaufene Sitzungen, alte Logs und temporäre Dateireste sicher per POST.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-db-clean-list">
                        <label>
                            <input type="checkbox" name="task_sessions" value="1" checked>
                            Abgelaufene Frontend- &amp; ACP-Sessions löschen (aktuell: <strong><?= (int)($preview['expired_sessions'] ?? 0) ?></strong>)
                        </label>
                        <label>
                            <input type="checkbox" name="task_referrers" value="1">
                            Zugriffs- &amp; Referer-Logs bereinigen:
                            <select name="referer_days">
                                <option value="30">älter als 30 Tage</option>
                                <option value="60">älter als 60 Tage</option>
                                <option value="90" selected>älter als 90 Tage</option>
                                <option value="180">älter als 180 Tage</option>
                                <option value="365">älter als 365 Tage</option>
                            </select>
                            <span class="mnc-muted">(gesamt: <strong><?= (int)($preview['total_referrers'] ?? 0) ?></strong> &middot; &gt; 90 Tage: <strong><?= (int)($preview['old_referrers'] ?? 0) ?></strong>)</span>
                        </label>
                        <label>
                            <input type="checkbox" name="task_audit" value="1">
                            Audit-Log bereinigen (&gt; 90 Tage, aktuell: <strong><?= (int)($preview['old_audit_logs'] ?? 0) ?></strong>)
                        </label>
                        <label>
                            <input type="checkbox" name="task_forum_reads" value="1" checked>
                            Alte Foren-Lesemarkierungen (&gt; 90 Tage) bereinigen (aktuell: <strong><?= (int)($preview['old_forum_reads'] ?? 0) ?></strong>)
                        </label>
                        <label>
                            <input type="checkbox" name="task_temp" value="1" checked>
                            Veraltete Temp-/Cache-/Rate-Limit-Dateien entfernen (aktuell: <strong><?= $tempTotal ?></strong>)
                        </label>
                        <label>
                            <input type="checkbox" name="task_optimize" value="1">
                            Anschließend alle Datenbanktabellen optimieren (<code>OPTIMIZE TABLE</code>)
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <button type="submit" class="mnc-btn mnc-btn-primary">Clean-up jetzt ausführen</button>
        </div>
    </form>
</section>

<?php if ($backups !== []): ?>
<!-- Block 4: Gespeicherte Server-Backups (nur wenn vorhanden) -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('database', 14) ?> Gespeicherte Server-Backups (<?= count($backups) ?>)</h2>
    <div class="mnc-table-wrap">
        <table class="mnc-table" style="margin:0;border:0;">
            <thead><tr><th>Datei</th><th>Größe</th><th>Erstellt am</th><th style="width:190px;">Aktionen</th></tr></thead>
            <tbody>
            <?php foreach ($backups as $b): ?>
                <tr>
                    <td><code><?= $e($b['filename']) ?></code></td>
                    <td><?= $e(number_format($b['size'] / 1024, 1, ',', '.')) ?> KB</td>
                    <td><?= $e(date('d.m.Y - H:i:s', $b['created_at'])) ?></td>
                    <td>
                        <div style="display:flex;gap:0.3rem;">
                            <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=backup-download&amp;file=<?= urlencode($b['filename']) ?>">
                                <?= Icons::svg('download', 13) ?> Download
                            </a>
                            <form method="post" action="index.php?route=backup" class="mnc-nav-inline-form">
                                <input type="hidden" name="maint_action" value="delete_backup">
                                <input type="hidden" name="filename" value="<?= $e($b['filename']) ?>">
                                <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm" onclick="return confirm('Backup-Datei wirklich löschen?');"><?= Icons::svg('trash', 13) ?> Löschen</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
