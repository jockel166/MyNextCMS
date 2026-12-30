<?php
declare(strict_types=1);

use MyNextCMS\Core\Security;
use MyNextCMS\Services\Icons;

/** @var array<string, mixed>|null $item */
/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $themes */
/** @var list<array<string, mixed>> $attachments */
/** @var array<string, array<string, mixed>> $roles */
/** @var array<string, string> $typeLabels */
/** @var \MyNextCMS\Core\Config $config */
/** @var string $error */
/** @var callable $e */

$isEdit = $item !== null;
$contentId = $isEdit ? (int)$item['id'] : 0;
$themes = $themes ?? [];
$attachments = $attachments ?? [];
$curType = (string)($item['content_type'] ?? ($_GET['type'] ?? 'news'));
if (!isset($typeLabels[$curType])) {
    $curType = 'news';
}
$isLinkMode = $curType === 'link';
$backListUrl = 'index.php?route=contents';
$curStatus = (string)($item['status'] ?? 'published');

$pubTs = $isEdit && (int)($item['published_at'] ?? 0) > 0 ? (int)$item['published_at'] : time();
$pubVal = date('Y-m-d\TH:i', $pubTs);
$expTs = $isEdit && (int)($item['expires_at'] ?? 0) > 0 ? (int)$item['expires_at'] : 0;
$expVal = $expTs > 0 ? date('Y-m-d\TH:i', $expTs) : '';

$dlSizeKb = $isEdit && (int)($item['download_size'] ?? 0) > 0
    ? (string)round(((int)$item['download_size']) / 1024)
    : '';
$attMode = (string)($item['attachment_display_mode'] ?? 'gallery');
$maxUploadMb = isset($config) ? max(1, min(128, $config->getInt('fileservice_max_mb', 10))) : 10;
$downloadFilesList = is_array($downloadFiles ?? null) ? $downloadFiles : [];
$dlOrLinkVal = trim((string)($item['external_url'] ?? ''));
if ($dlOrLinkVal === '' && !empty($item['download_file'])) {
    $dlOrLinkVal = basename((string)$item['download_file']);
}

$sourceFieldVal = trim((string)($item['source_text'] ?? ''));
if ($sourceFieldVal === '') {
    $oldSrcName = trim((string)($item['source_name'] ?? ''));
    $oldSrcUrl = trim((string)($item['source_url'] ?? ''));
    if ($oldSrcName !== '' && $oldSrcUrl !== '') {
        $sourceFieldVal = '[url=' . $oldSrcUrl . ']' . $oldSrcName . '[/url]';
    } elseif ($oldSrcUrl !== '') {
        $sourceFieldVal = $oldSrcUrl;
    } elseif ($oldSrcName !== '') {
        $sourceFieldVal = $oldSrcName;
    }
}
?>
<div class="mnc-acp-page-head" id="mncEditPageHead">
    <h1><?= Icons::svg($isEdit ? 'edit' : 'plus', 17) ?> <?= $isEdit ? 'Inhalt bearbeiten' : 'Inhalt verfassen' ?></h1>
    <a class="mnc-btn mnc-btn-sm" href="<?= $e($backListUrl) ?>">Zurück zur Übersicht</a>
</div>

<?php if ($error !== ''): ?>
    <div class="mnc-alert mnc-alert-danger"><?= $e($error) ?></div>
<?php endif; ?>

<section class="mnc-card" id="mncContentPreviewBox" style="display:none;padding:0;overflow:hidden;margin-bottom:0.85rem;border:1px solid var(--mnc-acp-accent, #16a34a);">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
        <span><?= Icons::svg('eye', 15) ?> Live-Vorschau: <span id="mncPrevTitleHead"></span></span>
        <button type="button" class="mnc-btn mnc-btn-sm" id="mncClosePreviewBtn" style="background:rgba(255,255,255,0.2);color:#fff;border-color:rgba(255,255,255,0.5);">Vorschau schließen</button>
    </h2>
    <div style="padding:1rem;background:#fff;line-height:1.6;">
        <div id="mncPrevTeaserFloat" style="display:none;float:right;margin:0 0 0.75rem 1rem;max-width:140px;">
            <a id="mncPrevTeaserLink" href="" data-mnc-lightbox="1" title="Aufmacher-Grafik">
                <img id="mncPrevTeaserImg" src="" alt="Aufmacher" style="max-width:100%;height:auto;border-radius:5px;border:1px solid var(--mnc-acp-border, #d5e2da);display:block;">
            </a>
        </div>
        <div id="mncPrevBody" style="min-height:40px;"></div>
        <div style="clear:both;"></div>
        <div id="mncPrevSource" style="display:none;margin-top:0.8rem;padding-top:0.6rem;border-top:1px solid #e2e8f0;font-size:12px;color:#475569;"></div>
    </div>
</section>

