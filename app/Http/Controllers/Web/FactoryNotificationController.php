<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\FactoryActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FactoryNotificationController extends Controller
{
    public function inbox(Request $request): View
    {
        $recipient = $this->recipient($request);
        $notifications = $recipient->notifications()
            ->where('type', FactoryActivityNotification::class)
            ->latest()
            ->paginate(20);

        return view('factory.notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $recipient->unreadNotifications()
                ->where('type', FactoryActivityNotification::class)
                ->count(),
        ]);
    }

    public function markRead(
        Request $request,
        string $roleSlug,
        string $notification
    ): RedirectResponse
    {
        $recipient = $this->recipient($request);
        $recipient->notifications()
            ->where('type', FactoryActivityNotification::class)
            ->findOrFail($notification)
            ->markAsRead();

        return redirect()->route('role.notifications.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $recipient = $this->recipient($request);
        $recipient->unreadNotifications()
            ->where('type', FactoryActivityNotification::class)
            ->update(['read_at' => now()]);

        return redirect()->route('role.notifications.index')
            ->with('success', 'All notifications marked as read.');
    }

    private function recipient(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $roleName = strtolower(
            $request->attributes->get('activeRole')?->name ?? $user->role?->name ?? ''
        );

        abort_unless(
            in_array($roleName, [
                'factory_account',
                'factory_manager',
                'warehouse',
                'transport_leader',
            ], true),
            403
        );

        return $user;
    }
}
