<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ ucfirst($type) }} Report - {{ $factory->name }}</title>
    <style>
        body { color: #344054; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1 { color: #765b24; font-size: 22px; margin: 0 0 5px; }
        h2 { border-bottom: 1px solid #e8dfcc; font-size: 14px; margin: 20px 0 8px; padding-bottom: 5px; }
        p { color: #667085; margin: 4px 0; }
        table { border-collapse: collapse; margin-top: 8px; width: 100%; }
        th, td { border-bottom: 1px solid #eee9df; padding: 8px; text-align: left; }
        th { background: #f3efe5; color: #667085; font-size: 9px; text-transform: uppercase; }
        .meta { margin-bottom: 18px; }
        .value { font-weight: bold; text-align: right; }
    </style>
</head>
<body>
    <h1>{{ ucfirst($type) }} Report</h1>
    <p>{{ $factory->name }}</p>
    <div class="meta">
        <p>Period: {{ $report['season_label'] }}</p>
        <p>Generated: {{ $generatedAt->format('j M Y, H:i') }}</p>
    </div>

    @if (in_array($type, ['overview', 'procurement'], true))
        <h2>Procurement Summary</h2>
        <table>
            <thead>
                <tr><th>Metric</th><th class="value">Value</th></tr>
            </thead>
            <tbody>
                <tr><td>Total Requests</td><td class="value">{{ number_format($report['request_count']) }}</td></tr>
                @foreach ($report['statuses'] as $status => $count)
                    <tr><td>{{ ucfirst($status) }} Requests</td><td class="value">{{ number_format($count) }}</td></tr>
                @endforeach
                <tr><td>Accepted Quantity</td><td class="value">{{ number_format($report['accepted_quantity']) }} Tons</td></tr>
                <tr><td>Remaining Capacity</td><td class="value">{{ number_format($report['remaining_capacity']) }} Tons</td></tr>
            </tbody>
        </table>
    @endif

    @if (in_array($type, ['overview', 'payment'], true))
        <h2>Payment Summary</h2>
        <table>
            <thead>
                <tr><th>Metric</th><th class="value">Amount (MMK)</th></tr>
            </thead>
            <tbody>
                <tr><td>Gross Payable</td><td class="value">{{ number_format($report['gross_payable']) }}</td></tr>
                <tr><td>Labor Costs</td><td class="value">{{ number_format($report['labor_costs']) }}</td></tr>
                <tr><td>Transportation Costs</td><td class="value">{{ number_format($report['transportation_costs']) }}</td></tr>
                <tr><td>Net Payable</td><td class="value">{{ number_format($report['net_payable']) }}</td></tr>
                <tr><td>Payments Recorded</td><td class="value">{{ number_format($report['payments_recorded']) }}</td></tr>
                <tr><td>Outstanding Balance</td><td class="value">{{ number_format($report['outstanding_balance']) }}</td></tr>
            </tbody>
        </table>
    @endif

    @if ($type === 'overview')
        <h2>Delivery & Capacity</h2>
        <table>
            <thead>
                <tr><th>Metric</th><th class="value">Value</th></tr>
            </thead>
            <tbody>
                <tr><td>Verified Deliveries</td><td class="value">{{ number_format($report['deliveries_count']) }}</td></tr>
                <tr><td>Verified Delivered Quantity</td><td class="value">{{ number_format($report['verified_delivered_quantity']) }} Tons</td></tr>
                <tr><td>Approved Capacity</td><td class="value">{{ number_format($report['capacity']) }} Tons</td></tr>
            </tbody>
        </table>
    @endif
</body>
</html>
