<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Replace single-column unique indexes with composite (tenant_id, column)
 * indexes so the same value can exist in different tenants.
 *
 * users.email is intentionally left globally unique: in this SaaS model one
 * email address maps to exactly one account across all tenants.
 */
return new class extends Migration
{
    /**
     * Drop a unique constraint OR plain index, compatible with both MySQL and PostgreSQL.
     *
     * PostgreSQL distinguishes between constraints (created inline via ->unique() column
     * modifier in Schema::create) and plain indexes (created via Schema::table->unique()).
     * Laravel's dropUnique/dropIndex only emits DROP INDEX, which fails in PG when the
     * unique was declared as a column modifier (the DB stores it as a table constraint).
     */
    private function dropUniq(string $table, string $name): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            // Drop as constraint (also removes the backing index). No-op if not a constraint.
            DB::statement("ALTER TABLE \"{$table}\" DROP CONSTRAINT IF EXISTS \"{$name}\"");
            // Drop as plain index in case it was created with CREATE UNIQUE INDEX. No-op if already gone.
            DB::statement("DROP INDEX IF EXISTS \"{$name}\"");
        } elseif ($driver === 'sqlite') {
            // SQLite uses a standalone DROP INDEX statement (no ALTER TABLE form).
            DB::statement("DROP INDEX IF EXISTS `{$name}`");
        } else {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$name}`");
        }
    }

    public function up(): void
    {
        // categories.slug
        $this->dropUniq('categories', 'categories_slug_unique');
        Schema::table('categories', fn (Blueprint $t) => $t->unique(['tenant_id', 'slug']));

        // products.sku  &  products.barcode (nullable — multiple NULLs allowed)
        $this->dropUniq('products', 'products_sku_unique');
        $this->dropUniq('products', 'products_barcode_unique');
        Schema::table('products', function (Blueprint $t) {
            $t->unique(['tenant_id', 'sku']);
            $t->unique(['tenant_id', 'barcode']); // NULLs are excluded from uniqueness in PG
        });

        // discounts.code (nullable)
        $this->dropUniq('discounts', 'discounts_code_unique');
        Schema::table('discounts', fn (Blueprint $t) => $t->unique(['tenant_id', 'code']));

        // payment_methods.code
        $this->dropUniq('payment_methods', 'payment_methods_code_unique');
        Schema::table('payment_methods', fn (Blueprint $t) => $t->unique(['tenant_id', 'code']));

        // sales.receipt_number
        $this->dropUniq('sales', 'sales_receipt_number_unique');
        Schema::table('sales', fn (Blueprint $t) => $t->unique(['tenant_id', 'receipt_number']));

        // purchase_orders.po_number
        $this->dropUniq('purchase_orders', 'purchase_orders_po_number_unique');
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->unique(['tenant_id', 'po_number']));

        // layaways.layaway_number
        $this->dropUniq('layaways', 'layaways_layaway_number_unique');
        Schema::table('layaways', fn (Blueprint $t) => $t->unique(['tenant_id', 'layaway_number']));

        // gift_cards.code
        $this->dropUniq('gift_cards', 'gift_cards_code_unique');
        Schema::table('gift_cards', fn (Blueprint $t) => $t->unique(['tenant_id', 'code']));

        // settings.key
        $this->dropUniq('settings', 'settings_key_unique');
        Schema::table('settings', fn (Blueprint $t) => $t->unique(['tenant_id', 'key']));
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'key']);
            $t->unique(['key']);
        });

        Schema::table('gift_cards', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'code']);
            $t->unique(['code']);
        });

        Schema::table('layaways', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'layaway_number']);
            $t->unique(['layaway_number']);
        });

        Schema::table('purchase_orders', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'po_number']);
            $t->unique(['po_number']);
        });

        Schema::table('sales', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'receipt_number']);
            $t->unique(['receipt_number']);
        });

        Schema::table('payment_methods', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'code']);
            $t->unique(['code']);
        });

        Schema::table('discounts', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'code']);
            $t->unique(['code']);
        });

        Schema::table('products', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'sku']);
            $t->dropUnique(['tenant_id', 'barcode']);
            $t->unique(['sku']);
            $t->unique(['barcode']);
        });

        Schema::table('categories', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'slug']);
            $t->unique(['slug']);
        });
    }
};
