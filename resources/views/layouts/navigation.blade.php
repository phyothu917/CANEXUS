<div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden" aria-hidden="true"></div>

<aside
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-slate-800 bg-slate-950 text-slate-300 transition-[width,transform] duration-200 lg:translate-x-0"
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen, 'lg:w-[5.5rem]': sidebarCollapsed }"
    aria-label="Main navigation">

    {{-- Sidebar Header --}}
    <div class="flex h-[4.5rem] items-center gap-1 border-b border-slate-800 px-5">
        <img src="{{ asset('images/canexus-favicon.png') }}" alt="" aria-hidden="true"
            class="h-12 w-12 shrink-0 object-contain"
            style="filter: brightness(0) invert(1) drop-shadow(0 1px 4px rgb(0 0 0 / 70%));">

        <span class="truncate text-sm font-semibold tracking-wide text-white"
            :class="{ 'lg:hidden': sidebarCollapsed }">
            {{ strtoupper(config('app.name', 'CANEXUS')) }}
        </span>
    </div>

    {{-- Sidebar Navigation --}}
    <div class="flex-1 overflow-y-auto px-3 py-5">
        @php
            $staffRoleNames = ['factory_manager', 'warehouse', 'transport_leader'];
            $activeRoleName = strtolower(($activeRole ?? null)?->name ?? '');

            $factoryStaffRestricted = false;

            if (in_array($activeRoleName, $staffRoleNames, true)) {
                $hasActiveFactoryMembership = auth()
                    ->user()
                    ->factoryMemberships()
                    ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE)
                    ->exists();

                $factoryStaffRestricted = !$hasActiveFactoryMembership;
            }
        @endphp

        {{-- Active Role Switcher --}}
        @if (isset($availableRoles) && $availableRoles->count() > 1)
            <label for="active-role-switcher" class="sidebar-label">
                Active role
            </label>

            <form method="POST" action="{{ route('active-role.update') }}" class="mb-5">
                @csrf

                <select id="active-role-switcher" name="role_id"
                    class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-400/40"
                    aria-label="Switch active role" onchange="this.form.submit()">
                    @foreach ($availableRoles as $role)
                        <option value="{{ $role->id }}" @selected(($activeRole ?? null)?->id === $role->id)>
                            {{ \Illuminate\Support\Str::headline($role->name) }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif

        @if (!$factoryStaffRestricted)

            {{-- FACTORY ACCOUNT NAVIGATION --}}
            @if (($activeRole ?? null)?->name === 'factory_account')

                @php
                    $factoryNavigation = [
                        [
                            'key' => 'staff',
                            'label' => 'Staffs',
                            'icon' => 'users-round',
                            'children' => [
                                [
                                    'label' => 'Staff Members',
                                    'route' => 'role.factory-memberships.index',
                                ],
                                [
                                    'label' => 'Join Requests',
                                    'route' => 'role.factory-join-requests.index',
                                ],
                            ],
                        ],
                        [
                            'key' => 'supply-requests',
                            'label' => 'Supply Requests',
                            'icon' => 'clipboard-list',
                            'children' => [],
                        ],
                        [
                            'key' => 'capacity',
                            'label' => 'Capacity & Pricing',
                            'icon' => 'trending-up',
                            'children' => [],
                        ],
                        [
                            'key' => 'transportation',
                            'label' => 'Transportation',
                            'icon' => 'truck',
                            'children' => [
                                [
                                    'label' => 'Team Management',
                                    'route' => 'role.transport-teams.index',
                                    'active' => 'role.transport-teams.*',
                                ],
                                [
                                    'label' => 'Service Areas',
                                    'route' => 'role.transport-team-areas.index',
                                    'active' => 'role.transport-team-areas.*',
                                ],
                                [
                                    'label' => 'Vehicles',
                                    'route' => 'role.vehicles.index',
                                    'active' => 'role.vehicles.*',
                                ],
                                [
                                    'label' => 'Drivers',
                                    'route' => 'role.transport-team-members.index',
                                    'active' => 'role.transport-team-members.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'trip-assignments',
                            'label' => 'Trip Assignments',
                            'icon' => 'route',
                            'children' => [
                                [
                                    'label' => 'Assigned Supply Requests',
                                    'route' => 'role.assigned-supply-requests.index',
                                    'active' => 'role.assigned-supply-requests.*',
                                ],
                                [
                                    'label' => 'Manage Trips',
                                    'route' => 'role.trip-assignments.index',
                                    'active' => 'role.trip-assignments.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'delivery',
                            'label' => 'Delivery & Weighing',
                            'icon' => 'clipboard-check',
                            'children' => [
                                [
                                    'label' => 'Delivery Records',
                                    'route' => 'role.factory-delivery-records.index',
                                    'active' => 'role.factory-delivery-records.*',
                                ],
                                [
                                    'label' => 'Weighing Records',
                                    'route' => 'role.factory-weighing-records.index',
                                    'active' => 'role.factory-weighing-records.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'stock-in',
                            'label' => 'Stock In',
                            'icon' => 'package-plus',
                            'route' => 'role.stock-in.index',
                            'children' => [],
                        ],
                        [
                            'key' => 'payments',
                            'label' => 'Payments',
                            'icon' => 'wallet',
                            'route' => 'role.payments.index',
                            'tab' => 'outstanding',
                            'children' => [],
                        ],
                        [
                            'key' => 'reports',
                            'label' => 'Reports & Analytics',
                            'icon' => 'chart-no-axes-combined',
                            'route' => 'role.factory-reports.index',
                            'children' => [],
                        ],
                        [
                            'key' => 'cost-management',
                            'label' => 'Cost Management',
                            'icon' => 'wallet',
                            'children' => [],
                        ],
                        [
                            'key' => 'procurement-areas',
                            'label' => 'Procurement Areas',
                            'icon' => 'map-pin',
                            'children' => [],
                        ],
                    ];
                @endphp

                <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">
                    Factory Workspace
                </p>

                <nav class="space-y-1" aria-label="Factory Workspace" x-data="{
                    openMenus: {
                        capacity: {{ request()->routeIs('role.procurement.*') ? 'true' : 'false' }},
                        transportation: {{ request()->routeIs('role.transport-teams.*', 'role.transport-team-areas.*', 'role.vehicles.*', 'role.transport-team-members.*') ? 'true' : 'false' }},
                        'trip-assignments': {{ request()->routeIs('role.assigned-supply-requests.*', 'role.trip-assignments.*') ? 'true' : 'false' }},
                        delivery: {{ request()->routeIs('role.factory-delivery-records.*', 'role.factory-weighing-records.*') ? 'true' : 'false' }},
                        staff: {{ request()->routeIs('role.factory-memberships.*', 'role.factory-join-requests.*') ? 'true' : 'false' }},
                    }
                }">

                    {{-- Dashboard --}}
                    <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                        @click="sidebarOpen = false" @class([
                            'sidebar-link',
                            'sidebar-link-active' => request()->routeIs('role.dashboard'),
                        ])
                        :title="sidebarCollapsed ? 'Dashboard' : null">
                        <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                    </a>

                    {{-- Factory Modules --}}
                    @foreach ($factoryNavigation as $module)
                        @if (count($module['children']) > 0)
                            {{-- Expandable Module --}}
                            <div>
                                <button type="button"
                                    @click="openMenus['{{ $module['key'] }}'] = !openMenus['{{ $module['key'] }}']"
                                    @class([
                                        'sidebar-link w-full',
                                        'sidebar-link-active' =>
                                            $module['key'] === 'staff' &&
                                            request()->routeIs(
                                                'role.factory-memberships.*',
                                                'role.factory-join-requests.*'),
                                    ])
                                    :class="{ 'bg-slate-800 text-white': openMenus['{{ $module['key'] }}'] }"
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null"
                                    :aria-expanded="openMenus['{{ $module['key'] }}']">

                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />

                                    <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>

                                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform"
                                        x-show="!sidebarCollapsed"
                                        x-bind:class="{ 'rotate-180': openMenus['{{ $module['key'] }}'] }" />
                                </button>

                                {{-- Submenu --}}
                                <div x-cloak x-show="openMenus['{{ $module['key'] }}'] && !sidebarCollapsed"
                                    x-transition class="ml-5 mt-1 space-y-1 border-l border-slate-700 pl-3">

                                    @foreach ($module['children'] as $child)
                                        @php
                                            $childLabel = is_array($child) ? $child['label'] ?? '' : $child;
                                            $childRoute = is_array($child) ? $child['route'] ?? null : null;
                                        @endphp
                                        @if ($childRoute === 'role.factory-memberships.index')
                                            <a href="{{ route('role.factory-memberships.index', [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                            ]) }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' => request()->routeIs(
                                                        'role.factory-memberships.*'),
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' => !request()->routeIs(
                                                        'role.factory-memberships.*'),
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @elseif ($childRoute === 'role.factory-join-requests.index')
                                            <a href="{{ route('role.factory-join-requests.index', [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                            ]) }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' => request()->routeIs(
                                                        'role.factory-join-requests.*'),
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' => !request()->routeIs(
                                                        'role.factory-join-requests.*'),
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @elseif (in_array($childRoute, ['role.procurement.index', 'role.payments.index'], true))
                                            @php
                                                $defaultTab =
                                                    $childRoute === 'role.procurement.index'
                                                        ? 'seasons'
                                                        : 'outstanding';
                                                $childActiveRoute =
                                                    $child['active'] ??
                                                    ($childRoute === 'role.procurement.index'
                                                        ? 'role.procurement.*'
                                                        : $childRoute);
                                                $childTab = $child['tab'] ?? null;
                                            @endphp
                                            <a href="{{ route($childRoute, [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                                'tab' => $child['tab'] ?? $defaultTab,
                                            ]) }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' =>
                                                        request()->routeIs($childActiveRoute) &&
                                                        ($childTab === null || request('tab', $defaultTab) === $childTab),
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' =>
                                                        !request()->routeIs($childActiveRoute) ||
                                                        ($childTab !== null && request('tab', $defaultTab) !== $childTab),
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @elseif ($childRoute)
                                            @php
                                                $childUrl = route($childRoute, [
                                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                                ]);
                                                $childIsActive = request()->routeIs($child['active'] ?? $childRoute);
                                            @endphp
                                            <a href="{{ $childUrl }}" @click="sidebarOpen = false"
                                                @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' => $childIsActive,
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' => !$childIsActive,
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @else
                                            <div class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs text-slate-400"
                                                title="This module has not been implemented yet">

                                                <span>{{ $childLabel }}</span>

                                                <span class="shrink-0 text-[10px] text-slate-500">
                                                    Soon
                                                </span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            @if ($module['key'] === 'payments')
                                <a href="{{ route($module['route'], [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                    'tab' => $module['tab'],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs($module['route']),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'reports')
                                <a href="{{ route($module['route'], [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.factory-reports.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'capacity')
                                <a href="{{ route('role.procurement.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.procurement.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'supply-requests')
                                <a href="{{ route('role.factory.supply-requests.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs(
                                            'role.factory.supply-requests.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'stock-in')
                                <a href="{{ route($module['route'], [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.stock-in.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'procurement-areas')
                                <a href="{{ route('role.procurement-areas.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.procurement-areas.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'cost-management')
                                <a href="{{ route('role.cost-management.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.cost-management.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @else
                                {{-- Module Without Submenu --}}
                                <div class="sidebar-link cursor-not-allowed opacity-70"
                                    title="{{ $module['label'] }} - Coming soon">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                    <span class="text-[10px] text-slate-500"
                                        :class="{ 'lg:hidden': sidebarCollapsed }">
                                        Soon
                                    </span>
                                </div>
                            @endif
                        @endif
                    @endforeach
                </nav>

                {{-- FACTORY MANAGER NAVIGATION --}}
            @elseif (($activeRole ?? null)?->name === 'factory_manager')
                @php
                    $managerNavigation = [
                        [
                            'key' => 'supply-requests',
                            'label' => 'Supply Requests',
                            'icon' => 'clipboard-list',
                            'children' => [],
                        ],
                        [
                            'key' => 'capacity',
                            'label' => 'Capacity & Pricing',
                            'icon' => 'trending-up',
                            'children' => [
                                [
                                    'label' => 'Seasonal Capacity',
                                    'route' => 'role.procurement.index',
                                    'tab' => 'capacity',
                                ],
                                [
                                    'label' => 'Cane Purchasing Price',
                                    'route' => 'role.procurement.index',
                                    'tab' => 'prices',
                                ],
                                [
                                    'label' => 'Procurement Seasons',
                                    'route' => 'role.procurement.index',
                                    'tab' => 'seasons',
                                ],
                            ],
                        ],
                        [
                            'key' => 'transportation',
                            'label' => 'Transportation',
                            'icon' => 'truck',
                            'children' => [
                                [
                                    'label' => 'Team Management',
                                    'route' => 'role.transport-teams.index',
                                    'active' => 'role.transport-teams.*',
                                ],
                                [
                                    'label' => 'Service Areas',
                                    'route' => 'role.transport-team-areas.index',
                                    'active' => 'role.transport-team-areas.*',
                                ],
                                [
                                    'label' => 'Vehicles',
                                    'route' => 'role.vehicles.index',
                                    'active' => 'role.vehicles.*',
                                ],
                                [
                                    'label' => 'Drivers',
                                    'route' => 'role.transport-team-members.index',
                                    'active' => 'role.transport-team-members.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'trip-assignments',
                            'label' => 'Trip Assignments',
                            'icon' => 'route',
                            'children' => [
                                [
                                    'label' => 'Assigned Supply Requests',
                                    'route' => 'role.assigned-supply-requests.index',
                                    'active' => 'role.assigned-supply-requests.*',
                                ],
                                [
                                    'label' => 'Manage Trips',
                                    'route' => 'role.trip-assignments.index',
                                    'active' => 'role.trip-assignments.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'delivery',
                            'label' => 'Delivery & Weighing',
                            'icon' => 'clipboard-check',
                            'children' => [
                                [
                                    'label' => 'Delivery Records',
                                    'route' => 'role.factory-delivery-records.index',
                                    'active' => 'role.factory-delivery-records.*',
                                ],
                                [
                                    'label' => 'Weighing Records',
                                    'route' => 'role.factory-weighing-records.index',
                                    'active' => 'role.factory-weighing-records.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'cost-management',
                            'label' => 'Cost Management',
                            'icon' => 'wallet',
                            'children' => [],
                        ],
                        [
                            'key' => 'reports',
                            'label' => 'Reports & Analytics',
                            'icon' => 'chart-no-axes-combined',
                            'route' => 'role.factory-reports.index',
                            'children' => [],
                        ],
                        [
                            'key' => 'procurement-areas',
                            'label' => 'Procurement Areas',
                            'icon' => 'map-pin',
                            'children' => [],
                        ],
                    ];
                @endphp

                <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">
                    Factory Operations
                </p>

                <nav class="space-y-1" aria-label="Factory Operations" x-data="{
                    openMenus: {
                        capacity: {{ request()->routeIs('role.procurement.*') ? 'true' : 'false' }},
                        transportation: {{ request()->routeIs('role.transport-teams.*', 'role.transport-team-areas.*', 'role.vehicles.*', 'role.transport-team-members.*') ? 'true' : 'false' }},
                        'trip-assignments': {{ request()->routeIs('role.assigned-supply-requests.*', 'role.trip-assignments.*') ? 'true' : 'false' }},
                        delivery: {{ request()->routeIs('role.factory-delivery-records.*', 'role.factory-weighing-records.*') ? 'true' : 'false' }},
                    }
                }">
                    <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                        @click="sidebarOpen = false" @class([
                            'sidebar-link',
                            'sidebar-link-active' => request()->routeIs('role.dashboard'),
                        ])
                        :title="sidebarCollapsed ? 'Dashboard' : null">
                        <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                    </a>

                    @foreach ($managerNavigation as $module)
                        @if (count($module['children']) > 0)
                            <div>
                                <button type="button"
                                    @click="openMenus['{{ $module['key'] }}'] = !openMenus['{{ $module['key'] }}']"
                                    class="sidebar-link w-full"
                                    :class="{ 'bg-slate-800 text-white': openMenus['{{ $module['key'] }}'] }"
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null"
                                    :aria-expanded="openMenus['{{ $module['key'] }}']">

                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />

                                    <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>

                                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform"
                                        x-show="!sidebarCollapsed"
                                        x-bind:class="{ 'rotate-180': openMenus['{{ $module['key'] }}'] }" />
                                </button>

                                <div x-cloak x-show="openMenus['{{ $module['key'] }}'] && !sidebarCollapsed"
                                    x-transition class="ml-5 mt-1 space-y-1 border-l border-slate-700 pl-3">
                                    @foreach ($module['children'] as $child)
                                        @php
                                            $childLabel = is_array($child) ? $child['label'] ?? '' : $child;
                                            $childRoute = is_array($child) ? $child['route'] ?? null : null;
                                            $childTab = is_array($child) ? $child['tab'] ?? null : null;
                                        @endphp
                                        @if ($childRoute === 'role.procurement.index')
                                            <a href="{{ route('role.procurement.index', [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                                'tab' => $childTab,
                                            ]) }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' =>
                                                        request()->routeIs('role.procurement.*') &&
                                                        request('tab', 'seasons') === $childTab,
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' =>
                                                        !request()->routeIs('role.procurement.*') ||
                                                        request('tab', 'seasons') !== $childTab,
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @elseif ($childRoute)
                                            <a href="{{ route($childRoute, [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                            ]) }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' => request()->routeIs(
                                                        $child['active'] ?? $childRoute),
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' => !request()->routeIs(
                                                        $child['active'] ?? $childRoute),
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @else
                                            <div class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs text-slate-400"
                                                title="This module has not been implemented yet">
                                                <span>{{ $childLabel }}</span>
                                                <span class="shrink-0 text-[10px] text-slate-500">Soon</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            @if ($module['key'] === 'reports')
                                <a href="{{ route($module['route'], [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.factory-reports.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'capacity')
                                <a href="{{ route('role.procurement.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.procurement.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'supply-requests')
                                <a href="{{ route('role.factory.supply-requests.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs(
                                            'role.factory.supply-requests.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'procurement-areas')
                                <a href="{{ route('role.procurement-areas.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.procurement-areas.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @elseif ($module['key'] === 'cost-management')
                                <a href="{{ route('role.cost-management.index', [
                                    'roleSlug' => $roleSlugs[$activeRole->id],
                                ]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs('role.cost-management.*'),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @else
                                <div class="sidebar-link cursor-not-allowed opacity-70"
                                    title="{{ $module['label'] }} - Coming soon">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                    <span class="text-[10px] text-slate-500"
                                        :class="{ 'lg:hidden': sidebarCollapsed }">
                                        Soon
                                    </span>
                                </div>
                            @endif
                        @endif
                    @endforeach

                    {{-- Financial, roles and permissions are intentionally not available to factory managers. --}}
                </nav>

                {{-- WAREHOUSE MANAGER NAVIGATION --}}
            @elseif (($activeRole ?? null)?->name === 'warehouse')
                @php
                    $warehouseNavigation = [
                        [
                            'key' => 'incoming-deliveries',
                            'label' => 'Incoming Deliveries',
                            'icon' => 'truck',
                            'route' => 'role.incoming-deliveries.index',
                            'active' => 'role.incoming-deliveries.*',
                            'children' => [],
                        ],
                        [
                            'key' => 'weighing',
                            'label' => 'Weighing Operations',
                            'icon' => 'scale',
                            'route' => 'role.weighing.pending',
                            'active' => 'role.weighing.pending',
                            'children' => [],
                        ],
                        [
                            'key' => 'weighing-records',
                            'label' => 'Weighing Records',
                            'icon' => 'clipboard-list',
                            'route' => 'role.delivery-records.index',
                            'active' => 'role.delivery-records.*',
                            'children' => [],
                        ],
                        [
                            'key' => 'stock',
                            'label' => 'Stock In',
                            'icon' => 'clipboard-list',
                            'route' => 'role.stock-in.index',
                            'active' => 'role.stock-in.*',
                            'children' => [],
                        ],
                    ];
                @endphp

                <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">
                    Warehouse Operations
                </p>

                <nav class="space-y-1" aria-label="Warehouse Operations" x-data="{
                    openMenus: {
                        'stock-out': false
                    }
                }">
                    <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                        @click="sidebarOpen = false" @class([
                            'sidebar-link',
                            'sidebar-link-active' => request()->routeIs('role.dashboard'),
                        ])
                        :title="sidebarCollapsed ? 'Dashboard' : null">
                        <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                    </a>

                    @foreach ($warehouseNavigation as $module)
                        @if (count($module['children']) > 0)
                            <div>
                                <button type="button"
                                    @click="openMenus['{{ $module['key'] }}'] = !openMenus['{{ $module['key'] }}']"
                                    class="sidebar-link w-full"
                                    :class="{ 'bg-slate-800 text-white': openMenus['{{ $module['key'] }}'] }"
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null"
                                    :aria-expanded="openMenus['{{ $module['key'] }}']">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform"
                                        x-show="!sidebarCollapsed"
                                        x-bind:class="{ 'rotate-180': openMenus['{{ $module['key'] }}'] }" />
                                </button>

                                <div x-cloak x-show="openMenus['{{ $module['key'] }}'] && !sidebarCollapsed"
                                    x-transition class="ml-5 mt-1 space-y-1 border-l border-slate-700 pl-3">

                                    @foreach ($module['children'] as $child)
                                        @php
                                            $childLabel = is_array($child) ? $child['label'] ?? '' : $child;
                                            $childRoute = is_array($child) ? $child['route'] ?? null : null;
                                            $childActive = is_array($child) ? $child['active'] ?? $childRoute : null;
                                        @endphp

                                        @if ($childRoute)
                                            <a href="{{ route($childRoute, [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                            ]) }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' => request()->routeIs($childActive),
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' => !request()->routeIs(
                                                        $childActive),
                                                ])>

                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @else
                                            <div class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs text-slate-400"
                                                title="This module has not been implemented yet">

                                                <span>{{ $childLabel }}</span>

                                                <span class="shrink-0 text-[10px] text-slate-500">
                                                    Soon
                                                </span>
                                            </div>
                                        @endif
                                    @endforeach

                                </div>
                            </div>
                        @else
                            @if (!empty($module['route']))
                                <a href="{{ route($module['route'], ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs(
                                            $module['active'] ?? $module['route']),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @else
                                <div class="sidebar-link cursor-not-allowed opacity-70"
                                    title="{{ $module['label'] }} - Coming soon">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                    <span class="text-[10px] text-slate-500"
                                        :class="{ 'lg:hidden': sidebarCollapsed }">
                                        Soon
                                    </span>
                                </div>
                            @endif
                        @endif
                    @endforeach
                </nav>

                {{-- TRANSPORT LEADER NAVIGATION --}}
            @elseif (($activeRole ?? null)?->name === 'transport_leader')
                @php
                    $transportNavigation = [
                        [
                            'key' => 'trip-assignments',
                            'label' => 'Trip Assignments',
                            'icon' => 'route',
                            'children' => [
                                [
                                    'label' => 'Assigned Supply Requests',
                                    'route' => 'role.assigned-supply-requests.index',
                                    'active' => 'role.assigned-supply-requests.*',
                                ],
                                [
                                    'label' => 'Manage Trips',
                                    'route' => 'role.trip-assignments.index',
                                    'active' => 'role.trip-assignments.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'vehicles',
                            'label' => 'Vehicles',
                            'icon' => 'truck',
                            'route' => 'role.vehicles.index',
                            'active' => 'role.vehicles.*',
                            'children' => [],
                        ],
                        [
                            'key' => 'drivers',
                            'label' => 'Drivers',
                            'icon' => 'users',
                            'route' => 'role.transport-team-members.index',
                            'active' => 'role.transport-team-members.*',
                            'children' => [],
                        ],
                        [
                            'key' => 'team-management',
                            'label' => 'Transport Teams',
                            'icon' => 'users-round',
                            'children' => [
                                [
                                    'label' => 'Teams',
                                    'route' => 'role.transport-teams.index',
                                    'active' => 'role.transport-teams.*',
                                ],
                                [
                                    'label' => 'Service Areas',
                                    'route' => 'role.transport-team-areas.index',
                                    'active' => 'role.transport-team-areas.*',
                                ],
                            ],
                        ],
                        [
                            'key' => 'transport-records',
                            'label' => 'Transport Records',
                            'icon' => 'clipboard-list',
                            'children' => ['Trip Records', 'Delivery Trips'],
                        ],
                    ];
                @endphp

                <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">
                    Transport Operations
                </p>

                <nav class="space-y-1" aria-label="Transport Operations" x-data="{
                    openMenus: {
                        'trip-assignments': {{ request()->routeIs('role.assigned-supply-requests.*', 'role.trip-assignments.*') ? 'true' : 'false' }},
                        'team-management': {{ request()->routeIs('role.transport-teams.*', 'role.transport-team-areas.*') ? 'true' : 'false' }},
                        'transport-records': false
                    }
                }">
                    <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                        @click="sidebarOpen = false" @class([
                            'sidebar-link',
                            'sidebar-link-active' => request()->routeIs('role.dashboard'),
                        ])
                        :title="sidebarCollapsed ? 'Dashboard' : null">
                        <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                    </a>

                    @foreach ($transportNavigation as $module)
                        @if (count($module['children']) > 0)
                            <div>
                                <button type="button"
                                    @click="openMenus['{{ $module['key'] }}'] = !openMenus['{{ $module['key'] }}']"
                                    class="sidebar-link w-full"
                                    :class="{ 'bg-slate-800 text-white': openMenus['{{ $module['key'] }}'] }"
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null"
                                    :aria-expanded="openMenus['{{ $module['key'] }}']">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1 text-left" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                    <x-icon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform"
                                        x-show="!sidebarCollapsed"
                                        x-bind:class="{ 'rotate-180': openMenus['{{ $module['key'] }}'] }" />
                                </button>

                                <div x-cloak x-show="openMenus['{{ $module['key'] }}'] && !sidebarCollapsed"
                                    x-transition class="ml-5 mt-1 space-y-1 border-l border-slate-700 pl-3">
                                    @foreach ($module['children'] as $child)
                                        @php
                                            $childLabel = is_array($child) ? $child['label'] ?? '' : $child;
                                            $childRoute = is_array($child) ? $child['route'] ?? null : null;
                                            $childActive = is_array($child) ? $child['active'] ?? $childRoute : null;
                                        @endphp
                                        @if ($childRoute === 'role.dashboard')
                                            <a href="{{ route($childRoute, [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                            ]) }}#{{ $child['hash'] ?? '' }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' => request()->routeIs($childActive),
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' => !request()->routeIs(
                                                        $childActive),
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @elseif ($childRoute)
                                            <a href="{{ route($childRoute, [
                                                'roleSlug' => $roleSlugs[$activeRole->id],
                                            ]) }}"
                                                @click="sidebarOpen = false" @class([
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs transition',
                                                    'bg-slate-800 font-medium text-white' => request()->routeIs($childActive),
                                                    'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' => !request()->routeIs(
                                                        $childActive),
                                                ])>
                                                <span>{{ $childLabel }}</span>
                                            </a>
                                        @else
                                            <div class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-xs text-slate-400"
                                                title="This module has not been implemented yet">
                                                <span>{{ $childLabel }}</span>
                                                <span class="shrink-0 text-[10px] text-slate-500">Soon</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            @if (!empty($module['route']))
                                <a href="{{ route($module['route'], ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                                    @click="sidebarOpen = false" @class([
                                        'sidebar-link',
                                        'sidebar-link-active' => request()->routeIs(
                                            $module['active'] ?? $module['route']),
                                    ])
                                    :title="sidebarCollapsed ? '{{ $module['label'] }}' : null">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                </a>
                            @else
                                <div class="sidebar-link cursor-not-allowed opacity-70"
                                    title="{{ $module['label'] }} - Coming soon">
                                    <x-icon name="{{ $module['icon'] }}" class="h-[18px] w-[18px] shrink-0" />
                                    <span class="flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        {{ $module['label'] }}
                                    </span>
                                    <span class="text-[10px] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">
                                        Soon
                                    </span>
                                </div>
                            @endif
                        @endif
                    @endforeach
                </nav>

                {{-- ADMIN AND OTHER ROLES: EXISTING NAVIGATION --}}
            @else
                {{-- Workspace --}}
                <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">
                    Workspace
                </p>

                <nav class="space-y-1" aria-label="Workspace">

                    {{-- Dashboard --}}
                    @if (($activeRole ?? null) || auth()->user()->can('access-admin-dashboard'))
                        <a href="{{ $activeRole ?? null ? route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('dashboard') }}"
                            @click="sidebarOpen = false" @class([
                                'sidebar-link',
                                'sidebar-link-active' => request()->routeIs('dashboard', 'role.dashboard'),
                            ])
                            :title="sidebarCollapsed ? 'Dashboard' : null">
                            <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                        </a>
                    @endif

                    {{-- User Management --}}
                    @can('viewAny', \App\Models\User::class)
                        <a href="{{ route('role.users.index') }}" @click="sidebarOpen = false"
                            @class([
                                'sidebar-link',
                                'sidebar-link-active' => request()->routeIs('role.users.*'),
                            ]) :title="sidebarCollapsed ? 'User Management' : null">
                            <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">User Management</span>
                        </a>
                    @endcan

                    {{-- Roles and Access --}}
                    @if (\App\Support\AdminDashboardAccess::isSuperAdmin(auth()->user()))
                        <a href="{{ route('role.roles.index') }}" @click="sidebarOpen = false"
                            @class([
                                'sidebar-link',
                                'sidebar-link-active' => request()->routeIs('role.roles.*'),
                            ]) :title="sidebarCollapsed ? 'Roles and Access' : null">
                            <x-icon name="shield" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Roles and Access</span>
                        </a>
                    @endif

                    {{-- Permission Management --}}
                    @if (\App\Support\AdminDashboardAccess::isSuperAdmin(auth()->user()))
                        <a href="{{ route('role.permissions.index') }}" @click="sidebarOpen = false"
                            @class([
                                'sidebar-link',
                                'sidebar-link-active' => request()->routeIs('role.permissions.*'),
                            ]) :title="sidebarCollapsed ? 'Permission Management' : null">
                            <x-icon name="key-round" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Permission Management</span>
                        </a>
                    @endif

                </nav>

                {{-- Canexus Management --}}
                <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
                    Canexus Management
                </p>

                <nav class="space-y-1" aria-label="Canexus Management">

                    @can('manage factory directory')
                        <a href="{{ route('role.factories.index') }}" @click="sidebarOpen = false"
                            @class([
                                'sidebar-link',
                                'sidebar-link-active' => request()->routeIs('role.factories.*'),
                            ]) :title="sidebarCollapsed ? 'Factory Management' : null">

                            <x-icon name="factory" class="h-[18px] w-[18px] shrink-0" />

                            <span :class="{ 'lg:hidden': sidebarCollapsed }">
                                Factory Management
                            </span>
                        </a>
                    @endcan


                    {{-- Factory Staff Join Requests --}}

                    @can('manage factory directory')
                        <a href="{{ route('role.factory-join-requests.index') }}" @click="sidebarOpen = false"
                            @class([
                                'sidebar-link',
                            
                                'sidebar-link-active' => request()->routeIs('role.factory-join-requests.*'),
                            ]) :title="sidebarCollapsed ? 'Staff Join Requests' : null">

                            <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />

                            <span :class="{ 'lg:hidden': sidebarCollapsed }">

                                Staff Join Requests

                            </span>

                        </a>
                    @endcan


                    @can('manage knowledge sharing')
                        <a href="{{ route('role.knowledge-posts.index') }}" @click="sidebarOpen = false"
                            @class([
                                'sidebar-link',
                                'sidebar-link-active' => request()->routeIs(
                                    'role.knowledge-posts.*',
                                    'role.knowledge-tags.*'),
                            ]) :title="sidebarCollapsed ? 'Knowledge Sharing' : null">
                            <x-icon name="book" class="h-[18px] w-[18px] shrink-0" />
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Knowledge Sharing</span>
                        </a>
                    @endcan

                    @if (strtolower($activeRole?->name ?? '') === 'super-admin')
                        @can('view reports analytics')
                            <a href="{{ route('role.system-reports.index', ['roleSlug' => request()->route('roleSlug') ?? 'super-admin']) }}"
                                @click="sidebarOpen = false" @class([
                                    'sidebar-link',
                                    'sidebar-link-active' => request()->routeIs('role.system-reports.*'),
                                ])
                                :title="sidebarCollapsed ? 'Reports and Analytics' : null">
                                <x-icon name="chart-no-axes-combined" class="h-[18px] w-[18px] shrink-0" />
                                <span :class="{ 'lg:hidden': sidebarCollapsed }">Reports and Analytics</span>
                            </a>
                        @endcan
                    @endif

                    @if (strtolower($activeRole?->name ?? '') === 'super-admin')
                        @can('manage platform settings')
                            <a href="{{ route('role.platform-settings.index', ['roleSlug' => request()->route('roleSlug') ?? 'super-admin']) }}"
                                @click="sidebarOpen = false" @class([
                                    'sidebar-link',
                                    'sidebar-link-active' => request()->routeIs('role.platform-settings.*'),
                                ]) :title="sidebarCollapsed ? 'Platform Settings' : null">
                                <x-icon name="settings" class="h-[18px] w-[18px] shrink-0" />
                                <span :class="{ 'lg:hidden': sidebarCollapsed }">Platform Settings</span>
                            </a>
                        @endcan
                    @endif

                    @if (strtolower($activeRole?->name ?? '') === 'super-admin')
                        @can('view activity logs')
                            <a href="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug') ?? 'super-admin']) }}"
                                @click="sidebarOpen = false" @class([
                                    'sidebar-link',
                                    'sidebar-link-active' => request()->routeIs('role.activity-logs.*'),
                                ]) :title="sidebarCollapsed ? 'Activity Log' : null">
                                <x-icon name="history" class="h-[18px] w-[18px] shrink-0" />
                                <span :class="{ 'lg:hidden': sidebarCollapsed }">Activity Log</span>
                            </a>
                        @endcan
                    @endif

                </nav>

            @endif

        @endif

        {{-- Account --}}
        <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">
            Account
        </p>

        <nav class="space-y-1" aria-label="Account">
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                @click="sidebarOpen = false" @class([
                    'sidebar-link',
                    'sidebar-link-active' => request()->routeIs('profile.*', 'role.profile*'),
                ])
                :title="sidebarCollapsed ? 'My Profile' : null">
                <x-icon name="user-round" class="h-[18px] w-[18px] shrink-0" />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My Profile</span>
            </a>
        </nav>

    </div>

    {{-- Logged-in User --}}
    <div class="border-t border-slate-800 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">

            @if (auth()->user()->profileImage())
                <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt=""
                    class="h-8 w-8 shrink-0 rounded-full object-cover ring-2 ring-slate-800">
            @else
                <span
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-slate-200">
                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                </span>
            @endif

            <div class="min-w-0 flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                <p class="truncate text-sm font-medium text-slate-100">
                    {{ auth()->user()->name }}
                </p>

                <p class="truncate text-xs text-slate-500">
                    {{ auth()->user()->email }}
                </p>
            </div>

        </div>
    </div>
</aside>
