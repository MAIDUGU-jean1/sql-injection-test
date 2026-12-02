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
use App\Services\ProductService;
use App\Services\ReviewService;
use App\Services\UploadService;
use App\Validators\Validator;

final class SellerController extends Controller
{
    public function overview(): Response
    {
        $user = $this->currentUser();
        $sellerId = (int) $user->sellerProfileId;
        $db = Database::marketplace();
        $overview = (new AnalyticsService($db))->sellerOverview($sellerId);
        $orders = $this->makeOrderService()->getSellerOrders($sellerId);

        return $this->view('seller/overview', [
            'title' => 'Seller Studio — MarketX',
            'breadcrumbs' => [['label' => 'Seller Studio']],
            'overview' => $overview,
            'recentOrders' => array_slice($orders, 0, 5),
        ], 'dashboard');
    }

    public function products(): Response
    {
        $user = $this->currentUser();
        $search = (string) $this->request->query('q', '');
        $products = (new ProductService(Database::marketplace()))->sellerProducts((int) $user->sellerProfileId, $search);

        return $this->view('seller/products', [
            'title' => 'My Products — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Products']],
            'products' => $products,
            'search' => $search,
        ], 'dashboard');
    }

    public function createProductForm(): Response
    {
        $categories = (new ProductService(Database::marketplace()))->activeCategories();
        return $this->view('seller/product-form', [
            'title' => 'Add Product — Seller Studio',
            'breadcrumbs' => [['label' => 'Products', 'url' => '/seller/products'], ['label' => 'Add Product']],
            'categories' => $categories,
            'product' => null,
        ], 'dashboard');
    }

    public function storeProduct(): Response
    {
        $user = $this->currentUser();
        $data = $this->request->post();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:3|max:180',
            'category_id' => 'required|numeric',
            'price' => 'required|numeric|positive',
            'quantity' => 'required|numeric',
            'description' => 'required|min:10',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Invalid product details.');
            return $this->redirect('/seller/products/create');
        }

        $db = Database::marketplace();
        $forensics = new ForensicsService($db);
        $imagePath = '/assets/images/placeholders/prod-keyboard.svg';

        $file = $this->request->file('image');
        if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = (new UploadService(dirname(__DIR__, 2) . '/public', $forensics))
                ->uploadImage($file, 'products', $user->id, $this->request);
            if (!$up['ok']) {
                Session::flash('error', $up['message'] ?? 'Image upload rejected.');
                return $this->redirect('/seller/products/create');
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
        return $this->redirect('/seller/products');
    }

    public function editProductForm(string $id): Response
    {
        $user = $this->currentUser();
        $service = new ProductService(Database::marketplace());
        $product = $service->findForSeller((int) $id, (int) $user->sellerProfileId);
        if ($product === null) {
            return $this->abort(403, 'Product not found or does not belong to your storefront.');
        }

        return $this->view('seller/product-form', [
            'title' => 'Edit Product — Seller Studio',
            'breadcrumbs' => [['label' => 'Products', 'url' => '/seller/products'], ['label' => $product['name']]],
            'categories' => $service->activeCategories(),
            'product' => $product,
        ], 'dashboard');
    }

    public function updateProduct(string $id): Response
    {
        $user = $this->currentUser();
        $data = $this->request->post();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:3|max:180',
            'category_id' => 'required|numeric',
            'price' => 'required|numeric|positive',
            'quantity' => 'required|numeric',
            'description' => 'required|min:10',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Invalid product fields.');
            return $this->redirect('/seller/products/' . (int) $id . '/edit');
        }

        $db = Database::marketplace();
        $forensics = new ForensicsService($db);
        $newImagePath = null;
        $file = $this->request->file('image');
        if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = (new UploadService(dirname(__DIR__, 2) . '/public', $forensics))
                ->uploadImage($file, 'products', $user->id, $this->request);
            if (!$up['ok']) {
                Session::flash('error', $up['message'] ?? 'Image rejected.');
                return $this->redirect('/seller/products/' . (int) $id . '/edit');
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
            return $this->abort(403, 'Unauthorized product modification.');
        }

        Session::flash('success', 'Product updated.');
        return $this->redirect('/seller/products');
    }

    public function deleteProduct(string $id): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $ok = (new ProductService($db, new ForensicsService($db)))
            ->deleteProduct((int) $id, (int) $user->sellerProfileId, $user->id);

        if (!$ok) {
            return $this->abort(403, 'Unauthorized product deletion.');
        }
        Session::flash('success', 'Product removed/archived.');
        return $this->redirect('/seller/products');
    }

    public function inventory(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $products = (new ProductService($db))->sellerProducts((int) $user->sellerProfileId);
        $movStmt = $db->prepare(
            'SELECT im.*, p.name AS product_name
             FROM inventory_movements im
             INNER JOIN products p ON p.id = im.product_id
             WHERE p.seller_id = :sid
             ORDER BY im.created_at DESC LIMIT 25'
        );
        $movStmt->execute([':sid' => (int) $user->sellerProfileId]);

        return $this->view('seller/inventory', [
            'title' => 'Inventory Management — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Inventory']],
            'products' => $products,
            'movements' => $movStmt->fetchAll(),
        ], 'dashboard');
    }

    public function categories(): Response
    {
        $categories = (new ProductService(Database::marketplace()))->activeCategories();
        return $this->view('seller/categories', [
            'title' => 'Marketplace Categories — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Categories']],
            'categories' => $categories,
        ], 'dashboard');
    }

    public function orders(): Response
    {
        $user = $this->currentUser();
        $orders = $this->makeOrderService()->getSellerOrders((int) $user->sellerProfileId);

        return $this->view('seller/orders', [
            'title' => 'Incoming Orders — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Orders']],
            'orders' => $orders,
        ], 'dashboard');
    }

    public function orderDetail(string $id): Response
    {
        $user = $this->currentUser();
        $order = $this->makeOrderService()->getOrderDetailForSeller((int) $id, (int) $user->sellerProfileId);
        if ($order === null) {
            return $this->abort(403, 'Order not found for your storefront.');
        }

        return $this->view('seller/order-detail', [
            'title' => 'Order ' . $order['order_reference'] . ' — Seller Studio',
            'breadcrumbs' => [['label' => 'Orders', 'url' => '/seller/orders'], ['label' => $order['order_reference']]],
            'order' => $order,
        ], 'dashboard');
    }

    public function updateOrderStatus(string $id): Response
    {
        $user = $this->currentUser();
        $status = (string) $this->request->post('status', '');
        $note = (string) $this->request->post('note', '');

        $res = $this->makeOrderService()->updateStatusBySeller((int) $id, (int) $user->sellerProfileId, $user->id, $status, $note);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect('/seller/orders/' . (int) $id);
    }

    public function customers(): Response
    {
        $user = $this->currentUser();
        $stmt = Database::marketplace()->prepare(
            'SELECT u.id, u.name, u.email, COUNT(DISTINCT o.id) AS orders_count, SUM(oi.line_total) AS total_spent, MAX(o.created_at) AS last_order_at
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             INNER JOIN users u ON u.id = o.buyer_id
             WHERE oi.seller_id = :sid AND o.status != "cancelled"
             GROUP BY u.id, u.name, u.email
             ORDER BY total_spent DESC'
        );
        $stmt->execute([':sid' => (int) $user->sellerProfileId]);

        return $this->view('seller/customers', [
            'title' => 'Customers — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Customers']],
            'customers' => $stmt->fetchAll(),
        ], 'dashboard');
    }

    public function reviews(): Response
    {
        $user = $this->currentUser();
        $stmt = Database::marketplace()->prepare(
            'SELECT r.*, p.name AS product_name, u.name AS buyer_name, rr.response_text
             FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             INNER JOIN users u ON u.id = r.buyer_id
             LEFT JOIN review_responses rr ON rr.review_id = r.id
             WHERE p.seller_id = :sid
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':sid' => (int) $user->sellerProfileId]);

        return $this->view('seller/reviews', [
            'title' => 'Product Reviews — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Reviews']],
            'reviews' => $stmt->fetchAll(),
        ], 'dashboard');
    }

    public function respondReview(string $id): Response
    {
        $user = $this->currentUser();
        $text = (string) $this->request->post('response_text', '');
        if (trim($text) === '') {
            Session::flash('error', 'Response text cannot be empty.');
            return $this->redirect('/seller/reviews');
        }
        $ok = (new ReviewService(Database::marketplace()))->respondAsSeller((int) $id, (int) $user->sellerProfileId, $user->id, $text);
        Session::flash($ok ? 'success' : 'error', $ok ? 'Response published.' : 'Unable to respond to review.');
        return $this->redirect('/seller/reviews');
    }

    public function discounts(): Response
    {
        $user = $this->currentUser();
        $stmt = Database::marketplace()->prepare('SELECT * FROM seller_discounts WHERE seller_id = :sid ORDER BY created_at DESC');
        $stmt->execute([':sid' => (int) $user->sellerProfileId]);

        return $this->view('seller/discounts', [
            'title' => 'Promotional Discounts — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Discounts']],
            'discounts' => $stmt->fetchAll(),
        ], 'dashboard');
    }

    public function createDiscount(): Response
    {
        $user = $this->currentUser();
        $code = strtoupper(trim((string) $this->request->post('code', '')));
        $type = $this->request->post('discount_type') === 'fixed' ? 'fixed' : 'percentage';
        $val = (float) $this->request->post('discount_value', 0);
        $minOrder = max(0, (float) $this->request->post('min_order_amount', 0));

        if ($code === '' || $val <= 0 || ($type === 'percentage' && $val > 80)) {
            Session::flash('error', 'Provide a valid promo code and reasonable discount value.');
            return $this->redirect('/seller/discounts');
        }

        try {
            Database::marketplace()->prepare(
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

        return $this->redirect('/seller/discounts');
    }

    public function analytics(): Response
    {
        $user = $this->currentUser();
        $overview = (new AnalyticsService(Database::marketplace()))->sellerOverview((int) $user->sellerProfileId);
        return $this->view('seller/analytics', [
            'title' => 'Sales Analytics — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Analytics']],
            'overview' => $overview,
        ], 'dashboard');
    }

    public function storefrontSettings(): Response
    {
        $user = $this->currentUser();
        $stmt = Database::marketplace()->prepare('SELECT * FROM seller_profiles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $user->sellerProfileId]);

        return $this->view('seller/storefront-settings', [
            'title' => 'Storefront Settings — Seller Studio',
            'breadcrumbs' => [['label' => 'Seller Studio', 'url' => '/seller'], ['label' => 'Storefront Settings']],
            'store' => $stmt->fetch() ?: [],
        ], 'dashboard');
    }

    public function updateStorefrontSettings(): Response
    {
        $user = $this->currentUser();
        $storeName = trim((string) $this->request->post('store_name', ''));
        $tagline = trim((string) $this->request->post('tagline', ''));
        $description = trim((string) $this->request->post('description', ''));
        $email = trim((string) $this->request->post('business_email', ''));
        $phone = trim((string) $this->request->post('business_phone', ''));
        $address = trim((string) $this->request->post('business_address', ''));

        if (strlen($storeName) < 3) {
            Session::flash('error', 'Storefront name must be at least 3 characters.');
            return $this->redirect('/seller/storefront');
        }

        Database::marketplace()->prepare(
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
        return $this->redirect('/seller/storefront');
    }

    private function makeOrderService(): OrderService
    {
        $db = Database::marketplace();
        $ns = new NotificationService($db);
        return new OrderService($db, new CartService($db), new LoyaltyService($db, $ns), $ns, new ForensicsService($db));
    }
}

