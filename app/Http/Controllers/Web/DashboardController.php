<?php

namespace App\Http\Controllers\Web;

use App\Contracts\FactoryCanePriceInterface;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Models\SupplyRequest;
use App\Models\TransportTeam;
use App\Models\TripAssignment;
use App\Models\TripStatusHistory;
use App\Support\AdminDashboardAccess;
use App\Services\TripManagementService;
use App\Services\TransportTeamMemberService;
use App\Services\SupplyRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController
{
    public function assignedSupplyRequests(): View
    {
        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');
        $roleName = strtolower($activeRole?->name ?? $user->role?->name ?? '');

        abort_unless(in_array($roleName, [
            'factory_account',
            'factory_manager',
            'transport_leader',
        ], true), 403);

        $membership = $user->factoryMemberships()
            ->with('factory')
            ->latest()
            ->first();
        $factory = $membership?->factory;

        $query = SupplyRequest::query()
            ->with([
                'farmer',
                'township',
                'transportTeam',
                'statusItem',
                'factory',
                'tripAssignments.status',
                'tripAssignments.deliveryRecord',
            ])
            ->whereHas('statusItem', fn ($query) => $query
                ->where('key', 'accepted'))
            ->whereNotNull('transport_team_id');

        $ledTeamIds = collect();

        if ($roleName === 'transport_leader') {
            $ledTeamIds = TransportTeam::query()
                ->whereHas('leaderMembership', fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->where('status', FactoryMembership::STATUS_ACTIVE))
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->whereHas('status', fn ($query) => $query->where('key', 'active'))
                ->pluck('id');

            $query->whereIn('transport_team_id', $ledTeamIds);
        } elseif ($roleName === 'factory_account') {
            $factory = $user->factory()->where('is_active', true)->first();
            $factoryIds = $factory ? collect([$factory->id]) : collect();
            $query->whereIn('factory_id', $factoryIds);
        } else {
            $factoryIds = $user->factoryMemberships()
                ->where('status', FactoryMembership::STATUS_ACTIVE)
                ->whereHas('factory', fn ($query) => $query->where('is_active', true))
                ->pluck('factory_id');

            $query->whereIn('factory_id', $factoryIds);
        }

        $assignedSupplyRequests = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $tripFormData = $roleName === 'transport_leader'
            ? app(TripManagementService::class)->getFormData()
            : [];
        $quantitySummaries = app(SupplyRequestService::class)
            ->quantitySummariesFor($assignedSupplyRequests->getCollection());

        return view('transport.assigned-supply-requests', [
            'factory' => $factory,
            'membership' => $membership,
            'assignedSupplyRequests' => $assignedSupplyRequests,
            'ledTeamIds' => $ledTeamIds,
            'drivers' => $tripFormData['drivers'] ?? collect(),
            'vehicles' => $tripFormData['vehicles'] ?? collect(),
            'quantitySummaries' => $quantitySummaries,
        ]);
    }

    public function __invoke(): View|RedirectResponse
    {
        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');
        $roleName = strtolower($user->role?->name ?? '');

        if (request()->routeIs('dashboard')) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        if (AdminDashboardAccess::isSuperAdmin($user)) {
            $users = User::query();
            $activeFactories = Factory::query()->where('is_active', true)->count();
            $totalFactories = Factory::query()->count();
            $pendingStaffRequests = FactoryJoinRequest::query()
                ->where('status', FactoryJoinRequest::STATUS_PENDING)
                ->count();
            $chartStart = now()->subMonths(11)->startOfMonth();
            $chartEnd = now()->endOfMonth();
            $registeredUsersByMonth = User::query()
                ->whereBetween('created_at', [$chartStart, $chartEnd])
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, COUNT(*) as total")
                ->groupByRaw("DATE_FORMAT(created_at, '%Y-%m')")
                ->pluck('total', 'month_key')
                ->map(fn ($total): int => (int) $total)
                ->all();
            $factoryActivityByMonth = SupplyRequest::query()
                ->whereBetween('created_at', [$chartStart, $chartEnd])
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, COUNT(*) as total")
                ->groupByRaw("DATE_FORMAT(created_at, '%Y-%m')")
                ->pluck('total', 'month_key')
                ->map(fn ($total): int => (int) $total)
                ->all();
            $chartLabels = [];
            $registeredUsersData = [];
            $factoryActivityData = [];

            for ($month = $chartStart->copy(); $month->lte($chartEnd); $month->addMonth()) {
                $key = $month->format('Y-m');
                $chartLabels[] = $month->format('M');
                $registeredUsersData[] = $registeredUsersByMonth[$key] ?? 0;
                $factoryActivityData[] = $factoryActivityByMonth[$key] ?? 0;
            }

            return view('super-admin.dashboard', [
                'totalUsers' => (clone $users)->count(),
                'verifiedUsers' => (clone $users)->whereNotNull('email_verified_at')->count(),
                'recentUsers' => (clone $users)->latest()->limit(6)->get([
                    'id',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'email',
                    'created_at',
                    'role_id',
                    'is_active',
                    'email_verified_at',
                ]),
                'activeFactories' => $activeFactories,
                'totalFactories' => $totalFactories,
                'pendingStaffRequests' => $pendingStaffRequests,
                'pendingStaffRequestList' => FactoryJoinRequest::query()
                    ->where('status', FactoryJoinRequest::STATUS_PENDING)
                    ->with(['user', 'factory', 'requestedRole'])
                    ->latest()
                    ->limit(3)
                    ->get(),
                'factoryStatusOverview' => Factory::query()
                    ->latest()
                    ->limit(4)
                    ->get(['id', 'name', 'is_active', 'created_at']),
                'recentActivityLogs' => ActivityLog::query()
                    ->latest('created_at')
                    ->latest('id')
                    ->limit(4)
                    ->get(['id', 'action', 'description', 'created_at']),
                'chartLabels' => $chartLabels,
                'registeredUsersData' => $registeredUsersData,
                'factoryActivityData' => $factoryActivityData,
                'rolesCount' => Role::query()->where('guard_name', 'web')->count(),
                'permissionsCount' => Permission::query()->where('guard_name', 'web')->count(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Factory Account Dashboard
        |--------------------------------------------------------------------------
        */

        if ($roleName === 'factory_account') {
            $factory = $user->factory()
                ->withCount([
                    'activeMembers',
                    'pendingJoinRequests',
                    'joinRequests as rejected_join_requests_count' => fn ($query) => $query
                        ->where('status', FactoryJoinRequest::STATUS_REJECTED),
                ])
                ->with([
                    'joinRequests' => function ($query) {
                        $query->with(['user', 'requestedRole'])
                            ->latest()
                            ->limit(6);
                    },
                ])
                ->first();

            $stockInTotal = 0.0;
            $stockInToday = 0.0;
            $confirmedDeliveriesToday = 0;
            $pendingSupplyRequests = collect();
            $pendingSupplyRequestsCount = 0;
            $pendingSupplyRequestsTons = 0.0;
            $pendingSupplyRequestsTodayCount = 0;
            $pendingSupplyProducerCount = 0;
            $activeTripCount = 0;
            $activeTruckCount = 0;
            $inTransitTripCount = 0;
            $atWeighbridgeTripCount = 0;
            $deliveredTodayCount = 0;
            $currentProcurementSeason = null;
            $seasonCapacityTons = null;
            $acceptedInSeasonTons = 0.0;
            $capacityUtilizationPercent = null;
            $capacityGaugeDash = 0.0;
            $currentCanePrice = null;
            $recentTripStatusEvents = collect();

            if ($factory) {
                $pendingSupplyRequestsQuery = $factory->supplyRequests()
                    ->whereHas('statusItem', fn ($query) => $query
                        ->where('key', 'pending')
                        ->whereHas('category', fn ($categoryQuery) => $categoryQuery
                            ->where('key', 'supply-request-status')));

                $pendingSupplyRequestsCount = (clone $pendingSupplyRequestsQuery)->count();
                $pendingSupplyRequestsTons = (float) (clone $pendingSupplyRequestsQuery)
                    ->sum('requested_quantity');
                $pendingSupplyProducerCount = (clone $pendingSupplyRequestsQuery)
                    ->distinct()
                    ->count('farmer_id');
                $pendingSupplyRequestsTodayCount = (clone $pendingSupplyRequestsQuery)
                    ->whereDate('created_at', today())
                    ->count();
                $pendingSupplyRequests = (clone $pendingSupplyRequestsQuery)
                    ->with(['farmer', 'farm', 'township', 'statusItem'])
                    ->latest('created_at')
                    ->latest('id')
                    ->limit(6)
                    ->get();

                $stockInQuery = $factory->stockTransactions()
                    ->whereHas('transactionType', fn ($query) => $query
                        ->where('key', 'incoming_delivery')
                        ->whereHas('category', fn ($categoryQuery) => $categoryQuery
                            ->where('key', 'stock-transaction-type')));

                $stockInTotal = (float) (clone $stockInQuery)->sum('quantity_tons');
                $todayStockInQuery = (clone $stockInQuery)
                    ->whereDate('transaction_date', today());
                $stockInToday = (float) (clone $todayStockInQuery)->sum('quantity_tons');
                $confirmedDeliveriesToday = (clone $todayStockInQuery)->count();

                $factoryTripsQuery = TripAssignment::query()
                    ->whereHas('supplyRequest', fn ($query) => $query
                        ->where('factory_id', $factory->id));
                $activeStatuses = ['assigned', 'in_transit', 'arrived'];

                $activeTripsQuery = (clone $factoryTripsQuery)
                    ->whereHas('status', fn ($query) => $query
                        ->whereIn('key', $activeStatuses));
                $activeTripCount = (clone $activeTripsQuery)->count();
                $activeTruckCount = (clone $activeTripsQuery)
                    ->whereNotNull('vehicle_id')
                    ->distinct()
                    ->count('vehicle_id');
                $inTransitTripCount = (clone $factoryTripsQuery)
                    ->whereHas('status', fn ($query) => $query
                        ->where('key', 'in_transit'))
                    ->count();
                $atWeighbridgeTripCount = (clone $factoryTripsQuery)
                    ->whereHas('status', fn ($query) => $query
                        ->where('key', 'arrived'))
                    ->count();
                $deliveredTodayCount = (clone $factoryTripsQuery)
                    ->whereHas('status', fn ($query) => $query
                        ->where('key', 'delivered'))
                    ->whereHas('deliveryRecord', fn ($query) => $query
                        ->whereDate('weighed_at', today()))
                    ->count();

                $currentProcurementSeason = $factory->procurementSeasons()
                    ->whereDate('starting_date', '<=', today())
                    ->whereDate('ending_date', '>=', today())
                    ->latest('starting_date')
                    ->first();

                if ($currentProcurementSeason) {
                    $seasonCapacityTons = $currentProcurementSeason->total_capacity_tons !== null
                        ? (float) $currentProcurementSeason->total_capacity_tons
                        : null;
                    $acceptedInSeasonTons = $currentProcurementSeason->consumedCapacityTons();

                    if ($seasonCapacityTons > 0) {
                        $capacityUtilizationPercent = min(
                            100,
                            round(($acceptedInSeasonTons / $seasonCapacityTons) * 100, 1)
                        );
                        $capacityGaugeDash = round(239 * $capacityUtilizationPercent / 100, 1);
                    }
                }

                $currentCanePrice = app(FactoryCanePriceInterface::class)
                    ->findEffectiveForFactory((int) $factory->id, now())
                    ?->price_per_ton;

                $recentTripStatusEvents = TripStatusHistory::query()
                    ->with(['newStatus', 'tripAssignment'])
                    ->whereHas('tripAssignment.supplyRequest', fn ($query) => $query
                        ->where('factory_id', $factory->id))
                    ->latest('created_at')
                    ->limit(4)
                    ->get();
            }

            return view('factory.dashboard', [
                'factory' => $factory,
                'activeRole' => $activeRole,
                'stockInTotal' => $stockInTotal,
                'stockInToday' => $stockInToday,
                'confirmedDeliveriesToday' => $confirmedDeliveriesToday,
                'pendingSupplyRequests' => $pendingSupplyRequests,
                'pendingSupplyRequestsCount' => $pendingSupplyRequestsCount,
                'pendingSupplyRequestsTons' => $pendingSupplyRequestsTons,
                'pendingSupplyRequestsTodayCount' => $pendingSupplyRequestsTodayCount,
                'pendingSupplyProducerCount' => $pendingSupplyProducerCount,
                'activeTripCount' => $activeTripCount,
                'activeTruckCount' => $activeTruckCount,
                'inTransitTripCount' => $inTransitTripCount,
                'atWeighbridgeTripCount' => $atWeighbridgeTripCount,
                'deliveredTodayCount' => $deliveredTodayCount,
                'currentProcurementSeason' => $currentProcurementSeason,
                'seasonCapacityTons' => $seasonCapacityTons,
                'acceptedInSeasonTons' => $acceptedInSeasonTons,
                'capacityUtilizationPercent' => $capacityUtilizationPercent,
                'capacityGaugeDash' => $capacityGaugeDash,
                'currentCanePrice' => $currentCanePrice,
                'recentTripStatusEvents' => $recentTripStatusEvents,
            ]);
        }

        if (in_array($roleName, [
            'factory_manager',
            'warehouse',
            'transport_leader',
        ], true)) {
            $membership = $user->factoryMemberships()
                ->with('factory')
                ->latest()
                ->first();

            $joinRequest = $user->factoryJoinRequests()
                ->with('factory')
                ->latest()
                ->first();

            $hasActiveMembership = $membership
                && $membership->status === FactoryMembership::STATUS_ACTIVE;

            if (! $hasActiveMembership) {
                $factory = $membership?->factory ?? $joinRequest?->factory;

                return view('factory.manager-dashboard', [
                    'factory' => $factory,
                    'membership' => $membership,
                    'joinRequest' => $joinRequest,
                    'availableFactories' => Factory::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get(),
                    'activeRole' => $activeRole,
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Factory Manager Dashboard
        |--------------------------------------------------------------------------
        */

        if ($roleName === 'factory_manager') {
            $membership = $user->factoryMemberships()
                ->with('factory')
                ->latest()
                ->first();

            $joinRequest = $user->factoryJoinRequests()
                ->with('factory')
                ->latest()
                ->first();

            $factory = $membership?->factory ?? $joinRequest?->factory;

            return view('factory.manager-dashboard', [
                'factory' => $factory,
                'membership' => $membership,
                'joinRequest' => $joinRequest,
                'availableFactories' => Factory::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(),
                'activeRole' => $activeRole,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Warehouse Manager Dashboard
        |--------------------------------------------------------------------------
        */

        if ($roleName === 'warehouse') {
            $membership = $user->factoryMemberships()
                ->with('factory')
                ->latest()
                ->first();

            $factory = $membership?->factory;

            return view('warehouse.manager-dashboard', [
                'factory' => $factory,
                'membership' => $membership,
                'activeRole' => $activeRole,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Transport Leader Dashboard
        |--------------------------------------------------------------------------
        */

        if ($roleName === 'transport_leader') {
            $membership = $user->factoryMemberships()
                ->with('factory')
                ->latest()
                ->first();

            $factory = $membership?->factory;
            $ledTeamIds = collect();

            if ($membership && $membership->status === FactoryMembership::STATUS_ACTIVE) {
                $ledTeamIds = TransportTeam::query()
                    ->whereHas('leaderMembership', fn ($query) => $query
                        ->where('user_id', $user->id)
                        ->where('status', FactoryMembership::STATUS_ACTIVE))
                    ->where('factory_id', $factory?->id)
                    ->whereHas('status', fn ($query) => $query->where('key', 'active'))
                    ->pluck('id');
            }

            $assignedSupplyRequestQuery = SupplyRequest::query()
                ->with([
                    'farmer',
                    'township',
                    'transportTeam',
                    'statusItem',
                    'tripAssignments.status',
                    'tripAssignments.deliveryRecord',
                ])
                ->whereIn('transport_team_id', $ledTeamIds)
                ->whereHas('statusItem', fn ($query) => $query
                    ->where('key', 'accepted'));

            $assignedSupplyRequestCount = (clone $assignedSupplyRequestQuery)->count();

            $assignedSupplyRequests = $assignedSupplyRequestQuery
                ->latest('transport_start_date')
                ->limit(10)
                ->get();

            return view('transport.leader-dashboard', [
                'factory' => $factory,
                'membership' => $membership,
                'assignedSupplyRequests' => $assignedSupplyRequests,
                'assignedSupplyRequestCount' => $assignedSupplyRequestCount,
                'ledTeamIds' => $ledTeamIds,
                'activeRole' => $activeRole,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Existing Dashboard for Other Roles
        |--------------------------------------------------------------------------
        */

        $stats = [];

        if ($user->can('manage users')) {
            $userCounts = User::query()
                ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) AS verified')
                ->first();

            $stats[] = [
                'label' => 'Total users',
                'value' => $userCounts->total,
                'icon' => 'users-round',
                'tone' => 'indigo',
            ];

            $stats[] = [
                'label' => 'Verified accounts',
                'value' => $userCounts->verified,
                'icon' => 'check-circle',
                'tone' => 'emerald',
            ];
        }

        if ($user->can('manage roles')) {
            $stats[] = [
                'label' => 'Roles',
                'value' => Role::query()->where('guard_name', 'web')->count(),
                'icon' => 'shield',
                'tone' => 'amber',
            ];
        }

        if ($user->can('manage permissions')) {
            $stats[] = [
                'label' => 'Permissions',
                'value' => Permission::query()->where('guard_name', 'web')->count(),
                'icon' => 'key-round',
                'tone' => 'violet',
            ];
        }

        return view('dashboard', [
            'canManageUsers' => $user->can('manage users'),
            'activeRole' => $activeRole,
            'recentUsers' => $user->can('manage users')
                ? User::query()->latest()->limit(6)->get([
                    'id',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'email',
                    'created_at',
                ])
                : collect(),
            'stats' => $stats,
        ]);
    }
}
