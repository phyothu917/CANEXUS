<?php

namespace App\Services;

use App\Models\DeliveryRecord;
use App\Models\Payment;
use App\Models\SupplyRequest;
use App\Models\TripAssignment;
use App\Models\User;
use App\Notifications\FarmerActivityNotification;
use LogicException;

class FarmerNotificationService
{
    public function supplyRequestReviewed(SupplyRequest $supplyRequest): void
    {
        $supplyRequest->loadMissing(['farmer', 'factory', 'statusItem']);
        $status = $supplyRequest->statusItem?->key;

        if (! in_array($status, ['accepted', 'rejected'], true)) {
            return;
        }

        $factoryName = $supplyRequest->factory?->name ?? 'The factory';
        $requestNumber = $supplyRequest->request_number;

        if ($status === 'accepted') {
            $title = 'Supply request accepted';
            $collectionWindow = $supplyRequest->transport_start_date && $supplyRequest->transport_end_date
                ? sprintf(
                    ' We plan to bring your sugarcane between %s and %s.',
                    $supplyRequest->transport_start_date->format('d M Y'),
                    $supplyRequest->transport_end_date->format('d M Y')
                )
                : '';
            $message = sprintf(
                '%s accepted request %s for %s tons.%s',
                $factoryName,
                $requestNumber,
                number_format((float) $supplyRequest->accepted_quantity, 2),
                $collectionWindow
            );
        } else {
            $title = 'Supply request rejected';
            $message = sprintf(
                '%s rejected request %s.%s',
                $factoryName,
                $requestNumber,
                $supplyRequest->rejection_reason
                    ? ' Reason: '.$supplyRequest->rejection_reason
                    : ''
            );
        }

        $this->notify(
            $supplyRequest->farmer,
            'supply_request',
            $title,
            $message,
            route('supply-requests.show', ['supplyRequest' => $supplyRequest->id])
        );
    }

    public function remainingSupplyCancelled(SupplyRequest $supplyRequest): void
    {
        $supplyRequest->loadMissing(['farmer', 'factory']);
        $factoryName = $supplyRequest->factory?->name ?? 'The factory';
        $cancelledAt = $supplyRequest->cancelled_at?->format('d M Y') ?? 'today';

        $this->notify(
            $supplyRequest->farmer,
            'supply_request',
            'Factory cancelled remaining supply',
            sprintf(
                '%s cancelled %s tons of remaining quantity on supply request %s on %s. Reason: %s',
                $factoryName,
                number_format((float) $supplyRequest->cancelled_quantity, 2),
                $supplyRequest->request_number,
                $cancelledAt,
                $supplyRequest->cancellation_reason
            ),
            route('supply-requests.show', ['supplyRequest' => $supplyRequest->id])
        );
    }

    public function tripAssigned(TripAssignment $trip): void
    {
        $supplyRequest = $this->supplyRequestForTrip($trip);
        $tripLabel = $trip->trip_code ?: 'Trip '.$trip->trip_number;
        $scheduledText = $trip->scheduled_at
            ? ' Scheduled for '.$trip->scheduled_at->format('M j, Y g:i A').'.'
            : '';

        $this->notify(
            $supplyRequest->farmer,
            'delivery',
            'Trip assigned',
            sprintf(
                '%s has been assigned to supply request %s.%s',
                $tripLabel,
                $supplyRequest->request_number,
                $scheduledText
            ),
            route('supply-requests.show', ['supplyRequest' => $supplyRequest->id])
        );
    }

