<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\User;
use App\Services\FactoryMembershipService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FactoryMembershipController extends Controller
{
    public function __construct(FactoryMembershipService $factoryMembershipService)
    {
        parent::__construct($factoryMembershipService);

        $this->bladeFolder = 'factory-memberships';
    }

    public function profileImage(string $roleSlug, User $user): StreamedResponse
    {
        $this->authorize('viewAny', FactoryMembership::class);

        $currentUser = request()->user();
        abort_unless($currentUser instanceof User, 403);

        $factoryId = (int) ($currentUser->factory?->getKey() ?? 0);
        abort_unless(
            FactoryMembership::query()
                ->where('factory_id', $factoryId)
                ->where('user_id', $user->getKey())
                ->exists(),
            404
        );

        $media = $user->profileImage();
        abort_unless($media && Storage::disk('private')->exists($media->url), 404);

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
    }

    public function membershipDetails(string $roleSlug, FactoryMembership $membership)
    {
        $this->authorize('viewAny', FactoryMembership::class);

        $currentUser = request()->user();
        abort_unless($currentUser instanceof User, 403);

        $factoryId = (int) ($currentUser->factory?->getKey() ?? 0);
        abort_unless((int) $membership->factory_id === $factoryId, 404);

        $membership->loadMissing(['user.role', 'user.media']);
        $joinRequest = $membership->user
            ? FactoryJoinRequest::query()
                ->where('factory_id', $factoryId)
                ->where('user_id', $membership->user_id)
                ->where('status', FactoryJoinRequest::STATUS_APPROVED)
                ->with('requestedRole')
                ->orderByDesc('reviewed_at')
                ->orderByDesc('id')
                ->first()
            : null;

        return view('factory-memberships.show', [
            'membership' => $membership,
            'joinRequest' => $joinRequest,
        ]);
    }
}
