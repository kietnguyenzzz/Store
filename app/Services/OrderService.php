<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Repositories\CartRepository;
use App\Repositories\CouponRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ProductRepository;

final class OrderService
{
    public function __construct(
        private readonly OrderRepository $orders = new OrderRepository(),
        private readonly PaymentRepository $payments = new PaymentRepository(),
        private readonly CartRepository $cart = new CartRepository(),
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly CouponRepository $coupons = new CouponRepository(),
        private readonly CouponService $couponService = new CouponService(),
        private readonly SettingService $settings = new SettingService()
    ) {
    }

    public function checkoutFromCart(int $userId, string $paymentMethod = 'VIETQR', ?string $couponCode = null): array
    {
        $cartItems = $this->cart->itemsByUser($userId);
        if ($cartItems === []) {
            throw new AppException('Giỏ hàng của bạn đang trống.', 409);
        }
        $productIds = array_map(static fn(array $i): int => (int) $i['product_id'], $cartItems);
        return $this->createOrderForProducts($userId, $productIds, $paymentMethod, $couponCode, clearCart: true);
    }

    public function buyNow(int $userId, int $productId, string $paymentMethod = 'VIETQR', ?string $couponCode = null): array
    {
        return $this->createOrderForProducts($userId, [$productId], $paymentMethod, $couponCode, clearCart: false);
    }

    private function createOrderForProducts(int $userId, array $productIds, string $paymentMethod, ?string $couponCode, bool $clearCart): array
    {
        $method = strtoupper(trim($paymentMethod));
        if (!in_array($method, ['VIETQR', 'VNPAY', 'MANUAL'], true)) {
            $method = 'VIETQR';
        }
        $provider = match ($method) {
            'VNPAY' => 'VNPAY',
            'MANUAL' => 'MANUAL',
            default => 'SEPAY_VIETQR',
        };

        $expiryMinutes = max(5, (int) $this->settings->get('order_expiry_minutes', '30'));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $expiryMinutes * 60);

