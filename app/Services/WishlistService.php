<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

final class WishlistService
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function toggle(int $userId, int $productId): bool
    {
        $wlId = $this->getOrCreateWishlistId($userId);
        $stmt = $this->db->prepare('SELECT id FROM wishlist_items WHERE wishlist_id = :wid AND product_id = :pid LIMIT 1');
        $stmt->execute([':wid' => $wlId, ':pid' => $productId]);
        $existing = $stmt->fetchColumn();

        if ($existing) {
            $this->db->prepare('DELETE FROM wishlist_items WHERE id = :id')->execute([':id' => (int) $existing]);
            return false;
        }

        $this->db->prepare('INSERT INTO wishlist_items (wishlist_id, product_id, added_at) VALUES (:wid, :pid, UTC_TIMESTAMP())')
            ->execute([':wid' => $wlId, ':pid' => $productId]);
        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listItems(int $userId): array
    {
        $wlId = $this->getOrCreateWishlistId($userId);
        $stmt = $this->db->prepare(
            'SELECT wi.id AS wishlist_item_id, wi.added_at, p.*, sp.store_name, sp.store_slug
             FROM wishlist_items wi
             INNER JOIN products p ON p.id = wi.product_id
             INNER JOIN seller_profiles sp ON sp.id = p.seller_id
             WHERE wi.wishlist_id = :wid
             ORDER BY wi.added_at DESC'
        );
        $stmt->execute([':wid' => $wlId]);
        return $stmt->fetchAll();
    }

    private function getOrCreateWishlistId(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT id FROM wishlists WHERE user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => $userId]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $this->db->prepare('INSERT INTO wishlists (user_id, name, created_at) VALUES (:uid, "Saved Items", UTC_TIMESTAMP())')
            ->execute([':uid' => $userId]);
        return (int) $this->db->lastInsertId();
    }
}

