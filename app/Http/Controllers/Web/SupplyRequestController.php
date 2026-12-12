<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\SupplyRequest;
use App\Models\Township;
use App\Services\SupplyRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplyRequestController extends Controller
{
    public function __construct(SupplyRequestService $supplyRequestService)
    {
        parent::__construct($supplyRequestService);

        $this->bladeFolder = 'farmer.supply-requests';
    }

    public function estimate(Request $request, Factory $factory): JsonResponse
    {
        $this->authorize('create', SupplyRequest::class);

        $data = $request->validate([
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'requested_quantity' => ['required', 'numeric', 'gt:0'],
            'expected_harvest_date' => ['required', 'date'],
        ]);

        $estimate = $this->service->estimateForFactory(
            $request->user(),
            $factory,
            Township::findOrFail($data['township_id']),
            (float) $data['requested_quantity'],
            $data['expected_harvest_date']
        );

        return response()->json(['estimate' => $estimate]);
    }

    /**
     * Cancel a pending request belonging to the authenticated farmer.
     */
    public function cancelRequest(Request $request, SupplyRequest $supplyRequest)
    {
        $this->authorize('cancel', $supplyRequest);
        $this->service->cancelForFarmer($request->user(), $supplyRequest);

        return redirect()
            ->route('supply-requests.show', $supplyRequest)
            ->with('success', 'Your supply request has been cancelled.');
    }
}
