<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FactoryCanePrice extends BaseModel
{
    public $timestamps = false;

    protected $fillable = [
        'procurement_season_id',
        'price_per_ton',
        'effective_from',
        'effective_until',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'price_per_ton' => 'decimal:2',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function procurementSeason(): BelongsTo
    {
        return $this->belongsTo(ProcurementSeason::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveryPayables(): HasMany
    {
        return $this->hasMany(DeliveryPayable::class);
    }
}
