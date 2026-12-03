<?php

use App\Models\Product;
use App\Models\StockTake;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeStockTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "ST Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $manager = User::create([
        'name'              => "Manager {$slug}",
        'email'             => "mgr-st-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $manager->assignRole('Manager');
    $tenant->update(['owner_user_id' => $manager->id]);

    $cashier = User::create([
        'name'              => "Cashier {$slug}",
        'email'             => "cash-st-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    return ['tenant' => $tenant, 'manager' => $manager, 'cashier' => $cashier];
}

function makeStockProduct(Tenant $tenant, int $qty = 10): Product
{
    return Product::create([
        'tenant_id'      => $tenant->id,
        'name'           => 'Test Product ' . rand(1, 9999),
        'selling_price'  => 10000,
        'cost_price'     => 5000,
        'vat_type'       => 'vatable',
        'stock_quantity' => $qty,
        'is_active'      => true,
    ]);
}

it('manager can create a stock take', function () {
    ['manager' => $manager] = makeStockTenant('create-st');

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.store'), ['notes' => 'Monthly count'])
        ->assertRedirect();

    expect(StockTake::count())->toBe(1);
    expect(StockTake::first()->reference)->toStartWith('ST-');
});

it('cashier cannot create a stock take', function () {
    ['cashier' => $cashier] = makeStockTenant('cashier-st');

    $this->actingAs($cashier)
        ->postJson(route('admin.stock-takes.store'), [])
        ->assertStatus(403);
});

it('manager can record counted quantity', function () {
    ['manager' => $manager, 'tenant' => $tenant] = makeStockTenant('record-st');

    $product = makeStockProduct($tenant, 10);

    $st = StockTake::create([
        'reference' => 'ST-TEST-0001',
        'status'    => 'open',
        'opened_by' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.items.upsert', $st), [
            'product_id'       => $product->id,
            'counted_quantity' => 8,
        ])
        ->assertOk()
        ->assertJsonPath('item.variance', -2);
});

it('upsert updates existing item', function () {
    ['manager' => $manager, 'tenant' => $tenant] = makeStockTenant('upsert-st');

    $product = makeStockProduct($tenant, 10);

    $st = StockTake::create([
        'reference' => 'ST-TEST-0002',
        'status'    => 'open',
        'opened_by' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.items.upsert', $st), [
            'product_id' => $product->id, 'counted_quantity' => 8,
        ]);

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.items.upsert', $st), [
            'product_id' => $product->id, 'counted_quantity' => 12,
        ])
        ->assertOk()
        ->assertJsonPath('item.variance', 2);

    expect($st->items()->count())->toBe(1);
});

it('closing applies variances to product stock', function () {
    ['manager' => $manager, 'tenant' => $tenant] = makeStockTenant('close-st');

    $product = makeStockProduct($tenant, 10);

    $st = StockTake::create([
        'reference' => 'ST-TEST-0003',
        'status'    => 'open',
        'opened_by' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.items.upsert', $st), [
            'product_id' => $product->id, 'counted_quantity' => 7,
        ]);

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.close', $st))
        ->assertOk()
        ->assertJson(['message' => 'Stock take closed successfully.']);

    expect($product->fresh()->stock_quantity)->toBe(7);
    expect($st->fresh()->status)->toBe('closed');
});

it('cannot add items to a closed stock take', function () {
    ['manager' => $manager, 'tenant' => $tenant] = makeStockTenant('closed-add');

    $product = makeStockProduct($tenant, 10);

    $st = StockTake::create([
        'reference' => 'ST-TEST-0004',
        'status'    => 'closed',
        'opened_by' => $manager->id,
        'closed_by' => $manager->id,
        'closed_at' => now(),
    ]);

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.items.upsert', $st), [
            'product_id' => $product->id, 'counted_quantity' => 5,
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Stock take is already closed.');
});

it('cannot close an already closed stock take', function () {
    ['manager' => $manager] = makeStockTenant('double-close');

    $st = StockTake::create([
        'reference' => 'ST-TEST-0005',
        'status'    => 'closed',
        'opened_by' => $manager->id,
        'closed_by' => $manager->id,
        'closed_at' => now(),
    ]);

    $this->actingAs($manager)
        ->postJson(route('admin.stock-takes.close', $st))
        ->assertStatus(422);
});
