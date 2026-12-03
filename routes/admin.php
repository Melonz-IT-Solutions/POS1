<?php

use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DataExportController;
use App\Http\Controllers\Admin\ReceiptLogoController;
use App\Http\Controllers\Admin\DomainController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\GiftCardController;
use App\Http\Controllers\Admin\LayawayController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PriceHistoryController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerImportController;
use App\Http\Controllers\Admin\DiscountController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\CashierGoalController;
use App\Http\Controllers\Admin\StockTakeController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WebhookEndpointController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'tenant-user'])->prefix('admin')->name('admin.')->group(function () {

    // ── Categories ──────────────────────────────────────────────────────────
    Route::resource('categories', CategoryController::class);
    Route::post('categories/{id}/restore', [CategoryController::class, 'restore'])->name('categories.restore');

    // ── Products ─────────────────────────────────────────────────────────────
    Route::get('products/labels', [ProductController::class, 'labels'])->name('products.labels');
    Route::resource('products', ProductController::class)->except(['store']);
    Route::post('products', [ProductController::class, 'store'])->name('products.store')->middleware('limit:products');
    Route::post('products/{id}/restore', [ProductController::class, 'restore'])->name('products.restore')->middleware('limit:products');
    Route::post('products/{product}/image', [ProductController::class, 'uploadImage'])->name('products.upload-image');
    Route::delete('products/{product}/image', [ProductController::class, 'destroyImage'])->name('products.destroy-image');

    // ── Customers ─────────────────────────────────────────────────────────────
    Route::resource('customers', CustomerController::class);
    Route::post('customers/{id}/restore', [CustomerController::class, 'restore'])->name('customers.restore');

    // ── Users ─────────────────────────────────────────────────────────────────
    Route::resource('users', UserController::class)->except(['store']);
    Route::post('users', [UserController::class, 'store'])->name('users.store')->middleware('limit:users');
    Route::post('users/{id}/restore', [UserController::class, 'restore'])->name('users.restore')->middleware('limit:users');
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::post('users/{user}/set-pin', [UserController::class, 'setPin'])->name('users.set-pin');

    // ── API Keys ──────────────────────────────────────────────────────────────
    Route::get('api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
    Route::post('api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
    Route::delete('api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');

    // ── Webhook Endpoints ─────────────────────────────────────────────────────
    Route::get('webhooks', [WebhookEndpointController::class, 'index'])->name('webhooks.index');
    Route::post('webhooks', [WebhookEndpointController::class, 'store'])->name('webhooks.store');
    Route::put('webhooks/{webhookEndpoint}', [WebhookEndpointController::class, 'update'])->name('webhooks.update');
    Route::delete('webhooks/{webhookEndpoint}', [WebhookEndpointController::class, 'destroy'])->name('webhooks.destroy');
    Route::post('webhooks/{webhookEndpoint}/rotate-secret', [WebhookEndpointController::class, 'rotateSecret'])->name('webhooks.rotate-secret');

    // ── Team Invitations ──────────────────────────────────────────────────────
    Route::get('invitations', [\App\Http\Controllers\Admin\TeamInvitationController::class, 'index'])->name('invitations.index');
    Route::post('invitations', [\App\Http\Controllers\Admin\TeamInvitationController::class, 'store'])->name('invitations.store');
    Route::post('invitations/{teamInvitation}/resend', [\App\Http\Controllers\Admin\TeamInvitationController::class, 'resend'])->name('invitations.resend');
    Route::delete('invitations/{teamInvitation}', [\App\Http\Controllers\Admin\TeamInvitationController::class, 'destroy'])->name('invitations.destroy');

    // ── Discounts ─────────────────────────────────────────────────────────────
    Route::resource('discounts', DiscountController::class);
    Route::post('discounts/{id}/restore', [DiscountController::class, 'restore'])->name('discounts.restore');

    // ── Price History ─────────────────────────────────────────────────────────
    Route::get('price-history', [PriceHistoryController::class, 'index'])->name('price-history.index');

    // ── Payment Methods ───────────────────────────────────────────────────────
    Route::get('payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
    Route::post('payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::post('payment-methods/{paymentMethod}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
    Route::post('payment-methods/reorder', [PaymentMethodController::class, 'reorder'])->name('payment-methods.reorder');

    // ── Global Search ─────────────────────────────────────────────────────────
    Route::get('search', SearchController::class)->name('search');

    // ── Usage / Plan meters ───────────────────────────────────────────────────
    Route::get('usage', [\App\Http\Controllers\Admin\UsageController::class, 'index'])->name('usage.index');

    // ── Settings ──────────────────────────────────────────────────────────────
    Route::get('settings', [SystemSettingsController::class, 'index'])->name('settings.index');
    Route::post('settings', [SystemSettingsController::class, 'update'])->name('settings.update');

    // ── Data Export ───────────────────────────────────────────────────────────
    Route::get('exports', [DataExportController::class, 'index'])->name('exports.index');
    Route::get('exports/products', [DataExportController::class, 'products'])->name('exports.products');
    Route::get('exports/customers', [DataExportController::class, 'customers'])->name('exports.customers');
    Route::get('exports/sales', [DataExportController::class, 'sales'])->name('exports.sales');

    // ── Receipt Logo ───────────────────────────────────────────────────────────
    Route::get('receipt-logo', [ReceiptLogoController::class, 'show'])->name('receipt-logo.show');
    Route::post('receipt-logo', [ReceiptLogoController::class, 'store'])->name('receipt-logo.store');
    Route::delete('receipt-logo', [ReceiptLogoController::class, 'destroy'])->name('receipt-logo.destroy');

    // ── Suppliers + Purchase Orders  [feature: suppliers_po] ─────────────────
    Route::middleware('feature:suppliers_po')->group(function () {
        Route::resource('suppliers', SupplierController::class);
        Route::post('suppliers/{id}/restore', [SupplierController::class, 'restore'])->name('suppliers.restore');

        Route::resource('purchases', PurchaseOrderController::class)->except(['show']);
        Route::get('purchases/{purchase}/print', [PurchaseOrderController::class, 'print'])->name('purchases.print');
        Route::get('purchases/{purchase}', [PurchaseOrderController::class, 'show'])->name('purchases.show');
        Route::post('purchases/{purchase}/mark-ordered', [PurchaseOrderController::class, 'markOrdered'])->name('purchases.mark-ordered');
        Route::post('purchases/{purchase}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchases.cancel');
        Route::get('purchases/{purchase}/receive', [PurchaseOrderController::class, 'receive'])->name('purchases.receive');
        Route::post('purchases/{purchase}/receive', [PurchaseOrderController::class, 'storeReceipt'])->name('purchases.store-receipt');
    });

    // ── Inventory  [feature: inventory] ──────────────────────────────────────
    Route::middleware('feature:inventory')->group(function () {
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/reorder', [InventoryController::class, 'reorder'])->name('inventory.reorder');
        Route::get('inventory/movements/all', [InventoryController::class, 'allMovements'])->name('inventory.movements.all');
        Route::get('inventory/export', [InventoryController::class, 'export'])->name('inventory.export');
        Route::get('inventory/physical-count', [InventoryController::class, 'physicalCount'])->name('inventory.physical-count');
        Route::post('inventory/physical-count', [InventoryController::class, 'applyPhysicalCount'])->name('inventory.physical-count.apply');
        Route::post('inventory/{product}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        Route::get('inventory/{product}/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
    });

    // ── Cashier Goals ─────────────────────────────────────────────────────────
    Route::get('cashier-goals', [CashierGoalController::class, 'index'])->name('cashier-goals.index');
    Route::post('cashier-goals', [CashierGoalController::class, 'upsert'])->name('cashier-goals.upsert');

    // ── Stock Takes ───────────────────────────────────────────────────────────
    Route::get('stock-takes', [StockTakeController::class, 'index'])->name('stock-takes.index');
    Route::post('stock-takes', [StockTakeController::class, 'store'])->name('stock-takes.store');
    Route::get('stock-takes/{stockTake}', [StockTakeController::class, 'show'])->name('stock-takes.show');
    Route::post('stock-takes/{stockTake}/items', [StockTakeController::class, 'upsertItem'])->name('stock-takes.items.upsert');
    Route::post('stock-takes/{stockTake}/close', [StockTakeController::class, 'close'])->name('stock-takes.close');

    // ── Inventory Valuation  [feature: inventory_valuation] ──────────────────
    Route::get('inventory/valuation', [InventoryController::class, 'valuation'])
        ->middleware('feature:inventory_valuation')
        ->name('inventory.valuation');

    // ── Expenses  [feature: expenses] ─────────────────────────────────────────
    Route::middleware('feature:expenses')->group(function () {
        Route::resource('expenses', ExpenseController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    });

    // ── Layaway  [feature: layaway] ───────────────────────────────────────────
    Route::middleware('feature:layaway')->group(function () {
        Route::resource('layaway', LayawayController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('layaway/{layaway}/payment', [LayawayController::class, 'addPayment'])->name('layaway.payment');
        Route::post('layaway/{layaway}/cancel',  [LayawayController::class, 'cancel'])->name('layaway.cancel');
    });

    // ── Gift Cards  [feature: gift_cards] ─────────────────────────────────────
    Route::middleware('feature:gift_cards')->group(function () {
        Route::get('gift-cards/check-balance', [GiftCardController::class, 'checkBalance'])->name('gift-cards.check-balance');
        Route::resource('gift-cards', GiftCardController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('gift-cards/{giftCard}/redeem', [GiftCardController::class, 'redeem'])->name('gift-cards.redeem');
        Route::post('gift-cards/{giftCard}/cancel', [GiftCardController::class, 'cancel'])->name('gift-cards.cancel');
    });

    // ── Shifts & Z-Reading  [feature: shifts_zreading] ───────────────────────
    Route::middleware('feature:shifts_zreading')->group(function () {
        Route::get('shifts', [ShiftController::class, 'index'])->name('shifts.index');
        Route::get('shifts/{shift}/report', [ShiftController::class, 'report'])->name('shifts.report');
        Route::get('shifts/{shift}', [ShiftController::class, 'show'])->name('shifts.show');
    });

    // ── Audit Log  [feature: approvals_audit] ────────────────────────────────
    Route::middleware('feature:approvals_audit')->group(function () {
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('audit/{auditLog}', [AuditLogController::class, 'show'])->name('audit.show');
    });

    // ── Bulk Price Update  [feature: bulk_pricing] ────────────────────────────
    Route::get('products/bulk-price',  [ProductController::class, 'bulkPriceIndex'])
        ->middleware('feature:bulk_pricing')
        ->name('products.bulk-price');
    Route::post('products/bulk-price', [ProductController::class, 'bulkPriceUpdate'])
        ->middleware('feature:bulk_pricing')
        ->name('products.bulk-price.update');

    // ── CSV Import  [feature: csv_import] ─────────────────────────────────────
    Route::get('products/import',  [ProductImportController::class, 'create'])
        ->middleware('feature:csv_import')
        ->name('products.import');
    Route::post('products/import', [ProductImportController::class, 'store'])
        ->middleware('feature:csv_import')
        ->name('products.import.store');
    Route::get('customers/import',  [CustomerImportController::class, 'create'])
        ->middleware('feature:csv_import')
        ->name('customers.import');
    Route::post('customers/import', [CustomerImportController::class, 'store'])
        ->middleware('feature:csv_import')
        ->name('customers.import.store');

    // ── Loyalty adjust-points  [feature: loyalty] ────────────────────────────
    Route::post('customers/{customer}/points', [CustomerController::class, 'adjustPoints'])
        ->middleware('feature:loyalty')
        ->name('customers.adjust-points');

    // ── Reports  [feature: full_reports] ─────────────────────────────────────
    Route::middleware('feature:full_reports')->group(function () {
        Route::get('reports/sales',       [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('reports/products',    [ReportController::class, 'products'])->name('reports.products');
        Route::get('reports/cashiers',    [ReportController::class, 'cashiers'])->name('reports.cashiers');
        Route::get('reports/customers',   [ReportController::class, 'customers'])->name('reports.customers');
        Route::get('reports/tax',         [ReportController::class, 'tax'])->name('reports.tax');
        Route::get('reports/hourly',      [ReportController::class, 'hourly'])->name('reports.hourly');
        Route::get('reports/suppliers',   [ReportController::class, 'suppliers'])->name('reports.suppliers');
        Route::get('reports/refunds',     [ReportController::class, 'refunds'])->name('reports.refunds');
        Route::get('reports/profit-loss', [ReportController::class, 'profitLoss'])->name('reports.profit-loss');
        Route::get('reports/voids',       [ReportController::class, 'voids'])->name('reports.voids');
    });

    // ── BIR Export  [feature: bir_export] ────────────────────────────────────
    Route::get('reports/bir-export', [ReportController::class, 'birExport'])
        ->middleware('feature:bir_export')
        ->name('reports.bir-export');

    // ── Custom Domains  [feature: custom_domain] ──────────────────────────────
    Route::middleware('feature:custom_domain')->group(function () {
        Route::get('domains',                        [DomainController::class, 'index'])->name('domains.index');
        Route::post('domains',                       [DomainController::class, 'store'])->name('domains.store');
        Route::post('domains/{domain}/verify',       [DomainController::class, 'verify'])->name('domains.verify');
        Route::post('domains/{domain}/set-primary',  [DomainController::class, 'setPrimary'])->name('domains.set-primary');
        Route::delete('domains/{domain}',            [DomainController::class, 'destroy'])->name('domains.destroy');
    });
});
