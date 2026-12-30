<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var list<array<string, mixed>> $boards */
/** @var list<array<string, mixed>> $categories */
/** @var array<string, mixed>|null $editBoard */
/** @var bool $showForm */
/** @var array<string, mixed> $boardSettings */
/** @var array<int, array<string, mixed>> $allBoardSettings */
/** @var list<array<string, mixed>> $prefixes */
/** @var list<array<string, mixed>> $allUsers */
/** @var list<array{filename: string, relative_path: string, size: int, mtime: int}> $availableIcons */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */

$editBoard = $editBoard ?? null;
$showForm = $showForm ?? ($editBoard !== null);
$boardSettings = $boardSettings ?? \MyNextCMS\Models\Forum::decodeBoardSettings($editBoard ?? []);
$allBoardSettings = $allBoardSettings ?? [];
$prefixes = $prefixes ?? [];
$allUsers = $allUsers ?? [];
$availableIcons = $availableIcons ?? [];
$isEdit = is_array($editBoard);
$editId = $isEdit ? (int)$editBoard['id'] : 0;
$curLocked = $isEdit && !empty($editBoard['is_locked']);
$curRead = $isEdit ? (string)$editBoard['min_role_read'] : 'guest';
$curPost = $isEdit ? (string)$editBoard['min_role_post'] : 'user';
$curTopicRole = (string)($boardSettings['min_role_topic'] ?? $curPost);
$curTeaser = $isEdit ? trim((string)($editBoard['teaser_image'] ?? '')) : '';
$curShowDesc = !empty($boardSettings['show_description']);
$curSubDisplay = (string)($boardSettings['subboard_display'] ?? 'full');
$curAllowTopics = !empty($boardSettings['allow_topics']);
$curAllowAtt = !empty($boardSettings['allow_attachments']);
$curAttRole = (string)($boardSettings['min_role_attachments'] ?? 'user');
$curAllowPolls = !empty($boardSettings['allow_polls']);
$curPollRole = (string)($boardSettings['min_role_polls'] ?? 'user');
$curModIds = array_map('intval', (array)($boardSettings['moderator_ids'] ?? []));
$curUserIds = array_map('intval', (array)($boardSettings['allowed_user_ids'] ?? []));
$curPrefixIds = array_map('intval', (array)($boardSettings['prefix_ids'] ?? []));
$curHotReplies = (int)($boardSettings['hot_replies'] ?? 20);
$curHotViews = (int)($boardSettings['hot_views'] ?? 150);
$curTopicsPp = (int)($boardSettings['topics_per_page'] ?? 20);
$curPostsPp = (int)($boardSettings['posts_per_page'] ?? 15);

$boardTitlesById = [];
foreach ($boards as $bRow) {
    $boardTitlesById[(int)$bRow['id']] = (string)$bRow['title'];
}

$roleLabelHtml = static function (string $slug) use ($roles, $e): string {
    $r = $roles[$slug] ?? null;
    $lbl = is_array($r) ? (string)$r['label'] : $slug;
    $hex = is_array($r) && !empty($r['color_hex']) ? ltrim((string)$r['color_hex'], '#') : '';
    if ($hex !== '' && preg_match('/^[0-9a-fA-F]{6}$/', $hex) === 1 && $slug !== 'guest') {
        return '<span style="color:#' . $hex . ';font-weight:600;">' . $e($lbl) . '</span>';
    }
    return '<span>' . $e($lbl) . '</span>';
};

