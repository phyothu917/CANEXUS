<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_farm_index_only_shows_farms_owned_by_the_authenticated_farmer(): void
    {
        $role = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $firstFarmer = User::factory()->create([
            'role_id' => $role->id,
            'email_verified_at' => now(),
        ]);
        $secondFarmer = User::factory()->create([
            'role_id' => $role->id,
            'email_verified_at' => now(),
        ]);

        Farm::create([
            'user_id' => $firstFarmer->id,
            'farm_name' => 'First Farmer Farm',
        ]);
        Farm::create([
            'user_id' => $secondFarmer->id,
            'farm_name' => 'Second Farmer Farm',
        ]);

        $this->actingAs($firstFarmer)
            ->get(route('farms.index'))
            ->assertOk()
            ->assertSee('First Farmer Farm')
            ->assertDontSee('Second Farmer Farm');

        $this->actingAs($secondFarmer)
            ->get(route('farms.index'))
            ->assertOk()
            ->assertSee('Second Farmer Farm')
            ->assertDontSee('First Farmer Farm');
    }
}
