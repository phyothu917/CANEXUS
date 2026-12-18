<?php

namespace App\Models;

class SugarMarketPrice extends BaseModel
{
    protected $fillable = [
        'report_date',
        'product_name',
        'previous_week_price',
        'current_week_price',
        'unit_label',
        'market_label',
        'trend_label',
        'remark',
        'source_identity_hash',
        'source_url',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'previous_week_price' => 'decimal:2',
            'current_week_price' => 'decimal:2',
            'fetched_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
