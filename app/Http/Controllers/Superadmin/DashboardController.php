<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $since24Hours = now()->subHours(24);

        $userMetrics = [
            'total' => User::query()->count(),
            'active' => User::query()->active()->count(),
            'inactive' => User::query()->where('is_active', false)->count(),
            'pelapor' => User::query()->withRole(User::ROLE_PELAPOR)->count(),
            'petugas' => User::query()->withRole(User::ROLE_PETUGAS)->count(),
            'admin' => User::query()->withRole(User::ROLE_ADMIN)->count(),
            'superadmin' => User::query()->withRole(User::ROLE_SUPERADMIN)->count(),
        ];

        $auditMetrics = [
            'total_logs' => AuditLog::query()->count(),
            'login_failed_24h' => AuditLog::query()
                ->where('action', AuditLog::ACTION_LOGIN_FAILED)
                ->where('created_at', '>=', $since24Hours)
                ->count(),
            'access_denied_24h' => AuditLog::query()
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('created_at', '>=', $since24Hours)
                ->count(),
            'suspicious_triggers' => AuditLog::query()->suspiciousDbUsers()->count(),
            'brute_force_ips' => AuditLog::query()
                ->where('action', AuditLog::ACTION_LOGIN_FAILED)
                ->where('created_at', '>=', $since24Hours)
                ->whereNotNull('ip_address')
                ->selectRaw('ip_address, COUNT(*) as attempts')
                ->groupBy('ip_address')
                ->havingRaw('COUNT(*) >= 5')
                ->get(),
        ];

        $recentAuditLogs = AuditLog::query()
            ->with('user:id,name,email,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('superadmin.dashboard', [
            'user' => $request->user(),
            'userMetrics' => $userMetrics,
            'auditMetrics' => $auditMetrics,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
