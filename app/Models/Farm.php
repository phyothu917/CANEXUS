<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Farm extends BaseModel
{
    protected $fillable = [
        'user_id',
        'farm_name',
        'farm_size',
        'farm_size_unit',
        'cane_variety',
        'expected_yield',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'farm_size' => 'decimal:2',
            'expected_yield' => 'decimal:2',
        ];
    }

    /**
     * The farmer who owns this farm.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Addresses associated with this farm.
     */
    public function addresses(): MorphMany
    {
        return $this->morphMany(Address::class, 'addressable');
    }

    /**
     * Supply requests submitted using this farm.
     */
    public function supplyRequests(): HasMany
    {
        return $this->hasMany(SupplyRequest::class);
    }
}
