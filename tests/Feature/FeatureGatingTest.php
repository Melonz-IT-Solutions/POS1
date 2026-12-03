<?php

use App\Models\Category;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\EntitlementService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeGatingTenant(string $slug, string $planCode): Tenant
{
    $plan = Plan::where('code', $planCode)->first()
        ?? Plan::create([
            'code'          => $planCode,
            'name'          => ucfirst($planCode),
            'price_monthly' => 0,
            'price_yearly'  => 0,
            'max_products'  => match ($planCode) { 'free' => 50, 'pro' => 500, default => null },
            'max_users'     => match ($planCode) { 'free' => 2,  'pro' => 10,  default => null },
            'is_active'     => true,
            'sort_order'    => 1,
        ]);

    $tenant = Tenant::create([
        'name'    => "Store {$slug}",
        'slug'    => $slug,
        'status'  => 'active',
        'plan_id' => $plan->id,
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

function makeAdminUserFor(Tenant $tenant): User
{
    app(TenantContext::class)->set($tenant);

    $user = User::create([
        'name'              => "Admin {$tenant->slug}",
        'email'             => "admin-{$tenant->slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
    ]);
    $user->assignRole('Administrator');

    return $user;
}

// ── EntitlementService unit tests ─────────────────────────────────────────────

describe('EntitlementService — feature flags', function () {

    it('returns false for a feature not in the plan', function () {
        $tenant = makeGatingTenant('ent-free', 'free');

        // Free plan has no features.
        $service = app(EntitlementService::class);
        expect($service->can($tenant, 'inventory'))->toBeFalse();
    });

    it('returns true for a feature included in the plan', function () {
        $plan = Plan::create([
            'code' => 'test_pro', 'name' => 'Test Pro',
            'price_monthly' => 0, 'price_yearly' => 0,
            'max_products' => 500, 'max_users' => 10,
            'is_active' => true, 'sort_order' => 99,
        ]);
        $feature = Feature::create(['key' => 'inventory', 'name' => 'Inventory']);
        $plan->features()->attach($feature->id);

        $tenant = Tenant::create(['name' => 'Pro Tenant', 'slug' => 'pro-ent', 'status' => 'active', 'plan_id' => $plan->id]);

        $service = app(EntitlementService::class);
        expect($service->can($tenant, 'inventory'))->toBeTrue();
        expect($service->can($tenant, 'gift_cards'))->toBeFalse();
    });

    it('returns true for any feature when no plan is set', function () {
        $tenant = Tenant::create(['name' => 'No Plan', 'slug' => 'no-plan', 'status' => 'active']);

        $service = app(EntitlementService::class);
        expect($service->can($tenant, 'inventory'))->toBeTrue();
        expect($service->can($tenant, 'whatever'))->toBeTrue();
    });

});

describe('EntitlementService — product limit', function () {

    it('allows creation when under the product limit', function () {
        $tenant  = makeGatingTenant('limit-under', 'free'); // max_products = 50
        $service = app(EntitlementService::class);

        expect($service->withinLimit($tenant, 'products'))->toBeTrue();
    });

    it('denies creation when at the product limit', function () {
        $tenant = makeGatingTenant('limit-at', 'free'); // max_products = 50
        app(TenantContext::class)->set($tenant);

        // Create exactly 50 products.
        for ($i = 1; $i <= 50; $i++) {
            Product::create([
                'name'          => "Product {$i}",
                'sku'           => "SKU-LIMIT-{$i}",
                'selling_price' => 1000,
                'cost_price'    => 500,
                'vat_type'      => 'vatable',
            ]);
        }

        $service = app(EntitlementService::class);
        expect($service->withinLimit($tenant, 'products'))->toBeFalse();
    });

    it('returns null limit for unlimited plan', function () {
        $plan = Plan::create([
            'code' => 'unlimited_test', 'name' => 'Unlimited',
            'price_monthly' => 0, 'price_yearly' => 0,
            'max_products' => null, 'max_users' => null,
            'is_active' => true, 'sort_order' => 99,
        ]);
        $tenant  = Tenant::create(['name' => 'Unlimited Tenant', 'slug' => 'unlim', 'status' => 'active', 'plan_id' => $plan->id]);
        $service = app(EntitlementService::class);

        expect($service->limitFor($tenant, 'products'))->toBeNull();
        expect($service->withinLimit($tenant, 'products'))->toBeTrue();
    });

});

describe('EntitlementService — user limit', function () {

    it('denies user creation when at the user limit', function () {
        $tenant = makeGatingTenant('user-limit', 'free'); // max_users = 2
        app(TenantContext::class)->set($tenant);

        // Create 2 users.
        for ($i = 1; $i <= 2; $i++) {
            $u = User::create([
                'name'              => "User {$i}",
                'email'             => "user{$i}@user-limit.test",
                'password'          => bcrypt('password'),
                'email_verified_at' => now(),
                'status'            => 'active',
            ]);
        }

        $service = app(EntitlementService::class);
        expect($service->withinLimit($tenant, 'users'))->toBeFalse();
    });

});

describe('RequireFeature middleware — HTTP', function () {

    it('blocks access to a gated route when tenant lacks the feature', function () {
        // Set up a plan with no features.
        $plan = Plan::create([
            'code' => 'bare', 'name' => 'Bare',
            'price_monthly' => 0, 'price_yearly' => 0,
            'max_products' => 50, 'max_users' => 2,
            'is_active' => true, 'sort_order' => 99,
        ]);
        $tenant = Tenant::create(['name' => 'Bare Tenant', 'slug' => 'bare', 'status' => 'active', 'plan_id' => $plan->id]);
        TenantDomain::create([
            'tenant_id' => $tenant->id, 'domain' => 'bare.pos1.ph',
            'type' => 'subdomain', 'is_primary' => true, 'verified_at' => now(),
        ]);
        $user = makeAdminUserFor($tenant);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->get(route('admin.inventory.index'))
            ->assertStatus(302) // redirect to dashboard with error
            ->assertRedirect(route('dashboard'));
    });

    it('allows access to a gated route when tenant has the feature', function () {
        $plan = Plan::create([
            'code' => 'with_inv', 'name' => 'With Inventory',
            'price_monthly' => 0, 'price_yearly' => 0,
            'max_products' => null, 'max_users' => null,
            'is_active' => true, 'sort_order' => 99,
        ]);
        $feature = Feature::firstOrCreate(['key' => 'inventory'], ['name' => 'Inventory']);
        $plan->features()->attach($feature->id);

        $tenant = Tenant::create(['name' => 'Inv Tenant', 'slug' => 'inv-ok', 'status' => 'active', 'plan_id' => $plan->id]);
        TenantDomain::create([
            'tenant_id' => $tenant->id, 'domain' => 'inv-ok.pos1.ph',
            'type' => 'subdomain', 'is_primary' => true, 'verified_at' => now(),
        ]);
        $user = makeAdminUserFor($tenant);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->get(route('admin.inventory.index'))
            ->assertStatus(200);
    });

});

describe('ProductController — product limit enforcement', function () {

    it('prevents creating a product beyond the limit', function () {
        $tenant = makeGatingTenant('prod-block', 'free'); // max_products = 50
        app(TenantContext::class)->set($tenant);

        $category = Category::create(['name' => 'Test Category', 'is_active' => true]);

        // Fill to the limit.
        for ($i = 1; $i <= 50; $i++) {
            Product::create([
                'name'          => "Product {$i}",
                'sku'           => "SKU-BLK-{$i}",
                'selling_price' => 1000,
                'cost_price'    => 500,
                'vat_type'      => 'vatable',
            ]);
        }

        $user = makeAdminUserFor($tenant);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->post(route('admin.products.store'), [
                'name'            => 'Over Limit',
                'sku'             => 'SKU-OVER',
                'category_id'     => $category->id,
                'unit_of_measure' => 'pcs',
                'selling_price'   => 100,
                'cost_price'      => 50,
                'vat_type'        => 'vatable',
                'stock_quantity'  => 0,
                'minimum_stock'   => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    });

});

describe('featureFlags() shared prop', function () {

    it('returns empty array for a plan with no features', function () {
        $tenant = makeGatingTenant('ff-free', 'free');

        $flags = app(EntitlementService::class)->featureFlags($tenant);
        expect($flags)->toBeArray()->toBeEmpty();
    });

    it('returns all feature keys for a plan with features', function () {
        $plan = Plan::create([
            'code' => 'feat_plan', 'name' => 'Feature Plan',
            'price_monthly' => 0, 'price_yearly' => 0,
            'max_products' => null, 'max_users' => null,
            'is_active' => true, 'sort_order' => 99,
        ]);
        $f1 = Feature::create(['key' => 'inventory_x', 'name' => 'Inventory X']);
        $f2 = Feature::create(['key' => 'expenses_x',  'name' => 'Expenses X']);
        $plan->features()->attach([$f1->id, $f2->id]);

        $tenant = Tenant::create(['name' => 'Feat Tenant', 'slug' => 'feat', 'status' => 'active', 'plan_id' => $plan->id]);

        $flags = app(EntitlementService::class)->featureFlags($tenant);
        expect($flags)->toContain('inventory_x')->toContain('expenses_x');
    });

});
