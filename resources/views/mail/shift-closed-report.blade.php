<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shift Closed Report</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; color: #333; }
  .container { max-width: 560px; margin: 0 auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
  .header { background: #1e293b; color: #fff; padding: 24px 32px; }
  .header h1 { margin: 0; font-size: 20px; }
  .header p  { margin: 4px 0 0; font-size: 13px; opacity: .75; }
  .body { padding: 24px 32px; }
  .kpi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 20px 0; }
  .kpi { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px 16px; }
  .kpi .label { font-size: 11px; text-transform: uppercase; color: #64748b; letter-spacing: .05em; }
  .kpi .value { font-size: 22px; font-weight: 700; color: #0f172a; margin-top: 4px; }
  .kpi.accent .value { color: #2563eb; }
  .divider { border: none; border-top: 1px solid #f1f5f9; margin: 20px 0; }
  .row { display: flex; justify-content: space-between; padding: 7px 0; font-size: 14px; border-bottom: 1px solid #f8fafc; }
  .row .lbl { color: #64748b; }
  .variance-over  { color: #16a34a; font-weight: 700; }
  .variance-short { color: #dc2626; font-weight: 700; }
  .footer { background: #f9fafb; padding: 14px 32px; font-size: 12px; color: #9ca3af; }
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>🔴 Shift Closed</h1>
    <p>{{ $tenant->name }} &mdash; {{ $shift->closed_at?->setTimezone('Asia/Manila')->format('F j, Y · g:i A') }}</p>
  </div>

  <div class="body">
    <p style="margin-top:0;font-size:14px;color:#64748b;">
      Cashier: <strong style="color:#0f172a;">{{ $shift->cashier?->name ?? 'Unknown' }}</strong>
      &nbsp;·&nbsp;
      Duration: <strong style="color:#0f172a;">{{ $stats['duration'] }}</strong>
    </p>

    <div class="kpi-grid">
      <div class="kpi accent">
        <div class="label">Total Sales</div>
        <div class="value">₱{{ number_format($stats['total_sales'] / 100, 2) }}</div>
      </div>
      <div class="kpi">
        <div class="label">Transactions</div>
        <div class="value">{{ $stats['transaction_count'] }}</div>
      </div>
      <div class="kpi">
        <div class="label">Items Sold</div>
        <div class="value">{{ $stats['items_sold'] }}</div>
      </div>
      <div class="kpi">
        <div class="label">Avg Basket</div>
        <div class="value">₱{{ $stats['transaction_count'] > 0 ? number_format($stats['total_sales'] / $stats['transaction_count'] / 100, 2) : '0.00' }}</div>
      </div>
    </div>

    <hr class="divider">

    <div class="row"><span class="lbl">Opening Float</span><span>₱{{ number_format($stats['opening_float'] / 100, 2) }}</span></div>
    <div class="row"><span class="lbl">Cash Sales</span><span>₱{{ number_format($stats['cash_sales'] / 100, 2) }}</span></div>
    <div class="row"><span class="lbl">Cash In</span><span>₱{{ number_format($stats['cash_in'] / 100, 2) }}</span></div>
    <div class="row"><span class="lbl">Cash Out</span><span>₱{{ number_format($stats['cash_out'] / 100, 2) }}</span></div>
    <div class="row"><span class="lbl">Expected Cash</span><span>₱{{ number_format($stats['expected_cash'] / 100, 2) }}</span></div>
    <div class="row"><span class="lbl">Actual Closing Cash</span><span>₱{{ number_format($stats['closing_cash'] / 100, 2) }}</span></div>
    <div class="row">
      <span class="lbl">Variance</span>
      <span class="{{ $stats['over_short'] >= 0 ? 'variance-over' : 'variance-short' }}">
        {{ $stats['over_short'] >= 0 ? '+' : '' }}₱{{ number_format(abs($stats['over_short']) / 100, 2) }}
        ({{ $stats['over_short'] >= 0 ? 'OVER' : 'SHORT' }})
      </span>
    </div>
  </div>

  <div class="footer">
    This Z-report was automatically sent when the shift closed on {{ $tenant->name }}.
  </div>
</div>
</body>
</html>
