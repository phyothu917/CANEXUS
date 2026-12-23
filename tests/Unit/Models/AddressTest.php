<?php

namespace Tests\Unit\Models;

use App\Models\Address;
use App\Models\Street;
use App\Models\Township;
use App\Models\Ward;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AddressTest extends TestCase
{
    public function test_location_label_omits_street_but_keeps_its_ward_and_township(): void
    {
        $township = new Township(['name' => 'Central Township']);
        $township->setRelation('district', null);

        $ward = new Ward(['name' => 'Central Ward']);
        $ward->setRelation('township', $township);

        $street = new Street(['name' => 'Hidden Street']);
        $street->setRelation('ward', $ward);

        $address = new Address();
        $address->setRelation('street', $street);

        $this->assertSame('Central Ward, Central Township', $address->location_label);
    }

    public function test_address_form_hides_street_selector_and_preserves_saved_street_id(): void
    {
        $address = new Address();
        $address->street_id = 42;
        $address->setRelation('street', (new Street())->setRelation('ward', null));
        $address->setRelation('ward', null);
        $address->setRelation('township', null);

        $this->view('addresses._form', [
            'address' => $address,
            'countries' => collect(),
            'errors' => new ViewErrorBag(),
            'locationOptions' => [
                'region_id' => collect(),
                'township_id' => collect(),
                'ward_id' => collect(),
            ],
        ])
            ->assertDontSee('Street (optional)')
            ->assertSee('id="street_id" name="street_id" value="42"', false);
    }
}
