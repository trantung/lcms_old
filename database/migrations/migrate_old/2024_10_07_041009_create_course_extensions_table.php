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
        Schema::create('course_extensions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('moodle_course_id')->unique();
            $table->integer('type_course')->default(0)->comment('0: IELTS Cơ bản, 1: IELTS Trung cấp, 2: IELTS Nâng cao');
            $table->text('additional_data')->nullable()->comment('JSON data for additional fields');
            $table->timestamps();
            
            $table->index('moodle_course_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_extensions');
    }
};
