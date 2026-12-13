<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('userrs')->onDelete('cascade');
            $table->foreignId('tutor_id')->constrained('tutor')->onDelete('cascade');
            $table->integer('rating')->min(1)->max(5); // 1-5 stars
            $table->text('review')->nullable();
            $table->timestamps();
            
            // One review per booking
            $table->unique('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};