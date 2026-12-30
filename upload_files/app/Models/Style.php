<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * ACP Style- & Design-Studio (mnc_styles) – erzeugt sichere CSS-Variablen & bereinigtes Custom-CSS ohne eval().
 */
final class Style
{
    /**
     * Die 11 neutralen Farbdesigns des MyNextCMS-Grundpakets (Petrol = Standard).
     *
     * @var array<string, string>
     */
    public const array PRESETS = [
        'petrol' => 'Petrol (Standard)',
        'blue' => 'Blau',
        'green' => 'Grün',
        'orange' => 'Orange',
        'red' => 'Rot',
        'violet' => 'Violett',
        'pink' => 'Pink',
        'brown' => 'Braun',
        'sand' => 'Sand',
        'silver' => 'Silber',
        'black' => 'Schwarz',
    ];

    /**
     * Abwärtskompatible Aliase älterer Preset-Namen auf die 11 neutralen Farbdesigns.
     *
     * @var array<string, string>
     */
    public const array PRESET_ALIASES = [
        'ocean' => 'blue',
        'emerald' => 'green',
        'amber' => 'orange',
        'crimson' => 'red',
        'slate' => 'silver',
        'dark' => 'black',
    ];

    /**
     * Farbpunkt-Vorschau für die 11 neutralen Farbdesigns.
     *
     * @var array<string, string>
     */
    public const array PRESET_COLORS = [
        'petrol' => '#1e5f74',
        'blue' => '#1d4ed8',
        'green' => '#15803d',
        'orange' => '#c2410c',
        'red' => '#b91c1c',
        'violet' => '#6d28d9',
        'pink' => '#be185d',
        'brown' => '#78350f',
        'sand' => '#a16207',
        'silver' => '#64748b',
        'black' => '#1e293b',
    ];

    public static function cleanBaseTheme(string $raw): string
    {
        $clean = strtolower(trim($raw));
        if ($clean !== '' && preg_match('/^[a-z0-9][a-z0-9_\-]{0,47}$/', $clean) === 1) {
            return $clean;
        }
        return 'default';
    }

    public static function normalizePreset(string $raw): string
    {
        $clean = strtolower(trim($raw));
        if (isset(self::PRESETS[$clean])) {
            return $clean;
        }
        if (isset(self::PRESET_ALIASES[$clean])) {
            return self::PRESET_ALIASES[$clean];
        }
        return 'petrol';
    }

    /**
     * Farb-Overrides aller 13 Design-Sektionen (inkl. der 7 Basis-Keys für 100 % Abwärtskompatibilität).
     *
     * @var array<string, string>
     */
    public const array VAR_KEYS = [
        // 1. Hintergrund- & Basisangaben
        'page_bg' => 'Außenhintergrundfarbe',
        // 2. Dekorationsbereiche
        'border_color' => 'Rahmenfarbe',
        // 3. Kopf- & Logobereich
        'header_bg' => 'Header-Hintergrundfarbe',
        'header_text' => 'Schriftfarbe Kopfzelle',
        'header_link' => 'Linkfarbe Kopfzelle',
        'header_hover' => 'Hoverfarbe Kopfzelle',
        // 4. Hauptnavigation (oben)
        'nav_bg' => 'Hintergrundfarbe der Verweisleiste (oben)',
        'nav_text' => 'Schriftfarbe (oben)',
        'nav_link' => 'Linkfarbe (oben)',
        'nav_hover' => 'Hoverfarbe (oben)',
        // 5. Linker Inhaltsbereich (Navigation)
        'left_head_bg' => 'Hintergrundfarbe der Kategorieleiste (links)',
        'left_head_text' => 'Textfarbe der Kategorieleiste (links)',
        'sidebar_bg' => 'Hintergrundfarbe des linken Inhaltsbereiches',
        'left_text' => 'Schriftfarbe (links)',
        'left_hover' => 'Hoverfarbe (links)',
        // 6. Rechter Inhaltsbereich (Navigation)
        'right_head_bg' => 'Hintergrundfarbe der Kategorieleiste (rechts)',
        'right_head_text' => 'Textfarbe der Kategorieleiste (rechts)',
        'right_bg' => 'Hintergrundfarbe des rechten Inhaltsbereiches',
        'right_text' => 'Schriftfarbe (rechts)',
        'right_hover' => 'Hoverfarbe (rechts)',
        // 7. Ergänzende Navigation (unten)
        'botnav_bg' => 'Hintergrundfarbe der Verweisleiste (unten)',
        'botnav_text' => 'Schriftfarbe (unten)',
        'botnav_link' => 'Linkfarbe (unten)',
        'botnav_hover' => 'Hoverfarbe (unten)',
        // 8. Hauptinhaltsbereich (Allgemeines)
        'surface' => 'Inhalts-Hintergrund',
        'text' => 'Standard-Textfarbe',
        'card_bg' => 'Karten-/Box-Hintergrund',
        'muted_text' => 'Gedämpfte Meta-Textfarbe',
        // 9. Hauptinhaltsbereich (Verweise / Hyperlinks)
        'link_color' => 'Linkfarbe',
        'link_hover' => 'Link-Hover-Farbe',
        // 10. Hauptinhaltsbereich (Formulare)
        'input_bg' => 'Eingabefeld Hintergrund',
        'input_text' => 'Eingabefeld Textfarbe',
        'input_border' => 'Eingabefeld Rahmenfarbe',
        'btn_bg' => 'Button Hintergrundfarbe',
        'btn_text' => 'Button Textfarbe',
        // 11. Hauptinhaltsbereich (Überschriften / Tabellenköpfe)
        'heading_color' => 'Überschriften-Farbe (H1–H3)',
        'thead_bg' => 'Tabellenkopf Hintergrund',
        'thead_text' => 'Tabellenkopf Textfarbe',
        'table_zebra' => 'Tabellen Zebra-Zeilenfarbe',
        // 12. Hauptinhaltsbereich (Sonstiges)
        'primary' => 'Primär-/Akzentfarbe',
        'quote_bg' => 'Zitat-/Codebox-Hintergrund',
        // 13. Website-Informationen (Copyright)
        'footer_bg' => 'Copyright-/Footer-Hintergrund',
        'footer_text' => 'Copyright-/Footer-Textfarbe',
        'footer_link' => 'Copyright-/Footer-Linkfarbe',
    ];

