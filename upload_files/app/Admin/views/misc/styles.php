<?php
declare(strict_types=1);

use MyNextCMS\Models\Style;
use MyNextCMS\Services\Icons;

/** @var string $mode */
/** @var list<array<string, mixed>> $designRows */
/** @var list<array<string, mixed>> $styles */
/** @var list<string> $availableThemes */
/** @var array<string, mixed>|null $editStyle */
/** @var string $copyNotice */
/** @var array<string, string> $varKeys */
/** @var bool $zipSupported */
/** @var callable $e */

$presets = Style::PRESETS;
$editVars = is_array($editStyle['vars'] ?? null) ? $editStyle['vars'] : [];
$editId = (int)($editStyle['id'] ?? 0);
$defaultColors = [
    'page_bg' => '#14532d',
    'header_bg' => '#166534',
    'nav_bg' => '#0f3d21',
    'primary' => '#147a42',
    'sidebar_bg' => '#f1f5f2',
    'surface' => '#ffffff',
    'text' => '#1c2620',
];
?>

<?php if ($mode === 'import'): ?>
    <div class="mnc-banner-warn" style="margin-bottom:0.85rem;">
        <div class="mnc-banner-warn-title"><?= Icons::svg('alert-triangle', 15) ?> Warnung!</div>
        <p style="margin:0;font-weight:700;">
            Das Importieren von Designs oder Theme-Paketen aus fremden Quellen kann das Erscheinungsbild und die Systemsicherheit Ihrer Website beeinflussen.
            Importieren Sie ausschließlich Design-Pakete (<code>.mncdesign.zip</code>, <code>.zip</code> oder <code>.mncstyle.json</code>), deren Quelle Sie vertrauen.
            Das Core-Standardtheme <code>default</code> wird beim Import niemals überschrieben und Custom-CSS wird automatisch bereinigt.
        </p>
    </div>

    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <span><?= Icons::svg('upload', 14) ?> Design importieren</span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=styles" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);">← Zurück zur Übersicht</a>
        </h2>

        <form method="post" action="index.php?route=styles" enctype="multipart/form-data" style="margin:0;">
            <input type="hidden" name="style_action" value="import">

            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Design hochladen und importieren</strong>
                        <span>Wählen Sie die Designdatei auf Ihrem Rechner aus, die Sie importieren möchten.<br>Gültige Designdateien besitzen die Dateiendung <code>.mncdesign.zip</code>, <code>.zip</code> (inkl. aller Theme- &amp; Asset-Ordner) oder <code>.mncstyle.json</code> / <code>.json</code>.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <input type="file" name="design_file" accept=".zip,.json,.mncstyle">
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Design vom Server importieren</strong>
                        <span>Tragen Sie hier den relativen Pfad innerhalb von <code>storage/</code> oder <code>uploads/</code> zur Designdatei ein (Dateiname inkl. Dateiendung).<br>Bsp.: <strong>storage/backups/mein-design.mncdesign.zip</strong></span>
                    </div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <input type="text" name="server_path" placeholder="storage/backups/mein-design.mncdesign.zip" style="min-width:300px;">
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Theme-Ordner aus ZIP entpacken</strong>
                        <span>Wenn das ZIP-Paket einen kompletten Theme-Ordner (<code>theme/&lt;slug&gt;/</code> &amp; <code>assets/themes/&lt;slug&gt;/</code>) enthält, werden alle Unterordner automatisch installiert.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <label class="mnc-checkbox">
                            <input type="checkbox" name="extract_theme_files" value="1" checked <?= $zipSupported ? '' : 'disabled' ?>>
                            <span>Enthaltene Theme- &amp; Asset-Ordner aus ZIP-Paketen automatisch entpacken (Core-Theme <code>default</code> bleibt geschützt)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('upload', 14) ?> Importieren &lt;&lt;</button>
                <a class="mnc-btn" href="index.php?route=styles">Abbrechen</a>
            </div>
        </form>
    </section>

