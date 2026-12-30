<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Security;

/**
 * XSS-sicherer Clean-Room BBCode-Parser (escaped zuerst alles HTML, wandelt danach geprüfte BBCode-Tags um).
 */
final class Bbcode
{
    /** @var array<string, string> */
    public const array SMILIES = [
        ':thumbsup:' => '👍',
        ':thumbsdown:' => '👎',
        ':clap:' => '👏',
        ':fire:' => '🔥',
        ':gg:' => '🏆',
        ':target:' => '🎯',
        ':heart:' => '❤️',
        ':star:' => '⭐',
        ':cool:' => '😎',
        ':lol:' => '😂',
        ':wink:' => '😉',
        ':love:' => '😍',
        ':think:' => '🤔',
        ':wow:' => '😮',
        ':cry:' => '😢',
        ':angry:' => '😡',
        ':game:' => '🎮',
        ':sword:' => '⚔️',
        ':shield:' => '🛡️',
        ':rocket:' => '🚀',
        ':bolt:' => '⚡',
        ':party:' => '🎉',
        ':beer:' => '🍺',
        ':coffee:' => '☕',
        ':cake:' => '🎂',
        ':ok:' => '✅',
        ':no:' => '❌',
        ':warn:' => '⚠️',
        ':idea:' => '💡',
        ':100:' => '💯',
        ':)' => '🙂',
        ':-)' => '🙂',
        ':D' => '😄',
        ':-D' => '😄',
        ';)' => '😉',
        ';-)' => '😉',
        ':P' => '😛',
        ':(' => '🙁',
        ':-(' => '🙁',
    ];

    /** @var array<string, string>|null */
    private static ?array $customSmilies = null;

    private static int $wordWrap = 0;

    private static bool $youtubeTwoClick = false;

    /** @var array<string, callable(string, string): string> */
    private static array $customTags = [];

    /**
     * Registriert einen generischen, plugin-erweiterbaren BBCode-Tag (0 Core-Patches).
     *
     * @param callable(string, string): string $renderer Callback erhält ($innerRaw, $argRaw) und liefert sicheres HTML
     */
    public static function registerTag(string $tag, callable $renderer): void
    {
        $clean = strtolower((string)preg_replace('/[^a-z0-9_\-]/i', '', trim($tag)));
        if ($clean !== '') {
            self::$customTags[$clean] = $renderer;
        }
    }

    /**
     * Entfernt alle registrierten Plugin-BBCode-Tags (saubere Isolation zwischen App-Instanzen).
     */
    public static function clearCustomTags(): void
    {
        self::$customTags = [];
    }

    /**
     * Setzt den automatischen Textumbruch für überlange Wörter (0 = deaktiviert).
     */
    public static function setWordWrap(int $maxLen): void
    {
        self::$wordWrap = max(0, min(500, $maxLen));
    }

    /**
     * Schaltet für [youtube]-Tags zwischen direktem youtube-nocookie.com-Player (Standard: false)
     * und DSGVO-2-Klick-Platzhalter (true) um.
     */
    public static function setYoutubeTwoClick(bool $enabled): void
    {
        self::$youtubeTwoClick = $enabled;
    }

    public static function isYoutubeTwoClick(): bool
    {
        return self::$youtubeTwoClick;
    }

    /**
     * Setzt benutzerdefinierte Smilies aus dem ACP (null setzt auf Standard-Smilies zurück).
     *
     * @param array<string, string>|null $map
     */
    public static function setCustomSmilies(?array $map): void
    {
        self::$customSmilies = ($map !== null && $map !== []) ? $map : null;
    }

    /**
     * Liefert alle aktuell aktiven Smilies (Standard + ACP-Erweiterungen).
     *
     * @return array<string, string>
     */
    public static function activeSmilies(): array
    {
        if (self::$customSmilies === null) {
            return self::SMILIES;
        }
        return array_merge(self::SMILIES, self::$customSmilies);
    }

