<?php

use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeImageTenant(string $slug): array
{
    Storage::fake('public');

    $tenant = Tenant::create(['name' => "Img Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-img-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    $cashier = User::create([
        'name'              => "Cashier {$slug}",
        'email'             => "cashier-img-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    return ['tenant' => $tenant, 'admin' => $admin, 'cashier' => $cashier];
}

function makeImageProduct(Tenant $tenant): Product
{
    return Product::create([
        'tenant_id'     => $tenant->id,
        'name'          => 'Img Product',
        'selling_price' => 10000,
        'cost_price'    => 5000,
        'vat_type'      => 'vatable',
        'is_active'     => true,
    ]);
}

it('admin can upload a product image', function () {
    ['admin' => $admin, 'tenant' => $tenant] = makeImageTenant('upload');

    $product = makeImageProduct($tenant);
    $file    = UploadedFile::fake()->image('product.png');

    $this->actingAs($admin)
        ->post(route('admin.products.upload-image', $product), ['image' => $file])
        ->assertRedirect();

    $product->refresh();
    expect($product->image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($product->image_path);
});

it('image_url accessor returns null when no image', function () {
    ['tenant' => $tenant] = makeImageTenant('no-img');

    $product = makeImageProduct($tenant);

    expect($product->image_url)->toBeNull();
});

it('image_url accessor returns url when image exists', function () {
    ['tenant' => $tenant] = makeImageTenant('with-img');

    $product = makeImageProduct($tenant);
    $product->update(['image_path' => 'products/test.png']);

    expect($product->image_url)->toContain('products/test.png');
});

it('admin can delete a product image', function () {
    ['admin' => $admin, 'tenant' => $tenant] = makeImageTenant('delete-img');

    $product = makeImageProduct($tenant);

    // Upload first
    $file = UploadedFile::fake()->image('p.png');
    Storage::disk('public')->put('products/p.png', $file->getContent());
    $product->update(['image_path' => 'products/p.png']);

    $this->actingAs($admin)
        ->delete(route('admin.products.destroy-image', $product))
        ->assertRedirect();

    expect($product->fresh()->image_path)->toBeNull();
});

it('cashier cannot delete a product image', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makeImageTenant('cashier-del-img');

    $product = makeImageProduct($tenant);

    $this->actingAs($cashier)
        ->delete(route('admin.products.destroy-image', $product))
        ->assertStatus(403);
});

it('product model serializes image_url in json', function () {
    ['tenant' => $tenant] = makeImageTenant('serialize-img');

    $product = makeImageProduct($tenant);
    $product->update(['image_path' => 'products/x.png']);

    $json = $product->fresh()->toArray();

    expect($json)->toHaveKey('image_url');
});
