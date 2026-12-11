@extends('layouts.app')

@section('title', 'Staff Applications')
@section('description', 'Review staff applications submitted to your factory.')

@section('content')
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
            </div>

            @if ($factoryjoinrequestservice->count() > 0)

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[65rem] text-left">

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
                                    $applicant = $joinRequest['user'] ?? [];

                                    $applicantName = trim(
                                        implode(
                                            ' ',
                                            array_filter([
                                                $applicant['first_name'] ?? null,
                                                $applicant['middle_name'] ?? null,
                                                $applicant['last_name'] ?? null,
                                            ]),
                                        ),
                                    );

                                    $applicantName = $applicantName ?: 'Unknown user';

                                    $reviewer = $joinRequest['reviewer'] ?? [];

                                    $reviewerName = trim(
                                        implode(
                                            ' ',
                                            array_filter([
                                                $reviewer['first_name'] ?? null,
                                                $reviewer['middle_name'] ?? null,
                                                $reviewer['last_name'] ?? null,
                                            ]),
                                        ),
                                    );
                                @endphp

                                <tr class="transition-colors hover:bg-slate-50/70">

                                    {{-- Applicant --}}
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs font-semibold text-amber-800">
                                                {{ strtoupper(substr($applicantName, 0, 1)) }}
                                            </span>

                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-slate-800">
                                                    {{ $applicantName }}
                                                </p>

                                                <p class="truncate text-xs text-slate-500">
                                                    {{ $applicant['email'] ?? 'No email available' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Requested Role --}}
                                    <td class="px-5 py-4">
                                        <span class="text-sm font-medium capitalize text-slate-700">
                                            {{ str_replace('_', ' ', $joinRequest['requested_role']['name'] ?? '—') }}
                                        </span>
                                    </td>

                                    {{-- Application Date --}}
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm text-slate-700">
                                            {{ !empty($joinRequest['created_at']) ? \Illuminate\Support\Carbon::parse($joinRequest['created_at'])->format('M d, Y') : '—' }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ !empty($joinRequest['created_at']) ? \Illuminate\Support\Carbon::parse($joinRequest['created_at'])->diffForHumans() : '' }}
                                        </p>
                                    </td>

                                    {{-- Status --}}
                                    <td class="px-5 py-4">
                                        @if ($joinRequest['status'] === \App\Models\FactoryJoinRequest::STATUS_APPROVED)
                                            <span
                                                class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                                Approved
                                            </span>
                                        @elseif ($joinRequest['status'] === \App\Models\FactoryJoinRequest::STATUS_PENDING)
                                            <span
                                                class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                                Pending
                                            </span>
                                        @elseif ($joinRequest['status'] === \App\Models\FactoryJoinRequest::STATUS_REJECTED)
                                            <span
                                                class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                                Rejected
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-500">
                                                {{ ucfirst($joinRequest['status'] ?? 'Unknown') }}
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Review Information --}}
                                    <td class="px-5 py-4">
                                        @if (!empty($joinRequest['reviewed_at']))
                                            <p class="text-sm text-slate-700">
                                                {{ \Illuminate\Support\Carbon::parse($joinRequest['reviewed_at'])->format('M d, Y') }}
                                            </p>

                                            @if ($reviewerName)
                                                <p class="mt-1 text-xs text-slate-500">
                                                    Reviewed by {{ $reviewerName }}
                                                </p>
                                            @endif

                                            @if ($joinRequest['status'] === \App\Models\FactoryJoinRequest::STATUS_REJECTED)
                                                <p class="mt-1 max-w-xs text-xs text-red-600">
                                                    {{ $joinRequest['rejection_reason'] ?? 'No reason provided' }}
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
                                        @if ($joinRequest['status'] === \App\Models\FactoryJoinRequest::STATUS_PENDING)
                                            <div class="flex flex-col items-end gap-2">

                                                {{-- Approve --}}
                                                <form
                                                    action="{{ route('role.factory-join-requests.review', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'factory' => $joinRequest['factory_id'],
                                                        'id' => $joinRequest['id'],
                                                    ]) }}"
                                                    method="POST">
                                                    @csrf

                                                    <input type="hidden" name="status" value="approved">

                                                    <button type="submit"
                                                        class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-emerald-700"
                                                        onclick="return confirm('Are you sure you want to approve this staff application?')">
                                                        Approve
                                                    </button>
                                                </form>

                                                {{-- Reject --}}
                                                <details class="text-left">
                                                    <summary
                                                        class="cursor-pointer text-xs font-medium text-red-600 hover:text-red-700">
                                                        Reject application
                                                    </summary>

                                                    <form
                                                        action="{{ route('role.factory-join-requests.review', [
                                                            'roleSlug' => request()->route('roleSlug'),
                                                            'factory' => $joinRequest['factory_id'],
                                                            'id' => $joinRequest['id'],
                                                        ]) }}"
                                                        method="POST"
                                                        class="mt-3 w-64 rounded-lg border border-slate-200 bg-white p-3">
                                                        @csrf

                                                        <input type="hidden" name="status" value="rejected">

                                                        <label for="rejection_reason_{{ $joinRequest['id'] }}"
                                                            class="block text-xs font-medium text-slate-700">
                                                            Rejection Reason
                                                        </label>

                                                        <textarea id="rejection_reason_{{ $joinRequest['id'] }}" name="rejection_reason" rows="3" required
                                                            maxlength="1000"
                                                            class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                                                            placeholder="Explain why this application is rejected."></textarea>

                                                        <button type="submit"
                                                            class="mt-2 w-full rounded-lg bg-red-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-red-700"
                                                            onclick="return confirm('Are you sure you want to reject this staff application?')">
                                                            Confirm Rejection
                                                        </button>
                                                    </form>
                                                </details>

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
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $factoryjoinrequestservice->links() }}
                </div>
            @else
                {{-- Empty State --}}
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
