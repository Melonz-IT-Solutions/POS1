<?php

use App\Mail\SubscriptionActivatedMail;
use App\Mail\SubscriptionCanceledMail;
use App\Mail\SubscriptionPastDueMail;
use App\Mail\TrialEndingSoonMail;
use App\Mail\TrialExpiredMail;
use App\Mail\WelcomeMail;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeEmailTenant(string $slug): array
{
    $tenant = Tenant::create([
        'name'          => "Store {$slug}",
        'slug'          => $slug,
        'status'        => 'active',
        'trial_ends_at' => now()->addDays(14),
    ]);

    TenantDomain::create([
        'tenant_id'  => $tenant->id,
        'domain'     => "{$slug}.pos1.ph",
        'type'       => 'subdomain',
        'is_primary' => true,
        'verified_at'=> now(),
    ]);

    app(TenantContext::class)->set($tenant);

    $owner = User::create([
        'name'              => "Owner {$slug}",
        'email'             => "owner-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
    ]);
    $owner->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $owner->id]);

    return [$tenant->fresh(['owner']), $owner];
}

function makeActivePlan(string $code = 'pro_email'): Plan
{
    return Plan::firstOrCreate(
        ['code' => $code],
        [
            'name'          => 'Pro Email',
            'price_monthly' => 49900,
            'price_yearly'  => 499900,
            'max_products'  => 500,
            'max_users'     => 10,
            'is_active'     => true,
            'sort_order'    => 2,
        ]
    );
}

// ── Registration welcome email ────────────────────────────────────────────────

describe('WelcomeMail', function () {

    it('is queued when a new user registers', function () {
        Mail::fake();

        $this->post(route('register.store'), [
            'store_name'            => 'Email Test Store',
            'name'                  => 'Juan dela Cruz',
            'email'                 => 'juan@emailtest.com',
            'password'              => 'Password1!',
            'password_confirmation' => 'Password1!',
        ]);

        Mail::assertQueued(WelcomeMail::class, fn ($m) =>
            $m->hasTo('juan@emailtest.com')
        );
    });

});

// ── Subscription activated ────────────────────────────────────────────────────

describe('SubscriptionActivatedMail', function () {

    it('is queued after payment.paid webhook', function () {
        Mail::fake();

        [$tenant, $owner] = makeEmailTenant('pay-ok');
        $plan = makeActivePlan();

        $event = new \App\DTOs\WebhookEvent(
            type:             'payment.paid',
            gatewayPaymentId: 'pay_test_123',
            gatewaySessionId: 'cs_test_123',
            amount:           49900,
            currency:         'PHP',
            paymentMethod:    'card',
            metadata:         [
                'tenant_id' => (string) $tenant->id,
                'plan_id'   => (string) $plan->id,
                'interval'  => 'monthly',
            ],
        );

        app(SubscriptionService::class)->handleWebhookEvent($event);

        Mail::assertQueued(SubscriptionActivatedMail::class, fn ($m) =>
            $m->hasTo($owner->email)
        );
    });

});

// ── Subscription past due ─────────────────────────────────────────────────────

describe('SubscriptionPastDueMail', function () {

    it('is queued after payment.failed webhook', function () {
        Mail::fake();

        [$tenant, $owner] = makeEmailTenant('pay-fail');
        $plan = makeActivePlan();

        // Create an active subscription first.
        Subscription::allTenants()->create([
            'tenant_id'            => $tenant->id,
            'plan_id'              => $plan->id,
            'interval'             => 'monthly',
            'status'               => 'active',
            'gateway'              => 'xendit',
            'current_period_start' => now()->subDays(10),
            'current_period_end'   => now()->addDays(20),
        ]);

        $event = new \App\DTOs\WebhookEvent(
            type:             'payment.failed',
            gatewayPaymentId: 'pay_fail_123',
            gatewaySessionId: 'cs_fail_123',
            amount:           49900,
            currency:         'PHP',
            paymentMethod:    'card',
            metadata:         ['tenant_id' => (string) $tenant->id],
        );

        app(SubscriptionService::class)->handleWebhookEvent($event);

        Mail::assertQueued(SubscriptionPastDueMail::class, fn ($m) =>
            $m->hasTo($owner->email)
        );
    });

});

// ── Subscription canceled ─────────────────────────────────────────────────────

describe('SubscriptionCanceledMail', function () {

    it('is queued when a subscription is canceled immediately', function () {
        Mail::fake();

        [$tenant, $owner] = makeEmailTenant('cancel-now');
        $plan = makeActivePlan();

        $sub = Subscription::allTenants()->create([
            'tenant_id'            => $tenant->id,
            'plan_id'              => $plan->id,
            'interval'             => 'monthly',
            'status'               => 'active',
            'gateway'              => 'xendit',
            'current_period_start' => now()->subDays(5),
            'current_period_end'   => now()->addDays(25),
        ]);

        app(SubscriptionService::class)->cancel($sub, immediately: true);

        Mail::assertQueued(SubscriptionCanceledMail::class, fn ($m) =>
            $m->hasTo($owner->email) && $m->immediately === true
        );
    });

    it('is queued when a subscription is set to cancel at period end', function () {
        Mail::fake();

        [$tenant, $owner] = makeEmailTenant('cancel-end');
        $plan = makeActivePlan();

        $sub = Subscription::allTenants()->create([
            'tenant_id'            => $tenant->id,
            'plan_id'              => $plan->id,
            'interval'             => 'monthly',
            'status'               => 'active',
            'gateway'              => 'xendit',
            'current_period_start' => now()->subDays(5),
            'current_period_end'   => now()->addDays(25),
        ]);

        app(SubscriptionService::class)->cancel($sub, immediately: false);

        Mail::assertQueued(SubscriptionCanceledMail::class, fn ($m) =>
            $m->hasTo($owner->email) && $m->immediately === false
        );
    });

});