    public static function toHtml(
        string $source,
        bool $allowBbcode = true,
        bool $allowSmilies = true,
        bool $allowImages = true
    ): string {
        if (trim($source) === '') {
            return '';
        }

        if (!$allowBbcode) {
            $text = Security::escape($source);
            $text = str_replace(["\r\n", "\r"], "\n", $text);
            if ($allowSmilies) {
                $text = self::replaceSmiliesSafe($text);
            }
            if (self::$wordWrap > 0) {
                $text = self::applyWordWrapSafe($text, self::$wordWrap);
            }
            $text = nl2br($text);
            return (string)preg_replace('#(<br\s*/?>\s*){3,}#i', '<br><br>', $text);
        }

        // 1. Code-Blöcke vorab extrahieren, damit darin kein BBCode geparst wird
        $codeBlocks = [];
        $text = (string)preg_replace_callback(
            '/\[code(?:=([a-z0-9_\-\+]{1,20}))?\](.*?)\[\/code\]/is',
            static function (array $m) use (&$codeBlocks): string {
                $key = '%%MNC_CODE_' . count($codeBlocks) . '%%';
                $lang = isset($m[1]) && $m[1] !== '' ? ' data-lang="' . Security::escape(strtolower($m[1])) . '"' : '';
                $inner = trim($m[2], "\r\n");
                if ($lang === '' && !str_contains($inner, "\n") && !str_contains($inner, "\r") && mb_strlen($inner) <= 64) {
                    $codeBlocks[$key] = '<code class="mnc-bb-inline-code">' . Security::escape($inner) . '</code>';
                } else {
                    $codeBlocks[$key] = '<pre class="mnc-bb-code"' . $lang . '><code>' . Security::escape($inner) . '</code></pre>';
                }
                return $key;
            },
            $source
        );

        // 2. Vollständiges HTML-Escaping (verhindert jegliches XSS)
        $text = Security::escape($text);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // 3. Einfache Formatierungen
        $patterns = [
            '/\[b\](.*?)\[\/b\]/is' => '<strong>$1</strong>',
            '/\[i\](.*?)\[\/i\]/is' => '<em>$1</em>',
            '/\[u\](.*?)\[\/u\]/is' => '<span class="mnc-bb-u">$1</span>',
            '/\[s\](.*?)\[\/s\]/is' => '<del>$1</del>',
            '/\[sub\](.*?)\[\/sub\]/is' => '<sub>$1</sub>',
            '/\[sup\](.*?)\[\/sup\]/is' => '<sup>$1</sup>',
            '/\[h1\](.*?)\[\/h1\]/is' => '<h1>$1</h1>',
            '/\[h2\](.*?)\[\/h2\]/is' => '<h2>$1</h2>',
            '/\[h3\](.*?)\[\/h3\]/is' => '<h3>$1</h3>',
            '/\[h4\](.*?)\[\/h4\]/is' => '<h4>$1</h4>',
            '/\[h5\](.*?)\[\/h5\]/is' => '<h5>$1</h5>',
            '/\[h6\](.*?)\[\/h6\]/is' => '<h6>$1</h6>',
            '/\[left\](.*?)\[\/left\]/is' => '<div style="text-align:left;">$1</div>',
            '/\[center\](.*?)\[\/center\]/is' => '<div class="mnc-bb-center">$1</div>',
            '/\[right\](.*?)\[\/right\]/is' => '<div style="text-align:right;">$1</div>',
            '/\[justify\](.*?)\[\/justify\]/is' => '<div style="text-align:justify;">$1</div>',
            '/\[info\](.*?)\[\/info\]/is' => '<div class="mnc-alert mnc-alert-warning" style="margin:0.5rem 0;">$1</div>',
            '/\[hr\]/i' => '<hr class="mnc-divider">',
        ];
        foreach ($patterns as $regex => $replacement) {
            $text = (string)preg_replace($regex, $replacement, $text);
        }

        // 3b. Schriftgröße & -farbe: [font=25=ff3333]...[/font], [font=20=00FF00=Arial]...[/font], [size=10..36] / [font=10..36] & E-Mail
        for ($i = 0; $i < 3; $i++) {
            $text = (string)preg_replace_callback(
                '/\[font=(\d{1,2})=#?([0-9a-f]{3}|[0-9a-f]{6})(?:=([a-z0-9 ,\-_]{1,32}))?\]((?:(?!\[font\b|\[\/font\]).)*)\[\/font\]/is',
                static function (array $m): string {
                    $px = max(10, min(36, (int)$m[1]));
                    $col = strtolower($m[2]);
                    return '<span style="font-size:' . $px . 'px;color:#' . $col . ';">' . $m[4] . '</span>';
                },
                $text
            );
            $text = (string)preg_replace_callback(
                '/\[(?:size|font)=(\d{1,2})\]((?:(?!\[(?:size|font)\b|\[\/(?:size|font)\]).)*)\[\/(?:size|font)\]/is',
                static function (array $m): string {
                    $px = max(10, min(36, (int)$m[1]));
                    return '<span style="font-size:' . $px . 'px;">' . $m[2] . '</span>';
                },
                $text
            );
            $text = (string)preg_replace_callback(
                '/\[font=#?([0-9a-f]{6})\]((?:(?!\[font\b|\[\/font\]).)*)\[\/font\]/is',
                static fn(array $m): string => '<span style="color:#' . strtolower($m[1]) . ';">' . $m[2] . '</span>',
                $text
            );
        }
        $text = (string)preg_replace('/\[font=[a-z0-9 ,\-_]{1,40}\](.*?)\[\/font\]/is', '$1', $text);
        $text = (string)preg_replace_callback(
            '/\[email=([^\s\[\]<>"\']{3,160})\](.*?)\[\/email\]/is',
            static function (array $m): string {
                $mail = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (filter_var($mail, FILTER_VALIDATE_EMAIL) === false) {
                    return $m[2];
                }
                $esc = Security::escape($mail);
                return '<a href="mailto:' . $esc . '">' . $m[2] . '</a>';
            },
            $text
        );
        $text = (string)preg_replace_callback(
            '/\[email\]([^\s\[\]<>"\']{3,160})\[\/email\]/is',
            static function (array $m): string {
                $mail = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (filter_var($mail, FILTER_VALIDATE_EMAIL) === false) {
                    return $m[1];
                }
                $esc = Security::escape($mail);
                return '<a href="mailto:' . $esc . '">' . $esc . '</a>';
            },
            $text
        );

        // 4. Farbe (nur validierte 3- oder 6-stellige Hex-Farben)
        $text = (string)preg_replace_callback(
            '/\[color=#?([0-9a-f]{3}|[0-9a-f]{6})\](.*?)\[\/color\]/is',
            static fn(array $m): string => '<span style="color:#' . strtolower($m[1]) . '">' . $m[2] . '</span>',
            $text
        );

        // 5. Zitate (bis zu 3 Ebenen verschachtelbar)
        for ($i = 0; $i < 3; $i++) {
            $text = (string)preg_replace_callback(
                '/\[quote(?:=([^\]]{1,64}))?\]((?:(?!\[quote\b|\[\/quote\]).)*)\[\/quote\]/is',
                static function (array $m): string {
                    $author = isset($m[1]) && trim($m[1]) !== ''
                        ? '<cite class="mnc-bb-quote-author">' . trim($m[1]) . ' schrieb:</cite>'
                        : '';
                    return '<blockquote class="mnc-bb-quote">' . $author . '<div>' . trim($m[2]) . '</div></blockquote>';
                },
                $text
            );
        }

        // 6. Spoiler
        $text = (string)preg_replace_callback(
            '/\[spoiler(?:=([^\]]{1,64}))?\](.*?)\[\/spoiler\]/is',
            static function (array $m): string {
                $label = isset($m[1]) && trim($m[1]) !== '' ? trim($m[1]) : 'Spoiler anzeigen';
                return '<details class="mnc-bb-spoiler"><summary>' . $label . '</summary><div>' . trim($m[2]) . '</div></details>';
            },
            $text
        );

        // 7. Listen [list][*]...[/list]
        $text = (string)preg_replace_callback(
            '/\[list(?:=(1))?\](.*?)\[\/list\]/is',
            static function (array $m): string {
                $tag = ($m[1] ?? '') === '1' ? 'ol' : 'ul';
                $parts = preg_split('/\[\*\]/i', $m[2]) ?: [];
                $items = [];
                foreach ($parts as $p) {
                    $trimmed = trim($p);
                    if ($trimmed !== '') {
                        $items[] = '<li>' . $trimmed . '</li>';
                    }
                }
                return $items !== [] ? '<' . $tag . ' class="mnc-bb-list">' . implode('', $items) . '</' . $tag . '>' : '';
            },
            $text
        );

        // 8. Bilder [img]...[/img] & [lightbox=URL]THUMB[/lightbox] (strikte URL-Prüfung, Lightbox)
        if ($allowImages) {
            $text = (string)preg_replace_callback(
                '/\[img\](.*?)\[\/img\]/is',
                static function (array $m): string {
                    $rawUrl = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
                    $safe = Security::sanitizeUrl($rawUrl, true);
                    if ($safe === '') {
                        return '';
                    }
                    $esc = Security::escape($safe);
                    return '<a href="' . $esc . '" data-mnc-lightbox="1" class="mnc-bb-img-link">'
                        . '<img src="' . $esc . '" alt="Bild" loading="lazy" class="mnc-bb-img"></a>';
                },
                $text
            );
            $text = (string)preg_replace_callback(
                '/\[imgl\](.*?)\[\/imgl\]/is',
                static function (array $m): string {
                    $rawUrl = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
                    $safe = Security::sanitizeUrl($rawUrl, true);
                    if ($safe === '') {
                        return '';
                    }
                    $esc = Security::escape($safe);
                    return '<a href="' . $esc . '" data-mnc-lightbox="1" class="mnc-bb-img-link" style="float:left;margin:0 1rem 0.6rem 0;">'
                        . '<img src="' . $esc . '" alt="Bild" loading="lazy" class="mnc-bb-img"></a>';
                },
                $text
            );
            $text = (string)preg_replace_callback(
                '/\[imgr\](.*?)\[\/imgr\]/is',
                static function (array $m): string {
                    $rawUrl = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
                    $safe = Security::sanitizeUrl($rawUrl, true);
                    if ($safe === '') {
                        return '';
                    }
                    $esc = Security::escape($safe);
                    return '<a href="' . $esc . '" data-mnc-lightbox="1" class="mnc-bb-img-link" style="float:right;margin:0 0 0.6rem 1rem;">'
                        . '<img src="' . $esc . '" alt="Bild" loading="lazy" class="mnc-bb-img"></a>';
                },
                $text
            );
            $text = (string)preg_replace_callback(
                '/\[imglight(?:=([^\]]*))?\](.*?)\[\/imglight\]/is',
                static function (array $m): string {
                    $argRaw = html_entity_decode(trim((string)($m[1] ?? '')), ENT_QUOTES, 'UTF-8');
                    $innerRaw = html_entity_decode(trim($m[2]), ENT_QUOTES, 'UTF-8');
                    $safeInner = Security::sanitizeUrl($innerRaw, true);
                    $safeArg = $argRaw !== '' ? Security::sanitizeUrl($argRaw, true) : '';
                    $fullUrl = $safeArg !== '' ? $safeArg : $safeInner;
                    $thumbUrl = $safeInner !== '' ? $safeInner : $fullUrl;
                    if ($fullUrl === '') {
                        return '';
                    }
                    return '<a href="' . Security::escape($fullUrl) . '" data-mnc-lightbox="1" class="mnc-bb-img-link">'
                        . '<img src="' . Security::escape($thumbUrl) . '" alt="Bild" loading="lazy" class="mnc-bb-img"></a>';
                },
                $text
            );
            $text = (string)preg_replace_callback(
                '/\[lightbox=([^\]]+)\](.*?)\[\/lightbox\]/is',
                static function (array $m): string {
                    $fullRaw = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
                    $thumbRaw = html_entity_decode(trim($m[2]), ENT_QUOTES, 'UTF-8');
                    $safeFull = Security::sanitizeUrl($fullRaw, true);
                    $safeThumb = Security::sanitizeUrl($thumbRaw !== '' ? $thumbRaw : $fullRaw, true);
                    if ($safeFull === '' || $safeThumb === '') {
                        return '';
                    }
                    $escFull = Security::escape($safeFull);
                    $escThumb = Security::escape($safeThumb);
                    return '<a href="' . $escFull . '" data-mnc-lightbox="1" class="mnc-bb-img-link">'
                        . '<img src="' . $escThumb . '" alt="Bild" loading="lazy" class="mnc-bb-img"></a>';
                },
                $text
            );
        }

        // 8b. Tabellen [table][tr][th]...[/th][td]...[/td][/tr][/table]
        $text = (string)preg_replace_callback(
            '/\[table\](.*?)\[\/table\]/is',
            static function (array $m): string {
                $inner = (string)preg_replace('/\[tr\](.*?)\[\/tr\]/is', '<tr>$1</tr>', $m[1]);
                $inner = (string)preg_replace('/\[th\](.*?)\[\/th\]/is', '<th>$1</th>', $inner);
                $inner = (string)preg_replace('/\[td\](.*?)\[\/td\]/is', '<td>$1</td>', $inner);
                $inner = (string)preg_replace('#\s*<(/?(?:tr|th|td))>\s*#i', '<$1>', $inner);
                return '<table class="mnc-table mnc-bb-table"><tbody>' . trim($inner) . '</tbody></table>';
            },
            $text
        );

        // 8b2. Generische Plugin-BBCode-Tags (z. B. Video-Mediathek-Cores; geschützt über Platzhalter vor nl2br/Smilies)
        if (self::$customTags !== []) {
            foreach (self::$customTags as $tagKey => $renderer) {
                $quotedTag = preg_quote($tagKey, '/');
                $text = (string)preg_replace_callback(
                    '/\[' . $quotedTag . '(?:=([^\]]{1,120}))?\](.*?)\[\/' . $quotedTag . '\]/is',
                    static function (array $m) use ($renderer, &$codeBlocks): string {
                        $argRaw = isset($m[1]) ? trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
                        $innerRaw = trim(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        $rendered = (string)$renderer($innerRaw, $argRaw);
                        if ($rendered === '') {
                            return '';
                        }
                        $key = '%%MNC_CODE_' . count($codeBlocks) . '%%';
                        $codeBlocks[$key] = $rendered;
                        return $key;
                    },
                    $text
                );
            }
        }

        // 8c. YouTube-Player [youtube]ID_ODER_URL[/youtube] (Standard: direkter 16:9 youtube-nocookie.com-Embed; optional 2-Klick-Schutz)
        $text = (string)preg_replace_callback(
            '/\[youtube\](.*?)\[\/youtube\]/is',
            static function (array $m): string {
                $raw = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
                $id = '';
                if (preg_match('/^[A-Za-z0-9_\-]{11}$/', $raw) === 1) {
                    $id = $raw;
                } elseif (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/|youtube-nocookie\.com/embed/)([A-Za-z0-9_\-]{11})#', $raw, $ym) === 1) {
                    $id = $ym[1];
                }
                if ($id === '') {
                    return '';
                }
                $watchUrl = 'https://www.youtube.com/watch?v=' . rawurlencode($id);
                $baseEmbed = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($id);
                if (self::$youtubeTwoClick) {
                    return '<div class="mnc-bb-yt" data-yt-embed="' . Security::escape($baseEmbed) . '">'
                        . '<div class="mnc-bb-yt-notice"><strong>YouTube-Video (DSGVO 2-Klick-Schutz)</strong><br>'
                        . '<span class="mnc-muted" style="font-size:0.82rem;">Erst nach deinem Klick wird der Player von youtube-nocookie.com geladen.</span></div>'
                        . '<div style="display:flex;gap:0.45rem;flex-wrap:wrap;justify-content:center;">'
                        . '<button type="button" class="mnc-btn mnc-btn-primary mnc-btn-sm mnc-yt-load-btn">Video hier laden</button>'
                        . '<a class="mnc-btn mnc-btn-sm" href="' . Security::escape($watchUrl) . '" target="_blank" rel="noopener noreferrer">Auf YouTube öffnen</a>'
                        . '</div></div>';
                }
                $embedUrl = $baseEmbed . '?rel=0&modestbranding=1';
                return '<div class="mnc-bb-yt-player">'
                    . '<div class="mnc-bb-yt-frame">'
                    . '<iframe src="' . Security::escape($embedUrl) . '" title="YouTube-Video" loading="lazy"'
                    . ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"'
                    . ' referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>'
                    . '</div>'
                    . '<div class="mnc-bb-yt-bar">'
                    . '<span>YouTube</span>'
                    . '<a href="' . Security::escape($watchUrl) . '" target="_blank" rel="noopener noreferrer">Auf YouTube ansehen &nearr;</a>'
                    . '</div></div>';
            },
            $text
        );

        // 9. Links [url=...]Text[/url] und [url]...[/url]
        $text = (string)preg_replace_callback(
            '/\[url=([^\]]+)\](.*?)\[\/url\]/is',
            static function (array $m): string {
                $rawUrl = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
                $safe = Security::sanitizeUrl($rawUrl, true);
                if ($safe === '') {
                    return $m[2];
                }
                // Verlinkte Bilder ([url=...][img]...[/img][/url]) nicht doppelt in <a> + Lightbox schachteln
                $inner = (string)preg_replace(
                    '#<a\s+href="[^"]*"\s+data-mnc-lightbox="1"\s+class="mnc-bb-img-link"[^>]*>(<img\b[^>]*>)</a>#i',
                    '$1',
                    $m[2]
                );
                $isExt = preg_match('#^https?://#i', $safe) === 1;
                $attrs = $isExt ? ' target="_blank" rel="noopener noreferrer"' : '';
                return '<a href="' . Security::escape($safe) . '"' . $attrs . '>' . $inner . '</a>';
            },
            $text
        );

        $text = (string)preg_replace_callback(
            '/\[url\](.*?)\[\/url\]/is',
            static function (array $m): string {
                $rawUrl = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
                $safe = Security::sanitizeUrl($rawUrl, true);
                if ($safe === '') {
                    return $m[1];
                }
                $isExt = preg_match('#^https?://#i', $safe) === 1;
                $attrs = $isExt ? ' target="_blank" rel="noopener noreferrer"' : '';
                $esc = Security::escape($safe);
                return '<a href="' . $esc . '"' . $attrs . '>' . $esc . '</a>';
            },
            $text
        );

        // 9b. Smilies (nur in Textabschnitten, niemals innerhalb von HTML-Tags oder Attributen)
        if ($allowSmilies) {
            $text = self::replaceSmiliesSafe($text);
        }

        // 9c. Optionaler automatischer Textumbruch für überlange Wörter ohne Leerzeichen
        if (self::$wordWrap > 0) {
            $text = self::applyWordWrapSafe($text, self::$wordWrap);
        }

        // 10. Zeilenumbrüche -> <br> (außer direkt um Block-Elemente)
        $text = nl2br($text);
        $text = (string)preg_replace('#(<br\s*/?>\s*){3,}#i', "<br><br>", $text);

        // 11. Code-Blöcke zurücksetzen
        if ($codeBlocks !== []) {
            $text = strtr($text, $codeBlocks);
        }

        return $text;
    }

