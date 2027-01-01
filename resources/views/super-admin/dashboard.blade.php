@extends('layouts.app')

@section('title', 'System Administrator Dashboard')
@section('description', 'Monitor and manage the CANEXUS platform.')

@section('content')
    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes drawLine {
            to {
                stroke-dashoffset: 0;
            }
        }

        .dashboard-fade-in {
            animation: fadeInUp .4s ease-out both;
        }

        .dashboard-fade-in-up {
            animation: fadeInUp .45s ease-out both;
        }

        .dashboard-chart-line {
            stroke-dasharray: 800;
            stroke-dashoffset: 800;
            animation: drawLine 1.5s ease-out forwards;
        }

        @media (prefers-reduced-motion: reduce) {
            .dashboard-fade-in,
            .dashboard-fade-in-up,
            .dashboard-chart-line {
                animation: none;
            }
        }

        @media (min-width: 1024px) {
            .super-admin-row-two {
                flex-direction: row;
            }

            .super-admin-row-two__reports {
                flex: 2 1 0;
                min-width: 0;
            }

            .super-admin-row-two__requests {
                flex: 1 1 0;
                min-width: 0;
            }
        }

        @media (min-width: 1280px) {
            .super-admin-row-three {
                grid-template-columns: 5fr 3fr 2fr 2fr;
            }
        }
    </style>

    @php
        $activeFactoryProgress = $totalFactories > 0
            ? (int) round(($activeFactories / $totalFactories) * 100)
            : 0;
        $rolesPermissionsSummary = number_format($rolesCount) . ' Roles • ' .
            number_format($permissionsCount) . ' Permissions';

        $growthLabels = $chartLabels;
        $registeredUsersMaximum = max(1, ...$registeredUsersData);
        $factoryActivityMaximum = max(1, ...$factoryActivityData);
        $linePoints = collect($factoryActivityData)
            ->map(fn ($value, $index) => (54 + $index * 54) . ',' .
                (190 - (($value / $factoryActivityMaximum) * 150)))
            ->implode(' ');
        $areaPoints = '54,190 ' . $linePoints . ' 648,190';

        // TODO: connect to backend health/uptime/API monitoring query.
        $systemHealth = [
            'uptime' => '99.8%',
            'status' => 'Healthy',
        ];
    @endphp

    <section class="dashboard-fade-in space-y-4" aria-labelledby="system-dashboard-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">
                    System administration
                </p>
                <h2 id="system-dashboard-heading" class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                    System Administrator Dashboard
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Monitor and manage the CANEXUS platform.
                </p>
            </div>

            @can('manage users')
                <a href="{{ route('role.users.index') }}"
                    class="btn-primary transition-all duration-200 ease-in-out hover:scale-[1.01] hover:bg-[#926C24] hover:shadow-md active:scale-[0.99]">
                    <x-icon name="users" class="h-4 w-4" />
                    Manage Users
                </a>
            @endcan
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <article class="dashboard-fade-in-up surface-card group rounded-none border border-[#E5DEC9] p-4 transition-all duration-300 ease-out hover:-translate-y-[2px] hover:border-[#A47C2D]/50 hover:shadow-sm"
                style="animation-delay: 0ms;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#786747]">Total Registered Users</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ number_format($totalUsers) }}</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-none bg-indigo-50 text-indigo-600 transition-transform duration-300 group-hover:scale-105">
                        <x-icon name="users-round" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Current platform totals</p>
                <p class="mt-2 text-xs font-semibold text-emerald-700">+4.2% this week</p>
            </article>

            <article class="dashboard-fade-in-up surface-card group rounded-none border border-[#E5DEC9] p-4 transition-all duration-300 ease-out hover:-translate-y-[2px] hover:border-[#A47C2D]/50 hover:shadow-sm"
                style="animation-delay: 25ms;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#786747]">Active Factories</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ number_format($activeFactories) }}</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-none bg-amber-50 text-amber-700 transition-transform duration-300 group-hover:scale-105">
                        <x-icon name="factory" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Across all regional sites</p>
                <div class="mt-3 h-1.5 bg-[#EFDEBB]">
                    <div class="h-1.5 bg-[#A47C2D]" style="width: {{ $activeFactoryProgress }}%"></div>
                </div>
                <p class="mt-1 text-[10px] text-[#786747]">{{ $activeFactoryProgress }}% of {{ number_format($totalFactories) }} factories active</p>
            </article>

            <article class="dashboard-fade-in-up surface-card group rounded-none border border-[#E5DEC9] p-4 transition-all duration-300 ease-out hover:-translate-y-[2px] hover:border-[#A47C2D]/50 hover:shadow-sm"
                style="animation-delay: 50ms;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#786747]">Pending Staff Requests</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ number_format($pendingStaffRequests) }}</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-none bg-rose-50 text-rose-600 transition-transform duration-300 group-hover:scale-105">
                        <x-icon name="lock-keyhole" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Requires review</p>
                <span class="mt-2 inline-flex bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                    {{ number_format($pendingStaffRequests) }} urgent
                </span>
            </article>

            <article class="dashboard-fade-in-up surface-card group rounded-none border border-[#E5DEC9] p-4 transition-all duration-300 ease-out hover:-translate-y-[2px] hover:border-[#A47C2D]/50 hover:shadow-sm"
                style="animation-delay: 75ms;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#786747]">Roles & Permissions</p>
                        <p class="mt-3 text-lg font-semibold tracking-tight text-slate-900">{{ $rolesPermissionsSummary }}</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-none bg-violet-50 text-violet-600 transition-transform duration-300 group-hover:scale-105">
                        <x-icon name="shield-check" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Access control matrix</p>
            </article>

            <article class="dashboard-fade-in-up surface-card group rounded-none border border-[#E5DEC9] p-4 transition-all duration-300 ease-out hover:-translate-y-[2px] hover:border-[#A47C2D]/50 hover:shadow-sm"
                style="animation-delay: 100ms;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#786747]">System Health</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ $systemHealth['uptime'] }}</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-none bg-emerald-50 text-emerald-700 transition-transform duration-300 group-hover:scale-105">
                        <x-icon name="activity" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Platform uptime & APIs</p>
                <span class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                    <span class="h-2 w-2 bg-emerald-500"></span>
                    {{ $systemHealth['status'] }}
                </span>
            </article>
        </div>

        <div class="dashboard-fade-in-up super-admin-row-two flex w-full min-w-0 flex-col gap-4"
            style="animation-delay: 150ms;">
            <section class="super-admin-row-two__reports surface-card w-full min-w-0 rounded-none border border-[#E5DEC9]" aria-labelledby="platform-analytics-heading">
                <div class="flex items-center justify-between gap-4 border-b border-[#E5DEC9] px-5 py-4">
                    <div class="min-w-0">
                        <h3 id="platform-analytics-heading" class="text-sm font-semibold text-slate-900">
                            Reports & Analytics
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">User growth & platform activity</p>
                    </div>
                    @can('view reports analytics')
                        <a href="{{ route('role.system-reports.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="shrink-0 whitespace-nowrap border-b border-transparent text-sm font-medium text-amber-700 transition-all duration-200 hover:border-[#8B651B] hover:text-[#8B651B]">
                            View detailed report →
                        </a>
                    @endcan
                </div>
                <div class="relative h-64 w-full min-w-0 overflow-hidden">
                    <svg viewBox="0 0 720 230" role="img"
                        aria-label="Registered users and factory activity over the last 12 months"
                        class="h-full w-full">
                        <g fill="none" stroke="#EFDEBB" stroke-width="1">
                            <line x1="44" y1="40" x2="696" y2="40" />
                            <line x1="44" y1="80" x2="696" y2="80" />
                            <line x1="44" y1="120" x2="696" y2="120" />
                            <line x1="44" y1="160" x2="696" y2="160" />
                            <line x1="44" y1="190" x2="696" y2="190" />
                        </g>
                        <polygon points="{{ $areaPoints }}" fill="#EFDEBB" opacity=".28" />
                        @foreach ($registeredUsersData as $index => $value)
                            @php
                                $barX = 46 + $index * 54;
                                $barHeight = ($value / $registeredUsersMaximum) * 150;
                                $barY = 190 - $barHeight;
                            @endphp
                            <rect x="{{ $barX }}" y="{{ $barY }}" width="16" height="{{ $barHeight }}"
                                fill="#344054" />
                        @endforeach
                        <polyline points="{{ $linePoints }}" fill="none" stroke="#A47C2D"
                            class="dashboard-chart-line"
                            stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        @foreach ($factoryActivityData as $index => $value)
                            @php
                                $pointX = 54 + $index * 54;
                                $pointY = 190 - (($value / $factoryActivityMaximum) * 150);
                            @endphp
                            <circle cx="{{ $pointX }}" cy="{{ $pointY }}" r="3.5"
                                fill="#EFDEBB" stroke="#A47C2D" stroke-width="2" />
                        @endforeach
                        @foreach ($growthLabels as $index => $month)
                            <text x="{{ 54 + $index * 54 }}" y="215" fill="#786747"
                                font-size="11" text-anchor="middle">{{ $month }}</text>
                        @endforeach
                        <rect x="225" y="8" width="8" height="8" fill="#344054" />
                        <text x="239" y="16" fill="#786747" font-size="11">Registered Users</text>
                        <line x1="342" y1="12" x2="356" y2="12" stroke="#A47C2D" stroke-width="3" />
                        <circle cx="349" cy="12" r="3" fill="#EFDEBB" stroke="#A47C2D" stroke-width="1.5" />
                        <text x="363" y="16" fill="#786747" font-size="11">Factory Activity</text>
                    </svg>
                </div>
            </section>

            <section class="super-admin-row-two__requests surface-card w-full min-w-0 rounded-none border border-[#E5DEC9]" aria-labelledby="pending-requests-heading">
                <div class="flex items-center justify-between gap-4 border-b border-[#E5DEC9] px-5 py-4">
                    <div class="min-w-0">
                        <h3 id="pending-requests-heading" class="text-sm font-semibold text-slate-900">
                            Pending Staff Join Requests
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">Latest requests requiring review</p>
                    </div>
                    <a href="#" onclick="event.preventDefault(); alert('TODO: connect to Super Admin pending requests report.');"
                        class="shrink-0 whitespace-nowrap border-b border-transparent text-sm font-medium text-amber-700 transition-all duration-200 hover:border-[#8B651B] hover:text-[#8B651B]">
                        View all ({{ number_format($pendingStaffRequests) }}) →
                    </a>
                </div>

                <div class="divide-y divide-[#E5DEC9]">
                    @forelse ($pendingStaffRequestList as $joinRequest)
                        @php
                            $requestUserName = $joinRequest->user?->name ?: 'Unknown user';
                            $requestedRoleName = \Illuminate\Support\Str::headline($joinRequest->requestedRole?->name ?? 'Staff');
                        @endphp
                        <article class="p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ $requestUserName }}</p>
                                    <p class="mt-1 text-xs text-[#786747]">
                                        {{ $requestedRoleName }} / {{ $joinRequest->factory?->name ?? 'Unknown factory' }}
                                    </p>
                                    <p class="mt-1 text-[10px] text-slate-400">{{ $joinRequest->created_at?->diffForHumans() }}</p>
                                </div>
                                <span class="bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Pending</span>
                            </div>
                            <div class="mt-3 flex gap-2">
                                <button type="button"
                                    onclick="alert('TODO: connect Approve to Super Admin review workflow.')"
                                    class="inline-flex items-center gap-1 bg-[#16A34A] px-3 py-1.5 text-xs font-semibold text-white transition-all duration-200 hover:bg-[#15803d] hover:text-white">
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                    Approve
                                </button>
                                <button type="button"
                                    onclick="alert('TODO: connect Reject to Super Admin review workflow.')"
                                    class="inline-flex items-center gap-1 border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition-all duration-200 hover:border-red-200 hover:bg-red-50 hover:text-red-600">
                                    <x-icon name="x" class="h-3.5 w-3.5" />
                                    Reject
                                </button>
                            </div>
                        </article>
                    @empty
                        <p class="px-5 py-10 text-center text-sm text-slate-500">No pending staff requests.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="dashboard-fade-in-up super-admin-row-three grid w-full min-w-0 grid-cols-1 gap-4 md:grid-cols-2"
            style="animation-delay: 250ms;">
            <section class="surface-card w-full min-w-0 rounded-none border border-[#E5DEC9]" aria-labelledby="recent-registrations-heading">
                <div class="flex items-center justify-between border-b border-[#E5DEC9] px-5 py-4">
                    <div>
                        <h3 id="recent-registrations-heading" class="text-sm font-semibold text-slate-900">Recent User Registrations</h3>
                        <p class="mt-1 text-xs text-slate-500">Latest platform accounts</p>
                    </div>
                    @can('manage users')
                        <a href="{{ route('role.users.index') }}" class="border-b border-transparent text-sm font-medium text-amber-700 transition-all duration-200 hover:border-[#8B651B] hover:text-[#8B651B]">
                            View all →
                        </a>
                    @endcan
                </div>
                <div class="w-full min-w-0">
                    <table class="w-full table-fixed text-left">
                        <colgroup>
                            <col class="w-[24%]">
                            <col class="w-[38%]">
                            <col class="w-[23%]">
                            <col class="w-[15%]">
                        </colgroup>
                        <thead>
                            <tr class="table-heading border-b border-[#E5DEC9]">
                                <th class="px-2.5 py-2 text-xs font-medium">User</th>
                                <th class="px-2.5 py-2 text-xs font-medium">Email</th>
                                <th class="px-2.5 py-2 text-xs font-medium">Role</th>
                                <th class="px-2.5 py-2 text-xs font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5DEC9]">
                            @forelse ($recentUsers as $registeredUser)
                                @php
                                    $userStatus = ! $registeredUser->is_active
                                        ? ['Urgent', 'bg-rose-100 text-rose-700']
                                        : (! $registeredUser->email_verified_at
                                            ? ['Pending', 'bg-amber-100 text-amber-800']
                                            : ['Active', 'bg-emerald-100 text-emerald-700']);
                                @endphp
                                <tr class="transition-colors duration-150 hover:bg-[#FAF6EE]">
                                    <td class="max-w-[90px] truncate px-2.5 py-2 text-sm font-medium text-slate-800">{{ $registeredUser->name ?: $registeredUser->email }}</td>
                                    <td class="px-2.5 py-2 text-xs text-slate-500">
                                        <div class="max-w-[140px] truncate" title="{{ $registeredUser->email }}">
                                            {{ $registeredUser->email }}
                                        </div>
                                    </td>
                                    <td class="max-w-[90px] truncate px-2.5 py-2 text-xs text-[#786747]">{{ \Illuminate\Support\Str::headline($registeredUser->role?->name ?? 'No role') }}</td>
                                    <td class="px-2.5 py-2">
                                        <span class="{{ $userStatus[1] }} px-2 py-0.5 text-[10px] font-semibold">{{ $userStatus[0] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">No registered users yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="surface-card w-full min-w-0 rounded-none border border-[#E5DEC9]" aria-labelledby="factory-status-heading">
                <div class="border-b border-[#E5DEC9] px-5 py-4">
                    <h3 id="factory-status-heading" class="text-sm font-semibold text-slate-900">Factory Status Overview</h3>
                    <p class="mt-1 text-xs text-slate-500">Latest factory records</p>
                </div>
                <div class="divide-y divide-[#E5DEC9]">
                    @forelse ($factoryStatusOverview as $factory)
                        <article class="border border-transparent px-5 py-3 transition-all duration-150 hover:border-[#EFDEBB] hover:bg-[#FAF6EE] hover:scale-[1.01]">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $factory->name }}</p>
                                <span class="{{ $factory->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }} px-2 py-0.5 text-[10px] font-semibold">
                                    {{ $factory->is_active ? 'Active' : 'Maintenance' }}
                                </span>
                            </div>
                            <div class="mt-2 h-1 bg-[#EFDEBB]">
                                <div class="{{ $factory->is_active ? 'bg-[#A47C2D]' : 'bg-amber-500' }} h-1"
                                    style="width: {{ $factory->is_active ? '100' : '35' }}%"></div>
                            </div>
                        </article>
                    @empty
                        <p class="px-5 py-10 text-center text-sm text-slate-500">No factories found.</p>
                    @endforelse
                </div>
            </section>

            <section class="surface-card w-full min-w-0 rounded-none border border-[#E5DEC9]" aria-labelledby="recent-activity-heading">
                <div class="border-b border-[#E5DEC9] px-5 py-4">
                    <h3 id="recent-activity-heading" class="text-sm font-semibold text-slate-900">Recent Activity Log</h3>
                    <p class="mt-1 text-xs text-slate-500">Latest system events</p>
                </div>
                <div class="space-y-4 p-5">
                    @forelse ($recentActivityLogs as $activity)
                        <article class="flex items-start gap-2.5">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#A47C2D]"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-medium leading-5 text-slate-700">{{ $activity->description ?: $activity->action }}</p>
                                <p class="mt-1 text-[10px] text-slate-400">{{ $activity->created_at?->diffForHumans() }}</p>
                            </div>
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">No activity recorded.</p>
                    @endforelse
                </div>
            </section>

            <section class="surface-card w-full min-w-0 rounded-none border border-[#E5DEC9]" aria-labelledby="quick-admin-heading">
                <div class="border-b border-[#E5DEC9] px-5 py-4">
                    <h3 id="quick-admin-heading" class="text-sm font-semibold text-slate-900">Quick Administration</h3>
                    <p class="mt-1 text-xs text-slate-500">Frequent actions</p>
                </div>
                @php
                    $quickLinks = [
                        ['User Management', 'users', route('role.users.index')],
                        ['Roles & Access', 'shield-check', route('role.roles.index')],
                        ['Permission Matrix', 'key-round', route('role.permissions.index')],
                        ['Factory Setup', 'factory', route('role.factories.create')],
                        ['Activity Logs', 'history', route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')])],
                        ['System Settings', 'settings', route('role.platform-settings.index', ['roleSlug' => request()->route('roleSlug')])],
                    ];
                @endphp
                <div class="space-y-1.5 p-2.5">
                    @foreach ($quickLinks as [$label, $icon, $url])
                        <a href="{{ $url }}"
                            class="group flex w-full cursor-pointer items-center justify-between rounded-none border-b border-dashed border-[#EFDEBB]/40 p-2.5 text-[#344054] transition-all duration-200 ease-in-out hover:bg-[#FDFBF7]">
                            <span class="flex min-w-0 items-center gap-2.5">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center border border-[#EFDEBB] bg-[#F7F3EB] text-[#A47C2D] transition-all duration-200 group-hover:scale-105 group-hover:bg-[#F3EAD5]">
                                @switch($icon)
                                    @case('shield-check')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" />
                                            <path d="m9 12 2 2 4-4" />
                                        </svg>
                                    @break
                                    @case('history')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                                            <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                            <path d="M3 3v5h5" />
                                            <path d="M12 7v5l3 2" />
                                        </svg>
                                    @break
                                    @case('settings')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                                            <circle cx="12" cy="12" r="3" />
                                            <path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1.1V21h-4v-.09A1.7 1.7 0 0 0 8.6 19.4a1.7 1.7 0 0 0-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-.6-1 1.7 1.7 0 0 0-1.1-.4H3v-4h.09A1.7 1.7 0 0 0 4.6 8.6a1.7 1.7 0 0 0-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-.6 1.7 1.7 0 0 0 .4-1.1V3h4v.09A1.7 1.7 0 0 0 15.4 4.6a1.7 1.7 0 0 0 1.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.4 9a1.7 1.7 0 0 0 .6 1 1.7 1.7 0 0 0 1.1.4H21v4h-.09A1.7 1.7 0 0 0 19.4 15Z" />
                                        </svg>
                                    @break
                                    @default
                                        <x-icon :name="$icon" class="h-4 w-4" />
                                @endswitch
                                </span>
                                <span class="truncate text-xs font-medium text-[#344054] transition-colors duration-200 group-hover:text-[#A47C2D]">{{ $label }}</span>
                            </span>
                            <span class="ml-2 shrink-0 text-sm font-semibold text-[#A47C2D] transition-transform duration-200 ease-out group-hover:translate-x-1" aria-hidden="true">&gt;</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </section>

@endsection
