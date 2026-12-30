<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * Benutzergruppen-Model (RBAC-Rechtepakete als JSON in mnc_groups).
 */
final class Group
{
    /** @var array<int, array{id: int, name: string, description: string, permissions: list<string>, is_system: int, created_at: int}>|null */
    private ?array $cache = null;

    public function __construct(
        private readonly Database $db
    ) {
    }

    /**
     * @return array<int, array{id: int, name: string, description: string, permissions: list<string>, is_system: int, created_at: int}>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $rows = $this->db->fetchAll(
            'SELECT id, name, description, permissions_json, is_system, created_at FROM '
            . $this->db->table('groups') . ' ORDER BY is_system DESC, name ASC'
        );

        $map = [];
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $map[$id] = [
                'id' => $id,
                'name' => (string)$row['name'],
                'description' => (string)$row['description'],
                'permissions' => self::decodePermissions((string)$row['permissions_json']),
                'is_system' => (int)$row['is_system'],
                'created_at' => (int)$row['created_at'],
            ];
        }

        $this->cache = $map;
        return $map;
    }

    public function clearCache(): void
    {
        $this->cache = null;
    }

    /**
     * @return array{id: int, name: string, description: string, permissions: list<string>, is_system: int, created_at: int}|null
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $all = $this->all();
        return $all[$id] ?? null;
    }

    /**
     * @param list<string> $permissions
     */
    public function create(string $name, string $description = '', array $permissions = [], bool $isSystem = false): int
    {
        $cleanName = trim($name);
        if ($cleanName === '' || mb_strlen($cleanName) > 80) {
            throw new InvalidArgumentException('Ungültiger Gruppenname (1–80 Zeichen).');
        }

        $existing = $this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('groups') . ' WHERE name = ? LIMIT 1',
            [$cleanName]
        );
        if ($existing !== null) {
            throw new InvalidArgumentException('Eine Benutzergruppe mit diesem Namen existiert bereits.');
        }

        $id = $this->db->insert('groups', [
            'name' => $cleanName,
            'description' => mb_substr(trim($description), 0, 2000),
            'permissions_json' => self::encodePermissions($permissions),
            'is_system' => $isSystem ? 1 : 0,
            'created_at' => time(),
        ]);

        $this->clearCache();
        return $id;
    }

    /**
     * @param list<string> $permissions
     */
    public function update(int $id, string $name, string $description, array $permissions): bool
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $cleanName = trim($name);
        if ($cleanName === '' || mb_strlen($cleanName) > 80) {
            throw new InvalidArgumentException('Ungültiger Gruppenname (1–80 Zeichen).');
        }

        $conflict = $this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('groups') . ' WHERE name = ? AND id != ? LIMIT 1',
            [$cleanName, $id]
        );
        if ($conflict !== null) {
            throw new InvalidArgumentException('Eine andere Benutzergruppe verwendet diesen Namen bereits.');
        }

        $this->db->update('groups', [
            'name' => $cleanName,
            'description' => mb_substr(trim($description), 0, 2000),
            'permissions_json' => self::encodePermissions($permissions),
        ], ['id' => $id]);

        $this->clearCache();
        return true;
    }

    public function delete(int $id): bool
    {
        $existing = $this->findById($id);
        if ($existing === null || $existing['is_system'] === 1) {
            return false;
        }

        $this->db->update('users', ['group_id' => 0], ['group_id' => $id]);
        $this->db->delete('groups', ['id' => $id]);
        $this->clearCache();
        return true;
    }

    /**
     * Liefert alle Benutzer, die einer Benutzergruppe zugeordnet sind.
     *
     * @return list<array<string, mixed>>
     */
    public function members(int $groupId): array
    {
        if ($groupId <= 0) {
            return [];
        }
        return $this->db->fetchAll(
            'SELECT id, username, nickname, email, role_slug, is_main_admin, status, last_activity_at, created_at FROM '
            . $this->db->table('users') . ' WHERE group_id = ? ORDER BY is_main_admin DESC, username ASC',
            [$groupId]
        );
    }

    /**
     * Zählt Mitglieder pro Benutzergruppe (Map group_id => count).
     *
     * @return array<int, int>
     */
    public function memberCounts(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT group_id, COUNT(*) AS cnt FROM ' . $this->db->table('users') . ' WHERE group_id > 0 GROUP BY group_id'
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['group_id']] = (int)$r['cnt'];
        }
        return $out;
    }

    /**
     * Legt die Standard-Benutzergruppen idempotent an.
     */
    public function seedDefaults(): void
    {
        $defaults = [
            [
                'name' => 'Administratoren',
                'description' => 'Vollzugriff auf Administration, Inhalte, Benutzer, Konfiguration und Plugins.',
                'permissions' => ['*'],
                'is_system' => true,
            ],
            [
                'name' => 'Moderatoren',
                'description' => 'Inhalte verwalten, Kommentare moderieren und Benutzer betreuen.',
                'permissions' => [
                    'acp.access',
                    'content.manage',
                    'content.publish',
                    'comments.moderate',
                    'faq.manage',
                    'users.view',
                ],
                'is_system' => true,
            ],
            [
                'name' => 'Redaktion',
                'description' => 'News, Artikel, statische Seiten und Downloads erstellen und bearbeiten.',
                'permissions' => [
                    'acp.access',
                    'content.manage',
                    'content.publish',
                    'faq.manage',
                ],
                'is_system' => false,
            ],
        ];

        foreach ($defaults as $item) {
            $exists = $this->db->fetchValue(
                'SELECT id FROM ' . $this->db->table('groups') . ' WHERE name = ? LIMIT 1',
                [$item['name']]
            );
            if ($exists === null) {
                $this->create($item['name'], $item['description'], $item['permissions'], $item['is_system']);
            }
        }
    }

    /**
     * @param list<string> $permissions
     */
    public static function encodePermissions(array $permissions): string
    {
        $clean = [];
        foreach ($permissions as $perm) {
            $p = trim((string)$perm);
            if ($p !== '' && ($p === '*' || preg_match('/^[a-z0-9_.\-\*]{2,80}$/', $p))) {
                $clean[$p] = true;
            }
        }
        return (string)json_encode(array_keys($clean), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return list<string>
     */
    public static function decodePermissions(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $list = [];
        foreach ($decoded as $item) {
            if (is_string($item) && $item !== '') {
                $list[] = $item;
            }
        }
        return array_values(array_unique($list));
    }
}
