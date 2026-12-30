<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Models\User;

/**
 * Zentraler Clean-Room SVG-Länderflaggen-Service für das Grundpaket & alle AddOns
 * (Mitgliederliste, Profil, Forum, Memberliste, Warplaner, Turniere, Gameserver, Usermap).
 * 0 externe Bilddateien, 100 % Vektor-SVGs (4:3) mit feinem 3D-Glanz-Finish.
 */
final class Flags
{
    /** @var array<string, string> */
    private const array LABELS = [
        'DE'  => 'Deutschland',
        'AT'  => 'Österreich',
        'CH'  => 'Schweiz',
        'LU'  => 'Luxemburg',
        'LI'  => 'Liechtenstein',
        'BE'  => 'Belgien',
        'NL'  => 'Niederlande',
        'FR'  => 'Frankreich',
        'IT'  => 'Italien',
        'PL'  => 'Polen',
        'CZ'  => 'Tschechien',
        'DK'  => 'Dänemark',
        'SE'  => 'Schweden',
        'NO'  => 'Norwegen',
        'FI'  => 'Finnland',
        'ES'  => 'Spanien',
        'PT'  => 'Portugal',
        'GB'  => 'Vereinigtes Königreich',
        'IE'  => 'Irland',
        'US'  => 'USA',
        'CA'  => 'Kanada',
        'HU'  => 'Ungarn',
        'SK'  => 'Slowakei',
        'SI'  => 'Slowenien',
        'HR'  => 'Kroatien',
        'GR'  => 'Griechenland',
        'RO'  => 'Rumänien',
        'BG'  => 'Bulgarien',
        'UA'  => 'Ukraine',
        'RU'  => 'Russland',
        'TR'  => 'Türkei',
        'JP'  => 'Japan',
        'KR'  => 'Südkorea',
        'AU'  => 'Australien',
        'BR'  => 'Brasilien',
        'EU'  => 'Europa',
        'INT' => 'International',
        // 16 deutsche Bundesländer
        'DE-BW' => 'Baden-Württemberg',
        'DE-BY' => 'Bayern',
        'DE-BE' => 'Berlin',
        'DE-BB' => 'Brandenburg',
        'DE-HB' => 'Bremen',
        'DE-HH' => 'Hamburg',
        'DE-HE' => 'Hessen',
        'DE-MV' => 'Mecklenburg-Vorpommern',
        'DE-NI' => 'Niedersachsen',
        'DE-NW' => 'Nordrhein-Westfalen',
        'DE-RP' => 'Rheinland-Pfalz',
        'DE-SL' => 'Saarland',
        'DE-SN' => 'Sachsen',
        'DE-ST' => 'Sachsen-Anhalt',
        'DE-SH' => 'Schleswig-Holstein',
        'DE-TH' => 'Thüringen',
        // 9 österreichische Bundesländer
        'AT-1' => 'Burgenland',
        'AT-2' => 'Kärnten',
        'AT-3' => 'Niederösterreich',
        'AT-4' => 'Oberösterreich',
        'AT-5' => 'Salzburg',
        'AT-6' => 'Steiermark',
        'AT-7' => 'Tirol',
        'AT-8' => 'Vorarlberg',
        'AT-9' => 'Wien',
    ];

