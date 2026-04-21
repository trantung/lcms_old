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
        Schema::create('student_history_study_time', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('student_id')->comment('ID học sinh');
            $table->string('id_history', 255)->comment('ID history của phần thi');
            $table->string('id_bai_kiem_tra', 255)->comment('ID bài kiểm tra');
            
            $table->decimal('total_minutes', 10, 2)->default(0)->comment('Tổng số phút học cho id_history này');
            $table->integer('session_count')->default(0)->comment('Số lượng sessions (có thể > 1 nếu continue)');
            $table->enum('status', ['in_progress', 'completed', 'stopped'])->default('in_progress')->comment('Trạng thái: in_progress=đang làm, completed=đã submit, stopped=đã dừng');
            
            $table->datetime('first_started_at')->nullable()->comment('Lần đầu tiên bắt đầu');
            $table->datetime('last_activity_at')->nullable()->comment('Lần cuối có hoạt động');
            $table->datetime('completed_at')->nullable()->comment('Thời gian hoàn thành (submit)');
            
            $table->timestamps();
            
            // Unique constraint: mỗi học sinh chỉ có 1 record cho mỗi id_history
            $table->unique(['student_id', 'id_history'], 'unique_student_history');
            
            // Indexes
            $table->index('student_id', 'idx_student_id');
            $table->index('id_history', 'idx_id_history');
            $table->index(['student_id', 'status'], 'idx_student_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_history_study_time');
    }
};

