<?php

use App\Models\Plan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use App\Services\UsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeUsageTenant(string $slug, ?Plan $plan = null): array
{
    $tenant = Tenant::create([
        'name'    => "Usage Store {$slug}",
        'slug'    => $slug,
        'status'  => 'active',
        'plan_id' => $plan?->id,
    ]);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-usage-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    return ['tenant' => $tenant->fresh(['plan']), 'admin' => $admin];
}

function makeUsagePlan(string $code, ?int $maxProducts = null, ?int $maxUsers = null): Plan
{
    return Plan::create([
        'code'           => $code,
        'name'           => ucfirst($code) . ' Plan',
        'price_monthly'  => 0,
        'price_yearly'   => 0,
        'max_products'   => $maxProducts,
        'max_users'      => $maxUsers,
        'is_active'      => true,
        'sort_order'     => 1,
    ]);
}

// ── UsageService unit tests ───────────────────────────────────────────────────

it('counts products correctly', function () {
    $plan = makeUsagePlan('starter', 10, 5);
    ['tenant' => $tenant] = makeUsageTenant('usage-products', $plan);

    for ($i = 1; $i <= 3; $i++) {
        Product::create(['tenant_id' => $tenant->id, 'name' => "P{$i}", 'sku' => "USG-{$i}", 'price' => 1000, 'cost_price' => 500, 'stock_quantity' => 0]);
    }

    $usage = app(UsageService::class)->usageFor($tenant->fresh(['plan']));

    expect($usage['products']['used'])->toBe(3)
        ->and($usage['products']['limit'])->toBe(10);
});

it('counts users correctly', function () {
    $plan = makeUsagePlan('starter-users', 5, 3);
    ['tenant' => $tenant, 'admin' => $admin] = makeUsageTenant('usage-users', $plan);

    // admin user already created = 1
    expect(app(UsageService::class)->usageFor($tenant->fresh(['plan']))['users']['used'])->toBe(1);
});

it('returns null limits for plan without caps', function () {
    $plan = makeUsagePlan('unlimited-plan', null, null);
    ['tenant' => $tenant] = makeUsageTenant('usage-unlimited', $plan);

    $usage = app(UsageService::class)->usageFor($tenant->fresh(['plan']));

    expect($usage['products']['limit'])->toBeNull()
        ->and($usage['users']['limit'])->toBeNull();
});

it('returns null plan when tenant has no plan', function () {
    ['tenant' => $tenant] = makeUsageTenant('usage-no-plan');

    $usage = app(UsageService::class)->usageFor($tenant);

    expect($usage['plan'])->toBeNull();
});

it('counts transactions and revenue this month', function () {
    ['tenant' => $tenant, 'admin' => $admin] = makeUsageTenant('usage-sales');

    // Sale this month
    $sale = Sale::create([
        'tenant_id'       => $tenant->id,
        'receipt_number'  => 'OR-USAGE-001',
        'cashier_id'      => $admin->id,
        'status'          => 'completed',
        'subtotal'        => 50000,
        'total_amount'    => 50000,
        'amount_tendered' => 50000,
        'change_amount'   => 0,
        'discount_amount' => 0,
        'vatable_sales'   => 50000,
        'vat_exempt_sales'=> 0,
        'zero_rated_sales'=> 0,
        'vat_amount'      => 0,
    ]);

    $usage = app(UsageService::class)->usageFor($tenant);

    expect($usage['transactions_this_month'])->toBe(1)
        ->and($usage['revenue_this_month'])->toBe(50000);
});

it('does not count last month sales in current month', function () {
    ['tenant' => $tenant, 'admin' => $admin] = makeUsageTenant('usage-old-sales');

    $sale = Sale::create([
        'tenant_id'       => $tenant->id,
        'receipt_number'  => 'OR-USAGE-002',
        'cashier_id'      => $admin->id,
        'status'          => 'completed',
        'subtotal'        => 30000,
        'total_amount'    => 30000,
        'amount_tendered' => 30000,
        'change_amount'   => 0,
        'discount_amount' => 0,
        'vatable_sales'   => 30000,
        'vat_exempt_sales'=> 0,
        'zero_rated_sales'=> 0,
        'vat_amount'      => 0,
    ]);

    // Backdate to last month
    DB::table('sales')->where('id', $sale->id)->update([
        'created_at' => now()->subMonth()->toDateTimeString(),
    ]);

    $usage = app(UsageService::class)->usageFor($tenant);

    expect($usage['transactions_this_month'])->toBe(0)
        ->and($usage['revenue_this_month'])->toBe(0);
});

// ── Warnings ─────────────────────────────────────────────────────────────────

it('returns warning when at 80% of product limit', function () {
    $plan = makeUsagePlan('warn-plan', 5, 10);
    ['tenant' => $tenant] = makeUsageTenant('usage-warn', $plan);

    // Create 4 products (80%)
    for ($i = 1; $i <= 4; $i++) {
        Product::create(['tenant_id' => $tenant->id, 'name' => "W{$i}", 'sku' => "WARN-{$i}", 'price' => 1000, 'cost_price' => 500, 'stock_quantity' => 0]);
    }

    $warnings = app(UsageService::class)->warnings($tenant->fresh(['plan']));

    expect($warnings)->not->toBeEmpty()
        ->and($warnings[0])->toContain('products');
});

it('returns no warnings when well under limit', function () {
    $plan = makeUsagePlan('safe-plan', 20, 20);
    ['tenant' => $tenant] = makeUsageTenant('usage-safe', $plan);

    for ($i = 1; $i <= 2; $i++) {
        Product::create(['tenant_id' => $tenant->id, 'name' => "S{$i}", 'sku' => "SAFE-{$i}", 'price' => 1000, 'cost_price' => 500, 'stock_quantity' => 0]);
    }

    $warnings = app(UsageService::class)->warnings($tenant->fresh(['plan']));

    expect($warnings)->toBeEmpty();
});

it('returns no warnings for unlimited plan', function () {
    ['tenant' => $tenant] = makeUsageTenant('usage-no-limit-warn');

    $warnings = app(UsageService::class)->warnings($tenant);

    expect($warnings)->toBeEmpty();
});

// ── HTTP tests ────────────────────────────────────────────────────────────────

it('usage page is accessible to administrators', function () {
    $this->withoutVite();
    ['tenant' => $tenant, 'admin' => $admin] = makeUsageTenant('usage-http');

    $this->actingAs($admin)
        ->get('/admin/usage')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Usage'));
});

it('usage page is forbidden to cashiers', function () {
    $this->withoutVite();
    ['tenant' => $tenant] = makeUsageTenant('usage-cashier');

    $cashier = User::create([
        'name'              => 'Cashier Usage',
        'email'             => 'cashier-usage@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)
        ->get('/admin/usage')
        ->assertForbidden();
});

it('usage page returns products and users metrics', function () {
    $this->withoutVite();
    $plan = makeUsagePlan('metrics-plan', 50, 20);
    ['tenant' => $tenant, 'admin' => $admin] = makeUsageTenant('usage-metrics', $plan);

    for ($i = 1; $i <= 5; $i++) {
        Product::create(['tenant_id' => $tenant->id, 'name' => "M{$i}", 'sku' => "MET-{$i}", 'price' => 1000, 'cost_price' => 500, 'stock_quantity' => 0]);
    }

    $this->actingAs($admin)
        ->get('/admin/usage')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Usage')
            ->where('products.used', 5)
            ->where('products.limit', 50)
            ->where('users.limit', 20)
        );
});
