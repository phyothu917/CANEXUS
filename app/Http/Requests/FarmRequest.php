<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class FarmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'user_id' => $this->user()->id,
        ]);
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'farm_name' => ['required', 'string', 'max:255'],
            'farm_size' => ['nullable', 'numeric', 'gt:0', 'max:9999999999.99'],
            'farm_size_unit' => ['nullable', 'required_with:farm_size', 'in:acre,hectare'],
            'cane_variety' => ['required', 'string', 'max:255'],
            'expected_yield' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'description' => ['nullable', 'string', 'max:2000'],
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
            'street_id' => ['nullable', 'integer', 'exists:streets,id'],
            'address_line' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        $addressData = Arr::only($data, [
            'township_id',
            'ward_id',
            'street_id',
            'address_line',
            'postal_code',
            'latitude',
            'longitude',
        ]);

        if (filled($addressData['street_id'] ?? null)) {
            unset($addressData['township_id'], $addressData['ward_id']);
        } elseif (filled($addressData['ward_id'] ?? null)) {
            unset($addressData['township_id']);
        }

        $data = Arr::except($data, [
            'township_id',
            'ward_id',
            'street_id',
            'address_line',
            'postal_code',
            'latitude',
            'longitude',
        ]);
        $data['addresses'] = $addressData;

        return $key === null
            ? $data
            : data_get($data, $key, $default);
    }
}
