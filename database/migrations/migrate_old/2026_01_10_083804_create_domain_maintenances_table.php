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
        Schema::create('domain_maintenances', function (Blueprint $table) {
            $table->id();
            $table->string('domain')->unique()->comment('Domain của trang (ví dụ: example.com, subdomain.example.com)');
            $table->boolean('is_enabled')->default(false)->comment('Có bật chế độ bảo trì hay không');
            $table->string('title')->default('Đang bảo trì')->comment('Tiêu đề hiển thị trên màn hình bảo trì');
            $table->text('message')->nullable()->comment('Thông báo chi tiết cho người dùng');
            $table->json('allowed_ips')->nullable()->comment('Danh sách IP được phép truy cập khi đang bảo trì (JSON array)');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('domain_maintenances');
    }
};
