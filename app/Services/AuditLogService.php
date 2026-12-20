<?php

namespace App\Services;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Layanan pembacaan audit log, deteksi 3 anomali otomatis, dan penyusunan JSON diff. */
class AuditLogService
{
    public const BRUTE_FORCE_THRESHOLD = 5;

    public const ACCESS_DENIED_SPIKE_THRESHOLD = 5;

    /**
     * Sumber log yang diizinkan untuk filter URL.
     *
     * @var array<int, string>
     */
    public const FILTERABLE_SOURCES = [
        AuditLog::SOURCE_LARAVEL_APP,
        AuditLog::SOURCE_MYSQL_TRIGGER,
    ];

    /**
     * Kunci sensitif yang selalu disensor ([REDACTED]) di JSON Diff Viewer.
     *
     * @var array<int, string>
     */
    private const REDACTED_KEYS = [
        'password',
        'phone_number',
        'remember_token',
        'secret_proof_description',
    ];

    /**
     * Hitung 3 indikator anomali otomatis (brute-force, lonjakan 403, trigger non-sigap_app).
     *
     * @return array{
     *     total_logs: int,
     *     login_failed_24h: int,
     *     brute_force_ips: Collection<int, object>,
     *     has_brute_force_anomaly: bool,
     *     access_denied_24h: int,
     *     access_denied_top_ips: Collection<int, object>,
     *     has_access_denied_spike: bool,
     *     suspicious_triggers: int,
     *     suspicious_db_users: array<int, string>,
     *     has_suspicious_trigger_anomaly: bool,
     *     has_any_anomaly: bool
     * }
     */
    public function getAnomalySummary(): array
    {
        $since24Hours = now()->subHours(24);

        $totalLogs = AuditLog::query()->count();

        $loginFailed24h = AuditLog::query()
            ->where('action', AuditLog::ACTION_LOGIN_FAILED)
            ->where('created_at', '>=', $since24Hours)
            ->count();

        $bruteForceIps = AuditLog::query()
            ->where('action', AuditLog::ACTION_LOGIN_FAILED)
            ->where('created_at', '>=', $since24Hours)
            ->whereNotNull('ip_address')
            ->selectRaw('ip_address, COUNT(*) as attempts')
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) >= ?', [self::BRUTE_FORCE_THRESHOLD])
            ->orderByDesc('attempts')
            ->get();

        $accessDenied24h = AuditLog::query()
            ->where('action', AuditLog::ACTION_ACCESS_DENIED)
            ->where('created_at', '>=', $since24Hours)
            ->count();

        $accessDeniedTopIps = AuditLog::query()
            ->where('action', AuditLog::ACTION_ACCESS_DENIED)
            ->where('created_at', '>=', $since24Hours)
            ->whereNotNull('ip_address')
            ->selectRaw('ip_address, COUNT(*) as attempts')
            ->groupBy('ip_address')
            ->orderByDesc('attempts')
            ->limit(5)
            ->get();

        $suspiciousTriggers = AuditLog::query()
            ->suspiciousDbUsers()
            ->count();

        $suspiciousDbUsers = AuditLog::query()
            ->suspiciousDbUsers()
            ->select('db_user')
            ->distinct()
            ->pluck('db_user')
            ->map(fn (?string $dbUser): string => $dbUser !== null && $dbUser !== '' ? $dbUser : '(NULL)')
            ->values()
            ->all();

        $hasBruteForce = $bruteForceIps->isNotEmpty();
        $hasAccessDeniedSpike = $accessDenied24h >= self::ACCESS_DENIED_SPIKE_THRESHOLD;
        $hasSuspiciousTriggers = $suspiciousTriggers > 0;

