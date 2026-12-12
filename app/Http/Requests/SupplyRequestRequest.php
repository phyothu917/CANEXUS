<?php

namespace App\Http\Requests;

use App\Models\Factory;
use App\Models\MasterDataItem;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Models\User;
use App\Services\SupplyRequestService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplyRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SupplyRequest::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'farm_id' => [
                'nullable',
                'integer',
                Rule::exists('farms', 'id')->where('user_id', $this->user()?->id),
            ],
            'farm_location' => ['required_without:farm_id', 'nullable', 'string', 'max:255'],
            'requested_quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'expected_harvest_date' => ['required', 'date', 'after_or_equal:today'],
            'additional_notes' => ['nullable', 'string', 'max:2000'],
            'method_type' => ['required', 'in:mobile_wallet,bank_transfer,cash'],
            'provider_name' => ['required_unless:method_type,cash', 'nullable', 'string', 'max:100'],
            'account_holder_name' => ['required_unless:method_type,cash', 'nullable', 'string', 'max:150'],
            'account_number' => ['required_unless:method_type,cash', 'nullable', 'string', 'max:255'],
            'additional_information' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        if ($key !== null) {
            return data_get($data, $key, $default);
        }

        $farmer = $this->user();
        abort_unless($farmer instanceof User, 401);

        $factoryParameter = $this->route('factory');
        $factory = $factoryParameter instanceof Factory
            ? $factoryParameter
            : Factory::query()->findOrFail((int) $factoryParameter);
        $township = Township::query()->findOrFail((int) $data['township_id']);
        $farm = null;
        $farmLocation = $data['farm_location'] ?? null;

        if (! empty($data['farm_id'])) {
            $farm = $farmer->farms()
                ->with([
                    'addresses.township',
                    'addresses.ward.township',
                    'addresses.street.ward.township',
                ])
                ->findOrFail((int) $data['farm_id']);
            $farmAddress = $farm->addresses->first();
            $farmTownshipId = $farmAddress?->street?->ward?->township?->id
                ?? $farmAddress?->ward?->township?->id
                ?? $farmAddress?->township?->id;

            if ($farmTownshipId !== null && (int) $farmTownshipId !== (int) $township->id) {
                throw ValidationException::withMessages([
                    'farm_id' => 'The selected farm must have a saved address in the selected township.',
                ]);
            }

            $farmLocation = $farmAddress?->address_line ?: $farm->farm_name;
        }

        $supplyRequestService = app(SupplyRequestService::class);
        $eligibleTownships = $supplyRequestService->eligibleTownshipsFor($farmer, $factory);
        $estimate = $eligibleTownships->contains('id', $township->id)
            ? $supplyRequestService->estimateForFactory(
                $farmer,
                $factory,
                $township,
                (float) $data['requested_quantity'],
                $data['expected_harvest_date']
            )
            : null;
        $season = $factory->procurementSeasons()
            ->orderByDesc('starting_date')
            ->orderByDesc('id')
            ->first();

        if (! $season) {
            throw ValidationException::withMessages([
                'factory' => 'This factory has no procurement season available for supply requests.',
            ]);
        }

        $paymentDetails = [
            'method_type' => $data['method_type'],
            'provider_name' => $data['provider_name'] ?? null,
            'account_holder_name' => $data['account_holder_name'] ?? null,
            'account_number' => $data['account_number'] ?? null,
            'additional_information' => $data['additional_information'] ?? null,
        ];
        unset(
            $data['method_type'],
            $data['provider_name'],
            $data['account_holder_name'],
            $data['account_number'],
            $data['additional_information']
        );

        $pendingStatusId = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'supply-request-status'))
            ->where('key', 'pending')
            ->firstOrFail()
            ->getKey();

        return array_merge(
            $estimate['snapshot'] ?? [],
            $data,
            [
                'farmer_id' => $farmer->id,
                'factory_id' => $factory->id,
                'procurement_season_id' => $season->id,
                'township_id' => $township->id,
                'farm_id' => $farm?->id,
                'farm_name_snapshot' => $farm?->farm_name,
                'farm_location' => $farmLocation,
                'status_id' => $pendingStatusId,
                'paymentDetails' => $paymentDetails,
            ]
        );
    }
}
