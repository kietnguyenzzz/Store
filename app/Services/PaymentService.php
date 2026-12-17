<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Env;
use App\Repositories\CouponRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;

final class PaymentService
{
    public function __construct(
        private readonly OrderRepository $orders = new OrderRepository(),
        private readonly PaymentRepository $payments = new PaymentRepository(),
        private readonly CouponRepository $coupons = new CouponRepository(),
        private readonly SettingService $settings = new SettingService(),
        private readonly VnPayService $vnPay = new VnPayService()
    ) {
    }

    /**
     * Handles SePay webhook (supports both native SePay JSON & simplified test payload).
     */
    public function processSepayWebhook(?string $secretHeader, ?string $authHeader, array $payload): array
    {
        $expectedSecret = $this->settings->get('sepay_webhook_secret', '');
        $provided = $this->extractSepaySecret($secretHeader, $authHeader);

        if ($expectedSecret === '' || $provided === '' || !hash_equals($expectedSecret, $provided)) {
            throw new AppException('Webhook secret không hợp lệ.', 401);
        }

        if (isset($payload['transferType']) && strtolower((string) $payload['transferType']) !== 'in') {
            return ['ignored' => true, 'reason' => 'Not an incoming transfer'];
        }

        $content = (string) ($payload['content'] ?? $payload['description'] ?? '');
        $referenceCode = trim((string) ($payload['referenceCode'] ?? ''));
        $orderCode = $this->extractOrderCode($referenceCode . ' ' . $content);
        if ($orderCode === null) {
            throw new AppException('Không tìm thấy mã đơn hàng hợp lệ trong nội dung chuyển khoản.', 422);
        }

        $amount = (float) ($payload['transferAmount'] ?? $payload['amount'] ?? 0);
        $txId = trim((string) ($payload['transactionId'] ?? $payload['id'] ?? $payload['referenceCode'] ?? ''));
        if ($txId === '') {
            $txId = 'SEPAY-' . strtoupper(bin2hex(random_bytes(6)));
        }

        return $this->confirmPayment(
            orderCode: $orderCode,
            provider: 'SEPAY_VIETQR',
            transactionId: $txId,
            paidAmount: $amount,
            rawPayload: json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null
        );
    }

