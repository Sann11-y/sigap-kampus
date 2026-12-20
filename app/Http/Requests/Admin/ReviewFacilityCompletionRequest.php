<?php

namespace App\Http\Requests\Admin;

use App\Models\FacilityReport;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi konfirmasi selesai atau reopen tiket oleh Admin Sarpras. */
class ReviewFacilityCompletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $report = $this->route('report');

        return $user !== null
            && $report instanceof FacilityReport
            && Gate::forUser($user)->allows('reviewCompletion', $report);
    }

    protected function failedAuthorization(): void
    {
        $user = $this->user();
        $report = $this->route('report');

        $reason = 'admin_facility_review_forbidden';
        if ($report instanceof FacilityReport && $user !== null) {
            $reason = ! $user->isAdmin()
                ? 'separation_of_duties_facility_review_forbidden: '.$user->role
                : 'facility_report_invalid_status_for_review: '.$report->status;
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'facility_reports',
            $report instanceof FacilityReport ? $report->id : null,
        );

        abort(403, 'Hanya Admin Sarpras yang dapat mengonfirmasi selesai atau membuka ulang tiket yang menunggu konfirmasi admin.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([FacilityReport::STATUS_SELESAI, 'reopen'])],
            // Catatan revisi hanya wajib diisi saat admin memilih reopen.
            'admin_note' => [
                Rule::when(
                    $this->input('decision') === 'reopen',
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
            'decision.required' => 'Keputusan konfirmasi hasil perbaikan wajib dipilih.',
            'decision.in' => 'Keputusan harus Konfirmasi Selesai atau Reopen untuk Revisi.',
            'admin_note.required' => 'Catatan revisi wajib diisi minimal 10 karakter saat membuka ulang tiket.',
            'admin_note.min' => 'Catatan revisi minimal 10 karakter.',
            'admin_note.max' => 'Catatan admin maksimal 1000 karakter.',
        ];
    }
}
