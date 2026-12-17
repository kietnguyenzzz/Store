<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class PaymentRepository
{
    public function create(array $data): int
    {
        $now = now_utc();
        $stmt = Database::connection()->prepare(
            'INSERT INTO payments (order_id, provider, status, reference_code, transaction_id, amount, raw_payload, paid_at, created_at, updated_at)
             VALUES (:order_id, :provider, :status, :reference_code, NULL, :amount, NULL, NULL, :c, :u)'
        );
        $stmt->execute([
            'order_id' => $data['order_id'],
            'provider' => $data['provider'],
            'status' => $data['status'] ?? 'PENDING',
            'reference_code' => $data['reference_code'],
            'amount' => $data['amount'],
            'c' => $now,
            'u' => $now,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function findByOrderId(int $orderId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM payments WHERE order_id = :oid LIMIT 1');
        $stmt->execute(['oid' => $orderId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByReferenceCode(string $ref): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM payments WHERE UPPER(reference_code) = UPPER(:ref) LIMIT 1');
        $stmt->execute(['ref' => trim($ref)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByTransactionId(string $txId): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM payments WHERE transaction_id = :tx LIMIT 1');
        $stmt->execute(['tx' => $txId]);
        return (bool) $stmt->fetchColumn();
    }

    public function markPaid(int $paymentId, string $provider, string $transactionId, ?string $rawPayload, string $paidAt): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE payments
             SET status = "PAID", provider = :provider, transaction_id = :tx,
                 raw_payload = :raw, paid_at = :paid_at, updated_at = :u
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $paymentId,
            'provider' => $provider,
            'tx' => $transactionId,
            'raw' => $rawPayload,
            'paid_at' => $paidAt,
            'u' => $paidAt,
        ]);
    }

    public function updateStatusByOrderId(int $orderId, string $status): void
    {
        $stmt = Database::connection()->prepare('UPDATE payments SET status = :s, updated_at = :u WHERE order_id = :oid');
        $stmt->execute(['s' => $status, 'u' => now_utc(), 'oid' => $orderId]);
    }
}
