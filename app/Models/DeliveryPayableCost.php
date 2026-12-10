<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryPayableCost extends BaseModel
{
    protected $fillable = [
        'delivery_payable_id',
        'factory_cost_setting_id',
        'cost_type',
        'calculation_method',
        'calculation_basis',
        'calculation_unit',
        'rate',
        'amount',
        'currency',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'calculation_basis' => 'decimal:4',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function deliveryPayable(): BelongsTo
    {
        return $this->belongsTo(DeliveryPayable::class);
    }

    public function factoryCostSetting(): BelongsTo
    {
        return $this->belongsTo(FactoryCostSetting::class);
    }
}
