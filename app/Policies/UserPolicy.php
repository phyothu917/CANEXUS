<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Allow users with the appropriate permission to view the user list.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('manage users');
    }

    /**
     * Keep the existing create ability for compatibility.
     * Admin User Management does not expose account creation.
     */
    public function create(User $actor): bool
    {
        return $actor->can('manage users');
    }

    /**
     * Allow administrators to view users and users to view themselves.
     */
    public function view(User $actor, User $user): bool
    {
        return $actor->can('manage users') || $actor->is($user);
    }

    /**
     * Preserve users' ability to update their own profiles.
     *
     * Admins cannot use this ability to edit another user's information.
     */
    public function update(User $actor, User $user): bool
    {
        return $actor->is($user);
    }

    /**
     * Preserve self-service account deletion.
     *
     * Admin deletion is handled separately by deleteFromUserManagement().
     */
    public function delete(User $actor, User $user): bool
    {
        return $actor->is($user);
    }

    /**
     * Authorize deletion from Admin User Management.
     *
     * Administrators cannot delete their own accounts or accounts
     * with permissions exceeding their own.
     */
    public function deleteFromUserManagement(
        User $actor,
        User $user
    ): bool {
        return $actor->can('manage users')
            && ! $actor->is($user)
            && ! $user->factory()->exists()
            && $this->canManageAccessOf($actor, $user);
    }

    /**
     * Authorize account deactivation.
     */
    public function deactivate(User $actor, User $user): bool
    {
        return $actor->can('manage users')
            && ! $actor->is($user)
            && $user->is_active
            && $this->canManageAccessOf($actor, $user);
    }

    /**
     * Authorize account activation.
     */
    public function activate(User $actor, User $user): bool
    {
        return $actor->can('manage users')
            && ! $actor->is($user)
            && ! $user->is_active
            && $this->canManageAccessOf($actor, $user);
    }

    /**
     * Ensure the target user's permissions do not exceed the actor's.
     */
    private function canManageAccessOf(User $actor, User $user): bool
    {
        return array_diff(
            $user->getAllPermissions()->modelKeys(),
            $actor->getAllPermissions()->modelKeys()
        ) === [];
    }
}
