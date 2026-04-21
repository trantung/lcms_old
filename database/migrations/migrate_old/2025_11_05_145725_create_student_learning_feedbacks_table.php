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
        Schema::create('student_learning_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->string('id_student')->nullable();
            $table->string('id_student_code')->nullable();
            $table->enum('feedback_type', ['practice', 'exam'])->default('practice');
            $table->string('skill_name'); // Listening, Reading, Writing, Speaking
            $table->text('skill_feedback')->nullable();
            $table->json('scores_data')->nullable(); // Store array of scores
            $table->integer('scores_count')->default(0); // Count of scores
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
            
            // Indexes for better query performance
            $table->index(['id_student', 'feedback_type', 'skill_name'], 'slf_student_type_skill_idx');
            $table->index('id_student_code', 'slf_student_code_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_learning_feedbacks');
    }
};
