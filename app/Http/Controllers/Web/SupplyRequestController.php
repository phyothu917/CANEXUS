<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplyRequestEstimateRequest;
use App\Models\Factory;
use App\Models\SupplyRequest;
use App\Services\SupplyRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use App\Http\Requests\SupplyRequestRequest;
use App\Models\User;

class SupplyRequestController extends Controller
{
    public function __construct(SupplyRequestService $supplyRequestService)
    {
        parent::__construct($supplyRequestService);

        $this->bladeFolder = 'farmer.supply-requests';
    }

    public function createPage(?Factory $factory = null)
    {
        $this->authorize('create', SupplyRequest::class);

        if ($factory && $this->service->isSeasonAtCapacity($factory)) {
            return redirect()->route('factories.show', Str::slug($factory->name));
        }

        return parent::createPage();
    }

    public function estimate(SupplyRequestEstimateRequest $request, Factory $factory): JsonResponse
    {
        $data = $request->validated();

        $estimate = $this->service->estimateForFactory(
            $request->user(),
            $factory,
            $data['township'],
            (float) $data['requested_quantity'],
            $data['expected_harvest_date']
        );

        return response()->json(['estimate' => $estimate]);
    }

    public function submit(SupplyRequestRequest $request, Factory $factory): RedirectResponse
    {
        $supplyRequest = $this->service->submitForFarmer(
            $request->user(),
            $factory,
            $request->validated()
        );

        return redirect()
            ->route('supply-requests.show', $supplyRequest)
            ->with('success', 'Your supply request was submitted successfully.');
    }

    public function myDeliveries(Request $request)
    {
        $farmer = $request->user();
        abort_unless($farmer instanceof User, 403);

        return view('farmer.deliveries.index', [
            'trips' => $this->service->myDeliveriesFor($farmer),
        ]);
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
