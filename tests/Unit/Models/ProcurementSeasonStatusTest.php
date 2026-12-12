<?php

namespace Tests\Unit\Models;

use App\Models\ProcurementSeason;
use Carbon\Carbon;
use Tests\TestCase;

class ProcurementSeasonStatusTest extends TestCase
{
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
}
