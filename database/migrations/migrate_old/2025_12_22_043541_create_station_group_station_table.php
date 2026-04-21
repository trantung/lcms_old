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
        Schema::create('station_group_station', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_group_id')->constrained('station_groups')->onDelete('cascade')->comment('ID nhóm trạm');
            $table->foreignId('station_analysis_id')->constrained('station_analyses')->onDelete('cascade')->comment('ID phân tích trạm');
            $table->timestamps();
            
            // Đảm bảo mỗi station chỉ thuộc 1 group (hoặc có thể bỏ unique nếu muốn 1 station thuộc nhiều group)
            // Đặt tên index ngắn để tránh lỗi "index name too long"
            $table->unique(['station_group_id', 'station_analysis_id'], 'sg_station_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('station_group_station');
    }
};
