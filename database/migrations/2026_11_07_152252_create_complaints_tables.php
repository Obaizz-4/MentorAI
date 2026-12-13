<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('complaint_no', 20)->nullable()->unique();   // CMP-000001

            $table->unsignedBigInteger('booking_id');
            $table->date('class_date');                                 // which day's class of the booking the complaint is about
            $table->unsignedBigInteger('complainant_id');               // who filed the complaint (userrs.id)
            $table->string('complainant_role', 10);                     // student | tutor
            $table->unsignedBigInteger('against_id');                   // who the complaint is against (userrs.id)
            $table->string('against_role', 10);                         // student | tutor

            $table->string('category', 30);
            $table->string('priority', 10)->default('medium');          // low | medium | high
            $table->string('subject', 150);
            $table->text('description');
            $table->string('evidence_path')->nullable();

            $table->string('status', 20)->default('pending');           // pending | under_review | investigating | resolved | dismissed
            $table->unsignedBigInteger('assigned_admin_id')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('cascade');
            $table->foreign('complainant_id')->references('id')->on('userrs')->onDelete('cascade');
            $table->foreign('against_id')->references('id')->on('userrs')->onDelete('cascade');
            $table->foreign('assigned_admin_id')->references('id')->on('userrs')->nullOnDelete();

            $table->index('status');
            $table->index(['booking_id', 'class_date']);
            $table->index('complainant_id');
            $table->index('against_id');
        });

        Schema::create('complaint_updates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('complaint_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('actor_role', 10)->nullable();               // student | tutor | admin
            $table->string('type', 20);                                 // filed | status_change | message | response | internal_note
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->text('message')->nullable();
            $table->boolean('is_internal')->default(false);             // true = visible to admins only
            $table->timestamps();

            $table->foreign('complaint_id')->references('id')->on('complaints')->onDelete('cascade');
            $table->index(['complaint_id', 'is_internal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_updates');
        Schema::dropIfExists('complaints');
    }
};