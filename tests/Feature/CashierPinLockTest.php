<?php

use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeLockTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Lock Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $cashier = User::create([
        'name'              => "Cashier {$slug}",
        'email'             => "cashier-lock-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $tenant->update(['owner_user_id' => $cashier->id]);

    return ['tenant' => $tenant, 'cashier' => $cashier];
}

it('verify-pin returns unlocked when setting is disabled', function () {
    ['cashier' => $cashier] = makeLockTenant('disabled');

    Setting::set('cashier_pin_lock_enabled', 'false', 'system');

    $this->actingAs($cashier)
        ->postJson(route('pos.session.verify-pin'), ['pin' => '123456'])
        ->assertOk()
        ->assertJson(['unlocked' => true]);
});

it('verify-pin requires a 6-digit pin when enabled', function () {
    ['cashier' => $cashier] = makeLockTenant('short-pin');

    Setting::set('cashier_pin_lock_enabled', 'true', 'system');

    $this->actingAs($cashier)
        ->postJson(route('pos.session.verify-pin'), ['pin' => '12'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('pin');
});

it('verify-pin rejects wrong pin when enabled', function () {
    ['cashier' => $cashier] = makeLockTenant('wrong-lock-pin');

    Setting::set('cashier_pin_lock_enabled', 'true', 'system');

    $cashier->setPin('111111');

    $this->actingAs($cashier)
        ->postJson(route('pos.session.verify-pin'), ['pin' => '999999'])
        ->assertStatus(422)
        ->assertJsonPath('errors.pin.0', 'Invalid PIN.');
});

it('verify-pin accepts correct pin when enabled', function () {
    ['cashier' => $cashier] = makeLockTenant('correct-lock-pin');

    Setting::set('cashier_pin_lock_enabled', 'true', 'system');

    $cashier->setPin('654321');

    $this->actingAs($cashier)
        ->postJson(route('pos.session.verify-pin'), ['pin' => '654321'])
        ->assertOk()
        ->assertJson(['unlocked' => true]);
});

it('verify-pin requires authentication', function () {
    $this->postJson(route('pos.session.verify-pin'), ['pin' => '123456'])
        ->assertStatus(401);
});
