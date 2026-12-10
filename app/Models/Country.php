<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends BaseModel
{
    protected $fillable = [
        'iso2',
        'iso3',
        'name',
        'name_local',
    ];

    /**
     * A country has many regions.
     */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class);
    }
}
