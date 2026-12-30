<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driverRoleId = DB::table('roles')
            ->where('name', 'driver')
            ->where('guard_name', 'web')
            ->value('id');

        if (! $driverRoleId) {
            return;
        }

        $userRoleId = DB::table('roles')
            ->where('name', 'user')
            ->where('guard_name', 'web')
            ->value('id');

        if (! $userRoleId) {
            $userRoleId = DB::table('roles')->insertGetId([
                'name' => 'user',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('users')
            ->where('role_id', $driverRoleId)
            ->update(['role_id' => $userRoleId]);

        if (Schema::hasTable('factory_join_requests')) {
            DB::table('factory_join_requests')
                ->where('requested_role_id', $driverRoleId)
                ->update(['requested_role_id' => $userRoleId]);
        }

        if (Schema::hasTable('model_has_roles')) {
            DB::table('model_has_roles')
                ->where('role_id', $driverRoleId)
                ->delete();
        }

        if (Schema::hasTable('role_has_permissions')) {
            DB::table('role_has_permissions')
                ->where('role_id', $driverRoleId)
                ->delete();
        }

        DB::table('roles')
            ->where('id', $driverRoleId)
            ->delete();
    }

    public function down(): void
    {
        DB::table('roles')->insertOrIgnore([
            'name' => 'driver',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
