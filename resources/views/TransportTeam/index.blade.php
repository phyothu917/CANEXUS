@extends('layouts.app')

@section('title', 'Transport Teams')
@section('description', 'Manage transport teams for your factories.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Transport Teams"
            description="View transport teams and their factory assignments."
        />

        <div class="surface-card mt-6 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Teams</h3>
                    <p class="mt-1 text-xs text-slate-500">Teams available to your factory access.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @unless (\App\Services\TransportManagementService::isTransportLeader(auth()->user()))
                        <form method="GET" action="{{ route('role.transport-teams.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="flex min-w-0 flex-1 items-center gap-2">
                            <label for="team-search" class="sr-only">Search teams</label>
                            <input id="team-search" type="search" name="search" value="{{ request('search') }}"
                                class="form-input min-w-0 flex-1" placeholder="Search teams">
                            <button type="submit" class="btn-secondary shrink-0">Search</button>
                            @if (request()->filled('search'))
                                <a class="text-sm font-medium text-slate-600 hover:text-slate-900"
                                    href="{{ route('role.transport-teams.index', ['roleSlug' => request()->route('roleSlug')]) }}">
                                    Clear
                                </a>
                            @endif
                        </form>
                    @endunless
                    @can('create', \App\Models\TransportTeam::class)
                        <a class="btn-primary" href="{{ route('role.transport-teams.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add team
                        </a>
                    @endcan
                </div>
            </div>

            @if ($transportteamservice->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium">Team ID</th>
                                <th class="px-5 py-3 font-medium sm:px-6">Transport team</th>
                                <th class="px-5 py-3 font-medium">Drivers</th>
                                <th class="px-5 py-3 font-medium">Team leader</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Created date</th>
                                @unless (\App\Services\TransportManagementService::isTransportLeader(auth()->user()))
                                    <th class="px-5 py-3 text-right font-medium sm:px-6">Actions</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transportteamservice as $team)
                                <tr class="transition-colors hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-700">
                                        TEAM-{{ str_pad((string) $team->id, 4, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                                <x-icon name="users-round" class="h-5 w-5" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ $team->name }}</p>
                                                <p class="mt-1 truncate text-xs text-slate-500">
                                                    {{ $team->description ?: 'No description' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                        {{ $team->members->count() }}
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $team->leaderMembership?->user?->name ?? 'Not assigned' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @php($isActive = $team->status?->key === 'active')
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
                                            {{ $team->status?->label ?? $team->status?->value ?? 'Unknown' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                        {{ $team->created_at?->format('d M Y') ?? '—' }}
                                    </td>
                                    @unless (\App\Services\TransportManagementService::isTransportLeader(auth()->user()))
                                        <td class="px-5 py-4 text-right sm:px-6">
                                            <div class="flex items-center justify-end gap-3">
                                                @can('view', $team)
                                                    <a class="icon-button"
                                                        href="{{ route('role.transport-teams.show', [
                                                            'roleSlug' => request()->route('roleSlug'),
                                                            'id' => $team->id,
                                                        ]) }}"
                                                        aria-label="View transport team">
                                                        <x-icon name="eye" class="h-4 w-4" />
                                                    </a>
                                                @endcan
                                                @can('update', $team)
                                                    <a class="icon-button"
                                                        href="{{ route('role.transport-teams.edit', [
                                                            'roleSlug' => request()->route('roleSlug'),
                                                            'id' => $team->id,
                                                        ]) }}"
                                                        aria-label="Edit transport team">
                                                        <x-icon name="pencil" class="h-4 w-4" />
                                                    </a>
                                                @endcan
                                                @can('delete', $team)
                                                    @if ($team->members->isEmpty() && $team->areas->isEmpty() && $team->tripAssignments->isEmpty())
                                                        <x-crud.delete-button
                                                            :action="route('role.transport-teams.destroy', [
                                                                'roleSlug' => request()->route('roleSlug'),
                                                                'id' => $team->id,
                                                            ])"
                                                            title="Delete transport team?"
                                                            :message="'Delete ' . $team->name . '? This action cannot be undone.'"
                                                            aria-label="Delete transport team"
                                                        />
                                                    @else
                                                        <button type="button" disabled
                                                            class="icon-button cursor-not-allowed text-slate-300"
                                                            aria-label="Cannot delete team with related records"
                                                            title="Remove team members, service areas, and trip assignments before deleting this team">
                                                            <x-icon name="trash-2" class="h-4 w-4" />
                                                        </button>
                                                    @endif
                                                @endcan
                                            </div>
                                        </td>
                                    @endunless
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $transportteamservice->links() }}</div>
            @else
                <div class="px-6 py-12 text-center">
                    <x-icon name="users-round" class="mx-auto h-7 w-7 text-slate-400" />
                    <p class="mt-3 text-sm font-medium text-slate-700">No transport teams yet</p>
                </div>
            @endif
        </div>
    </section>
@endsection
