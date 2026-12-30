<?php

namespace App\Policies;

use App\Models\TransportTeamMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TransportTeamMemberPolicy extends TransportManagementPolicy
{
    public function view(User $user, Model $resource): bool
    {
        if ($resource instanceof TransportTeamMember) {
            $membership = $resource->factoryMembership;

            return $membership !== null
                && $membership->status === \App\Models\FactoryMembership::STATUS_ACTIVE
                && (int) $membership->user_id === (int) $user->getKey();
        }

        return parent::view($user, $resource);
    }
}
