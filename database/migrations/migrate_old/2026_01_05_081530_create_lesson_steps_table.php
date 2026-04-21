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
        Schema::create('lesson_steps', function (Blueprint $table) {
            $table->id();
            $table->string('course_id')->nullable()->index();
            $table->string('course_title')->nullable();
            $table->string('section_id')->nullable()->index();
            $table->string('section_title')->nullable();
            $table->integer('section_order')->nullable();
            $table->string('lesson_id')->nullable()->index();
            $table->string('lesson_title')->nullable();
            $table->longText('openai_response')->nullable(); // Raw OpenAI response before decoding
            $table->json('steps')->nullable(); // Array of steps: [{step_order, title, content}]
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->string('job_id')->nullable()->index(); // Laravel job ID for tracking
            $table->timestamps();
            
            // Indexes for faster queries
            $table->index(['course_id', 'section_id', 'lesson_id']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_steps');
    }
};
