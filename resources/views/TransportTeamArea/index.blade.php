@extends('layouts.app')

@section('title', 'Transport Service Areas')
@section('description', 'Manage townships covered by transport teams.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Transport Service Areas"
            description="Assign factory procurement townships to transport teams."
        />

        <div class="surface-card mt-6 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Service areas</h3>
                    <p class="mt-1 text-xs text-slate-500">Only townships configured for your factories are available.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <form method="GET" action="{{ route('role.transport-team-areas.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="flex min-w-0 flex-1 items-center gap-2">
                        <label for="service-area-search" class="sr-only">Search service areas</label>
                        <input id="service-area-search" type="search" name="search" value="{{ request('search') }}"
                            class="form-input min-w-0 flex-1" placeholder="Search service areas">
                        <button type="submit" class="btn-secondary shrink-0">Search</button>
                        @if (request()->filled('search'))
                            <a class="shrink-0 text-sm font-medium text-slate-600 hover:text-slate-900"
                                href="{{ route('role.transport-team-areas.index', ['roleSlug' => request()->route('roleSlug')]) }}">
                                Clear
                            </a>
                        @endif
                    </form>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                        {{ $transportteamareaservice->total() }} {{ \Illuminate\Support\Str::plural('area', $transportteamareaservice->total()) }}
                    </span>
                    @can('create', \App\Models\TransportTeamArea::class)
                        <a class="btn-primary" href="{{ route('role.transport-team-areas.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add area
                        </a>
                    @endcan
                </div>
            </div>

            @if ($transportteamareaservice->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Team</th>
                                <th class="px-5 py-3 font-medium">Township</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Notes</th>
                                <th class="px-5 py-3 font-medium text-right sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transportteamareaservice as $area)
                                @php($isActive = $area->status?->key === 'active')
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                                <x-icon name="users-round" class="h-4 w-4" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-800">
                                                    {{ $area->transportTeam?->name ?? 'Unknown team' }}
                                                </p>
                                                <p class="mt-0.5 text-xs text-slate-500">Transport team</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                                                <x-icon name="map-pin" class="h-4 w-4" />
                                            </span>
                                            <span class="text-sm font-medium text-slate-700">
                                                {{ $area->township?->name ?? 'Unknown township' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $isActive,
                                            'bg-slate-100 text-slate-600' => ! $isActive,
                                        ])>
                                            <span @class([
                                                'h-1.5 w-1.5 rounded-full',
                                                'bg-emerald-500' => $isActive,
                                                'bg-slate-400' => ! $isActive,
                                            ])></span>
                                        {{ $area->status?->label ?? $area->status?->value ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="max-w-xs truncate text-sm text-slate-600" title="{{ $area->notes }}">
                                            {{ $area->notes ?: '—' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center justify-end gap-2">
                                            @can('view', $area)
                                                <a class="icon-button"
                                                    href="{{ route('role.transport-team-areas.show', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'id' => $area->id,
                                                    ]) }}"
                                                    aria-label="View transport area">
                                                    <x-icon name="eye" class="h-4 w-4" />
                                                </a>
                                            @endcan
                                            @can('update', $area)
                                                <a class="icon-button" href="{{ route('role.transport-team-areas.edit', [
                                                    'roleSlug' => request()->route('roleSlug'),
                                                    'id' => $area->id,
                                                ]) }}" aria-label="Edit transport area">
                                                    <x-icon name="pencil" class="h-4 w-4" />
                                                </a>
                                            @endcan
                                            @can('delete', $area)
                                                <x-crud.delete-button
                                                    :action="route('role.transport-team-areas.destroy', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'id' => $area->id,
                                                    ])"
                                                    title="Delete transport area?"
                                                    :message="'Remove ' . ($area->township?->name ?? 'this township') . ' from the team?'"
                                                    aria-label="Delete transport area"
                                                />
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $transportteamareaservice->links() }}</div>
            @else
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <x-icon name="map-pin" class="h-6 w-6" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-800">No service areas configured</p>
                    <p class="mt-1 text-sm text-slate-500">Add a service area to define which townships the teams cover.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
