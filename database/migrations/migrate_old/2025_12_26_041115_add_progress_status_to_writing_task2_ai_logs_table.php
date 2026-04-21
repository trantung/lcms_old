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
        Schema::table('writing_task2_ai_logs', function (Blueprint $table) {
            $table->string('progress_status', 30)->nullable()->after('status')->default('submitted');
            // progress_status values:
            // - submitted: Đã nhận bài viết (khi submit)
            // - analyzing: Đang phân tích nội dung (khi bắt đầu gọi AI)
            // - generating: Tạo nhận xét chi tiết (khi đang nhận response từ AI)
            // - completed: Hoàn thành đánh giá (khi đã lưu xong response)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('writing_task2_ai_logs', function (Blueprint $table) {
            $table->dropColumn('progress_status');
        });
    }
};
