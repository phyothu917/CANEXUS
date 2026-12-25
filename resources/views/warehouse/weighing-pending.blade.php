@extends('layouts.app')

@section('title', 'Weighing Operations')
@section('description', 'Record gross and tare weights for trips confirmed as arrived or collected.')

@section('content')
    <section aria-labelledby="weighing-operations-heading">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Warehouse operations</p>
                <h2 id="weighing-operations-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Arrived / Collected - Awaiting Weighing
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Only trips confirmed as arrived or collected appear here. Record their weights to calculate net weight and update stock.
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    Record the actual net weight. It may differ from planned tons, and Factory payment is based on the confirmed net weight.
                </p>
            </div>
            <div class="surface-card px-5 py-3">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Current stock</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($stockBalance, 2) }} tons</p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-medium">Please correct the weighing details.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @forelse ($trips as $trip)
            <article class="surface-card mb-5 overflow-hidden">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-semibold text-slate-900">
                            Trip #{{ $trip->trip_number }} · {{ $trip->supplyRequest?->request_number ?? 'Supply request' }}
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $trip->supplyRequest?->farmer?->name ?? 'Farmer' }}
                            · Scheduled {{ $trip->scheduled_at?->format('M j, Y g:i A') ?? 'Not scheduled' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-medium text-teal-700">
                            Arrived / Collected
                        </span>
                        <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-medium text-sky-700">
                            {{ number_format((float) $trip->planned_tonnage, 2) }} planned tons
                        </span>
                    </div>
                </div>

                    <form method="POST" data-weight-form
                    action="{{ route('role.weighing.record', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-5 sm:p-6">
                    @csrf
                    <input type="hidden" name="trip_assignment_id" value="{{ $trip->id }}">

                    <label class="block text-sm font-medium text-slate-700">
                        Gross weight (tons) *
                        <input type="number" name="gross_weight_tons" min="0.01" step="0.01" required
                            data-gross-weight
                            value="{{ old('trip_assignment_id') == $trip->id ? old('gross_weight_tons', '') : '' }}"
                            class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    </label>

                    <label class="block text-sm font-medium text-slate-700">
                        Tare weight (tons) *
                        <input type="number" name="tare_weight_tons" min="0" step="0.01" required
                            data-tare-weight
                            value="{{ old('trip_assignment_id') == $trip->id ? old('tare_weight_tons', '') : '' }}"
                            class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    </label>

                    <div class="block text-sm font-medium text-slate-700">
                        Net weight (tons)
                        <p data-net-weight
                            class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-900">
                            —
                        </p>
                    </div>

                    <label class="block text-sm font-medium text-slate-700">
                        Notes
                        <input type="text" name="notes" maxlength="2000" value="{{ old('notes') }}"
                            class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    </label>

                    <div class="flex items-end">
                        <button type="submit"
                            class="w-full rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                            Save Weights
                        </button>
                    </div>
                    </form>
            </article>
        @empty
            <div class="surface-card px-6 py-14 text-center">
                <h3 class="text-base font-semibold text-slate-900">No arrived deliveries awaiting weighing</h3>
                <p class="mt-2 text-sm text-slate-500">
                    Confirm an incoming trip's arrival to make it available for weighing.
                </p>
            </div>
        @endforelse
    </section>

    <script>
        document.querySelectorAll('[data-weight-form]').forEach((form) => {
            const grossWeight = form.querySelector('[data-gross-weight]');
            const tareWeight = form.querySelector('[data-tare-weight]');
            const netWeight = form.querySelector('[data-net-weight]');

            const updateNetWeight = () => {
                if (grossWeight.value === '' || tareWeight.value === '') {
                    netWeight.textContent = '—';
                    return;
                }

                netWeight.textContent = (Number(grossWeight.value) - Number(tareWeight.value)).toFixed(2);
            };

            grossWeight.addEventListener('input', updateNetWeight);
            tareWeight.addEventListener('input', updateNetWeight);
            updateNetWeight();
        });
    </script>

    @if ($weighbridgeTicket = session('weighbridgeTicket'))
        <x-modal name="weighbridge-ticket" :show="true" maxWidth="lg">
            <div role="dialog" aria-modal="true" aria-labelledby="weighbridge-ticket-title" class="p-6 sm:p-8">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-amber-700">Weighbridge ticket</p>
                        <h2 id="weighbridge-ticket-title" class="mt-2 text-xl font-semibold text-slate-900">
                            {{ $weighbridgeTicket['number'] }}
                        </h2>
                    </div>
                    <button type="button" aria-label="Close weighbridge ticket"
                        x-on:click="$dispatch('close-modal', 'weighbridge-ticket')"
                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-6 grid gap-4 border-y border-slate-200 py-5 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-slate-500">Trip</p>
                        <p class="mt-1 font-medium text-slate-900">#{{ $weighbridgeTicket['tripNumber'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Supply request</p>
                        <p class="mt-1 font-medium text-slate-900">{{ $weighbridgeTicket['requestNumber'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Weighed at</p>
                        <p class="mt-1 font-medium text-slate-900">{{ $weighbridgeTicket['weighedAt'] }}</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-3">
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <dt class="text-slate-600">Gross weight</dt>
                        <dd class="font-medium text-slate-900">
                            {{ number_format((float) $weighbridgeTicket['grossWeight'], 2) }} tons
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <dt class="text-slate-600">Tare weight</dt>
                        <dd class="font-medium text-slate-900">
                            {{ number_format((float) $weighbridgeTicket['tareWeight'], 2) }} tons
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-3">
                        <dt class="font-semibold text-slate-900">Net weight</dt>
                        <dd class="text-lg font-bold text-emerald-700">
                            {{ number_format((float) $weighbridgeTicket['netWeight'], 2) }} tons
                        </dd>
                    </div>
                </dl>

                <p class="mt-5 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    Weights saved and incoming stock updated.
                </p>
                <p class="mt-3 text-sm text-slate-600">
                    Canceling removes this ticket and its stock entry, then returns the trip for reweighing.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <form method="POST"
                        action="{{ route('role.weighing.cancel', [
                            'roleSlug' => request()->route('roleSlug'),
                            'tripAssignmentId' => $weighbridgeTicket['tripAssignmentId'],
                        ]) }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg border border-rose-300 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">
                            Cancel
                        </button>
                    </form>
                    <button type="button" x-on:click="$dispatch('close-modal', 'weighbridge-ticket')"
                        class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                        Close
                    </button>
                </div>
            </div>
        </x-modal>
    @endif
@endsection
