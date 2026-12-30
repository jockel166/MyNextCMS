<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Gästebuch-Model (mnc_guestbook_entries) inkl. Moderation & Admin-Antworten.
 */
final class Guestbook
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listEntries(bool $onlyApproved = true, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $gb = $this->db->table('guestbook_entries');
        $u = $this->db->table('users');
        $where = $onlyApproved ? "gb.status = 'approved'" : '1 = 1';

        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$gb} gb WHERE {$where}") ?? 0);
        $items = $this->db->fetchAll(
            "SELECT gb.*, u.username AS user_username, u.role_slug AS user_role_slug,
                    u.is_main_admin AS user_is_main_admin, u.avatar_path AS user_avatar,
                    u.email_visible AS user_email_visible
             FROM {$gb} gb
             LEFT JOIN {$u} u ON u.id = gb.author_id
             WHERE {$where}
             ORDER BY gb.created_at DESC, gb.id DESC
             LIMIT ? OFFSET ?",
            [$perPage, $offset]
        );

        return ['items' => $items, 'total' => $total];
    }

    public function create(
        int $authorId,
        string $authorName,
        string $body,
        string $email = '',
        string $homepage = '',
        string $clientIp = '',
        string $status = 'approved'
    ): int {
        $cleanName = trim($authorName);
        $cleanBody = trim($body);
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 64) {
            throw new InvalidArgumentException('Bitte geben Sie einen Namen (2–64 Zeichen) ein.');
        }
        if (mb_strlen($cleanBody) < 5 || mb_strlen($cleanBody) > 10000) {
            throw new InvalidArgumentException('Der Gästebucheintrag muss 5–10000 Zeichen lang sein.');
        }

        $cleanMail = strtolower(trim($email));
        if ($cleanMail !== '' && filter_var($cleanMail, FILTER_VALIDATE_EMAIL) === false) {
            $cleanMail = '';
        }

        return $this->db->insert('guestbook_entries', [
            'author_id' => max(0, $authorId),
            'author_name' => $cleanName,
            'author_email' => $cleanMail,
            'homepage' => Security::sanitizeUrl($homepage, false),
            'ip_hash' => $clientIp !== '' ? hash('sha256', 'gb|' . $clientIp) : '',
            'body' => $cleanBody,
            'admin_reply' => '',
            'status' => in_array($status, ['approved', 'pending', 'hidden'], true) ? $status : 'approved',
            'created_at' => time(),
        ]);
    }

    public function setAdminReply(int $id, string $reply): bool
    {
        return $this->db->update('guestbook_entries', ['admin_reply' => trim($reply)], ['id' => $id]) > 0;
    }

    public function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['approved', 'pending', 'hidden'], true)) {
            return false;
        }
        return $this->db->update('guestbook_entries', ['status' => $status], ['id' => $id]) > 0;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('guestbook_entries') . ' WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    public function countPending(): int
    {
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('guestbook_entries') . " WHERE status = 'pending'"
        ) ?? 0);
    }

    public function countInactive(): int
    {
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('guestbook_entries') . " WHERE status <> 'approved'"
        ) ?? 0);
    }

    public function setAllStatus(string $status): int
    {
        if (!in_array($status, ['approved', 'hidden'], true)) {
            return 0;
        }
        return $this->db->execute(
            'UPDATE ' . $this->db->table('guestbook_entries') . ' SET status = ?',
            [$status]
        );
    }

    /**
     * Filterbare Gästebuchliste für das ACP (Autor/User-ID, IP/IP-Hash, Status, Datumsbereich, Paginierung).
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function listFiltered(
        string $author = '',
        string $status = 'all',
        int $fromTs = 0,
        int $toTs = 0,
        int $page = 1,
        int $perPage = 10,
        string $ipFilter = ''
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1 = 1'];
        $params = [];

        $authorClean = trim($author);
        if ($authorClean !== '') {
            if (ctype_digit($authorClean)) {
                $num = (int)$authorClean;
                $where[] = '(gb.author_id = ? OR gb.id = ? OR LOWER(gb.author_name) LIKE LOWER(?))';
                $params[] = $num;
                $params[] = $num;
                $params[] = '%' . $authorClean . '%';
            } else {
                $where[] = '(LOWER(gb.author_name) LIKE LOWER(?) OR LOWER(gb.body) LIKE LOWER(?))';
                $like = '%' . $authorClean . '%';
                $params[] = $like;
                $params[] = $like;
            }
        }
        $ipClean = trim($ipFilter);
        if ($ipClean !== '') {
            $hashed = hash('sha256', 'gb|' . $ipClean);
            $where[] = '(gb.ip_hash = ? OR LOWER(gb.ip_hash) LIKE LOWER(?))';
            $params[] = $hashed;
            $params[] = '%' . $ipClean . '%';
        }
        if (in_array($status, ['approved', 'pending', 'hidden'], true)) {
            $where[] = 'gb.status = ?';
            $params[] = $status;
        }
        if ($fromTs > 0) {
            $where[] = 'gb.created_at >= ?';
            $params[] = $fromTs;
        }
        if ($toTs > 0) {
            $where[] = 'gb.created_at <= ?';
            $params[] = $toTs;
        }

        $whereSql = implode(' AND ', $where);
        $gb = $this->db->table('guestbook_entries');
        $u = $this->db->table('users');

        $total = (int)($this->db->fetchValue("SELECT COUNT(*) FROM {$gb} gb WHERE {$whereSql}", $params) ?? 0);
        $items = $this->db->fetchAll(
            "SELECT gb.*, u.username AS user_username, u.role_slug AS user_role_slug, u.is_main_admin AS user_is_main_admin
             FROM {$gb} gb
             LEFT JOIN {$u} u ON u.id = gb.author_id
             WHERE {$whereSql}
             ORDER BY gb.created_at DESC, gb.id DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );

        return ['items' => $items, 'total' => $total];
    }

    public function updateEntry(int $id, string $body, string $adminReply, string $status): bool
    {
        if ($this->findById($id) === null) {
            return false;
        }
        $cleanBody = trim($body);
        if (mb_strlen($cleanBody) < 2) {
            throw new InvalidArgumentException('Der Beitragstext darf nicht leer sein.');
        }
        $cleanStatus = in_array($status, ['approved', 'pending', 'hidden'], true) ? $status : 'approved';
        $this->db->update('guestbook_entries', [
            'body' => mb_substr($cleanBody, 0, 4000),
            'admin_reply' => trim($adminReply),
            'status' => $cleanStatus,
        ], ['id' => $id]);
        return true;
    }

    /**
     * @param list<int> $ids
     */
    public function bulkAction(array $ids, string $op): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $v): bool => $v > 0)));
        $count = 0;
        foreach ($cleanIds as $id) {
            if ($op === 'approve' && $this->setStatus($id, 'approved')) {
                $count++;
            } elseif ($op === 'hide' && $this->setStatus($id, 'hidden')) {
                $count++;
            } elseif ($op === 'delete' && $this->delete($id)) {
                $count++;
            }
        }
        return $count;
    }

    public function delete(int $id): bool
    {
        return $this->db->delete('guestbook_entries', ['id' => $id]) > 0;
    }
}
