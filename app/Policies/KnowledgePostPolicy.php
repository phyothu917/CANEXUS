<?php

namespace App\Policies;

use App\Models\KnowledgePost;
use App\Models\User;

class KnowledgePostPolicy
{
    public function viewAny(?User $user): bool
    {
        return request()->routeIs('knowledge.index')
            || ($user?->can('manage knowledge sharing') ?? false);
    }

    public function view(?User $user, KnowledgePost $post): bool
    {
        if (request()->routeIs('knowledge.show')) {
            return $post->status === KnowledgePost::STATUS_PUBLISHED
                && (! $post->published_at || $post->published_at->lte(now()));
        }

        return $user?->can('manage knowledge sharing') ?? false;
    }

    public function create(User $user): bool
    {
        return $user->can('manage knowledge sharing');
    }

    public function update(User $user, KnowledgePost $post): bool
    {
        return $user->can('manage knowledge sharing');
    }

    public function delete(User $user, KnowledgePost $post): bool
    {
        return $user->can('manage knowledge sharing');
    }
}
