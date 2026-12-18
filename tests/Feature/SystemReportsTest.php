<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_view_platform_reports(): void
    {
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'view reports analytics',
            'guard_name' => 'web',
        ]));
        $admin = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($admin)
            ->get(route('role.system-reports.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]))
            ->assertOk()
            ->assertSee('Reports & Analytics')
            ->assertSee('Recent platform activity');
    }

    public function test_other_roles_cannot_view_system_wide_reports_even_with_permission(): void
    {
        $role = Role::create(['name' => 'factory_account', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'view reports analytics',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('role.system-reports.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]))
            ->assertForbidden();
    }
}
