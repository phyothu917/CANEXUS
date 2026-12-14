<?php

namespace App\Console\Commands;

use App\Models\TripAssignment;
use Illuminate\Console\Command;

class UpdateTripStatusCommand extends Command
{
    protected $signature = 'trips:update-scheduled-status';

    protected $description = 'Change assigned trips to in transit when their scheduled time arrives.';

    public function handle(): int
    {
        $updated = TripAssignment::transitionScheduledTripsToInTransit();
        $this->info("Updated {$updated} trip(s) to In Transit.");
        return self::SUCCESS;
    }
}
