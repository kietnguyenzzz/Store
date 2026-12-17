<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class OrderRepository
{
    public function createOrder(array $data): int
    {
        $now = now_utc();
        $stmt = Database::connection()->prepare(
            'INSERT INTO orders (
                order_code, user_id, status, subtotal, discount_amount, total,
                coupon_code, payment_method, payment_note, expires_at, paid_at, created_at, updated_at
            ) VALUES (
                :order_code, :user_id, :status, :subtotal, :discount_amount, :total,
                :coupon_code, :payment_method, :payment_note, :expires_at, NULL, :created_at, :updated_at
            )'
        );
        $stmt->execute([
            'order_code' => $data['order_code'],
            'user_id' => $data['user_id'],
            'status' => $data['status'] ?? 'PENDING_PAYMENT',
            'subtotal' => $data['subtotal'],
            'discount_amount' => $data['discount_amount'] ?? 0,
            'total' => $data['total'],
            'coupon_code' => $data['coupon_code'] ?? null,
            'payment_method' => $data['payment_method'] ?? 'VIETQR',
            'payment_note' => $data['payment_note'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function addItem(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO order_items (
                order_id, product_id, product_name, product_version, unit_price,
                license_key, licensed_domain, license_status, created_at
            ) VALUES (
                :order_id, :product_id, :product_name, :product_version, :unit_price,
                :license_key, NULL, "ACTIVE", :created_at
            )'
        );
        $stmt->execute([
            'order_id' => $data['order_id'],
            'product_id' => $data['product_id'],
            'product_name' => $data['product_name'],
            'product_version' => $data['product_version'] ?? '1.0.0',
            'unit_price' => $data['unit_price'],
            'license_key' => $data['license_key'],
            'created_at' => now_utc(),
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function findByCode(string $orderCode): ?array
    {
        $sql = 'SELECT o.*, u.username, u.full_name, u.email,
                       p.provider AS payment_provider, p.status AS payment_status,
                       p.reference_code, p.transaction_id, p.amount AS payment_amount
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                LEFT JOIN payments p ON p.order_id = o.id
                WHERE o.order_code = :code LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['code' => $orderCode]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['items'] = $this->itemsByOrderIds([(int) $row['id']])[(int) $row['id']] ?? [];
        return $row;
    }

    public function findByCodeAndUser(string $orderCode, int $userId): ?array
    {
        $order = $this->findByCode($orderCode);
        if (!$order || (int) $order['user_id'] !== $userId) {
            return null;
        }
        return $order;
    }

    public function findByUser(int $userId): array
    {
        $sql = 'SELECT o.*, p.provider AS payment_provider, p.status AS payment_status, p.transaction_id
                FROM orders o
                LEFT JOIN payments p ON p.order_id = o.id
                WHERE o.user_id = :uid
                ORDER BY o.created_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        $orders = $stmt->fetchAll();
        return $this->hydrateItems($orders);
    }

    public function allForAdmin(?string $status = null, ?string $keyword = null): array
    {
        $where = [];
        $params = [];
        if ($status !== null && $status !== '') {
            $where[] = 'o.status = :status';
            $params['status'] = $status;
        }
        if ($keyword !== null && trim($keyword) !== '') {
            $kw = '%' . mb_strtolower(trim($keyword)) . '%';
            $where[] = '(LOWER(o.order_code) LIKE :k1 OR LOWER(u.username) LIKE :k2 OR LOWER(u.email) LIKE :k3)';
            $params['k1'] = $kw;
            $params['k2'] = $kw;
            $params['k3'] = $kw;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "SELECT o.*, u.username, u.full_name, u.email,
                       p.provider AS payment_provider, p.status AS payment_status, p.transaction_id
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                LEFT JOIN payments p ON p.order_id = o.id
                {$whereSql}
                ORDER BY o.created_at DESC LIMIT 200";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $this->hydrateItems($stmt->fetchAll());
    }

    public function hasUserPurchasedProduct(int $userId, int $productId): bool
    {
        $sql = 'SELECT 1 FROM order_items oi
                INNER JOIN orders o ON o.id = oi.order_id
                WHERE o.user_id = :uid AND oi.product_id = :pid AND o.status = "PAID"
                LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        return (bool) $stmt->fetchColumn();
    }

    public function findPurchasedOrderItem(int $userId, int $productId): ?array
    {
        $sql = 'SELECT oi.*, o.order_code, o.paid_at,
                       p.slug AS product_slug, p.product_code, p.version AS latest_version,
                       p.file_path, p.file_original_name, p.file_size, p.external_download_url,
                       p.docs_url, p.demo_url
                FROM order_items oi
                INNER JOIN orders o ON o.id = oi.order_id
                INNER JOIN products p ON p.id = oi.product_id
                WHERE o.user_id = :uid AND oi.product_id = :pid AND o.status = "PAID"
                ORDER BY o.paid_at DESC LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['uid' => $userId, 'pid' => $productId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function libraryByUser(int $userId): array
    {
        $sql = 'SELECT oi.*, o.order_code, o.paid_at,
                       p.slug AS product_slug, p.product_code, p.version AS latest_version,
                       p.thumbnail_url, p.tech_stack, p.docs_url, p.demo_url, p.file_size,
                       c.name AS category_name
                FROM order_items oi
                INNER JOIN orders o ON o.id = oi.order_id
                INNER JOIN products p ON p.id = oi.product_id
                INNER JOIN categories c ON c.id = p.category_id
                WHERE o.user_id = :uid AND o.status = "PAID"
                ORDER BY o.paid_at DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $orderId, string $status, ?string $note = null, ?string $paidAt = null): void
    {
        $sql = 'UPDATE orders SET status = :status, updated_at = :u';
        $params = ['status' => $status, 'u' => now_utc(), 'id' => $orderId];
        if ($note !== null) {
            $sql .= ', payment_note = :note';
            $params['note'] = $note;
        }
        if ($paidAt !== null) {
            $sql .= ', paid_at = :paid_at';
            $params['paid_at'] = $paidAt;
        }
        $sql .= ' WHERE id = :id';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
    }

    public function findOverduePending(string $nowUtc): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM orders WHERE status = "PENDING_PAYMENT" AND expires_at IS NOT NULL AND expires_at < :now'
        );
        $stmt->execute(['now' => $nowUtc]);
        return $stmt->fetchAll();
    }

    public function updateLicenseDomain(int $orderItemId, int $userId, ?string $domain): bool
    {
        $sql = 'SELECT oi.id FROM order_items oi
                INNER JOIN orders o ON o.id = oi.order_id
                WHERE oi.id = :id AND o.user_id = :uid AND o.status = "PAID" LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['id' => $orderItemId, 'uid' => $userId]);
        if (!$stmt->fetchColumn()) {
            return false;
        }
        $upd = Database::connection()->prepare('UPDATE order_items SET licensed_domain = :d WHERE id = :id');
        $upd->execute(['d' => $domain, 'id' => $orderItemId]);
        return true;
    }

    public function setLicenseStatus(int $orderItemId, string $status): void
    {
        $stmt = Database::connection()->prepare('UPDATE order_items SET license_status = :s WHERE id = :id');
        $stmt->execute(['s' => $status, 'id' => $orderItemId]);
    }

    public function findLicenseByKeyOrDomain(string $query, string $type = 'key'): ?array
    {
        $base = 'SELECT oi.license_key, oi.licensed_domain, oi.license_status, oi.product_name, oi.product_version,
                        o.paid_at, o.status AS order_status, p.product_code, p.slug AS product_slug
                 FROM order_items oi
                 INNER JOIN orders o ON o.id = oi.order_id
                 INNER JOIN products p ON p.id = oi.product_id
                 WHERE o.status = "PAID" ';
        if ($type === 'domain') {
            $stmt = Database::connection()->prepare($base . 'AND LOWER(oi.licensed_domain) = LOWER(:q) ORDER BY o.paid_at DESC LIMIT 1');
        } else {
            $stmt = Database::connection()->prepare($base . 'AND UPPER(oi.license_key) = UPPER(:q) LIMIT 1');
        }
        $stmt->execute(['q' => trim($query)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function hydrateItems(array $orders): array
    {
        if ($orders === []) {
            return [];
        }
        $ids = array_map(static fn(array $o): int => (int) $o['id'], $orders);
        $grouped = $this->itemsByOrderIds($ids);
        foreach ($orders as &$order) {
            $order['items'] = $grouped[(int) $order['id']] ?? [];
        }
        return $orders;
    }

    private function itemsByOrderIds(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT oi.*, p.slug AS product_slug, p.product_code
                FROM order_items oi
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE oi.order_id IN ({$placeholders})
                ORDER BY oi.id ASC";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($orderIds);
        $grouped = [];
        foreach ($stmt->fetchAll() as $item) {
            $grouped[(int) $item['order_id']][] = $item;
        }
        return $grouped;
    }
}
