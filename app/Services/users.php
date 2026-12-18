<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Users extends Common
{
    protected UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        parent::__construct($userRepository);

        $this->userRepository = $userRepository;
    }

    public function getByEmail(string $email): ?User
    {
        return $this->userRepository->getByEmail($email);
    }

    /**
     * Retrieve paginated users with administration filters.
     */
    public function paginateForAdministration(array $filters): LengthAwarePaginator
    {
        $query = $this->userRepository->query()
            ->select([
                'id',
                'role_id',
                'first_name',
                'middle_name',
                'last_name',
                'email',
                'email_verified_at',
                'is_active',
                'created_at',
            ])
            ->with([
                'role' => fn($role) => $role
                    ->select([
                        'roles.id',
                        'roles.name',
                        'roles.guard_name',
                    ])
                    ->with([
                        'permissions' => fn($permissions) => $permissions
                            ->select('permissions.id'),
                    ]),
                'permissions' => fn($permissions) => $permissions
                    ->select('permissions.id'),
            ]);

        if (! empty($filters['search'])) {
            $term = trim($filters['search']);

            $query->where(function (Builder $query) use ($term): void {
                $query->where('first_name', 'like', "%{$term}%")
                    ->orWhere('middle_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhereHas('role', fn(Builder $role) => $role
                        ->where('name', 'like', "%{$term}%"));
            });
        }

        if (! empty($filters['role'])) {
            $query->where('role_id', $filters['role']);
        }

        if (($filters['verified'] ?? null) === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif (($filters['verified'] ?? null) === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        if ($sort === 'name') {
            $query->orderBy('last_name', $direction)
                ->orderBy('first_name', $direction);
        } elseif (in_array($sort, [
            'email',
            'email_verified_at',
            'created_at',
            'role_id',
        ], true)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->latest();
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * Load user details for administration.
     */
    public function loadForAdministration(User $user): User
    {
        return $user->load([
            'role.permissions',
            'permissions',
            'factory',
        ]);
    }

    /**
     * Activate a user account.
     */
    public function activateForAdministration(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            $lockedUser->forceFill([
                'is_active' => true,
            ])->save();
        });
    }

    /**
     * Deactivate a user account and revoke existing Passport credentials.
     */
    public function deactivateForAdministration(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            if (! $lockedUser->is_active) {
                return;
            }

            $lockedUser->tokens()->update([
                'revoked' => true,
            ]);

            DB::table('oauth_auth_codes')
                ->where('user_id', $lockedUser->getKey())
                ->update([
                    'revoked' => true,
                ]);

            $lockedUser->forceFill([
                'is_active' => false,
            ])->save();
        });
    }
}
