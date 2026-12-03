<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_domains', function (Blueprint $table) {
            // Unique token placed in a DNS TXT record to prove ownership.
            $table->string('verification_token', 64)->nullable()->after('verified_at');
            // Last time we checked DNS for this domain.
            $table->timestamp('verification_checked_at')->nullable()->after('verification_token');
            // SSL certificate lifecycle: none|pending|active|failed
            $table->string('ssl_status', 20)->default('none')->after('verification_checked_at');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_domains', function (Blueprint $table) {
            $table->dropColumn(['verification_token', 'verification_checked_at', 'ssl_status']);
        });
    }
};
