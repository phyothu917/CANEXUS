<?php

namespace App\Repositories;

use App\Contracts\ActivityLogInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ActivityLogRepository extends BaseRepository implements ActivityLogInterface
{
    public function __construct()
    {
        parent::__construct('ActivityLog');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->query()
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search) => $query->where(
                    function (Builder $query) use ($search): void {
                        $query->where('action', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                                $userQuery->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('middle_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    }
                )
            )
            ->when(
                $filters['action'] ?? null,
                fn (Builder $query, string $action) => $query->where('action', $action)
            )
            ->when(
                $filters['from_date'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date)
            )
            ->when(
                $filters['to_date'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date)
            );

        return $query->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    public function actions(): Collection
    {
        return $this->query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
    }
}
