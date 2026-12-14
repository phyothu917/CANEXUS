<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplyRequestAcceptRequest;
use App\Http\Requests\SupplyRequestRejectRequest;
use App\Models\SupplyRequest;
use App\Services\SupplyRequestService;
use Illuminate\Http\RedirectResponse;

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
        SupplyRequestAcceptRequest $request,
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): RedirectResponse {
        $this->service->acceptForFactory(
            $request->user(),
            $supplyRequest,
            (float) $request->validated('accepted_quantity'),
            $request->validated('transport_scheduled_at'),
            (int) $request->validated('transport_team_id'),
            $request->validated('transport_note')
        );

        return $this->reviewResponse($roleSlug, $supplyRequest, 'Supply request accepted successfully.');
    }

    /**
     * Reject a pending request with a reason.
     */
    public function reject(
        SupplyRequestRejectRequest $request,
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): RedirectResponse {
        $this->service->rejectForFactory(
            $request->user(),
            $supplyRequest,
            $request->validated('rejection_reason')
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
