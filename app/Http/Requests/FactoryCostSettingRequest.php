<?php

namespace App\Http\Requests;

use App\Models\FactoryCostSetting;
use App\Models\User;
use App\Support\FactoryCostSettingAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FactoryCostSettingRequest extends FormRequest
{
    private ?FactoryCostSetting $setting = null;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $id = $this->route('id');

        if ($id !== null) {
            $this->setting = FactoryCostSetting::query()->findOrFail((int) $id);
            $data = [
                'factory_id' => $this->setting->factory_id,
                'township_id' => $this->setting->township_id,
                'created_by' => $this->setting->created_by,
                'currency' => is_string($this->input('currency'))
                    ? strtoupper(trim($this->input('currency')))
                    : $this->input('currency'),
            ];

            $this->merge($data);

            return;
        }

        $this->merge([
            'created_by' => $this->user()?->getAuthIdentifier(),
            'currency' => is_string($this->input('currency'))
                ? strtoupper(trim($this->input('currency')))
                : $this->input('currency'),
        ]);
    }

    public function rules(): array
    {
        $user = $this->user();
        $factoryIds = $user instanceof User
            ? app(FactoryCostSettingAccess::class)->factoryIdsFor($user)
            : [];
        $factoryId = (int) $this->input('factory_id');
        $townshipChoices = $user instanceof User && $factoryId !== 0
            ? app(FactoryCostSettingAccess::class)->townshipChoicesFor($user, $factoryId)
            : [];
        $townshipIds = array_column($townshipChoices, 'township_id');
        $isLegacyGlobalSetting = $this->setting !== null
            && $this->setting->township_id === null;

        if ($this->setting?->township_id !== null) {
            $townshipIds[] = (int) $this->setting->township_id;
        }

        $methods = match ($this->input('cost_type')) {
            FactoryCostSetting::TYPE_CANE_PRICE => [
                FactoryCostSetting::METHOD_PER_TON,
            ],
            FactoryCostSetting::TYPE_TRANSPORT => [
                FactoryCostSetting::METHOD_PER_TON,
                FactoryCostSetting::METHOD_PER_MILE,
                FactoryCostSetting::METHOD_PER_TON_MILE,
                FactoryCostSetting::METHOD_PER_TRIP,
            ],
            FactoryCostSetting::TYPE_LABOR => [
                FactoryCostSetting::METHOD_PER_TON,
                FactoryCostSetting::METHOD_PER_TRIP,
            ],
            default => [],
        };

        return [
            'factory_id' => ['required', 'integer', Rule::in($factoryIds)],
            'township_id' => $isLegacyGlobalSetting
                ? ['nullable', 'integer']
                : ['required', 'integer', Rule::in(array_unique($townshipIds))],
            'created_by' => ['nullable', 'integer', 'exists:users,id'],
            'cost_type' => [
                'required',
                Rule::in([
                    FactoryCostSetting::TYPE_CANE_PRICE,
                    FactoryCostSetting::TYPE_TRANSPORT,
                    FactoryCostSetting::TYPE_LABOR,
                ]),
            ],
            'calculation_method' => ['required', Rule::in($methods)],
            'rate' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
