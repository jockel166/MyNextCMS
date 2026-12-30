<?php
declare(strict_types=1);

use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $entries */
/** @var int $total */
/** @var int $pendingCount */
/** @var bool $moderateActive */
/** @var array<string, mixed>|null $editEntry */
/** @var string $authorFilter */
/** @var string $ipFilter */
/** @var string $statusFilter */
/** @var string $fromFilter */
/** @var string $toFilter */
/** @var int $perPage */
/** @var int $currentPage */
/** @var int $totalPages */
/** @var string $baseQueryUrl */
/** @var string $paginationHtml */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$editEntry = $editEntry ?? null;
$pendingCount = (int)($pendingCount ?? 0);
$moderateActive = !empty($moderateActive);
$ipFilter = (string)($ipFilter ?? '');
$currentPage = max(1, (int)($currentPage ?? 1));
$totalPages = max(1, (int)($totalPages ?? 1));
$baseQueryUrl = (string)($baseQueryUrl ?? 'index.php?route=guestbook');
$statusLabels = [
    'approved' => ['Aktiv', 'mnc-pill-ok'],
    'pending' => ['Wartend', 'mnc-pill-warn'],
    'hidden' => ['Ausgeblendet', 'mnc-pill'],
];
?>

<?php if ($pendingCount > 0): ?>
    <div class="mnc-gb-pending-bar">
        <strong><?= Icons::svg('alert-triangle', 14) ?> <?= $pendingCount ?> <?= $pendingCount === 1 ? 'Gästebucheintrag wartet' : 'Gästebucheinträge warten' ?> auf Prüfung &amp; Freigabe.</strong>
        <a class="mnc-gb-pending-btn" href="index.php?route=guestbook&amp;status=pending">Offene Einträge anzeigen</a>
    </div>
<?php endif; ?>

