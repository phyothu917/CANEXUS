<?php

namespace App\Events;

use App\Models\TripAssignment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TripStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public TripAssignment $trip,
        public string $status
    ) {}
}
