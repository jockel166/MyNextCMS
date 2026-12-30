<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $kind */
/** @var string $route */
/** @var string $avatarView */
/** @var list<array<string, mixed>> $items */
/** @var list<array<string, mixed>> $allUsers */
/** @var list<array{file: string, path: string, label: string}> $galleryAvatars */
/** @var list<array{path: string, min_role: string, label: string}> $customGalleryAvatars */
/** @var array<string, array<string, mixed>> $roles */
/** @var \MyNextCMS\Services\StatusColors $statusColors */
/** @var callable $e */

$isAvatar = $kind === 'avatar';
$avatarView = $avatarView ?? 'all';
$customGalleryAvatars = $customGalleryAvatars ?? [];
$roles = $roles ?? [];
$visLabels = ['all' => 'Alle', 'users' => 'Mitglieder', 'friends' => 'Freunde', 'private' => 'Privat'];

$roleLabels = [
    'user' => 'Alle Benutzer',
    'junior' => (string)($roles['junior']['label'] ?? 'Junior-Mitglied'),
    'member' => (string)($roles['member']['label'] ?? 'Mitglied'),
    'vip' => (string)($roles['vip']['label'] ?? 'VIP'),
    'mod' => (string)($roles['mod']['label'] ?? 'Moderator'),
    'supermod' => (string)($roles['supermod']['label'] ?? 'Super-Moderator'),
    'admin' => (string)($roles['admin']['label'] ?? 'Administrator'),
];
?>

