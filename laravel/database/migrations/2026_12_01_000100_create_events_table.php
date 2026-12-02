<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description');
            $table->dateTime('starts_at')->index();
            $table->string('venue', 150);
            // Unsigned: a negative capacity or negative free seats is impossible.
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('remaining_capacity');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
