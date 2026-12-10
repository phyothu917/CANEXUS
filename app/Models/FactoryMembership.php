<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactoryMembership extends BaseModel
{
    public const STATUS_ACTIVE = 'active';

    // Backward compatibility for existing code.
    public const STATUS_APPROVED = self::STATUS_ACTIVE;

    protected $fillable = [
        'factory_id',
        'user_id',
        'status',
    ];

    /**
     * The factory this membership belongs to.
     */
    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    /**
     * The staff user associated with this membership.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
