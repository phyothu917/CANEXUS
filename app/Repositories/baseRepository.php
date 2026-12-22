<?php

namespace App\Repositories;

use App\Contracts\BaseInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class BaseRepository implements BaseInterface
{
    protected Model $model;

    /** dropdown / relation metadata */
    protected array $relations = [];

    /** eager loading definitions */
    protected array $eagerLoads = [];
    protected array $roleScope = [];

    public function __construct(string $modelName)
    {
        // dd($modelName);//"PermissionRole" // app/Repositories/baseRepository.php:22
        // Instantiate model
        $this->model = app("App\\Models\\{$modelName}");

        // Load config for eager loads / relations
        $config = config('eager.models.' . get_class($this->model), []);

        $this->eagerLoads = $config['eager_load'] ?? [];
        $this->roleScope = $config['role_scope'] ?? [];
        $this->relations  = Arr::except($config, ['eager_load', 'role_scope']);
    }

    /* ===============================
       Metadata
       =============================== */

    public function getRelations(): array
    {
        // dd('inside getRelations');
        // dd($this->relations);
        return $this->relations;
    }

    public function getEagerLoads(): array
    {
        return $this->eagerLoads;
    }

    public function getModelInstance(): Model
    {
        // dd($this->model);
        return $this->model;
    }

    /* ===============================
       Queries
       =============================== */

    /**
     * Apply dynamic column selection and eager loads
     */
    protected function applyDefaultSelects($query): void
    {
        // Select main model columns
        if (method_exists($this->model, 'defaultSelectColumns')) {
            $query->select($this->model->defaultSelectColumns());
        }

        // Apply eager loads with configured columns
        if (!empty($this->eagerLoads)) {
            $query->with($this->eagerLoads);
        }
    }

    /**
     * Get all records for a role (optional scope)
     */
    // public function allByRole(string $role)
    // {
    //     $query = $this->model->newQuery();
    //     // dd($query->get());

    //     $this->applyDefaultSelects($query);
    //     return $query->orderBy($this->model->getKeyName(), 'asc')->get();
    // }

    // public function allByRole(string $role)
    // {
    //     $query = $this->model->newQuery();

    //     $this->applyDefaultSelects($query);

    //     // Change ->get() to ->paginate()
    //     // You can pass a number (e.g., 10) to define how many items per page
    //     return $query->orderBy($this->model->getKeyName(), 'asc')->paginate(10);
    // }

    public function allByRole(string $role)
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);
        $this->applyRoleScope($query);
        $query = $this->applyAllByRoleSearch(
            $query,
            trim((string) request()->query('search', ''))
        );

        $page = request()->get('page', 1); // use ?page= from URL
        $orderColumn = $this->roleScope['order_column'] ?? 'created_at';
        $orderDirection = strtolower((string) ($this->roleScope['order_direction'] ?? 'desc'));
        $orderDirection = in_array($orderDirection, ['asc', 'desc'], true)
            ? $orderDirection
            : 'desc';
        $perPage = max(1, (int) ($this->roleScope['per_page'] ?? 10));

        $query->orderBy($orderColumn, $orderDirection);

        if ($orderColumn !== $this->model->getKeyName()) {
            $query->orderByDesc($this->model->getKeyName());
        }

        $results = $query
            ->paginate($perPage, ['*'], 'page', $page);

        return $results->withQueryString();
    }

    protected function applyAllByRoleSearch(Builder $query, string $search): Builder
    {
        return $query;
    }

    protected function applyRoleScopeConstraint(
        Builder $query,
        ?string $relation,
        string $column,
        array|Collection $values
    ): void {
        $values = collect($values)->map(fn ($value) => (int) $value)->unique()->values()->all();

        if ($relation !== null) {
            $query->whereHas(
                $relation,
                fn (Builder $relatedQuery) => $relatedQuery->whereIn($column, $values)
            );
            return;
        }

        $query->whereIn($column, $values);
    }

    protected function applyRoleScope(Builder $query): void
    {
        if ($this->roleScope === []) {
            return;
        }

        $user = Auth::user();

        if (! $user || $user->can('manage factory directory')) {
            return;
        }

        $column = $this->roleScope['column'] ?? 'factory_id';
        $relation = $this->roleScope['relation'] ?? null;
        $accountRole = $this->roleScope['account_role'] ?? 'factory_account';
        $ownerRelation = $this->roleScope['owner_relation'] ?? 'factory';

        if ($user->role?->name === $accountRole) {
            if (($this->roleScope['owner'] ?? null) === 'user') {
                $this->applyRoleScopeConstraint($query, $relation, $column, [$user->getKey()]);
                return;
            }

            $ownerRelationExists = method_exists($user, $ownerRelation);
            $factoryId = $ownerRelationExists
                ? $user->{$ownerRelation}()->value('id')
                : null;

            $this->applyRoleScopeConstraint(
                $query,
                $relation,
                $column,
                $factoryId ? [(int) $factoryId] : [0]
            );
            return;
        }

        $membershipRelation = $this->roleScope['membership_relation'] ?? null;
        $membershipStatus = $this->roleScope['membership_status'] ?? null;

        if (! $membershipRelation || ! method_exists($user, $membershipRelation)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $membershipQuery = $user->{$membershipRelation}();

        if ($membershipStatus !== null) {
            $membershipQuery->where('status', $membershipStatus);
        }

        $factoryIds = $membershipQuery->pluck('factory_id');

        $this->applyRoleScopeConstraint(
            $query,
            $relation,
            $column,
            $factoryIds->isNotEmpty() ? $factoryIds : [0]
        );
    }

    /**
     * Find by ID with eager loads and selected columns
     */
    public function findById(int $id)
    {
        //dd($id);
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->findOrFail($id);
    }

    /**
     * Create new model
     */
    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    /**
     * Update model by ID
     */
    public function update(int $id, array $data): Model
    {
        $model = $this->model->findOrFail($id);
        $model->update($data);
        return $model;
    }

    /**
     * Delete model by ID
     */
    public function delete(int $id): bool
    {
        return $this->model->findOrFail($id)->delete();
    }

    /**
     * Find model by name
     */
    public function findByName(string $name): ?Model
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->where('name', $name)->first();
    }
    public function query(): Builder
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query;
    }
}
