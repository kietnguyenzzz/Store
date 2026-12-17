<?php
declare(strict_types=1);

namespace App\Services;

final class VietQrService
{
    public function __construct(
        private readonly SettingService $settings = new SettingService()
    ) {
    }

    public function buildPaymentInfo(string $orderCode, float $amount): array
    {
        $bankCode = strtoupper($this->settings->get('bank_code', 'MB'));
        $accountNo = preg_replace('/\s+/', '', $this->settings->get('bank_account_no', '0123456789')) ?: '0123456789';
        $accountName = strtoupper($this->settings->get('bank_account_name', 'CODEVAULT STORE'));
        $intAmount = (int) round($amount);

        $qrUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($bankCode),
            rawurlencode($accountNo),
            $intAmount,
            rawurlencode($orderCode),
            rawurlencode($accountName)
        );

        return [
            'bank_code' => $bankCode,
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'amount' => $intAmount,
            'content' => $orderCode,
            'qr_url' => $qrUrl,
        ];
    }
}
