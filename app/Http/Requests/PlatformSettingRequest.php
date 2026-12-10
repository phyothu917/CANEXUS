<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlatformSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $settingId = $this->route('platform_setting')?->getKey() ?? $this->route('id');

        return [
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('platform_settings', 'key')->ignore($settingId),
            ],
            'value' => ['required', 'string'],
            'type' => ['required', 'string', 'max:50'],
            'setting_group' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_public' => ['sometimes', 'boolean'],
            'updated_by' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
