<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\WebhookEvent;
use App\Mail\SubscriptionActivatedMail;
use App\Mail\SubscriptionCanceledMail;
use App\Mail\SubscriptionPastDueMail;
use App\Models\BillingInvoice;
use App\Models\BillingPayment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SubscriptionService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
    ) {}

    // ── Checkout ─────────────────────────────────────────────────────────────

    /**
     * Create a pending invoice + checkout session and return the redirect URL.
     */
    public function createCheckout(Tenant $tenant, Plan $plan, string $interval, string $successUrl, string $cancelUrl): string
    {
        return DB::transaction(function () use ($tenant, $plan, $interval, $successUrl, $cancelUrl) {

            // Create a pending invoice for this billing period.
            $amount   = $interval === 'yearly' ? $plan->price_yearly : $plan->price_monthly;
            $invoice  = BillingInvoice::allTenants()->create([
                'tenant_id'       => $tenant->id,
                'subscription_id' => null, // linked after subscription is created
                'number'          => $this->nextInvoiceNumber($tenant->id),
                'status'          => 'open',
                'interval'        => $interval,
                'amount_due'      => $amount,
                'amount_paid'     => 0,
                'currency'        => 'PHP',
                'period_start'    => now(),
                'period_end'      => $this->periodEnd(now(), $interval),
                'due_at'          => now()->addDays(3),
            ]);

            // Create pending payment record.
            BillingPayment::allTenants()->create([
                'tenant_id'  => $tenant->id,
                'invoice_id' => $invoice->id,
                'gateway'    => 'xendit',
                'status'     => 'pending',
                'amount'     => $amount,
                'currency'   => 'PHP',
            ]);

            // Call gateway to create hosted checkout session.
            $result = $this->gateway->createCheckoutSession(
                $tenant, $plan, $interval, $successUrl, $cancelUrl, $invoice->id,
            );

            // Create a pending subscription if none exists; update gateway_session_id.
            $subscription = Subscription::allTenants()
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', ['pending', 'active'])
                ->latest()
                ->first();

            if ($subscription) {
                $subscription->update([
                    'gateway_session_id' => $result->sessionId,
                    'status'             => 'pending',
                    'plan_id'            => $plan->id,
                    'interval'           => $interval,
                ]);
            } else {
                $subscription = Subscription::allTenants()->create([
                    'tenant_id'          => $tenant->id,
                    'plan_id'            => $plan->id,
                    'interval'           => $interval,
                    'status'             => 'pending',
                    'gateway'            => 'paymongo',
                    'gateway_session_id' => $result->sessionId,
                ]);
            }

            // Link invoice to subscription.
            $invoice->update(['subscription_id' => $subscription->id]);

            return $result->checkoutUrl;
        });
    }

    // ── Webhook handler ───────────────────────────────────────────────────────

    /**
     * Process a webhook event from the gateway.
     */
    public function handleWebhookEvent(WebhookEvent $event): void
    {
        match ($event->type) {
            'payment.paid'   => $this->handlePaymentPaid($event),
            'payment.failed' => $this->handlePaymentFailed($event),
            default          => Log::info("[billing] unhandled webhook: {$event->type}"),
        };
    }

    // ── Cancellation ─────────────────────────────────────────────────────────

    /**
     * Cancel a subscription. If $immediately is false, it expires at period end.
     */
    public function cancel(Subscription $subscription, bool $immediately = false): void
    {
        if ($immediately) {
            $subscription->update([
                'status'      => 'canceled',
                'canceled_at' => now(),
            ]);

            // Switch tenant back to Free plan.
            $freePlan = Plan::where('code', 'free')->first();
            if ($freePlan) {
                $subscription->tenant->update(['plan_id' => $freePlan->id]);
            }
        } else {
            $subscription->update([
                'cancel_at_period_end' => true,
                'canceled_at'          => now(),
            ]);
        }

        // Notify tenant owner.
        $tenant = $subscription->tenant()->withoutGlobalScopes()->with('owner')->first();
        if ($tenant?->owner?->email) {
            Mail::to($tenant->owner->email)
                ->queue(new SubscriptionCanceledMail($tenant, $subscription, $immediately));
        }
    }

    // ── Queries ───────────────────────────────────────────────────────────────

    /**
     * Returns the most recent active subscription for a tenant, or null.
     */
    public function currentSubscription(Tenant $tenant): ?Subscription
    {
        return Subscription::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->with('plan')
            ->latest()
            ->first();
    }

    /**
     * Check subscriptions that have passed their period end and mark them expired.
     * Called from a scheduled command.
     */
    public function expireOverdue(): int
    {
        return Subscription::allTenants()
            ->where('status', 'active')
            ->where('cancel_at_period_end', true)
            ->where('current_period_end', '<=', now())
            ->update(['status' => 'expired']);
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    private function handlePaymentPaid(WebhookEvent $event): void
    {
        DB::transaction(function () use ($event) {
            $tenantId  = (int) $event->meta('tenant_id');
            $planId    = (int) $event->meta('plan_id');
            $interval  = $event->meta('interval', 'monthly');
            $invoiceId = $event->meta('invoice_id') ? (int) $event->meta('invoice_id') : null;

            if (! $tenantId || ! $planId) {
                Log::warning('[billing] payment.paid event missing tenant_id or plan_id', ['meta' => $event->metadata]);
                return;
            }

            // Idempotency: skip if already processed for this gateway payment.
            $alreadyProcessed = BillingPayment::allTenants()
                ->where('gateway_payment_id', $event->gatewayPaymentId)
                ->where('status', 'paid')
                ->exists();

            if ($alreadyProcessed) {
                Log::info("[billing] duplicate payment.paid ignored: {$event->gatewayPaymentId}");
                return;
            }

            // Update payment record if we have an invoice.
            if ($invoiceId) {
                BillingPayment::allTenants()
                    ->where('invoice_id', $invoiceId)
                    ->where('status', 'pending')
                    ->update([
                        'gateway_payment_id' => $event->gatewayPaymentId,
                        'gateway_session_id' => $event->gatewaySessionId,
                        'status'             => 'paid',
                        'payment_method'     => $event->paymentMethod,
                        'amount'             => $event->amount,
                        'paid_at'            => now(),
                    ]);

                // Mark invoice paid.
                BillingInvoice::allTenants()
                    ->where('id', $invoiceId)
                    ->update([
                        'status'      => 'paid',
                        'amount_paid' => $event->amount,
                        'paid_at'     => now(),
                    ]);
            }

            // Activate / renew subscription.
            $periodStart = now();
            $periodEnd   = $this->periodEnd($periodStart, $interval);

            $subscription = Subscription::allTenants()
                ->where('tenant_id', $tenantId)
                ->whereIn('status', ['pending', 'active', 'past_due'])
                ->latest()
                ->first();

            if ($subscription) {
                $subscription->update([
                    'plan_id'              => $planId,
                    'interval'             => $interval,
                    'status'               => 'active',
                    'current_period_start' => $periodStart,
                    'current_period_end'   => $periodEnd,
                    'cancel_at_period_end' => false,
                    'gateway_session_id'   => $event->gatewaySessionId,
                ]);
            } else {
                $subscription = Subscription::allTenants()->create([
                    'tenant_id'            => $tenantId,
                    'plan_id'              => $planId,
                    'interval'             => $interval,
                    'status'               => 'active',
                    'gateway'              => 'paymongo',
                    'gateway_session_id'   => $event->gatewaySessionId,
                    'current_period_start' => $periodStart,
                    'current_period_end'   => $periodEnd,
                ]);
            }

            // Update tenant's active plan.
            \App\Models\Tenant::withoutGlobalScopes()->where('id', $tenantId)->update(['plan_id' => $planId]);

            Log::info("[billing] subscription activated: tenant={$tenantId} plan={$planId} until={$periodEnd}");

            // Send confirmation email to tenant owner.
            $subscription->loadMissing('plan');
            $tenant = Tenant::withoutGlobalScopes()->with('owner')->find($tenantId);
            if ($tenant?->owner?->email) {
                Mail::to($tenant->owner->email)
                    ->queue(new SubscriptionActivatedMail($tenant, $subscription));
            }
        });
    }

    private function handlePaymentFailed(WebhookEvent $event): void
    {
        $invoiceId = $event->meta('invoice_id') ? (int) $event->meta('invoice_id') : null;

        if ($invoiceId) {
            BillingPayment::allTenants()
                ->where('invoice_id', $invoiceId)
                ->where('status', 'pending')
                ->update(['status' => 'failed']);
        }

        // Mark subscription as past_due if it was active.
        $tenantId = (int) $event->meta('tenant_id');
        if ($tenantId) {
            Subscription::allTenants()
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->update(['status' => 'past_due']);
        }

        Log::warning("[billing] payment.failed: gateway_payment={$event->gatewayPaymentId}");

        // Notify tenant owner of the failed payment.
        if ($tenantId) {
            $tenant = Tenant::withoutGlobalScopes()->with('owner')->find($tenantId);
            if ($tenant?->owner?->email) {
                Mail::to($tenant->owner->email)
                    ->queue(new SubscriptionPastDueMail($tenant));
            }
        }
    }

    private function periodEnd(\DateTimeInterface $start, string $interval): \Carbon\Carbon
    {
        $start = \Carbon\Carbon::instance($start);

        return $interval === 'yearly'
            ? $start->addYear()
            : $start->addMonth();
    }

    private function nextInvoiceNumber(int $tenantId): string
    {
        $date = now()->format('Ymd');

        // Simple sequential per-tenant invoice number stored in tenant_sequences.
        $seq = DB::table('tenant_sequences')
            ->where('tenant_id', $tenantId)
            ->where('type', 'invoice')
            ->where('date', $date)
            ->first();

        if (! $seq) {
            DB::table('tenant_sequences')->insertOrIgnore([
                'tenant_id'  => $tenantId,
                'type'       => 'invoice',
                'date'       => $date,
                'next_val'   => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $seq = DB::table('tenant_sequences')
                ->where('tenant_id', $tenantId)->where('type', 'invoice')->where('date', $date)
                ->lockForUpdate()->first();
        } else {
            $seq = DB::table('tenant_sequences')
                ->where('tenant_id', $tenantId)->where('type', 'invoice')->where('date', $date)
                ->lockForUpdate()->first();
        }

        $val = (int) $seq->next_val;
        DB::table('tenant_sequences')
            ->where('id', $seq->id)
            ->update(['next_val' => $val + 1, 'updated_at' => now()]);

        return sprintf('INV-%s-%04d', $date, $val);
    }
}
