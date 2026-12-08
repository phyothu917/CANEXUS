<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\FactoryMembership;
use App\Models\SupplyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FactorySupplyRequestController extends Controller
{
    /**
     * Resolve the active factory belonging to the authenticated user.
     */
    private function currentFactory(): Factory
    {
        $user = auth()->user();
        $user->loadMissing('role');

        // Factory Account: access its own factory.
        if ($user->role?->name === 'factory_account') {
            return $user->factory()
                ->where('is_active', true)
                ->firstOrFail();
        }

        // Factory Manager: access an active factory only through
        // an approved membership.
        if ($user->role?->name === 'factory_manager') {
            $membership = $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_APPROVED)
                ->whereHas('factory', function ($query) {
                    $query->where('is_active', true);
                })
                ->with('factory')
                ->first();

            abort_unless($membership?->factory, 403);

            return $membership->factory;
        }

        abort(403, 'You are not authorized to manage factory supply requests.');
    }

    /**
     * Ensure the request belongs to the current user's factory.
     */
    private function ensureFactoryOwnsRequest(
        SupplyRequest $supplyRequest,
        Factory $factory
    ): void {
        abort_unless(
            (int) $supplyRequest->factory_id === (int) $factory->id,
            404
        );
    }

    /**
     * Display incoming requests for the current factory.
     */
    public function index(string $roleSlug): View
    {
        $factory = $this->currentFactory();

        $baseQuery = SupplyRequest::query()
            ->where('factory_id', $factory->id);

        $pendingCount = (clone $baseQuery)
            ->where('status', SupplyRequest::STATUS_PENDING)
            ->count();

        $acceptedCount = (clone $baseQuery)
            ->where('status', SupplyRequest::STATUS_ACCEPTED)
            ->count();

        $rejectedCount = (clone $baseQuery)
            ->where('status', SupplyRequest::STATUS_REJECTED)
            ->count();

        $supplyRequests = (clone $baseQuery)
            ->with(['farmer', 'township'])
            ->latest()
            ->paginate(15);

        return view('factory.supply-requests.index', compact(
            'factory',
            'supplyRequests',
            'pendingCount',
            'acceptedCount',
            'rejectedCount'
        ));
    }

    /**
     * Display one incoming request.
     */
    public function show(
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): View {
        $factory = $this->currentFactory();

        $this->ensureFactoryOwnsRequest($supplyRequest, $factory);

        $supplyRequest->load([
            'farmer',
            'township',
            'paymentDetails',
            'reviewer',
        ]);

        return view('factory.supply-requests.show', compact(
            'factory',
            'supplyRequest'
        ));
    }

    /**
     * Accept a pending request, either fully or partially.
     */
    public function accept(
        Request $request,
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): RedirectResponse {
        $factory = $this->currentFactory();

        $this->ensureFactoryOwnsRequest($supplyRequest, $factory);

        $validated = $request->validate([
            'accepted_quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],
        ]);

        DB::transaction(function () use (
            $supplyRequest,
            $factory,
            $validated
        ) {
            $lockedRequest = SupplyRequest::query()
                ->lockForUpdate()
                ->findOrFail($supplyRequest->id);

            $this->ensureFactoryOwnsRequest($lockedRequest, $factory);

            abort_unless(
                $lockedRequest->status === SupplyRequest::STATUS_PENDING,
                409,
                'This request has already been reviewed.'
            );

            $acceptedQuantity = (float) $validated['accepted_quantity'];
            $requestedQuantity = (float) $lockedRequest->requested_quantity;

            abort_if(
                $acceptedQuantity > $requestedQuantity,
                422,
                'Accepted quantity cannot exceed the requested quantity.'
            );

            $lockedRequest->update([
                'accepted_quantity' => $acceptedQuantity,
                'status' => SupplyRequest::STATUS_ACCEPTED,
                'rejection_reason' => null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('role.factory.supply-requests.show', [
                'roleSlug' => $roleSlug,
                'supplyRequest' => $supplyRequest->id,
            ])
            ->with('success', 'Supply request accepted successfully.');
    }

    /**
     * Reject a pending request with a reason.
     */
    public function reject(
        Request $request,
        string $roleSlug,
        SupplyRequest $supplyRequest
    ): RedirectResponse {
        $factory = $this->currentFactory();

        $this->ensureFactoryOwnsRequest($supplyRequest, $factory);

        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use (
            $supplyRequest,
            $factory,
            $validated
        ) {
            $lockedRequest = SupplyRequest::query()
                ->lockForUpdate()
                ->findOrFail($supplyRequest->id);

            $this->ensureFactoryOwnsRequest($lockedRequest, $factory);

            abort_unless(
                $lockedRequest->status === SupplyRequest::STATUS_PENDING,
                409,
                'This request has already been reviewed.'
            );

            $lockedRequest->update([
                'accepted_quantity' => null,
                'status' => SupplyRequest::STATUS_REJECTED,
                'rejection_reason' => $validated['rejection_reason'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('role.factory.supply-requests.show', [
                'roleSlug' => $roleSlug,
                'supplyRequest' => $supplyRequest->id,
            ])
            ->with('success', 'Supply request rejected.');
    }
}
