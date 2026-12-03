<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Village extends BaseModel
{
    protected $fillable = [
        'township_id',
        'name',
        'name_local',
        'slug',
        'latitude',
        'longitude',
    ];

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }
}
