<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_and_filter_activity_logs(): void
    {
        $role = $this->superAdminRole();
        $admin = User::factory()->create(['role_id' => $role->id]);
        ActivityLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'role.users.deactivate',
            'description' => 'PATCH role.users.deactivate',
            'properties' => ['status_code' => 302],
            'ip_address' => '192.0.2.10',
        ]);
        ActivityLog::query()->create([
            'action' => 'role.users.activate',
            'description' => 'POST role.users.activate',
        ]);

        $this->actingAs($admin)
            ->get(route('role.activity-logs.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
                'search' => $admin->name,
                'action' => 'role.users.deactivate',
            ]))
            ->assertOk()
            ->assertSee('Activity Log')
            ->assertSee('PATCH role.users.deactivate')
            ->assertSee($admin->name)
            ->assertDontSee('POST role.users.activate');
    }

    public function test_activity_log_is_only_available_to_super_admin_role(): void
    {
        $role = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'view activity logs',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('role.activity-logs.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]))
            ->assertForbidden();
    }

    public function test_successful_role_dashboard_mutations_are_logged_without_form_data(): void
    {
        $role = $this->superAdminRole();
        $admin = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($admin)
            ->patch(route('role.profile.update', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]), [
                'name' => 'Updated Administrator',
                'email' => $admin->email,
                'phone' => '+959123456789',
            ])
            ->assertRedirect();

        $activity = ActivityLog::query()
            ->where('action', 'role.profile.update')
            ->firstOrFail();

        $this->assertSame($admin->id, $activity->user_id);
        $this->assertSame('PATCH role.profile.update', $activity->description);
        $this->assertSame(302, $activity->properties['status_code']);
        $this->assertArrayNotHasKey('phone', $activity->properties);
    }

    private function superAdminRole(): Role
    {
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'view activity logs',
            'guard_name' => 'web',
        ]));

        return $role;
    }
}
