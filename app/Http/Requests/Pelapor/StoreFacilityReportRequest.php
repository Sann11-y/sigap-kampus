<?php

namespace App\Http\Requests\Pelapor;

use App\Models\Category;
use App\Models\FacilityReport;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi laporan fasilitas baru: foto Before wajib & tanpa input priority dari pelapor. */
class StoreFacilityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('create', FacilityReport::class);
    }

    protected function failedAuthorization(): void
    {
        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $this->user(),
            'facility_report_create_forbidden',
            'facility_reports',
        );

        abort(403, 'Anda tidak memiliki izin untuk membuat laporan fasilitas.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')->where('is_active', true),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('type', Category::TYPE_FASILITAS)
                    ->where('is_active', true),
            ],
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'description' => ['required', 'string', 'min:15', 'max:3000'],
            'damage_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
            'damage_photo.required' => 'Foto kerusakan awal (Before) wajib diunggah.',
            'damage_photo.image' => 'Berkas foto kerusakan harus berupa gambar.',
            'damage_photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'damage_photo.max' => 'Ukuran foto kerusakan maksimal 2 MB.',
        ];
    }
}
