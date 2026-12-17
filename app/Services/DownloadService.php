<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\DownloadLogRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;

final class DownloadService
{
    public function __construct(
        private readonly OrderRepository $orders = new OrderRepository(),
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly DownloadLogRepository $logs = new DownloadLogRepository()
    ) {
    }

    /**
     * Authorizes download for a verified PAID buyer with an ACTIVE license, logs it, and returns delivery info.
     * @return array{mode:string, absolute_path?:string, download_name?:string, redirect_url?:string, license_key:string}
     */
    public function authorizeAndLog(int $userId, int $productId, string $ip, string $userAgent): array
    {
        $item = $this->orders->findPurchasedOrderItem($userId, $productId);
        if (!$item) {
            throw new AppException('Bạn chưa mua mã nguồn này hoặc đơn hàng chưa được thanh toán.', 403);
        }
        if (($item['license_status'] ?? 'ACTIVE') !== 'ACTIVE') {
            throw new AppException('Giấy phép của bạn cho mã nguồn này đang bị tạm khóa hoặc đã thu hồi.', 403);
        }

        $this->logs->log($userId, $productId, (int) $item['id'], $ip, $userAgent);
        $this->products->incrementDownloadCount($productId);

        if (!empty($item['file_path'])) {
            $safeRel = basename((string) $item['file_path']);
            $abs = STORAGE_PATH . '/packages/' . $safeRel;
            if (is_file($abs)) {
                return [
                    'mode' => 'stream',
                    'absolute_path' => $abs,
                    'download_name' => (string) ($item['file_original_name'] ?: ($item['product_code'] . '-v' . $item['latest_version'] . '.zip')),
                    'license_key' => (string) $item['license_key'],
                ];
            }
        }

        if (!empty($item['external_download_url'])) {
            return [
                'mode' => 'redirect',
                'redirect_url' => (string) $item['external_download_url'],
                'license_key' => (string) $item['license_key'],
            ];
        }

        throw new AppException('Gói tải xuống của mã nguồn này đang được cập nhật. Vui lòng liên hệ hỗ trợ.', 404);
    }
}
