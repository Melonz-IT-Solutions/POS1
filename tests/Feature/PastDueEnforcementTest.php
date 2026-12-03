<?php

use App\Mail\SubscriptionPastDueMail;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makePastDueTenant(string $slug, Plan $freePlan, Plan $proPlan, int $daysAgo): array
{
    $tenant = Tenant::create([
        'name'    => "Past Due Store {$slug}",
        'slug'    => $slug,
        'status'  => 'active',
        'plan_id' => $proPlan->id,
    ]);
    app(TenantContext::class)->set($tenant);

    $owner = User::create([
        'name'              => "Owner {$slug}",
        'email'             => "owner-pd-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $owner->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $owner->id]);

    $sub = Subscription::create([
        'tenant_id' => $tenant->id,
        'plan_id'   => $proPlan->id,
        'interval'  => 'monthly',
        'status'    => 'past_due',
        'gateway'   => 'xendit',
    ]);

    // Backdate updated_at to simulate days past.
    DB::table('subscriptions')->where('id', $sub->id)->update([
        'updated_at' => now()->subDays($daysAgo)->toDateTimeString(),
    ]);

    return ['tenant' => $tenant->fresh(['plan']), 'owner' => $owner, 'subscription' => $sub];
}

function makeFreePlan(): Plan
{
    return Plan::firstOrCreate(
        ['code' => 'free'],
        ['name' => 'Free', 'price_monthly' => 0, 'price_yearly' => 0, 'is_active' => true, 'sort_order' => 1]
    );
}

function makePastDueProPlan(): Plan
{
    return Plan::firstOrCreate(
        ['code' => 'pro-pd'],
        ['name' => 'Pro PD', 'price_monthly' => 99900, 'price_yearly' => 999900, 'is_active' => true, 'sort_order' => 2]
    );
}

// ── Command tests ─────────────────────────────────────────────────────────────

it('downgrades a past_due subscription beyond the grace period', function () {
    Mail::fake();

    $free = makeFreePlan();
    $pro  = makePastDueProPlan();

    ['tenant' => $tenant, 'subscription' => $sub] = makePastDueTenant('pd-beyond', $free, $pro, 8);

    $this->artisan('app:enforce-past-due', ['--grace-days' => 7])
        ->assertSuccessful();

    expect($tenant->fresh()->plan_id)->toBe($free->id)
        ->and(Subscription::find($sub->id)->status)->toBe('expired');
});

it('sends a SubscriptionPastDueMail when downgrading', function () {
    Mail::fake();

    $free = makeFreePlan();
    $pro  = makePastDueProPlan();

    ['owner' => $owner] = makePastDueTenant('pd-mail', $free, $pro, 8);

    $this->artisan('app:enforce-past-due', ['--grace-days' => 7])
        ->assertSuccessful();

    Mail::assertQueued(SubscriptionPastDueMail::class, fn ($m) =>
        $m->hasTo($owner->email)
    );
});

it('does not downgrade a past_due subscription within the grace period', function () {
    Mail::fake();

    $free = makeFreePlan();
    $pro  = makePastDueProPlan();

    ['tenant' => $tenant, 'subscription' => $sub] = makePastDueTenant('pd-within', $free, $pro, 3);

    $this->artisan('app:enforce-past-due', ['--grace-days' => 7])
        ->assertSuccessful();

    // Plan should still be the pro plan.
    expect($tenant->fresh()->plan_id)->toBe($pro->id)
        ->and(Subscription::find($sub->id)->status)->toBe('past_due');

    Mail::assertNotQueued(SubscriptionPastDueMail::class);
});

it('does not downgrade active subscriptions', function () {
    Mail::fake();

    $free = makeFreePlan();
    $pro  = makePastDueProPlan();

    $tenant = Tenant::create(['name' => 'Active Store', 'slug' => 'pd-active', 'status' => 'active', 'plan_id' => $pro->id]);
    app(TenantContext::class)->set($tenant);

    $sub = Subscription::create([
        'tenant_id' => $tenant->id,
        'plan_id'   => $pro->id,
        'interval'  => 'monthly',
        'status'    => 'active',
        'gateway'   => 'xendit',
    ]);

    $this->artisan('app:enforce-past-due', ['--grace-days' => 7])
        ->assertSuccessful();

    expect(Subscription::find($sub->id)->status)->toBe('active');

    Mail::assertNotQueued(SubscriptionPastDueMail::class);
});

it('handles multiple past_due tenants in one run', function () {
    Mail::fake();

    $free = makeFreePlan();
    $pro  = makePastDueProPlan();

    makePastDueTenant('pd-multi-1', $free, $pro, 10);
    makePastDueTenant('pd-multi-2', $free, $pro, 15);

    $this->artisan('app:enforce-past-due', ['--grace-days' => 7])
        ->assertSuccessful();

    Mail::assertQueued(SubscriptionPastDueMail::class, 2);
});

it('outputs success when no past_due subscriptions exceed grace period', function () {
    makeFreePlan();

    $this->artisan('app:enforce-past-due')
        ->assertSuccessful()
        ->expectsOutputToContain('0 tenant(s) downgraded');
});
