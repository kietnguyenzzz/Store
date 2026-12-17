<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/autoload.php';

use App\Controllers\AccountController;
use App\Controllers\Admin\AdminCategoryController;
use App\Controllers\Admin\AdminCouponController;
use App\Controllers\Admin\AdminDashboardController;
use App\Controllers\Admin\AdminOrderController;
use App\Controllers\Admin\AdminProductController;
use App\Controllers\Admin\AdminReviewController;
use App\Controllers\Admin\AdminSettingController;
use App\Controllers\Admin\AdminUserController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\HomeController;
use App\Controllers\LibraryController;
use App\Controllers\LicenseController;
use App\Controllers\PaymentWebhookController;
use App\Controllers\ReviewController;
use App\Core\AppException;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

Env::load();
$request = Request::capture();
if (!str_starts_with($request->path(), '/api/webhooks/') && $request->path() !== '/api/health') {
    Session::start();
    Session::hydrateOldInput();
}
$router = new Router();

// Public Storefront
$router->get('/', [HomeController::class, 'index']);
$router->get('/store', [CatalogController::class, 'index']);
$router->get('/source/{slug}', [CatalogController::class, 'detail']);
$router->get('/license-check', [LicenseController::class, 'index']);
$router->get('/sitemap.xml', [HomeController::class, 'sitemap']);

// Auth (Google OAuth + Email/Phone Password + Email OTP + Password Reset)
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/auth/google', [AuthController::class, 'redirectToGoogle']);
$router->get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
$router->post('/login/email/send', [AuthController::class, 'sendEmailCode']);
$router->post('/login/email/verify', [AuthController::class, 'verifyEmailCode']);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'sendResetCode']);
$router->post('/reset-password', [AuthController::class, 'resetPassword']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);

// Cart & Checkout & Orders
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/remove/{productId}', [CartController::class, 'remove']);
$router->post('/api/cart/coupon-preview', [CartController::class, 'previewCoupon']);
$router->post('/checkout', [CheckoutController::class, 'checkout']);
$router->post('/orders/buy-now', [CheckoutController::class, 'buyNow']);
$router->get('/orders', [CheckoutController::class, 'orders']);
$router->get('/orders/{code}', [CheckoutController::class, 'detail']);
$router->get('/orders/{code}/vnpay', [CheckoutController::class, 'payWithVnPay']);
$router->post('/orders/{code}/simulate-pay', [CheckoutController::class, 'simulatePay']);
$router->get('/payments/vnpay/return', [CheckoutController::class, 'vnPayReturn']);

// Library, Secure Downloads & Reviews
$router->get('/library', [LibraryController::class, 'index']);
$router->post('/library/{itemId}/domain', [LibraryController::class, 'bindDomain']);
$router->get('/downloads/{productId}', [LibraryController::class, 'download']);
$router->post('/source/{productId}/reviews', [ReviewController::class, 'store']);

// Customer Account & Wishlist
$router->get('/account/profile', [AccountController::class, 'profile']);
$router->post('/account/profile', [AccountController::class, 'updateProfile']);
$router->post('/account/password', [AccountController::class, 'changePassword']);
$router->get('/account/wishlist', [AccountController::class, 'wishlist']);
$router->post('/account/wishlist/toggle', [AccountController::class, 'toggleWishlist']);

// API & Payment Webhooks (CSRF disabled on external webhook endpoints)
$router->get('/api/health', [PaymentWebhookController::class, 'health']);
$router->get('/api/orders/{code}/status', [CheckoutController::class, 'statusApi']);
$router->post('/api/webhooks/sepay', [PaymentWebhookController::class, 'sepay'], csrf: false);
$router->post('/api/webhooks/casso', [PaymentWebhookController::class, 'casso'], csrf: false);
$router->get('/api/webhooks/vnpay-ipn', [PaymentWebhookController::class, 'vnpayIpn']);

