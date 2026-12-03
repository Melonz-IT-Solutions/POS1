<?php

use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\XenditWebhookController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

// ── Webhook ── no auth, no CSRF ───────────────────────────────────────────────
Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('webhooks.xendit');

// ── Billing portal ────────────────────────────────────────────────────────────
Route::middleware(['auth', 'verified', 'tenant-user'])->prefix('billing')->name('billing.')->group(function () {
    Route::get('/',                  [BillingController::class, 'index'])->name('index');
    Route::post('/checkout',         [BillingController::class, 'checkout'])->name('checkout');
    Route::get('/success',           [BillingController::class, 'success'])->name('success');
    Route::get('/cancel',            [BillingController::class, 'cancel'])->name('cancel');
    Route::post('/cancel-subscription', [BillingController::class, 'cancelSubscription'])->name('cancel-subscription');
});
