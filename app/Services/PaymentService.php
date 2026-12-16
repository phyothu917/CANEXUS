<?php

namespace App\Services;

use App\Contracts\PaymentInterface;
use App\Events\FarmerPaymentRecorded;
use App\Events\FarmerPaymentStatusChanged;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\DeliveryRecord;
use App\Models\SupplyRequestPaymentDetail;
use App\Models\User;
use App\Support\PaymentAccess;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentService extends Common
{
    private const METHOD_KEYS = ['cash', 'bank-transfer', 'mobile-wallet'];

    private const STATUS_KEYS = ['pending', 'paid'];

    private readonly PaymentInterface $paymentRepository;

    public function __construct(
        PaymentInterface $repository,
        private readonly PaymentAccess $access,
        private readonly DeliveryPayableCalculationService $payableCalculator
    ) {
        parent::__construct($repository);
        $this->paymentRepository = $repository;
    }

    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        $user = Auth::user();
        $status = request()->query('status');

        return $this->paymentRepository->factoryPaymentsFor(
            $user instanceof User ? $this->access->factoryIdsFor($user) : [],
            is_string(request()->query('search'))
                ? trim(request()->query('search'))
                : '',
            is_string($status) && $status !== '' ? $status : null
        );
    }

    public function getIndexData(): array
    {
        $user = Auth::user();
        $factoryIds = $user instanceof User
            ? $this->access->factoryIdsFor($user)
            : [];
        $deliveryRecords = $this->paymentRepository->deliveredWeighedTripsFor($factoryIds);
        $payables = new Collection(
            $deliveryRecords->map(fn ($deliveryRecord) => $deliveryRecord->payable)
                ->filter()
                ->values()
                ->all()
        );
        $payables = $this->withRemainingAmounts($payables);
        $outstandingPayables = $payables
            ->filter(fn ($payable) => $this->amountInCents($payable->remaining_amount) > 0)
            ->values();
        $outstandingTotals = $outstandingPayables
            ->groupBy('currency')
            ->map(fn (Collection $currencyPayables) => $this->formatCents(
                $currencyPayables->sum(fn ($payable) => $this->amountInCents($payable->remaining_amount))
            ));
        $outstandingSupplyRequestCount = $outstandingPayables
            ->map(fn ($payable) => $payable
                ->deliveryRecord?->tripAssignment?->supplyRequest?->id)
            ->filter()
            ->unique()
            ->count();
        $supplyRequestCount = $deliveryRecords
            ->map(fn ($deliveryRecord) => $deliveryRecord->tripAssignment?->supplyRequest?->id)
            ->filter()
            ->unique()
            ->count();
        $paymentMethods = $this->activePaymentMethods();

        return [
            'supplyRequestCount' => $supplyRequestCount,
            'outstandingSupplyRequestCount' => $outstandingSupplyRequestCount,
            'outstandingTotals' => $outstandingTotals,
            'supplyRequestRows' => $this->supplyRequestPaymentRows($deliveryRecords, $paymentMethods),
            'paymentMethods' => $paymentMethods,
            'paymentStatuses' => $this->activePaymentStatuses(),
        ];
    }

    public function getFormData(): array
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $this->access->canManageAny($user), 403);

        $factories = $this->access->factoriesFor($user);
        $factoryIds = array_map('intval', $factories->modelKeys());
        $requestedFactoryId = request()->query('factory_id');
        if ($requestedFactoryId !== null && $requestedFactoryId !== '' && ! is_scalar($requestedFactoryId)) {
            abort(404);
        }
        $factoryId = $requestedFactoryId !== null && $requestedFactoryId !== ''
            ? filter_var($requestedFactoryId, FILTER_VALIDATE_INT)
            : ($factories->count() === 1 ? (int) $factories->first()->id : null);

        if ($factoryId === false) {
            abort(404);
        }

        if ($factoryId !== null && ! in_array($factoryId, $factoryIds, true)) {
            abort(403);
        }

        $factoryPayables = $factoryId === null
            ? new Collection()
            : $this->paymentRepository->outstandingPayablesFor([$factoryId]);
        $farmers = $this->farmersWithOutstandingPayables($factoryPayables);
        $requestedFarmerId = request()->query('farmer_id');
        if ($requestedFarmerId !== null && $requestedFarmerId !== '' && ! is_scalar($requestedFarmerId)) {
            abort(404);
        }
        $farmerId = $requestedFarmerId !== null && $requestedFarmerId !== ''
            ? filter_var($requestedFarmerId, FILTER_VALIDATE_INT)
            : null;

        if ($farmerId === false) {
            abort(404);
        }

        if ($farmerId !== null && ! $farmers->contains('id', $farmerId)) {
            abort(404);
        }

        $payables = $farmerId === null
            ? new Collection()
            : $factoryPayables->filter(fn ($payable) => (int) $payable
                ->deliveryRecord?->tripAssignment?->supplyRequest?->farmer_id === $farmerId)
                ->values();
        $payables = $this->withRemainingAmounts($payables);

        $selectedPayableIds = $this->selectedPayableIds($payables);

        $paymentMethods = $this->activePaymentMethods();
        $paymentStatuses = $this->activePaymentStatuses();
        $preferredMethodKey = $this->preferredMethodKey($payables);

        if ($preferredMethodKey !== null && ! $paymentMethods->contains('key', $preferredMethodKey)) {
            $preferredMethodKey = null;
        }

        return [
            'factories' => $factories,
            'farmers' => $farmers,
            'selectedFactoryId' => $factoryId,
            'selectedFarmerId' => $farmerId,
            'defaultSelectedPayableIds' => array_map('strval', $selectedPayableIds),
            'payables' => $payables,
            'paymentMethods' => $paymentMethods,
            'paymentStatuses' => $paymentStatuses,
            'preferredMethodKey' => $preferredMethodKey,
        ];
    }

    public function myPaymentsFor(User $farmer): LengthAwarePaginator
    {
        return $this->paymentRepository->farmerPaymentsFor((int) $farmer->id);
    }

    public function pendingFarmerPaymentsFor(User $farmer): SupportCollection
    {
        return $this->paymentRepository
            ->farmerOutstandingPayablesFor((int) $farmer->id)
            ->groupBy(fn ($payable) => (string) $payable->deliveryRecord?->tripAssignment?->supply_request_id)
            ->map(fn (SupportCollection $payables): array => $this->pendingFarmerPaymentSummary($payables))
            ->values();
    }

    public function pendingFarmerPaymentDetailsFor(User $farmer, int $supplyRequestId): array
    {
        $payables = $this->paymentRepository
            ->farmerOutstandingPayablesFor((int) $farmer->id, $supplyRequestId);

        abort_if($payables->isEmpty(), 404);

        return $this->pendingFarmerPaymentSummary($payables);
    }

    public function farmerPaymentDetailsFor(User $farmer, Payment $payment): Payment
    {
        abort_unless((int) $payment->farmer_id === (int) $farmer->id, 404);

        return $this->paymentRepository->loadFarmerPaymentDetails($payment);
    }

    public function preparePayablesForSupplyRequest(int $supplyRequestId): int
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $factoryIds = $this->access->factoryIdsFor($user);

        return DB::transaction(function () use ($factoryIds, $supplyRequestId, $user): int {
            $deliveryRecords = $this->paymentRepository
                ->deliveredWeighedRecordsForSupplyRequest($factoryIds, $supplyRequestId);

            if ($deliveryRecords->isEmpty()) {
                abort(404);
            }

            $createdCount = 0;
            foreach ($deliveryRecords as $deliveryRecord) {
                if (! $deliveryRecord instanceof DeliveryRecord || $deliveryRecord->payable) {
                    continue;
                }

                $this->payableCalculator->createFor($deliveryRecord, $user);
                $createdCount++;
            }

            return $createdCount;
        });
    }

    public function markPendingPaymentPaid(Payment $payment): Payment
    {
        return $this->changePendingPaymentStatus($payment, 'paid');
    }

    public function cancelPendingPayment(Payment $payment): Payment
    {
        return $this->changePendingPaymentStatus($payment, 'cancelled');
    }

    public function recordPayment(array $data): Payment
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $payableIds = array_values(array_unique(array_map(
            'intval',
            $data['selected_payables'] ?? []
        )));

        if ($payableIds === []) {
            throw ValidationException::withMessages([
                'selected_payables' => 'Select at least one outstanding delivery.',
            ]);
        }

        $factoryIds = $this->access->factoryIdsFor($user);
        $proofFile = $data['proof'] ?? null;
        $storedProofPath = null;

        try {
            $payment = DB::transaction(function () use (
                $data,
                $factoryIds,
                $payableIds,
                $user,
                $proofFile,
                &$storedProofPath
            ) {
                $payables = $this->paymentRepository->payablesForUpdate($payableIds, $factoryIds);

                if ($payables->count() !== count($payableIds)) {
                    throw ValidationException::withMessages([
                        'selected_payables' => 'One or more selected deliveries are no longer available.',
                    ]);
                }

                $firstPayable = $payables->first();
                $firstRequest = $firstPayable?->deliveryRecord?->tripAssignment?->supplyRequest;

                if (! $firstRequest) {
                    throw ValidationException::withMessages([
                        'selected_payables' => 'A selected delivery is missing its supply request.',
                    ]);
                }

                $factoryId = (int) $firstRequest->factory_id;
                $farmerId = (int) $firstRequest->farmer_id;
                $currency = (string) $firstPayable->currency;
                $allocations = [];
                $totalCents = 0;

                foreach ($payables as $payable) {
                    $supplyRequest = $payable->deliveryRecord?->tripAssignment?->supplyRequest;

                    if (
                        ! $supplyRequest
                        || (int) $supplyRequest->factory_id !== $factoryId
                        || (int) $supplyRequest->farmer_id !== $farmerId
                    ) {
                        throw ValidationException::withMessages([
                            'selected_payables' => 'A payment can only cover deliveries for one farmer and factory.',
                        ]);
                    }

                    if ((string) $payable->currency !== $currency) {
                        throw ValidationException::withMessages([
                            'selected_payables' => 'A payment cannot combine deliveries with different currencies.',
                        ]);
                    }

                    $amount = $data['allocated_amounts'][$payable->id] ?? null;

                    if (! is_numeric($amount) || (float) $amount <= 0) {
                        throw ValidationException::withMessages([
                            "allocated_amounts.{$payable->id}" => 'Enter a positive allocation amount.',
                        ]);
                    }

                    $amountCents = $this->amountInCents($amount);
                    $remainingCents = $this->amountInCents($payable->net_payable)
                        - $this->amountInCents($payable->reserved_amount ?? 0);

                    if ($amountCents > $remainingCents) {
                        throw ValidationException::withMessages([
                            "allocated_amounts.{$payable->id}" => "The allocation exceeds this delivery's outstanding amount.",
                        ]);
                    }

                    $allocations[] = [
                        'delivery_payable_id' => (int) $payable->id,
                        'allocated_amount' => $this->formatCents($amountCents),
                    ];
                    $totalCents += $amountCents;
                }

                if (! $this->access->canManageFactory($user, $factoryId)) {
                    abort(403);
                }

                $methodKey = (string) ($data['payment_method_key'] ?? '');
                $statusKey = (string) ($data['payment_status_key'] ?? '');

                if (! in_array($methodKey, self::METHOD_KEYS, true)) {
                    throw ValidationException::withMessages([
                        'payment_method_key' => 'Choose a supported manual payment method.',
                    ]);
                }

                if (! in_array($statusKey, self::STATUS_KEYS, true)) {
                    throw ValidationException::withMessages([
                        'payment_status_key' => 'Choose Pending or Paid.',
                    ]);
                }

                $method = $this->masterDataItem('payment-method', $methodKey);
                $status = $this->masterDataItem('payment-status', $statusKey);
                $preferredDetails = $this->preferredDetailsFor($payables, $methodKey);

                $payment = $this->paymentRepository->createWithAllocations([
                    'factory_id' => $factoryId,
                    'farmer_id' => $farmerId,
                    'payment_method_id' => $method->id,
                    'payment_status_id' => $status->id,
                    'payment_method_snapshot' => $method->value ?: $method->label,
                    'amount' => $this->formatCents($totalCents),
                    'currency' => $currency,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'paid_at' => $statusKey === 'paid'
                        ? ($data['paid_at'] ?? now())
                        : null,
                    'recorded_by' => (int) $user->id,
                    'provider_name' => $this->snapshotText($preferredDetails?->provider_name, 100),
                    'account_holder_name' => $this->snapshotText($preferredDetails?->account_holder_name, 150),
                    'account_number' => $this->maskedAccountNumber($preferredDetails?->account_number),
                    'destination_information' => $preferredDetails
                        ? 'Farmer payment preference on file.'
                        : null,
                    'notes' => $data['notes'] ?? null,
                ], $allocations);

                if ($proofFile instanceof UploadedFile) {
                    $storedProofPath = $proofFile->store('payment-proofs', 'private');

                    if (! $storedProofPath) {
                        throw new \RuntimeException('Unable to store the payment proof image.');
                    }

                    $payment->proof()->create([
                        'url' => $storedProofPath,
                        'original_filename' => mb_substr($proofFile->getClientOriginalName(), 0, 255),
                        'mime_type' => $proofFile->getMimeType() ?? 'application/octet-stream',
                        'size' => $proofFile->getSize(),
                        'uploaded_at' => now(),
                    ]);
                }

                event(new FarmerPaymentRecorded($payment));

                return $payment;
            });
        } catch (Throwable $exception) {
            if ($storedProofPath !== null) {
                Storage::disk('private')->delete($storedProofPath);
            }

            throw $exception;
        }

        return $payment->load([
            'factory:id,name',
            'farmer:id,first_name,middle_name,last_name,email',
            'paymentMethod:id,key,value,label',
            'paymentStatus:id,key,value,label',
            'proof',
            'allocations.deliveryPayable.deliveryRecord.tripAssignment.supplyRequest',
        ]);
    }

    private function farmersWithOutstandingPayables(Collection $payables): Collection
    {
        return $payables
            ->map(fn ($payable) => $payable
                ->deliveryRecord?->tripAssignment?->supplyRequest?->farmer)
            ->filter()
            ->unique('id')
            ->sortBy(fn (User $farmer) => $farmer->name)
            ->values();
    }

    private function supplyRequestPaymentRows(
        Collection $deliveryRecords,
        Collection $paymentMethods
    ): array
    {
        $rows = [];

        foreach ($deliveryRecords as $deliveryRecord) {
            $supplyRequest = $deliveryRecord->tripAssignment?->supplyRequest;

            if (! $supplyRequest) {
                throw new \LogicException('A delivered weighing record is missing its supply request.');
            }

            $payable = $deliveryRecord->payable;
            $key = (string) $supplyRequest->id;

            if (! isset($rows[$key])) {
                $rows[$key] = [
                    'supplyRequest' => $supplyRequest,
                    'currency' => $payable?->currency,
                    'deliveryCount' => 0,
                    'deliveredWeightTons' => 0.0,
                    'latestWeighedAt' => null,
                    'netPayableCents' => 0,
                    'allocatedCents' => 0,
                    'outstandingCents' => 0,
                    'payableIds' => [],
                    'hasUncalculatedDeliveries' => false,
                    'paymentItems' => [],
                ];
            }

            $rows[$key]['deliveryCount']++;
            $rows[$key]['deliveredWeightTons'] += (float) $deliveryRecord->net_weight_tons;
            if (
                $deliveryRecord->weighed_at
                && (
                    ! $rows[$key]['latestWeighedAt']
                    || $deliveryRecord->weighed_at->greaterThan($rows[$key]['latestWeighedAt'])
                )
            ) {
                $rows[$key]['latestWeighedAt'] = $deliveryRecord->weighed_at;
            }

            if (! $payable) {
                $rows[$key]['hasUncalculatedDeliveries'] = true;
                continue;
            }

            $rows[$key]['currency'] ??= $payable->currency;
            if ($rows[$key]['currency'] !== $payable->currency) {
                throw new \LogicException('A supply request has delivery payables with different currencies.');
            }

            $netPayableCents = $this->amountInCents($payable->net_payable);
            $allocatedCents = $this->amountInCents($payable->reserved_amount ?? 0);
            $outstandingCents = max(0, $netPayableCents - $allocatedCents);

            $rows[$key]['netPayableCents'] += $netPayableCents;
            $rows[$key]['allocatedCents'] += $allocatedCents;
            $rows[$key]['outstandingCents'] += $outstandingCents;

            if ($outstandingCents > 0) {
                $rows[$key]['payableIds'][] = (int) $payable->id;
                $rows[$key]['paymentItems'][] = [
                    'id' => (int) $payable->id,
                    'remainingAmount' => $this->formatCents($outstandingCents),
                ];
            }
        }

        return array_values(array_map(function (array $row) use ($paymentMethods): array {
            $preferredDetails = $row['supplyRequest']->paymentDetails;
            $preferredMethodKey = $preferredDetails instanceof SupplyRequestPaymentDetail
                ? $this->paymentMethodKeyFor($preferredDetails->method_type)
                : null;
            $preferredMethod = $paymentMethods->firstWhere('key', $preferredMethodKey);
            $preferredMethodLabel = $preferredMethod?->value
                ?: $preferredMethod?->label
                ?: match ($preferredMethodKey) {
                    'cash' => 'Cash',
                    'bank-transfer' => 'Bank transfer',
                    'mobile-wallet' => 'Mobile wallet',
                    default => null,
                };
            $showAccountDetails = in_array($preferredMethodKey, ['bank-transfer', 'mobile-wallet'], true);
            $row['netPayable'] = $row['currency'] === null
                ? null
                : $this->formatCents($row['netPayableCents']);
            $row['allocated'] = $row['currency'] === null
                ? null
                : $this->formatCents($row['allocatedCents']);
            $row['outstanding'] = $row['currency'] === null
                ? null
                : $this->formatCents($row['outstandingCents']);
            $row['modalData'] = [
                'supplyRequestId' => (int) $row['supplyRequest']->id,
                'requestNumber' => $row['supplyRequest']->request_number,
                'farmerName' => $row['supplyRequest']->farmer?->name ?? 'Farmer',
                'currency' => $row['currency'],
                'paymentItems' => $row['paymentItems'],
                'preferredMethodKey' => $preferredMethodKey,
                'preferredMethodLabel' => $preferredMethodLabel,
                'accountHolderName' => $showAccountDetails ? $preferredDetails?->account_holder_name : null,
                'accountNumber' => $showAccountDetails ? $preferredDetails?->account_number : null,
                'needsCalculation' => $row['hasUncalculatedDeliveries'],
                'deliveredWeightTons' => round($row['deliveredWeightTons'], 2),
            ];

            return $row;
        }, $rows));
    }

    private function activePaymentMethods(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query
                ->where('key', 'payment-method')
                ->where('is_active', true))
            ->whereIn('key', self::METHOD_KEYS)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function activePaymentStatuses(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query
                ->where('key', 'payment-status')
                ->where('is_active', true))
            ->whereIn('key', self::STATUS_KEYS)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function selectedPayableIds(Collection $payables): array
    {
        $requestedIds = request()->query('payable_ids');
        $requestedId = request()->query('payable_id');

        if ($requestedIds !== null && $requestedId !== null) {
            abort(404);
        }

        if ($requestedIds !== null) {
            if (! is_array($requestedIds)) {
                abort(404);
            }

            $ids = [];
            foreach ($requestedIds as $requestedId) {
                if (! is_scalar($requestedId)) {
                    abort(404);
                }

                $id = filter_var($requestedId, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    abort(404);
                }

                $ids[] = $id;
            }
        } elseif ($requestedId !== null && $requestedId !== '') {
            if (! is_scalar($requestedId)) {
                abort(404);
            }

            $id = filter_var($requestedId, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                abort(404);
            }

            $ids = [$id];
        } else {
            $ids = [];
        }

        $ids = array_values(array_unique($ids));
        $availableIds = array_map('intval', $payables->modelKeys());
        if (array_diff($ids, $availableIds) !== []) {
            abort(404);
        }

        return $ids;
    }

    private function withRemainingAmounts(Collection $payables): Collection
    {
        foreach ($payables as $payable) {
            $payable->setAttribute(
                'remaining_amount',
                $this->formatCents(
                    max(
                        0,
                        $this->amountInCents($payable->net_payable)
                            - $this->amountInCents($payable->reserved_amount ?? 0)
                    )
                )
            );
        }

        return $payables;
    }

    private function preferredMethodKey(Collection $payables): ?string
    {
        $details = $this->paymentPreferencesFor($payables);

        if ($details->count() !== $this->supplyRequestCount($payables)) {
            return null;
        }

        $signatures = $details
            ->map(fn (SupplyRequestPaymentDetail $item) => $this->preferenceSignature($item))
            ->unique();

        return $signatures->count() === 1
            ? $this->paymentMethodKeyFor($details->first()->method_type)
            : null;
    }

    private function preferredDetailsFor(
        Collection $payables,
        string $paymentMethodKey
    ): ?SupplyRequestPaymentDetail {
        $preferences = $this->paymentPreferencesFor($payables);

        if ($preferences->count() !== $this->supplyRequestCount($payables)) {
            return null;
        }

        $details = $preferences
            ->filter(fn (SupplyRequestPaymentDetail $item) => $this->paymentMethodKeyFor($item->method_type) === $paymentMethodKey);

        return $details->count() === $preferences->count()
            && $details->map(fn (SupplyRequestPaymentDetail $item) => $this->preferenceSignature($item))
                ->unique()
                ->count() === 1
                ? $details->first()
                : null;
    }

    private function paymentPreferencesFor(Collection $payables): SupportCollection
    {
        return $payables
            ->map(fn ($payable) => $payable
                ->deliveryRecord?->tripAssignment?->supplyRequest?->paymentDetails)
            ->filter(fn ($details) => $details instanceof SupplyRequestPaymentDetail
                && $this->paymentMethodKeyFor($details->method_type) !== null)
            ->unique('id')
            ->values();
    }

    private function supplyRequestCount(Collection $payables): int
    {
        return $payables
            ->map(fn ($payable) => $payable
                ->deliveryRecord?->tripAssignment?->supplyRequest)
            ->filter()
            ->unique('id')
            ->count();
    }

    private function preferenceSignature(SupplyRequestPaymentDetail $details): string
    {
        return hash('sha256', implode("\0", [
            $details->method_type,
            (string) $details->provider_name,
            (string) $details->account_holder_name,
            (string) $details->account_number,
        ]));
    }

    private function paymentMethodKeyFor(string $methodType): ?string
    {
        return match ($methodType) {
            SupplyRequestPaymentDetail::METHOD_CASH => 'cash',
            SupplyRequestPaymentDetail::METHOD_BANK_TRANSFER => 'bank-transfer',
            SupplyRequestPaymentDetail::METHOD_MOBILE_WALLET => 'mobile-wallet',
            default => null,
        };
    }

    private function masterDataItem(string $categoryKey, string $itemKey): MasterDataItem
    {
        $item = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query
                ->where('key', $categoryKey)
                ->where('is_active', true))
            ->where('key', $itemKey)
            ->where('is_active', true)
            ->first();

        if (! $item) {
            throw ValidationException::withMessages([
                ($categoryKey === 'payment-method' ? 'payment_method_key' : 'payment_status_key')
                    => 'The selected payment option is no longer available.',
            ]);
        }

        return $item;
    }

    private function changePendingPaymentStatus(Payment $payment, string $statusKey): Payment
    {
        $user = Auth::user();
        abort_unless(
            $user instanceof User && $this->access->canManageFactory($user, (int) $payment->factory_id),
            403
        );

        return DB::transaction(function () use ($payment, $statusKey) {
            $lockedPayment = $this->paymentRepository
                ->lockPaymentForUpdate((int) $payment->id);

            if ($lockedPayment->paymentStatus?->key !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'Only pending payments can be updated.',
                ]);
            }

            $status = $this->masterDataItem('payment-status', $statusKey);
            $lockedPayment->update([
                'payment_status_id' => $status->id,
                'paid_at' => $statusKey === 'paid' ? now() : null,
            ]);
            event(new FarmerPaymentStatusChanged($lockedPayment, $statusKey));

            return $lockedPayment->load([
                'factory:id,name',
                'farmer:id,first_name,middle_name,last_name,email',
                'paymentMethod:id,key,value,label',
                'paymentStatus:id,key,value,label',
                'recorder:id,first_name,middle_name,last_name,email',
                'allocations.deliveryPayable.deliveryRecord.tripAssignment.supplyRequest',
            ]);
        });
    }

    private function maskedAccountNumber(?string $accountNumber): ?string
    {
        if ($accountNumber === null || trim($accountNumber) === '') {
            return null;
        }

        $normalized = preg_replace('/\s+/', '', $accountNumber);

        return '****' . substr($normalized, -4);
    }

    private function snapshotText(?string $value, int $maxLength): ?string
    {
        return $value !== null && mb_strlen($value) <= $maxLength ? $value : null;
    }

    private function pendingFarmerPaymentSummary(SupportCollection $payables): array
    {
        $firstPayable = $payables->first();
        $supplyRequest = $firstPayable?->deliveryRecord?->tripAssignment?->supplyRequest;

        if (! $supplyRequest || ! $firstPayable) {
            throw new \LogicException('An outstanding payable is missing its supply request.');
        }

        $currency = (string) $firstPayable->currency;
        $outstandingCents = $payables->sum(function ($payable) use ($currency): int {
            if ((string) $payable->currency !== $currency) {
                throw new \LogicException('A supply request has outstanding payables with different currencies.');
            }

            return max(
                0,
                $this->amountInCents($payable->net_payable)
                    - $this->amountInCents($payable->reserved_amount ?? 0)
            );
        });

        return [
            'supplyRequest' => $supplyRequest,
            'amount' => $this->formatCents($outstandingCents),
            'currency' => $currency,
            'deliveryCount' => $payables->count(),
            'deliveryPayables' => $payables->values(),
        ];
    }

    private function amountInCents(mixed $amount): int
    {
        $value = number_format((float) $amount, 2, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '00');

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function formatCents(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
