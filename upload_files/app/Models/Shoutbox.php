<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * Shoutbox-Model (mnc_shoutbox_messages) für Live-Seitenbox & Archiv.
 */
final class Shoutbox
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listMessages(int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $s = $this->db->table('shoutbox_messages');
        $u = $this->db->table('users');

        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$s}") ?? 0);
        $items = $this->db->fetchAll(
            "SELECT s.*, u.username AS user_username, u.role_slug AS user_role_slug, u.is_main_admin AS user_is_main_admin
             FROM {$s} s
             LEFT JOIN {$u} u ON u.id = s.author_id
             ORDER BY s.created_at DESC, s.id DESC
             LIMIT ? OFFSET ?",
            [$perPage, $offset]
        );

        return ['items' => $items, 'total' => $total];
    }

    public function post(int $authorId, string $authorName, string $body, string $clientIp = ''): int
    {
        $clean = trim($body);
        if (mb_strlen($clean) < 2 || mb_strlen($clean) > 300) {
            throw new InvalidArgumentException('Shoutbox-Nachricht muss 2–300 Zeichen lang sein.');
        }

        return $this->db->insert('shoutbox_messages', [
            'author_id' => max(0, $authorId),
            'author_name' => mb_substr(trim($authorName) ?: 'Gast', 0, 64),
            'ip_hash' => $clientIp !== '' ? hash('sha256', 'shout|' . $clientIp) : '',
            'body' => $clean,
            'created_at' => time(),
        ]);
    }

    public function delete(int $id): bool
    {
        return $this->db->delete('shoutbox_messages', ['id' => $id]) > 0;
    }

    public function purgeAll(): int
    {
        return $this->db->execute('DELETE FROM ' . $this->db->table('shoutbox_messages'));
    }
}
