<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            // Delete rule chosen on purpose: when an organizer deletes an event,
            // its registrations are deleted too, so no orphaned rows remain.
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('email', 255);
            $table->string('attendance_mode', 20);
            $table->timestamps();

            // One email may register only once for the same event.
            $table->unique(['event_id', 'email']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