    /** @var array<string, string> Mapping 3-stelliger ISO-/Alt-Codes & deutscher Namen -> 2-stelliger Code */
    private const array ALIASES = [
        'DEU' => 'DE', 'GER' => 'DE', 'DEUTSCHLAND' => 'DE', 'GERMANY' => 'DE',
        'AUT' => 'AT', 'OESTERREICH' => 'AT', 'ÖSTERREICH' => 'AT', 'AUSTRIA' => 'AT',
        'CHE' => 'CH', 'SUI' => 'CH', 'SCHWEIZ' => 'CH', 'SWITZERLAND' => 'CH',
        'LUX' => 'LU', 'LUXEMBURG' => 'LU', 'LUXEMBOURG' => 'LU',
        'LIE' => 'LI', 'LIECHTENSTEIN' => 'LI',
        'BEL' => 'BE', 'BELGIEN' => 'BE', 'BELGIUM' => 'BE',
        'NLD' => 'NL', 'HOL' => 'NL', 'NIEDERLANDE' => 'NL', 'HOLLAND' => 'NL', 'NETHERLANDS' => 'NL',
        'FRA' => 'FR', 'FRANKREICH' => 'FR', 'FRANCE' => 'FR',
        'ITA' => 'IT', 'ITALIEN' => 'IT', 'ITALY' => 'IT',
        'POL' => 'PL', 'POLEN' => 'PL', 'POLAND' => 'PL',
        'CZE' => 'CZ', 'TSCHECHIEN' => 'CZ', 'CZECHIA' => 'CZ',
        'DNK' => 'DK', 'DAENEMARK' => 'DK', 'DÄNEMARK' => 'DK', 'DENMARK' => 'DK',
        'SWE' => 'SE', 'SCHWEDEN' => 'SE', 'SWEDEN' => 'SE',
        'NOR' => 'NO', 'NORWEGEN' => 'NO', 'NORWAY' => 'NO',
        'FIN' => 'FI', 'FINNLAND' => 'FI', 'FINLAND' => 'FI',
        'ESP' => 'ES', 'SPANIEN' => 'ES', 'SPAIN' => 'ES',
        'PRT' => 'PT', 'PORTUGAL' => 'PT',
        'GBR' => 'GB', 'UK' => 'GB', 'ENG' => 'GB', 'GROSSBRITANNIEN' => 'GB', 'VEREINIGTES KÖNIGREICH' => 'GB',
        'IRL' => 'IE', 'IRLAND' => 'IE', 'IRELAND' => 'IE',
        'USA' => 'US', 'VEREINIGTE STAATEN' => 'US', 'UNITED STATES' => 'US',
        'CAN' => 'CA', 'KANADA' => 'CA', 'CANADA' => 'CA',
        'HUN' => 'HU', 'UNGARN' => 'HU', 'HUNGARY' => 'HU',
        'SVK' => 'SK', 'SLOWAKEI' => 'SK', 'SLOVAKIA' => 'SK',
        'SVN' => 'SI', 'SLOWENIEN' => 'SI', 'SLOVENIA' => 'SI',
        'HRV' => 'HR', 'KROATIEN' => 'HR', 'CROATIA' => 'HR',
        'GRC' => 'GR', 'GRIECHENLAND' => 'GR', 'GREECE' => 'GR',
        'ROU' => 'RO', 'RUMAENIEN' => 'RO', 'RUMÄNIEN' => 'RO', 'ROMANIA' => 'RO',
        'BGR' => 'BG', 'BULGARIEN' => 'BG', 'BULGARIA' => 'BG',
        'UKR' => 'UA', 'UKRAINE' => 'UA',
        'RUS' => 'RU', 'RUSSLAND' => 'RU', 'RUSSIA' => 'RU',
        'TUR' => 'TR', 'TUERKEI' => 'TR', 'TÜRKEI' => 'TR', 'TURKEY' => 'TR',
        'JPN' => 'JP', 'JAPAN' => 'JP',
        'KOR' => 'KR', 'SUEDKOREA' => 'KR', 'SÜDKOREA' => 'KR',
        'AUS' => 'AU', 'AUSTRALIEN' => 'AU', 'AUSTRALIA' => 'AU',
        'BRA' => 'BR', 'BRASILIEN' => 'BR', 'BRAZIL' => 'BR',
        'EUR' => 'EU', 'EUROPA' => 'EU', 'EUROPE' => 'EU',
        'WORLD' => 'INT', 'SONSTIGES LAND' => 'INT', 'INTERNATIONAL' => 'INT',
        // 16 deutsche Bundesländer (Namen & Kürzel -> eigene Bundesland-Flagge!)
        'BW' => 'DE-BW', 'BADEN-WÜRTTEMBERG' => 'DE-BW', 'BADEN-WUERTTEMBERG' => 'DE-BW',
        'BY' => 'DE-BY', 'BAYERN' => 'DE-BY', 'BAVARIA' => 'DE-BY',
        'BL' => 'DE-BE', 'BERLIN' => 'DE-BE',
        'BB' => 'DE-BB', 'BRANDENBURG' => 'DE-BB',
        'HB' => 'DE-HB', 'BREMEN' => 'DE-HB',
        'HH' => 'DE-HH', 'HAMBURG' => 'DE-HH',
        'HE' => 'DE-HE', 'HESSEN' => 'DE-HE', 'HESSE' => 'DE-HE',
        'MV' => 'DE-MV', 'MECKLENBURG-VORPOMMERN' => 'DE-MV',
        'NI' => 'DE-NI', 'NDS' => 'DE-NI', 'NIEDERSACHSEN' => 'DE-NI',
        'NW' => 'DE-NW', 'NRW' => 'DE-NW', 'NORDRHEIN-WESTFALEN' => 'DE-NW',
        'RP' => 'DE-RP', 'RLP' => 'DE-RP', 'RHEINLAND-PFALZ' => 'DE-RP',
        'SL' => 'DE-SL', 'SAARLAND' => 'DE-SL',
        'SN' => 'DE-SN', 'SACHSEN' => 'DE-SN',
        'ST' => 'DE-ST', 'SACHSEN-ANHALT' => 'DE-ST',
        'SH' => 'DE-SH', 'SCHLESWIG-HOLSTEIN' => 'DE-SH',
        'TH' => 'DE-TH', 'THÜRINGEN' => 'DE-TH', 'THUERINGEN' => 'DE-TH',
        // 9 österreichische Bundesländer
        'BURGENLAND' => 'AT-1',
        'KÄRNTEN' => 'AT-2', 'KAERNTEN' => 'AT-2',
        'NIEDERÖSTERREICH' => 'AT-3', 'NIEDEROESTERREICH' => 'AT-3',
        'OBERÖSTERREICH' => 'AT-4', 'OBEROESTERREICH' => 'AT-4',
        'SALZBURG' => 'AT-5',
        'STEIERMARK' => 'AT-6',
        'TIROL' => 'AT-7',
        'VORARLBERG' => 'AT-8',
        'WIEN' => 'AT-9',
    ];

