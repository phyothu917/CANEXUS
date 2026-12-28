<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FactoryJoinRequest;
use App\Models\User;
use App\Services\FactoryJoinRequestService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FactoryJoinRequestController extends Controller
{
    public function __construct(
        FactoryJoinRequestService $factoryJoinRequestService
    ) {
        parent::__construct($factoryJoinRequestService);

        $this->bladeFolder = 'factory-join-requests';
    }

    public function applicantProfileImage(
        string $roleSlug,
        FactoryJoinRequest $joinRequest
    ): StreamedResponse {
        $currentUser = request()->user();
        abort_unless($currentUser instanceof User, 403);

        $factoryId = (int) ($currentUser->factory?->getKey() ?? 0);
        abort_unless(
            $factoryId > 0 && (int) $joinRequest->factory_id === $factoryId,
            404
        );

        $joinRequest->loadMissing('user.media');
        $media = $joinRequest->user?->profileImage();
        abort_unless($media && Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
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

