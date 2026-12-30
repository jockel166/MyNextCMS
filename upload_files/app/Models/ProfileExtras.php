<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;

/**
 * Benutzerdefinierte Profilfelder, persönliches Profil-Gästebuch, Geburtstags-System, Zuletzt-online & Team-Liste.
 */
final class ProfileExtras
{
    /** @var list<string> */
    public const array FIELD_TYPES = ['text', 'url', 'textarea', 'select', 'checkbox'];

    public function __construct(
        private readonly Database $db
    ) {
    }

    // --- Benutzerdefinierte Profilfelder ---

    /** @return list<array<string, mixed>> */
    public function listFields(bool $onlyPublic = false): array
    {
        $t = $this->db->table('profile_fields');
        $where = $onlyPublic ? 'WHERE is_public = 1' : '';
        $rows = $this->db->fetchAll("SELECT * FROM {$t} {$where} ORDER BY sorting ASC, id ASC");
        foreach ($rows as &$r) {
            $decoded = json_decode((string)($r['options_json'] ?? '[]'), true);
            $r['options'] = is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
        }
        unset($r);
        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function findField(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('profile_fields') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            return null;
        }
        $decoded = json_decode((string)($row['options_json'] ?? '[]'), true);
        $row['options'] = is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
        return $row;
    }

    /**
     * @param list<string> $options
     */
    public function createField(
        string $label,
        string $fieldType = 'text',
        array $options = [],
        bool $isRequired = false,
        bool $isPublic = true,
        int $sorting = 0,
        string $fieldKey = ''
    ): int {
        $cleanLabel = trim($label);
        if ($cleanLabel === '' || mb_strlen($cleanLabel) > 100) {
            throw new InvalidArgumentException('Bitte eine gültige Feldbezeichnung (1–100 Zeichen) angeben.');
        }

        $cleanType = in_array($fieldType, self::FIELD_TYPES, true) ? $fieldType : 'text';
        $baseKey = Content::slugify($fieldKey !== '' ? $fieldKey : $cleanLabel);
        if ($baseKey === '') {
            $baseKey = 'feld';
        }
        $key = mb_substr($baseKey, 0, 56);
        $i = 2;
        while ($this->db->fetchValue(
            'SELECT id FROM ' . $this->db->table('profile_fields') . ' WHERE field_key = ? LIMIT 1',
            [$key]
        ) !== null) {
            $key = mb_substr($baseKey, 0, 50) . '_' . $i++;
        }

        $cleanOpts = array_values(array_filter(array_map('trim', $options), static fn(string $v): bool => $v !== ''));

        return $this->db->insert('profile_fields', [
            'field_key' => $key,
            'label' => $cleanLabel,
            'field_type' => $cleanType,
            'options_json' => (string)json_encode($cleanOpts, JSON_UNESCAPED_UNICODE),
            'is_required' => $isRequired ? 1 : 0,
            'is_public' => $isPublic ? 1 : 0,
            'sorting' => $sorting,
            'created_at' => time(),
        ]);
    }

    /**
     * @param list<string> $options
     */
    public function updateField(
        int $id,
        string $label,
        string $fieldType,
        array $options,
        bool $isRequired,
        bool $isPublic,
        int $sorting
    ): bool {
        $existing = $this->findField($id);
        if ($existing === null) {
            return false;
        }
        $cleanLabel = trim($label);
        if ($cleanLabel === '' || mb_strlen($cleanLabel) > 100) {
            throw new InvalidArgumentException('Bitte eine gültige Feldbezeichnung (1–100 Zeichen) angeben.');
        }
        $cleanType = in_array($fieldType, self::FIELD_TYPES, true) ? $fieldType : (string)$existing['field_type'];
        $cleanOpts = array_values(array_filter(array_map('trim', $options), static fn(string $v): bool => $v !== ''));

        $this->db->update('profile_fields', [
            'label' => $cleanLabel,
            'field_type' => $cleanType,
            'options_json' => (string)json_encode($cleanOpts, JSON_UNESCAPED_UNICODE),
            'is_required' => $isRequired ? 1 : 0,
            'is_public' => $isPublic ? 1 : 0,
            'sorting' => $sorting,
        ], ['id' => $id]);

        return true;
    }

    public function deleteField(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->db->delete('user_field_values', ['field_id' => $id]);
        return $this->db->delete('profile_fields', ['id' => $id]) > 0;
    }

