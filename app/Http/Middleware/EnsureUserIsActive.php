<?php

namespace App\Http\Middleware;

use App\Services\SecurityAuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Paksa logout jika akun dinonaktifkan Superadmin di tengah sesi aktif. */
class EnsureUserIsActive
{
    public function __construct(private readonly SecurityAuditService $auditService) {}

    /**
     * Cek status is_active user di setiap request terautentikasi.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'session_user_inactive',
                'users',
                $user->id,
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'login' => 'Akun Anda sedang dinonaktifkan. Hubungi Superadmin untuk informasi lebih lanjut.',
                ]);
        }

        return $next($request);
    }
}
