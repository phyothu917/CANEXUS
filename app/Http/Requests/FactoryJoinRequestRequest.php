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
        if ($this->routeIs('role.factory-join-requests.review')) {
            $joinRequest = FactoryJoinRequest::query()
                ->find($this->route('id'));

            return $joinRequest !== null
                && $this->user()?->can('review', $joinRequest);
        }

        $user = $this->user();

        return $user !== null
            && $user->can('create', FactoryJoinRequest::class);
    }

    public function rules(): array
    {
        if ($this->routeIs('role.factory-join-requests.review')) {
            return [
                'status' => [
                    'required',
                    'string',
                    Rule::in([
                        FactoryJoinRequest::STATUS_APPROVED,
                        FactoryJoinRequest::STATUS_REJECTED,
                    ]),
                ],
                'rejection_reason' => [
                    'required_if:status,rejected',
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ];
        }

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

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($this->routeIs('role.factory-join-requests.review')) {
            $this->merge([
                'factory_id' => $this->route('factory'),
                'reviewed_by' => $user?->id,
                'reviewed_at' => now(),
            ]);

            return;
        }

        $this->merge([
            'user_id' => $user?->id,
            'requested_role_id' => $user?->role_id,
        ]);
    }
}
