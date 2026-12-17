<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CouponRepository
{
    public function findByCode(string $code): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM coupons WHERE UPPER(code) = UPPER(:code) LIMIT 1');
        $stmt->execute(['code' => trim($code)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM coupons WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function all(): array
    {
        return Database::connection()->query('SELECT * FROM coupons ORDER BY created_at DESC')->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, used_count, starts_at, expires_at, active, created_at)
             VALUES (:code, :type, :val, :min_amt, :max_disc, :limit, 0, :starts_at, :expires_at, :active, :c)'
        );
        $stmt->execute([
            'code' => strtoupper(trim((string) $data['code'])),
            'type' => $data['discount_type'],
            'val' => $data['discount_value'],
            'min_amt' => $data['min_order_amount'] ?? 0,
            'max_disc' => $data['max_discount'] ?? null,
            'limit' => $data['usage_limit'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'active' => ($data['active'] ?? true) ? 1 : 0,
            'c' => now_utc(),
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function toggleActive(int $id): void
    {
        $stmt = Database::connection()->prepare('UPDATE coupons SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM coupons WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function incrementUsed(string $code): void
    {
        $stmt = Database::connection()->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER(:code)');
        $stmt->execute(['code' => $code]);
    }

    public function decrementUsed(string $code): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE coupons SET used_count = CASE WHEN used_count > 0 THEN used_count - 1 ELSE 0 END WHERE UPPER(code) = UPPER(:code)'
        );
        $stmt->execute(['code' => $code]);
    }
}
