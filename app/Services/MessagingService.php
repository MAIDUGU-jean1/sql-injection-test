<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Buyer-Seller direct messaging service with participant authorization checks.
 */
final class MessagingService
{
    public function __construct(
        private readonly PDO $db,
        private readonly NotificationService $notifications
    ) {
    }

    public function startOrGetConversation(int $initiatorId, int $recipientId, ?int $productId, string $subject): int
    {
        if ($initiatorId === $recipientId) {
            throw new \InvalidArgumentException('Cannot open a conversation with yourself.');
        }

        $sql = 'SELECT c.id
                FROM conversations c
                INNER JOIN conversation_participants p1 ON p1.conversation_id = c.id AND p1.user_id = :u1
                INNER JOIN conversation_participants p2 ON p2.conversation_id = c.id AND p2.user_id = :u2
                WHERE ' . ($productId ? 'c.product_id = :pid' : 'c.product_id IS NULL') . '
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $params = [':u1' => $initiatorId, ':u2' => $recipientId];
        if ($productId) {
            $params[':pid'] = $productId;
        }
        $stmt->execute($params);
        $existing = $stmt->fetchColumn();
        if ($existing) {
            return (int) $existing;
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO conversations (product_id, subject, last_message_at, created_at)
                 VALUES (:pid, :subj, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            )->execute([
                ':pid' => $productId,
                ':subj' => substr(trim($subject) ?: 'Marketplace Inquiry', 0, 180),
            ]);
            $convId = (int) $this->db->lastInsertId();

            $pStmt = $this->db->prepare('INSERT INTO conversation_participants (conversation_id, user_id, last_read_at) VALUES (:cid, :uid, UTC_TIMESTAMP())');
            $pStmt->execute([':cid' => $convId, ':uid' => $initiatorId]);
            $pStmt->execute([':cid' => $convId, ':uid' => $recipientId]);

            $this->db->commit();
            return $convId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function sendMessage(int $conversationId, int $senderId, string $body): bool
    {
        $cleanBody = trim($body);
        if ($cleanBody === '' || !$this->isParticipant($conversationId, $senderId)) {
            return false;
        }

        $this->db->prepare(
            'INSERT INTO messages (conversation_id, sender_id, body, is_read, created_at)
             VALUES (:cid, :sid, :body, 0, UTC_TIMESTAMP())'
        )->execute([
            ':cid' => $conversationId,
            ':sid' => $senderId,
            ':body' => $cleanBody,
        ]);

        $this->db->prepare('UPDATE conversations SET last_message_at = UTC_TIMESTAMP() WHERE id = :cid')
            ->execute([':cid' => $conversationId]);

        $otherStmt = $this->db->prepare(
            'SELECT user_id FROM conversation_participants WHERE conversation_id = :cid AND user_id != :sid'
        );
        $otherStmt->execute([':cid' => $conversationId, ':sid' => $senderId]);
        foreach ($otherStmt->fetchAll() as $row) {
            $this->notifications->notify(
                (int) $row['user_id'],
                'new_message',
                'New Marketplace Message',
                substr($cleanBody, 0, 120),
                '/messages?c=' . $conversationId
            );
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getInbox(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, p.name AS product_name,
                    (SELECT u.name FROM conversation_participants cp2
                     INNER JOIN users u ON u.id = cp2.user_id
                     WHERE cp2.conversation_id = c.id AND cp2.user_id != :uid1 LIMIT 1) AS peer_name,
                    (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id != :uid2 AND m.is_read = 0) AS unread_count
             FROM conversations c
             INNER JOIN conversation_participants cp ON cp.conversation_id = c.id AND cp.user_id = :uid3
             LEFT JOIN products p ON p.id = c.product_id
             ORDER BY c.last_message_at DESC'
        );
        $stmt->execute([':uid1' => $userId, ':uid2' => $userId, ':uid3' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array{conversation: array<string, mixed>, messages: array<int, array<string, mixed>>}|null
     */
    public function getConversationThread(int $conversationId, int $userId): ?array
    {
        if (!$this->isParticipant($conversationId, $userId)) {
            return null;
        }

        $cStmt = $this->db->prepare(
            'SELECT c.*, p.name AS product_name, p.slug AS product_slug
             FROM conversations c
             LEFT JOIN products p ON p.id = c.product_id
             WHERE c.id = :cid LIMIT 1'
        );
        $cStmt->execute([':cid' => $conversationId]);
        $conv = $cStmt->fetch();
        if (!$conv) {
            return null;
        }

        $this->db->prepare(
            'UPDATE messages SET is_read = 1, read_at = UTC_TIMESTAMP()
             WHERE conversation_id = :cid AND sender_id != :uid AND is_read = 0'
        )->execute([':cid' => $conversationId, ':uid' => $userId]);

        $mStmt = $this->db->prepare(
            'SELECT m.*, u.name AS sender_name
             FROM messages m
             INNER JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = :cid
             ORDER BY m.created_at ASC, m.id ASC'
        );
        $mStmt->execute([':cid' => $conversationId]);

        return [
            'conversation' => $conv,
            'messages' => $mStmt->fetchAll(),
        ];
    }

    public function isParticipant(int $conversationId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM conversation_participants WHERE conversation_id = :cid AND user_id = :uid LIMIT 1'
        );
        $stmt->execute([':cid' => $conversationId, ':uid' => $userId]);
        return (bool) $stmt->fetchColumn();
    }
}

