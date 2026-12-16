<?php

namespace App\Policies;

use App\Models\KnowledgeTag;
use App\Models\User;

class KnowledgeTagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage knowledge sharing');
    }

    public function view(User $user, KnowledgeTag $tag): bool
    {
        return $user->can('manage knowledge sharing');
    }

    public function create(User $user): bool
    {
        return $user->can('manage knowledge sharing');
    }

    public function update(User $user, KnowledgeTag $tag): bool
    {
        return $user->can('manage knowledge sharing');
    }

    public function delete(User $user, KnowledgeTag $tag): bool
    {
        return $user->can('manage knowledge sharing');
    }
}
