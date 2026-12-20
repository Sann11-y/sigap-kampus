<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/** Master kategori hanya dikelola Admin Sarpras tanpa hapus fisik (soft deactivation). */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isAdmin();
    }

    public function toggleActive(User $user, Category $category): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Category $category): bool
    {
        // Zero-DELETE: gunakan toggleActive() agar riwayat tiket tetap utuh.
        return false;
    }
}
