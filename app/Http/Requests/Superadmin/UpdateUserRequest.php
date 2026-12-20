<?php

namespace App\Http\Requests\Superadmin;

use App\Models\User;
use App\Services\SecurityAuditService;
use App\Services\UserManagementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi ubah data & peran akun oleh Superadmin dengan pengaman anti self-demotion/deactivation. */
class UpdateUserRequest extends FormRequest
{
    private string $denialReason = 'superadmin_user_update_forbidden';

    private string $denialMessage = 'Hanya Superadmin yang berwenang memperbarui akun pengguna.';

    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        if ($actor === null || ! $target instanceof User || Gate::forUser($actor)->denies('update', $target)) {
            return false;
        }

        // Cegah Superadmin menurunkan peran atau menonaktifkan akunnya sendiri.
        if ($actor->id === $target->id) {
            $incomingRole = trim((string) $this->input('role', $target->role));
            if ($incomingRole !== User::ROLE_SUPERADMIN) {
                $this->denialReason = 'superadmin_self_demotion_forbidden';
                $this->denialMessage = 'Superadmin tidak diperbolehkan menurunkan peran akunnya sendiri.';

                return false;
            }

            if ($this->has('is_active') && ! $this->boolean('is_active')) {
                $this->denialReason = 'superadmin_self_deactivation_forbidden';
                $this->denialMessage = 'Superadmin tidak diperbolehkan menonaktifkan akunnya sendiri.';

                return false;
            }
        }

        return true;
    }

    protected function failedAuthorization(): void
    {
        $target = $this->route('user');

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $this->user(),
            $this->denialReason,
            'users',
            $target instanceof User ? $target->id : null,
        );

        abort(403, $this->denialMessage);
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
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'identity_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'identity_number')->ignore($target?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($target?->id),
            ],
            'role' => ['required', Rule::in(UserManagementService::FILTERABLE_ROLES)],
            'reporter_type' => [
                Rule::when(
                    $this->input('role') === User::ROLE_PELAPOR,
                    ['required', Rule::in([User::REPORTER_MAHASISWA, User::REPORTER_DOSEN])],
                    ['nullable'],
                ),
            ],
            'phone_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,25}$/'],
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
            'identity_number.unique' => 'Nomor identitas tersebut sudah terdaftar pada akun lain.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'role.required' => 'Peran akun wajib dipilih.',
            'role.in' => 'Peran akun harus salah satu dari: Pelapor, Petugas, Admin, atau Superadmin.',
            'reporter_type.required' => 'Jenis pelapor (Mahasiswa/Dosen) wajib dipilih untuk peran Pelapor.',
            'reporter_type.in' => 'Jenis pelapor harus Mahasiswa atau Dosen.',
            'phone_number.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, -, atau tanda kurung (8-25 karakter).',
        ];
    }
}
