<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class WishlistRepository
{
    public function exists(int $userId, int $productId): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM wishlists WHERE user_id = :uid AND product_id = :pid LIMIT 1');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        return (bool) $stmt->fetchColumn();
    }

    public function toggle(int $userId, int $productId): bool
    {
        if ($this->exists($userId, $productId)) {
            $stmt = Database::connection()->prepare('DELETE FROM wishlists WHERE user_id = :uid AND product_id = :pid');
            $stmt->execute(['uid' => $userId, 'pid' => $productId]);
            return false;
        }
        $stmt = Database::connection()->prepare('INSERT INTO wishlists (user_id, product_id, created_at) VALUES (:uid, :pid, :c)');
        $stmt->execute(['uid' => $userId, 'pid' => $productId, 'c' => now_utc()]);
        return true;
    }

    public function productsByUser(int $userId): array
    {
        $sql = 'SELECT p.id, p.category_id, p.product_code, p.name, p.slug, p.badge_text,
                       p.short_description, p.tech_stack, p.price, p.sale_price, p.version,
                       p.thumbnail_url, p.demo_url, p.download_count, p.featured, p.active,
                       c.name AS category_name, c.slug AS category_slug,
                       COALESCE(r.avg_rating, 0) AS avg_rating,
                       COALESCE(r.review_count, 0) AS review_count,
                       w.created_at AS saved_at
                FROM wishlists w
                INNER JOIN products p ON p.id = w.product_id AND p.active = 1
                INNER JOIN categories c ON c.id = p.category_id
                LEFT JOIN (
                    SELECT product_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                    FROM reviews WHERE approved = 1 GROUP BY product_id
                ) r ON r.product_id = p.id
                WHERE w.user_id = :uid
                ORDER BY w.created_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }
}
