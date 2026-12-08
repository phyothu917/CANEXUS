<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Factory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'supply_requirements',
        'contact_phone',
        'contact_email',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * A factory belongs to one Factory account.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * A factory has one primary public address.
     */
    public function address(): MorphOne
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(FactoryMembership::class);
    }

    public function approvedMembers(): HasMany
    {
        return $this->memberships()
            ->where('status', FactoryMembership::STATUS_APPROVED);
    }

    public function pendingMemberships(): HasMany
    {
        return $this->memberships()
            ->where('status', FactoryMembership::STATUS_PENDING);
    }

    public function costSettings(): HasMany
    {
        return $this->hasMany(FactoryCostSetting::class);
    }

    public function procurementAreas(): HasMany
    {
        return $this->hasMany(FactoryProcurementArea::class);
    }

    public function procurementDistances(): HasMany
    {
        return $this->hasMany(FactoryProcurementDistance::class);
    }
}
