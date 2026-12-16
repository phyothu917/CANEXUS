<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Payment extends BaseModel
{
    protected $fillable = [
        'factory_id',
        'farmer_id',
        'payment_method_id',
        'payment_status_id',
        'payment_method_snapshot',
        'amount',
        'currency',
        'transaction_reference',
        'paid_at',
        'recorded_by',
        'provider_name',
        'account_holder_name',
        'account_number',
        'destination_information',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'payment_method_id');
    }

    public function paymentStatus(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'payment_status_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function proof(): MorphOne
    {
        return $this->morphOne(Media::class, 'mediable');
    }
}
