<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Repositories\roleRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Roles extends Common
{
    protected $roleRepository;

    public function __construct(RoleRepository $roleRepository)
    {
        parent::__construct($roleRepository);

        $this->roleRepository = $roleRepository;
    }

    /**
     * Retrieve filtered and paginated web roles.
     */
    public function paginateWithPermissions(array $filters = []): LengthAwarePaginator
    {
        $query = $this->roleRepository->query()
            ->where('guard_name', 'web')
            ->select(['id', 'name', 'guard_name'])
            ->with([
                'permissions' => fn($permissions) => $permissions
                    ->select(['permissions.id', 'permissions.name'])
                    ->orderBy('permissions.name'),
            ])
            ->withCount(['assignedUsers', 'permissions']);

        if (!empty($filters['search'])) {
            $term = trim($filters['search']);

            $query->where(function ($query) use ($term): void {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhereHas('permissions', fn($permissions) => $permissions
                        ->where('name', 'like', "%{$term}%"));
            });
        }

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        if (!in_array($sort, [
            'name',
            'assigned_users_count',
            'permissions_count',
        ], true)) {
            $sort = 'name';
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        return $query
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Resolve and validate web-guard permissions.
     *
     * @param array<int, int|string|Permission> $permissionIds
     * @return array<int, Permission>
     */
    private function resolveWebPermissions(array $permissionIds): array
    {
        $ids = collect($permissionIds)->map(function ($permission): int {
            if ($permission instanceof Permission) {
                if ($permission->guard_name !== 'web') {
                    throw ValidationException::withMessages([
                        'permissions' => 'Only web-guard permissions can be assigned to this role.',
                    ]);
                }

                return (int) $permission->getKey();
            }

            if (
                is_int($permission) ||
                (is_string($permission) && ctype_digit($permission))
            ) {
                return (int) $permission;
            }

            throw ValidationException::withMessages([
                'permissions' => 'Select valid permissions.',
            ]);
        });

        if ($ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'permissions' => 'Permissions must be unique.',
            ]);
        }

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereKey($ids->all())
            ->get()
            ->keyBy(fn(Permission $permission) => (int) $permission->getKey());

        if ($permissions->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'permissions' => 'One or more selected permissions are unavailable for the web guard.',
            ]);
        }

        return $ids->map(
            fn(int $id) => $permissions->get($id)
        )->all();
    }

    /**
     * Ensure only web-guard roles are managed here.
     */
    private function ensureWebGuard(Role $role): void
    {
        if ($role->guard_name !== 'web') {
            throw ValidationException::withMessages([
                'role' => 'Only web-guard roles can be managed here.',
            ]);
        }
    }
}
