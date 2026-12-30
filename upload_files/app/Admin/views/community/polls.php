<?php
declare(strict_types=1);

/** @var string $mode */
/** @var list<array<string, mixed>> $polls */
/** @var int $totalCount */
/** @var int $page */
/** @var int $totalPages */
/** @var string $statusFilter */
/** @var array<string, mixed>|null $editPoll */
/** @var array<string, mixed>|null $resultPoll */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */

$mode = $mode ?? 'list';
$statusFilter = $statusFilter ?? 'all';
$page = max(1, (int)($page ?? 1));
$totalPages = max(1, (int)($totalPages ?? 1));
$editPoll = $editPoll ?? null;
$resultPoll = $resultPoll ?? null;

$roleLabels = [];
foreach ($roles as $r) {
    $roleLabels[(string)$r['slug']] = (string)$r['label'];
}

$renderFlag = static function (string $state): string {
    if ($state === 'active') {
        return '<svg width="14" height="14" viewBox="0 0 24 24" fill="#22c55e" stroke="#15803d" stroke-width="2" aria-label="Aktiv"><title>Aktiv</title><path d="M4 21V4h13l-2.5 4.5L17 13H4"/></svg>';
    }
    if ($state === 'paused') {
        return '<svg width="14" height="14" viewBox="0 0 24 24" fill="#facc15" stroke="#a16207" stroke-width="2" aria-label="Inaktiv / geplant"><title>Inaktiv / geplant</title><path d="M4 21V4h13l-2.5 4.5L17 13H4"/></svg>';
    }
    return '<svg width="14" height="14" viewBox="0 0 24 24" fill="#ef4444" stroke="#b91c1c" stroke-width="2" aria-label="Beendet / abgelaufen"><title>Beendet / abgelaufen</title><path d="M4 21V4h13l-2.5 4.5L17 13H4"/></svg>';
};

$renderPager = static function (int $curPage, int $maxPages, string $filter) use ($e): string {
    $parts = [];
    for ($i = 1; $i <= $maxPages; $i++) {
        if ($i === $curPage) {
            $parts[] = '<strong>(' . $i . ')</strong>';
        } else {
            $q = 'index.php?route=polls&amp;page=' . $i . ($filter !== 'all' ? '&amp;filter=' . urlencode($filter) : '');
            $parts[] = '<a href="' . $q . '">' . $i . '</a>';
        }
    }
    return 'Seiten (' . $maxPages . '): ' . implode(' ', $parts);
};
?>

<?php if ($mode === 'result' && is_array($resultPoll)): ?>
    <?php
    $rid = (int)$resultPoll['id'];
    $tot = max(0, (int)($resultPoll['total_votes'] ?? 0));
    $rMinRole = (string)($resultPoll['min_role'] ?? 'guest');
    $rRoleLabel = $roleLabels[$rMinRole] ?? $rMinRole;
    $rEndsAt = (int)($resultPoll['ends_at'] ?? 0);
    $rExpired = $rEndsAt > 0 && $rEndsAt < time();
    $rStatusText = $rExpired ? 'Abgelaufen' : (!empty($resultPoll['is_active']) ? 'Aktiv' : 'Inaktiv');
    ?>
    <section class="mnc-poll-card">
        <div class="mnc-poll-head">
            <span>Ergebnis: <?= $e((string)$resultPoll['question']) ?></span>
            <span class="mnc-poll-pager"><strong><?= $tot ?> Stimmen</strong> gesamt</span>
        </div>
        <div style="padding:0.85rem 1rem;">
            <?php if (!empty($resultPoll['description'])): ?>
                <p style="margin:0 0 0.55rem;"><?= nl2br($e((string)$resultPoll['description'])) ?></p>
            <?php endif; ?>
            <p class="mnc-muted" style="margin:0 0 0.75rem;">
                Status: <strong><?= $e($rStatusText) ?></strong>
                &middot; Teilnahme ab: <strong><?= $e($rRoleLabel) ?></strong>
                &middot; Erstellt: <?= $e(date('d.m.Y - H:i', max(1, (int)($resultPoll['created_at'] ?? 0)))) ?>
                <?php if ($rEndsAt > 0): ?>
                    &middot; Gültig bis: <?= $e(date('d.m.Y - H:i', $rEndsAt)) ?>
                <?php endif; ?>
            </p>
            <div style="max-width:660px;">
                <?php foreach (($resultPoll['options'] ?? []) as $opt): ?>
                    <?php
                    $v = (int)($opt['votes_count'] ?? 0);
                    $pct = $tot > 0 ? round(($v / $tot) * 100, 1) : 0.0;
                    ?>
                    <div style="margin-bottom:0.55rem;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:0.2rem;gap:0.5rem;">
                            <strong><?= $e((string)$opt['label']) ?></strong>
                            <span><?= $v ?> <?= $v === 1 ? 'Stimme' : 'Stimmen' ?> (<?= $e(number_format($pct, 1, ',', '.')) ?> %)</span>
                        </div>
                        <div style="height:10px;border-radius:3px;background:var(--mnc-acp-accent-soft, #e2eee5);overflow:hidden;">
                            <div style="height:100%;width:<?= $pct ?>%;background:var(--mnc-acp-accent, #2b8a3e);"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="mnc-poll-foot">
            <div style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
                <a href="index.php?route=polls&amp;edit=<?= $rid ?>" class="mnc-btn mnc-btn-primary mnc-btn-sm">Bearbeiten</a>
                <form method="post" action="index.php?route=polls" class="mnc-nav-inline-form" onsubmit="return confirm('Alle Stimmen dieser Abstimmung zurücksetzen?');">
                    <input type="hidden" name="poll_action" value="reset_votes">
                    <input type="hidden" name="return_to" value="result">
                    <input type="hidden" name="id" value="<?= $rid ?>">
                    <button type="submit" class="mnc-btn mnc-btn-sm">Stimmen zurücksetzen</button>
                </form>
            </div>
            <a href="index.php?route=polls" class="mnc-poll-new-link">&laquo; Zurück zur Übersicht</a>
        </div>
    </section>

