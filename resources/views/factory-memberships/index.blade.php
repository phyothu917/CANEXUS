@extends('layouts.app')

@section('title', 'Staff Members')
@section('description', 'View staff memberships for your factory.')

@section('content')
    @php
        $members = $factorymembershipservice;
    @endphp

    <style>
        @keyframes staff-row-enter {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .staff-row-enter {
            animation: staff-row-enter 280ms ease-out both;
        }

        @media (prefers-reduced-motion: reduce) {
            .staff-row-enter {
                animation: none;
            }
        }
    </style>

    <section aria-labelledby="staff-members-heading">
        <div class="mb-7">
            <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
            <h2 id="staff-members-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Staff Members
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                Staff membership records for {{ $factory?->name ?? 'your factory' }}.
            </p>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="px-5 py-5 sm:px-6">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="text-sm font-bold text-[#1E293B]">Factory Staff</h3>
                    <span class="rounded-full border border-emerald-200/80 bg-emerald-50/70 px-2.5 py-0.5 text-[11px] font-semibold text-[#15803D]">
                        {{ number_format($activeMemberCount) }} Active Members
                    </span>
                </div>

                <form method="GET"
                    action="{{ route('role.factory-memberships.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="mt-4 flex flex-wrap items-center gap-2.5">
                    <label for="staff-search" class="sr-only">Search staff by name, email, or phone</label>
                    <div class="relative min-w-[240px] flex-1">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
                        <input id="staff-search" type="search" name="search" value="{{ $search }}"
                            class="w-full rounded-xl border border-[#E5DEC9] bg-white py-2 pl-9 pr-8 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none"
                            placeholder="Search staff by name, email, or phone...">
                    </div>

                    <label for="staff-role" class="sr-only">Filter by role</label>
                    <div class="relative w-full shrink-0 sm:w-auto sm:min-w-[175px]">
                        <select id="staff-role" name="role"
                            class="w-full appearance-none rounded-xl border border-[#E5DEC9] bg-white px-3 py-2 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="">All Roles</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) request('role') === (string) $role->id)>
                                    {{ \Illuminate\Support\Str::headline($role->name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <label for="staff-status" class="sr-only">Filter by status</label>
                    <div class="relative w-full shrink-0 sm:w-auto sm:min-w-[175px]">
                        <select id="staff-status" name="status"
                            class="w-full appearance-none rounded-xl border border-[#E5DEC9] bg-white px-3 py-2 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="">All Statuses</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>

                    <label for="staff-sort" class="sr-only">Sort staff members</label>
                    <div class="relative w-full shrink-0 sm:w-auto sm:min-w-[195px]">
                        <select id="staff-sort" name="sort"
                            class="w-full appearance-none rounded-xl border border-[#E5DEC9] bg-white px-3 py-2 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="newest" @selected($sort === 'newest')>Sort: Newest Approved</option>
                            <option value="oldest" @selected($sort === 'oldest')>Sort: Oldest Approved</option>
                            <option value="name_asc" @selected($sort === 'name_asc')>Sort: Name (A–Z)</option>
                        </select>
                    </div>

                    <button type="submit"
                        class="btn-primary min-h-0 shrink-0 rounded-xl px-4 py-2 text-xs font-semibold">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
                        Search
                    </button>

                    @if (request()->hasAny(['search', 'role', 'status', 'sort']))
                        <a href="{{ route('role.factory-memberships.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="inline-flex shrink-0 items-center rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:bg-[#F9F7F3]">
                            Clear Filters
                        </a>
                    @endif
                </form>

                <div class="mt-2 flex flex-wrap items-center justify-end gap-2 text-[11px] text-slate-500">
                    <span>Showing {{ $members->count() }} of {{ $total_count ?? $members->count() }} staff members</span>
                </div>
            </div>

            @if ($members->isEmpty())
                <div class="border-t border-[#E9E3D5] px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">No staff members match these filters</p>
                    <p class="mt-1 text-xs text-slate-500">Adjust your search or filters to see other factory staff.</p>
                </div>
            @else
                <div class="w-full min-w-0 overflow-x-auto border-t border-slate-100">
                    <table class="w-full min-w-[50rem] border-collapse text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th scope="col" class="px-5 py-3 font-medium sm:px-6">Staff Member</th>
                                <th scope="col" class="px-5 py-3 font-medium">Role</th>
                                <th scope="col" class="px-5 py-3 font-medium">Contact / Phone</th>
                                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                                <th scope="col" class="px-5 py-3 font-medium">Approved On</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($members as $membership)
                                @php
                                    $staff = $membership->user;
                                    $staffName = $staff ? trim(implode(' ', array_filter([
                                        $staff->first_name,
                                        $staff->middle_name,
                                        $staff->last_name,
                                    ]))) : 'Unknown user';
                                    $initial = strtoupper(substr($staffName ?: 'U', 0, 1));
                                    $profileImage = $staff?->profileImage();
                                    $isActive = $membership->status === \App\Models\FactoryMembership::STATUS_ACTIVE;
                                    $joinRequest = $staff?->factoryJoinRequests->first();
                                    $approvedAt = $joinRequest?->reviewed_at ?? $membership->created_at;
                                @endphp

                                <tr class="staff-row-enter group transition-colors duration-200 hover:bg-slate-50/70 motion-reduce:transition-none"
                                    style="animation-delay: {{ min($loop->index * 35, 280) }}ms">
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            @if ($profileImage)
                                                <img src="{{ route('role.factory-memberships.profile-image', [
                                                    'roleSlug' => request()->route('roleSlug'),
                                                    'user' => $staff->id,
                                                ]) }}?v={{ sha1($profileImage->url) }}" alt="{{ $staffName }} profile photo"
                                                    class="h-9 w-9 shrink-0 rounded-full object-cover ring-1 ring-amber-100 transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                                            @else
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs font-semibold text-amber-800 transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                                                    {{ $initial }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-slate-800">{{ $staffName ?: 'Unknown user' }}</p>
                                                <p class="truncate text-xs text-slate-500">{{ $staff?->email ?? 'No email available' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="text-sm font-medium capitalize text-slate-700">
                                        {{ $joinRequest?->requestedRole?->name
                                            ? \Illuminate\Support\Str::headline($joinRequest->requestedRole->name)
                                            : ($staff?->role?->name ? \Illuminate\Support\Str::headline($staff->role->name) : 'Staff') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">
                                        @if ($staff?->phone)
                                            <span class="tabular-nums">{{ $staff->phone }}</span>
                                        @else
                                            <span class="text-slate-500">No phone available</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $isActive,
                                            'bg-slate-100 text-slate-600' => ! $isActive,
                                        ])>
                                            {{ ucfirst($membership->status) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm text-slate-700">{{ $approvedAt?->format('M d, Y') ?? '—' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $approvedAt?->format('g:i A') ?? '' }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <a href="{{ route('role.factory-memberships.show', [
                                            'roleSlug' => request()->route('roleSlug'),
                                            'membership' => $membership->id,
                                        ]) }}"
                                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50 motion-reduce:transition-none">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($members->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $members->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
