<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\CartRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;

final class CartService
{
    public function __construct(
        private readonly CartRepository $cart = new CartRepository(),
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly OrderRepository $orders = new OrderRepository()
    ) {
    }

    public function add(int $userId, int $productId): void
    {
        $product = $this->products->findPublicById($productId);
        if (!$product) {
            throw new AppException('Mã nguồn này không tồn tại hoặc đã ngừng bán.', 404);
        }
        if ($this->orders->hasUserPurchasedProduct($userId, $productId)) {
            throw new AppException('Bạn đã sở hữu mã nguồn này. Hãy vào Thư viện để tải bản mới nhất.', 409);
        }
        $this->cart->add($userId, $productId);
    }

    public function remove(int $userId, int $productId): void
    {
        $this->cart->remove($userId, $productId);
    }

    public function summary(int $userId): array
    {
        $items = $this->cart->itemsByUser($userId);
        $subtotal = 0.0;
        foreach ($items as &$item) {
            $item['effective_price'] = effective_price($item);
            $subtotal += $item['effective_price'];
        }
        return [
            'items' => $items,
            'count' => count($items),
            'subtotal' => round($subtotal, 2),
        ];
    }
}
