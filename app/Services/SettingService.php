<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Repositories\SettingRepository;

final class SettingService
{
    public const SECRET_KEYS = [
        'sepay_webhook_secret',
        'casso_secure_token',
        'vnpay_hash_secret',
        'smtp_password',
        'google_client_secret',
    ];

    private const ENV_FALLBACKS = [
        'store_name' => 'APP_NAME',
        'bank_code' => 'BANK_CODE',
        'bank_account_no' => 'BANK_ACCOUNT_NO',
        'bank_account_name' => 'BANK_ACCOUNT_NAME',
        'sepay_webhook_secret' => 'SEPAY_WEBHOOK_SECRET',
        'casso_secure_token' => 'CASSO_SECURE_TOKEN',
        'vnpay_tmn_code' => 'VNPAY_TMN_CODE',
        'vnpay_hash_secret' => 'VNPAY_HASH_SECRET',
        'vnpay_url' => 'VNPAY_URL',
        'order_expiry_minutes' => 'ORDER_EXPIRY_MINUTES',
        'smtp_host' => 'SMTP_HOST',
        'smtp_port' => 'SMTP_PORT',
        'smtp_encryption' => 'SMTP_ENCRYPTION',
        'smtp_username' => 'SMTP_USERNAME',
        'smtp_password' => 'SMTP_PASSWORD',
        'smtp_from_email' => 'SMTP_FROM_EMAIL',
        'smtp_from_name' => 'SMTP_FROM_NAME',
        'google_client_id' => 'GOOGLE_CLIENT_ID',
        'google_client_secret' => 'GOOGLE_CLIENT_SECRET',
    ];

    private static ?array $cache = null;

    public function __construct(
        private readonly SettingRepository $repo = new SettingRepository()
    ) {
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    public function get(string $key, string $default = ''): string
    {
        $all = $this->loadAll();
        $dbVal = $all[$key] ?? null;
        if ($dbVal !== null && trim((string) $dbVal) !== '') {
            return in_array($key, self::SECRET_KEYS, true)
                ? $this->decrypt((string) $dbVal)
                : (string) $dbVal;
        }
        $envKey = self::ENV_FALLBACKS[$key] ?? null;
        if ($envKey !== null) {
            $envVal = Env::get($envKey, '');
            if ($envVal !== '') {
                return $envVal;
            }
        }
        return $default;
    }

    public function hasSecret(string $key): bool
    {
        return $this->get($key, '') !== '';
    }

    public function publicSettings(): array
    {
        return [
            'store_name' => $this->get('store_name', 'CodeVault Store'),
            'store_tagline' => $this->get('store_tagline', 'Kho mã nguồn chất lượng cao — Tự vận hành, sẵn sàng triển khai'),
            'announcement_text' => $this->get('announcement_text', 'Miễn phí hỗ trợ cài đặt lần đầu · Cập nhật mã nguồn trọn đời · Thanh toán VietQR tự động 24/7'),
            'support_telegram' => $this->get('support_telegram', 'https://t.me/codevaultstore'),
            'support_zalo' => $this->get('support_zalo', 'https://zalo.me/0900000000'),
            'support_email' => $this->get('support_email', 'support@codevault.store'),
            'company_tax_code' => $this->get('company_tax_code', ''),
        ];
    }

    public function adminFormValues(): array
    {
        return [
            'store_name' => $this->get('store_name', 'CodeVault Store'),
            'store_tagline' => $this->get('store_tagline', ''),
            'announcement_text' => $this->get('announcement_text', ''),
            'bank_code' => $this->get('bank_code', 'MB'),
            'bank_account_no' => $this->get('bank_account_no', ''),
            'bank_account_name' => $this->get('bank_account_name', ''),
            'order_expiry_minutes' => $this->get('order_expiry_minutes', '30'),
            'vnpay_tmn_code' => $this->get('vnpay_tmn_code', ''),
            'vnpay_url' => $this->get('vnpay_url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
            'support_telegram' => $this->get('support_telegram', ''),
            'support_zalo' => $this->get('support_zalo', ''),
            'support_email' => $this->get('support_email', ''),
            'company_tax_code' => $this->get('company_tax_code', ''),
            'smtp_host' => $this->get('smtp_host', ''),
            'smtp_port' => $this->get('smtp_port', '587'),
            'smtp_encryption' => $this->get('smtp_encryption', 'tls'),
            'smtp_username' => $this->get('smtp_username', ''),
            'smtp_from_email' => $this->get('smtp_from_email', ''),
            'smtp_from_name' => $this->get('smtp_from_name', ''),
            'google_client_id' => $this->get('google_client_id', ''),
            'has_sepay_webhook_secret' => $this->hasSecret('sepay_webhook_secret'),
            'has_casso_secure_token' => $this->hasSecret('casso_secure_token'),
            'has_vnpay_hash_secret' => $this->hasSecret('vnpay_hash_secret'),
            'has_smtp_password' => $this->hasSecret('smtp_password'),
            'has_google_client_secret' => $this->hasSecret('google_client_secret'),
        ];
    }

    public function saveAll(array $input): void
    {
        $plainKeys = [
            'store_name', 'store_tagline', 'announcement_text',
            'bank_code', 'bank_account_no', 'bank_account_name',
            'order_expiry_minutes', 'vnpay_tmn_code', 'vnpay_url',
            'support_telegram', 'support_zalo', 'support_email', 'company_tax_code',
            'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_from_email', 'smtp_from_name',
            'google_client_id',
        ];

        foreach ($plainKeys as $key) {
            if (array_key_exists($key, $input)) {
                $this->repo->upsert($key, trim((string) $input[$key]));
            }
        }

        // Preserve existing encrypted secrets when left blank in Admin form
        foreach (self::SECRET_KEYS as $secretKey) {
            $incoming = trim((string) ($input[$secretKey] ?? ''));
            if ($incoming !== '') {
                $this->repo->upsert($secretKey, $this->encrypt($incoming));
            }
        }

        self::clearCache();
    }

    private function loadAll(): array
    {
        if (self::$cache === null) {
            self::$cache = $this->repo->all();
        }
        return self::$cache;
    }

    private function encrypt(string $plaintext): string
    {
        $key = $this->encryptionKey();
        if ($key === null || !function_exists('openssl_encrypt')) {
            return $plaintext;
        }
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            return $plaintext;
        }
        return 'enc:v1:' . base64_encode($iv . $tag . $ciphertext);
    }

    private function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, 'enc:v1:')) {
            return $stored;
        }
        $key = $this->encryptionKey();
        if ($key === null) {
            return '';
        }
        $raw = base64_decode(substr($stored, 7), true);
        if ($raw === false || strlen($raw) < 28) {
            return '';
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $decrypted = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $decrypted === false ? '' : $decrypted;
    }

    private function encryptionKey(): ?string
    {
        $rawKey = Env::get('APP_KEY', '');
        if ($rawKey === '') {
            return null;
        }
        return hash('sha256', $rawKey, true);
    }
}
