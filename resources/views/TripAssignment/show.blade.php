@extends('layouts.app')

@section('title', 'Trip Details')
@section('description', 'View trip assignment and status history.')

@section('content')
    @php
        $trip = $data;
        $statusKey = $trip->status?->key;
        $statusClasses = match ($statusKey) {
            'delivered' => 'bg-emerald-50 text-emerald-700',
            'in_transit' => 'bg-blue-50 text-blue-700',
            'assigned' => 'bg-amber-50 text-amber-700',
            'cancelled', 'failed' => 'bg-red-50 text-red-700',
            default => 'bg-slate-100 text-slate-600',
        };
    @endphp

    <section class="mx-auto max-w-5xl space-y-6">
        <x-crud.page-heading
            title="{{ $trip->trip_code ?? 'Trip ' . $trip->trip_number }}"
            description="{{ $trip->supplyRequest?->request_number ?? 'Supply request' }}"
            :back-url="route('role.trip-assignments.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to trips"
        />

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="surface-card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Current status</p>
                    <span class="mt-2 inline-flex rounded-full px-3 py-1.5 text-sm font-medium {{ $statusClasses }}">
                        {{ $statusKey === 'delivered' ? 'Delivered / Collected' : ($trip->status?->label ?? 'Unknown') }}
                    </span>
                </div>
                <div class="text-right">
                    <p class="text-xs text-slate-500">Planned tonnage</p>
                    <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format((float) $trip->planned_tonnage, 2) }} tons</p>
                </div>
            </div>

            <dl class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-sm text-slate-500">Supply request</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $trip->supplyRequest?->request_number ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Farmer</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $trip->supplyRequest?->farmer?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Transport team</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $trip->transportTeam?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Driver</dt>
                    <dd class="mt-1 font-medium text-slate-900">
                        {{ $trip->driverTeamMember?->name ?: ($trip->driverTeamMember?->factoryMembership?->user?->name ?? 'Unassigned') }}
                        @if ($trip->driverTeamMember?->phone || $trip->driverTeamMember?->factoryMembership?->user?->phone)
                            <span class="block text-sm font-normal text-slate-500">
                                {{ $trip->driverTeamMember?->phone ?: $trip->driverTeamMember?->factoryMembership?->user?->phone }}
                            </span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Vehicle</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $trip->vehicle?->registration_number ?? 'Not assigned' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Scheduled</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $trip->scheduled_at?->format('d M Y, h:i A') ?? 'Not scheduled' }}</dd>
                </div>
            </dl>

            @if ($trip->notes)
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <p class="text-sm font-medium text-slate-700">Trip notes</p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $trip->notes }}</p>
                </div>
            @endif

            @if (($activeRole ?? null)?->name === 'warehouse' && $statusKey === 'in_transit')
                @php
                    $deliveredStatus = collect($statuses)->firstWhere('key', 'delivered');
                @endphp
                @if ($deliveredStatus)
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <form method="POST"
                            action="{{ route('role.trip-assignments.status.update', [
                                'roleSlug' => request()->route('roleSlug'),
                                'id' => $trip->id,
                            ]) }}"
                            class="flex flex-wrap items-end gap-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status_id" value="{{ $deliveredStatus->id }}">
                            <div class="min-w-64 flex-1">
                                <label for="reason" class="field-label">Collection / delivery note</label>
                                <input id="reason" name="reason" type="text" maxlength="2000"
                                    class="form-input w-full" placeholder="Optional note">
                            </div>
                            <button type="submit" class="btn-primary">Mark Delivered / Collected</button>
                        </form>
                    </div>
                @endif
            @endif
        </div>

        <div class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold text-slate-900">Status history</h3>
            </div>
            @if ($trip->statusHistory->count())
                <div class="divide-y divide-slate-100">
                    @foreach ($trip->statusHistory->sortByDesc('created_at') as $history)
                        <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div>
                                <p class="text-sm font-medium text-slate-800">
                                    {{ $history->previousStatus?->label ?? 'Created' }}
                                    <span class="text-slate-400">→</span>
                                    {{ $history->newStatus?->label ?? 'Unknown' }}
                                </p>
                                @if ($history->reason)
                                    <p class="mt-1 text-xs text-slate-500">{{ $history->reason }}</p>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $history->changer?->name ?? 'System' }}
                                · {{ $history->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-8 text-center text-sm text-slate-500">No status history recorded.</div>
            @endif
        </div>
    </section>
@endsection