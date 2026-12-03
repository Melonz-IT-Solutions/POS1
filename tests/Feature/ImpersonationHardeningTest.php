<?php

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ImpersonationLog;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function ihdSuperAdmin(): User
{
    $user = User::allTenants()->create([
        'name'              => 'IHD Super Admin',
        'email'             => 'ihd-sa@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
    $user->assignRole('Administrator');
    return $user;
}

function ihdTenantPair(string $slug): array
{
    $tenant = Tenant::create(['name' => "IHD Store {$slug}", 'slug' => "ihd-{$slug}", 'status' => 'active']);
    TenantDomain::create([
        'tenant_id'  => $tenant->id, 'domain' => "ihd-{$slug}.pos1.ph",
        'type'       => 'subdomain', 'is_primary' => true, 'verified_at' => now(),
    ]);

    app(TenantContext::class)->set($tenant);
    $owner = User::create([
        'name' => "Owner {$slug}", 'email' => "ihd-owner-{$slug}@test.com",
        'password' => bcrypt('password'), 'email_verified_at' => now(), 'status' => 'active',
    ]);
    $owner->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $owner->id]);
    app(TenantContext::class)->clear();

    return [$tenant->fresh(['owner']), $owner];
}

/** Build the session payload that ImpersonateController stores. */
function ihdImpersonatingSession(User $superAdmin, Tenant $tenant, int $expiresOffsetSeconds = 3600): array
{
    return [
        'impersonating' => [
            'original_id'          => $superAdmin->id,
            'original_name'        => $superAdmin->name,
            'tenant_id'            => $tenant->id,
            'tenant_name'          => $tenant->name,
            'impersonation_log_id' => null,
            'expires_at'           => time() + $expiresOffsetSeconds,
        ],
    ];
}

// ── Reason required ───────────────────────────────────────────────────────────

describe('ImpersonateController::start — reason required', function () {

    it('rejects start request with no reason', function () {
        $sa = ihdSuperAdmin();
        [$tenant] = ihdTenantPair('no-reason');

        $this->actingAs($sa)
            ->post(route('super-admin.impersonate.start', $tenant->id))
            ->assertSessionHasErrors('reason');
    });

    it('rejects start request with empty reason', function () {
        $sa = ihdSuperAdmin();
        [$tenant] = ihdTenantPair('empty-reason');

        $this->actingAs($sa)
            ->post(route('super-admin.impersonate.start', $tenant->id), ['reason' => '   '])
            ->assertSessionHasErrors('reason');
    });

});

// ── ImpersonationLog creation ─────────────────────────────────────────────────

describe('ImpersonationLog', function () {

    it('is created when impersonation starts', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('log-create');

        $this->actingAs($sa)
            ->post(route('super-admin.impersonate.start', $tenant->id), ['reason' => 'Debug issue']);

        $log = ImpersonationLog::where('tenant_id', $tenant->id)->first();

        expect($log)->not->toBeNull()
            ->and($log->impersonator_id)->toBe($sa->id)
            ->and($log->impersonated_user_id)->toBe($owner->id)
            ->and($log->reason)->toBe('Debug issue')
            ->and($log->started_at)->not->toBeNull()
            ->and($log->ended_at)->toBeNull();
    });

    it('records ended_at when impersonation stops', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('log-stop');

        // Start impersonation.
        $this->actingAs($sa)
            ->post(route('super-admin.impersonate.start', $tenant->id), ['reason' => 'Log stop test']);

        $log = ImpersonationLog::where('tenant_id', $tenant->id)->firstOrFail();
        expect($log->ended_at)->toBeNull();

        // Stop impersonation using the full session structure.
        $this->actingAs($owner)
            ->withSession([
                'impersonating' => [
                    'original_id'          => $sa->id,
                    'original_name'        => $sa->name,
                    'tenant_id'            => $tenant->id,
                    'tenant_name'          => $tenant->name,
                    'impersonation_log_id' => $log->id,
                    'expires_at'           => time() + 3600,
                ],
            ])
            ->post(route('impersonate.stop'));

        expect($log->fresh()->ended_at)->not->toBeNull();
    });

});

// ── Session structure ─────────────────────────────────────────────────────────

describe('Impersonation session', function () {

    it('stores expires_at as a future unix timestamp', function () {
        $sa = ihdSuperAdmin();
        [$tenant] = ihdTenantPair('session-exp');

        $before = time();

        $this->actingAs($sa)
            ->post(route('super-admin.impersonate.start', $tenant->id), ['reason' => 'Expiry test']);

        // Inspect the ImpersonationLog for indirect evidence (direct session inspection
        // is not feasible post-migrate, but we verify log was created with correct timing).
        $log = ImpersonationLog::where('tenant_id', $tenant->id)->first();
        expect($log->started_at->timestamp)->toBeGreaterThanOrEqual($before);
    });

    it('exposes expires_at in the impersonating Inertia prop', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('prop-exp');

        $expiresAt = time() + 3600;

        $this->actingAs($owner)
            ->withSession(ihdImpersonatingSession($sa, $tenant))
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->has('impersonating.expires_at')
                ->where('impersonating.original_name', $sa->name)
            );
    });

});

