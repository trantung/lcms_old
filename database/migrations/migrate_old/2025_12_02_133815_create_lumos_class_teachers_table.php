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
        Schema::create('lumos_class_teachers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lumos_class_id');
            $table->unsignedBigInteger('teacher_id')->comment('ID giáo viên (lumos_users)');
            $table->timestamps();
            
            $table->foreign('lumos_class_id')->references('id')->on('lumos_class')->onDelete('cascade');
            $table->unique(['lumos_class_id', 'teacher_id'], 'lumos_class_teacher_unique');
            $table->index(['lumos_class_id', 'teacher_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lumos_class_teachers');
    }
};

