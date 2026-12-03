<?php

use App\Models\Feature;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeEntitlementTenant(string $slug, ?Plan $plan = null): Tenant
{
    $tenant = Tenant::create([
        'name'    => "Tenant {$slug}",
        'slug'    => $slug,
        'status'  => 'active',
        'plan_id' => $plan?->id,
    ]);
    return $tenant;
}

function makeEntitlementAdmin(Tenant $tenant): User
{
    $user = User::allTenants()->create([
        'name'              => 'Admin',
        'email'             => "admin-{$tenant->slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $user->assignRole('Administrator');
    app(TenantContext::class)->set($tenant);
    return $user;
}

function makeEntitlementPlan(string $code, array $featureKeys = [], int $maxProducts = 500, int $maxUsers = 10): Plan
{
    $plan = Plan::firstOrCreate(['code' => $code], [
        'name'          => strtoupper($code),
        'price_monthly' => 99900,
        'price_yearly'  => 999900,
        'max_products'  => $maxProducts,
        'max_users'     => $maxUsers,
        'is_active'     => true,
        'sort_order'    => 99,
    ]);

    $featureIds = collect($featureKeys)->map(
        fn ($k) => Feature::firstOrCreate(['key' => $k], ['name' => $k])->id
    );
    $plan->features()->sync($featureIds);

    return $plan;
}

// ── RequireFeature middleware ─────────────────────────────────────────────────

it('allows access when tenant has the required feature', function () {
    $plan   = makeEntitlementPlan('pro-ent', ['inventory']);
    $tenant = makeEntitlementTenant('allows-feature', $plan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    $this->withoutVite();
    $this->actingAs($admin)
        ->get(route('admin.inventory.index'))
        ->assertOk();
});

it('redirects to dashboard when tenant plan lacks a required feature', function () {
    // A free plan with no features assigned blocks access to gated routes.
    $freePlan = Plan::firstOrCreate(['code' => 'free-no-feat'], [
        'name' => 'Free', 'price_monthly' => 0, 'price_yearly' => 0,
        'is_active' => true, 'sort_order' => 0,
    ]);
    // Ensure no features are synced
    $freePlan->features()->sync([]);

    $tenant = makeEntitlementTenant('no-feature', $freePlan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    $this->actingAs($admin)
        ->get(route('admin.inventory.index'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');
});

it('returns 402 on JSON request when feature is missing', function () {
    $freePlan = Plan::firstOrCreate(['code' => 'free-no-feat-json'], [
        'name' => 'Free', 'price_monthly' => 0, 'price_yearly' => 0,
        'is_active' => true, 'sort_order' => 0,
    ]);
    $freePlan->features()->sync([]);

    $tenant = makeEntitlementTenant('no-feature-json', $freePlan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    $this->actingAs($admin)
        ->withHeaders(['Accept' => 'application/json'])
        ->get(route('admin.inventory.index'))
        ->assertStatus(402);
});

// ── CheckWithinLimit middleware — products ────────────────────────────────────

it('passes through the middleware when under the product limit', function () {
    $plan   = makeEntitlementPlan('pro-limit-ok', [], maxProducts: 5);
    $tenant = makeEntitlementTenant('under-product-limit', $plan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    // 0 products exist → under limit — middleware passes, controller may reject validation
    $response = $this->actingAs($admin)
        ->post(route('admin.products.store'), ['name' => 'Test Product']);

    // Should NOT be a limit-error redirect (422 from validation, or redirect back for form errors, is fine)
    expect((string) ($response->getSession()->get('error') ?? ''))->not->toContain('plan limit');
});

it('blocks creating a product when at the plan limit', function () {
    $plan   = makeEntitlementPlan('pro-limit-full', [], maxProducts: 2);
    $tenant = makeEntitlementTenant('at-product-limit', $plan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    // Create 2 products to reach the limit
    for ($i = 1; $i <= 2; $i++) {
        Product::create([
            'tenant_id'      => $tenant->id,
            'name'           => "Product {$i}",
            'sku'            => "SKU-{$i}",
            'price'          => 10000,
            'cost_price'     => 5000,
            'stock_quantity' => 0,
        ]);
    }

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name'  => 'Over Limit Product',
            'sku'   => 'OVER-1',
            'price' => 10000,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');
});

// ── CheckWithinLimit middleware — users ───────────────────────────────────────

it('passes through the middleware when under the user limit', function () {
    $plan   = makeEntitlementPlan('pro-users-ok', [], maxUsers: 5);
    $tenant = makeEntitlementTenant('under-user-limit', $plan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    // 1 user (admin) → under limit of 5 — middleware passes
    $response = $this->actingAs($admin)
        ->post(route('admin.users.store'), ['name' => 'New User']);

    expect((string) ($response->getSession()->get('error') ?? ''))->not->toContain('plan limit');
});

it('blocks creating a user when at the plan limit', function () {
    $plan   = makeEntitlementPlan('pro-users-full', [], maxUsers: 1);
    $tenant = makeEntitlementTenant('at-user-limit', $plan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    // 1 user (admin) = at limit
    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name'                  => 'Over Limit User',
            'email'                 => 'over@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role'                  => 'Cashier',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');
});

// ── Unlimited plan bypasses limit ─────────────────────────────────────────────

it('never blocks creation when plan has null (unlimited) limits', function () {
    $plan = makeEntitlementPlan('unlimited', [], maxProducts: 999999, maxUsers: 999999);
    $plan->update(['max_products' => null, 'max_users' => null]);

    $tenant = makeEntitlementTenant('unlimited-tenant', $plan);
    $admin  = makeEntitlementAdmin($tenant);
    app(TenantContext::class)->set($tenant->fresh());

    // Fill with products — middleware should still pass
    for ($i = 1; $i <= 5; $i++) {
        Product::create([
            'tenant_id'      => $tenant->id,
            'name'           => "Product {$i}",
            'sku'            => "UNL-{$i}",
            'price'          => 10000,
            'cost_price'     => 5000,
            'stock_quantity' => 0,
        ]);
    }

    $response = $this->actingAs($admin)
        ->post(route('admin.products.store'), ['name' => 'Unlimited Product']);

    // Middleware allows; validation may reject, but NOT with a limit error
    expect((string) ($response->getSession()->get('error') ?? ''))->not->toContain('plan limit');
});
