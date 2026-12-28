@extends('layouts.app')

@section('title', 'Staff Applications')
@section('description', 'Review staff applications submitted to your factory.')

@section('content')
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

    <section aria-labelledby="staff-applications-heading">

        {{-- Page Header --}}
        <div class="mb-7">
            <p class="text-sm text-slate-500">
                {{ now()->format('l, F j, Y') }}
            </p>

            <h2 id="staff-applications-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Staff Applications
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Review and manage applications from staff who want to join your factory.
            </p>
        </div>

        {{-- Applications Table --}}
        <div class="surface-card">

            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold text-slate-900">
                    Factory Staff Applications
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                    Review pending applications and check previous decisions.
                </p>
                <form method="GET"
                    action="{{ route('role.factory-join-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="mt-4 flex flex-nowrap items-center gap-2.5 overflow-x-auto">
                    <label for="staff-application-search" class="sr-only">Search applicant by name, email, phone, or requested role</label>
                    <div class="relative min-w-[240px] flex-1">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
                        <input id="staff-application-search" type="search" name="search" value="{{ $search }}"
                            class="w-full rounded-xl border border-[#E5DEC9] bg-white py-2 pl-9 pr-8 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none"
                            placeholder="Search applicant, email, phone, or role...">
                    </div>

                    <label for="staff-application-role" class="sr-only">Filter by requested role</label>
                    <div class="relative w-[175px] shrink-0">
                        <select id="staff-application-role" name="role"
                            class="w-full appearance-none rounded-xl border border-[#E5DEC9] bg-white px-3 py-2 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="">All Roles</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) request('role') === (string) $role->id)>
                                    {{ \Illuminate\Support\Str::headline($role->name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <label for="staff-application-status" class="sr-only">Filter by application status</label>
                    <div class="relative w-[190px] shrink-0">
                        <select id="staff-application-status" name="status"
                            class="w-full appearance-none rounded-xl border border-[#E5DEC9] bg-white py-2 pl-3 pr-10 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="">All Statuses</option>
                            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                            <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                            <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                        </select>
                    </div>

                    <label for="staff-application-sort" class="sr-only">Sort applications</label>
                    <div class="relative w-[205px] shrink-0">
                        <select id="staff-application-sort" name="sort"
                            class="w-full appearance-none rounded-xl border border-[#E5DEC9] bg-white px-3 py-2 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="newest" @selected($sort === 'newest')>Sort: Newest Applied</option>
                            <option value="oldest" @selected($sort === 'oldest')>Sort: Oldest Applied</option>
                            <option value="reviewed_desc" @selected($sort === 'reviewed_desc')>Sort: Recently Reviewed</option>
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
                        <a href="{{ route('role.factory-join-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="inline-flex shrink-0 items-center rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:bg-[#F9F7F3]">
                            Clear Filters
                        </a>
                    @endif
                </form>
            </div>

            @if ($factoryjoinrequestservice->isNotEmpty())
                <div class="w-full min-w-0 overflow-x-auto border-t border-slate-100">
                    <table class="w-full min-w-[65rem] border-collapse text-left">

                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th scope="col" class="px-5 py-3 font-medium sm:px-6">
                                    Applicant
                                </th>

                                <th scope="col" class="px-5 py-3 font-medium">
                                    Requested Role
                                </th>

                                <th scope="col" class="px-5 py-3 font-medium">
                                    Applied
                                </th>

                                <th scope="col" class="px-5 py-3 font-medium">
                                    Status
                                </th>

                                <th scope="col" class="px-5 py-3 font-medium">
                                    Review Information
                                </th>

                                <th scope="col" class="px-5 py-3 font-medium text-right sm:px-6">
                                    Actions
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($factoryjoinrequestservice as $joinRequest)
                                @php
                                    $applicant = $joinRequest->user;

                                    $applicantName = $applicant
                                        ? trim(
                                            implode(
                                                ' ',
                                                array_filter([
                                                    $applicant->first_name,
                                                    $applicant->middle_name,
                                                    $applicant->last_name,
                                                ]),
                                            ),
                                        )
                                        : 'Unknown user';
                                    $profileImage = $applicant?->profileImage();
                                    $hasProfileImage = $profileImage
                                        && \Illuminate\Support\Facades\Storage::disk('private')->exists($profileImage->url);
                                @endphp

                                <tr class="staff-row-enter group transition-colors duration-200 hover:bg-slate-50/70 motion-reduce:transition-none"
                                    style="animation-delay: {{ min($loop->index * 35, 280) }}ms">

                                    {{-- Applicant --}}
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            @if ($applicant && $hasProfileImage)
                                                <img src="{{ route('role.factory-join-requests.applicant-profile-image', [
                                                    'roleSlug' => request()->route('roleSlug'),
                                                    'joinRequest' => $joinRequest->id,
                                                ]) }}?v={{ sha1($profileImage->url) }}"
                                                    alt="{{ $applicantName }} profile photo"
                                                    class="h-9 w-9 shrink-0 rounded-full object-cover ring-1 ring-amber-100 transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                                            @else
                                                <span
                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs font-semibold text-amber-800 transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                                                    {{ strtoupper(substr($applicantName, 0, 1)) }}
                                                </span>
                                            @endif

                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-slate-800">
                                                    {{ $applicantName }}
                                                </p>

                                                <p class="truncate text-xs text-slate-500">
                                                    {{ $applicant?->email ?? 'No email available' }}
                                                </p>

                                                <p class="truncate text-xs text-slate-500">
                                                    {{ $applicant?->phone ?? 'No phone available' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Requested Role --}}
                                    <td class="px-5 py-4">
                                        <span class="text-sm font-medium capitalize text-slate-700">
                                            {{ str_replace('_', ' ', $joinRequest->requestedRole?->name ?? '—') }}
                                        </span>
                                    </td>

                                    {{-- Application Date --}}
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm text-slate-700">
                                            {{ $joinRequest->created_at?->format('M d, Y') ?? '—' }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $joinRequest->created_at?->diffForHumans() ?? '' }}
                                        </p>
                                    </td>

                                    {{-- Status --}}
                                    <td class="px-5 py-4">
                                        @if ($joinRequest->status === \App\Models\FactoryJoinRequest::STATUS_APPROVED)
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                Approved
                                            </span>
                                        @elseif ($joinRequest->status === \App\Models\FactoryJoinRequest::STATUS_PENDING)
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-[#9B752C]">
                                                <span class="h-1.5 w-1.5 rounded-full bg-[#9B752C]"></span>
                                                Pending
                                            </span>
                                        @elseif ($joinRequest->status === \App\Models\FactoryJoinRequest::STATUS_REJECTED)
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                Rejected
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-500">
                                                {{ ucfirst($joinRequest->status) }}
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Review Information --}}
                                    <td class="px-5 py-4">
                                        @if ($joinRequest->reviewed_at)
                                            <p class="text-sm text-slate-700">
                                                {{ $joinRequest->reviewed_at->format('M d, Y') }}
                                            </p>

                                            @if ($joinRequest->reviewer)
                                                <p class="mt-1 text-xs text-slate-500">
                                                    Reviewed by
                                                    {{ trim(
                                                        implode(
                                                            ' ',
                                                            array_filter([
                                                                $joinRequest->reviewer->first_name,
                                                                $joinRequest->reviewer->middle_name,
                                                                $joinRequest->reviewer->last_name,
                                                            ]),
                                                        ),
                                                    ) }}
                                                </p>
                                            @endif

                                            @if ($joinRequest->status === \App\Models\FactoryJoinRequest::STATUS_REJECTED)
                                                <p class="mt-1 max-w-xs text-xs text-red-600">
                                                    {{ $joinRequest->rejection_reason }}
                                                </p>
                                            @endif
                                        @else
                                            <span class="text-sm text-slate-400">
                                                Not reviewed
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        @if ($joinRequest->status === \App\Models\FactoryJoinRequest::STATUS_PENDING)
                                            <div class="flex items-center justify-end gap-2">

                                                {{-- Approve --}}
                                                <form
                                                    action="{{ route('role.factory-join-requests.review', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'factory' => $joinRequest->factory_id,
                                                        'id' => $joinRequest->id,
                                                    ]) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('PUT')

                                                    <input type="hidden" name="status" value="approved">

                                                    <button type="submit"
                                                        class="inline-flex min-w-28 items-center justify-center gap-2 rounded-xl bg-[#16A34A] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-200 hover:bg-[#15803D] hover:shadow-md focus:outline-none focus:ring-2 focus:ring-[#16A34A]/50 focus:ring-offset-2 motion-reduce:transition-none"
                                                        onclick="return confirm('Are you sure you want to approve this staff application?')">
                                                        <x-icon name="check" class="h-4 w-4" />
                                                        Approve
                                                    </button>
                                                </form>

                                                {{-- Reject --}}
                                                <div x-data="{ rejectOpen: false }">
                                                    <button type="button" @click="rejectOpen = true"
                                                        class="inline-flex w-28 items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 shadow-sm transition duration-200 hover:border-red-300 hover:bg-red-100 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 motion-reduce:transition-none">
                                                        <x-icon name="x" class="h-4 w-4" />
                                                        Reject
                                                    </button>

                                                    <div x-cloak x-show="rejectOpen"
                                                        class="fixed inset-0 z-[70] flex items-center justify-center px-4"
                                                        role="dialog" aria-modal="true"
                                                        aria-labelledby="reject-title-{{ $joinRequest->id }}">
                                                        <div class="absolute inset-0 bg-slate-950/50"
                                                            @click="rejectOpen = false"></div>

                                                        <div
                                                            class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                                                            <div class="flex items-start gap-4">
                                                                <span
                                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-700">
                                                                    <x-icon name="circle-x" class="h-5 w-5" />
                                                                </span>

                                                                <div class="min-w-0">
                                                                    <h3 id="reject-title-{{ $joinRequest->id }}"
                                                                        class="text-lg font-semibold text-slate-900">
                                                                        Reject staff application
                                                                    </h3>
                                                                    <p class="mt-1 text-sm text-slate-500">
                                                                        Add a reason for the applicant.
                                                                    </p>
                                                                </div>
                                                            </div>

                                                            <form
                                                                action="{{ route('role.factory-join-requests.review', [
                                                                    'roleSlug' => request()->route('roleSlug'),
                                                                    'factory' => $joinRequest->factory_id,
                                                                    'id' => $joinRequest->id,
                                                                ]) }}"
                                                                method="POST" class="mt-5">
                                                                @csrf
                                                                @method('PUT')

                                                                <input type="hidden" name="status" value="rejected">

                                                                <label for="rejection_reason_{{ $joinRequest->id }}"
                                                                    class="block text-sm font-medium text-slate-700">
                                                                    Rejection reason
                                                                </label>

                                                                <textarea id="rejection_reason_{{ $joinRequest->id }}" name="rejection_reason" rows="5" required maxlength="2000"
                                                                    class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/20"
                                                                    placeholder="Explain why this application is rejected."></textarea>

                                                                <div class="mt-5 flex justify-end gap-3">
                                                                    <button type="button" @click="rejectOpen = false"
                                                                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                                                        Cancel
                                                                    </button>

                                                                    <button type="submit"
                                                                        class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                                                                        Confirm rejection
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>

                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">
                                                Reviewed
                                            </span>
                                        @endif
                                    </td>

                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if (method_exists($factoryjoinrequestservice, 'links'))
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $factoryjoinrequestservice->links() }}
                    </div>
                @endif
            @else
                <div class="px-5 py-14 text-center sm:px-6">
                    <span
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                        <x-icon name="users" class="h-6 w-6" />
                    </span>

                    <h3 class="mt-4 text-base font-semibold text-slate-900">
                        No staff applications yet
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                        Staff applications submitted to your factory will appear here.
                    </p>
                </div>

            @endif

        </div>

    </section>
@endsection