<?php elseif ($mode === 'edit'): ?>
    <?php
    $renderColorField = static function (string $key, string $label, string $fallback) use ($editVars, $e): string {
        $activeVal = (string)($editVars[$key] ?? '');
        $pickerVal = $activeVal !== '' ? $activeVal : $fallback;
        $checked = $activeVal !== '' ? ' checked' : '';
        return '<span class="mnc-design-cfield">'
            . '<label><input type="checkbox" name="use_' . $e($key) . '" value="1"' . $checked . '> ' . $e($label) . '</label>'
            . '<input type="color" name="var_' . $e($key) . '" value="' . $e($pickerVal) . '" data-hex-target="hex_' . $e($key) . '">'
            . '<input type="text" id="hex_' . $e($key) . '" value="' . $e($pickerVal) . '" maxlength="7" data-color-input="var_' . $e($key) . '" data-use-input="use_' . $e($key) . '" class="mnc-design-hex">'
            . '</span>';
    };
    $opt = static fn(string $k, string $def = ''): string => isset($editVars[$k]) ? (string)$editVars[$k] : $def;
    ?>
    <?php if ($copyNotice !== ''): ?>
        <div class="mnc-alert mnc-alert-info" style="margin-bottom:0.85rem;"><?= $e($copyNotice) ?></div>
    <?php endif; ?>

    <section class="mnc-card" id="mnc-des-top" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <span><?= Icons::svg($editId > 0 ? 'edit' : 'plus', 14) ?> <?= $editId > 0 ? 'Design bearbeiten: ' . $e((string)($editStyle['name'] ?? '')) : 'Design erstellen' ?></span>
            <a class="mnc-btn mnc-btn-sm" href="index.php?route=styles" style="background:rgba(255,255,255,0.16);color:#fff;border-color:rgba(255,255,255,0.4);">← Zurück zur Übersicht</a>
        </h2>

        <div class="mnc-design-toc">
            <ul>
                <li><a href="#mnc-sec-basis">• Hintergrund- &amp; Basisangaben</a></li>
                <li><a href="#mnc-sec-deco">• Dekorationsbereiche</a></li>
                <li><a href="#mnc-sec-header">• Kopf- &amp; Logobereich</a></li>
                <li><a href="#mnc-sec-topnav">• Hauptnavigation (oben)</a></li>
                <li><a href="#mnc-sec-leftnav">• Linker Inhaltsbereich (Navigation)</a></li>
                <li><a href="#mnc-sec-rightnav">• Rechter Inhaltsbereich (Navigation)</a></li>
                <li><a href="#mnc-sec-botnav">• Ergänzende Navigation (unten)</a></li>
            </ul>
            <ul>
                <li><a href="#mnc-sec-main-gen">• Hauptinhaltsbereich (Allgemeines)</a></li>
                <li><a href="#mnc-sec-main-links">• Hauptinhaltsbereich (Verweise / Hyperlinks)</a></li>
                <li><a href="#mnc-sec-main-forms">• Hauptinhaltsbereich (Formulare)</a></li>
                <li><a href="#mnc-sec-main-heads">• Hauptinhaltsbereich (Überschriften / Tabellenköpfe)</a></li>
                <li><a href="#mnc-sec-main-misc">• Hauptinhaltsbereich (Sonstiges)</a></li>
                <li><a href="#mnc-sec-copyright">• Website-Informationen (Copyright)</a></li>
                <li><a href="#mnc-des-save">• Speichern</a></li>
            </ul>
        </div>

        <form method="post" action="index.php?route=styles" style="margin:0;">
            <input type="hidden" name="style_action" value="save">
            <input type="hidden" name="id" value="<?= $editId ?>">

            <!-- Kopfblock -->
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Name des Designs *</strong>
                        <span>Geben Sie hier einen Namen für das Design an.</span>
                    </div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <input type="text" name="name" value="<?= $e((string)($editStyle['name'] ?? '')) ?>" required maxlength="120" placeholder="z. B. Clan Smaragd Pro">
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Vorlagenpaket</strong>
                        <span>Wählen Sie hier das zu verwendende Basis-Theme / Vorlagenpaket aus.</span>
                    </div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $bt = Style::cleanBaseTheme((string)($editStyle['base_theme'] ?? 'default')); ?>
                        <select name="base_theme">
                            <?php foreach ($availableThemes as $tSlug): ?>
                                <?php
                                $tLabel = match ($tSlug) {
                                    'default' => 'Standardvorlagen (default – 3-Spalten-Grundpaket)',
                                    'mynextgaming' => 'MyNextGaming Theme-Paket (mynextgamingV3)',
                                    default => 'Installiertes Theme-Paket (' . $tSlug . ')',
                                };
                                ?>
                                <option value="<?= $e($tSlug) ?>" <?= $bt === $tSlug ? 'selected' : '' ?>><?= $e($tLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Farbpreset &amp; Modus</strong>
                        <span>Basis-Farbschema (11 Standardfarben) bzw. Hell-/Dunkel-Modus für Theme-Pakete.</span>
                    </div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?php $cp = Style::normalizePreset((string)($editStyle['color_preset'] ?? 'petrol')); ?>
                        <select name="color_preset" style="width:auto;min-width:190px;">
                            <?php foreach ($presets as $pk => $pl): ?>
                                <option value="<?= $e($pk) ?>" <?= $cp === $pk ? 'selected' : '' ?>><?= $e($pl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php $mm = (string)($editStyle['mng_mode'] ?? 'dark'); ?>
                        <select name="mng_mode" style="width:auto;min-width:155px;">
                            <option value="dark" <?= $mm === 'dark' ? 'selected' : '' ?>>Modus: Dunkel</option>
                            <option value="light" <?= $mm === 'light' ? 'selected' : '' ?>>Modus: Hell</option>
                        </select>
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Grafikverzeichnis</strong>
                        <span>Pfadangabe zum Grafikverzeichnis ausgehend vom Installationsverzeichnis (nutzbar als <code>{IMAGEDIR}</code>).</span>
                    </div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <input type="text" name="opt_image_dir" value="<?= $e($opt('image_dir')) ?>" placeholder="uploads/media">
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Optionale CSS-Datei</strong>
                        <span>Pfadangabe zu einer lokalen CSS-Datei ausgehend vom Installationsverzeichnis.</span>
                    </div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <input type="text" name="opt_css_file" value="<?= $e($opt('css_file')) ?>" placeholder="assets/css/custom.css">
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Optionale Angaben</strong>
                        <span>Zusätzliche CSS-Definitionen als Ergänzungen (100 % sicher ohne <code>eval()</code>). Verwenden Sie <code>{IMAGEDIR}</code> als Platzhalter für das o. g. Grafikverzeichnis.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <textarea name="custom_css" rows="6" style="font-family:ui-monospace,Consolas,monospace;" placeholder=".mnc-classic-title { letter-spacing: 0.02em; }"><?= $e((string)($editStyle['custom_css'] ?? '')) ?></textarea>
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Benutzerauswahl</strong>
                        <span>Soll die Auswahl durch Benutzer im Design-Umschalter („… Ihr Design!“) erlaubt sein?</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <?php $allowSw = ($editStyle === null || !empty($editStyle['allow_user_switch'])); ?>
                        <div class="mnc-design-radios">
                            <label><input type="radio" name="allow_user_switch" value="1" <?= $allowSw ? 'checked' : '' ?>> Ja</label>
                            <label><input type="radio" name="allow_user_switch" value="0" <?= !$allowSw ? 'checked' : '' ?>> Nein</label>
                        </div>
                    </div>
                </div>

                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Portal-Standard</strong>
                        <span>Diesen Style beim Speichern sofort als Standard-Design für alle Besucher aktivieren.</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <?php $isDef = !empty($editStyle['is_default']); ?>
                        <div class="mnc-design-radios">
                            <label><input type="radio" name="is_default" value="1" <?= $isDef ? 'checked' : '' ?>> Ja</label>
                            <label><input type="radio" name="is_default" value="0" <?= !$isDef ? 'checked' : '' ?>> Nein</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1. Hintergrund- & Basisangaben -->
            <div class="mnc-design-sechead" id="mnc-sec-basis">
                <span><?= Icons::svg('palette', 14) ?> Hintergrund- &amp; Basisangaben</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Seitenbreite</strong><span>Bestimmt die maximale Breite der Seite (900–1680 px).</span></div>
                    <div class="mnc-edit-ctrl">
                        <div class="mnc-unit-field"><input type="number" name="portal_width" value="<?= (int)($editStyle['portal_width'] ?? 1120) ?>" min="900" max="1680" style="width:95px;"><span class="mnc-unit-badge">px</span></div>
                        <span class="mnc-muted" style="font-size:11px;">(z. B. 960 Schmal, 1120 Standard, 1280 Breit, 1440 Widescreen)</span>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ausrichtung</strong><span>Horizontale Ausrichtung des Portals im Browserfenster.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $al = $opt('align', 'center'); ?>
                        <select name="opt_align">
                            <option value="center" <?= $al === 'center' ? 'selected' : '' ?>>Zentriert ausrichten</option>
                            <option value="left" <?= $al === 'left' ? 'selected' : '' ?>>Linksbündig ausrichten</option>
                            <option value="right" <?= $al === 'right' ? 'selected' : '' ?>>Rechtsbündig ausrichten</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Außenhintergrundfarbe</strong><span>Hintergrundfarbe außerhalb der Portal-Box.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('page_bg', 'aktiv', '#1e5f74') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundbild &amp; Wiederholung</strong><span>Optionaler Bildpfad (z. B. <code>uploads/media/bg.jpg</code> oder <code>{IMAGEDIR}/bg.jpg</code>).</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <input type="text" name="opt_bg_image" value="<?= $e($opt('bg_image')) ?>" placeholder="uploads/media/hintergrund.jpg" style="max-width:260px;">
                        <?php $brp = $opt('bg_repeat', 'repeat'); ?>
                        <select name="opt_bg_repeat" style="width:auto;min-width:220px;">
                            <?php foreach (Style::BG_REPEATS as $rk => $rl): ?>
                                <option value="<?= $e($rk) ?>" <?= $brp === $rk ? 'selected' : '' ?>><?= $e($rl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftart &amp; Grund-Schriftgröße</strong><span>Standardschriftfamilie und Basisgröße (12–18 px).</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?php $ff = $opt('font_family', ''); ?>
                        <select name="opt_font_family" style="width:auto;min-width:220px;">
                            <?php foreach (Style::FONT_FAMILIES as $fk => $fl): ?>
                                <option value="<?= $e($fk) ?>" <?= $ff === $fk ? 'selected' : '' ?>><?= $e($fl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="mnc-unit-field"><input type="number" name="font_size_px" value="<?= (int)($editStyle['font_size_px'] ?? 14) ?>" min="12" max="18" style="width:72px;"><span class="mnc-unit-badge">px</span></div>
                    </div>
                </div>
            </div>

            <!-- 2. Dekorationsbereiche -->
            <div class="mnc-design-sechead" id="mnc-sec-deco">
                <span><?= Icons::svg('layers', 14) ?> Dekorationsbereiche</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Rahmenfarbe &amp; Rahmenstärke</strong><span>Äußerer Rahmen um Portal, Karten und Boxen.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('border_color', 'aktiv', '#cbd5e1') ?>
                        <?php $bw = $opt('border_width', ''); ?>
                        <select name="opt_border_width" style="width:auto;min-width:150px;">
                            <option value="" <?= $bw === '' ? 'selected' : '' ?>>Rahmen: Standard</option>
                            <option value="0" <?= $bw === '0' ? 'selected' : '' ?>>0 px (kein Rahmen)</option>
                            <option value="1" <?= $bw === '1' ? 'selected' : '' ?>>1 px</option>
                            <option value="2" <?= $bw === '2' ? 'selected' : '' ?>>2 px</option>
                            <option value="3" <?= $bw === '3' ? 'selected' : '' ?>>3 px</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Eckenrundung (Border-Radius)</strong><span>Abrundung der Portal-, Box- und Button-Ecken.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $brad = $opt('border_radius', ''); ?>
                        <select name="opt_border_radius">
                            <option value="" <?= $brad === '' ? 'selected' : '' ?>>Theme-Standard</option>
                            <option value="0" <?= $brad === '0' ? 'selected' : '' ?>>0 px (eckig / klassisch)</option>
                            <option value="3" <?= $brad === '3' ? 'selected' : '' ?>>3 px (dezent)</option>
                            <option value="6" <?= $brad === '6' ? 'selected' : '' ?>>6 px (modern)</option>
                            <option value="10" <?= $brad === '10' ? 'selected' : '' ?>>10 px (stark gerundet)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 3. Kopf- & Logobereich -->
            <div class="mnc-design-sechead" id="mnc-sec-header">
                <span><?= Icons::svg('image', 14) ?> Kopf- &amp; Logobereich</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Header-Hintergrundfarbe</strong><span>Hintergrundfarbe des oberen Kopf-/Bannerbereichs.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('header_bg', 'aktiv', '#144454') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Header-Hintergrundbild &amp; Höhe</strong><span>Optionales Bannerbild (z. B. <code>{IMAGEDIR}/banner.png</code>) und Mindesthöhe.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <input type="text" name="opt_header_image" value="<?= $e($opt('header_image')) ?>" placeholder="uploads/media/banner.png" style="max-width:260px;">
                        <div class="mnc-unit-field"><input type="number" name="opt_header_height" value="<?= $e($opt('header_height')) ?>" min="40" max="420" placeholder="120" style="width:82px;"><span class="mnc-unit-badge">px</span></div>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftart der Kopfzelle</strong><span>Schriftfamilie für den Kopf- &amp; Logobereich.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $hff = $opt('header_font', ''); ?>
                        <select name="opt_header_font">
                            <?php foreach (Style::FONT_FAMILIES as $fk => $fl): ?>
                                <option value="<?= $e($fk) ?>" <?= $hff === $fk ? 'selected' : '' ?>><?= $e($fl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftgröße der Kopfzelle</strong><span>Schriftgröße im Kopfbereich (10–32 px).</span></div>
                    <div class="mnc-edit-ctrl">
                        <div class="mnc-unit-field"><input type="number" name="opt_header_font_size" value="<?= $e($opt('header_font_size')) ?>" min="10" max="32" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftfarbe</strong><span>Standard-Textfarbe im Kopf- &amp; Logobereich.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('header_text', 'aktiv', '#ffffff') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Linkfarbe</strong><span>Farbe von Verweisen im Kopfbereich.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('header_link', 'aktiv', '#ffffff') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hoverfarbe</strong><span>Schriftfarbe bei Mausberührungen im Kopfbereich.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('header_hover', 'aktiv', '#d4ffd3') ?></div>
                </div>
            </div>

            <!-- 4. Hauptnavigation (oben) -->
            <div class="mnc-design-sechead" id="mnc-sec-topnav">
                <span><?= Icons::svg('list', 14) ?> Hauptnavigation (oben)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ausrichtung</strong><span>Legen Sie hier die Ausrichtung der Inhalte der Hauptnavigation fest.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $nal = $opt('nav_align', 'left'); ?>
                        <select name="opt_nav_align">
                            <option value="left" <?= $nal === 'left' ? 'selected' : '' ?>>Linksbündig ausrichten</option>
                            <option value="center" <?= $nal === 'center' ? 'selected' : '' ?>>Zentriert ausrichten</option>
                            <option value="right" <?= $nal === 'right' ? 'selected' : '' ?>>Rechtsbündig ausrichten</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundfarbe der Verweisleiste</strong><span>Hintergrundfarbe der oberen Hauptnavigation.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('nav_bg', 'aktiv', '#0f3340') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundgrafik der Verweisleiste</strong><span>Pfadangabe ausgehend vom Grafikverzeichnis des Designs.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_nav_bg_image" value="<?= $e($opt('nav_bg_image')) ?>" placeholder="z. B. topnav_bg.png"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftart der Verweise</strong><span>Schriftfamilie der oberen Hauptnavigation.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $nff = $opt('nav_font', ''); ?>
                        <select name="opt_nav_font">
                            <?php foreach (Style::FONT_FAMILIES as $fk => $fl): ?>
                                <option value="<?= $e($fk) ?>" <?= $nff === $fk ? 'selected' : '' ?>><?= $e($fl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftgröße der Verweise</strong><span>Schriftgröße in Pixeln (10–24 px).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_nav_font_size" value="<?= $e($opt('nav_font_size')) ?>" min="10" max="24" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftfarbe</strong><span>Standard-Textfarbe der oberen Verweisleiste.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('nav_text', 'aktiv', '#ffffff') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Linkfarbe</strong><span>Farbe der Navigations-Verweise.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('nav_link', 'aktiv', '#ffffff') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hoverfarbe</strong><span>Schriftfarbe bei Mausberührungen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('nav_hover', 'aktiv', '#d4ffd3') ?></div>
                </div>
            </div>

            <!-- 5. Linker Inhaltsbereich (Navigation) -->
            <div class="mnc-design-sechead" id="mnc-sec-leftnav">
                <span><?= Icons::svg('layers', 14) ?> Linker Inhaltsbereich (Navigation)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Breite des linken Inhaltsbereiches</strong><span>Angabe in Pixeln (100–400). Für eine flexible Breite verwenden Sie die Angabe <code>auto</code>.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_left_width" value="<?= $e($opt('left_width')) ?>" placeholder="z. B. 180 oder auto" style="max-width:160px;"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundfarbe des linken Inhaltsbereiches</strong><span>Flächen-Hintergrundfarbe der linken Navigationsboxen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('sidebar_bg', 'aktiv', '#eef3f5') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundgrafik</strong><span>Pfadangabe ausgehend vom Grafikverzeichnis des Designs (oder <code>uploads/...</code>).</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_left_bg_image" value="<?= $e($opt('left_bg_image')) ?>" placeholder="z. B. nav_bg.png"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Wiederholung der Hintergrundgrafik</strong><span>Verhalten der Hintergrundgrafik in der linken Spalte.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $lrep = $opt('left_bg_repeat', 'repeat-y'); ?>
                        <select name="opt_left_bg_repeat">
                            <?php foreach (Style::BG_REPEATS as $rk => $rl): ?>
                                <option value="<?= $e($rk) ?>" <?= $lrep === $rk ? 'selected' : '' ?>><?= $e($rl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Randabstand</strong><span>Innenabstand (Padding) in Pixeln (0–40).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_left_padding" value="<?= $e($opt('left_padding')) ?>" min="0" max="40" placeholder="0" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Einzug</strong><span>Schrifteinzug der Kategorietitel, Angabe in Pixeln (0–80).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_left_indent" value="<?= $e($opt('left_indent')) ?>" min="0" max="80" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ausrichtung der Kategorietitel</strong><span>Legen Sie hier die Ausrichtung der Box-Titel fest.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $lta = $opt('left_title_align', 'left'); ?>
                        <select name="opt_left_title_align">
                            <option value="left" <?= $lta === 'left' ? 'selected' : '' ?>>Linksbündig ausrichten</option>
                            <option value="center" <?= $lta === 'center' ? 'selected' : '' ?>>Zentriert ausrichten</option>
                            <option value="right" <?= $lta === 'right' ? 'selected' : '' ?>>Rechtsbündig ausrichten</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftart</strong><span>Schriftfamilie für den linken Inhaltsbereich.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $lff = $opt('left_font', ''); ?>
                        <select name="opt_left_font">
                            <?php foreach (Style::FONT_FAMILIES as $fk => $fl): ?>
                                <option value="<?= $e($fk) ?>" <?= $lff === $fk ? 'selected' : '' ?>><?= $e($fl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftgröße</strong><span>Schriftgröße im linken Inhaltsbereich (10–24 px).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_left_font_size" value="<?= $e($opt('left_font_size')) ?>" min="10" max="24" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftfarbe</strong><span>Text- und Linkfarbe im linken Inhaltsbereich.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('left_text', 'aktiv', '#01c71a') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hoverfarbe</strong><span>Schriftfarbe bei Mausberührungen im linken Inhaltsbereich.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('left_hover', 'aktiv', '#00ff00') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundfarbe &amp; Text der Kategorieleiste</strong><span>Farben für die Titelbalken der linken Navboxen.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('left_head_bg', 'Hintergrund', '#1e5f74') ?>
                        <?= $renderColorField('left_head_text', 'Text', '#ffffff') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundgrafik der Kategorieleisten</strong><span>Pfadangabe ausgehend vom Grafikverzeichnis des Designs.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_left_head_image" value="<?= $e($opt('left_head_image')) ?>" placeholder="z. B. nav_head.png"></div>
                </div>
            </div>

            <!-- 6. Rechter Inhaltsbereich (Navigation) -->
            <div class="mnc-design-sechead" id="mnc-sec-rightnav">
                <span><?= Icons::svg('layers', 14) ?> Rechter Inhaltsbereich (Navigation)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Breite des rechten Inhaltsbereiches</strong><span>Angabe in Pixeln (100–400). Für eine flexible Breite verwenden Sie die Angabe <code>auto</code>.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_right_width" value="<?= $e($opt('right_width')) ?>" placeholder="z. B. 180 oder auto" style="max-width:160px;"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundfarbe des rechten Inhaltsbereiches</strong><span>Flächen-Hintergrundfarbe der rechten Navigationsboxen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('right_bg', 'aktiv', '#eef3f5') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundgrafik</strong><span>Pfadangabe ausgehend vom Grafikverzeichnis des Designs (oder <code>uploads/...</code>).</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_right_bg_image" value="<?= $e($opt('right_bg_image')) ?>" placeholder="z. B. nav_bg.png"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Wiederholung der Hintergrundgrafik</strong><span>Verhalten der Hintergrundgrafik in der rechten Spalte.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $rrep = $opt('right_bg_repeat', 'repeat-y'); ?>
                        <select name="opt_right_bg_repeat">
                            <?php foreach (Style::BG_REPEATS as $rk => $rl): ?>
                                <option value="<?= $e($rk) ?>" <?= $rrep === $rk ? 'selected' : '' ?>><?= $e($rl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Randabstand</strong><span>Innenabstand (Padding) in Pixeln (0–40).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_right_padding" value="<?= $e($opt('right_padding')) ?>" min="0" max="40" placeholder="0" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Einzug</strong><span>Schrifteinzug der Kategorietitel, Angabe in Pixeln (0–80).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_right_indent" value="<?= $e($opt('right_indent')) ?>" min="0" max="80" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ausrichtung der Kategorietitel</strong><span>Legen Sie hier die Ausrichtung der Box-Titel fest.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $rta = $opt('right_title_align', 'left'); ?>
                        <select name="opt_right_title_align">
                            <option value="left" <?= $rta === 'left' ? 'selected' : '' ?>>Linksbündig ausrichten</option>
                            <option value="center" <?= $rta === 'center' ? 'selected' : '' ?>>Zentriert ausrichten</option>
                            <option value="right" <?= $rta === 'right' ? 'selected' : '' ?>>Rechtsbündig ausrichten</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftart</strong><span>Schriftfamilie für den rechten Inhaltsbereich.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $rff = $opt('right_font', ''); ?>
                        <select name="opt_right_font">
                            <?php foreach (Style::FONT_FAMILIES as $fk => $fl): ?>
                                <option value="<?= $e($fk) ?>" <?= $rff === $fk ? 'selected' : '' ?>><?= $e($fl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftgröße</strong><span>Schriftgröße im rechten Inhaltsbereich (10–24 px).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_right_font_size" value="<?= $e($opt('right_font_size')) ?>" min="10" max="24" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftfarbe</strong><span>Text- und Linkfarbe im rechten Inhaltsbereich.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('right_text', 'aktiv', '#01c71a') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hoverfarbe</strong><span>Schriftfarbe bei Mausberührungen im rechten Inhaltsbereich.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('right_hover', 'aktiv', '#00ff00') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundfarbe &amp; Text der Kategorieleiste</strong><span>Farben für die Titelbalken der rechten Navboxen.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('right_head_bg', 'Hintergrund', '#1e5f74') ?>
                        <?= $renderColorField('right_head_text', 'Text', '#ffffff') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundgrafik der Kategorieleisten</strong><span>Pfadangabe ausgehend vom Grafikverzeichnis des Designs.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_right_head_image" value="<?= $e($opt('right_head_image')) ?>" placeholder="z. B. nav_head.png"></div>
                </div>
            </div>

            <!-- 7. Ergänzende Navigation (unten) -->
            <div class="mnc-design-sechead" id="mnc-sec-botnav">
                <span><?= Icons::svg('list', 14) ?> Ergänzende Navigation (unten)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ausrichtung</strong><span>Legen Sie hier die Ausrichtung der Inhalte der ergänzenden Navigation fest.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $bal = $opt('botnav_align', 'left'); ?>
                        <select name="opt_botnav_align">
                            <option value="left" <?= $bal === 'left' ? 'selected' : '' ?>>Linksbündig ausrichten</option>
                            <option value="center" <?= $bal === 'center' ? 'selected' : '' ?>>Zentriert ausrichten</option>
                            <option value="right" <?= $bal === 'right' ? 'selected' : '' ?>>Rechtsbündig ausrichten</option>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundfarbe der Verweisleiste</strong><span>Hintergrundfarbe der unteren Verweisleiste.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('botnav_bg', 'aktiv', '#0f3340') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundgrafik der Verweisleiste</strong><span>Pfadangabe ausgehend vom Grafikverzeichnis des Designs.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_botnav_bg_image" value="<?= $e($opt('botnav_bg_image')) ?>" placeholder="z. B. botnav_bg.png"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftart der Verweise</strong><span>Schriftfamilie der unteren Navigation.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $bff = $opt('botnav_font', ''); ?>
                        <select name="opt_botnav_font">
                            <?php foreach (Style::FONT_FAMILIES as $fk => $fl): ?>
                                <option value="<?= $e($fk) ?>" <?= $bff === $fk ? 'selected' : '' ?>><?= $e($fl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftgröße der Verweise</strong><span>Schriftgröße in Pixeln (10–24 px).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_botnav_font_size" value="<?= $e($opt('botnav_font_size')) ?>" min="10" max="24" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftfarbe</strong><span>Standard-Textfarbe der unteren Verweisleiste.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('botnav_text', 'aktiv', '#e2e8f0') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Linkfarbe</strong><span>Farbe der Verweise in der unteren Navigation.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('botnav_link', 'aktiv', '#e2e8f0') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hoverfarbe</strong><span>Schriftfarbe bei Mausberührungen.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('botnav_hover', 'aktiv', '#ffffff') ?></div>
                </div>
            </div>

            <!-- 8. Hauptinhaltsbereich (Allgemeines) -->
            <div class="mnc-design-sechead" id="mnc-sec-main-gen">
                <span><?= Icons::svg('file-text', 14) ?> Hauptinhaltsbereich (Allgemeines)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Inhalts-Hintergrund &amp; Textfarbe</strong><span>Hintergrund- und Standard-Schriftfarbe im Hauptbereich.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('surface', 'Hintergrund', '#ffffff') ?>
                        <?= $renderColorField('text', 'Text', '#1e293b') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Karten-Hintergrund &amp; Meta-Text</strong><span>Hintergrund für Inhalts-Boxen/Beiträge sowie gedämpfte Meta-Texte.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('card_bg', 'Karten', '#f8fafc') ?>
                        <?= $renderColorField('muted_text', 'Meta-Text', '#64748b') ?>
                    </div>
                </div>
            </div>

            <!-- 9. Hauptinhaltsbereich (Verweise / Hyperlinks) -->
            <div class="mnc-design-sechead" id="mnc-sec-main-links">
                <span><?= Icons::svg('globe', 14) ?> Hauptinhaltsbereich (Verweise / Hyperlinks)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Linkfarbe, Hover &amp; Unterstreichung</strong><span>Darstellung von Verweisen im Hauptinhaltsbereich.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('link_color', 'Link', '#147a42') ?>
                        <?= $renderColorField('link_hover', 'Hover', '#0f5c31') ?>
                        <?php $lu = $opt('link_underline', 'default'); ?>
                        <select name="opt_link_underline" style="width:auto;min-width:190px;">
                            <option value="default" <?= $lu === 'default' ? 'selected' : '' ?>>Standard-Unterstreichung</option>
                            <option value="hover" <?= $lu === 'hover' ? 'selected' : '' ?>>Nur bei Hover unterstreichen</option>
                            <option value="always" <?= $lu === 'always' ? 'selected' : '' ?>>Immer unterstreichen</option>
                            <option value="never" <?= $lu === 'never' ? 'selected' : '' ?>>Nie unterstreichen</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 10. Hauptinhaltsbereich (Formulare) -->
            <div class="mnc-design-sechead" id="mnc-sec-main-forms">
                <span><?= Icons::svg('edit', 14) ?> Hauptinhaltsbereich (Formulare)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Eingabefelder (Input / Select / Textarea)</strong><span>Hintergrund-, Text- und Rahmenfarbe von Formularfeldern.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('input_bg', 'Hintergrund', '#ffffff') ?>
                        <?= $renderColorField('input_text', 'Text', '#1e293b') ?>
                        <?= $renderColorField('input_border', 'Rahmen', '#cbd5e1') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schaltflächen (Buttons)</strong><span>Hintergrund- und Textfarbe der Primär-Schaltflächen.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('btn_bg', 'Hintergrund', '#147a42') ?>
                        <?= $renderColorField('btn_text', 'Text', '#ffffff') ?>
                    </div>
                </div>
            </div>

            <!-- 11. Hauptinhaltsbereich (Überschriften / Tabellenköpfe) -->
            <div class="mnc-design-sechead" id="mnc-sec-main-heads">
                <span><?= Icons::svg('book', 14) ?> Hauptinhaltsbereich (Überschriften / Tabellenköpfe)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Überschriften (H1–H3)</strong><span>Schriftfarbe der Seiten- und Artikelüberschriften.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('heading_color', 'Textfarbe', '#0f172a') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Tabellenköpfe &amp; Zebra-Zeilen</strong><span>Farben für Tabellen-Header und abwechselnde Tabellenzeilen.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('thead_bg', 'Kopf-BG', '#166534') ?>
                        <?= $renderColorField('thead_text', 'Kopf-Text', '#ffffff') ?>
                        <?= $renderColorField('table_zebra', 'Zebra', '#f4f8f5') ?>
                    </div>
                </div>
            </div>

            <!-- 12. Hauptinhaltsbereich (Sonstiges) -->
            <div class="mnc-design-sechead" id="mnc-sec-main-misc">
                <span><?= Icons::svg('palette', 14) ?> Hauptinhaltsbereich (Sonstiges)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Primär-/Akzentfarbe &amp; Zitat-/Codebox</strong><span>Haupt-Akzentfarbe des Designs sowie Hintergrund für Zitate &amp; Code-Blöcke.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('primary', 'Akzent', '#147a42') ?>
                        <?= $renderColorField('quote_bg', 'Zitat/Code', '#f1f5f9') ?>
                    </div>
                </div>
            </div>

            <!-- 13. Website-Informationen (Copyright) -->
            <div class="mnc-design-sechead" id="mnc-sec-copyright">
                <span><?= Icons::svg('shield', 14) ?> Website-Informationen (Copyright)</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftart</strong><span>Schriftfamilie für den Copyright-/Footer-Bereich.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $ftff = $opt('footer_font', ''); ?>
                        <select name="opt_footer_font">
                            <?php foreach (Style::FONT_FAMILIES as $fk => $fl): ?>
                                <option value="<?= $e($fk) ?>" <?= $ftff === $fk ? 'selected' : '' ?>><?= $e($fl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftgröße</strong><span>Schriftgröße im Footer-Bereich (10–24 px).</span></div>
                    <div class="mnc-edit-ctrl"><div class="mnc-unit-field"><input type="number" name="opt_footer_font_size" value="<?= $e($opt('footer_font_size')) ?>" min="10" max="24" placeholder="12" style="width:72px;"><span class="mnc-unit-badge">px</span></div></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Schriftfarbe &amp; Linkfarbe</strong><span>Text- und Linkfarbe der Website-Informationen.</span></div>
                    <div class="mnc-edit-ctrl" style="gap:0.5rem;">
                        <?= $renderColorField('footer_text', 'Schrift', '#e2e8f0') ?>
                        <?= $renderColorField('footer_link', 'Links', '#ffffff') ?>
                    </div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundfarbe</strong><span>Hintergrundfarbe der untersten Fußzeile.</span></div>
                    <div class="mnc-edit-ctrl"><?= $renderColorField('footer_bg', 'aktiv', '#14532d') ?></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Hintergrundgrafik</strong><span>Legt die Hintergrundgrafik der Website-Informationen fest. Pfadangabe ausgehend vom Grafikverzeichnis des Designs.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact"><input type="text" name="opt_footer_bg_image" value="<?= $e($opt('footer_bg_image')) ?>" placeholder="z. B. footer_bg.png"></div>
                </div>
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label"><strong>Ausrichtung</strong><span>Legt die horizontale Ausrichtung der Website-Informationen fest.</span></div>
                    <div class="mnc-edit-ctrl mnc-edit-ctrl-compact">
                        <?php $ftal = $opt('footer_align', 'left'); ?>
                        <select name="opt_footer_align">
                            <option value="left" <?= $ftal === 'left' ? 'selected' : '' ?>>Linksbündig ausrichten</option>
                            <option value="center" <?= $ftal === 'center' ? 'selected' : '' ?>>Zentriert ausrichten</option>
                            <option value="right" <?= $ftal === 'right' ? 'selected' : '' ?>>Rechtsbündig ausrichten</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 14. Speichern -->
            <div class="mnc-design-sechead" id="mnc-des-save">
                <span><?= Icons::svg('check', 14) ?> Speichern</span>
                <a href="#mnc-des-top">▲ Nach oben</a>
            </div>
            <div class="mnc-edit-table">
                <div class="mnc-edit-row">
                    <div class="mnc-edit-label">
                        <strong>Als Kopie speichern</strong>
                        <span>Möchten Sie die Änderungen als neues Design speichern?</span>
                    </div>
                    <div class="mnc-edit-ctrl">
                        <div class="mnc-design-radios">
                            <label><input type="radio" name="save_as_copy" value="1"> Ja</label>
                            <label><input type="radio" name="save_as_copy" value="0" checked> Nein</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mnc-edit-footbar mnc-edit-footbar-center">
                <button type="submit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 14) ?> Speichern</button>
                <a class="mnc-btn" href="index.php?route=styles">Abbrechen</a>
            </div>
        </form>
    </section>

    <script>
    (function () {
        document.querySelectorAll('input[type="color"][data-hex-target]').forEach(function (picker) {
            var hex = document.getElementById(picker.getAttribute('data-hex-target'));
            picker.addEventListener('input', function () {
                if (hex) { hex.value = picker.value; }
                var useCb = picker.parentElement ? picker.parentElement.querySelector('input[type="checkbox"]') : null;
                if (useCb) { useCb.checked = true; }
            });
        });
        document.querySelectorAll('input.mnc-design-hex').forEach(function (hex) {
            hex.addEventListener('input', function () {
                if (/^#[0-9a-fA-F]{6}$/.test(hex.value)) {
                    var cname = hex.getAttribute('data-color-input');
                    var uname = hex.getAttribute('data-use-input');
                    var cp = document.querySelector('input[name="' + cname + '"]');
                    var cb = document.querySelector('input[name="' + uname + '"]');
                    if (cp) { cp.value = hex.value; }
                    if (cb) { cb.checked = true; }
                }
            });
        });
    })();
    </script>

<?php else: ?>
    <section class="mnc-card" style="padding:0;overflow:hidden;">
        <h2 style="margin:0;border-radius:2px 2px 0 0;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
            <span><?= Icons::svg('palette', 14) ?> Design -bearbeitung &amp; -erstellung</span>
            <span style="font-size:11px;font-weight:400;opacity:.9;"><?= count($designRows) ?> Designs verfügbar<?= $zipSupported ? ' · ZIP-Export inkl. aller Ordner aktiv' : '' ?></span>
        </h2>

        <form method="post" action="index.php?route=styles" id="mnc-designs-overview-form" style="margin:0;">
            <input type="hidden" name="style_action" value="overview_dispatch">

            <div class="mnc-table-wrap">
                <table class="mnc-table mnc-design-table" style="margin:0;border:0;">
                    <thead>
                        <tr>
                            <th style="width:36px;text-align:center;"></th>
                            <th>Design</th>
                            <th style="width:34%;text-align:center;">Vorlagenpaket</th>
                            <th style="width:14%;text-align:center;">Benutzerauswahl</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $defaultSelected = '';
                    foreach ($designRows as $row) {
                        if (!empty($row['is_active'])) {
                            $defaultSelected = (string)$row['key'];
                            break;
                        }
                    }
                    if ($defaultSelected === '' && $designRows !== []) {
                        $defaultSelected = (string)$designRows[0]['key'];
                    }
                    ?>
                    <?php foreach ($designRows as $row): ?>
                        <?php
                        $rKey = (string)$row['key'];
                        $isActive = !empty($row['is_active']);
                        $isCustom = !empty($row['is_custom']);
                        $isChecked = $rKey === $defaultSelected;
                        ?>
                        <tr class="mnc-design-row<?= $isChecked ? ' is-selected' : '' ?>">
                            <td style="text-align:center;">
                                <input type="radio" name="selected_design" value="<?= $e($rKey) ?>" <?= $isChecked ? 'checked' : '' ?>>
                            </td>
                            <td>
                                <span class="mnc-design-swatch" style="background:<?= $e((string)($row['swatch'] ?? '#147a42')) ?>;"></span>
                                <?php if ($isActive): ?>
                                    <strong><?= $e((string)$row['name']) ?></strong>
                                    <span class="mnc-pill mnc-pill-ok" style="margin-left:0.35rem;">Aktiv</span>
                                <?php else: ?>
                                    <?= $e((string)$row['name']) ?>
                                <?php endif; ?>
                                <?php if ($isCustom): ?>
                                    <span class="mnc-pill" style="margin-left:0.35rem;">Eigenes Design</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;"><?= $e((string)$row['template_pack']) ?></td>
                            <td style="text-align:center;"><?= !empty($row['allow_user_switch']) ? 'Ja' : 'Nein' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mnc-edit-footbar mnc-design-footbar">
                <div class="mnc-design-foot-group">
                    <button type="submit" name="overview_cmd" value="edit" class="mnc-btn mnc-btn-primary"><?= Icons::svg('edit', 13) ?> Editieren</button>
                    <button type="submit" name="overview_cmd" value="activate" class="mnc-btn mnc-btn-primary"><?= Icons::svg('check', 13) ?> aktivieren</button>
                    <button type="submit" name="overview_cmd" value="export" class="mnc-btn mnc-btn-primary" title="<?= $zipSupported ? 'Komplettes Design als .mncdesign.zip inkl. aller Theme- & Asset-Ordner herunterladen' : 'Design als JSON herunterladen' ?>"><?= Icons::svg('download', 13) ?> Exportieren &gt;&gt;</button>
                    <button type="submit" name="overview_cmd" value="delete" class="mnc-btn mnc-btn-danger" onclick="return confirm('Ausgewähltes eigenes Design wirklich löschen? (Eingebaute Standard-Designs sind geschützt.)');"><?= Icons::svg('trash', 13) ?> Löschen</button>
                </div>
                <div class="mnc-design-foot-group">
                    <a class="mnc-btn mnc-btn-primary" href="index.php?route=styles&amp;tab=import"><?= Icons::svg('upload', 13) ?> Importieren &lt;&lt;</a>
                    <a class="mnc-btn mnc-btn-primary" href="index.php?route=styles&amp;tab=new"><?= Icons::svg('plus', 13) ?> Design erstellen</a>
                </div>
            </div>
        </form>
    </section>

    <script>
    (function () {
        var rows = document.querySelectorAll('.mnc-design-row');
        rows.forEach(function (tr) {
            tr.addEventListener('click', function (ev) {
                if (ev.target && ev.target.tagName === 'INPUT') {
                    return;
                }
                var radio = tr.querySelector('input[type="radio"]');
                if (radio) {
                    radio.checked = true;
                }
                rows.forEach(function (r) { r.classList.remove('is-selected'); });
                tr.classList.add('is-selected');
            });
            var radio = tr.querySelector('input[type="radio"]');
            if (radio) {
                radio.addEventListener('change', function () {
                    rows.forEach(function (r) { r.classList.remove('is-selected'); });
                    tr.classList.add('is-selected');
                });
            }
        });
    })();
    </script>
<?php endif; ?>
