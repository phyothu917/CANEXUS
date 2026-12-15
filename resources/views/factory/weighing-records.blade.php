@extends('layouts.app')

@section('title', 'Weighing Records')
@section('description', 'Review delivery weights recorded for completed trips.')

@section('content')
    <section aria-labelledby="factory-weighing-records-heading">
        <div class="mb-6">
            <p class="text-sm text-slate-500">Factory operations</p>
            <h2 id="factory-weighing-records-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Weighing Records
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                Gross, tare, and net weights recorded after a trip was weighed.
            </p>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold text-slate-900">Completed Weighings</h3>
                <p class="mt-1 text-sm text-slate-500">Completed trips and their weighbridge ticket details.</p>
            </div>

            @if ($records->isEmpty())
                <div class="px-6 py-14 text-center sm:px-10">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                        <x-icon name="clipboard-list" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">No weighing records yet</h3>
                    <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                        Completed weighing records will appear here after warehouse staff record trip weights.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-[72rem] w-full text-sm">
                        <caption class="sr-only">Weighing records for completed trips</caption>
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Weighed</th>
                                <th scope="col" class="px-5 py-3.5">Trip</th>
                                <th scope="col" class="px-5 py-3.5">Request</th>
                                <th scope="col" class="px-5 py-3.5">Farmer</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Gross (tons)</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Tare (tons)</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Net (tons)</th>
                                <th scope="col" class="px-5 py-3.5">Ticket</th>
                                <th scope="col" class="px-5 py-3.5">Recorded by</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($records as $record)
                                <tr class="transition-colors hover:bg-slate-50/80">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="block font-medium text-slate-800">
                                            {{ $record->weighed_at?->format('M j, Y') }}
                                        </span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $record->weighed_at?->format('g:i A') }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">
                                        #{{ $record->tripAssignment?->trip_number ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $record->tripAssignment?->supplyRequest?->request_number ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $record->tripAssignment?->supplyRequest?->farmer?->name ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums text-slate-700">
                                        {{ number_format((float) $record->gross_weight_tons, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums text-slate-700">
                                        {{ number_format((float) $record->tare_weight_tons, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums text-emerald-700">
                                        {{ number_format((float) $record->net_weight_tons, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="rounded-md bg-slate-100 px-2.5 py-1 font-mono text-xs font-medium text-slate-700">
                                            {{ $record->weighbridge_ticket_number ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        {{ $record->recorder?->name ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($records->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $records->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
