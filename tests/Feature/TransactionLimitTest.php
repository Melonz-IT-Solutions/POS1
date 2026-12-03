<?php

use App\Models\Plan;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EntitlementService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeTxTenant(string $slug, ?Plan $plan = null): array
{
    $tenant = Tenant::create([
        'name'    => "Tx Store {$slug}",
        'slug'    => $slug,
        'status'  => 'active',
        'plan_id' => $plan?->id,
    ]);
    app(TenantContext::class)->set($tenant);

    $cashier = User::create([
        'name'              => "Cashier {$slug}",
        'email'             => "cashier-tx-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');
    $tenant->update(['owner_user_id' => $cashier->id]);

    return ['tenant' => $tenant->fresh(['plan']), 'cashier' => $cashier];
}

function makeTxPlan(string $code, ?int $maxTx): Plan
{
    return Plan::create([
        'code'                     => $code,
        'name'                     => ucfirst($code),
        'price_monthly'            => 0,
        'price_yearly'             => 0,
        'max_monthly_transactions' => $maxTx,
        'is_active'                => true,
        'sort_order'               => 1,
    ]);
}

function makeCompletedSale(Tenant $tenant, User $cashier): Sale
{
    $sale = Sale::create([
        'tenant_id'       => $tenant->id,
        'receipt_number'  => 'OR-' . uniqid(),
        'cashier_id'      => $cashier->id,
        'status'          => 'completed',
        'subtotal'        => 10000,
        'total_amount'    => 10000,
        'amount_tendered' => 10000,
        'change_amount'   => 0,
        'discount_amount' => 0,
        'vatable_sales'   => 10000,
        'vat_exempt_sales'=> 0,
        'zero_rated_sales'=> 0,
        'vat_amount'      => 0,
    ]);
    return $sale;
}

// ── EntitlementService unit tests ─────────────────────────────────────────────

it('withinLimit returns true when no plan is assigned', function () {
    ['tenant' => $tenant] = makeTxTenant('tx-no-plan');

    expect(app(EntitlementService::class)->withinLimit($tenant, 'transactions'))->toBeTrue();
});

it('withinLimit returns true when plan has no transaction cap', function () {
    $plan = makeTxPlan('tx-unlimited', null);
    ['tenant' => $tenant, 'cashier' => $cashier] = makeTxTenant('tx-unlimited', $plan);

    makeCompletedSale($tenant, $cashier);

    expect(app(EntitlementService::class)->withinLimit($tenant->fresh(['plan']), 'transactions'))->toBeTrue();
});

it('withinLimit returns true when under the cap', function () {
    $plan = makeTxPlan('tx-under', 5);
    ['tenant' => $tenant, 'cashier' => $cashier] = makeTxTenant('tx-under', $plan);

    makeCompletedSale($tenant, $cashier);
    makeCompletedSale($tenant, $cashier);

    expect(app(EntitlementService::class)->withinLimit($tenant->fresh(['plan']), 'transactions'))->toBeTrue();
});

it('withinLimit returns false when at the cap', function () {
    $plan = makeTxPlan('tx-at-cap', 2);
    ['tenant' => $tenant, 'cashier' => $cashier] = makeTxTenant('tx-at-cap', $plan);

    makeCompletedSale($tenant, $cashier);
    makeCompletedSale($tenant, $cashier);

    expect(app(EntitlementService::class)->withinLimit($tenant->fresh(['plan']), 'transactions'))->toBeFalse();
});

it('limitFor returns the plan cap', function () {
    $plan = makeTxPlan('tx-limit-for', 100);
    ['tenant' => $tenant] = makeTxTenant('tx-limit-for', $plan);

    expect(app(EntitlementService::class)->limitFor($tenant->fresh(['plan']), 'transactions'))->toBe(100);
});

it('does not count last-month sales against this-month limit', function () {
    $plan = makeTxPlan('tx-last-month', 1);
    ['tenant' => $tenant, 'cashier' => $cashier] = makeTxTenant('tx-last-month', $plan);

    $sale = makeCompletedSale($tenant, $cashier);
    DB::table('sales')->where('id', $sale->id)->update([
        'created_at' => now()->subMonth()->toDateTimeString(),
    ]);

    // Last month's sale should not count — still within limit.
    expect(app(EntitlementService::class)->withinLimit($tenant->fresh(['plan']), 'transactions'))->toBeTrue();
});

// ── Middleware / HTTP tests ───────────────────────────────────────────────────

it('POST /pos/sales returns 402 when monthly transaction limit is reached', function () {
    $this->withoutVite();

    $plan = makeTxPlan('tx-block', 1);
    ['tenant' => $tenant, 'cashier' => $cashier] = makeTxTenant('tx-block', $plan);

    // Fill the limit.
    makeCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.store'), [
            'items'    => [],
            'payments' => [],
        ])
        ->assertStatus(402);
});

it('POST /pos/sales succeeds when no transaction limit is set', function () {
    $this->withoutVite();

    $plan = makeTxPlan('tx-allow', null);
    ['tenant' => $tenant, 'cashier' => $cashier] = makeTxTenant('tx-allow', $plan);

    // Even with existing sales the route should not be blocked by the limit
    // middleware (validation may still fail — just check it's not 402).
    makeCompletedSale($tenant, $cashier);

    $response = $this->actingAs($cashier)
        ->postJson(route('pos.sales.store'), [
            'items'    => [],
            'payments' => [],
        ]);

    expect($response->status())->not->toBe(402);
});
