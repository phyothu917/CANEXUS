<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $factoryId = filter_var($this->input('factory_id'), FILTER_VALIDATE_INT);
        $user = $this->user();

        if ($factoryId === false || $user === null) {
            return $user !== null;
        }

        return Gate::forUser($user)->allows('manageFactory', [Vehicle::class, $factoryId]);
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
            'status_id' => ['sometimes', 'required', 'integer', 'exists:master_data_items,id'],
        ];
    }
}
