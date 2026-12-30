<?php
declare(strict_types=1);

use MyNextCMS\Models\User;
use MyNextCMS\Services\Icons;

/** @var array<string, mixed>|null $editUser */
/** @var array<string, array<string, mixed>> $roles */
/** @var array<int, array<string, mixed>> $groups */
/** @var array<string, string> $countries */
/** @var array<string, list<string>> $regions */
/** @var list<array{file: string, path: string, label: string}> $galleryAvatars */
/** @var list<array<string, mixed>> $customFields */
/** @var string $pluginExtraHtml */
/** @var int $rawForumPosts */
/** @var int $effectiveForumPosts */
/** @var bool $canDeleteSelf */
/** @var string $error */
/** @var callable $e */

$isEdit = $editUser !== null;
$isMain = $isEdit && !empty($editUser['is_main_admin']);
$u = $editUser ?? [];

$bdY = 0;
$bdM = 0;
$bdD = 0;
if (!empty($u['birthday']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$u['birthday'], $bm) === 1) {
    $bdY = (int)$bm[1];
    $bdM = (int)$bm[2];
    $bdD = (int)$bm[3];
}
$months = [
    1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
    5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
];
$curCountry = strtoupper((string)($u['country_code'] ?? ''));
$curRegion = trim((string)($u['region'] ?? ''));
$curOriginVal = $curRegion !== '' ? ($curCountry !== '' ? $curCountry : 'DE') . ':' . $curRegion : ($curCountry !== '' ? $curCountry . ':' : '');
$curActive = !$isEdit || (int)($u['status'] ?? 1) === User::STATUS_ACTIVE;
$pmAllowVal = (string)($u['pm_allow'] ?? 'all');
$pnSoundVal = (int)($u['pn_sound'] ?? 1);
$pnSoundLabels = [
    0 => 'Kein akustisches Signal (Stumm)',
    1 => 'Standard-Signalton (Sanfter Ping)',
    2 => 'Klassischer Hinweis-Ton',
    3 => 'Heller Benachrichtigungston',
];
?>
<div class="mnc-acp-page-head">
    <h1><?= Icons::svg($isEdit ? 'edit' : 'plus', 17) ?> <?= $isEdit ? 'Benutzerkonto Editieren: ' . $e($u['username']) : 'Benutzerkonto erstellen' ?></h1>
    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
        <?php if ($isEdit): ?>
            <a class="mnc-btn mnc-btn-sm" href="../index.php?route=profile&amp;id=<?= (int)$u['id'] ?>" target="_blank" rel="noopener"><?= Icons::svg('user', 13) ?> Profil ansehen</a>
        <?php endif; ?>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=users">Zurück zur Übersicht</a>
    </div>
</div>

<?php if ($error !== ''): ?>
    <div class="mnc-alert mnc-alert-danger"><?= $e($error) ?></div>
