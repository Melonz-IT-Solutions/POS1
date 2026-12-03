<?php

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\CheckoutResult;
use App\DTOs\WebhookEvent;
use App\Exceptions\InvalidWebhookSignatureException;
use App\Models\BillingInvoice;
use App\Models\BillingPayment;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeSubTenant(string $slug): Tenant
{
    $tenant = Tenant::create([
        'name'   => "Store {$slug}",
        'slug'   => $slug,
        'status' => 'active',
    ]);

    TenantDomain::create([
        'tenant_id'   => $tenant->id,
        'domain'      => "{$slug}.pos1.ph",
        'type'        => 'subdomain',
        'is_primary'  => true,
        'verified_at' => now(),
    ]);

    return $tenant;
}

function makePaidPlan(string $code = 'pro'): Plan
{
    return Plan::create([
        'code'          => $code,
        'name'          => ucfirst($code),
        'price_monthly' => 99900,
        'price_yearly'  => 999900,
        'max_products'  => 500,
        'max_users'     => 10,
        'is_active'     => true,
        'sort_order'    => 2,
    ]);
}

function makePaymentPaidEvent(array $overrides = []): WebhookEvent
{
    return new WebhookEvent(
        type:             $overrides['type']             ?? 'payment.paid',
        gatewayPaymentId: $overrides['gatewayPaymentId'] ?? 'pay_test_123',
        gatewaySessionId: $overrides['gatewaySessionId'] ?? 'cs_test_123',
        amount:           $overrides['amount']           ?? 99900,
        currency:         'PHP',
        paymentMethod:    'gcash',
        metadata:         $overrides['metadata']         ?? [],
    );
}

// ── SubscriptionService — createCheckout ─────────────────────────────────────

describe('SubscriptionService::createCheckout', function () {

    it('creates a pending invoice and payment record then returns checkout URL', function () {
        $tenant = makeSubTenant('checkout-test');
        $plan   = makePaidPlan('pro_checkout');

        // Mock gateway
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('createCheckoutSession')
            ->once()
            ->andReturn(new CheckoutResult('inv_abc', 'https://checkout.xendit.co/web/inv_abc'));

        app()->instance(PaymentGatewayInterface::class, $gateway);
        app(TenantContext::class)->set($tenant);

        $service = app(SubscriptionService::class);
        $url     = DB::transaction(fn () => $service->createCheckout(
            $tenant, $plan, 'monthly',
            'https://pos1.ph/billing/success',
            'https://pos1.ph/billing/cancel',
        ));

        expect($url)->toBe('https://checkout.xendit.co/web/inv_abc');

        $invoice = BillingInvoice::allTenants()->where('tenant_id', $tenant->id)->first();
        expect($invoice)->not->toBeNull();
        expect($invoice->status)->toBe('open');
        expect($invoice->amount_due)->toBe(99900);

        $payment = BillingPayment::allTenants()->where('tenant_id', $tenant->id)->first();
        expect($payment)->not->toBeNull();
        expect($payment->status)->toBe('pending');

        $subscription = Subscription::allTenants()->where('tenant_id', $tenant->id)->first();
        expect($subscription)->not->toBeNull();
        expect($subscription->status)->toBe('pending');
        expect($subscription->gateway_session_id)->toBe('inv_abc');
    });

});

// ── SubscriptionService::handleWebhookEvent — payment.paid ───────────────────

describe('SubscriptionService — payment.paid webhook', function () {

    it('activates subscription and updates invoice and payment on payment.paid', function () {
        $tenant = makeSubTenant('wh-activate');
        $plan   = makePaidPlan('pro_wh');

        // Pre-create pending records as createCheckout would have.
        app(TenantContext::class)->set($tenant);
        $invoice = BillingInvoice::allTenants()->create([
            'tenant_id'    => $tenant->id,
            'number'       => 'INV-TEST-0001',
            'status'       => 'open',
            'interval'     => 'monthly',
            'amount_due'   => 99900,
            'amount_paid'  => 0,
            'currency'     => 'PHP',
            'period_start' => now(),
            'period_end'   => now()->addMonth(),
        ]);

        BillingPayment::allTenants()->create([
            'tenant_id'  => $tenant->id,
            'invoice_id' => $invoice->id,
            'gateway'    => 'xendit',
            'status'     => 'pending',
            'amount'     => 99900,
            'currency'   => 'PHP',
        ]);

        $event = makePaymentPaidEvent([
            'metadata' => [
                'tenant_id'  => (string) $tenant->id,
                'plan_id'    => (string) $plan->id,
                'interval'   => 'monthly',
                'invoice_id' => (string) $invoice->id,
            ],
        ]);

        app(SubscriptionService::class)->handleWebhookEvent($event);

        $subscription = Subscription::allTenants()->where('tenant_id', $tenant->id)->first();
        expect($subscription)->not->toBeNull();
        expect($subscription->status)->toBe('active');
        expect($subscription->plan_id)->toBe($plan->id);
        expect($subscription->current_period_end)->not->toBeNull();

        $invoice->refresh();
        expect($invoice->status)->toBe('paid');
        expect($invoice->amount_paid)->toBe(99900);
        expect($invoice->paid_at)->not->toBeNull();

        $payment = BillingPayment::allTenants()->where('invoice_id', $invoice->id)->first();
        expect($payment->status)->toBe('paid');
        expect($payment->gateway_payment_id)->toBe('pay_test_123');

        // Tenant plan_id should be updated.
        $tenant->refresh();
        expect($tenant->plan_id)->toBe($plan->id);
    });

    it('is idempotent — ignores duplicate payment.paid events', function () {
        $tenant = makeSubTenant('wh-idempotent');
        $plan   = makePaidPlan('pro_idem');
        app(TenantContext::class)->set($tenant);

        // Create already-paid payment.
        BillingPayment::allTenants()->create([
            'tenant_id'          => $tenant->id,
            'gateway'            => 'paymongo',
            'gateway_payment_id' => 'pay_test_dupe',
            'status'             => 'paid',
            'amount'             => 99900,
            'currency'           => 'PHP',
            'paid_at'            => now(),
        ]);

        $event = makePaymentPaidEvent([
            'gatewayPaymentId' => 'pay_test_dupe',
            'metadata'         => [
                'tenant_id' => (string) $tenant->id,
                'plan_id'   => (string) $plan->id,
                'interval'  => 'monthly',
            ],
        ]);

        // Should not throw and should not create a second subscription.
        app(SubscriptionService::class)->handleWebhookEvent($event);

        $count = Subscription::allTenants()->where('tenant_id', $tenant->id)->count();
        expect($count)->toBe(0);
    });

});

