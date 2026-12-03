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

function makeAccountTenant(string $slug, ?Plan $plan = null): array
{
    $tenant = Tenant::create([
        'name'    => 'Account Test Store',
        'slug'    => $slug,
        'status'  => 'active',
        'plan_id' => $plan?->id,
    ]);
    app(TenantContext::class)->set($tenant);

    $user = User::allTenants()->create([
        'name'              => 'Owner',
        'email'             => "owner-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $user->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $user->id]);

    return ['tenant' => $tenant, 'user' => $user];
}

// ── show() ────────────────────────────────────────────────────────────────────

it('renders account page with tenant info and usage', function () {
    ['user' => $user] = makeAccountTenant('show-account');

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/Account')
            ->has('tenant')
            ->has('usage')
            ->where('tenant.name', 'Account Test Store')
            ->where('usage.products', 0)
            ->where('usage.users', 1)
        );
});

it('counts products correctly in usage', function () {
    ['tenant' => $tenant, 'user' => $user] = makeAccountTenant('usage-products');

    // Create 3 products for this tenant
    for ($i = 1; $i <= 3; $i++) {
        Product::create([
            'tenant_id'      => $tenant->id,
            'name'           => "Product {$i}",
            'sku'            => "SKU-{$i}",
            'price'          => 10000,
            'cost_price'     => 5000,
            'stock_quantity' => 0,
        ]);
    }

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('usage.products', 3)
        );
});

it('shows plan limits in usage when tenant has a plan', function () {
    $plan = Plan::create([
        'code'          => 'acct-pro',
        'name'          => 'Pro',
        'price_monthly' => 99900,
        'price_yearly'  => 999900,
        'max_products'  => 100,
        'max_users'     => 5,
        'is_active'     => true,
        'sort_order'    => 1,
    ]);

    ['user' => $user] = makeAccountTenant('plan-limits', $plan);
    app(TenantContext::class)->set(app(TenantContext::class)->current()->fresh());

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('usage.product_limit', 100)
            ->where('usage.user_limit', 5)
            ->where('tenant.plan.name', 'Pro')
        );
});

it('shows null limits when tenant has no plan (graceful degradation)', function () {
    ['user' => $user] = makeAccountTenant('no-plan-limits');

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('usage.product_limit', null)
            ->where('usage.user_limit', null)
            ->where('tenant.plan', null)
        );
});

it('shows trial status when on trial', function () {
    ['tenant' => $tenant, 'user' => $user] = makeAccountTenant('on-trial');
    $tenant->update(['trial_ends_at' => now()->addDays(7)->endOfDay()]);
    app(TenantContext::class)->set($tenant->fresh());

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('account.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('tenant.on_trial', true)
            ->has('tenant.trial_days_left')
        );
});

// ── update() ─────────────────────────────────────────────────────────────────

it('updates the store name', function () {
    ['tenant' => $tenant, 'user' => $user] = makeAccountTenant('rename-store');

    $this->actingAs($user)
        ->patch(route('account.update'), ['name' => 'My New Store Name'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($tenant->fresh()->name)->toBe('My New Store Name');
});

it('validates that name is required', function () {
    ['user' => $user] = makeAccountTenant('validate-name');

    $this->actingAs($user)
        ->patch(route('account.update'), ['name' => ''])
        ->assertSessionHasErrors('name');
});

it('validates that name is at least 2 characters', function () {
    ['user' => $user] = makeAccountTenant('validate-min');

    $this->actingAs($user)
        ->patch(route('account.update'), ['name' => 'X'])
        ->assertSessionHasErrors('name');
});

it('does not update the slug when name changes', function () {
    ['tenant' => $tenant, 'user' => $user] = makeAccountTenant('slug-stays');
    $originalSlug = $tenant->slug;

    $this->actingAs($user)
        ->patch(route('account.update'), ['name' => 'Completely Different Name'])
        ->assertRedirect();

    expect($tenant->fresh()->slug)->toBe($originalSlug);
});

// ── Auth ──────────────────────────────────────────────────────────────────────

it('redirects unauthenticated users to login', function () {
    $this->get(route('account.show'))->assertRedirect('/login');
});
