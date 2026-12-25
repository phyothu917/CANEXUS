@extends('layouts.public')

@section('title', 'My Requests')

@section('content')
    @php
        $supplyRequests = $supplyrequestservice;
    @endphp

    <section class="min-h-screen bg-[#F8F3E9] py-10">
        <div class="mx-auto px-4 sm:px-6 lg:px-8" style="max-width: 1436px;">

            {{-- PAGE HEADER --}}
            <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#A47C2D]">
                        Farmer Portal
                    </p>

                    <h1 class="mt-2 text-3xl font-bold text-[#344054]">
                        My Requests
                    </h1>

                    <p class="mt-2 text-sm text-[#7C8491]">
                        View and track your sugarcane supply requests.
                    </p>
                </div>

                <a href="{{ route('factories.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#344054] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#A47C2D]">
                    <x-icon name="plus" class="h-4 w-4" />
                    New Supply Request
                </a>
            </div>

            {{-- REQUEST LIST --}}
            <section class="overflow-hidden rounded-2xl border border-[#E7DECD] bg-white shadow-sm">
                <div class="border-b border-[#EEE9DF] px-5 py-5 sm:px-6">
                    <h2 class="text-lg font-bold text-[#344054]">Supply Request History</h2>
                    <p class="mt-1 text-sm text-[#8A8F98]">
                        Your submitted requests and their current status.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1120px] divide-y divide-[#EEE9DF]">
                        <thead class="bg-[#FCFAF5]">
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-[#7C8491]">
                                <th scope="col" class="px-5 py-3.5">Request ID</th>
                                <th scope="col" class="px-5 py-3.5">Factory</th>
                                <th scope="col" class="px-5 py-3.5">Farm location</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Quantity</th>
                                <th scope="col" class="px-5 py-3.5">Expected harvest</th>
                                <th scope="col" class="px-5 py-3.5">Submitted</th>
                                <th scope="col" class="px-5 py-3.5">Transport team</th>
                                <th scope="col" class="px-5 py-3.5">Collection window</th>
                                <th scope="col" class="px-5 py-3.5">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1ECE2]">
                            @forelse ($supplyRequests as $supplyRequest)
                                @php
                                    $status = $supplyRequest->statusItem?->key ?? 'unknown';
                                    $statusClasses = match ($status) {
                                        'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
                                        'accepted' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                        'rejected' => 'bg-red-50 text-red-800 ring-red-200',
                                        'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
                                        default => 'bg-slate-100 text-slate-600 ring-slate-200',
                                    };
                                @endphp
                                <tr class="text-sm transition hover:bg-[#FCFAF5]">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="font-semibold text-[#344054]">
                                            {{ $supplyRequest->request_number }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="font-medium text-[#344054]">
                                            {{ $supplyRequest->factory?->name ?? 'Factory unavailable' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="font-medium text-[#344054]">
                                            {{ $supplyRequest->township?->name ?? $supplyRequest->farm_location ?? 'Not specified' }}
                                        </span>
                                        @if ($supplyRequest->farm_location && $supplyRequest->township)
                                            <span class="mt-1 block text-xs text-[#8A8F98]">
                                                {{ $supplyRequest->farm_location }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="font-semibold text-[#344054]">
                                            {{ number_format((float) $supplyRequest->requested_quantity, 2) }}
                                        </span>
                                        <span class="text-[#7C8491]">tons</span>
                                        @if ((float) ($supplyRequest->cancelled_quantity ?? 0) > 0)
                                            <span class="mt-1 block text-xs font-semibold text-red-700">
                                                {{ number_format((float) $supplyRequest->cancelled_quantity, 2) }} tons cancelled
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-[#596273]">
                                        {{ $supplyRequest->expected_harvest_date?->format('d M Y') ?? 'Not specified' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-[#596273]">
                                        {{ $supplyRequest->created_at?->format('d M Y, h:i A') ?? 'Not available' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($status === 'accepted')
                                            <span class="font-medium text-[#344054]">
                                                {{ $supplyRequest->transportTeam?->name ?? 'Pending assignment' }}
                                            </span>
                                        @else
                                            <span class="text-[#8A8F98]">Not assigned</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($status === 'accepted')
                                            <span class="font-medium text-[#344054]">
                                                @if ($supplyRequest->transport_start_date && $supplyRequest->transport_end_date)
                                                    {{ $supplyRequest->transport_start_date->format('d M Y') }}
                                                    – {{ $supplyRequest->transport_end_date->format('d M Y') }}
                                                @else
                                                    Not scheduled
                                                @endif
                                            </span>
                                        @else
                                            <span class="text-[#8A8F98]">Not scheduled</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                                            {{ $supplyRequest->statusItem?->label ?? 'Unknown' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <a href="{{ route('supply-requests.show', $supplyRequest) }}"
                                            aria-label="View details for request {{ $supplyRequest->request_number }}"
                                            title="View details"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#E7DECD] bg-white text-[#725A2C] shadow-sm transition hover:border-[#A47C2D] hover:bg-[#FBF6EA] hover:text-[#A47C2D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#A47C2D] focus-visible:ring-offset-2">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-5 py-14 text-center">
                                        <x-icon name="file-text" class="mx-auto h-10 w-10 text-[#B18B3E]" />
                                        <h3 class="mt-3 font-semibold text-[#344054]">No Supply Requests Yet</h3>
                                        <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-[#8A8F98]">
                                            You haven't submitted any sugarcane supply requests. Browse available factories
                                            and submit your first request.
                                        </p>
                                        <a href="{{ route('factories.index') }}"
                                            class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#344054] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#A47C2D]">
                                            Browse Factories
                                            <x-icon name="arrow-right" class="h-4 w-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- PAGINATION --}}
            @if ($supplyRequests->hasPages())
                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-[#7C8491]">
                        Showing {{ $supplyRequests->firstItem() }}–{{ $supplyRequests->lastItem() }}
                        of {{ $supplyRequests->total() }} requests
                    </p>
                    <div>{{ $supplyRequests->links() }}</div>
                </div>
            @endif

        </div>
    </section>
@endsection
