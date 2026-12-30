<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

/**
 * Clean-Room-Renderer für visuelle BB-Code-Referenzkarten in der FAQ
 * (2-reihige Editor-Toolbar-Vorschau mit hervorgehobenen Gruppen + 3-Spalten-Referenztabelle).
 */
final class FaqHelpRenderer
{
    public const string TOKEN_STANDARD = '{mnc_faq_bbcode_standard}';
    public const string TOKEN_EXTENDED = '{mnc_faq_bbcode_extended}';
    public const string TOKEN_VIDEOS   = '{mnc_faq_bbcode_videos}';

    /**
     * Ersetzt erkannte BB-Code-FAQ-Vorlagen-Tokens; gibt null zurück, wenn normaler BBCode gerendert werden soll.
     */
    public static function renderIfTemplate(string $rawAnswer): ?string
    {
        $trimmed = trim($rawAnswer);
        return match ($trimmed) {
            self::TOKEN_STANDARD => self::renderStandard(),
            self::TOKEN_EXTENDED => self::renderExtended(),
            self::TOKEN_VIDEOS   => self::renderVideos(),
            default => null,
        };
    }

    /**
     * Rendert den optionalen FAQ-Untertitel als 1:1 Lead-Box mit linker Akzentlinie.
     * Unterstützt Clean-Room-Icon-Tokens ([icon=user], [icon=settings], ...) sowie
     * automatisches Fallback-Mapping importierter [IMG]-Icon-Referenzen auf eigene 3D-SVGs.
     */
    public static function renderSubtitleLead(string $subtitle): string
    {
        $sub = trim($subtitle);
        if ($sub === '') {
            return '';
        }

        // 1. Clean-Room Icon-Token [icon=user]
        if (preg_match('/^\[icon=([a-z0-9\-]+)\]$/i', $sub, $m) === 1) {
            $key = strtolower($m[1]);
            return '<div class="mnc-faq-lead-box is-icon">' . Icons::svg($key, 32) . '</div>';
        }

        // 2. Fallback für importierte [IMG]...[/IMG] Icon-Referenzen -> eigene Clean-Room-3D-SVGs
        if (preg_match('/^\[img\](.+?)\[\/img\]$/i', $sub, $m) === 1) {
            $src = strtolower(trim($m[1]));
            $iconKey = match (true) {
                str_contains($src, 'user') => 'user',
                str_contains($src, 'picture'), str_contains($src, 'photo'), str_contains($src, 'image') => 'image',
                str_contains($src, 'cog'), str_contains($src, 'setting') => 'settings',
                str_contains($src, 'star'), str_contains($src, 'fav') => 'star',
                str_contains($src, 'book') => 'book',
                str_contains($src, 'mail'), str_contains($src, 'pm') => 'mail',
                str_contains($src, 'color'), str_contains($src, 'swatch'), str_contains($src, 'sign') => 'palette',
                str_contains($src, 'friend'), str_contains($src, 'group') => 'users',
                default => 'help-circle',
            };
            return '<div class="mnc-faq-lead-box is-icon">' . Icons::svg($iconKey, 32) . '</div>';
        }

        // 3. Alt-HTML-Rest ignorieren
        if (str_contains($sub, '<')) {
            return '';
        }

        return '<div class="mnc-faq-lead-box is-text">' . htmlspecialchars($sub, ENT_QUOTES, 'UTF-8') . '</div>';
    }

