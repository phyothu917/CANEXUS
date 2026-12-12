@extends('layouts.app')

@section('title', 'Transport Team Details')
@section('description', 'Team information, members, and service areas.')

@section('content')
    @php
        $data->loadMissing([
            'factory',
            'leaderMembership.user',
            'status',
            'members.factoryMembership.user',
            'members.vehicle',
            'members.status',
            'areas.township',
            'areas.status',
            'tripAssignments.status',
        ]);
        $isActive = $data->status?->key === 'active';
    @endphp

    <section>
        <x-crud.page-heading
            title="Transport Team Details"
            description="Review this team's factory assignment, leader, members, and service areas."
            :back-url="route('role.transport-teams.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to teams"
        />

        <section class="surface-card mt-6 overflow-hidden" aria-labelledby="team-details-heading">
            <div class="flex flex-wrap items-center justify-between gap-5 bg-gradient-to-r from-emerald-50 via-white to-white p-5 sm:p-6">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100">
                        <x-icon name="users-round" class="h-7 w-7" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="team-details-heading" class="truncate text-xl font-semibold tracking-tight text-slate-900">
                            {{ $data->name }}
                        </h2>
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-600">
                            <x-icon name="building-2" class="h-4 w-4 text-slate-400" />
                            {{ $data->factory?->name ?? 'Factory unavailable' }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span @class([
                        'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold',
                        'bg-emerald-100 text-emerald-800' => $isActive,
                        'bg-slate-100 text-slate-700' => ! $isActive,
                    ])>
                        <span @class([
                            'h-1.5 w-1.5 rounded-full',
                            'bg-emerald-500' => $isActive,
                            'bg-slate-400' => ! $isActive,
                        ])></span>
                        {{ $data->status?->label ?? $data->status?->value ?? 'Unknown' }}
                    </span>
                    @can('update', $data)
                        <a class="btn-secondary" href="{{ route('role.transport-teams.edit', [
                            'roleSlug' => request()->route('roleSlug'),
                            'id' => $data->id,
                        ]) }}">
                            <x-icon name="pencil" class="h-4 w-4" />
                            Edit team
                        </a>
                    @endcan
                </div>
            </div>

            <div class="grid divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <article class="flex items-center gap-3 p-5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <x-icon name="user-round" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Team members</p>
                        <p class="mt-1 text-lg font-semibold text-slate-900">{{ $data->members->count() }}</p>
                    </div>
                </article>
                <article class="flex items-center gap-3 p-5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <x-icon name="map-pin" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Service areas</p>
                        <p class="mt-1 text-lg font-semibold text-slate-900">{{ $data->areas->count() }}</p>
                    </div>
                </article>
                <article class="flex items-center gap-3 p-5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                        <x-icon name="truck" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Trip assignments</p>
                        <p class="mt-1 text-lg font-semibold text-slate-900">{{ $data->tripAssignments->count() }}</p>
                    </div>
                </article>
            </div>
        </section>

        <section class="surface-card mt-4 p-5 sm:p-6" aria-labelledby="team-information-heading">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                    <x-icon name="clipboard-list" class="h-4 w-4" />
                </span>
                <div>
                    <h3 id="team-information-heading" class="text-sm font-semibold text-slate-900">Team information</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Leadership and team description</p>
                </div>
            </div>
            <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Team leader</dt>
                    <dd class="mt-2 flex items-center gap-2 text-sm font-semibold text-slate-800">
                        <x-icon name="user-round" class="h-4 w-4 text-slate-400" />
                        {{ $data->leaderMembership?->user?->name ?? 'Not assigned' }}
                    </dd>
                    @if ($data->leaderMembership?->user?->email)
                        <dd class="mt-1 pl-6 text-xs text-slate-500">{{ $data->leaderMembership->user->email }}</dd>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Description</dt>
                    <dd class="mt-2 text-sm leading-6 text-slate-700">
                        {{ $data->description ?: 'No description provided.' }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="surface-card mt-4 overflow-hidden" aria-labelledby="team-areas-heading">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                        <x-icon name="map-pin" class="h-4 w-4" />
                    </span>
                    <div>
                        <h3 id="team-areas-heading" class="text-sm font-semibold text-slate-900">Service areas</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Townships covered by this team</p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                    {{ $data->areas->count() }}
                </span>
            </div>
            @if ($data->areas->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[38rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Township</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($data->areas as $area)
                                @php($areaIsActive = $area->status?->key === 'active')
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                                                <x-icon name="map-pin" class="h-4 w-4" />
                                            </span>
                                            <span class="text-sm font-medium text-slate-700">
                                                {{ $area->township?->name ?? 'Township unavailable' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $areaIsActive,
                                            'bg-slate-100 text-slate-600' => ! $areaIsActive,
                                        ])>
                                            <span @class([
                                                'h-1.5 w-1.5 rounded-full',
                                                'bg-emerald-500' => $areaIsActive,
                                                'bg-slate-400' => ! $areaIsActive,
                                            ])></span>
                                            {{ $area->status?->label ?? $area->status?->value ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">{{ $area->notes ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <x-icon name="map-pin" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-700">No service areas assigned</p>
                    <p class="mt-1 text-sm text-slate-500">Service areas will appear here when added to this team.</p>
                </div>
            @endif
        </section>

        <section class="surface-card mt-4 overflow-hidden" aria-labelledby="team-members-heading">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                        <x-icon name="users-round" class="h-4 w-4" />
                    </span>
                    <div>
                        <h3 id="team-members-heading" class="text-sm font-semibold text-slate-900">Team members</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Drivers assigned to this team</p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                    {{ $data->members->count() }}
                </span>
            </div>
            @if ($data->members->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[42rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Driver</th>
                                <th class="px-5 py-3 font-medium">Vehicle</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($data->members as $member)
                                @php($memberIsActive = $member->status?->key === 'active')
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                                                <x-icon name="user-round" class="h-4 w-4" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-800">
                                                    {{ $member->factoryMembership?->user?->name ?? 'Driver unavailable' }}
                                                </p>
                                                <p class="mt-0.5 truncate text-xs text-slate-500">
                                                    {{ $member->factoryMembership?->user?->email ?? '' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($member->vehicle)
                                            <span class="inline-flex items-center gap-2 rounded-lg bg-slate-100 px-2.5 py-1.5 text-sm font-medium text-slate-700">
                                                <x-icon name="truck" class="h-4 w-4 text-slate-500" />
                                                {{ $member->vehicle->registration_number }}
                                            </span>
                                        @else
                                            <span class="text-sm text-slate-400">Not assigned</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $memberIsActive,
                                            'bg-slate-100 text-slate-600' => ! $memberIsActive,
                                        ])>
                                            <span @class([
                                                'h-1.5 w-1.5 rounded-full',
                                                'bg-emerald-500' => $memberIsActive,
                                                'bg-slate-400' => ! $memberIsActive,
                                            ])></span>
                                            {{ $member->status?->label ?? $member->status?->value ?? '—' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <x-icon name="users-round" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-700">No team members assigned</p>
                    <p class="mt-1 text-sm text-slate-500">Driver assignments will appear here when added.</p>
                </div>
            @endif
        </section>
    </section>
@endsection
