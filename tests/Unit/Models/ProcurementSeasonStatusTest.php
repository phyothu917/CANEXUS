<?php

namespace Tests\Unit\Models;

use App\Models\ProcurementSeason;
use App\Models\SupplyRequest;
use App\Models\TripAssignment;
use App\Models\DeliveryRecord;
use App\Models\MasterDataItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class ProcurementSeasonStatusTest extends TestCase
{
    public function test_default_select_columns_include_factory_season_number(): void
    {
        $season = new ProcurementSeason();

        $this->assertContains('season_number', $season->defaultSelectColumns());
    }

    public function test_it_marks_a_future_season_as_upcoming(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));

        $season = new ProcurementSeason([
            'starting_date' => '2027-01-01',
            'ending_date' => '2027-12-31',
        ]);

        $this->assertSame(ProcurementSeason::STATUS_UPCOMING, $season->procurementStatus());
    }

    public function test_it_keeps_the_ending_date_open_through_the_entire_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));

        $season = new ProcurementSeason([
            'starting_date' => '2026-01-01',
            'ending_date' => '2026-12-11',
        ]);

        $this->assertSame(ProcurementSeason::STATUS_OPEN, $season->procurementStatus());
    }

    public function test_it_marks_an_expired_season_as_closed(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));

        $season = new ProcurementSeason([
            'starting_date' => '2025-01-01',
            'ending_date' => '2025-12-31',
        ]);

        $this->assertSame(ProcurementSeason::STATUS_CLOSED, $season->procurementStatus());
    }

    public function test_pending_request_tons_do_not_consume_seasonal_capacity(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));

        $season = new ProcurementSeason([
            'starting_date' => '2026-01-01',
            'ending_date' => '2026-12-31',
            'total_capacity_tons' => 100,
        ]);
        $pending = new SupplyRequest([
            'accepted_quantity' => 25,
            'requested_quantity' => 25,
        ]);
        $pending->setRelation('statusItem', new MasterDataItem(['key' => 'pending']));
        $rejected = new SupplyRequest([
            'accepted_quantity' => 25,
            'requested_quantity' => 25,
        ]);
        $rejected->setRelation('statusItem', new MasterDataItem(['key' => 'rejected']));
        $season->setRelation('supplyRequests', new Collection([
            new SupplyRequest(['accepted_quantity' => 75]),
            $pending,
            $rejected,
        ]));

        $this->assertSame(ProcurementSeason::STATUS_OPEN, $season->procurementStatus());
    }

    public function test_it_closes_procurement_when_accepted_tons_reach_seasonal_capacity(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));

        $season = new ProcurementSeason([
            'starting_date' => '2026-01-01',
            'ending_date' => '2026-12-31',
            'total_capacity_tons' => 100,
        ]);
        $season->setRelation('supplyRequests', new Collection([
            new SupplyRequest(['accepted_quantity' => 75]),
            new SupplyRequest(['accepted_quantity' => 25]),
        ]));

        $this->assertSame(ProcurementSeason::STATUS_CAPACITY_REACHED, $season->procurementStatus());
    }

    public function test_it_reports_remaining_capacity_from_accepted_tons(): void
    {
        $season = new ProcurementSeason([
            'total_capacity_tons' => 100,
        ]);
        $season->setRelation('supplyRequests', new Collection([
            new SupplyRequest(['accepted_quantity' => 50]),
            new SupplyRequest(['accepted_quantity' => null, 'requested_quantity' => 25]),
        ]));

        $this->assertSame(50.0, $season->remainingCapacityTons());
    }

    public function test_multiple_trips_sum_actual_weight_but_retain_accepted_reservation(): void
    {
        $request = new SupplyRequest(['accepted_quantity' => 50]);
        $request->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(18),
            $this->deliveredTrip(19),
        ]));
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([$request]));

        $this->assertSame(50.0, $season->remainingCapacityTons());

        $request->tripAssignments[0]->deliveryRecord->net_weight_tons = 25;
        $this->assertSame(50.0, $season->remainingCapacityTons());

        $request->tripAssignments[1]->deliveryRecord->net_weight_tons = 20;
        $this->assertSame(50.0, $season->remainingCapacityTons());
    }

    public function test_actual_delivered_tons_below_accepted_quantity_retain_accepted_reservation(): void
    {
        $request = new SupplyRequest(['accepted_quantity' => 50]);
        $request->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(37),
        ]));
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([$request]));

        $this->assertSame(50.0, $season->remainingCapacityTons());
    }

    public function test_actual_delivered_tons_equal_to_accepted_quantity_use_actual_weight(): void
    {
        $request = new SupplyRequest(['accepted_quantity' => 50]);
        $request->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(50),
        ]));
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([$request]));

        $this->assertSame(50.0, $season->remainingCapacityTons());
    }

    public function test_actual_delivered_tons_above_accepted_quantity_use_actual_weight(): void
    {
        $request = new SupplyRequest(['accepted_quantity' => 50]);
        $request->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(60),
        ]));
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([$request]));

        $this->assertSame(40.0, $season->remainingCapacityTons());
    }

    public function test_each_accepted_request_uses_its_own_actual_or_reserved_capacity(): void
    {
        $current = new SupplyRequest(['accepted_quantity' => 50]);
        $current->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(37),
        ]));
        $other = new SupplyRequest(['accepted_quantity' => 50]);
        $other->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(25),
        ]));
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([$current, $other]));

        $this->assertSame(0.0, $season->remainingCapacityTons());
    }

    public function test_cancellation_releases_only_the_remaining_undelivered_tons(): void
    {
        $request = new SupplyRequest(['accepted_quantity' => 50]);
        $request->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(37),
        ]));
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([$request]));

        $this->assertSame(50.0, $season->remainingCapacityTons());

        $request->cancelled_quantity = 13;
        $this->assertSame(63.0, $season->remainingCapacityTons());
    }

    public function test_partial_cancellation_releases_only_cancelled_remaining_tons(): void
    {
        $request = new SupplyRequest([
            'accepted_quantity' => 50,
            'cancelled_quantity' => 5,
        ]);
        $request->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip(37),
        ]));
        $season = new ProcurementSeason(['total_capacity_tons' => 100]);
        $season->setRelation('supplyRequests', new Collection([$request]));

        $this->assertSame(55.0, $season->remainingCapacityTons());
    }

    public function test_different_factories_and_seasons_have_isolated_capacity_calculations(): void
    {
        $factoryASeason = new ProcurementSeason([
            'factory_id' => 1,
            'total_capacity_tons' => 100,
        ]);
        $factoryASeason->setRelation('supplyRequests', new Collection([
            $this->acceptedRequest(50, 60),
        ]));
        $factoryBSeason = new ProcurementSeason([
            'factory_id' => 2,
            'total_capacity_tons' => 100,
        ]);
        $factoryBSeason->setRelation('supplyRequests', new Collection([
            $this->acceptedRequest(50, 25),
        ]));

        $this->assertSame(40.0, $factoryASeason->remainingCapacityTons());
        $this->assertSame(50.0, $factoryBSeason->remainingCapacityTons());
    }

    public function test_remaining_capacity_is_unlimited_when_no_capacity_is_configured(): void
    {
        $season = new ProcurementSeason();

        $this->assertNull($season->remainingCapacityTons());
    }

    private function deliveredTrip(float $netWeight): TripAssignment
    {
        $trip = new TripAssignment();
        $trip->setRelation('status', new MasterDataItem(['key' => 'delivered']));
        $deliveryRecord = new DeliveryRecord();
        $deliveryRecord->net_weight_tons = $netWeight;
        $trip->setRelation('deliveryRecord', $deliveryRecord);

        return $trip;
    }

    private function acceptedRequest(float $accepted, float $actual): SupplyRequest
    {
        $request = new SupplyRequest(['accepted_quantity' => $accepted]);
        $request->setRelation('tripAssignments', new Collection([
            $this->deliveredTrip($actual),
        ]));

        return $request;
    }
}
