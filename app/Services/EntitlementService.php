<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;

class EntitlementService
{
    // ── Feature access ───────────────────────────────────────────────────────

    /**
     * Returns true if the tenant's plan includes the given feature key.
     * Always returns true when no plan is set (graceful degradation).
     */
    public function can(Tenant $tenant, string $featureKey): bool
    {
        $plan = $this->planFor($tenant);

        if ($plan === null) {
            return true;
        }

        return $plan->features->contains('key', $featureKey);
    }

    // ── Limit checks ─────────────────────────────────────────────────────────

    /**
     * Returns true if the tenant has not yet reached the limit for the
     * given metric ('products' | 'users' | 'transactions').
     */
    public function withinLimit(Tenant $tenant, string $metric): bool
    {
        $plan = $this->planFor($tenant);

        if ($plan === null) {
            return true;
        }

        return match ($metric) {
            'products'     => $this->checkProducts($tenant, $plan),
            'users'        => $this->checkUsers($tenant, $plan),
            'transactions' => $this->checkTransactions($tenant, $plan),
            default        => true,
        };
    }

    /**
     * Returns the numeric limit for the given metric, or null for unlimited.
     */
    public function limitFor(Tenant $tenant, string $metric): ?int
    {
        $plan = $this->planFor($tenant);

        if ($plan === null) {
            return null;
        }

        return match ($metric) {
            'products'     => $plan->max_products,
            'users'        => $plan->max_users,
            'transactions' => $plan->max_monthly_transactions,
            default        => null,
        };
    }

    // ── Shared props helper ──────────────────────────────────────────────────

    /**
     * Returns a flat array of enabled feature keys for the tenant.
     * Used to share with the frontend via HandleInertiaRequests.
     *
     * @return string[]
     */
    public function featureFlags(Tenant $tenant): array
    {
        $plan = $this->planFor($tenant);

        if ($plan === null) {
            return [];
        }

        return $plan->features->pluck('key')->all();
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** @var array<int, Plan> */
    private array $planCache = [];

    private function planFor(Tenant $tenant): ?Plan
    {
        if ($tenant->plan_id === null) {
            return null;
        }

        // Per-request memoization avoids duplicate DB queries when multiple
        // entitlement checks fire in one request, without serializing Eloquent
        // models into Redis (which causes __PHP_Incomplete_Class on deserialization).
        return $this->planCache[$tenant->plan_id]
            ??= Plan::with('features')->find($tenant->plan_id);
    }

    private function checkProducts(Tenant $tenant, Plan $plan): bool
    {
        if ($plan->max_products === null) {
            return true;
        }

        $count = Product::allTenants()
            ->where('tenant_id', $tenant->id)
            ->count();

        return $count < $plan->max_products;
    }

    private function checkUsers(Tenant $tenant, Plan $plan): bool
    {
        if ($plan->max_users === null) {
            return true;
        }

        $count = User::allTenants()
            ->where('tenant_id', $tenant->id)
            ->count();

        return $count < $plan->max_users;
    }

    private function checkTransactions(Tenant $tenant, Plan $plan): bool
    {
        if ($plan->max_monthly_transactions === null) {
            return true;
        }

        $count = Sale::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        return $count < $plan->max_monthly_transactions;
    }
}
