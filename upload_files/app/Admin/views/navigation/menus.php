<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var string $sortGroup */
/** @var int $presetParent */
/** @var list<array<string, mixed>> $items */
/** @var array<string, mixed>|null $editItem */
/** @var array<string, array<string, mixed>> $roles */
/** @var callable $e */

$mode = $mode ?? 'overview';
$sortGroup = $sortGroup ?? '';
$presetParent = max(0, (int)($presetParent ?? 0));
$editItem = $editItem ?? null;

$byId = [];
foreach ($items as $it) {
    $byId[(int)$it['id']] = $it;
}

$zoneLabelMap = ['top' => 'oben', 'left' => 'links', 'right' => 'rechts', 'bottom' => 'unten'];
$formatLinkLabel = static function (array $it) use ($byId, $zoneLabelMap): string {
    $z = $zoneLabelMap[(string)($it['menu_zone'] ?? 'top')] ?? (string)($it['menu_zone'] ?? 'top');
    $pid = (int)($it['parent_id'] ?? 0);
    $prefix = '[' . $z . '] ';
    if ($pid > 0 && isset($byId[$pid])) {
        $prefix .= (string)$byId[$pid]['title'] . ' - ';
    } else {
        $prefix .= 'Mainmenü - ';
    }
    return $prefix . (string)$it['title'] . (empty($it['is_active']) ? ' (deaktiviert)' : '');
};

// Eltern-Kategorien für Dropdown (Ebene 1 & 2)
$parentChoices = [0 => 'Hauptebene (Oben / Mainmenü)'];
foreach ($items as $it) {
    if ((int)$it['parent_id'] === 0) {
        $parentChoices[(int)$it['id']] = 'Untermenü: ' . (string)$it['title'];
    }
}

$internalRoutes = [
    'index.php?route=home' => 'Startseite',
    'index.php?route=news' => 'News',
    'index.php?route=articles' => 'Artikel',
    'index.php?route=downloads' => 'Downloads',
    'index.php?route=links' => 'Weblinks',
    'index.php?route=archive' => 'Archiv',
    'index.php?route=forum' => 'Forum',
    'index.php?route=faq' => 'F.A.Q.',
    'index.php?route=guestbook' => 'Gästebuch',
    'index.php?route=polls' => 'Abstimmungen',
    'index.php?route=members' => 'Mitglieder',
    'index.php?route=team' => 'Team',
    'index.php?route=contact' => 'Kontakt',
    'index.php?route=sitemap' => 'Sitemap',
    'index.php?route=submit' => 'Inhalt einreichen',
];
?>

