<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>You've been invited</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; color: #18181b; }
        .wrapper { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .header { background: #18181b; color: #ffffff; padding: 24px 28px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 13px; color: #a1a1aa; }
        .body { padding: 24px 28px; font-size: 14px; line-height: 1.6; }
        .body p { margin: 0 0 16px; }
        .role-badge { display: inline-block; background: #f4f4f5; border: 1px solid #e4e4e7; border-radius: 4px; padding: 2px 10px; font-size: 12px; font-weight: 600; color: #3f3f46; }
        .btn { display: inline-block; background: #18181b; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-size: 14px; font-weight: 600; }
        .notice { font-size: 12px; color: #71717a; margin-top: 20px; }
        .footer { background: #f4f4f5; padding: 16px 28px; text-align: center; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>You've been invited</h1>
        <p>Join {{ $tenant->name }} on POS1</p>
    </div>

    <div class="body">
        @if($invitedBy)
        <p><strong>{{ $invitedBy->name }}</strong> has invited you to join <strong>{{ $tenant->name }}</strong> as a <span class="role-badge">{{ $invitation->role }}</span>.</p>
        @else
        <p>You've been invited to join <strong>{{ $tenant->name }}</strong> as a <span class="role-badge">{{ $invitation->role }}</span>.</p>
        @endif

        <p>Click the button below to create your account and get started.</p>

        <p style="margin: 28px 0;">
            <a class="btn" href="{{ $acceptUrl }}">Accept Invitation</a>
        </p>

        <p class="notice">
            This invitation link expires on {{ $expiresAt }}.<br>
            If you did not expect this invitation, you can safely ignore this email.
        </p>
    </div>

    <div class="footer">
        POS1 &mdash; Cloud POS for Philippine Retail
    </div>
</div>
</body>
</html>
