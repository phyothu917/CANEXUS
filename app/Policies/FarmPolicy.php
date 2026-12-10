<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;

class FarmPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->name === 'user';
    }

    public function view(User $user, Farm $farm): bool
    {
        return $user->role?->name === 'user'
            && $farm->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role?->name === 'user';
    }

    public function update(User $user, Farm $farm): bool
    {
        return $this->view($user, $farm);
    }

    public function delete(User $user, Farm $farm): bool
    {
        return $this->view($user, $farm);
    }
}
