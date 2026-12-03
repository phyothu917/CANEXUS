<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage users') ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],

            'password' => [
                $this->isMethod('post') ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],

            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where('guard_name', 'web'),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $roleId = $this->input('role_id');

            if (! is_numeric($roleId)) {
                return;
            }

            $role = Role::query()
                ->with('permissions')
                ->where('guard_name', 'web')
                ->find($roleId);

            if (! $role) {
                return;
            }

            $allowedPermissionIds = $this->user()
                ->getAllPermissions()
                ->modelKeys();

            $hasUnmanageablePermissions = array_diff(
                $role->permissions->modelKeys(),
                $allowedPermissionIds
            ) !== [];

            if ($hasUnmanageablePermissions) {
                $validator->errors()->add(
                    'role_id',
                    'You cannot assign a role that grants permissions you do not have.'
                );
            }
        });
    }
}
