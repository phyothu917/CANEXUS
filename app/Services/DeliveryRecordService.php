<?php

namespace App\Services;

use App\Contracts\DeliveryRecordInterface;
use App\Models\DeliveryRecord;
use App\Models\SupplyRequest;
use App\Models\TripAssignment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DeliveryRecordService extends Common
{
    public function __construct(protected DeliveryRecordInterface $deliveryRecords)
    {
        parent::__construct($deliveryRecords);
    }

    public function incomingTrips(User $user): Collection
    {
        return $this->deliveryRecords->incomingTrips($user);
    }

    public function tripsAwaitingWeighing(User $user): Collection
    {
        return $this->deliveryRecords->tripsAwaitingWeighing($user);
    }

    public function markTripArrived(User $user, int $tripAssignmentId): void
    {
        $this->deliveryRecords->markTripArrived($user, $tripAssignmentId);
    }

    public function recordWeighing(User $user, array $data): DeliveryRecord
    {
        $supplyRequestId = TripAssignment::query()
            ->whereKey((int) $data['trip_assignment_id'])
            ->value('supply_request_id');
        abort_unless($supplyRequestId, 404);

        return DB::transaction(function () use ($user, $data, $supplyRequestId) {
            $supplyRequest = SupplyRequest::query()
                ->lockForUpdate()
                ->findOrFail((int) $supplyRequestId);
            $trip = TripAssignment::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['trip_assignment_id']);
            abort_unless((int) $trip->supply_request_id === (int) $supplyRequest->id, 409);

            $netWeight = round(
                (float) $data['gross_weight_tons'] - (float) $data['tare_weight_tons'],
                2
            );

            return $this->deliveryRecords->recordWeighing($user, $data);
        });
    }

    public function cancelWeighing(User $user, int $tripAssignmentId): void
    {
        $supplyRequestId = TripAssignment::query()
            ->whereKey($tripAssignmentId)
            ->value('supply_request_id');
        abort_unless($supplyRequestId, 404);

        DB::transaction(function () use ($user, $tripAssignmentId, $supplyRequestId) {
            $supplyRequest = SupplyRequest::query()
                ->lockForUpdate()
                ->findOrFail((int) $supplyRequestId);
            TripAssignment::query()
                ->lockForUpdate()
                ->findOrFail($tripAssignmentId);

            abort_if(
                (float) ($supplyRequest->cancelled_quantity ?? 0) > 0,
                409,
                'This weighing cannot be canceled after the Factory has cancelled the remaining supply quantity.'
            );

            $this->deliveryRecords->cancelWeighing($user, $tripAssignmentId);
        });
    }

    public function deliveryRecords(User $user): LengthAwarePaginator
    {
        return $this->deliveryRecords->deliveryRecords($user);
    }

    public function getIndexData(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        return [
            'records' => $this->deliveryRecords($user),
            'stockBalance' => $this->stockBalance($user),
        ];
    }

    public function stockInTransactions(User $user): LengthAwarePaginator
    {
        return $this->deliveryRecords->stockInTransactions($user);
    }

    public function collectedTripsForFactory(User $user): LengthAwarePaginator
    {
        return $this->deliveryRecords->collectedTripsForFactory($user);
    }

    public function weighingRecordsForFactory(User $user): LengthAwarePaginator
    {
        return $this->deliveryRecords->weighingRecordsForFactory($user);
    }

    public function stockBalance(User $user): float
    {
        return $this->deliveryRecords->stockBalance($user);
    }
}
