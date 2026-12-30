<?php

namespace App\Services;

use App\Models\DeliveryRecord;
use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\Payment;
use App\Models\SupplyRequest;
use App\Models\TransportTeam;
use App\Models\TripAssignment;
use App\Models\User;
use App\Notifications\FactoryActivityNotification;
use App\Support\AdminDashboardAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use LogicException;

class FactoryNotificationService
{
    public function supplyRequestSubmitted(SupplyRequest $supplyRequest): void
    {
        $supplyRequest->loadMissing(['factory.user.role', 'farmer']);
        $factory = $this->factoryForRequest($supplyRequest);
        $farmerName = $supplyRequest->farmer?->name ?? 'A Farmer';

        $this->notifyFactoryStaff(
            $factory,
            'supply_request',
            'New supply request',
            sprintf(
                '%s submitted request %s for %s tons.',
                $farmerName,
                $supplyRequest->request_number,
                number_format((float) $supplyRequest->requested_quantity, 2)
            ),
            'role.factory.supply-requests.show',
            ['supplyRequest' => $supplyRequest->id]
        );
    }

    public function supplyRequestCancelled(SupplyRequest $supplyRequest): void
    {
        $supplyRequest->loadMissing([
            'factory.user.role',
            'farmer',
            'transportTeam.leaderMembership.user.role',
        ]);
        $factory = $this->factoryForRequest($supplyRequest);
        $message = sprintf(
            '%s cancelled supply request %s.',
            $supplyRequest->farmer?->name ?? 'A Farmer',
            $supplyRequest->request_number
        );

        $this->notifyFactoryStaff(
            $factory,
            'supply_request',
            'Supply request cancelled',
            $message,
            'role.factory.supply-requests.show',
            ['supplyRequest' => $supplyRequest->id]
        );

        if ($supplyRequest->transportTeam instanceof TransportTeam) {
            $this->notifyTransportLeader(
                $supplyRequest->transportTeam,
                'supply_request',
                'Supply request cancelled',
                $message,
                'role.notifications.index'
            );
        }
    }

    public function supplyRequestAssignedToTransportLeader(SupplyRequest $supplyRequest): void
    {
        $supplyRequest->loadMissing([
            'factory',
            'statusItem',
            'transportTeam.leaderMembership.user.role',
        ]);

        $team = $supplyRequest->transportTeam;

        if ($supplyRequest->statusItem?->key !== 'accepted' || ! $team instanceof TransportTeam) {
            return;
        }

        $this->notifyTransportLeader(
            $team,
            'supply_request',
            'Supply request assigned',
            sprintf(
                '%s approved request %s for %s tons and assigned it to your team (%s).',
                $supplyRequest->factory?->name ?? 'The factory',
                $supplyRequest->request_number,
                number_format((float) $supplyRequest->accepted_quantity, 2),
                $team->name
            ),
            'role.assigned-supply-requests.index'
        );
    }

    public function factoryJoinRequestSubmitted(FactoryJoinRequest $joinRequest): void
    {
        $joinRequest->loadMissing(['factory.user.role', 'user', 'requestedRole']);
        $factory = $joinRequest->factory;

        if (! $factory instanceof Factory) {
            throw new LogicException('A Factory join request is missing its Factory.');
        }

        $applicantName = $joinRequest->user?->name ?? 'A staff member';
        $requestedRole = $joinRequest->requestedRole?->name;
        $message = sprintf(
            '%s requested to join %s%s.',
            $applicantName,
            $factory->name,
            $requestedRole ? ' as '.Str::headline($requestedRole) : ''
        );

        foreach ($this->factoryStaff($factory) as $recipient) {
            $routeName = strtolower($recipient->role?->name ?? '') === 'factory_account'
                ? 'role.factory-join-requests.show'
                : 'role.notifications.index';
            $parameters = $routeName === 'role.factory-join-requests.show'
                ? ['id' => $joinRequest->id]
                : [];

            $this->send(
                $recipient,
                'membership',
                'New staff join request',
                $message,
                $routeName,
                $parameters
            );
        }
    }

