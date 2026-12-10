<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vehicleId = $this->route('vehicle')?->getKey() ?? $this->route('id');

        return [
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'registration_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('vehicles', 'registration_number')->ignore($vehicleId),
            ],
            'vehicle_type' => ['required', 'string', 'max:255'],
            'capacity_tons' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status_id' => ['required', 'integer'],
        ];
    }
}
