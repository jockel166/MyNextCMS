<?php
declare(strict_types=1);

use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var string $activePack */
/** @var list<string> $availableThemes */
/** @var array<string, array{slug: string, name: string, created_at: int}> $customPacks */
/** @var list<array{key: string, label: string, active: bool}> $packItems */
/** @var string $search */
/** @var array<string, mixed>|null $editItem */
/** @var bool $zipSupported */
/** @var callable $e */

$customPacks = is_array($customPacks ?? null) ? $customPacks : [];
$packLabel = static function (string $slug) use ($customPacks): string {
    if (str_starts_with($slug, 'pack:')) {
        $ps = substr($slug, 5);
        return (string)($customPacks[$ps]['name'] ?? $ps);
    }
    return match ($slug) {
        'default' => 'Standardvorlagen (schreibgeschützt)',
        'slots' => 'Eigene Vorlagen',
        'mynextgaming' => 'mynextgamingV3',
        'mynextgaming:light' => 'mynextgamingV3 Hell',
        default => $slug,
    };
};
$isCustomPack = str_starts_with($activePack, 'pack:');
$activeCustomName = $isCustomPack ? (string)($customPacks[substr($activePack, 5)]['name'] ?? '') : '';
?>

<?php if ($mode === 'options'): ?>
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <span><?= Icons::svg('settings', 14) ?> Vorlagenpaket Optionen: <?= $e($packLabel($activePack)) ?></span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=templates&amp;pack=<?= $e($activePack) ?>" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);">← Zurück zur Übersicht</a>
        </h2>
        <div class="mnc-edit-table">
            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Neues Vorlagenpaket erstellen</strong>
                    <span>Legt ein eigenes benanntes Vorlagenpaket an, das sofort im Dropdown <em>Vorlagenpaket</em> auswählbar ist.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <form method="post" action="index.php?route=templates" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                        <input type="hidden" name="tpl_action" value="pack_create">
                        <input type="text" name="pack_name" required maxlength="80" placeholder="z. B. Mein Clan Vorlagenpaket" style="min-width:240px;">
                        <label class="mnc-checkbox"><input type="checkbox" name="seed_defaults" value="1" checked><span>Mit Standard-Layout-Blöcken vorbelegen</span></label>
                        <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('plus', 13) ?> Paket erstellen</button>
                    </form>
                </div>
            </div>

            <?php if ($isCustomPack): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Aktuelles Vorlagenpaket umbenennen</strong>
                        <span>Neuer Anzeigename für das gewählte eigene Vorlagenpaket.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <form method="post" action="index.php?route=templates" style="display:flex;flex-wrap:wrap;gap:0.45rem;align-items:center;">
                            <input type="hidden" name="tpl_action" value="pack_rename">
                            <input type="hidden" name="pack" value="<?= $e($activePack) ?>">
                            <input type="text" name="pack_name" value="<?= $e($activeCustomName) ?>" required maxlength="80" style="min-width:240px;">
                            <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 13) ?> Umbenennen</button>
                        </form>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Aktuelles Vorlagenpaket löschen</strong>
                        <span>Löscht dieses eigene Vorlagenpaket samt allen darin gespeicherten Vorlagen unwiderruflich.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <form method="post" action="index.php?route=templates" class="mnc-nav-inline-form" onsubmit="return confirm('Dieses eigene Vorlagenpaket inkl. aller enthaltenen Vorlagen wirklich löschen?');">
                            <input type="hidden" name="tpl_action" value="pack_delete">
                            <input type="hidden" name="pack" value="<?= $e($activePack) ?>">
                            <button type="submit" class="mnc-btn mnc-btn-danger"><?= Icons::svg('trash', 13) ?> Vorlagenpaket löschen</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="mnc-edit-row">
                <div class="mnc-edit-label">
                    <strong>Komplettes Vorlagenpaket als ZIP exportieren</strong>
                    <span>Exportiert alle <?= count($packItems) ?> Vorlagen des gewählten Pakets gesammelt als <code>.mnctemplates.zip</code>.</span>
                </div>
                <div class="mnc-edit-ctrl">
                    <form method="post" action="index.php?route=templates" class="mnc-nav-inline-form">
                        <input type="hidden" name="tpl_action" value="export_pack">
                        <input type="hidden" name="pack" value="<?= $e($activePack) ?>">
                        <button type="submit" class="mnc-btn mnc-btn-primary" <?= $zipSupported ? '' : 'disabled' ?>><?= Icons::svg('download', 14) ?> Vorlagenpaket als ZIP exportieren &gt;&gt;</button>
                    </form>
                </div>
            </div>
            <?php if ($activePack === 'slots'): ?>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Alle eigenen Vorlagen-Overrides zurücksetzen</strong>
                        <span>Entfernt alle gespeicherten HTML-Overrides aus <code>mnc_template_overrides</code> und stellt die Auslieferungswerte wieder her.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <form method="post" action="index.php?route=templates" class="mnc-nav-inline-form" onsubmit="return confirm('Wirklich alle gespeicherten Vorlagen-Overrides zurücksetzen?');">
                            <input type="hidden" name="tpl_action" value="reset_all">
                            <input type="hidden" name="pack" value="slots">
                            <button type="submit" class="mnc-btn mnc-btn-danger"><?= Icons::svg('trash', 14) ?> Alle Overrides zurücksetzen</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php elseif ($mode === 'edit' && $editItem !== null): ?>
    <?php
    $isReadonly = !empty($editItem['readonly']);
    $isNew = !empty($editItem['is_new']);
    $hasOverride = !empty($editItem['has_override']);
    $tplKey = (string)($editItem['key'] ?? '');
    $tplContent = (string)($editItem['content'] ?? '');
    ?>
    <?php if ($isReadonly): ?>
        <div class="mnc-alert mnc-alert-info" style="margin-bottom:0.85rem;">
            <strong>Schreibgeschützte Theme-Vorlage:</strong> Core- &amp; Theme-PHP-Dateien können zur Sicherheit im Browser nur eingesehen, kopiert und exportiert werden. Zum Anlegen eigener HTML-Blöcke wechsle in das Paket <em>Layout-Blöcke &amp; eigene Vorlagen</em>.
        </div>
    <?php elseif (!$isNew && !$hasOverride): ?>
        <div class="mnc-alert mnc-alert-info" style="margin-bottom:0.85rem;">
            <strong>Standard-Vorlage (noch nicht im Frontend aktiv):</strong> Unten siehst du das vorbereitete HTML-Muster für <code><?= $e($tplKey) ?></code>. Erst mit <strong>Speichern</strong> wird dieser Block live im Frontend aktiviert.
        </div>
    <?php endif; ?>

    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <span><?= Icons::svg($isNew ? 'plus' : 'edit', 14) ?> <?= $isNew ? 'Vorlage erstellen' : 'Vorlage bearbeiten' ?></span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=templates&amp;pack=<?= $e($activePack) ?>" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);">← Zurück zur Übersicht</a>
        </h2>

        <form method="post" action="index.php?route=templates" style="margin:0;">
            <input type="hidden" name="tpl_action" value="save">
            <input type="hidden" name="pack" value="<?= $e($activePack) ?>">

            <!-- 1-zeilige Kopfzeile: Vorlagenname links, Vorlagenpaket rechts -->
            <div class="mnc-tpl-edit-head">
                <label for="mnc-tpl-name"><strong>Vorlagenname</strong></label>
                <input type="text" id="mnc-tpl-name" name="slot_key" value="<?= $e($tplKey) ?>" required maxlength="80" <?= ($isReadonly || (!$isNew && $tplKey !== '')) ? 'readonly' : '' ?> placeholder="z. B. partner_box oder home_intro_top">
                <label for="mnc-tpl-pack"><strong>Vorlagenpaket</strong></label>
                <select id="mnc-tpl-pack" disabled>
                    <option selected><?= $e($packLabel($activePack)) ?></option>
                </select>
            </div>

            <!-- Werkzeugleiste: Vorschau / Kopieren / Zurücksetzen links, Suche rechts -->
            <div class="mnc-tpl-toolbar">
                <div class="mnc-tpl-toolbar-grp">
                    <button type="button" class="mnc-btn mnc-btn-sm" id="mnc-tpl-btn-preview"><?= Icons::svg('eye', 12) ?> Vorschau</button>
                    <button type="button" class="mnc-btn mnc-btn-sm" id="mnc-tpl-btn-copy"><?= Icons::svg('layers', 12) ?> Kopieren</button>
                    <?php if (!$isReadonly): ?>
                        <button type="button" class="mnc-btn mnc-btn-sm" id="mnc-tpl-btn-reset">Zurücksetzen</button>
                    <?php endif; ?>
                </div>
                <div class="mnc-tpl-toolbar-grp">
                    <input type="text" id="mnc-tpl-find-input" placeholder="Im Code suchen..." style="width:190px;">
                    <button type="button" class="mnc-btn mnc-btn-sm" id="mnc-tpl-btn-find"><?= Icons::svg('search', 12) ?> Suche</button>
                </div>
            </div>

            <!-- Aufklappbare sichere Live-Vorschau -->
            <div id="mnc-tpl-preview-wrap" class="mnc-tpl-preview-wrap" style="display:none;">
                <div class="mnc-tpl-preview-title">Sichere Live-Vorschau (bereinigtes HTML)</div>
                <div id="mnc-tpl-preview-body" class="mnc-tpl-preview-body"></div>
            </div>

            <!-- Großes vollflächiges Code-Feld -->
            <div class="mnc-tpl-code-wrap">
                <textarea id="mnc-tpl-code" name="content_html" rows="20" class="mnc-tpl-code" <?= $isReadonly ? 'readonly' : '' ?>><?= $e($tplContent) ?></textarea>
                <div class="mnc-tpl-meta-bar">
                    <?php if (!$isReadonly): ?>
                        <label class="mnc-checkbox">
                            <input type="checkbox" name="is_active" value="1" <?= !empty($editItem['is_active']) ? 'checked' : '' ?>>
                            <span>Diese Vorlage im Frontend aktivieren</span>
                        </label>
                    <?php else: ?>
                        <span class="mnc-muted"><?= $e((string)($editItem['desc'] ?? '')) ?></span>
                    <?php endif; ?>
                    <span class="mnc-muted" style="font-size:11px;"><?= $e((string)($editItem['desc'] ?? '')) ?></span>
                </div>
            </div>

            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <?php if (!$isReadonly): ?>
                    <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Speichern</button>
                <?php endif; ?>
                <a class="mnc-btn" href="index.php?route=templates&amp;pack=<?= $e($activePack) ?>">Abbrechen</a>
                <?php if (!$isReadonly && $hasOverride): ?>
                    <button type="submit" form="mnc-tpl-delete-form" class="mnc-btn mnc-btn-danger" onclick="return confirm('Vorlage wirklich löschen bzw. auf Standard zurücksetzen?');"><?= Icons::svg('trash', 13) ?> Löschen</button>
                <?php endif; ?>
            </div>
        </form>

        <?php if (!$isReadonly && $hasOverride): ?>
            <form id="mnc-tpl-delete-form" method="post" action="index.php?route=templates" style="display:none;">
                <input type="hidden" name="tpl_action" value="delete">
                <input type="hidden" name="pack" value="<?= $e($activePack) ?>">
                <input type="hidden" name="slot_key" value="<?= $e($tplKey) ?>">
            </form>
        <?php endif; ?>
    </section>

    <script>
    (function () {
        var ta = document.getElementById('mnc-tpl-code');
        var initialVal = ta ? ta.value : '';
        var pWrap = document.getElementById('mnc-tpl-preview-wrap');
        var pBody = document.getElementById('mnc-tpl-preview-body');
        var btnPrev = document.getElementById('mnc-tpl-btn-preview');
        var btnCopy = document.getElementById('mnc-tpl-btn-copy');
        var btnReset = document.getElementById('mnc-tpl-btn-reset');
        var btnFind = document.getElementById('mnc-tpl-btn-find');
        var inpFind = document.getElementById('mnc-tpl-find-input');

        if (btnPrev && ta && pWrap && pBody) {
            btnPrev.addEventListener('click', function () {
                if (pWrap.style.display === 'none') {
                    var safe = ta.value.replace(/<\s*(script|iframe|object|embed)[\s\S]*?<\s*\/\s*\1\s*>/gi, '');
                    pBody.innerHTML = safe;
                    pWrap.style.display = 'block';
                } else {
                    pWrap.style.display = 'none';
                }
            });
        }
        if (btnCopy && ta) {
            btnCopy.addEventListener('click', function () {
                ta.select();
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(ta.value);
                }
            });
        }
        if (btnReset && ta) {
            btnReset.addEventListener('click', function () {
                ta.value = initialVal;
            });
        }
        if (btnFind && inpFind && ta) {
            var doFind = function () {
                var q = inpFind.value;
                if (!q) return;
                var idx = ta.value.toLowerCase().indexOf(q.toLowerCase());
                if (idx !== -1) {
                    ta.focus();
                    ta.setSelectionRange(idx, idx + q.length);
                }
            };
            btnFind.addEventListener('click', doFind);
            inpFind.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); doFind(); }
            });
        }
    })();
    </script>

