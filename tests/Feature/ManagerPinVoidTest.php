<?php

use App\Models\Sale;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makePinTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "PIN Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $cashier = User::create([
        'name'              => "Cashier {$slug}",
        'email'             => "cashier-pin-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $manager = User::create([
        'name'              => "Manager {$slug}",
        'email'             => "manager-pin-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $manager->assignRole('Manager');
    $manager->setPin('123456');
    $manager->save();

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-pin-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    Setting::set('void_requires_manager_pin', 'false', 'system');

    return ['tenant' => $tenant, 'cashier' => $cashier, 'manager' => $manager, 'admin' => $admin];
}

function makePinCompletedSale(Tenant $tenant, User $cashier): Sale
{
    return Sale::create([
        'tenant_id'      => $tenant->id,
        'cashier_id'     => $cashier->id,
        'receipt_number' => 'OR-TEST-' . rand(10000, 99999),
        'status'         => 'completed',
        'subtotal'       => 10000,
        'total_amount'   => 10000,
        'vat_amount'     => 0,
    ]);
}

// ── PIN disabled (default behaviour) ─────────────────────────────────────────

it('void succeeds without pin when setting is disabled', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makePinTenant('no-pin');

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason' => 'Customer changed mind',
        ])
        ->assertOk()
        ->assertJson(['message' => 'Sale voided successfully.']);
});

// ── PIN enabled ───────────────────────────────────────────────────────────────

it('void is rejected when pin required but not provided', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makePinTenant('no-pin-sent');

    Setting::set('void_requires_manager_pin', 'true');

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason' => 'Customer changed mind',
        ])
        ->assertStatus(422)
        ->assertJsonPath('errors.manager_pin.0', 'Manager PIN is required.');
});

it('void is rejected with wrong pin', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makePinTenant('wrong-pin');

    Setting::set('void_requires_manager_pin', 'true');

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason'      => 'Customer changed mind',
            'manager_pin' => '999999',
        ])
        ->assertStatus(422)
        ->assertJsonPath('errors.manager_pin.0', 'Invalid manager PIN.');
});

it('void succeeds with correct manager pin', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makePinTenant('correct-pin');

    Setting::set('void_requires_manager_pin', 'true');

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason'      => 'Customer changed mind',
            'manager_pin' => '123456', // manager's PIN
        ])
        ->assertOk()
        ->assertJson(['message' => 'Sale voided successfully.']);
});

it('admin pin also authorises a void', function () {
    ['cashier' => $cashier, 'admin' => $admin, 'tenant' => $tenant] = makePinTenant('admin-pin');

    Setting::set('void_requires_manager_pin', 'true');

    // Set a PIN on the admin
    $admin->setPin('654321');
    $admin->save();

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason'      => 'Customer changed mind',
            'manager_pin' => '654321',
        ])
        ->assertOk();
});

it('cashier pin cannot authorise a void', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makePinTenant('cashier-pin');

    Setting::set('void_requires_manager_pin', 'true');

    // Set a PIN on the cashier
    $cashier->setPin('111111');
    $cashier->save();

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason'      => 'Customer changed mind',
            'manager_pin' => '111111', // cashier's own PIN — should NOT work
        ])
        ->assertStatus(422);
});

it('manager pin from another tenant cannot authorise a void', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makePinTenant('cross-tenant');

    Setting::set('void_requires_manager_pin', 'true');

    // Manager in a different tenant with the same PIN
    $otherTenant = Tenant::create(['name' => 'Other', 'slug' => 'other-pin', 'status' => 'active']);
    app(TenantContext::class)->set($otherTenant);

    $otherManager = User::create([
        'name' => 'OtherMgr', 'email' => 'other-mgr-pin@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $otherTenant->id,
    ]);
    $otherManager->assignRole('Manager');
    $otherManager->setPin('777777');
    $otherManager->save();

    // Switch back to original tenant
    app(TenantContext::class)->set($tenant);

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason'      => 'Customer changed mind',
            'manager_pin' => '777777', // other tenant's manager PIN
        ])
        ->assertStatus(422);
});

it('pin must be 6 digits when provided', function () {
    ['cashier' => $cashier, 'tenant' => $tenant] = makePinTenant('digits');

    Setting::set('void_requires_manager_pin', 'true');

    $sale = makePinCompletedSale($tenant, $cashier);

    $this->actingAs($cashier)
        ->postJson(route('pos.sales.void', $sale), [
            'reason'      => 'Customer changed mind',
            'manager_pin' => '12', // too short
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('manager_pin');
});
