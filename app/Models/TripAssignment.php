<?php

namespace App\Models;

use App\Events\TripAssigned;
use App\Events\TripStatusChanged;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TripAssignment extends BaseModel
{
    public const CURRENTLY_IN_USE_STATUSES = ['in_transit', 'arrived'];

    public ?string $status_change_reason = null;
    private bool $allowWeighingCancellationTransition = false;

    public function scopeCurrentlyInUse(Builder $query): Builder
    {
        return $query->whereHas('status', fn (Builder $statusQuery) => $statusQuery
            ->whereIn('key', self::CURRENTLY_IN_USE_STATUSES));
    }

    public function scopeInTransit(Builder $query): Builder
    {
        return $query->whereHas('status', fn (Builder $statusQuery) => $statusQuery
            ->where('key', 'in_transit'));
    }

    public function returnToArrivedForReweighing(int $arrivedStatusId): void
    {
        $this->status_change_reason = 'Warehouse canceled the weighing; the trip is available for reweighing.';
        $this->allowWeighingCancellationTransition = true;

        try {
            $this->update(['status_id' => $arrivedStatusId]);
        } finally {
            $this->allowWeighingCancellationTransition = false;
        }
    }

    public static function transitionScheduledTripsToInTransit(): int
    {
        $assignedStatusId = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'trip-status'))
            ->where('key', 'assigned')
            ->value('id');

        $inTransitStatusId = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'trip-status'))
            ->where('key', 'in_transit')
            ->value('id');

        if (! $assignedStatusId || ! $inTransitStatusId) {
            return 0;
        }

        $trips = static::query()
            ->where('status_id', $assignedStatusId)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($trips as $trip) {
            $trip->status_change_reason = 'Automatically changed to In Transit when the scheduled time arrived.';
            $trip->update(['status_id' => $inTransitStatusId]);
        }

        return $trips->count();
    }

    protected static function booted(): void
    {
        parent::booted();

        static::creating(function (TripAssignment $trip) {
            if (!$trip->assigned_by) {
                $trip->assigned_by = Auth::id();
            }

            if (!$trip->trip_number) {
                $trip->trip_number = ((int) TripAssignment::query()->max('trip_number')) + 1;
            }

            if (!$trip->trip_code) {
                $date = $trip->scheduled_at
                    ? $trip->scheduled_at->format('Y-m-d')
                    : now()->format('Y-m-d');

                do {
                    $trip->trip_code = 'TRIP-' . str_replace('-', '', $date) . '-' . strtoupper(Str::random(6));
                } while (TripAssignment::query()->where('trip_code', $trip->trip_code)->exists());
            }

            if (!$trip->status_id) {
                $trip->status_id = MasterDataItem::query()
                    ->whereHas('category', fn ($query) => $query->where('key', 'trip-status'))
                    ->where('key', 'assigned')
                    ->value('id');
            }
        });

        static::created(function (TripAssignment $trip) {
            $trip->statusHistory()->create([
                'previous_status_id' => null,
                'new_status_id' => $trip->status_id,
                'changed_by' => Auth::id(),
                'reason' => $trip->notes ?: 'Trip assigned.',
            ]);
            event(new TripAssigned($trip));
        });

        static::updated(function (TripAssignment $trip) {
            if (!$trip->wasChanged('status_id')) {
                return;
            }

            $trip->statusHistory()->create([
                'previous_status_id' => $trip->getOriginal('status_id'),
                'new_status_id' => $trip->status_id,
                'changed_by' => Auth::id(),
                'reason' => $trip->status_change_reason
                    ?? request()->input('reason'),
            ]);
            event(new TripStatusChanged(
                $trip,
                (string) $trip->status()->value('key')
            ));
        });

        static::updating(function (TripAssignment $trip) {
            if (!$trip->isDirty('status_id')) {
                return;
            }

            $previousStatus = MasterDataItem::query()->find($trip->getOriginal('status_id'));
            $newStatus = MasterDataItem::query()->find($trip->status_id);

            $allowed = [
                'pending' => ['assigned', 'cancelled'],
                'assigned' => ['in_transit', 'cancelled'],
                'in_transit' => ['arrived', 'failed', 'cancelled'],
                'arrived' => ['delivered', 'failed', 'cancelled'],
                'delivered' => [],
                'failed' => ['assigned', 'cancelled'],
                'cancelled' => [],
            ];

            $previousKey = $previousStatus?->key;
            $newKey = $newStatus?->key;

            if (
                $previousKey === 'arrived'
                && $newKey === 'delivered'
                && ! $trip->deliveryRecord()->exists()
            ) {
                throw ValidationException::withMessages([
                    'status_id' => 'A trip must be weighed before it can be marked delivered.',
                ]);
            }

            $isWeighingCancellation = $trip->allowWeighingCancellationTransition
                && $previousKey === 'delivered'
                && $newKey === 'arrived';

            if (
                !$newKey
                || (
                    !$isWeighingCancellation
                    && !in_array($newKey, $allowed[$previousKey] ?? [], true)
                )
            ) {
                throw ValidationException::withMessages([
                    'status_id' => 'This trip status transition is not allowed.',
                ]);
            }
        });
    }

    protected $fillable = [
        'supply_request_id',
        'transport_team_id',
        'driver_team_member_id',
        'vehicle_id',
        'trip_number',
        'trip_code',
        'scheduled_at',
        'planned_tonnage',
        'status_id',
        'assigned_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'trip_number' => 'integer',
            'scheduled_at' => 'datetime',
            'planned_tonnage' => 'decimal:2',
        ];
    }

    public function supplyRequest(): BelongsTo
    {
        return $this->belongsTo(SupplyRequest::class);
    }

    public function transportTeam(): BelongsTo
    {
        return $this->belongsTo(TransportTeam::class);
    }

    public function driverTeamMember(): BelongsTo
    {
        return $this->belongsTo(
            TransportTeamMember::class,
            'driver_team_member_id'
        );
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function deliveryRecord(): HasOne
    {
        return $this->hasOne(DeliveryRecord::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(TripStatusHistory::class);
    }
}
