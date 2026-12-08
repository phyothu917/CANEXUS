@extends('layouts.app')

@section('title', 'Factory Dashboard')
@section('description', 'An overview of your factory account and staff membership.')

@section('content')
    <section aria-labelledby="factory-dashboard-heading">

        {{-- Welcome Header --}}
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">
                    {{ now()->format('l, F j, Y') }}
                </p>

                <h2 id="factory-dashboard-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Welcome,
                    {{ $factory?->name ?? 'Factory Account' }}
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Here's an overview of your factory workspace.
                </p>
            </div>

            @if ($factory)
                @if ($factory->is_active)
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Active Factory
                    </span>
                @else
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700">
                        <span class="h-2 w-2 rounded-full bg-red-500"></span>
                        Inactive Factory
                    </span>
                @endif
            @endif
        </div>

        @if (!$factory)

            {{-- Missing Factory Profile --}}
            <div class="surface-card px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                    <x-icon name="building-2" class="h-6 w-6" />
                </span>

                <h3 class="mt-4 text-base font-semibold text-slate-900">
                    Factory profile not found
                </h3>

                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                    Your account does not currently have a factory profile.
                    Please contact the platform administrator for assistance.
                </p>
            </div>
        @else
            {{-- Factory Information --}}
            <div class="surface-card mb-6 p-5 sm:p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <x-icon name="building-2" class="h-6 w-6" />
                    </span>

                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                            Factory Profile
                        </p>

                        <h3 class="mt-1 text-lg font-semibold text-slate-900">
                            {{ $factory->name }}
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Factory ID: #{{ $factory->id }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Staff Statistics --}}
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">

                <article class="surface-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Approved Staff
                            </p>

                            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">
                                {{ number_format($factory->approved_members_count) }}
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Staff members approved to join
                            </p>
                        </div>

                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                            <x-icon name="users" class="h-5 w-5" />
                        </span>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Pending Requests
                            </p>

                            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">
                                {{ number_format($factory->pending_memberships_count) }}
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Staff requests awaiting review
                            </p>
                        </div>

                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-yellow-50 text-yellow-700">
                            <x-icon name="user-round-clock" class="h-5 w-5" />
                        </span>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Factory Status
                            </p>

                            <p class="mt-3 text-xl font-semibold tracking-tight text-slate-900">
                                {{ $factory->is_active ? 'Active' : 'Inactive' }}
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Current factory account status
                            </p>
                        </div>

                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-stone-100 text-stone-700">
                            <x-icon name="shield-check" class="h-5 w-5" />
                        </span>
                    </div>
                </article>

            </div>

            {{-- Recent Staff Memberships --}}
            <section class="surface-card mt-6" aria-labelledby="recent-memberships-heading">

                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h3 id="recent-memberships-heading" class="text-sm font-semibold text-slate-900">
                        Recent Staff Membership Requests
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        The latest staff membership activity for your factory
                    </p>
                </div>

                @if ($factory->memberships->isNotEmpty())

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[36rem] text-left">

                            <thead>
                                <tr class="table-heading border-b border-slate-100">
                                    <th scope="col" class="px-5 py-3 font-medium sm:px-6">
                                        Staff Member
                                    </th>

                                    <th scope="col" class="px-5 py-3 font-medium">
                                        Status
                                    </th>

                                    <th scope="col" class="px-5 py-3 font-medium text-right sm:px-6">
                                        Requested
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">

                                @foreach ($factory->memberships as $membership)
                                    <tr class="transition-colors hover:bg-slate-50/70">

                                        <td class="px-5 py-3.5 sm:px-6">
                                            <div class="flex items-center gap-3">

                                                <span
                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs font-semibold text-amber-800">
                                                    {{ strtoupper(substr($membership->user?->name ?? 'U', 0, 1)) }}
                                                </span>

                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-medium text-slate-800">
                                                        {{ $membership->user?->name ?? 'Unknown user' }}
                                                    </p>

                                                    <p class="truncate text-xs text-slate-500">
                                                        {{ $membership->user?->email ?? 'No email available' }}
                                                    </p>
                                                </div>

                                            </div>
                                        </td>

                                        <td class="px-5 py-3.5">
                                            @if ($membership->status === \App\Models\FactoryMembership::STATUS_APPROVED)
                                                <span
                                                    class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                                    Approved
                                                </span>
                                            @elseif ($membership->status === \App\Models\FactoryMembership::STATUS_PENDING)
                                                <span
                                                    class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                                    Pending
                                                </span>
                                            @elseif ($membership->status === \App\Models\FactoryMembership::STATUS_REJECTED)
                                                <span
                                                    class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                                    Rejected
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                                    {{ ucfirst($membership->status) }}
                                                </span>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm text-slate-500 sm:px-6">
                                            {{ $membership->created_at?->diffForHumans() ?? '—' }}
                                        </td>

                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-14 text-center">
                        <span
                            class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-stone-100 text-stone-600">
                            <x-icon name="users" class="h-5 w-5" />
                        </span>

                        <h4 class="mt-3 text-sm font-semibold text-slate-900">
                            No staff membership requests yet
                        </h4>

                        <p class="mt-1 text-sm text-slate-500">
                            Staff requests submitted to your factory will appear here.
                        </p>
                    </div>

                @endif

            </section>

        @endif

    </section>
@endsection
