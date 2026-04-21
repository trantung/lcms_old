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
        Schema::create('ems_import_exams', function (Blueprint $table) {
            $table->id();
            $table->string('topic_name')->nullable();
            $table->text('ems_question_ids')->nullable()->comment('Danh sách ems_question_id, ví dụ: 15,16,11');
            $table->longText('data_import')->nullable()->comment('Nội dung data trước khi gọi API');
            $table->longText('data_response')->nullable()->comment('Data trả về từ API');
            $table->integer('status')->default(0)->comment('0: pending, 1: success, 2: failed');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ems_import_exams');
    }
};
