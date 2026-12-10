<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TripAssignment extends BaseModel
{
    protected $fillable = [
        'supply_request_id',
        'transport_team_id',
        'driver_team_member_id',
        'vehicle_id',
        'trip_number',
        'scheduled_at',
        'planned_tonnage',
        'status_id',
        'assigned_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'trip_number' => 'integer',
            'scheduled_at' => 'datetime',
            'planned_tonnage' => 'decimal:2',
        ];
    }

    public function supplyRequest(): BelongsTo
    {
        return $this->belongsTo(SupplyRequest::class);
    }

    public function transportTeam(): BelongsTo
    {
        return $this->belongsTo(TransportTeam::class);
    }

    public function driverTeamMember(): BelongsTo
    {
        return $this->belongsTo(
            TransportTeamMember::class,
            'driver_team_member_id'
        );
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function deliveryRecord(): HasOne
    {
        return $this->hasOne(DeliveryRecord::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(TripStatusHistory::class);
    }
}
