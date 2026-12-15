@extends('layouts.app')

@section('title', 'Delivery Records')
@section('description', 'Review completed delivery weights and incoming stock transactions.')

@section('content')
    <section aria-labelledby="delivery-records-heading">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Warehouse operations</p>
                <h2 id="delivery-records-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Delivery & Weighing Records
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Completed delivery weights and the corresponding incoming stock entries.
                </p>
            </div>
            <div class="surface-card px-5 py-3">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Current stock</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($stockBalance, 2) }} tons</p>
            </div>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Trip / Request</th>
                            <th class="px-5 py-3">Farmer</th>
                            <th class="px-5 py-3 text-right">Gross (tons)</th>
                            <th class="px-5 py-3 text-right">Tare (tons)</th>
                            <th class="px-5 py-3 text-right">Net / Stock (tons)</th>
                            <th class="px-5 py-3">Ticket</th>
                            <th class="px-5 py-3">Weighed at</th>
                            <th class="px-5 py-3">Recorded by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($records as $record)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-900">
                                    #{{ $record->tripAssignment?->trip_number }}
                                    <span class="block text-xs font-normal text-slate-500">
                                        {{ $record->tripAssignment?->supplyRequest?->request_number }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $record->tripAssignment?->supplyRequest?->farmer?->name ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-slate-600">
                                    {{ number_format((float) $record->gross_weight_tons, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-slate-600">
                                    {{ number_format((float) $record->tare_weight_tons, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-emerald-700">
                                    {{ number_format((float) $record->net_weight_tons, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $record->weighbridge_ticket_number ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $record->weighed_at?->format('M j, Y g:i A') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $record->recorder?->name ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center text-slate-500">
                                    No delivery records have been recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($records->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $records->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
