<?php

namespace App\Console\Commands;

use App\Mail\TrialEndingSoonMail;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Sends trial-ending-soon emails to tenants whose trial expires in 7 or 1 days.
 * Scheduled daily at 09:00.
 */
class SendSubscriptionReminders extends Command
{
    protected $signature   = 'app:subscription-reminders';
    protected $description = 'Send trial-ending-soon reminder emails (7-day and 1-day warnings)';

    public function handle(): int
    {
        $sent = 0;

        foreach ([7, 1] as $days) {
            $start = now()->addDays($days)->startOfDay();
            $end   = now()->addDays($days)->endOfDay();

            $tenants = Tenant::withoutGlobalScopes()
                ->whereBetween('trial_ends_at', [$start, $end])
                ->where('status', 'active')
                ->whereNull('plan_id')  // no paid plan yet
                ->with('owner')
                ->get();

            foreach ($tenants as $tenant) {
                if (! $tenant->owner?->email) {
                    continue;
                }

                Mail::to($tenant->owner->email)
                    ->queue(new TrialEndingSoonMail($tenant, $days));

                $sent++;
                $this->line("  Queued trial-ending-soon ({$days}d) → {$tenant->owner->email}");
            }
        }

        $this->info("Subscription reminders: {$sent} email(s) queued.");

        return self::SUCCESS;
    }
}
