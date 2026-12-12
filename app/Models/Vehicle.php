<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends BaseModel
{
    protected $fillable = [
        'factory_id',
        'registration_number',
        'vehicle_type',
        'capacity_tons',
        'description',
        'status_id',
    ];

    protected function casts(): array
    {
        return [
            'capacity_tons' => 'decimal:2',
        ];
    }

    public function defaultSelectColumns(): array
    {
        return array_merge(parent::defaultSelectColumns(), ['created_at', 'updated_at']);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function transportTeamMembers(): HasMany
    {
        return $this->hasMany(TransportTeamMember::class);
    }

    public function tripAssignments(): HasMany
    {
        return $this->hasMany(TripAssignment::class);
    }
}
