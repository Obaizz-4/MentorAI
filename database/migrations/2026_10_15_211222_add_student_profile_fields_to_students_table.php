<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->unique()->after('id');
            $table->foreign('user_id')->references('id')->on('userrs')->onDelete('cascade');

            $table->string('academic_level', 50)->nullable();      // school, intermediate, undergraduate, masters, professional
            $table->string('learning_goal', 50)->nullable();       // exam_preparation, job_interview, ...
            $table->text('goal_details')->nullable();              // free text: "OOP final exam ki tayyari"
            $table->json('interests')->nullable();                 // ["Computer Science", "AI"]
            $table->string('preferred_language', 50)->nullable();  // English, Urdu ...
            $table->decimal('budget_max', 10, 2)->nullable();      // $/hour
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'academic_level', 'learning_goal', 'goal_details', 'interests', 'preferred_language', 'budget_max']);
        });
    }
};