    public function tripAssigned(TripAssignment $trip): void
    {
        $trip->loadMissing([
            'supplyRequest.factory.user.role',
            'supplyRequest.farmer',
            'transportTeam.leaderMembership.user.role',
        ]);
        $supplyRequest = $this->supplyRequestForTrip($trip);
        $factory = $this->factoryForRequest($supplyRequest);
        $tripLabel = $trip->trip_code ?: 'Trip '.$trip->trip_number;
        $message = sprintf(
            '%s was assigned to supply request %s.',
            $tripLabel,
            $supplyRequest->request_number
        );

        $this->notifyFactoryStaff(
            $factory,
            'delivery',
            'Trip assigned',
            $message,
            'role.trip-assignments.show',
            ['id' => $trip->id],
            ['factory_account', 'factory_manager', 'warehouse']
        );

        if ($trip->transportTeam instanceof TransportTeam) {
            $this->notifyTransportLeader(
                $trip->transportTeam,
                'delivery',
                'Trip assigned',
                $message,
                'role.trip-assignments.show',
                ['id' => $trip->id]
            );
        }
    }

    public function tripStatusChanged(TripAssignment $trip, string $status): void
    {
        $statusLabels = [
            'assigned' => 'assigned',
            'in_transit' => 'in transit',
            'arrived' => 'arrived at the factory',
            'delivered' => 'delivered',
            'failed' => 'unable to complete',
            'cancelled' => 'cancelled',
        ];

        if (! isset($statusLabels[$status])) {
            return;
        }

        $trip->loadMissing([
            'supplyRequest.factory.user.role',
            'transportTeam.leaderMembership.user.role',
        ]);
        $supplyRequest = $this->supplyRequestForTrip($trip);
        $factory = $this->factoryForRequest($supplyRequest);
        $tripLabel = $trip->trip_code ?: 'Trip '.$trip->trip_number;
        $message = sprintf(
            '%s for supply request %s is now %s.',
            $tripLabel,
            $supplyRequest->request_number,
            $statusLabels[$status]
        );
        $title = $status === 'delivered' ? 'Delivery completed' : 'Trip status updated';

        $this->notifyFactoryStaff(
            $factory,
            'delivery',
            $title,
            $message,
            'role.trip-assignments.show',
            ['id' => $trip->id],
            ['factory_account', 'factory_manager', 'warehouse']
        );

        if ($trip->transportTeam instanceof TransportTeam) {
            $this->notifyTransportLeader(
                $trip->transportTeam,
                'delivery',
                $title,
                $message,
                'role.trip-assignments.show',
                ['id' => $trip->id]
            );
        }
    }

    public function deliveryRecorded(DeliveryRecord $deliveryRecord): void
    {
        $deliveryRecord->loadMissing([
            'tripAssignment.supplyRequest.factory.user.role',
            'tripAssignment.transportTeam.leaderMembership.user.role',
        ]);
        $trip = $deliveryRecord->tripAssignment;

        if (! $trip instanceof TripAssignment) {
            throw new LogicException('A delivery record is missing its trip assignment.');
        }

        $supplyRequest = $this->supplyRequestForTrip($trip);
        $factory = $this->factoryForRequest($supplyRequest);
        $tripLabel = $trip->trip_code ?: 'Trip '.$trip->trip_number;
        $message = sprintf(
            '%s for request %s was weighed at %s tons.',
            $tripLabel,
            $supplyRequest->request_number,
            number_format((float) $deliveryRecord->net_weight_tons, 2)
        );

        $this->notifyFactoryStaff(
            $factory,
            'delivery',
            'Delivery weighed',
            $message,
            'role.trip-assignments.show',
            ['id' => $trip->id],
            ['factory_account', 'factory_manager', 'warehouse']
        );

        if ($trip->transportTeam instanceof TransportTeam) {
            $this->notifyTransportLeader(
                $trip->transportTeam,
                'delivery',
                'Delivery weighed',
                $message,
                'role.trip-assignments.show',
                ['id' => $trip->id]
            );
        }
    }

    public function paymentRecorded(Payment $payment): void
    {
        $payment->loadMissing(['factory.user.role', 'farmer', 'paymentStatus']);
        $factory = $payment->factory;

        if (! $factory instanceof Factory) {
            throw new LogicException('A payment notification is missing its Factory.');
        }

        $status = $payment->paymentStatus?->label ?? 'recorded';
        $message = sprintf(
            'A %s payment of %s %s was recorded for %s.',
            strtolower($status),
            number_format((float) $payment->amount, 2),
            $payment->currency,
            $payment->farmer?->name ?? 'a Farmer'
        );

        $this->notifyFactoryStaff(
            $factory,
            'payment',
            'Payment recorded',
            $message,
            'role.payments.show',
            ['id' => $payment->id]
        );
    }

