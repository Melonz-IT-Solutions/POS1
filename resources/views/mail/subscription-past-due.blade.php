<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Payment Failed</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; color: #18181b; }
        .wrapper { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .header { background: #dc2626; color: #ffffff; padding: 24px 28px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 13px; color: #fca5a5; }
        .body { padding: 24px 28px; font-size: 14px; line-height: 1.6; }
        .body p { margin: 0 0 16px; }
        .alert-box { background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 16px 20px; margin: 20px 0; color: #991b1b; font-size: 13px; }
        .btn { display: inline-block; background: #dc2626; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 6px; font-size: 14px; font-weight: 600; }
        .footer { background: #f4f4f5; padding: 16px 28px; text-align: center; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Payment failed</h1>
        <p>{{ $tenant->name }}</p>
    </div>
    <div class="body">
        <p>We were unable to process the payment for your POS1 subscription.</p>

        <div class="alert-box">
            Your subscription is now <strong>past due</strong>. Some features may be restricted
            until your payment is updated.
        </div>

        <p>Please update your payment method to restore full access to your account.</p>

        <p><a class="btn" href="{{ config('app.url') }}/billing">Update payment</a></p>

        <p style="font-size: 13px; color: #71717a;">
            If you believe this is an error, please contact us at support@pos1.ph.
        </p>
    </div>
    <div class="footer">
        POS1 &mdash; Cloud POS for Philippine Retail
    </div>
</div>
</body>
</html>
