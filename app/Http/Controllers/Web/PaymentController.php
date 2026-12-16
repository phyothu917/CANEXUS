<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Requests\PreparePaymentRequest;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    private readonly PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        parent::__construct($paymentService);
        $this->paymentService = $paymentService;
        $this->bladeFolder = 'payment';
    }

    public function recordPayment(PaymentRequest $request): RedirectResponse
    {
        $payment = $this->paymentService->recordPayment($request->validated());

        return redirect()
            ->route('role.payments.show', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $payment->id,
            ])
            ->with('success', 'Payment recorded successfully.');
    }

    public function preparePayables(PreparePaymentRequest $request): RedirectResponse
    {
        $supplyRequestId = (int) $request->validated('supply_request_id');
        $createdCount = $this->paymentService->preparePayablesForSupplyRequest($supplyRequestId);

        return redirect()
            ->route('role.payments.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'outstanding',
            ])
            ->with('open_payment_request_id', $supplyRequestId)
            ->with(
                'success',
                $createdCount > 0
                    ? 'Delivery payable calculated using the effective factory price and cost settings.'
                    : 'Delivery payables were already calculated.'
            );
    }

    public function markPaid(int $id): RedirectResponse
    {
        $payment = $this->paymentService->findById($id);
        abort_unless($payment instanceof Payment, 404);
        $this->authorize('update', $payment);
        $this->paymentService->markPendingPaymentPaid($payment);

        return back()->with('success', 'Payment marked as paid.');
    }

    public function cancelPending(int $id): RedirectResponse
    {
        $payment = $this->paymentService->findById($id);
        abort_unless($payment instanceof Payment, 404);
        $this->authorize('update', $payment);
        $this->paymentService->cancelPendingPayment($payment);

        return back()->with('success', 'Pending payment cancelled.');
    }

    public function myPayments(): View
    {
        $farmer = request()->user();
        abort_unless($farmer instanceof User, 403);

        return view('farmer.payments.index', [
            'payments' => $this->paymentService->myPaymentsFor($farmer),
            'pendingPayments' => $this->paymentService->pendingFarmerPaymentsFor($farmer),
        ]);
    }

    public function myPendingPaymentDetails(int $supplyRequestId): View
    {
        $farmer = request()->user();
        abort_unless($farmer instanceof User, 403);

        return view('farmer.payments.details', [
            'detailsType' => 'pending',
            'pendingPayment' => $this->paymentService
                ->pendingFarmerPaymentDetailsFor($farmer, $supplyRequestId),
        ]);
    }

    public function myPaymentDetails(Payment $payment): View
    {
        $farmer = request()->user();
        abort_unless($farmer instanceof User, 403);

        return view('farmer.payments.details', [
            'detailsType' => 'payment',
            'paymentDetail' => $this->paymentService->farmerPaymentDetailsFor($farmer, $payment),
        ]);
    }

    public function proof(Payment $payment): StreamedResponse
    {
        $this->authorize('view', $payment);

        $proof = $payment->proof;
        abort_unless(
            $proof && Storage::disk('private')->exists($proof->url),
            404
        );

        $response = Storage::disk('private')->response(
            $proof->url,
            $proof->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
