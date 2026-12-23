<?php

namespace App\Repositories;

use App\Contracts\DeliveryRecordInterface;
use App\Events\DeliveryRecorded;
use App\Models\DeliveryRecord;
use App\Models\FactoryMembership;
use App\Models\MasterDataItem;
use App\Models\StockTransaction;
use App\Models\TripAssignment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeliveryRecordRepository extends BaseRepository implements DeliveryRecordInterface
{
    public function __construct()
    {
        parent::__construct('DeliveryRecord');
    }

    public function incomingTrips(User $user): Collection
    {
        return $this->tripsWithStatus($user, ['in_transit', 'arrived']);
    }

    public function tripsAwaitingWeighing(User $user): Collection
    {
        return $this->tripsWithStatus($user, 'arrived', withoutDeliveryRecord: true);
    }

    public function markTripArrived(User $user, int $tripAssignmentId): void
    {
        $factoryIds = $this->factoryIdsFor($user);
        abort_if($factoryIds->isEmpty(), 403);

        DB::transaction(function () use ($factoryIds, $tripAssignmentId) {
            $trip = TripAssignment::query()
                ->with('supplyRequest')
                ->lockForUpdate()
                ->findOrFail($tripAssignmentId);

            abort_unless(
                $factoryIds->contains((int) $trip->supplyRequest?->factory_id),
                403
            );
            abort_unless($trip->status?->key === 'in_transit', 409, 'Only in-transit trips can be marked arrived.');
            abort_if($trip->deliveryRecord()->exists(), 409, 'This trip already has a delivery record.');

            $arrivedStatusId = MasterDataItem::query()
                ->where('key', 'arrived')
                ->whereHas('category', fn (Builder $query) => $query
                    ->where('key', 'trip-status'))
                ->value('id');

            abort_if(! $arrivedStatusId, 500, 'Arrived trip status is not configured.');

            $trip->status_change_reason = 'Warehouse confirmed the trip arrived / was collected.';
            $trip->update(['status_id' => $arrivedStatusId]);
        });
    }

    public function recordWeighing(User $user, array $data): DeliveryRecord
    {
        $factoryIds = $this->factoryIdsFor($user);
        abort_if($factoryIds->isEmpty(), 403);

        return DB::transaction(function () use ($user, $data, $factoryIds) {
            $trip = TripAssignment::query()
                ->with('supplyRequest')
                ->lockForUpdate()
                ->findOrFail((int) $data['trip_assignment_id']);

            abort_unless(
                $factoryIds->contains((int) $trip->supplyRequest?->factory_id),
                403
            );
            abort_unless($trip->status?->key === 'arrived', 409, 'Only arrived trips can be weighed.');
            abort_if($trip->deliveryRecord()->exists(), 409, 'This trip already has a delivery record.');

            $grossWeight = (float) $data['gross_weight_tons'];
            $tareWeight = (float) $data['tare_weight_tons'];
            abort_if($grossWeight <= 0 || $tareWeight < 0 || $tareWeight >= $grossWeight, 422);

            $weighedAt = now();
            $netWeight = round($grossWeight - $tareWeight, 2);

            $incomingTypeId = MasterDataItem::query()
                ->where('key', 'incoming_delivery')
                ->where('is_active', true)
                ->whereHas('category', fn (Builder $query) => $query
                    ->where('key', 'stock-transaction-type'))
                ->value('id');

            abort_if(! $incomingTypeId, 500, 'Incoming delivery stock transaction type is not configured.');

            $deliveryRecord = DeliveryRecord::query()->create([
                'trip_assignment_id' => $trip->id,
                'gross_weight_tons' => $grossWeight,
                'tare_weight_tons' => $tareWeight,
                'weighed_at' => $weighedAt,
                'recorded_by' => $user->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $deliveryRecord->weighbridge_ticket_number = sprintf(
                'WB-%s-%06d',
                $weighedAt->format('Ymd'),
                $deliveryRecord->id
            );
            $deliveryRecord->save();

            StockTransaction::query()->create([
                'delivery_record_id' => $deliveryRecord->id,
                'factory_id' => $trip->supplyRequest->factory_id,
                'quantity_tons' => $netWeight,
                'transaction_type_id' => $incomingTypeId,
                'recorded_by' => $user->id,
                'transaction_date' => $weighedAt,
                'notes' => $data['notes'] ?? null,
            ]);

            $deliveredStatusId = MasterDataItem::query()
                ->where('key', 'delivered')
                ->whereHas('category', fn (Builder $query) => $query
                    ->where('key', 'trip-status'))
                ->value('id');

            abort_if(! $deliveredStatusId, 500, 'Delivered trip status is not configured.');

            $trip->status_change_reason = 'Trip marked delivered after warehouse weighing.';
            $trip->update(['status_id' => $deliveredStatusId]);

            $deliveryRecord->refresh();

            $deliveryRecord->load([
                'tripAssignment.supplyRequest',
                'recorder',
                'stockTransaction',
            ]);
            event(new DeliveryRecorded($deliveryRecord));

            return $deliveryRecord;
        });
    }

    public function cancelWeighing(User $user, int $tripAssignmentId): void
    {
        $factoryIds = $this->factoryIdsFor($user);
        abort_if($factoryIds->isEmpty(), 403);

        DB::transaction(function () use ($factoryIds, $tripAssignmentId) {
            $trip = TripAssignment::query()
                ->with(['supplyRequest', 'status'])
                ->lockForUpdate()
                ->findOrFail($tripAssignmentId);

            abort_unless(
                $factoryIds->contains((int) $trip->supplyRequest?->factory_id),
                403
            );
            abort_unless($trip->status?->key === 'delivered', 409, 'Only delivered trips can have their weighing canceled.');

            $deliveryRecord = $trip->deliveryRecord()
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $deliveryRecord->payable()->lockForUpdate()->exists(),
                409,
                'This weighing cannot be canceled because a delivery payable has already been created.'
            );

            $arrivedStatusId = MasterDataItem::query()
                ->where('key', 'arrived')
                ->whereHas('category', fn (Builder $query) => $query
                    ->where('key', 'trip-status'))
                ->value('id');

            abort_if(! $arrivedStatusId, 500, 'Arrived trip status is not configured.');

            $deliveryRecord->stockTransaction()
                ->lockForUpdate()
                ->firstOrFail()
                ->delete();
            $deliveryRecord->delete();

            $trip->returnToArrivedForReweighing($arrivedStatusId);
        });
    }

    private function tripsWithStatus(
        User $user,
        string|array $statusKey,
        bool $withoutDeliveryRecord = false
    ): Collection {
        $factoryIds = $this->factoryIdsFor($user);

        if ($factoryIds->isEmpty()) {
            return collect();
        }

        $query = TripAssignment::query()
            ->with([
                'supplyRequest.farmer',
                'transportTeam',
                'driverTeamMember',
                'vehicle',
                'status',
            ])
            ->whereHas('supplyRequest', fn (Builder $query) => $query
                ->whereIn('factory_id', $factoryIds))
            ->whereHas('status', fn (Builder $query) => $query->whereIn('key', (array) $statusKey))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($withoutDeliveryRecord) {
            $query->whereDoesntHave('deliveryRecord');
        }

        return $query->get();
    }

    public function deliveryRecords(User $user): LengthAwarePaginator
    {
        $factoryIds = $this->factoryIdsFor($user);

        return $this->deliveryRecordsQuery($factoryIds)
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function collectedTripsForFactory(User $user): LengthAwarePaginator
    {
        $factoryIds = $this->factorySideIdsFor($user);

        return TripAssignment::query()
            ->with([
                'supplyRequest.farmer',
                'supplyRequest.township',
                'transportTeam',
                'driverTeamMember',
                'vehicle',
                'status',
            ])
            ->whereHas('supplyRequest', fn (Builder $query) => $query
                ->whereIn('factory_id', $factoryIds))
            ->whereHas('status', fn (Builder $query) => $query
                ->whereIn('key', ['arrived', 'delivered']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function weighingRecordsForFactory(User $user): LengthAwarePaginator
    {
        $factoryIds = $this->factorySideIdsFor($user);

        return $this->deliveryRecordsQuery($factoryIds)
            ->whereHas('tripAssignment.status', fn (Builder $query) => $query
                ->where('key', 'delivered'))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    private function deliveryRecordsQuery(Collection $factoryIds): Builder
    {
        return DeliveryRecord::query()
            ->with([
                'tripAssignment.supplyRequest.farmer',
                'tripAssignment.transportTeam',
                'recorder',
                'stockTransaction',
            ])
            ->whereHas('tripAssignment.supplyRequest', fn (Builder $query) => $query
                ->whereIn('factory_id', $factoryIds));
    }

    public function stockInTransactions(User $user): LengthAwarePaginator
    {
        $factoryIds = $this->stockInFactoryIdsFor($user);

        return StockTransaction::query()
            ->with([
                'deliveryRecord.tripAssignment.supplyRequest.farmer',
                'transactionType',
                'recorder',
            ])
            ->whereIn('factory_id', $factoryIds)
            ->whereHas('transactionType', fn (Builder $query) => $query
                ->where('key', 'incoming_delivery')
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('key', 'stock-transaction-type')))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function stockBalance(User $user): float
    {
        $factoryIds = $this->stockInFactoryIdsFor($user);

        if ($factoryIds->isEmpty()) {
            return 0.0;
        }

        return (float) StockTransaction::query()
            ->whereIn('factory_id', $factoryIds)
            ->sum('quantity_tons');
    }

    private function factoryIdsFor(User $user): Collection
    {
        if ($this->activeRoleName($user) !== 'warehouse') {
            return collect();
        }

        return $user->factoryMemberships()
            ->where('status', FactoryMembership::STATUS_ACTIVE)
            ->whereHas('factory', fn (Builder $query) => $query->where('is_active', true))
            ->pluck('factory_id')
            ->unique()
            ->values();
    }

    private function stockInFactoryIdsFor(User $user): Collection
    {
        return $this->activeRoleName($user) === 'warehouse'
            ? $this->factoryIdsFor($user)
            : $this->factorySideIdsFor($user);
    }

    private function factorySideIdsFor(User $user): Collection
    {
        $roleName = $this->activeRoleName($user);

        if ($roleName === 'factory_account') {
            return $user->factory()
                ->where('is_active', true)
                ->pluck('factories.id');
        }

        if ($roleName === 'factory_manager') {
            return $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn (Builder $query) => $query->where('is_active', true))
                ->pluck('factory_id')
                ->unique()
                ->values();
        }

        return collect();
    }

    private function activeRoleName(User $user): string
    {
        $activeRole = request()->attributes->get('activeRole');

        return strtolower($activeRole?->name ?? $user->role?->name ?? '');
    }
}
