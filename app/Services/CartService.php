<?php
declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Session;
use PDO;

/**
 * Persistent shopping cart supporting both guest sessions and authenticated buyers.
 */
final class CartService
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function getOrCreateCartId(?int $userId): int
    {
        $sessionToken = $this->guestSessionToken();

        if ($userId !== null) {
            $stmt = $this->db->prepare('SELECT id FROM carts WHERE user_id = :uid LIMIT 1');
            $stmt->execute([':uid' => $userId]);
            $id = $stmt->fetchColumn();
            if ($id) {
                return (int) $id;
            }
            $this->db->prepare('INSERT INTO carts (user_id, created_at) VALUES (:uid, UTC_TIMESTAMP())')
                ->execute([':uid' => $userId]);
            return (int) $this->db->lastInsertId();
        }

        $stmt = $this->db->prepare('SELECT id FROM carts WHERE session_token = :tok LIMIT 1');
        $stmt->execute([':tok' => $sessionToken]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $this->db->prepare('INSERT INTO carts (session_token, created_at) VALUES (:tok, UTC_TIMESTAMP())')
            ->execute([':tok' => $sessionToken]);
        return (int) $this->db->lastInsertId();
    }

    public function mergeGuestCartIntoUser(int $userId): void
    {
        $sessionToken = Session::get('_guest_cart_token');
        if (!is_string($sessionToken) || $sessionToken === '') {
            return;
        }

        $guestStmt = $this->db->prepare('SELECT id FROM carts WHERE session_token = :tok LIMIT 1');
        $guestStmt->execute([':tok' => $sessionToken]);
        $guestCartId = $guestStmt->fetchColumn();
        if (!$guestCartId) {
            return;
        }

        $userCartId = $this->getOrCreateCartId($userId);
        $itemsStmt = $this->db->prepare('SELECT product_id, quantity FROM cart_items WHERE cart_id = :cid');
        $itemsStmt->execute([':cid' => (int) $guestCartId]);
        foreach ($itemsStmt->fetchAll() as $item) {
            $this->addItem($userId, (int) $item['product_id'], (int) $item['quantity']);
        }
        $this->db->prepare('DELETE FROM carts WHERE id = :id')->execute([':id' => (int) $guestCartId]);
        Session::forget('_guest_cart_token');
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function addItem(?int $userId, int $productId, int $quantity = 1): array
    {
        if ($quantity <= 0) {
            return ['ok' => false, 'message' => 'Quantity must be at least 1.'];
        }

        $pStmt = $this->db->prepare('SELECT id, name, quantity, status FROM products WHERE id = :id LIMIT 1');
        $pStmt->execute([':id' => $productId]);
        $product = $pStmt->fetch();
        if (!$product || $product['status'] !== 'active') {
            return ['ok' => false, 'message' => 'This product is currently unavailable.'];
        }

        $cartId = $this->getOrCreateCartId($userId);
        $existStmt = $this->db->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = :cid AND product_id = :pid LIMIT 1');
        $existStmt->execute([':cid' => $cartId, ':pid' => $productId]);
        $existing = $existStmt->fetch();

        $desired = $quantity + ($existing ? (int) $existing['quantity'] : 0);
        if ($desired > (int) $product['quantity']) {
            return ['ok' => false, 'message' => 'Only ' . (int) $product['quantity'] . ' unit(s) available in stock.'];
        }

        if ($existing) {
            $this->db->prepare('UPDATE cart_items SET quantity = :q WHERE id = :id')
                ->execute([':q' => $desired, ':id' => (int) $existing['id']]);
        } else {
            $this->db->prepare('INSERT INTO cart_items (cart_id, product_id, quantity, added_at) VALUES (:cid, :pid, :q, UTC_TIMESTAMP())')
                ->execute([':cid' => $cartId, ':pid' => $productId, ':q' => $desired]);
        }

        return ['ok' => true, 'message' => $product['name'] . ' added to cart.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function updateQuantity(?int $userId, int $itemId, int $quantity): array
    {
        $cartId = $this->getOrCreateCartId($userId);
        if ($quantity <= 0) {
            $this->db->prepare('DELETE FROM cart_items WHERE id = :id AND cart_id = :cid')
                ->execute([':id' => $itemId, ':cid' => $cartId]);
            return ['ok' => true, 'message' => 'Item removed from cart.'];
        }

        $stmt = $this->db->prepare(
            'SELECT ci.id, p.quantity AS stock, p.name
             FROM cart_items ci
             INNER JOIN products p ON p.id = ci.product_id
             WHERE ci.id = :id AND ci.cart_id = :cid LIMIT 1'
        );
        $stmt->execute([':id' => $itemId, ':cid' => $cartId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'message' => 'Cart item not found.'];
        }
        if ($quantity > (int) $row['stock']) {
            return ['ok' => false, 'message' => 'Requested quantity exceeds stock (' . (int) $row['stock'] . ').'];
        }

        $this->db->prepare('UPDATE cart_items SET quantity = :q WHERE id = :id AND cart_id = :cid')
            ->execute([':q' => $quantity, ':id' => $itemId, ':cid' => $cartId]);
        return ['ok' => true, 'message' => 'Cart updated.'];
    }

    public function removeItem(?int $userId, int $itemId): void
    {
        $cartId = $this->getOrCreateCartId($userId);
        $this->db->prepare('DELETE FROM cart_items WHERE id = :id AND cart_id = :cid')
            ->execute([':id' => $itemId, ':cid' => $cartId]);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, subtotal: float, tax: float, total: float, count: int}
     */
    public function getCartSummary(?int $userId): array
    {
        $cartId = $this->getOrCreateCartId($userId);
        $stmt = $this->db->prepare(
            'SELECT ci.id AS item_id, ci.quantity, p.id AS product_id, p.name, p.slug, p.price, p.discount_price,
                    p.quantity AS stock, p.primary_image, p.seller_id, sp.store_name, sp.store_slug
             FROM cart_items ci
             INNER JOIN products p ON p.id = ci.product_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             WHERE ci.cart_id = :cid
             ORDER BY ci.added_at DESC'
        );
        $stmt->execute([':cid' => $cartId]);
        $items = $stmt->fetchAll();

        $subtotal = 0.0;
        $count = 0;
        foreach ($items as &$item) {
            $unit = ($item['discount_price'] !== null && (float) $item['discount_price'] > 0)
                ? (float) $item['discount_price']
                : (float) $item['price'];
            $line = round($unit * (int) $item['quantity'], 2);
            $item['unit_price'] = $unit;
            $item['line_total'] = $line;
            $subtotal += $line;
            $count += (int) $item['quantity'];
        }

        $subtotal = round($subtotal, 2);
        $tax = round($subtotal * 0.08, 2);
        $total = round($subtotal + $tax, 2);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'count' => $count,
        ];
    }

    public function clearCart(int $userId): void
    {
        $stmt = $this->db->prepare('SELECT id FROM carts WHERE user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => $userId]);
        $cartId = $stmt->fetchColumn();
        if ($cartId) {
            $this->db->prepare('DELETE FROM cart_items WHERE cart_id = :cid')->execute([':cid' => (int) $cartId]);
        }
    }

    private function guestSessionToken(): string
    {
        $token = Session::get('_guest_cart_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(16));
            Session::put('_guest_cart_token', $token);
        }
        return $token;
    }
}

