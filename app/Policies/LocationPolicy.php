<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\User;

/** Master lokasi hanya dikelola Admin Sarpras tanpa hapus fisik (soft deactivation). */
class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Location $location): bool
    {
        return $user->isAdmin();
    }

    public function toggleActive(User $user, Location $location): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Location $location): bool
    {
        // Zero-DELETE: gunakan toggleActive() agar referensi lokasi pada laporan lama tetap valid.
        return false;
    }
}
