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

    protected $fillable = [
        'request_number',
        'farmer_id',
        'factory_id',
        'procurement_season_id',
        'farm_id',
        'farm_name_snapshot',
        'farm_location',
        'township_id',
        'transport_team_id',
        'transport_start_date',
        'transport_end_date',
        'transport_assigned_at',
        'transport_assigned_by',
        'requested_quantity',
        'accepted_quantity',
        'expected_harvest_date',
        'additional_notes',

        // Estimate snapshot
        'estimated_distance_miles',
        'estimated_currency',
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
        'status_id',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',

        // Cancellation
        'cancelled_at',
        'cancelled_by',
        'cancelled_quantity',
        'cancellation_reason',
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
            'transport_start_date' => 'date',
            'transport_end_date' => 'date',
            'transport_assigned_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'cancelled_quantity' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        parent::booted();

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

    public function statusItem(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function transportTeam(): BelongsTo
    {
        return $this->belongsTo(TransportTeam::class);
    }

    public function transportAssignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transport_assigned_by');
    }

    public function tripAssignments(): HasMany
    {
        return $this->hasMany(TripAssignment::class);
    }

    public function getCollectedTonnageAttribute(): float
    {
        $collected = 0.0;

        foreach ($this->tripAssignments as $trip) {
            if ($trip->status?->key !== 'delivered' || ! $trip->deliveryRecord) {
                continue;
            }

            $collected += (float) $trip->deliveryRecord->net_weight_tons;
        }

        return $collected;
    }

    public function getRemainingTonnageAttribute(): float
    {
        return max(
            0.0,
            (float) $this->accepted_quantity
                - $this->collected_tonnage
                - (float) ($this->cancelled_quantity ?? 0)
        );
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
