@extends('layouts.app')

@section('title', 'Transport Vehicles')
@section('description', 'Review vehicle availability and assignments.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Vehicles"
            description="Review registered vehicles, current drivers, and availability."
        />

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article class="surface-card p-4">
                <p class="text-xs font-medium text-slate-500">Total vehicles</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $vehicleStats['total'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Registered in your scope</p>
            </article>
            <article class="surface-card p-4">
                <p class="text-xs font-medium text-slate-500">Available vehicles</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-emerald-700">{{ $vehicleStats['available'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Ready for assignment</p>
            </article>
            <article class="surface-card p-4">
                <p class="text-xs font-medium text-slate-500">In Transit vehicles</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-blue-700">{{ $vehicleStats['in_use'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Currently on active trips</p>
            </article>
            <article class="surface-card p-4">
                <p class="text-xs font-medium text-slate-500">Unavailable</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-amber-700">{{ $vehicleStats['unavailable'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Vehicle status is not active</p>
            </article>
        </div>

        <section class="surface-card mt-4 p-5 sm:p-6" aria-labelledby="vehicle-availability-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 id="vehicle-availability-heading" class="text-sm font-semibold text-slate-900">
                        Vehicle availability overview
                    </h3>
                    <p class="mt-1 text-xs text-slate-500">Availability reflects vehicle status and currently in-progress trips.</p>
                </div>
                @can('create', \App\Models\Vehicle::class)
                    <a class="btn-primary" href="{{ route('role.vehicles.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add vehicle
                    </a>
                @endcan
            </div>

            <div class="mt-5 flex h-2.5 overflow-hidden rounded-full bg-slate-100" role="img"
                aria-label="Vehicle availability distribution">
                <span class="bg-emerald-500" style="width: {{ $vehicleStats['available_percent'] }}%"></span>
                <span class="bg-blue-500" style="width: {{ $vehicleStats['in_use_percent'] }}%"></span>
                <span class="bg-amber-400" style="width: {{ $vehicleStats['unavailable_percent'] }}%"></span>
            </div>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-600">
                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Available: {{ $vehicleStats['available'] }}
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                    In Transit: {{ $vehicleStats['in_use'] }}
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                    Unavailable: {{ $vehicleStats['unavailable'] }}
                </span>
            </div>
        </section>

        <section class="surface-card mt-4 overflow-hidden" aria-labelledby="registered-vehicles-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 id="registered-vehicles-heading" class="text-sm font-semibold text-slate-900">Registered vehicles</h3>
                <p class="mt-1 text-xs text-slate-500">Vehicles available within your factory access.</p>
            </div>

            <form method="GET" action="{{ route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="grid gap-3 border-b border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(12rem,1.5fr)_repeat(3,minmax(9rem,1fr))_auto_auto]">
                <label class="sr-only" for="vehicle-search">Search registration number</label>
                <input id="vehicle-search" type="search" name="search" value="{{ request('search') }}"
                    placeholder="Search registration number" class="form-input w-full">

                <label class="sr-only" for="vehicle-type-filter">Vehicle type</label>
                <select id="vehicle-type-filter" name="type" class="form-input w-full">
                    <option value="">All vehicle types</option>
                    @foreach ($vehicleTypes as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>

                <label class="sr-only" for="vehicle-availability-filter">Vehicle availability</label>
                <select id="vehicle-availability-filter" name="availability" class="form-input w-full">
                    <option value="">All availability</option>
                    @foreach ($vehicleAvailabilities as $key => $label)
                        <option value="{{ $key }}" @selected(request('availability') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <label class="sr-only" for="vehicle-sort">Sort vehicles</label>
                <select id="vehicle-sort" name="sort" class="form-input w-full">
                    <option value="newest" @selected(request('sort', 'newest') !== 'oldest')>Newest first</option>
                    <option value="oldest" @selected(request('sort') === 'oldest')>Oldest first</option>
                </select>

                <button type="submit" class="btn-secondary">Filter</button>
                @if (request()->hasAny(['search', 'type', 'availability']) || request('sort') === 'oldest')
                    <a href="{{ route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="inline-flex items-center justify-center px-3 text-sm font-medium text-amber-700 hover:text-amber-800">
                        Reset
                    </a>
                @endif
            </form>

            @if ($vehicleservice->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[72rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Registration no.</th>
                                <th class="px-5 py-3 font-medium">Vehicle type</th>
                                <th class="px-5 py-3 font-medium">Capacity</th>
                                <th class="px-5 py-3 font-medium">Vehicle status</th>
                                <th class="px-5 py-3 font-medium">Registered date</th>
                                <th class="px-5 py-3 font-medium">Current driver</th>
                                <th class="px-5 py-3 font-medium">Availability</th>
                                <th class="px-5 py-3 font-medium">Last updated</th>
                                <th class="px-5 py-3 text-right font-medium sm:px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($vehicleservice as $vehicle)
                                @php
                                    $currentMember = $vehicle->transportTeamMembers->first(
                                        fn ($member) => $member->status?->key === 'active'
                                            && $member->factoryMembership?->status === \App\Models\FactoryMembership::STATUS_ACTIVE,
                                    );
                                    $isActive = $vehicle->status?->key === 'active';
                                    $isInUse = $vehicle->tripAssignments->isNotEmpty();
                                    $availability = ! $isActive ? 'Unavailable' : ($isInUse ? 'In Transit' : 'Available');
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900 sm:px-6">
                                        {{ $vehicle->registration_number }}
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">{{ $vehicle->vehicle_type }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                        {{ number_format((float) $vehicle->capacity_tons, 2) }} tons
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-emerald-100 text-emerald-800' => $isActive,
                                            'bg-slate-100 text-slate-700' => ! $isActive,
                                        ])>
                                            {{ $vehicle->status?->label ?? ucfirst(str_replace('_', ' ', $vehicle->status?->key ?? 'Unknown')) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                        {{ $vehicle->created_at?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $currentMember?->factoryMembership?->user?->name ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @php
                                            $availabilityClass = match (str_replace(' ', '_', strtolower($availability))) {
                                                'available' => 'bg-emerald-100 text-emerald-800',
                                                'in_transit' => 'bg-blue-100 text-blue-800',
                                                default => 'bg-amber-100 text-amber-800',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $availabilityClass }}">
                                            {{ $availability }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                        {{ $vehicle->updated_at?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <div class="flex items-center justify-end gap-2">
                                            @can('update', $vehicle)
                                                <a class="icon-button"
                                                    href="{{ route('role.vehicles.edit', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'id' => $vehicle->id,
                                                    ]) }}"
                                                    aria-label="Edit vehicle">
                                                    <x-icon name="pencil" class="h-4 w-4" />
                                                </a>
                                            @endcan
                                            @can('view', $vehicle)
                                                <a class="icon-button"
                                                    href="{{ route('role.vehicles.show', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'id' => $vehicle->id,
                                                    ]) }}"
                                                    aria-label="View vehicle">
                                                    <x-icon name="eye" class="h-4 w-4" />
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-xs text-slate-500 sm:px-6">
                    <p>
                        Showing {{ $vehicleservice->firstItem() ?? 0 }}–{{ $vehicleservice->lastItem() ?? 0 }}
                        of {{ $vehicleservice->total() }} vehicles
                    </p>
                    {{ $vehicleservice->links() }}
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <x-icon name="truck" class="mx-auto h-7 w-7 text-slate-400" />
                    <p class="mt-3 text-sm font-medium text-slate-700">No vehicles match your filters</p>
                    <a href="{{ route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="mt-2 inline-flex text-sm font-medium text-amber-700 hover:text-amber-800">
                        Clear filters
                    </a>
                </div>
            @endif
        </section>
    </section>
@endsection