<?php endif; ?>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= $isEdit ? 'Benutzerkonto Editieren' : 'Benutzerkonto erstellen' ?></h2>

    <form method="post" action="index.php?route=user-edit" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$u['id'] : 0 ?>">
        <input type="hidden" name="edit_activate_present" value="1">
        <input type="hidden" name="show_avatars" value="<?= (!isset($u['show_avatars']) || !empty($u['show_avatars'])) ? '1' : '0' ?>">
        <input type="hidden" name="email_visible" value="<?= !empty($u['email_visible']) ? '1' : '0' ?>">
        <input type="hidden" name="pm_notify_email" value="<?= !empty($u['pm_notify_email']) ? '1' : '0' ?>">
        <input type="hidden" name="forum_notify_email" value="<?= !empty($u['forum_notify_email']) ? '1' : '0' ?>">
        <input type="hidden" name="timezone" value="<?= $e((string)($u['timezone'] ?? 'Europe/Berlin')) ?>">
        <input type="hidden" name="posts_per_page_pref" value="<?= (int)($u['posts_per_page_pref'] ?? 0) ?>">

        <div class="mnc-edit-table">
            <!-- Basisdaten -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzer- und Login Name</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="username" value="<?= $e($u['username'] ?? '') ?>" required minlength="2" maxlength="80">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Nickname</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="nickname" value="<?= $e($u['nickname'] ?? '') ?>" maxlength="64">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Passwort</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="8" autocomplete="new-password" placeholder="<?= $isEdit ? 'Leer lassen = unverändert' : 'Mindestens 8 Zeichen' ?>">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>E-Mail-Adresse</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="email" name="email" value="<?= $e($u['email'] ?? '') ?>" required>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerstatus</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="role_slug" <?= $isMain ? 'disabled' : '' ?>>
                        <?php foreach ($roles as $r): ?>
                            <?php if ($r['slug'] === 'guest' || ($r['slug'] === 'mainadmin' && !$isMain)) { continue; } ?>
                            <option value="<?= $e($r['slug']) ?>" <?= (($u['role_slug'] ?? 'user') === $r['slug']) ? 'selected' : '' ?>>
                                <?= $e($r['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isMain): ?>
                        <input type="hidden" name="role_slug" value="mainadmin">
                    <?php endif; ?>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzergruppe</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="group_id">
                        <option value="0">keiner Benutzergruppe zuweisen</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= (int)$g['id'] ?>" <?= ((int)($u['group_id'] ?? 0) === (int)$g['id']) ? 'selected' : '' ?>>
                                <?= $e($g['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geschlecht</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="gender" style="max-width:170px;">
                        <option value="" <?= (($u['gender'] ?? '') === '') ? 'selected' : '' ?>>keine Angabe</option>
                        <option value="w" <?= (($u['gender'] ?? '') === 'w') ? 'selected' : '' ?>>weiblich</option>
                        <option value="m" <?= (($u['gender'] ?? '') === 'm') ? 'selected' : '' ?>>männlich</option>
                        <option value="d" <?= (($u['gender'] ?? '') === 'd') ? 'selected' : '' ?>>divers</option>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geburtsdatum</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-bd-row">
                        <select name="user_bd_day" aria-label="Geburtstag">
                            <option value="0">Tag</option>
                            <?php for ($d = 1; $d <= 31; $d++): ?>
                                <option value="<?= $d ?>" <?= $bdD === $d ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endfor; ?>
                        </select>
                        <select name="user_bd_month" aria-label="Geburtsmonat">
                            <option value="0">Monat</option>
                            <?php foreach ($months as $mNum => $mLbl): ?>
                                <option value="<?= $mNum ?>" <?= $bdM === $mNum ? 'selected' : '' ?>><?= $e($mLbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="user_bd_year" aria-label="Geburtsjahr">
                            <option value="0">Jahr</option>
                            <?php for ($y = (int)date('Y'); $y >= 1920; $y--): ?>
                                <option value="<?= $y ?>" <?= $bdY === $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Herkunft</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="origin_select">
                        <option value="">Keine Angabe</option>
                        <?php foreach ($regions as $rCountry => $rList): ?>
                            <optgroup label="<?= $rCountry === 'DE' ? 'Deutsche Bundesländer' : ($rCountry === 'AT' ? 'Österreich' : ($rCountry === 'CH' ? 'Schweiz' : $e($rCountry))) ?>">
                                <?php foreach ($rList as $rName): ?>
                                    <?php $val = $rCountry . ':' . $rName; ?>
                                    <option value="<?= $e($val) ?>" <?= $curOriginVal === $val ? 'selected' : '' ?>><?= $e($rName) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                        <optgroup label="Länder">
                            <?php foreach ($countries as $cCode => $cLabel): ?>
                                <?php $cVal = $cCode . ':'; ?>
                                <option value="<?= $e($cVal) ?>" <?= $curOriginVal === $cVal ? 'selected' : '' ?>><?= $e($cLabel) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>
            </div>

            <!-- Weitere Angaben -->
            <div class="mnc-edit-subhead">Weitere Angaben</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Discord</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="discord" value="<?= $e($u['discord'] ?? '') ?>" maxlength="64" placeholder="Discord-Name">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Facebook Messenger</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="messenger" value="<?= $e($u['messenger'] ?? '') ?>" maxlength="100">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>WhatsApp</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="whatsapp" value="<?= $e($u['whatsapp'] ?? '') ?>" maxlength="32">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Homepage</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="url" name="homepage" value="<?= $e($u['homepage'] ?? '') ?>" maxlength="255" placeholder="https://...">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Steam</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="steam_id" value="<?= $e($u['steam_id'] ?? '') ?>" maxlength="80" placeholder="Steam-ID / Profil">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Battle.net</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="battlenet_id" value="<?= $e($u['battlenet_id'] ?? '') ?>" maxlength="80" placeholder="BattleTag (z. B. Spieler#1234)">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Xbox</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="xbox_id" value="<?= $e($u['xbox_id'] ?? '') ?>" maxlength="80" placeholder="Xbox Gamertag">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>PSN</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="psn_id" value="<?= $e($u['psn_id'] ?? '') ?>" maxlength="80" placeholder="PlayStation Online-ID">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>EA App</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <input type="text" name="ea_id" value="<?= $e($u['ea_id'] ?? '') ?>" maxlength="80" placeholder="EA-ID / Origin-Name">
                </div>
            </div>

            <!-- Signatur, Zitat & Hobbies -->
            <div class="mnc-edit-subhead">Signatur, Zitat &amp; Hobbies</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Signatur-Bild</strong></div>
                <div class="mnc-edit-ctrl">
                    <?php if (!empty($u['sig_image_path'])): ?>
                        <div style="margin-bottom:0.35rem;">
                            <img src="../<?= $e($u['sig_image_path']) ?>" alt="Signatur-Bild" style="max-height:72px;max-width:100%;border:1px solid var(--mnc-acp-border);border-radius:3px;display:block;">
                        </div>
                        <label class="mnc-checkbox" style="margin-bottom:0.45rem;">
                            <input type="checkbox" name="remove_sig_image" value="1">
                            <span>Signatur-Bild entfernen (<?= $e(basename((string)$u['sig_image_path'])) ?>)</span>
                        </label>
                    <?php endif; ?>
                    <input type="file" name="sig_image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Signatur</strong>
                    <span>BBCode &amp; Smilies unterstützt.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="signature" rows="6" data-mnc-bbcode="1"><?= $e($u['signature'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Zitat</strong></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="quote" rows="2" maxlength="255"><?= $e($u['quote'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Hobbies</strong></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="hobbies" rows="3"><?= $e($u['hobbies'] ?? '') ?></textarea>
                </div>
            </div>

            <?php foreach ($customFields as $cf): ?>
                <?php
                $fid = (int)$cf['id'];
                $ftype = (string)$cf['field_type'];
                $fval = (string)($cf['value'] ?? '');
                ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong><?= $e($cf['label']) ?></strong></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php if ($ftype === 'checkbox'): ?>
                            <label class="mnc-checkbox">
                                <input type="checkbox" name="custom_fields[<?= $fid ?>]" value="1" <?= $fval === '1' ? 'checked' : '' ?>>
                                <span>Aktiv</span>
                            </label>
                        <?php elseif ($ftype === 'select'): ?>
                            <select name="custom_fields[<?= $fid ?>]">
                                <option value="">-- Bitte wählen --</option>
                                <?php foreach ((array)$cf['options'] as $opt): ?>
                                    <option value="<?= $e($opt) ?>" <?= $fval === $opt ? 'selected' : '' ?>><?= $e($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($ftype === 'textarea'): ?>
                            <textarea name="custom_fields[<?= $fid ?>]" rows="2"><?= $e($fval) ?></textarea>
                        <?php else: ?>
                            <input type="<?= $ftype === 'url' ? 'url' : 'text' ?>" name="custom_fields[<?= $fid ?>]" value="<?= $e($fval) ?>">
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($pluginExtraHtml !== ''): ?>
                <div class="mnc-edit-subhead">Plugin-Erweiterungen</div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Zusätzliche Angaben</strong></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-plugin-extra-wrap"><?= $pluginExtraHtml ?></div></div>
                </div>
            <?php endif; ?>

            <!-- Avatar & Benutzerfoto -->
            <div class="mnc-edit-subhead">Avatar &amp; Benutzerfoto</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Avatar auswählen</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <div style="display:flex;gap:0.75rem;align-items:flex-start;flex-wrap:wrap;">
                        <?php if (!empty($u['avatar_path'])): ?>
                            <img src="../<?= $e($u['avatar_path']) ?>" alt="Avatar" style="width:60px;height:60px;object-fit:cover;border-radius:3px;border:1px solid var(--mnc-acp-border);">
                        <?php endif; ?>
                        <div style="display:flex;flex-direction:column;gap:0.4rem;">
                            <?php if ($galleryAvatars !== []): ?>
                                <select name="gallery_avatar">
                                    <option value="">Kein Galerie-Avatar auswählen</option>
                                    <?php foreach ($galleryAvatars as $ga): ?>
                                        <option value="<?= $e($ga['file']) ?>" <?= ((string)($u['avatar_path'] ?? '') === $ga['path']) ? 'selected' : '' ?>><?= $e($ga['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp,image/gif">
                        </div>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Avatar entfernen / löschen</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="remove_avatar" value="1">
                        <span>Vordefinierten Avatar entfernen / Eigenen Avatar löschen</span>
                    </label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerfoto auswählen</strong></div>
                <div class="mnc-edit-ctrl">
                    <div style="display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
                        <?php if (!empty($u['photo_path'])): ?>
                            <img src="../<?= $e($u['photo_path']) ?>" alt="Benutzerfoto" style="width:60px;height:60px;object-fit:cover;border-radius:3px;border:1px solid var(--mnc-acp-border);">
                        <?php endif; ?>
                        <input type="file" name="photo_file" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzerfoto entfernen</strong></div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="remove_photo" value="1">
                        <span><?= !empty($u['photo_path']) ? 'Benutzerfoto entfernen' : 'Kein Benutzerfoto zugeordnet' ?></span>
                    </label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Foto-Sichtbarkeit</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="photo_visibility">
                        <option value="all" <?= (($u['photo_visibility'] ?? 'users') === 'all') ? 'selected' : '' ?>>Alle (auch Gäste)</option>
                        <option value="users" <?= (($u['photo_visibility'] ?? 'users') === 'users') ? 'selected' : '' ?>>Registrierte Benutzer</option>
                        <option value="friends" <?= (($u['photo_visibility'] ?? 'users') === 'friends') ? 'selected' : '' ?>>Nur Freunde</option>
                        <option value="private" <?= (($u['photo_visibility'] ?? 'users') === 'private') ? 'selected' : '' ?>>Privat (nur Admin / Selbst)</option>
                    </select>
                </div>
            </div>

            <!-- Einstellungen & Optionen -->
            <div class="mnc-edit-subhead">Einstellungen &amp; Optionen</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>PN-Nutzung</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-radio-row">
                        <label><input type="radio" name="pm_allow" value="all" <?= $pmAllowVal === 'all' ? 'checked' : '' ?>> aktiviert</label>
                        <label><input type="radio" name="pm_allow" value="friends" <?= $pmAllowVal === 'friends' ? 'checked' : '' ?>> nur Freunde</label>
                        <label><input type="radio" name="pm_allow" value="none" <?= $pmAllowVal === 'none' ? 'checked' : '' ?>> deaktiviert</label>
                        <label class="mnc-checkbox" style="margin-left:0.5rem;"><input type="checkbox" name="pm_locked" value="1" <?= !empty($u['pm_locked']) ? 'checked' : '' ?>><span>Benutzerauswahl sperren</span></label>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>PN-Sound</strong></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="pn_sound">
                        <?php foreach ($pnSoundLabels as $sKey => $sLbl): ?>
                            <option value="<?= $sKey ?>" <?= $pnSoundVal === $sKey ? 'selected' : '' ?>><?= $e($sLbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Geistmodus</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-radio-row">
                        <label><input type="radio" name="is_ghost" value="1" <?= !empty($u['is_ghost']) ? 'checked' : '' ?>> aktiviert</label>
                        <label><input type="radio" name="is_ghost" value="0" <?= empty($u['is_ghost']) ? 'checked' : '' ?>> deaktiviert</label>
                        <label class="mnc-checkbox" style="margin-left:0.5rem;"><input type="checkbox" name="ghost_locked" value="1" <?= !empty($u['ghost_locked']) ? 'checked' : '' ?>><span>Benutzerauswahl sperren</span></label>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Mitgliederinformation / Newsletter</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-radio-row">
                        <label><input type="radio" name="newsletter_optin" value="1" <?= !empty($u['newsletter_optin']) ? 'checked' : '' ?>> aktiviert</label>
                        <label><input type="radio" name="newsletter_optin" value="0" <?= empty($u['newsletter_optin']) ? 'checked' : '' ?>> deaktiviert</label>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Signaturen anzeigen</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-radio-row">
                        <label><input type="radio" name="show_signatures" value="1" <?= (!isset($u['show_signatures']) || !empty($u['show_signatures'])) ? 'checked' : '' ?>> aktiviert</label>
                        <label><input type="radio" name="show_signatures" value="0" <?= (isset($u['show_signatures']) && empty($u['show_signatures'])) ? 'checked' : '' ?>> deaktiviert</label>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Persönliches Gästebuch</strong></div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-radio-row">
                        <label><input type="radio" name="profile_gb_enabled" value="1" <?= (!isset($u['profile_gb_enabled']) || !empty($u['profile_gb_enabled'])) ? 'checked' : '' ?>> aktiviert</label>
                        <label><input type="radio" name="profile_gb_enabled" value="0" <?= (isset($u['profile_gb_enabled']) && empty($u['profile_gb_enabled'])) ? 'checked' : '' ?>> deaktiviert</label>
                    </div>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Benutzerkonto aktivieren</strong>
                    <span>Wird das Benutzerkonto deaktiviert, kann es bis zur Aufhebung nicht genutzt werden.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="edit_activate" value="1" <?= $curActive ? 'checked' : '' ?> <?= $isMain ? 'disabled' : '' ?>>
                        <span><?= $curActive ? 'Aktiviert' : 'Deaktiviert / Gesperrt' ?></span>
                    </label>
                    <?php if ($isMain): ?>
                        <input type="hidden" name="edit_activate" value="1">
                    <?php endif; ?>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Profilbearbeitung sperren</strong>
                    <span>Wird diese Option aktiviert darf der Benutzer sein Profil nicht mehr selbst ändern.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="profile_edit_locked" value="1" <?= !empty($u['profile_edit_locked']) ? 'checked' : '' ?> <?= $isMain ? 'disabled' : '' ?>>
                        <span>Profilbearbeitung sperren</span>
                    </label>
                </div>
            </div>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Forenbeiträge</strong>
                    <span>Anzahl an Forenbeiträgen die dem Benutzerkonto zusätzlich angerechnet werden soll. Abzug durch Eingabe eines Minuszeichens (z. B. -5).</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                        <input type="number" name="forum_posts_offset" value="<?= (int)($u['forum_posts_offset'] ?? 0) ?>" min="-100000" max="100000" style="max-width:110px;">
                        <?php if ($isEdit): ?>
                            <span class="mnc-muted" style="font-size:11.5px;">Echt: <?= $rawForumPosts ?> &rarr; Angezeigt: <strong><?= $effectiveForumPosts ?></strong></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if ($canDeleteSelf): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Benutzerkonto löschen</strong>
                        <span>Wählen Sie diese Option aus, wenn Sie das Benutzerkonto löschen möchten.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox" style="color:#991b1b;font-weight:600;">
                            <input type="checkbox" name="user_delete" value="1">
                            <span>Benutzerkonto beim Speichern unwiderruflich löschen</span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Benachrichtigen</strong>
                    <span>Den Benutzer per E-Mail über die Bearbeitung informieren.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <label class="mnc-checkbox">
                        <input type="checkbox" name="notify_user_email" value="1">
                        <span>Benutzer per E-Mail informieren</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="mnc-edit-footbar">
            <a class="mnc-btn" href="index.php?route=users">Abbrechen</a>
            <div style="display:flex;gap:0.45rem;align-items:center;">
                <button type="reset" class="mnc-btn">Zurücksetzen</button>
                <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Speichern</button>
            </div>
        </div>
    </form>
</section>
