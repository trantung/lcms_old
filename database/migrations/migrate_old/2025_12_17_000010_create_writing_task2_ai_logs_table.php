<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('writing_task2_ai_logs', function (Blueprint $table) {
            $table->id();

            // EMS student id (string) if available
            $table->string('user_id')->nullable()->index();

            $table->string('lang', 5)->default('en'); // en|vi
            $table->text('question_text'); // đề bài
            $table->longText('essay_text'); // bài làm học sinh

            $table->string('model')->nullable();
            $table->string('prompt_version', 30)->default('v1');
            $table->longText('system_prompt')->nullable();

            $table->longText('openai_response')->nullable();
            $table->json('openai_raw')->nullable(); // store raw payload if needed

            $table->integer('input_tokens')->nullable();
            $table->integer('output_tokens')->nullable();

            $table->string('status', 20)->default('success'); // success|error
            $table->text('error_message')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('writing_task2_ai_logs');
    }
};


