<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeliveryRecord extends BaseModel
{
    protected $fillable = [
        'trip_assignment_id',
        'gross_weight_tons',
        'tare_weight_tons',
        'weighbridge_ticket_number',
        'weighed_at',
        'recorded_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'gross_weight_tons' => 'decimal:2',
            'tare_weight_tons' => 'decimal:2',
            'net_weight_tons' => 'decimal:2',
            'weighed_at' => 'datetime',
        ];
    }

    public function tripAssignment(): BelongsTo
    {
        return $this->belongsTo(TripAssignment::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function payable(): HasOne
    {
        return $this->hasOne(DeliveryPayable::class);
    }

    public function stockTransaction(): HasOne
    {
        return $this->hasOne(StockTransaction::class);
    }
}
