<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            // receipt | hold | refund | po
            $table->string('type', 30);
            // YYYYMMDD – one row per tenant per type per day
            $table->string('date', 8);
            // The NEXT value to issue (monotonically increasing)
            $table->unsignedBigInteger('next_val')->default(1);
            $table->timestamps();

            $table->unique(['tenant_id', 'type', 'date']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_sequences');
    }
};
