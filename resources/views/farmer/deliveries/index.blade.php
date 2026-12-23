@extends('layouts.public')

@section('title', 'My Deliveries')

@section('content')
    @php
        $statusClasses = [
            'pending' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'assigned' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'in_transit' => 'bg-blue-50 text-blue-700 ring-blue-200',
            'arrived' => 'bg-teal-50 text-teal-700 ring-teal-200',
            'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'failed' => 'bg-red-50 text-red-700 ring-red-200',
            'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
        ];
    @endphp

    <section class="min-h-screen bg-[#F8F3E9] py-10">
        <div class="mx-auto px-4 sm:px-6 lg:px-8" style="max-width: 1436px;">
            <nav class="mb-6 text-xs font-medium text-[#7B7D78]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#A47C2D]">Home</a>
                <span class="mx-2">/</span>
                <span class="text-[#344054]">My Deliveries</span>
            </nav>

            <div class="mb-8">
                <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#A47C2D]">
                    Farmer Portal
                </p>
                <h1 class="mt-2 text-3xl font-bold text-[#344054]">My Deliveries</h1>
                <p class="mt-2 text-sm text-[#7C8491]">
                    Track trips assigned to your supply requests, including delivery and weighing details.
                </p>
            </div>

            <section class="overflow-hidden rounded-2xl border border-[#E7DECD] bg-white shadow-sm"
                aria-labelledby="my-deliveries-heading">
                <div class="border-b border-[#EEE9DF] px-5 py-5 sm:px-6">
                    <h2 id="my-deliveries-heading" class="text-lg font-bold text-[#344054]">Delivery Trips</h2>
                    <p class="mt-1 text-sm text-[#8A8F98]">
                        Trips linked to your supply requests.
                    </p>
                </div>

                @if ($trips->isEmpty())
                    <div class="px-6 py-14 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#F8F3E9] text-[#A47C2D]">
                            <x-icon name="truck" class="h-6 w-6" />
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-[#344054]">No deliveries yet</h3>
                        <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-[#8A8F98]">
                            Trips will appear here after a factory assigns transport to one of your accepted requests.
                        </p>
                        <a href="{{ route('supply-requests.index') }}"
                            class="mt-5 inline-flex items-center gap-2 rounded-lg border border-[#D8CFBE] px-4 py-2.5 text-sm font-semibold text-[#725A2C] transition hover:bg-[#FBF6EA]">
                            View My Requests
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[68rem] divide-y divide-[#EEE9DF] text-left">
                            <caption class="sr-only">Trips assigned to your supply requests</caption>
                            <thead class="bg-[#FCFAF5]">
                                <tr class="text-xs font-semibold uppercase tracking-wide text-[#7C8491]">
                                    <th scope="col" class="px-5 py-3.5">Trip</th>
                                    <th scope="col" class="px-5 py-3.5">Supply request</th>
                                    <th scope="col" class="px-5 py-3.5">Factory</th>
                                    <th scope="col" class="px-5 py-3.5">Schedule</th>
                                    <th scope="col" class="px-5 py-3.5 text-right">Planned</th>
                                    <th scope="col" class="px-5 py-3.5 text-right">Received</th>
                                    <th scope="col" class="px-5 py-3.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F1ECE2]">
                                @foreach ($trips as $trip)
                                    @php
                                        $statusKey = $trip->status?->key ?? 'unknown';
                                        $statusClass = $statusClasses[$statusKey]
                                            ?? 'bg-slate-100 text-slate-600 ring-slate-200';
                                        $driverName = $trip->driverTeamMember?->name
                                            ?: ($trip->driverTeamMember?->factoryMembership?->user?->name ?? null);
                                    @endphp
                                    <tr class="text-sm transition hover:bg-[#FCFAF5]">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <p class="font-semibold text-[#344054]">
                                                {{ $trip->trip_code ?? 'Trip ' . $trip->trip_number }}
                                            </p>
                                            <p class="mt-1 text-xs text-[#8A8F98]">
                                                {{ $trip->transportTeam?->name ?? 'Transport team pending' }}
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <a href="{{ route('supply-requests.show', $trip->supplyRequest) }}"
                                                class="font-semibold text-[#725A2C] hover:text-[#A47C2D]">
                                                {{ $trip->supplyRequest?->request_number ?? 'Request unavailable' }}
                                            </a>
                                            <p class="mt-1 text-xs text-[#8A8F98]">
                                                {{ $trip->supplyRequest?->township?->name ?? 'Township not specified' }}
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 font-medium text-[#344054]">
                                            {{ $trip->supplyRequest?->factory?->name ?? 'Factory unavailable' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            @if ($trip->scheduled_at)
                                                <p class="font-medium text-[#344054]">
                                                    {{ $trip->scheduled_at->format('d M Y') }}
                                                </p>
                                                <p class="mt-1 text-xs text-[#8A8F98]">
                                                    {{ $trip->scheduled_at->format('h:i A') }}
                                                </p>
                                            @else
                                                <span class="text-[#8A8F98]">Not scheduled</span>
                                            @endif
                                            @if ($driverName || $trip->vehicle)
                                                <p class="mt-1 text-xs text-[#8A8F98]">
                                                    {{ $driverName ?? 'Driver pending' }}
                                                    @if ($trip->vehicle)
                                                        · {{ $trip->vehicle->registration_number }}
                                                    @endif
                                                </p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums text-[#344054]">
                                            {{ number_format((float) $trip->planned_tonnage, 2) }} tons
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            @if ($trip->deliveryRecord)
                                                <p class="font-semibold tabular-nums text-[#344054]">
                                                    {{ number_format((float) $trip->deliveryRecord->net_weight_tons, 2) }} tons
                                                </p>
                                                <p class="mt-1 text-xs text-[#8A8F98]">
                                                    {{ $trip->deliveryRecord->weighed_at?->format('d M Y, h:i A') }}
                                                </p>
                                            @else
                                                <span class="text-[#8A8F98]">Awaiting weighing</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                                                {{ $trip->status?->label ?? 'Unknown' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($trips->hasPages())
                        <div class="border-t border-[#EEE9DF] px-5 py-4 sm:px-6">
                            {{ $trips->links() }}
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </section>
@endsection
