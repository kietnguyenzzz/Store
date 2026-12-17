<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\ReviewRepository;

final class AdminReviewController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        Response::html(View::render('admin/reviews', [
            'pageTitle' => 'Kiểm duyệt đánh giá',
            'reviews' => (new ReviewRepository())->allForAdmin(),
        ], 'layouts/admin'));
    }

    public function toggle(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        (new ReviewRepository())->toggleApproved((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã cập nhật trạng thái hiển thị đánh giá.');
        Response::redirect('/admin/reviews');
    }

    public function delete(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        (new ReviewRepository())->delete((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã xóa đánh giá.');
        Response::redirect('/admin/reviews');
    }
}
