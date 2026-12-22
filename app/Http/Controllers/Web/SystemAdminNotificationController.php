<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\SystemAdminActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemAdminNotificationController extends Controller
{
    public function inbox(Request $request): View
    {
        $admin = $this->admin($request);

        return view('system-admin.notifications.index', [
            'notifications' => $admin->notifications()
                ->where('type', SystemAdminActivityNotification::class)
                ->latest()
                ->paginate(20),
            'unreadCount' => $admin->unreadNotifications()
                ->where('type', SystemAdminActivityNotification::class)
                ->count(),
        ]);
    }

    public function markRead(
        Request $request,
        string $roleSlug,
        string $notification
    ): RedirectResponse
    {
        $admin = $this->admin($request);
        $admin->notifications()
            ->where('type', SystemAdminActivityNotification::class)
            ->findOrFail($notification)
            ->markAsRead();

        return redirect()->route('role.system-notifications.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $admin = $this->admin($request);
        $admin->unreadNotifications()
            ->where('type', SystemAdminActivityNotification::class)
            ->update(['read_at' => now()]);

        return redirect()->route('role.system-notifications.index')
            ->with('success', 'All notifications marked as read.');
    }

    private function admin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $activeRole = $request->attributes->get('activeRole');
        abort_unless(
            strtolower($activeRole?->name ?? $user->role?->name ?? '') === 'super-admin'
                && $user->can('manage notifications'),
            403
        );

        return $user;
    }
}
