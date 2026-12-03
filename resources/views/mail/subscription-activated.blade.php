<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Subscription Activated</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; color: #18181b; }
        .wrapper { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .header { background: #18181b; color: #ffffff; padding: 24px 28px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 13px; color: #a1a1aa; }
        .body { padding: 24px 28px; font-size: 14px; line-height: 1.6; }
        .body p { margin: 0 0 16px; }
        .info-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 16px 20px; margin: 20px 0; }
        .info-row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 13px; color: #166534; }
        .info-row .label { color: #4ade80; }
        .btn { display: inline-block; background: #18181b; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 6px; font-size: 14px; font-weight: 600; }
        .footer { background: #f4f4f5; padding: 16px 28px; text-align: center; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Subscription activated</h1>
        <p>{{ $tenant->name }}</p>
    </div>
    <div class="body">
        <p>Your payment was successful. Here are your subscription details:</p>

        <div class="info-box">
            <div class="info-row">
                <span>Plan</span>
                <strong>{{ $subscription->plan?->name }}</strong>
            </div>
            <div class="info-row">
                <span>Billing period</span>
                <strong>{{ ucfirst($subscription->interval) }}</strong>
            </div>
            <div class="info-row">
                <span>Current period ends</span>
                <strong>{{ $subscription->current_period_end?->format('F j, Y') }}</strong>
            </div>
        </div>

        <p>All features included in your plan are now active. Thank you for subscribing to POS1.</p>

        <p><a class="btn" href="{{ config('app.url') }}/billing">View billing</a></p>
    </div>
    <div class="footer">
        POS1 &mdash; Cloud POS for Philippine Retail
    </div>
</div>
</body>
</html>
