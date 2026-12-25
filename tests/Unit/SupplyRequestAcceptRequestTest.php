<?php

namespace Tests\Unit;

use App\Http\Requests\SupplyRequestAcceptRequest;
use App\Models\SupplyRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

class SupplyRequestAcceptRequestTest extends TestCase
{
    public function test_collection_window_end_date_cannot_precede_start_date(): void
    {
        $route = Mockery::mock(Route::class);
        $route->shouldReceive('parameter')
            ->with('supplyRequest', null)
            ->andReturn(new SupplyRequest(['requested_quantity' => 50]));

        $request = new SupplyRequestAcceptRequest();
        $request->setRouteResolver(fn () => $route);
        $rules = Arr::only($request->rules(), [
            'transport_start_date',
            'transport_end_date',
        ]);
        $today = now()->toDateString();

        $validRange = Validator::make([
            'transport_start_date' => $today,
            'transport_end_date' => $today,
        ], $rules);
        $this->assertTrue($validRange->passes());

        $invalidRange = Validator::make([
            'transport_start_date' => $today,
            'transport_end_date' => now()->subDay()->toDateString(),
        ], $rules);
        $this->assertFalse($invalidRange->passes());
        $this->assertArrayHasKey('transport_end_date', $invalidRange->errors()->messages());
    }
}
