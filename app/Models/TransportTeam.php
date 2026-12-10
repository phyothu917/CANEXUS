<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportTeam extends BaseModel
{
    protected $fillable = [
        'factory_id',
        'name',
        'description',
        'leader_membership_id',
        'status_id',
    ];

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function leaderMembership(): BelongsTo
    {
        return $this->belongsTo(
            FactoryMembership::class,
            'leader_membership_id'
        );
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TransportTeamMember::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(TransportTeamArea::class);
    }

    public function tripAssignments(): HasMany
    {
        return $this->hasMany(TripAssignment::class);
    }
}