    /**
     * Entfernt BBCode-Tags für Klartext-Auszüge (RSS, Meta-Beschreibung, Teaser).
     */
    public static function toPlainText(string $source, int $maxLength = 240): string
    {
        $clean = (string)preg_replace('/\[(?:img|imgc|imgl|imgr|imglight|lightbox|youtube)(?:=[^\]]*)?\].*?\[\/(?:img|imgc|imgl|imgr|imglight|lightbox|youtube)\]/is', '', $source);
        if (self::$customTags !== []) {
            $tagAlternation = implode('|', array_map(static fn(string $t): string => preg_quote($t, '/'), array_keys(self::$customTags)));
            $clean = (string)preg_replace('/\[(?:' . $tagAlternation . ')(?:=[^\]]*)?\].*?\[\/(?:' . $tagAlternation . ')\]/is', '', $clean);
        }
        $stripped = (string)preg_replace('/\[\/?[a-z0-9\*]+(?:=[^\]]*)?\]/i', '', $clean);
        $stripped = (string)preg_replace('#(?:https?://\S+|\b(?:uploads|content|images)/\S+\.(?:jpg|jpeg|png|gif|webp|svg))#i', '', $stripped);
        $stripped = trim((string)preg_replace('/\s+/', ' ', $stripped));
        if ($maxLength > 0 && mb_strlen($stripped) > $maxLength) {
            return rtrim(mb_substr($stripped, 0, $maxLength - 1)) . '…';
        }
        return $stripped;
    }

