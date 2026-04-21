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
        Schema::create('student_mock_contest_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->string('id_mock_contest'); // ID từ API (string)
            $table->string('contest_name')->nullable();
            $table->integer('contest_type')->nullable(); // 2 hoặc 3
            $table->datetime('deadline')->nullable();
            $table->tinyInteger('status')->default(0)->comment('0: không có deadline, 1: có deadline');
            $table->timestamps();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->index(['student_id', 'id_mock_contest'], 'student_mock_contest_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_mock_contest_assignments');
    }
};