    public function paymentStatusChanged(Payment $payment, string $status): void
    {
        if (! in_array($status, ['paid', 'cancelled'], true)) {
            return;
        }

        $payment->loadMissing(['factory.user.role', 'farmer']);
        $factory = $payment->factory;

        if (! $factory instanceof Factory) {
            throw new LogicException('A payment notification is missing its Factory.');
        }

        $statusLabel = $status === 'paid' ? 'marked paid' : 'cancelled';
        $this->notifyFactoryStaff(
            $factory,
            'payment',
            $status === 'paid' ? 'Payment marked paid' : 'Payment cancelled',
            sprintf(
                'The payment of %s %s for %s was %s.',
                number_format((float) $payment->amount, 2),
                $payment->currency,
                $payment->farmer?->name ?? 'a Farmer',
                $statusLabel
            ),
            'role.payments.show',
            ['id' => $payment->id]
        );
    }

    private function notifyFactoryStaff(
        Factory $factory,
        string $category,
        string $title,
        string $message,
        string $routeName,
        array $routeParameters = [],
        array $recipientRoles = ['factory_account', 'factory_manager']
    ): void {
        foreach ($this->factoryStaff($factory, $recipientRoles) as $recipient) {
            $this->send(
                $recipient,
                $category,
                $title,
                $message,
                $routeName,
                $routeParameters
            );
        }
    }

    private function factoryStaff(
        Factory $factory,
        array $recipientRoles = ['factory_account', 'factory_manager']
    ): Collection
    {
        $factory->loadMissing('user.role');
        $staff = $factory->activeMembers()
            ->whereHas('user.role', fn ($query) => $query
                ->whereIn('name', $recipientRoles))
            ->with('user.role')
            ->get()
            ->pluck('user');

        return collect([$factory->user])
            ->concat($staff)
            ->filter(fn ($user) => $user instanceof User
                && in_array(
                    strtolower($user->role?->name ?? ''),
                    $recipientRoles,
                    true
                ))
            ->unique('id')
            ->values();
    }

    private function notifyTransportLeader(
        TransportTeam $team,
        string $category,
        string $title,
        string $message,
        string $routeName,
        array $routeParameters = []
    ): void {
        $team->loadMissing('leaderMembership.user.role');
        $membership = $team->leaderMembership;
        $leader = $membership?->user;

        if (
            $membership?->status !== FactoryMembership::STATUS_ACTIVE
            || ! $leader instanceof User
            || strtolower($leader->role?->name ?? '') !== 'transport_leader'
        ) {
            return;
        }

        $this->send(
            $leader,
            $category,
            $title,
            $message,
            $routeName,
            $routeParameters
        );
    }

    private function send(
        User $recipient,
        string $category,
        string $title,
        string $message,
        string $routeName,
        array $routeParameters = []
    ): void {
        $recipient->notify(new FactoryActivityNotification(
            $category,
            $title,
            $message,
            $this->routeFor($recipient, $routeName, $routeParameters)
        ));
    }

    private function routeFor(User $recipient, string $routeName, array $routeParameters): string
    {
        $role = $recipient->role;

        if (! $role) {
            throw new LogicException('A Factory notification recipient is missing a role.');
        }

        return route($routeName, array_merge(
            ['roleSlug' => AdminDashboardAccess::slugFor($role)],
            $routeParameters
        ));
    }

    private function factoryForRequest(SupplyRequest $supplyRequest): Factory
    {
        $factory = $supplyRequest->factory;

        if (! $factory instanceof Factory) {
            throw new LogicException('A supply request is missing its Factory.');
        }

        return $factory;
    }

    private function supplyRequestForTrip(TripAssignment $trip): SupplyRequest
    {
        $supplyRequest = $trip->supplyRequest;

        if (! $supplyRequest instanceof SupplyRequest) {
            throw new LogicException('A trip assignment is missing its supply request.');
        }

        return $supplyRequest;
    }
}
