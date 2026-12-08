<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactoryProcurementDistance extends Model
{
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'township_id',
        'distance_miles',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'distance_miles' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }
}
