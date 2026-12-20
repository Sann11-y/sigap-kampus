<?php

namespace App\Http\Requests\Admin;

use App\Models\Location;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi tambah master lokasi baru (unik per gedung+lantai+ruangan). */
class StoreLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('create', Location::class);
    }

    protected function failedAuthorization(): void
    {
        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $this->user(),
            'admin_location_create_forbidden',
            'locations',
        );

        abort(403, 'Hanya Admin Sarpras yang berwenang menambah master lokasi.');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'building_name' => trim((string) $this->input('building_name', '')),
            'floor' => trim((string) $this->input('floor', '')),
            'room_name' => trim((string) $this->input('room_name', '')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'building_name' => ['required', 'string', 'max:100'],
            'floor' => ['required', 'string', 'max:50'],
            'room_name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('locations', 'room_name')
                    ->where('building_name', $this->input('building_name'))
                    ->where('floor', $this->input('floor')),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'building_name.required' => 'Nama gedung wajib diisi.',
            'building_name.max' => 'Nama gedung maksimal 100 karakter.',
            'floor.required' => 'Lantai wajib diisi.',
            'floor.max' => 'Lantai maksimal 50 karakter.',
            'room_name.required' => 'Nama ruangan wajib diisi.',
            'room_name.max' => 'Nama ruangan maksimal 150 karakter.',
            'room_name.unique' => 'Kombinasi gedung, lantai, dan ruangan tersebut sudah terdaftar.',
        ];
    }
}
