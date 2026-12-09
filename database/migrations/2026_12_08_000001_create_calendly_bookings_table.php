<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendly_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('invitee_name');
            $table->string('invitee_email');
            $table->string('event_type_name');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->enum('status', ['scheduled', 'canceled', 'completed', 'no_show'])->default('scheduled');
            $table->string('calendly_event_uri')->unique();   // idempotency key
            $table->string('calendly_invitee_uri')->unique();
            $table->string('cancel_url')->nullable();
            $table->string('reschedule_url')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index('invitee_email');
            $table->index('status');
            $table->index('starts_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendly_bookings');
    }
};
