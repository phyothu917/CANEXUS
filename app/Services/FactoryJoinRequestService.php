<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\Role;
use App\Models\User;
use App\Repositories\FactoryJoinRequestRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FactoryJoinRequestService extends Common
{
    public function __construct(
        FactoryJoinRequestRepository $factoryJoinRequestRepository
    ) {
        parent::__construct($factoryJoinRequestRepository);
    }

    public function getIndexItems(?string $role = null): LengthAwarePaginator
    {
        $filters = $this->validatedIndexFilters();
        $factoryId = $this->currentFactoryId();

        $query = FactoryJoinRequest::query()
            ->where('factory_id', $factoryId)
            ->with([
                'user:id,first_name,middle_name,last_name,email,phone',
                'user.media',
                'requestedRole:id,name',
                'reviewer:id,first_name,middle_name,last_name,email',
            ]);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $term) {
                $like = '%' . $term . '%';
                $query->where(function (Builder $termQuery) use ($like) {
                    $termQuery
                        ->whereHas('user', fn (Builder $userQuery) => $userQuery
                            ->where(function (Builder $userSearch) use ($like) {
                                $userSearch
                                    ->where('first_name', 'like', $like)
                                    ->orWhere('middle_name', 'like', $like)
                                    ->orWhere('last_name', 'like', $like)
                                    ->orWhere('email', 'like', $like)
                                    ->orWhere('phone', 'like', $like);
                            }))
                        ->orWhereHas('requestedRole', fn (Builder $roleQuery) => $roleQuery
                            ->where('name', 'like', $like));
                });
            }
        }

        if (isset($filters['role'])) {
            $query->where('requested_role_id', (int) $filters['role']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $sort = $filters['sort'] ?? 'newest';
        if ($sort === 'oldest') {
            $query->orderBy('created_at')->orderBy('id');
        } elseif ($sort === 'reviewed_desc') {
            $query->orderByDesc('reviewed_at')->orderByDesc('created_at')->orderByDesc('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        return $query->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        $filters = $this->validatedIndexFilters();
        $factoryId = $this->currentFactoryId();
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('id', FactoryJoinRequest::query()
                ->select('requested_role_id')
                ->where('factory_id', $factoryId)
                ->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);

        return [
            'roles' => $roles,
            'search' => trim((string) ($filters['search'] ?? '')),
            'sort' => $filters['sort'] ?? 'newest',
        ];
    }

    private function validatedIndexFilters(): array
    {
        return request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'sort' => ['nullable', 'in:newest,oldest,reviewed_desc'],
        ]);
    }

    private function currentFactoryId(): int
    {
        $user = Auth::user();

        return $user instanceof User
            ? (int) ($user->factory?->getKey() ?? 0)
            : 0;
    }

    public function update(int $requestId, array $data): FactoryJoinRequest
    {
        $joinRequest = FactoryJoinRequest::query()->findOrFail($requestId);

        return $this->reviewApplication(
            (int) $joinRequest->factory_id,
            $requestId,
            $data['status'],
            $data['rejection_reason'] ?? null
        );
    }

    /**
     * Approve or reject an application as its Factory Account.
     */
    public function reviewApplication(
        int $factoryId,
        int $requestId,
        string $status,
        ?string $rejectionReason = null
    ): FactoryJoinRequest {
        $user = Auth::user();

        if (!$user || $user->role?->name !== 'factory_account') {
            abort(403);
        }

        if (!in_array($status, [
            FactoryJoinRequest::STATUS_APPROVED,
            FactoryJoinRequest::STATUS_REJECTED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid application decision.',
            ]);
        }

        if (
            $status === FactoryJoinRequest::STATUS_REJECTED
            && blank($rejectionReason)
        ) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        $factory = Factory::query()
            ->where('user_id', $user->id)
            ->whereKey($factoryId)
            ->firstOrFail();

        return DB::transaction(function () use (
            $requestId,
            $status,
            $rejectionReason,
            $user,
            $factory
        ) {
            $joinRequest = FactoryJoinRequest::query()
                ->whereKey($requestId)
                ->where('factory_id', $factory->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($joinRequest->status !== FactoryJoinRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'This application has already been reviewed.',
                ]);
            }

            if ($status === FactoryJoinRequest::STATUS_APPROVED) {
                FactoryMembership::updateOrCreate(
                    [
                        'factory_id' => $factory->id,
                        'user_id' => $joinRequest->user_id,
                    ],
                    [
                        'status' => FactoryMembership::STATUS_ACTIVE,
                    ]
                );

                $joinRequest->rejection_reason = null;
            } else {
                $joinRequest->rejection_reason = $rejectionReason;
            }

            $joinRequest->status = $status;
            $joinRequest->reviewed_by = $user->id;
            $joinRequest->reviewed_at = now();
            $joinRequest->save();

            $this->forgetCache(FactoryJoinRequest::class);
            $this->forgetCache(FactoryMembership::class);

            return $joinRequest->load([
                'factory',
                'user',
                'requestedRole',
                'reviewer',
            ]);
        });
    }
}
