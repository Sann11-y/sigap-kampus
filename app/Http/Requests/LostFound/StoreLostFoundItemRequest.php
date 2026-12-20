<?php

namespace App\Http\Requests\LostFound;

use App\Models\Category;
use App\Models\LostFoundItem;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi posting barang Lost & Found; storage_location wajib hanya untuk barang temuan. */
class StoreLostFoundItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('create', LostFoundItem::class);
    }

    protected function failedAuthorization(): void
    {
        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $this->user(),
            'lost_found_create_forbidden',
            'lost_found_items',
        );

        abort(403, 'Anda tidak memiliki izin untuk memposting data Lost & Found.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([LostFoundItem::TYPE_LOST, LostFoundItem::TYPE_FOUND])],
            'location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')->where('is_active', true),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('type', Category::TYPE_BARANG)
                    ->where('is_active', true),
            ],
            'item_name' => ['required', 'string', 'min:3', 'max:150'],
            'public_description' => ['required', 'string', 'min:10', 'max:2000'],
            'incident_date' => ['required', 'date', 'before_or_equal:today'],
            // Lokasi penyimpanan wajib hanya jika barang berjenis temuan (found).
            'storage_location' => [
                Rule::when(
                    $this->input('type') === LostFoundItem::TYPE_FOUND,
                    ['required', 'string', 'min:3', 'max:200'],
                    ['nullable', 'string', 'max:200'],
                ),
            ],
            'item_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Tipe laporan barang (Hilang atau Temuan) wajib dipilih.',
            'type.in' => 'Tipe barang tidak valid.',
            'location_id.required' => 'Lokasi kejadian wajib dipilih.',
            'location_id.exists' => 'Lokasi yang dipilih tidak tersedia atau sudah dinonaktifkan.',
            'category_id.required' => 'Kategori barang wajib dipilih.',
            'category_id.exists' => 'Kategori barang yang dipilih tidak valid atau sudah dinonaktifkan.',
            'item_name.required' => 'Nama barang wajib diisi.',
            'item_name.min' => 'Nama barang minimal 3 karakter.',
            'item_name.max' => 'Nama barang maksimal 150 karakter.',
            'public_description.required' => 'Deskripsi umum barang wajib diisi.',
            'public_description.min' => 'Deskripsi umum minimal 10 karakter.',
            'public_description.max' => 'Deskripsi umum maksimal 2000 karakter.',
            'incident_date.required' => 'Tanggal kejadian wajib diisi.',
            'incident_date.date' => 'Format tanggal kejadian tidak valid.',
            'incident_date.before_or_equal' => 'Tanggal kejadian tidak boleh melebihi hari ini.',
            'storage_location.required' => 'Lokasi penyimpanan wajib diisi untuk barang temuan.',
            'storage_location.min' => 'Lokasi penyimpanan minimal 3 karakter.',
            'storage_location.max' => 'Lokasi penyimpanan maksimal 200 karakter.',
            'item_photo.image' => 'Berkas foto barang harus berupa gambar.',
            'item_photo.mimes' => 'Format foto barang harus JPG, JPEG, PNG, atau WEBP.',
            'item_photo.max' => 'Ukuran foto barang maksimal 2 MB.',
        ];
    }
}
