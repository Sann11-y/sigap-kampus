<?php

namespace App\Policies;

use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use App\Models\User;

/** Otorisasi klaim barang: anti self-claim & dekripsi bukti rahasia khusus Admin Sarpras. */
class ItemClaimPolicy
{
    public function create(User $user, LostFoundItem $item): bool
    {
        // Cegah pelapor mengklaim barang temuan yang ia posting sendiri.
        return $user->isPelapor()
            && $item->isClaimable()
            && $item->reporter_id !== $user->id;
    }

    public function viewOwn(User $user, ItemClaim $itemClaim): bool
    {
        return $user->isPelapor() && $itemClaim->claimant_id === $user->id;
    }

    /** Khusus Admin Sarpras — Superadmin dilarang membaca bukti rahasia terdekripsi. */
    public function viewAsAdmin(User $user, ItemClaim $itemClaim): bool
    {
        return $user->isAdmin();
    }

    /** Hanya Admin Sarpras yang boleh memutus klaim selama status masih menunggu verifikasi. */
    public function verify(User $user, ItemClaim $itemClaim): bool
    {
        return $user->isAdmin() && $itemClaim->isPending();
    }

    public function delete(User $user, ItemClaim $itemClaim): bool
    {
        // Zero-DELETE: riwayat klaim disimpan sebagai jejak verifikasi.
        return false;
    }
}
