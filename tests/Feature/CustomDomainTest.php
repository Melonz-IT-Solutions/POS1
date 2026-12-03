<?php

use App\Contracts\DnsResolverInterface;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\DomainVerificationService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function domainTenant(string $slug): Tenant
{
    $plan = Plan::firstOrCreate(['code' => 'pro_max_dom'], [
        'name' => 'Pro Max', 'price_monthly' => 199900, 'price_yearly' => 1999900,
        'max_products' => null, 'max_users' => null, 'is_active' => true, 'sort_order' => 3,
    ]);
    Feature::firstOrCreate(['key' => 'custom_domain'], ['name' => 'Custom Domain']);
    $plan->features()->syncWithoutDetaching(
        Feature::where('key', 'custom_domain')->pluck('id')
    );

    $tenant = Tenant::create([
        'name'    => "Store {$slug}",
        'slug'    => $slug,
        'status'  => 'active',
        'plan_id' => $plan->id,
    ]);

    TenantDomain::create([
        'tenant_id'   => $tenant->id,
        'domain'      => "{$slug}.pos1.ph",
        'type'        => 'subdomain',
        'is_primary'  => true,
        'verified_at' => now(),
    ]);

    return $tenant;
}

function domainAdmin(Tenant $tenant): User
{
    app(TenantContext::class)->set($tenant);
    $user = User::create([
        'name'              => "Admin {$tenant->slug}",
        'email'             => "admin-{$tenant->slug}@dom.test",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
    ]);
    $user->assignRole('Administrator');
    return $user;
}

// ── DomainVerificationService unit tests ─────────────────────────────────────

describe('DomainVerificationService', function () {

    it('generates a token and stores it on the domain', function () {
        $tenant = domainTenant('tok-test');
        $domain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain'    => 'pos.example.com',
            'type'      => 'custom',
            'is_primary'=> false,
        ]);

        $service = app(DomainVerificationService::class);
        $token   = $service->ensureToken($domain);

        expect($token)->toBeString()->toHaveLength(48);
        expect($domain->fresh()->verification_token)->toBe($token);
    });

    it('returns the same token on repeated calls', function () {
        $tenant = domainTenant('tok-idem');
        $domain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain'    => 'pos.idempotent.com',
            'type'      => 'custom',
            'is_primary'=> false,
        ]);

        $service = app(DomainVerificationService::class);
        $t1      = $service->ensureToken($domain);
        $t2      = $service->ensureToken($domain);

        expect($t1)->toBe($t2);
    });

    it('formats the TXT record host correctly', function () {
        $tenant = domainTenant('txt-host');
        $domain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain'    => 'checkout.mystore.ph',
            'type'      => 'custom',
        ]);

        $service = app(DomainVerificationService::class);
        expect($service->txtRecordHost($domain))->toBe('_pos1-verify.checkout.mystore.ph');
    });

    it('verifies when DNS TXT record matches', function () {
        $tenant = domainTenant('verify-ok');
        $domain = TenantDomain::create([
            'tenant_id'          => $tenant->id,
            'domain'             => 'ok.example.com',
            'type'               => 'custom',
            'verification_token' => 'known-token-abc',
        ]);

        // Fake DNS resolver returns the correct record.
        $fakeDns = new class implements DnsResolverInterface {
            public function getTxtRecords(string $host): array {
                return [['txt' => 'pos1-verify=known-token-abc']];
            }
        };
        app()->instance(DnsResolverInterface::class, $fakeDns);

        $service  = app(DomainVerificationService::class);
        $verified = $service->verify($domain);

        expect($verified)->toBeTrue();
        expect($domain->fresh()->verified_at)->not->toBeNull();
        expect($domain->fresh()->verification_checked_at)->not->toBeNull();
    });

    it('does not verify when TXT record is missing', function () {
        $tenant = domainTenant('verify-fail');
        $domain = TenantDomain::create([
            'tenant_id'          => $tenant->id,
            'domain'             => 'fail.example.com',
            'type'               => 'custom',
            'verification_token' => 'token-xyz',
        ]);

        // Fake DNS resolver returns empty.
        $fakeDns = new class implements DnsResolverInterface {
            public function getTxtRecords(string $host): array { return []; }
        };
        app()->instance(DnsResolverInterface::class, $fakeDns);

        $service  = app(DomainVerificationService::class);
        $verified = $service->verify($domain);

        expect($verified)->toBeFalse();
        expect($domain->fresh()->verified_at)->toBeNull();
        expect($domain->fresh()->verification_checked_at)->not->toBeNull();
    });

    it('does not verify when TXT record value does not match', function () {
        $tenant = domainTenant('verify-mismatch');
        $domain = TenantDomain::create([
            'tenant_id'          => $tenant->id,
            'domain'             => 'mismatch.example.com',
            'type'               => 'custom',
            'verification_token' => 'correct-token',
        ]);

        $fakeDns = new class implements DnsResolverInterface {
            public function getTxtRecords(string $host): array {
                return [['txt' => 'pos1-verify=WRONG-TOKEN']];
            }
        };
        app()->instance(DnsResolverInterface::class, $fakeDns);

        $verified = app(DomainVerificationService::class)->verify($domain);
        expect($verified)->toBeFalse();
    });

});

// ── DomainController HTTP tests ───────────────────────────────────────────────