<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span id="mncWizardTitle"><?= $isEdit ? ('Inhalt bearbeiten (#' . $contentId . ') – Schritt 1/2') : 'Inhalt verfassen – Schritt 1/2' ?></span>
        <span id="mncStepTabsWrap" style="display:inline-flex;gap:0.35rem;align-items:center;">
            <button type="button" class="mnc-btn mnc-btn-sm" id="mncStepTab1" style="background:rgba(255,255,255,0.28);color:#fff;border-color:rgba(255,255,255,0.65);font-weight:700;">1. Inhalt</button>
            <button type="button" class="mnc-btn mnc-btn-sm" id="mncStepTab2" style="background:rgba(255,255,255,0.12);color:var(--mnc-acp-top-sub, #e6f7ea);border-color:rgba(255,255,255,0.38);">2. Aufmacher &amp; Freigabe</button>
        </span>
    </h2>

    <form method="post" action="index.php?route=content-edit" enctype="multipart/form-data" id="mncContentEditForm" style="margin:0;">
        <input type="hidden" name="id" value="<?= $contentId ?>">
        <input type="hidden" name="pending_attachment_ids" id="mncPendingAttIds" value="">

        <!-- ==================== SEITE 1/2: INHALT & MEDIEN ==================== -->
        <div id="mncStep1Pane">
        <div class="mnc-edit-table">
            <!-- 1. Inhaltstyp & Status -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Inhaltstyp &amp; Status</strong>
                    <span>Bestimmt Bereich (News, Artikel, Inhalt, Download, Link) und Freigabe.</span>
                </div>
                <div class="mnc-edit-ctrl mnc-grid-3">
                    <label class="mnc-field" style="margin:0;">
                        <span>Inhaltstyp</span>
                        <select name="content_type" id="mncContentType">
                            <?php foreach ($typeLabels as $k => $lbl): ?>
                                <option value="<?= $e($k) ?>" <?= $curType === $k ? 'selected' : '' ?>><?= $e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="mnc-field" style="margin:0;">
                        <span>Status / Freigabe</span>
                        <select name="status" id="mncContentStatusSelect">
                            <option value="published" <?= $curStatus === 'published' ? 'selected' : '' ?>>Veröffentlicht (Freigegeben)</option>
                            <option value="draft" <?= $curStatus === 'draft' ? 'selected' : '' ?>>Entwurf (Gesperrt)</option>
                            <option value="pending" <?= $curStatus === 'pending' ? 'selected' : '' ?>>Zur Prüfung</option>
                            <option value="archived" <?= $curStatus === 'archived' ? 'selected' : '' ?>>Archiviert</option>
                        </select>
                    </label>
                    <label class="mnc-field" style="margin:0;">
                        <span>Kategorie</span>
                        <select name="category_id">
                            <option value="0">Ohne Kategorie</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= ((int)($item['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                                    [<?= $e($cat['content_type']) ?>] <?= $e($cat['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </div>

            <!-- 2. Titel & Autor * -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Titel &amp; Autor *</strong>
                    <span>Überschrift des Beitrags sowie angezeigter Autorenname.</span>
                </div>
                <div class="mnc-edit-ctrl" style="display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:0.6rem;">
                    <label class="mnc-field" style="margin:0;">
                        <span>Titel *</span>
                        <input type="text" name="title" id="mncContentTitleInput" value="<?= $e($item['title'] ?? '') ?>" required maxlength="255">
                    </label>
                    <label class="mnc-field" style="margin:0;">
                        <span>Autor</span>
                        <input type="text" name="author_name" value="<?= $e($item['author_name'] ?? ($currentUser['username'] ?? '')) ?>" maxlength="64">
                    </label>
                </div>
            </div>

            <!-- 3. Themenbereich -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Themenbereich</strong>
                    <span>Vorhandenes Thema wählen oder rechts direkt ein neues anlegen.</span>
                </div>
                <div class="mnc-edit-ctrl mnc-grid-2">
                    <label class="mnc-field" style="margin:0;">
                        <span>Themenbereich wählen</span>
                        <select name="theme_id">
                            <option value="0">Keinem Themenbereich zuordnen</option>
                            <?php foreach ($themes as $th): ?>
                                <option value="<?= (int)$th['id'] ?>" <?= ((int)($item['theme_id'] ?? 0) === (int)$th['id']) ? 'selected' : '' ?>>
                                    <?= $e($th['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="mnc-field" style="margin:0;">
                        <span>Neuen Themenbereich erstellen</span>
                        <input type="text" name="new_theme_title" value="" maxlength="160" placeholder="Leer lassen oder neuen Themennamen eingeben...">
                    </label>
                </div>
            </div>

            <!-- 4. Inhaltstext / Beschreibung -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong><span id="mncBodyLabelText"><?= $isLinkMode ? 'Beschreibung' : 'Inhaltstext *' ?></span></strong>
                    <span>BBCode, Smilies &amp; Live-Vorschau. Hochgeladene Bilder lassen sich unten per 1 Klick als <code>[img]</code> einfügen.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="body" id="mncContentBody" rows="14" data-mnc-bbcode="1"<?= $isLinkMode ? '' : ' required' ?>><?= $e($item['body'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- 5. Anzeigeart (Teaser-Bilder) -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Anzeigeart (Teaser-Bilder)</strong>
                    <span>Bei &bdquo;Nur hochladen&ldquo; werden die Bilder nicht automatisch unter dem Inhalt angezeigt &ndash; ideal für manuelle BBCode-Einbindung im Text.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <select name="attachment_display_mode" size="2" class="mnc-listbox-2">
                        <option value="gallery" <?= $attMode !== 'inline_only' ? 'selected' : '' ?>>Bilder als Galerie unter dem Inhalt anzeigen</option>
                        <option value="inline_only" <?= $attMode === 'inline_only' ? 'selected' : '' ?>>Nur hochladen (Manuelle BB-Code Verlinkung)</option>
                    </select>
                    <div style="margin-top:0.45rem;">
                        <button type="submit" name="edit_action" value="save" class="mnc-btn mnc-btn-primary mnc-btn-sm">Anzeigeart speichern</button>
                    </div>
                </div>
            </div>

            <!-- 6. Alle Bilder im Überblick (1:1 wie Screenshot 12-47-54) -->
            <div class="mnc-edit-row" id="mncUploadedWrap" style="<?= $attachments === [] ? 'display:none;' : '' ?>">
                <div class="mnc-edit-label">
                    <strong>Alle Bilder im Überblick</strong>
                    <span>Eingebundene Teaser-Bilder (<span id="mncUploadedCount"><?= count($attachments) ?></span>).</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-img-box">
                        <div class="mnc-img-list" id="mncUploadedGrid">
                            <?php foreach ($attachments as $att): ?>
                                <?php
                                $attId = (int)($att['id'] ?? 0);
                                $attPath = (string)$att['stored_name'];
                                $bbTag = '[img]' . $attPath . '[/img]';
                                $lbTag = '[lightbox=' . $attPath . ']' . $attPath . '[/lightbox]';
                                ?>
                                <div class="mnc-img-row" data-att-id="<?= $attId ?>">
                                    <?php if (!empty($att['is_image'])): ?>
                                        <a href="../<?= $e($attPath) ?>" data-mnc-acp-preview="1" class="mnc-img-row-thumb" title="Vorschau öffnen">
                                            <img src="../<?= $e($attPath) ?>" alt="<?= $e($att['original_name']) ?>">
                                        </a>
                                    <?php else: ?>
                                        <span class="mnc-img-row-thumb"><?= Icons::svg('file-text', 16) ?></span>
                                    <?php endif; ?>
                                    <input type="text" readonly value="<?= $e((string)$att['original_name']) ?>" onclick="this.select();" class="mnc-img-row-name" title="<?= $e($bbTag) ?>">
                                    <span class="mnc-img-row-acts">
                                        <a href="../<?= $e($attPath) ?>" <?= !empty($att['is_image']) ? 'data-mnc-acp-preview="1"' : 'target="_blank" rel="noopener"' ?> class="mnc-ico-btn" title="Original ansehen"><?= Icons::svg('search', 16) ?></a>
                                        <?php if ($attId > 0): ?>
                                            <button type="button" class="mnc-ico-btn" data-del-att="<?= $attId ?>" title="Bild löschen"><?= Icons::svg('delete-circle', 16) ?></button>
                                        <?php endif; ?>
                                        <?php if (!empty($att['is_image'])): ?>
                                            <button type="button" class="mnc-ico-btn" data-set-teaser="<?= $e($attPath) ?>" title="Als Aufmacher-Grafik übernehmen"><?= Icons::svg('edit', 16) ?></button>
                                            <button type="button" class="mnc-ico-btn" data-insert-bb="<?= $e($bbTag) ?>" title="Als [img] in den Text einfügen"><?= Icons::svg('image', 16) ?></button>
                                            <button type="button" class="mnc-ico-btn" data-insert-bb="<?= $e($lbTag) ?>" title="Als [lightbox] (klickbares Vorschaubild) einfügen"><?= Icons::svg('layers', 16) ?></button>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mnc-img-list-foot">
                            <button type="button" class="mnc-btn mnc-btn-primary mnc-btn-sm" id="mncDeleteAllAttsBtn">Alle Bilder entfernen</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. Bilder hochladen -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Bilder hochladen</strong>
                    <span>Mehrere Bilder gleichzeitig per Auswahl oder Drag &amp; Drop hochladen (GIF, JPG, PNG, WebP). Getippter Text bleibt erhalten.<br>Max. Dateigröße: <strong><?= (int)$maxUploadMb ?>M</strong></span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-dropzone" id="mncDropZone">
                        <div class="mnc-dropzone-title">Bilder hier ablegen oder auswählen</div>
                        <div class="mnc-dropzone-sub">Erlaubte Formate: GIF, JPG, PNG, WebP &ndash; HTML5-Upload ohne Flash</div>
                        <input type="file" id="mncAjaxFiles" name="attachment_upload[]" accept="image/gif,image/jpeg,image/png,image/webp" multiple>
                    </div>
                    <div style="display:flex;align-items:center;gap:0.6rem;margin-top:0.45rem;flex-wrap:wrap;">
                        <button type="button" class="mnc-btn" id="mncUploadBtn">Upload starten</button>
                        <span id="mncUploadStatus" class="mnc-muted" style="font-size:11.5px;"></span>
                    </div>
                </div>
            </div>

            <!-- 8. Datei oder Link (1:1 wie Screenshot 12-47-54) -->
            <div class="mnc-edit-row" id="mncExternalUrlRow">
                <div class="mnc-edit-label">
                    <strong><span id="mncExternalUrlHead"><?= $isLinkMode ? 'Ziel-URL (Weblink) *' : 'Datei oder Link' ?></span><span id="mncExternalUrlReq" style="color:#b91c1c;<?= $isLinkMode ? '' : 'display:none;' ?>"> *</span></strong>
                    <span>Angabe einer Datei im Downloadverzeichnis oder vollständiger Link zu einer externen Datei. Mehrere Angaben möglich. Je Zeile eine Angabe.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="external_url" id="mncExternalUrlInput" rows="2" placeholder="Dateiname.rar oder https://..."<?= $isLinkMode ? ' required' : '' ?>><?= $e($dlOrLinkVal) ?></textarea>
                    <details class="mnc-dl-picker" style="margin-top:0.38rem;">
                        <summary style="cursor:pointer;font-size:11.5px;color:var(--mnc-acp-th-text, #145321);font-weight:600;list-style:none;">Download suchen / hinzufügen</summary>
                        <div class="mnc-dl-picker-body">
                            <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;margin-bottom:0.45rem;">
                                <input type="search" id="mncDlSearchInp" placeholder="Datei in uploads/downloads/ suchen..." style="flex:1;min-width:180px;">
                                <label style="display:inline-flex;align-items:center;gap:0.35rem;font-size:11px;white-space:nowrap;">
                                    <span>Neue Datei hochladen:</span>
                                    <input type="file" name="download_upload" style="font-size:11px;">
                                </label>
                            </div>
                            <?php if ($downloadFilesList === []): ?>
                                <div class="mnc-muted" style="font-size:11px;">Noch keine Dateien in <code>uploads/downloads/</code> vorhanden.</div>
                            <?php else: ?>
                                <div class="mnc-dl-picker-list" id="mncDlPickerList">
                                    <?php foreach ($downloadFilesList as $df): ?>
                                        <button type="button" class="mnc-dl-pick-item" data-dl-name="<?= $e($df['name']) ?>" data-dl-kb="<?= (int)$df['size_kb'] ?>">
                                            <span><?= $e($df['name']) ?></span>
                                            <small class="mnc-muted"><?= number_format((int)$df['size_kb'], 0, ',', '.') ?> KB</small>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>
                </div>
            </div>

            <!-- 9. Grösse der Downloaddatei -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Grösse der Downloaddatei</strong>
                    <span>Angabe in kByte.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <input type="number" name="download_size_kb" id="mncDlSizeKbInput" min="0" value="<?= $e($dlSizeKb) ?>" style="width:120px;">
                </div>
            </div>

            <!-- 10. Quelle (für News / Artikel) -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Quelle</strong>
                    <span>Vollständige URL, Name | URL oder mit BBCode formatierter Link. Je Zeile eine Angabe möglich.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <textarea name="source_text" rows="2" maxlength="3000" placeholder="https://www.callofduty.com/... oder [url=https://...]Name[/url]"><?= $e($sourceFieldVal) ?></textarea>
                </div>
            </div>

            <!-- 11. Kurz-Teaser & URL-Slug -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Kurz-Teaser &amp; URL-Slug</strong>
                    <span>Optionaler kurzer Auszug für Listen und individueller URL-Pfad (leer = automatisch).</span>
                </div>
                <div class="mnc-edit-ctrl mnc-grid-2" style="align-items:start;">
                    <textarea name="teaser" rows="2" maxlength="1000" placeholder="Optionaler kurzer Einleitungstext für News-/Artikellisten..."><?= $e($item['teaser'] ?? '') ?></textarea>
                    <label class="mnc-field" style="margin:0;">
                        <span>URL-Slug (optional)</span>
                        <input type="text" name="slug" value="<?= $e($item['slug'] ?? '') ?>" maxlength="180" placeholder="automatisch-aus-titel">
                    </label>
                </div>
            </div>

            <!-- 12. Optionen (1:1 wie Screenshot 12-47-54) -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Optionen</strong>
                    <span>
                        <em style="color:#b91c1c;font-style:normal;">*</em> Zugriffszähler für Counter, Downloadanzahl und Bewertungen zurücksetzen<br>
                        <em style="color:#b91c1c;font-style:normal;">**</em> nur Artikel, Links und Downloads<br>
                        <em style="color:#b91c1c;font-style:normal;">***</em> nur Artikel, News, Links und Downloads<br>
                        <em style="color:#b91c1c;font-style:normal;">****</em> nur Artikel, News und Inhalte (Content)
                    </span>
                </div>
                <div class="mnc-edit-ctrl">
                    <div class="mnc-opt-grid" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:0.32rem 1.25rem;max-width:520px;">
                        <label class="mnc-checkbox">
                            <input type="checkbox" name="is_pinned" value="1" <?= !empty($item['is_pinned']) ? 'checked' : '' ?>>
                            <span>Oben anpinnen</span>
                        </label>
                        <label class="mnc-checkbox">
                            <input type="hidden" name="allow_rating" value="0">
                            <input type="checkbox" name="allow_rating" value="1" <?= !isset($item['allow_rating']) || !empty($item['allow_rating']) ? 'checked' : '' ?>>
                            <span>Bewertungen möglich <em style="color:#b91c1c;font-style:normal;">**</em></span>
                        </label>
                        <label class="mnc-checkbox">
                            <input type="checkbox" name="require_dl_terms" value="1" <?= !empty($item['require_dl_terms']) ? 'checked' : '' ?>>
                            <span>Downloadbedingungen verlangen</span>
                        </label>
                        <label class="mnc-checkbox">
                            <input type="checkbox" name="allow_comments" value="1" <?= !isset($item['allow_comments']) || !empty($item['allow_comments']) ? 'checked' : '' ?>>
                            <span>Kommentare möglich <em style="color:#b91c1c;font-style:normal;">***</em></span>
                        </label>
                        <label class="mnc-checkbox">
                            <input type="hidden" name="is_broken" value="0">
                            <input type="checkbox" name="is_broken" value="1" <?= !empty($item['is_broken']) ? 'checked' : '' ?>>
                            <span>Als defekt markiert</span>
                        </label>
                        <label class="mnc-checkbox">
                            <input type="hidden" name="allow_print" value="0">
                            <input type="checkbox" name="allow_print" value="1" <?= !isset($item['allow_print']) || !empty($item['allow_print']) ? 'checked' : '' ?>>
                            <span>PDF / Druckansicht möglich <em style="color:#b91c1c;font-style:normal;">****</em></span>
                        </label>
                        <span></span>
                        <label class="mnc-checkbox">
                            <input type="checkbox" id="mncOptFreigabe" value="1" <?= $curStatus === 'published' ? 'checked' : '' ?>>
                            <span>Freigabe</span>
                        </label>
                        <?php if ($isEdit): ?>
                            <div style="grid-column:1 / -1;height:4px;"></div>
                            <label class="mnc-checkbox">
                                <input type="checkbox" name="reset_time" value="1">
                                <span>Zeit aktualisieren</span>
                            </label>
                            <label class="mnc-checkbox">
                                <input type="checkbox" name="cont_delete" value="1" onclick="if(this.checked && !confirm('Diesen Inhalt beim Speichern wirklich dauerhaft löschen?')){this.checked=false;}">
                                <span>löschen</span>
                            </label>
                            <label class="mnc-checkbox">
                                <input type="checkbox" name="reset_counter" value="1">
                                <span>Zähler zurücksetzen <em style="color:#b91c1c;font-style:normal;">*</em></span>
                            </label>
                            <label class="mnc-checkbox">
                                <input type="checkbox" name="cont_duplicate" value="1">
                                <span>duplizieren</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 13. Gültigkeitszeitraum & Sichtbarkeit (1:1 TT MM JJJJ SS MM wie Screenshot 12-47-54) -->
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Gültigkeitszeitraum</strong>
                    <span>Zeitraum, in dem der Inhalt verfügbar bleibt.<br>Angabe in der Form TT.MM.JJJJ SS:MM.</span>
                </div>
                <div class="mnc-edit-ctrl" style="display:flex;flex-direction:column;gap:0.4rem;">
                    <div class="mnc-date-row">
                        <input type="text" name="pub_d" value="<?= $e(date('d', $pubTs)) ?>" maxlength="2" placeholder="TT" title="Tag (ab)">
                        <input type="text" name="pub_m" value="<?= $e(date('m', $pubTs)) ?>" maxlength="2" placeholder="MM" title="Monat (ab)">
                        <input type="text" name="pub_y" value="<?= $e(date('Y', $pubTs)) ?>" maxlength="4" placeholder="JJJJ" class="is-year" title="Jahr (ab)">
                        <span class="mnc-date-sep"></span>
                        <input type="text" name="pub_h" value="<?= $e(date('H', $pubTs)) ?>" maxlength="2" placeholder="SS" title="Stunde (ab)">
                        <input type="text" name="pub_min" value="<?= $e(date('i', $pubTs)) ?>" maxlength="2" placeholder="MM" title="Minute (ab)">
                        <label style="display:inline-flex;align-items:center;gap:0.4rem;margin-left:0.9rem;font-size:11.5px;">
                            <span class="mnc-muted">Sichtbar ab Rolle:</span>
                            <select name="min_role" style="width:auto;min-width:130px;">
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $e($r['slug']) ?>" <?= (($item['min_role'] ?? 'guest') === $r['slug']) ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <div class="mnc-date-row">
                        <input type="text" name="exp_d" value="<?= $expTs > 0 ? $e(date('d', $expTs)) : '' ?>" maxlength="2" placeholder="TT" title="Tag (bis, optional)">
                        <input type="text" name="exp_m" value="<?= $expTs > 0 ? $e(date('m', $expTs)) : '' ?>" maxlength="2" placeholder="MM" title="Monat (bis, optional)">
                        <input type="text" name="exp_y" value="<?= $expTs > 0 ? $e(date('Y', $expTs)) : '' ?>" maxlength="4" placeholder="JJJJ" class="is-year" title="Jahr (bis, optional)">
                        <span class="mnc-date-sep"></span>
                        <input type="text" name="exp_h" value="<?= $expTs > 0 ? $e(date('H', $expTs)) : '' ?>" maxlength="2" placeholder="SS" title="Stunde (bis, optional)">
                        <input type="text" name="exp_min" value="<?= $expTs > 0 ? $e(date('i', $expTs)) : '' ?>" maxlength="2" placeholder="MM" title="Minute (bis, optional)">
                    </div>
                </div>
            </div>
        </div>

        <!-- Fußleiste Seite 1/2 -->
        <div class="mnc-edit-footbar">
            <a class="mnc-btn" href="<?= $e($backListUrl) ?>">Abbrechen</a>
            <div style="display:flex;gap:0.45rem;align-items:center;flex-wrap:wrap;">
                <button type="button" class="mnc-btn" id="mncOpenPreviewBtn"><?= Icons::svg('eye', 13) ?> Vorschau</button>
                <?php if ($isEdit): ?>
                    <button type="submit" name="edit_action" value="duplicate" class="mnc-btn"><?= Icons::svg('layers', 13) ?> Duplizieren</button>
                    <button type="submit" name="edit_action" value="delete" class="mnc-btn mnc-btn-danger" onclick="return confirm('Diesen Inhalt dauerhaft löschen?');"><?= Icons::svg('trash', 13) ?> Löschen</button>
                    <button type="submit" name="edit_action" value="save" class="mnc-btn"><?= Icons::svg('check', 13) ?> Direkt speichern</button>
                <?php endif; ?>
                <button type="button" class="mnc-btn mnc-btn-primary" id="mncNextStepBtn">Weiter &raquo;</button>
            </div>
        </div>
        </div><!-- /#mncStep1Pane -->

        <!-- ==================== SEITE 2/2: AUFMACHER, FREIGABE & LINK (1:1 WIE SCREENSHOT 11-39-32) ==================== -->
        <?php
        $curTeaserImg = trim((string)($item['teaser_image'] ?? ''));
        $availCatImgs = is_array($catImages ?? null) ? $catImages : [];
        $navTargetsList = is_array($navLinkTargets ?? null) ? $navLinkTargets : [];
        ?>
        <div id="mncStep2Pane" style="display:none;">
            <div class="mnc-edit-table mnc-step2-table">
                <!-- Aufmacher Vorlage -->
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Aufmacher Vorlage:</strong>
                    </div>
                    <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;">
                            <input type="radio" name="teaser_template_mode" value="dropdown" id="mncTeaserModeDrop">
                            <span>Drop Down Vorlage</span>
                        </label>
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;">
                            <input type="radio" name="teaser_template_mode" value="standard" id="mncTeaserModeStd" checked>
                            <span>Standard Vorlage</span>
                        </label>
                        <button type="button" class="mnc-btn mnc-btn-primary mnc-btn-sm" id="mncTeaserToggleBtn">Vorlage wechseln</button>
                    </div>
                </div>

                <!-- Aufmacher-Grafik -->
                <div class="mnc-edit-row is-top">
                    <div class="mnc-edit-label">
                        <strong>Aufmacher-Grafik:</strong>
                        <div id="mncTeaserPreviewWrap" class="mnc-step2-preview" style="<?= $curTeaserImg === '' ? 'display:none;' : '' ?>">
                            <img id="mncTeaserPreviewImg" src="<?= $curTeaserImg !== '' ? ('../' . $e($curTeaserImg)) : '' ?>" alt="Aufmacher-Grafik">
                        </div>
                        <span id="mncTeaserPreviewEmpty" style="<?= $curTeaserImg !== '' ? 'display:none;' : '' ?>">Leer = es wird automatisch das Kategorie-Image angezeigt.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <div id="mncTeaserDropBox" style="display:none;">
                            <select name="teaser_image_select" id="mncTeaserImgSelect" style="width:100%;">
                                <option value="">– Keine Aufmacher-Grafik (Kategorie-Image verwenden) –</option>
                                <?php foreach ($availCatImgs as $ci): ?>
                                    <option value="<?= $e($ci) ?>" <?= $curTeaserImg === $ci ? 'selected' : '' ?>><?= $e(basename($ci)) ?> (<?= $e($ci) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="mncTeaserStdBox">
                            <input type="text" name="teaser_image" id="mncTeaserImgInput" value="<?= $e($curTeaserImg) ?>" placeholder="uploads/catimages/... (leer = Kategorie-Image)" maxlength="255">
                        </div>
                    </div>
                </div>

                <!-- Freigabe (Ja / Nein) -->
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Freigabe</strong>
                    </div>
                    <div class="mnc-edit-ctrl" style="display:flex;align-items:center;gap:1.25rem;">
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;">
                            <input type="radio" name="step2_freigabe" id="mncStep2PubYes" value="1" <?= $curStatus === 'published' ? 'checked' : '' ?>>
                            <span>Ja</span>
                        </label>
                        <label style="display:inline-flex;align-items:center;gap:0.3rem;cursor:pointer;">
                            <input type="radio" name="step2_freigabe" id="mncStep2PubNo" value="0" <?= $curStatus !== 'published' ? 'checked' : '' ?>>
                            <span>Nein</span>
                        </label>
                    </div>
                </div>

                <!-- Neuen Link erstellen -->
                <div class="mnc-edit-row is-top">
                    <div class="mnc-edit-label">
                        <strong>Neuen Link erstellen</strong>
                        <span>Kategorie auswählen in der ein Link erstellt werden soll.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <select name="create_nav_target" class="mnc-step2-nav-select">
                            <option value="">verlinken in</option>
                            <?php foreach ($navTargetsList as $nt): ?>
                                <option value="<?= $e((string)$nt['value']) ?>"><?= $e((string)$nt['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Fußleiste Seite 2/2 (1:1 wie Screenshot 11-39-32: Abbrechen links | Zurück + Fertig rechts) -->
            <div class="mnc-edit-footbar">
                <a class="mnc-btn mnc-btn-primary" href="<?= $e($backListUrl) ?>">Abbrechen</a>
                <div style="display:flex;gap:0.45rem;align-items:center;">
                    <button type="button" class="mnc-btn mnc-btn-primary" id="mncPrevStepBtn">Zurück</button>
                    <button type="submit" name="edit_action" value="save" class="mnc-btn mnc-btn-primary">Fertig</button>
                </div>
            </div>
        </div><!-- /#mncStep2Pane -->
    </form>
</section>

<script>
(function(){
    var form = document.getElementById('mncContentEditForm');
    var dropZone = document.getElementById('mncDropZone');
    var fileInput = document.getElementById('mncAjaxFiles');
    var uploadBtn = document.getElementById('mncUploadBtn');
    var statusEl = document.getElementById('mncUploadStatus');
    var wrapEl = document.getElementById('mncUploadedWrap');
    var gridEl = document.getElementById('mncUploadedGrid');
    var countEl = document.getElementById('mncUploadedCount');
    var delAllBtn = document.getElementById('mncDeleteAllAttsBtn');
    var pendingInput = document.getElementById('mncPendingAttIds');
    var teaserInput = document.getElementById('mncTeaserImgInput');
    var bodyTa = document.getElementById('mncContentBody');
    var contentId = <?= (int)$contentId ?>;
    var pendingIds = [];

    function getCsrf() {
        var inp = form ? form.querySelector('input[name="<?= Security::CSRF_FIELD ?>"]') : null;
        return inp ? inp.value : '';
    }

    function insertIntoBody(tag) {
        if (!bodyTa) return;
        var s = bodyTa.selectionStart || bodyTa.value.length;
        var en = bodyTa.selectionEnd || bodyTa.value.length;
        bodyTa.value = bodyTa.value.slice(0, s) + tag + bodyTa.value.slice(en);
        bodyTa.focus();
        bodyTa.selectionStart = bodyTa.selectionEnd = s + tag.length;
    }

    function syncCount() {
        var n = gridEl ? gridEl.querySelectorAll('[data-att-id]').length : 0;
        if (countEl) countEl.textContent = String(n);
        if (wrapEl) wrapEl.style.display = n > 0 ? '' : 'none';
        if (pendingInput) pendingInput.value = pendingIds.join(',');
    }

    function escHtml(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function appendCard(item) {
        if (!gridEl) return;
        var bb = '[img]' + item.stored_name + '[/img]';
        var lb = '[lightbox=' + item.stored_name + ']' + item.stored_name + '[/lightbox]';
        var card = document.createElement('div');
        card.className = 'mnc-img-row';
        card.setAttribute('data-att-id', String(item.id));
        card.innerHTML = (item.is_image
            ? '<a href="../' + escHtml(item.stored_name) + '" data-mnc-acp-preview="1" class="mnc-img-row-thumb" title="Vorschau öffnen"><img src="../' + escHtml(item.stored_name) + '" alt="' + escHtml(item.original_name) + '"></a>'
            : '<span class="mnc-img-row-thumb">FILE</span>')
            + '<input type="text" readonly value="' + escHtml(item.original_name) + '" onclick="this.select();" class="mnc-img-row-name">'
            + '<span class="mnc-img-row-acts">'
            + '<a href="../' + escHtml(item.stored_name) + '" ' + (item.is_image ? 'data-mnc-acp-preview="1"' : 'target="_blank" rel="noopener"') + ' class="mnc-ico-btn" title="Original ansehen"><?= str_replace("'", "\\'", Icons::svg('search', 16)) ?></a>'
            + '<button type="button" class="mnc-ico-btn" data-del-att="' + item.id + '" title="Bild löschen"><?= str_replace("'", "\\'", Icons::svg('delete-circle', 16)) ?></button>'
            + (item.is_image
                ? '<button type="button" class="mnc-ico-btn" data-set-teaser="' + escHtml(item.stored_name) + '" title="Als Aufmacher-Grafik übernehmen"><?= str_replace("'", "\\'", Icons::svg('edit', 16)) ?></button>'
                + '<button type="button" class="mnc-ico-btn" data-insert-bb="' + escHtml(bb) + '" title="Als [img] in den Text einfügen"><?= str_replace("'", "\\'", Icons::svg('image', 16)) ?></button>'
                + '<button type="button" class="mnc-ico-btn" data-insert-bb="' + escHtml(lb) + '" title="Als [lightbox] einfügen"><?= str_replace("'", "\\'", Icons::svg('layers', 16)) ?></button>'
                : '')
            + '</span>';
        gridEl.appendChild(card);
        if (contentId === 0) {
            pendingIds.push(item.id);
        }
        syncCount();
    }

    function uploadFileList(fileList) {
        if (!fileList || fileList.length === 0) {
            if (statusEl) statusEl.textContent = 'Bitte zuerst ein oder mehrere Bilder auswählen.';
            return;
        }
        var fd = new FormData();
        fd.append('<?= Security::CSRF_FIELD ?>', getCsrf());
        fd.append('upload_action', 'upload');
        fd.append('content_id', String(contentId));
        for (var i = 0; i < fileList.length; i++) {
            fd.append('files[]', fileList[i]);
        }
        if (uploadBtn) uploadBtn.disabled = true;
        if (statusEl) statusEl.textContent = 'Lade ' + fileList.length + ' Datei(en) hoch...';

        fetch('index.php?route=content-upload', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (data && data.items && data.items.length > 0) {
                    data.items.forEach(appendCard);
                    if (fileInput) fileInput.value = '';
                    var msg = data.items.length + ' Bild(er) hochgeladen.';
                    if (data.errors && data.errors.length > 0) msg += ' Fehler: ' + data.errors.join(' | ');
                    if (statusEl) statusEl.textContent = msg;
                } else {
                    if (statusEl) statusEl.textContent = (data && data.errors && data.errors.length) ? data.errors.join(' | ') : ((data && data.error) || 'Upload fehlgeschlagen.');
                }
            })
            .catch(function(){
                if (statusEl) statusEl.textContent = 'Netzwerkfehler beim Hochladen.';
            })
            .finally(function(){
                if (uploadBtn) uploadBtn.disabled = false;
            });
    }

    if (uploadBtn && fileInput) {
        uploadBtn.addEventListener('click', function(){ uploadFileList(fileInput.files); });
    }
    if (dropZone) {
        ['dragenter', 'dragover'].forEach(function(ev){
            dropZone.addEventListener(ev, function(e){ e.preventDefault(); e.stopPropagation(); dropZone.classList.add('is-dragover'); });
        });
        ['dragleave', 'drop'].forEach(function(ev){
            dropZone.addEventListener(ev, function(e){ e.preventDefault(); e.stopPropagation(); dropZone.classList.remove('is-dragover'); });
        });
        dropZone.addEventListener('drop', function(e){
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                uploadFileList(e.dataTransfer.files);
            }
        });
    }

    if (gridEl) {
        gridEl.addEventListener('click', function(e){
            var prevLink = e.target && e.target.closest ? e.target.closest('[data-mnc-acp-preview]') : null;
            if (prevLink) {
                return;
            }
            var t = e.target && e.target.closest ? e.target.closest('[data-insert-bb],[data-set-teaser],[data-del-att]') : e.target;
            if (!t || !t.getAttribute) return;
            var bb = t.getAttribute('data-insert-bb');
            if (bb) { insertIntoBody(bb); return; }
            var ts = t.getAttribute('data-set-teaser');
            if (ts && teaserInput) {
                teaserInput.value = ts;
                if (modeStd) { modeStd.checked = true; applyTeaserMode(); }
                updateTeaserPreview(ts);
                if (statusEl) statusEl.textContent = 'Als Aufmacher-Grafik übernommen.';
                return;
            }
            var delId = t.getAttribute('data-del-att');
            if (delId) {
                if (!confirm('Dieses Bild wirklich entfernen?')) return;
                var fd = new FormData();
                fd.append('<?= Security::CSRF_FIELD ?>', getCsrf());
                fd.append('upload_action', 'delete');
                fd.append('attachment_id', delId);
                fetch('index.php?route=content-upload', { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function(r){ return r.json(); })
                    .then(function(d){
                        if (d && d.ok) {
                            var card = gridEl.querySelector('[data-att-id="' + delId + '"]');
                            if (card) card.remove();
                            pendingIds = pendingIds.filter(function(x){ return String(x) !== String(delId); });
                            syncCount();
                        }
                    });
            }
        });
    }

    if (delAllBtn) {
        delAllBtn.addEventListener('click', function(){
            if (!confirm('Wirklich ALLE hochgeladenen Bilder löschen?')) return;
            var fd = new FormData();
            fd.append('<?= Security::CSRF_FIELD ?>', getCsrf());
            fd.append('upload_action', 'delete_all');
            fd.append('content_id', String(contentId));
            fd.append('pending_ids', pendingIds.join(','));
            fetch('index.php?route=content-upload', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r){ return r.json(); })
                .then(function(d){
                    if (d && d.ok && gridEl) {
                        gridEl.innerHTML = '';
                        pendingIds = [];
                        syncCount();
                        if (statusEl) statusEl.textContent = 'Alle Bilder wurden entfernt.';
                    }
                });
        });
    }
    var modeDrop = document.getElementById('mncTeaserModeDrop');
    var modeStd = document.getElementById('mncTeaserModeStd');
    var toggleBtn = document.getElementById('mncTeaserToggleBtn');
    var dropBox = document.getElementById('mncTeaserDropBox');
    var stdBox = document.getElementById('mncTeaserStdBox');
    var selEl = document.getElementById('mncTeaserImgSelect');
    var prevWrap = document.getElementById('mncTeaserPreviewWrap');
    var prevImg = document.getElementById('mncTeaserPreviewImg');
    var prevEmpty = document.getElementById('mncTeaserPreviewEmpty');

    function updateTeaserPreview(val) {
        var clean = (val || '').trim();
        if (clean !== '' && prevImg && prevWrap) {
            prevImg.src = clean.indexOf('http') === 0 || clean.indexOf('/') === 0 ? clean : ('../' + clean);
            prevWrap.style.display = '';
            if (prevEmpty) prevEmpty.style.display = 'none';
        } else {
            if (prevWrap) prevWrap.style.display = 'none';
            if (prevEmpty) prevEmpty.style.display = '';
        }
    }
    function applyTeaserMode() {
        var isDrop = !!(modeDrop && modeDrop.checked);
        if (dropBox) dropBox.style.display = isDrop ? '' : 'none';
        if (stdBox) stdBox.style.display = isDrop ? 'none' : '';
        if (isDrop && selEl) {
            if (teaserInput && teaserInput.value && selEl.value !== teaserInput.value) {
                for (var i = 0; i < selEl.options.length; i++) {
                    if (selEl.options[i].value === teaserInput.value) { selEl.selectedIndex = i; break; }
                }
            }
            updateTeaserPreview(selEl.value);
        } else if (teaserInput) {
            if (selEl && selEl.value) { teaserInput.value = selEl.value; }
            updateTeaserPreview(teaserInput.value);
        }
    }
    if (modeDrop) modeDrop.addEventListener('change', applyTeaserMode);
    if (modeStd) modeStd.addEventListener('change', applyTeaserMode);
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(){
            if (modeDrop && modeStd) {
                if (modeDrop.checked) { modeStd.checked = true; } else { modeDrop.checked = true; }
                applyTeaserMode();
            }
        });
    }
    if (selEl) {
        selEl.addEventListener('change', function(){
            if (teaserInput) teaserInput.value = selEl.value;
            updateTeaserPreview(selEl.value);
        });
    }
    if (teaserInput) {
        teaserInput.addEventListener('input', function(){ updateTeaserPreview(teaserInput.value); });
    }

    // 2-Seiten-Assistent (Schritt 1/2 <-> Schritt 2/2) + Live-Sync Freigabe <-> Status + Link-Modus
    var pane1 = document.getElementById('mncStep1Pane');
    var pane2 = document.getElementById('mncStep2Pane');
    var pageHead = document.getElementById('mncEditPageHead');
    var stepTabsWrap = document.getElementById('mncStepTabsWrap');
    var wizTitle = document.getElementById('mncWizardTitle');
    var tab1 = document.getElementById('mncStepTab1');
    var tab2 = document.getElementById('mncStepTab2');
    var nextBtn = document.getElementById('mncNextStepBtn');
    var prevBtn = document.getElementById('mncPrevStepBtn');
    var titleInp = document.getElementById('mncContentTitleInput');
    var typeSel = document.getElementById('mncContentType');
    var extUrlInp = document.getElementById('mncExternalUrlInput');
    var extUrlReq = document.getElementById('mncExternalUrlReq');
    var extUrlHead = document.getElementById('mncExternalUrlHead');
    var bodyLbl = document.getElementById('mncBodyLabelText');
    var statusSel = document.getElementById('mncContentStatusSelect');
    var pubYes = document.getElementById('mncStep2PubYes');
    var pubNo = document.getElementById('mncStep2PubNo');
    var baseTitle = <?= json_encode($isEdit ? ('Inhalt bearbeiten (#' . $contentId . ')') : 'Inhalt verfassen', JSON_UNESCAPED_UNICODE) ?>;

    function isLinkTypeActive() {
        return !!(typeSel && typeSel.value === 'link');
    }

    function syncTypeRequirements() {
        var lnk = isLinkTypeActive();
        if (bodyTa) bodyTa.required = !lnk;
        if (extUrlInp) extUrlInp.required = lnk;
        if (extUrlReq) extUrlReq.style.display = lnk ? '' : 'none';
        if (extUrlHead) extUrlHead.textContent = lnk ? 'Ziel-URL (Weblink) *' : 'Download / Externer Link';
        if (bodyLbl) bodyLbl.textContent = lnk ? 'Beschreibung' : 'Inhaltstext *';
    }
    if (typeSel) typeSel.addEventListener('change', syncTypeRequirements);
    syncTypeRequirements();

    function goToStep(step) {
        if (step === 2) {
            if (titleInp && !titleInp.reportValidity()) return;
            if (isLinkTypeActive()) {
                if (extUrlInp && !extUrlInp.reportValidity()) return;
            } else {
                if (bodyTa && !bodyTa.reportValidity()) return;
            }
        }
        var isTwo = (step === 2);
        if (pane1) pane1.style.display = isTwo ? 'none' : '';
        if (pane2) pane2.style.display = isTwo ? '' : 'none';
        if (pageHead) pageHead.style.display = isTwo ? 'none' : '';
        if (stepTabsWrap) stepTabsWrap.style.display = isTwo ? 'none' : 'inline-flex';
        if (wizTitle) wizTitle.textContent = baseTitle + (isTwo ? ' – Schritt 2/2' : ' – Schritt 1/2');
        if (tab1) {
            tab1.style.background = isTwo ? 'rgba(255,255,255,0.12)' : 'rgba(255,255,255,0.28)';
            tab1.style.color = isTwo ? 'rgba(255,255,255,0.82)' : '#fff';
            tab1.style.fontWeight = isTwo ? '400' : '700';
        }
        if (tab2) {
            tab2.style.background = isTwo ? 'rgba(255,255,255,0.28)' : 'rgba(255,255,255,0.12)';
            tab2.style.color = isTwo ? '#fff' : 'rgba(255,255,255,0.82)';
            tab2.style.fontWeight = isTwo ? '700' : '400';
        }
        if (isTwo && statusSel && pubYes && pubNo) {
            if (statusSel.value === 'published') { pubYes.checked = true; } else { pubNo.checked = true; }
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    if (nextBtn) nextBtn.addEventListener('click', function(){ goToStep(2); });
    if (prevBtn) prevBtn.addEventListener('click', function(){ goToStep(1); });
    if (tab1) tab1.addEventListener('click', function(){ goToStep(1); });
    if (tab2) tab2.addEventListener('click', function(){ goToStep(2); });
    if (pubYes && statusSel) pubYes.addEventListener('change', function(){ if (pubYes.checked) { statusSel.value = 'published'; if (optFreigabe) optFreigabe.checked = true; } });
    if (pubNo && statusSel) pubNo.addEventListener('change', function(){ if (pubNo.checked && statusSel.value === 'published') { statusSel.value = 'draft'; if (optFreigabe) optFreigabe.checked = false; } });

    var optFreigabe = document.getElementById('mncOptFreigabe');
    if (optFreigabe && statusSel) {
        optFreigabe.addEventListener('change', function(){
            if (optFreigabe.checked) {
                statusSel.value = 'published';
                if (pubYes) pubYes.checked = true;
            } else if (statusSel.value === 'published') {
                statusSel.value = 'draft';
                if (pubNo) pubNo.checked = true;
            }
        });
        statusSel.addEventListener('change', function(){
            optFreigabe.checked = (statusSel.value === 'published');
        });
    }

    // Download suchen / hinzufügen (Datei-Auswahl + automatische KB-Größe)
    var dlSearchInp = document.getElementById('mncDlSearchInp');
    var dlPickerList = document.getElementById('mncDlPickerList');
    var dlSizeKbInp = document.getElementById('mncDlSizeKbInput');
    if (dlSearchInp && dlPickerList) {
        dlSearchInp.addEventListener('input', function(){
            var q = (dlSearchInp.value || '').toLowerCase().trim();
            dlPickerList.querySelectorAll('.mnc-dl-pick-item').forEach(function(btn){
                var nm = (btn.getAttribute('data-dl-name') || '').toLowerCase();
                btn.style.display = (q === '' || nm.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }
    if (dlPickerList) {
        dlPickerList.addEventListener('click', function(ev){
            var btn = ev.target && ev.target.closest ? ev.target.closest('.mnc-dl-pick-item') : null;
            if (!btn) return;
            var fn = btn.getAttribute('data-dl-name') || '';
            var kb = btn.getAttribute('data-dl-kb') || '';
            if (extUrlInp && fn !== '') extUrlInp.value = fn;
            if (dlSizeKbInp && kb !== '') dlSizeKbInp.value = kb;
            var det = dlPickerList.closest('details');
            if (det) det.open = false;
        });
    }

    // Vollständige Live-Vorschau (Titel, Aufmacher-Grafik, BBCode inkl. [IMGLIGHT]/[img]/[lightbox]/Videos/Audio/Smilies & Quelle)
    var openPrevBtn = document.getElementById('mncOpenPreviewBtn');
    var closePrevBtn = document.getElementById('mncClosePreviewBtn');
    var prevBox = document.getElementById('mncContentPreviewBox');
    var prevTitleEl = document.getElementById('mncPrevTitleHead');
    var prevBodyEl = document.getElementById('mncPrevBody');
    var prevTeaserFloat = document.getElementById('mncPrevTeaserFloat');
    var prevTeaserLink = document.getElementById('mncPrevTeaserLink');
    var prevTeaserImg = document.getElementById('mncPrevTeaserImg');
    var prevSrcEl = document.getElementById('mncPrevSource');
    var srcTa = form ? form.querySelector('textarea[name="source_text"]') : null;

    if (prevTeaserImg) {
        prevTeaserImg.onerror = function(){
            if (prevTeaserFloat) prevTeaserFloat.style.display = 'none';
        };
    }

    function openContentPreview() {
        if (!prevBox || !prevBodyEl) return;
        if (prevTitleEl) prevTitleEl.textContent = (titleInp && titleInp.value.trim()) ? titleInp.value.trim() : '(Ohne Titel)';
        var rawBody = bodyTa ? bodyTa.value : '';
        prevBodyEl.innerHTML = (typeof window.MNC_BBCODE_PREVIEW === 'function')
            ? window.MNC_BBCODE_PREVIEW(rawBody)
            : escHtml(rawBody).replace(/\n/g, '<br>');

        var tVal = teaserInput ? teaserInput.value.trim() : '';
        if (tVal !== '' && prevTeaserFloat && prevTeaserImg) {
            var tSrc = (tVal.indexOf('http') === 0 || tVal.indexOf('/') === 0) ? tVal : ('../' + tVal);
            prevTeaserImg.src = tSrc;
            if (prevTeaserLink) prevTeaserLink.href = tSrc;
            prevTeaserFloat.style.display = '';
        } else if (prevTeaserFloat) {
            prevTeaserFloat.style.display = 'none';
        }

        var sVal = srcTa ? srcTa.value.trim() : '';
        if (sVal !== '' && prevSrcEl) {
            prevSrcEl.innerHTML = '<strong>Quelle:</strong> ' + ((typeof window.MNC_BBCODE_PREVIEW === 'function') ? window.MNC_BBCODE_PREVIEW(sVal) : escHtml(sVal));
            prevSrcEl.style.display = '';
        } else if (prevSrcEl) {
            prevSrcEl.style.display = 'none';
        }
        prevBox.style.display = '';
        prevBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    if (openPrevBtn) openPrevBtn.addEventListener('click', openContentPreview);
    if (closePrevBtn && prevBox) closePrevBtn.addEventListener('click', function(){
        prevBox.style.display = 'none';
        if (prevBodyEl) prevBodyEl.innerHTML = '';
    });
})();
</script>
