
@extends('layouts.app')

@section('title', 'Factory Staff Join Requests')
@section('description', 'Monitor staff membership applications across factories.')

@section('content')
    <section aria-labelledby="join-requests-heading">
        <div class="mb-5">
            <h2 id="join-requests-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                Factory Staff Join Requests
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                {{ number_format($factoryjoinrequestservice->total()) }}
                {{ \Illuminate\Support\Str::plural('request', $factoryjoinrequestservice->total()) }}
                submitted across the platform
            </p>
        </div>

        <div class="surface-card overflow-hidden">
            @if ($factoryjoinrequestservice->count())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium">Applicant</th>
                                <th class="px-5 py-3 font-medium">Requested Role</th>
                                <th class="px-5 py-3 font-medium">Factory</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Submitted</th>
                                <th class="px-5 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($factoryjoinrequestservice as $request)
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5">
                                        <p class="text-sm font-medium text-slate-800">
                                            {{ collect([
                                                $request->user?->first_name,
                                                $request->user?->middle_name,
                                                $request->user?->last_name,
                                            ])->filter()->implode(' ') ?: 'Unknown applicant' }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            {{ $request->user?->email ?? 'No email available' }}
                                        </p>
                                    </td>

                                    <td class="px-5 py-3.5 text-sm text-slate-700">
                                        {{ $request->requestedRole?->name ?? '—' }}
                                    </td>

                                    <td class="px-5 py-3.5 text-sm text-slate-700">
                                        {{ $request->factory?->name ?? '—' }}
                                    </td>

                                    <td class="px-5 py-3.5">
                                        @php
                                            $statusClasses = [
                                                'pending' => 'bg-amber-50 text-amber-700',
                                                'approved' => 'bg-emerald-50 text-emerald-700',
                                                'rejected' => 'bg-red-50 text-red-700',
                                            ];
                                        @endphp

                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium
                                            {{ $statusClasses[$request->status] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ ucfirst($request->status) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-500">
                                        {{ $request->created_at?->format('d M Y, h:i A') ?? '—' }}
                                    </td>

                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('role.factory-join-requests.show', ['id' => $request->id]) }}"
                                            class="text-sm font-medium text-amber-700 hover:text-amber-800">
                                            View details
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $factoryjoinrequestservice->links() }}
                </div>
            @else
                <div class="px-5 py-12 text-center">
                    <p class="text-sm font-medium text-slate-700">
                        No staff join requests found.
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        Staff applications will appear here when submitted.
                    </p>
                </div>
            @endif
        </div>
    </section>
@endsection
