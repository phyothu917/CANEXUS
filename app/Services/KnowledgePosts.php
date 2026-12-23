<?php

namespace App\Services;

use App\Contracts\KnowledgePostInterface;
use App\Models\KnowledgePost;
use App\Models\KnowledgeTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

class KnowledgePosts extends Common
{
    public function __construct(KnowledgePostInterface $knowledgePost)
    {
        parent::__construct($knowledgePost);
    }

    public function getFormData(?KnowledgePost $post = null): array
    {
        return [
            'tags' => KnowledgeTag::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function allByRole(?string $role = null)
    {
        if (request()->routeIs('knowledge.index')) {
            return $this->publishedPosts()
                ->paginate(8)
                ->withQueryString();
        }

        return parent::allByRole($role);
    }

    public function findByRouteParameter(string|int $value): KnowledgePost
    {
        if (! request()->routeIs('knowledge.show')) {
            return $this->findById((int) $value);
        }

        $slug = KnowledgePost::normalizeSlug((string) $value);
        abort_if($slug === '', 404);

        $post = $this->publishedPosts()
            ->where('slug', $slug)
            ->first();

        if (! $post) {
            $post = $this->publishedPosts()
                ->where('slug', 'like', '%' . $slug)
                ->first();
        }

        abort_unless($post, 404);

        return $post;
    }

    public function getShowRedirect(string|int $value): ?RedirectResponse
    {
        if (! request()->routeIs('knowledge.show')) {
            return null;
        }

        $canonicalSlug = KnowledgePost::normalizeSlug((string) $value);

        if ($canonicalSlug === '' || (string) $value === $canonicalSlug) {
            return null;
        }

        $exists = $this->publishedPosts()->where('slug', $canonicalSlug)->exists()
            || $this->publishedPosts()->where('slug', 'like', '%' . $canonicalSlug)->exists();

        return $exists
            ? redirect()->route('knowledge.show', ['slug' => $canonicalSlug], 301)
            : null;
    }

    public function getShowData(Model $model): array
    {
        return ['post' => $model];
    }

    public function publishedPosts(): Builder
    {
        return KnowledgePost::query()
            ->where('status', KnowledgePost::STATUS_PUBLISHED)
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->with([
                'tags:id,name',
                'media:id,mediable_id,mediable_type,url,original_filename,mime_type,size,uploaded_at',
            ])
            ->orderByRaw('COALESCE(published_at, created_at) DESC');
    }
}
