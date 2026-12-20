<?php

namespace App\Policies;

use App\Models\User;

/** Manajemen akun khusus Superadmin dengan pengaman anti self-lockout. */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSuperadmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isSuperadmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isSuperadmin();
    }

    public function resetPassword(User $actor, User $target): bool
    {
        return $actor->isSuperadmin();
    }

    /** Cegah Superadmin menurunkan peran atau menonaktifkan akunnya sendiri. */
    public function changePrivilegeOrStatus(User $actor, User $target): bool
    {
        return $actor->isSuperadmin() && $actor->id !== $target->id;
    }

    public function delete(User $actor, User $target): bool
    {
        // Zero-DELETE: penonaktifan akun wajib melalui is_active = false.
        return false;
    }
}
