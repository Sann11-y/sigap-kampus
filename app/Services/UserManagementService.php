<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class UserManagementService
{
    /**
     * Allowed application roles.
     *
     * @var array<int, string>
     */
    public const FILTERABLE_ROLES = [
        User::ROLE_PELAPOR,
        User::ROLE_PETUGAS,
        User::ROLE_ADMIN,
        User::ROLE_SUPERADMIN,
    ];

    /**
     * Build user account summary metrics in a single aggregate query.
     *
     * @return array{
     *     total: int,
     *     active: int,
     *     inactive: int,
     *     pelapor: int,
     *     petugas: int,
     *     admin: int,
     *     superadmin: int
     * }
     */
    public function getUserMetrics(): array
    {
        $summary = User::query()
            ->selectRaw(<<<'SQL'
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS inactive,
                COALESCE(SUM(CASE WHEN role = 'pelapor' THEN 1 ELSE 0 END), 0) AS pelapor,
                COALESCE(SUM(CASE WHEN role = 'petugas' THEN 1 ELSE 0 END), 0) AS petugas,
                COALESCE(SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END), 0) AS admin,
                COALESCE(SUM(CASE WHEN role = 'superadmin' THEN 1 ELSE 0 END), 0) AS superadmin
            SQL)
            ->first();

        return [
            'total' => (int) ($summary->total ?? 0),
            'active' => (int) ($summary->active ?? 0),
            'inactive' => (int) ($summary->inactive ?? 0),
            'pelapor' => (int) ($summary->pelapor ?? 0),
            'petugas' => (int) ($summary->petugas ?? 0),
            'admin' => (int) ($summary->admin ?? 0),
            'superadmin' => (int) ($summary->superadmin ?? 0),
        ];
    }

    /**
     * Paginate user accounts with safe parameterized role, status, and search filters.
     *
     * @param  array{role?: string, status?: string, q?: string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateUsers(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query();

        $role = (string) ($filters['role'] ?? '');
        if (in_array($role, self::FILTERABLE_ROLES, true)) {
            $query->withRole($role);
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $likePattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery
                    ->where('name', 'like', $likePattern)
                    ->orWhere('email', 'like', $likePattern)
                    ->orWhere('identity_number', 'like', $likePattern);
            });
        }

        return $query
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new user account. Password is automatically hashed with Bcrypt ($2y$)
     * and phone_number is pre-storage encrypted with AES-256-CBC via Eloquent model casts.
     *
     * @param  array{
     *     identity_number: string,
     *     name: string,
     *     email: string,
     *     password: string,
     *     role: string,
     *     reporter_type?: string|null,
     *     phone_number?: string|null,
     *     is_active?: bool
     * }  $data
     */
    public function createUser(array $data): User
    {
        $role = $data['role'];
        $reporterType = $role === User::ROLE_PELAPOR ? ($data['reporter_type'] ?? null) : null;
        $phone = isset($data['phone_number']) && trim((string) $data['phone_number']) !== ''
            ? trim((string) $data['phone_number'])
            : null;

        return User::query()->create([
            'identity_number' => trim($data['identity_number']),
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => $data['password'],
            'role' => $role,
            'reporter_type' => $reporterType,
            'phone_number' => $phone,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * Update user profile, role, or activation status. Changing role or is_active triggers
     * MySQL trg_users_after_update with USER() while excluding password and phone_number.
     *
     * @param  array{
     *     identity_number: string,
     *     name: string,
     *     email: string,
     *     role: string,
     *     reporter_type?: string|null,
     *     phone_number?: string|null,
     *     is_active?: bool
     * }  $data
     */
    public function updateUser(User $target, array $data): User
    {
        $role = $data['role'];
        $reporterType = $role === User::ROLE_PELAPOR ? ($data['reporter_type'] ?? null) : null;

        $attributes = [
            'identity_number' => trim($data['identity_number']),
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $role,
            'reporter_type' => $reporterType,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $target->is_active,
        ];

        if (isset($data['phone_number']) && trim((string) $data['phone_number']) !== '') {
            $attributes['phone_number'] = trim((string) $data['phone_number']);
        }

        $target->update($attributes);

        return $target->refresh();
    }

    /**
     * Reset a user's password securely (Bcrypt $2y$) and rotate remember_token.
     */
    public function resetPassword(User $target, string $newPassword): User
    {
        $target->forceFill([
            'password' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();

        return $target->refresh();
    }

    /**
     * Toggle soft deactivation state (is_active = 0/1) on a user account without using DELETE.
     */
    public function toggleActive(User $target): User
    {
        $target->update([
            'is_active' => ! $target->is_active,
        ]);

        return $target->refresh();
    }
}
