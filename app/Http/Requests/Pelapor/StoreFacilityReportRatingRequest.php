<?php

namespace App\Http\Requests\Pelapor;

use App\Models\FacilityReport;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Validasi rating kepuasan (1-5) — hanya boleh dikirim sekali setelah tiket Selesai. */
class StoreFacilityReportRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $report = $this->route('report');

        return $user !== null
            && $report instanceof FacilityReport
            && Gate::forUser($user)->allows('rate', $report);
    }

    protected function failedAuthorization(): void
    {
        $report = $this->route('report');
        $user = $this->user();

        $reason = 'facility_report_rating_forbidden';
        if ($report instanceof FacilityReport && $user !== null) {
            if ($report->reporter_id !== $user->id) {
                $reason = 'idor_facility_report_rating_forbidden';
            } elseif ($report->status !== FacilityReport::STATUS_SELESAI) {
                $reason = 'facility_report_not_completed_for_rating: '.$report->status;
            } else {
                $reason = 'facility_report_already_rated';
            }
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'facility_reports',
            $report instanceof FacilityReport ? $report->id : null,
        );

        abort(403, 'Penilaian hanya dapat diberikan sekali pada laporan milik Anda yang telah berstatus Selesai.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'rating_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Silakan pilih nilai bintang antara 1 sampai 5.',
            'rating.integer' => 'Nilai rating harus berupa angka bulat.',
            'rating.between' => 'Nilai rating harus antara 1 sampai 5 bintang.',
            'rating_comment.max' => 'Ulasan penilaian maksimal 1000 karakter.',
        ];
    }
}