    /**
     * Erlaubte Schriftarten (Whitelist für sicheres CSS).
     *
     * @var array<string, string>
     */
    public const array FONT_FAMILIES = [
        '' => 'Theme-Standard',
        'Arial, Helvetica, sans-serif' => 'Arial, Helvetica, sans-serif',
        'Verdana, Arial, Helvetica, sans-serif' => 'Verdana, Arial, Helvetica, sans-serif',
        'Verdana, Geneva, sans-serif' => 'Verdana, Geneva, sans-serif',
        'Tahoma, Arial, sans-serif' => 'Tahoma, Arial, sans-serif',
        'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif' => 'System UI / Segoe UI',
        '"Trebuchet MS", Helvetica, sans-serif' => 'Trebuchet MS, sans-serif',
        'Georgia, "Times New Roman", serif' => 'Georgia, serif',
    ];

    /**
     * Optionen für Hintergrundgrafik-Wiederholung.
     *
     * @var array<string, string>
     */
    public const array BG_REPEATS = [
        'repeat' => 'Kacheln / vollständig wiederholen (repeat)',
        'repeat-y' => 'Eine Spalte lang senkrecht wiederholen (Y-Achse)',
        'repeat-x' => 'Eine Zeile lang waagerecht wiederholen (X-Achse)',
        'no-repeat' => 'Nicht wiederholen (no-repeat)',
        'cover' => 'Bildschirmfüllend anpassen (cover)',
    ];

    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('styles') . ' ORDER BY is_default DESC, name ASC, id ASC'
        );
        return array_map([$this, 'hydrate'], $rows);
    }

    /** @return list<array<string, mixed>> */
    public function listSwitchable(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('styles') . ' WHERE allow_user_switch = 1 ORDER BY is_default DESC, name ASC'
        );
        return array_map([$this, 'hydrate'], $rows);
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('styles') . ' WHERE id = ? LIMIT 1', [$id]);
        return $row !== null ? $this->hydrate($row) : null;
    }

    /** @return array<string, mixed>|null */
    public function findDefault(): ?array
    {
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('styles') . ' WHERE is_default = 1 LIMIT 1');
        return $row !== null ? $this->hydrate($row) : null;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): int
    {
        $name = trim((string)($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Bitte einen gültigen Style-Namen (1–120 Zeichen) angeben.');
        }

        $baseSlug = Content::slugify($name) ?: 'style';
        $slug = mb_substr($baseSlug, 0, 56);
        $i = 2;
        while ($this->db->fetchValue('SELECT id FROM ' . $this->db->table('styles') . ' WHERE slug = ? LIMIT 1', [$slug]) !== null) {
            $slug = mb_substr($baseSlug, 0, 50) . '-' . $i++;
        }

        $now = time();
        $isDefault = !empty($input['is_default']) ? 1 : 0;
        if ($isDefault === 1) {
            $this->db->execute('UPDATE ' . $this->db->table('styles') . ' SET is_default = 0');
        }

        return $this->db->insert('styles', [
            'slug' => $slug,
            'name' => $name,
            'base_theme' => self::cleanBaseTheme((string)($input['base_theme'] ?? 'default')),
            'color_preset' => $this->cleanPreset((string)($input['color_preset'] ?? 'petrol')),
            'mng_mode' => ((string)($input['mng_mode'] ?? 'dark')) === 'light' ? 'light' : 'dark',
            'portal_width' => max(900, min(1680, (int)($input['portal_width'] ?? 1120))),
            'font_size_px' => max(12, min(18, (int)($input['font_size_px'] ?? 14))),
            'vars_json' => (string)json_encode($this->sanitizeVars(is_array($input['vars'] ?? null) ? $input['vars'] : []), JSON_UNESCAPED_UNICODE),
            'custom_css' => self::sanitizeCss((string)($input['custom_css'] ?? '')),
            'is_default' => $isDefault,
            'allow_user_switch' => !empty($input['allow_user_switch']) ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function update(int $id, array $input): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }
        $name = trim((string)($input['name'] ?? $existing['name']));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Bitte einen gültigen Style-Namen (1–120 Zeichen) angeben.');
        }

        $isDefault = array_key_exists('is_default', $input) ? (!empty($input['is_default']) ? 1 : 0) : (int)$existing['is_default'];
        if ($isDefault === 1) {
            $this->db->execute('UPDATE ' . $this->db->table('styles') . ' SET is_default = 0');
        }

        $this->db->update('styles', [
            'name' => $name,
            'base_theme' => self::cleanBaseTheme((string)($input['base_theme'] ?? $existing['base_theme'])),
            'color_preset' => $this->cleanPreset((string)($input['color_preset'] ?? $existing['color_preset'])),
            'mng_mode' => ((string)($input['mng_mode'] ?? $existing['mng_mode'])) === 'light' ? 'light' : 'dark',
            'portal_width' => max(900, min(1680, (int)($input['portal_width'] ?? $existing['portal_width']))),
            'font_size_px' => max(12, min(18, (int)($input['font_size_px'] ?? $existing['font_size_px']))),
            'vars_json' => (string)json_encode($this->sanitizeVars(is_array($input['vars'] ?? null) ? $input['vars'] : $existing['vars']), JSON_UNESCAPED_UNICODE),
            'custom_css' => self::sanitizeCss((string)($input['custom_css'] ?? $existing['custom_css'])),
            'is_default' => $isDefault,
            'allow_user_switch' => !empty($input['allow_user_switch']) ? 1 : 0,
            'updated_at' => time(),
        ], ['id' => $id]);

        return true;
    }

    public function duplicate(int $id): ?int
    {
        $orig = $this->findById($id);
        if ($orig === null) {
            return null;
        }
        return $this->create([
            'name' => mb_substr((string)$orig['name'] . ' (Kopie)', 0, 120),
            'base_theme' => $orig['base_theme'],
            'color_preset' => $orig['color_preset'],
            'mng_mode' => $orig['mng_mode'],
            'portal_width' => $orig['portal_width'],
            'font_size_px' => $orig['font_size_px'],
            'vars' => $orig['vars'],
            'custom_css' => $orig['custom_css'],
            'is_default' => 0,
            'allow_user_switch' => $orig['allow_user_switch'],
        ]);
    }

    public function setDefault(int $id): bool
    {
        if ($id <= 0) {
            $this->db->execute('UPDATE ' . $this->db->table('styles') . ' SET is_default = 0');
            return true;
        }
        if ($this->findById($id) === null) {
            return false;
        }
        $this->db->execute('UPDATE ' . $this->db->table('styles') . ' SET is_default = 0');
        return $this->db->update('styles', ['is_default' => 1, 'updated_at' => time()], ['id' => $id]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->delete('styles', ['id' => $id]) > 0;
    }

    /**
     * Erzeugt sicheres Inline-CSS für einen Style (alle 13 Design-Sektionen, validierte Hex-Werte, Größen & bereinigtes Custom-CSS ohne eval()).
     *
     * @param array<string, mixed> $style
     */
    public static function renderStyleCss(array $style): string
    {
        $vars = is_array($style['vars'] ?? null) ? $style['vars'] : [];
        $cssDecls = [];
        $rules = [];

        $imageDir = rtrim((string)($vars['image_dir'] ?? ''), '/');
        $resolvePath = static function (string $path) use ($imageDir): string {
            if ($path === '') {
                return '';
            }
            if ($imageDir !== '') {
                $path = str_replace('{IMAGEDIR}', $imageDir, $path);
            }
            $path = trim(str_replace(['"', "'", '(', ')', "\r", "\n"], '', $path));
            if ($path === '' || str_contains($path, '..') || preg_match('#^(javascript|data|vbscript):#i', $path) === 1) {
                return '';
            }
            return $path;
        };

        // Globale CSS-Variablen
        if (!empty($vars['primary'])) {
            $cssDecls[] = '--mnc-primary:' . $vars['primary'] . ';';
            $cssDecls[] = '--mnc-classic-accent:' . $vars['primary'] . ';';
        }
        if (!empty($vars['page_bg'])) {
            $cssDecls[] = '--mnc-bg:' . $vars['page_bg'] . ';';
            $cssDecls[] = '--mnc-classic-outer:' . $vars['page_bg'] . ';';
        }
        if (!empty($vars['header_bg'])) {
            $cssDecls[] = '--mnc-classic-header:' . $vars['header_bg'] . ';';
        }
        if (!empty($vars['nav_bg'])) {
            $cssDecls[] = '--mnc-classic-nav:' . $vars['nav_bg'] . ';';
        }
        if (!empty($vars['sidebar_bg'])) {
            $cssDecls[] = '--mnc-surface-alt:' . $vars['sidebar_bg'] . ';';
            $cssDecls[] = '--mnc-classic-side:' . $vars['sidebar_bg'] . ';';
        }
        if (!empty($vars['surface'])) {
            $cssDecls[] = '--mnc-surface:' . $vars['surface'] . ';';
        }
        if (!empty($vars['text'])) {
            $cssDecls[] = '--mnc-text:' . $vars['text'] . ';';
        }
        if (!empty($vars['muted_text'])) {
            $cssDecls[] = '--mnc-muted:' . $vars['muted_text'] . ';';
        }
        if (!empty($vars['border_color'])) {
            $cssDecls[] = '--mnc-border:' . $vars['border_color'] . ';';
        }

        $out = '';
        if ($cssDecls !== []) {
            $out .= ':root{' . implode('', $cssDecls) . '}';
        }

        // 1. Hintergrund- & Basisangaben
        $width = max(900, min(1680, (int)($style['portal_width'] ?? 1120)));
        $fontPx = max(12, min(18, (int)($style['font_size_px'] ?? 14)));
        if ($width !== 1120) {
            $rules[] = '.mnc-classic-shell,.mnc-mng-wrap,.mnc-container{max-width:' . $width . 'px;}';
        }
        $align = (string)($vars['align'] ?? 'center');
        if ($align === 'left') {
            $rules[] = '.mnc-classic-shell,.mnc-mng-wrap,.mnc-container{margin-left:0;margin-right:auto;}';
        } elseif ($align === 'right') {
            $rules[] = '.mnc-classic-shell,.mnc-mng-wrap,.mnc-container{margin-left:auto;margin-right:0;}';
        }
        $bodyDecl = [];
        if ($fontPx !== 14) {
            $bodyDecl[] = 'font-size:' . $fontPx . 'px';
        }
        if (!empty($vars['font_family']) && isset(self::FONT_FAMILIES[(string)$vars['font_family']])) {
            $bodyDecl[] = 'font-family:' . (string)$vars['font_family'];
        }
        $bgImg = $resolvePath((string)($vars['bg_image'] ?? ''));
        if ($bgImg !== '') {
            $bodyDecl[] = 'background-image:url(\'' . $bgImg . '\')';
            $rep = (string)($vars['bg_repeat'] ?? 'repeat');
            if ($rep === 'cover') {
                $bodyDecl[] = 'background-size:cover;background-repeat:no-repeat;background-attachment:fixed';
            } elseif (in_array($rep, ['repeat', 'no-repeat', 'repeat-x', 'repeat-y'], true)) {
                $bodyDecl[] = 'background-repeat:' . $rep;
            }
        }
        if ($bodyDecl !== []) {
            $rules[] = 'body{' . implode(';', $bodyDecl) . ';}';
        }

        // 2. Dekorationsbereiche (Rahmen & Eckenrundung)
        if (isset($vars['border_width']) && $vars['border_width'] !== '') {
            $bw = max(0, min(6, (int)$vars['border_width']));
            $rules[] = '.mnc-classic-shell,.mnc-card,.mnc-widget,.mnc-box{border-width:' . $bw . 'px;}';
        }
        if (isset($vars['border_radius']) && $vars['border_radius'] !== '') {
            $br = max(0, min(16, (int)$vars['border_radius']));
            $rules[] = '.mnc-classic-shell,.mnc-card,.mnc-widget,.mnc-box,.mnc-btn{border-radius:' . $br . 'px;}';
        }

        // 3. Kopf- & Logobereich
        $hdrDecl = [];
        if (!empty($vars['header_bg'])) {
            $hdrDecl[] = 'background-color:' . $vars['header_bg'];
        }
        $hdrImg = $resolvePath((string)($vars['header_image'] ?? ''));
        if ($hdrImg !== '') {
            $hdrDecl[] = 'background-image:url(\'' . $hdrImg . '\');background-size:cover;background-position:center';
        }
        if (!empty($vars['header_height'])) {
            $hh = max(40, min(420, (int)$vars['header_height']));
            $hdrDecl[] = 'min-height:' . $hh . 'px';
        }
        if (!empty($vars['header_font']) && isset(self::FONT_FAMILIES[(string)$vars['header_font']])) {
            $hdrDecl[] = 'font-family:' . (string)$vars['header_font'];
        }
        if (!empty($vars['header_font_size'])) {
            $hdrDecl[] = 'font-size:' . max(10, min(32, (int)$vars['header_font_size'])) . 'px';
        }
        if (!empty($vars['header_text'])) {
            $hdrDecl[] = 'color:' . $vars['header_text'];
        }
        if ($hdrDecl !== []) {
            $rules[] = '.mnc-classic-header,.mnc-mng-header{' . implode(';', $hdrDecl) . ';}';
        }
        if (!empty($vars['header_link'])) {
            $rules[] = '.mnc-classic-header a,.mnc-classic-title,.mnc-mng-header a{color:' . $vars['header_link'] . ';}';
        } elseif (!empty($vars['header_text'])) {
            $rules[] = '.mnc-classic-header a,.mnc-classic-title,.mnc-mng-header a{color:' . $vars['header_text'] . ';}';
        }
        if (!empty($vars['header_hover'])) {
            $rules[] = '.mnc-classic-header a:hover,.mnc-mng-header a:hover{color:' . $vars['header_hover'] . ';}';
        }

        $resolveRelAsset = static function (string $path) use ($imageDir, $resolvePath): string {
            if ($path === '') {
                return '';
            }
            if ($imageDir !== '' && !str_contains($path, '{IMAGEDIR}') && !str_starts_with($path, 'uploads/') && !str_starts_with($path, 'assets/') && !str_starts_with($path, 'themes/')) {
                $path = $imageDir . '/' . ltrim($path, '/');
            }
            return $resolvePath($path);
        };

        // 4. Hauptnavigation (oben)
        $navDecl = [];
        if (!empty($vars['nav_bg'])) {
            $navDecl[] = 'background-color:' . $vars['nav_bg'];
        }
        $navImg = $resolveRelAsset((string)($vars['nav_bg_image'] ?? ''));
        if ($navImg !== '') {
            $navDecl[] = 'background-image:url(\'' . $navImg . '\');background-repeat:repeat-x;background-size:auto 100%';
        }
        if (!empty($vars['nav_font']) && isset(self::FONT_FAMILIES[(string)$vars['nav_font']])) {
            $navDecl[] = 'font-family:' . (string)$vars['nav_font'];
        }
        if (!empty($vars['nav_font_size'])) {
            $navDecl[] = 'font-size:' . max(10, min(24, (int)$vars['nav_font_size'])) . 'px';
        }
        if (!empty($vars['nav_text'])) {
            $navDecl[] = 'color:' . $vars['nav_text'];
        }
        $navAlign = (string)($vars['nav_align'] ?? '');
        if ($navAlign === 'center') {
            $navDecl[] = 'text-align:center;justify-content:center';
        } elseif ($navAlign === 'right') {
            $navDecl[] = 'text-align:right;justify-content:flex-end';
        } elseif ($navAlign === 'left') {
            $navDecl[] = 'text-align:left;justify-content:flex-start';
        }
        if ($navDecl !== []) {
            $rules[] = '.mnc-classic-nav,.mnc-dropdown-bar,.mnc-mng-nav{' . implode(';', $navDecl) . ';}';
        }
        if (!empty($vars['nav_link'])) {
            $rules[] = '.mnc-classic-nav a,.mnc-dropdown-bar a,.mnc-mng-nav a{color:' . $vars['nav_link'] . ';}';
        }
        if (!empty($vars['nav_hover'])) {
            $rules[] = '.mnc-classic-nav a:hover,.mnc-dropdown-bar a:hover,.mnc-mng-nav a:hover{color:' . $vars['nav_hover'] . ';}';
        }

        // 5. Linker & 6. Rechter Inhaltsbereich (Navigation)
        $parseColWidth = static function (string $raw): string {
            $raw = strtolower(trim($raw));
            if ($raw === 'auto') {
                return 'auto';
            }
            if ($raw !== '' && is_numeric($raw)) {
                return max(100, min(400, (int)$raw)) . 'px';
            }
            return '';
        };
        $lwCss = $parseColWidth((string)($vars['left_width'] ?? ''));
        $rwCss = $parseColWidth((string)($vars['right_width'] ?? ''));
        if ($lwCss !== '' || $rwCss !== '') {
            $leftTrack = $lwCss !== '' ? $lwCss : '210px';
            $rightTrack = $rwCss !== '' ? $rwCss : '210px';
            $rules[] = '@media (min-width:960px){.mnc-classic-grid,.mnc-mng-grid{grid-template-columns:' . $leftTrack . ' minmax(0,1fr) ' . $rightTrack . ';}}';
        }

        // Helper für linke/rechte Spalte
        $buildSideCss = static function (string $side, string $selPrefix, string $bgKey) use ($vars, $resolveRelAsset, &$rules): void {
            $colDecl = [];
            if (!empty($vars[$bgKey])) {
                $colDecl[] = 'background-color:' . $vars[$bgKey];
            }
            $sImg = $resolveRelAsset((string)($vars[$side . '_bg_image'] ?? ''));
            if ($sImg !== '') {
                $colDecl[] = 'background-image:url(\'' . $sImg . '\')';
                $sRep = (string)($vars[$side . '_bg_repeat'] ?? 'repeat');
                if ($sRep === 'cover') {
                    $colDecl[] = 'background-size:cover;background-repeat:no-repeat';
                } elseif (in_array($sRep, ['repeat', 'repeat-y', 'repeat-x', 'no-repeat'], true)) {
                    $colDecl[] = 'background-repeat:' . $sRep;
                }
            }
            if (isset($vars[$side . '_padding']) && $vars[$side . '_padding'] !== '') {
                $colDecl[] = 'padding:' . max(0, min(40, (int)$vars[$side . '_padding'])) . 'px';
            }
            if (!empty($vars[$side . '_font']) && isset(self::FONT_FAMILIES[(string)$vars[$side . '_font']])) {
                $colDecl[] = 'font-family:' . (string)$vars[$side . '_font'];
            }
            if (!empty($vars[$side . '_font_size'])) {
                $colDecl[] = 'font-size:' . max(10, min(24, (int)$vars[$side . '_font_size'])) . 'px';
            }
            if (!empty($vars[$side . '_text'])) {
                $colDecl[] = 'color:' . $vars[$side . '_text'];
            }
            if ($colDecl !== []) {
                $rules[] = $selPrefix . ' .mnc-widget,' . $selPrefix . ' .mnc-widget-body,' . $selPrefix . ' .mnc-box{' . implode(';', $colDecl) . ';}';
            }
            if (!empty($vars[$side . '_text'])) {
                $rules[] = $selPrefix . ' a{color:' . $vars[$side . '_text'] . ';}';
            }
            if (!empty($vars[$side . '_hover'])) {
                $rules[] = $selPrefix . ' a:hover{color:' . $vars[$side . '_hover'] . ';}';
            }

            $headDecl = [];
            if (!empty($vars[$side . '_head_bg'])) {
                $headDecl[] = 'background-color:' . $vars[$side . '_head_bg'];
            }
            $hImg = $resolveRelAsset((string)($vars[$side . '_head_image'] ?? ''));
            if ($hImg !== '') {
                $headDecl[] = 'background-image:url(\'' . $hImg . '\');background-repeat:no-repeat;background-size:cover';
            }
            if (!empty($vars[$side . '_head_text'])) {
                $headDecl[] = 'color:' . $vars[$side . '_head_text'];
            }
            if (isset($vars[$side . '_indent']) && $vars[$side . '_indent'] !== '') {
                $headDecl[] = 'padding-left:' . max(0, min(80, (int)$vars[$side . '_indent'])) . 'px';
            }
            $tAlign = (string)($vars[$side . '_title_align'] ?? '');
            if (in_array($tAlign, ['left', 'center', 'right'], true)) {
                $headDecl[] = 'text-align:' . $tAlign;
            }
            if ($headDecl !== []) {
                $rules[] = $selPrefix . ' .mnc-widget-head,' . $selPrefix . ' .mnc-box-head{' . implode(';', $headDecl) . ';}';
            }
        };

        $buildSideCss('left', '.mnc-col-left', 'sidebar_bg');
        $buildSideCss('right', '.mnc-col-right', 'right_bg');

        // 7. Ergänzende Navigation (unten)
        $botDecl = [];
        if (!empty($vars['botnav_bg'])) {
            $botDecl[] = 'background-color:' . $vars['botnav_bg'];
        }
        $botImg = $resolveRelAsset((string)($vars['botnav_bg_image'] ?? ''));
        if ($botImg !== '') {
            $botDecl[] = 'background-image:url(\'' . $botImg . '\');background-repeat:repeat-x;background-size:auto 100%';
        }
        if (!empty($vars['botnav_font']) && isset(self::FONT_FAMILIES[(string)$vars['botnav_font']])) {
            $botDecl[] = 'font-family:' . (string)$vars['botnav_font'];
        }
        if (!empty($vars['botnav_font_size'])) {
            $botDecl[] = 'font-size:' . max(10, min(24, (int)$vars['botnav_font_size'])) . 'px';
        }
        if (!empty($vars['botnav_text'])) {
            $botDecl[] = 'color:' . $vars['botnav_text'];
        }
        $botAlign = (string)($vars['botnav_align'] ?? '');
        if ($botAlign === 'center') {
            $botDecl[] = 'text-align:center;justify-content:center';
        } elseif ($botAlign === 'right') {
            $botDecl[] = 'text-align:right;justify-content:flex-end';
        } elseif ($botAlign === 'left') {
            $botDecl[] = 'text-align:left;justify-content:flex-start';
        }
        if ($botDecl !== []) {
            $rules[] = '.mnc-classic-bottom-nav,.mnc-footer-nav{' . implode(';', $botDecl) . ';}';
        }
        if (!empty($vars['botnav_link'])) {
            $rules[] = '.mnc-classic-bottom-nav a,.mnc-footer-nav a{color:' . $vars['botnav_link'] . ';}';
        }
        if (!empty($vars['botnav_hover'])) {
            $rules[] = '.mnc-classic-bottom-nav a:hover,.mnc-footer-nav a:hover{color:' . $vars['botnav_hover'] . ';}';
        }

        // 8. Hauptinhaltsbereich (Allgemeines)
        if (!empty($vars['card_bg'])) {
            $rules[] = '.mnc-col-main .mnc-card,.mnc-col-main .mnc-box,.mnc-post{background:' . $vars['card_bg'] . ';}';
        }

        // 9. Verweise / Hyperlinks
        $linkUnd = (string)($vars['link_underline'] ?? 'default');
        if (!empty($vars['link_color']) || $linkUnd !== 'default') {
            $d = [];
            if (!empty($vars['link_color'])) { $d[] = 'color:' . $vars['link_color']; }
            if ($linkUnd === 'always') { $d[] = 'text-decoration:underline'; }
            elseif ($linkUnd === 'never' || $linkUnd === 'hover') { $d[] = 'text-decoration:none'; }
            $rules[] = '.mnc-col-main a,.mnc-main a{' . implode(';', $d) . ';}';
        }
        if (!empty($vars['link_hover']) || $linkUnd === 'hover' || $linkUnd === 'never') {
            $d = [];
            if (!empty($vars['link_hover'])) { $d[] = 'color:' . $vars['link_hover']; }
            if ($linkUnd === 'hover') { $d[] = 'text-decoration:underline'; }
            elseif ($linkUnd === 'never') { $d[] = 'text-decoration:none'; }
            $rules[] = '.mnc-col-main a:hover,.mnc-main a:hover{' . implode(';', $d) . ';}';
        }

        // 10. Formulare
        $inpDecl = [];
        if (!empty($vars['input_bg'])) { $inpDecl[] = 'background:' . $vars['input_bg']; }
        if (!empty($vars['input_text'])) { $inpDecl[] = 'color:' . $vars['input_text']; }
        if (!empty($vars['input_border'])) { $inpDecl[] = 'border-color:' . $vars['input_border']; }
        if ($inpDecl !== []) {
            $rules[] = '.mnc-col-main input[type="text"],.mnc-col-main input[type="email"],.mnc-col-main input[type="password"],.mnc-col-main select,.mnc-col-main textarea{' . implode(';', $inpDecl) . ';}';
        }
        $btnDecl = [];
        if (!empty($vars['btn_bg'])) { $btnDecl[] = 'background:' . $vars['btn_bg'] . ';border-color:' . $vars['btn_bg']; }
        if (!empty($vars['btn_text'])) { $btnDecl[] = 'color:' . $vars['btn_text']; }
        if ($btnDecl !== []) {
            $rules[] = '.mnc-btn-primary,.mnc-col-main button[type="submit"]{' . implode(';', $btnDecl) . ';}';
        }

        // 11. Überschriften / Tabellenköpfe
        if (!empty($vars['heading_color'])) {
            $rules[] = '.mnc-col-main h1,.mnc-col-main h2,.mnc-col-main h3{color:' . $vars['heading_color'] . ';}';
        }
        $thDecl = [];
        if (!empty($vars['thead_bg'])) { $thDecl[] = 'background:' . $vars['thead_bg']; }
        if (!empty($vars['thead_text'])) { $thDecl[] = 'color:' . $vars['thead_text']; }
        if ($thDecl !== []) {
            $rules[] = '.mnc-table th,.mnc-col-main thead th{' . implode(';', $thDecl) . ';}';
        }
        if (!empty($vars['table_zebra'])) {
            $rules[] = '.mnc-table tbody tr:nth-child(even){background:' . $vars['table_zebra'] . ';}';
        }

        // 12. Sonstiges (Zitat / Code)
        if (!empty($vars['quote_bg'])) {
            $rules[] = 'blockquote,.mnc-bb-quote,.mnc-bb-code,pre{background:' . $vars['quote_bg'] . ';}';
        }

        // 13. Website-Informationen (Copyright / Footer)
        $ftDecl = [];
        if (!empty($vars['footer_bg'])) {
            $ftDecl[] = 'background-color:' . $vars['footer_bg'];
        }
        $ftImg = $resolveRelAsset((string)($vars['footer_bg_image'] ?? ''));
        if ($ftImg !== '') {
            $ftDecl[] = 'background-image:url(\'' . $ftImg . '\');background-repeat:repeat-x;background-size:cover';
        }
        if (!empty($vars['footer_font']) && isset(self::FONT_FAMILIES[(string)$vars['footer_font']])) {
            $ftDecl[] = 'font-family:' . (string)$vars['footer_font'];
        }
        if (!empty($vars['footer_font_size'])) {
            $ftDecl[] = 'font-size:' . max(10, min(24, (int)$vars['footer_font_size'])) . 'px';
        }
        if (!empty($vars['footer_text'])) {
            $ftDecl[] = 'color:' . $vars['footer_text'];
        }
        $ftAlign = (string)($vars['footer_align'] ?? '');
        if (in_array($ftAlign, ['left', 'center', 'right'], true)) {
            $ftDecl[] = 'text-align:' . $ftAlign;
        }
        if ($ftDecl !== []) {
            $rules[] = '.mnc-classic-footer,.mnc-footer,.mnc-mng-footer{' . implode(';', $ftDecl) . ';}';
        }
        if (!empty($vars['footer_link'])) {
            $rules[] = '.mnc-classic-footer a,.mnc-footer a,.mnc-mng-footer a{color:' . $vars['footer_link'] . ';}';
        }

        if ($rules !== []) {
            $out .= "\n" . implode("\n", $rules);
        }

        // Optionale lokale CSS-Datei (Path-Traversal-geschützt innerhalb MNC_ROOT)
        $cssFileRel = ltrim((string)($vars['css_file'] ?? ''), '/');
        if ($cssFileRel !== '' && str_ends_with(strtolower($cssFileRel), '.css') && !str_contains($cssFileRel, '..') && defined('MNC_ROOT')) {
            $realRoot = realpath(MNC_ROOT);
            $realCss = realpath(MNC_ROOT . '/' . $cssFileRel);
            if ($realRoot !== false && $realCss !== false && is_file($realCss)) {
                $normRoot = rtrim(str_replace('\\', '/', $realRoot), '/') . '/';
                $normCss = str_replace('\\', '/', $realCss);
                if (str_starts_with($normCss, $normRoot) && (int)@filesize($realCss) <= 128 * 1024) {
                    $fileCss = self::sanitizeCss((string)@file_get_contents($realCss));
                    if ($fileCss !== '') {
                        if ($imageDir !== '') {
                            $fileCss = str_replace('{IMAGEDIR}', $imageDir, $fileCss);
                        }
                        $out .= "\n" . $fileCss;
                    }
                }
            }
        }

        $custom = self::sanitizeCss((string)($style['custom_css'] ?? ''));
        if ($custom !== '') {
            if ($imageDir !== '') {
                $custom = str_replace('{IMAGEDIR}', $imageDir, $custom);
            }
            $out .= "\n" . $custom;
        }

        return $out;
    }

    public static function sanitizeCss(string $raw): string
    {
        $css = trim($raw);
        if ($css === '') {
            return '';
        }
        // Verhindert Ausbruch aus <style>-Tag, externe Imports & Legacy-JS-CSS
        $css = str_ireplace(['</style', '<script', '</script', 'javascript:', 'expression(', '@import', 'behavior:'], '', $css);
        return mb_substr($css, 0, 12000);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $decoded = json_decode((string)($row['vars_json'] ?? '{}'), true);
        $row['vars'] = is_array($decoded) ? $this->sanitizeVars($decoded) : [];
        return $row;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, string>
     */
    private function sanitizeVars(array $raw): array
    {
        $out = [];
        foreach (array_keys(self::VAR_KEYS) as $k) {
            $val = trim((string)($raw[$k] ?? ''));
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $val) === 1) {
                $out[$k] = strtolower($val);
            }
        }

        $cleanLocalPath = static function (string $val, bool $allowPlaceholder = true): string {
            $val = trim(str_replace(['\\', "\0", '"', "'", '(', ')'], ['/', '', '', '', '', ''], $val));
            if ($val === '' || str_contains($val, '..') || preg_match('#^(javascript|data|vbscript|https?):#i', $val) === 1) {
                return '';
            }
            if (!$allowPlaceholder && str_contains($val, '{')) {
                return '';
            }
            return mb_substr(ltrim($val, '/'), 0, 220);
        };

        if (($v = $cleanLocalPath((string)($raw['image_dir'] ?? ''), false)) !== '') {
            $out['image_dir'] = rtrim($v, '/');
        }
        if (($v = $cleanLocalPath((string)($raw['css_file'] ?? ''), false)) !== '' && str_ends_with(strtolower($v), '.css')) {
            $out['css_file'] = $v;
        }
        if (($v = $cleanLocalPath((string)($raw['bg_image'] ?? ''), true)) !== '') {
            $out['bg_image'] = $v;
        }
        if (($v = $cleanLocalPath((string)($raw['header_image'] ?? ''), true)) !== '') {
            $out['header_image'] = $v;
        }
        foreach (['left_bg_image', 'right_bg_image', 'left_head_image', 'right_head_image', 'nav_bg_image', 'botnav_bg_image', 'footer_bg_image'] as $pk) {
            if (($v = $cleanLocalPath((string)($raw[$pk] ?? ''), true)) !== '') {
                $out[$pk] = $v;
            }
        }

        $align = (string)($raw['align'] ?? '');
        if (in_array($align, ['center', 'left', 'right'], true)) {
            $out['align'] = $align;
        }
        foreach (['left_title_align', 'right_title_align', 'nav_align', 'botnav_align', 'footer_align'] as $tak) {
            $tav = (string)($raw[$tak] ?? '');
            if (in_array($tav, ['left', 'center', 'right'], true)) {
                $out[$tak] = $tav;
            }
        }
        foreach (['bg_repeat', 'left_bg_repeat', 'right_bg_repeat'] as $rk) {
            $rv = (string)($raw[$rk] ?? '');
            if (in_array($rv, ['repeat', 'no-repeat', 'cover', 'repeat-x', 'repeat-y'], true)) {
                $out[$rk] = $rv;
            }
        }
        foreach (['font_family', 'header_font', 'nav_font', 'botnav_font', 'left_font', 'right_font', 'footer_font'] as $fk) {
            $fv = (string)($raw[$fk] ?? '');
            if ($fv !== '' && isset(self::FONT_FAMILIES[$fv])) {
                $out[$fk] = $fv;
            }
        }
        $und = (string)($raw['link_underline'] ?? '');
        if (in_array($und, ['default', 'hover', 'always', 'never'], true)) {
            $out['link_underline'] = $und;
        }

        // Breite links/rechts: Pixel (100-400) oder 'auto'
        foreach (['left_width', 'right_width'] as $wk) {
            $wv = strtolower(trim((string)($raw[$wk] ?? '')));
            if ($wv === 'auto') {
                $out[$wk] = 'auto';
            } elseif ($wv !== '' && is_numeric($wv)) {
                $out[$wk] = (string)max(100, min(400, (int)$wv));
            }
        }

        $intBounds = [
            'border_width' => [0, 6],
            'border_radius' => [0, 16],
            'header_height' => [40, 420],
            'header_font_size' => [10, 32],
            'nav_font_size' => [10, 24],
            'botnav_font_size' => [10, 24],
            'footer_font_size' => [10, 24],
            'left_padding' => [0, 40],
            'right_padding' => [0, 40],
            'left_indent' => [0, 80],
            'right_indent' => [0, 80],
            'left_font_size' => [10, 24],
            'right_font_size' => [10, 24],
        ];
        foreach ($intBounds as $ik => [$min, $max]) {
            if (isset($raw[$ik]) && (string)$raw[$ik] !== '' && is_numeric($raw[$ik])) {
                $out[$ik] = (string)max($min, min($max, (int)$raw[$ik]));
            }
        }

        return $out;
    }

    private function cleanPreset(string $raw): string
    {
        return self::normalizePreset($raw);
    }
}
