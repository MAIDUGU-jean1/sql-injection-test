<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use PDO;

/**
 * Role-Based Access Control (RBAC) loader and permission manager.
 */
final class RbacService
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function getUserWithRoles(int $userId): ?User
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.name, u.email, u.status, u.email_verified, u.phone, u.avatar_path, u.bio, u.last_login_at,
                    sp.id AS seller_profile_id, sp.approval_status AS seller_approval_status, sp.store_name
             FROM users u
             LEFT JOIN seller_profiles sp ON sp.user_id = u.id
             WHERE u.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $roleStmt = $this->db->prepare(
            'SELECT r.slug
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id'
        );
        $roleStmt->execute([':user_id' => $userId]);
        $roles = array_column($roleStmt->fetchAll(), 'slug');

        $permStmt = $this->db->prepare(
            'SELECT DISTINCT p.slug
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = :user_id'
        );
        $permStmt->execute([':user_id' => $userId]);
        $permissions = array_column($permStmt->fetchAll(), 'slug');

        return new User(
            id: (int) $row['id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            status: (string) $row['status'],
            emailVerified: (bool) $row['email_verified'],
            phone: $row['phone'] !== null ? (string) $row['phone'] : null,
            avatarPath: $row['avatar_path'] !== null ? (string) $row['avatar_path'] : null,
            bio: $row['bio'] !== null ? (string) $row['bio'] : null,
            lastLoginAt: $row['last_login_at'] !== null ? (string) $row['last_login_at'] : null,
            roles: $roles,
            permissions: $permissions,
            sellerProfileId: $row['seller_profile_id'] !== null ? (int) $row['seller_profile_id'] : null,
            sellerApprovalStatus: $row['seller_approval_status'] !== null ? (string) $row['seller_approval_status'] : null,
            storeName: $row['store_name'] !== null ? (string) $row['store_name'] : null,
        );
    }

    public function assignRoleBySlug(int $userId, string $roleSlug, ?int $assignedBy = null): void
    {
        $stmt = $this->db->prepare('SELECT id FROM roles WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $roleSlug]);
        $roleId = $stmt->fetchColumn();

        if (!$roleId && isset(self::SYSTEM_ROLES[$roleSlug])) {
            $this->ensureSystemRoles();
            $stmt->execute([':slug' => $roleSlug]);
            $roleId = $stmt->fetchColumn();
        }

        if (!$roleId) {
            throw new \InvalidArgumentException('Unknown role: ' . $roleSlug);
        }

        $ins = $this->db->prepare(
            'INSERT IGNORE INTO user_roles (user_id, role_id, assigned_by) VALUES (:user_id, :role_id, :assigned_by)'
        );
        $ins->execute([
            ':user_id' => $userId,
            ':role_id' => (int) $roleId,
            ':assigned_by' => $assignedBy,
        ]);
    }

    /** @var array<string, array{id: int, name: string, description: string}> */
    private const SYSTEM_ROLES = [
        'super_admin' => ['id' => 1, 'name' => 'Super Administrator', 'description' => 'Unrestricted platform owner with security, role, and backup control.'],
        'admin' => ['id' => 2, 'name' => 'Administrator', 'description' => 'Marketplace supervisor handling moderation, users, orders, and forensics.'],
        'seller' => ['id' => 3, 'name' => 'Seller', 'description' => 'Verified merchant managing storefronts, inventory, and order fulfillment.'],
        'buyer' => ['id' => 4, 'name' => 'Buyer', 'description' => 'Marketplace customer browsing products, ordering, and earning rewards.'],
    ];

    private function ensureSystemRoles(): void
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO roles (id, slug, name, description, is_system) VALUES (:id, :slug, :name, :desc, 1)'
        );
        foreach (self::SYSTEM_ROLES as $slug => $meta) {
            $stmt->execute([
                ':id' => $meta['id'],
                ':slug' => $slug,
                ':name' => $meta['name'],
                ':desc' => $meta['description'],
            ]);
        }
    }

    public function replaceUserRole(int $userId, string $roleSlug, ?int $assignedBy = null): void
    {
        $this->db->prepare('DELETE FROM user_roles WHERE user_id = :user_id')->execute([':user_id' => $userId]);
        $this->assignRoleBySlug($userId, $roleSlug, $assignedBy);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allRolesWithPermissions(): array
    {
        $roles = $this->db->query('SELECT * FROM roles ORDER BY id ASC')->fetchAll();
        $stmt = $this->db->prepare(
            'SELECT p.id, p.slug, p.name, p.module
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = :role_id
             ORDER BY p.module, p.id'
        );
        foreach ($roles as &$role) {
            $stmt->execute([':role_id' => (int) $role['id']]);
            $role['permissions'] = $stmt->fetchAll();
        }
        return $roles;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allPermissions(): array
    {
        return $this->db->query('SELECT * FROM permissions ORDER BY module, id')->fetchAll();
    }

    /**
     * @param int[] $permissionIds
     */
    public function syncRolePermissions(int $roleId, array $permissionIds): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM role_permissions WHERE role_id = :rid')->execute([':rid' => $roleId]);
            $ins = $this->db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (:rid, :pid)');
            foreach ($permissionIds as $pid) {
                $ins->execute([':rid' => $roleId, ':pid' => (int) $pid]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}

