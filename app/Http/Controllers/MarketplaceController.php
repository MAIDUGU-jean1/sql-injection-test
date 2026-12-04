<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\ReviewService;
use App\Support\SqlDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class MarketplaceController extends Controller
{
    public function catalog(Request $request): Response
    {
        $products = new ProductService(SqlDatabase::marketplace());
        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'min_price' => $request->query('min_price', ''),
            'max_price' => $request->query('max_price', ''),
            'on_sale' => $request->query('on_sale', ''),
            'sort' => $request->query('sort', 'popular'),
        ];

        $result = $products->searchCatalog($filters, $page, 12);

        return response()->view('marketplace.products', [
            'title' => 'Marketplace Catalog — MarketX',
            'catalog' => $result,
            'categories' => $products->activeCategories(),
            'filters' => $filters,
        ]);
    }

    public function productDetail(Request $request, string $slug): Response
    {
        $service = new ProductService(SqlDatabase::marketplace());
        $product = $service->findBySlug($slug, true);
        if ($product === null) {
            return $this->abortPage($request, 404, 'Product not found.');
        }

        $related = $service->searchCatalog(['category' => $product['category_slug']], 1, 4)['items'];

        return response()->view('marketplace.product-detail', [
            'title' => $product['name'] . ' — MarketX',
            'product' => $product,
            'relatedProducts' => array_filter($related, static fn(array $r): bool => (int) $r['id'] !== (int) $product['id']),
        ]);
    }

    public function categories(): Response
    {
        $products = new ProductService(SqlDatabase::marketplace());
        return response()->view('marketplace.categories', [
            'title' => 'Browse Categories — MarketX',
            'categories' => $products->activeCategories(),
        ]);
    }

    public function storefront(Request $request, string $slug): Response
    {
        $service = new ProductService(SqlDatabase::marketplace());
        $store = $service->getStorefrontBySlug($slug);
        if ($store === null) {
            return $this->abortPage($request, 404, 'Seller storefront not found.');
        }

        $catalog = $service->searchCatalog(['seller_id' => (int) $store['id']], 1, 16);
        return response()->view('marketplace.storefront', [
            'title' => $store['store_name'] . ' — Storefront',
            'store' => $store,
            'products' => $catalog['items'],
        ]);
    }

    public function cart(Request $request): Response
    {
        $cart = (new CartService(SqlDatabase::marketplace()))->getCartSummary($this->currentUser($request)?->id);
        return response()->view('buyer.cart', [
            'title' => 'Shopping Cart — MarketX',
            'cart' => $cart,
        ]);
    }

    public function addToCart(Request $request): RedirectResponse|JsonResponse
    {
        $productId = (int) $request->input('product_id', 0);
        $qty = max(1, (int) $request->input('quantity', 1));
        $cart = new CartService(SqlDatabase::marketplace());
        $userId = $this->currentUser($request)?->id;
        $res = $cart->addItem($userId, $productId, $qty);

        if ($request->expectsJson()) {
            $summary = $cart->getCartSummary($userId);
            return response()->json([
                'ok' => $res['ok'],
                'message' => $res['message'],
                'cart_count' => $summary['count'],
            ], $res['ok'] ? 200 : 422);
        }

        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect()->back(fallback: '/cart');
    }

    public function updateCart(Request $request): RedirectResponse
    {
        $itemId = (int) $request->input('item_id', 0);
        $qty = (int) $request->input('quantity', 1);
        $res = (new CartService(SqlDatabase::marketplace()))->updateQuantity($this->currentUser($request)?->id, $itemId, $qty);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect('/cart');
    }

    public function removeFromCart(Request $request): RedirectResponse
    {
        $itemId = (int) $request->input('item_id', 0);
        (new CartService(SqlDatabase::marketplace()))->removeItem($this->currentUser($request)?->id, $itemId);
        Session::flash('success', 'Item removed from cart.');
        return redirect('/cart');
    }

    public function showCheckout(Request $request): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        if ($user === null) {
            Session::flash('info', 'Please sign in to complete your simulated checkout.');
            return redirect('/login?redirect=/checkout');
        }

        $db = SqlDatabase::marketplace();
        $cart = (new CartService($db))->getCartSummary($user->id);
        if ($cart['items'] === []) {
            Session::flash('error', 'Your shopping cart is empty.');
            return redirect('/cart');
        }

        $loyalty = (new LoyaltyService($db))->ensureAccountAndCode($user->id);
        $addrStmt = $db->prepare('SELECT * FROM shipping_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC LIMIT 1');
        $addrStmt->execute([':uid' => $user->id]);

        return response()->view('buyer.checkout', [
            'title' => 'Simulated Checkout — MarketX',
            'cart' => $cart,
            'loyaltyAccount' => $loyalty['account'],
            'savedAddress' => $addrStmt->fetch() ?: [],
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        if ($user === null) {
            return redirect('/login');
        }

        $db = SqlDatabase::marketplace();
        $notifications = new NotificationService($db);
        $orderService = new OrderService(
            $db,
            new CartService($db),
            new LoyaltyService($db, $notifications),
            $notifications,
            new ForensicsService($db)
        );

        $res = $orderService->placeOrder($user->id, $request->all());
        if (!$res['ok']) {
            Session::flash('error', $res['message']);
            return redirect('/checkout');
        }

        Session::flash('success', $res['message']);
        return redirect('/buyer/orders/' . $res['order_id']);
    }

    public function submitReview(Request $request, string $slug): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        if ($user === null) {
            return redirect('/login');
        }

        $db = SqlDatabase::marketplace();
        $product = (new ProductService($db))->findBySlug($slug);
        if ($product === null) {
            return $this->abortPage($request, 404, 'Product not found.');
        }

        $res = (new ReviewService($db))->submitReview(
            $user->id,
            (int) $product['id'],
            (int) $request->input('rating', 5),
            (string) $request->input('title', ''),
            (string) $request->input('comment', '')
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect('/products/' . urlencode($slug));
    }
}