<?php else: ?>
    <div class="mnc-banner-warn" style="margin-bottom:0.85rem;">
        <div class="mnc-banner-warn-title"><?= Icons::svg('alert-triangle', 15) ?> Warnung!</div>
        <p style="margin:0;font-weight:700;">
            Das Bearbeiten oder Importieren von Vorlagen aus fremden Quellen kann das Erscheinungsbild und die Stabilität Ihrer Website beeinflussen.
            Importieren Sie nur Vorlagen-Dateien, deren Quelle Sie vertrauen. Eigene HTML-Vorlagen werden automatisch ohne <code>eval()</code> bereinigt; Core-Theme-Dateien bleiben schreibgeschützt.
        </p>
    </div>

    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <span><?= Icons::svg('file-text', 14) ?> Vorlagen erstellen und bearbeiten</span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=styles" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);"><?= Icons::svg('palette', 12) ?> Designs</a>
        </h2>

        <!-- Zeile 1: Vorlagenpaket -->
        <form method="get" action="index.php" style="margin:0;">
            <input type="hidden" name="route" value="templates">
            <div class="mnc-tpl-row mnc-tpl-row-2">
                <div class="mnc-tpl-lbl"><strong>Vorlagenpaket</strong></div>
                <div class="mnc-tpl-mid">
                    <div class="mnc-tpl-inline">
                        <select name="pack" style="min-width:260px;">
                            <option value="default" <?= $activePack === 'default' ? 'selected' : '' ?>><?= $e($packLabel('default')) ?></option>
                            <option value="slots" <?= $activePack === 'slots' ? 'selected' : '' ?>><?= $e($packLabel('slots')) ?></option>
                            <?php foreach ($availableThemes as $tSlug): ?>
                                <?php if ($tSlug === 'default') { continue; } ?>
                                <option value="<?= $e($tSlug) ?>" <?= $activePack === $tSlug ? 'selected' : '' ?>><?= $e($packLabel($tSlug)) ?></option>
                                <?php if ($tSlug === 'mynextgaming'): ?>
                                    <option value="mynextgaming:light" <?= $activePack === 'mynextgaming:light' ? 'selected' : '' ?>><?= $e($packLabel('mynextgaming:light')) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php foreach ($customPacks as $cpSlug => $cpInfo): ?>
                                <?php $cpKey = 'pack:' . $cpSlug; ?>
                                <option value="<?= $e($cpKey) ?>" <?= $activePack === $cpKey ? 'selected' : '' ?>><?= $e($packLabel($cpKey)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Auswählen</button>
                        <a class="mnc-btn mnc-btn-primary mnc-btn-sm" href="index.php?route=templates&amp;pack=<?= $e($activePack) ?>&amp;tab=options"><?= Icons::svg('settings', 12) ?> Optionen</a>
                    </div>
                </div>
            </div>
        </form>

        <!-- Zeile 2: Vorlagen (X) Templates + Suche + 4 Buttons rechts -->
        <form method="post" action="index.php?route=templates" id="mnc-tpl-overview-form" style="margin:0;">
            <input type="hidden" name="tpl_action" value="overview_dispatch">
            <input type="hidden" name="pack" value="<?= $e($activePack) ?>">

            <div class="mnc-tpl-row">
                <div class="mnc-tpl-lbl">
                    <strong>Vorlagen (<span id="mnc-tpl-cnt"><?= count($packItems) ?></span>) Templates</strong>
                    <span>Vorlage markieren und rechts eine Aktion wählen.</span>
                </div>
                <div class="mnc-tpl-mid">
                    <div class="mnc-tpl-inline" style="margin-bottom:0.5rem;">
                        <input type="text" id="mnc-tpl-search" value="<?= $e($search) ?>" placeholder="Vorlage suchen..." style="width:260px;">
                        <button type="button" class="mnc-btn mnc-btn-primary mnc-btn-sm" id="mnc-tpl-search-btn"><?= Icons::svg('search', 12) ?> Suche</button>
                    </div>
                    <select name="selected_tpl" id="mnc-tpl-listbox" size="16" class="mnc-tpl-listbox">
                        <?php foreach ($packItems as $idx => $item): ?>
                            <option value="<?= $e($item['key']) ?>" <?= $idx === 0 ? 'selected' : '' ?>><?= $e($item['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mnc-tpl-act">
                    <button type="submit" name="tpl_cmd" value="edit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('edit', 13) ?> Editieren</button>
                    <button type="submit" name="tpl_cmd" value="export" class="mnc-btn mnc-btn-primary"><?= Icons::svg('download', 13) ?> Exportieren &gt;&gt;</button>
                    <button type="submit" name="tpl_cmd" value="create" class="mnc-btn mnc-btn-primary"><?= Icons::svg('plus', 13) ?> Erstellen</button>
                    <button type="submit" name="tpl_cmd" value="delete" class="mnc-btn mnc-btn-danger" onclick="return confirm('Ausgewählte Vorlage wirklich löschen bzw. auf Standard zurücksetzen?');"><?= Icons::svg('trash', 13) ?> Löschen</button>
                </div>
            </div>
        </form>

        <!-- Zeile 3: Vorlage importieren -->
        <form method="post" action="index.php?route=templates" enctype="multipart/form-data" style="margin:0;">
            <input type="hidden" name="tpl_action" value="import">
            <input type="hidden" name="pack" value="<?= $e($isCustomPack ? $activePack : 'slots') ?>">
            <div class="mnc-tpl-row">
                <div class="mnc-tpl-lbl">
                    <strong>Vorlage importieren</strong>
                    <span><code>.mnctpl.json</code>, <code>.json</code> oder <code>.zip</code></span>
                </div>
                <div class="mnc-tpl-mid">
                    <input type="file" name="template_file" accept=".json,.zip,.mnctpl">
                </div>
                <div class="mnc-tpl-act">
                    <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('upload', 13) ?> Importieren &lt;&lt;</button>
                </div>
            </div>
        </form>
    </section>

    <script>
    (function () {
        var inp = document.getElementById('mnc-tpl-search');
        var btn = document.getElementById('mnc-tpl-search-btn');
        var box = document.getElementById('mnc-tpl-listbox');
        var cnt = document.getElementById('mnc-tpl-cnt');
        if (!inp || !box) return;
        var runFilter = function () {
            var q = inp.value.toLowerCase();
            var vis = 0;
            for (var i = 0; i < box.options.length; i++) {
                var ok = !q || box.options[i].text.toLowerCase().indexOf(q) !== -1;
                box.options[i].style.display = ok ? '' : 'none';
                if (ok) vis++;
            }
            if (cnt) cnt.textContent = String(vis);
        };
        inp.addEventListener('input', runFilter);
        if (btn) btn.addEventListener('click', runFilter);
        box.addEventListener('dblclick', function () {
            var form = document.getElementById('mnc-tpl-overview-form');
            if (!form) return;
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'tpl_cmd';
            hidden.value = 'edit';
            form.appendChild(hidden);
            form.submit();
        });
    })();
    </script>
<?php endif; ?>
