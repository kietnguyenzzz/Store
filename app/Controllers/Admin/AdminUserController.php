<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\UserRepository;

final class AdminUserController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        Response::html(View::render('admin/users', [
            'pageTitle' => 'Quản lý khách hàng',
            'users' => (new UserRepository())->allWithStats(),
        ], 'layouts/admin'));
    }

    public function toggleEnabled(Request $request, array $params): void
    {
        $admin = Auth::requireAdmin($request);
        $targetId = (int) ($params['id'] ?? 0);
        if ($targetId === (int) $admin['id']) {
            Session::flash('error', 'Bạn không thể tự khóa tài khoản quản trị của chính mình.');
            Response::redirect('/admin/users');
        }
        $repo = new UserRepository();
        $user = $repo->findById($targetId);
        if ($user) {
            $repo->setEnabled($targetId, !(int) $user['enabled']);
            Session::flash('success', 'Đã cập nhật trạng thái tài khoản ' . $user['username'] . '.');
        }
        Response::redirect('/admin/users');
    }
}
