<?php

use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\TenantNote;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function tdSuperAdmin(): User
{
    $user = User::allTenants()->create([
        'name'              => 'Platform SA',
        'email'             => 'td-sa@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
    $user->assignRole('Administrator');
    return $user;
}

function tdTenantPair(string $slug): array
{
    $tenant = Tenant::create(['name' => "TD Store {$slug}", 'slug' => "td-{$slug}", 'status' => 'active']);
    TenantDomain::create([
        'tenant_id'  => $tenant->id, 'domain' => "td-{$slug}.pos1.ph",
        'type'       => 'subdomain', 'is_primary' => true, 'verified_at' => now(),
    ]);

    app(TenantContext::class)->set($tenant);
    $owner = User::create([
        'name' => "Owner {$slug}", 'email' => "td-owner-{$slug}@test.com",
        'password' => bcrypt('password'), 'email_verified_at' => now(), 'status' => 'active',
    ]);
    $owner->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $owner->id]);
    app(TenantContext::class)->clear();

    return [$tenant->fresh(), $owner];
}

function tdPlan(string $code): Plan
{
    return Plan::create([
        'code' => $code, 'name' => strtoupper($code),
        'price_monthly' => 94900, 'price_yearly' => 949900,
        'max_products' => 1000, 'max_users' => 10,
        'is_active' => true, 'sort_order' => 99,
    ]);
}

// ── TenantController show — includes notes ────────────────────────────────────

describe('TenantController::show', function () {

    it('includes notes in the page props', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('show-notes');

        TenantNote::create([
            'tenant_id'         => $tenant->id,
            'platform_admin_id' => $sa->id,
            'body'              => 'Internal note body',
        ]);

        $this->actingAs($sa)
            ->get(route('super-admin.tenants.show', $tenant->id))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('super-admin/TenantShow')
                ->has('notes', 1)
                ->where('notes.0.body', 'Internal note body')
            );
    });

});

// ── changePlan ────────────────────────────────────────────────────────────────

describe('TenantController::changePlan', function () {

    it('requires a reason', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('plan-reason');
        $plan = tdPlan('plan-reason-code');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.change-plan', $tenant->id), ['plan_id' => $plan->id])
            ->assertSessionHasErrors('reason');
    });

    it('writes an audit log entry with reason', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('plan-audit');
        $plan = tdPlan('plan-audit-code');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.change-plan', $tenant->id), [
                'plan_id' => $plan->id,
                'reason'  => 'Customer requested upgrade',
            ])
            ->assertRedirect();

        $log = AuditLog::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('action', 'platform.plan_changed')
            ->first();

        expect($log)->not->toBeNull()
            ->and($log->new_values['reason'])->toBe('Customer requested upgrade')
            ->and($log->new_values['plan'])->toBe($plan->name);
    });

});

// ── toggleStatus ──────────────────────────────────────────────────────────────

describe('TenantController::toggleStatus', function () {

    it('requires a reason', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('toggle-reason');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.toggle-status', $tenant->id))
            ->assertSessionHasErrors('reason');
    });

    it('writes an audit log entry with reason and old/new status', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('toggle-audit');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.toggle-status', $tenant->id), [
                'reason' => 'Non-payment',
            ])
            ->assertRedirect();

        $log = AuditLog::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('action', 'platform.status_changed')
            ->first();

        expect($log)->not->toBeNull()
            ->and($log->old_values['status'])->toBe('active')
            ->and($log->new_values['status'])->toBe('suspended')
            ->and($log->new_values['reason'])->toBe('Non-payment');
    });

});

// ── extendTrial ───────────────────────────────────────────────────────────────

