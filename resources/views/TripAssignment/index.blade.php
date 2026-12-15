@extends('layouts.app')

@section('title', 'Trip Assignments')
@section('description', 'Manage sugarcane transport trips.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Trip Assignments"
            description="Track assigned trips, drivers, vehicles, schedules, and delivery status."
        />

        <div class="surface-card mt-6 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Trips</h3>
                    <p class="mt-1 text-xs text-slate-500">Trips assigned for accepted supply requests.</p>
                </div>
                <div class="flex items-center gap-3">
                    <form method="GET"
                        action="{{ route('role.trip-assignments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="flex items-center gap-2">
                        <label for="trip-search" class="sr-only">Search trips</label>
                        <input id="trip-search" type="search" name="search" value="{{ request('search') }}"
                            class="form-input min-w-44" placeholder="Search trips">
                        <button type="submit" class="btn-secondary">Search</button>
                    </form>
                    @can('create', \App\Models\TripAssignment::class)
                        <a class="btn-primary" href="{{ route('role.trip-assignments.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                            <x-icon name="plus" class="h-4 w-4" />
                            Assign trip
                        </a>
                    @endcan
                </div>
            </div>

            @if ($tripmanagementservice->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[58rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Trip</th>
                                <th class="px-5 py-3 font-medium">Supply request</th>
                                <th class="px-5 py-3 font-medium">Driver / vehicle</th>
                                <th class="px-5 py-3 font-medium">Schedule</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium text-right sm:px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($tripmanagementservice as $trip)
                                @php
                                    $statusKey = $trip->status?->key;
                                    $statusClasses = match ($statusKey) {
                                        'delivered' => 'bg-emerald-50 text-emerald-700',
                                        'in_transit' => 'bg-blue-50 text-blue-700',
                                        'arrived' => 'bg-teal-50 text-teal-700',
                                        'assigned' => 'bg-amber-50 text-amber-700',
                                        'cancelled', 'failed' => 'bg-red-50 text-red-700',
                                        default => 'bg-slate-100 text-slate-600',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="text-sm font-semibold text-slate-900">{{ $trip->trip_code ?? 'Trip ' . $trip->trip_number }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ number_format((float) $trip->planned_tonnage, 2) }} tons</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-medium text-slate-800">{{ $trip->supplyRequest?->request_number ?? '—' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $trip->transportTeam?->name ?? 'No team' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm text-slate-800">
                                            {{ $trip->driverTeamMember?->name ?: ($trip->driverTeamMember?->factoryMembership?->user?->name ?? 'Unassigned') }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $trip->vehicle?->registration_number ?? 'No vehicle' }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">
                                        {{ $trip->scheduled_at?->format('d M Y, h:i A') ?? 'Not scheduled' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">
                                            {{ $statusKey === 'delivered' ? 'Delivered / Collected' : ($trip->status?->label ?? 'Unknown') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <a class="icon-button"
                                            href="{{ route('role.trip-assignments.show', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'id' => $trip->id,
                                            ]) }}"
                                            aria-label="View trip">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $tripmanagementservice->links() }}</div>
            @else
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <x-icon name="route" class="h-6 w-6" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-800">No trip assignments found</p>
                    <p class="mt-1 text-sm text-slate-500">Assign a vehicle to an accepted supply request.</p>
                </div>
            @endif
        </div>
    </section>
@endsection