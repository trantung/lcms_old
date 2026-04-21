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
        Schema::create('student_study_sessions', function (Blueprint $table) {
            $table->id();
            
            // Student and exam info
            $table->unsignedBigInteger('student_id')->comment('ID học sinh');
            $table->string('id_history_contest', 255)->comment('ID history contest từ EMS');
            $table->string('id_history', 255)->comment('ID history của từng phần');
            $table->unsignedBigInteger('id_bai_kiem_tra')->comment('ID bài kiểm tra');
            
            // Session timing
            $table->datetime('session_start_at')->comment('Thời gian bắt đầu session');
            $table->datetime('session_end_at')->nullable()->comment('Thời gian kết thúc session');
            $table->datetime('last_heartbeat_at')->nullable()->comment('Thời gian heartbeat cuối cùng');
            
            // Status
            $table->enum('status', ['active', 'auto_ended', 'paused', 'completed', 'stopped'])
                ->default('active')
                ->comment('Trạng thái session: active=đang làm, auto_ended=tự động end, paused=tạm dừng, completed=hoàn thành, stopped=dừng hẳn');
            
            // Time calculation
            $table->integer('duration_seconds')->default(0)->comment('Thời gian thực tế (giây)');
            $table->integer('adjusted_duration_seconds')->default(0)->comment('Thời gian sau khi áp dụng rule min 15 phút (giây)');
            
            // Metadata
            $table->string('ip_address', 45)->nullable()->comment('IP address của user');
            $table->text('user_agent')->nullable()->comment('User agent');
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index('student_id', 'idx_student_id');
            $table->index('id_history', 'idx_id_history');
            $table->index(['status', 'last_heartbeat_at'], 'idx_status_heartbeat');
            $table->index(['student_id', 'status'], 'idx_student_status');
            $table->index(['student_id', 'created_at'], 'idx_student_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_study_sessions');
    }
};

