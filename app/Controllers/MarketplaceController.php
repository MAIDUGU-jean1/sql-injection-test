<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\CartService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\ReviewService;

final class MarketplaceController extends Controller
{
    public function catalog(): Response
    {
        $db = Database::marketplace();
        $products = new ProductService($db);
        $page = max(1, (int) $this->request->query('page', 1));
        $filters = [
            'q' => $this->request->query('q', ''),
            'category' => $this->request->query('category', ''),
            'min_price' => $this->request->query('min_price', ''),
            'max_price' => $this->request->query('max_price', ''),
            'on_sale' => $this->request->query('on_sale', ''),
            'sort' => $this->request->query('sort', 'popular'),
        ];

        $result = $products->searchCatalog($filters, $page, 12);

        return $this->view('marketplace/products', [
            'title' => 'Marketplace Catalog — MarketX',
            'catalog' => $result,
            'categories' => $products->activeCategories(),
            'filters' => $filters,
        ]);
    }

    public function productDetail(string $slug): Response
    {
        $db = Database::marketplace();
        $service = new ProductService($db);
        $product = $service->findBySlug($slug, true);
        if ($product === null) {
            return $this->abort(404, 'Product not found.');
        }

        $related = $service->searchCatalog(['category' => $product['category_slug']], 1, 4)['items'];

        return $this->view('marketplace/product-detail', [
            'title' => $product['name'] . ' — MarketX',
            'product' => $product,
            'relatedProducts' => array_filter($related, static fn(array $r): bool => (int) $r['id'] !== (int) $product['id']),
        ]);
    }

    public function categories(): Response
    {
        $products = new ProductService(Database::marketplace());
        return $this->view('marketplace/categories', [
            'title' => 'Browse Categories — MarketX',
            'categories' => $products->activeCategories(),
        ]);
    }

    public function storefront(string $slug): Response
    {
        $service = new ProductService(Database::marketplace());
        $store = $service->getStorefrontBySlug($slug);
        if ($store === null) {
            return $this->abort(404, 'Seller storefront not found.');
        }

        $catalog = $service->searchCatalog(['seller_id' => (int) $store['id']], 1, 16);
        return $this->view('marketplace/storefront', [
            'title' => $store['store_name'] . ' — Storefront',
            'store' => $store,
            'products' => $catalog['items'],
        ]);
    }

    public function cart(): Response
    {
        $cart = (new CartService(Database::marketplace()))->getCartSummary($this->currentUser()?->id);
        return $this->view('buyer/cart', [
            'title' => 'Shopping Cart — MarketX',
            'cart' => $cart,
        ]);
    }

    public function addToCart(): Response
    {
        $productId = (int) $this->request->post('product_id', 0);
        $qty = max(1, (int) $this->request->post('quantity', 1));
        $cart = new CartService(Database::marketplace());
        $res = $cart->addItem($this->currentUser()?->id, $productId, $qty);

        if ($this->request->expectsJson()) {
            $summary = $cart->getCartSummary($this->currentUser()?->id);
            return $this->json([
                'ok' => $res['ok'],
                'message' => $res['message'],
                'cart_count' => $summary['count'],
            ], $res['ok'] ? 200 : 422);
        }

        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->back('/cart');
    }

    public function updateCart(): Response
    {
        $itemId = (int) $this->request->post('item_id', 0);
        $qty = (int) $this->request->post('quantity', 1);
        $res = (new CartService(Database::marketplace()))->updateQuantity($this->currentUser()?->id, $itemId, $qty);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect('/cart');
    }

    public function removeFromCart(): Response
    {
        $itemId = (int) $this->request->post('item_id', 0);
        (new CartService(Database::marketplace()))->removeItem($this->currentUser()?->id, $itemId);
        Session::flash('success', 'Item removed from cart.');
        return $this->redirect('/cart');
    }

    public function showCheckout(): Response
    {
        $user = $this->currentUser();
        if ($user === null) {
            Session::flash('info', 'Please sign in to complete your simulated checkout.');
            return $this->redirect('/login?redirect=/checkout');
        }

        $db = Database::marketplace();
        $cart = (new CartService($db))->getCartSummary($user->id);
        if ($cart['items'] === []) {
            Session::flash('error', 'Your shopping cart is empty.');
            return $this->redirect('/cart');
        }

        $loyalty = (new LoyaltyService($db))->ensureAccountAndCode($user->id);
        $addrStmt = $db->prepare('SELECT * FROM shipping_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC LIMIT 1');
        $addrStmt->execute([':uid' => $user->id]);

        return $this->view('buyer/checkout', [
            'title' => 'Simulated Checkout — MarketX',
            'cart' => $cart,
            'loyaltyAccount' => $loyalty['account'],
            'savedAddress' => $addrStmt->fetch() ?: [],
        ]);
    }

    public function placeOrder(): Response
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->redirect('/login');
        }

        $db = Database::marketplace();
        $notifications = new NotificationService($db);
        $orderService = new OrderService(
            $db,
            new CartService($db),
            new LoyaltyService($db, $notifications),
            $notifications,
            new ForensicsService($db)
        );

        $res = $orderService->placeOrder($user->id, $this->request->post());
        if (!$res['ok']) {
            Session::flash('error', $res['message']);
            return $this->redirect('/checkout');
        }

        Session::flash('success', $res['message']);
        return $this->redirect('/buyer/orders/' . $res['order_id']);
    }

    public function submitReview(string $slug): Response
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->redirect('/login');
        }

        $db = Database::marketplace();
        $product = (new ProductService($db))->findBySlug($slug);
        if ($product === null) {
            return $this->abort(404, 'Product not found.');
        }

        $res = (new ReviewService($db))->submitReview(
            $user->id,
            (int) $product['id'],
            (int) $this->request->post('rating', 5),
            (string) $this->request->post('title', ''),
            (string) $this->request->post('comment', '')
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect('/products/' . urlencode($slug));
    }
}

