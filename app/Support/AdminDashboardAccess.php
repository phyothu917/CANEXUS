<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class AdminDashboardAccess
{
    /**
     * Get the user's assigned web role.
     *
     * @return EloquentCollection<int, Role>
     */
    public static function assignedRoles(User $user): EloquentCollection
    {
        $role = $user->role;

        if (! $role || $role->guard_name !== 'web') {
            return new EloquentCollection;
        }

        return new EloquentCollection([$role]);
    }

    /**
     * Check whether the user has at least one web-guard permission.
     */
    public static function allows(User $user): bool
    {
        return $user->getAllPermissions()
            ->contains(
                fn ($permission): bool => $permission->guard_name === 'web'
            );
    }

    /**
     * Check whether the user has system administration permission.
     */
    public static function isSuperAdmin(User $user): bool
    {
        return $user->role?->guard_name === 'web'
            && strtolower($user->role->name) === 'super-admin';
    }

    /**
     * Get the permission required to open a role dashboard.
     */
    public static function dashboardPermissionForRole(?Role $role): string
    {
        return match (strtolower((string) $role?->name)) {
            'super-admin' => 'view system dashboard',
            'user' => 'access user dashboard',
            'factory_account' => 'access factory account dashboard',
            'factory_manager' => 'access factory manager dashboard',
            'warehouse' => 'access warehouse dashboard',
            'transport_leader' => 'access transport leader dashboard',
            default => 'access-admin-dashboard',
        };
    }

    /**
     * Get the user's single assigned web role.
     */
    public static function activeRole(User $user, ?int $preferredRoleId = null): ?Role
    {
        $role = $user->role;

        if (! $role || $role->guard_name !== 'web') {
            session()->forget('active_role_id');

            return null;
        }

        session(['active_role_id' => $role->getKey()]);

        return $role;
    }

    /**
     * Get the user's dashboard URL.
     */
    public static function dashboardUrlFor(User $user): string
    {
        $role = self::activeRole($user);

        return $role
            ? route('role.dashboard', [
                'roleSlug' => self::slugFor($role),
            ])
            : route('home');
    }

    /**
     * Get the user's profile URL.
     */
    public static function profileUrlFor(User $user): string
    {
        $role = self::activeRole($user);

        return $role
            ? route('role.profile', [
                'roleSlug' => self::slugFor($role),
            ])
            : route('profile.edit');
    }

    /**
     * Generate a URL slug for one role.
     */
    public static function slugFor(Role $role): string
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);

        return self::slugsForRoles($roles, $roles)[$role->getKey()]
            ?? (Str::slug($role->name) ?: 'role');
    }

    /**
     * Generate unique URL slugs for roles.
     *
     * @param  Collection<int, Role>  $roles
     * @return array<int, string>
     */
    public static function slugsForRoles(
        Collection $roles,
        ?Collection $allRoles = null
    ): array {
        $allRoles ??= Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);

        $counts = $allRoles->countBy(
            fn (Role $candidate): string => Str::slug($candidate->name) ?: 'role'
        );

        return $roles->mapWithKeys(function (Role $role) use ($counts): array {
            $base = Str::slug($role->name) ?: 'role';

            return [
                $role->getKey() => $counts->get($base, 0) > 1
                    ? "{$base}--{$role->getKey()}"
                    : $base,
            ];
        })->all();
    }

    /**
     * Resolve a role using its URL slug.
     */
    public static function resolveSlug(string $slug): array
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);

        $slugs = self::slugsForRoles($roles, $roles);

        $role = $roles->first(
            fn (Role $candidate): bool => ($slugs[$candidate->getKey()] ?? null) === $slug
        );

        return [
            'role' => $role,
            'allRoles' => $roles,
        ];
    }
}
