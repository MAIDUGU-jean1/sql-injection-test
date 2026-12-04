<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\CartService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\WishlistService;
use App\Support\SqlDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class BuyerController extends Controller
{
    public function overview(Request $request): Response
    {
        $user = $this->currentUser($request);
        $overview = (new AnalyticsService(SqlDatabase::marketplace()))->buyerOverview($user->id);

        return response()->view('buyer.overview', [
            'title' => 'Buyer Dashboard — MarketX',
            'breadcrumbs' => [['label' => 'Buyer Dashboard']],
            'overview' => $overview,
        ]);
    }

    public function orders(Request $request): Response
    {
        $user = $this->currentUser($request);
        $orders = $this->makeOrderService()->getBuyerOrders($user->id);

        return response()->view('buyer.orders', [
            'title' => 'My Orders — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'My Orders']],
            'orders' => $orders,
        ]);
    }

    public function orderDetail(Request $request, string $id): Response
    {
        $user = $this->currentUser($request);
        $order = $this->makeOrderService()->getOrderDetailForBuyer((int) $id, $user->id);
        if ($order === null) {
            return $this->abortPage($request, 403, 'Order not found or does not belong to your account.');
        }

        return response()->view('buyer.order-detail', [
            'title' => 'Order ' . $order['order_reference'],
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => '/buyer'],
                ['label' => 'My Orders', 'url' => '/buyer/orders'],
                ['label' => $order['order_reference']],
            ],
            'order' => $order,
        ]);
    }

    public function cancelOrder(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $res = $this->makeOrderService()->cancelByBuyer((int) $id, $user->id);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect('/buyer/orders/' . (int) $id);
    }

    public function wishlist(Request $request): Response
    {
        $user = $this->currentUser($request);
        $items = (new WishlistService(SqlDatabase::marketplace()))->listItems($user->id);

        return response()->view('buyer.wishlist', [
            'title' => 'Wishlist — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'Wishlist']],
            'items' => $items,
        ]);
    }

    public function toggleWishlist(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $productId = (int) $request->input('product_id', 0);
        $added = (new WishlistService(SqlDatabase::marketplace()))->toggle($user->id, $productId);
        Session::flash('success', $added ? 'Added to your wishlist.' : 'Removed from your wishlist.');
        return redirect()->back(fallback: '/buyer/wishlist');
    }

    public function loyalty(Request $request): Response
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $summary = (new LoyaltyService($db, new NotificationService($db)))->getBuyerLoyaltySummary($user->id);

        return response()->view('buyer.loyalty', [
            'title' => 'Loyalty & Rewards — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'Loyalty & Rewards']],
            'summary' => $summary,
        ]);
    }

    public function redeemReward(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $rewardId = (int) $request->input('reward_id', 0);
        $db = SqlDatabase::marketplace();
        $res = (new LoyaltyService($db, new NotificationService($db)))->redeemReward($user->id, $rewardId);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect('/buyer/loyalty');
    }

    public function referrals(Request $request): Response
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $summary = (new LoyaltyService($db, new NotificationService($db)))->getBuyerLoyaltySummary($user->id);

        return response()->view('buyer.referrals', [
            'title' => 'Referral Program — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'Referrals']],
            'summary' => $summary,
        ]);
    }

    public function reviews(Request $request): Response
    {
        $user = $this->currentUser($request);
        $stmt = SqlDatabase::marketplace()->prepare(
            'SELECT r.*, p.name AS product_name, p.slug AS product_slug, rr.response_text
             FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             LEFT JOIN review_responses rr ON rr.review_id = r.id
             WHERE r.buyer_id = :bid
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':bid' => $user->id]);

        return response()->view('buyer.reviews', [
            'title' => 'My Reviews — MarketX',
            'breadcrumbs' => [['label' => 'Dashboard', 'url' => '/buyer'], ['label' => 'My Reviews']],
            'reviews' => $stmt->fetchAll(),
        ]);
    }

    private function makeOrderService(): OrderService
    {
        $db = SqlDatabase::marketplace();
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

