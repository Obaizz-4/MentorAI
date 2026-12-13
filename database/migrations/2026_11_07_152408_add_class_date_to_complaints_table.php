<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the `class_date` column so complaints can be filed per class (per day).
 * Older complaints (without a class_date) stay NULL = "whole booking".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('complaints', 'class_date')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->date('class_date')->nullable()->after('booking_id');
                $table->index(['booking_id', 'class_date']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('complaints', 'class_date')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->dropIndex(['booking_id', 'class_date']);
                $table->dropColumn('class_date');
            });
        }
    }
};