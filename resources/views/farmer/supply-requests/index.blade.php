@extends('layouts.public')

@section('title', 'My Requests')

@section('content')
    <section class="min-h-screen bg-[#F8F3E9] py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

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

            {{-- REQUEST SUMMARY --}}
            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">

                <div class="rounded-xl border border-[#E7DECD] bg-white p-5 shadow-sm">
                    <p class="text-sm text-[#8A8F98]">Total Requests</p>
                    <p class="mt-2 text-2xl font-bold text-[#344054]">
                        {{ $supplyRequests->total() }}
                    </p>
                </div>

                <div class="rounded-xl border border-[#E7DECD] bg-white p-5 shadow-sm">
                    <p class="text-sm text-[#8A8F98]">Pending Requests</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">
                        {{ $supplyRequests->getCollection()->where('status', 'pending')->count() }}
                    </p>
                </div>

                <div class="rounded-xl border border-[#E7DECD] bg-white p-5 shadow-sm">
                    <p class="text-sm text-[#8A8F98]">Accepted Requests</p>
                    <p class="mt-2 text-2xl font-bold text-green-700">
                        {{ $supplyRequests->getCollection()->where('status', 'accepted')->count() }}
                    </p>
                </div>

            </div>

            {{-- REQUEST LIST --}}
            <div class="overflow-hidden rounded-2xl border border-[#E7DECD] bg-white shadow-sm">

                <div class="border-b border-[#EEE9DF] px-6 py-5">
                    <h2 class="text-lg font-bold text-[#344054]">
                        Supply Request History
                    </h2>
                    <p class="mt-1 text-sm text-[#8A8F98]">
                        Your submitted requests and their current status.
                    </p>
                </div>

                @forelse ($supplyRequests as $supplyRequest)
                    @php
                        $statusClasses = match ($supplyRequest->status) {
                            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'accepted' => 'bg-green-50 text-green-700 border-green-200',
                            'rejected' => 'bg-red-50 text-red-700 border-red-200',
                            'cancelled' => 'bg-gray-100 text-gray-600 border-gray-200',
                            default => 'bg-gray-50 text-gray-600 border-gray-200',
                        };
                    @endphp

                    <div class="border-b border-[#EEE9DF] px-6 py-5 last:border-b-0">
                        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">

                            {{-- REQUEST INFORMATION --}}
                            <div class="min-w-0 flex-1">

                                <div class="flex flex-wrap items-center gap-3">
                                    <h3 class="font-bold text-[#344054]">
                                        {{ $supplyRequest->request_number }}
                                    </h3>

                                    <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                                        {{ ucfirst($supplyRequest->status) }}
                                    </span>
                                </div>

                                <p class="mt-2 text-sm font-semibold text-[#596273]">
                                    {{ $supplyRequest->factory?->name ?? 'Factory unavailable' }}
                                </p>

                                <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-[#8A8F98]">

                                    <span class="inline-flex items-center gap-2">
                                        <x-icon name="weight" class="h-4 w-4 text-[#A47C2D]" />
                                        {{ number_format((float) $supplyRequest->requested_quantity, 2) }} tons
                                    </span>

                                    <span class="inline-flex items-center gap-2">
                                        <x-icon name="map-pin" class="h-4 w-4 text-[#A47C2D]" />
                                        {{ $supplyRequest->township?->name ?? $supplyRequest->farm_location }}
                                    </span>

                                    <span class="inline-flex items-center gap-2">
                                        <x-icon name="calendar" class="h-4 w-4 text-[#A47C2D]" />
                                        Harvest:
                                        {{ $supplyRequest->expected_harvest_date?->format('d M Y') ?? 'Not specified' }}
                                    </span>

                                </div>

                                <p class="mt-2 text-xs text-[#A0A5AE]">
                                    Submitted:
                                    {{ $supplyRequest->created_at->format('d M Y, h:i A') }}
                                </p>

                            </div>

                            {{-- ACTION --}}
                            <div class="flex shrink-0 items-center">
                                <a href="{{ route('supply-requests.view-request', $supplyRequest) }}"
                                    class="inline-flex items-center gap-2 rounded-lg border border-[#C49A45] px-4 py-2.5 text-sm font-semibold text-[#94702F] transition hover:bg-[#F8F3E9]">
                                    View Details
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </a>
                            </div>

                        </div>
                    </div>

                @empty

                    {{-- EMPTY STATE --}}
                    <div class="px-6 py-16 text-center">

                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#F8F3E9]">
                            <x-icon name="file-text" class="h-8 w-8 text-[#B18B3E]" />
                        </div>

                        <h3 class="mt-5 text-lg font-bold text-[#344054]">
                            No Supply Requests Yet
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#8A8F98]">
                            You haven't submitted any sugarcane supply requests.
                            Browse available factories and submit your first request.
                        </p>

                        <a href="{{ route('factories.index') }}"
                            class="mt-6 inline-flex items-center gap-2 rounded-lg bg-[#344054] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#A47C2D]">
                            Browse Factories
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>

                    </div>
                @endforelse

            </div>

            {{-- PAGINATION --}}
            @if ($supplyRequests->hasPages())
                <div class="mt-6">
                    {{ $supplyRequests->links() }}
                </div>
            @endif

        </div>
    </section>
@endsection
