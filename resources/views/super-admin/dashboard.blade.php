@extends('layouts.app')

@section('title', 'System Administrator Dashboard')
@section('description', 'Monitor and manage the CANEXUS platform.')

@section('content')

    <section class="space-y-6" aria-labelledby="system-dashboard-heading">

        {{-- Dashboard Header --}}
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
                <a href="{{ route('role.users.index') }}" class="btn-primary">
                    <x-icon name="users" class="h-4 w-4" />
                    Manage users
                </a>
            @endcan
        </div>

        {{-- Overview Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

            @foreach ([['Total registered users', $totalUsers, 'users-round', 'indigo'], ['Verified accounts', $verifiedUsers, 'check-circle', 'emerald'], ['Roles', $rolesCount, 'shield', 'amber'], ['Permissions', $permissionsCount, 'key-round', 'violet']] as [$label, $value, $icon, $tone])
                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                {{ $label }}
                            </p>

                            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">
                                {{ number_format($value) }}
                            </p>
                        </div>

                        <span @class([
                            'flex h-10 w-10 items-center justify-center rounded-xl',
                            'bg-indigo-50 text-indigo-600' => $tone === 'indigo',
                            'bg-emerald-50 text-emerald-600' => $tone === 'emerald',
                            'bg-amber-50 text-amber-700' => $tone === 'amber',
                            'bg-violet-50 text-violet-600' => $tone === 'violet',
                        ])>
                            <x-icon :name="$icon" class="h-5 w-5" />
                        </span>
                    </div>

                    <p class="mt-2 text-xs text-slate-400">
                        Current platform totals
                    </p>
                </article>
            @endforeach

        </div>

        {{-- Dashboard Content --}}
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.8fr)]">

            {{-- Recent Registrations --}}
            <section class="surface-card min-w-0" aria-labelledby="recent-registrations-heading">

                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 id="recent-registrations-heading" class="text-sm font-semibold text-slate-900">
                            Recent user registrations
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Latest accounts created across the platform
                        </p>
                    </div>

                    @can('manage users')
                        <a href="{{ route('role.users.index') }}"
                            class="text-sm font-medium text-amber-700 hover:text-amber-800">
                            View all
                            <x-icon name="arrow-right" class="inline h-4 w-4" />
                        </a>
                    @endcan
                </div>

                @if ($recentUsers->isNotEmpty())

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[32rem] text-left">

                            <thead>
                                <tr class="table-heading border-b border-slate-100">
                                    <th class="px-5 py-3 font-medium sm:px-6">User</th>
                                    <th class="px-5 py-3 font-medium">Email</th>
                                    <th class="px-5 py-3 text-right font-medium sm:px-6">
                                        Joined
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentUsers as $registeredUser)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3.5 text-sm font-medium text-slate-800 sm:px-6">
                                            {{ $registeredUser->name }}
                                        </td>

                                        <td class="px-5 py-3.5 text-sm text-slate-500">
                                            {{ $registeredUser->email }}
                                        </td>

                                        <td class="px-5 py-3.5 text-right text-sm text-slate-500 sm:px-6">
                                            {{ $registeredUser->created_at?->diffForHumans() }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>

                        </table>
                    </div>
                @else
                    <p class="px-6 py-12 text-center text-sm text-slate-500">
                        No registered users yet.
                    </p>

                @endif

            </section>

            {{-- Administration Menu --}}
            <section class="surface-card" aria-labelledby="admin-tools-heading">

                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 id="admin-tools-heading" class="text-sm font-semibold text-slate-900">
                        Administration
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        Manage and monitor the CANEXUS platform
                    </p>
                </div>

                <nav class="divide-y divide-slate-100" aria-label="Administration tools">

                    {{-- User Management --}}
                    @can('manage users')
                        <a href="{{ route('role.users.index') }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="users" class="h-4 w-4 text-slate-400" />
                                User Management
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endcan

                    {{-- Roles and Access --}}
                    @if (\App\Support\AdminDashboardAccess::isSuperAdmin(auth()->user()))
                        <a href="{{ route('role.roles.index') }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="shield-check" class="h-4 w-4 text-slate-400" />
                                Roles and Access
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endif

                    {{-- Permission Management --}}
                    @if (\App\Support\AdminDashboardAccess::isSuperAdmin(auth()->user()))
                        <a href="{{ route('role.permissions.index') }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="key-round" class="h-4 w-4 text-slate-400" />
                                Permission Management
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endif

                    {{-- Factory Management --}}
                    @can('manage factory directory')
                        <a href="{{ route('role.factories.index') }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="factory" class="h-4 w-4 text-slate-400" />
                                Factory Management
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endcan

                    {{-- Knowledge Sharing --}}
                    @can('manage knowledge sharing')
                        <a href="{{ route('role.knowledge-posts.index') }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="book-open" class="h-4 w-4 text-slate-400" />
                                Knowledge Sharing
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endcan

                    {{-- Reports and Analytics --}}
                    @can('view reports analytics')
                        <a href="{{ route('role.system-reports.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="chart-no-axes-combined" class="h-4 w-4 text-slate-400" />
                                Reports and Analytics
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endcan

                    {{-- Platform Settings --}}
                    @can('manage platform settings')
                        <a href="{{ route('role.platform-settings.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="settings" class="h-4 w-4 text-slate-400" />
                                Platform Settings
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endcan

                    {{-- Activity Log --}}
                    @can('view activity logs')
                        <a href="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="history" class="h-4 w-4 text-slate-400" />
                                Activity Log
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endcan

                    {{-- Notifications --}}
                    @can('manage notifications')
                        <a href="{{ route('role.system-notifications.index') }}"
                            class="flex items-center justify-between px-5 py-4 text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-800">

                            <span class="flex items-center gap-3">
                                <x-icon name="bell" class="h-4 w-4 text-slate-400" />
                                Notifications
                            </span>

                            <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                        </a>
                    @endcan

                </nav>
            </section>

        </div>
    </section>

@endsection
