<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Content-Wrapper-Model (mnc_wrappers) – DSGVO-konforme Einbindung externer Seiten via gesandboxtem iFrame.
 */
final class Wrapper
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('wrappers') . ' ORDER BY id DESC'
        );
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('wrappers') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        $clean = Content::slugify($slug);
        if ($clean === '') {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('wrappers') . ' WHERE slug = ? LIMIT 1', [$clean]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): int
    {
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 160) {
            throw new InvalidArgumentException('Bitte einen gültigen Titel (1–160 Zeichen) angeben.');
        }

        $url = Security::sanitizeUrl((string)($input['target_url'] ?? ''), false);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            throw new InvalidArgumentException('Bitte eine gültige Ziel-URL (https://...) angeben.');
        }

        $baseSlug = Content::slugify((string)($input['slug'] ?? '') !== '' ? (string)$input['slug'] : $title) ?: 'embed';
        $slug = mb_substr($baseSlug, 0, 56);
        $i = 2;
        while ($this->findBySlug($slug) !== null) {
            $slug = mb_substr($baseSlug, 0, 50) . '-' . $i++;
        }

        return $this->db->insert('wrappers', [
            'slug' => $slug,
            'title' => $title,
            'target_url' => mb_substr($url, 0, 500),
            'height_px' => max(240, min(2000, (int)($input['height_px'] ?? 680))),
            'min_role' => (string)($input['min_role'] ?? 'guest'),
            'require_consent' => !empty($input['require_consent']) ? 1 : 0,
            'description' => trim((string)($input['description'] ?? '')),
            'is_active' => !empty($input['is_active']) ? 1 : 0,
            'created_at' => time(),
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
        $title = trim((string)($input['title'] ?? $existing['title']));
        if ($title === '' || mb_strlen($title) > 160) {
            throw new InvalidArgumentException('Bitte einen gültigen Titel (1–160 Zeichen) angeben.');
        }
        $url = Security::sanitizeUrl((string)($input['target_url'] ?? $existing['target_url']), false);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            throw new InvalidArgumentException('Bitte eine gültige Ziel-URL (https://...) angeben.');
        }

        $this->db->update('wrappers', [
            'title' => $title,
            'target_url' => mb_substr($url, 0, 500),
            'height_px' => max(240, min(2000, (int)($input['height_px'] ?? $existing['height_px']))),
            'min_role' => (string)($input['min_role'] ?? $existing['min_role']),
            'require_consent' => !empty($input['require_consent']) ? 1 : 0,
            'description' => trim((string)($input['description'] ?? $existing['description'])),
            'is_active' => !empty($input['is_active']) ? 1 : 0,
        ], ['id' => $id]);
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->db->delete('wrappers', ['id' => $id]) > 0;
    }
}
