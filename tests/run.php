<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/autoload.php';
require_once dirname(__DIR__) . '/database/seeder.php';

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;
use App\Repositories\CouponRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\DownloadService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use App\Services\SettingService;
use App\Services\VietQrService;
use App\Services\VnPayService;

Env::set('APP_ENV', 'local');
Env::set('APP_KEY', 'test-32-byte-secret-key-for-aes-gcm-encryption');
Env::set('ALLOW_PAYMENT_SIMULATION', 'true');
Env::set('SEPAY_WEBHOOK_SECRET', 'test-sepay-secret');
Env::set('CASSO_SECURE_TOKEN', 'test-casso-token');
Env::set('VNPAY_TMN_CODE', 'TESTTMN');
Env::set('VNPAY_HASH_SECRET', 'TESTVNPAYSECRET1234567890');

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON;');
$pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema_sqlite.sql'));
Database::setConnection($pdo, 'sqlite');
seed_codevault_database($pdo);

$passed = 0;
$failed = 0;

function test_case(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  [PASS] {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
    }
}

function assert_true(bool $cond, string $msg = 'Assertion failed'): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function assert_eq(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($msg ? $msg . ': ' : '') . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assert_throws(callable $fn, int $expectedCode): void
{
    try {
        $fn();
    } catch (AppException $e) {
        if ($e->statusCode() !== $expectedCode) {
            throw new RuntimeException("Expected HTTP {$expectedCode}, got {$e->statusCode()} ({$e->getMessage()})");
        }
        return;
    }
    throw new RuntimeException("Expected AppException({$expectedCode}) but nothing was thrown.");
}

echo "\n=== CodeVault Store PHP Test Suite ===\n\n";

test_case('Public registration always creates CUSTOMER role', function (): void {
    $auth = new AuthService();
    $user = $auth->register([
        'username' => 'newbuyer',
        'full_name' => 'Buyer Test',
        'email' => 'newbuyer@example.com',
        'password' => 'Secret@123',
        'password_confirmation' => 'Secret@123',
        'role' => 'ADMIN', // Must be ignored!
    ]);
    assert_eq('CUSTOMER', $user['role']);
    Auth::logout();
});

test_case('Encrypted settings preserve existing secret when left blank on save', function () use ($pdo): void {
    $settings = new SettingService();
    $settings->saveAll([
        'store_name' => 'CodeVault Pro',
        'sepay_webhook_secret' => 'super-secret-999',
    ]);
    assert_eq('super-secret-999', $settings->get('sepay_webhook_secret'));

    // Verify encrypted at rest in DB
    $raw = (string) $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'sepay_webhook_secret'")->fetchColumn();
    assert_true(str_starts_with($raw, 'enc:v1:'), 'Secret must be encrypted with AES-256-GCM');

    // Save again with blank secret — must preserve existing secret!
    $settings->saveAll([
        'store_name' => 'CodeVault Store',
        'sepay_webhook_secret' => '',
    ]);
    assert_eq('super-secret-999', $settings->get('sepay_webhook_secret'));
});

test_case('Public product catalog hides private file_path & external_download_url', function (): void {
    $repo = new ProductRepository();
    $result = $repo->searchPublic([], 1, 9);
    assert_true($result['total'] >= 6, 'Seeded products should exist');
    foreach ($result['items'] as $p) {
        assert_true(!array_key_exists('file_path', $p), 'Public product must not expose file_path');
        assert_true(!array_key_exists('external_download_url', $p), 'Public product must not expose external_download_url');
    }
});

test_case('Coupon calculation supports PERCENT with max_discount cap', function (): void {
    $coupons = new CouponService();
    $calc = $coupons->validateAndCalculate('CODEVAULT10', 4000000);
    assert_eq(300000.0, $calc['discount']); // Capped at 300k instead of 400k
    assert_eq(3700000.0, $calc['final_total']);
});

test_case('Checkout, order expiration releases coupon, and late SePay webhook revives EXPIRED -> PAID', function () use ($pdo): void {
    $user = (new UserRepository())->findByUsernameOrEmail('customer');
    $products = (new ProductRepository())->searchPublic([], 1, 5)['items'];
    $productId = (int) $products[0]['id'];

    $cart = new CartService();
    $cart->add((int) $user['id'], $productId);

    $orderService = new OrderService();
    $order = $orderService->checkoutFromCart((int) $user['id'], 'VIETQR', 'CODEVAULT10');
    assert_eq('PENDING_PAYMENT', $order['status']);
    assert_eq('CODEVAULT10', $order['coupon_code']);

    $couponRepo = new CouponRepository();
    assert_eq(1, (int) $couponRepo->findByCode('CODEVAULT10')['used_count']);

    // Force order expiry in past and expire overdue orders
    $pdo->prepare('UPDATE orders SET expires_at = :exp WHERE id = :id')
        ->execute(['exp' => gmdate('Y-m-d H:i:s', time() - 600), 'id' => $order['id']]);
    $expiredCount = $orderService->expireOverdueOrders();
    assert_eq(1, $expiredCount);
    assert_eq(0, (int) $couponRepo->findByCode('CODEVAULT10')['used_count'], 'Coupon slot must roll back on expiry');

    // Late SePay webhook arrives -> must revive EXPIRED -> PAID & restore coupon used_count!
    $paymentService = new PaymentService();
    $res = $paymentService->processSepayWebhook(
        null,
        'Apikey super-secret-999',
        [
            'transferType' => 'in',
            'transferAmount' => (float) $order['total'],
            'content' => 'Thanh toan don hang ' . $order['order_code'],
            'id' => 'SEPAY-LATE-001',
        ]
    );
    assert_eq('PAID', $res['status']);
    assert_true($res['revived_from_expired'] === true, 'Order should be marked revived from expired');
    assert_eq(1, (int) $couponRepo->findByCode('CODEVAULT10')['used_count'], 'Coupon slot restored on revival');

    // Idempotent duplicate webhook must succeed cleanly without error
    $dup = $paymentService->processSepayWebhook(
        'super-secret-999',
        null,
        [
            'transferType' => 'in',
            'transferAmount' => (float) $order['total'],
            'content' => $order['order_code'],
            'id' => 'SEPAY-LATE-001',
        ]
    );
    assert_true($dup['idempotent'] === true);
});

test_case('Duplicate ownership blocks re-adding to cart; secure download & verified review succeed', function (): void {
    $user = (new UserRepository())->findByUsernameOrEmail('customer');
    $products = (new ProductRepository())->searchPublic([], 1, 5)['items'];
    $ownedId = (int) $products[0]['id'];
    $unownedId = (int) $products[1]['id'];

    // Owned product blocked from cart
    assert_throws(fn() => (new CartService())->add((int) $user['id'], $ownedId), 409);

    // Owned product download succeeds & logs
    $grant = (new DownloadService())->authorizeAndLog((int) $user['id'], $ownedId, '127.0.0.1', 'PHPUnit');
    assert_eq('stream', $grant['mode']);
    assert_true(str_starts_with($grant['license_key'], 'CVLT-'));

    // Unowned product download & review blocked (403)
    assert_throws(fn() => (new DownloadService())->authorizeAndLog((int) $user['id'], $unownedId, '127.0.0.1', 'PHPUnit'), 403);
    assert_throws(fn() => (new ReviewService())->submit((int) $user['id'], $unownedId, 5, 'Chưa mua'), 403);

    // Owned product review succeeds once, duplicate blocked (409)
    (new ReviewService())->submit((int) $user['id'], $ownedId, 5, 'Mã nguồn rất sạch và dễ cài!');
    assert_throws(fn() => (new ReviewService())->submit((int) $user['id'], $ownedId, 4, 'Đánh giá lần 2'), 409);

    // License domain binding & public lookup
    $orderRepo = new OrderRepository();
    $lib = $orderRepo->libraryByUser((int) $user['id']);
    assert_true($orderRepo->updateLicenseDomain((int) $lib[0]['id'], (int) $user['id'], 'shop.example.com'));
    $found = $orderRepo->findLicenseByKeyOrDomain('shop.example.com', 'domain');
    assert_eq($lib[0]['license_key'], $found['license_key']);

    // Revoking license blocks download
    $orderRepo->setLicenseStatus((int) $lib[0]['id'], 'REVOKED');
    assert_throws(fn() => (new DownloadService())->authorizeAndLog((int) $user['id'], $ownedId, '127.0.0.1', 'PHPUnit'), 403);
});

test_case('Casso batch webhook & VNPay HMAC-SHA512 verification (valid + tampered)', function (): void {
    $user = (new UserRepository())->findByUsernameOrEmail('customer');
    $products = (new ProductRepository())->searchPublic([], 1, 5)['items'];

    // Casso batch webhook
    $order1 = (new OrderService())->buyNow((int) $user['id'], (int) $products[1]['id'], 'VIETQR');
    $paymentService = new PaymentService();
    assert_throws(fn() => $paymentService->processCassoWebhook('wrong-token', ['data' => []]), 401);
    $cassoRes = $paymentService->processCassoWebhook('test-casso-token', [
        'error' => 0,
        'data' => [[
            'id' => 98765,
            'tid' => 'MB-TX-98765',
            'amount' => (float) $order1['total'],
            'description' => 'CK ' . $order1['order_code'],
        ]],
    ]);
    assert_eq(1, $cassoRes['processed_count']);

    // VNPay signed callback + tampered signature rejection
    $order2 = (new OrderService())->buyNow((int) $user['id'], (int) $products[2]['id'], 'VNPAY');
    $vnPay = new VnPayService();
    $url = $vnPay->createPaymentUrl($order2, 'http://127.0.0.1:8000/payments/vnpay/return');
    assert_true(str_contains($url, 'vnp_SecureHash='));

    $params = [
        'vnp_Amount' => (string) ((int) round((float) $order2['total'] * 100)),
        'vnp_ResponseCode' => '00',
        'vnp_TransactionNo' => '14567890',
        'vnp_TxnRef' => $order2['order_code'],
    ];
    ksort($params);
    $hashData = implode('&', array_map(fn($k, $v) => urlencode($k) . '=' . urlencode($v), array_keys($params), $params));
    $params['vnp_SecureHash'] = hash_hmac('sha512', $hashData, 'TESTVNPAYSECRET1234567890');

    // Tampered amount must fail signature check
    $tampered = $params;
    $tampered['vnp_Amount'] = '100';
    assert_throws(fn() => $paymentService->processVnPayCallback($tampered), 400);

    // Valid callback marks PAID
    $vnpRes = $paymentService->processVnPayCallback($params);
    assert_eq('PAID', $vnpRes['status']);
});

test_case('Payment simulator is strictly blocked (403) in production', function (): void {
    $user = (new UserRepository())->findByUsernameOrEmail('customer');
    $products = (new ProductRepository())->searchPublic([], 1, 6)['items'];
    $order = (new OrderService())->buyNow((int) $user['id'], (int) $products[3]['id'], 'VIETQR');

    Env::set('APP_ENV', 'production');
    assert_throws(fn() => (new PaymentService())->simulatePayment($order['order_code'], (int) $user['id']), 403);

    Env::set('APP_ENV', 'local');
    $res = (new PaymentService())->simulatePayment($order['order_code'], (int) $user['id']);
    assert_eq('PAID', $res['status']);
});

test_case('VietQR service generates valid QR URL with order code & amount', function (): void {
    $qr = (new VietQrService())->buildPaymentInfo('CV-20261217-AABBCCDD', 1890000);
    assert_true(str_contains($qr['qr_url'], 'img.vietqr.io/image/MB-0123456789-compact2.png'));
    assert_true(str_contains($qr['qr_url'], 'amount=1890000'));
    assert_true(str_contains($qr['qr_url'], 'addInfo=CV-20261217-AABBCCDD'));
});

test_case('Email OTP login auto-provisions new CUSTOMER, rejects wrong/reused codes', function (): void {
    $auth = new AuthService();
    $res = $auth->sendEmailLoginCode('otpuser@example.com', '10.0.0.1');
    assert_true(!empty($res['dev_code']) && strlen($res['dev_code']) === 6, 'Local mode must return 6-digit dev OTP');

    // Wrong code must fail (401)
    assert_throws(fn() => $auth->verifyEmailLoginCode('otpuser@example.com', '000000', '10.0.0.1'), 401);

    // Valid code logs in and auto-creates CUSTOMER
    $user = $auth->verifyEmailLoginCode('otpuser@example.com', $res['dev_code'], '10.0.0.1');
    assert_eq('CUSTOMER', $user['role']);
    assert_eq('otpuser@example.com', $user['email']);
    Auth::logout();

    // Reusing consumed code must fail (422)
    assert_throws(fn() => $auth->verifyEmailLoginCode('otpuser@example.com', $res['dev_code'], '10.0.0.1'), 422);
});

test_case('Email-only registration (optional username) & password reset via Email OTP', function (): void {
    $auth = new AuthService();
    $user = $auth->register([
        'full_name' => 'Tran Minh Anh',
        'email' => 'minhanh.dev@example.com',
        'password' => 'OldPass@123',
        'password_confirmation' => 'OldPass@123',
    ]);
    assert_true($user['username'] !== '', 'Username must be auto-generated from email');
    Auth::logout();

    $reset = $auth->sendPasswordResetCode('minhanh.dev@example.com', '10.0.0.2');
    assert_true(!empty($reset['dev_code']));
    $auth->resetPasswordWithCode('minhanh.dev@example.com', $reset['dev_code'], 'NewPass@456', 'NewPass@456', '10.0.0.2');

    // Old password fails, new password succeeds via email login
    assert_throws(fn() => $auth->login('minhanh.dev@example.com', 'OldPass@123', '10.0.0.2'), 401);
    $loggedIn = $auth->login('minhanh.dev@example.com', 'NewPass@456', '10.0.0.2');
    assert_eq('minhanh.dev@example.com', $loggedIn['email']);
    Auth::logout();
});

test_case('Admin Dashboard Go-Live checklist & safe category/product deletion guards', function (): void {
    $metrics = (new \App\Services\DashboardService())->getAdminMetrics();
    assert_true(isset($metrics['checklist']['items']) && count($metrics['checklist']['items']) === 6);

    $catRepo = new \App\Repositories\CategoryRepository();
    $emptyCatId = $catRepo->create(['name' => 'Temp Cat', 'slug' => 'temp-cat', 'active' => true]);
    assert_eq(0, $catRepo->countProducts($emptyCatId));
    $catRepo->delete($emptyCatId);
    assert_eq(null, $catRepo->findById($emptyCatId));

    $prodRepo = new ProductRepository();
    $products = $prodRepo->searchPublic([], 1, 1)['items'];
    assert_true($prodRepo->hasOrderItems((int) $products[0]['id']), 'Purchased product must report existing order items');
});

test_case('Google OAuth URL builder, first-time auto-provision & existing email account linking', function (): void {
    $settings = new SettingService();
    $settings->saveAll([
        'google_client_id' => '12345.apps.googleusercontent.com',
        'google_client_secret' => 'GOCSPX-secret-value',
    ]);
    $oauth = new \App\Services\GoogleOAuthService();
    assert_true($oauth->isConfigured());
    $authUrl = $oauth->buildAuthorizationUrl('state-xyz');
    assert_true(str_contains($authUrl, 'accounts.google.com/o/oauth2/v2/auth'));
    assert_true(str_contains($authUrl, 'state=state-xyz'));

    $auth = new AuthService();
    // Brand new Google account -> auto-provisions CUSTOMER
    $gUser = $auth->loginWithGoogleProfile([
        'google_id' => 'google-sub-1001',
        'email' => 'googlebuyer@example.com',
        'name' => 'Google Buyer',
        'avatar_url' => 'https://example.com/a.png',
    ]);
    assert_eq('CUSTOMER', $gUser['role']);
    assert_eq('google-sub-1001', $gUser['google_id']);
    Auth::logout();

    // Existing account linked by email -> logs in same user and binds google_id
    $existing = (new UserRepository())->findByUsernameOrEmail('minhanh.dev@example.com');
    $linked = $auth->loginWithGoogleProfile([
        'google_id' => 'google-sub-2002',
        'email' => 'minhanh.dev@example.com',
        'name' => 'Tran Minh Anh',
        'avatar_url' => null,
    ]);
    assert_eq((int) $existing['id'], (int) $linked['id']);
    assert_eq('google-sub-2002', $linked['google_id']);
    Auth::logout();
});

test_case('Free phone number registration & login with +84 / 09 normalization', function (): void {
    $auth = new AuthService();
    $u = $auth->register([
        'full_name' => 'Le Quoc Bao',
        'email' => 'baole@example.com',
        'phone' => '+84 912 345 678',
        'password' => 'PhonePass@123',
        'password_confirmation' => 'PhonePass@123',
    ]);
    assert_eq('0912345678', $u['phone']);
    Auth::logout();

    // Login using 09 format or +84 format both work
    $logged = $auth->login('0912345678', 'PhonePass@123', '10.0.0.9');
    assert_eq((int) $u['id'], (int) $logged['id']);
    Auth::logout();
});

test_case('ArticleRenderer generates TOC, rich blocks, YouTube embed & neutralizes XSS', function (): void {
    $md = "## Giới thiệu tổng quan\n"
        . "Đây là **mã nguồn** với <script>alert(1)</script> và [link độc](javascript:alert(1)).\n\n"
        . "### Tính năng nổi bật\n"
        . "- Thanh toán tự động\n"
        . "- Giao file ZIP\n\n"
        . "| Gói | Giá |\n| --- | --- |\n| Standard | 990k |\n\n"
        . "![Ảnh demo](/uploads/articles/demo.png)\n\n"
        . "[youtube](https://www.youtube.com/watch?v=dQw4w9WgXcQ)\n";

    $res = \App\Services\ArticleRenderer::render($md);
    assert_eq(2, count($res['toc']));
    assert_true(!str_contains($res['html'], '<script>'), 'Raw script tag must be escaped');
    assert_true(!str_contains($res['html'], 'javascript:'), 'javascript: links must be stripped');
    assert_true(str_contains($res['html'], '<table>'), 'Markdown table must render');
    assert_true(str_contains($res['html'], 'data-lightbox="/uploads/articles/demo.png"'), 'Image lightbox must render');
    assert_true(str_contains($res['html'], 'youtube-nocookie.com/embed/dQw4w9WgXcQ'), 'YouTube embed must render');
});

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
