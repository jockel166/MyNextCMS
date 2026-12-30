<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Security;

/**
 * Sicherer Bilduploader (Avatare, Benutzerfotos): MIME-/finfo-Prüfung, GD-Re-Encoding, Skalierung & Path-Guard.
 */
final class ImageUploader
{
    /** @var array<string, string> */
    private const array ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * Verarbeitet eine hochgeladene Bilddatei (aus $_FILES) sicher und schreibt sie neu kodiert in $targetDir.
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, error?: string, filename?: string, relative_path?: string}
     */
    public function uploadImage(
        array $file,
        string $subDir,
        int $maxBytes,
        int $maxWidth,
        int $maxHeight,
        string $prefix = 'img',
        ?string $uploadsBaseDir = null
    ): array {
        $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => $this->uploadErrorMessage($errorCode)];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Temporäre Upload-Datei nicht gefunden.'];
        }

        $size = (int)($file['size'] ?? filesize($tmpPath));
        if ($size <= 0 || $size > $maxBytes) {
            $maxKb = (int)ceil($maxBytes / 1024);
            return ['ok' => false, 'error' => "Die Bilddatei darf maximal {$maxKb} KB groß sein."];
        }

        return $this->processFile($tmpPath, $subDir, $maxWidth, $maxHeight, $prefix, $uploadsBaseDir);
    }

    /**
     * Validiert, skaliert und speichert eine lokale Bilddatei neu kodiert via GD (entfernt EXIF & Polyglot-Payload).
     *
     * @return array{ok: bool, error?: string, filename?: string, relative_path?: string}
     */
    public function processFile(
        string $sourcePath,
        string $subDir,
        int $maxWidth,
        int $maxHeight,
        string $prefix = 'img',
        ?string $uploadsBaseDir = null
    ): array {
        if (!extension_loaded('gd')) {
            return ['ok' => false, 'error' => 'Die PHP-GD-Erweiterung ist für den Bildupload erforderlich.'];
        }

        $mime = self::detectMime($sourcePath);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'error' => 'Nur JPG-, PNG-, GIF- und WebP-Bilder sind erlaubt.'];
        }

        $info = @getimagesize($sourcePath);
        if (!is_array($info) || ($info[0] ?? 0) < 16 || ($info[1] ?? 0) < 16) {
            return ['ok' => false, 'error' => 'Ungültige oder beschädigte Bilddatei.'];
        }

        $srcW = (int)$info[0];
        $srcH = (int)$info[1];
        if ($srcW > 6000 || $srcH > 6000) {
            return ['ok' => false, 'error' => 'Die Bildauflösung überschreitet das zulässige Maximum (6000x6000 px).'];
        }

        $srcImg = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/gif' => function_exists('imagecreatefromgif') ? @imagecreatefromgif($sourcePath) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if ($srcImg === false) {
            return ['ok' => false, 'error' => 'Das Bild konnte nicht dekodiert werden.'];
        }

        $ratio = min(1.0, $maxWidth / $srcW, $maxHeight / $srcH);
        $dstW = max(1, (int)round($srcW * $ratio));
        $dstH = max(1, (int)round($srcH * $ratio));

        $dstImg = imagecreatetruecolor($dstW, $dstH);
        if ($dstImg === false) {
            return ['ok' => false, 'error' => 'Speicherfehler bei der Bildverarbeitung.'];
        }

        $ext = self::ALLOWED_MIMES[$mime];
        if ($ext === 'png' || $ext === 'webp' || $ext === 'gif') {
            imagealphablending($dstImg, false);
            imagesavealpha($dstImg, true);
            $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
            imagefilledrectangle($dstImg, 0, 0, $dstW, $dstH, $transparent);
        }

        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        unset($srcImg);

        $safeSub = trim((string)preg_replace('/[^a-z0-9_\-]/i', '', $subDir), '/');
        if ($safeSub === '') {
            $safeSub = 'media';
        }

        $baseDir = rtrim(str_replace('\\', '/', $uploadsBaseDir ?? MNC_UPLOADS), '/');
        $targetDir = $baseDir . '/' . $safeSub;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $safePrefix = (string)preg_replace('/[^a-z0-9_\-]/i', '', $prefix) ?: 'img';
        $filename = $safePrefix . '_' . Security::randomHex(12) . '.' . $ext;
        $targetPath = $targetDir . '/' . $filename;

        $saved = match ($ext) {
            'jpg' => @imagejpeg($dstImg, $targetPath, 88),
            'png' => @imagepng($dstImg, $targetPath, 6),
            'gif' => function_exists('imagegif') ? @imagegif($dstImg, $targetPath) : false,
            'webp' => function_exists('imagewebp') ? @imagewebp($dstImg, $targetPath, 86) : false,
            default => false,
        };
        unset($dstImg);

        if (!$saved) {
            return ['ok' => false, 'error' => 'Das verarbeitete Bild konnte nicht gespeichert werden.'];
        }

        return [
            'ok' => true,
            'filename' => $filename,
            'relative_path' => 'uploads/' . $safeSub . '/' . $filename,
        ];
    }

    /**
     * Löscht eine zuvor hochgeladene Datei sicher innerhalb von uploads/.
     */
    public function deleteRelative(string $relativePath, ?string $uploadsBaseDir = null): void
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!str_starts_with($clean, 'uploads/') || str_contains($clean, '..')) {
            return;
        }
        $subRel = substr($clean, strlen('uploads/'));
        $baseDir = rtrim(str_replace('\\', '/', $uploadsBaseDir ?? MNC_UPLOADS), '/');
        $fullPath = $baseDir . '/' . $subRel;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public static function detectMime(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string)@finfo_file($finfo, $path);
                unset($finfo);
                if ($mime !== '') {
                    return strtolower(trim($mime));
                }
            }
        }
        $info = @getimagesize($path);
        return is_array($info) && isset($info['mime']) ? strtolower((string)$info['mime']) : '';
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die hochgeladene Datei überschreitet das Größenlimit.',
            UPLOAD_ERR_PARTIAL => 'Die Datei wurde nur teilweise hochgeladen.',
            UPLOAD_ERR_NO_FILE => 'Es wurde keine Datei ausgewählt.',
            default => 'Upload-Fehler (Code ' . $code . ').',
        };
    }
}
