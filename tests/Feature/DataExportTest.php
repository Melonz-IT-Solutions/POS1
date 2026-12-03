<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeExportTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Export Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-exp-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    return ['tenant' => $tenant, 'admin' => $admin];
}

// ── Index page ────────────────────────────────────────────────────────────────

it('admin can view the data export page', function () {
    $this->withoutVite();

    ['admin' => $admin] = makeExportTenant('index');

    $this->actingAs($admin)
        ->get(route('admin.exports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/DataExport'));
});

it('cashier cannot access data export', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeExportTenant('cashier-exp');

    $cashier = User::create([
        'name' => 'Cashier', 'email' => 'cashier-exp@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)
        ->get(route('admin.exports.index'))
        ->assertForbidden();
});

// ── Products export ───────────────────────────────────────────────────────────

it('products export returns csv with correct headers', function () {
    ['admin' => $admin, 'tenant' => $tenant] = makeExportTenant('prod-csv');

    $response = $this->actingAs($admin)
        ->get(route('admin.exports.products'));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('Content-Disposition'))->toContain('products-');
});

it('products export contains product rows', function () {
    ['admin' => $admin, 'tenant' => $tenant] = makeExportTenant('prod-rows');

    Product::create([
        'tenant_id'      => $tenant->id,
        'name'           => 'Test Widget',
        'sku'            => 'TW-001',
        'selling_price'  => 15000,
        'cost_price'     => 8000,
        'stock_quantity' => 10,
        'minimum_stock'  => 2,
        'is_active'      => true,
        'vat_type'       => 'vatable',
    ]);

    $csv = $this->actingAs($admin)
        ->get(route('admin.exports.products'))
        ->streamedContent();

    expect($csv)->toContain('Test Widget');
    expect($csv)->toContain('TW-001');
    expect($csv)->toContain('150.00'); // ₱150.00
});

it('products export is scoped to current tenant', function () {
    ['admin' => $admin, 'tenant' => $tenant] = makeExportTenant('prod-scope');

    // Product for this tenant
    Product::create([
        'tenant_id' => $tenant->id, 'name' => 'My Product',
        'selling_price' => 10000, 'cost_price' => 5000,
        'stock_quantity' => 5, 'is_active' => true, 'vat_type' => 'vatable',
    ]);

    // Product for another tenant
    $other = Tenant::create(['name' => 'Other', 'slug' => 'other-exp', 'status' => 'active']);
    Product::create([
        'tenant_id' => $other->id, 'name' => 'Other Product',
        'selling_price' => 10000, 'cost_price' => 5000,
        'stock_quantity' => 5, 'is_active' => true, 'vat_type' => 'vatable',
    ]);

    $csv = $this->actingAs($admin)
        ->get(route('admin.exports.products'))
        ->streamedContent();

    expect($csv)->toContain('My Product');
    expect($csv)->not->toContain('Other Product');
});

// ── Customers export ──────────────────────────────────────────────────────────

it('customers export returns csv', function () {
    ['admin' => $admin] = makeExportTenant('cust-csv');

    $response = $this->actingAs($admin)
        ->get(route('admin.exports.customers'));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

it('customers export contains customer rows', function () {
    ['admin' => $admin, 'tenant' => $tenant] = makeExportTenant('cust-rows');

    Customer::create([
        'tenant_id'     => $tenant->id,
        'name'          => 'Jane Doe',
        'phone'         => '09171234567',
        'email'         => 'jane@example.com',
        'loyalty_points'=> 150,
        'is_active'     => true,
    ]);

    $csv = $this->actingAs($admin)
        ->get(route('admin.exports.customers'))
        ->streamedContent();

    expect($csv)->toContain('Jane Doe');
    expect($csv)->toContain('09171234567');
    expect($csv)->toContain('150');
});

// ── Sales export ──────────────────────────────────────────────────────────────

it('sales export returns csv', function () {
    ['admin' => $admin] = makeExportTenant('sales-csv');

    $response = $this->actingAs($admin)
        ->get(route('admin.exports.sales'));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

it('sales export date range filter excludes out-of-range records', function () {
    ['admin' => $admin, 'tenant' => $tenant] = makeExportTenant('sales-range');

    // Sale in range
    Sale::create([
        'tenant_id'      => $tenant->id,
        'receipt_number' => 'OR-20261101-00001',
        'cashier_id'     => $admin->id,
        'status'         => 'completed',
        'subtotal'       => 10000,
        'total_amount'   => 10000,
        'vat_amount'     => 0,
    ])->forceFill(['created_at' => '2026-11-10 10:00:00'])->saveQuietly();

    // Sale out of range
    Sale::create([
        'tenant_id'      => $tenant->id,
        'receipt_number' => 'OR-20261001-00001',
        'cashier_id'     => $admin->id,
        'status'         => 'completed',
        'subtotal'       => 20000,
        'total_amount'   => 20000,
        'vat_amount'     => 0,
    ])->forceFill(['created_at' => '2026-10-01 10:00:00'])->saveQuietly();

    $csv = $this->actingAs($admin)
        ->get(route('admin.exports.sales', [
            'date_from' => '2026-11-01',
            'date_to'   => '2026-11-30',
        ]))
        ->streamedContent();

    expect($csv)->toContain('OR-20261101-00001');
    expect($csv)->not->toContain('OR-20261001-00001');
});

it('sales export rejects invalid date range', function () {
    ['admin' => $admin] = makeExportTenant('sales-invalid');

    $this->actingAs($admin)
        ->get(route('admin.exports.sales', [
            'date_from' => '2026-11-30',
            'date_to'   => '2026-11-01', // before date_from
        ]))
        ->assertSessionHasErrors('date_to');
});
