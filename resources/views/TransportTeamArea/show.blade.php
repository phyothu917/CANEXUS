@extends('layouts.app')

@section('title', 'Transport Area Details')
@section('description', 'View the transport team and township assignment.')

@section('content')
    @php
        $area = $data;
        $area->loadMissing([
            'transportTeam.factory',
            'transportTeam.status',
            'township.district.region',
            'status',
        ]);
        $isActive = $area->status?->key === 'active';
    @endphp

    <section>
        <x-crud.page-heading
            title="Transport Area Details"
            description="Review this transport team's township assignment."
            :back-url="route('role.transport-team-areas.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to service areas"
        />

        <section class="surface-card mt-6 overflow-hidden" aria-labelledby="area-details-heading">
            <div class="flex flex-wrap items-center justify-between gap-5 bg-gradient-to-r from-sky-50 via-white to-white p-5 sm:p-6">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white text-sky-700 shadow-sm ring-1 ring-sky-100">
                        <x-icon name="map-pin" class="h-7 w-7" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="area-details-heading" class="truncate text-xl font-semibold tracking-tight text-slate-900">
                            {{ $area->township?->name ?? 'Unknown township' }}
                        </h2>
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-600">
                            <x-icon name="users-round" class="h-4 w-4 text-slate-400" />
                            {{ $area->transportTeam?->name ?? 'Unknown team' }}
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
                        {{ $area->status?->label ?? $area->status?->value ?? 'Unknown' }}
                    </span>
                    @can('update', $area)
                        <a class="btn-secondary"
                            href="{{ route('role.transport-team-areas.edit', [
                                'roleSlug' => request()->route('roleSlug'),
                                'id' => $area->id,
                            ]) }}">
                            <x-icon name="pencil" class="h-4 w-4" />
                            Edit area
                        </a>
                    @endcan
                </div>
            </div>

            <dl class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Transport team</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $area->transportTeam?->name ?? 'Unknown team' }}
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Factory</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $area->transportTeam?->factory?->name ?? 'Factory unavailable' }}
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Township</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $area->township?->name ?? 'Unknown township' }}
                    </dd>
                    @if ($area->township?->name_local)
                        <dd class="mt-1 text-xs text-slate-500">{{ $area->township->name_local }}</dd>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">District / Region</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $area->township?->district?->name ?? 'District unavailable' }}
                        @if ($area->township?->district?->region)
                            / {{ $area->township->district->region->name }}
                        @endif
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4 sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500">Notes</dt>
                    <dd class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ $area->notes ?: 'No notes provided.' }}
                    </dd>
                </div>
            </dl>
        </section>
    </section>
@endsection
