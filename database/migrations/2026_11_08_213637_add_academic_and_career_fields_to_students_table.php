<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->json('academic_scores')->nullable();          // {"Mathematics": 85, "Physics": 70, ...}  (% marks)
            $table->string('learning_style', 30)->nullable();     // visual | hands_on | reading | logical
            $table->json('career_goals')->nullable();             // ["ai_engineer", "data_analyst"]
            $table->text('career_details')->nullable();           // free text: "I want to work at a product company"
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['academic_scores', 'learning_style', 'career_goals', 'career_details']);
        });
    }
};