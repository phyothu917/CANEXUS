<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FactoryJoinRequestRequest;
use App\Http\Requests\ReviewFactoryJoinRequestRequest;
use App\Services\FactoryJoinRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FactoryJoinRequestController extends Controller
{
    public function __construct(
        FactoryJoinRequestService $factoryJoinRequestService
    ) {
        parent::__construct($factoryJoinRequestService);

        $this->bladeFolder = 'factory-join-requests';
    }

    public function applyApplication(FactoryJoinRequestRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('role.dashboard', [
            'roleSlug' => $request->route('roleSlug'),
        ])->with('success', 'Factory application submitted successfully.');
    }

    /**
     * Approve or reject a staff application.
     */
    public function reviewApplication(
        ReviewFactoryJoinRequestRequest $request,
        $factory,
        $id
    ): RedirectResponse {
        $data = $request->validated();
        $factoryId = (int) $request->route('factory');
        $requestId = (int) $request->route('id');

        $this->service->reviewApplication(
            $factoryId,
            $requestId,
            $data['status'],
            $data['rejection_reason'] ?? null
        );

        return back()->with(
            'success',
            $data['status'] === 'approved'
                ? 'Staff application approved successfully.'
                : 'Staff application rejected successfully.'
        );
    }

    public function cancelApplication(Request $request, $id): RedirectResponse
    {
        $this->service->cancelApplication(
            (int) $request->route('id'),
            $request->user()->id
        );

        return redirect()->route('role.dashboard', [
            'roleSlug' => $request->route('roleSlug'),
        ]);
    }
}
