@extends('layouts.app')

@section('title', 'Assigned Supply Requests')
@section('description', 'Supply requests assigned to your transport teams.')

@section('content')
    <section aria-labelledby="assigned-supply-requests-heading">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">{{ $factory?->name ?? 'Transport Workspace' }}</p>
                <h2 id="assigned-supply-requests-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Assigned Supply Requests
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Accepted farmer requests assigned to your transport teams.
                </p>
            </div>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Assigned Requests</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $assignedSupplyRequests->total() }} request(s) in your teams
                        </p>
                    </div>
                </div>
            </div>

            @if ($assignedSupplyRequests->isEmpty())
                <div class="px-5 py-14 text-center sm:px-6">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                        <x-icon name="clipboard-list" class="h-6 w-6" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-800">No assigned supply requests</p>
                    <p class="mt-1 text-sm text-slate-500">
                        Accepted requests assigned to your transport team will appear here.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] divide-y divide-slate-100">
                        <thead class="bg-slate-50/80">
                            <tr class="text-left text-xs font-medium text-slate-500">
                                <th class="px-5 py-3 sm:px-6">Request</th>
                                <th class="px-5 py-3">Farmer</th>
                                <th class="px-5 py-3">Location</th>
                                <th class="px-5 py-3 text-right">Accepted</th>
                                <th class="px-5 py-3 text-right">Collected</th>
                                <th class="px-5 py-3 text-right">Remain to receive</th>
                                <th class="px-5 py-3">Pickup time</th>
                                <th class="px-5 py-3">Transport team</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($assignedSupplyRequests as $supplyRequest)
                                <tr class="text-sm hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900 sm:px-6">
                                        {{ $supplyRequest->request_number }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        {{ $supplyRequest->farmer?->name ?? 'Farmer unavailable' }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $supplyRequest->township?->name ?? $supplyRequest->farm_location ?? 'Not specified' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-slate-900">
                                        {{ number_format((float) $supplyRequest->accepted_quantity, 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-emerald-700">
                                        {{ number_format((float) $supplyRequest->collected_tonnage, 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-amber-700">
                                        {{ number_format((float) $supplyRequest->remaining_tonnage, 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $supplyRequest->transport_scheduled_at
                                            ? $supplyRequest->transport_scheduled_at->format('d M Y, h:i A')
                                            : 'Not scheduled' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $supplyRequest->transportTeam?->name ?? 'Not assigned' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                            {{ $supplyRequest->statusItem?->label ?? 'Accepted' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $assignedSupplyRequests->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