// ── Caddy ask-TLS endpoint ────────────────────────────────────────────────────

describe('CaddyTlsController', function () {

    it('returns 200 for a verified domain', function () {
        $tenant = Tenant::create(['name' => 'TLS Store', 'slug' => 'tls-ok', 'status' => 'active']);
        TenantDomain::create([
            'tenant_id'  => $tenant->id,
            'domain'     => 'pos.mystore.com',
            'type'       => 'custom',
            'is_primary' => false,
            'verified_at'=> now(),
        ]);

        $this->get(route('caddy.ask-tls', ['domain' => 'pos.mystore.com']))
            ->assertStatus(200);
    });

    it('returns 403 for an unknown domain', function () {
        $this->get(route('caddy.ask-tls', ['domain' => 'evil.example.com']))
            ->assertStatus(403);
    });

    it('returns 403 for an unverified domain', function () {
        $tenant = Tenant::create(['name' => 'TLS Store 2', 'slug' => 'tls-unver', 'status' => 'active']);
        TenantDomain::create([
            'tenant_id'   => $tenant->id,
            'domain'      => 'unverified.mystore.com',
            'type'        => 'custom',
            'is_primary'  => false,
            'verified_at' => null,
        ]);

        $this->get(route('caddy.ask-tls', ['domain' => 'unverified.mystore.com']))
            ->assertStatus(403);
    });

    it('returns 400 when domain parameter is missing', function () {
        $this->get(route('caddy.ask-tls'))
            ->assertStatus(400);
    });

});

// ── SendSubscriptionReminders command ─────────────────────────────────────────

describe('app:subscription-reminders command', function () {

    it('queues TrialEndingSoonMail for tenants expiring in 7 days', function () {
        Mail::fake();

        $tenant = Tenant::create([
            'name'          => 'Remind Store',
            'slug'          => 'remind-7',
            'status'        => 'active',
            'trial_ends_at' => now()->addDays(7),
        ]);

        app(TenantContext::class)->set($tenant);
        $owner = User::create([
            'name' => 'Remind Owner', 'email' => 'remind7@test.com',
            'password' => bcrypt('p'), 'email_verified_at' => now(), 'status' => 'active',
        ]);
        $owner->assignRole('Administrator');
        $tenant->update(['owner_user_id' => $owner->id]);
        app(TenantContext::class)->clear();

        $this->artisan('app:subscription-reminders')->assertSuccessful();

        Mail::assertQueued(TrialEndingSoonMail::class, fn ($m) =>
            $m->hasTo($owner->email) && $m->daysLeft === 7
        );
    });

});

// ── ExpireTrials command ───────────────────────────────────────────────────────

describe('app:expire-trials command', function () {

    it('downgrades expired trial tenants to Free plan', function () {
        Mail::fake();

        $freePlan = Plan::firstOrCreate(
            ['code' => 'free'],
            ['name' => 'Free', 'price_monthly' => 0, 'price_yearly' => 0,
             'max_products' => 50, 'max_users' => 2, 'is_active' => true, 'sort_order' => 1]
        );

        $tenant = Tenant::create([
            'name'          => 'Expired Store',
            'slug'          => 'expired-trial',
            'status'        => 'active',
            'trial_ends_at' => now()->subDay(),
        ]);

        app(TenantContext::class)->set($tenant);
        $owner = User::create([
            'name' => 'Expired Owner', 'email' => 'expired@test.com',
            'password' => bcrypt('p'), 'email_verified_at' => now(), 'status' => 'active',
        ]);
        $owner->assignRole('Administrator');
        $tenant->update(['owner_user_id' => $owner->id]);
        app(TenantContext::class)->clear();

        $this->artisan('app:expire-trials')->assertSuccessful();

        expect($tenant->fresh()->plan_id)->toBe($freePlan->id);

        Mail::assertQueued(TrialExpiredMail::class, fn ($m) =>
            $m->hasTo($owner->email)
        );
    });

    it('does not downgrade tenants whose trial has not expired', function () {
        Mail::fake();

        $tenant = Tenant::create([
            'name'          => 'Active Trial',
            'slug'          => 'active-trial',
            'status'        => 'active',
            'trial_ends_at' => now()->addDays(5),
        ]);

        $this->artisan('app:expire-trials')->assertSuccessful();

        expect($tenant->fresh()->plan_id)->toBeNull();
        Mail::assertNotQueued(TrialExpiredMail::class);
    });

});
