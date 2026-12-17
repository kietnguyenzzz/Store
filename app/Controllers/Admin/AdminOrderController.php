<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Services\PaymentService;

final class AdminOrderController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        (new OrderService())->expireOverdueOrders();

        $status = trim((string) $request->query('status', ''));
        $q = trim((string) $request->query('q', ''));
        $orders = (new OrderRepository())->allForAdmin($status !== '' ? $status : null, $q !== '' ? $q : null);

        Response::html(View::render('admin/orders', [
            'pageTitle' => 'Quản lý đơn hàng',
            'orders' => $orders,
            'statusFilter' => $status,
            'q' => $q,
        ], 'layouts/admin'));
    }

    public function detail(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $code = (string) ($params['code'] ?? '');
        $order = (new OrderRepository())->findByCode($code);
        if (!$order) {
            throw new AppException('Không tìm thấy đơn hàng.', 404);
        }

        Response::html(View::render('admin/order-detail', [
            'pageTitle' => 'Đơn hàng ' . $order['order_code'],
            'order' => $order,
        ], 'layouts/admin'));
    }

    public function approve(Request $request, array $params): void
    {
        $admin = Auth::requireAdmin($request);
        $code = (string) ($params['code'] ?? '');
        try {
            (new PaymentService())->approveByAdmin($code, (string) $admin['username']);
            Session::flash('success', "Đã xác nhận thanh toán cho đơn {$code}.");
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/orders/' . urlencode($code));
    }

    public function cancel(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $code = (string) ($params['code'] ?? '');
        try {
            (new OrderService())->cancelByAdmin($code);
            Session::flash('success', "Đã hủy đơn hàng {$code}.");
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/orders/' . urlencode($code));
    }

    public function refund(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $code = (string) ($params['code'] ?? '');
        try {
            (new OrderService())->refundByAdmin($code);
            Session::flash('success', "Đã hoàn tiền đơn {$code} và thu hồi License Key.");
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/orders/' . urlencode($code));
    }

    public function toggleLicense(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $itemId = (int) ($params['itemId'] ?? 0);
        $newStatus = strtoupper((string) $request->input('status', 'ACTIVE')) === 'REVOKED' ? 'REVOKED' : 'ACTIVE';
        (new OrderRepository())->setLicenseStatus($itemId, $newStatus);
        Session::flash('success', 'Đã cập nhật trạng thái License Key thành ' . $newStatus . '.');
        Response::redirect($request->referer('/admin/orders'));
    }
}
