<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\AnalyticsService;
use App\Services\CartService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\WishlistService;

final class BuyerController extends Controller
{
    public function overview(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $overview = (new AnalyticsService($db))->buyerOverview($user->id);

        return $this->view('buyer/overview', [
            'title' => 'Buyer Dashboard — MarketX',
            'breadcrumbs' => [['label' => 'Buyer Dashboard']],
            'overview' => $overview,
        ], 'dashboard');
    }

    public function orders(): Response
    {
        $user = $this->currentUser();
        $orders = $this->makeOrderService()->getBuyerOrders($user->id);

        return $this->view('buyer/orders', [
            'title' => 'My Orders — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'My Orders']],
            'orders' => $orders,
        ], 'dashboard');
    }

    public function orderDetail(string $id): Response
    {
        $user = $this->currentUser();
        $order = $this->makeOrderService()->getOrderDetailForBuyer((int) $id, $user->id);
        if ($order === null) {
            return $this->abort(403, 'Order not found or does not belong to your account.');
        }

        return $this->view('buyer/order-detail', [
            'title' => 'Order ' . $order['order_reference'],
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => '/buyer'],
                ['label' => 'My Orders', 'url' => '/buyer/orders'],
                ['label' => $order['order_reference']],
            ],
            'order' => $order,
        ], 'dashboard');
    }

    public function cancelOrder(string $id): Response
    {
        $user = $this->currentUser();
        $res = $this->makeOrderService()->cancelByBuyer((int) $id, $user->id);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect('/buyer/orders/' . (int) $id);
    }

    public function wishlist(): Response
    {
        $user = $this->currentUser();
        $items = (new WishlistService(Database::marketplace()))->listItems($user->id);
        return $this->view('buyer/wishlist', [
            'title' => 'Wishlist — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'Wishlist']],
            'items' => $items,
        ], 'dashboard');
    }

    public function toggleWishlist(): Response
    {
        $user = $this->currentUser();
        $productId = (int) $this->request->post('product_id', 0);
        $added = (new WishlistService(Database::marketplace()))->toggle($user->id, $productId);
        Session::flash('success', $added ? 'Added to your wishlist.' : 'Removed from your wishlist.');
        return $this->back('/buyer/wishlist');
    }

    public function loyalty(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $summary = (new LoyaltyService($db, new NotificationService($db)))->getBuyerLoyaltySummary($user->id);

        return $this->view('buyer/loyalty', [
            'title' => 'Loyalty & Rewards — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'Loyalty & Rewards']],
            'summary' => $summary,
        ], 'dashboard');
    }

    public function redeemReward(): Response
    {
        $user = $this->currentUser();
        $rewardId = (int) $this->request->post('reward_id', 0);
        $db = Database::marketplace();
        $res = (new LoyaltyService($db, new NotificationService($db)))->redeemReward($user->id, $rewardId);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect('/buyer/loyalty');
    }

    public function referrals(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $summary = (new LoyaltyService($db, new NotificationService($db)))->getBuyerLoyaltySummary($user->id);

        return $this->view('buyer/referrals', [
            'title' => 'Referral Program — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'Referrals']],
            'summary' => $summary,
        ], 'dashboard');
    }

    public function reviews(): Response
    {
        $user = $this->currentUser();
        $stmt = Database::marketplace()->prepare(
            'SELECT r.*, p.name AS product_name, p.slug AS product_slug, rr.response_text
             FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             LEFT JOIN review_responses rr ON rr.review_id = r.id
             WHERE r.buyer_id = :bid
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':bid' => $user->id]);

        return $this->view('buyer/reviews', [
            'title' => 'My Reviews — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'My Reviews']],
            'reviews' => $stmt->fetchAll(),
        ], 'dashboard');
    }

    private function makeOrderService(): OrderService
    {
        $db = Database::marketplace();
        $notifications = new NotificationService($db);
        return new OrderService(
            $db,
            new CartService($db),
            new LoyaltyService($db, $notifications),
            $notifications,
            new ForensicsService($db)
        );
    }
}

