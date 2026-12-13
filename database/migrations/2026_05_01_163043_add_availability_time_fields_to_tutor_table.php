<?php
// database/migrations/2026_05_01_000003_add_availability_time_fields_to_tutor_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tutor', function (Blueprint $table) {
            // Check if columns don't exist before adding
            if (!Schema::hasColumn('tutor', 'available_from')) {
                $table->time('available_from')->nullable()->after('availability');
            }
            
            if (!Schema::hasColumn('tutor', 'available_until')) {
                $table->time('available_until')->nullable()->after('available_from');
            }
            
            if (!Schema::hasColumn('tutor', 'is_booked')) {
                $table->enum('is_booked', ['yes', 'no'])->default('no')->after('available_until');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tutor', function (Blueprint $table) {
            $table->dropColumn(['available_from', 'available_until', 'is_booked']);
        });
    }
};