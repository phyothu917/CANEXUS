<?php

namespace App\Repositories;

use App\Contracts\FactoryJoinRequestInterface;
use Illuminate\Database\Eloquent\Builder;

class FactoryJoinRequestRepository extends BaseRepository implements FactoryJoinRequestInterface
{
    public function __construct()
    {
        parent::__construct('FactoryJoinRequest');
    }

    protected function applyAllByRoleSearch(Builder $query, string $search): Builder
    {
        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $like = '%' . $term . '%';
            $query->where(function (Builder $searchQuery) use ($like) {
                $searchQuery
                    ->whereHas('user', fn (Builder $userQuery) => $userQuery
                        ->where('first_name', 'like', $like)
                        ->orWhere('middle_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like))
                    ->orWhereHas('requestedRole', fn (Builder $roleQuery) => $roleQuery
                        ->where('name', 'like', $like))
                    ->orWhere('status', 'like', $like)
                    ->orWhere('rejection_reason', 'like', $like);
            });
        }

        return $query;
    }
}
