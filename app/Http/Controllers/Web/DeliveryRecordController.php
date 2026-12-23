<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryRecordRequest;
use App\Models\DeliveryRecord;
use App\Models\User;
use App\Services\DeliveryRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DeliveryRecordController extends Controller
{
    public function __construct(private DeliveryRecordService $deliveryRecordService)
    {
        parent::__construct($deliveryRecordService);
    }

    public function incoming(): View
    {
        $this->authorize('viewAny', DeliveryRecord::class);
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('warehouse.incoming-deliveries', [
            'trips' => $this->deliveryRecordService->incomingTrips($user),
        ]);
    }

    public function markArrived(string $roleSlug, string $tripAssignmentId): JsonResponse|RedirectResponse
    {
        $this->authorize('markArrived', DeliveryRecord::class);
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        $this->deliveryRecordService->markTripArrived($user, (int) $tripAssignmentId);

        $message = 'Trip marked arrived / collected. It is now available for weighing.';

        if (request()->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()
            ->route('role.incoming-deliveries.index', ['roleSlug' => $roleSlug])
            ->with('success', $message);
    }

    public function pending(): View
    {
        $this->authorize('viewAny', DeliveryRecord::class);
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('warehouse.weighing-pending', [
            'trips' => $this->deliveryRecordService->tripsAwaitingWeighing($user),
            'stockBalance' => $this->deliveryRecordService->stockBalance($user),
        ]);
    }

    public function record(DeliveryRecordRequest $request): RedirectResponse
    {
        $this->authorize('create', DeliveryRecord::class);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $data = $request->validated();
        $deliveryRecord = $this->deliveryRecordService->recordWeighing($user, $data);

        return redirect()
            ->route('role.weighing.pending', ['roleSlug' => $request->route('roleSlug')])
            ->with('weighbridgeTicket', [
                'number' => $deliveryRecord->weighbridge_ticket_number,
                'tripAssignmentId' => $deliveryRecord->trip_assignment_id,
                'tripNumber' => $deliveryRecord->tripAssignment?->trip_number,
                'requestNumber' => $deliveryRecord->tripAssignment?->supplyRequest?->request_number,
                'grossWeight' => $deliveryRecord->gross_weight_tons,
                'tareWeight' => $deliveryRecord->tare_weight_tons,
                'netWeight' => $deliveryRecord->net_weight_tons,
                'weighedAt' => $deliveryRecord->weighed_at?->format('M j, Y g:i A'),
            ]);
    }

    public function cancelWeighing(string $roleSlug, string $tripAssignmentId): RedirectResponse
    {
        $this->authorize('cancel', DeliveryRecord::class);
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        $this->deliveryRecordService->cancelWeighing($user, (int) $tripAssignmentId);

        return redirect()
            ->route('role.weighing.pending', ['roleSlug' => $roleSlug])
            ->with('success', 'Weighing canceled. The trip is available for reweighing.');
    }

    public function stockIn(): View
    {
        $this->authorize('viewStockIn', DeliveryRecord::class);
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('warehouse.stock-in', [
            'transactions' => $this->deliveryRecordService->stockInTransactions($user),
            'stockBalance' => $this->deliveryRecordService->stockBalance($user),
        ]);
    }

    public function factoryDeliveryRecords(): View
    {
        $this->authorize('viewFactoryDeliveryRecords', DeliveryRecord::class);
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('factory.delivery-records', [
            'trips' => $this->deliveryRecordService->collectedTripsForFactory($user),
        ]);
    }

    public function factoryWeighingRecords(): View
    {
        $this->authorize('viewFactoryWeighingRecords', DeliveryRecord::class);
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return view('factory.weighing-records', [
            'records' => $this->deliveryRecordService->weighingRecordsForFactory($user),
        ]);
    }
}
