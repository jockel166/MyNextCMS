<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Dynsig;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;

/**
 * Clean-Room GD-Signatur-Generator & Banner-/Font-Verwaltung für AddOn #22 „DynSig 2.0“ (0 Core-Patches).
 */
final class DynSigService
{
    public const string CONFIG_GROUP = 'plugin_dynsig';
    public const string CONFIG_KEY = 'plug_dynsig_config';

    public static function bannerDir(): string
    {
        return rtrim(str_replace('\\', '/', MNC_UPLOADS), '/') . '/dynsig';
    }

    public static function fontDir(): string
    {
        return self::bannerDir() . '/fonts';
    }

    /** @return array<string, mixed> */
    public static function defaultConfig(): array
    {
        return [
            'banner' => 'emerald_esport.png',
            'umlaute' => 1,
            'use_rewrite_url' => 0,
            'stats_col' => 1,
            'users_col' => 1,

            'username_active' => 1,
            'username_font' => '',
            'username_size' => 15,
            'username_color' => '#ffffff',
            'username_x' => 18,
            'username_y' => 24,

            'status_active' => 1,
            'status_label' => 'Status: ',
            'status_font' => '',
            'status_size' => 10,
            'status_color' => '#a7f3d0',
            'status_x' => 18,
            'status_y' => 42,

            'reg_active' => 1,
            'reg_label' => 'Mitglied seit: ',
            'reg_font' => '',
            'reg_size' => 10,
            'reg_color' => '#e2e8f0',
            'reg_x' => 18,
            'reg_y' => 58,

            'fpost_active' => 1,
            'fpost_label' => 'Foren-Posts: ',
            'fpost_font' => '',
            'fpost_size' => 10,
            'fpost_color' => '#e2e8f0',
            'fpost_x' => 235,
            'fpost_y' => 42,

            'online_active' => 1,
            'online_mode' => 'text', // text|icon|both
            'online_label' => 'Status: ',
            'online_label_online' => 'Online',
            'online_label_offline' => 'Offline',
            'online_color_online' => '#16a34a',
            'online_color_offline' => '#ff0000',
            'online_font' => '',
            'online_size' => 10,
            'online_icon_x' => 360,
            'online_icon_y' => 20,
            'online_text_x' => 235,
            'online_text_y' => 58,

            'ind1_active' => 1,
            'ind1_label' => '{SITENAME}',
            'ind1_font' => '',
            'ind1_size' => 12,
            'ind1_color' => '#bbf7d0',
            'ind1_x' => 235,
            'ind1_y' => 24,

            'ind2_active' => 0,
            'ind2_label' => '',
            'ind2_font' => '',
            'ind2_size' => 10,
            'ind2_color' => '#cbd5e1',
            'ind2_x' => 235,
            'ind2_y' => 38,

            'ind3_active' => 0,
            'ind3_label' => '',
            'ind3_font' => '',
            'ind3_size' => 10,
            'ind3_color' => '#ff0000',
            'ind3_x' => 10,
            'ind3_y' => 55,

            'ranks' => [
                'admin' => ['name' => 'Administrator', 'user_color' => '#333333', 'status_color' => '#ff0000'],
                'mainadmin' => ['name' => 'Hauptadministrator', 'user_color' => '#333333', 'status_color' => '#2563eb'],
                'mod' => ['name' => 'Moderator', 'user_color' => '#333333', 'status_color' => '#00cc00'],
                'member' => ['name' => 'Mitglied', 'user_color' => '#333333', 'status_color' => '#cc6600'],
                'junior' => ['name' => 'Junior Mitglied', 'user_color' => '#333333', 'status_color' => '#a67c00'],
                'user' => ['name' => 'Benutzer', 'user_color' => '#333333', 'status_color' => '#008000'],
                'vip' => ['name' => 'V.I.P.', 'user_color' => '#333333', 'status_color' => '#00bfe6'],
                'banned' => ['name' => 'Gesperrt', 'user_color' => '#333333', 'status_color' => '#0b333c'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function getConfig(Config $config): array
    {
        $raw = $config->get(self::CONFIG_KEY, null);
        $arr = is_array($raw) ? $raw : (is_string($raw) ? json_decode($raw, true) : []);
        if (!is_array($arr)) {
            $arr = [];
        }
        $def = self::defaultConfig();
        $merged = array_merge($def, $arr);
        if (!isset($merged['ranks']) || !is_array($merged['ranks'])) {
            $merged['ranks'] = $def['ranks'];
        } else {
            $merged['ranks'] = array_replace_recursive($def['ranks'], $merged['ranks']);
        }
        return $merged;
    }

    /** @param array<string, mixed> $data */
    public static function saveConfig(Database $db, Config $config, array $data): void
    {
        $def = self::defaultConfig();
        $merged = array_merge($def, $data);
        $config->save($db, self::CONFIG_KEY, $merged, self::CONFIG_GROUP);
    }

    public static function ensureDefaultBanners(): void
    {
        $dir = self::bannerDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir(self::fontDir())) {
            @mkdir(self::fontDir(), 0775, true);
        }
        if (!extension_loaded('gd')) {
            return;
        }

        $presets = [
            'emerald_esport.png' => [[19, 64, 34], [11, 36, 20], [47, 150, 73], [22, 101, 52]],
            'carbon_dark.png' => [[28, 35, 45], [15, 20, 28], [56, 189, 248], [51, 65, 85]],
            'classic_light.png' => [[242, 249, 244], [222, 239, 227], [22, 101, 52], [187, 219, 198]],
        ];

        foreach ($presets as $file => [$topRgb, $botRgb, $accentRgb, $gridRgb]) {
            $path = $dir . '/' . $file;
            if (is_file($path)) {
                continue;
            }
            $w = 468;
            $h = 80;
            $im = imagecreatetruecolor($w, $h);
            if ($im === false) {
                continue;
            }
            for ($y = 0; $y < $h; $y++) {
                $t = $y / max(1, $h - 1);
                $r = (int)round($topRgb[0] + ($botRgb[0] - $topRgb[0]) * $t);
                $g = (int)round($topRgb[1] + ($botRgb[1] - $topRgb[1]) * $t);
                $b = (int)round($topRgb[2] + ($botRgb[2] - $topRgb[2]) * $t);
                $col = imagecolorallocate($im, $r, $g, $b);
                if ($col !== false) {
                    imageline($im, 0, $y, $w - 1, $y, $col);
                }
            }
            $gridCol = imagecolorallocate($im, $gridRgb[0], $gridRgb[1], $gridRgb[2]);
            if ($gridCol !== false) {
                for ($x = 310; $x < $w; $x += 18) {
                    imageline($im, $x, 0, $x - 36, $h, $gridCol);
                }
            }
            $acc = imagecolorallocate($im, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
            if ($acc !== false) {
                imagefilledrectangle($im, 0, 0, 5, $h - 1, $acc);
                imagerectangle($im, 0, 0, $w - 1, $h - 1, $acc);
            }
            @imagepng($im, $path);
        }
    }

    /** @return list<string> */
    public static function listBanners(): array
    {
        self::ensureDefaultBanners();
        $dir = self::bannerDir();
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        $files = @scandir($dir);
        if (!is_array($files)) {
            return [];
        }
        foreach ($files as $f) {
            if (preg_match('/^[a-zA-Z0-9._-]+\.(png|jpe?g|gif)$/i', $f) === 1 && is_file($dir . '/' . $f)) {
                $out[] = $f;
            }
        }
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);
        return $out;
    }

    /** @return list<string> */
    public static function listFonts(): array
    {
        $dir = self::fontDir();
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        $files = @scandir($dir);
        if (!is_array($files)) {
            return [];
        }
        foreach ($files as $f) {
            if (preg_match('/^[a-zA-Z0-9._-]+\.ttf$/i', $f) === 1 && is_file($dir . '/' . $f)) {
                $out[] = $f;
            }
        }
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);
        return $out;
    }

    public static function sanitizeAssetName(string $name): string
    {
        $clean = basename(trim($name));
        return preg_match('/^[a-zA-Z0-9._-]+$/', $clean) === 1 ? $clean : '';
    }

    public static function normalizeHex(string $hex, string $fallback = '#000000'): string
    {
        $h = ltrim(trim($hex), '#');
        if (preg_match('/^[0-9a-fA-F]{3}$/', $h) === 1) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        return preg_match('/^[0-9a-fA-F]{6}$/', $h) === 1 ? ('#' . strtolower($h)) : $fallback;
    }

    /**
     * Erzeugt die komplette dynamische Signaturgrafik als PNG-Binärdaten (100 % Clean-Room GD).
     *
     * @param array<string, mixed>|null $overrideCfg
     */
    public static function renderPng(App $app, int $userId, ?bool $forceOnline = null, ?array $overrideCfg = null): string
    {
        if (!extension_loaded('gd')) {
            return (string)base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }

        self::ensureDefaultBanners();
        $db = $app->db();
        $cfg = $overrideCfg ?? self::getConfig($app->config());
        $uTbl = $db->table('users');
        $user = $userId > 0
            ? $db->fetchOne("SELECT * FROM {$uTbl} WHERE id = ? LIMIT 1", [$userId])
            : $db->fetchOne("SELECT * FROM {$uTbl} WHERE status = 1 ORDER BY is_main_admin DESC, id ASC LIMIT 1");

        // Hintergrund laden oder sauber erzeugen
        $im = null;
        $bannerFile = self::sanitizeAssetName((string)($cfg['banner'] ?? ''));
        if ($bannerFile !== '') {
            $full = self::bannerDir() . '/' . $bannerFile;
            if (is_file($full)) {
                $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
                $loaded = match ($ext) {
                    'png' => @imagecreatefrompng($full),
                    'jpg', 'jpeg' => @imagecreatefromjpeg($full),
                    'gif' => @imagecreatefromgif($full),
                    default => false,
                };
                if ($loaded !== false) {
                    $im = $loaded;
                    imagealphablending($im, true);
                    imagesavealpha($im, true);
                }
            }
        }
        if ($im === null) {
            $im = imagecreatetruecolor(468, 80);
            $bg = imagecolorallocate($im, 19, 64, 34);
            if ($bg !== false) {
                imagefilledrectangle($im, 0, 0, 467, 79, $bg);
            }
        }

        if ($user === null) {
            self::drawText($im, 'Benutzer nicht gefunden', 20, 32, 12, '#ffffff', '', true);
            return self::outputPng($im);
        }

        $uid = (int)$user['id'];
        $uname = (string)$user['username'];
        $roleKey = !empty($user['is_main_admin']) ? 'mainadmin' : (string)($user['role_slug'] ?? 'user');
        $ranks = is_array($cfg['ranks'] ?? null) ? $cfg['ranks'] : [];
        $rankMeta = is_array($ranks[$roleKey] ?? null) ? $ranks[$roleKey] : ['name' => ucfirst($roleKey), 'user_color' => '', 'status_color' => ''];
        $rankLabel = trim((string)($rankMeta['name'] ?? '')) ?: ucfirst($roleKey);

        $postsCount = 0;
        try {
            $postsCount = $app->forum()->countUserPosts($uid);
        } catch (\Throwable) {
            $postsCount = 0;
        }
        $isOnline = $forceOnline !== null
            ? $forceOnline
            : (empty($user['is_ghost']) && (int)($user['last_activity_at'] ?? 0) >= (time() - 900));

        $regDate = (int)($user['created_at'] ?? 0) > 0 ? date('d.m.Y', (int)$user['created_at']) : '-';
        $siteName = $app->config()->getString('site_name', 'MyNextCMS');
        $userTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$uTbl} WHERE status = 1") ?? 0);
        $postTotal = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('forum_posts')) ?? 0);
        $useAscii = !empty($cfg['umlaute']);

