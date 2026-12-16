<?php

namespace App\Listeners;

use App\Events\DeliveryRecorded;
use App\Events\FarmerPaymentRecorded;
use App\Events\FarmerPaymentStatusChanged;
use App\Events\SupplyRequestReviewed;
use App\Events\TripAssigned;
use App\Events\TripStatusChanged;
use App\Services\FarmerNotificationService;
use LogicException;

class SendFarmerActivityNotification
{
    public function __construct(
        private readonly FarmerNotificationService $notifications
    ) {}

    public function handle(
        SupplyRequestReviewed|TripAssigned|TripStatusChanged|DeliveryRecorded|FarmerPaymentRecorded|FarmerPaymentStatusChanged $event
    ): void {
        if ($event instanceof SupplyRequestReviewed) {
            $this->notifications->supplyRequestReviewed($event->supplyRequest);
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

        throw new LogicException('Unsupported Farmer notification event.');
    }
}
