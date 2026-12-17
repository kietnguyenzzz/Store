<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CartRepository
{
    public function itemsByUser(int $userId): array
    {
        $sql = 'SELECT ci.id AS cart_item_id, ci.created_at AS added_at,
                       p.id AS product_id, p.product_code, p.name, p.slug, p.price, p.sale_price,
                       p.version, p.thumbnail_url, p.license_type, p.active,
                       c.name AS category_name
                FROM cart_items ci
                INNER JOIN products p ON p.id = ci.product_id
                INNER JOIN categories c ON c.id = p.category_id
                WHERE ci.user_id = :uid
                ORDER BY ci.created_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function countByUser(int $userId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM cart_items WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function exists(int $userId, int $productId): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM cart_items WHERE user_id = :uid AND product_id = :pid LIMIT 1');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        return (bool) $stmt->fetchColumn();
    }

    public function add(int $userId, int $productId): void
    {
        if ($this->exists($userId, $productId)) {
            return;
        }
        $stmt = Database::connection()->prepare(
            'INSERT INTO cart_items (user_id, product_id, created_at) VALUES (:uid, :pid, :c)'
        );
        $stmt->execute(['uid' => $userId, 'pid' => $productId, 'c' => now_utc()]);
    }

    public function remove(int $userId, int $productId): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM cart_items WHERE user_id = :uid AND product_id = :pid');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
    }

    public function clear(int $userId): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM cart_items WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
    }
}
