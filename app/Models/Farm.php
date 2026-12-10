<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

class Farm extends BaseModel
{
    protected $fillable = [
        'user_id',
        'farm_name',
        'farm_size',
        'farm_size_unit',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'farm_size' => 'decimal:2',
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

    /**
     * Assign the authenticated farmer as the farm owner.
     */
    public function prepareForCreation(array $data): array
    {
        $data['user_id'] = Auth::id();

        return $data;
    }

    /**
     * Prepare the address data for the create/edit form.
     */
    public function getFormData(): array
    {
        $address = $this->exists
            ? $this->addresses()->first()
            : null;

        $address ??= new Address();

        return [
            'address' => $address,
        ];
    }
}
