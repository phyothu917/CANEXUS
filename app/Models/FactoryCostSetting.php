<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FactoryCostSetting extends BaseModel
{
    use HasFactory;

    public const TYPE_CANE_PRICE = 'cane_price';
    public const TYPE_TRANSPORT = 'transport';
    public const TYPE_LABOR = 'labor';

    public const METHOD_PER_TON = 'per_ton';
    public const METHOD_PER_MILE = 'per_mile';
    public const METHOD_PER_TON_MILE = 'per_ton_mile';
    public const METHOD_PER_TRIP = 'per_trip';

    protected $fillable = [
        'factory_id',
        'township_id',
        'created_by',
        'cost_type',
        'calculation_method',
        'rate',
        'currency',
        'effective_from',
        'effective_until',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function effectiveCalculationMethod(): string
    {
        return in_array($this->calculation_method, [
            self::METHOD_PER_MILE,
            self::METHOD_PER_TON_MILE,
        ], true)
            ? self::METHOD_PER_TON
            : $this->calculation_method;
    }

    public function deliveryPayableCosts(): HasMany
    {
        return $this->hasMany(DeliveryPayableCost::class);
    }
}
