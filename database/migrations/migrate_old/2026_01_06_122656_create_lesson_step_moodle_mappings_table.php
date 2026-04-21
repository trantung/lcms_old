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
        Schema::create('lesson_step_moodle_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lesson_step_id');
            $table->unsignedBigInteger('moodle_course_id')->nullable();
            $table->unsignedBigInteger('moodle_section_id')->nullable();
            $table->unsignedBigInteger('moodle_activity_id')->nullable(); // cmid
            $table->enum('sync_status', ['pending', 'processing', 'completed', 'failed'])->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->timestamps();

            // Indexes for faster queries
            $table->index(['lesson_step_id', 'sync_status']);
            $table->index(['moodle_course_id']);
            $table->index(['moodle_section_id']);
            $table->unique('lesson_step_id'); // One mapping per lesson step
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_step_moodle_mappings');
    }
};
