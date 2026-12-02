<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

final class ReviewService
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function submitReview(int $buyerId, int $productId, int $rating, string $title, string $comment): array
    {
        if ($rating < 1 || $rating > 5) {
            return ['ok' => false, 'message' => 'Rating must be between 1 and 5 stars.'];
        }
        if (trim($comment) === '') {
            return ['ok' => false, 'message' => 'Review comment cannot be empty.'];
        }

        // Verify the buyer actually purchased this product
        $ordStmt = $this->db->prepare(
            'SELECT o.id
             FROM orders o
             INNER JOIN order_items oi ON oi.order_id = o.id
             WHERE o.buyer_id = :bid AND oi.product_id = :pid AND o.status IN ("paid", "processing", "shipped", "delivered")
             ORDER BY o.id DESC LIMIT 1'
        );
        $ordStmt->execute([':bid' => $buyerId, ':pid' => $productId]);
        $orderId = $ordStmt->fetchColumn();
        if (!$orderId) {
            return ['ok' => false, 'message' => 'You can only review products you have purchased.'];
        }

        $dup = $this->db->prepare('SELECT id FROM reviews WHERE product_id = :pid AND buyer_id = :bid LIMIT 1');
        $dup->execute([':pid' => $productId, ':bid' => $buyerId]);
        if ($dup->fetch()) {
            return ['ok' => false, 'message' => 'You have already reviewed this product.'];
        }

        $this->db->prepare(
            'INSERT INTO reviews (product_id, buyer_id, order_id, rating, title, comment, moderation_status, created_at)
             VALUES (:pid, :bid, :oid, :rating, :title, :comment, "approved", UTC_TIMESTAMP())'
        )->execute([
            ':pid' => $productId,
            ':bid' => $buyerId,
            ':oid' => (int) $orderId,
            ':rating' => $rating,
            ':title' => trim($title) ?: null,
            ':comment' => trim($comment),
        ]);

        $this->recalculateProductRating($productId);
        return ['ok' => true, 'message' => 'Thank you! Your review has been published.'];
    }

    public function respondAsSeller(int $reviewId, int $sellerId, int $sellerUserId, string $responseText): bool
    {
        $stmt = $this->db->prepare(
            'SELECT r.id FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             WHERE r.id = :rid AND p.seller_id = :sid LIMIT 1'
        );
        $stmt->execute([':rid' => $reviewId, ':sid' => $sellerId]);
        if (!$stmt->fetch()) {
            return false;
        }

        $this->db->prepare(
            'INSERT INTO review_responses (review_id, seller_user_id, response_text, created_at)
             VALUES (:rid, :uid, :txt, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE response_text = VALUES(response_text)'
        )->execute([
            ':rid' => $reviewId,
            ':uid' => $sellerUserId,
            ':txt' => trim($responseText),
        ]);
        return true;
    }

    public function recalculateProductRating(int $productId): void
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE product_id = :pid AND moderation_status = "approved"'
        );
        $stmt->execute([':pid' => $productId]);
        $avg = round((float) $stmt->fetchColumn(), 2);
        $this->db->prepare('UPDATE products SET rating_avg = :avg WHERE id = :pid')
            ->execute([':avg' => $avg, ':pid' => $productId]);
    }
}

