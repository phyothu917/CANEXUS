<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportTeamArea extends BaseModel
{
    protected $fillable = [
        'transport_team_id',
        'township_id',
        'status_id',
        'notes',
    ];

    public function transportTeam(): BelongsTo
    {
        return $this->belongsTo(TransportTeam::class);
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }
}
