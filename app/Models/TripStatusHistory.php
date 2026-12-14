<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripStatusHistory extends BaseModel
{
    protected $table = 'trip_status_history';

    public $timestamps = false;

    protected $fillable = [
        'trip_assignment_id',
        'previous_status_id',
        'new_status_id',
        'changed_by',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function tripAssignment(): BelongsTo
    {
        return $this->belongsTo(TripAssignment::class);
    }

    public function previousStatus(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'previous_status_id');
    }

    public function newStatus(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'new_status_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
