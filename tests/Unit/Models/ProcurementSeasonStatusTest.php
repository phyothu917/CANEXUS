<?php

namespace Tests\Unit\Models;

use App\Models\ProcurementSeason;
use App\Models\SupplyRequest;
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
        $season->setRelation('supplyRequests', new Collection([
            new SupplyRequest(['accepted_quantity' => 75]),
            new SupplyRequest(['accepted_quantity' => null, 'requested_quantity' => 25]),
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

    public function test_remaining_capacity_is_unlimited_when_no_capacity_is_configured(): void
    {
        $season = new ProcurementSeason();

        $this->assertNull($season->remainingCapacityTons());
    }
}
