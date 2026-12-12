<?php

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use Illuminate\Foundation\Http\FormRequest;

class SupplyRequestRejectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $supplyRequest = $this->route('supplyRequest');

        return $supplyRequest instanceof SupplyRequest
            && ($this->user()?->can('reject', $supplyRequest) ?? false);
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ];
    }
}