    /** @var array<string, string>|null */
    private static ?array $regionToCountry = null;

    /**
     * Löst einen Länder-/Regions-Wert sicher auf einen unterstützten Flaggen-Code auf (oder '').
     */
    public static function resolveCode(string $countryCode, string $region = ''): string
    {
        $candidates = [];
        $rTrim = trim($region);
        $cTrim = trim($countryCode);

        // 1. Spezifische Region / Bundesland zuerst prüfen (z. B. "Schleswig-Holstein" -> DE-SH statt nur DE)
        if ($rTrim !== '') {
            $rClean = (str_contains($rTrim, '/') || str_contains($rTrim, '.')) ? pathinfo($rTrim, PATHINFO_FILENAME) : $rTrim;
            $rUp = mb_strtoupper(trim($rClean), 'UTF-8');
            if ($rUp === 'BE' && strtoupper($cTrim) === 'DE') {
                return 'DE-BE';
            }
            if (isset(self::LABELS[$rUp])) {
                return $rUp;
            }
            if (isset(self::ALIASES[$rUp])) {
                return self::ALIASES[$rUp];
            }
            $regMap = self::regionMap();
            $rLow = mb_strtolower($rTrim, 'UTF-8');
            if (isset($regMap[$rLow])) {
                return $regMap[$rLow];
            }
            $candidates[] = $rTrim;
        }
        if ($cTrim !== '') {
            $candidates[] = $cTrim;
        }

        foreach ($candidates as $cand) {
            // Dateipfade/Endungen wie "DEU.png" oder "SH.png" bereinigen
            if (str_contains($cand, '/') || str_contains($cand, '.')) {
                $cand = pathinfo($cand, PATHINFO_FILENAME);
            }
            $up = mb_strtoupper(trim($cand), 'UTF-8');
            if ($up === '' || $up === 'NONE' || $up === 'N/A' || $up === '-') {
                continue;
            }
            if (isset(self::LABELS[$up])) {
                return $up;
            }
            if (isset(self::ALIASES[$up])) {
                return self::ALIASES[$up];
            }
            $regMap = self::regionMap();
            $low = mb_strtolower($cand, 'UTF-8');
            if (isset($regMap[$low])) {
                return $regMap[$low];
            }
        }

        return ($cTrim !== '' || $rTrim !== '') ? 'INT' : '';
    }

    public static function label(string $code): string
    {
        $up = strtoupper(trim($code));
        return self::LABELS[$up] ?? 'International';
    }

    /** @return array<string, string> */
    public static function supportedCodes(): array
    {
        return self::LABELS;
    }

    /**
     * Rendert die passende Flagge für ein Benutzer-Array (country_code + region).
     *
     * @param array<string, mixed> $user
     */
    public static function forUser(array $user, int $width = 20): string
    {
        $region = trim((string)($user['region'] ?? $user['user_region'] ?? ''));
        $country = trim((string)($user['country_code'] ?? $user['user_country'] ?? ''));
        $code = self::resolveCode($country, $region);
        if ($code === '') {
            return '';
        }
        $flagName = self::label($code);
        if (str_starts_with($code, 'DE-')) {
            $title = $flagName . ' (Deutschland)';
        } elseif (str_starts_with($code, 'AT-')) {
            $title = $flagName . ' (Österreich)';
        } elseif ($region !== '' && mb_strtolower($region, 'UTF-8') !== mb_strtolower($flagName, 'UTF-8')) {
            $title = $region . ' (' . $flagName . ')';
        } else {
            $title = $flagName;
        }
        return self::svg($code, $width, $title);
    }

