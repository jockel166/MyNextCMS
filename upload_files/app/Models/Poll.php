<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;

/**
 * Eigenständiges Portal-Umfragen-Model (mnc_polls, mnc_poll_options, mnc_poll_votes).
 */
final class Poll
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listAll(int $viewerId = 0, string $clientIp = ''): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('polls') . ' ORDER BY is_active DESC, created_at DESC, id DESC'
        );
        $out = [];
        foreach ($rows as $row) {
            $out[] = $this->hydratePoll($row, $viewerId, $clientIp);
        }
        return $out;
    }

    /** @return array<string, mixed>|null */
    public function latestActive(int $viewerId = 0, string $clientIp = ''): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('polls') . ' WHERE is_active = 1 ORDER BY created_at DESC, id DESC LIMIT 1'
        );
        return $row !== null ? $this->hydratePoll($row, $viewerId, $clientIp) : null;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id, int $viewerId = 0, string $clientIp = ''): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('polls') . ' WHERE id = ? LIMIT 1', [$id]);
        return $row !== null ? $this->hydratePoll($row, $viewerId, $clientIp) : null;
    }

    /**
     * @param list<string> $options
     */
    public function create(
        string $question,
        array $options,
        bool $allowMultiple = false,
        string $minRole = 'guest',
        bool $isActive = true,
        int $endsAt = 0,
        string $description = '',
        int $startsAt = 0,
        int $maxVotes = 0,
        bool $hideResults = false,
        bool $allowComments = true
    ): int {
        $cleanQ = trim($question);
        if ($cleanQ === '' || mb_strlen($cleanQ) > 255) {
            throw new InvalidArgumentException('Die Umfrage-Frage muss 1–255 Zeichen lang sein.');
        }

        $cleanOpts = [];
        foreach ($options as $opt) {
            $o = trim($opt);
            if ($o !== '') {
                $cleanOpts[] = mb_substr($o, 0, 160);
            }
        }
        if (count($cleanOpts) < 2) {
            throw new InvalidArgumentException('Bitte geben Sie mindestens 2 Antwortmöglichkeiten an.');
        }

        $pollId = $this->db->insert('polls', [
            'question' => $cleanQ,
            'description' => trim($description),
            'allow_multiple' => $allowMultiple ? 1 : 0,
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'starts_at' => max(0, $startsAt),
            'ends_at' => max(0, $endsAt),
            'max_votes' => max(0, $maxVotes),
            'allow_comments' => $allowComments ? 1 : 0,
            'hide_results' => $hideResults ? 1 : 0,
            'created_at' => time(),
        ]);

        foreach ($cleanOpts as $idx => $label) {
            $this->db->insert('poll_options', [
                'poll_id' => $pollId,
                'label' => $label,
                'votes_count' => 0,
                'sorting' => ($idx + 1) * 10,
            ]);
        }

        return $pollId;
    }

    /**
     * @param list<int> $optionIds
     * @return array{ok: bool, error?: string}
     */
    public function vote(int $pollId, array $optionIds, int $userId = 0, string $clientIp = ''): array
    {
        $poll = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('polls') . ' WHERE id = ? LIMIT 1', [$pollId]);
        if ($poll === null || empty($poll['is_active'])) {
            return ['ok' => false, 'error' => 'Diese Umfrage ist nicht mehr aktiv.'];
        }
        if ((int)($poll['starts_at'] ?? 0) > 0 && (int)$poll['starts_at'] > time()) {
            return ['ok' => false, 'error' => 'Diese Umfrage hat noch nicht begonnen.'];
        }
        if ((int)$poll['ends_at'] > 0 && (int)$poll['ends_at'] < time()) {
            return ['ok' => false, 'error' => 'Diese Umfrage ist bereits beendet.'];
        }
        $maxVotes = (int)($poll['max_votes'] ?? 0);
        if ($maxVotes > 0) {
            $curVotes = (int)($this->db->fetchValue('SELECT COALESCE(SUM(votes_count),0) FROM ' . $this->db->table('poll_options') . ' WHERE poll_id = ?', [$pollId]) ?? 0);
            if ($curVotes >= $maxVotes) {
                $this->db->update('polls', ['is_active' => 0], ['id' => $pollId]);
                return ['ok' => false, 'error' => 'Die maximale Stimmenzahl wurde erreicht.'];
            }
        }

        $ipHash = $clientIp !== '' ? hash('sha256', 'poll|' . $pollId . '|' . $clientIp) : '';
        if ($this->hasVoted($pollId, $userId, $ipHash)) {
            return ['ok' => false, 'error' => 'Sie haben bei dieser Umfrage bereits abgestimmt.'];
        }

        $validIds = array_values(array_unique(array_filter(array_map('intval', $optionIds), static fn(int $id): bool => $id > 0)));
        if ($validIds === []) {
            return ['ok' => false, 'error' => 'Bitte wählen Sie mindestens eine Option aus.'];
        }
        if (empty($poll['allow_multiple'])) {
            $validIds = [$validIds[0]];
        }

        $optTable = $this->db->table('poll_options');
        $votedAny = false;
        foreach ($validIds as $optId) {
            $exists = $this->db->fetchValue("SELECT id FROM {$optTable} WHERE id = ? AND poll_id = ? LIMIT 1", [$optId, $pollId]);
            if ($exists !== null) {
                $this->db->insert('poll_votes', [
                    'poll_id' => $pollId,
                    'option_id' => $optId,
                    'user_id' => max(0, $userId),
                    'ip_hash' => $ipHash,
                    'created_at' => time(),
                ]);
                $this->db->execute("UPDATE {$optTable} SET votes_count = votes_count + 1 WHERE id = ?", [$optId]);
                $votedAny = true;
            }
        }

        return $votedAny ? ['ok' => true] : ['ok' => false, 'error' => 'Ungültige Auswahl.'];
    }

    /**
     * Aktualisiert eine bestehende Portal-Umfrage (Frage, Optionen, Mehrfachauswahl, Rolle, Ablaufzeit, Status).
     *
     * @param list<string> $options
     */
    public function update(
        int $id,
        string $question,
        array $options,
        bool $allowMultiple = false,
        string $minRole = 'guest',
        bool $isActive = true,
        int $endsAt = 0,
        string $description = '',
        int $startsAt = 0,
        int $maxVotes = 0,
        bool $hideResults = false,
        bool $allowComments = true
    ): bool {
        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }
        $cleanQ = trim($question);
        if ($cleanQ === '' || mb_strlen($cleanQ) > 255) {
            throw new InvalidArgumentException('Die Umfrage-Frage muss 1–255 Zeichen lang sein.');
        }

        $cleanOpts = [];
        foreach ($options as $opt) {
            $o = trim($opt);
            if ($o !== '') {
                $cleanOpts[] = mb_substr($o, 0, 160);
            }
        }
        if (count($cleanOpts) < 2) {
            throw new InvalidArgumentException('Bitte geben Sie mindestens 2 Antwortmöglichkeiten an.');
        }

        $this->db->update('polls', [
            'question' => $cleanQ,
            'description' => trim($description),
            'allow_multiple' => $allowMultiple ? 1 : 0,
            'min_role' => $minRole,
            'is_active' => $isActive ? 1 : 0,
            'starts_at' => max(0, $startsAt),
            'ends_at' => max(0, $endsAt),
            'max_votes' => max(0, $maxVotes),
            'allow_comments' => $allowComments ? 1 : 0,
            'hide_results' => $hideResults ? 1 : 0,
        ], ['id' => $id]);

        // Vorhandene Optionen nach Position aktualisieren, neue ergänzen, überschüssige entfernen
        $existingOpts = $existing['options'] ?? [];
        foreach ($cleanOpts as $idx => $label) {
            if (isset($existingOpts[$idx])) {
                $this->db->update('poll_options', [
                    'label' => $label,
                    'sorting' => ($idx + 1) * 10,
                ], ['id' => (int)$existingOpts[$idx]['id']]);
            } else {
                $this->db->insert('poll_options', [
                    'poll_id' => $id,
                    'label' => $label,
                    'votes_count' => 0,
                    'sorting' => ($idx + 1) * 10,
                ]);
            }
        }
        if (count($existingOpts) > count($cleanOpts)) {
            for ($j = count($cleanOpts); $j < count($existingOpts); $j++) {
                $oid = (int)$existingOpts[$j]['id'];
                $this->db->delete('poll_votes', ['option_id' => $oid]);
                $this->db->delete('poll_options', ['id' => $oid]);
            }
        }

        return true;
    }

    public function resetVotes(int $id): bool
    {
        if ($this->findById($id) === null) {
            return false;
        }
        $this->db->delete('poll_votes', ['poll_id' => $id]);
        $this->db->update('poll_options', ['votes_count' => 0], ['poll_id' => $id]);
        return true;
    }

    public function toggleActive(int $id): bool
    {
        $row = $this->db->fetchOne('SELECT is_active FROM ' . $this->db->table('polls') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            return false;
        }
        return $this->db->update('polls', ['is_active' => empty($row['is_active']) ? 1 : 0], ['id' => $id]) > 0;
    }

    public function delete(int $id): bool
    {
        $this->db->delete('poll_votes', ['poll_id' => $id]);
        $this->db->delete('poll_options', ['poll_id' => $id]);
        return $this->db->delete('polls', ['id' => $id]) > 0;
    }

    private function hasVoted(int $pollId, int $userId, string $ipHash): bool
    {
        $table = $this->db->table('poll_votes');
        if ($userId > 0) {
            $found = $this->db->fetchValue("SELECT 1 FROM {$table} WHERE poll_id = ? AND user_id = ? LIMIT 1", [$pollId, $userId]);
            if ($found !== null) {
                return true;
            }
        }
        if ($ipHash !== '') {
            $found = $this->db->fetchValue("SELECT 1 FROM {$table} WHERE poll_id = ? AND ip_hash = ? LIMIT 1", [$pollId, $ipHash]);
            if ($found !== null) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydratePoll(array $row, int $viewerId, string $clientIp): array
    {
        $pollId = (int)$row['id'];
        $options = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('poll_options') . ' WHERE poll_id = ? ORDER BY sorting ASC, id ASC',
            [$pollId]
        );
        $total = 0;
        foreach ($options as $o) {
            $total += (int)$o['votes_count'];
        }
        $ipHash = $clientIp !== '' ? hash('sha256', 'poll|' . $pollId . '|' . $clientIp) : '';

        $row['options'] = $options;
        $row['total_votes'] = $total;
        $row['has_voted'] = $this->hasVoted($pollId, $viewerId, $ipHash);
        return $row;
    }
}
