<?php

namespace App\Http\Requests\Admin;

use App\Models\FacilityReport;
use App\Models\User;
use App\Services\AdminFacilityReportService;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi verifikasi & penugasan tiket atau penolakan oleh Admin Sarpras. */
class VerifyFacilityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $report = $this->route('report');

        return $user !== null
            && $report instanceof FacilityReport
            && Gate::forUser($user)->allows('verifyAndAssign', $report);
    }

    protected function failedAuthorization(): void
    {
        $user = $this->user();
        $report = $this->route('report');

        $reason = 'admin_facility_verify_forbidden';
        if ($report instanceof FacilityReport && $user !== null) {
            $reason = ! $user->isAdmin()
                ? 'separation_of_duties_facility_verify_forbidden: '.$user->role
                : 'facility_report_invalid_status_for_verify: '.$report->status;
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'facility_reports',
            $report instanceof FacilityReport ? $report->id : null,
        );

        abort(403, 'Hanya Admin Sarpras yang dapat memverifikasi dan menugaskan laporan yang masih berstatus Menunggu Verifikasi.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Prioritas & teknisi wajib saat ditugaskan; alasan wajib saat tiket ditolak.
        $isAssigning = $this->input('decision') === FacilityReport::STATUS_DITUGASKAN;
        $isRejecting = $this->input('decision') === FacilityReport::STATUS_DITOLAK;

        return [
            'decision' => [
                'required',
                Rule::in([FacilityReport::STATUS_DITUGASKAN, FacilityReport::STATUS_DITOLAK]),
            ],
            'priority' => [
                Rule::when(
                    $isAssigning,
                    ['required', Rule::in(AdminFacilityReportService::FILTERABLE_PRIORITIES)],
                    ['nullable'],
                ),
            ],
            'assigned_to' => [
                Rule::when(
                    $isAssigning,
                    [
                        'required',
                        'integer',
                        Rule::exists('users', 'id')
                            ->where('role', User::ROLE_PETUGAS)
                            ->where('is_active', true),
                    ],
                    ['nullable'],
                ),
            ],
            'admin_note' => [
                Rule::when(
                    $isRejecting,
                    ['required', 'string', 'min:10', 'max:1000'],
                    ['nullable', 'string', 'max:1000'],
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan verifikasi tiket wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi harus Tugaskan ke Teknisi atau Tolak Laporan.',
            'priority.required' => 'Prioritas penanganan wajib ditentukan saat menugaskan teknisi.',
            'priority.in' => 'Prioritas harus salah satu dari: Rendah, Sedang, Tinggi, atau Darurat.',
            'assigned_to.required' => 'Teknisi Sarpras wajib dipilih saat menugaskan tiket.',
            'assigned_to.exists' => 'Teknisi yang dipilih tidak valid atau sudah nonaktif.',
            'admin_note.required' => 'Alasan penolakan wajib diisi minimal 10 karakter.',
            'admin_note.min' => 'Alasan penolakan minimal 10 karakter.',
            'admin_note.max' => 'Catatan admin maksimal 1000 karakter.',
        ];
    }
}
