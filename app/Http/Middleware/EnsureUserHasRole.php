<?php

namespace App\Http\Middleware;

use App\Services\SecurityAuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Batasi akses grup rute berdasarkan peran; pelanggaran dicatat ke audit_logs lalu 403. */
class EnsureUserHasRole
{
    public function __construct(private readonly SecurityAuditService $auditService) {}

    /**
     * Tolak request jika peran user tidak termasuk daftar $roles yang diizinkan.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->role, $roles, true)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'role_forbidden: required ['.implode(', ', $roles).']',
            );

            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
