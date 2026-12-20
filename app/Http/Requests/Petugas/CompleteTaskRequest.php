<?php

namespace App\Http\Requests\Petugas;

use App\Models\FacilityReport;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Validasi penyelesaian tugas teknisi: foto bukti After (maks 2 MB) & catatan wajib diisi. */
class CompleteTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $report = $this->route('report');

        return $user !== null
            && $report instanceof FacilityReport
            && Gate::forUser($user)->allows('submitCompletion', $report);
    }

    protected function failedAuthorization(): void
    {
        $report = $this->route('report');
        $user = $this->user();

        $reason = 'petugas_task_complete_forbidden';
        if ($report instanceof FacilityReport && $user !== null) {
            $reason = $report->assigned_to !== $user->id
                ? 'idor_petugas_task_complete_forbidden'
                : 'petugas_task_invalid_status_for_complete: '.$report->status;
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'facility_reports',
            $report instanceof FacilityReport ? $report->id : null,
        );

        abort(403, 'Anda hanya dapat mengirim bukti penyelesaian untuk tiket yang ditugaskan kepada Anda dan berstatus Sedang Dikerjakan.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'repair_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'technician_note' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'repair_proof.required' => 'Foto bukti perbaikan (After) wajib diunggah.',
            'repair_proof.image' => 'Berkas bukti perbaikan harus berupa gambar.',
            'repair_proof.mimes' => 'Format foto bukti perbaikan harus JPG, JPEG, PNG, atau WEBP.',
            'repair_proof.max' => 'Ukuran foto bukti perbaikan maksimal 2 MB.',
            'technician_note.required' => 'Catatan hasil perbaikan teknisi wajib diisi.',
            'technician_note.min' => 'Catatan teknisi minimal 10 karakter agar mudah diverifikasi Admin Sarpras.',
            'technician_note.max' => 'Catatan teknisi maksimal 2000 karakter.',
        ];
    }
}
