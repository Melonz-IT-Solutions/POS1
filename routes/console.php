<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Subscription lifecycle ────────────────────────────────────────────────────

// Trial-ending-soon emails: 7-day and 1-day warnings, sent at 09:00 each day.
Schedule::command('app:subscription-reminders')->dailyAt('09:00');

// Downgrade expired-trial tenants to Free plan, sent at 00:05 each day.
Schedule::command('app:expire-trials')->dailyAt('00:05');

// Downgrade past_due subscriptions after 7-day grace period, runs at 01:00 each day.
Schedule::command('app:enforce-past-due')->dailyAt('01:00');

// Daily sales report emails to tenants that have opted in, sent at 08:00 each day.
Schedule::command('app:daily-sales-reports')->dailyAt('08:00');

// Low-stock alert emails to tenants that have opted in, sent at 07:00 each day.
Schedule::command('app:low-stock-alerts')->dailyAt('07:00');

// Deactivate expired discounts every hour.
Schedule::command('app:deactivate-expired-discounts')->hourly();
