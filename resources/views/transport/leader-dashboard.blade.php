@extends('layouts.app')

@section('title', 'Transport Leader Dashboard')
@section('description', 'Vehicle assignments, drivers and transport operations.')

@section('content')
    <section aria-labelledby="transport-dashboard-heading">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
                <h2 id="transport-dashboard-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Welcome, {{ auth()->user()->name ?: 'Transport Leader' }}
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Coordinate vehicles, driver assignments and transport trips.
                </p>
            </div>

            @if ($membership)
                @if ($membership->status === \App\Models\FactoryMembership::STATUS_APPROVED)
                    <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Access Approved
                    </span>
                @elseif ($membership->status === \App\Models\FactoryMembership::STATUS_PENDING)
                    <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-700">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        Approval Pending
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700">
                        <span class="h-2 w-2 rounded-full bg-red-500"></span>
                        Access Rejected
                    </span>
                @endif
            @endif
        </div>

        @if (!$factory)
            <div class="surface-card px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                    <x-icon name="truck" class="h-6 w-6" />
                </span>
                <h3 class="mt-4 text-base font-semibold text-slate-900">No factory assigned</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                    Your factory membership will provide access to transport operations after approval.
                </p>
            </div>
        @else
            <div class="surface-card mb-6 p-5 sm:p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <x-icon name="truck" class="h-6 w-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Assigned Factory</p>
                        <h3 class="mt-1 text-lg font-semibold text-slate-900">{{ $factory->name }}</h3>
                        <p class="mt-1 text-sm text-slate-500">Factory ID: #{{ $factory->id }}</p>
                    </div>
                </div>
            </div>

            @if ($membership->status === \App\Models\FactoryMembership::STATUS_APPROVED)
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([
                        ['Assigned Supply Requests', (string) $assignedSupplyRequestCount, 'clipboard-list', 'Accepted requests assigned to your transport teams'],
                        ['Trip Assignments', '0', 'route', 'Active trips assigned to vehicles and drivers'],
                        ['Vehicles', '0', 'truck', 'Vehicles in the transport fleet'],
                        ['Drivers', '0', 'users', 'Available factory drivers'],
                    ] as [$label, $value, $icon, $description])
                        <article class="surface-card p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                                    <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">{{ $value }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $description }}</p>
                                </div>
                                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                    <x-icon name="{{ $icon }}" class="h-5 w-5" />
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>

                <section class="surface-card mt-6" aria-labelledby="assigned-supply-requests-heading">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h3 id="assigned-supply-requests-heading" class="text-sm font-semibold text-slate-900">
                            Assigned Supply Requests
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Accepted farmer requests assigned to your transport teams
                        </p>
                    </div>

                    @if ($assignedSupplyRequests->isEmpty())
                        <div class="px-5 py-10 text-center sm:px-6">
                            <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                <x-icon name="clipboard-list" class="h-5 w-5" />
                            </span>
                            <p class="mt-3 text-sm font-medium text-slate-700">No assigned supply requests</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Accepted requests assigned to your transport team will appear here.
                            </p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[920px] divide-y divide-slate-100">
                                <thead class="bg-slate-50/80">
                                    <tr class="text-left text-xs font-medium text-slate-500">
                                        <th class="px-5 py-3 sm:px-6">Request</th>
                                        <th class="px-5 py-3">Farmer</th>
                                        <th class="px-5 py-3">Location</th>
                                        <th class="px-5 py-3 text-right">Accepted</th>
                                        <th class="px-5 py-3 text-right">Collected</th>
                                        <th class="px-5 py-3 text-right">Remain to receive</th>
                                        <th class="px-5 py-3">Collection window</th>
                                        <th class="px-5 py-3">Transport team</th>
                                        <th class="px-5 py-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($assignedSupplyRequests as $supplyRequest)
                                        <tr class="text-sm">
                                            <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-900 sm:px-6">
                                                {{ $supplyRequest->request_number }}
                                            </td>
                                            <td class="px-5 py-4 text-slate-700">
                                                {{ $supplyRequest->farmer?->name ?? 'Farmer unavailable' }}
                                            </td>
                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $supplyRequest->township?->name ?? $supplyRequest->farm_location ?? 'Not specified' }}
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-slate-900">
                                                {{ number_format((float) $supplyRequest->accepted_quantity, 2) }} tons
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-emerald-700">
                                                {{ number_format((float) $supplyRequest->collected_tonnage, 2) }} tons
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-amber-700">
                                                {{ number_format((float) $supplyRequest->remaining_tonnage, 2) }} tons
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                                @if ($supplyRequest->transport_start_date && $supplyRequest->transport_end_date)
                                                    {{ $supplyRequest->transport_start_date->format('d M Y') }}
                                                    – {{ $supplyRequest->transport_end_date->format('d M Y') }}
                                                @else
                                                    Not scheduled
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                                {{ $supplyRequest->transportTeam?->name ?? 'Not assigned' }}
                                            </td>
                                            <td class="px-5 py-4">
                                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                    {{ $supplyRequest->statusItem?->label ?? 'Accepted' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <section class="surface-card mt-6" aria-labelledby="transport-workspace-heading">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h3 id="transport-workspace-heading" class="text-sm font-semibold text-slate-900">
                            Transport Workspace
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Vehicle, driver and trip coordination
                        </p>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
                        @foreach ([
                            ['Trip Assignments', 'Assign drivers and vehicles to transport trips.', 'route'],
                            ['Vehicles', 'Manage vehicle availability and transport fleet status.', 'truck'],
                            ['Drivers', 'Review assigned drivers and their availability.', 'users'],
                            ['Transport Records', 'View trip history and completed delivery records.', 'clipboard-list'],
                        ] as [$label, $description, $icon])
                            <article class="rounded-xl border border-slate-200 p-4">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                    <x-icon name="{{ $icon }}" class="h-[18px] w-[18px]" />
                                </span>
                                <h4 class="mt-3 text-sm font-semibold text-slate-900">{{ $label }}</h4>
                                <p class="mt-1 text-xs leading-5 text-slate-500">{{ $description }}</p>
                            </article>
                        @endforeach
                    </div>
                </section>
            @else
                <div class="surface-card px-6 py-12 text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                        <x-icon name="user-round-clock" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Transport access is not active</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Transport tools will be available after your factory membership is approved.
                    </p>
                </div>
            @endif
        @endif
    </section>
@endsection
