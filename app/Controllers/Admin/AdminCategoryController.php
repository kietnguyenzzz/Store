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
use App\Repositories\CategoryRepository;

final class AdminCategoryController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        Response::html(View::render('admin/categories', [
            'pageTitle' => 'Quản lý danh mục',
            'categories' => (new CategoryRepository())->allWithCounts(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        Auth::requireAdmin($request);
        try {
            $name = Validator::requireNonEmpty((string) $request->input('name', ''), 'Tên danh mục', 120);
            $slug = slugify((string) ($request->input('slug', '') ?: $name));
            $repo = new CategoryRepository();
            if ($repo->findBySlug($slug)) {
                throw new AppException('Danh mục với đường dẫn này đã tồn tại.', 409);
            }
            $repo->create([
                'name' => $name,
                'slug' => $slug,
                'description' => trim((string) $request->input('description', '')) ?: null,
                'sort_order' => (int) $request->input('sort_order', 0),
                'active' => true,
            ]);
            Session::flash('success', 'Đã tạo danh mục mới.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/categories');
    }

    public function toggleActive(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        (new CategoryRepository())->toggleActive((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã cập nhật trạng thái danh mục.');
        Response::redirect('/admin/categories');
    }

    public function update(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) ($params['id'] ?? 0);
        try {
            $repo = new CategoryRepository();
            $existing = $repo->findById($id);
            if (!$existing) {
                throw new AppException('Không tìm thấy danh mục.', 404);
            }
            $name = Validator::requireNonEmpty((string) $request->input('name', ''), 'Tên danh mục', 120);
            $slug = slugify((string) ($request->input('slug', '') ?: $name));
            $dup = $repo->findBySlug($slug);
            if ($dup && (int) $dup['id'] !== $id) {
                throw new AppException('Slug danh mục đã được sử dụng.', 409);
            }
            $repo->update($id, [
                'name' => $name,
                'slug' => $slug,
                'description' => trim((string) $request->input('description', '')) ?: null,
                'icon' => (string) ($existing['icon'] ?? 'code'),
                'sort_order' => (int) $request->input('sort_order', (int) $existing['sort_order']),
                'active' => (bool) $existing['active'],
            ]);
            Session::flash('success', 'Đã cập nhật danh mục.');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/categories');
    }

    public function delete(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) ($params['id'] ?? 0);
        $repo = new CategoryRepository();
        if ($repo->countProducts($id) > 0) {
            Session::flash('error', 'Không thể xóa danh mục đang chứa mã nguồn. Hãy chuyển hoặc xóa sản phẩm trong danh mục trước.');
            Response::redirect('/admin/categories');
        }
        $repo->delete($id);
        Session::flash('success', 'Đã xóa danh mục.');
        Response::redirect('/admin/categories');
    }
}
