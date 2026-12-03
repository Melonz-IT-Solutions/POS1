<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Creates the "Default Store" tenant that all existing seeded data belongs to.
 *
 * Run BEFORE any seeder that creates business records (settings, users, etc.).
 * Idempotent — safe to run multiple times.
 */
class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'default')->first();

        $freePlan = Plan::where('code', 'free')->first();

        if (! $tenant) {
            $tenant = Tenant::create([
                'name'          => 'Default Store',
                'slug'          => 'default',
                'status'        => 'active',
                'plan_id'       => $freePlan?->id,
                'trial_ends_at' => now()->addDays(14),
            ]);

            TenantDomain::create([
                'tenant_id'  => $tenant->id,
                'domain'     => 'default.' . config('tenancy.domain', 'pos1.ph'),
                'type'       => 'subdomain',
                'is_primary' => true,
                'verified_at'=> now(),
            ]);
        }

        // Ensure plan is assigned even if tenant already existed (re-run safety).
        if ($tenant->plan_id === null && $freePlan) {
            $tenant->update(['plan_id' => $freePlan->id]);
        }

        // Set context so subsequent seeders that create models auto-fill tenant_id.
        app(TenantContext::class)->set($tenant);
    }
}
