<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var array<int, array{id: int, name: string, description: string, permissions: list<string>, is_system: int}> $groups */
/** @var array<int, int> $memberCounts */
/** @var array<int, list<array<string, mixed>>> $membersByGroup */
/** @var list<array<string, mixed>> $allUsers */
/** @var array{id: int, name: string, description: string, permissions: list<string>, is_system: int}|null $editGroup */
/** @var array<string, string> $permissionCatalog */
/** @var callable $e */

$mode = $mode ?? 'list';
$membersByGroup = $membersByGroup ?? [];
$allUsers = $allUsers ?? [];
$isEdit = $editGroup !== null;
$editId = $isEdit ? (int)$editGroup['id'] : 0;
$selectedPerms = $isEdit ? $editGroup['permissions'] : [];

$sections = [
    [
        'title' => 'Inhaltsverwaltung',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für die Inhaltsverwaltung.',
        'keys' => ['content.manage', 'content.publish', 'content.submit', 'links.manage'],
    ],
    [
        'title' => 'F.A.Q. (Frequently Asked Questions)',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für die F.A.Q. Verwaltung.',
        'keys' => ['faq.manage'],
    ],
    [
        'title' => 'Forenverwaltung',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für die Forenverwaltung.',
        'keys' => ['forum.post', 'forum.moderate', 'forum.manage'],
    ],
    [
        'title' => 'Gästebuch & Kommentare',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für Gästebuch & Kommentare.',
        'keys' => ['guestbook.moderate', 'comments.moderate', 'comments.create'],
    ],
    [
        'title' => 'Abstimmungen',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für die Abstimmungen.',
        'keys' => ['polls.manage'],
    ],
    [
        'title' => 'Navigation',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für die Navigation.',
        'keys' => ['navigation.manage'],
    ],
    [
        'title' => 'Benutzerverwaltung',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für die Benutzerverwaltung.',
        'keys' => ['users.view', 'users.manage', 'groups.manage', 'roles.manage', 'mail.infomailer', 'pm.use', 'members.view', 'profile.edit_own'],
    ],
    [
        'title' => 'Sonstiges & Konfiguration',
        'desc' => 'Vergeben Sie bitte hier, die Rechte für Sonstiges, Designs, Backups & Konfiguration.',
        'keys' => ['config.manage', 'themes.manage', 'backups.manage', 'plugins.manage'],
    ],
];

$assignedKeys = ['acp.access' => true];
foreach ($sections as $sec) {
    foreach ($sec['keys'] as $k) {
        $assignedKeys[$k] = true;
    }
}
$addonPermKeys = [];
foreach ($permissionCatalog as $pKey => $pLbl) {
    if (!isset($assignedKeys[$pKey])) {
        $addonPermKeys[] = $pKey;
    }
}
?>

<?php if ($mode === 'form'): ?>
    <!-- 1:1 Benutzergruppe bearbeiten / erstellen -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg($isEdit ? 'edit' : 'plus', 14) ?> <?= $isEdit ? 'Benutzergruppe bearbeiten' : 'Neue Benutzergruppe erstellen' ?></h2>
        <form method="post" action="index.php?route=groups" style="margin:0;">
            <input type="hidden" name="group_action" value="save_group">
            <input type="hidden" name="group_id" value="<?= $editId ?>">

            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Gruppenname</strong><span>Geben Sie bitte hier den Gruppennamen an.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="name" value="<?= $e($editGroup['name'] ?? '') ?>" required maxlength="80"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Gruppenbeschreibung</strong><span>Geben Sie bitte hier eine aussagekräftige Gruppenbeschreibung an, um diese besser in der Übersicht zu strukturieren.</span></div>
                    <div class="mnc-edit-ctrl"><textarea name="description" rows="3" maxlength="2000"><?= $e($editGroup['description'] ?? '') ?></textarea></div>
                </div>
            </div>

            <div class="mnc-perm-subhead-dark">Zugriffsrechte dieser Gruppe</div>

            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Vollzugriff &amp; ACP</strong><span>Grundlegender Zugang zum Administrationsbereich.</span></div>
                    <div class="mnc-edit-ctrl mnc-perm-stack">
                        <label class="mnc-checkbox">
                            <input type="checkbox" name="permissions[]" value="*" <?= in_array('*', $selectedPerms, true) ? 'checked' : '' ?>>
                            <span><strong>Vollzugriff (*)</strong></span>
                        </label>
                        <?php if (isset($permissionCatalog['acp.access'])): ?>
                            <label class="mnc-checkbox">
                                <input type="checkbox" name="permissions[]" value="acp.access" <?= in_array('acp.access', $selectedPerms, true) ? 'checked' : '' ?>>
                                <span><?= $e($permissionCatalog['acp.access']) ?></span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>

                <?php foreach ($sections as $sec): ?>
                    <?php
                    $presentKeys = array_values(array_filter($sec['keys'], static fn(string $k): bool => isset($permissionCatalog[$k])));
                    if ($presentKeys === []) {
                        continue;
                    }
                    ?>
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label">
                            <strong><?= $e($sec['title']) ?></strong>
                            <span><?= $e($sec['desc']) ?></span>
                        </div>
                        <div class="mnc-edit-ctrl mnc-perm-stack">
                            <?php foreach ($presentKeys as $pk): ?>
                                <label class="mnc-checkbox">
                                    <input type="checkbox" name="permissions[]" value="<?= $e($pk) ?>" <?= in_array($pk, $selectedPerms, true) ? 'checked' : '' ?>>
                                    <span><?= $e($permissionCatalog[$pk]) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($addonPermKeys !== []): ?>
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label">
                            <strong>AddOns / Erweiterungen</strong>
                            <span>Vergeben Sie bitte hier, die Rechte für aktive AddOns &amp; Plugins.</span>
                        </div>
                        <div class="mnc-edit-ctrl mnc-perm-stack">
                            <?php foreach ($addonPermKeys as $pk): ?>
                                <label class="mnc-checkbox">
                                    <input type="checkbox" name="permissions[]" value="<?= $e($pk) ?>" <?= in_array($pk, $selectedPerms, true) ? 'checked' : '' ?>>
                                    <span><?= $e($permissionCatalog[$pk]) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($isEdit && (int)$editGroup['is_system'] === 0): ?>
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label">
                            <strong>Löschen</strong>
                            <span>Das Löschen kann nicht rückgängig gemacht werden!</span>
                        </div>
                        <div class="mnc-edit-ctrl">
                            <label class="mnc-checkbox" style="color:#991b1b;font-weight:600;">
                                <input type="checkbox" name="delete_confirm" value="1">
                                <span>Diese Benutzergruppe beim Speichern dauerhaft löschen</span>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                <a class="mnc-btn" href="index.php?route=groups">Abbrechen</a>
            </div>
        </form>
    </section>

