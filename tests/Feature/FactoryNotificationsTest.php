<?php

namespace Tests\Feature;

use App\Events\SupplyRequestReviewed;
use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\SupplyRequest;
use App\Models\TransportTeam;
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
        foreach (
            ['factory_account', 'factory_manager', 'warehouse', 'transport_leader']
            as $roleName
        ) {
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
                ->assertSee('New supply request')
                ->assertSee('aria-label="Notifications"', false);
        }
    }

    public function test_trip_assignment_notifies_active_warehouse_member(): void
    {
        $factoryAccountRole = Role::create([
            'name' => 'factory_account',
            'guard_name' => 'web',
        ]);
        $warehouseRole = Role::create([
            'name' => 'warehouse',
            'guard_name' => 'web',
        ]);
        $factoryAccount = User::factory()->create([
            'role_id' => $factoryAccountRole->id,
        ]);
        $warehouse = User::factory()->create([
            'role_id' => $warehouseRole->id,
        ]);
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Warehouse Notification Factory',
            'is_active' => true,
        ]);
        FactoryMembership::create([
            'factory_id' => $factory->id,
            'user_id' => $warehouse->id,
            'status' => FactoryMembership::STATUS_ACTIVE,
        ]);

        $trip = new \App\Models\TripAssignment([
            'trip_number' => 101,
            'trip_code' => 'TRIP-WAREHOUSE-101',
        ]);
        $trip->setAttribute('id', 101);
        $supplyRequest = new SupplyRequest([
            'request_number' => 'CAN-WAREHOUSE-101',
        ]);
        $supplyRequest->setAttribute('id', 202);
        $supplyRequest->setRelation('factory', $factory);
        $supplyRequest->setRelation('farmer', User::factory()->create());
        $trip->setRelation('supplyRequest', $supplyRequest);
        $trip->setRelation('transportTeam', new TransportTeam(['name' => 'Warehouse Team']));

        event(new \App\Events\TripAssigned($trip));

        $notification = $warehouse->notifications()
            ->where('type', FactoryActivityNotification::class)
            ->firstOrFail();

        $this->assertSame('Trip assigned', $notification->data['title']);
        $this->assertSame(
            route('role.trip-assignments.show', [
                'roleSlug' => AdminDashboardAccess::slugFor($warehouseRole),
                'id' => 101,
            ]),
            $notification->data['url']
        );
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

    public function test_accepted_supply_request_notifies_its_assigned_transport_leader(): void
    {
        $leaderRole = Role::create(['name' => 'transport_leader', 'guard_name' => 'web']);
        $leader = User::factory()->create(['role_id' => $leaderRole->id]);
        $farmerRole = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $farmer = User::factory()->create(['role_id' => $farmerRole->id]);
        $membership = new FactoryMembership(['status' => FactoryMembership::STATUS_ACTIVE]);
        $membership->setRelation('user', $leader);
        $team = new TransportTeam(['name' => 'North Team']);
        $team->setRelation('leaderMembership', $membership);

        $supplyRequest = new SupplyRequest([
            'request_number' => 'CAN-TEST-123',
            'accepted_quantity' => 12.5,
        ]);
        $supplyRequest->setAttribute('id', 123);
        $supplyRequest->setRelation('farmer', $farmer);
        $supplyRequest->setRelation('factory', new Factory(['name' => 'Test Factory']));
        $supplyRequest->setRelation('statusItem', new MasterDataItem(['key' => 'accepted']));
        $supplyRequest->setRelation('transportTeam', $team);

        event(new SupplyRequestReviewed($supplyRequest));

        $notification = $leader->notifications()
            ->where('type', FactoryActivityNotification::class)
            ->firstOrFail();

        $this->assertSame('Supply request assigned', $notification->data['title']);
        $this->assertSame(
            'Test Factory approved request CAN-TEST-123 for 12.50 tons and assigned it to your team (North Team).',
            $notification->data['message']
        );
        $this->assertSame(
            route('role.assigned-supply-requests.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($leaderRole),
            ]),
            $notification->data['url']
        );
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
