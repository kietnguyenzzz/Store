<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\VietQrService;
use App\Services\VnPayService;

final class CheckoutController
{
    public function checkout(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $method = (string) $request->input('payment_method', 'VIETQR');
        $coupon = trim((string) $request->input('coupon_code', ''));

        try {
            $order = (new OrderService())->checkoutFromCart((int) $user['id'], $method, $coupon !== '' ? $coupon : null);
            $this->redirectAfterOrderCreated($order, $request);
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/cart');
        }
    }

    public function buyNow(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $productId = (int) $request->input('product_id', 0);
        $method = (string) $request->input('payment_method', 'VIETQR');
        $coupon = trim((string) $request->input('coupon_code', ''));

        try {
            $order = (new OrderService())->buyNow((int) $user['id'], $productId, $method, $coupon !== '' ? $coupon : null);
            $this->redirectAfterOrderCreated($order, $request);
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect($request->referer('/store'));
        }
    }

    public function orders(Request $request): void
    {
        $user = Auth::requireAuth($request);
        (new OrderService())->expireOverdueOrders();
        $orders = (new OrderRepository())->findByUser((int) $user['id']);

        Response::html(View::render('orders/index', [
            'pageTitle' => 'Lịch sử đơn hàng',
            'orders' => $orders,
        ]));
    }

    public function detail(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $code = (string) ($params['code'] ?? '');
        $order = (new OrderService())->getOrderForUser($code, (int) $user['id']);
        $vietQr = (new VietQrService())->buildPaymentInfo($order['order_code'], (float) $order['total']);
        $canSimulate = Env::isLocal() && Env::bool('ALLOW_PAYMENT_SIMULATION', false);

        Response::html(View::render('orders/detail', [
            'pageTitle' => 'Đơn hàng ' . $order['order_code'],
            'order' => $order,
            'vietQr' => $vietQr,
            'canSimulate' => $canSimulate,
            'vnpayConfigured' => (new VnPayService())->isConfigured(),
        ]));
    }

    public function payWithVnPay(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $code = (string) ($params['code'] ?? '');
        $order = (new OrderService())->getOrderForUser($code, (int) $user['id']);
        if ($order['status'] !== 'PENDING_PAYMENT') {
            Session::flash('error', 'Đơn hàng này không ở trạng thái chờ thanh toán.');
            Response::redirect('/orders/' . urlencode($code));
        }

        try {
            $url = (new VnPayService())->createPaymentUrl($order, full_url('/payments/vnpay/return'), $request->ip());
            Response::redirect($url);
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/orders/' . urlencode($code));
        }
    }

    public function vnPayReturn(Request $request): void
    {
        $orderCode = trim((string) $request->query('vnp_TxnRef', ''));
        try {
            (new PaymentService())->processVnPayCallback($request->allQuery());
            Session::flash('success', 'Thanh toán VNPay thành công! Mã nguồn đã được mở khóa trong Thư viện.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect($orderCode !== '' ? '/orders/' . urlencode($orderCode) : '/orders');
    }

    public function simulatePay(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $code = (string) ($params['code'] ?? '');
        (new PaymentService())->simulatePayment($code, (int) $user['id']);
        Session::flash('success', 'Mô phỏng thanh toán thành công! Mã nguồn đã sẵn sàng tải xuống trong Thư viện.');
        Response::redirect('/orders/' . urlencode($code));
    }

    public function statusApi(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $code = (string) ($params['code'] ?? '');
        $order = (new OrderService())->getOrderForUser($code, (int) $user['id']);
        Response::json([
            'order_code' => $order['order_code'],
            'status' => $order['status'],
            'paid_at' => $order['paid_at'],
        ]);
    }

    private function redirectAfterOrderCreated(array $order, Request $request): void
    {
        if (($order['status'] ?? '') === 'PAID') {
            Session::flash('success', 'Đơn hàng đã hoàn tất! Bạn có thể tải mã nguồn ngay trong Thư viện.');
            Response::redirect('/orders/' . urlencode($order['order_code']));
        }
        if (($order['payment_method'] ?? '') === 'VNPAY' && (new VnPayService())->isConfigured()) {
            $url = (new VnPayService())->createPaymentUrl($order, full_url('/payments/vnpay/return'), $request->ip());
            Response::redirect($url);
        }
        Session::flash('success', 'Đã tạo đơn hàng ' . $order['order_code'] . '. Vui lòng quét mã VietQR để hoàn tất thanh toán.');
        Response::redirect('/orders/' . urlencode($order['order_code']));
    }
}
