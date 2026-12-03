<?php

namespace App\Console\Commands;

use App\Mail\TrialExpiredMail;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Downgrades tenants whose trial has expired and no paid subscription is active.
 * Assigns the Free plan and queues a trial-expired notification email.
 * Scheduled daily at 00:05.
 */
class ExpireTrials extends Command
{
    protected $signature   = 'app:expire-trials';
    protected $description = 'Downgrade tenants whose free trial has expired';

    public function handle(): int
    {
        $freePlan = Plan::where('code', 'free')->first();

        $expired = Tenant::withoutGlobalScopes()
            ->where('status', 'active')
            ->where('trial_ends_at', '<', now())
            ->whereNull('plan_id')           // only tenants not yet on a paid plan
            ->with('owner')
            ->get();

        foreach ($expired as $tenant) {
            // Assign Free plan.
            $tenant->update(['plan_id' => $freePlan?->id]);

            // Send notification email.
            if ($tenant->owner?->email) {
                Mail::to($tenant->owner->email)
                    ->queue(new TrialExpiredMail($tenant));
            }

            $this->line("  Expired trial → {$tenant->slug} (plan: free)");
        }

        $this->info("ExpireTrials: {$expired->count()} tenant(s) downgraded.");

        return self::SUCCESS;
    }
}
