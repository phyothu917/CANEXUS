<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface TripAssignmentInterface extends BaseInterface
{
    public function assignTransportTeams(User $user, array $supplyRequestIds, int $transportTeamId): Collection;

    public function scopedTrips(User $user): \Illuminate\Database\Eloquent\Builder;

    public function tripFormData(User $user): array;
}