<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Street extends BaseModel
{
    protected $fillable = [
        'ward_id',
        'name',
        'name_local',
    ];

    /**
     * The ward this street belongs to.
     */
    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }
}
