<?php

namespace App\Services;

use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\Role;
use App\Models\User;
use App\Repositories\FactoryMembershipRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class FactoryMembershipService extends Common
{
    public function __construct(FactoryMembershipRepository $factoryMembershipRepository)
    {
        parent::__construct($factoryMembershipRepository);
    }

    public function getIndexItems(): LengthAwarePaginator
    {
        $filters = $this->validatedIndexFilters();
        $factoryId = $this->currentFactoryId();

        $query = FactoryMembership::query()
            ->where('factory_id', $factoryId)
            ->whereIn('status', [FactoryMembership::STATUS_ACTIVE, 'inactive'])
            ->with([
                'user.role',
                'user.media',
                'user.factoryJoinRequests' => fn ($query) => $query
                    ->where('factory_id', $factoryId)
                    ->where('status', FactoryJoinRequest::STATUS_APPROVED)
                    ->with('requestedRole')
                    ->orderByDesc('reviewed_at')
                    ->orderByDesc('id'),
            ]);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $term) {
                $like = '%' . $term . '%';
                $query->whereHas('user', fn (Builder $userQuery) => $userQuery
                    ->where(function (Builder $searchQuery) use ($like) {
                        $searchQuery
                            ->where('first_name', 'like', $like)
                            ->orWhere('middle_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    }));
            }
        }

        if (isset($filters['role'])) {
            $query->whereHas('user', fn (Builder $userQuery) => $userQuery
                ->where('role_id', (int) $filters['role']));
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $sort = $filters['sort'] ?? 'newest';
        if ($sort === 'name_asc') {
            $query
                ->join('users as staff_users', 'staff_users.id', '=', 'factory_memberships.user_id')
                ->select('factory_memberships.*')
                ->orderBy('staff_users.first_name')
                ->orderBy('staff_users.middle_name')
                ->orderBy('staff_users.last_name')
                ->orderBy('factory_memberships.id');
        } else {
            $direction = $sort === 'oldest' ? 'asc' : 'desc';
            $latestApprovals = FactoryJoinRequest::query()
                ->select('user_id')
                ->selectRaw('MAX(reviewed_at) as approved_at')
                ->where('factory_id', $factoryId)
                ->where('status', FactoryJoinRequest::STATUS_APPROVED)
                ->groupBy('user_id');

            $query
                ->leftJoinSub($latestApprovals, 'latest_approvals', fn ($join) => $join
                    ->on('latest_approvals.user_id', '=', 'factory_memberships.user_id'))
                ->select('factory_memberships.*')
                ->orderByRaw("COALESCE(latest_approvals.approved_at, factory_memberships.created_at) {$direction}")
                ->orderBy('factory_memberships.id', $direction);
        }

        return $query->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        $filters = $this->validatedIndexFilters();
        $user = Auth::user();
        $factory = $user instanceof User ? $user->factory : null;
        $factoryId = (int) ($factory?->getKey() ?? 0);

        $baseQuery = FactoryMembership::query()
            ->where('factory_id', $factoryId)
            ->whereIn('status', [FactoryMembership::STATUS_ACTIVE, 'inactive']);
        $roles = $factory
            ? Role::query()
                ->where('guard_name', 'web')
                ->whereHas('assignedUsers.factoryMemberships', fn (Builder $query) => $query
                    ->where('factory_id', $factoryId)
                    ->whereIn('status', [FactoryMembership::STATUS_ACTIVE, 'inactive']))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        return [
            'factory' => $factory,
            'roles' => $roles,
            'search' => trim((string) ($filters['search'] ?? '')),
            'sort' => $filters['sort'] ?? 'newest',
            'activeMemberCount' => (clone $baseQuery)
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->count(),
            'total_count' => (clone $baseQuery)->count(),
        ];
    }

    private function validatedIndexFilters(): array
    {
        return request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,inactive'],
            'sort' => ['nullable', 'in:newest,oldest,name_asc'],
        ]);
    }

    private function currentFactoryId(): int
    {
        $user = Auth::user();

        return $user instanceof User
            ? (int) ($user->factory?->getKey() ?? 0)
            : 0;
    }
}
