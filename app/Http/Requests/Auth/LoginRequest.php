<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Validasi input login tunggal (Email/NIM/NIDN/NIP) dan pembentuk kunci rate limiter. */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Email atau NIM/NIDN/NIP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    /** Gabungkan identifier (lowercase) + IP agar rate limit menarget kombinasi akun dan asal request. */
    public function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower(trim($this->string('login')->toString())).'|'.$this->ip()
        );
    }
}