<?php if ($isAvatar): ?>
    <?php
    $viewOptions = [
        'all' => 'Alle Avatare anzeigen',
        'custom' => 'Nur individuelle Avatare anzeigen',
        'role_user' => 'Für alle Benutzer verfügbare Avatare anzeigen',
        'role_junior' => 'Ab Benutzerstatus "' . $roleLabels['junior'] . '" verfügbare Avatare anzeigen',
        'role_member' => 'Ab Benutzerstatus "' . $roleLabels['member'] . '" verfügbare Avatare anzeigen',
        'role_vip' => 'Ab Benutzerstatus "' . $roleLabels['vip'] . '" verfügbare Avatare anzeigen',
        'role_mod' => 'Ab Benutzerstatus "' . $roleLabels['mod'] . '" verfügbare Avatare anzeigen',
        'role_supermod' => 'Ab Benutzerstatus "' . $roleLabels['supermod'] . '" verfügbare Avatare anzeigen',
        'role_admin' => 'Nur für den Benutzerstatus "' . $roleLabels['admin'] . '" verfügbare Avatare anzeigen',
        'upload' => 'Neues Avatar hochladen',
    ];
    $sectionHeadings = [
        'all' => 'Alle Avatare',
        'custom' => 'Individuelle Benutzer-Avatare',
        'role_user' => 'Für alle Benutzer verfügbare Avatare',
        'role_junior' => $roleLabels['junior'] . ' - Avatare',
        'role_member' => $roleLabels['member'] . ' - Avatare',
        'role_vip' => $roleLabels['vip'] . ' - Avatare',
        'role_mod' => $roleLabels['mod'] . ' - Avatare',
        'role_supermod' => $roleLabels['supermod'] . ' - Avatare',
        'role_admin' => $roleLabels['admin'] . ' - Avatare',
    ];

    // Gefilterte Kacheln zusammenstellen
    $tiles = [];
    if ($avatarView === 'all' || $avatarView === 'custom') {
        foreach ($items as $row) {
            $uid = (int)$row['id'];
            $tiles[] = [
                'type' => 'user',
                'path' => (string)$row['avatar_path'],
                'user_id' => $uid,
                'username' => (string)$row['username'],
                'role_slug' => (string)$row['role_slug'],
                'is_main_admin' => !empty($row['is_main_admin']),
                'deletable' => true,
            ];
        }
    }
    if ($avatarView === 'all' || $avatarView === 'role_user') {
        foreach ($galleryAvatars as $ga) {
            $tiles[] = [
                'type' => 'builtin',
                'path' => (string)$ga['path'],
                'label' => (string)$ga['label'],
                'min_role' => 'user',
                'deletable' => false,
            ];
        }
    }
    if ($avatarView === 'all' || str_starts_with($avatarView, 'role_')) {
        $reqRole = str_starts_with($avatarView, 'role_') ? substr($avatarView, 5) : '';
        foreach ($customGalleryAvatars as $cga) {
            if ($reqRole === '' || (string)$cga['min_role'] === $reqRole) {
                $tiles[] = [
                    'type' => 'gallery',
                    'path' => (string)$cga['path'],
                    'label' => $roleLabels[(string)$cga['min_role']] ?? (string)$cga['min_role'],
                    'min_role' => (string)$cga['min_role'],
                    'deletable' => true,
                ];
            }
        }
    }
    $hasDeletable = false;
    foreach ($tiles as $t) {
        if (!empty($t['deletable'])) {
            $hasDeletable = true;
            break;
        }
    }
    ?>

    <!-- Karte 1: Avatare verwalten (1:1 Auswahlbox + Auswählen) -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <span><?= Icons::svg('user', 14) ?> Avatare verwalten</span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=config-section&amp;s=avatars" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('settings', 12) ?> Avatar-Einstellungen</a>
        </h2>
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Anzeige auswählen</strong></div>
                <div class="mnc-edit-ctrl">
                    <form method="get" action="index.php" class="mnc-av-picker-wrap" style="margin:0;">
                        <input type="hidden" name="route" value="user-avatars">
                        <select name="view" size="10" class="mnc-listbox-action" ondblclick="this.form.submit();">
                            <?php foreach ($viewOptions as $vKey => $vLbl): ?>
                                <option value="<?= $e($vKey) ?>" <?= $avatarView === $vKey ? 'selected' : '' ?>><?= $e($vLbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-primary">Auswählen</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <?php if ($avatarView === 'upload'): ?>
        <!-- Karte 2b: Neues Avatar hochladen -->
        <section class="mnc-card" style="padding:0;overflow:hidden;">
            <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('upload', 14) ?> Neues Avatar hochladen</h2>
            <form method="post" action="index.php?route=user-avatars" enctype="multipart/form-data" style="margin:0;">
                <input type="hidden" name="media_action" value="upload">
                <input type="hidden" name="return_view" value="all">
                <div class="mnc-edit-table">
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label"><strong>Verfügbar für Benutzerstatus</strong><span>Für Galerie-Avatare: ab welchem Benutzerstatus dieses Avatar wählbar ist.</span></div>
                        <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                            <select name="min_role">
                                <option value="user">Für alle Benutzer verfügbar (Galerie)</option>
                                <option value="junior">Ab Benutzerstatus &quot;<?= $e($roleLabels['junior']) ?>&quot;</option>
                                <option value="member">Ab Benutzerstatus &quot;<?= $e($roleLabels['member']) ?>&quot;</option>
                                <option value="vip">Ab Benutzerstatus &quot;<?= $e($roleLabels['vip']) ?>&quot;</option>
                                <option value="mod">Ab Benutzerstatus &quot;<?= $e($roleLabels['mod']) ?>&quot;</option>
                                <option value="supermod">Ab Benutzerstatus &quot;<?= $e($roleLabels['supermod']) ?>&quot;</option>
                                <option value="admin">Nur für Benutzerstatus &quot;<?= $e($roleLabels['admin']) ?>&quot;</option>
                            </select>
                        </div>
                    </div>
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label"><strong>Oder direkt einem Benutzer zuweisen</strong><span>Optional: wenn gewählt, wird das Bild direkt als individuelles Avatar dieses Benutzers gespeichert.</span></div>
                        <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                            <select name="user_id">
                                <option value="0">-- Kein einzelner Benutzer (in Avatar-Galerie speichern) --</option>
                                <?php foreach ($allUsers as $au): ?>
                                    <option value="<?= (int)$au['id'] ?>">#<?= (int)$au['id'] ?> &ndash; <?= $e((string)$au['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label"><strong>Bilddatei *</strong><span>Erlaubte Formate: JPG, PNG, WebP oder GIF.</span></div>
                        <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="file" name="media_file" accept="image/jpeg,image/png,image/webp,image/gif" required></div>
                    </div>
                </div>
                <div class="mnc-edit-footbar mnc-edit-footbar-center">
                    <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('upload', 14) ?> Hochladen</button>
                    <a class="mnc-btn" href="index.php?route=user-avatars">Abbrechen</a>
                </div>
            </form>
        </section>
    <?php else: ?>
        <!-- Karte 2a: 6-Spalten-Raster oder leerer Gruppen-Hinweis -->
        <section class="mnc-card" style="padding:0;overflow:hidden;">
            <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $e($sectionHeadings[$avatarView] ?? 'Alle Avatare') ?></h2>
            <?php if ($tiles === []): ?>
                <div class="mnc-av-empty">Keine Avatare für diese Gruppe gespeichert</div>
            <?php else: ?>
                <form method="post" action="index.php?route=user-avatars" style="margin:0;" onsubmit="return confirm('Markierte Avatare wirklich dauerhaft entfernen?');">
                    <input type="hidden" name="media_action" value="bulk_delete">
                    <input type="hidden" name="return_view" value="<?= $e($avatarView) ?>">
                    <div class="mnc-av-grid">
                        <?php foreach ($tiles as $t): ?>
                            <div class="mnc-av-tile">
                                <img src="../<?= $e($t['path']) ?>" alt="<?= $e($t['type'] === 'user' ? $t['username'] : $t['label']) ?>">
                                <?php if ($t['type'] === 'user'): ?>
                                    <?php
                                    $uColor = '#' . $statusColors->colorFor((string)$t['role_slug'], !empty($t['is_main_admin']));
                                    ?>
                                    <a href="index.php?route=user-edit&amp;id=<?= (int)$t['user_id'] ?>" class="mnc-av-profile" style="color:<?= $e($uColor) ?>;" title="<?= $e($t['username']) ?>">Benutzerprofil</a>
                                    <input type="checkbox" name="del_users[]" value="<?= (int)$t['user_id'] ?>" aria-label="Avatar von <?= $e($t['username']) ?> markieren">
                                <?php elseif ($t['type'] === 'gallery'): ?>
                                    <span class="mnc-muted" style="font-size:11px;"><?= $e($t['label']) ?></span>
                                    <input type="checkbox" name="del_gallery[]" value="<?= $e($t['path']) ?>" aria-label="Galerie-Avatar markieren">
                                <?php else: ?>
                                    <span class="mnc-muted" style="font-size:11px;" title="System-Vorlage"><?= $e($t['label']) ?></span>
                                    <input type="checkbox" disabled title="Standard-Vorlage (geschützt)">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($hasDeletable): ?>
                        <div class="mnc-edit-footbar mnc-edit-footbar-center">
                            <button type="submit" class="mnc-btn mnc-btn-primary">Markierte löschen</button>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

<?php else: ?>
    <!-- 1:1 Benutzer Fotos (reine 4-Spalten-Kontroll- & Moderations-Übersicht, kein Upload-Formular) -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('image', 14) ?> Benutzer Fotos</h2>
        <?php if ($items === []): ?>
            <p class="mnc-muted" style="margin:0;padding:1.1rem;text-align:center;">Aktuell sind keine Benutzerfotos hinterlegt.</p>
        <?php else: ?>
            <form method="post" action="index.php?route=<?= $e($route) ?>" style="margin:0;" onsubmit="return confirm('Markierte Benutzerfotos wirklich dauerhaft löschen?');">
                <input type="hidden" name="media_action" value="bulk_delete">
                <div class="mnc-photo-grid">
                    <?php foreach ($items as $row): ?>
                        <?php
                        $uid = (int)$row['id'];
                        $uColor = '#' . $statusColors->colorFor((string)$row['role_slug'], !empty($row['is_main_admin']));
                        ?>
                        <div class="mnc-photo-tile">
                            <div class="mnc-photo-frame">
                                <img src="../<?= $e((string)$row['photo_path']) ?>" alt="<?= $e((string)$row['username']) ?>">
                            </div>
                            <a href="index.php?route=user-edit&amp;id=<?= $uid ?>" class="mnc-photo-user" style="color:<?= $e($uColor) ?>;">
                                <?= $e((string)$row['username']) ?>
                            </a>
                            <label class="mnc-photo-del">
                                <input type="checkbox" name="del_users[]" value="<?= $uid ?>"> löschen
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mnc-edit-footbar mnc-edit-footbar-center">
                    <button type="submit" class="mnc-btn mnc-btn-primary">Markierte löschen</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>
