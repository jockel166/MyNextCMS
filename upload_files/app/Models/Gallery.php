<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Services\ImageUploader;

/**
 * Bildergalerie-Model (Alben & Bilder mit GD-Thumbnails und Kommentaren).
 */
final class Gallery
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listAlbums(): array
    {
        $a = $this->db->table('gallery_albums');
        $i = $this->db->table('gallery_images');
        return $this->db->fetchAll(
            "SELECT a.*, (SELECT COUNT(*) FROM {$i} img WHERE img.album_id = a.id) AS images_count
             FROM {$a} a
             ORDER BY a.sorting ASC, a.created_at DESC"
        );
    }

    /** @return array<string, mixed>|null */
    public function findAlbum(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('gallery_albums') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public function createAlbum(string $title, string $description = '', string $minRole = 'guest', int $sorting = 10): int
    {
        $clean = trim($title);
        if ($clean === '' || mb_strlen($clean) > 160) {
            throw new InvalidArgumentException('Ungültiger Album-Titel (1–160 Zeichen).');
        }

        $base = Content::slugify($clean) ?: 'album';
        $slug = $base;
        $n = 2;
        while ($this->db->fetchValue('SELECT id FROM ' . $this->db->table('gallery_albums') . ' WHERE slug = ? LIMIT 1', [$slug]) !== null) {
            $slug = $base . '-' . $n++;
        }

        return $this->db->insert('gallery_albums', [
            'slug' => $slug,
            'title' => $clean,
            'description' => mb_substr(trim($description), 0, 255),
            'cover_path' => '',
            'min_role' => $minRole,
            'sorting' => $sorting,
            'created_at' => time(),
        ]);
    }

    public function deleteAlbum(int $albumId, ?ImageUploader $uploader = null): bool
    {
        $images = $this->listImages($albumId);
        foreach ($images as $img) {
            $this->deleteImage((int)$img['id'], $uploader);
        }
        return $this->db->delete('gallery_albums', ['id' => $albumId]) > 0;
    }

    /** @return list<array<string, mixed>> */
    public function listImages(int $albumId): array
    {
        $i = $this->db->table('gallery_images');
        $u = $this->db->table('users');
        return $this->db->fetchAll(
            "SELECT img.*, u.username AS owner_username, u.role_slug AS owner_role_slug, u.is_main_admin AS owner_is_main_admin
             FROM {$i} img
             LEFT JOIN {$u} u ON u.id = img.owner_id
             WHERE img.album_id = ?
             ORDER BY img.created_at DESC, img.id DESC",
            [$albumId]
        );
    }

    /** @return array<string, mixed>|null */
    public function findImage(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $i = $this->db->table('gallery_images');
        $a = $this->db->table('gallery_albums');
        $u = $this->db->table('users');
        return $this->db->fetchOne(
            "SELECT img.*, a.title AS album_title, a.min_role AS album_min_role,
                    u.username AS owner_username, u.role_slug AS owner_role_slug, u.is_main_admin AS owner_is_main_admin
             FROM {$i} img
             INNER JOIN {$a} a ON a.id = img.album_id
             LEFT JOIN {$u} u ON u.id = img.owner_id
             WHERE img.id = ? LIMIT 1",
            [$id]
        );
    }

    public function addImage(int $albumId, int $ownerId, string $title, string $caption, string $imagePath, string $thumbPath = ''): int
    {
        $cleanTitle = trim($title);
        if ($albumId <= 0 || $cleanTitle === '' || $imagePath === '') {
            throw new InvalidArgumentException('Album, Titel und Bildpfad sind erforderlich.');
        }

        $id = $this->db->insert('gallery_images', [
            'album_id' => $albumId,
            'owner_id' => max(0, $ownerId),
            'title' => mb_substr($cleanTitle, 0, 160),
            'caption' => trim($caption),
            'image_path' => $imagePath,
            'thumb_path' => $thumbPath !== '' ? $thumbPath : $imagePath,
            'views_count' => 0,
            'created_at' => time(),
        ]);

        // Falls Album noch kein Cover hat, automatisch dieses Thumbnail/Bild als Cover setzen
        $album = $this->findAlbum($albumId);
        if ($album !== null && (string)$album['cover_path'] === '') {
            $this->db->update('gallery_albums', ['cover_path' => $thumbPath !== '' ? $thumbPath : $imagePath], ['id' => $albumId]);
        }

        return $id;
    }

    public function incrementViews(int $imageId): void
    {
        $this->db->execute('UPDATE ' . $this->db->table('gallery_images') . ' SET views_count = views_count + 1 WHERE id = ?', [$imageId]);
    }

    public function deleteImage(int $id, ?ImageUploader $uploader = null): bool
    {
        $img = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('gallery_images') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($img === null) {
            return false;
        }
        if ($uploader !== null) {
            $uploader->deleteRelative((string)$img['image_path']);
            if ((string)$img['thumb_path'] !== '' && (string)$img['thumb_path'] !== (string)$img['image_path']) {
                $uploader->deleteRelative((string)$img['thumb_path']);
            }
        }
        $this->db->delete('comments', ['scope' => 'gallery', 'target_id' => $id]);
        return $this->db->delete('gallery_images', ['id' => $id]) > 0;
    }
}