describe('DomainController — store', function () {

    it('adds a custom domain and shows TXT instructions', function () {
        $tenant = domainTenant('add-dom');
        $user   = domainAdmin($tenant);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->post(route('admin.domains.store'), ['domain' => 'store.newdomain.com'])
            ->assertRedirect(route('admin.domains.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tenant_domains', [
            'tenant_id' => $tenant->id,
            'domain'    => 'store.newdomain.com',
            'type'      => 'custom',
        ]);
    });

    it('rejects a platform subdomain', function () {
        $tenant = domainTenant('rej-plat');
        $user   = domainAdmin($tenant);
        app(TenantContext::class)->set($tenant);

        $this->actingAs($user)
            ->post(route('admin.domains.store'), ['domain' => 'evil.pos1.ph'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('tenant_domains', [
            'domain' => 'evil.pos1.ph',
            'type'   => 'custom',
        ]);
    });

    it('rejects a domain already claimed by another tenant', function () {
        $tenantA = domainTenant('claim-a');
        $tenantB = domainTenant('claim-b');

        // Tenant A already has this domain.
        TenantDomain::create([
            'tenant_id'   => $tenantA->id,
            'domain'      => 'shared.example.com',
            'type'        => 'custom',
            'verified_at' => now(),
        ]);

        $userB = domainAdmin($tenantB);
        app(TenantContext::class)->set($tenantB);

        $this->actingAs($userB)
            ->post(route('admin.domains.store'), ['domain' => 'shared.example.com'])
            ->assertSessionHasErrors('domain');
    });

});

describe('DomainController — verify', function () {

    it('verifies the domain when DNS check passes', function () {
        $tenant = domainTenant('http-verify');
        $user   = domainAdmin($tenant);
        app(TenantContext::class)->set($tenant);

        $domain = TenantDomain::create([
            'tenant_id'          => $tenant->id,
            'domain'             => 'http.example.com',
            'type'               => 'custom',
            'verification_token' => 'http-token-999',
        ]);

        $fakeDns = new class implements DnsResolverInterface {
            public function getTxtRecords(string $host): array {
                return [['txt' => 'pos1-verify=http-token-999']];
            }
        };
        app()->instance(DnsResolverInterface::class, $fakeDns);

        $this->actingAs($user)
            ->post(route('admin.domains.verify', $domain->id))
            ->assertRedirect(route('admin.domains.index'))
            ->assertSessionHas('success');

        expect($domain->fresh()->verified_at)->not->toBeNull();
        expect($domain->fresh()->ssl_status)->toBe('pending');
    });

});

describe('DomainController — isolation', function () {

    it('prevents tenant B from verifying tenant A\'s domain', function () {
        $tenantA = domainTenant('iso-a-dom');
        $tenantB = domainTenant('iso-b-dom');

        $domainA = TenantDomain::create([
            'tenant_id' => $tenantA->id,
            'domain'    => 'private.a.com',
            'type'      => 'custom',
        ]);

        $userB = domainAdmin($tenantB);
        app(TenantContext::class)->set($tenantB);

        $this->actingAs($userB)
            ->post(route('admin.domains.verify', $domainA->id))
            ->assertStatus(404);
    });

    it('prevents tenant B from deleting tenant A\'s domain', function () {
        $tenantA = domainTenant('del-a-dom');
        $tenantB = domainTenant('del-b-dom');

        $domainA = TenantDomain::create([
            'tenant_id' => $tenantA->id,
            'domain'    => 'delete.a.com',
            'type'      => 'custom',
        ]);

        $userB = domainAdmin($tenantB);
        app(TenantContext::class)->set($tenantB);

        $this->actingAs($userB)
            ->delete(route('admin.domains.destroy', $domainA->id))
            ->assertStatus(404);

        $this->assertDatabaseHas('tenant_domains', ['id' => $domainA->id]);
    });

});

describe('DomainController — set primary & destroy', function () {

    it('sets a verified domain as primary', function () {
        $tenant = domainTenant('primary-dom');
        $user   = domainAdmin($tenant);
        app(TenantContext::class)->set($tenant);

        $domain = TenantDomain::create([
            'tenant_id'   => $tenant->id,
            'domain'      => 'primary.example.com',
            'type'        => 'custom',
            'verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('admin.domains.set-primary', $domain->id))
            ->assertRedirect(route('admin.domains.index'))
            ->assertSessionHas('success');

        expect($domain->fresh()->is_primary)->toBeTrue();

        // Old primary (subdomain) should be cleared.
        $subDomain = TenantDomain::where('tenant_id', $tenant->id)->where('type', 'subdomain')->first();
        expect($subDomain->is_primary)->toBeFalse();
    });

    it('deletes a non-primary custom domain', function () {
        $tenant = domainTenant('del-dom');
        $user   = domainAdmin($tenant);
        app(TenantContext::class)->set($tenant);

        $domain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain'    => 'removeme.example.com',
            'type'      => 'custom',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.domains.destroy', $domain->id))
            ->assertRedirect(route('admin.domains.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tenant_domains', ['id' => $domain->id]);
    });

    it('refuses to delete the primary domain', function () {
        $tenant = domainTenant('del-primary');
        $user   = domainAdmin($tenant);
        app(TenantContext::class)->set($tenant);

        $domain = TenantDomain::create([
            'tenant_id'   => $tenant->id,
            'domain'      => 'myprimary.example.com',
            'type'        => 'custom',
            'is_primary'  => true,
            'verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->delete(route('admin.domains.destroy', $domain->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tenant_domains', ['id' => $domain->id]);
    });

});
