<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Sicherer Datei- & Anhang-Uploader für Inhalte und Downloads (Whitelist, MIME-Check, Path-Guard).
 */
final class AttachmentUploader
{
    /** @var array<string, list<string>> erlaubte Endung => erlaubte MIME-Typen */
    private const array ALLOWED_EXTENSIONS = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        '7z' => ['application/x-7z-compressed', 'application/octet-stream'],
        'gz' => ['application/gzip', 'application/x-gzip', 'application/octet-stream'],
    ];

    /** @var list<string> */
    private const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function __construct(
        private readonly Database $db,
        private readonly ?string $uploadsBaseDir = null
    ) {
    }

    /**
     * Speichert einen Upload als Inhalts-Anhang in mnc_attachments.
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, error?: string, id?: int, relative_path?: string, file_size?: int}
     */
    public function uploadAttachment(
        array $file,
        string $scope,
        int $targetId,
        int $ownerId,
        int $maxBytes = 10485760
    ): array {
        $stored = $this->storeFile($file, 'attachments', $maxBytes);
        if (!$stored['ok']) {
            return $stored;
        }

        $id = $this->db->insert('attachments', [
            'scope' => mb_substr($scope, 0, 32),
            'target_id' => $targetId,
            'owner_id' => $ownerId,
            'original_name' => $stored['original_name'],
            'stored_name' => $stored['relative_path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'is_image' => $stored['is_image'] ? 1 : 0,
            'downloads_count' => 0,
            'created_at' => time(),
        ]);

        return [
            'ok' => true,
            'id' => $id,
            'original_name' => $stored['original_name'],
            'relative_path' => $stored['relative_path'],
            'file_size' => $stored['file_size'],
            'is_image' => $stored['is_image'],
        ];
    }

    /**
     * Verknüpft vorab hochgeladene Anhänge (target_id = 0) nach dem ersten Speichern mit dem neuen Beitrag.
     *
     * @param list<int> $ids
     */
    public function attachOrphanIds(int $targetId, array $ids, int $ownerId, string $scope = 'content'): int
    {
        if ($targetId <= 0 || $ids === []) {
            return 0;
        }
        $clean = [];
        foreach ($ids as $raw) {
            $id = (int)$raw;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        if ($clean === []) {
            return 0;
        }
        $t = $this->db->table('attachments');
        $ph = implode(',', array_fill(0, count($clean), '?'));
        $params = array_merge([$targetId, $scope, $ownerId], array_values($clean));
        return $this->db->execute(
            "UPDATE {$t} SET target_id = ? WHERE scope = ? AND target_id = 0 AND owner_id = ? AND id IN ({$ph})",
            $params
        );
    }

    /**
     * Speichert eine Datei (z. B. Download-Archiv oder Anhang) sicher nach uploads/<subDir>/.
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, error?: string, original_name?: string, relative_path?: string, mime_type?: string, file_size?: int, is_image?: bool}
     */
    public function storeFile(array $file, string $subDir = 'downloads', int $maxBytes = 26214400): array
    {
        $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload fehlgeschlagen (Fehlercode ' . $errorCode . ').'];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Temporäre Upload-Datei nicht gefunden.'];
        }

        $size = (int)($file['size'] ?? filesize($tmpPath));
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "Die Datei darf maximal {$maxMb} MB groß sein."];
        }

        $originalName = Security::sanitizeFilename((string)($file['name'] ?? 'file'));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED_EXTENSIONS[$ext])) {
            return ['ok' => false, 'error' => 'Dateityp ".' . $ext . '" ist nicht erlaubt.'];
        }

        $mime = ImageUploader::detectMime($tmpPath);
        if ($mime !== '' && !in_array($mime, self::ALLOWED_EXTENSIONS[$ext], true)) {
            return ['ok' => false, 'error' => 'Der Dateiinhalt (' . $mime . ') passt nicht zur Endung ".' . $ext . '".'];
        }

        $isImage = in_array($ext, self::IMAGE_EXTENSIONS, true);
        if ($isImage) {
            $imgUploader = new ImageUploader();
            $imgRes = $imgUploader->processFile($tmpPath, $subDir, 1920, 1920, 'att', $this->uploadsBaseDir);
            if (!$imgRes['ok']) {
                return ['ok' => false, 'error' => (string)($imgRes['error'] ?? 'Ungültiges Bild.')];
            }
            $savedFull = $this->resolvePath((string)$imgRes['relative_path']);
            return [
                'ok' => true,
                'original_name' => $originalName,
                'relative_path' => (string)$imgRes['relative_path'],
                'mime_type' => $mime !== '' ? $mime : 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext),
                'file_size' => $savedFull !== null ? (int)filesize($savedFull) : $size,
                'is_image' => true,
            ];
        }

        $safeSub = trim((string)preg_replace('/[^a-z0-9_\-]/i', '', $subDir), '/') ?: 'downloads';
        $baseDir = rtrim(str_replace('\\', '/', $this->uploadsBaseDir ?? MNC_UPLOADS), '/');
        $targetDir = $baseDir . '/' . $safeSub;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $storedName = 'f_' . date('Ymd') . '_' . Security::randomHex(10) . '.' . $ext;
        $targetPath = $targetDir . '/' . $storedName;

        $moved = is_uploaded_file($tmpPath)
            ? @move_uploaded_file($tmpPath, $targetPath)
            : @copy($tmpPath, $targetPath);

        if (!$moved) {
            return ['ok' => false, 'error' => 'Datei konnte nicht gespeichert werden.'];
        }

        return [
            'ok' => true,
            'original_name' => $originalName,
            'relative_path' => 'uploads/' . $safeSub . '/' . $storedName,
            'mime_type' => $mime !== '' ? $mime : 'application/octet-stream',
            'file_size' => (int)filesize($targetPath),
            'is_image' => false,
        ];
    }

    public function resolvePath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!str_starts_with($clean, 'uploads/') || str_contains($clean, '..')) {
            return null;
        }
        $sub = substr($clean, strlen('uploads/'));
        $baseDir = rtrim(str_replace('\\', '/', $this->uploadsBaseDir ?? MNC_UPLOADS), '/');
        $full = $baseDir . '/' . $sub;
        return is_file($full) ? $full : null;
    }

    public function deleteAttachment(int $id): bool
    {
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('attachments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            return false;
        }
        $storedName = (string)$row['stored_name'];
        $this->db->delete('attachments', ['id' => $id]);

        // Physische Datei nur entfernen, wenn kein anderer Anhang und kein Inhalt (teaser_image) sie noch nutzt
        $stillInAtts = (int)$this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('attachments') . ' WHERE stored_name = ?',
            [$storedName]
        );
        $stillInTeaser = (int)$this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('contents') . ' WHERE teaser_image = ?',
            [$storedName]
        );
        if ($stillInAtts === 0 && $stillInTeaser === 0) {
            $full = $this->resolvePath($storedName);
            if ($full !== null) {
                @unlink($full);
            }
        }
        return true;
    }
}
