<?php

use App\Models\Discount;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeDiscountTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Disc Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-disc-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    return ['tenant' => $tenant, 'admin' => $admin];
}

it('active scope includes discount with no dates', function () {
    ['tenant' => $tenant] = makeDiscountTenant('no-dates');

    $d = Discount::create([
        'tenant_id' => $tenant->id,
        'name'      => 'Always On',
        'type'      => 'percentage',
        'value'     => 1000,
        'is_active' => true,
    ]);

    expect(Discount::active()->find($d->id))->not->toBeNull();
});

it('active scope excludes discount not yet started', function () {
    ['tenant' => $tenant] = makeDiscountTenant('not-started');

    $d = Discount::create([
        'tenant_id' => $tenant->id,
        'name'      => 'Future',
        'type'      => 'percentage',
        'value'     => 1000,
        'is_active' => true,
        'start_at'  => now()->addDay(),
    ]);

    expect(Discount::active()->find($d->id))->toBeNull();
});

it('active scope excludes expired discount', function () {
    ['tenant' => $tenant] = makeDiscountTenant('expired');

    $d = Discount::create([
        'tenant_id' => $tenant->id,
        'name'      => 'Expired',
        'type'      => 'percentage',
        'value'     => 1000,
        'is_active' => true,
        'end_at'    => now()->subDay(),
    ]);

    expect(Discount::active()->find($d->id))->toBeNull();
});

it('active scope includes discount within date range', function () {
    ['tenant' => $tenant] = makeDiscountTenant('in-range');

    $d = Discount::create([
        'tenant_id' => $tenant->id,
        'name'      => 'In Range',
        'type'      => 'percentage',
        'value'     => 1000,
        'is_active' => true,
        'start_at'  => now()->subDay(),
        'end_at'    => now()->addDay(),
    ]);

    expect(Discount::active()->find($d->id))->not->toBeNull();
});

it('deactivate-expired-discounts command marks expired discounts inactive', function () {
    ['tenant' => $tenant] = makeDiscountTenant('cmd-expire');

    $expired = Discount::create([
        'tenant_id' => $tenant->id,
        'name'      => 'Was active',
        'type'      => 'percentage',
        'value'     => 500,
        'is_active' => true,
        'end_at'    => now()->subHour(),
    ]);

    $this->artisan('app:deactivate-expired-discounts')->assertSuccessful();

    expect($expired->fresh()->is_active)->toBeFalse();
});

it('deactivate command does not touch non-expired discounts', function () {
    ['tenant' => $tenant] = makeDiscountTenant('cmd-keep');

    $valid = Discount::create([
        'tenant_id' => $tenant->id,
        'name'      => 'Still valid',
        'type'      => 'percentage',
        'value'     => 500,
        'is_active' => true,
        'end_at'    => now()->addDay(),
    ]);

    $this->artisan('app:deactivate-expired-discounts')->assertSuccessful();

    expect($valid->fresh()->is_active)->toBeTrue();
});
