<?php

namespace Tests\Feature;

use App\Events\UserAccountRegistered;
use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SystemAdminActivityNotification;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemAdminNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_notified_about_account_registration_and_join_requests(): void
    {
        $admin = $this->createSystemAdmin();
        $memberRole = Role::create(['name' => 'warehouse', 'guard_name' => 'web']);
        $factoryAccountRole = Role::create(['name' => 'factory_account', 'guard_name' => 'web']);
        $adminRoleSlug = AdminDashboardAccess::slugFor($admin->role);

        $newUser = User::factory()->create(['role_id' => $memberRole->id]);
        event(new UserAccountRegistered($newUser));

        $factoryAccount = User::factory()->create(['role_id' => $factoryAccountRole->id]);
        $applicant = User::factory()->create(['role_id' => $memberRole->id]);
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'System Admin Notification Factory',
            'is_active' => true,
        ]);
        FactoryJoinRequest::create([
            'factory_id' => $factory->id,
            'user_id' => $applicant->id,
            'requested_role_id' => $memberRole->id,
            'status' => FactoryJoinRequest::STATUS_PENDING,
        ]);

        $notifications = $admin->notifications()
            ->where('type', SystemAdminActivityNotification::class)
            ->latest()
            ->get();

        $this->assertCount(2, $notifications);
        $this->assertSame('New factory staff join request', $notifications[0]->data['title']);
        $this->assertSame('New account registered', $notifications[1]->data['title']);

        $this->actingAs($admin)
            ->get(route('role.system-notifications.index', ['roleSlug' => $adminRoleSlug]))
            ->assertOk()
            ->assertSee('New account registered')
            ->assertSee('New factory staff join request');
    }

    public function test_other_roles_cannot_open_system_admin_notifications(): void
    {
        $role = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('role.system-notifications.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]))
            ->assertForbidden();
    }

    public function test_admin_can_mark_an_own_notification_as_read(): void
    {
        $admin = $this->createSystemAdmin();
        $admin->notify(new SystemAdminActivityNotification(
            'account',
            'New account registered',
            'A new account registered.',
            route('role.system-notifications.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($admin->role),
            ])
        ));
        $notification = $admin->notifications()->firstOrFail();
        $roleSlug = AdminDashboardAccess::slugFor($admin->role);

        $this->actingAs($admin)
            ->get(route('role.system-notifications.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee(route('role.system-notifications.read', [
                'roleSlug' => $roleSlug,
                'notification' => $notification->id,
            ]));

        $this->patch(route('role.system-notifications.read', [
            'roleSlug' => $roleSlug,
            'notification' => $notification->id,
        ]))
            ->assertRedirect(route('role.system-notifications.index', ['roleSlug' => $roleSlug]));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    private function createSystemAdmin(): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage notifications',
            'guard_name' => 'web',
        ]);
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        return User::factory()->create(['role_id' => $role->id]);
    }
}
