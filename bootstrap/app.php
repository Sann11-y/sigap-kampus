<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\PreventPageCaching;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias singkat dipakai di routes/web.php agar deklarasi grup tetap ringkas.
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
            'no-cache' => PreventPageCaching::class,
        ]);

        $middleware->redirectGuestsTo(fn (): string => route('login'));

        // Arahkan user yang sudah login ke dashboard perannya, bukan /home bawaan Laravel.
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            if ($user instanceof User) {
                return route($user->dashboardRouteName());
            }

            return route('home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Cegah field sensitif tersimpan plaintext di sesi file saat validasi gagal.
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'phone_number',
            'secret_proof_description',
        ]);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Ubah error 419 (CSRF basi multi-tab) di login/logout jadi redirect ramah, sisanya pakai handler default.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            if ($request->is('login')) {
                $user = $request->user();

                if ($user instanceof User) {
                    return redirect()
                        ->route($user->dashboardRouteName())
                        ->with('error', 'Anda masih masuk pada akun lain. Klik Keluar terlebih dahulu sebelum masuk menggunakan akun berbeda.');
                }

                return redirect()
                    ->route('login')
                    ->withInput($request->only('login', 'remember'))
                    ->with('error', 'Sesi halaman masuk telah kedaluwarsa atau diperbarui di tab lain. Silakan coba masuk kembali.');
            }

            if ($request->is('logout')) {
                if ($request->user() === null) {
                    return redirect()
                        ->route('login')
                        ->with('status', 'Sesi Anda telah berakhir.');
                }

                return back()->with('error', 'Token sesi telah kedaluwarsa. Silakan klik Keluar kembali.');
            }

            return null;
        });
    })->create();
