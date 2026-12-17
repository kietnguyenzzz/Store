<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\CouponRepository;

final class AdminCouponController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        Response::html(View::render('admin/coupons', [
            'pageTitle' => 'Quản lý mã giảm giá',
            'coupons' => (new CouponRepository())->all(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        Auth::requireAdmin($request);
        try {
            $code = strtoupper(Validator::requireNonEmpty((string) $request->input('code', ''), 'Mã giảm giá', 40));
            $type = strtoupper((string) $request->input('discount_type', 'PERCENT')) === 'FIXED' ? 'FIXED' : 'PERCENT';
            $value = Validator::positiveNumber($request->input('discount_value', null), 'Giá trị giảm');
            if ($type === 'PERCENT' && $value > 100) {
                throw new AppException('Phần trăm giảm giá không được vượt quá 100%.', 422);
            }
            $repo = new CouponRepository();
            if ($repo->findByCode($code)) {
                throw new AppException("Mã '{$code}' đã tồn tại.", 409);
            }
            $minOrder = (float) ($request->input('min_order_amount', 0) ?: 0);
            $maxDiscount = Validator::optionalPositiveNumber($request->input('max_discount', null), 'Giảm tối đa');
            $limitRaw = trim((string) $request->input('usage_limit', ''));
            $usageLimit = $limitRaw !== '' ? max(1, (int) $limitRaw) : null;
            $expiresRaw = trim((string) $request->input('expires_at', ''));
            $expiresAt = $expiresRaw !== '' ? date('Y-m-d H:i:s', strtotime($expiresRaw)) : null;

            $repo->create([
                'code' => $code,
                'discount_type' => $type,
                'discount_value' => $value,
                'min_order_amount' => max(0, $minOrder),
                'max_discount' => $maxDiscount,
                'usage_limit' => $usageLimit,
                'expires_at' => $expiresAt,
                'active' => true,
            ]);
            Session::flash('success', "Đã tạo mã giảm giá {$code}.");
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/coupons');
    }

    public function toggle(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        (new CouponRepository())->toggleActive((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã cập nhật trạng thái mã giảm giá.');
        Response::redirect('/admin/coupons');
    }

    public function delete(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        (new CouponRepository())->delete((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã xóa mã giảm giá.');
        Response::redirect('/admin/coupons');
    }
}
