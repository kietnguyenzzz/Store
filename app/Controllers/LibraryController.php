<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Services\DownloadService;

final class LibraryController
{
    public function index(Request $request): void
    {
        $user = Auth::requireAuth($request);
        $items = (new OrderRepository())->libraryByUser((int) $user['id']);

        Response::html(View::render('orders/library', [
            'pageTitle' => 'Thư viện mã nguồn đã mua',
            'items' => $items,
        ]));
    }

    public function download(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $productId = (int) ($params['productId'] ?? 0);

        $grant = (new DownloadService())->authorizeAndLog(
            (int) $user['id'],
            $productId,
            $request->ip(),
            $request->userAgent()
        );

        if ($grant['mode'] === 'stream') {
            Response::downloadFile($grant['absolute_path'], $grant['download_name']);
        }
        Response::redirect($grant['redirect_url']);
    }

    public function bindDomain(Request $request, array $params): void
    {
        $user = Auth::requireAuth($request);
        $itemId = (int) ($params['itemId'] ?? 0);
        $rawDomain = trim((string) $request->input('domain', ''));
        $domain = $rawDomain !== ''
            ? strtolower((string) preg_replace('#^https?://|/.*$#i', '', $rawDomain))
            : null;

        if ($domain !== null && !preg_match('/^[a-z0-9][a-z0-9.-]+\.[a-z]{2,}$/', $domain)) {
            Session::flash('error', 'Tên miền không hợp lệ (ví dụ: shop.domain.com).');
            Response::redirect('/library');
        }

        $ok = (new OrderRepository())->updateLicenseDomain($itemId, (int) $user['id'], $domain);
        if (!$ok) {
            throw new AppException('Không tìm thấy giấy phép hợp lệ để cập nhật.', 404);
        }

        Session::flash('success', $domain ? "Đã gắn tên miền {$domain} vào giấy phép bản quyền." : 'Đã gỡ tên miền khỏi giấy phép.');
        Response::redirect('/library');
    }
}
