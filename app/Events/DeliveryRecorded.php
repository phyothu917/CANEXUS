<?php

namespace App\Events;

use App\Models\DeliveryRecord;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryRecorded
{
    use Dispatchable, SerializesModels;

    public function __construct(public DeliveryRecord $deliveryRecord) {}
}
