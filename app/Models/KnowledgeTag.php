<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class KnowledgeTag extends BaseModel
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(
            KnowledgePost::class,
            'knowledge_post_tags',
            'knowledge_tag_id',
            'knowledge_post_id'
        )->withTimestamps();
    }
}
