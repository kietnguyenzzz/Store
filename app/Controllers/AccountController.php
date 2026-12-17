<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\WishlistRepository;
use App\Services\AuthService;

final class AccountController
{
    public function profile(Request $request): void
    {
        $user = Auth::requireAuth($request);
        Response::html(View::render('account/profile', [
            'pageTitle' => 'Hồ sơ cá nhân',
            'user' => $user,
        ]));
    }

    public function updateProfile(Request $request): void
    {
        $user = Auth::requireAuth($request);
        try {
            (new AuthService())->updateProfile(
                (int) $user['id'],
                (string) $request->input('full_name', ''),
                (string) $request->input('email', '')
            );
            Session::flash('success', 'Đã cập nhật thông tin hồ sơ.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/account/profile');
    }

    public function changePassword(Request $request): void
    {
        $user = Auth::requireAuth($request);
        try {
            (new AuthService())->changePassword(
                (int) $user['id'],
                (string) $request->input('current_password', ''),
                (string) $request->input('new_password', ''),
                (string) $request->input('confirm_password', '')
            );
            Session::flash('success', 'Đổi mật khẩu thành công.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/account/profile');
    }

    public function wishlist(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $products = (new WishlistRepository())->productsByUser((int) $user['id']);
        Response::html(View::render('account/wishlist', [
            'pageTitle' => 'Mã nguồn yêu thích',
            'products' => $products,
        ]));
    }

    public function toggleWishlist(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $productId = (int) $request->input('product_id', 0);
        if ($productId > 0) {
            $added = (new WishlistRepository())->toggle((int) $user['id'], $productId);
            Session::flash('success', $added ? 'Đã lưu mã nguồn vào danh sách yêu thích.' : 'Đã bỏ lưu khỏi danh sách yêu thích.');
        }
        Response::redirect($request->referer('/account/wishlist'));
    }
}
