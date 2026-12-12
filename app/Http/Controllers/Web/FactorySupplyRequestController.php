<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SupplyRequest;
use App\Services\SupplyRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FactorySupplyRequestController extends Controller
{
    public function __construct(SupplyRequestService $supplyRequestService)
    {
        parent::__construct($supplyRequestService);
        $this->bladeFolder = 'factory.supply-requests';
    }

    /**
     * Accept a pending request, either fully or partially.
     */
    public function accept(
        Request $request,
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): RedirectResponse {
        $this->authorize('accept', $supplyRequest);
        $this->service->acceptForFactory(
            $request->user(),
            $supplyRequest,
            (float) $request->validate([
                'accepted_quantity' => [
                    'required',
                    'numeric',
                    'gt:0',
                    'max:' . $supplyRequest->requested_quantity,
                ],
            ])['accepted_quantity']
        );

        return $this->reviewResponse($roleSlug, $supplyRequest, 'Supply request accepted successfully.');
    }

    /**
     * Reject a pending request with a reason.
     */
    public function reject(
        Request $request,
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): RedirectResponse {
        $this->authorize('reject', $supplyRequest);
        $this->service->rejectForFactory(
            $request->user(),
            $supplyRequest,
            $request->validate([
                'rejection_reason' => ['required', 'string', 'max:2000'],
            ])['rejection_reason']
        );

        return $this->reviewResponse($roleSlug, $supplyRequest, 'Supply request rejected.');
    }

    private function reviewResponse(
        string $roleSlug,
        SupplyRequest $supplyRequest,
        string $message
    ): RedirectResponse {
        return redirect()
            ->route('role.factory.supply-requests.show', [
                'roleSlug' => $roleSlug,
                'supplyRequest' => $supplyRequest->id,
            ])
            ->with('success', $message);
    }
}
