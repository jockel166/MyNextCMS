<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var string $modeLabel */
/** @var int $days */
/** @var bool $hasExplicitDays */
/** @var string $dateFilter */
/** @var string $searchQ */
/** @var string $roleFilter */
/** @var string $sort */
/** @var string $dir */
/** @var string $mailSender */
/** @var string $mailSubject */
/** @var string $mailBody */
/** @var array<string, array<string, mixed>> $rolesMap */
/** @var list<array<string, mixed>> $candidates */
/** @var int $total */
/** @var int $page */
/** @var int $totalPages */
/** @var list<array{table: string, column: string, label: string, exists: bool}> $orphanPresets */
/** @var array{ok: bool, table: string, column: string, count: int, purged: int, error: string}|null $orphanResult */
/** @var string $customTableInput */
/** @var string $customFieldInput */
/** @var string $dbPrefix */
/** @var int $selfId */
/** @var int $onlineTimeoutSec */
/** @var callable $e */

$now = time();
$filterBase = 'index.php?route=users-cleanup&mode=' . rawurlencode($mode);
if ($hasExplicitDays) {
    $filterBase .= '&days=' . $days;
}
if ($dateFilter !== '') {
    $filterBase .= '&date=' . rawurlencode($dateFilter);
}
if ($searchQ !== '') {
    $filterBase .= '&q=' . rawurlencode($searchQ);
}
if ($roleFilter !== '') {
    $filterBase .= '&role_filter=' . rawurlencode($roleFilter);
}
$pageBase = $filterBase;
if ($sort !== 'id') {
    $pageBase .= '&sort=' . rawurlencode($sort);
}
if ($dir === 'desc') {
    $pageBase .= '&dir=desc';
}
$sortUrl = static function (string $col, string $direction) use ($filterBase): string {
    return $filterBase . '&sort=' . rawurlencode($col) . '&dir=' . $direction;
};
?>

<?php if ($mode === 'mail_config'): ?>
<!-- 1:1 Info-Mail Konfiguration (bei Klick auf „Mail Konfiguration starten.“) -->
<section class="mnc-card" style="padding:0;overflow:hidden;margin-bottom:0.9rem;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('mail', 14) ?> Info-Mail Konfiguration</h2>
    <form method="post" action="index.php?route=users-cleanup&mode=mail_config" style="margin:0;">
        <input type="hidden" name="cleanup_action" value="save_mail_config">
        <input type="hidden" name="mode" value="mail_config">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Absendername</strong>
                    <span>Absendername der E-Mail</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <input type="text" name="mail_sender" value="<?= $e($mailSender) ?>" maxlength="120" required style="width:100%;">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Titel</strong>
                    <span>Betreff der E-Mail</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <input type="text" name="mail_subject" value="<?= $e($mailSubject) ?>" maxlength="200" required style="width:100%;">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Nachricht</strong>
                    <span>Text der E-Mail.<br><br>Folgende Platzhalter werden akzeptiert:<br><strong>{USERNAME}</strong> =&gt; Username</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="mail_body" rows="8" required style="width:100%;"><?= $e($mailBody) ?></textarea>
                </div>
            </div>
        </div>
        <div class="mnc-edit-footbar mnc-edit-footbar-center mnc-uc-mailfoot">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a href="index.php?route=users-cleanup&mode=all" class="mnc-btn mnc-btn-primary mnc-uc-cancel-btn">abbrechen</a>
        </div>
    </form>
</section>
<?php else: ?>
<!-- Backup-Warnhinweis -->
<div class="mnc-uc-warn">
    Bitte legen Sie vor dem Prüfen oder Bereinigen der Tabellen ein <a href="index.php?route=backup">Datenbank-Backup</a> an.<br>
    Für eventuelle Schäden durch gelöschte Benutzerdaten übernehmen wir keine Haftung. Der Hauptadministrator und Ihr eigenes Konto sind dauerhaft geschützt.
</div>