<?php elseif ($mode === 'form'): ?>
    <?php
    $isEdit = is_array($editPoll);
    $editId = $isEdit ? (int)$editPoll['id'] : 0;
    $optLines = '';
    if ($isEdit && is_array($editPoll['options'] ?? null)) {
        $optLines = implode("\n", array_map(static fn(array $o): string => (string)($o['label'] ?? ''), $editPoll['options']));
    }
    $startsTs = $isEdit ? (int)($editPoll['starts_at'] ?? 0) : 0;
    $endsTs = $isEdit ? (int)($editPoll['ends_at'] ?? 0) : 0;
    $startsDateVal = $startsTs > 0 ? date('Y-m-d', $startsTs) : '';
    $startsTimeVal = $startsTs > 0 ? date('H:i', $startsTs) : '';
    $endsDateVal = $endsTs > 0 ? date('Y-m-d', $endsTs) : '';
    $endsTimeVal = $endsTs > 0 ? date('H:i', $endsTs) : '';
    $curActive = !$isEdit || !empty($editPoll['is_active']);
    $curAllowComments = !$isEdit || !isset($editPoll['allow_comments']) || !empty($editPoll['allow_comments']);
    $curRole = $isEdit ? (string)($editPoll['min_role'] ?? 'guest') : 'guest';
    ?>
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEdit ? 'Abstimmung bearbeiten (#' . $editId . ')' : 'Abstimmung erstellen' ?></h2>
        <form method="post" action="index.php?route=polls" style="margin:0;">
            <input type="hidden" name="poll_action" value="<?= $isEdit ? 'update' : 'create' ?>">
            <input type="hidden" name="allow_comments_present" value="1">
            <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>

            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Titel</strong><span>Titel der Abstimmung.</span></div>
                    <div class="mnc-edit-ctrl"><input type="text" name="question" required maxlength="255" value="<?= $isEdit ? $e((string)$editPoll['question']) : '' ?>" style="max-width:460px;"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Beschreibung</strong><span>Beschreibung welchem Zweck die Abstimmung dient. Kann frei bleiben.</span></div>
                    <div class="mnc-edit-ctrl"><textarea name="description" rows="3" style="max-width:460px;"><?= $isEdit ? $e((string)($editPoll['description'] ?? '')) : '' ?></textarea></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Antwortoptionen</strong><span>Eine Antwortoption pro Zeile (mindestens 2).</span></div>
                    <div class="mnc-edit-ctrl"><textarea name="options" rows="4" required placeholder="Option A&#10;Option B&#10;Option C" style="max-width:460px;"><?= $e($optLines) ?></textarea></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Benutzerstatus</strong><span>Benötigter Benutzerstatus um an der Abstimmung teilzunehmen.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="min_role" size="6" class="mnc-role-listbox">
                            <?php foreach ($roles as $r): ?>
                                <?php $rSlug = (string)$r['slug']; ?>
                                <option value="<?= $e($rSlug) ?>" <?= $curRole === $rSlug ? 'selected' : '' ?>><?= $e((string)$r['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Gültigkeitszeitraum</strong><span>Legt den Zeitraum fest, in dem die Abstimmung verfügbar bleibt. Keine Angabe bedeutet unbegrenzt.</span></div>
                    <div class="mnc-edit-ctrl">
                        <div style="display:flex;flex-direction:column;gap:0.38rem;">
                            <div class="mnc-poll-range-row">
                                <label for="mncPollStartsDate">Von:</label>
                                <input id="mncPollStartsDate" type="date" name="starts_date" value="<?= $e($startsDateVal) ?>" aria-label="Gültig ab Datum">
                                <input type="time" name="starts_time" value="<?= $e($startsTimeVal) ?>" aria-label="Gültig ab Uhrzeit">
                            </div>
                            <div class="mnc-poll-range-row">
                                <label for="mncPollEndsDate">Bis:</label>
                                <input id="mncPollEndsDate" type="date" name="ends_date" value="<?= $e($endsDateVal) ?>" aria-label="Gültig bis Datum">
                                <input type="time" name="ends_time" value="<?= $e($endsTimeVal) ?>" aria-label="Gültig bis Uhrzeit">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Beenden</strong><span>Anzahl der Antworten, nach der die Abstimmung automatisch beendet wird (0 für unendlich).</span></div>
                    <div class="mnc-edit-ctrl"><input type="number" name="max_votes" min="0" value="<?= $isEdit ? (int)($editPoll['max_votes'] ?? 0) : 0 ?>" style="max-width:95px;"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Kommentare</strong><span>Legt fest ob Kommentare zu dieser Abstimmung möglich sind.</span></div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox"><input type="checkbox" name="allow_comments" value="1" <?= $curAllowComments ? 'checked' : '' ?>><span>Kommentare erlauben</span></label>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Multiple Antworten</strong><span>Legt fest ob mehrere Antworten ausgewählt werden dürfen.</span></div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox"><input type="checkbox" name="allow_multiple" value="1" <?= ($isEdit && !empty($editPoll['allow_multiple'])) ? 'checked' : '' ?>><span>Mehrfachantworten erlauben</span></label>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ergebnisse verstecken</strong><span>Wenn ausgewählt werden die Antworten erst nach Ablauf angezeigt.</span></div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox"><input type="checkbox" name="hide_results" value="1" <?= ($isEdit && !empty($editPoll['hide_results'])) ? 'checked' : '' ?>><span>Ergebnisse bis Ablauf verstecken</span></label>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Status</strong><span>Bestimmt ob die Abstimmung aktiv ist oder beendet.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="is_active" size="2" class="mnc-role-listbox" style="height:auto;">
                            <option value="1" <?= $curActive ? 'selected' : '' ?>>aktiv</option>
                            <option value="0" <?= !$curActive ? 'selected' : '' ?>>inaktiv</option>
                        </select>
                    </div>
                </div>
                <?php if ($isEdit): ?>
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label">
                            <strong>Löschen</strong>
                            <span>Das Löschen kann nicht rückgängig gemacht werden!</span>
                        </div>
                        <div class="mnc-edit-ctrl">
                            <label class="mnc-checkbox" style="color:#991b1b;font-weight:600;">
                                <input type="checkbox" name="delete_confirm" value="1">
                                <span>Diese Abstimmung beim Speichern dauerhaft löschen</span>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                <a class="mnc-btn" href="index.php?route=polls">Abbrechen</a>
            </div>
        </form>
    </section>

<?php else: ?>
    <!-- 1:1 Abstimmung Übersicht -->
    <section class="mnc-poll-card">
        <div class="mnc-poll-head">
            <span>Abstimmungen</span>
            <span class="mnc-poll-pager"><?= $renderPager($page, $totalPages, $statusFilter) ?></span>
        </div>
        <div class="mnc-table-wrap">
            <table class="mnc-poll-table">
                <thead>
                    <tr>
                        <th style="width:74px;">
                            <span class="mnc-poll-flags" title="Nach Status filtern">
                                <a href="index.php?route=polls<?= $statusFilter === 'active' ? '' : '&amp;filter=active' ?>" class="mnc-poll-flag-btn<?= $statusFilter === 'active' ? ' is-active' : '' ?>" title="Nur aktive Abstimmungen<?= $statusFilter === 'active' ? ' (Filter aufheben)' : '' ?>">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="#22c55e" stroke="#15803d" stroke-width="2"><path d="M4 21V4h13l-2.5 4.5L17 13H4"/></svg>
                                </a>
                                <a href="index.php?route=polls<?= $statusFilter === 'paused' ? '' : '&amp;filter=paused' ?>" class="mnc-poll-flag-btn<?= $statusFilter === 'paused' ? ' is-active' : '' ?>" title="Inaktive / geplante Abstimmungen<?= $statusFilter === 'paused' ? ' (Filter aufheben)' : '' ?>">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="#facc15" stroke="#a16207" stroke-width="2"><path d="M4 21V4h13l-2.5 4.5L17 13H4"/></svg>
                                </a>
                                <a href="index.php?route=polls<?= $statusFilter === 'closed' ? '' : '&amp;filter=closed' ?>" class="mnc-poll-flag-btn<?= $statusFilter === 'closed' ? ' is-active' : '' ?>" title="Beendete / abgelaufene Abstimmungen<?= $statusFilter === 'closed' ? ' (Filter aufheben)' : '' ?>">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="#ef4444" stroke="#b91c1c" stroke-width="2"><path d="M4 21V4h13l-2.5 4.5L17 13H4"/></svg>
                                </a>
                            </span>
                        </th>
                        <th>Titel</th>
                        <th style="width:85px;text-align:center;">Stimmen</th>
                        <th style="width:115px;text-align:center;">Status</th>
                        <th style="width:142px;text-align:center;">Datum</th>
                        <th style="width:195px;text-align:right;">Optionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($polls === []): ?>
                        <tr>
                            <td colspan="6" class="mnc-muted" style="text-align:center;padding:1rem;">
                                <?php if ($statusFilter !== 'all'): ?>
                                    Keine Abstimmungen für diesen Statusfilter gefunden. <a href="index.php?route=polls">Alle anzeigen</a>
                                <?php else: ?>
                                    Noch keine Abstimmungen vorhanden.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($polls as $p): ?>
                            <?php
                            $pid = (int)$p['id'];
                            $state = (string)($p['_state'] ?? 'active');
                            $minRoleSlug = (string)($p['min_role'] ?? 'guest');
                            $minRoleLabel = $roleLabels[$minRoleSlug] ?? $minRoleSlug;
                            $isActiveFlag = !empty($p['is_active']);
                            ?>
                            <tr>
                                <td><?= $renderFlag($state) ?></td>
                                <td>
                                    <a href="index.php?route=polls&amp;edit=<?= $pid ?>" style="color:var(--mnc-acp-text, #1f2937);text-decoration:none;<?= $state === 'active' ? 'font-weight:700;' : '' ?>">
                                        <?= $e((string)$p['question']) ?>
                                    </a>
                                    <?php if (!empty($p['_expired'])): ?>
                                        <span class="mnc-poll-expired">Gültigkeitszeitraum abgelaufen</span>
                                    <?php elseif (!empty($p['_limit_reached'])): ?>
                                        <span class="mnc-poll-expired">Stimmenlimit erreicht</span>
                                    <?php elseif (!empty($p['_scheduled'])): ?>
                                        <span class="mnc-poll-scheduled">Noch nicht gestartet</span>
                                    <?php elseif (!$isActiveFlag): ?>
                                        <span class="mnc-poll-scheduled">Inaktiv / beendet</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:center;"><?= (int)$p['total_votes'] ?></td>
                                <td style="text-align:center;"><?= $e($minRoleLabel) ?></td>
                                <td style="text-align:center;"><?= $e(date('d.m.Y - H:i', max(1, (int)($p['created_at'] ?? 0)))) ?></td>
                                <td style="text-align:right;">
                                    <form method="post" action="index.php?route=polls" class="mnc-poll-opt-form" onsubmit="var s=this.querySelector('select');if(s&&s.value==='delete'){return confirm('Diese Abstimmung dauerhaft löschen?');}if(s&&s.value==='reset_votes'){return confirm('Alle Stimmen dieser Abstimmung zurücksetzen?');}return true;">
                                        <input type="hidden" name="poll_action" value="row_option">
                                        <input type="hidden" name="id" value="<?= $pid ?>">
                                        <select name="row_op" aria-label="Option für Abstimmung #<?= $pid ?>">
                                            <option value="result">Ergebnis</option>
                                            <option value="edit">Bearbeiten</option>
                                            <option value="toggle"><?= $isActiveFlag ? 'Beenden' : 'Aktivieren' ?></option>
                                            <option value="reset_votes">Stimmen zurücksetzen</option>
                                            <option value="delete">Löschen</option>
                                        </select>
                                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Los</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="mnc-poll-foot">
            <span><?= $renderPager($page, $totalPages, $statusFilter) ?></span>
            <a href="index.php?route=polls&amp;tab=new" class="mnc-poll-new-link">Neue Abstimmung erstellen</a>
        </div>
    </section>
<?php endif; ?>
