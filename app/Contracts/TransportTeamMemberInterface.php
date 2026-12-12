<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface TransportTeamMemberInterface extends TransportManagementInterface
{
    public function getVehiclesForDriver(User $user): Collection;
}
