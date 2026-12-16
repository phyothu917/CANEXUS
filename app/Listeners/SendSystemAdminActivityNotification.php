<?php

namespace App\Listeners;

use App\Events\FactoryJoinRequestSubmitted;
use App\Events\UserAccountRegistered;
use App\Services\SystemAdminNotificationService;
use LogicException;

class SendSystemAdminActivityNotification
{
    public function __construct(
        private readonly SystemAdminNotificationService $notifications
    ) {}

    public function handle(UserAccountRegistered|FactoryJoinRequestSubmitted $event): void
    {
        if ($event instanceof UserAccountRegistered) {
            $this->notifications->accountRegistered($event->user);
            return;
        }

        if ($event instanceof FactoryJoinRequestSubmitted) {
            $this->notifications->factoryJoinRequestSubmitted($event->joinRequest);
            return;
        }

        throw new LogicException('Unsupported System Administrator notification event.');
    }
}
