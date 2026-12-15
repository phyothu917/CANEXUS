<?php

namespace App\Contracts;

use App\Models\DeliveryRecord;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface DeliveryRecordInterface extends BaseInterface
{
    public function incomingTrips(User $user): Collection;

    public function tripsAwaitingWeighing(User $user): Collection;

    public function markTripArrived(User $user, int $tripAssignmentId): void;

    public function recordWeighing(User $user, array $data): DeliveryRecord;

    public function cancelWeighing(User $user, int $tripAssignmentId): void;

    public function deliveryRecords(User $user): LengthAwarePaginator;

    public function stockInTransactions(User $user): LengthAwarePaginator;

    public function collectedTripsForFactory(User $user): LengthAwarePaginator;

    public function weighingRecordsForFactory(User $user): LengthAwarePaginator;

    public function stockBalance(User $user): float;
}
