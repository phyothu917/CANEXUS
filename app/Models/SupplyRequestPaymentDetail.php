<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplyRequestPaymentDetail extends Model
{
    use HasFactory;

    public const METHOD_CASH = 'cash';
    public const METHOD_MOBILE_WALLET = 'mobile_wallet';
    public const METHOD_BANK_TRANSFER = 'bank_transfer';

    protected $fillable = [
        'supply_request_id',
        'method_type',
        'provider_name',
        'account_holder_name',
        'account_number',
        'additional_information',
    ];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
        ];
    }

    public function supplyRequest(): BelongsTo
    {
        return $this->belongsTo(SupplyRequest::class);
    }
}
