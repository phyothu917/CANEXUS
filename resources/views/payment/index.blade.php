@extends('layouts.app')

@section('title', 'Payment Management')
@section('description', 'Record and review payments allocated to farmer delivery payables.')

@section('content')
    @php
        $activePaymentTab = in_array(request('tab'), ['outstanding', 'history'], true)
            ? request('tab')
            : 'outstanding';
        $statusStyles = [
            'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'processing' => 'bg-blue-50 text-blue-700 ring-blue-200',
            'failed' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'refunded' => 'bg-violet-50 text-violet-700 ring-violet-200',
        ];
        $statuses = [
            'pending' => 'Pending',
            'paid' => 'Paid',
            'processing' => 'Processing',
            'failed' => 'Failed',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
        ];
    @endphp

    <section aria-labelledby="payment-management-heading"
        x-data="{
            paymentModalOpen: false,
            paymentRequest: null,
            paymentMethodKey: '',
            paidAt: @js(now()->format('Y-m-d\TH:i')),
            notes: '',
            paymentProofName: '',
            copyFeedback: '',
            allocations: [],
            scrollLockStyles: null,
            openPaymentModal(request) {
                this.paymentRequest = request;
                this.allocations = (request.paymentItems || []).map(item => ({
                    ...item,
                    amount: item.remainingAmount,
                    selected: true,
                }));
                this.paymentMethodKey = request.preferredMethodKey || @js($paymentMethods->first()?->key ?? '');
                this.paidAt = @js(now()->format('Y-m-d\TH:i'));
                this.notes = '';
                this.paymentProofName = '';
                this.copyFeedback = '';
                this.paymentModalOpen = true;
                this.$nextTick(() => {
                    if (!request.needsCalculation && this.$refs.paymentProof) {
                        this.$refs.paymentProof.value = '';
                    }
                    if (request.needsCalculation) {
                        this.$refs.calculatePayables?.focus();
                    } else {
                        this.$refs.paymentMethod?.focus();
                    }
                });
            },
            paymentTotal() {
                return this.allocations
                    .filter(allocation => allocation.selected)
                    .reduce((total, allocation) => total + Number(allocation.amount || 0), 0);
            },
            hasSelectedAllocations() {
                return this.allocations.some(allocation => allocation.selected);
            },
            async copyAccountNumber() {
                if (!this.paymentRequest?.accountNumber) {
                    return;
                }

                try {
                    await navigator.clipboard.writeText(this.paymentRequest.accountNumber);
                    this.copyFeedback = 'Copied';
                } catch {
                    this.copyFeedback = 'Copy unavailable. Select the account number to copy it.';
                }
            },
            syncPageScrollLock() {
                if (this.paymentModalOpen && this.scrollLockStyles === null) {
                    this.scrollLockStyles = {
                        body: document.body.style.overflow,
                        html: document.documentElement.style.overflow,
                    };
                    document.body.style.overflow = 'hidden';
                    document.documentElement.style.overflow = 'hidden';
                } else if (!this.paymentModalOpen && this.scrollLockStyles !== null) {
                    document.body.style.overflow = this.scrollLockStyles.body;
                    document.documentElement.style.overflow = this.scrollLockStyles.html;
                    this.scrollLockStyles = null;
                }
            },
        }">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Factory finance</p>
                <h2 id="payment-management-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Payment Management
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Record farmer payouts and apply them to weighed delivery payables.
                </p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Please review the payment details.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="surface-card overflow-hidden">
            <nav class="flex overflow-x-auto border-b border-slate-100 px-3 sm:px-5" aria-label="Payment sections">
                @foreach ([
                    'outstanding' => ['Outstanding Payments', 'wallet'],
                    'history' => ['Payment History', 'history'],
                ] as $tab => [$label, $icon])
                    <a href="{{ route('role.payments.index', [
                        'roleSlug' => request()->route('roleSlug'),
                        'tab' => $tab,
                    ]) }}"
                        @class([
                            'flex shrink-0 items-center gap-2 border-b-2 px-4 py-4 text-sm font-medium',
                            'border-amber-500 text-slate-900' => $activePaymentTab === $tab,
                            'border-transparent text-slate-500 hover:text-slate-800' => $activePaymentTab !== $tab,
                        ])
                        @if ($activePaymentTab === $tab) aria-current="page" @endif>
                        <x-icon name="{{ $icon }}" class="h-4 w-4" />
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="mt-6">
            @if ($activePaymentTab === 'outstanding')
                <section class="surface-card overflow-hidden" aria-labelledby="outstanding-balance-heading">
                    <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 id="outstanding-balance-heading" class="text-lg font-semibold text-slate-900">
                                    Outstanding Balance
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    All delivered and weighed supply requests with their payable and payment balance.
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Outstanding total</p>
                                <p class="mt-1 text-sm font-semibold tabular-nums text-slate-900">
                                    @forelse ($outstandingTotals as $currency => $amount)
                                        <span class="mr-2 whitespace-nowrap">
                                            {{ number_format((float) $amount, 2) }} {{ $currency }}
                                        </span>
                                    @empty
                                        0.00 MMK
                                    @endforelse
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $supplyRequestCount }} {{ \Illuminate\Support\Str::plural('supply request', $supplyRequestCount) }}
                                    · {{ $outstandingSupplyRequestCount }} with a balance due
                                </p>
                            </div>
                        </div>
                    </div>

                    @if ($supplyRequestRows !== [])
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[68rem] text-left">
                                <thead>
                                    <tr>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium sm:px-6">Supply Request</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Farmer</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Weighed deliveries</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Net payable</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Allocated</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Outstanding</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium sm:px-6">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($supplyRequestRows as $row)
                                        @php
                                            $supplyRequest = $row['supplyRequest'];
                                        @endphp
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4 sm:px-6">
                                                <p class="text-sm font-semibold text-slate-900">
                                                    {{ $supplyRequest->request_number }}
                                                </p>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    {{ $supplyRequest->farm_name_snapshot ?? $supplyRequest->farm_location }}
                                                </p>
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-slate-700">
                                                {{ $supplyRequest->farmer?->name ?? 'Farmer unavailable' }}
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                                <p>{{ number_format($row['deliveredWeightTons'], 2) }} tons</p>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    {{ $row['deliveryCount'] }} {{ \Illuminate\Support\Str::plural('delivery', $row['deliveryCount']) }}
                                                    · Latest weigh-in {{ $row['latestWeighedAt']?->format('d M Y') ?? 'unavailable' }}
                                                </p>
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm tabular-nums text-slate-700">
                                                @if ($row['currency'] !== null)
                                                    {{ $row['netPayable'] }} {{ $row['currency'] }}
                                                @else
                                                    <span class="text-slate-400">Not calculated</span>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm tabular-nums text-slate-600">
                                                @if ($row['currency'] !== null)
                                                    {{ $row['allocated'] }} {{ $row['currency'] }}
                                                @else
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold tabular-nums text-slate-900">
                                                @if ($row['currency'] !== null)
                                                    {{ $row['outstanding'] }} {{ $row['currency'] }}
                                                @else
                                                    <span class="text-slate-400">Not calculated</span>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                                @if ($row['payableIds'] !== [] || $row['hasUncalculatedDeliveries'])
                                                    @can('create', \App\Models\Payment::class)
                                                        <button type="button" class="btn-secondary inline-flex"
                                                            data-payment-request="{{ json_encode($row['modalData']) }}"
                                                            x-init="if (@js((int) session('open_payment_request_id', 0) === (int) $supplyRequest->id)) openPaymentModal(JSON.parse($el.dataset.paymentRequest))"
                                                            @click="openPaymentModal(JSON.parse($event.currentTarget.dataset.paymentRequest))">
                                                            Make Payment
                                                        </button>
                                                    @endcan
                                                @elseif ($row['currency'] !== null)
                                                    <span class="text-sm text-emerald-700">No balance due</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="px-6 py-10 text-center">
                            <h4 class="text-sm font-semibold text-slate-800">No delivered and weighed supply requests</h4>
                            <p class="mt-1 text-sm text-slate-500">Supply requests will appear here after their deliveries are weighed.</p>
                        </div>
                    @endif
                </section>

            @else
                <section aria-labelledby="payment-history-heading">
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h3 id="payment-history-heading" class="text-lg font-semibold text-slate-900">Payment History</h3>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $paymentservice->total() }} {{ \Illuminate\Support\Str::plural('payment record', $paymentservice->total()) }}
                            </p>
                        </div>
                    </div>
                    <div class="surface-card overflow-hidden">
                        <form method="GET" action="{{ route('role.payments.index', [
                            'roleSlug' => request()->route('roleSlug'),
                            'tab' => 'history',
                        ]) }}"
                            class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                            <div class="min-w-[14rem] flex-1">
                                <label for="search" class="field-label">Search</label>
                                <input id="search" name="search" value="{{ request('search') }}" class="form-input w-full"
                                    placeholder="Farmer, reference, or provider">
                            </div>
                            <div class="min-w-40">
                                <label for="status" class="field-label">Status</label>
                                <select id="status" name="status" class="form-input w-full">
                                    <option value="">All statuses</option>
                                    @foreach ($statuses as $key => $label)
                                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn-secondary">Filter</button>
                            @if (request()->filled('search') || request()->filled('status'))
                                <a href="{{ route('role.payments.index', [
                                    'roleSlug' => request()->route('roleSlug'),
                                    'tab' => 'history',
                                ]) }}"
                                    class="text-sm font-medium text-slate-600 hover:text-slate-900">Clear</a>
                            @endif
                        </form>

                        @if ($paymentservice->isNotEmpty())
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[60rem] text-left">
                                    <thead>
                                        <tr>
                                            <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium sm:px-6">Payment</th>
                                            <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Farmer</th>
                                            <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Method</th>
                                            <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Amount</th>
                                            <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Status</th>
                                            <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium sm:px-6">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($paymentservice as $payment)
                                            @php
                                                $statusKey = $payment->paymentStatus?->key ?? 'unknown';
                                                $statusStyle = $statusStyles[$statusKey] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
                                            @endphp
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                                    <p class="text-sm font-semibold text-slate-900">
                                                        {{ $payment->transaction_reference ?: 'Payment #' . $payment->id }}
                                                    </p>
                                                    <p class="mt-1 text-xs text-slate-500">
                                                        {{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y, h:i A') }}
                                                    </p>
                                                    @if ($payment->proof)
                                                        <a class="mt-1 inline-flex text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                                                            href="{{ route('payments.proof', ['payment' => $payment->id]) }}"
                                                            target="_blank" rel="noopener noreferrer">
                                                            View screenshot
                                                        </a>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-slate-700">
                                                    {{ $payment->farmer?->name ?? 'Farmer unavailable' }}
                                                </td>
                                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                                    {{ $payment->payment_method_snapshot }}
                                                </td>
                                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold tabular-nums text-slate-900">
                                                    {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}
                                                </td>
                                                <td class="whitespace-nowrap px-5 py-4">
                                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyle }}">
                                                        {{ $payment->paymentStatus?->label ?? 'Unknown' }}
                                                    </span>
                                                </td>
                                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                                    <a class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                                                        href="{{ route('role.payments.show', [
                                                            'roleSlug' => request()->route('roleSlug'),
                                                            'id' => $payment->id,
                                                        ]) }}">
                                                        View
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $paymentservice->links() }}</div>
                        @else
                            <div class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                    <x-icon name="wallet" class="h-6 w-6" />
                                </span>
                                <h3 class="mt-4 text-base font-semibold text-slate-800">No payment records found</h3>
                                <p class="mt-1 text-sm text-slate-500">Recorded farmer payments will appear here.</p>
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <div x-cloak x-show="paymentModalOpen" x-transition.opacity
            x-on:keydown.escape.window="paymentModalOpen = false"
            x-effect="syncPageScrollLock()"
            class="fixed inset-0 z-[70] flex items-center justify-center overflow-hidden p-4 sm:p-6"
            role="presentation">
            <div class="absolute inset-0 bg-slate-950/50" @click="paymentModalOpen = false"></div>
            <section x-show="paymentModalOpen" x-transition
                class="relative z-10 my-auto flex max-h-[calc(100vh-2rem)] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
                role="dialog" aria-modal="true" aria-labelledby="make-payment-title" @click.stop>
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-100 bg-white px-5 py-4 sm:px-7">
                    <div>
                        <h2 id="make-payment-title" class="text-lg font-semibold tracking-tight text-slate-900">Make payment</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            <span class="font-medium text-slate-700" x-text="paymentRequest?.farmerName ?? ''"></span>
                            <span class="mx-1">·</span>
                            <span x-text="paymentRequest?.requestNumber ?? ''"></span>
                        </p>
                    </div>
                    <button type="button" class="icon-button" aria-label="Close payment dialog"
                        @click="paymentModalOpen = false">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </header>

                <template x-if="paymentRequest?.needsCalculation">
                    <form method="POST" class="flex min-h-0 flex-1 flex-col"
                        action="{{ route('role.payments.prepare', ['roleSlug' => request()->route('roleSlug')]) }}">
                        @csrf
                        <input type="hidden" name="supply_request_id" :value="paymentRequest.supplyRequestId">
                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-7">
                            <div class="relative overflow-hidden rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3.5 shadow-sm">
                                <span class="absolute inset-y-0 left-0 w-1 bg-amber-400"></span>
                                <div class="flex items-start justify-between gap-4 pl-1">
                                    <div class="min-w-0 flex-1">
                                        <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-amber-800">
                                            <x-icon name="check-circle" class="h-4 w-4" />
                                            Farmer prefers
                                        </p>
                                        <p class="mt-1 text-lg font-semibold text-slate-900"
                                            x-text="paymentRequest?.preferredMethodLabel ?? 'Not provided by farmer'"></p>
                                        <template x-if="['bank-transfer', 'mobile-wallet'].includes(paymentRequest?.preferredMethodKey)">
                                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                                <div class="flex min-w-0 items-baseline gap-2">
                                                    <span class="shrink-0 text-sm text-amber-800">Account holder</span>
                                                    <span class="truncate text-sm font-medium text-slate-900"
                                                        x-text="paymentRequest?.accountHolderName || 'Not provided'"></span>
                                                </div>
                                                <div class="flex min-w-0 flex-wrap items-baseline gap-2">
                                                    <span class="shrink-0 text-sm text-amber-800">Account number</span>
                                                    <span class="font-mono text-sm font-medium text-slate-900"
                                                        x-text="paymentRequest?.accountNumber || 'Not provided'"></span>
                                                    <button type="button" class="rounded p-1 text-slate-500 hover:bg-amber-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                                                        x-show="paymentRequest?.accountNumber"
                                                        @click="copyAccountNumber()"
                                                        aria-label="Copy account number"
                                                        title="Copy account number">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                            <rect x="8" y="8" width="13" height="13" rx="2" />
                                                            <path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                        <p x-show="copyFeedback" x-text="copyFeedback"
                                            class="mt-1 text-xs font-medium text-emerald-700" aria-live="polite"></p>
                                    </div>
                                    <x-icon name="wallet" class="mt-1 h-6 w-6 shrink-0 text-amber-700" />
                                </div>
                            </div>
                            <div class="rounded-xl border border-slate-200 px-3 py-3">
                                <p class="text-sm font-semibold text-slate-800">Calculate delivery payables</p>
                                <p class="mt-1 text-xs leading-5 text-slate-500">
                                    Based on actual net weight and the factory cane price, transport, and labor settings effective at weigh-in.
                                </p>
                                <p class="mt-2 text-sm font-medium text-slate-700">
                                    Total weighed:
                                    <span class="font-semibold text-slate-900"
                                        x-text="Number(paymentRequest?.deliveredWeightTons ?? 0).toFixed(2) + ' tons'"></span>
                                </p>
                            </div>
                        </div>
                        <footer class="flex shrink-0 justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-7">
                            <button type="button" class="btn-secondary" @click="paymentModalOpen = false">Cancel</button>
                            <button type="submit" class="btn-primary px-4 py-2" x-ref="calculatePayables">
                                Calculate and continue
                            </button>
                        </footer>
                    </form>
                </template>

                <template x-if="!paymentRequest?.needsCalculation">
                    <form method="POST" enctype="multipart/form-data" class="flex min-h-0 flex-1 flex-col"
                        action="{{ route('role.payments.store', ['roleSlug' => request()->route('roleSlug')]) }}">
                        @csrf
                        <input type="hidden" name="payment_status_key" value="paid">
                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-7">
                            <div class="relative overflow-hidden rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3.5 shadow-sm">
                                <span class="absolute inset-y-0 left-0 w-1 bg-amber-400"></span>
                                <div class="flex items-start justify-between gap-4 pl-1">
                                    <div class="min-w-0 flex-1">
                                        <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-amber-800">
                                            <x-icon name="check-circle" class="h-4 w-4" />
                                            Farmer prefers
                                        </p>
                                        <p class="mt-1 text-lg font-semibold text-slate-900"
                                            x-text="paymentRequest?.preferredMethodLabel ?? 'Not provided by farmer'"></p>
                                        <template x-if="['bank-transfer', 'mobile-wallet'].includes(paymentRequest?.preferredMethodKey)">
                                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                                <div class="flex min-w-0 items-baseline gap-2">
                                                    <span class="shrink-0 text-sm text-amber-800">Account holder</span>
                                                    <span class="truncate text-sm font-medium text-slate-900"
                                                        x-text="paymentRequest?.accountHolderName || 'Not provided'"></span>
                                                </div>
                                                <div class="flex min-w-0 flex-wrap items-baseline gap-2">
                                                    <span class="shrink-0 text-sm text-amber-800">Account number</span>
                                                    <span class="font-mono text-sm font-medium text-slate-900"
                                                        x-text="paymentRequest?.accountNumber || 'Not provided'"></span>
                                                    <button type="button" class="rounded p-1 text-slate-500 hover:bg-amber-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                                                        x-show="paymentRequest?.accountNumber"
                                                        @click="copyAccountNumber()"
                                                        aria-label="Copy account number"
                                                        title="Copy account number">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                            <rect x="8" y="8" width="13" height="13" rx="2" />
                                                            <path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                        <p x-show="copyFeedback" x-text="copyFeedback"
                                            class="mt-1 text-xs font-medium text-emerald-700" aria-live="polite"></p>
                                    </div>
                                    <x-icon name="wallet" class="mt-1 h-6 w-6 shrink-0 text-amber-700" />
                                </div>
                            </div>
                            <div class="overflow-hidden rounded-xl border border-slate-200">
                                <div class="flex items-center justify-between gap-3 bg-slate-50 px-3 py-2.5">
                                    <h3 class="text-sm font-semibold text-slate-900">Allocations</h3>
                                    <p class="text-sm font-bold tabular-nums text-slate-900">
                                        <span x-text="paymentTotal().toLocaleString(undefined, {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2,
                                        })"></span>
                                        <span x-text="paymentRequest?.currency ?? ''"></span>
                                    </p>
                                </div>
                                <div class="max-h-40 divide-y divide-slate-100 overflow-y-auto">
                                    <template x-for="allocation in allocations" :key="allocation.id">
                                        <div class="flex items-center justify-between gap-3 px-3 py-2">
                                            <input type="hidden" name="selected_payables[]"
                                                :value="allocation.id" :disabled="!allocation.selected">
                                            <div class="flex min-w-0 items-center gap-2">
                                                <input type="checkbox" x-model="allocation.selected"
                                                    class="h-5 w-5 rounded-md border-slate-300 text-amber-600 focus:ring-amber-500"
                                                    :aria-label="'Include delivery payable ' + allocation.id">
                                                <div class="min-w-0">
                                                    <p class="truncate text-xs font-medium text-slate-800"
                                                        x-text="'Delivery payable #' + allocation.id"></p>
                                                    <p class="text-[11px] text-slate-500">
                                                        Due <span x-text="Number(allocation.remainingAmount).toLocaleString(undefined, {
                                                            minimumFractionDigits: 2,
                                                            maximumFractionDigits: 2,
                                                        })"></span>
                                                        <span x-text="paymentRequest?.currency ?? ''"></span>
                                                    </p>
                                                </div>
                                            </div>
                                            <label class="flex shrink-0 items-center gap-2 text-xs text-slate-600">
                                                <span class="sr-only">Payment amount</span>
                                                <div class="flex items-center rounded-lg border border-slate-300 bg-white focus-within:ring-2 focus-within:ring-amber-500/30">
                                                    <input type="number" min="0.01" step="0.01"
                                                        :required="allocation.selected"
                                                        :disabled="!allocation.selected"
                                                        class="form-input w-40 border-0 py-2 text-right text-sm tabular-nums shadow-none focus:ring-0 disabled:bg-slate-100 disabled:text-slate-400"
                                                        :name="'allocated_amounts[' + allocation.id + ']'"
                                                        x-model="allocation.amount"
                                                        :max="allocation.remainingAmount"
                                                        :aria-label="'Payment amount for delivery payable ' + allocation.id">
                                                    <span class="pr-3 text-xs font-medium text-slate-500"
                                                        x-text="paymentRequest?.currency ?? ''"></span>
                                                </div>
                                            </label>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="space-y-1">
                                    <label for="modal_payment_method_key" class="field-label">Payment method</label>
                                    <select id="modal_payment_method_key" name="payment_method_key"
                                        x-model="paymentMethodKey" x-ref="paymentMethod" class="form-input w-full" required>
                                        <option value="">Select method</option>
                                        @foreach ($paymentMethods as $method)
                                            <option value="{{ $method->key }}">{{ $method->value ?: $method->label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="space-y-1">
                                    <label for="modal_paid_at" class="field-label">Paid at</label>
                                    <input id="modal_paid_at" name="paid_at" type="datetime-local"
                                        x-model="paidAt" class="form-input w-full">
                                </div>
                                <div class="space-y-1.5 sm:col-span-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <label for="modal_payment_proof" class="field-label">Payment screenshot</label>
                                        <span class="text-[11px] text-slate-500">Optional · JPG, PNG, WebP · 5 MB max</span>
                                    </div>
                                    <label for="modal_payment_proof"
                                        class="group relative flex min-h-16 cursor-pointer items-center justify-between gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-3 transition hover:border-amber-400 hover:bg-amber-50/50 focus-within:ring-2 focus-within:ring-amber-500/30">
                                        <span class="flex min-w-0 items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-slate-500 shadow-sm ring-1 ring-slate-200 group-hover:text-amber-700">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path d="M12 16V4m0 0L7 9m5-5 5 5" />
                                                    <path d="M20 16.5v2A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-2" />
                                                </svg>
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-semibold text-slate-800">
                                                    <span class="text-amber-700">Choose file</span> or drag and drop
                                                </span>
                                                <span class="block truncate text-xs text-slate-500"
                                                    x-text="paymentProofName || 'No file chosen'"></span>
                                            </span>
                                        </span>
                                        <span class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm">
                                            Choose File
                                        </span>
                                        <input id="modal_payment_proof" name="proof" type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            x-ref="paymentProof"
                                            @change="paymentProofName = $event.target.files?.[0]?.name || ''"
                                            aria-label="Upload payment screenshot"
                                            class="absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0">
                                    </label>
                                    <x-input-error :messages="$errors->get('proof')" />
                                </div>
                                <details class="rounded-xl border border-slate-200 px-3 py-2 sm:col-span-2">
                                    <summary class="cursor-pointer text-xs font-semibold text-slate-600">
                                        Add a payment note
                                    </summary>
                                    <textarea id="modal_payment_notes" name="notes" rows="2" maxlength="2000"
                                        x-model="notes" class="form-input mt-2 w-full"
                                        placeholder="Optional internal note"></textarea>
                                </details>
                            </div>
                        </div>

                        <footer class="flex shrink-0 justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-7">
                            <button type="button" class="btn-secondary" @click="paymentModalOpen = false">Cancel</button>
                            <button type="submit" class="btn-primary px-4 py-2" :disabled="!hasSelectedAllocations()">
                                Confirm payment
                            </button>
                        </footer>
                    </form>
                </template>
            </section>
        </div>
    </section>
@endsection
