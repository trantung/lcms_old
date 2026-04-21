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
        Schema::create('video_episodes', function (Blueprint $table) {
            $table->id();
            $table->integer('episode_number')->comment('Số thứ tự episode (1, 2, 3...)');
            $table->string('story_id', 255)->comment('ID của story (có thể tự tạo hoặc từ input)');
            $table->string('input_image', 500)->nullable()->comment('Đường dẫn ảnh input');
            $table->text('input_text')->comment('Nội dung text input để tạo video');
            $table->string('video_path', 500)->nullable()->comment('Đường dẫn file video đã tạo');
            $table->string('frame_path', 500)->nullable()->comment('Đường dẫn frame đã extract');
            $table->longText('frame_base64')->nullable()->comment('Frame đã encode base64');
            $table->json('story_state')->nullable()->comment('Trạng thái câu chuyện (JSON)');
            $table->json('style_bible')->nullable()->comment('Style guide để giữ phong cách (JSON)');
            $table->string('status', 50)->default('pending')->comment('Trạng thái: pending, processing, completed, failed');
            $table->text('error_message')->nullable()->comment('Thông báo lỗi nếu có');
            $table->timestamps();
            
            // Add indexes for better performance
            $table->index('story_id');
            $table->index('episode_number');
            $table->index('status');
            $table->index(['story_id', 'episode_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_episodes');
    }
};

