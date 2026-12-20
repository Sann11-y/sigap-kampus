<?php

namespace App\Http\Requests\Pelapor;

use App\Models\Category;
use App\Models\FacilityReport;
use App\Services\SecurityAuditService;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi edit laporan menunggu verifikasi; foto Before bersifat opsional (nullable) saat edit. */
class UpdateFacilityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $report = $this->route('report');

        return $user !== null
            && $report instanceof FacilityReport
            && Gate::forUser($user)->allows('update', $report);
    }

    protected function failedAuthorization(): void
    {
        $report = $this->route('report');
        $user = $this->user();

        $reason = 'facility_report_update_forbidden';
        if ($report instanceof FacilityReport && $user !== null) {
            $reason = $report->reporter_id !== $user->id
                ? 'idor_facility_report_update_forbidden'
                : 'facility_report_status_not_editable: '.$report->status;
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'facility_reports',
            $report instanceof FacilityReport ? $report->id : null,
        );

        abort(403, 'Anda hanya dapat menyunting laporan milik sendiri yang masih berstatus Menunggu Verifikasi.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Izinkan lokasi/kategori asal tetap lolos validasi meski sudah dinonaktifkan.
        $report = $this->route('report');
        $currentLocationId = $report instanceof FacilityReport ? $report->location_id : null;
        $currentCategoryId = $report instanceof FacilityReport ? $report->category_id : null;

        return [
            'location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')->where(function (Builder $query) use ($currentLocationId): void {
                    $query->where('is_active', true);

                    if ($currentLocationId !== null) {
                        $query->orWhere('id', $currentLocationId);
                    }
                }),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('type', Category::TYPE_FASILITAS)
                    ->where(function (Builder $query) use ($currentCategoryId): void {
                        $query->where('is_active', true);

                        if ($currentCategoryId !== null) {
                            $query->orWhere('id', $currentCategoryId);
                        }
                    }),
            ],
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'description' => ['required', 'string', 'min:15', 'max:3000'],
            'damage_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'location_id.required' => 'Lokasi fasilitas wajib dipilih.',
            'location_id.exists' => 'Lokasi yang dipilih tidak tersedia atau sudah dinonaktifkan.',
            'category_id.required' => 'Kategori kerusakan fasilitas wajib dipilih.',
            'category_id.exists' => 'Kategori fasilitas yang dipilih tidak valid atau sudah dinonaktifkan.',
            'title.required' => 'Judul laporan wajib diisi.',
            'title.min' => 'Judul laporan minimal 5 karakter.',
            'title.max' => 'Judul laporan maksimal 200 karakter.',
            'description.required' => 'Deskripsi kerusakan wajib diisi.',
            'description.min' => 'Deskripsi kerusakan minimal 15 karakter agar mudah diverifikasi.',
            'description.max' => 'Deskripsi kerusakan maksimal 3000 karakter.',
            'damage_photo.image' => 'Berkas foto kerusakan harus berupa gambar.',
            'damage_photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'damage_photo.max' => 'Ukuran foto kerusakan maksimal 2 MB.',
        ];
    }
}
