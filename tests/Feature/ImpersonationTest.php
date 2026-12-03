<?php

use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeSuperAdmin(): User
{
    $user = User::allTenants()->create([
        'name'              => 'Super Admin',
        'email'             => 'sa@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
    $user->assignRole('Administrator');
    return $user;
}

function makeImpersonationTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    TenantDomain::create([
        'tenant_id'  => $tenant->id, 'domain' => "{$slug}.pos1.ph",
        'type'       => 'subdomain', 'is_primary' => true, 'verified_at' => now(),
    ]);

    app(TenantContext::class)->set($tenant);
    $owner = User::create([
        'name'              => "Owner {$slug}",
        'email'             => "owner-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
    ]);
    $owner->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $owner->id]);
    app(TenantContext::class)->clear();

    return [$tenant->fresh(['owner']), $owner];
}

// ── Start impersonation ───────────────────────────────────────────────────────

describe('ImpersonateController — start', function () {

    it('allows a super-admin to impersonate a tenant owner', function () {
        $superAdmin = makeSuperAdmin();
        [$tenant, $owner] = makeImpersonationTenant('imp-start');

        $response = $this->actingAs($superAdmin)
            ->post(route('super-admin.impersonate.start', $tenant->id), ['reason' => 'Investigating support ticket']);

        $response->assertRedirect(route('dashboard'));

        // Session was migrated, but the impersonating key was stored before migration.
        // Verify the redirect has the info flash message set.
        $response->assertSessionHas('info');
    });

    it('blocks non-super-admins from starting impersonation', function () {
        [$tenantA, $adminA] = makeImpersonationTenant('imp-block');
        [$tenantB]          = makeImpersonationTenant('imp-target');

        app(TenantContext::class)->set($tenantA);

        $this->actingAs($adminA)
            ->post(route('super-admin.impersonate.start', $tenantB->id))
            ->assertStatus(403);
    });

    it('rejects impersonation when tenant has no owner', function () {
        $superAdmin = makeSuperAdmin();
        $tenant = Tenant::create(['name' => 'Ownerless', 'slug' => 'ownerless', 'status' => 'active']);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.impersonate.start', $tenant->id), ['reason' => 'Support check'])
            ->assertRedirect()
            ->assertSessionHas('error');
    });

    it('blocks a non-super-admin from the impersonate route even with an active session', function () {
        $superAdmin = makeSuperAdmin();
        [$tenantA, $ownerA] = makeImpersonationTenant('imp-nest-a');
        [$tenantB]          = makeImpersonationTenant('imp-nest-b');

        // During impersonation ownerA is authenticated but NOT a super-admin.
        // The route is behind super-admin middleware → 403 regardless of session.
        $this->actingAs($ownerA)
            ->withSession(['impersonating' => [
                'original_id'          => $superAdmin->id,
                'original_name'        => $superAdmin->name,
                'tenant_id'            => $tenantA->id,
                'tenant_name'          => $tenantA->name,
                'impersonation_log_id' => null,
                'expires_at'           => time() + 3600,
            ]])
            ->post(route('super-admin.impersonate.start', $tenantB->id))
            ->assertStatus(403);
    });

});

// ── Stop impersonation ────────────────────────────────────────────────────────

describe('ImpersonateController — stop', function () {

    it('restores the original super-admin after stopping', function () {
        $superAdmin = makeSuperAdmin();
        [$tenant, $owner] = makeImpersonationTenant('imp-stop');

        // Start impersonation.
        $this->actingAs($superAdmin)
            ->post(route('super-admin.impersonate.start', $tenant->id), ['reason' => 'Support check']);

        expect(Auth::id())->toBe($owner->id);

        // Stop impersonation.
        $response = $this->actingAs($owner)
            ->withSession(['impersonating' => [
                'original_id'          => $superAdmin->id,
                'original_name'        => $superAdmin->name,
                'tenant_id'            => $tenant->id,
                'tenant_name'          => $tenant->name,
                'impersonation_log_id' => null,
                'expires_at'           => time() + 3600,
            ]])
            ->post(route('impersonate.stop'));

        $response->assertRedirect(route('super-admin.dashboard'));
        // Session no longer carries impersonation data after stop.
        $response->assertSessionMissing('impersonating');
    });

    it('redirects gracefully if no impersonation is active', function () {
        $superAdmin = makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('impersonate.stop'))
            ->assertRedirect(route('dashboard'));
    });

});

// ── Shared prop ───────────────────────────────────────────────────────────────

describe('HandleInertiaRequests — impersonating prop', function () {

    it('shares impersonating data during an active session', function () {
        [$tenant, $owner] = makeImpersonationTenant('imp-prop');

        $this->actingAs($owner)
            ->withSession(['impersonating' => [
                'original_id'          => 999,
                'original_name'        => 'The Super Admin',
                'tenant_id'            => $tenant->id,
                'tenant_name'          => $tenant->name,
                'impersonation_log_id' => null,
                'expires_at'           => time() + 3600,
            ]])
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('impersonating.original_name', 'The Super Admin')
                ->where('impersonating.tenant_name', $tenant->name)
            );
    });

    it('shares impersonating=null when no session is active', function () {
        $superAdmin = makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('impersonating', null)
            );
    });

});
