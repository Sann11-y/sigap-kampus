<?php

namespace App\Http\Requests\Superadmin;

use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

/** Validasi reset kata sandi pengguna oleh Superadmin. */
class ResetUserPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        return $actor !== null
            && $target instanceof User
            && Gate::forUser($actor)->allows('resetPassword', $target);
    }

    protected function failedAuthorization(): void
    {
        $target = $this->route('user');

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $this->user(),
            'superadmin_user_password_reset_forbidden',
            'users',
            $target instanceof User ? $target->id : null,
        );

        abort(403, 'Hanya Superadmin yang berwenang melakukan reset kata sandi pengguna.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter dan mengandung kombinasi huruf serta angka.',
        ];
    }
}
