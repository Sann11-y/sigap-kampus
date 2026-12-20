<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/** Audit log bersifat read-only & append-only: hanya Superadmin yang boleh membaca. */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        // Penulisan log dilakukan sistem/trigger, bukan aksi CRUD manual pengguna.
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
