<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LocalRbacSeeder extends Seeder
{
    public const PASSWORD = 'LocalOnly!2026';

    /**
     * Bootstrap permissions only. New module permissions are created from
     * the Permissions CRUD and must not be added to dashboard access code.
     */
    private const STARTER_PERMISSIONS = [
        'manage users',
        'manage roles',
        'manage permissions',
        'manage master data',
        'manage system permissions',
        'view system dashboard',
        'manage factory applications',
        'manage factory directory',
        'manage sugar market price',
        'manage announcements',
        'manage knowledge sharing',
        'view reports analytics',
        'manage platform settings',
        'view activity logs',
        'manage notifications',
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $permissions = [];

        foreach (self::STARTER_PERMISSIONS as $name) {
            $permissions[$name] = Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $roleDefinitions = [
            // System administration roles
            'super-admin' => self::STARTER_PERMISSIONS,
            'user-administrator' => ['manage users'],
            'role-administrator' => ['manage roles'],
            'permission-administrator' => ['manage permissions'],

            // Canexus application roles
            'user' => [],
            'factory_account' => [],
            'factory_manager' => [],
            'warehouse' => [],
            'transport_leader' => [],
            'driver' => [],
        ];
        $roles = [];
        $createdRoles = [];

        foreach ($roleDefinitions as $name => $permissionNames) {
            $role = Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);

            $createdRoles[$name] = $role->wasRecentlyCreated;

            if ($createdRoles[$name] || $name === 'super-admin') {
                foreach ($permissionNames as $permissionName) {
                    $role->givePermissionTo($permissions[$permissionName]);
                }
            }

            $roles[$name] = $role;
        }

        // Keep the project's existing sample accounts and assignment rules.
        $accounts = [
            // System administration accounts
            ['admin.rbac1331@gmail.com', 'Local', 'Administrator', 'super-admin'],
            ['users.rbac1331@gmail.com', 'User', 'Administrator', 'user-administrator'],
            ['roles.rbac1331@gmail.com', 'Role', 'Administrator', 'role-administrator'],
            ['permissions.rbac1331@gmail.com', 'Permission', 'Administrator', 'permission-administrator'],

            // Canexus application accounts
            ['user.rbac1331@gmail.com', 'Sample', 'User', 'user'],
            ['factory.rbac1331@gmail.com', 'Sample', 'Factory', 'factory_account'],
            ['manager.rbac1331@gmail.com', 'Factory', 'Manager', 'factory_manager'],
            ['warehouse.rbac1331@gmail.com', 'Warehouse', 'Staff', 'warehouse'],
            ['transport.rbac1331@gmail.com', 'Transport', 'Leader', 'transport_leader'],
            ['driver.rbac1331@gmail.com', 'Sample', 'Driver', 'driver'],
        ];

        foreach ($accounts as [$email, $firstName, $lastName, $roleName]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => Hash::make(self::PASSWORD),
                    'email_verified_at' => now(),
                ]
            );

            if ($roleName !== null && $user->role_id === null) {
                $user->role()->associate($roles[$roleName]);
                $user->save();
            }
        }
    }
}
