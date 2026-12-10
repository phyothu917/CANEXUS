<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/** The interface is responsibile for
 * Responsibilities for an Interface is:
 * 1.Define method signatures.
 * 2.Ensure consistency.
 * 3.Promote loose coupling by decoupling.
 * 4.Enable polymorphism.
 * 5.Encourage dependency injection.
 * 6.Facilitate testability by mocking objects and stubs.
 * 7.Allow for multiple implementations of the same functionality.
 */

interface BaseInterface
{
    public function create(array $data): Model;

    public function update(int $id, array $data): Model;

    public function delete(int $id): bool;

    public function allByRole(string $role);

    public function findById(int $id);

    public function findByName(string $name): ?Model;

    public function getRelations(): array;

    public function getModelInstance(): Model;

    public function query(): Builder;
}
