<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Provides buyer, seller, admin, and super-admin metrics and Chart.js datasets.
 */
final class AnalyticsService
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function buyerOverview(int $buyerId): array
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS spent FROM orders WHERE buyer_id = :bid AND status != "cancelled"');
        $stmt->execute([':bid' => $buyerId]);
        $ordStats = $stmt->fetch() ?: ['cnt' => 0, 'spent' => 0];

        $pendStmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE buyer_id = :bid AND status IN ("pending", "paid", "processing", "shipped")');
        $pendStmt->execute([':bid' => $buyerId]);

        $ptsStmt = $this->db->prepare('SELECT points_balance, tier FROM loyalty_accounts WHERE user_id = :bid LIMIT 1');
        $ptsStmt->execute([':bid' => $buyerId]);
        $loyalty = $ptsStmt->fetch() ?: ['points_balance' => 0, 'tier' => 'bronze'];

        $wlStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM wishlist_items wi INNER JOIN wishlists w ON w.id = wi.wishlist_id WHERE w.user_id = :bid'
        );
        $wlStmt->execute([':bid' => $buyerId]);

        $recentStmt = $this->db->prepare('SELECT * FROM orders WHERE buyer_id = :bid ORDER BY created_at DESC LIMIT 5');
        $recentStmt->execute([':bid' => $buyerId]);

        return [
            'orders_count' => (int) $ordStats['cnt'],
            'total_spent' => (float) $ordStats['spent'],
            'active_orders' => (int) $pendStmt->fetchColumn(),
            'points_balance' => (int) $loyalty['points_balance'],
            'loyalty_tier' => (string) $loyalty['tier'],
            'wishlist_count' => (int) $wlStmt->fetchColumn(),
            'recent_orders' => $recentStmt->fetchAll(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function sellerOverview(int $sellerId): array
    {
        $revStmt = $this->db->prepare(
            'SELECT COALESCE(SUM(oi.line_total), 0) AS revenue, COUNT(DISTINCT oi.order_id) AS orders_count, COALESCE(SUM(oi.quantity), 0) AS units_sold
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             WHERE oi.seller_id = :sid AND o.status != "cancelled"'
        );
        $revStmt->execute([':sid' => $sellerId]);
        $stats = $revStmt->fetch() ?: ['revenue' => 0, 'orders_count' => 0, 'units_sold' => 0];

        $prodStmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE seller_id = :sid AND status = "active"');
        $prodStmt->execute([':sid' => $sellerId]);

        $pendStmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT oi.order_id) FROM order_items oi WHERE oi.seller_id = :sid AND oi.fulfillment_status IN ("pending", "processing")'
        );
        $pendStmt->execute([':sid' => $sellerId]);

        $topStmt = $this->db->prepare(
            'SELECT id, name, slug, price, discount_price, quantity, sales_count, rating_avg
             FROM products WHERE seller_id = :sid ORDER BY sales_count DESC LIMIT 5'
        );
        $topStmt->execute([':sid' => $sellerId]);

        $chartStmt = $this->db->prepare(
            'SELECT DATE(o.created_at) AS day, SUM(oi.line_total) AS total
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             WHERE oi.seller_id = :sid AND o.status != "cancelled"
             GROUP BY DATE(o.created_at)
             ORDER BY day ASC
             LIMIT 14'
        );
        $chartStmt->execute([':sid' => $sellerId]);

        return [
            'revenue' => (float) $stats['revenue'],
            'orders_count' => (int) $stats['orders_count'],
            'units_sold' => (int) $stats['units_sold'],
            'active_products' => (int) $prodStmt->fetchColumn(),
            'pending_fulfillment' => (int) $pendStmt->fetchColumn(),
            'top_products' => $topStmt->fetchAll(),
            'revenue_series' => $chartStmt->fetchAll(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function platformSummary(): array
    {
        $totalUsers = (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $totalBuyers = (int) $this->db->query(
            "SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE r.slug = 'buyer'"
        )->fetchColumn();
        $totalSellers = (int) $this->db->query('SELECT COUNT(*) FROM seller_profiles')->fetchColumn();
        $pendingSellers = (int) $this->db->query("SELECT COUNT(*) FROM seller_profiles WHERE approval_status = 'pending'")->fetchColumn();
        $totalProducts = (int) $this->db->query('SELECT COUNT(*) FROM products')->fetchColumn();
        $totalOrders = (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $pendingOrders = (int) $this->db->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'paid', 'processing')")->fetchColumn();
        $completedOrders = (int) $this->db->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();
        $totalRevenue = (float) $this->db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
        $totalReferrals = (int) $this->db->query('SELECT COUNT(*) FROM referrals')->fetchColumn();
        $openTickets = (int) $this->db->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open', 'in_progress')")->fetchColumn();
        $unreviewedEvents = (int) $this->db->query("SELECT COUNT(*) FROM security_events WHERE investigation_status = 'unreviewed'")->fetchColumn();

        $topProducts = $this->db->query(
            'SELECT p.id, p.name, p.sales_count, p.price, sp.store_name
             FROM products p INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             ORDER BY p.sales_count DESC LIMIT 5'
        )->fetchAll();

        $topSellers = $this->db->query(
            'SELECT sp.id, sp.store_name, sp.total_revenue, sp.rating_avg, sp.approval_status
             FROM seller_profiles sp ORDER BY sp.total_revenue DESC LIMIT 5'
        )->fetchAll();

        $recentEvents = $this->db->query(
            'SELECT se.*, u.name AS user_name FROM security_events se LEFT JOIN users u ON u.id = se.user_id ORDER BY se.created_at DESC LIMIT 8'
        )->fetchAll();

        $revenueSeries = $this->db->query(
            "SELECT DATE(created_at) AS day, SUM(total_amount) AS total, COUNT(*) AS orders
             FROM orders WHERE status != 'cancelled'
             GROUP BY DATE(created_at) ORDER BY day ASC LIMIT 14"
        )->fetchAll();

        return [
            'total_users' => $totalUsers,
            'total_buyers' => $totalBuyers,
            'total_sellers' => $totalSellers,
            'pending_sellers' => $pendingSellers,
            'total_products' => $totalProducts,
            'total_orders' => $totalOrders,
            'pending_orders' => $pendingOrders,
            'completed_orders' => $completedOrders,
            'total_revenue' => $totalRevenue,
            'total_referrals' => $totalReferrals,
            'open_tickets' => $openTickets,
            'unreviewed_events' => $unreviewedEvents,
            'top_products' => $topProducts,
            'top_sellers' => $topSellers,
            'recent_events' => $recentEvents,
            'revenue_series' => $revenueSeries,
        ];
    }
}

