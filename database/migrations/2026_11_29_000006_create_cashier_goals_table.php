<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashier_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->cascadeOnDelete();
            $table->string('period', 7); // YYYY-MM
            $table->bigInteger('target_amount'); // centavos
            $table->timestamps();
            $table->unique(['tenant_id', 'cashier_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_goals');
    }
};
