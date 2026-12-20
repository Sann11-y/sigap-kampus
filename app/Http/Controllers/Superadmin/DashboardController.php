<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use App\Services\UserManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Dasbor ringkasan Superadmin: statistik akun, peringatan anomali, & 8 audit log terbaru. */
class DashboardController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function __invoke(Request $request): View
    {
        $recentAuditLogs = AuditLog::query()
            ->with('user:id,name,email,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('superadmin.dashboard', [
            'user' => $request->user(),
            'userMetrics' => $this->userService->getUserMetrics(),
            'auditMetrics' => $this->auditLogService->getAnomalySummary(),
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
