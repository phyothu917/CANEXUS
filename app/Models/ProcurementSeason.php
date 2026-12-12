<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementSeason extends BaseModel
{
    public const STATUS_OPEN = 'open';
    public const STATUS_UPCOMING = 'upcoming';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_NOT_ANNOUNCED = 'not_announced';

    protected $fillable = [
        'factory_id',
        'starting_date',
        'ending_date',
        'total_capacity_tons',
    ];

    protected function casts(): array
    {
        return [
            'starting_date' => 'date',
            'ending_date' => 'date',
            'total_capacity_tons' => 'decimal:2',
        ];
    }

    public function procurementStatus(): string
    {
        if (! $this->starting_date || ! $this->ending_date) {
            return self::STATUS_NOT_ANNOUNCED;
        }

        $today = today();

        if ($today->lt($this->starting_date)) {
            return self::STATUS_UPCOMING;
        }

        if ($today->gt($this->ending_date)) {
            return self::STATUS_CLOSED;
        }

        return self::STATUS_OPEN;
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
