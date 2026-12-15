@extends('layouts.app')

@section('title', 'Incoming Deliveries')
@section('description', 'Confirm arrival or collection of in-transit trips.')

@section('content')
    <section aria-labelledby="incoming-deliveries-heading">
        <div class="mb-6">
            <p class="text-sm text-slate-500">Warehouse operations</p>
            <h2 id="incoming-deliveries-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Incoming Deliveries
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                Confirm when an in-transit trip arrives. Confirmed trips will be available in Weighing Operations.
            </p>
        </div>

        <div id="arrival-feedback" role="status" aria-live="polite" hidden class="mb-5 rounded-lg border px-4 py-3 text-sm">
        </div>

        <div class="surface-card overflow-hidden">
            @if ($trips->isEmpty())
                @include('warehouse.partials.incoming-deliveries-empty')
            @else
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Trips in transit</h3>
                        <p class="mt-1 text-sm text-slate-500">Review the transport details and confirm each arrival.</p>
                    </div>
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-200">
                        <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                        {{ $trips->count() }} active {{ $trips->count() === 1 ? 'trip' : 'trips' }}
                    </span>
                </div>
                <div data-arrival-table-wrapper class="overflow-x-auto">
                    <table data-arrival-table class="min-w-[72rem] w-full text-sm">
                        <caption class="sr-only">Trips currently in transit and awaiting arrival confirmation</caption>
                        <thead
                            class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Trip details</th>
                                <th scope="col" class="px-5 py-3.5">Farmer</th>
                                <th scope="col" class="px-5 py-3.5">Transport assignment</th>
                                <th scope="col" class="px-5 py-3.5">Scheduled arrival</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Planned load</th>
                                <th scope="col" class="px-5 py-3.5">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($trips as $trip)
                                <tr data-trip-row class="bg-white transition-colors hover:bg-slate-50/80">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="font-semibold text-slate-900">Trip #{{ $trip->trip_number }}</div>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $trip->supplyRequest?->request_number ?? 'Supply request' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @php($farmerName = $trip->supplyRequest?->farmer?->name ?? 'Farmer unavailable')
                                        <div class="flex items-center gap-3">
                                            <span aria-hidden="true"
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-sm font-semibold text-amber-800 ring-1 ring-inset ring-amber-100">
                                                {{ strtoupper(substr($farmerName, 0, 1)) }}
                                            </span>
                                            <span class="font-medium text-slate-700">{{ $farmerName }}</span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span
                                            class="block font-medium text-slate-800">{{ $trip->transportTeam?->name ?? '—' }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $trip->driverTeamMember?->name ?? 'Driver not assigned' }}
                                        </span>
                                        <span class="mt-0.5 block text-xs text-slate-500">
                                            {{ $trip->vehicle?->registration_number ?? 'Vehicle not assigned' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="block font-medium text-slate-700">
                                            {{ $trip->scheduled_at?->format('M j, Y') ?? 'Not scheduled' }}
                                        </span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $trip->scheduled_at?->format('g:i A') ?? 'Time unavailable' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="font-semibold tabular-nums text-slate-900">
                                            {{ number_format((float) $trip->planned_tonnage, 2) }}
                                        </span>
                                        <span class="ml-1 text-xs text-slate-500">tons</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                            In Transit
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <form method="POST" data-arrival-form
                                            action="{{ route('role.incoming-deliveries.arrive', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'tripAssignmentId' => $trip->id,
                                            ]) }}">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60">
                                                <x-icon name="check-circle" class="h-4 w-4" />
                                                Confirm arrival / Collected
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <template data-arrival-empty-template>
                @include('warehouse.partials.incoming-deliveries-empty')
            </template>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        (() => {
            const table = document.querySelector('[data-arrival-table]');
            const feedback = document.getElementById('arrival-feedback');

            if (!table || !feedback) return;

            table.addEventListener('submit', async (event) => {
                const form = event.target.closest('[data-arrival-form]');
                if (!form) return;

                event.preventDefault();

                const button = form.querySelector('button[type="submit"]');
                const row = form.closest('[data-trip-row]');
                const originalLabel = button.textContent;
                button.disabled = true;
                button.textContent = 'Confirming...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        throw new Error(result.message || 'Could not confirm this delivery.');
                    }

                    row.remove();
                    if (!table.querySelector('[data-trip-row]')) {
                        const emptyTemplate = document.querySelector('[data-arrival-empty-template]');
                        table.closest('[data-arrival-table-wrapper]')
                            .replaceWith(emptyTemplate.content.cloneNode(true));
                    }

                    feedback.textContent = result.message;
                    feedback.className =
                        'mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800';
                    feedback.hidden = false;
                } catch (error) {
                    feedback.textContent = error.message || 'Could not confirm this delivery.';
                    feedback.className =
                        'mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800';
                    feedback.hidden = false;
                    button.disabled = false;
                    button.textContent = originalLabel;
                }
            });
        })();
    </script>
@endsection
