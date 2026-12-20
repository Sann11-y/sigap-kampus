<?php

namespace App\Http\Requests\Petugas;

use App\Models\FacilityReport;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Otorisasi aksi "Mulai Kerjakan" khusus teknisi tertugaskan saat status Ditugaskan. */
class StartTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $report = $this->route('report');

        return $user !== null
            && $report instanceof FacilityReport
            && Gate::forUser($user)->allows('startTask', $report);
    }

    protected function failedAuthorization(): void
    {
        $report = $this->route('report');
        $user = $this->user();

        $reason = 'petugas_task_start_forbidden';
        if ($report instanceof FacilityReport && $user !== null) {
            $reason = $report->assigned_to !== $user->id
                ? 'idor_petugas_task_start_forbidden'
                : 'petugas_task_invalid_status_for_start: '.$report->status;
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'facility_reports',
            $report instanceof FacilityReport ? $report->id : null,
        );

        abort(403, 'Anda hanya dapat memulai pengerjaan tiket yang ditugaskan kepada Anda dan berstatus Ditugaskan.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