    /**
     * Rendert eine gestochen scharfe 4:3 Clean-Room-SVG-Länderflagge mit dezentem Rahmen & Glanz.
     */
    public static function svg(string $codeOrRegion, int $width = 20, string $title = ''): string
    {
        $code = self::resolveCode($codeOrRegion);
        if ($code === '') {
            return '';
        }
        $w = max(12, min(64, $width));
        $h = (int)round($w * 0.72);
        $lbl = $title !== '' ? $title : self::label($code);
        $escLbl = htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8');

        static $seq = 0;
        $seq++;
        $clipId = 'mncFlC' . $seq;
        $glId = 'mncFlG' . $seq;
        $body = self::flagPaths($code);

        return '<svg class="mnc-flag" xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '"'
            . ' viewBox="0 0 24 18" role="img" aria-label="' . $escLbl . '">'
            . '<title>' . $escLbl . '</title>'
            . '<defs>'
            . '<clipPath id="' . $clipId . '"><rect x="0.5" y="0.5" width="23" height="17" rx="2.2"/></clipPath>'
            . '<linearGradient id="' . $glId . '" x1="0%" y1="0%" x2="0%" y2="100%">'
            . '<stop offset="0%" stop-color="#ffffff" stop-opacity="0.28"/>'
            . '<stop offset="48%" stop-color="#ffffff" stop-opacity="0.04"/>'
            . '<stop offset="100%" stop-color="#000000" stop-opacity="0.12"/>'
            . '</linearGradient>'
            . '</defs>'
            . '<g clip-path="url(#' . $clipId . ')">' . $body
            . '<rect x="0.5" y="0.5" width="23" height="17" fill="url(#' . $glId . ')"/>'
            . '</g>'
            . '<rect x="0.5" y="0.5" width="23" height="17" rx="2.2" fill="none" stroke="rgba(15,23,42,0.28)" stroke-width="0.9"/>'
            . '</svg>';
    }

    /** @return array<string, string> */
    private static function regionMap(): array
    {
        if (self::$regionToCountry !== null) {
            return self::$regionToCountry;
        }
        $map = [];
        foreach (User::REGIONS as $country => $list) {
            foreach ($list as $reg) {
                $map[mb_strtolower($reg, 'UTF-8')] = $country;
            }
        }
        self::$regionToCountry = $map;
        return $map;
    }

