<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Schema;

/**
 * Rollen-Model (Hierarchie, Level-Prüfung & dynamische Statusfarben aus mnc_roles).
 */
final class Role
{
    /** @var array<string, array{id: int, slug: string, label: string, level: int, color_hex: string, is_system: int}>|null */
    private ?array $cache = null;

    public function __construct(
        private readonly Database $db
    ) {
    }

    /**
     * Lädt alle Rollen aufsteigend nach Level (gecached pro Request).
     *
     * @return array<string, array{id: int, slug: string, label: string, level: int, color_hex: string, is_system: int}>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $rows = $this->db->fetchAll(
            'SELECT id, slug, label, level, color_hex, is_system FROM ' . $this->db->table('roles') . ' ORDER BY level ASC, id ASC'
        );

        $map = [];
        foreach ($rows as $row) {
            $slug = (string)$row['slug'];
            $map[$slug] = [
                'id' => (int)$row['id'],
                'slug' => $slug,
                'label' => (string)$row['label'],
                'level' => (int)$row['level'],
                'color_hex' => self::normalizeHex((string)$row['color_hex']),
                'is_system' => (int)$row['is_system'],
            ];
        }

        if ($map === []) {
            foreach (Schema::defaultRoles() as $idx => $def) {
                $map[$def['slug']] = [
                    'id' => $idx + 1,
                    'slug' => $def['slug'],
                    'label' => $def['label'],
                    'level' => $def['level'],
                    'color_hex' => self::normalizeHex($def['color_hex']),
                    'is_system' => 1,
                ];
            }
        }

        $this->cache = $map;
        return $map;
    }

    public function clearCache(): void
    {
        $this->cache = null;
    }

    /**
     * @return array{id: int, slug: string, label: string, level: int, color_hex: string, is_system: int}|null
     */
    public function findBySlug(string $slug): ?array
    {
        $roles = $this->all();
        return $roles[$slug] ?? null;
    }

    public function levelOf(string $slug): int
    {
        $role = $this->findBySlug($slug);
        return $role !== null ? $role['level'] : 0;
    }

    public function labelOf(string $slug): string
    {
        $role = $this->findBySlug($slug);
        return $role !== null ? $role['label'] : $slug;
    }

    public function colorOf(string $slug): string
    {
        $role = $this->findBySlug($slug);
        return $role !== null ? $role['color_hex'] : '1d8434';
    }

    /**
     * Prüft, ob eine Benutzerrolle mindestens das Level der geforderten Rolle erreicht.
     */
    public function hasMinRole(string $userRoleSlug, string $requiredRoleSlug, bool $isMainAdmin = false): bool
    {
        if ($isMainAdmin || $userRoleSlug === 'mainadmin') {
            return true;
        }
        if ($requiredRoleSlug === '' || $requiredRoleSlug === 'guest') {
            return true;
        }
        if ($userRoleSlug === 'banned') {
            return false;
        }

        return $this->levelOf($userRoleSlug) >= $this->levelOf($requiredRoleSlug);
    }

    /**
     * Aktualisiert Bezeichnung, Statusfarbe (6-stelliger Hex) und optional Level einer Rolle.
     */
    public function updateRole(string $slug, string $label, string $colorHex, ?int $level = null): bool
    {
        $existing = $this->findBySlug($slug);
        if ($existing === null) {
            return false;
        }

        $cleanLabel = trim($label);
        if ($cleanLabel === '' || mb_strlen($cleanLabel) > 64) {
            throw new InvalidArgumentException('Ungültige Rollenbezeichnung.');
        }

        $data = [
            'label' => $cleanLabel,
            'color_hex' => self::normalizeHex($colorHex),
        ];

        if ($level !== null && $existing['is_system'] === 0) {
            $data['level'] = max(2, min(95, $level));
        }

        $this->db->update('roles', $data, ['slug' => $slug]);
        $this->clearCache();
        return true;
    }

    /**
     * Erstellt eine benutzerdefinierte Rolle.
     */
    public function createCustomRole(string $slug, string $label, int $level, string $colorHex): int
    {
        $cleanSlug = strtolower(trim($slug));
        if (!preg_match('/^[a-z][a-z0-9_\-]{1,31}$/', $cleanSlug)) {
            throw new InvalidArgumentException('Ungültiger Rollen-Slug.');
        }
        if ($this->findBySlug($cleanSlug) !== null) {
            throw new InvalidArgumentException('Eine Rolle mit diesem Slug existiert bereits.');
        }

        $cleanLabel = trim($label);
        if ($cleanLabel === '' || mb_strlen($cleanLabel) > 64) {
            throw new InvalidArgumentException('Ungültige Rollenbezeichnung.');
        }

        $id = $this->db->insert('roles', [
            'slug' => $cleanSlug,
            'label' => $cleanLabel,
            'level' => max(2, min(95, $level)),
            'color_hex' => self::normalizeHex($colorHex),
            'is_system' => 0,
        ]);

        $this->clearCache();
        return $id;
    }

    /**
     * Löscht eine benutzerdefinierte Rolle (Systemrollen sind geschützt).
     */
    public function deleteCustomRole(string $slug): bool
    {
        $existing = $this->findBySlug($slug);
        if ($existing === null || $existing['is_system'] === 1) {
            return false;
        }

        $this->db->update('users', ['role_slug' => 'user'], ['role_slug' => $slug]);
        $this->db->delete('roles', ['slug' => $slug]);
        $this->clearCache();
        return true;
    }

    /**
     * Normalisiert eine Hex-Farbe auf 6 Kleinbuchstaben ohne führendes #.
     */
    public static function normalizeHex(string $hex, string $fallback = '1d8434'): string
    {
        $clean = ltrim(trim($hex), '#');
        if (preg_match('/^[0-9a-fA-F]{3}$/', $clean)) {
            $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $clean)) {
            return strtolower($fallback);
        }
        return strtolower($clean);
    }
}