<!-- 3x3 Schnellauswahl-Kacheln mit farbigen Duotone-Icons -->
<div class="mnc-uc-tile-grid">
    <a href="index.php?route=users-cleanup&mode=all" class="mnc-uc-tile<?= $mode === 'all' ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('users', 26) ?></span>
        <span class="mnc-uc-tile-txt">Alle User anzeigen.</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=never_login" class="mnc-uc-tile<?= $mode === 'never_login' ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('edit', 26) ?></span>
        <span class="mnc-uc-tile-txt">Registrierte User anzeigen, die sich noch nie eingeloggt haben.</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=pending" class="mnc-uc-tile<?= $mode === 'pending' ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('x', 26) ?></span>
        <span class="mnc-uc-tile-txt">Nicht aktivierte User anzeigen.</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=banned" class="mnc-uc-tile<?= $mode === 'banned' ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('alert-triangle', 26) ?></span>
        <span class="mnc-uc-tile-txt">Gesperrte / zum Löschen markierte User anzeigen.</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=mail_config" class="mnc-uc-tile">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('mail', 26) ?></span>
        <span class="mnc-uc-tile-txt">Mail Konfiguration starten.</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=inactive&days=90" class="mnc-uc-tile<?= ($mode === 'inactive' && $days === 90) ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('clock', 26) ?></span>
        <span class="mnc-uc-tile-txt">User anzeigen, die schon seit 90 Tagen nicht mehr aktiv waren.</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=email_list" class="mnc-uc-tile<?= $mode === 'email_list' ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('trash', 26) ?></span>
        <span class="mnc-uc-tile-txt">Löschen Sie User anhand einer E-Mail Liste.</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=zero_posts" class="mnc-uc-tile<?= $mode === 'zero_posts' ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('message-square', 26) ?></span>
        <span class="mnc-uc-tile-txt">Nullposter anzeigen (Benutzer mit 0 Forenbeiträgen).</span>
    </a>
    <a href="index.php?route=users-cleanup&mode=inactive&days=365" class="mnc-uc-tile<?= ($mode === 'inactive' && $days === 365) ? ' is-active' : '' ?>">
        <span class="mnc-uc-tile-ico"><?= Icons::svg('lock', 26) ?></span>
        <span class="mnc-uc-tile-txt">User anzeigen, die schon seit 365 Tagen nicht mehr aktiv waren.</span>
    </a>
</div>

<?php if ($mode === 'email_list'): ?>
<!-- E-Mail-Listen-Massenlöschung -->
<section class="mnc-card" style="padding:0;overflow:hidden;margin-bottom:0.85rem;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('trash', 14) ?> User anhand einer E-Mail Liste löschen</h2>
    <form method="post" action="index.php?route=users-cleanup&mode=email_list" style="margin:0;padding:0.85rem 0.95rem;">
        <input type="hidden" name="cleanup_action" value="delete_by_emails">
        <input type="hidden" name="mode" value="email_list">
        <p style="margin:0 0 0.5rem;font-size:12px;">Geben Sie eine oder mehrere E-Mail-Adressen ein (je eine pro Zeile oder durch Komma/Semikolon getrennt). Passende Konten werden dauerhaft entfernt (Hauptadmin &amp; eigenes Konto sind geschützt).</p>
        <textarea name="email_list" rows="5" placeholder="user1@example.org&#10;user2@example.org" style="width:100%;font-family:ui-monospace,Consolas,monospace;font-size:12px;"></textarea>
        <div style="margin-top:0.6rem;display:flex;gap:0.5rem;align-items:center;">
            <button type="submit" class="mnc-btn mnc-btn-danger" onclick="return confirm('Alle passenden Konten aus dieser E-Mail-Liste wirklich dauerhaft löschen?');"><?= Icons::svg('trash', 14) ?> Passende Konten dauerhaft löschen</button>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=users-cleanup&mode=all">Abbrechen</a>
        </div>
    </form>
</section>
<?php endif; ?>

