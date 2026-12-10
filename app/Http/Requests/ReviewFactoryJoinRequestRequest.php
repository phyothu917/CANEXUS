<?php

namespace App\Http\Requests;

use App\Models\Factory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewFactoryJoinRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->role?->name === 'factory_account'
            && Factory::query()
            ->where('user_id', $user->id)
            ->whereKey($this->route('factory'))
            ->exists();
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in(['approved', 'rejected']),
            ],

            'rejection_reason' => [
                'required_if:status,rejected',
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}
