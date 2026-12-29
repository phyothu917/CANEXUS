<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ProcurementSeason extends BaseModel
{
    public const STATUS_OPEN = 'open';
    public const STATUS_UPCOMING = 'upcoming';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_CAPACITY_REACHED = 'capacity_reached';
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
            'season_number' => 'integer',
            'starting_date' => 'date',
            'ending_date' => 'date',
            'total_capacity_tons' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        parent::booted();

        static::creating(function (ProcurementSeason $season) {
            if ($season->season_number !== null) {
                return;
            }

            DB::table('factories')
                ->where('id', $season->factory_id)
                ->lockForUpdate()
                ->first();

            $season->season_number = (int) static::query()
                ->where('factory_id', $season->factory_id)
                ->max('season_number') + 1;
        });
    }

    public function defaultSelectColumns(): array
    {
        return array_merge(parent::defaultSelectColumns(), ['season_number']);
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

        if ($this->capacityReached()) {
            return self::STATUS_CAPACITY_REACHED;
        }

        return self::STATUS_OPEN;
    }

    public function acceptedQuantityTons(): float
    {
        if ($this->relationLoaded('supplyRequests')) {
            return (float) $this->supplyRequests
                ->filter(fn (SupplyRequest $request) => $request->accepted_quantity !== null)
                ->sum('accepted_quantity');
        }

        return (float) $this->supplyRequests()
            ->whereNotNull('accepted_quantity')
            ->sum('accepted_quantity');
    }

    public function consumedCapacityTons(): float
    {
        $relationLoaded = $this->relationLoaded('supplyRequests');
        $requests = $relationLoaded
            ? $this->supplyRequests
            : $this->supplyRequests()
                ->whereHas('statusItem', fn ($query) => $query->where('key', 'accepted'))
                ->with(['tripAssignments.status', 'tripAssignments.deliveryRecord'])
                ->get();

        if ($relationLoaded) {
            $persistedIds = $requests
                ->filter(fn (SupplyRequest $request) => $request->getKey() !== null)
                ->modelKeys();

            if ($persistedIds !== []) {
                $persistedFields = SupplyRequest::query()
                    ->whereKey($persistedIds)
                    ->get(['id', 'accepted_quantity', 'cancelled_quantity', 'status_id'])
                    ->keyBy('id');

                foreach ($requests as $request) {
                    $fields = $persistedFields->get($request->getKey());

                    if (! $fields) {
                        continue;
                    }

                    $request->accepted_quantity = $fields->accepted_quantity;
                    $request->cancelled_quantity = $fields->cancelled_quantity;
                    $request->status_id = $fields->status_id;
                }
            }

            $requests
                ->filter(fn (SupplyRequest $request) => $request->getKey() !== null)
                ->loadMissing([
                    'statusItem',
                    'tripAssignments.status',
                    'tripAssignments.deliveryRecord',
                ]);
        }

        return (float) $requests
            ->filter(function (SupplyRequest $request): bool {
                if ($request->accepted_quantity === null) {
                    return false;
                }

                if ($request->relationLoaded('statusItem')
                    && $request->statusItem !== null) {
                    return $request->statusItem->key === 'accepted';
                }

                return $request->status_id === null
                    || $request->statusItem?->key === 'accepted';
            })
            ->sum(function (SupplyRequest $request): float {
                $actual = (float) $request->collected_tonnage;
                $reserved = (float) $request->accepted_quantity
                    - (float) ($request->cancelled_quantity ?? 0);

                return max($reserved, $actual);
            });
    }

    public function capacityReached(): bool
    {
        if ($this->total_capacity_tons === null) {
            return false;
        }

        return $this->remainingCapacityTons() <= 0;
    }

    public function remainingCapacityTons(): ?float
    {
        if ($this->total_capacity_tons === null) {
            return null;
        }

        return max(0, (float) $this->total_capacity_tons - $this->consumedCapacityTons());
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
