<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var int $selectedId */
/** @var list<array<string, mixed>> $widgets */
/** @var array<string, mixed>|null $editWidget */
/** @var array<string, string> $widgetTypes */
/** @var list<string> $zones */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */

$mode = $mode ?? 'board';
$selectedId = (int)($selectedId ?? 0);
$editWidget = $editWidget ?? null;
$editCfg = is_array($editWidget['config'] ?? null) ? $editWidget['config'] : [];

$zoneLabels = [
    'top' => 'Oben',
    'left' => 'Links',
    'right' => 'Rechts',
    'bottom' => 'Unten',
];
$zonePrefix = [
    'top' => '[oben]',
    'left' => '[links]',
    'right' => '[rechts]',
    'bottom' => '[unten]',
];

$grouped = ['top' => [], 'left' => [], 'right' => [], 'bottom' => []];
foreach ($widgets as $w) {
    $z = (string)($w['zone'] ?? 'left');
    if (!isset($grouped[$z])) {
        $grouped[$z] = [];
    }
    $grouped[$z][] = $w;
}

// Vorselektierte Box bestimmen (aus &sel=, oder erste verfügbare Box)
$activeWidget = null;
foreach ($widgets as $w) {
    if ($selectedId > 0 && (int)$w['id'] === $selectedId) {
        $activeWidget = $w;
        break;
    }
}
if ($activeWidget === null && $widgets !== []) {
    $activeWidget = $grouped['left'][0] ?? $grouped['right'][0] ?? $grouped['top'][0] ?? $grouped['bottom'][0] ?? $widgets[0];
    $selectedId = (int)$activeWidget['id'];
}
$activeLabel = $activeWidget !== null
    ? (($zonePrefix[(string)$activeWidget['zone']] ?? '[' . (string)$activeWidget['zone'] . ']') . ' ' . (int)$activeWidget['sorting'] . ' - ' . (string)$activeWidget['title'])
    : 'Keine Navbox ausgewählt';
?>