    /**
     * Liefert alle benutzerdefinierten Profilfelder inkl. gespeichertem Wert eines Benutzers.
     *
     * @return list<array<string, mixed>>
     */
    public function getValuesForUser(int $userId, bool $onlyPublic = false): array
    {
        $fields = $this->listFields($onlyPublic);
        if ($fields === [] || $userId <= 0) {
            return $fields;
        }

        $vals = $this->db->fetchAll(
            'SELECT field_id, field_value FROM ' . $this->db->table('user_field_values') . ' WHERE user_id = ?',
            [$userId]
        );
        $map = [];
        foreach ($vals as $v) {
            $map[(int)$v['field_id']] = (string)$v['field_value'];
        }

        foreach ($fields as &$f) {
            $f['value'] = $map[(int)$f['id']] ?? '';
        }
        unset($f);
        return $fields;
    }

    /**
     * Speichert alle benutzerdefinierten Profilfelder eines Benutzers validiert.
     *
     * @param array<int|string, mixed> $rawValues Map field_id => Wert
     */
    public function saveValuesForUser(int $userId, array $rawValues): void
    {
        if ($userId <= 0) {
            return;
        }
        $fields = $this->listFields(false);
        $now = time();
        $vTable = $this->db->table('user_field_values');

        foreach ($fields as $f) {
            $fid = (int)$f['id'];
            $type = (string)$f['field_type'];
            $raw = $rawValues[$fid] ?? ($rawValues[(string)$fid] ?? '');
            $val = is_scalar($raw) ? trim((string)$raw) : '';

            if ($type === 'checkbox') {
                $val = ($val === '1' || $val === 'on' || $val === 'true') ? '1' : '0';
            } elseif ($type === 'url') {
                $val = $val !== '' ? Security::sanitizeUrl($val, false) : '';
            } elseif ($type === 'select') {
                $opts = is_array($f['options']) ? $f['options'] : [];
                if ($val !== '' && !in_array($val, $opts, true)) {
                    $val = '';
                }
            } else {
                $val = mb_substr($val, 0, $type === 'textarea' ? 1000 : 255);
            }

            if (!empty($f['is_required'])) {
                if (($type === 'checkbox' && $val !== '1') || ($type !== 'checkbox' && $val === '')) {
                    throw new InvalidArgumentException('Das Pflichtfeld "' . (string)$f['label'] . '" muss ausgefüllt werden.');
                }
            }

            $existing = $this->db->fetchOne(
                "SELECT id FROM {$vTable} WHERE user_id = ? AND field_id = ? LIMIT 1",
                [$userId, $fid]
            );
            if ($existing !== null) {
                $this->db->update('user_field_values', [
                    'field_value' => $val,
                    'updated_at' => $now,
                ], ['id' => (int)$existing['id']]);
            } elseif ($val !== '' && !($type === 'checkbox' && $val === '0')) {
                $this->db->insert('user_field_values', [
                    'user_id' => $userId,
                    'field_id' => $fid,
                    'field_value' => $val,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    // --- Persönliches Profil-Gästebuch ---

    /** @return list<array<string, mixed>> */
    public function listGuestbook(int $profileUserId, int $limit = 30): array
    {
        if ($profileUserId <= 0) {
            return [];
        }
        $pgb = $this->db->table('profile_guestbook');
        $u = $this->db->table('users');

        return $this->db->fetchAll(
            "SELECT p.*, u.username AS user_username, u.role_slug AS user_role_slug, u.is_main_admin AS user_is_main_admin
             FROM {$pgb} p
             LEFT JOIN {$u} u ON u.id = p.author_id
             WHERE p.profile_user_id = ?
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ?",
            [$profileUserId, max(1, min(100, $limit))]
        );
    }

    public function addGuestbookEntry(int $profileUserId, int $authorId, string $authorName, string $body): int
    {
        $cleanBody = trim($body);
        if ($profileUserId <= 0 || $authorId <= 0) {
            throw new InvalidArgumentException('Ungültiger Profil-Gästebuch-Eintrag.');
        }
        if (mb_strlen($cleanBody) < 2 || mb_strlen($cleanBody) > 2000) {
            throw new InvalidArgumentException('Bitte geben Sie einen Gästebuch-Text (2–2000 Zeichen) ein.');
        }

        return $this->db->insert('profile_guestbook', [
            'profile_user_id' => $profileUserId,
            'author_id' => $authorId,
            'author_name' => mb_substr(trim($authorName), 0, 64),
            'body' => $cleanBody,
            'created_at' => time(),
        ]);
    }

    public function deleteGuestbookEntry(int $entryId, int $actorId, bool $isModerator): bool
    {
        $row = $this->db->fetchOne(
            'SELECT id, profile_user_id, author_id FROM ' . $this->db->table('profile_guestbook') . ' WHERE id = ? LIMIT 1',
            [$entryId]
        );
        if ($row === null) {
            return false;
        }
        $canDelete = $isModerator
            || (int)$row['profile_user_id'] === $actorId
            || (int)$row['author_id'] === $actorId;
        if (!$canDelete) {
            return false;
        }
        return $this->db->delete('profile_guestbook', ['id' => $entryId]) > 0;
    }

    // --- Geburtstage, Zuletzt online & Team-Übersicht ---

    /**
     * Ermittelt heutige & kommende Geburtstage (treiberneutral in PHP berechnet, inkl. Jahreswechsel).
     *
     * @return list<array{id: int, username: string, role_slug: string, is_main_admin: int, birthday: string, days_until: int, turns_age: int, is_today: bool, date_label: string}>
     */
    public function upcomingBirthdays(int $daysAhead = 14, int $limit = 10, ?int $nowTs = null): array
    {
        $daysAhead = max(0, min(60, $daysAhead));
        $limit = max(1, min(50, $limit));
        $now = $nowTs ?? time();
        $todayMidnight = (int)strtotime(date('Y-m-d 00:00:00', $now));
        $curYear = (int)date('Y', $now);

        $u = $this->db->table('users');
        $rows = $this->db->fetchAll(
            "SELECT id, username, role_slug, is_main_admin, birthday
             FROM {$u}
             WHERE status = 1 AND birthday IS NOT NULL AND birthday != ''
             ORDER BY username ASC"
        );

        $matches = [];
        foreach ($rows as $r) {
            $bday = trim((string)$r['birthday']);
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $bday, $m)) {
                continue;
            }
            $birthYear = (int)$m[1];
            $month = (int)$m[2];
            $day = (int)$m[3];
            if ($birthYear < 1900 || $month < 1 || $month > 12 || $day < 1 || $day > 31) {
                continue;
            }

            $targetYear = $curYear;
            $effectiveDay = ($month === 2 && $day === 29 && !checkdate(2, 29, $targetYear)) ? 28 : $day;
            $nextTs = (int)strtotime(sprintf('%04d-%02d-%02d 00:00:00', $targetYear, $month, $effectiveDay));
            if ($nextTs < $todayMidnight) {
                $targetYear++;
                $effectiveDay = ($month === 2 && $day === 29 && !checkdate(2, 29, $targetYear)) ? 28 : $day;
                $nextTs = (int)strtotime(sprintf('%04d-%02d-%02d 00:00:00', $targetYear, $month, $effectiveDay));
            }

            $daysUntil = (int)round(($nextTs - $todayMidnight) / 86400);
            if ($daysUntil >= 0 && $daysUntil <= $daysAhead) {
                $matches[] = [
                    'id' => (int)$r['id'],
                    'username' => (string)$r['username'],
                    'role_slug' => (string)$r['role_slug'],
                    'is_main_admin' => !empty($r['is_main_admin']) ? 1 : 0,
                    'birthday' => $bday,
                    'days_until' => $daysUntil,
                    'turns_age' => max(0, $targetYear - $birthYear),
                    'is_today' => $daysUntil === 0,
                    'date_label' => sprintf('%02d.%02d.', $day, $month),
                ];
            }
        }

        usort($matches, static fn(array $a, array $b): int => ($a['days_until'] <=> $b['days_until']) ?: strcasecmp($a['username'], $b['username']));
        return array_slice($matches, 0, $limit);
    }

    /** @return list<array<string, mixed>> */
    public function lastUsersOnline(int $limit = 10): array
    {
        $u = $this->db->table('users');
        return $this->db->fetchAll(
            "SELECT id, username, role_slug, is_main_admin, last_activity_at
             FROM {$u}
             WHERE status = 1 AND is_ghost = 0 AND last_activity_at > 0
             ORDER BY last_activity_at DESC, id DESC
             LIMIT ?",
            [max(1, min(30, $limit))]
        );
    }

    /**
     * Liefert alle Team-Mitglieder (Hauptadmin, Admin, Super-Mod, Mod) nach Rollen-Level sortiert.
     *
     * @return list<array<string, mixed>>
     */
    public function listTeamMembers(): array
    {
        $u = $this->db->table('users');
        $r = $this->db->table('roles');
        $g = $this->db->table('groups');

        return $this->db->fetchAll(
            "SELECT u.id, u.username, u.role_slug, u.is_main_admin, u.avatar_path, u.bio, u.pm_allow, u.last_activity_at, u.is_ghost, u.created_at,
                    r.label AS role_label, r.level AS role_level, g.name AS group_name
             FROM {$u} u
             LEFT JOIN {$r} r ON r.slug = u.role_slug
             LEFT JOIN {$g} g ON g.id = u.group_id
             WHERE u.status = 1 AND (u.is_main_admin = 1 OR u.role_slug IN ('mainadmin', 'admin', 'supermod', 'mod'))
             ORDER BY u.is_main_admin DESC, r.level DESC, u.username ASC"
        );
    }
}
