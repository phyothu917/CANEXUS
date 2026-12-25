@extends('layouts.app')

@section('title', 'Vehicle Details')
@section('description', 'Vehicle information, availability, and assignment history.')

@section('content')
    <section>
        <x-crud.page-heading
            :title="$isDriverVehiclePage ? 'My Vehicle' : 'Vehicle Details'"
            :description="$isDriverVehiclePage
                ? 'Vehicle information and your recent assignments.'
                : 'Registration, availability, and recent assignments.'"
            :back-url="$isDriverVehiclePage
                ? route('role.dashboard', ['roleSlug' => request()->route('roleSlug')])
                : route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')])"
            :back-label="$isDriverVehiclePage ? 'Back to dashboard' : 'Back to vehicles'"
        />

        <section class="surface-card mt-6 flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6"
            aria-labelledby="vehicle-summary-heading">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <x-icon name="truck" class="h-7 w-7" />
                </span>
                <div>
                    <h2 id="vehicle-summary-heading" class="text-lg font-semibold text-slate-900">
                        {{ $data->registration_number }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $data->vehicle_type }} · {{ $data->capacity_tons }} tons
                    </p>
                    <p class="mt-1 text-xs text-slate-500">{{ $data->factory?->name ?? 'Factory unavailable' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                @unless ($isDriverVehiclePage)
                    @can('update', $data)
                        <a class="btn-secondary" href="{{ route('role.vehicles.edit', [
                            'roleSlug' => request()->route('roleSlug'),
                            'id' => $data->id,
                        ]) }}">
                            Edit vehicle
                        </a>
                    @endcan
                @endunless
                <span @class([
                    'inline-flex rounded-full px-3 py-1.5 text-xs font-semibold',
                    'bg-emerald-100 text-emerald-800' => $availability === 'Available',
                    'bg-blue-100 text-blue-800' => $availability === 'In Transit',
                    'bg-amber-100 text-amber-800' => $availability === 'Unavailable',
                ])>
                    {{ $availability }}
                </span>
            </div>
        </section>

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <section class="surface-card p-5 sm:p-6" aria-labelledby="vehicle-information-heading">
                <h3 id="vehicle-information-heading" class="text-sm font-semibold text-slate-900">Vehicle information</h3>
                <dl class="mt-5 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-slate-500">Registration number</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $data->registration_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Vehicle type</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $data->vehicle_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Maximum carrying capacity</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $data->capacity_tons }} tons</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Registered date</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $data->created_at?->format('d M Y') ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Vehicle status</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $data->status?->label ?? $data->status?->value ?? '—' }}
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">Description</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $data->description ?: 'No description provided' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="surface-card p-5 sm:p-6" aria-labelledby="current-assignment-heading">
                <h3 id="current-assignment-heading" class="text-sm font-semibold text-slate-900">Current assignment</h3>
                @if ($currentAssignment)
                    <dl class="mt-5 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500">Trip number</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">#{{ $currentAssignment->trip_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Request number</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">
                                {{ $currentAssignment->supplyRequest?->request_number ?? '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Assigned driver</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $currentDriver?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Trip quantity</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">
                                {{ number_format((float) $currentAssignment->planned_tonnage, 2) }} tons
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Scheduled</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">
                                {{ $currentAssignment->scheduled_at?->format('d M Y') ?? 'Not scheduled' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Trip status</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">
                                {{ $currentAssignment->status?->label ?? $currentAssignment->status?->value ?? '—' }}
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-5 text-sm text-slate-500">There is no active trip assignment for this vehicle.</p>
                    @if ($currentDriver)
                        <p class="mt-2 text-sm text-slate-700">Assigned driver: {{ $currentDriver->name }}</p>
                    @endif
                @endif
            </section>
        </div>

        <section class="surface-card mt-4 p-5 sm:p-6" aria-labelledby="vehicle-status-heading">
            <h3 id="vehicle-status-heading" class="text-sm font-semibold text-slate-900">Availability and status</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-slate-500">Current availability</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $availability }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Vehicle status</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $data->status?->label ?? $data->status?->value ?? '—' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Last updated</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $data->updated_at?->format('d M Y') ?? '—' }}</p>
                </div>
            </div>
            <p class="mt-4 text-xs text-slate-500">
                Maintenance dates and service records are not tracked by the current vehicle data.
            </p>
        </section>

        <section class="surface-card mt-4 overflow-hidden" aria-labelledby="assignment-history-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 id="assignment-history-heading" class="text-sm font-semibold text-slate-900">Recent assignment history</h3>
            </div>
            @if ($assignmentHistory->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[46rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Trip</th>
                                <th class="px-5 py-3 font-medium">Request</th>
                                <th class="px-5 py-3 font-medium">Driver</th>
                                <th class="px-5 py-3 font-medium">Trip quantity</th>
                                <th class="px-5 py-3 font-medium">Date</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($assignmentHistory as $assignment)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-slate-800 sm:px-6">
                                        #{{ $assignment->trip_number }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                        {{ $assignment->supplyRequest?->request_number ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $assignment->driverTeamMember?->factoryMembership?->user?->name ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                        {{ number_format((float) $assignment->planned_tonnage, 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                        {{ ($assignment->scheduled_at ?? $assignment->created_at)?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $assignment->status?->label ?? $assignment->status?->value ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="px-6 py-10 text-center text-sm text-slate-500">No assignment history for this vehicle.</p>
            @endif
        </section>
    </section>
@endsection
