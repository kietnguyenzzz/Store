<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ReviewRepository
{
    public function approvedByProduct(int $productId): array
    {
        $sql = 'SELECT r.*, u.username, u.full_name
                FROM reviews r
                INNER JOIN users u ON u.id = r.user_id
                WHERE r.product_id = :pid AND r.approved = 1
                ORDER BY r.created_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['pid' => $productId]);
        return $stmt->fetchAll();
    }

    public function existsByUserAndProduct(int $userId, int $productId): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM reviews WHERE user_id = :uid AND product_id = :pid LIMIT 1');
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(int $userId, int $productId, int $rating, string $comment): int
    {
        $now = now_utc();
        $stmt = Database::connection()->prepare(
            'INSERT INTO reviews (user_id, product_id, rating, comment, approved, created_at, updated_at)
             VALUES (:uid, :pid, :rating, :comment, 1, :c, :u)'
        );
        $stmt->execute([
            'uid' => $userId,
            'pid' => $productId,
            'rating' => $rating,
            'comment' => $comment,
            'c' => $now,
            'u' => $now,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function allForAdmin(): array
    {
        $sql = 'SELECT r.*, u.username, u.full_name, p.name AS product_name, p.slug AS product_slug
                FROM reviews r
                INNER JOIN users u ON u.id = r.user_id
                INNER JOIN products p ON p.id = r.product_id
                ORDER BY r.created_at DESC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function toggleApproved(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE reviews SET approved = CASE WHEN approved = 1 THEN 0 ELSE 1 END, updated_at = :u WHERE id = :id'
        );
        $stmt->execute(['id' => $id, 'u' => now_utc()]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
