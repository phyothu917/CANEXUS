<?php

namespace App\Contracts;

use App\Models\User;
use App\Models\Vehicle;

interface VehicleInterface extends TransportManagementInterface
{
    public function getDetailsData(Vehicle $vehicle, User $user): array;
}
