<?php

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplyRequestIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', SupplyRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'accepted', 'rejected', 'cancelled'])],
            'region_id' => ['nullable', 'integer', 'min:1'],
            'submitted' => ['nullable', Rule::in(['today', '7_days', '30_days', '90_days'])],
        ];
    }
}
