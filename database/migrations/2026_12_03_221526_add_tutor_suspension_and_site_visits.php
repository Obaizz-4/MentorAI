<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Tutor profile suspension (admin) ----
        Schema::table('tutor', function (Blueprint $table) {
            if (!Schema::hasColumn('tutor', 'is_suspended')) {
                $table->boolean('is_suspended')->default(false)->index();
                $table->string('suspension_type', 20)->nullable();          // temporary | permanent
                $table->unsignedSmallInteger('suspension_days')->nullable();  // temporary ke liye din
                $table->dateTime('suspended_at')->nullable();
                $table->dateTime('suspended_until')->nullable();            // permanent => null
                $table->text('suspension_reason')->nullable();

                // "booking khatam hone ke baad khud suspend karo" (scheduled)
                $table->boolean('suspension_scheduled')->default(false);
                $table->string('scheduled_suspension_type', 20)->nullable();
                $table->unsignedSmallInteger('scheduled_suspension_days')->nullable();
                $table->text('scheduled_suspension_reason')->nullable();
                $table->date('scheduled_suspension_from')->nullable();      // booking end_date + 1 din
            }
        });
    }

    public function down(): void
    {
        Schema::table('tutor', function (Blueprint $table) {
            foreach ([
                'is_suspended', 'suspension_type', 'suspension_days', 'suspended_at', 'suspended_until',
                'suspension_reason', 'suspension_scheduled', 'scheduled_suspension_type',
                'scheduled_suspension_days', 'scheduled_suspension_reason', 'scheduled_suspension_from',
            ] as $col) {
                if (Schema::hasColumn('tutor', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};