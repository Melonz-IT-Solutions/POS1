<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Trial Ending Soon</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; color: #18181b; }
        .wrapper { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .header { background: #d97706; color: #ffffff; padding: 24px 28px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 13px; color: #fde68a; }
        .body { padding: 24px 28px; font-size: 14px; line-height: 1.6; }
        .body p { margin: 0 0 16px; }
        .warning-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 16px 20px; margin: 20px 0; color: #92400e; font-size: 13px; }
        .warning-box strong { font-size: 15px; display: block; margin-bottom: 4px; color: #b45309; }
        .btn { display: inline-block; background: #d97706; color: #ffffff; text-decoration: none; padding: 10px 22px; border-radius: 6px; font-size: 14px; font-weight: 600; }
        .footer { background: #f4f4f5; padding: 16px 28px; text-align: center; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>Your free trial is ending soon</h1>
        <p>{{ $tenant->name }}</p>
    </div>
    <div class="body">
        <p>Hi there,</p>

        <div class="warning-box">
            <strong>
                @if ($daysLeft === 1)
                    Your trial ends tomorrow!
                @else
                    {{ $daysLeft }} days left in your trial
                @endif
            </strong>
            Your trial expires on <strong>{{ $tenant->trial_ends_at?->format('F j, Y') }}</strong>.
            After that, your account will revert to the Free plan.
        </div>

        <p>
            Upgrade now to keep all your Pro features — inventory management, full reports,
            BIR export, loyalty, and more.
        </p>

        <p><a class="btn" href="{{ config('app.url') }}/billing">Upgrade to Pro</a></p>

        <p style="font-size: 13px; color: #71717a;">
            If you choose not to upgrade, your data remains safe and you can continue
            using the Free plan.
        </p>
    </div>
    <div class="footer">
        POS1 &mdash; Cloud POS for Philippine Retail
    </div>
</div>
</body>
</html>
