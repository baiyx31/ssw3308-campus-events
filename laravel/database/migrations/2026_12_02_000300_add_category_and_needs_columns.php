<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('category', 40)->default('General')->after('venue')->index();
        });

        Schema::table('registrations', function (Blueprint $table) {
            // Only used for in-person attendance (revealed by JavaScript in Lab 5).
            $table->string('accessibility_needs', 300)->nullable()->after('attendance_mode');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('accessibility_needs');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
