@extends('layouts.public')

@section('title', 'Supply Request Details')

@section('content')
    @php
        $supplyRequest = $data;
        $status = $supplyRequest->statusItem?->key ?? 'unknown';

        $statusClasses = match ($status) {
            'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
            'accepted' => 'bg-green-50 text-green-700 border-green-200',
            'rejected' => 'bg-red-50 text-red-700 border-red-200',
            'cancelled' => 'bg-gray-100 text-gray-700 border-gray-300',
            default => 'bg-gray-100 text-gray-700 border-gray-200',
        };

        $payment = $supplyRequest->paymentDetails;
    @endphp

    <section class="min-h-screen bg-[#F8F3E9] py-8 sm:py-10">
        <div class="mx-auto px-4 sm:px-6 lg:px-8" style="max-width: 1436px;">

            <nav class="mb-6 text-xs font-medium text-[#7B7D78]">
                <a href="{{ route('home') }}" class="hover:text-[#A47C2D]">Home</a>
                <span class="mx-2">/</span>
                <a href="{{ route('supply-requests.index') }}" class="hover:text-[#A47C2D]">
                    My Supply Requests
                </a>
                <span class="mx-2">/</span>
                <span class="text-[#344054]">Request Details</span>
            </nav>

            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Header --}}
            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#A47C2D]">
                        Supply Request
                    </p>
                    <h1 class="mt-2 break-all text-2xl font-bold tracking-tight text-[#344054] sm:text-3xl">
                        {{ $supplyRequest->request_number }}
                    </h1>
                    <p class="mt-2 text-sm text-[#81847F]">
                        Submitted {{ $supplyRequest->created_at?->format('d M Y, h:i A') }}
                    </p>
                </div>

                <span
                    class="inline-flex w-fit items-center rounded-full border px-4 py-2 text-sm font-semibold capitalize {{ $statusClasses }}">
                    {{ $supplyRequest->statusItem->label }}
                </span>
            </div>

            {{-- Cancellation Information --}}
            @if ((float) ($supplyRequest->cancelled_quantity ?? 0) > 0)
                <div class="mb-6 rounded-xl border border-gray-200 bg-gray-50 p-5">
                    <h2 class="font-bold text-gray-800">Remaining Supply Cancelled</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-700">
                        {{ $supplyRequest->factory?->name ?? 'The factory' }}
                        cancelled {{ number_format((float) $supplyRequest->cancelled_quantity, 2) }} tons
                        of the remaining accepted quantity for this supply request.
                    </p>

                    @if ($supplyRequest->cancelled_at)
                        <p class="mt-2 text-xs text-gray-500">
                            Cancelled on {{ $supplyRequest->cancelled_at->format('d M Y, h:i A') }}
                        </p>
                    @endif

                    @if ($supplyRequest->cancellation_reason)
                        <div class="mt-3 rounded-lg border border-gray-200 bg-white p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Cancellation reason</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700">
                                {{ $supplyRequest->cancellation_reason }}
                            </p>
                        </div>
                    @endif
                </div>
            @elseif ($status === 'cancelled')
                <div class="mb-6 rounded-xl border border-gray-200 bg-gray-50 p-5">
                    <h2 class="font-bold text-gray-800">Request Cancelled</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-700">
                        This supply request has been cancelled and will no longer proceed.
                    </p>

                    @if ($supplyRequest->cancelled_at)
                        <p class="mt-2 text-xs text-gray-500">
                            Cancelled on {{ $supplyRequest->cancelled_at->format('d M Y, h:i A') }}
                        </p>
                    @endif

                    @if ($supplyRequest->cancellation_reason)
                        <div class="mt-3 rounded-lg border border-gray-200 bg-white p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Cancellation reason</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700">
                                {{ $supplyRequest->cancellation_reason }}
                            </p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Rejection Reason --}}
            @if ($status === 'rejected' && $supplyRequest->rejection_reason)
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-5">
                    <h2 class="font-bold text-red-800">Reason for Rejection</h2>
                    <p class="mt-2 text-sm leading-6 text-red-700">
                        {{ $supplyRequest->rejection_reason }}
                    </p>
                </div>
            @endif

            <div class="mb-6 grid gap-6 lg:grid-cols-2 lg:items-start">
                <div class="space-y-6">
                {{-- Request Information --}}
                <div class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-bold text-[#344054]">Request Information</h2>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-[#929087]">Selected Factory</p>
                            <p class="mt-1 font-semibold text-[#344054]">
                                {{ $supplyRequest->factory?->name ?? 'Factory unavailable' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-[#929087]">Farm Township</p>
                            <p class="mt-1 font-semibold text-[#344054]">
                                {{ $supplyRequest->township?->name ?? 'N/A' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-[#929087]">Farm Location</p>
                            <p class="mt-1 font-semibold text-[#344054]">
                                {{ $supplyRequest->farm_location }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-[#929087]">Requested Quantity</p>
                            <p class="mt-1 font-semibold text-[#344054]">
                                {{ number_format((float) $supplyRequest->requested_quantity, 2) }} tons
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-[#929087]">Expected Harvest Date</p>
                            <p class="mt-1 font-semibold text-[#344054]">
                                {{ $supplyRequest->expected_harvest_date?->format('d M Y') ?? 'N/A' }}
                            </p>
                        </div>

                        @if ($supplyRequest->additional_notes)
                            <div class="sm:col-span-2">
                                <p class="text-xs text-[#929087]">Additional Notes</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-[#596273]">
                                    {{ $supplyRequest->additional_notes }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Preferred Payment Destination --}}
                <div class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-bold text-[#344054]">Preferred Payment Destination</h2>
                    <p class="mt-1 text-xs text-[#929087]">
                        Payment details saved specifically for this request.
                    </p>

                    @if ($payment)
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-[#929087]">Payment Method</p>
                                <p class="mt-1 font-semibold capitalize text-[#344054]">
                                    {{ str_replace('_', ' ', $payment->method_type) }}
                                </p>
                            </div>

                            @if ($payment->provider_name)
                                <div>
                                    <p class="text-xs text-[#929087]">
                                        {{ $payment->method_type === 'bank_transfer' ? 'Bank Name' : 'Wallet Provider' }}
                                    </p>
                                    <p class="mt-1 font-semibold text-[#344054]">
                                        {{ $payment->provider_name }}
                                    </p>
                                </div>
                            @endif

                            @if ($payment->account_holder_name)
                                <div>
                                    <p class="text-xs text-[#929087]">Account Holder</p>
                                    <p class="mt-1 font-semibold text-[#344054]">
                                        {{ $payment->account_holder_name }}
                                    </p>
                                </div>
                            @endif

                            @if ($payment->account_number)
                                <div>
                                    <p class="text-xs text-[#929087]">Account Number / Wallet Phone</p>
                                    <p class="mt-1 break-all font-semibold text-[#344054]">
                                        {{ $payment->account_number }}
                                    </p>
                                </div>
                            @endif

                            @if ($payment->additional_information)
                                <div class="sm:col-span-2">
                                    <p class="text-xs text-[#929087]">Additional Information</p>
                                    <p class="mt-1 whitespace-pre-line text-sm text-[#596273]">
                                        {{ $payment->additional_information }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="mt-4 text-sm text-[#81847F]">
                            No payment destination details were saved for this request.
                        </p>
                    @endif

                    <p class="mt-5 rounded-lg bg-[#F7F4EC] p-3 text-xs leading-5 text-[#77766F]">
                        The factory records actual payments separately. This section shows your
                        preferred destination and does not mean a payment has already been made.
                    </p>
                </div>
                </div>

                {{-- Estimate --}}
                <div class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-lg font-bold text-[#344054]">Estimated Amount Breakdown</h2>
                            <p class="mt-1 text-xs text-[#929087]">
                                Based on the factory's applicable cost settings when you submitted the request.
                            </p>
                        </div>
                        <span class="w-fit rounded-full bg-[#F5EBD5] px-3 py-1 text-xs font-semibold text-[#8A6727]">
                            Estimate Only
                        </span>
                    </div>

                    @if ($supplyRequest->estimated_net_amount === null)
                        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                            An estimate was unavailable when this request was submitted because the factory has not configured procurement for this township.
                        </div>
                    @else
                        <div class="mt-5 overflow-hidden rounded-lg border border-[#EEE7D9]">
                            <div class="flex items-center justify-between gap-4 bg-emerald-50 px-4 py-3">
                                <div>
                                    <p class="text-xs font-medium text-emerald-700">Gross Cane Value</p>
                                    <p class="mt-0.5 text-xs text-emerald-600">Before deductions</p>
                                </div>
                                <p class="text-base font-bold text-emerald-800">
                                    {{ number_format((float) $supplyRequest->estimated_gross_amount, 2) }}
                                    {{ $supplyRequest->estimated_currency ?? 'MMK' }}
                                </p>
                            </div>
                            <div class="divide-y divide-[#EEE7D9] px-4">
                                <div class="flex justify-between gap-4 py-3 text-sm">
                                    <span class="text-[#68717D]">Less: Transport Cost</span>
                                    <span class="font-semibold text-red-700">
                                        − {{ number_format((float) $supplyRequest->estimated_transport_cost, 2) }}
                                        {{ $supplyRequest->estimated_currency ?? 'MMK' }}
                                    </span>
                                </div>
                                <div class="flex justify-between gap-4 py-3 text-sm">
                                    <span class="text-[#68717D]">Less: Labor Cost</span>
                                    <span class="font-semibold text-red-700">
                                        − {{ number_format((float) $supplyRequest->estimated_labor_cost, 2) }}
                                        {{ $supplyRequest->estimated_currency ?? 'MMK' }}
                                    </span>
                                </div>
                                <div class="flex justify-between gap-4 py-3 text-sm">
                                    <span class="text-[#68717D]">Less: Other Deductions</span>
                                    <span class="font-semibold text-red-700">
                                        − {{ number_format((float) $supplyRequest->estimated_other_deductions, 2) }}
                                        {{ $supplyRequest->estimated_currency ?? 'MMK' }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex flex-col justify-between gap-2 bg-[#FBF6EA] px-4 py-4 sm:flex-row sm:items-center">
                                <div>
                                    <p class="font-bold text-[#344054]">Net Amount to Receive</p>
                                    <p class="mt-0.5 text-xs text-[#929087]">After all deductions</p>
                                </div>
                                <p class="text-xl font-bold text-[#8A6727]">
                                    {{ number_format((float) $supplyRequest->estimated_net_amount, 2) }}
                                    {{ $supplyRequest->estimated_currency ?? 'MMK' }}
                                </p>
                            </div>
                        </div>
                    @endif

                    <p class="mt-4 text-xs leading-5 text-[#929087]">
                        This is not a guaranteed payment amount. Final payment is calculated from
                        actual delivered net weight (gross weight minus tare weight), the applicable
                        cane price, and actual deductions.
                    </p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                <a href="{{ route('supply-requests.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-[#D8CFBE] px-6 py-3 text-sm font-semibold text-[#596273] transition hover:bg-[#F1EADB]">
                    Back to My Requests
                </a>

                <div class="flex flex-col gap-3 sm:flex-row">
                    @if ($status === 'pending')
                        <form method="POST" action="{{ route('supply-requests.cancel', $supplyRequest) }}"
                            onsubmit="return confirm('Are you sure you want to cancel this supply request? This action cannot be undone.');">
                            @csrf

                            <button type="submit"
                                class="inline-flex w-full items-center justify-center rounded-lg border border-red-200 bg-white px-6 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                                Cancel Request
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('factories.index') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-[#344054] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#A47C2D]">
                        Browse Factories
                    </a>
                </div>
            </div>

        </div>
    </section>
@endsection
