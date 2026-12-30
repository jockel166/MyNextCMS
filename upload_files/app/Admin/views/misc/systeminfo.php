<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var array<string, string> $sysInfo */
/** @var list<array{label: string, writable: bool}> $dirChecks */
/** @var array<string, bool> $extStatus */
/** @var list<string> $allLoadedExts */
/** @var bool $canPhpInfo */
/** @var list<array{table: string, rows: int}> $tableStats */
/** @var list<array<string, mixed>> $onlineUsers */
/** @var int $onlineGuests */
/** @var int $onlineBots */
/** @var int $onlineTimeoutMin */
/** @var list<array<string, mixed>> $recentAudit */
/** @var array{filename: string, size: int, created_at: int}|null $lastBackup */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$dirChecks = is_array($dirChecks ?? null) ? $dirChecks : [];
$allLoadedExts = is_array($allLoadedExts ?? null) ? $allLoadedExts : [];
$canPhpInfo = !empty($canPhpInfo);
$onlineUsers = $onlineUsers ?? [];
$onlineGuests = (int)($onlineGuests ?? 0);
$onlineBots = (int)($onlineBots ?? 0);
$onlineTimeoutMin = (int)($onlineTimeoutMin ?? 15);
$recentAudit = $recentAudit ?? [];
$lastBackup = $lastBackup ?? null;

