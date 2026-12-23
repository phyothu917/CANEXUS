<?php

namespace Tests\Feature;

use App\Models\Farm;
use App\Models\Country;
use App\Models\District;
use App\Models\Region;
use App\Models\Role;
use App\Models\Township;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_can_save_farm_details_and_location(): void
    {
        $role = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $farmer = User::factory()->create([
            'role_id' => $role->id,
            'email_verified_at' => now(),
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $region = Region::create([
            'country_id' => $country->id,
            'source_id' => 'farm-test-region',
            'name' => 'Farm Test Region',
        ]);
        $district = District::create([
            'region_id' => $region->id,
            'source_id' => 'farm-test-district',
            'name' => 'Farm Test District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'region_id' => $region->id,
            'source_id' => 'farm-test-township',
            'name' => 'Farm Test Township',
        ]);

        $this->actingAs($farmer)
            ->post(route('farms.store'), [
                'farm_name' => 'Harvest Farm',
                'cane_variety' => 'K88-92',
                'expected_yield' => '280',
                'township_id' => $township->id,
                'address_line' => 'Harvest Farm Road',
            ])
            ->assertSessionHasNoErrors();

        $farm = Farm::query()
            ->with('addresses')
            ->where('farm_name', 'Harvest Farm')
            ->firstOrFail();

        $this->assertSame('K88-92', $farm->cane_variety);
        $this->assertSame('280.00', $farm->expected_yield);
        $this->assertSame('Farm Test Township', $farm->addresses->first()->township->name);

        $this->actingAs($farmer)
            ->put(route('farms.update', $farm->id), [
                'farm_name' => 'Harvest Farm',
                'cane_variety' => 'K88-92',
                'expected_yield' => '280',
                'township_id' => $township->id,
                'address_line' => 'Updated Harvest Farm Road',
            ])
            ->assertSessionHasNoErrors();

        $farm->refresh()->load('addresses');
        $this->assertCount(1, $farm->addresses);
        $this->assertSame('Updated Harvest Farm Road', $farm->addresses->first()->address_line);
    }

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
