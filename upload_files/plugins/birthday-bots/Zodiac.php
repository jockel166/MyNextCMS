<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\BirthdayBots;

use MyNextCMS\Core\Security;

/**
 * 100 % Clean-Room Sternzeichen-Logik & eigene Vektor-SVG-Icons (0 Fremdgrafiken, 0 CDNs).
 */
final class Zodiac
{
    /**
     * @var array<string, array{name: string, range: string, symbol: string, color: string, bg: string, element: string, start: array{0:int,1:int}, end: array{0:int,1:int}}>
     */
    public const array SIGNS = [
        'widder' => [
            'name' => 'Widder', 'range' => '21.3. - 20.4.', 'symbol' => '♈',
            'color' => '#dc2626', 'bg' => '#fef2f2', 'element' => 'Feuer',
            'start' => [3, 21], 'end' => [4, 20],
        ],
        'stier' => [
            'name' => 'Stier', 'range' => '21.4. - 20.5.', 'symbol' => '♉',
            'color' => '#15803d', 'bg' => '#f0fdf4', 'element' => 'Erde',
            'start' => [4, 21], 'end' => [5, 20],
        ],
        'zwillinge' => [
            'name' => 'Zwillinge', 'range' => '21.5. - 21.6.', 'symbol' => '♊',
            'color' => '#ca8a04', 'bg' => '#fefce8', 'element' => 'Luft',
            'start' => [5, 21], 'end' => [6, 21],
        ],
        'krebs' => [
            'name' => 'Krebs', 'range' => '22.6. - 22.7.', 'symbol' => '♋',
            'color' => '#0284c7', 'bg' => '#f0f9ff', 'element' => 'Wasser',
            'start' => [6, 22], 'end' => [7, 22],
        ],
        'loewe' => [
            'name' => 'Löwe', 'range' => '23.7. - 23.8.', 'symbol' => '♌',
            'color' => '#ea580c', 'bg' => '#fff7ed', 'element' => 'Feuer',
            'start' => [7, 23], 'end' => [8, 23],
        ],
        'jungfrau' => [
            'name' => 'Jungfrau', 'range' => '24.8. - 23.9.', 'symbol' => '♍',
            'color' => '#166534', 'bg' => '#ecfdf5', 'element' => 'Erde',
            'start' => [8, 24], 'end' => [9, 23],
        ],
        'waage' => [
            'name' => 'Waage', 'range' => '24.9. - 23.10.', 'symbol' => '♎',
            'color' => '#db2777', 'bg' => '#fdf2f8', 'element' => 'Luft',
            'start' => [9, 24], 'end' => [10, 23],
        ],
        'skorpion' => [
            'name' => 'Skorpion', 'range' => '24.10. - 22.11.', 'symbol' => '♏',
            'color' => '#7c3aed', 'bg' => '#f5f3ff', 'element' => 'Wasser',
            'start' => [10, 24], 'end' => [11, 22],
        ],
        'schuetze' => [
            'name' => 'Schütze', 'range' => '23.11. - 21.12.', 'symbol' => '♐',
            'color' => '#b91c1c', 'bg' => '#fef2f2', 'element' => 'Feuer',
            'start' => [11, 23], 'end' => [12, 21],
        ],
        'steinbock' => [
            'name' => 'Steinbock', 'range' => '22.12. - 20.1.', 'symbol' => '♑',
            'color' => '#334155', 'bg' => '#f1f5f9', 'element' => 'Erde',
            'start' => [12, 22], 'end' => [1, 20],
        ],
        'wassermann' => [
            'name' => 'Wassermann', 'range' => '21.1. - 19.2.', 'symbol' => '♒',
            'color' => '#0891b2', 'bg' => '#ecfeff', 'element' => 'Luft',
            'start' => [1, 21], 'end' => [2, 19],
        ],
        'fische' => [
            'name' => 'Fische', 'range' => '20.2. - 20.3.', 'symbol' => '♓',
            'color' => '#2563eb', 'bg' => '#eff6ff', 'element' => 'Wasser',
            'start' => [2, 20], 'end' => [3, 20],
        ],
    ];

    /**
     * Ermittelt das Sternzeichen anhand von Tag & Monat (1..31, 1..12).
     *
     * @return array{slug: string, name: string, range: string, symbol: string, color: string, bg: string, element: string}
     */
    public static function forDate(int $month, int $day): array
    {
        $md = $month * 100 + $day;
        foreach (self::SIGNS as $slug => $meta) {
            $s = $meta['start'][0] * 100 + $meta['start'][1];
            $e = $meta['end'][0] * 100 + $meta['end'][1];
            if ($s <= $e) {
                if ($md >= $s && $md <= $e) {
                    return ['slug' => $slug] + $meta;
                }
            } else {
                // Jahreswechsel (Steinbock: 22.12. - 20.1.)
                if ($md >= $s || $md <= $e) {
                    return ['slug' => $slug] + $meta;
                }
            }
        }
        return ['slug' => 'steinbock'] + self::SIGNS['steinbock'];
    }

