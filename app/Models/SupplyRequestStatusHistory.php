<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplyRequestStatusHistory extends BaseModel
{
    protected $table = 'supply_request_status_history';

    public $timestamps = false;

    protected $fillable = [
        'supply_request_id',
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

    public function supplyRequest(): BelongsTo
    {
        return $this->belongsTo(SupplyRequest::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function previousStatus(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'previous_status_id');
    }

    public function newStatus(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'new_status_id');
    }
}
