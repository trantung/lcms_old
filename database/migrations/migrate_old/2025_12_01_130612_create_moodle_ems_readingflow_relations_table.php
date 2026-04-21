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
        Schema::create('moodle_ems_readingflow_relations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('moodle_activity_id');
            $table->unsignedBigInteger('lumos_reading_id');
            $table->string('lumos_reading_title');
            $table->string('lumos_reading_slug');
            $table->json('lumos_reading_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moodle_ems_readingflow_relations');
    }
};