    private static function replaceSmiliesSafe(string $html): string
    {
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return $html;
        }
        $smilies = self::activeSmilies();
        if ($smilies === []) {
            return $html;
        }
        // Längere Codes zuerst (z. B. :cry1: vor :cry:), Doppelpunkt-Codes getrennt von kurzen Satzzeichen-Smilies
        uksort($smilies, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
        $colonMap = [];
        $shortMap = [];
        foreach ($smilies as $code => $replacement) {
            if (strlen($code) >= 3 && str_starts_with($code, ':') && str_ends_with($code, ':')) {
                $colonMap[$code] = $replacement;
            } else {
                $shortMap[$code] = $replacement;
            }
        }

        foreach ($parts as $idx => $part) {
            if ($part === '' || $part[0] === '<') {
                continue;
            }
            if ($shortMap !== []) {
                foreach ($shortMap as $code => $replacement) {
                    $escapedCode = preg_quote($code, '/');
                    $part = (string)preg_replace('/(?<=^|\s)' . $escapedCode . '(?=$|\s|[.,!?])/', $replacement, $part);
                }
            }
            if ($colonMap !== [] && str_contains($part, ':')) {
                $part = strtr($part, $colonMap);
            }
            $parts[$idx] = $part;
        }
        return implode('', $parts);
    }

    private static function applyWordWrapSafe(string $html, int $maxLen): string
    {
        if ($maxLen <= 0) {
            return $html;
        }
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return $html;
        }
        $inLink = 0;
        foreach ($parts as $idx => $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<') {
                if (preg_match('/^<a\b/i', $part) === 1) {
                    $inLink++;
                } elseif (preg_match('/^<\/a>/i', $part) === 1) {
                    $inLink = max(0, $inLink - 1);
                }
                continue;
            }
            if ($inLink > 0) {
                continue;
            }
            $parts[$idx] = (string)preg_replace_callback(
                '/[^\s&]{' . ($maxLen + 1) . ',}/u',
                static function (array $m) use ($maxLen): string {
                    $word = $m[0];
                    if (str_starts_with($word, '%%MNC_CODE_')) {
                        return $word;
                    }
                    $chunks = [];
                    $len = mb_strlen($word, 'UTF-8');
                    for ($i = 0; $i < $len; $i += $maxLen) {
                        $chunks[] = mb_substr($word, $i, $maxLen, 'UTF-8');
                    }
                    return implode('<wbr>', $chunks);
                },
                $part
            );
        }
        return implode('', $parts);
    }
}
