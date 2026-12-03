<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\BillingInvoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly TenantContext       $tenantContext,
    ) {}

    public function index(): Response
    {
        $tenant       = $this->tenantContext->currentOrFail();
        $subscription = $this->subscriptions->currentSubscription($tenant);
        $invoices     = BillingInvoice::allTenants()
            ->where('tenant_id', $tenant->id)
            ->with('payments')
            ->latest()
            ->limit(12)
            ->get();

        $plans = Plan::where('is_active', true)
            ->with('features')
            ->orderBy('sort_order')
            ->get();

        $tenant->loadMissing('plan');

        return Inertia::render('billing/Index', [
            'tenant' => array_merge($tenant->toArray(), [
                'on_trial'            => $tenant->isOnTrial(),
                'trial_days_left'     => $tenant->trialDaysLeft(),
                'subscription_status' => $subscription?->status,
            ]),
            'subscription' => $subscription,
            'invoices'     => $invoices,
            'plans'        => $plans,
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id'  => ['required', 'exists:plans,id'],
            'interval' => ['required', 'in:monthly,yearly'],
        ]);

        $tenant = $this->tenantContext->currentOrFail();
        $plan   = Plan::findOrFail($request->input('plan_id'));

        if ($plan->price_monthly === 0 && $plan->price_yearly === 0) {
            return response()->json(['error' => 'Free plan does not require a checkout.'], 422);
        }

        $checkoutUrl = $this->subscriptions->createCheckout(
            tenant:     $tenant,
            plan:       $plan,
            interval:   $request->input('interval'),
            successUrl: route('billing.success'),
            cancelUrl:  route('billing.cancel'),
        );

        // Return the URL as JSON — the frontend performs window.location.href
        // so the browser does a full-page navigation (not XHR), which avoids
        // CORS preflight issues when redirecting to Xendit's checkout domain.
        return response()->json(['url' => $checkoutUrl]);
    }

    public function success(): RedirectResponse
    {
        // The webhook handles actual activation. This is just the browser return.
        return redirect()->route('billing.index')
            ->with('success', 'Payment received! Your subscription will be activated momentarily.');
    }

    public function cancel(): RedirectResponse
    {
        return redirect()->route('billing.index')
            ->with('info', 'Checkout was cancelled. Your plan has not changed.');
    }

    public function cancelSubscription(Request $request): RedirectResponse
    {
        $request->validate([
            'immediately' => ['boolean'],
        ]);

        $tenant       = $this->tenantContext->currentOrFail();
        $subscription = $this->subscriptions->currentSubscription($tenant);

        if (! $subscription) {
            return redirect()->route('billing.index')
                ->with('error', 'No active subscription found.');
        }

        $immediately = (bool) $request->input('immediately', false);
        $this->subscriptions->cancel($subscription, $immediately);

        $message = $immediately
            ? 'Your subscription has been canceled immediately.'
            : 'Your subscription will remain active until the end of the billing period.';

        return redirect()->route('billing.index')->with('success', $message);
    }
}
