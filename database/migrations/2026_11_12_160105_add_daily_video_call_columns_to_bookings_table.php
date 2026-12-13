<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Video calling (Daily.co) ke liye bookings table mein columns:
 *  - daily_room_name    : Daily par banaye hue room ka naam
 *  - daily_room_url     : room ka URL (https://<domain>.daily.co/<room>)
 *  - session_started_at : tutor ne aaj class kab start ki
 *  - session_ended_at   : tutor ne class kab khatam ki
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'daily_room_name')) {
                $table->string('daily_room_name', 120)->nullable();
            }
            if (!Schema::hasColumn('bookings', 'daily_room_url')) {
                $table->string('daily_room_url', 255)->nullable();
            }
            if (!Schema::hasColumn('bookings', 'session_started_at')) {
                $table->dateTime('session_started_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'session_ended_at')) {
                $table->dateTime('session_ended_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['daily_room_name', 'daily_room_url', 'session_started_at', 'session_ended_at']);
        });
    }
};