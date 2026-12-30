<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $activeTab */
/** @var array<string, int|float> $summary */
/** @var array{users: list<array<string, mixed>>, guests: list<array<string, mixed>>, users_count: int, guests_count: int} $online */
/** @var int $recordOnlineCount */
/** @var int $recordOnlineAt */
/** @var list<array<string, mixed>> $history */
/** @var list<array{host: string, hits: int, last_hit: int}> $referrers */
/** @var int $totalReferrers */
/** @var list<array<string, mixed>> $topContents */
/** @var bool $canPurge */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$activeTab = (string)($activeTab ?? 'impressions');
$online = is_array($online ?? null) ? $online : ['users' => [], 'guests' => [], 'users_count' => 0, 'guests_count' => 0];
$recordOnlineCount = (int)($recordOnlineCount ?? 0);
$recordOnlineAt = (int)($recordOnlineAt ?? 0);
$fmtInt = static fn(int|float $v): string => number_format((float)$v, 0, ',', '.');
$fmtDec = static fn(int|float $v): string => number_format((float)$v, 1, ',', '.');
?>

<?php if ($activeTab === 'referrers'): ?>
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
            <span><?= Icons::svg('globe', 14) ?> Referrer-Links – Top-Hosts (<?= (int)$totalReferrers ?> Einträge, DSGVO-anonymisiert)</span>
            <div style="display:flex;gap:0.4rem;align-items:center;flex-wrap:wrap;">
                <a class="mnc-btn mnc-btn-sm" href="index.php?route=stats" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('bar-chart', 12) ?> Seitenzugriffe</a>
                <?php if ($canPurge): ?>
                    <form method="post" action="index.php?route=stats&amp;tab=referrers" style="display:flex;gap:0.3rem;align-items:center;margin:0;">
                        <input type="hidden" name="stats_action" value="purge_referrers">
                        <select name="days" style="padding:0.2rem 0.45rem;border:1px solid rgba(255,255,255,0.4);border-radius:3px;font-size:11.5px;background:#fff;color:#1e293b;">
                            <option value="90">Älter als 90 Tage</option>
                            <option value="180">Älter als 180 Tage</option>
                            <option value="365">Älter als 365 Tage</option>
                            <option value="0">Alle Referer löschen</option>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm"><?= Icons::svg('trash', 12) ?> Bereinigen</button>
                    </form>
                <?php endif; ?>
            </div>
        </h2>
        <?php if ($referrers === []): ?>
            <p class="mnc-muted" style="margin:0;padding:0.85rem 0.95rem;">Noch keine externen Referrer-Hosts erfasst.</p>
        <?php else: ?>
            <div class="mnc-table-wrap">
                <table class="mnc-table" style="margin:0;border:0;">
                    <thead><tr><th style="width:60px;">#</th><th>Referrer-Host</th><th style="width:120px;text-align:right;">Treffer</th><th style="width:165px;text-align:center;">Zuletzt</th></tr></thead>
                    <tbody>
                    <?php foreach ($referrers as $idx => $rf): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><code><?= $e($rf['host']) ?></code></td>
                            <td style="text-align:right;"><strong><?= $fmtInt((int)$rf['hits']) ?></strong></td>
                            <td style="text-align:center;"><?= $e(date('d.m.Y - H:i', max(1, (int)$rf['last_hit']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php else: ?>
    <!-- 1. Karte: Seitenzugriffe (1:1 6-Spalten-Übersicht + Rekord online) -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
            <span><?= Icons::svg('bar-chart', 14) ?> Seitenzugriffe</span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=stats&amp;tab=referrers" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('globe', 12) ?> Referrer-Links (<?= (int)$totalReferrers ?>)</a>
        </h2>

        <div class="mnc-st-kpi6">
            <div class="mnc-st-kpi6-col">
                <div class="mnc-st-klbl">Heute – <?= $e(date('d.m.Y')) ?>:</div>
                <div class="mnc-st-kval"><strong><?= $fmtInt((int)($summary['today_pageviews'] ?? 0)) ?></strong> Seitenzugriffe bei<br><strong><?= $fmtInt((int)($summary['today_visitors'] ?? 0)) ?></strong> Besuchern.</div>
            </div>
            <div class="mnc-st-kpi6-col">
                <div class="mnc-st-klbl">Gestern – <?= $e(date('d.m.Y', strtotime('-1 day'))) ?>:</div>
                <div class="mnc-st-kval"><strong><?= $fmtInt((int)($summary['yesterday_pageviews'] ?? 0)) ?></strong> Seitenzugriffe bei<br><strong><?= $fmtInt((int)($summary['yesterday_visitors'] ?? 0)) ?></strong> Besuchern.</div>
            </div>
            <div class="mnc-st-kpi6-col">
                <div class="mnc-st-klbl">Max:</div>
                <div class="mnc-st-kval"><strong><?= $fmtInt((int)($summary['max_pageviews'] ?? 0)) ?></strong> Seitenzugriffe bei<br><strong><?= $fmtInt((int)($summary['max_visitors'] ?? 0)) ?></strong> Besuchern.</div>
            </div>
            <div class="mnc-st-kpi6-col">
                <div class="mnc-st-klbl">Min:</div>
                <div class="mnc-st-kval"><strong><?= $fmtInt((int)($summary['min_pageviews'] ?? 0)) ?></strong> Seitenzugriffe bei<br><strong><?= $fmtInt((int)($summary['min_visitors'] ?? 0)) ?></strong> Besuchern.</div>
            </div>
            <div class="mnc-st-kpi6-col">
                <div class="mnc-st-klbl">Durchschnitt:</div>
                <div class="mnc-st-kval"><strong><?= $fmtDec((float)($summary['avg_pageviews'] ?? 0)) ?></strong> Seitenzugriffe bei<br><strong><?= $fmtDec((float)($summary['avg_visitors'] ?? 0)) ?></strong> Besuchern.</div>
            </div>
            <div class="mnc-st-kpi6-col">
                <div class="mnc-st-klbl">Gesamt:</div>
                <div class="mnc-st-kval"><strong><?= $fmtInt((int)($summary['total_pageviews'] ?? 0)) ?></strong> Seitenzugriffe bei<br><strong><?= $fmtInt((int)($summary['total_visitors'] ?? 0)) ?></strong> Besuchern.</div>
            </div>
        </div>

        <div class="mnc-st-rec-row">
            <span class="mnc-st-rlbl">Rekord online:</span>
            <span>
                <?php if ($recordOnlineCount > 0 && $recordOnlineAt > 0): ?>
                    Am <strong><?= $e(date('d.m.Y - H:i', $recordOnlineAt)) ?></strong> waren <strong><?= $fmtInt($recordOnlineCount) ?></strong> User gleichzeitig online
                <?php else: ?>
                    Noch kein Online-Rekord erfasst.
                <?php endif; ?>
            </span>
        </div>

        <div class="mnc-st-note-right">Zugriffe auf den Adminbereich nicht gewertet &middot; 100 % DSGVO-konform ohne Tracking-Cookies</div>
    </section>

    <!-- 2. Karte: Wer ist online? (Benutzer & Gäste) -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
            <span><?= Icons::svg('users', 14) ?> Wer ist online? (<?= (int)$online['users_count'] ?> Benutzer, <?= (int)$online['guests_count'] ?> Gäste)</span>
            <span style="font-size:11px;font-weight:400;opacity:.9;">Aktiv in den letzten 15 Minuten (DSGVO-anonymisiert)</span>
        </h2>

        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:210px;">Wer ?</th>
                        <th>Zuletzt besuchte Seite</th>
                        <th style="width:95px;text-align:center;">Zeit</th>
                        <th style="width:165px;text-align:center;">Session / DSGVO</th>
                        <th style="width:140px;text-align:center;">Status / Typ</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($online['users'] === []): ?>
                    <tr><td colspan="5" class="mnc-muted">Aktuell keine angemeldeten Benutzer aktiv.</td></tr>
                <?php else: ?>
                    <?php foreach ($online['users'] as $ou): ?>
                        <tr>
                            <td>
                                <?= $statusColors->renderUsername(
                                    (string)$ou['username'],
                                    (string)($ou['role_slug'] ?? 'member'),
                                    'body',
                                    'index.php?route=user-edit&id=' . (int)$ou['id'],
                                    !empty($ou['is_main_admin'])
                                ) ?>
                            </td>
                            <td><code><?= $e((string)($ou['current_path'] ?? '/index.php')) ?></code></td>
                            <td style="text-align:center;"><?= $e(date('H:i:s', max(1, (int)$ou['last_activity_at']))) ?></td>
                            <td style="text-align:center;" class="mnc-muted">Anonymisiert (DSGVO)</td>
                            <td style="text-align:center;"><span class="mnc-pill mnc-pill-ok"><?= $e(!empty($ou['is_main_admin']) ? 'Hauptadmin' : (string)$ou['role_slug']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mnc-st-subhead">Gäste (<?= (int)$online['guests_count'] ?>)</div>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <tbody>
                <?php if ($online['guests'] === []): ?>
                    <tr><td colspan="5" class="mnc-muted">Aktuell keine Gast-Sessions aktiv.</td></tr>
                <?php else: ?>
                    <?php foreach ($online['guests'] as $og): ?>
                        <tr>
                            <td style="width:210px;"><span class="mnc-st-guest-lbl"><?= !empty($og['is_bot']) ? 'Suchmaschine / Bot' : 'Gast / Besucher' ?></span></td>
                            <td><code><?= $e((string)$og['current_path']) ?></code></td>
                            <td style="width:95px;text-align:center;"><?= $e(date('H:i:s', max(1, (int)$og['updated_at']))) ?></td>
                            <td style="width:165px;text-align:center;" class="mnc-muted">Session #<?= $e((string)$og['session_short']) ?></td>
                            <td style="width:140px;text-align:center;"><span class="mnc-pill"><?= !empty($og['is_bot']) ? 'Bot' : 'Gast' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- 3. Darunter 2-spaltig: 30-Tage-Tagesverlauf & Top-Inhalte -->
    <div class="mnc-grid-2">
        <section class="mnc-card" style="padding:0;overflow:hidden;">
            <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('bar-chart', 14) ?> Tagesverlauf (letzte 30 Tage)</h2>
            <?php if ($history === []): ?>
                <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine Tagesdaten vorhanden.</p>
            <?php else: ?>
                <div class="mnc-table-wrap">
                    <table class="mnc-table" style="margin:0;border:0;">
                        <thead><tr><th>Datum</th><th style="text-align:right;">Besucher</th><th style="text-align:right;">Seitenaufrufe</th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td><?= $e((string)$h['stat_date']) ?></td>
                                <td style="text-align:right;"><strong><?= $fmtInt((int)$h['visitors']) ?></strong></td>
                                <td style="text-align:right;"><?= $fmtInt((int)$h['pageviews']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="mnc-card" style="padding:0;overflow:hidden;">
            <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('file-text', 14) ?> Top-Inhalte nach Aufrufen</h2>
            <?php if ($topContents === []): ?>
                <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine veröffentlichten Inhalte vorhanden.</p>
            <?php else: ?>
                <div class="mnc-table-wrap">
                    <table class="mnc-table" style="margin:0;border:0;">
                        <thead><tr><th>Typ</th><th>Titel</th><th style="text-align:right;">Aufrufe</th></tr></thead>
                        <tbody>
                        <?php foreach ($topContents as $tc): ?>
                            <tr>
                                <td><span class="mnc-pill"><?= $e($tc['content_type']) ?></span></td>
                                <td><a href="index.php?route=content-edit&amp;id=<?= (int)$tc['id'] ?>"><?= $e($tc['title']) ?></a></td>
                                <td style="text-align:right;"><strong><?= $fmtInt((int)$tc['views_count']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
