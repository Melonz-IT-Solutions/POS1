<?php

use App\Models\ApiKey;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeApiKeyTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "API Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-ak-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    return ['tenant' => $tenant, 'admin' => $admin];
}

// ── ApiKey model unit tests ───────────────────────────────────────────────────

it('generateToken returns a raw token with pos1_ prefix and its sha256 hash', function () {
    $result = ApiKey::generateToken();

    expect($result['raw'])->toStartWith('pos1_');
    expect($result['hash'])->toBe(hash('sha256', $result['raw']));
    expect(strlen($result['raw']))->toBeGreaterThan(10);
});

it('findByRawToken resolves a key by its plain text', function () {
    ['tenant' => $tenant] = makeApiKeyTenant('find');

    $token = ApiKey::generateToken();
    ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Test',
        'token_hash' => $token['hash'],
    ]);

    $found = ApiKey::findByRawToken($token['raw']);

    expect($found)->not->toBeNull();
    expect($found->name)->toBe('Test');
});

it('findByRawToken returns null for an unknown token', function () {
    expect(ApiKey::findByRawToken('pos1_nonexistent'))->toBeNull();
});

it('isExpired returns false when expires_at is null', function () {
    ['tenant' => $tenant] = makeApiKeyTenant('no-exp');

    $token = ApiKey::generateToken();
    $key   = ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Never',
        'token_hash' => $token['hash'],
        'expires_at' => null,
    ]);

    expect($key->isExpired())->toBeFalse();
});

it('isExpired returns true when expires_at is in the past', function () {
    ['tenant' => $tenant] = makeApiKeyTenant('expired-key');

    $token = ApiKey::generateToken();
    $key   = ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Old',
        'token_hash' => $token['hash'],
        'expires_at' => now()->subDay(),
    ]);

    expect($key->isExpired())->toBeTrue();
});

// ── AuthenticateWithApiKey middleware ─────────────────────────────────────────

it('middleware allows request with valid bearer token', function () {
    ['tenant' => $tenant] = makeApiKeyTenant('mw-valid');

    $token = ApiKey::generateToken();
    ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Valid',
        'token_hash' => $token['hash'],
    ]);

    $response = $this->withToken($token['raw'])
        ->getJson(route('api.ping'));

    // If the route exists and middleware passes, we get a non-401 response
    // We test via a dedicated API ping endpoint or just check middleware directly
    expect($response->status())->not->toBe(401);
});

it('middleware returns 401 when no bearer token is provided', function () {
    $response = $this->getJson(route('api.ping'));

    $response->assertStatus(401);
    $response->assertJson(['error' => 'API key required.']);
});

it('middleware returns 401 for an invalid token', function () {
    $response = $this->withToken('pos1_invalid_garbage')
        ->getJson(route('api.ping'));

    $response->assertStatus(401);
    $response->assertJson(['error' => 'Invalid API key.']);
});

it('middleware returns 403 for an expired key', function () {
    ['tenant' => $tenant] = makeApiKeyTenant('mw-expired');

    $token = ApiKey::generateToken();
    ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Expired',
        'token_hash' => $token['hash'],
        'expires_at' => now()->subHour(),
    ]);

    $response = $this->withToken($token['raw'])
        ->getJson(route('api.ping'));

    $response->assertStatus(403);
    $response->assertJson(['error' => 'API key has expired.']);
});

it('middleware stamps last_used_at on successful auth', function () {
    ['tenant' => $tenant] = makeApiKeyTenant('stamp');

    $token = ApiKey::generateToken();
    $key   = ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Stamp',
        'token_hash' => $token['hash'],
    ]);

    expect($key->last_used_at)->toBeNull();

    $this->withToken($token['raw'])->getJson(route('api.ping'));

    expect($key->fresh()->last_used_at)->not->toBeNull();
});

// ── Admin CRUD HTTP tests ──────────────────────────────────────────────────────

it('admin can list api keys', function () {
    $this->withoutVite();

    ['admin' => $admin] = makeApiKeyTenant('list-ak');

    $this->actingAs($admin)
        ->get(route('admin.api-keys.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/ApiKeys'));
});

it('admin can create an api key and receives secret once', function () {
    $this->withoutVite();

    ['admin' => $admin] = makeApiKeyTenant('create-ak');

    $response = $this->actingAs($admin)
        ->post(route('admin.api-keys.store'), ['name' => 'My Key']);

    $response->assertRedirect(route('admin.api-keys.index'));

    expect(ApiKey::where('name', 'My Key')->exists())->toBeTrue();

    // Secret flashed to session
    $response->assertSessionHas('new_api_secret');
    $secret = session('new_api_secret');
    expect($secret)->toStartWith('pos1_');
});

it('cashier cannot access api keys', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeApiKeyTenant('cashier-ak');

    $cashier = User::create([
        'name' => 'Cashier', 'email' => 'cashier-ak@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)
        ->get(route('admin.api-keys.index'))
        ->assertForbidden();
});

it('admin can revoke an api key', function () {
    $this->withoutVite();

    ['admin' => $admin, 'tenant' => $tenant] = makeApiKeyTenant('revoke-ak');

    $token = ApiKey::generateToken();
    $key   = ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Revoke Me',
        'token_hash' => $token['hash'],
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.api-keys.destroy', $key))
        ->assertRedirect();

    expect(ApiKey::find($key->id))->toBeNull();
});

it('key with future expiry is not expired', function () {
    ['tenant' => $tenant] = makeApiKeyTenant('future-exp');

    $token = ApiKey::generateToken();
    $key   = ApiKey::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Future',
        'token_hash' => $token['hash'],
        'expires_at' => now()->addYear(),
    ]);

    expect($key->isExpired())->toBeFalse();
});
