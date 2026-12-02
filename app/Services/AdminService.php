<?php
declare(strict_types=1);

namespace App\Services;

use App\Security\PasswordHasher;
use PDO;

/**
 * Administrative and Super-Administrative governance service.
 */
final class AdminService
{
    public function __construct(
        private readonly PDO $db,
        private readonly ForensicsService $forensics,
        private readonly NotificationService $notifications,
        private readonly RbacService $rbac
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listUsers(?string $roleFilter = null, ?string $search = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($roleFilter !== null && $roleFilter !== '') {
            $where[] = 'r.slug = :rslug';
            $params[':rslug'] = $roleFilter;
        }
        if ($search !== null && trim($search) !== '') {
            $where[] = '(u.name LIKE :q1 OR u.email LIKE :q2)';
            $like = '%' . trim($search) . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }

        $sql = 'SELECT u.*, GROUP_CONCAT(r.slug ORDER BY r.id SEPARATOR ",") AS role_slugs
                FROM users u
                LEFT JOIN user_roles ur ON ur.user_id = u.id
                LEFT JOIN roles r ON r.id = ur.role_id
                WHERE ' . implode(' AND ', $where) . '
                GROUP BY u.id
                ORDER BY u.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateUserStatus(int $targetUserId, string $status, int $actorId, string $ip): bool
    {
        if (!in_array($status, ['active', 'suspended'], true) || $targetUserId === $actorId) {
            return false;
        }
        $this->db->prepare('UPDATE users SET status = :s WHERE id = :id')
            ->execute([':s' => $status, ':id' => $targetUserId]);

        if ($status === 'suspended') {
            $this->db->prepare('UPDATE user_sessions SET is_active = 0, revoked_at = UTC_TIMESTAMP() WHERE user_id = :uid')
                ->execute([':uid' => $targetUserId]);
        }

        $this->logAdminAction($actorId, 'user.status_' . $status, 'user', (string) $targetUserId, "Status set to {$status}", $ip);
        $this->forensics->recordEvent(
            $status === 'suspended' ? 'account_suspended' : 'account_reactivated',
            $status === 'suspended' ? 'medium' : 'info',
            "Administrator #{$actorId} set user #{$targetUserId} status to {$status}",
            ['user_id' => $actorId, 'ip' => $ip, 'object_type' => 'user', 'object_id' => (string) $targetUserId, 'investigation_status' => 'benign']
        );
        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSellers(): array
    {
        return $this->db->query(
            'SELECT sp.*, u.name AS owner_name, u.email AS owner_email, u.status AS user_status,
                    (SELECT COUNT(*) FROM products p WHERE p.seller_id = sp.id) AS product_count
             FROM seller_profiles sp
             INNER JOIN users u ON u.id = sp.user_id
             ORDER BY FIELD(sp.approval_status, "pending", "approved", "suspended", "rejected"), sp.created_at DESC'
        )->fetchAll();
    }

    public function updateSellerApproval(int $sellerId, string $status, int $adminId, string $ip): bool
    {
        if (!in_array($status, ['approved', 'rejected', 'suspended'], true)) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT user_id, store_name FROM seller_profiles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $sellerId]);
        $seller = $stmt->fetch();
        if (!$seller) {
            return false;
        }

        $this->db->prepare(
            'UPDATE seller_profiles SET approval_status = :s, approved_by = :aid, approved_at = UTC_TIMESTAMP() WHERE id = :id'
        )->execute([':s' => $status, ':aid' => $adminId, ':id' => $sellerId]);

        $this->notifications->notify(
            (int) $seller['user_id'],
            'seller_approval',
            'Storefront Status: ' . ucfirst($status),
            "Your storefront \"{$seller['store_name']}\" has been {$status}.",
            '/seller'
        );
        $this->logAdminAction($adminId, 'seller.' . $status, 'seller_profile', (string) $sellerId, $seller['store_name'], $ip);
        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllProducts(): array
    {
        return $this->db->query(
            'SELECT p.*, c.name AS category_name, sp.store_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             ORDER BY p.created_at DESC'
        )->fetchAll();
    }

    public function moderateProduct(int $productId, string $status, bool $featured, int $adminId, string $ip): void
    {
        if (!in_array($status, ['active', 'pending', 'rejected', 'archived'], true)) {
            return;
        }
        $this->db->prepare('UPDATE products SET status = :s, is_featured = :f WHERE id = :id')
            ->execute([':s' => $status, ':f' => $featured ? 1 : 0, ':id' => $productId]);
        $this->logAdminAction($adminId, 'product.moderate', 'product', (string) $productId, "status={$status},featured=" . ($featured ? '1' : '0'), $ip);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllOrders(): array
    {
        return $this->db->query(
            'SELECT o.*, u.name AS buyer_name, u.email AS buyer_email, p.transaction_reference, p.payment_method
             FROM orders o
             INNER JOIN users u ON u.id = o.buyer_id
             LEFT JOIN payments p ON p.order_id = o.id
             ORDER BY o.created_at DESC'
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listReviews(): array
    {
        return $this->db->query(
            'SELECT r.*, p.name AS product_name, u.name AS buyer_name
             FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             INNER JOIN users u ON u.id = r.buyer_id
             ORDER BY r.created_at DESC'
        )->fetchAll();
    }

    public function moderateReview(int $reviewId, string $status, int $adminId, string $ip): void
    {
        if (!in_array($status, ['approved', 'pending', 'rejected'], true)) {
            return;
        }
        $this->db->prepare('UPDATE reviews SET moderation_status = :s WHERE id = :id')
            ->execute([':s' => $status, ':id' => $reviewId]);
        $this->logAdminAction($adminId, 'review.moderate', 'review', (string) $reviewId, "status={$status}", $ip);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listTickets(): array
    {
        return $this->db->query(
            'SELECT st.*, u.name AS user_name, u.email AS user_email
             FROM support_tickets st
             INNER JOIN users u ON u.id = st.user_id
             ORDER BY FIELD(st.status, "open", "in_progress", "resolved", "closed"), st.created_at DESC'
        )->fetchAll();
    }

    public function updateTicket(int $ticketId, string $status, string $reply, int $adminId, string $ip): void
    {
        if (in_array($status, ['open', 'in_progress', 'resolved', 'closed'], true)) {
            $this->db->prepare('UPDATE support_tickets SET status = :s, assigned_admin_id = :aid WHERE id = :id')
                ->execute([':s' => $status, ':aid' => $adminId, ':id' => $ticketId]);
        }
        if (trim($reply) !== '') {
            $this->db->prepare('INSERT INTO ticket_messages (ticket_id, user_id, message, created_at) VALUES (:tid, :uid, :msg, UTC_TIMESTAMP())')
                ->execute([':tid' => $ticketId, ':uid' => $adminId, ':msg' => trim($reply)]);
        }
        $this->logAdminAction($adminId, 'ticket.updated', 'support_ticket', (string) $ticketId, "status={$status}", $ip);
    }

    /**
     * @return array<string, mixed>
     */
    public function createAdminAccount(string $name, string $email, string $password, int $superAdminId, string $ip): array
    {
        $errors = PasswordHasher::validateStrength($password);
        if ($errors !== []) {
            return ['ok' => false, 'message' => $errors[0]];
        }
        $email = strtolower(trim($email));
        $check = $this->db->prepare('SELECT id FROM users WHERE email = :e LIMIT 1');
        $check->execute([':e' => $email]);
        if ($check->fetch()) {
            return ['ok' => false, 'message' => 'Email address already exists.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO users (name, email, password_hash, status, email_verified, email_verified_at, created_at)
                 VALUES (:n, :e, :ph, "active", 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            )->execute([':n' => trim($name), ':e' => $email, ':ph' => PasswordHasher::hash($password)]);
            $uid = (int) $this->db->lastInsertId();
            $this->rbac->assignRoleBySlug($uid, 'admin', $superAdminId);

            $this->logAdminAction($superAdminId, 'superadmin.create_admin', 'user', (string) $uid, "Created admin {$email}", $ip);
            $this->forensics->recordEvent('admin_created', 'medium', "Super Admin #{$superAdminId} created Administrator {$email}", [
                'user_id' => $superAdminId,
                'ip' => $ip,
                'object_type' => 'user',
                'object_id' => (string) $uid,
                'investigation_status' => 'benign',
            ]);
            $this->db->commit();
            return ['ok' => true, 'message' => "Administrator {$email} created successfully."];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @return array<string, string>
     */
    public function getPlatformSettings(): array
    {
        $rows = $this->db->query('SELECT setting_key, setting_value FROM platform_settings ORDER BY setting_group, setting_key')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
        return $out;
    }

    /**
     * @param array<string, string> $settings
     */
    public function updatePlatformSettings(array $settings, int $superAdminId, string $ip): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO platform_settings (setting_key, setting_value, updated_by, updated_at)
             VALUES (:k, :v, :uid, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
        );
        foreach ($settings as $key => $val) {
            $stmt->execute([':k' => (string) $key, ':v' => trim((string) $val), ':uid' => $superAdminId]);
        }
        $this->logAdminAction($superAdminId, 'superadmin.settings_updated', 'platform_settings', 'bulk', json_encode(array_keys($settings)) ?: '', $ip);
    }

    public function logAdminAction(int $adminId, string $action, string $targetType, string $targetId, string $details, string $ip): void
    {
        $this->db->prepare(
            'INSERT INTO admin_activity_logs (admin_user_id, action, target_type, target_id, details, ip_address, created_at)
             VALUES (:aid, :act, :tt, :tid, :det, :ip, UTC_TIMESTAMP())'
        )->execute([
            ':aid' => $adminId,
            ':act' => $action,
            ':tt' => $targetType,
            ':tid' => $targetId,
            ':det' => $details,
            ':ip' => $ip,
        ]);
        $this->forensics->recordAudit($adminId, $action, $targetType, $targetId, ['details' => $details], $ip);
    }
}

