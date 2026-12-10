<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Traits\HasPermissions;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPermissions, Notifiable;

    protected string $guard_name = 'web';

    protected $fillable = [
        'role_id',
        'first_name',
        'middle_name',
        'last_name',
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'two_factor_recovery_codes' => 'array',
        ];
    }

    /**
     * A user belongs to one role.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Check permissions inherited from the user's single role.
     */
    protected function hasPermissionViaRole(Permission $permission): bool
    {
        return $this->role?->hasPermissionTo(
            $permission,
            $permission->guard_name
        ) ?? false;
    }

    /**
     * Get permissions inherited from the user's single role.
     */
    public function getPermissionsViaRoles(): Collection
    {
        $this->loadMissing('role.permissions');

        return $this->role?->permissions
            ->sort()
            ->values() ?? collect();
    }

    /**
     * Get direct permissions and permissions inherited from the user's role.
     */
    public function getAllPermissions(): Collection
    {
        $this->loadMissing('permissions');

        return $this->permissions
            ->merge($this->getPermissionsViaRoles())
            ->unique('id')
            ->sort()
            ->values();
    }

    public function getNameAttribute()
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    public function setNameAttribute(string $name): void
    {
        [$firstName, $lastName] = array_pad(
            preg_split('/\s+/', trim($name), 2) ?: [],
            2,
            ''
        );

        $this->attributes['first_name'] = $firstName;
        $this->attributes['last_name'] = $lastName;
    }

    public function clientProfiles()
    {
        return $this->hasMany(ClientProfile::class);
    }

    public function organizations()
    {
        return $this->belongsToMany(
            Organization::class,
            'client_profiles'
        );
    }

    public function organizationId(): ?int
    {
        return $this->clientProfile?->organization_id;
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function clientProfile()
    {
        return $this->hasOne(ClientProfile::class);
    }

    public function profileImage()
    {
        return $this->relationLoaded('media')
            ? $this->getRelation('media')->first()
            : $this->media()->first();
    }

    public function addresses()
    {
        return $this->morphMany(
            \App\Models\Address::class,
            'addressable'
        );
    }

    /**
     * A Factory account owns one factory profile.
     */
    public function factory()
    {
        return $this->hasOne(Factory::class);
    }

    public function factoryMemberships(): HasMany
    {
        return $this->hasMany(FactoryMembership::class);
    }

    public function factoryJoinRequests(): HasMany
    {
        return $this->hasMany(FactoryJoinRequest::class);
    }

    /**
     * A farmer can own multiple farms.
     */
    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class);
    }

    public function supplyRequests(): HasMany
    {
        return $this->hasMany(SupplyRequest::class, 'farmer_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'farmer_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
