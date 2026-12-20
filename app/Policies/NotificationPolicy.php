<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

/** Anti-IDOR notifikasi: pengguna hanya boleh membaca dan menandai miliknya sendiri. */
class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }

    public function markAsRead(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }
}
