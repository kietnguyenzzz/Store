<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;

final class VnPayService
{
    public function __construct(
        private readonly SettingService $settings = new SettingService()
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->settings->get('vnpay_tmn_code', '') !== ''
            && $this->settings->get('vnpay_hash_secret', '') !== '';
    }

    public function createPaymentUrl(array $order, string $returnUrl, string $clientIp = '127.0.0.1'): string
    {
        $tmnCode = $this->settings->get('vnpay_tmn_code', '');
        $hashSecret = $this->settings->get('vnpay_hash_secret', '');
        $vnpUrl = $this->settings->get('vnpay_url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');

        if ($tmnCode === '' || $hashSecret === '') {
            throw new AppException('Cổng thanh toán VNPay chưa được cấu hình. Vui lòng chọn VietQR hoặc cấu hình trong Admin Settings.', 503);
        }

        $nowVn = time() + 7 * 3600;
        $expireVn = $nowVn + 30 * 60;

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_TmnCode' => $tmnCode,
            'vnp_Amount' => (int) round((float) $order['total'] * 100),
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => gmdate('YmdHis', $nowVn),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $clientIp,
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan don hang ' . $order['order_code'],
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_TxnRef' => $order['order_code'],
            'vnp_ExpireDate' => gmdate('YmdHis', $expireVn),
        ];

        ksort($params);
        $hashData = $this->buildHashData($params);
        $secureHash = hash_hmac('sha512', $hashData, $hashSecret);

        return $vnpUrl . '?' . $hashData . '&vnp_SecureHash=' . $secureHash;
    }

    public function verifySignature(array $queryParams): bool
    {
        $hashSecret = $this->settings->get('vnpay_hash_secret', '');
        $providedHash = (string) ($queryParams['vnp_SecureHash'] ?? '');
        if ($hashSecret === '' || $providedHash === '') {
            return false;
        }

        $filtered = [];
        foreach ($queryParams as $k => $v) {
            if (str_starts_with((string) $k, 'vnp_') && $k !== 'vnp_SecureHash' && $k !== 'vnp_SecureHashType') {
                $filtered[$k] = (string) $v;
            }
        }
        ksort($filtered);
        $expected = hash_hmac('sha512', $this->buildHashData($filtered), $hashSecret);
        return hash_equals(strtolower($expected), strtolower($providedHash));
    }

    private function buildHashData(array $sortedParams): string
    {
        $parts = [];
        foreach ($sortedParams as $k => $v) {
            $parts[] = urlencode((string) $k) . '=' . urlencode((string) $v);
        }
        return implode('&', $parts);
    }
}
