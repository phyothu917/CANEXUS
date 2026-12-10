<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryJoinRequestService;

use App\Http\Requests\ReviewFactoryJoinRequestRequest;
use Illuminate\Http\RedirectResponse;

class FactoryJoinRequestController extends Controller
{
    public function __construct(
        FactoryJoinRequestService $factoryJoinRequestService
    ) {
        parent::__construct($factoryJoinRequestService);
    }


    public function reviewApplication(
        ReviewFactoryJoinRequestRequest $request,
        int $factory,
        int $id
    ): RedirectResponse {
        $data = $request->validated();

        $this->service->reviewApplication(
            $factory,
            $id,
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
}