    public static function renderStandard(): string
    {
        $rows = [
            [
                'btn' => self::btn('<strong>B</strong>', 'Fett'),
                'demo' => '<strong>Text</strong>',
                'desc' => 'Text fett darstellen:',
                'code' => '[B]Text[/B]',
            ],
            [
                'btn' => self::btn('<em>I</em>', 'Kursiv'),
                'demo' => '<em>Text</em>',
                'desc' => 'Text kursiv darstellen:',
                'code' => '[I]Text[/I]',
            ],
            [
                'btn' => self::btn('<span style="text-decoration:underline;">U</span>', 'Unterstrichen'),
                'demo' => '<span style="text-decoration:underline;">Text</span>',
                'desc' => 'Text unterstrichen darstellen:',
                'code' => '[U]Text[/U]',
            ],
            [
                'btn' => self::btn('<span style="text-decoration:line-through;">S</span>', 'Durchgestrichen'),
                'demo' => '<span style="text-decoration:line-through;">Text</span>',
                'desc' => 'Text durchgestrichen darstellen:',
                'code' => '[S]Text[/S]',
            ],
            [
                'btn' => self::btn('x<sup>2</sup>', 'Hoch-/Tiefgestellt'),
                'demo' => 'x<sup>2</sup> / H<sub>2</sub>O',
                'desc' => 'Hoch- und tiefgestellter Text:',
                'code' => '[SUP]Text[/SUP] / [SUB]Text[/SUB]',
            ],
            [
                'btn' => self::btn('H1', 'Überschrift'),
                'demo' => '<strong style="font-size:0.96rem;">Überschrift</strong>',
                'desc' => 'Überschriften in sechs Stufen:',
                'code' => '[H1]Text[/H1] bis [H6]Text[/H6]',
            ],
            [
                'btn' => self::btn(self::icoAlign(), 'Ausrichtung'),
                'demo' => 'Ausrichtung',
                'desc' => 'Textausrichtung &amp; Blocksatz:',
                'code' => '[LEFT]Text[/LEFT], [CENTER]Text[/CENTER], [RIGHT]Text[/RIGHT], [JUSTIFY]Text[/JUSTIFY]',
            ],
            [
                'btn' => self::btn(self::icoList(), 'Liste'),
                'demo' => '<ul class="mnc-bbfaq-demo-list"><li>Punkt 1</li><li>Punkt 2</li></ul>',
                'desc' => 'Aufzählungs- oder nummerierte Liste:',
                'code' => '[LIST][*]Punkt 1[*]Punkt 2[/LIST] (auch [LIST=1])',
            ],
            [
                'btn' => self::btn('&#8212;', 'Trennlinie'),
                'demo' => '<hr class="mnc-bbfaq-demo-hr">',
                'desc' => 'Horizontale Trennlinie einfügen:',
                'code' => '[HR]',
            ],
            [
                'btn' => self::btn(self::icoQuote(), 'Zitat'),
                'demo' => '<div class="mnc-bbfaq-demo-quote"><strong>Zitat</strong><span>Text</span></div>',
                'desc' => 'Text als Zitat hervorheben:',
                'code' => '[QUOTE]Text[/QUOTE] oder [QUOTE=Autor]Text[/QUOTE]',
            ],
            [
                'btn' => self::btn('&lt;&gt;', 'Code'),
                'demo' => '<span class="mnc-bbfaq-demo-code">Code</span>',
                'desc' => 'Quelltext / Monospace-Block darstellen:',
                'code' => '[CODE]Text[/CODE]',
            ],
            [
                'btn' => self::btn(self::icoLink(), 'Link'),
                'demo' => '<span class="mnc-bbfaq-demo-link">Link</span>',
                'desc' => 'Text oder Bilder verlinken:',
                'code' => '[URL=https://beispiel.de]Text[/URL] oder [URL]https://beispiel.de[/URL]',
            ],
            [
                'btn' => self::btn(self::icoMail(), 'E-Mail'),
                'demo' => '<span class="mnc-bbfaq-demo-link">E-Mail</span>',
                'desc' => 'E-Mail-Adresse verlinken:',
                'code' => '[EMAIL]info@beispiel.de[/EMAIL]',
            ],
            [
                'btn' => self::btn(self::icoImage(), 'Bild'),
                'demo' => 'Bild (Lightbox)',
                'desc' => 'Bild einbinden (JPG, PNG, GIF, WebP) mit automatischer Lightbox:',
                'code' => '[IMG]https://.../bild.png[/IMG]',
            ],
            [
                'btn' => self::btn(self::icoColor(), 'Farbe'),
                'demo' => '<strong class="mnc-bbfaq-demo-color"><span style="color:#d93025;">F</span><span style="color:#e67e22;">a</span><span style="color:#1b7830;">r</span><span style="color:#1864ab;">b</span><span style="color:#7c3aed;">e</span></strong>',
                'desc' => 'Schriftfarbe per Hex-Farbcode festlegen:',
                'code' => '[COLOR=#2b8a3e]Text[/COLOR]',
            ],
            [
                'btn' => self::btn('&euro;', 'Sonderzeichen'),
                'demo' => '&euro; &copy; &reg; &trade;',
                'desc' => 'Sonderzeichen direkt im Text einfügen (&euro;, &copy;, &reg;, &trade;).',
                'code' => '',
            ],
        ];

        return '<div class="mnc-bbfaq">'
            . self::renderToolbar('standard')
            . '<div class="mnc-bbfaq-section-head">Standard BB-Codes im Editor</div>'
            . self::renderTable($rows)
            . '</div>';
    }

