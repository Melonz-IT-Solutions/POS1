<?php

use App\Http\Controllers\CaddyTlsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\TrialBookingController;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ── Platform admin subdomain (admin.{domain}) ────────────────────────────────
// Redirect root to /super-admin; the auth middleware there handles login redirect.
Route::domain('admin.' . config('tenancy.domain', 'pos1.ph'))
    ->get('/', fn () => redirect('/super-admin'))
    ->name('platform.home');

// If the request arrives on a tenant subdomain, send the user straight to
// their dashboard. Otherwise render the marketing Welcome page.
Route::get('/', function (TenantContext $context) {
    if ($context->current() !== null) {
        return redirect('/dashboard');
    }
    return Inertia::render('Welcome');
})->name('home');

// // Shown when a platform subdomain doesn't match any Pro MAX tenant.
Route::inertia('/subdomain-not-found', 'errors/SubdomainNotFound')->name('subdomain.not-found');

// Caddy on-demand TLS ask endpoint — no auth, no CSRF, called by Caddy internals
Route::get('/caddy/ask-tls', CaddyTlsController::class)->name('caddy.ask-tls');

Route::get('/demo', [DemoController::class, 'show'])->name('demo');

Route::post('/trial-booking', [TrialBookingController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('trial-booking.store');

// ── Team invitations (public — no auth required to accept) ────────────────────
Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');

Route::middleware(['auth', 'verified', 'tenant-user'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Onboarding checklist
    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('onboarding/dismiss', [OnboardingController::class, 'dismiss'])->name('onboarding.dismiss');
});

// ── Tenant API (stateless, authenticated by API key) ──────────────────────────
Route::middleware('api.key')->prefix('api/v1')->name('api.')->group(function () {
    Route::get('ping', fn () => response()->json(['ok' => true]))->name('ping');
});

require __DIR__.'/settings.php';

require __DIR__.'/billing.php';

require __DIR__.'/super-admin.php';

require __DIR__.'/pos.php';

require __DIR__.'/admin.php';
