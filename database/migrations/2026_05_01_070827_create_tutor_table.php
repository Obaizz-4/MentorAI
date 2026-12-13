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
        Schema::create('tutor', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to userrs table (exactly like your sample)
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('userrs')->onDelete('cascade');
            
            // Profile Information
            $table->string('profile_name'); // e.g., "Mathematics Expert", "Computer Science Tutor"
            $table->string('subject_category'); // e.g., Mathematics, Computer Science, Physics
            $table->string('specialization')->nullable(); // e.g., Calculus, Web Development
            $table->text('description')->nullable();
            
            // Qualifications & Experience
            $table->string('qualification')->nullable(); // e.g., "MS Computer Science"
            $table->integer('experience_years')->default(0);
            $table->decimal('hourly_rate', 10, 2)->default(0);
            $table->string('language')->default('English');
            
            // Teaching Topics (JSON array)
            $table->json('teaching_topics')->nullable();
            
            // Files
            $table->string('profile_picture')->nullable();
            $table->string('cv_file')->nullable();
            
            // Availability (JSON for schedule)
            $table->json('availability')->nullable();
            
            // New Fields (as requested)
            $table->time('available_from')->nullable(); // User can set start time
            $table->time('available_until')->nullable(); // User can set end time
            $table->enum('is_booked', ['yes', 'no'])->default('no'); // Booking status
            
            // Status Fields
            $table->enum('status', ['pending', 'approved', 'rejected', 'inactive'])->default('pending');
            $table->text('admin_rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            
            $table->timestamps();
            
            // Indexes for faster queries (optional but recommended)
            $table->index(['user_id', 'status']);
            $table->index('subject_category');
            $table->index('is_booked');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutor');
    }
};