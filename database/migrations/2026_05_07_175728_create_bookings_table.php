<?php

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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('tutor_id');
            $table->datetime('session_date');
            $table->integer('duration'); // in minutes
            $table->string('topic');
            $table->text('message')->nullable();
            $table->decimal('total_amount', 10, 2);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled', 'completed'])->default('pending');
            $table->enum('cancelled_by', ['student', 'tutor', 'admin'])->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->datetime('approved_at')->nullable();
            $table->datetime('rejected_at')->nullable();
            $table->datetime('cancelled_at')->nullable();
            $table->datetime('completed_at')->nullable();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('student_id')->references('id')->on('userrs')->onDelete('cascade');
            $table->foreign('tutor_id')->references('id')->on('tutor')->onDelete('cascade');
            
            // Indexes for better performance
            $table->index(['student_id', 'status']);
            $table->index(['tutor_id', 'status']);
            $table->index('session_date');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};