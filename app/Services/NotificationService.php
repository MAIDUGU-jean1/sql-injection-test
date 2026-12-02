<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

final class NotificationService
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function notify(int $userId, string $type, string $title, string $message, ?string $linkUrl = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notifications (user_id, type, title, message, link_url, is_read, created_at)
             VALUES (:uid, :type, :title, :msg, :link, 0, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':type' => substr($type, 0, 60),
            ':title' => substr($title, 0, 150),
            ':msg' => substr($message, 0, 300),
            ':link' => $linkUrl,
        ]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(int $userId, int $limit = 40): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC, id DESC LIMIT :lim'
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function markRead(int $notificationId, int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $notificationId, ':uid' => $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
    }
}

