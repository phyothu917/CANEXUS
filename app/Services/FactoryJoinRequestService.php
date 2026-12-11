<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Repositories\FactoryJoinRequestRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FactoryJoinRequestService extends Common
{
    public function __construct(
        FactoryJoinRequestRepository $factoryJoinRequestRepository
    ) {
        parent::__construct($factoryJoinRequestRepository);
    }

    public function cancelApplication(int $requestId, int $userId): void
    {
        $joinRequest = FactoryJoinRequest::query()
            ->whereKey($requestId)
            ->where('user_id', $userId)
            ->where('status', FactoryJoinRequest::STATUS_PENDING)
            ->firstOrFail();

        $joinRequest->delete();
        $this->forgetCache(FactoryJoinRequest::class);
    }

    /**
     * Approve or reject an application as its Factory Account.
     */
    public function reviewApplication(
        int $factoryId,
        int $requestId,
        string $status,
        ?string $rejectionReason = null
    ): FactoryJoinRequest {
        $user = Auth::user();

        if (!$user || $user->role?->name !== 'factory_account') {
            abort(403);
        }

        if (!in_array($status, [
            FactoryJoinRequest::STATUS_APPROVED,
            FactoryJoinRequest::STATUS_REJECTED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid application decision.',
            ]);
        }

        if (
            $status === FactoryJoinRequest::STATUS_REJECTED
            && blank($rejectionReason)
        ) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        $factory = Factory::query()
            ->where('user_id', $user->id)
            ->whereKey($factoryId)
            ->firstOrFail();

        return DB::transaction(function () use (
            $requestId,
            $status,
            $rejectionReason,
            $user,
            $factory
        ) {
            $joinRequest = FactoryJoinRequest::query()
                ->whereKey($requestId)
                ->where('factory_id', $factory->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($joinRequest->status !== FactoryJoinRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'This application has already been reviewed.',
                ]);
            }

            if ($status === FactoryJoinRequest::STATUS_APPROVED) {
                FactoryMembership::updateOrCreate(
                    [
                        'factory_id' => $factory->id,
                        'user_id' => $joinRequest->user_id,
                    ],
                    [
                        'status' => FactoryMembership::STATUS_ACTIVE,
                    ]
                );

                $joinRequest->rejection_reason = null;
            } else {
                $joinRequest->rejection_reason = $rejectionReason;
            }

            $joinRequest->status = $status;
            $joinRequest->reviewed_by = $user->id;
            $joinRequest->reviewed_at = now();
            $joinRequest->save();

            $this->forgetCache(FactoryJoinRequest::class);
            $this->forgetCache(FactoryMembership::class);

            return $joinRequest->load([
                'factory',
                'user',
                'requestedRole',
                'reviewer',
            ]);
        });
    }
}