    /**
     * Handles Casso batch webhook ({ error: 0, data: [...] }) authenticated via secure-token header.
     */
    public function processCassoWebhook(?string $secureToken, array $payload): array
    {
        $expected = $this->settings->get('casso_secure_token', '');
        if ($expected === '' || !$secureToken || !hash_equals($expected, trim($secureToken))) {
            throw new AppException('Casso secure-token không hợp lệ.', 401);
        }

        $transactions = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $processed = [];

        foreach ($transactions as $tx) {
            if (!is_array($tx)) {
                continue;
            }
            $amount = (float) ($tx['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }
            $desc = (string) ($tx['description'] ?? '');
            $orderCode = $this->extractOrderCode($desc);
            if ($orderCode === null) {
                continue;
            }
            $txId = 'CASSO-' . (string) ($tx['tid'] ?? $tx['id'] ?? bin2hex(random_bytes(4)));
            try {
                $res = $this->confirmPayment(
                    orderCode: $orderCode,
                    provider: 'CASSO_VIETQR',
                    transactionId: $txId,
                    paidAmount: $amount,
                    rawPayload: json_encode($tx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null
                );
                $processed[] = $res;
            } catch (AppException $e) {
                app_log('casso', 'Skipped transaction: ' . $e->getMessage(), ['txId' => $txId, 'orderCode' => $orderCode]);
            }
        }

        return ['processed_count' => count($processed), 'results' => $processed];
    }

    /**
     * Handles VNPay IPN & Return URL verification.
     */
    public function processVnPayCallback(array $queryParams): array
    {
        if (!$this->vnPay->verifySignature($queryParams)) {
            throw new AppException('Chữ ký VNPay không hợp lệ.', 400);
        }

        $responseCode = (string) ($queryParams['vnp_ResponseCode'] ?? '');
        $orderCode = trim((string) ($queryParams['vnp_TxnRef'] ?? ''));
        $amountVnd = ((float) ($queryParams['vnp_Amount'] ?? 0)) / 100.0;
        $txId = 'VNPAY-' . (string) ($queryParams['vnp_TransactionNo'] ?? bin2hex(random_bytes(4)));

        if ($responseCode !== '00') {
            throw new AppException('Thanh toán VNPay không thành công (mã lỗi: ' . $responseCode . ').', 402);
        }

        return $this->confirmPayment(
            orderCode: $orderCode,
            provider: 'VNPAY',
            transactionId: $txId,
            paidAmount: $amountVnd,
            rawPayload: json_encode($queryParams, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null
        );
    }

    /**
     * Admin manual payment confirmation.
     */
    public function approveByAdmin(string $orderCode, string $adminUsername): array
    {
        $order = $this->orders->findByCode($orderCode);
        if (!$order) {
            throw new AppException('Không tìm thấy đơn hàng.', 404);
        }
        return $this->confirmPayment(
            orderCode: $orderCode,
            provider: 'MANUAL',
            transactionId: 'ADMIN-' . strtoupper(bin2hex(random_bytes(5))),
            paidAmount: (float) $order['total'],
            rawPayload: 'Approved manually by admin: ' . $adminUsername
        );
    }

    /**
     * Strictly dev-only simulator (blocked with 403 in production).
     */
    public function simulatePayment(string $orderCode, int $userId): array
    {
        if (!Env::isLocal() || !Env::bool('ALLOW_PAYMENT_SIMULATION', false)) {
            throw new AppException('Tính năng mô phỏng thanh toán đã bị vô hiệu hóa ở môi trường vận hành.', 403);
        }

        $order = $this->orders->findByCodeAndUser($orderCode, $userId);
        if (!$order) {
            throw new AppException('Không tìm thấy đơn hàng.', 404);
        }

        return $this->confirmPayment(
            orderCode: $orderCode,
            provider: 'SIMULATOR',
            transactionId: 'DEMO-' . strtoupper(bin2hex(random_bytes(5))),
            paidAmount: (float) $order['total'],
            rawPayload: 'Simulated payment in local dev mode'
        );
    }

    /**
     * Idempotent transactional payment confirmation.
     * Supports late-payment revival: EXPIRED -> PAID (never revives CANCELLED/REFUNDED).
     */
    public function confirmPayment(
        string $orderCode,
        string $provider,
        string $transactionId,
        float $paidAmount,
        ?string $rawPayload = null
    ): array {
        return Database::transaction(function () use ($orderCode, $provider, $transactionId, $paidAmount, $rawPayload): array {
            $order = $this->orders->findByCode($orderCode);
            if (!$order) {
                throw new AppException('Không tìm thấy đơn hàng: ' . $orderCode, 404);
            }
            $payment = $this->payments->findByOrderId((int) $order['id']);
            if (!$payment) {
                throw new AppException('Không tìm thấy giao dịch thanh toán cho đơn hàng.', 404);
            }

            // Idempotent return if already PAID
            if ($order['status'] === 'PAID' && $payment['status'] === 'PAID') {
                return [
                    'order_code' => $order['order_code'],
                    'status' => 'PAID',
                    'idempotent' => true,
                    'transaction_id' => $payment['transaction_id'],
                ];
            }

            if (in_array($order['status'], ['CANCELLED', 'REFUNDED'], true)) {
                throw new AppException('Đơn hàng đã bị hủy hoặc hoàn tiền, không thể tự động kích hoạt.', 409);
            }

            if ($this->payments->existsByTransactionId($transactionId)) {
                throw new AppException('Mã giao dịch này đã được sử dụng cho đơn hàng khác.', 409);
            }

            if ($paidAmount + 0.01 < (float) $order['total']) {
                throw new AppException('Số tiền thanh toán chưa đủ (' . format_vnd($paidAmount) . ' / ' . format_vnd($order['total']) . ').', 409);
            }

            $wasExpired = $order['status'] === 'EXPIRED';
            $now = now_utc();
            $note = $wasExpired
                ? 'Thanh toán trễ sau khi hết hạn — đã tự động kích hoạt (' . $provider . ')'
                : 'Đã thanh toán qua ' . $provider;

            $this->payments->markPaid((int) $payment['id'], $provider, $transactionId, $rawPayload, $now);
            $this->orders->updateStatus((int) $order['id'], 'PAID', $note, $now);

            // If order had expired and released its coupon slot, re-claim the coupon slot on revival
            if ($wasExpired && !empty($order['coupon_code'])) {
                $this->coupons->incrementUsed((string) $order['coupon_code']);
            }

            app_log('payment', 'Order paid', [
                'order_code' => $orderCode,
                'provider' => $provider,
                'tx' => $transactionId,
                'amount' => $paidAmount,
                'revived_from_expired' => $wasExpired,
            ]);

            return [
                'order_code' => $orderCode,
                'status' => 'PAID',
                'idempotent' => false,
                'revived_from_expired' => $wasExpired,
                'transaction_id' => $transactionId,
            ];
        });
    }

    private function extractSepaySecret(?string $secretHeader, ?string $authHeader): string
    {
        if ($secretHeader !== null && trim($secretHeader) !== '') {
            return trim($secretHeader);
        }
        if ($authHeader !== null && preg_match('/^(?:Apikey|Bearer)\s+(.+)$/i', trim($authHeader), $m)) {
            return trim($m[1]);
        }
        return '';
    }

    public function extractOrderCode(string $text): ?string
    {
        if (preg_match('/CV-\d{8}-[A-F0-9]{8}/i', $text, $m)) {
            return strtoupper($m[0]);
        }
        return null;
    }
}
