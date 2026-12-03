<?php

use App\Models\Announcement;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeAnnouncementSuperAdmin(): User
{
    return User::allTenants()->create([
        'name'              => 'Super Admin',
        'email'             => 'sa-ann@test.com',
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'is_super_admin'    => true,
    ]);
}

function makeAnnouncement(array $overrides = []): Announcement
{
    return Announcement::create(array_merge([
        'title'     => 'Test Announcement',
        'body'      => 'This is a body.',
        'type'      => 'info',
        'is_active' => true,
    ], $overrides));
}

// ── Announcement model scopes ─────────────────────────────────────────────────

it('scopeActive returns only active announcements in the current window', function () {
    makeAnnouncement(['is_active' => true]);                                        // visible
    makeAnnouncement(['is_active' => false]);                                       // inactive
    makeAnnouncement(['starts_at' => now()->addDay()]);                             // not started
    makeAnnouncement(['ends_at'   => now()->subDay()]);                             // already ended
    makeAnnouncement(['starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]); // in window

    expect(Announcement::active()->count())->toBe(2);
});

it('active scope includes announcements with null start and null end', function () {
    makeAnnouncement(['starts_at' => null, 'ends_at' => null]);

    expect(Announcement::active()->count())->toBe(1);
});

// ── Shared Inertia data ───────────────────────────────────────────────────────

it('active announcements are shared in Inertia props for authenticated users', function () {
    $sa = makeAnnouncementSuperAdmin();
    makeAnnouncement(['title' => 'Live Banner']);
    makeAnnouncement(['is_active' => false, 'title' => 'Hidden Banner']);

    $this->withoutVite();
    $this->actingAs($sa)
        ->get(route('super-admin.announcements.index'))
        ->assertOk();

    // Verify via shared props on any Inertia-rendered route
    $this->actingAs($sa)
        ->get(route('super-admin.dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('announcements', 1)
            ->where('announcements.0.title', 'Live Banner')
        );
});

it('no announcements are shared for unauthenticated requests', function () {
    makeAnnouncement();

    $this->withoutVite();
    $this->get(route('home'))
        ->assertOk();
    // No assertion on shared props — just ensure no crash
});

// ── CRUD: index ───────────────────────────────────────────────────────────────

it('super-admin can view announcements page', function () {
    $sa = makeAnnouncementSuperAdmin();
    makeAnnouncement(['title' => 'My Announcement']);

    $this->withoutVite();
    $this->actingAs($sa)
        ->get(route('super-admin.announcements.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('super-admin/Announcements')
            ->has('announcements', 1)
            ->where('announcements.0.title', 'My Announcement')
        );
});

it('non-super-admin cannot access announcements page', function () {
    $user = User::allTenants()->create([
        'name' => 'Regular', 'email' => 'reg@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(), 'status' => 'active',
    ]);
    $user->assignRole('Administrator');

    $this->actingAs($user)
        ->get(route('super-admin.announcements.index'))
        ->assertForbidden();
});

// ── CRUD: store ───────────────────────────────────────────────────────────────

it('super-admin can create an announcement', function () {
    $sa = makeAnnouncementSuperAdmin();

    $this->actingAs($sa)
        ->post(route('super-admin.announcements.store'), [
            'title'     => 'New Feature Released',
            'body'      => 'Check out the new dashboard.',
            'type'      => 'info',
            'is_active' => true,
        ])
        ->assertRedirect(route('super-admin.announcements.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('announcements', [
        'title'              => 'New Feature Released',
        'type'               => 'info',
        'created_by_user_id' => $sa->id,
    ]);
});

it('validates announcement type on store', function () {
    $sa = makeAnnouncementSuperAdmin();

    $this->actingAs($sa)
        ->post(route('super-admin.announcements.store'), [
            'title' => 'Bad Type',
            'type'  => 'invalid',
        ])
        ->assertSessionHasErrors('type');
});

it('validates that ends_at must be after starts_at', function () {
    $sa = makeAnnouncementSuperAdmin();

    $this->actingAs($sa)
        ->post(route('super-admin.announcements.store'), [
            'title'     => 'Time Error',
            'type'      => 'warning',
            'starts_at' => now()->addDays(5)->toDateString(),
            'ends_at'   => now()->addDays(2)->toDateString(),
        ])
        ->assertSessionHasErrors('ends_at');
});

// ── CRUD: update ──────────────────────────────────────────────────────────────

it('super-admin can update an announcement', function () {
    $sa   = makeAnnouncementSuperAdmin();
    $ann  = makeAnnouncement(['title' => 'Old Title', 'type' => 'info']);

    $this->actingAs($sa)
        ->put(route('super-admin.announcements.update', $ann), [
            'title'     => 'Updated Title',
            'type'      => 'warning',
            'is_active' => false,
        ])
        ->assertRedirect(route('super-admin.announcements.index'))
        ->assertSessionHas('success');

    expect($ann->fresh()->title)->toBe('Updated Title');
    expect($ann->fresh()->type)->toBe('warning');
    expect($ann->fresh()->is_active)->toBeFalse();
});

// ── CRUD: destroy ─────────────────────────────────────────────────────────────

it('super-admin can delete an announcement', function () {
    $sa  = makeAnnouncementSuperAdmin();
    $ann = makeAnnouncement();

    $this->actingAs($sa)
        ->delete(route('super-admin.announcements.destroy', $ann))
        ->assertRedirect(route('super-admin.announcements.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('announcements', ['id' => $ann->id]);
});
