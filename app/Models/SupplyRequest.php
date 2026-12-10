<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class SupplyRequest extends BaseModel
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'request_number',
        'farmer_id',
        'factory_id',
        'procurement_season_id',
        'farm_id',
        'farm_location',
        'township_id',
        'requested_quantity',
        'accepted_quantity',
        'expected_harvest_date',
        'additional_notes',

        // Estimate snapshot
        'estimated_distance_miles',
        'estimated_cane_price_per_ton',
        'estimated_transport_cost_method',
        'estimated_transport_rate',
        'estimated_transport_cost',
        'estimated_labor_cost_method',
        'estimated_labor_rate',
        'estimated_labor_cost',
        'estimated_other_deductions',
        'estimated_gross_amount',
        'estimated_net_amount',

        // Review
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',

        // Cancellation
        'cancelled_at',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'requested_quantity' => 'decimal:2',
            'accepted_quantity' => 'decimal:2',
            'expected_harvest_date' => 'date',
            'estimated_distance_miles' => 'decimal:2',
            'estimated_cane_price_per_ton' => 'decimal:2',
            'estimated_transport_rate' => 'decimal:2',
            'estimated_transport_cost' => 'decimal:2',
            'estimated_labor_rate' => 'decimal:2',
            'estimated_labor_cost' => 'decimal:2',
            'estimated_other_deductions' => 'decimal:2',
            'estimated_gross_amount' => 'decimal:2',
            'estimated_net_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SupplyRequest $supplyRequest) {
            if (empty($supplyRequest->request_number)) {
                $supplyRequest->request_number = 'CAN-'
                    . now()->format('Ymd')
                    . '-'
                    . strtoupper(Str::random(8));
            }
        });
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function procurementSeason(): BelongsTo
    {
        return $this->belongsTo(ProcurementSeason::class);
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function paymentDetails(): HasOne
    {
        return $this->hasOne(SupplyRequestPaymentDetail::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(SupplyRequestStatusHistory::class);
    }
}