    public static function renderExtended(): string
    {
        $rows = [
            [
                'btn' => self::btn(self::icoLightbox(), 'Lightbox'),
                'demo' => '<strong>Lightbox-Bild</strong>',
                'desc' => 'Bild als verkleinerte Vorschau mit Klick-Vergrößerung einbinden:',
                'code' => '[LIGHTBOX=https://.../vollbild.jpg]https://.../vorschau.jpg[/LIGHTBOX]',
            ],
            [
                'btn' => self::btn(self::icoSpoiler(), 'Spoiler / FSK'),
                'demo' => '<strong>Spoiler / Klapptext</strong>',
                'desc' => 'Lange Texte, Screenshots oder FSK-Hinweise platzsparend einklappen:',
                'code' => '[SPOILER]Versteckter Inhalt[/SPOILER] oder [SPOILER=FSK / Hinweis]Inhalt[/SPOILER]',
            ],
            [
                'btn' => self::btn(self::icoInfo(), 'Hinweis-Box'),
                'demo' => '<strong>Hinweis-Boxen</strong>',
                'desc' => 'Farbig hervorgehobene Info- oder Warnmeldung im Beitrag:',
                'code' => '[INFO]Wichtiger Hinweis für alle Leser[/INFO]',
            ],
            [
                'btn' => self::btn('Aa', 'Schriftgröße'),
                'demo' => '<strong>Schriftgröße</strong>',
                'desc' => 'Textgröße in Pixeln festlegen (10 bis 28 px):',
                'code' => '[SIZE=16]Größerer Text[/SIZE]',
            ],
            [
                'btn' => self::btn(self::icoTable(), 'Tabelle'),
                'demo' => '<strong>Tabellen</strong>',
                'desc' => 'Strukturierte Tabellen direkt in Beiträgen erstellen:',
                'code' => '[TABLE][TR][TH]Spalte 1[/TH][TH]Spalte 2[/TH][/TR][TR][TD]Wert A[/TD][TD]Wert B[/TD][/TR][/TABLE]',
            ],
            [
                'btn' => self::btn(self::icoSmile(), 'Smilies'),
                'demo' => '<strong>Smilies &amp; Kürzel</strong>',
                'desc' => 'Text-Smilies und hinterlegte Foren-Smilies direkt per Kürzel oder Klick im Editor:',
                'code' => ':)  :D  ;)  :cool:  :lol:  :fire:  :gg:  :thumbsup:',
            ],
            [
                'btn' => self::btn(self::icoImage(), 'Meine Bilder'),
                'demo' => '<strong>Bilder &amp; Anhänge</strong>',
                'desc' => 'Eigene hochgeladene Bilder aus „Meine Bilder &amp; Anhänge“ direkt per 1-Klick-BB-Code einfügen.',
                'code' => '[IMG]uploads/hosted/beispiel.jpg[/IMG]',
            ],
        ];

        return '<div class="mnc-bbfaq">'
            . self::renderToolbar('extended')
            . '<div class="mnc-bbfaq-section-head">Erweiterte BB-Codes, Dateianhänge &amp; Community-Funktionen</div>'
            . self::renderTable($rows)
            . '</div>';
    }

