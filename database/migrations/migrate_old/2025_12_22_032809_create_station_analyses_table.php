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
        Schema::create('station_analyses', function (Blueprint $table) {
            $table->id();
            
            // Mã trạm (Station code)
            $table->string('station_code')->comment('Mã trạm');
            
            // Tọa độ (Coordinates) - có thể là lat/lng hoặc string
            $table->string('coordinates')->nullable()->comment('Tọa độ');
            
            // Chiều cao nhà đặt cột (số mét) - Height of building where column is placed, in meters
            $table->decimal('building_height', 10, 2)->nullable()->comment('Chiều cao nhà đặt cột (số mét)');
            
            // Chiều rộng nhà trạm - Width of station building
            $table->decimal('building_width', 10, 2)->nullable()->comment('Chiều rộng nhà trạm');
            
            // Chiều sâu nhà trạm - Depth of station building
            $table->decimal('building_depth', 10, 2)->nullable()->comment('Chiều sâu nhà trạm');
            
            // Cột cách mép trái nhà trạm - Column distance from left edge of station building
            $table->decimal('column_distance_from_left', 10, 2)->nullable()->comment('Cột cách mép trái nhà trạm');
            
            // Cột cách mép dưới nhà trạm - Column distance from bottom edge of station building
            $table->decimal('column_distance_from_bottom', 10, 2)->nullable()->comment('Cột cách mép dưới nhà trạm');
            
            // Độ cao cột anten - Height of antenna column
            $table->decimal('antenna_column_height', 10, 2)->nullable()->comment('Độ cao cột anten');
            
            // Độ cao CTCN có người ở trong bán kính 100m (số mét) - Height of CTCN with people within 100m radius, in meters
            $table->decimal('ctcn_height_within_100m', 10, 2)->nullable()->comment('Độ cao CTCN có người ở trong bán kính 100m (số mét)');
            
            // Góc của CTCN tính từ chân cột anten - Angle of CTCN from antenna column base
            $table->decimal('ctcn_angle_from_column_base', 10, 2)->nullable()->comment('Góc của CTCN tính từ chân cột anten');
            
            // Khoảng cách từ chân cột anten đến CTCN - Distance from antenna column base to CTCN
            $table->decimal('distance_from_column_to_ctcn', 10, 2)->nullable()->comment('Khoảng cách từ chân cột anten đến CTCN');
            
            // Hướng quan sát - Observation direction
            $table->string('observation_direction')->nullable()->comment('Hướng quan sát');
            
            // Lưu đường dẫn các ảnh đã upload (JSON array)
            $table->json('image_paths')->nullable()->comment('Đường dẫn các ảnh đã upload');
            
            // Lưu raw response từ Gemini để debug
            $table->longText('gemini_response')->nullable()->comment('Raw response từ Gemini API');
            
            // Trạng thái xử lý
            $table->string('status')->default('pending')->comment('Trạng thái: pending, processing, completed, failed');
            
            // Thông báo lỗi nếu có
            $table->text('error_message')->nullable()->comment('Thông báo lỗi nếu có');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('station_analyses');
    }
};
