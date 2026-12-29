<?php

namespace Tests\Feature;

use App\Contracts\DeliveryRecordInterface;
use App\Events\TripAssigned;
use App\Models\SupplyRequest;
use App\Models\Factory;
use App\Models\Township;
use App\Models\User;
use App\Notifications\FarmerActivityNotification;
use App\Repositories\SupplyRequestRepository;
use App\Repositories\TripAssignmentRepository;
use App\Services\DeliveryRecordService;
use App\Services\FarmerNotificationService;
use App\Services\SupplyRequestEstimateService;
use App\Services\SupplyRequestService;
use App\Services\TripManagementService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SupplyQuantityWorkflowTest extends TestCase
{
    private const ACCEPTED_STATUS = 2;
    private const CANCELLED_STATUS = 3;
    private const TRIP_ASSIGNED_STATUS = 5;
    private const TRIP_ARRIVED_STATUS = 7;
    private const TRIP_DELIVERED_STATUS = 8;
    private const ACTIVE_STATUS = 11;

    private User $transportLeader;
    private int $supplyRequestId;
    private int $teamId;
    private int $firstDriverId;
    private int $secondDriverId;
    private int $firstVehicleId;
    private int $secondVehicleId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        $this->createSchema();
        $this->seedStatuses();
        $this->seedAccountsAndAssignments();
        app()->instance(SupplyRequestService::class, $this->makeSupplyRequestService());
    }

    public function test_quantity_summary_counts_only_active_plans_and_confirmed_deliveries(): void
    {
        $this->insertTrip($this->supplyRequestId, 20, self::TRIP_ASSIGNED_STATUS);
        $this->insertTrip($this->supplyRequestId, 15, self::TRIP_ARRIVED_STATUS);
        $deliveredTripId = $this->insertTrip($this->supplyRequestId, 25, self::TRIP_DELIVERED_STATUS);
        $this->insertTrip($this->supplyRequestId, 10, 10);
        $this->insertTrip($this->supplyRequestId, 8, self::TRIP_DELIVERED_STATUS);
        DB::table('delivery_records')->insert([
            'trip_assignment_id' => $deliveredTripId,
            'net_weight_tons' => 23,
        ]);
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'accepted_quantity' => 100,
            'cancelled_quantity' => 5,
        ]);

        $summary = $this->makeSupplyRequestService()->quantitySummaryFor(
            SupplyRequest::findOrFail($this->supplyRequestId)
        );

        $this->assertSame(35.0, $summary['active_planned_quantity']);
        $this->assertSame(23.0, $summary['delivered_quantity']);
        $this->assertSame(72.0, $summary['remaining_quantity']);
        $this->assertSame(37.0, $summary['unassigned_quantity']);
        $this->assertSame(30.0, $summary['minimum_eligible_vehicle_capacity']);
        $this->assertTrue($summary['assignment_eligible']);
        $this->assertGreaterThan(0, $deliveredTripId);
    }

    public function test_transport_leader_can_create_multiple_trips_within_request_and_vehicle_limits(): void
    {
        Event::fake([TripAssigned::class]);
        Auth::login($this->transportLeader);
        $service = new TripManagementService(new TripAssignmentRepository());

        $firstTrip = $service->create($this->assignmentData(
            $this->firstDriverId,
            $this->firstVehicleId,
            20,
            '2026-12-25 15:50:00'
        ));
        $secondTrip = $service->create($this->assignmentData(
            $this->secondDriverId,
            $this->secondVehicleId,
            30,
            '2026-12-25 16:50:00'
        ));

        $this->assertNotSame($firstTrip->id, $secondTrip->id);
        $summary = $this->makeSupplyRequestService()->quantitySummaryFor(
            SupplyRequest::findOrFail($this->supplyRequestId)
        );
        $this->assertSame(50.0, $summary['active_planned_quantity']);
        $this->assertSame(50.0, $summary['unassigned_quantity']);

        try {
            $service->create($this->assignmentData(
                $this->firstDriverId,
                $this->firstVehicleId,
                51,
                '2026-12-25 17:50:00'
            ));
            $this->fail('A new trip must not reserve more than the remaining unassigned quantity.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString(
                'unassigned quantity of 50.00 tons',
                $exception->errors()['planned_tonnage'][0]
            );
        }

        $this->assertSame(2, DB::table('trip_assignments')
            ->where('supply_request_id', $this->supplyRequestId)
            ->count());
    }

    public function test_trip_creation_rejects_quantity_above_vehicle_capacity_and_below_threshold_supply(): void
    {
        Auth::login($this->transportLeader);
        $service = new TripManagementService(new TripAssignmentRepository());

        try {
            $service->create($this->assignmentData(
                $this->firstDriverId,
                $this->firstVehicleId,
                21,
                '2026-12-25 15:50:00'
            ));
            $this->fail('A planned load above vehicle capacity should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('planned_tonnage', $exception->errors());
        }

        $smallRequestId = $this->insertSupplyRequest(19);
        try {
            $service->create($this->assignmentData(
                $this->firstDriverId,
                $this->firstVehicleId,
                19,
                '2026-12-25 15:50:00',
                $smallRequestId
            ));
            $this->fail('A request below the minimum vehicle capacity should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('supply_request_id', $exception->errors());
        }
    }

    public function test_trip_creation_rejects_reusing_driver_or_vehicle_at_the_same_time(): void
    {
        Event::fake([TripAssigned::class]);
        Auth::login($this->transportLeader);
        $service = new TripManagementService(new TripAssignmentRepository());
        $service->create($this->assignmentData(
            $this->firstDriverId,
            $this->firstVehicleId,
            20,
            '2026-12-25 15:50:00'
        ));

        try {
            $service->create($this->assignmentData(
                $this->firstDriverId,
                $this->secondVehicleId,
                20,
                '2026-12-25 15:50:00'
            ));
            $this->fail('A driver already scheduled at that time should not be assigned again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('scheduled_at', $exception->errors());
        }
    }

    public function test_factory_can_cancel_only_the_unassigned_remainder_and_not_delivered_quantity(): void
    {
        $deliveredTripId = $this->insertTrip(
            $this->supplyRequestId,
            25,
            self::TRIP_DELIVERED_STATUS
        );
        DB::table('delivery_records')->insert([
            'trip_assignment_id' => $deliveredTripId,
            'net_weight_tons' => 25,
        ]);
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'accepted_quantity' => 30,
        ]);

        $notifications = Mockery::mock(FarmerNotificationService::class);
        $notifications->shouldReceive('remainingSupplyCancelled')
            ->once()
            ->withArgs(fn (SupplyRequest $request) => (float) $request->cancelled_quantity === 5.0);
        $service = $this->makeSupplyRequestService($notifications);
        $factoryAccount = User::findOrFail(2);

        $cancelled = $service->cancelRemainingForFactory(
            $factoryAccount,
            SupplyRequest::findOrFail($this->supplyRequestId),
            'No vehicle available for the remaining amount.'
        );

        $summary = $service->quantitySummaryFor($cancelled);
        $this->assertSame(25.0, $summary['delivered_quantity']);
        $this->assertSame(5.0, $summary['cancelled_quantity']);
        $this->assertSame(0.0, $summary['remaining_quantity']);
        $this->assertSame(self::ACCEPTED_STATUS, (int) $cancelled->status_id);
        $this->assertSame(2, (int) $cancelled->cancelled_by);
        $this->assertSame('No vehicle available for the remaining amount.', $cancelled->cancellation_reason);
        $this->assertNotNull($cancelled->cancelled_at);
    }

    public function test_factory_cancellation_is_rejected_when_active_trips_reserve_quantity(): void
    {
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'accepted_quantity' => 40,
        ]);
        $this->insertTrip($this->supplyRequestId, 35, self::TRIP_ASSIGNED_STATUS);

        $notifications = Mockery::mock(FarmerNotificationService::class);
        $notifications->shouldNotReceive('remainingSupplyCancelled');
        $service = $this->makeSupplyRequestService($notifications);
        $summary = $service->quantitySummaryFor(
            SupplyRequest::findOrFail($this->supplyRequestId)
        );
        $this->assertFalse($summary['cancellation_eligible']);

        $this->expectException(HttpException::class);
        $service->cancelRemainingForFactory(
            User::findOrFail(2),
            SupplyRequest::findOrFail($this->supplyRequestId),
            'Cancel remaining quantity.'
        );
    }

    public function test_factory_cancellation_requires_a_reason_and_cannot_be_repeated(): void
    {
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'accepted_quantity' => 10,
        ]);
        $notifications = Mockery::mock(FarmerNotificationService::class);
        $notifications->shouldReceive('remainingSupplyCancelled')->once();
        $service = $this->makeSupplyRequestService($notifications);
        $factoryAccount = User::findOrFail(2);

        try {
            $service->cancelRemainingForFactory(
                $factoryAccount,
                SupplyRequest::findOrFail($this->supplyRequestId),
                '   '
            );
            $this->fail('A blank cancellation reason should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cancellation_reason', $exception->errors());
        }

        $service->cancelRemainingForFactory(
            $factoryAccount,
            SupplyRequest::findOrFail($this->supplyRequestId),
            'No eligible vehicle.'
        );

        $this->expectException(HttpException::class);
        $service->cancelRemainingForFactory(
            $factoryAccount,
            SupplyRequest::findOrFail($this->supplyRequestId),
            'Duplicate attempt.'
        );
    }

    public function test_farmer_request_must_meet_the_minimum_vehicle_capacity(): void
    {
        $estimate = Mockery::mock(SupplyRequestEstimateService::class);
        $estimate->shouldNotReceive('calculate');
        $service = new SupplyRequestService(
            new SupplyRequestRepository(),
            $estimate,
            Mockery::mock(FarmerNotificationService::class)
        );
        $factory = Factory::findOrFail(1);
        $farmer = User::findOrFail(3);

        try {
            $service->estimateForFactory(
                $farmer,
                $factory,
                new Township(),
                19,
                '2026-12-25'
            );
            $this->fail('A Farmer request below the minimum vehicle capacity should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('requested_quantity', $exception->errors());
            $this->assertStringContainsString(
                'at least 20.00 tons',
                $exception->errors()['requested_quantity'][0]
            );
        }
    }

    public function test_farmer_notification_includes_cancellation_reference_quantity_and_reason(): void
    {
        Notification::fake();
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'cancelled_quantity' => 5,
            'cancellation_reason' => 'No vehicle available.',
            'cancelled_by' => 2,
            'cancelled_at' => '2026-12-24 12:00:00',
        ]);
        $request = SupplyRequest::findOrFail($this->supplyRequestId);

        (new FarmerNotificationService())->remainingSupplyCancelled($request);

        Notification::assertSentTo(
            User::findOrFail(3),
            FarmerActivityNotification::class,
            fn (FarmerActivityNotification $notification): bool =>
                $notification->title === 'Factory cancelled remaining supply'
                && str_contains($notification->message, $request->request_number)
                && str_contains($notification->message, '5.00 tons')
                && str_contains($notification->message, 'No vehicle available.')
                && str_contains($notification->message, '24 Dec 2026')
        );
    }

    public function test_weighing_allows_actual_net_weight_above_capacity_or_below_planned_quantity(): void
    {
        $aboveCapacityTripId = $this->insertTrip(
            $this->supplyRequestId,
            20,
            self::TRIP_ARRIVED_STATUS,
            $this->firstVehicleId
        );
        $this->insertTrip(
            $this->supplyRequestId,
            20,
            self::TRIP_ASSIGNED_STATUS,
            $this->secondVehicleId
        );
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'accepted_quantity' => 65,
        ]);
        $belowPlannedRequestId = $this->insertSupplyRequest(100);
        $belowPlannedTripId = $this->insertTrip(
            $belowPlannedRequestId,
            20,
            self::TRIP_ARRIVED_STATUS,
            $this->firstVehicleId
        );
        $repository = Mockery::mock(DeliveryRecordInterface::class);
        $record = new \App\Models\DeliveryRecord();
        $repository->shouldReceive('recordWeighing')
            ->twice()
            ->andReturn($record);
        $service = new DeliveryRecordService($repository);

        $aboveCapacityResult = $service->recordWeighing(
            $this->transportLeader,
            [
                'trip_assignment_id' => $aboveCapacityTripId,
                'gross_weight_tons' => 55,
                'tare_weight_tons' => 5,
            ]
        );
        $belowPlannedResult = $service->recordWeighing(
            $this->transportLeader,
            [
                'trip_assignment_id' => $belowPlannedTripId,
                'gross_weight_tons' => 18,
                'tare_weight_tons' => 3,
            ]
        );

        $this->assertSame($record, $aboveCapacityResult);
        $this->assertSame($record, $belowPlannedResult);
    }

    public function test_weighing_allows_actual_net_weight_above_remaining_accepted_quantity(): void
    {
        $tripId = $this->insertTrip(
            $this->supplyRequestId,
            20,
            self::TRIP_ARRIVED_STATUS,
            $this->firstVehicleId
        );
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'accepted_quantity' => 20,
        ]);
        $repository = Mockery::mock(DeliveryRecordInterface::class);
        $deliveryRecord = new \App\Models\DeliveryRecord();
        $repository->shouldReceive('recordWeighing')
            ->once()
            ->with($this->transportLeader, [
                'trip_assignment_id' => $tripId,
                'gross_weight_tons' => 25,
                'tare_weight_tons' => 2,
            ])
            ->andReturn($deliveryRecord);
        $service = new DeliveryRecordService($repository);

        $result = $service->recordWeighing(
            $this->transportLeader,
            [
                'trip_assignment_id' => $tripId,
                'gross_weight_tons' => 25,
                'tare_weight_tons' => 2,
            ]
        );

        $this->assertSame($deliveryRecord, $result);
    }

    public function test_incomplete_eager_loaded_capacity_reloads_cancelled_quantity_and_matches_dashboard(): void
    {
        DB::table('procurement_seasons')->insert([
            'id' => 1,
            'factory_id' => 1,
            'starting_date' => '2026-12-01',
            'ending_date' => '2027-03-31',
            'total_capacity_tons' => 100,
            'season_number' => 1,
        ]);
        DB::table('supply_requests')->where('id', $this->supplyRequestId)->update([
            'procurement_season_id' => 1,
            'accepted_quantity' => 100,
            'cancelled_quantity' => 36,
        ]);
        $tripId = $this->insertTrip(
            $this->supplyRequestId,
            40,
            self::TRIP_DELIVERED_STATUS
        );
        DB::table('delivery_records')->insert([
            'trip_assignment_id' => $tripId,
            'net_weight_tons' => 40,
        ]);

        $dashboardSeason = \App\Models\ProcurementSeason::query()->findOrFail(1);
        $dashboardCapacity = $dashboardSeason->consumedCapacityTons();

        $incompleteRequests = \App\Models\SupplyRequest::query()
            ->select([
                'id',
                'farmer_id',
                'factory_id',
                'procurement_season_id',
                'request_number',
                'status_id',
                'accepted_quantity',
            ])
            ->where('procurement_season_id', 1)
            ->get();
        $publicSeason = \App\Models\ProcurementSeason::query()->findOrFail(1);
        $publicSeason->setRelation('supplyRequests', $incompleteRequests);

        $this->assertSame(64.0, $dashboardCapacity);
        $this->assertSame($dashboardCapacity, $publicSeason->consumedCapacityTons());
        $this->assertSame(64.0, $publicSeason->consumedCapacityTons());
    }

    private function makeSupplyRequestService(?FarmerNotificationService $notifications = null): SupplyRequestService
    {
        return new SupplyRequestService(
            new SupplyRequestRepository(),
            Mockery::mock(SupplyRequestEstimateService::class),
            $notifications ?? Mockery::mock(FarmerNotificationService::class)
        );
    }

    private function assignmentData(
        int $driverId,
        int $vehicleId,
        float $quantity,
        string $scheduledAt,
        ?int $requestId = null
    ): array {
        return [
            'supply_request_id' => $requestId ?? $this->supplyRequestId,
            'transport_team_id' => $this->teamId,
            'driver_team_member_id' => $driverId,
            'vehicle_id' => $vehicleId,
            'planned_tonnage' => $quantity,
            'scheduled_at' => $scheduledAt,
        ];
    }

    private function insertSupplyRequest(float $acceptedQuantity): int
    {
        return (int) DB::table('supply_requests')->insertGetId([
            'request_number' => 'CAN-' . uniqid(),
            'farmer_id' => 3,
            'factory_id' => 1,
            'transport_team_id' => 1,
            'status_id' => self::ACCEPTED_STATUS,
            'accepted_quantity' => $acceptedQuantity,
            'transport_start_date' => '2026-12-25',
            'transport_end_date' => '2026-12-27',
        ]);
    }

    private function insertTrip(
        int $requestId,
        float $plannedQuantity,
        int $statusId,
        ?int $vehicleId = null
    ): int {
        return (int) DB::table('trip_assignments')->insertGetId([
            'supply_request_id' => $requestId,
            'transport_team_id' => $this->teamId,
            'driver_team_member_id' => $this->firstDriverId,
            'vehicle_id' => $vehicleId ?? $this->firstVehicleId,
            'planned_tonnage' => $plannedQuantity,
            'scheduled_at' => '2026-12-25 12:00:00',
            'status_id' => $statusId,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
        });
        Schema::create('factories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('procurement_seasons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id');
            $table->date('starting_date')->nullable();
            $table->date('ending_date')->nullable();
            $table->decimal('total_capacity_tons', 10, 2)->nullable();
            $table->unsignedInteger('season_number')->nullable();
        });
        Schema::create('factory_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id');
            $table->foreignId('user_id');
            $table->string('status');
        });
        Schema::create('master_data_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
        });
        Schema::create('master_data_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('master_data_category_id');
            $table->string('key');
            $table->string('value')->nullable();
            $table->string('label')->nullable();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('supply_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number')->nullable();
            $table->foreignId('farmer_id');
            $table->foreignId('factory_id');
            $table->foreignId('procurement_season_id')->nullable();
            $table->foreignId('transport_team_id')->nullable();
            $table->foreignId('status_id');
            $table->decimal('accepted_quantity', 10, 2)->nullable();
            $table->decimal('cancelled_quantity', 10, 2)->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->date('transport_start_date')->nullable();
            $table->date('transport_end_date')->nullable();
            $table->foreignId('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('transport_teams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id');
            $table->string('name');
            $table->foreignId('leader_membership_id');
            $table->foreignId('status_id');
        });
        Schema::create('transport_team_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transport_team_id');
            $table->foreignId('status_id');
        });
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factory_id');
            $table->string('registration_number')->nullable();
            $table->decimal('capacity_tons', 10, 2);
            $table->foreignId('status_id');
        });
        Schema::create('trip_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supply_request_id');
            $table->foreignId('transport_team_id');
            $table->foreignId('driver_team_member_id');
            $table->foreignId('vehicle_id');
            $table->unsignedInteger('trip_number')->nullable();
            $table->string('trip_code')->nullable();
            $table->dateTime('scheduled_at');
            $table->decimal('planned_tonnage', 10, 2);
            $table->foreignId('status_id')->nullable();
            $table->foreignId('assigned_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('delivery_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trip_assignment_id')->unique();
            $table->decimal('net_weight_tons', 10, 2);
        });
        Schema::create('trip_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trip_assignment_id');
            $table->foreignId('previous_status_id')->nullable();
            $table->foreignId('new_status_id');
            $table->foreignId('changed_by')->nullable();
            $table->text('reason')->nullable();
        });
    }

    private function seedStatuses(): void
    {
        DB::table('master_data_categories')->insert([
            ['id' => 1, 'key' => 'supply-request-status'],
            ['id' => 2, 'key' => 'trip-status'],
            ['id' => 3, 'key' => 'general_status'],
        ]);
        DB::table('master_data_items')->insert([
            ['id' => 1, 'master_data_category_id' => 1, 'key' => 'pending', 'value' => 'pending', 'label' => 'Pending'],
            ['id' => 2, 'master_data_category_id' => 1, 'key' => 'accepted', 'value' => 'accepted', 'label' => 'Accepted'],
            ['id' => 3, 'master_data_category_id' => 1, 'key' => 'cancelled', 'value' => 'cancelled', 'label' => 'Cancelled'],
            ['id' => 4, 'master_data_category_id' => 2, 'key' => 'pending', 'value' => 'pending', 'label' => 'Pending'],
            ['id' => 5, 'master_data_category_id' => 2, 'key' => 'assigned', 'value' => 'assigned', 'label' => 'Assigned'],
            ['id' => 6, 'master_data_category_id' => 2, 'key' => 'in_transit', 'value' => 'in_transit', 'label' => 'In transit'],
            ['id' => 7, 'master_data_category_id' => 2, 'key' => 'arrived', 'value' => 'arrived', 'label' => 'Arrived'],
            ['id' => 8, 'master_data_category_id' => 2, 'key' => 'delivered', 'value' => 'delivered', 'label' => 'Delivered'],
            ['id' => 9, 'master_data_category_id' => 2, 'key' => 'cancelled', 'value' => 'cancelled', 'label' => 'Cancelled'],
            ['id' => 10, 'master_data_category_id' => 2, 'key' => 'failed', 'value' => 'failed', 'label' => 'Failed'],
            ['id' => 11, 'master_data_category_id' => 3, 'key' => 'active', 'value' => 'active', 'label' => 'Active'],
        ]);
    }

    private function seedAccountsAndAssignments(): void
    {
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'transport_leader', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'factory_account', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'user', 'guard_name' => 'web'],
        ]);
        DB::table('users')->insert([
            ['id' => 1, 'role_id' => 1, 'first_name' => 'Leader', 'email' => 'leader@example.test'],
            ['id' => 2, 'role_id' => 2, 'first_name' => 'Factory', 'email' => 'factory@example.test'],
            ['id' => 3, 'role_id' => 3, 'first_name' => 'Farmer', 'email' => 'farmer@example.test'],
        ]);
        DB::table('factories')->insert([
            ['id' => 1, 'user_id' => 2, 'name' => 'Factory A', 'is_active' => true],
        ]);
        DB::table('factory_memberships')->insert([
            ['id' => 1, 'factory_id' => 1, 'user_id' => 1, 'status' => 'active'],
        ]);
        DB::table('transport_teams')->insert([
            ['id' => 1, 'factory_id' => 1, 'name' => 'Team A', 'leader_membership_id' => 1, 'status_id' => self::ACTIVE_STATUS],
        ]);
        DB::table('transport_team_members')->insert([
            ['id' => 1, 'transport_team_id' => 1, 'status_id' => self::ACTIVE_STATUS],
            ['id' => 2, 'transport_team_id' => 1, 'status_id' => self::ACTIVE_STATUS],
        ]);
        DB::table('vehicles')->insert([
            ['id' => 1, 'factory_id' => 1, 'registration_number' => 'V-1', 'capacity_tons' => 20, 'status_id' => self::ACTIVE_STATUS],
            ['id' => 2, 'factory_id' => 1, 'registration_number' => 'V-2', 'capacity_tons' => 30, 'status_id' => self::ACTIVE_STATUS],
        ]);

        $this->transportLeader = User::findOrFail(1);
        $this->supplyRequestId = $this->insertSupplyRequest(100);
        $this->teamId = 1;
        $this->firstDriverId = 1;
        $this->secondDriverId = 2;
        $this->firstVehicleId = 1;
        $this->secondVehicleId = 2;
    }
}
