<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'township_id' => ['nullable', 'integer', 'exists:townships,id'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
            'street_id' => ['nullable', 'integer', 'exists:streets,id'],
            'address_line' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $locationIds = array_filter([
                $this->input('township_id'),
                $this->input('ward_id'),
                $this->input('street_id'),
            ]);

            if (count($locationIds) > 1) {
                throw ValidationException::withMessages([
                    'location' => 'An address may contain only one geographic reference.',
                ]);
            }

            if (
                $this->filled('ward_id')
                && $this->filled('township_id')
            ) {
                $wardTownshipId = \App\Models\Ward::whereKey($this->input('ward_id'))
                    ->value('township_id');

                if ((string) $wardTownshipId !== (string) $this->input('township_id')) {
                    throw ValidationException::withMessages([
                        'ward_id' => 'The selected ward does not belong to this township.',
                    ]);
                }
            }

            if (
                $this->filled('street_id')
                && $this->filled('ward_id')
            ) {
                $streetWardId = \App\Models\Street::whereKey($this->input('street_id'))
                    ->value('ward_id');

                if ((string) $streetWardId !== (string) $this->input('ward_id')) {
                    throw ValidationException::withMessages([
                        'street_id' => 'The selected street does not belong to this ward.',
                    ]);
                }
            }
        });
    }
}
