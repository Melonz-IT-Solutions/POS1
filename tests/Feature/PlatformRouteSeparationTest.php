<?php

use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function prsSuperAdmin(): User
{
    $user = User::allTenants()->create([
        'name'              => 'PRS Super Admin',
        'email'             => 'prs-sa@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
    $user->assignRole('Administrator');
    return $user;
}

function prsTenantAdmin(string $slug): array
{
    $tenant = Tenant::create(['name' => "PRS Store {$slug}", 'slug' => "prs-{$slug}", 'status' => 'active']);
    TenantDomain::create([
        'tenant_id'  => $tenant->id, 'domain' => "prs-{$slug}.pos1.ph",
        'type'       => 'subdomain', 'is_primary' => true, 'verified_at' => now(),
    ]);

    app(TenantContext::class)->set($tenant);
    $admin = User::create([
        'name' => "Admin {$slug}", 'email' => "prs-admin-{$slug}@test.com",
        'password' => bcrypt('password'), 'email_verified_at' => now(), 'status' => 'active',
    ]);
    $admin->assignRole('Administrator');
    app(TenantContext::class)->clear();

    return [$tenant->fresh(), $admin];
}

// ── Super-admin → store routes (RequireTenantUser blocks) ─────────────────────

describe('RequireTenantUser — blocks super-admins from store routes', function () {

    it('redirects super-admin away from the store dashboard', function () {
        $sa = prsSuperAdmin();

        $this->actingAs($sa)
            ->get(route('dashboard'))
            ->assertRedirect(route('super-admin.dashboard'));
    });

    it('redirects super-admin away from admin product listing', function () {
        $sa = prsSuperAdmin();

        $this->actingAs($sa)
            ->get(route('admin.products.index'))
            ->assertRedirect(route('super-admin.dashboard'));
    });

    it('redirects super-admin away from admin user listing', function () {
        $sa = prsSuperAdmin();

        $this->actingAs($sa)
            ->get(route('admin.users.index'))
            ->assertRedirect(route('super-admin.dashboard'));
    });

    it('redirects super-admin away from billing routes', function () {
        $sa = prsSuperAdmin();

        $this->actingAs($sa)
            ->get(route('billing.index'))
            ->assertRedirect(route('super-admin.dashboard'));
    });

    it('redirects super-admin away from POS sales history', function () {
        $sa = prsSuperAdmin();

        $this->actingAs($sa)
            ->get(route('pos.sales.index'))
            ->assertRedirect(route('super-admin.dashboard'));
    });

});

// ── Store users → super-admin routes (RequireSuperAdmin blocks) ───────────────

describe('RequireSuperAdmin — blocks tenant users from platform routes', function () {

    it('returns 403 when a regular admin tries to access the super-admin dashboard', function () {
        [$tenant, $admin] = prsTenantAdmin('sa-block');
        app(TenantContext::class)->set($tenant);

        $this->actingAs($admin)
            ->get(route('super-admin.dashboard'))
            ->assertStatus(403);

        app(TenantContext::class)->clear();
    });

    it('returns 403 when a regular admin tries to access the tenant list', function () {
        [$tenant, $admin] = prsTenantAdmin('sa-tenants');
        app(TenantContext::class)->set($tenant);

        $this->actingAs($admin)
            ->get(route('super-admin.tenants.index'))
            ->assertStatus(403);

        app(TenantContext::class)->clear();
    });

    it('returns 403 when a regular admin tries to access the plans page', function () {
        [$tenant, $admin] = prsTenantAdmin('sa-plans');
        app(TenantContext::class)->set($tenant);

        $this->actingAs($admin)
            ->get(route('super-admin.plans.index'))
            ->assertStatus(403);

        app(TenantContext::class)->clear();
    });

    it('redirects unauthenticated users away from super-admin routes', function () {
        $this->get(route('super-admin.dashboard'))
            ->assertRedirect();
    });

});

// ── Super-admin dashboard is reachable ────────────────────────────────────────

describe('Super-admin can reach platform-only routes', function () {

    it('returns 200 for the platform dashboard', function () {
        $sa = prsSuperAdmin();

        $this->actingAs($sa)
            ->get(route('super-admin.dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('super-admin/Dashboard'));
    });

    it('returns 200 for the platform tenant list', function () {
        $sa = prsSuperAdmin();

        $this->actingAs($sa)
            ->get(route('super-admin.tenants.index'))
            ->assertStatus(200);
    });

});
