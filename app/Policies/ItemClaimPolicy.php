<?php

namespace App\Policies;

use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use App\Models\User;

class ItemClaimPolicy
{
    public function create(User $user, LostFoundItem $item): bool
    {
        return $user->isPelapor()
            && $item->isClaimable()
            && $item->reporter_id !== $user->id;
    }

    public function viewOwn(User $user, ItemClaim $itemClaim): bool
    {
        return $user->isPelapor() && $itemClaim->claimant_id === $user->id;
    }

    /**
     * Strictly Admin Sarpras only — Superadmin is forbidden from viewing decrypted secret proof.
     */
    public function viewAsAdmin(User $user, ItemClaim $itemClaim): bool
    {
        return $user->isAdmin();
    }

    /**
     * Strictly Admin Sarpras only while claim is pending verification.
     */
    public function verify(User $user, ItemClaim $itemClaim): bool
    {
        return $user->isAdmin() && $itemClaim->isPending();
    }

    public function delete(User $user, ItemClaim $itemClaim): bool
    {
        return false;
    }
}
