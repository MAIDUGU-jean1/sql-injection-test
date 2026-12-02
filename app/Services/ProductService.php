<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Product catalog, filtering, pagination, seller CRUD, and inventory service.
 */
final class ProductService
{
    public function __construct(
        private readonly PDO $db,
        private readonly ?ForensicsService $forensics = null
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeCategories(): array
    {
        return $this->db->query(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = "active") AS product_count
             FROM categories c
             WHERE c.is_active = 1
             ORDER BY c.sort_order ASC, c.name ASC'
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function featuredProducts(int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, sp.store_name, sp.store_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             WHERE p.status = "active" AND p.is_featured = 1 AND sp.approval_status = "approved"
             ORDER BY p.sales_count DESC, p.id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function trendingProducts(int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, sp.store_name, sp.store_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             WHERE p.status = "active" AND sp.approval_status = "approved"
             ORDER BY p.is_trending DESC, p.views_count DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function specialOffers(int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name, sp.store_name, sp.store_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             WHERE p.status = "active" AND p.discount_price IS NOT NULL AND p.discount_price < p.price AND sp.approval_status = "approved"
             ORDER BY (p.price - p.discount_price) DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function popularSellers(int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT sp.*, u.name AS owner_name,
                    (SELECT COUNT(*) FROM products p WHERE p.seller_id = sp.id AND p.status = "active") AS active_products
             FROM seller_profiles sp
             INNER JOIN users u ON u.id = sp.user_id
             WHERE sp.approval_status = "approved"
             ORDER BY sp.total_revenue DESC, sp.rating_avg DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int}
     */
    public function searchCatalog(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $where = ['p.status = "active"', 'sp.approval_status = "approved"'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE :q1 OR p.short_description LIKE :q2 OR p.description LIKE :q3 OR sp.store_name LIKE :q4)';
            $like = '%' . trim((string) $filters['q']) . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        if (!empty($filters['category'])) {
            $where[] = 'c.slug = :cat_slug';
            $params[':cat_slug'] = (string) $filters['category'];
        }

        if (!empty($filters['seller_id'])) {
            $where[] = 'p.seller_id = :seller_id';
            $params[':seller_id'] = (int) $filters['seller_id'];
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $where[] = 'COALESCE(p.discount_price, p.price) >= :min_price';
            $params[':min_price'] = (float) $filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $where[] = 'COALESCE(p.discount_price, p.price) <= :max_price';
            $params[':max_price'] = (float) $filters['max_price'];
        }

        if (!empty($filters['on_sale'])) {
            $where[] = 'p.discount_price IS NOT NULL AND p.discount_price < p.price';
        }

        $orderSql = match ($filters['sort'] ?? 'popular') {
            'price_asc' => 'COALESCE(p.discount_price, p.price) ASC',
            'price_desc' => 'COALESCE(p.discount_price, p.price) DESC',
            'newest' => 'p.created_at DESC',
            'rating' => 'p.rating_avg DESC, p.sales_count DESC',
            default => 'p.is_featured DESC, p.sales_count DESC, p.id DESC',
        };

        $whereSql = implode(' AND ', $where);
        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug, sp.store_name, sp.store_slug
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                INNER JOIN seller_profiles sp ON sp.id = p.seller_id
                WHERE {$whereSql}
                ORDER BY {$orderSql}
                LIMIT :lim OFFSET :off";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug, bool $incrementViews = false): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    sp.id AS seller_profile_id, sp.user_id AS seller_user_id, sp.store_name, sp.store_slug, sp.tagline AS store_tagline, sp.rating_avg AS seller_rating
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             WHERE p.slug = :slug
             LIMIT 1'
        );
        $stmt->execute([':slug' => $slug]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }

        if ($incrementViews) {
            $this->db->prepare('UPDATE products SET views_count = views_count + 1 WHERE id = :id')
                ->execute([':id' => (int) $product['id']]);
        }

        $imgStmt = $this->db->prepare('SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC, sort_order ASC');
        $imgStmt->execute([':pid' => (int) $product['id']]);
        $product['images'] = $imgStmt->fetchAll();

        $revStmt = $this->db->prepare(
            'SELECT r.*, u.name AS buyer_name, rr.response_text, rr.created_at AS response_at
             FROM reviews r
             INNER JOIN users u ON u.id = r.buyer_id
             LEFT JOIN review_responses rr ON rr.review_id = r.id
             WHERE r.product_id = :pid AND r.moderation_status = "approved"
             ORDER BY r.created_at DESC'
        );
        $revStmt->execute([':pid' => (int) $product['id']]);
        $product['reviews'] = $revStmt->fetchAll();

        return $product;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sellerProducts(int $sellerId, ?string $search = null): array
    {
        $sql = 'SELECT p.*, c.name AS category_name
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE p.seller_id = :sid';
        $params = [':sid' => $sellerId];
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (p.name LIKE :q OR p.sku LIKE :q2)';
            $like = '%' . trim($search) . '%';
            $params[':q'] = $like;
            $params[':q2'] = $like;
        }
        $sql .= ' ORDER BY p.updated_at DESC, p.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForSeller(int $productId, int $sellerId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = :id AND seller_id = :sid LIMIT 1');
        $stmt->execute([':id' => $productId, ':sid' => $sellerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createProduct(int $sellerId, int $actorUserId, array $data, string $imagePath): int
    {
        $name = trim((string) $data['name']);
        $slug = str_slug($name) . '-' . bin2hex(random_bytes(3));
        $price = round((float) $data['price'], 2);
        $discount = isset($data['discount_price']) && $data['discount_price'] !== ''
            ? round((float) $data['discount_price'], 2)
            : null;
        if ($discount !== null && ($discount <= 0 || $discount >= $price)) {
            $discount = null;
        }
        $qty = max(0, (int) ($data['quantity'] ?? 0));
        $status = in_array($data['status'] ?? 'active', ['draft', 'active'], true) ? (string) $data['status'] : 'active';
        if ($qty === 0 && $status === 'active') {
            $status = 'out_of_stock';
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO products
                (seller_id, category_id, sku, name, slug, short_description, description, price, discount_price, quantity, primary_image, status, is_featured, created_at)
                VALUES
                (:sid, :cid, :sku, :name, :slug, :short_desc, :desc, :price, :dprice, :qty, :img, :status, 0, UTC_TIMESTAMP())'
            );
            $stmt->execute([
                ':sid' => $sellerId,
                ':cid' => (int) $data['category_id'],
                ':sku' => trim((string) ($data['sku'] ?? '')) ?: strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)),
                ':name' => $name,
                ':slug' => $slug,
                ':short_desc' => trim((string) ($data['short_description'] ?? '')),
                ':desc' => trim((string) $data['description']),
                ':price' => $price,
                ':dprice' => $discount,
                ':qty' => $qty,
                ':img' => $imagePath,
                ':status' => $status,
            ]);
            $productId = (int) $this->db->lastInsertId();

            $this->db->prepare(
                'INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (:pid, :path, :alt, 1, 1)'
            )->execute([':pid' => $productId, ':path' => $imagePath, ':alt' => $name]);

            $this->db->prepare(
                'INSERT INTO inventory_movements (product_id, actor_user_id, movement_type, quantity_delta, quantity_after, reference_note)
                 VALUES (:pid, :uid, "initial", :delta, :after, "Product created")'
            )->execute([':pid' => $productId, ':uid' => $actorUserId, ':delta' => $qty, ':after' => $qty]);

            $this->forensics?->recordEvent('product_created', 'info', "Seller #{$sellerId} created product #{$productId} ({$name})", [
                'user_id' => $actorUserId,
                'object_type' => 'product',
                'object_id' => (string) $productId,
                'investigation_status' => 'benign',
            ]);

            $this->db->commit();
            return $productId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateProduct(int $productId, int $sellerId, int $actorUserId, array $data, ?string $newImagePath = null): bool
    {
        $existing = $this->findForSeller($productId, $sellerId);
        if ($existing === null) {
            return false;
        }

        $price = round((float) $data['price'], 2);
        $discount = isset($data['discount_price']) && $data['discount_price'] !== ''
            ? round((float) $data['discount_price'], 2)
            : null;
        if ($discount !== null && ($discount <= 0 || $discount >= $price)) {
            $discount = null;
        }
        $qty = max(0, (int) $data['quantity']);
        $status = in_array($data['status'] ?? 'active', ['draft', 'active', 'archived', 'out_of_stock'], true)
            ? (string) $data['status']
            : (string) $existing['status'];
        if ($qty === 0 && $status === 'active') {
            $status = 'out_of_stock';
        } elseif ($qty > 0 && $status === 'out_of_stock') {
            $status = 'active';
        }

        $image = $newImagePath ?? (string) $existing['primary_image'];

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE products
                 SET category_id = :cid, sku = :sku, name = :name, short_description = :sdesc, description = :desc,
                     price = :price, discount_price = :dprice, quantity = :qty, primary_image = :img, status = :status
                 WHERE id = :id AND seller_id = :sid'
            )->execute([
                ':cid' => (int) $data['category_id'],
                ':sku' => trim((string) ($data['sku'] ?? $existing['sku'])),
                ':name' => trim((string) $data['name']),
                ':sdesc' => trim((string) ($data['short_description'] ?? '')),
                ':desc' => trim((string) $data['description']),
                ':price' => $price,
                ':dprice' => $discount,
                ':qty' => $qty,
                ':img' => $image,
                ':status' => $status,
                ':id' => $productId,
                ':sid' => $sellerId,
            ]);

            $delta = $qty - (int) $existing['quantity'];
            if ($delta !== 0) {
                $this->db->prepare(
                    'INSERT INTO inventory_movements (product_id, actor_user_id, movement_type, quantity_delta, quantity_after, reference_note)
                     VALUES (:pid, :uid, "adjustment", :delta, :after, "Seller product update")'
                )->execute([':pid' => $productId, ':uid' => $actorUserId, ':delta' => $delta, ':after' => $qty]);
            }

            $this->forensics?->recordEvent('product_updated', 'info', "Seller #{$sellerId} updated product #{$productId}", [
                'user_id' => $actorUserId,
                'object_type' => 'product',
                'object_id' => (string) $productId,
                'investigation_status' => 'benign',
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function deleteProduct(int $productId, int $sellerId, int $actorUserId): bool
    {
        $existing = $this->findForSeller($productId, $sellerId);
        if ($existing === null) {
            return false;
        }

        // Preserve order history integrity: archive if referenced by order_items, else hard-delete.
        $ordCheck = $this->db->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :pid');
        $ordCheck->execute([':pid' => $productId]);
        $hasOrders = (int) $ordCheck->fetchColumn() > 0;

        if ($hasOrders) {
            $this->db->prepare('UPDATE products SET status = "archived" WHERE id = :id AND seller_id = :sid')
                ->execute([':id' => $productId, ':sid' => $sellerId]);
        } else {
            $this->db->prepare('DELETE FROM products WHERE id = :id AND seller_id = :sid')
                ->execute([':id' => $productId, ':sid' => $sellerId]);
        }

        $this->forensics?->recordEvent('product_deleted', 'low', "Seller #{$sellerId} removed/archived product #{$productId}", [
            'user_id' => $actorUserId,
            'object_type' => 'product',
            'object_id' => (string) $productId,
            'investigation_status' => 'benign',
        ]);

        return true;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStorefrontBySlug(string $storeSlug): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT sp.*, u.name AS owner_name
             FROM seller_profiles sp
             INNER JOIN users u ON u.id = sp.user_id
             WHERE sp.store_slug = :slug AND sp.approval_status = "approved"
             LIMIT 1'
        );
        $stmt->execute([':slug' => $storeSlug]);
        $store = $stmt->fetch();
        return $store ?: null;
    }
}

