<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends BaseModel
{
    protected $fillable = [
        'delivery_record_id',
        'factory_id',
        'quantity_tons',
        'transaction_type_id',
        'recorded_by',
        'transaction_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_tons' => 'decimal:2',
            'transaction_date' => 'datetime',
        ];
    }

    public function deliveryRecord(): BelongsTo
    {
        return $this->belongsTo(DeliveryRecord::class);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'transaction_type_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
