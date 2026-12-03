<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;

class UsageService
{
    public function __construct(private EntitlementService $entitlements) {}

    /**
     * Returns current usage metrics and plan limits for the given tenant.
     *
     * @return array{
     *     products: array{used: int, limit: int|null},
     *     users:    array{used: int, limit: int|null},
     *     transactions_this_month: int,
     *     revenue_this_month: int,
     *     plan: array{name: string, code: string}|null,
     *     plan_features: array<string, string>,
     * }
     */
    public function usageFor(Tenant $tenant): array
    {
        $plan = $tenant->plan;

        $productsUsed = Product::allTenants()
            ->where('tenant_id', $tenant->id)
            ->count();

        $usersUsed = User::allTenants()
            ->where('tenant_id', $tenant->id)
            ->count();

        $monthStart = now()->startOfMonth();

        $transactionsThisMonth = Sale::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $monthStart)
            ->count();

        $revenueThisMonth = (int) Sale::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $monthStart)
            ->sum('total_amount');

        return [
            'products' => [
                'used'  => $productsUsed,
                'limit' => $plan?->max_products,
            ],
            'users' => [
                'used'  => $usersUsed,
                'limit' => $plan?->max_users,
            ],
            'transactions' => [
                'used'  => $transactionsThisMonth,
                'limit' => $plan?->max_monthly_transactions,
            ],
            'transactions_this_month' => $transactionsThisMonth,
            'revenue_this_month'      => $revenueThisMonth,
            'plan'     => $plan ? ['name' => $plan->name, 'code' => $plan->code] : null,
            'plan_features' => $plan
                ? $plan->features->pluck('name', 'key')->all()
                : [],
        ];
    }

    /**
     * Returns warning strings for metrics that are ≥80% of their limit.
     * Returns an empty array when everything is fine.
     *
     * @return string[]
     */
    public function warnings(Tenant $tenant): array
    {
        $usage    = $this->usageFor($tenant);
        $warnings = [];

        foreach (['products', 'users', 'transactions'] as $metric) {
            $limit = $usage[$metric]['limit'];
            $used  = $usage[$metric]['used'];

            if ($limit === null || $limit <= 0) {
                continue;
            }

            $pct = $used / $limit;

            if ($used >= $limit) {
                $warnings[] = "You have reached your {$metric} limit ({$used}/{$limit}).";
            } elseif ($pct >= 0.8) {
                $remaining = $limit - $used;
                $warnings[] = "You are approaching your {$metric} limit — {$remaining} slot(s) remaining.";
            }
        }

        return $warnings;
    }
}
