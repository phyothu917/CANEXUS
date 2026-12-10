<?php

namespace App\Http\Requests;

use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FactoryJoinRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(
            $this->user()?->role?->name,
            [
                'factory_manager',
                'warehouse',
                'transport_leader',
                'driver',
            ],
            true
        );
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user) {
            $this->merge([
                'user_id' => $user->id,
                'requested_role_id' => $user->role_id,
                'status' => FactoryJoinRequest::STATUS_PENDING,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'factory_id' => [
                'required',
                'integer',
                Rule::exists('factories', 'id')
                    ->where('is_active', true),
            ],
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
            'requested_role_id' => [
                'required',
                'integer',
                'exists:roles,id',
            ],
            'status' => [
                'required',
                Rule::in([FactoryJoinRequest::STATUS_PENDING]),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            $factoryId = $this->input('factory_id');

            $alreadyMember = FactoryMembership::query()
                ->where('factory_id', $factoryId)
                ->where('user_id', $user->id)
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->exists();

            if ($alreadyMember) {
                $validator->errors()->add(
                    'factory_id',
                    'You are already a member of this factory.'
                );

                return;
            }

            $alreadyApplied = FactoryJoinRequest::query()
                ->where('factory_id', $factoryId)
                ->where('user_id', $user->id)
                ->where('status', FactoryJoinRequest::STATUS_PENDING)
                ->exists();

            if ($alreadyApplied) {
                $validator->errors()->add(
                    'factory_id',
                    'You already have a pending application for this factory.'
                );
            }
        });
    }
}
