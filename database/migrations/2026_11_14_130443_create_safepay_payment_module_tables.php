<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PAYMENT MODULE (Safepay)
 *
 *  1. platform_settings : admin ki settings (commission %, payment window ghante)
 *  2. payments          : har payment attempt ka record (Safepay tracker, amount, commission, status)
 *  3. bookings          : payment_status, payment_due_at + commission snapshot columns
 *
 * Purani (is module se pehle ki) approved/completed bookings ko 'paid' mark kar diya jata hai
 * (commission 0), taake un ki classes, earnings aur join buttons pehle ki tarah chalte rahein.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- platform_settings ----------
        if (!Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 80)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        DB::table('platform_settings')->insertOrIgnore([
            ['key' => 'commission_percent',    'value' => '10', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'payment_window_hours',  'value' => '24', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ---------- payments ----------
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id');
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('tutor_id');        // tutor PROFILE id (tutor table)
                $table->unsignedBigInteger('tutor_user_id')->nullable();

                $table->string('reference', 40)->unique();     // hamara order ref, e.g. MA-000012-AB12CD
                $table->string('gateway', 20)->default('safepay');
                $table->string('tracker', 120)->nullable()->index();   // Safepay tracker token
                $table->string('gateway_reference', 120)->nullable();  // Safepay reference code

                $table->decimal('amount', 10, 2);              // student ne kitna diya (gross)
                $table->string('currency', 8)->default('USD');
                $table->decimal('commission_percent', 5, 2)->default(0);
                $table->decimal('commission_amount', 10, 2)->default(0);   // platform ka hissa
                $table->decimal('tutor_amount', 10, 2)->default(0);        // tutor ka hissa

                $table->string('status', 20)->default('initiated')->index(); // initiated|paid|failed|cancelled
                $table->string('failure_reason', 255)->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->json('gateway_payload')->nullable();
                $table->timestamps();

                $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('cascade');
                $table->foreign('student_id')->references('id')->on('userrs')->onDelete('cascade');
                $table->index(['booking_id', 'status']);
                $table->index('paid_at');
            });
        }

        // ---------- bookings ----------
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'payment_status')) {
                $table->string('payment_status', 20)->default('unpaid')->index(); // unpaid|pending|paid|expired
            }
            if (!Schema::hasColumn('bookings', 'payment_due_at')) {
                $table->dateTime('payment_due_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'paid_at')) {
                $table->dateTime('paid_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'commission_percent')) {
                $table->decimal('commission_percent', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('bookings', 'commission_amount')) {
                $table->decimal('commission_amount', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('bookings', 'tutor_amount')) {
                $table->decimal('tutor_amount', 10, 2)->nullable();
            }
        });

        // Purani approved/completed bookings: 'paid' (commission 0, tutor ko poora amount)
        DB::table('bookings')
            ->whereIn('status', ['approved', 'completed'])
            ->where('payment_status', 'unpaid')
            ->update([
                'payment_status'     => 'paid',
                'commission_percent' => 0,
                'commission_amount'  => 0,
                'tutor_amount'       => DB::raw('total_amount'),
            ]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            foreach (['payment_status', 'payment_due_at', 'paid_at', 'commission_percent', 'commission_amount', 'tutor_amount'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('payments');
        Schema::dropIfExists('platform_settings');
    }
};