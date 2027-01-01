<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class CanexusRolePermissionSeeder extends Seeder
{
    private const CANEXUS_PERMISSIONS = [
        'access user dashboard',
        'access factory account dashboard',
        'access factory manager dashboard',
        'access warehouse dashboard',
        'access transport leader dashboard',
        'manage factory applications',
        'manage factory memberships',
        'manage supply requests',
        'manage procurement',
        'manage cane prices',
        'manage procurement areas',
        'manage transport teams',
        'manage transport team areas',
        'manage transport team members',
        'manage vehicles',
        'manage trip assignments',
        'manage delivery records',
        'manage factory cost settings',
        'view factory reports',
        'manage payments',
        'manage farms',
        'manage own supply requests',
        'manage own trips',
        'view own deliveries',
    ];

    private const ROLE_PERMISSIONS = [
        'user' => [
            'access user dashboard',
            'manage farms',
            'manage own supply requests',
            'manage own trips',
            'view own deliveries',
            'manage vehicles',
            'manage factory applications',
            'manage notifications',
        ],
        'factory_account' => [
            'access factory account dashboard',
            'manage factory applications',
            'manage factory memberships',
            'manage supply requests',
            'manage procurement',
            'manage cane prices',
            'manage procurement areas',
            'manage factory cost settings',
            'view factory reports',
            'manage payments',
            'manage notifications',
        ],
        'factory_manager' => [
            'access factory manager dashboard',
            'manage factory memberships',
            'manage supply requests',
            'manage procurement',
            'manage cane prices',
            'manage procurement areas',
            'manage transport teams',
            'manage transport team areas',
            'manage transport team members',
            'manage vehicles',
            'manage trip assignments',
            'manage delivery records',
            'manage factory cost settings',
            'view factory reports',
            'manage payments',
            'manage notifications',
        ],
        'warehouse' => [
            'access warehouse dashboard',
            'manage delivery records',
            'manage notifications',
        ],
        'transport_leader' => [
            'access transport leader dashboard',
            'manage transport teams',
            'manage transport team areas',
            'manage transport team members',
            'manage vehicles',
            'manage trip assignments',
            'manage delivery records',
            'manage notifications',
        ],
    ];

    private const SUPER_ADMIN_PERMISSIONS = [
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

        foreach (self::CANEXUS_PERMISSIONS as $name) {
            Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissionNames) {
            $role = Role::query()->where('guard_name', 'web')
                ->where('name', $roleName)
                ->first();

            if (! $role) {
                continue;
            }

            $role->syncPermissions(
                Permission::query()
                    ->where('guard_name', 'web')
                    ->whereIn('name', $permissionNames)
                    ->get()
            );
        }

        $superAdmin = Role::query()->where('guard_name', 'web')
            ->where('name', 'super-admin')
            ->first();

        if ($superAdmin) {
            $superAdmin->syncPermissions(
                Permission::query()
                    ->where('guard_name', 'web')
                    ->whereIn('name', self::SUPER_ADMIN_PERMISSIONS)
                    ->get()
            );
        }
    }
}
