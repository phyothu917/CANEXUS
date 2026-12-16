@php
    $transportFees = $payable->costs->where('cost_type', 'transport')->sum('amount');
    $laborCosts = $payable->costs->where('cost_type', 'labor')->sum('amount');
@endphp

<article class="rounded-xl border border-[#E7DECD] bg-white p-4 shadow-sm sm:p-5">
    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#F1ECE2] pb-3">
        <div>
            <h3 class="text-sm font-bold text-[#344054]">Delivery #{{ $deliveryRecord->id }}</h3>
            <p class="mt-0.5 text-xs text-[#8A8F98]">
                Weighed {{ $deliveryRecord->weighed_at?->format('d M Y, h:i A') ?? 'Date unavailable' }}
            </p>
        </div>
        @if (! empty($additionalDetails))
            <div class="flex flex-wrap gap-2">
                @foreach ($additionalDetails as $detail)
                    <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
                        <p class="text-[10px] font-medium text-[#8A8F98]">{{ $detail['label'] }}</p>
                        <p class="mt-0.5 text-xs font-bold tabular-nums text-[#344054]">{{ $detail['value'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <dl class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Gross weight</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $deliveryRecord->gross_weight_tons, 2) }} tons</dd>
        </div>
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Tare weight</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $deliveryRecord->tare_weight_tons, 2) }} tons</dd>
        </div>
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Net weight</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $deliveryRecord->net_weight_tons, 2) }} tons</dd>
        </div>
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Cane price / ton</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $payable->cane_price_per_ton, 2) }} {{ $payable->currency }}</dd>
        </div>
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Gross cane value</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $payable->gross_amount, 2) }} {{ $payable->currency }}</dd>
        </div>
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Transport fee</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $transportFees, 2) }} {{ $payable->currency }}</dd>
        </div>
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Labor cost</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $laborCosts, 2) }} {{ $payable->currency }}</dd>
        </div>
        <div class="rounded-lg bg-[#FCFAF5] px-3 py-2">
            <dt class="text-[10px] text-[#8A8F98]">Total deductions</dt>
            <dd class="mt-0.5 text-xs font-semibold text-[#344054]">{{ number_format((float) $payable->total_deductions, 2) }} {{ $payable->currency }}</dd>
        </div>
        <div class="rounded-lg bg-emerald-50 px-3 py-2">
            <dt class="text-[10px] text-emerald-800">Net payable</dt>
            <dd class="mt-0.5 text-xs font-bold text-emerald-900">{{ number_format((float) $payable->net_payable, 2) }} {{ $payable->currency }}</dd>
        </div>
    </dl>
</article>
