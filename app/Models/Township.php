<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Township extends BaseModel
{
    protected $fillable = [
        'region_id',
        'source_id',
        'name',
        'name_local',
        'slug',
        'latitude',
        'longitude',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function wards(): HasMany
    {
        return $this->hasMany(Ward::class);
    }

    public function villages(): HasMany
    {
        return $this->hasMany(Village::class);
    }

    public function factoryProcurementDistances(): HasMany
    {
        return $this->hasMany(FactoryProcurementDistance::class);
    }
}
