<?php

namespace App\Http\Requests;

use App\Models\SupplyRequest;
use App\Models\Township;
use Illuminate\Foundation\Http\FormRequest;

class SupplyRequestEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SupplyRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'requested_quantity' => ['required', 'numeric', 'gt:0'],
            'expected_harvest_date' => ['required', 'date'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        if ($key !== null) {
            return data_get($data, $key, $default);
        }

        return array_merge($data, [
            'township' => Township::query()->findOrFail((int) $data['township_id']),
        ]);
    }
}