<!-- Karte 1: Navigationskategorien verwalten (immer sichtbar, 1:1) -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('layers', 14) ?> Navigationskategorien verwalten</h2>
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label"><strong>Aktion wählen</strong></div>
            <div class="mnc-edit-ctrl">
                <div style="display:flex;flex-direction:column;gap:0.45rem;align-items:flex-start;width:100%;">
                    <select id="mncNavboxActionSelect" size="12" class="mnc-listbox-action" style="width:100%;" ondblclick="if(this.value){window.location.href=this.value;}">
                        <option value="index.php?route=widgets" <?= $mode === 'board' ? 'selected' : '' ?>>Kategorien sortieren/anordnen</option>
                        <option value="index.php?route=widgets&amp;tab=new" <?= ($mode === 'form' && $editWidget === null) ? 'selected' : '' ?>>Neue Kategorie anlegen</option>
                        <?php if ($widgets !== []): ?>
                            <option disabled>────────────────────────</option>
                            <optgroup label="oder bestehende Kategorie ändern">
                                <?php foreach (['left', 'right', 'top', 'bottom'] as $zk): ?>
                                    <?php foreach ($grouped[$zk] as $w): ?>
                                        <?php $wid = (int)$w['id']; ?>
                                        <option value="index.php?route=widgets&amp;edit=<?= $wid ?>" <?= ($editWidget !== null && (int)$editWidget['id'] === $wid) ? 'selected' : '' ?>>
                                            <?= $e(($zonePrefix[$zk] ?? '[' . $zk . ']') . ' ' . (string)$w['title'] . (empty($w['is_active']) ? ' (deaktiviert)' : '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                    <button type="button" class="mnc-btn mnc-btn-primary" onclick="var s=document.getElementById('mncNavboxActionSelect');if(s&&s.value){window.location.href=s.value;}">Auswählen</button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($mode === 'form'): ?>
    <?php
    $curShowTitle = !isset($editCfg['show_title']) || !empty($editCfg['show_title']);
    $curTitleUrl = (string)($editCfg['title_url'] ?? '');
    $curTitleNewTab = !empty($editCfg['title_new_tab']);
    $curCollapsible = (string)($editCfg['collapsible'] ?? 'always');
    $curZone = (string)($editWidget['zone'] ?? 'left');
    $curKey = (string)($editWidget['widget_key'] ?? 'latest_news');
    $curRole = (string)($editWidget['min_role'] ?? 'guest');
    $curActive = $editWidget === null || !empty($editWidget['is_active']);
    ?>
    <!-- Karte 2b: Kategorie Editieren / Neue Kategorie anlegen (alle 11 Felder 1:1) -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg($editWidget !== null ? 'edit' : 'plus', 14) ?> <?= $editWidget !== null ? 'Kategorie Editieren' : 'Neue Kategorie anlegen' ?></h2>
        <form method="post" action="index.php?route=widgets" style="margin:0;">
            <input type="hidden" name="widget_action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editWidget['id'] ?? 0) ?>">

            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Titel</strong><span>Angezeigter Name der Kategorie.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="title" value="<?= $e((string)($editWidget['title'] ?? '')) ?>" required maxlength="120"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Titel anzeigen</strong><span>Soll der Kategorietitel im öffentlichen Bereich angezeigt werden?</span></div>
                    <div class="mnc-edit-ctrl">
                        <div class="mnc-radio-row">
                            <label><input type="radio" name="show_title" value="1" <?= $curShowTitle ? 'checked' : '' ?>> Ja</label>
                            <label><input type="radio" name="show_title" value="0" <?= !$curShowTitle ? 'checked' : '' ?>> Nein</label>
                        </div>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Verlinkung</strong><span>Tragen Sie einen Link ein um den Titel zu verlinken. Kann frei bleiben wenn keine Verlinkung erwünscht ist.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="title_url" value="<?= $e($curTitleUrl) ?>" placeholder="z. B. index.php?route=news"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Link in neuem Fenster öffnen</strong><span>Soll der Verweis des verlinkten Titels in einem neuen Fenster geöffnet werden?</span></div>
                    <div class="mnc-edit-ctrl">
                        <div class="mnc-radio-row">
                            <label><input type="radio" name="title_new_tab" value="1" <?= $curTitleNewTab ? 'checked' : '' ?>> Ja</label>
                            <label><input type="radio" name="title_new_tab" value="0" <?= !$curTitleNewTab ? 'checked' : '' ?>> Nein</label>
                        </div>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Navigationsbox</strong><span>Der Kategorie eine vordefinierte Navigationsbox zuweisen (nur in „links“ / „rechts“; in „oben“ &amp; „unten“ nicht verfügbar).</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <select id="mncWidgetKeySelect" name="widget_key" onchange="mncSyncNavboxForm()">
                            <?php foreach ($widgetTypes as $k => $lbl): ?>
                                <option value="<?= $e($k) ?>" <?= (($curZone === 'top' || $curZone === 'bottom') ? $k === 'nav_link' : $curKey === $k) ? 'selected' : '' ?>><?= $e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ausrichtung</strong><span>Bestimmt wo die Kategorie angezeigt wird.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select id="mncWidgetZoneSelect" name="zone" style="max-width:140px;" onchange="mncSyncNavboxForm()">
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= $e($z) ?>" <?= $curZone === $z ? 'selected' : '' ?>><?= $e(strtolower($zoneLabels[$z] ?? $z)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Aufklappbar</strong><span>Soll die Kategorie erst durch anklicken geöffnet dargestellt werden?</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="collapsible" style="max-width:210px;">
                            <option value="always" <?= $curCollapsible === 'always' ? 'selected' : '' ?>>Immer geöffnet</option>
                            <option value="open" <?= $curCollapsible === 'open' ? 'selected' : '' ?>>Aufklappbar (geöffnet)</option>
                            <option value="closed" <?= $curCollapsible === 'closed' ? 'selected' : '' ?>>Aufklappbar (geschlossen)</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Benutzerstatus</strong><span>Benutzerstatus der notwendig ist damit die Kategorie angezeigt wird.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="min_role" style="max-width:190px;">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $e($r['slug']) ?>" <?= $curRole === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Aktivierung</strong><span>Legt fest ob die Kategorie angezeigt wird.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="is_active" style="max-width:140px;">
                            <option value="1" <?= $curActive ? 'selected' : '' ?>>Aktiv</option>
                            <option value="0" <?= !$curActive ? 'selected' : '' ?>>Inaktiv</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Sortierung</strong><span>Numerische Angabe der Sortierungsreihenfolge.</span></div>
                    <div class="mnc-edit-ctrl"><input type="number" name="sorting" value="<?= (int)($editWidget['sorting'] ?? 10) ?>" style="max-width:95px;"></div>
                </div>
                <div class="mnc-edit-row" id="mncWidgetExtraRow"<?= ($curZone === 'top' || $curZone === 'bottom' || $curKey === 'nav_link') ? ' style="display:none;"' : '' ?>>
                    <div class="mnc-edit-label"><strong>Eintrags-Limit / Inhalt</strong><span>Maximale Anzahl Einträge (1–20) bzw. Text für „Eigene Text-/BBCode-Box“.</span></div>
                    <div class="mnc-edit-ctrl">
                        <div style="display:flex;flex-direction:column;gap:0.4rem;">
                            <input type="number" name="limit" value="<?= (int)($editCfg['limit'] ?? 5) ?>" min="1" max="20" style="max-width:95px;" aria-label="Eintrags-Limit">
                            <textarea name="body" rows="2" placeholder="Optional: Eigener Text / BBCode (nur bei Eigene Text-/BBCode-Box)" style="max-width:460px;"><?= $e((string)($editCfg['body'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>
                <?php if ($editWidget !== null): ?>
                    <div class="mnc-edit-row">
                        <div class="mnc-edit-label">
                            <strong>Löschen</strong>
                            <span>Das Löschen kann nicht rückgängig gemacht werden!</span>
                        </div>
                        <div class="mnc-edit-ctrl">
                            <label class="mnc-checkbox" style="color:#991b1b;font-weight:600;">
                                <input type="checkbox" name="delete_confirm" value="1">
                                <span>Diese Kategorie beim Speichern dauerhaft löschen</span>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                <a class="mnc-btn" href="index.php?route=widgets">Abbrechen</a>
            </div>
        </form>
    </section>
    <script>
    function mncSyncNavboxForm() {
        var z = document.getElementById('mncWidgetZoneSelect');
        var k = document.getElementById('mncWidgetKeySelect');
        var ex = document.getElementById('mncWidgetExtraRow');
        if (!z || !k) return;
        var isBarZone = (z.value === 'top' || z.value === 'bottom');
        if (isBarZone) {
            k.value = 'nav_link';
            for (var i = 0; i < k.options.length; i++) {
                k.options[i].disabled = (k.options[i].value !== 'nav_link');
            }
        } else {
            for (var j = 0; j < k.options.length; j++) {
                k.options[j].disabled = false;
            }
        }
        if (ex) {
            ex.style.display = (isBarZone || k.value === 'nav_link') ? 'none' : '';
        }
    }
    mncSyncNavboxForm();
    </script>

<?php else: ?>
    <!-- Karte 2a: Navigationsleisten (visuelles 4-Zonen-Steuerkreuz, 1:1) -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('compass', 14) ?> Navigationsleisten</h2>
        <form id="mncNavboxBoardForm" method="post" action="index.php?route=widgets" class="mnc-navbox-board" style="margin:0;">
            <input type="hidden" name="widget_action" value="board_op">
            <input type="hidden" name="id" id="mncNavboxSelectedId" value="<?= $selectedId ?>">

            <div class="mnc-navbox-selected-bar">
                Ausgewählte Navbox: <strong id="mncNavboxSelectedLabel"><?= $e($activeLabel) ?></strong>
            </div>

            <!-- OBEN -->
            <div class="mnc-navbox-top-wrap">
                <div class="mnc-navbox-zone-title">Oben</div>
                <div class="mnc-navbox-zone-box is-top">
                    <?php if ($grouped['top'] === []): ?>
                        <div class="mnc-navbox-empty">Keine Boxen in „Oben“</div>
                    <?php else: ?>
                        <?php foreach ($grouped['top'] as $w): ?>
                            <?php $wid = (int)$w['id']; $lbl = '[oben] ' . (int)$w['sorting'] . ' - ' . (string)$w['title']; ?>
                            <button type="button" class="mnc-navbox-item<?= $wid === $selectedId ? ' is-selected' : '' ?>" data-wid="<?= $wid ?>" data-label="<?= $e($lbl) ?>" onclick="mncPickNavbox(this)">
                                <?= (int)$w['sorting'] ?> - <?= $e((string)$w['title']) ?><?php if (empty($w['is_active'])): ?> <span class="mnc-navbox-off">(deaktiviert)</span><?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- MITTE: Steuer-Konsole + Links + Rechts -->
            <div class="mnc-navbox-mid-wrap">
                <div class="mnc-navbox-controls">
                    <div class="mnc-navbox-ctrl-group">
                        <div class="mnc-navbox-ctrl-label">Status</div>
                        <div class="mnc-navbox-btn-row">
                            <button type="submit" name="board_op" value="enable" class="mnc-btn mnc-btn-primary">freigeben</button>
                            <button type="submit" name="board_op" value="disable" class="mnc-btn mnc-btn-primary">sperren</button>
                        </div>
                    </div>
                    <div class="mnc-navbox-ctrl-group">
                        <div class="mnc-navbox-ctrl-label">Sortierung</div>
                        <div class="mnc-navbox-btn-col">
                            <button type="submit" name="board_op" value="up" class="mnc-btn mnc-btn-primary">hoch</button>
                            <button type="submit" name="board_op" value="down" class="mnc-btn mnc-btn-primary">runter</button>
                        </div>
                    </div>
                    <div class="mnc-navbox-ctrl-group">
                        <div class="mnc-navbox-ctrl-label">Ausrichtung</div>
                        <div class="mnc-navbox-dpad">
                            <button type="submit" name="board_op" value="zone_top" class="mnc-btn mnc-btn-primary">oben</button>
                            <div class="mnc-navbox-dpad-mid">
                                <button type="submit" name="board_op" value="zone_left" class="mnc-btn mnc-btn-primary">links</button>
                                <button type="submit" name="board_op" value="zone_right" class="mnc-btn mnc-btn-primary">rechts</button>
                            </div>
                            <button type="submit" name="board_op" value="zone_bottom" class="mnc-btn mnc-btn-primary">unten</button>
                        </div>
                    </div>
                    <div class="mnc-navbox-ctrl-group">
                        <div class="mnc-navbox-ctrl-label">Option</div>
                        <div class="mnc-navbox-btn-row">
                            <button type="submit" name="board_op" value="edit" class="mnc-btn mnc-btn-primary">editieren</button>
                            <button type="submit" name="board_op" value="new" class="mnc-btn mnc-btn-primary">Neu</button>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="mnc-navbox-zone-title">Links</div>
                    <div class="mnc-navbox-zone-box">
                        <?php if ($grouped['left'] === []): ?>
                            <div class="mnc-navbox-empty">Keine Boxen in „Links“</div>
                        <?php else: ?>
                            <?php foreach ($grouped['left'] as $w): ?>
                                <?php $wid = (int)$w['id']; $lbl = '[links] ' . (int)$w['sorting'] . ' - ' . (string)$w['title']; ?>
                                <button type="button" class="mnc-navbox-item<?= $wid === $selectedId ? ' is-selected' : '' ?>" data-wid="<?= $wid ?>" data-label="<?= $e($lbl) ?>" onclick="mncPickNavbox(this)">
                                    <?= (int)$w['sorting'] ?> - <?= $e((string)$w['title']) ?><?php if (empty($w['is_active'])): ?> <span class="mnc-navbox-off">(deaktiviert)</span><?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <div class="mnc-navbox-zone-title" style="text-align:right;">Rechts</div>
                    <div class="mnc-navbox-zone-box">
                        <?php if ($grouped['right'] === []): ?>
                            <div class="mnc-navbox-empty">Keine Boxen in „Rechts“</div>
                        <?php else: ?>
                            <?php foreach ($grouped['right'] as $w): ?>
                                <?php $wid = (int)$w['id']; $lbl = '[rechts] ' . (int)$w['sorting'] . ' - ' . (string)$w['title']; ?>
                                <button type="button" class="mnc-navbox-item<?= $wid === $selectedId ? ' is-selected' : '' ?>" data-wid="<?= $wid ?>" data-label="<?= $e($lbl) ?>" onclick="mncPickNavbox(this)">
                                    <?= (int)$w['sorting'] ?> - <?= $e((string)$w['title']) ?><?php if (empty($w['is_active'])): ?> <span class="mnc-navbox-off">(deaktiviert)</span><?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- UNTEN -->
            <div class="mnc-navbox-bottom-wrap">
                <div class="mnc-navbox-zone-title">Unten</div>
                <div class="mnc-navbox-zone-box is-compact">
                    <?php if ($grouped['bottom'] === []): ?>
                        <div class="mnc-navbox-empty">Keine Boxen in „Unten“</div>
                    <?php else: ?>
                        <?php foreach ($grouped['bottom'] as $w): ?>
                            <?php $wid = (int)$w['id']; $lbl = '[unten] ' . (int)$w['sorting'] . ' - ' . (string)$w['title']; ?>
                            <button type="button" class="mnc-navbox-item<?= $wid === $selectedId ? ' is-selected' : '' ?>" data-wid="<?= $wid ?>" data-label="<?= $e($lbl) ?>" onclick="mncPickNavbox(this)">
                                <?= (int)$w['sorting'] ?> - <?= $e((string)$w['title']) ?><?php if (empty($w['is_active'])): ?> <span class="mnc-navbox-off">(deaktiviert)</span><?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </section>

    <script>
    function mncPickNavbox(btn) {
        document.querySelectorAll('.mnc-navbox-item').forEach(function (el) {
            el.classList.remove('is-selected');
        });
        btn.classList.add('is-selected');
        var idEl = document.getElementById('mncNavboxSelectedId');
        var lblEl = document.getElementById('mncNavboxSelectedLabel');
        if (idEl) idEl.value = btn.getAttribute('data-wid') || '0';
        if (lblEl) lblEl.textContent = btn.getAttribute('data-label') || '';
    }
    </script>
<?php endif; ?>
