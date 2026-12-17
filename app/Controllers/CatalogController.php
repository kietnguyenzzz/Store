<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\WishlistRepository;

final class CatalogController
{
    public function index(Request $request): void
    {
        $products = new ProductRepository();
        $categories = new CategoryRepository();

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category' => trim((string) $request->query('category', '')),
            'tech' => trim((string) $request->query('tech', '')),
            'min_price' => trim((string) $request->query('min_price', '')),
            'max_price' => trim((string) $request->query('max_price', '')),
            'sort' => trim((string) $request->query('sort', 'newest')),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $result = $products->searchPublic($filters, $page, 9);

        Response::html(View::render('catalog/index', [
            'pageTitle' => 'Kho mã nguồn',
            'filters' => $filters,
            'result' => $result,
            'categories' => $categories->activeWithCounts(),
            'techTags' => $products->distinctTechTags(12),
        ]));
    }

    public function detail(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $productRepo = new ProductRepository();
        $product = $productRepo->findPublicBySlug($slug);
        if (!$product) {
            Response::html(View::render('errors/404', ['pageTitle' => 'Không tìm thấy mã nguồn']), 404);
            return;
        }

        $reviews = (new ReviewRepository())->approvedByProduct((int) $product['id']);
        $related = $productRepo->findRelated((int) $product['category_id'], (int) $product['id'], 3);

        $userId = Auth::id();
        $alreadyOwned = $userId ? (new OrderRepository())->hasUserPurchasedProduct($userId, (int) $product['id']) : false;
        $inWishlist = $userId ? (new WishlistRepository())->exists($userId, (int) $product['id']) : false;
        $hasReviewed = $userId ? (new ReviewRepository())->existsByUserAndProduct($userId, (int) $product['id']) : false;

        $gallery = [];
        if (!empty($product['gallery_json'])) {
            $decoded = json_decode((string) $product['gallery_json'], true);
            if (is_array($decoded)) {
                $gallery = $decoded;
            }
        }

        Response::html(View::render('catalog/detail', [
            'pageTitle' => $product['name'],
            'pageDescription' => $product['short_description'] ?? '',
            'product' => $product,
            'gallery' => $gallery,
            'reviews' => $reviews,
            'relatedProducts' => $related,
            'alreadyOwned' => $alreadyOwned,
            'inWishlist' => $inWishlist,
            'canReview' => $alreadyOwned && !$hasReviewed,
        ]));
    }
}
