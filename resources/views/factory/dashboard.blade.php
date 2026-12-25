@extends('layouts.app')

@section('title', 'Factory Dashboard')
@section('description', 'An overview of your factory account and staff membership.')

@section('content')
    <section aria-labelledby="factory-dashboard-heading" class="space-y-5 bg-[#F9F7F3] pb-6">
        @if (!$factory)
            {{-- Missing Factory Profile --}}
            <div class="rounded-2xl border border-[#E9E3D5] bg-white px-6 py-12 text-center shadow-sm shadow-[#9B752C]/5">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl border border-[#E9E3D5] bg-[#F9F7F3] text-[#9B752C]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01M15 13v.01M15 16v.01M15 19v.01" />
                    </svg>
                </span>
                <h2 id="factory-dashboard-heading" class="mt-3 text-base font-semibold text-[#1E293B]">Factory profile not found</h2>
                <p class="mx-auto mt-1 max-w-md text-sm leading-5 text-slate-600">
                    Your account does not currently have a factory profile. Please contact the platform administrator for assistance.
                </p>
            </div>
        @else
            {{-- Header Row --}}
            <header class="flex flex-col justify-between gap-4 rounded-2xl border border-[#E9E3D5] bg-white px-5 py-4 shadow-sm shadow-[#9B752C]/5 lg:flex-row lg:items-center">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">
                        Factory workspace <span class="px-1 text-[#9B752C]">/</span> Factory Dashboard
                        <span class="px-1 text-[#9B752C]">•</span> {{ now()->format('l, F j, Y') }}
                    </p>
                    <h1 id="factory-dashboard-heading" class="mt-1 text-2xl font-bold tracking-tight text-[#1E293B]">
                        Welcome back, {{ $factory->name }}
                    </h1>
                    <div class="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs text-slate-600">
                        <span>Active Workspace</span>
                        <span class="text-[#9B752C]" aria-hidden="true">•</span>
                        @if ($seasonCapacityTons)
                            <span>Current Season Capacity: {{ number_format($seasonCapacityTons, 2) }} Tons</span>
                        @else
                            <span>Current Season Capacity: Not configured</span>
                        @endif
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold',
                            'border-emerald-200/80 bg-emerald-50 text-[#15803D]' => $factory->is_active,
                            'border-[#E9E3D5] bg-[#F9F7F3] text-[#786747]' => !$factory->is_active,
                        ])>
                            <span @class([
                                'h-1.5 w-1.5 rounded-full',
                                'bg-[#15803D]' => $factory->is_active,
                                'bg-[#786747]' => !$factory->is_active,
                            ])></span>
                            {{ $factory->is_active ? 'Active Factory • Live Operations' : 'Inactive Factory • Operations Paused' }}
                        </span>
                    </div>
                </div>

                <nav aria-label="Factory quick actions" class="flex shrink-0 flex-wrap items-center gap-2">
                    <a href="{{ route('role.factory-weighing-records.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:border-[#9B752C]/50 hover:bg-[#F9F7F3]">
                        <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M8 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8z" />
                            <path d="M8 3v5h8" />
                            <path d="M8 13h8M8 17h8" />
                        </svg>
                        View Weighing Records
                    </a>
                    <a href="{{ route('role.procurement.index', ['roleSlug' => request()->route('roleSlug'), 'tab' => 'prices']) }}"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:border-[#9B752C]/50 hover:bg-[#F9F7F3]">
                        <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                            <path d="M3 3v5h5" />
                            <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16" />
                            <path d="M16 16h5v5" />
                        </svg>
                        Update Milling Price
                    </a>
                </nav>
            </header>

            {{-- Top 4 KPI Metrics Row --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {{-- Card 1: Pending Supply Requests --}}
                <article class="flex flex-col justify-between rounded-2xl border border-[#E9E3D5] bg-white p-4 shadow-sm shadow-[#9B752C]/5 transition hover:border-[#D8CFBD]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-[#1E293B]">Pending Supply Requests</p>
                            <div class="mt-2 flex items-center gap-2">
                                <p class="text-2xl font-bold tabular-nums text-[#1E293B]">{{ number_format($pendingSupplyRequestsCount) }}</p>
                                <span class="rounded-full border border-[#E9E3D5] bg-[#F9F7F3] px-2 py-0.5 text-[10px] font-semibold text-[#786747]">{{ number_format($pendingSupplyRequestsTodayCount) }} today</span>
                            </div>
                            <p class="mt-1 text-xs font-medium text-slate-600">{{ number_format($pendingSupplyRequestsTons, 2) }} Tons awaiting review</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E9E3D5] bg-[#F9F7F3] text-[#9B752C]" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                                <rect x="9" y="3" width="6" height="4" rx="1" />
                                <path d="M9 12h6M9 16h4" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-3 border-t border-[#F1EADB] pt-2.5 text-[11px] text-slate-500">From {{ number_format($pendingSupplyProducerCount) }} requesting producers</p>
                </article>

                {{-- Card 2: Today's Intake (Stock In) --}}
                <article class="flex flex-col justify-between rounded-2xl border border-[#E9E3D5] bg-white p-4 shadow-sm shadow-[#9B752C]/5 transition hover:border-[#D8CFBD]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-[#1E293B]">Today's Intake (Stock In)</p>
                            <p class="mt-2 text-2xl font-bold tabular-nums text-[#1E293B]">{{ number_format($stockInToday, 2) }} <span class="text-sm font-semibold text-slate-500">T</span></p>
                            <p class="mt-2 text-xs font-medium text-slate-600">Confirmed stock received today</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E9E3D5] bg-[#F9F7F3] text-[#9B752C]" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3v18M5 8h14M6 8l-2 6h4l-2-6ZM18 8l-2 6h4l-2-6Z" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-3 border-t border-[#F1EADB] pt-2.5 text-[11px] text-slate-500">{{ number_format($confirmedDeliveriesToday) }} confirmed deliveries today</p>
                </article>

                {{-- Card 3: Active Transit & Fleet --}}
                <article class="flex flex-col justify-between rounded-2xl border border-[#E9E3D5] bg-white p-4 shadow-sm shadow-[#9B752C]/5 transition hover:border-[#D8CFBD]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-[#1E293B]">Active Transit &amp; Fleet</p>
                            <p class="mt-2 text-2xl font-bold tabular-nums text-[#1E293B]">{{ number_format($activeTruckCount) }} <span class="text-base font-semibold">Trucks</span></p>
                            <p class="mt-1 text-xs font-medium text-slate-600">{{ number_format($inTransitTripCount) }} In Transit • {{ number_format($atWeighbridgeTripCount) }} At Weighbridge</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E9E3D5] bg-[#F9F7F3] text-[#9B752C]" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10 17h4V5H2v12h3m15 0h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1" />
                                <circle cx="7.5" cy="17.5" r="2.5" />
                                <circle cx="17.5" cy="17.5" r="2.5" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-3 border-t border-[#F1EADB] pt-2.5 text-[11px] text-slate-500">{{ number_format($activeTripCount) }} active trip assignments</p>
                </article>

                {{-- Card 4: Staff Membership --}}
                <article class="flex flex-col justify-between rounded-2xl border border-[#E9E3D5] bg-white p-4 shadow-sm shadow-[#9B752C]/5 transition hover:border-[#D8CFBD]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-[#1E293B]">Staff Membership</p>
                            <p class="mt-2 text-2xl font-bold tabular-nums text-[#1E293B]">
                                {{ number_format($factory->active_members_count) }} <span class="text-base font-semibold">Approved</span>
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-600">
                                {{ number_format($factory->pending_join_requests_count) }} Pending Requests • {{ number_format($factory->rejected_join_requests_count) }} Rejected
                            </p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E9E3D5] bg-[#F9F7F3] text-[#9B752C]" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-3 border-t border-[#F1EADB] pt-2.5 text-[11px] text-slate-500">Total staff active on shift today</p>
                </article>
            </div>

            {{-- Main Two-Column Section --}}
            <div class="flex w-full flex-col items-start gap-5 lg:flex-row">
                {{-- Left Column (65%) --}}
                <div class="w-full min-w-0 space-y-4 lg:w-[65%]">
                    <h2 class="text-sm font-bold text-[#1E293B]">Pending Requests &amp; Operations Queue</h2>

                    {{-- Card A: Pending Supply Requests --}}
                    <section class="min-w-0 overflow-hidden rounded-2xl border border-[#E9E3D5] bg-white shadow-sm shadow-[#9B752C]/5" aria-labelledby="pending-requests-heading">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E9E3D5] px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 id="pending-requests-heading" class="text-sm font-bold text-[#1E293B]">Pending Supply Requests</h3>
                                <span class="rounded-full border border-[#E9E3D5] bg-[#F9F7F3] px-2.5 py-0.5 text-[11px] font-semibold text-[#786747]">{{ number_format($pendingSupplyRequestsCount) }} Pending</span>
                            </div>
                            <a href="{{ route('role.factory.supply-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                                class="whitespace-nowrap rounded-xl border border-[#D8CFBD] bg-white px-3 py-1.5 text-xs font-semibold text-[#1E293B] transition hover:border-[#9B752C]/50 hover:bg-[#F9F7F3]">
                                View All Supply Requests <span aria-hidden="true">→</span>
                            </a>
                        </div>
                        <div class="w-full min-w-0 overflow-x-auto">
                            <table class="w-full min-w-[52rem] text-left">
                                <thead class="border-b border-[#EEE9DF] bg-white">
                                    <tr class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                        <th scope="col" class="whitespace-nowrap px-4 py-2.5">Request</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-2.5">Producer</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-2.5">Scheduled</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-2.5 text-right">Requested (Tons)</th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#EEE9DF] text-xs text-[#1E293B]">
                                    @forelse ($pendingSupplyRequests as $supplyRequest)
                                        @php
                                            $scheduleDate = $supplyRequest->transport_start_date ?? $supplyRequest->expected_harvest_date;
                                            $producerName = $supplyRequest->farmer?->name ?? 'Unknown producer';
                                            $producerSubtitle = $supplyRequest->farm_name_snapshot
                                                ?? $supplyRequest->farm?->farm_name
                                                ?? $supplyRequest->township?->name
                                                ?? $supplyRequest->farm_location
                                                ?? 'Farm';
                                        @endphp
                                        <tr class="transition hover:bg-[#F9F7F3]/70">
                                            <td class="whitespace-nowrap px-4 py-2.5 font-medium">{{ $supplyRequest->request_number ?? '—' }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5">
                                                <span class="block font-medium">{{ $producerName }}</span>
                                                <span class="mt-0.5 block text-[10px] text-slate-400">{{ $producerSubtitle }}</span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2.5">
                                                <span class="block text-[#1E293B]">{{ $scheduleDate?->format('M d, Y') ?? 'Not scheduled' }}</span>
                                                <span class="mt-0.5 block text-[10px] text-slate-400">
                                                    {{ $supplyRequest->transport_start_date ? 'Transport start' : 'Expected harvest' }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold tabular-nums">{{ number_format((float) $supplyRequest->requested_quantity, 2) }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5">
                                                <span class="rounded-full border border-[#E9E3D5] bg-[#F9F7F3] px-2.5 py-0.5 text-[11px] font-medium text-[#786747]">
                                                    {{ $supplyRequest->statusItem?->label ?? 'Pending' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-xs text-slate-500">No pending supply requests for this factory.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- Card B: Recent Staff Join Requests --}}
                    <section class="min-w-0 overflow-hidden rounded-2xl border border-[#E9E3D5] bg-white shadow-sm shadow-[#9B752C]/5" aria-labelledby="staff-requests-heading">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E9E3D5] px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 id="staff-requests-heading" class="text-sm font-bold text-[#1E293B]">Recent Staff Join Requests</h3>
                                <span class="rounded-full border border-[#E9E3D5] bg-[#F9F7F3] px-2.5 py-0.5 text-[11px] font-semibold text-[#786747]">
                                    {{ number_format($factory->pending_join_requests_count) }} Awaiting Review
                                </span>
                            </div>
                            <a href="{{ route('role.factory-join-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                                class="whitespace-nowrap rounded-xl border border-[#D8CFBD] bg-white px-3 py-1.5 text-xs font-semibold text-[#1E293B] transition hover:border-[#9B752C]/50 hover:bg-[#F9F7F3]">
                                View All Staff <span aria-hidden="true">→</span>
                            </a>
                        </div>
                        @if ($factory->joinRequests->isNotEmpty())
                            <div class="w-full min-w-0 overflow-x-auto">
                                <table class="w-full min-w-[40rem] text-left">
                                    <thead class="border-b border-[#EEE9DF] bg-white">
                                        <tr class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                            <th scope="col" class="whitespace-nowrap px-4 py-2.5">Staff Member</th>
                                            <th scope="col" class="whitespace-nowrap px-4 py-2.5">Role Requested</th>
                                            <th scope="col" class="whitespace-nowrap px-4 py-2.5">Requested</th>
                                            <th scope="col" class="whitespace-nowrap px-4 py-2.5">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#EEE9DF]">
                                        @foreach ($factory->joinRequests as $joinRequest)
                                            @php
                                                $initial = strtoupper(substr($joinRequest->user?->name ?? 'U', 0, 1));
                                                $joinStatusClasses = match ($joinRequest->status) {
                                                    \App\Models\FactoryJoinRequest::STATUS_APPROVED => 'border-emerald-200/80 bg-emerald-50 text-[#15803D]',
                                                    \App\Models\FactoryJoinRequest::STATUS_PENDING => 'border-[#E9E3D5] bg-[#F9F7F3] text-[#786747]',
                                                    \App\Models\FactoryJoinRequest::STATUS_REJECTED => 'border-[#E9E3D5] bg-[#F9F7F3] text-[#786747]',
                                                    default => 'border-[#E9E3D5] bg-[#F9F7F3] text-[#786747]',
                                                };
                                                $joinStatusLabel = match ($joinRequest->status) {
                                                    \App\Models\FactoryJoinRequest::STATUS_APPROVED => 'Approved',
                                                    \App\Models\FactoryJoinRequest::STATUS_PENDING => 'Pending',
                                                    \App\Models\FactoryJoinRequest::STATUS_REJECTED => 'Rejected',
                                                    default => ucfirst((string) $joinRequest->status),
                                                };
                                            @endphp
                                            <tr class="text-xs text-[#1E293B] transition hover:bg-[#F9F7F3]/70">
                                                <td class="whitespace-nowrap px-4 py-2.5">
                                                    <div class="flex items-center gap-2.5">
                                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-[#E9E3D5] bg-[#F9F7F3] text-[10px] font-bold text-[#9B752C]">
                                                            {{ $initial }}
                                                        </span>
                                                        <span>
                                                            <span class="block font-medium">{{ $joinRequest->user?->name ?? 'Unknown user' }}</span>
                                                            <span class="mt-0.5 block text-[10px] text-slate-400">{{ $joinRequest->user?->email ?? 'No email available' }}</span>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-2.5">{{ $joinRequest->requestedRole?->name ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-4 py-2.5">
                                                    <span class="block text-[#1E293B]">{{ $joinRequest->created_at?->format('M d, Y') ?? '—' }}</span>
                                                    <span class="mt-0.5 block text-[10px] text-slate-400">{{ $joinRequest->created_at?->diffForHumans() ?? '—' }}</span>
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-2.5">
                                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $joinStatusClasses }}">{{ $joinStatusLabel }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="px-5 py-6 text-sm text-slate-500">No staff join requests yet.</p>
                        @endif
                    </section>
                </div>

                {{-- Right Column (35%) --}}
                <div class="w-full min-w-0 space-y-4 lg:w-[35%]">
                    <h2 class="text-sm font-bold text-[#1E293B]">Live Factory Logistics &amp; Intake</h2>

                    {{-- Card A: Factory Capacity & Stock --}}
                    <section class="rounded-2xl border border-[#E9E3D5] bg-white p-5 shadow-sm shadow-[#9B752C]/5" aria-labelledby="capacity-heading">
                        <div class="flex items-center justify-between gap-3">
                            <h3 id="capacity-heading" class="text-sm font-bold text-[#1E293B]">Factory Capacity &amp; Stock</h3>
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#F9F7F3] text-[#9B752C]" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" />
                                </svg>
                            </span>
                        </div>

                        <div class="mt-4 flex items-center gap-4 rounded-xl bg-[#F9F7F3]/80 p-3.5">
                            <div class="relative h-20 w-20 shrink-0" role="img" aria-label="{{ $capacityUtilizationPercent !== null ? number_format($capacityUtilizationPercent, 1) . '% of season capacity committed' : 'Season capacity not configured' }}">
                                <svg class="h-full w-full" viewBox="0 0 100 100" aria-hidden="true">
                                    <circle cx="50" cy="50" r="38" fill="none" stroke="#E5DEC9" stroke-width="9" />
                                    <circle cx="50" cy="50" r="38" fill="none" stroke="#9B752C" stroke-width="9" stroke-linecap="round" stroke-dasharray="{{ $capacityGaugeDash }} 239" transform="rotate(-90 50 50)" />
                                    <text x="50" y="54" text-anchor="middle" fill="#1E293B" font-size="18" font-weight="700">{{ $capacityUtilizationPercent !== null ? number_format($capacityUtilizationPercent, 0) . '%' : '—' }}</text>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium text-slate-500">Current procurement season</p>
                                <p class="mt-0.5 text-lg font-bold leading-tight text-[#1E293B]">Capacity Committed</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ number_format($acceptedInSeasonTons, 2) }} /
                                    {{ $seasonCapacityTons !== null ? number_format($seasonCapacityTons, 2) . ' Tons' : 'Capacity not configured' }}
                                </p>
                            </div>
                        </div>

                        <dl class="mt-4 divide-y divide-[#EEE9DF]">
                            <div class="flex items-center justify-between gap-3 py-2.5 text-xs">
                                <dt class="text-slate-500">Current buying price</dt>
                                <dd class="text-right font-bold text-[#1E293B]">
                                    {{ $currentCanePrice !== null ? number_format((float) $currentCanePrice, 2) . ' MMK / Ton' : 'Not configured' }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 py-2.5 text-xs">
                                <dt class="text-slate-500">Stock received to date</dt>
                                <dd class="text-right font-semibold text-[#1E293B]">{{ number_format($stockInTotal, 2) }} Tons</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 pt-2.5 text-xs">
                                <dt class="text-slate-500">Confirmed weigh-ins today</dt>
                                <dd class="text-right font-semibold text-[#1E293B]">{{ number_format($confirmedDeliveriesToday) }}</dd>
                            </div>
                        </dl>
                    </section>

                    {{-- Card B: Live Logistics Monitor --}}
                    <section class="rounded-2xl border border-[#E9E3D5] bg-white p-5 shadow-sm shadow-[#9B752C]/5" aria-labelledby="logistics-heading">
                        <div class="flex items-center justify-between gap-2">
                            <h3 id="logistics-heading" class="text-sm font-bold text-[#1E293B]">Live Logistics Monitor</h3>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-[#15803D]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#15803D]"></span>
                                {{ number_format($activeTruckCount) }} Trucks active
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] font-medium">
                            <span class="rounded-full bg-[#F9F7F3] px-2.5 py-0.5 text-slate-700">In Transit ({{ number_format($inTransitTripCount) }})</span>
                            <span class="rounded-full bg-[#F9F7F3] px-2.5 py-0.5 text-slate-700">At Weighbridge ({{ number_format($atWeighbridgeTripCount) }})</span>
                            <span class="rounded-full bg-[#F9F7F3] px-2.5 py-0.5 text-slate-700">Delivered Today ({{ number_format($deliveredTodayCount) }})</span>
                        </div>

                        <ol class="mt-4 divide-y divide-[#F1EADB] border-t border-[#EEE9DF]">
                            @forelse ($recentTripStatusEvents as $tripStatusEvent)
                                <li class="flex items-start gap-3 py-2.5 text-xs">
                                    <span class="shrink-0 rounded-full bg-[#F9F7F3] px-2 py-1 text-[10px] font-semibold text-[#786747]">
                                        {{ $tripStatusEvent->created_at?->diffForHumans() ?? '—' }}
                                    </span>
                                    <span class="text-[#1E293B]">
                                        Trip {{ $tripStatusEvent->tripAssignment?->trip_code ?? ('#' . $tripStatusEvent->trip_assignment_id) }}
                                        <span class="font-semibold">{{ $tripStatusEvent->newStatus?->label ?? 'status updated' }}</span>
                                    </span>
                                </li>
                            @empty
                                <li class="py-4 text-xs text-slate-500">No recent trip activity recorded for this factory.</li>
                            @endforelse
                        </ol>
                    </section>
                </div>
            </div>
        @endif
    </section>
@endsection
