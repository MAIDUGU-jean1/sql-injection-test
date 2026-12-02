<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Transactional order placement, simulated payment processing,
 * stock locking, fulfillment tracking, and buyer cancellation.
 */
final class OrderService
{
    public function __construct(
        private readonly PDO $db,
        private readonly CartService $cart,
        private readonly LoyaltyService $loyalty,
        private readonly NotificationService $notifications,
        private readonly ForensicsService $forensics
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, order_id?: int, order_reference?: string}
     */
    public function placeOrder(int $buyerId, array $input): array
    {
        $summary = $this->cart->getCartSummary($buyerId);
        if ($summary['items'] === []) {
            return ['ok' => false, 'message' => 'Your shopping cart is empty.'];
        }

        $recipient = trim((string) ($input['recipient_name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $line1 = trim((string) ($input['address_line1'] ?? ''));
        $city = trim((string) ($input['city'] ?? ''));
        $postal = trim((string) ($input['postal_code'] ?? ''));
        $country = trim((string) ($input['country'] ?? 'United States'));
        $paymentMethod = in_array($input['payment_method'] ?? '', ['simulated_card', 'simulated_wallet', 'simulated_bank_transfer'], true)
            ? (string) $input['payment_method']
            : 'simulated_card';
        $couponCode = strtoupper(trim((string) ($input['coupon_code'] ?? '')));
        $redeemPoints = max(0, (int) ($input['redeem_points'] ?? 0));

        if ($recipient === '' || $line1 === '' || $city === '' || $postal === '') {
            return ['ok' => false, 'message' => 'Please complete all required shipping address fields.'];
        }

        $shippingSnapshot = sprintf('%s (%s), %s, %s %s, %s', $recipient, $phone, $line1, $city, $postal, $country);

        $this->db->beginTransaction();
        try {
            $subtotal = 0.0;
            $lockedItems = [];
            $lockStmt = $this->db->prepare(
                'SELECT id, seller_id, name, price, discount_price, quantity, status
                 FROM products WHERE id = :pid FOR UPDATE'
            );

            foreach ($summary['items'] as $ci) {
                $lockStmt->execute([':pid' => (int) $ci['product_id']]);
                $prod = $lockStmt->fetch();
                $qty = (int) $ci['quantity'];
                if (!$prod || $prod['status'] !== 'active' || (int) $prod['quantity'] < $qty) {
                    $this->db->rollBack();
                    return ['ok' => false, 'message' => 'Insufficient stock for ' . ($ci['name'] ?? 'product') . '.'];
                }
                $unit = ($prod['discount_price'] !== null && (float) $prod['discount_price'] > 0)
                    ? (float) $prod['discount_price']
                    : (float) $prod['price'];
                $lineTotal = round($unit * $qty, 2);
                $subtotal += $lineTotal;
                $lockedItems[] = [
                    'product_id' => (int) $prod['id'],
                    'seller_id' => (int) $prod['seller_id'],
                    'name' => (string) $prod['name'],
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $lineTotal,
                    'remaining_stock' => (int) $prod['quantity'] - $qty,
                ];
            }

            $discountAmount = 0.0;
            if ($couponCode !== '') {
                $discountAmount = $this->calculateCouponDiscount($couponCode, $subtotal);
            }

            // Loyalty points redemption: 100 points = $1.00 discount, capped at 50% of subtotal
            $pointsDiscount = 0.0;
            $actualPointsUsed = 0;
            if ($redeemPoints >= 100) {
                $maxPointsDiscount = round($subtotal * 0.50, 2);
                $requestedDiscount = floor($redeemPoints / 100);
                $pointsDiscount = min($maxPointsDiscount, (float) $requestedDiscount);
                $actualPointsUsed = (int) ($pointsDiscount * 100);
                if ($actualPointsUsed > 0) {
                    if (!$this->loyalty->deductPoints($buyerId, $actualPointsUsed, 'Applied to simulated checkout', 'checkout', null)) {
                        $this->db->rollBack();
                        return ['ok' => false, 'message' => 'Insufficient loyalty points balance for redemption.'];
                    }
                }
            }

            $totalDiscount = round(min($subtotal, $discountAmount + $pointsDiscount), 2);
            $taxable = max(0.0, $subtotal - $totalDiscount);
            $taxAmount = round($taxable * 0.08, 2);
            $totalAmount = round($taxable + $taxAmount, 2);
            $pointsEarned = max(1, (int) floor($totalAmount));

            $addrStmt = $this->db->prepare(
                'INSERT INTO shipping_addresses (user_id, recipient_name, phone, address_line1, city, postal_code, country, is_default)
                 VALUES (:uid, :rec, :ph, :l1, :city, :post, :cty, 0)'
            );
            $addrStmt->execute([
                ':uid' => $buyerId,
                ':rec' => $recipient,
                ':ph' => $phone ?: 'N/A',
                ':l1' => $line1,
                ':city' => $city,
                ':post' => $postal,
                ':cty' => $country,
            ]);
            $addrId = (int) $this->db->lastInsertId();

            $orderRef = 'MX-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $ordStmt = $this->db->prepare(
                'INSERT INTO orders
                (order_reference, buyer_id, shipping_address_id, shipping_snapshot, status, payment_status,
                 subtotal, discount_amount, tax_amount, shipping_fee, total_amount,
                 loyalty_points_used, loyalty_points_earned, coupon_code, buyer_notes, created_at)
                VALUES
                (:ref, :bid, :aid, :snap, "paid", "paid", :sub, :disc, :tax, 0.00, :tot, :pused, :pearned, :coupon, :notes, UTC_TIMESTAMP())'
            );
            $ordStmt->execute([
                ':ref' => $orderRef,
                ':bid' => $buyerId,
                ':aid' => $addrId,
                ':snap' => $shippingSnapshot,
                ':sub' => $subtotal,
                ':disc' => $totalDiscount,
                ':tax' => $taxAmount,
                ':tot' => $totalAmount,
                ':pused' => $actualPointsUsed,
                ':pearned' => $pointsEarned,
                ':coupon' => $couponCode !== '' ? $couponCode : null,
                ':notes' => trim((string) ($input['buyer_notes'] ?? '')) ?: null,
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $oiStmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, seller_id, product_name_snapshot, quantity, unit_price, line_total, fulfillment_status)
                 VALUES (:oid, :pid, :sid, :name, :qty, :uprice, :ltot, "pending")'
            );
            $stockUpdStmt = $this->db->prepare(
                'UPDATE products
                 SET quantity = :rem,
                     sales_count = sales_count + :qty,
                     status = CASE WHEN :rem_check = 0 THEN "out_of_stock" ELSE status END
                 WHERE id = :pid'
            );
            $invStmt = $this->db->prepare(
                'INSERT INTO inventory_movements (product_id, actor_user_id, movement_type, quantity_delta, quantity_after, reference_note)
                 VALUES (:pid, :uid, "sale", :delta, :after, :note)'
            );
            $sellerRevStmt = $this->db->prepare('UPDATE seller_profiles SET total_revenue = total_revenue + :amt WHERE id = :sid');

            $notifiedSellerIds = [];
            foreach ($lockedItems as $item) {
                $oiStmt->execute([
                    ':oid' => $orderId,
                    ':pid' => $item['product_id'],
                    ':sid' => $item['seller_id'],
                    ':name' => $item['name'],
                    ':qty' => $item['quantity'],
                    ':uprice' => $item['unit_price'],
                    ':ltot' => $item['line_total'],
                ]);
                $stockUpdStmt->execute([
                    ':rem' => $item['remaining_stock'],
                    ':qty' => $item['quantity'],
                    ':rem_check' => $item['remaining_stock'],
                    ':pid' => $item['product_id'],
                ]);
                $invStmt->execute([
                    ':pid' => $item['product_id'],
                    ':uid' => $buyerId,
                    ':delta' => -$item['quantity'],
                    ':after' => $item['remaining_stock'],
                    ':note' => 'Order ' . $orderRef,
                ]);
                $sellerRevStmt->execute([':amt' => $item['line_total'], ':sid' => $item['seller_id']]);
                $notifiedSellerIds[$item['seller_id']] = true;
            }

            $txRef = 'SIM-TX-' . strtoupper(bin2hex(random_bytes(4)));
            $this->db->prepare(
                'INSERT INTO payments (order_id, transaction_reference, payment_method, amount, currency, status, is_simulated, gateway_response, paid_at)
                 VALUES (:oid, :tx, :method, :amt, "USD", "completed", 1, :resp, UTC_TIMESTAMP())'
            )->execute([
                ':oid' => $orderId,
                ':tx' => $txRef,
                ':method' => $paymentMethod,
                ':amt' => $totalAmount,
                ':resp' => 'Simulated ' . $paymentMethod . ' approved (Training/Sandbox Mode)',
            ]);

            $this->db->prepare(
                'INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, note, created_at)
                 VALUES (:oid, NULL, "paid", :uid, "Simulated payment authorized", UTC_TIMESTAMP())'
            )->execute([':oid' => $orderId, ':uid' => $buyerId]);

            $this->db->prepare(
                'INSERT INTO buyer_profiles (user_id, total_orders, total_spent) VALUES (:uid, 1, :tot)
                 ON DUPLICATE KEY UPDATE total_orders = total_orders + 1, total_spent = total_spent + :tot2'
            )->execute([':uid' => $buyerId, ':tot' => $totalAmount, ':tot2' => $totalAmount]);

            $this->loyalty->awardPoints($buyerId, $pointsEarned, 'earn', "Order {$orderRef} purchase reward", 'order', $orderId);
            $this->cart->clearCart($buyerId);

            $this->notifications->notify(
                $buyerId,
                'new_order',
                "Order {$orderRef} Confirmed",
                "Simulated payment of $" . number_format($totalAmount, 2) . " succeeded. You earned {$pointsEarned} points.",
                '/buyer/orders/' . $orderId
            );

            $sellerUserStmt = $this->db->prepare('SELECT user_id FROM seller_profiles WHERE id = :sid LIMIT 1');
            foreach (array_keys($notifiedSellerIds) as $sid) {
                $sellerUserStmt->execute([':sid' => $sid]);
                $suid = $sellerUserStmt->fetchColumn();
                if ($suid) {
                    $this->notifications->notify(
                        (int) $suid,
                        'new_order',
                        "New Order {$orderRef}",
                        'You received a new marketplace order ready for fulfillment.',
                        '/seller/orders/' . $orderId
                    );
                }
            }

            $this->forensics->recordEvent('order_created', 'info', "Order {$orderRef} placed by user #{$buyerId} for \${$totalAmount}", [
                'user_id' => $buyerId,
                'object_type' => 'order',
                'object_id' => (string) $orderId,
                'investigation_status' => 'benign',
            ]);

            $this->db->commit();
            return [
                'ok' => true,
                'message' => "Order {$orderRef} placed successfully!",
                'order_id' => $orderId,
                'order_reference' => $orderRef,
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getBuyerOrders(int $buyerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, p.transaction_reference, p.payment_method,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
             FROM orders o
             LEFT JOIN payments p ON p.order_id = o.id
             WHERE o.buyer_id = :bid
             ORDER BY o.created_at DESC'
        );
        $stmt->execute([':bid' => $buyerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOrderDetailForBuyer(int $orderId, int $buyerId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, p.transaction_reference, p.payment_method, p.gateway_response, p.paid_at
             FROM orders o
             LEFT JOIN payments p ON p.order_id = o.id
             WHERE o.id = :id AND o.buyer_id = :bid LIMIT 1'
        );
        $stmt->execute([':id' => $orderId, ':bid' => $buyerId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        return $this->hydrateOrderRelations($order);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOrderDetailForAdmin(int $orderId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, u.name AS buyer_name, u.email AS buyer_email,
                    p.transaction_reference, p.payment_method, p.gateway_response, p.paid_at
             FROM orders o
             INNER JOIN users u ON u.id = o.buyer_id
             LEFT JOIN payments p ON p.order_id = o.id
             WHERE o.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        return $this->hydrateOrderRelations($order);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSellerOrders(int $sellerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.id, o.order_reference, o.status, o.payment_status, o.created_at, u.name AS buyer_name, u.email AS buyer_email,
                    SUM(oi.line_total) AS seller_subtotal, SUM(oi.quantity) AS total_qty,
                    MIN(oi.fulfillment_status) AS fulfillment_status
             FROM orders o
             INNER JOIN order_items oi ON oi.order_id = o.id
             INNER JOIN users u ON u.id = o.buyer_id
             WHERE oi.seller_id = :sid
             GROUP BY o.id, o.order_reference, o.status, o.payment_status, o.created_at, u.name, u.email
             ORDER BY o.created_at DESC'
        );
        $stmt->execute([':sid' => $sellerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOrderDetailForSeller(int $orderId, int $sellerId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, u.name AS buyer_name, u.email AS buyer_email
             FROM orders o
             INNER JOIN users u ON u.id = o.buyer_id
             WHERE o.id = :id
               AND EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.seller_id = :sid)
             LIMIT 1'
        );
        $stmt->execute([':id' => $orderId, ':sid' => $sellerId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $itemsStmt = $this->db->prepare(
            'SELECT oi.*, p.slug AS product_slug, p.primary_image
             FROM order_items oi
             INNER JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :oid AND oi.seller_id = :sid'
        );
        $itemsStmt->execute([':oid' => $orderId, ':sid' => $sellerId]);
        $order['items'] = $itemsStmt->fetchAll();

        $histStmt = $this->db->prepare(
            'SELECT h.*, u.name AS actor_name FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = :oid ORDER BY h.created_at ASC'
        );
        $histStmt->execute([':oid' => $orderId]);
        $order['history'] = $histStmt->fetchAll();

        return $order;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function updateStatusBySeller(int $orderId, int $sellerId, int $actorUserId, string $newStatus, string $note = ''): array
    {
        $allowed = ['processing', 'shipped', 'delivered'];
        if (!in_array($newStatus, $allowed, true)) {
            return ['ok' => false, 'message' => 'Invalid fulfillment status.'];
        }

        $order = $this->getOrderDetailForSeller($orderId, $sellerId);
        if ($order === null) {
            return ['ok' => false, 'message' => 'Order not found for your storefront.'];
        }
        if (in_array($order['status'], ['cancelled', 'refunded'], true)) {
            return ['ok' => false, 'message' => 'Cannot fulfill a cancelled or refunded order.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE order_items SET fulfillment_status = :s WHERE order_id = :oid AND seller_id = :sid')
                ->execute([':s' => $newStatus, ':oid' => $orderId, ':sid' => $sellerId]);

            $this->db->prepare('UPDATE orders SET status = :s WHERE id = :oid')
                ->execute([':s' => $newStatus, ':oid' => $orderId]);

            $this->db->prepare(
                'INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, note, created_at)
                 VALUES (:oid, :prev, :new, :uid, :note, UTC_TIMESTAMP())'
            )->execute([
                ':oid' => $orderId,
                ':prev' => $order['status'],
                ':new' => $newStatus,
                ':uid' => $actorUserId,
                ':note' => trim($note) ?: "Seller updated status to {$newStatus}",
            ]);

            $this->notifications->notify(
                (int) $order['buyer_id'],
                'order_update',
                "Order {$order['order_reference']} " . ucfirst($newStatus),
                "Your order status is now {$newStatus}.",
                '/buyer/orders/' . $orderId
            );

            $this->forensics->recordEvent('order_status_changed', 'info', "Order {$order['order_reference']} changed from {$order['status']} to {$newStatus}", [
                'user_id' => $actorUserId,
                'object_type' => 'order',
                'object_id' => (string) $orderId,
                'investigation_status' => 'benign',
            ]);

            $this->db->commit();
            return ['ok' => true, 'message' => 'Order status updated to ' . ucfirst($newStatus) . '.'];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function cancelByBuyer(int $orderId, int $buyerId): array
    {
        $order = $this->getOrderDetailForBuyer($orderId, $buyerId);
        if ($order === null) {
            return ['ok' => false, 'message' => 'Order not found.'];
        }
        if (!in_array($order['status'], ['pending', 'paid'], true)) {
            return ['ok' => false, 'message' => 'Only pending or newly paid orders can be cancelled before processing.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE orders SET status = "cancelled", payment_status = "refunded" WHERE id = :id')
                ->execute([':id' => $orderId]);
            $this->db->prepare('UPDATE order_items SET fulfillment_status = "cancelled" WHERE order_id = :id')
                ->execute([':id' => $orderId]);
            $this->db->prepare('UPDATE payments SET status = "refunded" WHERE order_id = :id')
                ->execute([':id' => $orderId]);

            foreach ($order['items'] as $item) {
                $this->db->prepare(
                    'UPDATE products SET quantity = quantity + :q, status = IF(status = "out_of_stock", "active", status) WHERE id = :pid'
                )->execute([':q' => (int) $item['quantity'], ':pid' => (int) $item['product_id']]);
            }

            $this->db->prepare(
                'INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, note, created_at)
                 VALUES (:oid, :prev, "cancelled", :uid, "Cancelled by buyer (simulated refund issued)", UTC_TIMESTAMP())'
            )->execute([':oid' => $orderId, ':prev' => $order['status'], ':uid' => $buyerId]);

            $this->forensics->recordEvent('order_cancelled', 'low', "Buyer #{$buyerId} cancelled order {$order['order_reference']}", [
                'user_id' => $buyerId,
                'object_type' => 'order',
                'object_id' => (string) $orderId,
                'investigation_status' => 'benign',
            ]);

            $this->db->commit();
            return ['ok' => true, 'message' => 'Order cancelled and simulated refund issued.'];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    private function hydrateOrderRelations(array $order): array
    {
        $itemsStmt = $this->db->prepare(
            'SELECT oi.*, p.slug AS product_slug, p.primary_image, sp.store_name, sp.store_slug
             FROM order_items oi
             INNER JOIN products p ON p.id = oi.product_id
             INNER JOIN seller_profiles sp ON sp.id = oi.seller_id
             WHERE oi.order_id = :oid'
        );
        $itemsStmt->execute([':oid' => (int) $order['id']]);
        $order['items'] = $itemsStmt->fetchAll();

        $histStmt = $this->db->prepare(
            'SELECT h.*, u.name AS actor_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = :oid
             ORDER BY h.created_at ASC'
        );
        $histStmt->execute([':oid' => (int) $order['id']]);
        $order['history'] = $histStmt->fetchAll();

        return $order;
    }

    private function calculateCouponDiscount(string $code, float $subtotal): float
    {
        $campStmt = $this->db->prepare(
            'SELECT discount_percent FROM promotional_campaigns
             WHERE code = :code AND is_active = 1 AND starts_at <= UTC_TIMESTAMP() AND ends_at >= UTC_TIMESTAMP()
             LIMIT 1'
        );
        $campStmt->execute([':code' => $code]);
        $pct = $campStmt->fetchColumn();
        if ($pct !== false) {
            return round($subtotal * ((float) $pct / 100), 2);
        }

        $sdStmt = $this->db->prepare(
            'SELECT * FROM seller_discounts WHERE code = :code AND is_active = 1 AND min_order_amount <= :sub LIMIT 1'
        );
        $sdStmt->execute([':code' => $code, ':sub' => $subtotal]);
        $sd = $sdStmt->fetch();
        if ($sd) {
            if ($sd['discount_type'] === 'percentage') {
                return round($subtotal * ((float) $sd['discount_value'] / 100), 2);
            }
            return min($subtotal, (float) $sd['discount_value']);
        }

        $vchStmt = $this->db->prepare(
            'SELECT rr.id, r.discount_value
             FROM reward_redemptions rr
             INNER JOIN rewards r ON r.id = rr.reward_id
             WHERE rr.voucher_code = :code AND rr.status = "issued" LIMIT 1'
        );
        $vchStmt->execute([':code' => $code]);
        $vch = $vchStmt->fetch();
        if ($vch) {
            $this->db->prepare('UPDATE reward_redemptions SET status = "used" WHERE id = :id')
                ->execute([':id' => (int) $vch['id']]);
            return min($subtotal, (float) $vch['discount_value']);
        }

        return 0.0;
    }
}