        return Database::transaction(function () use ($userId, $productIds, $method, $provider, $couponCode, $expiresAt, $clearCart): array {
            $resolvedProducts = [];
            $subtotal = 0.0;

            foreach (array_unique($productIds) as $pid) {
                $product = $this->products->findPublicById((int) $pid);
                if (!$product) {
                    throw new AppException('Một mã nguồn trong đơn hàng không còn tồn tại hoặc đã ngừng bán.', 409);
                }
                if ($this->orders->hasUserPurchasedProduct($userId, (int) $pid)) {
                    throw new AppException("Bạn đã sở hữu mã nguồn '{$product['name']}'.", 409);
                }
                $unitPrice = effective_price($product);
                $subtotal += $unitPrice;
                $resolvedProducts[] = ['product' => $product, 'unit_price' => $unitPrice];
            }

            $discount = 0.0;
            $appliedCouponCode = null;
            if ($couponCode !== null && trim($couponCode) !== '') {
                $calc = $this->couponService->validateAndCalculate($couponCode, $subtotal);
                $discount = $calc['discount'];
                $appliedCouponCode = $calc['coupon']['code'];
                $this->coupons->incrementUsed($appliedCouponCode);
            }

            $total = max(0.0, round($subtotal - $discount, 2));
            $orderCode = $this->generateOrderCode();

            $orderId = $this->orders->createOrder([
                'order_code' => $orderCode,
                'user_id' => $userId,
                'status' => $total <= 0 ? 'PAID' : 'PENDING_PAYMENT',
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discount,
                'total' => $total,
                'coupon_code' => $appliedCouponCode,
                'payment_method' => $method,
                'payment_note' => $total <= 0 ? 'Đơn hàng miễn phí / giảm 100%' : 'Chờ thanh toán qua ' . $method,
                'expires_at' => $total <= 0 ? null : $expiresAt,
            ]);

            foreach ($resolvedProducts as $entry) {
                $p = $entry['product'];
                $this->orders->addItem([
                    'order_id' => $orderId,
                    'product_id' => (int) $p['id'],
                    'product_name' => $p['name'],
                    'product_version' => $p['version'],
                    'unit_price' => $entry['unit_price'],
                    'license_key' => $this->generateLicenseKey(),
                ]);
            }

            $paymentId = $this->payments->create([
                'order_id' => $orderId,
                'provider' => $provider,
                'status' => $total <= 0 ? 'PAID' : 'PENDING',
                'reference_code' => $orderCode,
                'amount' => $total,
            ]);

            if ($total <= 0) {
                $now = now_utc();
                $this->orders->updateStatus($orderId, 'PAID', 'Đã thanh toán (giảm 100%)', $now);
                $this->payments->markPaid($paymentId, 'COUPON_FREE', 'FREE-' . $orderCode, null, $now);
            }

            if ($clearCart) {
                $this->cart->clear($userId);
            }

            return $this->orders->findByCode($orderCode) ?? [];
        });
    }

    public function expireOverdueOrders(): int
    {
        $overdue = $this->orders->findOverduePending(now_utc());
        $count = 0;
        foreach ($overdue as $order) {
            Database::transaction(function () use ($order, &$count): void {
                $fresh = $this->orders->findByCode($order['order_code']);
                if (!$fresh || $fresh['status'] !== 'PENDING_PAYMENT') {
                    return;
                }
                $this->orders->updateStatus((int) $fresh['id'], 'EXPIRED', 'Đơn hàng tự động hết hạn do quá thời gian thanh toán');
                $this->payments->updateStatusByOrderId((int) $fresh['id'], 'FAILED');
                if (!empty($fresh['coupon_code'])) {
                    $this->coupons->decrementUsed((string) $fresh['coupon_code']);
                }
                $count++;
            });
        }
        return $count;
    }

    public function getOrderForUser(string $orderCode, int $userId): array
    {
        $this->expireOverdueOrders();
        $order = $this->orders->findByCodeAndUser($orderCode, $userId);
        if (!$order) {
            throw new AppException('Không tìm thấy đơn hàng: ' . $orderCode, 404);
        }
        return $order;
    }

    public function cancelByAdmin(string $orderCode, string $reason = 'Admin hủy đơn hàng'): array
    {
        return Database::transaction(function () use ($orderCode, $reason): array {
            $order = $this->orders->findByCode($orderCode);
            if (!$order) {
                throw new AppException('Không tìm thấy đơn hàng.', 404);
            }
            if (!in_array($order['status'], ['PENDING_PAYMENT', 'EXPIRED'], true)) {
                throw new AppException('Chỉ có thể hủy đơn hàng đang chờ thanh toán hoặc đã hết hạn.', 409);
            }
            $wasPending = $order['status'] === 'PENDING_PAYMENT';
            $this->orders->updateStatus((int) $order['id'], 'CANCELLED', $reason);
            $this->payments->updateStatusByOrderId((int) $order['id'], 'FAILED');
            if ($wasPending && !empty($order['coupon_code'])) {
                $this->coupons->decrementUsed((string) $order['coupon_code']);
            }
            return $this->orders->findByCode($orderCode) ?? $order;
        });
    }

    public function refundByAdmin(string $orderCode, string $reason = 'Admin hoàn tiền đơn hàng'): array
    {
        return Database::transaction(function () use ($orderCode, $reason): array {
            $order = $this->orders->findByCode($orderCode);
            if (!$order) {
                throw new AppException('Không tìm thấy đơn hàng.', 404);
            }
            if ($order['status'] !== 'PAID') {
                throw new AppException('Chỉ có thể hoàn tiền đơn hàng đã thanh toán.', 409);
            }
            $this->orders->updateStatus((int) $order['id'], 'REFUNDED', $reason);
            $this->payments->updateStatusByOrderId((int) $order['id'], 'REFUNDED');
            foreach ($order['items'] as $item) {
                $this->orders->setLicenseStatus((int) $item['id'], 'REVOKED');
            }
            return $this->orders->findByCode($orderCode) ?? $order;
        });
    }

    private function generateOrderCode(): string
    {
        return 'CV-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private function generateLicenseKey(): string
    {
        return sprintf(
            'CVLT-%s-%s-%s',
            strtoupper(bin2hex(random_bytes(2))),
            strtoupper(bin2hex(random_bytes(2))),
            strtoupper(bin2hex(random_bytes(2)))
        );
    }
}
