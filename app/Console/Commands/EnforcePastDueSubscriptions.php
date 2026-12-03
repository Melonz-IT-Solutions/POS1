<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionPastDueMail;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Downgrades tenants whose subscription has been past_due for longer than
 * the configured grace period (default: 7 days).
 *
 * Scheduled daily at 01:00.
 */
class EnforcePastDueSubscriptions extends Command
{
    protected $signature   = 'app:enforce-past-due {--grace-days=7 : Days of grace before downgrade}';
    protected $description = 'Downgrade tenants whose subscription has been past_due beyond the grace period';

    public function handle(): int
    {
        $graceDays = (int) $this->option('grace-days');
        $cutoff    = now()->subDays($graceDays);

        // Find the Free plan to downgrade to.
        $freePlan = Plan::where('code', 'free')->first();

        if (! $freePlan) {
            $this->error('Free plan not found — cannot downgrade tenants.');
            return self::FAILURE;
        }

        // past_due subscriptions where the status has not been resolved
        // within the grace window (using updated_at as a proxy for when
        // it became past_due).
        $subscriptions = Subscription::allTenants()
            ->where('status', 'past_due')
            ->where('updated_at', '<=', $cutoff)
            ->with('plan')
            ->get();

        $downgraded = 0;

        foreach ($subscriptions as $subscription) {
            $tenant = Tenant::find($subscription->tenant_id);

            if (! $tenant) {
                continue;
            }

            // Mark the subscription as expired and downgrade the tenant's plan.
            $subscription->update(['status' => 'expired']);
            $tenant->update(['plan_id' => $freePlan->id]);

            // Load owner bypassing BelongsToTenant scope (command runs outside
            // any single-tenant context, so the global scope must not filter here).
            $ownerEmail = $tenant->owner_user_id
                ? User::allTenants()->where('id', $tenant->owner_user_id)->value('email')
                : null;

            if ($ownerEmail) {
                Mail::to($ownerEmail)->queue(new SubscriptionPastDueMail($tenant));
            }

            $downgraded++;
            $this->line("  Downgraded tenant [{$tenant->slug}] to Free (subscription #{$subscription->id}).");
        }

        $this->info("Past-due enforcement: {$downgraded} tenant(s) downgraded.");

        return self::SUCCESS;
    }
}
