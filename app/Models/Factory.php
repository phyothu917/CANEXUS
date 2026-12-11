<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Factory extends BaseModel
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
     * The user account associated with this factory.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The factory's address.
     */
    public function address(): MorphOne
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    /**
     * All factory memberships.
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(FactoryMembership::class);
    }

    /**
     * Active factory members.
     */
    public function activeMembers(): HasMany
    {
        return $this->memberships()
            ->where('status', FactoryMembership::STATUS_ACTIVE);
    }

    /**
     * Backward compatibility for existing dashboard code.
     */
    public function approvedMembers(): HasMany
    {
        return $this->activeMembers();
    }

    /**
     * All factory join requests.
     */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(FactoryJoinRequest::class);
    }

    /**
     * Pending factory join requests.
     */
    public function pendingJoinRequests(): HasMany
    {
        return $this->joinRequests()
            ->where('status', FactoryJoinRequest::STATUS_PENDING);
    }

    /**
     * Factory cost settings.
     */
    public function costSettings(): HasMany
    {
        return $this->hasMany(FactoryCostSetting::class);
    }

    /**
     * Procurement regions covered by this factory.
     */
    public function procurementAreas(): HasMany
    {
        return $this->hasMany(FactoryProcurementArea::class);
    }

    /**
     * Procurement distances configured for townships.
     */
    public function procurementDistances(): HasMany
    {
        return $this->hasMany(FactoryProcurementDistance::class);
    }

    public function procurementSeasons(): HasMany
    {
        return $this->hasMany(ProcurementSeason::class);
    }

    public function supplyRequests(): HasMany
    {
        return $this->hasMany(SupplyRequest::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function transportTeams(): HasMany
    {
        return $this->hasMany(TransportTeam::class);
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    /**
     * Cane procurement prices configured by this factory.
     */
    public function canePrices(): HasMany
    {
        return $this->hasMany(FactoryCanePrice::class);
    }
}
