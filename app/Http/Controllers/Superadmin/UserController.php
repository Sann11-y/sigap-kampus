<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\ResetUserPasswordRequest;
use App\Http\Requests\Superadmin\StoreUserRequest;
use App\Http\Requests\Superadmin\ToggleUserStatusRequest;
use App\Http\Requests\Superadmin\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Manajemen akun terpusat Superadmin (pengganti /register) dengan soft deactivation. */
class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService,
    ) {}

    public function index(Request $request): View
    {
        $roleFilter = $request->string('role')->toString();
        if (! in_array($roleFilter, UserManagementService::FILTERABLE_ROLES, true)) {
            $roleFilter = '';
        }

        $statusFilter = $request->string('status')->toString();
        if (! in_array($statusFilter, ['active', 'inactive'], true)) {
            $statusFilter = '';
        }

        $search = trim($request->string('q')->toString());

        return view('superadmin.users.index', [
            'users' => $this->userService->paginateUsers([
                'role' => $roleFilter,
                'status' => $statusFilter,
                'q' => $search,
            ]),
            'metrics' => $this->userService->getUserMetrics(),
            'filters' => [
                'role' => $roleFilter,
                'status' => $statusFilter,
                'q' => $search,
            ],
            'currentUser' => $request->user(),
        ]);
    }

    public function create(): View
    {
        return view('superadmin.users.create', [
            'managedUser' => new User([
                'role' => User::ROLE_PELAPOR,
                'reporter_type' => User::REPORTER_MAHASISWA,
                'is_active' => true,
            ]),
            'isEditingSelf' => false,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $created = $this->userService->createUser($validated);

        return redirect()
            ->route('superadmin.users.index')
            ->with('status', "Akun {$created->name} ({$created->roleLabel()}) berhasil dibuat.");
    }

    public function edit(Request $request, User $user): View
    {
        return view('superadmin.users.edit', [
            'managedUser' => $user,
            'isEditingSelf' => $request->user()->id === $user->id,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        // Cegah Superadmin menonaktifkan akunnya sendiri lewat manipulasi form edit.
        $validated['is_active'] = $request->user()->id === $user->id
            ? true
            : $request->boolean('is_active', $user->is_active);

        $updated = $this->userService->updateUser($user, $validated);

        return redirect()
            ->route('superadmin.users.index')
            ->with('status', "Data akun {$updated->name} berhasil diperbarui.");
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $this->userService->resetPassword($user, (string) $request->validated('password'));

        return redirect()
            ->route('superadmin.users.edit', $user)
            ->with('status', "Kata sandi untuk akun {$user->name} berhasil direset (Bcrypt).");
    }

    public function toggleActive(ToggleUserStatusRequest $request, User $user): RedirectResponse
    {
        $updated = $this->userService->toggleActive($user);
        $stateText = $updated->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (soft deactivation)';

        return redirect()
            ->route('superadmin.users.index')
            ->with('status', "Akun {$updated->name} berhasil {$stateText}.");
    }
}
