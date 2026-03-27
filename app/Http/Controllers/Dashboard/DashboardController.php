<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Show dashboard view.
     */
    public function dashboardView()
    {
        return view('central.dashboard', $this->dashboardService->prepareDashboardData());
    }

    /**
     * Show vendor dashboard view.
     */
    public function vendorDashboardView()
    {
        if (hasCentralAccess()) {
            return view('central.vendors.dashboard', $this->dashboardService->prepareVendorDashboardData());
        }
        return view('vendor.dashboard', $this->dashboardService->prepareVendorDashboardData());
    }

    /**
     * Get dashboard stats data filter.
     */
    public function dashboardStatsDataFilter(Request $request)
    {
        $result = $this->dashboardService->getDashboardStats($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }
}