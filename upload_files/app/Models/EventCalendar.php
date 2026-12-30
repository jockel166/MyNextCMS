<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * Eventkalender-Model (mnc_events, mnc_event_rsvps) mit Monatsansicht & Zu-/Absagen.
 */
final class EventCalendar
{
    /** @var list<string> */
    public const array RSVP_STATUSES = ['yes', 'maybe', 'no'];

    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listInRange(int $startTs, int $endTs): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('events')
            . ' WHERE starts_at >= ? AND starts_at <= ? ORDER BY starts_at ASC',
            [$startTs, $endTs]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listUpcoming(int $limit = 10): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('events')
            . ' WHERE starts_at >= ? ORDER BY starts_at ASC LIMIT ?',
            [time() - 3600, max(1, min(50, $limit))]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listAll(int $limit = 100): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('events') . ' ORDER BY starts_at DESC LIMIT ?',
            [max(1, min(200, $limit))]
        );
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('events') . ' WHERE id = ? LIMIT 1', [$id]);
    }

    public function create(
        string $title,
        int $startsAt,
        string $description = '',
        string $location = '',
        int $endsAt = 0,
        string $category = 'Community',
        string $minRole = 'guest',
        int $authorId = 0
    ): int {
        $cleanTitle = trim($title);
        if ($cleanTitle === '' || mb_strlen($cleanTitle) > 180) {
            throw new InvalidArgumentException('Ungültiger Event-Titel (1–180 Zeichen).');
        }
        if ($startsAt <= 0) {
            throw new InvalidArgumentException('Bitte ein gültiges Startdatum angeben.');
        }

        return $this->db->insert('events', [
            'title' => $cleanTitle,
            'description' => trim($description),
            'location' => mb_substr(trim($location), 0, 160),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt >= $startsAt ? $endsAt : 0,
            'category' => mb_substr(trim($category) ?: 'Community', 0, 48),
            'min_role' => $minRole,
            'author_id' => max(0, $authorId),
            'created_at' => time(),
        ]);
    }

    public function delete(int $id): bool
    {
        $this->db->delete('event_rsvps', ['event_id' => $id]);
        return $this->db->delete('events', ['id' => $id]) > 0;
    }

    public function setRsvp(int $eventId, int $userId, string $status, string $note = ''): bool
    {
        if ($eventId <= 0 || $userId <= 0 || !in_array($status, self::RSVP_STATUSES, true)) {
            return false;
        }

        $table = $this->db->table('event_rsvps');
        $exists = $this->db->fetchValue("SELECT id FROM {$table} WHERE event_id = ? AND user_id = ? LIMIT 1", [$eventId, $userId]);
        $cleanNote = mb_substr(trim($note), 0, 160);

        if ($exists !== null) {
            $this->db->update('event_rsvps', [
                'status' => $status,
                'note' => $cleanNote,
                'updated_at' => time(),
            ], ['id' => (int)$exists]);
        } else {
            $this->db->insert('event_rsvps', [
                'event_id' => $eventId,
                'user_id' => $userId,
                'status' => $status,
                'note' => $cleanNote,
                'updated_at' => time(),
            ]);
        }

        return true;
    }

    /** @return list<array<string, mixed>> */
    public function listRsvps(int $eventId): array
    {
        $r = $this->db->table('event_rsvps');
        $u = $this->db->table('users');
        return $this->db->fetchAll(
            "SELECT r.*, u.username, u.role_slug, u.is_main_admin
             FROM {$r} r
             INNER JOIN {$u} u ON u.id = r.user_id
             WHERE r.event_id = ?
             ORDER BY r.status DESC, u.username ASC",
            [$eventId]
        );
    }
}
