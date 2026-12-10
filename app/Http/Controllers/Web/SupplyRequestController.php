<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Services\SupplyRequestEstimateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplyRequestController extends Controller
{
    /**
     * Display the supply request form for a selected factory.
     */
    public function create(Factory $factory)
    {
        abort_unless($factory->is_active, 404);

        $eligibleRegionIds = $factory->procurementAreas()
            ->where('is_active', true)
            ->pluck('region_id');

        $eligibleTownshipIds = $factory->procurementDistances()
            ->where('is_active', true)
            ->pluck('township_id');

        $townships = Township::query()
            ->whereHas('district', function ($query) use ($eligibleRegionIds) {
                $query->whereIn('region_id', $eligibleRegionIds);
            })
            ->whereIn('id', $eligibleTownshipIds)
            ->orderBy('name')
            ->get(['id', 'name', 'name_local']);

        return view('farmer.supply-requests.create', [
            'factory' => $factory,
            'townships' => $townships,
        ]);
    }

    /**
     * Return an estimate preview for the form.
     */
    public function estimate(
        Request $request,
        Factory $factory,
        SupplyRequestEstimateService $estimateService
    ) {
        abort_unless($factory->is_active, 404);

        $validated = $request->validate([
            'township_id' => [
                'required',
                'integer',
                'exists:townships,id',
            ],
            'requested_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:1000000',
            ],
            'expected_harvest_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
        ]);

        $township = Township::findOrFail($validated['township_id']);

        $estimate = $estimateService->calculate(
            $factory,
            $township,
            (float) $validated['requested_quantity'],
            $validated['expected_harvest_date']
        );

        return response()->json([
            'success' => true,
            'estimate' => [
                'currency' => $estimate['currency'],
                'requested_quantity' => $estimate['requested_quantity'],
                'distance_miles' => $estimate['distance_miles'],
                'cane_price_per_ton' => $estimate['cane_price_per_ton'],
                'gross_amount' => $estimate['gross_amount'],
                'transport_method' => $estimate['transport_method'],
                'transport_rate' => $estimate['transport_rate'],
                'transport_cost' => $estimate['transport_cost'],
                'labor_method' => $estimate['labor_method'],
                'labor_rate' => $estimate['labor_rate'],
                'labor_cost' => $estimate['labor_cost'],
                'other_deductions' => $estimate['other_deductions'],
                'net_amount' => $estimate['net_amount'],
                'warnings' => $estimate['warnings'],
            ],
        ]);
    }

    /**
     * Save a farmer's supply request and preferred payment destination.
     */
    public function submitRequest(
        Request $request,
        Factory $factory,
        SupplyRequestEstimateService $estimateService
    ) {
        abort_unless($factory->is_active, 404);

        $validated = $request->validate([
            'township_id' => [
                'required',
                'integer',
                'exists:townships,id',
            ],
            'farm_location' => [
                'required',
                'string',
                'max:255',
            ],
            'requested_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:1000000',
            ],
            'expected_harvest_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'additional_notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'method_type' => [
                'required',
                Rule::in([
                    'cash',
                    'mobile_wallet',
                    'bank_transfer',
                ]),
            ],
            'provider_name' => [
                'nullable',
                'string',
                'max:100',
                'required_if:method_type,mobile_wallet,bank_transfer',
            ],
            'account_holder_name' => [
                'nullable',
                'string',
                'max:150',
                'required_unless:method_type,cash',
            ],
            'account_number' => [
                'nullable',
                'string',
                'max:255',
                'required_unless:method_type,cash',
            ],
            'additional_information' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $township = Township::findOrFail($validated['township_id']);

        $estimate = $estimateService->calculate(
            $factory,
            $township,
            (float) $validated['requested_quantity'],
            $validated['expected_harvest_date']
        );

        $supplyRequest = DB::transaction(function () use (
            $request,
            $factory,
            $township,
            $validated,
            $estimate
        ) {
            $supplyRequest = SupplyRequest::create(array_merge(
                $estimate['snapshot'],
                [
                    'farmer_id' => $request->user()->id,
                    'factory_id' => $factory->id,
                    'township_id' => $township->id,
                    'farm_location' => $validated['farm_location'],
                    'requested_quantity' => $validated['requested_quantity'],
                    'expected_harvest_date' => $validated['expected_harvest_date'],
                    'additional_notes' => $validated['additional_notes'] ?? null,
                    'status' => SupplyRequest::STATUS_PENDING,
                ]
            ));

            $supplyRequest->paymentDetails()->create([
                'method_type' => $validated['method_type'],
                'provider_name' => $validated['provider_name'] ?? null,
                'account_holder_name' => $validated['account_holder_name'] ?? null,
                'account_number' => $validated['account_number'] ?? null,
                'additional_information' => $validated['additional_information'] ?? null,
            ]);

            return $supplyRequest;
        });

        return redirect()
            ->route('supply-requests.view-request', $supplyRequest)
            ->with('success', 'Your supply request has been submitted successfully.');
    }

    /**
     * Display the authenticated farmer's supply requests.
     */
    public function myRequest(Request $request)
    {
        $supplyRequests = SupplyRequest::query()
            ->with(['factory', 'township'])
            ->where('farmer_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('farmer.supply-requests.index', compact('supplyRequests'));
    }

    /**
     * Display one supply request belonging to the authenticated farmer.
     */
    public function viewRequest(Request $request, SupplyRequest $supplyRequest)
    {
        abort_unless(
            $supplyRequest->farmer_id === $request->user()->id,
            403
        );

        $supplyRequest->load([
            'factory',
            'township',
            'paymentDetails',
        ]);

        return view('farmer.supply-requests.show', compact('supplyRequest'));
    }

    /**
     * Cancel a pending request belonging to the authenticated farmer.
     */
    public function cancelRequest(Request $request, SupplyRequest $supplyRequest)
    {
        abort_unless(
            $supplyRequest->farmer_id === $request->user()->id,
            403
        );

        DB::transaction(function () use ($request, $supplyRequest) {
            $lockedRequest = SupplyRequest::query()
                ->whereKey($supplyRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== SupplyRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending supply requests can be cancelled.',
                ]);
            }

            $lockedRequest->update([
                'status' => SupplyRequest::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('supply-requests.view-request', $supplyRequest)
            ->with('success', 'Your supply request has been cancelled.');
    }
}