<?php if (is_array($editEntry)): ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('edit', 14) ?> Gästebucheintrag #<?= (int)$editEntry['id'] ?> bearbeiten</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=guestbook" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);">← Zurück zur Liste</a>
    </h2>
    <form method="post" action="index.php?route=guestbook" style="margin:0;">
        <input type="hidden" name="gb_action" value="update">
        <input type="hidden" name="id" value="<?= (int)$editEntry['id'] ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Autor &amp; Zeitpunkt</strong><span>Verfasser und Erstellungsdatum des Eintrags.</span></div>
                <div class="mnc-edit-ctrl"><strong><?= $e((string)$editEntry['author_name']) ?></strong> &middot; <span class="mnc-muted"><?= $e(date('d.m.Y - H:i', (int)$editEntry['created_at'])) ?></span></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status</strong><span>Freigabe- und Sichtbarkeitsstatus im Frontend.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="status">
                        <option value="approved" <?= (string)$editEntry['status'] === 'approved' ? 'selected' : '' ?>>Aktiv / Freigegeben</option>
                        <option value="pending" <?= (string)$editEntry['status'] === 'pending' ? 'selected' : '' ?>>Wartend (Prüfung)</option>
                        <option value="hidden" <?= (string)$editEntry['status'] === 'hidden' ? 'selected' : '' ?>>Ausgeblendet</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Eintragstext *</strong><span>Inhalt des Gästebucheintrags (BBCode unterstützt, max. 4000 Zeichen).</span></div>
                <div class="mnc-edit-ctrl"><textarea name="body" rows="6" required maxlength="4000"><?= $e((string)$editEntry['body']) ?></textarea></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Team-Antwort</strong><span>Optionaler Kommentar der Moderation unter dem Eintrag.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="admin_reply" value="<?= $e((string)($editEntry['admin_reply'] ?? '')) ?>" maxlength="1000"></div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Änderungen speichern</button>
            <a class="mnc-btn" href="index.php?route=guestbook">Abbrechen</a>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('book', 14) ?> Gästebuch-Verwaltung – Filter (<?= (int)$total ?> Einträge)</span>
        <span style="display:inline-flex;align-items:center;gap:0.45rem;">
            <span class="mnc-gb-head-pill">Admin-Freigabe: <?= $moderateActive ? 'Aktiv' : 'Aus' ?></span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-section&amp;s=guestbook" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('settings', 12) ?> Einstellungen</a>
        </span>
    </h2>

    <form method="get" action="index.php" style="margin:0;">
        <input type="hidden" name="route" value="guestbook">
        <div class="mnc-gb-filter-grid">
            <div class="mnc-gb-fg">
                <label for="gb-author">Autor / User-ID:</label>
                <input type="text" id="gb-author" name="author" value="<?= $e($authorFilter) ?>" placeholder="Name, Stichwort oder ID">
            </div>
            <div class="mnc-gb-fg">
                <label for="gb-ip">IP-Adresse / Hash:</label>
                <input type="text" id="gb-ip" name="ip" value="<?= $e($ipFilter) ?>" placeholder="IP oder Hash-Präfix">
            </div>
            <div class="mnc-gb-fg">
                <label for="gb-status">Status:</label>
                <select id="gb-status" name="status">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Alle</option>
                    <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Aktiv</option>
                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Wartend (Prüfung)</option>
                    <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Ausgeblendet</option>
                </select>
            </div>
            <div class="mnc-gb-fg">
                <label for="gb-epp">Pro Seite:</label>
                <input type="number" id="gb-epp" name="epp" value="<?= (int)$perPage ?>" min="5" max="100" style="max-width:95px;">
            </div>
            <div class="mnc-gb-fg">
                <label for="gb-from">Von Datum:</label>
                <input type="date" id="gb-from" name="from" value="<?= $e($fromFilter) ?>">
            </div>
            <div class="mnc-gb-fg">
                <label for="gb-to">Bis Datum:</label>
                <input type="date" id="gb-to" name="to" value="<?= $e($toFilter) ?>">
            </div>
            <div class="mnc-gb-factions">
                <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('search', 13) ?> Filtern</button>
                <a class="mnc-btn mnc-btn-primary" href="index.php?route=guestbook">Filter zurücksetzen</a>
            </div>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('message-square', 14) ?> Gästebucheinträge</span>
        <?php if ($totalPages > 1): ?>
            <span class="mnc-gb-head-pager">
                Seiten (<?= $totalPages ?>):
                <?php
                $sep = str_contains($baseQueryUrl, '?') ? '&' : '?';
                $startP = max(1, $currentPage - 4);
                $endP = min($totalPages, $startP + 9);
                for ($p = $startP; $p <= $endP; $p++):
                    if ($p === $currentPage): ?>
                        <span class="is-cur">(<?= $p ?>)</span>
                    <?php else: ?>
                        <a href="<?= $e($baseQueryUrl . $sep . 'page=' . $p) ?>"><?= $p ?></a>
                    <?php endif;
                endfor;
                if ($currentPage < $totalPages): ?>
                    <a href="<?= $e($baseQueryUrl . $sep . 'page=' . ($currentPage + 1)) ?>">weiter &gt;</a>
                <?php endif; ?>
            </span>
        <?php endif; ?>
    </h2>

    <?php if ($entries === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.85rem 0.95rem;">Keine passenden Gästebucheinträge gefunden.</p>
    <?php else: ?>
        <form method="post" action="index.php?route=guestbook" id="mnc-gb-bulk-form" style="margin:0;">
            <input type="hidden" name="gb_action" value="bulk">
            <div class="mnc-table-wrap">
                <table class="mnc-table mnc-gb-table" style="margin:0;border:0;">
                    <thead>
                        <tr>
                            <th style="width:34px;text-align:center;"><input type="checkbox" id="mnc-gb-check-all" title="Alle markieren"></th>
                            <th style="width:205px;">Autor / Metadaten</th>
                            <th>Beitrag</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <?php
                        $eid = (int)$entry['id'];
                        $st = (string)$entry['status'];
                        [$stLabel, $stClass] = $statusLabels[$st] ?? [$st, 'mnc-pill'];
                        $ipHash = (string)($entry['ip_hash'] ?? '');
                        $hasReply = trim((string)($entry['admin_reply'] ?? '')) !== '';
                        ?>
                        <tr>
                            <td style="text-align:center;"><input type="checkbox" name="gb_ids[]" value="<?= $eid ?>" class="mnc-gb-cb"></td>
                            <td class="mnc-gb-meta">
                                <div style="margin-bottom:0.15rem;">
                                    <strong>#<?= $eid ?></strong>
                                    <span class="mnc-pill <?= $e($stClass) ?>" style="margin-left:0.25rem;"><?= $e($stLabel) ?></span>
                                </div>
                                <div>
                                    <?= $statusColors->renderUsername(
                                        (string)($entry['user_username'] ?: $entry['author_name']),
                                        (string)($entry['user_role_slug'] ?: 'guest'),
                                        'body',
                                        null,
                                        !empty($entry['user_is_main_admin'])
                                    ) ?>
                                </div>
                                <div><?= $e(date('d.m.Y - H:i', (int)$entry['created_at'])) ?></div>
                                <?php if ($ipHash !== ''): ?>
                                    <div class="mnc-muted" style="font-size:10.5px;">IP-Hash: <?= $e(substr($ipHash, 0, 12)) ?></div>
                                <?php endif; ?>
                                <div>Team-Antwort: <?= $hasReply ? 'Ja' : 'Nein' ?></div>
                                <div style="margin-top:0.45rem;display:flex;gap:0.28rem;flex-wrap:wrap;">
                                    <a class="mnc-btn mnc-btn-sm" href="index.php?route=guestbook&amp;edit=<?= $eid ?>"><?= Icons::svg('edit', 12) ?> Bearbeiten</a>
                                    <?php if ($st !== 'approved'): ?>
                                        <button type="submit" form="mnc-gb-act-approve-<?= $eid ?>" class="mnc-btn mnc-btn-primary mnc-btn-sm" title="Freigeben"><?= Icons::svg('check', 12) ?></button>
                                    <?php else: ?>
                                        <button type="submit" form="mnc-gb-act-hide-<?= $eid ?>" class="mnc-btn mnc-btn-sm" title="Ausblenden"><?= Icons::svg('eye', 12) ?></button>
                                    <?php endif; ?>
                                    <button type="submit" form="mnc-gb-act-del-<?= $eid ?>" class="mnc-btn mnc-btn-danger mnc-btn-sm" title="Löschen" onclick="return confirm('Eintrag #<?= $eid ?> löschen?');"><?= Icons::svg('trash', 12) ?></button>
                                </div>
                            </td>
                            <td class="mnc-gb-body">
                                <div class="mnc-gb-entry-text"><?= Bbcode::toHtml((string)$entry['body']) ?></div>
                                <?php if ($hasReply): ?>
                                    <div class="mnc-gb-reply-box">
                                        <strong>Team-Antwort:</strong> <?= $e((string)$entry['admin_reply']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mnc-edit-footbar" style="justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
                <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                    <span style="color:#fff;font-size:12px;font-weight:700;">Markierte:</span>
                    <button type="submit" name="bulk_op" value="approve" class="mnc-btn mnc-btn-primary mnc-btn-sm"><?= Icons::svg('check', 12) ?> Aktivieren</button>
                    <button type="submit" name="bulk_op" value="hide" class="mnc-btn mnc-btn-sm"><?= Icons::svg('eye', 12) ?> Ausblenden</button>
                    <button type="submit" name="bulk_op" value="delete" class="mnc-btn mnc-btn-danger mnc-btn-sm" onclick="return confirm('Alle markierten Gästebucheinträge dauerhaft löschen?');"><?= Icons::svg('trash', 12) ?> Löschen</button>
                </div>
                <?php if ($paginationHtml !== ''): ?>
                    <div><?= $paginationHtml ?></div>
                <?php endif; ?>
            </div>
        </form>

        <?php foreach ($entries as $entry): ?>
            <?php $eid = (int)$entry['id']; ?>
            <form id="mnc-gb-act-approve-<?= $eid ?>" method="post" action="index.php?route=guestbook" style="display:none;"><input type="hidden" name="gb_action" value="approve"><input type="hidden" name="id" value="<?= $eid ?>"></form>
            <form id="mnc-gb-act-hide-<?= $eid ?>" method="post" action="index.php?route=guestbook" style="display:none;"><input type="hidden" name="gb_action" value="hide"><input type="hidden" name="id" value="<?= $eid ?>"></form>
            <form id="mnc-gb-act-del-<?= $eid ?>" method="post" action="index.php?route=guestbook" style="display:none;"><input type="hidden" name="gb_action" value="delete"><input type="hidden" name="id" value="<?= $eid ?>"></form>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script>
(function () {
    var all = document.getElementById('mnc-gb-check-all');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('.mnc-gb-cb').forEach(function (cb) { cb.checked = all.checked; });
        });
    }
})();
</script>
