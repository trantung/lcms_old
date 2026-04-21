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
        Schema::create('student_contest_study_time', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('student_id')->comment('ID học sinh');
            $table->string('id_history_contest', 255)->comment('ID history contest');
            $table->unsignedBigInteger('id_bai_kiem_tra')->comment('ID bài kiểm tra');
            $table->integer('contest_type')->nullable()->comment('Loại contest: 29=single, khác=multi-part');
            
            $table->decimal('total_minutes', 10, 2)->default(0)->comment('Tổng số phút học cho toàn bộ contest');
            $table->integer('total_sessions')->default(0)->comment('Tổng số sessions của tất cả parts');
            $table->integer('parts_completed')->default(0)->comment('Số phần đã hoàn thành');
            $table->integer('total_parts')->default(1)->comment('Tổng số phần (1 nếu single, >1 nếu multi)');
            
            $table->enum('status', ['in_progress', 'completed', 'stopped'])->default('in_progress')->comment('Trạng thái tổng thể');
            
            $table->datetime('first_started_at')->nullable()->comment('Lần đầu tiên bắt đầu contest');
            $table->datetime('last_activity_at')->nullable()->comment('Lần cuối có hoạt động');
            $table->datetime('completed_at')->nullable()->comment('Thời gian hoàn thành toàn bộ contest');
            
            $table->timestamps();
            
            // Unique constraint: mỗi học sinh chỉ có 1 record cho mỗi id_history_contest
            $table->unique(['student_id', 'id_history_contest'], 'unique_student_contest');
            
            // Indexes
            $table->index('student_id', 'idx_student_id');
            $table->index('id_history_contest', 'idx_id_history_contest');
            $table->index(['student_id', 'status'], 'idx_student_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_contest_study_time');
    }
};

