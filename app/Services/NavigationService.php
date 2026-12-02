<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\User;

/**
 * Role-adaptive navigation builder for the shared dashboard layout.
 * Ensures Buyer, Seller, Admin, and Super Admin share one cohesive shell
 * while rendering strictly authorized links.
 */
final class NavigationService
{
    /**
     * @return array<int, array{section: string, items: array<int, array{label: string, url: string, icon: string, badge?: string}>}>
     */
    public static function dashboardMenu(User $user, bool $labEnabled = false): array
    {
        $sections = [];

        if ($user->hasRole('buyer') && !$user->hasRole('seller') && !$user->hasRole('admin') && !$user->hasRole('super_admin')) {
            $sections[] = [
                'section' => 'Buyer Workspace',
                'items' => [
                    ['label' => 'Overview', 'url' => '/buyer', 'icon' => 'layout-dashboard'],
                    ['label' => 'My Orders', 'url' => '/buyer/orders', 'icon' => 'package'],
                    ['label' => 'Shopping Cart', 'url' => '/cart', 'icon' => 'shopping-cart'],
                    ['label' => 'Wishlist', 'url' => '/buyer/wishlist', 'icon' => 'heart'],
                    ['label' => 'Messages', 'url' => '/messages', 'icon' => 'message-square'],
                    ['label' => 'Loyalty & Rewards', 'url' => '/buyer/loyalty', 'icon' => 'award'],
                    ['label' => 'Referrals', 'url' => '/buyer/referrals', 'icon' => 'users'],
                    ['label' => 'My Reviews', 'url' => '/buyer/reviews', 'icon' => 'star'],
                ],
            ];
        }

        if ($user->hasRole('seller')) {
            $sections[] = [
                'section' => 'Seller Studio',
                'items' => [
                    ['label' => 'Overview', 'url' => '/seller', 'icon' => 'layout-dashboard'],
                    ['label' => 'Products', 'url' => '/seller/products', 'icon' => 'box'],
                    ['label' => 'Inventory', 'url' => '/seller/inventory', 'icon' => 'layers'],
                    ['label' => 'Orders', 'url' => '/seller/orders', 'icon' => 'truck'],
                    ['label' => 'Customers', 'url' => '/seller/customers', 'icon' => 'users'],
                    ['label' => 'Messages', 'url' => '/messages', 'icon' => 'message-square'],
                    ['label' => 'Reviews', 'url' => '/seller/reviews', 'icon' => 'star'],
                    ['label' => 'Discounts', 'url' => '/seller/discounts', 'icon' => 'percent'],
                    ['label' => 'Analytics', 'url' => '/seller/analytics', 'icon' => 'bar-chart-3'],
                    ['label' => 'Storefront Settings', 'url' => '/seller/storefront', 'icon' => 'store'],
                ],
            ];
        }

        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            $sections[] = [
                'section' => 'Administration',
                'items' => [
                    ['label' => 'Admin Overview', 'url' => '/admin', 'icon' => 'shield'],
                    ['label' => 'Users', 'url' => '/admin/users', 'icon' => 'users'],
                    ['label' => 'Seller Approvals', 'url' => '/admin/sellers', 'icon' => 'store'],
                    ['label' => 'Categories', 'url' => '/admin/categories', 'icon' => 'folder-tree'],
                    ['label' => 'Products', 'url' => '/admin/products', 'icon' => 'box'],
                    ['label' => 'Orders & Payments', 'url' => '/admin/orders', 'icon' => 'credit-card'],
                    ['label' => 'Reviews Moderation', 'url' => '/admin/reviews', 'icon' => 'message-circle'],
                    ['label' => 'Campaigns', 'url' => '/admin/campaigns', 'icon' => 'megaphone'],
                    ['label' => 'Support Tickets', 'url' => '/admin/tickets', 'icon' => 'life-buoy'],
                    ['label' => 'Reports', 'url' => '/admin/reports', 'icon' => 'file-bar-chart'],
                ],
            ];

            $sections[] = [
                'section' => 'Digital Forensics',
                'items' => [
                    ['label' => 'Forensics Center', 'url' => '/forensics', 'icon' => 'search-check'],
                    ['label' => 'Security Events', 'url' => '/forensics/events', 'icon' => 'activity'],
                    ['label' => 'Incidents & Cases', 'url' => '/forensics/incidents', 'icon' => 'alert-triangle'],
                    ['label' => 'Evidence Exports', 'url' => '/forensics/exports', 'icon' => 'file-check-2'],
                ],
            ];
        }

        if ($user->hasRole('super_admin')) {
            $sections[] = [
                'section' => 'Super Admin Control',
                'items' => [
                    ['label' => 'Owner Console', 'url' => '/super-admin', 'icon' => 'crown'],
                    ['label' => 'Administrators', 'url' => '/super-admin/admins', 'icon' => 'user-cog'],
                    ['label' => 'Roles & Permissions', 'url' => '/super-admin/roles', 'icon' => 'key-round'],
                    ['label' => 'Platform Settings', 'url' => '/super-admin/settings', 'icon' => 'sliders-horizontal'],
                    ['label' => 'Security Config', 'url' => '/super-admin/security', 'icon' => 'lock'],
                    ['label' => 'Database Backups', 'url' => '/super-admin/backups', 'icon' => 'database-backup'],
                ],
            ];
        }

        $accountItems = [
            ['label' => 'Notifications', 'url' => '/notifications', 'icon' => 'bell'],
            ['label' => 'Profile & Security', 'url' => '/account/profile', 'icon' => 'user-circle'],
            ['label' => 'Support Tickets', 'url' => '/account/tickets', 'icon' => 'help-circle'],
        ];
        if ($labEnabled) {
            $accountItems[] = ['label' => 'Security Lab', 'url' => '/lab', 'icon' => 'flask-conical', 'badge' => 'LAB'];
        }
        $accountItems[] = ['label' => 'Storefront Home', 'url' => '/', 'icon' => 'external-link'];

        $sections[] = [
            'section' => 'Account & Training',
            'items' => $accountItems,
        ];

        return $sections;
    }
}

