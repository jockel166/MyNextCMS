<?php
declare(strict_types=1);

namespace MyNextCMS\Models;

use InvalidArgumentException;
use MyNextCMS\Core\Database;
use MyNextCMS\Services\AttachmentUploader;

/**
 * PN-Center-Model (Private Nachrichten mit Posteingang/Postausgang, Soft-Delete & Anhängen).
 */
final class PrivateMessage
{
    public function __construct(
        private readonly Database $db
    ) {
    }

    public function countUnread(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        return (int)($this->db->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->db->table('private_messages')
            . ' WHERE recipient_id = ? AND deleted_by_recipient = 0 AND is_read = 0',
            [$userId]
        ) ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function listInbox(int $userId, int $limit = 50): array
    {
        $pm = $this->db->table('private_messages');
        $u = $this->db->table('users');

        return $this->db->fetchAll(
            "SELECT pm.*, u.username AS partner_username, u.role_slug AS partner_role_slug,
                    u.is_main_admin AS partner_is_main_admin
             FROM {$pm} pm
             LEFT JOIN {$u} u ON u.id = pm.sender_id
             WHERE pm.recipient_id = ? AND pm.deleted_by_recipient = 0
             ORDER BY pm.created_at DESC, pm.id DESC
             LIMIT ?",
            [$userId, max(1, min(100, $limit))]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listOutbox(int $userId, int $limit = 50): array
    {
        $pm = $this->db->table('private_messages');
        $u = $this->db->table('users');

        return $this->db->fetchAll(
            "SELECT pm.*, u.username AS partner_username, u.role_slug AS partner_role_slug,
                    u.is_main_admin AS partner_is_main_admin
             FROM {$pm} pm
             LEFT JOIN {$u} u ON u.id = pm.recipient_id
             WHERE pm.sender_id = ? AND pm.deleted_by_sender = 0
             ORDER BY pm.created_at DESC, pm.id DESC
             LIMIT ?",
            [$userId, max(1, min(100, $limit))]
        );
    }

    /**
     * Lädt eine Nachricht nur dann, wenn $userId Sender oder Empfänger ist (strikte Privatsphäre!).
     *
     * @return array<string, mixed>|null
     */
    public function findForUser(int $messageId, int $userId): ?array
    {
        if ($messageId <= 0 || $userId <= 0) {
            return null;
        }

        $pm = $this->db->table('private_messages');
        $u = $this->db->table('users');

        $row = $this->db->fetchOne(
            "SELECT pm.*,
                    us.username AS sender_username, us.role_slug AS sender_role_slug, us.is_main_admin AS sender_is_main_admin,
                    ur.username AS recipient_username, ur.role_slug AS recipient_role_slug, ur.is_main_admin AS recipient_is_main_admin
             FROM {$pm} pm
             LEFT JOIN {$u} us ON us.id = pm.sender_id
             LEFT JOIN {$u} ur ON ur.id = pm.recipient_id
             WHERE pm.id = ? LIMIT 1",
            [$messageId]
        );

        if ($row === null) {
            return null;
        }

        $isSender = (int)$row['sender_id'] === $userId && empty($row['deleted_by_sender']);
        $isRecipient = (int)$row['recipient_id'] === $userId && empty($row['deleted_by_recipient']);
        if (!$isSender && !$isRecipient) {
            return null;
        }

        return $row;
    }

    public function send(int $senderId, int $recipientId, string $subject, string $body): int
    {
        if ($senderId <= 0 || $recipientId <= 0) {
            throw new InvalidArgumentException('Ungültiger Absender oder Empfänger.');
        }
        if ($senderId === $recipientId) {
            throw new InvalidArgumentException('Sie können keine Nachricht an sich selbst senden.');
        }

        $cleanSubj = trim($subject);
        $cleanBody = trim($body);
        if ($cleanSubj === '' || mb_strlen($cleanSubj) > 180) {
            throw new InvalidArgumentException('Der Betreff muss 1–180 Zeichen lang sein.');
        }
        if ($cleanBody === '' || mb_strlen($cleanBody) > 12000) {
            throw new InvalidArgumentException('Die Nachricht muss 1–12.000 Zeichen lang sein.');
        }

        return $this->db->insert('private_messages', [
            'sender_id' => $senderId,
            'recipient_id' => $recipientId,
            'subject' => $cleanSubj,
            'body' => $cleanBody,
            'is_read' => 0,
            'read_at' => 0,
            'deleted_by_sender' => 0,
            'deleted_by_recipient' => 0,
            'created_at' => time(),
        ]);
    }

    public function markAsRead(int $messageId, int $recipientId): void
    {
        $this->db->execute(
            'UPDATE ' . $this->db->table('private_messages')
            . ' SET is_read = 1, read_at = ? WHERE id = ? AND recipient_id = ? AND is_read = 0',
            [time(), $messageId, $recipientId]
        );
    }

    public function deleteForUser(int $messageId, int $userId, ?AttachmentUploader $uploader = null): bool
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('private_messages') . ' WHERE id = ? LIMIT 1',
            [$messageId]
        );
        if ($row === null) {
            return false;
        }

        $delSender = !empty($row['deleted_by_sender']);
        $delRecip = !empty($row['deleted_by_recipient']);
        $changed = false;

        if ((int)$row['sender_id'] === $userId) {
            $delSender = true;
            $changed = true;
        }
        if ((int)$row['recipient_id'] === $userId) {
            $delRecip = true;
            $changed = true;
        }
        if (!$changed) {
            return false;
        }

        if ($delSender && $delRecip) {
            $atts = $this->listAttachments($messageId);
            foreach ($atts as $att) {
                if ($uploader !== null) {
                    $uploader->deleteAttachment((int)$att['id']);
                } else {
                    $this->db->delete('attachments', ['id' => (int)$att['id']]);
                }
            }
            $this->db->delete('private_messages', ['id' => $messageId]);
        } else {
            $this->db->update('private_messages', [
                'deleted_by_sender' => $delSender ? 1 : 0,
                'deleted_by_recipient' => $delRecip ? 1 : 0,
            ], ['id' => $messageId]);
        }

        return true;
    }

    /** @return list<array<string, mixed>> */
    public function listAttachments(int $messageId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('attachments') . ' WHERE scope = ? AND target_id = ? ORDER BY id ASC',
            ['pm', $messageId]
        );
    }
}
