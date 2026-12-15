<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Address extends BaseModel
{
    protected $fillable = [
        'township_id',
        'ward_id',
        'street_id',
        'address_line',
        'postal_code',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function street(): BelongsTo
    {
        return $this->belongsTo(Street::class);
    }

    public function getLocationLabelAttribute(): string
    {
        $township = $this->street?->ward?->township
            ?? $this->ward?->township
            ?? $this->township;
        $ward = $this->street?->ward ?? $this->ward;
        $region = $township?->district?->region;

        return collect([
            $this->street?->name,
            $ward?->name,
            $township?->name,
            $region?->name,
            $region?->country?->name,
        ])
            ->filter(fn ($value) => filled($value))
            ->unique()
            ->implode(', ');
    }

    public function getFullAddressLabelAttribute(): string
    {
        return collect([
            $this->address_line,
            $this->location_label,
        ])
            ->filter(fn ($value) => filled($value))
            ->unique()
            ->implode(', ');
    }
}