<!-- 2x2 Filter-Leiste -->
<div class="mnc-uc-filter-grid">
    <form method="get" action="index.php" class="mnc-uc-filter-item" style="margin:0;">
        <input type="hidden" name="route" value="users-cleanup">
        <input type="hidden" name="mode" value="last_active_before">
        <label for="mnc-uc-last-active">Letzte Aktivität</label>
        <div class="mnc-uc-filter-row">
            <input id="mnc-uc-last-active" type="date" name="date" value="<?= $mode === 'last_active_before' ? $e($dateFilter) : '' ?>" required>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Zeigen</button>
        </div>
        <div class="mnc-uc-filter-hint">Alle User anzeigen, die vor diesem Datum zuletzt aktiv waren.</div>
    </form>

    <form method="get" action="index.php" class="mnc-uc-filter-item" style="margin:0;">
        <input type="hidden" name="route" value="users-cleanup">
        <input type="hidden" name="mode" value="reg_before">
        <label for="mnc-uc-reg-before">Vor dem Datum registriert</label>
        <div class="mnc-uc-filter-row">
            <input id="mnc-uc-reg-before" type="date" name="date" value="<?= $mode === 'reg_before' ? $e($dateFilter) : '' ?>" required>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Zeigen</button>
        </div>
        <div class="mnc-uc-filter-hint">Alle User anzeigen, die sich vor diesem Datum registriert haben.</div>
    </form>

    <form method="get" action="index.php" class="mnc-uc-filter-item" style="margin:0;">
        <input type="hidden" name="route" value="users-cleanup">
        <input type="hidden" name="mode" value="search">
        <label for="mnc-uc-search">Benutzer Suche:</label>
        <div class="mnc-uc-filter-row">
            <input id="mnc-uc-search" type="text" name="q" value="<?= $mode === 'search' ? $e($searchQ) : '' ?>" placeholder="User-ID, E-Mail oder Nickname">
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Suchen…</button>
        </div>
        <div class="mnc-uc-filter-hint">User anhand einer ID, E-Mail oder eines Nicknames suchen.</div>
    </form>

    <form method="get" action="index.php" class="mnc-uc-filter-item" style="margin:0;">
        <input type="hidden" name="route" value="users-cleanup">
        <input type="hidden" name="mode" value="role">
        <label for="mnc-uc-role">Nach Status anzeigen:</label>
        <div class="mnc-uc-filter-row">
            <select id="mnc-uc-role" name="role_filter">
                <?php foreach ($rolesMap as $slug => $rInfo): ?>
                    <?php if ($slug === 'guest') { continue; } ?>
                    <option value="<?= $e($slug) ?>"<?= $roleFilter === $slug ? ' selected' : '' ?>><?= $e((string)$rInfo['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Zeigen</button>
        </div>
        <div class="mnc-uc-filter-hint">User anzeigen, deren Status identisch mit der Auswahl ist.</div>
    </form>
</div>

<!-- Userabgleich / Verwaiste Tabellen-IDs prüfen -->
<div class="mnc-uc-orphan-box">
    <div class="mnc-uc-orphan-note">
        Durch den Userabgleich werden die User-IDs mit denen in der ausgewählten Tabelle verglichen.<br>
        Sollten noch User-IDs in einer Tabelle enthalten sein, die es nicht mehr gibt, können diese direkt bereinigt werden.
    </div>

    <?php if ($orphanResult !== null): ?>
        <?php if (!$orphanResult['ok']): ?>
            <div class="mnc-alert mnc-alert-danger" style="margin-bottom:0.75rem;"><?= Icons::svg('alert-triangle', 14) ?> <?= $e($orphanResult['error']) ?></div>
        <?php elseif ($orphanResult['count'] === 0): ?>
            <div class="mnc-alert mnc-alert-success" style="margin-bottom:0.75rem;">
                <?= Icons::svg('check-circle', 14) ?> Tabelle <code><?= $e($dbPrefix . $orphanResult['table']) ?>.<?= $e($orphanResult['column']) ?></code> ist sauber &ndash; <strong>0 verwaiste User-IDs</strong> gefunden.
            </div>
        <?php else: ?>
            <div class="mnc-alert mnc-alert-warning" style="margin-bottom:0.75rem;display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
                <span><?= Icons::svg('alert-triangle', 14) ?> In <code><?= $e($dbPrefix . $orphanResult['table']) ?>.<?= $e($orphanResult['column']) ?></code> wurden <strong><?= (int)$orphanResult['count'] ?> verwaiste Einträge</strong> ohne zugehörigen Benutzer gefunden.</span>
                <form method="post" action="<?= $e($pageBase) ?>" style="margin:0;">
                    <input type="hidden" name="cleanup_action" value="purge_orphan">
                    <input type="hidden" name="orphan_table" value="<?= $e($orphanResult['table']) ?>">
                    <input type="hidden" name="orphan_column" value="<?= $e($orphanResult['column']) ?>">
                    <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm" onclick="return confirm('Alle <?= (int)$orphanResult['count'] ?> verwaisten Einträge aus dieser Tabelle dauerhaft entfernen?');"><?= Icons::svg('trash', 13) ?> <?= (int)$orphanResult['count'] ?> verwaiste Einträge jetzt bereinigen</button>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="mnc-uc-orphan-grid">
        <div>
            <?php foreach ($orphanPresets as $preset): ?>
                <form method="post" action="<?= $e($pageBase) ?>" class="mnc-uc-tbl-row" style="margin:0 0 0.35rem;">
                    <input type="hidden" name="cleanup_action" value="check_orphan">
                    <input type="hidden" name="orphan_table" value="<?= $e($preset['table']) ?>">
                    <input type="hidden" name="orphan_column" value="<?= $e($preset['column']) ?>">
                    <span class="mnc-uc-tbl-state" title="<?= $preset['exists'] ? 'Tabelle vorhanden' : 'Tabelle nicht vorhanden' ?>">
                        <?= $preset['exists'] ? Icons::svg('check', 14) : Icons::svg('x', 14) ?>
                    </span>
                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm"<?= !$preset['exists'] ? ' disabled' : '' ?>>Tabelle Prüfen</button>
                    <strong><?= $e($preset['label']) ?></strong>
                    <span class="mnc-muted">(<?= $e($preset['table']) ?>)</span>
                </form>
            <?php endforeach; ?>
        </div>

        <form method="post" action="<?= $e($pageBase) ?>" class="mnc-uc-custom-box" style="margin:0;">
            <input type="hidden" name="cleanup_action" value="check_orphan">
            <div style="font-weight:700;margin-bottom:0.35rem;color:var(--mnc-acp-th-text, #16301d);"><?= Icons::svg('database', 14) ?> Eigene Tabellen vergleichen</div>
            <input type="text" name="orphan_table" value="<?= $e($customTableInput) ?>" placeholder="Tabellenname (z. B. forum_thanks)" required>
            <input type="text" name="orphan_column" value="<?= $e($customFieldInput !== '' ? $customFieldInput : 'user_id') ?>" placeholder="Tabellenfeld (z. B. user_id)" required>
            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" style="margin-bottom:0.45rem;">Tabelle Prüfen</button>
            <div class="mnc-muted" style="font-size:11px;line-height:1.45;">
                Hier haben Sie die Möglichkeit, eigene Tabellen (z. B. aus AddOns) zu durchsuchen und abzugleichen. Tabellennamen werden ohne das Präfix (<code><?= $e($dbPrefix) ?></code>) angegeben.
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($totalPages > 1): ?>
<div class="mnc-uc-pageline">
    <strong>Seiten (<?= $totalPages ?>):</strong>
    <?php if ($page > 1): ?>
        <a href="<?= $e($pageBase . '&page=' . ($page - 1)) ?>">&lt; zurück</a>
    <?php endif; ?>
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <?php if ($p === $page): ?>
            <strong class="mnc-uc-page-cur">(<?= $p ?>)</strong>
        <?php elseif ($p <= 5 || $p === $totalPages || abs($p - $page) <= 2): ?>
            <a href="<?= $e($pageBase . '&page=' . $p) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?>
        <a href="<?= $e($pageBase . '&page=' . ($page + 1)) ?>">weiter &gt;</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- User Tabelle verwalten -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span><?= Icons::svg('users', 14) ?> User Tabelle verwalten &ndash; <?= $total ?> <?= $total === 1 ? 'Eintrag' : 'Einträge' ?><?= $mode !== 'all' && $mode !== 'mail_config' ? ' (' . $e($modeLabel) . ')' : '' ?></span>
    </h2>

    <?php if ($candidates === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.85rem 1rem;">Keine Benutzerkonten entsprechen dem gewählten Filter.</p>
    <?php else: ?>
        <form method="post" action="<?= $e($pageBase) ?>" style="margin:0;">
            <input type="hidden" name="mode" value="<?= $e($mode) ?>">
            <?php if ($hasExplicitDays): ?><input type="hidden" name="days" value="<?= $days ?>"><?php endif; ?>
            <?php if ($dateFilter !== ''): ?><input type="hidden" name="date" value="<?= $e($dateFilter) ?>"><?php endif; ?>
            <?php if ($searchQ !== ''): ?><input type="hidden" name="q" value="<?= $e($searchQ) ?>"><?php endif; ?>
            <?php if ($roleFilter !== ''): ?><input type="hidden" name="role_filter" value="<?= $e($roleFilter) ?>"><?php endif; ?>
            <input type="hidden" name="sort" value="<?= $e($sort) ?>">
            <input type="hidden" name="dir" value="<?= $e($dir) ?>">

            <div class="mnc-table-wrap">
                <table class="mnc-table" style="margin:0;border:0;">
                    <thead>
                        <tr>
                            <th style="width:62px;">User-ID</th>
                            <th style="width:78px;text-align:center;">Aktiv/Mail</th>
                            <th>Login Name / E-Mail</th>
                            <th class="mnc-uc-sort-th">
                                <a href="<?= $e($sortUrl('nickname', 'desc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'nickname' && $dir === 'desc') ? ' is-on' : '' ?>" title="Absteigend">&#9662;</a>
                                Nickname
                                <a href="<?= $e($sortUrl('nickname', 'asc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'nickname' && $dir === 'asc') ? ' is-on' : '' ?>" title="Aufsteigend">&#9652;</a>
                            </th>
                            <th class="mnc-uc-sort-th">
                                <a href="<?= $e($sortUrl('created_at', 'desc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'created_at' && $dir === 'desc') ? ' is-on' : '' ?>" title="Neueste zuerst">&#9662;</a>
                                Registriert seit
                                <a href="<?= $e($sortUrl('created_at', 'asc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'created_at' && $dir === 'asc') ? ' is-on' : '' ?>" title="Älteste zuerst">&#9652;</a>
                            </th>
                            <th class="mnc-uc-sort-th">
                                <a href="<?= $e($sortUrl('last_login_at', 'desc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'last_login_at' && $dir === 'desc') ? ' is-on' : '' ?>" title="Neueste zuerst">&#9662;</a>
                                Zuletzt eingeloggt
                                <a href="<?= $e($sortUrl('last_login_at', 'asc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'last_login_at' && $dir === 'asc') ? ' is-on' : '' ?>" title="Älteste zuerst">&#9652;</a>
                            </th>
                            <th class="mnc-uc-sort-th">
                                <a href="<?= $e($sortUrl('last_activity_at', 'desc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'last_activity_at' && $dir === 'desc') ? ' is-on' : '' ?>" title="Aktivste zuerst">&#9662;</a>
                                Zuletzt aktiv
                                <a href="<?= $e($sortUrl('last_activity_at', 'asc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'last_activity_at' && $dir === 'asc') ? ' is-on' : '' ?>" title="Inaktivste zuerst">&#9652;</a>
                            </th>
                            <th class="mnc-uc-sort-th">
                                <a href="<?= $e($sortUrl('posts', 'desc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'posts' && $dir === 'desc') ? ' is-on' : '' ?>" title="Meiste zuerst">&#9662;</a>
                                Forenposts
                                <a href="<?= $e($sortUrl('posts', 'asc')) ?>" class="mnc-uc-sort-arrow<?= ($sort === 'posts' && $dir === 'asc') ? ' is-on' : '' ?>" title="Wenigste zuerst">&#9652;</a>
                            </th>
                            <th style="width:38px;text-align:center;">
                                <input type="checkbox" aria-label="Alle wählbaren markieren" onclick="document.querySelectorAll('.mnc-uc-row-cb:not(:disabled)').forEach(function(cb){cb.checked=this.checked;}, this);">
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($candidates as $c): ?>
                        <?php
                            $uid = (int)$c['id'];
                            $st = (int)($c['status'] ?? 1);
                            $rSlug = (string)($c['role_slug'] ?? 'user');
                            $rHex = (string)($rolesMap[$rSlug]['color_hex'] ?? '1d8434');
                            $nick = trim((string)($c['nickname'] ?? '')) !== '' ? (string)$c['nickname'] : (string)$c['username'];
                            $regAt = (int)($c['created_at'] ?? 0);
                            $loginAt = (int)($c['last_login_at'] ?? 0);
                            $actAt = (int)($c['last_activity_at'] ?? 0);
                            $isRecentActive = ($actAt > 0 && ($now - $actAt) <= (30 * 86400));
                            $isProtected = !empty($c['is_protected']);
                            $postsCnt = (int)($c['forum_posts_total'] ?? 0);
                        ?>
                        <tr>
                            <td><?= $uid ?></td>
                            <td style="text-align:center;">
                                <?php if ($st === 1): ?>
                                    <span title="Aktiviert"><?= Icons::svg('check', 15) ?></span>
                                <?php elseif ($st === 0): ?>
                                    <span title="Nicht aktiviert (ausstehend)"><?= Icons::svg('clock', 15) ?></span>
                                <?php else: ?>
                                    <span title="Gesperrt"><?= Icons::svg('x', 15) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= $e((string)$c['email']) ?></div>
                                <?php if ((string)$c['username'] !== $nick): ?>
                                    <div class="mnc-muted" style="font-size:11px;">Login: <?= $e((string)$c['username']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="index.php?route=user-edit&id=<?= $uid ?>" style="color:#<?= $e($rHex) ?>;font-weight:700;"><?= $e($nick) ?></a>
                            </td>
                            <td><?= $regAt > 0 ? $e(date('d.m.y - H:i', $regAt)) : '<span class="mnc-muted">&ndash;</span>' ?></td>
                            <td><?= $loginAt > 0 ? $e(date('d.m.y - H:i', $loginAt)) : '<span class="mnc-muted">nie</span>' ?></td>
                            <td>
                                <?php if ($actAt > 0 && $isRecentActive): ?>
                                    <span class="mnc-uc-act-ok"><?= $e(date('d.m.y - H:i', $actAt)) ?> - aktiv</span>
                                <?php elseif ($actAt > 0): ?>
                                    <span class="mnc-uc-act-bad"><?= $e(date('d.m.y - H:i', $actAt)) ?> - keine Aktivität</span>
                                <?php else: ?>
                                    <span class="mnc-uc-act-bad">nie - keine Aktivität</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="<?= $postsCnt > 0 ? 'mnc-uc-posts-ok' : 'mnc-uc-posts-zero' ?>"><?= $postsCnt ?> Posts</span>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($isProtected): ?>
                                    <input type="checkbox" disabled title="Hauptadmin / eigenes Konto geschützt">
                                <?php else: ?>
                                    <input type="checkbox" class="mnc-uc-row-cb" name="user_ids[]" value="<?= $uid ?>">
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mnc-edit-footbar mnc-edit-footbar-center" style="gap:0.6rem;flex-wrap:wrap;">
                <button type="submit" name="cleanup_action" value="send_info_mail" class="mnc-btn mnc-btn-primary" onclick="return confirm('Die konfigurierte Info-Mail an alle ausgewählten Benutzer senden?');"><?= Icons::svg('mail', 14) ?> Info-Mail an ausgewählte User senden</button>
                <button type="submit" name="cleanup_action" value="delete_selected" class="mnc-btn mnc-btn-danger" onclick="return confirm('Ausgewählte Benutzerkonten wirklich dauerhaft entfernen?');"><?= Icons::svg('trash', 14) ?> Ausgewählte Konten dauerhaft löschen</button>
            </div>
        </form>
    <?php endif; ?>
</section>
