<?php

namespace Tests\Feature;

use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_account_can_view_and_export_season_reports(): void
    {
        $role = Role::create(['name' => 'factory_account', 'guard_name' => 'web']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $factory = Factory::create([
            'user_id' => $user->id,
            'name' => 'Report Test Factory',
            'is_active' => true,
        ]);
        $roleSlug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($user)
            ->get(route('role.factory-reports.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Reports & Analytics')
            ->assertSee($factory->name)
            ->assertSee('Delivery Performance');

        $this->actingAs($user)
            ->get(route('role.factory-reports.export', [
                'roleSlug' => $roleSlug,
                'type' => 'overview',
                'format' => 'pdf',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_factory_reports_are_not_available_without_factory_scope(): void
    {
        $role = Role::create(['name' => 'factory_account', 'guard_name' => 'web']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $roleSlug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($user)
            ->get(route('role.factory-reports.index', ['roleSlug' => $roleSlug]))
            ->assertForbidden();
    }
}
