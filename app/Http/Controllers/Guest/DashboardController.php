<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\MonitoringService;
use Illuminate\Http\Request;

/**
 * Guest\DashboardController
 * ---------------------------------------------------------------------
 * Dashboard Public (GET /) — design.md §3, agents.md §8.
 *
 * STATUS: 6 parameter card SUDAH tersambung ke data asli
 * `tb_monitoring_udara01` lewat App\Services\MonitoringService (satu
 * sumber dipakai bareng oleh Guest & Admin, agents.md §6.1 — jangan
 * dobel logic). `status` (NORMAL/PERINGATAN/KRITIS) MASIH null/"-"
 * sampai skema `master_baku_mutu` dikonfirmasi Mitchel — lihat komentar
 * di MonitoringService, jangan ditebak di sini.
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
        return view('dashboard.dashboard-public', $this->monitoring->ringkasanDashboard());
    }

    /**
     * Endpoint polling AJAX (design.md §16, agents.md §2 — 5-10 detik,
     * bukan WebSocket).
     */
    public function poll(Request $request)
    {
        return response()->json($this->monitoring->ringkasanDashboard());
    }
}
