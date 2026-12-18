@extends('layouts.app')

@section('title', 'Reports & Analytics')
@section('description', 'Platform-wide activity and operational metrics.')

@section('content')
    @php
        $requestStatuses = $report['requests_by_status'];
        $monthlyActivity = $report['monthly_activity'];
        $requestMaximum = max(1, ...array_values($requestStatuses));
        $userRoles = $report['users_by_role'];
        $totalRoleUsers = array_sum(array_column($userRoles, 'count'));
        $maximumRoleUsers = max(1, ...array_column($userRoles, 'count'));
    @endphp

    <section class="space-y-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Reports &amp; Analytics</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Platform-wide account, procurement, and delivery activity.
                </p>
            </div>
            <form method="GET"
                action="{{ route('role.system-reports.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="flex flex-wrap items-end gap-3">
                <label class="text-xs font-medium text-slate-600">
                    From
                    <input type="date" name="from_date" value="{{ $filters['from_date'] }}" class="form-input mt-1 block">
                </label>
                <label class="text-xs font-medium text-slate-600">
                    To
                    <input type="date" name="to_date" value="{{ $filters['to_date'] }}" class="form-input mt-1 block">
                </label>
                <button type="submit" class="btn-primary">Apply</button>
                @if ($filters['from_date'] || $filters['to_date'])
                    <a href="{{ route('role.system-reports.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="btn-secondary">Clear</a>
                @endif
            </form>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                [
                    'label' => 'Registered users',
                    'value' => $report['users'],
                    'detail' => number_format($report['verified_users']).' email verified',
                ],
                [
                    'label' => 'Active users',
                    'value' => $report['active_users'],
                    'detail' => 'In the selected period',
                ],
                [
                    'label' => 'Factories',
                    'value' => $report['factories'],
                    'detail' => number_format($report['active_factories']).' active',
                ],
                [
                    'label' => 'Supply requests',
                    'value' => $report['supply_requests'],
                    'detail' => number_format($report['accepted_requests']).' accepted',
                ],
                [
                    'label' => 'Accepted quantity',
                    'value' => number_format($report['accepted_tons'], 2).' t',
                    'detail' => 'Across accepted requests',
                ],
                [
                    'label' => 'Deliveries',
                    'value' => $report['deliveries'],
                    'detail' => number_format($report['delivered_tons'], 2).' t delivered',
                ],
            ] as $card)
                <article class="surface-card p-5">
                    <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $card['value'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $card['detail'] }}</p>
                </article>
            @endforeach
        </div>

        <section class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="font-semibold text-slate-900">Supply requests by status</h2>
                <p class="mt-1 text-sm text-slate-500">Requests created within the selected period.</p>
            </div>
            <div class="space-y-4 p-5 sm:px-6">
                @forelse ($requestStatuses as $status => $count)
                    <div>
                        <div class="mb-1.5 flex justify-between text-sm">
                            <span class="capitalize text-slate-600">{{ str_replace('_', ' ', $status) }}</span>
                            <span class="font-medium text-slate-800">{{ number_format($count) }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-amber-500"
                                style="width: {{ min(100, ($count / $requestMaximum) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No supply requests in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="font-semibold text-slate-900">Recent platform activity</h2>
                <p class="mt-1 text-sm text-slate-500">Monthly totals for the latest six months.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium sm:px-6">Month</th>
                            <th class="px-5 py-3.5 text-right font-medium">New users</th>
                            <th class="px-5 py-3.5 text-right font-medium">Supply requests</th>
                            <th class="px-5 py-3.5 text-right font-medium sm:px-6">Deliveries</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($monthlyActivity as $month)
                            <tr>
                                <td class="px-5 py-3.5 text-sm font-medium text-slate-700 sm:px-6">
                                    {{ $month['label'] }}
                                </td>
                                <td class="px-5 py-3.5 text-right text-sm text-slate-600">
                                    {{ number_format($month['users']) }}
                                </td>
                                <td class="px-5 py-3.5 text-right text-sm text-slate-600">
                                    {{ number_format($month['requests']) }}
                                </td>
                                <td class="px-5 py-3.5 text-right text-sm text-slate-600 sm:px-6">
                                    {{ number_format($month['deliveries']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="surface-card overflow-hidden">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-5 sm:px-6">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Users by role</h2>
                    <p class="mt-1 text-base text-slate-500">Registered users grouped by assigned web role.</p>
                </div>
                <span
                    class="shrink-0 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-base font-medium text-slate-700">
                    Total: {{ number_format($totalRoleUsers) }}
                </span>
            </div>
            <div
                class="grid grid-cols-[minmax(0,1fr)_3rem] items-center gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3.5 text-sm font-semibold uppercase tracking-wide text-slate-500 sm:px-6 md:grid-cols-[minmax(0,0.9fr)_minmax(10rem,1fr)_3rem]">
                <span>Role &amp; distribution</span>
                <span class="col-start-2 text-right md:col-start-3">Users</span>
            </div>
            @forelse ($userRoles as $role)
                <div
                    class="grid grid-cols-[minmax(0,1fr)_3rem] items-center gap-x-4 gap-y-2 border-b border-slate-200 px-5 py-3.5 last:border-b-0 sm:px-6 md:grid-cols-[minmax(0,0.9fr)_minmax(10rem,1fr)_3rem]">
                    <div class="flex min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1">
                        <span class="text-base font-semibold text-slate-800">
                            {{ ucwords(str_replace(['-', '_'], ' ', $role['name'])) }}
                        </span>
                        <span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-sm text-slate-600">
                            [{{ $role['name'] }}]
                        </span>
                    </div>
                    <div
                        class="col-span-2 h-2.5 overflow-hidden rounded-full bg-slate-100 md:col-span-1 md:col-start-2 md:row-start-1">
                        <div class="h-full rounded-full bg-indigo-500"
                            style="width: {{ min(100, ($role['count'] / $maximumRoleUsers) * 100) }}%"></div>
                    </div>
                    <span class="col-start-2 row-start-1 text-right text-base font-medium text-slate-800 md:col-start-3">
                        {{ number_format($role['count']) }}
                    </span>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-slate-500 sm:px-6">No user roles found.</p>
            @endforelse
        </section>

        <section class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="font-semibold text-slate-900">Factories by supply requests</h2>
                <p class="mt-1 text-sm text-slate-500">Top five factories for the selected period.</p>
            </div>
            <div class="p-5 sm:px-6">
                @if ($report['top_factories'])
                    <dl class="divide-y divide-slate-100">
                        @foreach ($report['top_factories'] as $factory)
                            <div class="flex items-center justify-between gap-4 py-3">
                                <div>
                                    <dt class="text-sm font-medium text-slate-800">{{ $factory['name'] }}</dt>
                                    <dd class="mt-0.5 text-xs text-slate-500">
                                        {{ $factory['is_active'] ? 'Active' : 'Inactive' }}
                                    </dd>
                                </div>
                                <span class="text-sm font-semibold text-slate-700">
                                    {{ number_format($factory['requests']) }} requests
                                </span>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="text-sm text-slate-500">No factories found.</p>
                @endif
            </div>
        </section>
    </section>
@endsection
