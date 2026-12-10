<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Media extends BaseModel
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'url',
        'original_filename',
        'mime_type',
        'size',
        'uploaded_at',
        'mediable_type',
        'mediable_id',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }
}