$acpAssetUrl = static function (string $path): string {
    $clean = trim($path);
    if ($clean === '') {
        return '';
    }
    if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://') || str_starts_with($clean, '/')) {
        return $clean;
    }
    return '../' . ltrim($clean, '/');
};
$headBtnStyle = 'background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);';
$roleListboxSize = max(5, min(9, count($roles)));
?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;">Foren bearbeiten</h2>
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Aktion wählen</strong></div>
            <div class="mnc-edit-ctrl">
                <select size="7" id="mncForumActionSelect" class="mnc-listbox-action" onchange="if(this.value){window.location.href=this.value;}">
                    <option value="index.php?route=forum-boards&amp;tab=new" <?= ($showForm && !$isEdit) ? 'selected' : '' ?>>Neue Kategorie / neues Board erstellen</option>
                    <?php if ($boards !== []): ?>
                        <optgroup label="oder bestehendes Forum editieren">
                            <?php foreach ($boards as $b): ?>
                                <?php $bid = (int)$b['id']; $isCatRow = !empty($b['is_category']); ?>
                                <option value="index.php?route=forum-boards&amp;edit=<?= $bid ?>" <?= $isEdit && $bid === $editId ? 'selected' : '' ?>>
                                    <?= $isCatRow ? '[Kategorie] ' : '  → ' ?><?= $e($b['title']) ?><?= !$isCatRow ? ' (' . (int)$b['topics_count'] . ' Themen / ' . (int)$b['posts_count'] . ' Beiträge)' : '' ?><?= !empty($b['is_locked']) ? ' [Gesperrt]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                </select>
                <div style="margin-top:0.45rem;display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                    <button type="button" class="mnc-btn mnc-btn-primary mnc-btn-sm" onclick="var s=document.getElementById('mncForumActionSelect');if(s&&s.value){window.location.href=s.value;}">Auswählen</button>
                    <a class="mnc-btn mnc-btn-sm" href="index.php?route=forum-boards">Abbrechen</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!$showForm): ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('message-square', 14) ?> Forenübersicht (<?= count($boards) ?>)</span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=forum-boards&amp;tab=new" style="<?= $headBtnStyle ?>"><?= Icons::svg('plus', 12) ?> Kategorie hinzufügen</a>
    </h2>
    <?php if ($boards === []): ?>
        <p class="mnc-muted" style="margin:0;padding:0.75rem 0.9rem;">Noch keine Foren-Kategorien oder Boards angelegt.</p>
    <?php else: ?>
        <div class="mnc-table-wrap">
            <table class="mnc-table" style="margin:0;border:0;">
                <thead>
                    <tr>
                        <th style="width:34px;text-align:center;">&nbsp;</th>
                        <th>Forum</th>
                        <th>Forentyp bzw. Unterforum</th>
                        <th style="width:105px;">Anhänge</th>
                        <th style="width:105px;">Leserechte</th>
                        <th style="width:105px;">Schreibrechte</th>
                        <th style="width:105px;">Themenrechte</th>
                        <th style="width:92px;">Themen</th>
                        <th style="width:120px;">Umfrage</th>
                        <th style="width:45px;text-align:right;">ID</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($boards as $b): ?>
                    <?php
                    $bid = (int)$b['id'];
                    $isCatRow = !empty($b['is_category']);
                    $isLockedRow = !empty($b['is_locked']);
                    $pid = (int)($b['parent_id'] ?? 0);
                    $parentTitle = $pid > 0 ? ($boardTitlesById[$pid] ?? ('#' . $pid)) : '';
                    $tImg = trim((string)($b['teaser_image'] ?? ''));
                    $bSet = $allBoardSettings[$bid] ?? \MyNextCMS\Models\Forum::decodeBoardSettings($b);
                    ?>
                    <tr>
                        <td style="text-align:center;">
                            <?php if ($tImg !== ''): ?>
                                <img src="<?= $e($acpAssetUrl($tImg)) ?>" alt="" style="width:20px;height:20px;object-fit:contain;vertical-align:middle;">
                            <?php elseif ($isLockedRow): ?>
                                <?= Icons::svg('lock', 14) ?>
                            <?php elseif ($isCatRow): ?>
                                <?= Icons::svg('folder', 14) ?>
                            <?php else: ?>
                                <?= Icons::svg('message-square', 14) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="index.php?route=forum-boards&amp;edit=<?= $bid ?>" style="color:inherit;text-decoration:none;">
                                <?= $isCatRow ? '<strong>' . $e((string)$b['title']) . '</strong>' : $e((string)$b['title']) ?>
                            </a>
                        </td>
                        <td>
                            <?php if ($isCatRow): ?>
                                <strong>Hauptkategorie</strong>
                            <?php elseif ($parentTitle !== ''): ?>
                                <?= $e($parentTitle) ?>
                            <?php else: ?>
                                <span class="mnc-muted">Hauptebene</span>
                            <?php endif; ?>
                        </td>
                        <td><?= !empty($bSet['allow_attachments']) ? $roleLabelHtml((string)($bSet['min_role_attachments'] ?? 'user')) : '<span class="mnc-muted">aus</span>' ?></td>
                        <td><?= $roleLabelHtml((string)($b['min_role_read'] ?? 'guest')) ?></td>
                        <td><?= $roleLabelHtml((string)($b['min_role_post'] ?? 'user')) ?></td>
                        <td><?= $roleLabelHtml((string)($bSet['min_role_topic'] ?? ($b['min_role_post'] ?? 'user'))) ?></td>
                        <td>
                            <?php if ($isCatRow || empty($bSet['allow_topics'])): ?>
                                <span class="mnc-muted">nicht erlaubt</span>
                            <?php elseif ($isLockedRow): ?>
                                <span class="mnc-pill mnc-pill-warn">gesperrt</span>
                            <?php else: ?>
                                erlaubt
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$isCatRow): ?>
                                <?php
                                $pollOn = !empty($bSet['allow_polls']);
                                $pollRoleSlug = (string)($bSet['min_role_polls'] ?? 'user');
                                $pollRoleLbl = isset($roles[$pollRoleSlug]) ? (string)$roles[$pollRoleSlug]['label'] : $pollRoleSlug;
                                $pollTitle = $pollOn
                                    ? ('Forenumfragen erlaubt (ab ' . $pollRoleLbl . ') – Klick zum Deaktivieren')
                                    : 'Forenumfragen deaktiviert – Klick zum Aktivieren';
                                ?>
                                <form method="post" action="index.php?route=forum-boards" style="display:inline;margin:0;">
                                    <input type="hidden" name="board_action" value="toggle_polls">
                                    <input type="hidden" name="id" value="<?= $bid ?>">
                                    <button type="submit" title="<?= $e($pollTitle) ?>" aria-label="<?= $e($pollTitle) ?>" style="background:transparent;border:0;padding:1px 2px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font:inherit;vertical-align:middle;">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 18 18" width="15" height="15" aria-hidden="true" style="flex-shrink:0;<?= $pollOn ? '' : 'opacity:0.28;filter:grayscale(1);' ?>">
                                            <rect x="2" y="9" width="3.6" height="6.5" rx="0.7" fill="#2563eb" stroke="#1e3a8a" stroke-width="0.6"/>
                                            <rect x="7.2" y="5.5" width="3.6" height="10" rx="0.7" fill="#f59e0b" stroke="#b45309" stroke-width="0.6"/>
                                            <rect x="12.4" y="2.5" width="3.6" height="13" rx="0.7" fill="#dc2626" stroke="#991b1b" stroke-width="0.6"/>
                                            <line x1="1" y1="16" x2="17" y2="16" stroke="#334155" stroke-width="1.2" stroke-linecap="round"/>
                                        </svg>
                                        <?= $pollOn ? $roleLabelHtml($pollRoleSlug) : '<span class="mnc-muted">aus</span>' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;"><?= $bid ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php else: ?>
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= $isEdit ? 'Kategorie bearbeiten: ' . $e((string)$editBoard['title']) : 'Kategorie hinzufügen' ?></span>
        <a class="mnc-btn mnc-btn-sm" href="index.php?route=forum-boards" style="<?= $headBtnStyle ?>">&laquo; Zur Forenübersicht</a>
    </h2>
    <form method="post" action="index.php?route=forum-boards" enctype="multipart/form-data" style="margin:0;">
        <input type="hidden" name="board_action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <input type="hidden" name="settings_present" value="1">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>
        <input type="hidden" name="existing_teaser_image" id="mncForumTeaserVal" value="<?= $e($curTeaser) ?>">

        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Forenname</strong><span>Bezeichnung der Forenkategorie bzw. des Boards.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="title" required maxlength="160" value="<?= $isEdit ? $e((string)$editBoard['title']) : '' ?>"></div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Kategorie-Teaser-Bild</strong>
                    <span>Aktuelles Teaser-Bild dieser Forenkategorie (Upload: JPG, PNG, WebP).</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                        <div style="width:62px;height:62px;border:1px solid var(--mnc-acp-border, #9ab8a4);border-radius:3px;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden;padding:3px;flex-shrink:0;">
                            <img id="mncForumTeaserImg" src="<?= $curTeaser !== '' ? $e($acpAssetUrl($curTeaser)) : '' ?>" alt="Teaserbild" style="max-width:100%;max-height:100%;object-fit:contain;<?= $curTeaser === '' ? 'display:none;' : '' ?>">
                            <span id="mncForumTeaserEmpty" class="mnc-muted" style="font-size:10px;text-align:center;<?= $curTeaser !== '' ? 'display:none;' : '' ?>">Kein<br>Bild</span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:0.35rem;">
                            <input type="file" name="teaser_image_file" id="mncForumTeaserFile" accept="image/jpeg,image/png,image/webp" style="max-width:300px;">
                            <?php if ($isEdit && $curTeaser !== ''): ?>
                                <label class="mnc-checkbox">
                                    <input type="checkbox" name="remove_teaser_image" value="1">
                                    <span>Aktuelles Teaser-Bild entfernen</span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Vorhandenes Icon wählen</strong>
                    <span>Bereits hochgeladene Icons aus <code>uploads/forum_teasers/</code>, Kategorie-Bilder &amp; Basis-Symbole per Klick wiederverwenden (<?= count($availableIcons) ?> verfügbar).</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-cat-icon-grid" id="mncForumIconGrid">
                        <button type="button" class="mnc-cat-icon-tile<?= $curTeaser === '' ? ' is-selected' : '' ?>" data-ft-val="" title="Kein Teaser-Bild" style="font-size:10.5px;color:var(--mnc-acp-muted, #5a6e61);">Kein</button>
                        <?php foreach ($availableIcons as $ico): ?>
                            <?php $rel = $ico['relative_path']; ?>
                            <button type="button" class="mnc-cat-icon-tile<?= $curTeaser === $rel ? ' is-selected' : '' ?>" data-ft-val="<?= $e($rel) ?>" title="<?= $e($ico['filename']) ?>">
                                <img src="../<?= $e($rel) ?>" alt="<?= $e($ico['filename']) ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beschreibung</strong><span>Eine kurze Beschreibung, die unter dem Forennamen in der Forenübersicht angezeigt wird.</span></div>
                <div class="mnc-edit-ctrl">
                    <textarea name="description" rows="2" maxlength="255"><?= $isEdit ? $e((string)($editBoard['description'] ?? '')) : '' ?></textarea>
                    <div style="margin-top:0.35rem;">
                        <select name="show_description" style="max-width:130px;">
                            <option value="1" <?= $curShowDesc ? 'selected' : '' ?>>anzeigen</option>
                            <option value="0" <?= !$curShowDesc ? 'selected' : '' ?>>verbergen</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Unterforenanzeige</strong><span>Bestimmt, wie eventuelle Unterforen in der Forenübersicht angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="subboard_display" size="3" class="mnc-role-listbox">
                        <option value="hide" <?= $curSubDisplay === 'hide' ? 'selected' : '' ?>>verbergen</option>
                        <option value="full" <?= $curSubDisplay === 'full' ? 'selected' : '' ?>>vollständig anzeigen</option>
                        <option value="short" <?= $curSubDisplay === 'short' ? 'selected' : '' ?>>in Kurzform anzeigen</option>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Status</strong><span>Das Forum für neue Themen &amp; Antworten sperren.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="is_locked" size="2" class="mnc-role-listbox">
                        <option value="1" <?= $curLocked ? 'selected' : '' ?>>geschlossen</option>
                        <option value="0" <?= !$curLocked ? 'selected' : '' ?>>offen</option>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-subhead">Rechte</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Lese-Rechte</strong><span>Benutzerstatus, der benötigt wird, um in dieser Kategorie zu lesen.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="min_role_read" size="<?= $roleListboxSize ?>" class="mnc-role-listbox">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= $curRead === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Schreib-Rechte</strong><span>Benutzerstatus, der benötigt wird, um zu antworten.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="min_role_post" size="<?= $roleListboxSize ?>" class="mnc-role-listbox">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= $curPost === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Schreib-Rechte 2</strong><span>Benutzerstatus, der benötigt wird, um Themen zu erstellen.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="min_role_topic" size="<?= $roleListboxSize ?>" class="mnc-role-listbox">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= $curTopicRole === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Moderatoren</strong><span>Ausgewählte Benutzer moderieren Themen &amp; Beiträge in dieser Kategorie (Strg + Klick).</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="moderator_ids[]" multiple size="4" class="mnc-multi-box">
                        <?php foreach ($allUsers as $uRow): ?>
                            <?php $uid = (int)$uRow['id']; ?>
                            <option value="<?= $uid ?>" <?= in_array($uid, $curModIds, true) ? 'selected' : '' ?>>#<?= $uid ?> &ndash; <?= $e((string)$uRow['username']) ?> (<?= $e((string)$uRow['role_slug']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Benutzer</strong><span>Die ausgewählten Benutzer erhalten Lese-, Schreib- und Antwortrechte für diese Kategorie (Strg + Klick).</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="allowed_user_ids[]" multiple size="4" class="mnc-multi-box">
                        <?php foreach ($allUsers as $uRow): ?>
                            <?php $uid = (int)$uRow['id']; ?>
                            <option value="<?= $uid ?>" <?= in_array($uid, $curUserIds, true) ? 'selected' : '' ?>>#<?= $uid ?> &ndash; <?= $e((string)$uRow['username']) ?> (<?= $e((string)$uRow['role_slug']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-subhead">Präfix der Kategorie zuweisen</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Präfixe auswählen</strong><span>Welche Themen-Präfixe für diese Forenkategorie aktiviert werden (Strg + Klick; leer = alle globalen Präfixe).</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="prefix_ids[]" multiple size="4" class="mnc-multi-box">
                        <?php foreach ($prefixes as $pf): ?>
                            <?php $pfId = (int)$pf['id']; ?>
                            <option value="<?= $pfId ?>" <?= in_array($pfId, $curPrefixIds, true) ? 'selected' : '' ?>><?= $e((string)$pf['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-subhead">Einstellungen</div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Themen erlauben</strong><span>Legt fest, ob das Eröffnen von Themen möglich ist (nein = Haupt-/Oberkategorie).</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="allow_topics" size="2" class="mnc-role-listbox">
                        <option value="0" <?= !$curAllowTopics ? 'selected' : '' ?>>nein</option>
                        <option value="1" <?= $curAllowTopics ? 'selected' : '' ?>>ja</option>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Dateianhänge erlauben</strong><span>Erlaubt das Hoch- und Herunterladen von Dateianhängen in dieser Kategorie.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="allow_attachments" size="2" class="mnc-role-listbox">
                        <option value="0" <?= !$curAllowAtt ? 'selected' : '' ?>>nein</option>
                        <option value="1" <?= $curAllowAtt ? 'selected' : '' ?>>ja</option>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Upload-Status für Anhänge</strong><span>Benutzerstatus, der mindestens benötigt wird, um Dateien hochzuladen.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="min_role_attachments">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= $curAttRole === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Umfragen erlauben</strong><span>Erlaubt das Erstellen von Forenumfragen in Themen dieser Kategorie.</span></div>
                <div class="mnc-edit-ctrl">
                    <select name="allow_polls" size="2" class="mnc-role-listbox">
                        <option value="0" <?= !$curAllowPolls ? 'selected' : '' ?>>nein</option>
                        <option value="1" <?= $curAllowPolls ? 'selected' : '' ?>>ja</option>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Mindeststatus für Umfragen</strong><span>Benutzerstatus, der mindestens benötigt wird, um eine Umfrage zu starten.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="min_role_polls">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $e($r['slug']) ?>" <?= $curPollRole === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Antworten</strong><span>Anzahl der Antworten, die notwendig sind, damit Themen als „heiß“ gelten.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="hot_replies" min="1" max="10000" value="<?= $curHotReplies ?>" style="max-width:85px;"></div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Aufrufe</strong><span>Anzahl der Aufrufe, die nötig sind, damit Themen als „heiß“ gelten.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="hot_views" min="1" max="100000" value="<?= $curHotViews ?>" style="max-width:85px;"></div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Themen</strong><span>Anzahl der Themen, die pro Seite angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="topics_per_page" min="5" max="200" value="<?= $curTopicsPp ?>" style="max-width:85px;"></div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Beiträge</strong><span>Anzahl der Beiträge, die pro Seite angezeigt werden.</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="posts_per_page" min="5" max="200" value="<?= $curPostsPp ?>" style="max-width:85px;"></div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>erstellen in</strong><span>Als Hauptkategorie anlegen oder einem bestehenden Forum unterordnen.</span></div>
                <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                    <select name="parent_id">
                        <option value="0" <?= (!$isEdit || (int)$editBoard['parent_id'] === 0) ? 'selected' : '' ?>>als Hauptkategorie erstellen</option>
                        <?php foreach ($boards as $bOpt): ?>
                            <?php if ($isEdit && (int)$bOpt['id'] === $editId) { continue; } ?>
                            <option value="<?= (int)$bOpt['id'] ?>" <?= ($isEdit && (int)$editBoard['parent_id'] === (int)$bOpt['id']) ? 'selected' : '' ?>><?= !empty($bOpt['is_category']) ? '[Kategorie] ' : '' ?><?= $e((string)$bOpt['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label"><strong>Sortierung</strong><span>Reihenfolge in der Forenübersicht (kleinere Zahl zuerst).</span></div>
                <div class="mnc-edit-ctrl"><input type="number" name="sorting" value="<?= $isEdit ? (int)$editBoard['sorting'] : 10 ?>" style="max-width:85px;"></div>
            </div>

            <?php if ($isEdit): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Duplizieren</strong>
                        <span>Speichert eine Kopie dieser Forenkategorie inkl. Teaser-Bild, Rechten &amp; Einstellungen.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox">
                            <input type="checkbox" name="duplicate_confirm" value="1">
                            <span>Als Kopie speichern</span>
                        </label>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Löschen</strong>
                        <span>Löscht die gesamte Kategorie und alle dazugehörigen Themen und Beiträge.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox" style="color:#991b1b;font-weight:600;">
                            <input type="checkbox" name="delete_confirm" value="1">
                            <span>Dieses Board / diese Kategorie beim Speichern dauerhaft löschen</span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mnc-edit-footbar mnc-edit-footbar-center">
            <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
            <a class="mnc-btn" href="index.php?route=forum-boards">Abbrechen</a>
        </div>
    </form>
</section>

<script>
(function () {
    var valInp = document.getElementById('mncForumTeaserVal');
    var grid = document.getElementById('mncForumIconGrid');
    var img = document.getElementById('mncForumTeaserImg');
    var empty = document.getElementById('mncForumTeaserEmpty');
    var fileInp = document.getElementById('mncForumTeaserFile');

    function setPreview(src) {
        if (!img || !empty) return;
        if (!src) {
            img.style.display = 'none';
            img.src = '';
            empty.style.display = '';
        } else {
            img.src = (/^(https?:\/\/|\/|data:)/.test(src) ? src : '../' + src.replace(/^\/+/, ''));
            img.style.display = 'block';
            empty.style.display = 'none';
        }
    }

    if (grid) {
        grid.addEventListener('click', function (ev) {
            var btn = ev.target && ev.target.closest ? ev.target.closest('[data-ft-val]') : null;
            if (!btn) return;
            grid.querySelectorAll('.mnc-cat-icon-tile').forEach(function (b) { b.classList.remove('is-selected'); });
            btn.classList.add('is-selected');
            var val = btn.getAttribute('data-ft-val') || '';
            if (valInp) valInp.value = val;
            setPreview(val);
        });
    }
    if (fileInp) {
        fileInp.addEventListener('change', function () {
            if (fileInp.files && fileInp.files[0]) {
                var r = new FileReader();
                r.onload = function (e) { setPreview(String(e.target && e.target.result ? e.target.result : '')); };
                r.readAsDataURL(fileInp.files[0]);
            }
        });
    }
})();
</script>
<?php endif; ?>
