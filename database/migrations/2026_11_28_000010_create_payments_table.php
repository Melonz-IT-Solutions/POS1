<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->string('gateway', 30)->default('paymongo');
            $table->string('gateway_payment_id')->nullable()->index();  // PayMongo pay_xxx
            $table->string('gateway_session_id')->nullable()->index();  // PayMongo cs_xxx
            $table->string('status', 20)->default('pending');           // pending|paid|failed|refunded
            $table->unsignedBigInteger('amount');                       // centavos
            $table->string('currency', 3)->default('PHP');
            $table->string('payment_method')->nullable();               // card|gcash|paymaya
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('billing_invoices')->nullOnDelete();
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_payments');
    }
};
