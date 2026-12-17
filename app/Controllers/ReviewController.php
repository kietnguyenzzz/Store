<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ReviewService;

final class ReviewController
{
    public function store(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $productId = (int) ($params['productId'] ?? 0);
        $rating = (int) $request->input('rating', 5);
        $comment = (string) $request->input('comment', '');

        try {
            (new ReviewService())->submit((int) $user['id'], $productId, $rating, $comment);
            Session::flash('success', 'Cảm ơn bạn đã gửi đánh giá xác thực!');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect($request->referer('/store'));
    }
}
