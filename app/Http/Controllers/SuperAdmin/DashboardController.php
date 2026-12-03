<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BillingInvoice;
use App\Models\BillingPayment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\WebhookLog;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        // All date grouping uses Manila time so "this month" means Manila December,
        // not UTC November. Timestamps stay stored as UTC in the DB.
        $tz  = 'Asia/Manila';
        $now = now($tz);

        $monthStart = $now->copy()->startOfMonth();
        $monthEnd   = $now->copy()->endOfMonth();

        // ── Core KPIs ────────────────────────────────────────────────────────────

        $totalTenants  = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();

        // Use explicit range so boundaries are Manila-midnight not UTC-midnight.
        $signupsThisMonth = Tenant::whereBetween('created_at', [$monthStart, $monthEnd])->count();

        $trialsEnding7d = Tenant::where('trial_ends_at', '>', $now)
            ->where('trial_ends_at', '<=', $now->copy()->addDays(7))
            ->count();

        $subCounts = Subscription::allTenants()
            ->selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $activePaying = (int) ($subCounts['active']   ?? 0);
        $pastDueCount = (int) ($subCounts['past_due'] ?? 0);

        $churnThisMonth = Subscription::allTenants()
            ->where('status', 'canceled')
            ->whereBetween('canceled_at', [$monthStart, $monthEnd])
            ->count();

        // ── Billing ───────────────────────────────────────────────────────────────

        $mrrCents = BillingInvoice::allTenants()
            ->where('status', 'paid')
            ->where('interval', 'monthly')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount_paid');

        $arrCents = BillingInvoice::allTenants()
            ->where('status', 'paid')
            ->where('interval', 'yearly')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount_paid');

        // ── Chart: MRR last 12 months ─────────────────────────────────────────────
        // startOfMonth() BEFORE subMonths() prevents day-overflow (e.g. Nov 30 − 9mo ≠ Mar 2).

        $months = collect(range(11, 0))->map(
            fn ($i) => $now->copy()->startOfMonth()->subMonths($i)->format('Y-m')
        );

        $mrrByMonth = BillingInvoice::allTenants()
            ->where('status', 'paid')
            ->where('interval', 'monthly')
            ->where('paid_at', '>=', $now->copy()->startOfMonth()->subMonths(11))
            ->get(['paid_at', 'amount_paid'])
            // Convert each invoice timestamp to Manila before grouping so a
            // Manila-Dec-1 invoice isn't bucketed into November.
            ->groupBy(fn ($inv) => $inv->paid_at->setTimezone($tz)->format('Y-m'))
            ->map(fn ($grp) => $grp->sum('amount_paid'));

        $mrrHistory = $months->map(fn ($m) => [
            'month' => $m,
            'total' => (int) ($mrrByMonth[$m] ?? 0),
        ])->values();

        // ── Chart: Signups vs Cancellations last 12 months ───────────────────────

        $signupsByMonth = Tenant::where('created_at', '>=', $now->copy()->startOfMonth()->subMonths(11))
            ->get(['created_at'])
            ->groupBy(fn ($t) => $t->created_at->setTimezone($tz)->format('Y-m'))
            ->map->count();

        $cancelsByMonth = Subscription::allTenants()
            ->where('status', 'canceled')
            ->where('canceled_at', '>=', $now->copy()->startOfMonth()->subMonths(11))
            ->get(['canceled_at'])
            ->groupBy(fn ($s) => $s->canceled_at->setTimezone($tz)->format('Y-m'))
            ->map->count();

        $signupsCancellationsHistory = $months->map(fn ($m) => [
            'month'         => $m,
            'signups'       => (int) ($signupsByMonth[$m] ?? 0),
            'cancellations' => (int) ($cancelsByMonth[$m] ?? 0),
        ])->values();

        // ── Needs attention ───────────────────────────────────────────────────────

        $failedPayments = BillingPayment::allTenants()
            ->where('status', 'failed')
            ->with('tenant:id,name,slug')
            ->latest()
            ->limit(5)
            ->get(['id', 'tenant_id', 'amount', 'created_at'])
            ->map(fn ($p) => [
                'id'          => $p->id,
                'tenant_id'   => $p->tenant_id,
                'tenant_name' => $p->tenant?->name ?? '—',
                'amount'      => $p->amount,
                'created_at'  => $p->created_at,
            ]);

        $trialsExpiring3d = Tenant::where('trial_ends_at', '>', $now)
            ->where('trial_ends_at', '<=', $now->copy()->addDays(3))
            ->orderBy('trial_ends_at')
            ->limit(5)
            ->get(['id', 'name', 'slug', 'trial_ends_at'])
            ->map(fn ($t) => [
                'id'            => $t->id,
                'name'          => $t->name,
                'slug'          => $t->slug,
                'trial_ends_at' => $t->trial_ends_at,
                'hours_left'    => max(0, (int) $now->diffInHours($t->trial_ends_at, false)),
                'created_at'    => $t->created_at,
            ]);

        $failedWebhooks = WebhookLog::where('status', 'failed')
            ->with('tenant:id,name,slug')
            ->latest()
            ->limit(5)
            ->get(['id', 'tenant_id', 'event_type', 'error', 'created_at'])
            ->map(fn ($w) => [
                'id'          => $w->id,
                'tenant_name' => $w->tenant?->name ?? '—',
                'event_type'  => $w->event_type,
                'error'       => $w->error,
                'created_at'  => $w->created_at,
            ]);

        $unverifiedDomains = TenantDomain::where('type', 'custom')
            ->whereNull('verified_at')
            ->with('tenant:id,name,slug')
            ->latest()
            ->limit(5)
            ->get(['id', 'tenant_id', 'domain', 'created_at'])
            ->map(fn ($d) => [
                'id'          => $d->id,
                'tenant_id'   => $d->tenant_id,
                'tenant_name' => $d->tenant?->name ?? '—',
                'domain'      => $d->domain,
                'created_at'  => $d->created_at,
            ]);

        // Tenants that have more users than their plan allows (bug 4).
        $overLimitTenants = Tenant::with('plan')
            ->withCount('users')
            ->get()
            ->filter(fn ($t) =>
                $t->plan !== null
                && $t->plan->max_users !== null
                && $t->users_count > $t->plan->max_users
            )
            ->take(5)
            ->values()
            ->map(fn ($t) => [
                'id'          => $t->id,
                'name'        => $t->name,
                'slug'        => $t->slug,
                'issue'       => "Users: {$t->users_count} / {$t->plan->max_users} (plan limit)",
                'created_at'  => $t->created_at,
            ]);

        // ── Plan distribution ─────────────────────────────────────────────────────

        $tenantsByPlan = Plan::withCount([
            'tenants as tenant_count',
            'tenants as active_subscription_count' => fn ($q) => $q->whereHas(
                'subscriptions', fn ($s) => $s->where('status', 'active')
            ),
        ])->orderBy('sort_order')->get(['id', 'code', 'name']);

        // ── Recent signups ────────────────────────────────────────────────────────

        $recentTenants = Tenant::with(['plan', 'owner', 'activeSubscription.plan'])
            ->latest()
            ->limit(10)
            ->get(['id', 'name', 'slug', 'status', 'plan_id', 'trial_ends_at', 'created_at']);

        // ── Activity feed (all tenants) ───────────────────────────────────────────

        $recentActivity = AuditLog::allTenants()
            ->with(['tenant:id,name', 'user:id,name'])
            ->latest('created_at')
            ->limit(20)
            ->get(['id', 'tenant_id', 'user_id', 'action', 'created_at'])
            ->map(fn ($log) => [
                'action'      => $log->action,
                'tenant_name' => $log->tenant?->name ?? 'Platform',
                'user_name'   => $log->user?->name ?? 'System',
                'created_at'  => $log->created_at,
            ]);

        return Inertia::render('super-admin/Dashboard', [
            'stats' => [
                'total_tenants'         => $totalTenants,
                'active_tenants'        => $activeTenants,
                'mrr_cents'             => (int) $mrrCents,
                'arr_cents'             => (int) $arrCents,
                'active_paying'         => $activePaying,
                'past_due_count'        => $pastDueCount,
                'trials_ending_7d'      => $trialsEnding7d,
                'churn_this_month'      => $churnThisMonth,
                'signups_this_month'    => $signupsThisMonth,
                'subscription_statuses' => $subCounts,
            ],
            'needs_attention' => [
                'failed_payments'    => $failedPayments,
                'trials_expiring_3d' => $trialsExpiring3d,
                'failed_webhooks'    => $failedWebhooks,
                'unverified_domains' => $unverifiedDomains,
                'over_limit'         => $overLimitTenants,
            ],
            'mrr_history'                  => $mrrHistory,
            'signups_cancellations_history' => $signupsCancellationsHistory,
            'tenants_by_plan'              => $tenantsByPlan,
            'recent_tenants'               => $recentTenants,
            'recent_activity'              => $recentActivity,
        ]);
    }
}
