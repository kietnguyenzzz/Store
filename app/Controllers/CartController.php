<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\VnPayService;

final class CartController
{
    public function index(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $summary = (new CartService())->summary((int) $user['id']);

        Response::html(View::render('cart/index', [
            'pageTitle' => 'Giỏ hàng',
            'summary' => $summary,
            'vnpayConfigured' => (new VnPayService())->isConfigured(),
        ]));
    }

    public function add(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $productId = (int) $request->input('product_id', 0);
        try {
            (new CartService())->add((int) $user['id'], $productId);
            Session::flash('success', 'Đã thêm mã nguồn vào giỏ hàng.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect($request->referer('/cart'));
    }

    public function remove(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $productId = (int) ($params['productId'] ?? 0);
        (new CartService())->remove((int) $user['id'], $productId);
        Session::flash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        Response::redirect('/cart');
    }

    public function previewCoupon(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $summary = (new CartService())->summary((int) $user['id']);
        $subtotal = (float) ($summary['subtotal'] ?? 0);
        $code = trim((string) $request->input('coupon_code', ''));

        if ($code === '') {
            Response::json([
                'valid' => false,
                'subtotal' => $subtotal,
                'discount' => 0,
                'total' => $subtotal,
                'message' => 'Vui lòng nhập mã giảm giá.',
            ], 422);
            return;
        }

        try {
            $result = (new CouponService())->validateAndCalculate($code, $subtotal);
            $discount = (float) $result['discount'];
            $total = max(0.0, $subtotal - $discount);
            Response::json([
                'valid' => true,
                'code' => $result['coupon']['code'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'message' => 'Áp dụng thành công! Giảm ' . format_vnd($discount) . '.',
            ]);
        } catch (AppException $e) {
            Response::json([
                'valid' => false,
                'subtotal' => $subtotal,
                'discount' => 0,
                'total' => $subtotal,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
