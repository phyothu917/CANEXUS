<?php

namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use App\Models\SupplyRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplyRequestIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', SupplyRequest::class) ?? false;
    }

    public function rules(): array
    {
        $statuses = MasterDataCategory::query()
            ->where('key', 'supply-request-status')
            ->firstOrFail()
            ->items()
            ->pluck('key')
            ->all();

        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($statuses)],
            'region_id' => ['nullable', 'integer', 'min:1'],
            'submitted' => ['nullable', Rule::in(['today', '7_days', '30_days', '90_days'])],
        ];
    }
}
