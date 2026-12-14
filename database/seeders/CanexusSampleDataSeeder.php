<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;
use RuntimeException;

class CanexusSampleDataSeeder extends Seeder
{
    private string $now;

    private array $roles = [];
    private array $masterData = [];
    private array $users = [];
    private array $factories = [];
    private array $memberships = [];
    private array $farms = [];
    private array $seasons = [];
    private array $prices = [];
    private array $costSettings = [];
    private array $teams = [];
    private array $teamMembers = [];
    private array $vehicles = [];
    private array $requests = [];
    private array $trips = [];
    private array $deliveries = [];
    private array $payables = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn(
                'Canexus sample data seeding is restricted to local/testing environments.'
            );

            return;
        }

        $this->now = now()->toDateTimeString();

        DB::transaction(function (): void {
            $this->loadReferenceData();

            $this->createUsers();
            $this->createFactories();
            $this->createMemberships();
            $this->createFarms();
            $this->createProcurementData();
            $this->createTransportData();
            $this->createSupplyRequests();
            $this->createTripsAndDeliveries();
        }, 3);

        $this->command?->info('CANEXUS sample data seeded successfully.');
    }

    private function loadReferenceData(): void
    {
        foreach (
            [
                'factory_account',
                'factory_manager',
                'warehouse',
                'transport_leader',
                'driver',
                'user',
            ] as $roleName
        ) {
            $role = DB::table('roles')
                ->where('name', $roleName)
                ->first();

            if (! $role) {
                throw new RuntimeException("Required role not found: {$roleName}");
            }

            $this->roles[$roleName] = $role->id;
        }

        $categories = [
            'status' => ['active'],
            'payment-method' => ['bank-transfer', 'mobile-wallet'],
            'payment-status' => ['paid'],
            'supply-request-status' => ['pending', 'accepted', 'rejected', 'cancelled'],
            'trip-status' => ['pending', 'assigned', 'in_transit', 'delivered'],
            'stock-transaction-type' => ['incoming_delivery'],
        ];

        foreach ($categories as $categoryKey => $itemKeys) {
            $category = DB::table('master_data_categories')
                ->where('key', $categoryKey)
                ->where('is_active', true)
                ->first();

            if (! $category) {
                throw new RuntimeException(
                    "Master-data category not found or inactive: {$categoryKey}"
                );
            }

            foreach ($itemKeys as $itemKey) {
                $item = DB::table('master_data_items')
                    ->where('master_data_category_id', $category->id)
                    ->where('key', $itemKey)
                    ->where('is_active', true)
                    ->first();

                if (! $item) {
                    throw new RuntimeException(
                        "Master-data item not found: {$categoryKey}.{$itemKey}"
                    );
                }

                $this->masterData[$categoryKey][$itemKey] = $item->id;
            }
        }
    }

    private function createUsers(): void
    {
        $definitions = [
            // Factory accounts.
            ['factory_a', 'factory_account', 'Aung', 'Factory', 'factory-a@canexus.test', '09970001001'],
            ['factory_b', 'factory_account', 'Bago', 'Factory', 'factory-b@canexus.test', '09970001002'],

            // Factory A staff.
            ['manager_a', 'factory_manager', 'Min', 'Manager', 'manager-a@canexus.test', '09970001003'],
            ['warehouse_a', 'warehouse', 'Thiri', 'Warehouse', 'warehouse-a@canexus.test', '09970001004'],
            ['leader_a', 'transport_leader', 'Kyaw', 'Leader', 'leader-a@canexus.test', '09970001005'],
            ['driver_a1', 'driver', 'Hla', 'Driver', 'driver-a1@canexus.test', '09970001006'],
            ['driver_a2', 'driver', 'Zaw', 'Driver', 'driver-a2@canexus.test', '09970001007'],

            // Factory B staff.
            ['manager_b', 'factory_manager', 'Myo', 'Manager', 'manager-b@canexus.test', '09970001008'],
            ['warehouse_b', 'warehouse', 'Su', 'Warehouse', 'warehouse-b@canexus.test', '09970001009'],
            ['leader_b', 'transport_leader', 'Aye', 'Leader', 'leader-b@canexus.test', '09970001010'],
            ['driver_b1', 'driver', 'Tun', 'Driver', 'driver-b1@canexus.test', '09970001011'],

            // Farmers.
            ['farmer_1', 'user', 'Ko', 'Aung', 'farmer1@canexus.test', '09970001012'],
            ['farmer_2', 'user', 'Ma', 'Hnin', 'farmer2@canexus.test', '09970001013'],
            ['farmer_3', 'user', 'Ko', 'Min', 'farmer3@canexus.test', '09970001014'],
            ['farmer_4', 'user', 'Ma', 'Su', 'farmer4@canexus.test', '09970001015'],
            ['farmer_5', 'user', 'Ko', 'Zin', 'farmer5@canexus.test', '09970001016'],
        ];

        foreach ($definitions as [$key, $role, $firstName, $lastName, $email, $phone]) {
            $existing = DB::table('users')->where('email', $email)->first();

            if ($existing) {
                if ((int) $existing->role_id !== (int) $this->roles[$role]) {
                    throw new RuntimeException(
                        "Sample email {$email} already exists with a different role. No changes were made."
                    );
                }

                $this->users[$key] = $existing->id;

                continue;
            }

            $id = DB::table('users')->insertGetId([
                'role_id' => $this->roles[$role],
                'first_name' => $firstName,
                'middle_name' => null,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
                'email_verified_at' => $this->now,
                'is_active' => true,
                'password' => Hash::make('CanexusDemo!2026'),
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->users[$key] = $id;
        }
    }

    private function createFactories(): void
    {
        $definitions = [
            'a' => [
                'user' => 'factory_a',
                'name' => 'CANEXUS Demo Factory A',
                'description' => 'Sample factory for procurement and delivery demonstrations.',
            ],
            'b' => [
                'user' => 'factory_b',
                'name' => 'CANEXUS Demo Factory B',
                'description' => 'Second sample factory for multi-factory demonstrations.',
            ],
        ];

        foreach ($definitions as $key => $data) {
            $factory = DB::table('factories')
                ->where('name', $data['name'])
                ->first();

            if ($factory) {
                if ((int) $factory->user_id !== (int) $this->users[$data['user']]) {
                    throw new RuntimeException(
                        "Sample factory name already belongs to another account: {$data['name']}"
                    );
                }

                $this->factories[$key] = $factory->id;

                continue;
            }

            $this->factories[$key] = DB::table('factories')->insertGetId([
                'user_id' => $this->users[$data['user']],
                'name' => $data['name'],
                'description' => $data['description'],
                'supply_requirements' => 'Sugarcane supply subject to procurement season and available capacity.',
                'contact_phone' => $key === 'a' ? '09970001001' : '09970001002',
                'contact_email' => $key === 'a'
                    ? 'factory-a@canexus.test'
                    : 'factory-b@canexus.test',
                'is_active' => true,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
        }
    }

    private function createMemberships(): void
    {
        $definitions = [
            'manager_a' => ['factory' => 'a', 'user' => 'manager_a'],
            'warehouse_a' => ['factory' => 'a', 'user' => 'warehouse_a'],
            'leader_a' => ['factory' => 'a', 'user' => 'leader_a'],
            'driver_a1' => ['factory' => 'a', 'user' => 'driver_a1'],
            'driver_a2' => ['factory' => 'a', 'user' => 'driver_a2'],

            'manager_b' => ['factory' => 'b', 'user' => 'manager_b'],
            'warehouse_b' => ['factory' => 'b', 'user' => 'warehouse_b'],
            'leader_b' => ['factory' => 'b', 'user' => 'leader_b'],
            'driver_b1' => ['factory' => 'b', 'user' => 'driver_b1'],
        ];

        foreach ($definitions as $key => $data) {
            $userId = $this->users[$data['user']];

            $membership = DB::table('factory_memberships')
                ->where('user_id', $userId)
                ->first();

            if ($membership) {
                if ((int) $membership->factory_id !== (int) $this->factories[$data['factory']]) {
                    throw new RuntimeException(
                        "Sample staff account {$key} already belongs to another factory."
                    );
                }

                $this->memberships[$key] = $membership->id;

                continue;
            }

            $this->memberships[$key] = DB::table('factory_memberships')->insertGetId([
                'factory_id' => $this->factories[$data['factory']],
                'user_id' => $userId,
                'status' => 'active',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
        }
    }

    private function createFarms(): void
    {
        $definitions = [
            'farmer_1' => ['name' => 'Hinthada Farm', 'size' => 12, 'unit' => 'acre'],
            'farmer_2' => ['name' => 'Bogale Farm', 'size' => 8, 'unit' => 'acre'],
            'farmer_3' => ['name' => 'Kyaiklat Farm', 'size' => 15, 'unit' => 'acre'],
            'farmer_4' => ['name' => 'Bago Farm', 'size' => 10, 'unit' => 'acre'],
            'farmer_5' => ['name' => 'Pyay Farm', 'size' => 18, 'unit' => 'acre'],
        ];

        foreach ($definitions as $farmerKey => $data) {
            $userId = $this->users[$farmerKey];

            $farm = DB::table('farms')
                ->where('user_id', $userId)
                ->where('farm_name', $data['name'])
                ->first();

            if ($farm) {
                $this->farms[$farmerKey] = $farm->id;

                continue;
            }

            $this->farms[$farmerKey] = DB::table('farms')->insertGetId([
                'user_id' => $userId,
                'farm_name' => $data['name'],
                'farm_size' => $data['size'],
                'farm_size_unit' => $data['unit'],
                'description' => 'CANEXUS demonstration farm.',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
        }
    }

    private function createProcurementData(): void
    {
        $regionA = $this->findRegion('Ayeyarwady');
        $regionB = $this->findRegion('Bago');

        $townships = [
            'Hinthada' => $this->findTownship('Hinthada', $regionA->id),
            'Bogale' => $this->findTownship('Bogale', $regionA->id),
            'Kyaiklat' => $this->findTownship('Kyaiklat', $regionA->id),
            'Bago' => $this->findTownship('Bago', $regionB->id),
            'Pyay' => $this->findTownship('Pyay', $regionB->id),
        ];

        foreach (['a' => $regionA, 'b' => $regionB] as $factoryKey => $region) {
            $factoryId = $this->factories[$factoryKey];

            $this->firstOrCreate('factory_procurement_areas', [
                'factory_id' => $factoryId,
                'region_id' => $region->id,
            ], [
                'is_active' => true,
                'notes' => 'CANEXUS demonstration procurement area.',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $season = $this->firstOrCreate('procurement_seasons', [
                'factory_id' => $factoryId,
                'starting_date' => '2026-01-01',
                'ending_date' => '2027-12-31',
            ], [
                'total_capacity_tons' => 100000,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->seasons[$factoryKey] = $season;

            $price = $this->firstOrCreate('factory_cane_prices', [
                'procurement_season_id' => $season,
                'effective_from' => '2026-01-01',
            ], [
                'price_per_ton' => 100000,
                'effective_until' => null,
                'created_by' => $this->users["manager_{$factoryKey}"],
                'created_at' => $this->now,
            ]);

            $this->prices[$factoryKey] = $price;

            $settings = [
                'cane_price' => ['per_ton', 100000],
                'transport' => ['per_ton', 5000],
                'labor' => ['per_ton', 3000],
            ];

            foreach ($settings as $type => [$method, $rate]) {
                $this->costSettings[$factoryKey][$type] = $this->firstOrCreate(
                    'factory_cost_settings',
                    [
                        'factory_id' => $factoryId,
                        'cost_type' => $type,
                        'calculation_method' => $method,
                        'effective_from' => '2026-01-01',
                    ],
                    [
                        'created_by' => $this->users["manager_{$factoryKey}"],
                        'rate' => $rate,
                        'currency' => 'MMK',
                        'effective_until' => null,
                        'is_active' => true,
                        'notes' => 'CANEXUS sample pricing and cost setting.',
                        'created_at' => $this->now,
                        'updated_at' => $this->now,
                    ]
                );
            }

            $townshipNames = $factoryKey === 'a'
                ? ['Hinthada', 'Bogale', 'Kyaiklat']
                : ['Bago', 'Pyay'];

            foreach ($townshipNames as $townshipName) {
                $township = $townships[$townshipName];

                $this->firstOrCreate('factory_procurement_distances', [
                    'factory_id' => $factoryId,
                    'township_id' => $township->id,
                ], [
                    'distance_miles' => $townshipName === 'Hinthada' ? 12 : 20,
                    'is_active' => true,
                    'notes' => 'Sample manual procurement distance.',
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);
            }
        }

        $this->townships = $townships;
    }

    private array $townships = [];

    private function createTransportData(): void
    {
        foreach (['a', 'b'] as $factoryKey) {
            $factoryId = $this->factories[$factoryKey];

            $teamName = $factoryKey === 'a'
                ? 'CANEXUS Demo Transport Team A'
                : 'CANEXUS Demo Transport Team B';

            $leaderKey = "leader_{$factoryKey}";

            $team = $this->firstOrCreate('transport_teams', [
                'factory_id' => $factoryId,
                'name' => $teamName,
            ], [
                'description' => 'Sample transport team for delivery demonstrations.',
                'leader_membership_id' => $this->memberships[$leaderKey],
                'status_id' => $this->masterData['status']['active'],
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->teams[$factoryKey] = $team;

            $driverKeys = $factoryKey === 'a'
                ? ['driver_a1', 'driver_a2']
                : ['driver_b1'];

            foreach ($driverKeys as $index => $driverKey) {
                $vehicleRegistration = $factoryKey === 'a'
                    ? ($index === 0 ? 'CAN-DEMO-A-001' : 'CAN-DEMO-A-002')
                    : 'CAN-DEMO-B-001';

                $vehicle = $this->firstOrCreate('vehicles', [
                    'factory_id' => $factoryId,
                    'registration_number' => $vehicleRegistration,
                ], [
                    'vehicle_type' => 'Truck',
                    'capacity_tons' => 20,
                    'description' => 'CANEXUS demonstration delivery truck.',
                    'status_id' => $this->masterData['status']['active'],
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);

                $this->vehicles[$driverKey] = $vehicle;

                $teamMember = $this->firstOrCreate('transport_team_members', [
                    'factory_membership_id' => $this->memberships[$driverKey],
                ], [
                    'transport_team_id' => $team,
                    'vehicle_id' => $vehicle,
                    'status_id' => $this->masterData['status']['active'],
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);

                $this->teamMembers[$driverKey] = $teamMember;
            }
        }
    }

    private function createSupplyRequests(): void
    {
        $definitions = [
            ['CAN-DEMO-2026-001', 'farmer_1', 'a', 'Hinthada', 30, 'accepted'],
            ['CAN-DEMO-2026-002', 'farmer_2', 'a', 'Bogale', 25, 'accepted'],
            ['CAN-DEMO-2026-003', 'farmer_3', 'a', 'Kyaiklat', 35, 'accepted'],
            ['CAN-DEMO-2026-004', 'farmer_4', 'b', 'Bago', 40, 'accepted'],
            ['CAN-DEMO-2026-005', 'farmer_5', 'b', 'Pyay', 28, 'accepted'],
            ['CAN-DEMO-2026-006', 'farmer_1', 'a', 'Hinthada', 20, 'accepted'],
            ['CAN-DEMO-2026-007', 'farmer_2', 'a', 'Bogale', 15, 'pending'],
            ['CAN-DEMO-2026-008', 'farmer_4', 'b', 'Bago', 18, 'rejected'],
        ];

        foreach ($definitions as [$number, $farmerKey, $factoryKey, $townshipName, $quantity, $status]) {
            $factoryId = $this->factories[$factoryKey];
            $farmerId = $this->users[$farmerKey];
            $township = $this->townships[$townshipName];
            $farmId = $this->farms[$farmerKey];

            $existing = DB::table('supply_requests')
                ->where('request_number', $number)
                ->first();

            if ($existing) {
                $this->requests[$number] = $existing->id;

                continue;
            }

            $isAccepted = $status === 'accepted';
            $isRejected = $status === 'rejected';

            $id = DB::table('supply_requests')->insertGetId([
                'request_number' => $number,
                'farmer_id' => $farmerId,
                'farm_id' => $farmId,
                'farm_name_snapshot' => DB::table('farms')->where('id', $farmId)->value('farm_name'),
                'factory_id' => $factoryId,
                'procurement_season_id' => $this->seasons[$factoryKey],
                'township_id' => $township->id,
                'farm_location' => $townshipName,
                'requested_quantity' => $quantity,
                'accepted_quantity' => $isAccepted ? $quantity : null,
                'expected_harvest_date' => Carbon::parse('2026-12-20')->toDateString(),
                'additional_notes' => 'CANEXUS sample supply request.',
                'estimated_distance_miles' => 20,
                'estimated_cane_price_per_ton' => 100000,
                'estimated_transport_cost_method' => 'per_ton',
                'estimated_transport_rate' => 5000,
                'estimated_transport_cost' => $quantity * 5000,
                'estimated_labor_cost_method' => 'per_ton',
                'estimated_labor_rate' => 3000,
                'estimated_labor_cost' => $quantity * 3000,
                'estimated_other_deductions' => 0,
                'estimated_gross_amount' => $quantity * 100000,
                'estimated_net_amount' => $quantity * 92000,
                'status_id' => $this->masterData['supply-request-status'][$status],
                'rejection_reason' => $isRejected ? 'Sample rejection for demonstration.' : null,
                'reviewed_by' => ($isAccepted || $isRejected)
                    ? $this->users["manager_{$factoryKey}"]
                    : null,
                'reviewed_at' => ($isAccepted || $isRejected) ? $this->now : null,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->requests[$number] = $id;
        }
    }

    private function createTripsAndDeliveries(): void
    {
        $definitions = [
            ['CAN-DEMO-2026-001', 'a', 'driver_a1', 15, 'delivered', 18, 3],
            ['CAN-DEMO-2026-001', 'a', 'driver_a2', 15, 'delivered', 17, 2],
            ['CAN-DEMO-2026-002', 'a', 'driver_a1', 25, 'delivered', 27, 2],
            ['CAN-DEMO-2026-004', 'b', 'driver_b1', 40, 'delivered', 43, 3],
            ['CAN-DEMO-2026-003', 'a', 'driver_a2', 20, 'in_transit', null, null],
            ['CAN-DEMO-2026-005', 'b', 'driver_b1', 20, 'assigned', null, null],
        ];

        foreach ($definitions as $index => [$requestNumber, $factoryKey, $driverKey, $planned, $status, $gross, $tare]) {
            $requestId = $this->requests[$requestNumber];
            $tripNumber = $index + 1;
            $globalTripNumber = (int) DB::table('trip_assignments')->max('trip_number') + 1;
            $tripCode = 'TRIP-' . now()->format('Ymd') . '-' . str_pad((string) $globalTripNumber, 6, '0', STR_PAD_LEFT);

            $trip = $this->firstOrCreate('trip_assignments', [
                'supply_request_id' => $requestId,
                'trip_number' => $tripNumber,
            ], [
                'trip_number' => $globalTripNumber,
                'trip_code' => $tripCode,
                'transport_team_id' => $this->teams[$factoryKey],
                'driver_team_member_id' => $this->teamMembers[$driverKey],
                'vehicle_id' => $this->vehicles[$driverKey],
                'scheduled_at' => Carbon::parse('2026-12-10')->addDays($index)->toDateTimeString(),
                'planned_tonnage' => $planned,
                'status_id' => $this->masterData['trip-status'][$status],
                'assigned_by' => $this->users["manager_{$factoryKey}"],
                'notes' => 'CANEXUS sample trip.',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->trips[$index] = $trip;

            $this->firstOrCreate('trip_status_history', [
                'trip_assignment_id' => $trip,
                'new_status_id' => $this->masterData['trip-status'][$status],
                'reason' => 'CANEXUS sample trip status.',
            ], [
                'previous_status_id' => null,
                'changed_by' => $this->users["manager_{$factoryKey}"],
                'created_at' => $this->now,
            ]);

            if ($status !== 'delivered') {
                continue;
            }

            $delivery = $this->firstOrCreate('delivery_records', [
                'trip_assignment_id' => $trip,
            ], [
                'gross_weight_tons' => $gross,
                'tare_weight_tons' => $tare,
                'weighbridge_ticket_number' => 'CAN-DEMO-TICKET-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'weighed_at' => $this->now,
                'recorded_by' => $this->users["manager_{$factoryKey}"],
                'notes' => 'CANEXUS sample weighbridge record.',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->deliveries[$index] = $delivery;

            $netWeight = $gross - $tare;
            $grossAmount = $netWeight * 100000;
            $transportCost = $netWeight * 5000;
            $laborCost = $netWeight * 3000;
            $otherCost = 0;
            $deductions = $transportCost + $laborCost + $otherCost;
            $netPayable = $grossAmount - $deductions;

            $payable = $this->firstOrCreate('delivery_payables', [
                'delivery_record_id' => $delivery,
            ], [
                'factory_cane_price_id' => $this->prices[$factoryKey],
                'cane_price_per_ton' => 100000,
                'gross_amount' => $grossAmount,
                'total_deductions' => $deductions,
                'net_payable' => $netPayable,
                'currency' => 'MMK',
                'calculated_at' => $this->now,
                'calculated_by' => $this->users["manager_{$factoryKey}"],
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->payables[$index] = $payable;

            $costs = [
                [
                    'type' => 'transport',
                    'setting' => $this->costSettings[$factoryKey]['transport'],
                    'basis' => $netWeight,
                    'rate' => 5000,
                    'amount' => $transportCost,
                ],
                [
                    'type' => 'labor',
                    'setting' => $this->costSettings[$factoryKey]['labor'],
                    'basis' => $netWeight,
                    'rate' => 3000,
                    'amount' => $laborCost,
                ],
            ];

            foreach ($costs as $cost) {
                $this->firstOrCreate('delivery_payable_costs', [
                    'delivery_payable_id' => $payable,
                    'cost_type' => $cost['type'],
                ], [
                    'factory_cost_setting_id' => $cost['setting'],
                    'calculation_method' => 'per_ton',
                    'calculation_basis' => $cost['basis'],
                    'calculation_unit' => 'ton',
                    'rate' => $cost['rate'],
                    'amount' => $cost['amount'],
                    'currency' => 'MMK',
                    'notes' => 'CANEXUS sample payable cost.',
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);
            }

            $factoryId = $this->factories[$factoryKey];
            $farmerId = DB::table('supply_requests')
                ->where('id', $requestId)
                ->value('farmer_id');

            $this->firstOrCreate('stock_transactions', [
                'delivery_record_id' => $delivery,
            ], [
                'factory_id' => $factoryId,
                'quantity_tons' => $netWeight,
                'transaction_type_id' => $this->masterData['stock-transaction-type']['incoming_delivery'],
                'recorded_by' => $this->users["manager_{$factoryKey}"],
                'transaction_date' => Carbon::today()->toDateString(),
                'notes' => 'CANEXUS sample incoming cane delivery.',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);

            $this->createPaymentForPayable(
                $index,
                $factoryKey,
                $farmerId,
                $payable,
                $netPayable
            );
        }
    }

    private function createPaymentForPayable(
        int $index,
        string $factoryKey,
        int $farmerId,
        int $payableId,
        float|int $amount
    ): void {
        $paymentReference = 'CAN-DEMO-PAY-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);

        $payment = $this->firstOrCreate('payments', [
            'transaction_reference' => $paymentReference,
        ], [
            'factory_id' => $this->factories[$factoryKey],
            'farmer_id' => $farmerId,
            'payment_method_id' => $this->masterData['payment-method']['bank-transfer'],
            'payment_status_id' => $this->masterData['payment-status']['paid'],
            'payment_method_snapshot' => 'Bank Transfer',
            'amount' => $amount,
            'currency' => 'MMK',
            'paid_at' => $this->now,
            'recorded_by' => $this->users["manager_{$factoryKey}"],
            'provider_name' => 'Sample Bank',
            'account_holder_name' => 'CANEXUS Demo Farmer',
            'account_number' => 'DEMO-' . ($index + 1),
            'destination_information' => 'Demonstration payment account.',
            'notes' => 'CANEXUS sample payment.',
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);

        $this->firstOrCreate('payment_allocations', [
            'payment_id' => $payment,
            'delivery_payable_id' => $payableId,
        ], [
            'allocated_amount' => $amount,
            'created_at' => $this->now,
        ]);
    }

    private function findRegion(string $name): object
    {
        $region = DB::table('regions')->where('name', $name)->first();

        if (! $region) {
            throw new RuntimeException("Region not found: {$name}");
        }

        return $region;
    }

    private function findTownship(string $name, int $regionId): object
    {
        $township = DB::table('townships')
            ->where('name', $name)
            ->where('region_id', $regionId)
            ->first();

        if (! $township) {
            throw new RuntimeException("Township not found: {$name}");
        }

        return $township;
    }

    private function firstOrCreate(string $table, array $lookup, array $values): int
    {
        $query = DB::table($table);

        foreach ($lookup as $column => $value) {
            $query->where($column, $value);
        }

        $existing = $query->lockForUpdate()->first();

        if ($existing) {
            return (int) $existing->id;
        }

        return (int) DB::table($table)->insertGetId(array_merge(
            $lookup,
            $values
        ));
    }
}
