<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MonitoringService;
use Illuminate\Http\Request;

/**
 * Admin\DashboardController
 * ---------------------------------------------------------------------
 * Dashboard Administrator (GET /admin, di balik middleware `auth`) —
 * design.md §3, agents.md §8.
 *
 * STATUS: sama seperti Guest\DashboardController — sengaja identik,
 * keduanya delegasi ke App\Services\MonitoringService supaya tidak
 * dobel logic (agents.md §6.1).
 */
class DashboardController extends Controller
{
    private $monitoring;

    public function __construct(MonitoringService $monitoring)
    {
        $this->monitoring = $monitoring;
    }

    public function index(Request $request)
    {
        return view('admin.dashboard-admin', $this->monitoring->ringkasanDashboard());
    }

    public function poll(Request $request)
    {
        return response()->json($this->monitoring->ringkasanDashboard());
    }
}
