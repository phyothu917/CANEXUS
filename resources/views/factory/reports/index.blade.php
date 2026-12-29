@extends('layouts.app')

@section('title', 'Reports & Analytics')
@section('description', 'Monitor factory performance, procurement, deliveries and financial activities.')

@section('content')
    @php
        $maxMonthlyDelivery = max(array_column($report['monthly_deliveries'], 'quantity') ?: [0]);
        $chartTickSize =
            $maxMonthlyDelivery >= 5000 || $maxMonthlyDelivery <= 0
                ? 5000
                : max(10, ceil($maxMonthlyDelivery / 3 / 10) * 10);
        $chartMaximum =
            $maxMonthlyDelivery <= 0
                ? 15000
                : ($chartTickSize === 5000
                    ? max(15000, ceil($maxMonthlyDelivery / $chartTickSize) * $chartTickSize)
                    : max($chartTickSize * 3, ceil($maxMonthlyDelivery / $chartTickSize) * $chartTickSize));
        $chartSteps = max(1, (int) ($chartMaximum / $chartTickSize));
        $capacityPercent =
            $report['capacity'] > 0 ? min(100, ($report['accepted_quantity'] / $report['capacity']) * 100) : 0;
        $capacityChartMaxData = max((float) $report['capacity'], (float) $report['accepted_quantity']);
        $capacityChartHasData = $capacityChartMaxData > 0;
        $capacityChartMaximum = max(1, $capacityChartMaxData);
        $statusColors = [
            'accepted' => '#c69b42',
            'pending' => '#6b9b70',
            'rejected' => '#d66b5d',
            'cancelled' => '#75839a',
        ];
    @endphp

    <section class="mx-auto max-w-7xl space-y-6 pb-8" aria-label="Factory reports and analytics">
        {{-- Header & Controls --}}
        <div class="flex flex-col justify-between gap-4 pb-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Reports & Analytics</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    Monitor factory performance, procurement, deliveries, and financial activities.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form method="GET"
                    action="{{ route('role.factory-reports.index', [
                        'roleSlug' => request()->route('roleSlug'),
                    ]) }}">
                    <label class="sr-only" for="report-season">Procurement season</label>
                    <select id="report-season" name="season_id"
                        class="input-control h-9 min-w-[220px] rounded-lg border-slate-200 bg-white px-3 pr-10 text-xs font-medium text-slate-700 shadow-sm focus:border-[#c69b42] focus:ring-[#c69b42]"
                        onchange="this.form.submit()">
                        @foreach ($seasons as $availableSeason)
                            <option value="{{ $availableSeason->id }}" @selected($season?->id === $availableSeason->id)>
                                {{ $availableSeason->starting_date?->format('Y') ?? 'Season' }}–{{ $availableSeason->ending_date?->format('Y') ?? 'Season' }}
                                Season
                            </option>
                        @endforeach
                        @if ($seasons->isEmpty())
                            <option value="" selected>No procurement seasons</option>
                        @endif
                    </select>
                </form>

                <a href="{{ route('role.factory-reports.export', [
                    'roleSlug' => request()->route('roleSlug'),
                    'season_id' => $season?->id,
                    'type' => 'overview',
                    'format' => 'pdf',
                ]) }}"
                    class="btn-primary inline-flex h-9 items-center gap-2 rounded-lg px-4 text-xs font-semibold shadow-sm transition hover:opacity-95">
                    <x-icon name="download" class="h-4 w-4" />
                    Export Overview
                </a>
            </div>
        </div>

        {{-- KPI Summary Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article
                class="surface-card flex items-start gap-3.5 rounded-xl border border-slate-200/70 bg-white p-4 shadow-sm">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#f5ebd2] text-[#c69b42]">
                    <x-icon name="chart-no-axes-combined" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium uppercase tracking-wider text-slate-500">Accepted Capacity</p>
                    <p class="mt-1 flex items-baseline gap-1 text-2xl font-bold tracking-tight text-slate-900">
                        {{ number_format($report['accepted_quantity']) }}
                        <span class="text-xs font-medium text-slate-500">Tons</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        <span class="font-medium text-[#a37d2e]">{{ number_format($capacityPercent) }}%</span> of seasonal
                        capacity
                    </p>
                </div>
            </article>

            <article
                class="surface-card flex items-start gap-3.5 rounded-xl border border-slate-200/70 bg-white p-4 shadow-sm">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#e8f0e5] text-[#789b75]">
                    <x-icon name="scale" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium uppercase tracking-wider text-slate-500">Verified Delivered</p>
                    <p class="mt-1 flex items-baseline gap-1 text-2xl font-bold tracking-tight text-slate-900">
                        {{ number_format($report['verified_delivered_quantity']) }}
                        <span class="text-xs font-medium text-slate-500">Tons</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Official verified weight</p>
                </div>
            </article>

            <article
                class="surface-card flex items-start gap-3.5 rounded-xl border border-slate-200/70 bg-white p-4 shadow-sm">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#ececf5] text-[#7d82ad]">
                    <x-icon name="trending-up" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium uppercase tracking-wider text-slate-500">Completed Deliveries</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                        {{ number_format($report['deliveries_count']) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Verified delivery records</p>
                </div>
            </article>

            <article
                class="surface-card flex items-start gap-3.5 rounded-xl border border-slate-200/70 bg-white p-4 shadow-sm">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#f6e9e3] text-[#c98266]">
                    <x-icon name="badge-dollar-sign" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium uppercase tracking-wider text-slate-500">Outstanding Balance</p>
                    <p class="mt-1 flex items-baseline gap-1 text-2xl font-bold tracking-tight text-slate-900">
                        {{ number_format($report['outstanding_balance'] / 1000000, 1) }}M
                        <span class="text-xs font-medium text-slate-500">MMK</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-400">After recorded payments</p>
                </div>
            </article>
        </div>

        {{-- Middle Row: Procurement & Delivery Chart --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Procurement Overview --}}
            <section id="procurement-summary"
                class="surface-card flex flex-col justify-between rounded-xl border border-slate-200/70 bg-white p-5 shadow-sm"
                aria-labelledby="procurement-overview-heading">
                <div>
                    <div>
                        <h2 id="procurement-overview-heading" class="text-base font-bold text-slate-800">Procurement
                            Overview</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Supply request status distribution</p>
                    </div>

                    <div class="mt-5 flex items-center justify-between text-xs">
                        <span class="font-medium text-slate-600">Total Requests</span>
                        <span class="text-sm font-bold text-slate-800">
                            {{ number_format($report['request_count']) }}
                        </span>
                    </div>

                    {{-- Segmented Progress Bar --}}
                    <svg class="mt-2 w-full" width="100%" height="12" viewBox="0 0 1000 12"
                        preserveAspectRatio="none" role="img" aria-label="Supply request status distribution">
                        <defs>
                            <clipPath id="procurement-status-bar-clip">
                                <rect width="1000" height="12" rx="6" />
                            </clipPath>
                        </defs>
                        <rect width="1000" height="12" rx="6" fill="#eee9df" />
                        <g clip-path="url(#procurement-status-bar-clip)">
                            @php $statusBarOffset = 0; @endphp
                        @foreach ($report['statuses'] as $status => $count)
                            @if ($report['request_count'] > 0 && $count > 0)
                                @php
                                    $statusSegmentWidth = ($count / $report['request_count']) * 1000;
                                    $statusSegmentX = $statusBarOffset;
                                    $statusBarOffset += $statusSegmentWidth;
                                @endphp
                                <rect x="{{ $statusSegmentX }}" width="{{ $statusSegmentWidth }}" height="12"
                                    fill="{{ $statusColors[$status] ?? '#cbd5e1' }}">
                                    <title>{{ ucfirst($status) }}: {{ number_format($count) }}</title>
                                </rect>
                            @endif
                        @endforeach
                        </g>
                    </svg>

                    {{-- Status Legend --}}
                    <div class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3">
                        @foreach ($report['statuses'] as $status => $count)
                            <div class="flex min-w-0 items-center gap-2">
                                <svg class="shrink-0" width="12" height="12" viewBox="0 0 12 12" aria-hidden="true">
                                    <circle cx="6" cy="6" r="5"
                                        fill="{{ $statusColors[$status] ?? '#cbd5e1' }}" />
                                </svg>
                                <span class="truncate text-xs capitalize text-slate-500">{{ $status }}</span>
                                <span class="ml-auto text-sm font-bold text-slate-800">{{ number_format($count) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-5 space-y-2.5 border-t border-slate-100 pt-4 text-xs">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Accepted capacity</span>
                        <span class="text-sm font-semibold text-slate-800">
                            {{ number_format($report['accepted_quantity']) }} Tons
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Remaining capacity</span>
                        <span class="text-sm font-semibold text-slate-800">
                            {{ number_format($report['remaining_capacity']) }} Tons
                        </span>
                    </div>
                </div>
            </section>

            {{-- Delivery Performance Chart --}}
            <section
                class="surface-card flex flex-col justify-between rounded-xl border border-slate-200/70 bg-white p-5 shadow-sm"
                aria-labelledby="delivery-performance-heading">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 id="delivery-performance-heading" class="text-base font-bold text-slate-800">Delivery
                            Performance</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Monthly verified delivery quantity (Tons)</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                        <span class="h-2 w-2 rounded-full bg-[#c69b42]"></span> Current Month
                    </span>
                </div>

                @if (count($report['monthly_deliveries']) > 0)
                    @php
                        $chartPlotLeft = 42;
                        $chartPlotRight = 560;
                        $chartPlotTop = 20;
                        $chartPlotBottom = 164;
                        $chartPlotHeight = $chartPlotBottom - $chartPlotTop;
                        $chartSlotWidth =
                            ($chartPlotRight - $chartPlotLeft) / max(1, count($report['monthly_deliveries']));
                        $chartBarWidth = min(28, $chartSlotWidth * 0.52);
                    @endphp
                    <svg class="mt-4 h-48 w-full" viewBox="0 0 580 200" role="img"
                        aria-label="Monthly verified delivery quantities in tons">
                        <text x="0" y="12" fill="#94a3b8" font-size="10">Tons</text>

                        @for ($step = 0; $step <= $chartSteps; $step++)
                            @php
                                $tickValue = $step * $chartTickSize;
                                $tickLabel = $chartTickSize >= 1000
                                    ? number_format($tickValue / 1000) . 'k'
                                    : number_format($tickValue);
                                $tickY = $chartPlotBottom - ($step / $chartSteps) * $chartPlotHeight;
                            @endphp
                            <line x1="{{ $chartPlotLeft }}" y1="{{ $tickY }}" x2="{{ $chartPlotRight }}"
                                y2="{{ $tickY }}" stroke="#e2e8f0" stroke-dasharray="4 4" />
                            <text x="34" y="{{ $tickY + 4 }}" fill="#94a3b8" font-size="10"
                                text-anchor="end">{{ $tickLabel }}</text>
                        @endfor

                        @foreach ($report['monthly_deliveries'] as $index => $month)
                            @php
                                $barHeight = $chartMaximum > 0
                                    ? ($month['quantity'] / $chartMaximum) * $chartPlotHeight
                                    : 0;
                                $barHeight = $month['quantity'] > 0 ? max(2, $barHeight) : 0;
                                $barX = $chartPlotLeft + (($index + 0.5) * $chartSlotWidth) - ($chartBarWidth / 2);
                                $barY = $chartPlotBottom - $barHeight;
                                $isCurrentMonth = ($month['key'] ?? null) === now()->format('Y-m');
                            @endphp
                            <rect x="{{ $barX }}" y="{{ $barY }}" width="{{ $chartBarWidth }}"
                                height="{{ $barHeight }}" rx="3"
                                fill="{{ $isCurrentMonth ? '#c69b42' : '#d8b96f' }}">
                                <title>{{ $month['label'] }}: {{ number_format($month['quantity']) }} tons</title>
                            </rect>
                            <text x="{{ $barX + ($chartBarWidth / 2) }}" y="188"
                                fill="{{ $isCurrentMonth ? '#334155' : '#94a3b8' }}" font-size="10"
                                font-weight="{{ $isCurrentMonth ? '600' : '400' }}"
                                text-anchor="middle">{{ $month['label'] }}</text>
                        @endforeach
                    </svg>
                @else
                    <div
                        class="my-auto flex h-44 flex-col items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 p-6 text-center">
                        <p class="text-sm font-medium text-slate-500">No verified deliveries recorded</p>
                        <p class="mt-1 text-xs text-slate-400">Delivery data will appear here once shipments are verified
                            for this season.</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Bottom Row: Financial & Capacity --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Financial Summary --}}
            <section id="payment-summary"
                class="surface-card flex flex-col justify-between rounded-xl border border-slate-200/70 bg-white p-5 shadow-sm"
                aria-labelledby="financial-summary-heading">
                <div>
                    <h2 id="financial-summary-heading" class="text-base font-bold text-slate-800">Financial Summary</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Season-to-date payment overview</p>

                    <dl class="mt-4 divide-y divide-slate-100 text-sm">
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-slate-600">Gross Payable</dt>
                            <dd class="font-semibold text-slate-800">MMK {{ number_format($report['gross_payable']) }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-slate-500">Labor Costs</dt>
                            <dd class="text-rose-600/80">− MMK {{ number_format($report['labor_costs']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-slate-500">Transportation Costs</dt>
                            <dd class="text-rose-600/80">− MMK {{ number_format($report['transportation_costs']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between pt-3 font-bold">
                            <dt class="text-slate-900">Net Payable</dt>
                            <dd class="text-base text-slate-900">MMK {{ number_format($report['net_payable']) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-4 flex items-center justify-between rounded-lg bg-[#f8f5ee] px-3.5 py-2.5 text-xs">
                    <span class="font-medium text-slate-600">Total Payments Recorded</span>
                    <span class="font-bold text-[#8d681f]">MMK {{ number_format($report['payments_recorded']) }}</span>
                </div>
            </section>

            {{-- Seasonal Capacity Performance --}}
            <section
                class="surface-card flex flex-col justify-between rounded-xl border border-slate-200/70 bg-white p-5 shadow-sm"
                aria-labelledby="capacity-performance-heading">
                <div>
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 id="capacity-performance-heading" class="text-base font-bold text-slate-800">Seasonal
                                Capacity Performance</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Accepted capacity compared with approved capacity</p>
                        </div>
                        <span class="rounded-full bg-[#f5ebd2] px-2.5 py-1 text-xs font-bold text-[#9a6b1c]">
                            {{ number_format($capacityPercent) }}% Utilized
                        </span>
                    </div>

                    @if ($capacityChartHasData)
                        @php
                            $capacityPlotLeft = 60;
                            $capacityPlotRight = 560;
                            $capacityPlotTop = 20;
                            $capacityPlotBottom = 164;
                            $capacityPlotHeight = $capacityPlotBottom - $capacityPlotTop;
                            $capacitySlotWidth = ($capacityPlotRight - $capacityPlotLeft) / 3;
                            $capacityBars = [
                                ['label' => 'Approved', 'value' => (float) $report['capacity'], 'color' => '#cbd5e1'],
                                ['label' => 'Accepted capacity', 'value' => (float) $report['accepted_quantity'], 'color' => '#c69b42'],
                                ['label' => 'Remaining', 'value' => (float) $report['remaining_capacity'], 'color' => '#91aa8d'],
                            ];
                        @endphp
                        <svg class="mt-4 h-48 w-full" viewBox="0 0 580 200" role="img"
                            aria-label="Seasonal approved, accepted and remaining capacity in tons">
                            <text x="8" y="12" fill="#94a3b8" font-size="10">Tons</text>

                            @for ($step = 0; $step <= 3; $step++)
                                @php
                                    $capacityTickValue = ($capacityChartMaximum * $step) / 3;
                                    $capacityTickY = $capacityPlotBottom - ($step / 3) * $capacityPlotHeight;
                                @endphp
                                <line x1="{{ $capacityPlotLeft }}" y1="{{ $capacityTickY }}"
                                    x2="{{ $capacityPlotRight }}" y2="{{ $capacityTickY }}" stroke="#e2e8f0"
                                    stroke-dasharray="4 4" />
                                <text x="52" y="{{ $capacityTickY + 4 }}" fill="#94a3b8" font-size="10"
                                    text-anchor="end">{{ number_format($capacityTickValue) }}</text>
                            @endfor

                            @foreach ($capacityBars as $index => $bar)
                                @php
                                    $capacityBarHeight = ($bar['value'] / $capacityChartMaximum) * $capacityPlotHeight;
                                    $capacityBarHeight = $bar['value'] > 0 ? max(2, $capacityBarHeight) : 0;
                                    $capacityBarWidth = 48;
                                    $capacityBarX =
                                        $capacityPlotLeft +
                                        (($index + 0.5) * $capacitySlotWidth) -
                                        ($capacityBarWidth / 2);
                                    $capacityBarY = $capacityPlotBottom - $capacityBarHeight;
                                    $capacityBarCenter = $capacityBarX + $capacityBarWidth / 2;
                                @endphp
                                <rect x="{{ $capacityBarX }}" y="{{ $capacityBarY }}"
                                    width="{{ $capacityBarWidth }}" height="{{ $capacityBarHeight }}" rx="3"
                                    fill="{{ $bar['color'] }}">
                                    <title>{{ $bar['label'] }}: {{ number_format($bar['value']) }} tons</title>
                                </rect>
                                <text x="{{ $capacityBarCenter }}" y="{{ max(14, $capacityBarY - 8) }}"
                                    fill="#475569" font-size="10" font-weight="600"
                                    text-anchor="middle">{{ number_format($bar['value']) }}</text>
                                <text x="{{ $capacityBarCenter }}" y="188" fill="#64748b" font-size="10"
                                    text-anchor="middle">{{ $bar['label'] }}</text>
                            @endforeach
                        </svg>
                    @else
                        <div
                            class="my-4 flex h-48 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 p-6 text-center text-sm text-slate-500">
                            No seasonal capacity or accepted quantity is recorded yet.
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
                    <span class="text-slate-500">Verified Delivered Quantity</span>
                    <span
                        class="text-sm font-bold text-slate-800">{{ number_format($report['verified_delivered_quantity']) }}
                        Tons</span>
                </div>
            </section>
        </div>

        {{-- Available Reports Table --}}
        <section class="surface-card overflow-hidden rounded-xl border border-slate-200/70 bg-white shadow-sm"
            aria-labelledby="all-reports-heading">
            <div
                class="flex flex-col justify-between gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center">
                <div>
                    <h2 id="all-reports-heading" class="text-base font-bold text-slate-800">All Reports</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Downloadable reports for the selected season</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table id="all-reports-table" class="w-full min-w-[600px] border-collapse text-left text-xs">
                    <thead>
                        <tr class="bg-[#f8f5ee] text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                            <th class="px-5 py-3">Report Name</th>
                            <th class="px-5 py-3">Period</th>
                            <th class="px-5 py-3">Generated Date</th>
                            <th class="px-5 py-3">Format</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ([
                            ['Factory Overview', 'overview'],
                            ['Procurement Summary', 'procurement'],
                            ['Payment Summary', 'payment'],
                        ] as [$reportName, $reportType])
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-800">{{ $reportName }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">{{ $report['season_label'] }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">{{ now()->format('j M Y') }}</td>
                                <td class="px-5 py-3.5">
                                    <span
                                        class="inline-flex items-center rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                        PDF
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <a href="{{ route('role.factory-reports.export', [
                                            'roleSlug' => request()->route('roleSlug'),
                                            'season_id' => $season?->id,
                                            'type' => $reportType,
                                            'format' => 'pdf',
                                        ]) }}"
                                        class="inline-flex items-center gap-1 font-semibold text-[#9a6b1c] hover:underline">
                                        <x-icon name="download" class="h-3.5 w-3.5" />
                                        Export
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection
