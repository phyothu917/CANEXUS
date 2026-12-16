<?php

namespace App\Repositories;

use App\Contracts\PaymentInterface;
use App\Models\DeliveryPayable;
use App\Models\DeliveryRecord;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentRepository extends BaseRepository implements PaymentInterface
{
    private const RELEASED_PAYMENT_STATUSES = ['cancelled', 'failed', 'refunded'];

    public function __construct()
    {
        parent::__construct('Payment');
    }

    public function factoryPaymentsFor(
        array $factoryIds,
        string $search = '',
        ?string $statusKey = null
    ): LengthAwarePaginator {
        $query = $this->query()
            ->with('proof')
            ->whereIn('factory_id', $factoryIds)
            ->when($statusKey !== null, fn(Builder $query) => $query
                ->whereHas('paymentStatus', fn(Builder $statusQuery) => $statusQuery
                    ->where('key', $statusKey)))
            ->when($search !== '', fn(Builder $query) => $query->where(
                function (Builder $searchQuery) use ($search) {
                    $like = '%' . $search . '%';

                    $searchQuery
                        ->where('transaction_reference', 'like', $like)
                        ->orWhere('provider_name', 'like', $like)
                        ->orWhereHas('farmer', fn(Builder $farmerQuery) => $farmerQuery
                            ->where('first_name', 'like', $like)
                            ->orWhere('middle_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('email', 'like', $like));
                }
            ));

        return $query
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();
    }

    public function outstandingPayablesFor(
        array $factoryIds,
        ?int $farmerId = null
    ): Collection {
        if ($factoryIds === []) {
            return new Collection();
        }

        $query = DeliveryPayable::query()
            ->with([
                'deliveryRecord.tripAssignment.supplyRequest.farmer',
                'deliveryRecord.tripAssignment.supplyRequest.paymentDetails',
            ])
            ->withSum([
                'paymentAllocations as reserved_amount' => fn(Builder $allocationQuery) => $allocationQuery
                    ->whereHas('payment.paymentStatus', fn(Builder $statusQuery) => $statusQuery
                        ->whereNotIn('key', self::RELEASED_PAYMENT_STATUSES)),
            ], 'allocated_amount')
            ->whereHas(
                'deliveryRecord.tripAssignment.supplyRequest',
                fn(Builder $requestQuery) => $requestQuery
                    ->whereIn('factory_id', $factoryIds)
                    ->when($farmerId !== null, fn(Builder $query) => $query
                        ->where('farmer_id', $farmerId))
            )
            ->orderBy('id');

        return $query->get()
            ->filter(fn(DeliveryPayable $payable) => (float) $payable->net_payable
                > (float) ($payable->reserved_amount ?? 0))
            ->values();
    }

    public function deliveredWeighedTripsFor(array $factoryIds): Collection
    {
        if ($factoryIds === []) {
            return new Collection();
        }

        return DeliveryRecord::query()
            ->with([
                'tripAssignment.status',
                'tripAssignment.supplyRequest.farmer',
                'tripAssignment.supplyRequest.paymentDetails',
                'payable' => fn(HasOne $payableQuery) => $payableQuery->withSum([
                    'paymentAllocations as reserved_amount' => fn(Builder $allocationQuery) => $allocationQuery
                        ->whereHas('payment.paymentStatus', fn(Builder $statusQuery) => $statusQuery
                            ->whereNotIn('key', self::RELEASED_PAYMENT_STATUSES)),
                ], 'allocated_amount'),
            ])
            ->whereHas('tripAssignment.supplyRequest', fn(Builder $requestQuery) => $requestQuery
                ->whereIn('factory_id', $factoryIds))
            ->whereHas('tripAssignment.status', fn(Builder $statusQuery) => $statusQuery
                ->where('key', 'delivered'))
            ->orderByDesc('weighed_at')
            ->get();
    }

    public function deliveredWeighedRecordsForSupplyRequest(
        array $factoryIds,
        int $supplyRequestId
    ): Collection {
        if ($factoryIds === []) {
            return new Collection();
        }

        return DeliveryRecord::query()
            ->with([
                'tripAssignment.status',
                'tripAssignment.supplyRequest.factory',
                'tripAssignment.supplyRequest.township.district',
                'payable',
            ])
            ->whereHas('tripAssignment.supplyRequest', fn(Builder $requestQuery) => $requestQuery
                ->whereKey($supplyRequestId)
                ->whereIn('factory_id', $factoryIds))
            ->whereHas('tripAssignment.status', fn(Builder $statusQuery) => $statusQuery
                ->where('key', 'delivered'))
            ->orderBy('weighed_at')
            ->lockForUpdate()
            ->get();
    }

    public function payablesForUpdate(array $payableIds, array $factoryIds): Collection
    {
        if ($payableIds === [] || $factoryIds === []) {
            return new Collection();
        }

        return DeliveryPayable::query()
            ->with([
                'deliveryRecord.tripAssignment.supplyRequest.paymentDetails',
            ])
            ->withSum([
                'paymentAllocations as reserved_amount' => fn(Builder $allocationQuery) => $allocationQuery
                    ->whereHas('payment.paymentStatus', fn(Builder $statusQuery) => $statusQuery
                        ->whereNotIn('key', self::RELEASED_PAYMENT_STATUSES)),
            ], 'allocated_amount')
            ->whereIn('id', $payableIds)
            ->whereHas(
                'deliveryRecord.tripAssignment.supplyRequest',
                fn(Builder $requestQuery) => $requestQuery->whereIn('factory_id', $factoryIds)
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function lockPaymentForUpdate(int $paymentId): Payment
    {
        return Payment::query()
            ->with('paymentStatus')
            ->lockForUpdate()
            ->findOrFail($paymentId);
    }

    public function createWithAllocations(array $attributes, array $allocations): Payment
    {
        $payment = Payment::query()->create($attributes);
        $payment->allocations()->createMany($allocations);

        return $payment;
    }

    public function farmerPaymentsFor(int $farmerId): LengthAwarePaginator
    {
        return Payment::query()
            ->with([
                'factory:id,name',
                'paymentMethod:id,key,value,label',
                'paymentStatus:id,key,value,label',
                'proof',
                'allocations.deliveryPayable.costs',
                'allocations.deliveryPayable.deliveryRecord.tripAssignment.supplyRequest:id,request_number,farm_name_snapshot',
            ])
            ->where('farmer_id', $farmerId)
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();
    }

    public function loadFarmerPaymentDetails(Payment $payment): Payment
    {
        return $payment->load([
            'factory:id,name',
            'paymentMethod:id,key,value,label',
            'paymentStatus:id,key,value,label',
            'proof',
            'allocations.deliveryPayable.costs',
            'allocations.deliveryPayable.deliveryRecord.tripAssignment.supplyRequest:id,request_number,farm_name_snapshot',
        ]);
    }

    public function farmerOutstandingPayablesFor(
        int $farmerId,
        ?int $supplyRequestId = null
    ): Collection {
        return DeliveryPayable::query()
            ->with([
                'deliveryRecord.tripAssignment.supplyRequest.factory:id,name',
                'costs',
            ])
            ->withSum([
                'paymentAllocations as reserved_amount' => fn(Builder $allocationQuery) => $allocationQuery
                    ->whereHas('payment.paymentStatus', fn(Builder $statusQuery) => $statusQuery
                        ->whereNotIn('key', self::RELEASED_PAYMENT_STATUSES)),
            ], 'allocated_amount')
            ->whereHas('deliveryRecord', fn(Builder $deliveryQuery) => $deliveryQuery
                ->whereNotNull('weighed_at')
                ->where('net_weight_tons', '>', 0))
            ->whereHas('deliveryRecord.tripAssignment.status', fn(Builder $statusQuery) => $statusQuery
                ->where('key', 'delivered'))
            ->whereHas('deliveryRecord.tripAssignment.supplyRequest', fn(Builder $requestQuery) => $requestQuery
                ->where('farmer_id', $farmerId)
                ->when($supplyRequestId !== null, fn(Builder $query) => $query
                    ->whereKey($supplyRequestId))
                ->whereHas('statusItem', fn(Builder $statusQuery) => $statusQuery
                    ->where('key', 'accepted')))
            ->orderBy('id')
            ->get()
            ->filter(fn(DeliveryPayable $payable) => (float) $payable->net_payable
                > (float) ($payable->reserved_amount ?? 0))
            ->values();
    }
}
