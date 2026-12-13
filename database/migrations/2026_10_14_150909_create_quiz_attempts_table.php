<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->string('subject');
            $table->string('quiz_type')->default('practice'); // practice, grand
            $table->integer('total_questions');
            $table->integer('correct_answers')->default(0);
            $table->integer('wrong_answers')->default(0);
            $table->integer('unanswered')->default(0);
            $table->decimal('score_percentage', 5, 2)->default(0);
            $table->integer('time_limit_minutes')->default(10);
            $table->integer('time_taken_seconds')->default(0);
            $table->json('questions_data')->nullable(); // store question ids and answers
            $table->json('weak_topics')->nullable(); // analysis of weak areas
            $table->string('recommended_tutor_ids')->nullable(); // comma separated tutor ids
            $table->string('status')->default('completed'); // in_progress, completed, timed_out
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('userrs')->onDelete('cascade');
            $table->index(['student_id', 'subject']);
            $table->index(['student_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};