    public static function renderVideos(): string
    {
        return '<div class="mnc-bbfaq">'
            . self::renderToolbar('videos')
            . '<div class="mnc-bbfaq-section-head">Hilfe zur Einbindung von Videos (HTML5-Player)</div>'
            . '<p class="mnc-bbfaq-intro">Alle Videos werden ohne Flash über den modernen <strong>HTML5-Player</strong> im 16:9-Format abgespielt. '
            . 'Eingebettete YouTube-Videos werden automatisch datenschutzfreundlich über <code>youtube-nocookie.com</code> geladen.</p>'
            . '<div class="mnc-bbfaq-subbar">Video-Typ: YouTube (vollständige URL)</div>'
            . '<div class="mnc-bbfaq-vid-row">'
            . '<div class="mnc-bbfaq-vid-ico">' . self::btn(self::icoYoutube(), 'YouTube', true) . '</div>'
            . '<div class="mnc-bbfaq-vid-txt">Kopiere die vollständige YouTube-Adresse direkt in den BB-Code:<br>'
            . '<span class="mnc-bbfaq-url">https://www.youtube.com/watch?v=<strong class="mnc-bbfaq-hl">dQw4w9WgXcQ</strong></span></div>'
            . '<div class="mnc-bbfaq-vid-code"><div class="mnc-bbfaq-code-lbl">BB-Code:</div>'
            . '<div class="mnc-bbfaq-code-box">[youtube]https://www.youtube.com/watch?v=dQw4w9WgXcQ[/youtube]</div></div>'
            . '</div>'
            . '<div class="mnc-bbfaq-subbar">Video-Typ: YouTube-Kurzlink oder reine Video-ID</div>'
            . '<div class="mnc-bbfaq-vid-row">'
            . '<div class="mnc-bbfaq-vid-ico">' . self::btn(self::icoVideoPlay(), 'Video-ID', true) . '</div>'
            . '<div class="mnc-bbfaq-vid-txt">Alternativ genügen der Kurzlink <code>youtu.be/...</code> oder einfach die 11-stellige Video-ID:<br>'
            . '<span class="mnc-bbfaq-url">https://youtu.be/<strong class="mnc-bbfaq-hl">dQw4w9WgXcQ</strong></span></div>'
            . '<div class="mnc-bbfaq-vid-code"><div class="mnc-bbfaq-code-lbl">BB-Code:</div>'
            . '<div class="mnc-bbfaq-code-box">[youtube]dQw4w9WgXcQ[/youtube]</div></div>'
            . '</div>'
            . '<div class="mnc-bbfaq-subbar">Video-Mediathek BB-Codes (Vimeo, Dailymotion, Twitch, MP4/WebM, MP3/M4A &amp; Playlisten)</div>'
            . '<div class="mnc-bbfaq-vid-row">'
            . '<div class="mnc-bbfaq-vid-ico">' . self::btn(self::icoFilm(), 'Mediathek', true) . '</div>'
            . '<div class="mnc-bbfaq-vid-txt">Bei aktivierter <strong>Video-Mediathek</strong> stehen im BB-Code-Editor eigene Schaltflächen für alle aktiven Video-, Audio- und Playlist-Typen bereit:<br>'
            . '<code>[Vimeo]ID[/Vimeo]</code> · <code>[Dailymotion]ID[/Dailymotion]</code> · <code>[Twitch]VOD-ID[/Twitch]</code><br>'
            . '<code>[StreamMP4]datei.mp4[/StreamMP4]</code> · <code>[StreamWebM]datei.webm[/StreamWebM]</code><br>'
            . '<code>[StreamMP3]song.mp3[/StreamMP3]</code> · <code>[StreamM4A]song.m4a[/StreamM4A]</code> · <code>[PLFile]Playlist-ID[/PLFile]</code></div>'
            . '<div class="mnc-bbfaq-vid-code"><div class="mnc-bbfaq-code-lbl">Beispiel:</div>'
            . '<div class="mnc-bbfaq-code-box">[StreamMP4]demo.mp4[/StreamMP4]</div></div>'
            . '</div>'
            . '</div>';
    }