<!-- Karte 1: Links verwalten (immer oben, 1:1) -->
<section class="mnc-card" style="padding:0;overflow:hidden;">
    <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('compass', 14) ?> Links verwalten</h2>

    <!-- 1. Neuen Link erstellen -->
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label">
                <strong>Neuen Link erstellen</strong>
                <span>Wählen Sie die Kategorie / Ebene, in der Sie einen neuen Link erstellen wollen.</span>
            </div>
            <div class="mnc-edit-ctrl">
                <form method="get" action="index.php" class="mnc-navlink-inline" style="margin:0;">
                    <input type="hidden" name="route" value="navigation">
                    <input type="hidden" name="tab" value="new">
                    <select name="parent_id" aria-label="Kategorie für neuen Link">
                        <?php foreach ($parentChoices as $pid => $pLbl): ?>
                            <option value="<?= (int)$pid ?>" <?= ($mode === 'form' && $editItem === null && $presetParent === (int)$pid) ? 'selected' : '' ?>><?= $e($pLbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="mnc-btn mnc-btn-primary">Auswählen</button>
                </form>
            </div>
        </div>
    </div>

    <div class="mnc-navlink-divider"></div>

    <!-- 2. Link editieren -->
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label">
                <strong>Link editieren</strong>
                <span>Wählen Sie einen Link, der editiert werden soll.</span>
            </div>
            <div class="mnc-edit-ctrl">
                <?php if ($items === []): ?>
                    <span class="mnc-muted">Noch keine Links angelegt.</span>
                <?php else: ?>
                    <form method="get" action="index.php" style="display:flex;flex-direction:column;gap:0.45rem;align-items:flex-start;width:100%;margin:0;">
                        <input type="hidden" name="route" value="navigation">
                        <select name="edit" size="<?= min(12, max(5, count($items))) ?>" class="mnc-listbox-action" style="width:100%;" ondblclick="if(this.value){this.form.submit();}">
                            <?php foreach ($items as $it): ?>
                                <?php $iid = (int)$it['id']; ?>
                                <option value="<?= $iid ?>" <?= ($editItem !== null && (int)$editItem['id'] === $iid) ? 'selected' : '' ?>>
                                    <?= $e($formatLinkLabel($it)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-primary">Auswählen</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="mnc-navlink-divider"></div>

    <!-- 3. Links sortieren -->
    <div class="mnc-edit-table">
        <div class="mnc-edit-row">
            <div class="mnc-edit-label">
                <strong>Links sortieren</strong>
                <span>Wählen Sie die Kategorie / Ebene, in der Sie die Links sortieren wollen.</span>
            </div>
            <div class="mnc-edit-ctrl">
                <form method="get" action="index.php" class="mnc-navlink-inline" style="margin:0;">
                    <input type="hidden" name="route" value="navigation">
                    <select name="sort" aria-label="Kategorie zum Sortieren">
                        <option value="all" <?= $sortGroup === 'all' ? 'selected' : '' ?>>Alle Links</option>
                        <?php foreach ($parentChoices as $pid => $pLbl): ?>
                            <option value="<?= (int)$pid ?>" <?= $sortGroup === (string)$pid ? 'selected' : '' ?>><?= $e($pLbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="mnc-btn mnc-btn-primary">Auswählen</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php if ($mode === 'form'): ?>
    <?php
    $isEdit = is_array($editItem);
    $curParent = $isEdit ? (int)$editItem['parent_id'] : $presetParent;
    $curRole = $isEdit ? (string)$editItem['min_role'] : 'guest';
    $curNewTab = $isEdit && !empty($editItem['open_new_tab']);
    $curActive = !$isEdit || !empty($editItem['is_active']);
    $curUrl = $isEdit ? (string)$editItem['url'] : 'index.php?route=';
    ?>

    <!-- Blaue Erklärung zur Ausblendung von Navigationen (&hnav=...) -->
    <div class="mnc-hnav-info">
        <div class="mnc-hnav-info-head">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="#0b66c3" stroke="#ffffff" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <span>Erklärung zur Ausblendung von Navigationen</span>
        </div>
        <div><strong>So werden die einzelnen Links, welche keine Navigation beinhalten sollten, bestückt:</strong></div>
        <div class="mnc-hnav-info-grid">
            <div class="mnc-hnav-code">&raquo; index.php?route=...<strong>&amp;hnav=l</strong></div><div>Wenn die <strong>Linke</strong> Navigation ausgeblendet werden soll.</div>
            <div class="mnc-hnav-code">&raquo; index.php?route=...<strong>&amp;hnav=r</strong></div><div>Wenn die <strong>Rechte</strong> Navigation ausgeblendet werden soll.</div>
            <div class="mnc-hnav-code">&raquo; index.php?route=...<strong>&amp;hnav=o</strong></div><div>Wenn die <strong>Obere</strong> Navigation ausgeblendet werden soll.</div>
            <div class="mnc-hnav-code">&raquo; index.php?route=...<strong>&amp;hnav=u</strong></div><div>Wenn die <strong>Untere</strong> Navigation ausgeblendet werden soll.</div>
            <div class="mnc-hnav-code">&raquo; index.php?route=...<strong>&amp;hnav=lr</strong></div><div>Wenn die <strong>Linke &amp; Rechte</strong> Navigationen ausgeblendet werden sollen.</div>
            <div class="mnc-hnav-code">&raquo; index.php?route=...<strong>&amp;hnav=ou</strong></div><div>Wenn die <strong>Obere &amp; Untere</strong> Navigationen ausgeblendet werden sollen.</div>
            <div class="mnc-hnav-code">&raquo; index.php?route=...<strong>&amp;hnav=all</strong></div><div>Wenn <strong>Alle</strong> Navigationen ausgeblendet werden sollen.</div>
        </div>
    </div>

    <!-- Karte 2a: Link Editieren / Neuen Link erstellen -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg($isEdit ? 'edit' : 'plus', 14) ?> <?= $isEdit ? 'Link Editieren: ' . $e((string)$editItem['title']) . ' (#' . (int)$editItem['id'] . ')' : 'Neuen Link erstellen' ?></h2>
        <form method="post" action="index.php?route=navigation" style="margin:0;">
            <input type="hidden" name="nav_action" value="save">
            <input type="hidden" name="id" value="<?= $isEdit ? (int)$editItem['id'] : 0 ?>">
            <input type="hidden" name="menu_zone" value="<?= $e((string)($editItem['menu_zone'] ?? 'top')) ?>">

            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Linkbeschriftung *</strong><span>Bezeichnung des Links im Menü.</span></div>
                    <div class="mnc-edit-ctrl"><input type="text" name="title" value="<?= $isEdit ? $e((string)$editItem['title']) : '' ?>" required maxlength="100" style="max-width:460px;"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Zieladresse</strong><span>Kann frei bleiben (bzw. <code>#</code>), wenn keine Verlinkung erwünscht ist.</span></div>
                    <div class="mnc-edit-ctrl">
                        <div style="font-size:11.5px;color:var(--mnc-acp-muted, #3b5244);">Ausblenden von Navigationen:</div>
                        <div class="mnc-hnav-btns">
                            <button type="button" onclick="mncApplyHnav('l')">linke</button>
                            <button type="button" onclick="mncApplyHnav('r')">rechte</button>
                            <button type="button" onclick="mncApplyHnav('o')">oben</button>
                            <button type="button" onclick="mncApplyHnav('u')">unten</button>
                            <button type="button" onclick="mncApplyHnav('lr')">linke &amp; rechte</button>
                            <button type="button" onclick="mncApplyHnav('ou')">oben &amp; unten</button>
                            <button type="button" onclick="mncApplyHnav('all')">alle</button>
                        </div>
                        <div style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">
                            <input id="mncNavUrlField" type="text" name="url" value="<?= $e($curUrl) ?>" style="max-width:340px;width:100%;">
                            <select onchange="if(this.value){var u=document.getElementById('mncNavUrlField');if(u){u.value=this.value;}this.selectedIndex=0;}" style="max-width:210px;" aria-label="Interne Seite einfügen">
                                <option value="">Interne Seite einfügen…</option>
                                <?php foreach ($internalRoutes as $rUrl => $rLabel): ?>
                                    <option value="<?= $e($rUrl) ?>"><?= $e($rLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Zielfenster</strong><span>Bestimmt in welchem Browserfenster die verlinkte Seite geöffnet wird.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <select name="open_new_tab">
                            <option value="0" <?= !$curNewTab ? 'selected' : '' ?>>Link im selben Fenster öffnen</option>
                            <option value="1" <?= $curNewTab ? 'selected' : '' ?>>Link in neuem Fenster öffnen</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Kategorie / Übergeordnet</strong><span>Bis zu 3 Ebenen (Hauptebene, Untermenü, Unter-Untermenü).</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <select name="parent_id">
                            <option value="0" <?= $curParent === 0 ? 'selected' : '' ?>>Hauptebene (Ebene 1)</option>
                            <?php foreach ($items as $it): ?>
                                <?php if ($isEdit && (int)$it['id'] === (int)$editItem['id']) { continue; } ?>
                                <option value="<?= (int)$it['id'] ?>" <?= $curParent === (int)$it['id'] ? 'selected' : '' ?>>
                                    #<?= (int)$it['id'] ?> – <?= $e((string)$it['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Sortierung</strong><span>Numerische Angabe der Sortierungsreihenfolge.</span></div>
                    <div class="mnc-edit-ctrl"><input type="number" name="sorting" value="<?= (int)($editItem['sorting'] ?? 10) ?>" style="max-width:95px;"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Benutzerstatus</strong><span>Mindestrolle für die Anzeige dieses Links.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="min_role" size="6" class="mnc-role-listbox">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $e($r['slug']) ?>" <?= $curRole === (string)$r['slug'] ? 'selected' : '' ?>><?= $e($r['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Aktivierung</strong><span>Legt fest ob der Link angezeigt wird.</span></div>
                    <div class="mnc-edit-ctrl">
                        <select name="is_active" style="max-width:140px;">
                            <option value="1" <?= $curActive ? 'selected' : '' ?>>Aktiv</option>
                            <option value="0" <?= !$curActive ? 'selected' : '' ?>>Inaktiv</option>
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
                                <span>Diesen Link beim Speichern dauerhaft löschen</span>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <button type="submit" class="mnc-btn mnc-btn-primary">Speichern</button>
                <a class="mnc-btn" href="index.php?route=navigation">Abbrechen</a>
            </div>
        </form>
    </section>

    <script>
    function mncApplyHnav(code) {
        var el = document.getElementById('mncNavUrlField');
        if (!el) return;
        var val = el.value.trim();
        if (val === '' || val === '#') val = 'index.php?route=home';
        val = val.replace(/([?&])hnav=[a-z]+/gi, '').replace(/[?&]+$/, '');
        var sep = val.indexOf('?') === -1 ? '?' : '&';
        el.value = val + sep + 'hnav=' + code;
    }
    </script>

<?php elseif ($mode === 'sort'): ?>
    <?php
    $sortItems = array_values(array_filter($items, static function (array $it) use ($sortGroup): bool {
        if ($sortGroup === 'all') {
            return true;
        }
        return (string)((int)$it['parent_id']) === $sortGroup;
    }));
    $sortTitle = $sortGroup === 'all'
        ? 'Alle Links'
        : ($parentChoices[(int)$sortGroup] ?? ('Kategorie #' . $sortGroup));
    ?>
    <!-- Karte 2b: Links sortieren -->
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;"><?= Icons::svg('layers', 14) ?> Links sortieren &ndash; <?= $e($sortTitle) ?> (<?= count($sortItems) ?>)</h2>
        <?php if ($sortItems === []): ?>
            <p class="mnc-muted" style="margin:0;padding:0.85rem;">Keine Links in dieser Kategorie vorhanden.</p>
        <?php else: ?>
            <div class="mnc-table-wrap">
                <table class="mnc-table" style="margin:0;border:0;">
                    <thead>
                        <tr>
                            <th style="width:65px;">Sort.</th>
                            <th>Linkbeschriftung</th>
                            <th>Zieladresse</th>
                            <th style="width:220px;text-align:right;">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sortItems as $it): ?>
                        <?php $iid = (int)$it['id']; ?>
                        <tr>
                            <td><?= (int)$it['sorting'] ?></td>
                            <td>
                                <strong><?= $e((string)$it['title']) ?></strong>
                                <?php if (empty($it['is_active'])): ?><span class="mnc-pill mnc-pill-warn">Inaktiv</span><?php endif; ?>
                            </td>
                            <td><code><?= $e((string)$it['url']) ?></code></td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex;gap:0.25rem;flex-wrap:wrap;justify-content:flex-end;">
                                    <form method="post" action="index.php?route=navigation" class="mnc-nav-inline-form">
                                        <input type="hidden" name="nav_action" value="move_up">
                                        <input type="hidden" name="return_sort" value="<?= $e($sortGroup) ?>">
                                        <input type="hidden" name="id" value="<?= $iid ?>">
                                        <button type="submit" class="mnc-btn mnc-btn-sm" title="Nach oben">&uarr;</button>
                                    </form>
                                    <form method="post" action="index.php?route=navigation" class="mnc-nav-inline-form">
                                        <input type="hidden" name="nav_action" value="move_down">
                                        <input type="hidden" name="return_sort" value="<?= $e($sortGroup) ?>">
                                        <input type="hidden" name="id" value="<?= $iid ?>">
                                        <button type="submit" class="mnc-btn mnc-btn-sm" title="Nach unten">&darr;</button>
                                    </form>
                                    <a class="mnc-acp-icobtn" href="index.php?route=navigation&amp;edit=<?= $iid ?>" title="Link bearbeiten" aria-label="Bearbeiten"><?= Icons::svg('edit', 16) ?></a>
                                    <form method="post" action="index.php?route=navigation" class="mnc-nav-inline-form" onsubmit="return confirm('Diesen Link wirklich löschen?');">
                                        <input type="hidden" name="nav_action" value="delete">
                                        <input type="hidden" name="return_sort" value="<?= $e($sortGroup) ?>">
                                        <input type="hidden" name="id" value="<?= $iid ?>">
                                        <button type="submit" class="mnc-acp-icobtn" title="Link löschen" aria-label="Löschen"><?= Icons::svg('trash', 16) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
