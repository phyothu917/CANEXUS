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
                'max:100',
                Rule::unique('platform_settings', 'key')->ignore($settingId),
            ],
            'value' => ['nullable', 'string'],
            'type' => ['required', 'string', 'max:30'],
            'setting_group' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_public' => ['required', 'boolean'],
        ];
    }
}
