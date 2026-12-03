<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Welcome to POS1</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; color: #18181b; }
        .wrapper { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .header { background: #18181b; color: #ffffff; padding: 24px 28px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 13px; color: #a1a1aa; }
        .body { padding: 24px 28px; font-size: 14px; line-height: 1.6; }
        .body p { margin: 0 0 16px; }
        .trial-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 16px 20px; margin: 20px 0; }
        .trial-box p { margin: 0; color: #166534; font-size: 13px; }
        .trial-box strong { font-size: 15px; display: block; margin-bottom: 4px; color: #15803d; }
        .btn { display: inline-block; background: #18181b; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 6px; font-size: 14px; font-weight: 600; margin-top: 4px; }
        .footer { background: #f4f4f5; padding: 16px 28px; text-align: center; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Welcome to POS1!</h1>
        <p>Your store is ready</p>
    </div>
    <div class="body">
        <p>Hi {{ $user->name }},</p>
        <p>
            Your store <strong>{{ $tenant->name }}</strong> has been created successfully.
            You're all set to start selling.
        </p>

        <div class="trial-box">
            <strong>14-day free trial active</strong>
            <p>
                Your trial includes all Pro features.
                It ends on <strong>{{ $tenant->trial_ends_at?->format('F j, Y') }}</strong>.
                No credit card required during the trial.
            </p>
        </div>

        <p>Here's what you can do right now:</p>
        <ul style="margin: 0 0 16px; padding-left: 20px; font-size: 14px; line-height: 2;">
            <li>Add your products and categories</li>
            <li>Set up your cashiers</li>
            <li>Configure your receipt settings</li>
            <li>Open your first shift and make a sale</li>
        </ul>

        <p>
            <a class="btn" href="{{ config('app.url') }}/dashboard">Go to your dashboard</a>
        </p>
    </div>
    <div class="footer">
        POS1 &mdash; Cloud POS for Philippine Retail<br>
        You're receiving this because you registered at pos1.ph.
    </div>
</div>
</body>
</html>
