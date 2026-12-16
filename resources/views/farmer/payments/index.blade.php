@extends('layouts.public')

@section('title', 'My Payments')

@section('content')
    @php
        $statusStyles = [
            'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'processing' => 'bg-blue-50 text-blue-700 ring-blue-200',
            'failed' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'refunded' => 'bg-violet-50 text-violet-700 ring-violet-200',
        ];
    @endphp

    <section class="min-h-screen bg-[#F8F3E9] py-8 sm:py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <nav class="mb-5 text-xs font-medium text-[#7B7D78]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-[#A47C2D]">Home</a>
                <span class="mx-2 text-[#C8BEAA]">/</span>
                <span class="text-[#344054]">My Payments</span>
            </nav>

            <header class="mb-7 flex flex-wrap items-end justify-between gap-5">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#F0E4C9] text-[#A47C2D] ring-1 ring-inset ring-[#E5D5B4]">
                        <x-icon name="wallet" class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#A47C2D]">Farmer Portal</p>
                        <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#344054]">My Payments</h1>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-[#7C8491]">
                            Track payments from factories and see which deliveries each payment covers.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-[#E7DECD] bg-white px-4 py-3 shadow-sm">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F8F3E9] text-[#A47C2D]">
                        <x-icon name="clipboard-list" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#8A8F98]">Payment statuses</p>
                        <p class="text-lg font-bold leading-5 tabular-nums text-[#344054]">
                            {{ number_format($payments->total() + $pendingPayments->count()) }}
                        </p>
                    </div>
                </div>
            </header>

            <section class="overflow-hidden rounded-2xl border border-[#E7DECD] bg-white shadow-sm shadow-[#344054]/5"
                aria-labelledby="my-payments-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EEE9DF] px-5 py-5 sm:px-6">
                    <div>
                        <h2 id="my-payments-heading" class="text-lg font-bold text-[#344054]">All payment statuses</h2>
                        <p class="mt-1 text-sm text-[#8A8F98]">
                            Pending balances and recorded payments in one place.
                        </p>
                    </div>
                    @if ($payments->total() + $pendingPayments->count() > 0)
                        <span class="rounded-full bg-[#F8F3E9] px-3 py-1.5 text-xs font-semibold text-[#725A2C]">
                            {{ number_format($payments->total() + $pendingPayments->count()) }}
                            {{ \Illuminate\Support\Str::plural('entry', $payments->total() + $pendingPayments->count()) }}
                        </span>
                    @endif
                </div>

                @if ($payments->isEmpty() && $pendingPayments->isEmpty())
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F8F3E9] text-[#A47C2D] ring-1 ring-inset ring-[#EEE2CA]">
                            <x-icon name="wallet" class="h-7 w-7" />
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-[#344054]">No payment activity yet</h3>
                        <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-[#8A8F98]">
                            Pending delivery balances and recorded payments will appear here.
                        </p>
                    </div>
                @else
                    <div class="space-y-4 bg-[#FCFAF5] p-4 sm:p-6">
                        @foreach ($pendingPayments as $pendingPayment)
                            @php
                                $supplyRequest = $pendingPayment['supplyRequest'];
                            @endphp
                            <article class="rounded-xl border border-[#E7DECD] bg-white px-4 py-4 shadow-sm sm:px-5">
                                <div class="flex flex-wrap items-center justify-between gap-4">
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-100">
                                            <x-icon name="clipboard-list" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="font-semibold text-[#344054]">{{ $supplyRequest->request_number }}</h3>
                                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                                                    Pending
                                                </span>
                                            </div>
                                            <p class="mt-1 truncate text-sm text-[#596273]">
                                                {{ $supplyRequest->factory?->name ?? 'Factory unavailable' }}
                                                @if ($supplyRequest->farm_name_snapshot ?? $supplyRequest->farm_location)
                                                    <span class="mx-1 text-[#C8BEAA]">·</span>
                                                    {{ $supplyRequest->farm_name_snapshot ?? $supplyRequest->farm_location }}
                                                @endif
                                            </p>
                                            <p class="mt-1 text-xs text-[#8A8F98]">
                                                {{ $pendingPayment['deliveryCount'] }}
                                                {{ \Illuminate\Support\Str::plural('delivery', $pendingPayment['deliveryCount']) }}
                                                with an unpaid balance
                                            </p>
                                        </div>
                                    </div>
                                    <div class="ml-auto flex flex-wrap items-center justify-end gap-3">
                                        <div class="text-right">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-[#8A8F98]">Unpaid balance</p>
                                            <p class="mt-1 text-lg font-bold tabular-nums text-[#344054]">
                                                {{ number_format((float) $pendingPayment['amount'], 2) }}
                                                <span class="text-xs font-semibold text-[#7C8491]">{{ $pendingPayment['currency'] }}</span>
                                            </p>
                                        </div>
                                        <a href="{{ route('my-payments.supply-requests.show', ['supplyRequestId' => $supplyRequest->id]) }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#D9C89F] bg-white px-3 py-1.5 text-xs font-semibold text-[#805E20] transition hover:bg-[#F8F3E9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#A47C2D]">
                                            <x-icon name="eye" class="h-4 w-4" />
                                            View details
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                        @foreach ($payments as $payment)
                            @php
                                $statusKey = $payment->paymentStatus?->key ?? 'unknown';
                                $statusStyle = $statusStyles[$statusKey]
                                    ?? 'bg-slate-100 text-slate-600 ring-slate-200';
                                $supplyRequestNumbers = $payment->allocations
                                    ->map(fn ($allocation) => $allocation->deliveryPayable?->deliveryRecord?->tripAssignment?->supplyRequest?->request_number)
                                    ->filter()
                                    ->unique()
                                    ->values();
                                $paymentTitle = $supplyRequestNumbers->isNotEmpty()
                                    ? $supplyRequestNumbers->implode(', ')
                                    : ($payment->transaction_reference ?: 'Payment #' . $payment->id);
                            @endphp
                            <article class="rounded-xl border border-[#E7DECD] bg-white px-4 py-4 shadow-sm sm:px-5">
                                <div class="flex flex-wrap items-center justify-between gap-4">
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-100">
                                            <x-icon name="clipboard-list" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="font-semibold text-[#344054]">
                                                    {{ $paymentTitle }}
                                                </h3>
                                                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset {{ $statusStyle }}">
                                                    {{ $payment->paymentStatus?->label ?? 'Unknown' }}
                                                </span>
                                            </div>
                                            <p class="mt-1 truncate text-sm text-[#596273]">
                                                {{ $payment->factory?->name ?? 'Factory unavailable' }}
                                            </p>
                                            <p class="mt-1 text-xs text-[#8A8F98]">
                                                {{ $payment->allocations->count() }}
                                                {{ \Illuminate\Support\Str::plural('delivery', $payment->allocations->count()) }}
                                                covered by this payment
                                            </p>
                                        </div>
                                    </div>
                                    <div class="ml-auto flex flex-wrap items-center justify-end gap-3">
                                        <div class="text-right">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-[#8A8F98]">Payment amount</p>
                                            <p class="mt-1 text-lg font-bold tabular-nums text-[#344054]">
                                                {{ number_format((float) $payment->amount, 2) }}
                                                <span class="text-xs font-semibold text-[#7C8491]">{{ $payment->currency }}</span>
                                            </p>
                                        </div>
                                        <a href="{{ route('my-payments.payments.show', ['payment' => $payment->id]) }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#D9C89F] bg-white px-3 py-1.5 text-xs font-semibold text-[#805E20] transition hover:bg-[#F8F3E9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#A47C2D]">
                                            <x-icon name="eye" class="h-4 w-4" />
                                            View details
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    @if ($payments->hasPages())
                        <div class="border-t border-[#EEE9DF] px-5 py-4 sm:px-6">
                            {{ $payments->links() }}
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </section>
@endsection
