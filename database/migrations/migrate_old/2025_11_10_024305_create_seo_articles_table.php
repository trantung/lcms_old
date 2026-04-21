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
        Schema::create('seo_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('ID của user tạo bài viết');
            $table->string('title', 255)->comment('Tiêu đề bài viết (H1)');
            $table->text('topic')->comment('Chủ đề bài viết');
            $table->string('keyword', 255)->comment('Từ khóa SEO chính');
            $table->integer('word_count')->default(1000)->comment('Số lượng từ yêu cầu');
            $table->decimal('keyword_percentage', 5, 2)->default(1.40)->comment('% từ khóa xuất hiện');
            $table->longText('h2_h3_structure')->nullable()->comment('Cấu trúc H2/H3 (JSON)');
            $table->longText('openai_response')->nullable()->comment('Response từ OpenAI (JSON)');
            $table->longText('html_content')->nullable()->comment('Nội dung HTML');
            $table->integer('tokens_used')->default(0)->comment('Số token đã sử dụng');
            $table->timestamps();
            
            // Index
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_articles');
    }
};
