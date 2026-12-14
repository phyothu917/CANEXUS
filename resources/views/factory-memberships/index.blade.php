@extends('layouts.app')

@section('title', 'Staff Members')
@section('description', 'View staff members approved for your factory.')

@section('content')
    @php
        $factory = auth()->user()?->factory;
        $search = trim((string) request('search', ''));

        $memberships = $factory
            ? \App\Models\FactoryMembership::query()
                ->with([
                    'user.role',
                ])
                ->where('factory_id', $factory->id)
                ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE)
                ->when($search !== '', function ($query) use ($search) {
                    foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $term) {
                        $like = '%' . $term . '%';
                        $query->whereHas('user', function ($userQuery) use ($like) {
                            $userQuery->where(function ($searchQuery) use ($like) {
                                $searchQuery
                                    ->where('first_name', 'like', $like)
                                    ->orWhere('middle_name', 'like', $like)
                                    ->orWhere('last_name', 'like', $like)
                                    ->orWhere('email', 'like', $like)
                                    ->orWhere('phone', 'like', $like);
                            });
                        });
                    }
                })
                ->latest()
                ->get()
            : collect();
    @endphp

    <section aria-labelledby="staff-members-heading">
        <div class="mb-7">
            <p class="text-sm text-slate-500">
                {{ now()->format('l, F j, Y') }}
            </p>

            <h2 id="staff-members-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Staff Members
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Approved staff currently assigned to {{ $factory?->name ?? 'your factory' }}.
            </p>
        </div>

        <div class="surface-card">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold text-slate-900">Factory Staff</h3>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $memberships->count() }} active {{ $memberships->count() === 1 ? 'member' : 'members' }}
                </p>
                <form method="GET" action="{{ route('role.factory-memberships.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="mt-4 flex min-w-0 items-center gap-2">
                    <label for="staff-search" class="sr-only">Search staff members</label>
                    <input id="staff-search" type="search" name="search" value="{{ $search }}"
                        class="form-input min-w-0 flex-1" placeholder="Search staff by name, email, or phone">
                    <button type="submit" class="btn-secondary shrink-0">Search</button>
                    @if ($search !== '')
                        <a class="shrink-0 text-sm font-medium text-slate-600 hover:text-slate-900"
                            href="{{ route('role.factory-memberships.index', ['roleSlug' => request()->route('roleSlug')]) }}">
                            Clear
                        </a>
                    @endif
                </form>
            </div>

            @if ($memberships->isEmpty())
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">No staff members yet</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Approved staff join requests will appear here.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th scope="col" class="px-5 py-3 font-medium sm:px-6">Staff Member</th>
                                <th scope="col" class="px-5 py-3 font-medium">Role</th>
                                <th scope="col" class="px-5 py-3 font-medium">Contact</th>
                                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                                <th scope="col" class="px-5 py-3 font-medium sm:px-6">Approved On</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($memberships as $membership)
                                @php
                                    $staff = $membership->user;
                                    $staffName = $staff ? trim(implode(' ', array_filter([
                                        $staff->first_name,
                                        $staff->middle_name,
                                        $staff->last_name,
                                    ]))) : 'Unknown user';

                                    $joinRequest = $staff
                                        ? \App\Models\FactoryJoinRequest::query()
                                            ->where('factory_id', $factory->id)
                                            ->where('user_id', $staff->id)
                                            ->where('status', \App\Models\FactoryJoinRequest::STATUS_APPROVED)
                                            ->latest()
                                            ->first()
                                        : null;
                                @endphp

                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="text-sm font-medium text-slate-800">{{ $staffName ?: 'Unknown user' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $staff?->email ?? 'No email available' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="text-sm text-slate-700">
                                            {{ $joinRequest?->requestedRole?->name
                                                ? str_replace('_', ' ', $joinRequest->requestedRole->name)
                                                : 'Staff' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">
                                        {{ $staff?->phone ?: 'No phone available' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                            Active
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700 sm:px-6">
                                        {{ $membership->created_at?->format('M d, Y') ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection