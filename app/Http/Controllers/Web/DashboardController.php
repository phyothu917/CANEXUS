<?php

namespace App\Http\Controllers\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use App\Models\FactoryMembership;
use App\Support\AdminDashboardAccess;
use App\Services\TransportTeamMemberService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController
{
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
                ]),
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
                ])
                ->with([
                    'joinRequests' => function ($query) {
                        $query->with(['user', 'requestedRole'])
                            ->latest()
                            ->limit(6);
                    },
                ])
                ->first();

            return view('factory.dashboard', [
                'factory' => $factory,
                'activeRole' => $activeRole,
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

            return view('transport.leader-dashboard', [
                'factory' => $factory,
                'membership' => $membership,
                'activeRole' => $activeRole,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Driver Dashboard
        |--------------------------------------------------------------------------
        */

        if ($roleName === 'driver') {
            $membership = $user->factoryMemberships()
                ->with('factory')
                ->latest()
                ->first();

            $joinRequest = $user->factoryJoinRequests()
                ->with('factory')
                ->latest()
                ->first();

            $factory = $membership?->factory ?? $joinRequest?->factory;
            $vehicleAssignments = app(TransportTeamMemberService::class)
                ->getVehiclesForDriver($user);

            return view('transport.driver-dashboard', [
                'factory' => $factory,
                'membership' => $membership,
                'joinRequest' => $joinRequest,
                'vehicleAssignments' => $vehicleAssignments,
                'availableFactories' => Factory::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(),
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
