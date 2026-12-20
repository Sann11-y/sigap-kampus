<?php

namespace App\Http\Requests\LostFound;

use App\Models\Category;
use App\Models\LostFoundItem;
use App\Services\LostFoundService;
use App\Services\SecurityAuditService;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi edit barang Lost & Found; hanya Admin yang diizinkan mengirim perubahan status. */
class UpdateLostFoundItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $item = $this->route('item');

        return $user !== null
            && $item instanceof LostFoundItem
            && Gate::forUser($user)->allows('update', $item);
    }

    protected function failedAuthorization(): void
    {
        $user = $this->user();
        $item = $this->route('item');

        $reason = 'lost_found_update_forbidden';
        if ($item instanceof LostFoundItem && $user !== null) {
            if ($user->isPelapor() && $item->reporter_id !== $user->id) {
                $reason = 'idor_lost_found_update_forbidden';
            } elseif ($user->isPelapor() && ! $item->isEditableByReporter()) {
                $reason = 'lost_found_already_returned_not_editable';
            }
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'lost_found_items',
            $item instanceof LostFoundItem ? $item->id : null,
        );

        abort(403, 'Anda tidak memiliki izin untuk mengubah data barang ini.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Izinkan lokasi/kategori asal tetap lolos validasi meski sudah dinonaktifkan.
        $item = $this->route('item');
        $currentLocationId = $item instanceof LostFoundItem ? $item->location_id : null;
        $currentCategoryId = $item instanceof LostFoundItem ? $item->category_id : null;

        $rules = [
            'type' => ['required', Rule::in([LostFoundItem::TYPE_LOST, LostFoundItem::TYPE_FOUND])],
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
                    ->where('type', Category::TYPE_BARANG)
                    ->where(function (Builder $query) use ($currentCategoryId): void {
                        $query->where('is_active', true);

                        if ($currentCategoryId !== null) {
                            $query->orWhere('id', $currentCategoryId);
                        }
                    }),
            ],
            'item_name' => ['required', 'string', 'min:3', 'max:150'],
            'public_description' => ['required', 'string', 'min:10', 'max:2000'],
            'incident_date' => ['required', 'date', 'before_or_equal:today'],
            'storage_location' => [
                Rule::when(
                    $this->input('type') === LostFoundItem::TYPE_FOUND,
                    ['required', 'string', 'min:3', 'max:200'],
                    ['nullable', 'string', 'max:200'],
                ),
            ],
            'item_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($this->user()?->isAdmin()) {
            $rules['status'] = ['nullable', Rule::in(LostFoundService::FILTERABLE_STATUSES)];
        }

        return $rules;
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
            'status.in' => 'Status barang tidak valid.',
        ];
    }
}
