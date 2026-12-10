<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementSeason extends BaseModel
{
    protected $fillable = [
        'factory_id',
        'starting_date',
        'ending_date',
    ];

    protected function casts(): array
    {
        return [
            'starting_date' => 'date',
            'ending_date' => 'date',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function supplyRequests(): HasMany
    {
        return $this->hasMany(SupplyRequest::class);
    }

    public function capacityChanges(): HasMany
    {
        return $this->hasMany(CapacityChangeHistory::class);
    }

    public function canePrices(): HasMany
    {
        return $this->hasMany(FactoryCanePrice::class);
    }
}
