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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('ems_student_id')->unique()->comment('ID từ hệ thống EMS');
            $table->string('code')->nullable()->comment('Mã học sinh');
            $table->string('name')->nullable()->comment('Tên học sinh');
            $table->string('email')->nullable()->comment('Email');
            $table->string('phone')->nullable()->comment('Số điện thoại');
            $table->string('username')->nullable()->comment('Tên đăng nhập');
            $table->date('birthday')->nullable()->comment('Ngày sinh');
            $table->string('avatar')->nullable()->comment('Ảnh đại diện');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->comment('Giới tính');
            $table->timestamps();
            
            $table->index('ems_student_id');
            $table->index('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};

