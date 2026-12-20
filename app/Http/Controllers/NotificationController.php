<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Kotak masuk notifikasi pribadi dengan proteksi Anti-IDOR lewat NotificationPolicy. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->string('status')->toString();

        if (! in_array($statusFilter, ['unread', 'read'], true)) {
            $statusFilter = 'all';
        }

        $query = Notification::query()
            ->forUser($user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($statusFilter === 'unread') {
            $query->where('is_read', false);
        } elseif ($statusFilter === 'read') {
            $query->where('is_read', true);
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = Notification::query()->forUser($user->id)->unread()->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'statusFilter' => $statusFilter,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markAsRead(
        Request $request,
        Notification $notification,
        SecurityAuditService $auditService,
    ): RedirectResponse {
        $user = $request->user();

        // Tolak dan catat ke audit log jika user memanipulasi ID notifikasi milik orang lain.
        if (Gate::forUser($user)->denies('markAsRead', $notification)) {
            $auditService->recordAccessDenied(
                $request,
                $user,
                'idor_notification_forbidden',
                'notifications',
                $notification->id,
            );

            abort(403, 'Anda tidak memiliki izin mengakses notifikasi ini.');
        }

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        Notification::query()
            ->forUser($request->user()->id)
            ->unread()
            ->update(['is_read' => true]);

        return redirect()
            ->route('notifications.index')
            ->with('status', 'Seluruh notifikasi telah ditandai sudah dibaca.');
    }
}
