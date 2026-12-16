@extends('layouts.public')

@section('title', 'Payment Details')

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

        if ($detailsType === 'pending') {
            $supplyRequest = $pendingPayment['supplyRequest'];
            $title = $supplyRequest->request_number;
            $subtitle = $supplyRequest->factory?->name ?? 'Factory unavailable';
            $farmName = $supplyRequest->farm_name_snapshot ?? $supplyRequest->farm_location;
            if ($farmName) {
                $subtitle .= ' · ' . $farmName;
            }
            $statusKey = 'pending';
            $statusLabel = 'Pending';
            $summaryLabel = 'Unpaid balance';
            $summaryAmount = number_format((float) $pendingPayment['amount'], 2) . ' ' . $pendingPayment['currency'];
            $deliveryItems = $pendingPayment['deliveryPayables']->map(function ($payable) {
                $balanceDue = max(0, (float) $payable->net_payable - (float) ($payable->reserved_amount ?? 0));

                return [
                    'payable' => $payable,
                    'deliveryRecord' => $payable->deliveryRecord,
                    'additionalDetails' => [
                        [
                            'label' => 'Already allocated',
                            'value' => number_format((float) ($payable->reserved_amount ?? 0), 2) . ' ' . $payable->currency,
                        ],
                        [
                            'label' => 'Balance due',
                            'value' => number_format($balanceDue, 2) . ' ' . $payable->currency,
                        ],
                    ],
                ];
            })->values();
        } else {
            $statusKey = $paymentDetail->paymentStatus?->key ?? 'unknown';
            $statusLabel = $paymentDetail->paymentStatus?->label ?? 'Unknown';
            $statusStyle = $statusStyles[$statusKey] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
            $supplyRequestNumbers = $paymentDetail->allocations
                ->map(fn ($allocation) => $allocation->deliveryPayable?->deliveryRecord?->tripAssignment?->supplyRequest?->request_number)
                ->filter()
                ->unique()
                ->values();
            $title = $supplyRequestNumbers->isNotEmpty()
                ? $supplyRequestNumbers->implode(', ')
                : ($paymentDetail->transaction_reference ?: 'Payment #' . $paymentDetail->id);
            $subtitle = $paymentDetail->factory?->name ?? 'Factory unavailable';
            $summaryLabel = 'Payment amount';
            $summaryAmount = number_format((float) $paymentDetail->amount, 2) . ' ' . $paymentDetail->currency;
            $deliveryItems = $paymentDetail->allocations->map(function ($allocation) use ($paymentDetail) {
                $payable = $allocation->deliveryPayable;
                $deliveryRecord = $payable?->deliveryRecord;

                if (! $payable || ! $deliveryRecord) {
                    return null;
                }

                return [
                    'payable' => $payable,
                    'deliveryRecord' => $deliveryRecord,
                    'additionalDetails' => [[
                        'label' => 'Allocation amount',
                        'value' => number_format((float) $allocation->allocated_amount, 2) . ' ' . $paymentDetail->currency,
                    ]],
                ];
            })->filter()->values();
        }

        $statusStyle = $statusStyles[$statusKey] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
    @endphp

    <section class="min-h-screen bg-[#F8F3E9] py-8 sm:py-10">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <nav class="mb-5 text-xs font-medium text-[#7B7D78]" aria-label="Breadcrumb">
                <a href="{{ route('my-payments.index') }}" class="transition hover:text-[#A47C2D]">My Payments</a>
                <span class="mx-2 text-[#C8BEAA]">/</span>
                <span class="text-[#344054]">Details</span>
            </nav>

            <a href="{{ route('my-payments.index') }}"
                class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-[#805E20] transition hover:text-[#A47C2D]">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to My Payments
            </a>

            <article class="overflow-hidden rounded-2xl border border-[#E7DECD] bg-white shadow-sm">
                <header class="flex flex-wrap items-start justify-between gap-4 px-5 py-5 sm:px-7">
                    <div class="min-w-0">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyle }}">
                            {{ $statusLabel }}
                        </span>
                        <h1 class="mt-3 break-words text-2xl font-bold tracking-tight text-[#344054]">{{ $title }}</h1>
                        <p class="mt-1 text-sm text-[#7C8491]">{{ $subtitle }}</p>
                        @if ($detailsType === 'payment')
                            <p class="mt-1 text-xs text-[#8A8F98]">
                                {{ ($paymentDetail->paid_at ?? $paymentDetail->created_at)?->format('d M Y, h:i A') }}
                                <span class="mx-1 text-[#C8BEAA]">·</span>
                                {{ $paymentDetail->payment_method_snapshot }}
                                @if ($paymentDetail->provider_name)
                                    <span class="mx-1 text-[#C8BEAA]">·</span>
                                    {{ $paymentDetail->provider_name }}
                                @endif
                            </p>
                        @else
                            <p class="mt-1 text-xs text-[#8A8F98]">
                                Approved supply request · {{ $pendingPayment['deliveryCount'] }}
                                {{ \Illuminate\Support\Str::plural('delivery', $pendingPayment['deliveryCount']) }}
                                with an unpaid balance
                            </p>
                        @endif
                    </div>
                    <div class="rounded-xl bg-[#FCFAF5] px-4 py-3 text-right">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#8A8F98]">{{ $summaryLabel }}</p>
                        <p class="mt-1 text-xl font-bold tabular-nums text-[#344054]">{{ $summaryAmount }}</p>
                    </div>
                </header>

                @if ($detailsType === 'payment' && $paymentDetail->proof)
                    <div class="border-t border-[#F1ECE2] px-5 py-3 sm:px-7">
                        <a class="inline-flex items-center gap-2 text-sm font-semibold text-[#A47C2D] transition hover:text-[#805E20]"
                            href="{{ route('payments.proof', ['payment' => $paymentDetail->id]) }}"
                            target="_blank" rel="noopener noreferrer">
                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                            View payment proof
                        </a>
                    </div>
                @endif

                <section class="border-t border-[#F1ECE2] bg-[#FCFAF5] px-4 py-5 sm:px-7"
                    aria-labelledby="delivery-breakdown-heading">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 id="delivery-breakdown-heading" class="text-lg font-bold text-[#344054]">Delivery breakdown</h2>
                            <p class="mt-1 text-sm text-[#8A8F98]">Weights, cane value, deductions, and amounts for each delivery.</p>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-[#725A2C] ring-1 ring-inset ring-[#E7DECD]">
                            {{ $deliveryItems->count() }} {{ \Illuminate\Support\Str::plural('delivery', $deliveryItems->count()) }}
                        </span>
                    </div>

                    @if ($deliveryItems->isEmpty())
                        <div class="rounded-xl border border-dashed border-[#D9C89F] bg-white px-5 py-8 text-center text-sm text-[#8A8F98]">
                            No delivery breakdown is available for this entry.
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($deliveryItems as $deliveryItem)
                                @include('farmer.payments.partials.delivery-breakdown-card', [
                                    'payable' => $deliveryItem['payable'],
                                    'deliveryRecord' => $deliveryItem['deliveryRecord'],
                                    'additionalDetails' => $deliveryItem['additionalDetails'],
                                ])
                            @endforeach
                        </div>
                    @endif
                </section>
            </article>
        </div>
    </section>
@endsection
