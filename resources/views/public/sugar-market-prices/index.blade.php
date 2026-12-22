@extends('layouts.public')

@section('title', __('Sugar Market Prices'))

@push('styles')
    <style>
        @media (max-width: 1023px) {
            .market-price-table {
                min-width: 1000px;
            }
        }
    </style>
@endpush

@section('content')
    <section class="min-h-screen bg-[#F8F3E9]">
        <div class="mx-auto px-4 py-10 sm:px-6 sm:py-14 lg:px-8" style="max-width: 1436px;">

            {{-- Top Navigation Breadcrumb --}}
            <div class="mb-6">
                <a href="{{ route('home') }}#market-price"
                    class="group inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-[#786747] transition-colors hover:text-[#344054]">
                    <svg class="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="square" stroke-linejoin="miter" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>{{ __('Back to home') }}</span>
                </a>
            </div>

            {{-- Page Header --}}
            <div class="flex flex-col gap-5 pb-2 lg:flex-row lg:items-center lg:justify-between">
                <div class="lg:max-w-3xl">
                    <div
                        class="inline-flex items-center gap-2 border border-[#E8E0D1] bg-white px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.18em] text-[#A47C2D]">
                        <span class="h-1.5 w-1.5 bg-[#C2870E]"></span>
                        {{ __('Market Information') }}
                    </div>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-[#344054] sm:text-4xl">
                        {{ __('Sugar Market Prices') }}
                    </h1>
                    <p class="mt-2 text-sm leading-6 text-[#68717D]">
                        {{ __('Published market prices, preserving the source report dates, market labels, and units.') }}
                    </p>
                </div>

                {{-- Compact Summary Strip: Latest Report & Total Entries --}}
                @php
                    $latestReportDate = $prices->first()?->report_date?->format('Y-m-d');
                    $recordCount = method_exists($prices, 'total') ? $prices->total() : $prices->count();
                @endphp
                <div
                    class="grid w-full grid-cols-2 border border-[#E8E0D1] bg-white sm:flex sm:w-auto sm:shrink-0 sm:divide-x sm:divide-[#E8E0D1]">
                    <div class="border-t-2 border-t-[#B18B3E] px-4 py-2.5">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#786747]">
                            {{ __('Latest report') }}
                        </span>
                        <span class="mt-0.5 block text-sm font-bold tabular-nums text-[#344054]">
                            {{ $latestReportDate ?? '—' }}
                        </span>
                    </div>

                    <div class="border-l border-t-2 border-t-[#344054] px-4 py-2.5 sm:border-l-0">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#786747]">
                            {{ __('Total entries') }}
                        </span>
                        <span class="mt-0.5 block text-sm font-bold tabular-nums text-[#344054]">
                            {{ number_format($recordCount) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Compact Right-Aligned Month Filter (Cardless) --}}
            <div class="mt-6 flex justify-start sm:justify-end">
                <form method="GET" action="{{ route('market-prices.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="market-price-month"
                        class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                        {{ __('Report month') }}
                    </label>
                    <input id="market-price-month" name="month" type="month" value="{{ $month }}"
                        class="border border-[#D8D0C2] bg-white px-2.5 py-1.5 text-xs text-[#344054] focus:border-[#A47C2D] focus:outline-none focus:ring-1 focus:ring-[#A47C2D]">
                    <button type="submit"
                        class="bg-[#344054] px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[#263142]">
                        {{ __('Filter') }}
                    </button>
                    @if ($month)
                        <a href="{{ route('market-prices.index') }}"
                            class="px-2 py-1.5 text-xs font-semibold text-[#786747] underline underline-offset-2 hover:text-[#344054]">
                            {{ __('Clear') }}
                        </a>
                    @endif
                </form>
            </div>

            {{-- Full-Width Table Container --}}
            <div class="mt-4 w-full border border-[#E8E0D1] bg-white">
                {{-- Toolbar --}}
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E8E0D1] bg-[#FCFAF5] px-5 py-3.5">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#596273]">
                        {{ __('Price Ledger') }}
                    </p>
                    @if ($prices->count() > 0)
                        <p class="text-xs text-[#786747]">
                            {{ __('Showing :count records on this page', ['count' => $prices->count()]) }}
                        </p>
                    @endif
                </div>

                {{-- Full-Width Fixed/Balanced Table --}}
                <div class="w-full overflow-x-auto" role="region"
                    aria-label="{{ __('Market price table') }}" tabindex="0">
                    <table class="market-price-table w-full table-fixed divide-y divide-[#EEE9DF] text-left">
                        <thead class="bg-white">
                            <tr>
                                <th scope="col"
                                    class="w-[12%] px-4 py-3.5 text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Report date') }}
                                </th>
                                <th scope="col"
                                    class="w-[13%] px-4 py-3.5 text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Product') }}
                                </th>
                                <th scope="col"
                                    class="w-[15%] px-4 py-3.5 text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Market') }}
                                </th>
                                <th scope="col"
                                    class="w-[12%] px-4 py-3.5 text-right text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Previous week') }}
                                </th>
                                <th scope="col"
                                    class="w-[12%] px-4 py-3.5 text-right text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Current week') }}
                                </th>
                                <th scope="col"
                                    class="w-[12%] px-4 py-3.5 text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Unit') }}
                                </th>
                                <th scope="col"
                                    class="w-[11%] px-4 py-3.5 text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Trend') }}
                                </th>
                                <th scope="col"
                                    class="w-[17%] px-4 py-3.5 text-[11px] font-bold uppercase tracking-[0.12em] text-[#68717D]">
                                    {{ __('Remark') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEE9DF]">
                            @forelse ($prices as $price)
                                @php
                                    $trendRaw = strtolower((string) $price->trend_label);
                                    $isUp =
                                        str_contains($trendRaw, 'up') ||
                                        str_contains($trendRaw, 'increase') ||
                                        str_contains($trendRaw, 'rise') ||
                                        str_contains($trendRaw, 'တက်');
                                    $isDown =
                                        str_contains($trendRaw, 'down') ||
                                        str_contains($trendRaw, 'decrease') ||
                                        str_contains($trendRaw, 'fall') ||
                                        str_contains($trendRaw, 'ကျ');
                                @endphp
                                <tr class="align-middle transition-colors hover:bg-[#FCFAF5]">
                                    <td class="whitespace-nowrap px-4 py-4 text-xs font-medium tabular-nums text-[#596273]">
                                        {{ $price->report_date?->format('Y-m-d') ?? '—' }}
                                    </td>
                                    <td class="px-4 py-4 text-sm font-semibold text-[#344054]">
                                        {{ __($price->product_name) }}
                                    </td>
                                    <td class="px-4 py-4 text-sm text-[#596273]">
                                        <span
                                            class="inline-block border border-[#E8E0D1] bg-[#F7F3EB] px-2.5 py-0.5 text-xs font-medium text-[#596273]">
                                            {{ __($price->market_label) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right text-sm tabular-nums text-[#68717D]">
                                        {{ $price->previous_week_price }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-4 py-4 text-right text-sm font-bold tabular-nums text-[#344054]">
                                        {{ $price->current_week_price }}
                                    </td>
                                    <td class="px-4 py-4 text-xs font-medium text-[#786747]">
                                        {{ __($price->unit_label) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs">
                                        @if ($price->trend_label)
                                            <span @class([
                                                'inline-flex items-center gap-1.5 border px-2.5 py-1 font-semibold',
                                                'border-emerald-200 bg-emerald-50 text-[#054D1B]' => $isUp,
                                                'border-rose-200 bg-rose-50 text-rose-800' => $isDown,
                                                'border-[#E8E0D1] bg-[#F7F3EB] text-[#786747]' => !$isUp && !$isDown,
                                            ])>
                                                @if ($isUp)
                                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="2.5">
                                                        <path stroke-linecap="square" stroke-linejoin="miter"
                                                            d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25" />
                                                    </svg>
                                                @elseif ($isDown)
                                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="2.5">
                                                        <path stroke-linecap="square" stroke-linejoin="miter"
                                                            d="M4.5 4.5l15 15m0 0V8.25m0 11.25H8.25" />
                                                    </svg>
                                                @else
                                                    <span class="h-1.5 w-1.5 bg-current"></span>
                                                @endif
                                                {{ __($price->trend_label) }}
                                            </span>
                                        @else
                                            <span class="text-[#9CA3AF]">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-xs leading-5 text-[#596273]">
                                        {{ $price->remark ? __($price->remark) : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-16 text-center">
                                        <p class="text-sm font-semibold text-[#344054]">
                                            {{ __('No market prices found') }}
                                        </p>
                                        <p class="mt-1 text-xs text-[#786747]">
                                            {{ __('No sugar market prices are available yet.') }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination Footer --}}
                @if ($prices->hasPages())
                    <div class="border-t border-[#E8E0D1] bg-[#FCFAF5] px-5 py-4">
                        {{ $prices->links() }}
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