// Admin Operations Panel
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/products', [AdminProductController::class, 'index']);
$router->get('/admin/products/new', [AdminProductController::class, 'createForm']);
$router->post('/admin/products', [AdminProductController::class, 'store']);
$router->get('/admin/products/{id}/edit', [AdminProductController::class, 'editForm']);
$router->post('/admin/products/{id}', [AdminProductController::class, 'update']);
$router->post('/admin/products/{id}/toggle-active', [AdminProductController::class, 'toggleActive']);
$router->post('/admin/products/{id}/toggle-featured', [AdminProductController::class, 'toggleFeatured']);
$router->post('/admin/products/{id}/delete', [AdminProductController::class, 'delete']);
$router->post('/admin/uploads/image', [AdminProductController::class, 'uploadEditorImage']);
$router->post('/admin/articles/preview', [AdminProductController::class, 'previewArticle']);

$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->post('/admin/categories', [AdminCategoryController::class, 'store']);
$router->post('/admin/categories/{id}/update', [AdminCategoryController::class, 'update']);
$router->post('/admin/categories/{id}/toggle', [AdminCategoryController::class, 'toggleActive']);
$router->post('/admin/categories/{id}/delete', [AdminCategoryController::class, 'delete']);

$router->get('/admin/orders', [AdminOrderController::class, 'index']);
$router->get('/admin/orders/{code}', [AdminOrderController::class, 'detail']);
$router->post('/admin/orders/{code}/approve', [AdminOrderController::class, 'approve']);
$router->post('/admin/orders/{code}/cancel', [AdminOrderController::class, 'cancel']);
$router->post('/admin/orders/{code}/refund', [AdminOrderController::class, 'refund']);
$router->post('/admin/licenses/{itemId}/status', [AdminOrderController::class, 'toggleLicense']);

$router->get('/admin/coupons', [AdminCouponController::class, 'index']);
$router->post('/admin/coupons', [AdminCouponController::class, 'store']);
$router->post('/admin/coupons/{id}/toggle', [AdminCouponController::class, 'toggle']);
$router->post('/admin/coupons/{id}/delete', [AdminCouponController::class, 'delete']);

$router->get('/admin/users', [AdminUserController::class, 'index']);
$router->post('/admin/users/{id}/toggle', [AdminUserController::class, 'toggleEnabled']);

$router->get('/admin/reviews', [AdminReviewController::class, 'index']);
$router->post('/admin/reviews/{id}/toggle', [AdminReviewController::class, 'toggle']);
$router->post('/admin/reviews/{id}/delete', [AdminReviewController::class, 'delete']);

$router->get('/admin/settings', [AdminSettingController::class, 'index']);
$router->post('/admin/settings', [AdminSettingController::class, 'save']);
$router->post('/admin/settings/test-mail', [AdminSettingController::class, 'testMail']);

try {
    $router->dispatch($request);
} catch (AppException $e) {
    $code = $e->statusCode();
    if ($request->expectsJson()) {
        Response::json(['error' => $e->getMessage()], $code);
        exit;
    }
    if ($code === 403) {
        Response::html(View::render('errors/403', ['pageTitle' => 'Không có quyền truy cập', 'errorMessage' => $e->getMessage()]), 403);
        exit;
    }
    if ($code === 404) {
        Response::html(View::render('errors/404', ['pageTitle' => 'Không tìm thấy trang', 'errorMessage' => $e->getMessage()]), 404);
        exit;
    }
    Session::flash('error', $e->getMessage());
    Response::redirect($request->referer('/'));
} catch (\Throwable $e) {
    app_log('error', $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine(), 'path' => $request->path()]);
    if ($request->expectsJson()) {
        Response::json(['error' => Env::isLocal() ? $e->getMessage() : 'Lỗi hệ thống'], 500);
        exit;
    }
    Response::html(View::render('errors/500', [
        'pageTitle' => 'Lỗi hệ thống',
        'errorMessage' => Env::isLocal() ? $e->getMessage() : 'Hệ thống gặp sự cố ngoài ý muốn. Vui lòng thử lại sau.',
    ]), 500);
}
