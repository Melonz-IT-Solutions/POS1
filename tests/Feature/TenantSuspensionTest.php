<?php

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeSuspendedTenant(string $slug): array
{
    $tenant = Tenant::create([
        'name'   => "Suspended {$slug}",
        'slug'   => $slug,
        'status' => 'suspended',
    ]);

    $user = User::allTenants()->create([
        'name'              => 'User',
        'email'             => "user-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $user->assignRole('Administrator');

    app(TenantContext::class)->set($tenant);

    return ['tenant' => $tenant, 'user' => $user];
}

function makeActiveTenant(string $slug): array
{
    $tenant = Tenant::create([
        'name'   => "Active {$slug}",
        'slug'   => $slug,
        'status' => 'active',
    ]);

    $user = User::allTenants()->create([
        'name'              => 'User',
        'email'             => "user-active-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $user->assignRole('Administrator');

    app(TenantContext::class)->set($tenant);

    return ['tenant' => $tenant, 'user' => $user];
}

// ── Active tenants pass through ───────────────────────────────────────────────

it('allows access for active tenants', function () {
    ['user' => $user] = makeActiveTenant('active-pass');

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});

// ── Suspended tenants are blocked ────────────────────────────────────────────

it('returns 503 for suspended tenant on dashboard', function () {
    ['user' => $user] = makeSuspendedTenant('suspended-dash');

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertStatus(503)
        ->assertInertia(fn ($page) => $page->component('errors/Suspended'));
});

it('returns 503 for suspended tenant on POS routes', function () {
    ['user' => $user] = makeSuspendedTenant('suspended-pos');

    $this->withoutVite();
    $this->actingAs($user)
        ->get('/pos')
        ->assertStatus(503);
});

it('returns 503 for suspended tenant on admin routes', function () {
    ['user' => $user] = makeSuspendedTenant('suspended-admin');

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('admin.products.index'))
        ->assertStatus(503);
});

it('returns 503 with JSON for API-style requests on suspended tenant', function () {
    ['user' => $user] = makeSuspendedTenant('suspended-json');

    $this->actingAs($user)
        ->withHeaders(['Accept' => 'application/json'])
        ->get(route('dashboard'))
        ->assertStatus(503);
});

it('passes the tenant name to the Suspended page', function () {
    ['user' => $user] = makeSuspendedTenant('suspended-name');

    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertStatus(503)
        ->assertInertia(fn ($page) => $page
            ->component('errors/Suspended')
            ->where('tenant_name', 'Suspended suspended-name')
        );
});

// ── Impersonation bypasses suspension ────────────────────────────────────────

it('allows access for super-admin impersonating a suspended tenant', function () {
    ['tenant' => $suspendedTenant, 'user' => $user] = makeSuspendedTenant('impersonate-bypass');

    $this->withoutVite();
    $this->actingAs($user)
        ->withSession([
            'impersonating' => [
                'original_id'          => 999,
                'original_name'        => 'Super Admin',
                'tenant_id'            => $suspendedTenant->id,
                'tenant_name'          => $suspendedTenant->name,
                'impersonation_log_id' => null,
                'expires_at'           => time() + 3600,
            ],
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});

// ── Unauthenticated requests pass through (not tenant-scoped) ─────────────────

it('does not block unauthenticated requests (public routes)', function () {
    // No tenant in context — EnforceTenantStatus should let it through.
    // The login page is public and has no tenant context.
    $this->get('/login')->assertOk();
});

// ── toggleStatus correctly activates suspended tenant ─────────────────────────

it('restores access after tenant is re-activated', function () {
    ['tenant' => $tenant, 'user' => $user] = makeSuspendedTenant('reactivated');

    // Verify blocked first
    $this->withoutVite();
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertStatus(503);

    // Re-activate the tenant
    $tenant->update(['status' => 'active']);
    app(TenantContext::class)->set($tenant->fresh());

    // Now it should work (use fresh() to clear any cached relationship)
    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertOk();
});
