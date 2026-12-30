<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'permissions' => $this->input('permissions', []),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (strtolower(trim((string) $value)) === 'driver') {
                        $fail('The driver role is no longer available. Drivers are stored as transport team member data.');
                    }
                },
                Rule::unique('roles', 'name')->ignore($this->route('id')),
            ],

            'permissions' => [
                'present',
                'array',
            ],

            'permissions.*' => [
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')
                    ->where('guard_name', 'web'),
            ],
        ];
    }
}
