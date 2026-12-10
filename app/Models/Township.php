<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Township extends BaseModel
{
    protected $fillable = [
        'district_id',
        'source_id',
        'name',
        'name_local',
        'slug',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * The district this township belongs to.
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Wards within this township.
     */
    public function wards(): HasMany
    {
        return $this->hasMany(Ward::class);
    }

    /**
     * Factory procurement distances configured for this township.
     */
    public function factoryProcurementDistances(): HasMany
    {
        return $this->hasMany(FactoryProcurementDistance::class);
    }
}
