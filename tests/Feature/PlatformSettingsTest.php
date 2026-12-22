<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Database\Seeders\PlatformSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_platform_settings(): void
    {
        $role = $this->roleWithSettingsPermission('super-admin');
        $admin = User::factory()->create(['role_id' => $role->id]);
        $roleSlug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($admin)
            ->get(route('role.platform-settings.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Platform Settings');

        $this->post(route('role.platform-settings.store', ['roleSlug' => $roleSlug]), [
            'key' => 'platform.timezone',
            'value' => 'Asia/Yangon',
            'type' => 'string',
            'setting_group' => 'general',
            'description' => 'Platform timezone',
            'is_public' => '0',
        ])->assertRedirect(route('role.platform-settings.index', ['roleSlug' => $roleSlug]));

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'platform.timezone',
            'value' => 'Asia/Yangon',
            'updated_by' => $admin->id,
        ]);
    }

    public function test_platform_settings_are_limited_to_super_admins(): void
    {
        $role = $this->roleWithSettingsPermission('settings-editor');
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('role.platform-settings.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]))
            ->assertForbidden();
    }

    public function test_platform_setting_seeder_is_idempotent_and_preserves_existing_values(): void
    {
        PlatformSetting::query()->create([
            'key' => 'app.name',
            'value' => 'Customized CANEXUS',
            'type' => 'string',
            'setting_group' => 'general',
            'is_public' => true,
        ]);

        $this->seed(PlatformSettingSeeder::class);
        $this->seed(PlatformSettingSeeder::class);

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'app.name',
            'value' => 'Customized CANEXUS',
        ]);
        $this->assertDatabaseHas('platform_settings', [
            'key' => 'app.timezone',
            'value' => config('app.timezone'),
        ]);
        $this->assertDatabaseCount('platform_settings', 4);
    }

    private function roleWithSettingsPermission(string $name): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'manage platform settings',
            'guard_name' => 'web',
        ]));

        return $role;
    }
}