    /**
     * Rendert die visuelle 2-reihige Editor-Toolbar mit blau markierter Fokus-Gruppe.
     */
    private static function renderToolbar(string $focusGroup): string
    {
        $stdOn = $focusGroup === 'standard';
        $extOn = $focusGroup === 'extended';
        $vidOn = $focusGroup === 'videos';

        $row1Groups = [
            [
                'active' => $stdOn,
                'items' => [
                    self::btn('<strong>B</strong>', 'Fett'),
                    self::btn('<em>I</em>', 'Kursiv'),
                    self::btn('<span style="text-decoration:underline;">U</span>', 'Unterstrichen'),
                    self::btn('<span style="text-decoration:line-through;">S</span>', 'Durchgestrichen'),
                    self::btn('x<sup>2</sup>', 'Hochgestellt'),
                    self::btn('x<sub>2</sub>', 'Tiefgestellt'),
                ],
            ],
            [
                'active' => $stdOn,
                'items' => [
                    self::btn('H1', 'Überschrift 1'),
                    self::btn('H2', 'Überschrift 2'),
                    self::btn('H3', 'Überschrift 3'),
                    self::btn('H4', 'Überschrift 4'),
                    self::btn('H5', 'Überschrift 5'),
                    self::btn('H6', 'Überschrift 6'),
                ],
            ],
            [
                'active' => $stdOn,
                'items' => [
                    self::btn(self::icoAlign(), 'Links'),
                    self::btn(self::icoAlignCenter(), 'Zentriert'),
                    self::btn(self::icoAlignRight(), 'Rechts'),
                    self::btn(self::icoList(), 'Liste'),
                    self::btn('&#8212;', 'Trennlinie'),
                    self::btn(self::icoQuote(), 'Zitat'),
                    self::btn('&lt;&gt;', 'Code'),
                ],
            ],
        ];

        $row2Groups = [
            [
                'active' => $stdOn,
                'items' => [
                    self::btn(self::icoLink(), 'Link'),
                    self::btn(self::icoMail(), 'E-Mail'),
                    self::btn(self::icoImage(), 'Bild'),
                ],
            ],
            [
                'active' => $extOn,
                'items' => [
                    self::btn(self::icoLightbox(), 'Lightbox'),
                    self::btn(self::icoSpoiler(), 'Spoiler'),
                    self::btn(self::icoInfo(), 'Hinweis'),
                    self::btn(self::icoTable(), 'Tabelle'),
                    self::btn(self::icoSmile(), 'Smilies'),
                ],
            ],
            [
                'active' => $stdOn,
                'items' => [
                    self::btn(self::icoColor(), 'Farbe'),
                    self::btn('&euro;', 'Euro'),
                    self::btn('&copy;', 'Copyright'),
                    self::btn('&reg;', 'Registriert'),
                    self::btn('TM', 'Trademark'),
                ],
            ],
            [
                'active' => $vidOn,
                'items' => [
                    self::btn(self::icoYoutube(), 'YouTube'),
                    self::btn(self::icoVideoPlay(), 'Video-ID'),
                    self::btn(self::icoFilm(), 'Mediathek'),
                ],
            ],
        ];

        $renderRow = static function (array $groups): string {
            $html = '<div class="mnc-bbfaq-tb-row">';
            foreach ($groups as $g) {
                $cls = $g['active'] ? 'mnc-bbfaq-tb-grp is-focus' : 'mnc-bbfaq-tb-grp is-dim';
                $html .= '<span class="' . $cls . '">' . implode('', $g['items']) . '</span>';
            }
            return $html . '</div>';
        };

        return '<div class="mnc-bbfaq-tb-wrap" aria-hidden="true">'
            . $renderRow($row1Groups)
            . $renderRow($row2Groups)
            . '</div>';
    }

    /**
     * @param list<array{btn: string, demo: string, desc: string, code: string}> $rows
     */
    private static function renderTable(array $rows): string
    {
        $html = '<table class="mnc-bbfaq-tbl"><tbody>';
        foreach ($rows as $r) {
            $codeHtml = $r['code'] !== ''
                ? '<div class="mnc-bbfaq-syntax">' . htmlspecialchars($r['code'], ENT_QUOTES, 'UTF-8') . '</div>'
                : '';
            $html .= '<tr>'
                . '<td class="mnc-bbfaq-col-ico">' . $r['btn'] . '</td>'
                . '<td class="mnc-bbfaq-col-demo">' . $r['demo'] . '</td>'
                . '<td class="mnc-bbfaq-col-desc"><div class="mnc-bbfaq-desc">' . $r['desc'] . '</div>' . $codeHtml . '</td>'
                . '</tr>';
        }
        return $html . '</tbody></table>';
    }

    private static function btn(string $inner, string $title, bool $large = false): string
    {
        $cls = $large ? 'mnc-bbfaq-btn is-lg' : 'mnc-bbfaq-btn';
        return '<span class="' . $cls . '" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">' . $inner . '</span>';
    }

    private static function icoAlign(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M2.5 4h11M2.5 7h7.5M2.5 10h11M2.5 13h7.5"/></svg>';
    }

    private static function icoAlignCenter(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M2.5 4h11M4.2 7h7.6M2.5 10h11M4.2 13h7.6"/></svg>';
    }

    private static function icoAlignRight(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M2.5 4h11M6 7h7.5M2.5 10h11M6 13h7.5"/></svg>';
    }

    private static function icoList(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="3" cy="4" r="1" fill="currentColor" stroke="none"/><circle cx="3" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="3" cy="12" r="1" fill="currentColor" stroke="none"/><path d="M6 4h7.5M6 8h7.5M6 12h7.5"/></svg>';
    }

    private static function icoQuote(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><path d="M3 4.5h10v6H7.2L4.5 13v-2.5H3v-6Z" stroke="#2b8a3e" stroke-width="1.4" fill="#e6f5ea" stroke-linejoin="round"/></svg>';
    }

