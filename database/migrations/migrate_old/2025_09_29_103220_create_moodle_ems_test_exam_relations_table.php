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
        Schema::create('moodle_ems_test_exam_relations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('moodle_activity_id');
            $table->unsignedBigInteger('ems_test_exam_id');
            $table->string('ems_test_exam_name');
            $table->text('ems_test_exam_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moodle_ems_test_exam_relations');
    }
};
