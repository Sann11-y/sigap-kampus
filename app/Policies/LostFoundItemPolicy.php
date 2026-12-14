<?php

namespace App\Policies;

use App\Models\LostFoundItem;
use App\Models\User;

class LostFoundItemPolicy
{
    public function create(User $user): bool
    {
        return $user->isPelapor() || $user->isAdmin();
    }

    public function update(User $user, LostFoundItem $lostFoundItem): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPelapor()
            && $lostFoundItem->reporter_id === $user->id
            && $lostFoundItem->isEditableByReporter();
    }

    public function delete(User $user, LostFoundItem $lostFoundItem): bool
    {
        return false;
    }
}
