<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Authenticated User domain model with attached roles and permissions.
 */
final class User
{
    /**
     * @param string[] $roles
     * @param string[] $permissions
     */
    public function __construct(
        public readonly int $id,
        public string $name,
        public string $email,
        public string $status = 'active',
        public bool $emailVerified = false,
        public ?string $phone = null,
        public ?string $avatarPath = null,
        public ?string $bio = null,
        public ?string $lastLoginAt = null,
        public array $roles = [],
        public array $permissions = [],
        public ?int $sellerProfileId = null,
        public ?string $sellerApprovalStatus = null,
        public ?string $storeName = null,
    ) {
    }

    public function hasRole(string $roleSlug): bool
    {
        return in_array($roleSlug, $this->roles, true);
    }

    /**
     * @param string[] $roleSlugs
     */
    public function hasAnyRole(array $roleSlugs): bool
    {
        foreach ($roleSlugs as $slug) {
            if ($this->hasRole($slug)) {
                return true;
            }
        }
        return false;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }
        return in_array($permissionSlug, $this->permissions, true);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function primaryRole(): string
    {
        foreach (['super_admin', 'admin', 'seller', 'buyer'] as $priority) {
            if ($this->hasRole($priority)) {
                return $priority;
            }
        }
        return $this->roles[0] ?? 'buyer';
    }

    public function primaryRoleLabel(): string
    {
        return match ($this->primaryRole()) {
            'super_admin' => 'Super Admin',
            'admin' => 'Administrator',
            'seller' => 'Seller',
            default => 'Buyer',
        };
    }
}

