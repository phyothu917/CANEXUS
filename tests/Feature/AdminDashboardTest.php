<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Support\AdminDashboardAccess;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_receives_driver_operations_dashboard(): void
    {
        $role = Role::create(['name' => 'driver', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Driver Cane Factory',
            'is_active' => true,
        ]);
        $driver = User::factory()->create(['role_id' => $role->id]);

        FactoryMembership::create([
            'factory_id' => $factory->id,
            'user_id' => $driver->id,
            'status' => FactoryMembership::STATUS_APPROVED,
        ]);

        $this->actingAs($driver)
            ->get(route('role.dashboard', ['roleSlug' => 'driver']))
            ->assertOk()
            ->assertSee('Driver Dashboard')
            ->assertSee('My Assignments')
            ->assertSee('Delivery History')
            ->assertSee('My Vehicle')
            ->assertDontSee('Roles & Permissions')
            ->assertDontSee('Cost Management');
    }

    public function test_capitalized_driver_role_can_see_and_cancel_pending_factory_application(): void
    {
        $role = Role::create(['name' => 'Driver', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Driver Cane Factory',
            'is_active' => true,
        ]);
        $driver = User::factory()->create(['role_id' => $role->id]);
        $application = FactoryJoinRequest::create([
            'factory_id' => $factory->id,
            'user_id' => $driver->id,
            'requested_role_id' => $role->id,
            'status' => FactoryJoinRequest::STATUS_PENDING,
        ]);

        $this->assertTrue($driver->can('create', FactoryJoinRequest::class));

        $this->actingAs($driver)
            ->get(route('role.dashboard', ['roleSlug' => 'driver']))
            ->assertOk()
            ->assertSee('Driver Dashboard')
            ->assertSee('Factory application pending')
            ->assertSee('Cancel application')
            ->assertSee(route('role.factory-join-requests.cancel', [
                'roleSlug' => 'driver',
                'id' => $application->id,
            ]), false);
    }

    public function test_cancelling_driver_application_does_not_redirect_to_forbidden_page(): void
    {
        $role = Role::create(['name' => 'Driver', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Driver Cane Factory',
            'is_active' => true,
        ]);
        $driver = User::factory()->create(['role_id' => $role->id]);
        $application = FactoryJoinRequest::create([
            'factory_id' => $factory->id,
            'user_id' => $driver->id,
            'requested_role_id' => $role->id,
            'status' => FactoryJoinRequest::STATUS_PENDING,
        ]);

        $this->actingAs($driver)
            ->delete(route('role.factory-join-requests.cancel', [
                'roleSlug' => 'driver',
                'id' => $application->id,
            ]))
            ->assertRedirect(route('role.factory-join-requests.index', [
                'roleSlug' => 'driver',
            ]))
            ->assertSessionHas('success');

        $this->get(route('role.factory-join-requests.index', [
            'roleSlug' => 'driver',
        ]))->assertOk();

        $this->assertDatabaseMissing('factory_join_requests', [
            'id' => $application->id,
        ]);
    }

    public function test_factory_account_can_approve_staff_join_request_from_details_page(): void
    {
        $factoryAccountRole = Role::create([
            'name' => 'factory_account',
            'guard_name' => 'web',
        ]);
        $staffRole = Role::create([
            'name' => 'factory_manager',
            'guard_name' => 'web',
        ]);
        $factoryAccount = User::factory()->create([
            'role_id' => $factoryAccountRole->id,
        ]);
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Approval Test Factory',
            'is_active' => true,
        ]);
        $staff = User::factory()->create(['role_id' => $staffRole->id]);
        $application = FactoryJoinRequest::create([
            'factory_id' => $factory->id,
            'user_id' => $staff->id,
            'requested_role_id' => $staffRole->id,
            'status' => FactoryJoinRequest::STATUS_PENDING,
        ]);

        $this->actingAs($factoryAccount)
            ->get(route('role.factory-join-requests.show', [
                'roleSlug' => 'factory-account',
                'id' => $application->id,
            ]))
            ->assertOk()
            ->assertSee(route('role.factory-join-requests.review', [
                'roleSlug' => 'factory-account',
                'factory' => $factory->id,
                'id' => $application->id,
            ]), false);

        $this->put(route('role.factory-join-requests.review', [
            'roleSlug' => 'factory-account',
            'factory' => $factory->id,
            'id' => $application->id,
        ]), [
            'status' => FactoryJoinRequest::STATUS_APPROVED,
        ])->assertRedirect(route('role.dashboard', [
            'roleSlug' => 'factory-account',
        ]));

        $this->assertDatabaseHas('factory_join_requests', [
            'id' => $application->id,
            'status' => FactoryJoinRequest::STATUS_APPROVED,
        ]);
        $this->assertDatabaseHas('factory_memberships', [
            'factory_id' => $factory->id,
            'user_id' => $staff->id,
            'status' => FactoryMembership::STATUS_ACTIVE,
        ]);
    }

    public function test_driver_without_factory_can_choose_a_factory_and_apply(): void
    {
        $role = Role::create(['name' => 'Driver', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Available Cane Factory',
            'is_active' => true,
        ]);
        $driver = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($driver)
            ->get(route('role.dashboard', ['roleSlug' => 'driver']))
            ->assertOk()
            ->assertSee('Choose a factory')
            ->assertSee('Select a factory')
            ->assertSee('Available Cane Factory')
            ->assertSee('Apply to factory');

        $this->post(route('role.factory-join-requests.store', [
            'roleSlug' => 'driver',
        ]), [
            'factory_id' => $factory->id,
        ])->assertRedirect(route('role.factory-join-requests.index', [
            'roleSlug' => 'driver',
        ]));

        $this->assertDatabaseHas('factory_join_requests', [
            'factory_id' => $factory->id,
            'user_id' => $driver->id,
            'status' => FactoryJoinRequest::STATUS_PENDING,
        ]);
    }

    public function test_rejected_driver_application_offers_another_factory(): void
    {
        $role = Role::create(['name' => 'Driver', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $rejectedFactory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Rejected Cane Factory',
            'is_active' => true,
        ]);
        $otherFactory = Factory::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Another Cane Factory',
            'is_active' => true,
        ]);
        $driver = User::factory()->create(['role_id' => $role->id]);
        FactoryJoinRequest::create([
            'factory_id' => $rejectedFactory->id,
            'user_id' => $driver->id,
            'requested_role_id' => $role->id,
            'status' => FactoryJoinRequest::STATUS_REJECTED,
        ]);

        $this->actingAs($driver)
            ->get(route('role.dashboard', ['roleSlug' => 'driver']))
            ->assertOk()
            ->assertSee('Select another factory')
            ->assertSee('Another Cane Factory')
            ->assertDontSee('Rejected Cane Factory');
    }

    public function test_transport_leader_receives_transport_operations_dashboard(): void
    {
        $role = Role::create(['name' => 'transport_leader', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Transport Cane Factory',
            'is_active' => true,
        ]);
        $transportLeader = User::factory()->create(['role_id' => $role->id]);

        FactoryMembership::create([
            'factory_id' => $factory->id,
            'user_id' => $transportLeader->id,
            'status' => FactoryMembership::STATUS_APPROVED,
        ]);

        $this->actingAs($transportLeader)
            ->get(route('role.dashboard', ['roleSlug' => 'transport-leader']))
            ->assertOk()
            ->assertSee('Transport Leader Dashboard')
            ->assertSee('Trip Assignments')
            ->assertSee('My Driving Assignments')
            ->assertSee('Vehicles')
            ->assertSee('Drivers')
            ->assertSee('Transport Records')
            ->assertDontSee('Roles & Permissions')
            ->assertDontSee('Cost Management');
    }

    public function test_warehouse_manager_receives_warehouse_operations_dashboard(): void
    {
        $role = Role::create(['name' => 'warehouse', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Warehouse Cane Factory',
            'is_active' => true,
        ]);
        $warehouseManager = User::factory()->create(['role_id' => $role->id]);

        FactoryMembership::create([
            'factory_id' => $factory->id,
            'user_id' => $warehouseManager->id,
            'status' => FactoryMembership::STATUS_APPROVED,
        ]);

        $this->actingAs($warehouseManager)
            ->get(route('role.dashboard', ['roleSlug' => 'warehouse']))
            ->assertOk()
            ->assertSee('Warehouse Manager Dashboard')
            ->assertSee('Incoming Deliveries')
            ->assertSee('Weighing Operations')
            ->assertSee('Delivery Records')
            ->assertSee('Weighing Records')
            ->assertSee('Stock Out')
            ->assertDontSee('Roles & Permissions')
            ->assertDontSee('Cost Management');
    }

    public function test_factory_manager_receives_a_restricted_operational_dashboard(): void
    {
        $role = Role::create(['name' => 'factory_manager', 'guard_name' => 'web']);
        $factoryAccount = User::factory()->create();
        $factory = Factory::create([
            'user_id' => $factoryAccount->id,
            'name' => 'Central Cane Factory',
            'is_active' => true,
        ]);
        $manager = User::factory()->create(['role_id' => $role->id]);

        FactoryMembership::create([
            'factory_id' => $factory->id,
            'user_id' => $manager->id,
            'status' => FactoryMembership::STATUS_APPROVED,
        ]);

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'factory-manager']))
            ->assertOk()
            ->assertSee('Factory Manager Dashboard')
            ->assertSee('Central Cane Factory')
            ->assertSee('Operational Workspace')
            ->assertSee('Factory Status')
            ->assertDontSee('Approved Team')
            ->assertDontSee('Choose a factory')
            ->assertDontSee('Payments')
            ->assertDontSee('Cost Management')
            ->assertDontSee('Roles & Permissions');
    }

    public function test_root_renders_the_public_homepage_for_guests_and_regular_users(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('User management and access control')
            ->assertSee('Sign in');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk()->assertSee('My profile');
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_dashboard_renders_database_backed_totals_and_the_recent_registration_panel(): void
    {
        $user = $this->createAdminUser();
        Role::create(['name' => 'editor', 'guard_name' => 'web']);
        Permission::create(['name' => 'content.edit', 'guard_name' => 'web']);
        $registeredUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Total users')
            ->assertSee('Verified accounts')
            ->assertSee('Roles')
            ->assertSee('Permissions')
            ->assertSee('Recent registrations')
            ->assertSee('Administrative activity')
            ->assertSee($registeredUser->email);
    }

    public function test_dashboard_only_shows_statistics_allowed_by_the_users_permissions(): void
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-administrator', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'role-administrator']))
            ->assertOk()
            ->assertSee('Roles')
            ->assertDontSee('Total users')
            ->assertDontSee('Recent registrations');
    }

    public function test_user_management_requires_its_permission_and_assigns_roles(): void
    {
        $manager = $this->createUserManager();
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $this->actingAs(User::factory()->create())
            ->get('/super-admin/users')
            ->assertForbidden();

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.create', 'user-manager'))
            ->assertOk()
            ->assertSee('Role assignment');

        $this->actingAs($manager)
            ->post($this->roleRoute('role.users.store', 'user-manager'), [
                'first_name' => 'Riley',
                'middle_name' => '',
                'last_name' => 'Taylor',
                'email' => 'riley@example.com',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
                'roles_present' => '1',
                'roles' => [$role->id],
            ])
            ->assertRedirect($this->roleRoute('role.users.index', 'user-manager'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'riley@example.com')->firstOrFail();
        $this->assertTrue($created->hasRole($role));

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.show', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Effective permissions')
            ->assertSee('Assigned roles');

        $this->get($this->roleRoute('role.users.edit', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Save changes');
    }

    public function test_user_role_assignments_can_be_cleared(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($manager)
            ->put($this->roleRoute('role.users.update', 'user-manager', ['user' => $user]), [
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
            ])
            ->assertRedirect($this->roleRoute('role.users.show', 'user-manager', ['user' => $user]))
            ->assertSessionHasNoErrors();

        $this->assertSame([], $user->fresh()->roles()->pluck('id')->all());
    }

    public function test_role_dashboard_requires_the_matching_assigned_role_and_selects_roles_explicitly(): void
    {
        $user = $this->createAdminUser();
        $secondRole = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $user->assignRole($secondRole);

        $this->actingAs($user)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('Active role');

        $this->get('/user-administrator/dashboard')->assertForbidden();
        $this->post(route('active-role.update'), ['role_id' => $secondRole->id])
            ->assertRedirect('/user-administrator/dashboard');
        $this->get('/user-administrator/dashboard')->assertOk();
        Role::create(['name' => 'restricted-role', 'guard_name' => 'web']);
        $this->get('/restricted-role/dashboard')->assertForbidden();
        $duplicateRoleA = Role::create(['name' => 'duplicate slug', 'guard_name' => 'web']);
        $duplicateRoleB = Role::create(['name' => 'duplicate-slug', 'guard_name' => 'web']);
        $user->assignRole([$duplicateRoleA, $duplicateRoleB]);
        $slugA = AdminDashboardAccess::slugFor($duplicateRoleA);
        $slugB = AdminDashboardAccess::slugFor($duplicateRoleB);
        $this->assertNotSame($slugA, $slugB);
        $this->get(route('role.dashboard', ['roleSlug' => $slugA]))->assertForbidden();
        $this->post(route('active-role.update'), ['role_id' => $duplicateRoleA->id])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugA]));
        $this->get(route('role.dashboard', ['roleSlug' => $slugA]))->assertOk();
        $this->post(route('active-role.update'), ['role_id' => $duplicateRoleB->id])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugB]));
        $this->get(route('role.dashboard', ['roleSlug' => $slugB]))->assertOk();
        $this->get('/unknown-role/dashboard')->assertNotFound();

        $this->get(route('dashboard'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugB]));
    }

    public function test_role_profile_routes_are_assignment_bound_and_use_the_role_dashboard_layout(): void
    {
        $role = Role::create(['name' => 'profile-administrator', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);
        $otherRole = Role::create(['name' => 'other-administrator', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get('/profile-administrator/profile')
            ->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Account')
            ->assertSee($user->email)
            ->assertSee('href="'.route('role.twofactor.setup', ['roleSlug' => 'profile-administrator']).'"', false);

        $this->get('/profile')
            ->assertStatus(307)
            ->assertRedirect('/profile-administrator/profile');

        $this->patch('/profile-administrator/profile', [
            'name' => 'Updated Role Profile',
            'email' => $user->email,
        ])->assertRedirect('/profile-administrator/profile');
        $this->assertSame('Updated Role Profile', $user->fresh()->name);

        $this->get('/other-administrator/profile')->assertForbidden();
    }

    public function test_super_admin_and_staff_management_pages_use_their_role_prefixes(): void
    {
        $superAdmin = $this->createAdminUser();
        $superAdminRoute = fn (string $name, array $parameters = []): string => $this->roleRoute(
            "role.{$name}",
            'super-admin',
            $parameters
        );

        $this->actingAs($superAdmin)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('href="'.$superAdminRoute('users.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('roles.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('permissions.index').'"', false);

        $this->get($superAdminRoute('users.index'))->assertOk();
        $this->get($superAdminRoute('roles.index'))->assertOk();
        $this->get($superAdminRoute('permissions.index'))->assertOk();
        $this->get('/roles')->assertStatus(307)->assertRedirect('/super-admin/roles');

        $manageUsers = Permission::query()
            ->where('name', 'manage users')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $staffRole = Role::create(['name' => 'staff', 'guard_name' => 'web']);
        $staffRole->givePermissionTo($manageUsers);
        $staff = User::factory()->create();
        $staff->assignRole($staffRole);
        Role::create(['name' => 'another-role', 'guard_name' => 'web']);

        $this->actingAs($staff)
            ->get('/staff/users')
            ->assertOk()
            ->assertSee('href="'.$this->roleRoute('role.users.index', 'staff').'"', false);

        $this->get('/another-role/users')->assertForbidden();
    }

    public function test_live_tables_search_and_combine_the_supported_filters(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'support-operator', 'guard_name' => 'web']);
        $matched = User::factory()->create([
            'first_name' => 'Jordan',
            'last_name' => 'Searchable',
            'email' => 'jordan.searchable@example.com',
            'email_verified_at' => now(),
        ]);
        $matched->assignRole($role);
        $alsoMatched = User::factory()->create([
            'first_name' => 'Avery',
            'email' => 'aaron.searchable@example.com',
            'email_verified_at' => now(),
        ]);
        $alsoMatched->assignRole($role);
        User::factory()->create([
            'first_name' => 'Jordan',
            'email' => 'jordan.unverified@example.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'search' => 'support',
                'role' => $role->id,
                'verified' => 'verified',
                'sort' => 'email',
                'direction' => 'asc',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSeeInOrder(['aaron.searchable@example.com', 'jordan.searchable@example.com'])
            ->assertSee('jordan.searchable@example.com')
            ->assertDontSee('jordan.unverified@example.com')
            ->assertSee('Showing 1–2 of 2');
    }

    public function test_role_and_permission_tables_support_ajax_search_and_sorting(): void
    {
        $roleAdmin = $this->createRoleManager();
        Role::create(['name' => 'editor-role', 'guard_name' => 'web']);
        Role::create(['name' => 'editor-alpha', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.export', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.import', 'guard_name' => 'web']);

        $this->actingAs($roleAdmin)
            ->get($this->roleRoute('role.roles.index', 'role-manager', ['search' => 'editor', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['editor-role', 'editor-alpha'])
            ->assertDontSee('user-manager');

        $permissionAdmin = $this->createPermissionManager();
        $this->actingAs($permissionAdmin)
            ->get($this->roleRoute('role.permissions.index', 'permission-manager', ['search' => 'users.', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['users.import', 'users.export'])
            ->assertDontSee('roles.manage');
    }

    public function test_user_listing_query_count_does_not_grow_with_result_count(): void
    {
        $manager = $this->createUserManager();
        User::factory()->create(['email' => 'one.result@example.com']);
        foreach (range(1, 18) as $index) {
            User::factory()->create(['email' => "batch{$index}@example.com"]);
        }

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'warmup']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $selectCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$selectCount): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $selectCount++;
            }
        });

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'one.result']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();
        $singleResultQueryCount = $selectCount;

        $selectCount = 0;
        $this->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'batch']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $this->assertLessThanOrEqual(1, abs($singleResultQueryCount - $selectCount));

        $this->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'batch', 'page' => 2]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->assertOk()
            ->assertSee('Showing 16–18 of 18');
    }

    private function createUserManager(): User
    {
        $permission = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::create([
            'name' => 'user-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $manager = User::factory()->create();
        $manager->assignRole($role);

        return $manager;
    }

    private function createRoleManager(): User
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createPermissionManager(): User
    {
        $permission = Permission::create(['name' => 'manage permissions', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createAdminUser(): User
    {
        $permissions = collect([
            'manage users',
            'manage roles',
            'manage permissions',
        ])->map(fn (string $name) => Permission::create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
