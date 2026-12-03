<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Daily Sales Report</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; color: #18181b; }
        .wrapper { max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .header { background: #18181b; color: #ffffff; padding: 24px 28px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 13px; color: #a1a1aa; }
        .body { padding: 24px 28px; font-size: 14px; line-height: 1.6; }
        .kpi-row { display: flex; gap: 12px; margin: 20px 0; }
        .kpi { flex: 1; background: #f4f4f5; border-radius: 8px; padding: 14px 16px; text-align: center; }
        .kpi .value { font-size: 22px; font-weight: 700; color: #18181b; }
        .kpi .label { font-size: 11px; color: #71717a; margin-top: 2px; text-transform: uppercase; letter-spacing: .04em; }
        .kpi .delta { font-size: 11px; margin-top: 4px; }
        .kpi .delta.up { color: #16a34a; }
        .kpi .delta.down { color: #dc2626; }
        .section-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #71717a; margin: 20px 0 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 6px 8px; color: #71717a; font-weight: 600; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid #e4e4e7; }
        td { padding: 8px 8px; border-bottom: 1px solid #f4f4f5; }
        td.right { text-align: right; }
        .no-data { text-align: center; color: #a1a1aa; font-size: 13px; padding: 16px; }
        .btn { display: inline-block; background: #18181b; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 6px; font-size: 14px; font-weight: 600; }
        .footer { background: #f4f4f5; padding: 16px 28px; text-align: center; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Daily Sales Report</h1>
        <p>{{ $tenant->name }} &mdash; {{ $reportDate->format('l, F j, Y') }}</p>
    </div>

    <div class="body">

        <!-- KPI cards -->
        <div class="kpi-row">
            <div class="kpi">
                <div class="value">₱{{ number_format($stats['revenue'] / 100, 0) }}</div>
                <div class="label">Revenue</div>
                @if($stats['revenue_delta'] !== null)
                    <div class="delta {{ $stats['revenue_delta'] >= 0 ? 'up' : 'down' }}">
                        {{ $stats['revenue_delta'] >= 0 ? '▲' : '▼' }} ₱{{ number_format(abs($stats['revenue_delta']) / 100, 0) }} vs last week
                    </div>
                @endif
            </div>
            <div class="kpi">
                <div class="value">{{ $stats['transactions'] }}</div>
                <div class="label">Transactions</div>
                @if($stats['transactions_delta'] !== null)
                    <div class="delta {{ $stats['transactions_delta'] >= 0 ? 'up' : 'down' }}">
                        {{ $stats['transactions_delta'] >= 0 ? '▲' : '▼' }} {{ abs($stats['transactions_delta']) }} vs last week
                    </div>
                @endif
            </div>
            <div class="kpi">
                <div class="value">{{ $stats['items_sold'] }}</div>
                <div class="label">Items Sold</div>
            </div>
        </div>

        <!-- Top products -->
        <div class="section-title">Top Products</div>
        @if(count($stats['top_products']) > 0)
        <table>
            <tr>
                <th>Product</th>
                <th class="right">Qty</th>
                <th class="right">Revenue</th>
            </tr>
            @foreach($stats['top_products'] as $product)
            <tr>
                <td>{{ $product['name'] }}</td>
                <td class="right">{{ $product['qty'] }}</td>
                <td class="right">₱{{ number_format($product['revenue'] / 100, 0) }}</td>
            </tr>
            @endforeach
        </table>
        @else
        <p class="no-data">No sales recorded yesterday.</p>
        @endif

        <!-- Payment methods -->
        @if(count($stats['payment_methods']) > 0)
        <div class="section-title">Payment Methods</div>
        <table>
            <tr>
                <th>Method</th>
                <th class="right">Transactions</th>
                <th class="right">Amount</th>
            </tr>
            @foreach($stats['payment_methods'] as $method)
            <tr>
                <td>{{ ucfirst(str_replace('_', ' ', $method['method'])) }}</td>
                <td class="right">{{ $method['count'] }}</td>
                <td class="right">₱{{ number_format($method['amount'] / 100, 0) }}</td>
            </tr>
            @endforeach
        </table>
        @endif

        <p style="margin-top:24px;">
            <a class="btn" href="{{ config('app.url') }}/dashboard">View Dashboard</a>
        </p>
    </div>

    <div class="footer">
        POS1 &mdash; Cloud POS for Philippine Retail<br>
        <small>To stop receiving these emails, disable Daily Sales Report Email in Admin &rsaquo; Settings &rsaquo; Notifications.</small>
    </div>
</div>
</body>
</html>
