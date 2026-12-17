<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;

final class ReviewService
{
    public function __construct(
        private readonly ReviewRepository $reviews = new ReviewRepository(),
        private readonly OrderRepository $orders = new OrderRepository(),
        private readonly ProductRepository $products = new ProductRepository()
    ) {
    }

    public function submit(int $userId, int $productId, int $rating, string $comment): int
    {
        if (!$this->products->findPublicById($productId)) {
            throw new AppException('Mã nguồn không tồn tại.', 404);
        }
        if (!$this->orders->hasUserPurchasedProduct($userId, $productId)) {
            throw new AppException('Chỉ khách hàng đã mua mã nguồn này mới có thể gửi đánh giá.', 403);
        }
        if ($this->reviews->existsByUserAndProduct($userId, $productId)) {
            throw new AppException('Bạn đã đánh giá mã nguồn này rồi.', 409);
        }
        if ($rating < 1 || $rating > 5) {
            throw new AppException('Số sao đánh giá phải từ 1 đến 5.', 422);
        }
        $comment = trim($comment);
        if (mb_strlen($comment) > 1500) {
            throw new AppException('Nội dung đánh giá không được vượt quá 1500 ký tự.', 422);
        }
        return $this->reviews->create($userId, $productId, $rating, $comment);
    }
}
