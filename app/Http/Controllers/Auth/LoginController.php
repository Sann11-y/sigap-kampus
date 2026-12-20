<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Unified Login satu pintu (Email atau NIM/NIDN/NIP) dengan rate limit & audit gagal masuk. */
class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, SecurityAuditService $auditService): RedirectResponse
    {
        $identifier = trim($request->string('login')->toString());
        $throttleKey = $request->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $matchedUser = $this->findUserByIdentifier($identifier);

            $auditService->recordLoginFailed($request, $identifier, $matchedUser, 'rate_limited');

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = $this->findUserByIdentifier($identifier);

        // Pesan error sengaja disamakan agar penyerang tidak bisa menebak akun mana yang terdaftar.
        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            $auditService->recordLoginFailed(
                $request,
                $identifier,
                $user,
                $user === null ? 'account_not_found' : 'invalid_password',
            );

            throw ValidationException::withMessages([
                'login' => 'Email/NIM/NIDN/NIP atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            $auditService->recordLoginFailed($request, $identifier, $user, 'account_inactive');

            throw ValidationException::withMessages([
                'login' => 'Akun Anda sedang dinonaktifkan. Hubungi Superadmin untuk informasi lebih lanjut.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        // Putar ulang ID sesi untuk mencegah serangan session fixation setelah login.
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRouteName());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah berhasil keluar dari SIGAP Kampus.');
    }

    /** Cocokkan identifier ke email (case-insensitive) atau nomor identitas dengan binding parameter. */
    private function findUserByIdentifier(string $identifier): ?User
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower($identifier)])
            ->orWhere('identity_number', $identifier)
            ->first();
    }
}
