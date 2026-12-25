@extends('layouts.app')

@section('title', 'Transport Drivers')
@section('description', 'Manage drivers assigned to transport teams.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Transport Drivers"
            description="Assign active factory drivers to transport teams."
        />

        <div class="surface-card mt-6 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Team members</h3>
                    <p class="mt-1 text-xs text-slate-500">Driver records are scoped to your factories.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <form method="GET" action="{{ route('role.transport-team-members.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="flex min-w-0 flex-1 items-center gap-2">
                        <label for="driver-search" class="sr-only">Search drivers</label>
                        <input id="driver-search" type="search" name="search" value="{{ request('search') }}"
                            class="form-input min-w-0 flex-1" placeholder="Search drivers">
                        <button type="submit" class="btn-secondary shrink-0">Search</button>
                        @if (request()->filled('search'))
                            <a class="text-sm font-medium text-slate-600 hover:text-slate-900"
                                href="{{ route('role.transport-team-members.index', ['roleSlug' => request()->route('roleSlug')]) }}">
                                Clear
                            </a>
                        @endif
                    </form>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                        {{ $transportteammemberservice->total() }} {{ \Illuminate\Support\Str::plural('driver', $transportteammemberservice->total()) }}
                    </span>
                    @can('create', \App\Models\TransportTeamMember::class)
                        <a class="btn-primary" href="{{ route('role.transport-team-members.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add driver
                        </a>
                    @endcan
                </div>
            </div>

            @if ($transportteammemberservice->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Driver</th>
                                <th class="px-5 py-3 font-medium">Driver ID</th>
                                <th class="px-5 py-3 font-medium">Team / Leader</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium text-right sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transportteammemberservice as $member)
                                @php($isActive = $member->status?->key === 'active')
                                @php($isInTransit = $isActive && $member->tripAssignments->isNotEmpty())
                                @php($statusLabel = $isInTransit ? 'In Transit' : ($member->status?->label ?? $member->status?->value ?? '—'))
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                                                <x-icon name="user-round" class="h-5 w-5" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-800">
                                                    {{ $member->name ?: ($member->factoryMembership?->user?->name ?? 'Unknown driver') }}
                                                </p>
                                                <p class="mt-1 truncate text-xs text-slate-500">
                                                    {{ $member->phone ?: ($member->factoryMembership?->user?->phone ?: 'No phone number') }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-700">
                                        DRV-{{ str_pad((string) $member->id, 4, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                                <x-icon name="users-round" class="h-4 w-4" />
                                            </span>
                                            <div>
                                                <p class="text-sm font-medium text-slate-700">
                                                    {{ $member->transportTeam?->name ?? 'Unknown team' }}
                                                </p>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    Leader: {{ $member->transportTeam?->leaderMembership?->user?->name ?? 'Not assigned' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-blue-50 text-blue-700' => $isInTransit,
                                            'bg-emerald-50 text-emerald-700' => $isActive && ! $isInTransit,
                                            'bg-slate-100 text-slate-600' => ! $isActive,
                                        ])>
                                            <span @class([
                                                'h-1.5 w-1.5 rounded-full',
                                                'bg-blue-500' => $isInTransit,
                                                'bg-emerald-500' => $isActive && ! $isInTransit,
                                                'bg-slate-400' => ! $isActive,
                                            ])></span>
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center justify-end gap-2">
                                            @can('update', $member)
                                                <a class="icon-button" href="{{ route('role.transport-team-members.edit', [
                                                    'roleSlug' => request()->route('roleSlug'),
                                                    'id' => $member->id,
                                                ]) }}" aria-label="Edit transport driver">
                                                    <x-icon name="pencil" class="h-4 w-4" />
                                                </a>
                                            @endcan
                                            @can('delete', $member)
                                                <x-crud.delete-button
                                                    :action="route('role.transport-team-members.destroy', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'id' => $member->id,
                                                    ])"
                                                    title="Remove transport driver?"
                                                    :message="'Remove ' . ($member->factoryMembership?->user?->name ?? 'this driver') . ' from the team?'"
                                                    aria-label="Remove transport driver"
                                                />
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $transportteammemberservice->links() }}</div>
            @else
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <x-icon name="users" class="h-6 w-6" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-800">No drivers assigned to transport teams</p>
                    <p class="mt-1 text-sm text-slate-500">Add a driver to keep your transport team information up to date.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
