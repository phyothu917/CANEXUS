<?php

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use Illuminate\Foundation\Http\FormRequest;

class SupplyRequestAcceptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $supplyRequest = $this->route('supplyRequest');

        return $supplyRequest instanceof SupplyRequest
            && ($this->user()?->can('accept', $supplyRequest) ?? false);
    }

    public function rules(): array
    {
        $supplyRequest = $this->route('supplyRequest');

        return [
            'accepted_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:' . $supplyRequest->requested_quantity,
            ],
        ];
    }
}
