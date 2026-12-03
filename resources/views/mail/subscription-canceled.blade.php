<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Subscription Canceled</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; color: #18181b; }
        .wrapper { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .header { background: #18181b; color: #ffffff; padding: 24px 28px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 13px; color: #a1a1aa; }
        .body { padding: 24px 28px; font-size: 14px; line-height: 1.6; }
        .body p { margin: 0 0 16px; }
        .info-box { background: #fafafa; border: 1px solid #e4e4e7; border-radius: 6px; padding: 16px 20px; margin: 20px 0; font-size: 13px; color: #3f3f46; }
        .btn { display: inline-block; background: #18181b; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 6px; font-size: 14px; font-weight: 600; }
        .footer { background: #f4f4f5; padding: 16px 28px; text-align: center; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Subscription canceled</h1>
        <p>{{ $tenant->name }}</p>
    </div>
    <div class="body">
        <p>Your POS1 subscription has been canceled.</p>

        <div class="info-box">
            @if ($immediately)
                Your subscription has been canceled immediately. Your account has been
                downgraded to the Free plan.
            @else
                Your subscription will remain active until
                <strong>{{ $subscription->current_period_end?->format('F j, Y') }}</strong>,
                after which your account will be downgraded to the Free plan.
            @endif
        </div>

        <p>
            You can resubscribe at any time from the billing page. Your data is safe and
            will not be deleted.
        </p>

        <p><a class="btn" href="{{ config('app.url') }}/billing">Resubscribe</a></p>
    </div>
    <div class="footer">
        POS1 &mdash; Cloud POS for Philippine Retail
    </div>
</div>
</body>
</html>