<?php else: ?>
    <!-- 1:1 Benutzergruppen Übersicht -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('shield', 14) ?> Benutzergruppen</h2>
        <div class="mnc-grp-summary"><?= count($groups) ?> Benutzergruppe(n) angelegt</div>
        <div class="mnc-grp-create-bar">
            <a class="mnc-btn mnc-btn-primary" href="index.php?route=groups&amp;tab=new">Neue Benutzergruppe erstellen</a>
        </div>
    </section>

    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('users', 14) ?> Bestehende Benutzergruppen</h2>
        <?php if ($groups === []): ?>
            <p class="mnc-muted" style="margin:0;padding:0.85rem;">Noch keine Benutzergruppen vorhanden.</p>
        <?php else: ?>
            <?php foreach ($groups as $g): ?>
                <?php
                $gid = (int)$g['id'];
                $gMembers = $membersByGroup[$gid] ?? [];
                $assignable = array_values(array_filter($allUsers, static fn(array $u): bool => (int)($u['group_id'] ?? 0) !== $gid));
                ?>
                <div class="mnc-grp-block">
                    <div class="mnc-grp-block-head">
                        <div class="mnc-grp-block-title">
                            <?= $e($g['name']) ?>
                            <?php if ((int)$g['is_system'] === 1): ?>
                                <span class="mnc-pill" style="margin-left:0.35rem;font-weight:400;">System</span>
                            <?php endif; ?>
                        </div>
                        <div class="mnc-grp-block-actions">
                            <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=groups&amp;edit=<?= $gid ?>">Editieren</a>
                            <?php if ((int)$g['is_system'] === 0): ?>
                                <form method="post" action="index.php?route=groups" class="mnc-nav-inline-form" onsubmit="return confirm('Benutzergruppe „<?= $e($g['name']) ?>“ wirklich dauerhaft löschen?');">
                                    <input type="hidden" name="group_action" value="delete_group">
                                    <input type="hidden" name="group_id" value="<?= $gid ?>">
                                    <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Löschen</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mnc-grp-block-body">
                        <div>
                            <div class="mnc-grp-desc-title">Beschreibung:</div>
                            <div class="mnc-grp-desc-text">
                                <?= trim((string)$g['description']) !== '' ? nl2br($e((string)$g['description'])) : '<span class="mnc-muted">&mdash;</span>' ?>
                            </div>

                            <?php if ($assignable !== []): ?>
                                <form method="post" action="index.php?route=groups" class="mnc-grp-add-form">
                                    <input type="hidden" name="group_action" value="add_member">
                                    <input type="hidden" name="group_id" value="<?= $gid ?>">
                                    <select name="user_id" required aria-label="Benutzer zu <?= $e($g['name']) ?> hinzufügen">
                                        <option value="">Benutzer hinzufügen…</option>
                                        <?php foreach ($assignable as $au): ?>
                                            <option value="<?= (int)$au['id'] ?>">#<?= (int)$au['id'] ?> &ndash; <?= $e((string)$au['username']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="mnc-btn mnc-btn-sm">Hinzufügen</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <form method="post" action="index.php?route=groups" class="mnc-grp-member-box" style="margin:0;">
                            <input type="hidden" name="group_action" value="remove_member">
                            <input type="hidden" name="group_id" value="<?= $gid ?>">
                            <select name="user_ids[]" multiple size="5" aria-label="Benutzer in Gruppe <?= $e($g['name']) ?>">
                                <optgroup label="Benutzer in dieser Gruppe:">
                                    <?php if ($gMembers === []): ?>
                                        <option disabled>(Keine Benutzer zugeordnet)</option>
                                    <?php else: ?>
                                        <?php foreach ($gMembers as $gm): ?>
                                            <option value="<?= (int)$gm['id'] ?>">#<?= (int)$gm['id'] ?> &ndash; <?= $e((string)$gm['username']) ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </optgroup>
                            </select>
                            <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm" <?= $gMembers === [] ? 'disabled' : '' ?>>Entfernen</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
