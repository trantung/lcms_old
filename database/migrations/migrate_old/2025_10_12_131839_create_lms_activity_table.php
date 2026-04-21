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
        Schema::create('lms_activity', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('activity_id'); // ID from Moodle (cmid)
            $table->string('activity_type'); // stepbystep, quickquiz, testexam, hvp, checkmatepdf, etc.
            $table->string('activity_name');
            $table->longText('activity_data')->nullable(); // JSON data for additional info
            $table->integer('position')->default(0);
            $table->tinyInteger('visible')->default(1);
            $table->timestamps();
            
            // Add indexes for better performance
            $table->index(['course_id', 'section_id']);
            $table->index(['course_id', 'activity_id', 'activity_type']);
            $table->unique(['course_id', 'section_id', 'activity_id', 'activity_type'], 'unique_activity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_activity');
    }
};
