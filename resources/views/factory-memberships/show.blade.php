@extends('layouts.app')

@section('title', 'Staff Member Details')
@section('description', 'Review factory staff membership details.')

@section('content')
    @php
        $staff = $membership->user;
        $staffName = $staff
            ? trim(implode(' ', array_filter([
                $staff->first_name,
                $staff->middle_name,
                $staff->last_name,
            ])))
            : 'Unknown user';
        $initial = strtoupper(substr($staffName ?: 'U', 0, 1));
        $profileImage = $staff?->profileImage();
        $approvedAt = $joinRequest?->reviewed_at ?? $membership->created_at;
        $roleName = $joinRequest?->requestedRole?->name ?? $staff?->role?->name;
        $isActive = $membership->status === \App\Models\FactoryMembership::STATUS_ACTIVE;
    @endphp

    <section>
        <x-crud.page-heading
            title="Staff Member Details"
            description="Review this factory staff member's information and membership."
            :back-url="route('role.factory-memberships.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to staff members"
        />

        <section class="surface-card mt-6 overflow-hidden" aria-labelledby="staff-details-heading">
            <div class="flex flex-wrap items-center justify-between gap-5 bg-gradient-to-r from-amber-50 via-white to-white p-5 sm:p-6">
                <div class="flex min-w-0 items-center gap-4">
                    @if ($profileImage && $staff)
                        <img src="{{ route('role.factory-memberships.profile-image', [
                            'roleSlug' => request()->route('roleSlug'),
                            'user' => $staff->id,
                        ]) }}?v={{ sha1($profileImage->url) }}" alt="{{ $staffName }} profile photo"
                            class="h-14 w-14 shrink-0 rounded-full object-cover ring-2 ring-white shadow-sm">
                    @else
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-amber-100 text-lg font-semibold text-amber-800 ring-2 ring-white shadow-sm">
                            {{ $initial }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <h2 id="staff-details-heading" class="truncate text-xl font-semibold tracking-tight text-slate-900">
                            {{ $staffName }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $roleName ? \Illuminate\Support\Str::headline($roleName) : 'Staff' }}
                        </p>
                    </div>
                </div>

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
                    {{ ucfirst($membership->status) }}
                </span>
            </div>

            <dl class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Email</dt>
                    <dd class="mt-2 break-all text-sm font-semibold text-slate-800">
                        {{ $staff?->email ?? 'No email available' }}
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Phone</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $staff?->phone ?: 'No phone available' }}
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Role</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $roleName ? \Illuminate\Support\Str::headline($roleName) : 'Staff' }}
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                    <dt class="text-xs font-medium text-slate-500">Member since</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $membership->created_at?->format('M d, Y') ?? '—' }}
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-4 sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500">Approved on</dt>
                    <dd class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $approvedAt?->format('M d, Y g:i A') ?? '—' }}
                    </dd>
                </div>
            </dl>
        </section>
    </section>
@endsection
