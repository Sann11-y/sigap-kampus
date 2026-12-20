<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi ubah master kategori dengan pengecualian unik untuk ID kategori saat ini. */
class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $category = $this->route('category');

        return $user !== null
            && $category instanceof Category
            && Gate::forUser($user)->allows('update', $category);
    }

    protected function failedAuthorization(): void
    {
        $category = $this->route('category');

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $this->user(),
            'admin_category_update_forbidden',
            'categories',
            $category instanceof Category ? $category->id : null,
        );

        abort(403, 'Hanya Admin Sarpras yang berwenang mengubah master kategori.');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'type' => trim((string) $this->input('type', '')),
            'description' => $this->input('description') !== null ? trim((string) $this->input('description')) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')
                    ->where('type', $this->input('type'))
                    ->ignore($category?->id),
            ],
            'type' => ['required', Rule::in([Category::TYPE_FASILITAS, Category::TYPE_BARANG])],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori pada tipe tersebut sudah terdaftar.',
            'type.required' => 'Tipe kategori wajib dipilih.',
            'type.in' => 'Tipe kategori harus Fasilitas atau Barang.',
            'description.max' => 'Deskripsi kategori maksimal 500 karakter.',
        ];
    }
}