describe('TenantController::extendTrial', function () {

    it('extends trial from the current future end date', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('trial-ext');

        $futureEnd = now()->addDays(10);
        $tenant->update(['trial_ends_at' => $futureEnd]);

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.extend-trial', $tenant->id), [
                'days'   => 5,
                'reason' => 'Grace period',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $newEnd = $tenant->fresh()->trial_ends_at;
        expect($newEnd->toDateString())->toBe($futureEnd->copy()->addDays(5)->toDateString());
    });

    it('extends trial from today when trial has already expired', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('trial-ext-exp');

        $tenant->update(['trial_ends_at' => now()->subDay()]);

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.extend-trial', $tenant->id), [
                'days'   => 7,
                'reason' => 'Second chance',
            ])
            ->assertRedirect();

        $newEnd = $tenant->fresh()->trial_ends_at;
        expect($newEnd->isFuture())->toBeTrue()
            ->and($newEnd->toDateString())->toBe(now()->addDays(7)->toDateString());
    });

    it('validates days (1–365) and reason are required', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('trial-valid');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.extend-trial', $tenant->id), [])
            ->assertSessionHasErrors(['days', 'reason']);

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.extend-trial', $tenant->id), ['days' => 400, 'reason' => 'x'])
            ->assertSessionHasErrors('days');
    });

    it('writes an audit log entry', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('trial-log');
        $tenant->update(['trial_ends_at' => now()->addDays(3)]);

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.extend-trial', $tenant->id), [
                'days'   => 14,
                'reason' => 'Sales extended trial',
            ]);

        $log = AuditLog::allTenants()
            ->where('tenant_id', $tenant->id)
            ->where('action', 'platform.trial_extended')
            ->first();

        expect($log)->not->toBeNull()
            ->and($log->new_values['days'])->toBe(14)
            ->and($log->new_values['reason'])->toBe('Sales extended trial');
    });

});

// ── compMonths ────────────────────────────────────────────────────────────────

describe('TenantController::compMonths', function () {

    it('extends current_period_end on an active subscription', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('comp-sub');
        $plan = tdPlan('comp-plan');

        // Create an active subscription for this tenant.
        app(TenantContext::class)->set($tenant);
        $periodEnd = now()->addMonth();
        $sub = Subscription::create([
            'tenant_id'            => $tenant->id,
            'plan_id'              => $plan->id,
            'status'               => 'active',
            'interval'             => 'monthly',
            'current_period_start' => now(),
            'current_period_end'   => $periodEnd,
        ]);
        app(TenantContext::class)->clear();

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.comp-months', $tenant->id), [
                'months' => 2,
                'reason' => 'Referral reward',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $newEnd = $sub->fresh()->current_period_end;
        expect($newEnd->toDateString())->toBe($periodEnd->copy()->addMonths(2)->toDateString());
    });

    it('falls back to extending trial when no active subscription exists', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('comp-trial');

        $trialEnd = now()->addDays(5);
        $tenant->update(['trial_ends_at' => $trialEnd]);

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.comp-months', $tenant->id), [
                'months' => 1,
                'reason' => 'Onboarding delay',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $newTrial = $tenant->fresh()->trial_ends_at;
        expect($newTrial->toDateString())->toBe($trialEnd->copy()->addMonth()->toDateString());
    });

    it('validates months (1–24) and reason are required', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('comp-valid');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.comp-months', $tenant->id), [])
            ->assertSessionHasErrors(['months', 'reason']);

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.comp-months', $tenant->id), ['months' => 25, 'reason' => 'x'])
            ->assertSessionHasErrors('months');
    });

});

// ── Notes ─────────────────────────────────────────────────────────────────────

describe('TenantController notes', function () {

    it('creates a TenantNote record', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('note-create');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.notes.store', $tenant->id), [
                'body' => 'Customer called about billing issue.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $note = TenantNote::where('tenant_id', $tenant->id)->first();
        expect($note)->not->toBeNull()
            ->and($note->body)->toBe('Customer called about billing issue.')
            ->and($note->platform_admin_id)->toBe($sa->id);
    });

    it('requires a non-empty body', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('note-valid');

        $this->actingAs($sa)
            ->post(route('super-admin.tenants.notes.store', $tenant->id), ['body' => ''])
            ->assertSessionHasErrors('body');
    });

    it('deletes a TenantNote', function () {
        $sa = tdSuperAdmin();
        [$tenant] = tdTenantPair('note-delete');

        $note = TenantNote::create([
            'tenant_id'         => $tenant->id,
            'platform_admin_id' => $sa->id,
            'body'              => 'To be deleted',
        ]);

        $this->actingAs($sa)
            ->delete(route('super-admin.tenants.notes.destroy', [$tenant->id, $note->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        expect(TenantNote::find($note->id))->toBeNull();
    });

    it('returns 404 when deleting a note belonging to a different tenant', function () {
        $sa = tdSuperAdmin();
        [$tenantA] = tdTenantPair('note-404-a');
        [$tenantB] = tdTenantPair('note-404-b');

        $noteB = TenantNote::create([
            'tenant_id'         => $tenantB->id,
            'platform_admin_id' => $sa->id,
            'body'              => 'Note from tenant B',
        ]);

        // Try to delete tenantB's note via tenantA's URL.
        $this->actingAs($sa)
            ->delete(route('super-admin.tenants.notes.destroy', [$tenantA->id, $noteB->id]))
            ->assertStatus(404);
    });

});
