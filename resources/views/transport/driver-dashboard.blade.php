@extends('layouts.app')

@section('title', 'Driver Dashboard')
@section('description', 'My assignments, delivery history and assigned vehicle.')

@section('content')
    @php
        $vehicleCount = $vehicleAssignments->count();
        $myVehicleValue = match ($vehicleCount) {
            0 => 'Not assigned',
            1 => $vehicleAssignments->first()->vehicle?->registration_number ?? 'Assigned',
            default => $vehicleCount . ' assigned',
        };
        $assignedVehicle = $vehicleAssignments->first()?->vehicle;
        $myVehicleUrl = $assignedVehicle
            ? route('role.my-vehicle.show', [
                'roleSlug' => $roleSlugs[$activeRole->id],
                'id' => $assignedVehicle->getKey(),
            ])
            : null;
    @endphp

    <section aria-labelledby="driver-dashboard-heading">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
                <h2 id="driver-dashboard-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Welcome, {{ auth()->user()->name ?: 'Driver' }}
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    View your assignments, deliveries and assigned vehicle.
                </p>
            </div>

            @if ($membership)
                @if ($membership && $membership->status === \App\Models\FactoryMembership::STATUS_ACTIVE)
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Access Approved
                    </span>
                @elseif ($membership->status === \App\Models\FactoryMembership::STATUS_PENDING)
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-700">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        Approval Pending
                    </span>
                @else
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700">
                        <span class="h-2 w-2 rounded-full bg-red-500"></span>
                        Access Rejected
                    </span>
                @endif
            @endif
        </div>

        @if (!$membership && $joinRequest?->status === \App\Models\FactoryJoinRequest::STATUS_PENDING)
            <div class="surface-card px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                    <x-icon name="user-round-clock" class="h-5 w-5" />
                </span>
                <h3 class="mt-3 text-base font-semibold text-slate-900">Factory application pending</h3>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    Your application to {{ $factory?->name ?? 'the factory' }} is waiting for approval.
                </p>
                <form
                    action="{{ route('role.factory-join-requests.cancel', [
                        'roleSlug' => $roleSlugs[$activeRole->id],
                        'id' => $joinRequest->id,
                    ]) }}"
                    method="POST" class="mt-5">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50"
                        onclick="return confirm('Cancel this factory application?')">
                        Cancel application
                    </button>
                </form>
            </div>
        @elseif (!$membership && $joinRequest?->status === \App\Models\FactoryJoinRequest::STATUS_REJECTED)
            <div class="surface-card px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-red-50 text-red-700">
                    <x-icon name="circle-x" class="h-5 w-5" />
                </span>
                <h3 class="mt-3 text-base font-semibold text-slate-900">Factory application rejected</h3>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    {{ $joinRequest->rejection_reason ?: 'This factory rejected your application.' }}
                </p>
                @if ($availableFactories->where('id', '!=', $joinRequest->factory_id)->isNotEmpty())
                    <form
                        action="{{ route('role.factory-join-requests.store', [
                            'roleSlug' => $roleSlugs[$activeRole->id],
                        ]) }}"
                        method="POST"
                        class="mx-auto mt-5 flex max-w-md flex-col gap-3 sm:flex-row">
                        @csrf
                        <select name="factory_id" class="input-control flex-1" required>
                            <option value="">Select another factory</option>
                            @foreach ($availableFactories as $availableFactory)
                                @if ($availableFactory->id !== $joinRequest->factory_id)
                                    <option value="{{ $availableFactory->id }}">{{ $availableFactory->name }}</option>
                                @endif
                            @endforeach
                        </select>
                        <button type="submit" class="btn-primary whitespace-nowrap">
                            Apply to factory
                        </button>
                    </form>
                @else
                    <p class="mt-4 text-sm text-slate-500">No other active factories are available.</p>
                @endif
            </div>
        @elseif (!$factory)
            <div class="surface-card px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                    <x-icon name="building-2" class="h-6 w-6" />
                </span>
                <h3 class="mt-4 text-base font-semibold text-slate-900">Choose a factory</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                    Apply to an active factory to start your staff application.
                </p>
                @if ($availableFactories->isNotEmpty())
                    <form
                        action="{{ route('role.factory-join-requests.store', [
                            'roleSlug' => $roleSlugs[$activeRole->id],
                        ]) }}"
                        method="POST"
                        class="mx-auto mt-5 flex max-w-md flex-col gap-3 sm:flex-row">
                        @csrf
                        <select name="factory_id" class="input-control flex-1" required>
                            <option value="">Select a factory</option>
                            @foreach ($availableFactories as $availableFactory)
                                <option value="{{ $availableFactory->id }}">{{ $availableFactory->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-primary whitespace-nowrap">
                            Apply to factory
                        </button>
                    </form>
                @endif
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
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ([['My Assignments', '0', 'route', 'Current and upcoming trips', null], ['Delivery History', '0', 'clipboard-check', 'Completed delivery trips', null], ['My Vehicle', $myVehicleValue, 'truck', 'Your current vehicle', $myVehicleUrl]] as [$label, $value, $icon, $description, $url])
                        @if ($url)
                            <a href="{{ $url }}" class="surface-card p-5 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-500">
                        @else
                            <article class="surface-card p-5">
                        @endif
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                                    <p class="mt-3 truncate text-xl font-semibold tracking-tight text-slate-900" title="{{ $value }}">
                                        {{ $value }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $description }}</p>
                                </div>
                                <span
                                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                    <x-icon name="{{ $icon }}" class="h-5 w-5" />
                                </span>
                            </div>
                        @if ($url)
                            </a>
                        @else
                            </article>
                        @endif
                    @endforeach
                </div>

                <section class="surface-card mt-6" aria-labelledby="driver-workspace-heading">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h3 id="driver-workspace-heading" class="text-sm font-semibold text-slate-900">
                            Driver Workspace
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Assignment and delivery information
                        </p>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
                        @foreach ([['My Assignments', 'View current and upcoming transport assignments.', 'route', null], ['Delivery History', 'Review completed and previously delivered trips.', 'clipboard-check', null], ['My Vehicle', 'View the vehicle currently assigned to you.', 'truck', $myVehicleUrl]] as [$label, $description, $icon, $url])
                            @if ($url)
                                <a href="{{ $url }}" class="rounded-xl border border-slate-200 p-4 transition hover:border-amber-200 hover:bg-amber-50/30 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-500">
                            @else
                                <article class="rounded-xl border border-slate-200 p-4">
                            @endif
                                <span
                                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                    <x-icon name="{{ $icon }}" class="h-[18px] w-[18px]" />
                                </span>
                                <h4 class="mt-3 text-sm font-semibold text-slate-900">{{ $label }}</h4>
                                <p class="mt-1 text-xs leading-5 text-slate-500">{{ $description }}</p>
                                @if ($url)
                                    <span class="mt-3 inline-flex items-center gap-1 text-xs font-medium text-amber-700">
                                        View vehicle
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </span>
                                @endif
                            @if ($url)
                                </a>
                            @else
                                </article>
                            @endif
                        @endforeach
                    </div>
                </section>
            @else
                <div class="surface-card px-6 py-12 text-center">
                    <span
                        class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                        <x-icon name="user-round-clock" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Driver access is not active</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Driving assignments will be available after your factory membership is approved.
                    </p>
                </div>
            @endif
        @endif
    </section>
@endsection
