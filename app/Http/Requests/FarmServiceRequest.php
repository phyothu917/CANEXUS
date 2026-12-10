<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class FarmServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->name === 'user';
    }

    public function rules(): array
    {
        return [
            'farm_name' => ['required', 'string', 'max:255'],
            'farm_size' => ['nullable', 'numeric', 'gt:0', 'max:9999999999.99'],
            'farm_size_unit' => ['nullable', 'required_with:farm_size', 'in:acre,hectare'],
            'description' => ['nullable', 'string', 'max:5000'],

            // Farm address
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
