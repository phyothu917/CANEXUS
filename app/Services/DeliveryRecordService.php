<?php

namespace App\Services;

use App\Contracts\DeliveryRecordInterface;
use App\Models\DeliveryRecord;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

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
        return $this->deliveryRecords->recordWeighing($user, $data);
    }

    public function cancelWeighing(User $user, int $tripAssignmentId): void
    {
        $this->deliveryRecords->cancelWeighing($user, $tripAssignmentId);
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
