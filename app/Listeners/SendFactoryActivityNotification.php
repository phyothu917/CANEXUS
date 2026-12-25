<?php

namespace App\Listeners;

use App\Events\DeliveryRecorded;
use App\Events\FactoryJoinRequestSubmitted;
use App\Events\FarmerPaymentRecorded;
use App\Events\FarmerPaymentStatusChanged;
use App\Events\SupplyRequestCancelled;
use App\Events\SupplyRequestReviewed;
use App\Events\SupplyRequestSubmitted;
use App\Events\TripAssigned;
use App\Events\TripStatusChanged;
use App\Services\FactoryNotificationService;
use LogicException;

class SendFactoryActivityNotification
{
    public function __construct(
        private readonly FactoryNotificationService $notifications
    ) {}

    public function handle(
        SupplyRequestSubmitted|SupplyRequestCancelled|SupplyRequestReviewed|FactoryJoinRequestSubmitted|TripAssigned|TripStatusChanged|DeliveryRecorded|FarmerPaymentRecorded|FarmerPaymentStatusChanged $event
    ): void {
        if ($event instanceof SupplyRequestSubmitted) {
            $this->notifications->supplyRequestSubmitted($event->supplyRequest);
            return;
        }

        if ($event instanceof SupplyRequestReviewed) {
            $this->notifications->supplyRequestAssignedToTransportLeader($event->supplyRequest);
            return;
        }

        if ($event instanceof SupplyRequestCancelled) {
            $this->notifications->supplyRequestCancelled($event->supplyRequest);
            return;
        }

        if ($event instanceof FactoryJoinRequestSubmitted) {
            $this->notifications->factoryJoinRequestSubmitted($event->joinRequest);
            return;
        }

        if ($event instanceof TripAssigned) {
            $this->notifications->tripAssigned($event->trip);
            return;
        }

        if ($event instanceof TripStatusChanged) {
            $this->notifications->tripStatusChanged($event->trip, $event->status);
            return;
        }

        if ($event instanceof DeliveryRecorded) {
            $this->notifications->deliveryRecorded($event->deliveryRecord);
            return;
        }

        if ($event instanceof FarmerPaymentRecorded) {
            $this->notifications->paymentRecorded($event->payment);
            return;
        }

        if ($event instanceof FarmerPaymentStatusChanged) {
            $this->notifications->paymentStatusChanged($event->payment, $event->status);
            return;
        }

        throw new LogicException('Unsupported Factory notification event.');
    }
}
