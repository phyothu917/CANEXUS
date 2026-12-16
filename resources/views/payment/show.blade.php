@extends('layouts.app')

@section('title', 'Payment Details')

@section('content')
    @php
        $payment = $data;
        $statusKey = $payment->paymentStatus?->key ?? 'unknown';
        $statusStyle = match ($statusKey) {
            'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'failed' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'refunded' => 'bg-violet-50 text-violet-700 ring-violet-200',
            default => 'bg-blue-50 text-blue-700 ring-blue-200',
        };
    @endphp

    <section class="mx-auto max-w-5xl">
        <div class="mb-6">
            <a href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-slate-900">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to payments
            </a>
            <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-slate-500">Payment record</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ $payment->transaction_reference ?: 'Payment #' . $payment->id }}
                    </h2>
                </div>
                <span class="inline-flex rounded-full px-3 py-1.5 text-sm font-semibold ring-1 ring-inset {{ $statusStyle }}">
                    {{ $payment->paymentStatus?->label ?? 'Unknown' }}
                </span>
                @if ($statusKey === 'pending')
                    @can('update', $payment)
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('role.payments.mark-paid', [
                                'roleSlug' => request()->route('roleSlug'),
                                'id' => $payment->id,
                            ]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-primary">Mark as paid</button>
                            </form>
                            <form method="POST" action="{{ route('role.payments.cancel', [
                                'roleSlug' => request()->route('roleSlug'),
                                'id' => $payment->id,
                            ]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-secondary">Cancel pending payment</button>
                            </form>
                        </div>
                    @endcan
                @endif
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            <section class="surface-card p-5 lg:col-span-2" aria-labelledby="payment-summary-heading">
                <h3 id="payment-summary-heading" class="text-sm font-semibold text-slate-900">Payment summary</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Farmer</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $payment->farmer?->name ?? 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Factory</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $payment->factory?->name ?? 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Amount</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-slate-900">
                            {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Payment method</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $payment->payment_method_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Paid at</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $payment->paid_at?->format('d M Y, h:i A') ?? 'Not paid yet' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Recorded by</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $payment->recorder?->name ?? 'Unavailable' }}</dd>
                    </div>
                    @if ($payment->provider_name || $payment->account_holder_name || $payment->account_number)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Saved destination</dt>
                            <dd class="mt-1 text-sm text-slate-700">
                                {{ collect([
                                    $payment->provider_name,
                                    $payment->account_holder_name,
                                    $payment->account_number,
                                ])->filter()->implode(' · ') }}
                            </dd>
                        </div>
                    @endif
                    @if ($payment->notes)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Notes</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $payment->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="surface-card p-5" aria-labelledby="audit-heading">
                <h3 id="audit-heading" class="text-sm font-semibold text-slate-900">Record information</h3>
                <dl class="mt-4 space-y-4">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Created</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $payment->created_at?->format('d M Y, h:i A') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Last updated</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $payment->updated_at?->format('d M Y, h:i A') }}</dd>
                    </div>
                </dl>
                <p class="mt-5 rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-600">
                    Payment records are retained for audit history and cannot be edited or deleted from this screen.
                </p>
            </section>
        </div>

        @if ($payment->proof)
            <section class="surface-card mt-5 p-5 sm:p-6" aria-labelledby="payment-proof-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 id="payment-proof-heading" class="text-sm font-semibold text-slate-900">Payment proof</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $payment->proof->original_filename }}</p>
                    </div>
                    <a href="{{ route('payments.proof', ['payment' => $payment->id]) }}"
                        target="_blank" rel="noopener noreferrer"
                        class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                        Open full size
                    </a>
                </div>
                <img src="{{ route('payments.proof', ['payment' => $payment->id]) }}"
                    alt="Payment proof screenshot"
                    class="mt-4 max-h-[32rem] max-w-full rounded-xl border border-slate-200 object-contain">
            </section>
        @endif

        <section class="surface-card mt-5 overflow-hidden" aria-labelledby="allocations-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 id="allocations-heading" class="text-sm font-semibold text-slate-900">Delivery allocations</h3>
            </div>
            @if ($payment->allocations->isEmpty())
                <p class="px-6 py-8 text-center text-sm text-slate-500">No delivery allocations are recorded.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[38rem] text-left">
                        <thead>
                            <tr>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium sm:px-6">Supply request</th>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Allocated amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($payment->allocations as $allocation)
                                <tr>
                                    <td class="px-5 py-4 text-sm font-medium text-slate-700 sm:px-6">
                                        {{ $allocation->deliveryPayable?->deliveryRecord?->tripAssignment?->supplyRequest?->request_number
                                            ?? 'Delivery #' . $allocation->delivery_payable_id }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold tabular-nums text-slate-900">
                                        {{ number_format((float) $allocation->allocated_amount, 2) }}
                                        {{ $payment->currency }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </section>
@endsection
