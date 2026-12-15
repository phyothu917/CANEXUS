@extends('layouts.app')

@section('title', 'Stock In')
@section('description', 'Review incoming stock recorded from completed weighbridge operations.')

@section('content')
    <section aria-labelledby="stock-in-heading">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Warehouse operations</p>
                <h2 id="stock-in-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Stock In
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Incoming stock is recorded automatically from the net weight of each completed delivery.
                </p>
            </div>
            <div class="surface-card px-5 py-3">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Current stock</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($stockBalance, 2) }} tons</p>
            </div>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold text-slate-900">Incoming stock transactions</h3>
                <p class="mt-1 text-sm text-slate-500">Net weight received, linked to its delivery and weighbridge ticket.</p>
            </div>

            @if ($transactions->isEmpty())
                <div class="px-6 py-14 text-center sm:px-10">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                        <x-icon name="clipboard-list" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">No stock-in transactions yet</h3>
                    <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                        Complete a delivery weighing operation to add its net weight to warehouse stock.
                    </p>
                    <a href="{{ route('role.weighing.pending', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-amber-700 transition hover:text-amber-800">
                        Go to Weighing Operations
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-[76rem] w-full text-sm">
                        <caption class="sr-only">Incoming stock transactions</caption>
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Received</th>
                                <th scope="col" class="px-5 py-3.5">Request</th>
                                <th scope="col" class="px-5 py-3.5">Trip</th>
                                <th scope="col" class="px-5 py-3.5">Farmer</th>
                                <th scope="col" class="px-5 py-3.5">Weighbridge ticket</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Quantity</th>
                                <th scope="col" class="px-5 py-3.5">Recorded by</th>
                                <th scope="col" class="px-5 py-3.5">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transactions as $transaction)
                                <tr class="transition-colors hover:bg-slate-50/80">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="block font-medium text-slate-800">
                                            {{ $transaction->transaction_date?->format('M j, Y') }}
                                        </span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $transaction->transaction_date?->format('g:i A') }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        {{ $transaction->deliveryRecord?->tripAssignment?->supplyRequest?->request_number ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="font-semibold text-slate-900">
                                            #{{ $transaction->deliveryRecord?->tripAssignment?->trip_number ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $transaction->deliveryRecord?->tripAssignment?->supplyRequest?->farmer?->name ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="rounded-md bg-slate-100 px-2.5 py-1 font-mono text-xs font-medium text-slate-700">
                                            {{ $transaction->deliveryRecord?->weighbridge_ticket_number ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="font-semibold tabular-nums text-emerald-700">
                                            +{{ number_format((float) $transaction->quantity_tons, 2) }}
                                        </span>
                                        <span class="ml-1 text-xs text-slate-500">tons</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        {{ $transaction->recorder?->name ?? '—' }}
                                    </td>
                                    <td class="max-w-xs px-5 py-4 text-slate-600">
                                        <span class="line-clamp-2 cursor-help"
                                            title="{{ $transaction->notes ?: 'No notes' }}" tabindex="0">
                                            {{ $transaction->notes ?: '—' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($transactions->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $transactions->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
