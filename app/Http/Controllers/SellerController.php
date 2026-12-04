<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\CartService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\ReviewService;
use App\Services\UploadService;
use App\Support\SqlDatabase;
use App\Validators\Validator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class SellerController extends Controller
{
    public function overview(Request $request): Response
    {
        $user = $this->currentUser($request);
        $sellerId = (int) $user->sellerProfileId;
        $overview = (new AnalyticsService(SqlDatabase::marketplace()))->sellerOverview($sellerId);
        $orders = $this->makeOrderService()->getSellerOrders($sellerId);

        return response()->view('seller.overview', [
            'title' => 'Seller Studio — MarketX',
            'breadcrumbs' => [['label' => 'Seller Studio']],
            'overview' => $overview,
            'recentOrders' => array_slice($orders, 0, 5),
        ]);
    }

    public function products(Request $request): Response
    {
        $user = $this->currentUser($request);
        $search = (string) $request->query('q', '');
        $products = (new ProductService(SqlDatabase::marketplace()))->sellerProducts((int) $user->sellerProfileId, $search);

        return response()->view('seller.products', [
            'title' => 'My Products — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Products']],
            'products' => $products,
            'search' => $search,
        ]);
    }

    public function createProductForm(): Response
    {
        $categories = (new ProductService(SqlDatabase::marketplace()))->activeCategories();
        return response()->view('seller.product-form', [
            'title' => 'Add Product — Seller Studio',
            'breadcrumbs' => [['label' => 'Products', 'url' => '/seller/products'], ['label' => 'Add Product']],
            'categories' => $categories,
            'product' => null,
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $data = $request->all();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:3|max:180',
            'category_id' => 'required|numeric',
            'price' => 'required|numeric|positive',
            'quantity' => 'required|numeric',
            'description' => 'required|min:10',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Invalid product details.');
            return redirect('/seller/products/create');
        }

        $db = SqlDatabase::marketplace();
        $forensics = new ForensicsService($db);
        $imagePath = '/assets/images/placeholders/prod-keyboard.svg';

        if ($request->hasFile('image')) {
            $up = (new UploadService(public_path(), $forensics))
                ->uploadImage($request->file('image'), 'products', $user->id, $request);
            if (!$up['ok']) {
                Session::flash('error', $up['message'] ?? 'Image upload rejected.');
                return redirect('/seller/products/create');
            }
            $imagePath = (string) $up['path'];
        }

        $productId = (new ProductService($db, $forensics))->createProduct(
            (int) $user->sellerProfileId,
            $user->id,
            $data,
            $imagePath
        );

        Session::flash('success', "Product #{$productId} created successfully.");
        return redirect('/seller/products');
    }

    public function editProductForm(Request $request, string $id): Response
    {
        $user = $this->currentUser($request);
        $service = new ProductService(SqlDatabase::marketplace());
        $product = $service->findForSeller((int) $id, (int) $user->sellerProfileId);
        if ($product === null) {
            return $this->abortPage($request, 403, 'Product not found or does not belong to your storefront.');
        }

        return response()->view('seller.product-form', [
            'title' => 'Edit Product — Seller Studio',
            'breadcrumbs' => [['label' => 'Products', 'url' => '/seller/products'], ['label' => $product['name']]],
            'categories' => $service->activeCategories(),
            'product' => $product,
        ]);
    }

    public function updateProduct(Request $request, string $id): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        $data = $request->all();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:3|max:180',
            'category_id' => 'required|numeric',
            'price' => 'required|numeric|positive',
            'quantity' => 'required|numeric',
            'description' => 'required|min:10',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Invalid product fields.');
            return redirect('/seller/products/' . (int) $id . '/edit');
        }

        $db = SqlDatabase::marketplace();
        $forensics = new ForensicsService($db);
        $newImagePath = null;
        if ($request->hasFile('image')) {
            $up = (new UploadService(public_path(), $forensics))
                ->uploadImage($request->file('image'), 'products', $user->id, $request);
            if (!$up['ok']) {
                Session::flash('error', $up['message'] ?? 'Image rejected.');
                return redirect('/seller/products/' . (int) $id . '/edit');
            }
            $newImagePath = (string) $up['path'];
        }

        $ok = (new ProductService($db, $forensics))->updateProduct(
            (int) $id,
            (int) $user->sellerProfileId,
            $user->id,
            $data,
            $newImagePath
        );
        if (!$ok) {
            return $this->abortPage($request, 403, 'Unauthorized product modification.');
        }

        Session::flash('success', 'Product updated.');
        return redirect('/seller/products');
    }

    public function deleteProduct(Request $request, string $id): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $ok = (new ProductService($db, new ForensicsService($db)))
            ->deleteProduct((int) $id, (int) $user->sellerProfileId, $user->id);

        if (!$ok) {
            return $this->abortPage($request, 403, 'Unauthorized product deletion.');
        }
        Session::flash('success', 'Product removed/archived.');
        return redirect('/seller/products');
    }

    public function inventory(Request $request): Response
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $products = (new ProductService($db))->sellerProducts((int) $user->sellerProfileId);
        $movStmt = $db->prepare(
            'SELECT im.*, p.name AS product_name
             FROM inventory_movements im
             INNER JOIN products p ON p.id = im.product_id
             WHERE p.seller_id = :sid
             ORDER BY im.created_at DESC LIMIT 25'
        );
        $movStmt->execute([':sid' => (int) $user->sellerProfileId]);

        return response()->view('seller.inventory', [
            'title' => 'Inventory Management — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Inventory']],
            'products' => $products,
            'movements' => $movStmt->fetchAll(),
        ]);
    }

    public function categories(): Response
    {
        $categories = (new ProductService(SqlDatabase::marketplace()))->activeCategories();
        return response()->view('seller.categories', [
            'title' => 'Marketplace Categories — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Categories']],
            'categories' => $categories,
        ]);
    }

    public function orders(Request $request): Response
    {
        $user = $this->currentUser($request);
        $orders = $this->makeOrderService()->getSellerOrders((int) $user->sellerProfileId);

        return response()->view('seller.orders', [
            'title' => 'Incoming Orders — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Orders']],
            'orders' => $orders,
        ]);
    }

    public function orderDetail(Request $request, string $id): Response
    {
        $user = $this->currentUser($request);
        $order = $this->makeOrderService()->getOrderDetailForSeller((int) $id, (int) $user->sellerProfileId);
        if ($order === null) {
            return $this->abortPage($request, 403, 'Order not found for your storefront.');
        }

        return response()->view('seller.order-detail', [
            'title' => 'Order ' . $order['order_reference'] . ' — Seller Studio',
            'breadcrumbs' => [['label' => 'Orders', 'url' => '/seller/orders'], ['label' => $order['order_reference']]],
            'order' => $order,
        ]);
    }

    public function updateOrderStatus(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $status = (string) $request->input('status', '');
        $note = (string) $request->input('note', '');

        $res = $this->makeOrderService()->updateStatusBySeller((int) $id, (int) $user->sellerProfileId, $user->id, $status, $note);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect('/seller/orders/' . (int) $id);
    }

    public function customers(Request $request): Response
    {
        $user = $this->currentUser($request);
        $stmt = SqlDatabase::marketplace()->prepare(
            'SELECT u.id, u.name, u.email, COUNT(DISTINCT o.id) AS orders_count, SUM(oi.line_total) AS total_spent, MAX(o.created_at) AS last_order_at
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             INNER JOIN users u ON u.id = o.buyer_id
             WHERE oi.seller_id = :sid AND o.status != "cancelled"
             GROUP BY u.id, u.name, u.email
             ORDER BY total_spent DESC'
        );
        $stmt->execute([':sid' => (int) $user->sellerProfileId]);

        return response()->view('seller.customers', [
            'title' => 'Customers — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Customers']],
            'customers' => $stmt->fetchAll(),
        ]);
    }

    public function reviews(Request $request): Response
    {
        $user = $this->currentUser($request);
        $stmt = SqlDatabase::marketplace()->prepare(
            'SELECT r.*, p.name AS product_name, u.name AS buyer_name, rr.response_text
             FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             INNER JOIN users u ON u.id = r.buyer_id
             LEFT JOIN review_responses rr ON rr.review_id = r.id
             WHERE p.seller_id = :sid
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':sid' => (int) $user->sellerProfileId]);

        return response()->view('seller.reviews', [
            'title' => 'Product Reviews — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Reviews']],
            'reviews' => $stmt->fetchAll(),
        ]);
    }

    public function respondReview(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $text = (string) $request->input('response_text', '');
        if (trim($text) === '') {
            Session::flash('error', 'Response text cannot be empty.');
            return redirect('/seller/reviews');
        }
        $ok = (new ReviewService(SqlDatabase::marketplace()))->respondAsSeller((int) $id, (int) $user->sellerProfileId, $user->id, $text);
        Session::flash($ok ? 'success' : 'error', $ok ? 'Response published.' : 'Unable to respond to review.');
        return redirect('/seller/reviews');
    }

    public function discounts(Request $request): Response
    {
        $user = $this->currentUser($request);
        $stmt = SqlDatabase::marketplace()->prepare('SELECT * FROM seller_discounts WHERE seller_id = :sid ORDER BY created_at DESC');
        $stmt->execute([':sid' => (int) $user->sellerProfileId]);

        return response()->view('seller.discounts', [
            'title' => 'Promotional Discounts — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Discounts']],
            'discounts' => $stmt->fetchAll(),
        ]);
    }

    public function createDiscount(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $code = strtoupper(trim((string) $request->input('code', '')));
        $type = $request->input('discount_type') === 'fixed' ? 'fixed' : 'percentage';
        $val = (float) $request->input('discount_value', 0);
        $minOrder = max(0, (float) $request->input('min_order_amount', 0));

        if ($code === '' || $val <= 0 || ($type === 'percentage' && $val > 80)) {
            Session::flash('error', 'Provide a valid promo code and reasonable discount value.');
            return redirect('/seller/discounts');
        }

        try {
            SqlDatabase::marketplace()->prepare(
                'INSERT INTO seller_discounts (seller_id, code, discount_type, discount_value, min_order_amount, is_active, created_at)
                 VALUES (:sid, :code, :type, :val, :min, 1, UTC_TIMESTAMP())'
            )->execute([
                ':sid' => (int) $user->sellerProfileId,
                ':code' => $code,
                ':type' => $type,
                ':val' => $val,
                ':min' => $minOrder,
            ]);
            Session::flash('success', "Discount code {$code} created.");
        } catch (\Throwable) {
            Session::flash('error', 'Discount code already exists.');
        }

        return redirect('/seller/discounts');
    }

    public function analytics(Request $request): Response
    {
        $user = $this->currentUser($request);
        $overview = (new AnalyticsService(SqlDatabase::marketplace()))->sellerOverview((int) $user->sellerProfileId);
        return response()->view('seller.analytics', [
            'title' => 'Sales Analytics — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Analytics']],
            'overview' => $overview,
        ]);
    }

    public function storefrontSettings(Request $request): Response
    {
        $user = $this->currentUser($request);
        $stmt = SqlDatabase::marketplace()->prepare('SELECT * FROM seller_profiles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $user->sellerProfileId]);

        return response()->view('seller.storefront-settings', [
            'title' => 'Storefront Settings — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Storefront Settings']],
            'store' => $stmt->fetch() ?: [],
        ]);
    }

    public function updateStorefrontSettings(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $storeName = trim((string) $request->input('store_name', ''));
        $tagline = trim((string) $request->input('tagline', ''));
        $description = trim((string) $request->input('description', ''));
        $email = trim((string) $request->input('business_email', ''));
        $phone = trim((string) $request->input('business_phone', ''));
        $address = trim((string) $request->input('business_address', ''));

        if (strlen($storeName) < 3) {
            Session::flash('error', 'Storefront name must be at least 3 characters.');
            return redirect('/seller/storefront');
        }

        SqlDatabase::marketplace()->prepare(
            'UPDATE seller_profiles
             SET store_name = :sn, tagline = :tg, description = :desc, business_email = :em, business_phone = :ph, business_address = :addr
             WHERE id = :id'
        )->execute([
            ':sn' => $storeName,
            ':tg' => $tagline ?: null,
            ':desc' => $description ?: null,
            ':em' => $email ?: null,
            ':ph' => $phone ?: null,
            ':addr' => $address ?: null,
            ':id' => (int) $user->sellerProfileId,
        ]);

        Session::flash('success', 'Storefront business details updated.');
        return redirect('/seller/storefront');
    }

    private function makeOrderService(): OrderService
    {
        $db = SqlDatabase::marketplace();
        $ns = new NotificationService($db);
        return new OrderService($db, new CartService($db), new LoyaltyService($db, $ns), $ns, new ForensicsService($db));
    }
}

