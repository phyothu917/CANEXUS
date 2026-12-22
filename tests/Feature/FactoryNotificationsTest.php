<?php

namespace Tests\Feature;

use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\Role;
use App\Models\User;
use App\Notifications\FactoryActivityNotification;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_roles_can_view_their_notifications(): void
    {
        foreach (['factory_account', 'factory_manager', 'transport_leader'] as $roleName) {
            $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create(['role_id' => $role->id]);
            $user->notify(new FactoryActivityNotification(
                'supply_request',
                'New supply request',
                'A Farmer submitted a supply request.',
                route('role.notifications.index', [
                    'roleSlug' => AdminDashboardAccess::slugFor($role),
                ])
            ));

            $this->actingAs($user)
                ->get(route('role.notifications.index', [
                    'roleSlug' => AdminDashboardAccess::slugFor($role),
                ]))
                ->assertOk()
                ->assertSee('Notifications')
                ->assertSee('New supply request');
        }
    }

    public function test_factory_staff_join_request_notifies_factory_account_and_manager_once(): void
    {
        $factoryAccountRole = Role::create([
            'name' => 'factory_account',
            'guard_name' => 'web',
        ]);
        $managerRole = Role::create([
            'name' => 'factory_manager',
            'guard_name' => 'web',
        ]);
        $staffRole = Role::create(['name' => 'warehouse', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create([
            'role_id' => $factoryAccountRole->id,
        ]);
        $manager = User::factory()->create(['role_id' => $managerRole->id]);
        $applicant = User::factory()->create(['role_id' => $staffRole->id]);
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Notification Test Factory',
            'is_active' => true,
        ]);
        FactoryMembership::create([
            'factory_id' => $factory->id,
            'user_id' => $manager->id,
            'status' => FactoryMembership::STATUS_ACTIVE,
        ]);

        FactoryJoinRequest::create([
            'factory_id' => $factory->id,
            'user_id' => $applicant->id,
            'requested_role_id' => $staffRole->id,
            'status' => FactoryJoinRequest::STATUS_PENDING,
        ]);

        $this->assertSame(
            1,
            $factoryAccount->notifications()
                ->where('type', FactoryActivityNotification::class)
                ->count()
        );
        $this->assertSame(
            1,
            $manager->notifications()
                ->where('type', FactoryActivityNotification::class)
                ->count()
        );
        $this->assertSame(0, $applicant->notifications()->count());
    }

    public function test_factory_user_cannot_mark_another_users_notification_as_read(): void
    {
        $role = Role::create(['name' => 'factory_account', 'guard_name' => 'web']);
        $owner = User::factory()->create(['role_id' => $role->id]);
        $otherUser = User::factory()->create(['role_id' => $role->id]);
        $owner->notify(new FactoryActivityNotification(
            'payment',
            'Payment recorded',
            'A payment was recorded.',
            route('role.notifications.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ])
        ));
        $notification = $owner->notifications()->firstOrFail();
        $roleSlug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($otherUser)
            ->patch(route('role.notifications.read', [
                'roleSlug' => $roleSlug,
                'notification' => $notification->id,
            ]))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_factory_user_can_mark_an_own_notification_as_read(): void
    {
        $role = Role::create(['name' => 'factory_account', 'guard_name' => 'web']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->notify(new FactoryActivityNotification(
            'payment',
            'Payment recorded',
            'A payment was recorded.',
            route('role.notifications.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ])
        ));
        $notification = $user->notifications()->firstOrFail();
        $roleSlug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($user)
            ->get(route('role.notifications.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee(route('role.notifications.read', [
                'roleSlug' => $roleSlug,
                'notification' => $notification->id,
            ]));

        $this->patch(route('role.notifications.read', [
            'roleSlug' => $roleSlug,
            'notification' => $notification->id,
        ]))
            ->assertRedirect(route('role.notifications.index', ['roleSlug' => $roleSlug]));

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