    private static function flagPaths(string $code): string
    {
        return match ($code) {
            // Waagerechte Trikoloren / Bikoloren
            'DE' => '<rect width="24" height="6" fill="#18181b"/><rect y="6" width="24" height="6" fill="#dc2626"/><rect y="12" width="24" height="6" fill="#facc15"/>',
            'AT' => '<rect width="24" height="6" fill="#dc2626"/><rect y="6" width="24" height="6" fill="#ffffff"/><rect y="12" width="24" height="6" fill="#dc2626"/>',
            'NL' => '<rect width="24" height="6" fill="#b91c1c"/><rect y="6" width="24" height="6" fill="#ffffff"/><rect y="12" width="24" height="6" fill="#1d4ed8"/>',
            'LU' => '<rect width="24" height="6" fill="#dc2626"/><rect y="6" width="24" height="6" fill="#ffffff"/><rect y="12" width="24" height="6" fill="#38bdf8"/>',
            'LI' => '<rect width="24" height="9" fill="#1d4ed8"/><rect y="9" width="24" height="9" fill="#dc2626"/><path d="M4.5 6.3h4v1h-4zM5.2 4.6l1.3 1.2 1.3-1.2.4 1.7h-3.4z" fill="#facc15"/>',
            'PL' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#dc2626"/>',
            'UA' => '<rect width="24" height="9" fill="#2563eb"/><rect y="9" width="24" height="9" fill="#facc15"/>',
            'RU' => '<rect width="24" height="6" fill="#ffffff"/><rect y="6" width="24" height="6" fill="#1d4ed8"/><rect y="12" width="24" height="6" fill="#dc2626"/>',
            'HU' => '<rect width="24" height="6" fill="#dc2626"/><rect y="6" width="24" height="6" fill="#ffffff"/><rect y="12" width="24" height="6" fill="#15803d"/>',
            'BG' => '<rect width="24" height="6" fill="#ffffff"/><rect y="6" width="24" height="6" fill="#15803d"/><rect y="12" width="24" height="6" fill="#dc2626"/>',
            'ES' => '<rect width="24" height="4.5" fill="#dc2626"/><rect y="4.5" width="24" height="9" fill="#facc15"/><rect y="13.5" width="24" height="4.5" fill="#dc2626"/><rect x="5" y="6.8" width="3.2" height="4.2" rx="0.6" fill="#b91c1c"/>',
            'HR' => '<rect width="24" height="6" fill="#dc2626"/><rect y="6" width="24" height="6" fill="#ffffff"/><rect y="12" width="24" height="6" fill="#1d4ed8"/><rect x="9.6" y="6.2" width="4.8" height="5.6" rx="0.8" fill="#dc2626" stroke="#ffffff" stroke-width="0.6"/>',
            'SK' => '<rect width="24" height="6" fill="#ffffff"/><rect y="6" width="24" height="6" fill="#1d4ed8"/><rect y="12" width="24" height="6" fill="#dc2626"/><rect x="5" y="5.5" width="4.4" height="5.6" rx="1" fill="#dc2626" stroke="#ffffff" stroke-width="0.6"/>',
            'SI' => '<rect width="24" height="6" fill="#ffffff"/><rect y="6" width="24" height="6" fill="#1d4ed8"/><rect y="12" width="24" height="6" fill="#dc2626"/><rect x="4.6" y="4.4" width="3.8" height="4.2" rx="0.8" fill="#1d4ed8" stroke="#ffffff" stroke-width="0.6"/>',
            'CZ' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#dc2626"/><polygon points="0,0 11.5,9 0,18" fill="#1d4ed8"/>',

            // Senkrechte Trikoloren
            'BE' => '<rect width="8" height="18" fill="#18181b"/><rect x="8" width="8" height="18" fill="#facc15"/><rect x="16" width="8" height="18" fill="#dc2626"/>',
            'FR' => '<rect width="8" height="18" fill="#1d4ed8"/><rect x="8" width="8" height="18" fill="#ffffff"/><rect x="16" width="8" height="18" fill="#dc2626"/>',
            'IT' => '<rect width="8" height="18" fill="#15803d"/><rect x="8" width="8" height="18" fill="#ffffff"/><rect x="16" width="8" height="18" fill="#dc2626"/>',
            'IE' => '<rect width="8" height="18" fill="#15803d"/><rect x="8" width="8" height="18" fill="#ffffff"/><rect x="16" width="8" height="18" fill="#f97316"/>',
            'RO' => '<rect width="8" height="18" fill="#1d4ed8"/><rect x="8" width="8" height="18" fill="#facc15"/><rect x="16" width="8" height="18" fill="#dc2626"/>',
            'PT' => '<rect width="9.5" height="18" fill="#15803d"/><rect x="9.5" width="14.5" height="18" fill="#dc2626"/><circle cx="9.5" cy="9" r="3" fill="#facc15" stroke="#b91c1c" stroke-width="0.9"/>',
            'CA' => '<rect width="6" height="18" fill="#dc2626"/><rect x="6" width="12" height="18" fill="#ffffff"/><rect x="18" width="6" height="18" fill="#dc2626"/><path d="M12 4.5l1.1 2.8 2.1-.6-.8 2 1.8.8-1.9 1.3.4 1.6-2.1-.4v2.1h-1.2V12l-2.1.4.4-1.6-1.9-1.3 1.8-.8-.8-2 2.1.6z" fill="#dc2626"/>',

            // Kreuze & Skandinavien
            'CH' => '<rect width="24" height="18" fill="#dc2626"/><rect x="10" y="4" width="4" height="10" fill="#ffffff"/><rect x="7" y="7" width="10" height="4" fill="#ffffff"/>',
            'DK' => '<rect width="24" height="18" fill="#dc2626"/><rect x="7" width="3" height="18" fill="#ffffff"/><rect y="7.5" width="24" height="3" fill="#ffffff"/>',
            'SE' => '<rect width="24" height="18" fill="#1d4ed8"/><rect x="7" width="3.2" height="18" fill="#facc15"/><rect y="7.4" width="24" height="3.2" fill="#facc15"/>',
            'NO' => '<rect width="24" height="18" fill="#dc2626"/><rect x="6.4" width="4.4" height="18" fill="#ffffff"/><rect y="6.8" width="24" height="4.4" fill="#ffffff"/><rect x="7.5" width="2.2" height="18" fill="#1d4ed8"/><rect y="7.9" width="24" height="2.2" fill="#1d4ed8"/>',
            'FI' => '<rect width="24" height="18" fill="#ffffff"/><rect x="7" width="3.6" height="18" fill="#1d4ed8"/><rect y="7.2" width="24" height="3.6" fill="#1d4ed8"/>',
            'GB' => '<rect width="24" height="18" fill="#1e3a8a"/><path d="M0 0l24 18M24 0L0 18" stroke="#ffffff" stroke-width="3.4"/><path d="M0 0l24 18M24 0L0 18" stroke="#dc2626" stroke-width="1.4"/><rect x="9.8" width="4.4" height="18" fill="#ffffff"/><rect y="6.8" width="24" height="4.4" fill="#ffffff"/><rect x="10.7" width="2.6" height="18" fill="#dc2626"/><rect y="7.7" width="24" height="2.6" fill="#dc2626"/>',
            'GR' => '<rect width="24" height="18" fill="#ffffff"/><rect y="0" width="24" height="2" fill="#1d4ed8"/><rect y="4" width="24" height="2" fill="#1d4ed8"/><rect y="8" width="24" height="2" fill="#1d4ed8"/><rect y="12" width="24" height="2" fill="#1d4ed8"/><rect y="16" width="24" height="2" fill="#1d4ed8"/><rect width="10" height="10" fill="#1d4ed8"/><rect x="4" width="2" height="10" fill="#ffffff"/><rect y="4" width="10" height="2" fill="#ffffff"/>',

            // Weitere Länder
            'US' => '<rect width="24" height="18" fill="#ffffff"/><rect y="0" width="24" height="2.2" fill="#dc2626"/><rect y="4.2" width="24" height="2.2" fill="#dc2626"/><rect y="8.4" width="24" height="2.2" fill="#dc2626"/><rect y="12.6" width="24" height="2.2" fill="#dc2626"/><rect y="16" width="24" height="2" fill="#dc2626"/><rect width="10.5" height="9.6" fill="#1e3a8a"/><g fill="#ffffff"><circle cx="2.5" cy="2.4" r="0.7"/><circle cx="5.2" cy="2.4" r="0.7"/><circle cx="7.9" cy="2.4" r="0.7"/><circle cx="3.8" cy="4.8" r="0.7"/><circle cx="6.6" cy="4.8" r="0.7"/><circle cx="2.5" cy="7.2" r="0.7"/><circle cx="5.2" cy="7.2" r="0.7"/><circle cx="7.9" cy="7.2" r="0.7"/></g>',
            'TR' => '<rect width="24" height="18" fill="#dc2626"/><circle cx="10" cy="9" r="4.2" fill="#ffffff"/><circle cx="11.2" cy="9" r="3.4" fill="#dc2626"/><polygon points="15.2,9 17.4,8.2 16,10.1 16,7.9 17.4,9.8" fill="#ffffff"/>',
            'JP' => '<rect width="24" height="18" fill="#ffffff"/><circle cx="12" cy="9" r="4.8" fill="#dc2626"/>',
            'KR' => '<rect width="24" height="18" fill="#ffffff"/><circle cx="12" cy="9" r="4.4" fill="#dc2626"/><path d="M7.6 9a4.4 4.4 0 0 0 8.8 0a2.2 2.2 0 0 1-4.4 0a2.2 2.2 0 0 0-4.4 0z" fill="#1d4ed8"/>',
            'AU' => '<rect width="24" height="18" fill="#1e3a8a"/><rect width="11" height="8.5" fill="#1e3a8a"/><path d="M0 0l11 8.5M11 0L0 8.5" stroke="#ffffff" stroke-width="1.8"/><path d="M0 0l11 8.5M11 0L0 8.5" stroke="#dc2626" stroke-width="0.8"/><rect x="4.4" width="2.2" height="8.5" fill="#ffffff"/><rect y="3.2" width="11" height="2.2" fill="#ffffff"/><rect x="4.9" width="1.2" height="8.5" fill="#dc2626"/><rect y="3.7" width="11" height="1.2" fill="#dc2626"/><g fill="#ffffff"><circle cx="5.5" cy="13.5" r="1.4"/><circle cx="17.5" cy="5" r="0.9"/><circle cx="19.8" cy="8.5" r="0.9"/><circle cx="16.5" cy="10.2" r="0.9"/><circle cx="18.2" cy="13.8" r="1"/></g>',
            'BR' => '<rect width="24" height="18" fill="#15803d"/><polygon points="12,2.4 21.4,9 12,15.6 2.6,9" fill="#facc15"/><circle cx="12" cy="9" r="3.4" fill="#1d4ed8"/><path d="M8.9 8.6c2.2-.8 4.4-.5 6.2.7" stroke="#ffffff" stroke-width="0.9" fill="none"/>',
            'EU' => '<rect width="24" height="18" fill="#1d4ed8"/><g fill="#facc15"><circle cx="12" cy="4" r="0.75"/><circle cx="14.5" cy="4.7" r="0.75"/><circle cx="16.3" cy="6.5" r="0.75"/><circle cx="17" cy="9" r="0.75"/><circle cx="16.3" cy="11.5" r="0.75"/><circle cx="14.5" cy="13.3" r="0.75"/><circle cx="12" cy="14" r="0.75"/><circle cx="9.5" cy="13.3" r="0.75"/><circle cx="7.7" cy="11.5" r="0.75"/><circle cx="7" cy="9" r="0.75"/><circle cx="7.7" cy="6.5" r="0.75"/><circle cx="9.5" cy="4.7" r="0.75"/></g>',

            // 16 deutsche Bundesländer
            'DE-SH' => '<rect width="24" height="6" fill="#1d4ed8"/><rect y="6" width="24" height="6" fill="#ffffff"/><rect y="12" width="24" height="6" fill="#dc2626"/>',
            'DE-BW' => '<rect width="24" height="9" fill="#18181b"/><rect y="9" width="24" height="9" fill="#facc15"/>',
            'DE-BY' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#0284c7"/>',
            'DE-BE' => '<rect width="24" height="3.6" fill="#dc2626"/><rect y="3.6" width="24" height="10.8" fill="#ffffff"/><rect y="14.4" width="24" height="3.6" fill="#dc2626"/><path d="M10.4 13.4c.2-1.8.4-3.4.2-4.6-.4-.4-.7-1-.4-1.7.3-.6.9-.9 1.6-.9.8 0 1.4.5 1.6 1.2.5.4.8 1 .7 1.7-.1.7-.4 1.2-.5 1.9l.4 2.4h-1.2l-.3-1.6-.8.1-.2 1.5h-1.1z" fill="#18181b"/>',
            'DE-BB' => '<rect width="24" height="9" fill="#dc2626"/><rect y="9" width="24" height="9" fill="#ffffff"/>',
            'DE-HB' => '<rect width="24" height="18" fill="#ffffff"/><rect y="0" width="24" height="2.25" fill="#dc2626"/><rect y="4.5" width="24" height="2.25" fill="#dc2626"/><rect y="9" width="24" height="2.25" fill="#dc2626"/><rect y="13.5" width="24" height="2.25" fill="#dc2626"/><rect x="0" y="0" width="2.5" height="2.25" fill="#ffffff"/><rect x="2.5" y="2.25" width="2.5" height="2.25" fill="#dc2626"/><rect x="0" y="4.5" width="2.5" height="2.25" fill="#ffffff"/><rect x="2.5" y="6.75" width="2.5" height="2.25" fill="#dc2626"/><rect x="0" y="9" width="2.5" height="2.25" fill="#ffffff"/><rect x="2.5" y="11.25" width="2.5" height="2.25" fill="#dc2626"/><rect x="0" y="13.5" width="2.5" height="2.25" fill="#ffffff"/><rect x="2.5" y="15.75" width="2.5" height="2.25" fill="#dc2626"/>',
            'DE-HH' => '<rect width="24" height="18" fill="#dc2626"/><path d="M7 14h10V8.8h-1.8V6.2h-1.4v2.6h-.7V4.6h-2.2v4.2h-.7V6.2H8.8v2.6H7V14zm3.8 0v-2.6c0-.7.5-1.2 1.2-1.2s1.2.5 1.2 1.2V14h-2.4z" fill="#ffffff"/>',
            'DE-HE' => '<rect width="24" height="9" fill="#dc2626"/><rect y="9" width="24" height="9" fill="#ffffff"/>',
            'DE-MV' => '<rect width="24" height="4.8" fill="#1d4ed8"/><rect y="4.8" width="24" height="2.8" fill="#ffffff"/><rect y="7.6" width="24" height="2.8" fill="#facc15"/><rect y="10.4" width="24" height="2.8" fill="#ffffff"/><rect y="13.2" width="24" height="4.8" fill="#dc2626"/>',
            'DE-NI' => '<rect width="24" height="6" fill="#18181b"/><rect y="6" width="24" height="6" fill="#dc2626"/><rect y="12" width="24" height="6" fill="#facc15"/><path d="M9.4 5.8h5.2v4.1c0 1.7-1.1 2.9-2.6 3.5-1.5-.6-2.6-1.8-2.6-3.5V5.8z" fill="#dc2626" stroke="#18181b" stroke-width="0.6"/><path d="M10.8 10.6c.4-1.3 1.2-2.2 2.4-2.5-.3.8-.5 1.4-.3 2.3l-1 .4-.4-.7-.7.5z" fill="#ffffff"/>',
            'DE-NW' => '<rect width="24" height="6" fill="#15803d"/><rect y="6" width="24" height="6" fill="#ffffff"/><rect y="12" width="24" height="6" fill="#dc2626"/>',
            'DE-RP' => '<rect width="24" height="6" fill="#18181b"/><rect y="6" width="24" height="6" fill="#dc2626"/><rect y="12" width="24" height="6" fill="#facc15"/><path d="M2 2h5.2v4.6c0 1.4-1.1 2.4-2.6 2.9C3.1 9 2 8 2 6.6V2z" fill="#ffffff" stroke="#18181b" stroke-width="0.5"/><rect x="4.1" y="2" width="1" height="4.8" fill="#dc2626"/><rect x="2" y="4" width="5.2" height="1" fill="#dc2626"/><path d="M2.6 6.8h4v1.8L4.6 9.3 2.6 8.6z" fill="#18181b"/>',
            'DE-SL' => '<rect width="24" height="6" fill="#18181b"/><rect y="6" width="24" height="6" fill="#dc2626"/><rect y="12" width="24" height="6" fill="#facc15"/><path d="M9.4 5.5h5.2v4.4c0 1.6-1.1 2.8-2.6 3.4-1.5-.6-2.6-1.8-2.6-3.4V5.5z" fill="#1d4ed8" stroke="#18181b" stroke-width="0.6"/><rect x="12" y="5.5" width="2.6" height="3.6" fill="#ffffff"/><rect x="9.4" y="9.1" width="2.6" height="3.6" fill="#facc15"/><rect x="12" y="9.1" width="2.6" height="3.6" fill="#18181b"/>',
            'DE-SN' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#15803d"/>',
            'DE-ST' => '<rect width="24" height="9" fill="#facc15"/><rect y="9" width="24" height="9" fill="#18181b"/>',
            'DE-TH' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#dc2626"/>',

            // 9 österreichische Bundesländer
            'AT-1' => '<rect width="24" height="9" fill="#dc2626"/><rect y="9" width="24" height="9" fill="#facc15"/>',
            'AT-2' => '<rect width="24" height="6" fill="#facc15"/><rect y="6" width="24" height="6" fill="#dc2626"/><rect y="12" width="24" height="6" fill="#ffffff"/>',
            'AT-3' => '<rect width="24" height="9" fill="#1d4ed8"/><rect y="9" width="24" height="9" fill="#facc15"/>',
            'AT-4' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#dc2626"/>',
            'AT-5' => '<rect width="24" height="9" fill="#dc2626"/><rect y="9" width="24" height="9" fill="#ffffff"/>',
            'AT-6' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#15803d"/>',
            'AT-7' => '<rect width="24" height="9" fill="#ffffff"/><rect y="9" width="24" height="9" fill="#dc2626"/>',
            'AT-8' => '<rect width="24" height="9" fill="#dc2626"/><rect y="9" width="24" height="9" fill="#ffffff"/>',
            'AT-9' => '<rect width="24" height="9" fill="#dc2626"/><rect y="9" width="24" height="9" fill="#ffffff"/>',

            // International / Fallback (edler blauer Globus)
            default => '<rect width="24" height="18" fill="#0369a1"/><circle cx="12" cy="9" r="5.6" fill="#0ea5e9" stroke="#e0f2fe" stroke-width="1"/><ellipse cx="12" cy="9" rx="2.6" ry="5.6" fill="none" stroke="#e0f2fe" stroke-width="0.8"/><path d="M6.6 9h10.8M7.8 6.4h8.4M7.8 11.6h8.4" stroke="#e0f2fe" stroke-width="0.8" fill="none"/>',
        };
    }
}
