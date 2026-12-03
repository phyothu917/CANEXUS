<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    private const REGISTRABLE_ROLES = [
        'user',
        'factory_account',
        'factory_manager',
        'warehouse',
        'transport_leader',
        'driver',
    ];

    private const STAFF_ROLES = [
        'factory_manager',
        'warehouse',
        'transport_leader',
        'driver',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $accountType = $this->input('account_type');

        $isStaff = in_array($accountType, self::STAFF_ROLES, true);

        return [
            'account_type' => [
                'required',
                'string',
                Rule::in(self::REGISTRABLE_ROLES),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
                ...($accountType === 'factory_account'
                    ? [Rule::unique('factories', 'name')]
                    : []),
            ],

            'factory_id' => [
                Rule::requiredIf($isStaff),
                'nullable',
                Rule::exists('factories', 'id')
                    ->where('is_active', true),
            ],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9]{7,19}$/',
                'unique:users,phone',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            'password_confirmation' => [
                'required',
            ],

            'terms' => [
                'accepted',
            ],

            'recaptcha_token' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'account_type.required' => 'Please select an account type.',
            'account_type.in' => 'The selected account type is invalid.',

            'name.required' => 'This field is required.',
            'name.unique' => 'This factory name is already registered.',

            'factory_id.required' => 'Please select a factory.',
            'factory_id.exists' => 'The selected factory is unavailable.',

            'email.required' => 'The Email field is required.',
            'email.unique' => 'This email address is already registered.',

            'phone.required' => 'The Phone Number field is required.',
            'phone.regex' => 'Please enter a valid phone number, including the country code if applicable.',
            'phone.unique' => 'This phone number is already registered.',

            'password.required' => 'The Password field is required.',
            'password_confirmation.required' => 'The Confirm Password field is required.',

            'terms.accepted' => 'You must agree to the Terms and Conditions.',
        ];
    }
}