    private static function icoLink(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="#1864ab" stroke-width="1.6" stroke-linecap="round"><path d="M6.5 9.5l3-3M5.5 7L4 8.5a2.1 2.1 0 0 0 3 3L8.5 10M10.5 9L12 7.5a2.1 2.1 0 0 0-3-3L7.5 6"/></svg>';
    }

    private static function icoMail(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><rect x="2" y="3.5" width="12" height="9" rx="1.3" fill="#e8f3ff" stroke="#1864ab" stroke-width="1.3"/><path d="M2.5 4.2L8 8.6l5.5-4.4" stroke="#1864ab" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    private static function icoImage(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><rect x="2" y="3" width="12" height="10" rx="1.4" fill="#eef7f0" stroke="#2b8a3e" stroke-width="1.3"/><circle cx="5.5" cy="6.2" r="1.2" fill="#eab308"/><path d="M3 11.5l3-3 2.2 2 2.3-2.5L13 11.5" stroke="#2b8a3e" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    private static function icoColor(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><rect x="2" y="2" width="5.5" height="5.5" rx="1" fill="#ef4444"/><rect x="8.5" y="2" width="5.5" height="5.5" rx="1" fill="#3b82f6"/><rect x="2" y="8.5" width="5.5" height="5.5" rx="1" fill="#22c55e"/><rect x="8.5" y="8.5" width="5.5" height="5.5" rx="1" fill="#eab308"/></svg>';
    }

    private static function icoLightbox(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><rect x="2" y="2.5" width="9.5" height="8" rx="1.2" fill="#e6f5ea" stroke="#1b7830" stroke-width="1.3"/><circle cx="11.2" cy="10.8" r="2.6" fill="#ffffff" stroke="#1864ab" stroke-width="1.3"/><path d="M13.1 12.7l1.4 1.4" stroke="#1864ab" stroke-width="1.4" stroke-linecap="round"/></svg>';
    }

    private static function icoSpoiler(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><rect x="2" y="3" width="12" height="10" rx="1.4" fill="#f1f5f9" stroke="#475569" stroke-width="1.3"/><path d="M5 6.8h6M5 9.5h4" stroke="#475569" stroke-width="1.4" stroke-linecap="round"/></svg>';
    }

    private static function icoInfo(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><circle cx="8" cy="8" r="6" fill="#2563eb"/><circle cx="8" cy="5.1" r="1" fill="#ffffff"/><path d="M8 7.3v3.8" stroke="#ffffff" stroke-width="1.7" stroke-linecap="round"/></svg>';
    }

    private static function icoTable(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><rect x="2" y="3" width="12" height="10" rx="1.2" fill="#f8fafc" stroke="#1b7830" stroke-width="1.3"/><path d="M2 6.5h12M6.2 3v10M10.2 3v10" stroke="#1b7830" stroke-width="1.1"/></svg>';
    }

    private static function icoSmile(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><circle cx="8" cy="8" r="6" fill="#facc15" stroke="#b45309" stroke-width="1.2"/><circle cx="6" cy="6.6" r="0.9" fill="#451a03"/><circle cx="10" cy="6.6" r="0.9" fill="#451a03"/><path d="M5.5 9.8c.7 1.1 1.5 1.5 2.5 1.5s1.8-.4 2.5-1.5" stroke="#451a03" stroke-width="1.2" stroke-linecap="round"/></svg>';
    }

    private static function icoYoutube(): string
    {
        return '<svg viewBox="0 0 16 16" width="14" height="14" fill="none"><rect x="1.5" y="3.2" width="13" height="9.6" rx="2.4" fill="#dc2626"/><path d="M6.6 5.8l4.2 2.2-4.2 2.2V5.8Z" fill="#ffffff"/></svg>';
    }

    private static function icoVideoPlay(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><circle cx="8" cy="8" r="6" fill="#0284c7"/><path d="M6.7 5.5l4 2.5-4 2.5v-5Z" fill="#ffffff"/></svg>';
    }

    private static function icoFilm(): string
    {
        return '<svg viewBox="0 0 16 16" width="13" height="13" fill="none"><rect x="2" y="3" width="12" height="10" rx="1.4" fill="#334155"/><path d="M4.5 3v10M11.5 3v10M2 6h2.5M2 10h2.5M11.5 6H14M11.5 10H14" stroke="#ffffff" stroke-width="1.1"/></svg>';
    }
}
