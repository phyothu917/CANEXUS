@extends('layouts.app')

@section('title', 'Activity Log')
@section('description', 'Review platform changes made by administrators.')

@section('content')
    <section class="space-y-6" aria-labelledby="activity-log-heading">
        <div>
            <h1 id="activity-log-heading" class="text-2xl font-semibold tracking-tight text-slate-900">
                Activity Log
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Successful changes made from role dashboards. Submitted form data is not recorded.
            </p>
        </div>

        <form method="GET"
            action="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:flex-wrap sm:items-end lg:flex-nowrap">
            <label class="min-w-52 flex-1 text-xs font-medium text-slate-600">
                Search
                <input type="search" name="search" value="{{ $filters['search'] }}"
                    placeholder="Actor, action, or description" class="form-input mt-1 block w-full">
            </label>
            <label class="min-w-40 text-xs font-medium text-slate-600">
                Action
                <select name="action" class="form-input mt-1 block w-full">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected($filters['action'] === $action)>
                            {{ $action }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-medium text-slate-600">
                From
                <input type="date" name="from_date" value="{{ $filters['from_date'] }}"
                    class="form-input mt-1 block w-full">
            </label>
            <label class="text-xs font-medium text-slate-600">
                To
                <input type="date" name="to_date" value="{{ $filters['to_date'] }}"
                    class="form-input mt-1 block w-full">
            </label>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('role.activity-logs.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="btn-secondary">Clear</a>
                @endif
            </div>
        </form>

        <section class="surface-card overflow-hidden" aria-label="Recorded activity">
            @if ($activitylogs->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[56rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Activity</th>
                                <th class="px-5 py-3 font-medium">Actor</th>
                                <th class="px-5 py-3 font-medium">Subject</th>
                                <th class="px-5 py-3 font-medium">IP address</th>
                                <th class="px-5 py-3 text-right font-medium sm:px-6">When</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($activitylogs as $activityLog)
                                <tr class="align-top hover:bg-slate-50">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="text-sm font-medium text-slate-800">
                                            {{ $activityLog->description ?: $activityLog->action }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $activityLog->action }}
                                            @if ($activityLog->properties['status_code'] ?? null)
                                                <span aria-hidden="true">&middot;</span>
                                                HTTP {{ $activityLog->properties['status_code'] }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">
                                        {{ $activityLog->user?->name ?: 'Deleted user' }}
                                        @if ($activityLog->user?->email)
                                            <span class="mt-1 block text-xs text-slate-500">
                                                {{ $activityLog->user->email }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        @if ($activityLog->subject_type)
                                            {{ class_basename($activityLog->subject_type) }}
                                            @if ($activityLog->subject_id)
                                                #{{ $activityLog->subject_id }}
                                            @endif
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $activityLog->ip_address ?: '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right text-sm text-slate-500 sm:px-6">
                                        {{ $activityLog->created_at?->format('M j, Y H:i') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $activitylogs->links() }}
                </div>
            @else
                <p class="px-6 py-12 text-center text-sm text-slate-500">
                    No activity matches these filters.
                </p>
            @endif
        </section>
    </section>
@endsection
