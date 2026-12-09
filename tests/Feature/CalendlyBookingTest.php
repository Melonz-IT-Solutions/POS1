<?php

use App\Models\CalendlyBooking;
use App\Models\User;
use App\Services\CalendlyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeCalendlySuperAdmin(): User
{
    return User::factory()->create([
        'is_super_admin' => true,
        'email_verified_at' => now(),
    ]);
}

function makeCalendlyBooking(array $attrs = []): CalendlyBooking
{
    // Use a unique suffix derived from the invitee URI override (or a random one).
    $inviteeUri  = $attrs['calendly_invitee_uri'] ?? ('inv-' . uniqid());
    $suffix      = basename($inviteeUri);
    $eventUri    = $attrs['calendly_event_uri'] ?? "https://api.calendly.com/scheduled_events/EVT-{$suffix}";

    return CalendlyBooking::create(array_merge([
        'invitee_name'         => 'Juan Dela Cruz',
        'invitee_email'        => 'juan@example.com',
        'event_type_name'      => 'Free Trial',
        'starts_at'            => Carbon::parse('2026-12-20 09:00:00'),
        'ends_at'              => Carbon::parse('2026-12-20 10:00:00'),
        'status'               => 'scheduled',
        'calendly_event_uri'   => $eventUri,
        'calendly_invitee_uri' => $inviteeUri,
        'cancel_url'           => 'https://calendly.com/cancellations/EVT-999',
        'reschedule_url'       => 'https://calendly.com/reschedulings/EVT-999',
    ], $attrs));
}

// ── Bookings index ────────────────────────────────────────────────────────────

describe('SuperAdmin Bookings — index', function () {

    it('renders the bookings list for a super admin', function () {
        $admin = makeCalendlySuperAdmin();
        makeCalendlyBooking();

        $this->withoutVite()
            ->actingAs($admin)
            ->get('/super-admin/bookings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('super-admin/Bookings')
                ->has('bookings.data', 1)
            );
    });

    it('denies access to non-super-admin users', function () {
        $user = User::factory()->create(['email_verified_at' => now()]);
        makeCalendlyBooking();

        $this->actingAs($user)
            ->get('/super-admin/bookings')
            ->assertForbidden();
    });

    it('denies access to guests', function () {
        $this->get('/super-admin/bookings')->assertRedirect('/login');
    });

    it('filters bookings by status', function () {
        $admin = makeCalendlySuperAdmin();
        makeCalendlyBooking(['status' => 'scheduled', 'calendly_invitee_uri' => 'inv-s']);
        makeCalendlyBooking(['status' => 'canceled',  'calendly_invitee_uri' => 'inv-c']);

        $this->withoutVite()
            ->actingAs($admin)
            ->get('/super-admin/bookings?status=canceled')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.status', 'canceled')
            );
    });

    it('filters bookings by search term (name)', function () {
        $admin = makeCalendlySuperAdmin();
        makeCalendlyBooking(['invitee_name' => 'Maria Santos',  'calendly_invitee_uri' => 'inv-m']);
        makeCalendlyBooking(['invitee_name' => 'Pedro Garcia',  'calendly_invitee_uri' => 'inv-p']);

        $this->withoutVite()
            ->actingAs($admin)
            ->get('/super-admin/bookings?search=Maria')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.invitee_name', 'Maria Santos')
            );
    });

    it('filters bookings by date range', function () {
        $admin = makeCalendlySuperAdmin();
        makeCalendlyBooking(['starts_at' => '2026-12-10 09:00:00', 'calendly_invitee_uri' => 'inv-early']);
        makeCalendlyBooking(['starts_at' => '2026-12-25 09:00:00', 'calendly_invitee_uri' => 'inv-late']);

        $this->withoutVite()
            ->actingAs($admin)
            ->get('/super-admin/bookings?from=2026-12-20&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bookings.data', 1));
    });

});

// ── Booking show ──────────────────────────────────────────────────────────────

describe('SuperAdmin Bookings — show', function () {

    it('renders the booking detail page', function () {
        $admin   = makeCalendlySuperAdmin();
        $booking = makeCalendlyBooking();

        $this->withoutVite()
            ->actingAs($admin)
            ->get("/super-admin/bookings/{$booking->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('super-admin/BookingShow')
                ->where('booking.id', $booking->id)
            );
    });

    it('returns 404 for a non-existent booking', function () {
        $admin = makeCalendlySuperAdmin();

        $this->actingAs($admin)
            ->get('/super-admin/bookings/999999')
            ->assertNotFound();
    });

});

// ── Sync ──────────────────────────────────────────────────────────────────────

describe('SuperAdmin Bookings — sync', function () {

    it('calls CalendlyService::syncBookings and redirects with a success flash', function () {
        $admin = makeCalendlySuperAdmin();

        $mock = Mockery::mock(CalendlyService::class);
        $mock->shouldReceive('syncBookings')
            ->once()
            ->with(30)
            ->andReturn(5);

        app()->instance(CalendlyService::class, $mock);

        $this->actingAs($admin)
            ->post('/super-admin/bookings/sync', ['days' => 30])
            ->assertRedirect()
            ->assertSessionHas('success');
    });

    it('redirects with an error flash when CalendlyService throws', function () {
        $admin = makeCalendlySuperAdmin();

        $mock = Mockery::mock(CalendlyService::class);
        $mock->shouldReceive('syncBookings')
            ->once()
            ->andThrow(new \RuntimeException('API error'));

        app()->instance(CalendlyService::class, $mock);

        $this->actingAs($admin)
            ->post('/super-admin/bookings/sync', ['days' => 30])
            ->assertRedirect()
            ->assertSessionHas('error');
    });

    it('clamps the days parameter to a maximum of 365', function () {
        $admin = makeCalendlySuperAdmin();

        $mock = Mockery::mock(CalendlyService::class);
        $mock->shouldReceive('syncBookings')
            ->once()
            ->with(365)
            ->andReturn(0);

        app()->instance(CalendlyService::class, $mock);

        $this->actingAs($admin)
            ->post('/super-admin/bookings/sync', ['days' => 9999])
            ->assertRedirect();
    });

});

// ── Email flow guard ──────────────────────────────────────────────────────────

describe('TrialBookingController — provider guard', function () {

    it('returns 404 when BOOKING_PROVIDER is set to calendly', function () {
        config(['services.booking.provider' => 'calendly']);

        $this->post('/trial-booking', [
            'name'       => 'Test',
            'store_type' => 'Grocery',
            'store_name' => 'Test Store',
            'address'    => 'Manila',
            'contact_no' => '09171234567',
        ])->assertNotFound();
    });

    it('processes the email booking when BOOKING_PROVIDER is email', function () {
        config(['services.booking.provider' => 'email']);

        \Illuminate\Support\Facades\Mail::fake();

        $this->post('/trial-booking', [
            'name'       => 'Test',
            'store_type' => 'Grocery',
            'store_name' => 'Test Store',
            'address'    => 'Manila',
            'contact_no' => '09171234567',
        ])->assertRedirect();
    });

});
