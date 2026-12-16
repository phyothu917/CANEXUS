<?php

namespace App\Events;

use App\Models\SupplyRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SupplyRequestSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public SupplyRequest $supplyRequest) {}
}
