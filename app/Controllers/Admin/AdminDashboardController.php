<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\DashboardService;
use App\Services\OrderService;

final class AdminDashboardController
{
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);
        (new OrderService())->expireOverdueOrders();
        $metrics = (new DashboardService())->getAdminMetrics();

        Response::html(View::render('admin/dashboard', [
            'pageTitle' => 'Tổng quan vận hành',
            'metrics' => $metrics,
        ], 'layouts/admin'));
    }
}
