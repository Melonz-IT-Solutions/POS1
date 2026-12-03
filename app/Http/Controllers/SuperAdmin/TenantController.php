<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BillingInvoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantNote;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Tenant::with(['plan', 'owner'])
            ->withCount(['users'])
            ->latest();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('search') . '%')
                  ->orWhere('slug', 'like', '%' . $request->input('search') . '%');
            });
        }

        if ($request->filled('plan')) {
            $query->whereHas('plan', fn ($q) => $q->where('code', $request->input('plan')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return Inertia::render('super-admin/Tenants', [
            'tenants' => $query->paginate(25)->withQueryString(),
            'plans'   => Plan::orderBy('sort_order')->get(['id', 'code', 'name']),
            'filters' => $request->only(['search', 'plan', 'status']),
        ]);
    }

    public function show(Tenant $tenant): Response
    {
        $tenant->load(['plan', 'owner', 'domains', 'activeSubscription.plan']);

        $subscriptions = Subscription::allTenants()
            ->where('tenant_id', $tenant->id)
            ->with('plan')
            ->latest()
            ->limit(10)
            ->get();

        $invoices = BillingInvoice::allTenants()
            ->where('tenant_id', $tenant->id)
            ->with('payments')
            ->latest()
            ->limit(10)
            ->get();

        $notes = TenantNote::where('tenant_id', $tenant->id)
            ->with('platformAdmin:id,name')
            ->latest()
            ->get(['id', 'platform_admin_id', 'body', 'created_at']);

        $userCount    = User::allTenants()->where('tenant_id', $tenant->id)->count();
        $productCount = \App\Models\Product::allTenants()->where('tenant_id', $tenant->id)->count();

        return Inertia::render('super-admin/TenantShow', [
            'tenant'        => $tenant,
            'subscriptions' => $subscriptions,
            'invoices'      => $invoices,
            'notes'         => $notes,
            'plans'         => Plan::where('is_active', true)->orderBy('sort_order')->get(['id', 'code', 'name']),
            'usage'         => [
                'users'         => $userCount,
                'user_limit'    => $tenant->plan?->max_users,
                'products'      => $productCount,
                'product_limit' => $tenant->plan?->max_products,
            ],
        ]);
    }

    public function changePlan(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'reason'  => ['required', 'string', 'max:500'],
        ]);

        $oldPlan = $tenant->plan?->name ?? 'none';
        $plan    = Plan::findOrFail($data['plan_id']);
        $tenant->update(['plan_id' => $plan->id]);

        AuditLog::create([
            'tenant_id'      => $tenant->id,
            'user_id'        => auth()->id(),
            'action'         => 'platform.plan_changed',
            'auditable_type' => Tenant::class,
            'auditable_id'   => $tenant->id,
            'old_values'     => ['plan' => $oldPlan],
            'new_values'     => ['plan' => $plan->name, 'reason' => $data['reason']],
            'ip_address'     => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'created_at'     => now(),
        ]);

        return redirect()->route('super-admin.tenants.show', $tenant)
            ->with('success', "Plan changed to \"{$plan->name}\" for {$tenant->name}.");
    }

    public function toggleStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $newStatus = $tenant->status === 'active' ? 'suspended' : 'active';
        $oldStatus = $tenant->status;
        $tenant->update(['status' => $newStatus]);

        AuditLog::create([
            'tenant_id'      => $tenant->id,
            'user_id'        => auth()->id(),
            'action'         => 'platform.status_changed',
            'auditable_type' => Tenant::class,
            'auditable_id'   => $tenant->id,
            'old_values'     => ['status' => $oldStatus],
            'new_values'     => ['status' => $newStatus, 'reason' => $data['reason']],
            'ip_address'     => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'created_at'     => now(),
        ]);

        return redirect()->route('super-admin.tenants.show', $tenant)
            ->with('success', "Tenant status changed to \"{$newStatus}\".");
    }

    public function extendTrial(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'days'   => ['required', 'integer', 'min:1', 'max:365'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $oldEndsAt = $tenant->trial_ends_at;

        // Extend from today if trial already expired, otherwise from current end date.
        $base = ($oldEndsAt && $oldEndsAt->isFuture()) ? $oldEndsAt : now();
        $newEndsAt = $base->copy()->addDays($data['days']);

        $tenant->update(['trial_ends_at' => $newEndsAt]);

        AuditLog::create([
            'tenant_id'      => $tenant->id,
            'user_id'        => auth()->id(),
            'action'         => 'platform.trial_extended',
            'auditable_type' => Tenant::class,
            'auditable_id'   => $tenant->id,
            'old_values'     => ['trial_ends_at' => $oldEndsAt?->toDateString()],
            'new_values'     => ['trial_ends_at' => $newEndsAt->toDateString(), 'days' => $data['days'], 'reason' => $data['reason']],
            'ip_address'     => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'created_at'     => now(),
        ]);

        return redirect()->route('super-admin.tenants.show', $tenant)
            ->with('success', "Trial extended by {$data['days']} days (now ends {$newEndsAt->toDateString()}).");
    }

    public function compMonths(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'months' => ['required', 'integer', 'min:1', 'max:24'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        // Try to extend active subscription period first; fall back to extending trial.
        $subscription = Subscription::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->latest()
            ->first();

        if ($subscription) {
            $oldEnd = $subscription->current_period_end;
            $newEnd = ($oldEnd ?? now())->copy()->addMonths($data['months']);
            $subscription->update(['current_period_end' => $newEnd]);

            $auditAction  = 'platform.subscription_comped';
            $auditOld     = ['current_period_end' => $oldEnd?->toDateString()];
            $auditNew     = ['current_period_end' => $newEnd->toDateString(), 'months' => $data['months'], 'reason' => $data['reason']];
            $successMsg   = "{$data['months']} comp month(s) applied. Subscription extends to {$newEnd->toDateString()}.";
        } else {
            // No active subscription — extend / grant trial instead.
            $base       = ($tenant->trial_ends_at && $tenant->trial_ends_at->isFuture()) ? $tenant->trial_ends_at : now();
            $newEndsAt  = $base->copy()->addMonths($data['months']);
            $oldEndsAt  = $tenant->trial_ends_at;
            $tenant->update(['trial_ends_at' => $newEndsAt]);

            $auditAction = 'platform.trial_comped';
            $auditOld    = ['trial_ends_at' => $oldEndsAt?->toDateString()];
            $auditNew    = ['trial_ends_at' => $newEndsAt->toDateString(), 'months' => $data['months'], 'reason' => $data['reason']];
            $successMsg  = "{$data['months']} comp month(s) applied as trial extension (now ends {$newEndsAt->toDateString()}).";
        }

        AuditLog::create([
            'tenant_id'      => $tenant->id,
            'user_id'        => auth()->id(),
            'action'         => $auditAction,
            'auditable_type' => Tenant::class,
            'auditable_id'   => $tenant->id,
            'old_values'     => $auditOld,
            'new_values'     => $auditNew,
            'ip_address'     => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'created_at'     => now(),
        ]);

        return redirect()->route('super-admin.tenants.show', $tenant)
            ->with('success', $successMsg);
    }

    public function addNote(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        TenantNote::create([
            'tenant_id'        => $tenant->id,
            'platform_admin_id'=> auth()->id(),
            'body'             => $data['body'],
        ]);

        return redirect()->route('super-admin.tenants.show', $tenant)
            ->with('success', 'Note added.');
    }

    public function deleteNote(Tenant $tenant, TenantNote $note): RedirectResponse
    {
        abort_unless($note->tenant_id === $tenant->id, 404);
        $note->delete();

        return redirect()->route('super-admin.tenants.show', $tenant)
            ->with('success', 'Note deleted.');
    }
}
