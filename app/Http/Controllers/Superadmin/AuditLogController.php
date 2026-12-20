<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pemantauan audit log keamanan read-only khusus Superadmin beserta diff & ringkasan anomali. */
class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly SecurityAuditService $securityAuditService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('viewAny', AuditLog::class)) {
            $this->securityAuditService->recordAccessDenied(
                $request,
                $user,
                'separation_of_duties_audit_log_forbidden',
                'audit_logs',
            );

            abort(403, 'Hanya Superadmin yang berwenang memantau Audit Log keamanan.');
        }

        $sourceFilter = $request->string('source')->toString();
        if (! in_array($sourceFilter, AuditLogService::FILTERABLE_SOURCES, true)) {
            $sourceFilter = '';
        }

        $actionFilter = trim($request->string('action')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());
        $search = trim($request->string('q')->toString());

        $auditLogs = $this->auditLogService->paginateAuditLogs([
            'source' => $sourceFilter,
            'action' => $actionFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'q' => $search,
        ]);

        // Siapkan diff old_values vs new_values per baris untuk modal JSON Diff Viewer.
        $diffPayloads = [];
        foreach ($auditLogs as $log) {
            $diffPayloads[$log->id] = $this->auditLogService->buildDiffPayload($log);
        }

        return view('superadmin.audit-logs.index', [
            'auditLogs' => $auditLogs,
            'diffPayloads' => $diffPayloads,
            'anomalies' => $this->auditLogService->getAnomalySummary(),
            'availableActions' => $this->auditLogService->distinctActions(),
            'filters' => [
                'source' => $sourceFilter,
                'action' => $actionFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'q' => $search,
            ],
        ]);
    }

    public function show(Request $request, AuditLog $auditLog): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('view', $auditLog)) {
            $this->securityAuditService->recordAccessDenied(
                $request,
                $user,
                'separation_of_duties_audit_log_detail_forbidden',
                'audit_logs',
                $auditLog->id,
            );

            abort(403, 'Hanya Superadmin yang berwenang melihat detail Audit Log keamanan.');
        }

        $auditLog->load('user:id,name,email,role,identity_number');

        return view('superadmin.audit-logs.show', [
            'auditLog' => $auditLog,
            'diffPayload' => $this->auditLogService->buildDiffPayload($auditLog),
        ]);
    }
}
