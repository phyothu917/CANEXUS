<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CountryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $countryId = $this->route('country')?->getKey() ?? $this->route('id');

        return [
            'iso2' => [
                'required',
                'string',
                'size:2',
                Rule::unique('countries', 'iso2')->ignore($countryId),
            ],
            'iso3' => [
                'required',
                'string',
                'size:3',
                Rule::unique('countries', 'iso3')->ignore($countryId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'name_local' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'iso2.unique' => 'This ISO 2 country code already exists.',
            'iso3.unique' => 'This ISO 3 country code already exists.',
        ];
    }
}
