<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplyRequestAcceptRequest;
use App\Http\Requests\SupplyRequestRejectRequest;
use App\Http\Requests\CancelRemainingSupplyRequestRequest;
use App\Models\SupplyRequest;
use App\Services\SupplyRequestService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FactorySupplyRequestController extends Controller
{
    public function __construct(SupplyRequestService $supplyRequestService)
    {
        parent::__construct($supplyRequestService);
        $this->bladeFolder = 'factory.supply-requests';
    }

    public function farmerProfileImage(
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): StreamedResponse {
        $this->authorize('view', $supplyRequest);

        $farmer = $supplyRequest->farmer;
        abort_unless($farmer, 404);

        $media = $farmer->profileImage();
        abort_unless($media && Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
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
            $request->validated('transport_start_date'),
            $request->validated('transport_end_date'),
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

    public function cancelRemaining(
        CancelRemainingSupplyRequestRequest $request,
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): RedirectResponse {
        $this->authorize('cancelRemainingQuantity', $supplyRequest);

        $this->service->cancelRemainingForFactory(
            $request->user(),
            $supplyRequest,
            $request->validated('cancellation_reason')
        );

        if ($request->boolean('return_to_assigned')) {
            return redirect()
                ->route('role.assigned-supply-requests.index', ['roleSlug' => $roleSlug])
                ->with('success', 'Remaining supply quantity cancelled.');
        }

        return $this->reviewResponse(
            $roleSlug,
            $supplyRequest,
            'Remaining supply quantity cancelled.'
        );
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
