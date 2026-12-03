<?php

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeSuperAdminUser(): User
{
    // Super-admins have no tenant.
    $user = User::allTenants()->create([
        'name'              => 'Super Admin',
        'email'             => 'superadmin@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
    $user->assignRole('Administrator');
    return $user;
}

function makeRegularTenantWithAdmin(string $slug): array
{
    $tenant = Tenant::create(['name' => "Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    TenantDomain::create([
        'tenant_id' => $tenant->id, 'domain' => "{$slug}.pos1.ph",
        'type' => 'subdomain', 'is_primary' => true, 'verified_at' => now(),
    ]);

    app(TenantContext::class)->set($tenant);
    $admin = User::create([
        'name' => "Admin {$slug}", 'email' => "admin-{$slug}@test.com",
        'password' => bcrypt('password'), 'email_verified_at' => now(), 'status' => 'active',
    ]);
    $admin->assignRole('Administrator');
    app(TenantContext::class)->clear();

    return [$tenant, $admin];
}

// ── Middleware ────────────────────────────────────────────────────────────────

describe('RequireSuperAdmin middleware', function () {

    it('blocks regular users from super-admin routes', function () {
        [$tenant, $admin] = makeRegularTenantWithAdmin('block-test');
        app(TenantContext::class)->set($tenant);

        $this->actingAs($admin)
            ->get(route('super-admin.dashboard'))
            ->assertStatus(403);
    });

    it('allows super-admins to access super-admin routes', function () {
        $superAdmin = makeSuperAdminUser();

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('super-admin/Dashboard'));
    });

    it('blocks unauthenticated requests', function () {
        $this->get(route('super-admin.dashboard'))
            ->assertRedirect();
    });

});

// ── DashboardController ───────────────────────────────────────────────────────

describe('SuperAdmin DashboardController', function () {

    it('returns correct tenant count', function () {
        $superAdmin = makeSuperAdminUser();
        makeRegularTenantWithAdmin('stats-a');
        makeRegularTenantWithAdmin('stats-b');

        // 1 default tenant created by migration + 2 test tenants = 3 total
        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->component('super-admin/Dashboard')
                ->where('stats.total_tenants', 3)
            );
    });

});

// ── TenantController ──────────────────────────────────────────────────────────

describe('SuperAdmin TenantController', function () {

    it('lists all tenants regardless of current tenant context', function () {
        $superAdmin = makeSuperAdminUser();
        makeRegularTenantWithAdmin('list-a');
        makeRegularTenantWithAdmin('list-b');

        // 1 default tenant from migration + 2 test tenants = 3 total
        $this->actingAs($superAdmin)
            ->get(route('super-admin.tenants.index'))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('super-admin/Tenants')
                ->has('tenants.data', 3)
            );
    });

    it('shows a single tenant with usage stats', function () {
        $superAdmin = makeSuperAdminUser();
        [$tenant] = makeRegularTenantWithAdmin('show-t');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.tenants.show', $tenant->id))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('super-admin/TenantShow')
                ->where('tenant.id', $tenant->id)
                ->has('usage')
            );
    });

    it('changes tenant plan', function () {
        $superAdmin = makeSuperAdminUser();
        [$tenant]   = makeRegularTenantWithAdmin('plan-change');

        $newPlan = Plan::create([
            'code' => 'pro_sa', 'name' => 'Pro SA',
            'price_monthly' => 99900, 'price_yearly' => 999900,
            'max_products' => 500, 'max_users' => 10,
            'is_active' => true, 'sort_order' => 2,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.change-plan', $tenant->id), [
                'plan_id' => $newPlan->id,
                'reason'  => 'Upgrade requested',
            ])
            ->assertRedirect(route('super-admin.tenants.show', $tenant->id))
            ->assertSessionHas('success');

        expect($tenant->fresh()->plan_id)->toBe($newPlan->id);
    });

    it('suspends and reactivates a tenant', function () {
        $superAdmin = makeSuperAdminUser();
        [$tenant]   = makeRegularTenantWithAdmin('toggle-status');

        // Suspend.
        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.toggle-status', $tenant->id), ['reason' => 'Terms violation'])
            ->assertRedirect(route('super-admin.tenants.show', $tenant->id));

        expect($tenant->fresh()->status)->toBe('suspended');

        // Reactivate.
        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.toggle-status', $tenant->id), ['reason' => 'Issue resolved'])
            ->assertRedirect();

        expect($tenant->fresh()->status)->toBe('active');
    });

    it('filters tenants by search', function () {
        $superAdmin = makeSuperAdminUser();
        makeRegularTenantWithAdmin('alpha-search');
        makeRegularTenantWithAdmin('beta-search');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.tenants.index', ['search' => 'alpha']))
            ->assertInertia(fn ($page) => $page
                ->has('tenants.data', 1)
                ->where('tenants.data.0.slug', 'alpha-search')
            );
    });

});

// ── is_super_admin shared prop ────────────────────────────────────────────────

describe('HandleInertiaRequests — is_super_admin prop', function () {

    it('shares is_super_admin=true for super-admin users', function () {
        $superAdmin = makeSuperAdminUser();

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('auth.is_super_admin', true)
            );
    });

    it('shares is_super_admin=false for regular users', function () {
        [$tenant, $admin] = makeRegularTenantWithAdmin('flag-test');
        app(TenantContext::class)->set($tenant);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('auth.is_super_admin', false)
            );
    });

});