        $vars = [
            '{SITENAME}' => $siteName,
            '{USERNICK}' => $uname,
            '{USERCOUNT}' => (string)$userTotal,
            '{POSTCOUNT}' => (string)$postTotal,
            '{USERPOSTS}' => (string)$postsCount,
            '{STATUS}' => $rankLabel,
            '{REGDATE}' => $regDate,
        ];

        // 1. Benutzername
        if (!empty($cfg['username_active'])) {
            $uCol = (!empty($cfg['users_col']) && trim((string)($rankMeta['user_color'] ?? '')) !== '')
                ? (string)$rankMeta['user_color']
                : (string)$cfg['username_color'];
            $uText = $useAscii ? self::replaceUmlauts($uname) : $uname;
            self::drawText($im, $uText, (int)$cfg['username_x'], (int)$cfg['username_y'], (int)$cfg['username_size'], $uCol, (string)$cfg['username_font'], $useAscii);
        }

        // 2. Benutzerstatus / Rang
        if (!empty($cfg['status_active'])) {
            $sCol = (!empty($cfg['stats_col']) && trim((string)($rankMeta['status_color'] ?? '')) !== '')
                ? (string)$rankMeta['status_color']
                : (string)$cfg['status_color'];
            $sLbl = (string)$cfg['status_label'];
            $sOut = ($sLbl !== '' ? rtrim($sLbl) . ' ' : '') . $rankLabel;
            self::drawText($im, $sOut, (int)$cfg['status_x'], (int)$cfg['status_y'], (int)$cfg['status_size'], $sCol, (string)$cfg['status_font'], $useAscii);
        }