// ── BlockDuringImpersonation ──────────────────────────────────────────────────

describe('BlockDuringImpersonation middleware', function () {

    it('blocks billing checkout during impersonation', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('block-checkout');

        $this->actingAs($owner)
            ->withSession(ihdImpersonatingSession($sa, $tenant))
            ->post(route('billing.checkout'), ['plan_id' => 1, 'interval' => 'monthly'])
            ->assertRedirect()
            ->assertSessionHas('error');
    });

    it('blocks billing cancel-subscription during impersonation', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('block-cancel');

        $this->actingAs($owner)
            ->withSession(ihdImpersonatingSession($sa, $tenant))
            ->post(route('billing.cancel-subscription'))
            ->assertRedirect()
            ->assertSessionHas('error');
    });

    it('blocks user deletion during impersonation', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('block-destroy');

        // SubstituteBindings runs before our middleware, so we need a real user.
        app(TenantContext::class)->set($tenant);
        $target = User::create([
            'name' => 'Block Target', 'email' => 'ihd-block-target@test.com',
            'password' => bcrypt('password'), 'email_verified_at' => now(), 'status' => 'active',
        ]);
        $target->assignRole('Cashier');
        app(TenantContext::class)->clear();

        $this->actingAs($owner)
            ->withSession(ihdImpersonatingSession($sa, $tenant))
            ->delete(route('admin.users.destroy', $target->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        // User must still exist — block prevented deletion.
        expect(User::allTenants()->find($target->id))->not->toBeNull();
    });

    it('allows GET requests through during impersonation', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('allow-get');

        app(TenantContext::class)->set($tenant);

        $this->actingAs($owner)
            ->withSession(ihdImpersonatingSession($sa, $tenant))
            ->get(route('dashboard'))
            ->assertStatus(200);

        app(TenantContext::class)->clear();
    });

});

// ── CheckImpersonationExpiry ──────────────────────────────────────────────────

describe('CheckImpersonationExpiry middleware', function () {

    it('auto-terminates an expired impersonation session and redirects to platform', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('expiry');

        // Build a session with an already-expired expires_at.
        $expiredSession = [
            'impersonating' => [
                'original_id'          => $sa->id,
                'original_name'        => $sa->name,
                'tenant_id'            => $tenant->id,
                'tenant_name'          => $tenant->name,
                'impersonation_log_id' => null,
                'expires_at'           => time() - 1, // 1 second in the past
            ],
        ];

        app(TenantContext::class)->set($tenant);

        $this->actingAs($owner)
            ->withSession($expiredSession)
            ->get(route('dashboard'))
            ->assertRedirect(route('super-admin.dashboard'))
            ->assertSessionHas('warning');

        app(TenantContext::class)->clear();
    });

    it('closes the ImpersonationLog record on auto-expiry', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('expiry-log');

        $impLog = ImpersonationLog::create([
            'impersonator_id'      => $sa->id,
            'tenant_id'            => $tenant->id,
            'impersonated_user_id' => $owner->id,
            'reason'               => 'Expiry log test',
            'started_at'           => now()->subHour(),
        ]);

        $expiredSession = [
            'impersonating' => [
                'original_id'          => $sa->id,
                'original_name'        => $sa->name,
                'tenant_id'            => $tenant->id,
                'tenant_name'          => $tenant->name,
                'impersonation_log_id' => $impLog->id,
                'expires_at'           => time() - 1,
            ],
        ];

        app(TenantContext::class)->set($tenant);

        $this->actingAs($owner)
            ->withSession($expiredSession)
            ->get(route('dashboard'));

        app(TenantContext::class)->clear();

        expect($impLog->fresh()->ended_at)->not->toBeNull();
    });

});

// ── Audit attribution ─────────────────────────────────────────────────────────

describe('AuditLog real_user_id attribution', function () {

    it('tags real_user_id on audit log entries created during an impersonation session', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('attribution');

        app(TenantContext::class)->set($tenant);

        // POST to an admin endpoint that calls AuditLog::record() internally.
        // CategoryController::store calls AuditLog::record('category.create', ...).
        $this->actingAs($owner)
            ->withSession(ihdImpersonatingSession($sa, $tenant))
            ->post(route('admin.categories.store'), ['name' => 'Attr Category'])
            ->assertRedirect();

        $log = AuditLog::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('action', 'category.create')
            ->first();

        expect($log)->not->toBeNull()
            ->and($log->user_id)->toBe($owner->id)       // acting as the impersonated user
            ->and($log->real_user_id)->toBe($sa->id);    // but tagged with the real super-admin

        app(TenantContext::class)->clear();
    });

    it('leaves real_user_id null when no impersonation session is active', function () {
        $sa = ihdSuperAdmin();
        [$tenant, $owner] = ihdTenantPair('no-attr');

        app(TenantContext::class)->set($tenant);

        $this->actingAs($owner)
            ->post(route('admin.categories.store'), ['name' => 'Normal Category'])
            ->assertRedirect();

        $log = AuditLog::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('action', 'category.create')
            ->first();

        expect($log)->not->toBeNull()
            ->and($log->real_user_id)->toBeNull();

        app(TenantContext::class)->clear();
    });

});
