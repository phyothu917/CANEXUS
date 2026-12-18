<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class PublicFactoryDirectoryTest extends TestCase
{
    public function test_directory_shows_six_factories_per_page(): void
    {
        $response = $this->get(route('factories.index'))->assertOk();

        $this->assertInstanceOf(LengthAwarePaginator::class, $response->viewData('factories'));
        $this->assertSame(6, $response->viewData('factories')->perPage());
    }

    public function test_directory_exposes_all_factory_locations_and_filters_by_selected_location(): void
    {
        $this->get(route('factories.index'))
            ->assertOk()
            ->assertSee('Myingyan Township, Mandalay Region')
            ->assertSee('Sagaing Township, Sagaing Region')
            ->assertSee('Pyay Township, Bago Region');

        $this->get(route('factories.index', [
            'location' => 'Myingyan Township, Mandalay Region',
        ]))
            ->assertOk()
            ->assertSee('Shwe Min Sugar Factory')
            ->assertDontSee('Myanma Sugar Factory')
            ->assertDontSee('Central Sugar Factory')
            ->assertSee('value="Myingyan Township, Mandalay Region" selected', false);
    }

    public function test_directory_search_matches_township_and_region_names(): void
    {
        $this->get(route('factories.index', ['search' => 'Sagaing']))
            ->assertOk()
            ->assertSee('Myanma Sugar Factory')
            ->assertDontSee('Central Sugar Factory');
    }

    public function test_factory_detail_shows_factory_managed_transport_and_labor_cost_rules(): void
    {
        $this->get(route('factories.show', 'shwe-min-sugar-factory'))
            ->assertOk()
            ->assertSee('Cost Rules')
            ->assertSee('Transportation Fees')
            ->assertSee('Distance rate: per mile')
            ->assertSee('Quantity rate: per ton')
            ->assertSee('Labor Costs')
            ->assertSee('Labor rate: per ton');
    }
}
