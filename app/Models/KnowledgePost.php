<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            KnowledgeTag::class,
            'knowledge_post_tags',
            'knowledge_post_id',
            'knowledge_tag_id'
        )->withTimestamps();
    }
}
