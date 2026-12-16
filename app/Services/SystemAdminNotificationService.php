<?php

namespace App\Services;

use App\Models\FactoryJoinRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SystemAdminActivityNotification;
use App\Support\AdminDashboardAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SystemAdminNotificationService
{
    public function accountRegistered(User $user): void
    {
        $user->loadMissing('role');
        $roleName = $user->role?->name;
        $message = sprintf(
            '%s registered%s.',
            $user->name ?: $user->email,
            $roleName ? ' as '.Str::headline($roleName) : ''
        );

        $this->notifyAdmins(
            'account',
            'New account registered',
            $message,
            route('role.users.show', [
                'roleSlug' => 'super-admin',
                'user' => $user->id,
            ])
        );
    }

    public function factoryJoinRequestSubmitted(FactoryJoinRequest $joinRequest): void
    {
        $joinRequest->loadMissing(['factory', 'user', 'requestedRole']);
        $message = sprintf(
            '%s requested to join %s%s.',
            $joinRequest->user?->name ?? 'A staff member',
            $joinRequest->factory?->name ?? 'a factory',
            $joinRequest->requestedRole?->name
                ? ' as '.Str::headline($joinRequest->requestedRole->name)
                : ''
        );

        $this->notifyAdmins(
            'membership',
            'New factory staff join request',
            $message,
            route('role.factory-join-requests.show', [
                'roleSlug' => 'super-admin',
                'id' => $joinRequest->id,
            ])
        );
    }

    private function notifyAdmins(
        string $category,
        string $title,
        string $message,
        string $url
    ): void {
        foreach ($this->admins() as $admin) {
            $admin->notify(new SystemAdminActivityNotification(
                $category,
                $title,
                $message,
                $url
            ));
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function admins(): Collection
    {
        return User::query()
            ->whereHas('role', fn ($query) => $query
                ->where('name', 'super-admin')
                ->where('guard_name', 'web'))
            ->with('role')
            ->get()
            ->filter(fn (User $user): bool => $user->hasDirectPermission('manage notifications')
                || $user->role?->hasPermissionTo('manage notifications', 'web'))
            ->values();
    }
}