    public function tripStatusChanged(TripAssignment $trip, string $status): void
    {
        $updates = [
            'assigned' => ['Trip assigned', 'has been assigned'],
            'in_transit' => ['Trip in transit', 'is on its way to the factory'],
            'arrived' => ['Trip arrived', 'has arrived at the factory and is awaiting weighing'],
            'failed' => ['Trip update', 'could not be completed'],
            'cancelled' => ['Trip cancelled', 'was cancelled by the factory'],
        ];

        if (! isset($updates[$status])) {
            return;
        }

        $supplyRequest = $this->supplyRequestForTrip($trip);
        $tripLabel = $trip->trip_code ?: 'Trip '.$trip->trip_number;
        [$title, $statusText] = $updates[$status];

        $this->notify(
            $supplyRequest->farmer,
            'delivery',
            $title,
            sprintf(
                '%s %s for supply request %s.',
                $tripLabel,
                $statusText,
                $supplyRequest->request_number
            ),
            route('supply-requests.show', ['supplyRequest' => $supplyRequest->id])
        );
    }

    public function deliveryRecorded(DeliveryRecord $deliveryRecord): void
    {
        $deliveryRecord->loadMissing('tripAssignment.supplyRequest.farmer');
        $supplyRequest = $deliveryRecord->tripAssignment?->supplyRequest;

        if (! $supplyRequest instanceof SupplyRequest) {
            throw new LogicException('A weighed delivery is missing its supply request.');
        }

        $this->notify(
            $supplyRequest->farmer,
            'delivery',
            'Delivery weighed',
            sprintf(
                'Delivery for request %s was recorded at %s tons.',
                $supplyRequest->request_number,
                number_format((float) $deliveryRecord->net_weight_tons, 2)
            ),
            route('supply-requests.show', ['supplyRequest' => $supplyRequest->id])
        );
    }

    public function paymentRecorded(Payment $payment): void
    {
        $payment->loadMissing(['farmer', 'factory', 'paymentStatus']);
        $status = $payment->paymentStatus?->key ?? 'recorded';
        $statusLabel = $payment->paymentStatus?->label ?? ucfirst($status);
        $factoryName = $payment->factory?->name ?? 'The factory';

        $this->notify(
            $payment->farmer,
            'payment',
            $status === 'paid' ? 'Payment marked paid' : 'Payment recorded',
            sprintf(
                '%s recorded a %s payment of %s %s.',
                $factoryName,
                strtolower($statusLabel),
                number_format((float) $payment->amount, 2),
                $payment->currency
            ),
            route('my-payments.payments.show', ['payment' => $payment->id])
        );
    }

    public function paymentStatusChanged(Payment $payment, string $status): void
    {
        if (! in_array($status, ['paid', 'cancelled'], true)) {
            return;
        }

        $payment->loadMissing(['farmer', 'factory']);
        $factoryName = $payment->factory?->name ?? 'The factory';
        $title = $status === 'paid' ? 'Payment marked paid' : 'Payment cancelled';
        $message = $status === 'paid'
            ? sprintf(
                '%s marked your payment of %s %s as paid.',
                $factoryName,
                number_format((float) $payment->amount, 2),
                $payment->currency
            )
            : sprintf(
                '%s cancelled your pending payment of %s %s.',
                $factoryName,
                number_format((float) $payment->amount, 2),
                $payment->currency
            );

        $this->notify(
            $payment->farmer,
            'payment',
            $title,
            $message,
            route('my-payments.payments.show', ['payment' => $payment->id])
        );
    }

    private function supplyRequestForTrip(TripAssignment $trip): SupplyRequest
    {
        $trip->loadMissing('supplyRequest.farmer');
        $supplyRequest = $trip->supplyRequest;

        if (! $supplyRequest instanceof SupplyRequest) {
            throw new LogicException('A trip assignment is missing its supply request.');
        }

        return $supplyRequest;
    }

    private function notify(
        ?User $farmer,
        string $category,
        string $title,
        string $message,
        string $url
    ): void {
        if (! $farmer instanceof User) {
            throw new LogicException('A Farmer notification event is missing its recipient.');
        }

        if (strtolower($farmer->role?->name ?? '') !== 'user') {
            return;
        }

        $farmer->notify(new FarmerActivityNotification(
            $category,
            $title,
            $message,
            $url
        ));
    }
}
