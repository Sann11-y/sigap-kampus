<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Pencatat audit keamanan lapisan aplikasi (source = LARAVEL_APP, append-only). */
class SecurityAuditService
{
    /** Catat kegagalan login beserta IP — password tidak pernah masuk log. */
    public function recordLoginFailed(
        Request $request,
        string $identifier,
        ?User $user,
        string $reason,
    ): AuditLog {
        return AuditLog::query()->create([
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_LOGIN_FAILED,
            'user_id' => $user?->id,
            'db_user' => null,
            'table_name' => 'users',
            'record_id' => $user?->id,
            'old_values' => null,
            'new_values' => [
                'identifier' => Str::limit(trim($identifier), 120),
                'reason' => $reason,
                'user_agent' => Str::limit((string) $request->userAgent(), 255),
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }

    /** Catat pelanggaran otorisasi RBAC/Anti-IDOR (HTTP 403). */
    public function recordAccessDenied(
        Request $request,
        ?User $user,
        string $reason,
        ?string $tableName = null,
        ?int $recordId = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => $user?->id,
            'db_user' => null,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'old_values' => null,
            'new_values' => [
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'route' => $request->route()?->getName(),
                'user_role' => $user?->role,
                'reason' => $reason,
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
