<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AnalyticsService;
use App\Services\OrderService;

final class DashboardController extends Controller
{
    public function index(Request $r): Response
    {
        (new OrderService())->expireStale();
        page_title('Admin dashboard');
        return $this->view('admin/dashboard', ['m' => (new AnalyticsService())->overview()], 'admin');
    }
}
