<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Expense;
use App\Models\GiftCard;
use App\Models\Layaway;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ──────────────────────────────────────────────────────────────────

function createTenant(string $slug, string $name = ''): Tenant
{
    $tenant = Tenant::create([
        'name'   => $name ?: "Store {$slug}",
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

function createAdminFor(Tenant $tenant): User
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

function withTenant(Tenant $tenant): void
{
    app(TenantContext::class)->set($tenant);
}

// ── Tests ─────────────────────────────────────────────────────────────────────

describe('Tenant isolation — Products', function () {

    it('prevents tenant B from reading tenant A products', function () {
        $tenantA = createTenant('alpha');
        $tenantB = createTenant('beta');

        withTenant($tenantA);
        $product = Product::create([
            'name'          => 'Widget A',
            'sku'           => 'SKU-A-001',
            'selling_price' => 10000,
            'cost_price'    => 5000,
            'vat_type'      => 'vatable',
        ]);

        $userB = createAdminFor($tenantB);
        withTenant($tenantB);

        $this->actingAs($userB)
            ->get(route('admin.products.show', $product->id))
            ->assertStatus(404);
    });

    it('prevents tenant B from updating tenant A products', function () {
        $tenantA = createTenant('alpha2');
        $tenantB = createTenant('beta2');

        withTenant($tenantA);
        $product = Product::create([
            'name'          => 'Widget A',
            'sku'           => 'SKU-A-002',
            'selling_price' => 10000,
            'cost_price'    => 5000,
            'vat_type'      => 'vatable',
        ]);

        $userB = createAdminFor($tenantB);
        withTenant($tenantB);

        $this->actingAs($userB)
            ->put(route('admin.products.update', $product->id), ['name' => 'Hacked'])
            ->assertStatus(404);

        withTenant($tenantA);
        expect(Product::find($product->id)->name)->toBe('Widget A');
    });

    it('prevents tenant B from deleting tenant A products', function () {
        $tenantA = createTenant('alpha3');
        $tenantB = createTenant('beta3');

        withTenant($tenantA);
        $product = Product::create([
            'name'          => 'Widget A',
            'sku'           => 'SKU-A-003',
            'selling_price' => 10000,
            'cost_price'    => 5000,
            'vat_type'      => 'vatable',
        ]);

        $userB = createAdminFor($tenantB);
        withTenant($tenantB);

        $this->actingAs($userB)
            ->delete(route('admin.products.destroy', $product->id))
            ->assertStatus(404);

        withTenant($tenantA);
        expect(Product::withTrashed()->find($product->id))->not->toBeNull();
    });

});

describe('Tenant isolation — Customers', function () {

    it('prevents tenant B from reading tenant A customers', function () {
        $tenantA = createTenant('alpha-c');
        $tenantB = createTenant('beta-c');

        withTenant($tenantA);
        $customer = Customer::create(['name' => 'Juan dela Cruz', 'is_active' => true]);

        $userB = createAdminFor($tenantB);
        withTenant($tenantB);

        $this->actingAs($userB)
            ->get(route('admin.customers.show', $customer->id))
            ->assertStatus(404);
    });

});

describe('Tenant isolation — Sales', function () {

    it('tenant B user cannot view a sale belonging to tenant A', function () {
        $tenantA = createTenant('alpha-s');
        $tenantB = createTenant('beta-s');

        withTenant($tenantA);
        $userA = createAdminFor($tenantA);
        withTenant($tenantA);

        $sale = Sale::create([
            'receipt_number' => 'OR-TEST-00001',
            'cashier_id'     => $userA->id,
            'status'         => 'completed',
            'subtotal'       => 10000,
            'total_amount'   => 10000,
            'amount_tendered'=> 10000,
            'change_amount'  => 0,
        ]);

        $userB = createAdminFor($tenantB);
        withTenant($tenantB);

        $this->actingAs($userB)
            ->get(route('pos.sales.show', $sale->id))
            ->assertStatus(404);
    });

});

describe('Tenant isolation — Categories', function () {

    it('tenant B cannot see tenant A categories in index', function () {
        $tenantA = createTenant('alpha-cat');
        $tenantB = createTenant('beta-cat');

        withTenant($tenantA);
        Category::create(['name' => 'Secret Cat', 'slug' => 'secret-cat', 'is_active' => true]);

        $userB = createAdminFor($tenantB);
        withTenant($tenantB);

        $response = $this->actingAs($userB)
            ->get(route('admin.categories.index'));

        $response->assertStatus(200);

        // The page data must not contain tenant A's category.
        expect($response->original?->getData()['page']['props']['categories'] ?? [])
            ->not->toContain(fn ($c) => ($c['name'] ?? '') === 'Secret Cat');
    });

});

describe('Tenant isolation — Global scope', function () {

    it('queries return only records belonging to the active tenant', function () {
        $tenantA = createTenant('alpha-scope');
        $tenantB = createTenant('beta-scope');

        withTenant($tenantA);
        Product::create(['name' => 'A-only Product', 'sku' => 'SKU-SCOPE-A', 'selling_price' => 100, 'cost_price' => 50, 'vat_type' => 'vatable']);

        withTenant($tenantB);
        Product::create(['name' => 'B-only Product', 'sku' => 'SKU-SCOPE-B', 'selling_price' => 100, 'cost_price' => 50, 'vat_type' => 'vatable']);

        withTenant($tenantA);
        $namesA = Product::pluck('name')->toArray();
        expect($namesA)->toContain('A-only Product');
        expect($namesA)->not->toContain('B-only Product');

        withTenant($tenantB);
        $namesB = Product::pluck('name')->toArray();
        expect($namesB)->toContain('B-only Product');
        expect($namesB)->not->toContain('A-only Product');
    });

    it('allTenants() bypasses the scope', function () {
        $tenantA = createTenant('alpha-all');
        $tenantB = createTenant('beta-all');

        withTenant($tenantA);
        Product::create(['name' => 'All-A Product', 'sku' => 'SKU-ALL-A', 'selling_price' => 100, 'cost_price' => 50, 'vat_type' => 'vatable']);

        withTenant($tenantB);
        Product::create(['name' => 'All-B Product', 'sku' => 'SKU-ALL-B', 'selling_price' => 100, 'cost_price' => 50, 'vat_type' => 'vatable']);

        $names = Product::allTenants()->pluck('name')->toArray();
        expect($names)->toContain('All-A Product');
        expect($names)->toContain('All-B Product');
    });

});

describe('ResolveTenant middleware — host mismatch', function () {

    it('rejects a user trying to access another tenant via subdomain', function () {
        $tenantA = createTenant('alpha-mw');
        $tenantB = createTenant('beta-mw');

        $userA = createAdminFor($tenantA);

        // User A hits beta-mw.pos1.ph — tenant resolved from host = tenantB
        // but authenticated user belongs to tenantA → 403.
        // Use an absolute URL with the subdomain as host so Symfony sets HTTP_HOST correctly.
        $this->actingAs($userA)
            ->get('http://beta-mw.pos1.ph/dashboard')
            ->assertStatus(403);
    });

});
