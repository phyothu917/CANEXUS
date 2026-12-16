<?php

namespace App\Contracts;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface PaymentInterface extends BaseInterface
{
    public function factoryPaymentsFor(
        array $factoryIds,
        string $search,
        ?string $statusKey
    ): LengthAwarePaginator;

    public function outstandingPayablesFor(
        array $factoryIds,
        ?int $farmerId = null
    ): Collection;

    public function deliveredWeighedTripsFor(array $factoryIds): Collection;

    public function deliveredWeighedRecordsForSupplyRequest(
        array $factoryIds,
        int $supplyRequestId
    ): Collection;

    public function payablesForUpdate(array $payableIds, array $factoryIds): Collection;

    public function lockPaymentForUpdate(int $paymentId): Payment;

    public function createWithAllocations(array $attributes, array $allocations): Payment;

    public function farmerPaymentsFor(int $farmerId): LengthAwarePaginator;

    public function loadFarmerPaymentDetails(Payment $payment): Payment;

    public function farmerOutstandingPayablesFor(
        int $farmerId,
        ?int $supplyRequestId = null
    ): Collection;
}
