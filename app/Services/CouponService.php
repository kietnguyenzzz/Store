<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\CouponRepository;

final class CouponService
{
    public function __construct(
        private readonly CouponRepository $coupons = new CouponRepository()
    ) {
    }

    /**
     * @return array{coupon:array, discount:float, final_total:float}
     */
    public function validateAndCalculate(string $code, float $subtotal): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            throw new AppException('Vui lòng nhập mã giảm giá.', 422);
        }

        $coupon = $this->coupons->findByCode($code);
        if (!$coupon || !(int) $coupon['active']) {
            throw new AppException("Mã giảm giá '{$code}' không tồn tại hoặc đã tạm dừng.", 422);
        }

        $now = now_utc();
        if (!empty($coupon['starts_at']) && $now < $coupon['starts_at']) {
            throw new AppException("Mã giảm giá '{$code}' chưa đến thời gian áp dụng.", 422);
        }
        if (!empty($coupon['expires_at']) && $now > $coupon['expires_at']) {
            throw new AppException("Mã giảm giá '{$code}' đã hết hạn.", 422);
        }
        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            throw new AppException("Mã giảm giá '{$code}' đã hết lượt sử dụng.", 422);
        }
        if ($subtotal < (float) $coupon['min_order_amount']) {
            throw new AppException('Đơn hàng tối thiểu ' . format_vnd($coupon['min_order_amount']) . ' để dùng mã này.', 422);
        }

        if ($coupon['discount_type'] === 'PERCENT') {
            $discount = round($subtotal * ((float) $coupon['discount_value'] / 100), 2);
            if ($coupon['max_discount'] !== null && $discount > (float) $coupon['max_discount']) {
                $discount = (float) $coupon['max_discount'];
            }
        } else {
            $discount = (float) $coupon['discount_value'];
        }

        $discount = min($subtotal, max(0.0, round($discount, 2)));
        return [
            'coupon' => $coupon,
            'discount' => $discount,
            'final_total' => max(0.0, round($subtotal - $discount, 2)),
        ];
    }
}
