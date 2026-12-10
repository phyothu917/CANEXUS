<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryPayable extends BaseModel
{
    protected $fillable = [
        'delivery_record_id',
        'factory_cane_price_id',
        'cane_price_per_ton',
        'gross_amount',
        'total_deductions',
        'net_payable',
        'currency',
        'calculated_at',
        'calculated_by',
    ];

    protected function casts(): array
    {
        return [
            'cane_price_per_ton' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_payable' => 'decimal:2',
            'calculated_at' => 'datetime',
        ];
    }

    public function deliveryRecord(): BelongsTo
    {
        return $this->belongsTo(DeliveryRecord::class);
    }

    public function factoryCanePrice(): BelongsTo
    {
        return $this->belongsTo(FactoryCanePrice::class);
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }

    public function costs(): HasMany
    {
        return $this->hasMany(DeliveryPayableCost::class);
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
