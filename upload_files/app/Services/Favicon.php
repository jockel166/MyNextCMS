<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Config;
use MyNextCMS\Core\Security;

/**
 * Clean-Room Favicon-Service: liefert das MyNextCMS-Standard-Favicon (SVG + Multi-Size ICO),
 * bindet benutzerdefinierte Favicons cache-sicher ein und verarbeitet sichere ACP-Uploads (PNG/JPG/WebP/ICO).
 */
final class Favicon
{
    /**
     * Erzeugt die kompletten `<link rel="icon">`-Tags für Frontend, ACP & Popups.
     */
    public static function renderHeadTags(Config $config, string $prefix = ''): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $custom = trim($config->getString('meta_favicon', ''));

        if ($custom !== '') {
            $href = self::resolveHref($custom, $prefix);
            $ext = strtolower(pathinfo((string)(parse_url($custom, PHP_URL_PATH) ?? $custom), PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'svg' => 'image/svg+xml',
                'ico' => 'image/x-icon',
                'webp' => 'image/webp',
                'jpg', 'jpeg' => 'image/jpeg',
                default => 'image/png',
            };
            $out = '<link rel="icon" type="' . $mime . '" href="' . $e($href) . '">' . "\n"
                . '    <link rel="shortcut icon" href="' . $e($href) . '">';
            if (in_array($ext, ['png', 'webp', 'jpg', 'jpeg'], true)) {
                $out .= "\n" . '    <link rel="apple-touch-icon" href="' . $e($href) . '">';
            }
            return $out;
        }

        $svgHref = self::resolveHref('assets/icons/favicon.svg', $prefix);
        $icoHref = self::resolveHref('favicon.ico', $prefix);
        return '<link rel="icon" type="image/svg+xml" href="' . $e($svgHref) . '">' . "\n"
            . '    <link rel="icon" type="image/x-icon" sizes="32x32" href="' . $e($icoHref) . '">' . "\n"
            . '    <link rel="shortcut icon" href="' . $e($icoHref) . '">';
    }

    /**
     * Liefert die aktuelle Vorschau-URL (eigenes Favicon oder MyNextCMS-Standard-SVG).
     */
    public static function previewUrl(Config $config, string $prefix = ''): string
    {
        $custom = trim($config->getString('meta_favicon', ''));
        return self::resolveHref($custom !== '' ? $custom : 'assets/icons/favicon.svg', $prefix);
    }

    /**
     * Verarbeitet einen sicheren Favicon-Upload aus dem ACP (.ico, .png, .jpg, .webp).
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, relative_path?: string, error?: string}
     */
    public static function handleUpload(array $file, App $app): array
    {
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Datei konnte nicht hochgeladen werden.'];
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $orig = (string)($file['name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        if ($tmp === '' || !is_file($tmp) || $size <= 0) {
            return ['ok' => false, 'error' => 'Ungültige oder leere Datei.'];
        }

        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if ($ext === 'ico') {
            if ($size > 256 * 1024) {
                return ['ok' => false, 'error' => 'ICO-Datei darf maximal 256 KB groß sein.'];
            }
            $bytes = @file_get_contents($tmp);
            if (!is_string($bytes) || strlen($bytes) < 22 || !str_starts_with($bytes, "\x00\x00\x01\x00")) {
                return ['ok' => false, 'error' => 'Ungültige ICO-Datei (Header-Prüfung fehlgeschlagen).'];
            }
            if (stripos($bytes, '<?php') !== false || stripos($bytes, '<script') !== false) {
                return ['ok' => false, 'error' => 'Unzulässiger Dateiinhalt erkannt.'];
            }
            $dir = MNC_UPLOADS . '/media';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $fname = 'favicon_' . bin2hex(random_bytes(6)) . '.ico';
            $dest = $dir . '/' . $fname;
            if (@file_put_contents($dest, $bytes) === false) {
                return ['ok' => false, 'error' => 'ICO-Datei konnte nicht gespeichert werden.'];
            }
            return ['ok' => true, 'relative_path' => 'uploads/media/' . $fname];
        }

        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            return ['ok' => false, 'error' => 'Erlaubte Formate für das Favicon: ICO, PNG, JPG oder WebP.'];
        }

        return $app->uploader()->uploadImage($file, 'media', 512 * 1024, 64, 64, 'favicon');
    }

    private static function resolveHref(string $path, string $prefix): string
    {
        if (preg_match('#^(https?://|/)#i', $path)) {
            return $path;
        }
        $clean = ltrim($path, './');
        $ver = '';
        $abs = MNC_ROOT . '/' . $clean;
        if (is_file($abs)) {
            $mt = (int)@filemtime($abs);
            if ($mt > 0) {
                $ver = (str_contains($clean, '?') ? '&' : '?') . 'v=' . $mt;
            }
        }
        return $prefix . $clean . $ver;
    }
}
