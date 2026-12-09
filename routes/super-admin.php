<?php

use App\Http\Controllers\SuperAdmin\AnnouncementController;
use App\Http\Controllers\SuperAdmin\BookingController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\ImpersonateController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\ProfileController;
use App\Http\Controllers\SuperAdmin\TenantController;
use App\Http\Controllers\SuperAdmin\WebhookLogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'super-admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {

        Route::get('/',                                   DashboardController::class)->name('dashboard');

        // ── Profile ────────────────────────────────────────────────────────────
        Route::get('/profile',   [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/tenants',                            [TenantController::class, 'index'])->name('tenants.index');
        Route::get('/tenants/{tenant}',                   [TenantController::class, 'show'])->name('tenants.show');
        Route::post('/tenants/{tenant}/plan',             [TenantController::class, 'changePlan'])->name('tenants.change-plan');
        Route::post('/tenants/{tenant}/toggle-status',    [TenantController::class, 'toggleStatus'])->name('tenants.toggle-status');
        Route::post('/tenants/{tenant}/extend-trial',     [TenantController::class, 'extendTrial'])->name('tenants.extend-trial');
        Route::post('/tenants/{tenant}/comp-months',      [TenantController::class, 'compMonths'])->name('tenants.comp-months');
        Route::post('/tenants/{tenant}/notes',            [TenantController::class, 'addNote'])->name('tenants.notes.store');
        Route::delete('/tenants/{tenant}/notes/{note}',   [TenantController::class, 'deleteNote'])->name('tenants.notes.destroy');
        Route::post('/impersonate/{tenant}',              [ImpersonateController::class, 'start'])->name('impersonate.start');

        // ── Plans ──────────────────────────────────────────────────────────────
        Route::get('/plans',              [PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/{plan}/edit',  [PlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{plan}',       [PlanController::class, 'update'])->name('plans.update');
        Route::post('/plans/{plan}/toggle', [PlanController::class, 'toggle'])->name('plans.toggle');

        // ── Announcements ───────────────────────────────────────────────────────
        Route::get('/announcements',                   [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements',                  [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('/announcements/{announcement}',    [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

        // ── Webhook Logs ────────────────────────────────────────────────────────
        Route::get('/webhook-logs',              [WebhookLogController::class, 'index'])->name('webhook-logs.index');
        Route::get('/webhook-logs/{webhookLog}', [WebhookLogController::class, 'show'])->name('webhook-logs.show');

        // ── Calendly Bookings ────────────────────────────────────────────────
        Route::get('/bookings',              [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}',    [BookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/sync',        [BookingController::class, 'sync'])->name('bookings.sync');
    });

// Stop impersonation — accessible during impersonation (not behind super-admin middleware)
Route::middleware(['auth'])
    ->post('/impersonate/stop', [ImpersonateController::class, 'stop'])
    ->name('impersonate.stop');
