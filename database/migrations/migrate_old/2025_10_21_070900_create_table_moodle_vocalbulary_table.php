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
        Schema::create('moodle_vocabularies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('moodle_topic_id');
            $table->string('name');
            $table->text('example_vi');
            $table->text('example_en');
            $table->text('definition_vi');
            $table->text('definition_en');
            $table->text('transcription');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moodle_vocabularies');
    }
};
