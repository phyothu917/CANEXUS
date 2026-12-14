<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportTeamMember extends BaseModel
{
    protected $fillable = [
        'transport_team_id',
        'factory_membership_id',
        'name',
        'phone',
        'vehicle_id',
        'status_id',
    ];

    public function transportTeam(): BelongsTo
    {
        return $this->belongsTo(TransportTeam::class);
    }

    public function factoryMembership(): BelongsTo
    {
        return $this->belongsTo(FactoryMembership::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function tripAssignments(): HasMany
    {
        return $this->hasMany(
            TripAssignment::class,
            'driver_team_member_id'
        );
    }
}
