<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lab 7: accounts get a role, events get an owner (organizer) and every
 * registration belongs to the student account that made it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('student')->after('email')->index();
        });

        Schema::table('events', function (Blueprint $table) {
            // Deleting an organizer account keeps the event but leaves it without an owner,
            // so nobody can edit it until an administrator reassigns it.
            $table->foreignId('organizer_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('event_id')->constrained('users')->cascadeOnDelete();
            // One account may register only once for the same event (final guard in MySQL).
            $table->unique(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'user_id']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organizer_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
