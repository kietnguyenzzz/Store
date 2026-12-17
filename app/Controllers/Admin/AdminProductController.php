<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Services\ArticleRenderer;
use App\Services\FileStorageService;
use App\Services\ProductService;

final class AdminProductController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        $products = (new ProductRepository())->allForAdmin();

        Response::html(View::render('admin/products', [
            'pageTitle' => 'Quản lý mã nguồn',
            'products' => $products,
        ], 'layouts/admin'));
    }

    public function createForm(Request $request): void
    {
        Auth::requireAdmin($request);
        Response::html(View::render('admin/product-form', [
            'pageTitle' => 'Đăng mã nguồn mới',
            'product' => null,
            'categories' => (new CategoryRepository())->allWithCounts(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        Auth::requireAdmin($request);
        try {
            (new ProductService())->save(
                $request->allPost(),
                $request->file('source_zip'),
                $request->file('thumbnail_file'),
                $request->file('gallery_files')
            );
            Session::flash('success', 'Đã đăng mã nguồn mới thành công.');
            Response::redirect('/admin/products');
        } catch (AppException $e) {
            Session::flashOldInput($request->allPost());
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/products/new');
        }
    }

    public function editForm(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) ($params['id'] ?? 0);
        $product = (new ProductRepository())->findInternalById($id);
        if (!$product) {
            throw new AppException('Không tìm thấy mã nguồn.', 404);
        }
        Response::html(View::render('admin/product-form', [
            'pageTitle' => 'Chỉnh sửa: ' . $product['name'],
            'product' => $product,
            'categories' => (new CategoryRepository())->allWithCounts(),
        ], 'layouts/admin'));
    }

    public function update(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) ($params['id'] ?? 0);
        try {
            (new ProductService())->save(
                $request->allPost(),
                $request->file('source_zip'),
                $request->file('thumbnail_file'),
                $request->file('gallery_files'),
                $id
            );
            Session::flash('success', 'Đã cập nhật mã nguồn thành công.');
            Response::redirect('/admin/products');
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/products/' . $id . '/edit');
        }
    }

    public function toggleActive(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        (new ProductRepository())->toggleFlag((int) ($params['id'] ?? 0), 'active');
        Session::flash('success', 'Đã cập nhật trạng thái hiển thị mã nguồn.');
        Response::redirect('/admin/products');
    }

    public function toggleFeatured(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        (new ProductRepository())->toggleFlag((int) ($params['id'] ?? 0), 'featured');
        Session::flash('success', 'Đã cập nhật trạng thái nổi bật.');
        Response::redirect('/admin/products');
    }

    public function delete(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) ($params['id'] ?? 0);
        $repo = new ProductRepository();
        if ($repo->hasOrderItems($id)) {
            Session::flash('error', 'Không thể xóa mã nguồn đã phát sinh đơn hàng (để giữ lịch sử License của khách). Hãy nhấn "Ẩn" để ngừng bán.');
            Response::redirect('/admin/products');
        }
        $repo->delete($id);
        Session::flash('success', 'Đã xóa mã nguồn khỏi hệ thống.');
        Response::redirect('/admin/products');
    }

    public function uploadEditorImage(Request $request): void
    {
        Auth::requireAdmin($request);
        $file = $request->file('image');
        if (!$file) {
            Response::json(['error' => 'Vui lòng chọn tệp hình ảnh.'], 422);
            return;
        }
        try {
            $url = (new FileStorageService())->storePublicImage($file, 'articles');
            Response::json(['url' => $url]);
        } catch (AppException $e) {
            Response::json(['error' => $e->getMessage()], $e->statusCode());
        }
    }

    public function previewArticle(Request $request): void
    {
        Auth::requireAdmin($request);
        $content = (string) $request->input('content', '');
        $rendered = ArticleRenderer::render($content);
        Response::json($rendered);
    }
}
