<?php

namespace App\Http\Controllers\Pelapor;

use App\Http\Controllers\Controller;
use App\Services\FacilityReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Ringkasan metrik dan 5 laporan fasilitas terbaru khusus milik pelapor yang login. */
class DashboardController extends Controller
{
    public function __construct(private readonly FacilityReportService $reportService) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('pelapor.dashboard', [
            'user' => $user,
            'metrics' => $this->reportService->getReporterDashboardStats($user),
            'recentReports' => $this->reportService->getRecentReporterReports($user, 5),
        ]);
    }
}