        // 3. Registriert seit
        if (!empty($cfg['reg_active'])) {
            $rLbl = (string)$cfg['reg_label'];
            $rOut = ($rLbl !== '' ? rtrim($rLbl) . ' ' : '') . $regDate;
            self::drawText($im, $rOut, (int)$cfg['reg_x'], (int)$cfg['reg_y'], (int)$cfg['reg_size'], (string)$cfg['reg_color'], (string)$cfg['reg_font'], $useAscii);
        }

        // 4. Forenbeiträge
        if (!empty($cfg['fpost_active'])) {
            $fLbl = (string)$cfg['fpost_label'];
            $fOut = ($fLbl !== '' ? rtrim($fLbl) . ' ' : '') . $postsCount;
            self::drawText($im, $fOut, (int)$cfg['fpost_x'], (int)$cfg['fpost_y'], (int)$cfg['fpost_size'], (string)$cfg['fpost_color'], (string)$cfg['fpost_font'], $useAscii);
        }

        // 5. Online-Status (Punkt und/oder Text)
        if (!empty($cfg['online_active'])) {
            $mode = (string)($cfg['online_mode'] ?? 'text');
            $oCol = $isOnline ? (string)$cfg['online_color_online'] : (string)$cfg['online_color_offline'];
            if ($mode === 'icon' || $mode === 'both') {
                $rgb = self::hexToRgb($oCol);
                $dotCol = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
                $ringCol = imagecolorallocate($im, 255, 255, 255);
                $ix = (int)$cfg['online_icon_x'];
                $iy = (int)$cfg['online_icon_y'];
                if ($ringCol !== false) {
                    imagefilledellipse($im, $ix, $iy, 11, 11, $ringCol);
                }
                if ($dotCol !== false) {
                    imagefilledellipse($im, $ix, $iy, 8, 8, $dotCol);
                }
            }
            if ($mode === 'text' || $mode === 'both') {
                $oLbl = (string)$cfg['online_label'];
                $oState = $isOnline ? (string)$cfg['online_label_online'] : (string)$cfg['online_label_offline'];
                $oTxt = ($oLbl !== '' ? rtrim($oLbl) . ' ' : '') . $oState;
                self::drawText($im, $oTxt, (int)$cfg['online_text_x'], (int)$cfg['online_text_y'], (int)$cfg['online_size'], $oCol, (string)$cfg['online_font'], $useAscii);
            }
        }

