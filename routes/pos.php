<?php

use App\Http\Controllers\POS\CustomerLookupController;
use App\Http\Controllers\POS\POSScreenController;
use App\Http\Controllers\POS\ProductLookupController;
use App\Http\Controllers\POS\SaleController;
use App\Http\Controllers\POS\SessionPinController;
use App\Http\Controllers\POS\ShiftController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| POS Routes
|--------------------------------------------------------------------------
| All routes require authentication. Cashier screen routes also require
| an active shift (enforced in the frontend; server-side shift check
| is done in the SaleService).
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'tenant-user'])->prefix('pos')->name('pos.')->group(function () {

    // ── Cashier Screen ───────────────────────────────────────────────
    Route::get('/', [POSScreenController::class, 'index'])->name('index');

    // ── Session PIN lock ─────────────────────────────────────────────
    Route::post('session/verify-pin', [SessionPinController::class, 'verify'])->name('session.verify-pin');

    // ── Product Lookup (AJAX) ────────────────────────────────────────
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('search', [ProductLookupController::class, 'search'])->name('search');
        Route::get('browse', [ProductLookupController::class, 'browse'])->name('browse');
        Route::get('barcode', [ProductLookupController::class, 'barcode'])->name('barcode');
    });

    // ── Customer Lookup (AJAX) ───────────────────────────────────────
    Route::get('customers/search', [CustomerLookupController::class, 'search'])->name('customers.search');

    // ── Shift Management ─────────────────────────────────────────────
    Route::prefix('shifts')->name('shifts.')->group(function () {
        Route::get('current', [ShiftController::class, 'current'])->name('current');
        Route::get('summary', [ShiftController::class, 'summary'])->name('summary');
        Route::post('open', [ShiftController::class, 'open'])->name('open');
        Route::post('close', [ShiftController::class, 'close'])->name('close');
        Route::post('cash-in', [ShiftController::class, 'cashIn'])->name('cash-in');
        Route::post('cash-out', [ShiftController::class, 'cashOut'])->name('cash-out');
    });

    // ── Sales ────────────────────────────────────────────────────────
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('export', [SaleController::class, 'export'])->name('export');
        Route::get('held', [SaleController::class, 'heldList'])->name('held');
        Route::get('{sale}/receipt', [SaleController::class, 'receipt'])->name('receipt');
        Route::get('{sale}', [SaleController::class, 'show'])->name('show');
        Route::post('/', [SaleController::class, 'store'])->name('store')->middleware('limit:transactions');
        Route::post('hold', [SaleController::class, 'hold'])->name('hold');
        Route::post('{sale}/resume', [SaleController::class, 'resume'])->name('resume');
        Route::delete('{sale}/held', [SaleController::class, 'cancelHeld'])->name('cancel-held');
        Route::post('{sale}/void', [SaleController::class, 'void'])->name('void');
        Route::post('{sale}/refund', [SaleController::class, 'refund'])->name('refund');
        Route::post('{sale}/email-receipt', [SaleController::class, 'emailReceipt'])
            ->middleware('feature:email_receipts')
            ->name('email-receipt');
    });
});
