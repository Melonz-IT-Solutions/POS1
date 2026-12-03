<?php

use App\Mail\InviteUserMail;
use App\Models\TeamInvitation;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeInviteTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Invite Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-inv-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    return ['tenant' => $tenant, 'admin' => $admin];
}

// ── Send invitation ───────────────────────────────────────────────────────────

it('admin can send an invitation and email is queued', function () {
    $this->withoutVite();
    Mail::fake();

    ['admin' => $admin] = makeInviteTenant('inv-send');

    $this->actingAs($admin)
        ->post(route('admin.invitations.store'), [
            'email' => 'newstaff@example.com',
            'role'  => 'Cashier',
        ])
        ->assertRedirect();

    expect(TeamInvitation::where('email', 'newstaff@example.com')->exists())->toBeTrue();

    Mail::assertQueued(InviteUserMail::class, fn ($m) =>
        $m->hasTo('newstaff@example.com')
    );
});

it('cashier cannot send invitations', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeInviteTenant('inv-cashier');

    $cashier = User::create([
        'name' => 'Cashier', 'email' => 'cashier-inv@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)
        ->post(route('admin.invitations.store'), ['email' => 'x@x.com', 'role' => 'Cashier'])
        ->assertForbidden();
});

it('cannot invite an email that already belongs to a user', function () {
    $this->withoutVite();
    Mail::fake();

    ['admin' => $admin, 'tenant' => $tenant] = makeInviteTenant('inv-dup-user');

    $existing = User::create([
        'name' => 'Existing', 'email' => 'existing@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $tenant->id,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.invitations.store'), ['email' => 'existing@test.com', 'role' => 'Cashier'])
        ->assertRedirect();

    Mail::assertNotQueued(InviteUserMail::class);
});

it('resending refreshes the token and re-queues email', function () {
    $this->withoutVite();
    Mail::fake();

    ['admin' => $admin, 'tenant' => $tenant] = makeInviteTenant('inv-resend');

    $inv = TeamInvitation::create([
        'tenant_id'  => $tenant->id,
        'email'      => 'resend@test.com',
        'role'       => 'Manager',
        'token'      => TeamInvitation::generateToken(),
        'expires_at' => now()->addDays(7),
    ]);
    $oldToken = $inv->token;

    $this->actingAs($admin)
        ->post(route('admin.invitations.resend', $inv))
        ->assertRedirect();

    expect($inv->fresh()->token)->not->toBe($oldToken);
    Mail::assertQueued(InviteUserMail::class, fn ($m) => $m->hasTo('resend@test.com'));
});

it('admin can revoke an invitation', function () {
    $this->withoutVite();

    ['admin' => $admin, 'tenant' => $tenant] = makeInviteTenant('inv-revoke');

    $inv = TeamInvitation::create([
        'tenant_id'  => $tenant->id,
        'email'      => 'revoke@test.com',
        'role'       => 'Cashier',
        'token'      => TeamInvitation::generateToken(),
        'expires_at' => now()->addDays(7),
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.invitations.destroy', $inv))
        ->assertRedirect();

    expect(TeamInvitation::find($inv->id))->toBeNull();
});

// ── Accept invitation ─────────────────────────────────────────────────────────

it('show page renders for a valid token', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeInviteTenant('inv-show');

    $inv = TeamInvitation::create([
        'tenant_id'  => $tenant->id,
        'email'      => 'show@test.com',
        'role'       => 'Cashier',
        'token'      => 'valid-token-abc',
        'expires_at' => now()->addDays(7),
    ]);

    $this->get(route('invitations.show', 'valid-token-abc'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('invitations/Accept'));
});

it('accepting creates a user with the invited role', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeInviteTenant('inv-accept');

    $inv = TeamInvitation::create([
        'tenant_id'  => $tenant->id,
        'email'      => 'newuser@test.com',
        'role'       => 'Manager',
        'token'      => 'accept-token-xyz',
        'expires_at' => now()->addDays(7),
    ]);

    $this->post(route('invitations.accept', 'accept-token-xyz'), [
        'name'                  => 'New User',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('dashboard'));

    $user = User::where('email', 'newuser@test.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->hasRole('Manager'))->toBeTrue()
        ->and($inv->fresh()->accepted_at)->not->toBeNull();
});

it('expired token is rejected with redirect', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeInviteTenant('inv-expired');

    TeamInvitation::create([
        'tenant_id'  => $tenant->id,
        'email'      => 'expired@test.com',
        'role'       => 'Cashier',
        'token'      => 'expired-token-123',
        'expires_at' => now()->subDay(),
    ]);

    $this->get(route('invitations.show', 'expired-token-123'))
        ->assertRedirect(route('login'));
});

it('already-accepted token redirects to login', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeInviteTenant('inv-already');

    TeamInvitation::create([
        'tenant_id'   => $tenant->id,
        'email'       => 'done@test.com',
        'role'        => 'Cashier',
        'token'       => 'already-token-456',
        'expires_at'  => now()->addDays(7),
        'accepted_at' => now()->subHour(),
    ]);

    $this->get(route('invitations.show', 'already-token-456'))
        ->assertRedirect(route('login'));
});
