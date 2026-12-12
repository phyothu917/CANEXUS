<?php

namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplyRequestStatusHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $categoryId = MasterDataCategory::query()
            ->where('key', 'supply-request-status')
            ->value('id');
        $statusRule = Rule::exists('master_data_items', 'id')
            ->where('master_data_category_id', $categoryId);

        return [
            'supply_request_id' => ['required', 'integer', 'exists:supply_requests,id'],
            'previous_status_id' => ['nullable', 'integer', $statusRule],
            'new_status_id' => ['required', 'integer', $statusRule],
            'changed_by' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
