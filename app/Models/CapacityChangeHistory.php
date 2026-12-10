<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapacityChangeHistory extends BaseModel
{
    protected $table = 'capacity_change_history';

    public $timestamps = false;

    protected $fillable = [
        'procurement_season_id',
        'previous_capacity_tons',
        'new_capacity_tons',
        'changed_by',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'previous_capacity_tons' => 'decimal:2',
            'new_capacity_tons' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function procurementSeason(): BelongsTo
    {
        return $this->belongsTo(ProcurementSeason::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
