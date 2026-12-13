<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, check if there are any existing bookings
        if (Schema::hasTable('bookings')) {
            // Delete any records with invalid dates or null values
            DB::table('bookings')->where('session_date', '0000-00-00 00:00:00')->delete();
            DB::table('bookings')->whereNull('session_date')->delete();
        }
        
        // Add new columns as nullable first
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'start_date')) {
                $table->date('start_date')->nullable()->after('session_date');
            }
            if (!Schema::hasColumn('bookings', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
            if (!Schema::hasColumn('bookings', 'duration_display')) {
                $table->string('duration_display')->nullable()->after('duration');
            }
            if (!Schema::hasColumn('bookings', 'total_days')) {
                $table->integer('total_days')->nullable()->after('duration_display');
            }
        });
        
        // Migrate data from old columns to new columns
        $bookings = DB::table('bookings')->get();
        foreach ($bookings as $booking) {
            if ($booking->session_date && $booking->session_date != '0000-00-00 00:00:00') {
                $startDate = date('Y-m-d', strtotime($booking->session_date));
                $endDate = $startDate; // Default to same day
                $durationMinutes = $booking->duration ?? 60;
                $totalDays = 1;
                
                // Calculate duration display
                $durationDisplay = '1 day';
                
                DB::table('bookings')
                    ->where('id', $booking->id)
                    ->update([
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'duration_display' => $durationDisplay,
                        'total_days' => $totalDays
                    ]);
            }
        }
        
        // Now make the columns NOT NULL after data migration
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('start_date')->nullable(false)->change();
            $table->date('end_date')->nullable(false)->change();
            $table->string('duration_display')->nullable(false)->change();
            $table->integer('total_days')->nullable(false)->change();
        });
        
        // Drop the old columns
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'session_date')) {
                $table->dropColumn('session_date');
            }
            if (Schema::hasColumn('bookings', 'duration')) {
                $table->dropColumn('duration');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Add back old columns
            if (!Schema::hasColumn('bookings', 'session_date')) {
                $table->dateTime('session_date')->nullable()->after('tutor_id');
            }
            if (!Schema::hasColumn('bookings', 'duration')) {
                $table->integer('duration')->nullable()->after('session_date');
            }
            
            // Migrate data back
            $bookings = DB::table('bookings')->get();
            foreach ($bookings as $booking) {
                if ($booking->start_date) {
                    $sessionDateTime = $booking->start_date . ' 10:00:00';
                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update([
                            'session_date' => $sessionDateTime,
                            'duration' => 60
                        ]);
                }
            }
            
            // Drop new columns
            if (Schema::hasColumn('bookings', 'start_date')) {
                $table->dropColumn('start_date');
            }
            if (Schema::hasColumn('bookings', 'end_date')) {
                $table->dropColumn('end_date');
            }
            if (Schema::hasColumn('bookings', 'duration_display')) {
                $table->dropColumn('duration_display');
            }
            if (Schema::hasColumn('bookings', 'total_days')) {
                $table->dropColumn('total_days');
            }
        });
    }
};