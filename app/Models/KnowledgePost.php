<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class KnowledgePost extends BaseModel
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public static function normalizeSlug(string $slug): string
    {
        $path = parse_url($slug, PHP_URL_PATH);
        $value = is_string($path) && $path !== '' ? $path : $slug;

        return Str::slug(basename(rtrim(rawurldecode($value), '/')));
    }

    public function canonicalSlug(): string
    {
        return self::normalizeSlug((string) $this->slug);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            KnowledgeTag::class,
            'knowledge_post_tags',
            'knowledge_post_id',
            'knowledge_tag_id'
        )->withTimestamps();
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
