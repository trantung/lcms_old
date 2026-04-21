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
        Schema::create('student_daily_study_time', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('student_id')->comment('ID học sinh');
            $table->date('study_date')->comment('Ngày học');
            $table->decimal('total_minutes', 10, 2)->default(0)->comment('Tổng số phút học trong ngày');
            $table->integer('session_count')->default(0)->comment('Số lượng sessions trong ngày');
            
            $table->timestamps();
            
            // Unique constraint: mỗi học sinh chỉ có 1 record mỗi ngày
            $table->unique(['student_id', 'study_date'], 'unique_student_date');
            
            // Indexes
            $table->index('student_id', 'idx_student_id');
            $table->index('study_date', 'idx_study_date');
            $table->index(['student_id', 'study_date'], 'idx_student_study_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_daily_study_time');
    }
};

