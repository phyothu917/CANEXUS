<?php

namespace App\Services;

use App\Contracts\SupplyRequestInterface;
use App\Models\Factory;
use App\Models\FactoryMembership;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplyRequestService extends Common
{
    public function __construct(
        SupplyRequestInterface $supplyRequestRepository,
        private readonly SupplyRequestEstimateService $estimateService
    ) {
        parent::__construct($supplyRequestRepository);
    }

    public function eligibleTownshipsFor(User $farmer, Factory $factory): Collection
    {
        $this->ensureFarmer($farmer);
        $this->ensureActiveFactory($factory);

        $regionIds = $factory->procurementAreas()
            ->where('is_active', true)
            ->pluck('region_id');
        $townshipIds = $factory->procurementDistances()
            ->where('is_active', true)
            ->pluck('township_id');

        return Township::query()
            ->whereHas('district', fn ($query) => $query->whereIn('region_id', $regionIds))
            ->whereIn('id', $townshipIds)
            ->orderBy('name')
            ->get(['id', 'name', 'name_local']);
    }

    public function estimateForFactory(
        User $farmer,
        Factory $factory,
        Township $township,
        float $quantity,
        string $harvestDate
    ): array {
        $this->ensureFarmer($farmer);
        $this->ensureActiveFactory($factory);

        return $this->estimateService->calculate(
            $factory,
            $township,
            $quantity,
            $harvestDate
        );
    }

    public function getIndexData(): array
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->isFactoryReviewer($user)) {
            return [];
        }

        $statuses = $this->supplyRequestStatusItems();
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($statuses->pluck('key')->all())],
            'region_id' => ['nullable', 'integer', 'min:1'],
            'submitted' => ['nullable', Rule::in(['today', '7_days', '30_days', '90_days'])],
        ]);

        return array_merge(
            $this->factoryRequestOverview($user, $filters),
            ['requestStatuses' => $statuses]
        );
    }

    public function cancelForFarmer(User $farmer, SupplyRequest $supplyRequest): void
    {
        $this->ensureFarmer($farmer);

        DB::transaction(function () use ($farmer, $supplyRequest) {
            $lockedRequest = $this->query()
                ->whereKey($supplyRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $lockedRequest->farmer_id === (int) $farmer->id, 403);

            if ((int) $lockedRequest->status_id !== $this->statusId('pending')) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending supply requests can be cancelled.',
                ]);
            }

            $lockedRequest->update([
                'status_id' => $this->statusId('cancelled'),
                'cancelled_at' => now(),
                'cancelled_by' => $farmer->id,
            ]);
        });
    }

    public function factoryRequestOverview(User $reviewer, array $filters = []): array
    {
        $factory = $this->factoryForReviewer($reviewer);
        $factoryRequests = $this->query()->where('factory_id', $factory->id);
        $filteredRequests = clone $factoryRequests;

        if ($status = $filters['status'] ?? null) {
            $filteredRequests->where('status_id', $this->statusId($status));
        }

        if ($regionId = $filters['region_id'] ?? null) {
            $filteredRequests->whereHas(
                'township.district',
                fn ($query) => $query->where('region_id', $regionId)
            );
        }

        if ($search = trim($filters['search'] ?? '')) {
            $term = '%' . $search . '%';

            $filteredRequests->where(function ($query) use ($search, $term) {
                $query->where('request_number', 'like', $term)
                    ->orWhereHas('farmer', function ($farmerQuery) use ($search) {
                        foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $part) {
                            $partTerm = '%' . $part . '%';

                            $farmerQuery->where(function ($nameQuery) use ($partTerm) {
                                $nameQuery->where('first_name', 'like', $partTerm)
                                    ->orWhere('middle_name', 'like', $partTerm)
                                    ->orWhere('last_name', 'like', $partTerm);
                            });
                        }
                    });

                if (ctype_digit($search)) {
                    $query->orWhere('farmer_id', (int) $search);
                }
            });
        }

        $submitted = $filters['submitted'] ?? null;

        if ($submitted === 'today') {
            $filteredRequests->whereDate('created_at', today());
        } elseif ($days = match ($submitted) {
            '7_days' => 7,
            '30_days' => 30,
            '90_days' => 90,
            default => null,
        }) {
            $filteredRequests->where('created_at', '>=', now()->subDays($days)->startOfDay());
        }

        return [
            'factory' => $factory,
            'totalCount' => (clone $factoryRequests)->count(),
            'pendingCount' => (clone $factoryRequests)
                ->where('status_id', $this->statusId('pending'))
                ->count(),
            'acceptedCount' => (clone $factoryRequests)
                ->where('status_id', $this->statusId('accepted'))
                ->count(),
            'rejectedCount' => (clone $factoryRequests)
                ->where('status_id', $this->statusId('rejected'))
                ->count(),
            'procurementAreas' => $factory->procurementAreas()
                ->where('is_active', true)
                ->with('region')
                ->get()
                ->pluck('region')
                ->filter()
                ->unique('id')
                ->sortBy('name')
                ->values(),
            'filters' => $filters,
            'supplyRequests' => $filteredRequests
                ->addSelect('supply_requests.created_at')
                ->with(['farmer', 'township', 'statusItem'])
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ];
    }

    public function acceptForFactory(
        User $reviewer,
        SupplyRequest $supplyRequest,
        float $acceptedQuantity
    ): void {
        $factory = $this->factoryForReviewer($reviewer);

        abort_if($acceptedQuantity <= 0, 422, 'Accepted quantity must be greater than zero.');

        $this->reviewPendingRequest($reviewer, $factory, $supplyRequest, [
            'accepted_quantity' => $acceptedQuantity,
            'status_id' => $this->statusId('accepted'),
            'rejection_reason' => null,
        ]);
    }

    public function rejectForFactory(
        User $reviewer,
        SupplyRequest $supplyRequest,
        string $reason
    ): void {
        $factory = $this->factoryForReviewer($reviewer);

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        $this->reviewPendingRequest($reviewer, $factory, $supplyRequest, [
            'accepted_quantity' => null,
            'status_id' => $this->statusId('rejected'),
            'rejection_reason' => $reason,
        ]);
    }

    private function supplyRequestStatusItems(): Collection
    {
        return MasterDataCategory::query()
            ->where('key', 'supply-request-status')
            ->firstOrFail()
            ->items()
            ->orderBy('sort_order')
            ->get();
    }

    private function statusId(string $key): int
    {
        return (int) MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'supply-request-status'))
            ->where('key', $key)
            ->firstOrFail()
            ->getKey();
    }

    private function isFactoryReviewer(User $user): bool
    {
        return in_array(strtolower($user->role?->name ?? ''), [
            'factory_account',
            'factory_manager',
        ], true);
    }

    private function factoryForReviewer(User $reviewer): Factory
    {
        $roleName = strtolower($reviewer->role?->name ?? '');

        if ($roleName === 'factory_account') {
            return $reviewer->factory()
                ->where('is_active', true)
                ->firstOrFail();
        }

        if ($roleName === 'factory_manager') {
            $membership = $reviewer->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->with('factory')
                ->first();

            abort_unless($membership?->factory, 403);

            return $membership->factory;
        }

        abort(403, 'You are not authorized to manage factory supply requests.');
    }

    private function ensureActiveFactory(Factory $factory): void
    {
        abort_unless($factory->is_active, 404);
    }

    private function ensureFarmer(User $farmer): void
    {
        abort_unless(strtolower($farmer->role?->name ?? '') === 'user', 403);
    }

    private function ensureFactoryOwnsRequest(
        SupplyRequest $supplyRequest,
        Factory $factory
    ): void {
        abort_unless(
            (int) $supplyRequest->factory_id === (int) $factory->id,
            404
        );
    }

    private function reviewPendingRequest(
        User $reviewer,
        Factory $factory,
        SupplyRequest $supplyRequest,
        array $attributes
    ): void {
        DB::transaction(function () use ($reviewer, $factory, $supplyRequest, $attributes) {
            $lockedRequest = $this->query()
                ->whereKey($supplyRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureFactoryOwnsRequest($lockedRequest, $factory);

            abort_unless(
                (int) $lockedRequest->status_id === $this->statusId('pending'),
                409,
                'This request has already been reviewed.'
            );

            if (
                $attributes['status_id'] === $this->statusId('accepted')
                && (float) $attributes['accepted_quantity'] > (float) $lockedRequest->requested_quantity
            ) {
                abort(422, 'Accepted quantity cannot exceed the requested quantity.');
            }

            $lockedRequest->update(array_merge($attributes, [
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]));
        });
    }
}
