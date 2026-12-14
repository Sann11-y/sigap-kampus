<?php

namespace App\Policies;

use App\Models\User;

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

    /**
     * Superadmin cannot demote or deactivate their own account.
     */
    public function changePrivilegeOrStatus(User $actor, User $target): bool
    {
        return $actor->isSuperadmin() && $actor->id !== $target->id;
    }

    public function delete(User $actor, User $target): bool
    {
        return false;
    }
}
