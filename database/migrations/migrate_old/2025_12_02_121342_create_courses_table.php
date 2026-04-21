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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Tên khóa học');
            $table->string('ems_course_id')->unique()->comment('ID từ hệ thống EMS');
            $table->string('thumbnail')->nullable()->comment('Ảnh đại diện khóa học');
            $table->timestamps();
            
            $table->index('ems_course_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};