    /**
     * Gibt ein scharfes, lokales Clean-Room-SVG-Icon für das jeweilige Sternzeichen zurück.
     */
    public static function iconSvg(string $slug, int $size = 20): string
    {
        $meta = self::SIGNS[$slug] ?? self::SIGNS['steinbock'];
        $e = static fn(mixed $v): string => Security::escape($v);
        $sz = max(14, min(64, $size));
        $glyph = match ($slug) {
            'widder' => '<path d="M5 10c0-3 2-5 4.2-5C11.1 5 12 6.8 12 9.2V19M19 10c0-3-2-5-4.2-5C12.9 5 12 6.8 12 9.2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'stier' => '<path d="M6 5c0 2.5 2.5 4 6 4s6-1.5 6-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="12" cy="14" r="4.5" fill="none" stroke="currentColor" stroke-width="2"/>',
            'zwillinge' => '<path d="M6 5c3.5 1.4 8.5 1.4 12 0M6 19c3.5-1.4 8.5-1.4 12 0M9.2 6.2v11.6M14.8 6.2v11.6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'krebs' => '<circle cx="8" cy="9" r="2.6" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M8 6.4c4.5 0 8 1.4 10 4.6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><circle cx="16" cy="15" r="2.6" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M16 17.6c-4.5 0-8-1.4-10-4.6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>',
            'loewe' => '<circle cx="8.2" cy="14.2" r="2.8" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M10.4 12.4c-.3-3.6 1.5-6.6 4.4-6.6 2.2 0 3.7 1.7 3.7 4 0 3-2.5 5.4-2.5 7.4 0 1.2.9 1.9 2 1.9" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>',
            'jungfrau' => '<path d="M5 6v10M5 9.2c1.2-2.2 3.5-2.2 3.5 0V16M8.5 9.2c1.2-2.2 3.5-2.2 3.5 0V16M12 9.2c1.4-2.2 4.2-2 4.2.5 0 3.2-2.8 6.5-5.2 8.5M14.2 13.5c2 1 3.6 2.6 4.3 4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
            'waage' => '<path d="M4.5 17.5h15M4.5 14h4.2a3.8 3.8 0 1 1 6.6 0h4.2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            'skorpion' => '<path d="M4.5 6.5v9.5M4.5 9.5c1.2-2.2 3.5-2.2 3.5 0V16M8 9.5c1.2-2.2 3.5-2.2 3.5 0V15c0 2 1.4 3 3.2 3h3.6M16.2 15.6l2.6 2.4-2.6 2.2" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"/>',
            'schuetze' => '<path d="M6 18L18 6M12 6h6v6M7.5 11.5l5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'steinbock' => '<path d="M5 6l4.2 10.5L13 8.2c.8-1.8 3.4-1.6 3.8.4.5 2.4-1.4 4.3-1.4 6.2 0 1.7 1.2 3 2.8 3 1.4 0 2.3-1 2.3-2.3 0-1.5-1.4-2.4-3-2-1.8.5-3.4 2.8-5.5 4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
            'wassermann' => '<path d="M4.5 10l2.5-2.5L9.5 10 12 7.5 14.5 10 17 7.5l2.5 2.5M4.5 15.5L7 13l2.5 2.5L12 13l2.5 2.5L17 13l2.5 2.5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
            default => '<path d="M6.5 5.5c2.6 2.8 2.6 10.2 0 13M17.5 5.5c-2.6 2.8-2.6 10.2 0 13M5 12h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
        };

        return '<span class="mnc-zod-badge" title="' . $e($meta['name'] . ' (' . $meta['range'] . ') · Element: ' . $meta['element']) . '" '
            . 'style="display:inline-flex;align-items:center;justify-content:center;width:' . $sz . 'px;height:' . $sz . 'px;border-radius:50%;'
            . 'background:' . $e($meta['bg']) . ';color:' . $e($meta['color']) . ';border:1px solid ' . $e($meta['color']) . '44;vertical-align:middle;flex-shrink:0;">'
            . '<svg viewBox="0 0 24 24" width="' . (int)round($sz * 0.76) . '" height="' . (int)round($sz * 0.76) . '" aria-hidden="true">' . $glyph . '</svg>'
            . '</span>';
    }

    /** @return list<string> */
    public static function monthNames(): array
    {
        return [
            1 => 'Januar', 2 => 'Februar', 3 => 'März', 4 => 'April',
            5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'August',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Dezember',
        ];
    }
}