        // 6. Individuelle Textzeilen 1–3
        for ($i = 1; $i <= 3; $i++) {
            if (!empty($cfg["ind{$i}_active"])) {
                $txt = strtr((string)($cfg["ind{$i}_label"] ?? ''), $vars);
                if ($txt !== '') {
                    self::drawText(
                        $im,
                        $txt,
                        (int)($cfg["ind{$i}_x"] ?? 10),
                        (int)($cfg["ind{$i}_y"] ?? 55),
                        (int)($cfg["ind{$i}_size"] ?? 10),
                        (string)($cfg["ind{$i}_color"] ?? '#000000'),
                        (string)($cfg["ind{$i}_font"] ?? ''),
                        $useAscii
                    );
                }
            }
        }

        return self::outputPng($im);
    }

    private static function drawText(\GdImage $im, string $text, int $x, int $y, int $size, string $hexColor, string $fontFile, bool $convertUmlaute): void
    {
        $rgb = self::hexToRgb($hexColor);
        $col = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
        if ($col === false) {
            return;
        }

        $safeFont = self::sanitizeAssetName($fontFile);
        $ttfPath = $safeFont !== '' ? (self::fontDir() . '/' . $safeFont) : '';
        if ($ttfPath !== '' && is_file($ttfPath) && function_exists('imagettftext')) {
            $pt = max(6, min(48, $size));
            // Exakte 1:1 Baseline-Positionierung wie imagettftext(x, y)
            @imagettftext($im, $pt, 0, $x, $y, $col, $ttfPath, $text);
            return;
        }

        // GD-Built-in-Font-Fallback (funktioniert auf jedem Server garantiert ohne externe TTF)
        $gdFont = match (true) {
            $size >= 14 => 5,
            $size >= 11 => 4,
            $size >= 9 => 3,
            $size >= 7 => 2,
            default => 1,
        };
        $fontH = imagefontheight($gdFont);
        $topY = max(0, $y - $fontH + 2);
        $rendered = self::toGdLatin($text, $convertUmlaute);
        imagestring($im, $gdFont, $x, $topY, $rendered, $col);
    }

    private static function replaceUmlauts(string $text): string
    {
        return str_replace(
            ['ä', 'ö', 'ü', 'Ä', 'Ö', 'Ü', 'ß'],
            ['ae', 'oe', 'ue', 'Ae', 'Oe', 'Ue', 'ss'],
            $text
        );
    }

    private static function toGdLatin(string $text, bool $asciiFallback): string
    {
        if ($asciiFallback) {
            $text = self::replaceUmlauts($text);
        }
        $conv = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
        return is_string($conv) && $conv !== '' ? $conv : $text;
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function hexToRgb(string $hex): array
    {
        $h = ltrim(self::normalizeHex($hex, '#000000'), '#');
        return [
            hexdec(substr($h, 0, 2)),
            hexdec(substr($h, 2, 2)),
            hexdec(substr($h, 4, 2)),
        ];
    }

    private static function outputPng(\GdImage $im): string
    {
        ob_start();
        imagepng($im);
        $bin = (string)ob_get_clean();
        return $bin;
    }

    /**
     * Erzeugt das komplette Schriftarten-Vorschau-PNG (alle *.ttf in ihrer echten Schrift auf dunklem Hintergrund).
     */
    public static function renderFontSheetPng(): string
    {
        if (!extension_loaded('gd')) {
            return (string)base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }
        $fonts = self::listFonts();
        $rowH = 30;
        $w = 680;
        $h = max(60, count($fonts) * $rowH + 24);
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, 24, 30, 39);
        $line = imagecolorallocate($im, 42, 51, 64);
        $fg = imagecolorallocate($im, 241, 245, 249);
        $muted = imagecolorallocate($im, 148, 163, 184);
        if ($bg !== false) {
            imagefilledrectangle($im, 0, 0, $w - 1, $h - 1, $bg);
        }
        if ($fonts === []) {
            if ($muted !== false) {
                imagestring($im, 4, 24, 22, 'Keine .ttf-Schriftarten in uploads/dynsig/fonts/ vorhanden.', $muted);
            }
            return self::outputPng($im);
        }
        $y = 30;
        foreach ($fonts as $f) {
            $name = pathinfo($f, PATHINFO_FILENAME);
            $sample = $name . '   Abc 123 - ÄÖÜß!';
            $ttf = self::fontDir() . '/' . $f;
            if ($fg !== false) {
                if (function_exists('imagettftext') && is_file($ttf)) {
                    @imagettftext($im, 13, 0, 22, $y, $fg, $ttf, $sample);
                } else {
                    imagestring($im, 4, 22, $y - 14, self::toGdLatin($sample, true), $fg);
                }
            }
            if ($line !== false) {
                imageline($im, 16, $y + 8, $w - 16, $y + 8, $line);
            }
            $y += $rowH;
        }
        return self::outputPng($im);
    }
}
