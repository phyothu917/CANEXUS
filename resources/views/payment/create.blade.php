@extends('layouts.app')

@section('title', 'Record Payment')
@section('description', 'Record a manual farmer payout and allocate it to delivery payables.')

@section('content')
    @php
        $selectedPayableIds = old('selected_payables', $defaultSelectedPayableIds);
        $selectedPayableIds = is_array($selectedPayableIds)
            ? array_map('strval', $selectedPayableIds)
            : [];
        $amountDefaults = $payables->mapWithKeys(fn ($payable) => [
            (string) $payable->id => old(
                'allocated_amounts.' . $payable->id,
                $payable->remaining_amount
            ),
        ])->all();
    @endphp

    <section class="mx-auto max-w-6xl">
        <div class="mb-6">
            <a href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-slate-900">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to payments
            </a>
            <h2 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Record a farmer payment</h2>
            <p class="mt-2 text-sm text-slate-500">
                A payment can cover multiple deliveries for one farmer. Partial allocations are supported.
            </p>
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

        <section class="surface-card mb-6 p-5 sm:p-6" aria-labelledby="payable-filter-heading">
            <h3 id="payable-filter-heading" class="text-sm font-semibold text-slate-900">Choose a farmer</h3>
            <p class="mt-1 text-sm text-slate-500">Load the eligible weighed deliveries for the selected factory and farmer.</p>
            <form method="GET" action="{{ route('role.payments.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="mt-5 grid gap-4 sm:grid-cols-3">
                <div class="space-y-1.5">
                    <label for="factory_id" class="field-label">Factory</label>
                    <select id="factory_id" name="factory_id" class="form-input w-full" required>
                        <option value="">Select factory</option>
                        @foreach ($factories as $factory)
                            <option value="{{ $factory->id }}" @selected((int) $selectedFactoryId === (int) $factory->id)>
                                {{ $factory->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="farmer_id" class="field-label">Farmer with outstanding deliveries</label>
                    <select id="farmer_id" name="farmer_id" class="form-input w-full"
                        @disabled($selectedFactoryId === null) required>
                        <option value="">Select farmer</option>
                        @foreach ($farmers as $farmer)
                            <option value="{{ $farmer->id }}" @selected((int) $selectedFarmerId === (int) $farmer->id)>
                                {{ $farmer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-secondary w-full">Load deliveries</button>
                </div>
            </form>
        </section>

        @if ($selectedFactoryId !== null && $selectedFarmerId !== null)
            @if ($payables->isEmpty())
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-8 text-center text-sm text-slate-600">
                    This farmer has no outstanding delivery payables at this factory.
                </div>
            @else
                <form method="POST" action="{{ route('role.payments.store', ['roleSlug' => request()->route('roleSlug')]) }}"
                    x-data="{
                        selected: @js($selectedPayableIds),
                        amounts: @js($amountDefaults),
                        total() {
                            return this.selected.reduce((sum, id) => sum + Number(this.amounts[id] || 0), 0);
                        }
                    }">
                    @csrf

                    <section class="surface-card overflow-hidden" aria-labelledby="delivery-allocations-heading">
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <h3 id="delivery-allocations-heading" class="text-sm font-semibold text-slate-900">
                                Outstanding delivery payables
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Select deliveries and enter the amount paid toward each one.
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[58rem] text-left">
                                <thead>
                                    <tr>
                                        <th class="table-heading w-12 border-b border-slate-100 px-5 py-3"></th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Delivery</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Net payable</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Already allocated</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Outstanding</th>
                                        <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Amount to pay</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($payables as $payable)
                                        @php
                                            $supplyRequest = $payable->deliveryRecord?->tripAssignment?->supplyRequest;
                                        @endphp
                                        <tr>
                                            <td class="px-5 py-4">
                                                <input type="checkbox" name="selected_payables[]" value="{{ $payable->id }}"
                                                    x-model="selected"
                                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                    aria-label="Allocate payment to delivery {{ $supplyRequest?->request_number ?? $payable->id }}">
                                            </td>
                                            <td class="px-5 py-4">
                                                <p class="text-sm font-semibold text-slate-900">
                                                    {{ $supplyRequest?->request_number ?? 'Delivery #' . $payable->id }}
                                                </p>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    {{ $payable->deliveryRecord?->weighed_at?->format('d M Y') ?? 'Date unavailable' }}
                                                    · {{ number_format((float) $payable->deliveryRecord?->net_weight_tons, 2) }} tons
                                                </p>
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm tabular-nums text-slate-700">
                                                {{ number_format((float) $payable->net_payable, 2) }} {{ $payable->currency }}
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm tabular-nums text-slate-600">
                                                {{ number_format((float) ($payable->reserved_amount ?? 0), 2) }}
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold tabular-nums text-slate-900">
                                                {{ number_format((float) $payable->remaining_amount, 2) }}
                                            </td>
                                            <td class="px-5 py-4">
                                                <input type="number" min="0.01" max="{{ $payable->remaining_amount }}"
                                                    step="0.01" name="allocated_amounts[{{ $payable->id }}]"
                                                    x-model="amounts['{{ $payable->id }}']"
                                                    class="form-input w-36 text-right tabular-nums"
                                                    aria-label="Allocation amount for delivery {{ $supplyRequest?->request_number ?? $payable->id }}">
                                                <x-input-error :messages="$errors->get('allocated_amounts.' . $payable->id)" />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm text-slate-500">Payment amount is the sum of selected allocations.</p>
                                <p class="text-sm font-semibold text-slate-900">
                                    Total: <span x-text="total().toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                                    {{ $payables->first()->currency }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="surface-card mt-6 p-5 sm:p-6" aria-labelledby="payment-details-heading">
                        <h3 id="payment-details-heading" class="text-sm font-semibold text-slate-900">Payment details</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($preferredMethodKey)
                                The farmer's saved supply-request preference is preselected; you can change it.
                            @else
                                Choose a method. A saved preference is unavailable or differs across these deliveries.
                            @endif
                        </p>

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label for="payment_method_key" class="field-label">Payment method</label>
                                <select id="payment_method_key" name="payment_method_key" class="form-input w-full" required>
                                    <option value="">Select method</option>
                                    @foreach ($paymentMethods as $method)
                                        <option value="{{ $method->key }}"
                                            @selected(old('payment_method_key', $preferredMethodKey) === $method->key)>
                                            {{ $method->value ?: $method->label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label for="payment_status_key" class="field-label">Status</label>
                                <select id="payment_status_key" name="payment_status_key" class="form-input w-full" required>
                                    @foreach ($paymentStatuses as $status)
                                        <option value="{{ $status->key }}"
                                            @selected(old('payment_status_key', 'paid') === $status->key)>
                                            {{ $status->value ?: $status->label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label for="transaction_reference" class="field-label">Transaction reference</label>
                                <input id="transaction_reference" name="transaction_reference"
                                    value="{{ old('transaction_reference') }}" maxlength="150"
                                    class="form-input w-full" placeholder="Optional receipt or transfer reference">
                            </div>
                            <div class="space-y-1.5">
                                <label for="paid_at" class="field-label">Paid at</label>
                                <input id="paid_at" name="paid_at" type="datetime-local"
                                    value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}"
                                    class="form-input w-full">
                                <p class="text-xs text-slate-500">Saved only when status is Paid.</p>
                            </div>
                            <div class="space-y-1.5 sm:col-span-2">
                                <label for="notes" class="field-label">Notes</label>
                                <textarea id="notes" name="notes" rows="3" maxlength="2000"
                                    class="form-input w-full" placeholder="Optional internal note">{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-wrap justify-end gap-3">
                            <a class="btn-secondary"
                                href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}">
                                Cancel
                            </a>
                            <button type="submit" class="btn-primary">Save payment</button>
                        </div>
                    </section>
                </form>
            @endif
        @endif
    </section>
@endsection
