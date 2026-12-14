<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FactoryJoinRequestService;

class FactoryJoinRequestController extends Controller
{
    public function __construct(
        FactoryJoinRequestService $factoryJoinRequestService
    ) {
        parent::__construct($factoryJoinRequestService);

        $this->bladeFolder = 'factory-join-requests';
    }

    protected function generateResponse(array $data = [], ?string $message = null)
    {
        if ($this->isApiRequest()) {
            return $this->apiResponse($data, 200, $message);
        }

        $redirect = redirect()->route('role.dashboard', [
            'roleSlug' => request()->route('roleSlug'),
        ]);

        return $message
            ? $redirect->with('success', $message)
            : $redirect;
    }
}

