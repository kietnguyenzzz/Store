<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class DownloadLogRepository
{
    public function log(int $userId, int $productId, int $orderItemId, string $ip, string $userAgent): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO download_logs (user_id, product_id, order_item_id, ip_address, user_agent, downloaded_at)
             VALUES (:uid, :pid, :oiid, :ip, :ua, :dt)'
        );
        $stmt->execute([
            'uid' => $userId,
            'pid' => $productId,
            'oiid' => $orderItemId,
            'ip' => substr($ip, 0, 64),
            'ua' => substr($userAgent, 0, 255),
            'dt' => now_utc(),
        ]);
    }

    public function countByProduct(int $productId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM download_logs WHERE product_id = :pid');
        $stmt->execute(['pid' => $productId]);
        return (int) $stmt->fetchColumn();
    }
}