$totalRows = 0;
foreach ($tableStats as $st) {
    $totalRows += (int)$st['rows'];
}
?>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('shield', 14) ?> Systeminformation</span>
        <span style="display:flex;gap:0.3rem;align-items:center;">
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=backup" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('database', 11) ?> Datenbank</a>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=cleanup" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('trash', 11) ?> Cleanup</a>
        </span>
    </h2>

    <div class="mnc-table-wrap">
        <table class="mnc-table mnc-sys-table" style="margin:0;border:0;">
            <tbody>
                <tr><td class="mnc-sys-k">CMS-Version</td><td><strong><?= $e($sysInfo['cms_version'] ?? '') ?></strong> &middot; Theme: <code><?= $e($sysInfo['active_theme'] ?? 'default') ?></code> &middot; <?= $e($sysInfo['active_plugins'] ?? '0') ?> aktive AddOns</td></tr>
                <tr><td class="mnc-sys-k">PHP-Version</td><td><?= $e($sysInfo['php_version'] ?? PHP_VERSION) ?> (<?= $e($sysInfo['sapi'] ?? PHP_SAPI) ?>)</td></tr>
                <tr><td class="mnc-sys-k">Server-Betriebssystem</td><td><?= $e($sysInfo['os'] ?? PHP_OS_FAMILY) ?></td></tr>
                <tr><td class="mnc-sys-k">Server-Software</td><td><?= $e($sysInfo['server_software'] ?? '—') ?></td></tr>
                <tr><td class="mnc-sys-k">Aktuelle Server-Zeit</td><td><?= $e($sysInfo['server_time'] ?? date('d.m.Y - H:i:s')) ?></td></tr>
                <tr><td class="mnc-sys-k">Aktuelle PHP Zeitzone</td><td><?= $e($sysInfo['timezone'] ?? date_default_timezone_get()) ?></td></tr>
                <tr><td class="mnc-sys-k">Memory-Limit / Upload-Limit</td><td><?= $e($sysInfo['memory_limit'] ?? '—') ?> / <?= $e($sysInfo['upload_max_filesize'] ?? '—') ?> (POST: <?= $e($sysInfo['post_max_size'] ?? '—') ?> &middot; Laufzeit: <?= $e($sysInfo['max_execution_time'] ?? '—') ?>)</td></tr>
                <tr><td class="mnc-sys-k">MySQL- / Datenbank-Version</td><td><?= $e($sysInfo['db_version'] ?? $sysInfo['db_driver'] ?? '—') ?></td></tr>
                <tr><td class="mnc-sys-k">Datenbankname</td><td><?= $e($sysInfo['db_name'] ?? '—') ?> (Präfix: <code><?= $e($sysInfo['db_prefix'] ?? 'mnc_') ?></code>)</td></tr>
                <tr><td class="mnc-sys-k">Datenbankgröße</td><td><?= $e($sysInfo['db_size_text'] ?? '—') ?></td></tr>
                <tr><td class="mnc-sys-k">Avatar-Verzeichnisgröße</td><td><?= $e($sysInfo['avatars_size'] ?? '0 B') ?> <span class="mnc-muted">(Uploads gesamt: <?= $e($sysInfo['uploads_size'] ?? '0 B') ?> &middot; Storage: <?= $e($sysInfo['storage_size'] ?? '0 B') ?>)</span></td></tr>
                <tr><td class="mnc-sys-k">CPU-Auslastung in der letzten Minute</td><td><?= $e($sysInfo['cpu_1'] ?? 'n/v') ?></td></tr>
                <tr><td class="mnc-sys-k">CPU-Auslastung in den letzten 5 Minuten</td><td><?= $e($sysInfo['cpu_5'] ?? 'n/v') ?></td></tr>
                <tr><td class="mnc-sys-k">CPU-Auslastung in den letzten 15 Minuten</td><td><?= $e($sysInfo['cpu_15'] ?? 'n/v') ?></td></tr>
                <?php foreach ($dirChecks as $dc): ?>
                    <tr>
                        <td class="mnc-sys-k"><?= $e($dc['label']) ?></td>
                        <td>
                            <?php if ($dc['writable']): ?>
                                <span class="mnc-sys-ok">gesetzt</span>
                            <?php else: ?>
                                <span class="mnc-sys-err">nicht beschreibbar</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="mnc-sys-subhead">Erweiterte Statistik</div>
    <div class="mnc-table-wrap">
        <table class="mnc-table mnc-sys-table" style="margin:0;border:0;">
            <tbody>
                <tr>
                    <td class="mnc-sys-k">Anzahl Datenbank-Tabellen</td>
                    <td><a href="#mnc-sys-tables" class="mnc-sys-link" data-drawer="mnc-sys-tables">Tabellen anzeigen (<?= count($tableStats) ?>)</a> <span class="mnc-muted">&middot; <?= number_format($totalRows, 0, ',', '.') ?> Datensätze gesamt</span></td>
                </tr>
                <tr id="mnc-sys-tables" class="mnc-sys-drawer" style="display:none;">
                    <td colspan="2" style="padding:0.75rem 0.9rem;background:#fafdfb;">
                        <strong style="display:block;margin-bottom:0.45rem;">Datenbank-Tabellen (<?= count($tableStats) ?>)</strong>
                        <div class="mnc-sys-tbl-grid">
                            <?php foreach ($tableStats as $st): ?>
                                <div class="mnc-sys-tbl-item">
                                    <code><?= $e($st['table']) ?></code>
                                    <span><?= number_format((int)$st['rows'], 0, ',', '.') ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="mnc-sys-k">PHP Info</td>
                    <td>
                        <?php if ($canPhpInfo): ?>
                            <a href="index.php?route=sysinfo&amp;phpinfo=1" target="_blank" rel="noopener" class="mnc-sys-link">PHP Info Popup öffnen</a>
                        <?php else: ?>
                            <span class="mnc-muted">Nur für Administratoren mit Konfigurationsrechten</span>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td class="mnc-sys-k">Verfügbare PHP-Erweiterungen</td>
                    <td><a href="#mnc-sys-exts" class="mnc-sys-link" data-drawer="mnc-sys-exts">Extensions anzeigen (<?= count($allLoadedExts) ?> geladen)</a></td>
                </tr>
                <tr id="mnc-sys-exts" class="mnc-sys-drawer" style="display:none;">
                    <td colspan="2" style="padding:0.75rem 0.9rem;background:#fafdfb;">
                        <strong style="display:block;margin-bottom:0.4rem;">Pflicht- &amp; Kern-PHP-Erweiterungen</strong>
                        <div style="display:flex;flex-wrap:wrap;gap:0.35rem;margin-bottom:0.65rem;">
                            <?php foreach ($extStatus as $extName => $loaded): ?>
                                <span class="mnc-pill <?= $loaded ? 'mnc-pill-ok' : 'mnc-pill-warn' ?>"><?= $e($extName) ?>: <?= $loaded ? 'OK' : 'fehlt' ?></span>
                            <?php endforeach; ?>
                        </div>
                        <strong style="display:block;margin-bottom:0.35rem;">Alle geladenen Extensions (<?= count($allLoadedExts) ?>)</strong>
                        <div style="font-size:11px;color:#475569;line-height:1.6;"><?= $e(implode(', ', $allLoadedExts)) ?></div>
                    </td>
                </tr>

                <tr>
                    <td class="mnc-sys-k">Benutzer &amp; Gäste online (<?= $onlineTimeoutMin ?> Min.)</td>
                    <td>
                        <a href="#mnc-sys-online" class="mnc-sys-link" data-drawer="mnc-sys-online">
                            <?= count($onlineUsers) ?> Mitglieder, <?= $onlineGuests ?> Gäste, <?= $onlineBots ?> Bots anzeigen
                        </a>
                        <?php if ($lastBackup !== null): ?>
                            <span class="mnc-muted"> &middot; Letztes Backup: <?= $e(date('d.m.Y H:i', (int)$lastBackup['created_at'])) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr id="mnc-sys-online" class="mnc-sys-drawer" style="display:none;">
                    <td colspan="2" style="padding:0.75rem 0.9rem;background:#fafdfb;">
                        <?php if ($onlineUsers === []): ?>
                            <span class="mnc-muted">Aktuell keine angemeldeten Mitglieder aktiv.</span>
                        <?php else: ?>
                            <div style="display:flex;flex-wrap:wrap;gap:0.4rem 0.75rem;">
                                <?php foreach ($onlineUsers as $ou): ?>
                                    <span>
                                        <?= $statusColors->renderUsername((string)$ou['username'], (string)$ou['role_slug'], 'body', 'index.php?route=user-edit&id=' . (int)$ou['id'], !empty($ou['is_main_admin'])) ?>
                                        <?php if (!empty($ou['is_ghost'])): ?><span class="mnc-pill mnc-pill-warn">Geist</span><?php endif; ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td class="mnc-sys-k">Sicherheits- &amp; Audit-Protokoll</td>
                    <td><a href="#mnc-sys-audit" class="mnc-sys-link" data-drawer="mnc-sys-audit">Letzte <?= count($recentAudit) ?> Ereignisse anzeigen</a></td>
                </tr>
                <tr id="mnc-sys-audit" class="mnc-sys-drawer" style="display:none;">
                    <td colspan="2" style="padding:0.65rem 0.9rem;background:#fafdfb;">
                        <?php if ($recentAudit === []): ?>
                            <span class="mnc-muted">Noch keine Protokolleinträge vorhanden.</span>
                        <?php else: ?>
                            <table class="mnc-table" style="margin:0;">
                                <thead><tr><th>Zeit</th><th>Aktion</th><th>Benutzer</th><th>IP</th></tr></thead>
                                <tbody>
                                <?php foreach ($recentAudit as $a): ?>
                                    <tr>
                                        <td><?= $e(date('d.m.Y H:i', max(1, (int)$a['created_at']))) ?></td>
                                        <td><code><?= $e($a['action']) ?></code></td>
                                        <td>
                                            <?php if (!empty($a['username'])): ?>
                                                <?= $statusColors->renderUsername((string)$a['username'], (string)($a['role_slug'] ?? 'user'), 'body', null, !empty($a['is_main_admin'])) ?>
                                            <?php else: ?>
                                                <span class="mnc-muted">System / Gast</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="mnc-muted"><?= $e($a['ip_address'] ?: '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<script>
(function () {
    document.querySelectorAll('.mnc-sys-link[data-drawer]').forEach(function (lnk) {
        lnk.addEventListener('click', function (ev) {
            ev.preventDefault();
            var target = document.getElementById(lnk.getAttribute('data-drawer'));
            if (!target) return;
            target.style.display = (target.style.display === 'none' || target.style.display === '') ? 'table-row' : 'none';
        });
    });
})();
</script>
