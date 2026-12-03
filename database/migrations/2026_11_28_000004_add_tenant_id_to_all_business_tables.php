<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Safe 3-step tenant_id migration:
 *   1. Add nullable tenant_id column to every business table.
 *   2. Insert the default tenant, then backfill every table.
 *   3. Alter columns to NOT NULL and add FK constraints.
 *
 * Order follows FK dependency (parents before children) so backfill never
 * races with a FK constraint check.
 */
return new class extends Migration
{
    /** Tables that receive tenant_id, in dependency order. */
    private array $tables = [
        'users',
        'settings',
        'categories',
        'products',
        'customers',
        'suppliers',
        'payment_methods',
        'shifts',
        'shift_cash_movements',
        'sales',
        'sale_items',
        'sale_payments',
        'stock_movements',
        'loyalty_transactions',
        'discounts',
        'purchase_orders',
        'purchase_order_items',
        'purchase_receipts',
        'purchase_receipt_items',
        'audit_logs',
        'price_histories',
        'expenses',
        'layaways',
        'layaway_items',
        'layaway_payments',
        'gift_cards',
        'gift_card_transactions',
    ];

    public function up(): void
    {
        // ── Step 1: Add nullable tenant_id ──────────────────────────────────
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable()->after('id')->index();
            });
        }

        // ── Step 2: Create the default tenant & backfill ────────────────────
        $now = now()->toDateTimeString();

        $tenantId = DB::table('tenants')->insertGetId([
            'name'       => 'Default Store',
            'slug'       => 'default',
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($this->tables as $tableName) {
            DB::table($tableName)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
        }

        // ── Step 3: NOT NULL + FK ────────────────────────────────────────────
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable(false)->change();
                $t->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Reverse order: children before parents to drop FKs safely.
        $reversed = array_reverse($this->tables);

        foreach ($reversed as $tableName) {
            if (! Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $t) use ($tableName) {
                // Drop FK first (Laravel names it {table}_tenant_id_foreign)
                $t->dropForeign("{$tableName}_tenant_id_foreign");
                $t->dropColumn('tenant_id');
            });
        }
    }
};
