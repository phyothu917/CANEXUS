<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FarmerNotificationController extends Controller
{
    public function inbox(Request $request): View
    {
        $farmer = $this->farmer($request);

        return view('farmer.notifications.index', [
            'notifications' => $farmer->notifications()->latest()->paginate(20),
            'unreadCount' => $farmer->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $farmer = $this->farmer($request);
        $farmer->notifications()->findOrFail($notification)->markAsRead();

        return redirect()->route('farmer.notifications.index')
            ->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $farmer = $this->farmer($request);
        $farmer->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('farmer.notifications.index')
            ->with('success', 'All notifications marked as read.');
    }

    private function farmer(Request $request): User
    {
        $farmer = $request->user();
        abort_unless(
            $farmer instanceof User && strtolower($farmer->role?->name ?? '') === 'user',
            403
        );

        return $farmer;
    }
}
