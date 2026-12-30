<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $albums */
/** @var int $selectedAlbum */
/** @var list<array<string, mixed>> $images */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */
?>
<div class="mnc-acp-page-head">
    <h1><?= Icons::svg('image', 17) ?> Bildergalerie verwalten</h1>
</div>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('plus', 14) ?> Neues Album anlegen</h2>
    <form method="post" action="index.php?route=gallery-admin" style="margin:0;">
        <input type="hidden" name="gal_action" value="create_album">
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Album-Titel *</strong><span>Name des neuen Fotoalbums.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="title" required maxlength="160"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong><span>Kurze Erläuterung zum Inhalt des Albums.</span></div>
                <div class="mnc-edit-ctrl"><input type="text" name="description" maxlength="255"></div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sichtbar ab Rolle &amp; Sortierung</strong><span>Mindestrolle und Reihenfolge in der Galerieübersicht.</span></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-grid-2">
                        <select name="min_role">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $e($r['slug']) ?>"><?= $e($r['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="sorting" value="10">
                    </div>
                </div>
            </div>
        </div>
        <div class="mnc-edit-footbar">
            <span></span>
            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('plus', 14) ?> Album anlegen</button>
        </div>
    </form>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('upload', 14) ?> Bild hochladen (inkl. GD-Thumbnail)</h2>
    <?php if ($albums === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.85rem;">Legen Sie zuerst ein Album an.</p>
    <?php else: ?>
        <form method="post" action="index.php?route=gallery-admin" enctype="multipart/form-data" style="margin:0;">
            <input type="hidden" name="gal_action" value="upload_image">
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ziel-Album *</strong><span>Album, in dem das Bild gespeichert wird.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="album_id" required style="max-width:340px;">
                            <?php foreach ($albums as $a): ?>
                                <option value="<?= (int)$a['id'] ?>" <?= $selectedAlbum === (int)$a['id'] ? 'selected' : '' ?>>
                                    <?= $e($a['title']) ?> (<?= (int)$a['images_count'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Bildtitel *</strong><span>Überschrift des Bildes in der Galerie.</span></div>
                    <div class="mnc-edit-ctrl"><input type="text" name="title" required maxlength="160"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Beschreibung</strong><span>Optionale Bildunterschrift.</span></div>
                    <div class="mnc-edit-ctrl"><input type="text" name="caption" maxlength="255"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Bilddatei *</strong><span>JPG, PNG oder WebP (max. 5 MB).</span></div>
                    <div class="mnc-edit-ctrl"><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></div>
                </div>
            </div>
            <div class="mnc-edit-footbar">
                <span></span>
                <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('upload', 14) ?> Bild hochladen</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="mnc-card">
    <h2>Alben (<?= count($albums) ?>)</h2>
    <div class="mnc-table-wrap">
        <table class="mnc-table">
            <thead><tr><th>Album</th><th>Bilder</th><th>Aktionen</th></tr></thead>
            <tbody>
            <?php foreach ($albums as $a): ?>
                <tr>
                    <td><a href="index.php?route=gallery-admin&amp;album=<?= (int)$a['id'] ?>"><strong><?= $e($a['title']) ?></strong></a></td>
                    <td><?= (int)$a['images_count'] ?></td>
                    <td>
                        <form method="post" action="index.php?route=gallery-admin" class="mnc-nav-inline-form">
                            <input type="hidden" name="gal_action" value="delete_album">
                            <input type="hidden" name="album_id" value="<?= (int)$a['id'] ?>">
                            <button type="submit" class="mnc-btn mnc-btn-danger mnc-btn-sm">Album löschen</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($images !== []): ?>
        <hr class="mnc-divider">
        <h3>Bilder im gewählten Album (<?= count($images) ?>)</h3>
        <div class="mnc-grid-3">
            <?php foreach ($images as $img): ?>
                <div class="mnc-member-card" style="flex-direction:column;align-items:flex-start;">
                    <img src="../<?= $e($img['thumb_path']) ?>" alt="" style="max-width:100%;max-height:140px;border-radius:4px;">
                    <strong><?= $e($img['title']) ?></strong>
                    <form method="post" action="index.php?route=gallery-admin" class="mnc-nav-inline-form">
                        <input type="hidden" name="gal_action" value="delete_image">
                        <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                        <button type="submit" class="mnc-acp-icobtn" title="Bild löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
