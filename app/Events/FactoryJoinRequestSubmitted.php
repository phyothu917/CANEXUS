<?php

namespace App\Events;

use App\Models\FactoryJoinRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FactoryJoinRequestSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public FactoryJoinRequest $joinRequest) {}
}
