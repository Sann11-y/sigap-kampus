<?php

namespace App\Http\Requests\Superadmin;

use App\Models\User;
use App\Services\SecurityAuditService;
use App\Services\UserManagementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Validasi pembuatan akun baru oleh Superadmin (reporter_type wajib hanya untuk Pelapor). */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && Gate::forUser($actor)->allows('create', User::class);
    }

    protected function failedAuthorization(): void
    {
        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $this->user(),
            'superadmin_user_create_forbidden',
            'users',
        );

        abort(403, 'Hanya Superadmin yang berwenang membuat akun pengguna baru.');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'identity_number' => trim((string) $this->input('identity_number', '')),
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'role' => trim((string) $this->input('role', '')),
            'reporter_type' => $this->input('reporter_type') !== null && trim((string) $this->input('reporter_type')) !== ''
                ? trim((string) $this->input('reporter_type'))
                : null,
            'phone_number' => $this->input('phone_number') !== null && trim((string) $this->input('phone_number')) !== ''
                ? trim((string) $this->input('phone_number'))
                : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'identity_number' => ['required', 'string', 'max:50', Rule::unique('users', 'identity_number')],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(UserManagementService::FILTERABLE_ROLES)],
            // Jenis pelapor (mahasiswa/dosen) hanya wajib saat peran akun = pelapor.
            'reporter_type' => [
                Rule::when(
                    $this->input('role') === User::ROLE_PELAPOR,
                    ['required', Rule::in([User::REPORTER_MAHASISWA, User::REPORTER_DOSEN])],
                    ['nullable'],
                ),
            ],
            'phone_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identity_number.required' => 'Nomor identitas (NIM/NIDN/NIP) wajib diisi.',
            'identity_number.unique' => 'Nomor identitas tersebut sudah terdaftar.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan.',
            'role.required' => 'Peran akun wajib dipilih.',
            'role.in' => 'Peran akun harus salah satu dari: Pelapor, Petugas, Admin, atau Superadmin.',
            'reporter_type.required' => 'Jenis pelapor (Mahasiswa/Dosen) wajib dipilih untuk peran Pelapor.',
            'reporter_type.in' => 'Jenis pelapor harus Mahasiswa atau Dosen.',
            'phone_number.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, -, atau tanda kurung (8-25 karakter).',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter dan mengandung kombinasi huruf serta angka.',
        ];
    }
}