// ── SubscriptionService — payment.failed ─────────────────────────────────────

describe('SubscriptionService — payment.failed webhook', function () {

    it('marks subscription as past_due on payment.failed', function () {
        $tenant = makeSubTenant('wh-failed');
        $plan   = makePaidPlan('pro_fail');
        app(TenantContext::class)->set($tenant);

        $subscription = Subscription::allTenants()->create([
            'tenant_id' => $tenant->id,
            'plan_id'   => $plan->id,
            'interval'  => 'monthly',
            'status'    => 'active',
            'gateway'   => 'paymongo',
        ]);

        $event = makePaymentPaidEvent([
            'type'     => 'payment.failed',
            'metadata' => ['tenant_id' => (string) $tenant->id],
        ]);

        app(SubscriptionService::class)->handleWebhookEvent($event);

        $subscription->refresh();
        expect($subscription->status)->toBe('past_due');
    });

});

// ── SubscriptionService — cancel ─────────────────────────────────────────────

describe('SubscriptionService::cancel', function () {

    it('cancels subscription immediately and reverts to free plan', function () {
        $freePlan = Plan::create([
            'code' => 'free', 'name' => 'Free',
            'price_monthly' => 0, 'price_yearly' => 0,
            'max_products' => 50, 'max_users' => 2,
            'is_active' => true, 'sort_order' => 1,
        ]);
        $plan   = makePaidPlan('pro_cancel');
        $tenant = makeSubTenant('cancel-now');
        app(TenantContext::class)->set($tenant);
        $tenant->update(['plan_id' => $plan->id]);

        $subscription = Subscription::allTenants()->create([
            'tenant_id' => $tenant->id,
            'plan_id'   => $plan->id,
            'interval'  => 'monthly',
            'status'    => 'active',
            'gateway'   => 'paymongo',
        ]);

        app(SubscriptionService::class)->cancel($subscription, immediately: true);

        $subscription->refresh();
        expect($subscription->status)->toBe('canceled');
        expect($subscription->canceled_at)->not->toBeNull();

        $tenant->refresh();
        expect($tenant->plan_id)->toBe($freePlan->id);
    });

    it('sets cancel_at_period_end when not immediate', function () {
        $plan   = makePaidPlan('pro_cancel_pe');
        $tenant = makeSubTenant('cancel-end');
        app(TenantContext::class)->set($tenant);

        $subscription = Subscription::allTenants()->create([
            'tenant_id' => $tenant->id,
            'plan_id'   => $plan->id,
            'interval'  => 'monthly',
            'status'    => 'active',
            'gateway'   => 'paymongo',
        ]);

        app(SubscriptionService::class)->cancel($subscription, immediately: false);

        $subscription->refresh();
        expect($subscription->status)->toBe('active');
        expect($subscription->cancel_at_period_end)->toBeTrue();
        expect($subscription->canceled_at)->not->toBeNull();
    });

});

// ── Webhook controller — signature ───────────────────────────────────────────

describe('XenditWebhookController — token verification', function () {

    it('returns 403 when token is invalid', function () {
        // Bind a gateway that always throws.
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('constructWebhookEvent')
            ->andThrow(new InvalidWebhookSignatureException());
        app()->instance(PaymentGatewayInterface::class, $gateway);

        $this->post(route('webhooks.xendit'), [], ['x-callback-token' => 'bad'])
            ->assertStatus(403);
    });

    it('returns 200 for a valid event', function () {
        $event = makePaymentPaidEvent([
            'metadata' => ['tenant_id' => '999', 'plan_id' => '999', 'interval' => 'monthly'],
        ]);

        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('constructWebhookEvent')->andReturn($event);
        app()->instance(PaymentGatewayInterface::class, $gateway);

        // SubscriptionService will just log 'unknown tenant' and not throw.
        $this->post(route('webhooks.xendit'), [], ['x-callback-token' => 'valid'])
            ->assertStatus(200);
    });

});
