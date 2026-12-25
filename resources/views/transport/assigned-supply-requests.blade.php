@extends('layouts.app')

@section('title', 'Assigned Supply Requests')
@section('description', 'Supply requests assigned to your transport teams.')

@section('content')
    @php
        $roleName = strtolower(
            request()->attributes->get('activeRole')?->name
                ?? auth()->user()?->role?->name
                ?? ''
        );
        $isTransportLeader = $roleName === 'transport_leader';
        $isFactoryRole = in_array($roleName, ['factory_account', 'factory_manager'], true);
    @endphp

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
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="table-heading border-b border-slate-100">
                                <th class="whitespace-nowrap px-2.5 py-3 font-medium sm:pl-5">Request</th>
                                <th class="whitespace-nowrap px-2 py-3 font-medium">Farmer</th>
                                <th class="px-2.5 py-3 font-medium">Location</th>
                                <th class="whitespace-nowrap px-2 py-3 text-right font-medium">Accepted</th>
                                <th class="whitespace-nowrap px-2 py-3 text-right font-medium">Planned</th>
                                <th class="whitespace-nowrap px-2 py-3 text-right font-medium">Delivered</th>
                                <th class="whitespace-nowrap px-2 py-3 text-right font-medium">Cancelled</th>
                                <th class="px-2 py-3 text-right font-medium leading-tight">Remaining capacity</th>
                                <th class="whitespace-nowrap px-2.5 py-3 font-medium">Collection window</th>
                                @if ($isTransportLeader)
                                    <th class="whitespace-nowrap px-2.5 py-3 text-right font-medium sm:pr-5">Action</th>
                                @elseif ($isFactoryRole)
                                    <th class="whitespace-nowrap px-2.5 py-3 font-medium">Transport team</th>
                                    <th class="whitespace-nowrap px-2.5 py-3 text-right font-medium sm:pr-5">Action</th>
                                @else
                                    <th class="whitespace-nowrap px-2.5 py-3 font-medium sm:pr-5">Transport team</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 align-top">
                            @foreach ($assignedSupplyRequests as $supplyRequest)
                                @php
                                    $quantitySummary = $quantitySummaries[$supplyRequest->id];
                                    $requestParts = explode('-', $supplyRequest->request_number);
                                    $requestCode = array_pop($requestParts);
                                    $requestPrefix = implode('-', $requestParts);
                                @endphp
                                <tr class="text-sm hover:bg-slate-50/70">
                                    <td class="px-2.5 py-3.5 sm:pl-5">
                                        <div class="text-sm font-semibold leading-snug text-slate-900">
                                            @if ($requestPrefix !== '')
                                                <span class="block whitespace-nowrap">{{ $requestPrefix }}-</span>
                                                <span class="block whitespace-nowrap">{{ $requestCode }}</span>
                                            @else
                                                <span class="whitespace-nowrap">{{ $supplyRequest->request_number }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3.5 text-sm leading-snug text-slate-800">
                                        {{ $supplyRequest->farmer?->name ?? 'Farmer unavailable' }}
                                    </td>
                                    <td class="w-[180px] max-w-[180px] px-2.5 py-3.5">
                                        <p class="break-words text-sm leading-snug text-slate-800">
                                            {{ $supplyRequest->farm_location ?: 'Location details not provided' }}
                                        </p>
                                        @if ($supplyRequest->township)
                                            <p class="mt-1 text-xs leading-snug text-slate-500">
                                                Township: {{ $supplyRequest->township->name }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3.5 text-right text-sm font-semibold tabular-nums text-slate-900">
                                        {{ number_format($quantitySummary['accepted_quantity'], 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3.5 text-right text-sm tabular-nums text-slate-600">
                                        {{ number_format($quantitySummary['active_planned_quantity'], 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3.5 text-right text-sm font-medium tabular-nums text-emerald-700">
                                        {{ number_format($quantitySummary['delivered_quantity'], 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3.5 text-right text-sm tabular-nums text-slate-600">
                                        {{ number_format($quantitySummary['cancelled_quantity'], 2) }} tons
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3.5 text-right text-sm font-semibold tabular-nums text-amber-700">
                                        {{ number_format($quantitySummary['unassigned_quantity'], 2) }} tons
                                    </td>
                                    <td class="px-2.5 py-3.5 text-sm leading-snug text-slate-700">
                                        @if ($supplyRequest->transport_start_date && $supplyRequest->transport_end_date)
                                            <span class="block whitespace-nowrap">
                                                {{ $supplyRequest->transport_start_date->format('d M Y') }} –
                                            </span>
                                            <span class="block whitespace-nowrap">
                                                {{ $supplyRequest->transport_end_date->format('d M Y') }}
                                            </span>
                                        @else
                                            Not scheduled
                                        @endif
                                    </td>
                                    @if ($isTransportLeader)
                                        <td class="min-w-[128px] px-2.5 py-3.5 text-right sm:pr-5">
                                            @can('create', \App\Models\TripAssignment::class)
                                                @if ($quantitySummary['assignment_eligible'])
                                                    @php
                                                        $modalName = 'assign-trip-' . $supplyRequest->id;
                                                        $showAssignModal = $errors->any()
                                                            && (int) old('supply_request_id') === (int) $supplyRequest->id;
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        class="btn-primary whitespace-nowrap"
                                                        aria-haspopup="dialog"
                                                        x-on:click="$dispatch('open-modal', '{{ $modalName }}')"
                                                    >
                                                        <x-icon name="truck" class="h-4 w-4" />
                                                        Assign Trip
                                                    </button>

                                                    <x-modal :name="$modalName" maxWidth="2xl" :show="$showAssignModal">
                                                        <div role="dialog" aria-modal="true"
                                                            aria-labelledby="{{ $modalName }}-title"
                                                            class="max-h-[85vh] overflow-y-auto p-5 sm:p-6">
                                                            <div class="relative mb-5 text-center">
                                                                <h2 id="{{ $modalName }}-title" class="text-lg font-semibold text-slate-900">
                                                                    Assign trip
                                                                </h2>
                                                                <p class="mt-1 text-center text-sm text-slate-500">
                                                                    Assign a driver and vehicle for {{ $supplyRequest->request_number }}.
                                                                </p>
                                                                <button type="button" class="icon-button absolute right-0 top-0"
                                                                    aria-label="Close assign trip dialog"
                                                                    x-on:click="$dispatch('close-modal', '{{ $modalName }}')">
                                                                    <x-icon name="x" class="h-4 w-4" />
                                                                </button>
                                                            </div>

                                                            <form
                                                                action="{{ route('role.trip-assignments.assign', ['roleSlug' => request()->route('roleSlug')]) }}"
                                                                method="POST"
                                                                class="space-y-6"
                                                            >
                                                                @csrf
                                                                @include('TripAssignment._assignment-fields', [
                                                                    'fixedRequest' => $supplyRequest,
                                                                    'drivers' => $drivers,
                                                                    'vehicles' => $vehicles,
                                                                ])

                                                                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                                                    <button type="button" class="btn-secondary"
                                                                        x-on:click="$dispatch('close-modal', '{{ $modalName }}')">
                                                                        Cancel
                                                                    </button>
                                                                    <x-loading-button loading="Assigning trip">
                                                                        Assign Trip
                                                                    </x-loading-button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </x-modal>
                                                @else
                                                    <button type="button" class="btn-primary cursor-not-allowed whitespace-nowrap opacity-50" disabled>
                                                        <x-icon name="truck" class="h-4 w-4" />
                                                        Assign Trip
                                                    </button>
                                                    <p class="ml-auto mt-1.5 max-w-44 text-right text-xs leading-snug text-slate-500">
                                                        @if ($quantitySummary['minimum_eligible_vehicle_capacity'] === null)
                                                            No active eligible factory vehicles are available.
                                                        @elseif ($quantitySummary['unassigned_quantity'] <= 0)
                                                            No remaining capacity.
                                                        @else
                                                            Remaining capacity is below the minimum eligible vehicle capacity.
                                                        @endif
                                                    </p>
                                                @endif
                                            @endcan
                                        </td>
                                    @elseif ($isFactoryRole)
                                        <td class="min-w-[120px] px-2.5 py-3.5 text-sm leading-snug text-slate-700">
                                            {{ $supplyRequest->transportTeam?->name ?? 'Not assigned' }}
                                        </td>
                                        <td class="min-w-[136px] px-2.5 py-3.5 text-right sm:pr-5">
                                            @if ($quantitySummary['cancellation_eligible'])
                                                @can('cancelRemainingQuantity', $supplyRequest)
                                                    @php
                                                        $cancelModalName = 'cancel-remaining-' . $supplyRequest->id;
                                                        $showCancelModal = $errors->has('cancellation_reason')
                                                            && old('return_to_assigned')
                                                            && (int) old('supply_request_id') === (int) $supplyRequest->id;
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        class="btn-danger whitespace-nowrap"
                                                        aria-haspopup="dialog"
                                                        x-on:click="$dispatch('open-modal', '{{ $cancelModalName }}')"
                                                    >
                                                        Cancel remaining
                                                    </button>

                                                    <x-modal :name="$cancelModalName" maxWidth="lg" :show="$showCancelModal">
                                                        <div role="dialog" aria-modal="true"
                                                            aria-labelledby="{{ $cancelModalName }}-title"
                                                            class="p-5 sm:p-6">
                                                            <div class="relative pr-8">
                                                                <h2 id="{{ $cancelModalName }}-title"
                                                                    class="text-lg font-semibold text-slate-900">
                                                                    Confirm remaining capacity cancellation
                                                                </h2>
                                                                <p class="mt-2 text-sm text-slate-600">
                                                                    Cancel exactly
                                                                    <strong>{{ number_format($quantitySummary['unassigned_quantity'], 2) }} tons</strong>
                                                                    remaining on {{ $supplyRequest->request_number }}.
                                                                    Delivered quantities and the accepted quantity will not change.
                                                                </p>
                                                                <button type="button" class="icon-button absolute right-0 top-0"
                                                                    aria-label="Close cancellation dialog"
                                                                    x-on:click="$dispatch('close-modal', '{{ $cancelModalName }}')">
                                                                    <x-icon name="x" class="h-4 w-4" />
                                                                </button>
                                                            </div>

                                                            <form method="POST" class="mt-5 space-y-4"
                                                                action="{{ route('role.factory.supply-requests.cancel-remaining', [
                                                                    'roleSlug' => request()->route('roleSlug'),
                                                                    'supplyRequest' => $supplyRequest,
                                                                ]) }}">
                                                                @csrf
                                                                <input type="hidden" name="supply_request_id"
                                                                    value="{{ $supplyRequest->id }}">
                                                                <input type="hidden" name="return_to_assigned" value="1">
                                                                <div>
                                                                    <label for="{{ $cancelModalName }}-reason"
                                                                        class="field-label">Cancellation reason</label>
                                                                    <textarea id="{{ $cancelModalName }}-reason"
                                                                        name="cancellation_reason" rows="4" maxlength="2000"
                                                                        required class="form-input w-full"
                                                                        placeholder="Explain why the remaining capacity is being cancelled">{{ old('supply_request_id') == $supplyRequest->id ? old('cancellation_reason') : '' }}</textarea>
                                                                    @if (old('supply_request_id') == $supplyRequest->id)
                                                                        <x-input-error :messages="$errors->get('cancellation_reason')" />
                                                                    @endif
                                                                </div>
                                                                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                                                    <button type="button" class="btn-secondary"
                                                                        x-on:click="$dispatch('close-modal', '{{ $cancelModalName }}')">
                                                                        Keep request
                                                                    </button>
                                                                    <button type="submit" class="btn-danger">
                                                                        Confirm cancellation
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </x-modal>
                                                @endcan
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                    @else
                                        <td class="min-w-[120px] px-2.5 py-3.5 text-sm leading-snug text-slate-700 sm:pr-5">
                                            {{ $supplyRequest->transportTeam?->name ?? 'Not assigned' }}
                                        </td>
                                    @endif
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