        return [
            'total_logs' => $totalLogs,
            'login_failed_24h' => $loginFailed24h,
            'brute_force_ips' => $bruteForceIps,
            'has_brute_force_anomaly' => $hasBruteForce,
            'access_denied_24h' => $accessDenied24h,
            'access_denied_top_ips' => $accessDeniedTopIps,
            'has_access_denied_spike' => $hasAccessDeniedSpike,
            'suspicious_triggers' => $suspiciousTriggers,
            'suspicious_db_users' => $suspiciousDbUsers,
            'has_suspicious_trigger_anomaly' => $hasSuspiciousTriggers,
            'has_any_anomaly' => $hasBruteForce || $hasAccessDeniedSpike || $hasSuspiciousTriggers,
        ];
    }

    /**
     * Paginasi audit log read-only dengan filter tanggal & pencarian berparameter.
     *
     * @param  array{source?: string, action?: string, date_from?: string, date_to?: string, q?: string}  $filters
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function paginateAuditLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = AuditLog::query()
            ->with('user:id,name,email,role,identity_number');

        $source = (string) ($filters['source'] ?? '');
        if (in_array($source, self::FILTERABLE_SOURCES, true)) {
            $query->fromSource($source);
        }

        $action = trim((string) ($filters['action'] ?? ''));
        if ($action !== '') {
            $query->where('action', $action);
        }

        $dateFrom = $this->parseDateFilter($filters['date_from'] ?? null);
        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom->copy()->startOfDay());
        }

        $dateTo = $this->parseDateFilter($filters['date_to'] ?? null);
        if ($dateTo !== null) {
            $query->where('created_at', '<=', $dateTo->copy()->endOfDay());
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            // Escape wildcard agar pencarian '%' atau '_' tidak memicu pola LIKE tak terduga.
            $likePattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery
                    ->where('action', 'like', $likePattern)
                    ->orWhere('db_user', 'like', $likePattern)
                    ->orWhere('ip_address', 'like', $likePattern)
                    ->orWhere('table_name', 'like', $likePattern);
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Daftar aksi audit unik untuk dropdown filter.
     *
     * @return array<int, string>
     */
    public function distinctActions(): array
    {
        return AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->filter(fn (mixed $value): bool => is_string($value) && $value !== '')
            ->values()
            ->all();
    }

    /**
     * Susun payload perbandingan old_values vs new_values dengan penyensoran defensif field sensitif.
     *
     * @return array{
     *     id: int,
     *     source: string,
     *     action: string,
     *     table_name: string,
     *     record_id: string,
     *     db_user: string,
     *     ip_address: string,
     *     actor: string,
     *     created_at: string,
     *     is_suspicious_trigger: bool,
     *     old_json: string,
     *     new_json: string,
     *     rows: array<int, array{key: string, old: string, new: string, status: string}>
     * }
     */
    public function buildDiffPayload(AuditLog $auditLog): array
    {
        $oldSanitized = $this->sanitizeValues($auditLog->old_values);
        $newSanitized = $this->sanitizeValues($auditLog->new_values);

        $keys = array_values(array_unique(array_merge(
            array_keys($oldSanitized ?? []),
            array_keys($newSanitized ?? []),
        )));

        $rows = [];
        foreach ($keys as $key) {
            $hasOld = is_array($oldSanitized) && array_key_exists($key, $oldSanitized);
            $hasNew = is_array($newSanitized) && array_key_exists($key, $newSanitized);

            $oldRaw = $hasOld ? $oldSanitized[$key] : null;
            $newRaw = $hasNew ? $newSanitized[$key] : null;

            if (! $hasOld && $hasNew) {
                $status = 'added';
            } elseif ($hasOld && ! $hasNew) {
                $status = 'removed';
            } elseif ($oldRaw !== $newRaw) {
                $status = 'modified';
            } else {
                $status = 'unchanged';
            }

            $rows[] = [
                'key' => (string) $key,
                'old' => $hasOld ? $this->stringifyValue($oldRaw) : '—',
                'new' => $hasNew ? $this->stringifyValue($newRaw) : '—',
                'status' => $status,
            ];
        }

        $isSuspiciousTrigger = $auditLog->source === AuditLog::SOURCE_MYSQL_TRIGGER
            && ($auditLog->db_user === null || $auditLog->db_user !== 'sigap_app@localhost');

        return [
            'id' => $auditLog->id,
            'source' => $auditLog->source,
            'action' => $auditLog->action,
            'table_name' => $auditLog->table_name ?? '-',
            'record_id' => $auditLog->record_id !== null ? (string) $auditLog->record_id : '-',
            'db_user' => $auditLog->db_user ?? '-',
            'ip_address' => $auditLog->ip_address ?? '-',
            'actor' => $auditLog->user !== null
                ? "{$auditLog->user->name} ({$auditLog->user->role})"
                : 'Sistem / Tidak Terautentikasi',
            'created_at' => $auditLog->created_at?->format('d/m/Y H:i:s') ?? '-',
            'is_suspicious_trigger' => $isSuspiciousTrigger,
            'old_json' => $oldSanitized !== null
                ? (string) json_encode($oldSanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : 'null',
            'new_json' => $newSanitized !== null
                ? (string) json_encode($newSanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : 'null',
            'rows' => $rows,
        ];
    }

    /**
     * Sensor rekursif field rahasia pada snapshot JSON.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function sanitizeValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $sanitized = [];
        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeValues($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    }

    private function parseDateFilter(?string $date): ?Carbon
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        $parsed = Carbon::createFromFormat('Y-m-d', trim($date));

        if ($parsed === false || $parsed->format('Y-m-d') !== trim($date)) {
            return null;
        }

        return $parsed;
    }
}
